@extends('owner.layouts.app')

@section('page-title', $tenant->name . ' - Complete Overview')

@section('content')
<div class="space-y-4" x-data="{
    extendModalOpen: false,
    logServerModalOpen: false,
    logDocsModalOpen: false,
    ipLogMode: '{{ old('ip_log_mode', $tenant->ip_log_mode ?? 'platform') }}',
    subModalOpen: false,
    extendType: '1_month',
    customDate: '',

    copyToClipboard(text) {
        navigator.clipboard.writeText(text);
        alert('Copied to clipboard: ' + text);
    }
}">


    @php
        $admin = $tenant->users->where('role', 'isp_admin')->first() ?? $tenant->users->first();
        $activeSub = $tenant->subscriptions->first();
        $expiryDate = $tenant->subscription_expires_at ? \Carbon\Carbon::parse($tenant->subscription_expires_at) : ($activeSub?->current_period_end);
        $isExpired = $expiryDate ? $expiryDate->isPast() : false;
        $daysLeft = $expiryDate ? ceil(now()->floatDiffInDays($expiryDate, false)) : null;
    @endphp

    <!-- Top Organization Header & Actions Banner -->
    <div class="owner-global-header bg-white p-[5px] sm:p-3 rounded-lg border border-slate-200 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-2 sm:gap-3">
        
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center font-extrabold text-sm shadow-xs flex-shrink-0">
                {{ strtoupper(substr($tenant->name, 0, 1)) }}
            </div>
            <div class="owner-global-header-title min-w-0">
                <div class="flex items-center gap-2 flex-nowrap">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 tracking-tight truncate">{{ $tenant->name }}</h2>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono text-[10px] font-bold border border-slate-200">
                        ID: #{{ $tenant->id }}
                    </span>
                    @if ($tenant->status === 'active' && !$isExpired)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Active License
                        </span>
                    @elseif($tenant->status === 'active' && $isExpired)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Expired Subscription
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Suspended Account
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="owner-global-header-actions grid grid-cols-3 sm:flex sm:items-center sm:justify-end gap-1 sm:flex-wrap lg:flex-nowrap lg:max-w-none lg:overflow-visible">
            
            <!-- 1-Click Login / Impersonate -->
            <form id="impersonate-tenant-form-{{ $tenant->id }}" method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}" class="w-full sm:w-auto">
                @csrf
                <button type="button"
                        onclick="confirmSwalAction('impersonate-tenant-form-{{ $tenant->id }}', 'Login as {{ addslashes($tenant->name) }}?', 'You will be redirected to this tenant admin panel.', 'Yes, Login', '#2563eb', 'question')"
                        class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[10px] shadow-xs transition flex items-center gap-1">
                <i class="fas fa-sign-in-alt text-[10px]"></i>
                <span>Login</span>
                </button>
            </form>

            <!-- Quick Extend Validity -->
            <button type="button" 
                    @click="extendModalOpen = true"
                    class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-calendar-plus text-[10px]"></i>
                <span>Extend</span>
            </button>

            <!-- Edit Settings -->
            <a href="{{ route('owner.tenants.edit', $tenant) }}" 
               class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-semibold text-[10px] transition flex items-center gap-1">
                <i class="fas fa-pencil-alt text-[10px]"></i>
                <span>Edit</span>
            </a>

            <!-- Toggle Status -->
            <form id="toggle-status-form-{{ $tenant->id }}" action="{{ route('owner.tenants.toggle-status', $tenant) }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="button"
                        onclick="confirmSwalAction('toggle-status-form-{{ $tenant->id }}', '{{ $tenant->status === 'active' ? 'Suspend' : 'Activate' }} {{ addslashes($tenant->name) }}?', 'Are you sure you want to change this tenant account status?', 'Yes, {{ $tenant->status === 'active' ? 'Suspend' : 'Activate' }}', '{{ $tenant->status === 'active' ? '#d97706' : '#059669' }}', 'warning')"
                        class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md {{ $tenant->status === 'active' ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }} font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                    <i class="fas {{ $tenant->status === 'active' ? 'fa-ban' : 'fa-check' }} text-[10px]"></i>
                    <span>{{ $tenant->status === 'active' ? 'Suspend' : 'Activate' }}</span>
                </button>
            </form>

            <!-- Toggle IP Log Access -->
            <form id="toggle-ip-log-form-{{ $tenant->id }}" action="{{ route('owner.tenants.toggle-ip-log', $tenant) }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="button"
                        onclick="confirmSwalAction('toggle-ip-log-form-{{ $tenant->id }}', '{{ $tenant->ip_log_enabled ? 'Disable' : 'Enable' }} IP Logging for {{ addslashes($tenant->name) }}?', 'Are you sure you want to {{ $tenant->ip_log_enabled ? 'disable' : 'enable' }} IP/CGNAT logging access for this tenant?', 'Yes, {{ $tenant->ip_log_enabled ? 'Disable' : 'Enable' }}', '{{ $tenant->ip_log_enabled ? '#64748b' : '#0284c7' }}', 'question')"
                        class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md {{ $tenant->ip_log_enabled ? 'bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200' }} font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                    <i class="fas fa-network-wired text-[10px]"></i>
                    <span>IP Log: {{ $tenant->ip_log_enabled ? 'ON' : 'OFF' }}</span>
                </button>
            </form>

            <!-- Log Server Mode Button -->
            <button type="button"
                    @click="logServerModalOpen = true"
                    class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-server text-[10px]"></i>
                <span>Log Server</span>
            </button>

            <!-- Log Server Documentation Button -->
            <button type="button"
                    @click="logDocsModalOpen = true"
                    class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-teal-50 text-teal-700 hover:bg-teal-100 border border-teal-200 font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-book text-[10px]"></i>
                <span>{{ __('Log Server Docs') }}</span>
            </button>

            <!-- Delete Button -->
            <button type="button" 
                    onclick="confirmDeleteTenant({{ $tenant->id }}, '{{ addslashes($tenant->name) }}')"
                    class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1 rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 font-semibold text-[10px] transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-trash-alt text-[10px]"></i>
                <span>Delete</span>
            </button>
            <form id="delete-tenant-form-{{ $tenant->id }}" 
                  action="{{ route('owner.tenants.destroy', $tenant) }}" 
                  method="POST" 
                  class="hidden">
                @csrf
                @method('DELETE')
            </form>

            <!-- Back to Index -->
            <a href="{{ route('owner.tenants.index') }}" 
               class="w-full sm:w-auto justify-center whitespace-nowrap px-2 py-1.5 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold text-[10px] transition flex items-center gap-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back</span>
            </a>

        </div>

    </div>

    <!-- 6-Column KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">

        <!-- KPI 1: Assigned Plan -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-purple-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">Assigned Plan</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block truncate">{{ $tenant->plan->name ?? 'Custom Plan' }}</span>
                <span class="text-[10px] text-purple-600 font-mono font-semibold block truncate">
                    @currency($tenant->plan->monthly_price ?? 0)<span class="text-[9.5px] font-normal text-slate-400">/mo</span>
                </span>
            </div>
        </div>

        <!-- KPI 2: Capacity Limit -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-blue-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-users"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">Capacity Limit</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">
                    {{ number_format($customerCount) }} / {{ number_format($tenant->plan->customer_limit ?? 0) }}
                </span>
                <span class="text-[10px] text-slate-400 block truncate">Used / Max subscribers</span>
            </div>
        </div>

        <!-- KPI 3: Expiry Date -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 {{ $isExpired ? 'bg-rose-600' : 'bg-emerald-600' }} text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas {{ $isExpired ? 'fa-hourglass-end' : 'fa-clock' }}"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">Expiry Date</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">
                    {{ $expiryDate ? $expiryDate->format('d M, Y') : 'Lifetime' }}
                </span>
                @if($expiryDate)
                    @if($isExpired)
                        <span class="text-[10px] text-rose-600 font-bold block truncate">Expired {{ abs($daysLeft) }}d ago</span>
                    @elseif($daysLeft <= 7)
                        <span class="text-[10px] text-amber-600 font-bold block truncate">{{ $daysLeft }}d remaining</span>
                    @else
                        <span class="text-[10px] text-emerald-600 font-bold block truncate">{{ $daysLeft }}d remaining</span>
                    @endif
                @else
                    <span class="text-[10px] text-slate-400 block truncate">No expiration</span>
                @endif
            </div>
        </div>

        <!-- KPI 4: Total Customers -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-cyan-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-user-friends"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">Total Customers</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">{{ number_format($customerCount) }}</span>
                <span class="text-[10px] text-slate-400 block truncate">Registered</span>
            </div>
        </div>

        <!-- KPI 5: Online Routers -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-server"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">MikroTik Quota</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">{{ number_format($totalRouters) }} / {{ number_format($tenant->plan->router_limit ?? 1) }}</span>
                <span class="text-[10px] text-emerald-600 font-semibold block truncate">Online: {{ number_format($onlineRouters) }}</span>
            </div>
        </div>

        <!-- KPI 6: OLT / ONU -->
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-amber-500 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-network-wired"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">OLT / ONU Quota</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">{{ number_format($totalOlts) }} / {{ number_format($tenant->plan->olt_limit ?? 1) }} OLT</span>
                <span class="text-[10px] text-slate-400 block truncate">ONU: {{ number_format($totalOnus) }}</span>
            </div>
        </div>

    </div>

    <!-- SMS Summary & Quota Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-sky-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">Sent SMS</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">{{ number_format($tenant->total_sms_count) }} SMS</span>
                <span class="text-[10px] text-slate-400 block truncate">Total dispatched</span>
            </div>
        </div>
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-coins"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">SMS Cost</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">@currency($tenant->total_sms_cost)</span>
                <span class="text-[10px] text-slate-400 block truncate">Total billed</span>
            </div>
        </div>
        <div class="rounded-lg bg-white border border-slate-200 shadow-xs flex overflow-hidden">
            <div class="w-11 bg-violet-600 text-white flex items-center justify-center flex-shrink-0 text-sm">
                <i class="fas fa-sms"></i>
            </div>
            <div class="p-2.5 min-w-0 flex-1 space-y-0.5">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block truncate">SMS Quota ({{ $smsQuota['enabled'] ? 'ON' : 'OFF' }})</span>
                <span class="text-sm font-extrabold text-slate-900 tracking-tight block font-mono truncate">{{ number_format($smsQuota['used']) }} / {{ number_format($smsQuota['limit']) }}</span>
                <span class="text-[10px] text-slate-400 block truncate">Remaining: {{ number_format($smsQuota['remaining']) }} parts</span>
            </div>
        </div>
    </div>

    <!-- Subscription Lifecycle Management Bar (If subscription exists) -->
    @if($activeSub)
        <div class="p-4 rounded-lg bg-purple-50/80 border border-purple-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-purple-950">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="font-extrabold text-sm text-purple-900">Active Subscription: {{ $activeSub->plan->name ?? 'Standard Plan' }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-purple-700 border border-purple-300 uppercase">
                        {{ $activeSub->status }}
                    </span>
                    @if($activeSub->auto_renew)
                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-100 text-emerald-800">Auto-Renew ON</span>
                    @endif
                </div>
                <p class="text-[11px] text-purple-800 font-mono">
                    Period: <strong>{{ $activeSub->current_period_start ? $activeSub->current_period_start->format('d M, Y') : '—' }}</strong> → 
                    <strong>{{ $activeSub->current_period_end ? $activeSub->current_period_end->format('d M, Y') : '—' }}</strong> • 
                    Next Billing: <strong>{{ $activeSub->next_billing_date ? $activeSub->next_billing_date->format('d M, Y') : '—' }}</strong> • 
                    Grace Period Ends: <strong>{{ $activeSub->grace_period_ends_at ? $activeSub->grace_period_ends_at->format('d M, Y') : 'N/A' }}</strong>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <form id="renew-sub-form-{{ $activeSub->id }}" action="{{ route('owner.billing.subscriptions.renew', $activeSub) }}" method="POST">
                    @csrf
                    <button type="button"
                            onclick="confirmSwalAction('renew-sub-form-{{ $activeSub->id }}', 'Renew Subscription (+1 Cycle)?', 'This will extend the active subscription by 1 billing cycle.', 'Yes, Renew Now', '#9333ea', 'question')"
                            class="px-3.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-sync-alt text-[10px]"></i>
                        <span>Renew (+1 Cycle)</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Complete 360-Degree Overview Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        
        <!-- Left 2 Cols: Identity, Endpoints & Invoices -->
        <div class="lg:col-span-2 space-y-4">
            
            <!-- Card 1: Corporate Profile & Technical Endpoints -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3.5">
                <h3 class="font-bold text-slate-900 text-xs pb-2 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-building text-blue-600"></i>
                        <span>Corporate Profile & Platform Endpoints</span>
                    </div>
                    <a href="{{ route('owner.tenants.edit', $tenant) }}" class="text-blue-600 hover:underline text-[11px] font-semibold">
                        Edit Info
                    </a>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Organization / Brand Name</span>
                        <span class="text-slate-900 font-bold text-xs">{{ $tenant->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Company Legal Registered Entity</span>
                        <span class="text-slate-800 font-semibold">{{ $tenant->company_name ?: $tenant->name }}</span>
                    </div>

                    <!-- Active Domain Endpoint with 1-Click Copy -->
                    @php
                        $ownerHost = config('app.owner_domain') ?: request()->getHost();
                        $displayDomain = $tenant->domain_mode === 'platform'
                            ? ($tenant->slug . '.' . $ownerHost)
                            : ($tenant->custom_domain ?: $tenant->domain ?: ($tenant->slug . '.' . $ownerHost));
                    @endphp
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">{{ $tenant->domain_mode === 'platform' ? 'Subdomain URL' : 'Domain URL' }}</span>
                        <div class="flex items-center justify-between gap-1.5 mt-1">
                            <span class="font-mono font-bold text-blue-700 text-xs truncate">{{ $displayDomain }}</span>
                            <div class="flex items-center gap-1 flex-shrink-0">
                                <button type="button" 
                                        @click="copyToClipboard('{{ $displayDomain }}')" 
                                        title="Copy URL"
                                        class="p-1 rounded bg-white hover:bg-slate-200 text-slate-600 border border-slate-200 text-[10px]">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <a href="https://{{ $displayDomain }}" target="_blank" title="Visit Portal" class="p-1 rounded bg-white hover:bg-slate-200 text-blue-600 border border-slate-200 text-[10px]">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Custom Domain -->
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Custom Domain CNAME</span>
                        <span class="font-mono text-slate-700 text-xs font-semibold mt-1 block">
                            {{ $tenant->domain ?: 'Not Configured' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Official Contact Hotline</span>
                        <a href="tel:{{ $tenant->phone }}" class="text-slate-900 font-semibold hover:text-blue-600 transition flex items-center gap-1.5">
                            <i class="fas fa-phone text-slate-400 text-[10px]"></i>
                            <span>{{ $tenant->phone }}</span>
                        </a>
                    </div>
                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Official Email Address</span>
                        <a href="mailto:{{ $tenant->email }}" class="text-slate-900 font-semibold hover:text-blue-600 transition flex items-center gap-1.5">
                            <i class="fas fa-envelope text-slate-400 text-[10px]"></i>
                            <span>{{ $tenant->email }}</span>
                        </a>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="text-slate-400 text-[10.5px] block font-medium">Physical / Registered Office Address</span>
                        <span class="text-slate-700">{{ $tenant->address ?: 'No official office address specified.' }}</span>
                    </div>
                </div>
            </div>

            <!-- Card 2: SaaS Plan Specifications -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3.5">
                <h3 class="font-bold text-slate-900 text-xs pb-2 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-layer-group text-purple-600"></i>
                        <span>SaaS Subscription Plan Specifications</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 font-bold text-[10.5px]">
                        {{ $tenant->plan->name ?? 'Custom Plan' }}
                    </span>
                </h3>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Monthly Fee</span>
                        <span class="font-mono font-bold text-slate-900 text-xs mt-0.5 block">@currency($tenant->plan->monthly_price ?? 0)</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">OTC Setup Fee</span>
                        <span class="font-mono font-bold text-slate-900 text-xs mt-0.5 block">@currency($tenant->plan->otc_charge ?? 0)</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Customer Limit</span>
                        <span class="font-mono font-bold text-blue-700 text-xs mt-0.5 block">{{ number_format($tenant->plan->customer_limit ?? 0) }} Users</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Mikrotik / OLT</span>
                        <span class="font-mono font-bold text-purple-700 text-xs mt-0.5 block">{{ $tenant->plan->olt_limit ?? 1 }} OLT Limit</span>
                    </div>
                </div>
            </div>

            <!-- Card 3: Recent Billing History Table -->
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-xs">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                        <i class="fas fa-receipt text-slate-600"></i>
                        <span>Recent Invoices & Payment Records</span>
                    </h3>
                    <span class="text-[11px] text-slate-500 font-mono">{{ count($tenant->invoices) }} Records</span>
                </div>

                <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                        <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2">Invoice #</th>
                                <th class="px-4 py-2">Amount</th>
                                <th class="px-4 py-2">Due</th>
                                <th class="px-4 py-2">Method</th>
                                <th class="px-4 py-2">Transaction ID</th>
                                <th class="px-4 py-2">Due Date</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($tenant->invoices as $inv)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 font-mono font-bold text-blue-700">{{ $inv->invoice_no }}</td>
                                    <td class="px-4 py-2 font-mono font-bold">@currency($inv->amount)</td>
                                    <td class="px-4 py-2 font-mono font-bold {{ $inv->calculated_due > 0 ? 'text-amber-700' : 'text-slate-400' }}">
                                        @currency($inv->calculated_due)
                                    </td>
                                    <td class="px-4 py-2">{{ strtoupper($inv->payment_method ?: 'Online') }}</td>
                                    <td class="px-4 py-2 font-mono text-slate-500 text-[11px]">{{ $inv->trx_id ?: '—' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d M, Y') : '—' }}</td>
                                    <td class="px-4 py-2">
                                        @if($inv->status === 'paid')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">Paid</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-bold text-[10px] border border-amber-200">Unpaid</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-400 text-xs">
                                        No subscription billing invoices generated yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>




        </div>

        <!-- Right 1 Col: Primary Admin Account & Subscription Control -->
        <div class="space-y-4">
            
            <!-- Primary Administrator Card -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3.5">
                <h3 class="font-bold text-slate-900 text-xs pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-user-shield text-emerald-600"></i>
                    <span>Primary ISP Administrator</span>
                </h3>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Administrator Full Name</span>
                        <span class="text-slate-900 font-bold text-xs">{{ $admin->name ?? 'N/A' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Login Email Address</span>
                        <span class="text-slate-900 font-mono font-semibold">{{ $admin->email ?? 'N/A' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 text-[10.5px] block font-medium">Access Role & Permission</span>
                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10.5px] font-bold">
                            {{ strtoupper($admin->role ?? 'ISP_ADMIN') }}
                        </span>
                    </div>

                    <div class="pt-2">
                        <form method="POST" action="{{ route('owner.tenants.impersonate', $tenant) }}">
                            @csrf
                            <button type="submit"
                           class="w-full py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                            <i class="fas fa-sign-in-alt text-[10px]"></i>
                            <span>Launch ISP Admin Console</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Quick Extend Validity Panel -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3.5">
                <h3 class="font-bold text-slate-900 text-xs pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-calendar-plus text-purple-600"></i>
                    <span>Quick Subscription Renewal</span>
                </h3>

                <form action="{{ route('owner.tenants.extend-subscription', $tenant) }}" method="POST" class="space-y-3">
                    @csrf

                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Choose Duration</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <label class="p-2 rounded-lg border text-center cursor-pointer transition text-xs"
                                   :class="extendType === '1_month' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="1_month" x-model="extendType" class="hidden">
                                <span>+ 1 Month</span>
                            </label>

                            <label class="p-2 rounded-lg border text-center cursor-pointer transition text-xs"
                                   :class="extendType === '3_months' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="3_months" x-model="extendType" class="hidden">
                                <span>+ 3 Months</span>
                            </label>

                            <label class="p-2 rounded-lg border text-center cursor-pointer transition text-xs"
                                   :class="extendType === '6_months' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="6_months" x-model="extendType" class="hidden">
                                <span>+ 6 Months</span>
                            </label>

                            <label class="p-2 rounded-lg border text-center cursor-pointer transition text-xs"
                                   :class="extendType === '1_year' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="1_year" x-model="extendType" class="hidden">
                                <span>+ 1 Year</span>
                            </label>
                        </div>
                    </div>

                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 flex items-center gap-2">
                        <input type="checkbox" name="reactivate_if_suspended" value="1" checked id="auto_reactivate_check" class="rounded text-purple-600 focus:ring-purple-500">
                        <label for="auto_reactivate_check" class="text-slate-700 font-medium text-[10.5px] cursor-pointer">
                            Auto-activate if suspended/expired
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-check"></i>
                        <span>Apply Extension</span>
                    </button>
                </form>
            </div>

        </div>

    </div>

    <!-- Modal for Top Extend Button -->
    <!-- Log Server Mode Modal -->
    <div x-show="logServerModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="logServerModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-server text-indigo-600"></i>
                    <span>{{ __('IP Log Server Configuration') }}</span>
                </h3>
                <button type="button" @click="logServerModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xs">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('owner.tenants.ip-log-settings', $tenant) }}" method="POST" novalidate class="p-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Log Storage Mode') }} <span class="text-rose-600">*</span></label>
                    <select name="ip_log_mode" x-model="ipLogMode" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-indigo-500 focus:outline-hidden">
                        <option value="platform">{{ __('Platform Server (Default)') }}</option>
                        <option value="custom_api">{{ __('Custom Log Server (API Bridge)') }}</option>
                    </select>
                </div>
                <div x-show="ipLogMode === 'custom_api'" x-cloak class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Custom Log API URL') }} <span class="text-rose-600">*</span></label>
                        <input type="url" name="custom_log_api_url" value="{{ old('custom_log_api_url', $tenant->custom_log_api_url) }}" placeholder="https://logs.example.com/api/nat-logs" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-indigo-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Custom Log API Token') }}</label>
                        <input type="password" name="custom_log_api_token" placeholder="{{ $tenant->custom_log_api_token ? __('Leave blank to keep existing token') : __('Bearer token (optional)') }}" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-indigo-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Syslog Forward Target (Optional)') }}</label>
                        <input type="text" name="custom_syslog_target" value="{{ old('custom_syslog_target', $tenant->custom_syslog_target) }}" placeholder="103.x.x.x:5514" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-indigo-500 focus:outline-hidden">
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="logServerModalOpen = false" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">{{ __('Cancel') }}</button>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">{{ __('Save Settings') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Log Server Documentation Modal -->
    <div x-show="logDocsModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="logDocsModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-book text-teal-600"></i>
                    <span>{{ __('Log Server Documentation & Setup Guide') }}</span>
                </h3>
                <button type="button" @click="logDocsModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xs">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-4 overflow-y-auto space-y-4 text-xs text-slate-700">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1">
                    <h4 class="font-bold text-slate-900">১. লগ সার্ভার কীভাবে কাজ করে?</h4>
                    <p>MikroTik রাউটার থেকে প্রতিটি নতুন NAT কানেকশনের Syslog (<code>pppoe_username</code>, <code>Private IP:Port</code>, <code>Public IP:Port</code>, <code>Destination IP:Port</code>, <code>Protocol</code>) সংগৃহীত হয়। Owner Panel থেকে <strong>IP Log: ON/OFF</strong> এবং <strong>Platform</strong> বা <strong>Custom API Bridge</strong> মোড নিয়ন্ত্রণ করা যায়।</p>
                </div>

                <div class="space-y-1.5">
                    <h4 class="font-bold text-slate-900">২. MikroTik রাউটার সেটআপ (New Terminal)</h4>
                    <pre class="p-2.5 rounded-lg bg-slate-900 text-slate-100 font-mono text-[11px] overflow-x-auto">/system logging action add name=ispiplog target=remote remote=10.70.0.2 remote-port=5514 remote-protocol=udp
/system logging add topics=firewall prefix=Olive_TDC action=ispiplog
/ip firewall filter add chain=forward action=log connection-state=new connection-nat-state=srcnat in-interface-list=all log-prefix="Olive_TDC" comment="ISP CGNAT IP Log"</pre>
                    <p class="text-[11px] text-slate-500">* নোট: ফিল্টার রুলটি Firewall Filter তালিকার সবার উপরে (বা FastTrack রুলের উপরে) রাখুন।</p>
                </div>

                <div class="space-y-1.5">
                    <h4 class="font-bold text-slate-900">৩. Custom Log Server API তৈরি (API Bridge)</h4>
                    <p>Custom সার্ভার ব্যবহার করলে ওই সার্ভারে একটি <code>GET</code> API তৈরি করুন। আমাদের সিস্টেম <code>Authorization: Bearer &lt;token&gt;</code> হেডার এবং <code>?search=&amp;protocol=&amp;date_from=&amp;date_to=&amp;page=1&amp;per_page=20</code> পাঠাবে। প্রত্যাশিত JSON ফরম্যাট:</p>
                    <pre class="p-2.5 rounded-lg bg-slate-900 text-slate-100 font-mono text-[11px] overflow-x-auto">{
  "total": 1500,
  "data": [
    {
      "id": 1,
      "timestamp": "26-12-2026 20:15:00",
      "username": "rash970",
      "private_source": "10.20.1.236:2819",
      "public_source": "103.59.177.137:2819",
      "destination": "57.144.140.141:443",
      "service": "HTTPS / QUIC",
      "protocol": "TCP"
    }
  ]
}</pre>
                </div>

                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1">
                    <h4 class="font-bold text-slate-900">৪. সার্ভার সার্ভিস ও রিটেনশন</h4>
                    <p>কালেক্টর সার্ভিস: <code>isp-ip-log-collector.service</code> (<code>php artisan ip-log:collect --port=5514</code>)<br>
                    পুরোনো লগ ক্লিনআপ: <code>php artisan ip-log:prune --days=180</code></p>
                </div>
            </div>
            <div class="px-4 py-2.5 border-t border-slate-100 flex justify-end bg-slate-50/60">
                <button type="button" @click="logDocsModalOpen = false" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold">{{ __('Close') }}</button>
            </div>
        </div>
    </div>

    <div x-show="extendModalOpen" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden text-xs"
             @click.outside="extendModalOpen = false">
            
            <form action="{{ route('owner.tenants.extend-subscription', $tenant) }}" method="POST">
                @csrf

                <div class="p-4 bg-purple-50/70 border-b border-purple-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-purple-600 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-xs">Extend Subscription Validity</h3>
                            <p class="text-[11px] text-purple-700 font-semibold">{{ $tenant->name }}</p>
                        </div>
                    </div>
                    <button type="button" @click="extendModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div>
                        <span class="text-[10.5px] font-semibold text-slate-600 block mb-1">Current Expiration:</span>
                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-mono font-semibold">
                            {{ $expiryDate ? $expiryDate->format('d M, Y') : 'Lifetime / No Expiry' }}
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-2">Select Extension Period</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="p-2.5 rounded-lg border text-center cursor-pointer transition"
                                   :class="extendType === '1_month' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="1_month" x-model="extendType" class="hidden">
                                <span>+ 1 Month</span>
                            </label>

                            <label class="p-2.5 rounded-lg border text-center cursor-pointer transition"
                                   :class="extendType === '3_months' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="3_months" x-model="extendType" class="hidden">
                                <span>+ 3 Months</span>
                            </label>

                            <label class="p-2.5 rounded-lg border text-center cursor-pointer transition"
                                   :class="extendType === '6_months' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="6_months" x-model="extendType" class="hidden">
                                <span>+ 6 Months</span>
                            </label>

                            <label class="p-2.5 rounded-lg border text-center cursor-pointer transition"
                                   :class="extendType === '1_year' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                                <input type="radio" name="extension_type" value="1_year" x-model="extendType" class="hidden">
                                <span>+ 1 Year</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="p-2.5 rounded-lg border flex items-center gap-2 cursor-pointer transition"
                                :class="extendType === 'custom_date' ? 'border-purple-600 bg-purple-50/50 font-bold text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-700'">
                            <input type="radio" name="extension_type" value="custom_date" x-model="extendType" class="text-purple-600">
                            <span>Specify Exact Expiry Date</span>
                        </label>
                        <div class="mt-2" x-show="extendType === 'custom_date'" x-cloak>
                            <input type="date" name="custom_date" x-model="customDate" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-purple-500">
                        </div>
                    </div>

                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center gap-2">
                        <input type="checkbox" name="reactivate_if_suspended" value="1" checked id="reactivate_check_modal" class="rounded text-purple-600 focus:ring-purple-500">
                        <label for="reactivate_check_modal" class="text-slate-700 font-medium text-[11px] cursor-pointer">
                            Automatically set status to Active if previously expired/suspended
                        </label>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="extendModalOpen = false" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-check"></i>
                        <span>Apply Extension</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@endsection

<!-- SweetAlert2 Confirmation Script -->
@push('scripts')
<script>
    function confirmSwalAction(formId, title, text, confirmText, confirmColor = '#2563eb', icon = 'question') {
        Swal.fire({
            title: title,
            text: text,
            icon: icon,
            iconColor: confirmColor,
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#64748b',
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
                popup: 'rounded-lg shadow-2xl border border-slate-200',
                title: 'text-sm font-bold text-slate-900',
                confirmButton: 'rounded-lg text-xs font-bold px-4 py-2 shadow-xs',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 border-0'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(formId).submit();
            }
        });
    }

    function confirmDeleteTenant(tenantId, tenantName) {
        Swal.fire({
            title: 'Delete ISP Organization?',
            html: `
                <div class="text-left text-xs space-y-2 mt-2">
                    <p class="text-slate-700">Are you sure you want to completely remove <strong>"${tenantName}"</strong>?</p>
                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11.5px] leading-relaxed">
                        <i class="fas fa-exclamation-triangle mr-1 text-rose-600"></i>
                        <strong>High Impact Action:</strong> This will permanently erase the ISP organization, associated admin accounts, customer databases, billing records, and all related settings.
                    </div>
                </div>
            `,
            icon: 'warning',
            iconColor: '#e11d48',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash-alt mr-1"></i> Yes, Delete Everything',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
                popup: 'rounded-lg shadow-2xl border border-slate-200',
                title: 'text-sm font-bold text-slate-900',
                confirmButton: 'rounded-lg text-xs font-bold px-4 py-2 shadow-xs',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 border-0'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-tenant-form-' + tenantId).submit();
            }
        });
    }
</script>
@endpush

