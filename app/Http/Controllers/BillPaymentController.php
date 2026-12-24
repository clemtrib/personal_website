<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\User;
use App\Services\StripePaymentLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Stripe\StripeClient;

class BillPaymentController extends Controller
{
    public function confirm(string $hash, Request $request)
    {
        $bill = Bill::where('hash', $hash)->firstOrFail();

        // Si la session Stripe est passée en query param, vérifier directement
        // (fonctionne même si le webhook n'a pas encore été reçu)
        if (!$bill->is_paid && $request->filled('session_id')) {
            $owner = User::find($bill->user_id);
            if ($owner?->payment_stripe_secret_key) {
                try {
                    $stripe = new StripeClient($owner->payment_stripe_secret_key);
                    $session = $stripe->checkout->sessions->retrieve($request->session_id);

                    $sessionBillId = $session->metadata->bill_id ?? null;
                    // Montant attendu : total de la facture, ou solde restant pour un lien « solde »
                    $isBalanceLink = ($session->metadata->kind ?? null) === StripePaymentLinkService::KIND_BALANCE;
                    $expectedAmount = $isBalanceLink && $bill->stripe_balance_amount !== null
                        ? (int) round($bill->stripe_balance_amount * 100)
                        : (int) round($bill->total * 100);

                    if ($session->payment_status === 'paid'
                        && (int) $sessionBillId === $bill->id
                        && $session->amount_total === $expectedAmount) {
                        if ($bill->recordStripePayment($session->id ?? $request->session_id, $session->payment_intent ?? null, (int) $session->amount_total)) {
                            app(StripePaymentLinkService::class)->syncPaymentLinks($bill);
                        }
                        $bill->refresh();
                        Log::info("Facture #{$bill->id} : paiement Stripe historisé via session directe.");
                    } elseif ($session->payment_status === 'paid') {
                        Log::warning("Session Stripe {$request->session_id} payée mais ne correspond pas à la facture #{$bill->id} (bill_id ou montant différent).");
                    }
                } catch (\Exception $e) {
                    // Non critique
                }
            }
        }

        return Inertia::render('Bills/PaymentConfirm', [
            'bill' => [
                'id'            => $bill->id,
                'number'        => $bill->displayNumber(),
                'customer_name' => $bill->customer_name,
                'total'         => $bill->total,
                'is_paid'       => $bill->is_paid,
            ],
        ]);
    }
}
