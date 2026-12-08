@extends('admin.layouts.app')
@section('title','Approvals')
@section('content')
@php
    $role   = auth()->user()->role;
    $status = $status ?? (request('status') ?: 'pending');
    $type   = request('type');
    $filters = [
        'pending'          => 'Pending',
        'manager_approved' => 'Awaiting HR',
        'approved'         => 'Approved',
        'rejected'         => 'Rejected',
        'all'              => 'All',
    ];
@endphp

<div class="card" style="margin-bottom:14px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-inbox"></i> Approvals</span>
        <span style="margin-left:auto;font-size:12.5px;color:var(--text-secondary);">
            {{ $actionable }} awaiting your action &middot; {{ $counts['all'] }} total visible
        </span>
    </div>
    <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        @foreach($filters as $key => $label)
        <a href="{{ route("$role.approvals", array_filter(['status' => $key, 'type' => $type])) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline' }}">
            {{ $label }}
            <span style="opacity:.75;">({{ $counts[$key] ?? $counts['all'] }})</span>
        </a>
        @endforeach

        <span style="width:1px;height:22px;background:var(--border);margin:0 4px;"></span>

        @foreach(['' => 'All types', 'leave' => 'Leave', 'wfh' => 'WFH', 'od' => 'On Duty', 'correction' => 'Correction'] as $key => $label)
        <a href="{{ route("$role.approvals", array_filter(['status' => $status, 'type' => $key])) }}"
           class="btn btn-sm {{ ($type === ($key ?: null)) || ($key === '' && !$type) ? 'btn-primary' : 'btn-outline' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Type</th><th>Employee</th><th>Location</th><th>Details</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($requests as $item)
                @php
                    $model  = $item['model'];
                    $rtype  = $item['type'];
                    $canAct = $item['can_act'];
                    $chip   = match($model->status) {
                        'approved' => 'success', 'rejected' => 'absent',
                        'manager_approved' => 'wfh', default => 'pending',
                    };
                @endphp
                @php
                    $rowKey = $rtype . '-' . $model->id;
                    if ($rtype === 'leave') {
                        $detail = [
                            'Leave Type' => $model->leaveType->name ?? ucfirst((string) $model->leave_type),
                            'From'       => $model->from_date->format('d M Y'),
                            'To'         => $model->to_date->format('d M Y'),
                            'Total Days' => $model->total_days,
                            'Reason'     => $model->reason,
                        ];
                    } elseif ($rtype === 'wfh' || $rtype === 'od') {
                        $detail = [
                            'Type'     => ucwords(str_replace('_',' ',$model->type)),
                            'From'     => $model->from_date->format('d M Y'),
                            'To'       => $model->to_date->format('d M Y'),
                            'Location' => $model->location ?? '—',
                            'Reason'   => $model->reason,
                        ];
                    } else {
                        $detail = [
                            'Correction Type' => ucwords(str_replace('_',' ',$model->correction_type)),
                            'Attendance Date' => $model->attendance_date->format('d M Y'),
                            'Requested Check In'  => $model->requested_check_in ? \Carbon\Carbon::parse($model->requested_check_in)->format('h:i A') : '—',
                            'Requested Check Out' => $model->requested_check_out ? \Carbon\Carbon::parse($model->requested_check_out)->format('h:i A') : '—',
                            'Reason'  => $model->reason,
                            'Remarks' => $model->remarks ?? '—',
                        ];
                    }
                @endphp
                <tr>
                    <td><span class="badge badge-{{ $rtype === 'leave' ? 'leave' : ($rtype === 'wfh' ? 'wfh' : ($rtype === 'od' ? 'od' : 'pending')) }}">{{ ucfirst($rtype) }}</span></td>
                    <td>
                        <a href="#" class="js-req-detail" data-key="{{ $rowKey }}" style="font-weight:600;color:var(--brand);text-decoration:none;">{{ $model->employee->user->name }}</a>
                        <div style="font-size:12px;color:var(--text-secondary);">{{ $model->employee->employee_id }}</div>
                        <div id="detail-{{ $rowKey }}" data-title="{{ ucfirst($rtype) }} · {{ $model->employee->user->name }}" style="display:none;">
                            @foreach($detail as $label => $value)
                            <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid var(--surface-2);font-size:13px;">
                                <span style="color:var(--text-secondary);min-width:140px;">{{ $label }}</span>
                                <span style="font-weight:600;">{{ $value }}</span>
                            </div>
                            @endforeach
                            <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px solid var(--surface-2);font-size:13px;">
                                <span style="color:var(--text-secondary);min-width:140px;">Status</span>
                                <span style="font-weight:600;">{{ $model->statusLabel() }}</span>
                            </div>
                            <div style="display:flex;gap:10px;padding:7px 0;font-size:13px;">
                                <span style="color:var(--text-secondary);min-width:140px;">Submitted</span>
                                <span style="font-weight:600;">{{ $model->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        @php $office = (bool) $model->employee->geo_radius_check; @endphp
                        <span class="badge {{ $office ? 'badge-present' : 'badge-od' }}">
                            <i class="fas {{ $office ? 'fa-building' : 'fa-user-tie' }}"></i> {{ $office ? 'Office' : 'Client' }}
                        </span>
                    </td>
                    <td style="font-size:12.5px;max-width:280px;">
                        @if($rtype === 'leave')
                            {{ $model->leaveType->name ?? ucfirst((string)$model->leave_type) }} &middot; {{ $model->from_date->format('d M') }}–{{ $model->to_date->format('d M Y') }} ({{ $model->total_days }}d)<br>
                            <span style="color:var(--text-secondary);">{{ Str::limit($model->reason, 60) }}</span>
                        @elseif($rtype === 'wfh' || $rtype === 'od')
                            {{ ucwords(str_replace('_',' ',$model->type)) }} &middot; {{ $model->from_date->format('d M') }}–{{ $model->to_date->format('d M Y') }}<br>
                            <span style="color:var(--text-secondary);">{{ Str::limit($model->reason, 60) }}</span>
                        @else
                            {{ ucwords(str_replace('_',' ',$model->correction_type)) }} &middot; {{ $model->attendance_date->format('d M Y') }}<br>
                            <span style="color:var(--text-secondary);">{{ Str::limit($model->reason, 60) }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-{{ $chip }}">{{ $model->statusLabel() }}</span>
                        @if($model->isPending())
                        <div style="font-size:11px;color:var(--muted);margin-top:3px;">Step {{ $model->current_step }}</div>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--text-secondary);white-space:nowrap;">
                        {{ $model->created_at->format('d M Y, h:i A') }}
                        <div style="font-size:11px;color:var(--muted);">{{ $model->created_at->diffForHumans() }}</div>
                    </td>
                    <td>
                        @if($canAct)
                        <div style="display:flex;flex-direction:column;gap:6px;align-items:stretch;">
                            <form action="{{ route("$role.approvals.act", ['type' => $rtype, 'id' => $model->id]) }}" method="POST" onsubmit="var b=this.querySelector('button[type=submit]'); if(b.disabled) return false; b.disabled=true; b.innerHTML='<i class='fas fa-spinner fa-spin'></i> Saving…';">
                                @csrf
                                <input type="hidden" name="action" value="approved">
                                <button class="btn btn-success btn-sm btn-block" type="submit"><i class="fas fa-check"></i> Approve</button>
                            </form>
                            <button class="btn btn-danger btn-sm btn-block" type="button" onclick="document.getElementById('reject-{{ $rtype }}-{{ $model->id }}').style.display='flex'"><i class="fas fa-times"></i> Reject</button>
                        </div>
                        <div id="reject-{{ $rtype }}-{{ $model->id }}" style="display:none;margin-top:8px;gap:6px;flex-direction:column;">
                            <form action="{{ route("$role.approvals.act", ['type' => $rtype, 'id' => $model->id]) }}" method="POST" onsubmit="var b=this.querySelector('button[type=submit]'); if(b.disabled) return false; b.disabled=true; b.innerHTML='<i class='fas fa-spinner fa-spin'></i> Saving…';">
                                @csrf
                                <input type="hidden" name="action" value="rejected">
                                <textarea name="comments" class="form-control" rows="2" placeholder="Reason for rejection..." required style="margin-bottom:6px;width:220px;"></textarea>
                                <button class="btn btn-danger btn-sm" type="submit">Confirm Reject</button>
                            </form>
                        </div>
                        @elseif($model->isPending())
                        <span style="font-size:11.5px;color:var(--muted);">
                            With {{ ucfirst($model->status === 'manager_approved' ? 'HR' : 'manager') }}
                        </span>
                        @else
                        <span style="font-size:11.5px;color:var(--muted);">{{ $model->updated_at->diffForHumans() }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px;">
                    <i class="fas fa-inbox" style="font-size:30px;display:block;margin-bottom:8px;opacity:.3;"></i>No requests match this filter.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Request detail modal --}}
<div id="reqModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--surface-1);border-radius:14px;max-width:460px;width:100%;box-shadow:var(--shadow-2);">
        <div style="display:flex;align-items:center;gap:10px;padding:16px 20px;border-bottom:1px solid var(--border);">
            <span id="reqModalTitle" style="font-weight:800;font-size:15px;flex:1;">Details</span>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('reqModal').style.display='none'"><i class="fas fa-times"></i></button>
        </div>
        <div id="reqModalBody" style="padding:14px 20px;"></div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('reqModal');
    document.addEventListener('click', function (e) {
        var link = e.target.closest('.js-req-detail');
        if (link) {
            e.preventDefault();
            var src = document.getElementById('detail-' + link.getAttribute('data-key'));
            if (!src) return;
            document.getElementById('reqModalTitle').textContent = src.getAttribute('data-title') || 'Details';
            document.getElementById('reqModalBody').innerHTML = src.innerHTML;
            modal.style.display = 'flex';
            return;
        }
        if (e.target === modal) modal.style.display = 'none';
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.style.display = 'none'; });

    // Opened from a header-bell notification (#open=leave-12): show that request's details.
    var m = location.hash.match(/^#open=([a-z]+-\d+)$/);
    if (m) {
        var link = document.querySelector('.js-req-detail[data-key="' + m[1] + '"]');
        if (link) {
            link.closest('tr').style.background = 'var(--brand-t)';
            link.closest('tr').scrollIntoView({ block: 'center' });
            link.click();
        }
    }
})();
</script>
@endpush
@endsection
