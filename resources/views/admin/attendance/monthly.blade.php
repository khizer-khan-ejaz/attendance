@extends('admin.layouts.app')
@section('title','Monthly Attendance')

@push('styles')
<style>
.att-cell{width:32px;height:32px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;}
.att-P{background:var(--good-t);color:var(--good-c);}
.att-L{background:var(--warning-t);color:var(--warning-c);}
.att-A{background:var(--critical-t);color:var(--critical-c);}
.att-V{background:var(--violet-t);color:var(--violet);}
.att-H{background:var(--serious-t);color:var(--serious-c);}
.att-W{background:var(--surface-2);color:var(--muted);}
.att-F{background:var(--teal-t);color:var(--teal-c);}
.att-D{background:var(--violet-t);color:var(--violet-c);}
.att-O{background:var(--serious-t);color:var(--serious-c);}
</style>
@endpush

@section('content')
@php
    // Sub-total columns at the end of each row: key => [header, colour].
    $subTotals = [
        'present'  => ['Present',  'var(--good)'],
        'late'     => ['Late',     'var(--warning-c)'],
        'absent'   => ['Absent',   'var(--critical)'],
        'leave'    => ['Leave',    'var(--violet)'],
        'half_day' => ['Half Day', 'var(--serious-c)'],
    ];
@endphp
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET">
            @php $lbl = 'font-weight:600;font-size:12px;color:var(--text-secondary);'; @endphp
            <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 130px;">
                    <label style="{{ $lbl }}">Month</label>
                    <select name="month" class="form-control" style="width:100%;">
                        @for($m=1;$m<=12;$m++)
                        <option value="{{ $m }}" {{ $month==$m?'selected':'' }}>{{ \Carbon\Carbon::create(null,$m)->format('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 100px;">
                    <label style="{{ $lbl }}">Year</label>
                    <select name="year" class="form-control" style="width:100%;">
                        @for($y=now()->year;$y>=now()->year-3;$y--)
                        <option value="{{ $y }}" {{ $year==$y?'selected':'' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                    <label style="{{ $lbl }}">Department</label>
                    <select name="department" class="form-control" style="width:100%;">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ $deptFilter==$d->id?'selected':'' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                    <label style="{{ $lbl }}">Category</label>
                    <select name="category" class="form-control" style="width:100%;">
                        <option value="">All Categories</option>
                        @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ $catFilter==$c->id?'selected':'' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 130px;">
                    <label style="{{ $lbl }}">Location</label>
                    <select name="worktype" class="form-control" style="width:100%;">
                        <option value="">All Locations</option>
                        <option value="office" {{ $workFilter==='office'?'selected':'' }}>Office</option>
                        <option value="client" {{ $workFilter==='client'?'selected':'' }}>Client</option>
                    </select>
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1 1 150px;">
                    <label style="{{ $lbl }}">Employee</label>
                    <x-emp-combo name="employee" :employees="$employeeList" :selected="$empFilter" width="100%" />
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:12px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button>
                <a href="{{ route('admin.attendance.monthly') }}" class="btn btn-outline"><i class="fas fa-rotate-left"></i> Reset</a>
                <a href="{{ route('admin.attendance.monthly.export', request()->only('month','year','department','category','worktype','employee')) }}" class="btn btn-outline"><i class="fas fa-file-excel"></i> Download Excel</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Monthly Attendance — {{ \Carbon\Carbon::create($year,$month)->format('F Y') }}</span>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-P">P</span> Present</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-L">L</span> Late</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-A">A</span> Absent</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-V">V</span> Leave</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-H">H</span> Half Day</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-F">W</span> WFH</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-D">OD</span> On Duty</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-O">HO</span> Holiday</span>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;"><span class="att-cell att-W">-</span> Week Off</span>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table" style="font-size:12px;">
            <thead>
                <tr>
                    <th style="min-width:160px;">Employee</th>
                    <th>Location</th>
                    @for($d=1;$d<=$daysInMonth;$d++)
                    @php $dayDate = \Carbon\Carbon::create($year,$month,$d); @endphp
                    <th style="text-align:center;padding:8px 4px;{{ in_array($dayDate->dayOfWeek,[0,6])?'background:var(--surface-2);':'' }}">
                        <div>{{ $dayDate->format('d') }}</div>
                        <div style="font-size:9px;font-weight:400;color:var(--muted);">{{ $dayDate->format('D') }}</div>
                    </th>
                    @endfor
                    @foreach($subTotals as $key => [$label, $color])
                    <th style="text-align:center;white-space:nowrap;border-left:{{ $loop->first ? '2px solid var(--border)' : '0' }};">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($grid as $row)
                <tr>
                    <td>
                        <a href="{{ route('admin.employees.show', $row->employee) }}" style="font-weight:600;color:var(--text-primary);text-decoration:none;">{{ $row->employee->user->name }}</a>
                        <div style="font-size:11px;color:var(--muted);">{{ $row->employee->employee_id }}</div>
                    </td>
                    <td style="white-space:nowrap;">
                        @php $office = (bool) $row->employee->geo_radius_check; @endphp
                        <span class="badge {{ $office ? 'badge-present' : 'badge-od' }}"><i class="fas {{ $office ? 'fa-building' : 'fa-user-tie' }}"></i> {{ $office ? 'Office' : 'Client' }}</span>
                    </td>
                    @for($d=1;$d<=$daysInMonth;$d++)
                    @php $cell = $row->days[$d]; @endphp
                    <td style="text-align:center;padding:4px;{{ $cell['weekend']?'background:var(--surface-2);':'' }}">
                        @if($cell['label'])
                        <span class="att-cell {{ $cell['class'] }}">{{ $cell['label'] }}</span>
                        @endif
                    </td>
                    @endfor
                    @foreach($subTotals as $key => [$label, $color])
                    <td style="text-align:center;font-weight:700;color:{{ $color }};border-left:{{ $loop->first ? '2px solid var(--border)' : '0' }};">{{ $row->totals[$key] }}</td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
            @if($grid->count() > 1)
            <tfoot>
                <tr style="background:var(--surface-2);">
                    <td colspan="{{ $daysInMonth + 2 }}" style="text-align:right;font-weight:700;">Total ({{ $grid->count() }} employees)</td>
                    @foreach($subTotals as $key => [$label, $color])
                    <td style="text-align:center;font-weight:800;color:{{ $color }};border-left:{{ $loop->first ? '2px solid var(--border)' : '0' }};">{{ $grid->sum(fn($r) => $r->totals[$key]) }}</td>
                    @endforeach
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
