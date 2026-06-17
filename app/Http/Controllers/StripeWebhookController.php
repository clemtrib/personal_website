<?php

namespace App\Http\Controllers;

use App\Mail\BillPaidNotification;
use App\Models\Bill;
use App\Models\User;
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

        $bill = Bill::find($billId);
        if ($bill && !$bill->is_paid) {
            $bill->is_paid = true;
            $bill->stripe_payment_intent_id = $session->payment_intent ?? null;
            $bill->save();

            Log::info("Facture #{$bill->id} marquée comme payée via Stripe.");
            $this->notifyOwner($bill);
        }
    }

    private function handlePaymentIntentSucceeded(object $paymentIntent): void
    {
        $bill = Bill::where('stripe_payment_intent_id', $paymentIntent->id)->first();
        if ($bill && !$bill->is_paid) {
            $bill->is_paid = true;
            $bill->save();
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
