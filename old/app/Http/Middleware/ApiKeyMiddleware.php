<?php
namespace App\Http\Middleware;

use App\Models\IntegrationSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module 19/20 - Shared-secret auth for server-to-server integration endpoints.
 *
 * A third-party HR/payroll system pushing employee records has no user session,
 * so it authenticates with a static key in the `X-Api-Key` header instead of a
 * Sanctum bearer token. This mirrors BiometricSecretMiddleware, but with its own
 * key so the two integrations can be rotated independently.
 *
 * The key is read from integration_settings first (so it can be managed from the
 * admin UI) and falls back to the EMPLOYEE_API_KEY env value. If no key is
 * configured at all the endpoint is refused outright — it never runs unguarded.
 */
class ApiKeyMiddleware {
    public function handle(Request $request, Closure $next): Response {
        $expected = IntegrationSetting::get('employee_api')?->config['api_key']
            ?? env('EMPLOYEE_API_KEY');

        if (!$expected) {
            return response()->json([
                'success' => false,
                'message' => 'Employee API is not configured. Set EMPLOYEE_API_KEY in the environment.',
            ], 503);
        }

        // Accept the key from a dedicated header or a Bearer token, whichever the
        // caller finds easier to send. hash_equals keeps the compare constant-time.
        $given = $request->header('X-Api-Key') ?? $request->bearerToken() ?? '';

        if (!hash_equals($expected, $given)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or missing API key.',
            ], 401);
        }

        return $next($request);
    }
}
