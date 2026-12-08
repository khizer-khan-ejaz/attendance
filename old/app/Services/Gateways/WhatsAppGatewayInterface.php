<?php
namespace App\Services\Gateways;

interface WhatsAppGatewayInterface {
    public function send(string $toPhone, string $message): bool;
}
