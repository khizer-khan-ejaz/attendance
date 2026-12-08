@extends('admin.layouts.app')
@section('title','Assets')
@section('content')

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <span class="card-title">Asset Register</span>
        <form method="GET" action="{{ route('admin.assets.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name / tag…" style="width:220px;">
            <select name="status" class="form-control" style="width:150px;" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['issued'=>'Issued','returned'=>'Returned'] as $val=>$label)
                <option value="{{ $val }}" @selected($statusFilter===$val)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-search"></i></button>
            @if($search || $statusFilter)<a href="{{ route('admin.assets.index') }}" class="btn btn-outline btn-sm">Clear</a>@endif
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Name</th><th>Tag</th><th>Type</th><th>Bag</th><th>Mouse</th><th>Assigned To</th><th>Status</th><th>Issue Date</th><th>Return Date</th></tr></thead>
            <tbody>
                @php $badge = ['issued'=>'badge-approved','returned'=>'badge-absent']; @endphp
                @forelse($assets as $i => $a)
                <tr>
                    <td>{{ $i+1 }}</td>
                    <td style="font-weight:600;">{{ $a->name }}</td>
                    <td>{{ $a->asset_tag }}</td>
                    <td>{{ $a->type ?: '—' }}</td>
                    <td>{{ $a->with_bag ? 'Yes' : 'No' }}</td>
                    <td>{{ $a->with_mouse ? 'Yes' : 'No' }}</td>
                    <td>
                        @if($a->assignee)
                            {{ $a->assignee->user->name ?? $a->assignee->employee_id }}
                            <div style="font-size:11px;color:var(--muted);">{{ $a->assignee->employee_id }}</div>
                            @if($mobile = $a->assignee->phone ?: $a->assignee->user?->phone)
                            <div style="font-size:11px;color:var(--muted);"><i class="fas fa-phone"></i> {{ $mobile }}</div>
                            @endif
                        @else <span style="color:var(--muted);">Unassigned</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $badge[$a->status] ?? 'badge-approved' }}">{{ ucwords(str_replace('_',' ',$a->status)) }}</span></td>
                    <td>{{ $a->issue_date ? $a->issue_date->format('d M Y') : '—' }}</td>
                    <td>{{ $a->return_date ? $a->return_date->format('d M Y') : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="10"style="text-align:center;color:var(--muted);padding:24px;">No assets yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
