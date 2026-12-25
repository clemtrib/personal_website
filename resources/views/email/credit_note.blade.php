<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Note de crédit') }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>{{ __('Bonjour :name,', ['name' => $name]) }}</p>
        <p>{!! __('Veuillez trouver ci-joint la note de crédit <strong>:number</strong> d\'un montant de <strong>:total</strong>, relative à votre facture <strong>#:id</strong>.', ['number' => e($number), 'total' => e($total), 'id' => e($billId)]) !!}</p>
        @if($settled)
        <p>{{ __('Aucun montant ne reste à payer sur cette facture.') }}</p>
        @else
        <p>{!! __('Solde restant à régler : <strong>:balance</strong>', ['balance' => e($balance)]) !!}</p>
        @endif
        <p>{{ __('Cordialement,') }}<br />{{ $providerName }}</p>
        <div class="footer">
            {{ __('Ce message est généré automatiquement, merci de ne pas y répondre directement.') }}
        </div>
    </div>
</body>
</html>
