@extends('tenant.layouts.app')

@section('title', __('Payment Gateway Settings') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    <style>
        [x-cloak] { display: none !important; }
    </style>
@endpush

@section('content')
<div class="space-y-3" x-data="paymentGatewayManager()" @scroll.window="closeActionMenu()" @resize.window="closeActionMenu()" @keydown.escape.window="closeActionMenu(); detailsModalOpen = false; editModalOpen = false; addModalOpen = false;">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-pink-50 text-pink-600 border border-pink-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-credit-card"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Payment Gateways') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
            <button type="button"
                    @click="addModalOpen = true"
                    class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[10px] sm:text-xs"></i>
                <span class="truncate">{{ __('Add Gateway') }}</span>
            </button>
            <button type="button"
                    @click="runTest(activeGateway || { slug: 'bkash' })"
                    class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plug text-slate-500 text-[10px] sm:text-xs"></i>
                <span class="truncate">{{ __('Test API') }}</span>
            </button>
            <a href="{{ route('tenant.finance.gateway-transactions') }}" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-receipt text-[10px] sm:text-xs"></i>
                <span class="truncate">{{ __('Transactions') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Active Channels --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Channels') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">
                    {{ __(':count Gateways', ['count' => $stats['active_channels']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-toggle-on"></i>
            </div>
        </div>

        {{-- Card 2: bKash Mode --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('bKash Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-pink-600 leading-tight block truncate">
                    {{ $stats['bkash_mode'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-pink-200 bg-pink-50 text-pink-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-mobile-screen"></i>
            </div>
        </div>

        {{-- Card 3: Nagad Mode --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Nagad Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-orange-600 leading-tight block truncate">
                    {{ $stats['nagad_mode'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-orange-200 bg-orange-50 text-orange-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-mobile-screen"></i>
            </div>
        </div>

        {{-- Card 4: Total Gateway Collections --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Online Collected') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    @currency($stats['total_collected'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        {{-- Card 5: Successful Payments --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Successful') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-600 leading-tight block truncate">
                    {{ __(':count TXNs', ['count' => number_format($stats['successful_tx'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        {{-- Card 6: Failed / Expired --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Failed / Dropped') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block truncate">
                    {{ __(':count TXNs', ['count' => number_format($stats['failed_tx'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    {{-- 3. TOP-LEVEL VIEW SWITCHER (Gateways Table vs Logs) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-3 pt-2 gap-2 overflow-x-auto">
            <div class="flex items-center gap-1">
                <button type="button"
                        @click="activeView = 'gateways'"
                        class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                        :class="activeView === 'gateways' ? 'bg-white text-cyan-700 border-cyan-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                    <i class="fas fa-table-list text-cyan-600 text-xs"></i>
                    <span>{{ __('Payment Gateway Registry') }}</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-mono">{{ $gatewayRegistry->count() }}</span>
                </button>

                <button type="button"
                        @click="activeView = 'logs'"
                        class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                        :class="activeView === 'logs' ? 'bg-white text-blue-700 border-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                    <i class="fas fa-list-check text-blue-600 text-xs"></i>
                    <span>{{ __('Gateway Logs & Webhooks (:count)', ['count' => $logs->total()]) }}</span>
                </button>
            </div>
        </div>

        <div class="p-3 sm:p-4 space-y-3">
            {{-- VIEW 1: GATEWAY REGISTRY TABLE --}}
            <div x-show="activeView === 'gateways'" class="space-y-3">
                {{-- Filter Toolbar --}}
                <form method="GET" action="{{ route('tenant.settings.payment-gateways') }}" class="flex flex-col md:flex-row md:items-center gap-2 bg-slate-50/70 p-2.5 rounded-lg border border-slate-200/80">
                    <div class="relative flex-1 min-w-[200px]">
                        <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                        <input type="text" name="gw_search" value="{{ $gwSearch }}" placeholder="{{ __('Search gateway or provider...') }}"
                               class="w-full h-[34px] pl-8 pr-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <select name="gw_mode" aria-label="{{ __('Environment Mode') }}" class="h-[34px] w-full md:w-36 px-2.5 rounded-lg bg-white border border-slate-200 text-xs text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                        <option value="">{{ __('All Environments') }}</option>
                        <option value="live" @selected($gwMode === 'live')>{{ __('Live') }}</option>
                        <option value="sandbox" @selected($gwMode === 'sandbox')>{{ __('Sandbox') }}</option>
                        <option value="manual" @selected($gwMode === 'manual')>{{ __('Manual') }}</option>
                    </select>
                    <select name="gw_status" aria-label="{{ __('Status') }}" class="h-[34px] w-full md:w-32 px-2.5 rounded-lg bg-white border border-slate-200 text-xs text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="active" @selected($gwStatus === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected($gwStatus === 'inactive')>{{ __('Inactive') }}</option>
                    </select>
                    <div class="flex items-center gap-1.5">
                        <button type="submit" class="h-[34px] px-3.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition cursor-pointer whitespace-nowrap">{{ __('Filter') }}</button>
                        <a href="{{ route('tenant.settings.payment-gateways') }}" class="h-[34px] px-3.5 rounded-lg bg-slate-200/80 hover:bg-slate-300/80 text-slate-700 text-xs font-semibold inline-flex items-center justify-center transition whitespace-nowrap">{{ __('Reset') }}</a>
                    </div>
                </form>

                {{-- Standard Master Table Shell (m-[3px] around overflow-x-auto) --}}
                <div class="rounded-md border border-slate-200 bg-white overflow-hidden">
                    <div class="m-[3px] overflow-x-auto">
                        <table class="saas-table w-full">
                            <thead>
                                <tr>
                                    <th class="text-center w-10 no-sort">#</th>
                                    <th class="text-center no-sort">{{ __('Logo') }}</th>
                                    <th class="text-center">{{ __('Gateway') }}</th>
                                    <th class="text-center">{{ __('Category') }}</th>
                                    <th class="text-center">{{ __('Environment') }}</th>
                                    <th class="text-center">{{ __('Fee') }}</th>
                                    <th class="text-center">{{ __('Credentials') }}</th>
                                    <th class="text-center">{{ __('Last Test') }}</th>
                                    <th class="text-center no-sort">{{ __('Status') }}</th>
                                    <th class="text-center no-sort">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($gatewayRegistry as $gw)
                                    <tr class="whitespace-nowrap">
                                        <td class="text-center font-mono text-xs text-slate-500">{{ $loop->iteration }}</td>
                                        <td class="text-center">
                                            <span class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 inline-flex items-center justify-center overflow-hidden">
                                                @if(!empty($gw['logo_url']))
                                                    <img src="{{ $gw['logo_url'] }}" alt="{{ $gw['name'] }}" class="w-6 h-6 object-contain">
                                                @elseif($gw['slug'] === 'bkash')
                                                    <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#e2136e]" fill="currentColor" aria-hidden="true"><path d="M3 4l9 5-3 7L3 4zm9 5l9-2-6 9-3-7zm-3 7l6 0-4 5-2-5z"/></svg>
                                                @elseif($gw['slug'] === 'nagad')
                                                    <svg viewBox="0 0 24 24" class="w-4 h-4" aria-hidden="true"><circle cx="12" cy="13" r="7.5" fill="none" stroke="#f97316" stroke-width="3"/><path d="M11 4c2 2 4 4 2 7-1-2-3-2-2-7z" fill="#ef4444"/></svg>
                                                @elseif($gw['slug'] === 'rocket')
                                                    <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#8b21aa]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2L15 22l-4-9-9-4 20-7z"/></svg>
                                                @elseif($gw['slug'] === 'card')
                                                    <svg viewBox="0 0 24 24" class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                                @elseif($gw['slug'] === 'bank_qr')
                                                    <i class="fas fa-qrcode text-teal-600 text-sm"></i>
                                                @else
                                                    <i class="fas fa-credit-card text-blue-600 text-sm"></i>
                                                @endif
                                            </span>
                                        </td>
                                        <td class="text-left font-semibold text-slate-800">{{ $gw['name'] }}</td>
                                        <td class="text-left text-xs text-slate-600">{{ $gw['category'] }}</td>
                                        <td class="text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $gw['mode'] === 'live' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($gw['mode'] === 'manual' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                                {{ $gw['mode'] }}
                                            </span>
                                        </td>
                                        <td class="text-right font-mono text-xs text-slate-800">{{ number_format((float) $gw['fee_value'], 2) }}%</td>
                                        <td class="text-center">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $gw['configured'] ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                                {{ $gw['configured'] ? __('Configured') : __('Setup needed') }}
                                            </span>
                                        </td>
                                        <td class="text-center text-xs text-slate-600">{{ $gw['last_test'] }}</td>
                                        <td class="text-center">
                                            @if($gw['is_active'])
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ __('Active') }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>{{ __('Inactive') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                    @click.stop="openActionMenu($event, {{ Js::from($gw) }})"
                                                    aria-label="{{ __('Actions for :name', ['name' => $gw['name']]) }}"
                                                    class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center transition cursor-pointer">
                                                <i class="fas fa-ellipsis-v text-xs"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-6 text-xs text-slate-500">{{ __('No payment gateways matched your filters.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div x-show="activeView === 'logs'" x-cloak class="space-y-3">
                
                {{-- Search & Multi-Filter Bar --}}
                <x-owner.filter-toolbar
                    :action="route('tenant.settings.payment-gateways')"
                    :reset-url="route('tenant.settings.payment-gateways', ['tab' => 'logs'])"
                    :search-placeholder="__('Search by Txn ID, customer name, mobile...')"
                    :show-per-page="false"
                >
                    <x-slot:primary>
                        <input type="hidden" name="tab" value="logs">

                        <div class="w-full md:w-44 flex-shrink-0">
                            <select name="gateway" aria-label="{{ __('Gateway') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                                <option value="all">{{ __('All Gateways') }}</option>
                                <option value="bkash" {{ $gatewayFilter === 'bkash' ? 'selected' : '' }}>{{ __('bKash PGW') }}</option>
                                <option value="nagad" {{ $gatewayFilter === 'nagad' ? 'selected' : '' }}>{{ __('Nagad PGW') }}</option>
                                <option value="bank" {{ $gatewayFilter === 'bank' ? 'selected' : '' }}>{{ __('Bank / QR') }}</option>
                            </select>
                        </div>

                        <div class="w-full md:w-40 flex-shrink-0">
                            <select name="status" aria-label="{{ __('Status') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                                <option value="all">{{ __('All Statuses') }}</option>
                                <option value="SUCCESS" {{ $statusFilter === 'SUCCESS' ? 'selected' : '' }}>{{ __('Success') }}</option>
                                <option value="PENDING" {{ $statusFilter === 'PENDING' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                                <option value="FAILED" {{ $statusFilter === 'FAILED' ? 'selected' : '' }}>{{ __('Failed') }}</option>
                            </select>
                        </div>
                    </x-slot:primary>
                </x-owner.filter-toolbar>

                {{-- Master Compact Table (<table class="saas-table">) --}}
                <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                    <div class="m-[3px] overflow-x-auto">
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th class="w-10 text-center font-semibold">#</th>
                                    <th class="w-36 text-center font-semibold">{{ __('Transaction #') }}</th>
                                    <th class="w-28 text-center font-semibold">{{ __('Gateway') }}</th>
                                    <th class="text-center font-semibold">{{ __('Customer / Reference') }}</th>
                                    <th class="w-32 text-center font-semibold">{{ __('Amount') }}</th>
                                    <th class="w-28 text-center font-semibold">{{ __('Status') }}</th>
                                    <th class="w-36 text-center font-semibold">{{ __('Date & Time') }}</th>
                                    <th class="w-16 text-center no-sort font-semibold">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $idx => $log)
                                    <tr>
                                        <td class="text-center font-mono text-slate-500">
                                            {{ ($logs->currentPage() - 1) * $logs->perPage() + $idx + 1 }}
                                        </td>
                                        <td class="text-center font-mono font-bold text-cyan-700">
                                            {{ $log->transaction_id ?? $log->gateway_trx_id ?? ('TXN-' . $log->id) }}
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border {{ $log->gateway_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }} whitespace-nowrap">
                                                <span>{{ $log->gateway_badge['label'] ?? ucfirst($log->gateway) }}</span>
                                            </span>
                                        </td>
                                        <td class="text-left text-slate-800 text-xs font-medium">
                                            {{ $log->customer?->name ?? __('Online Subscriber') }}
                                        </td>
                                        <td class="text-right font-mono font-bold text-emerald-600">
                                            @currency($log->amount)
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $log->status_badge['class'] ?? 'bg-emerald-50 text-emerald-700 border-emerald-200' }} whitespace-nowrap">
                                                <span>{{ $log->status_badge['label'] ?? __($log->status) }}</span>
                                            </span>
                                        </td>
                                        <td class="text-center font-mono text-slate-600 text-xs">
                                            {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, h:i A') : '—' }}
                                        </td>
                                        <td class="text-center">
                                            <button type="button" 
                                                    @click="viewTransactionDetails({{ json_encode($log) }})"
                                                    class="h-[28px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-md text-xs font-semibold border border-cyan-200 transition inline-flex items-center justify-center gap-1 mx-auto cursor-pointer">
                                                <i class="fas fa-eye text-[10px]"></i>
                                                <span>{{ __('View') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-slate-400 text-xs">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                                    <i class="fas fa-receipt text-base"></i>
                                                </div>
                                                <span class="text-xs font-semibold text-slate-600">{{ __('No Gateway Transactions Found') }}</span>
                                                <p class="text-[11px] text-slate-400 mt-1">{{ __('Online transactions processed via bKash, Nagad, and Bank QR will appear here.') }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($logs->hasPages())
                        <div class="p-3 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between">
                            <span class="text-xs text-slate-500 font-mono">
                                {{ __('Showing :from to :to of :total entries', ['from' => $logs->firstItem(), 'to' => $logs->lastItem(), 'total' => $logs->total()]) }}
                            </span>
                            <div>
                                {{ $logs->links() }}
                            </div>
                        </div>
                    @endif
                </div>

            </div>

        </div>

    </div>

    {{-- MODAL: VIEW TRANSACTION DETAILS --}}
    <div x-show="txDetailsModalOpen" 
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden" @click.away="txDetailsModalOpen = false">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Gateway Transaction Details') }}</h3>
                        <span class="text-[10.5px] text-slate-500 font-normal font-mono" x-text="activeTx?.transaction_id || activeTx?.gateway_trx_id"></span>
                    </div>
                </div>
                <button type="button" @click="txDetailsModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-lg border border-slate-200/80">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Transaction ID') }}</span>
                        <span class="font-mono font-bold text-slate-800 text-xs" x-text="activeTx?.transaction_id || activeTx?.gateway_trx_id || i18n.na"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Gateway Status') }}</span>
                        <span class="font-bold uppercase text-xs" :class="activeTx?.status === 'SUCCESS' ? 'text-emerald-600' : 'text-rose-600'" x-text="activeTx?.status_badge?.label || activeTx?.status"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Amount') }}</span>
                        <span class="font-mono font-bold text-emerald-600 text-sm" x-text="`${currencySymbol}${activeTx?.amount || '0.00'}`"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Gateway Method') }}</span>
                        <span class="font-bold uppercase text-slate-800 text-xs" x-text="activeTx?.gateway_badge?.label || activeTx?.gateway"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Customer / Reference') }}</label>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-slate-800 font-medium" x-text="activeTx?.customer?.name || i18n.onlineSubscriber"></div>
                </div>

                <template x-if="activeTx?.payload || activeTx?.gateway_response">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Raw Gateway Payload') }}</label>
                        <pre class="p-3 bg-slate-900 text-cyan-300 rounded-lg font-mono text-[10.5px] overflow-x-auto max-h-40 leading-relaxed" x-text="formatJson(activeTx?.payload || activeTx?.gateway_response)"></pre>
                    </div>
                </template>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end">
                <button type="button" @click="txDetailsModalOpen = false" class="h-[34px] py-0 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- 4. GLOBAL FLOATING 3-DOT ACTION DRAWER (Outside table, ip_pools pattern) --}}
    <div x-show="actionMenuOpen" x-cloak
         @click.outside="closeActionMenu()"
         :style="`top: ${menuTop}px; left: ${menuLeft}px;`"
         class="fixed z-50 w-44 rounded-xl bg-white border border-slate-200 shadow-xl py-1 text-xs">
        <button type="button" @click="openDetails(activeGateway)" class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-circle-info text-blue-600 w-4"></i>
            <span>{{ __('View Details') }}</span>
        </button>
        <button type="button" x-show="activeGateway?.can_test" @click="runTest(activeGateway)" class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-plug text-cyan-600 w-4"></i>
            <span>{{ __('Test Connection') }}</span>
        </button>
        <button type="button" @click="toggleGatewayStatus(activeGateway)" class="w-full px-3 py-2 text-left text-amber-700 hover:bg-amber-50 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-toggle-on w-4"></i>
            <span x-text="activeGateway?.is_active ? '{{ __('Disable') }}' : '{{ __('Enable') }}'"></span>
        </button>
        <button type="button" @click="openEdit(activeGateway)" class="w-full px-3 py-2 text-left text-slate-700 hover:bg-slate-50 flex items-center gap-2 border-t border-slate-100 cursor-pointer">
            <i class="fas fa-pen text-emerald-600 w-4"></i>
            <span>{{ __('Edit Gateway') }}</span>
        </button>
    </div>

    {{-- 5. VIEW DETAILS MODAL --}}
    <div x-show="detailsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[1px]">
        <div @click.outside="detailsModalOpen = false" class="w-full max-w-md rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden text-xs">
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800" x-text="(activeGateway?.name || '') + ' — {{ __('Details') }}'"></h3>
                <button type="button" @click="detailsModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-4 space-y-2.5">
                <div class="grid grid-cols-2 gap-2.5 bg-slate-50 p-3 rounded-lg border border-slate-200">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Environment') }}</span>
                        <span class="font-bold uppercase text-slate-800" x-text="activeGateway?.mode"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Fee') }}</span>
                        <span class="font-bold font-mono text-slate-800" x-text="(activeGateway?.fee_value ?? 0) + '%'"></span>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg">
                    <template x-for="(val, label) in (activeGateway?.summary || {})" :key="label">
                        <div class="px-3 py-2 flex items-center justify-between gap-3">
                            <span class="text-slate-500 font-medium" x-text="label"></span>
                            <span class="font-mono font-semibold text-slate-800 truncate" x-text="val"></span>
                        </div>
                    </template>
                </div>
            </div>
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" @click="detailsModalOpen = false; openEdit(activeGateway)" class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs rounded-lg cursor-pointer">{{ __('Edit Gateway') }}</button>
                <button type="button" @click="detailsModalOpen = false" class="h-[34px] px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg cursor-pointer">{{ __('Close') }}</button>
            </div>
        </div>
    </div>

    {{-- 6. EDIT GATEWAY MODAL (Light Professional Design, Live bKash Untouched) --}}
    <div x-show="editModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-[2px]">
        <div @click.outside="editModalOpen = false" class="w-full max-w-2xl rounded-xl bg-white border border-slate-200 shadow-2xl overflow-hidden text-xs max-h-[90vh] flex flex-col">
            <div class="px-5 py-3.5 bg-white border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-cyan-50 border border-cyan-100 text-cyan-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-sliders text-xs"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-800 truncate" x-text="'{{ __('Configure') }}: ' + (activeGateway?.name || '')"></h3>
                        <p class="text-[11px] text-slate-500 truncate">{{ __('Update credentials, fee, mode & gateway logo') }}</p>
                    </div>
                </div>
                <button type="button" @click="editModalOpen = false" aria-label="{{ __('Close') }}" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer"><i class="fas fa-times"></i></button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                {{-- Current Logo Preview Bar --}}
                <div class="flex items-center gap-3 p-2.5 rounded-lg bg-slate-50 border border-slate-200/80" x-show="activeGateway">
                    <span class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden flex-shrink-0">
                        <template x-if="activeGateway?.logo_url">
                            <img :src="activeGateway.logo_url" :alt="activeGateway.name" class="w-8 h-8 object-contain">
                        </template>
                        <template x-if="!activeGateway?.logo_url">
                            <i class="fas fa-image text-slate-400 text-sm"></i>
                        </template>
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-800" x-text="activeGateway?.name"></p>
                        <p class="text-[10.5px] text-slate-500" x-text="activeGateway?.logo_url ? '{{ __('Custom logo active — upload below to replace') }}' : '{{ __('Using default icon — upload PNG/JPG/WEBP below') }}'"></p>
                    </div>
                </div>
                {{-- bKash Form --}}
                <form x-show="editSlug === 'bkash'" action="{{ route('tenant.settings.payment-gateways.bkash') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-pink-50/60 border border-pink-100">
                        <span class="font-bold text-pink-900">{{ __('bKash Tokenized Checkout API') }}</span>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $bkashSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-pink-600">
                            <span class="font-bold text-slate-800">{{ __('Enabled') }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Environment Mode *') }}</label>
                            <select name="mode" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                                <option value="sandbox" @selected($bkashSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($bkashSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Number') }}</label>
                            <input type="text" name="merchant_number" value="{{ $bkashSettings['merchant_number'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('App Key *') }}</label>
                            <input type="text" name="app_key" value="{{ $bkashSettings['app_key'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('App Secret *') }}</label>
                            <input type="password" name="app_secret" value="{{ $bkashSettings['app_secret'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Username *') }}</label>
                            <input type="text" name="username" value="{{ $bkashSettings['username'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Password *') }}</label>
                            <input type="password" name="password" value="{{ $bkashSettings['password'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $bkashSettings['fee_value'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Min') }}</label>
                                <input type="number" step="1" name="min_amount" value="{{ $bkashSettings['min_amount'] }}" class="h-[34px] w-full px-2.5 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Max') }}</label>
                                <input type="number" step="1" name="max_amount" value="{{ $bkashSettings['max_amount'] }}" class="h-[34px] w-full px-2.5 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="h-[34px] w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-4 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-pink-600 hover:bg-pink-700 text-white font-bold cursor-pointer">{{ __('Save bKash Settings') }}</button>
                    </div>
                </form>

                {{-- Nagad Form --}}
                <form x-show="editSlug === 'nagad'" action="{{ route('tenant.settings.payment-gateways.nagad') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-orange-50/60 border border-orange-100">
                        <span class="font-bold text-orange-900">{{ __('Nagad Direct Payment Gateway') }}</span>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $nagadSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-orange-600">
                            <span class="font-bold text-slate-800">{{ __('Enabled') }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Environment Mode *') }}</label>
                            <select name="mode" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                                <option value="sandbox" @selected($nagadSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($nagadSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant ID *') }}</label>
                            <input type="text" name="merchant_id" value="{{ $nagadSettings['merchant_id'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Account Number') }}</label>
                            <input type="text" name="merchant_phone" value="{{ $nagadSettings['merchant_phone'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $nagadSettings['fee_value'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Nagad PGW Public Key *') }}</label>
                            <textarea name="public_key" rows="3" class="w-full p-2 rounded-lg border border-slate-200 bg-slate-50 font-mono text-[11px]">{{ $nagadSettings['public_key'] }}</textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Private Key *') }}</label>
                            <textarea name="private_key" rows="3" class="w-full p-2 rounded-lg border border-slate-200 bg-slate-50 font-mono text-[11px]">{{ $nagadSettings['private_key'] }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="h-[34px] w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-4 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold cursor-pointer">{{ __('Save Nagad Settings') }}</button>
                    </div>
                </form>

                {{-- Rocket Form --}}
                <form x-show="editSlug === 'rocket'" action="{{ route('tenant.settings.payment-gateways.rocket') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-purple-50/60 border border-purple-100">
                        <span class="font-bold text-purple-900">{{ __('Rocket (DBBL) Payment Gateway') }}</span>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $rocketSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-purple-600">
                            <span class="font-bold text-slate-800">{{ __('Enabled') }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Rocket Merchant Number') }}</label>
                            <input type="text" name="merchant_number" value="{{ $rocketSettings['merchant_number'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant Name') }}</label>
                            <input type="text" name="merchant_name" value="{{ $rocketSettings['merchant_name'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Environment Mode') }}</label>
                            <select name="mode" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                                <option value="sandbox" @selected($rocketSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($rocketSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $rocketSettings['fee_value'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="h-[34px] w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-4 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-purple-700 hover:bg-purple-800 text-white font-bold cursor-pointer">{{ __('Save Rocket Settings') }}</button>
                    </div>
                </form>

                {{-- Card / SSLCommerz Form --}}
                <form x-show="editSlug === 'card'" action="{{ route('tenant.settings.payment-gateways.card') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-indigo-50/60 border border-indigo-100">
                        <span class="font-bold text-indigo-900">{{ __('Card / SSLCommerz Gateway') }}</span>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $cardSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-indigo-600">
                            <span class="font-bold text-slate-800">{{ __('Enabled') }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Store ID') }}</label>
                            <input type="text" name="store_id" value="{{ $cardSettings['store_id'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Store Password') }}</label>
                            <input type="password" name="store_password" value="{{ $cardSettings['store_password'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Environment Mode') }}</label>
                            <select name="mode" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                                <option value="sandbox" @selected($cardSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($cardSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $cardSettings['fee_value'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="h-[34px] w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-4 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">{{ __('Save Card Settings') }}</button>
                    </div>
                </form>

                {{-- Bank & QR Form --}}
                <form x-show="editSlug === 'bank_qr'" action="{{ route('tenant.settings.payment-gateways.bank-qr') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-teal-50/60 border border-teal-100">
                        <span class="font-bold text-teal-900">{{ __('Corporate Bank Transfer & Bangla QR') }}</span>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $bankQrSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-teal-600">
                            <span class="font-bold text-slate-800">{{ __('Enabled') }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Bank Name *') }}</label>
                            <input type="text" name="bank_name" value="{{ $bankQrSettings['bank_name'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Account Title / Name *') }}</label>
                            <input type="text" name="account_name" value="{{ $bankQrSettings['account_name'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Account Number *') }}</label>
                            <input type="text" name="account_number" value="{{ $bankQrSettings['account_number'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Branch Name') }}</label>
                            <input type="text" name="branch_name" value="{{ $bankQrSettings['branch_name'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Routing Number') }}</label>
                            <input type="text" name="routing_number" value="{{ $bankQrSettings['routing_number'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Bangla QR Merchant Number') }}</label>
                            <input type="text" name="bangla_qr_number" value="{{ $bankQrSettings['bangla_qr_number'] }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="h-[34px] w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-4 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold cursor-pointer">{{ __('Save Bank & QR Settings') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 7. ADD GATEWAY MODAL (Light Professional Design) --}}
    <div x-show="addModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-[2px]">
        <div @click.outside="addModalOpen = false" class="w-full max-w-lg rounded-xl bg-white border border-slate-200 shadow-2xl overflow-hidden text-xs">
            <div class="px-5 py-3.5 bg-white border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-plus text-xs"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Add Payment Gateway') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('Add a payment channel with logo and fee settings') }}</p>
                    </div>
                </div>
                <button type="button" @click="addModalOpen = false" aria-label="{{ __('Close') }}" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form action="{{ route('tenant.settings.payment-gateways.store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-3.5" x-data="{ addName: '', addSlug: '', slugTouched: false }">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Name *') }}</label>
                        <input type="text" name="name" x-model="addName" @input="if (!slugTouched) addSlug = addName.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '')" required placeholder="e.g. Rocket, Upay, Card" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/15 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Slug *') }}</label>
                        <input type="text" name="slug" x-model="addSlug" @input="slugTouched = true" required placeholder="e.g. rocket, upay, card" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white font-mono focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/15 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Category *') }}</label>
                        <select name="category" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="mfs">MFS (Mobile Banking)</option>
                            <option value="card">Card / PGW</option>
                            <option value="bank">Bank / QR</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Environment Mode *') }}</label>
                        <select name="mode" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="sandbox">Sandbox</option>
                            <option value="live">Live</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Merchant / Account No') }}</label>
                        <input type="text" name="merchant_number" placeholder="01XXXXXXXXX" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white font-mono focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Fee (%)') }}</label>
                        <input type="number" step="0.01" name="fee_value" value="1.50" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white font-mono focus:border-cyan-500 focus:outline-hidden">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Gateway Logo (PNG / JPG / WEBP)') }}</label>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50/70 text-xs file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:bg-cyan-50 file:text-cyan-700 file:font-semibold hover:file:bg-cyan-100 cursor-pointer">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Instructions') }}</label>
                    <input type="text" name="instructions" placeholder="{{ __('Optional checkout instructions') }}" class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer pt-1">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded text-cyan-600">
                    <span class="font-bold text-slate-700">{{ __('Enable immediately in Customer Portal') }}</span>
                </label>
                <div class="px-5 py-3 -mx-5 -mb-3.5 bg-slate-50/80 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="addModalOpen = false" class="h-[34px] px-4 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold shadow-xs cursor-pointer">{{ __('Save Gateway') }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function paymentGatewayManager() {
    return {
        activeTab: '{{ $tab }}',
        activeView: '{{ $tab === "logs" ? "logs" : "gateways" }}',
        actionMenuOpen: false,
        menuTop: 0,
        menuLeft: 0,
        activeGateway: null,
        detailsModalOpen: false,
        editModalOpen: false,
        addModalOpen: false,
        editSlug: '',
        openActionMenu(event, gw) {
            const rect = event.currentTarget.getBoundingClientRect();
            const menuWidth = 176;
            const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
            const top = Math.min(rect.bottom + 6, window.innerHeight - 170);
            this.activeGateway = gw;
            this.menuLeft = left;
            this.menuTop = top;
            this.actionMenuOpen = true;
        },
        closeActionMenu() {
            this.actionMenuOpen = false;
        },
        openDetails(gw) {
            this.activeGateway = gw;
            this.closeActionMenu();
            this.detailsModalOpen = true;
        },
        openEdit(gw) {
            this.activeGateway = gw;
            this.editSlug = gw?.slug || '';
            this.closeActionMenu();
            this.editModalOpen = true;
        },
        runTest(gw) {
            this.closeActionMenu();
            if (gw?.slug === 'bkash') return this.testBkashConnection();
            if (gw?.slug === 'nagad') return this.testNagadConnection();
            return this.testBankQr();
        },
        async toggleGatewayStatus(gw) {
            this.closeActionMenu();
            if (!gw?.slug) return;
            const url = `{{ url('/admin/settings/payment-gateways/toggle') }}/${gw.slug}`;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                }
            } catch (err) {
                console.error('Toggle failed', err);
            }
        },
        searchQuery: '{{ addslashes($search) }}',
        showBkashSecret: false,
        showBkashPass: false,
        isTestingBkash: false,
        txDetailsModalOpen: false,
        activeTx: null,
        currencySymbol: @js($currencySymbol ?? '৳'),
        i18n: {
            webhookUrl: @js(__('Webhook URL')),
            callbackUrl: @js(__('Callback URL')),
            na: @js(__('N/A')),
            onlineSubscriber: @js(__('Online Subscriber')),
            noPayload: @js(__('No Payload')),
            copiedToast: @js(__(':label copied to clipboard!')),
            copiedTitle: @js(__('Copied!')),
            copiedText: @js(__(':label copied to clipboard.')),
            copiedAlert: @js(__(':label copied: :text')),
            bankQrActiveTitle: @js(__('Bangla QR & Bank Info Active')),
            bankQrActiveText: @js(__('Official company bank deposit credentials and Bangla QR details are configured and ready for customer invoice display.')),
            bkashSuccessTitle: @js(__('bKash Handshake Successful!')),
            bkashFailedTitle: @js(__('bKash Connection Failed')),
            bkashNetworkError: @js(__('Network error while connecting to bKash API.')),
            nagadSuccessTitle: @js(__('Nagad Handshake Valid!')),
            nagadFailedTitle: @js(__('Nagad Verification Failed')),
            nagadNetworkError: @js(__('Network error while testing Nagad connection.')),
        },

        viewTransactionDetails(tx) {
            this.activeTx = tx;
            this.txDetailsModalOpen = true;
        },

        formatJson(str) {
            if (!str) return this.i18n.noPayload;
            try {
                const parsed = typeof str === 'string' ? JSON.parse(str) : str;
                return JSON.stringify(parsed, null, 2);
            } catch(e) {
                return str;
            }
        },

        copyText(text, label) {
            navigator.clipboard.writeText(text).then(() => {
                if (window.Toast) {
                    Toast.fire({
                        icon: 'success',
                        title: this.i18n.copiedToast.replace(':label', label)
                    });
                } else if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.copiedTitle,
                        text: this.i18n.copiedText.replace(':label', label),
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    alert(this.i18n.copiedAlert.replace(':label', label).replace(':text', text));
                }
            }).catch(err => {
                console.error("Copy failed", err);
            });
        },

        testBankQr() {
            Swal.fire({
                icon: 'info',
                title: this.i18n.bankQrActiveTitle,
                text: this.i18n.bankQrActiveText,
                confirmButtonColor: '#0d9488'
            });
        },

        async testBkashConnection() {
            this.isTestingBkash = true;
            try {
                const form = document.querySelector("form[action*='payment-gateways/bkash']");
                const formData = new FormData(form);
                
                const res = await fetch("{{ route('tenant.settings.payment-gateways.test.bkash') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        app_key: formData.get('app_key'),
                        app_secret: formData.get('app_secret'),
                        username: formData.get('username'),
                        password: formData.get('password'),
                        mode: formData.get('mode')
                    })
                });

                const data = await res.json();
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: this.i18n.bkashSuccessTitle,
                            text: data.message,
                            confirmButtonColor: '#ec4899',
                        });
                    } else {
                        alert(data.message);
                    }
                } else {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.bkashFailedTitle,
                            text: data.message,
                            confirmButtonColor: '#e11d48',
                        });
                    } else {
                        alert(data.message);
                    }
                }
            } catch (err) {
                console.error("bKash test error", err);
                alert(this.i18n.bkashNetworkError);
            } finally {
                this.isTestingBkash = false;
            }
        },

        async testNagadConnection() {
            try {
                const form = document.querySelector("form[action*='payment-gateways/nagad']");
                const formData = new FormData(form);
                
                const res = await fetch("{{ route('tenant.settings.payment-gateways.test.nagad') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        merchant_id: formData.get('merchant_id'),
                        public_key: formData.get('public_key'),
                        private_key: formData.get('private_key'),
                        mode: formData.get('mode')
                    })
                });

                const data = await res.json();
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: this.i18n.nagadSuccessTitle,
                            text: data.message,
                            confirmButtonColor: '#ea580c',
                        });
                    } else {
                        alert(data.message);
                    }
                } else {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.nagadFailedTitle,
                            text: data.message,
                            confirmButtonColor: '#e11d48',
                        });
                    } else {
                        alert(data.message);
                    }
                }
            } catch (err) {
                console.error("Nagad test error", err);
                alert(this.i18n.nagadNetworkError);
            }
        }
    }
}
</script>
@endpush
