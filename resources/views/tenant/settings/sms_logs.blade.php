@extends('tenant.layouts.app')

@section('title', __('SMS Logs') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3" x-data="logTableDrawer()" @scroll.window="closeMenu()" @resize.window="closeMenu()" @keydown.escape.window="closeMenu(); detailModal = null;">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-comment-sms"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('SMS Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.settings.sms-gateway') }}" class="h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-sliders text-[10px]"></i>
                <span>{{ __('SMS Templates') }}</span>
            </a>
            <a href="{{ route('tenant.settings.whatsapp-logs') }}" class="h-[34px] px-2.5 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fab fa-whatsapp text-[11px]"></i>
                <span>{{ __('WhatsApp Logs') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. Standard Compact KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total SMS') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">{{ number_format($stats['total']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-envelope"></i>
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
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Parts') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">{{ number_format($stats['parts']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
        </div>
    </div>

    {{-- 3. Shared Filter Toolbar (3 filters <= 4, so no More Filters drawer per AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.sms-logs')"
        :reset-url="route('tenant.settings.sms-logs')"
        form-id="tenant-sms-logs-filter"
        :show-more-button="false"
        :search-placeholder="__('Search phone, type or message...')"
        :search-value="request('search', '')"
        :per-page="$perPage"
        :per-page-options="[10, 20, 50, 100]"
    >
        <x-slot:primary>
            <select name="status" aria-label="{{ __('Status') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">{{ __('All Status') }}</option>
                @foreach(['sent', 'delivered', 'failed', 'pending'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            <input type="date" name="date_to" value="{{ request('date_to') }}" aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- 4. Standard Master Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        <th class="text-center">{{ __('Time') }}</th>
                        <th class="text-center">{{ __('Phone') }}</th>
                        <th class="text-center">{{ __('Sender ID') }}</th>
                        <th class="text-center">{{ __('Type') }}</th>
                        <th class="text-center">{{ __('Message') }}</th>
                        <th class="text-center">{{ __('Chars') }}</th>
                        <th class="text-center">{{ __('Parts') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Error') }}</th>
                        <th class="w-12 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $idx => $log)
                        @php
                            $typeLabel = $log->sms_type ? ucwords(str_replace('_', ' ', (string) $log->sms_type)) : '—';
                            $badge = match($log->status) {
                                'sent', 'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                            $errDecoded = is_string($log->error_message) ? json_decode($log->error_message, true) : null;
                            $errSummary = is_array($errDecoded)
                                ? ($errDecoded['error_message'] ?? $log->error_message)
                                : ($log->error_message ?: '—');
                            $payload = [
                                'title' => $log->recipient_phone,
                                'time' => $log->created_at?->format('d M Y, h:i A') ?? '—',
                                'meta' => __('Sender ID') . ': ' . ($log->sender_id ?: '—') . ' · ' . $typeLabel . ' · ' . ucfirst((string) $log->status),
                                'message' => $log->message_body ?: '—',
                                'error' => $log->error_message ?: '',
                            ];
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $logs->firstItem() + $idx }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->created_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            <td class="text-center font-mono text-slate-800 whitespace-nowrap">{{ $log->recipient_phone }}</td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $log->sender_id ?: '—' }}</td>
                            <td class="text-center text-slate-700 whitespace-nowrap">{{ $typeLabel }}</td>
                            <td class="text-left text-slate-700 whitespace-nowrap max-w-[260px] truncate" title="{{ $log->message_body }}">{{ \Illuminate\Support\Str::limit($log->message_body, 55) }}</td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $log->character_count ?? 0 }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->parts_count ?? 1 }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badge }}">{{ ucfirst((string) $log->status) }}</span>
                            </td>
                            <td class="text-left whitespace-nowrap max-w-[200px] truncate text-rose-600" title="{{ $log->error_message }}">{{ \Illuminate\Support\Str::limit((string) $errSummary, 40) }}</td>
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
                            <td colspan="11" class="text-center py-6 text-xs text-slate-400">{{ __('No SMS logs found.') }}</td>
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
                <h3 class="text-xs font-bold text-slate-800">{{ __('SMS Log Details') }}</h3>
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
