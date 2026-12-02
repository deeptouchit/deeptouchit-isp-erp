@extends('tenant.layouts.app')

@section('title', __('Dashboard'))

@section('content')
<div class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white p-[5px] sm:p-3 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-chart-pie" aria-hidden="true"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 truncate whitespace-nowrap">{{ __('Dashboard') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a class="h-[32px] px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-xs font-semibold text-white inline-flex items-center justify-center gap-1.5 whitespace-nowrap" href="{{ route('reseller.customers.index', ['status' => 'due']) }}">{{ __('Due Customers') }}</a>
            <a class="h-[32px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 whitespace-nowrap" href="{{ route('reseller.finance.cash-handover') }}">{{ __('Cash Handover') }}</a>
        </div>
    </div>
    @include('tenant.reseller_portal.collector.kpis', ['cards' => [
        ['Assigned Customers', 'customers', 'fa-users', false],
        ['Due Customers', 'due', 'fa-file-invoice-dollar', false],
        ['Online Customers', 'online', 'fa-wifi', false],
        ['Today Collection', 'today', 'fa-coins', true],
        ['Cash to Hand Over', 'cash', 'fa-money-bill-wave', true],
        ['Pending Handovers', 'handovers', 'fa-vault', false],
    ]])
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <section class="lg:col-span-2 bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 flex items-center justify-between border-b border-slate-100">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Due Customers') }}</h2>
                <a href="{{ route('reseller.customers.index', ['status' => 'due']) }}" class="text-[11px] font-semibold text-cyan-700 hover:underline">{{ __('View All') }}</a>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center no-sort">#</th>
                            <th class="text-center">{{ __('Customer') }}</th>
                            <th class="text-center">{{ __('Mobile') }}</th>
                            <th class="text-center">{{ __('Due Amount') }}</th>
                            <th class="text-center no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers ?? [] as $idx => $cust)
                            <tr>
                                <td class="text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="text-left font-medium text-slate-900 whitespace-nowrap">{{ $cust->name }}</td>
                                <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $cust->phone ?: '—' }}</td>
                                <td class="text-right font-mono font-bold text-rose-600 whitespace-nowrap">@currency($cust->due_amount)</td>
                                <td class="text-center whitespace-nowrap">
                                    <a href="{{ route('reseller.customers.show', $cust->id) }}" class="px-2 py-1 rounded bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold whitespace-nowrap">{{ __('Collect') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-slate-400 text-xs">{{ __('No due customers assigned.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="bg-white rounded-lg border border-slate-200 shadow-xs p-3">
            <h2 class="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2 mb-3">{{ __('Actions') }}</h2>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('reseller.customers.index') }}" class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs font-semibold text-slate-700 hover:border-cyan-300 hover:text-cyan-700"><i class="fas fa-users text-cyan-600 mr-1"></i>{{ __('Customers') }}</a>
                <a href="{{ route('reseller.collections.index') }}" class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs font-semibold text-slate-700 hover:border-cyan-300 hover:text-cyan-700"><i class="fas fa-receipt text-cyan-600 mr-1"></i>{{ __('Payment Receipts') }}</a>
                <a href="{{ route('reseller.finance.cash-handover') }}" class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs font-semibold text-slate-700 hover:border-cyan-300 hover:text-cyan-700"><i class="fas fa-vault text-cyan-600 mr-1"></i>{{ __('Cash Handover') }}</a>
                <a href="{{ route('reseller.tickets.index') }}" class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs font-semibold text-slate-700 hover:border-cyan-300 hover:text-cyan-700"><i class="fas fa-headset text-cyan-600 mr-1"></i>{{ __('Support') }}</a>
            </div>
        </section>
    </div>
</div>
@endsection
