@extends('tenant.layouts.app')

@section('title', __('Reseller Adjustment Ledger') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="resellerLedgerManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. Top Header Bar (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-receipt"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Adjustment Ledger') }}</h1>
        </div>

        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            @if(auth()->user()->hasPermission('resellers.wallet_access'))
            <a href="{{ route('tenant.resellers.wallets') }}" 
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-wallet text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Wallets & Credit') }}</span>
            </a>
            @endif
            @if(auth()->user()->hasPermission('resellers.recharge_access'))
            <a href="{{ route('tenant.resellers.recharge') }}" 
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-clock-rotate-left text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Recharge History') }}</span>
            </a>
            @endif
            @if(auth()->user()->hasPermission('resellers.wallet_adjust') && !auth()->user()->isResellerUser())
            <button type="button" 
                    @click="openTopupModal()"
                    class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-circle-dollar-to-slot text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Adjust Balance') }}</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI Summary Strip (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Card 1: Total Recharges -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Recharges') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">@currency($totalCreditRecharges)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-arrow-down-left"></i>
            </div>
        </div>

        <!-- Card 2: Total Deductions -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Deductions') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-rose-600 truncate">@currency($totalDebits)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-rose-50 text-rose-600 border-rose-100 flex items-center justify-center">
                <i class="fas fa-arrow-up-right"></i>
            </div>
        </div>

        <!-- Card 3: Month Volume -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Month Volume') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-cyan-800 truncate">@currency($thisMonthVolume)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>

        <!-- Card 4: Total Trx Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Trx Count') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-900 truncate">{{ number_format($totalTransactionsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-50 text-slate-600 border-slate-200 flex items-center justify-center">
                <i class="fas fa-list-check"></i>
            </div>
        </div>

        <!-- Card 5: Credit Transactions Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Credit Count') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">{{ number_format($creditCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-plus"></i>
            </div>
        </div>

        <!-- Card 6: Debit Transactions Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Debit Count') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-rose-600 truncate">{{ number_format($debitCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-rose-50 text-rose-600 border-rose-100 flex items-center justify-center">
                <i class="fas fa-minus"></i>
            </div>
        </div>
    </div>

    {{-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System - AGENTS.md Rule 2.C) --}}
    @php
        $isResellerPortal = $isResellerPortal ?? (auth()->user()?->isResellerUser() || !empty(auth()->user()?->reseller_id));
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.resellers.ledger')"
        :reset-url="route('tenant.resellers.ledger')"
        form-id="reseller-ledger-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search ledger') }}" placeholder="{{ __('Search trx ID, reseller, notes...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            @if(!$isResellerPortal)
            <select name="reseller_id" aria-label="{{ __('Filter by Reseller') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                <option value="">{{ __('All Resellers') }}</option>
                @foreach(($allResellers ?? []) as $r)
                    <option value="{{ $r->id }}" {{ (string)request('reseller_id') === (string)$r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->code }})</option>
                @endforeach
            </select>
            @endif
            <select name="type" aria-label="{{ __('Filter by Type') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="">{{ __('All Types') }}</option>
                <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>{{ __('Credit (+)') }}</option>
                <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>{{ __('Debit (-)') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="payment_method" aria-label="{{ __('Filter by Method') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="">{{ __('All Methods') }}</option>
                @foreach(($availableMethods ?? []) as $m)
                    <option value="{{ $m }}" {{ request('payment_method') === $m ? 'selected' : '' }}>{{ $m }}</option>
                @endforeach
            </select>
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
                        <th class="text-center font-semibold">{{ __('Date & Time') }}</th>
                        <th class="text-center font-semibold">{{ __('Trx ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Reseller Partner') }}</th>
                        <th class="text-center font-semibold">{{ __('Type') }}</th>
                        <th class="text-center font-semibold">{{ __('Amount') }}</th>
                        <th class="text-center font-semibold">{{ __('After Balance') }}</th>
                        <th class="text-center font-semibold">{{ __('Current Balance') }}</th>
                        <th class="text-center font-semibold">{{ __('Method') }}</th>
                        <th class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $index => $trx)
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ $transactions->firstItem() + $index }}
                            </td>

                            <!-- 2. Date & Time -->
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                {{ $trx->created_at->format('d M Y, h:i A') }}
                            </td>

                            <!-- 3. Trx ID -->
                            <td class="text-center font-mono text-cyan-700 font-semibold whitespace-nowrap">
                                <button type="button" 
                                        @click="viewVoucher({{ Js::from($trx) }})" 
                                        class="hover:underline cursor-pointer"
                                        title="{{ __('View Voucher') }}">
                                    {{ $trx->trx_id }}
                                </button>
                            </td>

                            <!-- 4. Reseller Partner -->
                            <td class="text-left font-medium text-slate-900 whitespace-nowrap">
                                {{ $trx->reseller?->name ?? __('N/A') }}
                            </td>

                            <!-- 5. Type -->
                            <td class="text-center whitespace-nowrap">
                                @if($trx->type === 'CREDIT')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-arrow-down-left text-[8px]"></i>
                                        <span>{{ __('Credit') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-arrow-up-right text-[8px]"></i>
                                        <span>{{ __('Debit') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 6. Amount -->
                            <td class="text-right font-mono font-bold whitespace-nowrap">
                                <span class="{{ $trx->type === 'CREDIT' ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $trx->type === 'CREDIT' ? '+' : '-' }}@currency($trx->amount)
                                </span>
                            </td>

                            <!-- 7. After Balance -->
                            <td class="text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                @currency($trx->balance_after)
                            </td>

                            <!-- 8. Current Balance -->
                            <td class="text-right font-mono font-semibold text-cyan-700 whitespace-nowrap">
                                @currency($trx->reseller?->wallet_balance ?? 0)
                            </td>

                            <!-- 8. Method -->
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $trx->payment_method }}
                                </span>
                            </td>

                            <!-- 9. Action (3-Dot) -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($trx) }}, $event)" 
                                        class="w-6 h-6 rounded hover:bg-slate-100 text-slate-500 hover:text-cyan-600 transition cursor-pointer inline-flex items-center justify-center text-xs"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-10 text-slate-400">
                                <div class="max-w-md mx-auto space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 mx-auto flex items-center justify-center text-base border border-cyan-100 shadow-2xs">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-800">{{ __('No Ledger Transactions Found') }}</h3>
                                    <p class="text-[11px] text-slate-500">{{ __('All top-ups, recharge requests, and balance adjustments will be recorded in this ledger.') }}</p>
                                    <div class="pt-1">
                                        <button type="button" 
                                                @click="openTopupModal()" 
                                                class="h-[34px] py-0 px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-circle-dollar-to-slot text-xs"></i>
                                            <span>{{ __('+ Adjust Balance') }}</span>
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
        @if($transactions->hasPages())
            <div class="px-3.5 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                <div>
                    {{ __('Showing :first to :last of :total entries', ['first' => $transactions->firstItem(), 'last' => $transactions->lastItem(), 'total' => $transactions->total()]) }}
                </div>
                <div>
                    {{ $transactions->links() }}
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
         class="fixed z-50 w-48 bg-white rounded-xl shadow-xl border border-slate-200 py-1 text-xs text-slate-700 divide-y divide-slate-100"
         style="display: none;">
        
        <div class="py-0.5">
            <button type="button" 
                    @click="const trx = activeMenu; activeMenu = null; viewVoucher(trx)" 
                    class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-file-invoice text-cyan-600 w-3.5 text-[11px]"></i>
                <span>{{ __('View Trx Voucher') }}</span>
            </button>
            <a :href="`/admin/resellers/${activeMenu?.reseller_id}`" 
               class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-user-gear text-slate-500 w-3.5 text-[11px]"></i>
                <span>{{ __('Reseller Profile') }}</span>
            </a>
            <a href="{{ route('tenant.resellers.wallets') }}" 
               class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-wallet text-cyan-600 w-3.5 text-[11px]"></i>
                <span>{{ __('Wallet Balance') }}</span>
            </a>
        </div>
    </div>

    {{-- 6. Production-Grade Natural Modals (AGENTS.md Rule 3) --}}
    {{-- Modal 1: Trx Voucher / Receipt Modal --}}
    <div x-show="voucherModal.open" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden"
             @click.away="voucherModal.open = false">
            
            {{-- Soft Natural Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Transaction Voucher') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-mono" x-text="voucherModal.data?.trx_id"></p>
                    </div>
                </div>
                <button type="button" @click="voucherModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Printable Voucher Body -->
            <div id="printableVoucher" class="p-4 space-y-3.5 text-xs">
                <!-- Amount Highlight Card -->
                <div class="p-3.5 rounded-xl border text-center space-y-1"
                     :class="voucherModal.data?.type === 'CREDIT' ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200'">
                    <span class="text-[10px] uppercase font-semibold block tracking-wider"
                          :class="voucherModal.data?.type === 'CREDIT' ? 'text-emerald-700' : 'text-rose-700'"
                          x-text="voucherModal.data?.type === 'CREDIT' ? i18n.walletCreditTopup : i18n.walletDebitDeduction"></span>
                    <span class="text-xl font-bold font-mono block leading-tight"
                          :class="voucherModal.data?.type === 'CREDIT' ? 'text-emerald-800' : 'text-rose-800'"
                          x-text="(voucherModal.data?.type === 'CREDIT' ? '+' : '-') + formatCurrency(voucherModal.data?.amount)"></span>
                </div>

                <!-- Voucher Meta Details -->
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-2 text-[11px]">
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Reseller Partner:') }}</span>
                        <span class="font-semibold text-slate-800" x-text="voucherModal.data?.reseller?.name || i18n.na"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Reseller Code:') }}</span>
                        <span class="font-mono text-slate-800" x-text="voucherModal.data?.reseller?.code || i18n.na"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Payment Method:') }}</span>
                        <span class="font-medium text-slate-800" x-text="voucherModal.data?.payment_method || i18n.cash"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Reference No:') }}</span>
                        <span class="font-mono text-slate-800" x-text="voucherModal.data?.reference_no || i18n.na"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Balance Before:') }}</span>
                        <span class="font-mono text-slate-600" x-text="formatCurrency(voucherModal.data?.balance_before)"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Balance After:') }}</span>
                        <span class="font-mono font-bold text-slate-900" x-text="formatCurrency(voucherModal.data?.balance_after)"></span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200">
                        <span class="text-slate-500">{{ __('Transaction Date:') }}</span>
                        <span class="font-mono text-slate-700" x-text="formatDate(voucherModal.data?.created_at)"></span>
                    </div>
                    <div class="py-1">
                        <span class="text-slate-500 block mb-0.5">{{ __('Remarks:') }}</span>
                        <span class="text-slate-700 italic" x-text="voucherModal.data?.description || i18n.na"></span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="voucherModal.open = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
                <button type="button" @click="printVoucher()" class="h-[34px] py-0 px-4 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-print text-xs"></i>
                    <span>{{ __('Print Voucher') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal 2: Quick Top-Up / Adjustment Modal --}}
    <div x-show="showTopupModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden"
             @click.away="showTopupModal = false">
            
            {{-- Soft Natural Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-circle-dollar-to-slot"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Wallet Top-up & Balance Adjustment') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Recharge or debit reseller balance') }}</p>
                    </div>
                </div>
                <button type="button" @click="showTopupModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form @submit.prevent="submitTopup()" class="p-4 space-y-3 text-xs">
                <!-- Reseller Picker -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Select Reseller Partner') }} <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="topupForm.reseller_id" 
                            required 
                            class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500">
                        <option value="">{{ __('-- Choose Reseller --') }}</option>
                        @foreach($allResellers as $r)
                            <option value="{{ $r->id }}">{{ __(':name (:code) — Balance: :currency :balance', ['name' => $r->name, 'code' => $r->code, 'currency' => $currencySymbol ?? '৳', 'balance' => number_format($r->wallet_balance, 2)]) }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Transaction Type Toggle -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Adjustment Type') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" 
                                @click="topupForm.type = 'CREDIT'"
                                class="h-[34px] py-0 px-3 rounded-lg border text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer"
                                :class="topupForm.type === 'CREDIT' ? 'bg-emerald-50 border-emerald-300 text-emerald-800 shadow-2xs' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-white'">
                            <i class="fas fa-arrow-down-left text-emerald-600 text-[10px]"></i>
                            <span>{{ __('Credit (Add / Top-up)') }}</span>
                        </button>
                        <button type="button" 
                                @click="topupForm.type = 'DEBIT'"
                                class="h-[34px] py-0 px-3 rounded-lg border text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer"
                                :class="topupForm.type === 'DEBIT' ? 'bg-rose-50 border-rose-300 text-rose-800 shadow-2xs' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-white'">
                            <i class="fas fa-arrow-up-right text-rose-600 text-[10px]"></i>
                            <span>{{ __('Debit (Deduct / Correction)') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Amount & Payment Method -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               step="0.01" 
                               min="1" 
                               x-model="topupForm.amount" 
                               required 
                               placeholder="{{ __('e.g. 5000') }}" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="topupForm.payment_method" 
                                required 
                                class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500">
                            <option value="Cash">{{ __('Cash Deposit') }}</option>
                            <option value="Bank Transfer">{{ __('Bank Transfer / EFT') }}</option>
                            <option value="bKash">{{ __('bKash Merchant') }}</option>
                            <option value="Nagad">{{ __('Nagad Direct') }}</option>
                            <option value="Rocket">{{ __('Rocket Direct') }}</option>
                            <option value="Cheque">{{ __('Cheque') }}</option>
                            <option value="System Adjustment">{{ __('System Adjustment') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Reference & Notes -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Reference No / Trx Voucher') }}
                        </label>
                        <input type="text" 
                               x-model="topupForm.reference_no" 
                               placeholder="{{ __('e.g. BK-987654 / Bank Slip') }}" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Remarks / Description') }}
                        </label>
                        <input type="text" 
                               x-model="topupForm.description" 
                               placeholder="{{ __('e.g. Month initial top-up') }}" 
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500">
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showTopupModal = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="submitting"
                            class="h-[34px] py-0 px-4 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs rounded-lg shadow-xs transition inline-flex items-center gap-1.5 disabled:opacity-50 cursor-pointer">
                        <i class="fas fa-check text-xs" :class="{ 'fa-spin fa-spinner': submitting }"></i>
                        <span x-text="submitting ? i18n.processing : i18n.confirmTransaction"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function resellerLedgerManager() {
    return {
        activeMenu: null,
        menuPos: { top: '0px', right: '10px', left: 'auto', bottom: 'auto' },
        submitting: false,
        currencySymbol: @json($currencySymbol ?? '৳'),
        companyName: @json($tenant->company_name ?? $tenant->name),
        i18n: {
            walletCreditTopup: @json(__('Wallet Credit (+Topup)')),
            walletDebitDeduction: @json(__('Wallet Debit (-Deduction)')),
            na: @json(__('N/A')),
            cash: @json(__('Cash')),
            processing: @json(__('Processing...')),
            confirmTransaction: @json(__('Confirm Transaction')),
            transactionSuccessful: @json(__('Transaction Successful')),
            transactionFailed: @json(__('Transaction Failed')),
            errorExecutingAdjustment: @json(__('Error executing balance adjustment.')),
            errorTitle: @json(__('Error')),
            networkError: @json(__('Network error or server unreachable.')),
            voucherPrintTitle: @json(__('Transaction Voucher - :trxId')),
            voucherPrintSubtitle: @json(__('Reseller Wallet Transaction Voucher')),
        },

        voucherModal: {
            open: false,
            data: null
        },
        showTopupModal: false,

        topupForm: {
            reseller_id: '',
            type: 'CREDIT',
            amount: '',
            payment_method: 'Cash',
            reference_no: '',
            description: ''
        },

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 120;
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

        viewVoucher(item) {
            this.voucherModal.data = item;
            this.voucherModal.open = true;
        },

        openTopupModal() {
            this.topupForm.reseller_id = @json((string) ($allResellers->first()?->id ?? ''));
            this.topupForm.type = 'CREDIT';
            this.topupForm.amount = '';
            this.topupForm.reference_no = '';
            this.topupForm.description = '';
            this.showTopupModal = true;
        },

        async submitTopup() {
            if (!this.topupForm.reseller_id || !this.topupForm.amount) return;
            this.submitting = true;
            try {
                const response = await fetch('{{ route('tenant.resellers.wallets.adjust') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.topupForm)
                });
                const data = await response.json();
                if (data.success) {
                    this.showTopupModal = false;
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.transactionSuccessful,
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.transactionFailed,
                        text: data.message || this.i18n.errorExecutingAdjustment
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: this.i18n.errorTitle,
                    text: this.i18n.networkError
                });
            } finally {
                this.submitting = false;
            }
        },

        printVoucher() {
            const id = this.voucherModal.data?.id;
            if (!id) return;
            window.open(`{{ url('/admin/resellers/ledger') }}/${id}/voucher`, '_blank', 'noopener');
        },

        formatCurrency(val) {
            const n = Number(val || 0);
            return this.currencySymbol + ' ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        formatDate(val) {
            if (!val) return this.i18n.na;
            const d = new Date(val);
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
        }
    }
}
</script>
@endpush
