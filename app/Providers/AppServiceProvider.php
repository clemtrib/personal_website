<?php

namespace App\Providers;

use App\Listeners\HandleSubscriptionPaymentFailed;
use App\Services\Locales;
use Illuminate\Support\Facades\Event;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Locales::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Paiement d'abonnement en échec (past_due) : l'accès reste ouvert pendant les nouvelles tentatives
        // de Stripe (Smart Retries). Si elles échouent, Stripe passe l'abonnement en « unpaid » ou l'annule :
        // le compte bascule alors en lecture seule (EnsureSubscribed).
        Cashier::keepPastDueSubscriptionsActive();

        Event::listen(WebhookReceived::class, HandleSubscriptionPaymentFailed::class);

        Inertia::share([
            'googleToken' => fn () => Session::get('google_token'),
        ]);
    }

}
