@extends('owner.layouts.app')

@section('page-title', 'SaaS Subscription Pricing Plans')

@section('content')
<div class="space-y-3" x-data="{
    searchQuery: @js(request('search', '')),
    showMoreFilters: false,
    activeMenu: null,
    menuPos: {},

    toggleMenu(id, event) {
        if (this.activeMenu === id) { this.activeMenu = null; return; }
        const rect = event.currentTarget.getBoundingClientRect();
        const top = Math.round(rect.bottom) + 2;
        const above = top + 170 > window.innerHeight;
        this.menuPos = {
            top: above ? 'auto' : (top + 'px'),
            bottom: above ? (Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px') : 'auto',
            right: (Math.max(10, window.innerWidth - rect.right) + 'px'),
            left: 'auto'
        };
        this.activeMenu = id;
    }
}" @scroll.window="activeMenu = null" @resize.window="activeMenu = null" @keydown.escape.window="activeMenu = null">

    <!-- Compact Page Header Card (Mobile Header Card Rule) -->
    <div class="bg-white rounded-md border border-slate-200/90 shadow-2xs p-[5px] sm:p-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0 text-xs">
                <i class="fas fa-layer-group"></i>
            </span>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 truncate whitespace-nowrap">{{ __('SaaS Plans') }}</h1>
        </div>
        @if (auth()->user()?->owner_capabilities === null || in_array('plans.manage', auth()->user()->owner_capabilities ?? [], true))
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
                <form action="{{ route('owner.plans.seed-defaults') }}" method="POST" class="w-full sm:w-auto" @submit.prevent="Swal.fire({ title: 'Sync P1-P12 Plans?', text: 'Only missing standard plans will be added. Existing customized plans will NOT be overwritten.', icon: 'question', showCancelButton: true, confirmButtonColor: '#0891b2', confirmButtonText: 'Yes, Sync' }).then((r) => { if (r.isConfirmed) $el.submit(); })">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition border border-slate-200 inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer" title="Reset standard P1-P12 Plans">
                        <i class="fas fa-arrows-rotate text-slate-500 text-[10px]"></i>
                        <span>{{ __('Sync P1-P12') }}</span>
                    </button>
                </form>

                <a href="{{ route('owner.plans.create') }}" class="w-full sm:w-auto h-[34px] px-2.5 sm:px-3.5 rounded-md bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>{{ __('Add Pricing Plan') }}</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Plans" :value="$plans->total()" icon="fa-layer-group" theme="blue" />
        <x-owner.kpi-card title="Active Plans" :value="$activePlansCount" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Subscribers" :value="$totalSubscribers" icon="fa-users" theme="cyan" />
        <x-owner.kpi-card title="Starting Price" :value="currency($minPrice)" icon="fa-arrow-down-short-wide" theme="slate" />
        <x-owner.kpi-card title="Top Price" :value="currency($maxPrice)" icon="fa-arrow-up-wide-short" theme="purple" />
        <x-owner.kpi-card title="Popular Plan" :value="$popularPlan->name ?? '—'" icon="fa-star" theme="amber" />
    </div>

    <!-- Search & Filter Controls -->
    <x-owner.filter-toolbar
        action="{{ route('owner.plans.index') }}"
        reset-url="{{ route('owner.plans.index') }}"
        form-id="owner-plans-filter"
        :show-more-button="false"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <div class="relative">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                    <input type="text" name="search" x-model="searchQuery" value="{{ request('search', '') }}" placeholder="Search plan code, name or capacity..." class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear plan search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
                </div>
            </div>
            <select name="status" aria-label="Plan status" class="w-full md:w-36 flex-shrink-0 h-[34px] px-2.5 py-0 text-xs rounded-sm border border-slate-200 bg-slate-50 text-slate-700">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Disabled Only</option>
            </select>
            <select name="per_page" aria-label="Plans per page" class="w-full md:w-28 flex-shrink-0 h-[34px] px-2.5 py-0 text-xs rounded-sm border border-slate-200 bg-slate-50 text-slate-700">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" {{ (int) request('per_page', 15) === $size ? 'selected' : '' }}>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- Master Table -->
    <x-owner.table-shell
        :has-rows="$plans->isNotEmpty()"
        empty-title="No pricing plans found"
        empty-message="Create a pricing plan or sync the standard plan matrix."
        empty-icon="fa-layer-group"
    >
        <x-slot:head>
            <tr class="bg-slate-100/90 text-slate-700 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200 select-none">
                <th class="text-center w-12"><span>#</span></th>
                <th class="text-center"><span>Plan Name</span></th>
                <th class="text-center"><span>Customer Cap</span></th>
                <th class="text-center"><span>SMS Limit</span></th>
                <th class="text-center"><span>Standard / Mo</span></th>
                <th class="text-center"><span>Tenants</span></th>
                <th class="no-sort text-center"><span>Status</span></th>
                <th class="no-sort text-center"><span>Action</span></th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($plans as $index => $plan)
                <tr class="hover:bg-slate-50 transition {{ $plan->is_popular ? 'bg-amber-50/20' : '' }}">
                    <td class="py-2 px-3 border-r border-slate-200 text-center font-mono font-bold text-slate-500 whitespace-nowrap">
                        {{ $plans->firstItem() + $index }}
                    </td>
                    <td class="text-left whitespace-nowrap">
                        <a href="{{ route('owner.plans.show', $plan) }}" class="font-extrabold text-slate-900 hover:text-cyan-700 text-xs font-mono">{{ $plan->name }}</a>
                    </td>
                    <td class="text-right font-mono font-extrabold text-blue-700 whitespace-nowrap">
                        {{ number_format($plan->customer_limit) }} Users
                    </td>
                    <td class="text-right font-mono font-extrabold text-violet-700 whitespace-nowrap">
                        {{ number_format($plan->sms_parts_per_cycle) }}
                    </td>
                    <td class="text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                        @currency($plan->monthly_price)
                    </td>
                    <td class="text-right font-mono font-extrabold text-cyan-700 whitespace-nowrap">
                        {{ number_format($plan->tenants_count) }}
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                            {{ $plan->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button" @click="toggleMenu({{ $plan->id }}, $event)" class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 inline-flex items-center justify-center cursor-pointer" aria-label="Actions for {{ $plan->name }}">
                            <i class="fas fa-ellipsis-v text-[10px]"></i>
                        </button>
                        <template x-teleport="body">
                            <div x-show="activeMenu === {{ $plan->id }}" x-cloak :style="menuPos" @click.outside="activeMenu = null" class="fixed z-50 w-48 rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-lg">
                                <a href="{{ route('owner.plans.show', $plan) }}" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"><i class="fas fa-eye fa-fw"></i> View Details</a>
                                @if (auth()->user()?->owner_capabilities === null || in_array('plans.manage', auth()->user()->owner_capabilities ?? [], true))
                                    <a href="{{ route('owner.plans.edit', $plan) }}" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"><i class="fas fa-edit fa-fw"></i> Edit Configuration</a>
                                    <form action="{{ route('owner.plans.toggle', $plan) }}" method="POST" class="block">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-amber-700 hover:bg-amber-50 cursor-pointer"><i class="fas fa-power-off fa-fw"></i> {{ $plan->is_active ? 'Disable Plan' : 'Enable Plan' }}</button>
                                    </form>
                                    <button type="button" @click="activeMenu = null; confirmDeletePlan(@js($plan))" class="flex w-full items-center gap-2 rounded-md border-t border-slate-100 px-2 py-1.5 text-rose-700 hover:bg-rose-50 cursor-pointer"><i class="fas fa-trash-alt fa-fw"></i> Delete Plan</button>
                                @endif
                            </div>
                        </template>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            {{ $plans->links() }}
        </x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection

@push('scripts')
<script>
    function confirmDeletePlan(plan) {
        Swal.fire({
            title: 'Delete Pricing Plan?',
            html: '<p class="text-left text-xs text-slate-600">This will permanently delete <strong>' + String(plan.name).replace(/[&<>"']/g, function (char) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]; }) + '</strong>.</p>',
            icon: 'warning',
            iconColor: '#e11d48',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash-alt mr-1"></i> Yes, Delete Plan',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
                popup: 'rounded-2xl shadow-2xl border border-slate-200',
                title: 'text-sm font-bold text-slate-900',
                confirmButton: 'rounded-lg text-xs font-bold px-4 py-2 shadow-xs',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2 bg-slate-100 text-slate-700 border-0'
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/owner/plans/' + plan.id;
            form.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE">';
            document.body.appendChild(form);
            form.submit();
        });
    }
</script>
@endpush
