@extends('admin.layouts.app')
@section('title','HR Dashboard')
@section('crumb','Human Resources')
@section('subtitle', now()->format('l, d M Y'))

@section('actions')
<a href="{{ route('hr.reports.payroll') }}" class="btn"><i class="fas fa-file-invoice-dollar"></i> Payroll report</a>
<a href="{{ route('hr.approvals') }}" class="btn btn-primary"><i class="fas fa-list-check"></i> Approvals</a>
@endsection

@section('content')
@php $total = $employees->count(); $rate = $total ? round($present/$total*100,1) : 0; @endphp

<div class="sky-hero">
    <div>
        <div class="sky-hero-chip">{{ now()->format('l · d M Y') }}</div>
        <h2>{{ $rate }}% organisation attendance</h2>
        <p>{{ $late }} late {{ Str::plural('arrival',$late) }} and {{ $pendingCorrections }} unresolved {{ Str::plural('correction',$pendingCorrections) }} before the payroll lock.</p>
        <div class="sky-hero-actions">
            <a href="{{ route('hr.approvals') }}" class="sky-hero-btn">Review approvals</a>
            <a href="{{ route('hr.reports.exceptions') }}" class="sky-hero-btn ghost">Exception report</a>
        </div>
    </div>
    <div class="sky-hero-glyph"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6"><path d="M4 20V9M10 20V4M16 20v-7M22 20H2"></path></svg></div>
</div>

<div class="stat-grid">
    <div class="stat-card good team-filter" data-filter="present,late" style="cursor:pointer;" title="Click to filter the staff list">
        <div><div class="stat-lbl">Present today</div><div class="stat-val">{{ $present }}<span class="stat-suffix">/{{ $total }}</span></div>
        <div class="sky-meter"><div class="good" style="width:{{ $rate }}%"></div></div>
        <div class="stat-note"><i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officePresent }}</b> &nbsp;·&nbsp; <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientPresent }}</b> &nbsp;·&nbsp; <span style="color:var(--good);font-weight:700;">{{ $rate }}%</span></div></div>
        <div class="stat-icon good"><i class="fas fa-user-check"></i></div>
    </div>
    <div class="stat-card critical team-filter" data-filter="absent" style="cursor:pointer;" title="Click to filter the staff list">
        <div><div class="stat-lbl">Absent</div><div class="stat-val">{{ $absent }}</div>
        <div class="sky-meter"><div class="critical" style="width:{{ $total ? round($absent / $total * 100) : 0 }}%"></div></div>
        <div class="stat-note"><i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officeAbsent }}</b> &nbsp;·&nbsp; <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientAbsent }}</b> &nbsp;·&nbsp; <span style="color:var(--critical);font-weight:700;">{{ $total ? round($absent / $total * 100, 1) : 0 }}%</span></div></div>
        <div class="stat-icon critical"><i class="fas fa-user-xmark"></i></div>
    </div>
    <div class="stat-card warning team-filter" data-filter="late" style="cursor:pointer;" title="Click to filter the staff list">
        <div><div class="stat-lbl">Late arrivals</div><div class="stat-val">{{ $late }}</div>
        <div class="sky-meter"><div class="warning" style="width:{{ $total ? round($late / $total * 100) : 0 }}%"></div></div>
        <div class="stat-note">Past grace period</div></div>
        <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card teal team-filter" data-filter="wfh" style="cursor:pointer;" title="Click to filter the staff list">
        <div><div class="stat-lbl">Remote today</div><div class="stat-val">{{ $wfh }}</div>
        <div class="sky-meter"><div class="teal" style="width:{{ $total ? round($wfh / $total * 100) : 0 }}%"></div></div>
        <div class="stat-note">Approved WFH</div></div>
        <div class="stat-icon teal"><i class="fas fa-house-laptop"></i></div>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">Staff today <span id="teamFilterLabel" style="font-weight:600;color:var(--text-secondary);font-size:12.5px;"></span></span>
        <a href="#" id="teamFilterClear" hidden style="font-size:12.5px;font-weight:700;color:var(--text-secondary);">Clear filter ✕</a>
    </div>
    <div class="table-wrap">
        <table class="data-table" id="teamTodayTable">
            <thead><tr><th>Employee</th><th>Location</th><th>Department</th><th>Check in</th><th>Check out</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($employees as $emp)
                @php
                    $att = $todayAttendance->get($emp->id);
                    $cat = !$att ? 'absent' : ($att->status === 'late' ? 'late' : ($att->status === 'wfh' ? 'wfh' : ($att->status === 'present' ? 'present' : $att->status)));
                    $office = (bool) $emp->geo_radius_check;
                @endphp
                <tr data-cat="{{ $cat }}">
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="row-avatar">{{ strtoupper(substr($emp->user->name,0,2)) }}</div>
                            <div><div class="cell-name">{{ $emp->user->name }}</div><div class="cell-meta">{{ $emp->employee_id }}</div></div>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $office ? 'badge-present' : 'badge-od' }}">
                            <i class="fas {{ $office ? 'fa-building' : 'fa-user-tie' }}"></i> {{ $office ? 'Office' : 'Client' }}
                        </span>
                    </td>
                    <td>{{ $emp->department }}</td>
                    <td>{{ $att && $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('H:i') : '—' }}</td>
                    <td>{{ $att && $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('H:i') : '—' }}</td>
                    <td>{!! $att ? $att->status_badge : '<span class="badge badge-absent">Absent</span>' !!}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="empty-state"><i class="fas fa-users"></i>No active employees.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.55fr 1fr;gap:16px;margin-bottom:16px;" class="hr-split">
    <div class="card">
        <div class="card-header"><span class="card-title">Department compliance — today</span></div>
        <div class="card-body">
            @forelse($departmentAttendance as $row)
            @php $pct = $row['total'] ? round($row['present']/$row['total']*100) : 0; @endphp
            <div style="display:flex;align-items:center;gap:11px;padding:8px 0;">
                <div style="font-size:12.5px;font-weight:600;flex:0 0 130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $row['department']->name }}</div>
                <div style="flex:1;min-width:60px;height:8px;border-radius:5px;background:var(--grid);overflow:hidden;">
                    <div style="height:100%;border-radius:5px;width:{{ $pct }}%;background:{{ $pct >= 90 ? 'var(--good)' : ($pct >= 75 ? 'var(--warning)' : 'var(--critical)') }};"></div>
                </div>
                <div style="font-size:13px;font-weight:800;width:44px;text-align:right;font-variant-numeric:tabular-nums;">{{ $pct }}%</div>
            </div>
            @empty
            <div class="empty-state"><i class="fas fa-sitemap"></i>No departments configured yet.</div>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Payroll lock</span></div>
        <div class="card-body">
            <div style="display:flex;align-items:baseline;gap:8px;margin-bottom:6px;">
                <div style="font-size:28px;font-weight:800;letter-spacing:-.02em;">{{ $lockedDays }}</div>
                <div style="font-size:12.5px;color:var(--text-secondary);">days locked in {{ now()->format('F Y') }}</div>
            </div>
            <p style="font-size:12.5px;color:var(--text-secondary);line-height:1.5;margin-bottom:14px;">
                Locking freezes attendance so it can be exported to payroll. Corrections must clear first.
            </p>
            <form action="{{ route('hr.payroll.lock') }}" method="POST" style="margin-bottom:8px;">
                @csrf
                <input type="hidden" name="month" value="{{ now()->month }}"><input type="hidden" name="year" value="{{ now()->year }}">
                <button class="btn btn-warning btn-block"><i class="fas fa-lock"></i> Lock {{ now()->format('M Y') }}</button>
            </form>
            <form action="{{ route('hr.payroll.unlock') }}" method="POST">
                @csrf
                <input type="hidden" name="month" value="{{ now()->month }}"><input type="hidden" name="year" value="{{ now()->year }}">
                <button class="btn btn-outline btn-block"><i class="fas fa-lock-open"></i> Unlock</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Leave &amp; WFH trend — last 6 months</span></div>
    <div class="card-body"><canvas id="trendChart" height="96"></canvas></div>
