@extends('admin.layouts.app')
@section('title','Integrations')
@section('content')
<p style="font-size:13px;color:var(--text-secondary);margin-bottom:18px;">
    Outgoing mail server used for notifications, OTP and report delivery.
    Credentials are stored server-side and never shown to employees. Toggle "Enabled" once you've verified the connection works.
</p>

@php
$labels = [
    'mail' => ['title' => 'Email (SMTP)', 'icon' => 'fa-envelope', 'note' => 'Outgoing mail for notifications, OTP and reports. Saved here overrides the .env mailer once enabled.'],
];
@endphp

<div style="display:grid;grid-template-columns:1fr;gap:16px;max-width:620px;">
@foreach($definitions as $key => $fields)
@php $setting = $settings[$key] ?? null; @endphp
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas {{ $labels[$key]['icon'] ?? 'fa-plug' }}"></i> {{ $labels[$key]['title'] ?? ucfirst($key) }}</span>
        {!! $setting?->is_enabled ? '<span class="badge badge-active">Enabled</span>' : '<span class="badge badge-inactive">Disabled</span>' !!}
    </div>
    <div class="card-body">
        <p style="font-size:12px;color:var(--muted);margin-bottom:12px;">{{ $labels[$key]['note'] ?? '' }}</p>
        <form action="{{ route('admin.integrations.update', $key) }}" method="POST">
            @csrf
            @foreach($fields as $field)
            @if($field === 'sig_name')
            <div style="margin:18px 0 10px;padding-top:14px;border-top:1px solid var(--border);">
                <b style="font-size:14px;"><i class="fas fa-signature"></i> Email signature</b>
                <p style="font-size:11px;color:var(--muted);margin:4px 0 0;">Added at the end of every system email. Leave "Name" empty to turn it off.</p>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;column-gap:12px;">
            @endif
            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label">{{ [
                    'encryption' => 'Security', 'cc' => 'Cc (copy every email to)',
                    'sig_name' => 'Name', 'sig_title' => 'Designation', 'sig_mobile' => 'Mobile (M)',
                    'sig_email' => 'Email (E)',
                ][$field] ?? ucwords(str_replace('_',' ',$field)) }}</label>
                @if($key === 'mail' && $field === 'encryption')
                <select name="encryption" class="form-control">
                    @foreach(['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', '' => 'None'] as $val => $text)
                    <option value="{{ $val }}" @selected(($setting->config['encryption'] ?? 'tls') === $val)>{{ $text }}</option>
                    @endforeach
                </select>
                @elseif($key === 'mail' && $field === 'cc')
                <input type="text" name="cc" class="form-control" value="{{ $setting->config['cc'] ?? '' }}"
                       placeholder="hr@company.com, manager@company.com" autocomplete="off">
                <span style="font-size:11px;color:var(--muted);">Optional. Separate multiple addresses with commas. Every outgoing email is copied to these.</span>
                @else
                <input type="{{ str_contains($field,'secret') || str_contains($field,'token') || str_contains($field,'password') ? 'password' : 'text' }}"
                       name="{{ $field }}" class="form-control" value="{{ $setting->config[$field] ?? '' }}"
                       autocomplete="{{ str_contains($field,'password') ? 'new-password' : 'off' }}">
                @endif
            </div>
            @if($field === 'sig_email')</div>@endif
            @endforeach
            <label class="checkbox-label d-inline" style="margin:15px 0px;">
                <input type="checkbox" name="is_enabled" value="1" @checked($setting?->is_enabled)> Enabled
            </label>
            <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-save"></i> Save</button>
        </form>

        @if($key === 'mail')
        <form action="{{ route('admin.integrations.mail.test') }}" method="POST"
              style="display:flex;gap:8px;align-items:flex-end;margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
            @csrf
            <div class="form-group" style="flex:1;margin:0;">
                <label class="form-label">Send a test email to</label>
                <input type="email" name="to" class="form-control" placeholder="you@company.com" required>
            </div>
            <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-paper-plane"></i> Send test</button>
        </form>

        <form action="{{ route('admin.integrations.mail.test-missed-punch') }}" method="POST"
              style="display:flex;gap:8px;align-items:flex-end;margin-top:14px;">
            @csrf
            <div class="form-group" style="flex:1;margin:0;">
                <label class="form-label">Test missed-punch reminder for employee</label>
                <input type="text" name="employee_id" class="form-control" placeholder="Employee code, e.g. SKY109041" required>
            </div>
            <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-user-clock"></i> Send reminder</button>
        </form>
        <p style="font-size:11px;color:var(--muted);margin-top:6px;">
            Sends the real missed-punch email to that employee's address now — for testing the daily 10:10 reminder.
        </p>
        @endif
    </div>
</div>
@endforeach
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-envelope-open-text"></i> Emails sent by the system</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Email</th><th>Goes to</th><th>When it is sent</th><th></th></tr></thead>
            <tbody>
                @foreach(\App\Http\Controllers\Admin\IntegrationController::mailCatalog() as $mkey => $m)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td style="font-weight:600;">{{ $m['name'] }}<div style="font-size:11px;color:var(--muted);font-weight:400;">{{ $mkey }}</div></td>
                    <td style="white-space:nowrap;">{{ $m['to'] }}</td>
                    <td style="font-size:12.5px;color:var(--text-secondary);">{{ $m['when'] }}</td>
                    <td><button type="button" class="btn btn-outline btn-sm" data-url="{{ route('admin.integrations.mail.preview', $mkey) }}" data-title="{{ $m['name'] }}" onclick="mailPreview(this)"><i class="fas fa-eye"></i> Preview</button></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="padding:10px 16px;font-size:11.5px;color:var(--muted);">
        Text comes from the active Email Template for that key, otherwise the built-in default. Any Cc set above is added to every email.
    </div>
</div>

<div id="mailPreviewModal" onclick="if(event.target===this) this.style.display='none'" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:2000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--surface,#fff);border-radius:12px;width:720px;max-width:100%;height:85vh;display:flex;flex-direction:column;overflow:hidden;">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:1px solid var(--border);">
            <b id="mailPreviewTitle">Preview</b>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('mailPreviewModal').style.display='none'">Close</button>
        </div>
        <iframe id="mailPreviewFrame" style="flex:1;border:0;width:100%;background:#fff;"></iframe>
    </div>
</div>
<script>
function mailPreview(btn) {
    document.getElementById('mailPreviewTitle').textContent = btn.dataset.title;
    document.getElementById('mailPreviewFrame').src = btn.dataset.url;
    document.getElementById('mailPreviewModal').style.display = 'flex';
}
</script>
@endsection
