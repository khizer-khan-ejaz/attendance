{{--
  PWA install prompt — include just before </body> on pages that carry
  shared/pwa-head. Registers the service worker, then offers a bottom sheet:

    • Chrome/Edge/Android  → captures 'beforeinstallprompt' and calls prompt()
    • iOS Safari           → no such event exists, so we show the manual
                             "Share → Add to Home Screen" steps instead
    • Already installed    → nothing renders (display-mode: standalone)

  Dismissals are remembered for 7 days so the banner is not nagging.
  Any element with [data-pwa-install] elsewhere in the page acts as a
  manual trigger and is hidden when installation is unavailable.
--}}
<div id="pwaInstall" class="pwa-install" role="dialog" aria-label="Install Skyper" hidden>
  <img src="{{ asset('images/icon-192.png') }}" alt="" class="pwa-install__icon">
  <div class="pwa-install__body">
    <strong class="pwa-install__title">Install Skyper</strong>
    <span class="pwa-install__text" id="pwaInstallText">Add it to your home screen for one-tap punch in and offline access.</span>
    <ol class="pwa-install__steps" id="pwaInstallSteps" hidden>
      <li>Tap the <i class="fas fa-arrow-up-from-bracket"></i> <b>Share</b> button in the Safari toolbar.</li>
      <li>Scroll down and choose <b>Add to Home Screen</b>.</li>
      <li>Tap <b>Add</b> — Skyper appears with your other apps.</li>
    </ol>
  </div>
  <div class="pwa-install__actions">
    <button type="button" class="pwa-install__btn" id="pwaInstallBtn">Install</button>
    <button type="button" class="pwa-install__close" id="pwaInstallClose" aria-label="Not now">Not now</button>
  </div>
</div>

<style>
.pwa-install{
  position:fixed; left:12px; right:12px; bottom:12px; z-index:9999;
  display:flex; gap:12px; align-items:flex-start;
  padding:14px; border-radius:16px;
  background:#fff; color:#0b1020;
  border:1px solid rgba(11,16,32,.10);
  box-shadow:0 16px 40px rgba(16,24,40,.22), 0 4px 10px rgba(16,24,40,.08);
  font-family:"Plus Jakarta Sans",system-ui,sans-serif;
  transform:translateY(140%); transition:transform .32s cubic-bezier(.22,1,.36,1);
}
/* Sits above the employee bottom nav when that layout is in use. */
body:has(.bottom-nav) .pwa-install{ bottom:calc(68px + env(safe-area-inset-bottom,0px)); }
.pwa-install[hidden]{ display:none; }
.pwa-install.is-open{ transform:translateY(0); }
.pwa-install__icon{ width:44px; height:44px; border-radius:11px; flex:none; border:1px solid rgba(11,16,32,.08); }
.pwa-install__body{ flex:1; min-width:0; display:flex; flex-direction:column; gap:3px; }
.pwa-install__title{ font-size:14.5px; font-weight:700; }
.pwa-install__text{ font-size:12.5px; line-height:1.45; color:#525a70; }
.pwa-install__steps{ margin:6px 0 0; padding-left:18px; font-size:12.5px; line-height:1.7; color:#525a70; }
.pwa-install__steps[hidden]{ display:none; }
.pwa-install__steps b{ color:#0b1020; }
.pwa-install__actions{ display:flex; flex-direction:column; gap:6px; flex:none; align-items:stretch; }
.pwa-install__btn{
  border:0; cursor:pointer; padding:9px 16px; border-radius:10px;
  background:linear-gradient(135deg,#1c3fae 0%,#2a56d6 100%); color:#fff;
  font:600 13px/1 "Plus Jakarta Sans",system-ui,sans-serif;
}
.pwa-install__btn[hidden]{ display:none; }
.pwa-install__close{
  border:0; background:none; cursor:pointer; padding:4px 6px;
  color:#8a91a6; font:500 12px/1 "Plus Jakarta Sans",system-ui,sans-serif;
}
@media (min-width:560px){ .pwa-install{ left:auto; right:20px; max-width:420px; } }
</style>

<script>
(function () {
  var SW_URL      = @json(asset('service-worker.js'));
  var SNOOZE_KEY  = 'pwa-install-snoozed-until';
  var SNOOZE_DAYS = 7;

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(SW_URL).catch(function () {});
    });
  }

  var banner   = document.getElementById('pwaInstall');
  var btn      = document.getElementById('pwaInstallBtn');
  var closeBtn = document.getElementById('pwaInstallClose');
  var textEl   = document.getElementById('pwaInstallText');
  var stepsEl  = document.getElementById('pwaInstallSteps');
  if (!banner) return;

  var deferredPrompt = null;

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
  }

  function isIos() {
    // iPadOS 13+ reports as Mac, so also check for a touch-capable "Mac".
    return /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  }

  function isSnoozed() {
    try {
      var until = parseInt(localStorage.getItem(SNOOZE_KEY) || '0', 10);
      return until > Date.now();
    } catch (e) { return false; }
  }

  function snooze() {
    try {
      localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_DAYS * 864e5));
    } catch (e) {}
  }

  function show(iosMode) {
    if (isStandalone() || isSnoozed()) return;
    if (iosMode) {
      btn.hidden = true;
      stepsEl.hidden = false;
      textEl.textContent = 'Add it to your home screen in three taps:';
    }
    banner.hidden = false;
    // Next frame, so the slide-up transition actually runs.
    requestAnimationFrame(function () { banner.classList.add('is-open'); });
  }

  function hide() {
    banner.classList.remove('is-open');
    setTimeout(function () { banner.hidden = true; }, 320);
  }

  // Manual triggers anywhere in the page (e.g. a "Install app" row in More).
  var triggers = document.querySelectorAll('[data-pwa-install]');
  Array.prototype.forEach.call(triggers, function (el) {
    if (isStandalone()) { el.hidden = true; return; }
    el.addEventListener('click', function (e) {
      e.preventDefault();
      install();
    });
  });

  function install() {
    if (deferredPrompt) {
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function (choice) {
        if (choice.outcome === 'accepted') hide();
        deferredPrompt = null;
      });
      return;
    }
    // No captured event (iOS, or Chrome has not fired it yet) — show the sheet.
    try { localStorage.removeItem(SNOOZE_KEY); } catch (e) {}
    show(isIos());
  }
  window.skyPwaInstall = install;

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();          // suppress Chrome's own mini-infobar
    deferredPrompt = e;
    show(false);
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    snooze();
    hide();
  });

  btn.addEventListener('click', install);
  closeBtn.addEventListener('click', function () { snooze(); hide(); });

  // iOS never fires beforeinstallprompt, so offer the manual route directly.
  if (isIos() && !isStandalone()) {
    setTimeout(function () { show(true); }, 1500);
  }
})();
</script>
