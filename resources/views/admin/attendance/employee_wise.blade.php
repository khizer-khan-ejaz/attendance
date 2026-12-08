@extends('admin.layouts.app')
@section('title','Employee Attendance')

@section('content')
<div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
    <a href="{{ route('admin.employees.index') }}" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i></a>
    <div>
        <div style="font-weight:700;font-size:16px;">{{ $employee->user->name }}</div>
        <div style="font-size:13px;color:var(--text-secondary);">{{ $employee->employee_id }} · {{ $employee->department }}</div>
    </div>
</div>

<!-- Month Filter -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <select name="month" class="form-control" style="width:140px;">
                @for($m=1;$m<=12;$m++)
                <option value="{{ $m }}" {{ $month==$m?'selected':'' }}>{{ \Carbon\Carbon::create(null,$m)->format('F') }}</option>
                @endfor
            </select>
            <select name="year" class="form-control" style="width:110px;">
                @for($y=now()->year;$y>=now()->year-3;$y--)
                <option value="{{ $y }}" {{ $year==$y?'selected':'' }}>{{ $y }}</option>
                @endfor
            </select>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
        </form>
    </div>
</div>

<!-- Stats -->
@php
$present = $attendances->whereIn('status',['present','late'])->count();
$absent  = $attendances->where('status','absent')->count();
$late    = $attendances->where('status','late')->count();
$leave   = $attendances->where('status','leave')->count();
@endphp
<div class="stat-grid" style="margin-bottom:20px;">
    <div class="stat-card"><div class="stat-icon" style="background:var(--good-t);color:var(--good);"><i class="fas fa-check-circle"></i></div><div><div class="stat-val">{{ $present }}</div><div class="stat-lbl">Present</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:var(--critical-t);color:var(--critical);"><i class="fas fa-times-circle"></i></div><div><div class="stat-val">{{ $absent }}</div><div class="stat-lbl">Absent</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:var(--warning-t);color:var(--warning-c);"><i class="fas fa-clock"></i></div><div><div class="stat-val">{{ $late }}</div><div class="stat-lbl">Late</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-umbrella-beach"></i></div><div><div class="stat-val">{{ $leave }}</div><div class="stat-lbl">Leave</div></div></div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">{{ \Carbon\Carbon::create($year,$month)->format('F Y') }} — Detailed Attendance</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Day</th><th>Check In</th><th>Check Out</th><th>Working Hours</th><th>Distance</th><th>Status</th><th>Photo</th></tr></thead>
            <tbody>
                @php
                $attByDate = $attendances->keyBy(fn($a) => \Carbon\Carbon::parse($a->date)->format('Y-m-d'));
                @endphp
                @for($d=1;$d<=$daysInMonth;$d++)
                @php
                $dayDate  = \Carbon\Carbon::create($year,$month,$d);
                $dateKey  = $dayDate->format('Y-m-d');
                $att      = $attByDate[$dateKey] ?? null;
                $isWeekend= in_array($dayDate->dayOfWeek,[0,6]);
                @endphp
                <tr style="{{ $isWeekend?'background:var(--surface-2);':'' }}">
                    <td>{{ $dayDate->format('d M Y') }}</td>
                    <td>
                        <span style="font-weight:600;color:{{ $isWeekend?'var(--muted)':'var(--text-secondary)' }};">{{ $dayDate->format('D') }}</span>
                        @if($isWeekend)<span class="badge" style="background:var(--surface-2);color:var(--muted);margin-left:4px;font-size:10px;">Weekend</span>@endif
                    </td>
                    <td>{{ $att && $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--' }}</td>
                    <td>{{ $att && $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '--' }}</td>
                    <td>{{ $att ? $att->working_hours : '--' }}</td>
                    <td>{{ ($att && $att->check_in_distance) ? round($att->check_in_distance).'m' : '--' }}</td>
                    <td>
                        @if(!$att && !$isWeekend && $dayDate->isPast())
                            <span class="badge badge-absent">Absent</span>
                        @elseif($att)
                            {!! $att->status_badge !!}
                        @else --
                        @endif
                    </td>
                    <td>
                        @if($att && $att->check_in_photo)
                        <img src="{{ Storage::url($att->check_in_photo) }}" style="width:36px;height:42px;border-radius:4px;object-fit:cover;cursor:pointer;" onclick="showPhoto('{{ Storage::url($att->check_in_photo) }}')">
                        @else --
                        @endif
                    </td>
                </tr>
                @endfor
            </tbody>
        </table>
    </div>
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
