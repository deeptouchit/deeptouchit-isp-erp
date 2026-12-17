    <!-- 3. Search & Multi-Filter Toolbar -->
    @php
        $activeMoreCount = collect([
            request('package_id'),
            request('online_status'),
            request('mikrotik_status'),
            request('connection_type'),
            request('billing_type'),
            request('expiry_date'),
            request('router_id'),
            request('olt_id'),
            request('pon_port'),
        ])->filter(fn ($v) => $v !== null && $v !== '')->count();
        $isMoreOpen = $activeMoreCount > 0;
        $selectedOwner = request('reseller_id', request('scope') === 'isp' ? 'isp' : (request('scope') === 'reseller' ? 'reseller' : ''));
    @endphp
    <x-owner.filter-toolbar
        :action="url()->current()"
        :reset-url="url()->current()"
        form-id="customers-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px] md:min-w-0">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" @input="handleLiveSearch($event.target.value)" @keydown.enter.prevent="submitSearchNow()" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search customer name, ID, PPPoE, mobile, IP...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => clearLiveSearch())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            @if(!empty($allResellers) && $allResellers->count() > 0)
                <select name="reseller_id" aria-label="{{ __('Filter by Owner / Reseller') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-40 flex-shrink-0">
                    <option value="">{{ __('All Owners (ISP + Reseller)') }}</option>
                    <option value="isp" {{ (string) $selectedOwner === 'isp' ? 'selected' : '' }}>{{ __('ISP Own Customers') }}</option>
                    <option value="reseller" {{ (string) $selectedOwner === 'reseller' ? 'selected' : '' }}>{{ __('All Resellers') }}</option>
                    @foreach($allResellers as $res)
                        <option value="{{ $res->id }}" {{ (string) $selectedOwner === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                    @endforeach
                </select>
            @endif
            @if($showStatusFilter ?? true)
                <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-32 flex-shrink-0">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="due" {{ request('status') === 'due' ? 'selected' : '' }}>{{ __('Due') }}</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('Expired') }}</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                <option value="disconnected" {{ request('status') === 'disconnected' ? 'selected' : '' }}>{{ __('Disconnected') }}</option>
                </select>
            @endif
            @if(!empty($distinctZones) && $distinctZones->count() > 0)
                <select name="zone" aria-label="{{ __('Filter by Zone') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-32 flex-shrink-0">
                    <option value="">{{ __('All Zones') }}</option>
                    @foreach($distinctZones as $z)
                        <option value="{{ $z }}" {{ request('zone') === $z ? 'selected' : '' }}>{{ $z }}</option>
                    @endforeach
                </select>
            @endif
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-24 flex-shrink-0">
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                <option value="200" {{ request('per_page', 20) == 200 ? 'selected' : '' }}>200 / {{ __('page') }}</option>
                <option value="500" {{ request('per_page', 20) == 500 ? 'selected' : '' }}>500 / {{ __('page') }}</option>
                <option value="1000" {{ request('per_page', 20) == 1000 ? 'selected' : '' }}>1000 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if(!empty($allPackages) && $allPackages->count() > 0)
                <select name="package_id" aria-label="{{ __('Filter by Package') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                    <option value="">{{ __('All Packages') }}</option>
                    @foreach($allPackages as $pkg)
                        <option value="{{ $pkg->id }}" {{ (string) request('package_id') === (string) $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}{{ $pkg->is_active === false ? ' (' . __('Inactive') . ')' : '' }}</option>
                    @endforeach
                </select>
            @endif
            @if(!($fixedOnlineScope ?? false))
            <select name="online_status" aria-label="{{ __('Filter by Online Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="">{{ __('Online / Offline') }}</option>
                <option value="online" {{ request('online_status') === 'online' ? 'selected' : '' }}>{{ __('Online') }}</option>
                <option value="offline" {{ request('online_status') === 'offline' ? 'selected' : '' }}>{{ __('Offline') }}</option>
            </select>
            @endif
            <select name="mikrotik_status" aria-label="{{ __('Filter by MikroTik Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="">{{ __('MikroTik: All') }}</option>
                <option value="enabled" {{ request('mikrotik_status') === 'enabled' ? 'selected' : '' }}>{{ __('MikroTik: Enabled') }}</option>
                <option value="disabled" {{ request('mikrotik_status') === 'disabled' ? 'selected' : '' }}>{{ __('MikroTik: Disabled') }}</option>
            </select>
            <select name="connection_type" aria-label="{{ __('Filter by Connection Type') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="">{{ __('All Connections') }}</option>
                <option value="pppoe" {{ request('connection_type') === 'pppoe' ? 'selected' : '' }}>PPPoE</option>
                <option value="static_ip" {{ request('connection_type') === 'static_ip' ? 'selected' : '' }}>Static IP</option>
                <option value="hotspot" {{ request('connection_type') === 'hotspot' ? 'selected' : '' }}>Hotspot</option>
            </select>
            <select name="billing_type" aria-label="{{ __('Filter by Billing Type') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="">{{ __('All Billing Types') }}</option>
                <option value="prepaid" {{ request('billing_type') === 'prepaid' ? 'selected' : '' }}>{{ __('Prepaid') }}</option>
                <option value="postpaid" {{ request('billing_type') === 'postpaid' ? 'selected' : '' }}>{{ __('Postpaid') }}</option>
            </select>
            <label class="w-full sm:w-40">
                <span class="sr-only">{{ __('Filter by Expiry Date') }}</span>
                <input type="date" name="expiry_date" value="{{ request('expiry_date', '') }}" aria-label="{{ __('Filter by Expiry Date') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
            </label>
            @if(!empty($allRouters) && $allRouters->count() > 0)
                <select name="router_id" aria-label="{{ __('Filter by Router') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                    <option value="">{{ __('All Routers') }}</option>
                    @foreach($allRouters as $rtr)
                        <option value="{{ $rtr->id }}" {{ (string) $rtr->id === (string) request('router_id') ? 'selected' : '' }}>{{ $rtr->name }}{{ $rtr->is_active === false ? ' (' . __('Inactive') . ')' : '' }}</option>
                    @endforeach
                </select>
            @endif
            @if(!empty($allOlts) && $allOlts->count() > 0)
                <select name="olt_id" aria-label="{{ __('Filter by OLT') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                    <option value="">{{ __('All OLTs') }}</option>
                    @foreach($allOlts as $olt)
                        <option value="{{ $olt->id }}" {{ (string) request('olt_id') === (string) $olt->id ? 'selected' : '' }}>{{ $olt->name }}</option>
                    @endforeach
                </select>
            @endif
            @if(!empty($distinctPonPorts) && $distinctPonPorts->count() > 0)
                <select name="pon_port" aria-label="{{ __('Filter by PON Port') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-32">
                    <option value="">{{ __('All PONs') }}</option>
                    @foreach($distinctPonPorts as $pon)
                        <option value="{{ $pon }}" {{ request('pon_port') === $pon ? 'selected' : '' }}>{{ $pon }}</option>
                    @endforeach
                </select>
            @endif
        </x-slot:secondary>
    </x-owner.filter-toolbar>
