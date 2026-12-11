@extends('tenant.layouts.app')

@section('title', (auth()->user()?->reseller_id !== null ? ('Bulk Bill & Due Payments - ' . ($tenant->company_name ?? $tenant->name ?? 'Reseller Portal')) : (__('Bulk Bill & Due Payments') . ' - ' . ($tenant->company_name ?? $tenant->name))))

@push('styles')
@if(false)
<style>
    .saas-table tbody tr.is-selected {
        background-color: #f0fdf4 !important;
    }
</style>
@endif
@if(auth()->user()?->reseller_id === null)
<style>
    /* Bulk payment dedicated page tweaks */
    .saas-table tbody tr.is-selected {
        background-color: #f0fdf4 !important;
    }
</style>
@endif
@endpush

@section('content')
@if(false)
<div class="space-y-3" x-data="bulkPaymentManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- 1. Top Header Bar (Icon + Title + Actions ONLY) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
            <div>
                <h1 class="text-sm font-bold text-slate-800 leading-none">{{ __('Bulk Bill & Due Payments') }}</h1>
            </div>
        </div>

        @php
            $bpAuth = auth()->user();
            $bpCanPrint = $bpAuth && ($bpAuth->hasPermission('billing.export') || $bpAuth->hasPermission('billing.collect') || $bpAuth->hasPermission('billing.collect_access'));
            $bpCanCustomers = $bpAuth && ($bpAuth->hasPermission('customers.access') || $bpAuth->hasPermission('customers.view'));
            $bpBtnCount = ($bpCanPrint ? 1 : 0) + ($bpCanCustomers ? 2 : 0);
            $bpGridClass = $bpBtnCount === 3 ? 'grid-cols-3' : ($bpBtnCount === 2 ? 'grid-cols-2' : 'grid-cols-1');
        @endphp
        @if($bpBtnCount > 0)
            <div class="grid {{ $bpGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($bpCanPrint)
                <!-- Print Statement / Demand Sheet -->
                <button type="button"
                        @click="printSelectedOrAll()"
                        class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer"
                        title="Print Bulk Bill Demand & Due Statement">
                    <i class="fas fa-print text-[11px]"></i>
                    <span class="truncate">{{ __('Print Sheet') }}</span>
                </button>
                @endif

                @if($bpCanCustomers)
                <!-- Due Customers List -->
                <a href="{{ route('tenant.customers.index', ['status' => 'due']) }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-arrow-left text-[10px]"></i>
                    <span class="truncate">{{ __('Due Customers') }}</span>
                </a>

                <!-- Customer Master -->
                <a href="{{ route('tenant.customers.index') }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-users text-[10px]"></i>
                    <span class="truncate">{{ __('All Customers') }}</span>
                </a>
                @endif
            </div>
        @endif
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Scope Subscribers -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('Subscribers') }}</span>
                <span class="text-[13px] font-bold text-slate-800 font-mono leading-tight block truncate">{{ number_format($kpis['total_subscribers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <!-- Metric 2: Total Gross Bill -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Gross Bill') }}</span>
                <span class="text-[13px] font-bold text-amber-700 font-mono leading-tight block truncate">@currency($kpis['gross_bill'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>

        <!-- Metric 3: Admin Share Net -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Admin Share') }}</span>
                <span class="text-[13px] font-bold text-emerald-700 font-mono leading-tight block truncate">@currency($kpis['admin_share'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

        <!-- Metric 4: Reseller Profit / Commission -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __('Your Profit') }}</span>
                <span class="text-[13px] font-bold text-indigo-700 font-mono leading-tight block truncate">@currency($kpis['reseller_commission'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] border border-indigo-100 flex-shrink-0">
                <i class="fas fa-percent"></i>
            </div>
        </div>

        <!-- Metric 5: Wallet Balance -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-slate-600 uppercase tracking-wider block truncate">{{ __('Wallet Balance') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-slate-800">
                    @currency($kpis['reseller_wallet'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-600 flex items-center justify-center text-[10px] border border-slate-200 flex-shrink-0">
                <i class="fas fa-wallet"></i>
            </div>
        </div>

        <!-- Metric 6: Total Available Balance -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Available Balance') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate {{ $kpis['reseller_available'] >= $kpis['admin_share'] ? 'text-emerald-700' : 'text-rose-600' }}">
                    @currency($kpis['reseller_available'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    <!-- 3. Filter Toolbar & Selection Controls -->
    <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs space-y-2.5">
        <form method="GET" action="{{ route('tenant.customers.bulk-payments') }}" class="space-y-2.5">
            
            <!-- Quick Selection Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-semibold text-slate-700 flex items-center gap-1.5">
                        <i class="fas fa-check-square text-cyan-600 text-xs"></i>
                        <span>Selection Status:</span>
                    </span>
                    <span class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-cyan-50 text-cyan-800 border border-cyan-200">
                        <span x-text="selectedIds.length"></span> / {{ $subscribers->total() }} Selected
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" 
                            @click="selectAllRows()" 
                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold border border-emerald-200 cursor-pointer shadow-2xs transition">
                        <i class="fas fa-check-double text-[10px] mr-1"></i>
                        Select All (<span x-text="tableRows.length"></span>)
                    </button>
                    <button type="button" 
                            @click="clearAllSelections()" 
                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold border border-slate-200 cursor-pointer shadow-2xs transition">
                        <i class="fas fa-xmark text-[10px] mr-1"></i>
                        Deselect All
                    </button>
                </div>
            </div>

            <!-- Filter Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                
                <!-- Zone Select -->
                <div>
                    <label class="block text-[10px] font-semibold uppercase text-slate-600 mb-0.5">Area / Zone</label>
                    <select name="zone" 
                            onchange="this.form.submit()"
                            class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">All Zones</option>
                        @foreach($zones as $z)
                            <option value="{{ $z }}" {{ $zone === $z ? 'selected' : '' }}>{{ $z }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Package Select -->
                <div>
                    <label class="block text-[10px] font-semibold uppercase text-slate-600 mb-0.5">Package</label>
                    <select name="package_id" 
                            onchange="this.form.submit()"
                            class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">All Packages</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ (string)$packageId === (string)$pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name ?: ($pkg->mikrotik_profile ?: ($pkg->package_name ?: 'Package #' . $pkg->id)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Select -->
                <div>
                    <label class="block text-[10px] font-semibold uppercase text-slate-600 mb-0.5">Status Filter</label>
                    <select name="status" 
                            onchange="this.form.submit()"
                            class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="all_due" {{ $status === 'all_due' ? 'selected' : '' }}>Pending Dues &amp; Expired</option>
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>ðŸŸ¢ Active Only</option>
                        <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>ðŸ”´ Expired Only</option>
                        <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>â›” Suspended Only</option>
                        <option value="due" {{ $status === 'due' ? 'selected' : '' }}>ðŸŸ¡ Due Only</option>
                    </select>
                </div>

                <!-- Per Page Selector -->
                <div>
                    <label class="block text-[10px] font-semibold uppercase text-slate-600 mb-0.5">Per Page</label>
                    <select name="per_page" 
                            onchange="this.form.submit()"
                            class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20 / page</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50 / page</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100 / page</option>
                        <option value="500" {{ $perPage == 500 ? 'selected' : '' }}>500 / page</option>
                    </select>
                </div>

                <!-- Search Input -->
                <div>
                    <label class="block text-[10px] font-semibold uppercase text-slate-600 mb-0.5">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="ID / Username / Phone..."
                           class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>

                <!-- Strict Filter & Reset Sequence (Rule 2.C) -->
                <div class="flex items-end gap-1.5 flex-shrink-0">
                    <button type="submit" 
                            class="flex-1 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs py-1.5 px-3 rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer" 
                            title="Apply Filters">
                        <i class="fas fa-filter text-[10px]"></i>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('tenant.customers.bulk-payments') }}" 
                       class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs py-1.5 px-2.5 rounded-lg border border-slate-200/80 transition flex items-center justify-center gap-1 cursor-pointer" 
                       title="Reset Filters">
                        <i class="fas fa-rotate-left text-[10px]"></i>
                        <span>Reset</span>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- 4. Master Table (<table class="saas-table"> Pure CSS System) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-8 text-center no-sort">
                            <input type="checkbox" 
                                   @change="toggleSelectAll($event)" 
                                   :checked="selectAll"
                                   class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer"
                                   title="Select All Subscribers on this page">
                        </th>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Zone</th>
                        <th>Package</th>
                        <th class="text-center">Status</th>
                        <th>Expiry</th>
                        <th class="text-right">Bill</th>
                        <th class="text-right">Due</th>
                        <th class="text-right">Payable</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscribers as $c)
                        @php
                            $statusBadge = $c->status_badge;
                            $packageName = $c->package_display_name;
                            $dueVal = (float)($c->due_amount > 0 ? $c->due_amount : ($c->monthly_bill ?: 0));
                        @endphp
                        <tr :class="{'is-selected': selectedIds.includes({{ $c->id }})}">
                            <!-- 0. Selection Checkbox -->
                            <td class="text-center">
                                <input type="checkbox" 
                                       :value="{{ $c->id }}" 
                                       :checked="selectedIds.includes({{ $c->id }})"
                                       @change="toggleRow({{ $c->id }}, {{ $dueVal }})"
                                       class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                            </td>

                            <!-- 1. Customer ID -->
                            <td class="font-mono text-cyan-800 font-semibold">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" target="_blank" class="hover:underline hover:text-cyan-600">
                                    {{ $c->customer_id }}
                                </a>
                            </td>

                            <!-- 2. Name -->
                            <td class="font-medium text-slate-900">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" target="_blank" class="hover:underline hover:text-cyan-600">
                                    {{ $c->name }}
                                </a>
                            </td>

                            <!-- 3. Username -->
                            <td class="font-mono text-slate-700">
                                {{ $c->username }}
                            </td>

                            <!-- 4. Phone -->
                            <td class="font-mono text-slate-600">
                                {{ $c->phone ?: '--' }}
                            </td>

                            <!-- 5. Zone -->
                            <td class="text-slate-600">
                                {{ $c->zone ?: '--' }}
                            </td>

                            <!-- 6. Package -->
                            <td class="font-medium text-slate-800">
                                {{ $packageName }}
                            </td>

                            <!-- 7. Status Badge -->
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $statusBadge['class'] }} shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>

                            <!-- 8. Expiry Date -->
                            <td class="font-mono text-slate-600">
                                {{ $c->expiry_date ? $c->expiry_date->format('d M Y') : '--' }}
                            </td>

                            <!-- 9. Monthly Bill -->
                            <td class="font-mono text-right text-slate-700">
                                @currency($c->monthly_bill)
                            </td>

                            <!-- 10. Due Amount -->
                            <td class="font-mono text-right font-semibold {{ $c->due_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                @currency($c->due_amount)
                            </td>

                            <!-- 11. Total Payable Amount -->
                            <td class="font-mono text-right font-bold text-emerald-700 bg-emerald-50/30">
                                @currency($dueVal)
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-8 text-center text-slate-400 text-xs italic bg-slate-50/50">
                                <i class="fas fa-users-slash text-2xl text-slate-300 mb-2 block"></i>
                                No subscribers found matching your bulk filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-50/80 border-t-2 border-slate-200 divide-y divide-slate-200/80 text-xs">
                    <!-- 1. Gross Bill -->
                    <tr>
                        <td colspan="11" class="text-right py-1.5 px-3 font-semibold text-slate-700">
                            Gross Bill (<span x-text="selectedIds.length"></span> Users):
                        </td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-amber-900">
                            {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedGrossBill.toFixed(2)"></span>
                        </td>
                    </tr>

                    <!-- 2. Reseller Profit -->
                    <tr>
                        <td colspan="11" class="text-right py-1.5 px-3 font-semibold text-indigo-800">
                            Your Profit (<span x-text="resellerCommissionRate"></span>%):
                        </td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-indigo-700">
                            {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedResellerCommission.toFixed(2)"></span>
                        </td>
                    </tr>

                    <!-- 3. Admin Share -->
                    <tr class="bg-emerald-50/50">
                        <td colspan="11" class="text-right py-1.5 px-3 font-bold text-emerald-900">
                            Admin Share (Net Payable):
                        </td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-emerald-800">
                            {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedAdminShare.toFixed(2)"></span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if($subscribers->hasPages())
            <div class="px-4 py-2 bg-slate-50/80 border-t border-slate-200">
                {{ $subscribers->links() }}
            </div>
        @endif
    </div>

    <!-- 5. TABLE BOTTOM LIVE FINANCIAL STRIP & SUBMISSION BOX -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-4 space-y-4">
        
        <!-- Live Financial Calculation Cards (4 Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            
            <!-- Card 1: Gross Total Bill -->
            <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-lg">
                <span class="text-[10px] font-semibold text-amber-800 uppercase tracking-wider block">1. Gross Total Bill</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-amber-900">
                        {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedGrossBill.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-amber-700">
                        (<span x-text="selectedIds.length"></span> Subscribers)
                    </span>
                </div>
            </div>

            <!-- Card 2: Admin Share -->
            <div class="p-3 bg-emerald-50/80 border border-emerald-200 rounded-lg">
                <span class="text-[10px] font-semibold text-emerald-800 uppercase tracking-wider block">2. Admin Share (Net)</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-emerald-900">
                        {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedAdminShare.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-emerald-700">
                        To Deduct
                    </span>
                </div>
            </div>

            <!-- Card 3: Reseller Profit -->
            <div class="p-3 bg-indigo-50/80 border border-indigo-200 rounded-lg">
                <span class="text-[10px] font-semibold text-indigo-800 uppercase tracking-wider block">3. Your Profit</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-indigo-900">
                        {{ $currencySymbol ?? 'à§³' }} <span x-text="selectedResellerCommission.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-indigo-700 font-mono">
                        <span x-text="resellerCommissionRate"></span>% Margin
                    </span>
                </div>
            </div>

            <!-- Card 4: Reseller Wallet -->
            <div class="p-3 bg-purple-50/80 border border-purple-200 rounded-lg" :class="{'ring-2 ring-rose-300 bg-rose-50/50': isWalletInsufficient && paymentMethod === 'reseller_wallet'}">
                <span class="text-[10px] font-semibold text-purple-800 uppercase tracking-wider block">4. Your Wallet</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono" :class="isWalletInsufficient ? 'text-rose-700' : 'text-purple-900'">
                        {{ $currencySymbol ?? 'à§³' }} <span x-text="resellerWalletBalance.toFixed(2)"></span>
                    </span>
                    <span class="text-[10px] font-medium" :class="isWalletInsufficient ? 'text-rose-600 font-bold' : 'text-purple-700'">
                        Avail: {{ $currencySymbol ?? 'à§³' }} <span x-text="resellerTotalAvailable.toFixed(2)"></span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Warning Alert if Wallet Insufficient -->
        <div x-show="paymentMethod === 'reseller_wallet' && isWalletInsufficient" 
             x-transition 
             class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800 flex items-center gap-2"
             style="display: none;">
            <i class="fas fa-triangle-exclamation text-rose-600 flex-shrink-0"></i>
            <span>Warning: Your available wallet balance ({{ $currencySymbol ?? 'à§³' }} <span x-text="resellerTotalAvailable.toFixed(2)"></span>) is less than Admin Share ({{ $currencySymbol ?? 'à§³' }} <span x-text="selectedAdminShare.toFixed(2)"></span>). Please recharge your wallet or choose another payment method.</span>
        </div>

        <!-- Payment Execution Form -->
        <form @submit.prevent="confirmAndExecuteBulkPayment()" class="pt-3 border-t border-slate-200">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
                
                <!-- Payment Method Select -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        Payment Method <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="paymentMethod" 
                            required
                            class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="reseller_wallet">ðŸ’¼ Reseller Wallet (Auto-Debit Admin Share)</option>
                        <option value="cash">ðŸ’µ Cash In Hand</option>
                        <option value="bkash">ðŸ“± bKash</option>
                        <option value="nagad">ðŸ“± Nagad</option>
                        <option value="rocket">ðŸ“± Rocket</option>
                        <option value="bank_transfer">ðŸ¦ Bank Transfer</option>
                        <option value="pos">ðŸ’³ Card / POS</option>
                        <option value="online">ðŸŒ Online Gateway</option>
                        <option value="other">âš™ï¸ Other</option>
                    </select>
                </div>

                <!-- Billing Month -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Billing Month</label>
                    <input type="text" 
                           x-model="billingMonth" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition"
                           placeholder="e.g. {{ date('F Y') }}">
                </div>

                <!-- Remarks / Notes -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Batch Remarks / Notes</label>
                    <input type="text" 
                           x-model="notes" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition"
                           placeholder="Optional batch notes...">
                </div>

                <!-- Submit Execution Button -->
                <div>
                    <button type="submit" 
                            :disabled="loading || selectedIds.length === 0 || (paymentMethod === 'reseller_wallet' && isWalletInsufficient)"
                            class="w-full px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="loading" style="display: none;"></i>
                        <i class="fas fa-check-double text-xs" x-show="!loading"></i>
                        <span>Confirm &amp; Process (<span x-text="selectedIds.length"></span>)</span>
                    </button>
                </div>
            </div>

            <!-- Automations Checkboxes -->
            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs font-medium text-slate-700">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" 
                           x-model="extendValidity" 
                           class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                    <span>Auto Extend Validity (+1 Month from expiry date)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" 
                           x-model="reactivateLine" 
                           class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                    <span>Auto Re-activate in MikroTik Router &amp; FreeRADIUS</span>
                </label>
            </div>
        </form>
    </div>

    <!-- 6. Toast Notification Container -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl shadow-lg text-xs font-semibold flex items-center gap-2 border"
         :class="{
             'bg-emerald-600 text-white border-emerald-700': toast.type === 'success',
             'bg-rose-600 text-white border-rose-700': toast.type === 'error',
             'bg-blue-600 text-white border-blue-700': toast.type === 'info'
         }"
         style="display: none;">
        <i class="fas" :class="{
            'fa-circle-check': toast.type === 'success',
            'fa-circle-xmark': toast.type === 'error',
            'fa-info-circle': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

</div>
@else
<div class="space-y-3" x-data="bulkPaymentManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-4 sm:py-2.5 rounded-md border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 leading-none truncate">{{ __('Bulk Bill & Due Payments') }}</h1>
        </div>

        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <!-- Print Statement / Demand Sheet -->
            <button type="button" 
                    @click="printSelectedOrAll()" 
                    class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer"
                    title="{{ __('Print Bulk Bill Demand & Due Statement') }}">
                <i class="fas fa-print text-[11px]"></i>
                <span class="truncate">{{ __('Print Sheet') }}</span>
            </button>

            <!-- Back to Due & Expired Customers -->
            <a href="{{ route('tenant.customers.due') }}" 
               class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span class="truncate">{{ __('Due Customers') }}</span>
            </a>

            <!-- Customer Master -->
            <a href="{{ route('tenant.customers.index') }}" 
               class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-users text-[10px]"></i>
                <span class="truncate">{{ __('All Customers') }}</span>
            </a>
        </div>
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Processing Mode -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Scope Mode') }}</span>
                <span class="text-[13px] font-bold text-slate-800 font-mono leading-tight block truncate">
                    {{ $mode === 'reseller' ? ($selectedReseller ? $selectedReseller->code ?: $selectedReseller->name : __('Reseller Scope')) : __('ISP Direct Retail') }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas {{ $mode === 'reseller' ? 'fa-handshake' : 'fa-building' }}"></i>
            </div>
        </div>

        <!-- Metric 2: Filtered Subscribers -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-cyan-700 uppercase tracking-wider block truncate">{{ __('Scope Subscribers') }}</span>
                <span class="text-[13px] font-bold text-cyan-700 font-mono leading-tight block">{{ number_format($kpis['total_subscribers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] border border-cyan-100 flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <!-- Metric 3: Total Gross Bill -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Total Gross Bill') }}</span>
                <span class="text-[13px] font-bold text-amber-700 font-mono leading-tight block">@currency($kpis['gross_bill'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>

        <!-- Metric 4: Admin Share (Payable) -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Admin Share') }}</span>
                <span class="text-[13px] font-bold text-emerald-700 font-mono leading-tight block">@currency($kpis['admin_share'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

        <!-- Metric 5: Reseller Commission -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __('Reseller Profit') }}</span>
                <span class="text-[13px] font-bold text-indigo-700 font-mono leading-tight block">@currency($kpis['reseller_commission'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] border border-indigo-100 flex-shrink-0">
                <i class="fas fa-percent"></i>
            </div>
        </div>

        <!-- Metric 6: Reseller Wallet -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-600 uppercase tracking-wider block truncate">{{ __('Reseller Wallet') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block {{ $kpis['reseller_available'] >= $kpis['admin_share'] ? 'text-slate-800' : 'text-rose-600' }}">
                    @currency($kpis['reseller_wallet'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-600 flex items-center justify-center text-[10px] border border-slate-200 flex-shrink-0">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
    </div>

    <!-- 3. Scope Mode Switcher & Filter Toolbar -->
    @php
        $activeMoreCount = collect([$zone, $packageId])->filter()->count();
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    @php
        $isResellerUser = auth()->user()?->isResellerUser() || auth()->user()?->reseller_id !== null;
        $activeMoreCount = (request('zone') ? 1 : 0) + (request('package_id') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.customers.bulk-payments')"
        :reset-url="route('tenant.customers.bulk-payments')"
        form-id="bulk-payments-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search customer name, ID, mobile, invoice...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            @if(!$isResellerUser)
            <select name="mode" aria-label="{{ __('Scope Mode') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-32 flex-shrink-0">
                <option value="reseller" {{ ($mode ?? 'reseller') === 'reseller' ? 'selected' : '' }}>{{ __('Resellers') }}</option>
                <option value="direct" {{ ($mode ?? 'reseller') === 'direct' ? 'selected' : '' }}>{{ __('ISP Direct') }}</option>
            </select>
            @if(($mode ?? 'reseller') === 'reseller')
            <select name="reseller_id" aria-label="{{ __('Filter by Reseller') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                <option value="">{{ __('All Resellers') }}</option>
                @foreach(($resellers ?? []) as $res)
                    <option value="{{ $res->id }}" {{ (string) ($resellerId ?? request('reseller_id')) === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                @endforeach
            </select>
            @endif
            @endif
            @if($isResellerUser)
            <select name="zone" aria-label="{{ __('Filter by Zone') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="">{{ __('All Zones') }}</option>
                @foreach(($zones ?? []) as $z)
                    <option value="{{ $z }}" {{ request('zone') === $z ? 'selected' : '' }}>{{ $z }}</option>
                @endforeach
            </select>
            <select name="package_id" aria-label="{{ __('Filter by Package') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-40 flex-shrink-0">
                <option value="">{{ __('All Packages') }}</option>
                @foreach(($packages ?? []) as $pkg)
                    <option value="{{ $pkg->id }}" {{ (string) request('package_id') === (string) $pkg->id ? 'selected' : '' }}>{{ $pkg->package_name }}</option>
                @endforeach
            </select>
            @endif
            <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="all_due" {{ request('status', 'all_due') === 'all_due' ? 'selected' : '' }}>{{ __('Due & Expired') }}</option>
                <option value="due" {{ request('status') === 'due' ? 'selected' : '' }}>{{ __('Due Only') }}</option>
                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('Expired Only') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="20" {{ request('per_page', 50) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 50) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 50) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        @if(!$isResellerUser)
        <x-slot:secondary>
            <select name="zone" aria-label="{{ __('Filter by Zone') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-44">
                <option value="">{{ __('All Zones') }}</option>
                @foreach(($zones ?? []) as $z)
                    <option value="{{ $z }}" {{ request('zone') === $z ? 'selected' : '' }}>{{ $z }}</option>
                @endforeach
            </select>
            <select name="package_id" aria-label="{{ __('Filter by Package') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-48">
                <option value="">{{ __('All Packages') }}</option>
                @foreach(($packages ?? []) as $pkg)
                    <option value="{{ $pkg->id }}" {{ (string) request('package_id') === (string) $pkg->id ? 'selected' : '' }}>{{ $pkg->package_name }}</option>
                @endforeach
            </select>
        </x-slot:secondary>
        @endif
    </x-owner.filter-toolbar>
                    <div>
                        <div class="font-bold text-purple-950 flex items-center gap-1.5">
                            <span>{{ $selectedReseller->name }}</span>
                            <span class="px-1.5 py-0.2 rounded bg-purple-200 text-purple-800 text-[10px] font-mono">{{ $selectedReseller->code ?: 'RES-' . $selectedReseller->id }}</span>
                        </div>
                        <div class="text-[11px] text-purple-700">
                            <span>📞 {{ $selectedReseller->mobile ?: __('N/A') }}</span>
    <!-- 4. Master Table (<table class="saas-table"> Pure CSS System) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-8 text-center no-sort">
                            <input type="checkbox" 
                                   @change="toggleSelectAll($event)" 
                                   :checked="selectAll"
                                   class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer"
                                   title="{{ __('Select All Subscribers on this page') }}">
                        </th>
                        <th>{{ __('ID') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Username') }}</th>
                        <th>{{ __('Phone') }}</th>
                        <th>{{ __('Zone') }}</th>
                        <th>{{ __('Package') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th>{{ __('Expiry') }}</th>
                        <th class="text-right">{{ __('Bill') }}</th>
                        <th class="text-right">{{ __('Due') }}</th>
                        <th class="text-right">{{ __('Payable') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscribers as $c)
                        @php
                            $statusBadge = $c->status_badge;
                            $packageName = $c->mikrotik_profile_name ?: ($c->package ? ($c->package->mikrotik_profile ?: ($c->package->name ?: $c->package->package_name)) : ($c->package_name ?: 'default'));
                            $dueVal = (float)($c->due_amount > 0 ? $c->due_amount : ($c->monthly_bill ?: 0));
                        @endphp
                        <tr :class="{'is-selected': selectedIds.includes({{ $c->id }})}">
                            <!-- 0. Selection Checkbox -->
                            <td class="text-center">
                                <input type="checkbox" 
                                       :value="{{ $c->id }}" 
                                       :checked="selectedIds.includes({{ $c->id }})"
                                       @change="toggleRow({{ $c->id }}, {{ $dueVal }})"
                                       class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                            </td>

                            <!-- 1. Customer ID -->
                            <td class="font-mono text-cyan-800 font-semibold">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" target="_blank" class="hover:underline hover:text-cyan-600">
                                    {{ $c->customer_id }}
                                </a>
                            </td>

                            <!-- 2. Name -->
                            <td class="font-medium text-slate-900">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" target="_blank" class="hover:underline hover:text-cyan-600">
                                    {{ $c->name }}
                                </a>
                            </td>

                            <!-- 3. Username -->
                            <td class="font-mono text-slate-700">
                                {{ $c->username }}
                            </td>

                            <!-- 4. Phone -->
                            <td class="font-mono text-slate-600">
                                {{ $c->phone ?: '--' }}
                            </td>

                            <!-- 5. Zone -->
                            <td class="text-slate-600">
                                {{ $c->zone ?: '--' }}
                            </td>

                            <!-- 6. Package -->
                            <td class="font-medium text-slate-800">
                                {{ $packageName }}
                            </td>

                            <!-- 7. Status Badge -->
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $statusBadge['class'] }} shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>

                            <!-- 8. Expiry Date -->
                            <td class="font-mono text-slate-600">
                                {{ $c->expiry_date ? $c->expiry_date->translatedFormat('d M Y') : '--' }}
                            </td>

                            <!-- 9. Monthly Bill -->
                            <td class="font-mono text-right text-slate-700">
                                @currency($c->monthly_bill)
                            </td>

                            <!-- 10. Due Amount -->
                            <td class="font-mono text-right font-semibold {{ $c->due_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                @currency($c->due_amount)
                            </td>

                            <!-- 11. Total Payable Amount -->
                            <td class="font-mono text-right font-bold text-emerald-700 bg-emerald-50/30">
                                @currency($dueVal)
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-8 text-center text-slate-400 text-xs italic bg-slate-50/50">
                                <i class="fas fa-users-slash text-2xl text-slate-300 mb-2 block"></i>
                                {{ __('No subscribers found matching your bulk filter criteria.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-50/80 border-t-2 border-slate-200 divide-y divide-slate-200/80 text-xs">
                    <!-- 1. Gross Bill -->
                    <tr>
                        <td colspan="11" class="text-right py-1.5 px-3 font-semibold text-slate-700" x-text="i18n.grossBillUsers.replace(':count', selectedIds.length)"></td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-amber-900">
                            {{ $currencySymbol ?? '৳' }} <span x-text="selectedGrossBill.toFixed(2)"></span>
                        </td>
                    </tr>

                    <!-- 2. Reseller Profit -->
                    <tr>
                        <td colspan="11" class="text-right py-1.5 px-3 font-semibold text-indigo-800" x-text="i18n.resellerProfitRate.replace(':rate', resellerCommissionRate)"></td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-indigo-700">
                            {{ $currencySymbol ?? '৳' }} <span x-text="selectedResellerCommission.toFixed(2)"></span>
                        </td>
                    </tr>

                    <!-- 3. Admin Share -->
                    <tr class="bg-emerald-50/50">
                        <td colspan="11" class="text-right py-1.5 px-3 font-bold text-emerald-900">
                            {{ __('Admin Share:') }}
                        </td>
                        <td class="text-right py-1.5 px-2.5 font-mono font-bold text-emerald-800">
                            {{ $currencySymbol ?? '৳' }} <span x-text="selectedAdminShare.toFixed(2)"></span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if($subscribers->hasPages())
            <div class="px-4 py-2 bg-slate-50/80 border-t border-slate-200">
                {{ $subscribers->links() }}
            </div>
        @endif
    </div>

    <!-- 5. TABLE BOTTOM LIVE FINANCIAL STRIP & SUBMISSION BOX -->
    <div class="bg-white rounded-md border border-slate-200 shadow-sm p-4 space-y-4">
        
        <!-- Live Financial Calculation Cards (4 Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            
            <!-- Card 1: Gross Total Bill -->
            <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-md">
                <span class="text-[10px] font-semibold text-amber-800 uppercase tracking-wider block">{{ __('1. Gross Bill') }}</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-amber-900">
                        {{ $currencySymbol ?? '৳' }} <span x-text="selectedGrossBill.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-amber-700" x-text="i18n.usersCountParen.replace(':count', selectedIds.length)"></span>
                </div>
            </div>

            <!-- Card 2: Admin Share -->
            <div class="p-3 bg-emerald-50/80 border border-emerald-200 rounded-md">
                <span class="text-[10px] font-semibold text-emerald-800 uppercase tracking-wider block">{{ __('2. Admin Share') }}</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-emerald-900">
                        {{ $currencySymbol ?? '৳' }} <span x-text="selectedAdminShare.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-emerald-700">
                        {{ __('Net Payable') }}
                    </span>
                </div>
            </div>

            <!-- Card 3: Reseller Profit -->
            <div class="p-3 bg-indigo-50/80 border border-indigo-200 rounded-md">
                <span class="text-[10px] font-semibold text-indigo-800 uppercase tracking-wider block">{{ __('3. Reseller Profit') }}</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono text-indigo-900">
                        {{ $currencySymbol ?? '৳' }} <span x-text="selectedResellerCommission.toFixed(2)"></span>
                    </span>
                    <span class="text-[10.5px] font-medium text-indigo-700 font-mono" x-text="i18n.profitRateLabel.replace(':rate', resellerCommissionRate)"></span>
                </div>
            </div>

            <!-- Card 4: Reseller Wallet -->
            <div class="p-3 bg-purple-50/80 border border-purple-200 rounded-md" :class="{'ring-2 ring-rose-300 bg-rose-50/50': isWalletInsufficient && paymentMethod === 'reseller_wallet'}">
                <span class="text-[10px] font-semibold text-purple-800 uppercase tracking-wider block">{{ __('4. Reseller Wallet') }}</span>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-base font-bold font-mono" :class="isWalletInsufficient ? 'text-rose-700' : 'text-purple-900'">
                        {{ $currencySymbol ?? '৳' }} <span x-text="resellerWalletBalance.toFixed(2)"></span>
                    </span>
                    <span class="text-[10px] font-medium" :class="isWalletInsufficient ? 'text-rose-600 font-bold' : 'text-purple-700'">
                        <span x-show="mode === 'reseller'" x-text="i18n.availBalance.replace(':currency', currencySymbol).replace(':amount', resellerTotalAvailable.toFixed(2))"></span>
                        <span x-show="mode !== 'reseller'">{{ __('ISP HQ') }}</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Warning Alert if Wallet Insufficient -->
        <div x-show="mode === 'reseller' && paymentMethod === 'reseller_wallet' && isWalletInsufficient" 
             x-transition 
             class="p-2.5 bg-rose-50 border border-rose-200 rounded-md text-xs text-rose-800 flex items-center gap-2">
            <i class="fas fa-triangle-exclamation text-rose-600"></i>
            <span x-text="i18n.walletInsufficientWarning.replaceAll(':currency', currencySymbol).replace(':available', resellerTotalAvailable.toFixed(2)).replace(':required', selectedAdminShare.toFixed(2))"></span>
        </div>

        <!-- Payment Method Selection & Execution Form -->
        <form @submit.prevent="confirmAndExecuteBulkPayment()" class="pt-3 border-t border-slate-200">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
                
                <!-- Payment Method Select -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="paymentMethod" 
                            required
                            class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-semibold focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <template x-if="mode === 'reseller'">
                            <option value="reseller_wallet">💼 {{ __('Reseller Wallet (Auto-Debit Admin Share)') }}</option>
                        </template>
                        <option value="cash">💵 {{ __('Cash in Hand') }}</option>
                        <option value="bkash">📱 {{ __('bKash') }}</option>
                        <option value="nagad">📱 {{ __('Nagad') }}</option>
                        <option value="rocket">📱 {{ __('Rocket') }}</option>
                        <option value="bank_transfer">🏦 {{ __('Bank Transfer') }}</option>
                        <option value="pos">💳 {{ __('Card / POS') }}</option>
                        <option value="online">🌐 {{ __('Online Gateway') }}</option>
                        <option value="other">⚙️ {{ __('Other') }}</option>
                    </select>
                </div>

                <!-- Billing Month -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Billing Month') }}</label>
                    <input type="text" 
                           x-model="billingMonth" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition"
                           placeholder="{{ __('e.g. :month', ['month' => now()->translatedFormat('F Y')]) }}">
                </div>

                <!-- Remarks / Notes -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Batch Remarks / Notes') }}</label>
                    <input type="text" 
                           x-model="notes" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition"
                           placeholder="{{ __('Optional batch notes...') }}">
                </div>

                <!-- Submit Execution Button -->
                <div>
                    <button type="submit" 
                            :disabled="loading || selectedIds.length === 0 || (paymentMethod === 'reseller_wallet' && isWalletInsufficient)"
                            class="w-full px-4 py-2 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="loading" style="display: none;"></i>
                        <i class="fas fa-check-double text-xs" x-show="!loading"></i>
                        <span x-text="i18n.confirmAndProcess.replace(':count', selectedIds.length)"></span>
                    </button>
                </div>
            </div>

            <!-- Automations Checkboxes -->
            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs font-medium text-slate-700">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" 
                           x-model="extendValidity" 
                           class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                    <span>{{ __('Auto Extend Validity (+1 Month from expiry date)') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" 
                           x-model="reactivateLine" 
                           class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 text-xs cursor-pointer">
                    <span>{{ __('Auto Re-activate in MikroTik Router & FreeRADIUS') }}</span>
                </label>
            </div>
        </form>
    </div>

    <!-- 6. Toast Notification Floating Container -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-5 right-5 z-50 max-w-sm p-3 rounded-md shadow-xl text-xs font-medium border flex items-center gap-2"
         :class="toast.type === 'success' ? 'bg-emerald-900 text-white border-emerald-700' : 'bg-rose-900 text-white border-rose-700'"
         style="display: none;">
        <i class="fas" :class="toast.type === 'success' ? 'fa-check-circle text-emerald-400' : 'fa-triangle-exclamation text-rose-400'"></i>
        <span x-text="toast.message"></span>
    </div>

</div>
@endif
@endsection

@push('scripts')
@if(false)
<script>
function bulkPaymentManager() {
    return {
        tableRows: @js($subscribers->map(function($c) {
            return [
                'id' => $c->id,
                'due' => (float)($c->due_amount > 0 ? $c->due_amount : ($c->monthly_bill ?: 0)),
            ];
        })),
        selectedIds: [],
        selectAll: false,
        paymentMethod: 'reseller_wallet',
        billingMonth: '{{ date('F Y') }}',
        notes: '',
        extendValidity: true,
        reactivateLine: true,
        loading: false,

        // Financial metrics from server
        resellerCommissionRate: {{ (float)($kpis['commission_rate'] ?? 0) }},
        resellerWalletBalance: {{ (float)($kpis['reseller_wallet'] ?? 0) }},
        resellerCreditLimit: {{ (float)($kpis['reseller_credit'] ?? 0) }},
        resellerTotalAvailable: {{ (float)($kpis['reseller_available'] ?? 0) }},
        currencySymbol: '{{ $currencySymbol ?? 'à§³' }}',

        toast: {
            show: false,
            message: '',
            type: 'info'
        },

        init() {
            // By default auto-select all subscribers on the page
            this.selectAllRows();
        },

        showToast(message, type = 'info') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        },

        // Toggle individual row
        toggleRow(id, due) {
            const index = this.selectedIds.indexOf(id);
            if (index > -1) {
                this.selectedIds.splice(index, 1);
            } else {
                this.selectedIds.push(id);
            }
            this.selectAll = (this.selectedIds.length === this.tableRows.length && this.tableRows.length > 0);
        },

        // Toggle select all checkbox in table header
        toggleSelectAll(event) {
            if (event.target.checked) {
                this.selectAllRows();
            } else {
                this.clearAllSelections();
            }
        },

        selectAllRows() {
            this.selectedIds = this.tableRows.map(r => r.id);
            this.selectAll = this.tableRows.length > 0;
        },

        clearAllSelections() {
            this.selectedIds = [];
            this.selectAll = false;
        },

        // Computed Selected Gross Bill
        get selectedGrossBill() {
            return this.tableRows
                .filter(r => this.selectedIds.includes(r.id))
                .reduce((sum, r) => sum + (parseFloat(r.due) || 0), 0);
        },

        // Computed Selected Reseller Commission
        get selectedResellerCommission() {
            const gross = this.selectedGrossBill;
            return (gross * this.resellerCommissionRate) / 100;
        },

        // Computed Selected Admin Share Net
        get selectedAdminShare() {
            const gross = this.selectedGrossBill;
            const comm = this.selectedResellerCommission;
            return Math.max(0, gross - comm);
        },

        // Computed Check if Reseller Wallet is Insufficient for Admin Share
        get isWalletInsufficient() {
            if (this.paymentMethod === 'reseller_wallet') {
                return this.resellerTotalAvailable < this.selectedAdminShare;
            }
            return false;
        },

        printSelectedOrAll() {
            let url = new URL("{{ route('tenant.customers.bulk-payments.print') }}", window.location.origin);
            const currentParams = new URLSearchParams(window.location.search);
            currentParams.forEach((val, key) => url.searchParams.set(key, val));
            if (this.selectedIds.length > 0 && this.selectedIds.length < this.tableRows.length) {
                url.searchParams.set('ids', this.selectedIds.join(','));
            }
            window.open(url.toString(), '_blank');
        },

        // Confirm & Execute Bulk Payment
        async confirmAndExecuteBulkPayment() {
            if (this.selectedIds.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Subscribers Selected',
                        text: 'Please select at least one subscriber before processing bulk payments.',
                        confirmButtonColor: '#0891b2'
                    });
                } else {
                    alert('Please select at least one subscriber.');
                }
                return;
            }

            if (this.paymentMethod === 'reseller_wallet' && this.isWalletInsufficient) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Insufficient Wallet Balance',
                        html: `Your total available balance is <b>${this.currencySymbol} ${this.resellerTotalAvailable.toFixed(2)}</b>, but required Admin Share is <b>${this.currencySymbol} ${this.selectedAdminShare.toFixed(2)}</b>.<br><br>Please recharge your wallet or choose a different payment method.`,
                        confirmButtonColor: '#e11d48'
                    });
                } else {
                    alert('Insufficient Wallet Balance.');
                }
                return;
            }

            const count = this.selectedIds.length;
            const grossFormatted = `${this.currencySymbol} ${this.selectedGrossBill.toFixed(2)}`;
            const adminShareFormatted = `${this.currencySymbol} ${this.selectedAdminShare.toFixed(2)}`;
            const profitFormatted = `${this.currencySymbol} ${this.selectedResellerCommission.toFixed(2)}`;

            let confirmHtml = `
                <div class="text-left text-xs space-y-2">
                    <p>Are you sure you want to process bulk payments for <b>${count}</b> selected subscribers?</p>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-lg space-y-1 font-mono text-xs">
                        <div class="flex justify-between"><span>Gross Total Bill:</span> <b>${grossFormatted}</b></div>
                        <div class="flex justify-between text-indigo-700"><span>Your Profit (${this.resellerCommissionRate}%):</span> <b>+${profitFormatted}</b></div>
                        <div class="flex justify-between text-emerald-700 border-t border-slate-200 pt-1 font-bold"><span>Admin Share Net:</span> <b>${adminShareFormatted}</b></div>
                        <div class="flex justify-between text-slate-700 pt-1"><span>Payment Method:</span> <b>${this.paymentMethod.toUpperCase()}</b></div>
                    </div>
                </div>
            `;

            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: 'Confirm Bulk Payment',
                    html: confirmHtml,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: `<i class="fas fa-check-double mr-1"></i> Yes, Process ${count} Subscribers`,
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b'
                });

                if (!result.isConfirmed) {
                    return;
                }
            } else {
                if (!confirm(`Are you sure you want to process bulk payments for ${count} subscribers?`)) {
                    return;
                }
            }

            this.loading = true;

            try {
                const res = await fetch(`{{ route('tenant.customers.bulk-payments.process') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        customer_ids: this.selectedIds,
                        payment_method: this.paymentMethod,
                        billing_month: this.billingMonth,
                        notes: this.notes,
                        extend_validity: this.extendValidity,
                        reactivate_line: this.reactivateLine
                    })
                });

                const data = await res.json();

                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: 'Bulk Processing Complete!',
                            text: data.message || `Successfully processed payments for ${data.processed_count} subscribers.`,
                            confirmButtonColor: '#0891b2'
                        });
                    } else {
                        alert(data.message);
                    }
                    window.location.reload();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Bulk Processing Failed',
                            text: data.message || 'An error occurred during bulk payment processing.',
                            confirmButtonColor: '#e11d48'
                        });
                    } else {
                        alert(data.message || 'An error occurred.');
                    }
                }
            } catch (err) {
                console.error(err);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'An unexpected connection error occurred. Please try again.',
                        confirmButtonColor: '#e11d48'
                    });
                } else {
                    alert('Network error occurred.');
                }
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@else
<script>
function bulkPaymentManager() {
    const rawRows = @json($subscribers->map(fn($c) => [
        'id' => $c->id,
        'due' => (float)($c->due_amount > 0 ? $c->due_amount : ($c->monthly_bill ?: 0))
    ]));

    return {
        mode: @json($mode),
        selectedResellerId: @json($resellerId ?? ''),
        currencySymbol: @json($currencySymbol ?? '৳'),
        resellerCommissionRate: {{ (float)($kpis['commission_rate'] ?? 0) }},
        resellerWalletBalance: {{ (float)($kpis['reseller_wallet'] ?? 0) }},
        resellerCreditLimit: {{ (float)($kpis['reseller_credit'] ?? 0) }},
        resellerTotalAvailable: {{ (float)($kpis['reseller_available'] ?? 0) }},
        
        tableRows: rawRows,
        selectedIds: rawRows.map(r => r.id), // Auto-select rows by default for fast bulk payment
        selectedDueMap: rawRows.reduce((acc, cur) => { acc[cur.id] = cur.due; return acc; }, {}),
        selectAll: true,

        showMoreFilters: {{ ($isMoreOpen ?? false) ? 'true' : 'false' }},
        searchQuery: @json($search ?? ''),

        i18n: {
            selectAll: @json(__('Select All (:count)')),
            grossBillUsers: @json(__('Gross Bill (:count Users):')),
            resellerProfitRate: @json(__('Reseller Profit (:rate%):')),
            usersCountParen: @json(__('(:count Users)')),
            profitRateLabel: @json(__(':rate% Profit')),
            availBalance: @json(__('Avail: :currency :amount')),
            walletInsufficientWarning: @json(__('Warning: Reseller available balance (:currency :available) is less than Admin Share (:currency :required). Please top up reseller wallet or choose Cash/Online payment method.')),
            confirmAndProcess: @json(__('Confirm & Process (:count)')),
            noSubscribersTitle: @json(__('No Subscribers Selected')),
            noSubscribersText: @json(__('Please select at least one subscriber from the table for bulk payment.')),
            noSubscribersToast: @json(__('Please select at least one subscriber for bulk payment.')),
            insufficientWalletTitle: @json(__('Insufficient Reseller Wallet')),
            insufficientWalletText: @json(__('Reseller available balance is insufficient for admin share payment.')),
            insufficientWalletToast: @json(__('Reseller wallet balance is insufficient for admin share payment.')),
            totalSelected: @json(__('Total Selected:')),
            subscribersCount: @json(__(':count Subscribers')),
            grossTotalBill: @json(__('Gross Total Bill:')),
            adminShareDue: @json(__('Admin Share (Due):')),
            resellerProfit: @json(__('Reseller Profit:')),
            paymentMethodLabel: @json(__('Payment Method:')),
            billingMonthLabel: @json(__('Billing Month:')),
            autoExtendLine: @json(__('✓ Auto extend validity (+1 month)')),
            autoReactivateLine: @json(__('✓ Auto reactivate in MikroTik & FreeRADIUS')),
            confirmTitle: @json(__('Confirm Bulk Payment?')),
            confirmBtn: @json(__('Yes, Confirm & Process')),
            cancelBtn: @json(__('Cancel')),
            confirmFallback: @json(__("Process bulk payment for :count subscribers?\nGross Total: :currency:gross\nAdmin Share: :currency:admin\nMethod: :method")),
            batchSuccessTitle: @json(__('Batch Processed Successfully!')),
            processingFailedTitle: @json(__('Processing Failed')),
            processingFailedText: @json(__('Bulk payment execution failed.')),
            networkErrorTitle: @json(__('Network Error')),
            networkErrorText: @json(__('An unexpected network error occurred during bulk payment processing.')),
            networkErrorToast: @json(__('Network error during bulk payment processing.')),
            methodLabels: {
                reseller_wallet: @json(__('Reseller Wallet')),
                cash: @json(__('Cash in Hand')),
                bkash: @json(__('bKash')),
                nagad: @json(__('Nagad')),
                rocket: @json(__('Rocket')),
                bank_transfer: @json(__('Bank Transfer')),
                pos: @json(__('Card / POS')),
                online: @json(__('Online Gateway')),
                other: @json(__('Other'))
            }
        },

        clearLiveSearch() {
            this.searchQuery = '';
            const rows = document.querySelectorAll('.saas-table tbody tr:not(.no-record-row)');
            rows.forEach(row => { row.style.display = ''; });
            const form = document.getElementById('bulkPaymentFilterForm');
            if (form) {
                const input = form.querySelector('input[name="search"]');
                if (input) input.value = '';
                form.submit();
            }
        },

        filterRowsOnly(val) {
            const term = (val || '').trim().toLowerCase();
            const rows = document.querySelectorAll('.saas-table tbody tr:not(.no-record-row)');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = !term || text.includes(term);
                row.style.display = matches ? '' : 'none';
            });
        },

        submitSearchNow() {
            const form = document.getElementById('bulkPaymentFilterForm');
            if (form) form.submit();
        },

        paymentMethod: @json($mode === 'reseller' && $selectedReseller ? 'reseller_wallet' : 'cash'),
        billingMonth: @json(date('F Y')),
        requestKey: (window.crypto && typeof window.crypto.randomUUID === 'function')
            ? window.crypto.randomUUID()
            : `bulk-pay-${Date.now()}-${Math.random().toString(36).slice(2)}`,
        notes: '',
        extendValidity: true,
        reactivateLine: true,
        loading: false,

        toast: {
            show: false,
            message: '',
            type: 'success',
            timeout: null
        },

        showToast(msg, type = 'success') {
            this.toast.message = msg;
            this.toast.type = type;
            this.toast.show = true;
            if (this.toast.timeout) clearTimeout(this.toast.timeout);
            this.toast.timeout = setTimeout(() => { this.toast.show = false; }, 4000);
        },

        get selectedGrossBill() {
            let sum = 0;
            for (const id of this.selectedIds) {
                sum += (this.selectedDueMap[id] || 0);
            }
            return sum;
        },

        get selectedResellerCommission() {
            if (this.mode === 'reseller' && this.resellerCommissionRate > 0) {
                return (this.selectedGrossBill * this.resellerCommissionRate) / 100;
            }
            return 0.00;
        },

        get selectedAdminShare() {
            return Math.max(0, this.selectedGrossBill - this.selectedResellerCommission);
        },

        get isWalletInsufficient() {
            if (this.mode === 'reseller' && this.paymentMethod === 'reseller_wallet') {
                return this.resellerTotalAvailable < this.selectedAdminShare;
            }
            return false;
        },

        setMode(newMode) {
            this.mode = newMode;
            if (newMode === 'direct') {
                this.selectedResellerId = '';
                this.paymentMethod = 'cash';
                this.resellerCommissionRate = 0;
            }
            // Auto submit form with new mode
            const url = new URL(window.location.href);
            url.searchParams.set('mode', newMode);
            if (newMode === 'direct') {
                url.searchParams.delete('reseller_id');
            }
            window.location.href = url.toString();
        },

        onResellerChange(e) {
            const selectEl = e.target;
            const opt = selectEl.options[selectEl.selectedIndex];
            if (opt && opt.dataset) {
                this.resellerCommissionRate = parseFloat(opt.dataset.commission || 0);
                this.resellerWalletBalance = parseFloat(opt.dataset.wallet || 0);
                this.resellerCreditLimit = parseFloat(opt.dataset.credit || 0);
                this.resellerTotalAvailable = this.resellerWalletBalance + this.resellerCreditLimit;
            }
            selectEl.form.submit();
        },

        toggleSelectAll(e) {
            this.selectAll = e.target.checked;
            if (this.selectAll) {
                this.selectedIds = this.tableRows.map(r => r.id);
            } else {
                this.selectedIds = [];
            }
        },

        selectAllRows() {
            this.selectedIds = this.tableRows.map(r => r.id);
            this.selectAll = true;
        },

        clearAllSelections() {
            this.selectedIds = [];
            this.selectAll = false;
        },

        toggleRow(id, due) {
            const idx = this.selectedIds.indexOf(id);
            if (idx > -1) {
                this.selectedIds.splice(idx, 1);
                this.selectAll = false;
            } else {
                this.selectedIds.push(id);
                if (this.selectedIds.length === this.tableRows.length) {
                    this.selectAll = true;
                }
            }
        },

        printSelectedOrAll() {
            let url = new URL("{{ route('tenant.customers.bulk-payments.print') }}", window.location.origin);
            const currentParams = new URLSearchParams(window.location.search);
            currentParams.forEach((val, key) => url.searchParams.set(key, val));

            // Only print the subscribers currently in this table / selected rows
            const targetIds = (this.selectedIds && this.selectedIds.length > 0)
                ? this.selectedIds
                : this.tableRows.map(r => r.id);

            if (targetIds && targetIds.length > 0) {
                url.searchParams.set('ids', targetIds.join(','));
            }
            window.open(url.toString(), '_blank');
        },

        async confirmAndExecuteBulkPayment() {
            if (this.selectedIds.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: this.i18n.noSubscribersTitle,
                        text: this.i18n.noSubscribersText,
                        confirmButtonColor: '#0891b2'
                    });
                } else {
                    this.showToast(this.i18n.noSubscribersToast, 'error');
                }
                return;
            }

            if (this.paymentMethod === 'reseller_wallet' && this.isWalletInsufficient) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.insufficientWalletTitle,
                        text: this.i18n.insufficientWalletText,
                        confirmButtonColor: '#e11d48'
                    });
                } else {
                    this.showToast(this.i18n.insufficientWalletToast, 'error');
                }
                return;
            }

            const count = this.selectedIds.length;
            const grossBill = this.selectedGrossBill.toFixed(2);
            const adminShare = this.selectedAdminShare.toFixed(2);
            const resellerComm = this.selectedResellerCommission.toFixed(2);
            const methodLabel = this.i18n.methodLabels[this.paymentMethod] || this.paymentMethod.replace(/_/g, ' ').toUpperCase();
            const curr = this.currencySymbol;

            let htmlContent = `
                <div class="text-left text-xs space-y-2.5 p-1">
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-slate-700 space-y-1.5 font-mono">
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-sans">${this.i18n.totalSelected}</span>
                            <strong class="text-slate-900 font-bold">${this.i18n.subscribersCount.replace(':count', count)}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-sans">${this.i18n.grossTotalBill}</span>
                            <strong class="text-slate-900">${curr} ${grossBill}</strong>
                        </div>`;

            if (this.isResellerMode) {
                htmlContent += `
                        <div class="flex justify-between border-t border-slate-200 pt-1 text-cyan-700 font-bold">
                            <span class="font-sans">${this.i18n.adminShareDue}</span>
                            <span>${curr} ${adminShare}</span>
                        </div>
                        <div class="flex justify-between text-emerald-700">
                            <span class="font-sans">${this.i18n.resellerProfit}</span>
                            <span>${curr} ${resellerComm}</span>
                        </div>`;
            }

            htmlContent += `
                        <div class="flex justify-between border-t border-slate-200 pt-1">
                            <span class="text-slate-500 font-sans">${this.i18n.paymentMethodLabel}</span>
                            <span class="font-bold text-slate-800">${methodLabel}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-sans">${this.i18n.billingMonthLabel}</span>
                            <span class="font-bold text-slate-800">${this.billingMonth}</span>
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-500 space-y-0.5">
                        <p class="text-emerald-700 font-medium">${this.i18n.autoExtendLine}</p>
                        <p class="text-emerald-700 font-medium">${this.i18n.autoReactivateLine}</p>
                    </div>
                </div>
            `;

            let isConfirmed = false;
            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: this.i18n.confirmTitle,
                    html: htmlContent,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-check-double mr-1"></i> ' + this.i18n.confirmBtn,
                    cancelButtonText: this.i18n.cancelBtn
                });
                isConfirmed = result.isConfirmed;
            } else {
                const confirmMsg = this.i18n.confirmFallback
                    .replace(':count', count)
                    .replaceAll(':currency', curr)
                    .replace(':gross', grossBill)
                    .replace(':admin', adminShare)
                    .replace(':method', methodLabel);
                isConfirmed = confirm(confirmMsg);
            }

            if (!isConfirmed) {
                return;
            }

            this.loading = true;
            try {
                const res = await fetch(`{{ route('tenant.customers.bulk-payments.process') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        customer_ids: this.selectedIds,
                        payment_method: this.paymentMethod,
                        billing_month: this.billingMonth,
                        notes: this.notes,
                        extend_validity: this.extendValidity,
                        reactivate_line: this.reactivateLine,
                        reseller_id: this.selectedResellerId || null,
                        request_key: this.requestKey
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.batchSuccessTitle,
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        this.showToast(data.message, 'success');
                    }
                    if (data.reseller_wallet_balance !== null) {
                        this.resellerWalletBalance = parseFloat(data.reseller_wallet_balance);
                        this.resellerTotalAvailable = this.resellerWalletBalance + this.resellerCreditLimit;
                    }
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.processingFailedTitle,
                            text: data.message || this.i18n.processingFailedText,
                            confirmButtonColor: '#e11d48'
                        });
                    } else {
                        this.showToast(data.message || this.i18n.processingFailedText, 'error');
                    }
                }
            } catch (err) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.networkErrorTitle,
                        text: this.i18n.networkErrorText,
                        confirmButtonColor: '#e11d48'
                    });
                } else {
                    this.showToast(this.i18n.networkErrorToast, 'error');
                }
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endif
@endpush
