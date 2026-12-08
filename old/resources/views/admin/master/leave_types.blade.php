@extends('admin.layouts.app')
@section('title','Leave Policy')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Module 5 — Add Leave Type</span></div>
    <div class="card-body">
        <form action="{{ route('admin.leave-types.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Company</label>
                <select name="company_id" class="form-control" required>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required placeholder="Casual Leave"></div>
            <div class="form-group"><label class="form-label">Code</label><input name="code" class="form-control" required placeholder="CL"></div>
            <div class="form-group"><label class="form-label">Days / Year</label><input type="number" step="0.5" name="days_per_year" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Max Carry Forward</label><input type="number" step="0.5" name="max_carry_forward" class="form-control" value="0"></div>
            <div class="form-group" style="justify-content:center;">
                <label class="checkbox-label"><input type="checkbox" name="is_paid" value="1" checked> Paid</label>
                <label class="checkbox-label"><input type="checkbox" name="requires_document" value="1"> Requires Document</label>
                <label class="checkbox-label"><input type="checkbox" name="carry_forward" value="1"> Allow Carry Forward</label>
            </div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Leave Type</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Leave Types — Casual, Sick, Earned, Privilege, Maternity, Paternity, Comp-Off, Optional, LOP, Special</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Code</th><th>Days/Year</th><th>Paid</th><th>Carry Fwd</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($leaveTypes as $lt)
                <tr>
                    <td>{{ $lt->name }}</td><td>{{ $lt->code }}</td><td>{{ $lt->days_per_year }}</td>
                    <td>{!! $lt->is_paid ? '<span class="badge badge-approved">Yes</span>' : '<span class="badge badge-inactive">No</span>' !!}</td>
                    <td>{{ $lt->carry_forward ? 'Up to '.$lt->max_carry_forward : 'No' }}</td>
                    <td style="display:flex;gap:6px;">
                        <form action="{{ route('admin.leave-types.allocate', $lt) }}" method="POST" onsubmit="return confirm('Allocate {{ $lt->days_per_year }} days of {{ $lt->name }} to every active employee for {{ now()->year }}?')">
                            @csrf
                            <button class="btn btn-outline btn-sm" type="submit" title="Allocate this year's balance to all employees"><i class="fas fa-coins"></i></button>
                        </form>
                        <form action="{{ route('admin.leave-types.destroy', $lt) }}" method="POST" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">No leave types configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
