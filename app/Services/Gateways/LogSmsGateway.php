<?php
namespace App\Services\Gateways;

use Illuminate\Support\Facades\Log;

/** Default no-op gateway: writes to the log so the flow works out-of-the-box without a paid SMS account. */
class LogSmsGateway implements SmsGatewayInterface {
    public function send(string $toPhone, string $message): bool {
        Log::channel('single')->info("[SMS -> {$toPhone}] {$message}");
        return true;
    }
}
