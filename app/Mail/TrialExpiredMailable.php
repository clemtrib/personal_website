<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TrialExpiredMailable extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user) {}

    public function build()
    {
        return $this->subject(__('Votre période d\'essai est terminée'))
            ->view('email.trial_expired')
            ->with([
                'name'       => $this->user->name,
                'pricingUrl' => route('subscription.pricing'),
            ]);
    }
}
