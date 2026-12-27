@extends('owner.layouts.app')

@section('page-title', __('Edit Pricing Plan') . ' - ' . $plan->name)

@section('content')
<div class="space-y-3">
    {{-- Header Card --}}
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-edit text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 truncate">{{ __('Edit Plan') }}: {{ $plan->name }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.plans.show', $plan) }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-eye text-[10px]"></i>
                <span>{{ __('Details') }}</span>
            </a>
            <a href="{{ route('owner.plans.index') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back') }}</span>
            </a>
            <button type="submit" form="editPlanForm" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-floppy-disk text-[10px]"></i>
                <span>{{ __('Save Changes') }}</span>
            </button>
        </div>
    </div>

    <form id="editPlanForm" action="{{ route('owner.plans.update', $plan) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('owner.plans._form', ['plan' => $plan])
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const firstInvalid = document.querySelector('#editPlanForm .border-rose-500');
    if (firstInvalid) firstInvalid.focus();
});
</script>
@endpush
