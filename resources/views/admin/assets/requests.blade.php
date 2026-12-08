@extends('admin.layouts.app')
@section('title','Asset Requests')
@section('content')

@php
    $filters = \App\Models\AssetRequest::statusLabels() + ['all' => 'All'];
    $types   = ['' => 'All types', 'new' => 'New', 'repair' => 'Repair', 'return' => 'Return', 'other' => 'Other'];
@endphp

<div class="card" style="margin-bottom:14px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-inbox"></i> System Requests</span>
        <span style="margin-left:auto;font-size:12.5px;color:var(--text-secondary);">
            {{ $counts['pending'] ?? 0 }} awaiting your action &middot; {{ $counts['all'] }} total
        </span>
    </div>
    <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        @foreach($filters as $key => $label)
        <a href="{{ route('admin.asset-requests.index', array_filter(['status' => $key, 'type' => $type])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline' }}">
            {{ $label }} <span style="opacity:.75;">({{ $counts[$key] ?? 0 }})</span>
        </a>
        @endforeach

        <span style="width:1px;height:22px;background:var(--border);margin:0 4px;"></span>

        @foreach($types as $key => $label)
        <a href="{{ route('admin.asset-requests.index', array_filter(['status' => $status, 'type' => $key])) }}"
           class="btn btn-sm {{ ($type ?? '') === $key ? 'btn-primary' : 'btn-outline' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Employee</th><th>Type</th><th>Item</th><th>Asset</th><th>Status</th><th>Chat</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($requests as $i => $r)
                <tr>
                    <td>{{ $requests->firstItem() + $i }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $r->employee->user->name ?? '—' }}</div>
                        <div style="font-size:11px;color:var(--muted);">{{ $r->employee->employee_id ?? '' }}</div>
                    </td>
                    <td>{{ ucfirst($r->type) }}</td>
                    <td>{{ $r->title }}</td>
                    <td>{{ $r->asset ? $r->asset->asset_tag : '—' }}</td>
                    <td><x-status-pill :status="$r->status" /></td>
                    <td>@if($r->messages_count)<i class="fas fa-comment-dots"></i> {{ $r->messages_count }} @else — @endif
                        @if($r->unread_count)<span class="badge badge-absent" style="margin-left:4px;">{{ $r->unread_count }} new</span>@endif</td>
                    <td style="white-space:nowrap;">{{ $r->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.asset-requests.show', $r) }}" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i> Open</a></td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:24px;">No asset requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())<div style="padding:12px 16px;">{{ $requests->links() }}</div>@endif
</div>
@endsection
