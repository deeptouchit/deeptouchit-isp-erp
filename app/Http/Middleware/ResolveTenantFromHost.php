<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\Tenant;
use App\Services\Billing\PlanQuotaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantFromHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = Str::lower(trim((string) $request->getHost()));
        $baseHost = Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $ownerHost = Str::lower(trim((string) config('app.owner_domain')));
        $tenant = null;
        $isLiveTvSubdomain = false;

        if ($host !== '' && $host !== $baseHost && $host !== 'www.' . $baseHost && ($ownerHost === '' || $host !== $ownerHost)) {
            $tenant = Tenant::query()
                ->where(function ($query): void {
                    $query->where('status', 'active')
                        ->orWhere(function ($trial): void {
                            $trial->where('status', 'trial')
                                ->whereNotNull('subscription_expires_at')
                                ->where('subscription_expires_at', '>', now());
                        });
                })
                ->where('domain_status', 'verified')
                ->where(function ($query) use ($host, $baseHost): void {
                    $query->whereRaw('LOWER(custom_domain) = ?', [$host])
                        ->orWhereRaw('LOWER(domain) = ?', [$host]);

                    if ($baseHost !== '' && Str::endsWith($host, '.' . $baseHost)) {
                        $query->orWhere('slug', Str::beforeLast($host, '.' . $baseHost));
                    }
                })->first();

            // Fallback: Match Dedicated BDIX Live TV Subdomain (e.g. http://tv.tithidigital.com)
            if (! $tenant && Str::startsWith($host, 'tv.')) {
                $parentDomain = Str::after($host, 'tv.');
                $candidate = Tenant::query()
                    ->with(['plan', 'portalSetting'])
                    ->where(function ($query): void {
                        $query->where('status', 'active')
                            ->orWhere(function ($trial): void {
                                $trial->where('status', 'trial')
                                    ->whereNotNull('subscription_expires_at')
                                    ->where('subscription_expires_at', '>', now());
                            });
                    })
                    ->where(function ($query) use ($parentDomain, $host): void {
                        $query->whereRaw('LOWER(custom_domain) = ?', [$parentDomain])
                            ->orWhereRaw('LOWER(domain) = ?', [$parentDomain])
                            ->orWhereHas('portalSetting', function ($ps) use ($host): void {
                                $ps->whereRaw('LOWER(live_tv_portal_url) = ?', ['http://' . $host])
                                    ->orWhereRaw('LOWER(live_tv_portal_url) = ?', ['https://' . $host])
                                    ->orWhereRaw('LOWER(live_tv_portal_url) LIKE ?', ['http://' . $host . '/%'])
                                    ->orWhereRaw('LOWER(live_tv_portal_url) LIKE ?', ['https://' . $host . '/%']);
                            });
                    })->first();

                if ($candidate && PlanQuotaService::hasFeature($candidate, 'live_tv_subdomain')) {
                    $tenant = $candidate;
                    $isLiveTvSubdomain = true;
                }
            }

            if (!$tenant) {
                return response()->view('errors.maintenance', [
                    'maintenanceMessage' => __('This domain is being connected to its service. Please try again shortly.'),
                    'companyName' => Setting::get('company_name') ?: Setting::get('app_name', config('app.name', 'ISP Management')),
                    'supportEmail' => Setting::get('support_email', config('mail.from.address', '')),
                    'supportPhone' => '',
                    'appLogo' => '',
                ], 503);
            }
        }

        $request->attributes->set('resolved_tenant', $tenant);
        $request->attributes->set('is_live_tv_subdomain', $isLiveTvSubdomain);

        return $next($request);
    }
}
