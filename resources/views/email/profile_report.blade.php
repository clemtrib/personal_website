@extends('email.layout')

@section('title', __('Signalement — :name', ['name' => $freelancerName]))

@section('content')
<h1>{{ __('Profil signalé') }}</h1>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;width:140px;">{{ __('Profil') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;">{{ $freelancerName }} <span style="color:#64748b;">(/freelancers/{{ $freelancerSlug }})</span></td>
    </tr>
    <tr>
        <td style="padding:8px 0;color:#94a3b8;border-bottom:1px solid #334155;">{{ __('Signalé par') }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #334155;"><a href="mailto:{{ $reporterEmail }}" style="color:#94a3b8;">{{ $reporterEmail }}</a></td>
    </tr>
</table>

<p><strong>{{ __('Motif :') }}</strong></p>
<div class="highlight" style="border-color:#f59e0b;background:#1a1200;color:#fde68a;white-space:pre-wrap;">{{ $reason }}</div>

<p style="text-align:center;">
    <a href="{{ $adminReportsUrl }}" class="btn">{{ __('Voir les signalements →') }}</a>
</p>
@endsection

@section('footer')
<p>{{ __('Notification automatique — panneau admin :app.', ['app' => config('site.saas_name')]) }}</p>
@endsection
