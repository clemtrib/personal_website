@extends('email.layout')

@section('title', 'Paiement reçu — Facture #{{ $bill->id }}')

@section('content')
<h1>Paiement reçu ✓</h1>

<div class="highlight">
    <strong>La facture #{{ $bill->id }} a été réglée.</strong>
</div>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:10px 0;color:#94a3b8;border-bottom:1px solid #334155;">Client</td>
        <td style="padding:10px 0;font-weight:600;border-bottom:1px solid #334155;text-align:right;">{{ $bill->customer_name }}</td>
    </tr>
    <tr>
        <td style="padding:10px 0;color:#94a3b8;border-bottom:1px solid #334155;">Facture</td>
        <td style="padding:10px 0;border-bottom:1px solid #334155;text-align:right;">#{{ $bill->id }}</td>
    </tr>
    <tr>
        <td style="padding:10px 0;color:#94a3b8;">Montant reçu</td>
        <td style="padding:10px 0;font-size:20px;font-weight:700;color:#4ade80;text-align:right;">{{ number_format($bill->total, 2) }} $</td>
    </tr>
</table>
@endsection

@section('footer')
<p>Notification automatique — paiement Stripe confirmé.</p>
@endsection
