<?php
namespace App\Http\Middleware;

use App\Models\IntegrationSetting;
use Closure;
use Illuminate\Http\Request;

/** Module 3/19 - Protects the biometric device webhook with a shared secret header. */
class BiometricSecretMiddleware {
    public function handle(Request $request, Closure $next) {
        $expected = IntegrationSetting::get('biometric')?->config['webhook_secret'] ?? env('BIOMETRIC_WEBHOOK_SECRET');

        if ($expected && $request->header('X-Webhook-Secret') !== $expected) {
            abort(401, 'Invalid webhook secret.');
        }

        return $next($request);
    }
}
