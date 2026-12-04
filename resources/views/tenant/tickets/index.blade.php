@extends('tenant.layouts.app')

@section('title', (auth()->user()?->reseller_id !== null ? (__('Support Tickets')) : (__('Helpdesk & Support Inquiries') . ' - ' . ($tenant->company_name ?? $tenant->name))))

@push('styles')
@if(auth()->user()?->reseller_id !== null)
{{-- Page-specific CSS --}}
@endif
@if(auth()->user()?->reseller_id === null)
{{-- Page Specific Styles --}}
@endif
@endpush

@section('content')
@if(auth()->user()?->reseller_id !== null)
<div class="space-y-3" x-data="ticketManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A: Icon + Title + Action buttons ONLY) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-headset"></i>
            </div>
            <h1 class="text-sm font-bold text-slate-800 tracking-tight">{{ __('Support Tickets') }}</h1>
        </div>
        @php
            $tktUser = auth()->user();
            $tktCanExport = $tktUser && ($tktUser->hasPermission('support.tickets_export') || $tktUser->hasPermission('support.tickets'));
            $tktCanCreate = $tktUser && $tktUser->hasPermission('support.tickets_create');
        @endphp
        <div class="grid grid-cols-3 sm:flex items-center gap-1.5 sm:gap-2">
            @if($tktCanExport)
            <a href="{{ route('tenant.tickets.print', $reportQuery) }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-print text-slate-500 text-xs"></i>
                <span>{{ __('Print Statement') }}</span>
            </a>
            <a href="{{ route('tenant.tickets.export', $reportQuery) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-file-csv text-slate-500 text-xs"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            @endif
            @if($tktCanCreate)
            <button type="button" @click="openCreateModal = true" class="px-3.5 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-plus text-xs"></i>
                <span>{{ __('Create Ticket') }}</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">

        {{-- Card 1: Total Tickets --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('All Tickets') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 leading-tight block">
                    {{ number_format($stats['total']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-ticket"></i>
            </div>
        </div>

        {{-- Card 2: Open Tickets --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Open') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block">
                    {{ number_format($stats['open']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-folder-open"></i>
            </div>
        </div>

        {{-- Card 3: In Progress --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('In Progress') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-600 leading-tight block">
                    {{ number_format($stats['in_progress']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-spinner"></i>
            </div>
        </div>

        {{-- Card 4: Answered --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Answered') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">
                    {{ number_format($stats['answered']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-reply-all"></i>
            </div>
        </div>

        {{-- Card 5: Urgent Issues --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Urgent') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-600 leading-tight block">
                    {{ number_format($stats['urgent']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bolt"></i>
            </div>
        </div>

        {{-- Card 6: Closed Tickets --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Closed') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-500 leading-tight block">
                    {{ number_format($stats['closed']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-500 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

    </div>

    @php $moreCount = (int) ($priority !== 'all'); @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.tickets.index')"
        :reset-url="route('tenant.tickets.index')"
        form-id="reseller-tickets-filter-form"
        :show-more-button="true"
        :show-more-open="$moreCount > 0"
        :active-more-count="$moreCount"
        :search-value="$search">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none"
                   :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ $search }}" x-model="searchQuery" aria-label="{{ __('Search') }}"
                       placeholder="{{ __('Search ticket number or subject') }}"
                       class="h-[34px] w-full pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak aria-label="{{ __('Clear Search') }}"
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').requestSubmit())"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <select name="department" aria-label="{{ __('Department') }}" class="h-[34px] w-full md:w-36 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                <option value="all">{{ __('All Departments') }}</option>
                @foreach($departments as $value => $label)
                    <option value="{{ $value }}" @selected($department === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="{{ __('Status') }}" class="h-[34px] w-full md:w-32 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                @foreach(['all' => 'All Status', 'open' => 'Open Tickets', 'in_progress' => 'In Progress', 'answered' => 'Answered', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="{{ __('Rows per page') }}" onchange="this.form.requestSubmit()" class="h-[34px] w-full md:w-28 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                @foreach($pageSizes as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ __(':count / page', ['count' => $size]) }}</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="priority" aria-label="{{ __('Priority') }}" class="h-[34px] w-full sm:w-40 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                @foreach(['all' => 'All Priorities', 'urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $value => $label)
                    <option value="{{ $value }}" @selected($priority === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE (AGENTS.md Rule 2.D: Max 5-7 Minimal Columns) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th scope="col" class="text-center font-semibold w-10 no-sort">#</th>
                        <th scope="col" class="text-center font-semibold w-28">{{ __('Ticket ID') }}</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Subject') }}</th>
                        <th scope="col" class="text-center font-semibold w-32">{{ __('Department') }}</th>
                        <th scope="col" class="text-center font-semibold w-24">{{ __('Priority') }}</th>
                        <th scope="col" class="text-center font-semibold w-24">{{ __('Status') }}</th>
                        <th scope="col" class="text-center font-semibold w-16 no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-500">
                                {{ $tickets->firstItem() + $loop->index }}
                            </td>

                            <!-- 2. Ticket ID -->
                            <td class="text-center font-mono font-bold text-cyan-700">
                                <a href="{{ route('tenant.tickets.show', $ticket->id) }}" class="hover:underline">
                                    {{ $ticket->ticket_number }}
                                </a>
                            </td>

                            <!-- 3. Subject (Single data) -->
                            <td class="font-semibold text-slate-800">
                                <a href="{{ route('tenant.tickets.show', $ticket->id) }}" class="hover:text-purple-700 transition">
                                    {{ $ticket->subject }}
                                </a>
                            </td>

                            <!-- 4. Department -->
                            <td class="text-left text-slate-600">
                                {{ __($departments[$ticket->department] ?? ucfirst($ticket->department ?? 'general')) }}
                            </td>

                            <!-- 5. Priority -->
                            <td class="text-center">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $ticket->priority_badge_color }}">
                                    {{ __(ucwords(str_replace('_', ' ', $ticket->priority))) }}
                                </span>
                            </td>

                            <!-- 6. Status -->
                            <td class="text-center">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $ticket->status_badge_color }}">
                                    {{ __(ucwords(str_replace('_', ' ', $ticket->status))) }}
                                </span>
                            </td>

                            <!-- 7. Action: Global Floating 3-Dot Menu (AGENTS.md Rule 2.E) -->
                            <td class="text-center">
                                <button type="button"
                                        @click.stop="toggleMenu(@js([
                                            'id' => $ticket->id,
                                            'showUrl' => route('tenant.tickets.show', $ticket->id),
                                            'closeUrl' => $ticket->isOpen() ? route('tenant.tickets.close', $ticket->id) : null,
                                        ]), $event)"
                                        aria-label="{{ __('Ticket actions') }}"
                                        class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition flex items-center justify-center mx-auto cursor-pointer">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">
                                <i class="fas fa-headset text-3xl mb-2 block text-slate-300"></i>
                                <p class="font-semibold text-slate-700">{{ __('No support tickets match your filters.') }}</p>
                                <button type="button" @click="openCreateModal = true" class="mt-2 text-xs font-semibold text-cyan-700 hover:underline">{{ __('Create Ticket') }}</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($tickets->hasPages())
            <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between text-xs">
                <div>
                    {{ __('Showing :first to :last of :total tickets', ['first' => $tickets->firstItem(), 'last' => $tickets->lastItem(), 'total' => $tickets->total()]) }}
                </div>
                <div>
                    {{ $tickets->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu"
         @click.outside="activeMenu = null"
         class="fixed z-50 bg-white rounded-lg border border-slate-200 shadow-xl py-1 w-44 text-xs space-y-0.5"
         :style="menuPos"
         style="display: none;"
         x-cloak>
        <a :href="activeMenu?.showUrl" class="flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 hover:text-cyan-600">
            <i class="fas fa-comments w-4 text-cyan-600" aria-hidden="true"></i>{{ __('View Thread') }}
        </a>
        <form x-show="activeMenu?.closeUrl" :action="activeMenu?.closeUrl" method="POST"
              @submit="if (!confirm(@js(__('Mark this support ticket as closed?')))) $event.preventDefault()">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-rose-600 hover:bg-rose-50 text-left">
                <i class="fas fa-check-circle w-4" aria-hidden="true"></i>{{ __('Close Ticket') }}
            </button>
        </form>
    </div>

    {{-- 6. CREATE NEW TICKET MODAL (AGENTS.md Rule 3: Natural Soft Modal) --}}
    <div x-show="openCreateModal"
         @keydown.escape.window="openCreateModal = false; activeMenu = null"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50"
         style="display: none;"
         x-cloak>

        <div role="dialog" aria-modal="true" aria-labelledby="create-ticket-title"
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl max-h-[calc(100dvh-2rem)] overflow-y-auto"
             @click.outside="openCreateModal = false">

            <!-- Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div>
                        <h3 id="create-ticket-title" class="text-xs font-semibold text-slate-800">{{ __('Open Support Ticket') }}</h3>
                    </div>
                </div>
                <button type="button" @click="openCreateModal = false" aria-label="{{ __('Close') }}" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body Form -->
            <form action="{{ route('tenant.tickets.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-4 space-y-3">
                    <!-- Subject -->
                    <div>
                        <label for="subject" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Subject') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="subject"
                               name="subject"
                               required
                               maxlength="255" value="{{ old('subject') }}"
                               class="w-full border @error('subject') border-rose-400 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                            @error('subject') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <!-- Department & Priority -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="modal_department" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Department') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="modal_department" name="department" required class="w-full border @error('department') border-rose-400 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                                @foreach(collect($departments)->only(['technical', 'billing', 'network', 'package', 'general']) as $value => $label)
                                    <option value="{{ $value }}" @selected(old('department') === $value)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                            @error('department') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="modal_priority" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Priority') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="modal_priority" name="priority" required class="w-full border @error('priority') border-rose-400 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                                <option value="medium" @selected(old('priority', 'medium') === 'medium')>{{ __('Medium') }}</option>
                                <option value="high" @selected(old('priority', 'medium') === 'high')>{{ __('High') }}</option>
                                <option value="urgent" @selected(old('priority', 'medium') === 'urgent')>{{ __('Urgent') }}</option>
                                <option value="low" @selected(old('priority', 'medium') === 'low')>{{ __('Low') }}</option>
                            </select>
                            @error('priority') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Detailed Message -->
                    <div>
                        <label for="modal_message" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Issue Description') }} <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="modal_message"
                                  name="message"
                                  rows="4"
                                  required
                                  maxlength="5000"
                                  class="w-full border @error('message') border-rose-400 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">{{ old('message') }}</textarea>
                            @error('message') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <!-- File Attachment -->
                    <div>
                        <label for="modal_attachment" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Attachment (Screenshot / Log)') }}
                        </label>
                        <input type="file"
                               id="modal_attachment"
                               name="attachment" accept=".jpg,.jpeg,.png,.pdf,.txt,.log,.zip"
                               class="w-full border @error('attachment') border-rose-400 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-[10px] file:font-semibold file:bg-purple-100 file:text-purple-700">
                            @error('attachment') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="openCreateModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                        {{ __('Submit Ticket') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@else
<div class="space-y-3" x-data="ticketPageManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-headset"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Support Tickets') }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            {{-- Refresh Button --}}
            <a href="{{ route('tenant.tickets.index') }}" 
               class="h-[32px] sm:h-[34px] bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-medium text-[11px] sm:text-xs px-2.5 sm:px-3 py-0 rounded-lg shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-rotate text-slate-500 text-[11px]"></i>
                <span class="truncate">{{ __('Refresh') }}</span>
            </a>

            @if(auth()->user()?->hasPermission('support.tickets_create'))
            {{-- Create Ticket Primary Button --}}
            <a href="{{ route('tenant.tickets.create') }}" 
               class="h-[32px] sm:h-[34px] bg-blue-600 hover:bg-blue-700 text-white font-medium text-[11px] sm:text-xs px-2.5 sm:px-3.5 py-0 rounded-lg shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[11px]"></i>
                <span class="truncate">{{ __('Open New Ticket') }}</span>
            </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Support Tickets --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Tickets') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">
                    {{ number_format($stats['total']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-ticket"></i>
            </div>
        </div>

        {{-- Card 2: Open / Unresolved --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Open / New') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block truncate">
                    {{ number_format($stats['open']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-folder-open"></i>
            </div>
        </div>

        {{-- Card 3: In Progress / NOC --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('In Progress') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block truncate">
                    {{ number_format($stats['in_progress']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-spinner"></i>
            </div>
        </div>

        {{-- Card 4: Answered / Awaiting --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Answered') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">
                    {{ number_format($stats['answered']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-comments"></i>
            </div>
        </div>

        {{-- Card 5: High & Urgent Escalations --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Urgent / High') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $stats['urgent'] > 0 ? 'text-rose-600' : 'text-slate-700' }} leading-tight block truncate">
                    {{ number_format($stats['urgent']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ $stats['urgent'] > 0 ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-fire"></i>
            </div>
        </div>

        {{-- Card 6: Resolved & Closed --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Resolved / Closed') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">
                    {{ number_format($stats['closed']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (Customer-Standard 2-Tier Filter System - Rule 2.C) --}}
    @php
        $isMoreOpen = (request()->filled('department') && request('department') !== 'all')
            || (request()->filled('priority') && request('priority') !== 'all');
        $activeMoreCount = 0;
        if (request()->filled('department') && request('department') !== 'all') $activeMoreCount++;
        if (request()->filled('priority') && request('priority') !== 'all') $activeMoreCount++;
    @endphp

    <x-owner.filter-toolbar
        :action="route('tenant.tickets.index')"
        :reset-url="route('tenant.tickets.index')"
        form-id="tenant-tickets-filter-form"
        :show-more-button="true"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" value="{{ request('search', '') }}" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search by ticket #, issue subject...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="status" aria-label="{{ __('Status') }}" onchange="this.form.submit()" class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-blue-500 focus:outline-hidden transition flex-shrink-0">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>{{ __('All Statuses') }}</option>
                <option value="open" {{ $status === 'open' ? 'selected' : '' }}>{{ __('Active / Open') }}</option>
                <option value="in_progress" {{ $status === 'in_progress' ? 'selected' : '' }}>{{ __('In Progress') }}</option>
                <option value="answered" {{ $status === 'answered' ? 'selected' : '' }}>{{ __('Answered') }}</option>
                <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>{{ __('Resolved') }}</option>
                <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>{{ __('Closed') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                @foreach([15, 20, 30, 50, 100, 250] as $size)
                    <option value="{{ $size }}" {{ (int)$perPage === $size ? 'selected' : '' }}>{{ $size }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <select name="department" aria-label="{{ __('Department') }}" onchange="this.form.submit()" class="w-full sm:w-52 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-blue-500 focus:outline-hidden transition">
                <option value="all">{{ __('All Departments') }}</option>
                <option value="technical" {{ $department === 'technical' ? 'selected' : '' }}>{{ __('Technical & NOC') }}</option>
                <option value="billing" {{ $department === 'billing' ? 'selected' : '' }}>{{ __('Billing & Accounts') }}</option>
                <option value="sms_gateway" {{ $department === 'sms_gateway' ? 'selected' : '' }}>{{ __('SMS Gateway API') }}</option>
                <option value="payment_gateway" {{ $department === 'payment_gateway' ? 'selected' : '' }}>{{ __('Payment Gateway') }}</option>
                <option value="general" {{ $department === 'general' ? 'selected' : '' }}>{{ __('General Support') }}</option>
            </select>

            <select name="priority" aria-label="{{ __('Priority') }}" onchange="this.form.submit()" class="w-full sm:w-48 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-blue-500 focus:outline-hidden transition">
                <option value="all">{{ __('All Priorities') }}</option>
                <option value="urgent" {{ $priority === 'urgent' ? 'selected' : '' }}>🔥 {{ __('Urgent Escalation') }}</option>
                <option value="high" {{ $priority === 'high' ? 'selected' : '' }}>{{ __('High Priority') }}</option>
                <option value="medium" {{ $priority === 'medium' ? 'selected' : '' }}>{{ __('Medium') }}</option>
                <option value="low" {{ $priority === 'low' ? 'selected' : '' }}>{{ __('Low') }}</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER TABLE (<table class="saas-table"> Pure CSS System) --}}
    @php
        $departmentLabels = [
            'technical' => __('Technical & Server'),
            'billing' => __('Billing & Accounts'),
            'sms_gateway' => __('SMS Gateway / API'),
            'payment_gateway' => __('Payment Gateway (PGW)'),
            'general' => __('General Support'),
        ];
        $priorityLabels = [
            'low' => __('Low'),
            'medium' => __('Medium'),
            'high' => __('High'),
            'urgent' => __('Urgent'),
        ];
        $statusLabels = [
            'open' => __('Open'),
            'in_progress' => __('In Progress'),
            'answered' => __('Answered'),
            'resolved' => __('Resolved'),
            'closed' => __('Closed'),
        ];
    @endphp
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">{{ __('#') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Ticket #') }}</th>
                        <th class="text-center font-semibold">{{ __('Subject & Issue Summary') }}</th>
                        <th class="text-center font-semibold">{{ __('Department') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Priority') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-32 text-center font-semibold">{{ __('Last Activity') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $idx => $t)
                        @php
                            $isClosed = in_array($t->status, ['resolved', 'closed']);
                        @endphp
                        <tr>
                            <td class="text-center text-slate-400 font-mono">{{ $tickets->firstItem() + $idx }}</td>
                            
                            {{-- Ticket Number (Single data) --}}
                            <td class="text-center font-mono font-bold text-blue-700">
                                <a href="{{ route('tenant.tickets.show', $t->id) }}" class="hover:underline">
                                    {{ $t->ticket_number }}
                                </a>
                            </td>

                            {{-- Subject (Single data) --}}
                            <td class="text-left font-semibold text-slate-800">
                                <a href="{{ route('tenant.tickets.show', $t->id) }}" class="hover:text-blue-600 transition">
                                    {{ $t->subject }}
                                </a>
                            </td>

                            {{-- Department (Single data) --}}
                            <td class="text-left text-slate-600 text-[11px]">
                                {{ $departmentLabels[$t->department] ?? __($t->department_name) }}
                            </td>

                            {{-- Priority Badge --}}
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $t->priority_badge_color }}">
                                    @if($t->priority === 'urgent')
                                        <i class="fas fa-fire text-rose-600 text-[9px]"></i>
                                    @endif
                                    <span>{{ $priorityLabels[$t->priority] ?? ucfirst($t->priority) }}</span>
                                </span>
                            </td>

                            {{-- Status Badge --}}
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $t->status_badge_color }}">
                                    <span>{{ $statusLabels[$t->status] ?? ucfirst(str_replace('_', ' ', $t->status)) }}</span>
                                </span>
                            </td>

                            {{-- Last Activity --}}
                            <td class="text-center text-slate-500 font-mono text-[11px]">
                                {{ ($t->last_reply_at ?? $t->updated_at)->locale(app()->getLocale())->diffForHumans() }}
                            </td>

                            {{-- 3-Dot Floating Action Menu Trigger --}}
                            <td class="text-center">
                                <button type="button" 
                                        @click="toggleMenu(@js($t), $event)"
                                        class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10">
                                <div class="max-w-xs mx-auto text-center space-y-2">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mx-auto">
                                        <i class="fas fa-headset text-base"></i>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-700">{{ __('No Support Tickets Found') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ __('No support inquiries match your current search or filter criteria.') }}</p>
                                    <div class="flex items-center justify-center gap-2 pt-1">
                                        @if(request()->anyFilled(['search', 'department', 'priority', 'status']))
                                            <a href="{{ route('tenant.tickets.index') }}" class="inline-flex items-center gap-1 text-xs text-blue-600 font-semibold hover:underline">
                                                <i class="fas fa-rotate-left text-[10px]"></i>
                                                <span>{{ __('Clear Filters') }}</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('tenant.tickets.create') }}" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center gap-1">
                                            <i class="fas fa-plus text-[10px]"></i>
                                            <span>{{ __('Open New Ticket') }}</span>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
        <div class="px-3.5 py-2.5 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between">
            <span class="text-[11px] text-slate-500">
                {{ __('Showing :from to :to of :total Tickets', ['from' => $tickets->firstItem(), 'to' => $tickets->lastItem(), 'total' => $tickets->total()]) }}
            </span>
            <div>
                {{ $tickets->links() }}
            </div>
        </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu" 
         x-cloak 
         @click.away="activeMenu = null"
         class="fixed z-50 w-52 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 text-xs divide-y divide-slate-100"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`">
        
        {{-- Group 1: Primary Actions --}}
        <div class="py-1">
            <a :href="`/admin/support/${activeMenu?.id}`" class="flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 hover:text-blue-600 font-medium transition">
                <i class="fas fa-comments text-blue-600 w-4 text-center text-xs"></i>
                <span>{{ __('View & Reply Ticket') }}</span>
            </a>
            <button type="button" @click="showQuickModal(activeMenu); activeMenu = null" class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 hover:text-cyan-600 font-medium transition cursor-pointer">
                <i class="fas fa-eye text-cyan-600 w-4 text-center text-xs"></i>
                <span>{{ __('Quick Ticket Details') }}</span>
            </button>
            <button type="button" @click="copyTicketNumber(activeMenu?.ticket_number); activeMenu = null" class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 font-medium transition cursor-pointer">
                <i class="fas fa-copy text-slate-500 w-4 text-center text-xs"></i>
                <span>{{ __('Copy Ticket #') }}</span>
            </button>
        </div>

        {{-- Group 2: Status Management & Delete --}}
        <div class="py-1">
            <template x-if="activeMenu?.status !== 'closed' && activeMenu?.status !== 'resolved'">
                <button type="button" 
                        @click="closeTicketAction(activeMenu?.id); activeMenu = null" 
                        class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 hover:text-emerald-700 font-medium transition cursor-pointer">
                    <i class="fas fa-check-double text-emerald-600 w-4 text-center text-xs"></i>
                    <span>{{ __('Mark as Closed') }}</span>
                </button>
            </template>
            <template x-if="activeMenu?.status === 'closed' || activeMenu?.status === 'resolved'">
                <button type="button" 
                        @click="reopenTicketAction(activeMenu?.id); activeMenu = null" 
                        class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 hover:bg-slate-50 hover:text-blue-600 font-medium transition cursor-pointer">
                    <i class="fas fa-rotate-left text-blue-600 w-4 text-center text-xs"></i>
                    <span>{{ __('Reopen Ticket') }}</span>
                </button>
            </template>

            @if(auth()->user() && auth()->user()->canDeleteTickets())
                <button type="button" 
                        @click="deleteTicketAction(activeMenu); activeMenu = null" 
                        class="w-full flex items-center gap-2 px-3 py-1.5 text-rose-600 hover:bg-rose-50 hover:text-rose-700 font-medium transition cursor-pointer">
                    <i class="fas fa-trash-alt text-rose-500 w-4 text-center text-xs"></i>
                    <span>{{ __('Delete Ticket') }}</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 6. QUICK TICKET DETAILS MODAL (Production-Grade Natural Modal) --}}
    <div x-show="quickModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         @keydown.escape.window="quickModalOpen = false">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150" 
             @click.away="quickModalOpen = false">
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-ticket"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold text-slate-800" x-text="selectedTicket?.ticket_number"></h4>
                        <span class="text-[10.5px] text-slate-500 font-normal">{{ __('Support Inquiry Overview') }}</span>
                    </div>
                </div>
                <button type="button" @click="quickModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-4 space-y-3 text-xs">
                <div>
                    <span class="text-[10px] text-slate-500 font-semibold uppercase block mb-0.5">{{ __('Subject') }}</span>
                    <p class="font-bold text-slate-900 text-sm" x-text="selectedTicket?.subject"></p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 font-semibold uppercase block">{{ __('Department') }}</span>
                        <span class="font-medium text-slate-800" x-text="departmentLabels[selectedTicket?.department] || selectedTicket?.department_name || selectedTicket?.department"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 font-semibold uppercase block">{{ __('Priority Level') }}</span>
                        <span class="font-bold text-slate-800 uppercase" x-text="priorityLabels[selectedTicket?.priority] || selectedTicket?.priority"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 font-semibold uppercase block">{{ __('Current Status') }}</span>
                        <span class="font-bold uppercase text-blue-700" x-text="statusLabels[selectedTicket?.status] || selectedTicket?.status"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 font-semibold uppercase block">{{ __('Last Response') }}</span>
                        <span class="font-mono text-slate-700" x-text="selectedTicket?.last_reply_by === 'owner' ? labels.staffReplied : labels.awaitingReply"></span>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="quickModalOpen = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer">
                    {{ __('Close') }}
                </button>
                <a :href="`/admin/support/${selectedTicket?.id}`" class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs inline-flex items-center gap-1.5">
                    <i class="fas fa-comments text-xs"></i>
                    <span>{{ __('Open Full Conversation') }}</span>
                </a>
            </div>
        </div>
    </div>

</div>
@endif
@endsection

@push('scripts')
@if(auth()->user()?->reseller_id !== null)
<script>
function ticketManager() {
    return {
        openCreateModal: @js($errors->any() || (session()->has('error') && old('subject') !== null)),
        activeMenu: null,
        menuPos: {},

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 120;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        }
    };
}
</script>
@else
<script>
    function ticketPageManager() {
        return {
            activeMenu: null,
            menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
            quickModalOpen: false,
            selectedTicket: null,
            departmentLabels: @js($departmentLabels),
            priorityLabels: @js($priorityLabels),
            statusLabels: @js($statusLabels),
            labels: {
                staffReplied: @js(__('Staff Replied')),
                awaitingReply: @js(__('Awaiting Reply')),
                copiedTitle: @js(__('Ticket # Copied')),
                copiedTextTemplate: @js(__(':number copied to clipboard')),
                closeConfirmTitle: @js(__('Close Support Ticket?')),
                closeConfirmText: @js(__('Are you sure you want to mark this support ticket as closed?')),
                closeConfirmBtn: @js(__('Yes, Mark as Closed')),
                cancelBtn: @js(__('Cancel')),
                closeFallbackConfirm: @js(__('Are you sure you want to mark this ticket as closed?')),
                ticketClosedTitle: @js(__('Ticket Closed')),
                ticketClosedFallback: @js(__('Support ticket has been closed.')),
                reopenConfirmTitle: @js(__('Reopen Support Ticket?')),
                reopenConfirmText: @js(__('Are you sure you want to reopen this support ticket?')),
                reopenConfirmBtn: @js(__('Yes, Reopen')),
                ticketReopenedTitle: @js(__('Ticket Reopened')),
                ticketReopenedFallback: @js(__('Support ticket has been reopened.')),
                deleteConfirmTitle: @js(__('Delete Support Ticket?')),
                deleteConfirmTemplate: @js(__('Are you sure you want to permanently delete ticket :number?', ['number' => ':number'])),
                deleteConfirmSubtext: @js(__('All thread messages and attachments will be permanently removed.')),
                deleteConfirmBtn: @js(__('Yes, Delete Permanently')),
                deleteFallbackConfirm: @js(__('Are you sure you want to permanently delete ticket #:number?')),
                ticketDeletedTitle: @js(__('Ticket Deleted')),
                ticketDeletedFallback: @js(__('Support ticket deleted successfully.')),
                deleteFailedTitle: @js(__('Delete Failed')),
                deleteFailedFallback: @js(__('Failed to delete support ticket.'))
            },

            toggleMenu(item, event) {
                if (this.activeMenu?.id === item.id) {
                    this.activeMenu = null;
                    return;
                }
                this.activeMenu = item;
                const rect = event.currentTarget.getBoundingClientRect();
                const dropdownHeight = 160;
                const right = Math.max(10, window.innerWidth - rect.right);
                let top = Math.round(rect.bottom) + 2;
                let bottom = 'auto';

                if (top + dropdownHeight > window.innerHeight) {
                    top = 'auto';
                    bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
                } else {
                    top = `${top}px`;
                }

                this.menuPos = {
                    top: top,
                    bottom: bottom,
                    right: `${right}px`,
                    left: 'auto'
                };
            },

            showQuickModal(ticket) {
                this.selectedTicket = ticket;
                this.quickModalOpen = true;
            },

            copyTicketNumber(ticketNo) {
                if (navigator.clipboard && ticketNo) {
                    navigator.clipboard.writeText(ticketNo);
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'success',
                            title: this.labels.copiedTitle,
                            text: this.labels.copiedTextTemplate.replace(':number', ticketNo),
                            toast: true,
                            position: 'top-end',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                }
            },

            async closeTicketAction(id) {
                if (!id) return;

                if (typeof Swal !== 'undefined') {
                    const result = await Swal.fire({
                        title: this.labels.closeConfirmTitle,
                        text: this.labels.closeConfirmText,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-check-double mr-1.5"></i> ' + this.labels.closeConfirmBtn,
                        cancelButtonText: this.labels.cancelBtn,
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow-xs cursor-pointer mr-2',
                            cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg border border-slate-200 cursor-pointer'
                        },
                        buttonsStyling: false
                    });
                    if (!result.isConfirmed) return;
                } else {
                    if (!confirm(this.labels.closeFallbackConfirm)) return;
                }

                try {
                    const response = await fetch(`/admin/support/${id}/close`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (data.success) {
                        if (typeof Swal !== 'undefined') {
                            await Swal.fire({
                                icon: 'success',
                                title: this.labels.ticketClosedTitle,
                                text: data.message || this.labels.ticketClosedFallback,
                                timer: 1500,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                        location.reload();
                    }
                } catch (e) {
                    console.error('Error closing ticket:', e);
                    location.reload();
                }
            },

            async reopenTicketAction(id) {
                if (!id) return;

                if (typeof Swal !== 'undefined') {
                    const result = await Swal.fire({
                        title: this.labels.reopenConfirmTitle,
                        text: this.labels.reopenConfirmText,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-rotate-left mr-1.5"></i> ' + this.labels.reopenConfirmBtn,
                        cancelButtonText: this.labels.cancelBtn,
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow-xs cursor-pointer mr-2',
                            cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg border border-slate-200 cursor-pointer'
                        },
                        buttonsStyling: false
                    });
                    if (!result.isConfirmed) return;
                }

                try {
                    const response = await fetch(`/admin/support/${id}/reopen`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (data.success) {
                        if (typeof Swal !== 'undefined') {
                            await Swal.fire({
                                icon: 'success',
                                title: this.labels.ticketReopenedTitle,
                                text: data.message || this.labels.ticketReopenedFallback,
                                timer: 1500,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                        location.reload();
                    }
                } catch (e) {
                    console.error('Error reopening ticket:', e);
                    location.reload();
                }
            },

            async deleteTicketAction(ticket) {
                if (!ticket || !ticket.id) return;

                const safeNo = String(ticket.ticket_number || '').replace(/[&<>"']/g, m => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                }[m]));

                if (typeof Swal !== 'undefined') {
                    const confirmText = this.labels.deleteConfirmTemplate.replace(':number', `<b>#${safeNo}</b>`);
                    const result = await Swal.fire({
                        title: this.labels.deleteConfirmTitle,
                        html: `${confirmText}<br><span class="text-xs text-rose-600 mt-1 block">${this.labels.deleteConfirmSubtext}</span>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-trash-alt mr-1.5"></i> ' + this.labels.deleteConfirmBtn,
                        cancelButtonText: this.labels.cancelBtn,
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow-xs cursor-pointer mr-2',
                            cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg border border-slate-200 cursor-pointer'
                        },
                        buttonsStyling: false
                    });
                    if (!result.isConfirmed) return;
                } else {
                    if (!confirm(this.labels.deleteFallbackConfirm.replace(':number', ticket.ticket_number))) return;
                }

                try {
                    const response = await fetch(`/admin/support/${ticket.id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (data.success) {
                        if (typeof Swal !== 'undefined') {
                            await Swal.fire({
                                icon: 'success',
                                title: this.labels.ticketDeletedTitle,
                                text: data.message || this.labels.ticketDeletedFallback,
                                timer: 1500,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                        location.reload();
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: this.labels.deleteFailedTitle,
                                text: data.message || this.labels.deleteFailedFallback
                            });
                        } else {
                            alert(data.message || this.labels.deleteFailedFallback);
                        }
                    }
                } catch (e) {
                    console.error('Error deleting ticket:', e);
                    location.reload();
                }
            }
        };
    }
</script>
@endif
@endpush
