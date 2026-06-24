<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{

    /**
     *
     */
    protected function forgetCache(): void
    {
        $key = config('app.cache_key');

        if ($key && Cache::has($key)) {
            Cache::forget($key);
        }

        // Regénérer le CV au format PDF
        $filepath = Storage::disk('local')->path("cv.pdf");
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }

    // N'invalide le cache public que si l'utilisateur connecté est l'admin
    // (les autres utilisateurs modifient leur propre profil, pas la vitrine publique)
    protected function forgetCacheIfAdmin(): void
    {
        if (auth()->user()?->isAdmin()) {
            $this->forgetCache();
        }
    }

    /**
     *
     */
    protected function verifyCaptcha(Request $request): bool
    {
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => config('services.recaptcha.secret'),
            'response' => $request->recaptcha_token,
            'remoteip' => $request->ip(),
        ]);

        $result = $response->json();

        if (!($result['success'] ?? false) || ($result['score'] ?? 0) < 0.5) {
            return false;
        }
        return true;
    }

    /**
     * Indique si Stripe est entièrement configuré (clés + price IDs).
     * Tant que ce n'est pas le cas, l'inscription et l'abonnement sont désactivés.
     */
    protected function stripeIsConfigured(): bool
    {
        return filled(config('services.stripe.key'))
            && filled(config('services.stripe.secret'))
            && filled(config('services.stripe.webhook_secret'))
            && filled(config('services.stripe.price_monthly'))
            && filled(config('services.stripe.price_annual'));
    }
}
