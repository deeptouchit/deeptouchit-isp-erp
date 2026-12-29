@extends('owner.layouts.app')

@section('page-title', 'Support Tickets')

@section('content')
<div class="space-y-3"
     @scroll.window="activeTicketMenu = null"
     @resize.window="activeTicketMenu = null"
     @keydown.escape.window="activeTicketMenu = null; statusModalOpen = false"
     x-data="ownerTicketsPage()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-headset text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Support Tickets</h1>
        </div>
        <span class="text-[11px] font-mono text-slate-500 whitespace-nowrap">{{ number_format($stats['awaiting_reply']) }} awaiting reply</span>
    </div>

    {{-- Global KPI Strip (6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Tickets" :value="number_format($stats['total'])" icon="fa-ticket" theme="slate" meta="All tickets" />
        <x-owner.kpi-card title="Active Open" :value="number_format($stats['open'])" icon="fa-folder-open" theme="blue" meta="In queue" />
        <x-owner.kpi-card title="Pending Reply" :value="number_format($stats['awaiting_reply'])" icon="fa-reply-all" theme="amber" meta="From tenants" />
        <x-owner.kpi-card title="Urgent" :value="number_format($stats['urgent'])" icon="fa-fire" theme="rose" meta="High priority" />
        <x-owner.kpi-card title="Resolved" :value="number_format($stats['resolved'])" icon="fa-circle-check" theme="emerald" meta="Closed / solved" />
        <x-owner.kpi-card title="Departments" :value="number_format($stats['departments'])" icon="fa-layer-group" theme="purple" meta="Active queues" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    @php
        $ticketMoreCount = (request()->filled('tenant_id') ? 1 : 0) + (request()->filled('department') ? 1 : 0);
    @endphp
    <x-owner.filter-toolbar
        action="{{ route('owner.tickets.index') }}"
        reset-url="{{ route('owner.tickets.index') }}"
        form-id="owner-tickets-filter"
        :show-more-open="$ticketMoreCount > 0"
        :active-more-count="$ticketMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="tickets-search" class="sr-only">Search tickets</label>
                <input id="tickets-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Ticket ID, subject, tenant..."
                       class="w-full h-[34px] pl-8 pr-7 text-xs rounded-sm border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="status" aria-label="Ticket status" class="h-[34px] w-full md:w-36 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="open" @selected(request('status') === 'open')>All Active</option>
                <option value="pending_reply" @selected(request('status') === 'pending_reply')>Pending Reply</option>
                <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                <option value="answered" @selected(request('status') === 'answered')>Answered</option>
                <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
                <option value="closed" @selected(request('status') === 'closed')>Closed</option>
            </select>
            <select name="priority" aria-label="Ticket priority" class="h-[34px] w-full md:w-32 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Priorities</option>
                <option value="urgent" @selected(request('priority') === 'urgent')>Urgent</option>
                <option value="high" @selected(request('priority') === 'high')>High</option>
                <option value="medium" @selected(request('priority') === 'medium')>Medium</option>
                <option value="low" @selected(request('priority') === 'low')>Low</option>
            </select>
            <select name="per_page" aria-label="Tickets per page" class="h-[34px] w-full md:w-28 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-48 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All ISP Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name }}</option>
                @endforeach
            </select>
            <select name="department" aria-label="Ticket department" class="h-[34px] w-full md:w-44 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Departments</option>
                @foreach($departments as $department)
                    <option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>
                @endforeach
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Tickets Table (Single-line nowrap) --}}
    <x-owner.table-shell
        :has-rows="$tickets->isNotEmpty()"
        empty-title="No support tickets found"
        empty-message="No support tickets match the current filters."
        empty-icon="fa-ticket"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">Ticket ID</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Subject</th>
                <th class="text-center">Priority</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center">Updated</th>
                <th class="no-sort text-center w-16">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($tickets as $t)
                @php
                    $ticketJson = [
                        'id' => $t->id,
                        'ticket_number' => $t->ticket_number,
                        'status' => $t->status,
                        'show_url' => route('owner.tickets.show', $t),
                        'status_url' => route('owner.tickets.status', $t),
                    ];
                @endphp
                <tr class="hover:bg-slate-50/60 transition {{ $t->isUrgent() && $t->isOpen() ? 'bg-rose-50/20' : '' }}">
                    <td class="text-center whitespace-nowrap">
                        <a href="{{ route('owner.tickets.show', $t) }}" class="font-mono font-semibold text-cyan-700 hover:underline">#{{ $t->ticket_number }}</a>
                    </td>
                    <td class="text-left whitespace-nowrap">
                        @if($t->tenant)
                            <a href="{{ route('owner.tenants.show', $t->tenant) }}" class="font-semibold text-slate-800 hover:text-cyan-700 transition">{{ $t->tenant->company_name ?: $t->tenant->name }}</a>
                        @else
                            <span class="text-slate-400 italic">Deleted Tenant</span>
                        @endif
                    </td>
                    <td class="text-left whitespace-nowrap">
                        <a href="{{ route('owner.tickets.show', $t) }}" class="font-medium text-slate-800 hover:text-cyan-700 transition">{{ $t->subject }}</a>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $t->priority_badge_color }}">{{ ucfirst($t->priority) }}</span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $t->status_badge_color }}">{{ ucfirst(str_replace('_', ' ', $t->status)) }}</span>
                    </td>
                    <td class="text-center whitespace-nowrap font-mono text-[11px] text-slate-600">
                        {{ ($t->last_reply_at ?? $t->updated_at)?->format('d-m-Y H:i') ?? '—' }}
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                aria-label="Ticket actions"
                                @click.stop="toggleTicketMenu({{ \Illuminate\Support\Js::from($ticketJson) }}, $event)"
                                class="w-7 h-7 inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-xs"></i>
                        </button>
                        <form id="delete-ticket-form-{{ $t->id }}" action="{{ route('owner.tickets.destroy', $t) }}" method="POST" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($tickets->hasPages() || $tickets->total() > 0)
                {{ $tickets->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="activeTicketMenu" x-cloak @click.outside="activeTicketMenu = null"
         class="fixed z-50 w-44 bg-white border border-slate-200 rounded-md shadow-xl p-1 text-left text-xs"
         :style="{ top: ticketMenuPos.top, bottom: ticketMenuPos.bottom, right: ticketMenuPos.right }">
        <a :href="activeTicketMenu ? activeTicketMenu.show_url : '#'"
           class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-cyan-700 hover:bg-cyan-50">
            <i class="fas fa-comments w-3.5 text-center text-[11px]"></i><span>View &amp; Reply</span>
        </a>
        <button type="button"
                @click="const tk = activeTicketMenu; activeTicketMenu = null; openStatusModal(tk);"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
            <i class="fas fa-sliders-h w-3.5 text-center text-[11px]"></i><span>Update Status</span>
        </button>
        <button type="button"
                @click="const tk = activeTicketMenu; activeTicketMenu = null; confirmDeleteTicket(tk.id, tk.ticket_number);"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
            <i class="fas fa-trash-alt w-3.5 text-center text-[11px]"></i><span>Delete Ticket</span>
        </button>
    </div>

    {{-- Quick Status Modal (Light natural, rounded-xl, novalidate) --}}
    <div x-show="statusModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs" x-cloak>
        <div @click.away="statusModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-sm w-full overflow-hidden text-xs">
            <template x-if="selectedTicket">
                <form :action="selectedTicket.status_url" method="POST" novalidate>
                    @csrf
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                            <i class="fas fa-sliders text-cyan-600"></i>
                            <span>Update Status <span class="font-mono text-slate-500" x-text="'#' + selectedTicket.ticket_number"></span></span>
                        </h3>
                        <button type="button" @click="statusModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
                    </div>
                    <div class="p-4 space-y-2">
                        <label for="quick_ticket_status" class="block text-[11px] font-semibold text-slate-700">New Status <span class="text-rose-500">*</span></label>
                        <select id="quick_ticket_status" name="status" x-model="selectedTicket.status" class="w-full h-[34px] text-xs rounded-md border border-slate-300 bg-slate-50 px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="answered">Answered</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" @click="statusModalOpen = false" class="h-[34px] px-3 rounded-md bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="h-[34px] px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs cursor-pointer">Save</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escapeTicketHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[ch]);
}

function ownerTicketsPage() {
    return {
        statusModalOpen: false,
        selectedTicket: null,
        activeTicketMenu: null,
        ticketMenuPos: { top: '0px', right: '0px', bottom: 'auto' },

        openStatusModal(ticket) {
            this.selectedTicket = { ...ticket };
            this.statusModalOpen = true;
        },

        toggleTicketMenu(ticket, event) {
            if (this.activeTicketMenu && this.activeTicketMenu.id === ticket.id) {
                this.activeTicketMenu = null;
                return;
            }
            this.activeTicketMenu = ticket;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 132;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';
            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = `${Math.max(10, window.innerHeight - Math.round(rect.top) + 2)}px`;
            } else {
                top = `${top}px`;
            }
            this.ticketMenuPos = { top, bottom, right: `${right}px` };
        }
    };
}

function confirmDeleteTicket(ticketId, ticketNumber) {
    const safeNum = escapeTicketHtml(ticketNumber);
    Swal.fire({
        title: 'Delete Support Ticket?',
        html: `<p class="text-xs text-slate-700">Permanently delete ticket <strong>"#${safeNum}"</strong> and its attachments?</p>`,
        icon: 'warning',
        iconColor: '#e11d48',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('delete-ticket-form-' + ticketId)?.submit();
        }
    });
}
</script>
@endpush
