<!-- Section 3: Hardware Specifications & PON Capacity -->
<div data-olt-section="hardware" class="space-y-3">
    <div class="flex items-center gap-2 pb-2 border-b border-slate-200/60 text-slate-800">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">{{ __('Hardware Specifications & PON Capacity') }}</h3>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Hardware Vendor') }}</label>
            <input type="text" name="vendor" x-model="form.vendor" readonly placeholder="{{ __('Select a driver first') }}" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden font-semibold" />
            @error('vendor')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('OLT Driver Profile') }} <span class="text-rose-500">*</span></label>
            <select name="olt_driver_id" x-model="form.olt_driver_id" @change="syncDriverMetadata()" required class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden focus:border-cyan-500">
                <option value="">{{ __('-- Select registered OLT driver --') }}</option>
                @foreach($drivers as $driver)
                    <option value="{{ $driver->id }}" data-vendor="{{ $driver->vendor?->name ?? '' }}">{{ $driver->vendor?->name ?? $driver->name }} — {{ $driver->name }}</option>
                @endforeach
            </select>
            @error('olt_driver_id')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Model Identifier') }} <span class="text-rose-500">*</span></label>
            <select name="model" x-model="form.model" required class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs font-mono font-medium text-slate-800 focus:outline-hidden focus:border-cyan-500">
                <option value="">{{ __('-- Select registered model --') }}</option>
                @foreach($drivers as $driver)
                    @foreach($driver->models as $driverModel)
                        <option value="{{ $driverModel->model_name }}" data-driver-id="{{ $driver->id }}">{{ $driver->vendor?->name ?? $driver->name }} — {{ $driverModel->model_name }}</option>
                    @endforeach
                @endforeach
            </select>
            @error('model')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Total PON Ports') }} <span class="text-rose-500">*</span></label>
            <input type="number" name="total_pon_ports" x-model="form.total_pon_ports" min="1" max="64" required placeholder="8" class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono font-bold text-purple-700 focus:outline-hidden focus:border-cyan-500" />
            @error('total_pon_ports')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
        </div>
    </div>
</div>
