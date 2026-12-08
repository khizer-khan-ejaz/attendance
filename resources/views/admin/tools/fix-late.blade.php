@extends('admin.layouts.app')
@section('title','Fix Late Status')
@section('content')
@php $c = $result['counts']; $rows = $result['changes']; @endphp

<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-wrench"></i> Fix late arrivals saved as Present</span>
    </div>
    <div class="card-body">
        @if($applied)
            <div class="alert alert-success" style="margin:0 0 12px;"><i class="fas fa-circle-check"></i>
                Done — {{ $c['to_late'] }} record(s) changed to Late, {{ $c['late_minutes'] }} late-minute and {{ $c['overtime'] }} overtime value(s) corrected.
            </div>
        @else
            <p style="font-size:13px;color:var(--text-secondary);margin:0 0 12px;">
                <b>Preview only — nothing has been saved yet.</b> Check-ins after shift start + grace that were saved as Present.
                Days with an approved attendance correction and locked days are left as they are.
            </p>
        @endif

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <span class="badge badge-pending">Present → Late: {{ $c['to_late'] }}</span>
            <span class="badge badge-od">Late minutes fixed: {{ $c['late_minutes'] }}</span>
            <span class="badge badge-od">Overtime fixed: {{ $c['overtime'] }}</span>
            <span class="badge badge-approved">Skipped (correction): {{ $c['skip_corrected'] }}</span>
            <span class="badge badge-approved">Skipped (locked): {{ $c['skip_locked'] }}</span>
            @if(!$applied && ($c['to_late'] || $c['late_minutes'] || $c['overtime']))
            <form method="POST" action="{{ route('admin.tools.fix-late.apply') }}" style="margin-left:auto;"
                  onsubmit="return confirm('Change {{ $c['to_late'] }} record(s) to Late and fix minutes?')">
                @csrf
                <button class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Apply fix</button>
            </form>
            @elseif($applied)
            <a href="{{ route('admin.tools.fix-late') }}" class="btn btn-outline btn-sm" style="margin-left:auto;">Check again</a>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Present → Late ({{ count($rows) }})</span></div>
    <div class="table-wrap" style="max-height:520px;overflow:auto;">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Employee</th><th>Check In</th><th>Late By</th><th>Source</th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>@foreach($r as $v)<td>{{ $v }}</td>@endforeach</tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:18px;">Nothing to fix.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
