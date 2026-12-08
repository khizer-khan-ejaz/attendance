{{--
    Workflow email (approvals, leave/WFH/OD/correction status, missed punch).
    Inline styles only — mail clients ignore <style> blocks.
    $details (label => value) renders as the same table as the Approvals popup.
--}}
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
<tr><td align="center">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr><td style="background:#1e3a8a;padding:16px 24px;color:#ffffff;font-size:16px;font-weight:700;">{{ config('app.name') }}</td></tr>

        <tr><td style="padding:24px 24px 8px;">
            <p style="margin:0 0 12px;font-size:15px;">Dear {{ $name }},</p>
            <div style="margin:0;font-size:14px;line-height:1.6;color:#334155;">{!! $body !!}</div>
        </td></tr>

        @if(!empty($details))
        <tr><td style="padding:12px 24px 4px;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:12px;">
                @if(!empty($detailsTitle))
                <tr><td colspan="2" style="padding:14px 18px;font-size:16px;font-weight:700;border-bottom:1px solid #e2e8f0;">{{ $detailsTitle }}</td></tr>
                @endif
                @foreach($details as $label => $value)
                <tr>
                    <td style="padding:10px 18px;font-size:14px;color:#64748b;width:42%;{{ $loop->last ? '' : 'border-bottom:1px solid #f1f5f9;' }}">{{ $label }}</td>
                    <td style="padding:10px 18px;font-size:14px;font-weight:700;color:#0f172a;{{ $loop->last ? '' : 'border-bottom:1px solid #f1f5f9;' }}">{{ $value }}</td>
                </tr>
                @endforeach
            </table>
        </td></tr>
        @endif

        <tr><td align="center" style="padding:22px 24px;">
            <a href="{{ $url }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 26px;border-radius:8px;">Open Skyper Attendance</a>
        </td></tr>

        <tr><td style="padding:4px 24px 20px;">@include('emails.partials.signature')</td></tr>

        <tr><td style="padding:14px 24px 20px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">
            Thank you for using Skyper Attendance. This is an automated email — please do not reply.
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
