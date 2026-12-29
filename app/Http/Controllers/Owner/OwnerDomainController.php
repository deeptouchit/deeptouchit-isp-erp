<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantPortalSetting;
use App\Services\Audit\TenantAuditService;
use App\Services\Billing\PlanQuotaService;
use App\Services\Domain\DomainVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\View\View;

class OwnerDomainController extends Controller
{
    public function __construct(
        private readonly DomainVerificationService $domainService
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('domain_status', ''));

        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $tenants = Tenant::query()
            ->with(['plan', 'portalSetting'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('custom_domain', 'like', "%{$search}%")
                        ->orWhere('domain', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('domain_status', $status))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $baseHost = $this->domainService->resolveBaseHost($request->getHost());

        $tenants->getCollection()->transform(function (Tenant $tenant) use ($baseHost): Tenant {
            $targetDomain = $this->domainService->resolveTargetDomain($tenant, $baseHost);
            $certPath = $targetDomain ? "/etc/letsencrypt/live/{$targetDomain}/fullchain.pem" : null;
            $tenant->ssl_active = ($tenant->ssl_expires_at && $tenant->ssl_expires_at->isFuture())
                || ($certPath && @file_exists($certPath));

            $tenant->live_tv_allowed = PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain');
            $tvUrl = trim((string) optional($tenant->portalSetting)->live_tv_portal_url);
            $tvHost = $tvUrl !== '' ? strtolower((string) (parse_url($tvUrl, PHP_URL_HOST) ?: '')) : '';
            if ($tvHost === '' && $targetDomain) {
                $tvHost = 'tv.' . strtolower($targetDomain);
            }
            $tenant->live_tv_host = $tvHost !== '' ? $tvHost : null;
            $tenant->live_tv_portal_url = $tvUrl;
            $tenant->live_tv_open_mode = (string) (optional($tenant->portalSetting)->live_tv_open_mode ?: 'portal');
            $tenant->live_tv_dns_status = (string) (optional($tenant->portalSetting)->live_tv_dns_status ?: 'pending');
            $tenant->live_tv_ip_lock_enabled = (bool) optional($tenant->portalSetting)->live_tv_ip_lock_enabled;
            $tenant->live_tv_allowed_ips = (string) (optional($tenant->portalSetting)->live_tv_allowed_ips ?: '');
            $tenant->live_tv_blocked_message = (string) (optional($tenant->portalSetting)->live_tv_blocked_message ?: '');

            return $tenant;
        });

        return view('owner.domains.index', compact('tenants', 'serverIp', 'baseHost', 'perPage'));
    }

    public function verifyDns(Request $request, Tenant $tenant, TenantAuditService $auditService): RedirectResponse
    {
        $baseHost = $this->domainService->resolveBaseHost($request->getHost());
        $result = $this->domainService->verifyTenantDomain($tenant, $baseHost);

        if ($result['verified']) {
            $auditService->log($tenant->id, 'domain_dns_verified', "DNS verified for {$result['domain']} ({$result['via']}).", [
                'domain' => $result['domain'],
                'via' => $result['via'],
            ]);

            return back()->with('success', $result['message']);
        }

        $auditService->log($tenant->id, 'domain_dns_failed', "DNS verification failed for {$result['domain']}.", [
            'domain' => $result['domain'],
            'expected' => $result['server_ip'],
            'found' => empty($result['ips']) ? 'none' : implode(', ', $result['ips']),
            'via' => $result['via'],
        ]);

        return back()->with('error', $result['message']);
    }

    public function issueSsl(Request $request, Tenant $tenant, TenantAuditService $auditService): RedirectResponse
    {
        $baseHost = $this->domainService->resolveBaseHost($request->getHost());
        $targetDomain = $this->domainService->resolveTargetDomain($tenant, $baseHost);
        if (! $this->domainService->isValidHostname($targetDomain)) {
            return back()->with('error', __('Invalid or empty domain name for this tenant.'));
        }

        if ($tenant->domain_status !== 'verified') {
            return back()->with('error', __('Please verify DNS before issuing an SSL certificate.'));
        }

        $result = Process::timeout(90)->run(['sudo', '-n', '/usr/local/bin/isp-provision-domain-ssl', $targetDomain]);
        if ($result->successful()) {
            $output = (string) $result->output();
            $expiresAt = $this->domainService->parseExpiryFromOutput($output)
                ?? $this->domainService->readCertExpiry($targetDomain)
                ?? now()->addDays(90);
            $tenant->update(['ssl_expires_at' => $expiresAt]);
            $auditService->log($tenant->id, 'domain_ssl_issued', "SSL certificate issued for {$targetDomain}.", [
                'domain' => $targetDomain,
                'ssl_expires_at' => $expiresAt->toDateTimeString(),
            ]);

            return back()->with('success', __("SSL certificate provisioned for {$targetDomain} (valid until {$expiresAt->format('Y-m-d')})."));
        }

        $err = trim($result->errorOutput() ?: $result->output());
        $auditService->log($tenant->id, 'domain_ssl_failed', "SSL provisioning failed for {$targetDomain}.", [
            'domain' => $targetDomain,
            'error' => $err,
        ]);

        return back()->with('error', __('SSL provisioning failed: ') . $err);
    }

    public function verifyLiveTvDns(Request $request, Tenant $tenant, TenantAuditService $auditService): RedirectResponse
    {
        if (! PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain')) {
            return back()->with('error', PlanQuotaService::featureLockedMessage($tenant, 'live_tv_subdomain'));
        }

        $setting = TenantPortalSetting::firstOrNew(['tenant_id' => $tenant->id]);
        $tvUrl = trim((string) $setting->live_tv_portal_url);
        $tvHost = $tvUrl !== '' ? strtolower((string) (parse_url($tvUrl, PHP_URL_HOST) ?: '')) : '';

        if ($tvHost === '') {
            $baseHost = $this->domainService->resolveBaseHost($request->getHost());
            $baseDomain = $this->domainService->resolveTargetDomain($tenant, $baseHost);
            if ($baseDomain !== '') {
                $tvHost = 'tv.' . $baseDomain;
            }
        }

        if (! $this->domainService->isValidHostname($tvHost)) {
            return back()->with('error', __('Invalid or empty Live TV subdomain for this tenant.'));
        }

        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $records = @dns_get_record($tvHost, DNS_A) ?: [];
        $ips = array_values(array_filter(array_map(fn ($r) => $r['ip'] ?? null, $records)));

        if (in_array($serverIp, $ips, true)) {
            $setting->fill([
                'live_tv_dns_status' => 'verified',
                'live_tv_dns_verified_at' => now(),
            ])->save();

            $auditService->log($tenant->id, 'live_tv_dns_verified', "Live TV DNS verified for {$tvHost} → {$serverIp}.", [
                'host' => $tvHost,
                'ip' => $serverIp,
            ]);

            return back()->with('success', __("Live TV DNS verified (Direct BDIX): {$tvHost} → {$serverIp}."));
        }

        if (! empty($ips)) {
            $found = implode(', ', $ips);
            $setting->fill([
                'live_tv_dns_status' => 'proxied',
                'live_tv_dns_verified_at' => null,
            ])->save();

            $auditService->log($tenant->id, 'live_tv_dns_failed', "Live TV DNS proxied/mismatch for {$tvHost} (found: {$found}).", [
                'host' => $tvHost,
                'expected' => $serverIp,
                'found' => $found,
                'status' => 'proxied',
            ]);

            return back()->with('error', __("Live TV DNS mismatch/proxied for {$tvHost}: expected direct {$serverIp}, found {$found}. Switch DNS to Grey Cloud (DNS Only) for 0% Cloudflare bandwidth."));
        }

        $setting->fill([
            'live_tv_dns_status' => 'mismatch',
            'live_tv_dns_verified_at' => null,
        ])->save();

        $auditService->log($tenant->id, 'live_tv_dns_failed', "Live TV DNS record not found for {$tvHost}.", [
            'host' => $tvHost,
            'expected' => $serverIp,
            'found' => 'none',
            'status' => 'mismatch',
        ]);

        return back()->with('error', __("Live TV DNS record not found for {$tvHost}: add A record pointing to {$serverIp} (DNS Only / Grey Cloud)."));
    }

    public function updateLiveTvSubdomain(Request $request, Tenant $tenant, TenantAuditService $auditService): RedirectResponse
    {
        if (! PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain')) {
            return back()->with('error', PlanQuotaService::featureLockedMessage($tenant, 'live_tv_subdomain'));
        }

        $validated = $request->validate([
            'live_tv_portal_url' => ['nullable', 'url', 'max:500'],
            'live_tv_open_mode' => ['required', 'in:portal,subdomain'],
            'live_tv_ip_lock_enabled' => ['nullable', 'boolean'],
            'live_tv_allowed_ips' => ['nullable', 'string', 'max:2000'],
            'live_tv_blocked_message' => ['nullable', 'string', 'max:500'],
        ]);

        $url = trim((string) ($validated['live_tv_portal_url'] ?? ''));
        if ($url !== '' && ! preg_match('#^https?://#i', $url)) {
            return back()->withErrors(['live_tv_portal_url' => __('Live TV Subdomain URL must start with http:// or https://.')])->withInput()->with('tv_modal_tenant_id', $tenant->id);
        }
        $url = $url !== '' ? rtrim($url, '/') : null;

        if ($url !== null) {
            $newHost = strtolower((string) (parse_url($url, PHP_URL_HOST) ?: ''));
            if ($newHost !== '') {
                $conflict = TenantPortalSetting::where('tenant_id', '!=', $tenant->id)
                    ->whereNotNull('live_tv_portal_url')
                    ->get(['tenant_id', 'live_tv_portal_url'])
                    ->first(fn ($ps) => strtolower((string) (parse_url((string) $ps->live_tv_portal_url, PHP_URL_HOST) ?: '')) === $newHost);
                if ($conflict) {
                    return back()->withErrors(['live_tv_portal_url' => __("Live TV subdomain '{$newHost}' is already assigned to another tenant.")])->withInput()->with('tv_modal_tenant_id', $tenant->id);
                }
            }
        }

        $ipLockEnabled = $request->boolean('live_tv_ip_lock_enabled');
        $rawIps = (string) ($validated['live_tv_allowed_ips'] ?? '');
        $tokens = preg_split('/[\s,;]+/', trim($rawIps), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $validIps = [];
        foreach ($tokens as $entry) {
            if ($entry === '0.0.0.0/0' || $entry === '::/0') {
                return back()->withErrors(['live_tv_allowed_ips' => __('Wildcard CIDR (0.0.0.0/0 or ::/0) is not allowed in Live TV IP Lock.')])->withInput()->with('tv_modal_tenant_id', $tenant->id);
            }
            if (str_contains($entry, '/')) {
                [$ip, $prefix] = array_pad(explode('/', $entry, 2), 2, '');
                $isV4 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && ctype_digit($prefix) && (int) $prefix >= 8 && (int) $prefix <= 32;
                $isV6 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false && ctype_digit($prefix) && (int) $prefix >= 16 && (int) $prefix <= 128;
                if (! $isV4 && ! $isV6) {
                    return back()->withErrors(['live_tv_allowed_ips' => __("Invalid CIDR entry in Allowed IPs: {$entry}")])->withInput()->with('tv_modal_tenant_id', $tenant->id);
                }
            } else {
                if (filter_var($entry, FILTER_VALIDATE_IP) === false) {
                    return back()->withErrors(['live_tv_allowed_ips' => __("Invalid IP address in Allowed IPs: {$entry}")])->withInput()->with('tv_modal_tenant_id', $tenant->id);
                }
            }
            $validIps[] = $entry;
        }
        $validIps = array_values(array_unique($validIps));

        if ($ipLockEnabled && empty($validIps)) {
            return back()->withErrors(['live_tv_allowed_ips' => __('Please enter at least one valid IP or CIDR subnet when Network IP Lock is enabled.')])->withInput()->with('tv_modal_tenant_id', $tenant->id);
        }

        $setting = TenantPortalSetting::firstOrNew(['tenant_id' => $tenant->id]);
        $urlChanged = (string) ($setting->live_tv_portal_url ?? '') !== (string) ($url ?? '');

        $data = [
            'live_tv_portal_url' => $url,
            'live_tv_open_mode' => $validated['live_tv_open_mode'],
            'live_tv_ip_lock_enabled' => $ipLockEnabled,
            'live_tv_allowed_ips' => ! empty($validIps) ? implode("\n", $validIps) : null,
            'live_tv_blocked_message' => trim((string) ($validated['live_tv_blocked_message'] ?? '')) ?: null,
        ];
        if ($urlChanged) {
            $data['live_tv_dns_status'] = 'pending';
            $data['live_tv_dns_verified_at'] = null;
        }

        $setting->fill($data)->save();
        Cache::forget('tenant_live_tv_ip_lock_' . $tenant->id);

        $auditService->log($tenant->id, 'live_tv_subdomain_updated', "Live TV subdomain settings updated for tenant #{$tenant->id}.", [
            'live_tv_portal_url' => $url,
            'live_tv_open_mode' => $validated['live_tv_open_mode'],
            'live_tv_ip_lock_enabled' => $ipLockEnabled,
            'allowed_ip_count' => count($validIps),
        ]);

        return back()->with('success', __('Live TV subdomain & IP lock settings updated successfully.'));
    }
}
