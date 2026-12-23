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

        return view('owner.olt-drivers.index', [
            'drivers' => $drivers,
            'verifiedDriversCount' => $drivers->where('is_verified', true)->count(),
            'modelsCount' => $drivers->sum(fn (OltDriver $driver) => $driver->models->count()),
            'protocolsCount' => $drivers->pluck('management_protocol')->filter()->unique()->count(),
            'vendors' => OltDriverVendor::query()->where('is_active', true)->orderBy('name')->get(),
            'protocols' => OltDriver::query()->select('management_protocol')->distinct()->orderBy('management_protocol')->pluck('management_protocol'),
        ]);
    }

    public function create()
    {
        return view('owner.olt-drivers.create');
    }

    public function store(Request $request)
    {
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was saved.');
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
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was updated.');
    }

    public function destroy(int $driver)
    {
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was deleted.');
    }
}
