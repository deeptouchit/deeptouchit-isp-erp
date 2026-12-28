@extends('tenant.layouts.app')

@section('title', __('Carrier Payment Vouchers') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="upstreamPaymentManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs shadow-2xs flex-shrink-0">
                <i class="fas fa-money-bill-transfer"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Carrier Payments') }}</h1>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
            <button type="button"
                    @click="openPaymentModal()"
                    class="h-[32px] sm:h-[34px] px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-xs"></i>
                <span class="truncate">{{ __('Disburse Payment') }}</span>
            </button>
        </div>
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Card 1: Total Disbursed -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Disbursed') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">@currency($totalDisbursed)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>

        <!-- Card 2: Total Vouchers Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Vouchers') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-900 truncate">{{ number_format($totalVouchersCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-50 text-slate-600 border-slate-200 flex items-center justify-center">
                <i class="fas fa-receipt"></i>
            </div>
        </div>

        <!-- Card 3: Bank Transfer Total -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Bank Transfer') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-blue-700 truncate">@currency($bankTransferTotal)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center">
                <i class="fas fa-building-columns"></i>
            </div>
        </div>

        <!-- Card 4: Cheque / RTGS Total -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Cheque / RTGS') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-indigo-700 truncate">@currency($chequeRtgsTotal)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-indigo-50 text-indigo-600 border-indigo-100 flex items-center justify-center">
                <i class="fas fa-money-check"></i>
            </div>
        </div>

        <!-- Card 5: Cash Settlements -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Cash Disbursed') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-amber-700 truncate">@currency($cashTotal)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-amber-50 text-amber-600 border-amber-100 flex items-center justify-center">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        <!-- Card 6: This Month Disbursed -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('This Month') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-cyan-800 truncate">@currency($thisMonthTotal)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System) -->
    @php
        $isMoreOpen = request()->filled('start_date') || request()->filled('end_date');
        $activeMoreCount = (request()->filled('start_date') ? 1 : 0) + (request()->filled('end_date') ? 1 : 0);
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.upstream.payments')"
        :reset-url="route('tenant.upstream.payments')"
        form-id="upstream-payments-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            {{-- Intelligent Live Search Input with 1-Click Clear --}}
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors"
                   :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text"
                       name="search"
                       x-model="searchQuery"
                       aria-label="{{ __('Search vouchers') }}"
                       placeholder="{{ __('Search Voucher No, Carrier, Bank, Cheque...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                        title="{{ __('Clear Search') }}">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            {{-- Carrier Provider Primary Filter --}}
            <div class="w-full md:w-52 flex-shrink-0">
                <select name="provider_id"
                        aria-label="{{ __('Filter by Carrier Provider') }}"
                        onchange="this.form.submit()"
                        class="w-full h-[34px] px-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Carrier Providers') }}</option>
                    @foreach($providers as $p)
                    <option value="{{ $p->id }}" {{ request('provider_id') == $p->id ? 'selected' : '' }}>
                        {{ $p->name }} ({{ __($p->carrier_type ?: 'Upstream Carrier') }})
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Payment Method Primary Filter --}}
            <div class="w-full md:w-44 flex-shrink-0">
                <select name="payment_method"
                        aria-label="{{ __('Filter by Payment Method') }}"
                        onchange="this.form.submit()"
                        class="w-full h-[34px] px-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Methods') }}</option>
                    <option value="BANK_TRANSFER" {{ request('payment_method') === 'BANK_TRANSFER' ? 'selected' : '' }}>{{ __('Bank Transfer / BEFTN') }}</option>
                    <option value="CHEQUE" {{ request('payment_method') === 'CHEQUE' ? 'selected' : '' }}>{{ __('Bank Cheque') }}</option>
                    <option value="RTGS" {{ request('payment_method') === 'RTGS' ? 'selected' : '' }}>{{ __('RTGS Instant') }}</option>
                    <option value="CASH" {{ request('payment_method') === 'CASH' ? 'selected' : '' }}>{{ __('Cash') }}</option>
                    <option value="OTHER" {{ request('payment_method') === 'OTHER' ? 'selected' : '' }}>{{ __('Other Method') }}</option>
                </select>
            </div>

            {{-- Pagination Selector (per_page) --}}
            <div class="w-full md:w-28 flex-shrink-0">
                <select name="per_page"
                        aria-label="{{ __('Items per page') }}"
                        onchange="this.form.submit()"
                        class="w-full h-[34px] px-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="15" {{ request('per_page') == '15' ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                    <option value="20" {{ request('per_page', '20') == '20' ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                    <option value="30" {{ request('per_page') == '30' ? 'selected' : '' }}>30 / {{ __('page') }}</option>
                    <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                    <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                </select>
            </div>
        </x-slot:primary>

        <x-slot:secondary>
            {{-- Start Date --}}
            <div class="w-full sm:w-40 flex-shrink-0">
                <input type="date"
                       name="start_date"
                       aria-label="{{ __('From Date') }}"
                       title="{{ __('From Date') }}"
                       value="{{ request('start_date') }}"
                       class="w-full h-[34px] px-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </div>

            {{-- End Date --}}
            <div class="w-full sm:w-40 flex-shrink-0">
                <input type="date"
                       name="end_date"
                       aria-label="{{ __('To Date') }}"
                       title="{{ __('To Date') }}"
                       value="{{ request('end_date') }}"
                       class="w-full h-[34px] px-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Table (Strictly .saas-table pure CSS system) -->
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold no-sort">#</th>
                        <th class="text-center font-semibold">{{ __('Voucher No') }}</th>
                        <th class="text-center font-semibold">{{ __('Carrier Provider') }}</th>
                        <th class="text-center font-semibold">{{ __('Linked Bill') }}</th>
                        <th class="text-center font-semibold">{{ __('Payment Method') }}</th>
                        <th class="text-center font-semibold">{{ __('Bank / Trx Ref') }}</th>
                        <th class="text-center font-semibold">{{ __('Paid Amount') }}</th>
                        <th class="text-center font-semibold">{{ __('Paid Date') }}</th>
                        <th class="w-12 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $index => $payment)
                    <tr>
                        <td class="text-center font-mono text-slate-500">
                            {{ $payments->firstItem() + $index }}
                        </td>

                        <td class="text-center font-mono font-bold">
                            <button type="button"
                                    @click="viewPaymentDetails({{ json_encode([
                                        'id' => $payment->id,
                                        'voucher_no' => $payment->voucher_no,
                                        'provider_id' => $payment->provider_id,
                                        'provider_name' => $payment->provider->name ?? '-',
                                        'carrier_type' => $payment->provider->carrier_type ?? 'Upstream Carrier',
                                        'invoice_no' => $payment->invoice->invoice_no ?? '-',
                                        'amount' => $payment->amount,
                                        'payment_method' => $payment->payment_method,
                                        'bank_name' => $payment->bank_name,
                                        'cheque_no' => $payment->cheque_no,
                                        'transaction_ref' => $payment->transaction_ref,
                                        'paid_at' => $payment->paid_at ? $payment->paid_at->format('d M, Y h:i A') : '-',
                                        'paid_at_raw' => $payment->paid_at ? $payment->paid_at->format('Y-m-d\TH:i') : '',
                                        'creator_name' => $payment->creator->name ?? __('System Admin'),
                                        'notes' => $payment->notes,
                                    ]) }})"
                                    class="text-cyan-700 hover:text-cyan-900 hover:underline cursor-pointer">
                                {{ $payment->voucher_no }}
                            </button>
                        </td>

                        <td class="text-left font-semibold text-slate-800">
                            {{ $payment->provider->name ?? '-' }}
                        </td>

                        <td class="text-center font-mono text-slate-700">
                            {{ $payment->invoice->invoice_no ?? '-' }}
                        </td>

                        <td class="text-center">
                            @php
                                $badge = $payment->method_badge;
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                {{ __($badge['label'] ?? str_replace('_', ' ', $payment->payment_method)) }}
                            </span>
                        </td>

                        <td class="text-left font-mono text-slate-700 text-xs">
                            <div class="truncate max-w-[150px]" title="{{ $payment->bank_name ? ($payment->bank_name . ' - ' . ($payment->transaction_ref ?? $payment->cheque_no)) : ($payment->transaction_ref ?? '-') }}">
                                @if($payment->bank_name)
                                    <span class="font-semibold text-slate-800">{{ $payment->bank_name }}</span>
                                    @if($payment->transaction_ref || $payment->cheque_no)
                                    <span class="text-slate-400">#{{ $payment->transaction_ref ?? $payment->cheque_no }}</span>
                                    @endif
                                @elseif($payment->transaction_ref)
                                    <span>{{ $payment->transaction_ref }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </div>
                        </td>

                        <td class="text-right font-mono font-bold text-emerald-700">
                            @currency($payment->amount)
                        </td>

                        <td class="text-center font-mono text-slate-600">
                            {{ $payment->paid_at ? $payment->paid_at->format('d M, Y') : '-' }}
                        </td>

                        <td class="text-center">
                            <button type="button"
                                    @click="toggleMenu({{ json_encode([
                                        'id' => $payment->id,
                                        'voucher_no' => $payment->voucher_no,
                                        'provider_id' => $payment->provider_id,
                                        'provider_name' => $payment->provider->name ?? '-',
                                        'carrier_type' => $payment->provider->carrier_type ?? 'Upstream Carrier',
                                        'invoice_no' => $payment->invoice->invoice_no ?? '-',
                                        'amount' => $payment->amount,
                                        'payment_method' => $payment->payment_method,
                                        'bank_name' => $payment->bank_name,
                                        'cheque_no' => $payment->cheque_no,
                                        'transaction_ref' => $payment->transaction_ref,
                                        'paid_at' => $payment->paid_at ? $payment->paid_at->format('d M, Y h:i A') : '-',
                                        'paid_at_raw' => $payment->paid_at ? $payment->paid_at->format('Y-m-d\TH:i') : '',
                                        'creator_name' => $payment->creator->name ?? __('System Admin'),
                                        'notes' => $payment->notes,
                                    ]) }}, $event)"
                                    title="{{ __('Actions') }}"
                                    class="w-7 h-7 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center mx-auto transition cursor-pointer">
                                <i class="fas fa-ellipsis-v text-[10px]"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-8 text-slate-500">
                            <div class="flex flex-col items-center justify-center gap-1.5">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                    <i class="fas fa-money-bill-transfer text-base"></i>
                                </div>
                                <span class="text-xs font-semibold text-slate-700">{{ __('No Payment Vouchers Found') }}</span>
                                <p class="text-[11px] text-slate-400 max-w-sm whitespace-normal">{{ __('No carrier payments match your search filters or no bank disbursements have been recorded yet.') }}</p>
                                <button type="button"
                                        @click="openPaymentModal()"
                                        class="mt-2 h-[34px] px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-plus text-xs"></i>
                                    <span>{{ __('Disburse Payment') }}</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Native Laravel Pagination -->
        @if($payments->hasPages())
        <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between">
            <div class="text-[11px] text-slate-500">
                {{ __('Showing :first to :last of :total vouchers', ['first' => $payments->firstItem(), 'last' => $payments->lastItem(), 'total' => $payments->total()]) }}
            </div>
            <div>
                {{ $payments->links() }}
            </div>
        </div>
        @endif
    </div>

    <!-- 5. Global Floating 3-Dot Action Menu -->
    <div x-show="activeMenu"
         x-cloak
         @click.away="activeMenu = null"
         class="fixed z-50 bg-white rounded-xl border border-slate-200 shadow-xl py-1 w-52 text-xs font-medium text-slate-700 space-y-0.5"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }">

        <button type="button"
                @click="viewPaymentDetails(activeMenu)"
                class="w-full text-left px-3 py-1.5 hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
            <i class="fas fa-circle-info w-4 text-cyan-600 text-[11px]"></i>
            <span>{{ __('View Voucher Details') }}</span>
        </button>

        <a :href="`/admin/upstream/payments/${activeMenu?.id}/voucher`"
           target="_blank"
           class="w-full text-left px-3 py-1.5 hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
            <i class="fas fa-print w-4 text-indigo-500 text-[11px]"></i>
            <span>{{ __('Print Payment Voucher') }}</span>
        </a>

        @if(auth()->user() && (auth()->user()->isIspAdmin() || auth()->user()->isOwner()))
        <button type="button"
                @click="openEditPayment(activeMenu)"
                class="w-full text-left px-3 py-1.5 hover:bg-cyan-50 flex items-center gap-2 text-cyan-700 transition cursor-pointer">
            <i class="fas fa-pen-to-square w-4 text-cyan-600 text-[11px]"></i>
            <span>{{ __('Edit Payment') }}</span>
        </button>
        @endif

        <div class="border-t border-slate-100 my-0.5"></div>

        <button type="button"
                @click="deletePayment(activeMenu)"
                class="w-full text-left px-3 py-1.5 hover:bg-rose-50 flex items-center gap-2 text-rose-600 transition cursor-pointer">
            <i class="fas fa-trash-can w-4 text-rose-400 text-[11px]"></i>
            <span>{{ __('Delete Voucher') }}</span>
        </button>
    </div>

    <!-- Modal 1: Disburse Payment Modal -->
    <div x-show="showPaymentModal"
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="showPaymentModal = false">

            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-money-bill-transfer"></i>
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold text-slate-800">{{ __('Disburse Payment to Carrier') }}</h2>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Record bank settlement and generate printable voucher.') }}</p>
                    </div>
                </div>
                <button type="button" @click="showPaymentModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <form action="{{ route('tenant.upstream.payment.store') }}" method="POST" novalidate class="p-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">
                        {{ __('Carrier Provider') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="provider_id"
                            x-model="paymentData.provider_id"
                            @change="paymentData.invoice_id = ''; paymentData.amount = 0"
                            required
                            class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">{{ __('Select Carrier') }}</option>
                        @foreach($providers as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ __($p->carrier_type ?: 'Upstream Carrier') }})</option>
                        @endforeach
                    </select>
                    @error('provider_id')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">
                        {{ __('Invoice / Bill') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="invoice_id"
                            x-model="paymentData.invoice_id"
                            @change="onInvoiceSelected()"
                            required
                            class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">{{ __('Select Unpaid Invoice') }}</option>
                        <template x-for="inv in filteredPayableInvoices" :key="inv.id">
                            <option :value="String(inv.id)" x-text="inv.invoice_no + ' (' + inv.month_label + ') — {{ __('Due:') }} ' + inv.due_formatted"></option>
                        </template>
                    </select>
                    <p x-show="paymentData.provider_id && filteredPayableInvoices.length === 0" class="mt-1 text-[11px] text-amber-600">
                        {{ __('No unpaid invoice found for this carrier.') }}
                    </p>
                    @error('invoice_id')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">
                            {{ __('Paid Amount') }} ({{ $currencySymbol }}) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               step="0.01"
                               min="1"
                               name="amount"
                               x-model.number="paymentData.amount"
                               required
                               placeholder="0.00"
                               class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold text-emerald-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">
                            {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="payment_method"
                                x-model="paymentData.payment_method"
                                required
                                class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="BANK_TRANSFER">{{ __('Bank Transfer / BEFTN') }}</option>
                            <option value="CHEQUE">{{ __('Bank Cheque') }}</option>
                            <option value="RTGS">{{ __('RTGS Instant') }}</option>
                            <option value="CASH">{{ __('Cash') }}</option>
                            <option value="OTHER">{{ __('Other Method') }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Bank Name / Branch') }}</label>
                        <input type="text"
                               name="bank_name"
                               x-model="paymentData.bank_name"
                               placeholder="e.g. City Bank - Gulshan"
                               class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Cheque / Trx Reference') }}</label>
                        <input type="text"
                               name="transaction_ref"
                               x-model="paymentData.transaction_ref"
                               placeholder="{{ __('Ref No / Cheque No') }}"
                               class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Payment Date') }} <span class="text-rose-500">*</span></label>
                    <input type="datetime-local"
                           name="paid_at"
                           x-model="paymentData.paid_at"
                           required
                           class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>

                <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button"
                            @click="showPaymentModal = false"
                            class="h-[34px] px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                            class="h-[34px] px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs rounded-lg shadow-xs transition cursor-pointer">
                        {{ __('Disburse & Generate Voucher') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Admin-Only Edit Payment Modal -->
    @if(auth()->user() && (auth()->user()->isIspAdmin() || auth()->user()->isOwner()))
    <div x-show="showEditPaymentModal"
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="showEditPaymentModal = false">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-200 flex items-center justify-center text-xs">
                        <i class="fas fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Edit Payment Voucher') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-mono" x-text="editPaymentData.voucher_no"></p>
                    </div>
                </div>
                <button type="button" @click="showEditPaymentModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>
            <form :action="`/admin/upstream/payments/${editPaymentData.id}`" method="POST" novalidate class="p-4 space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Paid Amount') }} ({{ $currencySymbol }}) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="editPaymentData.amount" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold text-emerald-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                        <select name="payment_method" x-model="editPaymentData.payment_method" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="BANK_TRANSFER">{{ __('Bank Transfer / BEFTN') }}</option>
                            <option value="CHEQUE">{{ __('Bank Cheque') }}</option>
                            <option value="RTGS">{{ __('RTGS Instant') }}</option>
                            <option value="CASH">{{ __('Cash') }}</option>
                            <option value="OTHER">{{ __('Other Method') }}</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Bank Name / Branch') }}</label>
                        <input type="text" name="bank_name" x-model="editPaymentData.bank_name" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Cheque / Trx Reference') }}</label>
                        <input type="text" name="transaction_ref" x-model="editPaymentData.transaction_ref" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Payment Date & Time') }} <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="paid_at" x-model="editPaymentData.paid_at" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Notes / Remarks') }}</label>
                    <textarea name="notes" x-model="editPaymentData.notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showEditPaymentModal = false" class="h-[34px] px-3.5 border border-slate-300 rounded-lg text-xs text-slate-700 hover:bg-slate-100 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold cursor-pointer">{{ __('Update Payment') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Modal 2: View Payment Voucher Details Modal -->
    <div x-show="showDetailsModal"
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="showDetailsModal = false">

            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold text-slate-800" x-text="`${i18n.paymentVoucher}: ${detailsData?.voucher_no || ''}`"></h2>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="`${i18n.carrier}: ${detailsData?.provider_name || '-'} (${carrierTypeLabel(detailsData?.carrier_type)})`"></p>
                    </div>
                </div>
                <button type="button" @click="showDetailsModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3.5 text-xs text-slate-700 max-h-[75vh] overflow-y-auto">
                <!-- Amount Banner Card -->
                <div class="p-3 bg-emerald-50/60 rounded-xl border border-emerald-100 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-emerald-600 block">{{ __('Total Disbursed') }}</span>
                        <span class="text-[11px] text-emerald-800">{{ __('Bank / Cash Settlement confirmed') }}</span>
                    </div>
                    <span class="text-xl font-mono font-bold text-emerald-700" x-text="`{{ $currencySymbol }} ${Number(detailsData?.amount || 0).toFixed(2)}`"></span>
                </div>

                <!-- Info Grid -->
                <div class="grid grid-cols-2 gap-2 text-[11.5px] p-3 bg-slate-50 rounded-lg border border-slate-200/80">
                    <div>
                        <span class="text-slate-400 block font-medium">{{ __('Payment Method') }}:</span>
                        <span class="font-semibold text-slate-800" x-text="methodLabel(detailsData?.payment_method)"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block font-medium">{{ __('Payment Date') }}:</span>
                        <span class="font-semibold text-slate-800" x-text="detailsData?.paid_at || '-'"></span>
                    </div>
                    <div class="mt-1">
                        <span class="text-slate-400 block font-medium">{{ __('Linked Bill') }}:</span>
                        <span class="font-mono font-semibold text-slate-800" x-text="(detailsData?.invoice_no && detailsData?.invoice_no !== '-') ? detailsData.invoice_no : i18n.directCarrierPayment"></span>
                    </div>
                    <div class="mt-1">
                        <span class="text-slate-400 block font-medium">{{ __('Prepared By') }}:</span>
                        <span class="font-semibold text-slate-800" x-text="detailsData?.creator_name || i18n.systemAdmin"></span>
                    </div>
                </div>

                <!-- Bank / Cheque Details -->
                <template x-if="detailsData?.bank_name || detailsData?.transaction_ref || detailsData?.cheque_no">
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1.5 text-[11.5px]">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">{{ __('Bank & Disbursement Method') }}</span>
                        <div class="flex items-center justify-between" x-show="detailsData?.bank_name">
                            <span class="text-slate-500">{{ __('Bank Name / Branch') }}:</span>
                            <span class="font-semibold text-slate-800" x-text="detailsData?.bank_name"></span>
                        </div>
                        <div class="flex items-center justify-between" x-show="detailsData?.cheque_no">
                            <span class="text-slate-500">{{ __('Cheque / Trx No') }}:</span>
                            <span class="font-mono font-semibold text-slate-800" x-text="detailsData?.cheque_no"></span>
                        </div>
                        <div class="flex items-center justify-between" x-show="detailsData?.transaction_ref">
                            <span class="text-slate-500">{{ __('Transaction Ref') }}:</span>
                            <span class="font-mono font-semibold text-slate-800" x-text="detailsData?.transaction_ref"></span>
                        </div>
                    </div>
                </template>

                <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button"
                            @click="showDetailsModal = false"
                            class="h-[34px] px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Close') }}
                    </button>
                    <a :href="`/admin/upstream/payments/${detailsData?.id}/voucher`"
                       target="_blank"
                       class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-print text-xs"></i>
                        <span>{{ __('Print Voucher') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function upstreamPaymentManager() {
        return {
            activeMenu: null,
            menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
            showPaymentModal: false,
            showEditPaymentModal: false,
            showDetailsModal: false,
            editPaymentData: { id: '', voucher_no: '', amount: '', payment_method: 'BANK_TRANSFER', bank_name: '', transaction_ref: '', paid_at: '{{ date('Y-m-d\TH:i') }}', notes: '' },
            detailsData: {},
            i18n: {
                paymentVoucher: @js(__('Payment Voucher')),
                carrier: @js(__('Carrier Provider')),
                directCarrierPayment: @js(__('Direct Carrier Payment')),
                systemAdmin: @js(__('System Admin')),
                deleteTitle: @js(__('Delete Payment Voucher?')),
                deleteConfirmPrefix: @js(__('Are you sure you want to delete voucher')),
                deleteConfirmBtn: @js(__('Yes, Delete Voucher')),
                cancelBtn: @js(__('Cancel')),
                deletedTitle: @js(__('Deleted!')),
                errorTitle: @js(__('Error')),
                deleteFailed: @js(__('Failed to delete payment voucher.')),
                methods: {
                    'BANK_TRANSFER': @js(__('Bank Transfer / BEFTN')),
                    'CHEQUE': @js(__('Bank Cheque')),
                    'RTGS': @js(__('RTGS Instant')),
                    'CASH': @js(__('Cash')),
                    'OTHER': @js(__('Other Method')),
                },
                carrierTypes: {
                    'Upstream Carrier': @js(__('Upstream Carrier')),
                    'ITC Carrier': @js(__('ITC Carrier')),
                    'NTTN Transmission': @js(__('NTTN Transmission')),
                    'BDIX Peering': @js(__('BDIX Peering')),
                    'CDN / Cache Partner': @js(__('CDN / Cache Partner')),
                },
            },

            payableInvoices: @js(($payableInvoices ?? collect())->map(fn ($inv) => [
                'id' => $inv->id,
                'provider_id' => $inv->provider_id,
                'invoice_no' => $inv->invoice_no,
                'month_label' => $inv->billing_month ? $inv->billing_month->format('M Y') : '-',
                'due_amount' => (float) $inv->due_amount,
                'due_formatted' => number_format((float) $inv->due_amount, 2),
            ])->values()),

            paymentData: {
                provider_id: '',
                invoice_id: '',
                amount: 0,
                payment_method: 'BANK_TRANSFER',
                bank_name: '',
                transaction_ref: '',
                paid_at: '{{ date('Y-m-d\TH:i') }}'
            },

            get filteredPayableInvoices() {
                if (!this.paymentData.provider_id) return this.payableInvoices;
                return this.payableInvoices.filter(inv => String(inv.provider_id) === String(this.paymentData.provider_id));
            },

            onInvoiceSelected() {
                const found = this.payableInvoices.find(inv => String(inv.id) === String(this.paymentData.invoice_id));
                if (found) {
                    this.paymentData.provider_id = String(found.provider_id);
                    this.paymentData.amount = found.due_amount;
                }
            },

            methodLabel(m) {
                return this.i18n.methods[m] || (m ? String(m).replace(/_/g, ' ') : '-');
            },

            carrierTypeLabel(t) {
                return this.i18n.carrierTypes[t] || t || this.i18n.carrierTypes['Upstream Carrier'];
            },

            toggleMenu(item, event) {
                if (this.activeMenu?.id === item.id) {
                    this.activeMenu = null;
                    return;
                }
                this.activeMenu = item;
                const rect = event.currentTarget.getBoundingClientRect();
                const dropdownHeight = 150;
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

            openPaymentModal() {
                this.activeMenu = null;
                this.paymentData = {
                    provider_id: '',
                    amount: '',
                    payment_method: 'BANK_TRANSFER',
                    bank_name: '',
                    transaction_ref: '',
                    paid_at: '{{ date('Y-m-d\TH:i') }}'
                };
                this.showPaymentModal = true;
            },

            openEditPayment(item) {
                if (!item) return;
                this.activeMenu = null;
                this.editPaymentData = {
                    id: item.id,
                    voucher_no: item.voucher_no || '',
                    amount: item.amount || 0,
                    payment_method: item.payment_method || 'BANK_TRANSFER',
                    bank_name: item.bank_name || '',
                    transaction_ref: item.transaction_ref || item.cheque_no || '',
                    paid_at: item.paid_at_raw || '{{ date('Y-m-d\TH:i') }}',
                    notes: item.notes || '',
                };
                this.showEditPaymentModal = true;
            },

            viewPaymentDetails(item) {
                this.activeMenu = null;
                this.detailsData = item;
                this.showDetailsModal = true;
            },

            async deletePayment(item) {
                this.activeMenu = null;
                const result = await Swal.fire({
                    title: this.i18n.deleteTitle,
                    text: `${this.i18n.deleteConfirmPrefix} '${item.voucher_no}'?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.deleteConfirmBtn,
                    cancelButtonText: this.i18n.cancelBtn
                });

                if (result.isConfirmed) {
                    try {
                        const response = await fetch(`/admin/upstream/payments/${item.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await response.json();
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: this.i18n.deletedTitle,
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({ icon: 'error', title: this.i18n.errorTitle, text: data.message });
                        }
                    } catch (err) {
                        Swal.fire({ icon: 'error', title: this.i18n.errorTitle, text: this.i18n.deleteFailed });
                    }
                }
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function() {
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: @js(__('Success')),
                text: @json(session('success')),
                timer: 2500,
                showConfirmButton: false
            });
        @endif
        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: @js(__('Error')),
                text: @json(session('error')),
                confirmButtonColor: '#e11d48'
            });
        @endif
    });
</script>
@endpush
