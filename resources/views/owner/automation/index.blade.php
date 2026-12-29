@extends('owner.layouts.app')

@section('page-title', 'Automation')

@push('styles')
<style>
    .owner-table-shell .saas-table thead th {
        padding-top: 6px !important;
        padding-bottom: 6px !important;
    }
    .owner-table-shell .saas-table tbody td {
        padding-top: 3px !important;
        padding-bottom: 3px !important;
        line-height: 1.2 !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-2.5" x-data="ownerAutomationPage()" @scroll.window="closeMenu()" @resize.window="closeMenu()" @keydown.escape.window="closeMenu()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-sliders text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Platform Automation') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" onclick="dispatchAutomationTask('{{ route('owner.automation.dispatch', 'test_tenants_engine') }}', '', '', true)"
                    class="h-[32px] px-2.5 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer transition">
                <i class="fas fa-vial text-[10px] text-cyan-600" aria-hidden="true"></i>
                <span>{{ __('Test Tenants') }}</span>
            </button>
            <a href="{{ route('owner.automation.logs') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-list-check text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Logs') }}</span>
            </a>
            <button type="submit" form="masterAutomationForm"
                    class="h-[32px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer transition">
                <i class="fas fa-save text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Save All') }}</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-800 flex items-center gap-2">
            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Global KPI Cards (6 Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        @foreach($kpiCards as $card)
            <x-owner.kpi-card
                :title="$card['title']"
                :value="$card['value']"
                :icon="$card['icon']"
                :theme="$card['theme']"
                :meta="$card['meta']"
                :value-class="$card['value_class'] ?? ''"
            />
        @endforeach
    </div>

    {{-- Hidden Dispatch Form --}}
    <form id="automationDispatchForm" method="POST" class="hidden">@csrf</form>

    {{-- Master Platform Automation Schedule Matrix (Tenants, Network & System ONLY) --}}
    <form action="{{ route('owner.automation.policy.update') }}" method="POST" id="masterAutomationForm" novalidate>
        @csrf
        <div class="owner-table-shell bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <span class="text-xs font-semibold text-slate-800">{{ __('Master Schedule (Platform, Tenants & Network)') }}</span>
                <span class="text-[10.5px] text-slate-500 font-mono">{{ config('app.timezone', 'Asia/Dhaka') }}</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center no-sort">#</th>
                            <th class="text-center">Automation Task</th>
                            <th class="text-center no-sort">Frequency</th>
                            <th class="text-center no-sort">Run Time</th>
                            <th class="text-center no-sort">Day</th>
                            <th class="text-center no-sort">Lead / Keep</th>
                            <th class="text-center no-sort">Status</th>
                            <th class="w-12 text-center no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs">
                        @foreach($automationTasks as $idx => $task)
                            <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                                <td class="text-center font-mono text-[11px] text-slate-400">{{ $idx + 1 }}</td>
                                <td class="text-left font-semibold text-slate-800">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full {{ $task['dot'] }}"></span>
                                        <span>{{ $task['name'] }}</span>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <select name="{{ $task['freq_field'] }}" aria-label="{{ $task['name'] }} frequency" class="w-28 h-[28px] px-1.5 rounded-sm border border-slate-200 bg-slate-50 text-[11px] font-medium focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                                        @foreach($frequencyOptions as $fVal => $fLbl)
                                            <option value="{{ $fVal }}" @selected(($task['freq_val'] ?? 'daily') === $fVal)>{{ $fLbl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center">
                                    <input type="time" name="{{ $task['time_field'] }}" value="{{ $task['time_val'] }}" aria-label="{{ $task['name'] }} run time" class="w-24 h-[28px] px-1.5 rounded-sm border border-slate-200 bg-slate-50 text-[11px] font-mono focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                                </td>
                                <td class="text-center">
                                    <input type="number" name="{{ $task['day_field'] }}" value="{{ $task['day_val'] }}" min="1" max="28" aria-label="{{ $task['name'] }} day of month" class="w-14 h-[28px] px-1.5 rounded-sm border border-slate-200 bg-slate-50 text-[11px] font-mono text-center focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                                </td>
                                <td class="text-center">
                                    <input type="number" name="{{ $task['days_field'] }}" value="{{ $task['days_val'] }}" min="0" max="3650" aria-label="{{ $task['name'] }} lead or retention days" class="w-14 h-[28px] px-1.5 rounded-sm border border-slate-200 bg-slate-50 text-[11px] font-mono text-center focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                                </td>
                                <td class="text-center" x-data="{ active: {{ !empty($task['status_val']) ? 'true' : 'false' }} }">
                                    <input type="checkbox" name="{{ $task['status_field'] }}" value="1" :checked="active" class="hidden">
                                    <button type="button"
                                            role="switch"
                                            :aria-checked="active.toString()"
                                            aria-label="Toggle {{ $task['name'] }}"
                                            @click="active = !active"
                                            class="inline-flex items-center justify-center gap-1.5 cursor-pointer group focus:outline-hidden">
                                        <span class="relative inline-flex h-[18px] w-[34px] shrink-0 items-center rounded-full border transition-colors duration-150"
                                              :class="active ? 'bg-emerald-500 border-emerald-600' : 'bg-slate-200 border-slate-300'">
                                            <span class="inline-block h-[12px] w-[12px] rounded-full bg-white shadow-xs transition-transform duration-150"
                                                  :class="active ? 'translate-x-[18px]' : 'translate-x-[2px]'"></span>
                                        </span>
                                        <span class="w-11 text-left text-[10.5px] font-semibold select-none"
                                              :class="active ? 'text-emerald-700' : 'text-slate-500'"
                                              x-text="active ? 'Active' : 'Inactive'"></span>
                                    </button>
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            @click.stop="openMenu($event, {{ \Illuminate\Support\Js::from([
                                                'idx' => $idx,
                                                'name' => $task['name'],
                                                'test_url' => !empty($task['test_task']) ? route('owner.automation.dispatch', $task['test_task']) : null,
                                                'run_url' => route('owner.automation.dispatch', $task['run_task']),
                                                'run_label' => $task['run_label'],
                                                'run_title' => $task['run_title'],
                                                'run_text' => $task['run_text'],
                                            ]) }})"
                                            aria-label="Row actions for {{ $task['name'] }}"
                                            class="w-5 h-5 rounded-sm bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 inline-flex items-center justify-center transition cursor-pointer">
                                        <i class="fas fa-ellipsis-vertical text-[10px]" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="activeMenu !== null"
         x-cloak
         @click.outside="closeMenu()"
         :style="`top: ${menuPos.top}; left: ${menuPos.left};`"
         class="fixed z-50 w-44 bg-white rounded-md border border-slate-200 shadow-xl p-1 text-xs">
        <template x-if="activeMenu && activeMenu.test_url">
            <button type="button"
                    @click="const u = activeMenu.test_url; closeMenu(); dispatchAutomationTask(u, '', '', true)"
                    class="w-full px-2.5 py-1.5 rounded-md text-left text-cyan-700 hover:bg-cyan-50 flex items-center gap-2 font-semibold cursor-pointer">
                <i class="fas fa-vial w-3.5 text-center text-[11px]" aria-hidden="true"></i>
                <span>Test (Dry-Run)</span>
            </button>
        </template>
        <button type="button"
                @click="const m = activeMenu; closeMenu(); dispatchAutomationTask(m.run_url, m.run_title, m.run_text)"
                class="w-full px-2.5 py-1.5 rounded-md text-left text-slate-700 hover:bg-slate-100 flex items-center gap-2 font-semibold cursor-pointer">
            <i class="fas fa-play w-3.5 text-center text-[11px] text-cyan-600" aria-hidden="true"></i>
            <span x-text="(activeMenu?.run_label || 'Run') + ' Now'"></span>
        </button>
        <a href="{{ route('owner.automation.logs') }}"
           class="w-full px-2.5 py-1.5 rounded-md text-left text-slate-600 hover:bg-slate-100 flex items-center gap-2 font-medium border-t border-slate-100 mt-0.5">
            <i class="fas fa-list-check w-3.5 text-center text-[11px] text-slate-400" aria-hidden="true"></i>
            <span>View Logs</span>
        </a>
    </div>

    {{-- Server Host Cron Scheduler & Worker Setup --}}
    <div class="bg-white rounded-md p-3.5 border border-slate-200/90 shadow-xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-md {{ $cronStatus === 'healthy' ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-rose-50 text-rose-600 border border-rose-200' }} flex items-center justify-center text-xs shrink-0">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                </span>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-xs font-bold text-slate-800">{{ __('Host Cron Scheduler') }}</h2>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $cronStatus === 'healthy' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $cronStatus === 'healthy' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ strtoupper($cronStatusText) }}
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <form action="{{ route('owner.automation.dispatch', 'heartbeat_now') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Ping scheduler heartbeat?', 'The current scheduler heartbeat will be checked now.')">
                    @csrf
                    <button type="submit" class="h-[30px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-heartbeat text-rose-500 text-[10px]" aria-hidden="true"></i><span>Ping</span>
                    </button>
                </form>
                <form action="{{ route('owner.automation.dispatch', 'full_engine') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Run tenant billing engine?', 'Tenant billing, renewal and suspension tasks will run immediately.')">
                    @csrf
                    <button type="submit" class="h-[30px] px-2.5 rounded-md bg-purple-600 hover:bg-purple-700 text-white font-semibold text-[11px] inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-bolt text-[10px]" aria-hidden="true"></i><span>Run Tenant Engine</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
            <div class="space-y-1">
                <label class="text-[11px] font-semibold text-slate-600 block">Crontab Command</label>
                <div class="flex items-center gap-2 bg-slate-50 px-2 py-1 rounded-sm border border-slate-200">
                    <input type="text" readonly value="{{ $cronSnippet }}" class="min-w-0 flex-1 h-[28px] border-0 bg-transparent p-0 text-[11px] text-emerald-700 font-mono focus:outline-none focus:ring-0" aria-label="Server crontab command">
                    <button type="button" @click="copyCode(@js($cronSnippet), 'cron')" class="h-[26px] px-2.5 rounded-sm bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-semibold flex items-center gap-1 shrink-0 cursor-pointer">
                        <i class="fas" :class="copiedKey === 'cron' ? 'fa-check text-emerald-600' : 'fa-copy'" aria-hidden="true"></i>
                        <span x-text="copiedKey === 'cron' ? 'Copied' : 'Copy'"></span>
                    </button>
                </div>
            </div>
            <div class="space-y-1">
                <label class="text-[11px] font-semibold text-slate-600 block">Queue Worker Command</label>
                <div class="flex items-center gap-2 bg-slate-50 px-2 py-1 rounded-sm border border-slate-200">
                    <input type="text" readonly value="{{ $supervisorSnippet }}" class="min-w-0 flex-1 h-[28px] border-0 bg-transparent p-0 text-[11px] text-blue-700 font-mono focus:outline-none focus:ring-0" aria-label="Queue worker command">
                    <button type="button" @click="copyCode(@js($supervisorSnippet), 'worker')" class="h-[26px] px-2.5 rounded-sm bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-semibold flex items-center gap-1 shrink-0 cursor-pointer">
                        <i class="fas" :class="copiedKey === 'worker' ? 'fa-check text-emerald-600' : 'fa-copy'" aria-hidden="true"></i>
                        <span x-text="copiedKey === 'worker' ? 'Copied' : 'Copy'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Webhook Endpoints --}}
    <div class="bg-white rounded-md border border-slate-200/90 p-3.5 shadow-xs space-y-2.5">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
            <span class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[11px]">
                <i class="fas fa-network-wired" aria-hidden="true"></i>
            </span>
            <h2 class="font-bold text-slate-800 text-xs">{{ __('Webhook / IPN Endpoints') }}</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs">
            @foreach($webhookEndpoints as $wIdx => $wh)
                @php($wKey = 'wh_' . $wIdx)
                <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-700 text-[11px] flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $wh['dot'] }}"></span>
                            {{ $wh['label'] }}
                        </span>
                        <button type="button" @click="copyCode(@js($wh['url']), '{{ $wKey }}')" class="text-[10px] font-semibold text-cyan-700 hover:underline cursor-pointer" x-text="copiedKey === '{{ $wKey }}' ? 'Copied!' : 'Copy URL'"></button>
                    </div>
                    <code class="text-[10.5px] text-slate-600 block font-mono break-all select-all">{{ $wh['url'] }}</code>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Failed Jobs Section --}}
    @if(count($failedJobsList) > 0)
        <div class="owner-table-shell bg-white rounded-md border border-rose-200 shadow-xs overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-3.5 py-2.5 border-b border-rose-100 bg-rose-50/40">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-rose-100 text-rose-600 flex items-center justify-center text-[11px]">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                    </span>
                    <h2 class="font-bold text-rose-900 text-xs">Failed Queue Jobs ({{ count($failedJobsList) }})</h2>
                </div>
                <div class="flex items-center gap-1.5">
                    <form action="{{ route('owner.automation.failed-jobs.retry-all') }}" method="POST">
                        @csrf
                        <button type="submit" class="h-[28px] px-2.5 rounded-sm bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] inline-flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-rotate-right text-[10px]" aria-hidden="true"></i><span>Retry All</span>
                        </button>
                    </form>
                    <form action="{{ route('owner.automation.failed-jobs.flush') }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Flush failed jobs?', 'All failed jobs will be permanently removed.')">
                        @csrf
                        <button type="submit" class="h-[28px] px-2.5 rounded-sm bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] inline-flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-trash-can text-[10px]" aria-hidden="true"></i><span>Flush All</span>
                        </button>
                    </form>
                </div>
            </div>
            <div class="overflow-x-auto m-[3px]">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center">ID</th>
                            <th class="text-center">Job Name</th>
                            <th class="text-center">Queue</th>
                            <th class="text-center">Failed At</th>
                            <th class="text-center">Error Summary</th>
                            <th class="text-center no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($failedJobsList as $job)
                            <tr class="whitespace-nowrap hover:bg-slate-50/70 transition">
                                <td class="text-center font-mono font-semibold text-slate-700">#{{ $job['id'] }}</td>
                                <td class="text-left font-semibold text-slate-800">{{ $job['name'] }}</td>
                                <td class="text-center font-mono text-slate-600">{{ $job['queue'] }}</td>
                                <td class="text-center font-mono text-slate-500">{{ $job['failed_at'] }}</td>
                                <td class="text-left text-rose-600 max-w-xs truncate" title="{{ $job['full_exception'] }}">{{ $job['exception_summary'] }}</td>
                                <td class="text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <form action="{{ route('owner.automation.failed-jobs.retry', $job['id']) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2 py-0.5 rounded-sm bg-cyan-50 text-cyan-700 border border-cyan-200 hover:bg-cyan-100 font-semibold text-[10px] cursor-pointer">Retry</button>
                                        </form>
                                        <form action="{{ route('owner.automation.failed-jobs.delete', $job['id']) }}" method="POST" onsubmit="return confirmAutomationAction(event, this, 'Delete failed job?', 'This failed job will be permanently removed.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-0.5 rounded-sm bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-semibold text-[10px] cursor-pointer">Delete</button>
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
function ownerAutomationPage() {
    return {
        copiedKey: null,
        activeMenu: null,
        menuPos: { top: '0px', left: '0px' },
        copyCode(text, key) {
            navigator.clipboard?.writeText(text);
            this.copiedKey = key;
            setTimeout(() => {
                if (this.copiedKey === key) this.copiedKey = null;
            }, 2200);
        },
        openMenu(event, item) {
            if (this.activeMenu && this.activeMenu.idx === item.idx) {
                this.activeMenu = null;
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const menuWidth = 176;
            const menuHeight = item.test_url ? 112 : 80;
            const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
            const openUp = (rect.bottom + menuHeight + 8) > window.innerHeight;
            const top = openUp ? Math.max(8, rect.top - menuHeight - 4) : (rect.bottom + 4);
            this.menuPos = { top: top + 'px', left: left + 'px' };
            this.activeMenu = item;
        },
        closeMenu() {
            this.activeMenu = null;
        }
    };
}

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
        confirmButtonColor: '#0891b2',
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
        confirmButtonColor: '#0891b2',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });

    return false;
}
</script>
@endpush
