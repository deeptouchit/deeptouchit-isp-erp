<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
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
        $tenant = null;

        if ($host !== '' && $host !== $baseHost && $host !== 'www.' . $baseHost) {
            $tenant = Tenant::query()
                ->where('status', 'active')
                ->where('domain_status', 'verified')
                ->where(function ($query) use ($host, $baseHost): void {
                    $query->whereRaw('LOWER(custom_domain) = ?', [$host])
                        ->orWhereRaw('LOWER(domain) = ?', [$host]);

                    if ($baseHost !== '' && Str::endsWith($host, '.' . $baseHost)) {
                        $query->orWhere('slug', Str::beforeLast($host, '.' . $baseHost));
                    }
                })->first();

            if (!$tenant) {
                return response()->view('errors.404', [], 404);
            }
        }

        $request->attributes->set('resolved_tenant', $tenant);

        return $next($request);
    }
}
