<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Votre essai se termine bientôt</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .warning { background: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 4px; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>Bonjour {{ $name }},</p>

        <div class="warning">
            <strong>Votre période d'essai se termine dans {{ $daysLeft }} jour{{ $daysLeft > 1 ? 's' : '' }}.</strong>
        </div>

        <p>Pour continuer à utiliser la facturation, la gestion de clients et les projets, souscrivez avant la fin de votre essai.</p>

        <ul>
            <li><strong>Starter mensuel</strong> — 9 $/mois</li>
            <li><strong>Starter annuel</strong> — 90 $/an (2 mois offerts)</li>
        </ul>

        <p>
            <a href="{{ $pricingUrl }}" class="btn">Choisir mon plan</a>
        </p>

        <p>Cordialement,<br>Clément Tribouillard</p>

        <div class="footer">
            Vous recevez cet email car votre période d'essai arrive à terme.
        </div>
    </div>
</body>
</html>
