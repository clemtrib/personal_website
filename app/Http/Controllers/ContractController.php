<?php

namespace App\Http\Controllers;

use App\Mail\LegalDocumentMail;
use App\Models\Bill;
use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\Customer;
use App\Models\DocumentSend;
use App\Services\ContractSigning;
use App\Support\HtmlSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Documents juridiques : contrats de service (/dashboard/contracts) et lettres de mise en demeure (/dashboard/demand-letters).
 * Le type est déduit du nom de la route ; un document n'est accessible que sous la route de son type.
 * Scopés par utilisateur ; un document finalisé n'est plus modifiable.
 */
class ContractController extends Controller
{
    private const PARTY_FIELDS = ['person_name', 'company', 'neq', 'address_line_1', 'address_line_2', 'city', 'province', 'zip_code', 'email', 'phone', 'tps', 'tvq'];

    private const DEFAULT_TITLES = [
        Contract::TYPE_CONTRACT      => 'Contrat de services',
        Contract::TYPE_DEMAND_LETTER => 'Mise en demeure — factures impayées',
        Contract::TYPE_NDA           => 'Entente de confidentialité',
        Contract::TYPE_AMENDMENT     => 'Avenant au contrat',
        Contract::TYPE_QUOTE         => 'Soumission',
    ];

    /** Type de document déduit du nom de la route (contracts.* ou demand-letters.*) */
    private function type(Request $request): string
    {
        $name = (string) $request->route()?->getName();
        foreach (Contract::TYPES as $type => $config) {
            if ($name === $config['route'] || str_starts_with($name, $config['route'].'.')) {
                return $type;
            }
        }
        abort(404);
    }

    private function routePrefix(string $type): string
    {
        return Contract::TYPES[$type]['route'];
    }

    private function authorizeOwner(Request $request, Contract $contract): void
    {
        abort_if($contract->user_id !== auth()->id(), 403);
        abort_if($contract->type !== $this->type($request), 404);
    }

    private function abortIfFinalized(Contract $contract): void
    {
        abort_if($contract->isFinalized(), 403, __('Un document finalisé ne peut plus être modifié.'));
    }

    private function ownedCustomer(?int $id): ?Customer
    {
        return $id ? Customer::where('user_id', auth()->id())->findOrFail($id) : null;
    }

    public function index(Request $request)
    {
        $type = $this->type($request);
        $user = $request->user();

        $customers = Customer::where('user_id', $user->id)->orderBy('name')->get(['id', 'name', 'company']);
        if ($type === Contract::TYPE_DEMAND_LETTER) {
            // Nombre de factures impayées et solde, pour guider le choix du client
            $customers = $customers->map(function (Customer $c) use ($user) {
                $bills = Contract::unpaidBillsFor($user->id, $c->id);

                return array_merge($c->only(['id', 'name', 'company']), ['unpaid_count' => $bills->count(), 'unpaid_total' => round($bills->sum('balance'), 2)]);
            });
        }

        return Inertia::render('LegalDocuments', [
            'type'      => $type,
            'documents' => $user->contracts()
                ->ofType($type)
                ->latest('updated_at')
                ->withExists(['signatures as awaiting_signature' => fn ($q) => $q->whereNull('signed_at')->whereNull('cancelled_at')->where('token_expires_at', '>', now())])
                ->with('relatedContract:id,type,number,title')
                ->get(['id', 'type', 'number', 'title', 'status', 'customer', 'provider', 'bills', 'meta', 'updated_at', 'finalized_at', 'related_contract_id'])
                ->map(fn (Contract $c) => [
                    'id'            => $c->id,
                    'reference'     => $c->reference,
                    'title'         => $c->title,
                    'status'        => $c->status,
                    'customer_name' => ($c->customer['company'] ?? null) ?: ($c->customer['person_name'] ?? null),
                    'amount_due'    => $c->isDemandLetter() ? $c->amountDue() : ($c->isQuote() ? $c->quoteTotals()['total'] : null),
                    'awaiting_signature' => (bool) $c->awaiting_signature,
                    // Avenant, mise en demeure : contrat cité (filtre de la liste)
                    'related_contract' => $c->relatedContract
                        ? ['id' => $c->relatedContract->id, 'reference' => $c->relatedContract->reference, 'title' => $c->relatedContract->title]
                        : null,
                    'updated_at'    => $c->updated_at,
                ]),
            'customers'     => $customers,
            // Avenant : contrats finalisés ou signés pouvant être modifiés
            'contracts'     => $type === Contract::TYPE_AMENDMENT
                ? $user->contracts()->ofType(Contract::TYPE_CONTRACT)->whereIn('status', [Contract::STATUS_FINALIZED, Contract::STATUS_SIGNED])
                    ->latest('id')->get(['id', 'type', 'number', 'title', 'customer'])
                    ->map(fn (Contract $c) => ['id' => $c->id, 'reference' => $c->reference, 'title' => $c->title, 'customer_name' => ($c->customer['company'] ?? null) ?: ($c->customer['person_name'] ?? null)])
                : [],
            'default_title' => __(self::DEFAULT_TITLES[$type]),
        ]);
    }

