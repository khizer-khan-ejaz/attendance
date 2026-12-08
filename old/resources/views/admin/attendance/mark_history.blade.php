@extends('admin.layouts.app')
@section('title','Status Change History')
@section('crumb','Attendance')
@section('subtitle','Manual attendance status changes')

@section('content')
@php
    $statuses = [
        'present'=>'Present','absent'=>'Absent','late'=>'Late','half_day'=>'Half Day',
        'leave'=>'On Leave','wfh'=>'Work From Home','on_duty'=>'On Duty','holiday'=>'Holiday','week_off'=>'Week Off',
    ];
@endphp

<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">Status Change History</span>
        <a href="{{ route('admin.attendance.mark') }}" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Mark</a>
    </div>
    <div class="card-body">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div style="display:flex;flex-direction:column;gap:4px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Employee</label>
                <x-emp-combo name="employee" :employees="$employeeList" :selected="$empFilter" />
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Status</label>
                <select name="status" class="form-control" style="width:160px;">
                    <option value="">All statuses</option>
                    @foreach($statuses as $val => $label)
                    <option value="{{ $val }}" @selected($statusFilter===$val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">Action</label>
                <select name="action" class="form-control" style="width:150px;">
                    <option value="">All</option>
                    <option value="attendance_marked" @selected($actionFilter==='attendance_marked')>Created</option>
                    <option value="attendance_status_changed" @selected($actionFilter==='attendance_status_changed')>Changed</option>
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">From date</label>
                <input type="date" name="from" class="form-control" value="{{ $from }}" style="width:160px;">
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                <label style="font-size:12px;font-weight:600;color:var(--text-secondary);">To date</label>
                <input type="date" name="to" class="form-control" value="{{ $to }}" style="width:160px;">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button>
            <a href="{{ route('admin.attendance.mark.history') }}" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Changes</span>
        <span style="font-size:12.5px;color:var(--text-secondary);">{{ $logs->total() }} total</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>When</th><th>Employee</th><th>Date</th><th>Change</th><th>By</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                @php
                    $emp = $empMap->get($log->new_values['employee_id'] ?? null);
                    $old = $log->old_values['status'] ?? null;
                    $new = $log->new_values['status'] ?? null;
                    $date = $log->new_values['date'] ?? null;
                @endphp
                <tr>
                    <td style="white-space:nowrap;font-size:12px;color:var(--text-secondary);">{{ $log->created_at->format('d M Y h:i A') }}</td>
                    <td>
                        @if($emp)
                        <div style="font-weight:600;">{{ $emp->user->name ?? '—' }}</div>
                        <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->employee_id }}</div>
                        @else <span style="color:var(--muted);">#{{ $log->new_values['employee_id'] ?? '?' }}</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">{{ $date ? \Carbon\Carbon::parse($date)->format('d M Y') : '—' }}</td>
                    <td>
                        @if($old)
                        <span class="badge badge-{{ $old }}">{{ ucfirst(str_replace('_',' ',$old)) }}</span>
                        <i class="fas fa-arrow-right" style="font-size:10px;color:var(--muted);margin:0 4px;"></i>
                        @endif
                        <span class="badge badge-{{ $new }}">{{ ucfirst(str_replace('_',' ',$new)) }}</span>
                    </td>
                    <td style="font-size:12px;">{{ $log->user->name ?? 'System' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:28px;">No status changes match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
    <div class="card-body">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
