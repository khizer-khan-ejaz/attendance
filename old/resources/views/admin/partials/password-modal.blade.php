{{--
    Change-password modal for the desktop portal.

    Lives in the layout, so the header user menu can open it from any admin /
    HR / manager page. Posts to the role-scoped profile.password route and
    reopens itself automatically when validation fails.
--}}
@php $pwRole = auth()->user()->role; @endphp

<div class="sky-modal" id="pwModal" hidden>
  <div class="sky-modal-backdrop" data-modal-close></div>

  <div class="sky-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pwModalTitle">
    <div class="sky-modal-head">
      <div class="sky-modal-icon"><i class="fas fa-lock"></i></div>
      <div>
        <div class="sky-modal-title" id="pwModalTitle">Change Password</div>
        <div class="sky-modal-sub">Use at least 8 characters</div>
      </div>
      <button type="button" class="sky-modal-close" data-modal-close aria-label="Close"><i class="fas fa-xmark"></i></button>
    </div>

    <form action="{{ route($pwRole.'.profile.password') }}" method="POST">
      @csrf
      <div class="sky-modal-body">
        @if($errors->password->any())
        <div class="alert alert-error" style="margin-bottom:16px;">
          <ul style="margin:0;padding-left:18px;">
            @foreach($errors->password->all() as $e)<li>{{ $e }}</li>@endforeach
          </ul>
        </div>
        @endif

        <div class="form-group" style="margin-bottom:14px;">
          <label class="form-label">Current Password *</label>
          <div class="pw-field">
            <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
            <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:14px;">
          <label class="form-label">New Password *</label>
          <div class="pw-field">
            <input type="password" name="password" id="pwNew" class="form-control" autocomplete="new-password" minlength="8" required>
            <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm New Password *</label>
          <div class="pw-field">
            <input type="password" name="password_confirmation" id="pwConfirm" class="form-control" autocomplete="new-password" minlength="8" required>
            <button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><i class="fas fa-eye"></i></button>
          </div>
          <div id="pwMatch" class="pw-match" hidden></div>
        </div>
      </div>

      <div class="sky-modal-foot">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var modal = document.getElementById('pwModal');
  var lastFocus = null;

  window.skyOpenPasswordModal = function () {
    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    // Next frame, so the fade/slide transition has a starting state to animate from.
    requestAnimationFrame(function () { modal.classList.add('is-open'); });
    if (window.innerWidth >= 560) modal.querySelector('input')?.focus();
  };

  window.skyClosePasswordModal = function () {
    if (modal.hidden) return;
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(function () { modal.hidden = true; }, 220);
    lastFocus?.focus();
  };

  modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
    el.addEventListener('click', window.skyClosePasswordModal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') window.skyClosePasswordModal();
  });

  // Password visibility eyes
  modal.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      var show  = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  // Live confirmation feedback
  var pw = document.getElementById('pwNew');
  var cf = document.getElementById('pwConfirm');
  var out = document.getElementById('pwMatch');
  function check() {
    if (!cf.value) { out.hidden = true; return; }
    var ok = pw.value === cf.value;
    out.hidden = false;
    out.textContent = ok ? 'Passwords match' : 'Passwords do not match';
    out.className = 'pw-match ' + (ok ? 'ok' : 'bad');
  }
  pw.addEventListener('input', check);
  cf.addEventListener('input', check);

  @if($errors->password->any())
  // Validation failed on the last submit — bring the user straight back here.
  window.skyOpenPasswordModal();
  @endif

  // Deep link, e.g. the header menu item on a page other than the profile page.
  if (location.hash === '#password') window.skyOpenPasswordModal();
})();
</script>
