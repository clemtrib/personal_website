<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rappel de paiement</title>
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

        @if($reminderMessage)
            <div class="message-block">{!! nl2br(e($reminderMessage)) !!}</div>
        @else
            <p>
                Nous vous rappelons que votre facture <strong>#{{ $billId }}</strong>
                d'un montant de <strong>{{ $total }}&nbsp;$</strong>
                est toujours en attente de paiement.
            </p>
        @endif

        @if($paymentLink)
            <p>Vous pouvez régler cette facture directement en ligne :</p>
            <p>
                <a href="{{ $paymentLink }}" class="btn">Payer ma facture</a>
            </p>
            <p style="font-size:0.9em;color:#666;">
                Ou copiez ce lien dans votre navigateur :
                <a href="{{ $paymentLink }}">{{ $paymentLink }}</a>
            </p>
        @endif

        <p>Merci de votre attention.</p>
        <p>Cordialement,<br />{{ $providerName }}</p>

        <div class="footer">
            Ce message est généré automatiquement, merci de ne pas y répondre directement.
        </div>
    </div>
</body>
</html>
