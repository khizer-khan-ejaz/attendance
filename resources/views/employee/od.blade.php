@extends('employee.layouts.app')
@section('title','On Duty')
@section('content')

<div class="app-header">
    <div class="app-name" style="font-size:20px;">On Duty</div>
    <div class="app-meta">Module 7 — client visits, travel &amp; training</div>
</div>

<div class="section">
    <div class="app-card">
        <div class="app-card-header"><div class="app-card-title"><i class="fas fa-plus-circle" style="color:var(--violet-c);"></i> New On-Duty Request</div></div>
        <div class="app-card-body">
            <form action="{{ route('employee.od.store') }}" method="POST">
                @csrf
                @if($errors->any())<div class="app-alert error">{{ $errors->first() }}</div>@endif

                <div class="form-field">
                    <label class="app-label">Purpose</label>
                    <select name="type" class="app-input" required>
                        <option value="client_visit">Client Visit</option>
                        <option value="business_travel">Business Travel</option>
                        <option value="official_meeting">Official Meeting</option>
                        <option value="training">Training</option>
                        <option value="conference">Conference</option>
                        <option value="site_visit">Site Visit</option>
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-field"><label class="app-label">From Date</label>
                        <input type="date" name="from_date" class="app-input" min="{{ now()->toDateString() }}" required></div>
                    <div class="form-field"><label class="app-label">To Date</label>
                        <input type="date" name="to_date" class="app-input" min="{{ now()->toDateString() }}" required></div>
                </div>

                <div class="form-field">
                    <label class="app-label">Location</label>
                    <input type="text" name="location" class="app-input" placeholder="e.g. Client office, Gurgaon">
                </div>

                <div class="form-field">
                    <label class="app-label">Details</label>
                    <textarea name="reason" class="app-input app-textarea" placeholder="Purpose and details of the visit..." required></textarea>
                </div>

                <button type="submit" class="app-btn btn-blue"><i class="fas fa-paper-plane"></i> Submit Request</button>
            </form>
        </div>
    </div>

    <div class="section-title">My On-Duty Requests</div>
    <div class="app-card">
        @forelse($requests as $r)
        <div style="padding:14px 16px;border-bottom:1px solid var(--surface-2);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                <div>
                    <div style="font-weight:800;font-size:14px;">{{ ucwords(str_replace('_',' ',$r->type)) }}</div>
                    <div style="font-size:12.5px;color:var(--muted);margin-top:2px;">
                        {{ $r->from_date->format('d M') }} – {{ $r->to_date->format('d M Y') }}
                        @if($r->location) &middot; {{ $r->location }} @endif
                    </div>
                </div>
                <span class="chip chip-{{ $r->status=='approved' ? 'green' : ($r->status=='rejected' ? 'red' : 'yellow') }}" style="font-size:11px;">{{ $r->statusLabel() }}</span>
            </div>
            <div style="font-size:12.5px;color:var(--muted);background:var(--surface-2);border-radius:8px;padding:8px 10px;">{{ $r->reason }}</div>
        </div>
        @empty
        <div style="padding:32px;text-align:center;color:var(--muted);">
            <i class="fas fa-briefcase" style="font-size:34px;display:block;margin-bottom:8px;opacity:.25;"></i>No on-duty requests yet.
        </div>
        @endforelse
    </div>
    @if($requests->hasPages())<div style="padding:12px 0;">{{ $requests->links() }}</div>@endif
</div>
@endsection
