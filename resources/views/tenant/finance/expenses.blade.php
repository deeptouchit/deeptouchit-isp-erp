@extends('tenant.layouts.app')

@section('title', __('Income & Expense Accounts') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden !important;
        }
        #printableVoucherArea, #printableVoucherArea * {
            visibility: visible !important;
        }
        #printableVoucherArea {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            padding: 20px !important;
            background: #ffffff !important;
            color: #000000 !important;
            box-shadow: none !important;
            border: none !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="expenseAccountsManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. Top Header Bar (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 border border-cyan-200 text-cyan-700 flex items-center justify-center font-bold text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-money-bill-transfer"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Income & Expenses') }}</h1>
        </div>

        @php
            $expAuth = auth()->user();
            $expCanCreate = $expAuth && $expAuth->hasPermission('billing.expenses_create');
            $expCanEdit = $expAuth && $expAuth->hasPermission('billing.expenses_edit');
            $expCanManage = $expAuth && $expAuth->hasPermission('billing.expenses_manage');
            $expCanCategories = $expAuth && $expAuth->hasPermission('billing.expenses_categories');
            $expCanDelete = $expAuth && $expAuth->hasPermission('billing.expenses_delete');
            $expCanExport = $expAuth && $expAuth->hasPermission('billing.export');
            $expBtnCount = ($expCanCreate ? 2 : 0) + ($expCanCategories ? 1 : 0) + ($expCanExport ? 1 : 0);
            $expGridClass = $expBtnCount >= 3 ? 'grid-cols-2 sm:flex' : ($expBtnCount === 2 ? 'grid-cols-2 sm:flex' : 'grid-cols-1 sm:flex');
        @endphp
        @if($expBtnCount > 0)
            <div class="grid {{ $expGridClass }} sm:items-center gap-1.5 sm:gap-2">
                @if($expCanCreate)
                <button type="button" @click="openVoucherModal('EXPENSE')" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 flex sm:inline-flex items-center justify-center gap-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition whitespace-nowrap cursor-pointer">
                    <i class="fas fa-minus-circle text-[11px]"></i>
                    <span class="truncate">{{ __('Record Expense') }}</span>
                </button>

                <button type="button" @click="openVoucherModal('INCOME')" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 flex sm:inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plus-circle text-[11px]"></i>
                    <span class="truncate">{{ __('Record Income') }}</span>
                </button>
                @endif

                @if($expCanCategories)
                <button type="button" @click="showCategoryModal = true" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 flex sm:inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-lg text-[11px] sm:text-xs font-semibold shadow-2xs transition whitespace-nowrap cursor-pointer">
                    <i class="fas fa-folder-tree text-indigo-600 text-[11px]"></i>
                    <span class="truncate">{{ __('Manage Categories') }}</span>
                </button>
                @endif

                @if($expCanExport)
                <a href="{{ route($expenseRoute . '.export', request()->all()) }}" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 flex sm:inline-flex items-center justify-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-[11px] sm:text-xs font-semibold shadow-2xs transition whitespace-nowrap">
                    <i class="fas fa-file-excel text-emerald-600 text-[11px]"></i>
                    <span class="truncate">{{ __('Export CSV') }}</span>
                </a>
                @endif
            </div>
        @endif
    </div>

    {{-- 2. KPI Summary Strip (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Expenses --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Expenses') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block truncate">@currency($totalExpenses)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-arrow-trend-down"></i>
            </div>
        </div>

        {{-- Card 2: Customer Collections --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Customer Collections') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">@currency($customerCollections)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        {{-- Card 3: Wholesale & Direct --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __($resellerPortal ? 'Direct Income' : 'Wholesale & Direct') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-800 leading-tight block truncate">@currency($wholesaleAndDirect)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 border border-cyan-100 text-cyan-700 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
        </div>

        {{-- Card 4: Gross Total Income --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Gross Total Income') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">@currency($grossTotalIncome)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-arrow-trend-up"></i>
            </div>
        </div>

        {{-- Card 5: Real Net Cash Flow --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Real Net Cash Flow') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $realNetCashFlow >= 0 ? 'text-teal-700' : 'text-rose-700' }} leading-tight block truncate">
                    @currency($realNetCashFlow)
                </span>
            </div>
            <div class="w-6 h-6 rounded-md {{ $realNetCashFlow >= 0 ? 'bg-teal-50 border-teal-100 text-teal-600' : 'bg-rose-50 border-rose-100 text-rose-600' }} border flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-scale-balanced"></i>
            </div>
        </div>

        {{-- Card 6: Chart Categories --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Account Heads') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">{{ number_format($categoriesCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 border border-purple-100 text-purple-600 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-folder-tree"></i>
            </div>
        </div>
    </div>

    {{-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System - AGENTS.md Rule 5) --}}
    @php
        $defMonth = \Carbon\Carbon::now()->format('m');
        $defYear = \Carbon\Carbon::now()->format('Y');
        $curMonth = $selectedMonthNum ?? request('month', $defMonth);
        $curYear = $selectedYear ?? request('year', $defYear);
        $activeMoreCount = (!empty(request('reseller_id')) && request('reseller_id') !== 'all' ? 1 : 0)
            + (!empty(request('method')) && request('method') !== 'all' ? 1 : 0)
            + (!empty(request('status')) && request('status') !== 'all' ? 1 : 0)
            + (request()->has('month') && $curMonth !== $defMonth ? 1 : 0)
            + (request()->has('year') && $curYear !== $defYear ? 1 : 0)
            + (request('date_from') ? 1 : 0)
            + (request('date_to') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.finance.expenses')"
        :reset-url="route('tenant.finance.expenses')"
        form-id="expenses-filter-form"
        :show-more-button="true"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search voucher, title, category...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="type" aria-label="{{ __('Filter by Type') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                <option value="all">{{ __('All Transactions') }}</option>
                <option value="INCOME" {{ request('type') === 'INCOME' ? 'selected' : '' }}>{{ __('Income') }}</option>
                <option value="DIRECT_INCOME" {{ request('type') === 'DIRECT_INCOME' ? 'selected' : '' }}>{{ __('Direct Income') }}</option>
                <option value="EXPENSE" {{ request('type') === 'EXPENSE' ? 'selected' : '' }}>{{ __('Expense') }}</option>
                <option value="CUSTOMER_COLLECTION" {{ request('type') === 'CUSTOMER_COLLECTION' ? 'selected' : '' }}>{{ __('Customer Collection') }}</option>
                <option value="WHOLESALE" {{ request('type') === 'WHOLESALE' ? 'selected' : '' }}>{{ __('Wholesale') }}</option>
                <option value="UPSTREAM_PAYMENT" {{ request('type') === 'UPSTREAM_PAYMENT' ? 'selected' : '' }}>{{ __('Upstream Payment') }}</option>
                <option value="STAFF_SALARY" {{ request('type') === 'STAFF_SALARY' ? 'selected' : '' }}>{{ __('Staff Salary') }}</option>
                <option value="STAFF_ADVANCE" {{ request('type') === 'STAFF_ADVANCE' ? 'selected' : '' }}>{{ __('Staff Advance') }}</option>
            </select>
            @php $catFilterList = $filterCategories ?? $allCategories ?? collect(); @endphp
            @if($catFilterList->count() > 0)
                @php
                    $reqType = strtoupper((string) request('type', 'all'));
                    $incomeCats = $catFilterList->filter(fn ($c) => strtoupper((string) $c->type) === 'INCOME');
                    $expenseCats = $catFilterList->filter(fn ($c) => strtoupper((string) $c->type) === 'EXPENSE');
                @endphp
                <select name="category_id" aria-label="{{ __('Filter by Category') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                    <option value="all">{{ __('All Categories') }}</option>
                    @if(in_array($reqType, ['INCOME', 'DIRECT_INCOME'], true))
                        @foreach($incomeCats as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ __($cat->name) }}</option>
                        @endforeach
                    @elseif($reqType === 'EXPENSE')
                        @foreach($expenseCats as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ __($cat->name) }}</option>
                        @endforeach
                    @else
                        @if($incomeCats->count() > 0)
                            <optgroup label="{{ __('Income Categories') }}">
                                @foreach($incomeCats as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ __($cat->name) }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($expenseCats->count() > 0)
                            <optgroup label="{{ __('Expense Categories') }}">
                                @foreach($expenseCats as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ __($cat->name) }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endif
                </select>
            @endif
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                <option value="250" {{ request('per_page', 20) == 250 ? 'selected' : '' }}>250 / {{ __('page') }}</option>
                <option value="500" {{ request('per_page', 20) == 500 ? 'selected' : '' }}>500 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if(!auth()->user()?->isResellerUser() && auth()->user()?->reseller_id === null)
            <select name="reseller_id" aria-label="{{ __('Filter by Reseller / Source') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-44">
                <option value="all">{{ __('All Sources') }}</option>
                <option value="direct" {{ request('reseller_id') === 'direct' ? 'selected' : '' }}>{{ __('ISP Direct') }}</option>
                @foreach(($allResellers ?? []) as $res)
                    <option value="{{ $res->id }}" {{ (string) request('reseller_id') === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                @endforeach
            </select>
            @endif
            <select name="method" aria-label="{{ __('Payment Method') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="all">{{ __('All Methods') }}</option>
                <option value="CASH" {{ strtoupper((string) request('method', 'all')) === 'CASH' ? 'selected' : '' }}>{{ __('Cash') }}</option>
                <option value="BKASH" {{ strtoupper((string) request('method', 'all')) === 'BKASH' ? 'selected' : '' }}>{{ __('bKash') }}</option>
                <option value="NAGAD" {{ strtoupper((string) request('method', 'all')) === 'NAGAD' ? 'selected' : '' }}>{{ __('Nagad') }}</option>
                <option value="BANK_TRANSFER" {{ in_array(strtoupper((string) request('method', 'all')), ['BANK', 'BANK_TRANSFER'], true) ? 'selected' : '' }}>{{ __('Bank / Transfer') }}</option>
                <option value="CARD" {{ strtoupper((string) request('method', 'all')) === 'CARD' ? 'selected' : '' }}>{{ __('Card') }}</option>
                <option value="CHEQUE" {{ strtoupper((string) request('method', 'all')) === 'CHEQUE' ? 'selected' : '' }}>{{ __('Cheque') }}</option>
                <option value="PETTY_CASH" {{ strtoupper((string) request('method', 'all')) === 'PETTY_CASH' ? 'selected' : '' }}>{{ __('Petty Cash') }}</option>
                <option value="ONLINE" {{ strtoupper((string) request('method', 'all')) === 'ONLINE' ? 'selected' : '' }}>{{ __('Online PGW') }}</option>
                <option value="OTHER" {{ strtoupper((string) request('method', 'all')) === 'OTHER' ? 'selected' : '' }}>{{ __('Other') }}</option>
            </select>
            <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="all">{{ __('All Statuses') }}</option>
                <option value="PAID" {{ strtoupper((string) request('status', 'all')) === 'PAID' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                <option value="PARTIAL" {{ strtoupper((string) request('status', 'all')) === 'PARTIAL' ? 'selected' : '' }}>{{ __('Partial') }}</option>
                <option value="APPROVED" {{ strtoupper((string) request('status', 'all')) === 'APPROVED' ? 'selected' : '' }}>{{ __('Approved') }}</option>
                <option value="PENDING" {{ strtoupper((string) request('status', 'all')) === 'PENDING' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                <option value="REJECTED" {{ strtoupper((string) request('status', 'all')) === 'REJECTED' ? 'selected' : '' }}>{{ __('Rejected') }}</option>
                <option value="CANCELLED" {{ strtoupper((string) request('status', 'all')) === 'CANCELLED' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
            </select>
            <select name="month" aria-label="{{ __('Filter by Month') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="all" {{ (string) $curMonth === 'all' ? 'selected' : '' }}>{{ __('All Months') }}</option>
                @for($m = 1; $m <= 12; $m++)
                    @php $mVal = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                    <option value="{{ $mVal }}" {{ (string) $curMonth === $mVal ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select name="year" aria-label="{{ __('Filter by Year') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-28">
                <option value="all" {{ (string) $curYear === 'all' ? 'selected' : '' }}>{{ __('All Years') }}</option>
                @foreach(($availableYears ?? range((int) date('Y'), max(2022, (int) date('Y') - 5))) as $yr)
                    <option value="{{ $yr }}" {{ (string) $curYear === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}" value="{{ request('date_from') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
            <input type="date" name="date_to" aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}" value="{{ request('date_to') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. Master Compact Table (<table class="saas-table"> - AGENTS.md Rule 2.D) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="w-40 text-center font-semibold">{{ __('ENTRY DATE') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('EXPENSE DATE') }}</th>
                        <th class="w-44 text-center font-semibold">{{ __('ACCOUNT HEAD') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('TYPE') }}</th>
                        <th class="text-center font-semibold">{{ __('DESCRIPTION / PARTICULARS') }}</th>
                        <th class="w-32 text-center font-semibold">{{ __('AMOUNT') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('STATUS') }}</th>
                        <th class="no-sort w-12 text-center font-semibold">{{ __('ACTION') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $index => $v)
                        <tr>
                            {{-- Row index --}}
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $vouchers->firstItem() + $index }}</td>

                            {{-- Created At (Date & Time) --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="viewVoucher({{ $v->raw_id ?? $v->id }}, '{{ $v->source ?? 'voucher' }}')" class="font-mono text-[11px] font-semibold {{ $v->type === 'INCOME' ? 'text-emerald-700 hover:text-emerald-600' : 'text-rose-700 hover:text-rose-600' }} hover:underline cursor-pointer">
                                    {{ $v->created_at_formatted ?? ($v->original?->created_at?->format('d M Y, h:i A') ?? $v->transaction_date ?? '—') }}
                                </button>
                            </td>

                            {{-- Transaction / Expense Date --}}
                            <td class="text-center font-mono text-[11px] text-slate-700 whitespace-nowrap">
                                {{ $v->transaction_date ? \Carbon\Carbon::parse($v->transaction_date)->format('d M Y') : '—' }}
                            </td>

                            {{-- Account Head / Category --}}
                            <td class="text-left whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ __($v->category_name ?? ($v->category?->name ?? 'General Head')) }}</span>
                            </td>

                            {{-- Type Badge --}}
                            <td class="text-center whitespace-nowrap">
                                @if($v->type === 'INCOME')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-arrow-down text-[8px]"></i>
                                        <span>{{ __('Income') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-arrow-up text-[8px]"></i>
                                        <span>{{ __('Expense') }}</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Description / Title --}}
                            <td class="text-left truncate max-w-xs whitespace-nowrap" title="{{ $v->title }}">
                                <span class="text-slate-900 font-medium">{{ $v->title }}</span>
                            </td>

                            {{-- Amount (Color-coded by type) --}}
                            <td class="text-right font-mono font-bold whitespace-nowrap {{ $v->type === 'INCOME' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $v->type === 'INCOME' ? '+' : '-' }}@currency($v->amount)
                            </td>

                            {{-- Status Badge --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border {{ $v->status_badge['class'] }}">
                                    <i class="fas {{ $v->status_badge['icon'] }} text-[9px]"></i>
                                    <span>{{ $v->status_badge['label'] }}</span>
                                </span>
                            </td>

                            {{-- Action 3-Dot Button --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click.stop="toggleMenu({{ json_encode($v) }}, $event)" 
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-700 inline-flex items-center justify-center transition cursor-pointer">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-10 text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto text-lg shadow-2xs">
                                        <i class="fas fa-money-bill-transfer text-slate-400"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <h3 class="text-xs font-semibold text-slate-700">{{ __('No Vouchers Found') }}</h3>
                                        <p class="text-[11px] text-slate-400 font-normal">{{ __('No income or expense vouchers found for the selected criteria.') }}</p>
                                    </div>
                                    @if($expCanCreate)
                                    <div class="pt-1 flex items-center justify-center gap-2">
                                        <button type="button" @click="openVoucherModal('EXPENSE')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-xs transition cursor-pointer">
                                            <i class="fas fa-minus-circle text-[10px]"></i>
                                            <span>{{ __('Record Expense') }}</span>
                                        </button>
                                        <button type="button" @click="openVoucherModal('INCOME')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition cursor-pointer">
                                            <i class="fas fa-plus-circle text-[10px]"></i>
                                            <span>{{ __('Record Income') }}</span>
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table Pagination --}}
        @if($vouchers->hasPages())
            <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/60 flex items-center justify-between">
                <div class="text-[11px] text-slate-500">
                    {{ __('Showing :from to :to of :total vouchers', ['from' => $vouchers->firstItem() ?? 0, 'to' => $vouchers->lastItem() ?? 0, 'total' => $vouchers->total()]) }}
                </div>
                <div>
                    {{ $vouchers->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. Floating Action Dropdown Menu (Strict AGENTS.md Implementation) --}}
    <div x-show="activeMenu !== null" 
         x-cloak 
         @click.outside="activeMenu = null"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         class="fixed z-50 w-52 bg-white rounded-xl shadow-xl border border-slate-200 py-1 divide-y divide-slate-100 text-xs transition duration-100">
        
        {{-- Group 1: Diagnostics & Print --}}
        <div class="py-1">
            <button type="button" @click="viewVoucher(activeMenu.raw_id || activeMenu.id, activeMenu.source || 'voucher'); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-print w-3.5 text-cyan-600 text-[11px]"></i>
                <span x-text="activeMenu.source === 'customer_payment' ? i18n.view_print_money_receipt : (activeMenu.source === 'wholesale' ? i18n.view_print_wholesale_invoice : i18n.view_print_voucher)"></span>
            </button>
            <button type="button" @click="copyVoucherNo(activeMenu.voucher_no); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 transition cursor-pointer">
                <i class="fas fa-copy w-3.5 text-slate-500 text-[11px]"></i>
                <span>{{ __('Copy Ref / Voucher #') }}</span>
            </button>
        </div>

        @if($expCanEdit || $expCanManage || $expCanDelete)
        {{-- Group 2: Management & Approval (For manual vouchers only) --}}
        <template x-if="activeMenu && (activeMenu.is_voucher || activeMenu.source === 'voucher')">
            <div class="py-1 border-t border-slate-100">
                @if($expCanEdit)
                <button type="button" @click="editVoucher(activeMenu); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-amber-50 flex items-center gap-2 text-amber-700 transition cursor-pointer">
                    <i class="fas fa-pen-to-square w-3.5 text-amber-600 text-[11px]"></i>
                    <span>{{ __('Edit Voucher') }}</span>
                </button>
                @endif

                @if($expCanManage)
                <template x-if="activeMenu.status === 'PENDING'">
                    <div>
                        <button type="button" @click="approveVoucher(activeMenu.raw_id || activeMenu.id); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-emerald-50 flex items-center gap-2 text-emerald-700 font-semibold transition cursor-pointer">
                            <i class="fas fa-check w-3.5 text-emerald-600 text-[11px]"></i>
                            <span>{{ __('Approve Voucher') }}</span>
                        </button>
                        <button type="button" @click="rejectVoucher(activeMenu.raw_id || activeMenu.id); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-rose-50 flex items-center gap-2 text-rose-600 transition cursor-pointer">
                            <i class="fas fa-ban w-3.5 text-rose-500 text-[11px]"></i>
                            <span>{{ __('Reject Voucher') }}</span>
                        </button>
                    </div>
                </template>
                @endif

                @if($expCanDelete)
                <button type="button" @click="deleteVoucher(activeMenu.raw_id || activeMenu.id); activeMenu = null;" class="w-full px-3 py-1.5 text-left hover:bg-rose-50 flex items-center gap-2 text-rose-600 transition cursor-pointer">
                    <i class="fas fa-trash-can w-3.5 text-rose-500 text-[11px]"></i>
                    <span>{{ __('Delete Voucher') }}</span>
                </button>
                @endif
            </div>
        </template>
        @endif
    </div>

    {{-- MODAL 1: Record Expense / Income Voucher Modal --}}
    <div x-show="showVoucherModal" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.outside="showVoucherModal = false" class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs flex-shrink-0"
                         :class="voucherForm.type === 'INCOME' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100'">
                        <i :class="voucherForm.type === 'INCOME' ? 'fas fa-arrow-down-left' : 'fas fa-arrow-up-right'"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="editingVoucherId ? (voucherForm.type === 'INCOME' ? i18n.edit_income_voucher : i18n.edit_expense_voucher) : (voucherForm.type === 'INCOME' ? i18n.record_income_voucher : i18n.record_expense_voucher)"></h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Post verified cash/bank transaction into company accounts') }}</p>
                    </div>
                </div>
                <button type="button" @click="showVoucherModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form @submit.prevent="submitVoucher()" novalidate>
                <div class="p-4 space-y-3.5 text-xs">
                    {{-- Type Selector Tabs --}}
                    <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-lg">
                        <button type="button" @click="voucherForm.type = 'EXPENSE'" 
                                class="py-1 text-center rounded-md font-bold text-xs transition cursor-pointer"
                                :class="voucherForm.type === 'EXPENSE' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600 hover:text-slate-800'">
                            <i class="fas fa-minus-circle mr-1"></i> {{ __('Expense (Debit)') }}
                        </button>
                        <button type="button" @click="voucherForm.type = 'INCOME'" 
                                class="py-1 text-center rounded-md font-bold text-xs transition cursor-pointer"
                                :class="voucherForm.type === 'INCOME' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-800'">
                            <i class="fas fa-plus-circle mr-1"></i> {{ __('Direct Income (Credit)') }}
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Category / Account Head (Searchable Select) --}}
                        <div class="relative" @click.outside="catDropdownOpen = false">
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Account Head') }} <span class="text-rose-500">*</span></label>
                            <button type="button"
                                    data-field="category_id"
                                    @click="catDropdownOpen = !catDropdownOpen; if(catDropdownOpen) { $nextTick(() => $refs.catSearchInput?.focus()); }"
                                    :class="voucherErrors.category_id ? 'border-rose-500' : 'border-slate-200'"
                                    class="w-full h-[32px] bg-slate-50 border rounded-lg text-xs px-3 flex items-center justify-between gap-2 text-left focus:bg-white focus:border-cyan-500 focus:outline-none transition cursor-pointer">
                                <span class="truncate" :class="voucherForm.category_id ? 'text-slate-800 font-medium' : 'text-slate-400'" x-text="selectedCategoryLabel || @js(__('Select Account Head'))"></span>
                                <i class="fas fa-chevron-down text-[10px] text-slate-400 flex-shrink-0"></i>
                            </button>
                            <div x-show="catDropdownOpen" x-cloak class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-xl z-50 overflow-hidden">
                                <div class="p-1.5 border-b border-slate-100 bg-slate-50">
                                    <input type="text"
                                           x-ref="catSearchInput"
                                           x-model="catDropdownSearch"
                                           @keydown.escape.prevent="catDropdownOpen = false"
                                           placeholder="{{ __('Search account head...') }}"
                                           class="w-full h-[30px] bg-white border border-slate-200 rounded-md px-2.5 text-xs focus:border-cyan-500 focus:outline-none">
                                </div>
                                <div class="max-h-48 overflow-y-auto divide-y divide-slate-50">
                                    <template x-for="cat in searchableCategories" :key="cat.id">
                                        <button type="button"
                                                @click="voucherForm.category_id = String(cat.id); catDropdownOpen = false; catDropdownSearch = ''; clearVoucherError('category_id')"
                                                :class="String(voucherForm.category_id) === String(cat.id) ? 'bg-cyan-50 text-cyan-800 font-semibold' : 'text-slate-700 hover:bg-slate-50'"
                                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                                            <span class="truncate" x-text="cat.label || cat.name"></span>
                                            <i x-show="String(voucherForm.category_id) === String(cat.id)" class="fas fa-check text-[10px] text-cyan-600"></i>
                                        </button>
                                    </template>
                                    <div x-show="searchableCategories.length === 0" class="px-3 py-3 text-center text-[11px] text-slate-400">
                                        {{ __('No matching account head found.') }}
                                    </div>
                                </div>
                            </div>
                            <p x-show="voucherErrors.category_id" x-text="voucherErrors.category_id" class="mt-1 text-[11px] text-rose-600"></p>
                        </div>

                        {{-- Amount --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0.01" x-model="voucherForm.amount" @input="clearVoucherError('amount')" data-field="amount" :class="voucherErrors.amount ? 'border-rose-500' : 'border-slate-200'" required class="w-full bg-slate-50 border rounded-lg text-xs px-3 py-1.5 font-mono font-bold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                            <p x-show="voucherErrors.amount" x-text="voucherErrors.amount" class="mt-1 text-[11px] text-rose-600"></p>
                        </div>
                    </div>

                    {{-- Title / Particulars --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Description / Particulars') }} <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="voucherForm.title" @input="clearVoucherError('title')" data-field="title" :class="voucherErrors.title ? 'border-rose-500' : 'border-slate-200'" required placeholder="{{ __('e.g. Monthly IIG bandwidth trunk payment to Summit') }}" class="w-full bg-slate-50 border rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                        <p x-show="voucherErrors.title" x-text="voucherErrors.title" class="mt-1 text-[11px] text-rose-600"></p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {{-- Payment Method --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                            <select x-model="voucherForm.payment_method" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                                <option value="CASH">{{ __('Cash in Hand') }}</option>
                                <option value="BANK">{{ __('Bank Wire / Transfer') }}</option>
                                <option value="BKASH">{{ __('bKash') }}</option>
                                <option value="NAGAD">{{ __('Nagad') }}</option>
                                <option value="CHEQUE">{{ __('Bank Cheque') }}</option>
                                <option value="PETTY_CASH">{{ __('Petty Cash') }}</option>
                            </select>
                        </div>

                        {{-- Payee / Payer --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1" x-text="voucherForm.type === 'INCOME' ? i18n.payer_received_from : i18n.payee_paid_to"></label>
                            <input type="text" x-model="voucherForm.payee_payer" placeholder="{{ __('e.g. Summit Comms / Landlord') }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                        </div>

                        {{-- Transaction Date --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                            <input type="date" x-model="voucherForm.transaction_date" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Account / Bank Name --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Account / Vault Name') }}</label>
                            <input type="text" x-model="voucherForm.account_name" placeholder="{{ __('e.g. Main Cash Vault or City Bank A/C') }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                        </div>

                        {{-- Reference / Bill No --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Reference / Cheque / Bill #') }}</label>
                            <input type="text" x-model="voucherForm.reference_no" placeholder="{{ __('e.g. MR-8942 or Cheque #004') }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition">
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Voucher Remarks / Notes') }}</label>
                        <textarea x-model="voucherForm.notes" rows="2" placeholder="{{ __('Optional audit explanation...') }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 focus:outline-none transition"></textarea>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showVoucherModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" :disabled="isSubmitting" 
                            class="text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition cursor-pointer inline-flex items-center gap-1.5"
                            :class="voucherForm.type === 'INCOME' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                        <i class="fas fa-circle-notch fa-spin" x-show="isSubmitting" style="display: none;"></i>
                        <span x-text="editingVoucherId ? (voucherForm.type === 'INCOME' ? i18n.update_income_voucher : i18n.update_expense_voucher) : (voucherForm.type === 'INCOME' ? i18n.post_income_voucher : i18n.post_expense_voucher)"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: Chart of Accounts & Categories Manager Modal --}}
    <div x-show="showCategoryModal" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.outside="showCategoryModal = false" class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-folder-tree"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Chart of Accounts Heads') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Manage structured ISP income & operating expense categories') }}</p>
                    </div>
                </div>
                <button type="button" @click="showCategoryModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-4 text-xs overflow-y-auto flex-1">
                {{-- Quick Add / Edit Category Form --}}
                <form @submit.prevent="submitNewCategory()" novalidate class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-2.5">
                    <span class="text-[11px] font-bold text-slate-800 block" x-text="editingCategoryId ? @js(__('Edit Account Head')) : @js(__('Create New Account Head'))"></span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="sm:col-span-2">
                            <input type="text" x-model="newCategoryForm.name" @input="categoryError = ''" :class="categoryError ? 'border-rose-500' : 'border-slate-200'" required placeholder="{{ __('Category Name (e.g. Bazar / Staff Bill)') }}" class="w-full bg-white border rounded-lg text-xs px-2.5 py-1.5 focus:border-cyan-500 focus:outline-none">
                            <p x-show="categoryError" x-text="categoryError" class="mt-1 text-[11px] text-rose-600"></p>
                        </div>
                        <div>
                            <select x-model="newCategoryForm.type" required class="w-full bg-white border border-slate-200 rounded-lg text-xs px-2 py-1.5 focus:border-cyan-500 focus:outline-none">
                                <option value="EXPENSE">{{ __('Expense Head') }}</option>
                                <option value="INCOME">{{ __('Income Head') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" x-show="editingCategoryId" x-cloak @click="cancelEditCategory()" class="border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[11px] px-3 py-1 rounded-md transition cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" :disabled="isSubmitting" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px] px-3 py-1 rounded-md transition cursor-pointer" x-text="editingCategoryId ? @js(__('Update Category')) : ('+ ' + @js(__('Add Account Head')))"></button>
                    </div>
                </form>

                {{-- Filter Tabs & Search --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="inline-flex p-0.5 bg-slate-100 rounded-lg border border-slate-200/70">
                        <button type="button" @click="categoryTab = 'EXPENSE'" class="px-3 py-1 rounded-md text-[11px] font-bold transition cursor-pointer" :class="categoryTab === 'EXPENSE' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600 hover:text-slate-800'">
                            {{ __('Expense') }} (<span x-text="categories.filter(c => c.type === 'EXPENSE').length"></span>)
                        </button>
                        <button type="button" @click="categoryTab = 'INCOME'" class="px-3 py-1 rounded-md text-[11px] font-bold transition cursor-pointer" :class="categoryTab === 'INCOME' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-800'">
                            {{ __('Income') }} (<span x-text="categories.filter(c => c.type === 'INCOME').length"></span>)
                        </button>
                    </div>
                    <input type="text" x-model="categorySearch" placeholder="{{ __('Search category...') }}" class="h-[30px] sm:w-48 bg-slate-50 border border-slate-200 rounded-md text-[11px] px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-none">
                </div>

                {{-- List Existing Categories --}}
                <div class="border border-slate-200 rounded-lg divide-y divide-slate-100 max-h-60 overflow-y-auto bg-white">
                    <template x-for="cat in modalCategories" :key="cat.id">
                        <div class="p-2.5 flex items-center justify-between gap-2 hover:bg-slate-50">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full flex-shrink-0" :class="cat.type === 'INCOME' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                <span class="font-semibold text-slate-800 truncate" x-text="cat.label || cat.name"></span>
                                <span class="text-[10px] font-mono text-slate-400 flex-shrink-0" x-text="'(' + (cat.code || '-') + ')'"></span>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-100 text-slate-600" x-text="(cat.tx_count || 0) + ' tx'"></span>
                                <button type="button" @click="editCategory(cat.id, cat.name, cat.type)" title="{{ __('Edit') }}" class="w-6 h-6 rounded hover:bg-slate-200 text-slate-500 hover:text-cyan-700 transition flex items-center justify-center cursor-pointer">
                                    <i class="fas fa-pen-to-square text-[11px]"></i>
                                </button>
                                <button type="button" @click="deleteCategory(cat.id)" :disabled="(cat.tx_count || 0) > 0" :title="(cat.tx_count || 0) > 0 ? @js(__('Cannot delete a category that already has transactions.')) : @js(__('Delete'))" class="w-6 h-6 rounded transition flex items-center justify-center" :class="(cat.tx_count || 0) > 0 ? 'text-slate-300 cursor-not-allowed' : 'hover:bg-rose-100 text-slate-400 hover:text-rose-700 cursor-pointer'">
                                    <i class="fas fa-trash-alt text-[11px]"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                    <div x-show="modalCategories.length === 0" class="p-4 text-center text-[11px] text-slate-400">
                        {{ __('No categories found.') }}
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end">
                <button type="button" @click="showCategoryModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 3: Official Printable Debit / Credit Voucher Modal --}}
    <div x-show="showPrintModal" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.outside="showPrintModal = false" class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0 no-print">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-print"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Official Financial Voucher') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Official signed debit / credit voucher document') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="window.print()" class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-print text-[11px]"></i>
                        <span>{{ __('Print Voucher') }}</span>
                    </button>
                    <button type="button" @click="showPrintModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </div>

            {{-- Printable Voucher Body --}}
            <div class="p-6 overflow-y-auto flex-1 bg-slate-50/30" id="printableVoucherArea">
                <template x-if="viewData">
                    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-xs space-y-6 text-slate-800">
                        {{-- Top Corporate Header --}}
                        <div class="flex justify-between items-start pb-4 border-b border-slate-200">
                            <div>
                                <h2 class="text-lg font-black text-cyan-900 tracking-tight" x-text="viewData.tenant.name"></h2>
                                <p class="text-xs text-slate-600" x-text="viewData.tenant.address"></p>
                                <p class="text-xs text-slate-600">{{ __('Phone:') }} <span x-text="viewData.tenant.phone"></span></p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-bold uppercase tracking-widest text-slate-400 block" x-text="viewData.voucher.type === 'INCOME' ? i18n.credit_receipt_voucher : i18n.debit_payment_voucher"></span>
                                <span class="text-base font-black font-mono text-cyan-800 block" x-text="viewData.voucher.voucher_no"></span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border mt-1" :class="viewData.voucher.status_badge.class">
                                    <span x-text="viewData.voucher.status_badge.label"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Voucher Details Grid --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1.5">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">{{ __('Account Head:') }}</span>
                                    <span class="font-bold text-slate-800 text-right" x-text="viewData.voucher.category_name"></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500" x-text="viewData.voucher.type === 'INCOME' ? i18n.received_from_colon : i18n.paid_to_payee_colon"></span>
                                    <span class="font-semibold text-slate-800 text-right" x-text="viewData.voucher.payee_payer"></span>
                                </div>
                                <template x-if="viewData.voucher.customer_username">
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500">{{ __('Customer ID / User:') }}</span>
                                        <span class="font-mono text-slate-800 text-right" x-text="(viewData.voucher.customer_id_code || '--') + ' (' + viewData.voucher.customer_username + ')'"></span>
                                    </div>
                                </template>
                                <template x-if="viewData.voucher.reseller_name">
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500">{{ __('Reseller Partner:') }}</span>
                                        <span class="font-semibold text-slate-800 text-right" x-text="viewData.voucher.reseller_name"></span>
                                    </div>
                                </template>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">{{ __('Payment Method:') }}</span>
                                    <span class="font-mono text-slate-800 uppercase text-right" x-text="viewData.voucher.payment_method"></span>
                                </div>
                            </div>

                            <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1.5">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">{{ __('Transaction Date:') }}</span>
                                    <span class="font-mono font-bold text-slate-800 text-right" x-text="viewData.voucher.transaction_date"></span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">{{ __('Reference / TrxID:') }}</span>
                                    <span class="font-mono text-slate-700 text-right" x-text="viewData.voucher.reference_no"></span>
                                </div>
                                <template x-if="viewData.voucher.package_name">
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500">{{ __('Package / Month:') }}</span>
                                        <span class="text-slate-800 text-right" x-text="viewData.voucher.package_name + (viewData.voucher.billing_month ? ' (' + viewData.voucher.billing_month + ')' : '')"></span>
                                    </div>
                                </template>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500">{{ __('Bank / Account:') }}</span>
                                    <span class="text-slate-700 text-right" x-text="viewData.voucher.account_name"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Official Itemized Voucher Table --}}
                        <div class="rounded-lg border border-slate-200 overflow-hidden">
                            <table class="w-full text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-600 uppercase text-[10px]">
                                        <th class="py-2 px-3 text-center w-10">#</th>
                                        <th class="py-2 px-3 text-left">{{ __('Particulars / Description') }}</th>
                                        <th class="py-2 px-3 text-right w-36">{{ __('Amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <tr>
                                        <td class="py-2.5 px-3 text-center font-mono text-slate-500">1</td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-slate-900" x-text="viewData.voucher.title"></div>
                                            <div class="text-[11px] text-slate-500" x-text="viewData.voucher.category_name + (viewData.voucher.category_code ? ' (' + viewData.voucher.category_code + ')' : '')"></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900" x-text="formatCurrency(viewData.voucher.gross_amount ?? viewData.voucher.amount)"></td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-slate-50/90 border-t border-slate-200">
                                    <template x-if="(viewData.voucher.commission_amount ?? 0) > 0">
                                        <tr class="border-b border-slate-200/80">
                                            <td colspan="2" class="py-1.5 px-3 text-right text-slate-600 font-medium">{{ __('Less: Reseller / Partner Share') }}</td>
                                            <td class="py-1.5 px-3 text-right font-mono font-semibold text-amber-700" x-text="'-' + formatCurrency(viewData.voucher.commission_amount)"></td>
                                        </tr>
                                    </template>
                                    <tr>
                                        <td colspan="2" class="py-2.5 px-3 text-right font-bold text-slate-900 uppercase tracking-wide">{{ __('Total Net Amount') }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-black text-sm" :class="viewData.voucher.type === 'INCOME' ? 'text-emerald-700' : 'text-rose-700'" x-text="formatCurrency(viewData.voucher.amount)"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        {{-- Remarks --}}
                        <div class="text-xs text-slate-600">
                            <span class="font-semibold text-slate-700">{{ __('Remarks / Notes:') }} </span>
                            <span x-text="viewData.voucher.notes"></span>
                        </div>

                        {{-- Authorized Signatures --}}
                        <div class="pt-10 border-t border-slate-200 grid grid-cols-3 gap-6 text-center text-xs text-slate-500">
                            <div>
                                <div class="border-b border-slate-300 w-28 mx-auto mb-1"></div>
                                <span>{{ __('Prepared By') }} (<span x-text="viewData.voucher.creator_name"></span>)</span>
                            </div>
                            <div>
                                <div class="border-b border-slate-300 w-28 mx-auto mb-1"></div>
                                <span>{{ __('Receiver / Payee') }}</span>
                            </div>
                            <div>
                                <div class="border-b border-slate-300 w-28 mx-auto mb-1"></div>
                                <span>{{ __('Authorized Manager') }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function handlePeriodChange(val) {
        const fromInput = document.getElementById('dateFromInput');
        const toInput = document.getElementById('dateToInput');
        if (!fromInput || !toInput) return;

        const today = new Date();
        const formatDate = (d) => {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        if (val === 'today') {
            fromInput.value = formatDate(today);
            toInput.value = formatDate(today);
        } else if (val === 'yesterday') {
            const y = new Date();
            y.setDate(y.getDate() - 1);
            fromInput.value = formatDate(y);
            toInput.value = formatDate(y);
        } else if (val === 'this_week') {
            const start = new Date(today);
            const day = start.getDay();
            const diff = start.getDate() - day + (day === 0 ? -6 : 1);
            start.setDate(diff);
            const end = new Date(start);
            end.setDate(start.getDate() + 6);
            fromInput.value = formatDate(start);
            toInput.value = formatDate(end);
        } else if (val === 'this_month') {
            const start = new Date(today.getFullYear(), today.getMonth(), 1);
            const end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            fromInput.value = formatDate(start);
            toInput.value = formatDate(end);
        } else if (val === 'last_month') {
            const start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            const end = new Date(today.getFullYear(), today.getMonth(), 0);
            fromInput.value = formatDate(start);
            toInput.value = formatDate(end);
        } else if (val === 'all') {
            fromInput.value = '';
            toInput.value = '';
        }
    }

    function expenseAccountsManager() {
        return {
            i18n: {
                view_print_money_receipt: @json(__('View & Print Money Receipt')),
                view_print_wholesale_invoice: @json(__('View & Print Wholesale Invoice')),
                view_print_voucher: @json(__('View & Print Voucher')),
                record_income_voucher: @json(__('Record Direct Income / Credit Voucher')),
                record_expense_voucher: @json(__('Record Operating Expense / Debit Voucher')),
                edit_income_voucher: @json(__('Edit Direct Income / Credit Voucher')),
                edit_expense_voucher: @json(__('Edit Operating Expense / Debit Voucher')),
                payer_received_from: @json(__('Payer / Received From')),
                payee_paid_to: @json(__('Payee / Paid To')),
                post_income_voucher: @json(__('Post Income Voucher')),
                post_expense_voucher: @json(__('Post Expense Voucher')),
                update_income_voucher: @json(__('Update Income Voucher')),
                update_expense_voucher: @json(__('Update Expense Voucher')),
                credit_receipt_voucher: @json(__('CREDIT / RECEIPT VOUCHER')),
                debit_payment_voucher: @json(__('DEBIT / PAYMENT VOUCHER')),
                received_from_colon: @json(__('Received From:')),
                paid_to_payee_colon: @json(__('Paid To / Payee:')),
                main_cash_vault: @json(__('Main Cash Vault')),
                voucher_saved: @json(__('Voucher Saved')),
                voucher_updated: @json(__('Voucher Updated')),
                failed: @json(__('Failed')),
                failed_to_post_voucher: @json(__('Failed to post voucher.')),
                error: @json(__('Error')),
                error_saving_voucher: @json(__('Error saving voucher: :error')),
                category_added: @json(__('Category Added')),
                failed_to_create_category: @json(__('Failed to create category.')),
                error_generic: @json(__('Error: :error')),
                could_not_load_voucher: @json(__('Could not load voucher data.')),
                error_fetching_voucher: @json(__('Error fetching voucher: :error')),
                approve_voucher_title: @json(__('Approve Voucher?')),
                approve_voucher_text: @json(__('Confirm approval and posting for this transaction voucher?')),
                yes_approve_voucher: @json(__('Yes, Approve Voucher')),
                cancel: @json(__('Cancel')),
                voucher_approved: @json(__('Voucher Approved')),
                approval_failed: @json(__('Approval Failed')),
                error_approving_voucher: @json(__('Error approving voucher: :error')),
                reject_voucher_title: @json(__('Reject Voucher?')),
                reject_voucher_text: @json(__('Are you sure you want to reject this voucher transaction?')),
                yes_reject: @json(__('Yes, Reject')),
                voucher_rejected: @json(__('Voucher Rejected')),
                rejection_failed: @json(__('Rejection Failed')),
                error_rejecting_voucher: @json(__('Error rejecting voucher: :error')),
                delete_voucher_title: @json(__('Delete Voucher?')),
                delete_voucher_text: @json(__('Are you sure you want to permanently delete this voucher? This action cannot be undone.')),
                yes_delete_permanently: @json(__('Yes, Delete Permanently')),
                voucher_deleted: @json(__('Voucher Deleted')),
                delete_failed: @json(__('Delete Failed')),
                error_deleting_voucher: @json(__('Error deleting voucher: :error')),
                voucher_number_copied: @json(__('Voucher number copied: :no'))
            },

            activeMenu: null,
            menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
            showVoucherModal: false,
            editingVoucherId: null,
            showCategoryModal: false,
            editingCategoryId: null,
            categoryTab: 'EXPENSE',
            categorySearch: '',
            categoryError: '',
            catDropdownOpen: false,
            catDropdownSearch: '',
            voucherErrors: {},
            showPrintModal: false,
            isSubmitting: false,
            viewData: null,

            categories: @js($allCategories->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'label' => __($c->name), 'type' => $c->type, 'code' => $c->code, 'tx_count' => (int) ($c->transactions_count ?? 0)])),

            voucherForm: {
                type: 'EXPENSE',
                category_id: '',
                title: '',
                amount: '',
                payment_method: 'CASH',
                account_name: @json(__('Main Cash Vault')),
                payee_payer: '',
                reference_no: '',
                transaction_date: '{{ date("Y-m-d") }}',
                notes: ''
            },

            newCategoryForm: {
                name: '',
                type: 'EXPENSE',
                monthly_budget: 0
            },

            get filteredCategories() {
                return this.categories.filter(c => c.type === this.voucherForm.type);
            },

            get searchableCategories() {
                const q = (this.catDropdownSearch || '').trim().toLowerCase();
                return this.filteredCategories.filter(c => {
                    if (!q) return true;
                    return (c.name || '').toLowerCase().includes(q) || (c.label || '').toLowerCase().includes(q) || (c.code || '').toLowerCase().includes(q);
                });
            },

            get selectedCategoryLabel() {
                const found = this.filteredCategories.find(c => String(c.id) === String(this.voucherForm.category_id));
                return found ? (found.label || found.name) : '';
            },

            get modalCategories() {
                const q = (this.categorySearch || '').trim().toLowerCase();
                return this.categories.filter(c => {
                    if (c.type !== this.categoryTab) return false;
                    if (!q) return true;
                    return (c.name || '').toLowerCase().includes(q) || (c.label || '').toLowerCase().includes(q) || (c.code || '').toLowerCase().includes(q);
                });
            },

            clearVoucherError(field) {
                if (this.voucherErrors && this.voucherErrors[field]) {
                    delete this.voucherErrors[field];
                }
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

            openVoucherModal(type = 'EXPENSE') {
                this.editingVoucherId = null;
                this.voucherErrors = {};
                this.voucherForm = {
                    type: type,
                    category_id: '',
                    title: '',
                    amount: '',
                    payment_method: 'CASH',
                    account_name: this.i18n.main_cash_vault,
                    payee_payer: '',
                    reference_no: '',
                    transaction_date: '{{ date("Y-m-d") }}',
                    notes: ''
                };
                this.showVoucherModal = true;
            },

            editVoucher(item) {
                const orig = item.original || item;
                const rawDate = orig.transaction_date || item.transaction_date || '{{ date("Y-m-d") }}';
                const normalizedDate = String(rawDate).slice(0, 10);
                const voucherType = (orig.type || item.type || 'EXPENSE').toUpperCase();
                this.editingVoucherId = item.raw_id || item.id;
                this.voucherForm = {
                    type: voucherType,
                    category_id: '',
                    title: orig.title || item.title || '',
                    amount: orig.amount || item.amount || '',
                    payment_method: (orig.payment_method || item.payment_method || 'CASH').toUpperCase(),
                    account_name: orig.account_name || '',
                    payee_payer: orig.payee_payer || '',
                    reference_no: orig.reference_no || '',
                    transaction_date: normalizedDate,
                    notes: orig.notes || ''
                };
                this.showVoucherModal = true;
                this.$nextTick(() => {
                    this.voucherForm.category_id = orig.category_id ? String(orig.category_id) : '';
                });
            },

            async submitVoucher() {
                this.isSubmitting = true;
                const isEditing = Boolean(this.editingVoucherId);
                const url = isEditing
                    ? "{{ route($expenseRoute) }}/" + this.editingVoucherId
                    : "{{ route($expenseRoute . '.store') }}";
                try {
                    const res = await fetch(url, {
                        method: isEditing ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.voucherForm)
                    });
                    const data = await res.json();
                    if (res.status === 422 && data.errors) {
                        const mapped = {};
                        Object.entries(data.errors).forEach(([k, v]) => {
                            mapped[k] = Array.isArray(v) ? v[0] : String(v);
                        });
                        this.voucherErrors = mapped;
                        const firstKey = Object.keys(mapped)[0];
                        this.$nextTick(() => {
                            const el = document.querySelector(`[data-field="${firstKey}"]`);
                            if (el) el.focus();
                        });
                        return;
                    }
                    if (data.success) {
                        this.voucherErrors = {};
                        this.showVoucherModal = false;
                        this.editingVoucherId = null;
                        await Swal.fire({
                            icon: 'success',
                            title: isEditing ? this.i18n.voucher_updated : this.i18n.voucher_saved,
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.failed,
                            text: data.message || this.i18n.failed_to_post_voucher
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_saving_voucher.replace(':error', e.message)
                    });
                } finally {
                    this.isSubmitting = false;
                }
            },

            editCategory(id, name, type) {
                this.editingCategoryId = id;
                this.newCategoryForm = { name: name, type: type };
            },

            cancelEditCategory() {
                this.editingCategoryId = null;
                this.newCategoryForm = { name: '', type: 'EXPENSE' };
            },

            async deleteCategory(id) {
                const confirmRes = await Swal.fire({
                    icon: 'warning',
                    title: @json(__('Delete Category?')),
                    text: @json(__('Are you sure you want to delete this category?')),
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: @json(__('Yes, Delete')),
                    cancelButtonText: @json(__('Cancel')),
                });
                if (!confirmRes.isConfirmed) return;
                try {
                    const res = await fetch(`{{ url('/admin/finance/expenses/category') }}/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        await Swal.fire({ icon: 'success', title: @json(__('Deleted')), text: data.message, timer: 1400, showConfirmButton: false });
                        window.location.reload();
                    } else {
                        Swal.fire({ icon: 'error', title: this.i18n.failed, text: data.message || @json(__('Failed to delete category.')) });
                    }
                } catch (e) {
                    Swal.fire({ icon: 'error', title: this.i18n.error, text: e.message });
                }
            },

            async submitNewCategory() {
                this.isSubmitting = true;
                try {
                    const url = this.editingCategoryId
                        ? `{{ url('/admin/finance/expenses/category') }}/${this.editingCategoryId}`
                        : "{{ route($expenseRoute . '.category') }}";
                    const method = this.editingCategoryId ? 'PUT' : 'POST';
                    const res = await fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.newCategoryForm)
                    });
                    const data = await res.json();
                    if (res.status === 422) {
                        this.categoryError = data.errors?.name?.[0] || data.message || this.i18n.failed_to_create_category;
                        return;
                    }
                    if (data.success) {
                        this.categoryError = '';
                        this.editingCategoryId = null;
                        this.newCategoryForm.name = '';
                        this.showCategoryModal = false;
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.category_added,
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.failed,
                            text: data.message || this.i18n.failed_to_create_category
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_generic.replace(':error', e.message)
                    });
                } finally {
                    this.isSubmitting = false;
                }
            },

            async viewVoucher(id, source = 'voucher') {
                try {
                    const url = "{{ route($expenseRoute) }}/" + id + "?source=" + source;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.viewData = data;
                        this.showPrintModal = true;
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.error,
                            text: this.i18n.could_not_load_voucher
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_fetching_voucher.replace(':error', e.message)
                    });
                }
            },

            async approveVoucher(id) {
                const result = await Swal.fire({
                    title: this.i18n.approve_voucher_title,
                    text: this.i18n.approve_voucher_text,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.yes_approve_voucher,
                    cancelButtonText: this.i18n.cancel,
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                        title: 'text-sm font-bold text-slate-800',
                        confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                        cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                    }
                });

                if (!result.isConfirmed) return;

                try {
                    const url = "{{ route($expenseRoute) }}/" + id + "/approve";
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.voucher_approved,
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.approval_failed,
                            text: data.message
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_approving_voucher.replace(':error', e.message)
                    });
                }
            },

            async rejectVoucher(id) {
                const result = await Swal.fire({
                    title: this.i18n.reject_voucher_title,
                    text: this.i18n.reject_voucher_text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.yes_reject,
                    cancelButtonText: this.i18n.cancel,
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                        title: 'text-sm font-bold text-slate-800',
                        confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                        cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                    }
                });

                if (!result.isConfirmed) return;

                try {
                    const url = "{{ route($expenseRoute) }}/" + id + "/reject";
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.voucher_rejected,
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.rejection_failed,
                            text: data.message
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_rejecting_voucher.replace(':error', e.message)
                    });
                }
            },

            async deleteVoucher(id) {
                const result = await Swal.fire({
                    title: this.i18n.delete_voucher_title,
                    text: this.i18n.delete_voucher_text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.yes_delete_permanently,
                    cancelButtonText: this.i18n.cancel,
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                        title: 'text-sm font-bold text-slate-800',
                        confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                        cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                    }
                });

                if (!result.isConfirmed) return;

                try {
                    const url = "{{ route($expenseRoute) }}/" + id;
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.voucher_deleted,
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        window.location.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.delete_failed,
                            text: data.message
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.error,
                        text: this.i18n.error_deleting_voucher.replace(':error', e.message)
                    });
                }
            },

            copyVoucherNo(no) {
                navigator.clipboard.writeText(no);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: this.i18n.voucher_number_copied.replace(':no', no),
                    showConfirmButton: false,
                    timer: 2500,
                    timerProgressBar: true,
                    customClass: {
                        popup: 'rounded-xl text-xs font-sans shadow-lg'
                    }
                });
            },

            formatNumber(num) {
                return (parseFloat(num) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },

            formatCurrency(amount) {
                const sym = @json($currencySymbol ?? 'à§³');
                return sym + ' ' + this.formatNumber(amount);
            }
        };
    }
</script>
@endpush
