<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WelcomeMailable extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user) {}

    public function build()
    {
        return $this->subject(__('Bienvenue sur :app 🎉', ['app' => config('app.name')]))
            ->view('email.welcome')
            ->with([
                'name'        => $this->user->name,
                'trialEndsAt' => $this->user->trial_ends_at?->format('d/m/Y'),
                'dashboardUrl' => route('dashboard'),
                'pricingUrl'  => route('subscription.pricing'),
            ]);
    }
}
