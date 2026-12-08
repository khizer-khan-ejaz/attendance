@extends('admin.layouts.app')
@section('title','Mark Absent / Leave')
@section('crumb','Attendance')
@section('subtitle','Manually mark employees absent or on leave for a date range')

@section('content')
<div class="card" style="max-width:820px;">
    <div class="card-header">
        <span class="card-title">Mark Absent / On Leave</span>
        <a href="{{ route('admin.attendance.mark.history') }}" class="btn btn-outline btn-sm"><i class="fas fa-clock-rotate-left"></i> View status change history</a>
    </div>
    <div class="card-body">
        <p style="font-size:12.5px;color:var(--text-secondary);margin-bottom:16px;">
            Creates attendance rows for the selected employees across the date range. Days where the employee
            already punched in are never overwritten.
        </p>

        <form method="POST" action="{{ route('admin.attendance.mark.store') }}">
            @csrf

            <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:16px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">From date</label>
                    <input type="date" name="from_date" class="form-control" value="{{ old('from_date', now()->toDateString()) }}" required style="width:180px;">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">To date</label>
                    <input type="date" name="to_date" class="form-control" value="{{ old('to_date', now()->toDateString()) }}" required style="width:180px;">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Status</label>
                    @php
                        $statuses = [
                            'present'  => 'Present',
                            'absent'   => 'Absent',
                            'late'     => 'Late',
                            'half_day' => 'Half Day',
                            'leave'    => 'On Leave',
                            'wfh'      => 'Work From Home',
                            'on_duty'  => 'On Duty',
                            'holiday'  => 'Holiday',
                            'week_off' => 'Week Off',
                        ];
                    @endphp
                    <select name="status" class="form-control" style="width:180px;">
                        @foreach($statuses as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', 'absent')===$val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:flex;gap:20px;flex-wrap:wrap;margin-bottom:16px;">
                <label class="checkbox-label" style="font-size:13px;">
                    <input type="checkbox" name="include_weekends" value="1" @checked(old('include_weekends'))> Include weekends
                </label>
                <label class="checkbox-label" style="font-size:13px;">
                    <input type="checkbox" name="overwrite" value="1" @checked(old('overwrite'))> Overwrite existing status (except punched days)
                </label>
            </div>

            <div class="form-group" style="margin-bottom:8px;">
                <label class="form-label">Employees</label>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
                    <input type="text" id="empSearch" class="form-control" placeholder="Search name or code…" style="flex:1;min-width:220px;">
                    <select id="deptFilter" class="form-control" style="width:200px;">
                        <option value="">All departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-outline btn-sm" id="selectAll">Select visible</button>
                    <button type="button" class="btn btn-outline btn-sm" id="clearAll">Clear</button>
                    <span id="selCount" style="font-size:12px;color:var(--text-secondary);">0 selected</span>
                </div>
                <div id="empList" style="border:1px solid var(--border);border-radius:8px;max-height:340px;overflow:auto;padding:6px;">
                    @foreach($employeeList as $emp)
                    <label class="emp-row" data-name="{{ strtolower(($emp->user->name ?? '').' '.$emp->employee_id) }}" data-dept="{{ $emp->department_id }}"
                           style="display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:6px;font-size:13px;cursor:pointer;">
                        <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" class="emp-check">
                        <span style="font-weight:600;">{{ $emp->user->name ?? $emp->employee_id }}</span>
                        <span style="color:var(--text-secondary);font-size:12px;">{{ $emp->employee_id }}</span>
                        <span style="margin-left:auto;color:var(--text-secondary);font-size:11px;">{{ $emp->departmentRef->name ?? '' }}</span>
                    </label>
                    @endforeach
                </div>
                @error('employee_ids')<div style="color:var(--critical);font-size:12px;margin-top:6px;">{{ $message }}</div>@enderror
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-user-clock"></i> Mark attendance</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var search = document.getElementById('empSearch');
    var dept   = document.getElementById('deptFilter');
    var rows   = Array.prototype.slice.call(document.querySelectorAll('#empList .emp-row'));
    var count  = document.getElementById('selCount');

    // Rows carry an inline display:flex, which would beat the [hidden] attribute,
    // so toggle style.display directly instead of using .hidden.
    function visible(row) { return row.style.display !== 'none'; }

    function applyFilter() {
        var term = search.value.trim().toLowerCase();
        var d    = dept.value;
        rows.forEach(function (r) {
            var okText = term === '' || r.getAttribute('data-name').indexOf(term) !== -1;
            var okDept = d === '' || r.getAttribute('data-dept') === d;
            r.style.display = (okText && okDept) ? 'flex' : 'none';
        });
    }

    function refreshCount() {
        count.textContent = document.querySelectorAll('.emp-check:checked').length + ' selected';
    }

    search.addEventListener('input', applyFilter);
    dept.addEventListener('change', applyFilter);
    document.getElementById('selectAll').addEventListener('click', function () {
        rows.filter(visible).forEach(function (r) { r.querySelector('.emp-check').checked = true; });
        refreshCount();
    });
    document.getElementById('clearAll').addEventListener('click', function () {
        document.querySelectorAll('.emp-check').forEach(function (c) { c.checked = false; });
        refreshCount();
    });
    document.getElementById('empList').addEventListener('change', refreshCount);
    refreshCount();
})();
</script>
@endpush
@endsection
