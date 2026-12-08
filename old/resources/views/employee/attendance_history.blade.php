@extends('employee.layouts.app')
@section('content')

{{-- ══════════════════ MONTH FILTER ══════════════════ --}}
<div class="app-header" style="padding:16px;">
    <div class="app-greet">Attendance</div>
    <div class="app-name" style="font-size:20px;">{{ \Carbon\Carbon::create($year,$month)->format('F Y') }}</div>
    <form method="GET" style="display:flex;gap:8px;margin-top:12px;">
        <select name="month" class="app-input" style="flex:1;min-height:42px;background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.22);color:#fff;">
            @for($m=1;$m<=12;$m++)
            <option value="{{ $m }}" @selected($month==$m) style="color:#0b1020;">{{ \Carbon\Carbon::create(null,$m)->format('F') }}</option>
            @endfor
        </select>
        <select name="year" class="app-input" style="width:96px;min-height:42px;background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.22);color:#fff;">
            @for($y=now()->year;$y>=now()->year-2;$y--)
            <option value="{{ $y }}" @selected($year==$y) style="color:#0b1020;">{{ $y }}</option>
            @endfor
        </select>
        <button type="submit" class="app-btn" style="flex:0 0 60px;min-height:42px;padding:10px 8px;background:#fff;color:var(--brand);font-size:14px;">Go</button>
    </form>
</div>

<div class="section">

    {{-- ══════════════════ MONTH SUMMARY ══════════════════ --}}
    <div class="app-card">
        <div class="app-card-body">
            <div class="mini-stats">
                <div><div class="mini-val c-good">{{ $present }}</div><div class="mini-lbl">Present</div></div>
                <div><div class="mini-val c-critical">{{ $absent }}</div><div class="mini-lbl">Absent</div></div>
                <div><div class="mini-val c-warning">{{ $late }}</div><div class="mini-lbl">Late</div></div>
                <div><div class="mini-val c-violet">{{ $leave }}</div><div class="mini-lbl">Leave</div></div>
            </div>
        </div>
    </div>

    {{-- ══════════════════ RECORDS ══════════════════ --}}
    <div class="app-card" style="margin-bottom:16px;">
        @forelse($attendances as $att)
        @php [$bg,$fg] = $att->statusColors(); @endphp
        <div class="list-item" style="align-items:flex-start;">
            <div class="list-icon" style="background:{{ $bg }};color:{{ $fg }};margin-top:2px;">
                <i class="fas fa-{{ $att->statusIcon() }}" style="font-size:14px;"></i>
            </div>
            <div class="list-meta">
                <div class="list-title">{{ $att->date->format('D, d M') }}</div>
                <div class="list-sub" style="display:flex;flex-wrap:wrap;gap:11px;margin-top:4px;">
                    <span><i class="fas fa-arrow-right-to-bracket" style="color:var(--good);font-size:10px;"></i>
                        {{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('H:i') : '--' }}</span>
                    <span><i class="fas fa-arrow-right-from-bracket" style="color:var(--critical);font-size:10px;"></i>
                        {{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('H:i') : '--' }}</span>
                    @if($att->working_hours && $att->working_hours !== '--')
                    <span><i class="fas fa-clock" style="color:var(--brand);font-size:10px;"></i> {{ $att->working_hours }}</span>
                    @endif
                </div>
                @if($att->check_in_distance !== null)
                <div style="font-size:11px;color:var(--muted);margin-top:4px;">
                    <i class="fas fa-location-dot" style="font-size:10px;"></i> {{ round($att->check_in_distance) }} m from office
                </div>
                @endif
                @if($att->late_minutes > 0 || $att->overtime_minutes > 0)
                <div style="font-size:11px;margin-top:4px;">
                    @if($att->late_minutes > 0)<span style="color:var(--warning-c);font-weight:700;">Late {{ $att->late_minutes }} m</span>@endif
                    @if($att->overtime_minutes > 0)<span style="color:var(--good-c);font-weight:700;margin-left:8px;">OT {{ round($att->overtime_minutes/60,1) }} h</span>@endif
                </div>
                @endif
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0;">
                <span class="chip chip-{{ $att->statusChip() }}">{{ $att->statusLabel() }}</span>
                @if($att->check_in_photo)
                <img src="{{ Storage::url($att->check_in_photo) }}" alt="Punch selfie"
                     style="width:34px;height:40px;border-radius:8px;object-fit:cover;cursor:pointer;border:1px solid var(--border);"
                     onclick="showPhoto('{{ Storage::url($att->check_in_photo) }}')">
                @endif
            </div>
        </div>
        @empty
        <div class="empty-state">
            <i class="fas fa-calendar-xmark"></i>
            No attendance recorded for {{ \Carbon\Carbon::create($year,$month)->format('F Y') }}.
        </div>
        @endforelse
    </div>
</div>

{{-- ══════════════════ PHOTO VIEWER ══════════════════ --}}
<div id="photoModal" style="display:none;position:fixed;inset:0;background:rgba(11,16,32,.85);z-index:95;align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--surface-1);border-radius:18px;padding:16px;max-width:340px;width:100%;text-align:center;">
        <img id="modalImg" alt="Punch selfie" style="width:100%;border-radius:12px;max-height:400px;object-fit:contain;">
        <button onclick="document.getElementById('photoModal').style.display='none'" class="app-btn ghost" style="margin-top:13px;">Close</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showPhoto(src){
  document.getElementById('modalImg').src = src;
  document.getElementById('photoModal').style.display = 'flex';
}
</script>
@endpush
