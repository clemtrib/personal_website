<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Solde restant</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
        .message-block { background: #f9f9f9; border-left: 4px solid #4F46E5; padding: 12px 16px; margin: 16px 0; border-radius: 0 4px 4px 0; }
    </style>
</head>
<body>
    <div class="container">
        <p>Bonjour {{ $name }},</p>

        <p>
            Merci pour votre paiement de <strong>{{ $paidAmount }}&nbsp;$</strong>
            sur la facture <strong>#{{ $billId }}</strong> (total&nbsp;: {{ $total }}&nbsp;$).
        </p>
        <div class="message-block">
            Solde restant à régler&nbsp;: <strong>{{ $balance }}&nbsp;$</strong>
        </div>

        <p>Vous pouvez régler ce solde directement en ligne&nbsp;:</p>
        <p>
            <a href="{{ $paymentLink }}" class="btn">Payer le solde</a>
        </p>
        <p style="font-size:0.9em;color:#666;">
            Ou copiez ce lien dans votre navigateur :
            <a href="{{ $paymentLink }}">{{ $paymentLink }}</a>
        </p>
        <p style="font-size:0.9em;color:#666;">
            Le lien de paiement figurant sur la facture d'origine n'est plus valide&nbsp;; merci d'utiliser celui-ci.
        </p>

        <p>Cordialement,<br />{{ $providerName }}</p>

        <div class="footer">
            Ce message est généré automatiquement, merci de ne pas y répondre directement.
        </div>
    </div>
</body>
</html>
