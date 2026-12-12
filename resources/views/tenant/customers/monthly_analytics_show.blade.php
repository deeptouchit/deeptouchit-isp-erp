@extends('tenant.layouts.app')

@section('title', $summary['month_full'] . ' - ' . __('Monthly Summary') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
@media print {
    aside, header, nav, .print\:hidden {
        display: none !important;
    }
    body, main {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .print-container {
        box-shadow: none !important;
        border-color: #cbd5e1 !important;
    }
}
</style>
@endpush

@section('content')
@php
    $drilldownFilters = $resellerPortal ? ['zone' => $zone] : ['scope' => $scope, 'reseller_id' => $resellerId, 'zone' => $zone];
@endphp

<div class="space-y-3">
    <!-- Top Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200/90 shadow-2xs print:hidden">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-chart-pie"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">
                {{ $summary['month_full'] }} — {{ __('Monthly Summary') }}
            </h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 py-0 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer">
                <i class="fas fa-print text-[11px]"></i>
                <span>{{ __('Print Report') }}</span>
            </button>

            <a href="{{ route('tenant.customers.monthly-analytics', $drilldownFilters) }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 py-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back') }}</span>
            </a>
        </div>
    </div>

    <!-- Print Header (Visible when printing) -->
    <div class="hidden print:block bg-white p-3 border-b border-slate-300 mb-2">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $tenant->company_name ?? $tenant->name }}</h2>
                <p class="text-xs text-slate-600">{{ __('Monthly Analytics Summary') }}: {{ $summary['month_full'] }}</p>
            </div>
            <div class="text-right text-[11px] text-slate-500">
                {{ __('Printed on') }}: {{ now()->format('d M Y, h:i A') }}
            </div>
        </div>
    </div>

    <!-- 1. Main KPI Summary Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('New Added') }}</span>
            <span class="text-[13px] font-bold text-purple-700 font-mono leading-tight block">+{{ number_format($summary['new_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('All Total') }}</span>
            <span class="text-[13px] font-bold text-slate-800 font-mono leading-tight block">{{ number_format($summary['all_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-rose-700 uppercase tracking-wider block truncate">{{ __('Disconnected') }}</span>
            <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block">{{ number_format($summary['disconnected_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-cyan-700 uppercase tracking-wider block truncate">{{ __('Active Total') }}</span>
            <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block">{{ number_format($summary['base_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Paid (Recharged)') }}</span>
            <span class="text-[13px] font-bold text-emerald-600 font-mono leading-tight block">{{ number_format($summary['recharged_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-rose-700 uppercase tracking-wider block truncate">{{ __('Unpaid (Due)') }}</span>
            <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block">{{ number_format($summary['non_recharged_customers']) }}</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __('Total Collection') }}</span>
            <span class="text-[13px] font-bold text-indigo-700 font-mono leading-tight block">@currency($summary['collection'])</span>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs print-container">
            <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Recharge Rate') }}</span>
            <span class="text-[13px] font-bold text-amber-700 font-mono leading-tight block">{{ $summary['recharge_rate'] }}%</span>
        </div>
    </div>

    <!-- 2. Summary Breakdown Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <!-- Customer Status Breakdown -->
        <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs print-container">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Customer Status Summary') }}</h2>
                <span class="text-[11px] font-mono font-bold text-slate-700">{{ number_format($summary['all_customers']) }}</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center font-semibold">{{ __('Status') }}</th>
                            <th class="text-center font-semibold">{{ __('Customers') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($statusBreakdown as $status => $cnt)
                            <tr>
                                <td class="text-left font-medium text-slate-800">{{ ucfirst((string) $status) }}</td>
                                <td class="text-center font-mono font-bold text-slate-900">{{ number_format((int) $cnt) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="py-4 text-center text-xs text-slate-500">{{ __('No data available') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Method Summary -->
        <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs print-container">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Payment Method Summary') }}</h2>
                <span class="text-[11px] font-mono font-bold text-indigo-700">@currency($summary['collection'])</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center font-semibold">{{ __('Method') }}</th>
                            <th class="text-center font-semibold">{{ __('Transactions') }}</th>
                            <th class="text-center font-semibold">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($methodSummary as $item)
                            <tr>
                                <td class="text-left font-medium text-slate-800">{{ $item['method'] }}</td>
                                <td class="text-center font-mono text-slate-700">{{ number_format($item['count']) }}</td>
                                <td class="text-right font-mono font-bold text-slate-900">@currency($item['amount'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-xs text-slate-500">{{ __('No completed payments found for this month.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Collector Summary -->
        <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs print-container">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Collector Summary') }}</h2>
                <span class="text-[11px] font-mono font-bold text-slate-700">{{ number_format($summary['transactions']) }} {{ __('txns') }}</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center font-semibold">{{ __('Collector') }}</th>
                            <th class="text-center font-semibold">{{ __('Transactions') }}</th>
                            <th class="text-center font-semibold">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($collectorSummary as $item)
                            <tr>
                                <td class="text-left font-medium text-slate-800">{{ $item['name'] }}</td>
                                <td class="text-center font-mono text-slate-700">{{ number_format($item['count']) }}</td>
                                <td class="text-right font-mono font-bold text-slate-900">@currency($item['amount'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-xs text-slate-500">{{ __('No completed payments found for this month.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Package Summary -->
        <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs print-container">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Package Collection Summary') }}</h2>
                <span class="text-[11px] font-mono font-bold text-indigo-700">@currency($summary['collection'])</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center font-semibold">{{ __('Package') }}</th>
                            <th class="text-center font-semibold">{{ __('Paid Customers') }}</th>
                            <th class="text-center font-semibold">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($packageSummary as $item)
                            <tr>
                                <td class="text-left font-medium text-slate-800">{{ $item['name'] }}</td>
                                <td class="text-center font-mono text-slate-700">{{ number_format($item['customers']) }}</td>
                                <td class="text-right font-mono font-bold text-slate-900">@currency($item['amount'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-xs text-slate-500">{{ __('No completed payments found for this month.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
