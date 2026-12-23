<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Show the password reset link request page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        if (!$this->verifyCaptcha($request)) {
            return back()->withErrors(['email' => __('Échec de la vérification reCAPTCHA. Veuillez réessayer.')]);
        }

        Password::sendResetLink(
            $request->only('email')
        );

        return back()->with('status', __('Si un compte correspond à cette adresse, un lien de réinitialisation vous sera envoyé.'));
    }
}
