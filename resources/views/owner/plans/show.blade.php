@extends('owner.layouts.app')

@section('page-title', __('Plan Details') . ' - ' . $plan->name)

@section('content')
<div class="space-y-3">
    {{-- Header Card --}}
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="px-2.5 h-8 rounded-md font-extrabold text-xs font-mono text-white inline-flex items-center justify-center flex-shrink-0 {{ $plan->is_popular ? 'bg-amber-500' : 'bg-cyan-600' }}">
                {{ $plan->code ?: ('P' . $plan->id) }}
            </span>
            <h1 class="text-sm font-bold text-slate-800 truncate">{{ $plan->name }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.plans.index') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back') }}</span>
            </a>
            @if (auth()->user()?->owner_capabilities === null || in_array('plans.manage', auth()->user()->owner_capabilities ?? [], true))
                <form action="{{ route('owner.plans.toggle', $plan) }}" method="POST" class="contents">
                    @csrf
                    <button type="submit" class="h-[34px] px-3 rounded-md bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-power-off text-[10px]"></i>
                        <span>{{ $plan->is_active ? __('Disable') : __('Enable') }}</span>
                    </button>
                </form>
                <a href="{{ route('owner.plans.edit', $plan) }}" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-edit text-[10px]"></i>
                    <span>{{ __('Edit Plan') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Status') }}</span>
            <span class="text-[13px] font-bold font-mono {{ $plan->is_active ? 'text-emerald-600' : 'text-slate-500' }}">{{ $plan->is_active ? __('Active') : __('Disabled') }}</span>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Subscribers') }}</span>
            <span class="text-[13px] font-bold font-mono text-indigo-700">{{ $plan->tenants_count }}</span>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Monthly Price') }}</span>
            <span class="text-[13px] font-bold font-mono text-slate-800">@currency($plan->monthly_price)</span>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Yearly Price') }}</span>
            <span class="text-[13px] font-bold font-mono text-slate-800">@currency($plan->yearly_price)</span>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('OTC Charge') }}</span>
            <span class="text-[13px] font-bold font-mono text-slate-800">@currency($plan->otc_charge)</span>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs">
            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Trial Days') }}</span>
            <span class="text-[13px] font-bold font-mono text-cyan-700">{{ $plan->trial_days ?? 14 }}</span>
        </div>
    </div>

    {{-- Quotas & Entitlements --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Resource Quotas & Limits') }}</h2>
            </div>
            <div class="p-4 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('Customers') }}</span>
                    <span class="font-bold font-mono text-slate-800">{{ number_format($plan->customer_limit) }}</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('SMS Parts / Cycle') }}</span>
                    <span class="font-bold font-mono text-slate-800">{{ number_format($plan->sms_parts_per_cycle) }}</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('OLT Devices') }}</span>
                    <span class="font-bold font-mono text-slate-800">{{ $plan->olt_limit }}</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('MikroTik Routers') }}</span>
                    <span class="font-bold font-mono text-slate-800">{{ $plan->mikrotik_limit }}</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('Resellers') }}</span>
                    <span class="font-bold font-mono text-slate-800">{{ $plan->reseller_limit }}</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('Premium Monthly') }}</span>
                    <span class="font-bold font-mono text-slate-800">@currency($plan->premium_monthly_price)</span>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">{{ __('WhatsApp Daily Limit') }}</span>
                    <span class="font-bold font-mono text-emerald-700">{{ number_format((int) ($plan->whatsapp_daily_limit ?? 0)) }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Carrier Network & Feature Entitlements') }}</h2>
            </div>
            <div class="p-4 flex flex-wrap gap-2">
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_radius ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-key text-[10px] mr-1"></i> RADIUS AAA
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_wireguard ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-shield-virus text-[10px] mr-1"></i> WireGuard VPN
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_snmp_monitoring ? 'bg-violet-50 text-violet-700 border border-violet-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-chart-line text-[10px] mr-1"></i> SNMP Polling
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_live_tv_subdomain ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-tv text-[10px] mr-1"></i> BDIX Live TV Subdomain
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_admin_mobile_app ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-mobile-screen-button text-[10px] mr-1"></i> Admin Mobile App
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_customer_mobile_app ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-mobile-alt text-[10px] mr-1"></i> Customer Mobile App
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_tenant_portal ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-globe text-[10px] mr-1"></i> Public Website / Portal
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_customer_portal ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fas fa-user-shield text-[10px] mr-1"></i> Customer Self-Care Portal
                </span>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold {{ $plan->allow_whatsapp_gateway ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400 line-through' }}">
                    <i class="fab fa-whatsapp text-[10px] mr-1"></i> WhatsApp Gateway
                </span>
            </div>
        </div>
    </div>

    {{-- Features List --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70">
            <h2 class="text-xs font-bold text-slate-800">{{ __('Plan Features & Capabilities') }}</h2>
        </div>
        <div class="p-4">
            @if(!empty($plan->features) && is_array($plan->features))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach($plan->features as $feat)
                        <div class="flex items-center gap-2 text-xs text-slate-700 bg-slate-50 px-3 py-2 rounded-md border border-slate-200/80">
                            <i class="fas fa-check-circle text-emerald-600 text-[11px]"></i>
                            <span>{{ $feat }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500">{{ __('No feature items listed.') }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
