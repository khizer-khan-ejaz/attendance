<?php
namespace App\Services\Auth;

use App\Models\IntegrationSetting;

/**
 * Module 1 - Active Directory / LDAP authentication adapter.
 *
 * Disabled by default (integration_settings.ldap.is_enabled = false). When enabled,
 * configure config: { host, port, base_dn, username_attribute, bind_dn, bind_password }
 * via the Admin > Integrations screen or by seeding integration_settings directly.
 *
 * Requires the `ext-ldap` PHP extension on the server. This class intentionally keeps
 * the PHP ldap_* calls isolated so the rest of the app has zero LDAP dependency when disabled.
 */
class LdapAuthenticator {

    public function enabled(): bool {
        return (bool) (IntegrationSetting::get('ldap')?->is_enabled ?? false);
    }

    /** Returns true if the given credentials bind successfully against the configured directory. */
    public function attempt(string $username, string $password): bool {
        if (!$this->enabled() || !function_exists('ldap_connect')) {
            return false;
        }

        $config = IntegrationSetting::get('ldap')->config ?? [];
        $conn = @ldap_connect($config['host'] ?? '', (int) ($config['port'] ?? 389));
        if (!$conn) {
            return false;
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        $userDn = str_replace('{username}', $username, $config['bind_dn'] ?? '');

        $bound = @ldap_bind($conn, $userDn, $password);
        return (bool) $bound;
    }
}
