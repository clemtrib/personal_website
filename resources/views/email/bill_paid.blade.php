@extends('email.layout')

@section('title', __('Paiement reçu — Facture #:id', ['id' => $bill->displayNumber()]))

@section('content')
<h1>{{ __('Paiement reçu ✓') }}</h1>

<div class="highlight">
    <strong>{{ __('La facture #:id a été réglée.', ['id' => $bill->displayNumber()]) }}</strong>
</div>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:10px 0;color:#94a3b8;border-bottom:1px solid #334155;">{{ __('Client') }}</td>
        <td style="padding:10px 0;font-weight:600;border-bottom:1px solid #334155;text-align:right;">{{ $bill->customer_name }}</td>
    </tr>
    <tr>
        <td style="padding:10px 0;color:#94a3b8;border-bottom:1px solid #334155;">{{ __('Facture') }}</td>
        <td style="padding:10px 0;border-bottom:1px solid #334155;text-align:right;">#{{ $bill->displayNumber() }}</td>
    </tr>
    <tr>
        <td style="padding:10px 0;color:#94a3b8;">{{ __('Montant reçu') }}</td>
        <td style="padding:10px 0;font-size:20px;font-weight:700;color:#4ade80;text-align:right;">{{ \App\Services\Locales::money($bill->total) }}</td>
    </tr>
</table>
@endsection

@section('footer')
<p>{{ __('Notification automatique — paiement Stripe confirmé.') }}</p>
@endsection
