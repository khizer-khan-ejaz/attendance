<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Skyper Business Solutions &mdash; @yield('title', 'Portal')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('css/sky.css') }}?v={{ filemtime(public_path('css/sky.css')) }}">
  @include('shared.pwa-head')
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  @stack('styles')
</head>

<body>

  @php
  $user = auth()->user();
  $role = $user->role;
  $employee = $user->employee;
  $home = $role === 'admin' ? 'admin.dashboard' : ($role === 'hr' ? 'hr.dashboard' : 'manager.dashboard');

  // Pending approval count for the sidebar badge
  $pendingCount = 0;
  try {
  $scopeIds = in_array($role, ['admin','hr'])
  ? \App\Models\Employee::pluck('id')
  : \App\Models\Employee::where('manager_id', $employee?->id)->pluck('id');
  // Badge = requests still in the "pending" state only (matches the Approvals › Pending tab).
  $pendingCount =
  \App\Models\Leave::whereIn('employee_id',$scopeIds)->where('status','pending')->count()
  + \App\Models\WfhRequest::whereIn('employee_id',$scopeIds)->where('status','pending')->count()
  + \App\Models\OdRequest::whereIn('employee_id',$scopeIds)->where('status','pending')->count()
  + \App\Models\AttendanceCorrection::whereIn('employee_id',$scopeIds)->where('status','pending')->count();
  } catch (\Throwable $e) { $pendingCount = 0; }

  $empCount = 0;
  try { $empCount = \App\Models\Employee::where('status','active')->count(); } catch (\Throwable $e) {}

  // Pending system (asset) requests badge — admin only.
  $sysReqCount = 0;
  if ($role === 'admin') {
  try { $sysReqCount = \App\Models\AssetRequest::where('status','pending')->count(); } catch (\Throwable $e) {}
  }
  $genReqCount = 0;
  if ($role === 'admin') {
  try { $genReqCount = \App\Models\GeneralRequest::where('status','pending')->count(); } catch (\Throwable $e) {}
  }
  @endphp

  <div class="sky-shell">

    {{-- ══════════════════ HEADER ══════════════════ --}}
    <header class="sky-header">
      <button class="sky-hamburger" onclick="skyToggleSidebar()" aria-label="Menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 6h18M3 12h18M3 18h18"></path>
        </svg>
      </button>

      <div class="sky-logo">
        <img src="{{ asset('images/logo-transparent.png') }}" alt="Skyper Business Solutions" class="sky-logo-img">
        <!-- <span class="sky-tag">Skyper HR</span> -->
      </div>

      <label class="sky-search">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
          <circle cx="11" cy="11" r="7"></circle>
          <path d="M20 20l-4.3-4.3"></path>
        </svg>
        <input type="search" id="skySearch" placeholder="Search people, requests, reports…" autocomplete="off">
      </label>

      <div class="sky-spacer"></div>

      <div class="sky-status-pill">
        <span class="dot"></span>
        System online
      </div>

      @if($role === 'admin')
      <div id="notifWrap" style="position:relative;">
        <button type="button" class="sky-icon-btn" id="notifBtn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M18 8a6 6 0 1 0-12 0c0 6-3 7-3 7h18s-3-1-3-7"></path>
            <path d="M13.7 21a2 2 0 0 1-3.4 0"></path>
          </svg>
          <span class="count" id="notifCount" style="display:none;"></span>
        </button>
        <div id="notifPanel" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:360px;max-width:calc(100vw - 24px);background:var(--surface,#fff);border:1px solid var(--border,#e5e7eb);border-radius:12px;box-shadow:0 14px 40px rgba(0,0,0,.18);z-index:1000;overflow:hidden;">
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-bottom:1px solid var(--border,#e5e7eb);">
            <b style="font-size:14px;">Notifications</b>
            <a href="#" id="notifReadAll" style="font-size:12px;color:var(--brand);text-decoration:none;">Mark all read</a>
          </div>
          <div id="notifList" style="max-height:420px;overflow-y:auto;">
            <div style="padding:24px;text-align:center;color:var(--muted);font-size:13px;">Loading…</div>
          </div>
        </div>
      </div>
      @else
      <a href="{{ route($role.'.approvals') }}" class="sky-icon-btn" aria-label="Pending approvals">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M18 8a6 6 0 1 0-12 0c0 6-3 7-3 7h18s-3-1-3-7"></path>
          <path d="M13.7 21a2 2 0 0 1-3.4 0"></path>
        </svg>
        @if($pendingCount)<span class="count">{{ $pendingCount > 99 ? '99+' : $pendingCount }}</span>@endif
      </a>
      @endif

      <div class="sky-usermenu" id="skyUserMenu">
        <button type="button" class="sky-user" onclick="skyToggleUserMenu(event)" aria-haspopup="true" aria-expanded="false" id="skyUserBtn">
          <div class="sky-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
          <div class="sky-user-meta">
            <div class="sky-user-name">{{ $user->name }}</div>
            <div class="sky-user-role">{{ $role === 'hr' ? 'HR Manager' : $role }}</div>
          </div>
          <svg class="sky-user-caret" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M6 9l6 6 6-6"></path>
          </svg>
        </button>

        <div class="sky-dropdown" id="skyUserDropdown">
          <div class="sky-dd-head">
            <div class="sky-avatar lg">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
            <div class="sky-dd-head-text">
              <div class="sky-dd-name">{{ $user->name }}</div>
              <div class="sky-dd-mail">{{ $user->email }}</div>
              <span class="sky-dd-role">{{ $role === 'hr' ? 'HR Manager' : ucfirst($role) }}@if($employee?->employee_id) &middot; {{ $employee->employee_id }}@endif</span>
            </div>
          </div>

          <div class="sky-dd-sep"></div>

          <a href="{{ route($role.'.profile') }}" class="sky-dd-item {{ request()->routeIs('*.profile') ? 'active' : '' }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="12" cy="8" r="3.6"></circle>
              <path d="M4.5 20c0-3.6 3.4-5.6 7.5-5.6s7.5 2 7.5 5.6"></path>
            </svg>
            <span>My Profile</span>
          </a>
          <button type="button" class="sky-dd-item" onclick="skyCloseUserMenu(); skyOpenPasswordModal();">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="4" y="10" width="16" height="11" rx="2"></rect>
              <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
            </svg>
            <span>Change Password</span>
          </button>
          <!-- <a href="{{ route('employee.home') }}" class="sky-dd-item">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3.5 2"></path></svg>
          <span>My Attendance</span>
        </a> -->

          <div class="sky-dd-sep"></div>

          <button type="button" class="sky-dd-item danger" onclick="document.getElementById('logoutForm').submit()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"></path>
            </svg>
            <span>Sign out</span>
          </button>
        </div>
      </div>

      {{-- Posted by the "Sign out" item in the user dropdown above. --}}
      <form id="logoutForm" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
    </header>

    <div class="sky-body">
      <div class="sky-overlay" id="skyOverlay" onclick="skyCloseSidebar()"></div>

      {{-- ══════════════════ SIDEBAR ══════════════════ --}}
      <aside class="sky-sidebar" id="skySidebar">
        <nav>
          <div class="sky-sec">Overview</div>
          <a href="{{ route($home) }}" class="sky-nav {{ request()->routeIs('admin.dashboard','hr.dashboard','manager.dashboard') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="3" width="7" height="9" rx="1.5"></rect>
              <rect x="14" y="3" width="7" height="5" rx="1.5"></rect>
              <rect x="14" y="12" width="7" height="9" rx="1.5"></rect>
              <rect x="3" y="16" width="7" height="5" rx="1.5"></rect>
            </svg>
            <span>Dashboard</span>
          </a>

          <!-- <div class="sky-sec">Attendance</div> -->
          @if($role === 'admin')
          <a href="{{ route('admin.attendance.daily') }}" class="sky-nav {{ request()->routeIs('admin.attendance.daily') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="4" width="18" height="17" rx="2.5"></rect>
              <path d="M3 9h18M8 2v4M16 2v4"></path>
            </svg>
            <span>Daily Register</span>
          </a>
          <a href="{{ route('admin.attendance.mark') }}" class="sky-nav {{ request()->routeIs('admin.attendance.mark') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="4" width="18" height="17" rx="2.5"></rect>
              <path d="M3 9h18M8 2v4M16 2v4"></path>
              <path d="M9 15l2 2 4-4"></path>
            </svg>
            <span>Mark Absent / Leave</span>
          </a>
          <a href="{{ route('admin.attendance.monthly') }}" class="sky-nav {{ request()->routeIs('admin.attendance.monthly') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="4" width="18" height="17" rx="2.5"></rect>
              <path d="M3 9h18M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"></path>
            </svg>
            <span>Monthly Calendar</span>
          </a>
          <a href="{{ route($role.'.attendance.monthly-in-out') }}" class="sky-nav {{ request()->routeIs('*.attendance.monthly-in-out*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="4" width="18" height="17" rx="2.5"></rect>
              <path d="M3 9h18"></path>
              <circle cx="12" cy="15" r="3"></circle>
              <path d="M12 13.6V15l1 .8"></path>
            </svg>
            <span>Monthly Attendance Time</span>
          </a>
          <a href="{{ route('admin.leaves.index') }}" class="sky-nav {{ request()->routeIs('admin.leaves.*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M14 3H6a1.5 1.5 0 0 0-1.5 1.5v15A1.5 1.5 0 0 0 6 21h12a1.5 1.5 0 0 0 1.5-1.5V8z"></path>
              <path d="M14 3v5h5M9 13h6M9 17h4"></path>
            </svg>
            <span>Leave Records</span>
          </a>
          @endif
          <a href="{{ route('employee.home') }}" class="sky-nav">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="12" cy="12" r="9"></circle>
              <path d="M12 7v5l3.5 2"></path>
            </svg>
            <span>My Attendance</span>
          </a>

          <div class="sky-sec">Controls</div>
          @if($role === 'admin')
          <a href="{{ route('admin.asset-requests.index') }}" class="sky-nav {{ request()->routeIs('admin.asset-requests.*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
              <path d="M8 9h8M8 12h5"></path>
            </svg>
            <span>System Request</span>
            @if($sysReqCount)<span class="sky-nav-badge">{{ $sysReqCount }}</span>@endif          </a>
          <a href="{{ route('admin.general-requests.index') }}" class="sky-nav {{ request()->routeIs('admin.general-requests.*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="5" y="4" width="14" height="17" rx="2"></rect>
              <path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"></path>
            </svg>
            <span>General Request</span>
            @if($genReqCount)<span class="sky-nav-badge">{{ $genReqCount }}</span>@endif
          </a>
          @endif
          <a href="{{ route($role.'.approvals') }}" class="sky-nav {{ request()->routeIs('*.approvals') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M9 11l3 3 8-8"></path>
              <path d="M20 12v7a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19V5.5A1.5 1.5 0 0 1 5.5 4H14"></path>
            </svg>
            <span>Approvals</span>
            @if($pendingCount)<span class="sky-nav-badge">{{ $pendingCount }}</span>@endif
          </a>

          @if($role === 'admin')
          <!-- <div class="sky-sec">People</div> -->
          <a href="{{ route('admin.employees.index') }}" class="sky-nav {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <circle cx="9" cy="8" r="3.2"></circle>
              <path d="M3 20c0-3.2 2.7-5 6-5s6 1.8 6 5"></path>
              <path d="M16 5.5a3 3 0 0 1 0 5.6M18 20c0-2.4-.9-4-2.4-5"></path>
            </svg>
            <span>Employees</span>
            @if($empCount)<span class="sky-nav-badge neutral">{{ $empCount }}</span>@endif
          </a>

          <a href="{{ route('admin.attd-matrix.index') }}" class="sky-nav {{ request()->routeIs('admin.attd-matrix.*') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M12 3v6M12 15v6M3 12h6M15 12h6"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <span>Attd_Matrix Sync</span>
          </a>
          @endif

          <!-- <div class="sky-sec">Reporting</div> -->
          <a href="{{ route($role.'.reports') }}" class="sky-nav {{ request()->routeIs('*.reports') ? 'active' : '' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M4 20V9M10 20V4M16 20v-7M22 20H2"></path>
            </svg>
            <span>Report Library</span>
          </a>

          @if($role === 'admin')
          @php
          // Keep the group open on load whenever the current page is one of its items.
          $masterOpen = request()->routeIs(
          'admin.companies.*','admin.locations.*','admin.departments.*','admin.categories.*',
          'admin.designations.*','admin.shifts.*','admin.holidays.*','admin.leave-types.*',
          'admin.workflows.*','admin.announcements.*','admin.settings.*','admin.assets.*'
          );
          @endphp
          <details class="sky-group" @if($masterOpen) open @endif>
            <summary class="sky-nav sky-group-head">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3z"></path>
                <path d="M4 7v5c0 1.7 3.6 3 8 3s8-1.3 8-3V7M4 12v5c0 1.7 3.6 3 8 3s8-1.3 8-3v-5"></path>
              </svg>
              <span>Master Data</span>
              <svg class="sky-group-caret" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M6 9l6 6 6-6"></path>
              </svg>
            </summary>
            <div class="sky-group-body">
              <a href="{{ route('admin.companies.index') }}" class="sky-nav {{ request()->routeIs('admin.companies.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="4" y="3" width="16" height="18" rx="2"></rect>
                  <path d="M9 8h2M9 12h2M9 16h2M14 8h1M14 12h1M14 16h1"></path>
                </svg>
                <span>Companies</span>
              </a>
              <a href="{{ route('admin.locations.index') }}" class="sky-nav {{ request()->routeIs('admin.locations.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M12 21s7-6.4 7-11a7 7 0 1 0-14 0c0 4.6 7 11 7 11z"></path>
                  <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
                <span>Locations</span>
              </a>
              <a href="{{ route('admin.departments.index') }}" class="sky-nav {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="9" y="2" width="6" height="5" rx="1"></rect>
                  <rect x="2" y="16" width="6" height="5" rx="1"></rect>
                  <rect x="16" y="16" width="6" height="5" rx="1"></rect>
                  <path d="M12 7v5M5 16v-2h14v2"></path>
                </svg>
                <span>Departments</span>
              </a>
              <a href="{{ route('admin.categories.index') }}" class="sky-nav {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                  <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                  <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                  <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                </svg>
                <span>Categories</span>
              </a>
              <a href="{{ route('admin.designations.index') }}" class="sky-nav {{ request()->routeIs('admin.designations.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="3" y="7" width="18" height="13" rx="2"></rect>
                  <path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span>Designations</span>
              </a>
              <a href="{{ route('admin.shifts.index') }}" class="sky-nav {{ request()->routeIs('admin.shifts.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M12 7v5l3.5 2"></path>
                </svg>
                <span>Shifts</span>
              </a>
              <a href="{{ route('admin.holidays.index') }}" class="sky-nav {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M12 3v18M4 8c3-3 5-3 8 0s5 3 8 0"></path>
                </svg>
                <span>Holiday Calendar</span>
              </a>
              <a href="{{ route('admin.assets.index') }}" class="sky-nav {{ request()->routeIs('admin.assets.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="2" y="7" width="20" height="14" rx="2"></rect>
                  <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span>Assets</span>
              </a>
              <a href="{{ route('admin.leave-types.index') }}" class="sky-nav {{ request()->routeIs('admin.leave-types.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"></path>
                  <circle cx="12" cy="12" r="10"></circle>
                </svg>
                <span>Leave Policy</span>
              </a>
              <a href="{{ route('admin.workflows.index') }}" class="sky-nav {{ request()->routeIs('admin.workflows.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="3" y="3" width="6" height="5" rx="1"></rect>
                  <rect x="15" y="3" width="6" height="5" rx="1"></rect>
                  <rect x="9" y="16" width="6" height="5" rx="1"></rect>
                  <path d="M6 8v4h12V8M12 12v4"></path>
                </svg>
                <span>Approval Workflows</span>
              </a>
              <a href="{{ route('admin.announcements.index') }}" class="sky-nav {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1z"></path>
                  <path d="M16 9a4 4 0 0 1 0 6"></path>
                </svg>
                <span>Announcements</span>
              </a>
              <a href="{{ route('admin.settings.index') }}" class="sky-nav {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <circle cx="12" cy="12" r="3"></circle>
                  <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>Settings</span>
              </a>
              <a href="{{ route('admin.integrations.index') }}" class="sky-nav {{ request()->routeIs('admin.integrations.*') ? 'active' : '' }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M9 2v6M15 2v6M6 8h12v5a6 6 0 0 1-12 0zM12 19v3"></path>
                </svg>
                <span>Integrations</span>
              </a>
            </div>
          </details>
          @endif
        </nav>

      </aside>

      {{-- ══════════════════ MAIN ══════════════════ --}}
      <main class="sky-main">
        <div class="sky-pagehead">
          <div>
            <div class="sky-crumb">@yield('crumb', ucfirst($role).' Portal')</div>
            <h1 class="sky-title">@yield('title', 'Dashboard')</h1>
            <div class="sky-sub">@yield('subtitle', now()->format('l, d M Y'))</div>
          </div>
          @hasSection('actions')
          <div class="sky-pagehead-actions">@yield('actions')</div>
          @endif
        </div>

        @if(session('success'))
        <div class="alert alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
        @endif
        @if(session('error') || $errors->any())
        <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> {{ session('error') ?? $errors->first() }}</div>
        @endif

        @yield('content')
      </main>
    </div>
  </div>

  <script>
    function skyToggleSidebar() {
      document.getElementById('skySidebar').classList.toggle('open');
      document.getElementById('skyOverlay').classList.toggle('show');
    }

    function skyCloseSidebar() {
      document.getElementById('skySidebar').classList.remove('open');
      document.getElementById('skyOverlay').classList.remove('show');
    }

    // Header user dropdown (profile / logout)
    function skyToggleUserMenu(e) {
      e.stopPropagation();
      var menu = document.getElementById('skyUserMenu');
      var open = menu.classList.toggle('open');
      document.getElementById('skyUserBtn').setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function skyCloseUserMenu() {
      document.getElementById('skyUserMenu')?.classList.remove('open');
      document.getElementById('skyUserBtn')?.setAttribute('aria-expanded', 'false');
    }
    document.addEventListener('click', function(e) {
      if (!e.target.closest('#skyUserMenu')) skyCloseUserMenu();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') skyCloseUserMenu();
    });
    // Auto-dismiss flash messages
    setTimeout(function() {
      document.querySelectorAll('.alert').forEach(function(el) {
        el.style.transition = 'opacity .4s';
        el.style.opacity = '0';
        setTimeout(function() {
          el.remove();
        }, 400);
      });
    }, 5000);

    // Header search — filters the first table on the page
    document.getElementById('skySearch')?.addEventListener('input', function(e) {
      var q = e.target.value.toLowerCase();
      document.querySelectorAll('table.data-table tbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  </script>

  {{-- Change-password modal, openable from the header user menu on any page --}}
  @include('admin.partials.password-modal')

  {{-- Service worker registration + "Add to home screen" prompt --}}
  @include('shared.pwa-install')

  {{-- Searchable employee combobox (<x-emp-combo>) styles + behaviour --}}
  @include('components.emp-combo-assets')

  @if($role === 'admin')
  {{-- Header bell: polls every 10s for all notifications (chat, system/general requests,
       leave/WFH/OD/correction approvals). Updates the bell count + sidebar chat badge,
       lists them on click, and pops a toast (and a browser notification) for new ones. --}}
  <div id="chatToast" style="display:none;position:fixed;right:20px;bottom:20px;z-index:9999;max-width:340px;background:var(--surface,#fff);border:1px solid var(--border,#e5e7eb);border-left:4px solid #dc2626;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.15);padding:12px 14px;cursor:pointer;">
    <div style="font-weight:700;font-size:13px;margin-bottom:4px;"><i class="fas fa-bell" style="color:#dc2626;" id="chatToastIcon"></i> <span id="chatToastTitle">New notification</span></div>
    <div id="chatToastBody" style="font-size:12px;color:var(--text-secondary,#555);"></div>
  </div>
  <script>
  (function () {
    var feedUrl = @json(route('admin.notifications'));
    var readAllUrl = @json(route('admin.notifications.read-all'));
    var csrf = @json(csrf_token());
    var btn = document.getElementById('notifBtn'), panel = document.getElementById('notifPanel');
    var list = document.getElementById('notifList'), count = document.getElementById('notifCount');
    var toast = document.getElementById('chatToast'), target = null, hideT, first = true;
    var seenKey = 'skyNotifSeen', seen = {};
    try { seen = JSON.parse(localStorage.getItem(seenKey) || '{}') || {}; } catch (e) {}

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = panel.style.display === 'none';
      panel.style.display = open ? 'block' : 'none';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) check();
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('#notifWrap')) panel.style.display = 'none'; });
    document.getElementById('notifReadAll').addEventListener('click', function (e) {
      e.preventDefault();
      fetch(readAllUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, credentials: 'same-origin' }).then(check);
    });
    toast.addEventListener('click', function () { if (target) location.href = target; });
    if ('Notification' in window && Notification.permission === 'default') {
      document.addEventListener('click', function ask() { Notification.requestPermission(); document.removeEventListener('click', ask); });
    }

    function render(items) {
      if (!items.length) { list.innerHTML = '<div style="padding:24px;text-align:center;color:var(--muted);font-size:13px;">No notifications.</div>'; return; }
      list.innerHTML = items.map(function (i) {
        return '<a href="' + esc(i.url) + '" style="display:flex;gap:10px;padding:11px 14px;text-decoration:none;color:inherit;border-bottom:1px solid var(--border,#eee);' + (i.unread ? 'background:var(--brand-t,#eef4ff);' : '') + '">'
          + '<span style="flex:0 0 32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--surface-2,#f1f5f9);color:var(--brand);"><i class="fas ' + esc(i.icon) + '"></i></span>'
          + '<span style="flex:1;min-width:0;"><span style="display:block;font-size:13px;font-weight:' + (i.unread ? 700 : 500) + ';">' + esc(i.title) + '</span>'
          + '<span style="display:block;font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(i.body) + '</span>'
          + '<span style="display:block;font-size:11px;color:var(--muted);margin-top:2px;">' + esc(i.time) + '</span></span>'
          + (i.unread ? '<span style="flex:0 0 8px;height:8px;margin-top:6px;border-radius:50%;background:#dc2626;"></span>' : '')
          + '</a>';
      }).join('');
    }

    function check() {
      return fetch(feedUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          count.style.display = d.unread ? '' : 'none';
          count.textContent = d.unread > 99 ? '99+' : d.unread;
          render(d.items);

          // Toast only for unread items not seen before (skip the very first load's backlog).
          var fresh = d.items.filter(function (i) { return i.unread && !seen[i.key]; });
          d.items.forEach(function (i) { seen[i.key] = 1; });
          try { localStorage.setItem(seenKey, JSON.stringify(seen)); } catch (e) {}
          var wasFirst = first; first = false;
          var n = fresh[0];
          if (!n || (wasFirst && fresh.length > 3)) return;
          if (n.type === 'chat' && /\/admin\/asset-requests\/\d+$/.test(location.pathname)) return;  // already in a chat
          target = n.url;
          document.getElementById('chatToastIcon').className = 'fas ' + n.icon;
          document.getElementById('chatToastTitle').textContent = n.title;
          document.getElementById('chatToastBody').textContent = n.body;
          toast.style.display = 'block';
          clearTimeout(hideT); hideT = setTimeout(function () { toast.style.display = 'none'; }, 10000);
          if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
            var bn = new Notification(n.title, { body: n.body });
            bn.onclick = function () { window.focus(); location.href = n.url; };
          }
        }).catch(function () {});
    }
    check();
    setInterval(check, 10000);
  })();
  </script>
  @endif

  @stack('scripts')
</body>

</html>