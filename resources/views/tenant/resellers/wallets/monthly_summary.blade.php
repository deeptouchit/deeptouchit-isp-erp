@extends('tenant.layouts.app')

@section('title', __('Reseller Monthly Summary') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
@media print {
    aside, header, nav, .print\:hidden, .owner-filter-toolbar {
        display: none !important;
    }
    body, main {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
}
</style>
@endpush

@section('content')
<div class="space-y-3"
     x-data="resellerMonthlySummaryManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="activeMenu = null">

    <!-- 1. Top Header Bar (Mobile Header Card Rule - AGENTS.md Rule 3) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200/90 shadow-2xs print:hidden">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Reseller Monthly Summary') }}</h1>
        </div>

        @php
            $msAuth = auth()->user();
            $msCanExport = $msAuth && $msAuth->hasPermission('resellers.monthly_summary_export');
        @endphp
        <div class="grid {{ $msCanExport ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 py-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-cyan-600 text-[11px]"></i>
                <span class="truncate">{{ __('Print') }}</span>
            </button>

            @if($msCanExport)
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 py-0 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] sm:text-xs border border-emerald-200 transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer">
                <i class="fas fa-file-excel text-[11px]"></i>
                <span class="truncate">{{ __('Export CSV') }}</span>
            </a>
            @endif
        </div>
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards - AGENTS.md Rule 4) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Recharge') }}</span>
                <span class="text-[13px] font-bold text-cyan-700 font-mono leading-tight block truncate">@currency($kpis['total_recharge'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-wallet"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Commission') }}</span>
                <span class="text-[13px] font-bold text-indigo-700 font-mono leading-tight block truncate">@currency($kpis['total_commission'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-percent"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Capital') }}</span>
                <span class="text-[13px] font-bold text-emerald-700 font-mono leading-tight block truncate">@currency($kpis['total_credit'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-arrow-down"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Customer Recharge Expense') }}</span>
                <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block truncate">@currency($kpis['total_debit'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-arrow-up"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Remaining Capital') }}</span>
                <span class="text-[13px] font-bold {{ $kpis['net_balance'] >= 0 ? 'text-slate-900' : 'text-rose-600' }} font-mono leading-tight block truncate">@currency($kpis['net_balance'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-scale-balanced"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Summary Rows') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block truncate">{{ number_format($kpis['total_rows']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-[10px] flex-shrink-0">
                <i class="fas fa-list-ol"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (AGENTS.md Rule 5) -->
    @php
        $summaryRoute = route('tenant.resellers.monthly-summary');
        $summaryActiveMoreCount = (!$resellerPortal && !empty($selectedResellerId) ? 1 : 0)
            + ($selectedYear !== 'all' && $selectedYear !== (string) now()->year ? 1 : 0)
            + (!empty($selectedMonth) ? 1 : 0);
    @endphp
    <x-owner.filter-toolbar
        :action="$summaryRoute"
        :reset-url="$summaryRoute"
        form-id="reseller-monthly-summary-form"
        :show-more-button="true"
        :show-more-open="$summaryActiveMoreCount > 0"
        :active-more-count="$summaryActiveMoreCount"
        :search-value="$search">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[180px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 pointer-events-none"></i>
                <input type="search"
                       name="search"
                       x-model="searchQuery"
                       autocomplete="off"
                       aria-label="{{ __('Search Reseller') }}"
                       placeholder="{{ __('Search reseller name or code...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>

            @if(!$resellerPortal)
            <select name="reseller_id"
                    onchange="this.form.submit()"
                    aria-label="{{ __('Filter by Reseller') }}"
                    class="w-full sm:w-44 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs flex-shrink-0">
                <option value="">{{ __('All Resellers') }}</option>
                @foreach($allResellers as $r)
                    <option value="{{ $r->id }}" {{ (string) $selectedResellerId === (string) $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                @endforeach
            </select>
            @endif

            <select name="year"
                    onchange="this.form.submit()"
                    aria-label="{{ __('Filter by Year') }}"
                    class="w-full sm:w-28 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs flex-shrink-0">
                <option value="all" {{ $selectedYear === 'all' ? 'selected' : '' }}>{{ __('All Years') }}</option>
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (string) $selectedYear === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>

            <select name="month"
                    onchange="this.form.submit()"
                    aria-label="{{ __('Filter by Month') }}"
                    class="w-full sm:w-32 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs flex-shrink-0">
                <option value="">{{ __('All Months') }}</option>
                @for($m = 1; $m <= 12; $m++)
                    @php $mStr = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                    <option value="{{ $mStr }}" {{ $selectedMonth === $mStr ? 'selected' : '' }}>{{ __(\Carbon\Carbon::create(null, $m, 1)->format('F')) }}</option>
                @endfor
            </select>

            <select name="per_page"
                    onchange="this.form.submit()"
                    aria-label="{{ __('Items per page') }}"
                    class="w-full sm:w-24 h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs flex-shrink-0">
                @foreach([15, 20, 30, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ (int) $perPage === $pp ? 'selected' : '' }}>{{ __(':count / page', ['count' => $pp]) }}</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <span class="hidden" aria-hidden="true"></span>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Table (<table class="saas-table"> - AGENTS.md Rule 6) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">{{ __('#') }}</th>
                        <th class="text-center font-semibold">{{ __('Month') }}</th>
                        <th class="text-center font-semibold">{{ __('Reseller') }}</th>
                        <th class="text-center font-semibold">{{ __('Recharge') }}</th>
                        <th class="text-center font-semibold">{{ __('Commission') }}</th>
                        <th class="text-center font-semibold">{{ __('Total Capital') }}</th>
                        <th class="text-center font-semibold">{{ __('Customer Recharge Expense') }}</th>
                        <th class="text-center font-semibold">{{ __('Remaining Capital') }}</th>
                        <th class="w-14 text-center no-sort print:hidden">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paginated as $index => $row)
                        @php
                            $rowNum = ($paginated->firstItem() ?? 1) + $index;
                            $ledgerUrl = route('tenant.resellers.ledger', [
                                'reseller_id' => $row['reseller_id'],
                                'date_from' => $row['month_start'],
                                'date_to' => $row['month_end'],
                            ]);
                            $rowPayload = [
                                'key' => $row['month_key'] . '-' . $row['reseller_id'],
                                'ledger_url' => $ledgerUrl,
                            ];
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $rowNum }}</td>
                            <td class="text-center font-semibold text-slate-900 whitespace-nowrap" data-sort-value="{{ $row['month_key'] }}">{{ $row['month_label'] }}</td>
                            <td class="text-left font-medium text-slate-800 whitespace-nowrap">{{ $row['reseller_name'] }}</td>
                            <td class="text-right font-mono font-semibold text-cyan-700 whitespace-nowrap" data-sort-value="{{ $row['recharge'] }}">@currency($row['recharge'])</td>
                            <td class="text-right font-mono font-semibold text-indigo-700 whitespace-nowrap" data-sort-value="{{ $row['commission'] }}">@currency($row['commission'])</td>
                            <td class="text-right font-mono font-bold text-emerald-700 whitespace-nowrap" data-sort-value="{{ $row['credit'] }}">@currency($row['credit'])</td>
                            <td class="text-right font-mono font-bold text-rose-600 whitespace-nowrap" data-sort-value="{{ $row['debit'] }}">@currency($row['debit'])</td>
                            <td class="text-right font-mono font-bold {{ $row['balance'] >= 0 ? 'text-slate-900' : 'text-rose-600' }} whitespace-nowrap" data-sort-value="{{ $row['balance'] }}">@currency($row['balance'])</td>
                            <td class="text-center whitespace-nowrap print:hidden">
                                <button type="button"
                                        @click="toggleMenu({{ Js::from($rowPayload) }}, $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center cursor-pointer"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 px-4 text-center text-xs text-slate-500">
                                {{ __('No monthly reseller transactions found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($paginated->hasPages())
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200/90">
                {{ $paginated->links() }}
            </div>
        @endif
    </div>

    <!-- Global Floating 3-Dot Action Drawer (Outside Table - AGENTS.md Rule 6) -->
    <div x-show="activeMenu"
         x-cloak
         @click.outside="activeMenu = null"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }"
         class="fixed z-50 w-48 bg-white rounded-md shadow-xl border border-slate-200 py-1 text-left text-xs"
         style="display: none;">
        <a :href="activeMenu?.ledger_url || '#'"
           class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
            <i class="fas fa-book text-cyan-600 w-3.5 text-center text-[11px]"></i>
            <span>{{ __('View Ledger Details') }}</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
function resellerMonthlySummaryManager() {
    return {
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', right: '10px', left: 'auto' },

        toggleMenu(item, event) {
            if (this.activeMenu?.key === item.key) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 60;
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
        }
    };
}
</script>
@endpush
