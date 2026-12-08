@extends('admin.layouts.app')
@section('title','Team Dashboard')
@section('crumb','Manager')
@section('subtitle', $team->count() . ' direct ' . Str::plural('report', $team->count()) . ' · ' . now()->format('l, d M Y'))

@section('actions')
<a href="{{ route('manager.approvals') }}" class="btn btn-primary"><i class="fas fa-list-check"></i> Review approvals</a>
@endsection

@section('content')
@php
    $queue = $pendingLeaves + $pendingWfh + $pendingOd + $pendingCorrections;
    $rate  = $team->count() ? round($present / $team->count() * 100, 1) : 0;
@endphp

<div class="sky-hero">
    <div>
        <div class="sky-hero-chip">{{ now()->format('l · d M Y') }}</div>
        <h2>{{ $present }} of {{ $team->count() }} on your team are in</h2>
        <p>@if($queue){{ $queue }} {{ Str::plural('request', $queue) }} waiting on your decision.@else Your approval queue is clear.@endif</p>
        <div class="sky-hero-actions">
            <a href="{{ route('manager.approvals') }}" class="sky-hero-btn">Pending Approvals ({{ $queue }})</a>
            <a href="{{ route('manager.reports.attendance') }}" class="sky-hero-btn ghost">Attendance report</a>
        </div>
    </div>
    <div class="sky-hero-glyph"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6"><circle cx="9" cy="8" r="3.4"></circle><path d="M2 20c0-3.4 3-5.4 7-5.4s7 2 7 5.4"></path><path d="M17 5.6a3.2 3.2 0 0 1 0 6M22 20c0-2.6-1-4.4-2.8-5.3"></path></svg></div>
</div>

