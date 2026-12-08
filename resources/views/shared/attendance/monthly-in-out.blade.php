{{--
    Monthly Attendance — In-time / Out-time wise.

    Rows are employees, columns are the days of the selected month, and every
    cell carries that day's first check-in over its last check-out. The grid is
    wider than the page on purpose: the header column is sticky so names stay
    readable while the days scroll.
--}}
@extends('admin.layouts.app')
@section('title','Monthly Attendance — In/Out')
@section('crumb','Attendance')
@section('subtitle','Day-wise in-time and out-time for every employee')

@section('content')
@php
  $role = auth()->user()->role;
@endphp

{{-- ─────────── Filter ─────────── --}}
<div class="card" style="margin-bottom:16px;">
  <div class="card-body">
    <form method="GET" action="{{ route("$role.attendance.monthly-in-out") }}"
          style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;">
      <div class="form-group" style="margin:0;flex:1 1 130px;">
        <label class="form-label">Month</label>
        <select name="month" class="form-control" style="width:100%;">
          @for($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create(null, $m)->format('F') }}</option>
          @endfor
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1 1 100px;">
        <label class="form-label">Year</label>
        <select name="year" class="form-control" style="width:100%;">
          @foreach($years as $y)
            <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1 1 150px;">
        <label class="form-label">Department</label>
        <select name="department_id" class="form-control" style="width:100%;">
          <option value="">All departments</option>
          @foreach($departments as $department)
            <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1 1 150px;">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-control" style="width:100%;">
          <option value="">All categories</option>
          @foreach($categories as $category)
            <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1 1 130px;">
        <label class="form-label">Location</label>
        <select name="worktype" class="form-control" style="width:100%;">
          <option value="">All</option>
          <option value="office" @selected($worktype === 'office')>Office</option>
          <option value="client" @selected($worktype === 'client')>Client</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;flex:1 1 150px;">
        <label class="form-label">Employee</label>
        <x-emp-combo name="employee" :employees="$employeeList" :selected="$employeeId" width="100%" />
      </div>
      <div style="display:flex;gap:8px;">
        <button class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button>
        <a href="{{ route("$role.attendance.monthly-in-out") }}" class="btn btn-outline"><i class="fas fa-rotate-left"></i> Reset</a>
        <a href="{{ route("$role.attendance.monthly-in-out.export", request()->only('month','year','department_id','category_id','worktype','employee')) }}" class="btn btn-outline"><i class="fas fa-file-excel"></i> Download Excel</a>
      </div>
    </form>
  </div>
</div>

