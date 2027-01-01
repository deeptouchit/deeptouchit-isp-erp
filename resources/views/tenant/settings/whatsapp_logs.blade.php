@extends('tenant.layouts.app')

@section('title', __('WhatsApp Logs') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3" x-data="logTableDrawer()" @scroll.window="closeMenu()" @resize.window="closeMenu()" @keydown.escape.window="closeMenu(); detailModal = null;">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fab fa-whatsapp"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('WhatsApp Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.settings.whatsapp.index') }}" class="h-[34px] px-2.5 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-qrcode text-[10px]"></i>
                <span>{{ __('WhatsApp Gateway') }}</span>
            </a>
            <a href="{{ route('tenant.settings.sms-logs') }}" class="h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-comment-sms text-[10px]"></i>
                <span>{{ __('SMS Logs') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. Standard Compact KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">{{ number_format($stats['total']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fab fa-whatsapp"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Sent') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">{{ number_format($stats['sent']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Failed') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block">{{ number_format($stats['failed']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-xmark"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Skipped') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 leading-tight block">{{ number_format($stats['skipped']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-forward"></i>
            </div>
        </div>
    </div>

    {{-- 3. Shared Filter Toolbar (6 controls > 4: search + status + event_type + per_page, secondary: date_from + date_to) --}}
    @php
        $waActiveMoreCount = (request()->filled('date_from') ? 1 : 0) + (request()->filled('date_to') ? 1 : 0);
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.settings.whatsapp-logs')"
        :reset-url="route('tenant.settings.whatsapp-logs')"
        form-id="tenant-whatsapp-logs-filter"
        :show-more-button="true"
        :show-more-open="$waActiveMoreCount > 0"
        :active-more-count="$waActiveMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-0 md:min-w-[220px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none transition-colors"
                   :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="text"
                       name="search"
                       x-model="searchQuery"
                       aria-label="{{ __('Search phone, event or message') }}"
                       placeholder="{{ __('Search phone, event or message...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition placeholder:text-slate-400"
                       autocomplete="off">
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 p-0.5 text-xs transition cursor-pointer"
                        aria-label="{{ __('Clear Search') }}">
                    <i class="fas fa-times-circle" aria-hidden="true"></i>
                </button>
            </div>
            <select name="status"
                    aria-label="{{ __('Status') }}"
                    onchange="this.form.submit()"
                    class="w-full md:w-32 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition cursor-pointer">
                <option value="">{{ __('All Status') }}</option>
                @foreach(['sent', 'failed', 'skipped', 'queued'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="event_type"
                    aria-label="{{ __('Event Type') }}"
                    onchange="this.form.submit()"
                    class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition cursor-pointer">
                <option value="">{{ __('All Events') }}</option>
                @foreach($eventTypes as $ev)
                    <option value="{{ $ev }}" {{ request('event_type') === $ev ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', (string) $ev)) }}</option>
                @endforeach
            </select>
            <select name="per_page"
                    aria-label="{{ __('Per page') }}"
                    onchange="this.form.submit()"
                    class="w-full md:w-24 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition cursor-pointer">
                @foreach([10, 20, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ (int) $perPage === $pp ? 'selected' : '' }}>{{ __(':count / page', ['count' => $pp]) }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <div class="w-full sm:w-40 relative">
                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[9px] uppercase font-bold text-slate-400 pointer-events-none">{{ __('From') }}</span>
                <input type="date"
                       name="date_from"
                       value="{{ request('date_from') }}"
                       aria-label="{{ __('From Date') }}"
                       title="{{ __('From Date') }}"
                       class="w-full h-[34px] pl-11 pr-2 bg-slate-50 border border-slate-200 rounded-md text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition">
            </div>
            <div class="w-full sm:w-40 relative">
                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[9px] uppercase font-bold text-slate-400 pointer-events-none">{{ __('To') }}</span>
                <input type="date"
                       name="date_to"
                       value="{{ request('date_to') }}"
                       aria-label="{{ __('To Date') }}"
                       title="{{ __('To Date') }}"
                       class="w-full h-[34px] pl-8 pr-2 bg-slate-50 border border-slate-200 rounded-md text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition">
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. Standard Master Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        <th class="text-center">{{ __('Time') }}</th>
                        <th class="text-center">{{ __('Customer') }}</th>
                        <th class="text-center">{{ __('Phone') }}</th>
                        <th class="text-center">{{ __('Event') }}</th>
                        <th class="text-center">{{ __('Message') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Error') }}</th>
                        <th class="w-12 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $idx => $log)
                        @php
                            $eventLabel = $log->event_type ? ucwords(str_replace('_', ' ', (string) $log->event_type)) : '—';
                            $badge = match($log->status) {
                                'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'skipped' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                            $payload = [
                                'title' => $log->phone,
                                'time' => ($log->sent_at ?? $log->created_at)?->format('d M Y, h:i A') ?? '—',
                                'meta' => ($log->customer?->name ?: '—') . ' · ' . $eventLabel . ' · ' . ucfirst((string) $log->status),
                                'message' => $log->message ?: '—',
                                'error' => $log->error_message ?: '',
                            ];
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $logs->firstItem() + $idx }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('d M Y, h:i A') ?? '—' }}</td>
                            <td class="text-left text-slate-800 font-medium whitespace-nowrap">{{ $log->customer?->name ?: '—' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="text-center text-slate-700 whitespace-nowrap">{{ $eventLabel }}</td>
                            <td class="text-left text-slate-700 whitespace-nowrap max-w-[260px] truncate" title="{{ $log->message }}">{{ \Illuminate\Support\Str::limit($log->message, 55) }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badge }}">{{ ucfirst((string) $log->status) }}</span>
                            </td>
                            <td class="text-left whitespace-nowrap max-w-[200px] truncate text-rose-600" title="{{ $log->error_message }}">{{ $log->error_message ?: '—' }}</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu(@js($payload), $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-6 text-xs text-slate-400">{{ __('No WhatsApp logs found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/50">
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
            <span class="text-[10px] font-bold font-mono text-slate-500 truncate block" x-text="activeMenu?.title || ''"></span>
        </div>
        <div class="p-1">
            <button type="button"
                    @click="detailModal = activeMenu; closeMenu();"
                    class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-slate-100 text-slate-700 font-medium flex items-center gap-2 cursor-pointer">
                <i class="fas fa-eye text-[10px] text-cyan-600 w-4 text-center"></i>
                <span>{{ __('View Details') }}</span>
            </button>
        </div>
    </div>

    {{-- Light Details Modal --}}
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40" @click.self="detailModal = null">
        <div class="bg-white rounded-lg border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-slate-800">{{ __('WhatsApp Log Details') }}</h3>
                <button type="button" @click="detailModal = null" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-500 inline-flex items-center justify-center cursor-pointer" aria-label="{{ __('Close') }}">
                    <i class="fas fa-times text-[11px]"></i>
                </button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span class="font-mono font-semibold text-slate-800" x-text="detailModal?.title"></span>
                    <span class="font-mono" x-text="detailModal?.time"></span>
                </div>
                <div class="text-[11px] text-slate-600" x-text="detailModal?.meta"></div>
                <div class="p-3 rounded-md bg-slate-50 border border-slate-200 text-slate-800 whitespace-pre-wrap break-words" x-text="detailModal?.message"></div>
                <template x-if="detailModal?.error">
                    <div class="p-3 rounded-md bg-rose-50 border border-rose-200 text-rose-700 font-mono text-[11px] whitespace-pre-wrap break-words" x-text="detailModal?.error"></div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function logTableDrawer() {
    return {
        activeMenu: null,
        detailModal: null,
        menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
        toggleMenu(item, event) {
            if (this.activeMenu && this.activeMenu.title === item.title && this.activeMenu.time === item.time) {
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
        },
        closeMenu() {
            this.activeMenu = null;
        }
    };
}
</script>
@endpush
