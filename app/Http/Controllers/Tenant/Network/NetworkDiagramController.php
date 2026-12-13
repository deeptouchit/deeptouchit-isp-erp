<?php

namespace App\Http\Controllers\Tenant\Network;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NetworkDiagramController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()?->tenant?->id;
        abort_unless($tenantId, 404);

        $routerColumns = ['id', 'name', 'status', 'last_ping_at'];
        if (Schema::hasColumn('tenant_routers', 'serial_number')) {
            $routerColumns[] = 'serial_number';
        }
        $routers = DB::table('tenant_routers')->where('tenant_id', $tenantId)
            ->orderBy('name')->get($routerColumns);
        $oltColumns = ['id', 'router_id', 'name', 'status', 'last_sync_at'];
        if (Schema::hasColumn('tenant_olts', 'serial_number')) {
            $oltColumns[] = 'serial_number';
        }
        $olts = DB::table('tenant_olts')->where('tenant_id', $tenantId)
            ->orderBy('name')->get($oltColumns);
        $zoneColumn = Schema::hasColumn('tenant_customers', 'coverage_zone_id')
            ? 'coverage_zone_id'
            : (Schema::hasColumn('tenant_customers', 'zone_id') ? 'zone_id' : null);

        $onusQuery = DB::table('tenant_onus as o')->where('o.tenant_id', $tenantId)
            ->whereIn('o.olt_id', $olts->pluck('id'))
            ->leftJoin('tenant_customers as c', function ($join) use ($tenantId) {
                $join->on('c.id', '=', 'o.customer_id')->where('c.tenant_id', '=', $tenantId);
            })->orderBy('o.onu_id');

        if ($zoneColumn !== null) {
            $onusQuery->leftJoin('tenant_coverage_zones as z', function ($join) use ($tenantId, $zoneColumn) {
                $join->on('z.id', '=', 'c.' . $zoneColumn)->where('z.tenant_id', '=', $tenantId);
            });
        }

        $onus = $onusQuery->get([
                'o.id', 'o.olt_id', 'o.pon_port', 'o.onu_id', 'o.status', 'o.mac_address',
                'o.rx_power_dbm', 'o.distance_m', 'o.pppoe_username', 'o.last_seen_at as last_sync_at',
                'c.id as bound_customer_id', 'c.name as customer_name', 'c.customer_id as customer_code',
                ...($zoneColumn !== null ? ['z.name as customer_area'] : [DB::raw('NULL as customer_area')]),
            ]);

        $byOlt = $onus->groupBy('olt_id');
        $olts->each(function ($olt) use ($byOlt) {
            $olt->ports = $byOlt->get($olt->id, collect())->groupBy('pon_port')
                ->map(fn ($items, $port) => [
                    'name' => (string) $port, 'onus' => $items->values(),
                    'online' => $items->where('status', 'online')->count(),
                    'total' => $items->count(),
                ])->values();
        });
        $routerIds = $routers->pluck('id')->all();
        $routers->each(function ($router) use ($olts) {
            $router->olts = $olts->where('router_id', $router->id)->values();
        });
        $unassigned = $olts->filter(fn ($olt) => !in_array($olt->router_id, $routerIds))->values();
        if ($unassigned->isNotEmpty()) {
            $routers->push((object) ['id' => null, 'name' => __('Unassigned OLTs'), 'status' => null, 'olts' => $unassigned]);
        }

        $data = ['routers' => $routers, 'metrics' => [
            'routers' => count($routerIds), 'olts' => $olts->count(),
            'ports' => $olts->sum(fn ($olt) => $olt->ports->count()),
            'online' => $onus->where('status', 'online')->count(),
            'offline' => $onus->whereIn('status', ['offline', 'los'])->count(),
            'customers' => $onus->pluck('bound_customer_id')->filter()->unique()->count(),
        ]];

        return $request->expectsJson() ? response()->json($data) : view('tenant.network.diagram', ['data' => $data]);
    }
}
