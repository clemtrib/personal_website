<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'canRegister' => filled(config('services.stripe.key')) && filled(config('services.stripe.price_monthly')),
            'status' => $request->session()->get('status') ?? $request->session()->get('error'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        if (!$this->verifyCaptcha($request)) {
            return back()->withErrors(['email' => __('Échec de la vérification reCAPTCHA. Veuillez réessayer.')]);
        }

        $request->authenticate();

        // Compte protégé : la session n'est ouverte qu'après le code de double authentification
        if ($request->user()->hasTwoFactorEnabled()) {
            return TwoFactorChallengeController::begin($request, $request->user(), $request->boolean('remember'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
