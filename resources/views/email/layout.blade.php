<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('site.saas_name'))</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background-color: #0f172a; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #e2e8f0; line-height: 1.6; padding: 32px 16px; }
        .wrapper { max-width: 600px; margin: 0 auto; }
        .header { text-align: center; padding-bottom: 28px; }
        .logo-wrap { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-text { font-size: 22px; font-weight: 700; color: #f1f5f9; letter-spacing: -0.025em; }
        .card { background-color: #1e293b; border-radius: 12px; border: 1px solid #334155; padding: 36px 40px; }
        .card h1 { font-size: 22px; font-weight: 700; color: #f1f5f9; margin-bottom: 16px; }
        .card p { color: #cbd5e1; font-size: 15px; margin-bottom: 14px; }
        .highlight { background: #0f2a1a; border-left: 3px solid #4ade80; border-radius: 6px; padding: 14px 18px; margin: 20px 0; color: #86efac; font-size: 15px; }
        .highlight strong { color: #4ade80; }
        .btn { display: inline-block; background-color: #4ade80; color: #0a192f !important; font-weight: 700; font-size: 15px; text-decoration: none; padding: 13px 28px; border-radius: 8px; margin: 20px 0; }
        .btn:hover { background-color: #22c55e; }
        .divider { border: none; border-top: 1px solid #334155; margin: 24px 0; }
        .footer { text-align: center; padding-top: 24px; font-size: 13px; color: #64748b; line-height: 1.7; }
        .footer a { color: #94a3b8; text-decoration: underline; }
        ul, ol { padding-left: 20px; color: #cbd5e1; font-size: 15px; }
        ul li, ol li { margin-bottom: 6px; }
        @media (max-width: 620px) { .card { padding: 24px 20px; } }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <a href="{{ config('app.url') }}" class="logo-wrap">
                <svg width="36" height="36" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="4" y="4" width="48" height="48" rx="12" fill="#4ade80"/>
                    <path d="M30 12L17 30H26L22 44L37 25H28Z" fill="white"/>
                </svg>
                <span class="logo-text">{{ config('site.saas_name') }}</span>
            </a>
        </div>

        <div class="card">
            @yield('content')
        </div>

        <div class="footer">
            <hr style="border:none;border-top:1px solid #1e293b;margin-bottom:20px;">
            @yield('footer')
            <p style="margin-top:8px;">
                © {{ date('Y') }} {{ config('site.saas_name') }} &nbsp;·&nbsp;
                <a href="{{ config('app.url') }}/conditions-utilisation">{{ __('CGU') }}</a> &nbsp;·&nbsp;
                <a href="{{ config('app.url') }}/politique-confidentialite">{{ __('Confidentialité') }}</a> &nbsp;·&nbsp;
                <a href="{{ config('app.url') }}/support">{{ __('Support') }}</a>
            </p>
        </div>
    </div>
</body>
</html>
