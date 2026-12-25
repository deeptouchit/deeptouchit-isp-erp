<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\View\View;

class OwnerDomainController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('domain_status', ''));

        $tenants = Tenant::query()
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
            ->paginate((int) $request->query('per_page', 20))
            ->withQueryString();

        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $baseHost = (string) (config('app.owner_domain') ?: $request->getHost());

        $tenants->getCollection()->transform(function (Tenant $tenant) use ($baseHost): Tenant {
            $targetDomain = $tenant->domain_mode === 'platform'
                ? ($tenant->slug . '.' . $baseHost)
                : ($tenant->custom_domain ?: $tenant->domain);
            $certPath = $targetDomain ? "/etc/letsencrypt/live/{$targetDomain}/fullchain.pem" : null;
            $tenant->ssl_active = ($tenant->ssl_expires_at && $tenant->ssl_expires_at->isFuture())
                || ($certPath && @file_exists($certPath));
            return $tenant;
        });

        return view('owner.domains.index', compact('tenants', 'serverIp', 'baseHost'));
    }

    public function verifyDns(Tenant $tenant): RedirectResponse
    {
        $targetDomain = strtolower(trim((string) ($tenant->custom_domain ?: $tenant->domain)));
        if ($targetDomain === '' || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $targetDomain)) {
            return back()->with('error', __('Invalid or empty domain name for this tenant.'));
        }

        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $records = @dns_get_record($targetDomain, DNS_A) ?: [];
        $ips = array_values(array_filter(array_map(fn ($r) => $r['ip'] ?? null, $records)));

        $directMatch = in_array($serverIp, $ips, true);
        $proxiedReachable = false;
        if (! $directMatch && ! empty($ips)) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(5)->withoutVerifying()->get("https://{$targetDomain}");
                $proxiedReachable = $resp->status() > 0 && $resp->status() < 500;
            } catch (\Throwable) {
                $proxiedReachable = false;
            }
        }

        if ($directMatch || $proxiedReachable) {
            $tenant->update(['domain_status' => 'verified']);
            $via = $directMatch ? $serverIp : ('proxied: ' . implode(', ', $ips));
            return back()->with('success', __("DNS verified for {$targetDomain} ({$via})."));
        }

        $found = empty($ips) ? 'none' : implode(', ', $ips);
        return back()->with('error', __("DNS mismatch for {$targetDomain}: expected {$serverIp}, found {$found}."));
    }

    public function issueSsl(Tenant $tenant): RedirectResponse
    {
        $targetDomain = strtolower(trim((string) ($tenant->custom_domain ?: $tenant->domain)));
        if ($targetDomain === '' || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $targetDomain)) {
            return back()->with('error', __('Invalid or empty domain name for this tenant.'));
        }

        if ($tenant->domain_status !== 'verified') {
            return back()->with('error', __('Please verify DNS before issuing an SSL certificate.'));
        }

        $result = Process::timeout(90)->run(['sudo', '-n', '/usr/local/bin/isp-provision-domain-ssl', $targetDomain]);
        if ($result->successful()) {
            $tenant->update(['ssl_expires_at' => now()->addDays(90)]);
            return back()->with('success', __("SSL certificate provisioned for {$targetDomain}."));
        }

        return back()->with('error', __('SSL provisioning failed: ') . trim($result->errorOutput() ?: $result->output()));
    }
}
