<?php

namespace App\Services\Security;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\IpUtils;

class SecurityPolicyService
{
    public function maxLoginAttempts(): int
    {
        $value = (int) $this->getSetting('max_login_attempts', 5);

        return max(3, min(20, $value));
    }

    public function lockoutDurationMinutes(): int
    {
        $value = (int) $this->getSetting('lockout_duration_minutes', 15);

        return max(1, min(1440, $value));
    }

    public function lockoutDurationSeconds(): int
    {
        return $this->lockoutDurationMinutes() * 60;
    }

    public function sessionLifetimeMinutes(): int
    {
        $value = (int) $this->getSetting('session_lifetime_minutes', 120);

        return in_array($value, [15, 30, 60, 120], true) ? $value : 120;
    }

    public function applySessionLifetime(): void
    {
        config(['session.lifetime' => $this->sessionLifetimeMinutes()]);
    }

    public function singleSessionEnforced(): bool
    {
        return (string) $this->getSetting('single_session_enforce', '0') === '1';
    }

    public function enforceSingleSession(User $user, string $currentSessionId): void
    {
        if (!$this->singleSessionEnforced()) {
            return;
        }

        if (config('session.driver') !== 'database') {
            return;
        }

        try {
            $table = config('session.table', 'sessions');
            if (!Schema::hasTable($table)) {
                return;
            }

            DB::table($table)
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * @return array<int, string>
     */
    public function parseIpList(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $normalized = str_replace(["\r\n", "\r", ','], "\n", $raw);
        $entries = array_map('trim', explode("\n", $normalized));

        return array_values(array_filter($entries, static fn (string $entry): bool => $entry !== ''));
    }

    /**
     * Validate a single IPv4/IPv6 address or CIDR range.
     */
    public function isValidIpOrCidr(string $entry): bool
    {
        $entry = trim($entry);
        if ($entry === '') {
            return false;
        }

        if (str_contains($entry, '/')) {
            [$ip, $prefix] = array_pad(explode('/', $entry, 2), 2, null);
            if ($prefix === null || !ctype_digit($prefix)) {
                return false;
            }

            $prefixInt = (int) $prefix;
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $prefixInt >= 0 && $prefixInt <= 32;
            }

            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return $prefixInt >= 0 && $prefixInt <= 128;
            }

            return false;
        }

        return filter_var($entry, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * @param  array<int, string>  $rules
     */
    public function ipMatches(?string $clientIp, array $rules): bool
    {
        if ($clientIp === null || trim($clientIp) === '' || $rules === []) {
            return false;
        }

        $validRules = array_values(array_filter($rules, fn (string $rule): bool => $this->isValidIpOrCidr($rule)));
        if ($validRules === []) {
            return false;
        }

        return IpUtils::checkIp($clientIp, $validRules);
    }

    public function bannedIps(): array
    {
        return $this->parseIpList((string) $this->getSetting('banned_ip_list', ''));
    }

    public function ownerWhitelistIps(): array
    {
        $raw = (string) ($this->getSetting('owner_ip_whitelist', '') ?: $this->getSetting('ip_whitelist', ''));

        return $this->parseIpList($raw);
    }

    public function isIpBanned(?string $clientIp): bool
    {
        return $this->ipMatches($clientIp, $this->bannedIps());
    }

    /**
     * Empty whitelist allows all IPs; non-empty whitelist requires a match.
     */
    public function isOwnerIpAllowed(?string $clientIp): bool
    {
        $whitelist = $this->ownerWhitelistIps();
        if ($whitelist === []) {
            return true;
        }

        return $this->ipMatches($clientIp, $whitelist);
    }

    /**
     * Returns true only when the client IP explicitly matches a non-empty whitelist.
     */
    public function isMaintenanceBypassIp(?string $clientIp): bool
    {
        $whitelist = $this->ownerWhitelistIps();
        if ($whitelist === []) {
            return false;
        }

        return $this->ipMatches($clientIp, $whitelist);
    }

    public function minPasswordLength(): int
    {
        $value = (int) $this->getSetting('min_password_length', 8);

        return in_array($value, [8, 10, 12], true) ? $value : 8;
    }

    public function passwordRule(): Password
    {
        $rule = Password::min($this->minPasswordLength());

        if ((string) $this->getSetting('require_mixed_case', '1') === '1') {
            $rule->mixedCase();
        }

        if ((string) $this->getSetting('require_numbers_symbols', '1') === '1') {
            $rule->numbers()->symbols();
        }

        return $rule;
    }

    private function getSetting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default, null);
        } catch (\Throwable) {
            return $default;
        }
    }
}
