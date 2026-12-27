@extends('tenant.layouts.app')

@section('title', __('Customer Action Bar') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    /* Scroll container with Center Alignment & Tooltip Clearance */
    .card-header-scroll {
        width: 100%;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: visible !important;
        padding: 0;
        margin: 0;
    }

    /* Centered Button Group (wraps cleanly on mobile) */
    .card-header-scroll .btn-group {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 0;
        margin: 0 auto;
        overflow: visible !important;
    }

    /* Professional Fixed Compact Icon Button */
    .btn-hdr {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 6px;
        font-size: 11.5px;
        color: #ffffff !important;
        text-decoration: none;
        cursor: pointer !important;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        border: 1px solid transparent;
        transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        flex-shrink: 0;
    }

    .btn-hdr:hover {
        transform: translateY(-1.5px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15), 0 2px 4px -1px rgba(0, 0, 0, 0.08);
        filter: brightness(1.12);
        z-index: 50;
    }

    .btn-hdr i {
        font-size: 12px;
        flex-shrink: 0;
    }

    /* Bottom Floating Tooltip Popup (Clean Light Theme) */
    .btn-hdr[data-title]::before {
        content: attr(data-title);
        position: absolute;
        top: calc(100% + 8px);
        left: 50%;
        transform: translateX(-50%) translateY(-4px);
        background: #ffffff;
        color: #0f172a;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: -0.01em;
        white-space: nowrap;
        padding: 4px 10px;
        border-radius: 6px;
        box-shadow: 0 10px 25px -3px rgba(15, 23, 42, 0.15), 0 4px 6px -4px rgba(15, 23, 42, 0.08);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s ease;
        z-index: 99999;
        border: 1px solid #cbd5e1;
        line-height: 1.3;
    }

    /* Bottom Floating Tooltip Arrow */
    .btn-hdr[data-title]::after {
        content: '';
        position: absolute;
        top: calc(100% + 3px);
        left: 50%;
        transform: translateX(-50%) translateY(-4px);
        border-width: 0 5px 5px 5px;
        border-style: solid;
        border-color: transparent transparent #cbd5e1 transparent;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s ease;
        z-index: 99999;
    }

    .btn-hdr:hover[data-title]::before,
    .btn-hdr:hover[data-title]::after {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    /* Color Palette */
    .bg-lightblue { background-color: #0284c7; }
    .bg-navy { background-color: #1e293b; }
    .bg-purple { background-color: #7c3aed; }
    .bg-fuchsia { background-color: #c026d3; }
    .bg-pink { background-color: #db2777; }
    .bg-orange { background-color: #ea580c; }
    .bg-lime { background-color: #65a30d; }
    .bg-teal { background-color: #0d9488; }
    .bg-olive { background-color: #4d7c0f; }
    .bg-indigo { background-color: #4f46e5; }
    .bg-amber { background-color: #d97706; }
</style>
@endpush

@php
    $authUser = auth()->user();
    $isResellerUser = !empty($authUser?->reseller_id);
    $customerIsExpired = $customer->is_expired || $customer->effective_status === 'expired' || ($customer->expiry_date && $customer->expiry_date->endOfDay()->isPast());
    $canManageExpiredCustomerActions = in_array($authUser?->role, ['isp_admin', 'isp_manager'], true);
    $canEditCustomer = $authUser && $authUser->hasPermission('customers.edit');
    $canToggleStatus = $authUser
        && $authUser->hasPermission('customers.status_toggle')
        && (!$customerIsExpired || $canManageExpiredCustomerActions);
    $canEditPppoe = $authUser && $authUser->hasPermission('customers.pppoe_edit');
    $canEditPackage = $authUser && $authUser->hasPermission('customers.package_edit');
    $canEditMonthlyBill = $authUser && $authUser->hasPermission('customers.bill_edit');
    $canEditBillingCycle = $authUser && $authUser->hasPermission('customers.cycle_edit');
    $canEditDueBalance = $authUser && $authUser->hasPermission('customers.due_edit');
    $canEditNote = $authUser && $authUser->hasPermission('customers.note_edit');
    $canViewTraffic = $authUser && ($authUser->hasPermission('customers.view') || $authUser->hasPermission('customers.online'));
    $canDiagnoseOptical = $authUser && ($authUser->hasPermission('network.onu_view') || $authUser->hasPermission('network.onu_access') || $authUser->hasPermission('network.olts_onus') || $authUser->hasPermission('network.olt_access'));
    $canPortal = $authUser && $authUser->hasPermission('customers.portal');
    $canManageInvoices = $authUser && ($authUser->hasPermission('billing.invoices_access') || $authUser->hasPermission('billing.invoices'));
    $canCollectBilling = $authUser && ($authUser->hasPermission('billing.collect_access') || $authUser->hasPermission('billing.collect'));
    $canApprovePayments = $authUser && $authUser->hasPermission('billing.payments_approve');
    $canTransferReseller = $authUser && $authUser->hasPermission('customers.transfer_reseller') && !$isResellerUser;
    $currencySymbol = $currencySymbol ?? ($tenant->currency_symbol ?? '');
    $currentPackage = $customer->package ?: (
        $customer->package_id ? $allPackages->firstWhere('id', $customer->package_id) : (
            $customer->package_name ? ($allPackages->firstWhere('name', $customer->package_name) ?? $allPackages->firstWhere('package_name', $customer->package_name)) : null
        )
    );

    $resolvedRouterMac = $customer->mac_address ?: ($recentSessions->first()?->callingstationid ?? '');
    $resolvedRouterBrand = $customer->router_brand_name ?: \App\Support\MacVendorLookup::resolve($resolvedRouterMac);

    $actionConfig = [
        'customerId' => $customer->id,
        'customerStatus' => $customer->status ?? 'active',
        'pppoeUsername' => (string)($customer->username ?? ''),
        'pppoePassword' => auth()->user()?->isResellerCollector() ? '' : (string)($customer->password ?? ''),
        'ipAddress' => (string)($customer->ip_address ?? ''),
        'macAddress' => (string)$resolvedRouterMac,
        'macLockEnabled' => (bool)($customer->mac_lock_enabled ?? true),
        'routerBrand' => (string)($resolvedRouterBrand ?? ''),
        'packageId' => (string)($currentPackage?->id ?? ($customer->package_id ?? '')),
        'packageName' => (string)($customer->package_display_name ?? __('Custom Plan')),
        'packageCode' => (string)($currentPackage?->name ?? ''),
        'packageSpeed' => (string)($currentPackage ? ($currentPackage->download_speed . '/' . $currentPackage->upload_speed . ' Mbps') : ($customer->bandwidth ?: __('N/A'))),
        'monthlyBill' => number_format((float)($customer->monthly_bill ?? ($currentPackage?->price ?? 0)), 2, '.', ''),
        'expiryDate' => $customer->expiry_date ? $customer->expiry_date->format('Y-m-d') : '',
        'expiryDateFormatted' => $customer->expiry_date ? $customer->expiry_date->format('d M Y') : __('N/A'),
        'billingType' => strtolower((string)($customer->billing_type ?: 'prepaid')),
        'gracePeriodDays' => (int)($customer->grace_period_days ?? 0),
        'autoCutEnabled' => (bool)$customer->auto_cut_enabled,
        'dueAmount' => number_format((float)($customer->due_amount ?? 0), 2, '.', ''),
        'isReseller' => (bool)$customer->reseller_id,
        'resellerId' => (string)($customer->reseller_id ?? ''),
        'resellerName' => (string)($customer->reseller?->name ?? ''),
        'resellerCode' => (string)($customer->reseller?->code ?? ''),
        'resellerBalance' => (float)($customer->reseller?->wallet_balance ?? 0),
        'resellerCreditLimit' => (float)($customer->reseller?->credit_limit ?? 0),
        'resellerCommissionRate' => (float)($customer->reseller?->commission_rate ?? 0),
        'isOnline' => (bool)($customer->online_status === 'online' || ($customer->is_online ?? false)),
        'remarks' => (string)($customer->remarks ?? ''),
    ];
@endphp

@section('content')
    @error('portal')<div role="alert" class="mb-3 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $message }}</div>@enderror
<div class="space-y-3" 
     x-data="customerActionBarManager(@js($actionConfig))"
     @keydown.escape.window="closeAllModals()">

    @include('tenant.customers.partials._toast')

    <!-- Header Action Buttons Strip Centered -->
    <div class="bg-white p-[5px] sm:px-3 sm:py-1.5 rounded-md border border-slate-200 shadow-2xs flex items-center justify-center relative overflow-visible z-10">
        <div class="card-header-scroll">
            <div class="btn-group">

                @if($canEditPppoe)
                <!-- 1. Update PPPoE credentials -->
                <button type="button" 
                        @click="openPppoeModal()" 
                        class="btn-hdr bg-lightblue cursor-pointer" 
                        data-title="{{ __('Update PPPoE Credentials') }}">
                    <i class="fas fa-user"></i>
                </button>
                @endif

                @if($canToggleStatus)
                <!-- 2. Enable/Disable -->
                <button type="button" 
                        @click="openStatusModal()" 
                        class="btn-hdr bg-navy cursor-pointer" 
                        data-title="{{ __('Enable / Disable Line') }}">
                    <i class="fas" :class="statusForm.status === 'active' ? 'fa-toggle-on text-emerald-400' : 'fa-toggle-off text-rose-400'"></i>
                </button>
                @endif

                @if($canPortal)
                <!-- Customer Portal -->
                <form method="POST" action="{{ route('tenant.customers.portal-login', $customer->id) }}" target="_blank" class="inline">
                    @csrf
                    <button type="submit" class="btn-hdr bg-cyan-600 text-white" data-title="{{ __('Login to Customer Portal') }}">
                        <i class="fas fa-mobile-screen-button"></i>
                    </button>
                </form>
                <form method="POST" action="{{ route('tenant.customers.portal-password.reset', $customer->id) }}" class="inline" data-portal-password-reset>
                    @csrf
                    <button type="submit" class="btn-hdr bg-amber-500 text-white" data-title="{{ __('Reset Portal Password') }}">
                        <i class="fas fa-key"></i>
                    </button>
                </form>
                @endif

                @if($canViewTraffic)
                <!-- 3. RX/TX (Real-time Graphical Bandwidth) -->
                <button type="button" 
                        @click="openRxtxModal()" 
                        class="btn-hdr bg-purple cursor-pointer" 
                        data-title="{{ __('Live RX/TX Bandwidth') }}">
                    <i class="fas fa-chart-bar"></i>
                </button>
                @endif

                @if($canEditPackage)
                <!-- 4. Change Package -->
                <button type="button" 
                        @click="openPackageModal()" 
                        class="btn-hdr bg-fuchsia cursor-pointer" 
                        data-title="{{ __('Change Package') }}">
                    <i class="fas fa-box"></i>
                </button>
                @endif

                @if($canEditMonthlyBill)
                <!-- 5. Modify Monthly Bill -->
                <button type="button" 
                        @click="openModifyBillModal()" 
                        class="btn-hdr bg-pink cursor-pointer" 
                        data-title="{{ __('Modify Monthly Bill') }}">
                    <i class="fas fa-dollar-sign"></i>
                </button>
                @endif

                @if($canEditBillingCycle)
                <!-- 6. Change Billing Cycle -->
                <button type="button" 
                        @click="openBillingCycleModal()" 
                        class="btn-hdr bg-navy cursor-pointer" 
                        data-title="{{ __('Change Billing Cycle') }}">
                    <i class="fas fa-calendar-alt"></i>
                </button>
                @endif

                @if($canEditDueBalance)
                <!-- 8. Update Due Balance -->
                <button type="button" 
                        @click="openDueModal()" 
                        class="btn-hdr bg-lime cursor-pointer" 
                        data-title="{{ __('Update Due Balance') }}">
                    <i class="fas fa-credit-card"></i>
                </button>
                @endif

                @if($canCollectBilling)
                <!-- 9. Pay Now (Unified Collect Interface) -->
                <a href="{{ route('tenant.collector.collect-page', ['customer' => $customer->id, 'return_to' => 'customer']) }}"
                   class="btn-hdr bg-teal cursor-pointer inline-flex items-center justify-center"
                   data-title="{{ __('Pay Bill (Collect Payment)') }}">
                    <i class="fas fa-money-bill-wave"></i>
                </a>
                @endif

                @if($canTransferReseller)
                <!-- 11. Transfer to Reseller -->
                <button type="button" 
                        @click="openTransferModal()" 
                        class="btn-hdr bg-indigo cursor-pointer" 
                        data-title="{{ __('Transfer to Reseller') }}">
                    <i class="fas fa-exchange-alt"></i>
                </button>
                @endif

                @if($canEditNote)
                <!-- 12. Note for Customer -->
                <button type="button" 
                        @click="openNoteModal()" 
                        class="btn-hdr bg-amber cursor-pointer" 
                        data-title="{{ __('Note for Customer') }}">
                    <i class="fas fa-clipboard"></i>
                </button>
                @endif

                <!-- 13. Back to Customer List -->
                <a href="{{ route('tenant.customers.index') }}" 
                   class="btn-hdr bg-purple cursor-pointer" 
                   data-title="{{ __('Back to Customer List') }}">
                    <i class="fas fa-arrow-left"></i>
                </a>

            </div>
        </div>
    </div>

    @php
        $onu = $customer->onu_device;
    @endphp

    <!-- Main 3-Cards-Per-Row Grid Layout -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 items-stretch">
                <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden flex flex-col justify-between border-t-2 border-t-cyan-600 h-full">
                    <div class="p-3 flex-1 flex flex-col justify-between space-y-2.5">
                        <div class="space-y-2.5 flex-1 flex flex-col">
                            <!-- Unified Profile & Package Header (Single Center Line) -->
                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    @if($customer->avatar_url)
                                        <img src="{{ $customer->avatar_url }}"
                                             alt="{{ $customer->name }}"
                                             class="w-10 h-10 rounded-full object-cover border border-cyan-200 shadow-2xs flex-shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-cyan-50 border border-cyan-200 text-cyan-600 flex flex-col items-center justify-center shadow-2xs flex-shrink-0">
                                            <i class="fas fa-image text-xs text-cyan-500 mb-0.5"></i>
                                            <span class="text-[6px] uppercase tracking-tighter text-slate-400 font-bold">{{ __('NO IMAGE') }}</span>
                                        </div>
                                    @endif
                                    <h3 class="text-xs font-bold text-slate-900 tracking-tight leading-snug truncate" title="{{ $customer->name }}">
                                        {{ $customer->name }}
                                    </h3>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-1 flex-shrink-0 ml-auto">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold font-mono bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                                        {{ __('ID:') }} {{ $customer->customer_id ?? ('CUS-' . $customer->id) }}
                                    </span>
                                    <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold font-mono uppercase border whitespace-nowrap {{ $customer->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($customer->status === 'expired' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}"
                                          :class="statusForm.status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (statusForm.status === 'expired' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200')"
                                          x-text="getStatusLabel(statusForm.status)">
                                        {{ __(ucfirst($customer->status ?? 'active')) }}
                                    </span>
                                    <span class="hidden sm:inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-50 border border-blue-200 text-blue-700 whitespace-nowrap">
                                        <i class="fas fa-cube text-[8.5px] text-blue-600"></i>
                                        <span class="truncate max-w-[85px]"
                                              x-text="packageData.currentPackageName || i18n.defaultPackageName"
                                              title="{{ $customer->package_display_name }}">
                                            {{ $customer->package_display_name }}
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <div class="border-t border-slate-100"></div>

                            <!-- Single-Column Attributes List (Profile + Subscription) -->
                            <div class="flex-1 flex flex-col justify-between divide-y divide-slate-100 [&>div]:flex-1 [&>div]:py-1 text-[11px]">
                                <!-- Status -->
                                <div class="flex items-center leading-tight whitespace-nowrap sm:hidden">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-circle-half-stroke text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Status') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-right flex-1 truncate text-[10px] pl-1"
                                          :class="statusForm.status === 'active' ? 'text-emerald-700' : (statusForm.status === 'expired' ? 'text-amber-700' : 'text-rose-700')"
                                          x-text="getStatusLabel(statusForm.status)">
                                        {{ __(ucfirst($customer->status ?? 'active')) }}
                                    </span>
                                </div>

                                <!-- Guardian -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-user-shield text-slate-400 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Guardian') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                        {{ $customer->father_name ?: __('N/A') }}
                                    </span>
                                </div>

                                <!-- Mobile -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-mobile-alt text-slate-400 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Mobile') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    @if($customer->phone)
                                        <a href="tel:{{ $customer->phone }}" class="font-bold text-blue-600 hover:underline font-mono text-right flex-1 truncate text-[11px] pl-1">
                                            {{ $customer->phone }}
                                        </a>
                                    @else
                                        <span class="font-medium text-slate-400 text-right flex-1 truncate text-[11px] pl-1">{{ __('N/A') }}</span>
                                    @endif
                                </div>

                                <!-- Portal Login ID -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-id-badge text-cyan-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Portal Login') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-bold font-mono text-cyan-700 text-right flex-1 truncate text-[11px] pl-1">
                                        {{ $customer->email ?: $customer->customer_id }}
                                    </span>
                                </div>

                                <!-- Reseller -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-store text-rose-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Reseller') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1" x-text="transferData.currentResellerName || i18n.directIsp">
                                        {{ $customer->reseller?->name ?? __('Direct ISP') }}
                                    </span>
                                </div>

                                <!-- Area / Zone -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-map-marked-alt text-blue-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Area / Zone') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                        {{ $customer->zone ?: __('N/A') }}
                                    </span>
                                </div>

                                <!-- Sub Area -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-map-signs text-amber-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Sub Area') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                        {{ $customer->sub_area ?: ($customer->thana ?: ($customer->sub_zone ?: __('N/A'))) }}
                                    </span>
                                </div>

                                <!-- Bandwidth / Speed -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-tachometer-alt text-cyan-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Bandwidth') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                          x-text="packageData.currentSpeed || i18n.defaultSpeed">
                                        {{ $currentPackage ? ($currentPackage->download_speed . '/' . $currentPackage->upload_speed . ' Mbps') : ($customer->bandwidth ?: __('N/A')) }}
                                    </span>
                                </div>

                                <!-- Monthly Fee -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-money-bill-wave text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Monthly Fee') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-bold text-emerald-700 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                        @if($currencySymbol)<span>{{ $currencySymbol }} </span>@endif<span x-text="Number(packageData.currentMonthlyBill || 0).toFixed(2)">{{ number_format((float)($customer->monthly_bill ?? ($currentPackage?->price ?? 0)), 2) }}</span>
                                    </span>
                                </div>

                                <!-- Due Amount -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-file-invoice-dollar text-rose-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Due Amount') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-bold text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                          :class="Number(dueData.currentDue || 0) > 0 ? 'text-rose-600' : 'text-slate-500'">
                                        @if($currencySymbol)<span>{{ $currencySymbol }} </span>@endif<span x-text="Number(dueData.currentDue || 0).toFixed(2)">{{ number_format((float)($customer->due_amount ?? 0), 2) }}</span>
                                    </span>
                                </div>

                                <!-- Billing Type -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-credit-card text-blue-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Billing Type') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 capitalize font-mono"
                                          x-text="getBillingTypeLabel(cycleData.currentBillingType || i18n.defaultBillingType)">
                                        {{ __(ucfirst($customer->billing_type ?: 'prepaid')) }}
                                    </span>
                                </div>

                                <!-- Expire Date -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-calendar-times text-rose-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Expire Date') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                          x-text="cycleData.currentExpiryDateFormatted || i18n.na">
                                        {{ $customer->expiry_date?->format('d M Y') ?? __('N/A') }}
                                    </span>
                                </div>

                                <!-- Grace Period -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-hourglass-half text-amber-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Grace Period') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                          x-text="(Number(cycleData.gracePeriodDays ?? 0) === 1 ? i18n.graceDay : i18n.graceDays).replace(':count', cycleData.gracePeriodDays ?? 0)">
                                        {{ ($customer->grace_period_days ?? 0) == 1 ? __(':count Day', ['count' => 1]) : __(':count Days', ['count' => $customer->grace_period_days ?? 0]) }}
                                    </span>
                                </div>

                                <!-- Auto-Cut System -->
                                <div class="flex items-center leading-tight whitespace-nowrap">
                                    <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                        <i class="fas fa-shield-halved text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                        <span class="text-[10px] font-medium text-slate-600">{{ __('Auto-Cut') }}</span>
                                    </div>
                                    <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                                    <div class="flex-1 text-right pl-1">
                                        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold font-mono uppercase border inline-block"
                                              :class="cycleData.autoCutEnabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                              x-text="cycleData.autoCutEnabled ? i18n.enabledUpper : i18n.disabledUpper">
                                            {{ $customer->auto_cut_enabled ? __('ENABLED') : __('DISABLED') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Address, Location & GPS Map -->
                        <div class="space-y-2 mt-auto pt-1">
                            <div class="border-t border-slate-100"></div>
                            <div class="flex items-center gap-2 bg-slate-50/80 px-2 py-1.5 rounded border border-slate-200/70">
                                <span class="text-[10px] font-semibold text-slate-500 whitespace-nowrap flex items-center gap-1">
                                    <i class="fas fa-location-dot text-cyan-600 text-[10px]"></i>
                                    {{ __('Address:') }}
                                </span>
                                <p class="text-[10.5px] font-normal text-slate-700 truncate flex-1" title="{{ $customer->address ?: __('No address specified.') }}">
                                    {{ $customer->address ?: __('No address specified.') }}
                                </p>
                            </div>

                            <!-- Location / Distribution Route Box -->
                            <div class="space-y-0.5">
                                <span class="text-[10px] font-medium text-slate-500 block">{{ __('Location:') }}</span>
                                <p class="text-[10.5px] font-normal text-slate-700 leading-relaxed bg-slate-50/80 p-1.5 rounded border border-slate-200/70 break-words"
                                   title="{{ $customer->fiber_route_info ?: ($customer->zone ?: ($customer->address ?: __('No location specified.'))) }}">
                                    <i class="fas fa-map-marker-alt text-rose-500 text-[9px] mr-1"></i>
                                    {{ $customer->fiber_route_info ?: ($customer->zone ?: ($customer->address ?: __('No location specified.'))) }}
                                </p>
                            </div>

                            <div class="border-t border-slate-100"></div>

                            <!-- Visual Geographic & Optical Route Map -->
                            <div class="space-y-1">
                                @php
                                    $hasGps = !empty($customer->gps_lat) && !empty($customer->gps_lng);
                                @endphp
                                <div class="flex items-center justify-between text-[10px] font-medium text-slate-600">
                                    <span class="flex items-center gap-1 font-semibold text-slate-700">
                                        <i class="fas fa-map-marked-alt text-purple-600 text-[10px]"></i>
                                        <span>{{ __('Visual Route & GPS Map') }}</span>
                                    </span>
                                    @if($hasGps)
                                        @php
                                            $lat = (float)$customer->gps_lat;
                                            $lng = (float)$customer->gps_lng;
                                            $bbox_min_lng = $lng - 0.006;
                                            $bbox_min_lat = $lat - 0.004;
                                            $bbox_max_lng = $lng + 0.006;
                                            $bbox_max_lat = $lat + 0.004;
                                        @endphp
                                        <a href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="text-[9.5px] font-bold text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-0.5 group"
                                           title="{{ __('Open in Google Maps') }}">
                                            <span>{{ __('Google Maps') }}</span>
                                            <i class="fas fa-external-link-alt text-[7.5px] text-blue-400 group-hover:text-blue-600"></i>
                                        </a>
                                    @endif
                                </div>

                                @if($hasGps)
                                    <div class="relative w-full h-[125px] rounded-md overflow-hidden border border-slate-200 bg-slate-100 shadow-2xs">
                                        <iframe
                                            class="w-full h-full border-0"
                                            loading="lazy"
                                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox_min_lng }}%2C{{ $bbox_min_lat }}%2C{{ $bbox_max_lng }}%2C{{ $bbox_max_lat }}&amp;layer=mapnik&amp;marker={{ $lat }}%2C{{ $lng }}">
                                        </iframe>

                                        <div class="absolute bottom-1.5 left-1.5 right-1.5 flex items-center justify-between pointer-events-none">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-900/85 backdrop-blur-xs text-white font-mono text-[9px] shadow-xs flex items-center gap-1">
                                                <i class="fas fa-crosshairs text-cyan-400 text-[8px]"></i>
                                                <span>{{ $lat }}, {{ $lng }}</span>
                                            </span>
                                            @if($onu && $onu->distance_m !== null)
                                                <span class="px-1.5 py-0.5 rounded bg-purple-900/85 backdrop-blur-xs text-purple-200 font-mono text-[9px] shadow-xs flex items-center gap-1">
                                                    <i class="fas fa-route text-amber-400 text-[8px]"></i>
                                                    <span>{{ $onu->distance_m >= 1000 ? number_format($onu->distance_m / 1000, 2) . ' km' : $onu->distance_m . ' m' }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <div class="w-full py-3.5 px-2 rounded-md border border-dashed border-slate-200 bg-slate-50/70 text-center space-y-1">
                                        <i class="fas fa-location-crosshairs text-slate-300 text-sm block"></i>
                                        <span class="text-[10.5px] font-medium text-slate-500 block">{{ __('GPS Coordinates Not Configured') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($canEditCustomer || $canEditPackage)
                    <!-- Dual Card Footer Buttons -->
                    <div class="{{ ($canEditCustomer && $canEditPackage) ? 'grid grid-cols-2' : 'grid grid-cols-1' }}">
                        @if($canEditCustomer)
                        <a href="{{ route('tenant.customers.edit', $customer->id) }}"
                           class="w-full py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] flex items-center justify-center gap-1.5 transition shadow-2xs">
                            <i class="fas fa-edit text-[10px]"></i>
                            <span>{{ __('Update Profile') }}</span>
                        </a>
                        @endif
                        @if($canEditPackage)
                        <button type="button"
                                @click="openPackageModal()"
                                class="w-full py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[11px] flex items-center justify-center gap-1.5 transition shadow-2xs cursor-pointer">
                            <i class="fas fa-exchange-alt text-[10px]"></i>
                            <span>{{ __('Change Package') }}</span>
                        </button>
                        @endif
                    </div>
                    @endif
                </div>

            <!-- 4. Unified Network, Telemetry & Optical Device Card -->
            <div class="w-full h-full bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden flex flex-col justify-between border-t-2 border-t-emerald-600">
                <div class="p-3 flex-1 flex flex-col space-y-2.5">
                    <!-- Unified Telemetry & Device Header (Single Center Line) -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shadow-2xs flex-shrink-0">
                                <i class="fas fa-network-wired text-base transition-colors" :class="isLivePolling ? 'text-emerald-500 animate-pulse' : 'text-emerald-600'"></i>
                            </div>
                            <h3 class="text-xs font-bold text-slate-900 tracking-tight leading-snug truncate" title="{{ __('Network, Telemetry & Optical') }}">
                                {{ __('Network, Telemetry & Optical') }}
                            </h3>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-1 flex-shrink-0 ml-auto">
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold font-mono uppercase border whitespace-nowrap"
                                  :class="traffic.is_online ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="traffic.is_online ? 'bg-emerald-500 animate-ping' : 'bg-slate-400'"></span>
                                <span x-text="traffic.is_online ? i18n.onlineUpper : i18n.offlineUpper">{{ ($customer->is_online ?? false) ? __('ONLINE') : __('OFFLINE') }}</span>
                            </span>
                            <span class="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold font-mono uppercase bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap">
                                {{ __('FTTH / CPE') }}
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100"></div>

                    <!-- Attributes List (Live Session + Optical Device) -->
                    <div class="flex-1 flex flex-col justify-between divide-y divide-slate-100 [&>div]:flex-1 [&>div]:py-1 text-[11px]">
                        <!-- PPPoE Username -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-user-tag text-purple-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('PPPoE') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $customer->username ?: __('N/A') }}
                            </span>
                                    <button type="button" @click="copyToClipboard(pppoeForm.username, i18n.pppoeUsernameCopied)" class="shrink-0 text-slate-400 hover:text-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 rounded" title="{{ __('Copy PPPoE username') }}" aria-label="{{ __('Copy PPPoE username') }}">
                                        <i class="fas fa-copy text-[10px]"></i>
                                    </button>
                        </div>

                        <!-- Password -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-key text-amber-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Password') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <div class="flex items-center justify-end gap-1.5 flex-1 truncate pl-1">
                                <span class="font-mono text-[11px] font-semibold text-slate-800 truncate"
                                      x-text="showPassword ? (pppoeForm.password || '') : '••••••••'">
                                    ••••••••
                                </span>
                                <button type="button"
                                        @click="showPassword = !showPassword"
                                        class="text-slate-400 hover:text-slate-700 text-[10px] focus:outline-none cursor-pointer"
                                        :title="showPassword ? i18n.hidePassword : i18n.showPassword">
                                    <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                                <button type="button" @click="copyToClipboard(pppoeForm.password, i18n.passwordCopied)" class="shrink-0 text-slate-400 hover:text-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 rounded" title="{{ __('Copy password') }}" aria-label="{{ __('Copy password') }}">
                                    <i class="fas fa-copy text-[10px]"></i>
                                </button>
                            </div>
                        </div>

                        <!-- IP Address -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-laptop-code text-blue-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('IP Address') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <div class="flex items-center justify-end gap-1 flex-1 truncate pl-1">
                                <a :href="getRouterRemoteUrl(traffic.ip || defaultIpAddress)"
                                   :target="(traffic.ip && traffic.ip !== 'Dynamic / Auto' && traffic.ip !== '127.0.0.1') ? '_blank' : '_self'"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 font-bold text-blue-600 hover:text-blue-800 hover:underline font-mono text-[11px] truncate cursor-pointer group"
                                   :title="i18n.openRemoteAccess.replace(':url', getRouterRemoteUrl(traffic.ip || defaultIpAddress))">
                                    <span x-text="traffic.ip || defaultIpAddress || i18n.dynamicAuto">
                                        {{ $customer->ip_address ?: __('Dynamic / Auto') }}
                                    </span>
                                    <i class="fas fa-external-link-alt text-[8px] text-blue-400 group-hover:text-blue-600"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Uptime -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-stopwatch text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600" x-text="traffic.is_online ? i18n.uptime : i18n.offTime">{{ __('Uptime') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <div class="flex items-center justify-end flex-1 truncate pl-1">
                                <span class="font-bold font-mono text-[11px] truncate"
                                      :class="traffic.is_online ? 'text-emerald-700' : 'text-slate-400'"
                                      x-text="traffic.is_online ? formatUptime(traffic.uptime) : formatOfflineSince(traffic.offline_since)">
                                    {{ __('Offline') }}
                                </span>
                            </div>
                        </div>

                        <!-- Router / NAS -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-server text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Router / NAS') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-emerald-700 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                  title="{{ $customer->router?->name ?? __('Default Gateway') }}">
                                {{ $customer->router?->name ?? __('Default Gateway') }}
                            </span>
                        </div>

                        <!-- Interface -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-ethernet text-cyan-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Interface') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $onu ? ($onu->pon_port . ($onu->onu_id ? ':' . $onu->onu_id : '')) : ($customer->pon_port ?: __('N/A')) }}
                            </span>
                        </div>

                        <!-- ONU Name -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-microchip text-indigo-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('ONU Name') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $onu?->name ?: ($onu?->model ?: __('N/A')) }}
                            </span>
                        </div>

                        <!-- ONU Type -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-tag text-amber-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('ONU Type') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 uppercase font-mono">
                                {{ $onu?->onu_type ?: ($customer->olt?->brand ?: __('N/A')) }}
                            </span>
                        </div>

                        <!-- ONU MAC -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-fingerprint text-purple-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('ONU MAC') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $customer->onu_mac_sn ?: ($onu?->mac_address ?: __('N/A')) }}
                            </span>
                        </div>

                        <!-- Power (Rx Power) -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-bolt text-amber-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Power') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            @if($onu && $onu->rx_power_dbm !== null)
                                <span class="font-bold text-right flex-1 truncate text-[11px] pl-1 font-mono {{ $onu->rx_power_dbm >= -25 && $onu->rx_power_dbm <= -12 ? 'text-emerald-600' : ($onu->rx_power_dbm >= -28 ? 'text-amber-600' : 'text-rose-600') }}">
                                    {{ number_format($onu->rx_power_dbm, 2) }} dBm
                                </span>
                            @else
                                <span class="font-medium text-slate-400 text-right flex-1 truncate text-[11px] pl-1">{{ __('N/A') }}</span>
                            @endif
                        </div>

                        <!-- Distance -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-route text-blue-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Distance') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            @if($onu && $onu->distance_m !== null)
                                <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                    {{ $onu->distance_m >= 1000 ? number_format($onu->distance_m / 1000, 2) . ' km' : ($onu->distance_m . ' m') }}
                                </span>
                            @else
                                <span class="font-medium text-slate-400 text-right flex-1 truncate text-[11px] pl-1">{{ __('N/A') }}</span>
                            @endif
                        </div>

                        <!-- VLAN -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-layer-group text-teal-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('VLAN') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $onu?->vlan_id ? __('VLAN :id', ['id' => $onu->vlan_id]) : __('N/A') }}
                            </span>
                        </div>

                        <!-- Router MAC (Caller-ID) -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-id-badge text-rose-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Router MAC') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                  x-text="traffic.mac || defaultMacAddress || i18n.na">
                                {{ $resolvedRouterMac ?: __('N/A') }}
                            </span>
                        </div>

                        <!-- Router Brand -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-wifi text-blue-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Router Brand') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono"
                                  x-text="traffic.router_brand || defaultRouterBrand || i18n.na">
                                {{ $resolvedRouterBrand ?: __('N/A') }}
                            </span>
                        </div>

                        <!-- OLT -->
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[100px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-network-wired text-indigo-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('OLT') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $customer->olt?->name ?: ($onu?->olt?->name ?: __('N/A')) }}
                            </span>
                        </div>
                    </div>
                </div>

                @if($canEditPppoe || $canDiagnoseOptical)
                <!-- Dual Card Footer Buttons -->
                <div class="grid grid-cols-3 gap-px">
                @if($canEditPppoe)
                    <button type="button"
                            @click="syncCustomerRadius()"
                            :disabled="isRadiusSyncLoading"
                            class="w-full min-w-0 py-1.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-wait text-white font-semibold text-[9px] whitespace-nowrap flex items-center justify-center gap-1 transition shadow-2xs cursor-pointer">
                        <i class="fas" :class="isRadiusSyncLoading ? 'fa-spinner fa-spin' : 'fa-sync-alt'"></i>
                        <span x-text="isRadiusSyncLoading ? @js(__('Syncing...')) : @js(__('RADIUS Sync'))"></span>
                    </button>
                    @endif
                    @if($canDiagnoseOptical)
                    <a href="{{ Route::has('tenant.network.onu') ? route('tenant.network.onu') : (Route::has('tenant.network.olt') ? route('tenant.network.olt') : '#') }}"
                            class="w-full min-w-0 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-semibold text-[9px] whitespace-nowrap flex items-center justify-center gap-1 transition shadow-2xs">
                        <i class="fas fa-search-location text-[10px]"></i>
                        <span>{{ __('Diagnose Optical Line') }}</span>
                    </a>
                    <button type="button"
                            @click="syncCustomerOnu()"
                            :disabled="isOnuSyncLoading"
                            class="w-full min-w-0 py-1.5 bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 disabled:cursor-wait text-white font-semibold text-[9px] whitespace-nowrap flex items-center justify-center gap-1 transition shadow-2xs cursor-pointer">
                        <i class="fas" :class="isOnuSyncLoading ? 'fa-spinner fa-spin' : 'fa-sync-alt'"></i>
                        <span x-text="isOnuSyncLoading ? @js(__('Syncing...')) : @js(__('ONU Sync'))"></span>
                    </button>
                    @endif
                </div>
                @endif
            </div>

            <!-- MikroTik Traffic Graph Card (Placed directly above Device & Optical Details) -->
            <div class="w-full bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden flex flex-col justify-between border-t-2 border-t-indigo-600">
                <div class="p-3 space-y-2.5">
                    <!-- Clean Header: Icon + Title ONLY (Master Rule compliant: No Cross, No Subtitle) -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center shadow-2xs flex-shrink-0">
                                <i class="fas fa-chart-area text-xs text-indigo-600"></i>
                            </div>
                            <h3 class="text-xs font-bold text-slate-900 tracking-tight leading-snug truncate" title="{{ __('Traffic Graph') }}">
                                {{ __('Traffic Graph') }}
                            </h3>
                        </div>

                        <!-- Live Pulse / Online Badge -->
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold font-mono uppercase border"
                                  :class="traffic.is_online ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="traffic.is_online ? 'bg-emerald-500 animate-ping' : 'bg-slate-400'"></span>
                                <span x-text="traffic.is_online ? i18n.onlineUpper : i18n.offlineUpper">{{ ($customer->is_online ?? false) ? __('ONLINE') : __('OFFLINE') }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Tabs Below Header: 5 Min | 1 Hour | 1 Day | 7 Days -->
                    <div class="grid grid-cols-4 gap-1 p-0.5 rounded bg-slate-100 border border-slate-200 text-[9.5px] font-semibold">
                        <button type="button" 
                                @click="setTrafficPeriod('5m')" 
                                class="py-0.5 text-center rounded transition cursor-pointer"
                                :class="trafficPeriod === '5m' ? 'bg-white text-indigo-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'">
                            {{ __('5 Min') }}
                        </button>
                        <button type="button" 
                                @click="setTrafficPeriod('1h')" 
                                class="py-0.5 text-center rounded transition cursor-pointer"
                                :class="trafficPeriod === '1h' ? 'bg-white text-indigo-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'">
                            {{ __('1 Hour') }}
                        </button>
                        <button type="button" 
                                @click="setTrafficPeriod('1d')" 
                                class="py-0.5 text-center rounded transition cursor-pointer"
                                :class="trafficPeriod === '1d' ? 'bg-white text-indigo-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'">
                            {{ __('1 Day') }}
                        </button>
                        <button type="button" 
                                @click="setTrafficPeriod('7d')" 
                                class="py-0.5 text-center rounded transition cursor-pointer"
                                :class="trafficPeriod === '7d' ? 'bg-white text-indigo-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'">
                            {{ __('7 Days') }}
                        </button>
                    </div>

                    <!-- MikroTik-Style Traffic Canvas Box (Light Theme) -->
                    <div class="relative bg-white rounded border border-slate-200 overflow-hidden shadow-2xs font-mono">
                        <!-- Canvas Container -->
                        <div class="relative w-full h-32 bg-white cursor-crosshair">
                            <canvas id="mikrotikTrafficCanvas" class="w-full h-full block bg-white"></canvas>
                            
                            <!-- Offline Overlay if client is offline -->
                            <div x-show="!traffic.is_online" class="absolute inset-0 bg-slate-100/90 backdrop-blur-2xs flex flex-col items-center justify-center text-slate-500 gap-1">
                                <i class="fas fa-signal-slash text-sm text-slate-400"></i>
                                <span class="text-[9.5px] font-mono font-medium text-slate-600">{{ __('Client is Offline') }}</span>
                            </div>
                        </div>

                        <!-- MikroTik MRTG Telemetry Legend Table -->
                        <div class="border-t border-slate-200 bg-slate-50/70 text-[9.5px] font-mono divide-y divide-slate-100">
                            <!-- Table Header -->
                            <div class="grid grid-cols-3 px-2 py-1 bg-slate-100/80 font-bold text-slate-600 text-[9px] uppercase tracking-wider">
                                <div>{{ __('Metric') }}</div>
                                <div class="text-right text-emerald-700 flex items-center justify-end gap-1">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-xs inline-block"></span>
                                    <span>{{ __('Rx (In)') }}</span>
                                </div>
                                <div class="text-right text-blue-700 flex items-center justify-end gap-1">
                                    <span class="w-1.5 h-1.5 bg-blue-500 rounded-xs inline-block"></span>
                                    <span>{{ __('Tx (Out)') }}</span>
                                </div>
                            </div>
                            <!-- Current Row -->
                            <div class="grid grid-cols-3 px-2 py-0.5 items-center hover:bg-white transition">
                                <span class="text-slate-500 font-medium">{{ __('Current:') }}</span>
                                <span class="text-right font-bold text-emerald-700 font-mono" x-text="currentPeriodStats.rx_curr">0.00 Mbps</span>
                                <span class="text-right font-bold text-blue-700 font-mono" x-text="currentPeriodStats.tx_curr">0.00 Mbps</span>
                            </div>
                            <!-- Average Row -->
                            <div class="grid grid-cols-3 px-2 py-0.5 items-center hover:bg-white transition">
                                <span class="text-slate-500 font-medium">{{ __('Average:') }}</span>
                                <span class="text-right font-semibold text-emerald-700 font-mono" x-text="currentPeriodStats.rx_avg || '0.00 Mbps'">0.00 Mbps</span>
                                <span class="text-right font-semibold text-blue-700 font-mono" x-text="currentPeriodStats.tx_avg || '0.00 Mbps'">0.00 Mbps</span>
                            </div>
                            <!-- Max (Peak) Row -->
                            <div class="grid grid-cols-3 px-2 py-0.5 items-center hover:bg-white transition">
                                <span class="text-slate-500 font-medium">{{ __('Peak (Max):') }}</span>
                                <span class="text-right font-bold text-emerald-800 font-mono" x-text="currentPeriodStats.rx_max">0.00 Mbps</span>
                                <span class="text-right font-bold text-blue-800 font-mono" x-text="currentPeriodStats.tx_max">0.00 Mbps</span>
                            </div>
                            <!-- Total Volume Row -->
                            <div class="grid grid-cols-3 px-2 py-1 items-center bg-slate-100/50 font-semibold border-t border-slate-200">
                                <span class="text-slate-600">{{ __('Total Volume:') }}</span>
                                <span class="text-right font-bold text-emerald-800 font-mono" x-text="currentPeriodStats.rx_total">0 B</span>
                                <span class="text-right font-bold text-blue-800 font-mono" x-text="currentPeriodStats.tx_total">0 B</span>
                            </div>
                        </div>
                    </div>

                    @php
                        $formatSessionBytes = function($bytes) {
                            if (!$bytes || $bytes <= 0) return '0 B';
                            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                            $i = min(4, (int)floor(log((float)$bytes, 1024)));
                            return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
                        };
                        $formatDurationSecs = function($seconds) {
                            if (!$seconds || $seconds <= 0) return '0s';
                            $h = floor($seconds / 3600);
                            $m = floor(($seconds % 3600) / 60);
                            $s = $seconds % 60;
                            $res = [];
                            if ($h > 0) $res[] = "{$h}h";
                            if ($m > 0) $res[] = "{$m}m";
                            if ($s > 0 || empty($res)) $res[] = "{$s}s";
                            return implode(' ', $res);
                        };
                    @endphp

                    <div class="border-t border-slate-100"></div>

                    <!-- Embedded RADIUS PPPoE Sessions & Connection History -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-6 h-6 rounded bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-network-wired text-[10px]"></i>
                                </div>
                                <h4 class="text-[11px] font-bold text-slate-900 tracking-tight truncate" title="{{ __('RADIUS PPPoE Sessions & Connection History') }}">
                                    {{ __('RADIUS PPPoE Sessions & Connection History') }}
                                </h4>
                            </div>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-mono bg-blue-100 text-blue-800 font-bold border border-blue-200 whitespace-nowrap flex-shrink-0">
                                {{ $recentSessions->count() === 1 ? __('Latest :count Session', ['count' => 1]) : __('Latest :count Sessions', ['count' => $recentSessions->count()]) }}
                            </span>
                        </div>

                        @if($recentSessions->count() > 0)
                            <div class="overflow-x-auto max-h-[155px] overflow-y-auto rounded border border-slate-200">
                                <table class="saas-table w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-8 text-center">#</th>
                                            <th class="text-center">{{ __('Framed IP') }}</th>
                                            <th class="text-center">{{ __('Caller MAC (Device)') }}</th>
                                            <th class="text-center">{{ __('NAS / Router IP') }}</th>
                                            <th class="text-center">{{ __('Connected (Start)') }}</th>
                                            <th class="text-center">{{ __('Disconnected (Stop)') }}</th>
                                            <th class="text-center">{{ __('Duration') }}</th>
                                            <th class="text-center">{{ __('Download (Rx)') }}</th>
                                            <th class="text-center">{{ __('Upload (Tx)') }}</th>
                                            <th class="text-center">{{ __('Total Usage') }}</th>
                                            <th class="text-center no-sort">{{ __('Termination Cause') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentSessions->take(12) as $sIdx => $session)
                                            @php
                                                $rx = (int)($session->acctoutputoctets ?? 0);
                                                $tx = (int)($session->acctinputoctets ?? 0);
                                                $tot = $rx + $tx;
                                                $isLiveSession = empty($session->acctstoptime);
                                            @endphp
                                            <tr>
                                                <td class="text-center text-slate-400 font-mono whitespace-nowrap">{{ $sIdx + 1 }}</td>
                                                <td class="font-mono font-bold text-slate-800 whitespace-nowrap">
                                                    {{ $session->framedipaddress ?: __('Dynamic') }}
                                                </td>
                                                <td class="font-mono text-slate-600 text-[10.5px] whitespace-nowrap">
                                                    {{ $session->callingstationid ?: __('N/A') }}
                                                </td>
                                                <td class="font-mono text-slate-600 text-[10.5px] whitespace-nowrap">
                                                    {{ $session->nasipaddress ?: __('N/A') }}
                                                </td>
                                                <td class="font-mono text-slate-600 text-[10.5px]">
                                                    {{ $session->acctstarttime ? Carbon\Carbon::parse($session->acctstarttime)->format('d M Y, h:i A') : __('N/A') }}
                                                </td>
                                                <td class="font-mono text-slate-600 text-[10.5px]">
                                                    @if($isLiveSession)
                                                        <span class="inline-flex items-center gap-1 text-emerald-600 font-bold font-sans text-[10px]">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                                            {{ __('Active Session') }}
                                                        </span>
                                                    @else
                                                        {{ Carbon\Carbon::parse($session->acctstoptime)->format('d M Y, h:i A') }}
                                                    @endif
                                                </td>
                                                <td class="font-mono text-slate-800 font-semibold text-[10.5px]">
                                                    {{ $formatDurationSecs((int)($session->acctsessiontime ?? 0)) }}
                                                </td>
                                                <td class="text-right font-mono font-bold text-emerald-700">
                                                    {{ $formatSessionBytes($rx) }}
                                                </td>
                                                <td class="text-right font-mono font-bold text-blue-700">
                                                    {{ $formatSessionBytes($tx) }}
                                                </td>
                                                <td class="text-right font-mono font-bold text-slate-900">
                                                    {{ $formatSessionBytes($tot) }}
                                                </td>
                                                <td class="text-center">
                                                    @if($isLiveSession)
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold font-mono uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">{{ __('ONLINE') }}</span>
                                                    @else
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-medium font-mono bg-slate-100 text-slate-600 border border-slate-200">{{ $session->acctterminatecause ?: __('User-Request') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="py-3 px-2.5 rounded-md border border-dashed border-slate-200 bg-slate-50/70 text-center space-y-1">
                                <div class="w-7 h-7 rounded-full bg-white border border-slate-200 flex items-center justify-center mx-auto text-blue-600">
                                    <i class="fas fa-network-wired text-xs"></i>
                                </div>
                                <h5 class="text-[11px] font-bold text-slate-700">{{ __('No RADIUS Session Records Found') }}</h5>
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-slate-100"></div>

                    <!-- Embedded Note & Remarks -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-6 h-6 rounded bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-sticky-note text-[10px]"></i>
                                </div>
                                <h4 class="text-[11px] font-bold text-slate-900 tracking-tight truncate" title="{{ __('Customer Note & Remarks') }}">
                                    {{ __('Note & Remarks') }}
                                </h4>
                            </div>
                            @if($canEditNote)
                            <button type="button"
                                    @click="openNoteModal()"
                                    class="px-2 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-semibold text-[10px] transition flex items-center gap-1 cursor-pointer flex-shrink-0">
                                <i class="fas fa-edit text-[9px]"></i>
                                <span>{{ __('Edit') }}</span>
                            </button>
                            @endif
                        </div>

                        <div class="max-h-[72px] overflow-y-auto px-2.5 py-2 rounded-lg bg-amber-50/40 border border-amber-200/60 text-slate-700 text-xs leading-relaxed break-words">
                            <template x-if="noteForm.remarks && noteForm.remarks.trim() !== ''">
                                <span class="text-slate-800 text-[11px] font-sans whitespace-pre-line block" x-text="noteForm.remarks"></span>
                            </template>
                            <template x-if="!noteForm.remarks || noteForm.remarks.trim() === ''">
                                <span class="text-slate-400 italic text-[11px] flex items-center gap-1.5">
                                    <i class="fas fa-info-circle text-[10px] text-slate-400 flex-shrink-0"></i>
                                    <span>{{ __('No internal notes or operational remarks recorded.') }}</span>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                @if($canViewTraffic)
                <!-- Footer Action -->
                <button type="button" 
                        @click="openRxtxModal()" 
                        class="w-full py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px] flex items-center justify-center gap-1.5 transition shadow-2xs cursor-pointer">
                    <i class="fas fa-layer-group text-[10px]"></i>
                    <span>{{ __('Detailed Live Telemetry & Logs') }}</span>
                </button>
                @endif
            </div>
    </div>

    <!-- Row 2: Two-Column Grid (Invoices + Customer Activity & Audit Trail) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 items-stretch">

            <!-- 5. User Billing Invoices & Money Receipts Card -->
            <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden border-t-2 border-t-teal-600">
                <!-- Header with Quick Action -->
                <div class="p-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded bg-teal-50 border border-teal-200 text-teal-600 flex items-center justify-center shadow-2xs flex-shrink-0">
                            <i class="fas fa-file-invoice-dollar text-xs"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 tracking-tight leading-snug truncate">
                             {{ __('Invoices') }}
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span class="px-2 py-0.5 rounded text-[9.5px] font-mono bg-teal-100 text-teal-800 font-bold border border-teal-200 whitespace-nowrap">
                            {{ $recentInvoices->count() === 1 ? __('Latest :count Invoice', ['count' => 1]) : __('Latest :count Invoices', ['count' => $recentInvoices->count()]) }}
                        </span>
                        @if($canCollectBilling)
                        <a href="{{ route('tenant.collector.collect-page', ['customer' => $customer->id, 'return_to' => 'customer']) }}"
                           class="px-2.5 py-1 bg-teal-600 hover:bg-teal-700 text-white font-semibold text-[11px] rounded transition inline-flex items-center gap-1.5 shadow-2xs whitespace-nowrap cursor-pointer">
                            <i class="fas fa-money-bill-wave text-[10px]"></i>
                            <span>{{ __('Collect Payment') }}</span>
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Invoices & Payment Money Receipts Table -->
                @if($recentInvoices->count() > 0)
                    <div class="m-[3px] overflow-x-auto">
                        <table class="saas-table w-full">
                            <thead>
                                <tr>
                                    <th class="w-8 text-center">#</th>
                                    <th class="text-center">{{ __('Payment Date & Time') }}</th>
                                    <th class="text-center">{{ __('মাসের নাম') }}</th>
                                    <th class="text-center">{{ __('Amount') }}</th>
                                    <th class="text-center">{{ __('Collector') }}</th>
                                    <th class="text-center w-20 no-sort">{{ __('Receipt') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $bnMonths = [
                                        1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল',
                                        5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
                                        9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর',
                                    ];
                                    $bnDigits = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];
                                @endphp
                                @foreach($recentInvoices as $idx => $invoice)
                                    @php
                                        $invoicePayment = $invoice->payments->first();
                                        $monthDate = null;
                                        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $invoice->billing_month)) {
                                            $monthDate = \Carbon\Carbon::createFromFormat('!Y-m', (string) $invoice->billing_month);
                                        } elseif ($invoice->issue_date) {
                                            $monthDate = $invoice->issue_date;
                                        } elseif ($invoicePayment?->paid_at) {
                                            $monthDate = $invoicePayment->paid_at;
                                        }
                                        $monthLabel = '--';
                                        if ($monthDate) {
                                            $monthLabel = app()->getLocale() === 'bn'
                                                ? (($bnMonths[$monthDate->month] ?? $monthDate->format('F')) . ' ' . strtr((string) $monthDate->year, $bnDigits))
                                                : $monthDate->format('F Y');
                                        }
                                    @endphp
                                    <tr>
                                        <td class="text-center text-slate-400 font-mono whitespace-nowrap">{{ $idx + 1 }}</td>
                                        <td class="text-center font-mono text-slate-600 text-[10.5px] whitespace-nowrap">
                                            {{ $invoicePayment?->paid_at?->format('d M Y, h:i A') ?? '--' }}
                                        </td>
                                        <td class="text-center font-bold text-slate-800 whitespace-nowrap">
                                            <a href="{{ route('tenant.finance.invoices.print', $invoice->id) }}" target="_blank" class="hover:text-teal-700 hover:underline" title="{{ $invoice->invoice_no }}">
                                                {{ $monthLabel }}
                                            </a>
                                        </td>
                                        <td class="text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                                            @currency($invoicePayment?->amount ?? 0)
                                        </td>
                                        <td class="text-center text-slate-700 whitespace-nowrap">
                                            {{ $invoicePayment?->collector_display_name ?? '--' }}
                                        </td>
                                        <td class="text-center">
                                            @if($invoicePayment)
                                                <a href="{{ route('tenant.customers.payments.receipt', $invoicePayment->id) }}" target="_blank" class="inline-flex items-center justify-center gap-1 px-2 py-1 rounded-md bg-slate-100 hover:bg-teal-50 hover:text-teal-700 border border-slate-200 text-slate-700 font-semibold text-[10px] transition shadow-2xs cursor-pointer" title="{{ __('View & Print Money Receipt') }}">
                                                    <i class="fas fa-print text-[9px]"></i>
                                                    <span>{{ __('Receipt') }}</span>
                                                </a>
                                            @else
                                                <span class="text-slate-400">--</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 sm:p-5 text-center space-y-2">
                        <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center mx-auto text-slate-400">
                            <i class="fas fa-file-invoice-dollar text-sm text-teal-600"></i>
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-slate-700">{{ __('No invoices found') }}</h4>
                            <p class="text-[11px] text-slate-500">{{ __('Invoices will appear here after billing generation.') }}</p>
                        </div>
                        @if($canCollectBilling)
                        <a href="{{ route('tenant.collector.collect-page', ['customer' => $customer->id, 'return_to' => 'customer']) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs rounded-md transition shadow-2xs cursor-pointer">
                            <i class="fas fa-receipt text-[10px]"></i>
                            <span>{{ __('Collect First Payment') }}</span>
                        </a>
                        @endif
                    </div>
                @endif
            </div>

            <!-- 7. Dedicated Activity & Audit Trail Table Card -->
            <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden border-t-2 border-t-purple-600">
                <!-- Header -->
                <div class="p-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded bg-purple-50 border border-purple-200 text-purple-600 flex items-center justify-center shadow-2xs flex-shrink-0">
                            <i class="fas fa-history text-xs"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 tracking-tight leading-snug truncate">
                            {{ __('Customer Activity & Audit Trail') }}
                        </h3>
                    </div>

                    <span class="px-2 py-0.5 rounded text-[9.5px] font-mono bg-purple-100 text-purple-800 font-bold border border-purple-200 whitespace-nowrap">
                        {{ $activityLogs->count() === 1 ? __('Latest :count Log Entry', ['count' => 1]) : __('Latest :count Log Entries', ['count' => $activityLogs->count()]) }}
                    </span>
                </div>

                <!-- Audit Trail Table -->
                @if($activityLogs->count() > 0)
                    <div class="m-[3px] overflow-x-auto">
                        <table class="saas-table w-full">
                            <thead>
                                <tr>
                                    <th class="w-8 text-center">#</th>
                                    <th class="text-center">{{ __('Event Type') }}</th>
                                    <th class="text-center">{{ __('Activity Description') }}</th>
                                    <th class="text-center">{{ __('IP Address') }}</th>
                                    <th class="text-center">{{ __('Timestamp') }}</th>
                                    <th class="text-center w-20 no-sort">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activityLogs->take(12) as $lIdx => $log)
                                    <tr>
                                        <td class="text-center text-slate-400 font-mono whitespace-nowrap">{{ $lIdx + 1 }}</td>
                                        <td class="font-mono font-bold text-cyan-800 text-[10.5px] whitespace-nowrap">
                                            {{ $log->event_type ?: __('ACTIVITY') }}
                                        </td>
                                        <td class="text-slate-800 text-[11px] truncate max-w-[280px] whitespace-nowrap" title="{{ $log->description }}">
                                            {{ Str::limit($log->description, 30) }}
                                        </td>
                                        <td class="font-mono text-slate-500 text-[10.5px] text-center whitespace-nowrap">
                                            {{ $log->ip_address ?: __('N/A') }}
                                        </td>
                                        <td class="font-mono text-slate-600 text-[10.5px] text-center whitespace-nowrap">
                                            {{ $log->created_at->format('d M Y, h:i A') }}
                                        </td>
                                        <td class="text-center whitespace-nowrap">
                                            <button type="button" 
                                                    @click="openLogDetails({{ json_encode([
                                                        'id' => $log->id,
                                                        'event_type' => $log->event_type ?: __('ACTIVITY'),
                                                        'description' => $log->description,
                                                        'actor_name' => $log->actor_name ?: __('System Admin'),
                                                        'actor_type' => $log->actor_type ? class_basename($log->actor_type) : __('User'),
                                                        'ip_address' => $log->ip_address ?: __('N/A'),
                                                        'user_agent' => $log->user_agent ?: __('N/A'),
                                                        'metadata' => $log->metadata,
                                                        'created_at' => $log->created_at->format('d M Y, h:i:s A'),
                                                    ]) }})"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 hover:bg-purple-50 hover:text-purple-700 border border-slate-200 text-slate-700 font-semibold text-[10px] transition shadow-2xs cursor-pointer"
                                                    title="{{ __('View Activity Details') }}">
                                                <i class="fas fa-eye text-[9px]"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 sm:p-5 text-center space-y-1.5">
                        <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center mx-auto text-slate-400">
                            <i class="fas fa-history text-sm text-purple-600"></i>
                        </div>
                        <h4 class="text-xs font-bold text-slate-700">{{ __('No Activity Logs Found') }}</h4>
                        <p class="text-[11px] text-slate-500">{{ __('System actions and billing transactions related to this subscriber will be recorded here.') }}</p>
                    </div>
                @endif
            </div>
    </div>

    <!-- Modal Component Includes -->
    @include('tenant.customers.components.pppoe')
    @include('tenant.customers.components.editstatus')
    @include('tenant.customers.components.rxtx')
    @include('tenant.customers.components.changepackage')
    @include('tenant.customers.components.modifybill')
    @include('tenant.customers.components.billingcycle')
    @include('tenant.customers.components.updatedue')
    @include('tenant.customers.components.transferreseller')
    @include('tenant.customers.components.customernote')
    @include('tenant.customers.components.logdetails')
    @include('tenant.customers.components.paymentdetails')

</div>
@endsection

@push('scripts')
<script>
function customerActionBarManager(config) {
    return {
        customerId: config.customerId,
        currencySymbol: @json($currencySymbol ?? '৳'),
        defaultIpAddress: config.ipAddress || '',
        defaultMacAddress: config.macAddress || '',
        defaultRouterBrand: config.routerBrand || '',
        i18n: {
            directIsp: @json(__('Direct ISP')),
            defaultPackageName: @json(__('Standard Plan')),
            defaultSpeed: @json(__('Standard')),
            defaultBillingType: @json(__('Prepaid')),
            na: @json(__('N/A')),
            graceDay: @json(__('Day')),
            graceDays: @json(__('Days')),
            enabledUpper: @json(__('ENABLED')),
            disabledUpper: @json(__('DISABLED')),
            onlineUpper: @json(__('ONLINE')),
            offlineUpper: @json(__('OFFLINE')),
            online: @json(__('Online')),
            offline: @json(__('Offline')),
            uptime: @json(__('Uptime')),
            offTime: @json(__('Off Time')),
            offlineSince: @json(__('Offline since')),
            hidePassword: @json(__('Hide password')),
            showPassword: @json(__('Show password')),
            pppoeUsernameCopied: @json(__('PPPoE username copied')),
            passwordCopied: @json(__('Password copied')),
            openRemoteAccess: @json(__('Open remote access')),
            dynamicAuto: @json(__('Dynamic (Auto)')),
            statuses: {
                active: @json(__('ACTIVE')),
                suspended: @json(__('SUSPENDED')),
                disabled: @json(__('DISABLED')),
                expired: @json(__('EXPIRED')),
                pending: @json(__('PENDING')),
                inactive: @json(__('INACTIVE')),
                free: @json(__('FREE'))
            },
            billingTypes: {
                prepaid: @json(__('Prepaid')),
                postpaid: @json(__('Postpaid'))
            },
            monthsShort: [
                @json(__('Jan')), @json(__('Feb')), @json(__('Mar')), @json(__('Apr')),
                @json(__('May')), @json(__('Jun')), @json(__('Jul')), @json(__('Aug')),
                @json(__('Sep')), @json(__('Oct')), @json(__('Nov')), @json(__('Dec'))
            ],
            paymentSuccessTitle: @json(__('Payment Submitted Successfully!')),
            paymentSuccessHtml: @json(__('Your payment was recorded successfully. Subscriber line verification and activation will update automatically.')),
            okGotIt: @json(__('OK, Got It')),
            approveTitle: @json(__('Approve Payment & Activate Line?')),
            approveHtmlLine1: @json(__('Are you sure you want to approve receipt :invoice?')),
            approveHtmlLine2: @json(__('Subscriber line will be activated immediately on MikroTik and validity extended.')),
            yesApproveActivate: @json(__('Yes, Approve & Activate')),
            cancel: @json(__('Cancel')),
            approveConfirm: @json(__("Are you sure you want to approve payment ':invoice' and activate this subscriber line?")),
            paymentApprovedTitle: @json(__('Payment Approved!')),
            approvalFailedTitle: @json(__('Approval Failed')),
            approvalFailedText: @json(__('Failed to approve payment.')),
            networkErrorTitle: @json(__('Network Error')),
            networkErrorApproveText: @json(__('Could not communicate with the server to approve payment.')),
            networkErrorApproveAlert: @json(__('Network error approving payment.')),
            clientOfflineMonitor: @json(__('Client is offline. Cannot start live traffic monitor.')),
            graphRxLabel: @json(__('Rx')),
            graphTxLabel: @json(__('Tx')),
            pppoeUpdated: @json(__('PPPoE credentials updated and synced to MikroTik & FreeRADIUS!')),
            pppoeFailed: @json(__('Failed to update PPPoE.')),
            validationOrNetworkError: @json(__('Validation or network error occurred.')),
            statusUpdated: @json(__('Status updated and synced to MikroTik & FreeRADIUS!')),
            statusFailed: @json(__('Failed to update status.')),
            statusNetworkError: @json(__('Network error while updating status.')),
            planUpgrade: @json(__('Plan Upgrade')),
            planDowngrade: @json(__('Plan Downgrade')),
            planSameTier: @json(__('Same Tier Plan')),
            selectNewPackage: @json(__('Please select a new package.')),
            packageChanged: @json(__('Package changed and synced successfully!')),
            packageChangeFailed: @json(__('Failed to change package.')),
            packageNetworkError: @json(__('Network error while changing package.')),
            enterValidBill: @json(__('Please enter a valid monthly bill amount.')),
            billUpdated: @json(__('Monthly bill updated successfully!')),
            billUpdateFailed: @json(__('Failed to update monthly bill.')),
            billNetworkError: @json(__('Network error while updating monthly bill.')),
            selectExpiryDate: @json(__('Please select an expiry date.')),
            cycleUpdated: @json(__('Billing cycle updated successfully!')),
            cycleUpdateFailed: @json(__('Failed to update billing cycle.')),
            cycleNetworkError: @json(__('Network error while updating billing cycle.')),
            enterValidAmount: @json(__('Please enter a valid amount.')),
            dueUpdated: @json(__('Due balance updated successfully!')),
            dueUpdateFailed: @json(__('Failed to update due balance.')),
            dueNetworkError: @json(__('Network error while updating due balance.')),
            enterValidPayment: @json(__('Please enter a valid payment amount.')),
            paymentRecorded: @json(__('Payment recorded successfully!')),
            paymentRecordFailed: @json(__('Failed to record payment.')),
            paymentNetworkError: @json(__('Network error while processing payment.')),
            selectTargetReseller: @json(__('Please select a target reseller partner.')),
            subscriberTransferred: @json(__('Subscriber transferred successfully!')),
            transferFailed: @json(__('Failed to transfer subscriber.')),
            transferNetworkError: @json(__('Network error while transferring subscriber.')),
            notesSaved: @json(__('Customer notes saved successfully!')),
            noteSaveFailed: @json(__('Failed to save note.')),
            noteNetworkError: @json(__('Network error while saving customer note.'))
        },
        getStatusLabel(st) {
            const key = String(st || 'active').toLowerCase();
            return this.i18n.statuses[key] || String(st || '').toUpperCase();
        },
        getBillingTypeLabel(bt) {
            const key = String(bt || 'prepaid').toLowerCase();
            return this.i18n.billingTypes[key] || String(bt || '').toUpperCase();
        },
        activeBillingTab: 'invoices',
        paymentDetailsModal: false,
        selectedPayment: {},
        logDetailsModal: false,
        selectedLog: {},
        pppoeModal: false,
        statusModal: false,
        rxtxModal: false,
        packageModal: false,
        billModal: false,
        cycleModal: false,
        dueModal: false,
        transferModal: false,
        noteModal: false,
        isPppoeLoading: false,
        isStatusLoading: false,
        isPackageLoading: false,
        isBillLoading: false,
        isCycleLoading: false,
        isDueLoading: false,
        isTransferLoading: false,
        isNoteLoading: false,
        isOnuSyncLoading: false,
        isRadiusSyncLoading: false,
        isLivePolling: false,
        pollTimer: null,
        showPassword: false,
        toast: { show: false, message: '', type: 'success' },
        noteForm: {
            remarks: config.remarks || ''
        },
        pppoeForm: {
            username: config.pppoeUsername,
            password: config.pppoePassword,
            mac_lock_enabled: config.macLockEnabled
        },
        statusForm: {
            status: config.customerStatus
        },
        billForm: {
            monthly_bill: Number(config.monthlyBill || 0).toFixed(2),
            current_monthly_bill: Number(config.monthlyBill || 0).toFixed(2),
            reason: '',
            adjust_due: false
        },
        dueData: {
            currentDue: parseFloat(config.dueAmount || 0) || 0
        },
        dueForm: {
            mode: 'deduct',
            amount: '',
            remarks: ''
        },
        cycleData: {
            currentBillingType: config.billingType || 'prepaid',
            currentExpiryDate: config.expiryDate || '',
            currentExpiryDateFormatted: config.expiryDateFormatted || '',
            remainingDays: (() => {
                if (!config.expiryDate) return 0;
                const today = new Date(); today.setHours(0,0,0,0);
                const exp = new Date(config.expiryDate); exp.setHours(0,0,0,0);
                return Math.max(0, Math.ceil((exp - today) / (1000 * 60 * 60 * 24)));
            })(),
            gracePeriodDays: parseInt(config.gracePeriodDays) || 0,
            autoCutEnabled: !!config.autoCutEnabled
        },
        cycleForm: {
            billing_type: config.billingType || 'prepaid',
            expiry_date: config.expiryDate || '',
            grace_period_days: parseInt(config.gracePeriodDays) || 0,
            auto_cut_enabled: !!config.autoCutEnabled,
            reactivate_line: true
        },
        transferData: {
            currentResellerId: config.resellerId || '',
            currentResellerName: config.resellerName || '',
            currentResellerCode: config.resellerCode || ''
        },
        transferForm: {
            target_type: config.resellerId ? 'reseller' : 'isp',
            reseller_id: config.resellerId || '',
            notes: '',
            sync_mikrotik: true
        },
        packageForm: {
            package_id: config.packageId || '',
            update_bill: true,
            disconnect_session: true,
            direct_proration_mode: 'adjust_expiry'
        },
        packageData: {
            currentPackageId: config.packageId || '',
            currentPackageName: config.packageName || 'Custom Plan',
            currentCode: config.packageCode || '',
            currentSpeed: config.packageSpeed || '',
            currentMonthlyBill: config.monthlyBill || '0.00',
            currentExpiryDate: config.expiryDate || '',
            remainingDays: (() => {
                if (!config.expiryDate) return 0;
                const today = new Date();
                today.setHours(0,0,0,0);
                const exp = new Date(config.expiryDate);
                exp.setHours(0,0,0,0);
                const diffTime = exp - today;
                return Math.max(0, Math.ceil(diffTime / (1000 * 60 * 60 * 24)));
            })(),
            isReseller: !!config.isReseller,
            resellerId: config.resellerId || '',
            resellerName: config.resellerName || '',
            resellerCode: config.resellerCode || '',
            resellerBalance: parseFloat(config.resellerBalance) || 0,
            resellerCreditLimit: parseFloat(config.resellerCreditLimit) || 0,
            resellerCommissionRate: parseFloat(config.resellerCommissionRate) || 0
        },
        selectedPackageInfo: null,
        upgradeImpact: {
            isUpgrade: false,
            isDowngrade: false,
            typeLabel: '',
            proratedDiff: '0.00',
            proratedRefund: '0.00',
            hasSufficientBalance: true,
            adjustedDays: 0,
            adjustedExpiryDate: ''
        },
        traffic: {
            is_online: !!config.isOnline,
            rx_mbps: 0.00,
            tx_mbps: 0.00,
            rx_human: '0.00 Mbps',
            tx_human: '0.00 Mbps',
            uptime: config.isOnline ? @json(__('Online')) : @json(__('Offline')),
            offline_since: @json($customer->last_online_at?->toIso8601String()),
            ip: config.ipAddress || '',
            mac: '',
            total_rx_human: '0 B',
            total_tx_human: '0 B'
        },
        trafficPeriod: '5m',
        isUsageLoading: false,
        periodData: {
            '5m': {
                unit: 'Mbps',
                labels: Array(30).fill(''),
                rx: Array(30).fill(0),
                tx: Array(30).fill(0),
                rx_curr: '0.00 Mbps',
                tx_curr: '0.00 Mbps',
                rx_avg: '0.00 Mbps',
                tx_avg: '0.00 Mbps',
                rx_max: '0.00 Mbps',
                tx_max: '0.00 Mbps',
                rx_total: '0 B',
                tx_total: '0 B',
                scale_label: '10 Mbps'
            },
            '1h': {
                unit: 'MB',
                labels: Array(30).fill(''),
                rx: Array(30).fill(0),
                tx: Array(30).fill(0),
                rx_curr: '0.00 Mbps',
                tx_curr: '0.00 Mbps',
                rx_avg: '0.00 MB',
                tx_avg: '0.00 MB',
                rx_max: '0.00 MB',
                tx_max: '0.00 MB',
                rx_total: '0 B',
                tx_total: '0 B',
                scale_label: '10 MB'
            },
            '1d': {
                unit: 'MB',
                labels: Array(24).fill(''),
                rx: Array(24).fill(0),
                tx: Array(24).fill(0),
                rx_curr: '0.00 Mbps',
                tx_curr: '0.00 Mbps',
                rx_avg: '0.00 MB/h',
                tx_avg: '0.00 MB/h',
                rx_max: '0.00 MB',
                tx_max: '0.00 MB',
                rx_total: '0 B',
                tx_total: '0 B',
                scale_label: '10 MB/h'
            },
            '7d': {
                unit: 'GB',
                labels: Array(7).fill(''),
                rx: Array(7).fill(0),
                tx: Array(7).fill(0),
                rx_curr: '0.00 Mbps',
                tx_curr: '0.00 Mbps',
                rx_avg: '0.00 GB/d',
                tx_avg: '0.00 GB/d',
                rx_max: '0.00 GB',
                tx_max: '0.00 GB',
                rx_total: '0 B',
                tx_total: '0 B',
                scale_label: '10 GB/d'
            }
        },

        get currentPeriodStats() {
            return this.periodData[this.trafficPeriod] || this.periodData['5m'];
        },

        setTrafficPeriod(period) {
            this.trafficPeriod = period;
            this.$nextTick(() => {
                this.drawMikrotikGraph();
            });
        },

        async fetchUsageHistory() {
            this.isUsageLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/usage-history`, {
                    headers: { 'Accept': 'application/json' }
                });
                const res = await response.json();
                if (res.success) {
                    if (res.period_5m) this.periodData['5m'] = res.period_5m;
                    if (res.period_1h) this.periodData['1h'] = res.period_1h;
                    if (res.period_1d) this.periodData['1d'] = res.period_1d;
                    if (res.period_7d) this.periodData['7d'] = res.period_7d;

                    this.$nextTick(() => {
                        this.drawMikrotikGraph();
                    });
                }
            } catch (err) {
            } finally {
                this.isUsageLoading = false;
            }
        },

        chartData: {
            maxPoints: 24,
            rx: Array(24).fill(0),
            tx: Array(24).fill(0)
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => { this.toast.show = false; }, 4000);
        },

        async syncCustomerOnu() {
            if (this.isOnuSyncLoading) return;
            this.isOnuSyncLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/sync-onu`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const result = await response.json();
                this.showToast(result.message || @js(__('ONU synchronization failed.')), result.success ? 'success' : 'error');
                if (result.success) window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                this.showToast(@js(__('ONU synchronization failed.')), 'error');
            } finally {
                this.isOnuSyncLoading = false;
            }
        },

        async syncCustomerRadius() {
            if (this.isRadiusSyncLoading) return;
            this.isRadiusSyncLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/sync-radius`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const result = await response.json();
                this.showToast(result.message || @js(__('RADIUS synchronization failed.')), result.success ? 'success' : 'error');
            } catch (error) {
                this.showToast(@js(__('RADIUS synchronization failed.')), 'error');
            } finally {
                this.isRadiusSyncLoading = false;
            }
        },

        openPppoeModal() {
            this.closeAllModals();
            this.pppoeModal = true;
        },

        openStatusModal() {
            this.closeAllModals();
            this.statusModal = true;
        },

        openPackageModal() {
            this.closeAllModals();
            this.packageForm.package_id = '';
            this.selectedPackageInfo = null;
            this.packageModal = true;
        },

        openModifyBillModal() {
            this.closeAllModals();
            this.billForm.monthly_bill = Number(this.packageData.currentMonthlyBill || 0).toFixed(2);
            this.billForm.current_monthly_bill = Number(this.packageData.currentMonthlyBill || 0).toFixed(2);
            this.billForm.reason = '';
            this.billForm.adjust_due = false;
            this.billModal = true;
        },

        openBillingCycleModal() {
            this.closeAllModals();
            this.cycleForm.billing_type = this.cycleData.currentBillingType || 'prepaid';
            this.cycleForm.expiry_date = this.cycleData.currentExpiryDate || '';
            this.cycleForm.grace_period_days = this.cycleData.gracePeriodDays || 0;
            this.cycleForm.auto_cut_enabled = this.cycleData.autoCutEnabled;
            this.cycleForm.reactivate_line = true;
            this.cycleModal = true;
        },

        openDueModal() {
            this.closeAllModals();
            this.dueForm.mode = 'deduct';
            this.dueForm.amount = '';
            this.dueForm.remarks = '';
            this.dueModal = true;
        },

        openTransferModal() {
            this.closeAllModals();
            this.transferForm.target_type = this.packageData.isReseller ? 'reseller' : 'isp';
            this.transferForm.reseller_id = this.packageData.resellerId || '';
            this.transferForm.package_id = this.packageData.currentPackageId || '';
            this.transferForm.notes = '';
            this.transferForm.sync_mikrotik = true;
            this.transferModal = true;
        },

        openNoteModal() {
            this.closeAllModals();
            this.noteModal = true;
        },

        async openRxtxModal() {
            this.closeAllModals();
            this.rxtxModal = true;
            this.isLivePolling = true;
            this.$nextTick(async () => {
                this.initGraph();
                await this.fetchTrafficPoint();
                this.startPolling();
            });
        },

        closeRxtxModal() {
            this.rxtxModal = false;
            this.stopPolling();
        },

        init() {
            this.fetchTrafficPoint();
            this.fetchUsageHistory();
            this.$nextTick(() => {
                this.initMikrotikGraph();
                if (this.traffic.is_online || config.isOnline) {
                    this.startPolling();
                }
            });
            window.addEventListener('resize', () => {
                if (typeof this.initMikrotikGraph === 'function') {
                    this.initMikrotikGraph();
                }
            });

            // Check for payment_success in URL params
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('payment_success') === '1') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.paymentSuccessTitle,
                        html: `<div class="text-xs text-slate-600 mt-1">${this.i18n.paymentSuccessHtml}</div>`,
                        confirmButtonText: this.i18n.okGotIt,
                        customClass: {
                            confirmButton: 'bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                        },
                        buttonsStyling: false
                    });
                }
                const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({path: cleanUrl}, '', cleanUrl);
            }
        },

        closeAllModals() {
            this.pppoeModal = false;
            this.statusModal = false;
            this.packageModal = false;
            this.billModal = false;
            this.cycleModal = false;
            this.dueModal = false;
            this.transferModal = false;
            this.noteModal = false;
            this.paymentDetailsModal = false;
            this.logDetailsModal = false;
            this.closeRxtxModal();
        },

        openPaymentDetails(payment) {
            this.closeAllModals();
            this.selectedPayment = payment || {};
            this.paymentDetailsModal = true;
        },

        async approvePayment(id, invoiceNo) {
            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: this.i18n.approveTitle,
                    html: `<div class="text-xs text-slate-600">${this.i18n.approveHtmlLine1.replace(':invoice', `<b>${invoiceNo}</b>`)}<br><span class="text-slate-400 mt-1 block">${this.i18n.approveHtmlLine2}</span></div>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: this.i18n.yesApproveActivate,
                    cancelButtonText: this.i18n.cancel,
                    customClass: {
                        confirmButton: 'bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer mr-2',
                        cancelButton: 'bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                    },
                    buttonsStyling: false
                });
                if (!result.isConfirmed) return;
            } else {
                if (!confirm(this.i18n.approveConfirm.replace(':invoice', invoiceNo))) {
                    return;
                }
            }

            try {
                const res = await fetch(`{{ url('/admin/finance/payments') }}/${id}/approve`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: this.i18n.paymentApprovedTitle,
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                    window.location.reload();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.approvalFailedTitle,
                            text: data.message || this.i18n.approvalFailedText,
                            customClass: {
                                confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                            },
                            buttonsStyling: false
                        });
                    } else {
                        alert(data.message || this.i18n.approvalFailedText);
                    }
                }
            } catch (e) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: this.i18n.networkErrorTitle,
                        text: this.i18n.networkErrorApproveText,
                        customClass: {
                            confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                        },
                        buttonsStyling: false
                    });
                } else {
                    alert(this.i18n.networkErrorApproveAlert);
                }
            }
        },

        openLogDetails(log) {
            this.selectedLog = log || {};
            this.logDetailsModal = true;
        },

        getRouterRemoteUrl(ip) {
            if (!ip || ip === 'Dynamic / Auto' || ip === '127.0.0.1') return 'javascript:void(0)';
            let raw = String(ip).trim();
            if (!raw.startsWith('http://') && !raw.startsWith('https://')) {
                raw = 'http://' + raw;
            }
            const hostPart = raw.replace(/^https?:\/\//, '');
            if (!hostPart.includes(':')) {
                raw += ':8080';
            }
            return raw;
        },

        formatUptime(val) {
            if (!val || val === '--' || val === 'Offline' || val === '0s') return this.i18n.offline;
            let str = String(val).trim();
            if (str.toLowerCase() === 'offline') return this.i18n.offline;

            let weeks = 0, days = 0, hours = 0, mins = 0, secs = 0;

            const wMatch = str.match(/(\d+)w/i);
            if (wMatch) { weeks = parseInt(wMatch[1]); str = str.replace(wMatch[0], ''); }

            const dMatch = str.match(/(\d+)d/i);
            if (dMatch) { days = parseInt(dMatch[1]); str = str.replace(dMatch[0], ''); }

            const timeMatch = str.match(/(\d+):(\d+)(?::(\d+))?/);
            if (timeMatch) {
                hours = parseInt(timeMatch[1]);
                mins = parseInt(timeMatch[2]);
                secs = timeMatch[3] ? parseInt(timeMatch[3]) : 0;
            } else {
                const hMatch = str.match(/(\d+)h/i);
                if (hMatch) hours = parseInt(hMatch[1]);
                const mMatch = str.match(/(\d+)m/i);
                if (mMatch) mins = parseInt(mMatch[1]);
                const sMatch = str.match(/(\d+)s/i);
                if (sMatch) secs = parseInt(sMatch[1]);
            }

            const totalDays = (weeks * 7) + days;
            let parts = [];
            if (totalDays > 0) parts.push(`${totalDays}d`);
            if (hours > 0 || totalDays > 0) parts.push(`${hours}h`);
            if (mins > 0 || hours > 0 || totalDays > 0) parts.push(`${mins}m`);
            if (totalDays === 0 && hours === 0 && mins === 0) parts.push(`${secs}s`);

            return parts.length > 0 ? parts.join(' ') : this.i18n.offline;
        },

        formatOfflineSince(value) {
            if (!value) return this.i18n.offline;
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return this.i18n.offline;
            const elapsed = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
            const days = Math.floor(elapsed / 86400);
            const hours = Math.floor((elapsed % 86400) / 3600);
            const minutes = Math.floor((elapsed % 3600) / 60);
            const parts = [];
            if (days) parts.push(`${days}d`);
            if (hours || days) parts.push(`${hours}h`);
            parts.push(`${minutes}m`);
            return parts.join(' ');
        },

        togglePolling() {
            if (this.isLivePolling) {
                this.stopPolling();
            } else {
                if (!this.traffic.is_online) {
                    this.showToast(this.i18n.clientOfflineMonitor, 'warning');
                    return;
                }
                this.startPolling();
            }
        },

        startPolling() {
            this.isLivePolling = true;
            if (this.pollTimer) clearInterval(this.pollTimer);
            this.pollTimer = setInterval(() => {
                if (this.isLivePolling) {
                    this.fetchTrafficPoint();
                } else {
                    this.stopPolling();
                }
            }, 1000);
        },

        stopPolling() {
            this.isLivePolling = false;
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        async fetchTrafficPoint() {
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/traffic`, {
                    headers: { 'Accept': 'application/json' }
                });
                const res = await response.json();
                if (res.success) {
                    this.traffic.is_online = !!res.is_online;
                    if (!this.traffic.is_online && this.isLivePolling) {
                        this.stopPolling();
                    }
                    this.traffic.rx_mbps = parseFloat(res.rx_mbps) || 0;
                    this.traffic.tx_mbps = parseFloat(res.tx_mbps) || 0;
                    this.traffic.rx_human = res.rx_human || '0.00 Mbps';
                    this.traffic.tx_human = res.tx_human || '0.00 Mbps';
                    this.traffic.uptime = res.uptime || this.i18n.offline;
                    this.traffic.ip = res.ip || config.ipAddress;
                    this.traffic.mac = res.mac || '';
                    this.traffic.router_brand = res.router_brand || '';
                    this.traffic.total_rx_human = res.total_rx_human || '0 B';
                    this.traffic.total_tx_human = res.total_tx_human || '0 B';

                    // Update 5m period data live buffer
                    if (this.periodData && this.periodData['5m']) {
                        const cur5m = this.periodData['5m'];
                        if (cur5m.rx) {
                            cur5m.rx.shift();
                            cur5m.rx.push(this.traffic.rx_mbps);
                        }
                        if (cur5m.tx) {
                            cur5m.tx.shift();
                            cur5m.tx.push(this.traffic.tx_mbps);
                        }
                        if (cur5m.labels) {
                            cur5m.labels.shift();
                            const d = new Date();
                            const ts = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0');
                            cur5m.labels.push(ts);
                        }
                        cur5m.rx_curr = this.traffic.rx_human;
                        cur5m.tx_curr = this.traffic.tx_human;
                        const avgRx = (cur5m.rx.reduce((a, b) => a + b, 0) / (cur5m.rx.length || 1)).toFixed(2);
                        const avgTx = (cur5m.tx.reduce((a, b) => a + b, 0) / (cur5m.tx.length || 1)).toFixed(2);
                        cur5m.rx_avg = `${avgRx} Mbps`;
                        cur5m.tx_avg = `${avgTx} Mbps`;
                        cur5m.rx_total = this.traffic.total_rx_human;
                        cur5m.tx_total = this.traffic.total_tx_human;
                        const maxVal = Math.max(0.5, ...cur5m.rx, ...cur5m.tx);
                        cur5m.rx_max = Math.max(...cur5m.rx).toFixed(2) + ' Mbps';
                        cur5m.tx_max = Math.max(...cur5m.tx).toFixed(2) + ' Mbps';
                        cur5m.scale_label = Math.ceil(maxVal * 1.25) + ' Mbps';
                    }

                    // Push into waveform buffer
                    this.chartData.rx.shift();
                    this.chartData.rx.push(this.traffic.rx_mbps);

                    this.chartData.tx.shift();
                    this.chartData.tx.push(this.traffic.tx_mbps);

                    this.drawMikrotikGraph();

                    if (this.rxtxModal && typeof this.drawCanvasGraph === 'function') {
                        this.drawCanvasGraph();
                    }
                }
            } catch (err) {}
        },

        graphHoverIdx: null,
        graphHoverPos: null,

        initMikrotikGraph() {
            const canvas = document.getElementById('mikrotikTrafficCanvas');
            if (!canvas) return;
            const dpr = window.devicePixelRatio || 2;
            const rect = canvas.getBoundingClientRect();
            canvas.width = (rect.width || 280) * dpr;
            canvas.height = (rect.height || 128) * dpr;

            if (!canvas._hasHoverListener) {
                canvas._hasHoverListener = true;
                canvas.addEventListener('mousemove', (e) => {
                    const r = canvas.getBoundingClientRect();
                    const scaleX = canvas.width / r.width;
                    const scaleY = canvas.height / r.height;
                    const clientX = (e.clientX - r.left) * scaleX;
                    const clientY = (e.clientY - r.top) * scaleY;
                    
                    const dprVal = window.devicePixelRatio || 2;
                    const padL = Math.round(36 * dprVal);
                    const padR = Math.round(10 * dprVal);
                    const plotW = canvas.width - padL - padR;

                    const pData = this.currentPeriodStats;
                    const rxVals = pData.rx || [];
                    const ptCount = rxVals.length || 30;

                    if (clientX >= padL && clientX <= (padL + plotW)) {
                        const stepX = plotW / Math.max(1, ptCount - 1);
                        const idx = Math.min(ptCount - 1, Math.max(0, Math.round((clientX - padL) / stepX)));
                        this.graphHoverIdx = idx;
                        this.graphHoverPos = { x: clientX, y: clientY };
                    } else {
                        this.graphHoverIdx = null;
                        this.graphHoverPos = null;
                    }
                    this.drawMikrotikGraph();
                });

                canvas.addEventListener('mouseleave', () => {
                    this.graphHoverIdx = null;
                    this.graphHoverPos = null;
                    this.drawMikrotikGraph();
                });
            }

            this.drawMikrotikGraph();
        },

        drawMikrotikGraph() {
            const canvas = document.getElementById('mikrotikTrafficCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const w = canvas.width;
            const h = canvas.height;
            const dpr = window.devicePixelRatio || 2;

            const pData = this.currentPeriodStats;
            const rxVals = pData.rx || [];
            const txVals = pData.tx || [];
            const labels = pData.labels || [];
            const ptCount = rxVals.length || 30;
            const unit = pData.unit || 'Mbps';

            ctx.clearRect(0, 0, w, h);

            // 1. Clean Crisp Light Background (Pure White)
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, w, h);

            // Layout Margins
            const padL = Math.round(36 * dpr);
            const padR = Math.round(10 * dpr);
            const padT = Math.round(8 * dpr);
            const padB = Math.round(18 * dpr);
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;

            // Dynamic Scale Calculation
            const rawMax = Math.max(0.5, ...rxVals, ...txVals);
            const maxVal = rawMax * 1.15;
            const scaleY = plotH / maxVal;
            const stepX = plotW / Math.max(1, ptCount - 1);
            const baselineY = padT + plotH;

            // 2. MikroTik Grid Lines & Left Y-Axis Scale Ticks
            ctx.lineWidth = 1 * dpr;
            ctx.strokeStyle = '#e2e8f0';
            ctx.fillStyle = '#64748b';
            ctx.font = `${Math.round(8.5 * dpr)}px monospace`;
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';

            const gridLines = 3;
            for (let i = 0; i <= gridLines; i++) {
                const y = padT + (plotH / gridLines) * i;
                
                // Dotted horizontal grid line
                ctx.beginPath();
                ctx.setLineDash([3 * dpr, 3 * dpr]);
                ctx.moveTo(padL, y);
                ctx.lineTo(padL + plotW, y);
                ctx.stroke();

                // Y-Axis Tick Value
                const tickVal = ((maxVal / gridLines) * (gridLines - i)).toFixed(1);
                ctx.fillText(`${tickVal}`, padL - (4 * dpr), y);
            }
            ctx.setLineDash([]); // Reset dash

            // 3. X-Axis Baseline & Timeline Labels
            ctx.beginPath();
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1 * dpr;
            ctx.moveTo(padL, baselineY);
            ctx.lineTo(padL + plotW, baselineY);
            ctx.stroke();

            // X-Ticks along bottom
            if (labels.length > 0) {
                ctx.fillStyle = '#94a3b8';
                ctx.font = `${Math.round(7.5 * dpr)}px monospace`;
                ctx.textBaseline = 'top';

                const tickIndices = [
                    0,
                    Math.floor(ptCount * 0.33),
                    Math.floor(ptCount * 0.66),
                    ptCount - 1
                ];

                tickIndices.forEach((idx, tNum) => {
                    if (labels[idx]) {
                        const x = padL + (idx * stepX);
                        if (tNum === 0) ctx.textAlign = 'left';
                        else if (tNum === tickIndices.length - 1) ctx.textAlign = 'right';
                        else ctx.textAlign = 'center';
                        ctx.fillText(labels[idx], x, baselineY + (4 * dpr));
                    }
                });
            }

            // 4. Draw RX (Download - Emerald Green Area)
            if (rxVals.length > 0) {
                ctx.beginPath();
                ctx.moveTo(padL, baselineY);
                rxVals.forEach((val, idx) => {
                    const x = padL + (idx * stepX);
                    const y = baselineY - (val * scaleY);
                    ctx.lineTo(x, y);
                });
                ctx.lineTo(padL + ((rxVals.length - 1) * stepX), baselineY);
                ctx.closePath();

                const gradRx = ctx.createLinearGradient(0, padT, 0, baselineY);
                gradRx.addColorStop(0, 'rgba(16, 185, 129, 0.45)');
                gradRx.addColorStop(1, 'rgba(16, 185, 129, 0.04)');
                ctx.fillStyle = gradRx;
                ctx.fill();

                // Rx Stroke Outline
                ctx.beginPath();
                rxVals.forEach((val, idx) => {
                    const x = padL + (idx * stepX);
                    const y = baselineY - (val * scaleY);
                    if (idx === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                });
                ctx.strokeStyle = '#059669';
                ctx.lineWidth = 1.8 * dpr;
                ctx.stroke();
            }

            // 5. Draw TX (Upload - Blue Area)
            if (txVals.length > 0) {
                ctx.beginPath();
                ctx.moveTo(padL, baselineY);
                txVals.forEach((val, idx) => {
                    const x = padL + (idx * stepX);
                    const y = baselineY - (val * scaleY);
                    ctx.lineTo(x, y);
                });
                ctx.lineTo(padL + ((txVals.length - 1) * stepX), baselineY);
                ctx.closePath();

                const gradTx = ctx.createLinearGradient(0, padT, 0, baselineY);
                gradTx.addColorStop(0, 'rgba(37, 99, 235, 0.35)');
                gradTx.addColorStop(1, 'rgba(37, 99, 235, 0.02)');
                ctx.fillStyle = gradTx;
                ctx.fill();

                // Tx Stroke Outline
                ctx.beginPath();
                txVals.forEach((val, idx) => {
                    const x = padL + (idx * stepX);
                    const y = baselineY - (val * scaleY);
                    if (idx === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                });
                ctx.strokeStyle = '#2563eb';
                ctx.lineWidth = 1.6 * dpr;
                ctx.stroke();
            }

            // 6. Interactive Hover Crosshair & Tooltip Box
            if (this.graphHoverIdx !== null && rxVals[this.graphHoverIdx] !== undefined) {
                const hIdx = this.graphHoverIdx;
                const hX = padL + (hIdx * stepX);
                const rxVal = rxVals[hIdx] || 0;
                const txVal = txVals[hIdx] || 0;
                const timeLabel = labels[hIdx] || '';

                // Vertical Crosshair Line
                ctx.beginPath();
                ctx.setLineDash([2 * dpr, 2 * dpr]);
                ctx.strokeStyle = '#64748b';
                ctx.lineWidth = 1 * dpr;
                ctx.moveTo(hX, padT);
                ctx.lineTo(hX, baselineY);
                ctx.stroke();
                ctx.setLineDash([]);

                // Rx & Tx Marker Dots
                const rxY = baselineY - (rxVal * scaleY);
                const txY = baselineY - (txVal * scaleY);

                ctx.beginPath();
                ctx.arc(hX, rxY, 3 * dpr, 0, Math.PI * 2);
                ctx.fillStyle = '#059669';
                ctx.fill();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 1.5 * dpr;
                ctx.stroke();

                ctx.beginPath();
                ctx.arc(hX, txY, 3 * dpr, 0, Math.PI * 2);
                ctx.fillStyle = '#2563eb';
                ctx.fill();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 1.5 * dpr;
                ctx.stroke();

                // Floating Tooltip Badge Header
                const text = `${timeLabel ? timeLabel + ' | ' : ''}${this.i18n.graphRxLabel}: ${rxVal.toFixed(2)} ${unit} | ${this.i18n.graphTxLabel}: ${txVal.toFixed(2)} ${unit}`;
                ctx.font = `bold ${Math.round(8 * dpr)}px monospace`;
                const tw = ctx.measureText(text).width + (12 * dpr);
                const th = 16 * dpr;
                const txLeft = Math.min(w - tw - (6 * dpr), Math.max(padL + (4 * dpr), hX - (tw / 2)));
                const txTop = padT + (2 * dpr);

                ctx.fillStyle = 'rgba(15, 23, 42, 0.88)';
                ctx.beginPath();
                ctx.roundRect(txLeft, txTop, tw, th, 3 * dpr);
                ctx.fill();

                ctx.fillStyle = '#f8fafc';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(text, txLeft + (tw / 2), txTop + (th / 2));
            }
        },

        formatDate(val) {
            if (!val) return '';
            try {
                const dt = new Date(val);
                if (isNaN(dt.getTime())) return val;
                const day = String(dt.getDate()).padStart(2, '0');
                const months = this.i18n.monthsShort;
                return `${day} ${months[dt.getMonth()]} ${dt.getFullYear()}`;
            } catch (e) {
                return val;
            }
        },

        initGraph() {
            const canvas = document.getElementById('rxtxCanvas') || document.getElementById('rxtxLiveCanvas');
            if (!canvas) return;
            const dpr = window.devicePixelRatio || 1;
            const rect = canvas.getBoundingClientRect();
            canvas.width = (rect.width || 440) * dpr;
            canvas.height = (rect.height || 176) * dpr;
            this.drawCanvasGraph();
        },

        drawCanvasGraph() {
            const canvas = document.getElementById('rxtxCanvas') || document.getElementById('rxtxLiveCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const w = canvas.width;
            const h = canvas.height;

            ctx.clearRect(0, 0, w, h);

            // Calculate Scale
            const maxVal = Math.max(5, ...this.chartData.rx, ...this.chartData.tx);
            const scaleY = (h - 20) / maxVal;
            const stepX = w / (this.chartData.maxPoints - 1);

            // 1. Draw Grid Lines
            ctx.lineWidth = 1;
            ctx.strokeStyle = 'rgba(226, 232, 240, 0.9)';
            for (let i = 1; i <= 4; i++) {
                const y = h - (h / 4) * i;
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(w, y);
                ctx.stroke();
            }

            // 2. Draw RX Area & Line (Emerald / Green)
            ctx.beginPath();
            ctx.moveTo(0, h);
            this.chartData.rx.forEach((val, idx) => {
                const x = idx * stepX;
                const y = h - (val * scaleY);
                if (idx === 0) ctx.lineTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.lineTo(w, h);
            ctx.closePath();
            const gradRx = ctx.createLinearGradient(0, 0, 0, h);
            gradRx.addColorStop(0, 'rgba(16, 185, 129, 0.35)');
            gradRx.addColorStop(1, 'rgba(16, 185, 129, 0.02)');
            ctx.fillStyle = gradRx;
            ctx.fill();

            // RX Stroke
            ctx.beginPath();
            this.chartData.rx.forEach((val, idx) => {
                const x = idx * stepX;
                const y = h - (val * scaleY);
                if (idx === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.strokeStyle = '#10b981';
            ctx.lineWidth = 2.5;
            ctx.stroke();

            // 3. Draw TX Area & Line (Purple)
            ctx.beginPath();
            ctx.moveTo(0, h);
            this.chartData.tx.forEach((val, idx) => {
                const x = idx * stepX;
                const y = h - (val * scaleY);
                if (idx === 0) ctx.lineTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.lineTo(w, h);
            ctx.closePath();
            const gradTx = ctx.createLinearGradient(0, 0, 0, h);
            gradTx.addColorStop(0, 'rgba(139, 92, 246, 0.30)');
            gradTx.addColorStop(1, 'rgba(139, 92, 246, 0.02)');
            ctx.fillStyle = gradTx;
            ctx.fill();

            // TX Stroke
            ctx.beginPath();
            this.chartData.tx.forEach((val, idx) => {
                const x = idx * stepX;
                const y = h - (val * scaleY);
                if (idx === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.strokeStyle = '#8b5cf6';
            ctx.lineWidth = 2;
            ctx.stroke();
        },

        generateRandomPassword() {
            const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789@#';
            let pass = '';
            for (let i = 0; i < 8; i++) {
                pass += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            this.pppoeForm.password = pass;
        },

        async copyToClipboard(value, message) {
            if (!value) {
                this.showToast(this.i18n.na, 'error');
                return;
            }
            try {
                await navigator.clipboard.writeText(String(value));
                this.showToast(message);
            } catch (error) {
                this.showToast(this.i18n.validationOrNetworkError, 'error');
            }
        },

        async submitPppoeUpdate() {
            this.isPppoeLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-pppoe`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.pppoeForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.pppoeForm.username = res.username;
                    this.pppoeForm.password = res.password;
                    this.showToast(res.message || this.i18n.pppoeUpdated);
                    this.pppoeModal = false;
                } else {
                    this.showToast(res.message || this.i18n.pppoeFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.validationOrNetworkError, 'error');
            } finally {
                this.isPppoeLoading = false;
            }
        },

        async submitStatusUpdate() {
            this.isStatusLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.statusForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.statusForm.status = res.status;
                    this.showToast(res.message || this.i18n.statusUpdated);
                    this.statusModal = false;
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(res.message || this.i18n.statusFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.statusNetworkError, 'error');
            } finally {
                this.isStatusLoading = false;
            }
        },

        onPackageSelect() {
            const select = document.querySelector('select[x-model="packageForm.package_id"]');
            if (!select || !this.packageForm.package_id) {
                this.selectedPackageInfo = null;
                return;
            }
            const option = select.selectedOptions[0];
            if (!option) return;

            const newPrice = parseFloat(option.getAttribute('data-price')) || 0;
            const newName = option.getAttribute('data-name') || '';
            const newSpeed = option.getAttribute('data-speed') || '';

            this.selectedPackageInfo = {
                id: this.packageForm.package_id,
                name: newName,
                price: newPrice.toFixed(2),
                speed: newSpeed
            };

            const currentBill = parseFloat(this.packageData.currentMonthlyBill) || 0;
            const commRate = parseFloat(this.packageData.resellerCommissionRate) || 0;

            const calcCost = (price) => {
                if (!this.packageData.isReseller) return price;
                const discount = (price * commRate) / 100;
                return Math.max(0, price - discount);
            };

            const oldCost = calcCost(currentBill);
            const newCost = calcCost(newPrice);
            const isUpgrade = newCost > oldCost;
            const isDowngrade = newCost < oldCost;

            const oldDaily = oldCost / 30;
            const newDaily = newCost / 30;
            const remainingDays = this.packageData.remainingDays || 0;

            const proratedDiff = Math.max(0, (newDaily - oldDaily) * remainingDays);
            const proratedRefund = Math.max(0, (oldDaily - newDaily) * remainingDays);

            const availableBal = (parseFloat(this.packageData.resellerBalance) || 0) + (parseFloat(this.packageData.resellerCreditLimit) || 0);
            const hasSufficient = availableBal >= proratedDiff;

            let adjustedDays = remainingDays;
            let adjustedExpiryDate = this.packageData.currentExpiryDate;

            if (remainingDays > 0 && newDaily > 0) {
                const remainingValue = remainingDays * oldDaily;
                adjustedDays = Math.max(1, Math.floor(remainingValue / newDaily));
                const newExp = new Date();
                newExp.setDate(newExp.getDate() + adjustedDays);
                adjustedExpiryDate = newExp.toISOString().split('T')[0];
            }

            this.upgradeImpact = {
                isUpgrade: isUpgrade,
                isDowngrade: isDowngrade,
                typeLabel: isUpgrade ? this.i18n.planUpgrade : (isDowngrade ? this.i18n.planDowngrade : this.i18n.planSameTier),
                proratedDiff: proratedDiff.toFixed(2),
                proratedRefund: proratedRefund.toFixed(2),
                hasSufficientBalance: hasSufficient,
                adjustedDays: adjustedDays,
                adjustedExpiryDate: adjustedExpiryDate,
                oldCost: oldCost.toFixed(2),
                newCost: newCost.toFixed(2)
            };
        },

        async submitPackageChange() {
            if (!this.packageForm.package_id) {
                this.showToast(this.i18n.selectNewPackage, 'error');
                return;
            }
            this.isPackageLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-package`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.packageForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.packageData.currentPackageId = res.package_id;
                    this.packageData.currentPackageName = res.package_name;
                    this.packageData.currentMonthlyBill = res.monthly_bill;
                    this.billForm.monthly_bill = res.monthly_bill;
                    this.billForm.current_monthly_bill = res.monthly_bill;
                    if (res.expiry_date) {
                        this.packageData.currentExpiryDate = res.expiry_date;
                    }
                    if (res.reseller_balance !== null && res.reseller_balance !== undefined) {
                        this.packageData.resellerBalance = parseFloat(res.reseller_balance);
                    }
                    this.showToast(res.message || this.i18n.packageChanged);
                    this.packageModal = false;
                } else {
                    this.showToast(res.message || this.i18n.packageChangeFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.packageNetworkError, 'error');
            } finally {
                this.isPackageLoading = false;
            }
        },

        async submitModifyBill() {
            if (!this.billForm.monthly_bill || Number(this.billForm.monthly_bill) < 0) {
                this.showToast(this.i18n.enterValidBill, 'error');
                return;
            }
            this.isBillLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-monthly-bill`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.billForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.packageData.currentMonthlyBill = res.monthly_bill;
                    this.billForm.current_monthly_bill = res.monthly_bill;
                    this.billForm.monthly_bill = res.monthly_bill;
                    this.showToast(res.message || this.i18n.billUpdated);
                    this.billModal = false;
                } else {
                    this.showToast(res.message || this.i18n.billUpdateFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.billNetworkError, 'error');
            } finally {
                this.isBillLoading = false;
            }
        },

        getCalculatedDays() {
            if (!this.cycleForm.expiry_date) return 0;
            const today = new Date(); today.setHours(0,0,0,0);
            const chosen = new Date(this.cycleForm.expiry_date); chosen.setHours(0,0,0,0);
            return Math.ceil((chosen - today) / (1000 * 60 * 60 * 24));
        },

        extendExpiryDays(days) {
            let base = new Date();
            if (this.cycleForm.expiry_date) {
                const cur = new Date(this.cycleForm.expiry_date);
                if (cur > base) {
                    base = cur;
                }
            }
            base.setDate(base.getDate() + days);
            this.cycleForm.expiry_date = base.toISOString().split('T')[0];
        },

        setToNextMonthFirst() {
            const now = new Date();
            const nextMonth = new Date(now.getFullYear(), now.getMonth() + 1, 1);
            this.cycleForm.expiry_date = nextMonth.toISOString().split('T')[0];
        },

        async submitBillingCycle() {
            if (!this.cycleForm.expiry_date) {
                this.showToast(this.i18n.selectExpiryDate, 'error');
                return;
            }
            this.isCycleLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-billing-cycle`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.cycleForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.cycleData.currentBillingType = res.billing_type ? res.billing_type.toLowerCase() : this.cycleForm.billing_type;
                    this.cycleData.currentExpiryDate = res.expiry_raw || this.cycleForm.expiry_date;
                    this.cycleData.currentExpiryDateFormatted = res.expiry_date || '';
                    this.cycleData.remainingDays = res.remaining_days !== undefined ? res.remaining_days : this.getCalculatedDays();
                    this.cycleData.gracePeriodDays = res.grace_period_days !== undefined ? res.grace_period_days : this.cycleForm.grace_period_days;
                    this.cycleData.autoCutEnabled = res.auto_cut_enabled !== undefined ? res.auto_cut_enabled : this.cycleForm.auto_cut_enabled;
                    
                    this.packageData.currentExpiryDate = this.cycleData.currentExpiryDate;
                    this.packageData.remainingDays = this.cycleData.remainingDays;

                    this.showToast(res.message || this.i18n.cycleUpdated);
                    this.cycleModal = false;
                } else {
                    this.showToast(res.message || this.i18n.cycleUpdateFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.cycleNetworkError, 'error');
            } finally {
                this.isCycleLoading = false;
            }
        },

        calculateNewDue() {
            const cur = parseFloat(this.dueData.currentDue) || 0;
            const amt = parseFloat(this.dueForm.amount) || 0;
            if (this.dueForm.mode === 'clear') return 0;
            if (this.dueForm.mode === 'set') return Math.max(0, amt);
            if (this.dueForm.mode === 'add') return cur + amt;
            if (this.dueForm.mode === 'deduct') return Math.max(0, cur - amt);
            return cur;
        },

        async submitDueBalance() {
            if (this.dueForm.mode !== 'clear' && (this.dueForm.amount === '' || Number(this.dueForm.amount) < 0)) {
                this.showToast(this.i18n.enterValidAmount, 'error');
                return;
            }
            this.isDueLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-due-balance`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.dueForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.dueData.currentDue = parseFloat(res.due_amount_raw !== undefined ? res.due_amount_raw : (res.due_amount || 0));
                    this.showToast(res.message || this.i18n.dueUpdated);
                    this.dueModal = false;
                } else {
                    this.showToast(res.message || this.i18n.dueUpdateFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.dueNetworkError, 'error');
            } finally {
                this.isDueLoading = false;
            }
        },

        async submitTransfer() {
            if (this.transferForm.target_type === 'reseller' && !this.transferForm.reseller_id) {
                this.showToast(this.i18n.selectTargetReseller, 'error');
                return;
            }
            this.isTransferLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/transfer-reseller`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.transferForm)
                });
                const res = await response.json();
                if (res.success) {
                    this.transferData.currentResellerId = res.reseller_id;
                    this.transferData.currentResellerName = res.reseller_name;
                    this.transferData.currentResellerCode = res.reseller_code;
                    this.packageData.isReseller = !!res.reseller_id;
                    this.packageData.resellerId = res.reseller_id || '';
                    this.packageData.resellerName = res.reseller_name || '';
                    this.packageData.resellerCode = res.reseller_code || '';

                    this.showToast(res.message || this.i18n.subscriberTransferred);
                    this.transferModal = false;
                } else {
                    this.showToast(res.message || this.i18n.transferFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.transferNetworkError, 'error');
            } finally {
                this.isTransferLoading = false;
            }
        },

        openNoteModal() {
            this.closeAllModals();
            this.noteModal = true;
        },

        appendPresetNote(text) {
            if (!this.noteForm.remarks || this.noteForm.remarks.trim() === '') {
                this.noteForm.remarks = text;
            } else {
                this.noteForm.remarks = this.noteForm.remarks.trim() + '\n' + text;
            }
        },

        async submitCustomerNote() {
            this.isNoteLoading = true;
            try {
                const response = await fetch(`{{ url('admin/customers') }}/${this.customerId}/update-note`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ remarks: this.noteForm.remarks })
                });
                const res = await response.json();
                if (res.success) {
                    if (res.remarks !== undefined) {
                        this.noteForm.remarks = res.remarks || '';
                    }
                    this.showToast(res.message || this.i18n.notesSaved);
                    this.noteModal = false;
                } else {
                    this.showToast(res.message || this.i18n.noteSaveFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.noteNetworkError, 'error');
            } finally {
                this.isNoteLoading = false;
            }
        }
    };
}
window.customerActionBarManager = customerActionBarManager;

document.querySelectorAll('[data-portal-password-reset]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const result = await Swal.fire({
            title: 'Reset Portal Password',
            text: @js(__('Send a password setup link to the customer email address?')),
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: @js(__('Send email')),
            cancelButtonText: 'Cancel',
            focusConfirm: false
        });
        if (!result.isConfirmed) return;
        form.submit();
    });
});
</script>
@endpush
