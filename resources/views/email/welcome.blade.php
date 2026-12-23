@extends('email.layout')

@section('title', __('Bienvenue sur :app', ['app' => config('site.saas_name')]))

@section('content')
<h1>{{ __('Bienvenue, :name 👋', ['name' => $name]) }}</h1>

<p>{!! __('Votre compte est créé et votre période d\'essai de <strong>14 jours</strong> est activée.') !!}</p>

<div class="highlight">
    <strong>{{ __('Essai gratuit jusqu\'au :date.', ['date' => $trialEndsAt]) }}</strong><br>
    {{ __('Explorez la facturation, la gestion de clients, les projets et les tâches.') }}
</div>

<p>{{ __('Pour bien démarrer :') }}</p>
<ol>
    <li>{{ __('Configurez vos informations de facturation dans les paramètres') }}</li>
    <li>{{ __('Ajoutez votre premier client') }}</li>
    <li>{{ __('Créez votre première facture') }}</li>
</ol>

<p style="text-align:center;">
    <a href="{{ $dashboardUrl }}" class="btn">{{ __('Accéder à mon espace →') }}</a>
</p>

<p>{{ __('Des questions ? Répondez simplement à cet email — je lis chaque message.') }}</p>

<p>{{ __('Bienvenue à bord,') }}<br><strong>Clément Tribouillard</strong><br><span style="color:#64748b;font-size:14px;">{{ __('Créateur de :app', ['app' => config('site.saas_name')]) }}</span></p>
@endsection

@section('footer')
<p>{{ __('Vous recevez cet email car vous venez de créer un compte sur :app.', ['app' => config('site.saas_name')]) }}<br>
<a href="{{ $pricingUrl }}">{{ __('Voir les plans d\'abonnement') }}</a></p>
@endsection
