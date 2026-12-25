<?php

namespace App\Listeners;

use App\Mail\SubscriptionPaymentFailedMailable;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Webhook Cashier `invoice.payment_failed` (abonnement) : prévient l'abonné une fois par tentative échouée
 * (Stripe renvoie parfois le même événement), avec un lien vers le portail de facturation.
 */
class HandleSubscriptionPaymentFailed
{
    public function handle(WebhookReceived $event): void
    {
        if (($event->payload['type'] ?? null) !== 'invoice.payment_failed') {
            return;
        }

        $invoice = $event->payload['data']['object'] ?? [];
        if (empty($invoice['subscription']) && empty($invoice['parent']['subscription_details'])) {
            return; // pas une facture d'abonnement
        }

        $user = Cashier::findBillable($invoice['customer'] ?? null);
        if (! $user instanceof User || ! $user->email) {
            return;
        }

        $key = sprintf('subscription-payment-failed:%s:%s', $invoice['id'] ?? '', $invoice['attempt_count'] ?? 0);
        if (! Cache::add($key, true, now()->addDays(7))) {
            return;
        }

        $nextAttempt = ! empty($invoice['next_payment_attempt']) ? now()->setTimestamp((int) $invoice['next_payment_attempt']) : null;

        Mail::to($user->email)->send(new SubscriptionPaymentFailedMailable(
            $user,
            ((int) ($invoice['amount_due'] ?? 0)) / 100,
            strtoupper((string) ($invoice['currency'] ?? 'cad')),
            $nextAttempt,
        ));
    }
}
