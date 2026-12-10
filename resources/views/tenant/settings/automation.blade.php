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
    <div class="bg-white p-1.5 rounded-lg border border-slate-200 shadow-2xs flex items-center gap-1.5 overflow-x-auto">
        <button type="button"
                @click="activeTab = 'rules'"
                class="px-3.5 py-2 text-xs font-semibold rounded-md transition cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'rules' ? 'bg-cyan-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'">
            <i class="fas fa-sliders text-xs"></i>
            <span>{{ __('Automation Rules') }}</span>
        </button>
        <button type="button"
                @click="activeTab = 'logs'"
                class="px-3.5 py-2 text-xs font-semibold rounded-md transition cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'logs' ? 'bg-cyan-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'">
            <i class="fas fa-clock-rotate-left text-xs"></i>
            <span>{{ __('Execution Logs') }}</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold"
                  :class="activeTab === 'logs' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $logs->total() }}</span>
        </button>
    </div>

    {{-- TAB 1: AUTOMATION RULES FORM --}}
    <div x-show="activeTab === 'rules'" x-cloak class="space-y-3">
        <form id="automationForm" action="{{ route('tenant.settings.automation.update') }}" method="POST" class="bg-white rounded-md border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ cutAction: '{{ old('auto_cut_action', $settings->auto_cut_action ?: 'change_profile') }}' }">
            @csrf
            <div class="px-3 py-2.5 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2">
                    <i class="fas fa-sliders text-cyan-600 text-xs"></i>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('Automation Rules & Schedules') }}</h3>
                </div>
                <button type="submit" class="h-[32px] px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-save text-[11px]"></i>
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table w-full text-xs">
                    <thead>
                        <tr>
                            <th class="text-center w-10 no-sort">#</th>
                            <th class="text-center">{{ __('Task') }}</th>
                            <th class="text-center no-sort">{{ __('Status') }}</th>
                            <th class="text-center no-sort">{{ __('Day / Days') }}</th>
                            <th class="text-center no-sort">{{ __('Run Time') }}</th>
                            <th class="text-center no-sort">{{ __('Options') }}</th>
                            <th class="text-center no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- 1. Auto Billing --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">1</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Auto Billing (Monthly)') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                    <input type="checkbox" name="auto_billing_enabled" value="1" {{ old('auto_billing_enabled', $settings->auto_billing_enabled) ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-8 h-4.5 bg-slate-200 peer-checked:bg-cyan-600 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-3.5 after:h-3.5 after:bg-white after:rounded-full after:transition-all peer-checked:after:translate-x-3.5"></div>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" min="1" max="28" name="billing_generation_day" value="{{ old('billing_generation_day', $settings->billing_generation_day ?: 1) }}" class="h-[30px] w-16 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="billing_generation_time" value="{{ old('billing_generation_time', $settings->billing_generation_time ?: '00:05') }}" required class="h-[30px] w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono">
                            </td>
                            <td class="text-left whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="auto_send_bill_sms" value="1" {{ old('auto_send_bill_sms', $settings->auto_send_bill_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                                    <span class="text-[11px] text-slate-700">{{ __('Send Bill SMS') }}</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="runAutomationJob('billing')" class="h-[28px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-md text-[11px] font-semibold border border-cyan-200 transition cursor-pointer">{{ __('Run Now') }}</button>
                            </td>
                        </tr>

                        {{-- 2. Auto-Cut --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">2</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Auto-Cut (Suspension)') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                    <input type="checkbox" name="auto_cut_enabled" value="1" {{ old('auto_cut_enabled', $settings->auto_cut_enabled) ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-8 h-4.5 bg-slate-200 peer-checked:bg-rose-600 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-3.5 after:h-3.5 after:bg-white after:rounded-full after:transition-all peer-checked:after:translate-x-3.5"></div>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" min="0" max="30" name="grace_period_days" value="{{ old('grace_period_days', $settings->grace_period_days) }}" required title="{{ __('Grace Days') }}" class="h-[30px] w-16 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="auto_cut_time" value="{{ old('auto_cut_time', $settings->auto_cut_time) }}" required class="h-[30px] w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono">
                            </td>
                            <td class="text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <select name="auto_cut_action" x-model="cutAction" class="h-[30px] bg-slate-50 border border-slate-200 rounded-md text-[11px] px-2">
                                        <option value="change_profile" {{ old('auto_cut_action', $settings->auto_cut_action) === 'change_profile' ? 'selected' : '' }}>{{ __('Expire Profile') }}</option>
                                        <option value="disable_secret" {{ old('auto_cut_action', $settings->auto_cut_action) === 'disable_secret' ? 'selected' : '' }}>{{ __('Disable Secret') }}</option>
                                        <option value="radius_pool" {{ old('auto_cut_action', $settings->auto_cut_action) === 'radius_pool' ? 'selected' : '' }}>{{ __('RADIUS Pool') }}</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" name="min_due_threshold" value="{{ old('min_due_threshold', $settings->min_due_threshold) }}" required title="{{ __('Min Due') }}" class="h-[30px] w-20 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-right">
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="auto_send_cut_sms" value="1" {{ old('auto_send_cut_sms', $settings->auto_send_cut_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                                        <span class="text-[11px] text-slate-700">{{ __('SMS') }}</span>
                                    </label>
                                    <input type="hidden" name="expire_profile_name" value="{{ old('expire_profile_name', $settings->expire_profile_name) }}">
                                    <input type="hidden" name="expire_rate_limit" value="{{ old('expire_rate_limit', $settings->expire_rate_limit ?? '64k/64k') }}">
                                    <input type="hidden" name="expire_ip_pool" value="{{ old('expire_ip_pool', $settings->expire_ip_pool) }}">
                                    <input type="hidden" name="expire_address_list" value="{{ old('expire_address_list', $settings->expire_address_list ?? 'expired_users') }}">
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="runAutomationJob('autocut')" class="h-[28px] px-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-md text-[11px] font-semibold border border-rose-200 transition cursor-pointer">{{ __('Run Now') }}</button>
                            </td>
                        </tr>

                        {{-- 3. Auto Reconnect --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">3</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Auto Reconnect') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                    <input type="checkbox" name="auto_reconnect_enabled" value="1" {{ old('auto_reconnect_enabled', $settings->auto_reconnect_enabled) ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-8 h-4.5 bg-slate-200 peer-checked:bg-emerald-600 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-3.5 after:h-3.5 after:bg-white after:rounded-full after:transition-all peer-checked:after:translate-x-3.5"></div>
                                </label>
                            </td>
                            <td class="text-center text-slate-400 font-mono">—</td>
                            <td class="text-center text-slate-500 text-[11px]">{{ __('Instant') }}</td>
                            <td class="text-left whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="auto_send_restore_sms" value="1" {{ old('auto_send_restore_sms', $settings->auto_send_restore_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                                    <span class="text-[11px] text-slate-700">{{ __('Send Restore SMS') }}</span>
                                </label>
                            </td>
                            <td class="text-center text-slate-400">—</td>
                        </tr>

                        {{-- 4. Expiry SMS Reminders --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">4</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Expiry SMS Reminders') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                    <input type="checkbox" name="expiry_reminders_enabled" value="1" {{ old('expiry_reminders_enabled', $settings->expiry_reminders_enabled) ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-8 h-4.5 bg-slate-200 peer-checked:bg-amber-500 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-3.5 after:h-3.5 after:bg-white after:rounded-full after:transition-all peer-checked:after:translate-x-3.5"></div>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" min="1" max="10" name="reminder_1_days_before" value="{{ old('reminder_1_days_before', $settings->reminder_1_days_before ?: 2) }}" required class="h-[30px] w-16 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-center">
                                <input type="hidden" name="reminder_2_days_before" value="{{ $settings->reminder_2_days_before ?: 0 }}">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="reminder_dispatch_time" value="{{ old('reminder_dispatch_time', $settings->reminder_dispatch_time ?: '09:00') }}" required class="h-[30px] w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono">
                            </td>
                            <td class="text-left text-[11px] text-slate-500 whitespace-nowrap">{{ __('Days before due date') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="runAutomationJob('reminders')" class="h-[28px] px-2.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-md text-[11px] font-semibold border border-amber-200 transition cursor-pointer">{{ __('Run Now') }}</button>
                            </td>
                        </tr>

                        {{-- 5. Reseller Panel Invoices --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">5</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Reseller Panel Invoices') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                    <input type="checkbox" name="reseller_invoices_enabled" value="1" {{ old('reseller_invoices_enabled', $settings->reseller_invoices_enabled ?? true) ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-8 h-4.5 bg-slate-200 peer-checked:bg-cyan-600 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-3.5 after:h-3.5 after:bg-white after:rounded-full after:transition-all peer-checked:after:translate-x-3.5"></div>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" min="1" max="28" name="reseller_invoice_day" value="{{ old('reseller_invoice_day', $settings->reseller_invoice_day ?? 1) }}" required class="h-[30px] w-16 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="reseller_invoice_time" value="{{ old('reseller_invoice_time', $settings->reseller_invoice_time ?? '00:15') }}" required class="h-[30px] w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono">
                            </td>
                            <td class="text-left text-[11px] text-slate-500 whitespace-nowrap">{{ __('Active resellers (> 0)') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="runAutomationJob('reseller_invoices')" class="h-[28px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-md text-[11px] font-semibold border border-cyan-200 transition cursor-pointer">{{ __('Run Now') }}</button>
                            </td>
                        </tr>

                        {{-- 6. Database Backup --}}
                        <tr>
                            <td class="text-center font-mono text-slate-500">6</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ __('Database Backup') }}</td>
                            <td class="text-center whitespace-nowrap">
                                <select name="backup_frequency" class="h-[30px] bg-slate-50 border border-slate-200 rounded-md text-[11px] px-2">
                                    <option value="daily" {{ old('backup_frequency', $settings->backup_frequency ?: 'daily') === 'daily' ? 'selected' : '' }}>{{ __('Daily') }}</option>
                                    <option value="weekly" {{ old('backup_frequency', $settings->backup_frequency) === 'weekly' ? 'selected' : '' }}>{{ __('Weekly') }}</option>
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" min="7" max="365" name="backup_retention_days" value="{{ old('backup_retention_days', $settings->backup_retention_days ?: 30) }}" required title="{{ __('Retention Days') }}" class="h-[30px] w-16 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="backup_time" value="{{ old('backup_time', $settings->backup_time ?: '03:00') }}" required class="h-[30px] w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 font-mono">
                            </td>
                            <td class="text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="auto_backup_email_enabled" value="1" {{ old('auto_backup_email_enabled', $settings->auto_backup_email_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                                        <span class="text-[11px] text-slate-700">{{ __('Email') }}</span>
                                    </label>
                                    <input type="email" name="backup_destination_email" value="{{ old('backup_destination_email', $settings->backup_destination_email) }}" placeholder="admin@example.com" class="h-[30px] w-40 bg-slate-50 border border-slate-200 rounded-md text-[11px] px-2">
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="runAutomationJob('backup')" class="h-[28px] px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-[11px] font-semibold border border-slate-200 transition cursor-pointer">{{ __('Run Now') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    {{-- TAB 2: ACTIVITY & CRON EXECUTION LOGS --}}
    <div x-show="activeTab === 'logs'" x-cloak class="space-y-3" x-data="{ searchQuery: '{{ addslashes($search) }}' }">
        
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
