@extends('tenant.layouts.app')

@section('title', __('Automation Execution Logs'))

@section('content')
<div class="space-y-3" x-data="automationLogsManager()" @scroll.window="closeMenu()" @resize.window="closeMenu()" @keydown.escape.window="closeMenu()">
    {{-- Header Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-history"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Automation Execution Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.automation.export') }}"
               class="h-[32px] sm:h-[34px] px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-file-csv text-slate-500 text-xs"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>

            {{-- FIX: safe confirm via data-confirm --}}
            <form action="{{ route('tenant.settings.automation.logs.clear') }}"
                  method="POST"
                  data-confirm="{{ __('Clear all automation logs?') }}"
                  onsubmit="return confirmLogDelete(event, this, this.dataset.confirm)">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full h-[32px] sm:h-[34px] px-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-rose-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-trash-alt text-rose-600 text-xs"></i>
                    <span>{{ __('Clear Logs') }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Compact KPI Strip (6 Real Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Runs') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">{{ number_format($stats['total'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-list"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Success') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">{{ number_format($stats['success'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Failed') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block">{{ number_format($stats['failed'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-xmark"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Cron') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">{{ number_format($stats['cron'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Manual') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ number_format($stats['manual'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-hand-pointer"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Last Run') }}</span>
                <span class="text-[11px] font-bold font-mono text-slate-700 leading-tight block truncate">{{ $stats['last_run'] ?? '—' }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-history"></i>
            </div>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <x-owner.filter-toolbar
        action="{{ route('tenant.settings.automation.logs') }}"
        reset-url="{{ route('tenant.settings.automation.logs') }}"
        form-id="tenant-automation-logs-filter"
        :show-more-button="false"
        :single-line="true"
        :search-value="$search ?? ''">
        <x-slot:primary>
            <label class="w-full md:w-0 md:flex-1 md:min-w-56">
                <span class="sr-only">{{ __('Search automation logs') }}</span>
                <input type="search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('Search task or summary...') }}"
                       aria-label="{{ __('Search automation logs') }}"
                       class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </label>
            <select name="status" aria-label="{{ __('Status') }}" class="w-full md:w-40 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">{{ __('All Status') }}</option>
                <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>{{ __('Success') }}</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>{{ __('Failed') }}</option>
            </select>
            <select name="trigger" aria-label="{{ __('Trigger') }}" class="w-full md:w-40 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">{{ __('All Triggers') }}</option>
                <option value="cron" {{ request('trigger') === 'cron' ? 'selected' : '' }}>{{ __('Cron') }}</option>
                <option value="manual_admin" {{ request('trigger') === 'manual_admin' ? 'selected' : '' }}>{{ __('Manual Admin') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full md:w-32 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @foreach([10, 15, 25, 50, 100] as $size)
                    <option value="{{ $size }}" {{ (int) ($perPage ?? 15) === $size ? 'selected' : '' }}>{{ $size }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Logs Table --}}
    <div class="bg-white rounded-md border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center w-10 no-sort">#</th>
                        <th class="text-center">{{ __('Time') }}</th>
                        <th class="text-center">{{ __('Task') }}</th>
                        <th class="text-center">{{ __('Trigger') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Duration') }}</th>
                        <th class="text-center">{{ __('Summary') }}</th>
                        <th class="text-center w-12 no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $idx => $log)
                        @php
                            $triggerLabel = $log->triggered_by ? ucwords(str_replace('_', ' ', (string) $log->triggered_by)) : '—';
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $logs->firstItem() + $idx }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->created_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $log->task_name }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-medium">{{ $triggerLabel }}</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                @if($log->status === 'success')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">{{ __('Success') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">{{ __('Failed') }}</span>
                                @endif
                            </td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $log->duration_ms ?? 0 }} ms</td>
                            <td class="text-left text-slate-600 whitespace-nowrap max-w-[280px] truncate" title="{{ $log->output_summary }}">{{ $log->output_summary }}</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu({ id: {{ $log->id }}, deleteUrl: @js(route('tenant.settings.automation.logs.delete', $log->id)), task: @js($log->task_name) }, $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-slate-400">{{ __('No automation execution logs found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-3 py-2 border-t border-slate-200/80">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="activeMenu"
         x-cloak
         @click.away="closeMenu()"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         class="fixed z-50 w-44 bg-white rounded-lg shadow-xl border border-slate-200 py-1 text-xs">
        <div class="px-2.5 py-1 border-b border-slate-100 bg-slate-50/70">
            <span class="text-[10px] font-bold text-slate-500 truncate block" x-text="activeMenu?.task || ''"></span>
        </div>
        <div class="p-1">
            <form :action="activeMenu?.deleteUrl || '#'"
                  method="POST"
                  data-confirm="{{ __('Delete this log?') }}"
                  onsubmit="return confirmLogDelete(event, this, this.dataset.confirm)">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-rose-50 text-rose-600 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-trash-alt text-[10px] w-4 text-center"></i>
                    <span>{{ __('Delete') }}</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function automationLogsManager() {
    return {
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', left: 'auto', right: 'auto' },
        closeMenu() {
            this.activeMenu = null;
        },
        toggleMenu(item, event) {
            if (this.activeMenu && this.activeMenu.id === item.id) {
                this.closeMenu();
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            this.menuPos = {
                top: spaceBelow < 120 ? 'auto' : `${rect.bottom + 4}px`,
                bottom: spaceBelow < 120 ? `${window.innerHeight - rect.top + 4}px` : 'auto',
                right: `${Math.max(8, window.innerWidth - rect.right)}px`,
                left: 'auto',
            };
            this.activeMenu = item;
        }
    };
}

function confirmLogDelete(event, form, title) {
    event.preventDefault();
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: title,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: '{{ __("Yes, delete") }}',
            cancelButtonText: '{{ __("Cancel") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    } else if (confirm(title)) {
        form.submit();
    }
    return false;
}
</script>
@endpush
