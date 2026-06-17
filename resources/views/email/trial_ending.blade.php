@extends('email.layout')

@section('title', 'Votre essai se termine bientôt')

@section('content')
<h1>Votre essai se termine dans {{ $daysLeft }} jour{{ $daysLeft > 1 ? 's' : '' }}</h1>

<p>Bonjour {{ $name }},</p>

<div class="highlight" style="border-color:#f59e0b;background:#1a1400;color:#fbbf24;">
    <strong style="color:#fbbf24;">⏳ Plus que {{ $daysLeft }} jour{{ $daysLeft > 1 ? 's' : '' }} d'essai gratuit.</strong><br>
    Souscrivez avant l'expiration pour continuer sans interruption.
</div>

<p>Continuez à gérer vos clients, factures et projets avec un abonnement :</p>
<ul>
    <li><strong>Starter mensuel</strong> — 9 $/mois</li>
    <li><strong>Starter annuel</strong> — 90 $/an <span style="color:#4ade80;">(2 mois offerts)</span></li>
</ul>

<p style="text-align:center;">
    <a href="{{ $pricingUrl }}" class="btn">Choisir mon plan →</a>
</p>

<p>Cordialement,<br><strong>Clément Tribouillard</strong></p>
@endsection

@section('footer')
<p>Vous recevez cet email car votre période d'essai arrive à terme.</p>
@endsection
