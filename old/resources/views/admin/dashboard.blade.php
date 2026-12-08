@extends('admin.layouts.app')
@section('title','Dashboard')
@section('crumb','Administration')
@section('subtitle', now()->format('l · d M Y'))

@section('actions')
<a href="{{ route('admin.employees.create') }}" class="btn"><i class="fas fa-user-plus"></i> Add employee</a>
<a href="{{ route('employee.home') }}" class="btn btn-primary">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"></path></svg>
    Mark attendance
</a>
@endsection

@section('content')
@php
    $rate  = $totalEmp > 0 ? round($presentToday / $totalEmp * 100, 1) : 0;
    $queue = $pendingLeaves + $pendingWfh + $pendingOd + $pendingCorrections;
@endphp

{{-- ══════════════════ HERO ══════════════════ --}}
<div class="sky-hero">
    <div>
        <div class="sky-hero-chip">{{ now()->format('l · d M Y') }}</div>
        <h2>{{ $rate }}% of the workforce is clocked in</h2>
        <p>
            {{ $lateToday }} late {{ Str::plural('arrival', $lateToday) }} today.
            @if($queue) {{ $queue }} {{ Str::plural('request', $queue) }} awaiting a decision before the next payroll lock. @else Nothing is waiting on an approver right now. @endif
        </p>
        <div class="sky-hero-actions">
            <a href="{{ route('admin.approvals') }}" class="sky-hero-btn">Review {{ $queue }} {{ Str::plural('approval', $queue) }}</a>
            <a href="{{ route('admin.reports.late') }}" class="sky-hero-btn ghost">Late arrival report</a>
        </div>
    </div>
    <div class="sky-hero-glyph">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3.5 2"></path></svg>
    </div>
</div>

{{-- ══════════════════ KPI CARDS ══════════════════ --}}
<div class="stat-grid">
    <div class="stat-card good">
        <div style="min-width:0;">
            <div class="stat-lbl">Present today</div>
            <div class="stat-val">{{ $presentToday }}<span class="stat-suffix">/{{ $totalEmp }}</span></div>
            <div class="sky-meter"><div class="good" style="width:{{ $rate }}%"></div></div>
            <div class="stat-note"><i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officePresent }}</b> &nbsp;·&nbsp; <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientPresent }}</b> &nbsp;·&nbsp; <span style="color:var(--good);font-weight:700;">{{ $rate }}%</span></div>
        </div>
        <div class="stat-icon good"><i class="fas fa-user-check"></i></div>
    </div>

    <div class="stat-card critical">
        <div style="min-width:0;">
            <div class="stat-lbl">Absent today</div>
            <div class="stat-val">{{ $absentToday }}</div>
            <div class="sky-meter"><div class="critical" style="width:{{ $totalEmp ? round($absentToday/$totalEmp*100) : 0 }}%"></div></div>
            <div class="stat-note"><i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officeAbsent }}</b> &nbsp;·&nbsp; <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientAbsent }}</b> &nbsp;·&nbsp; <span style="color:var(--critical);font-weight:700;">{{ $totalEmp ? round($absentToday / $totalEmp * 100, 1) : 0 }}%</span></div>
        </div>
        <div class="stat-icon critical"><i class="fas fa-user-xmark"></i></div>
    </div>

    <div class="stat-card violet">
        <div style="min-width:0;">
            <div class="stat-lbl">On leave today</div>
            <div class="stat-val">{{ $onLeaveToday }}</div>
            <div class="sky-meter"><div class="violet" style="width:{{ $totalEmp ? round($onLeaveToday/$totalEmp*100) : 0 }}%"></div></div>
            <div class="stat-note">Approved leave in effect</div>
        </div>
        <div class="stat-icon violet"><i class="fas fa-umbrella-beach"></i></div>
    </div>

    <div class="stat-card teal">
        <div style="min-width:0;">
            <div class="stat-lbl">Total</div>
            <div class="stat-val">{{ $totalToday }}<span class="stat-suffix">/{{ $totalEmp }}</span></div>
            <div class="sky-meter"><div class="teal" style="width:{{ $totalEmp ? round($totalToday/$totalEmp*100) : 0 }}%"></div></div>
            <div class="stat-note">Present + absent + leave</div>
        </div>
        <div class="stat-icon teal"><i class="fas fa-users"></i></div>
    </div>

    <div class="stat-card warning">
        <div style="min-width:0;">
            <div class="stat-lbl">Late arrivals</div>
            <div class="stat-val">{{ $lateToday }}</div>
            <div class="sky-meter"><div class="warning" style="width:{{ $totalEmp ? round($lateToday/$totalEmp*100) : 0 }}%"></div></div>
            <div class="stat-note">Beyond shift grace period</div>
        </div>
        <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
    </div>

    <div class="stat-card violet">
        <div style="min-width:0;">
            <div class="stat-lbl">Approval queue</div>
            <div class="stat-val">{{ $queue }}</div>
            <div class="sky-meter"><div class="violet" style="width:{{ min(100, $queue * 10) }}%"></div></div>
            <div class="stat-note">{{ $pendingLeaves }} leave · {{ $pendingWfh }} WFH · {{ $pendingCorrections }} correction</div>
        </div>
        <div class="stat-icon violet"><i class="fas fa-list-check"></i></div>
    </div>
