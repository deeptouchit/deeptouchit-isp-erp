@extends('owner.layouts.app')

@section('page-title', 'Automation & Queue Supervisor')

@section('content')
<div class="space-y-4" x-data="{
    copied: false,
    copyCode(text) {
        navigator.clipboard.writeText(text);
        this.copied = true;
        setTimeout(() => this.copied = false, 2500);
    }
}">
    <span class="sr-only">SaaS Automation</span>


    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Pending Jobs" :value="number_format($queueHealth['pending_jobs'])" icon="fa-layer-group" theme="blue" :meta="$queueHealth['worker_status']" />
        <x-owner.kpi-card title="Failed Jobs" :value="number_format($queueHealth['failed_jobs'])" icon="fa-triangle-exclamation" :theme="$queueHealth['failed_jobs'] > 0 ? 'rose' : 'slate'" :meta="$queueHealth['failed_jobs'] > 0 ? 'Action required' : 'All clear'" />
        <x-owner.kpi-card title="Host Scheduler" :value="$cronStatusText" icon="fa-heart-pulse" :theme="$cronStatus === 'healthy' ? 'emerald' : 'amber'" :meta="$heartbeatCarbon ? $heartbeatCarbon->diffForHumans() : 'Never'" />
        <x-owner.kpi-card title="Automation Runs" :value="number_format($totalRuns)" icon="fa-chart-line" theme="purple" :meta="$successRuns . ' Passed'" />
        <x-owner.kpi-card title="Successful Runs" :value="number_format($successRuns)" icon="fa-circle-check" theme="emerald" meta="Completed executions" />
        <x-owner.kpi-card title="Failed Runs" :value="number_format($failedRuns)" icon="fa-circle-xmark" theme="rose" meta="Requires review" />
    </div>

    <!-- Hidden Dispatch Form for Row-Level Test & Run Buttons -->
    <form id="automationDispatchForm" method="POST" class="hidden">@csrf</form>

    <!-- 0. Master Automation Schedule & Control Matrix (Directly Below KPI Cards) -->
    @php
        $weekDays = [0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'];
        $standardFreqOptions = [
            'every_1m' => 'Every 1m',
            'every_2m' => 'Every 2m',
            'every_5m' => 'Every 5m',
            'every_10m' => 'Every 10m',
            'every_15m' => 'Every 15m',
            'every_30m' => 'Every 30m',
            'hourly' => 'Hourly',
            'daily' => 'Daily',
            'twice_daily' => 'Twice Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'disabled' => 'Disabled',
        ];
    @endphp
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <form action="{{ route('owner.automation.policy.update') }}" method="POST" id="masterAutomationForm">
            @csrf
            <input type="hidden" name="policy_scope" value="all">

            <!-- Section Header -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 px-4 py-3 bg-slate-50/70 border-b border-slate-200">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fas fa-sliders"></i>
                    </div>
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900">Master Automation Schedule (Tenants, Resellers &amp; Customers)</h3>
                        <span class="text-[10.5px] text-slate-500">Timezone: <strong class="font-mono text-slate-700">{{ config('app.timezone', 'Asia/Dhaka') }}</strong> &middot; Configure all schedules in one table</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'test_tenants_engine') }}', '', '', true)" class="h-[32px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-vial text-cyan-600"></i>
                        <span>Test Tenants</span>
                    </button>
                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'test_customers_engine') }}', '', '', true)" class="h-[32px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-vial text-cyan-600"></i>
                        <span>Test Customers</span>
                    </button>
                    <a href="{{ route('owner.automation.logs') }}" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-list-check text-slate-500"></i>
                        <span>Logs</span>
                    </a>
                    <button type="submit" class="h-[32px] px-3.5 rounded-md bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] shadow-xs inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-save"></i>
                        <span>Save All Schedules</span>
                    </button>
                </div>
            </div>

            <!-- Master Schedule Table -->
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center no-sort">#</th>
                            <th class="text-center font-semibold">Automation Task</th>
                            <th class="text-center font-semibold no-sort">Frequency</th>
                            <th class="text-center font-semibold no-sort">Run / Suspend Time</th>
                            <th class="text-center font-semibold no-sort">Day / Week</th>
                            <th class="text-center font-semibold no-sort">Days / Grace</th>
                            <th class="text-center font-semibold no-sort">Status</th>
                            <th class="text-center font-semibold no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs">
                        <!-- 1. Tenants: Bill Generation -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">1</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span>Tenants: Bill Generation &amp; Wallet Renew</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_tenant_billing_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['tenant_billing_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_cron_run_hour" value="{{ $policy['cron_run_hour'] }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" name="automation_tenant_billing_day" value="{{ $policy['tenant_billing_day'] ?? 1 }}" min="1" max="28" title="Day of Month (1-28)" class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_invoice_lead_days" value="{{ $policy['invoice_lead_days'] }}" min="1" max="30" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Days Before</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_auto_wallet_renew_enabled" value="1" {{ $policy['auto_wallet_renew_enabled'] ? 'checked' : '' }} class="rounded text-blue-600">
                                    <span class="text-[11px] font-medium text-slate-700">Wallet Auto</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'test_tenants_engine') }}', '', '', true)" class="h-[26px] px-2 rounded bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 text-[10.5px] font-semibold cursor-pointer">Test</button>
                                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'invoices_only') }}', 'Generate Tenant Bills?', 'Upcoming SaaS tenant invoices will be generated now.')" class="h-[26px] px-2 rounded bg-blue-600 hover:bg-blue-700 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                                </div>
                            </td>
                        </tr>

                        <!-- 2. Tenants: Auto-Suspension -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">2</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Tenants: Service Auto-Suspension</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_tenant_suspend_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['tenant_suspend_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_tenant_suspend_time" value="{{ $policy['tenant_suspend_time'] ?? '01:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_grace_period_days" value="{{ $policy['grace_period_days'] }}" min="0" max="30" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Grace Days</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_auto_suspend_enabled" value="1" {{ $policy['auto_suspend_enabled'] ? 'checked' : '' }} class="rounded text-rose-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'suspensions_only') }}', 'Enforce Tenant Suspensions?', 'Overdue tenant accounts past grace period will be suspended.')" class="h-[26px] px-2.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                            </td>
                        </tr>

                        <!-- 3. Tenants: SMS & Reminders -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">3</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Tenants: SMS &amp; Email Reminders</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_tenant_reminder_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['tenant_reminder_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_tenant_reminder_time" value="{{ $policy['tenant_reminder_time'] ?? '09:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_tenant_reminder_days_before" value="{{ $policy['tenant_reminder_days_before'] ?? 3 }}" min="1" max="15" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Days Before</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_tenant_reminder_enabled" value="1" {{ ($policy['tenant_reminder_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-amber-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'reminders_only') }}', 'Send Tenant Reminders?', 'Pre-expiry and overdue tenant reminders will be sent now.')" class="h-[26px] px-2.5 rounded bg-amber-600 hover:bg-amber-700 text-white text-[10.5px] font-semibold cursor-pointer">Send</button>
                            </td>
                        </tr>

                        <!-- 4. Resellers: Wholesale Billing -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">4</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-purple-500"></span>Resellers: Wholesale Billing</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_wholesale_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['wholesale_frequency'] ?? 'monthly') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_wholesale_run_time" value="{{ $policy['wholesale_run_time'] ?? '00:10' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_wholesale_day_of_month" value="{{ $policy['wholesale_day_of_month'] ?? 1 }}" min="1" max="28" title="Day of Month" class="w-12 h-[30px] px-1 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <select name="automation_wholesale_day_of_week" title="Day of Week" class="h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs">
                                        @foreach($weekDays as $dIdx => $dName)
                                            <option value="{{ $dIdx }}" {{ (int) ($policy['wholesale_day_of_week'] ?? 0) === $dIdx ? 'selected' : '' }}>{{ $dName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_wholesale_enabled" value="1" {{ ($policy['wholesale_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-purple-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'wholesale_billing') }}', 'Run Reseller Wholesale Billing?', 'Monthly reseller wholesale invoices will be generated now.')" class="h-[26px] px-2.5 rounded bg-purple-600 hover:bg-purple-700 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                            </td>
                        </tr>

                        <!-- 5. Customers: Bill Generation -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">5</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-cyan-500"></span>Customers: Monthly Bill Generation</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_customer_billing_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['customer_billing_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_customer_billing_time" value="{{ $policy['customer_billing_time'] ?? '00:05' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="number" name="automation_customer_billing_day" value="{{ $policy['customer_billing_day'] ?? 1 }}" min="1" max="28" title="Day of Month (1-28)" class="w-16 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_customer_lead_days" value="{{ $policy['customer_lead_days'] ?? 3 }}" min="1" max="30" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Days Before</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_subscriber_engine_enabled" value="1" {{ ($policy['subscriber_engine_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-cyan-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'test_customers_engine') }}', '', '', true)" class="h-[26px] px-2 rounded bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 text-[10.5px] font-semibold cursor-pointer">Test</button>
                                    <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'subscriber_billing') }}', 'Generate Customer Bills?', 'Customer monthly billing generation will run now.')" class="h-[26px] px-2 rounded bg-cyan-600 hover:bg-cyan-700 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                                </div>
                            </td>
                        </tr>

                        <!-- 6. Customers: Auto-Cut Expiry -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">6</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Customers: Auto-Cut (MikroTik &amp; RADIUS)</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_customer_autocut_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['customer_autocut_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_customer_autocut_time" value="{{ $policy['customer_autocut_time'] ?? '02:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_customer_grace_days" value="{{ $policy['customer_grace_days'] ?? 0 }}" min="0" max="30" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Grace Days</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_customer_autocut_enabled" value="1" {{ ($policy['customer_autocut_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-rose-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'subscriber_autocut') }}', 'Run Customer Auto-Cut?', 'Expired subscribers will be disconnected on MikroTik & RADIUS.')" class="h-[26px] px-2.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                            </td>
                        </tr>

                        <!-- 7. Customers: Pre-Expiry SMS -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">7</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Customers: Pre-Expiry SMS Reminders</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_customer_sms_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['customer_sms_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_customer_sms_time" value="{{ $policy['customer_sms_time'] ?? '10:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" name="automation_customer_sms_days_before" value="{{ $policy['customer_sms_days_before'] ?? 3 }}" min="1" max="15" required class="w-14 h-[30px] px-1.5 rounded border border-slate-200 bg-slate-50 text-xs font-mono text-center">
                                    <span class="text-[10px] text-slate-500">Days Before</span>
                                </div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_customer_sms_enabled" value="1" {{ ($policy['customer_sms_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-amber-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'subscriber_reminders') }}', 'Send Customer SMS?', 'Pre-expiry customer SMS reminders will be sent now.')" class="h-[26px] px-2.5 rounded bg-amber-600 hover:bg-amber-700 text-white text-[10.5px] font-semibold cursor-pointer">Send</button>
                            </td>
                        </tr>

                        <!-- 8. Network: PPPoE Session Sync -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">8</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Network: MikroTik PPPoE Session Sync</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_session_sync_interval" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['session_sync_interval'] ?? 'every_2m') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_session_sync_time" value="{{ $policy['session_sync_time'] ?? '00:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center whitespace-nowrap">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="automation_network_sync_enabled" value="1" {{ ($policy['network_sync_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-emerald-600">
                                    <span class="text-[11px] font-medium text-slate-700">Active</span>
                                </label>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'network_sessions') }}', 'Sync PPPoE Sessions?', 'Active MikroTik PPPoE sessions will be synced now.')" class="h-[26px] px-2.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10.5px] font-semibold cursor-pointer">Sync</button>
                            </td>
                        </tr>

                        <!-- 9. Network: OLT & ONU Diagnostics -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">9</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500"></span>Network: OLT &amp; ONU Diagnostics</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_olt_sync_interval" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['olt_sync_interval'] ?? 'every_5m') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_olt_sync_time" value="{{ $policy['olt_sync_time'] ?? '00:01' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-500 whitespace-nowrap">Auto</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'network_olts') }}', 'Sync OLT & ONUs?', 'OLT diagnostics will run now.')" class="h-[26px] px-2.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white text-[10.5px] font-semibold cursor-pointer">Sync</button>
                            </td>
                        </tr>

                        <!-- 10. Network: ONU Auto-Link -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">10</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-700"></span>Network: ONU Auto-Link</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_onu_link_interval" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['onu_link_interval'] ?? 'every_10m') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_onu_link_time" value="{{ $policy['onu_link_time'] ?? '00:03' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-500 whitespace-nowrap">Auto</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'auto_link_onus') }}', 'Auto-Link ONUs?', 'Unlinked ONUs will be matched to customers.')" class="h-[26px] px-2.5 rounded bg-slate-700 hover:bg-slate-800 text-white text-[10.5px] font-semibold cursor-pointer">Run</button>
                            </td>
                        </tr>

                        <!-- 11. System: DB Backup Snapshot -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">11</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-500"></span>System: DB Backup Snapshot</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="backup_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['backup_frequency'] ?? 'disabled') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_backup_time" value="{{ $policy['backup_time'] ?? '03:00' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_backup_day_of_week" title="Weekly Backup Day" class="h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs">
                                    @foreach($weekDays as $dIdx => $dName)
                                        <option value="{{ $dIdx }}" {{ (int) ($policy['backup_day_of_week'] ?? 0) === $dIdx ? 'selected' : '' }}>{{ $dName }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-500 whitespace-nowrap">Auto</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'heartbeat_now') }}', '', '', true)" class="h-[26px] px-2.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[10.5px] font-semibold cursor-pointer">Ping</button>
                            </td>
                        </tr>

                        <!-- 12. System: SMS Log Prune -->
                        <tr>
                            <td class="text-center font-mono text-slate-500">12</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-400"></span>System: SMS Log Prune</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <select name="automation_sms_prune_frequency" class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-medium">
                                    @foreach($standardFreqOptions as $fVal => $fLbl)
                                        <option value="{{ $fVal }}" {{ ($policy['sms_prune_frequency'] ?? 'daily') === $fVal ? 'selected' : '' }}>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <input type="time" name="automation_sms_prune_time" value="{{ $policy['sms_prune_time'] ?? '03:30' }}" required class="w-28 h-[30px] px-2 rounded border border-slate-200 bg-slate-50 text-xs font-mono font-semibold">
                            </td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                            <td class="text-center text-slate-500 whitespace-nowrap">Auto</td>
                            <td class="text-center text-slate-400 whitespace-nowrap">—</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
    <!-- 1. Live Cron Heartbeat & Server Setup Card -->
    <div class="bg-white text-slate-800 rounded-lg p-4 sm:p-5 border border-slate-200 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg {{ $cronStatus === 'healthy' ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-rose-50 text-rose-600 border border-rose-200' }} flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fas fa-clock"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span>Server Host Cron Scheduler:</span>
                        @if($cronStatus === 'healthy')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                ACTIVE & HEALTHY
                            </span>
                        @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 font-mono">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                {{ strtoupper($cronStatusText) }}
                            </span>
                        @endif
                    </h3>
                </div>
            </div>
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <form action="{{ route('owner.automation.dispatch', 'heartbeat_now') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Ping scheduler heartbeat?', 'The current scheduler heartbeat will be checked now.')">@csrf<button type="submit" class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[10px] inline-flex items-center gap-1.5"><i class="fas fa-heartbeat text-rose-500"></i><span>Ping Heartbeat</span></button></form>
                <form action="{{ route('owner.automation.dispatch', 'full_engine') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run master engine?', 'Billing, renewal and related automation tasks will run immediately.')">@csrf<button type="submit" class="h-[32px] px-2.5 rounded-md bg-purple-600 hover:bg-purple-700 text-white font-semibold text-[10px] inline-flex items-center gap-1.5"><i class="fas fa-bolt"></i><span>Run Master Engine</span></button></form>
            </div>
        </div>

        <div class="space-y-3">
            <!-- Host Crontab Command -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-700 block">1. Server Crontab Setup Command (Runs once per minute):</label>
                <div class="flex items-center gap-2 bg-slate-50 px-2.5 py-1.5 rounded-md border border-slate-200 font-mono text-[11px] text-slate-700">
                    <input type="text" readonly value="{{ $cronSnippet }}" class="min-w-0 flex-1 h-[30px] border-0 bg-transparent p-0 text-[11px] text-emerald-700 font-mono focus:outline-none focus:ring-0" aria-label="Server crontab setup command">
                    <button type="button" 
                            @click="copyCode('{{ addslashes($cronSnippet) }}')"
                            class="h-[30px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 font-sans text-[10px] font-semibold flex items-center gap-1 transition flex-shrink-0">
                        <i class="fas" :class="copied ? 'fa-check text-emerald-600' : 'fa-copy'"></i>
                        <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                    </button>
                </div>
            </div>

            <!-- Supervisor Worker Blueprint -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-700 block">2. Supervisor Queue Worker Command:</label>
                <div class="flex items-center gap-2 bg-slate-50 px-2.5 py-1.5 rounded-md border border-slate-200 font-mono text-[11px] text-slate-700">
                    <input type="text" readonly value="{{ $supervisorSnippet }}" class="min-w-0 flex-1 h-[30px] border-0 bg-transparent p-0 text-[11px] text-blue-700 font-mono focus:outline-none focus:ring-0" aria-label="Supervisor queue worker command">
                    <button type="button" 
                            @click="copyCode('{{ addslashes($supervisorSnippet) }}')"
                            class="h-[30px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 font-sans text-[10px] font-semibold flex items-center gap-1 transition flex-shrink-0">
                        <i class="fas" :class="copied ? 'fa-check text-blue-600' : 'fa-copy'"></i>
                        <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Webhook Ingestion Endpoints (Item 20 & Item 15) -->
    <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-xs space-y-3">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fas fa-network-wired"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-xs">Payment Gateway Webhook / IPN Endpoints</h3>
            </div>
        </div>

        <div class="space-y-3 text-xs">
            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700 text-[11px] flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                        bKash Webhook / IPN URL
                    </span>
                    <button type="button" @click="copyCode('{{ route('api.webhook.bkash') }}')" class="text-[10px] text-blue-600 hover:underline">Copy URL</button>
                </div>
                <code class="text-[10.5px] text-slate-600 block font-mono break-all select-all">{{ route('api.webhook.bkash') }}</code>
            </div>

            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700 text-[11px] flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Nagad Webhook / Callback URL
                    </span>
                    <button type="button" @click="copyCode('{{ route('api.webhook.nagad') }}')" class="text-[10px] text-blue-600 hover:underline">Copy URL</button>
                </div>
                <code class="text-[10.5px] text-slate-600 block font-mono break-all select-all">{{ route('api.webhook.nagad') }}</code>
            </div>
        </div>
    </div>

    <!-- Failed Jobs Section (Item 19) -->
    @if(count($failedJobsList) > 0)
        <div class="bg-white rounded-lg border border-rose-200 shadow-xs p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-rose-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs">
                        <i class="fas fa-circle-exclamation"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-rose-900 text-xs">Failed Queue Jobs ({{ count($failedJobsList) }})</h3>
                        <p class="text-[10.5px] text-slate-500">Jobs that encountered unhandled exceptions and were captured for retry</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <form action="{{ route('owner.automation.failed-jobs.retry-all') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition flex items-center gap-1">
                            <i class="fas fa-rotate-right"></i>
                            <span>Retry All Failed</span>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.failed-jobs.flush') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Flush failed jobs?', 'All failed jobs will be permanently removed.')">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] transition flex items-center gap-1">
                            <i class="fas fa-trash-can"></i>
                            <span>Flush All</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[10.5px] uppercase font-bold tracking-wider border-b border-slate-200">
                            <th class="text-center">ID</th>
                            <th class="text-center">Job Name</th>
                            <th class="text-center">Queue</th>
                            <th class="text-center">Failed At</th>
                            <th class="text-center">Error Summary</th>
                            <th class="text-center no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                        @foreach($failedJobsList as $job)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="text-center font-bold text-slate-800">#{{ $job['id'] }}</td>
                                <td class="text-center font-bold text-slate-900 font-sans">{{ $job['name'] }}</td>
                                <td class="text-center text-slate-600">{{ $job['queue'] }}</td>
                                <td class="text-center text-slate-500 font-sans">{{ $job['failed_at'] }}</td>
                                <td class="text-left text-rose-600 max-w-xs truncate font-sans" title="{{ $job['full_exception'] }}">{{ $job['exception_summary'] }}</td>
                                <td class="text-center font-sans">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <form action="{{ route('owner.automation.failed-jobs.retry', $job['id']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[10.5px]">Retry</button>
                                        </form>
                                        <form action="{{ route('owner.automation.failed-jobs.delete', $job['id']) }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Delete failed job?', 'This failed job will be permanently removed.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100 font-bold text-[10.5px]">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif


</div>
@endsection

@push('scripts')
<script>
    function dispatchAutomationTask(url, title, text, skipConfirm = false) {
        const form = document.getElementById('automationDispatchForm');
        if (!form) return;
        form.action = url;

        if (skipConfirm) {
            form.submit();
            return;
        }

        if (typeof Swal === 'undefined') {
            if (window.confirm(text)) form.submit();
            return;
        }

        Swal.fire({
            title,
            text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#2563eb',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    }

    function confirmAutomationAction(event, form, title, text) {
        event.preventDefault();
        if (typeof Swal === 'undefined') {
            if (window.confirm(text)) form.submit();
            return false;
        }

        Swal.fire({
            title,
            text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#7c3aed',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });

        return false;
    }
</script>
@endpush
