@extends('owner.layouts.app')

@section('page-title', 'Support Tickets & Helpdesk')

@push('styles')
<style>
    .owner-ticket-table.saas-table td { white-space: nowrap; }
    .owner-ticket-table.saas-table td > div { display: inline-flex; vertical-align: middle; }
    .owner-ticket-table.saas-table td > div + div { margin-left: .35rem; }
    .owner-ticket-filter select, .owner-ticket-filter input, .owner-ticket-filter button { height: 34px; }
    .owner-ticket-filter > div:first-child { flex: 1 1 220px; min-width: 200px; }
    .owner-ticket-filter > div:not(:first-child) { flex: 0 0 auto; }
    .owner-ticket-filter select { width: auto; min-width: 130px; }
</style>
@endpush

@section('content')
<div class="space-y-4" x-data="{
    statusModalOpen: false,
    selectedTicket: null,
    newStatus: 'open',
    activeTicketMenu: null,
    ticketMenuPos: { top: '0px', right: '0px', bottom: 'auto' },
    
    openStatusModal(ticketId, currentStatus) {
        this.selectedTicket = ticketId;
        this.newStatus = currentStatus;
        this.statusModalOpen = true;
        this.activeTicketMenu = null;
    },

    toggleTicketMenu(ticket, event) {
        if (this.activeTicketMenu && this.activeTicketMenu.id === ticket.id) {
            this.activeTicketMenu = null;
            return;
        }
        this.activeTicketMenu = ticket;
        const rect = event.currentTarget.getBoundingClientRect();
        const dropdownHeight = 154;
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
}" @scroll.window="activeTicketMenu = null" @resize.window="activeTicketMenu = null">


    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Tickets" :value="number_format($stats['total'])" icon="fa-ticket" theme="slate" />
        <x-owner.kpi-card title="Active Open" :value="number_format($stats['open'])" icon="fa-folder-open" theme="blue" />
        <x-owner.kpi-card title="Pending Reply" :value="number_format($stats['awaiting_reply'])" icon="fa-reply-all" theme="amber" />
        <x-owner.kpi-card title="Urgent Attention" :value="number_format($stats['urgent'])" icon="fa-fire" theme="rose" />
        <x-owner.kpi-card title="Resolved" :value="number_format($stats['resolved'])" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Departments" :value="number_format($stats['departments'])" icon="fa-layer-group" theme="purple" />
    </div>

    <!-- Filters & Search Toolbar -->
    <x-owner.filter-toolbar action="{{ route('owner.tickets.index') }}" reset-url="{{ route('owner.tickets.index') }}" form-id="owner-tickets-filter" :show-more-open="request()->filled('department')" :active-more-count="request()->filled('department') ? 1 : 0" :search-value="request('search', '')">
        <x-slot:primary>
                <!-- Search Input -->
                <div class="relative lg:col-span-2">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                    <input type="text" 
                           name="search" 
                           x-model="searchQuery"
                           value="{{ request('search') }}" 
                           placeholder="Search Ticket ID, Subject, Tenant..." 
                           class="w-full h-[34px] pl-8 pr-7 text-xs rounded-sm border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition">
                    <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
                </div>

                <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-36 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    <option value="">All ISP Tenants</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>
                            {{ $t->company_name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" aria-label="Ticket status" class="h-[34px] w-full md:w-36 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>All Active (Open/Answered)</option>
                    <option value="pending_reply" {{ request('status') == 'pending_reply' ? 'selected' : '' }}>Pending Owner Reply</option>
                    <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="answered" {{ request('status') == 'answered' ? 'selected' : '' }}>Answered</option>
                    <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                    <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
                </select>

                <select name="priority" aria-label="Ticket priority" class="h-[34px] w-full md:w-32 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>🔴 Urgent</option>
                    <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>🟠 High</option>
                    <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>🔵 Medium</option>
                    <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>⚪ Low</option>
                </select>
                <select name="per_page" aria-label="Tickets per page" class="h-[34px] w-full md:w-28 text-xs rounded-sm border border-slate-200 bg-slate-50 px-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                        <option value="{{ $size }}" {{ request('per_page', 15) == $size ? 'selected' : '' }}>{{ $size }} / page</option>
                    @endforeach
                </select>
        </x-slot:primary>
        <x-slot:secondary>
                <select name="department" aria-label="Ticket department" class="h-[34px] text-xs rounded-sm border border-slate-200 bg-slate-50 px-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department }}" {{ request('department') === $department ? 'selected' : '' }}>{{ $department }}</option>
                    @endforeach
                </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- Tickets Table Card -->
    <x-owner.table-shell
        :has-rows="$tickets->isNotEmpty()"
        empty-title="No support tickets found"
        empty-message="No support tickets match the current filters."
        empty-icon="fa-ticket"
    >
        <x-slot:head>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="text-center">Ticket ID</th><th class="text-center">ISP Tenant</th><th class="text-center">Subject</th><th class="text-center">Priority</th><th class="text-center">Status</th><th class="text-center">Last Activity</th><th class="no-sort text-center">Actions</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach($tickets as $t)
                        <tr class="hover:bg-slate-50/60 transition {{ $t->isUrgent() && $t->isOpen() ? 'bg-rose-50/20' : '' }}">
                            <!-- Ticket Number -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <a href="{{ route('owner.tickets.show', $t->id) }}" class="font-mono font-bold text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1">
                                    <i class="fas fa-hashtag text-[9px] text-slate-400"></i>
                                    <span>{{ $t->ticket_number }}</span>
                                </a>
                            </td>

                            <!-- Tenant Info -->
                            <td class="text-left">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-md bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center font-bold text-[10px] flex-shrink-0">
                                        {{ strtoupper(substr($t->tenant?->company_name ?? 'T', 0, 1)) }}
                                    </div>
                                    <div class="flex flex-col leading-tight overflow-hidden">
                                        <a href="{{ route('owner.tenants.show', $t->tenant_id) }}" class="font-bold text-slate-800 hover:text-blue-600 truncate max-w-[150px]">
                                            {{ $t->tenant?->company_name ?? 'N/A' }}
                                        </a>
                                    </div>
                                </div>
                            </td>

                            <!-- Subject & Department -->
                            <td class="text-left">
                                <div class="flex flex-col">
                                    <a href="{{ route('owner.tickets.show', $t->id) }}" class="font-semibold text-slate-900 hover:text-blue-600 line-clamp-1">
                                        {{ $t->subject }}
                                    </a>
                                    <div class="hidden">
                                        <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-medium">
                                            {{ $t->department_name }}
                                        </span>
                                        <span>•</span>
                                        <span>Opened by {{ $t->user?->name ?? 'Admin' }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- Priority Badge -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $t->priority_badge_color }} flex items-center gap-1 w-fit">
                                    @if($t->priority === 'urgent')
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                    @endif
                                    <span>{{ ucfirst($t->priority) }}</span>
                                </span>
                            </td>

                            <!-- Status Badge -->
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $t->status_badge_color }}">
                                    {{ ucfirst(str_replace('_', ' ', $t->status)) }}
                                </span>
                            </td>

                            <!-- Last Activity -->
                            <td class="text-center whitespace-nowrap text-[11px] text-slate-500">
                                <div>
                                    <span>{{ ($t->last_reply_at ?? $t->updated_at)->diffForHumans() }}</span>
                                    <span class="text-[9.5px] font-semibold {{ $t->last_reply_by === 'tenant' ? 'text-amber-600' : 'text-blue-600' }}">
                                        {{ $t->last_reply_by === 'tenant' ? 'Awaiting Reply' : 'Staff Replied' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" aria-label="Ticket actions" @click="toggleTicketMenu(@js(['id' => $t->id, 'status' => $t->status]), $event)" class="w-7 h-7 inline-flex items-center justify-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-cyan-700 transition">
                                    <i class="fas fa-ellipsis-v text-[11px]"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
        </x-slot:body>

        <x-slot:pagination>
            @if($tickets->hasPages())
                {{ $tickets->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    <div x-show="activeTicketMenu" x-cloak @click.outside="activeTicketMenu = null" class="fixed z-50 w-44 bg-white border border-slate-200 rounded-lg shadow-xl p-1.5 text-left" :style="{ top: ticketMenuPos.top, bottom: ticketMenuPos.bottom, right: ticketMenuPos.right }">
        <a :href="'{{ url('owner/tickets') }}/' + activeTicketMenu?.id" class="w-full flex items-center gap-2 px-2.5 py-2 rounded-md text-[11px] text-blue-700 hover:bg-blue-50"><i class="fas fa-comments w-3"></i> View and reply</a>
        <button type="button" @click="openStatusModal(activeTicketMenu.id, activeTicketMenu.status)" class="w-full flex items-center gap-2 px-2.5 py-2 rounded-md text-[11px] text-slate-700 hover:bg-slate-100"><i class="fas fa-sliders-h w-3"></i> Update status</button>
        <form :action="'{{ url('owner/tickets') }}/' + activeTicketMenu?.id" method="POST" onsubmit="return confirm('Are you sure you want to delete this ticket?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full flex items-center gap-2 px-2.5 py-2 rounded-md text-[11px] text-rose-700 hover:bg-rose-50"><i class="fas fa-trash-alt w-3"></i> Delete ticket</button>
        </form>
    </div>

    <!-- Quick Status Change Modal -->
    <div x-show="statusModalOpen" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-cloak>
        <div @click.away="statusModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-sm w-full p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-sliders text-blue-600"></i>
                    <span>Quick Change Ticket Status</span>
                </h3>
                <button type="button" @click="statusModalOpen = false" class="text-slate-400 hover:text-slate-700">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <template x-if="selectedTicket">
                <form :action="'/owner/tickets/' + selectedTicket + '/status'" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">New Status</label>
                        <select name="status" x-model="newStatus" class="w-full text-xs rounded-lg border border-slate-200 p-2 focus:ring-1 focus:ring-blue-500">
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="answered">Answered</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="statusModalOpen = false" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                            Cancel
                        </button>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-xs">
                            Update Status
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
