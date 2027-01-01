<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantHardwareAsset;
use App\Models\TenantOlt;
use App\Models\TenantRouter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantInventoryReportController extends Controller
{
    protected function getTenant(): Tenant
    {
        $user = Auth::user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP hardware asset reports.'));

        $tenant = $user?->tenant;
        if (! $tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (! $tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (! $tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $category = strtolower(trim((string) $request->input('category', 'all')));
        $statusFilter = strtolower(trim((string) $request->input('status', 'all')));
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $allAssets = $this->collectUnifiedAssets($tenant->id);
        $filtered = $this->applyFilters($allAssets, $search, $category, $statusFilter);

        $page = max(1, (int) $request->input('page', 1));
        $assets = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $stats = [
            'total_assets' => (int) $allAssets->sum('quantity'),
            'routers_count' => (int) $allAssets->where('category', 'router')->sum('quantity'),
            'olts_count' => (int) $allAssets->where('category', 'olt')->sum('quantity'),
            'pop_hardware_count' => (int) $allAssets->whereNotIn('category', ['router', 'olt'])->sum('quantity'),
            'active_count' => (int) $allAssets->where('status', 'active')->sum('quantity'),
            'total_valuation' => (float) $allAssets->sum(fn ($a) => $a['valuation'] ?? 0),
        ];

        $categories = TenantHardwareAsset::CATEGORIES;
        $statuses = TenantHardwareAsset::STATUSES;

        return view('tenant.reports.inventory', compact(
            'tenant',
            'assets',
            'stats',
            'categories',
            'statuses',
            'category',
            'statusFilter',
            'search',
            'perPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $data = $this->validateAsset($request);
        $data['tenant_id'] = $tenant->id;
        $data['created_by'] = Auth::id();
        if (empty($data['asset_code'])) {
            $next = TenantHardwareAsset::where('tenant_id', $tenant->id)->count() + 1;
            $data['asset_code'] = 'AST-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        }

        TenantHardwareAsset::create($data);

        return redirect()
            ->route('tenant.reports.inventory')
            ->with('success', __('Hardware asset added successfully.'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $tenant = $this->getTenant();
        $asset = TenantHardwareAsset::where('tenant_id', $tenant->id)->findOrFail($id);

        $data = $this->validateAsset($request);
        $asset->update($data);

        return redirect()
            ->route('tenant.reports.inventory')
            ->with('success', __('Hardware asset updated successfully.'));
    }

    public function destroy(int $id): RedirectResponse
    {
        $tenant = $this->getTenant();
        $asset = TenantHardwareAsset::where('tenant_id', $tenant->id)->findOrFail($id);
        $asset->delete();

        return redirect()
            ->route('tenant.reports.inventory')
            ->with('success', __('Hardware asset deleted successfully.'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $category = strtolower(trim((string) $request->input('category', 'all')));
        $statusFilter = strtolower(trim((string) $request->input('status', 'all')));
        $search = trim((string) $request->input('search', ''));

        $filtered = $this->applyFilters($this->collectUnifiedAssets($tenant->id), $search, $category, $statusFilter);
        $filename = 'core_hardware_assets_' . date('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($filtered, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('Core Server & POP Hardware Assets Statement')]);
            fputcsv($handle, [__('Generated At'), now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);
            fputcsv($handle, [
                '#',
                __('Code'),
                __('Name'),
                __('Category'),
                __('Brand'),
                __('Model'),
                __('Serial / IP'),
                __('Location'),
                __('Qty'),
                __('Unit Price'),
                __('Valuation'),
                __('Status'),
                __('Source'),
            ]);

            $totalVal = 0.0;
            foreach ($filtered->values() as $idx => $a) {
                $val = $a['valuation'] ?? 0;
                $totalVal += $val;
                fputcsv($handle, [
                    $idx + 1,
                    $a['code'],
                    $a['name'],
                    $a['category_label'],
                    $a['brand'] ?? '',
                    $a['model'] ?? '',
                    $a['serial_or_ip'] ?? '',
                    $a['location'] ?? '',
                    $a['quantity'],
                    $a['unit_price'] !== null ? number_format((float) $a['unit_price'], 2, '.', '') : '',
                    $a['valuation'] !== null ? number_format((float) $a['valuation'], 2, '.', '') : '',
                    strtoupper((string) $a['status']),
                    $a['source_label'],
                ]);
            }
            fputcsv($handle, []);
            fputcsv($handle, ['', '', '', '', '', '', '', '', '', __('Total Valuation'), number_format($totalVal, 2, '.', '')]);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $category = strtolower(trim((string) $request->input('category', 'all')));
        $statusFilter = strtolower(trim((string) $request->input('status', 'all')));
        $search = trim((string) $request->input('search', ''));

        $assets = $this->applyFilters($this->collectUnifiedAssets($tenant->id), $search, $category, $statusFilter)->values();
        $totalAssetValuation = (float) $assets->sum(fn ($a) => $a['valuation'] ?? 0);

        return view('tenant.reports.inventory_print', compact('tenant', 'assets', 'totalAssetValuation'));
    }

    protected function collectUnifiedAssets(int $tenantId): Collection
    {
        $items = collect();

        // 1. Auto-synced Core Routers (real data only, no hardcoded MikroTik prefix).
        $routers = TenantRouter::where('tenant_id', $tenantId)->orderBy('name')->get();
        foreach ($routers as $r) {
            $statusRaw = strtolower((string) ($r->status ?? ''));
            $normalizedStatus = in_array($statusRaw, ['online', 'active'], true) && $r->is_active
                ? 'active'
                : ($r->is_active ? 'faulty' : 'spare');

            $items->push([
                'key' => 'router-' . $r->id,
                'id' => $r->id,
                'source' => 'router',
                'source_label' => 'Auto: Router',
                'code' => 'RTR-' . str_pad((string) $r->id, 3, '0', STR_PAD_LEFT),
                'name' => $r->name,
                'category' => 'router',
                'category_label' => TenantHardwareAsset::CATEGORIES['router'],
                'brand' => null,
                'model' => $r->model ?: null,
                'serial_or_ip' => $r->ip_address ?: null,
                'location' => __('Server Room / POP'),
                'quantity' => 1,
                'unit_price' => null,
                'valuation' => null,
                'purchase_date' => null,
                'warranty_expiry' => null,
                'status' => $normalizedStatus,
                'notes' => null,
                'edit_url' => route('tenant.network.mikrotik'),
            ]);
        }

        // 2. Auto-synced Core OLTs.
        $olts = TenantOlt::where('tenant_id', $tenantId)->orderBy('name')->get();
        foreach ($olts as $o) {
            $statusRaw = strtolower((string) ($o->status ?? ''));
            $normalizedStatus = in_array($statusRaw, ['online', 'active'], true)
                ? 'active'
                : ($statusRaw === 'offline' ? 'faulty' : 'spare');

            $items->push([
                'key' => 'olt-' . $o->id,
                'id' => $o->id,
                'source' => 'olt',
                'source_label' => 'Auto: OLT',
                'code' => 'OLT-' . str_pad((string) $o->id, 3, '0', STR_PAD_LEFT),
                'name' => $o->name,
                'category' => 'olt',
                'category_label' => TenantHardwareAsset::CATEGORIES['olt'],
                'brand' => $o->vendor ?: null,
                'model' => $o->model ?: null,
                'serial_or_ip' => $o->ip_address ?: null,
                'location' => __('Server Room / POP'),
                'quantity' => 1,
                'unit_price' => null,
                'valuation' => null,
                'purchase_date' => null,
                'warranty_expiry' => null,
                'status' => $normalizedStatus,
                'notes' => null,
                'edit_url' => route('tenant.network.olt'),
            ]);
        }

        // 3. Manually tracked Server & POP Hardware Assets (Switches, Servers, ONTs, UPS, SFP, Racks, etc.).
        if (Schema::hasTable('tenant_hardware_assets')) {
            $manual = TenantHardwareAsset::where('tenant_id', $tenantId)
                ->orderBy('category')
                ->orderBy('name')
                ->get();

            foreach ($manual as $a) {
                $qty = max(1, (int) $a->quantity);
                $price = $a->unit_price !== null ? (float) $a->unit_price : null;
                $items->push([
                    'key' => 'asset-' . $a->id,
                    'id' => $a->id,
                    'source' => 'manual',
                    'source_label' => 'Manual',
                    'code' => $a->asset_code ?: ('AST-' . str_pad((string) $a->id, 3, '0', STR_PAD_LEFT)),
                    'name' => $a->name,
                    'category' => $a->category,
                    'category_label' => $a->category_label,
                    'brand' => $a->brand,
                    'model' => $a->model,
                    'serial_or_ip' => $a->serial_or_mac,
                    'location' => $a->location,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'valuation' => $price !== null ? round($qty * $price, 2) : null,
                    'purchase_date' => $a->purchase_date?->format('Y-m-d'),
                    'warranty_expiry' => $a->warranty_expiry?->format('Y-m-d'),
                    'status' => $a->status,
                    'notes' => $a->notes,
                    'edit_url' => null,
                ]);
            }
        }

        return $items;
    }

    protected function applyFilters(Collection $items, string $search, string $category, string $status): Collection
    {
        return $items->filter(function (array $item) use ($search, $category, $status) {
            if ($category !== '' && $category !== 'all' && $item['category'] !== $category) {
                return false;
            }
            if ($status !== '' && $status !== 'all' && $item['status'] !== $status) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search, 'UTF-8');
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['code'],
                    $item['name'],
                    $item['category_label'],
                    $item['brand'] ?? '',
                    $item['model'] ?? '',
                    $item['serial_or_ip'] ?? '',
                    $item['location'] ?? '',
                ])), 'UTF-8');
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    protected function validateAsset(Request $request): array
    {
        $validated = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(TenantHardwareAsset::CATEGORIES))],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_or_mac' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'status' => ['required', Rule::in(array_keys(TenantHardwareAsset::STATUSES))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $validated;
    }
}
