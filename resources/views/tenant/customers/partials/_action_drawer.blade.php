    @php
        $isOnlineView = request()->routeIs('tenant.customers.online*');
        $isExpiredView = request()->routeIs('tenant.customers.expired*');
        $isDueView = request()->routeIs('tenant.customers.due*');
        $isDisconnectedView = request()->routeIs('tenant.customers.disconnected*');
    @endphp
    <!-- 5. Floating Action Dropdown Menu (Fixed z-50 with BoundingClientRect Positioning) -->
    <div x-show="activeMenu !== null" 
         x-cloak
         @click.outside="activeMenu = null"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         class="fixed z-50 w-48 bg-white rounded-xl shadow-2xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100">
        
        <div class="py-1">
            @if($canViewCustomer ?? ($authUser && $authUser->hasPermission('customers.view')))
            <!-- View Full Profile (Dedicated Page) -->
            <a :href="'{{ url('admin/customers') }}/' + (activeMenu ? activeMenu.id : '')" 
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-arrow-up-right-from-square text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Full Profile') }}</span>
            </a>
            @endif

            @if($canBulkCollect && !$isOnlineView)
            <!-- Receive Bill Payment (Unified Collect Interface) -->
            <a :href="'{{ url('admin/collector/collect') }}/' + (activeMenu ? activeMenu.id : '') + '?return_to=customers'"
               @click="activeMenu = null"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-money-bill-wave text-emerald-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Receive Bill Payment') }}</span>
            </a>
            @endif

            @if(($canRenewCustomer ?? ($authUser && $authUser->hasPermission('customers.renew'))) && !$isOnlineView)
            <!-- Quick Renew Line -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; openRenewModal(item)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-bolt text-teal-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Quick Renew Line') }}</span>
            </button>
            @endif

            @if($canEditCustomer)
            <!-- Edit Subscriber (Dedicated Full Page) -->
            <a :href="'{{ url('admin/customers') }}/' + (activeMenu ? activeMenu.id : '') + '/edit'"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-pen-to-square text-indigo-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Edit Subscriber') }}</span>
            </a>
            @endif

            @if($canMikrotikSync && !$isDueView && !$isDisconnectedView)
            <!-- Sync to MikroTik & RADIUS -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; syncSingleMikrotik(item.id, item.name)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-arrows-rotate text-blue-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Sync MikroTik & RADIUS') }}</span>
            </button>
            @endif

            @if($canDisconnectUser && !$isExpiredView && !$isDueView && !$isDisconnectedView)
            <!-- Kick Active Session -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; confirmKickSession(item.id, item.name)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-rose-600 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-plug-circle-xmark text-rose-500 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Kick Active Session') }}</span>
            </button>
            @endif

            @if(($canPingCustomer ?? ($authUser && $authUser->hasPermission('customers.ping'))) && !$isExpiredView && !$isDueView && !$isDisconnectedView)
            <!-- Ping Test IP -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; runPingTest(item.id, item.name, item.username)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-cyan-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-terminal text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Ping Test IP') }}</span>
            </button>
            @endif
        </div>

        @if(($canToggleStatus && !$isOnlineView) || ($canDeleteCustomer && !$isOnlineView && !$isDueView))
        <div class="py-1">
            @if($canToggleStatus && !$isOnlineView)
            <!-- Enable / Disable Subscriber -->
            <button type="button"
                    x-show="!activeMenu?.is_expired || ['isp_admin', 'isp_manager'].includes(@js($authUser?->role))"
                    @click="const item = activeMenu; activeMenu = null; toggleStatus(item.id)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 flex items-center gap-2 transition text-left cursor-pointer"
                    :class="activeMenu?.status === 'active' ? 'text-rose-700 hover:text-rose-800' : 'text-emerald-700 hover:text-emerald-800'">
                <i class="fas w-3.5 text-center text-[11px]" :class="activeMenu?.status === 'active' ? 'fa-toggle-off text-rose-500' : 'fa-toggle-on text-emerald-600'"></i>
                <span x-text="activeMenu?.status === 'active' ? i18n.disableSubscriber : i18n.enableSubscriber"></span>
            </button>
            @endif

            @if($canDeleteCustomer && !$isOnlineView && !$isDueView)
            <!-- Delete Customer -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; confirmDelete(item.id, item.name)"
                    class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-trash-can text-rose-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Delete Subscriber') }}</span>
            </button>
            @endif
        </div>
        @endif
    </div>
