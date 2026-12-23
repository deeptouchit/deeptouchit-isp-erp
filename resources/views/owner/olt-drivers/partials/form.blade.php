<form action="{{ $formAction }}" method="POST" novalidate class="space-y-3">
    @csrf
    @if($formMethod !== 'POST') @method($formMethod) @endif
    <div class="rounded-md border border-slate-200 bg-white shadow-sm p-3">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach([['vendor','Vendor / Company'],['driver_key','Driver Key'],['models','Supported Models'],['firmware','Firmware Compatibility'],['protocol','Management Protocol'],['olt_type','OLT Type'],['pon_ports','PON Port Count'],['endpoint_pattern','Endpoint Pattern']] as [$name, $label])
                <div>
                    <label for="{{ $name }}" class="block mb-1 text-[11px] font-semibold text-slate-700">{{ $label }} <span class="text-rose-500">*</span></label>
                    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
                    @error($name)<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </div>
    <div class="flex justify-end gap-2"><a href="{{ route('owner.olt-drivers.index') }}" class="h-[34px] inline-flex items-center px-3 rounded-md border border-slate-200 text-xs font-semibold text-slate-600">Cancel</a><button class="h-[34px] px-3 rounded-md bg-cyan-600 text-white text-xs font-semibold">{{ $submitLabel }}</button></div>
</form>
