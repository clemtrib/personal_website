<?php

namespace App\Http\Middleware;

use App\Models\User;

use App\Models\Alert;
use App\Services\Locales;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => fn () => app()->getLocale(),
            'htmlLang' => fn () => Locales::htmlLang(app()->getLocale()),
            'locales' => fn () => app(Locales::class)->activeForFront(),
            'translations' => fn () => app(Locales::class)->translationsFor(app()->getLocale()),
            // Langues de communication des clients (fiche client) : seulement pour les utilisateurs connectés
            'communicationLanguages' => fn () => $request->user()
                ? app(Locales::class)->forCommunication()->map(fn ($l) => ['code' => $l->code, 'name' => $l->name, 'is_default' => $l->is_default])->values()
                : [],
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => (function () use ($request) {
                $user = $request->user();
                try {
                    $subscribed   = $user?->subscribed('default') ?? false;
                    $onTrial      = $user?->onGenericTrial() ?? false;
                    $trialEndsAt  = $user?->trial_ends_at?->toDateString();
                    $access       = $user?->subscriptionAccess();
                    $pending      = $user && $access === User::ACCESS_READ_ONLY && $user->hasPendingSubscription();
                } catch (\Exception $e) {
                    $subscribed  = false;
                    $onTrial     = false;
                    $trialEndsAt = null;
                    $access      = null;
                    $pending     = false;
                }
                return [
                    'user'          => $user,
                    'is_admin'      => $user?->isAdmin() ?? false,
                    'subscribed'    => $subscribed,
                    'on_trial'      => $onTrial,
                    'trial_ends_at' => $trialEndsAt,
                    // full | past_due | read_only | none (bandeau d'abonnement)
                    'subscription_access'  => $access,
                    'subscription_pending' => $pending,
                ];
            })(),
            'alerts' => (function () {
                try {
                    return Alert::active()->ordered()->get(['id', 'content', 'scope']);
                } catch (\Exception $e) {
                    return [];
                }
            })(),
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error' => fn() => $request->session()->get('error'),
                'success_message' => fn() => $request->session()->get('flash.success_message'),
                'failure_message' => fn() => $request->session()->get('flash.failure_message'),
                'success_meeting' => fn() => $request->session()->get('flash.success_meeting'),
                'failure_meeting' => fn() => $request->session()->get('flash.failure_meeting'),
                'failure_meeting_link' => fn() => $request->session()->get('flash.failure_meeting_link'),
                'confirmed_meeting' => fn() => $request->session()->get('flash.confirmed_meeting'),
            ]
        ]);
    }
}