{{-- ─────────── Grid ─────────── --}}
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-calendar-days"></i> {{ $monthLabel }}</span>
    <span style="font-size:12px;color:var(--muted);">
      {{ $rows->count() }} employee(s) &middot; top = in-time, middle = out-time, bottom = hours worked
    </span>
  </div>
  <div class="table-wrap" style="overflow:auto;max-height:70vh;">
    <table class="data-table mio-table">
      <thead>
        <tr>
          <th class="mio-sticky mio-code">Employee ID</th>
          <th class="mio-sticky mio-name">Employee</th>
          @foreach($days as $day)
            <th class="mio-day @if($day['weekend']) mio-weekend @endif">
              {{ $day['day'] }}<div class="mio-dow">{{ $day['date']->format('D') }}</div>
            </th>
          @endforeach
          <th class="mio-total">Total<div class="mio-dow">Present</div></th>
          <th class="mio-total" title="Mon–Fri days with no punch (leave, holiday, WFH, on-duty not counted)">Total<div class="mio-dow">Absent</div></th>
          <th class="mio-total">Total<div class="mio-dow">Work Time</div></th>
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $row)
        <tr>
          <td class="mio-sticky mio-code"><b>{{ $row->employee->employee_id }}</b></td>
          <td class="mio-sticky mio-name">
            {{ $row->employee->user->name ?? '—' }}
            <div style="font-size:11px;color:#64748b;">{{ $row->employee->departmentRef->name ?? $row->employee->department ?? '' }}</div>
            @if($role === 'admin')
            <form method="POST" action="{{ route('admin.attendance.monthly-in-out.email') }}" style="margin-top:5px;"
                  onsubmit="var b=this.querySelector('button'); if(b.disabled) return false; if(!confirm('Email {{ $monthLabel }} attendance to {{ addslashes($row->employee->user->name ?? '') }}?')) return false; b.disabled=true; b.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Sending…';">
              @csrf
              <input type="hidden" name="employee" value="{{ $row->employee->id }}">
              <input type="hidden" name="month" value="{{ $month }}">
              <input type="hidden" name="year" value="{{ $year }}">
              <button type="submit" class="btn btn-primary btn-sm" style="padding:5px 12px;font-size:11.5px;margin-top:2px;"><i class="fas fa-paper-plane"></i> Send Email</button>
            </form>
            @endif
          </td>
          @foreach($days as $day)
            @php $cell = $row->cells[$day['day']]; @endphp
            <td class="mio-cell @if($day['weekend']) mio-weekend @endif">
              @if($cell['in'] || $cell['out'])
                <span class="mio-in">{{ $cell['in'] ?? '--:--' }}</span>
                <span class="mio-out @if($cell['in'] && !$cell['out']) mio-miss @endif">{{ $cell['out'] ?? '--:--' }}</span>
                @if($cell['hours'] && !$cell['invalid'])<span class="mio-hrs">{{ $cell['hours'] }}h</span>@endif
              @elseif($day['holiday'] || $cell['status'] === 'holiday')
                <span class="mio-holiday" title="{{ $day['holiday'] ?? 'Holiday' }}">Holiday</span>
              @elseif(isset(['leave'=>1,'wfh'=>1,'on_duty'=>1,'week_off'=>1][$cell['status'] ?? '']))
                <span class="mio-holiday" style="color:#0369a1;background:#f0f9ff;">{{ ['leave'=>'Leave','wfh'=>'WFH','on_duty'=>'OD','week_off'=>'Week off'][$cell['status']] }}</span>
              @elseif(!empty($cell['absent']))
                <span class="mio-absent" title="Weekday with no punch">Absent</span>
              @else
                <span class="mio-blank">&middot;</span>
              @endif
            </td>
          @endforeach
          <td class="mio-total" style="text-align:center;">
            <b>{{ $row->present }}</b>
            @if($row->missing)<div style="font-size:11px;color:#dc2626;">{{ $row->missing }} no-out</div>@endif
          </td>
          <td class="mio-total" style="text-align:center;"><b style="color:{{ $row->absent ? '#dc2626' : 'inherit' }};">{{ $row->absent }}</b></td>
          <td class="mio-total" style="text-align:center;"><b>{{ $row->work_time }}</b></td>
        </tr>
        @empty
        <tr><td colspan="{{ $days->count() + 5 }}"style="text-align:center;color:var(--muted);padding:28px;">
          No employees match this filter.
        </td></tr>
        @endforelse
      </tbody>
      @if($rows->count())
      <tfoot>
        <tr>
          <td class="mio-sticky mio-code"></td>
          <td class="mio-sticky mio-name"><b>Grand total</b></td>
          <td class="mio-cell" colspan="{{ $days->count() }}" style="text-align:right;color:var(--muted);">
            Across {{ $rows->count() }} employee(s)
          </td>
          <td class="mio-total" style="text-align:center;"><b>{{ $rows->sum('present') }}</b></td>
          <td class="mio-total" style="text-align:center;"><b>{{ $rows->sum('absent') }}</b></td>
          <td class="mio-total" style="text-align:center;"><b>{{ $grandWorkTime }}</b></td>
        </tr>
      </tfoot>
      @endif
    </table>
  </div>
</div>

<style>
  .mio-table th, .mio-table td { white-space:nowrap; }
  .mio-sticky { position:sticky; z-index:2; background:var(--card, #fff); }
  .mio-code { left:0; min-width:96px; }
  .mio-name { left:96px; min-width:170px; box-shadow:1px 0 0 rgba(148,163,184,.35); }
  .mio-table thead th.mio-sticky { z-index:3; }
  .mio-day { text-align:center; font-size:11px; min-width:56px; }
  .mio-dow { font-weight:400; color:#94a3b8; font-size:10px; }
  .mio-cell { text-align:center; font-size:11px; line-height:1.35; padding:4px 6px; }
  .mio-cell span { display:block; }
  .mio-in  { color:#166534; }
  .mio-out { color:#9a3412; }
  .mio-miss{ color:#dc2626; font-weight:600; }
  .mio-hrs { color:#1e40af; font-weight:700; border-top:1px dashed #cbd5e1; margin-top:2px; padding-top:1px; }
  .mio-bad { color:#dc2626; cursor:help; }
  .mio-blank { color:#cbd5e1; }
  .mio-absent { display:inline-block; font-size:11px; font-weight:700; color:#dc2626; background:#fef2f2; border-radius:6px; padding:3px 7px; }
  .mio-holiday { display:inline-block; font-size:11px; font-weight:700; color:#7c3aed; background:#f5f3ff; border-radius:6px; padding:3px 7px; }
  .mio-weekend { background:rgba(148,163,184,.10); }
  .mio-total { background:rgba(37,99,235,.06); font-size:12px; }
</style>
@endsection
