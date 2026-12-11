@extends('tenant.layouts.app')

@section('title', __('Reseller Recharge History') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="resellerRechargeManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. Top Header Bar (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Recharge History') }}</h1>
        </div>

        @php
            $isResellerPortal = $isResellerPortal ?? (auth()->user()?->isResellerUser() || !empty(auth()->user()?->reseller_id));
        @endphp
        <div class="flex items-center gap-1.5 sm:gap-2">
            @if(!$isResellerPortal && auth()->user()->hasPermission('resellers.recharge_create'))
            <button type="button" 
                    @click="openNewRechargeModal()"
                    class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-circle-dollar-to-slot text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Submit Recharge') }}</span>
            </button>
            @endif
            @if($isResellerPortal)
            <button type="button"
                    @click="openOnlineModal()"
                    class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-bolt text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Online Recharge') }}</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI Summary Strip (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Card 1: Total Recharged -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Recharged') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-900 truncate">@currency($totalRechargedEver)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-purple-50 text-purple-600 border-purple-100 flex items-center justify-center">
                <i class="fas fa-wallet"></i>
            </div>
        </div>

        <!-- Card 2: Recharged This Month -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-purple-600">{{ __('This Month') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-purple-700 truncate">@currency($totalRechargedThisMonth)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-purple-50 text-purple-600 border-purple-100 flex items-center justify-center">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>

        <!-- Card 3: Today's Recharge -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-emerald-600">{{ __('Today') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">@currency($totalRechargedToday)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-circle-dollar-to-slot"></i>
            </div>
        </div>

        <!-- Card 4: Pending Approvals -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-amber-600">{{ __('Pending Approval') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block {{ $pendingCount > 0 ? 'text-amber-600' : 'text-slate-700' }} truncate">
                    {{ number_format($pendingCount) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-amber-50 text-amber-600 border-amber-100 flex items-center justify-center">
                <i class="fas fa-clock"></i>
            </div>
        </div>

        <!-- Card 5: Online Gateway -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-pink-600">{{ __('Online PGW') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-pink-700 truncate">{{ number_format($onlinePgwCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-pink-50 text-pink-600 border-pink-100 flex items-center justify-center">
                <i class="fas fa-mobile-screen"></i>
            </div>
        </div>

        <!-- Card 6: Bank & Cash -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-blue-600">{{ __('Bank / Cash') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-blue-700 truncate">{{ number_format($bankAndCashCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center">
                <i class="fas fa-building-columns"></i>
            </div>
        </div>
    </div>

    {{-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System - AGENTS.md Rule 2.C) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.resellers.recharge')"
        :reset-url="route('tenant.resellers.recharge')"
        form-id="reseller-recharge-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search recharge requests') }}" placeholder="{{ __('Search trx ref, reseller, method...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>{{ __('Approved') }}</option>
                <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>{{ __('Rejected') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <input type="date" name="date_from" aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}" value="{{ request('date_from') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
            <input type="date" name="date_to" aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}" value="{{ request('date_to') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. Master Compact Table (<table class="saas-table"> - AGENTS.md Rule 2.D) --}}
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Recharge #') }}</th>
                        <th class="text-center font-semibold">{{ __('Date & Time') }}</th>
                        <th class="text-center font-semibold">{{ __('Reseller Partner') }}</th>
                        <th class="text-center font-semibold">{{ __('Amount') }}</th>
                        <th class="text-center font-semibold">{{ __('Bonus') }}</th>
                        <th class="text-center font-semibold">{{ __('Total Credited') }}</th>
                        <th class="text-center font-semibold">{{ __('Method') }}</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recharges as $index => $r)
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ $recharges->firstItem() + $index }}
                            </td>

                            <!-- 2. Recharge # -->
                            <td class="text-center font-mono text-purple-700 font-semibold whitespace-nowrap">
                                <button type="button" 
                                        @click="viewReceipt({{ $r->id }})" 
                                        class="hover:underline cursor-pointer"
                                        title="{{ __('View Voucher') }}">
                                    {{ $r->recharge_no }}
                                </button>
                            </td>

                            <!-- 3. Date & Time -->
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                {{ $r->created_at->format('d M Y, h:i A') }}
                            </td>

                            <!-- 4. Reseller Partner -->
                            <td class="text-left font-medium text-slate-900 whitespace-nowrap">
                                {{ $r->reseller?->name ?? __('N/A') }}
                            </td>

                            <!-- 5. Amount -->
                            <td class="text-right font-mono font-medium text-slate-800 whitespace-nowrap">
                                @currency($r->amount)
                            </td>

                            <!-- 6. Bonus -->
                            <td class="text-right font-mono text-emerald-600 whitespace-nowrap">
                                @if($r->bonus_amount > 0)+@currency($r->bonus_amount)@else--@endif
                            </td>

                            <!-- 7. Total Credited -->
                            <td class="text-right font-mono font-bold text-purple-700 whitespace-nowrap">
                                @currency($r->total_credited)
                            </td>

                            <!-- 8. Method -->
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $r->payment_method_badge['label'] ?? $r->payment_method }}
                                </span>
                            </td>

                            <!-- 9. Status -->
                            <td class="text-center whitespace-nowrap">
                                @if($r->status === 'APPROVED')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-check-circle text-[8px]"></i>
                                        <span>{{ __('Approved') }}</span>
                                    </span>
                                @elseif($r->status === 'PENDING')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fas fa-clock text-[8px]"></i>
                                        <span>{{ __('Pending') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-times-circle text-[8px]"></i>
                                        <span>{{ __('Rejected') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 10. Action (3-Dot) -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($r) }}, $event)" 
                                        class="w-6 h-6 rounded hover:bg-slate-100 text-slate-500 hover:text-purple-600 transition cursor-pointer inline-flex items-center justify-center text-xs"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-10 text-slate-400">
                                <div class="max-w-md mx-auto space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 mx-auto flex items-center justify-center text-base border border-purple-100 shadow-2xs">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-800">{{ __('No Recharge Records Found') }}</h3>
                                    <p class="text-[11px] text-slate-500">{{ __('Submit a manual recharge entry or await online gateway payments from resellers.') }}</p>
                                    <div class="pt-1">
                                        <button type="button" 
                                                @click="openNewRechargeModal()" 
                                                class="h-[34px] py-0 px-3.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-circle-dollar-to-slot text-xs"></i>
                                            <span>{{ __('+ Submit Recharge Entry') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($recharges->hasPages())
            <div class="px-3.5 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                <div>
                    {{ __('Showing :first to :last of :total entries', ['first' => $recharges->firstItem() ?? 0, 'last' => $recharges->lastItem() ?? 0, 'total' => $recharges->total()]) }}
                </div>
                <div>
                    {{ $recharges->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. Floating Action Dropdown Menu (Strict AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu !== null" 
         @click.away="activeMenu = null"
         :style="menuPos"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed z-50 w-52 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 text-xs text-slate-700 divide-y divide-slate-100"
         style="display: none;">
        
        <div class="py-0.5">
            <button type="button" 
                    @click="const r = activeMenu; activeMenu = null; viewReceipt(r.id)" 
                    class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-file-invoice text-purple-600 w-3.5 text-[11px]"></i>
                <span>{{ __('View Recharge Voucher') }}</span>
            </button>
            <button type="button"
                    @click="const r = activeMenu; activeMenu = null; if (r?.id) window.open(`/admin/resellers/recharge/${r.id}/print`, '_blank', 'noopener')"
                    class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-print text-cyan-600 w-3.5 text-[11px]"></i>
                <span>{{ __('Print Receipt') }}</span>
            </button>
            <a :href="`/admin/resellers/${activeMenu?.reseller_id}`" 
               class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-user-gear text-slate-500 w-3.5 text-[11px]"></i>
                <span>{{ __('Reseller Profile') }}</span>
            </a>
            <a href="{{ route('tenant.resellers.wallets') }}" 
               class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-wallet text-purple-600 w-3.5 text-[11px]"></i>
                <span>{{ __('Wallets & Credit') }}</span>
            </a>
        </div>

        @if(auth()->user()->hasPermission('resellers.recharge_approve'))
        <template x-if="activeMenu?.status === 'PENDING'">
            <div class="py-0.5">
                <button type="button" 
                        @click="const r = activeMenu; activeMenu = null; approveRecharge(r.id)" 
                        class="w-full px-3 py-1.5 text-left hover:bg-emerald-50 text-emerald-700 flex items-center gap-2 transition font-medium cursor-pointer">
                    <i class="fas fa-check-circle text-emerald-600 w-3.5 text-[11px]"></i>
                    <span>{{ __('Approve Recharge') }}</span>
                </button>
                <button type="button" 
                        @click="const r = activeMenu; activeMenu = null; openRejectModal(r)" 
                        class="w-full px-3 py-1.5 text-left hover:bg-rose-50 text-rose-700 flex items-center gap-2 transition font-medium cursor-pointer">
                    <i class="fas fa-times-circle text-rose-600 w-3.5 text-[11px]"></i>
                    <span>{{ __('Reject Request') }}</span>
                </button>
            </div>
        </template>
        @endif

        @if(auth()->user()->hasPermission('resellers.recharge_delete'))
        <div class="py-0.5">
            <button type="button"
                    @click="const r = activeMenu; activeMenu = null; if (r?.id) deleteRecharge(r.id)"
                    class="w-full px-3 py-1.5 text-left hover:bg-rose-50 text-rose-700 flex items-center gap-2 transition font-medium cursor-pointer">
                <i class="fas fa-trash-alt text-rose-600 w-3.5 text-[11px]"></i>
                <span>{{ __('Delete Recharge') }}</span>
            </button>
        </div>
        @endif
    </div>

    {{-- 6. Production-Grade Natural Modals (AGENTS.md Rule 3) --}}
    {{-- Modal 1: Submit Recharge Entry Modal --}}
    <div x-show="showCreateModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden"
             @click.away="showCreateModal = false">
            
            {{-- Soft Natural Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-circle-dollar-to-slot"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Submit Reseller Recharge Entry') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Record direct cash, bank deposit or gateway top-up') }}</p>
                    </div>
                </div>
                <button type="button" @click="showCreateModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Form --}}
            <form @submit.prevent="submitRecharge()" class="p-4 space-y-3 text-xs">
                <!-- Reseller Picker -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Select Reseller Partner') }} <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="form.reseller_id" 
                            required 
                            class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500">
                        <option value="">{{ __('-- Choose Reseller --') }}</option>
                        @foreach($allResellers as $r)
                            <option value="{{ $r->id }}">{{ __(':name (:code) — Balance: :currency:balance', ['name' => $r->name, 'code' => $r->code, 'currency' => $currencySymbol ?? '৳', 'balance' => number_format($r->wallet_balance, 2)]) }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Amount & Bonus -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Recharge Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               step="0.01" 
                               min="1" 
                               x-model="form.amount" 
                               required 
                               placeholder="{{ __('e.g. 10000') }}" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-purple-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Bonus Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }}
                        </label>
                        <input type="number" 
                               step="0.01" 
                               min="0" 
                               x-model="form.bonus_amount" 
                               placeholder="0.00" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-purple-500">
                    </div>
                </div>

                <!-- Payment Method & Status -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="form.payment_method" 
                                required 
                                class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500">
                            <option value="CASH">{{ __('Cash Deposit') }}</option>
                            <option value="BANK_TRANSFER">{{ __('Bank Transfer / EFT') }}</option>
                            <option value="BKASH">{{ __('bKash Merchant / Personal') }}</option>
                            <option value="NAGAD">{{ __('Nagad Direct') }}</option>
                            <option value="ROCKET">{{ __('Rocket Direct') }}</option>
                            <option value="CHEQUE">{{ __('Cheque / Demand Draft') }}</option>
                            <option value="ONLINE_GATEWAY">{{ __('Online Gateway') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Initial Status') }} <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="form.status" 
                                required 
                                class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500">
                            <option value="APPROVED">{{ __('Direct Approved (Credit Wallet Now)') }}</option>
                            <option value="PENDING">{{ __('Pending Approval (Review Later)') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Gateway Trx ID & Bank Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Gateway Trx ID / Deposit Slip') }}
                        </label>
                        <input type="text" 
                               x-model="form.gateway_trx_id" 
                               placeholder="{{ __('e.g. 9J87K654') }}" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-purple-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Deposit Date') }}
                        </label>
                        <input type="date" 
                               x-model="form.deposit_date" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-purple-500">
                    </div>
                </div>

                <!-- Remarks / Notes -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Operational Notes') }}
                    </label>
                    <input type="text" 
                           x-model="form.notes" 
                           placeholder="{{ __('Optional notes or remarks...') }}" 
                           class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500">
                </div>

                <!-- Summary Preview -->
                <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-[11px] flex items-center justify-between">
                    <span class="text-slate-600 font-medium">{{ __('Total Credited to Wallet:') }}</span>
                    <span class="font-mono font-bold text-purple-700 text-xs" x-text="calculateTotalCredited()"></span>
                </div>

                <!-- Footer Actions -->
                <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showCreateModal = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="submitting"
                            class="h-[34px] py-0 px-4 bg-purple-600 hover:bg-purple-700 text-white font-medium text-xs rounded-lg shadow-xs transition inline-flex items-center gap-1.5 disabled:opacity-50 cursor-pointer">
                        <i class="fas fa-check text-xs" :class="{ 'fa-spin fa-spinner': submitting }"></i>
                        <span x-text="submitting ? i18n.saving : i18n.saveRecharge"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal 2: Printable Receipt / Voucher Modal --}}
    <div x-show="receiptModal.open" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden"
             @click.away="receiptModal.open = false">
            
            {{-- Soft Natural Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Recharge Receipt Voucher') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-mono" x-text="receiptModal.data?.recharge_no"></p>
                    </div>
                </div>
                <button type="button" @click="receiptModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Printable Voucher Body -->
            <div id="printableReceipt" class="p-4 space-y-3.5 text-xs">
                <!-- Amount Highlight Card -->
                <div class="p-3.5 rounded-xl border border-purple-200 bg-purple-50/60 text-center space-y-1">
                    <span class="text-[10px] uppercase font-semibold block tracking-wider text-purple-700">{{ __('Total Credited Amount') }}</span>
                    <span class="text-xl font-bold font-mono block leading-tight text-purple-900" x-text="formatCurrency(receiptModal.data?.total_credited)"></span>
                </div>

                <!-- Details Table -->
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-2 text-[11px]">
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Reseller Partner:') }}</span>
                        <span class="font-semibold text-slate-800" x-text="receiptModal.data?.reseller_name"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Reseller Code:') }}</span>
                        <span class="font-mono text-slate-800" x-text="receiptModal.data?.reseller_code"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Base Amount:') }}</span>
                        <span class="font-mono text-slate-800" x-text="formatCurrency(receiptModal.data?.amount)"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200" x-show="receiptModal.data?.bonus_amount > 0">
                        <span class="text-slate-500">{{ __('Bonus Added:') }}</span>
                        <span class="font-mono text-emerald-600" x-text="'+' + formatCurrency(receiptModal.data?.bonus_amount)"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Payment Method:') }}</span>
                        <span class="font-medium text-slate-800" x-text="receiptModal.data?.payment_method"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200" x-show="receiptModal.data?.gateway_trx_id">
                        <span class="text-slate-500">{{ __('Gateway Trx ID:') }}</span>
                        <span class="font-mono text-slate-800" x-text="receiptModal.data?.gateway_trx_id"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Status:') }}</span>
                        <span class="font-semibold" :class="receiptModal.data?.status === 'APPROVED' ? 'text-emerald-700' : (receiptModal.data?.status === 'PENDING' ? 'text-amber-700' : 'text-rose-700')" x-text="receiptModal.data?.status_badge?.label || statusLabel(receiptModal.data?.status)"></span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-500">{{ __('Date:') }}</span>
                        <span class="font-mono text-slate-700" x-text="receiptModal.data?.date"></span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="receiptModal.open = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
                <a :href="`/admin/resellers/recharge/${receiptModal.data?.id}/print`"
                   target="_blank"
                   rel="noopener"
                   class="h-[34px] py-0 px-4 bg-purple-600 hover:bg-purple-700 text-white font-medium text-xs rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-print text-xs"></i>
                    <span>{{ __('Print Receipt') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Modal 3: Reject Reason Modal --}}
    <div x-show="rejectModal.open" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden"
             @click.away="rejectModal.open = false">
            
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Reject Recharge Request') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-mono" x-text="rejectModal.data?.recharge_no"></p>
                    </div>
                </div>
                <button type="button" @click="rejectModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form @submit.prevent="confirmReject()" class="p-4 space-y-3 text-xs">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Reason for Rejection') }} <span class="text-rose-500">*</span>
                    </label>
                    <textarea x-model="rejectModal.reason" 
                              required 
                              rows="3" 
                              placeholder="{{ __('e.g. Invalid transaction ID or payment not received in bank account...') }}" 
                              class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-rose-500 resize-none"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="rejectModal.open = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="submitting"
                            class="h-[34px] py-0 px-4 bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs rounded-lg shadow-xs transition inline-flex items-center gap-1.5 disabled:opacity-50 cursor-pointer">
                        <i class="fas fa-ban text-xs" :class="{ 'fa-spin fa-spinner': submitting }"></i>
                        <span x-text="submitting ? i18n.rejecting : i18n.confirmRejection"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal 4: Instant Online Recharge Modal --}}
    <div x-show="showOnlineModal"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         x-cloak>
        <div @click.outside="showOnlineModal = false"
             @keydown.escape.window="showOnlineModal = false"
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[92vh] my-auto">

            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-pink-50 text-pink-600 border border-pink-200 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ __('Online Wallet Recharge') }}</h3>
                        <p class="text-[10.5px] text-slate-500 truncate">{{ __('Instant gateway checkout or transaction verification') }}</p>
                    </div>
                </div>
                <button type="button" @click="showOnlineModal = false" aria-label="{{ __('Close') }}" class="w-7 h-7 rounded-lg hover:bg-slate-200 text-slate-400 hover:text-slate-700 transition flex items-center justify-center cursor-pointer flex-shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form @submit.prevent="submitOnlineRecharge()" class="flex flex-col flex-1 overflow-hidden">
                <div class="p-4 space-y-3.5 overflow-y-auto flex-1 text-xs">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-[11px] font-bold text-slate-700">{{ __('Wallet Recharge Amount') }} <span class="text-rose-500">*</span></label>
                            @if(isset($stats['wallet_balance']))
                            <span class="text-[11px] text-slate-600 font-mono bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                                {{ __('Current') }}: <strong class="text-slate-900">@currency($stats['wallet_balance'])</strong>
                            </span>
                            @endif
                        </div>

                        <div class="flex rounded-lg border border-slate-200 overflow-hidden focus-within:border-pink-500 focus-within:ring-1 focus-within:ring-pink-500 bg-white shadow-2xs">
                            <span class="inline-flex items-center px-3 bg-slate-100 text-slate-700 font-bold text-xs border-r border-slate-200 font-mono select-none">
                                {{ trim($currencySymbol ?? '৳') }}
                            </span>
                            <input type="number" step="1" min="10" x-model="onlineForm.amount" required placeholder="1000"
                                   class="w-full h-[38px] px-3 text-sm font-mono font-bold text-slate-900 bg-white focus:outline-none">
                        </div>

                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach([500, 1000, 2000, 5000, 10000] as $preset)
                                <button type="button" @click="setPresetAmount({{ $preset }})"
                                        class="h-[28px] rounded-md text-[10.5px] font-mono font-semibold transition cursor-pointer border text-center"
                                        :class="Number(onlineForm.amount) === {{ $preset }} ? 'bg-pink-600 text-white border-pink-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                                    {{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3.5 py-2.5 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] text-slate-600">
                            <span>{{ __('Wallet Credit Amount') }}</span>
                            <span class="font-mono font-semibold text-slate-800" x-text="formatOnlineMoney(onlineForm.amount)"></span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-600">
                            <span>{{ __('Online Gateway Charge') }}</span>
                            <span class="font-mono font-semibold text-amber-700">+ @currency(\App\Http\Controllers\Tenant\Reseller\ResellerRechargeController::ONLINE_RECHARGE_FEE)</span>
                        </div>
                        <div class="pt-1.5 border-t border-dashed border-slate-300 flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ __('Total Payable') }}</span>
                            <span class="font-mono font-bold text-sm text-pink-700" x-text="formatOnlineMoney(calcOnlinePayable())"></span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-700">{{ __('Payment Channel') }} <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-3 gap-1.5 p-1 bg-slate-100/90 rounded-lg border border-slate-200/80">
                            <button type="button" @click="selectChannel('BKASH_MERCHANT'); showManualOnlineTrx = false"
                                    class="h-[34px] px-2 rounded-md text-center transition cursor-pointer flex items-center justify-center gap-1.5 text-[11px] font-bold"
                                    :class="onlineForm.gateway_channel === 'BKASH_MERCHANT' ? 'bg-white text-pink-700 shadow-xs border border-pink-200' : 'text-slate-600 hover:text-slate-900'">
                                <i class="fas fa-mobile-screen text-[10px] text-pink-600"></i>
                                <span>{{ __('bKash') }}</span>
                            </button>
                            <button type="button" @click="selectChannel('BANGLA_QR'); showManualOnlineTrx = true"
                                    class="h-[34px] px-2 rounded-md text-center transition cursor-pointer flex items-center justify-center gap-1.5 text-[11px] font-bold"
                                    :class="onlineForm.gateway_channel === 'BANGLA_QR' ? 'bg-white text-teal-700 shadow-xs border border-teal-200' : 'text-slate-600 hover:text-slate-900'">
                                <i class="fas fa-qrcode text-[10px] text-teal-600"></i>
                                <span>{{ __('Bangla QR') }}</span>
                            </button>
                            <button type="button" @click="selectChannel('BANK_GATEWAY'); showManualOnlineTrx = true"
                                    class="h-[34px] px-2 rounded-md text-center transition cursor-pointer flex items-center justify-center gap-1.5 text-[11px] font-bold"
                                    :class="onlineForm.gateway_channel === 'BANK_GATEWAY' ? 'bg-white text-blue-700 shadow-xs border border-blue-200' : 'text-slate-600 hover:text-slate-900'">
                                <i class="fas fa-building-columns text-[10px] text-blue-600"></i>
                                <span>{{ __('Bank / Card') }}</span>
                            </button>
                        </div>
                    </div>

                    <template x-if="onlineForm.gateway_channel === 'BKASH_MERCHANT'">
                        <div class="p-3.5 rounded-lg bg-pink-50/70 border border-pink-200 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span class="text-[11px] font-bold text-pink-900">{{ __('Direct bKash Merchant API') }}</span>
                                </div>
                                <span class="text-[9.5px] px-2 py-0.5 rounded bg-white text-pink-700 border border-pink-200 font-mono font-bold">{{ __('Instant Credit') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                {{ __('Pay securely via official bKash Gateway (PIN/OTP). Your wallet is credited immediately after bKash confirmation.') }}
                            </p>
                            <button type="button" @click="payWithBkashApi()"
                                    :disabled="isInitiatingBkash || !onlineForm.amount || Number(onlineForm.amount) < 10"
                                    class="w-full h-[38px] px-3 rounded-lg bg-pink-600 hover:bg-pink-700 disabled:opacity-50 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fas text-xs" :class="isInitiatingBkash ? 'fa-spinner fa-spin' : 'fa-bolt'"></i>
                                <span x-text="isInitiatingBkash ? @js(__('Connecting bKash Gateway...')) : (@js(__('Pay')) + ' ' + formatOnlineMoney(calcOnlinePayable()) + ' ' + @js(__('with bKash Checkout')))"></span>
                            </button>
                            <div class="pt-1 text-center">
                                <button type="button" @click="showManualOnlineTrx = !showManualOnlineTrx"
                                        class="text-[11px] font-semibold text-pink-700 hover:text-pink-900 underline cursor-pointer">
                                    <span x-text="showManualOnlineTrx ? @js(__('Hide Manual TrxID Form')) : @js(__('Already paid manually via bKash App? Enter TrxID'))"></span>
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="onlineForm.gateway_channel !== 'BKASH_MERCHANT'">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600 leading-relaxed">
                            {{ __('Complete payment of') }}
                            <strong class="font-mono text-slate-900" x-text="formatOnlineMoney(calcOnlinePayable())"></strong>
                            {{ __('using your selected channel and enter the Transaction ID below for verification.') }}
                        </div>
                    </template>

                    <div class="space-y-2.5" x-show="onlineForm.gateway_channel !== 'BKASH_MERCHANT' || showManualOnlineTrx" x-cloak x-transition>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold text-slate-800">
                                <span>{{ __('Transaction ID (TrxID) / Reference Number') }}</span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" x-model="onlineForm.trx_id"
                                   :required="onlineForm.gateway_channel !== 'BKASH_MERCHANT' || showManualOnlineTrx"
                                   placeholder="e.g. BK98X726419 or FT2609081234"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-mono font-bold uppercase text-slate-900 focus:bg-white focus:outline-none focus:border-pink-500 shadow-2xs">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-slate-700">{{ __('Notes (Optional)') }}</label>
                            <input type="text" x-model="onlineForm.notes" placeholder="{{ __('Sender number or payment note...') }}"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-pink-500 shadow-2xs">
                        </div>
                    </div>

                    <div x-show="onlineError" x-cloak class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] flex items-center gap-2">
                        <i class="fas fa-circle-exclamation text-rose-600 text-xs flex-shrink-0"></i>
                        <span x-text="onlineError"></span>
                    </div>
                </div>

                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2 flex-shrink-0">
                    <button type="button" @click="showOnlineModal = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" x-show="onlineForm.gateway_channel !== 'BKASH_MERCHANT' || showManualOnlineTrx" x-cloak
                            :disabled="isSubmittingOnline || !onlineForm.amount || Number(onlineForm.amount) < 10 || !onlineForm.trx_id"
                            class="h-[34px] bg-pink-600 hover:bg-pink-700 disabled:opacity-50 text-white font-semibold text-xs px-4 rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas text-xs" :class="isSubmittingOnline ? 'fa-spinner fa-spin' : 'fa-check-circle'"></i>
                        <span x-text="isSubmittingOnline ? @js(__('Processing...')) : @js(__('Submit Payment Reference'))"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function resellerRechargeManager() {
    return {
        activeMenu: null,
        menuPos: { top: '0px', right: '10px', left: 'auto', bottom: 'auto' },
        submitting: false,
        currencySymbol: @json($currencySymbol ?? '৳'),
        tenantName: @json($tenant->company_name ?? $tenant->name),

        showOnlineModal: false,
        showManualOnlineTrx: false,
        isInitiatingBkash: false,
        isSubmittingOnline: false,
        onlineError: null,
        onlineFee: {{ \App\Http\Controllers\Tenant\Reseller\ResellerRechargeController::ONLINE_RECHARGE_FEE }},
        onlineCurrency: @js(trim($currencySymbol ?? '৳')),
        onlineForm: {
            amount: 1000,
            gateway_channel: 'BKASH_MERCHANT',
            trx_id: '',
            notes: ''
        },

        openOnlineModal() {
            this.onlineForm = { amount: 1000, gateway_channel: 'BKASH_MERCHANT', trx_id: '', notes: '' };
            this.showManualOnlineTrx = false;
            this.onlineError = null;
            this.showOnlineModal = true;
        },

        selectChannel(channel) {
            this.onlineForm.gateway_channel = channel;
        },

        setPresetAmount(amt) {
            this.onlineForm.amount = amt;
        },

        calcOnlinePayable() {
            const amt = Number(this.onlineForm.amount) || 0;
            return amt > 0 ? amt + this.onlineFee : 0;
        },

        formatOnlineMoney(val) {
            const num = Number(val) || 0;
            return `${this.onlineCurrency} ${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        },

        async payWithBkashApi() {
            if (!this.onlineForm.amount || this.onlineForm.amount < 10) {
                this.onlineError = @js(__('Please enter a valid recharge amount (minimum ৳10).'));
                return;
            }
            this.isInitiatingBkash = true;
            this.onlineError = null;
            try {
                const response = await fetch("{{ route('tenant.resellers.recharge.bkash.initiate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ amount: this.onlineForm.amount })
                });
                const data = await response.json();
                const checkoutUrl = data.redirect_url || data.bkash_url;
                if (response.ok && data.success && checkoutUrl) {
                    window.location.href = checkoutUrl;
                } else {
                    this.onlineError = data.message || @js(__('Failed to initiate bKash payment gateway session.'));
                }
            } catch (err) {
                this.onlineError = @js(__('Network error connecting to bKash gateway. Please check connection.'));
            } finally {
                this.isInitiatingBkash = false;
            }
        },

        async submitOnlineRecharge() {
            if (!this.onlineForm.amount || this.onlineForm.amount < 10) {
                this.onlineError = @js(__('Please enter a valid recharge amount (minimum ৳10).'));
                return;
            }
            if (!this.onlineForm.trx_id || this.onlineForm.trx_id.trim() === '') {
                this.onlineError = @js(__('Transaction ID (TrxID) / Reference Number is required.'));
                return;
            }
            this.isSubmittingOnline = true;
            this.onlineError = null;
            try {
                const response = await fetch("{{ route('tenant.resellers.recharge.online') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.onlineForm)
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    this.showOnlineModal = false;
                    await Swal.fire({
                        icon: 'success',
                        title: this.i18n.successTitle,
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    window.location.reload();
                } else {
                    this.onlineError = data.message || @js(__('Failed to process online recharge. Please check your inputs.'));
                }
            } catch (err) {
                this.onlineError = @js(__('Network error. Please try again or contact support.'));
            } finally {
                this.isSubmittingOnline = false;
            }
        },

        i18n: {
            saving: @json(__('Saving...')),
            saveRecharge: @json(__('Save Recharge')),
            rejecting: @json(__('Rejecting...')),
            confirmRejection: @json(__('Confirm Rejection')),
            successTitle: @json(__('Success')),
            errorTitle: @json(__('Error')),
            failedSubmitRecharge: @json(__('Failed to submit recharge.')),
            networkErrorUnreachable: @json(__('Network error or server unreachable.')),
            couldNotLoadReceipt: @json(__('Could not load recharge receipt.')),
            approveRechargeTitle: @json(__('Approve Recharge?')),
            approveRechargeText: @json(__('This will instantly credit the reseller wallet and record a credit ledger transaction.')),
            yesApproveCredit: @json(__('Yes, Approve & Credit')),
            cancel: @json(__('Cancel')),
            approvedTitle: @json(__('Approved!')),
            approvalFailedTitle: @json(__('Approval Failed')),
            networkRequestFailed: @json(__('Network request failed.')),
            rejectedTitle: @json(__('Rejected')),
            actionFailedTitle: @json(__('Action Failed')),
            rechargeVoucherTitle: @json(__('Recharge Voucher - :recharge_no')),
            officialVoucherSubtitle: @json(__('Reseller Official Recharge Voucher')),
            statusApproved: @json(__('Approved')),
            statusPending: @json(__('Pending Approval')),
            statusRejected: @json(__('Rejected'))
        },

        showCreateModal: false,
        form: {
            reseller_id: '',
            amount: '',
            bonus_amount: '',
            payment_method: 'CASH',
            gateway_trx_id: '',
            deposit_date: new Date().toISOString().split('T')[0],
            status: 'APPROVED',
            notes: ''
        },

        receiptModal: {
            open: false,
            data: null
        },

        rejectModal: {
            open: false,
            data: null,
            reason: ''
        },

        formatCurrency(amount) {
            const val = (parseFloat(amount) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            return this.currencySymbol + val;
        },

        statusLabel(status) {
            if (status === 'APPROVED') return this.i18n.statusApproved;
            if (status === 'PENDING') return this.i18n.statusPending;
            if (status === 'REJECTED') return this.i18n.statusRejected;
            return status || '';
        },

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 160;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        },

        openNewRechargeModal() {
            this.form.reseller_id = @json((string) ($allResellers->first()?->id ?? ''));
            this.form.amount = '';
            this.form.bonus_amount = '';
            this.form.payment_method = 'CASH';
            this.form.gateway_trx_id = '';
            this.form.deposit_date = new Date().toISOString().split('T')[0];
            this.form.status = 'APPROVED';
            this.form.notes = '';
            this.showCreateModal = true;
        },

        calculateTotalCredited() {
            const amt = parseFloat(this.form.amount) || 0;
            const bns = parseFloat(this.form.bonus_amount) || 0;
            return this.formatCurrency(amt + bns);
        },

        async submitRecharge() {
            if (!this.form.reseller_id || !this.form.amount) return;
            this.submitting = true;
            try {
                const response = await fetch('{{ route('tenant.resellers.recharge.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.form)
                });
                const data = await response.json();
                if (data.success) {
                    this.showCreateModal = false;
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.successTitle,
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.errorTitle,
                        text: data.message || this.i18n.failedSubmitRecharge
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: this.i18n.errorTitle,
                    text: this.i18n.networkErrorUnreachable
                });
            } finally {
                this.submitting = false;
            }
        },

        async viewReceipt(id) {
            try {
                const response = await fetch(`/admin/resellers/recharge/${id}/receipt`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) {
                    this.receiptModal.data = data.receipt;
                    this.receiptModal.open = true;
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: this.i18n.errorTitle, text: this.i18n.couldNotLoadReceipt });
            }
        },

        async approveRecharge(id) {
            const result = await Swal.fire({
                title: this.i18n.approveRechargeTitle,
                text: this.i18n.approveRechargeText,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.yesApproveCredit,
                cancelButtonText: this.i18n.cancel
            });

            if (!result.isConfirmed) return;

            try {
                const response = await fetch(`/admin/resellers/recharge/${id}/approve`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.approvedTitle,
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: this.i18n.approvalFailedTitle, text: data.message });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: this.i18n.errorTitle, text: this.i18n.networkRequestFailed });
            }
        },

        openRejectModal(item) {
            this.rejectModal.data = item;
            this.rejectModal.reason = '';
            this.rejectModal.open = true;
        },

        async confirmReject() {
            if (!this.rejectModal.reason) return;
            this.submitting = true;
            try {
                const response = await fetch(`/admin/resellers/recharge/${this.rejectModal.data.id}/reject`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ reason: this.rejectModal.reason })
                });
                const data = await response.json();
                if (data.success) {
                    this.rejectModal.open = false;
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.rejectedTitle,
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: this.i18n.actionFailedTitle, text: data.message });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: this.i18n.errorTitle, text: this.i18n.networkRequestFailed });
            } finally {
                this.submitting = false;
            }
        },

        async deleteRecharge(id) {
            const confirmResult = await Swal.fire({
                icon: 'warning',
                title: @json(__('Delete Recharge?')),
                text: @json(__('Are you sure you want to delete this recharge record? This action cannot be undone.')),
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: @json(__('Yes, Delete')),
                cancelButtonText: @json(__('Cancel')),
            });
            if (!confirmResult.isConfirmed) return;

            try {
                const response = await fetch(`/admin/resellers/recharge/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    await Swal.fire({ icon: 'success', title: this.i18n.successTitle || @json(__('Deleted')), text: data.message, timer: 1600, showConfirmButton: false });
                    window.location.reload();
                } else {
                    Swal.fire({ icon: 'error', title: this.i18n.errorTitle || @json(__('Error')), text: data.message || @json(__('Failed to delete recharge.')) });
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: this.i18n.errorTitle || @json(__('Error')), text: @json(__('Failed to delete recharge.')) });
            }
        },

        printReceipt() {
            const printContent = document.getElementById('printableReceipt').innerHTML;
            const printWindow = window.open('', '_blank');
            if (!printWindow) return;
            const docTitle = this.i18n.rechargeVoucherTitle.replace(':recharge_no', this.receiptModal.data?.recharge_no || '');
            printWindow.document.write(`
                <html>
                <head>
                    <title>${docTitle}</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 24px; color: #1e293b; }
                        .text-center { text-align: center; }
                        .font-bold { font-weight: bold; }
                        .font-mono { font-family: monospace; }
                        .border { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; }
                        .flex { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; }
                    </style>
                </head>
                <body>
                    <h2 class="text-center" style="margin-bottom: 4px;">${this.tenantName || ''}</h2>
                    <p class="text-center" style="font-size: 12px; color: #64748b; margin-top: 0;">${this.i18n.officialVoucherSubtitle}</p>
                    <div style="max-width: 400px; margin: 20px auto;">
                        ${printContent}
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 300);
        }
    }
}
</script>
@endpush
