@extends('email.layout')

@section('title', 'Bienvenue sur ' . config('site.saas_name'))

@section('content')
<h1>Bienvenue, {{ $name }} 👋</h1>

<p>Votre compte est créé et votre période d'essai de <strong>14 jours</strong> est activée.</p>

<div class="highlight">
    <strong>Essai gratuit jusqu'au {{ $trialEndsAt }}.</strong><br>
    Explorez la facturation, la gestion de clients, les projets et les tâches.
</div>

<p>Pour bien démarrer :</p>
<ol>
    <li>Configurez vos informations de facturation dans les paramètres</li>
    <li>Ajoutez votre premier client</li>
    <li>Créez votre première facture</li>
</ol>

<p style="text-align:center;">
    <a href="{{ $dashboardUrl }}" class="btn">Accéder à mon espace →</a>
</p>

<p>Des questions ? Répondez simplement à cet email — je lis chaque message.</p>

<p>Bienvenue à bord,<br><strong>Clément Tribouillard</strong><br><span style="color:#64748b;font-size:14px;">Créateur de {{ config('site.saas_name') }}</span></p>
@endsection

@section('footer')
<p>Vous recevez cet email car vous venez de créer un compte sur {{ config('site.saas_name') }}.<br>
<a href="{{ $pricingUrl }}">Voir les plans d'abonnement</a></p>
@endsection
