<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .badge { display: inline-block; background: #16a34a; color: #fff; border-radius: 4px; padding: 4px 12px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <p><span class="badge">✅ Paiement reçu</span></p>
        <p>La facture <strong>#{{ $bill->id }}</strong> adressée à <strong>{{ $bill->customer_name }}</strong> a été réglée.</p>
        <table style="width:100%;border-collapse:collapse;margin-top:12px;">
            <tr>
                <td style="padding:6px 0;color:#666;">Montant</td>
                <td style="padding:6px 0;font-weight:bold;">{{ number_format($bill->total, 2) }} $</td>
            </tr>
            <tr>
                <td style="padding:6px 0;color:#666;">Client</td>
                <td style="padding:6px 0;">{{ $bill->customer_name }}</td>
            </tr>
            <tr>
                <td style="padding:6px 0;color:#666;">Facture</td>
                <td style="padding:6px 0;">#{{ $bill->id }}</td>
            </tr>
        </table>
        <p style="margin-top:20px;font-size:0.9em;color:#888;">Ce message est envoyé automatiquement lorsqu'un paiement Stripe est confirmé.</p>
    </div>
</body>
</html>
