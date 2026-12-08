@extends('employee.layouts.app')
@section('title','Profile')

@section('content')

<!-- PROFILE HERO -->
{{-- overflow:hidden clips the decorative circle below, which is offset past the
     right edge and would otherwise make the whole page scroll sideways. --}}
<div style="background:linear-gradient(135deg,var(--sidebar-bg),var(--brand-c));padding:28px 16px 48px;text-align:center;position:relative;overflow:hidden;">
    <div style="position:absolute;right:-20px;top:-20px;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.04);"></div>
    @if($employee->photo)
    <img src="{{ Storage::url($employee->photo) }}" style="width:88px;height:88px;border-radius:50%;object-fit:cover;border:4px solid rgba(255,255,255,.4);margin-bottom:12px;">
    @else
    <div style="width:88px;height:88px;border-radius:50%;background:rgba(255,255,255,.15);color:#fff;display:flex;align-items:center;justify-content:center;font-size:36px;font-weight:800;margin:0 auto 12px;border:3px solid rgba(255,255,255,.3);">{{ strtoupper(substr($employee->user->name,0,1)) }}</div>
    @endif
    <div style="color:#fff;font-size:20px;font-weight:800;">{{ $employee->user->name }}</div>
    <div style="color:rgba(255,255,255,.65);font-size:13px;margin-top:3px;">{{ $employee->designationRef->name ?? $employee->designation ?? '—' }} · {{ $employee->departmentRef->name ?? $employee->department ?? '—' }}</div>
    <div style="margin-top:8px;"><span class="chip chip-green" style="font-size:12px;"><i class="fas fa-circle" style="font-size:8px;"></i> {{ ucfirst($employee->status) }}</span></div>
    <div style="color:rgba(255,255,255,.5);font-size:12px;margin-top:6px;">{{ $employee->employee_id }}</div>

    <div class="hero-actions">
        <button type="button" class="hero-btn" data-sheet-open="editProfileSheet">
            <i class="fas fa-pen"></i> Edit Profile
        </button>
        <button type="button" class="hero-btn" data-sheet-open="changePasswordSheet">
            <i class="fas fa-lock"></i> Change Password
        </button>
    </div>
</div>

<!-- INFO CARD --><br>
<div class="section" style="margin-top:-24px;">
    <div class="app-card">
        <div style="padding:4px 0;">
            <div class="list-item">
                <div class="list-icon" style="background:var(--brand-t);color:var(--brand);"><i class="fas fa-envelope"></i></div>
                <div class="list-meta"><div class="list-title">{{ $employee->user->email }}</div><div class="list-sub">Email</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--good-t);color:var(--good);"><i class="fas fa-phone"></i></div>
                <div class="list-meta"><div class="list-title">{{ $employee->phone ?? 'Not set' }}</div><div class="list-sub">Phone</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--warning-t);color:var(--warning-c);"><i class="fas fa-calendar"></i></div>
                <div class="list-meta"><div class="list-title">{{ \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') }}</div><div class="list-sub">Joining Date</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--violet-t);color:var(--violet-c);"><i class="fas fa-map-marker-alt"></i></div>
                <div class="list-meta"><div class="list-title">{{ $employee->address ?? 'Not set' }}</div><div class="list-sub">Address</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--violet-t);color:var(--violet);"><i class="fas fa-user-tie"></i></div>
                <div class="list-meta"><div class="list-title">{{ $employee->manager->user->name ?? 'Not assigned' }}</div><div class="list-sub">Reporting Manager</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--teal-t);color:var(--teal-c);"><i class="fas fa-business-time"></i></div>
                <div class="list-meta">
                    <div class="list-title">
                        @if($employee->shift)
                            {{ $employee->shift->name }} ({{ \Carbon\Carbon::parse($employee->shift->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($employee->shift->end_time)->format('h:i A') }})
                        @else
                            Default (09:00 AM – 06:00 PM)
                        @endif
                    </div>
                    <div class="list-sub">Shift</div>
                </div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--surface-2);color:var(--text-secondary);"><i class="fas fa-building"></i></div>
                <div class="list-meta"><div class="list-title">{{ $employee->location->name ?? 'Not set' }}</div><div class="list-sub">Work Location</div></div>
            </div>
            <div class="list-item">
                <div class="list-icon" style="background:var(--critical-t);color:var(--critical-c);"><i class="fas fa-kit-medical"></i></div>
                <div class="list-meta">
                    <div class="list-title">{{ $employee->emergency_contact_name ?? 'Not set' }}{{ $employee->emergency_contact_phone ? ' — '.$employee->emergency_contact_phone : '' }}</div>
                    <div class="list-sub">Emergency Contact</div>
                </div>
            </div>
        </div>
    </div>
</div><br>

<!-- LOGOUT -->
<div class="section" style="padding-top:0;padding-bottom:8px;">
    <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Sign out?')">
        @csrf
        <button type="submit" class="app-btn ghost" style="border-color:rgba(208,59,59,.28);color:var(--critical-c);">
            <i class="fas fa-arrow-right-from-bracket"></i> Sign out
        </button>
    </form>
</div>

