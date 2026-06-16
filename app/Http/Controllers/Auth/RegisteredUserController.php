<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    private function stripeIsConfigured(): bool
    {
        return filled(env('STRIPE_KEY'))
            && filled(env('STRIPE_SECRET'))
            && filled(env('STRIPE_WEBHOOK_SECRET'))
            && filled(env('STRIPE_PRICE_STARTER_MONTHLY'))
            && filled(env('STRIPE_PRICE_STARTER_ANNUAL'));
    }

    /**
     * Show the registration page.
     */
    public function create(): Response|RedirectResponse
    {
        if (!$this->stripeIsConfigured()) {
            return redirect()->route('login')->with('error', 'Les inscriptions ne sont pas disponibles pour le moment.');
        }

        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->stripeIsConfigured(), 503);

        if (!$this->verifyCaptcha($request)) {
            return back()->withErrors(['email' => 'Échec de la vérification reCAPTCHA. Veuillez réessayer.']);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        // 14 jours d'essai gratuit avant de souscrire
        $user->createOrGetStripeCustomer();
        $user->trial_ends_at = now()->addDays(14);
        $user->save();

        return to_route('dashboard');
    }
}
