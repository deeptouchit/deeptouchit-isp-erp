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
        <form id="automationForm" action="{{ route('tenant.settings.automation.update') }}" method="POST" class="bg-white rounded-md border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ autoBillingActive: {{ $settings->auto_billing_enabled ? 'true' : 'false' }}, autoCutActive: {{ $settings->auto_cut_enabled ? 'true' : 'false' }}, autoReconnectActive: {{ $settings->auto_reconnect_enabled ? 'true' : 'false' }}, resellerInvoicesActive: {{ ($settings->reseller_invoices_enabled ?? true) ? 'true' : 'false' }}, cutAction: '{{ old('auto_cut_action', $settings->auto_cut_action ?: 'change_profile') }}' }">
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
                                            <option value="{{ $fVal }}" {{ strtolower($task['frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="time" @if(!empty($task['time_name'])) name="{{ $task['time_name'] }}" @endif value="{{ old($task['time_name'] ?? '', $task['time_value']) }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="number" @if(!empty($task['day_of_month_name'])) name="{{ $task['day_of_month_name'] }}" @endif value="{{ old($task['day_of_month_name'] ?? '', $task['day_of_month_value']) }}" min="1" max="28" required class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <input type="number" @if(!empty($task['days_before_name'])) name="{{ $task['days_before_name'] }}" @endif value="{{ old($task['days_before_name'] ?? '', $task['days_before_value']) }}" min="0" max="365" required class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                </td>
                                <td class="text-center whitespace-nowrap" x-data="{ active: {{ !empty($task['enabled']) ? 'true' : 'false' }} }">
                                    <input type="checkbox" name="{{ $task['toggle_name'] }}" value="1" :checked="active" class="hidden">
                                    <button type="button"
                                            @click="active = !active; @if($task['key'] === 'billing') autoBillingActive = active; @elseif($task['key'] === 'autocut') autoCutActive = active; @elseif($task['key'] === 'reconnect') autoReconnectActive = active; @elseif($task['key'] === 'reseller_invoices') resellerInvoicesActive = active; @endif"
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
                <div x-show="autoBillingActive || autoReconnectActive || resellerInvoicesActive" x-cloak class="mt-3 px-3 py-2.5 bg-white border border-slate-200/80 rounded-md flex flex-wrap items-center gap-5">
                    <label x-show="autoBillingActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_send_bill_sms" value="1" {{ old('auto_send_bill_sms', $settings->auto_send_bill_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Bill SMS when invoice is generated') }}</span>
                    </label>
                    <label x-show="autoReconnectActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_send_restore_sms" value="1" {{ old('auto_send_restore_sms', $settings->auto_send_restore_sms) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Restore SMS when line is reconnected') }}</span>
                    </label>
                    <label x-show="resellerInvoicesActive" x-cloak class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="reseller_invoice_sms_enabled" value="1" checked class="rounded border-slate-300 text-purple-600">
                        <span class="text-xs text-slate-700 font-medium">{{ __('Send Reseller Invoice SMS alert') }}</span>
                    </label>
                </div>

                {{-- Remaining preserved hidden fields --}}
                <input type="hidden" name="expiry_reminders_enabled" value="{{ $settings->expiry_reminders_enabled ? 1 : 0 }}">
                <input type="hidden" name="reminder_1_days_before" value="{{ $settings->reminder_1_days_before ?: 2 }}">
                <input type="hidden" name="reminder_2_days_before" value="{{ $settings->reminder_2_days_before ?: 0 }}">
                <input type="hidden" name="reminder_dispatch_time" value="{{ $settings->reminder_dispatch_time ?: '09:00' }}">
                <input type="hidden" name="backup_destination_email" value="{{ old('backup_destination_email', $settings->backup_destination_email) }}">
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
                    <li><strong>Resellers: Monthly Billing:</strong> রিসেলারদের মাসিক প্যানেল ইনভয়েস তৈরি ও SMS অ্যালার্ট পাঠায়।</li>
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