    public function store(Request $request)
    {
        $type = $this->type($request);
        $isLetter = $type === Contract::TYPE_DEMAND_LETTER;

        $isAmendment = $type === Contract::TYPE_AMENDMENT;

        $data = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'customer_id'         => [$isLetter ? 'required' : 'nullable', 'integer'],
            'related_contract_id' => [$isAmendment ? 'required' : 'prohibited', 'integer'],
            'essentials'          => ['boolean'],
        ]);
        $user = $request->user();

        // Avenant : client et parties repris du contrat modifié (finalisé ou signé, appartenant à l'utilisateur)
        $amended = $isAmendment
            ? $user->contracts()->ofType(Contract::TYPE_CONTRACT)->whereIn('status', [Contract::STATUS_FINALIZED, Contract::STATUS_SIGNED])->findOrFail($data['related_contract_id'])
            : null;
        $customer = $this->ownedCustomer($amended ? $amended->customer_id : ($data['customer_id'] ?? null));
        $library = Contract::libraryFor($type);

        $essentials = (bool) ($data['essentials'] ?? false);
        $attributes = $isLetter
            ? $this->letterDefaults($user, $customer, $essentials)
            : [
                'provider' => $amended?->provider ?? Contract::providerSnapshot($user),
                'clauses'  => $essentials ? array_map(fn ($key) => $this->clauseFromGeneric($library::find($key)), $library::ESSENTIALS) : [],
            ];

        if ($type === Contract::TYPE_QUOTE) {
            // Première ligne préremplie : libellé par défaut des factures et taux journalier du client
            $attributes['meta'] = array_merge(Contract::QUOTE_META, ['lines' => [[
                'label' => (string) ($user->billing_product_name ?? ''), 'quantity' => 1, 'rate' => (float) ($customer?->tjm ?: $user->daily_rate ?: 0),
            ]]]);
        }

        $contract = Contract::createFor($user, array_merge([
            'type'                => $type,
            'customer_id'         => $customer?->id,
            'related_contract_id' => $amended?->id,
            'title'               => $data['title'],
            'effective_date'      => now()->toDateString(),
            'customer'            => $amended?->customer ?? Contract::customerSnapshot($customer),
        ], $attributes));

        return to_route($this->routePrefix($type).'.edit', $contract);
    }

    /**
     * Mise en demeure depuis une facture en retard (liste des factures) : reprend le brouillon existant pour ce client,
     * sinon crée une lettre préremplie (paragraphes essentiels, toutes les factures impayées du client).
     */
    public function fromBill(Request $request, Bill $bill)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        abort_unless($this->type($request) === Contract::TYPE_DEMAND_LETTER, 404);
        $user = $request->user();

        if (! $bill->customer_id || Contract::unpaidBillsFor($user->id, $bill->customer_id, [$bill->id])->isEmpty()) {
            return back()->with('error', __('Seule une facture envoyée, non annulée et impayée peut faire l\'objet d\'une mise en demeure.'));
        }

        $draft = $user->contracts()->ofType(Contract::TYPE_DEMAND_LETTER)
            ->where('customer_id', $bill->customer_id)->where('status', Contract::STATUS_DRAFT)->latest('id')->first();
        if ($draft) {
            return to_route('demand-letters.edit', $draft)->with('success', __('Un brouillon de mise en demeure existait déjà pour ce client : il est rouvert.'));
        }

        $customer = $this->ownedCustomer($bill->customer_id);
        $letter = Contract::createFor($user, array_merge([
            'type'           => Contract::TYPE_DEMAND_LETTER,
            'customer_id'    => $customer->id,
            'title'          => __(self::DEFAULT_TITLES[Contract::TYPE_DEMAND_LETTER]),
            'effective_date' => now()->toDateString(),
            'customer'       => Contract::customerSnapshot($customer),
        ], $this->letterDefaults($user, $customer, true)));

        return to_route('demand-letters.edit', $letter)->with('success', __('Mise en demeure préparée avec les factures impayées du client.'));
    }

    public function edit(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        $user = $request->user();
        $library = Contract::libraryFor($contract->type);
        $customers = Customer::where('user_id', $user->id)->orderBy('name')->get();

        return Inertia::render($contract->isDemandLetter() ? 'DemandLetterEditor' : 'ContractEditor', [
            'contract' => array_merge($contract->toArray(), [
                'blanks' => $contract->blanksCount(),
                // Valeurs des variables {{…}} calculées côté serveur (avenant : contrat modifié)
                'variables'        => $contract->isDemandLetter() ? null : $contract->variables(),
                'related_contract' => $contract->relatedContract ? ['id' => $contract->relatedContract->id, 'reference' => $contract->relatedContract->reference, 'title' => $contract->relatedContract->title] : null,
                'meta'   => match (true) {
                    $contract->isDemandLetter() => array_merge(Contract::DEMAND_LETTER_META, $contract->meta ?? []),
                    $contract->isQuote()        => array_merge(Contract::QUOTE_META, $contract->meta ?? []),
                    default                     => null,
                },
            ]),
            'library'  => [
                'categories' => $library::CATEGORIES,
                'essentials' => $library::ESSENTIALS,
                'generic'    => $library::all(),
                'custom'     => $user->contractClauses()->where('type', $contract->type)->get(['id', 'title', 'body']),
                'watchList'  => $library::watchList(),
                'variables'  => defined("$library::VARIABLES") ? $library::VARIABLES : [],
            ],
            'routePrefix' => $this->routePrefix($contract->type),
            'customers'   => $customers->map(fn (Customer $c) => [
                'id'       => $c->id,
                'label'    => $c->company ? "{$c->name} ({$c->company})" : $c->name,
                'snapshot' => Contract::customerSnapshot($c),
            ]),
            // Mise en demeure : factures impayées de chaque client (choix des factures visées)
            'unpaidBills' => $contract->isDemandLetter()
                ? $customers->mapWithKeys(fn (Customer $c) => [$c->id => Contract::unpaidBillsFor($user->id, $c->id)])->filter(fn ($b) => $b->isNotEmpty())
                : null,
            'providerDefaults' => Contract::providerSnapshot($user),
            // Mise en demeure : contrats citables de chaque client ; contrat : factures du client et factures rattachées
            'customerContracts' => $contract->isDemandLetter()
                ? $customers->mapWithKeys(fn (Customer $c) => [$c->id => Contract::citableContractsFor($user->id, $c->id)])->filter(fn ($l) => $l->isNotEmpty())
                : null,
            'customerBills' => $contract->type === Contract::TYPE_CONTRACT && $contract->customer_id
                ? Bill::where('user_id', $user->id)->where('customer_id', $contract->customer_id)->where('is_cancelled', false)
                    ->orderByDesc('id')->limit(100)->get(['id', 'created_at', 'total', 'is_send', 'is_paid'])
                    ->map(fn (Bill $b) => ['id' => $b->id, 'number' => '#'.$b->displayNumber(), 'date' => $b->created_at->toDateString(), 'total' => round((float) $b->total, 2), 'is_send' => (bool) $b->is_send, 'is_paid' => (bool) $b->is_paid])
                : [],
            'linkedBillIds' => $contract->linkedBills()->pluck('bills.id'),
            // Soumission : factures générées à partir de la soumission
            'quoteBills' => $contract->isQuote()
                ? $contract->linkedBills()->get(['bills.id', 'bills.number', 'bills.created_at', 'bills.total', 'bills.is_send'])->map(fn (Bill $b) => ['id' => $b->id, 'number' => '#'.$b->displayNumber(), 'date' => $b->created_at->toDateString(), 'total' => round((float) $b->total, 2), 'is_send' => (bool) $b->is_send])
                : [],
            // Contrat : état de la signature électronique et historique des envois
            'signing' => ! $contract->isSignable() ? null : [
                'signatures'      => $contract->signatures->map->summary()->values(),
                'document_sha256' => $contract->document_sha256,
                'signed_at'       => $contract->signed_at,
                'signed_sha256'   => $contract->signed_pdf_sha256,
                'defaults'        => [
                    'name'          => ($contract->customer['person_name'] ?? null) ?: ($contract->customer['company'] ?? ''),
                    'email'         => $contract->customer['email'] ?? '',
                    'provider_name' => ($contract->provider['person_name'] ?? null) ?: $user->name,
                ],
            ],
            'sends' => $contract->sends()->get(['id', 'kind', 'to', 'cc', 'subject', 'created_at']),
            // Destinataires proposés pour l'envoi par courriel
            'sendDefaults' => [
                'to' => $contract->customer['email'] ?? '',
                'cc' => array_values(array_filter(array_map('trim', explode(';', (string) $contract->customerRecord?->emails_cc)))),
            ],
        ]);
    }

    public function update(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        $this->abortIfFinalized($contract);
        $isLetter = $contract->isDemandLetter();

        $rules = [
            'title'            => ['required', 'string', 'max:255'],
            'effective_date'   => [$isLetter ? 'required' : 'nullable', 'date'],
            'customer_id'      => [$isLetter ? 'required' : 'nullable', 'integer'],
            'clauses'          => ['present', 'array', 'max:100'],
            'clauses.*.uid'    => ['required', 'string', 'max:64'],
            'clauses.*.title'  => ['required', 'string', 'max:255'],
            'clauses.*.body'   => ['nullable', 'string', 'max:20000'],
            'clauses.*.source' => ['nullable', 'string', 'max:64'],
            'clauses.*.block'  => ['nullable', 'in:bills'],
        ];
        foreach (['provider', 'customer'] as $party) {
            $rules[$party] = ['required', 'array'];
            foreach (self::PARTY_FIELDS as $field) {
                $rules["{$party}.{$field}"] = ['nullable', 'string', 'max:255'];
            }
        }
        if ($contract->isQuote()) {
            $rules += [
                'meta'                  => ['required', 'array'],
                'meta.valid_days'       => ['required', 'integer', 'min:1', 'max:365'],
                'meta.lines'            => ['present', 'array', 'max:50'],
                'meta.lines.*.label'    => ['required', 'string', 'max:255'],
                'meta.lines.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
                'meta.lines.*.rate'     => ['required', 'numeric', 'min:0', 'max:10000000'],
            ];
        }
        if ($isLetter) {
            $rules += [
                'bill_ids'        => ['present', 'array'],
                'bill_ids.*'      => ['integer'],
                'meta'            => ['required', 'array'],
                'meta.delay_days' => ['required', 'integer', 'min:1', 'max:90'],
                'meta.delivery'   => ['nullable', 'string', 'max:255'],
                'meta.reserves'   => ['boolean'],
                'meta.place'      => ['nullable', 'string', 'max:255'],
                'meta.salutation' => ['nullable', 'string', 'max:255'],
                'related_contract_id' => ['nullable', 'integer'],
            ];
        }
        $data = $request->validate($rules);
        $customer = $this->ownedCustomer($data['customer_id'] ?? null);

        $attributes = [
            'title'          => $data['title'],
            'effective_date' => $data['effective_date'] ?? null,
            'customer_id'    => $customer?->id,
            'provider'       => $this->party($data['provider']),
            'customer'       => $this->party($data['customer']),
            'clauses'        => array_values(array_map(fn ($c) => array_filter([
                'uid'    => $c['uid'],
                'title'  => trim($c['title']),
                'body'   => HtmlSanitizer::clean($c['body'] ?? ''),
                'source' => $c['source'] ?? null,
                'block'  => $c['block'] ?? null,
            ], fn ($v, $k) => $v !== null || in_array($k, ['body', 'source'], true), ARRAY_FILTER_USE_BOTH), $data['clauses'])),
        ];

        if ($isLetter) {
            // Montants relus en base : seules les factures impayées de ce client peuvent être visées
            $attributes['bills'] = Contract::unpaidBillsFor($request->user()->id, $customer->id, $data['bill_ids'])->all();
            // Seul un contrat finalisé ou signé de ce client peut être cité
            $citable = Contract::citableContractsFor($request->user()->id, $customer->id)->pluck('id');
            $attributes['related_contract_id'] = $citable->contains($data['related_contract_id'] ?? null) ? (int) $data['related_contract_id'] : null;
            $attributes['meta'] = [
                'delay_days' => (int) $data['meta']['delay_days'],
                'delivery'   => $data['meta']['delivery'] ?? null,
                'reserves'   => (bool) ($data['meta']['reserves'] ?? false),
                'place'      => $data['meta']['place'] ?? null,
                'salutation' => $data['meta']['salutation'] ?? null,
            ];
        }

        if ($contract->isQuote()) {
            $attributes['meta'] = [
                'valid_days' => (int) $data['meta']['valid_days'],
                'lines'      => array_map(fn ($l) => ['label' => trim($l['label']), 'quantity' => round((float) $l['quantity'], 2), 'rate' => round((float) $l['rate'], 2)], $data['meta']['lines']),
            ];
        }

        $contract->update($attributes);

        return back()->with('success', __('Document enregistré.'));
    }

    public function finalize(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        $this->abortIfFinalized($contract);

        if (empty($contract->clauses)) {
            return back()->with('error', __('Ajoutez au moins une clause avant de finaliser le document.'));
        }
        if ($contract->isQuote() && $contract->quoteTotals()['subtotal'] <= 0) {
            return back()->with('error', __('Ajoutez au moins une ligne chiffrée avant de finaliser la soumission.'));
        }
        if ($contract->isDemandLetter() && empty($contract->bills)) {
            return back()->with('error', __('Sélectionnez au moins une facture impayée avant de finaliser la mise en demeure.'));
        }

        $contract->update(['status' => Contract::STATUS_FINALIZED, 'finalized_at' => now()]);

        return back()->with('success', __('Document finalisé : il n\'est plus modifiable.'));
    }

    public function duplicate(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        $user = $request->user();

        $copy = Contract::createFor($user, [
            'type'           => $contract->type,
            'customer_id'    => $contract->customer_id,
            'title'          => $contract->title,
            'effective_date' => now()->toDateString(),
            'provider'       => $contract->provider,
            'customer'       => $contract->customer,
            'clauses'        => array_map(fn ($c) => array_merge($c, ['uid' => (string) Str::uuid()]), $contract->clauses ?? []),
            // Mise en demeure : soldes recalculés à partir des factures encore impayées
            'bills'          => $contract->isDemandLetter() && $contract->customer_id
                ? Contract::unpaidBillsFor($user->id, $contract->customer_id, array_column($contract->bills ?? [], 'id'))->all()
                : null,
            'meta'           => $contract->meta,
            'related_contract_id' => $contract->related_contract_id,
        ]);

        return to_route($this->routePrefix($contract->type).'.edit', $copy)->with('success', __('Document dupliqué : vous modifiez la copie.'));
    }

    public function destroy(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        abort_if($contract->isFinalized(), 403, __('Un document finalisé ne peut pas être supprimé.'));

        $contract->delete();

        return to_route($this->routePrefix($contract->type))->with('success', __('Document supprimé.'));
    }

    public function pdf(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);

        // Contrat signé : la version signée (avec certificat) fait foi
        if ($contract->isSigned() && $contract->signed_pdf_path) {
            return to_route('contracts.signature.signedPdf', $contract);
        }

        return Pdf::loadView($this->pdfView($contract), ['contract' => $contract])->download($this->pdfName($contract));
    }

    /** Soumission finalisée ou acceptée : ouvre le formulaire de facture prérempli (lignes et client) */
    public function toBill(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        abort_unless($contract->isQuote() && $contract->isFinalized(), 403, __('Finalisez la soumission avant de la convertir en facture.'));
        if (! $contract->customer_id) {
            return back()->with('error', __('Associez un client à la soumission avant de la convertir en facture.'));
        }

        return to_route('bills.create', ['quote' => $contract->id]);
    }

    /** Rattache des factures du client à un contrat (quel que soit son statut : le contenu du contrat ne change pas) */
    public function syncBills(Request $request, Contract $contract)
    {
        $this->authorizeOwner($request, $contract);
        abort_unless($contract->type === Contract::TYPE_CONTRACT, 404);
        $data = $request->validate(['bill_ids' => ['present', 'array'], 'bill_ids.*' => ['integer']]);

        $ids = $contract->customer_id
            ? Bill::where('user_id', $request->user()->id)->where('customer_id', $contract->customer_id)->whereIn('id', $data['bill_ids'])->pluck('id')
            : collect();
        $contract->linkedBills()->sync($ids);

        return back()->with('success', __('Factures rattachées au contrat mises à jour.'));
    }

    /** Envoi par courriel d'un document finalisé (PDF joint) ; chaque envoi est historisé */
    public function send(Request $request, Contract $contract, ContractSigning $signing)
    {
        $this->authorizeOwner($request, $contract);
        abort_unless($contract->isFinalized(), 403, __('Finalisez le document avant de l\'envoyer.'));

        $data = $request->validate([
            'to'      => ['required', 'email', 'max:255'],
            'cc'      => ['nullable', 'array', 'max:5'],
            'cc.*'    => ['email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);
        $cc = array_values(array_unique(array_filter($data['cc'] ?? [])));

        if ($contract->isSigned() && $contract->signed_pdf_path) {
            [$content, $name] = [Storage::disk('local')->get($contract->signed_pdf_path), $contract->reference.'-signe.pdf'];
        } else {
            [$content, $name] = [Pdf::loadView($this->pdfView($contract), ['contract' => $contract])->output(), $this->pdfName($contract)];
        }

        $mail = new LegalDocumentMail($contract, $content, $name, $data['message'] ?? null, $signing->customerLocale($contract));
        Mail::to($data['to'])->cc($cc)->send($mail);
        $signing->logSend($contract, $request->user(), DocumentSend::KIND_DOCUMENT, $data['to'], $mail->subjectLine(), $cc ? implode(', ', $cc) : null);

        return back()->with('success', __('Document envoyé à :email.', ['email' => $data['to']]));
    }

    private function pdfView(Contract $contract): string
    {
        return $contract->isDemandLetter() ? 'pdf.demand_letter' : 'pdf.contract';
    }

    private function pdfName(Contract $contract): string
    {
        $party = Str::slug(($contract->customer['company'] ?? null) ?: ($contract->customer['person_name'] ?? '')) ?: 'client';

        return sprintf('%s_%s_%s.pdf', Contract::TYPES[$contract->type]['file'], $contract->reference, $party);
    }

    // --- Bibliothèque de clauses personnelles (une par type de document) ---

    public function storeClause(Request $request)
    {
        $type = $this->type($request);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000']]);
        $user = $request->user();

        $clause = $user->contractClauses()->create([
            'type'  => $type,
            'title' => trim($data['title']),
            'body'  => HtmlSanitizer::clean($data['body']),
            'order' => (int) $user->contractClauses()->where('type', $type)->max('order') + 1,
        ]);

        return back()->with('success', __('Clause « :title » ajoutée à votre bibliothèque.', ['title' => $clause->title]));
    }

    public function updateClause(Request $request, ContractClause $clause)
    {
        abort_if($clause->user_id !== auth()->id() || $clause->type !== $this->type($request), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000']]);

        $clause->update(['title' => trim($data['title']), 'body' => HtmlSanitizer::clean($data['body'])]);

        return back()->with('success', __('Clause mise à jour.'));
    }

    public function destroyClause(Request $request, ContractClause $clause)
    {
        abort_if($clause->user_id !== auth()->id() || $clause->type !== $this->type($request), 403);
        $clause->delete();

        return back()->with('success', __('Clause retirée de votre bibliothèque.'));
    }

    // ---

    /**
     * Mise en demeure : toutes les factures impayées du client visées, contrat de référence choisi automatiquement
     * (paragraphe « Contrat de référence » ajouté après le rappel des faits s'il y en a un).
     */
    private function letterDefaults(\App\Models\User $user, Customer $customer, bool $essentials): array
    {
        $library = Contract::libraryFor(Contract::TYPE_DEMAND_LETTER);
        $provider = Contract::providerSnapshot($user);
        $bills = Contract::unpaidBillsFor($user->id, $customer->id)->all();
        $relatedId = Contract::defaultRelatedContract($user->id, $customer->id, array_column($bills, 'id'));

        $clauses = [];
        if ($essentials) {
            foreach ($library::ESSENTIALS as $key) {
                $clauses[] = $this->clauseFromGeneric($library::find($key));
                if ($key === 'facts' && $relatedId) {
                    $clauses[] = $this->clauseFromGeneric($library::find('contract_reference'));
                }
            }
        }

        return [
            'provider'            => $provider,
            'clauses'             => $clauses,
            'bills'               => $bills,
            'related_contract_id' => $relatedId,
            'meta'                => array_merge(Contract::DEMAND_LETTER_META, ['place' => $provider['city']]),
        ];
    }

    private function party(array $input): array
    {
        return collect(self::PARTY_FIELDS)->mapWithKeys(fn ($f) => [$f => filled($input[$f] ?? null) ? trim($input[$f]) : null])->all();
    }

    private function clauseFromGeneric(array $clause): array
    {
        return array_filter([
            'uid'    => (string) Str::uuid(),
            'title'  => $clause['title'],
            'body'   => $clause['body'],
            'source' => 'generic:'.$clause['key'],
            'block'  => $clause['block'] ?? null,
        ], fn ($v) => $v !== null);
    }
}
