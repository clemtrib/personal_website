@extends('email.layout')

@section('title', __('Nouveau message — :name', ['name' => $fullname]))

@section('content')
<h1>{{ __('Nouveau message de contact') }}</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:100px;">{{ __('Nom') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;font-weight:600;">{{ $fullname }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;">{{ __('Email') }}</td>
        <td style="padding:8px 0;"><a href="mailto:{{ $email }}" style="color:#94a3b8;">{{ $email }}</a></td>
    </tr>
</table>

<p><strong>{{ __('Message :') }}</strong></p>
<div style="background:#0f172a;border-radius:8px;padding:16px;margin-top:8px;white-space:pre-wrap;color:#cbd5e1;font-size:15px;">{{ $content }}</div>
@endsection

@section('footer')
<p>{{ __('Reçu depuis le formulaire de contact de :site.', ['site' => parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url')]) }}</p>
@endsection
