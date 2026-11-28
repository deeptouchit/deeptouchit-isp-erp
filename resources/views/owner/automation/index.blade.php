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


    <!-- Page-specific automation actions; page title is provided by the global Owner header. -->
    <div class="flex justify-end items-center gap-2 flex-wrap">
            <form action="{{ route('owner.automation.dispatch', 'heartbeat_now') }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fas fa-heartbeat text-rose-500 text-[11px]"></i>
                    <span>Ping Heartbeat</span>
                </button>
            </form>
            <form action="{{ route('owner.automation.dispatch', 'full_engine') }}" method="POST" onsubmit="return confirm('Run Master Billing Engine right now?');">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                    <i class="fas fa-bolt text-[11px]"></i>
                    <span>Run Master Engine</span>
                </button>
            </form>
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Pending Jobs" :value="number_format($queueHealth['pending_jobs'])" icon="fa-layer-group" theme="blue" :meta="$queueHealth['worker_status']" />
        <x-owner.kpi-card title="Failed Jobs" :value="number_format($queueHealth['failed_jobs'])" icon="fa-triangle-exclamation" :theme="$queueHealth['failed_jobs'] > 0 ? 'rose' : 'slate'" :meta="$queueHealth['failed_jobs'] > 0 ? 'Action required' : 'All clear'" />
        <x-owner.kpi-card title="Host Scheduler" :value="$cronStatusText" icon="fa-heart-pulse" :theme="$cronStatus === 'healthy' ? 'emerald' : 'amber'" :meta="$heartbeatCarbon ? $heartbeatCarbon->diffForHumans() : 'Never'" />
        <x-owner.kpi-card title="Automation Runs" :value="number_format($totalRuns)" icon="fa-chart-line" theme="purple" :meta="$successRuns . ' Passed'" />
        <x-owner.kpi-card title="Successful Runs" :value="number_format($successRuns)" icon="fa-circle-check" theme="emerald" meta="Completed executions" />
        <x-owner.kpi-card title="Failed Runs" :value="number_format($failedRuns)" icon="fa-circle-xmark" theme="rose" meta="Requires review" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.automation.index') }}" reset-url="{{ route('owner.automation.index') }}" form-id="owner-automation-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i><input type="search" name="search" value="{{ request('search') }}" placeholder="Search task, trigger or summary..." class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"></div>
            <select name="per_page" aria-label="Automation logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">@foreach([15,20,30,50,100,250,500] as $size)<option value="{{ $size }}" @selected(request('per_page', 15) == $size)>{{ $size }} / page</option>@endforeach</select>
            <select name="status" aria-label="Automation status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Statuses</option><option value="success" @selected(request('status') === 'success')>Success</option><option value="warning" @selected(request('status') === 'warning')>Warning</option><option value="failed" @selected(request('status') === 'failed')>Failed</option></select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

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
                    <p class="text-[11px] text-slate-500 mt-0.5 font-mono">
                        Last Heartbeat: {{ $heartbeatCarbon ? $heartbeatCarbon->format('d M, Y h:i:s A') . ' (' . $heartbeatCarbon->diffForHumans() . ')' : 'No heartbeats recorded yet' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Host Crontab Command -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-700 block">1. Server Crontab Setup Command (Runs once per minute):</label>
                <div class="flex items-center gap-2 bg-slate-950 p-2.5 rounded-lg border border-slate-800 font-mono text-[11px] text-emerald-400 overflow-x-auto">
                    <span class="flex-1 select-all whitespace-nowrap">{{ $cronSnippet }}</span>
                    <button type="button" 
                            @click="copyCode('{{ addslashes($cronSnippet) }}')"
                            class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-sans text-xs font-semibold flex items-center gap-1 transition flex-shrink-0">
                        <i class="fas" :class="copied ? 'fa-check text-emerald-400' : 'fa-copy'"></i>
                        <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                    </button>
                </div>
            </div>

            <!-- Supervisor Worker Blueprint -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-semibold text-slate-700 block">2. Supervisor Queue Worker Command:</label>
                <div class="flex items-center gap-2 bg-slate-950 p-2.5 rounded-lg border border-slate-800 font-mono text-[11px] text-blue-400 overflow-x-auto">
                    <span class="flex-1 select-all whitespace-nowrap">{{ $supervisorSnippet }}</span>
                    <button type="button" 
                            @click="copyCode('{{ addslashes($supervisorSnippet) }}')"
                            class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-sans text-xs font-semibold flex items-center gap-1 transition flex-shrink-0">
                        <i class="fas" :class="copied ? 'fa-check text-blue-400' : 'fa-copy'"></i>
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
                <div>
                    <h3 class="font-bold text-slate-900 text-xs">Payment Gateway Webhook / IPN Endpoints (Tenant-Isolated & HMAC Verified)</h3>
                    <p class="text-[10.5px] text-slate-500">Provide these URLs in payment gateway developer dashboards</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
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
                    <form action="{{ route('owner.automation.failed-jobs.flush') }}" method="POST" onsubmit="return confirm('Flush all failed jobs permanently?');">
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
                                        <form action="{{ route('owner.automation.failed-jobs.delete', $job['id']) }}" method="POST">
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
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- Column 1 & 2: Dynamic Policy Settings Form -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                        <i class="fas fa-sliders"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-xs">Dynamic Automation Policies</h3>
                        <p class="text-[11px] text-slate-500">Configure business rules without changing codebase</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('owner.automation.policy.update') }}" method="POST" class="space-y-4 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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

                <div class="pt-3 border-t border-slate-100 space-y-2.5">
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
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-save"></i>
                        <span>Save Automation Policies</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Column 3: 1-Click Manual Command Dispatchers -->
        <div class="bg-white rounded-lg border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3.5">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                    <i class="fas fa-terminal"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-xs">Manual Dispatchers</h3>
                    <p class="text-[11px] text-slate-500">Trigger individual engine tasks</p>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <!-- Task 1: Invoices Only -->
                <form action="{{ route('owner.automation.dispatch', 'invoices_only') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-blue-50 hover:border-blue-200 border border-slate-200 text-left transition flex items-center justify-between group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-xs">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div>
                                <span class="font-bold text-slate-800 group-hover:text-blue-700 block text-[11px]">Generate Invoices</span>
                                <span class="text-[10px] text-slate-400">Generate upcoming period vouchers</span>
                            </div>
                        </div>
                        <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-blue-600"></i>
                    </button>
                </form>

                <!-- Task 2: Suspensions Only -->
                <form action="{{ route('owner.automation.dispatch', 'suspensions_only') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-rose-50 hover:border-rose-200 border border-slate-200 text-left transition flex items-center justify-between group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-xs">
                                <i class="fas fa-lock"></i>
                            </div>
                            <div>
                                <span class="font-bold text-slate-800 group-hover:text-rose-700 block text-[11px]">Enforce Suspensions</span>
                                <span class="text-[10px] text-slate-400">Check overdue & grace status</span>
                            </div>
                        </div>
                        <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-rose-600"></i>
                    </button>
                </form>

                <!-- Task 3: Reminders Only -->
                <form action="{{ route('owner.automation.dispatch', 'reminders_only') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full p-2.5 rounded-lg bg-slate-50 hover:bg-amber-50 hover:border-amber-200 border border-slate-200 text-left transition flex items-center justify-between group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div>
                                <span class="font-bold text-slate-800 group-hover:text-amber-700 block text-[11px]">Dispatch Reminders</span>
                                <span class="text-[10px] text-slate-400">Send multi-stage notifications</span>
                            </div>
                        </div>
                        <i class="fas fa-play text-[10px] text-slate-400 group-hover:text-amber-600"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Execution Logs Table -->
    <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-xs space-y-3">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs">
                    <i class="fas fa-list-check"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-xs">Automation Execution Ledger</h3>
            </div>
        </div>

        <x-owner.table-shell
            :has-rows="$logs->isNotEmpty()"
            empty-title="No automation logs found"
            empty-message="Automation execution records will appear here."
            empty-icon="fa-list-check"
        >
                <x-slot:head>
                    <tr class="border-b border-slate-100 bg-slate-50/40 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="text-center">Timestamp</th>
                        <th class="text-center">Task Name</th>
                        <th class="text-center">Trigger</th>
                        <th class="text-center no-sort">Status</th>
                        <th class="text-center">Duration</th>
                        <th class="text-center">Summary</th>
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @foreach($logs as $log)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="text-center text-slate-500 font-sans">{{ $log->created_at->format('d M, Y h:i A') }}</td>
                            <td class="text-left font-bold text-slate-800">{{ $log->task_name }}</td>
                            <td class="text-left text-slate-600">{{ $log->triggered_by }}</td>
                            <td class="text-center">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold font-sans {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($log->status === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
                                    {{ strtoupper($log->status) }}
                                </span>
                            </td>
                            <td class="text-right text-slate-500 font-mono">{{ $log->duration_ms }} ms</td>
                            <td class="text-left text-slate-700 font-sans max-w-sm truncate" title="{{ $log->output_summary }}">{{ $log->output_summary }}</td>
                        </tr>
                    @endforeach
                </x-slot:body>

        <x-slot:pagination>
            @if($logs->hasPages())
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-[11px] text-slate-500 whitespace-nowrap">
                        Showing <span class="font-semibold text-slate-700">{{ $logs->firstItem() ?? 0 }}</span> to <span class="font-semibold text-slate-700">{{ $logs->lastItem() ?? 0 }}</span> of <span class="font-semibold text-slate-700">{{ $logs->total() }}</span> results
                    </span>
                    <div class="shrink-0">{{ $logs->links() }}</div>
                </div>
            @endif
        </x-slot:pagination>
        </x-owner.table-shell>
    </div>
</div>
@endsection
