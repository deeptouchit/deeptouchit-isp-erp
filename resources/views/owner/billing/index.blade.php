@extends('owner.layouts.app')

@section('page-title', 'Billing & Invoices')

@push('styles')
<style>.owner-finance-table.saas-table td { white-space: nowrap; } .owner-finance-table.saas-table td > div { display: inline-flex; vertical-align: middle; } .owner-finance-table.saas-table td > div + div { margin-left: .35rem; } .owner-finance-table.saas-table th:nth-child(1), .owner-finance-table.saas-table td:nth-child(1), .owner-finance-table.saas-table th:nth-child(6), .owner-finance-table.saas-table td:nth-child(6) { display: none; } .owner-finance-filter select, .owner-finance-filter input, .owner-finance-filter button { height: 34px; } .owner-finance-filter > div:first-child { flex: 1 1 220px; min-width: 200px; } .owner-finance-filter > div:not(:first-child) { flex: 0 0 auto; } .owner-finance-filter select { width: auto !important; min-width: 130px; }</style>
@endpush

@section('content')
<div class="space-y-4" 
     @scroll.window="activeMenuInvoice = null" 
     @resize.window="activeMenuInvoice = null"
     x-data="{
    createModalOpen: false,
    editModalOpen: false,
    activeMenuInvoice: null,
    menuPos: { top: '0px', right: '0px' },
    tenantBillingMeta: @js($tenantBillingMeta ?? []),
    planBillingMeta: @js($planBillingMeta ?? []),
    createForm: {
        tenant_id: '',
        saas_plan_id: '',
        billing_cycle: 'monthly',
        base_amount: 0,
        discount: 0,
        amount: '',
        status: 'unpaid',
        payment_method: 'online',
        trx_id: '',
        due_date: '{{ date('Y-m-d', strtotime('+7 days')) }}'
    },
    selectedTenantInfo: null,
    onCreateTenantChange() {
        const tid = this.createForm.tenant_id;
        const meta = this.tenantBillingMeta[tid] || null;
        this.selectedTenantInfo = meta;
        if (!meta) {
            this.createForm.saas_plan_id = '';
            this.createForm.billing_cycle = 'monthly';
            this.createForm.base_amount = 0;
            this.createForm.amount = '';
            return;
        }
        this.createForm.saas_plan_id = meta.plan_id ? String(meta.plan_id) : '';
        this.createForm.billing_cycle = meta.billing_cycle || 'monthly';
        this.recalculateCreateAmount(true);
    },
    recalculateCreateAmount(useCustom = false) {
        const plan = this.planBillingMeta[this.createForm.saas_plan_id] || null;
        let base = 0;
        if (useCustom && this.selectedTenantInfo && this.selectedTenantInfo.custom_price && String(this.selectedTenantInfo.plan_id || '') === String(this.createForm.saas_plan_id || '') && this.selectedTenantInfo.billing_cycle === this.createForm.billing_cycle) {
            base = Number(this.selectedTenantInfo.custom_price || 0);
        } else if (plan) {
            base = this.createForm.billing_cycle === 'yearly'
                ? Number(plan.yearly_price || (plan.monthly_price * 12))
                : Number(plan.monthly_price || 0);
        } else if (this.selectedTenantInfo) {
            base = this.createForm.billing_cycle === 'yearly'
                ? Number(this.selectedTenantInfo.yearly_price || 0)
                : Number(this.selectedTenantInfo.monthly_price || 0);
        }
        this.createForm.base_amount = base;
        const disc = Math.max(0, Number(this.createForm.discount || 0));
        this.createForm.amount = Math.max(0, base - disc).toFixed(2);
    },
    editInvoice: {
        id: null,
        invoice_no: '',
        amount: 0,
        status: 'unpaid',
        due_date: '',
        paid_at: '',
        payment_method: 'Online',
        trx_id: ''
    },

    toggleMenu(invoice, event) {
        if (this.activeMenuInvoice && this.activeMenuInvoice.id === invoice.id) {
            this.activeMenuInvoice = null;
            return;
        }
        const rect = event.currentTarget.getBoundingClientRect();
        const spaceBelow = window.innerHeight - rect.bottom;
        const topPos = spaceBelow < 210 ? Math.max(10, rect.top - 185) + 'px' : (rect.bottom + 4) + 'px';
        const rightPos = Math.max(10, window.innerWidth - rect.right) + 'px';

        this.menuPos = {
            top: topPos,
            right: rightPos
        };
        this.activeMenuInvoice = invoice;
    },

    openEdit(invoice) {
        this.editInvoice = {
            id: invoice.id,
            invoice_no: invoice.invoice_no,
            amount: invoice.amount,
            status: invoice.status,
            due_date: invoice.raw_due_date || '',
            paid_at: invoice.raw_paid_at || '',
            payment_method: invoice.payment_method || 'Online',
            trx_id: invoice.trx_id || ''
        };
        this.editModalOpen = true;
    },

    copyToClipboard(text) {
        navigator.clipboard.writeText(text);
        alert('Copied: ' + text);
    }
}">


    <!-- Page-specific billing actions; page title is provided by the global Owner header. -->
    <div class="flex justify-end items-center gap-2 flex-wrap">
            <span class="sr-only">Billing & Invoices</span>
            <!-- Run Billing Engine -->
            <form action="{{ route('owner.billing.run-engine') }}" method="POST" onsubmit="return confirm('Run automated billing engine now? This generates upcoming invoices and enforces grace periods.');">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-600 hover:text-white text-purple-700 border border-purple-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5">
                    <i class="fas fa-bolt text-[11px]"></i>
                    <span>Run Billing Engine</span>
                </button>
            </form>

            <!-- Generate Invoice -->
            <button type="button" 
                    @click="createModalOpen = true"
                    class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                <i class="fas fa-plus-circle text-[11px]"></i>
                <span>Generate Invoice</span>
            </button>
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Realized Revenue" :value="currency($totalRevenue)" icon="fa-sack-dollar" theme="emerald" meta="All-time Paid Invoices" />
        <x-owner.kpi-card title="This Month's Realized" :value="currency($thisMonthRevenue)" icon="fa-calendar-check" theme="blue" :meta="date('F Y') . ' Collection'" />
        <x-owner.kpi-card title="Pending Receivables" :value="currency($pendingRevenue)" icon="fa-hourglass-half" theme="amber" :meta="($overdueCount > 0 ? $overdueCount . ' Overdue · ' : '') . 'Uncollected Subscription Dues'" />
        <x-owner.kpi-card title="Estimated Platform MRR" :value="currency($estimatedMrr)" icon="fa-chart-line" theme="purple" meta="Active Recurring Run-Rate" />
        <x-owner.kpi-card title="Total Invoices" :value="$totalInvoicesCount" icon="fa-file-invoice" theme="slate" meta="All invoice records" />
        <x-owner.kpi-card title="Overdue Invoices" :value="$overdueCount" icon="fa-triangle-exclamation" theme="rose" meta="Past due and unpaid" />
    </div>

    <!-- Filter & Search Matrix -->
    <x-owner.filter-toolbar action="{{ route('owner.billing.index') }}" reset-url="{{ route('owner.billing.index') }}" form-id="owner-billing-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            
            <div class="relative flex-1 min-w-[200px]">
                <div class="relative">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                    <input type="text" 
                           name="search" 
                           x-model="searchQuery"
                           value="{{ request('search') }}" 
                           placeholder="Invoice #, Trx ID, Company, Phone..." 
                           class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition placeholder:text-slate-400">
                    <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
                </div>
            </div>

                <select name="tenant_id" aria-label="Tenant" class="h-[34px] w-full md:w-40 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition">
                    <option value="">All ISP Tenants</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>
                            {{ $t->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" aria-label="Invoice status" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
                <select name="payment_method" aria-label="Payment method" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition">
                    <option value="">All Methods</option>
                    <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                    <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                    <option value="bank" {{ request('payment_method') === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash / Manual</option>
                    <option value="online" {{ request('payment_method') === 'online' ? 'selected' : '' }}>Online PGW</option>
                </select>
                <select name="per_page" aria-label="Invoices per page" class="h-[34px] w-full md:w-28 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition">
                    @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                        <option value="{{ $size }}" {{ request('per_page', 15) == $size ? 'selected' : '' }}>{{ $size }} / page</option>
                    @endforeach
                </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- Invoices Table -->
    <x-owner.table-shell
        :has-rows="$invoices->isNotEmpty()"
        empty-title="No invoices found"
        empty-message="Generate an invoice to get started."
        empty-icon="fa-file-invoice-dollar"
    >
        <x-slot:head>
                    <tr>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 text-center">Invoice #</th>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 text-center">ISP Organization</th>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 text-center">Plan</th>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 text-center">Total / Due</th>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 text-center">Date</th>
                        <th class="px-2.5 py-1.5 border-r border-slate-200 no-sort text-center">Status</th>
                        <th class="px-2.5 py-1.5 no-sort text-center">Actions</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach ($invoices as $inv)
                        @php
                            $isOverdue = $inv->status === 'unpaid' && $inv->due_date && \Carbon\Carbon::parse($inv->due_date)->isPast();
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            
                            <td class="px-2.5 py-1.5 border-r border-slate-200 font-mono text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('owner.invoices.show', $inv) }}" 
                                        title="View Complete Invoice Details"
                                        class="font-bold text-blue-700 hover:underline text-xs">
                                        {{ $inv->invoice_no }}
                                    </a>
                                    <button type="button" 
                                            @click="copyToClipboard('{{ $inv->invoice_no }}')"
                                            title="Copy Invoice #" 
                                            class="text-slate-400 hover:text-slate-700 text-[9.5px]">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </td>

                            <td class="px-2.5 py-1.5 border-r border-slate-200">
                                @if($inv->tenant)
                                    <a href="{{ route('owner.tenants.show', $inv->tenant) }}" class="font-bold text-slate-900 hover:text-blue-600 transition block text-xs">
                                        {{ $inv->tenant->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400 italic text-xs">Deleted Tenant</span>
                                @endif
                            </td>

                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center">
                                <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 font-bold text-[10px]">
                                    {{ $inv->plan->name ?? ($inv->tenant->plan->name ?? 'Custom') }}
                                </span>
                            </td>

                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-mono">
                                <div class="font-extrabold text-slate-900 text-xs">@currency($inv->amount)</div>
                                @if($inv->status !== 'paid' && ($inv->due_amount ?: $inv->amount) > 0)
                                    <div class="text-[9.5px] text-amber-700 font-bold">Due: @currency($inv->due_amount ?: $inv->amount)</div>
                                @endif
                            </td>

                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-mono text-[10.5px]">
                                @if($inv->status === 'paid' && $inv->paid_at)
                                    <span class="text-slate-700 font-medium">{{ \Carbon\Carbon::parse($inv->paid_at)->format('d M, Y') }}</span>
                                @else
                                    <span class="text-slate-700 font-medium">{{ $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d M, Y') : '—' }}</span>
                                @endif
                            </td>

                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center">
                                @if($inv->status === 'paid')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                                        Paid
                                    </span>
                                @elseif($isOverdue)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1 h-1 rounded-full bg-rose-500"></span>
                                        Overdue
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1 h-1 rounded-full bg-amber-500"></span>
                                        Unpaid
                                    </span>
                                @endif
                            </td>

                            <td class="px-2.5 py-1.5 text-center">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ json_encode([
                                            'id' => $inv->id,
                                            'invoice_no' => $inv->invoice_no,
                                            'amount' => (float)$inv->amount,
                                            'due_amount' => (float)($inv->due_amount ?: $inv->amount),
                                            'status' => $inv->status,
                                            'payment_method' => $inv->payment_method ?? 'Online',
                                            'trx_id' => $inv->trx_id ?? '',
                                            'due_date' => $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d M, Y') : 'N/A',
                                            'paid_at' => $inv->paid_at ? \Carbon\Carbon::parse($inv->paid_at)->format('d M, Y (h:i A)') : ($inv->status === 'paid' ? 'Completed' : 'Unpaid'),
                                            'created_at' => $inv->created_at ? $inv->created_at->format('d M, Y') : 'N/A',
                                            'tenant_name' => $inv->tenant->name ?? 'N/A',
                                            'tenant_company' => $inv->tenant->company_name ?? 'ISP Organization',
                                            'tenant_email' => $inv->tenant->email ?? 'N/A',
                                            'tenant_phone' => $inv->tenant->phone ?? 'N/A',
                                            'tenant_address' => $inv->tenant->address ?? 'Bangladesh',
                                            'plan_name' => $inv->plan->name ?? ($inv->tenant->plan->name ?? 'SaaS Subscription'),
                                            'raw_due_date' => $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->toDateString() : '',
                                            'raw_paid_at' => $inv->paid_at ? \Carbon\Carbon::parse($inv->paid_at)->toDateString() : '',
                                            'show_url' => route('owner.invoices.show', $inv),
                                            'print_url' => route('owner.invoices.print', $inv),
                                            'toggle_url' => route('owner.billing.toggle-status', $inv),
                                        ]) }}, $event)"
                                        title="Actions"
                                        class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 border border-slate-200/80 transition inline-flex items-center justify-center cursor-pointer shadow-2xs">
                                    <i class="fas fa-ellipsis-h text-xs"></i>
                                </button>

                                <!-- Hidden Delete Form -->
                                <form id="delete-invoice-form-{{ $inv->id }}" 
                                      action="{{ route('owner.billing.destroy', $inv) }}" 
                                      method="POST" 
                                      class="hidden">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @endforeach
        </x-slot:body>

        <!-- Invoices Pagination -->
        <x-slot:pagination>
            <div>
                Showing <span class="font-bold text-slate-800">{{ $invoices->firstItem() ?? 0 }}</span> to <span class="font-bold text-slate-800">{{ $invoices->lastItem() ?? 0 }}</span> of <span class="font-bold text-slate-800">{{ $invoices->total() }}</span> Invoices
            </div>
            <div>
                {{ $invoices->links() }}
            </div>
        </x-slot:pagination>
    </x-owner.table-shell>

    <!-- Global Floating Actions Dropdown Menu (Free from Table Overflow Clipping) -->
    <div x-show="activeMenuInvoice !== null" 
         @click.outside="activeMenuInvoice = null"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         :style="{ top: menuPos.top, right: menuPos.right }"
         class="fixed z-50 w-44 bg-white rounded-xl shadow-2xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100"
         x-cloak>
        
        <!-- Group 1: View & Print -->
        <div class="py-1">
            <button type="button" 
                    @click="if (activeMenuInvoice && activeMenuInvoice.show_url) { window.location.href = activeMenuInvoice.show_url; }" 
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-semibold flex items-center gap-2.5 transition text-left cursor-pointer">
                <i class="fas fa-eye text-indigo-600 w-3.5 text-center text-[11px]"></i>
                <span>View Details</span>
            </button>

            <a :href="activeMenuInvoice ? activeMenuInvoice.print_url : '#'" 
               target="_blank"
               class="w-full px-3 py-1.5 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-semibold flex items-center gap-2.5 transition">
                <i class="fas fa-print text-blue-600 w-3.5 text-center text-[11px]"></i>
                <span>Print Official A4</span>
            </a>
        </div>

        <!-- Group 2: Edit & Status -->
        <div class="py-1">
            <button type="button" 
                    @click="const inv = activeMenuInvoice; activeMenuInvoice = null; openEdit(inv)" 
                    class="w-full px-3 py-1.5 hover:bg-amber-50 text-slate-700 hover:text-amber-700 font-semibold flex items-center gap-2.5 transition">
                <i class="fas fa-edit text-amber-500 w-3.5 text-center text-[11px]"></i>
                <span>Edit Invoice</span>
            </button>

            <form :action="activeMenuInvoice ? activeMenuInvoice.toggle_url : '#'" method="POST">
                @csrf
                <button type="submit" class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-semibold flex items-center gap-2.5 transition">
                    <i class="fas w-3.5 text-center text-[11px]" :class="activeMenuInvoice && activeMenuInvoice.status === 'paid' ? 'fa-rotate-left text-amber-500' : 'fa-check text-emerald-500'"></i>
                    <span x-text="activeMenuInvoice && activeMenuInvoice.status === 'paid' ? 'Mark as Unpaid' : 'Mark as Paid'"></span>
                </button>
            </form>
        </div>

        <!-- Group 3: Destructive Action -->
        <div class="py-1">
            <button type="button" 
                    @click="const inv = activeMenuInvoice; activeMenuInvoice = null; confirmDeleteInvoice(inv.id, inv.invoice_no)" 
                    class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 font-semibold flex items-center gap-2.5 transition">
                <i class="fas fa-trash-alt text-rose-500 w-3.5 text-center text-[11px]"></i>
                <span>Delete Invoice</span>
            </button>
        </div>
    </div>

    <!-- 1. Generate New Invoice Modal -->
    <div x-show="createModalOpen" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs"
             @click.outside="createModalOpen = false">
            
            <form action="{{ route('owner.billing.store') }}" method="POST">
                @csrf

                <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-xs">Generate Subscription Invoice</h3>
                            <p class="text-[11px] text-slate-500">Auto-populates plan, cycle & billing amount from ISP organization</p>
                        </div>
                    </div>
                    <button type="button" @click="createModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Select ISP Organization *</label>
                        <select name="tenant_id" x-model="createForm.tenant_id" @change="onCreateTenantChange()" required class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold focus:bg-white focus:border-blue-500 focus:outline-hidden">
                            <option value="">Choose tenant...</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}">
                                    {{ $t->name }} (Plan: {{ $t->activeSubscription?->plan?->name ?? $t->plan?->name ?? 'Standard' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <template x-if="selectedTenantInfo">
                        <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200 grid grid-cols-3 gap-2 text-[11px]">
                            <div>
                                <span class="text-slate-400 block text-[9.5px] uppercase font-bold">Active Plan</span>
                                <span class="font-bold text-slate-800" x-text="selectedTenantInfo.plan_name"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9.5px] uppercase font-bold">Current Expiry</span>
                                <span class="font-mono font-semibold text-slate-700" x-text="selectedTenantInfo.expires_at"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-slate-400 block text-[9.5px] uppercase font-bold">Org Status</span>
                                <span class="font-bold text-emerald-700" x-text="selectedTenantInfo.status"></span>
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">SaaS Plan</label>
                            <select name="saas_plan_id" x-model="createForm.saas_plan_id" @change="recalculateCreateAmount(false)" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-blue-500 focus:outline-hidden">
                                <option value="">Tenant's Active Plan</option>
                                @foreach($plans as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (@currency($p->monthly_price)/mo)</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Billing Cycle</label>
                            <select name="billing_cycle" x-model="createForm.billing_cycle" @change="recalculateCreateAmount(false)" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold focus:bg-white focus:border-blue-500 focus:outline-hidden">
                                <option value="monthly">Monthly (+1 Month)</option>
                                <option value="yearly">Yearly (+1 Year)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Discount ({{ $currencySymbol ?? '৳' }})</label>
                            <input type="number" step="0.01" min="0" name="discount" x-model="createForm.discount" @input="recalculateCreateAmount(false)" placeholder="0.00" class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono focus:bg-white focus:border-blue-500 focus:outline-hidden">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Billing Amount ({{ $currencySymbol ?? '৳' }}) *</label>
                            <input type="number" step="0.01" min="0" name="amount" x-model="createForm.amount" required placeholder="Auto-calculated" class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-200 text-slate-900 text-xs font-mono font-bold focus:bg-white focus:border-blue-500 focus:outline-hidden">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Method</label>
                            <select name="payment_method" x-model="createForm.payment_method" class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-blue-500 focus:outline-hidden">
                                <option value="online">Online Gateway</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="cash">Cash / Manual</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Due Date</label>
                            <input type="date" name="due_date" x-model="createForm.due_date" class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-blue-500 focus:outline-hidden">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Initial Status</label>
                            <select name="status" x-model="createForm.status" required class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold focus:bg-white focus:border-blue-500 focus:outline-hidden">
                                <option value="unpaid">Unpaid (Pending)</option>
                                <option value="paid">Paid (Settled)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Transaction ID (Trx ID)</label>
                            <input type="text" name="trx_id" x-model="createForm.trx_id" placeholder="e.g. TRX99824X" class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono focus:bg-white focus:border-blue-500 focus:outline-hidden">
                        </div>
                    </div>

                    <div class="p-2.5 rounded-md bg-blue-50/70 border border-blue-100 flex items-center gap-2">
                        <input type="checkbox" name="auto_extend_tenant" value="1" checked id="auto_extend_check" class="rounded text-blue-600 focus:ring-blue-500">
                        <label for="auto_extend_check" class="text-slate-700 font-medium text-[11px] cursor-pointer">
                            If marked as Paid, automatically extend tenant's subscription by <strong x-text="createForm.billing_cycle === 'yearly' ? '+1 Year' : '+1 Month'"></strong>
                        </label>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-check"></i>
                        <span>Generate Invoice</span>
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- 2. Edit Invoice Modal -->
    <div x-show="editModalOpen" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs"
             @click.outside="editModalOpen = false">
            
            <form :action="'/owner/billing/invoices/' + editInvoice.id" method="POST">
                @csrf
                @method('PUT')

                <div class="p-4 bg-slate-800 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-edit text-amber-400"></i>
                        <span class="font-bold text-xs">Edit Invoice — <span class="font-mono" x-text="editInvoice.invoice_no"></span></span>
                    </div>
                    <button type="button" @click="editModalOpen = false" class="p-1 text-slate-400 hover:text-white transition">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Invoice Number</label>
                            <input type="text" :value="editInvoice.invoice_no" readonly class="w-full px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 font-mono text-xs cursor-not-allowed">
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Total Amount ({{ $currencyCode ?? 'BDT' }}) *</label>
                            <input type="number" step="0.01" min="0" name="amount" x-model="editInvoice.amount" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-mono font-bold text-xs focus:ring-1 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Status *</label>
                            <select name="status" x-model="editInvoice.status" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold focus:ring-1 focus:ring-blue-500">
                                <option value="unpaid">Unpaid / Due</option>
                                <option value="paid">Paid / Settled</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Due Date</label>
                            <input type="date" name="due_date" x-model="editInvoice.due_date" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Method</label>
                            <select name="payment_method" x-model="editInvoice.payment_method" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                                <option value="Online">Online Gateway</option>
                                <option value="bKash">bKash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cash">Cash / Hand Payment</option>
                                <option value="Manual">Manual Settlement</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Transaction ID (Trx ID)</label>
                            <input type="text" name="trx_id" x-model="editInvoice.trx_id" placeholder="e.g. TRX99824X" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono focus:ring-1 focus:ring-blue-500">
                        </div>
                    </div>

                    <div x-show="editInvoice.status === 'paid'">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Paid Settlement Date</label>
                        <input type="date" name="paid_at" x-model="editInvoice.paid_at" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                    </div>

                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="editModalOpen = false" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-save"></i>
                        <span>Save Invoice Updates</span>
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
    function confirmDeleteInvoice(invoiceId, invoiceNo) {
        Swal.fire({
            title: 'Delete Billing Invoice?',
            html: `
                <div class="text-left text-xs space-y-2 mt-2">
                    <p class="text-slate-700">Are you sure you want to permanently delete invoice <strong>"${invoiceNo}"</strong>?</p>
                    <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11.5px]">
                        <i class="fas fa-exclamation-triangle mr-1 text-rose-600"></i>
                        This will remove the transaction record from accounting metrics.
                    </div>
                </div>
            `,
            icon: 'warning',
            iconColor: '#e11d48',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash-alt mr-1"></i> Yes, Delete Invoice',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
                popup: 'rounded-2xl shadow-2xl border border-slate-200',
                title: 'text-sm font-bold text-slate-900',
                confirmButton: 'rounded-lg text-xs font-bold px-4 py-2 shadow-xs',
                cancelButton: 'rounded-lg text-xs font-semibold px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 border-0'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-invoice-form-' + invoiceId).submit();
            }
        });
    }
</script>
@endpush
