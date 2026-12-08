@extends('admin.layouts.app')
@section('title','Edit Employee')

@section('content')
<div style="max-width:860px;">
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-edit"></i> Edit Employee — {{ $employee->user->name }}</span>
        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        @if($errors->any())
        <div class="alert alert-error">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('admin.employees.update', $employee) }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Account Information</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $employee->user->name) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required>
                </div>                
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Employee ID</label>
                    <input type="text" name="employee_id" class="form-control" value="{{ $employee->employee_id }}" readonly style="background:var(--surface-2);">
                </div>
                <div class="form-group">
                    <label class="form-label">New Password <small style="color:var(--muted);">(leave blank to keep)</small></label>
                    <input type="password" name="password" class="form-control" placeholder="New password">
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Role &amp; Reporting</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">System Role *</label>
                    <select name="role" class="form-control" required>
                        @foreach(['employee' => 'Employee', 'manager' => 'Manager', 'hr' => 'HR Manager', 'admin' => 'Administrator'] as $val => $label)
                        <option value="{{ $val }}" @selected(old('role', $employee->user->role) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Reports To (Manager)</label>
                    <select name="manager_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($managers as $m)<option value="{{ $m->id }}" @selected($employee->manager_id == $m->id)>{{ $m->user->name }}</option>@endforeach
                    </select>
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Job Details</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Department (master)</label>
                    <select name="department_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($departments as $d)<option value="{{ $d->id }}" @selected($employee->department_id == $d->id)>{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Designation (master)</label>
                    <select name="designation_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($designations as $d)<option value="{{ $d->id }}" @selected($employee->designation_id == $d->id)>{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($categories as $c)<option value="{{ $c->id }}" @selected($employee->category_id == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <select name="location_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($locations as $l)<option value="{{ $l->id }}" @selected($employee->location_id == $l->id)>{{ $l->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Shift</label>
                    <select name="shift_id" class="form-control">
                        <option value="">— Default (9:00–18:00) —</option>
                        @foreach($shifts as $s)<option value="{{ $s->id }}" @selected($employee->shift_id == $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Joining Date *</label>
                    <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', $employee->joining_date?->format('Y-m-d')) }}" required>
                </div>
                <div class="form-group full">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $employee->address) }}">
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Office Location</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Office Latitude</label>
                    <input type="number" step="any" name="office_lat" class="form-control" value="{{ old('office_lat', $employee->office_lat) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Office Longitude</label>
                    <input type="number" step="any" name="office_lng" class="form-control" value="{{ old('office_lng', $employee->office_lng) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Allowed Radius (meters)</label>
                    <input type="number" name="geo_radius" class="form-control" value="{{ old('geo_radius', $employee->geo_radius) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Profile Photo</label>
                    @if($employee->photo)
                    <img src="{{ Storage::url($employee->photo) }}" style="width:60px;height:60px;border-radius:8px;object-fit:cover;margin-bottom:8px;">
                    @endif
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
                <div class="form-group full" style="display:flex;align-items:center;gap:10px; flex-direction:row;">
                    <input type="hidden" name="geo_radius_check" value="0">
                    <input type="checkbox" id="geo_radius_check" name="geo_radius_check" value="1" {{ old('geo_radius_check', $employee->geo_radius_check) ? 'checked' : '' }}>
                    <label for="geo_radius_check" class="form-label" style="margin:0;">Enable radius check for attendance</label>
                </div>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Employee</button>
                <a href="{{ route('admin.employees.index') }}" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
