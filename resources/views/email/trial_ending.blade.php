@extends('email.layout')

@section('title', __('Votre essai se termine bientôt'))

@section('content')
<h1>{{ trans_choice('Votre essai se termine dans :count jour|Votre essai se termine dans :count jours', $daysLeft) }}</h1>

<p>{{ __('Bonjour :name,', ['name' => $name]) }}</p>

<div class="highlight" style="border-color:#f59e0b;background:#1a1400;color:#fbbf24;">
    <strong style="color:#fbbf24;">{{ trans_choice('⏳ Plus que :count jour d\'essai gratuit.|⏳ Plus que :count jours d\'essai gratuit.', $daysLeft) }}</strong><br>
    {{ __('Souscrivez avant l\'expiration pour continuer sans interruption.') }}
</div>

<p>{{ __('Continuez à gérer vos clients, factures et projets avec un abonnement :') }}</p>
<ul>
    <li>{!! __('<strong>Starter mensuel</strong> — 9 $/mois') !!}</li>
    <li>{!! __('<strong>Starter annuel</strong> — 90 $/an <span style="color:#4ade80;">(2 mois offerts)</span>') !!}</li>
</ul>

<p style="text-align:center;">
    <a href="{{ $pricingUrl }}" class="btn">{{ __('Choisir mon plan →') }}</a>
</p>

<p>{{ __('Cordialement,') }}<br><strong>Clément Tribouillard</strong></p>
@endsection

@section('footer')
<p>{{ __('Vous recevez cet email car votre période d\'essai arrive à terme.') }}</p>
@endsection
