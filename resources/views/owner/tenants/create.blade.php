@extends('owner.layouts.app')

@section('page-title', 'Provision New ISP Tenant')

@section('content')
    <div class="w-full max-w-5xl mx-auto space-y-3" x-data="{ showAdminPassword: false }">

    <!-- Top Navigation Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-blue-100 bg-blue-50 text-blue-600">
                <i class="fas fa-building text-xs" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <h2 class="truncate text-sm font-bold text-slate-900 tracking-tight">Add New ISP Organization</h2>
            </div>
        </div>
        <a href="{{ route('owner.tenants.index') }}" class="inline-flex h-[34px] items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
            <i class="fas fa-arrow-left text-[10px]"></i>
            <span>Back to List</span>
        </a>
    </div>

    <!-- Create Tenant Form Card -->
    <div class="rounded-lg bg-white border border-slate-200 p-4 md:p-5 shadow-xs">
        <form action="{{ route('owner.tenants.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: ISP Company Details -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-building text-[11px]"></i>
                    <span>ISP Organization Profile</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3" x-data="{ domainMode: '{{ old('domain_mode', 'custom') }}' }">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Organization / Brand Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. SpeedNet ISP" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500 transition">
                        @error('name')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Full Company Legal Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required placeholder="e.g. SpeedNet Broadband Ltd." class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500 transition">
                        @error('company_name')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Domain Mode</label>
                        <select name="domain_mode" x-model="domainMode" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                            <option value="custom">Custom Domain</option>
                            <option value="platform">Subdomain</option>
                        </select>
                    </div>

                    <div x-show="domainMode === 'platform'" x-cloak>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sub-Domain Slug *</label>
                        <div class="flex items-center">
                            <input type="text" name="slug" value="{{ old('slug') }}" :required="domainMode === 'platform'" placeholder="speednet" class="w-full px-3 py-1.5 rounded-l-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono">
                            <span class="px-2.5 py-1.5 bg-slate-100 border border-l-0 border-slate-200 text-slate-500 text-xs rounded-r-lg font-mono">.{{ parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost() }}</span>
                        </div>
                        @error('slug')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="domainMode === 'custom'" x-cloak>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">ISP Custom Domain *</label>
                        <input type="text" name="custom_domain" value="{{ old('custom_domain', old('domain')) }}" :required="domainMode === 'custom'" placeholder="tithidigital.com or portal.tithidigital.com" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono">
                        <p class="text-[10px] text-slate-400 mt-1">Point DNS A record to this platform before verification.</p>
                        @error('custom_domain')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hotline / Phone Number *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="017XXXXXXXX" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('phone')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Official Email Address *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="billing@speednet.com" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('email')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Office / Billing Address</label>
                        <input type="text" name="address" value="{{ old('address') }}" placeholder="House #, Road #, City..." class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                    </div>
                </div>
            </div>

            <!-- Section 2: Subscription Plan & Validity -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-purple-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-layer-group text-[11px]"></i>
                    <span>SaaS Subscription Plan & Initial Validity</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Select SaaS Subscription Plan *</label>
                        <select name="saas_plan_id" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold">
                            <option value="">Choose a plan...</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('saas_plan_id') == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} (@currency($plan->monthly_price)/mo • Max {{ number_format($plan->customer_limit) }} Customers)
                                </option>
                            @endforeach
                        </select>
                        @error('saas_plan_id')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Initial Validity Period</label>
                        <select name="duration_months" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold">
                            <option value="trial" {{ old('duration_months') === 'trial' ? 'selected' : '' }}>Free Trial ({{ $globalSettings['default_trial_days'] ?? 14 }} Days)</option>
                            <option value="1" {{ old('duration_months', '1') === '1' ? 'selected' : '' }}>1 Month (Standard)</option>
                            <option value="3" {{ old('duration_months') === '3' ? 'selected' : '' }}>3 Months</option>
                            <option value="6" {{ old('duration_months') === '6' ? 'selected' : '' }}>6 Months</option>
                            <option value="12" {{ old('duration_months') === '12' ? 'selected' : '' }}>1 Year (12 Months)</option>
                        </select>
                    </div>

                    <div>
                        <span class="block text-[11px] font-semibold text-slate-600 mb-1">SMS Service</span>
                        <div class="flex items-center h-[34px] border border-slate-200 bg-slate-50 px-3 rounded-lg">
                            <label for="platform_sms_enabled" class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input id="platform_sms_enabled" type="checkbox" name="platform_sms_enabled" value="1" @checked(old('platform_sms_enabled')) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>Enable platform SMS service</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Primary ISP Admin Credentials -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-user-shield text-[11px]"></i>
                    <span>Primary ISP Administrator Account</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Admin Full Name *</label>
                        <input type="text" name="admin_name" value="{{ old('admin_name') }}" required placeholder="e.g. Tanvir Ahmed" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('admin_name')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Login Email Address *</label>
                        <input type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="admin@speednet.com" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('admin_email')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Secure Password *</label>
                        <div class="relative">
                            <input :type="showAdminPassword ? 'text' : 'password'" name="admin_password" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters" class="w-full px-3 py-1.5 pr-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-blue-500 focus:outline-hidden">
                            <button type="button" @click="showAdminPassword = !showAdminPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600" :aria-label="showAdminPassword ? 'Hide password' : 'Show password'">
                                <i :class="showAdminPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-[11px]"></i>
                            </button>
                        </div>
                        @error('admin_password')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <!-- Form Submit Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <a href="{{ route('owner.tenants.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                    <i class="fas fa-check-circle text-[10px]"></i>
                    <span>Provision Tenant Account</span>
                </button>
            </div>

        </form>
    </div>

</div>
@endsection
