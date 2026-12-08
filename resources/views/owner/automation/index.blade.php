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

    <!-- 0. Tenants (SaaS) Automation Control Section (Directly Below KPI Cards) -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <!-- Section Header with Test & Manual Command Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 px-4 py-3 bg-slate-50/70 border-b border-slate-200">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900">Tenants (SaaS) Automation Control</h3>
                    <span class="text-[10.5px] text-slate-500">Monthly / daily billing generation, auto-suspension &amp; SMS reminder schedule</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <form action="{{ route('owner.automation.dispatch', 'test_tenants_engine') }}" method="POST">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-vial text-cyan-600"></i>
                        <span>Test (Dry-Run)</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'invoices_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Generate tenant invoices?', 'Upcoming tenant subscription invoices will be generated now.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-file-invoice text-blue-600"></i>
                        <span>Generate Bills</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'suspensions_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Enforce tenant suspensions?', 'Overdue tenant suspension policy will run now.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-lock text-rose-600"></i>
                        <span>Suspend Overdue</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'reminders_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Send tenant SMS & reminders?', 'SaaS billing reminders will be dispatched now.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-amber-50 text-slate-700 hover:text-amber-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-comment-sms text-amber-600"></i>
                        <span>Send SMS</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'full_engine') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run full Tenants SaaS engine?', 'Billing, suspension and reminders will run immediately.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-bolt"></i>
                        <span>Run Engine</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Tenants (SaaS) Schedule Form -->
        <form action="{{ route('owner.automation.policy.update') }}" method="POST" class="p-4 space-y-3 text-xs">
            @csrf
            <input type="hidden" name="policy_scope" value="tenants">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                <!-- 1. Bill Generation Schedule -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center text-[11px]"><i class="fas fa-file-invoice-dollar"></i></span>
                        <span class="font-bold text-slate-800 text-xs">1. Bill Generation</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Frequency</label>
                            <select name="automation_tenant_billing_frequency" class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold">
                                <option value="daily" {{ ($policy['tenant_billing_frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily Check</option>
                                <option value="monthly" {{ ($policy['tenant_billing_frequency'] ?? 'daily') === 'monthly' ? 'selected' : '' }}>Monthly Date</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Day of Month (1–28)</label>
                            <input type="number" name="automation_tenant_billing_day" value="{{ $policy['tenant_billing_day'] ?? 1 }}" min="1" max="28" class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Run Time</label>
                            <input type="time" name="automation_cron_run_hour" value="{{ $policy['cron_run_hour'] }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Days Before Expiry</label>
                            <input type="number" name="automation_invoice_lead_days" value="{{ $policy['invoice_lead_days'] }}" min="1" max="30" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_auto_wallet_renew_enabled" value="1" {{ $policy['auto_wallet_renew_enabled'] ? 'checked' : '' }} class="rounded text-blue-600 focus:ring-blue-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Auto-Renew from Prepaid Wallet</span>
                    </label>
                </div>

                <!-- 2. Service Suspension Schedule -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-rose-100 text-rose-700 flex items-center justify-center text-[11px]"><i class="fas fa-ban"></i></span>
                        <span class="font-bold text-slate-800 text-xs">2. Service Auto-Suspension</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Grace Period (Days)</label>
                            <input type="number" name="automation_grace_period_days" value="{{ $policy['grace_period_days'] }}" min="0" max="30" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Suspend Time</label>
                            <input type="time" name="automation_tenant_suspend_time" value="{{ $policy['tenant_suspend_time'] ?? '01:00' }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <p class="text-[10.5px] text-slate-500 leading-snug">Automatically pauses overdue tenant services after grace period expires (billing portal remains accessible).</p>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_auto_suspend_enabled" value="1" {{ $policy['auto_suspend_enabled'] ? 'checked' : '' }} class="rounded text-rose-600 focus:ring-rose-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Enable Automated Service Suspension</span>
                    </label>
                </div>

                <!-- 3. SMS & Reminder Schedule -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-amber-100 text-amber-700 flex items-center justify-center text-[11px]"><i class="fas fa-comment-sms"></i></span>
                        <span class="font-bold text-slate-800 text-xs">3. SMS &amp; Reminder Dispatch</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Send Time</label>
                            <input type="time" name="automation_tenant_reminder_time" value="{{ $policy['tenant_reminder_time'] ?? '09:00' }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Days Before Expiry</label>
                            <input type="number" name="automation_tenant_reminder_days_before" value="{{ $policy['tenant_reminder_days_before'] ?? 3 }}" min="1" max="15" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <p class="text-[10.5px] text-slate-500 leading-snug">Dispatches pre-expiry, due-today, and overdue SMS/Email reminders to tenants.</p>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_tenant_reminder_enabled" value="1" {{ ($policy['tenant_reminder_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-amber-600 focus:ring-amber-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Enable Automated SMS &amp; Reminders</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <span class="text-[10.5px] text-slate-500">Timezone: <strong class="font-mono text-slate-700">{{ config('app.timezone', 'Asia/Dhaka') }}</strong></span>
                <button type="submit" class="h-[34px] px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-save"></i>
                    <span>Save Tenants (SaaS) Schedule</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 0b. Customers (ISP & Reseller Subscribers) Automation Control Section -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <!-- Section Header with Test & Manual Command Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 px-4 py-3 bg-slate-50/70 border-b border-slate-200">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900">Customers (Subscribers) Automation Control</h3>
                    <span class="text-[10.5px] text-slate-500">Subscriber monthly bill generation, MikroTik/RADIUS auto-cut &amp; pre-expiry SMS schedule</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <form action="{{ route('owner.automation.dispatch', 'test_customers_engine') }}" method="POST">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-vial text-cyan-600"></i>
                        <span>Test (Dry-Run)</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'subscriber_billing') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Generate customer bills?', 'Customer monthly billing generation will run now.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-file-invoice text-blue-600"></i>
                        <span>Generate Bills</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'subscriber_autocut') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run customer auto-cut?', 'Expired subscribers will be disconnected on MikroTik & RADIUS.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-scissors text-rose-600"></i>
                        <span>Auto-Cut Expiry</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'subscriber_reminders') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Send customer SMS?', 'Pre-expiry customer SMS reminders will be dispatched now.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-white hover:bg-amber-50 text-slate-700 hover:text-amber-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-comment-sms text-amber-600"></i>
                        <span>Send SMS</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'subscriber_auto') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run full customer engine?', 'Billing, auto-cut and SMS reminders will run immediately.')">
                    @csrf
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-bolt"></i>
                        <span>Run Engine</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Customers Schedule Form -->
        <form action="{{ route('owner.automation.policy.update') }}" method="POST" class="p-4 space-y-3 text-xs">
            @csrf
            <input type="hidden" name="policy_scope" value="customers">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                <!-- 1. Customer Bill Generation -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-cyan-100 text-cyan-700 flex items-center justify-center text-[11px]"><i class="fas fa-file-invoice-dollar"></i></span>
                        <span class="font-bold text-slate-800 text-xs">1. Customer Bill Generation</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Frequency</label>
                            <select name="automation_customer_billing_frequency" class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold">
                                <option value="daily" {{ ($policy['customer_billing_frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily Check</option>
                                <option value="monthly" {{ ($policy['customer_billing_frequency'] ?? 'daily') === 'monthly' ? 'selected' : '' }}>Monthly Date</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Day of Month (1–28)</label>
                            <input type="number" name="automation_customer_billing_day" value="{{ $policy['customer_billing_day'] ?? 1 }}" min="1" max="28" class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Run Time</label>
                            <input type="time" name="automation_customer_billing_time" value="{{ $policy['customer_billing_time'] ?? '00:05' }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Days Before Expiry</label>
                            <input type="number" name="automation_customer_lead_days" value="{{ $policy['customer_lead_days'] ?? 3 }}" min="1" max="30" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_subscriber_engine_enabled" value="1" {{ ($policy['subscriber_engine_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-cyan-600 focus:ring-cyan-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Enable Subscriber Billing Engine</span>
                    </label>
                </div>

                <!-- 2. Auto-Cut & Disconnection -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-rose-100 text-rose-700 flex items-center justify-center text-[11px]"><i class="fas fa-scissors"></i></span>
                        <span class="font-bold text-slate-800 text-xs">2. Auto-Cut (MikroTik &amp; RADIUS)</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Grace Period (Days)</label>
                            <input type="number" name="automation_customer_grace_days" value="{{ $policy['customer_grace_days'] ?? 0 }}" min="0" max="30" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Auto-Cut Time</label>
                            <input type="time" name="automation_customer_autocut_time" value="{{ $policy['customer_autocut_time'] ?? '02:00' }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <p class="text-[10.5px] text-slate-500 leading-snug">Disconnects expired lines on MikroTik PPPoE and sets RADIUS Auth-Type := Reject.</p>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_customer_autocut_enabled" value="1" {{ ($policy['customer_autocut_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-rose-600 focus:ring-rose-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Enable Auto-Cut Disconnection</span>
                    </label>
                </div>

                <!-- 3. Pre-Expiry Customer SMS -->
                <div class="p-3 rounded-lg bg-slate-50/80 border border-slate-200 space-y-2.5">
                    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-2">
                        <span class="w-6 h-6 rounded-md bg-amber-100 text-amber-700 flex items-center justify-center text-[11px]"><i class="fas fa-comment-sms"></i></span>
                        <span class="font-bold text-slate-800 text-xs">3. Pre-Expiry Customer SMS</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">SMS Send Time</label>
                            <input type="time" name="automation_customer_sms_time" value="{{ $policy['customer_sms_time'] ?? '10:00' }}" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Days Before Expiry</label>
                            <input type="number" name="automation_customer_sms_days_before" value="{{ $policy['customer_sms_days_before'] ?? 3 }}" min="1" max="15" required class="w-full h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold">
                        </div>
                    </div>
                    <p class="text-[10.5px] text-slate-500 leading-snug">Sends upcoming bill &amp; expiry reminder SMS to active ISP and reseller subscribers.</p>
                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input type="checkbox" name="automation_customer_sms_enabled" value="1" {{ ($policy['customer_sms_enabled'] ?? true) ? 'checked' : '' }} class="rounded text-amber-600 focus:ring-amber-500">
                        <span class="font-semibold text-slate-700 text-[11px]">Enable Customer SMS Reminders</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <span class="text-[10.5px] text-slate-500">Per-tenant overrides remain configurable in <code class="text-cyan-700">/admin/settings/automation</code>.</span>
                <button type="submit" class="h-[34px] px-4 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-save"></i>
                    <span>Save Customers Schedule</span>
                </button>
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

    <!-- 2-Column Grid: Policy Settings & Manual Dispatchers -->
    <div class="space-y-4">

        <!-- Column 1 & 2: Dynamic Policy Settings Form -->
        <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                        <i class="fas fa-sliders"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-xs">Dynamic Automation Policies</h3>
                    </div>
                </div>
            </div>

            <form action="{{ route('owner.automation.policy.update') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="policy_scope" value="platform">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <!-- Invoice Generation Lead Days -->
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700 block text-[11px]">
                            Invoice Generation Lead Time *
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="automation_invoice_lead_days" value="{{ $policy['invoice_lead_days'] }}" min="1" max="30" required class="w-24 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono font-bold focus:ring-1 focus:ring-blue-500">
                            <span class="text-slate-500 text-[11px]">Days before expiry</span>
                        </div>
                        <span class="text-[10px] text-slate-400 block">Upcoming subscription invoices will be generated in advance.</span>
                    </div>

                    <!-- Grace Period Days -->
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700 block text-[11px]">
                            Grace Period Duration *
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="automation_grace_period_days" value="{{ $policy['grace_period_days'] }}" min="0" max="30" required class="w-24 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono font-bold focus:ring-1 focus:ring-blue-500">
                            <span class="text-slate-500 text-[11px]">Days after due date</span>
                        </div>
                        <span class="text-[10px] text-slate-400 block">Tenants get grace period before non-destructive suspension.</span>
                    </div>

                    <!-- Daily Run Hour -->
                    <div class="space-y-1">
                        <label class="font-semibold text-slate-700 block text-[11px]">
                            Preferred Master Run Hour *
                        </label>
                        <input type="time" name="automation_cron_run_hour" value="{{ $policy['cron_run_hour'] }}" required class="w-36 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono font-bold focus:ring-1 focus:ring-blue-500">
                        <span class="text-[10px] text-slate-400 block">Daily time for executing master invoice & renewal jobs.</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <!-- Auto Suspend Policy Switch -->
                        <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
                        <input type="checkbox" name="automation_auto_suspend_enabled" value="1" {{ $policy['auto_suspend_enabled'] ? 'checked' : '' }} class="mt-0.5 rounded text-blue-600 focus:ring-blue-500">
                        <div class="leading-tight">
                            <span class="font-bold text-slate-800 block text-[11.5px]">Enforce Automated Non-Destructive Suspensions</span>
                            <span class="text-[10.5px] text-slate-500">Automatically pause service access after grace period expires, keeping billing portal and data 100% safe.</span>
                        </div>
                    </label>

                    <!-- Auto Wallet Renew Switch -->
                        <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
                        <input type="checkbox" name="automation_auto_wallet_renew_enabled" value="1" {{ $policy['auto_wallet_renew_enabled'] ? 'checked' : '' }} class="mt-0.5 rounded text-blue-600 focus:ring-blue-500">
                        <div class="leading-tight">
                            <span class="font-bold text-slate-800 block text-[11.5px]">Auto-Settle Renewals from Tenant Prepaid Wallets</span>
                            <span class="text-[10.5px] text-slate-500">If a tenant has sufficient prepaid advance balance, automatically debit wallet and renew subscription.</span>
                        </div>
                    </label>

                    <!-- Resellers: Wholesale Billing Switch -->
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
                        <input type="checkbox" name="automation_wholesale_enabled" value="1" {{ ($policy['wholesale_enabled'] ?? true) ? 'checked' : '' }} class="mt-0.5 rounded text-purple-600 focus:ring-purple-500">
                        <div class="leading-tight">
                            <span class="font-bold text-slate-800 block text-[11.5px]">Reseller Monthly Wholesale Billing Engine</span>
                            <span class="text-[10.5px] text-slate-500">Auto-generate monthly bandwidth & reseller invoices on the 1st at 00:10 and settle prepaid wallets.</span>
                        </div>
                    </label>

                    <!-- Customers: Master Subscriber Automation Switch -->
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
                        <input type="checkbox" name="automation_subscriber_engine_enabled" value="1" {{ ($policy['subscriber_engine_enabled'] ?? true) ? 'checked' : '' }} class="mt-0.5 rounded text-cyan-600 focus:ring-cyan-500">
                        <div class="leading-tight">
                            <span class="font-bold text-slate-800 block text-[11.5px]">Customer Billing, Auto-Cut & SMS Engine</span>
                            <span class="text-[10.5px] text-slate-500">Run tenant subscriber billing generation, expiry auto-cut (MikroTik/RADIUS), and pre-expiry SMS reminders.</span>
                        </div>
                    </label>

                    <!-- Network Sync Switch -->
                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition md:col-span-2">
                        <input type="checkbox" name="automation_network_sync_enabled" value="1" {{ ($policy['network_sync_enabled'] ?? true) ? 'checked' : '' }} class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                        <div class="leading-tight">
                            <span class="font-bold text-slate-800 block text-[11.5px]">Automated Network Session, OLT & ONU Auto-Link Sync</span>
                            <span class="text-[10.5px] text-slate-500">Staggered background sync for MikroTik PPPoE sessions, OLT/ONU diagnostics, and ONU auto-linking.</span>
                        </div>
                    </label>
                </div>

                <!-- Schedule & Timing Configuration (Time, Day, Week & Month) -->
                @php
                    $weekDays = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
                @endphp
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-slate-800 text-[11.5px] uppercase tracking-wider">Schedule &amp; Timing Configuration (Time, Day, Week &amp; Month)</h4>
                        <span class="text-[10px] text-slate-500">Timezone: {{ config('app.timezone', 'Asia/Dhaka') }}</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-slate-50/70 p-3 rounded-lg border border-slate-200/80">
                        <!-- Tenant Reminder Time -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Tenant Reminder Time</label>
                            <input type="time" name="automation_tenant_reminder_time" value="{{ $policy['tenant_reminder_time'] ?? '09:00' }}" required class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-mono font-bold">
                        </div>

                        <!-- Reseller Wholesale Frequency -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Reseller Billing Frequency</label>
                            <select name="automation_wholesale_frequency" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-semibold">
                                <option value="monthly" {{ ($policy['wholesale_frequency'] ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="weekly" {{ ($policy['wholesale_frequency'] ?? 'monthly') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="daily" {{ ($policy['wholesale_frequency'] ?? 'monthly') === 'daily' ? 'selected' : '' }}>Daily</option>
                            </select>
                        </div>

                        <!-- Reseller Day of Month -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Reseller Day of Month (1–28)</label>
                            <input type="number" name="automation_wholesale_day_of_month" value="{{ $policy['wholesale_day_of_month'] ?? 1 }}" min="1" max="28" required class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-mono font-bold">
                        </div>

                        <!-- Reseller Day of Week & Time -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Reseller Week Day &amp; Time</label>
                            <div class="flex items-center gap-1.5">
                                <select name="automation_wholesale_day_of_week" class="flex-1 h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs">
                                    @foreach($weekDays as $dIdx => $dName)
                                        <option value="{{ $dIdx }}" {{ (int) ($policy['wholesale_day_of_week'] ?? 0) === $dIdx ? 'selected' : '' }}>{{ $dName }}</option>
                                    @endforeach
                                </select>
                                <input type="time" name="automation_wholesale_run_time" value="{{ $policy['wholesale_run_time'] ?? '00:10' }}" required class="w-24 h-[34px] px-2 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-mono font-bold">
                            </div>
                        </div>

                        <!-- Network Intervals -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">PPPoE Session Sync</label>
                            <select name="automation_session_sync_interval" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-semibold">
                                @foreach([1 => 'Every 1 min', 2 => 'Every 2 mins', 5 => 'Every 5 mins', 10 => 'Every 10 mins'] as $iv => $lbl)
                                    <option value="{{ $iv }}" {{ (int) ($policy['session_sync_interval'] ?? 2) === $iv ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">OLT &amp; ONU Sync</label>
                            <select name="automation_olt_sync_interval" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-semibold">
                                @foreach([5 => 'Every 5 mins', 10 => 'Every 10 mins', 15 => 'Every 15 mins', 30 => 'Every 30 mins'] as $iv => $lbl)
                                    <option value="{{ $iv }}" {{ (int) ($policy['olt_sync_interval'] ?? 5) === $iv ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">ONU Auto-Link Interval</label>
                            <select name="automation_onu_link_interval" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-semibold">
                                @foreach([10 => 'Every 10 mins', 15 => 'Every 15 mins', 30 => 'Every 30 mins', 60 => 'Every 60 mins'] as $iv => $lbl)
                                    <option value="{{ $iv }}" {{ (int) ($policy['onu_link_interval'] ?? 10) === $iv ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">SMS Log Prune Time</label>
                            <input type="time" name="automation_sms_prune_time" value="{{ $policy['sms_prune_time'] ?? '03:30' }}" required class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-mono font-bold">
                        </div>

                        <!-- Backup Schedule -->
                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">DB Backup Frequency</label>
                            <select name="backup_frequency" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-semibold">
                                <option value="disabled" {{ ($policy['backup_frequency'] ?? 'disabled') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                <option value="daily" {{ ($policy['backup_frequency'] ?? 'disabled') === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="twice_daily" {{ ($policy['backup_frequency'] ?? 'disabled') === 'twice_daily' ? 'selected' : '' }}>Twice Daily</option>
                                <option value="weekly" {{ ($policy['backup_frequency'] ?? 'disabled') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Backup Weekly Day</label>
                            <select name="automation_backup_day_of_week" class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs">
                                @foreach($weekDays as $dIdx => $dName)
                                    <option value="{{ $dIdx }}" {{ (int) ($policy['backup_day_of_week'] ?? 0) === $dIdx ? 'selected' : '' }}>{{ $dName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-semibold text-slate-700 block text-[11px]">Backup Run Time</label>
                            <input type="time" name="automation_backup_time" value="{{ $policy['backup_time'] ?? '03:00' }}" required class="w-full h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-slate-800 text-xs font-mono font-bold">
                        </div>

                        <div class="space-y-1 flex flex-col justify-end">
                            <span class="text-[10px] text-slate-500 leading-snug">Customer billing/auto-cut/SMS times also honor each tenant&rsquo;s <code class="text-cyan-700">/admin/settings/automation</code>.</span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-save"></i>
                        <span>Save Automation Policies</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 3-Tier Manual Dispatchers: Tenants, Resellers & Customers/Network -->
        <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                        <i class="fas fa-terminal"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-xs">Manual Dispatchers (Tenants, Resellers &amp; Customers)</h3>
                </div>
                <a href="{{ route('owner.automation.logs') }}" class="text-[11px] font-semibold text-cyan-700 hover:underline">View Execution Logs &rarr;</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
                <!-- Tier 1: Tenants (SaaS) -->
                <div class="space-y-2">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 px-1">1. Tenants (SaaS)</div>
                    <form action="{{ route('owner.automation.dispatch', 'invoices_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Generate tenant invoices?', 'Upcoming tenant subscription invoices will be generated now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-blue-50 hover:border-blue-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-xs"><i class="fas fa-file-invoice"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-blue-700 block text-[11px]">Generate Tenant Invoices</span>
                                    <span class="text-[10px] text-slate-400">Upcoming SaaS renewals</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-blue-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'suspensions_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Enforce tenant suspensions?', 'Overdue tenant suspension policy will run now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-rose-50 hover:border-rose-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-xs"><i class="fas fa-lock"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-rose-700 block text-[11px]">Enforce Tenant Suspensions</span>
                                    <span class="text-[10px] text-slate-400">Grace &amp; overdue checks</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-rose-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'reminders_only') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Dispatch tenant reminders?', 'SaaS billing reminders will be sent now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-amber-50 hover:border-amber-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs"><i class="fas fa-bell"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-amber-700 block text-[11px]">Dispatch Tenant Reminders</span>
                                    <span class="text-[10px] text-slate-400">Email &amp; SMS alerts</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-amber-600"></i>
                        </button>
                    </form>
                </div>

                <!-- Tier 2: Resellers & Customer Billing -->
                <div class="space-y-2">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 px-1">2. Resellers &amp; Customers</div>
                    <form action="{{ route('owner.automation.dispatch', 'wholesale_billing') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run reseller wholesale billing?', 'Monthly reseller wholesale billing engine will run now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-purple-50 hover:border-purple-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-xs"><i class="fas fa-handshake"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-purple-700 block text-[11px]">Reseller Wholesale Billing</span>
                                    <span class="text-[10px] text-slate-400">CIR bandwidth &amp; wallet settle</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-purple-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'subscriber_billing') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run customer billing?', 'Customer monthly billing generation will run now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-cyan-50 hover:border-cyan-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-cyan-100 text-cyan-700 flex items-center justify-center text-xs"><i class="fas fa-users"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-cyan-700 block text-[11px]">Customer Monthly Billing</span>
                                    <span class="text-[10px] text-slate-400">Generate subscriber invoices</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-cyan-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'subscriber_autocut') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run customer auto-cut?', 'Expired subscribers will be disconnected on MikroTik & RADIUS.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-rose-50 hover:border-rose-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-xs"><i class="fas fa-scissors"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-rose-700 block text-[11px]">Customer Auto-Cut Expiry</span>
                                    <span class="text-[10px] text-slate-400">MikroTik &amp; RADIUS reject</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-rose-600"></i>
                        </button>
                    </form>
                </div>

                <!-- Tier 3: Customer SMS & Network Sync -->
                <div class="space-y-2">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 px-1">3. SMS &amp; Network Sync</div>
                    <form action="{{ route('owner.automation.dispatch', 'subscriber_reminders') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Send customer SMS reminders?', 'Pre-expiry SMS reminders will be dispatched now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-amber-50 hover:border-amber-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs"><i class="fas fa-comment-sms"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-amber-700 block text-[11px]">Customer SMS Reminders</span>
                                    <span class="text-[10px] text-slate-400">Pre-expiry alerts</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-amber-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'network_sessions') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Sync PPPoE sessions?', 'MikroTik active PPPoE sessions will be synced now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs"><i class="fas fa-tower-broadcast"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-emerald-700 block text-[11px]">Sync MikroTik Sessions</span>
                                    <span class="text-[10px] text-slate-400">Live online/offline state</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-emerald-600"></i>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.dispatch', 'network_olts') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Sync OLT & ONUs?', 'OLT fleet & ONU diagnostics will run now.')">
                        @csrf
                        <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-indigo-50 hover:border-indigo-200 border border-slate-200 text-left transition flex items-center justify-between group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs"><i class="fas fa-server"></i></div>
                                <div>
                                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 block text-[11px]">Sync OLT &amp; Auto-Link ONUs</span>
                                    <span class="text-[10px] text-slate-400">Optical power &amp; bindings</span>
                                </div>
                            </div>
                            <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-indigo-600"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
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
