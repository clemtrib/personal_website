<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Échec du paiement de votre abonnement') }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>{{ __('Bonjour :name,', ['name' => $name]) }}</p>
        <p>{!! __('Le paiement de votre abonnement (<strong>:amount</strong>) n\'a pas pu être effectué.', ['amount' => e($amount)]) !!}</p>
        @if($nextAttempt)
        <p>{{ __('Une nouvelle tentative aura lieu le :date. Votre accès reste ouvert d\'ici là.', ['date' => $nextAttempt]) }}</p>
        @endif
        <p>{{ __('Pour éviter la suspension de votre compte, mettez à jour votre moyen de paiement :') }}</p>
        <p><a href="{{ $portalUrl }}" class="btn">{{ __('Mettre à jour mon moyen de paiement') }}</a></p>
        <p>{{ __('Si les tentatives échouent, votre compte passera en lecture seule : vos données resteront consultables et exportables.') }}</p>
        <p>{{ __('Cordialement,') }}<br />{{ $appName }}</p>
        <div class="footer">{{ __('Ce message est généré automatiquement, merci de ne pas y répondre directement.') }}</div>
    </div>
</body>
</html>
