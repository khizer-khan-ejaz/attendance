<?php
namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;

/** Example live adapter for the WhatsApp Cloud API. Needs WHATSAPP_TOKEN / WHATSAPP_PHONE_ID configured. */
class MetaWhatsAppGateway implements WhatsAppGatewayInterface {
    public function __construct(protected string $accessToken, protected string $phoneNumberId) {}

    public function send(string $toPhone, string $message): bool {
        $response = Http::withToken($this->accessToken)
            ->post("https://graph.facebook.com/v19.0/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $toPhone,
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

        return $response->successful();
    }
}
