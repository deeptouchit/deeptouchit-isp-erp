@extends('owner.layouts.app')

@section('page-title', 'Subscriptions')

@section('content')
@php
    $subModal = session('subscription_modal');
    $subModalId = session('subscription_modal_id');
@endphp
<div class="space-y-3"
     @scroll.window="activeSubMenu = null"
     @resize.window="activeSubMenu = null"
     @keydown.escape.window="activeSubMenu = null; createModalOpen = false; subModalOpen = false"
     x-data="ownerSubscriptionsPage()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-repeat text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Tenant Subscriptions</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
            <button type="button" @click="openCreate()"
                    class="h-[34px] px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[10px]"></i>
                <span>New Subscription</span>
            </button>
        </div>
    </div>

    {{-- Global KPI Strip (6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total" :value="number_format($totalSubscriptions)" icon="fa-layer-group" theme="slate" meta="All records" />
        <x-owner.kpi-card title="Active" :value="number_format($activeCount)" icon="fa-check" theme="emerald" meta="In service" />
        <x-owner.kpi-card title="Trial" :value="number_format($trialCount)" icon="fa-flask" theme="blue" meta="Evaluation" />
        <x-owner.kpi-card title="Grace Period" :value="number_format($gracePeriodCount)" icon="fa-clock" theme="amber" meta="Past due alert" />
        <x-owner.kpi-card title="Suspended" :value="number_format($suspendedCount)" icon="fa-lock" theme="rose" meta="Paused" />
        <x-owner.kpi-card title="Auto Renew" :value="number_format($autoRenewCount)" icon="fa-sync-alt" theme="purple" :meta="$expiredCount . ' expired'" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.subscriptions.index') }}"
        reset-url="{{ route('owner.subscriptions.index') }}"
        form-id="owner-subscriptions-filter"
        :show-more-open="request()->filled('auto_renew')"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <label for="subscriptions-search" class="sr-only">Search ISP tenant</label>
                <input id="subscriptions-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Search ISP tenant, email, phone..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="status" aria-label="Subscription status" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="trial" @selected(request('status') === 'trial')>Trial</option>
                <option value="grace_period" @selected(request('status') === 'grace_period')>Grace Period</option>
                <option value="past_due" @selected(request('status') === 'past_due')>Past Due</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
            </select>
            <select name="plan_id" aria-label="Subscription plan" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Plans</option>
                @foreach($plans as $p)
                    <option value="{{ $p->id }}" @selected((string) request('plan_id') === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="billing_cycle" aria-label="Billing cycle" class="h-[34px] w-full md:w-32 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Cycles</option>
                <option value="monthly" @selected(request('billing_cycle') === 'monthly')>Monthly</option>
                <option value="yearly" @selected(request('billing_cycle') === 'yearly')>Yearly</option>
            </select>
            <select name="per_page" aria-label="Subscriptions per page" class="h-[34px] w-full md:w-28 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="auto_renew" aria-label="Auto renew" class="h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">Auto Renew: All</option>
                <option value="1" @selected(request('auto_renew') === '1')>Auto Renew: ON</option>
                <option value="0" @selected(request('auto_renew') === '0')>Auto Renew: OFF</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Subscriptions Table --}}
    <x-owner.table-shell
        :has-rows="$subscriptions->isNotEmpty()"
        empty-title="No subscriptions found"
        empty-message="No tenant subscriptions match the current filters."
        empty-icon="fa-repeat"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Plan</th>
                <th class="text-center">Cycle</th>
                <th class="text-center">Current Period</th>
                <th class="text-center">Next Billing</th>
                <th class="text-center">Auto Renew</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center no-sort w-16">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($subscriptions as $sub)
                @php
                    $tenantName = $sub->tenant?->company_name ?: ($sub->tenant?->name ?: 'Deleted Tenant');
                    $subJson = [
                        'id' => $sub->id,
                        'tenant' => $tenantName,
                        'status' => $sub->status,
                        'autoRenew' => (bool) $sub->auto_renew,
                        'periodEnd' => $sub->current_period_end ? $sub->current_period_end->format('Y-m-d') : '',
                        'renew_url' => route('owner.subscriptions.renew', $sub),
                        'status_url' => route('owner.subscriptions.status', $sub),
                    ];
                @endphp
                <tr class="hover:bg-slate-50 transition">
                    <td class="text-left whitespace-nowrap font-semibold text-slate-800">
                        @if($sub->tenant)
                            <a href="{{ route('owner.tenants.show', $sub->tenant) }}" class="text-cyan-700 hover:underline">{{ $tenantName }}</a>
                        @else
                            <span class="text-slate-400 italic">Deleted Tenant</span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 font-semibold text-[10px]">{{ $sub->plan?->name ?: 'Standard' }}</span>
                    </td>
                    <td class="text-center whitespace-nowrap font-mono uppercase text-[11px] text-slate-700">{{ $sub->billing_cycle ?: 'monthly' }}</td>
                    <td class="text-center whitespace-nowrap font-mono text-[11px] text-slate-700">
                        {{ $sub->current_period_start?->format('d-m-Y') ?? '—' }} → {{ $sub->current_period_end?->format('d-m-Y') ?? '—' }}
                    </td>
                    <td class="text-center whitespace-nowrap font-mono font-semibold text-slate-800">
                        {{ $sub->next_billing_date?->format('d-m-Y') ?? '—' }}
                    </td>
                    <td class="text-center whitespace-nowrap">
                        @if($sub->auto_renew)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[10px] border border-emerald-200">ON</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold text-[10px] border border-slate-200">OFF</span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        @php
                            $stClass = match ($sub->status) {
                                'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'trial' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'grace_period', 'past_due' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'suspended', 'expired' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold text-[10px] border {{ $stClass }}">{{ strtoupper(str_replace('_', ' ', $sub->status)) }}</span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                data-sub-id="{{ $sub->id }}"
                                data-sub='@json($subJson)'
                                aria-label="Subscription actions"
                                @click.stop="toggleSubMenu({{ \Illuminate\Support\Js::from($subJson) }}, $event)"
                                class="w-7 h-7 inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-xs"></i>
                        </button>
                        <form id="renew-sub-form-{{ $sub->id }}" action="{{ route('owner.subscriptions.renew', $sub) }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($subscriptions->hasPages() || $subscriptions->total() > 0)
                {{ $subscriptions->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="activeSubMenu" x-cloak @click.outside="activeSubMenu = null"
         class="fixed z-50 w-44 bg-white border border-slate-200 rounded-md shadow-xl p-1 text-left text-xs"
         :style="{ top: subMenuPos.top, bottom: subMenuPos.bottom, right: subMenuPos.right }">
        <button type="button"
                @click="const s = activeSubMenu; activeSubMenu = null; confirmRenewSub(s.id, s.tenant);"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-purple-700 hover:bg-purple-50 cursor-pointer">
            <i class="fas fa-sync-alt w-3.5 text-center text-[11px]"></i><span>Renew (+1 Period)</span>
        </button>
        <button type="button"
                @click="const s = activeSubMenu; activeSubMenu = null; openSubStatus(s);"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
            <i class="fas fa-sliders-h w-3.5 text-center text-[11px] text-cyan-600"></i><span>Update Status</span>
        </button>
    </div>

    {{-- Create Subscription Modal (Light natural, novalidate, inline @error) --}}
    <div x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden text-xs" @click.away="createModalOpen = false">
            <form id="create-sub-form" action="{{ route('owner.subscriptions.store') }}" method="POST" novalidate @submit="submitting = true">
                @csrf
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs"><i class="fas fa-plus"></i></span>
                        <h3 class="font-semibold text-slate-800 text-xs">New Subscription</h3>
                    </div>
                    <button type="button" @click="createModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
                </div>

                <div class="p-4 space-y-3">
                    <div class="space-y-1">
                        <label for="create_sub_tenant" class="block text-[11px] font-semibold text-slate-700">ISP Tenant <span class="text-rose-500">*</span></label>
                        <select id="create_sub_tenant" name="tenant_id" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($subModal === 'create' && $errors->has('tenant_id')) ? 'border-rose-500' : 'border-slate-300' }} text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="">-- Select Tenant --</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}" @selected($subModal === 'create' && (string) old('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                            @endforeach
                        </select>
                        @if($subModal === 'create') @error('tenant_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                    </div>

                    <div class="space-y-1">
                        <label for="create_sub_plan" class="block text-[11px] font-semibold text-slate-700">SaaS Plan <span class="text-rose-500">*</span></label>
                        <select id="create_sub_plan" name="plan_id" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($subModal === 'create' && $errors->has('plan_id')) ? 'border-rose-500' : 'border-slate-300' }} text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="">-- Select Plan --</option>
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}" @selected($subModal === 'create' && (string) old('plan_id') === (string) $p->id)>{{ $p->name }} (@currency($p->monthly_price)/mo)</option>
                            @endforeach
                        </select>
                        @if($subModal === 'create') @error('plan_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="create_sub_cycle" class="block text-[11px] font-semibold text-slate-700">Billing Cycle <span class="text-rose-500">*</span></label>
                            <select id="create_sub_cycle" name="billing_cycle" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($subModal === 'create' && $errors->has('billing_cycle')) ? 'border-rose-500' : 'border-slate-300' }} text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <option value="">-- Select Cycle --</option>
                                <option value="monthly" @selected($subModal === 'create' && old('billing_cycle') === 'monthly')>Monthly</option>
                                <option value="yearly" @selected($subModal === 'create' && old('billing_cycle') === 'yearly')>Yearly</option>
                            </select>
                            @if($subModal === 'create') @error('billing_cycle') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_sub_duration" class="block text-[11px] font-semibold text-slate-700">Duration (Months) <span class="text-rose-500">*</span></label>
                            <input id="create_sub_duration" type="number" min="1" max="60" name="duration_months" value="{{ $subModal === 'create' ? old('duration_months', '1') : '1' }}"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($subModal === 'create' && $errors->has('duration_months')) ? 'border-rose-500' : 'border-slate-300' }} font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($subModal === 'create') @error('duration_months') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>
                    </div>

                    <label class="p-2.5 rounded-md bg-slate-50 border border-slate-200 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_renew" value="1" @checked($subModal === 'create' && old('auto_renew')) class="rounded text-cyan-600 focus:ring-cyan-500">
                        <span class="text-slate-700 font-medium text-[11px]">Enable Auto Renew</span>
                    </label>
                </div>

                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="h-[34px] px-3.5 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="submitting" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs shadow-xs transition cursor-pointer">Create Subscription</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Update Status Modal (Light natural, novalidate, inline @error) --}}
    <div x-show="subModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden text-xs" @click.away="subModalOpen = false">
            <template x-if="selectedSub">
                <form id="status-sub-form" :action="selectedSub.status_url" method="POST" novalidate @submit="submitting = true">
                    @csrf
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs"><i class="fas fa-sliders-h"></i></span>
                            <h3 class="font-semibold text-slate-800 text-xs">Update Status — <span class="text-cyan-700" x-text="selectedSub.tenant"></span></h3>
                        </div>
                        <button type="button" @click="subModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
                    </div>

                    <div class="p-4 space-y-3">
                        <div class="space-y-1">
                            <label for="edit_sub_status" class="block text-[11px] font-semibold text-slate-700">Lifecycle State <span class="text-rose-500">*</span></label>
                            <select id="edit_sub_status" name="status" x-model="selectedSub.status" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($subModal === 'status' && $errors->has('status')) ? 'border-rose-500' : 'border-slate-300' }} text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <option value="">-- Select Status --</option>
                                <option value="active">Active</option>
                                <option value="trial">Trial</option>
                                <option value="grace_period">Grace Period</option>
                                <option value="past_due">Past Due</option>
                                <option value="suspended">Suspended</option>
                                <option value="expired">Expired</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                            @if($subModal === 'status') @error('status') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="edit_sub_period_end" class="block text-[11px] font-semibold text-slate-700">Period End Date</label>
                            <input id="edit_sub_period_end" type="date" name="current_period_end" x-model="selectedSub.periodEnd"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($subModal === 'status' && $errors->has('current_period_end')) ? 'border-rose-500' : 'border-slate-300' }} text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($subModal === 'status') @error('current_period_end') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <label class="p-2.5 rounded-md bg-slate-50 border border-slate-200 flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_renew" value="1" x-model="selectedSub.autoRenew" class="rounded text-cyan-600 focus:ring-cyan-500">
                            <span class="text-slate-700 font-medium text-[11px]">Enable Auto Renew</span>
                        </label>
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="subModalOpen = false" class="h-[34px] px-3.5 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition cursor-pointer">Cancel</button>
                        <button type="submit" :disabled="submitting" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs shadow-xs transition cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escapeSubHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[ch]);
}

