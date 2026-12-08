@extends('admin.layouts.app')
@section('title','Shifts')
@section('content')
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Module 8 — Add Shift</span></div>
    <div class="card-body">
        <form action="{{ route('admin.shifts.store') }}" method="POST" class="form-grid">
            @csrf
            <div class="form-group"><label class="form-label">Company</label>
                <select name="company_id" class="form-control" required>
                    @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Name</label><input name="name" class="form-control" required placeholder="General Shift"></div>
            <div class="form-group"><label class="form-label">Type</label>
                <select name="type" class="form-control">
                    <option value="general">General</option>
                    <option value="night">Night</option>
                    <option value="rotational">Rotational</option>
                    <option value="flexible">Flexible</option>
                    <option value="split">Split</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control" value="09:00" required></div>
            <div class="form-group"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control" value="18:00" required></div>
            <div class="form-group"><label class="form-label">Break (minutes)</label><input type="number" name="break_minutes" class="form-control" value="60"></div>
            <div class="form-group"><label class="form-label">Grace (minutes)</label><input type="number" name="grace_minutes" class="form-control" value="15"></div>
            <div class="form-group"><label class="form-label">Half-day Hours</label><input type="number" step="0.5" name="half_day_hours" class="form-control" value="4"></div>
            <div class="form-group"><label class="form-label">Full-day Hours</label><input type="number" step="0.5" name="full_day_hours" class="form-control" value="8"></div>
            <div class="form-group"><label class="checkbox-label"><input type="checkbox" name="is_night_shift" value="1"> Night shift (crosses midnight)</label></div>
            <div class="form-group full"><button class="btn btn-primary" type="submit"><i class="fas fa-plus"></i> Add Shift</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">All Shifts</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Type</th><th>Timing</th><th>Grace</th><th>Half/Full Day</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($shifts as $s)
                <tr>
                    <td>{{ $s->name }}</td><td>{{ ucfirst($s->type) }}</td>
                    <td>{{ \Carbon\Carbon::parse($s->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($s->end_time)->format('h:i A') }}</td>
                    <td>{{ $s->grace_minutes }} min</td>
                    <td>{{ $s->half_day_hours }}h / {{ $s->full_day_hours }}h</td>
                    <td>
                        <form action="{{ route('admin.shifts.destroy', $s) }}" method="POST" onsubmit="return confirm('Delete?')" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">No shifts yet — employees will use the 9:00–18:00 default until you add one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
