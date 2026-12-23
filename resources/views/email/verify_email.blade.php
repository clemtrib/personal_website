@extends('email.layout')

@section('title', __('Vérifiez votre adresse email'))

@section('content')
<h1>{{ __('Vérifiez votre adresse email') }}</h1>

<p>{{ __('Merci de vous être inscrit sur :app. Cliquez sur le bouton ci-dessous pour confirmer votre adresse email et activer votre compte.', ['app' => config('site.saas_name')]) }}</p>

<p style="text-align:center;">
    <a href="{{ $verificationUrl }}" class="btn">{{ __('Vérifier mon email →') }}</a>
</p>

<p style="font-size:14px;color:#64748b;">{{ __('Si vous n\'avez pas créé de compte sur :app, ignorez cet email.', ['app' => config('site.saas_name')]) }}</p>

<hr class="divider">

<p style="font-size:13px;color:#64748b;">{{ __('Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :') }}<br>
<span style="word-break:break-all;color:#94a3b8;">{{ $verificationUrl }}</span></p>
@endsection

@section('footer')
<p>{{ __('Ce lien expire dans 60 minutes.') }}</p>
@endsection
