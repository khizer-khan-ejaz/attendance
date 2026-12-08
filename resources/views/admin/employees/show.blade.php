@extends('admin.layouts.app')
@section('title','Employee Detail')

@section('content')
<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start;">
    <!-- LEFT: PROFILE CARD -->
    <div>
        <div class="card" style="text-align:center;padding:28px 20px;">
            @if($employee->photo)
            <img src="{{ Storage::url($employee->photo) }}" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--border);margin:0 auto 14px;">
            @else
            <div style="width:90px;height:90px;border-radius:50%;background:var(--brand-t);color:var(--brand);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800;margin:0 auto 14px;">{{ strtoupper(substr($employee->user->name,0,1)) }}</div>
            @endif
            <div style="font-weight:700;font-size:17px;">{{ $employee->user->name }}</div>
            <div style="color:var(--text-secondary);font-size:13px;">{{ $employee->designation }}</div>
            <div style="margin-top:10px;"><span class="badge badge-{{ $employee->status }}">{{ ucfirst($employee->status) }}</span></div>
            <div style="margin-top:20px;text-align:left;display:flex;flex-direction:column;gap:10px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--surface-2);">
                    <span style="color:var(--text-secondary);">Employee ID</span><span style="font-weight:600;color:var(--brand);">{{ $employee->employee_id }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--surface-2);">
                    <span style="color:var(--text-secondary);">Department</span><span style="font-weight:600;">{{ $employee->department }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--surface-2);">
                    <span style="color:var(--text-secondary);">Category</span><span style="font-weight:600;">{{ $employee->category->name ?? '--' }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--surface-2);">
                    <span style="color:var(--text-secondary);">Email</span><span style="font-size:12px;">{{ $employee->email }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;border-bottom:1px solid var(--surface-2);">
                    <span style="color:var(--text-secondary);">Phone</span><span>{{ $employee->phone ?? '--' }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:8px 0;">
                    <span style="color:var(--text-secondary);">Joined</span><span>{{ \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') }}</span>
                </div>
            </div>
            <div style="margin-top:16px;display:flex;gap:8px;">
                <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-warning btn-sm" style="flex:1;justify-content:center;"><i class="fas fa-edit"></i> Edit</a>
                <a href="{{ route('admin.attendance.employee', $employee) }}" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;"><i class="fas fa-calendar"></i> Attendance</a>
            </div>
        </div>

        <!-- Monthly Summary -->
        <div class="card" style="margin-top:16px;">
            <div class="card-header"><span class="card-title">This Month</span></div>
            <div class="card-body">
                @php
                    $present  = $monthAttendance->whereIn('status',['present','late'])->count();
                    $absent   = $monthAttendance->where('status','absent')->count();
                    $late     = $monthAttendance->where('status','late')->count();
                    $onLeave  = $monthAttendance->where('status','leave')->count();
                @endphp
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div style="text-align:center;background:var(--good-t);border-radius:8px;padding:12px;">
                        <div style="font-size:22px;font-weight:800;color:var(--good);">{{ $present }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">Present</div>
                    </div>
                    <div style="text-align:center;background:var(--critical-t);border-radius:8px;padding:12px;">
                        <div style="font-size:22px;font-weight:800;color:var(--critical);">{{ $absent }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">Absent</div>
                    </div>
                    <div style="text-align:center;background:var(--warning-t);border-radius:8px;padding:12px;">
                        <div style="font-size:22px;font-weight:800;color:var(--warning-c);">{{ $late }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">Late</div>
                    </div>
                    <div style="text-align:center;background:var(--brand-t);border-radius:8px;padding:12px;">
                        <div style="font-size:22px;font-weight:800;color:var(--brand);">{{ $onLeave }}</div>
                        <div style="font-size:12px;color:var(--text-secondary);">On Leave</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: ATTENDANCE & LEAVES -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Recent Attendance -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Recent Attendance</span>
                <a href="{{ route('admin.attendance.employee', $employee) }}" class="btn btn-outline btn-sm">Full History</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($employee->attendances()->latest('date')->take(10)->get() as $att)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}</td>
                            <td>{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--' }}</td>
                            <td>{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '--' }}</td>
                            <td>{{ $att->working_hours }}</td>
                            <td>{!! $att->status_badge !!}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="text-align:center;color:var(--muted);">No records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Leaves -->
        <div class="card">
            <div class="card-header"><span class="card-title">Leave History</span></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($employee->leaves()->latest()->take(8)->get() as $leave)
                        <tr>
                            <td>{{ ucfirst($leave->leave_type) }}</td>
                            <td>{{ $leave->from_date->format('d M Y') }}</td>
                            <td>{{ $leave->to_date->format('d M Y') }}</td>
                            <td>{{ $leave->total_days }}</td>
                            <td>{{ Str::limit($leave->reason, 30) }}</td>
                            <td><span class="badge badge-{{ $leave->status }}">{{ ucfirst($leave->status) }}</span></td>
                            <td>
                                @if($leave->isPending())
                                <div style="display:flex;gap:4px;">
                                    <form action="{{ route('admin.approvals.act', ['type' => 'leave', 'id' => $leave->id]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="approved">
                                        <button class="btn btn-success btn-sm">Approve</button>
                                    </form>
                                    <form action="{{ route('admin.approvals.act', ['type' => 'leave', 'id' => $leave->id]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="rejected">
                                        <button class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                </div>
                                @else --
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" style="text-align:center;color:var(--muted);">No leave applications.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Assigned Assets -->
        @php $assets = \App\Models\Asset::where('assigned_to', $employee->id)->orderBy('name')->get(); @endphp
        <div class="card">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-box"></i> Assigned Assets <span style="color:var(--muted);font-weight:600;">({{ $assets->count() }})</span></span>
                <a href="{{ route('admin.assets.index') }}" class="btn btn-outline btn-sm">Asset Register</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Name</th><th>Tag</th><th>Type</th><th>Bag</th><th>Mouse</th><th>Status</th><th>Issue Date</th><th>Return Date</th></tr></thead>
                    <tbody>
                        @forelse($assets as $a)
                        <tr>
                            <td style="font-weight:600;">{{ $a->name }}</td>
                            <td>{{ $a->asset_tag }}</td>
                            <td>{{ $a->type ?: '—' }}</td>
                            <td>{{ $a->with_bag ? 'Yes' : 'No' }}</td>
                            <td>{{ $a->with_mouse ? 'Yes' : 'No' }}</td>
                            <td><span class="badge {{ ['issued'=>'badge-approved','returned'=>'badge-absent'][$a->status] ?? 'badge-approved' }}">{{ ucfirst($a->status) }}</span></td>
                            <td>{{ $a->issue_date ? $a->issue_date->format('d M Y') : '—' }}</td>
                            <td>{{ $a->return_date ? $a->return_date->format('d M Y') : '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" style="text-align:center;color:var(--muted);">No assets assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Asset Requests -->
        @php $assetRequests = \App\Models\AssetRequest::where('employee_id', $employee->id)->with('asset')->latest()->take(8)->get(); @endphp
        <div class="card">
            <div class="card-header"><span class="card-title"><i class="fas fa-inbox"></i> Asset Requests</span></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Type</th><th>Item</th><th>Asset</th><th>Status</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                        @forelse($assetRequests as $r)
                        <tr>
                            <td>{{ ucfirst($r->type) }}</td>
                            <td>{{ $r->title }}</td>
                            <td>{{ $r->asset->asset_tag ?? '—' }}</td>
                            <td><x-status-pill :status="$r->status" /></td>
                            <td style="white-space:nowrap;">{{ $r->created_at->format('d M Y') }}</td>
                            <td><a href="{{ route('admin.asset-requests.show', $r) }}" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" style="text-align:center;color:var(--muted);">No asset requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
