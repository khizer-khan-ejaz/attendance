@extends('admin.layouts.app')
@section('title','Leave Requests')

@section('content')
<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            <select name="status" class="form-control" style="width:150px;">
                <option value="">All Status</option>
                <option value="pending"  {{ request('status')=='pending'  ?'selected':'' }}>Pending</option>
                <option value="approved" {{ request('status')=='approved' ?'selected':'' }}>Approved</option>
                <option value="rejected" {{ request('status')=='rejected' ?'selected':'' }}>Rejected</option>
            </select>
            <select name="department" class="form-control" style="width:180px;">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                <option value="{{ $d->id }}" {{ request('department')==$d->id?'selected':'' }}>{{ $d->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="{{ route('admin.leaves.index') }}" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Leave Requests</span>
        <span style="font-size:13px;color:var(--text-secondary);">{{ $leaves->total() }} total</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Leave Type</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Applied</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaves as $leave)
                <tr>
                    <td>
                        <div style="font-weight:600;">{{ $leave->employee->user->name }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">{{ $leave->employee->department }}</div>
                    </td>
                    <td>{{ ucfirst($leave->leave_type) }}</td>
                    <td>{{ $leave->from_date->format('d M Y') }}</td>
                    <td>{{ $leave->to_date->format('d M Y') }}</td>
                    <td style="font-weight:700;color:var(--brand);">{{ $leave->total_days }}</td>
                    <td>
                        <span title="{{ $leave->reason }}" style="cursor:help;">{{ Str::limit($leave->reason, 40) }}</span>
                    </td>
                    <td style="font-size:12px;color:var(--text-secondary);">{{ $leave->created_at->diffForHumans() }}</td>
                    <td>
                        <span class="badge badge-{{ $leave->status }}">{{ ucfirst($leave->status) }}</span>
                        @if($leave->admin_note)
                        <div style="font-size:11px;color:var(--violet-c);margin-top:3px;">{{ Str::limit($leave->admin_note,30) }}</div>
                        @endif
                    </td>
                    <td>
                        @if($leave->status === 'pending')
                        <div x-data="{ open:false }" style="position:relative;">
                            <button onclick="toggleLeaveForm({{ $leave->id }})" class="btn btn-primary btn-sm">Review</button>
                            <div id="leave-form-{{ $leave->id }}" style="display:none;position:absolute;right:0;top:36px;background:#fff;border:1px solid var(--border);border-radius:10px;padding:16px;width:280px;z-index:50;box-shadow:0 8px 24px rgba(0,0,0,.12);">
                                <form action="{{ route('admin.approvals.act', ['type' => 'leave', 'id' => $leave->id]) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="action" id="action-{{ $leave->id }}" value="approved">
                                    <div style="margin-bottom:10px;">
                                        <label style="font-size:12px;font-weight:600;color:var(--text-secondary);display:block;margin-bottom:4px;">Note (optional)</label>
                                        <textarea name="comments" style="width:100%;padding:8px;border:1px solid var(--border);border-radius:6px;font-size:13px;font-family:inherit;resize:none;" rows="2" placeholder="Add a note..."></textarea>
                                    </div>
                                    <div style="display:flex;gap:6px;">
                                        <button type="submit" class="btn btn-success btn-sm" style="flex:1;" onclick="document.getElementById('action-{{ $leave->id }}').value='approved'">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button type="submit" class="btn btn-danger btn-sm" style="flex:1;" onclick="document.getElementById('action-{{ $leave->id }}').value='rejected'">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @else
                        <span style="font-size:12px;color:var(--muted);">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--muted);">No leave requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:16px 20px;">{{ $leaves->withQueryString()->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
function toggleLeaveForm(id) {
    // Close all others first
    document.querySelectorAll('[id^="leave-form-"]').forEach(el => {
        if (el.id !== 'leave-form-' + id) el.style.display = 'none';
    });
    const el = document.getElementById('leave-form-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
// Close on outside click
document.addEventListener('click', function(e) {
    if (!e.target.closest('[id^="leave-form-"]') && !e.target.closest('.btn-primary')) {
        document.querySelectorAll('[id^="leave-form-"]').forEach(el => el.style.display = 'none');
    }
});
</script>
@endpush
