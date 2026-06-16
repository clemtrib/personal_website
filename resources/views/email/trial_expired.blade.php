<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Votre essai est terminé</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .alert { background: #fef2f2; border-left: 4px solid #ef4444; padding: 12px 16px; border-radius: 4px; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>Bonjour {{ $name }},</p>

        <div class="alert">
            <strong>Votre période d'essai est terminée.</strong><br>
            Votre accès au tableau de bord a été suspendu.
        </div>

        <p>Vos données sont conservées. Pour retrouver l'accès à votre espace et continuer à gérer vos clients, factures et projets, souscrivez à un plan.</p>

        <ul>
            <li><strong>Starter mensuel</strong> — 9 $/mois</li>
            <li><strong>Starter annuel</strong> — 90 $/an (2 mois offerts)</li>
        </ul>

        <p>
            <a href="{{ $pricingUrl }}" class="btn">Réactiver mon accès</a>
        </p>

        <p>Des questions ? Répondez à cet email.</p>

        <p>Cordialement,<br>Clément Tribouillard</p>

        <div class="footer">
            Vous recevez cet email car votre période d'essai a expiré.
        </div>
    </div>
</body>
</html>
