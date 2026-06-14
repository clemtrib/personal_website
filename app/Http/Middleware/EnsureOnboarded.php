<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isAdmin() || $user->onboarding_completed_at) {
            return $next($request);
        }

        // Laisse passer les routes d'onboarding et de subscription
        if ($request->routeIs('onboarding*') || $request->routeIs('subscription*') || $request->routeIs('logout')) {
            return $next($request);
        }

        return redirect()->route('onboarding');
    }
}
