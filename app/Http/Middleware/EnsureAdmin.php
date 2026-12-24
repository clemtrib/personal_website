<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->isAdmin()) {
            abort(403);
        }

        // Double authentification obligatoire pour les comptes administrateur
        if (! $request->user()->hasTwoFactorEnabled()) {
            return to_route('two-factor.show')->with('flash.failure_message', __('Activez la double authentification pour accéder à l\'administration.'));
        }

        return $next($request);
    }
}
