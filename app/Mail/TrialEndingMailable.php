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
        return $this->subject(trans_choice('Votre essai se termine dans :count jour|Votre essai se termine dans :count jours', $this->daysLeft))
            ->view('email.trial_ending')
            ->with([
                'name'       => $this->user->name,
                'daysLeft'   => $this->daysLeft,
                'pricingUrl' => route('subscription.pricing'),
            ]);
    }
}
