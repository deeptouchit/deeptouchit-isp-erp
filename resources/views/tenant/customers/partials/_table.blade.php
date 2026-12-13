@php
    $isDueRoute = $isDueRoute ?? (request()->routeIs('tenant.customers.due*') || ($statusFilter ?? '') === 'due');
    $isOnlineRoute = $isOnlineRoute ?? (request()->routeIs('tenant.customers.online*') || ($onlineFilter ?? '') === 'online');
@endphp
    <!-- 4. Master Table (<table class="saas-table"> Pure CSS System) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th>{{ __('ID') }}</th>
                        <th class="w-20 text-center">{{ __('Live') }}</th>
                        @if(!$isOnlineRoute)
                            <th class="w-20 text-center">{{ __('MikroTik') }}</th>
                        @endif
                        <th class="text-center">{{ __('Status') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Mobile') }}</th>
                        <th>{{ __('PPPoE') }}</th>
                        <th>{{ __('Zone') }}</th>
                        <th>{{ __('Partner') }}</th>
                        <th>{{ __('Package') }}</th>
                        @if($isOnlineRoute)
                            <th class="text-right">{{ __('Download (RX)') }}</th>
                            <th class="text-right">{{ __('Upload (TX)') }}</th>
                        @else
                            <th>{{ __('Bill') }}</th>
                        @endif
                        @if($isDueRoute)
                            <th class="text-right">{{ __('Due Amount') }}</th>
                        @endif
                        <th>{{ __('Expiry Date') }}</th>
                        <th class="text-center">{{ __('Validity') }}</th>
                        <th class="w-14 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $index => $c)
                        @php
                            $statusBadge = $c->status_badge;
                            $packageName = $c->package_display_name;
                            $dueAmountVal = (float)($c->due_amount > 0 ? $c->due_amount : ($c->monthly_bill ?: 0));
                            $expiryBadge = $c->expiry_days_badge;
                            $isCustomerExpired = $c->is_expired || $c->effective_status === 'expired' || ($c->expiry_date && $c->expiry_date->endOfDay()->isPast());
                            $rawCustomerData = [
                                'id' => $c->id,
                                'customer_id' => $c->customer_id,
                                'name' => $c->name,
                                'username' => $c->username,
                                'monthly_bill' => (float)$c->monthly_bill,
                                'due_amount' => (float)$c->due_amount,
                                'due_payable' => $dueAmountVal,
                                'expiry_date' => $c->expiry_date ? $c->expiry_date->format('d M Y') : '--',
                                'expiry_raw' => $c->expiry_date ? $c->expiry_date->format('Y-m-d') : '',
                                'status' => $c->status,
                                'effective_status' => $c->effective_status,
                                'is_expired' => $isCustomerExpired,
                                'status_label' => $statusBadge['label'],
                                'online_status' => $c->online_status,
                                'phone' => $c->phone,
                                'zone' => $c->zone ?: '--',
                                'package_name' => $packageName,
                                'reseller_name' => $c->reseller ? ($c->reseller->code ?: $c->reseller->name) : ($tenant->company_code ?? 'TDC'),
                            ];
                        @endphp
                        <tr>
                            <!-- 1. Customer ID -->
                            <td class="font-mono text-cyan-800 font-semibold">
                                {{ $c->customer_id }}
                            </td>

                            <!-- 2. Live Status (Real-time Online / Offline) -->
                            <td class="text-center whitespace-nowrap">
                                @php
                                    $isLiveOnline = ($c->online_status === 'online');
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border shadow-2xs whitespace-nowrap {{ $isLiveOnline ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isLiveOnline ? 'bg-emerald-500 ring-2 ring-emerald-300 animate-pulse' : 'bg-rose-500 ring-2 ring-rose-200' }}"></span>
                                    <span>{{ $isLiveOnline ? __('Online') : __('Offline') }}</span>
                                </span>
                            </td>

                            <!-- 3. MikroTik (Direct Real-time MikroTik /ppp/secret State) -->
                            @if(!$isOnlineRoute)
                                <td class="text-center whitespace-nowrap">
                                    @php
                                        $initialMikrotik = $c->mikrotik_status ?: 'enabled';
                                        $isMktEnabled = ($initialMikrotik === 'enabled');
                                    @endphp
                                    @if(!($isDisconnectedRoute ?? false) && $authUser && $authUser->hasPermission('customers.status_toggle') && (!$isCustomerExpired || in_array($authUser->role, ['isp_admin', 'isp_manager'], true)))
                                    <button type="button" 
                                            @click="toggleMikrotikState({{ $c->id }}, '{{ addslashes($c->username) }}', '{{ $initialMikrotik }}', $event)" 
                                            data-mikrotik-state="{{ $initialMikrotik }}"
                                            title="{{ $isMktEnabled ? __('MikroTik Secret: ENABLED (Click to Disable)') : __('MikroTik Secret: DISABLED (Click to Enable)') }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border transition cursor-pointer shadow-2xs whitespace-nowrap {{ $isMktEnabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isMktEnabled ? 'bg-emerald-500 ring-2 ring-emerald-300' : 'bg-rose-500' }}"></span>
                                        <span>{{ $isMktEnabled ? __('Enabled') : __('Disabled') }}</span>
                                    </button>
                                    @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border shadow-2xs whitespace-nowrap {{ $isMktEnabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isMktEnabled ? 'bg-emerald-500 ring-2 ring-emerald-300' : 'bg-rose-500' }}"></span>
                                        <span>{{ __(ucfirst($initialMikrotik)) }}</span>
                                    </span>
                                    @endif
                                </td>
                            @endif

                            <!-- Status (Active / Expired / Suspended / Due) -->
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $statusBadge['class'] }} shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>

                            <!-- 4. Name -->
                            <td class="font-medium text-slate-900">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" class="hover:underline hover:text-cyan-600">
                                    {{ $c->name }}
                                </a>
                            </td>

                            <!-- 5. Mobile -->
                            <td class="font-mono text-slate-700">
                                {{ $c->phone }}
                            </td>

                            <!-- 6. PPPoE Username -->
                            <td class="font-mono text-cyan-900 font-semibold">
                                {{ $c->username }}
                            </td>

                            <!-- Zone -->
                            <td class="text-slate-700">
                                {{ $c->zone ?: ($c->coverageZone?->name ?? '--') }}
                            </td>

                            <!-- 7. Partner / Scope -->
                            <td class="text-center font-mono">
                                @if($c->reseller)
                                    <span class="inline-flex items-center gap-1 text-indigo-700 font-semibold" title="{{ $c->reseller->name }}">
                                        <i class="fas fa-handshake text-indigo-500 text-[10px]"></i>
                                        <span>{{ $c->reseller->code ?: ($c->reseller->prefix ?: $c->reseller->name) }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-purple-700 font-semibold" title="{{ __(':company (Direct Retail)', ['company' => $tenant->company_name ?? $tenant->name]) }}">
                                        <i class="fas fa-building text-purple-500 text-[10px]"></i>
                                        <span>{{ $tenant->company_code ?? 'TDC' }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 8. Package Name -->
                            <td class="text-slate-800 text-center">
                                {{ $packageName }}
                            </td>

                            @if($isOnlineRoute)
                                <!-- Download (RX) Column -->
                                <td class="text-right font-mono text-emerald-700 font-semibold whitespace-nowrap">
                                    <span x-show="liveTrafficMap['{{ $c->id }}']" 
                                          class="inline-flex items-center gap-1" 
                                          :title="i18n.totalRxTooltip.replace(':value', liveTrafficMap['{{ $c->id }}']?.total_rx_human || '0 B')">
                                        <i class="fas fa-arrow-down text-[9px] text-emerald-500" :class="{'animate-pulse text-emerald-600': isTableLiveStreaming}"></i>
                                        <span x-text="liveTrafficMap['{{ $c->id }}']?.rx_human || '0.00 Mbps'">0.00 Mbps</span>
                                    </span>
                                    <button x-show="!liveTrafficMap['{{ $c->id }}']" 
                                            type="button" 
                                            @click="fetchSingleRowTraffic({{ $c->id }}, '{{ $c->username }}')"
                                            :disabled="loadingTrafficMap['{{ $c->id }}']"
                                            class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 cursor-pointer inline-flex items-center gap-1 transition shadow-2xs">
                                        <i class="fas fa-arrow-down text-[8px]" :class="{'fa-spin': loadingTrafficMap['{{ $c->id }}']}"></i>
                                        <span x-text="loadingTrafficMap['{{ $c->id }}'] ? '...' : '0.00 Mbps'">0.00 Mbps</span>
                                    </button>
                                </td>

                                <!-- Upload (TX) Column -->
                                <td class="text-right font-mono text-purple-700 font-semibold whitespace-nowrap">
                                    <span x-show="liveTrafficMap['{{ $c->id }}']" 
                                          class="inline-flex items-center gap-1" 
                                          :title="i18n.totalTxTooltip.replace(':value', liveTrafficMap['{{ $c->id }}']?.total_tx_human || '0 B')">
                                        <i class="fas fa-arrow-up text-[9px] text-purple-500" :class="{'animate-pulse text-purple-600': isTableLiveStreaming}"></i>
                                        <span x-text="liveTrafficMap['{{ $c->id }}']?.tx_human || '0.00 Mbps'">0.00 Mbps</span>
                                    </span>
                                    <button x-show="!liveTrafficMap['{{ $c->id }}']" 
                                            type="button" 
                                            @click="fetchSingleRowTraffic({{ $c->id }}, '{{ $c->username }}')"
                                            :disabled="loadingTrafficMap['{{ $c->id }}']"
                                            class="px-1.5 py-0.5 rounded text-[10px] bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 cursor-pointer inline-flex items-center gap-1 transition shadow-2xs">
                                        <i class="fas fa-arrow-up text-[8px]" :class="{'fa-spin': loadingTrafficMap['{{ $c->id }}']}"></i>
                                        <span x-text="loadingTrafficMap['{{ $c->id }}'] ? '...' : '0.00 Mbps'">0.00 Mbps</span>
                                    </button>
                                </td>
                            @else
                                <!-- 9. Monthly Bill -->
                                <td class="text-right font-mono text-slate-800">
                                    @currency($c->monthly_bill)
                                </td>
                            @endif

                            @if($isDueRoute)
                                <!-- Due Amount Column (Prominently Highlighted for Due Page) -->
                                <td class="text-right font-mono font-bold {{ $c->due_amount > 0 ? 'text-amber-600' : 'text-slate-500' }}">
                                    @currency($c->due_amount > 0 ? $c->due_amount : $c->monthly_bill)
                                </td>
                            @endif

                            <!-- 11. Expiry Date -->
                            <td class="font-mono text-slate-600">
                                {{ $c->expiry_date ? $c->expiry_date->format('d M Y') : '--' }}
                            </td>

                            <!-- 12. Validity / Remaining / Overdue -->
                            <td class="text-center font-mono whitespace-nowrap" data-sort-value="{{ $expiryBadge['days'] !== null ? $expiryBadge['days'] : 99999 }}">
                                @if($expiryBadge['state'] === 'none')
                                    <span class="text-slate-400">--</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] border {{ $expiryBadge['class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $expiryBadge['dot'] }}"></span>
                                        <span>{{ __($expiryBadge['label']) }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 13. Action (3-Dot Floating Action Menu) -->
                            <td class="text-center">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($rawCustomerData) }}, $event)" 
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition cursor-pointer inline-flex items-center justify-center">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-record-row">
                            <td colspan="{{ $isDueRoute ? 15 : 14 }}" class="px-4 py-8 text-center text-slate-400 text-xs italic bg-slate-50/50">
                                <i class="fas fa-users-slash text-2xl text-slate-300 mb-2 block"></i>
                                {{ __('No customer or subscriber records found. (Database is empty)') }}
                            </td>
                        </tr>
                    @endforelse
                    <!-- Instant Live Search No Match Indicator -->
                    <tr x-show="searchQuery && totalMatchingRows === 0" x-cloak class="no-record-row">
                        <td colspan="{{ $isDueRoute ? 15 : 14 }}" class="px-4 py-8 text-center text-slate-400 text-xs bg-slate-50/50">
                            <i class="fas fa-magnifying-glass text-xl text-slate-300 mb-2 block"></i>
                            <span>{{ __('No subscribers matched your search on this page.') }}</span>
                            <span class="block text-[11px] text-slate-400 mt-1">{{ __('Press Enter to query the entire database...') }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @if($customers->hasPages())
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
