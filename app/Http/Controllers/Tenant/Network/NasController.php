<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\NetworkAuditLog;
use App\Models\TenantCustomer;
use App\Models\TenantNas;
use App\Models\TenantRouter;
use App\Services\Billing\PlanQuotaService;
use App\Services\Network\RadiusService;
use App\Services\Audit\TenantAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class NasController extends Controller
{
    protected RadiusService $radiusService;

    public function __construct(RadiusService $radiusService)
    {
        $this->radiusService = $radiusService;
    }

    /**
     * Helper to get tenant with ownership check.
     */
    protected function getTenant(): \App\Models\Tenant
    {
        return Auth::user()?->tenant ?? abort(403);
    }

    /**
     * Find NAS belonging to active tenant.
     */
    protected function findTenantNas($id): TenantNas
    {
        $tenant = $this->getTenant();
        return TenantNas::where('tenant_id', $tenant->id)->findOrFail($id);
    }

    /**
     * Display NAS / Network Access Servers (RADIUS Clients).
     */
    public function index(Request $request)
    {
        $tenant = $this->getTenant();
        $request->validate([
            'search' => 'nullable|string|max:150', 'router_id' => 'nullable|integer',
            'active' => 'nullable|in:1,0,active,disabled', 'type' => 'nullable|string|max:30',
            'per_page' => 'nullable|integer|in:10,20,50,100',
        ]);
        $query = TenantNas::with('router')->where('tenant_id', $tenant->id);

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('shortname', 'like', "%{$search}%")
                  ->orWhere('nasname', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Linked Router Filter
        if ($request->filled('router_id')) {
            $query->where('router_id', $request->router_id);
        }

        // Active State Filter
        if ($request->filled('active')) {
            if ($request->active === '1' || $request->active === 'active') {
                $query->where('is_active', true);
            } elseif ($request->active === '0' || $request->active === 'disabled') {
                $query->where('is_active', false);
            }
        }

        // Vendor / Device Type Filter
        if ($request->filled('type') && in_array($request->type, ['mikrotik', 'cisco', 'juniper', 'huawei', 'accel-ppp', 'other'])) {
            $query->where('type', $request->type);
        }

        $perPage = (int)$request->input('per_page', 20);
        $nasList = $query->latest('id')->paginate($perPage)->withQueryString();

        // Executive Metrics
        $totalNas = TenantNas::where('tenant_id', $tenant->id)->count();
        $activeNas = TenantNas::where('tenant_id', $tenant->id)->where('is_active', true)->count();
        $disabledNas = TenantNas::where('tenant_id', $tenant->id)->where('is_active', false)->count();
        $linkedRoutersCount = TenantNas::where('tenant_id', $tenant->id)->whereNotNull('router_id')->count();
        $coaReadyCount = TenantNas::where('tenant_id', $tenant->id)->where('is_active', true)->whereNotNull('coa_port')->count();

        // Routers for 1-click import & filtering
        $tenantRouters = TenantRouter::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get();

        $radiusAllowed = PlanQuotaService::hasFeature($tenant, 'radius');

        $activeSessionsByNas = DB::table('radacct')
            ->where('tenant_id', $tenant->id)
            ->whereNull('acctstoptime')
            ->selectRaw('nasipaddress, COUNT(*) as total')
            ->groupBy('nasipaddress')
            ->pluck('total', 'nasipaddress');

        $syncedNasNames = DB::table('nas')
            ->where('tenant_id', $tenant->id)
            ->pluck('nasname')
            ->flip();

        return view('tenant.network.nas', compact(
            'tenant',
            'nasList',
            'totalNas',
            'activeNas',
            'disabledNas',
            'linkedRoutersCount',
            'coaReadyCount',
            'tenantRouters',
            'radiusAllowed',
            'activeSessionsByNas',
            'syncedNasNames'
        ));
    }

    /**
     * Show the form for creating a new NAS client.
     */
    public function create(Request $request)
    {
        $tenant = $this->getTenant();
        if (!PlanQuotaService::hasFeature($tenant, 'radius')) {
            return redirect()->route('tenant.network.nas')
                ->with('error', PlanQuotaService::featureLockedMessage($tenant, 'radius'));
        }
        $tenantRouters = TenantRouter::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get();
        $preselectedRouterId = $request->integer('router_id') ?: null;

        return view('tenant.network.nas_create', compact(
            'tenant',
            'tenantRouters',
            'preselectedRouterId'
        ));
    }

    /**
     * Store a newly created NAS client.
     */
    public function store(Request $request)
    {
        $tenant = $this->getTenant();
        if (!PlanQuotaService::hasFeature($tenant, 'radius')) {
            return PlanQuotaService::denyResponse($request, PlanQuotaService::featureLockedMessage($tenant, 'radius'));
        }

        $validated = $request->validate([
            'shortname' => 'required|string|max:32',
            'nasname' => [
                'required',
                'string',
                'ip',
                Rule::unique('tenant_nas')->where(fn($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'type' => 'required|in:mikrotik,cisco,juniper,huawei,accel-ppp,other',
            'ports' => 'required|integer|min:1|max:65535',
            'secret' => ['required_without:router_id', 'nullable', 'string', 'max:60', 'not_regex:/[\x00-\x1f\x7f]/'],
            'coa_port' => 'required|integer|min:1|max:65535',
            'server' => 'nullable|string|max:64|regex:/^[a-zA-Z0-9_.-]+$/D',
            'community' => 'nullable|string|max:50',
            'router_id' => [
                'nullable',
                Rule::exists('tenant_routers', 'id')->where(fn($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'is_active' => 'nullable|boolean',
            'description' => 'nullable|string|max:200',
        ]);

        $validated['tenant_id'] = $tenant->id;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $nas = $this->mutate($tenant, 'created', function () use ($validated, $tenant) {
            if (empty($validated['secret'])) {
                $validated['secret'] = TenantRouter::where('tenant_id', $tenant->id)
                    ->findOrFail($validated['router_id'])->decrypted_radius_secret;
                if (!$validated['secret']) {
                    throw ValidationException::withMessages(['secret' => __('RADIUS shared secret required.')]);
                }
            }
            if (TenantNas::where('tenant_id', $tenant->id)->where('nasname', $validated['nasname'])->exists()) {
                throw ValidationException::withMessages(['nasname' => __('validation.unique', ['attribute' => 'NAS IP'])]);
            }
            return TenantNas::create($validated);
        });

        return redirect()->route('tenant.network.nas')
            ->with('success', __("RADIUS NAS Client ':name' (:ip) registered successfully.", ['name' => $nas->shortname, 'ip' => $nas->nasname]));
    }

    /**
     * Display dedicated NAS client details page.
     */
    public function show($id)
    {
        $tenant = $this->getTenant();
        $nas = TenantNas::with('router')
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $radiusAllowed = PlanQuotaService::hasFeature($tenant, 'radius');
        $isSyncedInRadiusSql = DB::table('nas')
            ->where('tenant_id', $tenant->id)
            ->where('nasname', $nas->nasname)
            ->exists();

        $activeSessionsQuery = DB::table('radacct')
            ->where('tenant_id', $tenant->id)
            ->where('nasipaddress', $nas->nasname)
            ->whereNull('acctstoptime');

        $activeSessionsCount = (clone $activeSessionsQuery)->count();
        $activeSessions = (clone $activeSessionsQuery)
            ->select([
                'username',
                'framedipaddress',
                'callingstationid',
                'acctstarttime',
                'acctsessiontime',
                'acctinputoctets',
                'acctoutputoctets',
            ])
            ->orderByDesc('acctstarttime')
            ->limit(15)
            ->get();

        $trafficAggregate = (clone $activeSessionsQuery)
            ->selectRaw('COALESCE(SUM(acctinputoctets), 0) as total_in, COALESCE(SUM(acctoutputoctets), 0) as total_out')
            ->first();
        $activeUploadBytes = (int) ($trafficAggregate->total_in ?? 0);
        $activeDownloadBytes = (int) ($trafficAggregate->total_out ?? 0);

        $latestAcctRaw = DB::table('radacct')
            ->where('tenant_id', $tenant->id)
            ->where('nasipaddress', $nas->nasname)
            ->selectRaw('MAX(COALESCE(acctupdatetime, acctstarttime)) as last_pkt')
            ->value('last_pkt');
        $lastAccountingAt = $latestAcctRaw ? Carbon::parse($latestAcctRaw) : $nas->last_accounting_at;

        $auth24hAccept = 0;
        $auth24hReject = 0;
        $recentAuthLogs = collect();
        // Older FreeRADIUS schemas do not identify tenant/NAS in radpostauth.
        // Never issue an invalid query or expose another NAS's authentication logs.
        if (Schema::hasTable('radpostauth') && Schema::hasColumn('radpostauth', 'nasipaddress')) {
            $authQuery = DB::table('radpostauth')
                ->where('nasipaddress', $nas->nasname);
            if (Schema::hasColumn('radpostauth', 'tenant_id')) {
                $authQuery->where('tenant_id', $tenant->id);
            }
            $since24h = now()->subDay();
            $auth24hAccept = (clone $authQuery)->where('reply', 'Access-Accept')->where('authdate', '>=', $since24h)->count();
            $auth24hReject = (clone $authQuery)->where('reply', 'Access-Reject')->where('authdate', '>=', $since24h)->count();
            $recentAuthLogs = (clone $authQuery)
                ->select(['username', 'reply', 'authdate'])
                ->orderByDesc('authdate')->limit(10)->get();
        }

        $radiusSubscribersActive = DB::table('radcheck')
            ->where('tenant_id', $tenant->id)
            ->where('attribute', 'Cleartext-Password')
            ->distinct()
            ->count('username');
        $radiusSubscribersRejected = DB::table('radcheck')
            ->where('tenant_id', $tenant->id)
            ->where('attribute', 'Auth-Type')
            ->where('value', 'Reject')
            ->distinct()
            ->count('username');
        $radiusPackageGroups = DB::table('radgroupreply')
            ->where('tenant_id', $tenant->id)
            ->distinct()
            ->count('groupname');

        $linkedRouterStats = null;
        if ($nas->router_id) {
            $linkedRouterStats = [
                'total' => TenantCustomer::where('tenant_id', $tenant->id)->where('router_id', $nas->router_id)->count(),
                'active' => TenantCustomer::where('tenant_id', $tenant->id)->where('router_id', $nas->router_id)->where('status', 'active')->count(),
                'expired' => TenantCustomer::where('tenant_id', $tenant->id)->where('router_id', $nas->router_id)->where('status', 'expired')->count(),
                'suspended' => TenantCustomer::where('tenant_id', $tenant->id)->where('router_id', $nas->router_id)->where('status', 'suspended')->count(),
            ];
        }

        $recentNasAudits = NetworkAuditLog::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($nas) {
                $q->where(function ($sub) use ($nas) {
                    $sub->where('device_type', 'nas')
                        ->where(function ($d) use ($nas) {
                            $d->where('device_id', $nas->id)
                                ->orWhere('device_name', $nas->shortname);
                        });
                })->orWhere('action', 'like', '%nas%');
            })
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $radiusServerHost = $nas->router?->radius_host
            ?: config('radius.server')
            ?: config('app.radius_server_host')
            ?: request()->getHost();
        $resolvedIp = @gethostbyname($radiusServerHost);
        $radiusServerIp = ($resolvedIp && filter_var($resolvedIp, FILTER_VALIDATE_IP)) ? $resolvedIp : $radiusServerHost;

        return view('tenant.network.nas_show', compact(
            'tenant',
            'nas',
            'radiusAllowed',
            'isSyncedInRadiusSql',
            'activeSessionsCount',
            'activeSessions',
            'activeUploadBytes',
            'activeDownloadBytes',
            'lastAccountingAt',
            'auth24hAccept',
            'auth24hReject',
            'recentAuthLogs',
            'radiusSubscribersActive',
            'radiusSubscribersRejected',
            'radiusPackageGroups',
            'linkedRouterStats',
            'recentNasAudits',
            'radiusServerIp'
        ));
    }

    /**
     * Show the form for editing an existing NAS client.
     */
    public function edit($id)
    {
        $tenant = $this->getTenant();
        $nas = $this->findTenantNas($id);
        $tenantRouters = TenantRouter::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get();

        return view('tenant.network.nas_edit', compact(
            'tenant',
            'nas',
            'tenantRouters'
        ));
    }

    /**
     * Update an existing NAS client.
     */
    public function update(Request $request, $id)
    {
        $tenant = $this->getTenant();
        if (!PlanQuotaService::hasFeature($tenant, 'radius')) {
            return PlanQuotaService::denyResponse($request, PlanQuotaService::featureLockedMessage($tenant, 'radius'));
        }
        $nas = $this->findTenantNas($id);

        $validated = $request->validate([
            'shortname' => 'required|string|max:32',
            'nasname' => [
                'required',
                'string',
                'ip',
                Rule::unique('tenant_nas')->ignore($nas->id)->where(fn($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'type' => 'required|in:mikrotik,cisco,juniper,huawei,accel-ppp,other',
            'ports' => 'required|integer|min:1|max:65535',
            'secret' => ['nullable', 'string', 'max:60', 'not_regex:/[\x00-\x1f\x7f]/'],
            'coa_port' => 'required|integer|min:1|max:65535',
            'server' => 'nullable|string|max:64|regex:/^[a-zA-Z0-9_.-]+$/D',
            'community' => 'nullable|string|max:50',
            'router_id' => [
                'nullable',
                Rule::exists('tenant_routers', 'id')->where(fn($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'is_active' => 'nullable|boolean',
            'description' => 'nullable|string|max:200',
        ]);

        $nas = $this->mutate($tenant, 'updated', function () use ($id, $validated, $tenant) {
            $nas = $this->findTenantNas($id);
            if (TenantNas::where('tenant_id', $tenant->id)->where('nasname', $validated['nasname'])
                ->where('id', '!=', $id)->exists()) {
                throw ValidationException::withMessages(['nasname' => __('validation.unique', ['attribute' => 'NAS IP'])]);
            }
            if (empty($validated['community'])) {
                unset($validated['community']);
            }
            if (empty($validated['secret'])) {
                unset($validated['secret']);
                if ((int) ($validated['router_id'] ?? 0) !== (int) ($nas->router_id ?? 0)
                    && !empty($validated['router_id'])) {
                    $linkedRouter = TenantRouter::where('tenant_id', $tenant->id)->find($validated['router_id']);
                    if (!$linkedRouter?->decrypted_radius_secret) {
                        throw ValidationException::withMessages([
                            'secret' => __('Enter a shared secret when linking a router without a saved RADIUS secret.'),
                        ]);
                    }
                    $validated['secret'] = $linkedRouter->decrypted_radius_secret;
                }
            }
            $nas->update($validated);
            return $nas;
        });

        return redirect()->route('tenant.network.nas')
            ->with('success', __("NAS Client ':name' updated successfully.", ['name' => $nas->shortname]));
    }

    /**
     * Remove a NAS client.
     */
    public function destroy(Request $request, $id)
    {
        $nas = $this->findTenantNas($id);
        $name = $nas->shortname;
        $tenant = $this->getTenant();
        $this->mutate($tenant, 'deleted', function () use ($id, $tenant) {
            $nas = $this->findTenantNas($id);
            $linkedRouterIsActive = $nas->router_id && TenantRouter::where('tenant_id', $tenant->id)
                ->whereKey($nas->router_id)->where('is_active', true)
                ->whereIn('connection_type', ['radius', 'hybrid'])->exists();
            $legacyIpRouterIsActive = TenantRouter::where('tenant_id', $tenant->id)
                ->where('ip_address', $nas->nasname)->where('is_active', true)
                ->whereIn('connection_type', ['radius', 'hybrid'])->exists();
            if ($linkedRouterIsActive || $legacyIpRouterIsActive) {
                throw ValidationException::withMessages(['nas' => __('Disable RADIUS on the linked router before deleting this client.')]);
            }
            $nas->delete();
            return $nas;
        });

        $message = __("NAS Client ':name' removed from RADIUS database.", ['name' => $name]);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('tenant.network.nas')->with('success', $message);
    }

    /**
     * Toggle NAS active/disabled status.
     */
    public function toggleStatus(Request $request, $id)
    {
        $tenant = $this->getTenant();
        abort_unless(PlanQuotaService::hasFeature($tenant, 'radius'), 403);
        $request->validate(['is_active' => 'required|boolean']);
        $nas = $this->mutate($tenant, 'status_changed', function () use ($id, $request) {
            $nas = $this->findTenantNas($id);
            $nas->update(['is_active' => $request->boolean('is_active')]);
            return $nas;
        });

        $jsonMessage = $nas->is_active
            ? __("NAS ':name' is now enabled.", ['name' => $nas->shortname])
            : __("NAS ':name' is now disabled.", ['name' => $nas->shortname]);

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson() || $request->isJson() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'is_active' => $nas->is_active,
                'message' => $jsonMessage,
            ]);
        }

        $flashMessage = $nas->is_active
            ? __("NAS Client ':name' has been enabled successfully.", ['name' => $nas->shortname])
            : __("NAS Client ':name' has been disabled successfully.", ['name' => $nas->shortname]);

        return back()->with('success', $flashMessage);
    }

    private function mutate(\App\Models\Tenant $tenant, string $event, callable $action): TenantNas
    {
        return DB::transaction(function () use ($tenant, $event, $action) {
            $tenant->newQuery()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $nas = $action();
            try {
                $this->radiusService->syncNasClients($tenant);
            } catch (\Exception $failure) {
                Log::error('NAS synchronization failed', [
                    'tenant_id' => $tenant->id, 'nas_id' => $nas->id, 'actor_id' => Auth::id(),
                    'operation' => $event, 'exception_class' => $failure::class,
                ]);
                throw ValidationException::withMessages(['nas' => __('RADIUS sync failed. Changes were rolled back.')]);
            }
            app(TenantAuditService::class)->log($tenant, 'nas.'.$event, 'NAS '.$event, [
                'nas_id' => $nas->id, 'active' => $nas->is_active,
                'secret_changed' => $nas->wasChanged('secret'),
            ]);
            return $nas;
        }, 3);
    }

    /**
     * Test RFC 3576 / 5176 CoA / PoD Socket Reachability.
     */
    public function testCoA(\App\Services\Network\RadiusCoaProbe $probe, $id)
    {
        $nas = $this->findTenantNas($id);

        $result = $probe->check($nas);
        $message = match ($result) {
            'ack' => __('Authenticated CoA acknowledgement received.'),
            'nak' => __('Authenticated CoA rejection received. The endpoint responded.'),
            'timeout' => __('CoA response timed out.'),
            'socket_error' => __('CoA socket unavailable.'),
            'invalid_config' => __('Invalid NAS configuration.'),
            default => __('Invalid CoA response.'),
        };
        $verified = in_array($result, ['ack', 'nak'], true);
        app(TenantAuditService::class)->log($nas->tenant_id, 'nas.coa_test', 'CoA diagnostic', [
            'nas_id' => $nas->id, 'result' => $result,
        ]);
        return response()->json(['success' => $verified, 'result' => $result, 'message' => $message],
            $verified ? 200 : 422);
    }

    /**
     * Generate FreeRADIUS 3.0 clients.conf text configuration.
     */
    protected function generateClientsConfContent($tenant): string
    {
        $nasClients = TenantNas::where('tenant_id', $tenant->id)->where('is_active', true)->get();

        $content = "# ====================================================================\n";
        $content .= "# FreeRADIUS 3.0 clients.conf Configuration\n";
        $content .= "# Tenant ID: {$tenant->id}\n";
        $content .= "# Generated At: " . now()->toIso8601String() . "\n";
        $content .= "# Total Active NAS Gateways: " . $nasClients->count() . "\n";
        $content .= "# ====================================================================\n\n";

        if ($nasClients->isEmpty()) {
            $content .= "# No active NAS gateways configured yet.\n";
            $content .= "# Add your MikroTik / Cisco / Juniper BRAS routers to generate clients.\n";
            return $content;
        }

        foreach ($nasClients as $client) {
            $secret = $client->decrypted_secret;
            abort_if(!$secret || preg_match('/[\x00-\x1f\x7f]/', $secret)
                || !filter_var($client->nasname, FILTER_VALIDATE_IP)
                || ($client->server && !preg_match('/^[a-zA-Z0-9_.-]+$/D', $client->server))
                || !in_array($client->type, ['mikrotik', 'cisco', 'juniper', 'huawei', 'accel-ppp', 'other'], true),
                422, __('Invalid NAS configuration.'));
            $secret = addcslashes($secret, '\\\\"$');
            $safeName = preg_replace('/[^a-zA-Z0-9_\.\-]/', '_', $client->shortname);

            $content .= "client {$safeName}_{$client->id} {\n";
            $content .= "    ipaddr = {$client->nasname}\n";
            $content .= "    secret = \"{$secret}\"\n";
            $content .= "    shortname = {$safeName}\n";
            $content .= "    nas_type = {$client->type}\n";
            if ($client->coa_port) {
                $content .= "    # CoA endpoint: {$client->nasname}:{$client->coa_port}\n";
            }
            if ($client->server) {
                $content .= "    virtual_server = {$client->server}\n";
            }
            $content .= "    limit {\n";
            $content .= "        max_connections = 16\n";
            $content .= "        lifetime = 0\n";
            $content .= "        idle_timeout = 30\n";
            $content .= "    }\n";
            $content .= "}\n\n";
        }

        return $content;
    }

    /**
     * Download FreeRADIUS clients.conf file snippet for all active NAS clients.
     */
    public function downloadClientsConf()
    {
        $tenant = $this->getTenant();
        $content = $this->generateClientsConfContent($tenant);
        app(TenantAuditService::class)->log($tenant, 'nas.config_exported', 'NAS configuration exported');
        $filename = "clients-{$tenant->id}-" . date('Ymd_His') . ".conf";

        return response($content, 200, [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'text/plain',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
