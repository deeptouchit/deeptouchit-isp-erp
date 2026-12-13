@extends('tenant.layouts.app')

@section('title', __('Collector Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Portal')))

@section('content')
@php
    $authUser = $authUser ?? auth()->user();
    $isResellerCollector = $isResellerCollector ?? ($authUser && method_exists($authUser, 'isResellerCollector') && $authUser->isResellerCollector());
    $canCollect = $authUser && ($authUser->hasPermission('billing.collect') || $authUser->hasPermission('billing.collect_access'));
    $canCashHandover = $authUser && ($authUser->hasPermission('billing.cash_handover') || $authUser->hasPermission('billing.cash_handover_access') || $authUser->hasPermission('billing.cash_handover_create'));

    $collectHomeUrl = $isResellerCollector
        ? route('tenant.customers.index', ['status' => 'due'])
        : route('tenant.collector.collect-index', ['return_to' => 'dashboard']);
    $dueListUrl = $isResellerCollector
        ? route('tenant.customers.index', ['status' => 'due'])
        : route('tenant.collector.due-customers');
    $handoverUrl = route('tenant.finance.cash-handover');

    $dueCollection = $customers instanceof \Illuminate\Pagination\AbstractPaginator
        ? $customers->getCollection()
        : collect($customers);
    $firstCustomer = $dueCollection->first();
    $dueZones = $dueZones ?? collect();
    $progressPct = (int) ($stats['today_progress'] ?? 0);
    $currentMonthLabel = now()->translatedFormat('F Y');
    $collectorCustomersPayload = $dueCollection->map(fn ($c) => [
        'id' => $c->id,
        'customer_id' => $c->customer_id ?? $c->username ?? $c->id,
        'name' => $c->name,
        'phone' => $c->phone ?? '',
        'zone' => $c->zone ?? ($c->coverageZone->name ?? __('General')),
        'package' => $c->package->name ?? '-',
        'due_amount' => (float) ($c->due_amount ?? 0),
    ])->values();
@endphp

