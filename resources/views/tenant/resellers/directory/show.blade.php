@extends('tenant.layouts.app')

@section('title', $reseller->name . ' - ' . __('Reseller Dashboard'))

@section('content')
<div class="space-y-3">
    {{-- 1. Compact Header Card --}}
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            @if($reseller->profile_photo_path)
                <img src="{{ asset('storage/' . $reseller->profile_photo_path) }}" alt="{{ $reseller->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
            @elseif($reseller->logo_path)
                <img src="{{ asset('storage/' . $reseller->logo_path) }}" alt="{{ $reseller->name }}" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
            @else
                <span class="w-9 h-9 rounded-lg bg-cyan-50 border border-cyan-200/80 text-cyan-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-user-tie text-sm"></i>
                </span>
            @endif
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate">{{ $reseller->name }}</h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $reseller->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        {{ ucfirst($reseller->status) }}
                    </span>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 shrink-0">
            <a href="{{ route('tenant.resellers.edit', $reseller->id) }}"
               class="h-[34px] px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-pen text-[10px]"></i>
                <span>{{ __('Edit') }}</span>
            </a>
            <a href="{{ route('tenant.resellers.index') }}"
               class="h-[34px] px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. Global 6-Card KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Wallet Balance') }}</div>
                <div class="text-sm font-bold font-mono text-emerald-600 truncate">@currency((float) $reseller->wallet_balance)</div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fas fa-wallet text-xs"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Customers') }}</div>
                <div class="text-sm font-bold font-mono text-slate-800 truncate">{{ $totalCustomers }}</div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0"><i class="fas fa-users text-xs"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Online') }}</div>
                <div class="text-sm font-bold font-mono text-emerald-600 truncate">{{ $onlineCustomers }} / {{ $activeCustomers }}</div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fas fa-signal text-xs"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Due Users') }}</div>
                <div class="text-sm font-bold font-mono text-rose-600 truncate">{{ $dueCustomers }}</div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0"><i class="fas fa-exclamation-circle text-xs"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Monthly Bill') }}</div>
                <div class="text-sm font-bold font-mono text-slate-800 truncate">@currency($totalMonthlyRevenue)</div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="fas fa-chart-line text-xs"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Panel Status') }}</div>
                <div class="text-xs font-bold uppercase {{ strtoupper((string)$reseller->panel_billing_status) === 'EXPIRED' ? 'text-rose-600' : 'text-emerald-600' }} truncate">
                    {{ $reseller->panel_billing_status ?: 'ACTIVE' }}
                </div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0"><i class="fas fa-shield-alt text-xs"></i></span>
        </div>
    </div>

    {{-- 3. Main Dashboard Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Left 2 Columns --}}
        <div class="lg:col-span-2 space-y-3">
            {{-- Basic Information & Identity --}}
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700 flex items-center gap-2">
                        <i class="fas fa-id-card text-cyan-600"></i>
                        {{ __('Basic Information & Identity') }}
                    </h2>
                    <span class="text-[11px] font-mono font-bold text-slate-500">{{ $reseller->code }}</span>
                </div>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Contact Person') }}</span><span class="font-semibold text-slate-800">{{ $reseller->contact_person ?: '—' }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Mobile') }}</span><span class="font-mono font-semibold text-slate-800">{{ $reseller->mobile ?: '—' }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Email') }}</span><span class="font-semibold text-slate-800">{{ $reseller->email ?: '—' }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('ID Card (NID / Passport)') }}</span><span class="font-mono font-semibold text-slate-800">{{ $reseller->nid_number ?: '—' }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Prefix') }}</span><span class="font-mono font-semibold text-slate-800">{{ $reseller->prefix ?: '—' }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Address') }}</span><span class="font-semibold text-slate-800">{{ $reseller->address ?: '—' }}</span></div>
                </div>
            </div>

            {{-- Billing & Subscription Charges --}}
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                    <i class="fas fa-file-invoice-dollar text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Billing & Subscription Charges') }}</h2>
                </div>
                <div class="p-4 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Billing Type') }}</span><span class="font-semibold text-slate-800">{{ $reseller->billing_type }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Commission Rate') }}</span><span class="font-mono font-semibold text-slate-800">{{ $reseller->commission_rate }}%</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Credit Limit') }}</span><span class="font-mono font-semibold text-slate-800">@currency((float) $reseller->credit_limit)</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Software & Hosting') }}</span><span class="font-mono font-bold text-slate-800">@currency((float) $reseller->monthly_panel_charge)</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Per SMS Selling Price') }}</span><span class="font-mono font-bold text-slate-800">@currency((float) ($reseller->sms_charge ?? 0))</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('SMS per Customer') }}</span><span class="font-mono font-bold text-slate-800">{{ $reseller->sms_per_customer ?? 4 }}</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Service Charge') }}</span><span class="font-mono font-bold text-slate-800">@currency((float) ($reseller->service_charge ?? 0))</span></div>
                    <div><span class="text-slate-400 block text-[10px] uppercase font-bold">{{ __('Panel Expiry Date') }}</span><span class="font-mono font-semibold text-slate-800">{{ $reseller->panel_expiry_date ? $reseller->panel_expiry_date->format('d M Y') : __('Unlimited') }}</span></div>
                </div>
            </div>

            {{-- Recent Wholesale Invoices --}}
            <div class="bg-white rounded-md border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700 flex items-center gap-2">
                        <i class="fas fa-receipt text-cyan-600"></i>
                        {{ __('Recent Wholesale Invoices') }}
                    </h2>
                </div>
                <div class="m-[3px] overflow-x-auto">
                    <table class="saas-table w-full">
                        <thead>
                            <tr>
                                <th class="text-center">{{ __('Invoice #') }}</th>
                                <th class="text-center">{{ __('Month') }}</th>
                                <th class="text-center">{{ __('Amount') }}</th>
                                <th class="text-center">{{ __('Due') }}</th>
                                <th class="text-center no-sort">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentInvoices as $inv)
                                <tr>
                                    <td class="text-center font-mono font-bold text-slate-800 whitespace-nowrap">{{ $inv->invoice_no }}</td>
                                    <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $inv->billing_month ? \Carbon\Carbon::parse($inv->billing_month)->format('M Y') : '—' }}</td>
                                    <td class="text-right font-mono font-semibold text-slate-800 whitespace-nowrap">@currency((float) $inv->amount)</td>
                                    <td class="text-right font-mono font-bold text-rose-600 whitespace-nowrap">@currency((float) $inv->due_amount)</td>
                                    <td class="text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ strtoupper((string)$inv->payment_status) === 'PAID' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $inv->payment_status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-xs text-slate-400 py-4">{{ __('No invoices found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column --}}
        <div class="space-y-3">
            {{-- Branding & Media --}}
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                    <i class="fas fa-image text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Branding & Media') }}</h2>
                </div>
                <div class="p-4 grid grid-cols-2 gap-3">
                    <div class="text-center">
                        <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5">{{ __('Logo') }}</div>
                        <div class="h-24 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-center p-2 overflow-hidden">
                            @if($reseller->logo_path)
                                <img src="{{ asset('storage/' . $reseller->logo_path) }}" class="max-h-full max-w-full object-contain">
                            @else
                                <i class="fas fa-image text-slate-300 text-xl"></i>
                            @endif
                        </div>
                    </div>
                    <div class="text-center">
                        <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5">{{ __('Photo') }}</div>
                        <div class="h-24 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-center p-2 overflow-hidden">
                            @if($reseller->profile_photo_path)
                                <img src="{{ asset('storage/' . $reseller->profile_photo_path) }}" class="max-h-full max-w-full object-contain rounded">
                            @else
                                <i class="fas fa-user text-slate-300 text-xl"></i>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Staff & Operators --}}
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700 flex items-center gap-2">
                        <i class="fas fa-user-shield text-cyan-600"></i>
                        {{ __('Portal Staff') }}
                    </h2>
                    <span class="text-[11px] font-mono font-bold text-slate-500">{{ $staffCount }}</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($staffList as $st)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $st->name }}</div>
                                <div class="text-[11px] text-slate-400 truncate">{{ $st->email }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-4 text-center text-xs text-slate-400">{{ __('No portal staff.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
