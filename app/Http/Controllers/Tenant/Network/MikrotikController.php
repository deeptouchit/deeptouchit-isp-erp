<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\NetworkAuditLog;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRoute;
use App\Models\TenantRouter;
use App\Models\TenantNas;
use App\Services\Audit\TenantAuditService;
use App\Services\Billing\PlanQuotaService;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use App\Services\Network\RadiusCoaProbe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MikrotikController extends Controller
{
    protected MikrotikApiService $apiService;

    protected RadiusService $radiusService;

    public function __construct(MikrotikApiService $apiService, RadiusService $radiusService, protected TenantAuditService $auditService)
    {
        $this->apiService = $apiService;
        $this->radiusService = $radiusService;
    }

    /**
     * Helper to get tenant with ownership check.
     */
    protected function getTenant()
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        if (! $tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        if (! $tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        return $tenant;
    }

    /**
     * Find router belonging to active tenant.
     */
    protected function findTenantRouter($id): TenantRouter
    {
        $tenant = $this->getTenant();

        return TenantRouter::where('tenant_id', $tenant->id)->findOrFail($id);
    }

    /**
     * Resolve public server IP / domain for client script generation.
     */
    protected function resolveServerPublicIp(): string
    {
        $host = request()->getHost();
        if ($host && ! in_array($host, ['127.0.0.1', 'localhost', '10.70.0.1', '10.70.0.2'])) {
            return $host;
        }

        return '103.59.177.136';
    }

    /**
     * Display a listing of MikroTik Routers.
     */
    public function index(Request $request)
    {
        $tenant = $this->getTenant();
        $query = TenantRouter::where('tenant_id', $tenant->id)->withCount(['olts', 'nasClients']);

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($request->filled('status') && in_array($request->status, ['online', 'offline', 'error', 'pending'])) {
            $query->where('status', $request->status);
        }

        // Active / Enabled Filter
        if ($request->filled('active')) {
            if ($request->active === '1' || $request->active === 'active') {
                $query->where('is_active', true);
            } elseif ($request->active === '0' || $request->active === 'disabled') {
                $query->where('is_active', false);
            }
        }

        // Connection Type Filter
        if ($request->filled('connection_type') && in_array($request->connection_type, ['api', 'radius', 'hybrid'])) {
            $query->where('connection_type', $request->connection_type);
        }

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $routers = $query->latest('id')->paginate($perPage)->withQueryString();

        // High-level fleet metrics
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $activeRouters = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', true)->count();
        $disabledRouters = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', false)->count();
        $onlineRouters = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $offlineRouters = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'offline')->count();
        $avgCpu = TenantRouter::where('tenant_id', $tenant->id)->whereNotNull('cpu_load')->avg('cpu_load');
        $serverIp = $this->resolveServerPublicIp();

        // Plan Quota Resolution
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $mikrotikQuota = $plan ? (int) $plan->mikrotik_limit : 2;
        $quotaRemaining = max(0, $mikrotikQuota - $totalRouters);
        $isQuotaReached = ($mikrotikQuota > 0 && $totalRouters >= $mikrotikQuota);

        return view('tenant.network.mikrotik', compact(
            'tenant',
            'plan',
            'routers',
            'totalRouters',
            'activeRouters',
            'disabledRouters',
            'onlineRouters',
            'offlineRouters',
            'avgCpu',
            'serverIp',
            'mikrotikQuota',
            'quotaRemaining',
            'isQuotaReached'
        ));
    }

    /**
     * Show the form for creating a new MikroTik router.
     */
    public function create(Request $request)
    {
        $tenant = $this->getTenant();
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $mikrotikQuota = $plan ? (int) $plan->mikrotik_limit : 2;
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $isQuotaReached = ($mikrotikQuota > 0 && $totalRouters >= $mikrotikQuota);

        $serverIp = $this->resolveServerPublicIp();
        $defaultMode = $request->query('mode', 'radius');

        return view('tenant.network.mikrotik_create', compact(
            'tenant',
            'plan',
            'mikrotikQuota',
            'totalRouters',
            'isQuotaReached',
            'serverIp',
            'defaultMode'
        ));
    }

    /**
     * Store a newly created MikroTik router.
     */
    public function store(Request $request)
    {
        $tenant = $this->getTenant();

        // Enforce ISP Tenant Plan MikroTik Quota & RADIUS Feature Gate via PlanQuotaService
        $mikrotikQuotaCheck = PlanQuotaService::checkQuota($tenant, 'mikrotik');
        if (! $mikrotikQuotaCheck['allowed']) {
            return PlanQuotaService::denyResponse($request, $mikrotikQuotaCheck['message']);
        }

        $mode = strtolower((string) $request->input('connection_type', 'radius'));
        if (in_array($mode, ['radius', 'hybrid'], true) && ! PlanQuotaService::hasFeature($tenant, 'radius')) {
            return PlanQuotaService::denyResponse(
                $request,
                PlanQuotaService::featureLockedMessage($tenant, 'radius')
            );
        }

        $rules = [
            'name' => 'required|string|max:100',
            'ip_address' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                $host = trim((string) $value);
                $validHostname = preg_match('/^(?=.{1,253}$)(?!-)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $host) === 1;
                if (filter_var($host, FILTER_VALIDATE_IP) === false && ! $validHostname) {
                    $fail(__('Enter a valid IPv4/IPv6 address or hostname.'));
                }
            }],
            'radius_host' => 'nullable|string|max:255',
            'connection_type' => 'required|in:api,radius,hybrid',
            'model' => 'nullable|string|max:255',
            'coa_port' => 'nullable|integer|min:1|max:65535',
            'is_active' => 'nullable|boolean',
        ];

        if ($mode === 'radius' || $mode === 'hybrid') {
            $rules['radius_secret'] = 'required|string|max:255';
        }

        if ($mode === 'api') {
            $rules['api_port'] = 'required|integer|min:1|max:65535';
            $rules['username'] = 'required|string|max:100';
            $rules['password'] = 'required|string|max:255';
            $rules['use_ssl'] = 'nullable|boolean';
        } else {
            $rules['api_port'] = 'nullable|integer|min:1|max:65535';
            $rules['username'] = 'nullable|string|max:100';
            $rules['password'] = 'nullable|string|max:255';
            $rules['use_ssl'] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);

        $validated['connection_type'] = $mode;
        if (in_array($mode, ['api', 'hybrid'], true)) {
            $validated['api_port'] = (int) $validated['api_port'];
        } else {
            $validated['api_port'] = null;
            $validated['username'] = null;
            $validated['password'] = null;
            $validated['use_ssl'] = false;
        }

        $validated['tenant_id'] = $tenant->id;
        $validated['radius_host'] = ! empty($validated['radius_host']) ? trim($validated['radius_host']) : null;
        $validated['model'] = $request->input('model');
        $validated['coa_port'] = $request->input('coa_port', 3799);
        $validated['use_ssl'] = $request->boolean('use_ssl');
        $isActive = $request->boolean('is_active', true);
        $validated['is_active'] = $isActive;
        $validated['status'] = $isActive ? 'pending' : 'offline';

        $router = TenantRouter::create($validated);

        // Synchronize FreeRADIUS NAS table
        $radiusSync = $this->radiusService->syncNasClients($tenant);
        if ($radiusSync === false || (is_array($radiusSync) && (($radiusSync['success'] ?? true) === false))) {
            $router->delete();
            return redirect()->route('tenant.network.mikrotik')->with('error', __('Router was not created because NAS synchronization failed.'));
        }

        // Attempt immediate background / instant test if requested and active
        if ($isActive && $request->boolean('test_immediately') && $router->connection_type !== 'radius') {
            $this->apiService->syncRouter($router);
        }

        return redirect()->route('tenant.network.mikrotik')
            ->with('success', __("MikroTik Gateway ':name' added successfully.", ['name' => $router->name]));
    }

    /**
     * Deep-dive show view with real-time diagnostics, interfaces, and scripts.
     */
    public function show($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        $pppoeBaseQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->where('router_id', $router->id)
            ->where('connection_type', 'pppoe');
        $hotspotBaseQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->where('router_id', $router->id)
            ->where('connection_type', 'hotspot');

        $dbCounts = [
            'pppoe_total' => (clone $pppoeBaseQuery)->count(),
            'pppoe_online' => (clone $pppoeBaseQuery)->where('online_status', 'online')->count(),
            'hotspot_total' => (clone $hotspotBaseQuery)->count(),
            'hotspot_online' => (clone $hotspotBaseQuery)->where('online_status', 'online')->count(),
            'ip_pools' => TenantIpPool::where('tenant_id', $tenant->id)->where('router_id', $router->id)->count(),
            'routes_static' => TenantRoute::where('tenant_id', $tenant->id)->where('router_id', $router->id)->count(),
        ];

        $recentLogs = NetworkAuditLog::where('tenant_id', $tenant->id)
            ->where('device_type', 'mikrotik')
            ->where('device_id', $router->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(function (NetworkAuditLog $log) {
                return [
                    'time' => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '--',
                    'level' => $log->status === 'failed' || $log->status === 'error' ? 'error' : ($log->status === 'warning' ? 'warning' : 'info'),
                    'topics' => $log->action,
                    'message' => $log->response_summary ?: $log->action,
                ];
            })
            ->values();

        return view('tenant.network.mikrotik_show', compact(
            'tenant',
            'router',
            'dbCounts',
            'recentLogs'
        ));
    }

    /**
     * Show the form for editing an existing MikroTik router.
     */
    public function edit($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);
        $serverIp = $this->resolveServerPublicIp();

        return view('tenant.network.mikrotik_edit', compact(
            'tenant',
            'router',
            'serverIp'
        ));
    }

    /**
     * Update an existing MikroTik Router.
     */
    public function update(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);
        $previousState = $router->getOriginal();
        $mode = strtolower((string) $request->input('connection_type', $router->connection_type ?: 'radius'));

        $rules = [
            'name' => 'required|string|max:100',
            'ip_address' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                $host = trim((string) $value);
                $validHostname = preg_match('/^(?=.{1,253}$)(?!-)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $host) === 1;
                if (filter_var($host, FILTER_VALIDATE_IP) === false && ! $validHostname) {
                    $fail(__('Enter a valid IPv4/IPv6 address or hostname.'));
                }
            }],
            'radius_host' => 'nullable|string|max:255',
            'connection_type' => 'required|in:api,radius,hybrid',
            'model' => 'nullable|string|max:255',
            'coa_port' => 'nullable|integer|min:1|max:65535',
            'is_active' => 'nullable|boolean',
            'api_port' => 'nullable|integer|min:1|max:65535',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:255',
            'radius_secret' => 'nullable|string|max:255',
            'use_ssl' => 'nullable|boolean',
        ];

        $validated = $request->validate($rules);

        if (in_array($mode, ['api', 'hybrid'], true)) {
            $request->validate([
                'api_port' => 'required|integer|min:1|max:65535',
                'username' => 'required|string|max:100',
            ]);
            if ($mode === 'api' && ! $request->filled('password') && empty($router->decrypted_password)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['password' => __('API password is required for this router.')]);
            }
        }
        if (in_array($mode, ['radius', 'hybrid'], true)
            && ! $request->filled('radius_secret')
            && empty($router->decrypted_radius_secret)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['radius_secret' => __('RADIUS shared secret is required for this mode.')]);
        }

        $router->name = $validated['name'];
        $router->ip_address = $validated['ip_address'];
        $router->radius_host = $validated['radius_host'] ?? null;
        $router->model = $request->input('model');
        $router->coa_port = $request->input('coa_port', $router->coa_port ?: 3799);

        if ($request->filled('radius_secret')) {
            $router->radius_secret = trim($request->input('radius_secret'));
        }

        if ($request->filled('password')) {
            $router->password = trim($request->input('password'));
        }

        if (in_array($mode, ['radius', 'hybrid'], true) && ! PlanQuotaService::hasFeature($tenant, 'radius')) {
            return PlanQuotaService::denyResponse(
                $request,
                PlanQuotaService::featureLockedMessage($tenant, 'radius')
            );
        }

        if ($mode === 'hybrid') {
            $router->connection_type = 'hybrid';
            $router->api_port = (int) $validated['api_port'];
            $router->username = $validated['username'];
            $router->use_ssl = $request->boolean('use_ssl');
        } elseif ($mode === 'api') {
            $router->connection_type = 'api';
            $router->api_port = (int) $validated['api_port'];
            $router->username = $validated['username'];
            $router->use_ssl = $request->boolean('use_ssl');
        } else {
            $router->connection_type = 'radius';
            $router->api_port = null;
            $router->username = null;
            $router->password = null;
            $router->use_ssl = false;
        }

        if ($request->has('is_active')) {
            $router->is_active = $request->boolean('is_active');
            if (! $router->is_active) {
                $router->status = 'offline';
            }
        }

        $router->save();

        // Synchronize FreeRADIUS NAS table
        $radiusSync = $this->radiusService->syncNasClients($tenant);
        if ($radiusSync === false || (is_array($radiusSync) && (($radiusSync['success'] ?? true) === false))) {
            $router->forceFill($previousState)->saveQuietly();
            return redirect()->route('tenant.network.mikrotik')->with('error', __('Router update was rolled back because NAS synchronization failed.'));
        }

        return redirect()->route('tenant.network.mikrotik')
            ->with('success', __("MikroTik Gateway ':name' updated successfully.", ['name' => $router->name]));
    }

    /**
     * Toggle router enabled / disabled status.
     */
    public function toggleStatus($id)
    {
        $router = $this->findTenantRouter($id);
        $router->is_active = ! $router->is_active;

        if (! $router->is_active) {
            $router->status = 'offline';
            $router->last_error = __('Router disabled by administrator.');
        } else {
            $router->last_error = null;
        }

        $router->save();

        $tenant = $this->getTenant();
        $this->radiusService->syncNasClients($tenant);

        $jsonMessage = $router->is_active
            ? __("Router ':name' is now enabled.", ['name' => $router->name])
            : __("Router ':name' is now disabled.", ['name' => $router->name]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $router->is_active,
                'message' => $jsonMessage,
            ]);
        }

        $flashMessage = $router->is_active
            ? __("MikroTik Gateway ':name' has been enabled successfully.", ['name' => $router->name])
            : __("MikroTik Gateway ':name' has been disabled successfully.", ['name' => $router->name]);

        return back()->with('success', $flashMessage);
    }

    /**
     * Remove router.
     */
    public function destroy($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);
        $dependencies = [
            'customers' => $router->customers()->count(),
            'nas_clients' => $router->nasClients()->count(),
            'olts' => $router->olts()->count(),
            'ip_pools' => TenantIpPool::where('tenant_id', $tenant->id)->where('router_id', $router->id)->count(),
            'packages' => TenantInternetPackage::where('tenant_id', $tenant->id)->where('router_id', $router->id)->count(),
        ];
        $linked = array_filter($dependencies);
        if ($linked !== []) {
            $this->auditService->log($tenant, 'router_delete_blocked', 'Router deletion blocked because dependent resources exist.', ['router_id' => $router->id, 'dependencies' => $dependencies]);

            return back()->with('error', __('This router has dependent customers, NAS, OLT, IP pool or package records. Remove or reassign them before deletion.'));
        }
        $name = $router->name;
        $router->delete();

        // Synchronize FreeRADIUS NAS table
        $this->radiusService->syncNasClients($tenant);
        $this->auditService->log($tenant, 'router_deleted', 'MikroTik router deleted.', ['router_id' => $id, 'router_name' => $name]);

        return redirect()->route('tenant.network.mikrotik')
            ->with('success', __("MikroTik Gateway ':name' deleted successfully.", ['name' => $name]));
    }

    /**
     * Test connection credentials via AJAX.
     */
    public function testConnection(Request $request)
    {
        $request->validate([
            'ip_address' => 'required|ip',
            'api_port' => 'required|integer|min:1|max:65535',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string',
            'router_id' => 'nullable|integer',
        ]);

        $ip = $request->ip_address;
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE) === false
            || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) !== false) {
            // Private router IPs are valid for ISP deployments; explicitly reject
            // loopback, link-local, multicast and unspecified addresses only.
            $packed = inet_pton($ip);
            $isUnsafe = $packed === false || $ip === '0.0.0.0' || $ip === '::'
                || str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.')
                || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE) === false;
            if ($isUnsafe) {
                return response()->json(['success' => false, 'message' => __('The supplied router address is not allowed.')], 422);
            }
        }

        $password = $request->input('password');

        // If password wasn't provided, check if router_id is given to use saved password
        if (empty($password) && $request->filled('router_id')) {
            $router = $this->findTenantRouter($request->router_id);
            $password = $router->decrypted_password;
        }

        $result = $this->apiService->testConnection(
            $ip,
            (int) $request->api_port,
            $request->username,
            $password ?: '',
            $request->boolean('use_ssl'),
            4
        );

        $this->auditService->log($this->getTenant(), 'router_api_tested', 'MikroTik API connection test executed.', ['router_id' => $request->input('router_id'), 'ip_address' => $ip, 'success' => (bool) ($result['success'] ?? false)]);

        return response()->json($result);
    }

    /** Test the router's RADIUS CoA endpoint with an authenticated RFC 5176 probe. */
    public function testRadiusConnection(Request $request, RadiusCoaProbe $probe)
    {
        $tenant = $this->getTenant();
        $router = $request->filled('router_id') ? $this->findTenantRouter($request->router_id) : null;
        $validated = $request->validate([
            'router_id' => 'nullable|integer',
            'ip_address' => 'required|string|max:255',
            'radius_secret' => 'nullable|string|max:255',
            'coa_port' => 'required|integer|min:1|max:65535',
        ]);
        $secret = trim((string) ($validated['radius_secret'] ?? '')) ?: ($router?->decrypted_radius_secret ?: '');
        if ($secret === '') {
            return response()->json(['success' => false, 'message' => __('RADIUS shared secret is required.')], 422);
        }

        $nas = new TenantNas([
            'tenant_id' => $tenant->id,
            'nasname' => $validated['ip_address'],
            'secret' => $secret,
            'coa_port' => $validated['coa_port'],
        ]);
        $result = $probe->check($nas);
        $messages = [
            'ack' => __('Authenticated RADIUS CoA acknowledgement received.'),
            'nak' => __('RADIUS endpoint responded, but rejected the diagnostic request.'),
            'timeout' => __('RADIUS endpoint timed out. Check firewall, port and service.'),
            'socket_error' => __('RADIUS CoA socket could not be opened.'),
            'invalid_config' => __('Invalid RADIUS endpoint configuration.'),
        ];
        $success = in_array($result, ['ack', 'nak'], true);
        $this->auditService->log($tenant, 'router_radius_tested', 'Router RADIUS CoA diagnostic executed.', [
            'router_id' => $router?->id, 'ip_address' => $validated['ip_address'], 'result' => $result,
        ]);
        return response()->json(['success' => $success, 'result' => $result, 'message' => $messages[$result] ?? __('RADIUS diagnostic failed.')], $success ? 200 : 422);
    }

    /**
     * Live sync router status and metrics into database.
     */
    public function sync($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        if (! $router->is_active) {
            return back()->with('error', __("Cannot sync disabled router ':name'. Please enable it first.", ['name' => $router->name]));
        }

        if ($router->connection_type === 'radius') {
            $this->radiusService->syncNasClients($tenant);
            $res = $this->apiService->syncRouter($router);
            $this->auditService->log($tenant, 'router_radius_sync', 'Router and FreeRADIUS synchronization executed.', ['router_id' => $router->id, 'success' => (bool) ($res['success'] ?? false)]);
            if ($res['success']) {
                return back()->with('success', __("RADIUS Gateway ':name' synchronized with FreeRADIUS NAS table & RouterOS API.", ['name' => $router->name]));
            }

            return back()->with('warning', __('FreeRADIUS NAS synchronized, but router is unreachable via API: :message', ['message' => $res['message']]));
        }

        $result = $this->apiService->syncRouter($router);
        $this->auditService->log($tenant, 'router_api_sync', 'MikroTik API synchronization executed.', ['router_id' => $router->id, 'success' => (bool) ($result['success'] ?? false)]);

        if ($result['success']) {
            return back()->with('success', __('Live sync completed: :message', ['message' => $result['message']]));
        }

        return back()->with('error', __('Sync failed: :message', ['message' => $result['message']]));
    }

    /**
     * Fetch interfaces via AJAX.
     */
    public function interfaces($id)
    {
        $router = $this->findTenantRouter($id);
        $res = $this->apiService->getInterfaces($router);

        return response()->json($res);
    }

    /**
     * Fetch active PPPoE sessions via AJAX.
     */
    public function sessions($id)
    {
        $router = $this->findTenantRouter($id);
        $res = $this->apiService->getActivePppoe($router);

        return response()->json($res);
    }

    /**
     * Reboot router safely.
     */
    public function reboot(Request $request, $id)
    {
        $router = $this->findTenantRouter($id);

        if (! $router->is_active) {
            $msg = __("Cannot reboot disabled router ':name'.", ['name' => $router->name]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $success = $this->apiService->reboot($router);

        if ($success) {
            $router->update(['status' => 'offline', 'last_error' => __('Reboot command initiated.')]);
            $msg = __("Reboot signal sent to router ':name'. System is restarting.", ['name' => $router->name]);
            $this->auditService->log($this->getTenant(), 'router_reboot_requested', 'MikroTik router reboot requested.', ['router_id' => $router->id]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        }

        $err = __('Failed to send reboot signal: :error', [
            'error' => $this->apiService->getLastError() ?: __('Check router API connection and credentials'),
        ]);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $err], 400);
        }

        return back()->with('error', $err);
    }

    /**
     * Real-time live telemetry stream for router deep-dive dashboard.
     */
    public function trafficStream(Request $request, $id)
    {
        $router = $this->findTenantRouter($id);
        abort_unless($router->is_active && $router->connection_type !== 'radius', 409);
        $interface = $request->validate(['interface' => ['required', 'string', 'max:128', 'regex:/^[^\r\n\x00]+$/u']])['interface'];

        return response()->stream(function () use ($router, $interface) {
            foreach ($this->apiService->trafficSamples($router, $interface) as $sample) {
                echo 'data: '.json_encode($sample)."\n\n";
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();
            }
        }, 200, ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'no-store', 'X-Accel-Buffering' => 'no']);
    }

    public function telemetry($id)
    {
        $router = $this->findTenantRouter($id);

        if (! $router->is_active) {
            return response()->json([
                'success' => false,
                'is_active' => false,
                'status' => 'disabled',
                'message' => __('Router gateway is disabled. Real-time telemetry is paused.'),
                'latency_ms' => 0,
                'identity' => $router->name,
                'cpu_load' => null,
                'free_memory' => null,
                'total_memory' => null,
                'uptime' => $router->uptime,
                'model' => $router->model,
                'ros_version' => $router->ros_version,
                'last_sync_at' => __('Disabled'),
                'last_sync_human' => __('Disabled'),
                'last_error' => __('Router gateway disabled by administrator'),
            ]);
        }

        $res = $this->apiService->syncRouter($router);

        $traffic = null;
        if (($res['success'] ?? false) && request()->filled('traffic_interface')) {
            $trafficRes = $this->apiService->getInterfaceTraffic($router, (string) request('traffic_interface'));
            if ($trafficRes['success'] ?? false) {
                $traffic = [
                    'interface' => $trafficRes['interface'],
                    'rx_bps' => $trafficRes['rx_bps'] ?? 0,
                    'tx_bps' => $trafficRes['tx_bps'] ?? 0,
                    'timestamp' => now()->format('H:i:s'),
                ];
            }
        }

        return response()->json([
            'success' => $res['success'],
            'message' => $res['message'] ?? '',
            'latency_ms' => $res['latency_ms'] ?? 0,
            'identity' => $res['identity'] ?? $router->name,
            'status' => $router->status,
            'cpu_load' => $router->cpu_load,
            'free_memory' => $router->free_memory,
            'total_memory' => $router->total_memory,
            'uptime' => $router->uptime,
            'model' => $router->model,
            'board_name' => $res['board_name'] ?? null,
            'serial_number' => $res['serial_number'] ?? null,
            'license_level' => $res['license_level'] ?? null,
            'temperature' => $res['temperature'] ?? null,
            'ros_version' => $router->ros_version,
            'architecture' => $res['architecture'] ?? null,
            'cpu_count' => $res['cpu_count'] ?? null,
            'cpu_frequency' => $res['cpu_frequency'] ?? null,
            'free_hdd' => $res['free_hdd'] ?? null,
            'total_hdd' => $res['total_hdd'] ?? null,
            'traffic' => $traffic,
            'last_sync_at' => $router->last_sync_at ? $router->last_sync_at->format('H:i:s') : null,
            'last_sync_human' => $router->last_sync_at ? $router->last_sync_at->diffForHumans() : __('Never synced'),
            'last_error' => $router->last_error,
        ]);
    }

    /**
     * Fetch live overview snapshot (counts, traffic, recent logs) from RouterOS API with safe DB audit log fallback.
     */
    public function overviewSnapshot(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        $snapshot = $this->apiService->getOverviewSnapshot($router, $request->query('interface'));
        if ($snapshot['success'] ?? false) {
            return response()->json(array_merge($snapshot, ['source' => 'router_api']));
        }

        $auditLogs = NetworkAuditLog::where('tenant_id', $tenant->id)
            ->where('device_type', 'mikrotik')
            ->where('device_id', $router->id)
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (NetworkAuditLog $log) => [
                'time' => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '--',
                'level' => $log->status === 'failed' || $log->status === 'error' ? 'error' : ($log->status === 'warning' ? 'warning' : 'info'),
                'topics' => $log->action,
                'message' => $log->response_summary ?: $log->action,
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => false,
            'source' => 'database',
            'message' => $snapshot['message'] ?? __('RouterOS API unreachable.'),
            'logs' => $auditLogs,
        ]);
    }

    /**
     * Trigger a RouterOS backup save on the device.
     */
    public function backup($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        if (! $router->is_active) {
            return response()->json(['success' => false, 'message' => __('Cannot backup disabled router.')], 422);
        }

        $res = $this->apiService->createBackup($router);
        NetworkAuditLog::record(
            'router_backup',
            'mikrotik',
            $router->name,
            ($res['success'] ?? false) ? 'success' : 'failed',
            '/system/backup/save',
            $res['message'] ?? 'Backup triggered',
            $tenant->id,
            $router->id
        );
        $this->auditService->log($tenant, 'router_backup', 'MikroTik router backup requested.', [
            'router_id' => $router->id,
            'success' => (bool) ($res['success'] ?? false),
        ]);

        return response()->json($res, ($res['success'] ?? false) ? 200 : 400);
    }

    /**
     * Export non-secret RouterOS configuration snapshot (.rsc).
     */
    public function exportConfig($id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        $res = $this->apiService->exportConfiguration($router);
        $this->auditService->log($tenant, 'router_config_export', 'MikroTik router configuration exported.', [
            'router_id' => $router->id,
            'success' => (bool) ($res['success'] ?? false),
        ]);

        if (! ($res['success'] ?? false)) {
            return back()->with('error', $res['message'] ?? __('Unable to export configuration from RouterOS API.'));
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '-', strtolower($router->name)) ?: 'router';
        $filename = "{$safeSlug}-config-".now()->format('Ymd-His').'.rsc';

        return response($res['content'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Shutdown router safely.
     */
    public function shutdown(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $router = $this->findTenantRouter($id);

        if (! $router->is_active) {
            $msg = __("Cannot shutdown disabled router ':name'.", ['name' => $router->name]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $success = $this->apiService->shutdown($router);
        if ($success) {
            $router->update(['status' => 'offline', 'last_error' => __('Shutdown command initiated.')]);
            $msg = __("Shutdown signal sent to router ':name'.", ['name' => $router->name]);
            NetworkAuditLog::record('router_shutdown', 'mikrotik', $router->name, 'warning', '/system/shutdown', $msg, $tenant->id, $router->id);
            $this->auditService->log($tenant, 'router_shutdown_requested', 'MikroTik router shutdown requested.', ['router_id' => $router->id]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        }

        $err = __('Failed to send shutdown signal: :error', [
            'error' => $this->apiService->getLastError() ?: __('Check router API connection and credentials'),
        ]);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $err], 400);
        }

        return back()->with('error', $err);
    }
}
