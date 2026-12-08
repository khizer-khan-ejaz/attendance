<?php
// bootstrap/app.php (Laravel 11 style)
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind Cloudflare / an HTTPS proxy: trust forwarded headers so Laravel
        // detects the original HTTPS request. Required for SESSION_SECURE_COOKIE=true
        // to work (otherwise the session cookie drops and login loops).
        $middleware->trustProxies(at: '*', headers:
            Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO |
            Request::HEADER_X_FORWARDED_AWS_ELB
        );

        $middleware->alias([
            'role'             => \App\Http\Middleware\RoleMiddleware::class,
            'audit'            => \App\Http\Middleware\AuditMiddleware::class,
            'biometric.secret' => \App\Http\Middleware\BiometricSecretMiddleware::class,
            'api.key'          => \App\Http\Middleware\ApiKeyMiddleware::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
        ]);

        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
