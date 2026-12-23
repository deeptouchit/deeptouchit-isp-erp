@php
    $driver = $driver ?? null;
    $editing = $driver instanceof \App\Models\OltDriver;
    $modelRows = old('models', $editing ? $driver->models->map(fn ($model) => ['model_name' => $model->model_name, 'pon_type' => $model->pon_type, 'pon_port_count' => $model->pon_port_count])->values()->all() : [['model_name' => '', 'pon_type' => '', 'pon_port_count' => '']]);
@endphp
<form action="{{ $formAction }}" method="POST" novalidate class="space-y-3" x-data="driverModelsForm()">
    @csrf
    @if($formMethod !== 'POST') @method($formMethod) @endif
    <div class="rounded-lg bg-white border border-slate-200 p-4 md:p-5 shadow-xs">
        <div class="mb-4 border-b border-slate-100 pb-3"><h2 class="text-xs font-bold uppercase tracking-wider text-cyan-700">{{ $editing ? __('Driver Profile Configuration') : __('Driver Identity & Compatibility') }}</h2></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div><label for="vendor" class="form-label">{{ __('Vendor / Company') }} <span class="text-rose-500">*</span></label><input id="vendor" name="vendor" value="{{ old('vendor', $driver->vendor->name ?? '') }}" required class="form-control">@error('vendor')<p class="form-error">{{ $message }}</p>@enderror</div>
            @foreach([['driver_key','Driver Key', true], ['firmware','Firmware Compatibility', false], ['endpoint_pattern','Endpoint Pattern', false]] as [$name, $label, $required])
                <div><label for="{{ $name }}" class="form-label">{{ __($label) }} @if($required)<span class="text-rose-500">*</span>@endif</label><input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $editing ? ($name === 'endpoint_pattern' ? ($driver->endpoint_patterns['pattern'] ?? '') : ($name === 'firmware' ? '' : $driver->$name)) : '') }}" @required($required) class="form-control">@error($name)<p class="form-error">{{ $message }}</p>@enderror</div>
            @endforeach
            <div><label for="protocol" class="form-label">{{ __('Management Protocol') }} <span class="text-rose-500">*</span></label><select id="protocol" name="protocol" required class="form-control"><option value="">{{ __('Select protocol') }}</option>@foreach(['HTTP','HTTPS','FastCGI','CGI','SNMP'] as $protocol)<option value="{{ $protocol }}" @selected(old('protocol', $driver->management_protocol ?? '') === $protocol)>{{ $protocol }}</option>@endforeach</select>@error('protocol')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label for="olt_type" class="form-label">{{ __('OLT Type') }} <span class="text-rose-500">*</span></label><select id="olt_type" name="olt_type" required class="form-control"><option value="">{{ __('Select OLT type') }}</option>@foreach(['EPON','GPON','XPON'] as $type)<option value="{{ $type }}" @selected(old('olt_type', $driver->olt_type ?? '') === $type)>{{ $type }}</option>@endforeach</select>@error('olt_type')<p class="form-error">{{ $message }}</p>@enderror</div>
        </div>
        <label class="mt-3 flex items-center gap-2 text-[11px] font-semibold text-slate-700"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $driver?->is_active ?? false)) class="h-4 w-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">{{ __('Enable for Admin OLT selection') }}</label>
        <section class="mt-4 border-t border-slate-100 pt-3">
            <div class="mb-2 flex items-center justify-between gap-2"><h3 class="text-xs font-bold text-slate-700">{{ __('Supported Models & PON Capacity') }}</h3><button type="button" @click="addModel" class="h-[30px] px-3 rounded-md border border-cyan-200 bg-cyan-50 text-[11px] font-semibold text-cyan-700">{{ __('+ Add Model') }}</button></div>
            @error('models')<p class="form-error mb-2">{{ $message }}</p>@enderror
            <div class="hidden md:grid md:grid-cols-[minmax(0,1fr)_160px_140px_70px] gap-2 px-1 pb-1 text-[10px] font-bold uppercase tracking-wide text-slate-500"><span>{{ __('Model Identifier') }}</span><span>{{ __('PON Type') }}</span><span>{{ __('PON Ports') }}</span><span>{{ __('Action') }}</span></div>
            <div class="space-y-2"><template x-for="(model, index) in models" :key="model.key"><div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_160px_140px_70px] gap-2 rounded-md border border-slate-200 p-2 md:border-0 md:p-0" data-model-row>
                <div><label class="md:hidden form-label">{{ __('Model Identifier') }}</label><input :name="`models[${index}][model_name]`" x-model="model.model_name" required class="form-control" :class="fieldClass(`models.${index}.model_name`)" aria-label="{{ __('Model Identifier') }}"><p x-text="fieldError(`models.${index}.model_name`)" x-show="fieldError(`models.${index}.model_name`)" class="form-error"></p></div>
                <div><label class="md:hidden form-label">{{ __('PON Type') }}</label><select :name="`models[${index}][pon_type]`" x-model="model.pon_type" required class="form-control" :class="fieldClass(`models.${index}.pon_type`)" aria-label="{{ __('PON Type') }}"><option value="">{{ __('Select type') }}</option><option value="EPON">EPON</option><option value="GPON">GPON</option><option value="XPON">XPON</option></select><p x-text="fieldError(`models.${index}.pon_type`)" x-show="fieldError(`models.${index}.pon_type`)" class="form-error"></p></div>
                <div><label class="md:hidden form-label">{{ __('PON Ports') }}</label><input :name="`models[${index}][pon_port_count]`" x-model="model.pon_port_count" type="number" min="1" max="256" required class="form-control" :class="fieldClass(`models.${index}.pon_port_count`)" aria-label="{{ __('PON Ports') }}"><p x-text="fieldError(`models.${index}.pon_port_count`)" x-show="fieldError(`models.${index}.pon_port_count`)" class="form-error"></p></div>
                <button type="button" @click="removeModel(index)" :disabled="models.length === 1" class="h-[34px] rounded-md border border-rose-200 bg-rose-50 text-rose-600 text-[11px] font-semibold disabled:cursor-not-allowed disabled:opacity-40" aria-label="{{ __('Remove model') }}"><i class="fas fa-trash-can"></i><span class="sr-only">{{ __('Remove') }}</span></button>
            </div></template></div>
        </section>
        <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-end gap-2"><a href="{{ route('owner.olt-drivers.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold">{{ __('Cancel') }}</a><button type="submit" class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold"><i class="fas fa-check-circle text-[10px]"></i> {{ $submitLabel }}</button></div>
    </div>
</form>
@push('styles')<style>.form-label{display:block;margin-bottom:.25rem;font-size:11px;font-weight:600;color:#334155}.form-control{width:100%;height:34px;padding:0 .625rem;border:1px solid #e2e8f0;border-radius:4px;background:#f8fafc;font-size:12px}.form-error{margin-top:.25rem;font-size:11px;color:#e11d48}.form-control.border-rose-500{border-color:#f43f5e}</style>@endpush
@push('scripts')
<script>
function driverModelsForm() { return { models: @js(collect($modelRows)->values()->map(fn ($row, $index) => array_merge($row, ['key' => $index]))->values()), errors: @js($errors->toArray()), addModel() { this.models.push({ key: `${Date.now()}-${this.models.length}`, model_name: '', pon_type: '', pon_port_count: '' }); }, removeModel(index) { if (this.models.length > 1) this.models.splice(index, 1); }, fieldError(key) { return this.errors[key]?.[0] || ''; }, fieldClass(key) { return this.fieldError(key) ? 'border-rose-500' : ''; } }; }
</script>
@endpush