<div class="space-y-3" x-data="collectorDashboard()">
    {{-- =========================================================
         MOBILE VIEW (< lg)
         ========================================================= --}}
    <div class="lg:hidden space-y-2.5">
        {{-- Compact Collector Profile Row --}}
        <div class="flex items-center justify-between bg-white p-[5px] rounded-md border border-slate-200 shadow-2xs">
            <div class="flex items-center gap-2 min-w-0">
                <div class="relative flex-shrink-0">
                    <div class="w-9 h-9 rounded-full bg-pink-100 text-pink-700 font-bold text-xs flex items-center justify-center border border-pink-200">
                        {{ mb_strtoupper(mb_substr($authUser->name ?? 'C', 0, 2)) }}
                    </div>
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white"></span>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-900 truncate">{{ $authUser->name ?? __('Collector') }}</div>
                    <div class="text-[11px] text-slate-500 truncate">{{ __('Collector') }} &bull; {{ $tenant->company_name ?? $tenant->name }}</div>
                </div>
            </div>
            <a href="{{ $dueListUrl }}" class="text-[11px] font-semibold text-pink-700 px-2 py-1 rounded-md bg-pink-50 border border-pink-100 whitespace-nowrap">
                {{ __('Due') }}: {{ $stats['due'] ?? 0 }}
            </a>
        </div>

        {{-- Magenta Hero Collection Card --}}
        <div class="rounded-lg p-3.5 text-white shadow-sm relative overflow-hidden"
             style="background: linear-gradient(135deg, #9d0a4e 0%, #c80e62 60%, #a20c52 100%);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-pink-100" x-text="period === 'today' ? '{{ __('Today\'s Collection') }}' : '{{ __('This Month') }}'"></span>
                <button type="button"
                        @click="period = (period === 'today' ? 'month' : 'today')"
                        class="h-[28px] px-2.5 rounded-md bg-white/15 hover:bg-white/25 border border-white/25 text-[11px] font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-calendar-day text-[10px]"></i>
                    <span x-text="period === 'today' ? '{{ __('Today') }}' : '{{ __('This Month') }}'"></span>
                    <i class="fas fa-chevron-down text-[9px]"></i>
                </button>
            </div>

            <div class="mt-1.5 flex items-center gap-2.5">
                <div class="text-2xl font-extrabold font-mono tracking-tight" x-show="!hideAmounts">
                    <span x-show="period === 'today'">@currency($stats['today'] ?? 0)</span>
                    <span x-show="period === 'month'" x-cloak>@currency($stats['this_month'] ?? 0)</span>
                </div>
                <div class="text-2xl font-extrabold font-mono tracking-tight" x-show="hideAmounts" x-cloak>••••••</div>
                <button type="button" @click="hideAmounts = !hideAmounts" class="text-white/80 hover:text-white cursor-pointer" aria-label="{{ __('Toggle amount visibility') }}">
                    <i class="fas text-sm" :class="hideAmounts ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>

            <div class="mt-2.5 flex items-center gap-2">
                <div class="flex-1 h-2 rounded-full bg-white/20 overflow-hidden">
                    <div class="h-full rounded-full bg-pink-200 transition-all" style="width: {{ $progressPct }}%"></div>
                </div>
                <span class="text-[11px] font-bold font-mono">{{ $progressPct }}%</span>
            </div>
            <div class="mt-1 text-[11px] text-pink-100 font-mono">
                {{ __('Target') }}: @currency($stats['today_target'] ?? 0)
            </div>

            <div class="mt-3 pt-2.5 border-t border-white/20 grid grid-cols-2 gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-md bg-white/15 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-money-bill-wave text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-pink-100">{{ __('Cash') }}</div>
                        <div class="text-xs font-bold font-mono truncate" x-show="!hideAmounts">
                            <span x-show="period === 'today'">@currency($stats['today_cash'] ?? 0)</span>
                            <span x-show="period === 'month'" x-cloak>@currency($stats['month_cash'] ?? 0)</span>
                        </div>
                        <div class="text-xs font-bold font-mono" x-show="hideAmounts" x-cloak>••••</div>
                    </div>
                </div>
                <div class="flex items-center gap-2 min-w-0 border-l border-white/20 pl-2.5">
                    <div class="w-7 h-7 rounded-md bg-white/15 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-mobile-screen-button text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] text-pink-100">{{ __('Online') }}</div>
                        <div class="text-xs font-bold font-mono truncate" x-show="!hideAmounts">
                            <span x-show="period === 'today'">@currency($stats['today_online'] ?? 0)</span>
                            <span x-show="period === 'month'" x-cloak>@currency($stats['month_online'] ?? 0)</span>
                        </div>
                        <div class="text-xs font-bold font-mono" x-show="hideAmounts" x-cloak>••••</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cash in Hand Card --}}
        <div class="bg-white rounded-md border border-slate-200 p-3 shadow-2xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-md bg-pink-50 text-pink-700 border border-pink-100 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-wallet text-sm"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-500">{{ __('Cash in Hand') }}</div>
                    <div class="text-sm font-extrabold font-mono text-slate-900 truncate">@currency($stats['cash'] ?? 0)</div>
                </div>
            </div>
            @if($canCashHandover)
                <a href="{{ $handoverUrl }}"
                   class="h-[34px] px-3.5 rounded-md border border-pink-600 text-pink-700 hover:bg-pink-50 text-xs font-bold inline-flex items-center justify-center whitespace-nowrap transition">
                    {{ __('Handover') }}
                </a>
            @endif
        </div>

        {{-- 2 Mini Stat Cards: Collected & Due --}}
        <div class="grid grid-cols-2 gap-2">
            <div class="rounded-md bg-emerald-50 border border-emerald-200 p-2.5 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check text-xs"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-600 truncate">{{ __('Collected') }}</div>
                    <div class="text-sm font-extrabold text-slate-900">{{ $stats['receipts'] ?? 0 }} {{ __('pcs') }}</div>
                </div>
            </div>
            <div class="rounded-md bg-amber-50 border border-amber-200 p-2.5 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-clock text-xs"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-slate-600 truncate">{{ __('Due') }}</div>
                    <div class="text-sm font-extrabold text-slate-900">{{ $stats['due'] ?? 0 }} {{ __('pcs') }}</div>
                </div>
            </div>
        </div>

        {{-- Primary Collect Bill CTA --}}
        @if($canCollect)
            <a href="{{ $collectHomeUrl }}"
               class="w-full h-[40px] rounded-md text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-sm transition"
               style="background: linear-gradient(90deg, #b80c59 0%, #d81b6f 100%);">
                <i class="fas fa-plus"></i>
                <span>{{ __('Collect Bill') }}</span>
            </a>
        @endif

        {{-- Mobile Due Customers List --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-2xs p-2.5 space-y-2">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-900">{{ __('Due Customers') }}</h2>
                <a href="{{ $dueListUrl }}" class="text-[11px] font-semibold text-pink-700 hover:underline">
                    {{ __('View All') }} &rsaquo;
                </a>
            </div>
            <form method="GET" action="{{ route('tenant.dashboard') }}" class="flex items-center gap-1.5">
                <div class="relative flex-1">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="{{ __('Name, ID or mobile number') }}"
                           class="w-full h-[34px] pl-8 pr-2.5 rounded-md border border-slate-200 text-xs focus:border-pink-500 focus:ring-1 focus:ring-pink-500">
                </div>
                <button type="submit" class="h-[34px] w-[34px] rounded-md border border-slate-200 bg-slate-50 text-pink-700 flex items-center justify-center cursor-pointer" aria-label="{{ __('Filter') }}">
                    <i class="fas fa-filter text-xs"></i>
                </button>
            </form>

            <div class="divide-y divide-slate-100">
                @forelse($dueCollection as $c)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <a href="{{ $isResellerCollector ? route('tenant.customers.index', ['search' => $c->customer_id ?? $c->phone]) : route('tenant.collector.collect-page', $c->id) }}"
                           class="flex items-center gap-2 min-w-0 flex-1">
                            <div class="w-8 h-8 rounded-md bg-pink-50 text-pink-700 border border-pink-100 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-user text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $c->name }}</div>
                                <div class="text-[10px] text-slate-500 truncate">
                                    ID {{ $c->customer_id ?? $c->id }} &bull; {{ $c->zone ?? ($c->coverageZone->name ?? __('General')) }}
                                </div>
                            </div>
                        </a>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <span class="text-xs font-extrabold font-mono text-slate-900">@currency($c->due_amount ?? 0)</span>
                            @if(!empty($c->phone))
                                <a href="tel:{{ $c->phone }}"
                                   class="w-7 h-7 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center"
                                   aria-label="{{ __('Call') }}">
                                    <i class="fas fa-phone text-[11px]"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-4 text-center text-xs text-slate-500">{{ __('No due customers found.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- =========================================================
         DESKTOP VIEW (>= lg)
         ========================================================= --}}
    <div class="hidden lg:block space-y-3">
        {{-- Top Magenta Hero Banner --}}
        <div class="rounded-lg p-4 text-white shadow-sm grid grid-cols-4 gap-4 items-center"
             style="background: linear-gradient(135deg, #9d0a4e 0%, #c80e62 55%, #960a4a 100%);">
            <div class="pr-4 border-r border-white/20">
                <div class="text-xs font-semibold text-pink-100">{{ __('Today\'s Collection') }}</div>
                <div class="text-2xl font-extrabold font-mono mt-0.5">@currency($stats['today'] ?? 0)</div>
                <div class="mt-2 flex items-center gap-2">
                    <div class="flex-1 h-2 rounded-full bg-white/25 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-400" style="width: {{ $progressPct }}%"></div>
                    </div>
                    <span class="text-[11px] font-bold font-mono">{{ $progressPct }}%</span>
                </div>
            </div>

            <div class="pr-4 border-r border-white/20">
                <div class="text-xs font-semibold text-pink-100">{{ __('Cash') }}</div>
                <div class="text-2xl font-extrabold font-mono mt-0.5">@currency($stats['today_cash'] ?? 0)</div>
                <div class="text-[11px] text-pink-100/90 mt-1">{{ $stats['receipts'] ?? 0 }} {{ __('Receipts Today') }}</div>
            </div>

            <div class="pr-4 border-r border-white/20">
                <div class="text-xs font-semibold text-pink-100">{{ __('Online') }}</div>
                <div class="text-2xl font-extrabold font-mono mt-0.5">@currency($stats['today_online'] ?? 0)</div>
                <div class="text-[11px] text-pink-100/90 mt-1">{{ __('This Month') }}: @currency($stats['this_month'] ?? 0)</div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-pink-100">{{ __('Cash in Hand') }}</div>
                    <div class="text-2xl font-extrabold font-mono mt-0.5">@currency($stats['cash'] ?? 0)</div>
                </div>
                @if($canCashHandover)
                    <a href="{{ $handoverUrl }}"
                       class="h-[34px] px-3.5 rounded-md bg-white hover:bg-pink-50 text-pink-800 text-xs font-bold inline-flex items-center justify-center whitespace-nowrap shadow-xs transition">
                        {{ __('Handover') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- 2-Column Workbench --}}
        <div class="grid grid-cols-12 gap-3 items-start">
            {{-- Left: Due Customers Table --}}
            <section id="collectorDueSection" class="col-span-7 bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('Due Customers') }}</h2>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-pink-100 text-pink-800">{{ $stats['due'] ?? 0 }}</span>
                    </div>
                    <a href="{{ $dueListUrl }}" class="text-xs font-semibold text-pink-700 hover:underline">{{ __('View All') }}</a>
                </div>

                <form method="GET" action="{{ route('tenant.dashboard') }}" @submit.prevent="applyFilter($event)" class="p-3 border-b border-slate-100 flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                               placeholder="{{ __('Name, ID or mobile') }}"
                               class="w-full h-[34px] pl-8 pr-3 rounded-md border border-slate-200 text-xs focus:border-pink-500 focus:ring-1 focus:ring-pink-500">
                    </div>
                    <select name="zone" x-model="zoneFilter" @change="applyFilter()"
                            class="h-[34px] px-3 rounded-md border border-slate-200 text-xs bg-white text-slate-700 focus:border-pink-500 focus:ring-1 focus:ring-pink-500">
                        <option value="all">{{ __('All Areas') }}</option>
                        @foreach($dueZones as $zoneName)
                            <option value="{{ $zoneName }}" @selected(request('zone') === $zoneName)>{{ $zoneName }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-[34px] px-3 rounded-md bg-pink-700 hover:bg-pink-800 text-white text-xs font-semibold cursor-pointer">
                        {{ __('Filter') }}
                    </button>
                </form>

                <div id="collectorDueTableWrap" class="relative" :class="{ 'opacity-60 pointer-events-none': loadingDue }">
                    <script type="application/json" id="collectorDueCustomersJson">@json($collectorCustomersPayload)</script>
                    <div class="overflow-x-auto m-[3px]">
                    <table class="saas-table w-full text-xs">
                        <thead>
                            <tr>
                                <th class="text-center">{{ __('ID') }}</th>
                                <th class="text-left">{{ __('Customer') }}</th>
                                <th class="text-center">{{ __('Mobile') }}</th>
                                <th class="text-left">{{ __('Area') }}</th>
                                <th class="text-center">{{ __('Package') }}</th>
                                <th class="text-right">{{ __('Due') }}</th>
                                <th class="text-center w-8 no-sort"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dueCollection as $c)
                                <tr @click="selectCustomer({{ $c->id }})"
                                    class="cursor-pointer transition"
                                    :class="selectedId === {{ $c->id }} ? 'bg-pink-50/80 border-l-2 border-l-pink-600' : 'hover:bg-slate-50'">
                                    <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $c->customer_id ?? $c->id }}</td>
                                    <td class="whitespace-nowrap font-bold text-slate-900">{{ $c->name }}</td>
                                    <td class="whitespace-nowrap text-center font-mono text-slate-600">{{ $c->phone ?: '-' }}</td>
                                    <td class="whitespace-nowrap text-slate-600">{{ $c->zone ?? ($c->coverageZone->name ?? __('General')) }}</td>
                                    <td class="whitespace-nowrap text-center text-slate-700">{{ $c->package->name ?? '-' }}</td>
                                    <td class="whitespace-nowrap text-right font-mono font-bold text-slate-900">@currency($c->due_amount ?? 0)</td>
                                    <td class="whitespace-nowrap text-center text-pink-700">
                                        <i class="fas fa-chevron-right text-[10px]"></i>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-slate-500">{{ __('No due customers found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($customers instanceof \Illuminate\Pagination\AbstractPaginator && $customers->hasPages())
                    <div class="px-3.5 py-2.5 border-t border-slate-100" @click="handlePaginationClick($event)">
                        {{ $customers->links() }}
                    </div>
                @endif
                </div>
            </section>

            {{-- Right: Quick Collect Panel --}}
            <section class="col-span-5 bg-white rounded-md border border-slate-200 shadow-2xs p-4">
                <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                    <div class="w-7 h-7 rounded-md bg-pink-50 text-pink-700 flex items-center justify-center">
                        <i class="fas fa-receipt text-xs"></i>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('Collect Bill') }}</h2>
                </div>

                <template x-if="selected">
                    <form method="POST" action="{{ route('tenant.collector.collect') }}" @submit.prevent="confirmCollect($event)" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="customer_id" :value="selected.id">
                        <input type="hidden" name="payment_method" :value="method">

                        {{-- Customer Identity Card --}}
                        <div class="rounded-md border border-slate-200 bg-slate-50/70 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-pink-100 border border-pink-200 text-pink-700 flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-user text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate" x-text="selected.name"></div>
                                        <div class="text-[10px] text-slate-500 font-mono" x-text="'ID: ' + selected.customer_id"></div>
                                    </div>
                                </div>
                                <a :href="'tel:' + selected.phone" x-show="selected.phone"
                                   class="text-[11px] font-mono text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded flex items-center gap-1 flex-shrink-0 hover:bg-emerald-100">
                                    <i class="fas fa-phone text-[10px]"></i>
                                    <span x-text="selected.phone"></span>
                                </a>
                            </div>
                            <div class="pt-2 border-t border-slate-200/80 grid grid-cols-2 gap-2 text-[11px]">
                                <div class="truncate text-slate-600"><i class="fas fa-map-marker-alt text-slate-400 mr-1"></i><span x-text="selected.zone"></span></div>
                                <div class="truncate text-slate-600 text-right"><i class="fas fa-wifi text-slate-400 mr-1"></i><span x-text="selected.package"></span></div>
                            </div>
                        </div>

                        {{-- Billing Month & Locked Due Summary --}}
                        <div class="rounded-md bg-pink-50 border border-pink-100 px-3 py-2 flex items-center justify-between">
                            <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <i class="fas fa-calendar-alt text-pink-700"></i>
                                <span>{{ $currentMonthLabel }}</span>
                            </div>
                            <div class="text-sm font-extrabold font-mono text-pink-900" x-text="formatMoney(selected.due_amount)"></div>
                        </div>

                        {{-- Payment Method --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ __('Payment Method') }}</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" @click="method = 'cash'"
                                        class="h-[34px] rounded-md border text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition"
                                        :class="method === 'cash' ? 'bg-pink-50 border-pink-600 text-pink-800' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'">
                                    <i class="fas fa-check-circle text-emerald-600" x-show="method === 'cash'"></i>
                                    <span>{{ __('Cash') }}</span>
                                </button>
                                <button type="button" @click="method = 'bkash'"
                                        class="h-[34px] rounded-md border text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition"
                                        :class="method === 'bkash' ? 'bg-pink-50 border-pink-600 text-pink-800' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'">
                                    <i class="fas fa-paper-plane text-pink-600"></i>
                                    <span>bKash</span>
                                </button>
                                <button type="button" @click="method = 'nagad'"
                                        class="h-[34px] rounded-md border text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition"
                                        :class="method === 'nagad' ? 'bg-pink-50 border-pink-600 text-pink-800' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'">
                                    <i class="fas fa-mobile-alt text-rose-600"></i>
                                    <span>Nagad</span>
                                </button>
                            </div>
                        </div>

                        {{-- Transaction ID for Digital Payments --}}
                        <div x-show="method !== 'cash'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('Transaction ID / Reference') }}</label>
                            <input type="text" name="transaction_id" x-model="transactionId"
                                   placeholder="{{ __('e.g. TRX8A9B2C') }}"
                                   class="w-full h-[34px] px-3 rounded-md border border-slate-200 text-xs font-mono focus:border-pink-600 focus:ring-1 focus:ring-pink-600">
                        </div>

                        {{-- Locked Payable Amount (Collector cannot edit) --}}
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700">{{ __('Payable Amount') }}</label>
                                <span class="text-[10px] font-semibold text-slate-500 inline-flex items-center gap-1">
                                    <i class="fas fa-lock text-[9px]"></i> {{ __('Fixed') }}
                                </span>
                            </div>
                            <div class="flex items-center rounded-md border border-slate-200 bg-slate-100 overflow-hidden">
                                <span class="px-3 h-[36px] bg-slate-200/70 border-r border-slate-200 flex items-center text-xs font-bold text-slate-600">{{ $currencySymbol }}</span>
                                <input type="number" step="0.01" name="amount" :value="selected.due_amount" readonly tabindex="-1"
                                       class="w-full h-[36px] px-3 text-xs font-mono font-extrabold text-slate-800 bg-slate-100 border-0 focus:ring-0 cursor-not-allowed select-none">
                            </div>
                        </div>

                        {{-- Note --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('Note (Optional)') }}</label>
                            <input type="text" name="note" x-model="note" maxlength="200"
                                   placeholder="{{ __('Collection remarks...') }}"
                                   class="w-full h-[34px] px-3 rounded-md border border-slate-200 text-xs focus:border-pink-600 focus:ring-1 focus:ring-pink-600">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="send_sms" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>{{ __('Send SMS') }}</span>
                        </label>

                        @if($canCollect)
                            <button type="submit" :disabled="submitting || Number(selected.due_amount) <= 0"
                                    class="w-full h-[40px] rounded-md text-white text-xs font-bold shadow-sm cursor-pointer transition disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                                    style="background: linear-gradient(90deg, #b80c59 0%, #d81b6f 100%);">
                                <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                                <span x-text="submitting ? '{{ __('Processing...') }}' : '{{ __('Confirm Collection') }}'"></span>
                            </button>
                        @endif
                    </form>
                </template>

                <template x-if="!selected">
                    <div class="py-10 text-center text-xs text-slate-500">
                        {{ __('Select a due customer from the list to collect payment.') }}
                    </div>
                </template>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function collectorDashboard() {
    const customers = @js($collectorCustomersPayload);
    const currencySymbol = @js($currencySymbol);
    return {
        period: 'today',
        hideAmounts: false,
        loadingDue: false,
        submitting: false,
        transactionId: '',
        note: '',
        searchQuery: @js((string) request('search', '')),
        zoneFilter: @js((string) request('zone', 'all')),
        customers,
        selectedId: customers.length ? customers[0].id : null,
        selected: customers.length ? customers[0] : null,
        amount: customers.length ? customers[0].due_amount : '',
        method: 'cash',
        confirmCollect(event) {
            if (this.submitting || !this.selected || Number(this.selected.due_amount) <= 0) return;
            const form = event.target;
            const msg = `${this.selected.name} (ID: ${this.selected.customer_id})\n${this.formatMoney(this.selected.due_amount)} (${this.method.toUpperCase()})`;
            if (window.Swal) {
                Swal.fire({
                    title: @js(__('Confirm Collection')),
                    text: msg,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#b80c59',
                    confirmButtonText: @js(__('Yes, Confirm')),
                    cancelButtonText: @js(__('Cancel')),
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.submitting = true;
                        form.submit();
                    }
                });
            } else if (window.confirm(msg)) {
                this.submitting = true;
                form.submit();
            }
        },
        applyFilter() {
            const url = new URL(@js(route('tenant.dashboard')), window.location.origin);
            if (this.searchQuery.trim() !== '') {
                url.searchParams.set('search', this.searchQuery.trim());
            }
            if (this.zoneFilter && this.zoneFilter !== 'all') {
                url.searchParams.set('zone', this.zoneFilter);
            }
            this.fetchDueTable(url.toString());
        },
        handlePaginationClick(event) {
            const link = event.target.closest('a[href]');
            if (!link) return;
            event.preventDefault();
            this.fetchDueTable(link.href);
        },
        async fetchDueTable(url) {
            this.loadingDue = true;
            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('Network error');
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextWrap = doc.getElementById('collectorDueTableWrap');
                const curWrap = document.getElementById('collectorDueTableWrap');
                if (nextWrap && curWrap) {
                    curWrap.innerHTML = nextWrap.innerHTML;
                    if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                        window.Alpine.initTree(curWrap);
                    }
                    const jsonEl = curWrap.querySelector('#collectorDueCustomersJson');
                    if (jsonEl) {
                        this.customers = JSON.parse(jsonEl.textContent || '[]');
                        if (this.customers.length && !this.customers.some(c => c.id === this.selectedId)) {
                            this.selectCustomer(this.customers[0].id);
                        }
                    }
                    window.history.replaceState({}, '', url);
                }
            } catch (e) {
                window.location.href = url;
            } finally {
                this.loadingDue = false;
            }
        },
        selectCustomer(id) {
            const found = this.customers.find(c => c.id === id);
            if (!found) return;
            this.selectedId = found.id;
            this.selected = found;
            this.amount = found.due_amount;
        },
        formatMoney(val) {
            return currencySymbol + ' ' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        }
    };
}
</script>
@endpush
