@extends('email.layout')

@section('title', __('Code de signature'))

@section('content')
<h1>{{ __('Code de signature') }}</h1>
<p>{{ __('Voici votre code pour signer le contrat :reference :', ['reference' => $reference]) }}</p>
<p style="text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;color:#4ade80;margin:24px 0;">{{ $code }}</p>
<p>{{ __('Ce code expire dans :minutes minutes.', ['minutes' => $minutes]) }}</p>
@endsection

@section('footer')
<p>{{ __('Si vous n\'avez pas demandé ce code, ignorez ce message : personne ne pourra signer sans lui.') }}</p>
@endsection
