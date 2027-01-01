@extends('tenant.layouts.app')

@section('title', __('Wholesale Invoices & Receipts') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #printableReceipt, #printableReceipt * {
            visibility: visible;
        }
        #printableReceipt {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            background: white !important;
            padding: 20px !important;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="resellerInvoicesManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    <!-- Floating Global Toast Notification -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-5 right-5 z-50 flex items-center gap-2.5 px-4 py-2.5 rounded-xl shadow-xl border text-xs font-semibold"
         :class="{
             'bg-slate-900 text-white border-slate-700': toast.type === 'info',
             'bg-emerald-600 text-white border-emerald-500': toast.type === 'success',
             'bg-rose-600 text-white border-rose-500': toast.type === 'error'
         }"
         style="display: none;">
        <i class="fas text-xs" :class="{
            'fa-circle-info': toast.type === 'info',
            'fa-circle-check': toast.type === 'success',
            'fa-circle-exclamation': toast.type === 'error'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-xs flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Wholesale Invoices') }}</h1>
        </div>

    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards - AGENTS.md Rule 2.B) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Card 1: Total Invoiced -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Invoiced') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-900 truncate">@currency($totalInvoiced)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-100 text-slate-600 border-slate-200 flex items-center justify-center">
                <i class="fas fa-calculator"></i>
            </div>
        </div>

        <!-- Card 2: Total Collected -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Collected') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">@currency($totalPaid)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        <!-- Card 3: Outstanding Due -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Outstanding Due') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-rose-700 truncate">@currency($totalDue)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-rose-50 text-rose-600 border-rose-100 flex items-center justify-center">
                <i class="fas fa-clock"></i>
            </div>
        </div>

        <!-- Card 4: Paid Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Paid Invoices') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-700 truncate">{{ number_format($paidCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-file-circle-check"></i>
            </div>
        </div>

        <!-- Card 5: Unpaid / Due Count -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Unpaid / Due') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-amber-700 truncate">{{ number_format($dueCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-amber-50 text-amber-600 border-amber-100 flex items-center justify-center">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>

        <!-- Card 6: This Month Billed -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('This Month Billed') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-cyan-800 truncate">@currency($thisMonthBilled)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System - AGENTS.md Rule 2.C) -->
    @php
        $isResellerPortal = $isResellerPortal ?? (auth()->user()?->isResellerUser() || !empty(auth()->user()?->reseller_id));
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.resellers.invoices')"
        :reset-url="route('tenant.resellers.invoices')"
        form-id="reseller-invoices-filter-form"
        :show-more-open="false"
        :active-more-count="0"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search reseller invoices') }}" placeholder="{{ __('Search invoice no, reseller, notes...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            @if(!$isResellerPortal)
            <select name="reseller_id" aria-label="{{ __('Filter by Reseller') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                <option value="">{{ __('All Resellers') }}</option>
                @foreach($allResellers as $r)
                    <option value="{{ $r->id }}" {{ (string)request('reseller_id') === (string)$r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->code }})</option>
                @endforeach
            </select>
            @endif
            <select name="payment_status" aria-label="{{ __('Filter by Payment Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="PAID" {{ request('payment_status') === 'PAID' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                <option value="UNPAID" {{ request('payment_status') === 'UNPAID' ? 'selected' : '' }}>{{ __('Unpaid / Due') }}</option>
                <option value="PARTIAL" {{ request('payment_status') === 'PARTIAL' ? 'selected' : '' }}>{{ __('Partial Paid') }}</option>
                <option value="CANCELLED" {{ request('payment_status') === 'CANCELLED' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
            </select>
            <input type="month" name="billing_month" aria-label="{{ __('Billing Month') }}" title="{{ __('Billing Month') }}" value="{{ request('billing_month') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-40 flex-shrink-0">
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="30" {{ request('per_page', 20) == 30 ? 'selected' : '' }}>30 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Compact Table (<table class="saas-table"> - AGENTS.md Rule 2.D) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="w-20 text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Invoice No') }}</th>
                        <th class="text-center font-semibold">{{ __('Reseller Partner') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Billing Month') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Subtotal') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Discount') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Total Amount') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Paid Amount') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Due Amount') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Method') }}</th>
                        <th class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $index => $inv)
                        @php
                            $invPayload = [
                                'id' => $inv->id,
                                'invoice_no' => $inv->invoice_no,
                                'reseller_id' => $inv->reseller_id,
                                'reseller_name' => $inv->reseller?->name ?? __('N/A'),
                                'reseller_code' => $inv->reseller?->code ?? __('N/A'),
                                'reseller_mobile' => $inv->reseller?->mobile ?? '',
                                'reseller_address' => $inv->reseller?->address ?? '',
                                'billing_month' => $inv->billing_month ? \Carbon\Carbon::parse($inv->billing_month)->format('F Y') : '',
                                'period_start' => $inv->period_start ? substr((string)$inv->period_start, 0, 10) : '',
                                'period_end' => $inv->period_end ? substr((string)$inv->period_end, 0, 10) : '',
                                'type_label' => $inv->type_label,
                                'type' => $inv->type,
                                'software_hosting_charge' => (float) ($inv->software_hosting_charge ?? 0),
                                'sms_charge' => (float) ($inv->sms_charge ?? 0),
                                'service_charge' => (float) ($inv->service_charge ?? 0),
                                'billed_users_count' => (int) ($inv->billed_users_count ?? 0),
                                'billed_sms_count' => (int) ($inv->billed_sms_count ?? 0),
                                'sms_unit_price' => (float) ($inv->sms_unit_price ?? 0),
                                'subtotal' => (float) ($inv->subtotal ?? 0),
                                'discount' => (float) ($inv->discount ?? 0),
                                'vat_tax' => (float) ($inv->vat_tax ?? 0),
                                'due_date' => $inv->due_date ? substr((string) $inv->due_date, 0, 10) : null,
                                'amount' => (float)$inv->amount,
                                'paid_amount' => (float)$inv->paid_amount,
                                'due_amount' => (float)$inv->due_amount,
                                'payment_status' => $inv->payment_status,
                                'payment_method' => $inv->payment_method ?? __('Unpaid'),
                                'paid_at' => $inv->paid_at ? \Carbon\Carbon::parse($inv->paid_at)->format('d M, Y h:i A') : null,
                                'notes' => $inv->notes,
                                'wallet_balance' => (float)($inv->reseller?->wallet_balance ?? 0),
                            ];
                        @endphp
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ ($invoices->currentPage() - 1) * $invoices->perPage() + $index + 1 }}
                            </td>

                            <!-- 2. Status (Center Align, Single-Line Badge) -->
                            <td class="text-center whitespace-nowrap">
                                @if($inv->payment_status === 'PAID')
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-check-circle text-[8px]"></i> {{ __('Paid') }}
                                    </span>
                                @elseif($inv->payment_status === 'PARTIAL')
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fas fa-circle-half-stroke text-[8px]"></i> {{ __('Partial') }}
                                    </span>
                                @elseif($inv->payment_status === 'CANCELLED')
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-50 text-slate-600 border border-slate-200">
                                        <i class="fas fa-ban text-[8px]"></i> {{ __('Cancelled') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-clock text-[8px]"></i> {{ __('Unpaid') }}
                                    </span>
                                @endif
                            </td>

                            <!-- 3. Invoice No (Center Align, Mono) -->
                            <td class="text-center font-mono text-cyan-800 font-semibold whitespace-nowrap">
                                <button type="button" 
                                        @click="openReceiptModal({{ Js::from($invPayload) }})" 
                                        class="hover:underline cursor-pointer">
                                    {{ $inv->invoice_no }}
                                </button>
                            </td>

                            <!-- 4. Reseller Partner (Left Align) -->
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="truncate max-w-[200px] inline-block align-middle">{{ $inv->reseller?->name ?? __('N/A') }}</span>
                            </td>

                            <!-- 5. Billing Month (Center Align, Mono) -->
                            <td class="text-center font-mono text-[11px] text-slate-700 whitespace-nowrap">
                                {{ $inv->billing_month ? \Carbon\Carbon::parse($inv->billing_month)->format('M Y') : '—' }}
                            </td>

                            <!-- 6. Subtotal (Right Align, Mono) -->
                            <td class="text-right font-mono font-semibold text-slate-700 whitespace-nowrap">
                                @currency((float) ($inv->subtotal > 0 ? $inv->subtotal : $inv->amount + (float) ($inv->discount ?? 0)))
                            </td>

                            <!-- 7. Discount (Right Align, Mono) -->
                            <td class="text-right font-mono font-semibold whitespace-nowrap {{ (float) ($inv->discount ?? 0) > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                @if((float) ($inv->discount ?? 0) > 0)
                                    -@currency((float) $inv->discount)
                                @else
                                    @currency(0)
                                @endif
                            </td>

                            <!-- 7. Total Amount (Right Align, Mono) -->
                            <td class="text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                @currency($inv->amount)
                            </td>

                            <!-- 7. Paid Amount (Right Align, Mono) -->
                            <td class="text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                                @currency($inv->paid_amount)
                            </td>

                            <!-- 8. Due Amount (Right Align, Mono) -->
                            <td class="text-right font-mono font-bold text-rose-600 whitespace-nowrap">
                                @currency($inv->due_amount)
                            </td>

                            <!-- 9. Payment Method (Center Align, Mono) -->
                            <td class="text-center font-mono text-[10px] whitespace-nowrap">
                                @if($inv->payment_method)
                                    @php
                                        $methodLabel = match ($inv->payment_method) {
                                            'WALLET_DEDUCT' => __('WALLET DEDUCT'),
                                            'CASH' => __('CASH'),
                                            'BANK' => __('BANK'),
                                            'BKASH' => __('BKASH'),
                                            'NAGAD' => __('NAGAD'),
                                            'ONLINE' => __('ONLINE'),
                                            'DUE' => __('DUE'),
                                            default => __(str_replace('_', ' ', $inv->payment_method)),
                                        };
                                    @endphp
                                    <span class="inline-flex px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-medium">
                                        {{ $methodLabel }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- 10. Actions (3-Dot Action Button) -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($invPayload) }}, $event)" 
                                        class="w-6 h-6 rounded hover:bg-slate-100 text-slate-500 hover:text-cyan-600 transition inline-flex items-center justify-center cursor-pointer"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="p-8 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 mx-auto flex items-center justify-center text-base border border-cyan-100">
                                        <i class="fas fa-file-invoice"></i>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-800">{{ __('No Invoices Found') }}</h3>
                                    <p class="text-[11px] text-slate-400 font-normal">{{ __('Generate monthly bills or record partner renewals to create invoices.') }}</p>
                                    <div class="pt-1 flex items-center justify-center gap-2">
                                        <button type="button" 
                                                @click="openBulkBillModal()" 
                                                class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-wand-magic-sparkles text-[10px]"></i>
                                            <span>{{ __('Generate Monthly Invoices') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if($invoices->hasPages())
            <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between text-xs text-slate-600">
                <div>
                    {!! __('Showing :first to :last of :total invoices', [
                        'first' => '<span class="font-bold text-slate-800">' . (int) $invoices->firstItem() . '</span>',
                        'last' => '<span class="font-bold text-slate-800">' . (int) $invoices->lastItem() . '</span>',
                        'total' => '<span class="font-bold text-slate-800">' . (int) $invoices->total() . '</span>',
                    ]) !!}
                </div>
                <div>
                    {{ $invoices->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- 5. Global Floating 3-Dot Action Menu (Strict AGENTS.md Rule 2.E) -->
    <div x-show="activeMenu !== null" 
         x-cloak
         @click.outside="activeMenu = null"
         class="fixed z-50 w-52 bg-white rounded-xl shadow-2xl border border-slate-200 py-1 text-xs divide-y divide-slate-100"
         :style="menuPos"
         style="display: none;">

        <!-- Group 1: View & Collect -->
        <div class="py-1">
            @if(auth()->user()?->canAny(['resellers.billing_view', 'resellers.billing', 'resellers.billing_access']))
            <button type="button" 
                    @click="openReceiptModal(activeMenu); activeMenu = null;" 
                    class="w-full text-left px-3.5 py-1.5 hover:bg-slate-50 text-slate-700 hover:text-cyan-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-receipt w-3.5 text-cyan-600"></i>
                <span>{{ __('View Invoice') }}</span>
            </button>
            @endif
            @if(auth()->user()?->hasPermission('resellers.billing_edit'))
            <button type="button" 
                    @click="openEditModal(activeMenu); activeMenu = null;" 
                    class="w-full text-left px-3.5 py-1.5 hover:bg-slate-50 text-slate-700 hover:text-cyan-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-pen-to-square w-3.5 text-slate-500"></i>
                <span>{{ __('Edit Invoice') }}</span>
            </button>
            @endif
            @if(auth()->user()?->hasPermission('resellers.billing_collect'))
            <button type="button" 
                    x-show="activeMenu?.payment_status !== 'PAID'"
                    @click="openPaymentModal(activeMenu); activeMenu = null;" 
                    class="w-full text-left px-3.5 py-1.5 hover:bg-emerald-50 text-emerald-700 font-semibold flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-hand-holding-dollar w-3.5 text-emerald-600"></i>
                <span>{{ __('Collect Payment') }}</span>
            </button>
            @endif
            @if(auth()->user()?->canAny(['resellers.billing_pay']))
            <a href="{{ route('tenant.resellers.renew') }}"
               x-show="activeMenu?.payment_status !== 'PAID'"
               class="w-full text-left px-3.5 py-1.5 hover:bg-cyan-50 text-cyan-700 font-semibold flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-credit-card w-3.5 text-cyan-600"></i>
                <span>{{ __('Pay Invoice') }}</span>
            </a>
            @endif
        </div>

        <!-- Group 2: Management -->
        @if(auth()->user()?->hasPermission('resellers.billing_delete'))
        <div class="py-1">
            <button type="button" 
                    @click="deleteInvoice(activeMenu.id, activeMenu.invoice_no); activeMenu = null;" 
                    class="w-full text-left px-3.5 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-trash-can w-3.5 text-rose-500"></i>
                <span>{{ __('Delete Invoice') }}</span>
            </button>
        </div>
        @endif
    </div>

    <!-- 6. MODAL 1: View / Print Invoice Receipt (Soft Natural Header - AGENTS.md Rule 3) -->
    <div x-show="modals.receipt" 
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        
        <div @click.outside="modals.receipt = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden my-6">
            
            <!-- Soft Natural Header -->
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-semibold text-slate-800" x-text="receiptItem?.invoice_no"></h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-cyan-50 text-cyan-700 border border-cyan-100">{{ __('Subscription Receipt') }}</span>
                    </div>
                </div>
                <button type="button" @click="modals.receipt = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Receipt Body (Printable) -->
            <div id="printableReceipt" class="p-5 space-y-4 text-xs">
                <!-- Header Info -->
                <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $tenant->company_name ?? $tenant->name }}</h2>
                        <span class="text-[11px] text-slate-500 block">{{ $tenant->address ?? __('ISP Billing Center') }}</span>
                        <span class="text-[11px] text-slate-500 block">{{ __('Phone') }}: {{ $tenant->phone ?? __('N/A') }}</span>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                              :class="receiptItem?.payment_status === 'PAID' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (receiptItem?.payment_status === 'PARTIAL' ? 'bg-amber-50 text-amber-700 border border-amber-200' : (receiptItem?.payment_status === 'CANCELLED' ? 'bg-slate-100 text-slate-600 border border-slate-200' : 'bg-rose-50 text-rose-700 border border-rose-200'))"
                              x-text="statusLabel(receiptItem?.payment_status)"></span>
                        <div class="text-xs font-mono font-bold text-slate-800 mt-1" x-text="receiptItem?.invoice_no"></div>
                    </div>
                </div>

                <!-- Reseller & Billing Period Meta -->
                <div class="grid grid-cols-2 gap-3 p-3 bg-slate-50 rounded-lg border border-slate-200/80">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase tracking-wider block">{{ __('Billed To (Reseller)') }}</span>
                        <div class="font-bold text-slate-900 text-xs" x-text="receiptItem?.reseller_name"></div>
                        <div class="text-[11px] text-slate-600 font-mono" x-text="i18n.codeLabel.replace(':code', receiptItem?.reseller_code || '')"></div>
                        <div class="text-[11px] text-slate-600" x-text="receiptItem?.reseller_mobile"></div>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-slate-400 uppercase tracking-wider block">{{ __('Billing Period') }}</span>
                        <div class="font-bold text-slate-900 text-xs" x-text="receiptItem?.billing_month"></div>
                        <div class="text-[11px] text-slate-600" x-text="receiptItem?.period_start + ' ~ ' + receiptItem?.period_end"></div>
                        <div class="text-[11px] text-slate-500" x-text="receiptItem?.paid_at ? i18n.paidOn.replace(':date', receiptItem?.paid_at) : i18n.statusUnpaid"></div>
                    </div>
                </div>

                <!-- Line Items Table -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 border-b border-slate-200 text-slate-700">
                            <tr>
                                <th class="p-2 text-left font-medium">{{ __('Description') }}</th>
                                <th class="p-2 text-right font-medium">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <template x-if="receiptItem?.type !== 'BANDWIDTH_BILL'">
                                <tr>
                                    <td class="p-2 text-slate-800">
                                        <span class="font-semibold block">{{ __('Service Charge') }}</span>
                                    </td>
                                    <td class="p-2 text-right font-mono font-semibold text-slate-900" x-text="formatCurrency(receiptItem?.service_charge || 0)"></td>
                                </tr>
                            </template>
                            <template x-if="receiptItem?.type !== 'BANDWIDTH_BILL'">
                                <tr>
                                    <td class="p-2 text-slate-800">
                                        <span class="font-semibold block">{{ __('SMS Charge') }}</span>
                                        <span class="text-[11px] text-slate-500 font-normal" x-show="(receiptItem?.billed_sms_count || 0) > 0" x-text="(receiptItem?.billed_sms_count || 0) + ' {{ __('SMS') }}'"></span>
                                    </td>
                                    <td class="p-2 text-right font-mono font-semibold text-slate-900" x-text="formatCurrency(receiptItem?.sms_charge || 0)"></td>
                                </tr>
                            </template>
                            <template x-if="receiptItem?.type !== 'BANDWIDTH_BILL'">
                                <tr>
                                    <td class="p-2 text-slate-800">
                                        <span class="font-semibold block">{{ __('Software & Hosting Charge') }}</span>
                                        <span class="text-[11px] text-slate-500 font-normal" x-text="receiptItem?.billing_month_label || ''"></span>
                                    </td>
                                    <td class="p-2 text-right font-mono font-semibold text-slate-900" x-text="formatCurrency(Number(receiptItem?.software_hosting_charge || 0) > 0 ? receiptItem.software_hosting_charge : (Number(receiptItem?.sms_charge || 0) === 0 && Number(receiptItem?.service_charge || 0) === 0 ? receiptItem?.amount : 0))"></td>
                                </tr>
                            </template>
                            <template x-if="receiptItem?.type === 'BANDWIDTH_BILL'">
                                <tr>
                                    <td class="p-2 text-slate-800">
                                        <span class="font-semibold block" x-text="receiptItem?.type_label"></span>
                                        <span class="text-[11px] text-slate-500 font-normal" x-text="receiptItem?.notes"></span>
                                    </td>
                                    <td class="p-2 text-right font-mono font-bold text-slate-900" x-text="formatCurrency(receiptItem?.subtotal ?? receiptItem?.amount)"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="bg-slate-50 border-t border-slate-200 text-xs">
                            <tr x-show="Number(receiptItem?.discount || 0) > 0 || Number(receiptItem?.vat_tax || 0) > 0">
                                <td class="p-2 font-medium text-slate-600 text-right">{{ __('Subtotal') }}:</td>
                                <td class="p-2 text-right font-mono font-semibold text-slate-700" x-text="formatCurrency(receiptItem?.subtotal ?? receiptItem?.amount)"></td>
                            </tr>
                            <tr x-show="Number(receiptItem?.discount || 0) > 0">
                                <td class="p-2 font-medium text-slate-600 text-right">{{ __('Discount') }} (-):</td>
                                <td class="p-2 text-right font-mono font-semibold text-slate-700" x-text="formatCurrency(receiptItem?.discount || 0)"></td>
                            </tr>
                            <tr x-show="Number(receiptItem?.vat_tax || 0) > 0">
                                <td class="p-2 font-medium text-slate-600 text-right">{{ __('VAT / Tax') }} (+):</td>
                                <td class="p-2 text-right font-mono font-semibold text-slate-700" x-text="formatCurrency(receiptItem?.vat_tax || 0)"></td>
                            </tr>
                            <tr>
                                <td class="p-2 font-semibold text-slate-700 text-right">{{ __('Total Invoiced') }}:</td>
                                <td class="p-2 text-right font-mono font-bold text-slate-900" x-text="formatCurrency(receiptItem?.amount)"></td>
                            </tr>
                            <tr>
                                <td class="p-2 font-semibold text-emerald-700 text-right">{{ __('Paid Amount') }}:</td>
                                <td class="p-2 text-right font-mono font-bold text-emerald-700" x-text="formatCurrency(receiptItem?.paid_amount)"></td>
                            </tr>
                            <tr>
                                <td class="p-2 font-semibold text-rose-700 text-right">{{ __('Due Balance') }}:</td>
                                <td class="p-2 text-right font-mono font-bold text-rose-700" x-text="formatCurrency(receiptItem?.due_amount)"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div x-show="receiptItem?.notes || receiptItem?.due_date" class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 bg-slate-50 px-3 py-2 rounded-lg border border-slate-200/80">
                    <span x-show="receiptItem?.notes" x-text="'{{ __('Notes') }}: ' + receiptItem?.notes"></span>
                    <span x-show="receiptItem?.due_date" class="font-mono" x-text="'{{ __('Due Date') }}: ' + String(receiptItem?.due_date || '').slice(0, 10)"></span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" 
                        @click="modals.receipt = false" 
                        class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
                <div class="flex items-center gap-2">
                    @if(!$isResellerPortal && auth()->user()?->hasPermission('resellers.billing_collect'))
                    <button type="button" 
                            x-show="receiptItem?.payment_status !== 'PAID'"
                            @click="modals.receipt = false; openPaymentModal(receiptItem);" 
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-hand-holding-dollar text-[10px]"></i>
                        <span>{{ __('Collect Payment') }}</span>
                    </button>
                    @endif
                    <button type="button" 
                            @click="if(receiptItem?.id) window.open(`{{ url('/admin/resellers/invoices') }}/${receiptItem.id}/print`, '_blank', 'noopener')"
                            class="bg-slate-800 hover:bg-slate-900 text-white font-medium text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-print text-[10px]"></i>
                        <span>{{ __('Print Receipt') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 7. MODAL 2: Collect Payment / Settle Invoice -->
    <div x-show="modals.payment" 
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        
        <div @click.outside="modals.payment = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden my-6">
            
            <!-- Soft Natural Header -->
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-hand-holding-dollar"></i>
                    </div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Collect Invoice Payment') }}</h3>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-200 text-slate-700 font-semibold" x-text="paymentItem?.invoice_no"></span>
                    </div>
                </div>
                <button type="button" @click="modals.payment = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <div class="p-4 space-y-3.5 text-xs">
                <!-- Info Summary -->
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <span class="text-[10.5px] text-slate-500 block">{{ __('Reseller') }}:</span>
                        <span class="font-semibold text-slate-800" x-text="paymentItem?.reseller_name"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10.5px] text-slate-500 block">{{ __('Due Amount') }}:</span>
                        <span class="font-bold text-rose-600 font-mono" x-text="formatCurrency(paymentItem?.due_amount)"></span>
                    </div>
                </div>

                <!-- Payment Amount -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Collected Amount') }} ({{ $currencySymbol ?? '৳' }}) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" 
                           step="0.01" 
                           x-model="paymentForm.amount" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold text-slate-800 focus:bg-white focus:border-cyan-500 outline-hidden transition shadow-2xs" />
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="paymentForm.payment_method" 
                            class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 outline-hidden transition font-normal shadow-2xs">
                        <option value="CASH">{{ __('Cash Collection') }}</option>
                        <option value="WALLET_DEDUCT">{{ __('Deduct from Reseller Wallet') }}</option>
                        <option value="BANK">{{ __('Bank Transfer / Deposit') }}</option>
                        <option value="BKASH">{{ __('bKash') }}</option>
                        <option value="NAGAD">{{ __('Nagad') }}</option>
                    </select>
                </div>

                <!-- Remarks -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes / Trx ID') }}</label>
                    <input type="text" 
                           x-model="paymentForm.notes" 
                           placeholder="{{ __('e.g. Received via bKash TrxID #827182') }}" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 outline-hidden transition font-normal shadow-2xs" />
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" 
                        @click="modals.payment = false" 
                        class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="submitPayment()" 
                        :disabled="saving"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-check text-[10px]"></i>
                    <span x-text="saving ? i18n.recording : i18n.confirmPayment"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- 8. MODAL 3: Bulk Generate Monthly Invoices -->
    <div x-show="modals.bulkBill" 
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        
        <div @click.outside="modals.bulkBill = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden my-6">
            
            <!-- Soft Natural Header -->
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Generate Monthly Invoices') }}</h3>
                    </div>
                </div>
                <button type="button" @click="modals.bulkBill = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <div class="p-4 space-y-3.5 text-xs">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Billing Month') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="month" 
                           x-model="bulkForm.billing_month" 
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:bg-white focus:border-cyan-500 outline-hidden transition shadow-2xs" />
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-2">
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" 
                               x-model="bulkForm.auto_deduct_wallet" 
                               class="mt-0.5 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500" />
                        <div>
                            <span class="font-semibold text-slate-800 block text-xs">{{ __('Auto-deduct from Reseller Wallet') }}</span>
                            <span class="text-[10.5px] text-slate-500 leading-normal block">{{ __('If checked and the reseller has sufficient balance, invoice will be marked as PAID immediately.') }}</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" 
                        @click="modals.bulkBill = false" 
                        class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="submitBulkBill()" 
                        :disabled="saving"
                        class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-wand-magic-sparkles text-[10px]"></i>
                    <span x-text="saving ? i18n.generating : i18n.generateInvoices"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- 9. MODAL 4: Edit Invoice -->
    <div x-show="modals.edit"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
         style="display: none;">
        <div @click.outside="modals.edit = false"
             class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs">
                        <i class="fas fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-800">{{ __('Edit Invoice') }}</h3>
                        <p class="text-[10px] text-slate-500 font-mono" x-text="editForm.invoice_no + ' • ' + editForm.reseller_name"></p>
                    </div>
                </div>
                <button type="button" @click="modals.edit = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <template x-if="editForm.type === 'PANEL_SOFTWARE_FEE'">
                    <div class="space-y-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Software & Hosting Charge') }}</label>
                            <input type="number" step="0.01" min="0" x-model.number="editForm.software_hosting_charge" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('SMS Charge') }}</label>
                                <input type="number" step="0.01" min="0" x-model.number="editForm.sms_charge" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Service Charge') }}</label>
                                <input type="number" step="0.01" min="0" x-model.number="editForm.service_charge" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                            </div>
                        </div>
                    </div>
                </template>
                <template x-if="editForm.type !== 'PANEL_SOFTWARE_FEE'">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Subtotal / Base Amount') }}</label>
                        <input type="number" step="0.01" min="0" x-model.number="editForm.subtotal" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                    </div>
                </template>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Discount') }}</label>
                        <input type="number" step="0.01" min="0" x-model.number="editForm.discount" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('VAT / Tax') }}</label>
                        <input type="number" step="0.01" min="0" x-model.number="editForm.vat_tax" class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Due Date') }}</label>
                        <input type="date" x-model="editForm.due_date" class="w-full h-[34px] px-2 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                    <textarea rows="2" x-model="editForm.notes" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 outline-none text-xs"></textarea>
                </div>
                <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                    <span class="text-[11px] font-semibold text-slate-600">{{ __('Total Payable') }}</span>
                    <span class="text-xs font-bold font-mono text-slate-900" x-text="formatMoney(Math.max(0, (editForm.type === 'PANEL_SOFTWARE_FEE' ? ((Number(editForm.software_hosting_charge)||0) + (Number(editForm.sms_charge)||0) + (Number(editForm.service_charge)||0)) : (Number(editForm.subtotal)||0)) - (Number(editForm.discount)||0) + (Number(editForm.vat_tax)||0)))"></span>
                </div>
            </div>
            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="modals.edit = false" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-medium cursor-pointer">{{ __('Cancel') }}</button>
                <button type="button" @click="submitEdit()" :disabled="saving" class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-check text-[10px]"></i>
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function resellerInvoicesManager() {
        return {
            currencySymbol: @json($currencySymbol ?? '৳'),
            currencyPosition: @json($currencyPosition ?? 'left'),
            activeMenu: null,
            menuPos: { top: '0px', bottom: 'auto', right: '10px', left: 'auto' },
            saving: false,
            toast: { show: false, message: '', type: 'success' },
            modals: {
                receipt: false,
                payment: false,
                bulkBill: false,
                edit: false
            },
            editForm: {
                id: null,
                type: 'PANEL_SOFTWARE_FEE',
                invoice_no: '',
                reseller_name: '',
                software_hosting_charge: 0,
                sms_charge: 0,
                service_charge: 0,
                subtotal: 0,
                discount: 0,
                vat_tax: 0,
                due_date: '',
                notes: ''
            },
            receiptItem: null,
            paymentItem: null,
            paymentForm: {
                invoice_id: null,
                amount: 0,
                payment_method: 'CASH',
                notes: ''
            },
            bulkForm: {
                billing_month: new Date().toISOString().slice(0, 7),
                auto_deduct_wallet: true
            },
            i18n: {
                codeLabel: @json(__('Code: :code')),
                paidOn: @json(__('Paid on: :date')),
                statusUnpaid: @json(__('Status: Unpaid')),
                statusPaidLabel: @json(__('Paid')),
                statusPartialLabel: @json(__('Partial')),
                statusCancelledLabel: @json(__('Cancelled')),
                statusUnpaidLabel: @json(__('Unpaid')),
                recording: @json(__('Recording...')),
                confirmPayment: @json(__('Confirm Payment')),
                generating: @json(__('Generating...')),
                generateInvoices: @json(__('Generate Invoices')),
                enterValidAmount: @json(__('Please enter a valid payment amount.')),
                paymentRecordedSuccess: @json(__('Payment recorded successfully!')),
                paymentCollectionFailed: @json(__('Payment collection failed.')),
                errorProcessingPayment: @json(__('Error processing payment')),
                invoicesGeneratedSuccess: @json(__('Invoices generated successfully!')),
                failedGenerateInvoices: @json(__('Failed to generate invoices.')),
                errorGeneratingInvoices: @json(__('Error generating bulk invoices')),
                deleteInvoiceTitle: @json(__('Delete Invoice?')),
                deleteInvoiceConfirmText: @json(__('Are you sure you want to delete Invoice :invoice?')),
                deleteInvoiceWarning: @json(__('This financial record will be permanently deleted.')),
                yesDelete: @json(__('Yes, Delete')),
                cancel: @json(__('Cancel')),
                invoiceDeletedSuccess: @json(__('Invoice deleted successfully.')),
                deleteFailed: @json(__('Delete failed.')),
                errorDeletingInvoice: @json(__('Error deleting invoice'))
            },

            init() {
                const flashSuccess = @json(session('success'));
                const flashError = @json(session('error'));
                if (flashSuccess) {
                    this.showToast(flashSuccess, 'success');
                } else if (flashError) {
                    this.showToast(flashError, 'error');
                }
            },

            formatCurrency(amount) {
                const val = Number(amount || 0);
                const formatted = val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                return this.currencyPosition === 'right'
                    ? `${formatted} ${this.currencySymbol}`
                    : `${this.currencySymbol} ${formatted}`;
            },

            statusLabel(status) {
                if (status === 'PAID') return this.i18n.statusPaidLabel;
                if (status === 'PARTIAL') return this.i18n.statusPartialLabel;
                if (status === 'CANCELLED') return this.i18n.statusCancelledLabel;
                if (status === 'UNPAID') return this.i18n.statusUnpaidLabel;
                return status || '--';
            },

            showToast(message, type = 'success') {
                this.toast.message = message;
                this.toast.type = type;
                this.toast.show = true;
                setTimeout(() => { this.toast.show = false; }, 3500);
            },

            toggleMenu(item, event) {
                if (this.activeMenu?.id === item.id) {
                    this.activeMenu = null;
                    return;
                }
                this.activeMenu = item;
                const rect = event.currentTarget.getBoundingClientRect();
                const dropdownHeight = 180;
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

            openReceiptModal(item) {
                this.receiptItem = item;
                this.modals.receipt = true;
            },

            openPaymentModal(item) {
                this.paymentItem = item;
                this.paymentForm = {
                    invoice_id: item.id,
                    amount: item.due_amount,
                    payment_method: 'CASH',
                    notes: ''
                };
                this.modals.payment = true;
            },

            async submitPayment() {
                if (!this.paymentForm.amount || this.paymentForm.amount <= 0) {
                    this.showToast(this.i18n.enterValidAmount, 'error');
                    return;
                }
                this.saving = true;
                try {
                    const res = await fetch(`/admin/resellers/invoices/${this.paymentForm.invoice_id}/pay`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.paymentForm)
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || this.i18n.paymentRecordedSuccess, 'success');
                        this.modals.payment = false;
                        setTimeout(() => window.location.reload(), 600);
                    } else {
                        this.showToast(data.message || this.i18n.paymentCollectionFailed, 'error');
                    }
                } catch (e) {
                    this.showToast(this.i18n.errorProcessingPayment, 'error');
                } finally {
                    this.saving = false;
                }
            },

            openEditModal(item) {
                this.editForm = {
                    id: item.id,
                    type: item.type || 'PANEL_SOFTWARE_FEE',
                    invoice_no: item.invoice_no,
                    reseller_name: item.reseller?.name || '',
                    software_hosting_charge: parseFloat(item.software_hosting_charge ?? item.amount ?? 0),
                    sms_charge: parseFloat(item.sms_charge ?? 0),
                    service_charge: parseFloat(item.service_charge ?? 0),
                    subtotal: parseFloat(item.subtotal ?? item.amount ?? 0),
                    discount: parseFloat(item.discount ?? 0),
                    vat_tax: parseFloat(item.vat_tax ?? 0),
                    due_date: item.due_date ? String(item.due_date).slice(0, 10) : '',
                    notes: item.notes || ''
                };
                this.modals.edit = true;
            },

            async submitEdit() {
                if (this.saving || !this.editForm.id) return;
                this.saving = true;
                try {
                    const res = await fetch(`/admin/resellers/invoices/${this.editForm.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({
                            software_hosting_charge: this.editForm.software_hosting_charge,
                            sms_charge: this.editForm.sms_charge,
                            service_charge: this.editForm.service_charge,
                            subtotal: this.editForm.subtotal,
                            discount: this.editForm.discount,
                            vat_tax: this.editForm.vat_tax,
                            due_date: this.editForm.due_date || null,
                            notes: this.editForm.notes
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Update failed');
                    this.modals.edit = false;
                    this.showToast(data.message || 'Invoice updated.', 'success');
                    setTimeout(() => window.location.reload(), 600);
                } catch (e) {
                    this.showToast(e.message || 'Failed to update invoice.', 'error');
                } finally {
                    this.saving = false;
                }
            },

            openBulkBillModal() {
                this.bulkForm = {
                    billing_month: new Date().toISOString().slice(0, 7),
                    auto_deduct_wallet: true
                };
                this.modals.bulkBill = true;
            },

            async submitBulkBill() {
                this.saving = true;
                try {
                    const res = await fetch("{{ route('tenant.resellers.subscriptions.generate-bills') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.bulkForm)
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || this.i18n.invoicesGeneratedSuccess, 'success');
                        this.modals.bulkBill = false;
                        setTimeout(() => window.location.reload(), 600);
                    } else {
                        this.showToast(data.message || this.i18n.failedGenerateInvoices, 'error');
                    }
                } catch (e) {
                    this.showToast(this.i18n.errorGeneratingInvoices, 'error');
                } finally {
                    this.saving = false;
                }
            },

            deleteInvoice(id, invoiceNo) {
                const safeInvoiceNo = String(invoiceNo ?? '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[m]));

                if (typeof Swal !== 'undefined') {
                    const confirmQuestion = this.i18n.deleteInvoiceConfirmText.replace(
                        ':invoice',
                        `<strong class="text-slate-900 font-semibold">${safeInvoiceNo}</strong>`
                    );
                    Swal.fire({
                        title: this.i18n.deleteInvoiceTitle,
                        html: `<div class="text-xs text-slate-600 mt-1">${confirmQuestion}<br><span class="text-[11px] text-rose-500 mt-1 block">${this.i18n.deleteInvoiceWarning}</span></div>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: `<i class="far fa-trash-alt mr-1"></i> ${this.i18n.yesDelete}`,
                        cancelButtonText: this.i18n.cancel,
                        reverseButtons: true,
                        customClass: {
                            popup: 'rounded-2xl shadow-xl border border-slate-200 p-5',
                            confirmButton: 'px-4 py-2 rounded-xl text-xs font-semibold shadow-xs',
                            cancelButton: 'px-4 py-2 rounded-xl text-xs font-semibold'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.executeDelete(id);
                        }
                    });
                } else if (confirm(this.i18n.deleteInvoiceConfirmText.replace(':invoice', String(invoiceNo ?? '')))) {
                    this.executeDelete(id);
                }
            },

            async executeDelete(id) {
                try {
                    const res = await fetch(`/admin/resellers/invoices/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || this.i18n.invoiceDeletedSuccess, 'success');
                        setTimeout(() => window.location.reload(), 500);
                    } else {
                        this.showToast(data.message || this.i18n.deleteFailed, 'error');
                    }
                } catch (e) {
                    this.showToast(this.i18n.errorDeletingInvoice, 'error');
                }
            }
        };
    }
</script>
@endpush
