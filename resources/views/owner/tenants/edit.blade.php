@extends('owner.layouts.app')

@section('page-title', 'Edit Tenant: ' . $tenant->name)

@section('content')
    <div class="w-full max-w-5xl mx-auto space-y-3">

    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-blue-100 bg-blue-50 text-blue-600">
                <i class="fas fa-pen-to-square text-xs" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900 tracking-tight">Edit ISP Tenant Settings</h2>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}" class="inline">
                @csrf
                <button type="submit" class="inline-flex h-[34px] items-center gap-1.5 rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">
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

    <!-- Edit Form Card -->
    <div class="rounded-lg bg-white border border-slate-200 p-4 md:p-5 shadow-xs">
        <form action="{{ route('owner.tenants.update', $tenant) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: ISP Organization Details -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-building text-[11px]"></i>
                    <span>ISP Organization Profile</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Organization / Brand Name *</label>
                        <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                        @error('name')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Company Legal Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                        @error('company_name')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sub-Domain Slug *</label>
                        <div class="flex items-center">
                            <input type="text" name="slug" value="{{ old('slug', $tenant->slug) }}" required class="w-full px-3 py-1.5 rounded-l-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono">
                            <span class="px-2.5 py-1.5 bg-slate-100 border border-l-0 border-slate-200 text-slate-500 text-xs rounded-r-lg font-mono">.{{ parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost() }}</span>
                        </div>
                        @error('slug')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">ISP Custom Domain (Optional)</label>
                        <input type="text" name="custom_domain" value="{{ old('custom_domain', $tenant->custom_domain ?: $tenant->domain) }}" placeholder="tithidigital.com or portal.tithidigital.com" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono">
                        <p class="text-[10px] text-slate-400 mt-1">DNS must point to this platform before verification.</p>
                        @error('custom_domain')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                        @if($tenant->custom_domain ?: $tenant->domain)
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="text-[10px] font-semibold {{ ($tenant->domain_status ?? 'pending') === 'verified' ? 'text-emerald-600' : 'text-amber-600' }}">{{ ucfirst($tenant->domain_status ?? 'pending') }}</span>
                                <button type="submit" form="verify-domain-form" class="text-[10px] text-blue-600 hover:text-blue-700 font-semibold">Verify DNS</button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Domain Mode</label>
                        <select name="domain_mode" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                            @foreach(['platform' => 'Platform subdomain only', 'custom' => 'Custom domain only', 'both' => 'Both (custom primary + platform fallback)'] as $mode => $label)
                                <option value="{{ $mode }}" {{ old('domain_mode', $tenant->domain_mode ?? 'platform') === $mode ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Hotline / Phone *</label>
                        <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('phone')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Official Email *</label>
                        <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        @error('email')<p class="text-rose-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Office / Billing Address</label>
                        <input type="text" name="address" value="{{ old('address', $tenant->address) }}" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                    </div>
                </div>
            </div>

            <!-- Section 2: Subscription & Account Status -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-purple-600 mb-3 pb-1.5 border-b border-slate-100 flex items-center gap-1.5">
                    <i class="fas fa-layer-group text-[11px]"></i>
                    <span>SaaS Subscription & Account Status</span>
                </span>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <span class="block text-[11px] font-semibold text-slate-600 mb-1">SMS Service</span>
                        <div class="flex items-center h-[34px] border border-slate-200 bg-slate-50 px-3 rounded-lg">
                            <label for="platform_sms_enabled" class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input id="platform_sms_enabled" type="checkbox" name="platform_sms_enabled" value="1" @checked(old('platform_sms_enabled', $tenant->platform_sms_enabled)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>Enable platform SMS service</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Assigned Plan *</label>
                        <select name="saas_plan_id" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('saas_plan_id', $tenant->saas_plan_id) == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} (@currency($plan->monthly_price)/mo • Max {{ number_format($plan->customer_limit) }} Users)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Status *</label>
                        <select name="status" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold">
                            <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="pending" {{ old('status', $tenant->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="cancelled" {{ old('status', $tenant->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Subscription Expiry Date</label>
                        <input type="date" name="subscription_expires_at" value="{{ old('subscription_expires_at', $tenant->subscription_expires_at ? \Carbon\Carbon::parse($tenant->subscription_expires_at)->format('Y-m-d') : '') }}" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prepaid Wallet Balance ({{ $currencySymbol ?? '৳' }})</label>
                        <input type="number" step="0.01" name="wallet_balance" value="{{ old('wallet_balance', $tenant->wallet_balance) }}" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono">
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <a href="{{ route('owner.tenants.index') }}" class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                    <i class="fas fa-save text-[10px]"></i>
                    <span>Save Changes</span>
                </button>
            </div>

        </form>

    @if($tenant->custom_domain ?: $tenant->domain)
        <form id="verify-domain-form" method="POST" action="{{ route('owner.tenants.verify-domain', $tenant) }}" class="hidden">
            @csrf
        </form>
    @endif
    </div>

</div>
@endsection
