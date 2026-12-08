<?php
namespace App\Services\Gateways;

interface SmsGatewayInterface {
    public function send(string $toPhone, string $message): bool;
}
