<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6f8;font-family:Arial,sans-serif;color:#153643;">
    <table role="presentation" style="width:100%;max-width:620px;margin:0 auto;border-collapse:collapse;background:#fff;">
        <tr>
            <td style="padding:28px 32px;">
                <h1 style="font-size:24px;margin:0 0 24px;">{{ $heading }}</h1>
                <p style="font-size:16px;line-height:24px;">Dear {{ $recipientName }},</p>
                <p style="font-size:16px;line-height:24px;">{{ $messageText }}</p>
                <p style="font-size:16px;line-height:24px;">
                    <strong>Policy:</strong> {{ $policy->title }} ({{ $policy->policy_code }})<br>
                    <strong>Department:</strong> {{ $policy->department->name ?? 'N/A' }}<br>
                    <strong>Owner:</strong> {{ $policy->owner->name ?? 'N/A' }}<br>
                    <strong>Current status:</strong> {{ $policy->status->name ?? 'N/A' }}
                </p>
                @if (!empty($comment))
                    <p style="font-size:16px;line-height:24px;">
                        <strong>Reviewer comment:</strong><br>
                        {!! nl2br(e($comment)) !!}
                    </p>
                @endif
                <p style="margin-top:28px;">
                    <a href="{{ $actionUrl }}" style="color:#002f3e;">{{ $actionText }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 32px;background:#243b5d;color:#fff;font-size:13px;">
                Lagos Business School &copy; {{ date('Y') }}
            </td>
        </tr>
    </table>
</body>
</html>
