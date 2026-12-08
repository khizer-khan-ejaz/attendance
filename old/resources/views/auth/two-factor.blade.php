<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verification &mdash; Skyper Business Solutions</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{
  --surface-1:#fff;--page:#eef1f6;--text-primary:#0b1020;--text-secondary:#525a70;--muted:#8a91a6;
  --border:rgba(11,16,32,.10);--brand:#2a56d6;
  --brand-grad:linear-gradient(135deg,#1c3fae 0%,#2a56d6 45%,#2a9fd6 100%);
  --critical-t:rgba(208,59,59,.12);--critical-c:#b32b2b;
  --shadow-3:0 16px 40px rgba(16,24,40,.16),0 4px 10px rgba(16,24,40,.06);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:"Plus Jakarta Sans",system-ui,sans-serif;background:var(--page);color:var(--text-primary);
  min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased;}
.card{background:var(--surface-1);border:1px solid var(--border);border-radius:18px;
  padding:38px 34px;width:100%;max-width:400px;text-align:center;box-shadow:var(--shadow-3);}
.icon{width:58px;height:58px;border-radius:17px;background:var(--brand-grad);color:#fff;
  display:flex;align-items:center;justify-content:center;font-size:22px;margin:0 auto 18px;
  box-shadow:0 6px 16px rgba(42,86,214,.30);}
h1{font-size:21px;font-weight:800;letter-spacing:-.02em;margin-bottom:7px;}
p{font-size:13.5px;color:var(--text-secondary);margin-bottom:24px;line-height:1.55;}
input{width:100%;padding:14px;border:1px solid var(--border);border-radius:12px;background:var(--surface-1);
  font-family:inherit;font-size:23px;font-weight:700;text-align:center;letter-spacing:9px;
  font-variant-numeric:tabular-nums;color:inherit;transition:border-color .15s,box-shadow .15s;}
input:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(42,86,214,.14);}
button{width:100%;padding:13px;background:var(--brand-grad);color:#fff;border:0;border-radius:11px;
  font-family:inherit;font-size:14.5px;font-weight:700;cursor:pointer;margin-top:16px;
  box-shadow:0 3px 10px rgba(42,86,214,.30);transition:filter .15s,transform .15s;}
button:hover{filter:brightness(1.07);transform:translateY(-1px);}
.alert{background:var(--critical-t);border:1px solid rgba(208,59,59,.22);color:var(--critical-c);
  border-radius:10px;padding:11px 14px;font-size:13px;font-weight:600;margin-bottom:18px;}
a.back{display:block;margin-top:20px;font-size:12.5px;color:var(--muted);text-decoration:none;font-weight:600;}
a.back:hover{color:var(--brand);}
</style>
</head>
<body>
<div class="card">
  <div class="icon"><i class="fas fa-shield-halved"></i></div>
  <h1>Two-factor verification</h1>
  <p>Enter the 6-digit code sent to your registered mobile number.</p>
  @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('auth.2fa.verify') }}">
    @csrf
    <input type="text" name="code" maxlength="6" inputmode="numeric" placeholder="······" autofocus required>
    <button type="submit">Verify &rarr;</button>
  </form>
  <a href="{{ route('login') }}" class="back">&larr; Back to sign in</a>
</div>
</body>
</html>
