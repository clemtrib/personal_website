<?php

namespace App\Http\Middleware;

use App\Services\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Détermine la langue de la requête parmi les langues actives du registre.
 * Priorités : préfixe d'URL {locale} → users.locale → cookie « locale » → Accept-Language → langue par défaut.
 * Une langue inactive ou inconnue est ignorée.
 */
class SetLocale
{
    public const COOKIE = 'locale';

    public function __construct(private Locales $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    public function resolve(Request $request): string
    {
        if ($language = $this->locales->fromUrlPrefix($request->route('locale'))) {
            return $language->code;
        }

        $userLocale = $request->user()?->locale;
        if ($this->locales->isSupported($userLocale)) {
            return $userLocale;
        }

        $cookie = $request->cookie(self::COOKIE);
        if ($this->locales->isSupported($cookie)) {
            return $cookie;
        }

        if ($this->locales->isMultilingual()) {
            foreach ($request->getLanguages() as $accepted) {
                if ($language = $this->locales->match($accepted)) {
                    return $language->code;
                }
            }
        }

        return $this->locales->defaultCode();
    }
}
