{{--
    Email signature, filled from Admin → Integrations → Mail → Signature.
    Renders nothing when no signature name is saved. Inline styles only.
--}}
@php
    $sig = \App\Models\IntegrationSetting::get('mail')?->config ?? [];
    $v = fn ($k) => trim((string) ($sig[$k] ?? ''));
@endphp
@if($v('sig_name') !== '')
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#333333;">
    <p style="margin:0 0 14px;"><b>Regards,<br>{{ $v('sig_name') }}@if($v('sig_title') !== '')<br>{{ $v('sig_title') }}@endif</b></p>

    @if($v('sig_mobile') !== '')
    <div><b>M:</b> {{ $v('sig_mobile') }}</div>
    @endif
    @if($v('sig_email') !== '')
    <div><b>E:</b> <a href="mailto:{{ $v('sig_email') }}" style="color:#0000ee;">{{ $v('sig_email') }}</a></div>
    @endif
</div>
@endif