function ownerSubscriptionsPage() {
    return {
        createModalOpen: false,
        subModalOpen: false,
        submitting: false,
        activeSubMenu: null,
        selectedSub: null,
        subMenuPos: { top: '0px', right: '0px', bottom: 'auto' },

        init() {
            this.$nextTick(() => {
                document.querySelectorAll('#create-sub-form, #status-sub-form').forEach((form) => {
                    form.querySelectorAll('input, select').forEach((el) => {
                        ['input', 'change'].forEach((evt) => {
                            el.addEventListener(evt, () => {
                                el.classList.remove('border-rose-500');
                                el.classList.add('border-slate-300');
                                const err = el.closest('div.space-y-1')?.querySelector('p.text-rose-600');
                                if (err) err.remove();
                            });
                        });
                    });
                });
            });

            @if($subModal === 'create')
                this.createModalOpen = true;
                this.$nextTick(() => document.querySelector('#create-sub-form .border-rose-500')?.focus());
            @elseif($subModal === 'status' && $subModalId)
                const btn = document.querySelector('button[data-sub-id="{{ (int) $subModalId }}"]');
                if (btn?.dataset.sub) {
                    const parsed = JSON.parse(btn.dataset.sub);
                    parsed.status = @json(old('status')) || parsed.status;
                    parsed.periodEnd = @json(old('current_period_end')) || parsed.periodEnd;
                    parsed.autoRenew = @json((bool) old('auto_renew'));
                    this.selectedSub = parsed;
                    this.subModalOpen = true;
                    this.$nextTick(() => document.querySelector('#status-sub-form .border-rose-500')?.focus());
                }
            @endif
        },

        openCreate() {
            this.submitting = false;
            this.createModalOpen = true;
        },

        openSubStatus(sub) {
            this.submitting = false;
            this.selectedSub = { ...sub };
            this.subModalOpen = true;
        },

        toggleSubMenu(subscription, event) {
            if (this.activeSubMenu && this.activeSubMenu.id === subscription.id) {
                this.activeSubMenu = null;
                return;
            }
            this.activeSubMenu = subscription;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 96;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';
            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = `${Math.max(10, window.innerHeight - Math.round(rect.top) + 2)}px`;
            } else {
                top = `${top}px`;
            }
            this.subMenuPos = { top, bottom, right: `${right}px` };
        }
    };
}

function confirmRenewSub(subId, tenantName) {
    const safeName = escapeSubHtml(tenantName);
    Swal.fire({
        title: 'Renew Subscription?',
        html: `<p class="text-xs text-slate-700">Extend subscription for <strong>"${safeName}"</strong> by +1 billing period?</p>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0891b2',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Renew',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('renew-sub-form-' + subId)?.submit();
        }
    });
}
</script>
@endpush
