@extends('email.layout')

@section('title', __('Votre essai est terminé'))

@section('content')
<h1>{{ __('Votre période d\'essai est terminée') }}</h1>

<p>{{ __('Bonjour :name,', ['name' => $name]) }}</p>

<div class="highlight" style="border-color:#ef4444;background:#1a0000;color:#fca5a5;">
    <strong style="color:#f87171;">{{ __('Votre accès au tableau de bord a été suspendu.') }}</strong><br>
    {{ __('Vos données sont conservées en sécurité.') }}
</div>

<p>{{ __('Pour retrouver l\'accès à votre espace et continuer à gérer vos clients, factures et projets, souscrivez à un plan :') }}</p>
<ul>
    <li>{!! __('<strong>Starter mensuel</strong> — 9 $/mois') !!}</li>
    <li>{!! __('<strong>Starter annuel</strong> — 90 $/an <span style="color:#4ade80;">(2 mois offerts)</span>') !!}</li>
</ul>

<p style="text-align:center;">
    <a href="{{ $pricingUrl }}" class="btn">{{ __('Réactiver mon accès →') }}</a>
</p>

<p>{{ __('Des questions ? Répondez à cet email.') }}</p>

<p>{{ __('Cordialement,') }}<br><strong>Clément Tribouillard</strong></p>
@endsection

@section('footer')
<p>{{ __('Vous recevez cet email car votre période d\'essai a expiré.') }}</p>
@endsection
