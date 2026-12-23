<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — {{ __('Page introuvable') }} · {{ config('site.saas_name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f172a; color: #f1f5f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .container { text-align: center; max-width: 480px; }
        .logo { display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 2.5rem; text-decoration: none; color: inherit; }
        .logo span { font-size: 1.25rem; font-weight: 700; letter-spacing: -0.025em; }
        .code { font-size: 6rem; font-weight: 800; color: #4ade80; line-height: 1; }
        h1 { font-size: 1.5rem; font-weight: 600; margin-top: 0.75rem; }
        p { margin-top: 0.75rem; color: #94a3b8; font-size: 0.95rem; line-height: 1.6; }
        .btn { display: inline-block; margin-top: 2rem; padding: 0.625rem 1.5rem; background: #4ade80; color: #0a192f; font-weight: 600; font-size: 0.875rem; border-radius: 0.375rem; text-decoration: none; }
        .btn:hover { background: #22c55e; }
        .links { margin-top: 1.5rem; display: flex; justify-content: center; gap: 1.5rem; font-size: 0.875rem; }
        .links a { color: #94a3b8; text-decoration: none; }
        .links a:hover { color: #f1f5f9; }
    </style>
</head>
<body>
    <div class="container">
        <a href="/" class="logo">
            <svg width="32" height="32" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
            </svg>
            <span>{{ config('site.saas_name') }}</span>
        </a>
        <div class="code">404</div>
        <h1>{{ __('Page introuvable') }}</h1>
        <p>{{ __('La page que vous cherchez n\'existe pas ou a été déplacée.') }}</p>
        <a href="/" class="btn">{{ __('Retour à l\'accueil') }}</a>
        <div class="links">
            <a href="/login">{{ __('Connexion') }}</a>
            <a href="/conditions-utilisation">{{ __('CGU') }}</a>
            <a href="/politique-confidentialite">{{ __('Confidentialité') }}</a>
        </div>
    </div>
</body>
</html>
