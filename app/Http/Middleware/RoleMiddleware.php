<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware {
    /**
     * Usage: ->middleware('role:admin,hr')  -- comma separated list, any match passes.
     */
    public function handle(Request $request, Closure $next, string $roles) {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $allowed = array_map('trim', explode(',', $roles));

        if (!in_array(auth()->user()->role, $allowed, true)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
