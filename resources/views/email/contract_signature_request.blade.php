@extends('email.layout')

@section('title', __('Contrat à signer'))

@section('content')
<h1>{{ __('Contrat à signer') }}</h1>
<p>{{ __('Bonjour :name,', ['name' => $signature->name]) }}</p>
<p>{{ __(':provider vous invite à signer électroniquement le contrat « :title » (:reference).', ['provider' => $providerName, 'title' => $contract->title, 'reference' => $contract->reference]) }}</p>

@if ($note)
<div class="highlight">{!! nl2br(e($note)) !!}</div>
@endif

<p style="text-align:center;"><a href="{{ $url }}" class="btn">{{ __('Consulter et signer le contrat') }}</a></p>

<p>{{ __('Pour confirmer votre identité, un code à usage unique sera envoyé à cette adresse courriel au moment de signer. Le contrat est aussi joint à ce message au format PDF.') }}</p>
<p style="font-size:13px;color:#94a3b8;">{{ __('Ce lien est personnel et expire le :date. Ne le transférez pas.', ['date' => $expiresAt?->translatedFormat('j F Y')]) }}</p>
@endsection

@section('footer')
<p>{{ __('Si vous n\'attendiez pas ce contrat, ignorez ce message.') }}</p>
@endsection
