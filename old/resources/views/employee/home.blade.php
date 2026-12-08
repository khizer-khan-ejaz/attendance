@extends('employee.layouts.app')
@section('content')

@php
    $shift      = $employee->shiftForDate(now());
    $firstName  = explode(' ', trim($employee->user->name))[0];
    $hour       = (int) now()->format('G');
    $greeting   = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
    $subtitle   = collect([$employee->designation, $employee->department])->filter()->implode(' · ');
    // A WFH day is closed the moment it is marked - there is no check-out to follow.
    $isWfhDay   = $attendance && $attendance->status === 'wfh';
    $donePunch  = $attendance && ($attendance->check_out || $isWfhDay);
    $onShift    = $attendance && $attendance->check_in && !$attendance->check_out && !$isWfhDay;
@endphp

{{-- ══════════════════ HEADER ══════════════════ --}}
<div class="app-header">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <span class="app-brand-chip"><img src="{{ asset('images/logo-transparent.png') }}" alt="Skyper Business Solutions"></span>
        <div id="perm-status" style="display:flex;gap:6px;">
            @if($faceCapture)
            <span id="perm-cam" class="perm-chip" title="Camera — tap to allow" style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;padding:5px 9px;border-radius:20px;cursor:pointer;background:#fff;color:#64748b;">
                <i class="fas fa-camera"></i> <span class="perm-lbl">…</span>
            </span>
            @endif
            <span id="perm-loc" class="perm-chip" title="Location — tap to allow" style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;padding:5px 9px;border-radius:20px;cursor:pointer;background:#fff;color:#64748b;">
                <i class="fas fa-location-dot"></i> <span class="perm-lbl">…</span>
            </span>
        </div>
    </div>
    <div class="hero-hello">{{ $greeting }}, {{ $firstName }}! <span class="hero-wave">👋</span></div>
    @if($subtitle)<div class="app-meta">{{ $subtitle }}</div>@endif

    <div class="hero-clock">
        <div class="hero-time" id="live-clock">{{ now()->format('h:i:s A') }}</div>
        <div class="hero-date">{{ now()->format('l, F j') }}</div>
    </div>
</div>

