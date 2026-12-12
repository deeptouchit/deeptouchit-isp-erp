@extends('tenant.layouts.app')

@section('title', $summary['month_full'] . ' - ' . __('Monthly Analytics') . ' - ' . ($tenant->company_name ?? $tenant->name))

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
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">
                {{ $summary['month_full'] }} — {{ __('Monthly Report') }}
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
                <p class="text-xs text-slate-600">{{ __('Monthly Analytics Report') }}: {{ $summary['month_full'] }}</p>
            </div>
            <div class="text-right text-[11px] text-slate-500">
                {{ __('Printed on') }}: {{ now()->format('d M Y, h:i A') }}
            </div>
        </div>
    </div>

    <!-- Summary KPI Grid -->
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

    <!-- Payments Breakdown Table -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs print-container">
        <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">{{ __('Payments & Collections') }} ({{ number_format($payments->count()) }})</h2>
            <span class="text-[11px] font-mono font-bold text-indigo-700">@currency($summary['collection'])</span>
        </div>

        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-12 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Customer ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Customer Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Package') }}</th>
                        <th class="text-center font-semibold">{{ __('Method') }}</th>
                        <th class="text-center font-semibold">{{ __('Collector') }}</th>
                        <th class="text-center font-semibold">{{ __('Paid At') }}</th>
                        <th class="text-center font-semibold">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $idx => $payment)
                        <tr>
                            <td class="text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                            <td class="text-center font-mono font-semibold text-slate-700">{{ $payment->customer?->customer_id ?? '—' }}</td>
                            <td class="text-left font-medium text-slate-900">{{ $payment->customer?->name ?? '—' }}</td>
                            <td class="text-left text-slate-700">{{ $payment->customer?->package?->name ?? '—' }}</td>
                            <td class="text-center text-slate-600">{{ ucfirst((string) ($payment->payment_method ?? 'cash')) }}</td>
                            <td class="text-left text-slate-600">{{ $payment->collector?->name ?? __('System') }}</td>
                            <td class="text-center font-mono text-slate-600">{{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y H:i') }}</td>
                            <td class="text-right font-mono font-bold text-slate-900">@currency((float) $payment->amount)</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 px-4 text-center text-xs text-slate-500">
                                {{ __('No completed payments found for this month.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
