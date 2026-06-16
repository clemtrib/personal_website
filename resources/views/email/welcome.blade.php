<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bienvenue</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .highlight { background: #f0f0ff; border-left: 4px solid #4F46E5; padding: 12px 16px; border-radius: 4px; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>Bonjour {{ $name }},</p>

        <p>Bienvenue ! Votre compte est créé et votre période d'essai de 14 jours est activée.</p>

        <div class="highlight">
            <strong>Votre essai gratuit se termine le {{ $trialEndsAt }}.</strong><br>
            Profitez-en pour explorer toutes les fonctionnalités : gestion des clients, facturation, projets et tâches.
        </div>

        <p>Pour commencer :</p>
        <ol>
            <li>Configurez vos informations de facturation dans les paramètres</li>
            <li>Ajoutez votre premier client</li>
            <li>Créez votre première facture</li>
        </ol>

        <p>
            <a href="{{ $dashboardUrl }}" class="btn">Accéder à mon espace</a>
        </p>

        <p>Si vous avez des questions, répondez simplement à cet email.</p>

        <p>À bientôt,<br>Clément Tribouillard</p>

        <div class="footer">
            Vous recevez cet email car vous venez de créer un compte. Pour gérer votre abonnement : <a href="{{ $pricingUrl }}">voir les plans</a>.
        </div>
    </div>
</body>
</html>
