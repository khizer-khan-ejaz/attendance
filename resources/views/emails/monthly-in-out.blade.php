{{--
    Monthly In/Out summary for one employee — the same day cells as
    Attendance → Monthly In-Out (in / out / hours), laid out as a calendar with
    one row per week so it fits a phone. Inline styles only (mail clients).
--}}
@php
    $first  = $days->first()['date'];
    $lead   = $first->dayOfWeekIso - 1;           // blank cells before day 1 (Mon-first)
    $slots  = array_merge(array_fill(0, $lead, null), $days->all());
    while (count($slots) % 7) $slots[] = null;
    $weeks  = array_chunk($slots, 7);
@endphp
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 8px;">
<tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:680px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
    <tr><td style="background:#1e3a8a;padding:16px 22px;color:#ffffff;font-size:16px;font-weight:700;">{{ config('app.name') }}</td></tr>

    <tr><td style="padding:22px 22px 6px;">
        <p style="margin:0 0 12px;font-size:14px;color:#0f172a;"><b>Dear {{ $row->employee->user->name ?? 'Employee' }},</b></p>
        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334155;">Hope you are doing well.</p>
        <p style="margin:0;font-size:14px;line-height:1.6;color:#334155;">
            Please find below the attendance details for <b>{{ $monthLabel }}</b>. Kindly review your attendance and,
            if you notice any discrepancies, request the necessary corrections at the earliest or contact the HR department.
        </p>
    </td></tr>

    {{-- Totals --}}
    <tr><td style="padding:14px 22px 4px;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-align:center;width:20%;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">Days present</div>
                    <div style="font-size:22px;font-weight:800;color:#15803d;margin-top:4px;">{{ $row->present }}</div>
                </td>
                <td style="width:8px;"></td>
                <td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-align:center;width:20%;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">Days absent</div>
                    <div style="font-size:22px;font-weight:800;color:{{ $row->absent ? '#dc2626' : '#0f172a' }};margin-top:4px;">{{ $row->absent }}</div>
                </td>
                <td style="width:8px;"></td>
                <td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-align:center;width:20%;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">No check-out</div>
                    <div style="font-size:22px;font-weight:800;color:{{ $row->missing ? '#dc2626' : '#0f172a' }};margin-top:4px;">{{ $row->missing }}</div>
                </td>
                <td style="width:8px;"></td>
                <td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-align:center;width:20%;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">Leave</div>
                    <div style="font-size:22px;font-weight:800;color:#0369a1;margin-top:4px;">{{ $row->cells->where('status', 'leave')->count() }}</div>
                </td>
                <td style="width:8px;"></td>
                <td style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-align:center;width:20%;">
                    <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">WFH</div>
                    <div style="font-size:22px;font-weight:800;color:#0369a1;margin-top:4px;">{{ $row->cells->where('status', 'wfh')->count() }}</div>
                </td>
            </tr>
        </table>
    </td></tr>

    {{-- Calendar: Mon → Sun --}}
    <tr><td style="padding:14px 14px 6px;">
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:separate;border-spacing:3px;table-layout:fixed;">
            @foreach($weeks as $week)
            <tr>
                @foreach($week as $day)
                    @if(!$day)
                    <td style="padding:0;"></td>
                    @else
                    @php $c = $row->cells[$day['day']]; @endphp
                    <td valign="top" style="background:{{ !empty($c['absent']) ? '#fef2f2' : ($day['weekend'] ? '#f1f5f9' : '#f8fafc') }};border-radius:8px;padding:8px 3px 9px;text-align:center;">
                        <div style="font-size:14px;font-weight:700;color:#334155;">{{ $day['day'] }}</div>
                        <div style="font-size:10px;color:#94a3b8;text-transform:uppercase;margin-bottom:6px;">{{ $day['date']->format('D') }}</div>
                        @if($c['in'] || $c['out'])
                            <div style="font-size:12px;color:#15803d;">{{ $c['in'] ?? '--:--' }}</div>
                            <div style="font-size:12px;color:{{ $c['in'] && !$c['out'] ? '#dc2626' : '#b45309' }};">{{ $c['out'] ?? '--:--' }}</div>
                            <div style="border-top:1px dashed #cbd5e1;margin:4px 6px 0;padding-top:3px;font-size:12px;font-weight:800;color:#1e40af;">
                                @if($c['hours'] && !$c['invalid']){{ $c['hours'] }}h @else &nbsp; @endif
                            </div>
                        @else
                            @if($day['holiday'] || $c['status'] === 'holiday')
                            <div style="font-size:11px;font-weight:800;color:#7c3aed;margin-top:4px;" title="{{ $day['holiday'] ?? 'Holiday' }}">Holiday</div>
                            @elseif(isset(['leave'=>1,'wfh'=>1,'on_duty'=>1,'week_off'=>1][$c['status'] ?? '']))
                            <div style="font-size:11px;font-weight:800;color:#0369a1;margin-top:4px;">{{ ['leave'=>'Leave','wfh'=>'WFH','on_duty'=>'OD','week_off'=>'Week off'][$c['status']] }}</div>
                            @elseif(!empty($c['absent']))
                            <div style="font-size:11px;font-weight:800;color:#dc2626;margin-top:4px;">Absent</div>
                            @else
                            <div style="font-size:12px;color:#cbd5e1;">&middot;</div>
                            @endif
                        @endif
                    </td>
                    @endif
                @endforeach
            </tr>
            @endforeach
        </table>
    </td></tr>

    <tr><td style="padding:6px 22px 4px;font-size:11.5px;color:#64748b;">
        <span style="color:#15803d;font-weight:700;">Green</span> = check-in &nbsp;·&nbsp;
        <span style="color:#b45309;font-weight:700;">Brown</span> = check-out &nbsp;·&nbsp;
        <span style="color:#1e40af;font-weight:700;">Blue</span> = hours worked &nbsp;·&nbsp;
        <span style="color:#dc2626;font-weight:700;">Absent</span> = weekday with no punch
    </td></tr>

    <tr><td style="padding:18px 22px 22px;font-size:14px;line-height:1.6;color:#334155;">
        <p style="margin:0 0 12px;color:#0f172a;"><b>
            Please note that salary and DA (if applicable) will be processed based on the attendance records
            captured in the SKYPER Attendance Application.
        </b></p>
        <p style="margin:0 0 18px;">Your timely review and confirmation will help ensure accurate salary processing.</p>
        {{-- Full signature from Admin → Integrations → Mail → Signature. --}}
        @if(trim((string) (\App\Models\IntegrationSetting::get('mail')?->config['sig_name'] ?? '')) !== '')
        @include('emails.partials.signature')
        @else
        <p style="margin:0;color:#0f172a;"><b>Regards,<br>{{ (\App\Models\IntegrationSetting::get('mail')?->config['from_name'] ?? null) ?: 'HR' }}</b></p>
        @endif
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
