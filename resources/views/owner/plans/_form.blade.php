@php
    $isEdit = isset($plan) && $plan->exists;
    $featuresValue = old('features', $isEdit && is_array($plan->features) ? implode(', ', $plan->features) : '');
@endphp

<div class="space-y-4">
    {{-- Section 1: Plan Identity --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <i class="fas fa-tag text-cyan-600 text-xs"></i>
            <h2 class="text-xs font-bold text-slate-800">{{ __('Plan Identity') }}</h2>
        </div>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="code" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Plan Code') }}</label>
                <input type="text" id="code" name="code" value="{{ old('code', $plan->code ?? '') }}" placeholder="e.g. P1"
                       class="h-[36px] w-full bg-slate-50 border @error('code') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('code') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Plan Name') }} <span class="text-rose-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $plan->name ?? '') }}" placeholder="e.g. Starter ISP"
                       class="h-[36px] w-full bg-slate-50 border @error('name') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('name') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="badge_text" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Badge Text') }}</label>
                <input type="text" id="badge_text" name="badge_text" value="{{ old('badge_text', $plan->badge_text ?? '') }}" placeholder="e.g. Best Value"
                       class="h-[36px] w-full bg-slate-50 border @error('badge_text') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('badge_text') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="trial_days" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Trial Days') }}</label>
                <input type="number" min="0" id="trial_days" name="trial_days" value="{{ old('trial_days', $plan->trial_days ?? 14) }}"
                       class="h-[36px] w-full bg-slate-50 border @error('trial_days') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('trial_days') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_popular" value="1" {{ old('is_popular', $plan->is_popular ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    <span>{{ __('Mark as Popular / Featured Plan') }}</span>
                </label>
            </div>
        </div>
    </div>

    {{-- Section 2: Pricing & Billing --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <i class="fas fa-money-bill-wave text-cyan-600 text-xs"></i>
            <h2 class="text-xs font-bold text-slate-800">{{ __('Pricing & Billing') }}</h2>
        </div>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="otc_charge" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('OTC Setup Charge') }} <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" id="otc_charge" name="otc_charge" value="{{ old('otc_charge', $plan->otc_charge ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('otc_charge') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('otc_charge') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="monthly_price" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Monthly Price') }} <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" id="monthly_price" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('monthly_price') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('monthly_price') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="premium_monthly_price" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Premium Monthly Price') }}</label>
                <input type="number" step="0.01" min="0" id="premium_monthly_price" name="premium_monthly_price" value="{{ old('premium_monthly_price', $plan->premium_monthly_price ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('premium_monthly_price') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('premium_monthly_price') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="yearly_price" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Yearly Price') }}</label>
                <input type="number" step="0.01" min="0" id="yearly_price" name="yearly_price" value="{{ old('yearly_price', $plan->yearly_price ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('yearly_price') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('yearly_price') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- Section 3: Resource Quotas --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <i class="fas fa-gauge-high text-cyan-600 text-xs"></i>
            <h2 class="text-xs font-bold text-slate-800">{{ __('Resource Quotas & Limits') }}</h2>
        </div>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label for="customer_limit" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Customer Limit') }} <span class="text-rose-500">*</span></label>
                <input type="number" min="1" id="customer_limit" name="customer_limit" value="{{ old('customer_limit', $plan->customer_limit ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('customer_limit') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('customer_limit') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sms_parts_per_cycle" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('SMS Parts / Cycle') }} <span class="text-rose-500">*</span></label>
                <input type="number" min="0" id="sms_parts_per_cycle" name="sms_parts_per_cycle" value="{{ old('sms_parts_per_cycle', $plan->sms_parts_per_cycle ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('sms_parts_per_cycle') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('sms_parts_per_cycle') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="olt_limit" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('OLT Device Limit') }} <span class="text-rose-500">*</span></label>
                <input type="number" min="1" id="olt_limit" name="olt_limit" value="{{ old('olt_limit', $plan->olt_limit ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('olt_limit') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('olt_limit') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mikrotik_limit" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('MikroTik Limit') }} <span class="text-rose-500">*</span></label>
                <input type="number" min="1" id="mikrotik_limit" name="mikrotik_limit" value="{{ old('mikrotik_limit', $plan->mikrotik_limit ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('mikrotik_limit') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('mikrotik_limit') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="reseller_limit" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Reseller Limit') }} <span class="text-rose-500">*</span></label>
                <input type="number" min="0" id="reseller_limit" name="reseller_limit" value="{{ old('reseller_limit', $plan->reseller_limit ?? '') }}"
                       class="h-[36px] w-full bg-slate-50 border @error('reseller_limit') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('reseller_limit') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- Section 4: Feature Entitlements --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <i class="fas fa-shield-halved text-cyan-600 text-xs"></i>
            <h2 class="text-xs font-bold text-slate-800">{{ __('Carrier Network & Feature Entitlements') }}</h2>
        </div>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
            <label class="flex items-center gap-2.5 p-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition">
                <input type="checkbox" name="allow_radius" value="1" {{ old('allow_radius', $plan->allow_radius ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('RADIUS AAA') }}</span>
                    <span class="text-[10px] text-slate-500">{{ __('Allow NAS & RADIUS auth') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition">
                <input type="checkbox" name="allow_wireguard" value="1" {{ old('allow_wireguard', $plan->allow_wireguard ?? false) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('WireGuard VPN') }}</span>
                    <span class="text-[10px] text-slate-500">{{ __('Allow VPN tunnel routing') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition">
                <input type="checkbox" name="allow_snmp_monitoring" value="1" {{ old('allow_snmp_monitoring', $plan->allow_snmp_monitoring ?? true) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('SNMP Polling') }}</span>
                    <span class="text-[10px] text-slate-500">{{ __('OLT & ONU SNMP metrics') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-cyan-200 bg-cyan-50/50 hover:bg-cyan-50 cursor-pointer transition">
                <input type="checkbox" name="allow_live_tv_subdomain" value="1" {{ old('allow_live_tv_subdomain', $plan->allow_live_tv_subdomain ?? false) ? 'checked' : '' }} class="rounded border-cyan-400 text-cyan-600 focus:ring-cyan-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('BDIX Live TV Subdomain') }}</span>
                    <span class="text-[10px] text-cyan-700">{{ __('Custom http://tv.domain DNS') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-indigo-200 bg-indigo-50/50 hover:bg-indigo-50 cursor-pointer transition">
                <input type="checkbox" name="allow_admin_mobile_app" value="1" {{ old('allow_admin_mobile_app', $plan->allow_admin_mobile_app ?? false) ? 'checked' : '' }} class="rounded border-indigo-400 text-indigo-600 focus:ring-indigo-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('Admin Mobile App') }}</span>
                    <span class="text-[10px] text-indigo-700">{{ __('Staff & billing app access') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50 cursor-pointer transition">
                <input type="checkbox" name="allow_customer_mobile_app" value="1" {{ old('allow_customer_mobile_app', $plan->allow_customer_mobile_app ?? false) ? 'checked' : '' }} class="rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('Customer Mobile App') }}</span>
                    <span class="text-[10px] text-emerald-700">{{ __('Subscriber portal app access') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-amber-200 bg-amber-50/50 hover:bg-amber-50 cursor-pointer transition">
                <input type="checkbox" name="allow_tenant_portal" value="1" {{ old('allow_tenant_portal', $plan->allow_tenant_portal ?? false) ? 'checked' : '' }} class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('Public Website / Portal') }}</span>
                    <span class="text-[10px] text-amber-700">{{ __('Branded site & portal settings') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-blue-200 bg-blue-50/50 hover:bg-blue-50 cursor-pointer transition">
                <input type="checkbox" name="allow_customer_portal" value="1" {{ old('allow_customer_portal', $plan->allow_customer_portal ?? true) ? 'checked' : '' }} class="rounded border-blue-400 text-blue-600 focus:ring-blue-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('Customer Self-Care Portal') }}</span>
                    <span class="text-[10px] text-blue-700">{{ __('Web login, bills & tickets') }}</span>
                </div>
            </label>

            <label class="flex items-center gap-2.5 p-3 rounded-md border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50 cursor-pointer transition">
                <input type="checkbox" name="allow_whatsapp_gateway" value="1" {{ old('allow_whatsapp_gateway', $plan->allow_whatsapp_gateway ?? false) ? 'checked' : '' }} class="rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500">
                <div>
                    <span class="font-bold text-slate-800 block">{{ __('WhatsApp Gateway') }}</span>
                    <span class="text-[10px] text-emerald-700">{{ __('Self-hosted QR notifications') }}</span>
                </div>
            </label>

            <div class="p-3 rounded-md border border-slate-200 bg-slate-50/60">
                <label for="whatsapp_daily_limit" class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('WhatsApp Daily Limit') }}</label>
                <input type="number" min="0" max="5000" id="whatsapp_daily_limit" name="whatsapp_daily_limit" value="{{ old('whatsapp_daily_limit', $plan->whatsapp_daily_limit ?? 0) }}"
                       class="h-[34px] w-full bg-white border @error('whatsapp_daily_limit') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs px-2.5 focus:border-cyan-500 focus:outline-hidden">
                @error('whatsapp_daily_limit') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- Section 5: Plan Features List --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <i class="fas fa-list-check text-cyan-600 text-xs"></i>
            <h2 class="text-xs font-bold text-slate-800">{{ __('Plan Features List') }}</h2>
        </div>
        <div class="p-4">
            <label for="features" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Features (Comma or Line Separated)') }}</label>
            <textarea id="features" name="features" rows="3" placeholder="100 Customers Limit, 1 OLT Device, 1 MikroTik Router, SMS Gateway Support"
                      class="w-full bg-slate-50 border @error('features') border-rose-500 @else border-slate-200 @enderror rounded-md text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden">{{ $featuresValue }}</textarea>
            @error('features') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
