<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Http\Controllers\Tenant\Reseller\ResellerPackageReport;
use App\Models\Tenant;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternetPackageController extends Controller
{
    use ResolvesActiveTenant;
    use ResellerPackageReport;

    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    protected MikrotikApiService $mikrotikApiService;

    protected RadiusService $radiusService;

    public function __construct(MikrotikApiService $mikrotikApiService, RadiusService $radiusService)
    {
        $this->mikrotikApiService = $mikrotikApiService;
        $this->radiusService = $radiusService;
    }

    /**
     * Display a listing of Internet Packages & Bandwidth Plans.
     */
    public function index(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = $this->getTenant();

        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'tenant_id', 'router_id', 'name', 'range_start', 'range_end', 'pool_type']);

        $query = TenantInternetPackage::where('tenant_id', $tenant->id)->with(['router', 'ipPool']);

        // Search Filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('package_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('local_address', 'like', "%{$search}%")
                    ->orWhere('remote_address', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%")
                    ->orWhere('mikrotik_profile', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Router Filter
        if ($routerId = $request->input('router_id')) {
            $query->where('router_id', $routerId);
        }

        // Service Type Filter (pppoe, hotspot, static, all)
        if ($serviceType = $request->input('service_type')) {
            $query->where('service_type', $serviceType);
        }

        // IP Pool Filter
        if ($poolId = $request->input('ip_pool_id')) {
            $query->where('ip_pool_id', $poolId);
        }

        // Active State Filter
        if ($request->has('active') && $request->input('active') !== '') {
            $activeVal = $request->input('active');
            if ($activeVal === '1' || $activeVal === 'active') {
                $query->where('is_active', true);
            } elseif ($activeVal === '0' || $activeVal === 'disabled') {
                $query->where('is_active', false);
            }
        }

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 200) {
            $perPage = 20;
        }

        $packages = $query
            ->orderBy('router_id')
            ->orderBy('service_type')
            ->orderByRaw("CASE WHEN download_speed REGEXP '^[0-9]+(\\.[0-9]+)?$' THEN CAST(download_speed AS DECIMAL(12,3)) ELSE 999999 END")
            ->orderByRaw("CASE WHEN upload_speed REGEXP '^[0-9]+(\\.[0-9]+)?$' THEN CAST(upload_speed AS DECIMAL(12,3)) ELSE 999999 END")
            ->orderBy('package_name')
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        // 6-Card Summary Metrics
        $metricBase = TenantInternetPackage::where('tenant_id', $tenant->id);
        $totalPackages = (clone $metricBase)->count();
        $activePackages = (clone $metricBase)->where('is_active', true)->count();
        $pppoePackages = (clone $metricBase)->where('service_type', 'pppoe')->count();
        $hotspotPackages = (clone $metricBase)->where('service_type', 'hotspot')->count();
        $avgPrice = (clone $metricBase)->where('is_active', true)->avg('price') ?? 0;
        $syncedPackages = (clone $metricBase)->where('is_sync_mikrotik', true)->count();

        return view('tenant.network.packages', compact(
            'tenant',
            'packages',
            'routers',
            'ipPools',
            'totalPackages',
            'activePackages',
            'pppoePackages',
            'hotspotPackages',
            'avgPrice',
            'syncedPackages'
        ));
    }

    /**
     * Show the form for creating a new Internet Package.
     */
    public function create(Request $request)
    {
        $tenant = $this->getTenant();
        $routers = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', true)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'tenant_id', 'router_id', 'name', 'range_start', 'range_end', 'pool_type']);

        return view('tenant.network.packages_create', compact('tenant', 'routers', 'ipPools'));
    }

    /**
     * Store a newly created Internet Package.
     */
    public function store(Request $request)
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'package_name' => 'required|string|max:150',
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'service_type' => 'required|in:pppoe,hotspot,static',
            'download_speed' => 'required|string|max:50',
            'upload_speed' => 'required|string|max:50',
            'rate_download_mbps' => 'nullable|numeric|min:0',
            'rate_upload_mbps' => 'nullable|numeric|min:0',
            'facebook_speed' => 'nullable|string|max:50',
            'youtube_speed' => 'nullable|string|max:50',
            'bdix_speed' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'validity_days' => 'required|string|max:50',
            'validity_unit' => 'nullable|string|max:20',
            'router_id' => [Rule::exists('tenant_routers', 'id')->where(fn ($query) => $query->where('tenant_id', $tenant->id))],
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_retail_price' => 'nullable|numeric|min:0',
            'ip_pool_id' => [
                'required_if:service_type,pppoe',
                Rule::exists('tenant_ip_pools', 'id')->where(fn ($query) => $query->where('tenant_id', $tenant->id)),
            ],
            'local_address' => 'nullable|string|max:100',
            'remote_address' => 'nullable|string|max:100',
            'only_one' => 'nullable|in:default,yes,no',
            'mikrotik_profile' => 'nullable|string|max:150',
            'address_list' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'comment' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:1000',
            'sync_now' => 'nullable|boolean',
        ]);

        $packageName = trim($validated['package_name']);
        $profileName = ! empty($validated['name'])
            ? trim($validated['name'])
            : (! empty($validated['mikrotik_profile'])
                ? trim($validated['mikrotik_profile'])
                : preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($packageName)));

        $downloadSpeed = $validated['download_speed'] ?? (isset($validated['rate_download_mbps']) ? (string) $validated['rate_download_mbps'] : '10');
        $uploadSpeed = $validated['upload_speed'] ?? (isset($validated['rate_upload_mbps']) ? (string) $validated['rate_upload_mbps'] : '10');

        $remoteAddress = $validated['remote_address'] ?? null;
        if (empty($remoteAddress) && ! empty($validated['ip_pool_id'])) {
            $pool = TenantIpPool::where('tenant_id', $tenant->id)->find($validated['ip_pool_id']);
            if ($pool) {
                $remoteAddress = $pool->name;
            }
        }

        $code = ! empty($validated['code']) ? trim($validated['code']) : ('PKG-'.strtoupper(substr(md5($packageName.microtime()), 0, 4)));
        $comment = $validated['comment'] ?? null;
        $description = $validated['description'] ?? null;

        if (TenantInternetPackage::where('tenant_id', $tenant->id)->where('code', $code)->exists()) {
            return back()->withInput()->withErrors(['code' => __('This package code is already used by this tenant.')]);
        }

        $profileCollision = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->when($validated['router_id'] ?? null, fn ($q, $routerId) => $q->where('router_id', $routerId))
            ->where('mikrotik_profile', $profileName)
            ->exists();
        if ($profileCollision) {
            return back()->withInput()->withErrors(['name' => __('This MikroTik profile is already bound to another package.')]);
        }

        $package = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'code' => $code,
            'service_type' => $validated['service_type'],
            'router_id' => $validated['router_id'] ?? null,
            'ip_pool_id' => $validated['ip_pool_id'] ?? null,
            'name' => $profileName,
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $remoteAddress,
            'only_one' => $validated['only_one'] ?? 'default',
            'comment' => $comment,
            'package_name' => $packageName,
            'price' => $validated['price'],
            'wholesale_price' => $validated['wholesale_price'] ?? null,
            'min_retail_price' => $validated['min_retail_price'] ?? null,
            'validity_days' => $validated['validity_days'],
            'validity_unit' => $validated['validity_unit'] ?? 'days',
            'upload_speed' => (string) $uploadSpeed,
            'download_speed' => (string) $downloadSpeed,
            'facebook_speed' => (string) ($validated['facebook_speed'] ?? '0'),
            'youtube_speed' => (string) ($validated['youtube_speed'] ?? '0'),
            'bdix_speed' => (string) ($validated['bdix_speed'] ?? '0'),
            'mikrotik_profile' => $profileName,
            'address_list' => $validated['address_list'] ?? null,
            'is_sync_mikrotik' => false,
            'is_active' => $request->has('is_active'),
            'description' => $description,
        ]);

        $radiusGroupName = RadiusService::getGroupName($package);
        $router = $package->router_id ? TenantRouter::where('tenant_id', $tenant->id)->find($package->router_id) : null;
        $connectionMode = strtolower((string) ($router?->connection_type ?? 'radius'));
        $needsRadius = $connectionMode !== 'api';
        $needsMikrotik = in_array($connectionMode, ['api', 'hybrid'], true);
        $radiusGroupExisted = DB::table('radgroupreply')->where('tenant_id', $tenant->id)->where('groupname', $radiusGroupName)->exists()
            || DB::table('radgroupcheck')->where('tenant_id', $tenant->id)->where('groupname', $radiusGroupName)->exists();

        // Synchronize the new package group before reporting success. A newly
        // created deterministic group is safe to compensate if synchronization
        // fails; existing MikroTik resources are never removed here.
        if ($needsRadius && ! $this->radiusService->syncPackageGroup($package)) {
            if (! $radiusGroupExisted) {
                try {
                    $this->radiusService->deletePackageGroup($package);
                } catch (\Throwable $cleanupError) {
                    Log::error('RADIUS compensation failed for package creation', [
                        'package_id' => $package->id,
                        'error' => $cleanupError->getMessage(),
                    ]);
                }
            }

            $package->delete();
            Log::error('RADIUS package-group synchronization failed during package creation', [
                'package_id' => $package->id,
                'code' => $package->code,
            ]);

            return back()->withInput()->withErrors([
                'package_name' => __('Package was not created because RADIUS synchronization failed.'),
            ]);
        }

        if ($needsMikrotik && $package->router_id && $request->boolean('sync_now', true)) {
            $syncRes = $this->pushPackageToRouter($package);
            if (! empty($syncRes['success'])) {
                $flashMessage = __("Internet Package ':package' (:profile) created and synchronized with MikroTik (:router).", [
                    'package' => $package->package_name,
                    'profile' => $package->name,
                    'router' => $package->router?->name,
                ]);
            } else {
                if (!$radiusGroupExisted) $this->radiusService->deletePackageGroup($package);
                $package->delete();
                return back()->withInput()->withErrors(['router_id' => $syncRes['message'] ?? __('MikroTik synchronization failed.')]);
            }
        } else {
            $flashMessage = __("Internet Package ':package' (:profile) created.", [
                'package' => $package->package_name,
                'profile' => $package->name,
            ]);
        }

        return redirect()->route('tenant.network.packages')
            ->with('success', $flashMessage);
    }

    /**
     * Show the form for editing an existing Internet Package.
     */
    public function edit($id)
    {
        $tenant = $this->getTenant();
        $package = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($id);
        $previousPoolId = $package->ip_pool_id;
        $routers = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', true)->get(['id', 'name', 'ip_address', 'is_active']);
        $ipPools = TenantIpPool::where('tenant_id', $tenant->id)->where('status', '!=', 'disabled')->get(['id', 'tenant_id', 'router_id', 'name', 'range_start', 'range_end', 'pool_type']);

        return view('tenant.network.packages_edit', compact('tenant', 'package', 'routers', 'ipPools'));
    }

    /**
     * Update an existing Internet Package.
     */
    public function update(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $package = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'package_name' => 'required|string|max:150',
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'service_type' => 'required|in:pppoe,hotspot,static',
            'download_speed' => 'required|string|max:50',
            'upload_speed' => 'required|string|max:50',
            'rate_download_mbps' => 'nullable|numeric|min:0',
            'rate_upload_mbps' => 'nullable|numeric|min:0',
            'facebook_speed' => 'nullable|string|max:50',
            'youtube_speed' => 'nullable|string|max:50',
            'bdix_speed' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0',
            'validity_days' => 'required|string|max:50',
            'validity_unit' => 'nullable|string|max:20',
            'router_id' => [Rule::exists('tenant_routers', 'id')->where(fn ($query) => $query->where('tenant_id', $tenant->id))],
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_retail_price' => 'nullable|numeric|min:0',
            'ip_pool_id' => [
                'required_if:service_type,pppoe',
                Rule::exists('tenant_ip_pools', 'id')->where(fn ($query) => $query->where('tenant_id', $tenant->id)),
            ],
            'local_address' => 'nullable|string|max:100',
            'remote_address' => 'nullable|string|max:100',
            'only_one' => 'nullable|in:default,yes,no',
            'mikrotik_profile' => 'nullable|string|max:150',
            'address_list' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'comment' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:1000',
            'sync_now' => 'nullable|boolean',
        ]);

        $packageName = trim($validated['package_name']);
        $previousPackageState = $package->only([
            'code', 'service_type', 'router_id', 'ip_pool_id', 'name', 'local_address',
            'remote_address', 'only_one', 'comment', 'package_name', 'price',
            'wholesale_price', 'min_retail_price', 'validity_days', 'validity_unit',
            'upload_speed', 'download_speed', 'facebook_speed', 'youtube_speed',
            'bdix_speed', 'mikrotik_profile', 'address_list', 'is_active', 'description',
        ]);
        $profileName = ! empty($validated['name'])
            ? trim($validated['name'])
            : (! empty($validated['mikrotik_profile'])
                ? trim($validated['mikrotik_profile'])
                : ($package->name ?: $package->mikrotik_profile));

        $downloadSpeed = $validated['download_speed'] ?? (isset($validated['rate_download_mbps']) ? (string) $validated['rate_download_mbps'] : $package->download_speed);
        $uploadSpeed = $validated['upload_speed'] ?? (isset($validated['rate_upload_mbps']) ? (string) $validated['rate_upload_mbps'] : $package->upload_speed);

        $remoteAddress = $validated['remote_address'] ?? null;
        if (empty($remoteAddress) && ! empty($validated['ip_pool_id'])) {
            $pool = TenantIpPool::where('tenant_id', $tenant->id)->find($validated['ip_pool_id']);
            if ($pool) {
                $remoteAddress = $pool->name;
            }
        }

        $comment = array_key_exists('comment', $validated) ? $validated['comment'] : $package->comment;
        $description = array_key_exists('description', $validated) ? $validated['description'] : $package->description;

        if (($validated['code'] ?? $package->code) !== $package->code && $package->customers()->exists()) {
            return back()->withInput()->withErrors(['code' => __('A package code used by customers cannot be changed.')]);
        }

        if ($profileName !== $package->mikrotik_profile && TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('router_id', $validated['router_id'] ?? null)
            ->where('mikrotik_profile', $profileName)
            ->where('id', '!=', $package->id)->exists()) {
            return back()->withInput()->withErrors(['name' => __('This MikroTik profile is already bound to another package.')]);
        }

        $package->update([
            'code' => $validated['code'] ?? $package->code,
            'service_type' => $validated['service_type'],
            'router_id' => $validated['router_id'] ?? null,
            'ip_pool_id' => $validated['ip_pool_id'] ?? null,
            'name' => $profileName,
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $remoteAddress ?? $package->remote_address,
            'only_one' => $validated['only_one'] ?? 'default',
            'comment' => $comment,
            'package_name' => $packageName,
            'price' => $validated['price'],
            'wholesale_price' => array_key_exists('wholesale_price', $validated) ? $validated['wholesale_price'] : $package->wholesale_price,
            'min_retail_price' => array_key_exists('min_retail_price', $validated) ? $validated['min_retail_price'] : $package->min_retail_price,
            'validity_days' => $validated['validity_days'],
            'validity_unit' => $validated['validity_unit'] ?? 'days',
            'upload_speed' => (string) $uploadSpeed,
            'download_speed' => (string) $downloadSpeed,
            'facebook_speed' => (string) ($validated['facebook_speed'] ?? $package->facebook_speed ?? '0'),
            'youtube_speed' => (string) ($validated['youtube_speed'] ?? $package->youtube_speed ?? '0'),
            'bdix_speed' => (string) ($validated['bdix_speed'] ?? $package->bdix_speed ?? '0'),
            'mikrotik_profile' => $profileName,
            'address_list' => $validated['address_list'] ?? null,
            'is_active' => $request->has('is_active'),
            'description' => $description,
        ]);

        // Only an IP pool change requires a Framed-Pool write. Name/price/speed
        // edits must preserve all existing RADIUS attributes.
        $router = $package->router_id ? TenantRouter::where('tenant_id', $tenant->id)->find($package->router_id) : null;
        $connectionMode = strtolower((string) ($router?->connection_type ?? 'radius'));
        $needsRadius = $connectionMode !== 'api';
        $needsMikrotik = in_array($connectionMode, ['api', 'hybrid'], true);
        if ($needsRadius && (int) $previousPoolId !== (int) $package->ip_pool_id) {
            if (! $this->radiusService->syncPackageFramedPool($package)) {
                $package->forceFill($previousPackageState)->saveQuietly();
                return back()->withInput()->withErrors(['ip_pool_id' => __('RADIUS Framed-Pool synchronization failed.')]);
            }
        }

        if ($needsMikrotik && $package->router_id) {
            $syncRes = $this->pushPackageToRouter($package);
            if (! empty($syncRes['success'])) {
                $flashMessage = __("Internet Package ':package' (:profile) updated and synchronized with MikroTik (:router).", [
                    'package' => $package->package_name,
                    'profile' => $package->name,
                    'router' => $package->router?->name,
                ]);
            } else {
                $package->forceFill($previousPackageState)->saveQuietly();
                if ($needsRadius) {
                    // Restore the previous Framed-Pool mapping when Hybrid/API
                    // synchronization fails after the ERP edit.
                    $this->radiusService->syncPackageFramedPool($package);
                }
                return back()->withInput()->withErrors(['router_id' => $syncRes['message'] ?? __('MikroTik synchronization failed.')]);
            }
        } else {
            $flashMessage = __("Internet Package ':package' (:profile) updated.", [
                'package' => $package->package_name,
                'profile' => $package->name,
            ]);
        }

        return redirect()->route('tenant.network.packages')
            ->with('success', $flashMessage);
    }

    /**
     * Delete an Internet Package.
     */
    public function destroy($id)
    {
        $tenant = $this->getTenant();

        $package = TenantInternetPackage::where('tenant_id', $tenant->id)->with('router')->findOrFail($id);
        $hasInvoices = DB::table('tenant_customer_invoices')->where('package_id', $package->id)->exists();
        if ($package->customers()->exists() || $hasInvoices) {
            return redirect()->route('tenant.network.packages')
                ->with('error', __('This package cannot be deleted while customers or historical invoices are linked to it.'));
        }
        $name = $package->name;
        $profileName = $package->mikrotik_profile ?: preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($package->name));

        // If linked to MikroTik router, remove profile from MikroTik
        if ($package->router) {
            try {
                if ($package->service_type === 'hotspot') {
                    $this->mikrotikApiService->removeHotspotProfile($package->router, $profileName);
                } else {
                    $this->mikrotikApiService->removePppProfile($package->router, $profileName);
                }
            } catch (\Exception $e) {
                Log::warning("Could not delete profile '{$profileName}' from MikroTik: ".$e->getMessage());
            }
        }

        // Clean up FreeRADIUS group reply & check attributes
        $this->radiusService->deletePackageGroup($package);

        $package->delete();

        return redirect()->route('tenant.network.packages')
            ->with('success', __("Internet Package ':name' removed from system, RADIUS, and MikroTik.", ['name' => $name]));
    }

    /**
     * Toggle Active status of a package.
     */
    public function toggleStatus(Request $request, $id)
    {
        $tenant = $this->getTenant();

        $package = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($id);
        $previousStatus = (bool) $package->is_active;
        $package->is_active = ! $previousStatus;
        $package->save();

        // Update RADIUS group
        if (! $this->radiusService->syncPackageGroup($package)) {
            $package->is_active = $previousStatus;
            $package->saveQuietly();
            Log::error('RADIUS package-group synchronization failed during status change', [
                'package_id' => $package->id,
                'requested_status' => $package->is_active,
            ]);

            $message = __('Package status was not changed because RADIUS synchronization failed.');
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->back()->withErrors(['status' => $message]);
        }

        $jsonMessage = $package->is_active
            ? __("Package ':name' is now enabled.", ['name' => $package->name])
            : __("Package ':name' is now disabled.", ['name' => $package->name]);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'is_active' => $package->is_active,
                'message' => $jsonMessage,
            ]);
        }

        $flashMessage = $package->is_active
            ? __("Package ':name' has been enabled successfully.", ['name' => $package->name])
            : __("Package ':name' has been disabled successfully.", ['name' => $package->name]);

        return redirect()->back()->with('success', $flashMessage);
    }

    /**
     * Sync package profile to linked MikroTik router.
     */
    public function syncMikrotik(Request $request, $id)
    {
        $tenant = $this->getTenant();

        $package = TenantInternetPackage::where('tenant_id', $tenant->id)->with(['router', 'ipPool'])->findOrFail($id);

        if (! $package->router_id || ! $package->router) {
            $noRouterMessage = __("Cannot sync: Package ':name' has no assigned MikroTik Router.", ['name' => $package->name]);
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => false,
                    'message' => $noRouterMessage,
                ], 422);
            }

            return redirect()->back()->with('error', $noRouterMessage);
        }

        $res = $this->pushPackageToRouter($package);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json($res);
        }

        if ($res['success']) {
            return redirect()->route('tenant.network.packages')
                ->with('success', $res['message']);
        }

        return redirect()->route('tenant.network.packages')
            ->with('error', $res['message']);
    }

    /**
     * Import existing PPP & Hotspot profiles from a selected MikroTik Router.
     */
    public function importFromMikrotik(Request $request)
    {
        $tenant = $this->getTenant();

        $request->validate([
            'router_id' => 'required|exists:tenant_routers,id',
            'import_type' => 'required|in:pppoe,hotspot,both',
        ]);

        $router = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($request->input('router_id'));
        $importType = $request->input('import_type');

        try {
            $importedCount = 0;
            $updatedCount = 0;

            // 1. Import PPPoE Profiles (/ppp/profile)
            if ($importType === 'pppoe' || $importType === 'both') {
                $pullRes = $this->mikrotikApiService->pullPppProfiles($router);
                if (! $pullRes['success']) {
                    return redirect()->route('tenant.network.packages')
                        ->with('error', __("Failed to connect to MikroTik ':router': :message", [
                            'router' => $router->name,
                            'message' => $pullRes['message'] ?? __('Connection error'),
                        ]));
                }

                foreach ($pullRes['profiles'] as $p) {
                    $profileName = $p['name'] ?? null;
                    if (! $profileName || in_array(strtolower($profileName), ['default', 'default-encryption'])) {
                        continue; // Skip MikroTik factory defaults
                    }

                    $rateLimit = $p['rate_limit'] ?: '10M/10M';
                    $rates = $this->parseRateLimitString($rateLimit);

                    $remotePool = $p['remote_address'] ?? null;
                    $poolId = null;
                    if ($remotePool) {
                        $pool = TenantIpPool::where('tenant_id', $tenant->id)->where('name', $remotePool)->first();
                        if ($pool) {
                            $poolId = $pool->id;
                        }
                    }

                    $existing = TenantInternetPackage::where('tenant_id', $tenant->id)
                        ->where('mikrotik_profile', $profileName)
                        ->first();

                    $data = [
                        'router_id' => $router->id,
                        'rate_download' => $rates['download_kbps'],
                        'rate_upload' => $rates['upload_kbps'],
                        'rate_limit_formatted' => $rateLimit,
                        'local_address' => $p['local_address'] ?? null,
                        'ip_pool_id' => $poolId,
                        'dns_servers' => $p['dns_server'] ?? null,
                        'address_list' => $p['address_list'] ?? null,
                        'only_one' => $p['only_one'] ?? 'default',
                        'parent_queue' => $p['parent_queue'] ?? null,
                        'queue_type' => $p['queue_type'] ?? null,
                        'session_timeout' => $p['session_timeout'] ?? null,
                        'idle_timeout' => $p['idle_timeout'] ?? null,
                        'use_ipv6' => $p['use_ipv6'] ?? 'default',
                        'use_encryption' => $p['use_encryption'] ?? 'default',
                        'on_up_script' => $p['on_up'] ?? null,
                        'on_down_script' => $p['on_down'] ?? null,
                        'is_sync_mikrotik' => true,
                    ];

                    if ($existing) {
                        $data['ip_pool_id'] = $poolId ?? $existing->ip_pool_id;
                        $existing->update($data);
                        $updatedCount++;
                    } else {
                        TenantInternetPackage::create(array_merge($data, [
                            'tenant_id' => $tenant->id,
                            'name' => ucwords(str_replace(['_', '-'], ' ', $profileName)),
                            'code' => 'PKG-'.strtoupper(substr(md5($profileName), 0, 4)),
                            'service_type' => 'pppoe',
                            'price' => 500.00,
                            'validity_days' => 30,
                            'validity_unit' => 'days',
                            'mikrotik_profile' => $profileName,
                            'is_active' => true,
                            'description' => __("Imported from MikroTik router ':router' (/ppp/profile)", ['router' => $router->name]),
                        ]));
                        $importedCount++;
                    }
                }
            }

            // 2. Import Hotspot Profiles (/ip/hotspot/user/profile)
            if ($importType === 'hotspot' || $importType === 'both') {
                $hotspotRes = $this->mikrotikApiService->pullHotspotProfiles($router);
                if ($hotspotRes['success']) {
                    foreach ($hotspotRes['profiles'] as $hp) {
                        $profileName = $hp['name'] ?? null;
                        if (! $profileName || strtolower($profileName) === 'default') {
                            continue;
                        }

                        $rateLimit = $hp['rate_limit'] ?: '5M/5M';
                        $rates = $this->parseRateLimitString($rateLimit);

                        $poolName = $hp['address_pool'] ?? null;
                        $poolId = null;
                        if ($poolName) {
                            $pool = TenantIpPool::where('tenant_id', $tenant->id)->where('name', $poolName)->first();
                            if ($pool) {
                                $poolId = $pool->id;
                            }
                        }

                        $existing = TenantInternetPackage::where('tenant_id', $tenant->id)
                            ->where('mikrotik_profile', $profileName)
                            ->first();

                        $data = [
                            'router_id' => $router->id,
                            'rate_download' => $rates['download_kbps'],
                            'rate_upload' => $rates['upload_kbps'],
                            'rate_limit_formatted' => $rateLimit,
                            'ip_pool_id' => $poolId,
                            'shared_users' => (int) ($hp['shared_users'] ?? 1),
                            'address_list' => $hp['address_list'] ?? null,
                            'parent_queue' => $hp['parent_queue'] ?? null,
                            'queue_type' => $hp['queue_type'] ?? null,
                            'session_timeout' => $hp['session_timeout'] ?? null,
                            'idle_timeout' => $hp['idle_timeout'] ?? null,
                            'on_up_script' => $hp['on_login'] ?? null,
                            'on_down_script' => $hp['on_logout'] ?? null,
                            'is_sync_mikrotik' => true,
                        ];

                        if ($existing) {
                            $data['ip_pool_id'] = $poolId ?? $existing->ip_pool_id;
                            $existing->update($data);
                            $updatedCount++;
                        } else {
                            TenantInternetPackage::create(array_merge($data, [
                                'tenant_id' => $tenant->id,
                                'name' => ucwords(str_replace(['_', '-'], ' ', $profileName)),
                                'code' => 'HOTSPOT-'.strtoupper(substr(md5($profileName), 0, 4)),
                                'service_type' => 'hotspot',
                                'price' => 100.00,
                                'validity_days' => 7,
                                'validity_unit' => 'days',
                                'mikrotik_profile' => $profileName,
                                'is_active' => true,
                                'description' => __("Imported from MikroTik router ':router' (/ip/hotspot/user/profile)", ['router' => $router->name]),
                            ]));
                            $importedCount++;
                        }
                    }
                }
            }

            return redirect()->route('tenant.network.packages')
                ->with('success', __('Import Complete: :imported new packages created, :updated profiles updated from :router.', [
                    'imported' => $importedCount,
                    'updated' => $updatedCount,
                    'router' => $router->name,
                ]));

        } catch (\Exception $e) {
            Log::error("Failed to import packages from MikroTik Router #{$router->id}: ".$e->getMessage());

            return redirect()->route('tenant.network.packages')
                ->with('error', __('Import failed from MikroTik: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Internal helper to push a package profile to MikroTik Router via RouterOS API.
     */
    protected function pushPackageToRouter(TenantInternetPackage $package): array
    {
        $package->loadMissing(['router', 'ipPool']);
        if (! $package->router_id || ! $package->router) {
            return ['success' => false, 'message' => __("Cannot sync: Package ':name' has no assigned MikroTik Router.", ['name' => $package->name])];
        }

        try {
            $router = $package->router;
            $profileName = $package->name ?: ($package->mikrotik_profile ?: preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($package->package_name ?: 'plan')));
            $remoteAddress = $package->remote_address ?: ($package->ipPool ? $package->ipPool->name : null);
            $comment = $package->comment ?: null;

            if ($package->service_type === 'hotspot') {
                $res = $this->mikrotikApiService->pushHotspotProfile(
                    $router,
                    $profileName,
                    null, // Keep rate-limit blank in MikroTik profile
                    $remoteAddress,
                    $package->address_list,
                    1,
                    $comment
                );
            } else {
                $res = $this->mikrotikApiService->pushPppProfile(
                    $router,
                    $profileName,
                    null, // Keep rate-limit blank in MikroTik profile
                    $package->local_address,
                    $remoteAddress,
                    null,
                    $comment,
                    $package->address_list,
                    $package->only_one ?: 'default'
                );
            }

            if (($res['remote_state'] ?? null) === 'unknown' || ($res['remote_state'] ?? null) === 'mismatch') {
                Log::error('MikroTik PPP profile read-back did not verify', [
                    'package_id' => $package->id,
                    'remote_state' => $res['remote_state'],
                    'message' => $res['message'] ?? null,
                ]);
                $res['success'] = false;
                if (($res['remote_state'] ?? null) === 'mismatch') {
                    $res = array_merge($res, ['remote_state' => 'mismatch']);
                } else {
                    $res = array_merge($res, ['remote_state' => 'unknown']);
                }
            }

            if (! empty($res['success'])) {
                $package->update([
                    'is_sync_mikrotik' => true,
                    'mikrotik_profile' => $profileName,
                ]);
            }

            return $res;

        } catch (\Exception $e) {
            Log::error("Failed to push package #{$package->id} to MikroTik: ".$e->getMessage());

            return [
                'success' => false,
                'remote_state' => 'unknown',
                'message' => __('MikroTik Sync failed: :error', ['error' => $e->getMessage()]),
            ];
        }
    }

    /**
     * Helper to parse speed strings like '10M/10M' or '512k/512k 1M/1M 256k/256k 10/10'
     */
    protected function parseRateLimitString(string $rateLimit): array
    {
        $parts = explode(' ', trim($rateLimit));
        $mainRate = $parts[0] ?? '10M/10M';
        $rateParts = explode('/', $mainRate);

        $rx = $rateParts[0] ?? '10M'; // Upload (Rx on router)
        $tx = $rateParts[1] ?? '10M'; // Download (Tx on router)

        return [
            'upload_kbps' => TenantInternetPackage::parseSpeedToKbps($rx),
            'download_kbps' => TenantInternetPackage::parseSpeedToKbps($tx),
        ];
    }

    /**
     * Fetch IP Pools for a specific router (API for dynamic dropdown)
     */
    public function getRouterIpPools(Request $request, $routerId)
    {
        $tenant = $this->getTenant();

        $query = TenantIpPool::where('tenant_id', $tenant->id)
            ->where('status', '!=', 'disabled');

        if (! empty($routerId) && $routerId !== 'all') {
            $query->where(function ($q) use ($routerId) {
                $q->where('router_id', $routerId)
                    ->orWhereNull('router_id');
            });
        }

        $pools = $query->get(['id', 'tenant_id', 'router_id', 'name', 'range_start', 'range_end', 'pool_type'])
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'router_id' => $p->router_id,
                    'name' => $p->name,
                    'type' => $p->pool_type,
                    'range' => $p->addresses_display ?? ($p->range_start ? $p->range_start.'-'.$p->range_end : ''),
                ];
            });

        return response()->json([
            'success' => true,
            'router_id' => $routerId,
            'pools' => $pools,
        ]);
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query, $search, $serviceType, $speedTier] = $this->filteredPackages($request, $tenant->id);
        $pageSizes = self::PAGE_SIZES;
        $perPage = $request->integer('per_page', 20);
        $perPage = in_array($perPage, $pageSizes, true) ? $perPage : 20;
        $subscriberCounts = $this->subscriberMetrics($query, $reseller);
        $stats = $this->packageStats($query, $subscriberCounts, $reseller);
        $packages = $query->orderBy('price')->orderBy('id')->paginate($perPage)->withQueryString();
        $commissionRate = $stats['commission_rate'];
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.network.packages', compact(
            'authUser',
            'reseller',
            'tenant',
            'packages',
            'subscriberCounts',
            'commissionRate',
            'stats',
            'search',
            'serviceType',
            'speedTier',
            'perPage',
            'pageSizes',
            'currencySymbol'
        ));
    }

    public function show(int $id): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $query = $this->availablePackages($tenant->id)->whereKey($id);
        $pkg = (clone $query)->firstOrFail();
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $retailPrice = (float) $pkg->price;
        $profitMargin = $reseller->calculateCommissionAmount($retailPrice);
        $wholesaleCost = $reseller->calculateResellerCost($retailPrice);
        $metrics = $this->subscriberMetrics($query, $reseller)->get($id);
        $activeCount = (int) ($metrics?->active_subscribers ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pkg->id,
                'package_name' => $pkg->name ?: ($pkg->mikrotik_profile ?: $pkg->package_name),
                'name' => $pkg->name,
                'code' => $pkg->code,
                'service_type' => $pkg->service_type ?? 'PPPoE',
                'download_speed' => $pkg->download_speed,
                'upload_speed' => $pkg->upload_speed,
                'bdix_speed' => $pkg->bdix_speed,
                'youtube_speed' => $pkg->youtube_speed,
                'facebook_speed' => $pkg->facebook_speed,
                'validity_days' => $pkg->validity_days ?? 30,
                'validity_unit' => $pkg->validity_unit ?? 'Days',
                'price' => $retailPrice,
                'commission_rate' => $commissionRate,
                'profit_margin' => $profitMargin,
                'wholesale_cost' => $wholesaleCost,
                'mikrotik_profile' => $pkg->mikrotik_profile ?? 'default',
                'active_subscribers' => $activeCount,
                'total_revenue' => (float) ($metrics?->monthly_revenue ?? 0),
                'total_profit' => (float) ($metrics?->estimated_margin ?? 0),
                'description' => $pkg->description,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query] = $this->filteredPackages($request, $tenant->id);
        $packages = (clone $query)->orderBy('price')->orderBy('id')->get();
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $currency = $tenant->currency_code ?? config('app.currency', 'BDT');
        $filename = 'available_packages_' . ($reseller->code ?? 'RES') . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($packages, $commissionRate, $reseller, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                '#', 'Package Name', 'Download Speed (Mbps)', 'Upload Speed (Mbps)', 'BDIX Speed (Mbps)',
                'Retail Price (' . $currency . ')', 'Wholesale Cost (' . $currency . ')', 'Margin Amount (' . $currency . ')',
                'Commission Rate (%)', 'Validity (Days)', 'Service Type',
            ]);

            foreach ($packages as $idx => $p) {
                $retail = (float) $p->price;
                fputcsv($handle, [
                    $idx + 1,
                    $p->name ?: ($p->mikrotik_profile ?: $p->package_name),
                    $p->download_speed,
                    $p->upload_speed,
                    $p->bdix_speed ?? $p->download_speed,
                    $retail,
                    $reseller->calculateResellerCost($retail),
                    $reseller->calculateCommissionAmount($retail),
                    $commissionRate . '%',
                    $p->validity_days ?? 30,
                    $p->service_type ?? 'PPPoE',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function printReport(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query] = $this->filteredPackages($request, $tenant->id);
        $packages = (clone $query)->orderBy('price')->orderBy('id')->get();
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.network.packages_print', compact(
            'authUser',
            'reseller',
            'tenant',
            'packages',
            'commissionRate',
            'currencySymbol'
        ));
    }
}
