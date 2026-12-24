<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\OltDriver;
use App\Models\OltDriverVendor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

    public function create()
    {
        return view('owner.olt-drivers.create', ['vendors' => OltDriverVendor::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateDriver($request);
        $vendor = OltDriverVendor::firstOrCreate(['slug' => Str::slug($data['vendor'])], ['name' => $data['vendor'], 'is_active' => true]);
        $driver = OltDriver::create($this->driverPayload($data, $vendor));
        $this->syncModels($driver, $data);
        return redirect()->route('owner.olt-drivers.index')->with('success', 'OLT driver profile created successfully.');
    }

    public function show(int $driver)
    {
        return view('owner.olt-drivers.show', ['driver' => OltDriver::with(['vendor', 'models', 'compatibilities'])->findOrFail($driver)]);
    }

    public function edit(int $driver)
    {
        return view('owner.olt-drivers.edit', ['driver' => OltDriver::findOrFail($driver)]);
    }

    public function test(int $driver)
    {
        return back()->with('info', 'Driver test is read-only and will be connected to the verified compatibility test service next.');
    }

    public function update(Request $request, int $driver)
    {
        $driver = OltDriver::findOrFail($driver);
        $verified = (bool) $driver->is_verified;
        $data = $this->validateDriver($request, $driver->id);
        $vendor = OltDriverVendor::firstOrCreate(['slug' => Str::slug($data['vendor'])], ['name' => $data['vendor'], 'is_active' => true]);
        $driver->update(array_merge($this->driverPayload($data, $vendor), ['is_verified' => $verified]));
        $driver->models()->delete();
        $this->syncModels($driver, $data);
        return redirect()->route('owner.olt-drivers.show', $driver)->with('success', 'OLT driver profile updated successfully.');
    }

    public function destroy(int $driver)
    {
        $driver = OltDriver::findOrFail($driver);
        if ($driver->tenantOlts()->exists()) return back()->with('error', 'This driver is assigned to an OLT and cannot be deleted.');
        $driver->delete();
        return redirect()->route('owner.olt-drivers.index')->with('success', 'OLT driver profile deleted successfully.');
    }

    private function validateDriver(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'vendor' => ['required', 'string', 'max:120'], 'driver_key' => ['required', 'alpha_dash', 'max:64', 'unique:olt_drivers,driver_key'.($ignoreId ? ','.$ignoreId : '')],
            'models' => ['required', 'array', 'min:1'], 'models.*.model_name' => ['required', 'string', 'max:160'], 'models.*.pon_type' => ['required', 'in:EPON,GPON,XPON'], 'models.*.pon_port_count' => ['required', 'integer', 'min:1', 'max:256'],
            'firmware' => ['nullable', 'string', 'max:255'], 'protocol' => ['required', 'string', 'max:40'],
            'olt_type' => ['required', 'in:EPON,GPON,XPON'], 'endpoint_pattern' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function driverPayload(array $data, OltDriverVendor $vendor): array
    {
        return ['vendor_id' => $vendor->id, 'name' => $vendor->name.' Driver', 'driver_key' => $data['driver_key'], 'driver_class' => $this->runtimeClass($data['driver_key']), 'management_protocol' => $data['protocol'], 'olt_type' => $data['olt_type'], 'endpoint_patterns' => $data['endpoint_pattern'] ? ['pattern' => $data['endpoint_pattern'], 'firmware' => $data['firmware'] ?? null] : (isset($data['firmware']) && $data['firmware'] !== '' ? ['firmware' => $data['firmware']] : null), 'capabilities' => $this->capabilities($data['driver_key']), 'is_verified' => false, 'is_active' => (bool) ($data['is_active'] ?? false) && $this->runtimeClass($data['driver_key']) !== null];
    }

    private function runtimeClass(string $key): ?string
    {
        return ['vsol_https' => 'App\\Services\\Network\\Olt\\VsolDriver', 'hsgq' => 'App\\Services\\Network\\Olt\\HsgqDriver', 'dn_optic' => 'App\\Services\\Network\\Olt\\DnOpticDriver', 'corelink' => 'App\\Services\\Network\\Olt\\CoreLinkDriver', 'unimars' => 'App\\Services\\Network\\Olt\\UnimarsDriver', 'legacy_cgi' => 'App\\Services\\Network\\Olt\\LegacyCgiDriver', 'ecom_cgi_https' => 'App\\Services\\Network\\Olt\\EcomCgiHttpsDriver', 'ecom_optic' => 'App\\Services\\Network\\Olt\\EcomOpticDriver', 'goahead_p3310d' => 'App\\Services\\Network\\Olt\\GoAheadP3310DDriver', 'c_data_epon' => 'App\\Services\\Network\\Olt\\CDataEponDriver', 'bdcom' => 'App\\Services\\Network\\Olt\\BdcomDriver', 'fastcgi' => 'App\\Services\\Network\\Olt\\FastCgiDriver'][$key] ?? null;
    }

    private function capabilities(string $key): array
    {
        return match ($key) {
            'ecom_optic', 'goahead_p3310d' => ['onu_inventory' => true, 'status' => true, 'optical_signal' => true, 'learned_mac' => $key === 'goahead_p3310d', 'configure' => false, 'reboot' => false],
            'c_data_epon', 'dn_optic', 'unimars', 'hsgq', 'vsol_https', 'ecom_cgi_https', 'fastcgi' => ['onu_inventory' => true, 'status' => true, 'optical_signal' => true, 'learned_mac' => true, 'configure' => false, 'reboot' => false],
            default => ['onu_inventory' => true, 'status' => true, 'optical_signal' => false, 'learned_mac' => false, 'configure' => false, 'reboot' => false],
        };
    }

    private function syncModels(OltDriver $driver, array $data): void
    {
        $seen = [];
        foreach ($data['models'] as $model) {
            $name = trim($model['model_name']);
            if (isset($seen[strtolower($name)])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'models' => 'Duplicate model identifiers are not allowed for one driver.',
                ]);
            }
            $seen[strtolower($name)] = true;
            $driver->models()->create(['brand_name' => $data['vendor'], 'model_name' => $name, 'pon_port_count' => $model['pon_port_count'], 'pon_type' => $model['pon_type']]);
        }
    }
}
