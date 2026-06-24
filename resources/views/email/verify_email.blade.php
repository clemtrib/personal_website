@extends('email.layout')

@section('title', 'Vérifiez votre adresse email')

@section('content')
<h1>Vérifiez votre adresse email</h1>

<p>Merci de vous être inscrit sur {{ config('site.saas_name') }}. Cliquez sur le bouton ci-dessous pour confirmer votre adresse email et activer votre compte.</p>

<p style="text-align:center;">
    <a href="{{ $verificationUrl }}" class="btn">Vérifier mon email →</a>
</p>

<p style="font-size:14px;color:#64748b;">Si vous n'avez pas créé de compte sur {{ config('site.saas_name') }}, ignorez cet email.</p>

<hr class="divider">

<p style="font-size:13px;color:#64748b;">Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br>
<span style="word-break:break-all;color:#94a3b8;">{{ $verificationUrl }}</span></p>
@endsection

@section('footer')
<p>Ce lien expire dans 60 minutes.</p>
@endsection
