<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Signalement de profil</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .reason { background: #fef9f0; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 4px; margin: 16px 0; white-space: pre-wrap; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <p>Un profil a été signalé.</p>

        <ul>
            <li><strong>Profil :</strong> {{ $freelancerName }} (<code>/freelancers/{{ $freelancerSlug }}</code>)</li>
            <li><strong>Signalé par :</strong> {{ $reporterEmail }}</li>
        </ul>

        <p><strong>Motif :</strong></p>
        <div class="reason">{{ $reason }}</div>

        <p>
            <a href="{{ $adminReportsUrl }}" class="btn">Voir les signalements</a>
        </p>

        <div class="footer">
            Notification automatique — panneau admin.
        </div>
    </div>
</body>
</html>
