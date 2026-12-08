<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
@include('shared.pwa-head')
<title>Reset password Sign in &mdash;mdash; Skyper Business Solutions</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{
  --surface-1:#ffffff; --surface-2:#f4f6fa; --page:#eef1f6;
  --text-primary:#0b1020; --text-secondary:#525a70; --muted:#8a91a6;
  --grid:#e6e9f0; --border:rgba(11,16,32,.10);
  --brand:#2a56d6; --brand-c:#1c3fae; --teal:#1baf9e;
  --brand-grad:linear-gradient(135deg,#1c3fae 0%,#2a56d6 45%,#2a9fd6 100%);
  --sidebar-bg:#0f1730;
  --good:#0ca30c; --good-t:rgba(12,163,12,.11); --good-c:#0a7f0a;
  --critical:#d03b3b; --critical-t:rgba(208,59,59,.12); --critical-c:#b32b2b;
  --shadow-3:0 16px 40px rgba(16,24,40,.16), 0 4px 10px rgba(16,24,40,.06);
  --radius:14px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:"Plus Jakarta Sans",system-ui,sans-serif;background:var(--page);color:var(--text-primary);
  min-height:100vh;display:flex;-webkit-font-smoothing:antialiased;}
svg{display:block;}

/* ── LEFT BRAND PANEL ── */
.brand-panel{
  flex:1;background:var(--brand-grad);color:#fff;padding:52px 56px;
  display:flex;flex-direction:column;position:relative;overflow:hidden;
}
.brand-panel::before{content:'';position:absolute;right:-120px;top:-120px;width:420px;height:420px;border-radius:50%;background:rgba(255,255,255,.09);}
.brand-panel::after{content:'';position:absolute;left:-80px;bottom:-140px;width:340px;height:340px;border-radius:50%;background:rgba(255,255,255,.07);}
.brand-panel > *{position:relative;z-index:1;}
.brand-logo{display:flex;align-items:center;gap:12px;}
.brand-chip{display:inline-flex;align-items:center;background:#fff;border-radius:12px;
  padding:9px 13px;box-shadow:0 4px 14px rgba(0,0,0,.18);}
.brand-chip img{height:26px;width:auto;display:block;}
.brand-copy{margin-top:auto;}
.brand-copy h1{font-size:34px;font-weight:800;letter-spacing:-.03em;line-height:1.2;max-width:460px;}
.brand-copy p{font-size:15px;opacity:.9;margin-top:14px;max-width:430px;line-height:1.6;}
.brand-feats{display:flex;flex-wrap:wrap;gap:9px;margin-top:26px;}
.brand-feat{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.22);border-radius:20px;
  padding:6px 13px;font-size:12.5px;font-weight:600;}
.brand-foot{margin-top:34px;font-size:12.5px;opacity:.75;}

/* ── RIGHT FORM PANEL ── */
.form-panel{width:480px;flex:0 0 480px;background:var(--surface-1);padding:48px 52px;
  display:flex;flex-direction:column;justify-content:center;}
.form-head h2{font-size:25px;font-weight:800;letter-spacing:-.02em;}
.form-head p{font-size:13.5px;color:var(--text-secondary);margin-top:6px;}
.form-head{margin-bottom:26px;}
.field{margin-bottom:16px;}
label.lbl{display:block;font-size:10.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;
  color:var(--text-secondary);margin-bottom:6px;}
.input{width:100%;padding:11px 13px;border:1px solid var(--border);border-radius:10px;
  background:var(--surface-1);font-family:inherit;font-size:14px;color:inherit;transition:border-color .15s,box-shadow .15s;}
.input:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(42,86,214,.14);}
.row-between{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;}
.remember{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);cursor:pointer;}
.remember input{width:15px;height:15px;accent-color:var(--brand);cursor:pointer;}
.btn-submit{width:100%;padding:12px;background:var(--brand-grad);color:#fff;border:0;border-radius:10px;
  font-family:inherit;font-size:14.5px;font-weight:700;cursor:pointer;
  box-shadow:0 3px 10px rgba(42,86,214,.30);transition:filter .15s,transform .15s,box-shadow .15s;
  display:flex;align-items:center;justify-content:center;gap:8px;}
