<?php

namespace App\Console\Commands;

use App\Mail\TrialEndingMailable;
use App\Mail\TrialExpiredMailable;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTrialReminders extends Command
{
    protected $signature = 'trial:reminders';
    protected $description = 'Send trial ending and expired emails';

    public function handle(): void
    {
        // J-3 : essai se termine dans 3 jours
        User::whereNotNull('trial_ends_at')
            ->whereDate('trial_ends_at', now()->addDays(3)->toDateString())
            ->whereDoesntHave('subscriptions', fn ($q) => $q->where('stripe_status', 'active'))
            ->each(fn (User $user) => Mail::to($user->email)->send(new TrialEndingMailable($user, 3)));

        // J-1 : essai se termine demain
        User::whereNotNull('trial_ends_at')
            ->whereDate('trial_ends_at', now()->addDay()->toDateString())
            ->whereDoesntHave('subscriptions', fn ($q) => $q->where('stripe_status', 'active'))
            ->each(fn (User $user) => Mail::to($user->email)->send(new TrialEndingMailable($user, 1)));

        // J+1 : essai expiré hier, pas d'abonnement
        User::whereNotNull('trial_ends_at')
            ->whereDate('trial_ends_at', now()->subDay()->toDateString())
            ->whereDoesntHave('subscriptions', fn ($q) => $q->where('stripe_status', 'active'))
            ->each(fn (User $user) => Mail::to($user->email)->send(new TrialExpiredMailable($user)));
    }
}
