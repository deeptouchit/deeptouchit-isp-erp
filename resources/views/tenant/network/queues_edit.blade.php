@extends('tenant.layouts.app')
@section('title', __('Edit Simple Queue'))
@section('content')
<div class="space-y-3">
 <div class="flex items-center justify-between bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-xs"><h1 class="text-sm font-bold text-slate-800">{{ __('Edit Simple Queue') }}</h1><a href="{{ route('tenant.network.queues') }}" class="h-[34px] px-3 rounded-md border border-slate-200 text-xs inline-flex items-center">{{ __('Back to Queues') }}</a></div>
 <div class="bg-white rounded-md border border-slate-200 shadow-xs"><form novalidate method="POST" action="{{ route('tenant.network.queues.update', $simpleQueue) }}" class="p-4 sm:p-5 space-y-3">@csrf @method('PUT')
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
   @foreach(['name'=>__('Queue Name'),'target'=>__('Target (IP/Subnet)'),'upload_limit_kbps'=>__('Upload Limit (Kbps)'),'download_limit_kbps'=>__('Download Limit (Kbps)'),'parent_queue'=>__('Parent Queue'),'comment'=>__('Comment')] as $field=>$label)
    <div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ $label }} @if(in_array($field,['name','target','upload_limit_kbps','download_limit_kbps']))<span class="text-rose-500">*</span>@endif</label><input type="{{ str_contains($field,'limit') ? 'number' : 'text' }}" name="{{ $field }}" value="{{ old($field, $field === 'queue_type' ? $simpleQueue->queue_type : $simpleQueue->{$field}) }}" @if(in_array($field,['name','target','upload_limit_kbps','download_limit_kbps'])) required @endif class="w-full h-[34px] px-3 bg-slate-50 border {{ $errors->has($field) ? 'border-rose-500 bg-rose-50/30' : 'border-slate-200' }} rounded-lg text-xs font-mono" />@error($field)<p class="mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror</div>
   @endforeach
   @php($queueParts = array_pad(explode('/', (string) $simpleQueue->queue_type, 2), 2, ''))
   <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-3"><div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Upload Queue Type') }} *</label><select name="queue_type_up" required data-queue-type="up" data-selected="{{ old('queue_type_up', trim($queueParts[0])) }}" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs"><option value="">-- {{ __('Select from MikroTik') }} --</option></select></div><div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Download Queue Type') }} *</label><select name="queue_type_down" required data-queue-type="down" data-selected="{{ old('queue_type_down', trim($queueParts[1])) }}" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs"><option value="">-- {{ __('Select from MikroTik') }} --</option></select></div><input type="hidden" name="queue_type" data-queue-type-combined value="{{ old('queue_type', $simpleQueue->queue_type) }}"></div>
   <div><label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('IP Pool') }}</label><select name="ip_pool_id" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs"><option value="">{{ __('None') }}</option>@foreach($ipPools as $pool)<option value="{{ $pool->id }}" @selected((string)old('ip_pool_id',$simpleQueue->ip_pool_id)==(string)$pool->id)>{{ $pool->name }}</option>@endforeach</select>@error('ip_pool_id')<p class="mt-1 text-[11px] text-rose-600" data-validation-error>{{ $message }}</p>@enderror</div>
  </div><div class="flex justify-end gap-2 border-t border-slate-100 pt-3"><a href="{{ route('tenant.network.queues') }}" class="h-[34px] px-4 rounded-md border border-slate-200 text-xs inline-flex items-center">{{ __('Cancel') }}</a><button class="h-[34px] px-5 rounded-md bg-cyan-600 text-white text-xs font-semibold">{{ __('Update Queue') }}</button></div>
 </form></div>
</div>
@endsection
@push('scripts')
<script>
const editQueueCombined = document.querySelector('[data-queue-type-combined]');
const editQueueRouter = @json($simpleQueue->router_id);
function editPcqRateToKbps(value){const m=String(value||'').trim().toUpperCase().match(/^([0-9.]+)\s*(K|M|G)?/);if(!m)return '';return String(Math.round(Number(m[1])*({K:1,M:1024,G:1048576}[m[2]]||1)))}
const editQueueErrors = @json($errors->toArray());
let firstEditQueueError = null;
Object.entries(editQueueErrors).forEach(([name, messages]) => {
    const input = document.querySelector(`[name="${name}"]`);
    if (!input) return;
    input.classList.add('border-rose-500', 'bg-rose-50/30');
    if (!input.parentElement?.querySelector('[data-validation-error]')) {
        const error = document.createElement('p'); error.className = 'mt-1 text-[11px] text-rose-600'; error.dataset.validationError = 'true'; error.textContent = messages[0] || ''; input.after(error);
    }
    if (!firstEditQueueError) firstEditQueueError = input;
});
function combineEditQueueTypes() {
    const up = document.querySelector('[data-queue-type="up"]')?.value;
    const down = document.querySelector('[data-queue-type="down"]')?.value;
    if (editQueueCombined) editQueueCombined.value = up && down ? `${up}/${down}` : (up || down || '');
}
async function loadEditQueueTypes() {
    const response = await fetch(`/admin/network/queues/queue-types/${editQueueRouter}`, {headers: {Accept: 'application/json'}});
    const data = await response.json();
    document.querySelectorAll('[data-queue-type]').forEach((select) => {
        const selected = select.dataset.selected;
        select.innerHTML = '<option value="">-- {{ __('Select from MikroTik') }} --</option>';
        (data.queue_types || []).forEach((type) => {
            const option = document.createElement('option'); option.value = type.name; option.textContent = type.name + (type.kind ? ` (${type.kind})` : '') + (type.pcq_rate ? ` — ${type.pcq_rate}` : ''); option.dataset.pcqRate = type.pcq_rate || ''; option.dataset.pcqClassifier = type.pcq_classifier || ''; option.selected = type.name === selected; select.appendChild(option);
        });
    });
    combineEditQueueTypes();
}
document.querySelectorAll('[data-queue-type]').forEach((select) => select.addEventListener('change', combineEditQueueTypes));
document.querySelectorAll('form[novalidate] input,form[novalidate] select').forEach((field) => field.addEventListener('input', () => { field.classList.remove('border-rose-500', 'bg-rose-50/30'); field.parentElement?.querySelector('[data-validation-error]')?.remove(); }));
if (firstEditQueueError) requestAnimationFrame(() => firstEditQueueError.focus({preventScroll: true}));
loadEditQueueTypes();
</script>
@endpush
