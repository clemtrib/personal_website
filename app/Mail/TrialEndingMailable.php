<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TrialEndingMailable extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user, public int $daysLeft) {}

    public function build()
    {
        return $this->subject("Votre essai se termine dans {$this->daysLeft} jour" . ($this->daysLeft > 1 ? 's' : ''))
            ->view('email.trial_ending')
            ->with([
                'name'       => $this->user->name,
                'daysLeft'   => $this->daysLeft,
                'pricingUrl' => route('subscription.pricing'),
            ]);
    }
}
