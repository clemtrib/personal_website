@extends('email.layout')

@section('title', 'Signalement — ' . $freelancerName)

@section('content')
<h1>Profil signalé</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:140px;">Profil</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;">{{ $freelancerName }} <span style="color:#64748b;">(/freelancers/{{ $freelancerSlug }})</span></td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">Signalé par</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;"><a href="mailto:{{ $reporterEmail }}" style="color:#94a3b8;">{{ $reporterEmail }}</a></td>
    </tr>
</table>

<p><strong>Motif :</strong></p>
<div class="highlight" style="border-color:#f59e0b;background:#1a1200;color:#fde68a;white-space:pre-wrap;">{{ $reason }}</div>

<p style="text-align:center;">
    <a href="{{ $adminReportsUrl }}" class="btn">Voir les signalements →</a>
</p>
@endsection

@section('footer')
<p>Notification automatique — panneau admin {{ config('site.saas_name') }}.</p>
@endsection
