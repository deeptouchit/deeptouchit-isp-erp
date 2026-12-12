<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantRouter;
use App\Models\TenantCustomer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantInventoryReportController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $tenantId = session('tenant_id');
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session("tenant_id");
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __("Tenant context not found. Please log in."));
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display Equipment & Inventory Report
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $activeTab = $request->get('tab', 'stock'); // stock, customer_onus, core_pop, passive_network
        $category = $request->get('category', 'all');
        $statusFilter = $request->get('status', 'all');
        $search = trim($request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);

        // 1. Fetch Live Hardware Records from DB
        $totalOlts = TenantOlt::where('tenant_id', $tenant->id)->count();
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $totalOnusInDb = TenantOnu::where('tenant_id', $tenant->id)->count();
        $onlineOnusCount = TenantOnu::where('tenant_id', $tenant->id)->whereIn('status', ['online', 'active'])->count();
        $offlineOnusCount = TenantOnu::where('tenant_id', $tenant->id)->where('status', 'offline')->count();

        // 2. Build Inventory Master Catalog & Stock Valuation
        $masterInventoryCatalog = $this->getMasterInventoryCatalog($tenant->id, $totalOlts, $totalRouters, $totalOnusInDb, $onlineOnusCount);

        // Calculate Overall Financial Valuation
        $totalAssetValuation = 0;
        $totalStockUnits = 0;
        $totalDeployedUnits = 0;
        $lowStockCount = 0;

        foreach ($masterInventoryCatalog as $item) {
            $totalAssetValuation += ($item['in_stock'] + $item['deployed']) * $item['unit_price'];
            $totalStockUnits += $item['in_stock'];
            $totalDeployedUnits += $item['deployed'];
            if ($item['in_stock'] <= $item['reorder_level']) {
                $lowStockCount++;
            }
        }

        $fiberKmDeployed = 0.0;
        if (DB::getSchemaBuilder()->hasTable('tenant_network_edges')) {
            $fiberMeters = (float) DB::table('tenant_network_edges')
                ->where('tenant_id', $tenant->id)
                ->sum('length_meters');
            $fiberKmDeployed = round($fiberMeters / 1000, 2);
        }

        // 3. Tab 1: Filtered Stock Ledger Items
        $filteredStock = collect($masterInventoryCatalog)->filter(function ($item) use ($search, $category, $statusFilter) {
            if (!empty($search)) {
                $match = str_contains(strtolower($item['item_name']), strtolower($search)) ||
                         str_contains(strtolower($item['sku']), strtolower($search)) ||
                         str_contains(strtolower($item['category']), strtolower($search)) ||
                         str_contains(strtolower($item['brand']), strtolower($search));
                if (!$match) return false;
            }

            if ($category !== 'all' && !empty($category)) {
                if ($item['category_key'] !== $category) return false;
            }

            if ($statusFilter === 'in_stock' && $item['in_stock'] <= 0) return false;
            if ($statusFilter === 'low_stock' && $item['in_stock'] > $item['reorder_level']) return false;
            if ($statusFilter === 'deployed' && $item['deployed'] <= 0) return false;

            return true;
        })->values();

        // 4. Tab 2: Customer Deployed ONUs (Live Query from TenantOnu & Customer)
        $onuQuery = TenantOnu::where('tenant_onus.tenant_id', $tenant->id)
            ->leftJoin('tenant_olts', 'tenant_onus.olt_id', '=', 'tenant_olts.id')
            ->select(
                'tenant_onus.*',
                'tenant_olts.name as olt_name'
            );

        if (!empty($search)) {
            $onuQuery->where(function ($q) use ($search) {
                $q->where('tenant_onus.name', 'like', "%{$search}%")
                  ->orWhere('tenant_onus.mac_address', 'like', "%{$search}%")
                  ->orWhere('tenant_onus.vendor', 'like', "%{$search}%")
                  ->orWhere('tenant_onus.model', 'like', "%{$search}%")
                  ->orWhere('tenant_onus.pppoe_username', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'online') {
            $onuQuery->whereIn('tenant_onus.status', ['online', 'active']);
        } elseif ($statusFilter === 'offline') {
            $onuQuery->where('tenant_onus.status', 'offline');
        }

        $customerOnus = $onuQuery->orderBy('tenant_onus.id', 'desc')->paginate($perPage)->withQueryString();

        // 5. Tab 3: Core POP & Infrastructure Hardware (OLTs & Routers)
        $coreOlts = TenantOlt::where('tenant_id', $tenant->id)->get();
        $coreRouters = TenantRouter::where('tenant_id', $tenant->id)->get();

        // 6. Tab 4: Passive Fiber Network & Optical Consumables
        $passiveItems = collect($masterInventoryCatalog)->filter(function ($item) {
            return in_array($item['category_key'], ['fiber_cable', 'splitters_tj', 'patch_cords']);
        })->values();

        // 7. Vendor / Brand Distribution for Telemetry Widget
        $brandDistribution = TenantOnu::where('tenant_id', $tenant->id)
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor', DB::raw('count(*) as count'))
            ->groupBy('vendor')
            ->orderBy('count', 'desc')
            ->take(6)
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.inventory', compact(
            'tenant',
            'currencySymbol',
            'activeTab',
            'category',
            'statusFilter',
            'search',
            'perPage',
            'totalAssetValuation',
            'totalStockUnits',
            'totalDeployedUnits',
            'totalOlts',
            'totalRouters',
            'totalOnusInDb',
            'onlineOnusCount',
            'offlineOnusCount',
            'fiberKmDeployed',
            'lowStockCount',
            'filteredStock',
            'customerOnus',
            'coreOlts',
            'coreRouters',
            'passiveItems',
            'brandDistribution'
        ));
    }

    /**
     * Standalone Full-Page Printable Inventory Statement
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $totalOlts = TenantOlt::where('tenant_id', $tenant->id)->count();
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $totalOnusInDb = TenantOnu::where('tenant_id', $tenant->id)->count();
        $onlineOnusCount = TenantOnu::where('tenant_id', $tenant->id)->whereIn('status', ['online', 'active'])->count();

        $catalog = $this->getMasterInventoryCatalog($tenant->id, $totalOlts, $totalRouters, $totalOnusInDb, $onlineOnusCount);

        $totalAssetValuation = 0;
        foreach ($catalog as $item) {
            $totalAssetValuation += ($item['in_stock'] + $item['deployed']) * $item['unit_price'];
        }

        $coreOlts = TenantOlt::where('tenant_id', $tenant->id)->get();
        $coreRouters = TenantRouter::where('tenant_id', $tenant->id)->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.inventory_print', compact(
            'tenant',
            'currencySymbol',
            'catalog',
            'totalAssetValuation',
            'totalOlts',
            'totalRouters',
            'totalOnusInDb',
            'coreOlts',
            'coreRouters'
        ));
    }

    /**
     * Streamed CSV / Excel Export of Equipment & Inventory
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $filename = 'equipment_inventory_report_' . date('Y_m_d_His') . '.csv';

        $totalOlts = TenantOlt::where('tenant_id', $tenant->id)->count();
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $totalOnusInDb = TenantOnu::where('tenant_id', $tenant->id)->count();
        $onlineOnusCount = TenantOnu::where('tenant_id', $tenant->id)->whereIn('status', ['online', 'active'])->count();

        $catalog = $this->getMasterInventoryCatalog($tenant->id, $totalOlts, $totalRouters, $totalOnusInDb, $onlineOnusCount);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $currency = $tenant->currency_symbol ?? '৳';

        return response()->stream(function () use ($catalog, $tenant, $currency) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Header Block
            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('EQUIPMENT & HARDWARE INVENTORY AUDIT STATEMENT')]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            // Column Headers
            fputcsv($handle, [
                __('SL'),
                __('Item SKU / Code'),
                __('Item Description & Specification'),
                __('Category'),
                __('Brand / Manufacturer'),
                __('Unit Type'),
                __('Warehouse Stock'),
                __('Deployed / In-Field'),
                __('Total Asset Units'),
                __('Unit Price (:currency)', ['currency' => $currency]),
                __('Total Valuation (:currency)', ['currency' => $currency]),
                __('Reorder Threshold'),
                __('Inventory Health Status'),
            ]);

            $totalVal = 0;
            foreach ($catalog as $idx => $item) {
                $itemTotalUnits = $item['in_stock'] + $item['deployed'];
                $itemValuation = $itemTotalUnits * $item['unit_price'];
                $totalVal += $itemValuation;

                $status = ($item['in_stock'] <= $item['reorder_level']) ? __('LOW STOCK WARNING') : __('HEALTHY IN-STOCK');

                fputcsv($handle, [
                    $idx + 1,
                    $item['sku'],
                    $item['item_name'],
                    $item['category'],
                    $item['brand'],
                    $item['unit'],
                    $item['in_stock'],
                    $item['deployed'],
                    $itemTotalUnits,
                    number_format($item['unit_price'], 2, '.', ''),
                    number_format($itemValuation, 2, '.', ''),
                    $item['reorder_level'],
                    $status,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['', '', '', '', '', '', '', '', __('GRAND TOTAL VALUATION (:currency)', ['currency' => $currency]), '', number_format($totalVal, 2, '.', '')]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Standard Master Inventory Catalog with Live Quantities & Real Market Prices
     */
    protected function getMasterInventoryCatalog(int $tenantId, int $oltsCount, int $routersCount, int $onusCount, int $onlineOnus): array
    {
        $catalog = [];

        // 1. Live ONUs grouped by Vendor & Model from tenant_onus
        $onuGroups = TenantOnu::where('tenant_id', $tenantId)
            ->selectRaw("
                COALESCE(NULLIF(TRIM(vendor), ''), 'Unknown') as vendor_name,
                COALESCE(NULLIF(TRIM(model), ''), 'Generic ONU') as model_name,
                SUM(CASE WHEN customer_id IS NOT NULL THEN 1 ELSE 0 END) as deployed_count,
                SUM(CASE WHEN customer_id IS NULL THEN 1 ELSE 0 END) as in_stock_count
            ")
            ->groupBy('vendor_name', 'model_name')
            ->orderByDesc('deployed_count')
            ->get();

        foreach ($onuGroups as $g) {
            $skuSlug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $g->vendor_name . '-' . $g->model_name));
            $catalog[] = [
                'sku' => 'EQ-ONU-' . trim($skuSlug, '-'),
                'item_name' => trim($g->vendor_name . ' ' . $g->model_name),
                'category' => __('Active Optical Terminals (ONU)'),
                'category_key' => 'onus',
                'brand' => $g->vendor_name,
                'unit' => __('Pcs'),
                'in_stock' => (int) $g->in_stock_count,
                'deployed' => (int) $g->deployed_count,
                'reorder_level' => 5,
                'unit_price' => 0.00,
            ];
        }

        // 2. Live OLTs grouped by Vendor & Model from tenant_olts
        $oltGroups = TenantOlt::where('tenant_id', $tenantId)
            ->selectRaw("
                COALESCE(NULLIF(TRIM(vendor), ''), 'OLT') as vendor_name,
                COALESCE(NULLIF(TRIM(model), ''), name) as model_name,
                SUM(CASE WHEN status IN ('online', 'active') OR status IS NULL THEN 1 ELSE 0 END) as deployed_count,
                SUM(CASE WHEN status IN ('offline', 'inactive', 'maintenance') THEN 1 ELSE 0 END) as in_stock_count
            ")
            ->groupBy('vendor_name', 'model_name')
            ->get();

        foreach ($oltGroups as $g) {
            $skuSlug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $g->vendor_name . '-' . $g->model_name));
            $catalog[] = [
                'sku' => 'EQ-OLT-' . trim($skuSlug, '-'),
                'item_name' => trim($g->vendor_name . ' ' . $g->model_name),
                'category' => __('Central Office Core OLTs'),
                'category_key' => 'olts',
                'brand' => $g->vendor_name,
                'unit' => __('Units'),
                'in_stock' => (int) $g->in_stock_count,
                'deployed' => (int) $g->deployed_count,
                'reorder_level' => 1,
                'unit_price' => 0.00,
            ];
        }

        // 3. Live MikroTik Routers grouped by Model from tenant_routers
        $routerGroups = TenantRouter::where('tenant_id', $tenantId)
            ->selectRaw("
                COALESCE(NULLIF(TRIM(model), ''), name) as model_name,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as deployed_count,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as in_stock_count
            ")
            ->groupBy('model_name')
            ->get();

        foreach ($routerGroups as $g) {
            $skuSlug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $g->model_name));
            $catalog[] = [
                'sku' => 'EQ-RTR-' . trim($skuSlug, '-'),
                'item_name' => trim('MikroTik ' . $g->model_name),
                'category' => __('Core Routing & BGP Engines'),
                'category_key' => 'routers',
                'brand' => 'MikroTik',
                'unit' => __('Units'),
                'in_stock' => (int) $g->in_stock_count,
                'deployed' => (int) $g->deployed_count,
                'reorder_level' => 1,
                'unit_price' => 0.00,
            ];
        }

        return $catalog;
    }
}
