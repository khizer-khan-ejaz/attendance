<?php
namespace App\Providers;

use App\Services\Integrations\AttdMatrixClient;
use App\Models\IntegrationSetting;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Constructor takes a config array, so it can't be autowired.
        $this->app->singleton(AttdMatrixClient::class, fn () => AttdMatrixClient::make());
    }

    public function boot(): void
    {
        // Use our custom pagination blade
        Paginator::defaultView('vendor.pagination.default');
        Paginator::defaultSimpleView('vendor.pagination.simple-default');

        $this->applyMailSettings();
    }

    /**
     * Mail credentials are managed from Admin > Integrations. When the row is
     * enabled it overrides the .env mailer; when it is disabled (or missing, or
     * has no host) all outgoing mail is discarded so nothing leaves the server.
     */
    private function applyMailSettings(): void
    {
        try {
            if (!Schema::hasTable('integration_settings')) return;
            $setting = IntegrationSetting::get('mail');
        } catch (\Throwable $e) {
            return; // DB not reachable yet (first boot, migrations, etc.)
        }

        $c = $setting->config ?? [];

        // Integration off / not configured -> route mail to the array transport,
        // which captures messages in memory and delivers nothing.
        if (!$setting || !$setting->is_enabled || empty($c['host'])) {
            config(['mail.default' => 'array']);
            return;
        }

        config([
            'mail.default'                     => 'smtp',
            'mail.mailers.smtp.transport'      => 'smtp',
            'mail.mailers.smtp.host'           => $c['host'],
            'mail.mailers.smtp.port'           => (int) ($c['port'] ?: 587),
            'mail.mailers.smtp.encryption'     => $c['encryption'] ?: 'tls',
            'mail.mailers.smtp.username'       => $c['username'] ?: null,
            'mail.mailers.smtp.password'       => $c['password'] ?: null,
            'mail.from.address'                => $c['from_address'] ?: $c['username'],
            'mail.from.name'                   => $c['from_name'] ?: config('app.name'),
        ]);

        $this->applyGlobalCc($c['cc'] ?? null);
    }

    /**
     * Add a standing Cc to every outgoing message. Accepts one address or a
     * comma/semicolon separated list; invalid entries are ignored. Skips any
     * address already present as a To/Cc so a deliberate per-message Cc wins.
     */
    private function applyGlobalCc(?string $cc): void
    {
        $addresses = array_filter(
            array_map('trim', preg_split('/[,;]+/', (string) $cc)),
            fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL)
        );

        if (empty($addresses)) return;

        Event::listen(function (MessageSending $event) use ($addresses) {
            $message = $event->message; // Symfony\Component\Mime\Email
            $existing = array_map(
                fn ($addr) => strtolower($addr->getAddress()),
                array_merge($message->getTo(), $message->getCc())
            );

            foreach ($addresses as $address) {
                if (!in_array(strtolower($address), $existing, true)) {
                    $message->addCc($address);
                }
            }
        });
    }
}
