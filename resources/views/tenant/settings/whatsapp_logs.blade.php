@extends('tenant.layouts.app')

@section('title', __('WhatsApp Logs') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
@php
    $activeMoreCount = collect([request('date_from'), request('date_to')])->filter(fn ($v) => filled($v))->count();
    $isMoreOpen = $activeMoreCount > 0;
@endphp
<div class="space-y-3">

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

    {{-- 3. Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.whatsapp-logs')"
        :reset-url="route('tenant.settings.whatsapp-logs')"
        form-id="tenant-whatsapp-logs-filter"
        :search-placeholder="__('Search phone, event or message...')"
        :search-value="request('search', '')"
        :active-more-count="$activeMoreCount"
        :show-more-open="$isMoreOpen"
        :per-page="$perPage"
        :per-page-options="[10, 20, 50, 100]"
    >
        <x-slot:primary>
            <select name="status" aria-label="{{ __('Status') }}" class="w-full md:w-40 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach(['sent', 'failed', 'skipped', 'queued'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="event_type" aria-label="{{ __('Event Type') }}" class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">{{ __('All Events') }}</option>
                @foreach($eventTypes as $ev)
                    <option value="{{ $ev }}" {{ request('event_type') === $ev ? 'selected' : '' }}>{{ $ev }}</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <label class="flex items-center gap-1.5 text-xs text-slate-600">
                <span class="whitespace-nowrap">{{ __('From') }}</span>
                <input type="date" name="date_from" value="{{ request('date_from') }}" aria-label="{{ __('Filter From Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </label>
            <label class="flex items-center gap-1.5 text-xs text-slate-600">
                <span class="whitespace-nowrap">{{ __('To') }}</span>
                <input type="date" name="date_to" value="{{ request('date_to') }}" aria-label="{{ __('Filter To Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </label>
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
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $idx => $log)
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $logs->firstItem() + $idx }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('d M Y, h:i A') }}</td>
                            <td class="text-left text-slate-800 font-medium whitespace-nowrap">{{ $log->customer?->name ?: '—' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="text-center text-slate-700 whitespace-nowrap">{{ $log->event_type }}</td>
                            <td class="text-left text-slate-700 whitespace-nowrap max-w-[300px] truncate" title="{{ $log->message }}">{{ \Illuminate\Support\Str::limit($log->message, 65) }}</td>
                            <td class="text-center whitespace-nowrap">
                                @php
                                    $badge = match($log->status) {
                                        'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'skipped' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badge }}">{{ ucfirst($log->status) }}</span>
                            </td>
                            <td class="text-left whitespace-nowrap max-w-[200px] truncate text-rose-600" title="{{ $log->error_message }}">{{ $log->error_message ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-xs text-slate-400">{{ __('No WhatsApp logs found.') }}</td>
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
</div>
@endsection
