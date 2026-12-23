<form action="{{ $formAction }}" method="POST" novalidate class="space-y-3">
    @csrf
    @if($formMethod !== 'POST') @method($formMethod) @endif
    @php($driver = $driver ?? null)
    @php($editing = $driver instanceof \App\Models\OltDriver)
    <div class="rounded-md border border-slate-200 bg-white shadow-sm p-3">
        <div class="mb-3 border-b border-slate-100 pb-2"><h2 class="text-sm font-bold text-slate-800">{{ $editing ? 'Driver Profile Configuration' : 'New Driver Profile' }}</h2><p class="mt-0.5 text-[11px] text-slate-500">Define the verified vendor protocol and supported model compatibility.</p></div>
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
        </div>
    </div>
    <div class="flex justify-end gap-2"><a href="{{ route('owner.olt-drivers.index') }}" class="h-[34px] inline-flex items-center px-3 rounded-md border border-slate-200 text-xs font-semibold text-slate-600">Cancel</a><button class="h-[34px] px-3 rounded-md bg-cyan-600 text-white text-xs font-semibold">{{ $submitLabel }}</button></div>
</form>
