@extends('admin.layouts.app')
@section('title','Attendance Report')

@section('content')
<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">From Date</label>
                <input type="date" name="from" class="form-control" value="{{ $from }}">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">To Date</label>
                <input type="date" name="to" class="form-control" value="{{ $to }}">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Department</label>
                <select name="department" class="form-control" style="width:160px;">
                    <option value="">All</option>
                    @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ $dept==$d->id?'selected':'' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Employee</label>
                <x-emp-combo name="employee_id" :employees="$employees" :selected="$empId" width="200px" />
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Generate</button>
            <a href="{{ route('admin.attendance.report') }}" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-list-alt"></i></div>
        <div><div class="stat-val">{{ $stats['total'] }}</div><div class="stat-lbl">Total Records</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--good-t);color:var(--good);"><i class="fas fa-user-check"></i></div>
        <div><div class="stat-val">{{ $stats['present'] }}</div><div class="stat-lbl">Present</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--critical-t);color:var(--critical);"><i class="fas fa-user-times"></i></div>
        <div><div class="stat-val">{{ $stats['absent'] }}</div><div class="stat-lbl">Absent</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--warning-t);color:var(--warning-c);"><i class="fas fa-clock"></i></div>
        <div><div class="stat-val">{{ $stats['late'] }}</div><div class="stat-lbl">Late</div></div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Attendance Records</span>
        <span style="font-size:13px;color:var(--text-secondary);">{{ $from }} → {{ $to }}</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Working Hours</th>
                    <th>Distance</th>
                    <th>Status</th>
                    <th>Photo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $att->employee->user->name }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">{{ $att->employee->employee_id }}</div>
                    </td>
                    <td>{{ $att->employee->department }}</td>
                    <td>{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--' }}</td>
                    <td>{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '--' }}</td>
                    <td>{{ $att->working_hours }}</td>
                    <td>{{ $att->check_in_distance ? round($att->check_in_distance).'m' : '--' }}</td>
                    <td>{!! $att->status_badge !!}</td>
                    <td>
                        @if($att->check_in_photo)
                        <img src="{{ Storage::url($att->check_in_photo) }}" style="width:36px;height:42px;border-radius:4px;object-fit:cover;cursor:pointer;" onclick="showPhoto('{{ Storage::url($att->check_in_photo) }}')">
                        @else --
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--muted);">No records found for selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:16px 20px;">{{ $attendances->withQueryString()->links() }}</div>
</div>

<div id="photoModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:12px;padding:20px;max-width:400px;width:90%;text-align:center;">
        <img id="modalPhoto" src="" style="max-width:100%;border-radius:8px;max-height:400px;">
        <div style="margin-top:12px;"><button onclick="document.getElementById('photoModal').style.display='none'" class="btn btn-outline">Close</button></div>
    </div>
</div>
@endsection

@push('scripts')
<script>function showPhoto(src){document.getElementById('modalPhoto').src=src;document.getElementById('photoModal').style.display='flex';}</script>
@endpush
