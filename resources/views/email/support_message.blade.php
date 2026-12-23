@extends('email.layout')

@section('title', '[Support] ' . $support->subject)

@section('content')
<h1>{{ __('Nouveau message de support') }}</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:100px;">{{ __('Nom') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;font-weight:600;">{{ $support->name }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">{{ __('Email') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;"><a href="mailto:{{ $support->email }}" style="color:#94a3b8;">{{ $support->email }}</a></td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">{{ __('Sujet') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;">{{ $support->subject }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;">{{ __('Reçu le') }}</td>
        <td style="padding:8px 0;">{{ __(':date à :time', ['date' => $support->created_at->format('d/m/Y'), 'time' => $support->created_at->format('H:i')]) }}</td>
    </tr>
</table>

<p><strong>{{ __('Message :') }}</strong></p>
<div style="background:#0f172a;border-radius:8px;padding:16px;margin-top:8px;white-space:pre-wrap;color:#cbd5e1;font-size:15px;">{{ $support->message }}</div>

<p style="text-align:center;margin-top:24px;">
    <a href="{{ config('app.url') }}/admin/support" class="btn">{{ __('Voir dans l\'admin →') }}</a>
</p>
@endsection

@section('footer')
<p>{{ __('Notification automatique — formulaire de support :app.', ['app' => config('site.saas_name')]) }}</p>
@endsection
