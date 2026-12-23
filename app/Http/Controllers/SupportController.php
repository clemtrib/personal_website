<?php

namespace App\Http\Controllers;

use App\Mail\SupportMessageMailable;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Support/Contact');
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$this->verifyCaptcha($request)) {
            return back()->withErrors(['recaptcha' => __('Échec de la vérification reCAPTCHA. Veuillez réessayer.')]);
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $support = SupportMessage::create($validated);

        Mail::to(config('mail.from.address'))->send(new SupportMessageMailable($support));

        return back()->with('flash.success_message', __('Votre message a bien été envoyé. Nous vous répondrons sous 24–48 h.'));
    }
}
