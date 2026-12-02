@extends('tenant.layouts.app')

@section('title', __('Available Packages & Rates') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('Reseller Portal')))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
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
            <a href="{{ route('reseller.packages.print', request()->query()) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-print text-slate-500 text-xs"></i>
                <span>{{ __('Print Statement') }}</span>
            </a>
            <a href="{{ route('reseller.packages.export', request()->query()) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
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

    @include('tenant.network.reseller_packages_filters', ['filterRoute' => 'reseller.packages.index'])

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
@endsection

@push('scripts')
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
@endpush
