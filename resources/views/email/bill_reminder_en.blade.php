<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payment reminder</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; background-color: #4F46E5; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold; margin: 16px 0; }
        .footer { margin-top: 32px; font-size: 0.85em; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
        .message-block { background: #f9f9f9; border-left: 4px solid #4F46E5; padding: 12px 16px; margin: 16px 0; border-radius: 0 4px 4px 0; }
    </style>
</head>
<body>
    <div class="container">
        <p>Hello {{ $name }},</p>

        @if($reminderMessage)
            <div class="message-block">{!! nl2br(e($reminderMessage)) !!}</div>
        @else
            <p>
                This is a reminder that invoice <strong>#{{ $billId }}</strong>
                for <strong>{{ $total }}&nbsp;$</strong>
                is still awaiting payment.
            </p>
        @endif

        @if($paymentLink)
            <p>You can pay this invoice directly online:</p>
            <p>
                <a href="{{ $paymentLink }}" class="btn">Pay my invoice</a>
            </p>
            <p style="font-size:0.9em;color:#666;">
                Or copy this link into your browser:
                <a href="{{ $paymentLink }}">{{ $paymentLink }}</a>
            </p>
        @endif

        <p>Thank you for your attention.</p>
        <p>Kind regards,<br />{{ $providerName }}</p>

        <div class="footer">
            This message was generated automatically, please do not reply directly.
        </div>
    </div>
</body>
</html>
