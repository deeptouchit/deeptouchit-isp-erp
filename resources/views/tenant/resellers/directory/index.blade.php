@extends('tenant.layouts.app')

@section('title', __('Reseller Directory') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
{{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="resellerDirectoryManager()" @scroll.window="activeMenuRes = null" @resize.window="activeMenuRes = null">
    
    {{-- Floating Global Toast Notification --}}
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-3.5 py-2 rounded-xl shadow-lg border text-xs font-semibold"
         :class="{
             'bg-slate-900 text-white border-slate-700': toast.type === 'info',
             'bg-emerald-600 text-white border-emerald-500': toast.type === 'success',
             'bg-rose-600 text-white border-rose-500': toast.type === 'error'
         }"
         style="display: none;">
        <i class="fas text-xs" :class="{
            'fa-circle-info': toast.type === 'info',
            'fa-circle-check': toast.type === 'success',
            'fa-circle-exclamation': toast.type === 'error'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    {{-- 1. Top Header Bar (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs shrink-0">
                <i class="fas fa-handshake"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Resellers') }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 shrink-0">
            @if(auth()->user()->hasPermission('resellers.edit'))
            <button type="button"
                    @click="openVatSettingsModal()"
                    class="h-[32px] sm:h-[34px] bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] sm:text-xs py-0 px-2.5 rounded-lg border border-slate-200/80 shadow-2xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer"
                    title="{{ __('Configure Reseller VAT Deduction Policy') }}">
                <i class="fas fa-percent text-violet-600 text-[10px]"></i>
                <span class="truncate">{{ __('VAT Settings') }}</span>
            </button>
            @endif

            {{-- Add New Reseller Button --}}
            <a href="{{ route('tenant.resellers.create') }}" 
               class="h-[32px] sm:h-[34px] font-semibold text-[11px] sm:text-xs py-0 px-2.5 sm:px-3 rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer text-white {{ $isQuotaReached ? 'bg-slate-700 hover:bg-slate-800' : 'bg-cyan-600 hover:bg-cyan-700' }}">
                <i class="fas fa-plus text-[10px]"></i>
                <span class="truncate">{{ __('Onboard Reseller') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI Summary Strip (Strict AGENTS.md Rule 2.B: Strictly 6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Resellers / Quota --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Plan Quota') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate {{ $isQuotaReached ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $totalResellers }} / {{ $resellerQuota > 0 ? $resellerQuota : '∞' }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 {{ $isQuotaReached ? 'bg-rose-50 text-rose-600 border-rose-100' : 'bg-cyan-50 text-cyan-600 border-cyan-100' }} flex items-center justify-center">
                <i class="fas fa-handshake"></i>
            </div>
        </div>

        {{-- Card 2: Active Resellers --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-emerald-600">{{ __('Active Resellers') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-emerald-700">{{ number_format($activeResellers) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        {{-- Card 3: Prepaid Model --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-purple-600">{{ __('Prepaid Model') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-purple-700">{{ number_format($prepaidResellers) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-purple-50 text-purple-600 border-purple-100 flex items-center justify-center">
                <i class="fas fa-wallet"></i>
            </div>
        </div>

        {{-- Card 4: Postpaid / Trunk --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-blue-600">{{ __('Postpaid / Trunk') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-blue-700">{{ number_format($postpaidResellers) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>

        {{-- Card 5: Total Wallet Balance --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-emerald-600">{{ __('Total Wallets') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-emerald-700">@currency($totalWalletBalance)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-vault"></i>
            </div>
        </div>

        {{-- Card 6: Monthly Software Fees --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-indigo-600">{{ __('Monthly Software') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-indigo-700">@currency($totalMonthlySoftwareFees)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-indigo-50 text-indigo-600 border-indigo-100 flex items-center justify-center">
                <i class="fas fa-laptop-code"></i>
            </div>
        </div>
    </div>

    {{-- 3. Search & Multi-Filter Toolbar (Strict Customer-Standard 2-Tier Filter System) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.resellers.index')"
        :reset-url="route('tenant.resellers.index')"
        form-id="resellers-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors duration-200" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search resellers') }}" placeholder="{{ __('Search Name, Code, Prefix, Contact, Mobile, Email...') }}" autocomplete="off" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-normal" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer" title="{{ __('Clear search') }}">
                    <i class="fas fa-times-circle text-xs"></i>
                </button>
            </div>
            <select name="billing_type" aria-label="{{ __('Filter by Billing Model') }}" class="h-[34px] w-full md:w-44 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal shrink-0">
                <option value="">{{ __('All Billing Models') }}</option>
                <option value="PREPAID_WALLET" {{ request('billing_type') === 'PREPAID_WALLET' ? 'selected' : '' }}>{{ __('Prepaid Wallet') }}</option>
                <option value="POSTPAID_MONTHLY" {{ request('billing_type') === 'POSTPAID_MONTHLY' ? 'selected' : '' }}>{{ __('Postpaid Monthly') }}</option>
                <option value="BANDWIDTH_WHOLESALE" {{ request('billing_type') === 'BANDWIDTH_WHOLESALE' ? 'selected' : '' }}>{{ __('Bandwidth Wholesale') }}</option>
            </select>
            <select name="status" aria-label="{{ __('Filter by Status') }}" class="h-[34px] w-full md:w-36 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal shrink-0">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
            </select>
            @php $perPageVal = (int)request('per_page', 20); @endphp
            <select name="per_page" aria-label="{{ __('Items per page') }}" class="h-[34px] w-full md:w-28 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal shrink-0">
                <option value="15" {{ $perPageVal === 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ $perPageVal === 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="30" {{ $perPageVal === 30 ? 'selected' : '' }}>30 / {{ __('page') }}</option>
                <option value="50" {{ $perPageVal === 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ $perPageVal === 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="wallet_state" aria-label="{{ __('Filter by Wallet State') }}" class="h-[34px] w-full sm:w-44 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal">
                <option value="">{{ __('All Wallet States') }}</option>
                <option value="positive" {{ request('wallet_state') === 'positive' ? 'selected' : '' }}>{{ __('Positive Balance') }}</option>
                <option value="zero" {{ request('wallet_state') === 'zero' ? 'selected' : '' }}>{{ __('Zero / Empty') }}</option>
                <option value="negative" {{ request('wallet_state') === 'negative' ? 'selected' : '' }}>{{ __('Negative / Overdraft') }}</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. Master Compact Table (Pure CSS System Compliant - Strict AGENTS.md Rule 2.D) --}}
    <div class="bg-white rounded-md border border-slate-200/90 overflow-hidden shadow-2xs">
        <div class="px-3.5 py-2 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <span class="font-bold text-slate-800 text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                <i class="fas fa-list text-slate-400 text-xs"></i>
                <span>{{ __('Reseller Directory') }}</span>
            </span>
            <span class="text-[11px] text-slate-500 font-mono font-normal">
                {{ __('Total :count Resellers', ['count' => $resellers->total()]) }}
            </span>
        </div>

        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="text-center font-semibold">{{ __('Code') }}</th>
                        <th class="text-center font-semibold">{{ __('Reseller Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Prefix') }}</th>
                        <th class="text-center font-semibold">{{ __('Contact Person') }}</th>
                        <th class="text-center font-semibold">{{ __('Mobile') }}</th>
                        <th class="text-center font-semibold">{{ __('Billing Model') }}</th>
                        <th class="text-center font-semibold">{{ __('Commission') }}</th>
                        <th class="text-center font-semibold">{{ __('Wallet Balance') }}</th>
                        <th class="text-center font-semibold">{{ __('Monthly Fee') }}</th>
                        <th class="w-10 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($resellers as $index => $res)
                        @php
                            $billingBadge = $res->billing_badge;
                            $statusBadge = $res->status_badge;
                            $resPayload = [
                                'id' => $res->id,
                                'name' => $res->name,
                                'code' => $res->code,
                                'prefix' => $res->prefix,
                                'contact_person' => $res->contact_person,
                                'mobile' => $res->mobile,
                                'email' => $res->email,
                                'address' => $res->address,
                                'billing_type' => $res->billing_type,
                                'wallet_balance' => (float)$res->wallet_balance,
                                'credit_limit' => (float)$res->credit_limit,
                                'commission_rate' => (float)$res->commission_rate,
                                'exclude_vat_from_commission' => (bool)($res->exclude_vat_from_commission ?? true),
                                'monthly_panel_charge' => (float)$res->monthly_panel_charge,
                                'sms_charge' => (float) ($res->sms_charge ?? 0),
                                'sms_per_customer' => (int) ($res->sms_per_customer ?? 4),
                                'service_charge' => (float) ($res->service_charge ?? 0),
                                'panel_expiry_date' => $res->panel_expiry_date ? substr((string)$res->panel_expiry_date, 0, 10) : null,
                                'status' => $res->status,
                                'notes' => $res->notes,
                            ];
                        @endphp
                        <tr>
                            {{-- 1. Index --}}
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ $resellers->firstItem() + $index }}
                            </td>

                            {{-- 2. Status --}}
                            <td class="text-center whitespace-nowrap">
                                @if($res->status === 'active')
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ __('Active') }}</span>
                                    </span>
                                @elseif($res->status === 'suspended')
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>{{ __('Suspended') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>{{ __('Inactive') }}</span>
                                    </span>
                                @endif
                            </td>

                            {{-- 3. Code --}}
                            <td class="text-center font-mono text-cyan-800 font-semibold whitespace-nowrap">
                                <a href="{{ route('tenant.resellers.show', $res->id) }}" 
                                   class="hover:underline cursor-pointer">
                                    {{ $res->code }}
                                </a>
                            </td>

                            {{-- 4. Reseller Name --}}
                            <td class="text-left text-slate-800 font-medium whitespace-nowrap">
                                <a href="{{ route('tenant.resellers.show', $res->id) }}" 
                                   class="hover:underline cursor-pointer">
                                    {{ $res->name }}
                                </a>
                            </td>

                            {{-- 5. Prefix --}}
                            <td class="text-center font-mono text-purple-700 whitespace-nowrap">
                                {{ $res->prefix ? $res->prefix . '_*' : '--' }}
                            </td>

                            {{-- 6. Contact Person --}}
                            <td class="text-left text-slate-800 whitespace-nowrap">
                                {{ $res->contact_person }}
                            </td>

                            {{-- 7. Mobile --}}
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">
                                {{ $res->mobile }}
                            </td>

                            {{-- 8. Billing Model --}}
                            <td class="text-center font-mono text-[10px] whitespace-nowrap">
                                <span class="inline-flex px-1.5 py-0.5 rounded border {{ $billingBadge['class'] ?? 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                    {{ __($billingBadge['label'] ?? $res->billing_type) }}
                                </span>
                            </td>

                            {{-- 9. Commission --}}
                            <td class="text-center font-mono text-purple-700 whitespace-nowrap">
                                {{ number_format($res->commission_rate, 1) }}%@if(!($res->exclude_vat_from_commission ?? true))<span class="ml-1 px-1 py-0.5 rounded bg-slate-100 text-slate-500 text-[9px] font-sans">{{ __('No VAT') }}</span>@endif
                            </td>

                            {{-- 10. Wallet Balance --}}
                            <td class="text-right font-mono text-emerald-700 font-bold whitespace-nowrap">
                                @currency($res->wallet_balance)
                            </td>

                            {{-- 11. Panel Fee --}}
                            <td class="text-right font-mono text-slate-700 whitespace-nowrap">
                                @currency($res->monthly_panel_charge)
                            </td>

                            {{-- 12. Actions (3-Dot Action Button) --}}
                            <td class="w-10 text-center whitespace-nowrap">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($resPayload) }}, $event)" 
                                        class="res-action-btn w-6 h-6 mx-auto rounded-md hover:bg-slate-100 text-slate-500 hover:text-cyan-700 transition cursor-pointer flex items-center justify-center text-[10px]"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px] pointer-events-none"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="p-8 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 mx-auto flex items-center justify-center text-base border border-cyan-100 shadow-2xs">
                                        <i class="fas fa-handshake"></i>
                                    </div>
                                    <h3 class="text-xs font-bold text-slate-800">{{ __('No Resellers Found') }}</h3>
                                    <p class="text-[11px] text-slate-400 font-normal">{{ __('Onboard your first reseller to start managing clients and wallet balances.') }}</p>
                                    <div class="pt-1 flex items-center justify-center gap-2">
                                        <button type="button" 
                                                @click="openCreateModal()" 
                                                class="bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-plus text-[10px]"></i>
                                            <span>{{ __('Onboard Reseller') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        @if($resellers->hasPages() || $resellers->total() > 0)
            <div class="p-3 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div class="text-[11px] text-slate-500 font-normal">
                    {{ __('Showing :first to :last of :total results', ['first' => $resellers->firstItem() ?? 0, 'last' => $resellers->lastItem() ?? 0, 'total' => $resellers->total()]) }}
                </div>
                <div>
                    {{ $resellers->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. Global Floating 3-Dot Action Menu (Strict AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenuRes !== null" 
         @click.away="activeMenuRes = null"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         :style="{
             top: menuPos.top,
             bottom: menuPos.bottom,
             right: menuPos.right,
             left: menuPos.left
         }"
         class="fixed z-50 w-48 bg-white rounded-lg shadow-xl border border-slate-200 py-0.5 text-xs divide-y divide-slate-100 font-normal"
         style="display: none;">
        
        {{-- Group 1: Profile & Wallet Recharge --}}
        <div class="py-0.5">
            <a :href="'{{ url('admin/resellers') }}/' + activeMenuRes?.id" 
               class="w-full px-2.5 py-1.5 hover:bg-slate-50 text-slate-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-id-card text-purple-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('View Details') }}</span>
            </a>

            <button type="button" 
                    @click="rechargeFromMenu()" 
                    class="w-full px-2.5 py-1.5 hover:bg-emerald-50 text-emerald-800 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-wallet text-emerald-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Quick Wallet Top-up') }}</span>
            </button>
        </div>

        {{-- Group 2: Configuration & Status --}}
        <div class="py-0.5">
            @if(auth()->user()->hasPermission('resellers.portal'))
            <button type="button" x-show="activeMenuRes?.status === 'active' && activeMenuRes?.email"
                    @click="sendPortalInvitation()" :disabled="sendingPortalInvitation"
                    class="w-full px-2.5 py-1.5 hover:bg-cyan-50 text-slate-700 flex items-center gap-2 text-left text-[11px]">
                <i class="fas fa-envelope w-3.5" aria-hidden="true"></i>
                <span>{{ __('Send Portal Invitation') }}</span>
            </button>
            <button type="button"
                    @click="resetPortalLoginFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-cyan-50 text-slate-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-key text-cyan-600 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Create / Reset Portal Login') }}</span>
            </button>
            @endif

            <button type="button" 
                    @click="editFromMenu()" 
                    class="w-full px-2.5 py-1.5 hover:bg-amber-50 text-slate-700 hover:text-amber-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-pen-to-square text-amber-500 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Edit Configuration') }}</span>
            </button>

            <button type="button" 
                    @click="toggleStatusFromMenu()" 
                    class="w-full px-2.5 py-1.5 hover:bg-cyan-50 text-slate-700 hover:text-cyan-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas w-3.5 text-center text-[10px]" :class="activeMenuRes?.status === 'active' ? 'fa-ban text-rose-500' : 'fa-check text-emerald-500'"></i>
                <span x-text="activeMenuRes?.status === 'active' ? i18n.suspendReseller : i18n.activateReseller"></span>
            </button>

            @if(auth()->user()->hasPermission('resellers.edit'))
            <button type="button"
                    @click="toggleVatFromMenu()"
                    class="w-full px-2.5 py-1.5 hover:bg-violet-50 text-slate-700 hover:text-violet-700 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="fas fa-percent w-3.5 text-center text-[10px]" :class="activeMenuRes?.exclude_vat_from_commission ? 'text-rose-500' : 'text-emerald-600'"></i>
                <span x-text="activeMenuRes?.exclude_vat_from_commission ? @js(__('Disable VAT Deduction')) : @js(__('Enable VAT Deduction'))"></span>
            </button>
            @endif
        </div>

        {{-- Group 3: Destructive Action --}}
        <div class="py-0.5">
            <button type="button" 
                    @click="deleteFromMenu()" 
                    class="w-full px-2.5 py-1.5 hover:bg-rose-50 text-rose-600 font-normal flex items-center gap-2 transition text-left cursor-pointer text-[11px]">
                <i class="far fa-trash-alt text-rose-500 w-3.5 text-center text-[10px]"></i>
                <span>{{ __('Delete Reseller') }}</span>
            </button>
        </div>
    </div>

    {{-- 6. Production-Grade Natural Modal: Create & Edit Reseller Modal --}}
    <div x-show="modal.open" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.away="closeModal()" 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[92vh] sm:max-h-none">
            
            {{-- Soft Natural Header --}}
            <div class="px-2.5 py-2 sm:px-4 sm:py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs shrink-0">
                        <i class="fas" :class="modal.isEdit ? 'fa-pen-to-square' : 'fa-handshake'"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-bold text-slate-800 truncate" x-text="modal.isEdit ? i18n.editReseller : i18n.onboardNewReseller"></h3>
                        <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Configure business identity, username prefix, billing terms, and portal credentials') }}</p>
                    </div>
                </div>
                <button type="button" @click="closeModal()" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer shrink-0">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            {{-- Modal Form Body --}}
            <div class="p-2.5 sm:p-4 space-y-3 sm:space-y-3.5 max-h-[75vh] sm:max-h-[70vh] overflow-y-auto text-xs">
                
                {{-- Plan Quota Notification Banner --}}
                @if($isQuotaReached)
                    <div class="p-2.5 sm:p-3 bg-rose-50 border border-rose-200 rounded-md flex items-start gap-2.5 text-rose-800 text-xs" x-show="!modal.isEdit">
                        <i class="fas fa-triangle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                        <div>
                            <strong class="font-semibold block">{{ __('Plan Reseller Quota Limit Reached (:used/:limit)', ['used' => $totalResellers, 'limit' => $resellerQuota]) }}</strong>
                            <span class="text-[11px] text-rose-600">{!! __('Your ISP subscription plan (:plan) allows up to :limit resellers. To add more resellers, please upgrade your subscription plan.', ['plan' => '<strong>' . e($plan->name ?? __('Standard')) . '</strong>', 'limit' => $resellerQuota]) !!}</span>
                        </div>
                    </div>
                @else
                    <div class="p-2.5 bg-purple-50/60 border border-purple-100 rounded-md flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 text-xs" x-show="!modal.isEdit">
                        <div class="flex items-center gap-1.5 text-purple-800">
                            <i class="fas fa-layer-group text-purple-600 shrink-0"></i>
                            <span><strong>{{ __('Plan Quota') }}:</strong> {{ __(':used of :limit resellers used (:plan)', ['used' => $totalResellers, 'limit' => $resellerQuota > 0 ? $resellerQuota : __('Unlimited'), 'plan' => $plan->name ?? __('Current Plan')]) }}</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-purple-700 bg-white px-2 py-0.5 rounded border border-purple-200 self-start sm:self-auto shrink-0">
                            {{ __(':count remaining', ['count' => $quotaRemaining]) }}
                        </span>
                    </div>
                @endif

                {{-- SECTION 1: Business Identity & Contact Info --}}
                <div class="p-2.5 sm:p-3 bg-slate-50 rounded-md border border-slate-200/80 space-y-2.5">
                    <span class="text-[11px] font-semibold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-building text-cyan-600"></i>
                        <span>{{ __('1. Business Identity & Contact') }}</span>
                    </span>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Company Name --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Company / Reseller Name') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   x-model="modal.form.name" 
                                   placeholder="{{ __('e.g. SpeedNet Chittagong') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        {{-- Reseller Code --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Reseller Code') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   x-model="modal.form.code" 
                                   placeholder="{{ __('e.g. RES-101') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {{-- Username Prefix --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Username Prefix (PPPoE)') }}
                            </label>
                            <input type="text" 
                                   x-model="modal.form.prefix" 
                                   placeholder="{{ __('e.g. spd') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-purple-700 focus:border-cyan-500 outline-hidden transition font-normal" />
                            <span class="text-[9.5px] text-slate-400 mt-0.5 block">{{ __('Format: prefix_* (e.g. spd_user1)') }}</span>
                        </div>

                        {{-- Contact Person --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Contact Person') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   x-model="modal.form.contact_person" 
                                   placeholder="{{ __('e.g. Md. Rafiqul Islam') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        {{-- Mobile Number --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Mobile Number') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   x-model="modal.form.mobile" 
                                   placeholder="{{ __('e.g. 01819000000') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Email --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Email Address') }}</label>
                            <input type="email" 
                                   name="reseller_email_nobrowser_fill"
                                   autocomplete="off"
                                   x-model="modal.form.email" 
                                   placeholder="partner@speednet.com" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        {{-- Address --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Territory / Office Address') }}</label>
                            <input type="text" 
                                   x-model="modal.form.address" 
                                   placeholder="{{ __('e.g. Agrabad C/A, Chattogram') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>
                    </div>
                </div>

                {{-- SECTION 2: Billing Model & Financial Terms --}}
                <div class="p-2.5 sm:p-3 bg-slate-50 rounded-md border border-slate-200/80 space-y-2.5">
                    <span class="text-[11px] font-semibold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-wallet text-cyan-600"></i>
                        <span>{{ __('2. Billing Model & Financials') }}</span>
                    </span>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                        {{-- Billing Type --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Billing Model') }} <span class="text-rose-500">*</span>
                            </label>
                            <select x-model="modal.form.billing_type" 
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal">
                                <option value="PREPAID_WALLET">{{ __('Prepaid Wallet') }}</option>
                                <option value="POSTPAID_MONTHLY">{{ __('Postpaid Monthly') }}</option>
                                <option value="BANDWIDTH_WHOLESALE">{{ __('Bandwidth Wholesale') }}</option>
                            </select>
                        </div>

                        {{-- Commission Rate % --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Commission Rate (%)') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" 
                                   step="0.1" min="0" max="100" 
                                   x-model="modal.form.commission_rate" 
                                   placeholder="30.0" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                            <label class="mt-1.5 inline-flex items-center gap-1.5 cursor-pointer select-none">
                                <input type="checkbox" x-model="modal.form.exclude_vat_from_commission" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                <span class="text-[11px] font-medium text-slate-600">{{ __('Exclude VAT on Commission') }}</span>
                            </label>
                        </div>

                        {{-- Initial Balance (only for new) --}}
                        <div x-show="!modal.isEdit">
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Initial Wallet') }} (<span x-text="currencySymbol"></span>)
                            </label>
                            <input type="number" 
                                   step="0.01" 
                                   x-model="modal.form.wallet_balance" 
                                   placeholder="0.00" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        {{-- Credit Limit --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Credit Limit') }} (<span x-text="currencySymbol"></span>)
                            </label>
                            <input type="number" 
                                   step="0.01" min="0" 
                                   x-model="modal.form.credit_limit" 
                                   placeholder="0.00" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>
                    </div>
                </div>

                {{-- SECTION 3: Software / Panel Subscription --}}
                <div class="p-2.5 sm:p-3 bg-slate-50 rounded-md border border-slate-200/80 space-y-2.5">
                    <span class="text-[11px] font-semibold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-laptop-code text-cyan-600"></i>
                        <span>{{ __('3. Software Subscription & Status') }}</span>
                    </span>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {{-- Monthly Charge --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Monthly Panel Fee') }} (<span x-text="currencySymbol"></span>)
                            </label>
                            <input type="number" 
                                   step="0.01" min="0" 
                                   x-model="modal.form.monthly_panel_charge" 
                                   placeholder="{{ __('e.g. 500.00') }}" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Per SMS Selling Price') }} (<span x-text="currencySymbol"></span>)</label>
                            <input type="number" step="0.0001" min="0" x-model.number="modal.form.sms_charge" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('SMS per Customer') }}</label>
                            <input type="number" step="1" min="0" x-model.number="modal.form.sms_per_customer" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Service Charge') }} (<span x-text="currencySymbol"></span>)</label>
                            <input type="number" step="0.01" min="0" x-model.number="modal.form.service_charge" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition" />
                        </div>

                        {{-- Panel Expiry Date --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Panel Expiry Date') }}</label>
                            <input type="date" 
                                   x-model="modal.form.panel_expiry_date" 
                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        </div>

                        {{-- Status --}}
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Account Status') }} <span class="text-rose-500">*</span>
                            </label>
                            <select x-model="modal.form.status" 
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal">
                                <option value="active">{{ __('Active (Operational)') }}</option>
                                <option value="inactive">{{ __('Inactive') }}</option>
                                <option value="suspended">{{ __('Suspended (Blocked)') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- SECTION 4: Portal Login Credentials (New only) --}}
                <div x-show="!modal.isEdit" class="p-2.5 sm:p-3 bg-cyan-50/50 rounded-md border border-cyan-100 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-cyan-900 flex items-center gap-1.5">
                            <i class="fas fa-shield-halved text-cyan-600"></i>
                            <span>{{ __('4. Reseller Admin Portal Access') }}</span>
                        </span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" x-model="modal.form.create_portal_user" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-xs text-slate-700 font-semibold">{{ __('Create Portal Login') }}</span>
                        </label>
                    </div>

                    <div x-show="modal.form.create_portal_user" class="pt-1">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Initial Portal Password') }}</label>
                        <input type="password" 
                               name="reseller_pwd_nobrowser_fill"
                               autocomplete="new-password"
                               x-model="modal.form.portal_password" 
                               placeholder="{{ __('At least 12 characters') }}"
                               class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden transition font-normal" />
                        <span class="text-[10px] text-slate-500 mt-0.5 block">{{ __('Login email will be the reseller contact email provided above.') }}</span>
                    </div>
                </div>

                {{-- SECTION 5: Notes / Agreement --}}
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes / Contract Details') }}</label>
                    <textarea rows="2" 
                              x-model="modal.form.notes" 
                              placeholder="{{ __('Contract agreement terms, territory coverage, special discount notes...') }}" 
                              class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 outline-hidden transition font-normal"></textarea>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-2">
                <button type="button" 
                        @click="closeModal()" 
                        class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="saveReseller()" 
                        :disabled="modal.saving || (!modal.isEdit && {{ $isQuotaReached ? 'true' : 'false' }})"
                        class="h-[34px] bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-check text-[10px]" :class="{ 'fa-spin fa-spinner': modal.saving }"></i>
                    <span x-text="modal.saving ? i18n.saving : (modal.isEdit ? i18n.saveChanges : i18n.onboardReseller)"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- 7. Production-Grade Natural Modal: Quick Wallet Recharge Modal --}}
    <div x-show="rechargeModal.open" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.away="closeRechargeModal()" 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden">
            
            {{-- Soft Natural Header --}}
            <div class="px-2.5 py-2 sm:px-4 sm:py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs shrink-0">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-bold text-slate-800 truncate">{{ __('Quick Wallet Recharge') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-mono font-normal truncate" x-text="rechargeModal.resellerName"></p>
                    </div>
                </div>
                <button type="button" @click="closeRechargeModal()" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer shrink-0">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <div class="p-2.5 sm:p-4 space-y-3 text-xs">
                {{-- Current Balance Display --}}
                <div class="p-2.5 bg-emerald-50/50 rounded-lg border border-emerald-100 flex items-center justify-between">
                    <div>
                        <span class="text-[9.5px] text-emerald-800 uppercase font-semibold block tracking-wider">{{ __('Available Balance') }}</span>
                        <span class="text-sm font-extrabold text-emerald-700 font-mono block leading-none mt-0.5">
                            <span x-text="currencySymbol"></span>&nbsp;<span x-text="rechargeModal.currentBalance"></span>
                        </span>
                    </div>
                    <div class="w-6 h-6 rounded-md bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs">
                        <i class="fas fa-vault"></i>
                    </div>
                </div>

                {{-- Transaction Type Toggle --}}
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Transaction Type') }} <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" 
                                @click="rechargeModal.form.type = 'credit'"
                                :class="rechargeModal.form.type === 'credit' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-1.5 px-3 rounded-lg border text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer">
                            <i class="fas fa-circle-plus text-[10px]"></i>
                            <span>{{ __('Add (Credit)') }}</span>
                        </button>
                        <button type="button" 
                                @click="rechargeModal.form.type = 'debit'"
                                :class="rechargeModal.form.type === 'debit' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-1.5 px-3 rounded-lg border text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer">
                            <i class="fas fa-circle-minus text-[10px]"></i>
                            <span>{{ __('Deduct (Debit)') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Amount --}}
                <div>
                    <label class="block text-[11px] font-semibold text-slate-800 mb-1">
                        {{ __('Amount') }} (<span x-text="currencySymbol"></span>) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 font-mono font-bold text-xs" x-text="currencySymbol"></span>
                        <input type="number" 
                               step="0.01" min="1" 
                               x-model="rechargeModal.form.amount" 
                               placeholder="{{ __('e.g. 5000.00') }}" 
                               class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-900 text-xs font-mono font-bold focus:bg-white focus:border-cyan-500 outline-hidden transition font-normal" />
                    </div>
                </div>

                {{-- Reference / Note --}}
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Reference / Note') }}</label>
                    <input type="text" 
                           x-model="rechargeModal.form.notes" 
                           placeholder="{{ __('e.g. Bank deposit / bKash TxnID #987654') }}" 
                           class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 outline-hidden transition font-normal" />
                </div>
            </div>

            <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-2">
                <button type="button" 
                        @click="closeRechargeModal()" 
                        class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="submitRecharge()" 
                        :disabled="rechargeModal.saving"
                        class="h-[34px] bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                    <i class="fas fa-check text-[10px]" :class="{ 'fa-spin fa-spinner': rechargeModal.saving }"></i>
                    <span x-text="rechargeModal.saving ? i18n.processing : i18n.submitTransaction"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- 7. Reseller VAT Policy Settings Modal --}}
    <div x-show="vatModal.open"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-2xs p-3"
         style="display: none;">
        <div @click.away="vatModal.open = false"
             class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-violet-50 text-violet-600 border border-violet-200 flex items-center justify-center text-xs">
                        <i class="fas fa-percent"></i>
                    </span>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ __('Reseller VAT Deduction Settings') }}</h3>
                </div>
                <button type="button" @click="vatModal.open = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <label class="flex items-center justify-between gap-3 p-2.5 rounded-lg border border-slate-200 bg-slate-50/60 cursor-pointer">
                    <div>
                        <span class="font-semibold text-slate-800 block">{{ __('Enable VAT Exclusion Policy') }}</span>
                        <span class="text-[11px] text-slate-500">{{ __('Master switch for deducting VAT before reseller commission.') }}</span>
                    </div>
                    <input type="checkbox" x-model="vatModal.form.reseller_vat_exclusion_enabled" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                </label>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('VAT Rate (%)') }}</label>
                        <input type="number" step="0.01" min="0" max="50"
                               x-model="vatModal.form.reseller_vat_rate"
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Rate Threshold (> )') }}</label>
                        <input type="number" step="0.01" min="0" max="100000"
                               x-model="vatModal.form.reseller_vat_threshold"
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:border-cyan-500 outline-hidden">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Apply to Existing Resellers') }}</label>
                    <select x-model="vatModal.form.apply_to_all"
                            class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-cyan-500 outline-hidden">
                        <option value="none">{{ __('Keep individual reseller settings') }}</option>
                        <option value="enable">{{ __('Enable for all resellers') }}</option>
                        <option value="disable">{{ __('Disable for all resellers') }}</option>
                    </select>
                </div>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="vatModal.open = false"
                        class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" @click="saveVatSettings()" :disabled="vatModal.saving"
                        class="h-[34px] bg-violet-600 hover:bg-violet-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-check text-[10px]" :class="{ 'fa-spin fa-spinner': vatModal.saving }"></i>
                    <span x-text="vatModal.saving ? i18n.saving : i18n.saveChanges"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function resellerDirectoryManager() {
    return {
        currencySymbol: @js($currencySymbol ?? '৳'),
        nextCode: @js($nextCode ?? 'RES-001'),
        i18n: {
            suspendReseller: @js(__('Suspend Reseller')),
            activateReseller: @js(__('Activate Reseller')),
            editReseller: @js(__('Edit Reseller')),
            onboardNewReseller: @js(__('Onboard New Reseller')),
            saving: @js(__('Saving...')),
            saveChanges: @js(__('Save Changes')),
            onboardReseller: @js(__('Onboard Reseller')),
            processing: @js(__('Processing...')),
            submitTransaction: @js(__('Submit Transaction')),
            fillRequiredFields: @js(__('Please fill all required fields (Name, Code, Contact Person, Mobile).')),
            resellerSavedSuccess: @js(__('Reseller saved successfully!')),
            validationErrorSaving: @js(__('Validation error while saving reseller.')),
            networkErrorSaving: @js(__('Network error saving reseller.')),
            enterValidAmount: @js(__('Please enter a valid amount.')),
            walletUpdatedSuccess: @js(__('Wallet balance updated!')),
            failedUpdateWallet: @js(__('Failed to update wallet.')),
            errorAdjustingWallet: @js(__('Error adjusting wallet')),
            statusUpdated: @js(__('Status updated!')),
            failedUpdateStatus: @js(__('Failed to update status.')),
            errorTogglingStatus: @js(__('Error toggling status')),
            deleteResellerTitle: @js(__('Delete Reseller?')),
            deleteResellerConfirmHtml: @js(__('Are you sure you want to delete :name?')),
            deleteResellerWarning: @js(__('Associated reseller records and permissions will be removed.')),
            yesDeleteReseller: @js(__('Yes, Delete Reseller')),
            cancel: @js(__('Cancel')),
            deleteResellerFallback: @js(__('Are you sure you want to delete reseller :name?')),
            resellerDeleted: @js(__('Reseller deleted.')),
            failedDeleteReseller: @js(__('Failed to delete reseller.')),
            errorDeletingReseller: @js(__('Error deleting reseller'))
        },
        activeMenuRes: null,
        sendingPortalInvitation: false,
        vatModal: {
            open: false,
            saving: false,
            form: {
                reseller_vat_exclusion_enabled: @js((bool) ($tenant->reseller_vat_exclusion_enabled ?? true)),
                reseller_vat_rate: @js((float) ($tenant->reseller_vat_rate ?? 5.00)),
                reseller_vat_threshold: @js((float) ($tenant->reseller_vat_threshold ?? 500.00)),
                apply_to_all: 'none'
            }
        },
        openVatSettingsModal() {
            this.vatModal.form.apply_to_all = 'none';
            this.vatModal.open = true;
        },
        async saveVatSettings() {
            if (this.vatModal.saving) return;
            this.vatModal.saving = true;
            try {
                const res = await fetch(@js(route('tenant.resellers.vat-settings')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.vatModal.form)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.vatModal.open = false;
                    this.showToast(data.message || @js(__('VAT rule settings updated successfully.')), 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    this.showToast(data.message || this.i18n.validationErrorSaving, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.networkErrorSaving, 'error');
            } finally {
                this.vatModal.saving = false;
            }
        },
        async toggleVatFromMenu() {
            if (!this.activeMenuRes) return;
            const resObj = this.activeMenuRes;
            this.activeMenuRes = null;
            try {
                const res = await fetch(`/admin/resellers/${resObj.id}/toggle-vat`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ exclude_vat_from_commission: !resObj.exclude_vat_from_commission })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    this.showToast(data.message || this.i18n.failedUpdateStatus, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.networkErrorSaving, 'error');
            }
        },
        async sendPortalInvitation() {
            if (this.sendingPortalInvitation || !this.activeMenuRes) return;
            const reseller = this.activeMenuRes;
            this.activeMenuRes = null;
            this.sendingPortalInvitation = true;
            const retryMessage = @js(__('Invitation could not be sent. Please try again.'));
            try {
                const endpoint = @js(route('tenant.resellers.portal-invitation', ['reseller' => '__ID__']));
                const response = await fetch(endpoint.replace('__ID__', reseller.id), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                });
                const data = await response.json();
                await Swal.fire({ icon: response.ok ? 'success' : 'error', text: data.message || retryMessage });
            } catch {
                await Swal.fire({ icon: 'error', text: retryMessage });
            } finally {
                this.sendingPortalInvitation = false;
            }
        },
        menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        toast: { show: false, message: '', type: 'success' },

        modal: {
            open: false,
            isEdit: false,
            saving: false,
            form: {
                id: null,
                name: '',
                code: '',
                prefix: '',
                contact_person: '',
                mobile: '',
                email: '',
                address: '',
                billing_type: 'PREPAID_WALLET',
                wallet_balance: 0,
                credit_limit: 0,
                commission_rate: 30,
                exclude_vat_from_commission: true,
                monthly_panel_charge: 0,
                sms_charge: 0,
                sms_per_customer: 4,
                service_charge: 0,
                panel_expiry_date: '',
                status: 'active',
                notes: '',
                create_portal_user: true,
                portal_password: ''
            }
        },

        rechargeModal: {
            open: false,
            saving: false,
            resellerId: null,
            resellerName: '',
            currentBalance: '0.00',
            form: {
                type: 'credit',
                amount: '',
                notes: ''
            }
        },

        toggleMenu(res, event) {
            if (this.activeMenuRes && this.activeMenuRes.id === res.id) {
                this.activeMenuRes = null;
                return;
            }
            this.activeMenuRes = res;

            let targetEl = event.currentTarget || event.target.closest('button');
            if (!targetEl) return;

            const rect = targetEl.getBoundingClientRect();
            const dropdownHeight = 200;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        },

        rechargeFromMenu() {
            if (!this.activeMenuRes) return;
            const res = this.activeMenuRes;
            this.activeMenuRes = null;
            this.openRechargeModal(res);
        },

        editFromMenu() {
            if (!this.activeMenuRes) return;
            const res = this.activeMenuRes;
            this.activeMenuRes = null;
            window.location.href = `/admin/resellers/${res.id}/edit`;
        },

        async resetPortalLoginFromMenu() {
            if (!this.activeMenuRes) return;
            const res = this.activeMenuRes;
            this.activeMenuRes = null;

            if (typeof Swal === 'undefined') {
                alert(@js(__('Create / Reset Portal Login')));
                return;
            }

            const result = await Swal.fire({
                title: @js(__('Reset Reseller Portal Login')),
                text: res.email ? res.email : @js(__('Reseller email is missing')),
                input: 'password',
                inputPlaceholder: @js(__('At least 12 characters')),
                inputAttributes: { autocomplete: 'new-password', minlength: 12 },
                inputValidator: value => value.length < 12 ? @js(__('At least 12 characters')) : undefined,
                showCancelButton: true,
                confirmButtonText: @js(__('Create / Reset')),
                cancelButtonText: @js(__('Cancel')),
            });

            if (!result.isConfirmed) return;

            const response = await fetch(`/admin/resellers/${res.id}/portal-login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ password: result.value }),
            });
            const data = await response.json();

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: @js(__('Portal login ready')),
                    text: data.email,
                });
            } else {
                Swal.fire({ icon: 'error', title: @js(__('Login reset failed')), text: data.message || '' });
            }
        },

        toggleStatusFromMenu() {
            if (!this.activeMenuRes) return;
            const res = this.activeMenuRes;
            this.activeMenuRes = null;
            this.toggleStatus(res.id, res.status === 'active' ? 'suspended' : 'active');
        },

        deleteFromMenu() {
            if (!this.activeMenuRes) return;
            const res = this.activeMenuRes;
            this.activeMenuRes = null;
            this.deleteReseller(res.id, res.name);
        },

        escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => { this.toast.show = false; }, 3500);
        },

        openCreateModal() {
            this.modal.isEdit = false;
            this.modal.form = {
                id: null,
                name: '',
                code: this.nextCode,
                prefix: '',
                contact_person: '',
                mobile: '',
                email: '',
                address: '',
                billing_type: 'PREPAID_WALLET',
                wallet_balance: 0,
                credit_limit: 0,
                commission_rate: 30,
                exclude_vat_from_commission: true,
                monthly_panel_charge: 0,
                sms_charge: 0,
                sms_per_customer: 4,
                service_charge: 0,
                panel_expiry_date: '',
                status: 'active',
                notes: '',
                create_portal_user: true,
                portal_password: ''
            };
            this.modal.open = true;
        },

        openEditModal(res) {
            this.modal.isEdit = true;
            this.modal.form = {
                id: res.id,
                name: res.name || '',
                code: res.code || '',
                prefix: res.prefix || '',
                contact_person: res.contact_person || '',
                mobile: res.mobile || '',
                email: res.email || '',
                address: res.address || '',
                billing_type: res.billing_type || 'PREPAID_WALLET',
                wallet_balance: res.wallet_balance || 0,
                credit_limit: res.credit_limit || 0,
                commission_rate: res.commission_rate ?? 30,
                exclude_vat_from_commission: res.exclude_vat_from_commission !== undefined ? !!res.exclude_vat_from_commission : true,
                monthly_panel_charge: res.monthly_panel_charge || 0,
                sms_charge: res.sms_charge ?? 0,
                sms_per_customer: res.sms_per_customer ?? 4,
                service_charge: res.service_charge ?? 0,
                panel_expiry_date: res.panel_expiry_date ? String(res.panel_expiry_date).substring(0, 10) : '',
                status: res.status || 'active',
                notes: res.notes || '',
                create_portal_user: false,
                portal_password: ''
            };
            this.modal.open = true;
        },

        closeModal() {
            this.modal.open = false;
        },

        openRechargeModal(res) {
            this.rechargeModal.resellerId = res.id;
            this.rechargeModal.resellerName = res.name + ' (' + res.code + ')';
            this.rechargeModal.currentBalance = parseFloat(res.wallet_balance || 0).toFixed(2);
            this.rechargeModal.form = {
                type: 'credit',
                amount: '',
                notes: ''
            };
            this.rechargeModal.open = true;
        },

        closeRechargeModal() {
            this.rechargeModal.open = false;
        },

        async saveReseller() {
            if (!this.modal.form.name || !this.modal.form.code || !this.modal.form.contact_person || !this.modal.form.mobile) {
                this.showToast(this.i18n.fillRequiredFields, 'error');
                return;
            }

            this.modal.saving = true;
            const url = this.modal.isEdit 
                ? `/admin/resellers/${this.modal.form.id}`
                : `/admin/resellers`;
            const method = this.modal.isEdit ? 'PUT' : 'POST';

            try {
                const res = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.modal.form)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || this.i18n.resellerSavedSuccess, 'success');
                    this.closeModal();
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.validationErrorSaving, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkErrorSaving, 'error');
            } finally {
                this.modal.saving = false;
            }
        },

        async submitRecharge() {
            if (!this.rechargeModal.form.amount || parseFloat(this.rechargeModal.form.amount) <= 0) {
                this.showToast(this.i18n.enterValidAmount, 'error');
                return;
            }
            this.rechargeModal.saving = true;
            try {
                const res = await fetch(`/admin/resellers/${this.rechargeModal.resellerId}/adjust-wallet`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.rechargeModal.form)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || this.i18n.walletUpdatedSuccess, 'success');
                    this.closeRechargeModal();
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.failedUpdateWallet, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.errorAdjustingWallet, 'error');
            } finally {
                this.rechargeModal.saving = false;
            }
        },

        async toggleStatus(id, newStatus) {
            try {
                const res = await fetch(`/admin/resellers/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ status: newStatus })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || this.i18n.statusUpdated, 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    this.showToast(data.message || this.i18n.failedUpdateStatus, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.errorTogglingStatus, 'error');
            }
        },

        deleteReseller(id, name) {
            if (typeof Swal !== 'undefined') {
                const safeNameHtml = `<strong class="text-slate-900 font-semibold">${this.escapeHtml(name)}</strong>`;
                const confirmText = this.escapeHtml(this.i18n.deleteResellerConfirmHtml).replace(':name', safeNameHtml);
                Swal.fire({
                    title: this.i18n.deleteResellerTitle,
                    html: `<div class="text-xs text-slate-600 mt-1">${confirmText}<br><span class="text-[11px] text-rose-500 mt-1 block">${this.escapeHtml(this.i18n.deleteResellerWarning)}</span></div>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: `<i class="far fa-trash-alt mr-1"></i> ${this.escapeHtml(this.i18n.yesDeleteReseller)}`,
                    cancelButtonText: this.i18n.cancel,
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl shadow-xl border border-slate-200 p-5',
                        confirmButton: 'px-4 py-2 rounded-xl text-xs font-semibold shadow-xs',
                        cancelButton: 'px-4 py-2 rounded-xl text-xs font-semibold'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.executeDelete(id);
                    }
                });
            } else if (confirm(this.i18n.deleteResellerFallback.replace(':name', name))) {
                this.executeDelete(id);
            }
        },

        async executeDelete(id) {
            try {
                const res = await fetch(`/admin/resellers/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || this.i18n.resellerDeleted, 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    this.showToast(data.message || this.i18n.failedDeleteReseller, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.errorDeletingReseller, 'error');
            }
        }
    };
}
</script>
@endpush
