@extends('tenant.layouts.app')

@section('title', __('Payment Gateway Settings') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="paymentGatewayManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-pink-50 text-pink-600 border border-pink-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-credit-card"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Payment Gateways') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <button type="button" 
                    @click="activeTab === 'bkash' ? testBkashConnection() : (activeTab === 'nagad' ? testNagadConnection() : testBankQr())" 
                    class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plug text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Test API Handshake') }}</span>
            </button>
            <a href="{{ route('tenant.finance.gateway-transactions') }}" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-receipt text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('View Transactions') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Active Channels --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Channels') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">
                    {{ __(':count Gateways', ['count' => $stats['active_channels']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-toggle-on"></i>
            </div>
        </div>

        {{-- Card 2: bKash Mode --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('bKash Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-pink-600 leading-tight block truncate">
                    {{ $stats['bkash_mode'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-pink-200 bg-pink-50 text-pink-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-mobile-screen"></i>
            </div>
        </div>

        {{-- Card 3: Nagad Mode --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Nagad Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-orange-600 leading-tight block truncate">
                    {{ $stats['nagad_mode'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-orange-200 bg-orange-50 text-orange-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-mobile-screen"></i>
            </div>
        </div>

        {{-- Card 4: Total Gateway Collections --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Online Collected') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    @currency($stats['total_collected'])
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        {{-- Card 5: Successful Payments --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Successful') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-600 leading-tight block truncate">
                    {{ __(':count TXNs', ['count' => number_format($stats['successful_tx'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        {{-- Card 6: Failed / Expired --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Failed / Dropped') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block truncate">
                    {{ __(':count TXNs', ['count' => number_format($stats['failed_tx'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    {{-- 3. TABBED CONFIGURATION HUB --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        
        <!-- Segmented Tab Header -->
        <div class="flex items-center border-b border-slate-200 bg-slate-50/70 px-3 pt-2 gap-1 overflow-x-auto">
            <button type="button" 
                    @click="activeTab = 'bkash'" 
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'bkash' ? 'bg-white text-pink-700 border-pink-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#e2136e] flex-shrink-0" fill="currentColor" aria-hidden="true">
                    <path d="M3 4l9 5-3 7L3 4zm9 5l9-2-6 9-3-7zm-3 7l6 0-4 5-2-5z"/>
                </svg>
                <span>{{ __('bKash') }}</span>
                @if($bkashSettings['is_active'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button" 
                    @click="activeTab = 'nagad'" 
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'nagad' ? 'bg-white text-orange-700 border-orange-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <svg viewBox="0 0 24 24" class="w-4 h-4 flex-shrink-0" aria-hidden="true">
                    <circle cx="12" cy="13" r="7.5" fill="none" stroke="#f97316" stroke-width="3"/>
                    <path d="M11 4c2 2 4 4 2 7-1-2-3-2-2-7z" fill="#ef4444"/>
                </svg>
                <span>{{ __('Nagad') }}</span>
                @if($nagadSettings['is_active'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button"
                    @click="activeTab = 'rocket'"
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'rocket' ? 'bg-white text-purple-700 border-purple-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#8b21aa] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 2L11 13"/>
                    <path d="M22 2L15 22l-4-9-9-4 20-7z"/>
                </svg>
                <span>{{ __('Rocket') }}</span>
                @if($rocketSettings['is_active'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button"
                    @click="activeTab = 'card'"
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'card' ? 'bg-white text-indigo-700 border-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <svg viewBox="0 0 24 24" class="w-4 h-4 text-indigo-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <line x1="2" y1="10" x2="22" y2="10"/>
                </svg>
                <span>{{ __('Card') }}</span>
                @if($cardSettings['is_active'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button"
                    @click="activeTab = 'bank_qr'" 
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'bank_qr' ? 'bg-white text-teal-700 border-teal-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <i class="fas fa-qrcode text-teal-600 text-xs"></i>
                <span>{{ __('Bangla QR & Bank Info') }}</span>
                @if($bankQrSettings['is_active'])
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button" 
                    @click="activeTab = 'logs'" 
                    class="h-[36px] px-4 text-xs font-bold rounded-t-lg transition flex items-center gap-2 border-t-2 cursor-pointer whitespace-nowrap"
                    :class="activeTab === 'logs' ? 'bg-white text-blue-700 border-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 border-transparent'">
                <i class="fas fa-list-check text-blue-600 text-xs"></i>
                <span>{{ __('Gateway Logs & Webhooks (:count)', ['count' => $logs->total()]) }}</span>
            </button>
        </div>

        <div class="p-4 sm:p-5">
            
            {{-- TAB 1: bKash Merchant API Configuration --}}
            <div x-show="activeTab === 'bkash'" class="space-y-4 max-w-4xl">
                <form action="{{ route('tenant.settings.payment-gateways.bkash') }}" method="POST">
                    @csrf
                    
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-pink-50/50 border border-pink-100 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-pink-600 text-white flex items-center justify-center text-lg shadow-xs flex-shrink-0">
                                <i class="fas fa-mobile-screen"></i>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-pink-950">{{ __('bKash Tokenized Checkout API') }}</h3>
                                <p class="text-[11px] text-pink-800">{{ __('Automated 1-click customer invoice payment and reseller wallet recharge via bKash PGW') }}</p>
                            </div>
                        </div>

                        <!-- Active Toggle -->
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-pink-200 transition">
                                <input type="checkbox" name="is_active" value="1" {{ $bkashSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-pink-600 focus:ring-pink-500 cursor-pointer">
                                <span class="text-xs font-bold text-slate-800">{{ $bkashSettings['is_active'] ? __('Enabled') : __('Disabled') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Environment Mode Selector -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 mb-4">
                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('Environment Mode *') }}</label>
                        <div class="grid grid-cols-2 gap-2 sm:w-80">
                            <label class="h-[34px] flex items-center gap-2 px-3 rounded-lg border cursor-pointer transition {{ $bkashSettings['mode'] === 'sandbox' ? 'bg-white border-pink-500 ring-1 ring-pink-400 font-bold text-pink-900' : 'bg-white border-slate-200 text-slate-700' }}">
                                <input type="radio" name="mode" value="sandbox" {{ $bkashSettings['mode'] === 'sandbox' ? 'checked' : '' }} class="text-pink-600 focus:ring-pink-500 cursor-pointer">
                                <span class="text-xs">{{ __('Sandbox (Testing)') }}</span>
                            </label>
                            <label class="h-[34px] flex items-center gap-2 px-3 rounded-lg border cursor-pointer transition {{ $bkashSettings['mode'] === 'live' ? 'bg-white border-emerald-500 ring-1 ring-emerald-400 font-bold text-emerald-900' : 'bg-white border-slate-200 text-slate-700' }}">
                                <input type="radio" name="mode" value="live" {{ $bkashSettings['mode'] === 'live' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                <span class="text-xs">{{ __('Live (Production)') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- API Credentials Grid (Strict Uniform h-[34px]) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        
                        <!-- App Key -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('App Key *') }}</label>
                            <input type="text" 
                                   name="app_key" 
                                   value="{{ $bkashSettings['app_key'] }}" 
                                   placeholder="{{ __('e.g. 4fxxxxxxxxxxxxxxxxxxxxxx') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                        </div>

                        <!-- App Secret -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('App Secret *') }}</label>
                            <div class="relative">
                                <input :type="showBkashSecret ? 'text' : 'password'" 
                                       name="app_secret" 
                                       value="{{ $bkashSettings['app_secret'] }}" 
                                       placeholder="••••••••••••••••••••••••" 
                                       class="h-[34px] w-full pl-3 pr-8 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                                <button type="button" @click="showBkashSecret = !showBkashSecret" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i class="fas" :class="showBkashSecret ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Username -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Username *') }}</label>
                            <input type="text" 
                                   name="username" 
                                   value="{{ $bkashSettings['username'] }}" 
                                   placeholder="{{ __('e.g. sandboxTestUser') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                        </div>

                        <!-- Password -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Password *') }}</label>
                            <div class="relative">
                                <input :type="showBkashPass ? 'text' : 'password'" 
                                       name="password" 
                                       value="{{ $bkashSettings['password'] }}" 
                                       placeholder="••••••••••••••••" 
                                       class="h-[34px] w-full pl-3 pr-8 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                                <button type="button" @click="showBkashPass = !showBkashPass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i class="fas" :class="showBkashPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Merchant Phone / Number -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Merchant Account / Till Number') }}</label>
                            <input type="text" 
                                   name="merchant_number" 
                                   value="{{ $bkashSettings['merchant_number'] }}" 
                                   placeholder="{{ __('e.g. 01819000000') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                        </div>

                        <!-- Transaction Fee Percentage -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" 
                                   step="0.01" 
                                   name="fee_value" 
                                   value="{{ $bkashSettings['fee_value'] }}" 
                                   placeholder="1.50" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-pink-500 shadow-2xs">
                        </div>

                    </div>

                    <!-- Integration URLs / Webhook Box -->
                    <div class="mt-4 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">{{ __('bKash Webhook & Callback Endpoint URLs') }}</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <div class="p-2 rounded bg-white border border-slate-200 flex items-center justify-between">
                                <div class="min-w-0 pr-2">
                                    <span class="text-[9.5px] text-slate-400 block uppercase font-bold">{{ __('IPN / Webhook URL') }}</span>
                                    <span class="font-mono text-[10.5px] text-slate-800 truncate block">{{ url('/api/payment/webhook/bkash') }}</span>
                                </div>
                                <button type="button" @click="copyText('{{ url('/api/payment/webhook/bkash') }}', i18n.webhookUrl)" class="h-[28px] px-2.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold border border-slate-300 transition cursor-pointer">
                                    {{ __('Copy') }}
                                </button>
                            </div>

                            <div class="p-2 rounded bg-white border border-slate-200 flex items-center justify-between">
                                <div class="min-w-0 pr-2">
                                    <span class="text-[9.5px] text-slate-400 block uppercase font-bold">{{ __('Callback Return URL') }}</span>
                                    <span class="font-mono text-[10.5px] text-slate-800 truncate block">{{ url('/api/payment/callback/bkash') }}</span>
                                </div>
                                <button type="button" @click="copyText('{{ url('/api/payment/callback/bkash') }}', i18n.callbackUrl)" class="h-[28px] px-2.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold border border-slate-300 transition cursor-pointer">
                                    {{ __('Copy') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Form Action Buttons -->
                    <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between">
                        <button type="button" 
                                @click="testBkashConnection()" 
                                :disabled="isTestingBkash"
                                class="h-[34px] py-0 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg border border-slate-300 transition flex items-center gap-1.5 cursor-pointer">
                            <template x-if="isTestingBkash">
                                <i class="fas fa-spinner fa-spin text-xs"></i>
                            </template>
                            <template x-if="!isTestingBkash">
                                <i class="fas fa-bolt text-pink-600 text-xs"></i>
                            </template>
                            <span>{{ __('Test Live Token Grant') }}</span>
                        </button>

                        <button type="submit" class="h-[34px] py-0 px-5 bg-pink-600 hover:bg-pink-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save bKash Settings') }}</span>
                        </button>
                    </div>

                </form>
            </div>

            {{-- TAB 2: Nagad Merchant API Configuration --}}
            <div x-show="activeTab === 'nagad'" class="space-y-4 max-w-4xl">
                <form action="{{ route('tenant.settings.payment-gateways.nagad') }}" method="POST">
                    @csrf
                    
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-orange-50/50 border border-orange-100 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-orange-600 text-white flex items-center justify-center text-lg shadow-xs flex-shrink-0">
                                <i class="fas fa-mobile-screen"></i>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-orange-950">{{ __('Nagad Direct Payment Gateway') }}</h3>
                                <p class="text-[11px] text-orange-800">{{ __('Secure automated merchant clearance via Nagad Public/Private RSA signature exchange') }}</p>
                            </div>
                        </div>

                        <!-- Active Toggle -->
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-orange-200 transition">
                                <input type="checkbox" name="is_active" value="1" {{ $nagadSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500 cursor-pointer">
                                <span class="text-xs font-bold text-slate-800">{{ $nagadSettings['is_active'] ? __('Enabled') : __('Disabled') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Environment Mode Selector -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 mb-4">
                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('Environment Mode *') }}</label>
                        <div class="grid grid-cols-2 gap-2 sm:w-80">
                            <label class="h-[34px] flex items-center gap-2 px-3 rounded-lg border cursor-pointer transition {{ $nagadSettings['mode'] === 'sandbox' ? 'bg-white border-orange-500 ring-1 ring-orange-400 font-bold text-orange-900' : 'bg-white border-slate-200 text-slate-700' }}">
                                <input type="radio" name="mode" value="sandbox" {{ $nagadSettings['mode'] === 'sandbox' ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 cursor-pointer">
                                <span class="text-xs">{{ __('Sandbox (Testing)') }}</span>
                            </label>
                            <label class="h-[34px] flex items-center gap-2 px-3 rounded-lg border cursor-pointer transition {{ $nagadSettings['mode'] === 'live' ? 'bg-white border-emerald-500 ring-1 ring-emerald-400 font-bold text-emerald-900' : 'bg-white border-slate-200 text-slate-700' }}">
                                <input type="radio" name="mode" value="live" {{ $nagadSettings['mode'] === 'live' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                <span class="text-xs">{{ __('Live (Production)') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Credentials (Strict Uniform h-[34px]) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Merchant ID *') }}</label>
                            <input type="text" 
                                   name="merchant_id" 
                                   value="{{ $nagadSettings['merchant_id'] }}" 
                                   placeholder="{{ __('e.g. 68xxxxxxxxxxxxx') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-orange-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Merchant Phone / A/C') }}</label>
                            <input type="text" 
                                   name="merchant_phone" 
                                   value="{{ $nagadSettings['merchant_phone'] }}" 
                                   placeholder="{{ __('e.g. 01711000000') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-orange-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Public & Private Keys -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Nagad PGW Public Key') }}</label>
                            <textarea name="public_key" 
                                      rows="5" 
                                      placeholder="-----BEGIN PUBLIC KEY-----&#10;MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA...&#10;-----END PUBLIC KEY-----" 
                                      class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 font-mono text-[10.5px] text-slate-800 focus:bg-white focus:outline-hidden focus:border-orange-500 shadow-2xs leading-relaxed">{{ $nagadSettings['public_key'] }}</textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Merchant Private Key') }}</label>
                            <textarea name="private_key" 
                                      rows="5" 
                                      placeholder="-----BEGIN RSA PRIVATE KEY-----&#10;MIIEowIBAAKCAQEA0wZk...&#10;-----END RSA PRIVATE KEY-----" 
                                      class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 font-mono text-[10.5px] text-slate-800 focus:bg-white focus:outline-hidden focus:border-orange-500 shadow-2xs leading-relaxed">{{ $nagadSettings['private_key'] }}</textarea>
                        </div>
                    </div>

                    <!-- Form Action Buttons -->
                    <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between">
                        <button type="button" 
                                @click="testNagadConnection()" 
                                class="h-[34px] py-0 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg border border-slate-300 transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-shield-halved text-orange-600 text-xs"></i>
                            <span>{{ __('Verify RSA Keys') }}</span>
                        </button>

                        <button type="submit" class="h-[34px] py-0 px-5 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save Nagad Settings') }}</span>
                        </button>
                    </div>

                </form>
            </div>

            {{-- TAB 2B: Rocket Merchant Configuration --}}
            <div x-show="activeTab === 'rocket'" class="space-y-4 max-w-4xl">
                <form action="{{ route('tenant.settings.payment-gateways.rocket') }}" method="POST">
                    @csrf
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-purple-50/60 border border-purple-100 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-white border border-purple-200 text-[#8b21aa] flex items-center justify-center shadow-xs flex-shrink-0">
                                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 2L11 13"/>
                                    <path d="M22 2L15 22l-4-9-9-4 20-7z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-purple-950">{{ __('Rocket (DBBL) Payment Gateway') }}</h3>
                                <p class="text-[11px] text-purple-800">{{ __('Configure DBBL Rocket merchant number, fee and customer portal visibility') }}</p>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-purple-200 transition">
                            <input type="checkbox" name="is_active" value="1" {{ $rocketSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500 cursor-pointer">
                            <span class="text-xs font-bold text-slate-800">{{ $rocketSettings['is_active'] ? __('Enabled') : __('Disabled') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Rocket Merchant Number') }}</label>
                            <input type="text" name="merchant_number" value="{{ $rocketSettings['merchant_number'] }}" placeholder="01XXXXXXXXXX"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-purple-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Merchant Name') }}</label>
                            <input type="text" name="merchant_name" value="{{ $rocketSettings['merchant_name'] }}"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-purple-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Environment Mode') }}</label>
                            <select name="mode" class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-purple-500 focus:outline-none">
                                <option value="sandbox" @selected($rocketSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($rocketSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $rocketSettings['fee_value'] }}"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-purple-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="h-[34px] px-4 bg-purple-700 hover:bg-purple-800 text-white rounded-lg text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save Rocket Settings') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 2C: Card / SSLCommerz Configuration --}}
            <div x-show="activeTab === 'card'" class="space-y-4 max-w-4xl">
                <form action="{{ route('tenant.settings.payment-gateways.card') }}" method="POST">
                    @csrf
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-100 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-white border border-indigo-200 text-indigo-600 flex items-center justify-center shadow-xs flex-shrink-0">
                                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                                    <line x1="2" y1="10" x2="22" y2="10"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-indigo-950">{{ __('Card / SSLCommerz Gateway') }}</h3>
                                <p class="text-[11px] text-indigo-800">{{ __('Accept Visa, Mastercard & Debit/Credit cards in customer portal') }}</p>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-indigo-200 transition">
                            <input type="checkbox" name="is_active" value="1" {{ $cardSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="text-xs font-bold text-slate-800">{{ $cardSettings['is_active'] ? __('Enabled') : __('Disabled') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Store ID') }}</label>
                            <input type="text" name="store_id" value="{{ $cardSettings['store_id'] }}" placeholder="Store ID"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Store Password') }}</label>
                            <input type="password" name="store_password" value="{{ $cardSettings['store_password'] }}" placeholder="••••••••"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Environment Mode') }}</label>
                            <select name="mode" class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-indigo-500 focus:outline-none">
                                <option value="sandbox" @selected($cardSettings['mode'] === 'sandbox')>{{ __('Sandbox (Testing)') }}</option>
                                <option value="live" @selected($cardSettings['mode'] === 'live')>{{ __('Live (Production)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Gateway Fee (%)') }}</label>
                            <input type="number" step="0.01" name="fee_value" value="{{ $cardSettings['fee_value'] }}"
                                   class="w-full h-[34px] px-3 rounded-lg border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="h-[34px] px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save Card Settings') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 3: Bangla QR & Bank Info Configuration --}}
            <div x-show="activeTab === 'bank_qr'" class="space-y-4 max-w-4xl">
                <form action="{{ route('tenant.settings.payment-gateways.bank-qr') }}" method="POST">
                    @csrf
                    
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-teal-50/50 border border-teal-100 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-teal-600 text-white flex items-center justify-center text-lg shadow-xs flex-shrink-0">
                                <i class="fas fa-qrcode"></i>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-teal-950">{{ __('Interoperable Bangla QR & Official Bank Account') }}</h3>
                                <p class="text-[11px] text-teal-800">{{ __('Display official company bank transfer info and Bangla QR on invoices and reseller recharge portal') }}</p>
                            </div>
                        </div>

                        <!-- Active Toggle -->
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer bg-white px-3 py-1.5 rounded-lg border border-teal-200 transition">
                                <input type="checkbox" name="is_active" value="1" {{ $bankQrSettings['is_active'] ? 'checked' : '' }} class="w-4 h-4 rounded text-teal-600 focus:ring-teal-500 cursor-pointer">
                                <span class="text-xs font-bold text-slate-800">{{ $bankQrSettings['is_active'] ? __('Enabled') : __('Disabled') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Bank Account Details Grid (Strict Uniform h-[34px]) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Bank Name *') }}</label>
                            <input type="text" 
                                   name="bank_name" 
                                   value="{{ $bankQrSettings['bank_name'] }}" 
                                   required 
                                   placeholder="{{ __('e.g. The City Bank Ltd.') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Account Holder Name *') }}</label>
                            <input type="text" 
                                   name="account_name" 
                                   value="{{ $bankQrSettings['account_name'] }}" 
                                   required 
                                   placeholder="{{ __('e.g. SpeedNet Online') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Account Number *') }}</label>
                            <input type="text" 
                                   name="account_number" 
                                   value="{{ $bankQrSettings['account_number'] }}" 
                                   required 
                                   placeholder="{{ __('e.g. 1102983746001') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Branch Name') }}</label>
                            <input type="text" 
                                   name="branch_name" 
                                   value="{{ $bankQrSettings['branch_name'] }}" 
                                   placeholder="{{ __('e.g. Principal Branch') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Routing Number') }}</label>
                            <input type="text" 
                                   name="routing_number" 
                                   value="{{ $bankQrSettings['routing_number'] }}" 
                                   placeholder="{{ __('e.g. 225271890') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Bangla QR Merchant Number') }}</label>
                            <input type="text" 
                                   name="bangla_qr_number" 
                                   value="{{ $bankQrSettings['bangla_qr_number'] }}" 
                                   placeholder="{{ __('e.g. 01819000000') }}" 
                                   class="h-[34px] w-full px-3 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs text-slate-800 focus:bg-white focus:outline-hidden focus:border-teal-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Form Action Buttons -->
                    <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-end">
                        <button type="submit" class="h-[34px] py-0 px-5 bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save Bank & QR Settings') }}</span>
                        </button>
                    </div>

                </form>
            </div>

            {{-- TAB 4: Live Gateway Logs & Webhooks --}}
            <div x-show="activeTab === 'logs'" class="space-y-3">
                
                {{-- Search & Multi-Filter Bar --}}
                <x-owner.filter-toolbar
                    :action="route('tenant.settings.payment-gateways')"
                    :reset-url="route('tenant.settings.payment-gateways', ['tab' => 'logs'])"
                    :search-placeholder="__('Search by Txn ID, customer name, mobile...')"
                    :show-per-page="false"
                >
                    <x-slot:primary>
                        <input type="hidden" name="tab" value="logs">

                        <div class="w-full md:w-44 flex-shrink-0">
                            <select name="gateway" aria-label="{{ __('Gateway') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                                <option value="all">{{ __('All Gateways') }}</option>
                                <option value="bkash" {{ $gatewayFilter === 'bkash' ? 'selected' : '' }}>{{ __('bKash PGW') }}</option>
                                <option value="nagad" {{ $gatewayFilter === 'nagad' ? 'selected' : '' }}>{{ __('Nagad PGW') }}</option>
                                <option value="bank" {{ $gatewayFilter === 'bank' ? 'selected' : '' }}>{{ __('Bank / QR') }}</option>
                            </select>
                        </div>

                        <div class="w-full md:w-40 flex-shrink-0">
                            <select name="status" aria-label="{{ __('Status') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                                <option value="all">{{ __('All Statuses') }}</option>
                                <option value="SUCCESS" {{ $statusFilter === 'SUCCESS' ? 'selected' : '' }}>{{ __('Success') }}</option>
                                <option value="PENDING" {{ $statusFilter === 'PENDING' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                                <option value="FAILED" {{ $statusFilter === 'FAILED' ? 'selected' : '' }}>{{ __('Failed') }}</option>
                            </select>
                        </div>
                    </x-slot:primary>
                </x-owner.filter-toolbar>

                {{-- Master Compact Table (<table class="saas-table">) --}}
                <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                    <div class="m-[3px] overflow-x-auto">
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th class="w-10 text-center font-semibold">#</th>
                                    <th class="w-36 text-center font-semibold">{{ __('Transaction #') }}</th>
                                    <th class="w-28 text-center font-semibold">{{ __('Gateway') }}</th>
                                    <th class="text-center font-semibold">{{ __('Customer / Reference') }}</th>
                                    <th class="w-32 text-center font-semibold">{{ __('Amount') }}</th>
                                    <th class="w-28 text-center font-semibold">{{ __('Status') }}</th>
                                    <th class="w-36 text-center font-semibold">{{ __('Date & Time') }}</th>
                                    <th class="w-16 text-center no-sort font-semibold">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $idx => $log)
                                    <tr>
                                        <td class="text-center font-mono text-slate-500">
                                            {{ ($logs->currentPage() - 1) * $logs->perPage() + $idx + 1 }}
                                        </td>
                                        <td class="text-center font-mono font-bold text-cyan-700">
                                            {{ $log->transaction_id ?? $log->gateway_trx_id ?? ('TXN-' . $log->id) }}
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border {{ $log->gateway_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }} whitespace-nowrap">
                                                <span>{{ $log->gateway_badge['label'] ?? ucfirst($log->gateway) }}</span>
                                            </span>
                                        </td>
                                        <td class="text-left text-slate-800 text-xs font-medium">
                                            {{ $log->customer?->name ?? __('Online Subscriber') }}
                                        </td>
                                        <td class="text-right font-mono font-bold text-emerald-600">
                                            @currency($log->amount)
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $log->status_badge['class'] ?? 'bg-emerald-50 text-emerald-700 border-emerald-200' }} whitespace-nowrap">
                                                <span>{{ $log->status_badge['label'] ?? __($log->status) }}</span>
                                            </span>
                                        </td>
                                        <td class="text-center font-mono text-slate-600 text-xs">
                                            {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, h:i A') : '—' }}
                                        </td>
                                        <td class="text-center">
                                            <button type="button" 
                                                    @click="viewTransactionDetails({{ json_encode($log) }})"
                                                    class="h-[28px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-md text-xs font-semibold border border-cyan-200 transition inline-flex items-center justify-center gap-1 mx-auto cursor-pointer">
                                                <i class="fas fa-eye text-[10px]"></i>
                                                <span>{{ __('View') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 text-center text-slate-400 text-xs">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                                    <i class="fas fa-receipt text-base"></i>
                                                </div>
                                                <span class="text-xs font-semibold text-slate-600">{{ __('No Gateway Transactions Found') }}</span>
                                                <p class="text-[11px] text-slate-400 mt-1">{{ __('Online transactions processed via bKash, Nagad, and Bank QR will appear here.') }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($logs->hasPages())
                        <div class="p-3 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between">
                            <span class="text-xs text-slate-500 font-mono">
                                {{ __('Showing :from to :to of :total entries', ['from' => $logs->firstItem(), 'to' => $logs->lastItem(), 'total' => $logs->total()]) }}
                            </span>
                            <div>
                                {{ $logs->links() }}
                            </div>
                        </div>
                    @endif
                </div>

            </div>

        </div>

    </div>

    {{-- MODAL: VIEW TRANSACTION DETAILS --}}
    <div x-show="txDetailsModalOpen" 
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden" @click.away="txDetailsModalOpen = false">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Gateway Transaction Details') }}</h3>
                        <span class="text-[10.5px] text-slate-500 font-normal font-mono" x-text="activeTx?.transaction_id || activeTx?.gateway_trx_id"></span>
                    </div>
                </div>
                <button type="button" @click="txDetailsModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-lg border border-slate-200/80">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Transaction ID') }}</span>
                        <span class="font-mono font-bold text-slate-800 text-xs" x-text="activeTx?.transaction_id || activeTx?.gateway_trx_id || i18n.na"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Gateway Status') }}</span>
                        <span class="font-bold uppercase text-xs" :class="activeTx?.status === 'SUCCESS' ? 'text-emerald-600' : 'text-rose-600'" x-text="activeTx?.status_badge?.label || activeTx?.status"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Amount') }}</span>
                        <span class="font-mono font-bold text-emerald-600 text-sm" x-text="`${currencySymbol}${activeTx?.amount || '0.00'}`"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Gateway Method') }}</span>
                        <span class="font-bold uppercase text-slate-800 text-xs" x-text="activeTx?.gateway_badge?.label || activeTx?.gateway"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Customer / Reference') }}</label>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-slate-800 font-medium" x-text="activeTx?.customer?.name || i18n.onlineSubscriber"></div>
                </div>

                <template x-if="activeTx?.payload || activeTx?.gateway_response">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ __('Raw Gateway Payload') }}</label>
                        <pre class="p-3 bg-slate-900 text-cyan-300 rounded-lg font-mono text-[10.5px] overflow-x-auto max-h-40 leading-relaxed" x-text="formatJson(activeTx?.payload || activeTx?.gateway_response)"></pre>
                    </div>
                </template>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end">
                <button type="button" @click="txDetailsModalOpen = false" class="h-[34px] py-0 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function paymentGatewayManager() {
    return {
        activeTab: '{{ $tab }}',
        searchQuery: '{{ addslashes($search) }}',
        showBkashSecret: false,
        showBkashPass: false,
        isTestingBkash: false,
        txDetailsModalOpen: false,
        activeTx: null,
        currencySymbol: @js($currencySymbol ?? '৳'),
        i18n: {
            webhookUrl: @js(__('Webhook URL')),
            callbackUrl: @js(__('Callback URL')),
            na: @js(__('N/A')),
            onlineSubscriber: @js(__('Online Subscriber')),
            noPayload: @js(__('No Payload')),
            copiedToast: @js(__(':label copied to clipboard!')),
            copiedTitle: @js(__('Copied!')),
            copiedText: @js(__(':label copied to clipboard.')),
            copiedAlert: @js(__(':label copied: :text')),
            bankQrActiveTitle: @js(__('Bangla QR & Bank Info Active')),
            bankQrActiveText: @js(__('Official company bank deposit credentials and Bangla QR details are configured and ready for customer invoice display.')),
            bkashSuccessTitle: @js(__('bKash Handshake Successful!')),
            bkashFailedTitle: @js(__('bKash Connection Failed')),
            bkashNetworkError: @js(__('Network error while connecting to bKash API.')),
            nagadSuccessTitle: @js(__('Nagad Handshake Valid!')),
            nagadFailedTitle: @js(__('Nagad Verification Failed')),
            nagadNetworkError: @js(__('Network error while testing Nagad connection.')),
        },

        viewTransactionDetails(tx) {
            this.activeTx = tx;
            this.txDetailsModalOpen = true;
        },

        formatJson(str) {
            if (!str) return this.i18n.noPayload;
            try {
                const parsed = typeof str === 'string' ? JSON.parse(str) : str;
                return JSON.stringify(parsed, null, 2);
            } catch(e) {
                return str;
            }
        },

        copyText(text, label) {
            navigator.clipboard.writeText(text).then(() => {
                if (window.Toast) {
                    Toast.fire({
                        icon: 'success',
                        title: this.i18n.copiedToast.replace(':label', label)
                    });
                } else if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.copiedTitle,
                        text: this.i18n.copiedText.replace(':label', label),
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    alert(this.i18n.copiedAlert.replace(':label', label).replace(':text', text));
                }
            }).catch(err => {
                console.error("Copy failed", err);
            });
        },

        testBankQr() {
            Swal.fire({
                icon: 'info',
                title: this.i18n.bankQrActiveTitle,
                text: this.i18n.bankQrActiveText,
                confirmButtonColor: '#0d9488'
            });
        },

        async testBkashConnection() {
            this.isTestingBkash = true;
            try {
                const form = document.querySelector("form[action*='payment-gateways/bkash']");
                const formData = new FormData(form);
                
                const res = await fetch("{{ route('tenant.settings.payment-gateways.test.bkash') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        app_key: formData.get('app_key'),
                        app_secret: formData.get('app_secret'),
                        username: formData.get('username'),
                        password: formData.get('password'),
                        mode: formData.get('mode')
                    })
                });

                const data = await res.json();
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: this.i18n.bkashSuccessTitle,
                            text: data.message,
                            confirmButtonColor: '#ec4899',
                        });
                    } else {
                        alert(data.message);
                    }
                } else {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.bkashFailedTitle,
                            text: data.message,
                            confirmButtonColor: '#e11d48',
                        });
                    } else {
                        alert(data.message);
                    }
                }
            } catch (err) {
                console.error("bKash test error", err);
                alert(this.i18n.bkashNetworkError);
            } finally {
                this.isTestingBkash = false;
            }
        },

        async testNagadConnection() {
            try {
                const form = document.querySelector("form[action*='payment-gateways/nagad']");
                const formData = new FormData(form);
                
                const res = await fetch("{{ route('tenant.settings.payment-gateways.test.nagad') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        merchant_id: formData.get('merchant_id'),
                        public_key: formData.get('public_key'),
                        private_key: formData.get('private_key'),
                        mode: formData.get('mode')
                    })
                });

                const data = await res.json();
                if (data.success) {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: this.i18n.nagadSuccessTitle,
                            text: data.message,
                            confirmButtonColor: '#ea580c',
                        });
                    } else {
                        alert(data.message);
                    }
                } else {
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: this.i18n.nagadFailedTitle,
                            text: data.message,
                            confirmButtonColor: '#e11d48',
                        });
                    } else {
                        alert(data.message);
                    }
                }
            } catch (err) {
                console.error("Nagad test error", err);
                alert(this.i18n.nagadNetworkError);
            }
        }
    }
}
</script>
@endpush
