{{--
    Biometric Punch Report — one row per employee for the selected window.

    The attendance reports show the derived check-in/check-out pair; this one
    shows what the device actually recorded. Clicking a row opens every punch
    behind that summary, fetched from reports.biometric.punches as JSON so the
    page stays light no matter how many punches the window holds.
--}}
@extends('admin.layouts.app')
@section('title','Biometric Punch Report')
@section('crumb','Reports')
@section('subtitle','Device punches by employee — click a row for the full punch log')

@section('content')
@php
  $role      = auth()->user()->role;
  $totalRows = $rows->count();
  $withData  = $rows->where('punches', '>', 0)->count();
  $punchSum  = $rows->sum('punches');
  $pendingSum = $rows->sum('pending');
@endphp

{{-- ─────────── Filter ─────────── --}}
<div class="card" style="margin-bottom:16px;">
  <div class="card-body">
    <form method="GET" action="{{ route("$role.reports.biometric") }}" class="bio-bar">
      <div class="form-group">
        <label class="form-label">From</label>
        <input type="date" name="from" value="{{ $from }}" max="{{ now()->toDateString() }}" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">To</label>
        <input type="date" name="to" value="{{ $to }}" max="{{ now()->toDateString() }}" class="form-control">
      </div>
      <div class="bio-bar-actions">
        <button class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button>
        <a href="{{ route("$role.reports") }}" class="btn btn-outline"><i class="fas fa-arrow-left"></i> All Reports</a>
      </div>
    </form>
  </div>
</div>

{{-- ─────────── Counters ─────────── --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-lbl">Employees</div>
    <div class="stat-val">{{ $totalRows }}</div>
    <div class="stat-note">{{ $withData }} with punches in range</div>
  </div>
  <div class="stat-card good">
    <div class="stat-lbl">Total Punches</div>
    <div class="stat-val">{{ number_format($punchSum) }}</div>
    <div class="stat-note">{{ \Carbon\Carbon::parse($from)->format('d M') }} &ndash; {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</div>
  </div>
  <div class="stat-card critical">
    <div class="stat-lbl">No Punches</div>
    <div class="stat-val">{{ $totalRows - $withData }}</div>
    <div class="stat-note">Nothing recorded by any device</div>
  </div>
  <div class="stat-card violet">
    <div class="stat-lbl">Unprocessed</div>
    <div class="stat-val">{{ number_format($pendingSum) }}</div>
    <div class="stat-note">Not yet turned into attendance</div>
  </div>
</div>

{{-- ─────────── Employee-wise table ─────────── --}}
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-fingerprint"></i> Punches by Employee</span>
    <span style="font-size:11.5px;color:var(--muted);font-weight:600;">Click any row for the full punch log</span>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Department</th>
          <th>Days</th>
          <th>Punches</th>
          <th>First Punch</th>
          <th>Last Punch</th>
          <th>Unprocessed</th>
          <!-- <th></th> -->
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $row)
          <tr class="bio-row" tabindex="0" role="button"
              data-url="{{ route("$role.reports.biometric.punches", ['employee' => $row->employee->id, 'from' => $from, 'to' => $to]) }}"
              aria-label="Punch log for {{ $row->name }}">
            <td>
              <div style="font-weight:600;">{{ $row->name }}</div>
              <div style="font-size:11px;color:var(--muted);"><code>{{ $row->code }}</code></div>
            </td>
            <td>{{ $row->department ?: '—' }}</td>
            <td style="font-variant-numeric:tabular-nums;">{{ $row->days ?: '—' }}</td>
            <td>
              @if($row->punches)
                <span class="badge badge-approved">{{ $row->punches }}</span>
              @else
                <span class="badge badge-absent">0</span>
              @endif
            </td>
            <td style="font-variant-numeric:tabular-nums;">
              {{ $row->first_punch ? \Carbon\Carbon::parse($row->first_punch)->format('d M, H:i:s') : '—' }}
            </td>
            <td style="font-variant-numeric:tabular-nums;">
              {{ $row->last_punch ? \Carbon\Carbon::parse($row->last_punch)->format('d M, H:i:s') : '—' }}
            </td>
            <td>
              @if($row->pending)
                <span class="badge badge-pending">{{ $row->pending }}</span>
              @else
                <span style="color:var(--muted);">—</span>
              @endif
            </td>
            <!-- <td style="text-align:right;">
              <span class="btn btn-outline btn-sm" style="pointer-events:none;">
                <i class="fas fa-list"></i> View punches
              </span>
            </td> -->
          </tr>
        @empty
          <tr>
            <td colspan="8" style="text-align:center;color:var(--muted);padding:28px;">
              No employees in scope for this report.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ─────────── Punch-log popup ─────────── --}}
<div class="sky-modal" id="bioModal" hidden>
  <div class="sky-modal-backdrop" data-modal-close></div>

  <div class="sky-modal-panel bio-modal-panel" role="dialog" aria-modal="true" aria-labelledby="bioModalTitle">
    <div class="sky-modal-head">
      <div class="sky-modal-icon"><i class="fas fa-fingerprint"></i></div>
      <div>
        <div class="sky-modal-title" id="bioModalTitle">Punch log</div>
        <div class="sky-modal-sub" id="bioModalSub">Loading…</div>
      </div>
      <button type="button" class="sky-modal-close" data-modal-close aria-label="Close"><i class="fas fa-xmark"></i></button>
    </div>

    <div class="sky-modal-body" id="bioModalBody">
      <div class="bio-loading"><i class="fas fa-circle-notch fa-spin"></i> Loading punches…</div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
