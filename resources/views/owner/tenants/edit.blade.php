@extends('owner.layouts.app')

@section('page-title', 'Edit Tenant: ' . $tenant->name)

@section('content')
    <div class="w-full max-w-5xl mx-auto space-y-3" x-data="{ showAdminPassword: false, domainMode: '{{ old('domain_mode', $tenant->domain_mode ?: 'custom') }}' }">

    <!-- Top Navigation Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-blue-100 bg-blue-50 text-blue-600">
                <i class="fas fa-pen-to-square text-xs" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <h2 class="truncate text-sm font-bold text-slate-900 tracking-tight">Edit ISP Tenant Settings</h2>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}" class="inline">
                @csrf
                <button type="submit" class="inline-flex h-[34px] items-center gap-1.5 rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700 cursor-pointer">
                    <i class="fas fa-sign-in-alt text-[10px]"></i>
                    <span>Login as Admin</span>
                </button>
            </form>
            <a href="{{ route('owner.tenants.index') }}" class="inline-flex h-[34px] items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    <!-- Edit Tenant Form Card -->
    <div class="rounded-lg bg-white border border-slate-200 p-4 md:p-5 shadow-xs">
        <form action="{{ route('owner.tenants.update', $tenant) }}" method="POST" novalidate class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: SaaS Subscription Plan & Account Status -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-purple-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-layer-group text-[11px]"></i>
                    <span>SaaS Subscription Plan &amp; Account Status</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Select SaaS Subscription Plan <span class="text-rose-600">*</span></label>
                        <select name="saas_plan_id" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('saas_plan_id') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-semibold">
                            <option value="">Choose a plan...</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('saas_plan_id', $tenant->saas_plan_id) == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} (@currency($plan->monthly_price)/mo • Max {{ number_format($plan->customer_limit) }} Customers)
                                </option>
                            @endforeach
                        </select>
                        @error('saas_plan_id')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Validity Period</label>
                        <select name="duration_months" class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('duration_months') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-semibold">
                            <option value="">{{ $tenant->subscription_expires_at ? 'Keep Current (' . $tenant->subscription_expires_at->format('d M Y') . ')' : 'Keep Current (Lifetime)' }}</option>
                            <option value="trial" {{ old('duration_months') === 'trial' ? 'selected' : '' }}>Free Trial ({{ $globalSettings['default_trial_days'] ?? 14 }} Days)</option>
                            <option value="1" {{ old('duration_months') === '1' ? 'selected' : '' }}>1 Month (Standard)</option>
                            <option value="3" {{ old('duration_months') === '3' ? 'selected' : '' }}>3 Months</option>
                            <option value="6" {{ old('duration_months') === '6' ? 'selected' : '' }}>6 Months</option>
                            <option value="12" {{ old('duration_months') === '12' ? 'selected' : '' }}>1 Year (12 Months)</option>
                        </select>
                        @error('duration_months')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Status <span class="text-rose-600">*</span></label>
                        <select name="status" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('status') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-semibold">
                            <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="pending" {{ old('status', $tenant->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="cancelled" {{ old('status', $tenant->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        @error('status')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <span class="block text-[11px] font-semibold text-slate-600 mb-1">SMS Service</span>
                        <div class="flex items-center h-[34px] border border-slate-200 bg-slate-50 px-3 rounded-lg">
                            <label for="platform_sms_enabled" class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input id="platform_sms_enabled" type="checkbox" name="platform_sms_enabled" value="1" @checked(old('platform_sms_enabled', $tenant->platform_sms_enabled)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>Enable platform SMS service</span>
                            </label>
                        </div>
                    </div>
                </div>

                @php $activeSub = $tenant->subscriptions->first(); @endphp
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Subscription Expiry Date</label>
                        <input type="date" name="subscription_expires_at" value="{{ old('subscription_expires_at', $tenant->subscription_expires_at ? $tenant->subscription_expires_at->format('Y-m-d') : ($activeSub?->current_period_end ? $activeSub->current_period_end->format('Y-m-d') : '')) }}" class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('subscription_expires_at') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-mono">
                        @error('subscription_expires_at')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Next Billing Date</label>
                        <input type="date" name="next_billing_date" value="{{ old('next_billing_date', $activeSub?->next_billing_date ? $activeSub->next_billing_date->format('Y-m-d') : '') }}" class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('next_billing_date') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-mono">
                        @error('next_billing_date')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Grace Period Ends</label>
                        <input type="date" name="grace_period_ends_at" value="{{ old('grace_period_ends_at', $activeSub?->grace_period_ends_at ? $activeSub->grace_period_ends_at->format('Y-m-d') : '') }}" class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('grace_period_ends_at') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-mono">
                        @error('grace_period_ends_at')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <span class="block text-[11px] font-semibold text-slate-600 mb-1">Auto-Renew</span>
                        <div class="flex items-center h-[34px] border border-slate-200 bg-slate-50 px-3 rounded-lg">
                            <label for="auto_renew" class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input id="auto_renew" type="checkbox" name="auto_renew" value="1" @checked(old('auto_renew', $activeSub?->auto_renew ?? false)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>Enable auto-renew</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: ISP Organization Profile -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-building text-[11px]"></i>
                    <span>ISP Organization Profile</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Organization / Brand Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('name') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs focus:ring-1 focus:ring-blue-500 transition">
                        @error('name')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Full Company Legal Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('company_name') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs focus:ring-1 focus:ring-blue-500 transition">
                        @error('company_name')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Domain Mode <span class="text-rose-600">*</span></label>
                        <select name="domain_mode" x-model="domainMode" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('domain_mode') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs">
                            <option value="">Choose domain mode...</option>
                            <option value="custom" @selected(old('domain_mode', $tenant->domain_mode) === 'custom')>Custom Domain</option>
                            <option value="platform" @selected(old('domain_mode', $tenant->domain_mode) === 'platform')>Subdomain</option>
                        </select>
                        @error('domain_mode')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="domainMode === 'platform'" x-cloak>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sub-Domain Slug <span class="text-rose-600">*</span></label>
                        <div class="flex items-center">
                            <input type="text" name="slug" value="{{ old('slug', $tenant->slug) }}" :required="domainMode === 'platform'" class="w-full h-[34px] px-3 rounded-l-lg bg-slate-50 border @error('slug') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-mono">
                            <span class="h-[34px] px-2.5 flex items-center bg-slate-100 border border-l-0 border-slate-200 text-slate-500 text-xs rounded-r-lg font-mono">.{{ config('app.owner_domain') ?: request()->getHost() }}</span>
                        </div>
                        @error('slug')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="domainMode === 'custom'" x-cloak>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">ISP Custom Domain <span class="text-rose-600">*</span></label>
                        <input type="text" name="custom_domain" value="{{ old('custom_domain', $tenant->custom_domain ?: $tenant->domain) }}" :required="domainMode === 'custom'" class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('custom_domain') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs font-mono">
                        @error('custom_domain')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hotline / Phone Number <span class="text-rose-600">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('phone') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs">
                        @error('phone')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Alternative Phone Number <span class="text-rose-600">*</span></label>
                        <input type="text" name="alt_phone" value="{{ old('alt_phone', $tenant->alt_phone) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('alt_phone') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs">
                        @error('alt_phone')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Official Email Address <span class="text-rose-600">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('email') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs">
                        @error('email')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Office / Billing Address <span class="text-rose-600">*</span></label>
                        <input type="text" name="address" value="{{ old('address', $tenant->address) }}" required class="w-full h-[34px] px-3 rounded-lg bg-slate-50 border @error('address') border-rose-500 @else border-slate-200 @enderror text-slate-800 text-xs">
                        @error('address')<p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <!-- Form Submit Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <a href="{{ route('owner.tenants.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-save text-[10px]"></i>
                    <span>Save Tenant Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
