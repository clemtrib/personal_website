<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Deuxième étape de connexion pour les comptes avec double authentification :
 * l'utilisateur n'est connecté qu'après un code TOTP ou un code de récupération valide.
 */
class TwoFactorChallengeController extends Controller
{
    private const SESSION_KEY = 'two_factor.login';
    private const TTL_SECONDS = 600;
    private const MAX_ATTEMPTS = 5;

    /** À appeler après une authentification réussie (mot de passe ou Google) d'un compte protégé. */
    public static function begin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'id' => $user->id,
            'remember' => $remember,
            'expires' => now()->addSeconds(self::TTL_SECONDS)->getTimestamp(),
            'attempts' => 0,
        ]);

        return to_route('two-factor.challenge');
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if (! $this->pending($request)) {
            return to_route('login');
        }

        return Inertia::render('auth/TwoFactorChallenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return to_route('login')->with('status', __('Session expirée, reconnectez-vous.'));
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::find($pending['id']);
        $valid = $user && (
            filled($validated['recovery_code'] ?? null)
                ? $user->useRecoveryCode($validated['recovery_code'])
                : $user->verifyTwoFactorCode((string) ($validated['code'] ?? ''))
        );

        if (! $valid) {
            $pending['attempts']++;
            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                $request->session()->forget(self::SESSION_KEY);

                return to_route('login')->with('status', __('Trop de codes invalides, reconnectez-vous.'));
            }
            $request->session()->put(self::SESSION_KEY, $pending);

            throw ValidationException::withMessages([
                filled($validated['recovery_code'] ?? null) ? 'recovery_code' : 'code' => __('Code invalide.'),
            ]);
        }

        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user, (bool) $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_KEY);
        if (! is_array($pending) || ($pending['expires'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $pending;
    }
}
