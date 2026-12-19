<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class IpPoolController extends Controller
{
    protected MikrotikApiService $mikrotikApiService;

    public function __construct(MikrotikApiService $mikrotikApiService)
    {
        $this->mikrotikApiService = $mikrotikApiService;
    }
    /**
     * Display a listing of IP Pools & Subnets following the 4-tier UI Design Standard.
     */
    public function index(Request $request)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address']);

        $query = TenantIpPool::where('tenant_id', $tenant->id)->with('router');

        // Search Filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('range_start', 'like', "%{$search}%")
                  ->orWhere('range_end', 'like', "%{$search}%")
                  ->orWhere('cidr_subnet', 'like', "%{$search}%")
                  ->orWhere('gateway', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Router Filter
        if ($routerId = $request->input('router_id')) {
            $query->where('router_id', $routerId);
        }

        // Pool Type Filter
        if ($poolType = $request->input('pool_type')) {
            $query->where('pool_type', $poolType);
        }

        // Secondary Filters
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($ipVersion = $request->input('ip_version')) {
            $query->where('ip_version', $ipVersion);
        }

        if ($request->filled('is_sync')) {
            $query->where('is_sync_mikrotik', (bool)$request->input('is_sync'));
        }

        $perPage = (int) $request->input('per_page', 30);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 30;
        }

        $pools = $query
            ->orderByRaw("CASE WHEN LOWER(name) = 'incom_it' THEN 2 WHEN LOWER(name) = 'expired_pool' THEN 3 WHEN name REGEXP '^[0-9]+[[:space:]]*Mbps$' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE WHEN name REGEXP '^[0-9]+[[:space:]]*Mbps$' THEN CAST(SUBSTRING_INDEX(name, 'Mbps', 1) AS UNSIGNED) ELSE 999999 END")
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        // Calculate filter-aware summary metrics
        $metricBase = TenantIpPool::where('tenant_id', $tenant->id);

        if ($search = $request->input('search')) {
            $metricBase->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('range_start', 'like', "%{$search}%")
                  ->orWhere('range_end', 'like', "%{$search}%")
                  ->orWhere('cidr_subnet', 'like', "%{$search}%")
                  ->orWhere('gateway', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($routerId = $request->input('router_id')) {
            $metricBase->where('router_id', $routerId);
        }

        if ($poolType = $request->input('pool_type')) {
            $metricBase->where('pool_type', $poolType);
        }

        if ($status = $request->input('status')) {
            $metricBase->where('status', $status);
        }

        if ($ipVersion = $request->input('ip_version')) {
            $metricBase->where('ip_version', $ipVersion);
        }

        if ($request->filled('is_sync')) {
            $metricBase->where('is_sync_mikrotik', (bool)$request->input('is_sync'));
        }

        $activeMoreCount = ($request->filled('status') ? 1 : 0) +
                           ($request->filled('ip_version') ? 1 : 0) +
                           ($request->filled('is_sync') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        $totalPools = (clone $metricBase)->count();
        $totalIps = (int) (clone $metricBase)->sum('total_ips');
        $usedIps = (int) (clone $metricBase)->sum('used_ips');
        $freeIps = max(0, $totalIps - $usedIps);
        $staticPublicIps = (int) (clone $metricBase)->where('pool_type', 'static_public')->sum('total_ips');
        $cgnatIps = (int) (clone $metricBase)->where('pool_type', 'cgnat')->sum('total_ips');
        $utilizationPercent = $totalIps > 0 ? round(($usedIps / $totalIps) * 100, 1) : 0.0;

        return view('tenant.network.ip_pools', compact(
            'tenant',
            'routers',
            'pools',
            'totalPools',
            'totalIps',
            'usedIps',
            'freeIps',
            'staticPublicIps',
            'cgnatIps',
            'utilizationPercent',
            'activeMoreCount',
            'isMoreOpen'
        ));
    }

    /**
     * Show form for creating a new IP Pool.
     */
    public function create()
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address']);
        $existingPools = TenantIpPool::where('tenant_id', $tenant->id)->pluck('name');

        return view('tenant.network.ip_pools_create', compact('tenant', 'routers', 'existingPools'));
    }

    /**
     * Show form for editing an existing IP Pool.
     */
    public function edit($id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->with('router')->findOrFail($id);
        $routers = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address']);
        $existingPools = TenantIpPool::where('tenant_id', $tenant->id)->where('id', '!=', $pool->id)->pluck('name');

        return view('tenant.network.ip_pools_edit', compact('tenant', 'pool', 'routers', 'existingPools'));
    }

    /**
     * Store a newly created IP Pool in database.
     */
    public function store(Request $request)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'pool_type' => 'required|string|in:pppoe,cgnat,static_public,dhcp,ipv6,vpn',
            'ip_version' => 'nullable|string|in:ipv4,ipv6',
            'ranges' => 'nullable|string|max:255',
            'range_start' => 'nullable|string|max:100',
            'range_end' => 'nullable|string|max:100',
            'cidr_subnet' => 'nullable|string|max:100',
            'gateway' => 'nullable|string|max:100',
            'dns_primary' => 'nullable|string|max:100',
            'dns_secondary' => 'nullable|string|max:100',
            'next_pool' => 'nullable|string|max:100',
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'vlan_id' => 'nullable|integer|min:1|max:4094',
            'status' => 'nullable|string|in:active,disabled,exhausted',
            'description' => 'nullable|string|max:500',
            'comment' => 'nullable|string|max:500',
            'is_sync_mikrotik' => 'nullable|boolean',
        ]);

        $description = $validated['description'] ?? $validated['comment'] ?? $request->input('comment') ?? $request->input('description') ?? null;

        $rangesInput = $validated['ranges'] ?? (($validated['range_start'] ?? '') . (!empty($validated['range_end']) ? '-' . $validated['range_end'] : ''));
        if (empty($rangesInput)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('Please provide IP range addresses (e.g. 10.10.0.2-10.10.3.254).')], 422);
            }
            return back()->withInput()->withErrors(['ranges' => __('Please provide IP range addresses (e.g. 10.10.0.2-10.10.3.254).')]);
        }

        $parsed = TenantIpPool::parseRange($rangesInput);
        $rangeStart = $parsed['start'];
        $rangeEnd = $parsed['end'];
        $totalIps = $parsed['count'];

        if (TenantIpPool::where('tenant_id', $tenant->id)->where('router_id', $validated['router_id'] ?? null)->where('name', $validated['name'])->exists()) {
            return back()->withInput()->withErrors(['name' => __('An IP pool with this name already exists for the selected router.')]);
        }
        if ($this->hasRangeOverlap($tenant->id, $validated['router_id'] ?? null, $rangeStart, $rangeEnd)) {
            return back()->withInput()->withErrors(['ranges' => __('The IP range overlaps an existing pool on the selected router.')]);
        }

        $pool = TenantIpPool::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'pool_type' => $validated['pool_type'],
            'ip_version' => $validated['ip_version'] ?? 'ipv4',
            'range_start' => $rangeStart,
            'range_end' => $rangeEnd,
            'cidr_subnet' => $validated['cidr_subnet'] ?? null,
            'gateway' => $validated['gateway'] ?? null,
            'dns_primary' => $validated['dns_primary'] ?? '8.8.8.8',
            'dns_secondary' => $validated['dns_secondary'] ?? '1.1.1.1',
            'next_pool' => $validated['next_pool'] ?? null,
            'router_id' => $validated['router_id'] ?? null,
            'vlan_id' => $validated['vlan_id'] ?? null,
            'total_ips' => $totalIps,
            'used_ips' => 0,
            'status' => $validated['status'] ?? 'active',
            'description' => $description,
            'is_sync_mikrotik' => (bool) ($validated['is_sync_mikrotik'] ?? false),
        ]);

        // If sync to MikroTik is requested and router assigned, push immediately
        if ($pool->is_sync_mikrotik && $pool->router_id) {
            $router = TenantRouter::where('tenant_id', $tenant->id)->find($pool->router_id);
            if ($router) {
                $syncRes = $this->mikrotikApiService->pushIpPool($router, $pool->name, $pool->addresses_display, $pool->description, $pool->next_pool);
                if ($syncRes['success'] && isset($syncRes['used_ips'])) {
                    $pool->update(['used_ips' => $syncRes['used_ips']]);
                } elseif (! $syncRes['success']) {
                    $pool->delete();
                    return response()->json(['success' => false, 'message' => $syncRes['message'] ?? __('MikroTik synchronization failed. ERP changes were rolled back.')], 502);
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            $message = $pool->is_sync_mikrotik
                ? __("IP Pool ':name' (:count IPs) created successfully and synced to MikroTik.", ['name' => $pool->name, 'count' => $totalIps])
                : __("IP Pool ':name' (:count IPs) created successfully.", ['name' => $pool->name, 'count' => $totalIps]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'pool' => $pool->fresh()->load('router'),
            ]);
        }

        return redirect()->route('tenant.network.ip-pools')->with('success', __("IP Pool ':name' created successfully.", ['name' => $pool->name]));
    }

    /**
     * Display single IP Pool details.
     */
    public function show(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->with('router')->findOrFail($id);

        return response()->json([
            'success' => true,
            'pool' => $pool,
        ]);
    }

    /**
     * Update the specified IP Pool.
     */
    public function update(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->findOrFail($id);
        $oldName = $pool->name;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'pool_type' => 'required|string|in:pppoe,cgnat,static_public,dhcp,ipv6,vpn',
            'ip_version' => 'nullable|string|in:ipv4,ipv6',
            'ranges' => 'nullable|string|max:255',
            'range_start' => 'nullable|string|max:100',
            'range_end' => 'nullable|string|max:100',
            'cidr_subnet' => 'nullable|string|max:100',
            'gateway' => 'nullable|string|max:100',
            'dns_primary' => 'nullable|string|max:100',
            'dns_secondary' => 'nullable|string|max:100',
            'next_pool' => 'nullable|string|max:100',
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'vlan_id' => 'nullable|integer|min:1|max:4094',
            'status' => 'nullable|string|in:active,disabled,exhausted',
            'description' => 'nullable|string|max:500',
            'comment' => 'nullable|string|max:500',
            'is_sync_mikrotik' => 'nullable|boolean',
        ]);

        $description = $request->has('description')
            ? $request->input('description')
            : ($request->has('comment') ? $request->input('comment') : $pool->description);

        $rangesInput = $validated['ranges'] ?? (($validated['range_start'] ?? $pool->range_start) . '-' . ($validated['range_end'] ?? $pool->range_end));
        $parsed = TenantIpPool::parseRange($rangesInput);
        $rangeStart = $parsed['start'] ?: $pool->range_start;
        $rangeEnd = $parsed['end'] ?: $pool->range_end;
        $totalIps = $parsed['count'] ?: $pool->total_ips;

        if (TenantIpPool::where('tenant_id', $tenant->id)->where('router_id', $validated['router_id'] ?? $pool->router_id)->where('name', $validated['name'])->where('id', '!=', $pool->id)->exists()) {
            return back()->withInput()->withErrors(['name' => __('An IP pool with this name already exists for the selected router.')]);
        }
        if ($this->hasRangeOverlap($tenant->id, $validated['router_id'] ?? $pool->router_id, $rangeStart, $rangeEnd, $pool->id)) {
            return back()->withInput()->withErrors(['ranges' => __('The IP range overlaps an existing pool on the selected router.')]);
        }
        if ($pool->used_ips > 0 && $this->rangeExcludesUsedAddresses($pool, $rangeStart, $rangeEnd)) {
            return back()->withInput()->withErrors(['ranges' => __('The new range would exclude active IP allocations.')]);
        }
        if ($oldName !== $validated['name'] && ($pool->used_ips > 0 || DB::table('tenant_internet_packages')->where('tenant_id', $tenant->id)->where('ip_pool_id', $pool->id)->exists())) {
            return back()->withInput()->withErrors(['name' => __('A pool with active allocations or package bindings cannot be renamed safely.')]);
        }

        $before = $pool->getAttributes();
        $pool->update([
            'name' => $validated['name'],
            'pool_type' => $validated['pool_type'],
            'ip_version' => $validated['ip_version'] ?? $pool->ip_version,
            'range_start' => $rangeStart,
            'range_end' => $rangeEnd,
            'cidr_subnet' => $validated['cidr_subnet'] ?? null,
            'gateway' => $validated['gateway'] ?? null,
            'dns_primary' => $validated['dns_primary'] ?? '8.8.8.8',
            'dns_secondary' => $validated['dns_secondary'] ?? '1.1.1.1',
            'next_pool' => $validated['next_pool'] ?? null,
            'router_id' => $validated['router_id'] ?? null,
            'vlan_id' => $validated['vlan_id'] ?? null,
            'total_ips' => $totalIps,
            'status' => $validated['status'] ?? $pool->status,
            'description' => $description,
            'is_sync_mikrotik' => (bool) ($validated['is_sync_mikrotik'] ?? $pool->is_sync_mikrotik),
        ]);

        // If synced, push update to MikroTik
        if ($pool->is_sync_mikrotik && $pool->router_id) {
            $router = TenantRouter::where('tenant_id', $tenant->id)->find($pool->router_id);
            if ($router) {
                $syncRes = $this->mikrotikApiService->pushIpPool($router, $pool->name, $pool->addresses_display, $pool->description, $pool->next_pool);
                if ($syncRes['success'] && isset($syncRes['used_ips'])) {
                    $pool->update(['used_ips' => $syncRes['used_ips']]);
                } elseif (! $syncRes['success']) {
                    $pool->forceFill($before)->saveQuietly();
                    return response()->json(['success' => false, 'message' => $syncRes['message'] ?? __('MikroTik synchronization failed. ERP changes were rolled back.')], 502);
                }
            }
        }

        if ($oldName !== $pool->name) {
            $radius = app(RadiusService::class);
            $packages = \App\Models\TenantInternetPackage::where('tenant_id', $tenant->id)->where('ip_pool_id', $pool->id)->get();
            foreach ($packages as $package) {
                if (! $radius->syncPackageGroup($package)) {
                    return response()->json(['success' => false, 'message' => __('FreeRADIUS synchronization failed after pool rename.')], 502);
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __("IP Pool ':name' updated successfully.", ['name' => $pool->name]),
                'pool' => $pool->fresh()->load('router'),
            ]);
        }

        return redirect()->route('tenant.network.ip-pools')->with('success', __("IP Pool ':name' updated successfully.", ['name' => $pool->name]));
    }

    /**
     * Remove the specified IP Pool from database and MikroTik.
     */
    public function destroy(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->with('router')->findOrFail($id);
        $name = $pool->name;

        $packageCount = DB::table('tenant_internet_packages')->where('tenant_id', $tenant->id)->where('ip_pool_id', $pool->id)->count();
        $queueCount = DB::table('tenant_simple_queues')->where('tenant_id', $tenant->id)->where('ip_pool_id', $pool->id)->count();
        $nextPoolCount = TenantIpPool::where('tenant_id', $tenant->id)->where('next_pool', $name)->count();
        $routerProfiles = [];
        $livePoolUsage = null;
        if ($pool->router) {
            $livePools = $this->mikrotikApiService->pullIpPools($pool->router);
            if (empty($livePools['success'])) {
                return response()->json(['success' => false, 'message' => __('Cannot verify MikroTik dependencies while the router is unavailable.')], 409);
            }
            $livePool = collect($livePools['pools'] ?? [])->firstWhere('name', $name);
            $livePoolUsage = (int) ($livePool['used_ips'] ?? 0);
            $profileResult = $this->mikrotikApiService->pullPppProfiles($pool->router);
            if (empty($profileResult['success'])) {
                return response()->json(['success' => false, 'message' => __('Cannot verify PPP profile dependencies while the router is unavailable.')], 409);
            }
            $routerProfiles = collect($profileResult['profiles'] ?? [])
                ->filter(fn ($profile) => ($profile['remote_address'] ?? null) === $name || ($profile['name'] ?? null) === $name)->all();
        }
        $radiusReference = DB::table('radgroupreply')->where('tenant_id', $tenant->id)->where('attribute', 'Framed-Pool')->where('value', $name)->count();
        if ($packageCount || $queueCount || $nextPoolCount || $pool->used_ips > 0 || ($livePoolUsage ?? 0) > 0 || count($routerProfiles) || $radiusReference || in_array(strtolower($name), ['incom_it', 'expired_pool'], true)) {
            $reasons = array_filter([
                $packageCount ? __(':count package(s)', ['count' => $packageCount]) : null,
                $queueCount ? __(':count queue(s)', ['count' => $queueCount]) : null,
                $nextPoolCount ? __('referenced as a next pool') : null,
                $pool->used_ips > 0 ? __('active IP allocations') : null,
                $livePoolUsage > 0 ? __(':count live MikroTik allocation(s)', ['count' => $livePoolUsage]) : null,
                count($routerProfiles) ? __(':count PPP profile(s)', ['count' => count($routerProfiles)]) : null,
                $radiusReference ? __(':count FreeRADIUS reference(s)', ['count' => $radiusReference]) : null,
                in_array(strtolower($name), ['incom_it', 'expired_pool'], true) ? __('protected system pool') : null,
            ]);
            $message = __('Cannot delete IP pool because it has dependencies: :reasons.', ['reasons' => implode(', ', $reasons)]);
            return response()->json(['success' => false, 'message' => $message], 409);
        }

        // If synced to MikroTik, clean up pool from router
        if ($pool->is_sync_mikrotik && $pool->router) {
            try {
                if (! $this->mikrotikApiService->removeIpPool($pool->router, $name)) {
                    return response()->json(['success' => false, 'message' => __('MikroTik IP pool removal failed. ERP record was preserved.')], 502);
                }
            } catch (\Exception $e) {
                Log::warning("Failed to remove IP pool '{$name}' from MikroTik on delete: " . $e->getMessage());
                return response()->json(['success' => false, 'message' => __('MikroTik IP pool removal failed. ERP record was preserved.')], 502);
            }
        }

        $pool->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __("IP Pool ':name' deleted successfully.", ['name' => $name]),
            ]);
        }

        return redirect()->route('tenant.network.ip-pools')->with('success', __("IP Pool ':name' deleted successfully.", ['name' => $name]));
    }

    /**
     * Toggle status between active and disabled.
     */
    public function toggleStatus(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->findOrFail($id);
        $newStatus = $pool->status === 'active' ? 'disabled' : 'active';
        $pool->update(['status' => $newStatus]);

        $statusMessage = $newStatus === 'active'
            ? __("IP Pool ':name' status changed to active.", ['name' => $pool->name])
            : __("IP Pool ':name' status changed to disabled.", ['name' => $pool->name]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $statusMessage,
                'status' => $newStatus,
            ]);
        }

        return redirect()->route('tenant.network.ip-pools')->with('success', __('IP Pool status updated.'));
    }

    private function hasRangeOverlap(int $tenantId, ?int $routerId, string $start, string $end, ?int $exceptId = null): bool
    {
        $startIp = filter_var($start, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($start) : null;
        $endIp = filter_var($end, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($end) : null;
        if ($startIp === null || $endIp === null) return false;

        return TenantIpPool::where('tenant_id', $tenantId)->where('router_id', $routerId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->get(['range_start', 'range_end'])->contains(function ($pool) use ($startIp, $endIp) {
                $poolStart = filter_var($pool->range_start, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($pool->range_start) : null;
                $poolEnd = filter_var($pool->range_end, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($pool->range_end) : null;
                return $poolStart !== null && $poolEnd !== null && $startIp <= $poolEnd && $endIp >= $poolStart;
            });
    }

    private function rangeExcludesUsedAddresses(TenantIpPool $pool, string $start, string $end): bool
    {
        $oldStart = filter_var($pool->range_start, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($pool->range_start) : null;
        $oldEnd = filter_var($pool->range_end, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($pool->range_end) : null;
        $newStart = filter_var($start, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($start) : null;
        $newEnd = filter_var($end, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($end) : null;
        return $oldStart !== null && $oldEnd !== null && $newStart !== null && $newEnd !== null && ($newStart > $oldStart || $newEnd < $oldEnd);
    }

    /**
     * Push / Sync IP Pool to MikroTik router live via RouterOS API.
     */
    public function syncMikrotik(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $pool = TenantIpPool::where('tenant_id', $tenant->id)->with('router')->findOrFail($id);

        if (!$pool->router) {
            return response()->json([
                'success' => false,
                'message' => __('No MikroTik router is assigned to this IP pool. Please edit the pool and select a Router.'),
            ], 422);
        }

        $result = $this->mikrotikApiService->pushIpPool($pool->router, $pool->name, $pool->addresses_display, $pool->description, $pool->next_pool);

        if ($result['success']) {
            $pool->update([
                'is_sync_mikrotik' => true,
                'used_ips' => $result['used_ips'] ?? $pool->used_ips,
            ]);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'pool' => $pool->fresh()->load('router'),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? __('Failed to communicate with MikroTik router.'),
        ], 500);
    }

    /**
     * Import / Synchronize all IP Pools from MikroTik Router into Software.
     */
    public function importFromMikrotik(Request $request)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            return response()->json(['success' => false, 'message' => __('Unauthorized')], 401);
        }

        $validated = $request->validate([
            'router_id' => 'required|exists:tenant_routers,id',
        ]);

        $router = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($validated['router_id']);

        $res = $this->mikrotikApiService->pullIpPools($router);
        if (!$res['success']) {
            return response()->json([
                'success' => false,
                'message' => $res['message'] ?? __('Failed to pull IP pools from MikroTik router.'),
            ], 500);
        }

        $imported = 0;
        $updated = 0;

        foreach ($res['pools'] as $poolData) {
            $name = $poolData['name'];
            $ranges = $poolData['ranges'];
            $usedIps = $poolData['used_ips'] ?? 0;
            $comment = $poolData['comment'] ?? null;
            $nextPool = $poolData['next_pool'] ?? null;

            // Parse range (supports 10.10.0.0/22, 10.0.0.2-10.0.0.254, or single IP)
            $parsed = TenantIpPool::parseRange($ranges);
            $rangeStart = $parsed['start'];
            $rangeEnd = $parsed['end'];
            $totalIps = $parsed['count'];

            // Determine pool type intelligently based on name/range
            $type = 'pppoe';
            $lowerName = strtolower($name);
            if (str_contains($lowerName, 'cgnat') || str_contains($lowerName, 'nat')) {
                $type = 'cgnat';
            } elseif (str_contains($lowerName, 'static') || str_contains($lowerName, 'public') || str_contains($lowerName, 'real')) {
                $type = 'static_public';
            } elseif (str_contains($lowerName, 'dhcp') || str_contains($lowerName, 'hotspot')) {
                $type = 'dhcp';
            }

            $pool = TenantIpPool::where('tenant_id', $tenant->id)
                ->where('router_id', $router->id)
                ->where('name', $name)
                ->first();

            if ($pool) {
                $pool->update([
                    'range_start' => $rangeStart,
                    'range_end' => $rangeEnd,
                    'total_ips' => $totalIps,
                    'used_ips' => $usedIps,
                    'next_pool' => $nextPool,
                    'description' => $comment,
                    'is_sync_mikrotik' => true,
                ]);
                $updated++;
            } else {
                TenantIpPool::create([
                    'tenant_id' => $tenant->id,
                    'router_id' => $router->id,
                    'name' => $name,
                    'pool_type' => $type,
                    'ip_version' => 'ipv4',
                    'range_start' => $rangeStart,
                    'range_end' => $rangeEnd,
                    'total_ips' => $totalIps,
                    'used_ips' => $usedIps,
                    'next_pool' => $nextPool,
                    'status' => 'active',
                    'description' => $comment,
                    'is_sync_mikrotik' => true,
                ]);
                $imported++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => __('Successfully synchronized with MikroTik (:router): :imported new pools imported, :updated existing pools updated.', [
                'router' => $router->name,
                'imported' => $imported,
                'updated' => $updated,
            ]),
            'imported_count' => $imported,
            'updated_count' => $updated,
            'total_from_mikrotik' => count($res['pools']),
        ]);
    }
}
