<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\Customer;
use App\Support\HtmlSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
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
                ->get(['id', 'type', 'number', 'title', 'status', 'customer', 'bills', 'updated_at', 'finalized_at'])
                ->map(fn (Contract $c) => [
                    'id'            => $c->id,
                    'reference'     => $c->reference,
                    'title'         => $c->title,
                    'status'        => $c->status,
                    'customer_name' => ($c->customer['company'] ?? null) ?: ($c->customer['person_name'] ?? null),
                    'amount_due'    => $c->isDemandLetter() ? $c->amountDue() : null,
                    'updated_at'    => $c->updated_at,
                ]),
            'customers'     => $customers,
            'default_title' => __(self::DEFAULT_TITLES[$type]),
        ]);
    }

    public function store(Request $request)
    {
        $type = $this->type($request);
        $isLetter = $type === Contract::TYPE_DEMAND_LETTER;

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'customer_id' => [$isLetter ? 'required' : 'nullable', 'integer'],
            'essentials'  => ['boolean'],
        ]);
        $user = $request->user();
        $customer = $this->ownedCustomer($data['customer_id'] ?? null);
        $library = Contract::libraryFor($type);

        $clauses = ($data['essentials'] ?? false)
            ? array_map(fn ($key) => $this->clauseFromGeneric($library::find($key)), $library::ESSENTIALS)
            : [];

        $provider = Contract::providerSnapshot($user);
        $contract = Contract::createFor($user, [
            'type'           => $type,
            'customer_id'    => $customer?->id,
            'title'          => $data['title'],
            'effective_date' => now()->toDateString(),
            'provider'       => $provider,
            'customer'       => Contract::customerSnapshot($customer),
            'clauses'        => $clauses,
            // Mise en demeure : toutes les factures impayées du client sont visées par défaut
            'bills'          => $isLetter ? Contract::unpaidBillsFor($user->id, $customer->id)->all() : null,
            'meta'           => $isLetter ? array_merge(Contract::DEMAND_LETTER_META, ['place' => $provider['city']]) : null,
        ]);

        return to_route($this->routePrefix($type).'.edit', $contract);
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
                'meta'   => $contract->isDemandLetter() ? array_merge(Contract::DEMAND_LETTER_META, $contract->meta ?? []) : null,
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
            $attributes['meta'] = [
                'delay_days' => (int) $data['meta']['delay_days'],
                'delivery'   => $data['meta']['delivery'] ?? null,
                'reserves'   => (bool) ($data['meta']['reserves'] ?? false),
                'place'      => $data['meta']['place'] ?? null,
                'salutation' => $data['meta']['salutation'] ?? null,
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

        $party = Str::slug(($contract->customer['company'] ?? null) ?: ($contract->customer['person_name'] ?? '')) ?: 'client';
        $prefix = $contract->isDemandLetter() ? 'mise-en-demeure' : 'contrat';

        return Pdf::loadView($contract->isDemandLetter() ? 'pdf.demand_letter' : 'pdf.contract', ['contract' => $contract])
            ->download(sprintf('%s_%s_%s.pdf', $prefix, $contract->reference, $party));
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
