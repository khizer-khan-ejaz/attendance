@extends('admin.layouts.app')
@section('title','Attd_Matrix Sync')
@section('crumb','Configuration / Integrations')
@section('subtitle','Pull device punches and push attendance for a selected date')

@section('content')

{{-- ─────────── Date selector + actions ─────────── --}}
<div class="card" style="margin-bottom:16px;">
  <div class="card-body">
    <div class="matrix-bar">
      <form method="GET" action="{{ route('admin.attd-matrix.index') }}" class="matrix-datebox">
        <div class="form-group">
          <label class="form-label">Select Date</label>
          <input type="date" name="date" value="{{ $date->toDateString() }}"
                 max="{{ now()->toDateString() }}" class="form-control" onchange="this.form.submit()">
        </div>
      </form>

      <div class="matrix-actions">
        <form method="POST" action="{{ route('admin.attd-matrix.pull') }}">
          @csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}">
          <button class="btn btn-primary"><i class="fas fa-cloud-arrow-down"></i> Pull from Device</button>
        </form>

        <form method="POST" action="{{ route('admin.attd-matrix.process') }}">
          @csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}">
          <button class="btn btn-outline" @disabled($punches->isEmpty())><i class="fas fa-gears"></i> Process to Attendance</button>
        </form>

        <form method="POST" action="{{ route('admin.attd-matrix.push') }}">
          @csrf<input type="hidden" name="date" value="{{ $date->toDateString() }}">
          <button class="btn btn-outline" @disabled(!$pushEnabled || !$outbound)
                  title="{{ $pushEnabled ? 'Send these punch events to the vendor' : 'Push not configured — set ATTD_MATRIX_PUSH_URL to enable' }}">
            <i class="fas fa-cloud-arrow-up"></i> Push Attendance
          </button>
        </form>
      </div>
    </div>

    <div class="matrix-endpoint">
      <i class="fas fa-cloud-arrow-down"></i> <code>{{ $endpoint }}</code>
      @if($pushEnabled)
        <i class="fas fa-cloud-arrow-up" style="margin-left:8px;"></i> <code>{{ $pushEndpoint }}</code>
      @else
        <span class="badge badge-pending" style="margin-left:8px;">Read-only — push not configured</span>
      @endif
    </div>
  </div>
</div>

{{-- ─────────── Counters ─────────── --}}
@php
  $matched   = $punches->filter(fn($p) => $employees->has($p->employee_code));
  $unmatched = $punches->reject(fn($p) => $employees->has($p->employee_code));
@endphp

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-lbl">Punches Received</div>
    <div class="stat-val">{{ $punches->count() }}</div>
    <div class="stat-note">{{ $punches->pluck('employee_code')->unique()->count() }} unique device codes</div>
  </div>
  <div class="stat-card good">
    <div class="stat-lbl">Matched to Employees</div>
    <div class="stat-val">{{ $matched->count() }}</div>
    <div class="stat-note">Ready to process</div>
  </div>
  <div class="stat-card critical">
    <div class="stat-lbl">Unmatched Codes</div>
    <div class="stat-val">{{ $unmatched->pluck('employee_code')->unique()->count() }}</div>
    <div class="stat-note">No employee with this ID</div>
  </div>
  <div class="stat-card violet">
    <div class="stat-lbl">Outbound Events</div>
    <div class="stat-val">{{ count($outbound) }}</div>
    <div class="stat-note">Check-in / check-out events to send</div>
  </div>
</div>

{{-- ─────────── Received data ─────────── --}}
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-download"></i> Received &mdash; {{ $date->format('d M Y') }}</span>
    <span style="font-size:11.5px;color:var(--muted);font-weight:600;">
      {{ $punches->count() }} punch(es) &middot; grouped by device code
    </span>
  </div>

  @if($punches->isEmpty())
    <div class="card-body matrix-empty">
      <i class="fas fa-inbox"></i>
      <p>No punches stored for this date.</p>
      <small>
        The vendor feed accepts <strong>any date</strong> — hit &ldquo;Pull from Device&rdquo;
        to fetch this day's punches.
      </small>
    </div>
  @else
    <div style="overflow-x:auto; height:400px; max-height:400px;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Device Code <i class="fas fa-arrow-down-short-wide" style="font-size:10px;opacity:.6;"></i></th>
            <th>Employee</th>
            <th>Punch Time</th>
            <th>Direction</th>
            <th>Vendor Flag</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach($punches as $punch)
          @php $emp = $employees->get($punch->employee_code); @endphp
          <tr>
            <td><code>{{ $punch->employee_code }}</code></td>
            <td>
              @if($emp)
                {{ $emp->user->name ?? '—' }}
              @else
                <span style="color:var(--critical-c);font-weight:600;">Unmatched</span>
              @endif
            </td>
            <td style="font-variant-numeric:tabular-nums;">{{ $punch->punch_time->format('H:i:s') }}</td>
            <td>
              @php $mid = $punch->raw_payload['MID'] ?? null; @endphp
              @if($punch->punch_type === 'in')
                <span class="badge badge-approved">IN</span>
              @elseif($punch->punch_type === 'out')
                <span class="badge badge-rejected">OUT</span>
              @else
                <span class="badge badge-pending">Unknown</span>
              @endif
              @if($mid !== null)
                <span style="font-size:10.5px;color:var(--muted);">MID {{ $mid }}</span>
              @endif
            </td>
            <td>
              <span class="badge {{ ($punch->raw_payload['PROCflg'] ?? '0') === '1' ? 'badge-approved' : 'badge-pending' }}">
                PROCflg {{ $punch->raw_payload['PROCflg'] ?? '—' }}
              </span>
            </td>
            <td>
              <span class="badge {{ $punch->processed ? 'badge-approved' : 'badge-pending' }}">
                {{ $punch->processed ? 'Processed' : 'Pending' }}
              </span>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>

