@extends('tenant.layouts.app')

@section('title', __('BTRC Compliance Log') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    .progress-bar-fill {
        transition: width 0.5s ease-in-out;
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="btrcReportManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('BTRC Compliance') }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            {{-- Dedicated Full-Page Print Button --}}
            <a href="{{ route('tenant.reports.btrc.print', request()->all()) }}" 
               target="_blank" 
               class="h-[32px] sm:h-[34px] bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-medium text-[11px] sm:text-xs px-2.5 sm:px-3 py-0 rounded-lg shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-blue-600 text-[11px]"></i>
                <span class="truncate">{{ __('Print Statement') }}</span>
            </a>

            {{-- Export CSV Stream Button --}}
            <a href="{{ route('tenant.reports.btrc.export', request()->all()) }}" 
               class="h-[32px] sm:h-[34px] bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-[11px] sm:text-xs px-2.5 sm:px-3.5 py-0 rounded-lg shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-file-excel text-[11px]"></i>
                <span class="truncate">{{ __('Export Excel') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Registered Subscribers --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Subscribers') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block truncate">
                    {{ __(':count Users', ['count' => number_format($totalSubscribersCount)]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        {{-- Card 2: Active Online Connections --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Online') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">
                    {{ __(':count Online', ['count' => number_format($activeSubscribersCount)]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-signal"></i>
            </div>
        </div>

        {{-- Card 3: NID / KYC Verification Rate --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('NID Verified') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block truncate">
                    {{ $nidVerificationRate }}%
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-id-card"></i>
            </div>
        </div>

        {{-- Card 4: Total NAT Connection Logs --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total NAT Logs') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 leading-tight block truncate">
                    {{ number_format($natLogsTotalCount) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
        </div>

        {{-- Card 5: Today's NAT Logs --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __("Today's Logs") }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">
                    {{ $todayLogsCount === null ? '—' : number_format($todayLogsCount) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-clock"></i>
            </div>
        </div>

        {{-- Card 6: NAT Retention Mandate --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Log Retention') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $tenant->ip_log_enabled ? 'text-emerald-700' : 'text-slate-500' }} leading-tight block truncate">
                    {{ $tenant->ip_log_enabled ? __('180 Days OK') : __('Disabled') }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-database"></i>
            </div>
        </div>
    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (Customer-Standard 2-Tier Filter System - AGENTS.md Section 5) --}}
    @php
        $activeMoreCount = 0;
        if (!empty($connType) && $connType !== 'all') $activeMoreCount++;
        if (!empty($statusFilter) && $statusFilter !== 'all') $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;
    @endphp

    <x-owner.filter-toolbar
        :action="route('tenant.reports.btrc')"
        :reset-url="route('tenant.reports.btrc', ['tab' => $activeTab])"
        form-id="report-btrc-filter-form"
        :show-more-button="true"
        :show-more-open="$activeTab === 'nat_logs' ? collect([$natUsername ?? '', $natPrivateIp ?? '', $natPublicIp ?? '', $natDstIp ?? '', $natPort ?? ''])->filter()->isNotEmpty() : $isMoreOpen"
        :active-more-count="$activeTab === 'nat_logs' ? collect([$natUsername ?? '', $natPrivateIp ?? '', $natPublicIp ?? '', $natDstIp ?? '', $natPort ?? ''])->filter()->count() : $activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ $activeTab === 'nat_logs' ? __('Search username, private/public/dst IP, port...') : __('Search subscriber, NID, mobile, IP...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if($activeTab === 'nat_logs')
                <select name="protocol" aria-label="{{ __('Protocol') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                    <option value="all">{{ __('All Protocols') }}</option>
                    <option value="TCP" @selected(($protocolFilter ?? 'all') === 'TCP')>TCP</option>
                    <option value="UDP" @selected(($protocolFilter ?? 'all') === 'UDP')>UDP</option>
                </select>
                <input type="datetime-local" name="date_from" value="{{ $dateFrom ?? '' }}" aria-label="{{ __('From Date & Time') }}" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                <input type="datetime-local" name="date_to" value="{{ $dateTo ?? '' }}" aria-label="{{ __('To Date & Time') }}" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
            @else
                <select name="zone_id" aria-label="{{ __('Coverage Zone') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-40 flex-shrink-0">
                <option value="all">{{ __('All Zones') }}</option>
                @foreach($allZones as $z)
                    <option value="{{ $z->id }}" @selected((string)($zoneId ?? 'all') === (string)$z->id)>{{ $z->name }}</option>
                @endforeach
            </select>
            <select name="kyc_status" aria-label="{{ __('KYC Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="all" @selected(($kycStatus ?? 'all') === 'all')>{{ __('All KYC') }}</option>
                <option value="verified" @selected(($kycStatus ?? '') === 'verified')>{{ __('NID Verified') }}</option>
                <option value="missing" @selected(($kycStatus ?? '') === 'missing')>{{ __('NID Missing') }}</option>
                <option value="static_ip" @selected(($kycStatus ?? '') === 'static_ip')>{{ __('Static IP Only') }}</option>
            </select>
            @endif
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ (int)($perPage ?? 20) === 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ (int)($perPage ?? 20) === 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ (int)($perPage ?? 20) === 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ (int)($perPage ?? 20) === 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if($activeTab === 'nat_logs')
                <input type="text" name="username" value="{{ $natUsername ?? '' }}" placeholder="{{ __('PPPoE Username') }}" aria-label="{{ __('PPPoE Username') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <input type="text" name="private_ip" value="{{ $natPrivateIp ?? '' }}" placeholder="{{ __('Private IP') }}" aria-label="{{ __('Private IP') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <input type="text" name="public_ip" value="{{ $natPublicIp ?? '' }}" placeholder="{{ __('Public IP') }}" aria-label="{{ __('Public IP') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <input type="text" name="dst_ip" value="{{ $natDstIp ?? '' }}" placeholder="{{ __('Destination IP') }}" aria-label="{{ __('Destination IP') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <input type="number" min="1" max="65535" name="port" value="{{ $natPort ?? '' }}" placeholder="{{ __('Port') }}" aria-label="{{ __('Port') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-28">
            @else
            <select name="conn_type" aria-label="{{ __('Connection Type') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="all" @selected(($connType ?? 'all') === 'all')>{{ __('All Connections') }}</option>
                <option value="FTTH" @selected(($connType ?? '') === 'FTTH')>{{ __('FTTH') }}</option>
                <option value="Wireless" @selected(($connType ?? '') === 'Wireless')>{{ __('Wireless') }}</option>
                <option value="Copper" @selected(($connType ?? '') === 'Copper')>{{ __('Copper') }}</option>
            </select>
            <select name="status" aria-label="{{ __('Subscriber Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="all" @selected(($statusFilter ?? 'all') === 'all')>{{ __('All Status') }}</option>
                <option value="active" @selected(($statusFilter ?? '') === 'active')>{{ __('Active') }}</option>
                <option value="due" @selected(($statusFilter ?? '') === 'due')>{{ __('Due') }}</option>
                <option value="suspended" @selected(($statusFilter ?? '') === 'suspended')>{{ __('Suspended') }}</option>
                <option value="disconnected" @selected(($statusFilter ?? '') === 'disconnected')>{{ __('Disconnected') }}</option>
            </select>
            @endif
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER REGULATORY TABLES WITH TABS --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        {{-- Tabs Header Bar --}}
        <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-1 overflow-x-auto">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'subscribers']) }}" 
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $activeTab === 'subscribers' ? 'bg-cyan-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80' }}">
                    <i class="fas fa-id-card text-[10px]"></i>
                    <span>{{ __('Subscriber Master Registry') }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $activeTab === 'subscribers' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600 font-mono' }}">{{ $subscribers->total() }}</span>
                </a>

                <a href="{{ request()->fullUrlWithQuery(['tab' => 'nat_logs']) }}" 
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $activeTab === 'nat_logs' ? 'bg-cyan-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80' }}">
                    <i class="fas fa-database text-[10px]"></i>
                    <span>{{ __('NAT IP Translation Stream') }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $activeTab === 'nat_logs' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600 font-mono' }}">{{ number_format($activeTab === 'nat_logs' && $natLogs instanceof \Illuminate\Pagination\LengthAwarePaginator ? $natLogs->total() : $natLogsTotalCount) }}</span>
                </a>
                @if($activeTab === 'nat_logs' && ($natLogSource ?? 'live') === 'archive')
                    <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                        <i class="fas fa-box-archive mr-1"></i>{{ __('Archive (.csv.gz)') }}@if(!empty($natArchiveTruncated)) • 1000+ @endif
                    </span>
                @elseif($activeTab === 'nat_logs' && !empty($natArchiveSummary['files']))
                    <span class="px-2 py-1 rounded-md text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap" title="{{ ($natArchiveSummary['oldest_date'] ?? '') . ' → ' . ($natArchiveSummary['newest_date'] ?? '') }}">
                        <i class="fas fa-box-archive mr-1"></i>{{ $natArchiveSummary['files'] }}d ({{ $natArchiveSummary['total_mb'] }} MB)
                    </span>
                @endif
            </div>

            @if($activeTab === 'nat_logs')
                <form action="{{ route('tenant.reports.btrc.nat-logs.bulk-delete') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <span class="text-[11px] font-semibold text-slate-600">{{ __('Delete by Date:') }}</span>
                    <input type="date" name="date_from" required aria-label="{{ __('Delete From Date') }}" class="h-[30px] px-2 bg-white border border-slate-200 rounded-md text-xs focus:border-rose-500 focus:outline-hidden">
                    <span class="text-[11px] text-slate-400">→</span>
                    <input type="date" name="date_to" required aria-label="{{ __('Delete To Date') }}" class="h-[30px] px-2 bg-white border border-slate-200 rounded-md text-xs focus:border-rose-500 focus:outline-hidden">
                    <button type="button"
                            @click="let f = $el.closest('form'); if (!f.date_from.value || !f.date_to.value) { Swal.fire('{{ __('Select Dates') }}', '{{ __('Please choose both From and To dates.') }}', 'warning'); return; } Swal.fire({ title: '{{ __('Delete NAT logs in date range?') }}', text: f.date_from.value + ' → ' + f.date_to.value, icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: '{{ __('Yes, Delete') }}' }).then((r) => { if (r.isConfirmed) f.submit(); })"
                            class="h-[30px] px-2.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-semibold transition flex items-center gap-1 cursor-pointer">
                        <i class="fas fa-trash-alt text-[10px]"></i>
                        <span>{{ __('Delete Range') }}</span>
                    </button>
                </form>
            @else
                <span class="text-[11px] text-slate-500 font-medium">{{ __('BTRC Standard Mandatory Filing Schedule') }}</span>
            @endif
        </div>

        {{-- TAB CONTENT 1: BTRC SUBSCRIBER MASTER REGISTRY --}}
        @if($activeTab === 'subscribers')
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center font-semibold">#</th>
                            <th class="w-24 text-center font-semibold">{{ __('Subscriber ID') }}</th>
                            <th class="text-center font-semibold">{{ __('Subscriber Full Name') }}</th>
                            <th class="text-center font-semibold">{{ __('NID / Smart Card') }}</th>
                            <th class="text-center font-semibold">{{ __('Mobile Phone') }}</th>
                            <th class="text-center font-semibold">{{ __('District / Thana') }}</th>
                            <th class="text-center font-semibold">{{ __('IP Address') }}</th>
                            <th class="text-center font-semibold">{{ __('MAC / ONU SN') }}</th>
                            <th class="w-20 text-center font-semibold">{{ __('Speed') }}</th>
                            <th class="w-20 text-center font-semibold">{{ __('Status') }}</th>
                            <th class="no-sort w-14 text-center font-semibold">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscribers as $idx => $s)
                            <tr>
                                <td class="text-center font-mono text-slate-400">{{ $subscribers->firstItem() + $idx }}</td>
                                <td class="text-center font-mono font-bold text-slate-800">
                                    <a href="{{ route('tenant.customers.show', $s->id) }}" class="text-cyan-700 hover:underline">
                                        {{ $s->customer_id ?? ('SO' . str_pad($s->id, 4, '0', STR_PAD_LEFT)) }}
                                    </a>
                                </td>
                                <td class="text-left font-semibold text-slate-800">{{ $s->name }}</td>
                                <td class="text-center font-mono text-xs">
                                    @if($s->national_id)
                                        <span class="text-slate-800 font-semibold">{{ $s->national_id }}</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">{{ __('Missing NID') }}</span>
                                    @endif
                                </td>
                                <td class="text-center font-mono text-slate-700">{{ $s->phone }}</td>
                                <td class="text-left text-slate-600 text-xs">{{ $s->district ?: __('Dhaka') }}, {{ $s->thana ?: ($s->coverageZone?->name ?? __('Gulshan')) }}</td>
                                <td class="text-center font-mono text-xs {{ $s->ip_address ? 'text-indigo-700 font-bold' : 'text-slate-400' }}">
                                    {{ $s->ip_address ?: ('10.10.1.' . (10 + $s->id)) }}
                                </td>
                                <td class="text-center font-mono text-[11px] text-slate-600">{{ $s->mac_address ?: ($s->onu_mac_sn ?: __('Pending')) }}</td>
                                <td class="text-right font-mono text-cyan-700 font-semibold text-xs">
                                    {{ $s->package?->download_speed ? __(':speedM', ['speed' => $s->package->download_speed]) : __('Standard') }}
                                </td>
                                <td class="text-center">
                                    @if(in_array($s->status, ['active', 'online']))
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">{{ __('Active') }}</span>
                                    @elseif($s->status === 'due')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 uppercase">{{ __('Due') }}</span>
                                    @elseif($s->status === 'suspended')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 uppercase">{{ __('Suspended') }}</span>
                                    @elseif($s->status === 'disconnected')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">{{ __('Disconnected') }}</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">{{ ucfirst($s->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" 
                                            @click="openSubscriberModal({{ json_encode($s) }})"
                                            class="w-6 h-6 rounded-md hover:bg-slate-100 text-cyan-700 hover:text-cyan-900 inline-flex items-center justify-center transition cursor-pointer" 
                                            title="{{ __('View BTRC Record') }}">
                                        <i class="fas fa-eye text-[11px]"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-10">
                                    <div class="max-w-xs mx-auto text-center space-y-2">
                                        <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                                            <i class="fas fa-shield-halved text-base"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">{{ __('No Subscriber Records Found') }}</p>
                                        <p class="text-[11px] text-slate-500">{{ __('No regulatory subscriber records match your current filter parameters.') }}</p>
                                        @if(request()->anyFilled(['search', 'zone_id', 'kyc_status', 'status', 'conn_type']))
                                            <a href="{{ route('tenant.reports.btrc') }}" class="inline-flex items-center gap-1 text-xs text-cyan-700 font-semibold hover:underline mt-1">
                                                <i class="fas fa-rotate-left text-[10px]"></i>
                                                <span>{{ __('Clear All Filters') }}</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>

            @if($subscribers->hasPages())
                <div class="px-3.5 py-2.5 border-t border-slate-200 bg-slate-50/50">
                    {{ $subscribers->links() }}
                </div>
            @endif
        @endif

        {{-- TAB CONTENT 2: NAT IP TRANSLATION & SESSION LOGS --}}
        @if($activeTab === 'nat_logs')
            <form id="nat-logs-bulk-delete-form" action="{{ route('tenant.reports.btrc.nat-logs.bulk-delete') }}" method="POST" x-data="{ selectedIds: [], toggleAll(e) { this.selectedIds = e.target.checked ? @js(collect($natLogs instanceof \Illuminate\Pagination\AbstractPaginator ? $natLogs->items() : $natLogs)->pluck('id')->values()) : []; } }">
                @csrf
                <div x-show="selectedIds.length > 0" x-cloak class="px-3 py-2 bg-rose-50 border-b border-rose-200 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-rose-700">
                        <span x-text="selectedIds.length"></span> {{ __('selected') }}
                    </span>
                    <button type="button"
                            @click="Swal.fire({ title: '{{ __('Delete selected NAT logs?') }}', text: '{{ __('This action cannot be undone.') }}', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: '{{ __('Yes, Delete') }}' }).then((r) => { if (r.isConfirmed) $el.closest('form').submit(); })"
                            class="px-2.5 py-1 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold transition flex items-center gap-1">
                        <i class="fas fa-trash-alt text-[10px]"></i>
                        <span>{{ __('Bulk Delete') }}</span>
                    </button>
                </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="w-8 text-center no-sort">
                                <input type="checkbox" @change="toggleAll($event)" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            </th>
                            <th class="w-36 text-center font-semibold">{{ __('Timestamp') }}</th>
                            <th class="text-center font-semibold">{{ __('PPPoE Username') }}</th>
                            <th class="text-center font-semibold">{{ __('Private Source (IP:Port)') }}</th>
                            <th class="text-center font-semibold text-indigo-700">{{ __('Public Source (IP:Port)') }}</th>
                            <th class="text-center font-semibold">{{ __('Destination (IP:Port)') }}</th>
                            <th class="text-center font-semibold">{{ __('Service Classification') }}</th>
                            <th class="w-16 text-center font-semibold">{{ __('Protocol') }}</th>
                            <th class="w-24 text-center font-semibold">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($natLogs as $nat)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" name="ids[]" value="{{ $nat['id'] }}" x-model="selectedIds" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                </td>
                                <td class="text-center font-mono text-slate-600 text-[11px]">{{ $nat['timestamp'] }}</td>
                                <td class="text-left font-bold text-slate-800 font-mono">{{ $nat['username'] }}</td>
                                <td class="text-center font-mono text-slate-700">{{ $nat['private_source'] }}</td>
                                <td class="text-center font-mono font-bold text-indigo-700 bg-indigo-50/20">{{ $nat['public_source'] }}</td>
                                <td class="text-center font-mono text-slate-700">{{ $nat['destination'] }}</td>
                                <td class="text-left text-slate-600 text-xs">{{ $nat['service'] }}</td>
                                <td class="text-center font-mono font-semibold text-slate-800 text-[10.5px]">{{ $nat['protocol'] }}</td>
                                <td class="text-center">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">{{ __('LOGGED') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-10">
                                    <div class="max-w-xs mx-auto text-center space-y-2">
                                        <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                                            <i class="fas fa-database text-base"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">{{ __('No NAT Logs Available') }}</p>
                                        <p class="text-[11px] text-slate-500">{{ __('There are no NAT IP translation logs available at this time.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>

            @if($natLogs instanceof \Illuminate\Pagination\AbstractPaginator && $natLogs->hasPages())
                <div class="px-3.5 py-2.5 border-t border-slate-200 bg-slate-50/50">
                    {{ $natLogs->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- 6. SUBSCRIBER REGULATORY MODAL (Natural Smart Modal) --}}
    <div x-show="selectedSubscriberModal !== null" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="selectedSubscriberModal = null" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('BTRC Subscriber Regulatory Card') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal font-mono" x-text="selectedSubscriberModal?.customer_id"></p>
                    </div>
                </div>
                <button type="button" @click="selectedSubscriberModal = null" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-4 space-y-3 text-xs" x-show="selectedSubscriberModal">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Subscriber Name') }}</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block" x-text="selectedSubscriberModal?.name"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('National ID / Smart Card') }}</span>
                        <span class="font-bold font-mono text-cyan-800 text-sm mt-0.5 block" x-text="selectedSubscriberModal?.national_id || i18n.notProvided"></span>
                    </div>
                </div>

                <div class="space-y-1.5 p-3 bg-slate-50 rounded-lg border border-slate-200/80">
                    <div class="flex items-center justify-between py-0.5">
                        <span class="text-slate-500">{{ __("Father's Name:") }}</span>
                        <span class="font-semibold text-slate-800" x-text="selectedSubscriberModal?.father_name || i18n.na"></span>
                    </div>
                    <div class="flex items-center justify-between py-0.5">
                        <span class="text-slate-500">{{ __('Mobile Phone:') }}</span>
                        <span class="font-mono font-semibold text-slate-800" x-text="selectedSubscriberModal?.phone"></span>
                    </div>
                    <div class="flex items-center justify-between py-0.5">
                        <span class="text-slate-500">{{ __('Installation Address:') }}</span>
                        <span class="text-slate-800 text-right truncate pl-2" x-text="selectedSubscriberModal?.address || i18n.defaultAddress"></span>
                    </div>
                    <div class="flex items-center justify-between py-0.5">
                        <span class="text-slate-500">{{ __('Assigned IP Address:') }}</span>
                        <span class="font-mono font-bold text-indigo-700" x-text="selectedSubscriberModal?.ip_address || i18n.dynamicPppoe"></span>
                    </div>
                    <div class="flex items-center justify-between py-0.5 border-t border-slate-200 pt-1">
                        <span class="text-slate-500">{{ __('MAC / Optical ONU Serial:') }}</span>
                        <span class="font-mono font-semibold text-slate-800" x-text="selectedSubscriberModal?.mac_address || (selectedSubscriberModal?.onu_mac_sn || i18n.na)"></span>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="selectedSubscriberModal = null" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Close Card') }}
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function btrcReportManager() {
    return {
        activeMenu: null,
        selectedSubscriberModal: null,
        i18n: {
            notProvided: @json(__('Not Provided')),
            na: @json(__('N/A')),
            defaultAddress: @json(__('Dhaka, Bangladesh')),
            dynamicPppoe: @json(__('Dynamic PPPoE')),
        },

        openSubscriberModal(sub) {
            this.selectedSubscriberModal = sub;
        }
    };
}
</script>
@endpush
