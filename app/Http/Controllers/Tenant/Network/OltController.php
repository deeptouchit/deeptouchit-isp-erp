<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\TenantOlt;
use App\Models\OltDriver;
use App\Models\TenantOnu;
use App\Models\TenantRouter;
use App\Services\Billing\PlanQuotaService;
use App\Services\Network\OltApiService;
use App\Jobs\SyncSingleOlt;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class OltController extends Controller
{
    protected OltApiService $oltApiService;

    public function __construct(OltApiService $oltApiService)
    {
        $this->oltApiService = $oltApiService;
    }

    protected function ensureIspTenant()
    {
        $user = Auth::user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP OLT management.'));

        $tenant = $user?->tenant;
        if (!$tenant) {
            abort(404);
        }

        return $tenant;
    }

    /**
     * OLT Gateway Fleet Directory
     */
    public function index(Request $request)
    {
        $tenant = $this->ensureIspTenant();

        $query = TenantOlt::where('tenant_id', $tenant->id)
            ->with(['router', 'latestSyncRun', 'driver.vendor'])
            ->withCount('onus');

        // Search Keyword
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('ip_address', 'like', "%{$s}%")
                  ->orWhere('model', 'like', "%{$s}%")
                  ->orWhere('vendor', 'like', "%{$s}%")
                  ->orWhere('mac_address', 'like', "%{$s}%");
            });
        }

        // Router Filter
        if ($request->filled('router_id')) {
            $query->where('router_id', $request->router_id);
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Vendor Filter
        if ($request->filled('vendor')) {
            $query->where(function ($q) use ($request) {
                $q->where('vendor', $request->vendor)
                  ->orWhere('model', 'like', "%{$request->vendor}%");
            });
        }

        // Connection Type Filter
        if ($request->filled('connection_type')) {
            $query->where('connection_type', $request->connection_type);
        }

        $perPage = (int)$request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20;
        }

        $olts = $query->latest('id')->paginate($perPage)->withQueryString();

        // Summary Metric Counters based on active search/vendor/protocol filters
        $metricBase = TenantOlt::where('tenant_id', $tenant->id);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $metricBase->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('ip_address', 'like', "%{$s}%")
                  ->orWhere('model', 'like', "%{$s}%")
                  ->orWhere('vendor', 'like', "%{$s}%")
                  ->orWhere('mac_address', 'like', "%{$s}%");
            });
        }
        if ($request->filled('vendor')) {
            $metricBase->where(function ($q) use ($request) {
                $q->where('vendor', $request->vendor)
                  ->orWhere('model', 'like', "%{$request->vendor}%");
            });
        }
        if ($request->filled('connection_type')) {
            $metricBase->where('connection_type', $request->connection_type);
        }
        if ($request->filled('router_id')) {
            $metricBase->where('router_id', $request->router_id);
        }
        if ($request->filled('status')) {
            $metricBase->where('status', $request->status);
        }

        $totalOlts = (clone $metricBase)->count();
        $onlineOlts = (clone $metricBase)->where('status', 'online')->count();
        $offlineOlts = $totalOlts - $onlineOlts;

        $filteredOltIds = (clone $metricBase)->pluck('id');
        $oltMetrics = TenantOlt::whereIn('id', $filteredOltIds)
            ->selectRaw('COALESCE(SUM(total_onus_count), 0) as total_onus')
            ->selectRaw('COALESCE(SUM(online_onus_count), 0) as online_onus')
            ->selectRaw('COALESCE(SUM(offline_onus_count), 0) as offline_onus')
            ->first();
        $totalOnus = (int) ($oltMetrics->total_onus ?? 0);
        $onlineOnus = (int) ($oltMetrics->online_onus ?? 0);
        $offlineOnus = (int) ($oltMetrics->offline_onus ?? max(0, $totalOnus - $onlineOnus));
        $warningOnus = TenantOnu::whereIn('olt_id', $filteredOltIds)
            ->whereNotNull('rx_power_dbm')
            ->where('rx_power_dbm', '>=', -26.0)
            ->where('rx_power_dbm', '<', -20.0)
            ->count();
        $criticalOnus = TenantOnu::whereIn('olt_id', $filteredOltIds)
            ->whereNotNull('rx_power_dbm')
            ->where('rx_power_dbm', '<', -26.0)
            ->count();

        $routers = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'ip_address', 'status']);

        // Plan Quota Resolution
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $oltQuota = $plan ? (int)($plan->olt_limit ?? 1) : 1;
        $quotaRemaining = max(0, $oltQuota - $totalOlts);
        $isQuotaReached = ($oltQuota > 0 && $totalOlts >= $oltQuota);

        return view('tenant.network.olt', compact(
            'tenant',
            'plan',
            'olts',
            'routers',
            'totalOlts',
            'onlineOlts',
            'offlineOlts',
            'totalOnus',
            'onlineOnus',
            'offlineOnus',
            'warningOnus',
            'criticalOnus',
            'oltQuota',
            'quotaRemaining',
            'isQuotaReached'
        ));
    }

    /**
     * Dedicated Create OLT Device Page
     */
    public function create()
    {
        $tenant = $this->ensureIspTenant();

        $routers = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'ip_address', 'status']);
        $drivers = OltDriver::with(['vendor', 'models'])->where('is_active', true)->where('is_verified', true)->orderBy('name')->get()->filter(fn ($driver) => $driver->driver_class && class_exists($driver->driver_class))->values();

        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $oltQuota = $plan ? (int)($plan->olt_limit ?? 1) : 1;
        $totalOlts = TenantOlt::where('tenant_id', $tenant->id)->count();
        $quotaRemaining = max(0, $oltQuota - $totalOlts);
        $isQuotaReached = ($oltQuota > 0 && $totalOlts >= $oltQuota);

        return view('tenant.network.olt_create', compact('tenant', 'plan', 'routers', 'drivers', 'oltQuota', 'totalOlts', 'quotaRemaining', 'isQuotaReached'));
    }

    /**
     * Dedicated Edit OLT Device Page
     */
    public function edit($id)
    {
        $tenant = $this->ensureIspTenant();

        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);
        $routers = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'ip_address', 'status']);
        $drivers = OltDriver::with(['vendor', 'models'])
            ->where('is_active', true)
            ->where('is_verified', true)
            ->orderBy('name')
            ->get()
            ->filter(fn ($driver) => $driver->driver_class && class_exists($driver->driver_class))
            ->values();

        return view('tenant.network.olt_edit', compact('tenant', 'olt', 'routers', 'drivers'));
    }

    /**
     * Store newly created OLT Gateway
     */
    public function store(Request $request)
    {
        $tenant = $this->ensureIspTenant();

        // Enforce ISP Tenant Plan OLT Quota via PlanQuotaService
        $oltQuotaCheck = PlanQuotaService::checkQuota($tenant, 'olt');
        if (!$oltQuotaCheck['allowed']) {
            return PlanQuotaService::denyResponse($request, $oltQuotaCheck['message']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'olt_driver_id' => ['required', 'integer', Rule::exists('olt_drivers', 'id')->where('is_active', true)],
            'ip_address' => 'required|string|max:100',
            'web_port' => [Rule::requiredIf(in_array($request->input('connection_type'), ['web_api', 'hybrid'], true)), 'nullable', 'integer', 'between:1,65535'],
            'web_username' => [Rule::requiredIf(in_array($request->input('connection_type'), ['web_api', 'hybrid'], true)), 'nullable', 'string', 'max:80'],
            'web_password' => [Rule::requiredIf(in_array($request->input('connection_type'), ['web_api', 'hybrid'], true)), 'nullable', 'string', 'max:255'],
            'connection_type' => 'required|string|in:web_api,snmp,telnet,hybrid',
            'vendor' => 'required|string|max:100',
            'model' => 'required|string|max:100',
            'driver_key' => 'nullable|string|max:120',
            'total_pon_ports' => 'nullable|integer|between:1,64',
            'pon_ports' => 'nullable|string|max:4000',
            'snmp_port' => [Rule::requiredIf($request->input('connection_type') === 'snmp'), 'nullable', 'integer', 'between:1,65535'],
            'snmp_community' => [Rule::requiredIf($request->input('connection_type') === 'snmp'), 'nullable', 'string', 'max:120'],
            'notes' => 'nullable|string|max:1000',
        ]);

        $driver = OltDriver::with('vendor')->where('is_active', true)->where('is_verified', true)->findOrFail($validated['olt_driver_id']);
        abort_unless($driver->driver_class && class_exists($driver->driver_class), 422, __('Selected driver runtime is not registered.'));
        $webPort = $validated['web_port'] ?? null;
        if (TenantOlt::where('tenant_id', $tenant->id)->where('ip_address', $validated['ip_address'])->where('web_port', $webPort)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ip_address' => __('An OLT with the same host and port already exists for this tenant.')]);
        }
        $modelRecord = $driver->models()->where('model_name', $validated['model'])->first();
        abort_unless($modelRecord && $driver->vendor?->name === $validated['vendor'], 422, __('Selected vendor, model and driver combination is not registered.'));
        $protocol = strtoupper((string) $driver->management_protocol);
        if (($validated['connection_type'] ?? 'web_api') === 'snmp' && $protocol !== 'SNMP') abort(422, __('Selected driver does not support SNMP connection mode.'));
        if (($validated['connection_type'] ?? 'web_api') !== 'snmp' && $protocol === 'SNMP') abort(422, __('Selected driver requires SNMP connection mode.'));

        if (($validated['connection_type'] ?? null) === 'snmp' && !PlanQuotaService::hasFeature($tenant, 'snmp')) {
            return PlanQuotaService::denyResponse($request, PlanQuotaService::featureLockedMessage($tenant, 'snmp'));
        }

        $olt = new TenantOlt();
        $olt->tenant_id = $tenant->id;
        if (array_key_exists('router_id', $validated)) {
            $olt->router_id = $validated['router_id'] ?: null;
        }
        $olt->name = $validated['name'];
        $olt->ip_address = $validated['ip_address'];
        $olt->web_port = $validated['web_port'] ?? null;
        $olt->web_username = $validated['web_username'] ?? null;
        if (!empty($validated['web_password'])) {
            $olt->web_password = $validated['web_password'];
        }
        $olt->connection_type = $validated['connection_type'];
        $olt->olt_driver_id = $driver->id;
        $olt->vendor = $driver->vendor->name;
        $olt->model = $modelRecord->model_name;
        $olt->driver_key = $driver->driver_key;
        if ($modelRecord->pon_port_count === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['model' => __('The selected catalog model has no PON port count configured.')]);
        }
        $olt->total_pon_ports = $modelRecord->pon_port_count;
        $olt->pon_port_map = $this->parsePonPorts($validated['pon_ports'] ?? '');
        $olt->snmp_port = $validated['snmp_port'] ?? null;
        $olt->snmp_community = $validated['snmp_community'] ?? null;
        $olt->notes = $validated['notes'] ?? null;
        $olt->status = 'offline';
        $olt->save();

        SyncSingleOlt::dispatch($olt->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('OLT device created. Initial read-only sync queued.'),
                'olt' => $olt,
                'redirect' => route('tenant.network.olt')
            ]);
        }

        return redirect()->route('tenant.network.olt')->with('success', __('OLT device created. Initial read-only sync queued.'));
    }

    /**
     * Show OLT Gateway Live Chassis & Telemetry
     */
    public function show(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404);
        }

        $olt = TenantOlt::where('tenant_id', $tenant->id)
            ->with('driver.vendor')
            ->withCount('onus')
            ->findOrFail($id);
        $olt->display_uptime = $this->formatUptime($olt->uptime);
        $syncRuns = $olt->syncRuns()->latest('id')->limit(10)->get();

        $selectedPon = $request->query('pon', 'all');
        $statusFilter = $request->query('status', 'all');
        $search = $request->query('search');

        // Grouped PON breakdown
        $ponStats = TenantOnu::where('olt_id', $olt->id)
            ->selectRaw('pon_port, count(*) as total, sum(case when status=\'online\' then 1 else 0 end) as online_count')
            ->groupBy('pon_port')
            ->orderBy('pon_port')
            ->get();

        // HSGQ exposes authoritative live PON totals separately from ONU
        // inventory, whose per-ONU status may be unavailable on some firmware.
        if (str_contains(strtolower((string) $olt->vendor), 'hsgq')
            || str_contains(strtolower((string) $olt->model), 'hsgq')) {
            $ponResponse = $this->oltApiService->getHsgqEndpoint(
                $olt->ip_address,
                (int) ($olt->web_port ?: 80),
                $olt->web_username,
                $olt->decrypted_web_password,
                'board?info=pon'
            );

            if (is_array($ponResponse['data'] ?? null)) {
                $ponStats = collect($ponResponse['data'])->map(function (array $pon) {
                    $total = (int) ($pon['online'] ?? 0) + (int) ($pon['offline'] ?? 0);
                    return (object) [
                        'pon_port' => '0/' . (int) ($pon['port_id'] ?? 0),
                        'total' => $total,
                        'online_count' => (int) ($pon['online'] ?? 0),
                    ];
                });
            }
        }

        $totalPorts = (int) ($olt->total_pon_ports ?: ($olt->pon_ports_count ?: max($ponStats->count(), 4)));
        if ($totalPorts < 1) {
            $totalPorts = 4;
        }

        // Build Real Sequential PON Ports in a single line (PON 01 to PON N based on real hardware)
        $ponList = [];
        $discoveredPorts = $ponStats->values();

        for ($i = 1; $i <= $totalPorts; $i++) {
            $padNum = str_pad($i, 2, '0', STR_PAD_LEFT);
            $portTitle = "PON {$padNum}";
            
            $slot = (int) ceil($i / 4);
            $subPort = (($i - 1) % 4) + 1;

            $stat = $ponStats->first(function($s) use ($i, $slot, $subPort) {
                $p = trim($s->pon_port);
                return $p === "0/{$i}" 
                    || $p === "0/0/{$i}"
                    || $p === "EPON0/{$i}"
                    || $p === "GPON0/{$i}"
                    || $p === (string)$i 
                    || $p === "0/{$slot}/{$subPort}"
                    || $p === "{$slot}/{$subPort}"
                    || ($slot === 1 && str_ends_with($p, "/{$i}"));
            });

            // If not matched by pattern, check sequential discovered ports
            if (!$stat && isset($discoveredPorts[$i - 1])) {
                $candidate = $discoveredPorts[$i - 1];
                $alreadyUsed = collect($ponList)->pluck('full_port')->contains($candidate->pon_port);
                if (!$alreadyUsed) {
                    $stat = $candidate;
                }
            }
            
            if ($stat) {
                $fullPort = $stat->pon_port;
                $total = (int) $stat->total;
                $online = (int) $stat->online_count;
                $offline = max(0, $total - $online);
                $hasOnus = ($total > 0);
                $isOnline = ($online > 0);
            } else {
                $fullPort = ($totalPorts > 4 && $slot > 1) ? "0/{$slot}/{$subPort}" : "0/{$i}";
                $total = 0;
                $online = 0;
                $offline = 0;
                $hasOnus = false;
                $isOnline = false;
            }

            $ponList[] = [
                'index' => $i,
                'title' => $portTitle,
                'full_port' => $fullPort,
                'total' => $total,
                'online' => $online,
                'offline' => $offline,
                'is_online' => $isOnline,
                'has_onus' => $hasOnus,
            ];
        }

        $totalOnus = (int) ($olt->total_onus_count ?: $olt->onus_count);
        $onlineOnus = (int) $olt->online_onus_count;
        $offlineOnus = (int) $olt->offline_onus_count;
        $onlinePortsCount = collect($ponList)->where('is_online', true)->count();

        return view('tenant.network.olt_show', compact(
            'tenant',
            'olt',
            'ponStats',
            'ponList',
            'totalPorts',
            'onlinePortsCount',
            'totalOnus',
            'onlineOnus',
            'offlineOnus',
            'syncRuns'
        ));
    }

    private function formatUptime(mixed $value): ?string
    {
        if (is_string($value) && trim($value) !== '' && !is_numeric($value)) return trim($value);
        if (!is_numeric($value) || (int) $value < 0) return null;
        $seconds = (int) floor((int) $value > 10000000 ? (int) $value / 1000 : (int) $value);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;
        $parts = [];
        if ($days > 0) $parts[] = $days.'d';
        if ($hours > 0 || $days > 0) $parts[] = $hours.'h';
        if ($minutes > 0 || $hours > 0 || $days > 0) $parts[] = $minutes.'m';
        $parts[] = $remainingSeconds.'s';
        return implode(' ', $parts);
    }

    /**
     * Update existing OLT Gateway
     */
    public function update(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);
        $previousIp = $olt->ip_address;
        $previousPort = (int) ($olt->web_port ?: 80);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'olt_driver_id' => ['required', 'integer', Rule::exists('olt_drivers', 'id')->where('is_active', true)],
            'ip_address' => 'required|string|max:100',
            'web_port' => [Rule::requiredIf(in_array($request->input('connection_type'), ['web_api', 'hybrid'], true)), 'nullable', 'integer', 'between:1,65535'],
            'web_username' => [Rule::requiredIf(in_array($request->input('connection_type'), ['web_api', 'hybrid'], true)), 'nullable', 'string', 'max:80'],
            'web_password' => 'nullable|string|max:255',
            'connection_type' => 'required|string|in:web_api,snmp,telnet,hybrid',
            'vendor' => 'nullable|string|max:100',
            'model' => 'required|string|max:100',
            'driver_key' => 'nullable|string|max:120',
            'total_pon_ports' => 'nullable|integer|between:1,256',
            'pon_ports' => 'nullable|string|max:4000',
            'snmp_port' => [Rule::requiredIf($request->input('connection_type') === 'snmp'), 'nullable', 'integer', 'between:1,65535'],
            'snmp_community' => [Rule::requiredIf($request->input('connection_type') === 'snmp'), 'nullable', 'string', 'max:120'],
            'notes' => 'nullable|string|max:1000',
        ]);

        if (($validated['connection_type'] ?? null) === 'snmp' && !PlanQuotaService::hasFeature($tenant, 'snmp')) {
            return PlanQuotaService::denyResponse($request, PlanQuotaService::featureLockedMessage($tenant, 'snmp'));
        }

        $driver = OltDriver::with('vendor')->where('is_active', true)->findOrFail($validated['olt_driver_id']);
        $modelRecord = $driver->models()->where('model_name', $validated['model'])->first();
        if (!$modelRecord) {
            throw \Illuminate\Validation\ValidationException::withMessages(['model' => __('Selected model is not registered for the selected OLT driver.')]);
        }
        if ($modelRecord->pon_port_count === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['model' => __('The selected catalog model has no PON port count configured.')]);
        }

        $olt->name = $validated['name'];
        if (array_key_exists('router_id', $validated)) {
            $olt->router_id = $validated['router_id'] ?: null;
        }
        $olt->ip_address = $validated['ip_address'];
        if (array_key_exists('web_port', $validated)) {
            $olt->web_port = $validated['web_port'] ?: 80;
        }
        if (array_key_exists('web_username', $validated) && $validated['web_username'] !== null) {
            $olt->web_username = $validated['web_username'];
        }
        if (!empty($validated['web_password'])) {
            $olt->web_password = $validated['web_password'];
        }
        if (array_key_exists('connection_type', $validated) && $validated['connection_type'] !== null) {
            $olt->connection_type = $validated['connection_type'];
        }
        $olt->vendor = $driver->vendor?->name;
        $olt->model = $modelRecord->model_name;
        $olt->driver_key = $driver->driver_key;
        $olt->olt_driver_id = $driver->id;
        $olt->total_pon_ports = $modelRecord->pon_port_count;
        if ($request->has('pon_ports')) {
            $olt->pon_port_map = $this->parsePonPorts($validated['pon_ports'] ?? '');
        }
        if (array_key_exists('snmp_port', $validated)) {
            $olt->snmp_port = $validated['snmp_port'] ?: 161;
        }
        if (array_key_exists('snmp_community', $validated) && $validated['snmp_community'] !== null) {
            $olt->snmp_community = $validated['snmp_community'];
        }
        if (array_key_exists('notes', $validated)) {
            $olt->notes = $validated['notes'];
        }
        $olt->save();

        // A changed endpoint or model must never reuse the previous protocol
        // detection result or authentication session.
        foreach (array_unique([
            [$previousIp, $previousPort],
            [$olt->ip_address, (int) ($olt->web_port ?: 80)],
        ], SORT_REGULAR) as [$cacheIp, $cachePort]) {
            Cache::forget("olt_driver_{$cacheIp}_{$cachePort}");
            Cache::forget("olt_proto_{$cacheIp}_{$cachePort}");
        }

        SyncSingleOlt::dispatch($olt->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('OLT device updated successfully.'),
                'olt' => $olt,
                'redirect' => route('tenant.network.olt')
            ]);
        }

        return redirect()->route('tenant.network.olt')->with('success', __('OLT device updated successfully.'));
    }

    /**
     * Delete an OLT Gateway & associated ONUs
     */
    public function destroy(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        TenantOnu::where('olt_id', $olt->id)->delete();
        $olt->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('OLT device and client inventory removed successfully.'),
                'redirect' => route('tenant.network.olt')
            ]);
        }

        return redirect()->route('tenant.network.olt')->with('success', __('OLT device removed successfully.'));
    }

    /**
     * Live Test Connection probe
     */
    public function testConnection(Request $request)
    {
        $tenant = Auth::user()?->tenant;
        $oltId = $request->input('olt_id');

        if ($oltId) {
            $olt = TenantOlt::where('tenant_id', $tenant->id)->find($oltId);
            if (!$olt) {
                return response()->json(['success' => false, 'message' => __('OLT device not found.')], 404);
            }
            $ip = $olt->ip_address;
            $port = (int) ($olt->web_port ?: 80);
            $username = $olt->web_username ?: 'root';
            $password = $olt->decrypted_web_password ?: 'admin';
        } else {
            $validated = $request->validate([
                'ip_address' => 'required|string', 'web_port' => 'required|integer|between:1,65535', 'web_username' => 'required|string', 'web_password' => 'required|string', 'olt_driver_id' => 'required|integer', 'model' => 'required|string',
            ]);
            $ip = $validated['ip_address'];
            $port = (int) $validated['web_port'];
            $username = $validated['web_username'];
            $password = $validated['web_password'];
            $driver = OltDriver::with('vendor')->where('is_active', true)->where('is_verified', true)->find($validated['olt_driver_id']);
            if (!$driver || !$driver->driver_class || !class_exists($driver->driver_class) || !$driver->models()->where('model_name', $validated['model'])->exists()) return response()->json(['success' => false, 'message' => __('Selected driver and model are not verified for runtime use.')], 422);
        }

        $result = $this->oltApiService->testConnection($ip, $port, $username, $password);
        return response()->json($result);
    }

    /**
     * Synchronize live OLT hardware data & all ONUs to database
     */
    public function sync(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        $res = $this->oltApiService->syncOlt($olt, 'manual');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($res);
        }

        if ($res['success']) {
            return back()->with('success', $res['message'] ?? __('OLT synchronized successfully.'));
        }

        return back()->with('error', $res['message'] ?? __('OLT synchronization failed.'));
    }

    /** Queue a retry without blocking the browser request. */
    public function retrySync(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);
        \App\Jobs\SyncSingleOlt::dispatch($olt->id, 'manual_retry');

        return response()->json([
            'success' => true,
            'state' => 'queued',
            'message' => __('OLT synchronization retry queued.'),
        ], 202);
    }

    /**
     * Remote Reboot an ONU via OLT
     */
    public function rebootOnu(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);
        $validated = $request->validate([
            'pon_port' => 'required|string',
            'onu_id' => 'required|integer|min:1',
        ]);

        $success = $this->oltApiService->rebootOnu($olt, $validated['pon_port'], (int)$validated['onu_id']);
        if ($success) {
            return response()->json([
                'success' => true,
                'message' => __('ONU :pon::onu reboot command sent successfully.', [
                    'pon' => $validated['pon_port'],
                    'onu' => $validated['onu_id'],
                ]),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('Failed to reboot ONU. Check OLT connectivity.'),
        ], 500);
    }

    /**
     * Fetch newly discovered unregistered ONUs (Auto-find)
     */
    public function autofind(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->oltApiService->prepareDriver($olt);

        $list = $this->oltApiService->getAutoFindOnus(
            $olt->ip_address,
            $olt->web_port ?: 80,
            $olt->web_username ?: 'root',
            $olt->decrypted_web_password ?: 'admin'
        );

        return response()->json([
            'success' => true,
            'count' => count($list),
            'autofind_onus' => $list,
        ]);
    }

    /**
     * Live Telemetry JSON for frontend polling
     */
    public function telemetry(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->oltApiService->prepareDriver($olt);

        $deviceStatus = $this->oltApiService->getDeviceStatus(
            $olt->ip_address,
            $olt->web_port ?: 80,
            $olt->web_username ?: 'root',
            $olt->decrypted_web_password ?: 'admin'
        );
        $alarms = $this->oltApiService->getActiveAlarms(
            $olt->ip_address,
            $olt->web_port ?: 80,
            $olt->web_username ?: 'root',
            $olt->decrypted_web_password ?: 'admin'
        );

        $rawUp = (int) ($deviceStatus['UpTime'] ?? 0);
        $uptimeSeconds = $rawUp > 10000000 ? (int) floor($rawUp / 1000) : $rawUp;

        return response()->json([
            'success' => true,
            'status' => $olt->status,
            'uptime' => $olt->uptime,
            'uptime_seconds' => $uptimeSeconds,
            'active_alarms_count' => count($alarms),
            'device_status' => $deviceStatus,
            'last_sync' => $olt->last_sync_at?->diffForHumans() ?? __('Never'),
        ]);
    }

    /**
     * Real-time Port Statistics and Physical Port Status for OLT
     */
    public function portStats(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->oltApiService->prepareDriver($olt);

        $ports = $this->oltApiService->getPortInfo(
            $olt->ip_address,
            $olt->web_port ?: 80,
            $olt->web_username ?: 'root',
            $olt->decrypted_web_password ?: 'admin'
        );

        $portIndex = $request->input('port_index');
        if (!$portIndex) {
            if (!empty($ports['xge'])) {
                foreach ($ports['xge'] as $x) {
                    if (($x['Status'] ?? 0) === 2) {
                        $portIndex = $x['Index'];
                        break;
                    }
                }
            }
            if (!$portIndex && !empty($ports['gpon'][0]['Index'])) {
                $portIndex = $ports['gpon'][0]['Index'];
            }
            if (!$portIndex && !empty($ports['geCopper'][0]['Index'])) {
                $portIndex = $ports['geCopper'][0]['Index'];
            }
        }

        $stats = [];
        if ($portIndex) {
            $stats = $this->oltApiService->getPortStatistics(
                $olt->ip_address,
                $olt->web_port ?: 80,
                $olt->web_username ?: 'root',
                $olt->decrypted_web_password ?: 'admin',
                $portIndex
            );
        }

        return response()->json([
            'success' => true,
            'olt_id' => $olt->id,
            'olt_name' => $olt->name,
            'ports' => $ports,
            'selected_index' => (int) $portIndex,
            'stats' => $stats,
            'timestamp' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Clear / Reset Port Statistics Counters on OLT
     */
    public function resetPortStats(Request $request, $id)
    {
        $tenant = Auth::user()?->tenant;
        $olt = TenantOlt::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->oltApiService->prepareDriver($olt);

        $portIndex = $request->input('port_index');
        if (!$portIndex) {
            return response()->json(['success' => false, 'message' => __('Port index is required.')], 422);
        }

        $ok = $this->oltApiService->resetPortStatistics(
            $olt->ip_address,
            $olt->web_port ?: 80,
            $olt->web_username ?: 'root',
            $olt->decrypted_web_password ?: 'admin',
            $portIndex
        );

        return response()->json([
            'success' => $ok,
            'message' => $ok ? __('Port statistics cleared successfully!') : __('Failed to clear port statistics.')
        ]);
    }
    private function parsePonPorts(string $input): array
    {
        $map = [];
        foreach (preg_split('/\R/', trim($input)) as $line) {
            if (trim($line) === '') continue;
            $parts = array_map('trim', explode('=', $line));
            $port = $parts[0];
            $index = $parts[1] ?? null;
            if (count($parts) > 2 || strlen($port) > 20 || !preg_match('/^\d+(?:\/\d+){0,3}$/', $port)
                || array_key_exists($port, $map) || ($index !== null && (!ctype_digit($index) || (float) $index < 1 || (float) $index > 4294967295))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['pon_ports' => __('Enter valid, unique PON addresses, one per line.')]);
            }
            $map[$port] = $index;
        }
        if (count($map) > 64) {
            throw \Illuminate\Validation\ValidationException::withMessages(['pon_ports' => __('Enter valid, unique PON addresses, one per line.')]);
        }
        return $map;
    }
}
