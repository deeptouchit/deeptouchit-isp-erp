@extends('tenant.layouts.app')

@section('title', __('WhatsApp Logs') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3">

    {{-- 1. Compact Header Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fab fa-whatsapp"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('WhatsApp Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.settings.whatsapp.index') }}" class="h-[34px] px-3 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-qrcode text-[11px]"></i>
                <span>{{ __('WhatsApp Gateway') }}</span>
            </a>
            <a href="{{ route('tenant.settings.sms-logs') }}" class="h-[34px] px-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-comment-sms text-[11px]"></i>
                <span>{{ __('SMS Logs') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Total') }}</div>
                <div class="text-sm font-bold font-mono text-slate-800 truncate">{{ number_format($stats['total']) }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fab fa-whatsapp text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Sent') }}</div>
                <div class="text-sm font-bold font-mono text-emerald-600 truncate">{{ number_format($stats['sent']) }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Failed') }}</div>
                <div class="text-sm font-bold font-mono text-rose-600 truncate">{{ number_format($stats['failed']) }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-xmark text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Skipped') }}</div>
                <div class="text-sm font-bold font-mono text-amber-600 truncate">{{ number_format($stats['skipped']) }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-forward text-xs"></i>
            </div>
        </div>
    </div>

    {{-- 3. Filter Toolbar --}}
    <form method="GET" action="{{ route('tenant.settings.whatsapp-logs') }}" class="bg-white rounded-md border border-slate-200 shadow-xs p-2.5 space-y-2">
        <div class="flex flex-col md:flex-row md:items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search phone, event or message...') }}" class="flex-1 h-[34px] px-2.5 text-xs rounded-md border border-slate-300 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
            <div class="grid grid-cols-2 md:flex items-center gap-2">
                <select name="status" class="h-[34px] px-2.5 text-xs rounded-md border border-slate-300 bg-white">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach(['sent', 'failed', 'skipped', 'queued'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <select name="event_type" class="h-[34px] px-2.5 text-xs rounded-md border border-slate-300 bg-white">
                    <option value="">{{ __('All Events') }}</option>
                    @foreach($eventTypes as $ev)
                        <option value="{{ $ev }}" {{ request('event_type') === $ev ? 'selected' : '' }}>{{ $ev }}</option>
                    @endforeach
                </select>
                <select name="per_page" class="h-[34px] px-2.5 text-xs rounded-md border border-slate-300 bg-white">
                    @foreach([10, 20, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ (int) $perPage === $pp ? 'selected' : '' }}>{{ $pp }} / {{ __('page') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 md:flex items-center gap-2">
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="h-[34px] px-2 text-xs rounded-md border border-slate-300 bg-white">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="h-[34px] px-2 text-xs rounded-md border border-slate-300 bg-white">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap">{{ __('Filter') }}</button>
                <a href="{{ route('tenant.settings.whatsapp-logs') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center whitespace-nowrap">{{ __('Reset') }}</a>
            </div>
        </div>
    </form>

    {{-- 4. WhatsApp Logs Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center font-semibold">{{ __('Time') }}</th>
                        <th class="text-center font-semibold">{{ __('Customer') }}</th>
                        <th class="text-center font-semibold">{{ __('Phone') }}</th>
                        <th class="text-center font-semibold">{{ __('Event') }}</th>
                        <th class="text-center font-semibold">{{ __('Message') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="text-center font-semibold">{{ __('Error') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-center font-mono whitespace-nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('d M Y, h:i A') }}</td>
                            <td class="text-left whitespace-nowrap">{{ $log->customer?->name ?: '—' }}</td>
                            <td class="text-center font-mono whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="text-center whitespace-nowrap">{{ $log->event_type }}</td>
                            <td class="text-left whitespace-nowrap max-w-[300px] truncate" title="{{ $log->message }}">{{ \Illuminate\Support\Str::limit($log->message, 65) }}</td>
                            <td class="text-center whitespace-nowrap">
                                @php
                                    $badge = match($log->status) {
                                        'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'skipped' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge }}">{{ ucfirst($log->status) }}</span>
                            </td>
                            <td class="text-left whitespace-nowrap max-w-[200px] truncate text-rose-600" title="{{ $log->error_message }}">{{ $log->error_message ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-xs text-slate-400">{{ __('No WhatsApp logs found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-3 py-2 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