{{-- ══════════════════ EDIT PROFILE SHEET ══════════════════ --}}
<div class="sheet" id="editProfileSheet" role="dialog" aria-modal="true" aria-labelledby="editProfileTitle" hidden>
    <div class="sheet-backdrop" data-sheet-close></div>
    <div class="sheet-panel">
        <div class="sheet-head">
            <div>
                <div class="sheet-title" id="editProfileTitle">Edit Profile</div>
                <div class="sheet-sub">Employee ID, department and shift are managed by HR</div>
            </div>
            <button type="button" class="sheet-close" data-sheet-close aria-label="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="sheet-body">
            <form action="{{ route('employee.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($errors->profile->any())
                <div class="app-alert error">{{ $errors->profile->first() }}</div>
                @endif

                <div class="form-field">
                    <label class="app-label">Full Name</label>
                    <input type="text" name="name" class="app-input" value="{{ old('name', $employee->user->name) }}" placeholder="Your name" required>
                </div>
                <div class="form-field">
                    <label class="app-label">Phone Number</label>
                    <input type="tel" name="phone" class="app-input" value="{{ old('phone', $employee->phone) }}" placeholder="+91 9999999999">
                </div>
                <div class="form-field">
                    <label class="app-label">Address</label>
                    <textarea name="address" class="app-input app-textarea" placeholder="Your full address">{{ old('address', $employee->address) }}</textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-field">
                        <label class="app-label">Emergency Name</label>
                        <input type="text" name="emergency_contact_name" class="app-input" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}" placeholder="Contact name">
                    </div>
                    <div class="form-field">
                        <label class="app-label">Emergency Phone</label>
                        <input type="tel" name="emergency_contact_phone" class="app-input" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone) }}" placeholder="+91 9999999999">
                    </div>
                </div>
                <div class="form-field">
                    <label class="app-label">Profile Photo</label>
                    <input type="file" name="photo" id="photoInput" class="app-input" accept="image/*">
                    <img id="photoPreview" alt="" hidden
                         style="width:72px;height:72px;border-radius:50%;object-fit:cover;margin-top:10px;border:1px solid var(--border);">
                </div>

                <button type="submit" class="app-btn btn-blue"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════ CHANGE PASSWORD SHEET ══════════════════ --}}
<div class="sheet" id="changePasswordSheet" role="dialog" aria-modal="true" aria-labelledby="changePasswordTitle" hidden>
    <div class="sheet-backdrop" data-sheet-close></div>
    <div class="sheet-panel">
        <div class="sheet-head">
            <div>
                <div class="sheet-title" id="changePasswordTitle">Change Password</div>
                <div class="sheet-sub">Use at least 8 characters</div>
            </div>
            <button type="button" class="sheet-close" data-sheet-close aria-label="Close"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="sheet-body">
            <form action="{{ route('employee.profile.password') }}" method="POST">
                @csrf
                @if($errors->password->any())
                <div class="app-alert error">{{ $errors->password->first() }}</div>
                @endif

                <div class="form-field">
                    <label class="app-label">Current Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="current_password" class="app-input" autocomplete="current-password" required>
                        <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div class="form-field">
                    <label class="app-label">New Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="newPassword" class="app-input" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div class="form-field">
                    <label class="app-label">Confirm New Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="password_confirmation" id="confirmPassword" class="app-input" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                    <div id="pwMatch" style="font-size:11.5px;font-weight:600;margin-top:-8px;" hidden></div>
                </div>

                <button type="submit" class="app-btn btn-blue"><i class="fas fa-key"></i> Update Password</button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
  /* ---------------------------- sheet controller ---------------------------- */
  var openSheet = null;

  function open(id) {
    var sheet = document.getElementById(id);
    if (!sheet) return;
    sheet.hidden = false;
    document.body.style.overflow = 'hidden';
    // Next frame, so the slide-up transition has a starting state to animate from.
    requestAnimationFrame(function () { sheet.classList.add('is-open'); });
    openSheet = sheet;

    var first = sheet.querySelector('input:not([type=file]), textarea');
    if (first && window.innerWidth >= 560) first.focus();
  }

  function close() {
    if (!openSheet) return;
    var sheet = openSheet;
    openSheet = null;
    sheet.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(function () { sheet.hidden = true; }, 300);
  }

  document.querySelectorAll('[data-sheet-open]').forEach(function (btn) {
    btn.addEventListener('click', function () { open(btn.dataset.sheetOpen); });
  });
  document.querySelectorAll('[data-sheet-close]').forEach(function (el) {
    el.addEventListener('click', close);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') close();
  });

  // Deep link: /app/profile#password opens the change-password sheet directly
  if (location.hash === '#password') open('changePasswordSheet');

  /* ------------------------- password visibility eyes ------------------------ */
  document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentNode.querySelector('input');
      var show  = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = '<i class="fas fa-eye' + (show ? '-slash' : '') + '"></i>';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  /* --------------------- live confirm-password feedback ---------------------- */
  var pw      = document.getElementById('newPassword');
  var confirm = document.getElementById('confirmPassword');
  var hint    = document.getElementById('pwMatch');

  function checkMatch() {
    if (!confirm.value) { hint.hidden = true; return; }
    var ok = pw.value === confirm.value;
    hint.hidden = false;
    hint.textContent = ok ? '✓ Passwords match' : '✗ Passwords do not match';
    hint.style.color = ok ? 'var(--good-c)' : 'var(--critical-c)';
  }
  pw.addEventListener('input', checkMatch);
  confirm.addEventListener('input', checkMatch);

  /* ----------------------------- photo preview ------------------------------- */
  var photoInput   = document.getElementById('photoInput');
  var photoPreview = document.getElementById('photoPreview');
  photoInput.addEventListener('change', function () {
    var file = photoInput.files && photoInput.files[0];
    if (!file) { photoPreview.hidden = true; return; }
    photoPreview.src = URL.createObjectURL(file);
    photoPreview.hidden = false;
  });

  /* --------- reopen the sheet that failed validation after a redirect --------- */
  @if($errors->profile->any())
    open('editProfileSheet');
  @elseif($errors->password->any())
    open('changePasswordSheet');
  @endif
})();
</script>
@endpush
