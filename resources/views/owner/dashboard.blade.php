@extends('owner.layouts.app')

@section('page-title', __('Platform Overview'))

@push('styles')
<style>
    .owner-dashboard {
        font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    .owner-dashboard .num-tabular {
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')
<div class="owner-dashboard space-y-3">

    {{-- Standard 6-Card KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
        <x-owner.kpi-card
            :title="__('Estimated MRR')"
            :value="currency($mrr)"
            icon="fa-coins"
            theme="emerald"
            :meta="__('Month') . ': ' . currency($collectedThisMonth)"
            valueClass="num-tabular"
            :href="route('owner.reports.revenue')"
        />

        <x-owner.kpi-card
            :title="__('ISP Tenants')"
            :value="number_format($totalTenants)"
            icon="fa-building"
            theme="blue"
            :meta="$activeTenants . ' ' . __('Active') . ($expiringSoonTenants > 0 ? ' · ' . $expiringSoonTenants . ' ' . __('Expiring') : ($suspendedTenants > 0 ? ' · ' . $suspendedTenants . ' ' . __('Off') : ''))"
            valueClass="num-tabular"
            :href="route('owner.tenants.index')"
        />

        <x-owner.kpi-card
            :title="__('Total Customers')"
            :value="number_format($totalCustomers)"
            icon="fa-users"
            theme="cyan"
            :meta="__('Across all ISPs')"
            valueClass="num-tabular"
            :href="route('owner.tenants.index')"
        />

        <x-owner.kpi-card
            :title="__('Receivables')"
            :value="currency($pendingInvoicesAmount)"
            icon="fa-receipt"
            theme="amber"
            :meta="$pendingInvoicesCount . ' ' . __('Pending')"
            valueClass="num-tabular"
            :href="route('owner.reports.revenue')"
        />

        <x-owner.kpi-card
            :title="__('Open Tickets')"
            :value="number_format($openTicketsCount)"
            icon="fa-headset"
            theme="purple"
            :meta="$urgentTicketsCount > 0 ? ($urgentTicketsCount . ' ' . __('Urgent')) : __('All caught up')"
            valueClass="num-tabular"
            :href="route('owner.tickets.index')"
        />

        <x-owner.kpi-card
            :title="__('Active Plans')"
            :value="number_format($activePlans)"
            icon="fa-layer-group"
            theme="slate"
            :meta="$totalPlans . ' ' . __('Total Plans')"
            valueClass="num-tabular"
            :href="route('owner.plans.index')"
        />
    </div>

    {{-- Analytics Chart & Real System Health --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">

        {{-- Revenue & Tenant Growth Trend (8 cols) --}}
        <section class="lg:col-span-8 bg-white rounded-lg border border-slate-200/90 p-3.5 shadow-2xs flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-chart-line text-[10px]"></i>
                    </span>
                    <h2 class="text-[13px] font-semibold text-slate-800 truncate">{{ __('Revenue & Growth Trend') }}</h2>
                    <span class="text-[11px] text-slate-400 whitespace-nowrap">({{ __('Last 6 Months') }})</span>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span>
                        {{ __('Collected Revenue') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-0.5 bg-slate-400 inline-block"></span>
                        {{ __('Total Tenants') }}
                    </span>
                </div>
            </div>

            <div class="relative flex-1 min-h-[190px] w-full">
                <canvas id="revenueTrendChart"></canvas>
                @if(!$hasRevenueHistory)
                    <div class="pointer-events-none absolute inset-x-0 top-3 flex justify-center">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50/95 border border-slate-200 text-[11px] text-slate-500">
                            <i class="fas fa-circle-info text-[10px] text-slate-400"></i>
                            {{ __('No paid SaaS invoices recorded in the last 6 months.') }}
                        </span>
                    </div>
                @endif
            </div>
        </section>

        {{-- Real System & Gateways Health (4 cols) --}}
        <section class="lg:col-span-4 bg-white rounded-lg border border-slate-200/90 p-3.5 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 inline-flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-server text-[10px]"></i>
                    </span>
                    <h2 class="text-[13px] font-semibold text-slate-800 truncate">{{ __('System & Gateways') }}</h2>
                </div>
                <span class="text-[10px] font-medium text-slate-400 uppercase tracking-wide whitespace-nowrap">{{ __('Live') }}</span>
            </div>

            <div class="space-y-2 flex-1">
                {{-- SMS Gateway Live Balance --}}
                <div class="p-2.5 rounded-md bg-indigo-50/60 border border-indigo-200/80 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 text-[12px] font-semibold text-slate-800">
                            <i class="fas fa-comment-dots text-[10px] text-indigo-600"></i>
                            <span class="truncate">{{ __('SMS Gateway') }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 truncate mt-0.5 num-tabular">
                            {{ $smsBalanceInfo['provider'] ?? __('Unconfigured') }} · {{ number_format($totalSmsSent) }} {{ __('Accepted') }}
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <div class="text-[12px] font-semibold text-indigo-700 num-tabular whitespace-nowrap">
                            {{ $smsBalanceInfo['formatted'] ?? '—' }}
                        </div>
                        <a href="{{ route('owner.sms-gateways.index') }}" class="text-[11px] font-medium text-blue-600 hover:underline">{{ __('Manage') }}</a>
                    </div>
                </div>

                {{-- Payment Gateways --}}
                <div class="p-2 px-2.5 rounded-md bg-slate-50/80 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-credit-card text-[11px] text-emerald-600 w-3.5 text-center"></i>
                        <span class="text-[12px] font-medium text-slate-700 truncate">{{ __('Payment Gateways') }}</span>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="text-[11px] font-semibold num-tabular {{ $activePaymentGateways > 0 ? 'text-emerald-700' : 'text-amber-600' }}">
                            {{ $activePaymentGateways }} / {{ $totalPaymentGateways }} {{ __('Active') }}
                        </span>
                        <a href="{{ route('owner.payment-gateways.index') }}" class="text-[11px] font-medium text-blue-600 hover:underline">{{ __('Manage') }}</a>
                    </div>
                </div>

                {{-- Queue Failed Jobs --}}
                <div class="p-2 px-2.5 rounded-md bg-slate-50/80 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-gears text-[11px] text-slate-500 w-3.5 text-center"></i>
                        <span class="text-[12px] font-medium text-slate-700 truncate">{{ __('Queue Health') }}</span>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] border text-[11px] font-semibold num-tabular whitespace-nowrap {{ $failedJobsCount === 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                        {{ $failedJobsCount }} {{ __('Failed') }}
                    </span>
                </div>

                {{-- Expiring Soon Alert --}}
                <div class="p-2 px-2.5 rounded-md bg-slate-50/80 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-calendar-xmark text-[11px] {{ $expiringSoonTenants > 0 ? 'text-amber-500' : 'text-slate-400' }} w-3.5 text-center"></i>
                        <span class="text-[12px] font-medium text-slate-700 truncate">{{ __('Expiring in 7 Days') }}</span>
                    </div>
                    <a href="{{ route('owner.tenants.index') }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] border text-[11px] font-semibold num-tabular whitespace-nowrap {{ $expiringSoonTenants > 0 ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                        {{ $expiringSoonTenants }} {{ __('Tenants') }}
                    </a>
                </div>

                {{-- Security Alerts (24h) --}}
                <div class="p-2 px-2.5 rounded-md bg-slate-50/80 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-shield-halved text-[11px] {{ $failedLogins24h > 0 ? 'text-amber-500' : 'text-emerald-600' }} w-3.5 text-center"></i>
                        <span class="text-[12px] font-medium text-slate-700 truncate">{{ __('Failed Logins (24h)') }}</span>
                    </div>
                    <a href="{{ route('owner.security.index') }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] border text-[11px] font-semibold num-tabular whitespace-nowrap {{ $failedLogins24h > 0 ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                        {{ $failedLogins24h }}
                    </a>
                </div>
            </div>

            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="text-slate-500">{{ __('Total Wallet Balance') }}: <strong class="text-slate-700 num-tabular">@currency($totalWalletBalance)</strong></span>
                <a href="{{ route('owner.settings.index') }}" class="font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                    {{ __('Settings') }} &rarr;
                </a>
            </div>
        </section>
    </div>

    {{-- Recent Tenants & Support Desk Queue --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">

        {{-- Left: Recent Tenants (8 cols, matching chart row grid) --}}
        <section class="lg:col-span-8 bg-white rounded-lg border border-slate-200/90 shadow-2xs flex flex-col overflow-hidden">
            <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-building text-[10px]"></i>
                    </span>
                    <h2 class="text-[13px] font-semibold text-slate-800 truncate">{{ __('Recent Tenants') }}</h2>
                    <span class="px-1.5 py-0.5 rounded-[4px] bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-semibold num-tabular">
                        {{ $recentTenants->count() }}
                    </span>
                </div>
                <a href="{{ route('owner.tenants.index') }}" class="text-[11px] font-medium text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 whitespace-nowrap">
                    <span>{{ __('Manage All') }}</span>
                    <i class="fas fa-chevron-right text-[8px]"></i>
                </a>
            </div>

            <div class="m-[3px] overflow-x-auto flex-1">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Domain') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Expires') }}</th>
                            <th class="no-sort">{{ __('Status') }}</th>
                            <th class="no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTenants as $tenant)
                            @php
                                $tenantStatus = strtolower((string) ($tenant->status ?? 'inactive'));
                                $tenantStatusClass = match ($tenantStatus) {
                                    'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'suspended', 'banned' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'trial' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                                $tenantHost = $tenant->domain ?: ($tenant->slug ? ($tenant->slug . '.' . $platformDomain) : '—');
                                $expiryDate = $tenant->subscription_expires_at ? \Carbon\Carbon::parse($tenant->subscription_expires_at) : null;
                                $isExpiringSoon = $expiryDate && $tenantStatus === 'active' && $expiryDate->between(now(), now()->addDays(7));
                                $isExpired = $expiryDate && $expiryDate->isPast();
                            @endphp
                            <tr>
                                <td class="text-left">
                                    <a href="{{ route('owner.tenants.show', $tenant) }}" class="font-semibold text-slate-800 hover:text-blue-600">
                                        {{ $tenant->name }}
                                    </a>
                                </td>
                                <td class="text-left text-slate-600">{{ $tenantHost }}</td>
                                <td class="text-center">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-medium">
                                        {{ $tenant->plan->name ?? __('Unassigned') }}
                                    </span>
                                </td>
                                <td class="text-center num-tabular {{ $isExpired ? 'text-rose-600 font-semibold' : ($isExpiringSoon ? 'text-amber-600 font-semibold' : 'text-slate-600') }}">
                                    {{ $expiryDate ? $expiryDate->format('d M Y') : __('Lifetime') }}
                                </td>
                                <td class="text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-[4px] border text-[10px] font-semibold uppercase {{ $tenantStatusClass }}">
                                        {{ __(ucfirst($tenantStatus)) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}" class="inline">
                                        @csrf
                                        <button type="submit" title="{{ __('Login as ISP Admin') }}"
                                                class="h-[24px] px-2 rounded-[4px] bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-600 hover:text-white transition text-[10px] font-semibold inline-flex items-center gap-1 cursor-pointer">
                                            <i class="fas fa-arrow-right-to-bracket text-[8px]"></i>
                                            <span>{{ __('Admin') }}</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="owner-table-empty py-5 text-[12px] text-slate-400">
                                    {{ __('No tenants found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-auto px-3.5 py-2 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px] text-slate-500">
                <span class="num-tabular">{{ $activeTenants }} {{ __('Active') }} · {{ $expiringSoonTenants }} {{ __('Expiring in 7d') }}</span>
                <a href="{{ route('owner.tenants.index') }}" class="font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                    {{ __('View All Tenants') }} &rarr;
                </a>
            </div>
        </section>

        {{-- Right: Support Desk Queue (4 cols, matching chart row grid) --}}
        <section class="lg:col-span-4 bg-white rounded-lg border border-slate-200/90 p-3.5 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 border border-purple-100 inline-flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-headset text-[10px]"></i>
                    </span>
                    <h2 class="text-[13px] font-semibold text-slate-800 truncate">{{ __('Support Desk Queue') }}</h2>
                </div>
                <a href="{{ route('owner.tickets.index') }}" class="text-[11px] font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                    {{ __('View All') }}
                </a>
            </div>

            <div class="divide-y divide-slate-100 flex-1 flex flex-col justify-start">
                @forelse ($recentTickets as $ticket)
                    <div class="py-2 space-y-1 hover:bg-slate-50/70 px-1.5 rounded-md transition">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-[11px] font-semibold text-slate-500 num-tabular">#{{ $ticket->ticket_number }}</span>
                                @if($ticket->priority === 'urgent')
                                    <span class="px-1.5 py-0.5 rounded-[4px] text-[10px] font-semibold uppercase bg-rose-50 text-rose-700 border border-rose-200">{{ __('Urgent') }}</span>
                                @elseif($ticket->priority === 'high')
                                    <span class="px-1.5 py-0.5 rounded-[4px] text-[10px] font-semibold uppercase bg-amber-50 text-amber-700 border border-amber-200">{{ __('High') }}</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400 whitespace-nowrap">{{ $ticket->created_at->diffForHumans() }}</span>
                        </div>

                        <a href="{{ route('owner.tickets.show', $ticket) }}" class="font-semibold text-slate-800 hover:text-blue-600 text-[12px] block leading-snug truncate">
                            {{ $ticket->subject }}
                        </a>

                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span class="truncate max-w-[180px] text-slate-600">{{ $ticket->tenant->name ?? __('Tenant') }}</span>
                            <a href="{{ route('owner.tickets.show', $ticket) }}" class="text-blue-600 font-medium hover:underline inline-flex items-center gap-1 whitespace-nowrap">
                                <span>{{ __('Reply') }}</span>
                                <i class="fas fa-arrow-right text-[8px]"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="flex-1 flex flex-col items-center justify-center py-6 text-center text-slate-400 text-[12px]">
                        <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 inline-flex items-center justify-center mb-2">
                            <i class="fas fa-circle-check text-sm"></i>
                        </span>
                        <span class="font-medium text-slate-600">{{ __('No open tickets requiring review.') }}</span>
                        <span class="text-[11px] text-slate-400 mt-0.5">{{ __('All support requests are up to date.') }}</span>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Recent SaaS Invoices --}}
    <section class="bg-white rounded-lg border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 border border-amber-100 inline-flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-file-invoice-dollar text-[10px]"></i>
                </span>
                <h2 class="text-[13px] font-semibold text-slate-800 truncate">{{ __('Recent SaaS Invoices') }}</h2>
            </div>
            <a href="{{ route('owner.reports.revenue') }}" class="text-[11px] font-medium text-blue-600 hover:text-blue-700 whitespace-nowrap">
                {{ __('Revenue Report') }} &rarr;
            </a>
        </div>

        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th>{{ __('Invoice No') }}</th>
                        <th>{{ __('Tenant') }}</th>
                        <th>{{ __('Plan') }}</th>
                        <th>{{ __('Amount') }}</th>
                        <th>{{ __('Due') }}</th>
                        <th class="no-sort">{{ __('Status') }}</th>
                        <th>{{ __('Due Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentInvoices as $invoice)
                        @php
                            $invStatus = strtolower((string) ($invoice->status ?? 'unpaid'));
                            $invStatusClass = match ($invStatus) {
                                'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'partially_paid' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'overdue' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr>
                            <td class="text-center font-medium num-tabular">{{ $invoice->invoice_no ?? ('#' . $invoice->id) }}</td>
                            <td class="text-left">{{ $invoice->tenant->name ?? '—' }}</td>
                            <td class="text-left">{{ $invoice->plan->name ?? '—' }}</td>
                            <td class="text-right font-semibold num-tabular">@currency($invoice->amount ?? 0)</td>
                            <td class="text-right num-tabular">@currency($invoice->calculated_due ?? 0)</td>
                            <td class="text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-[4px] border text-[10px] font-semibold uppercase {{ $invStatusClass }}">
                                    {{ __(ucwords(str_replace('_', ' ', $invStatus))) }}
                                </span>
                            </td>
                            <td class="text-center num-tabular">{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="owner-table-empty py-5 text-[12px] text-slate-400">
                                {{ __('No SaaS invoices have been issued yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('revenueTrendChart');
        if (!canvas || typeof Chart === 'undefined') return;
        const ctx = canvas.getContext('2d');

        const mainFont = '"Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, sans-serif';
        Chart.defaults.font.family = mainFont;
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#64748b';

        const labels = @json($chartLabels);
        const revenueData = @json($chartRevenue);
        const tenantsData = @json($chartTenants);
        const currencyLabel = @json($currencyCode ?: $currencySymbol);

        const formatMoney = (value) => {
            const formatted = Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
            return currencyLabel ? (currencyLabel + ' ' + formatted) : formatted;
        };

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: currencyLabel ? ('Revenue (' + currencyLabel + ')') : 'Revenue',
                        data: revenueData,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 4,
                        pointBackgroundColor: '#2563eb',
                        yAxisID: 'y'
                    },
                    {
                        label: 'Tenants',
                        data: tenantsData,
                        borderColor: '#94a3b8',
                        borderDash: [4, 4],
                        tension: 0.35,
                        borderWidth: 1.5,
                        pointRadius: 2.5,
                        pointBackgroundColor: '#94a3b8',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { family: mainFont, size: 11, weight: '600' },
                        bodyFont: { family: mainFont, size: 11 },
                        padding: 8,
                        cornerRadius: 6,
                        callbacks: {
                            label: function (context) {
                                if (context.dataset.yAxisID === 'y') {
                                    return context.dataset.label + ': ' + formatMoney(context.parsed.y);
                                }
                                return context.dataset.label + ': ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: mainFont, size: 11 }, color: '#64748b' }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            font: { family: mainFont, size: 11 },
                            color: '#64748b',
                            callback: function (value) {
                                return formatMoney(value);
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: false,
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    });
</script>
@endpush
