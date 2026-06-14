<?php

namespace App\Http\Middleware;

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
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user'       => $request->user(),
                'is_admin'   => $request->user()?->isAdmin() ?? false,
                'subscribed' => $request->user()?->subscribed('default') ?? false,
                'on_trial'   => $request->user()?->onGenericTrial() ?? false,
                'trial_ends_at' => $request->user()?->trial_ends_at?->toDateString(),
            ],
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
