@extends('tenant.layouts.app')

@section('title', __('Create Simple Queue'))

@section('content')
<div class="space-y-3">
    <div class="flex items-center justify-between bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-xs">
        <h1 class="text-sm font-bold text-slate-800">{{ __('Create Simple Queue') }}</h1>
        <a href="{{ route('tenant.network.queues') }}" class="h-[34px] px-3 rounded-md border border-slate-200 text-xs text-slate-700 inline-flex items-center">{{ __('Back to Queues') }}</a>
    </div>

    <div class="bg-white rounded-md border border-slate-200 shadow-xs">
        <form novalidate method="POST" action="{{ route('tenant.network.queues.store') }}" class="p-4 sm:p-5 space-y-3">
            @csrf
            @php($fields = [
                'name' => __('Queue Name'), 'target' => __('Target (IP/Subnet)'),
                'upload_limit_kbps' => __('Upload Limit (Kbps)'), 'download_limit_kbps' => __('Download Limit (Kbps)'),
                'queue_type' => __('Queue Type (up/down)'), 'parent_queue' => __('Parent Queue'), 'comment' => __('Comment')
            ])
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach(['name','target','upload_limit_kbps','download_limit_kbps','parent_queue','comment'] as $field)
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ $fields[$field] }} @if(in_array($field, ['name','target','upload_limit_kbps','download_limit_kbps']))<span class="text-rose-500">*</span>@endif</label>
                        <input type="{{ str_contains($field, 'limit') ? 'number' : 'text' }}" name="{{ $field }}" value="{{ old($field) }}" @if(in_array($field, ['name','target','upload_limit_kbps','download_limit_kbps'])) required @endif class="w-full h-[34px] px-3 bg-slate-50 border {{ $errors->has($field) ? 'border-rose-500 bg-rose-50/30' : 'border-slate-200' }} rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden" />
                        @error($field)<p class="mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3" data-queue-types>
                    <div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Upload Queue Type') }} <span class="text-rose-500">*</span></label><select name="queue_type_up" required data-queue-type="up" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs"><option value="">-- {{ __('Select from MikroTik') }} --</option></select></div>
                    <div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Download Queue Type') }} <span class="text-rose-500">*</span></label><select name="queue_type_down" required data-queue-type="down" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs"><option value="">-- {{ __('Select from MikroTik') }} --</option></select></div>
                    <input type="hidden" name="queue_type" data-queue-type-combined value="{{ old('queue_type') }}">
                    @error('queue_type')<p class="sm:col-span-2 mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror
                </div>
                <div class="order-first" style="order:-9999">
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Router') }} <span class="text-rose-500">*</span></label>
                    <select name="router_id" required class="w-full h-[34px] px-2 bg-slate-50 border {{ $errors->has('router_id') ? 'border-rose-500' : 'border-slate-200' }} rounded-lg text-xs">
                        <option value="">-- {{ __('Select Router') }} --</option>
                        @foreach($routers as $router)<option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>@endforeach
                    </select>
                    @error('router_id')<p class="mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror
                </div>
                <div class="order-first" style="order:-9998">
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('IP Pool') }}</label>
                    <select name="ip_pool_id" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        <option value="">{{ __('None') }}</option>
                        @foreach($ipPools as $pool)<option value="{{ $pool->id }}" @selected(old('ip_pool_id') == $pool->id)>{{ $pool->name }}</option>@endforeach
                    </select>
                    @error('ip_pool_id')<p class="mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                <a href="{{ route('tenant.network.queues') }}" class="h-[34px] px-4 rounded-md border border-slate-200 text-xs inline-flex items-center">{{ __('Cancel') }}</a>
                <button class="h-[34px] px-5 rounded-md bg-cyan-600 text-white text-xs font-semibold">{{ __('Create Queue') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const queueErrors = @json($errors->toArray());
let firstQueueError = null;
Object.entries(queueErrors).forEach(([field, messages]) => {
    const input = document.querySelector(`[name="${field}"]`);
    if (!input) return;
    input.classList.add('border-rose-500', 'bg-rose-50/30');
    if (!input.parentElement?.querySelector('[data-validation-error]')) {
        const error = document.createElement('p'); error.className = 'mt-1 text-[11px] text-rose-600'; error.dataset.validationError = 'true'; error.textContent = messages[0] || ''; input.insertAdjacentElement('afterend', error);
    }
    if (!firstQueueError) firstQueueError = input;
});
const queueForm = document.querySelector('form[novalidate]');
queueForm?.querySelectorAll('input,select,textarea').forEach((field) => field.addEventListener('input', () => { field.classList.remove('border-rose-500', 'bg-rose-50/30'); field.parentElement?.querySelector('[data-validation-error]')?.remove(); }));
if (firstQueueError) requestAnimationFrame(() => firstQueueError.focus({preventScroll: true}));
</script>
<script>
const queueRouter=document.querySelector('[name="router_id"]'), queueCombined=document.querySelector('[data-queue-type-combined]');
function pcqRateToKbps(value){const m=String(value||'').trim().toUpperCase().match(/^([0-9.]+)\s*(K|M|G)?/);if(!m)return '';const n=Number(m[1]);return String(Math.round(n*({K:1,M:1024,G:1048576}[m[2]]||1)))}
function applyActualQueueRate(select){const rate=pcqRateToKbps(select.selectedOptions[0]?.dataset.pcqRate);const field=document.querySelector(`[name="${select.dataset.queueType === 'up' ? 'upload' : 'download'}_limit_kbps"]`);if(rate !== '' && field)field.value=rate}
async function loadQueueTypes(){if(!queueRouter?.value)return;const r=await fetch(`/admin/network/queues/queue-types/${queueRouter.value}`,{headers:{Accept:'application/json'}}),d=await r.json();document.querySelectorAll('[data-queue-type]').forEach(s=>{s.innerHTML='<option value="">-- {{ __('Select from MikroTik') }} --</option>';(d.queue_types||[]).forEach(t=>{const o=document.createElement('option');o.value=t.name;o.textContent=t.name+(t.kind?` (${t.kind})`:'')+(t.pcq_rate?` — ${t.pcq_rate}`:'');o.dataset.pcqRate=t.pcq_rate||'';o.dataset.pcqClassifier=t.pcq_classifier||'';s.appendChild(o)})})}
function combineQueueTypes(){const u=document.querySelector('[data-queue-type="up"]')?.value,d=document.querySelector('[data-queue-type="down"]')?.value;if(queueCombined)queueCombined.value=u&&d?`${u}/${d}`:(u||d||'')}
queueRouter?.addEventListener('change',loadQueueTypes);document.querySelectorAll('[data-queue-type]').forEach(s=>s.addEventListener('change',()=>{combineQueueTypes();applyActualQueueRate(s)}));
</script>
@endpush
