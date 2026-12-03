    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Total Subscribers -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Subscribers') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block">{{ number_format($totalCustomers) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] border border-cyan-100 flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <!-- Metric 2: Live Online Sessions -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Online Sessions') }}</span>
                <span class="text-[13px] font-bold text-emerald-600 font-mono leading-tight block">{{ number_format($onlineSessionsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-globe"></i>
            </div>
        </div>

        <!-- Metric 3: ISP Direct Retail -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-blue-700 uppercase tracking-wider block truncate">{{ __('ISP Retail') }}</span>
                <span class="text-[13px] font-bold text-blue-600 font-mono leading-tight block">{{ number_format($ispDirectCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] border border-blue-100 flex-shrink-0">
                <i class="fas fa-building"></i>
            </div>
        </div>

        <!-- Metric 4: Sub-ISP Franchise Users -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('Sub-ISP Users') }}</span>
                <span class="text-[13px] font-bold text-purple-600 font-mono leading-tight block">{{ number_format($resellerCustomersCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-handshake"></i>
            </div>
        </div>

        <!-- Metric 5: Due Accounts -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Due Accounts') }}</span>
                <span class="text-[13px] font-bold text-amber-600 font-mono leading-tight block">{{ number_format($dueAccountsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0" title="{{ __('Total Due: :amount', ['amount' => ($currencySymbol ?? '৳') . ' ' . number_format((float)($totalDueAmount ?? 0), 2)]) }}">
                <i class="fas fa-receipt"></i>
            </div>
        </div>

        <!-- Metric 6: Expired / Auto-cut -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-rose-700 uppercase tracking-wider block truncate">{{ __('Expired / Auto-cut') }}</span>
                <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block">{{ number_format($expiredAccountsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] border border-rose-100 flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    @if(($isZonesRoute ?? false) && !empty($zoneStats) && $zoneStats->count() > 0)
        <!-- Zone Coverage & Performance Matrix -->
        <div class="bg-white p-3 rounded-md border border-slate-200 shadow-xs space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-location-dot text-cyan-600"></i>
                    <span>{{ $zoneStats->count() === 1 ? __('Coverage Zones & Area Breakdown (:count Zone Configured)', ['count' => 1]) : __('Coverage Zones & Area Breakdown (:count Zones Configured)', ['count' => $zoneStats->count()]) }}</span>
                </span>
                @if($zoneFilter)
                    <a href="{{ route('tenant.customers.zones') }}" class="text-[11px] text-cyan-600 hover:text-cyan-700 font-semibold inline-flex items-center gap-1">
                        <i class="fas fa-filter-circle-xmark"></i>
                        <span>{{ __('Clear Zone Filter (Viewing: :zone)', ['zone' => $zoneFilter]) }}</span>
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                @foreach($zoneStats as $zs)
                    @php
                        $isSelectedZone = ($zoneFilter === $zs->zone);
                    @endphp
                    <a href="{{ route('tenant.customers.zones', ['zone' => $zs->zone]) }}" 
                       class="p-2.5 rounded-lg border transition block shadow-2xs {{ $isSelectedZone ? 'border-cyan-400 bg-cyan-50/70 ring-2 ring-cyan-400' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100/80 hover:border-slate-300' }}">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[11px] font-bold text-slate-900 truncate flex items-center gap-1">
                                <i class="fas fa-map-pin text-[10px] text-cyan-600"></i>
                                <span>{{ $zs->zone }}</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-white text-cyan-700 border border-slate-200">
                                {{ $zs->total_subscribers === 1 ? __(':count User', ['count' => 1]) : __(':count Users', ['count' => $zs->total_subscribers]) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-1 text-[10px] pt-1.5 border-t border-slate-200/80">
                            <div>
                                <span class="text-slate-400 block text-[9px] uppercase font-semibold">{{ __('Active') }}</span>
                                <span class="font-bold text-emerald-600 font-mono">{{ $zs->active_count }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9px] uppercase font-semibold">{{ __('MRR') }}</span>
                                <span class="font-bold text-slate-800 font-mono">@currency($zs->total_mrr)</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9px] uppercase font-semibold">{{ __('Due') }}</span>
                                <span class="font-bold {{ $zs->total_due > 0 ? 'text-amber-600' : 'text-slate-400' }} font-mono">@currency($zs->total_due)</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