<div class="section">

    {{-- ══════════════════ MARK ATTENDANCE ══════════════════ --}}
    <div class="app-card">
        <div class="app-card-header">
            <div class="app-card-title"><i class="fas fa-fingerprint" style="color:var(--brand);font-size:13px;"></i> Mark Attendance</div>
            @unless($donePunch)
            <div class="status-pill" id="status-pill"><span class="status-dot"></span><span id="status-text">Getting location…</span></div>
            @endunless
        </div>


        @if($donePunch)
            <div class="app-card-body" style="text-align:center;">
                @if($isWfhDay)
                    <div class="done-mark wfh"><i class="fas fa-house-laptop"></i></div>
                    <div class="done-title">Working from home today</div>
                    <div class="done-sub">
                        Marked at {{ \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') }}
                        @if($attendance->working_hours) · {{ $attendance->working_hours }} credited @endif
                    </div>
                @else
                    <div class="done-mark"><i class="fas fa-circle-check"></i></div>
                    <div class="done-title">Day complete</div>
                    <div class="done-sub">
                        {{ \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') }}
                        &rarr; {{ \Carbon\Carbon::parse($attendance->check_out)->format('h:i A') }}
                        @if($attendance->working_hours) · {{ $attendance->working_hours }} worked @endif
                    </div>
                @endif
            </div>
        @else
            {{-- Live camera with face guide (only when face capture is enabled globally) --}}
            @if($faceCapture)
            <div class="cam-wrap">
                <video id="cam-video" autoplay playsinline muted></video>
                <canvas id="cam-canvas" style="display:none;"></canvas>
                <div class="cam-ring"></div>
                <div class="cam-hint" id="cam-hint">Position your face in the circle</div>
            </div>
            @endif

            {{-- Location --}}
            <div class="loc-row">
                <span class="loc-icon"><i class="fas fa-location-dot"></i></span>
                <div>
                    <div class="loc-lbl">Your location</div>
                    <div class="loc-val" id="loc-text">Waiting for GPS…</div>
                </div>
            </div><br>

            <div class="app-card-body" style="padding-top:0;display:flex;flex-direction:column;gap:10px;">
                @if($onShift)
                    <button class="app-btn btn-blue" id="checkout-btn" onclick="takeAttendance('checkout')" disabled>
                        <i class="fas fa-right-from-bracket"></i> Check Out
                    </button>
                    <div class="punch-note" style="text-align:center;margin:0;">
                        Checked in at {{ \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') }}
                    </div>
                @else
                    <button class="app-btn btn-blue" id="checkin-btn" onclick="takeAttendance('checkin')" disabled>
                        <i class="fas fa-right-to-bracket"></i> Check In
                    </button>
                    <button class="app-btn btn-violet" id="wfh-btn" onclick="takeAttendance('wfh')" disabled>
                        <i class="fas fa-house-laptop"></i> Mark WFH
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- ══════════════════ MONTH STATS ══════════════════ --}}
    <div class="stat-row">
        <div class="stat-tile"><div class="stat-val c-good">{{ $present }}</div><div class="stat-lbl">Present</div></div>
        <div class="stat-tile"><div class="stat-val c-critical">{{ $absent }}</div><div class="stat-lbl">Absent</div></div>
        <div class="stat-tile"><div class="stat-val c-warning">{{ $late }}</div><div class="stat-lbl">Late</div></div>
        <div class="stat-tile"><div class="stat-val c-brand3">{{ $leave }}</div><div class="stat-lbl">Leave</div></div>
    </div>

    {{-- Offline queue banner --}}
    <div class="offline-banner" id="offline-banner" style="display:none;">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 3v14M6 11l6 6 6-6M4 21h16"></path></svg>
        <span id="offline-text">1 punch queued offline — syncs when you reconnect</span>
    </div>

    {{-- ══════════════════ RECENT ACTIVITY ══════════════════ --}}
    <div class="app-card" style="margin-bottom:16px;">
        <div class="app-card-header">
            <div class="sec-label">Recent Activity</div>
            <a href="{{ route('employee.attendance.history') }}" class="sec-link">View All &rarr;</a>
        </div>
        @forelse($history as $att)
        @php [$bg,$fg] = $att->statusColors(); @endphp
        <div class="list-item">
            <div class="list-icon" style="background:{{ $bg }};color:{{ $fg }};"><i class="fas fa-{{ $att->statusIcon() }}" style="font-size:14px;"></i></div>
            <div class="list-meta">
                <div class="list-title">{{ $att->date->format('l, j M') }}</div>
                <div class="list-sub">
                    {{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '--' }}
                    &rarr;
                    {{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '--' }}
                </div>
            </div>
            <div class="act-right">
                <span class="chip chip-{{ $att->statusChip() }}">{{ $att->statusLabel() }}</span>
                @if($att->working_hours)<div class="act-hours">{{ $att->working_hours }}</div>@endif
            </div>
        </div>
        @empty
        <div class="empty-state"><i class="fas fa-calendar-day"></i>No attendance recorded yet.</div>
        @endforelse
    </div>
</div>

{{-- Permission prompt: shown when camera or location is blocked --}}
<div id="permModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:2000;align-items:flex-start;justify-content:center;padding:calc(env(safe-area-inset-top, 0px) + 24px) 20px 20px;">
    <div style="background:#fff;color:#0f172a;border-radius:16px;max-width:380px;width:100%;padding:22px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.35);">
        <div style="font-size:34px;margin-bottom:8px;">📷📍</div>
        <h3 style="margin:0 0 6px;font-size:17px;font-weight:800;">Allow Camera &amp; Location</h3>
        <p style="font-size:13px;color:#475569;line-height:1.5;margin:0 0 14px;">
            You need to allow <b id="permWhat">camera and location</b> access to mark attendance.
        </p>
        <button type="button" id="permAllow" style="width:100%;padding:12px;border:none;border-radius:10px;background:#2563eb;color:#fff;font-weight:700;font-size:14px;cursor:pointer;">
            Allow access
        </button>
        <div id="permHelp" style="display:none;font-size:12px;color:#64748b;line-height:1.6;margin-top:12px;text-align:left;background:#f1f5f9;border-radius:10px;padding:10px 12px;">
            {{-- Filled by JS with steps for the installed app vs the browser --}}
        </div>
        <button type="button" id="permClose" style="margin-top:12px;background:none;border:none;color:#64748b;font-size:12.5px;cursor:pointer;">Dismiss</button>
    </div>
</div>

@endsection

@push('scripts')
<script>
// ══════════════════ STATE ══════════════════
const officeLat      = @json($employee->office_lat ? (float) $employee->office_lat : null);
const officeLng      = @json($employee->office_lng ? (float) $employee->office_lng : null);
const geoRadius      = @json((int) ($employee->geo_radius ?? 200));
const geoRadiusCheck = @json((bool) ($employee->geo_radius_check ?? true));
const FACE_CAPTURE   = @json((bool) ($faceCapture ?? true));  // global admin setting: take face photo on punch
const checkinUrl     = @json(route('employee.attendance.checkin'));
const checkoutUrl    = @json(route('employee.attendance.checkout'));
const wfhUrl         = @json(route('employee.attendance.wfh'));
const QUEUE_KEY      = 'attendx_offline_queue';

let currentLat = null, currentLng = null, insideGeofence = false;
let camStream = null, camReady = false, punchType = 'office';
const PUNCH_DONE = @json($donePunch);   // day already complete -> no punch UI, no popup

// ══════════════════ LIVE CLOCK ══════════════════
setInterval(function(){
  const el = document.getElementById('live-clock');
  if (!el) return;
  const d = new Date();
  let h = d.getHours(), ap = h >= 12 ? 'PM' : 'AM';
  h = h % 12 || 12;
  el.textContent = String(h).padStart(2,'0') + ':' +
                   String(d.getMinutes()).padStart(2,'0') + ':' +
                   String(d.getSeconds()).padStart(2,'0') + ' ' + ap;
}, 1000);

// ══════════════════ CAMERA (required for punching) ══════════════════
async function startCamera(){
  // Face capture disabled for this employee -> no camera needed to punch.
  if (!FACE_CAPTURE) { camReady = true; refreshButtons(); return; }
  const v = document.getElementById('cam-video');
  if (!v) return;
  try {
    camStream = await navigator.mediaDevices.getUserMedia({ video:{ facingMode:'user' } });
    v.srcObject = camStream;
    camReady = true;
    setHint('Position your face in the circle', false);
  } catch(e){
    camReady = false;
    setHint('Camera blocked — allow camera access to punch', true);
  }
  refreshButtons();
}

function setHint(text, isError){
  const h = document.getElementById('cam-hint');
  if (!h) return;
  h.textContent = text;
  h.classList.toggle('err', !!isError);
}

/** Grab the current video frame as a base64 JPEG. */
function captureFrame(){
  const v = document.getElementById('cam-video');
  const c = document.getElementById('cam-canvas');
  if (!v || !c || !v.videoWidth) return null;
  c.width = v.videoWidth; c.height = v.videoHeight;
  c.getContext('2d').drawImage(v, 0, 0);
  return c.toDataURL('image/jpeg', 0.75);
}

// ══════════════════ GEOLOCATION ══════════════════
function haversine(lat1,lng1,lat2,lng2){
  const R=6371000, t=Math.PI/180;
  const dp=(lat2-lat1)*t, dl=(lng2-lng1)*t;
  const a=Math.sin(dp/2)**2 + Math.cos(lat1*t)*Math.cos(lat2*t)*Math.sin(dl/2)**2;
  return 2*R*Math.asin(Math.sqrt(a));
}

function setStatus(text, state){
  const pill = document.getElementById('status-pill');
  const txt  = document.getElementById('status-text');
  if (!pill || !txt) return;
  txt.textContent = text;
  pill.className = 'status-pill' + (state ? ' ' + state : '');
}

function updateLocation(){
  const loc = document.getElementById('loc-text');

  if (currentLat === null) {
    setStatus('Getting location…', '');
    if (loc) loc.textContent = 'Waiting for GPS…';
    refreshButtons();
    return;
  }
  if (officeLat === null || officeLng === null) {
    insideGeofence = true;
    setStatus('Location ready', 'ok');
    if (loc) loc.textContent = currentLat.toFixed(5) + ', ' + currentLng.toFixed(5) + ' · no office geofence set';
    refreshButtons();
    return;
  }

  console.log(setStatus);

  const d = Math.round(haversine(currentLat, currentLng, officeLat, officeLng));
  insideGeofence = d <= geoRadius;
  if (insideGeofence) {
    setStatus('Inside office', 'ok');
    if (loc) loc.textContent = d + ' m from office';
  } else {
    setStatus('Outside office', 'bad');
    if (loc) loc.textContent = d + ' m from office';
  }
  refreshButtons();
}

/** Paint one chip: green "On" / red "Off", always white background. */
function paintChip(id, ok){
  const el = document.getElementById(id);
  if (!el) return;
  el.style.background = '#fff';
  el.style.color = ok ? '#16a34a' : '#dc2626';
  el.querySelector('.perm-lbl').textContent = ok ? 'On' : 'Off';
}

/** Live chip state during the punch flow (based on active camera / GPS). */
function updatePermChips(){
  paintChip('perm-cam', camReady);
  paintChip('perm-loc', currentLat !== null);
}

/** Chip state without prompting — used when the day is already complete. */
async function paintChipsFromPermissions(){
  if (!navigator.permissions) { paintChip('perm-cam', camReady); paintChip('perm-loc', currentLat !== null); return; }
  try { const c = await navigator.permissions.query({ name:'camera' });      paintChip('perm-cam', c.state === 'granted'); c.onchange = paintChipsFromPermissions; } catch(e){ paintChip('perm-cam', camReady); }
  try { const g = await navigator.permissions.query({ name:'geolocation' }); paintChip('perm-loc', g.state === 'granted'); g.onchange = paintChipsFromPermissions; } catch(e){ paintChip('perm-loc', currentLat !== null); }
}

/** A punch needs GPS + camera; office check-in also needs the geofence. */
function refreshButtons(){
  updatePermChips();
  const gpsOk = currentLat !== null;
  const inBtn = document.getElementById('checkin-btn');
  const wfBtn = document.getElementById('wfh-btn');
  const outBtn = document.getElementById('checkout-btn');

  if (inBtn)  inBtn.disabled  = !gpsOk || !camReady || (geoRadiusCheck && officeLat !== null && !insideGeofence);
  if (wfBtn)  wfBtn.disabled  = !gpsOk || !camReady;
  if (outBtn) outBtn.disabled = !gpsOk || !camReady;

  // Close the permission modal the moment both are granted.
  if (camReady && currentLat !== null) {
    const m = document.getElementById('permModal');
    if (m) m.style.display = 'none';
  }
}

let geoWatchId = null;
function startLocation(){
  if (!navigator.geolocation) { setStatus('GPS unavailable', 'bad'); return; }
  if (geoWatchId !== null) navigator.geolocation.clearWatch(geoWatchId);
  // A one-shot request triggers the permission prompt promptly on open.
  navigator.geolocation.getCurrentPosition(
    function(pos){ currentLat = pos.coords.latitude; currentLng = pos.coords.longitude; updateLocation(); },
    function(){}, { enableHighAccuracy:true, maximumAge:10000, timeout:15000 }
  );
  geoWatchId = navigator.geolocation.watchPosition(
    function(pos){ currentLat = pos.coords.latitude; currentLng = pos.coords.longitude; updateLocation(); },
    function(){
      setStatus('Location blocked', 'bad');
      const loc = document.getElementById('loc-text');
      if (loc) loc.textContent = 'Tap here to allow location';
      refreshButtons();
    },
    { enableHighAccuracy:true, maximumAge:10000, timeout:15000 }
  );
}

// Re-request both camera and location. Safe to call repeatedly.
function requestPermissions(){
  if (!camReady) startCamera();
  if (currentLat === null) startLocation();
  setTimeout(updatePermModal, 1500);
}

// ── Permission modal ──────────────────────────────────────────────
let permDismissed = false;

function openPermModal(){
  if (permDismissed || PUNCH_DONE) return;   // no popup once the day is complete
  const m = document.getElementById('permModal');
  if (!m) return;
  const camBad = !camReady;
  const gpsBad = currentLat === null;
  if (!camBad && !gpsBad) { m.style.display = 'none'; return; }
  const what = document.getElementById('permWhat');
  if (what) what.textContent = (camBad && gpsBad) ? 'camera and location'
                              : (camBad ? 'camera' : 'location');
  m.style.display = 'flex';
}

function updatePermModal(){
  const m = document.getElementById('permModal');
  if (!m) return;
  if (camReady && currentLat !== null) { m.style.display = 'none'; return; } // both ok
  openPermModal();
}

document.addEventListener('DOMContentLoaded', function(){
  const allow = document.getElementById('permAllow');
  const close = document.getElementById('permClose');
  const help  = document.getElementById('permHelp');

  // Installed PWA runs in standalone mode (no address bar) -> different steps.
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches
                    || window.navigator.standalone === true;

  function fillHelp(){
    if (!help) return;
    if (isStandalone) {
      help.innerHTML =
        'Access was blocked, so enable it from your phone settings:' +
        '<ol style="margin:6px 0 0;padding-left:18px;">' +
          '<li>Long-press the <b>Skyper</b> app icon → <b>App info</b> (ⓘ)</li>' +
          '<li>Tap <b>Permissions</b></li>' +
          '<li>Set <b>Camera</b> and <b>Location</b> to <b>Allow</b></li>' +
          '<li>Turn on the phone\'s <b>Location/GPS</b></li>' +
          '<li>Reopen Skyper — it retries automatically</li>' +
        '</ol>';
    } else {
      help.innerHTML =
        'Access was blocked, so enable it manually:' +
        '<ol style="margin:6px 0 0;padding-left:18px;">' +
          '<li>Tap the <b>🔒 / ⓘ</b> icon next to the address bar</li>' +
          '<li>Open <b>Permissions</b> (or Site settings)</li>' +
          '<li>Set <b>Camera</b> and <b>Location</b> to <b>Allow</b></li>' +
          '<li>Turn on the phone\'s <b>Location/GPS</b></li>' +
        '</ol>';
    }
    help.style.display = 'block';
  }

  if (allow) allow.addEventListener('click', async function(){
    requestPermissions();
    // If already denied, the browser won't prompt — reveal manual steps.
    let denied = false;
    if (navigator.permissions) {
      try {
        const cam = await navigator.permissions.query({ name:'camera' });
        if (cam.state === 'denied') denied = true;
      } catch(e){}
    }
    if (denied || !camReady) fillHelp();
    setTimeout(updatePermModal, 1800);
  });
  if (close) close.addEventListener('click', function(){
    permDismissed = true;
    document.getElementById('permModal').style.display = 'none';
  });

  // Show the modal shortly after load if anything is still blocked.
  setTimeout(updatePermModal, 2000);
});

// If a permission was previously DENIED the browser won't re-prompt on its own;
// tell the user how to fix it and retry the moment they return to the tab.
async function checkPermissionStates(){
  if (!navigator.permissions) return;
  try {
    const cam = await navigator.permissions.query({ name:'camera' });
    if (cam.state === 'denied') setHint('Camera blocked — tap the 🔒/ⓘ in the address bar and allow Camera', true);
    cam.onchange = requestPermissions;
  } catch(e){}
  try {
    const geo = await navigator.permissions.query({ name:'geolocation' });
    geo.onchange = requestPermissions;
  } catch(e){}
}

// Tapping the location line re-tries the permission (helps after enabling in settings).
document.addEventListener('DOMContentLoaded', function(){
  const loc = document.getElementById('loc-text');
  if (loc) loc.style.cursor = 'pointer';
  document.getElementById('loc-text')?.addEventListener('click', requestPermissions);
  document.getElementById('cam-hint')?.addEventListener('click', requestPermissions);
  document.getElementById('perm-cam')?.addEventListener('click', function(){ PUNCH_DONE ? paintChipsFromPermissions() : requestPermissions(); });
  document.getElementById('perm-loc')?.addEventListener('click', function(){ PUNCH_DONE ? paintChipsFromPermissions() : requestPermissions(); });
});

// Auto-retry when the user comes back after changing site permissions.
// When the day is complete we only refresh the status chips (never prompt).
function onReturn(){ PUNCH_DONE ? paintChipsFromPermissions() : requestPermissions(); }
document.addEventListener('visibilitychange', function(){ if (!document.hidden) onReturn(); });
window.addEventListener('focus', onReturn);

// ══════════════════ OFFLINE QUEUE ══════════════════
function queueOffline(url, payload){
  const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
  const at = Date.now();
  // Stamp the real punch moment so it survives until the network returns; the
  // server records this instead of the (later) sync time. Online punches never
  // carry punched_at, so those keep using server time.
  const stamped = Object.assign({}, payload, { punched_at: new Date(at).toISOString() });
  q.push({ url:url, payload:stamped, at:at });
  localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
  renderQueueBanner();
}
function renderQueueBanner(){
  const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
  const b = document.getElementById('offline-banner');
  if (!b) return;
  if (q.length) {
    b.style.display = 'flex';
    document.getElementById('offline-text').textContent =
      q.length + ' punch' + (q.length > 1 ? 'es' : '') + ' queued offline — syncs when you reconnect';
  } else { b.style.display = 'none'; }
}
async function flushQueue(){
  const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
  if (!q.length) return;
  const left = [];
  for (const item of q) {
    try {
      const r = await fetch(item.url, {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
        body: JSON.stringify(item.payload)
      });
      if (!r.ok) left.push(item);
    } catch(e){ left.push(item); }
  }
  localStorage.setItem(QUEUE_KEY, JSON.stringify(left));
  renderQueueBanner();
  if (left.length < q.length) { showToast('Offline punches synced', 'success'); setTimeout(function(){ location.reload(); }, 1200); }
}
window.addEventListener('online', flushQueue);

document.addEventListener('DOMContentLoaded', function(){
  renderQueueBanner();
  flushQueue();
  if (PUNCH_DONE) {
    // Day complete: just show camera/location status, don't start them or prompt.
    paintChipsFromPermissions();
    return;
  }
  startCamera();
  startLocation();
  updateLocation();
  checkPermissionStates();
});

// ══════════════════ PUNCH ══════════════════
/** action: 'checkin' | 'checkout' | 'wfh'. 'wfh' closes the whole day in one step. */
async function takeAttendance(action){
  punchType = action === 'wfh' ? 'wfh' : 'office';

  if (currentLat === null) { showToast('Waiting for GPS…', 'error'); return; }
  if (FACE_CAPTURE && !camReady) { showToast('Allow camera access to punch', 'error'); return; }

  const photo = FACE_CAPTURE ? captureFrame() : null;
  if (FACE_CAPTURE && !photo) { showToast('Camera not ready yet — try again', 'error'); return; }

  // Geofence applies to office check-in only; WFH is exempt by definition.
  if (action === 'checkin' && geoRadiusCheck && officeLat !== null && !insideGeofence) {
    showToast('Move within ' + geoRadius + ' m of the office, or use Mark WFH', 'error');
    return;
  }

  const btnId = action === 'checkout' ? 'checkout-btn' : (action === 'wfh' ? 'wfh-btn' : 'checkin-btn');
  const btn   = document.getElementById(btnId);
  const orig  = btn.innerHTML;
  btn.innerHTML = '<span class="spinner"></span> Working…';
  btn.disabled = true;

  const url = action === 'checkin' ? checkinUrl : (action === 'wfh' ? wfhUrl : checkoutUrl);
  const payload = {
    latitude: currentLat, longitude: currentLng,
    photo: photo, check_in_type: punchType, source: 'mobile'
  };

  try {
    const res = await fetch(url, {
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
      showToast(data.message, 'success');
      setTimeout(function(){ location.reload(); }, 1400);
    } else {
      showToast(data.message, 'error');
      btn.innerHTML = orig; btn.disabled = false;
    }
  } catch(e){
    queueOffline(url, payload);
    showToast('Offline — punch saved, syncs automatically', 'error');
    btn.innerHTML = orig; btn.disabled = false;
  }
}
</script>
@endpush
