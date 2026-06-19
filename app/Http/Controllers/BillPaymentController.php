<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\User;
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
                    $expectedAmount = (int) round($bill->total * 100);

                    if ($session->payment_status === 'paid'
                        && (int) $sessionBillId === $bill->id
                        && $session->amount_total === $expectedAmount) {
                        $bill->is_paid = true;
                        $bill->stripe_payment_intent_id = $session->payment_intent ?? null;
                        $bill->save();
                        Log::info("Facture #{$bill->id} marquée payée via session Stripe directe.");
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
                'customer_name' => $bill->customer_name,
                'total'         => $bill->total,
                'is_paid'       => $bill->is_paid,
            ],
        ]);
    }
}