</div>
@endsection

@push('styles')
<style>@media(max-width:1024px){.hr-split{grid-template-columns:1fr !important;}}</style>
@endpush

@push('scripts')
<script>
new Chart(document.getElementById('trendChart'), {
  type:'line',
  data:{
    labels:@json($leaveTrend->keys()),
    datasets:[
      { label:'Leave', data:@json($leaveTrend->values()), borderColor:'#6244c5', backgroundColor:'rgba(98,68,197,.10)', tension:.35, fill:true, borderWidth:2, pointRadius:3 },
      { label:'WFH',   data:@json($wfhTrend->values()),   borderColor:'#1baf9e', backgroundColor:'rgba(27,175,158,.10)', tension:.35, fill:true, borderWidth:2, pointRadius:3 }
    ]
  },
  options:{
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ position:'bottom', labels:{ font:{ family:'Plus Jakarta Sans', size:12 }, usePointStyle:true, pointStyle:'circle', padding:16 } } },
    scales:{
      x:{ grid:{ display:false }, ticks:{ font:{ family:'Plus Jakarta Sans', size:11 }, color:'#8a91a6' } },
      y:{ beginAtZero:true, grid:{ color:'#e6e9f0' }, ticks:{ font:{ family:'Plus Jakarta Sans', size:11 }, color:'#8a91a6', precision:0 } }
    }
  }
});
</script>
<script>
(function () {
    var cards = document.querySelectorAll('.team-filter');
    var table = document.getElementById('teamTodayTable');
    if (!table) return;
    var rows  = table.tBodies[0].rows;
    var label = document.getElementById('teamFilterLabel');
    var clear = document.getElementById('teamFilterClear');
    var active = null;

    function apply(filter, card) {
        active = filter;
        var cats = filter ? filter.split(',') : null;
        var shown = 0;
        Array.prototype.forEach.call(rows, function (r) {
            if (!r.getAttribute('data-cat')) return;              // skip the "no employees" row
            var match = !cats || cats.indexOf(r.getAttribute('data-cat')) !== -1;
            r.hidden = !match;
            if (match) shown++;
        });
        cards.forEach(function (c) {
            c.style.outline = (c === card && filter) ? '2px solid var(--brand)' : '';
            c.style.outlineOffset = '-2px';
        });
        if (filter) {
            label.textContent = '· ' + card.querySelector('.stat-lbl').textContent + ' (' + shown + ')';
            clear.hidden = false;
        } else {
            label.textContent = '';
            clear.hidden = true;
        }
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function () {
            apply(active === card.getAttribute('data-filter') ? null : card.getAttribute('data-filter'), card);
        });
    });
    clear.addEventListener('click', function (e) { e.preventDefault(); apply(null, null); });
})();
</script>
@endpush
