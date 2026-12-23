@extends('email.layout')

@section('title', $contract->title)

@section('content')
<h1>{{ $contract->title }}</h1>
@if ($customerName)
<p>{{ __('Bonjour :name,', ['name' => $customerName]) }}</p>
@endif
<p>
    @if ($contract->isDemandLetter())
        {{ __('Veuillez trouver ci-joint la mise en demeure :reference que vous adresse :provider.', ['reference' => $contract->reference, 'provider' => $providerName]) }}
    @else
        {{ __('Veuillez trouver ci-joint le document :reference que vous adresse :provider.', ['reference' => $contract->reference, 'provider' => $providerName]) }}
    @endif
</p>

@if ($note)
<div class="highlight">{!! nl2br(e($note)) !!}</div>
@endif

<p>{{ __('Le document est joint à ce courriel au format PDF.') }}</p>
@endsection

@section('footer')
<p>{{ __('Courriel envoyé par :provider.', ['provider' => $providerName]) }}</p>
@endsection
