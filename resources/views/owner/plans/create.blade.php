@extends('owner.layouts.app')

@section('page-title', __('Create Pricing Plan'))

@section('content')
<div class="space-y-3">
    {{-- Header Card --}}
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-plus text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 truncate">{{ __('Create SaaS Pricing Plan') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.plans.index') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back to Plans') }}</span>
            </a>
            <button type="submit" form="createPlanForm" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-floppy-disk text-[10px]"></i>
                <span>{{ __('Create Plan') }}</span>
            </button>
        </div>
    </div>

    <form id="createPlanForm" action="{{ route('owner.plans.store') }}" method="POST" novalidate>
        @csrf
        @include('owner.plans._form')
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const firstInvalid = document.querySelector('#createPlanForm .border-rose-500');
    if (firstInvalid) firstInvalid.focus();
});
</script>
@endpush
