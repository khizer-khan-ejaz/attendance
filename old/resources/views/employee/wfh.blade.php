@extends('employee.layouts.app')
@section('title','Work From Home')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">Work From Home</div>
    <div class="app-meta">Module 6 — request and track WFH</div>
</div>

<div class="section">
    <div class="app-card">
        <div class="app-card-header"><div class="app-card-title"><i class="fas fa-plus-circle" style="color:var(--brand);"></i> New WFH Request</div></div>
        <div class="app-card-body">
            <form action="{{ route('employee.wfh.store') }}" method="POST">
                @csrf
                @if($errors->any())<div class="app-alert error">{{ $errors->first() }}</div>@endif

                <div class="form-field">
                    <label class="app-label">WFH Type</label>
                    <select name="type" class="app-input" required>
                        <option value="full_day">Full Day</option>
                        <option value="half_day">Half Day</option>
                        <option value="temporary">Temporary</option>
                        <option value="permanent">Permanent</option>
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-field"><label class="app-label">From Date</label>
                        <input type="date" name="from_date" class="app-input" min="{{ now()->toDateString() }}" required></div>
                    <div class="form-field"><label class="app-label">To Date</label>
                        <input type="date" name="to_date" class="app-input" min="{{ now()->toDateString() }}" required></div>
                </div>

                <div class="form-field">
                    <label class="app-label">Work Location</label>
                    <input type="text" name="location" class="app-input" placeholder="e.g. Home — Noida">
                </div>

                <div class="form-field">
                    <label class="app-label">Internet Availability</label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;">
                        <input type="checkbox" name="internet_availability" value="1" checked> Stable internet available
                    </label>
                </div>

                <div class="form-field">
                    <label class="app-label">Reason</label>
                    <textarea name="reason" class="app-input app-textarea" placeholder="Why do you need to work from home?" required></textarea>
                </div>

                <button type="submit" class="app-btn btn-blue"><i class="fas fa-paper-plane"></i> Submit Request</button>
            </form>
        </div>
    </div>

    <div class="section-title">My WFH Requests</div>
    <div class="app-card">
        @forelse($requests as $r)
        <div style="padding:14px 16px;border-bottom:1px solid var(--surface-2);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                <div>
                    <div style="font-weight:800;font-size:14px;">{{ ucwords(str_replace('_',' ',$r->type)) }}</div>
                    <div style="font-size:12.5px;color:var(--muted);margin-top:2px;">{{ $r->from_date->format('d M') }} – {{ $r->to_date->format('d M Y') }}</div>
                </div>
                <span class="chip chip-{{ $r->status=='approved' ? 'green' : ($r->status=='rejected' ? 'red' : 'yellow') }}" style="font-size:11px;">{{ $r->statusLabel() }}</span>
            </div>
            <div style="font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:8px 10px;">{{ $r->reason }}</div>
            @if($r->manager_comments)
            <div style="font-size:12px;color:var(--violet-c);margin-top:6px;"><i class="fas fa-comment"></i> {{ $r->manager_comments }}</div>
            @endif
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:var(--muted);">
            <i class="fas fa-house-laptop" style="font-size:34px;display:block;margin-bottom:8px;opacity:.25;"></i>No WFH requests yet.
        </div>
        @endforelse
    </div>
    @if($requests->hasPages())<div style="padding:12px 0;">{{ $requests->links() }}</div>@endif
</div>
@endsection
