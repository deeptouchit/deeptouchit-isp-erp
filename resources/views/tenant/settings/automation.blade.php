@extends('tenant.layouts.app')

@section('title', __('System Automation'))

@section('content')
<div class="space-y-3" x-data="automationManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. TOP HEADER BAR --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-robot"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('System Automation') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" @click="$dispatch('open-automation-manual')" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-cyan-200 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-book-open text-cyan-600 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('User Manual') }}</span>
            </button>
            <button type="button" @click="runAutomationJob('autocut')" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-rose-200 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-scissors text-rose-600 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Run Auto-Cut') }}</span>
            </button>
            <a href="{{ route('tenant.settings.automation.print') }}" target="_blank" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Print Policy') }}</span>
            </a>
            <button type="submit" form="automationForm" x-bind:disabled="saving" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 disabled:cursor-wait text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-save text-[11px] sm:text-xs"></i>
                <span class="truncate" x-text="saving ? @js(__('Saving...')) : @js(__('Save Rules'))">{{ __('Save Rules') }}</span>
            </button>
        </div>
    </div>

    {{-- 2. KPI STRIP --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto-Cut Status') }}</span>
                <span class="text-[12px] font-bold text-slate-800 leading-tight block truncate">{{ $stats['autocut_status'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-scissors"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Due Customers') }}</span>
                <span class="text-[12px] font-bold font-mono text-amber-600 leading-tight block">{{ number_format($stats['overdue_at_risk']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-user-clock"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Suspended') }}</span>
                <span class="text-[12px] font-bold font-mono text-rose-600 leading-tight block">{{ number_format($stats['currently_suspended']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-ban"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto Billing') }}</span>
                <span class="text-[12px] font-bold text-cyan-700 leading-tight block truncate">{{ $stats['auto_billing'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auto Reconnect') }}</span>
                <span class="text-[12px] font-bold text-emerald-700 leading-tight block truncate">{{ $stats['auto_reconnect'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-plug-circle-check"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Cron Health') }}</span>
                <span class="text-[12px] font-bold text-slate-700 leading-tight block truncate">{{ $stats['cron_health'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0"><i class="fas fa-heartbeat"></i></div>
        </div>
    </div>

        <form id="automationForm" action="{{ route('tenant.settings.automation.update') }}" method="POST" novalidate @submit="saving = true" class="bg-white rounded-md border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ autoBillingActive: {{ $settings->auto_billing_enabled ? 'true' : 'false' }}, autoCutActive: {{ $settings->auto_cut_enabled ? 'true' : 'false' }}, autoReconnectActive: {{ $settings->auto_reconnect_enabled ? 'true' : 'false' }}, resellerInvoicesActive: {{ ($settings->reseller_invoices_enabled ?? true) ? 'true' : 'false' }}, resellerWholesaleActive: {{ ($settings->wholesale_billing_enabled ?? true) ? 'true' : 'false' }}, cutAction: '{{ old('auto_cut_action', $settings->auto_cut_action ?: 'change_profile') }}' }">
            @csrf
            @if($errors->any())
                <div class="m-3 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] text-rose-700" role="alert">
                    <div class="font-semibold">{{ __('Please correct the highlighted settings.') }}</div>
                    <ul class="mt-1 list-disc pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table w-full text-xs">
                    <thead>
                        <tr>
                            <th class="text-center w-10 no-sort">#</th>
                            <th class="text-center">{{ __('AUTOMATION TASK') }}</th>
                            <th class="text-center no-sort">{{ __('FREQUENCY') }}</th>
                            <th class="text-center no-sort">{{ __('RUN / SUSPEND TIME') }}</th>
                            <th class="text-center no-sort">{{ __('DAY OF MONTH') }}</th>
                            <th class="text-center no-sort">{{ __('DAYS BEFORE') }}</th>
                            <th class="text-center no-sort">{{ __('STATUS') }}</th>
                            <th class="text-center no-sort">{{ __('ACTION') }}</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs">
                        @foreach($automationTasks as $idx => $task)
                            <tr>
                                <td class="text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full {{ $task['dot_color'] }}"></span>
                                        <span>{{ $task['name'] }}</span>
                                    </span>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <select @if(!empty($task['frequency_name'])) name="{{ $task['frequency_name'] }}" @endif class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                        @foreach([
                                            'instant' => __('Instant'),
                                            'every_1m' => __('Every 1m'),
                                            'every_2m' => __('Every 2m'),
                                            'every_5m' => __('Every 5m'),
                                            'every_10m' => __('Every 10m'),
                                            'every_15m' => __('Every 15m'),
                                            'every_30m' => __('Every 30m'),
                                            'hourly' => __('Hourly'),
                                            'daily' => __('Daily'),
                                            'twice_daily' => __('Twice Daily'),
                                            'weekly' => __('Weekly'),
                                            'monthly' => __('Monthly'),
                                            'disabled' => __('Disabled'),
                                        ] as $fVal => $fLbl)
                                            <option value="{{ $fVal }}" {{ strtolower($task['frequency'] ?? '') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="time" @if(!empty($task['time_name'])) name="{{ $task['time_name'] }}" @endif value="{{ old($task['time_name'] ?? '', $task['time_value']) }}" @disabled(empty($task['time_name'])) class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="number" @if(!empty($task['day_of_month_name'])) name="{{ $task['day_of_month_name'] }}" @endif value="{{ old($task['day_of_month_name'] ?? '', $task['day_of_month_value']) }}" @if(!empty($task['day_of_month_name'])) min="1" max="28" required @else disabled @endif class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="number" @if(!empty($task['days_before_name'])) name="{{ $task['days_before_name'] }}" @endif value="{{ old($task['days_before_name'] ?? '', $task['days_before_value']) }}" @if(!empty($task['days_before_name'])) min="0" max="365" required @else disabled @endif class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                                </td>
                                <td class="text-center whitespace-nowrap" x-data="{ active: {{ !empty($task['enabled']) ? 'true' : 'false' }} }">
                                    <input type="checkbox" name="{{ $task['toggle_name'] }}" value="1" :checked="active" class="hidden">
                                    <button type="button"
                                            @click="active = !active; @if($task['key'] === 'billing') autoBillingActive = active; @elseif($task['key'] === 'autocut') autoCutActive = active; @elseif($task['key'] === 'reconnect') autoReconnectActive = active; @elseif($task['key'] === 'reseller_invoices') resellerInvoicesActive = active; @elseif($task['key'] === 'reseller_wholesale') resellerWholesaleActive = active; @endif"
                                            :class="active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
                                            class="inline-flex items-center justify-center gap-1.5 w-20 h-[28px] px-2 rounded-md text-[10.5px] font-semibold border transition cursor-pointer">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="active ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                        <span x-text="active ? '{{ __('Active') }}' : '{{ __('Inactive') }}'"></span>
                                    </button>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    @if(!empty($task['run_task']))
                                        <button type="button"
                                                @click="runAutomationJob('{{ $task['run_task'] }}')"
                                                aria-label="Row Actions"
                                                title="{{ __('Run Now') }}"
                                                class="w-7 h-7 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 inline-flex items-center justify-center text-xs transition cursor-pointer">
                                            <i class="fas fa-ellipsis-vertical"></i>
                                        </button>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Expire Pool & Auto-Cut Details (Visible when Customers: Auto Disconnect is Active) --}}
                <div x-show="autoCutActive" x-cloak class="mt-3 p-3 bg-slate-50/80 border border-slate-200/80 rounded-md space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/70 pb-2">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-shield-halved text-rose-600 text-xs"></i>
                            <span class="text-xs font-bold text-slate-800">{{ __('Expire Pool & Auto-Disconnect Settings') }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono text-slate-600">
                            {{ __('Group:') }} {{ $settings->getExpireGroupName() }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Cut Action') }}</label>
                            <select name="auto_cut_action" x-model="cutAction" class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-2.5 text-slate-800">
                                <option value="change_profile" {{ old('auto_cut_action', $settings->auto_cut_action) === 'change_profile' ? 'selected' : '' }}>{{ __('Expire Profile') }}</option>
                                <option value="disable_secret" {{ old('auto_cut_action', $settings->auto_cut_action) === 'disable_secret' ? 'selected' : '' }}>{{ __('Disable Secret') }}</option>
                                <option value="radius_pool" {{ old('auto_cut_action', $settings->auto_cut_action) === 'radius_pool' ? 'selected' : '' }}>{{ __('RADIUS Pool') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Min Due') }}</label>
                            <input type="number" step="0.01" min="0" name="min_due_threshold" value="{{ old('min_due_threshold', $settings->min_due_threshold ?? 0) }}" required class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-3 font-mono text-slate-800">
                        </div>
                        <div x-show="cutAction !== 'disable_secret'" x-cloak>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Profile Name') }}</label>
                            <input type="text" name="expire_profile_name" value="{{ old('expire_profile_name', $settings->expire_profile_name) }}" placeholder="expired" class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-3 font-mono text-slate-800">
                        </div>
                        <div x-show="cutAction !== 'disable_secret'" x-cloak>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Rate Limit') }}</label>
                            <input type="text" name="expire_rate_limit" value="{{ old('expire_rate_limit', $settings->expire_rate_limit ?? '64k/64k') }}" placeholder="64k/64k" class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-3 font-mono text-slate-800">
                        </div>
                        <div x-show="cutAction !== 'disable_secret'" x-cloak>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Expired IP Pool') }}</label>
                            <input type="text" name="expire_ip_pool" value="{{ old('expire_ip_pool', $settings->expire_ip_pool) }}" placeholder="expired_pool" class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-3 font-mono text-slate-800">
                        </div>
                        <div x-show="cutAction !== 'disable_secret'" x-cloak>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">{{ __('Address List') }}</label>
                            <input type="text" name="expire_address_list" value="{{ old('expire_address_list', $settings->expire_address_list ?? 'expired_users') }}" placeholder="expired_users" class="h-[34px] w-full bg-white border border-slate-200 rounded-md text-xs px-3 font-mono text-slate-800">
                        </div>
                    </div>
                    <div class="flex items-center pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_send_cut_sms" value="1" {{ old('auto_send_cut_sms', $settings->auto_send_cut_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                            <span class="text-xs text-slate-700 font-medium">{{ __('Send SMS notification when line is disconnected') }}</span>
                        </label>
                    </div>
                </div>

                {{-- Notification & SMS Options (Visible only when respective tasks are Active) --}}
                <div x-show="autoBillingActive || autoReconnectActive || resellerInvoicesActive || resellerWholesaleActive" x-cloak class="mt-3 px-3 py-2.5 bg-white border border-slate-200/80 rounded-md flex flex-wrap items-center gap-5">
                    <label x-show="autoBillingActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_send_bill_sms" value="1" {{ old('auto_send_bill_sms', $settings->auto_send_bill_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Bill SMS when invoice is generated') }}</span>
                    </label>
                    <label x-show="autoReconnectActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_send_restore_sms" value="1" {{ old('auto_send_restore_sms', $settings->auto_send_restore_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Restore SMS when line is reconnected') }}</span>
                    </label>
                    <label x-show="resellerInvoicesActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="reseller_invoice_sms_enabled" value="1" {{ old('reseller_invoice_sms_enabled', $settings->reseller_invoice_sms_enabled ?? true) ? 'checked' : '' }} class="rounded border-slate-300 text-purple-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Reseller Invoice SMS alert') }}</span>
                    </label>
                    <label x-show="resellerWholesaleActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="wholesale_billing_sms_enabled" value="1" {{ old('wholesale_billing_sms_enabled', $settings->wholesale_billing_sms_enabled ?? true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Wholesale Billing SMS alert') }}</span>
                    </label>
                </div>

                {{-- Remaining preserved hidden fields --}}
                <input type="hidden" name="expiry_reminders_enabled" value="{{ $settings->expiry_reminders_enabled ? 1 : 0 }}">
                <input type="hidden" name="reminder_1_days_before" value="{{ $settings->reminder_1_days_before ?: 2 }}">
                <input type="hidden" name="reminder_2_days_before" value="{{ $settings->reminder_2_days_before ?: 0 }}">
                <input type="hidden" name="reminder_dispatch_time" value="{{ $settings->reminder_dispatch_time ?: '' }}">
                <input type="hidden" name="backup_destination_email" value="{{ old('backup_destination_email', $settings->backup_destination_email) }}">
            </div>
        </form>

        {{-- System-Managed Read-Only Card: NAT Log Auto-Archive --}}
        <div class="bg-white rounded-md border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-3 py-2.5 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-box-archive"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-xs font-bold text-slate-800 truncate">{{ __('NAT Log Auto-Archive') }}</h2>
                        <span class="text-[10px] text-slate-500 block truncate">{{ __('Managed by platform schedule (Read-Only)') }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tenant->ip_log_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                        {{ $tenant->ip_log_enabled ? __('Active') : __('Disabled') }}
                    </span>
                    <a href="{{ route('tenant.reports.btrc', ['tab' => 'nat_logs']) }}" class="h-[30px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 text-[11px] font-semibold inline-flex items-center gap-1 whitespace-nowrap">
                        <span>{{ __('View NAT Logs') }}</span>
                        <i class="fas fa-arrow-right text-[9px]"></i>
                    </a>
                </div>
            </div>
            <div class="p-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                <div class="px-2.5 py-2 rounded-md bg-slate-50 border border-slate-200/80">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Schedule') }}</span>
                    <span class="font-bold font-mono text-slate-800 text-[11px]">{{ __('Daily 02:15 AM') }}</span>
                </div>
                <div class="px-2.5 py-2 rounded-md bg-slate-50 border border-slate-200/80">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Hot Retention (MySQL)') }}</span>
                    <span class="font-bold font-mono text-cyan-700 text-[11px]">{{ __('2 Days') }} ({{ number_format($natLiveRows ?? 0) }})</span>
                </div>
                <div class="px-2.5 py-2 rounded-md bg-slate-50 border border-slate-200/80">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Compressed Archive') }}</span>
                    <span class="font-bold font-mono text-indigo-700 text-[11px]">{{ $natArchiveSummary['files'] ?? 0 }}d • {{ $natArchiveSummary['total_mb'] ?? 0 }} MB</span>
                </div>
                <div class="px-2.5 py-2 rounded-md bg-slate-50 border border-slate-200/80">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block">{{ __('Format') }}</span>
                    <span class="font-bold font-mono text-slate-700 text-[11px]">.csv.gz (Asia/Dhaka)</span>
                </div>
            </div>
        </div>
    </div>

{{-- Automation User Manual Modal --}}
<div x-data="{ open: false }"
     @open-automation-manual.window="open = true"
     @keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
    <div @click.outside="open = false" class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
            <div class="flex items-center gap-2">
                <i class="fas fa-book-open text-cyan-600 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800">অটোমেশন ইউজার ম্যানুয়াল (Live Server Guide)</h3>
            </div>
            <button type="button" @click="open = false" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        <div class="p-4 overflow-y-auto space-y-4 text-xs text-slate-700 leading-relaxed">
            <div class="p-3 rounded-lg bg-cyan-50/70 border border-cyan-200/80 space-y-1">
                <div class="font-bold text-cyan-900">১. লাইভ সার্ভারে অটোমেশন চালু রাখার নিয়ম (Cron Job)</div>
                <p>সার্ভারের Cron-এ প্রতি ১ মিনিটে নিচের কমান্ডটি সেট থাকতে হবে, তাহলে সব অটোমেশন নির্ধারিত সময়ে নিজে থেকেই চলবে:</p>
                <code class="block bg-white border border-cyan-200 rounded px-2.5 py-1.5 font-mono text-[11px] text-slate-800">* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1</code>
            </div>
            <div class="space-y-1.5">
                <div class="font-bold text-slate-800">২. টেবিলের কলামগুলোর কাজ</div>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>FREQUENCY:</strong> টাস্কটি কত ঘন ঘন চলবে (যেমন: <code>Daily</code>, <code>Monthly</code>, <code>Every 5m</code>)।</li>
                    <li><strong>RUN / SUSPEND TIME:</strong> প্রতিদিন বা নির্ধারিত দিনে ঠিক কোন সময়ে কাজটি শুরু হবে।</li>
                    <li><strong>DAY OF MONTH:</strong> শুধু <code>Monthly</code> টাস্কের জন্য মাসের কত তারিখে (১–২৮) চলবে।</li>
                    <li><strong>DAYS BEFORE:</strong> মেয়াদ শেষ হওয়ার কত দিন আগে বিল/SMS যাবে, অথবা Auto Disconnect-এ কত দিন Grace Period থাকবে।</li>
                    <li><strong>STATUS:</strong> <code>Active</code> থাকলে অটো চলবে, <code>Inactive</code> থাকলে বন্ধ থাকবে।</li>
                    <li><strong>ACTION (৩-ডট):</strong> ক্লিক করলে টাস্কটি তাৎক্ষণিক (<code>Run Now</code>) চালানো যাবে।</li>
                </ul>
            </div>
            <div class="space-y-1.5">
                <div class="font-bold text-slate-800">৩. প্রতিটি টাস্কের কাজ</div>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Customers: Monthly Billing:</strong> গ্রাহকের মেয়াদ শেষের <code>DAYS BEFORE</code> দিন আগে অটো বিল তৈরি ও SMS পাঠায়।</li>
                    <li><strong>Customers: Auto Disconnect:</strong> বকেয়া থাকলে ও গ্রেস দিন পার হলে লাইন কাটে; <code>Active</code> করলে নিচে Expire Pool সেটিংস দেখা যায়।</li>
                    <li><strong>Customers: Auto Reconnect:</strong> বিল পরিশোধের সাথে সাথে লাইন পুনরায় চালু করে ও SMS পাঠায়।</li>
                    <li><strong>Resellers: Panel Subscription Billing:</strong> রিসেলারদের মাসিক প্যানেল সাবস্ক্রিপশন ইনভয়েস তৈরি ও SMS অ্যালার্ট পাঠায়।</li>
                    <li><strong>Resellers: Wholesale Bandwidth Billing:</strong> রিসেলারদের মাসিক পাইকারি ব্যান্ডউইথ ইনভয়েস অটো জেনারেট করে।</li>
                    <li><strong>System: Database Backup:</strong> নির্ধারিত সময়ে ডাটাবেস ব্যাকআপ নেয় এবং <code>DAYS BEFORE</code> (Retention) অনুযায়ী সংরক্ষণ করে।</li>
                </ul>
            </div>
        </div>
        <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/70 flex justify-end">
            <button type="button" @click="open = false" class="h-[32px] px-4 bg-slate-800 hover:bg-slate-900 text-white rounded-md text-xs font-semibold cursor-pointer">বন্ধ করুন</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('automationSaving', false);
    });

    function automationManager() {
        return {
            saving: false,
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

                        fetch(@js(route('tenant.settings.automation.run', ['task' => '__TASK__'])).replace('__TASK__', encodeURIComponent(task)), {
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
                        fetch(@js(route('tenant.settings.automation.logs.delete', ['id' => '__LOG_ID__'])).replace('__LOG_ID__', encodeURIComponent(id)), {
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
