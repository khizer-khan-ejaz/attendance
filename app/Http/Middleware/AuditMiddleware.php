<?php
namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;

/** Module 18: records every authenticated write request to the audit log. */
class AuditMiddleware {
    public function handle(Request $request, Closure $next) {
        $response = $next($request);

        if (auth()->check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            AuditService::log($request->method() . ' ' . $request->path());
        }

        return $response;
    }
}
