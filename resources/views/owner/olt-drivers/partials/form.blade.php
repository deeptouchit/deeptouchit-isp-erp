<form action="{{ $formAction }}" method="POST" novalidate class="space-y-3">
    @csrf
    @if($formMethod !== 'POST') @method($formMethod) @endif
    @php($driver = $driver ?? null)
    @php($editing = $driver instanceof \App\Models\OltDriver)
    <div class="rounded-lg bg-white border border-slate-200 p-4 md:p-5 shadow-xs">
        <div class="mb-4"><span class="text-xs font-bold uppercase tracking-wider text-cyan-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5"><i class="fas fa-network-wired text-[11px]"></i><span>{{ $editing ? 'Driver Profile Configuration' : 'Driver Identity & Compatibility' }}</span></span><p class="text-[11px] text-slate-500 mt-2">Define the vendor protocol, supported models and compatibility details.</p></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label for="vendor" class="block mb-1 text-[11px] font-semibold text-slate-700">Vendor / Company <span class="text-rose-500">*</span></label>
                <input id="vendor" name="vendor" value="{{ old('vendor', $driver->vendor->name ?? '') }}" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
                @error('vendor')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
            </div>
            @foreach([['driver_key','Driver Key'],['models','Supported Models (comma separated)'],['firmware','Firmware Compatibility'],['endpoint_pattern','Endpoint Pattern']] as [$name, $label])
                <div>
                    <label for="{{ $name }}" class="block mb-1 text-[11px] font-semibold text-slate-700">{{ $label }} @if(in_array($name, ['driver_key']))<span class="text-rose-500">*</span>@endif</label>
                    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $editing ? ($name === 'models' ? $driver->models->pluck('model_name')->join(', ') : ($name === 'endpoint_pattern' ? ($driver->endpoint_patterns['pattern'] ?? '') : ($name === 'firmware' ? '' : $driver->$name))) : '') }}" @required($name === 'driver_key') class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
                    @error($name)<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div><label for="protocol" class="block mb-1 text-[11px] font-semibold text-slate-700">Management Protocol <span class="text-rose-500">*</span></label><select id="protocol" name="protocol" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">Select protocol</option>@foreach(['HTTP','HTTPS','FastCGI','CGI','SNMP'] as $protocol)<option value="{{ $protocol }}" @selected(old('protocol', $driver->management_protocol ?? '') === $protocol)>{{ $protocol }}</option>@endforeach</select>@error('protocol')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror</div>
            <div><label for="olt_type" class="block mb-1 text-[11px] font-semibold text-slate-700">OLT Type <span class="text-rose-500">*</span></label><select id="olt_type" name="olt_type" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">Select OLT type</option>@foreach(['EPON','GPON','XPON'] as $type)<option value="{{ $type }}" @selected(old('olt_type', $driver->olt_type ?? '') === $type)>{{ $type }}</option>@endforeach</select>@error('olt_type')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror</div>
            <div><label for="pon_ports" class="block mb-1 text-[11px] font-semibold text-slate-700">PON Port Count</label><input id="pon_ports" name="pon_ports" type="number" min="1" max="256" value="{{ old('pon_ports', $driver?->models?->first()?->pon_port_count) }}" class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs"></div>
            <div class="flex items-center gap-2 pt-5"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $driver?->is_active ?? false)) class="h-4 w-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500"><label for="is_active" class="text-[11px] font-semibold text-slate-700">Enable for Admin OLT selection</label></div>
        </div>
        <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-end gap-2"><a href="{{ route('owner.olt-drivers.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition">Cancel</a><button type="submit" class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5"><i class="fas fa-check-circle text-[10px]"></i><span>{{ $submitLabel }}</span></button></div>
    </div>
</form>
