<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\OltDriver;
use App\Models\OltDriverVendor;
use Illuminate\Http\Request;

class OwnerOltDriverController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $vendor = (string) $request->query('vendor', '');
        $protocol = (string) $request->query('protocol', '');
        $status = (string) $request->query('status', '');
        $drivers = OltDriver::query()
            ->with(['vendor', 'models'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('driver_key', 'like', "%{$search}%")
                        ->orWhere('management_protocol', 'like', "%{$search}%")
                        ->orWhereHas('vendor', fn ($vendor) => $vendor->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('models', fn ($model) => $model->where('model_name', 'like', "%{$search}%"));
                });
            })
            ->when($vendor !== '', fn ($query) => $query->where('vendor_id', $vendor))
            ->when($protocol !== '', fn ($query) => $query->where('management_protocol', $protocol))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->get();
        $drivers->each(fn (OltDriver $driver) => $driver->setAttribute('runtime_registered', ($runtime = $this->runtimeClass((string) $driver->driver_key)) !== null && class_exists($runtime)));
        $catalogTotals = OltDriver::with('models')->get();

        return view('owner.olt-drivers.index', [
            'drivers' => $drivers,
            'verifiedDriversCount' => $drivers->where('is_verified', true)->count(),
            'modelsCount' => $drivers->sum(fn (OltDriver $driver) => $driver->models->count()),
            'protocolsCount' => $drivers->pluck('management_protocol')->filter()->unique()->count(),
            'vendors' => OltDriverVendor::query()->where('is_active', true)->orderBy('name')->get(),
            'protocols' => OltDriver::query()->select('management_protocol')->distinct()->orderBy('management_protocol')->pluck('management_protocol'),
            'catalogTotals' => ['drivers' => $catalogTotals->count(), 'verified' => $catalogTotals->where('is_verified', true)->count(), 'models' => $catalogTotals->sum(fn (OltDriver $driver) => $driver->models->count()), 'protocols' => $catalogTotals->pluck('management_protocol')->filter()->unique()->count()],
        ]);
    }

    public function show(int $driver)
    {
        return view('owner.olt-drivers.show', ['driver' => OltDriver::with(['vendor', 'models', 'compatibilities'])->findOrFail($driver)]);
    }

    public function test(int $driver)
    {
        return back()->with('info', 'Driver test is read-only and will be connected to the verified compatibility test service next.');
    }

    private function runtimeClass(string $key): ?string
    {
        return ['vsol_https' => 'App\\Services\\Network\\Olt\\VsolDriver', 'hsgq' => 'App\\Services\\Network\\Olt\\HsgqDriver', 'dn_optic' => 'App\\Services\\Network\\Olt\\DnOpticDriver', 'corelink' => 'App\\Services\\Network\\Olt\\CoreLinkDriver', 'unimars' => 'App\\Services\\Network\\Olt\\UnimarsDriver', 'legacy_cgi' => 'App\\Services\\Network\\Olt\\LegacyCgiDriver', 'ecom_cgi_https' => 'App\\Services\\Network\\Olt\\EcomCgiHttpsDriver', 'ecom_optic' => 'App\\Services\\Network\\Olt\\EcomOpticDriver', 'goahead_p3310d' => 'App\\Services\\Network\\Olt\\GoAheadP3310DDriver', 'c_data_epon' => 'App\\Services\\Network\\Olt\\CDataEponDriver', 'bdcom' => 'App\\Services\\Network\\Olt\\BdcomDriver', 'fastcgi' => 'App\\Services\\Network\\Olt\\FastCgiDriver'][$key] ?? null;
    }

}