.bio-bar{display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap;}
.bio-bar .form-group{min-width:170px;margin:0;}
.bio-bar-actions{display:flex;gap:9px;}
.bio-row{cursor:pointer;transition:background .12s;}
.bio-row:hover,.bio-row:focus{background:var(--surface-2);outline:none;}
.bio-row:focus{box-shadow:inset 0 0 0 2px var(--brand);}
/* The shared .sky-modal-panel scrolls as a whole, which drags the header out of
   view on a long punch log. Scoped override: the panel becomes a flex column
   that never scrolls itself, so the head stays put and only the body moves. */
.bio-modal-panel{
  max-width:620px;
  display:flex;flex-direction:column;
  max-height:calc(100vh - 40px);
  overflow:hidden;
}
.bio-modal-panel .sky-modal-head{
  flex:0 0 auto;
  background:var(--surface-1);
  border-radius:16px 16px 0 0;
}
.bio-modal-panel .sky-modal-body{
  flex:1 1 auto;
  overflow-y:auto;
  -webkit-overflow-scrolling:touch;
  overscroll-behavior:contain;
}
/* Keep the employee name from shoving the close button off the edge. */
.bio-modal-panel .sky-modal-head > div:nth-child(2){min-width:0;}
.bio-modal-panel .sky-modal-title,
.bio-modal-panel .sky-modal-sub{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.bio-loading{padding:28px;text-align:center;color:var(--muted);font-size:12.5px;}
.bio-day{border:1px solid var(--border);border-radius:10px;margin-bottom:12px;overflow:hidden;}
.bio-day-head{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:10px 13px;background:var(--surface-2);font-size:12px;font-weight:700;
  border-bottom:1px solid var(--border);
}
.bio-day-head span{font-weight:600;color:var(--muted);font-size:11.5px;}
.bio-punches{display:flex;flex-wrap:wrap;gap:7px;padding:12px 13px;}
.bio-punch{
  display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:8px;
  background:var(--surface-2);border:1px solid var(--border);
  font-size:11.5px;font-variant-numeric:tabular-nums;
}
.bio-punch.is-first{background:var(--good-t,#e7f7ef);border-color:#9ad9bb;}
.bio-punch.is-last{background:var(--brand-t);border-color:#a8bdf0;}
.bio-punch small{color:var(--muted);font-size:10px;}
.bio-legend{display:flex;gap:14px;font-size:11px;color:var(--muted);margin-bottom:12px;flex-wrap:wrap;}
.bio-dot{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px;vertical-align:middle;}
</style>
@endpush

@push('scripts')
<script>
(function () {
  var modal = document.getElementById('bioModal');
  if (!modal) return;

  var body    = document.getElementById('bioModalBody');
  var title   = document.getElementById('bioModalTitle');
  var sub     = document.getElementById('bioModalSub');
  var request = 0;   // guards against a slow response overwriting a newer one

  function open() {
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(function () { modal.classList.add('is-open'); });
  }

  function close() {
    if (modal.hidden) return;
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(function () { modal.hidden = true; }, 220);
  }

  function esc(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function render(data) {
    title.textContent = data.employee.name;
    sub.textContent = data.employee.code + ' · ' + data.total + ' punch(es) · '
                    + data.from + ' to ' + data.to;

    if (!data.days.length) {
      body.innerHTML = '<div class="bio-loading">No punches recorded in this window.</div>';
      return;
    }

    var html = '<div class="bio-legend">'
      + '<span><i class="bio-dot" style="background:#9ad9bb;"></i>First punch of the day (check-in)</span>'
      + '<span><i class="bio-dot" style="background:#a8bdf0;"></i>Last punch of the day (check-out)</span>'
      + '</div>';

    data.days.forEach(function (day) {
      html += '<div class="bio-day">'
           +  '<div class="bio-day-head">' + esc(day.label)
           +  '<span>' + day.count + ' punch(es) · ' + esc(day.first) + ' → ' + esc(day.last) + '</span>'
           +  '</div><div class="bio-punches">';

      day.punches.forEach(function (punch, i) {
        // Single-punch days are a check-in with no check-out, so don't paint it as both.
        var cls = 'bio-punch';
        if (i === 0) { cls += ' is-first'; }
        else if (i === day.punches.length - 1) { cls += ' is-last'; }

        // device_id now carries the reader's MID, so show what it means.
        var dir = punch.type === 'in' ? 'IN' : (punch.type === 'out' ? 'OUT' : '?');
        html += '<span class="' + cls + '">' + esc(punch.time)
             +  '<small>' + dir + '</small></span>';
      });

      html += '</div></div>';
    });

    body.innerHTML = html;
  }

  function load(url, label) {
    var ticket = ++request;
    title.textContent = label || 'Punch log';
    sub.textContent = 'Loading…';
    body.innerHTML = '<div class="bio-loading"><i class="fas fa-circle-notch fa-spin"></i> Loading punches…</div>';
    open();

    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (res) {
        if (!res.ok) { throw new Error('HTTP ' + res.status); }
        return res.json();
      })
      .then(function (data) { if (ticket === request) { render(data); } })
      .catch(function (err) {
        if (ticket !== request) return;
        sub.textContent = 'Could not load';
        body.innerHTML = '<div class="bio-loading">Could not load the punch log ('
                       + esc(err.message) + '). Please try again.</div>';
      });
  }

  document.querySelectorAll('.bio-row').forEach(function (row) {
    function trigger() {
      load(row.dataset.url, row.querySelector('div').textContent.trim());
    }
    row.addEventListener('click', trigger);
    row.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); trigger(); }
    });
  });

  modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
    el.addEventListener('click', close);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { close(); }
  });
})();
</script>
@endpush
