<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * Page de tarification (accessible sans abonnement actif)
     */
    public function pricing()
    {
        $user = auth()->user();
        $isSubscribed = false;
        $trialDaysLeft = null;
        $subscription = null;

        if ($user) {
            try {
                $isSubscribed  = $user->subscribed('default');
                $subscription  = $user->subscription('default');
                $trialEndsAt   = $user->trial_ends_at;
                $trialDaysLeft = $trialEndsAt && $trialEndsAt->isFuture()
                    ? (int) now()->diffInDays($trialEndsAt, false)
                    : null;
            } catch (\Exception) {
                // subscriptions table may not exist yet
            }
        }

        return Inertia::render('Subscription/Pricing', [
            'isSubscribed'  => $isSubscribed,
            'trialDaysLeft' => $trialDaysLeft,
            'plan' => $subscription?->stripe_price ?? null,
            'plans' => [
                [
                    'id' => 'starter_monthly',
                    'name' => 'Starter',
                    'interval' => 'month',
                    'price' => 9,
                    'key' => 'monthly',
                    'features' => [
                        'Gestion clients illimitée',
                        'Facturation avec export PDF',
                        'Envoi de factures par email',
                        'Gestionnaire de projets & tâches',
                        'Tableau de bord analytique',
                    ],
                ],
                [
                    'id' => 'starter_annual',
                    'name' => 'Starter',
                    'interval' => 'year',
                    'price' => 90,
                    'key' => 'annual',
                    'features' => [
                        'Gestion clients illimitée',
                        'Facturation avec export PDF',
                        'Envoi de factures par email',
                        'Gestionnaire de projets & tâches',
                        'Tableau de bord analytique',
                        '2 mois offerts',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Redirige vers le Stripe Checkout
     */
    public function checkout(Request $request)
    {
        // Le prix est déduit côté serveur : un price_id envoyé par le client n'est jamais utilisé
        $prices = self::planPrices();
        $validated = $request->validate([
            'plan' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(array_filter($prices)))],
        ]);

        $user = $request->user();

        $checkout = $user->newSubscription('default', $prices[$validated['plan']])
            ->checkout([
                'success_url' => route('subscription.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('subscription.pricing'),
            ]);

        return Inertia::location($checkout->url);
    }

    /** Plans proposés → prix Stripe (configuration serveur). */
    public static function planPrices(): array
    {
        return [
            'monthly' => config('services.stripe.price_monthly'),
            'annual'  => config('services.stripe.price_annual'),
        ];
    }

    /**
     * Page de succès après souscription
     */
    public function success(Request $request)
    {
        $user = $request->user();

        // Si le webhook n'est pas encore arrivé, on sync depuis Stripe directement
        if ($request->filled('session_id') && !$user->subscribed('default')) {
            try {
                $session = $user->stripe()->checkout->sessions->retrieve(
                    $request->session_id,
                    ['expand' => ['subscription']]
                );

                if ($session->status === 'complete' && $session->subscription) {
                    $stripeSub = $session->subscription;

                    if (!$user->subscriptions()->where('stripe_id', $stripeSub->id)->exists()) {
                        $user->subscriptions()->create([
                            'type'          => 'default',
                            'stripe_id'     => $stripeSub->id,
                            'stripe_status' => $stripeSub->status,
                            'stripe_price'  => $stripeSub->items->data[0]->price->id,
                            'quantity'      => 1,
                            'trial_ends_at' => null,
                            'ends_at'       => null,
                        ]);
                        $user->refresh();
                    }
                }
            } catch (\Exception) {
                // Non critique — le webhook finira par arriver
            }
        }

        return Inertia::render('Subscription/Success', [
            'isSubscribed' => $user->subscribed('default'),
        ]);
    }

    /**
     * Annuler l'abonnement (fin de période)
     */
    public function cancel(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription('default');

        if (!$subscription || $subscription->canceled()) {
            return back()->withErrors(['subscription' => __('Aucun abonnement actif à annuler.')]);
        }

        $subscription->cancel();

        return back()->with('flash.success_message', __('Abonnement annulé — accès maintenu jusqu\'à la fin de la période payée.'));
    }

    /**
     * Portail de gestion de facturation Stripe
     */
    public function portal(Request $request)
    {
        return $request->user()->redirectToBillingPortal(route('subscription.settings'));
    }

    /**
     * Page de gestion de l'abonnement dans les settings
     */
    public function settings(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription('default');
        $trialEndsAt = $user->trial_ends_at;
        $trialDaysLeft = $trialEndsAt && $trialEndsAt->isFuture()
            ? (int) now()->diffInDays($trialEndsAt, false)
            : null;

        $monthlyPriceId = config('services.stripe.price_monthly');
        $annualPriceId  = config('services.stripe.price_annual');
        $currentPrice   = $subscription?->stripe_price;

        return Inertia::render('settings/Subscription', [
            'isSubscribed'     => $user->subscribed('default'),
            'onTrial'          => $user->onGenericTrial(),
            'trialDaysLeft'    => $trialDaysLeft,
            'isCanceled'       => $subscription?->canceled() ?? false,
            'endsAt'           => $subscription?->ends_at?->toDateString(),
            'currentPlan'      => match ($currentPrice) {
                $monthlyPriceId => 'monthly',
                $annualPriceId  => 'annual',
                default         => null,
            },
            'plans' => [
                [
                    'key'      => 'monthly',
                    'label'    => 'Starter mensuel',
                    'price'    => '9 $/mois',
                ],
                [
                    'key'      => 'annual',
                    'label'    => 'Starter annuel',
                    'price'    => '90 $/an',
                ],
            ],
        ]);
    }
}
