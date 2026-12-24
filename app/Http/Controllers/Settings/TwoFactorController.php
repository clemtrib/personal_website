<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Activation de la double authentification (TOTP) dans les paramètres.
 * Désactiver ou régénérer les codes exige un code valide (les comptes Google n'ont pas de mot de passe connu).
 */
class TwoFactorController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $pending = ! $user->hasTwoFactorEnabled() && filled($user->two_factor_secret);

        return Inertia::render('settings/TwoFactor', [
            'enabled' => $user->hasTwoFactorEnabled(),
            'required' => $user->isAdmin(),
            'pending' => $pending ? [
                'secret' => trim(chunk_split($user->two_factor_secret, 4, ' ')),
                'uri' => Totp::uri($user->two_factor_secret, $user->email, config('app.name')),
            ] : null,
            'recoveryCodesLeft' => count($user->two_factor_recovery_codes ?? []),
            'recoveryCodes' => $request->session()->get('two_factor_recovery_codes'),
        ]);
    }

    /** Génère un secret à confirmer : la 2FA n'est active qu'après un premier code valide. */
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasTwoFactorEnabled(), 409);

        $user->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        return to_route('two-factor.show');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        abort_if($user->hasTwoFactorEnabled() || ! filled($user->two_factor_secret), 409);

        if (! $user->verifyTwoFactorCode($request->string('code'))) {
            throw ValidationException::withMessages(['code' => __('Code invalide.')]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $codes = $user->regenerateRecoveryCodes();

        return to_route('two-factor.show')
            ->with('two_factor_recovery_codes', $codes)
            ->with('flash.success_message', __('Double authentification activée.'));
    }

    public function regenerateCodes(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureValidCode($request);

        return to_route('two-factor.show')->with('two_factor_recovery_codes', $user->regenerateRecoveryCodes());
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin() && $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages(['code' => __('La double authentification est obligatoire pour les comptes administrateur.')]);
        }
        if ($user->hasTwoFactorEnabled()) {
            $this->ensureValidCode($request);
        }

        $user->disableTwoFactor();

        return to_route('two-factor.show')->with('flash.success_message', __('Double authentification désactivée.'));
    }

    private function ensureValidCode(Request $request): void
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $request->user();
        $code = (string) $request->input('code');

        $valid = preg_match('/^\d[\d\s]*$/', $code) ? $user->verifyTwoFactorCode($code) : $user->useRecoveryCode($code);
        if (! $valid) {
            throw ValidationException::withMessages(['code' => __('Code invalide.')]);
        }
    }
}
