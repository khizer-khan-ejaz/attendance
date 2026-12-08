<?php
namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/** Module 18 - Audit Trail */
class AuditService {
    public static function log(string $action, ?string $modelType = null, ?int $modelId = null, ?array $old = null, ?array $new = null): void {
        $request = request();
        $agent = $request?->userAgent() ?? '';

        AuditLog::create([
            'user_id'    => auth()->id(),
            'action'     => $action,
            'model_type' => $modelType,
            'model_id'   => $modelId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request?->ip(),
            'device'     => self::detectDevice($agent),
            'browser'    => self::detectBrowser($agent),
            'user_agent' => $agent,
        ]);
    }

    protected static function detectDevice(string $agent): string {
        if (preg_match('/mobile/i', $agent)) return 'Mobile';
        if (preg_match('/tablet/i', $agent)) return 'Tablet';
        return 'Desktop';
    }

    protected static function detectBrowser(string $agent): string {
        foreach (['Edg' => 'Edge', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $name) {
            if (str_contains($agent, $needle)) return $name;
        }
        return 'Unknown';
    }
}
