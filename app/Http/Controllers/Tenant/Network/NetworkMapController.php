<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NetworkMapController extends Controller
{
    public function index(Request $request)
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) abort(404, __('ISP Tenant record not found.'));

        $mapCenter = $this->resolveMapCenter($tenant);

        $selectedRouterId = $request->input('router_id');
        $selectedOltId    = $request->input('olt_id');
        $selectedStatus   = $request->input('status');
        $search           = $request->input('search');

        // 1. Routers
        $routerQuery = TenantRouter::where('tenant_id', $tenant->id);
        if ($selectedRouterId) $routerQuery->where('id', $selectedRouterId);
        if ($search) {
            $routerQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        $routers    = $routerQuery->get();
        $allRouters = TenantRouter::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'status']);

        // 2. OLTs
        $oltQuery = TenantOlt::where('tenant_id', $tenant->id)->with('router');
        if ($selectedRouterId) $oltQuery->where('router_id', $selectedRouterId);
        if ($selectedOltId)    $oltQuery->where('id', $selectedOltId);
        if ($search) {
            $oltQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        $olts    = $oltQuery->get();
        $allOlts = TenantOlt::where('tenant_id', $tenant->id)->get(['id', 'name', 'ip_address', 'status', 'router_id']);

        // 3. ONUs
        $onuQuery = TenantOnu::where('tenant_id', $tenant->id)->with('olt.router');
        if ($selectedOltId) {
            $onuQuery->where('olt_id', $selectedOltId);
        } elseif ($selectedRouterId) {
            $oltIds = TenantOlt::where('tenant_id', $tenant->id)->where('router_id', $selectedRouterId)->pluck('id');
            $onuQuery->whereIn('olt_id', $oltIds);
        }
        if ($selectedStatus === 'online')       $onuQuery->where('status', 'online');
        elseif ($selectedStatus === 'offline')  $onuQuery->where('status', 'offline');
        if ($search) {
            $onuQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mac_address', 'like', "%{$search}%")
                  ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }
        $onus = $onuQuery->get();

        $activeMoreCount = ($request->filled('olt_id') ? 1 : 0) + ($request->filled('status') ? 1 : 0);
        $isMoreOpen      = $activeMoreCount > 0;

        // 4. KPI Metrics
        $totalRouters  = TenantRouter::where('tenant_id', $tenant->id)->count();
        $onlineRouters = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $totalOlts     = TenantOlt::where('tenant_id', $tenant->id)->count();
        $onlineOlts    = TenantOlt::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $totalPonPorts = (int) TenantOlt::where('tenant_id', $tenant->id)->sum('total_pon_ports')
                        ?: (TenantOlt::where('tenant_id', $tenant->id)->count() * 8);
        $totalOnus     = TenantOnu::where('tenant_id', $tenant->id)->count();
        $onlineOnus    = TenantOnu::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $offlineOnus   = TenantOnu::where('tenant_id', $tenant->id)->where('status', 'offline')->count();
        $losOnus       = TenantOnu::where('tenant_id', $tenant->id)->where(function ($q) {
                            $q->where('status', 'offline')->orWhere('rx_power_dbm', '<', -28.0);
                         })->count();
        $avgRxPower    = TenantOnu::where('tenant_id', $tenant->id)
                            ->whereNotNull('rx_power_dbm')
                            ->where('rx_power_dbm', '!=', 0)
                            ->avg('rx_power_dbm');
        $avgRxPower    = $avgRxPower ? round($avgRxPower, 1) : -21.5;

        // 5. PON Port Helper
        $extractPortNumber = function ($portStr) {
            if (empty($portStr)) return 1;
            if (is_numeric($portStr)) return (int) $portStr;
            $clean = preg_replace('/[^0-9\/]/', '', (string) $portStr);
            $parts = explode('/', $clean);
            if (count($parts) === 3) {
                $slot = (int)($parts[1] ?? 1) ?: 1;
                $port = (int)($parts[2] ?? 1) ?: 1;
                return (($slot - 1) * 4) + $port;
            }
            if (count($parts) === 2) return (int)($parts[1] ?? 1) ?: 1;
            $num = (int) preg_replace('/[^0-9]/', '', (string) $portStr);
            return $num > 0 ? $num : 1;
        };

        $buildPonGroups = function ($olt, $oltOnus) use ($extractPortNumber) {
            $ponGroups     = [];
            $configuredPon = (int)($olt->total_pon_ports ?: ($olt->pon_ports_count ?: 4));
            if ($configuredPon < 1) $configuredPon = 4;

            $maxDetectedPort = 0;
            foreach ($oltOnus as $onu) {
                $pNum = $extractPortNumber($onu->pon_port);
                if ($pNum > $maxDetectedPort) $maxDetectedPort = $pNum;
            }
            $totalPortsToShow = max($configuredPon, $maxDetectedPort);

            for ($i = 1; $i <= $totalPortsToShow; $i++) {
                $portOnus = $oltOnus->filter(fn ($onu) => $extractPortNumber($onu->pon_port) === $i)->values();

                if ($portOnus->count() > 0 || $i <= $configuredPon) {
                    $ponGroups[] = [
                        'port_number'  => $i,
                        'name'         => "PON {$i}",
                        'total_onus'   => $portOnus->count(),
                        'online_onus'  => $portOnus->where('status', 'online')->count(),
                        'offline_onus' => $portOnus->where('status', 'offline')->count(),
                        'onus'         => $portOnus->map(function ($onu) {
                            return [
                                'id'             => $onu->id,
                                'name'           => $onu->name ?: ($onu->model ?: __('ONU #:id', ['id' => $onu->onu_id])),
                                'desc'           => $onu->desc,
                                'mac_address'    => $onu->mac_address,
                                'vendor'         => $onu->vendor,
                                'model'          => $onu->model,
                                'status'         => $onu->status,
                                'rx_power_dbm'   => $onu->rx_power_dbm !== null ? (float)$onu->rx_power_dbm : null,
                                'distance_m'     => $onu->distance_m,
                                'pppoe_username' => $onu->pppoe_username,
                                'vlan_id'        => $onu->vlan_id,
                            ];
                        })->values()->toArray(),
                    ];
                }
            }
            return $ponGroups;
        };

        // 6. Build Topology
        $topology = [];
        foreach ($routers as $router) {
            $routerOlts = $olts->where('router_id', $router->id);
            $oltNodes   = [];
            foreach ($routerOlts as $olt) {
                $oltOnus   = $onus->where('olt_id', $olt->id);
                $ponGroups = $buildPonGroups($olt, $oltOnus);
                $oltNodes[] = [
                    'id' => $olt->id, 'name' => $olt->name,
                    'brand' => $olt->brand ?: 'VSOL / BDCOM / HSGQ', 'model' => $olt->model,
                    'ip_address' => $olt->ip_address, 'status' => $olt->status ?: 'online',
                    'total_pon_ports' => count($ponGroups),
                    'online_onus' => $oltOnus->where('status', 'online')->count(),
                    'total_onus' => $oltOnus->count(),
                    'cpu_load' => $olt->cpu_load ?? 18, 'temp' => $olt->temperature ?? 38,
                    'latitude' => $olt->latitude, 'longitude' => $olt->longitude,
                    'pon_ports' => $ponGroups,
                ];
            }
            $topology[] = [
                'id' => $router->id, 'name' => $router->name,
                'model' => $router->model ?: 'MikroTik RouterBOARD',
                'ip_address' => $router->ip_address, 'status' => $router->status ?: 'online',
                'cpu_load' => $router->cpu_load ?? 12, 'uptime' => $router->uptime ?? '14d 6h',
                'latitude' => $router->latitude, 'longitude' => $router->longitude,
                'olts' => $oltNodes,
            ];
        }

        // Standalone OLTs
        $unassignedOlts = $olts->whereNull('router_id');
        if ($unassignedOlts->count() > 0 && !$selectedRouterId) {
            $standaloneOltNodes = [];
            foreach ($unassignedOlts as $olt) {
                $oltOnus   = $onus->where('olt_id', $olt->id);
                $ponGroups = $buildPonGroups($olt, $oltOnus);
                $standaloneOltNodes[] = [
                    'id' => $olt->id, 'name' => $olt->name,
                    'brand' => $olt->brand ?: 'GPON / EPON OLT', 'model' => $olt->model,
                    'ip_address' => $olt->ip_address, 'status' => $olt->status ?: 'online',
                    'total_pon_ports' => count($ponGroups),
                    'online_onus' => $oltOnus->where('status', 'online')->count(),
                    'total_onus' => $oltOnus->count(),
                    'latitude' => $olt->latitude, 'longitude' => $olt->longitude,
                    'pon_ports' => $ponGroups,
                ];
            }
            if (!empty($standaloneOltNodes)) {
                $topology[] = [
                    'id' => 0, 'name' => __('Standalone Distribution Hub'),
                    'model' => __('Distribution Network'), 'ip_address' => '10.0.0.0/8',
                    'status' => 'online', 'cpu_load' => 5, 'uptime' => __('Active'),
                    'latitude' => null, 'longitude' => null,
                    'olts' => $standaloneOltNodes,
                ];
            }
        }

        // 7. Build Flat Map Nodes (Leaflet ready)
        $mapNodes = $this->buildMapNodes($routers, $olts, $onus);

        // 8. AJAX JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'topology' => $topology,
                'map_nodes' => $mapNodes,
                'map_center' => $mapCenter,
                'metrics'  => [
                    'total_routers' => $totalRouters, 'online_routers' => $onlineRouters,
                    'total_olts' => $totalOlts, 'online_olts' => $onlineOlts,
                    'total_onus' => $totalOnus, 'online_onus' => $onlineOnus,
                    'offline_onus' => $offlineOnus, 'los_onus' => $losOnus,
                    'avg_rx_power' => $avgRxPower,
                ],
            ]);
        }

        return view('tenant.network.map', compact(
            'tenant', 'routers', 'allRouters', 'olts', 'allOlts', 'onus', 'topology', 'mapNodes', 'mapCenter',
            'totalRouters', 'onlineRouters', 'totalOlts', 'onlineOlts', 'totalPonPorts',
            'totalOnus', 'onlineOnus', 'offlineOnus', 'losOnus', 'avgRxPower',
            'activeMoreCount', 'isMoreOpen'
        ));
    }

    protected function resolveMapCenter($tenant): array
    {
        if (!empty($tenant->map_center_lat) && !empty($tenant->map_center_lng)) {
            return [
                'lat'    => (float) $tenant->map_center_lat,
                'lng'    => (float) $tenant->map_center_lng,
                'zoom'   => (int) ($tenant->map_default_zoom ?: 13),
                'source' => 'tenant',
            ];
        }

        if (class_exists(\App\Models\TenantArea::class)) {
            try {
                $areas = \App\Models\TenantArea::where('tenant_id', $tenant->id)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->where('latitude', '!=', 0)
                    ->where('longitude', '!=', 0)
                    ->get(['latitude', 'longitude']);

                if ($areas->count() > 0) {
                    return [
                        'lat'    => (float) $areas->avg('latitude'),
                        'lng'    => (float) $areas->avg('longitude'),
                        'zoom'   => 12,
                        'source' => 'area_centroid',
                    ];
                }
            } catch (\Throwable $e) {
                // silently continue
            }
        }

        $routerCoords = TenantRouter::where('tenant_id', $tenant->id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['latitude', 'longitude']);

        if ($routerCoords->count() > 0) {
            return [
                'lat'    => (float) $routerCoords->avg('latitude'),
                'lng'    => (float) $routerCoords->avg('longitude'),
                'zoom'   => 12,
                'source' => 'router_centroid',
            ];
        }

        return [
            'lat'    => 23.8103,
            'lng'    => 90.4125,
            'zoom'   => 11,
            'source' => 'default',
        ];
    }

    public function updateMapCenter(Request $request)
    {
        $validated = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'zoom'      => 'nullable|integer|between:3,20',
        ]);

        $tenant = Auth::user()?->tenant;
        if (!$tenant) return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);

        $tenant->update([
            'map_center_lat'   => $validated['latitude'],
            'map_center_lng'   => $validated['longitude'],
            'map_default_zoom' => $validated['zoom'] ?? 13,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Flatten routers/olts/onus into Leaflet-ready node list.
     * Nodes missing coordinates fall back to spiral layout near their parent.
     */
    protected function buildMapNodes($routers, $olts, $onus): array
    {
        $centerLat = 23.8103;
        $centerLng = 90.4125;

        $spiral = function ($index, $baseLat, $baseLng, $radiusStep = 0.01) {
            $angle = $index * 2.39996;
            $r     = sqrt($index + 1) * $radiusStep;
            return [$baseLat + $r * cos($angle), $baseLng + $r * sin($angle)];
        };

        $nodes = [];

        // Routers
        $routerPos = [];
        foreach ($routers as $i => $router) {
            if ($router->latitude && $router->longitude) {
                [$lat, $lng] = [(float) $router->latitude, (float) $router->longitude];
            } else {
                [$lat, $lng] = $spiral($i, $centerLat, $centerLng, 0.06);
            }
            $routerPos[$router->id] = [$lat, $lng];
            $nodes[] = [
                'type' => 'router', 'id' => $router->id,
                'name' => $router->name,
                'code' => 'R-' . str_pad((string) $router->id, 3, '0', STR_PAD_LEFT),
                'lat' => $lat, 'lng' => $lng,
                'status' => $router->status ?: 'online',
                'subtitle' => $router->ip_address,
                'detail_url' => route('tenant.network.mikrotik.show', $router->id),
                'has_real_coords' => (bool) ($router->latitude && $router->longitude),
            ];
        }

        // OLTs
        $oltPos = [];
        foreach ($olts as $i => $olt) {
            $base = $routerPos[$olt->router_id] ?? [$centerLat, $centerLng];
            if ($olt->latitude && $olt->longitude) {
                [$lat, $lng] = [(float) $olt->latitude, (float) $olt->longitude];
            } else {
                [$lat, $lng] = $spiral($i, $base[0], $base[1], 0.015);
            }
            $oltPos[$olt->id] = [$lat, $lng];
            $nodes[] = [
                'type' => 'olt', 'id' => $olt->id,
                'name' => $olt->name,
                'code' => 'O-' . str_pad((string) $olt->id, 3, '0', STR_PAD_LEFT),
                'lat' => $lat, 'lng' => $lng,
                'status' => $olt->status ?: 'online',
                'subtitle' => $olt->ip_address,
                'detail_url' => route('tenant.network.olt.show', $olt->id),
                'has_real_coords' => (bool) ($olt->latitude && $olt->longitude),
            ];
        }

        // ONUs
        foreach ($onus as $i => $onu) {
            $base = $oltPos[$onu->olt_id] ?? [$centerLat, $centerLng];
            if ($onu->latitude && $onu->longitude) {
                [$lat, $lng] = [(float) $onu->latitude, (float) $onu->longitude];
            } else {
                [$lat, $lng] = $spiral($i, $base[0], $base[1], 0.0025);
            }
            $nodes[] = [
                'type' => 'onu', 'id' => $onu->id,
                'name' => $onu->name ?: ('ONU #' . $onu->onu_id),
                'code' => $onu->mac_address ?: ('ONU-' . $onu->id),
                'lat' => $lat, 'lng' => $lng,
                'status' => $onu->status ?: 'offline',
                'subtitle' => $onu->pppoe_username,
                'mac' => $onu->mac_address,
                'rx' => $onu->rx_power_dbm !== null ? (float) $onu->rx_power_dbm : null,
                'distance' => $onu->distance_m,
                'olt_id' => $onu->olt_id,
                'detail_url' => url('/admin/network/onu?search=' . urlencode($onu->mac_address ?: (string) $onu->name)),
                'has_real_coords' => (bool) ($onu->latitude && $onu->longitude),
            ];
        }

        return $nodes;
    }

    /**
     * AJAX endpoint: update device lat/lng from map click / drag.
     */
    public function updateCoordinates(Request $request)
    {
        $validated = $request->validate([
            'type'      => 'required|in:router,olt,onu',
            'id'        => 'required|integer|min:1',
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $tenant = Auth::user()?->tenant;
        if (!$tenant) return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);

        $model = match ($validated['type']) {
            'router' => TenantRouter::class,
            'olt'    => TenantOlt::class,
            'onu'    => TenantOnu::class,
        };

        $record = $model::where('tenant_id', $tenant->id)->findOrFail($validated['id']);
        $record->update([
            'latitude'  => $validated['latitude'],
            'longitude' => $validated['longitude'],
        ]);

        return response()->json(['success' => true, 'node' => $record]);
    }
}