</div>

{{-- ══════════════════ TREND + QUEUE ══════════════════ --}}
<div style="display:grid;grid-template-columns:1.55fr 1fr;gap:16px;margin-bottom:16px;" class="dash-split">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Attendance trend — last 7 days</span>
            <div style="display:flex;gap:12px;font-size:11.5px;color:var(--text-secondary);">
                <span style="display:flex;align-items:center;gap:6px;"><span style="width:9px;height:9px;border-radius:3px;background:#2a78d6;"></span>Present</span>
                <span style="display:flex;align-items:center;gap:6px;"><span style="width:9px;height:9px;border-radius:3px;background:#d03b3b;"></span>Absent</span>
            </div>
        </div>
        <div class="card-body"><canvas id="trendChart" height="112"></canvas></div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Pending leave</span>
            <a href="{{ route('admin.approvals') }}" class="sky-pill">Open queue</a>
        </div>
        <div>
            @forelse($pendingLeaveList as $leave)
            <div class="list-row" style="display:flex;align-items:center;gap:11px;padding:12px 20px;border-bottom:1px solid var(--grid);">
                <div class="row-avatar">{{ strtoupper(substr($leave->employee->user->name,0,2)) }}</div>
                <div style="flex:1;min-width:0;">
                    <div class="cell-name" style="font-size:13px;">{{ $leave->employee->user->name }}</div>
                    <div class="cell-meta">{{ $leave->leaveType->name ?? ucfirst((string)$leave->leave_type) }} · {{ $leave->total_days }}d</div>
                </div>
                <div style="display:flex;gap:5px;">
                    <form action="{{ route('admin.approvals.act', ['type'=>'leave','id'=>$leave->id]) }}" method="POST">
                        @csrf<input type="hidden" name="action" value="approved">
                        <button class="btn btn-success btn-sm" title="Approve"><i class="fas fa-check"></i></button>
                    </form>
                    <form action="{{ route('admin.approvals.act', ['type'=>'leave','id'=>$leave->id]) }}" method="POST">
                        @csrf<input type="hidden" name="action" value="rejected">
                        <button class="btn btn-danger btn-sm" title="Reject"><i class="fas fa-xmark"></i></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="empty-state"><i class="fas fa-circle-check"></i>No leave awaiting approval.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- ══════════════════ RECENT PUNCHES ══════════════════ --}}
<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">Latest punches</span>
        <a href="{{ route('admin.attendance.daily') }}" style="font-size:12.5px;font-weight:700;">Open daily register &rarr;</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Employee</th><th>Check in</th><th>Check out</th><th>Type</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($recentAttendances as $att)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="row-avatar">{{ strtoupper(substr($att->employee->user->name,0,2)) }}</div>
                            <div>
                                <div class="cell-name">{{ $att->employee->user->name }}</div>
                                <div class="cell-meta">{{ $att->employee->employee_id }} · {{ $att->employee->department }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('H:i') : '—' }}</td>
                    <td>{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('H:i') : '—' }}</td>
                    <td><span class="badge">{{ ucfirst($att->check_in_type) }}</span></td>
                    <td>{!! $att->status_badge !!}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="empty-state"><i class="fas fa-calendar-day"></i>No punches recorded yet today.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ══════════════════ AUDIT ══════════════════ --}}
<div class="card">
    <div class="card-header">
        <span class="card-title">Recent activity</span>
        <a href="{{ route('admin.reports.audit') }}" style="font-size:12.5px;font-weight:700;">Full audit trail &rarr;</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>User</th><th>Action</th><th>Device</th><th>When</th></tr></thead>
            <tbody>
                @forelse($recentAuditLogs as $log)
                <tr>
                    <td class="cell-name">{{ $log->user->name ?? 'System' }}</td>
                    <td>{{ $log->action }}</td>
                    <td class="cell-meta">{{ $log->device }} · {{ $log->browser }}</td>
                    <td class="cell-meta">{{ $log->created_at->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="empty-state"><i class="fas fa-clock-rotate-left"></i>No activity logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('styles')
<style>@media(max-width:1024px){.dash-split{grid-template-columns:1fr !important;}}</style>
@endpush

@push('scripts')
<script>
new Chart(document.getElementById('trendChart'), {
  type: 'bar',
  data: {
    labels: @json($chartLabels),
    datasets: [
      { label:'Present', data:@json($chartPresent), backgroundColor:'#2a78d6', borderRadius:4, stack:'a' },
      { label:'Absent',  data:@json($chartAbsent),  backgroundColor:'#d03b3b', borderRadius:4, stack:'a' }
    ]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ display:false } },
    scales:{
      x:{ grid:{ display:false }, ticks:{ font:{ family:'Plus Jakarta Sans', size:11 }, color:'#8a91a6' } },
      y:{ beginAtZero:true, grid:{ color:'#e6e9f0' }, ticks:{ font:{ family:'Plus Jakarta Sans', size:11 }, color:'#8a91a6', precision:0 } }
    }
  }
});
</script>
@endpush
