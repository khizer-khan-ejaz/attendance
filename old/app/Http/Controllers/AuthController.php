<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\Auth\LdapAuthenticator;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller {

    public function __construct(
        protected LdapAuthenticator $ldap,
        protected OtpService $otp,
    ) {}

    public function showLogin() {
        if (Auth::check()) {
            return redirect()->route(auth()->user()->homeRoute());
        }
        return view('auth.login');
    }

    /** Module 1 - Employee ID & Password login, with optional LDAP/AD bind and 2FA/OTP hand-off. */
    public function login(Request $request) {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required',
        ]);

        $user = User::findForLogin($request->login);

        if (!$user || !$user->canLogin()) {
            return back()->withErrors(['login' => 'Invalid credentials or inactive account.'])->withInput();
        }

        $authenticated = false;

        // Try LDAP/AD first if enabled for this deployment, else fall back to local password.
        // LDAP binds against the stored account email, not the typed Employee ID.
        if ($this->ldap->enabled() && $this->ldap->attempt($user->email, $request->password)) {
            $authenticated = true;
        } elseif (Hash::check($request->password, $user->password)) {
            $authenticated = true;
        }

        if (!$authenticated) {
            AuditService::log('login_failed');
            return back()->withErrors(['login' => 'Invalid credentials.'])->withInput();
        }

        if ($user->two_factor_enabled) {
            $request->session()->put('2fa_user_id', $user->id);
            $otp = $this->otp->generate($user, '2fa');
            $this->otp->send($user, $otp);
            return redirect()->route('auth.2fa.show');
        }

        Auth::login($user, $request->boolean('remember'));
        $this->markLoggedIn($request, $user);
        return redirect()->route($user->homeRoute());
    }

    public function showTwoFactor() {
        if (!session('2fa_user_id')) {
            return redirect()->route('login');
        }
        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request) {
        $request->validate(['code' => 'required|digits:6']);
        $user = User::find(session('2fa_user_id'));

        if (!$user || !$user->canLogin() || !$this->otp->verify($user, $request->code, '2fa')) {
            return back()->withErrors(['code' => 'Invalid or expired code.']);
        }

        session()->forget('2fa_user_id');
        Auth::login($user);
        $this->markLoggedIn($request, $user);
        return redirect()->route($user->homeRoute());
    }

    /** Module 1 - Mobile OTP Login (passwordless). */
    public function requestOtp(Request $request) {
        $request->validate(['login' => 'required|string']);
        $user = User::findForLogin($request->login);

        if ($user && $user->canLogin()) {
            $otp = $this->otp->generate($user, 'login');
            $this->otp->send($user, $otp);
        }

        // Always respond the same way so we don't leak which accounts exist.
        return back()->with('otp_sent', true)->with('otp_login', $request->login);
    }

    public function loginWithOtp(Request $request) {
        $request->validate(['login' => 'required|string', 'code' => 'required|digits:6']);
        $user = User::findForLogin($request->login);

        if (!$user || !$user->canLogin() || !$this->otp->verify($user, $request->code, 'login')) {
            return back()->withErrors(['code' => 'Invalid or expired OTP.'])->withInput();
        }

        Auth::login($user);
        $this->markLoggedIn($request, $user);
        return redirect()->route($user->homeRoute());
    }

    /** Module 1 - Google / Microsoft SSO (optional). Requires Socialite + client credentials in .env. */
    public function redirectToProvider(string $provider) {
        abort_unless(in_array($provider, ['google', 'microsoft']), 404);
        if (!class_exists(\Laravel\Socialite\Facades\Socialite::class)) {
            return back()->withErrors(['email' => 'Social login is not configured on this server.']);
        }
        return \Laravel\Socialite\Facades\Socialite::driver($provider === 'microsoft' ? 'microsoft' : 'google')->redirect();
    }

    public function handleProviderCallback(string $provider, Request $request) {
        abort_unless(in_array($provider, ['google', 'microsoft']), 404);
        if (!class_exists(\Laravel\Socialite\Facades\Socialite::class)) {
            return redirect()->route('login')->withErrors(['email' => 'Social login is not configured on this server.']);
        }

        $socialUser = \Laravel\Socialite\Facades\Socialite::driver($provider === 'microsoft' ? 'microsoft' : 'google')->user();
        $idColumn = $provider === 'microsoft' ? 'microsoft_id' : 'google_id';

        // The provider returns a real address, which now lives on the employee record.
        $user = User::whereHas('employee', fn($q) => $q->where('email', $socialUser->getEmail()))
            ->orWhere('email', $socialUser->getEmail())
            ->first();
        if (!$user) {
            return redirect()->route('login')->withErrors(['email' => 'No Skyper Attendance account found for this email. Ask your Admin to create one first.']);
        }

        if (!$user->canLogin()) {
            return redirect()->route('login')->withErrors(['email' => 'This account is inactive. Please contact your Administrator.']);
        }

        $user->update([$idColumn => $socialUser->getId()]);
        Auth::login($user);
        $this->markLoggedIn($request, $user);
        return redirect()->route($user->homeRoute());
    }

    public function logout(Request $request) {
        AuditService::log('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /* ─────────────── Forgot Password (OTP based) ─────────────── */

    public function showForgotPassword() {
        if (Auth::check()) return redirect()->route(auth()->user()->homeRoute());
        return view('auth.forgot-password');
    }

    /** Send a reset OTP to the account's email. */
    public function sendResetOtp(Request $request) {
        $request->validate(['login' => 'required|string']);
        $user = User::findForLogin($request->login);

        if ($user && $user->canLogin()) {
            $email = $user->routeNotificationForMail();
            if ($email) {
                $otp = $this->otp->generate($user, 'reset');
                try {
                    \Illuminate\Support\Facades\Mail::raw(
                        "Your Skyper Attendance password reset code is {$otp->code}. It is valid for 5 minutes. If you didn't request this, ignore this email.",
                        fn ($m) => $m->to($email)->subject('Skyper Attendance — Password Reset Code')
                    );
                } catch (\Throwable $e) {
                    // Mailer off/misconfigured — code still logged by OtpService fallback.
                }
                $this->otp->send($user, $otp); // logs the code for dev/demo
            }
        }

        // Always respond the same way so we don't reveal which accounts exist.
        return back()->with('reset_sent', true)->with('reset_login', $request->login);
    }

    public function resetPassword(Request $request) {
        $request->validate([
            'login'    => 'required|string',
            'code'     => 'required|digits:6',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::findForLogin($request->login);
        if (!$user || !$user->canLogin() || !$this->otp->verify($user, $request->code, 'reset')) {
            return back()->withErrors(['code' => 'Invalid or expired code.'])->withInput($request->only('login'));
        }

        $user->update(['password' => Hash::make($request->password)]);
        AuditService::log('password_reset', User::class, $user->id);

        return redirect()->route('login')->with('status', 'Password reset successfully. Please sign in with your new password.');
    }

    protected function markLoggedIn(Request $request, User $user): void {
        $user->update(['last_login_at' => now(), 'last_login_ip' => $request->ip()]);
        AuditService::log('login');
    }
}
