<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Providers\FlashServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            StartSession::class,
            ShareErrorsFromSession::class,
        ]);
        $middleware->api(append: [
            SetLocale::class,
        ]);
        // Cookie de langue lisible et modifiable côté client (sélecteur de langue)
        $middleware->encryptCookies(except: [
            SetLocale::COOKIE,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/stripe/*',
            'deploy/*',
        ]);
        $middleware->alias([
            'subscribed' => \App\Http\Middleware\EnsureSubscribed::class,
            'admin'      => \App\Http\Middleware\EnsureAdmin::class,
            'onboarded'  => \App\Http\Middleware\EnsureOnboarded::class,
        ]);
    })
    ->withProviders([
        FlashServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
