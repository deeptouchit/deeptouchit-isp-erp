<form action="{{ $formAction }}" method="POST" novalidate class="space-y-3" x-data="driverModelsForm()">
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
            @foreach([['driver_key','Driver Key'],['firmware','Firmware Compatibility'],['endpoint_pattern','Endpoint Pattern']] as [$name, $label])
                <div>
                    <label for="{{ $name }}" class="block mb-1 text-[11px] font-semibold text-slate-700">{{ $label }} @if(in_array($name, ['driver_key']))<span class="text-rose-500">*</span>@endif</label>
                    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $editing ? ($name === 'models' ? $driver->models->pluck('model_name')->join(', ') : ($name === 'endpoint_pattern' ? ($driver->endpoint_patterns['pattern'] ?? '') : ($name === 'firmware' ? '' : $driver->$name))) : '') }}" @required($name === 'driver_key') class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
                    @error($name)<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div><label for="protocol" class="block mb-1 text-[11px] font-semibold text-slate-700">Management Protocol <span class="text-rose-500">*</span></label><select id="protocol" name="protocol" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">Select protocol</option>@foreach(['HTTP','HTTPS','FastCGI','CGI','SNMP'] as $protocol)<option value="{{ $protocol }}" @selected(old('protocol', $driver->management_protocol ?? '') === $protocol)>{{ $protocol }}</option>@endforeach</select>@error('protocol')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror</div>
            <div><label for="olt_type" class="block mb-1 text-[11px] font-semibold text-slate-700">OLT Type <span class="text-rose-500">*</span></label><select id="olt_type" name="olt_type" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">Select OLT type</option>@foreach(['EPON','GPON','XPON'] as $type)<option value="{{ $type }}" @selected(old('olt_type', $driver->olt_type ?? '') === $type)>{{ $type }}</option>@endforeach</select>@error('olt_type')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror</div>
            <div class="flex items-center gap-2 pt-5"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $driver?->is_active ?? false)) class="h-4 w-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500"><label for="is_active" class="text-[11px] font-semibold text-slate-700">Enable for Admin OLT selection</label></div>
        </div>
        <div class="mt-4 border-t border-slate-100 pt-3">
            <div class="mb-2 flex items-center justify-between"><h3 class="text-xs font-bold text-slate-700">Supported Models &amp; PON Capacity</h3><button type="button" @click="addModel()" class="text-xs font-semibold text-cyan-700">+ Add Model</button></div>
            <div id="driver-model-rows" class="space-y-2">
                @php($modelRows = old('models', $editing ? $driver->models->map(fn ($model) => ['model_name' => $model->model_name, 'pon_type' => $model->pon_type, 'pon_port_count' => $model->pon_port_count])->values()->all() : [['model_name' => '', 'pon_type' => '', 'pon_port_count' => '']]))
                @foreach($modelRows as $index => $modelRow)
                    <div class="grid grid-cols-1 md:grid-cols-[1fr_160px_140px_70px] gap-2" data-model-row>
                        <input name="models[{{ $index }}][model_name]" value="{{ $modelRow['model_name'] ?? '' }}" required placeholder="Model Identifier" class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs">
                        <select name="models[{{ $index }}][pon_type]" required class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs"><option value="">PON Type</option>@foreach(['EPON','GPON','XPON'] as $type)<option value="{{ $type }}" @selected(($modelRow['pon_type'] ?? '') === $type)>{{ $type }}</option>@endforeach</select>
                        <input name="models[{{ $index }}][pon_port_count]" value="{{ $modelRow['pon_port_count'] ?? '' }}" type="number" min="1" max="256" required placeholder="PON Ports" class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs">
                        <button type="button" @click="removeModel($event)" class="h-[34px] text-xs text-rose-600">Remove</button>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-end gap-2"><a href="{{ route('owner.olt-drivers.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition">Cancel</a><button type="submit" class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5"><i class="fas fa-check-circle text-[10px]"></i><span>{{ $submitLabel }}</span></button></div>
    </div>
</form>
@push('scripts')
<script>
function driverModelsForm() {
    return { index: {{ count($modelRows ?? []) }}, addModel() { const row = document.createElement('div'); row.className = 'grid grid-cols-1 md:grid-cols-[1fr_160px_140px_70px] gap-2'; row.dataset.modelRow = ''; row.innerHTML = `<input name="models[${this.index}][model_name]" required placeholder="Model Identifier" class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs"><select name="models[${this.index}][pon_type]" required class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs"><option value="">PON Type</option><option value="EPON">EPON</option><option value="GPON">GPON</option><option value="XPON">XPON</option></select><input name="models[${this.index}][pon_port_count]" type="number" min="1" max="256" required placeholder="PON Ports" class="h-[34px] rounded-sm border border-slate-200 bg-slate-50 px-2.5 text-xs"><button type="button" class="h-[34px] text-xs text-rose-600" onclick="this.closest('[data-model-row]').remove()">Remove</button>`; document.getElementById('driver-model-rows').appendChild(row); this.index++; }, removeModel(event) { if (document.querySelectorAll('[data-model-row]').length > 1) event.currentTarget.closest('[data-model-row]').remove(); } };
}
</script>
@endpush
