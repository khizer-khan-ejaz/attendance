@extends('admin.layouts.app')
@section('title','Approval Workflows')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Module 16 — Build a Workflow</span></div>
    <div class="card-body">
        <form action="{{ route('admin.workflows.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Company</label>
                <select name="company_id" class="form-control" required>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Applies To</label>
                <select name="request_type" class="form-control" required>
                    <option value="leave">Leave</option>
                    <option value="wfh">Work From Home</option>
                    <option value="od">On Duty</option>
                    <option value="correction">Attendance Correction</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required placeholder="Standard Leave Flow"></div>
            <div class="form-group"><label class="form-label">Department (optional scope)</label>
                <select name="department_id" class="form-control"><option value="">— Any —</option>
                    @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Location (optional scope)</label>
                <select name="location_id" class="form-control"><option value="">— Any —</option>
                    @foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="checkbox-label"><input type="checkbox" name="is_default" value="1"> Set as company default</label></div>
            <div class="form-group full">
                <label class="form-label">Approval Steps (in order)</label>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <select name="steps[]" class="form-control" style="width:auto;"><option value="manager">1. Manager</option><option value="hr">HR</option><option value="admin">Admin</option></select>
                    <i class="fas fa-arrow-right" style="color:var(--muted);"></i>
                    <select name="steps[]" class="form-control" style="width:auto;"><option value="">— none —</option><option value="manager">Manager</option><option value="hr" selected>2. HR</option><option value="admin">Admin</option></select>
                    <i class="fas fa-arrow-right" style="color:var(--muted);"></i>
                    <select name="steps[]" class="form-control" style="width:auto;"><option value="">— none —</option><option value="manager">Manager</option><option value="hr">HR</option><option value="admin">Admin</option></select>
                </div>
                <p style="font-size:11.5px;color:var(--muted);margin-top:6px;">Employee &rarr; Manager &rarr; HR is the common flow. Leave a step as "none" to stop there (e.g. Employee &rarr; Manager only).</p>
            </div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Create Workflow</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Configured Workflows</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Applies To</th><th>Scope</th><th>Steps</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($workflows as $w)
                <tr>
                    <td>{{ $w->name }} {{ $w->is_default ? '(Default)' : '' }}</td>
                    <td>{{ ucfirst($w->request_type) }}</td>
                    <td>{{ $w->department->name ?? ($w->location->name ?? 'Company-wide') }}</td>
                    <td>{{ $w->steps->pluck('approver_role')->map(fn($r)=>ucfirst($r))->implode(' → ') }}</td>
                    <td>{!! $w->is_active ? '<span class="badge badge-active">Active</span>' : '<span class="badge badge-inactive">Disabled</span>' !!}</td>
                    <td style="display:flex;gap:6px;">
                        <form action="{{ route('admin.workflows.toggle', $w) }}" method="POST">@csrf<button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-power-off"></i></button></form>
                        <form action="{{ route('admin.workflows.destroy', $w) }}" method="POST" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button></form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">No workflows configured — requests default to a single Manager approval step.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
