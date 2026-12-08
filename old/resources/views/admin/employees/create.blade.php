@extends('admin.layouts.app')
@section('title','Add Employee')

@section('content')
<div style="max-width:860px;">
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-user-plus"></i> Add New Employee</span>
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

        <form action="{{ route('admin.employees.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Account Information</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="John Doe" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="john@company.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="+91 9999999999">
                </div>
                <div class="form-group">
                    <label class="form-label">Employee ID *</label>
                    <input type="text" name="employee_id" class="form-control" value="{{ old('employee_id') }}" placeholder="EMP001" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Role &amp; Reporting</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">System Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="employee" selected>Employee</option>
                        <option value="manager">Manager</option>
                        <option value="hr">HR Manager</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Reports To (Manager)</label>
                    <select name="manager_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($managers as $m)<option value="{{ $m->id }}">{{ $m->user->name }}</option>@endforeach
                    </select>
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Job Details</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Department (master)</label>
                    <select name="department_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Designation (master)</label>
                    <select name="designation_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <select name="location_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Shift</label>
                    <select name="shift_id" class="form-control">
                        <option value="">— Default (9:00–18:00) —</option>
                        @foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Joining Date *</label>
                    <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date') }}" required>
                </div>
                <div class="form-group full">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address') }}" placeholder="Full address">
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-secondary);margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid var(--border);">Office Location (for Geo-fencing)</h4>
            <div class="form-grid" style="margin-bottom:24px;">
                <div class="form-group">
                    <label class="form-label">Office Latitude</label>
                    <input type="number" step="any" name="office_lat" class="form-control" value="28.62834319" placeholder="28.6139">
                </div>
                <div class="form-group">
                    <label class="form-label">Office Longitude</label>
                    <input type="number" step="any" name="office_lng" class="form-control" value="77.37744424" placeholder="77.2090">
                </div>
                <div class="form-group">
                    <label class="form-label">Allowed Radius (meters)</label>
                    <input type="number" name="geo_radius" class="form-control" value="{{ old('geo_radius', 200) }}" placeholder="200">
                </div>
                <div class="form-group">
                    <label class="form-label">Profile Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
                <div class="form-group full" style="display:flex;align-items:center;gap:10px; flex-direction:row;">
                    <input type="hidden" name="geo_radius_check" value="0">
                    <input type="checkbox" id="geo_radius_check" name="geo_radius_check" value="1" {{ old('geo_radius_check', 1) ? 'checked' : '' }}>
                    <label for="geo_radius_check" class="form-label" style="margin:0;">Enable radius check for attendance</label>
                </div>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Employee</button>
                <a href="{{ route('admin.employees.index') }}" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