.btn-submit:hover{filter:brightness(1.07);transform:translateY(-1px);box-shadow:0 6px 18px rgba(42,86,214,.34);}
.alert{padding:11px 14px;border-radius:10px;font-size:13px;font-weight:600;margin-bottom:18px;
  display:flex;align-items:center;gap:9px;}
.alert-error{background:var(--critical-t);border:1px solid rgba(208,59,59,.22);color:var(--critical-c);}

@media(max-width:980px){
  body{flex-direction:column;}
  .brand-panel{flex:0 0 auto;padding:32px 26px;}
  .brand-copy h1{font-size:25px;}
  .brand-copy p,.brand-feats,.brand-foot{display:none;}
  .form-panel{width:100%;flex:1;padding:32px 24px;}
}
</style>
</head>
<body>

<div class="brand-panel">
  <div class="brand-logo">
    <span class="brand-chip"><img src="{{ asset('images/logo-transparent.png') }}" alt="Skyper Business Solutions"></span>
  </div>
  <div class="brand-copy">
    <h1>Attendance, leave and approvals in one place.</h1>
    <p>Geofenced punches, configurable multi-level approvals and payroll-ready reporting for the whole workforce.</p>
    <div class="brand-feats">
      <span class="brand-feat">GPS &amp; face punch</span>
      <span class="brand-feat">Leave &amp; WFH</span>
      <span class="brand-feat">Shift management</span>
      <span class="brand-feat">Payroll export</span>
    </div>
    <div class="brand-foot">Skyper Business Solutions &middot; Workforce Management</div>
  </div>
</div>


<div class="form-panel">
  <div class="form-head">
    <h2>Reset password</h2>
    <p>We’ll email a 6-digit code to the address on your account.</p>
  </div>

  @if($errors->any())
  <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
  @endif

  @if(session('reset_sent'))
    {{-- Step 2: enter code + new password --}}
    <div class="alert" style="background:var(--good-t);border:1px solid rgba(12,163,12,.22);color:var(--good-c);">
      <i class="fas fa-envelope-circle-check"></i> If the account exists, a reset code has been sent to its email.
    </div>
    <form method="POST" action="{{ route('password.reset') }}">
      @csrf
      <input type="hidden" name="login" value="{{ session('reset_login', old('login')) }}">
      <div class="field">
        <label class="lbl">Verification code</label>
        <input type="text" name="code" class="input" placeholder="6-digit code" inputmode="numeric" autocomplete="one-time-code" required autofocus>
      </div>
      <div class="field">
        <label class="lbl">New password</label>
        <input type="password" name="password" class="input" placeholder="At least 6 characters" autocomplete="new-password" required>
      </div>
      <div class="field">
        <label class="lbl">Confirm new password</label>
        <input type="password" name="password_confirmation" class="input" placeholder="Re-enter password" autocomplete="new-password" required>
      </div>
      <button type="submit" class="btn-submit">Reset password <i class="fas fa-arrow-right" style="font-size:12px;"></i></button>
    </form>
    <div class="row-between" style="margin-top:18px;justify-content:center;">
      <form method="POST" action="{{ route('password.otp') }}" style="display:inline;">
        @csrf
        <input type="hidden" name="login" value="{{ session('reset_login') }}">
        <button type="submit" style="background:none;border:0;color:var(--brand);font-size:13px;font-weight:600;cursor:pointer;">Resend code</button>
      </form>
    </div>
  @else
    {{-- Step 1: enter Employee ID --}}
    <form method="POST" action="{{ route('password.otp') }}">
      @csrf
      <div class="field">
        <label class="lbl">Employee ID</label>
        <input type="text" name="login" class="input" placeholder="EMP001" value="{{ old('login') }}" autocomplete="username" required autofocus>
      </div>
      <button type="submit" class="btn-submit">Send reset code <i class="fas fa-paper-plane" style="font-size:12px;"></i></button>
    </form>
  @endif

  <div class="row-between" style="margin-top:22px;justify-content:center;">
    <a href="{{ route('login') }}" style="font-size:13px;color:var(--text-secondary);text-decoration:none;"><i class="fas fa-arrow-left" style="font-size:11px;"></i> Back to sign in</a>
  </div>
</div>

@include('shared.pwa-install')

</body>
</html>
