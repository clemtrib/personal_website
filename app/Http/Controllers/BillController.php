<?php

namespace App\Http\Controllers;

use App\Services\Locales;
use Inertia\Inertia;
use App\Mail\BillBalanceMailable;
use App\Mail\BillMailable;
use App\Mail\BillReminderMailable;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\User;
use App\Models\BillDetail;
use App\Models\Contract;
use App\Models\Customer;
use App\Services\BillPdfService;
use App\Services\StripePaymentLinkService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BillController extends Controller
{

    const VALIDATION_RULES_GENERATE_INVOICE = [
        'customer_id'        => 'required|integer|min:0',
        'date_range'         => ['required', 'array', 'size:2'],
        'date_range.*'       => ['required', 'date_format:Y-m-d'],
        'lines'              => ['required', 'array', 'min:1'],
        'lines.*.label'      => ['required', 'string', 'max:255'],
        'lines.*.quantity'   => ['required', 'numeric', 'min:0.01'],
        'lines.*.rate'       => ['required', 'numeric', 'min:0'],
        'quote_id'           => ['nullable', 'integer'],
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $bills = Bill::query()
            ->where('user_id', auth()->id())
            ->where('is_cancelled', 0)
            ->with(['customer:id,auto_reminder,communication_language', 'payments', 'contracts' => fn ($q) => $q->select('contracts.id', 'contracts.type', 'contracts.number')])
            ->when($request->customer, function ($query, $customer) {
                $query->where('customer_id', $customer);
            })
            // Filtre par numéro de facture (numérotation propre à l'utilisateur)
            ->when($request->id, function ($query, $id) {
                $query->where('number', ltrim(trim((string) $id), '#'));
            })
            ->when($request->start_date && $request->end_date, function ($query) use ($request) {
                // Groupé : sans parenthèses, le OR annulerait le filtre user_id (factures des autres comptes)
                $query->where(fn ($q) => $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date]));
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $bills->getCollection()->transform(fn($b) => array_merge($b->toArray(), [
            'amount_paid'            => round((float) $b->payments->sum('amount'), 2),
            'amount_due'             => max(0, round((float) $b->total - (float) $b->payments->sum('amount'), 2)),
            'stripe_payment_link'    => $b->stripe_payment_link,
            'stripe_balance_payment_link' => $b->stripe_balance_payment_link,
            'stripe_balance_amount'  => $b->stripe_balance_amount !== null ? (float) $b->stripe_balance_amount : null,
            'balance_link_sent_at'   => $b->balance_link_sent_at?->toIso8601String(),
            'customer_auto_reminder' => $b->customer?->auto_reminder ?? false,
            'customer'               => null,
            'contracts'              => $b->contracts->map(fn ($c) => ['id' => $c->id, 'type' => $c->type, 'reference' => $c->reference])->values(),
        ]));

        $user = auth()->user();

        return Inertia::render('Bills', [
            'customers'       => Customer::where('user_id', auth()->id())->orderBy('name', 'ASC')->get(['id', 'name']),
            'filters'         => $request->only(['customer', 'id', 'start_date', 'end_date']),
            'bills'           => $bills,
            'reminder_delay_1' => $user->reminder_delay_1,
            'reminder_delay_2' => $user->reminder_delay_2,
        ]);
    }

    /**
     *
     */
    public function create(Request $request)
    {
        // Conversion d'une soumission finalisée ou acceptée : client et lignes préremplis
        $quote = $request->integer('quote')
            ? Contract::where('user_id', auth()->id())->ofType(Contract::TYPE_QUOTE)->whereIn('status', [Contract::STATUS_FINALIZED, Contract::STATUS_SIGNED])->find($request->integer('quote'))
            : null;

        return Inertia::render('BillsForm', [
            'customers' => Customer::where('user_id', auth()->id())->orderBy('name', 'ASC')->get(),
            'default_label' => auth()->user()->billing_product_name,
            'prefill' => $quote ? [
                'quote_id'        => $quote->id,
                'quote_reference' => $quote->reference,
                'customer_id'     => $quote->customer_id,
                'lines'           => array_map(fn ($l) => ['label' => $l['label'], 'quantity' => (float) $l['quantity'], 'rate' => (float) $l['rate']], ($quote->meta ?? [])['lines'] ?? []),
            ] : null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, BillPdfService $pdfService, StripePaymentLinkService $linkService)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES_GENERATE_INVOICE);

        $customer = Customer::where('user_id', auth()->id())->findOrFail($validatedData['customer_id']);

        // Générer un hash unique de 16 caractères
        do {
            $hash = Str::random(128);
        } while (Bill::where('hash', $hash)->exists());

        try {

            $user = auth()->user();
            $bill = new Bill();
            $bill->user_id = $user->id;
            $bill->customer_id = $customer->id;
            $bill->hash = $hash;
            $bill->start_date = $validatedData['date_range'][0];
            $bill->end_date = $validatedData['date_range'][1];
            $bill->provider_name = $user->billing_name ?: $user->name;
            $bill->provider_person_name = $user->billing_person_name ?? '';
            $bill->provider_address_line_1 = $user->billing_address_line_1 ?? '';
            $bill->provider_address_line_2 = $user->billing_address_line_2 ?? '';
            $bill->provider_zip_code = $user->billing_zip_code ?? '';
            $bill->provider_city = $user->billing_city ?? '';
            $bill->provider_province = $user->billing_province ?? '';
            $bill->provider_country = $user->billing_country ?? '';
            $bill->provider_logo = $user->billing_logo ?? '';
            $bill->provider_phone = $user->billing_phone ?? '';
            $bill->provider_mail = $user->email;
            $bill->provider_website = $user->billing_website ?? '';
            $bill->payment_instructions = $user->billing_payment_instructions ?? '';
            $bill->customer_name = $customer->name;
            $bill->customer_company = $customer->company ?? '';
            $bill->customer_address_line_1 = $customer->address_line_1 ?? '';
            $bill->customer_address_line_2 = $customer->address_line_2 ?? '';
            $bill->customer_zip_code = $customer->zip_code ?? '';
            $bill->customer_city = $customer->city ?? '';
            $bill->customer_province = $customer->province ?? '';
            $bill->customer_country = $customer->country ?? '';
            $subtotal = collect($validatedData['lines'])->sum(fn($l) => $l['quantity'] * $l['rate']);
            $bill->subtotal = round($subtotal, 2);
            $bill->id_tps = $user->no_tps ?: null;
            $bill->id_tvq = $user->no_tvq ?: null;
            $bill->tps = $bill->id_tps && $bill->id_tvq ? round($bill->subtotal * 0.05, 2) : null;
            $bill->tvq = $bill->id_tps && $bill->id_tvq ? round($bill->subtotal * 0.09975, 2) : null;
            $bill->total = $bill->subtotal + ($bill->tps ?? 0) + ($bill->tvq ?? 0);
            $bill->save();

            // Générer le lien de paiement Stripe — après save() pour avoir l'id
            // (non critique : la facture est créée sans lien en cas d'échec)
            if ($paymentLink = $linkService->create($bill, (float) $bill->total)) {
                $bill->stripe_payment_link = $paymentLink->url;
                $bill->stripe_payment_link_id = $paymentLink->id;
                $bill->save();
            }

            foreach ($validatedData['lines'] as $line) {
                $lineTotal = round($line['quantity'] * $line['rate'], 2);
                BillDetail::create([
                    'bill_id'  => $bill->id,
                    'product'  => $line['label'],
                    'price'    => $line['rate'],
                    'quantity' => $line['quantity'],
                    'total'    => $lineTotal,
                ]);
            }

            // Facture issue d'une soumission : lien conservé (affiché sur la facture et sur la soumission)
            if (! empty($validatedData['quote_id'])) {
                Contract::where('user_id', $user->id)->ofType(Contract::TYPE_QUOTE)->find($validatedData['quote_id'])?->linkedBills()->syncWithoutDetaching([$bill->id]);
            }

            return to_route('bills')->with('success', __('Facture créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     *
     */
    public function downloadInvoice(Bill $bill, BillPdfService $pdfService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        $pdfPath = $pdfService->generate($bill);

        // Pour afficher dans le navigateur :
        return response()->file(
            $pdfPath,
            [
                'Content-Type' => 'application/pdf',
                // "inline" pour affichage, "attachment" pour téléchargement
                'Content-Disposition' => 'inline; filename="' . basename($pdfPath) . '"'
            ]
        );
    }

    /**
     *
     */
    public function sendByMail(Bill $bill, BillPdfService $pdfService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        $bill->is_send = true;
        if (!$bill->sent_at) {
            $bill->sent_at = now();
        }

        try {
            $pdfPath = $pdfService->generate($bill);
            $r = Mail::to($bill->customer->email);
            if ($bill->customer->emails_cc) {
                $r->cc(explode(';', $bill->customer->emails_cc));
            }
            if (config('site.billing.email')) {
                $r->bcc(config('site.billing.email'));
            }
            $r->send(new BillMailable($bill, $pdfPath));
            if ($r) {
                $bill->save();
            }
            return to_route('bills')->with('success', __('Email envoyé'));
        } catch (\Exception $e) {
            return back()->with('error',  $e->getMessage());
        }
    }

    /**
     * Envoie manuellement une relance (1 ou 2) pour une facture impayée.
     */
    public function sendReminder(Bill $bill, int $reminderNumber, BillPdfService $pdfService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        // Aucune relance dès qu'un paiement (même partiel) a été enregistré
        abort_if($bill->payment_status !== Bill::STATUS_UNPAID || $bill->is_cancelled, 422);
        abort_if(!$bill->is_send || !$bill->sent_at, 422);
        abort_if($reminderNumber !== 1 && $reminderNumber !== 2, 422);

        $user = User::find($bill->user_id);
        $customer = $bill->customer;
        $language = app(Locales::class)->communicationCode($customer->communication_language);
        $message = $user->reminderMessageFor($language);

        try {
            $pdfPath = $pdfService->generate($bill);
            $r = Mail::to($customer->email);
            if ($customer->emails_cc) {
                $r->cc(explode(';', $customer->emails_cc));
            }
            if (config('site.billing.email')) {
                $r->bcc(config('site.billing.email'));
            }
            $r->send(new BillReminderMailable($bill, $pdfPath, $reminderNumber, $language, $message));

            if ($reminderNumber === 1) {
                $bill->first_reminder_sent_at = now();
            } else {
                $bill->second_reminder_sent_at = now();
            }
            $bill->save();

            return to_route('bills')->with('success', __('Relance #:number envoyée', ['number' => $reminderNumber]));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Enregistre un paiement (complet ou partiel) dans l'historique de la facture.
     */
    public function storePayment(Request $request, Bill $bill, StripePaymentLinkService $linkService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);

        if ($bill->is_cancelled) {
            return back()->with('error', __('Impossible d\'enregistrer un paiement sur une facture annulée'));
        }
        if ($bill->payment_status === Bill::STATUS_PAID) {
            return back()->with('error', __('Cette facture est déjà entièrement payée'));
        }

        $validated = $request->validate([
            'type'    => ['required', Rule::in(BillPayment::TYPES)],
            'amount'  => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'paid_at' => ['required', 'date_format:Y-m-d'],
            'method'  => ['required', Rule::in(BillPayment::METHODS)],
            'note'    => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $bill->recordPayment($validated);
            $linkService->syncPaymentLinks($bill);

            return back()->with('success', $validated['type'] === BillPayment::TYPE_FULL
                ? __('Paiement enregistré : facture payée')
                : __('Paiement partiel enregistré'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Envoie au client le lien Stripe pour le solde restant (facture payée partiellement).
     */
    public function sendBalance(Bill $bill, BillPdfService $pdfService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        abort_if($bill->is_cancelled || $bill->payment_status !== Bill::STATUS_PARTIAL, 422);
        abort_if(!$bill->stripe_balance_payment_link, 422);

        $customer = $bill->customer;
        if (!$customer?->email) {
            return back()->with('error', __('Le client n\'a pas d\'adresse email'));
        }
        $language = app(Locales::class)->communicationCode($customer->communication_language);

        try {
            $pdfPath = $pdfService->generate($bill);
            $r = Mail::to($customer->email);
            if ($customer->emails_cc) {
                $r->cc(explode(';', $customer->emails_cc));
            }
            if (config('site.billing.email')) {
                $r->bcc(config('site.billing.email'));
            }
            $r->send(new BillBalanceMailable($bill, $pdfPath, $language, $bill->amountPaid()));

            $bill->balance_link_sent_at = now();
            $bill->save();

            return back()->with('success', __('Lien du solde envoyé au client'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Supprime un paiement saisi par erreur (les paiements Stripe ne sont pas supprimables).
     */
    public function destroyPayment(Bill $bill, BillPayment $payment, StripePaymentLinkService $linkService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        abort_if($payment->bill_id !== $bill->id, 404);
        abort_if($payment->method === BillPayment::METHOD_STRIPE && $payment->stripe_session_id, 422);

        try {
            DB::transaction(function () use ($bill, $payment) {
                $payment->delete();
                $bill->refreshPaymentStatus();
            });
            $linkService->syncPaymentLinks($bill);

            return back()->with('success', __('Paiement supprimé'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bill $bill, StripePaymentLinkService $linkService)
    {
        abort_if($bill->user_id !== auth()->id(), 403);
        $bill->is_cancelled = true;
        try {
            $bill->save();
            $linkService->syncPaymentLinks($bill); // désactive les liens Stripe de la facture annulée
            return to_route('bills')->with('success', __('Facture annulée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error',  $e->getMessage());
        }
    }

    /**
     * Exporte un CSV des factures non annulées pour une année donnée.
     */
    public function exportYearlyCsv(Request $request, $year)
    {
        $bills = Bill::query()
            ->where('user_id', auth()->id())
            ->where('is_cancelled', 0)
            ->whereYear('created_at', $year)
            ->select(['id', 'number', 'customer_name', 'customer_company', 'subtotal', 'tps', 'tvq', 'total', 'is_paid', 'payment_status', 'created_at'])
            ->withSum('payments', 'amount')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=bills-export-{$year}.csv",
        ];

        $callback = function () use ($bills) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['numero', 'date', 'customer_name', 'customer_company', 'subtotal', 'tps', 'tvq', 'total', 'statut_paiement', 'montant_recu']);

            foreach ($bills as $bill) {
                fputcsv($file, [
                    $bill->displayNumber(),
                    $bill->created_at->format('Y-m-d'),
                    $bill->customer_name,
                    $bill->customer_company,
                    $bill->subtotal,
                    $bill->tps,
                    $bill->tvq,
                    $bill->total,
                    match ($bill->payment_status) {
                        Bill::STATUS_PAID    => __('Payée'),
                        Bill::STATUS_PARTIAL => __('Payée partiellement'),
                        default              => 'En attente',
                    },
                    number_format((float) ($bill->payments_sum_amount ?? 0), 2, '.', ''),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
