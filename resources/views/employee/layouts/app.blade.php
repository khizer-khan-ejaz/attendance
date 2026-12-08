<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('shared.pwa-head')
<title>Skyper Business Solutions</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/sky-app.css') }}?v={{ filemtime(public_path('css/sky-app.css')) }}">
@stack('styles')
</head>
<body>

@yield('content')

{{-- ══════════════════ BOTTOM NAV ══════════════════ --}}
<nav class="bottom-nav">
  <a href="{{ route('employee.home') }}" class="nav-item {{ request()->routeIs('employee.home') ? 'active' : '' }}">
    <i class="fas fa-house"></i><span>Home</span>
  </a>
  <a href="{{ route('employee.attendance.history') }}" class="nav-item {{ request()->routeIs('employee.attendance.history') ? 'active' : '' }}">
    <i class="fas fa-calendar-check"></i><span>History</span>
  </a>
  <a href="{{ route('employee.assets') }}" class="nav-item {{ request()->routeIs('employee.assets*') ? 'active' : '' }}">
    <i class="fas fa-box"></i><span>Assets</span>
  </a>
  <a href="{{ route('employee.more') }}" class="nav-item {{ request()->routeIs('employee.more','employee.leaves*','employee.wfh','employee.od','employee.corrections','employee.general-requests*') ? 'active' : '' }}">
    <i class="fas fa-layer-group"></i><span>Requests</span>
  </a>
  <a href="{{ route('employee.profile') }}" class="nav-item {{ request()->routeIs('employee.profile') ? 'active' : '' }}">
    <i class="fas fa-circle-user"></i><span>Profile</span>
  </a>
</nav>

<script>
function showToast(msg, type){
  document.querySelectorAll('.toast').forEach(function(t){ t.remove(); });
  var el = document.createElement('div');
  el.className = 'toast ' + (type || '');
  el.textContent = msg;
  document.body.appendChild(el);
  setTimeout(function(){
    el.style.transition = 'opacity .35s';
    el.style.opacity = '0';
    setTimeout(function(){ el.remove(); }, 350);
  }, 3200);
}

@if(session('success')) showToast(@json(session('success')), 'success'); @endif
@if(session('error'))   showToast(@json(session('error')), 'error'); @endif
</script>

{{-- Service worker registration + "Add to home screen" prompt --}}
@include('shared.pwa-install')

@stack('scripts')
</body>
</html>
