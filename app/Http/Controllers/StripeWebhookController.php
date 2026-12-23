<?php

namespace App\Http\Controllers;

use App\Mail\BillPaidNotification;
use App\Models\Bill;
use App\Models\User;
use App\Services\StripePaymentLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        match ($event->type) {
            'checkout.session.completed' => $this->handleCheckoutCompleted($event->data->object),
            'payment_intent.succeeded'   => $this->handlePaymentIntentSucceeded($event->data->object),
            default => null,
        };

        return response()->json(['status' => 'ok']);
    }

    private function handleCheckoutCompleted(object $session): void
    {
        $billId = $session->metadata->bill_id ?? null;
        if (!$billId) {
            return;
        }

        if (($session->payment_status ?? 'paid') !== 'paid') {
            return;
        }

        $bill = Bill::find($billId);
        if (!$bill) {
            return;
        }

        $payment = $bill->recordStripePayment(
            $session->id ?? null,
            $session->payment_intent ?? null,
            (int) ($session->amount_total ?? 0),
        );

        if ($payment) {
            app(StripePaymentLinkService::class)->syncPaymentLinks($bill);
            Log::info("Paiement Stripe historisé pour la facture #{$bill->id} ({$payment->amount} $).");
            $this->notifyOwner($bill);
        }
    }

    private function handlePaymentIntentSucceeded(object $paymentIntent): void
    {
        $bill = Bill::where('stripe_payment_intent_id', $paymentIntent->id)->first();
        if (!$bill) {
            return;
        }

        $payment = $bill->recordStripePayment(null, $paymentIntent->id, (int) ($paymentIntent->amount_received ?? 0));
        if ($payment) {
            app(StripePaymentLinkService::class)->syncPaymentLinks($bill);
            $this->notifyOwner($bill);
        }
    }

    private function notifyOwner(Bill $bill): void
    {
        $owner = User::find($bill->user_id);
        if ($owner?->email) {
            Mail::to($owner->email)->send(new BillPaidNotification($bill));
        }
    }
}
