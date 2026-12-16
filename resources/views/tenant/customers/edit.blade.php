@extends('tenant.layouts.app')

@section('title', __('Edit Customer: :name', ['name' => $customer->name]) . ' - ' . ($tenant->company_name ?? $tenant->name))
@section('full_width', true)

@push('styles')
    <style>
        .customer-form select,
        .customer-form select option {
            font-size: 12px;
            line-height: 1.25rem;
        }
        @media (max-width: 639px) {
            .customer-form select,
            .customer-form select option {
                font-size: 11px !important;
                line-height: 1.125rem;
                -webkit-text-size-adjust: 100%;
            }
        }
        @media (max-width: 639px) {
            .customer-mobile-select-native { position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; }
        }
    </style>
@endpush

@push('scripts')
    @include('tenant.customers.partials.mobile-selects')
@endpush

@section('content')
@php
    $isScopedReseller = (int) (auth()->user()?->reseller_id ?? 0) > 0;
@endphp
<div class="customer-form w-full space-y-3 sm:space-y-4" x-data="customerEditManager()">
    
    <!-- Top Header (Strictly Back Arrow + Title ONLY - No Subtitle) -->
    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 bg-white p-3 sm:p-3.5 rounded-xl border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <a href="{{ route('tenant.customers.index') }}" 
               class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition cursor-pointer flex-shrink-0"
               title="{{ __('Back to Customer List') }}">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Edit Customer: :name', ['name' => $customer->name]) }}</h1>
        </div>
        <div class="text-xs font-mono text-cyan-800 font-bold bg-cyan-50 px-3 py-1 rounded-lg border border-cyan-200 shadow-2xs flex-shrink-0 ml-auto sm:ml-0">
            <span class="text-[10px] text-cyan-600 font-sans font-medium uppercase mr-1">{{ __('ID:') }}</span>{{ $customer->customer_id }}
        </div>
    </div>

    <!-- Validation Notification Banner (Appears only on form error) -->
    <div x-show="Object.keys(errors).length > 0" 
         x-transition
         class="p-3 bg-rose-50 border border-rose-200 rounded-xl flex items-center justify-between gap-2 shadow-2xs"
         style="display: none;">
        <div class="flex items-center gap-2 text-rose-800 text-xs font-medium min-w-0">
            <i class="fas fa-circle-exclamation text-rose-600 text-sm flex-shrink-0"></i>
            <span class="truncate sm:whitespace-normal">{{ __('Please fill in the highlighted fields below accurately.') }}</span>
        </div>
        <button type="button" @click="errors = {}" class="text-rose-400 hover:text-rose-700 text-xs cursor-pointer flex-shrink-0">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Main Edit Form -->
    <form action="{{ route('tenant.customers.update', $customer->id) }}" 
          method="POST" 
          class="space-y-3 sm:space-y-4"
          novalidate
          x-on:submit.prevent="submitForm($event)">
        @csrf
        @method('PUT')

        <!-- Section 1: Subscriber Profile & Partner Affiliation -->
        <div class="bg-white p-3.5 sm:p-5 rounded-xl border border-slate-200 shadow-xs space-y-3.5 sm:space-y-4">
            <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100">
                <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('1. Subscriber Profile & Partner Scope') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-3.5">
                <!-- Scope / Reseller -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Scope / Partner') }}</label>
                    @if($isScopedReseller)<input type="hidden" name="reseller_id" value="{{ auth()->user()->reseller_id }}">@endif
                    <select name="reseller_id" @disabled($isScopedReseller)
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('reseller_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="">{{ __('ISP Direct Retail (Headquarters)') }}</option>
                        @foreach($allResellers as $r)
                            <option value="{{ $r->id }}" {{ old('reseller_id', $customer->reseller_id) == $r->id ? 'selected' : '' }}>
                                {{ __('Sub-ISP') }}: {{ $r->name }} ({{ $r->code ?: $r->prefix }})
                            </option>
                        @endforeach
                    </select>
                    @error('reseller_id')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Customer ID -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Customer ID') }}</label>
                    <input type="text" 
                           name="customer_id" 
                           value="{{ old('customer_id', $customer->customer_id) }}"
                           placeholder="{{ __('e.g. :example', ['example' => $customer->customer_id]) }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono font-bold text-cyan-900 tracking-wider transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('customer_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 @enderror">
                    @error('customer_id')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Full Name -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="name" 
                           x-on:input="fullName = $event.target.value; clearError('name')"
                           value="{{ filled(old('name')) ? old('name') : $customer->name }}"
                           placeholder="{{ __('Subscriber Full Name') }}" 
                           :class="errors.name ? 'border-rose-400 ring-1 ring-rose-200 bg-rose-50/40 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-800'"
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-medium border transition focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <p x-show="errors.name" x-text="errors.name" class="text-[10.5px] text-rose-600 font-medium mt-1 flex items-center gap-1" style="display: none;"></p>
                    @error('name')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Primary Mobile -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Mobile Phone') }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="phone" 
                           x-on:input="mobilePhone = $event.target.value; clearError('phone')"
                           value="{{ filled(old('phone')) ? old('phone') : $customer->phone }}"
                           placeholder="{{ __('017XX-XXXXXX') }}" 
                           :class="errors.phone ? 'border-rose-400 ring-1 ring-rose-200 bg-rose-50/40 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-800'"
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono border transition focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <p x-show="errors.phone" x-text="errors.phone" class="text-[10.5px] text-rose-600 font-medium mt-1 flex items-center gap-1" style="display: none;"></p>
                    @error('phone')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Alt Phone -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Alternate Phone') }}</label>
                    <input type="text" 
                           name="alt_phone" 
                           value="{{ old('alt_phone', $customer->alt_phone) }}"
                           placeholder="{{ __('Optional second phone') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('alt_phone') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Email Address') }}</label>
                    <input type="email" 
                           name="email" 
                           value="{{ old('email', $customer->email) }}"
                           placeholder="{{ __('subscriber@example.com') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('email') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>

                <!-- National ID -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('National ID (NID / Smart Card)') }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="national_id" required
                           value="{{ old('national_id', $customer->national_id) }}"
                           placeholder="{{ __('10 or 17 digit NID') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('national_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                    <p x-show="errors.national_id" x-text="errors.national_id" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                </div>

                <!-- Father Name -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __("Father's / Guardian's Name") }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="father_name" required
                           value="{{ old('father_name', $customer->father_name) }}"
                           placeholder="{{ __('Father or Husband name') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('father_name') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                    <p x-show="errors.father_name" x-text="errors.father_name" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                </div>

                <!-- Zone / Area -->
                <div x-data="{ zoneId: @js(old('zone_id', $customer->zone_id)), subArea: @js(old('sub_area', $customer->sub_area)) }">
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Coverage Zone / Area') }} <span class="text-rose-500">*</span></label>
                    <select name="zone_id" x-model="zoneId" required
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('zone_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="">-- {{ __('Select Area') }} --</option>
                        @foreach($coverageZones ?? [] as $cz)
                            <option value="{{ $cz->id }}" {{ (old('zone_id', $customer->zone_id) == $cz->id || old('zone', $customer->zone) == $cz->name) ? 'selected' : '' }}>
                                {{ $cz->code }} - {{ $cz->name }}{{ $cz->city_upazila ? " ({$cz->city_upazila})" : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p x-show="errors.zone_id" x-text="errors.zone_id" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1 mt-2">{{ __('Sub-area') }}</label>
                    <select name="sub_area" x-model="subArea" class="w-full h-[36px] px-3 rounded-lg text-xs font-medium bg-slate-50 border border-slate-200 text-slate-800">
                        <option value="">{{ __('Select Sub-area') }}</option>
                        @foreach($coverageZones as $cz)
                            @foreach($cz->sub_areas_list as $subArea)
                                <option value="{{ $subArea }}" x-show="String(zoneId) === String('{{ $cz->id }}')" @selected((string) old('sub_area', $customer->sub_area) === (string) $subArea)>{{ $subArea }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <!-- Physical Installation Address (Spans remaining columns) -->
                <div class="sm:col-span-2 md:col-span-2 xl:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Installation Address') }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="address" required
                           value="{{ old('address', $customer->address) }}"
                           placeholder="{{ __('House, Road, Block, Floor / Flat details...') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('address') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                    <p x-show="errors.address" x-text="errors.address" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                </div>
            </div>
        </div>

        <!-- Section 2: Technical & MikroTik Provisioning -->
        <div class="bg-white p-3.5 sm:p-5 rounded-xl border border-slate-200 shadow-xs space-y-3.5 sm:space-y-4">
            <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100">
                <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-network-wired"></i>
                </div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('2. Technical & MikroTik Provisioning') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-3.5">
                <!-- Connection Type -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Connection Protocol') }} <span class="text-rose-500">*</span></label>
                    <select name="connection_type" 
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('connection_type') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="pppoe" {{ old('connection_type', $customer->connection_type) === 'pppoe' ? 'selected' : '' }}>{{ __('PPPoE (Point-to-Point Protocol)') }}</option>
                        <option value="static_ip" {{ old('connection_type', $customer->connection_type) === 'static_ip' ? 'selected' : '' }}>{{ __('Static IP Assignment') }}</option>
                        <option value="dhcp" {{ old('connection_type', $customer->connection_type) === 'dhcp' ? 'selected' : '' }}>{{ __('DHCP Auto-bind') }}</option>
                        <option value="hotspot" {{ old('connection_type', $customer->connection_type) === 'hotspot' ? 'selected' : '' }}>{{ __('Hotspot Voucher') }}</option>
                    </select>
                    <p x-show="errors.connection_type" x-text="errors.connection_type" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                </div>

                <!-- PPPoE Username -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('PPPoE Username') }} <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="username" 
                           x-on:input="pppoeUsername = $event.target.value; clearError('username')"
                           value="{{ filled(old('username')) ? old('username') : $customer->username }}"
                           placeholder="{{ __('unique_username') }}" 
                           :class="errors.username ? 'border-rose-400 ring-1 ring-rose-200 bg-rose-50/40 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-800'"
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono font-semibold border transition focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <p x-show="errors.username" x-text="errors.username" class="text-[10.5px] text-rose-600 font-medium mt-1 flex items-center gap-1" style="display: none;"></p>
                    @error('username')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- PPPoE Password -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('PPPoE Password') }} <span class="text-slate-400 font-normal">({{ __('Current saved password') }})</span></label>
                    <input type="text" 
                           name="password" 
                           value="{{ filled(old('password')) ? old('password') : $customer->password }}"
                           placeholder="{{ __('Enter new password if changing') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('password') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                    @error('password')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Router Gateway -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Gateway MikroTik Router') }}</label>
                    <select name="router_id" 
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('router_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="">-- {{ __('Choose Gateway Router') }} --</option>
                        @foreach($allRouters as $rtr)
                            <option value="{{ $rtr->id }}" {{ old('router_id', $customer->router_id) == $rtr->id ? 'selected' : '' }}>
                                {{ $rtr->name }} ({{ $rtr->ip_address }})
                            </option>
                        @endforeach
                    </select>
                    <p x-show="errors.zone_id" x-text="errors.zone_id" class="text-[10.5px] text-rose-600 font-medium mt-1"></p>
                </div>

                <!-- Framed IP Address -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Framed / Static IP Address') }}</label>
                    <input type="text" 
                           name="ip_address" 
                           value="{{ old('ip_address', $customer->ip_address) }}"
                           placeholder="172.16.XX.XX" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('ip_address') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>

                <!-- MAC Address Bind -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Router / MAC Bind') }}</label>
                    <input type="text" 
                           name="mac_address" 
                           value="{{ old('mac_address', $customer->mac_address) }}"
                           placeholder="AA:BB:CC:DD:EE:FF" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono uppercase transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('mac_address') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>

                <!-- OLT Device -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('OLT Device') }}</label>
                    <select name="olt_id" 
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('olt_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="">-- {{ __('Optional OLT Bind') }} --</option>
                        @foreach($allOlts as $olt)
                            <option value="{{ $olt->id }}" {{ old('olt_id', $customer->olt_id) == $olt->id ? 'selected' : '' }}>
                                {{ $olt->name }} ({{ $olt->ip_address }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- PON Port / Slot -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('PON Port / Slot') }}</label>
                    <input type="text" 
                           name="pon_port" 
                           list="ponPortList"
                           value="{{ old('pon_port', $customer->pon_port ?: ($customer->onu_device?->pon_port . ($customer->onu_device?->onu_id ? ':' . $customer->onu_device?->onu_id : ''))) }}"
                           placeholder="{{ __('e.g. 0/4 or 0/4:47') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('pon_port') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                    <datalist id="ponPortList">
                        @foreach($allPonPorts ?? [] as $port)
                            <option value="{{ $port }}">{{ $port }}</option>
                        @endforeach
                    </datalist>
                </div>

                <!-- ONU MAC / Serial -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('ONU SN / MAC') }}</label>
                    <input type="text" 
                           name="onu_mac_sn" 
                           value="{{ old('onu_mac_sn', $customer->onu_mac_sn) }}"
                           placeholder="HWTC-XXXXXXXX" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono uppercase transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('onu_mac_sn') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>

                <!-- Fiber Core Route Info (Spans 2-4 cols) -->
                @php
                    $displayFiberRoute = $customer->fiber_route_info;
                    if ($displayFiberRoute && preg_match('/^(?:(?:EPON|GPON|pon)?\d+\/\d+(?:\/\d+)?(?::\d+)?)$/i', trim($displayFiberRoute))) {
                        $displayFiberRoute = '';
                    }
                @endphp
                <div class="sm:col-span-1 md:col-span-2 xl:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Fiber Core / TJ Box Info') }}</label>
                    <input type="text" 
                           name="fiber_route_info" 
                           value="{{ old('fiber_route_info', $displayFiberRoute ?? $customer->fiber_route_info) }}"
                           placeholder="{{ __('TJ-4, Core 2, Splitter 1:8') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('fiber_route_info') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>
            </div>
        </div>

        <!-- Section 3: Package, Billing & Expiry Cycle -->
        <div class="bg-white p-3.5 sm:p-5 rounded-xl border border-slate-200 shadow-xs space-y-3.5 sm:space-y-4">
            <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100">
                <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('3. Internet Package, Billing & Expiry Cycle') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-3.5">
                <!-- Internet Package -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Internet Package') }} <span class="text-rose-500">*</span></label>
                    <select name="package_id" required
                            x-ref="packageSelect"
                            @change="onPackageChange($event); clearError('monthly_bill')"
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('package_id') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="" data-price="{{ $customer->monthly_bill }}">-- {{ __('Select Package') }} --</option>
                        @foreach($allPackages as $pkg)
                            <option value="{{ $pkg->id }}" 
                                    data-price="{{ $pkg->price }}" 
                                    {{ old('package_id', $customer->package_id) == $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->package_name ?: $pkg->name }} (@currency($pkg->price))
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Monthly Rate -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Monthly Bill (:currency)', ['currency' => $currencySymbol ?? '৳']) }} <span class="text-rose-500">*</span></label>
                    <input type="number" 
                           step="0.01" 
                           name="monthly_bill" readonly
                           x-ref="monthlyBillInput"
                           x-on:input="monthlyBill = $event.target.value; clearError('monthly_bill')"
                           value="{{ filled(old('monthly_bill')) ? old('monthly_bill') : $customer->monthly_bill }}"
                           placeholder="800.00" 
                           :class="errors.monthly_bill ? 'border-rose-400 ring-1 ring-rose-200 bg-rose-50/40 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-900'"
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono font-bold border transition focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <p x-show="errors.monthly_bill" x-text="errors.monthly_bill" class="text-[10.5px] text-rose-600 font-medium mt-1 flex items-center gap-1" style="display: none;"></p>
                    @error('monthly_bill')
                        <span class="text-[10px] text-rose-600 font-medium block mt-0.5">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Billing Type -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Billing Type') }}</label>
                    <select name="billing_type" 
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('billing_type') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="prepaid" {{ old('billing_type', $customer->billing_type) === 'prepaid' ? 'selected' : '' }}>{{ __('Prepaid (Auto-cutoff)') }}</option>
                        <option value="postpaid" {{ old('billing_type', $customer->billing_type) === 'postpaid' ? 'selected' : '' }}>{{ __('Postpaid (Monthly Invoicing)') }}</option>
                    </select>
                </div>

                <!-- Expiry Date -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Expiry Date') }}</label>
                    <input type="date" 
                           name="expiry_date" 
                           value="{{ old('expiry_date', $customer->expiry_date ? $customer->expiry_date->format('Y-m-d') : '') }}"
                           class="w-full h-[36px] px-3 rounded-lg text-xs font-mono transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('expiry_date') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>
            </div>
        </div>

        <!-- Section 4: Initial Status & Administrative Remarks -->
        <div class="bg-white p-3.5 sm:p-5 rounded-xl border border-slate-200 shadow-xs space-y-3.5 sm:space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-sliders"></i>
                </div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('4. Account Status & Admin Notes') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-3.5">
                <!-- Status -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Account Status') }}</label>
                    <select name="status" 
                            class="w-full h-[36px] px-3 rounded-lg text-xs font-medium transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('status') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                        <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>{{ __('Active Line') }}</option>
                        <option value="due" {{ old('status', $customer->status) === 'due' ? 'selected' : '' }}>{{ __('Bill Due') }}</option>
                        <option value="expired" {{ old('status', $customer->status) === 'expired' ? 'selected' : '' }}>{{ __('Expired / Auto-cut') }}</option>
                        <option value="suspended" {{ old('status', $customer->status) === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                        <option value="disabled" {{ old('status', $customer->status) === 'disabled' ? 'selected' : '' }}>{{ __('Disabled') }}</option>
                        <option value="disconnected" {{ old('status', $customer->status) === 'disconnected' ? 'selected' : '' }}>{{ __('Disconnected') }}</option>
                    </select>
                </div>

                <!-- Remarks (Spans 2-3 columns) -->
                <div class="sm:col-span-2 md:col-span-2 xl:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Remarks / Internal Notes') }}</label>
                    <input type="text" 
                           name="remarks" 
                           value="{{ old('remarks', $customer->remarks) }}"
                           placeholder="{{ __('VIP client, fiber route special instructions, etc.') }}" 
                           class="w-full h-[36px] px-3 rounded-lg text-xs transition focus:bg-white focus:border-cyan-500 focus:outline-hidden @error('remarks') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border border-slate-200 text-slate-800 @enderror">
                </div>
            </div>
        </div>

        <!-- Submit Bar (Centralized Clean Action Bar with Responsive Mobile Stack) -->
        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5 bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-xs">
            <a href="{{ route('tenant.customers.index') }}" 
               class="text-center border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 py-2 rounded-lg transition cursor-pointer">
                {{ __('Cancel') }}
            </a>
            <button type="submit" 
                    :disabled="isSubmitting"
                    class="bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs px-6 py-2.5 rounded-lg shadow-xs transition inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                <i class="fas fa-spinner fa-spin text-xs" x-show="isSubmitting" style="display: none;"></i>
                <i class="fas fa-check text-xs" x-show="!isSubmitting"></i>
                <span>{{ __('Update Customer & Sync') }}</span>
            </button>
        </div>

    </form>

</div>
@endsection

@push('scripts')
<script>
function customerEditManager() {
    return {
        fullName: @json(filled(old('name')) ? old('name') : $customer->name),
        mobilePhone: @json(filled(old('phone')) ? old('phone') : $customer->phone),
        pppoeUsername: @json(filled(old('username')) ? old('username') : $customer->username),
        monthlyBill: @json(filled(old('monthly_bill')) ? old('monthly_bill') : $customer->monthly_bill),
        isSubmitting: false,
        errors: {},

        i18n: {
            updatingSyncing: @json(__('Updating & Syncing...')),
            updateCustomerSync: @json(__('Update Customer & Sync')),
            errNameRequired: @json(__('Subscriber full name is required.')),
            errPhoneRequired: @json(__('Primary mobile phone number is required.')),
            errPhoneInvalid: @json(__('Please enter a valid mobile phone number.')),
            errUsernameRequired: @json(__('PPPoE username is required.')),
            errMonthlyBillRequired: @json(__('Monthly bill amount is required.'))
        },

        clearError(field) {
            if (this.errors[field]) {
                delete this.errors[field];
            }
            this.setValidationState(field, false);
        },

        setValidationState(field, invalid) {
            const element = document.querySelector(`[name="${field}"]`);
            if (!element) return;
            element.classList.toggle('!border-rose-400', invalid);
            element.classList.toggle('!ring-1', invalid);
            element.classList.toggle('!ring-rose-200', invalid);
            element.classList.toggle('!bg-rose-50/40', invalid);
            element.classList.toggle('!text-rose-900', invalid);
            element.dispatchEvent(new CustomEvent('validation-state', { detail: { invalid } }));
        },

        syncValidationState() {
            ['name', 'phone', 'username', 'national_id', 'father_name', 'zone_id', 'address', 'connection_type', 'package_id'].forEach((field) => {
                this.setValidationState(field, Boolean(this.errors[field]));
            });
        },

        validateForm() {
            this.errors = {};
            const valueOf = (name) => document.querySelector(`[name="${name}"]`)?.value?.trim() || '';
            if (!valueOf('national_id')) this.errors.national_id = @json(__('National ID is required.'));
            if (!valueOf('father_name')) this.errors.father_name = @json(__('Father / Guardian name is required.'));
            if (!valueOf('address')) this.errors.address = @json(__('Installation address is required.'));
            if (!valueOf('package_id')) this.errors.package_id = @json(__('Package selection is required.'));
            if (!valueOf('connection_type')) this.errors.connection_type = @json(__('Connection protocol is required.'));

            // 1. Validate Name
            const nameValue = valueOf('name');
            const phoneValue = valueOf('phone');
            const usernameValue = valueOf('username');
            if (!nameValue) {
                this.errors.name = this.i18n.errNameRequired;
            }

            // 2. Validate Phone
            if (!phoneValue) {
                this.errors.phone = this.i18n.errPhoneRequired;
            } else if (phoneValue.replace(/[^0-9]/g, '').length < 8) {
                this.errors.phone = this.i18n.errPhoneInvalid;
            }

            // 3. Validate PPPoE Username
            if (!usernameValue) {
                this.errors.username = this.i18n.errUsernameRequired;
            }

            // 4. Validate Monthly Bill
            this.syncValidationState();
            return Object.keys(this.errors).length === 0;
        },

        async submitForm(event) {
            if (this.isSubmitting) return;
            if (!this.validateForm()) {
                const firstErrKey = Object.keys(this.errors)[0];
                const inputEl = document.querySelector(`[name="${firstErrKey}"]`);
                if (inputEl) {
                    inputEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => inputEl.focus(), 300);
                }
                return false;
            }

            this.isSubmitting = true;
            const form = event.currentTarget;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: new FormData(form)
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: @js(__('Updated successfully')),
                            text: result.message || @js(__('Customer updated successfully.')),
                            confirmButtonColor: '#0891b2'
                        });
                    }
                    window.location.href = @js(route('tenant.customers.show', $customer->id));
                    return;
                }

                if (response.status === 422 && result.errors) {
                    this.errors = Object.fromEntries(Object.entries(result.errors).map(([key, messages]) => [key, Array.isArray(messages) ? messages[0] : messages]));
                    this.syncValidationState();
                    const firstError = Object.keys(this.errors)[0];
                    document.querySelector(`[name="${firstError}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    const message = result.message || @js(__('Customer update failed.'));
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: @js(__('Update failed')), text: message, confirmButtonColor: '#e11d48' });
                    else alert(message);
                }
            } catch (error) {
                const message = @js(__('Unable to complete the update. Please try again.'));
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: @js(__('Update failed')), text: message, confirmButtonColor: '#e11d48' });
                else alert(message);
            } finally {
                this.isSubmitting = false;
            }
        },

        onPackageChange(event) {
            const selectEl = event.target;
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            if (selectedOption && selectedOption.dataset.price) {
                this.monthlyBill = selectedOption.dataset.price;
                if (this.$refs.monthlyBillInput) {
                    this.$refs.monthlyBillInput.value = this.monthlyBill;
                }
            }
        }
    };
}
</script>
@endpush
