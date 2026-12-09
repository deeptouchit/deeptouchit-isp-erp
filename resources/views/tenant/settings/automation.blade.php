@extends('tenant.layouts.app')

@section('title', __('System Automation & Auto-Cut - :company', ['company' => $tenant->company_name ?? $tenant->name]))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="automationManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-robot"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('System Automation') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" @click="runAutomationJob('autocut')" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-rose-200 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-scissors text-rose-600 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Run Auto-Cut') }}</span>
            </button>
            <a href="{{ route('tenant.settings.automation.print') }}" target="_blank" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Print Policy') }}</span>
            </a>
            <button type="submit" form="automationForm" class="h-[32px] sm:h-[34px] px-2 sm:px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-floppy-disk text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Save Rules') }}</span>
            </button>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Auto-Cut Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto-Cut Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    {{ $stats['autocut_status'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-scissors"></i>
            </div>
        </div>

        {{-- Card 2: Due Customers --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Due Customers') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block">
                    {{ __(':count Users', ['count' => number_format($stats['overdue_at_risk'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-clock"></i>
            </div>
        </div>

        {{-- Card 3: Disconnected Lines --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Disconnected Lines') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-600 leading-tight block">
                    {{ __(':count Lines', ['count' => number_format($stats['currently_suspended'])]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-ban"></i>
            </div>
        </div>

        {{-- Card 4: Auto-Billing --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto-Billing') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block truncate">
                    {{ $stats['auto_billing'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>

        {{-- Card 5: Auto-Reconnect --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto-Reconnect') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">
                    {{ $stats['auto_reconnect'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bolt"></i>
            </div>
        </div>

        {{-- Card 6: System Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('System Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">
                    {{ $stats['cron_health'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-heart-pulse"></i>
            </div>
        </div>
    </div>

    {{-- 3. NAVIGATION TABS --}}
    <div class="flex items-center gap-1.5 border-b border-slate-200 bg-white px-3 pt-2 rounded-t-xl">
        <button type="button" 
                @click="activeTab = 'rules'"
                class="px-3.5 py-2 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5"
                :class="activeTab === 'rules' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-sliders text-xs"></i>
            <span>{{ __('1. Automation Rules') }}</span>
        </button>
        <button type="button" 
                @click="activeTab = 'logs'"
                class="px-3.5 py-2 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5"
                :class="activeTab === 'logs' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-clock-rotate-left text-xs"></i>
            <span>{{ __('2. Activity & Cron Logs') }}</span>
            <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-600">{{ $logs->total() }}</span>
        </button>
    </div>

    {{-- TAB 1: AUTOMATION RULES FORM --}}
    <div x-show="activeTab === 'rules'" class="space-y-3">
        <form id="automationForm" action="{{ route('tenant.settings.automation.update') }}" method="POST" class="space-y-3">
            @csrf

            {{-- Card 1: Auto-Cut & Subscriber Line Suspension Rules --}}
            <div x-data="{ cutAction: '{{ old('auto_cut_action', $settings->auto_cut_action) }}' }" class="bg-white p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs flex-shrink-0">
                            <i class="fas fa-scissors"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('Auto-Cut & Subscriber Line Suspension Rules') }}</h3>
                            <span class="text-[10.5px] text-slate-500 font-normal">{{ __('Automatically suspend overdue customer sessions and update MikroTik router state') }}</span>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_cut_enabled" value="1" {{ old('auto_cut_enabled', $settings->auto_cut_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 w-4 h-4 cursor-pointer">
                        <span class="text-xs font-bold text-slate-800">{{ __('Enable Auto-Cut') }}</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    {{-- Grace Period Days --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Grace Period (Days)') }} *</label>
                        <input type="number" min="0" max="30" name="grace_period_days" value="{{ old('grace_period_days', $settings->grace_period_days) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono font-bold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('0 = Cut on expiry date. 2 = Cut 2 days after expiry.') }}</span>
                    </div>

                    {{-- Minimum Due Threshold --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Minimum Due for Cut (:currency)', ['currency' => $currencySymbol ?? '৳']) }} *</label>
                        <input type="number" min="0" step="1" name="min_due_threshold" value="{{ old('min_due_threshold', $settings->min_due_threshold) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono font-bold text-rose-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Do not cut if due amount is less than this threshold.') }}</span>
                    </div>

                    {{-- Action Method --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Cut Action Method') }} *</label>
                        <select name="auto_cut_action" x-model="cutAction" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-medium cursor-pointer transition">
                            <option value="disable_secret" {{ old('auto_cut_action', $settings->auto_cut_action) === 'disable_secret' ? 'selected' : '' }}>{{ __('Disable MikroTik PPP Secret') }}</option>
                            <option value="radius_pool" {{ old('auto_cut_action', $settings->auto_cut_action) === 'radius_pool' ? 'selected' : '' }}>{{ __('Move to Expired IP Pool') }}</option>
                            <option value="change_profile" {{ old('auto_cut_action', $settings->auto_cut_action) === 'change_profile' ? 'selected' : '' }}>{{ __('Switch to Blocked Profile') }}</option>
                        </select>
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Action executed on router when customer is overdue.') }}</span>
                    </div>

                    {{-- Daily Execution Time --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Auto-Cut Run Time') }} *</label>
                        <input type="time" name="auto_cut_time" value="{{ old('auto_cut_time', $settings->auto_cut_time) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Nightly batch execution time (e.g. 02:00 AM).') }}</span>
                    </div>
                </div>

                {{-- RADIUS Expire Profile (Walled Garden / Redirect) --}}
                <div x-show="cutAction !== 'disable_secret'" x-cloak class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('RADIUS Expire Profile') }}</label>
                        <input type="text" name="expire_profile_name" value="{{ old('expire_profile_name', $settings->expire_profile_name) }}" placeholder="expired" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Group:') }} <code class="text-slate-600">{{ $settings->getExpireGroupName() }}</code></span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Expire Rate Limit') }}</label>
                        <input type="text" name="expire_rate_limit" value="{{ old('expire_rate_limit', $settings->expire_rate_limit ?? '64k/64k') }}" placeholder="64k/64k" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Mikrotik-Rate-Limit for expired sessions.') }}</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Expired IP Pool') }}</label>
                        <input type="text" name="expire_ip_pool" value="{{ old('expire_ip_pool', $settings->expire_ip_pool) }}" placeholder="expired_pool" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Framed-Pool name configured on MikroTik.') }}</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Firewall Address List') }}</label>
                        <input type="text" name="expire_address_list" value="{{ old('expire_address_list', $settings->expire_address_list ?? 'expired_users') }}" placeholder="expired_users" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Mikrotik-Address-List for payment portal redirect.') }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-2 border-t border-slate-100">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_send_cut_sms" value="1" {{ old('auto_send_cut_sms', $settings->auto_send_cut_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 cursor-pointer">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send SMS notification when line is disconnected') }}</span>
                    </label>
                </div>
            </div>

            {{-- Card 2: Recurring Invoicing & Reconnection --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                {{-- Auto Generate Invoices --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[11px] flex-shrink-0">
                                <i class="fas fa-file-invoice-dollar"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">{{ __('Auto Generate Invoices') }}</h4>
                                <span class="text-[10px] text-slate-400">{{ __("Generates bills before customer's expiry date") }}</span>
                            </div>
                        </div>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="auto_billing_enabled" value="1" {{ old('auto_billing_enabled', $settings->auto_billing_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 cursor-pointer">
                            <span class="text-xs font-bold text-slate-700">{{ __('Enable') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Generate (Days Before Expiry)') }} *</label>
                            <input type="number" min="1" max="15" name="billing_generation_day" value="{{ old('billing_generation_day', $settings->billing_generation_day ?: 3) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono font-bold text-cyan-800 transition">
                            <span class="text-[9.5px] text-slate-400 mt-1 block">{{ __("e.g. 3 Days before customer's expiry.") }}</span>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Run Time') }} *</label>
                            <input type="time" name="billing_generation_time" value="{{ old('billing_generation_time', $settings->billing_generation_time ?: '00:05') }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono transition">
                            <span class="text-[9.5px] text-slate-400 mt-1 block">{{ __('Recommended at midnight (12:05 AM).') }}</span>
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_send_bill_sms" value="1" {{ old('auto_send_bill_sms', $settings->auto_send_bill_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 cursor-pointer">
                            <span class="text-xs text-slate-600">{{ __('Send SMS when new bill is generated') }}</span>
                        </label>
                    </div>
                </div>

                {{-- Auto-Reconnect on Payment --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-[11px] flex-shrink-0">
                                <i class="fas fa-plug-circle-check"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800">{{ __('Auto-Reconnect on Payment') }}</h4>
                        </div>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="auto_reconnect_enabled" value="1" {{ old('auto_reconnect_enabled', $settings->auto_reconnect_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 cursor-pointer">
                            <span class="text-xs font-bold text-slate-700">{{ __('Enable') }}</span>
                        </label>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ __('When a disconnected customer pays their bill (via bKash, Nagad, or Counter Cash), their line is immediately re-enabled on the router and active sessions are updated.') }}
                    </p>

                    <div class="pt-2 border-t border-slate-100">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_send_restore_sms" value="1" {{ old('auto_send_restore_sms', $settings->auto_send_restore_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 cursor-pointer">
                            <span class="text-xs text-slate-700 font-medium">{{ __('Send "Payment Received & Line Reconnected" SMS') }}</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Card 3: Reminders & Automatic Backup --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                {{-- Bill Payment Reminders --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-[11px] flex-shrink-0">
                                <i class="fas fa-bell"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800">{{ __('Bill Payment Reminders') }}</h4>
                        </div>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="expiry_reminders_enabled" value="1" {{ old('expiry_reminders_enabled', $settings->expiry_reminders_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-amber-600 cursor-pointer">
                            <span class="text-xs font-bold text-slate-700">{{ __('Enable') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Reminder (Days Before Expiry)') }} *</label>
                            <input type="number" min="1" max="10" name="reminder_1_days_before" value="{{ old('reminder_1_days_before', $settings->reminder_1_days_before ?: 2) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono font-bold text-amber-800 transition">
                            <span class="text-[9.5px] text-slate-400 mt-1 block">{{ __("e.g. 2 Days before customer's expiry.") }}</span>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Send Time') }} *</label>
                            <input type="time" name="reminder_dispatch_time" value="{{ old('reminder_dispatch_time', $settings->reminder_dispatch_time ?: '09:00') }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono transition">
                            <span class="text-[9.5px] text-slate-400 mt-1 block">{{ __('Recommended in morning (09:00 AM).') }}</span>
                        </div>
                        <input type="hidden" name="reminder_2_days_before" value="{{ $settings->reminder_2_days_before ?: 0 }}">
                    </div>
                </div>

                {{-- Automatic Backup --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-[11px] flex-shrink-0">
                                <i class="fas fa-database"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800">{{ __('Automatic Database Backup') }}</h4>
                        </div>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="auto_backup_enabled" value="1" {{ old('auto_backup_enabled', $settings->auto_backup_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600 cursor-pointer">
                            <span class="text-xs font-bold text-slate-700">{{ __('Enable') }}</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Frequency') }}</label>
                            <select name="backup_frequency" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden cursor-pointer transition">
                                <option value="daily" {{ old('backup_frequency', $settings->backup_frequency) === 'daily' ? 'selected' : '' }}>{{ __('Daily') }}</option>
                                <option value="weekly" {{ old('backup_frequency', $settings->backup_frequency) === 'weekly' ? 'selected' : '' }}>{{ __('Weekly') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Backup Time') }}</label>
                            <input type="time" name="backup_time" value="{{ old('backup_time', $settings->backup_time) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono transition">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ __('Keep (Days)') }}</label>
                            <input type="number" min="7" max="365" name="backup_retention_days" value="{{ old('backup_retention_days', $settings->backup_retention_days) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-mono transition">
                        </div>
                    </div>

                    {{-- Auto Email Backup Dispatch --}}
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-envelope text-cyan-600 text-[11px]"></i>
                                <span class="text-xs font-bold text-slate-800">{{ __('Send Backup to Email') }}</span>
                            </div>
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="auto_backup_email_enabled" value="1" {{ old('auto_backup_email_enabled', $settings->auto_backup_email_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 cursor-pointer">
                                <span class="text-xs font-bold text-slate-700">{{ __('Enable') }}</span>
                            </label>
                        </div>
                        <div>
                            <input type="email" name="backup_destination_email" value="{{ old('backup_destination_email', $settings->backup_destination_email ?: ($tenant->billing_email ?: $tenant->email)) }}" placeholder="{{ __('e.g. backup@yourdomain.com') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <span class="text-[9.5px] text-slate-400 mt-1 block">{!! __('Delivered via SMTP Gateway configured on :link.', ['link' => '<a href="' . e(route('tenant.settings.profile')) . '" class="text-cyan-600 underline font-medium">' . e(__('Company Profile')) . '</a>']) !!}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Centered Submit Action Bar --}}
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
                <span class="text-xs text-slate-500">{{ __('Scheduled automation rules run automatically in the background via system cron.') }}</span>
                <button type="submit" class="h-[34px] px-5 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-floppy-disk text-xs"></i>
                    <span>{{ __('Save Rules') }}</span>
                </button>
            </div>
        </form>
    </div>

    {{-- TAB 2: ACTIVITY & CRON EXECUTION LOGS --}}
    <div x-show="activeTab === 'logs'" class="space-y-3" x-data="{ searchQuery: '{{ addslashes($search) }}' }">
        
        {{-- Search & Multi-Filter Toolbar --}}
        <x-owner.filter-toolbar
            :action="route('tenant.settings.automation')"
            :reset-url="route('tenant.settings.automation', ['tab' => 'logs'])"
            :search-placeholder="__('Search by task, trigger, or summary...')"
            :per-page="$perPage"
            :per-page-options="[15, 20, 50, 100]"
        >
            <x-slot:primary>
                <input type="hidden" name="tab" value="logs">

                <select name="status" aria-label="{{ __('Status') }}" class="h-[34px] w-full md:w-36 bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-medium cursor-pointer transition">
                    <option value="all">{{ __('All Statuses') }}</option>
                    <option value="success" {{ $status === 'success' ? 'selected' : '' }}>{{ __('Success') }}</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>{{ __('Failed') }}</option>
                </select>

                <select name="trigger" aria-label="{{ __('Trigger') }}" class="h-[34px] w-full md:w-36 bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-medium cursor-pointer transition">
                    <option value="all">{{ __('All Triggers') }}</option>
                    <option value="cron_scheduler" {{ ($trigger ?? '') === 'cron_scheduler' ? 'selected' : '' }}>{{ __('System Cron') }}</option>
                    <option value="manual_admin" {{ ($trigger ?? '') === 'manual_admin' ? 'selected' : '' }}>{{ __('Manual Admin') }}</option>
                </select>
            </x-slot:primary>
        </x-owner.filter-toolbar>

        <div class="bg-white p-2.5 rounded-md border border-slate-200/90 shadow-2xs flex items-center justify-end gap-2">
            <a href="{{ route('tenant.settings.automation.export') }}" class="h-[32px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs py-0 px-3 rounded-lg border border-slate-200/80 transition flex items-center justify-center gap-1.5 cursor-pointer" title="{{ __('Export CSV') }}">
                <i class="fas fa-file-csv text-emerald-600 text-xs"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            <button type="button" @click="clearAllLogs()" class="h-[32px] bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs py-0 px-3 rounded-lg border border-rose-200 transition flex items-center justify-center gap-1.5 cursor-pointer" title="{{ __('Clear All Logs') }}">
                <i class="fas fa-trash-can text-rose-600 text-xs"></i>
                <span>{{ __('Clear All Logs') }}</span>
            </button>
        </div>

        {{-- Master Compact Table (<table class="saas-table"> - AGENTS.md Rule 2.D) --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center font-semibold">#</th>
                            <th class="text-center font-semibold">{{ __('Task Name') }}</th>
                            <th class="text-center font-semibold">{{ __('Trigger') }}</th>
                            <th class="text-center font-semibold">{{ __('Duration') }}</th>
                            <th class="text-center font-semibold">{{ __('Result Summary') }}</th>
                            <th class="text-center font-semibold">{{ __('Status') }}</th>
                            <th class="text-center font-semibold">{{ __('Date & Time') }}</th>
                            <th class="w-16 text-center font-semibold no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $idx => $l)
                            <tr>
                                {{-- 1. Index --}}
                                <td class="text-center text-slate-400 font-mono text-xs">{{ $logs->firstItem() + $idx }}</td>
                                
                                {{-- 2. Task Name (text-left) --}}
                                <td class="text-left font-semibold text-slate-800">
                                    {{ $l->task_name }}
                                </td>

                                {{-- 3. Trigger Type (text-center badge) --}}
                                <td class="text-center">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold font-mono border {{ $l->triggered_by === 'manual_admin' ? 'border-purple-200 bg-purple-50 text-purple-700' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                                        {{ $l->triggered_by === 'manual_admin' ? __('Manual') : __('System Cron') }}
                                    </span>
                                </td>

                                {{-- 4. Duration (text-right font-mono) --}}
                                <td class="text-right font-mono text-xs text-slate-700">
                                    {{ __(':ms ms', ['ms' => number_format($l->duration_ms)]) }}
                                </td>

                                {{-- 5. Result Summary (text-left truncate) --}}
                                <td class="text-left text-slate-700 text-xs truncate max-w-xs" title="{{ $l->output_summary }}">
                                    {{ $l->output_summary }}
                                </td>

                                {{-- 6. Status (text-center badge) --}}
                                <td class="text-center">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border {{ $l->status === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                                        <i class="fas {{ $l->status === 'success' ? 'fa-check text-[9px]' : 'fa-xmark text-[9px]' }}"></i>
                                        <span>{{ $l->status === 'success' ? __('Success') : ($l->status === 'failed' ? __('Failed') : ucfirst($l->status)) }}</span>
                                    </span>
                                </td>

                                {{-- 7. Executed At (text-center font-mono) --}}
                                <td class="text-center font-mono text-slate-500 text-[11px]">
                                    {{ $l->created_at ? $l->created_at->translatedFormat('d-M-Y h:i A') : __('N/A') }}
                                </td>

                                {{-- 8. Action (text-center) --}}
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" 
                                                @click="viewLogDetails({{ json_encode($l) }})" 
                                                class="w-6 h-6 rounded-md hover:bg-cyan-50 text-slate-400 hover:text-cyan-600 transition inline-flex items-center justify-center cursor-pointer" 
                                                title="{{ __('View Log Details') }}">
                                            <i class="fas fa-eye text-xs"></i>
                                        </button>
                                        <button type="button" 
                                                @click="deleteSingleLog({{ $l->id }}, @js($l->task_name))" 
                                                class="w-6 h-6 rounded-md hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition inline-flex items-center justify-center cursor-pointer" 
                                                title="{{ __('Delete Log') }}">
                                            <i class="fas fa-trash-can text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8 text-slate-400">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-sm">
                                            <i class="fas fa-clock-rotate-left"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">{{ __('No Automation Logs Recorded') }}</p>
                                        <p class="text-[11px] text-slate-400 leading-tight">{{ __('Automation activity and scheduled cron telemetry will appear here once executed.') }}</p>
                                        <button type="button" @click="runAutomationJob('autocut')" class="mt-2 h-[30px] px-3 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-lg text-xs font-semibold border border-cyan-200 transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-play text-[10px]"></i>
                                            <span>{{ __('Run Auto-Cut Now') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="p-2.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span class="text-xs text-slate-500 font-medium">
                        {{ __('Showing :from to :to of :total execution logs', ['from' => $logs->firstItem(), 'to' => $logs->lastItem(), 'total' => $logs->total()]) }}
                    </span>
                    <div>
                        {{ $logs->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- 4. VIEW LOG DETAILS NATURAL MODAL (AGENTS.md Rule 3) --}}
    <template x-if="selectedLog !== null">
        <div class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
             @keydown.escape.window="selectedLog = null"
             x-cloak>
            <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden transform transition-all"
                 @click.away="selectedLog = null">
                
                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100 bg-slate-50/60">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                            <i class="fas fa-file-waveform"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider" x-text="selectedLog.task_name"></h3>
                    </div>
                    <button type="button" @click="selectedLog = null" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center transition cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200/80">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Trigger Source') }}</span>
                            <span class="font-semibold text-slate-800" x-text="selectedLog.triggered_by === 'manual_admin' ? i18n.manualAdmin : i18n.automatedCron"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Execution Status') }}</span>
                            <span class="font-bold uppercase font-mono" :class="selectedLog.status === 'success' ? 'text-emerald-600' : 'text-rose-600'" x-text="selectedLog.status === 'success' ? i18n.statusSuccess : (selectedLog.status === 'failed' ? i18n.statusFailed : selectedLog.status)"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Duration') }}</span>
                            <span class="font-mono text-slate-800" x-text="i18n.msFormat.replace(':ms', selectedLog.duration_ms)"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">{{ __('Executed At') }}</span>
                            <span class="font-mono text-slate-800" x-text="selectedLog.created_at"></span>
                        </div>
                    </div>

                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">{{ __('Output Summary & Result') }}</span>
                        <div class="p-2.5 bg-slate-900 text-slate-100 rounded-lg font-mono text-[11px] leading-relaxed break-words" x-text="selectedLog.output_summary"></div>
                    </div>

                    <template x-if="selectedLog.metrics && Object.keys(selectedLog.metrics).length > 0">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">{{ __('Telemetry Metrics') }}</span>
                            <pre class="p-2.5 bg-slate-50 border border-slate-200 text-slate-800 rounded-lg font-mono text-[10.5px] max-h-36 overflow-y-auto" x-text="JSON.stringify(selectedLog.metrics, null, 2)"></pre>
                        </div>
                    </template>
                </div>

                {{-- Modal Footer --}}
                <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end">
                    <button type="button" @click="selectedLog = null" class="h-[34px] px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg border border-slate-200/80 transition cursor-pointer">
                        {{ __('Close') }}
                    </button>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection

@push('scripts')
<script>
    function automationManager() {
        return {
            activeTab: @js($tab),
            activeMenu: null,
            menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
            selectedLog: null,
            i18n: {
                manualAdmin: @js(__('Manual (Admin User)')),
                automatedCron: @js(__('Automated System Cron')),
                statusSuccess: @js(__('Success')),
                statusFailed: @js(__('Failed')),
                msFormat: @js(__(':ms ms')),
            },

            viewLogDetails(log) {
                this.selectedLog = log;
            },

            runAutomationJob(task) {
                Swal.fire({
                    title: @js(__('Run Auto-Cut Execution?')),
                    text: @js(__('This will evaluate overdue customer subscriptions and enforce router disconnection rules immediately.')),
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: @js(__('Yes, Execute Now')),
                    cancelButtonText: @js(__('Cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: @js(__('Executing Auto-Cut...')),
                            text: @js(__('Please wait while subscriptions are being checked.')),
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        fetch(`/admin/settings/automation/run/${task}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            Swal.fire({
                                icon: 'success',
                                title: @js(__('Execution Completed')),
                                text: data.message,
                                confirmButtonColor: '#0891b2'
                            }).then(() => {
                                window.location.reload();
                            });
                        })
                        .catch(() => {
                            Swal.fire({
                                icon: 'error',
                                title: @js(__('Error')),
                                text: @js(__('Failed to run automation task.')),
                                confirmButtonColor: '#0891b2'
                            });
                        });
                    }
                });
            },

            clearAllLogs() {
                Swal.fire({
                    title: @js(__('Clear All Activity Logs?')),
                    text: @js(__('Are you sure you want to delete all automation logs? This audit trail cannot be undone.')),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: @js(__('Yes, Clear All')),
                    cancelButtonText: @js(__('Cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('{{ route("tenant.settings.automation.logs.clear") }}', {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            Swal.fire({
                                icon: 'success',
                                title: @js(__('Logs Cleared')),
                                text: data.message,
                                confirmButtonColor: '#0891b2'
                            }).then(() => {
                                window.location.reload();
                            });
                        });
                    }
                });
            },

            deleteSingleLog(id, taskName) {
                Swal.fire({
                    title: @js(__('Delete Log Entry?')),
                    text: @js(__("Are you sure you want to delete the log for ':task'?")).replace(':task', taskName),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: @js(__('Yes, Delete')),
                    cancelButtonText: @js(__('Cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/admin/settings/automation/logs/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            Swal.fire({
                                icon: 'success',
                                title: @js(__('Deleted')),
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        });
                    }
                });
            }
        };
    }
</script>
@endpush
