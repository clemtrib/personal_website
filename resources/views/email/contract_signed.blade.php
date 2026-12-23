@extends('email.layout')

@section('title', __('Contrat signé'))

@section('content')
<h1>{{ __('Contrat signé ✓') }}</h1>
<p>{{ __('Bonjour :name,', ['name' => $recipientName]) }}</p>
<div class="highlight">
    <strong>{{ __('Le contrat « :title » (:reference) a été signé par les deux parties.', ['title' => $contract->title, 'reference' => $contract->reference]) }}</strong>
</div>
<p>{{ __('Vous trouverez en pièce jointe le contrat signé, suivi de son certificat de signature (identité des signataires, dates, empreinte du document). Conservez-le précieusement.') }}</p>
@endsection

@section('footer')
<p>{{ __('Signature électronique — Loi concernant le cadre juridique des technologies de l\'information (Québec).') }}</p>
@endsection
