@extends('email.layout')

@section('title', '[Support] ' . $support->subject)

@section('content')
<h1>Nouveau message de support</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:100px;">Nom</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;font-weight:600;">{{ $support->name }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">Email</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;"><a href="mailto:{{ $support->email }}" style="color:#94a3b8;">{{ $support->email }}</a></td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">Sujet</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;">{{ $support->subject }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;">Reçu le</td>
        <td style="padding:8px 0;">{{ $support->created_at->format('d/m/Y à H:i') }}</td>
    </tr>
</table>

<p><strong>Message :</strong></p>
<div style="background:#0f172a;border-radius:8px;padding:16px;margin-top:8px;white-space:pre-wrap;color:#cbd5e1;font-size:15px;">{{ $support->message }}</div>

<p style="text-align:center;margin-top:24px;">
    <a href="{{ config('app.url') }}/admin/support" class="btn">Voir dans l'admin →</a>
</p>
@endsection

@section('footer')
<p>Notification automatique — formulaire de support {{ config('site.saas_name') }}.</p>
@endsection
