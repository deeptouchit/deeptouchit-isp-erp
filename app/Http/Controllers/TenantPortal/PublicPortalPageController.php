<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Models\TenantInternetPackage;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalPageController extends Controller
{
    public function home(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.home', [
            'packages' => $this->activePackages($this->resolveTenant($request)),
        ]);
    }

    public function about(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.about');
    }

    public function packages(Request $request): View
    {
        $tenant = $this->resolveTenant($request);

        return $this->renderPage($request, 'tenant-portal.packages', [
            'packages' => $this->activePackages($tenant),
        ]);
    }

    public function services(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.services');
    }

    public function newConnection(Request $request): View
    {
        $tenant = $this->resolveTenant($request);

        return $this->renderPage($request, 'tenant-portal.new-connection', [
            'packages' => $this->activePackages($tenant),
        ]);
    }

    public function contact(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.contact');
    }

    private function renderPage(Request $request, string $view, array $extra = []): View
    {
        $tenant = $this->resolveTenant($request);
        $brandName = $tenant->company_name ?: $tenant->name;
        $logoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));

        return view($view, array_merge([
            'tenant' => $tenant,
            'brandName' => $brandName,
            'logoUrl' => $logoPath !== '' ? asset('storage/' . ltrim($logoPath, '/')) : null,
            'homeUrl' => route('tenant.portal.home'),
            'loginUrl' => route('customer.portal.clean.login', ['tenant' => $tenant->slug]),
            'isSlugRoute' => false,
        ], $extra));
    }

    private function resolveTenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get('tenant');
        if ($tenant instanceof Tenant) {
            return $tenant;
        }

        return Tenant::query()->firstOrFail();
    }

    private function activePackages(Tenant $tenant)
    {
        return TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(COALESCE(package_name, "")) != ?', ['govt'])
                    ->whereRaw('LOWER(COALESCE(name, "")) != ?', ['govt']);
            })
            ->orderBy('price')
            ->get(['id', 'name', 'package_name', 'download_speed', 'upload_speed', 'facebook_speed', 'youtube_speed', 'bdix_speed', 'validity_days', 'validity_unit', 'price', 'description']);
    }
}
