<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\OltDriver;
use App\Models\OltDriverVendor;
use App\Models\TenantOlt;
use App\Services\Audit\TenantAuditService;
use App\Services\Network\Olt\OltDriverContract;
use Illuminate\Http\Request;

class OwnerOltDriverController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $vendor = trim((string) $request->query('vendor', ''));
        $protocol = trim((string) $request->query('protocol', ''));
        $status = trim((string) $request->query('status', ''));

        $drivers = OltDriver::query()
            ->with(['vendor', 'models'])
            ->withCount('tenantOlts')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('driver_key', 'like', "%{$search}%")
                        ->orWhere('management_protocol', 'like', "%{$search}%")
                        ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('models', fn ($m) => $m->where('model_name', 'like', "%{$search}%"));
                });
            })
            ->when($vendor !== '' && ctype_digit($vendor), fn ($query) => $query->where('vendor_id', (int) $vendor))
            ->when($protocol !== '', fn ($query) => $query->where('management_protocol', $protocol))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->get();

        $drivers->each(function (OltDriver $driver): void {
            $class = (string) ($driver->driver_class ?? '');
            $ready = $class !== '' && class_exists($class) && is_subclass_of($class, OltDriverContract::class);
            $driver->setAttribute('runtime_registered', $ready);
        });

        $catalogAll = OltDriver::withCount('models')->get();
        $runtimeReadyCount = $catalogAll->filter(function (OltDriver $driver): bool {
            $class = (string) ($driver->driver_class ?? '');
            return $class !== '' && class_exists($class) && is_subclass_of($class, OltDriverContract::class);
        })->count();

        $vendors = OltDriverVendor::query()->where('is_active', true)->orderBy('name')->get();
        $protocols = OltDriver::query()->whereNotNull('management_protocol')->select('management_protocol')->distinct()->orderBy('management_protocol')->pluck('management_protocol');

        $catalogTotals = [
            'drivers' => $catalogAll->count(),
            'runtime_ready' => $runtimeReadyCount,
            'verified' => $catalogAll->where('is_verified', true)->count(),
            'vendors' => $vendors->count(),
            'models' => $catalogAll->sum('models_count'),
            'connected_olts' => TenantOlt::whereNotNull('olt_driver_id')->count(),
        ];

        return view('owner.olt-drivers.index', compact(
            'drivers',
            'vendors',
            'protocols',
            'catalogTotals'
        ));
    }

    public function show(int $driver)
    {
        $record = OltDriver::query()
            ->with(['vendor', 'models', 'compatibilities.model', 'tenantOlts.tenant'])
            ->findOrFail($driver);

        $class = (string) ($record->driver_class ?? '');
        $runtimeReady = $class !== '' && class_exists($class) && is_subclass_of($class, OltDriverContract::class);
        $record->setAttribute('runtime_registered', $runtimeReady);

        return view('owner.olt-drivers.show', ['driver' => $record]);
    }

    public function test(int $driver)
    {
        $record = OltDriver::query()
            ->withCount(['models', 'tenantOlts'])
            ->findOrFail($driver);

        $class = (string) ($record->driver_class ?? '');
        $classExists = $class !== '' && class_exists($class);
        $implementsContract = $classExists && is_subclass_of($class, OltDriverContract::class);
        $enabledCapabilities = collect($record->capabilities ?? [])->filter(fn ($v) => (bool) $v)->count();
        $passed = $classExists && $implementsContract && (bool) $record->is_active;

        app(TenantAuditService::class)->log(
            null,
            'owner_olt_driver_tested',
            "Owner ran read-only runtime check on OLT driver '{$record->driver_key}'.",
            [
                'driver_id' => $record->id,
                'driver_key' => $record->driver_key,
                'class_exists' => $classExists,
                'implements_contract' => $implementsContract,
                'is_active' => (bool) $record->is_active,
                'models_count' => $record->models_count,
                'connected_olts' => $record->tenant_olts_count,
                'enabled_capabilities' => $enabledCapabilities,
                'passed' => $passed,
            ]
        );

        if ($passed) {
            return back()->with(
                'success',
                "Driver '{$record->driver_key}' runtime check passed (contract OK, {$record->models_count} models, {$record->tenant_olts_count} connected OLTs, {$enabledCapabilities} capabilities)."
            );
        }

        $issues = array_filter([
            ! $classExists ? 'driver class missing' : null,
            $classExists && ! $implementsContract ? 'does not implement OltDriverContract' : null,
            ! $record->is_active ? 'driver is inactive' : null,
        ]);

        return back()->with(
            'error',
            "Driver '{$record->driver_key}' runtime check failed: " . implode(', ', $issues) . '.'
        );
    }
}
