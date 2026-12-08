@extends('admin.layouts.app')
@section('title','Fix AM/PM Times')
@section('content')
@php
    $a = $result['attendance']; $c = $result['corrections']; $s = $result['skipped'];
@endphp

<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-wrench"></i> Fix AM/PM times from attendance corrections</span>
    </div>
    <div class="card-body">
        @if($applied)
            <div class="alert alert-success" style="margin:0 0 12px;"><i class="fas fa-circle-check"></i>
                Done — {{ count($a) }} attendance record(s) and {{ count($c) }} correction request(s) updated.
            </div>
        @else
            <p style="font-size:13px;color:var(--text-secondary);margin:0 0 12px;">
                <b>Preview only — nothing has been saved yet.</b> Review the lists below, then press Apply.
            </p>
        @endif

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <span class="badge badge-approved">Attendance: {{ count($a) }}</span>
            <span class="badge badge-od">Corrections: {{ count($c) }}</span>
            <span class="badge badge-pending">Skipped: {{ count($s) }}</span>
            @if(!$applied && (count($a) || count($c)))
            <form method="POST" action="{{ route('admin.tools.fix-ampm.apply') }}" style="margin-left:auto;"
                  onsubmit="return confirm('Update {{ count($a) }} attendance and {{ count($c) }} correction records?')">
                @csrf
                <button class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Apply fix</button>
            </form>
            @elseif($applied)
            <a href="{{ route('admin.tools.fix-ampm') }}" class="btn btn-outline btn-sm" style="margin-left:auto;">Check again</a>
            @endif
        </div>
    </div>
</div>

@foreach([
    ['Attendance', ['Date','Employee','Before','After','Rule','Hours'], $a],
    ['Correction requests', ['#','Date','Employee','Status','Before','After','Rule'], $c],
    ['Skipped — fix manually', ['Date','Employee','In','Out','Reason'], $s],
] as [$title, $head, $rows])
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">{{ $title }} ({{ count($rows) }})</span></div>
    <div class="table-wrap" style="max-height:420px;overflow:auto;">
        <table class="data-table">
            <thead><tr>@foreach($head as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $r)
                <tr>@foreach($r as $v)<td>{{ $v }}</td>@endforeach</tr>
                @empty
                <tr><td colspan="{{ count($head) }}" style="text-align:center;color:var(--muted);padding:18px;">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection
