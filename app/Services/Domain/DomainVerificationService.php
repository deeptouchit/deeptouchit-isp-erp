<?php

namespace App\Services\Domain;

use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class DomainVerificationService
{
    public function resolveBaseHost(?string $fallbackHost = null): string
    {
        $ownerDomain = strtolower(trim((string) config('app.owner_domain')));
        if ($ownerDomain !== '') {
            return $ownerDomain;
        }

        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($appHost !== '') {
            return $appHost;
        }

        return strtolower(trim((string) $fallbackHost));
    }

    /**
     * All valid base platform domains that may host {slug}.{base} tenants.
     *
     * @return array<int, string>
     */
    public function resolveBaseHosts(): array
    {
        $hosts = array_filter([
            strtolower(trim((string) config('app.owner_domain'))),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ], fn (string $h) => $h !== '');

        return array_values(array_unique($hosts));
    }

    public function resolveTargetDomain(Tenant $tenant, ?string $baseHost = null): string
    {
        if ($tenant->domain_mode === 'platform') {
            $slug = strtolower(trim((string) $tenant->slug));
            $base = strtolower(trim((string) ($baseHost ?: $this->resolveBaseHost())));

            return ($slug !== '' && $base !== '') ? "{$slug}.{$base}" : '';
        }

        return strtolower(trim((string) ($tenant->custom_domain ?: $tenant->domain)));
    }

    public function isValidHostname(string $host): bool
    {
        return $host !== '' && (bool) preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host);
    }

    public function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * Verify whether a host belongs to any active/configured tenant.
     */
    public function findTenantByHost(string $host): ?Tenant
    {
        $host = strtolower(trim($host));
        if (! $this->isValidHostname($host)) {
            return null;
        }

        $baseHosts = $this->resolveBaseHosts();

        return Tenant::query()
            ->where(function ($query) use ($host, $baseHosts): void {
                $query->whereRaw('LOWER(custom_domain) = ?', [$host])
                    ->orWhereRaw('LOWER(domain) = ?', [$host]);

                foreach ($baseHosts as $base) {
                    $suffix = '.' . $base;
                    if (str_ends_with($host, $suffix)) {
                        $slug = substr($host, 0, -strlen($suffix));
                        if ($slug !== '' && ! str_contains($slug, '.')) {
                            $query->orWhere('slug', $slug);
                        }
                    }
                }
            })
            ->first();
    }

    /**
     * Verify a tenant's domain DNS via direct A-record match or HMAC-signed proxied check.
     *
     * @return array{verified: bool, domain: string, server_ip: string, ips: array<int, string>, via: string, message: string}
     */
    public function verifyTenantDomain(Tenant $tenant, ?string $baseHost = null): array
    {
        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $targetDomain = $this->resolveTargetDomain($tenant, $baseHost);

        if (! $this->isValidHostname($targetDomain)) {
            return [
                'verified' => false,
                'domain' => $targetDomain,
                'server_ip' => $serverIp,
                'ips' => [],
                'via' => 'invalid',
                'message' => __('Invalid or empty domain name for this tenant.'),
            ];
        }

        $records = @dns_get_record($targetDomain, DNS_A) ?: [];
        $ips = array_values(array_filter(array_map(fn ($r) => $r['ip'] ?? null, $records)));

        $directMatch = in_array($serverIp, $ips, true);
        $proxiedVerified = false;

        if (! $directMatch && ! empty($ips)) {
            $allPublic = ! empty(array_filter($ips, fn ($ip) => $this->isPublicIp((string) $ip)));
            if ($allPublic) {
                $expectedToken = hash_hmac('sha256', $targetDomain, (string) config('app.key'));
                try {
                    $resp = Http::timeout(5)->connectTimeout(3)->get("https://{$targetDomain}/api/domain-verify-check");
                    $json = $resp->json();
                    $proxiedVerified = $resp->successful()
                        && ! empty($json['ok'])
                        && strtolower((string) ($json['host'] ?? '')) === $targetDomain
                        && hash_equals($expectedToken, (string) ($json['token'] ?? ''));
                } catch (\Throwable) {
                    $proxiedVerified = false;
                }
            }
        }

        if ($directMatch || $proxiedVerified) {
            $via = $directMatch ? $serverIp : ('proxied-hmac: ' . implode(', ', $ips));
            $tenant->update([
                'domain_status' => 'verified',
                'domain_verified_at' => now(),
            ]);

            return [
                'verified' => true,
                'domain' => $targetDomain,
                'server_ip' => $serverIp,
                'ips' => $ips,
                'via' => $via,
                'message' => __("DNS verified for {$targetDomain} ({$via})."),
            ];
        }

        $found = empty($ips) ? 'none' : implode(', ', $ips);

        return [
            'verified' => false,
            'domain' => $targetDomain,
            'server_ip' => $serverIp,
            'ips' => $ips,
            'via' => 'mismatch',
            'message' => __("DNS mismatch for {$targetDomain}: expected {$serverIp}, found {$found}."),
        ];
    }

    public function parseExpiryFromOutput(string $output): ?Carbon
    {
        if (preg_match('/CERT_VALID_TO=(\d{9,12})/', $output, $matches)) {
            return Carbon::createFromTimestamp((int) $matches[1]);
        }

        return null;
    }

    public function readCertExpiry(string $domain): ?Carbon
    {
        $certPath = "/etc/letsencrypt/live/{$domain}/fullchain.pem";
        if (! @is_file($certPath)) {
            return null;
        }
        $content = @file_get_contents($certPath);
        if ($content === false) {
            return null;
        }
        $parsed = @openssl_x509_parse($content);
        if (! is_array($parsed) || empty($parsed['validTo_time_t'])) {
            return null;
        }

        return Carbon::createFromTimestamp((int) $parsed['validTo_time_t']);
    }
}
