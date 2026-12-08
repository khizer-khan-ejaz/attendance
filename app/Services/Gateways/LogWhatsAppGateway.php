<?php
namespace App\Services\Gateways;

use Illuminate\Support\Facades\Log;

class LogWhatsAppGateway implements WhatsAppGatewayInterface {
    public function send(string $toPhone, string $message): bool {
        Log::channel('single')->info("[WhatsApp -> {$toPhone}] {$message}");
        return true;
    }
}
