@extends('admin.layouts.app')
@section('title','My Account')
@section('crumb', ucfirst(auth()->user()->role).' Portal / Account')
@section('subtitle','Manage your personal details and sign-in credentials')

@section('content')
@php
    $user = auth()->user();
    $role = $user->role;
@endphp

<div class="profile-wrap">

  {{-- ─────────────── Identity summary ─────────────── --}}
  <div class="card">
    <div class="card-body profile-hero">
      @if($employee?->photo)
        <img src="{{ Storage::url($employee->photo) }}" alt="{{ $user->name }}" class="profile-photo">
      @else
        <div class="profile-photo initials">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
      @endif

      <div class="profile-hero-main">
        <h2 class="profile-hero-name">{{ $user->name }}</h2>
        <div class="profile-hero-mail">{{ $user->email }}</div>
        <div class="profile-hero-tags">
          <span class="badge badge-approved">{{ $role === 'hr' ? 'HR Manager' : ucfirst($role) }}</span>
          @if($employee?->employee_id)<span class="badge badge-weekoff">ID {{ $employee->employee_id }}</span>@endif
          @if($employee?->status)<span class="badge badge-{{ $employee->status }}">{{ ucfirst($employee->status) }}</span>@endif
        </div>
      </div>

      <div class="profile-hero-actions">
        <button type="button" class="btn btn-outline btn-sm" onclick="skyOpenPasswordModal()"><i class="fas fa-lock"></i> Change Password</button>
      </div>
    </div>
  </div>

  {{-- ─────────────── Organisation (read only) ─────────────── --}}
  @if($employee)
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-sitemap"></i> Organisation</span>
      <span class="profile-note">Managed by HR — read only</span>
    </div>
    <div class="card-body">
      <div class="profile-facts">
        <div><span>Company</span><strong>{{ $employee->company->name ?? '—' }}</strong></div>
        <div><span>Department</span><strong>{{ $employee->departmentRef->name ?? $employee->department ?? '—' }}</strong></div>
        <div><span>Designation</span><strong>{{ $employee->designationRef->name ?? $employee->designation ?? '—' }}</strong></div>
        <div><span>Location</span><strong>{{ $employee->location->name ?? '—' }}</strong></div>
        <div><span>Shift</span><strong>{{ $employee->shift->name ?? 'Default (9:00–18:00)' }}</strong></div>
        <div><span>Reports To</span><strong>{{ $employee->manager->user->name ?? '—' }}</strong></div>
        <div><span>Joining Date</span><strong>{{ $employee->joining_date?->format('d M Y') ?? '—' }}</strong></div>
        <div><span>Employment Type</span><strong>{{ $employee->employment_type ? ucfirst(str_replace('_',' ',$employee->employment_type)) : '—' }}</strong></div>
      </div>
    </div>
  </div>
  @endif

  {{-- ─────────────── Editable personal details ─────────────── --}}
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-id-card"></i> Personal Details</span>
    </div>
    <div class="card-body">
      @if($errors->profile->any())
      <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
          @foreach($errors->profile->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
      </div>
      @endif

      <form action="{{ route($role.'.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" class="form-control" value="{{ $user->email }}" readonly style="background:var(--surface-2);">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee?->phone) }}" maxlength="15">
          </div>
          <div class="form-group">
            <label class="form-label">Profile Photo</label>
            <input type="file" name="photo" class="form-control" accept="image/*">
          </div>
          <div class="form-group full">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2" maxlength="500">{{ old('address', $employee?->address) }}</textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Name</label>
            <input type="text" name="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $employee?->emergency_contact_name) }}">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Phone</label>
            <input type="text" name="emergency_contact_phone" class="form-control" value="{{ old('emergency_contact_phone', $employee?->emergency_contact_phone) }}" maxlength="15">
          </div>
        </div>

        <div class="profile-actions">
          <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>

</div>
@endsection

@push('styles')
<style>
.profile-wrap{max-width:960px;display:flex;flex-direction:column;gap:16px;}

.profile-hero{display:flex;align-items:center;gap:18px;flex-wrap:wrap;}
.profile-photo{
  width:72px;height:72px;border-radius:50%;object-fit:cover;flex-shrink:0;
  border:2px solid var(--surface-1);box-shadow:0 4px 14px rgba(15,23,42,.14);
}
.profile-photo.initials{
  background:var(--brand-grad);color:#fff;font-weight:800;font-size:24px;
  display:flex;align-items:center;justify-content:center;letter-spacing:-.02em;
}
.profile-hero-main{flex:1;min-width:190px;}
.profile-hero-name{font-size:20px;font-weight:800;letter-spacing:-.02em;margin:0;}
.profile-hero-mail{font-size:13px;color:var(--text-secondary);margin-top:3px;}
.profile-hero-tags{display:flex;flex-wrap:wrap;gap:7px;margin-top:10px;}
.profile-note{font-size:11.5px;color:var(--muted);font-weight:600;}

.profile-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px 20px;}
.profile-facts>div{display:flex;flex-direction:column;gap:3px;}
.profile-facts span{font-size:10.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--text-secondary);}
.profile-facts strong{font-size:13.5px;font-weight:600;color:var(--text-primary);}

.profile-actions{margin-top:20px;padding-top:16px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;}

@media(max-width:640px){
  .profile-hero{gap:14px;}
  .profile-hero-actions{width:100%;}
}
</style>
@endpush
