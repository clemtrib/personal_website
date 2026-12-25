<?php

namespace App\Mail;

use App\Models\User;
use App\Services\Locales;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Carbon;

/** Échec du paiement de l'abonnement : mettre à jour le moyen de paiement avant la suspension */
class SubscriptionPaymentFailedMailable extends Mailable
{
    public function __construct(
        public User $user,
        public float $amount,
        public string $currency,
        public ?Carbon $nextAttempt,
    ) {
        $this->locale($user->locale ?: app(Locales::class)->defaultCode());
    }

    public function build()
    {
        return $this->subject(__('Échec du paiement de votre abonnement'))
            ->view('email.subscription_payment_failed')
            ->with([
                'name'        => $this->user->name,
                'amount'      => Locales::money($this->amount),
                'nextAttempt' => $this->nextAttempt?->translatedFormat('j F Y'),
                'portalUrl'   => route('subscription.portal'),
                'appName'     => config('app.name'),
            ]);
    }
}