<div class="stat-grid">
    <div class="stat-card good team-filter" data-filter="present,late" style="cursor:pointer;" title="Click to filter the team list">
        <div>
            <div class="stat-lbl">Present</div>
            <div class="stat-val">{{ $present }}</div>
            <div class="sky-meter"><div class="good" style="width:{{ $rate }}%"></div></div>
            <div class="stat-note">
                <i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officePresent }}</b>
                &nbsp;·&nbsp;
                <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientPresent }}</b>
                &nbsp;·&nbsp; <span style="color:var(--good);font-weight:700;">{{ $rate }}%</span>
            </div>
        </div>
        <div class="stat-icon good"><i class="fas fa-user-check"></i></div>
    </div>
    <div class="stat-card critical team-filter" data-filter="absent" style="cursor:pointer;" title="Click to filter the team list">
        <div>
            <div class="stat-lbl">Absent</div>
            <div class="stat-val">{{ $absent }}</div>
            <div class="sky-meter"><div class="critical" style="width:{{ $team->count() ? round($absent / $team->count() * 100) : 0 }}%"></div></div>
            <div class="stat-note">
                <i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $officeAbsent }}</b>
                &nbsp;·&nbsp;
                <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $clientAbsent }}</b>
                &nbsp;·&nbsp; <span style="color:var(--critical);font-weight:700;">{{ $team->count() ? round($absent / $team->count() * 100, 1) : 0 }}%</span>
            </div>
        </div>
        <div class="stat-icon critical"><i class="fas fa-user-xmark"></i></div>
    </div>
    <div class="stat-card warning team-filter" data-filter="late" style="cursor:pointer;" title="Click to filter the team list">
        <div><div class="stat-lbl">Late</div><div class="stat-val">{{ $late }}</div>
        <div class="sky-meter"><div class="warning" style="width:{{ $team->count() ? round($late / $team->count() * 100) : 0 }}%"></div></div>
        <div class="stat-note">Past grace period</div></div>
        <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card teal team-filter" data-filter="wfh" style="cursor:pointer;" title="Click to filter the team list">
        <div><div class="stat-lbl">Remote today</div><div class="stat-val">{{ $wfh }}</div>
        <div class="sky-meter"><div class="teal" style="width:{{ $team->count() ? round($wfh / $team->count() * 100) : 0 }}%"></div></div>
        <div class="stat-note">Working from home</div></div>
        <div class="stat-icon teal"><i class="fas fa-house-laptop"></i></div>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">Team today <span id="teamFilterLabel" style="font-weight:600;color:var(--text-secondary);font-size:12.5px;"></span></span>
        <!-- <div style="display:flex;align-items:center;gap:12px;">
            <a href="#" id="teamFilterClear" hidden style="font-size:12.5px;font-weight:700;color:var(--text-secondary);">Clear filter ✕</a>
            <a href="{{ route('manager.reports.attendance') }}" style="font-size:12.5px;font-weight:700;">Full report &rarr;</a>
        </div> -->
    </div>
    <div class="table-wrap" style="max-height:460px;overflow:auto;">
        <table class="data-table" id="teamTodayTable">
            <thead><tr>
                @foreach(['Employee','Category','Location','Designation','Check in','Check out','Status'] as $h)
                <th class="sortable" style="cursor:pointer;user-select:none;white-space:nowrap;position:sticky;top:0;z-index:2;background:var(--surface-1);">{{ $h }} <span class="sort-ind" style="opacity:.35;font-size:11px;">↕</span></th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($team as $emp)
                @php
                    $att = $todayAttendance->get($emp->id);
                    $cat = !$att ? 'absent' : ($att->status === 'late' ? 'late' : ($att->status === 'wfh' ? 'wfh' : ($att->status === 'present' ? 'present' : $att->status)));
                @endphp
                <tr data-cat="{{ $cat }}">
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="row-avatar">{{ strtoupper(substr($emp->user->name,0,2)) }}</div>
                            <div><div class="cell-name">{{ $emp->user->name }}</div></div>
                        </div>
                    </td>
                    <td>{{ $emp->category->name ?? '—' }}</td>
                    <td>
                        @php $office = (bool) $emp->geo_radius_check; @endphp
                        <span class="badge {{ $office ? 'badge-present' : 'badge-od' }}">
                            <i class="fas {{ $office ? 'fa-building' : 'fa-user-tie' }}"></i> {{ $office ? 'Office' : 'Client' }}
                        </span>
                    </td>
                    <td>{{ $emp->designation }}</td>
                    <td>{{ $att && $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('H:i') : '—' }}</td>
                    <td>{{ $att && $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('H:i') : '—' }}</td>
                    <td>{!! $att ? $att->status_badge : '<span class="badge badge-absent">Absent</span>' !!}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="empty-state"><i class="fas fa-users"></i>No direct reports assigned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Month to date</span></div>
    <div class="table-wrap" style="max-height:460px;overflow:auto;">
        <table class="data-table" id="monthToDateTable">
            <thead><tr>
                @foreach(['Employee','Category','Present','Absent','Late'] as $h)
                <th class="sortable" style="cursor:pointer;user-select:none;white-space:nowrap;position:sticky;top:0;z-index:2;background:var(--surface-1);">{{ $h }} <span class="sort-ind" style="opacity:.35;font-size:11px;">↕</span></th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($monthlySummary as $row)
                <tr>
                    <td class="cell-name">{{ $row['employee']->user->name }}</td>
                    <td>{{ $row['category'] }}</td>
                    <td>{{ $row['present'] }}</td>
                    <td>{{ $row['absent'] }}</td>
                    <td>{{ $row['late'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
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
            if (!r.getAttribute('data-cat')) return;              // skip the "no reports" row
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

// Click-to-sort for dashboard tables
function makeSortable(tableId){
    var table = document.getElementById(tableId);
    if (!table || !table.tHead) return;
    var headers = table.tHead.rows[0].cells;
    var tbody   = table.tBodies[0];

    function cellValue(row, i){
        var txt = (row.cells[i] ? row.cells[i].innerText : '').trim();
        var num = parseFloat(txt.replace(/[^0-9.\-]/g, ''));
        return (txt !== '' && !isNaN(num) && /\d/.test(txt)) ? num : txt.toLowerCase();
    }

    Array.prototype.forEach.call(headers, function (th, i){
        if (!th.classList.contains('sortable')) return;
        th.addEventListener('click', function (){
            var rows = Array.prototype.slice.call(tbody.rows)
                .filter(function (r){ return r.cells.length === headers.length; }); // skip empty-state row
            if (!rows.length) return;
            var asc = th.getAttribute('data-sort') !== 'asc';
            rows.sort(function (a, b){
                var x = cellValue(a, i), y = cellValue(b, i);
                if (x < y) return asc ? -1 : 1;
                if (x > y) return asc ? 1 : -1;
                return 0;
            });
            rows.forEach(function (r){ tbody.appendChild(r); });
            Array.prototype.forEach.call(headers, function (h){
                h.removeAttribute('data-sort');
                var ind = h.querySelector('.sort-ind'); if (ind){ ind.textContent = '↕'; ind.style.opacity = '.35'; }
            });
            th.setAttribute('data-sort', asc ? 'asc' : 'desc');
            var ind = th.querySelector('.sort-ind'); if (ind){ ind.textContent = asc ? '↑' : '↓'; ind.style.opacity = '1'; }
        });
    });
}
makeSortable('teamTodayTable');
makeSortable('monthToDateTable');
</script>
@endpush
@endsection
