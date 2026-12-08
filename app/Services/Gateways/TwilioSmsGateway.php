<?php
namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;

/**
 * Example live adapter. Enable via integration_settings (key=sms_gateway, config: sid/token/from)
 * or SMS_GATEWAY_* .env values. Swap the HTTP call below for your actual provider (Twilio/MSG91/etc).
 */
class TwilioSmsGateway implements SmsGatewayInterface {
    public function __construct(
        protected string $accountSid,
        protected string $authToken,
        protected string $fromNumber,
    ) {}

    public function send(string $toPhone, string $message): bool {
        $response = Http::withBasicAuth($this->accountSid, $this->authToken)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                'To'   => $toPhone,
                'From' => $this->fromNumber,
                'Body' => $message,
            ]);

        return $response->successful();
    }
}
