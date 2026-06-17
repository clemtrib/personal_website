@extends('email.layout')

@section('title', 'Nouveau message — ' . $fullname)

@section('content')
<h1>Nouveau message de contact</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:100px;">Nom</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;font-weight:600;">{{ $fullname }}</td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;">Email</td>
        <td style="padding:8px 0;"><a href="mailto:{{ $email }}" style="color:#94a3b8;">{{ $email }}</a></td>
    </tr>
</table>

<p><strong>Message :</strong></p>
<div style="background:#0f172a;border-radius:8px;padding:16px;margin-top:8px;white-space:pre-wrap;color:#cbd5e1;font-size:15px;">{{ $content }}</div>
@endsection

@section('footer')
<p>Reçu depuis le formulaire de contact de clementtribouillard.com.</p>
@endsection
