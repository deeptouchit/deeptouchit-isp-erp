@extends('tenant.layouts.app')

@section('title', (auth()->user()?->reseller_id !== null ? (__('Available Packages & Rates') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('Reseller Portal'))) : (__('Internet Packages & Plans') . ' - ' . ($tenant->company_name ?? $tenant->name))))

@push('styles')
@if(auth()->user()?->reseller_id !== null)
{{-- Page-specific CSS --}}
@endif
@if(auth()->user()?->reseller_id === null)
{{-- Page-specific CSS --}}
@endif
@endpush

@section('content')
@if(auth()->user()?->reseller_id !== null)
<div class="space-y-3" x-data="packageManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A: Icon + Title + Action buttons ONLY - Strictly No Subtitles) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-boxes-stacked"></i>
            </div>
            <h1 class="text-sm font-bold text-slate-800 tracking-tight">{{ __('Available Packages') }}</h1>
        </div>
        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap sm:flex-nowrap justify-start sm:justify-end">
            <a href="{{ route('tenant.network.packages.print', request()->query()) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-print text-slate-500 text-xs"></i>
                <span>{{ __('Print Statement') }}</span>
            </a>
            <a href="{{ route('tenant.network.packages.export', request()->query()) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-file-csv text-slate-500 text-xs"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        
        {{-- Card 1: Total Assigned Plans --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Available Packages') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-800 leading-tight block truncate">
                    {{ number_format($stats['total_assigned_plans']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
        </div>

        {{-- Card 2: Commission Rate --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Commission Rate') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">
                    {{ number_format($stats['commission_rate'], 1) }}%
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-percent"></i>
            </div>
        </div>

        {{-- Card 3: Active Subscribers --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Subscribers') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    {{ number_format($stats['active_subscribers']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        {{-- Card 4: Total Retail MRR --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Monthly Billed') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 leading-tight block truncate">
                    @currency($stats['total_retail_mrr'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-money-bill-trend-up"></i>
            </div>
        </div>

        {{-- Card 5: Total Estimated Monthly Margin --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Profit') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">
                    @currency($stats['total_monthly_profit'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        {{-- Card 6: Wholesale Cost --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Admin Share') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-700 leading-tight block truncate">
                    @currency($stats['total_wholesale_cost'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

    </div>

    @include('tenant.network.packages_filters', ['filterRoute' => 'tenant.network.packages'])

    {{-- 4. MASTER COMPACT TABLE (AGENTS.md Rule 2.D: Compact .saas-table with Bandwidth Breakdown) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th scope="col" class="w-10 text-center font-semibold no-sort">#</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Package Profile') }}</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Download') }}</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Upload') }}</th>
                        <th scope="col" class="text-center font-semibold no-sort">{{ __('Validity') }}</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Retail Rate') }}</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Wholesale Cost') }}</th>
                        <th scope="col" class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $pkg)
                        @php
                            $profileName = $pkg->name ?: ($pkg->mikrotik_profile ?: $pkg->package_name);
                            $retail = (float) $pkg->price;
                            $cost = $reseller->calculateResellerCost($retail);
                        @endphp
                        <tr>
                            <td class="text-center font-mono">{{ $packages->firstItem() + $loop->index }}</td>
                            <td class="text-left font-semibold text-cyan-800">{{ $profileName }}</td>
                            <td class="text-center font-mono text-blue-700" data-sort-value="{{ $pkg->download_speed }}">
                                @if(filled($pkg->download_speed))
                                    {{ is_numeric($pkg->download_speed) ? __(':speed Mbps', ['speed' => (float) $pkg->download_speed]) : $pkg->download_speed }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="text-center font-mono text-teal-700" data-sort-value="{{ $pkg->upload_speed }}">
                                @if(filled($pkg->upload_speed))
                                    {{ is_numeric($pkg->upload_speed) ? __(':speed Mbps', ['speed' => (float) $pkg->upload_speed]) : $pkg->upload_speed }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="text-center font-mono text-slate-700">
                                @if(filled($pkg->validity_days))
                                    {{ is_numeric($pkg->validity_days) ? $pkg->validity_days . ' ' . __(ucfirst(strtolower($pkg->validity_unit ?: 'days'))) : $pkg->validity_days }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="text-right font-mono font-bold text-slate-900" data-sort-value="{{ $retail }}">
                                @currency($retail)
                            </td>
                            <td class="text-right font-mono text-slate-700" data-sort-value="{{ $cost }}">
                                @currency($cost)
                            </td>
                            <td class="text-center">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from([
                                            'id' => $pkg->id,
                                            'name' => $profileName,
                                            'speed' => $pkg->download_speed
                                        ]) }}, $event)" 
                                        aria-label="{{ __('Package actions') }}"
                                        class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition flex items-center justify-center mx-auto cursor-pointer">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                                <i class="fas fa-boxes-stacked text-3xl text-slate-300 mb-2 block"></i>
                                <span>{{ __('No internet packages match your filters.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($packages->hasPages())
            <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between text-xs">
                <div>
                    {{ __('Showing :first to :last of :total packages', ['first' => $packages->firstItem(), 'last' => $packages->lastItem(), 'total' => $packages->total()]) }}
                </div>
                <div>
                    {{ $packages->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu !== null" 
         x-cloak 
         @click.outside="activeMenu = null"
         :style="menuPos"
         class="fixed z-50 w-48 bg-white rounded-lg border border-slate-200 shadow-xl py-1 text-xs text-slate-700 font-medium space-y-0.5"
         style="display: none;">
        
        <button type="button" 
                @click="fetchPackageDetails(activeMenuItem.id); activeMenu = null" 
                class="w-full px-3 py-1.5 text-left hover:bg-slate-50 hover:text-cyan-700 flex items-center gap-2 cursor-pointer transition">
            <i class="fas fa-circle-info text-cyan-600 w-4"></i>
            <span>{{ __('View Details') }}</span>
        </button>
    </div>

    {{-- 6. MODAL: NATURAL SOFT PACKAGE DETAILS MODAL (AGENTS.md Rule 3) --}}
    <div x-show="showPkgModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         x-cloak>
        <div @click.outside="showPkgModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6">
            
            {{-- Soft Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Package Specifications & Rates') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="pkgData?.mikrotik_profile || pkgData?.package_name || @js(__('Package'))"></p>
                    </div>
                </div>
                <button type="button" @click="showPkgModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Body --}}
            <div class="p-4 space-y-3" x-show="pkgData">
                
                <!-- Financial Margin Banner -->
                <div class="grid grid-cols-3 gap-2">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-center">
                        <span class="text-[10px] uppercase font-medium text-slate-500 block">{{ __('Retail Rate') }}</span>
                        <span class="text-sm font-bold font-mono text-slate-900" x-text="formatMoney(pkgData?.price)"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-center">
                        <span class="text-[10px] uppercase font-medium text-slate-500 block">{{ __('Wholesale Cost') }}</span>
                        <span class="text-sm font-bold font-mono text-slate-600" x-text="formatMoney(pkgData?.wholesale_cost)"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-center">
                        <span class="text-[10px] uppercase font-medium text-emerald-700 block">{{ __('Your Margin') }}</span>
                        <span class="text-sm font-bold font-mono text-emerald-700" x-text="formatMoney(pkgData?.profit_margin)"></span>
                    </div>
                </div>

                <!-- Speed Breakdown -->
                <div class="space-y-1.5">
                    <h4 class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Bandwidth & Speed Caps') }}</h4>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('Download Speed') }}</span>
                            <span class="font-bold font-mono text-cyan-800" x-text="formatSpeed(pkgData?.download_speed)"></span>
                        </div>
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('Upload Speed') }}</span>
                            <span class="font-bold font-mono text-cyan-800" x-text="formatSpeed(pkgData?.upload_speed)"></span>
                        </div>
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('BDIX Speed') }}</span>
                            <span class="font-bold font-mono text-purple-700" x-text="formatSpeed(pkgData?.bdix_speed ?? pkgData?.download_speed)"></span>
                        </div>
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('YouTube Cache') }}</span>
                            <span class="font-bold font-mono text-rose-700" x-text="formatSpeed(pkgData?.youtube_speed ?? pkgData?.download_speed)"></span>
                        </div>
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('Facebook CDN') }}</span>
                            <span class="font-bold font-mono text-indigo-700" x-text="formatSpeed(pkgData?.facebook_speed ?? pkgData?.download_speed)"></span>
                        </div>
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <span class="text-[10px] text-slate-500 block">{{ __('Validity') }}</span>
                            <span class="font-bold font-mono text-slate-800" x-text="formatValidity()"></span>
                        </div>
                    </div>
                </div>

                <!-- Subscribers & Revenue Projection -->
                <div class="p-3 rounded-lg bg-cyan-50/50 border border-cyan-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700">{{ __('Active Subscribers') }}:</span>
                        <span class="font-mono font-bold text-cyan-900" x-text="@js(__(':count users')).replace(':count', pkgData?.active_subscribers ?? 0)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700">{{ __('Total Monthly Revenue') }}:</span>
                        <span class="font-mono font-bold text-slate-900" x-text="formatMoney(pkgData?.total_revenue)"></span>
                    </div>
                    <div class="flex items-center justify-between border-t border-cyan-100 pt-1">
                        <span class="font-bold text-emerald-800">{{ __('Your Estimated Monthly Margin') }}:</span>
                        <span class="font-mono font-bold text-emerald-700 text-sm" x-text="formatMoney(pkgData?.total_profit)"></span>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end">
                <button type="button" 
                        @click="showPkgModal = false" 
                        class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

</div>
@else
@php
    $isMoreOpen = request()->filled('ip_pool_id') || request()->filled('active');
    $activeMoreCount = (request()->filled('ip_pool_id') ? 1 : 0) + (request()->filled('active') ? 1 : 0);
@endphp

<div class="space-y-3" 
     x-data="packagesIndexManager()"
     @scroll.window="activeMenuPkg = null" 
     @resize.window="activeMenuPkg = null">

    <!-- Toast Notification -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200': toast.type === 'info'
         }"
         style="display: none;">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-blue-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center font-bold text-xs sm:text-sm shadow-xs flex-shrink-0">
                <i class="fas fa-boxes-stacked"></i>
            </div>
            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Internet Packages') }}</h2>
        </div>

        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <!-- Import from MikroTik Button -->
            <button type="button" 
                    @click="showImportModal = true"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-3 rounded-lg border border-purple-200 bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold text-[11px] sm:text-xs shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-cloud-arrow-down text-purple-600 text-[11px]"></i>
                <span class="truncate">{{ __('Import MikroTik') }}</span>
            </button>

            <!-- Routers Fleet Button -->
            <a href="{{ route('tenant.network.mikrotik') }}"
               class="h-[32px] sm:h-[34px] px-2 sm:px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] sm:text-xs shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-server text-slate-500 text-[11px]"></i>
                <span class="truncate">{{ __('Routers') }}</span>
            </a>

            <!-- Add Package Button -->
            <a href="{{ route('tenant.network.packages.create') }}"
               class="h-[32px] sm:h-[34px] px-2 sm:px-3.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[10px]"></i>
                <span class="truncate">{{ __('Add Package') }}</span>
            </a>
        </div>
    </div>

    <!-- 2. Ultra-Compact KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Total Plans -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Plans') }}</span>
                <span class="text-[13px] font-bold text-slate-800 tracking-tight font-mono leading-tight block">{{ number_format($totalPackages) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-[10px] border border-slate-200 flex-shrink-0">
                <i class="fas fa-box"></i>
            </div>
        </div>

        <!-- Metric 2: Active Plans -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Active Plans') }}</span>
                <span class="text-[13px] font-bold text-emerald-600 tracking-tight font-mono leading-tight block">{{ number_format($activePackages) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>

        <!-- Metric 3: PPPoE Plans -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-blue-700 uppercase tracking-wider block truncate">{{ __('PPPoE Plans') }}</span>
                <span class="text-[13px] font-bold text-blue-700 tracking-tight font-mono leading-tight block">{{ number_format($pppoePackages) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] border border-blue-100 flex-shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
        </div>

        <!-- Metric 4: Hotspot Plans -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Hotspot Plans') }}</span>
                <span class="text-[13px] font-bold text-amber-700 tracking-tight font-mono leading-tight block">{{ number_format($hotspotPackages) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-wifi"></i>
            </div>
        </div>

        <!-- Metric 5: Avg Price -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('Avg Monthly Price') }}</span>
                <span class="text-[13px] font-bold text-purple-700 tracking-tight font-mono leading-tight block">@currency($avgPrice)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-tag"></i>
            </div>
        </div>

        <!-- Metric 6: Fleet Synced -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __('Fleet Synced') }}</span>
                <span class="text-[13px] font-bold text-indigo-700 tracking-tight font-mono leading-tight block">{{ number_format($syncedPackages) }}/{{ $totalPackages }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] border border-indigo-100 flex-shrink-0">
                <i class="fas fa-cloud-arrow-up"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System) -->
    <x-owner.filter-toolbar
        :action="route('tenant.network.packages')"
        :reset-url="route('tenant.network.packages')"
        form-id="packages-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none transition-colors duration-150" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search packages') }}" placeholder="{{ __('Search package name, profile, IP, notes...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-rose-500 transition cursor-pointer" title="{{ __('Clear Search') }}">
                    <i class="fas fa-times-circle text-xs"></i>
                </button>
            </div>
            <div class="w-full md:w-44 flex-shrink-0">
                <select name="router_id" aria-label="{{ __('Filter by Router') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Fleet Routers') }}</option>
                    @foreach($routers as $r)
                        <option value="{{ $r->id }}" {{ (string)request('router_id') === (string)$r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full md:w-36 flex-shrink-0">
                <select name="service_type" aria-label="{{ __('Filter by Service') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Services') }}</option>
                    <option value="pppoe" {{ request('service_type') === 'pppoe' ? 'selected' : '' }}>{{ __('PPPoE Profile') }}</option>
                    <option value="hotspot" {{ request('service_type') === 'hotspot' ? 'selected' : '' }}>{{ __('Hotspot Profile') }}</option>
                    <option value="static" {{ request('service_type') === 'static' ? 'selected' : '' }}>{{ __('Static IP') }}</option>
                </select>
            </div>
            <div class="w-full md:w-28 flex-shrink-0">
                <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                    <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                    <option value="30" {{ request('per_page', 20) == 30 ? 'selected' : '' }}>30 / {{ __('page') }}</option>
                    <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                    <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                </select>
            </div>
        </x-slot:primary>
        <x-slot:secondary>
            <div class="w-full sm:w-44 flex-shrink-0">
                <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                </select>
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Compact Table (Strictly .saas-table Standard) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-xs">
        
        <div class="px-3.5 py-2 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <span class="font-normal text-slate-700 text-xs flex items-center gap-1.5">
                <i class="fas fa-list text-slate-400 text-xs"></i>
                <span>{{ __('Bandwidth Packages & Profile Directory') }}</span>
            </span>
            <span class="text-[11px] text-slate-500 font-mono font-normal">
                {{ __('Total :count Packages', ['count' => $packages->total()]) }}
            </span>
        </div>

        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Code') }}</th>
                        <th class="text-center font-semibold">{{ __('Package Name') }}</th>
                        <th class="text-center font-semibold">{{ __('MikroTik Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Bandwidth (Down/Up)') }}</th>
                        <th class="text-center font-semibold">{{ __('Monthly Price') }}</th>
                        <th class="text-center font-semibold">{{ __('Service Type') }}</th>
                        <th class="text-center font-semibold">{{ __('Fleet Router / IP Pool') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="text-slate-700">
                    @forelse($packages as $index => $pkg)
                        <tr class="{{ !$pkg->is_active ? 'opacity-70' : '' }}" draggable="true" data-package-row data-package-id="{{ $pkg->id }}">
                            
                            <!-- 1. Serial # (Center Align) -->
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ $packages->firstItem() + $index }}
                            </td>

                            <!-- 2. Package Code -->
                            <td class="text-center font-mono text-xs whitespace-nowrap">{{ $pkg->code ?: '—' }}</td>

                            <!-- 3. Commercial Package Name -->
                            <td class="text-left whitespace-nowrap">
                                <a href="{{ route('tenant.network.packages.edit', $pkg->id) }}"
                                   class="font-semibold text-slate-900 hover:text-cyan-600 transition inline-flex items-center gap-1.5"
                                   title="{{ __('Click to Edit Package') }}">
                                    <span>{{ $pkg->package_name ?: $pkg->name }}</span>
                                    @if($pkg->code)
                                        <span class="text-[10px] font-mono text-slate-400 font-normal">({{ $pkg->code }})</span>
                                    @endif
                                </a>
                            </td>

                            <!-- 4. MikroTik Profile Name -->
                            <td class="text-left font-mono text-xs whitespace-nowrap">{{ $pkg->mikrotik_profile ?: $pkg->name ?: '—' }}</td>

                            <!-- 3. Bandwidth Speeds (Center Align) -->
                            <td class="text-center font-mono whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] bg-slate-100 text-slate-700 border border-slate-200">
                                    <i class="fas fa-arrow-down text-cyan-600 text-[9px]"></i>
                                    <span class="font-bold text-cyan-800">{{ $pkg->download_speed ?: '0' }}M</span>
                                    <span class="text-slate-400">/</span>
                                    <i class="fas fa-arrow-up text-purple-600 text-[9px]"></i>
                                    <span class="font-bold text-purple-800">{{ $pkg->upload_speed ?: '0' }}M</span>
                                </span>
                            </td>

                            <!-- 4. Monthly Price (Right Align - Accounting Standard) -->
                            <td class="text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                @currency($pkg->price)
                            </td>

                            <!-- 5. Service Type (Center Align) -->
                            <td class="text-center whitespace-nowrap">
                                @if($pkg->service_type === 'pppoe')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fas fa-network-wired text-[8px]"></i>
                                        <span>{{ __('PPPoE') }}</span>
                                    </span>
                                @elseif($pkg->service_type === 'hotspot')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fas fa-wifi text-[8px]"></i>
                                        <span>{{ __('Hotspot') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        <span>{{ __('Static IP') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 6. Fleet Router / IP Pool (Left Align) -->
                            <td class="text-left whitespace-nowrap">
                                <div class="flex items-center gap-1.5 flex-nowrap">
                                    @if($pkg->router)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-cyan-50 text-cyan-700 border border-cyan-200">
                                            <i class="fas fa-server text-[8px]"></i>
                                            <span>{{ $pkg->router->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-xs">{{ __('All Routers') }}</span>
                                    @endif

                                    @if($pkg->ipPool || $pkg->remote_address)
                                        <span class="text-slate-300">/</span>
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-purple-50 text-purple-700 border border-purple-200 font-mono">
                                            <i class="fas fa-layer-group text-[8px]"></i>
                                            <span>{{ $pkg->remote_address ?: $pkg->ipPool?->name }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- 7. Status (Center Align) -->
                            <td class="text-center whitespace-nowrap">
                                @if($pkg->is_active)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ __('Active') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>{{ __('Disabled') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 8. Actions (Center Align, Floating 3-Dot) -->
                            <td class="w-10 text-center whitespace-nowrap">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($pkg) }}, $event)" 
                                        class="w-6 h-6 mx-auto rounded-lg hover:bg-slate-200 text-slate-500 hover:text-cyan-700 transition cursor-pointer flex items-center justify-center text-[10px]"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px] pointer-events-none"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-10 text-center">
                                <div class="max-w-md mx-auto space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 mx-auto flex items-center justify-center text-base border border-cyan-100 shadow-xs">
                                        <i class="fas fa-boxes-stacked"></i>
                                    </div>
                                    <h3 class="text-xs font-bold text-slate-800">{{ __('No Internet Packages Found') }}</h3>
                                    <p class="text-[11px] text-slate-400 font-normal">{{ __('Create your first bandwidth package or import existing user profiles directly from your MikroTik fleet.') }}</p>
                                    <div class="pt-1 flex items-center justify-center gap-2">
                                        <a href="{{ route('tenant.network.packages.create') }}" 
                                           class="h-[34px] px-3.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-plus text-[10px]"></i>
                                            <span>{{ __('Add Package') }}</span>
                                        </a>
                                        <button type="button" 
                                                @click="showImportModal = true"
                                                class="h-[34px] px-3 rounded-lg border border-purple-200 bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold text-xs shadow-2xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-cloud-arrow-down text-purple-600 text-[10px]"></i>
                                            <span>{{ __('Import Profiles') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        @if($packages->hasPages() || $packages->total() > 0)
            <div class="p-3 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div class="text-[11px] text-slate-500 font-normal">
                    {{ __('Showing :first to :last of :total results', ['first' => $packages->firstItem() ?? 0, 'last' => $packages->lastItem() ?? 0, 'total' => $packages->total()]) }}
                </div>
                <div>
                    {{ $packages->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- GLOBAL FLOATING 3-DOT ACTION MENU (Unclipped & Anchored) -->
    <div x-show="activeMenuPkg !== null"
         @click.away="activeMenuPkg = null"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         :style="{
             top: menuPos.top,
             bottom: menuPos.bottom,
             right: menuPos.right,
             left: menuPos.left
         }"
         class="fixed z-50 w-48 bg-white rounded-lg shadow-xl border border-slate-200 py-0.5 text-xs divide-y divide-slate-100 font-normal"
         style="display: none;">
        
        <!-- Group 1: Diagnostics & Telemetry -->
        <div class="py-0.5">
            <!-- View Details -->
            <button type="button" 
                    @click="viewDetailsFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-cyan-50 text-slate-700 hover:text-cyan-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-eye text-cyan-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('View Details') }}</span>
            </button>

            <!-- Sync to Router -->
            <button type="button" 
                    @click="syncFromMenu()"
                    :disabled="!activeMenuPkg?.router_id || syncingPkgId === activeMenuPkg?.id"
                    class="w-full px-2.5 py-1.5 hover:bg-cyan-50 text-slate-700 hover:text-cyan-700 font-normal flex items-center gap-2 transition text-left cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed text-[11px]">
                <i class="fas" :class="syncingPkgId === activeMenuPkg?.id ? 'fa-spinner fa-spin text-cyan-600' : 'fa-arrows-rotate text-cyan-600 w-3.5 text-center text-[10px]'"></i>
                <span>{{ __('Sync to Router') }}</span>
            </button>

            <!-- Copy Profile Name -->
            <button type="button" 
                    @click="copyProfileFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-copy text-blue-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Copy Profile Name') }}</span>
            </button>
        </div>

        <!-- Group 2: Configuration & Management -->
        <div class="py-0.5">
            <!-- Toggle Status -->
            <button type="button" 
                    @click="toggleFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-slate-50 text-slate-700 hover:text-indigo-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-power-off text-indigo-600 w-3.5 text-center text-[10px]"></i>
                <span x-text="activeMenuPkg?.is_active ? i18n.disablePackage : i18n.enablePackage"></span>
            </button>

            <!-- Edit Package (Dedicated Page) -->
            <a :href="'/admin/network/packages/' + activeMenuPkg?.id + '/edit'"
               class="w-full px-2.5 py-1.5 hover:bg-amber-50 text-slate-700 hover:text-amber-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-pen-to-square text-amber-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Edit Package') }}</span>
            </a>

            <!-- Delete Package -->
            <button type="button" 
                    @click="deleteFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-rose-50 text-rose-600 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-trash-can text-rose-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Delete Package') }}</span>
            </button>
        </div>
    </div>

    <!-- DETAILS MODAL (View Details Modal) -->
    <div x-show="showDetailsModal" 
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" 
         style="display: none;">
        
        <div @click.away="showDetailsModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden">
            
            <!-- Modal Header -->
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-900" x-text="selectedPkg?.package_name || selectedPkg?.name"></h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="i18n.profileLabel + ': ' + (selectedPkg?.name || selectedPkg?.mikrotik_profile || '--')"></p>
                    </div>
                </div>
                <button type="button" @click="showDetailsModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-4 space-y-3.5 text-xs">
                <!-- Grid of Details -->
                <div class="grid grid-cols-2 gap-2.5 p-3 bg-slate-50 rounded-lg border border-slate-200/70">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Service Type') }}</span>
                        <span class="font-semibold text-slate-800 uppercase" x-text="serviceTypeLabel(selectedPkg?.service_type)"></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Monthly Price') }}</span>
                        <span class="font-mono font-bold text-cyan-800" x-text="formatCurrency(selectedPkg?.price)"></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Download Speed') }}</span>
                        <span class="font-mono font-bold text-cyan-700" x-text="(selectedPkg?.download_speed || '0') + ' ' + i18n.mbps"></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Upload Speed') }}</span>
                        <span class="font-mono font-bold text-purple-700" x-text="(selectedPkg?.upload_speed || '0') + ' ' + i18n.mbps"></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Validity Period') }}</span>
                        <span class="font-mono text-slate-700" x-text="(selectedPkg?.validity_days || '30') + ' ' + i18n.days"></span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block font-medium">{{ __('Status') }}</span>
                        <span class="font-medium" :class="selectedPkg?.is_active ? 'text-emerald-700' : 'text-rose-700'" x-text="selectedPkg?.is_active ? i18n.active : i18n.disabled"></span>
                    </div>
                </div>

                <!-- Network Policies -->
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/70 space-y-1.5 font-mono text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-slate-500">{{ __('RouterOS Profile') }}:</span>
                        <span class="font-semibold text-indigo-900" x-text="selectedPkg?.name || '--'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">{{ __('Local Address (GW)') }}:</span>
                        <span class="text-slate-800" x-text="selectedPkg?.local_address || '--'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">{{ __('Remote Address / Pool') }}:</span>
                        <span class="text-purple-800" x-text="selectedPkg?.remote_address || '--'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">{{ __('Only One Session') }}:</span>
                        <span class="text-slate-700 uppercase" x-text="selectedPkg?.only_one || 'default'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">{{ __('Address List') }}:</span>
                        <span class="text-slate-700" x-text="selectedPkg?.address_list || '--'"></span>
                    </div>
                </div>

                <!-- Speeds Matrix -->
                <div class="grid grid-cols-3 gap-2 text-center text-[10.5px]">
                    <div class="p-2 rounded bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block">{{ __('Facebook') }}</span>
                        <span class="font-mono font-bold text-slate-700" x-text="(selectedPkg?.facebook_speed || '0') + ' M'"></span>
                    </div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block">{{ __('YouTube') }}</span>
                        <span class="font-mono font-bold text-slate-700" x-text="(selectedPkg?.youtube_speed || '0') + ' M'"></span>
                    </div>
                    <div class="p-2 rounded bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block">{{ __('BDIX') }}</span>
                        <span class="font-mono font-bold text-slate-700" x-text="(selectedPkg?.bdix_speed || '0') + ' M'"></span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <a :href="'/admin/network/packages/' + selectedPkg?.id + '/edit'"
                   class="h-[30px] px-3 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-pen-to-square text-[10px]"></i>
                    <span>{{ __('Edit Package') }}</span>
                </a>
                <button type="button" @click="showDetailsModal = false" class="h-[30px] px-3.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    <!-- IMPORT FROM MIKROTIK MODAL -->
    <div x-show="showImportModal" 
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" 
         style="display: none;">
        
        <div @click.away="showImportModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden">
            
            <!-- Modal Header -->
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-cloud-arrow-down"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-900">{{ __('Import Profiles from MikroTik') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Scan PPP & Hotspot user profiles') }}</p>
                    </div>
                </div>
                <button type="button" @click="showImportModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="{{ route('tenant.network.packages.import-mikrotik') }}" method="POST" class="p-4 space-y-3.5 text-xs">
                @csrf
                
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Select MikroTik Router') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="router_id" required class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">{{ __('Select a router...') }}</option>
                        @foreach($routers as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Profiles to Import') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="import_type" required class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="both">{{ __('Both PPPoE & Hotspot Profiles') }}</option>
                        <option value="pppoe">{{ __('PPPoE Profiles (/ppp/profile) Only') }}</option>
                        <option value="hotspot">{{ __('Hotspot Profiles (/ip/hotspot/user/profile) Only') }}</option>
                    </select>
                </div>

                <!-- Footer Buttons -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 -mx-4 -mb-4 flex items-center justify-end gap-2">
                    <button type="button" @click="showImportModal = false" class="h-[34px] px-3.5 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="h-[34px] px-4 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-cloud-arrow-down text-[10px]"></i>
                        <span>{{ __('Start Import') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if(auth()->user()?->reseller_id !== null)
<script>
function packageManager() {
    return {
        formatMoney(value) {
            const precision = Number(@js($currencyDecimals ?? 2));
            const [integer, decimals] = Number(value || 0).toFixed(precision).split('.');
            const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, () => @js($thousandSeparator ?? ','));
            const amount = decimals === undefined ? grouped : grouped + @js($decimalSeparator ?? '.') + decimals;
            const symbol = @js($currencySymbol);
            return @js($currencyPosition ?? 'left') === 'right' ? amount + ' ' + symbol : symbol + ' ' + amount;
        },
        formatSpeed(value) {
            if (value == null || String(value).trim() === '') return 'â€”';

            return Number.isNaN(Number(value)) ? value : @js(__(':speed Mbps')).replace(':speed', Number(value));
        },

        formatValidity() {
            const duration = this.pkgData?.validity_days;
            if (duration == null || duration === '') return 'â€”';
            if (Number.isNaN(Number(duration))) return duration;

            const units = @js(collect(['hours', 'days', 'weeks', 'months', 'years'])->mapWithKeys(fn ($unit) => [$unit => __(ucfirst($unit))]));
            const unit = (this.pkgData.validity_unit || 'days').toLowerCase();
            return duration + ' ' + (units[unit] ?? this.pkgData.validity_unit);
        },

        activeMenu: null,
        activeMenuItem: null,
        menuPos: {},
        showPkgModal: false,
        pkgData: null,

        toggleMenu(item, event) {
            if (this.activeMenu === item.id) {
                this.activeMenu = null;
                this.activeMenuItem = null;
                return;
            }
            this.activeMenu = item.id;
            this.activeMenuItem = item;

            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 80;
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

        async fetchPackageDetails(id) {
            try {
                const res = await fetch(`/reseller/packages/${id}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    this.pkgData = data.data;
                    this.showPkgModal = true;
                }
            } catch (err) {
                console.error("Error fetching package details:", err);
            }
        }
    };
}
</script>
@else
<script>
function packagesIndexManager() {
    return {
        showImportModal: false,
        showDetailsModal: false,
        selectedPkg: null,
        activeMenuPkg: null,
        menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        syncingPkgId: null,
        currencySymbol: @js($currencySymbol ?? ($tenant->currency_symbol ?? config('app.currency_symbol', ''))),
        currencyPosition: @js($currencyPosition ?? 'left'),
        currencyDecimals: @js((int)($currencyDecimals ?? 2)),
        i18n: {
            disablePackage: @js(__('Disable Package')),
            enablePackage: @js(__('Enable Package')),
            profileLabel: @js(__('Profile')),
            profileName: @js(__('Profile Name')),
            pppoe: @js(__('PPPoE')),
            hotspot: @js(__('Hotspot')),
            staticIp: @js(__('Static IP')),
            mbps: @js(__('Mbps')),
            days: @js(__('Days')),
            active: @js(__('Active')),
            disabled: @js(__('Disabled')),
            syncSuccess: @js(__('Package synced to MikroTik successfully.')),
            syncFailed: @js(__('Sync to MikroTik failed.')),
            syncNetworkError: @js(__('Network error while syncing package to router.')),
            toggleFailed: @js(__('Failed to toggle package status.')),
            toggleNetworkError: @js(__('Network error while toggling package status.')),
            deleteTitle: @js(__('Delete Bandwidth Package?')),
            deleteConfirmPrefix: @js(__('Are you sure you want to delete package')),
            deleteWarning: @js(__('This will remove the package and profile from MikroTik and RADIUS systems.')),
            deleteConfirmBtn: @js(__('Yes, Delete Package')),
            cancelBtn: @js(__('Cancel')),
            copiedDefault: @js(__('Copied')),
            copiedToClipboard: @js(__('copied to clipboard!')),
            copiedFallback: @js(__('copied!')),
            copyFailed: @js(__('Could not copy to clipboard.')),
        },
        toast: {
            show: false,
            message: '',
            type: 'success'
        },

        formatCurrency(amount) {
            const formatted = Number(amount || 0).toFixed(this.currencyDecimals);
            return this.currencyPosition === 'right'
                ? `${formatted} ${this.currencySymbol}`
                : `${this.currencySymbol} ${formatted}`;
        },

        serviceTypeLabel(type) {
            const normalized = String(type || 'pppoe').toLowerCase();
            if (normalized === 'hotspot') return this.i18n.hotspot;
            if (normalized === 'static') return this.i18n.staticIp;
            return this.i18n.pppoe;
        },

        escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            }[m]));
        },

        toggleMenu(pkg, event) {
            if (this.activeMenuPkg?.id === pkg.id) {
                this.activeMenuPkg = null;
                return;
            }
            this.activeMenuPkg = pkg;
            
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

        viewDetailsFromMenu() {
            if (!this.activeMenuPkg) return;
            this.selectedPkg = this.activeMenuPkg;
            this.activeMenuPkg = null;
            this.showDetailsModal = true;
        },

        syncFromMenu() {
            if (!this.activeMenuPkg) return;
            const pkg = this.activeMenuPkg;
            this.activeMenuPkg = null;
            this.syncPackageToRouter(pkg);
        },

        copyProfileFromMenu() {
            if (!this.activeMenuPkg) return;
            const profileName = this.activeMenuPkg.name || this.activeMenuPkg.mikrotik_profile || '';
            this.activeMenuPkg = null;
            this.copyToClipboard(profileName, this.i18n.profileName);
        },

        toggleFromMenu() {
            if (!this.activeMenuPkg) return;
            const pkgId = this.activeMenuPkg.id;
            this.activeMenuPkg = null;
            this.togglePackageStatus(pkgId);
        },

        deleteFromMenu() {
            if (!this.activeMenuPkg) return;
            const pkg = this.activeMenuPkg;
            this.activeMenuPkg = null;
            this.confirmDeletePackage(pkg.id, pkg.name || pkg.package_name);
        },

        async syncPackageToRouter(pkg) {
            this.syncingPkgId = pkg.id;
            try {
                const res = await fetch(`/admin/network/packages/${pkg.id}/sync`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message || this.i18n.syncSuccess, 'success');
                } else {
                    this.showToast(data.message || this.i18n.syncFailed, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.syncNetworkError, 'error');
            } finally {
                this.syncingPkgId = null;
            }
        },

        async togglePackageStatus(pkgId) {
            try {
                const res = await fetch(`/admin/network/packages/${pkgId}/toggle-status`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message, data.is_active ? 'success' : 'info');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    this.showToast(data.message || this.i18n.toggleFailed, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.toggleNetworkError, 'error');
            }
        },

        confirmDeletePackage(id, name) {
            this.activeMenuPkg = null;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: this.i18n.deleteTitle,
                    html: `<div class="text-xs text-slate-600 mt-1">${this.i18n.deleteConfirmPrefix} <strong class="text-slate-900 font-semibold">${this.escapeHtml(name)}</strong>?<br><span class="text-[11px] text-rose-500 mt-1 block">${this.i18n.deleteWarning}</span></div>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: `<i class="far fa-trash-alt mr-1"></i> ${this.i18n.deleteConfirmBtn}`,
                    cancelButtonText: this.i18n.cancelBtn,
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl shadow-xl border border-slate-200 p-5',
                        confirmButton: 'px-4 py-2 rounded-xl text-xs font-semibold shadow-xs',
                        cancelButton: 'px-4 py-2 rounded-xl text-xs font-semibold'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `/admin/network/packages/${id}`;
                        form.innerHTML = `
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="_method" value="DELETE">
                        `;
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            } else if (confirm(`${this.i18n.deleteConfirmPrefix} '${name}'? ${this.i18n.deleteWarning}`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/network/packages/${id}`;
                form.innerHTML = `
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="_method" value="DELETE">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        },

        copyToClipboard(text, label = null) {
            const copyLabel = label || this.i18n.copiedDefault;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast(`${copyLabel} ${this.i18n.copiedToClipboard}`, 'success');
                }).catch(() => {
                    this.showToast(this.i18n.copyFailed, 'error');
                });
            } else {
                this.showToast(`${copyLabel} ${this.i18n.copiedFallback}`, 'success');
            }
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        }
    };
}

// Manual page-local row ordering; no package data is written.
document.addEventListener('DOMContentLoaded', () => {
    const body = document.querySelector('[data-package-row]')?.closest('tbody');
    if (!body) return;
    const storageKey = `tenant-package-order:${@js($tenant->id)}`;
    let dragged = null;
    const renumber = () => body.querySelectorAll('[data-package-row] td:first-child').forEach((cell, index) => { cell.textContent = index + 1; });
    const saveOrder = () => localStorage.setItem(storageKey, JSON.stringify([...body.querySelectorAll('[data-package-row]')].map(row => row.dataset.packageId)));
    const savedOrder = JSON.parse(localStorage.getItem(storageKey) || '[]');
    if (savedOrder.length) {
        savedOrder.forEach(id => {
            const row = body.querySelector(`[data-package-id="${CSS.escape(String(id))}"]`);
            if (row) body.appendChild(row);
        });
        renumber();
    }
    body.querySelectorAll('[data-package-row]').forEach((row) => {
        row.addEventListener('dragstart', () => { dragged = row; row.classList.add('opacity-50'); });
        row.addEventListener('dragend', () => {
            row.classList.remove('opacity-50'); dragged = null; renumber(); saveOrder();
        });
        row.addEventListener('dragover', (event) => event.preventDefault());
        row.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!dragged || dragged === row) return;
            const rect = row.getBoundingClientRect();
            body.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? row : row.nextSibling);
        });
    });
});
</script>
@endif
@endpush