{{-- ─────────── Push response (only right after a push) ─────────── --}}
@if(session('push_batches'))
  @php $batches = session('push_batches'); @endphp
  <div class="card" style="margin-top:16px;">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-reply"></i> Vendor Push Response</span>
      <span style="font-size:11.5px;color:var(--muted);font-weight:600;">{{ count($batches) }} batch(es)</span>
    </div>
    <div class="card-body">
      <table class="data-table" style="margin-bottom:14px;">
        <thead>
          <tr><th>#</th><th>Events Sent</th><th>HTTP</th><th>Status</th><th>Inserted</th><th>Failed</th></tr>
        </thead>
        <tbody>
          @foreach($batches as $i => $batch)
            <tr>
              <td>{{ $i + 1 }}</td>
              <td>{{ $batch['count'] }}</td>
              <td>
                <span class="badge {{ $batch['status'] === 200 ? 'badge-approved' : 'badge-pending' }}">
                  {{ $batch['status'] }}
                </span>
              </td>
              <td>
                @php $ok = $batch['body']['status'] ?? null; @endphp
                @if($ok === null)
                  <span style="color:var(--muted);">&mdash;</span>
                @else
                  <span class="badge {{ $ok ? 'badge-approved' : 'badge-rejected' }}">
                    {{ $ok ? 'true' : 'false' }}
                  </span>
                @endif
              </td>
              <td>{{ $batch['body']['inserted'] ?? '—' }}</td>
              <td>{{ $batch['body']['failed'] ?? '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>

      <small style="font-size:11.5px;color:var(--muted);">
        The endpoint reports <code>inserted: 0</code> even on success, so confirm rows landed in
        <code>Mx_ATDEventTrn</code>. Raw replies below.
      </small>

      <pre class="matrix-json" style="margin-top:10px;">{{ json_encode(array_map(fn($b) => $b['body'], $batches), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
  </div>
@endif

{{-- ─────────── Outbound preview ─────────── --}}
<div class="card" style="margin-top:16px;">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-upload"></i> Outbound Payload Preview</span>
    <span style="font-size:11.5px;color:var(--muted);font-weight:600;">{{ count($outbound) }} event(s)</span>
  </div>
  <div class="card-body">
    @if(!$outbound)
      <div class="matrix-empty">
        <p>No attendance computed for this date yet.</p>
        <small>Process punches into attendance first — the push sends one event per check-in and check-out.</small>
      </div>
    @else
      <pre class="matrix-json">{{ json_encode(array_slice($outbound, 0, 25), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}@if(count($outbound) > 25)

… and {{ count($outbound) - 25 }} more @endif</pre>
    @endif
  </div>
</div>
@endsection

@push('styles')
<style>
.matrix-bar{display:flex;align-items:flex-end;gap:16px;flex-wrap:wrap;justify-content:space-between;}
.matrix-datebox .form-group{min-width:190px;}
.matrix-actions{display:flex;gap:9px;flex-wrap:wrap;}
.matrix-actions form{margin:0;}
.matrix-endpoint{
  margin-top:14px;padding-top:12px;border-top:1px solid var(--border);
  font-size:11.5px;color:var(--muted);display:flex;align-items:center;gap:7px;flex-wrap:wrap;
}
.matrix-endpoint code{background:var(--surface-2);padding:2px 7px;border-radius:6px;font-size:11.5px;}
.matrix-empty{text-align:center;padding:28px 16px;color:var(--text-secondary);}
.matrix-empty i{font-size:26px;color:var(--muted);margin-bottom:10px;display:block;}
.matrix-empty p{font-weight:600;margin:0 0 5px;}
.matrix-empty small{font-size:11.5px;color:var(--muted);}
.matrix-json{
  background:var(--surface-2);border:1px solid var(--border);border-radius:10px;
  padding:14px;font-size:11.5px;line-height:1.6;overflow-x:auto;margin:0;
  max-height:340px;overflow-y:auto;
}
button[disabled]{opacity:.5;cursor:not-allowed;}
button[disabled]:hover{transform:none;box-shadow:none;}
</style>
@endpush
