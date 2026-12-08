@extends('admin.layouts.app')
@section('title','General Requests')
@section('content')

@php $filters = \App\Models\GeneralRequest::statusLabels() + ['all' => 'All']; @endphp

<div class="card" style="margin-bottom:14px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-clipboard-list"></i> General Requests</span>
        <span style="margin-left:auto;font-size:12.5px;color:var(--text-secondary);">
            {{ $counts['pending'] ?? 0 }} awaiting your action &middot; {{ $counts['all'] }} total
        </span>
    </div>
    <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        @foreach($filters as $key => $label)
        <a href="{{ route('admin.general-requests.index', array_filter(['status' => $key, 'category' => $category])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline' }}">
            {{ $label }} <span style="opacity:.75;">({{ $counts[$key] ?? 0 }})</span>
        </a>
        @endforeach

        <span style="width:1px;height:22px;background:var(--border);margin:0 4px;"></span>

        <form method="GET" action="{{ route('admin.general-requests.index') }}" style="margin:0;">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="category" class="form-control" style="width:230px;" onchange="this.form.submit()">
                <option value="">All request types</option>
                @foreach($categories as $key => $label)
                <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Employee</th><th>Request Type</th><th>Remarks</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($requests as $i => $r)
                <tr>
                    <td>{{ $requests->firstItem() + $i }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $r->employee->user->name ?? '—' }}</div>
                        <div style="font-size:11px;color:var(--muted);">{{ $r->employee->employee_id ?? '' }}</div>
                    </td>
                    <td>{{ $r->categoryLabel() }}</td>
                    <td style="max-width:320px;">{{ \Illuminate\Support\Str::limit($r->remarks, 70) }}</td>
                    <td><x-status-pill :status="$r->status" type="general" /></td>
                    <td style="white-space:nowrap;">{{ $r->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.general-requests.show', $r) }}" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i> Open</a></td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">No general requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())<div style="padding:12px 16px;">{{ $requests->links() }}</div>@endif
</div>
@endsection
