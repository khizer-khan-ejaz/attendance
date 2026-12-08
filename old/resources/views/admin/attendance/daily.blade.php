@extends('admin.layouts.app')
@section('title','Daily Attendance')

@section('content')
@php
    $q = fn($extra = []) => route('admin.attendance.daily', array_filter(array_merge([
        'date'       => $date->toDateString(),
        'department' => $deptFilter,
        'category'   => $catFilter,
        'worktype'   => $workFilter,
        'status'     => $statusFilter,
        'employee'   => $empFilter,
    ], $extra), fn($v) => $v !== null && $v !== ''));

    $exportUrl = route('admin.attendance.daily.export', array_filter([
        'date'       => $date->toDateString(),
        'department' => $deptFilter,
        'category'   => $catFilter,
        'worktype'   => $workFilter,
        'status'     => $statusFilter,
        'employee'   => $empFilter,
    ], fn($v) => $v !== null && $v !== ''));

    $boxes = [
        ['key'=>'present','label'=>'Present','tone'=>'good','icon'=>'fa-user-check'],
        ['key'=>'absent', 'label'=>'Absent', 'tone'=>'critical','icon'=>'fa-user-times'],
        ['key'=>'late',   'label'=>'Late',   'tone'=>'warning', 'icon'=>'fa-clock'],
        ['key'=>'leave',  'label'=>'On Leave','tone'=>'violet', 'icon'=>'fa-umbrella-beach'],
    ];
@endphp

<!-- Filter -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;">
            <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Date</label>
                <input type="date" name="date" class="form-control" value="{{ $date->toDateString() }}" style="width:100%;">
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Department</label>
                <select name="department" class="form-control" style="width:100%;">
                    <option value="">All departments</option>
                    @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) $deptFilter === (string) $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Category</label>
                <select name="category" class="form-control" style="width:100%;">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $catFilter === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 130px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Location</label>
                <select name="worktype" class="form-control" style="width:100%;">
                    <option value="">All</option>
                    <option value="office" @selected($workFilter === 'office')>Office</option>
                    <option value="client" @selected($workFilter === 'client')>Client</option>
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Employee</label>
                <x-emp-combo name="employee" :employees="$employeeList" :selected="$empFilter" width="100%" />
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;flex:0 1 170px;">
                <label style="font-weight:600;font-size:12px;color:var(--text-secondary);">Status</label>
                <select name="status" class="form-control" style="width:100%;">
                    <option value="">All statuses</option>
                    @foreach($boxes as $box)
                    <option value="{{ $box['key'] }}" @selected($statusFilter === $box['key'])>{{ $box['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
            <a href="{{ route('admin.attendance.daily') }}" class="btn btn-outline"><i class="fas fa-rotate-left"></i> Reset</a>
            <a href="{{ $exportUrl }}" class="btn btn-outline"><i class="fas fa-download"></i> Download CSV</a>
        </form>
    </div>
</div>

<!-- Summary (click a box to filter) -->
<div class="stat-grid" style="margin-bottom:20px;grid-template-columns:repeat(4,minmax(0,1fr));">
    @foreach($boxes as $box)
    @php $active = $statusFilter === $box['key']; @endphp
    <a href="{{ $q(['status' => $active ? null : $box['key']]) }}"
       class="stat-card {{ $box['tone'] }}"
       style="text-decoration:none;color:inherit;cursor:pointer;{{ $active ? 'outline:2px solid var(--brand);outline-offset:-2px;' : '' }}">
        <div style="min-width:0;">
            <div class="stat-lbl">{{ $box['label'] }}</div>
            <div class="stat-val">{{ $summary[$box['key']] }}</div>
            <div class="sky-meter"><div class="{{ $box['tone'] }}" style="width:{{ $summary['total'] ? round($summary[$box['key']] / $summary['total'] * 100) : 0 }}%"></div></div>
            <div class="stat-note" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <i class="fas fa-building" style="opacity:.6;"></i> Office <b>{{ $split[$box['key']]['office'] }}</b>
                &nbsp;·&nbsp;
                <i class="fas fa-user-tie" style="opacity:.6;"></i> Client <b>{{ $split[$box['key']]['client'] }}</b>
                &nbsp;·&nbsp; <b>{{ $summary['total'] ? round($summary[$box['key']] / $summary['total'] * 100) : 0 }}%</b>
            </div>
        </div>
        <div class="stat-icon {{ $box['tone'] }}"><i class="fas {{ $box['icon'] }}"></i></div>
    </a>
    @endforeach
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Employee Attendance — {{ $date->format('d M Y') }}</span>
        <span style="font-size:13px;color:var(--text-secondary);">
            {{ $employees->count() }} {{ Str::plural('employee', $employees->count()) }}@if($statusFilter) · {{ ucfirst($statusFilter) }} only @endif
        </span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employee</th>
                    <th>Location</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Working Hours</th>
                    <th>Map</th>
                    <th style="width:90px;">Status</th>
                    <th>Photo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $i => $emp)
                @php $att = $emp->attendances->first(); @endphp
                <tr>
                    <td>{{ $i+1 }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $emp->user->name }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">{{ $emp->employee_id }}</div>
                    </td>
                    <td>
                        @php $office = (bool) $emp->geo_radius_check; @endphp
                        <span class="badge {{ $office ? 'badge-present' : 'badge-od' }}">
                            <i class="fas {{ $office ? 'fa-building' : 'fa-user-tie' }}"></i> {{ $office ? 'Office' : 'Client' }}
                        </span>
                    </td>
                    <td>{{ $att && $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--' }}</td>
                    <td>{{ $att && $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '--' }}</td>
                    <td>{{ $att ? $att->working_hours : '--' }}</td>
                    <td>
                        @if($att && $att->check_in_lat)
                        <a href="https://maps.google.com/?q={{ $att->check_in_lat }},{{ $att->check_in_lng }}" target="_blank" class="btn btn-outline btn-sm"><i class="fas fa-map-marker-alt"></i> {{ $att->check_in_distance ? round($att->check_in_distance).'m' : 'View' }}</a>
                        @else --
                        @endif
                    </td>
                    <td style="width:90px;white-space:nowrap;">
                        @if(!$att && $emp->day_status === 'leave')
                        <span class="badge badge-leave">On Leave</span>
                        @elseif(!$att)
                        <span class="badge badge-absent">Absent</span>
                        @else
                        {!! $att->status_badge !!}
                        @endif
                    </td>
                    <td>
                        @if($att && $att->check_in_photo)
                        <img src="{{ Storage::url($att->check_in_photo) }}" style="width:40px;height:46px;border-radius:5px;object-fit:cover;cursor:pointer;" onclick="showPhoto('{{ Storage::url($att->check_in_photo) }}')">
                        @else --
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:26px;color:var(--text-secondary);">No employees match this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Photo Modal -->
<div id="photoModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:20px;max-width:400px;width:90%;text-align:center;">
        <img id="modalPhoto" src="" style="max-width:100%;border-radius:8px;max-height:400px;object-fit:contain;">
        <div style="margin-top:12px;"><button onclick="document.getElementById('photoModal').style.display='none'" class="btn btn-outline">Close</button></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showPhoto(src){
    document.getElementById('modalPhoto').src = src;
    document.getElementById('photoModal').style.display = 'flex';
}
</script>
@endpush
