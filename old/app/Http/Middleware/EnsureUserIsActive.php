<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of a user whose account - or whose employee record - was
 * deactivated after they signed in.
 */
class EnsureUserIsActive {

    public function handle(Request $request, Closure $next): Response {
        $user = Auth::user();

        if ($user && !$user->canLogin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Your account is inactive.');
            }

            return redirect()->route('login')
                ->withErrors(['login' => 'Your account is inactive. Please contact your Administrator.']);
        }

        return $next($request);
    }
}
