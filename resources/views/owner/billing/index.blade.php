@extends('owner.layouts.app')

@section('page-title', 'Billing & Invoices')

@section('content')
@php
    $billingModal = session('billing_modal');
    $billingModalId = session('billing_modal_id');
@endphp
<div class="space-y-3"
     @scroll.window="activeMenuInvoice = null"
     @resize.window="activeMenuInvoice = null"
     @keydown.escape.window="activeMenuInvoice = null; createModalOpen = false; editModalOpen = false"
     x-data="ownerBillingPage()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-file-invoice-dollar text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Billing &amp; Invoices</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
            <button type="button"
                    @click="openCreate()"
                    class="h-[34px] px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[10px]"></i>
                <span>Generate Invoice</span>
            </button>
        </div>
    </div>

    {{-- Global KPI Cards (6 Cards, @currency) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Realized Revenue" :value="currency($totalRevenue)" icon="fa-sack-dollar" theme="emerald" meta="All-time paid" />
        <x-owner.kpi-card title="This Month" :value="currency($thisMonthRevenue)" icon="fa-calendar-check" theme="blue" :meta="date('M Y') . ' paid'" />
        <x-owner.kpi-card title="Pending Dues" :value="currency($pendingRevenue)" icon="fa-hourglass-half" theme="amber" meta="Unpaid invoices" />
        <x-owner.kpi-card title="Estimated MRR" :value="currency($estimatedMrr)" icon="fa-chart-line" theme="purple" meta="Active run-rate" />
        <x-owner.kpi-card title="Total Invoices" :value="number_format($totalInvoicesCount)" icon="fa-file-invoice" theme="slate" meta="All records" />
        <x-owner.kpi-card title="Overdue" :value="number_format($overdueCount)" icon="fa-triangle-exclamation" theme="rose" meta="Past due date" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar action="{{ route('owner.billing.index') }}" reset-url="{{ route('owner.billing.index') }}" form-id="owner-billing-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <label for="billing-search" class="sr-only">Search invoices</label>
                <input id="billing-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Invoice #, Trx ID, company, phone..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="tenant_id" aria-label="Tenant" class="h-[34px] w-full md:w-44 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All ISP Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Invoice status" class="h-[34px] w-full md:w-32 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
                <option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
            </select>
            <select name="payment_method" aria-label="Payment method" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Methods</option>
                <option value="bkash" @selected(request('payment_method') === 'bkash')>bKash</option>
                <option value="nagad" @selected(request('payment_method') === 'nagad')>Nagad</option>
                <option value="bank" @selected(request('payment_method') === 'bank')>Bank Transfer</option>
                <option value="cash" @selected(request('payment_method') === 'cash')>Cash / Manual</option>
                <option value="online" @selected(request('payment_method') === 'online')>Online PGW</option>
            </select>
            <select name="per_page" aria-label="Invoices per page" class="h-[34px] w-full md:w-28 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Invoices Table (Single-line nowrap cells, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$invoices->isNotEmpty()"
        empty-title="No invoices found"
        empty-message="Generate an invoice to get started."
        empty-icon="fa-file-invoice-dollar"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">Invoice #</th>
                <th class="text-center">ISP Organization</th>
                <th class="text-center">Plan</th>
                <th class="text-center">Amount</th>
                <th class="text-center">Due</th>
                <th class="text-center">Date</th>
                <th class="no-sort text-center">Status</th>
                <th class="no-sort text-center w-16">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach ($invoices as $inv)
                @php
                    $isOverdue = $inv->status === 'unpaid' && $inv->due_date && \Carbon\Carbon::parse($inv->due_date)->isPast();
                    $dueAmt = $inv->status === 'paid' ? 0 : (float) ($inv->due_amount ?: $inv->amount);
                    $invJson = [
                        'id' => $inv->id,
                        'invoice_no' => $inv->invoice_no,
                        'amount' => (float) $inv->amount,
                        'status' => $inv->status,
                        'payment_method' => strtolower((string) ($inv->payment_method ?: '')),
                        'trx_id' => $inv->trx_id ?? '',
                        'raw_due_date' => $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->toDateString() : '',
                        'raw_paid_at' => $inv->paid_at ? \Carbon\Carbon::parse($inv->paid_at)->toDateString() : '',
                        'show_url' => route('owner.invoices.show', $inv),
                        'print_url' => route('owner.invoices.print', $inv),
                        'update_url' => route('owner.billing.update', $inv),
                        'toggle_url' => route('owner.billing.toggle-status', $inv),
                    ];
                @endphp
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono whitespace-nowrap">
                        <a href="{{ route('owner.invoices.show', $inv) }}" class="font-semibold text-cyan-700 hover:underline">{{ $inv->invoice_no }}</a>
                    </td>
                    <td class="text-left whitespace-nowrap">
                        @if($inv->tenant)
                            <a href="{{ route('owner.tenants.show', $inv->tenant) }}" class="font-semibold text-slate-800 hover:text-cyan-700 transition">{{ $inv->tenant->company_name ?: $inv->tenant->name }}</a>
                        @else
                            <span class="text-slate-400 italic">Deleted Tenant</span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 font-semibold text-[10px]">
                            {{ $inv->plan->name ?? ($inv->tenant->plan->name ?? 'Custom') }}
                        </span>
                    </td>
                    <td class="text-right font-mono font-semibold text-slate-900 whitespace-nowrap">@currency($inv->amount)</td>
                    <td class="text-right font-mono whitespace-nowrap {{ $dueAmt > 0 ? 'text-amber-700 font-semibold' : 'text-slate-400' }}">@currency($dueAmt)</td>
                    <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                        @if($inv->status === 'paid' && $inv->paid_at)
                            {{ \Carbon\Carbon::parse($inv->paid_at)->format('d-m-Y') }}
                        @else
                            {{ $inv->due_date ? \Carbon\Carbon::parse($inv->due_date)->format('d-m-Y') : '—' }}
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        @if($inv->status === 'paid')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Paid
                            </span>
                        @elseif($inv->status === 'cancelled')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Cancelled
                            </span>
                        @elseif($isOverdue)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Overdue
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Unpaid
                            </span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                data-invoice-id="{{ $inv->id }}"
                                data-invoice='@json($invJson)'
                                @click.stop="toggleMenu({{ \Illuminate\Support\Js::from($invJson) }}, $event)"
                                aria-label="Actions"
                                class="w-7 h-7 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 border border-slate-200 transition inline-flex items-center justify-center cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-xs"></i>
                        </button>
                        <form id="delete-invoice-form-{{ $inv->id }}" action="{{ route('owner.billing.destroy', $inv) }}" method="POST" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>

        <x-slot:pagination>
            @if($invoices->hasPages() || $invoices->total() > 0)
                {{ $invoices->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Global Floating 3-Dot Action Drawer (Outside table, fixed z-50) --}}
    <div x-show="activeMenuInvoice !== null"
         @click.outside="activeMenuInvoice = null"
         :style="{ top: menuPos.top, right: menuPos.right }"
         class="fixed z-50 w-44 bg-white rounded-md shadow-xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100"
         x-cloak>
        <div class="py-1">
            <a :href="activeMenuInvoice ? activeMenuInvoice.show_url : '#'"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-semibold flex items-center gap-2 transition">
                <i class="fas fa-eye text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>View Details</span>
            </a>
            <a :href="activeMenuInvoice ? activeMenuInvoice.print_url : '#'" target="_blank"
               class="w-full px-3 py-1.5 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-semibold flex items-center gap-2 transition">
                <i class="fas fa-print text-blue-600 w-3.5 text-center text-[11px]"></i>
                <span>Print A4</span>
            </a>
            <button type="button"
                    @click="if (activeMenuInvoice) copyText(activeMenuInvoice.invoice_no); activeMenuInvoice = null;"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-semibold flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-copy text-slate-500 w-3.5 text-center text-[11px]"></i>
                <span>Copy Invoice #</span>
            </button>
        </div>
        <div class="py-1">
            <button type="button"
                    @click="const inv = activeMenuInvoice; activeMenuInvoice = null; openEdit(inv);"
                    class="w-full px-3 py-1.5 hover:bg-amber-50 text-slate-700 hover:text-amber-700 font-semibold flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-pen text-amber-500 w-3.5 text-center text-[11px]"></i>
                <span>Edit Invoice</span>
            </button>
            <form :action="activeMenuInvoice ? activeMenuInvoice.toggle_url : '#'" method="POST">
                @csrf
                <button type="submit" class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-semibold flex items-center gap-2 transition cursor-pointer">
                    <i class="fas w-3.5 text-center text-[11px]" :class="activeMenuInvoice && activeMenuInvoice.status === 'paid' ? 'fa-rotate-left text-amber-500' : 'fa-check text-emerald-500'"></i>
                    <span x-text="activeMenuInvoice && activeMenuInvoice.status === 'paid' ? 'Mark Unpaid' : 'Mark Paid'"></span>
                </button>
            </form>
        </div>
        <div class="py-1">
            <button type="button"
                    @click="const inv = activeMenuInvoice; activeMenuInvoice = null; confirmDeleteInvoice(inv.id, inv.invoice_no);"
                    class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 font-semibold flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-trash-alt text-rose-500 w-3.5 text-center text-[11px]"></i>
                <span>Delete Invoice</span>
            </button>
        </div>
    </div>

    {{-- 1. Generate Invoice Modal (Light natural, novalidate, inline @error) --}}
    <div x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs" @click.away="createModalOpen = false">
            <form id="create-invoice-form" action="{{ route('owner.billing.store') }}" method="POST" novalidate @submit="submitting = true">
                @csrf
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs"><i class="fas fa-plus"></i></span>
                        <h3 class="font-semibold text-slate-800 text-xs">Generate Invoice</h3>
                    </div>
                    <button type="button" @click="createModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
                </div>

                <div class="p-4 space-y-3">
                    <div class="space-y-1">
                        <label for="create_tenant_id" class="block text-[11px] font-semibold text-slate-700">ISP Organization <span class="text-rose-500">*</span></label>
                        <select id="create_tenant_id" name="tenant_id" x-model="createForm.tenant_id" @change="onCreateTenantChange()"
                                class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('tenant_id')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="">-- Select Organization --</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}">{{ $t->company_name ?: $t->name }}</option>
                            @endforeach
                        </select>
                        @if($billingModal === 'create') @error('tenant_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="create_plan_id" class="block text-[11px] font-semibold text-slate-700">SaaS Plan</label>
                            <select id="create_plan_id" name="saas_plan_id" x-model="createForm.saas_plan_id" @change="recalculateCreateAmount(false)"
                                    class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('saas_plan_id')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <option value="">Tenant's Active Plan</option>
                                @foreach($plans as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (@currency($p->monthly_price)/mo)</option>
                                @endforeach
                            </select>
                            @if($billingModal === 'create') @error('saas_plan_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_billing_cycle" class="block text-[11px] font-semibold text-slate-700">Billing Cycle</label>
                            <select id="create_billing_cycle" name="billing_cycle" x-model="createForm.billing_cycle" @change="recalculateCreateAmount(false)"
                                    class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('billing_cycle')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                            @if($billingModal === 'create') @error('billing_cycle') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_discount" class="block text-[11px] font-semibold text-slate-700">Discount</label>
                            <input id="create_discount" type="number" step="0.01" min="0" name="discount" x-model="createForm.discount" @input="recalculateCreateAmount(false)" placeholder="0.00"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('discount')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($billingModal === 'create') @error('discount') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_amount" class="block text-[11px] font-semibold text-slate-700">Billing Amount <span class="text-rose-500">*</span></label>
                            <input id="create_amount" type="number" step="0.01" min="0" name="amount" x-model="createForm.amount" placeholder="0.00"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('amount')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-900 text-xs font-mono font-semibold focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($billingModal === 'create') @error('amount') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_due_date" class="block text-[11px] font-semibold text-slate-700">Due Date</label>
                            <input id="create_due_date" type="date" name="due_date" x-model="createForm.due_date"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('due_date')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($billingModal === 'create') @error('due_date') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_notes" class="block text-[11px] font-semibold text-slate-700">Notes</label>
                            <input id="create_notes" type="text" name="notes" value="{{ $billingModal === 'create' ? old('notes') : '' }}" placeholder="Optional note"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'create' && $errors->has('notes')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @if($billingModal === 'create') @error('notes') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>
                    </div>
                </div>

                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="h-[34px] px-3.5 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="submitting" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs shadow-xs transition cursor-pointer">Generate Invoice</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. Edit Invoice Modal (Light header, rounded-xl, novalidate, inline @error) --}}
    <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs" @click.away="editModalOpen = false">
            <template x-if="editInvoice">
                <form id="edit-invoice-form" :action="editInvoice.update_url" method="POST" novalidate @submit="submitting = true">
                    @csrf
                    @method('PUT')
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center text-xs"><i class="fas fa-pen"></i></span>
                            <h3 class="font-semibold text-slate-800 text-xs">Edit Invoice <span class="font-mono text-slate-500" x-text="editInvoice.invoice_no"></span></h3>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
                    </div>

                    <div class="p-4 space-y-3 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="block text-[11px] font-semibold text-slate-700">Invoice Number</label>
                                <input type="text" :value="editInvoice.invoice_no" readonly class="w-full h-[34px] px-3 rounded-md bg-slate-100 border border-slate-200 text-slate-600 font-mono text-xs cursor-not-allowed">
                            </div>

                            <div class="space-y-1">
                                <label for="edit_amount" class="block text-[11px] font-semibold text-slate-700">Total Amount <span class="text-rose-500">*</span></label>
                                <input id="edit_amount" type="number" step="0.01" min="0" name="amount" x-model="editInvoice.amount"
                                       class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'edit' && $errors->has('amount')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 font-mono font-semibold text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                @if($billingModal === 'edit') @error('amount') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_status" class="block text-[11px] font-semibold text-slate-700">Status <span class="text-rose-500">*</span></label>
                                <select id="edit_status" name="status" x-model="editInvoice.status"
                                        class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border {{ ($billingModal === 'edit' && $errors->has('status')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    <option value="">-- Select Status --</option>
                                    <option value="unpaid">Unpaid / Due</option>
                                    <option value="paid">Paid / Settled</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                @if($billingModal === 'edit') @error('status') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_due_date" class="block text-[11px] font-semibold text-slate-700">Due Date</label>
                                <input id="edit_due_date" type="date" name="due_date" x-model="editInvoice.raw_due_date"
                                       class="w-full h-[34px] px-3 rounded-md bg-slate-50 border {{ ($billingModal === 'edit' && $errors->has('due_date')) ? 'border-rose-500' : 'border-slate-300' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                @if($billingModal === 'edit') @error('due_date') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_payment_method" class="block text-[11px] font-semibold text-slate-700">Payment Method</label>
                                <select id="edit_payment_method" name="payment_method" x-model="editInvoice.payment_method"
                                        class="w-full h-[34px] px-2.5 rounded-md bg-slate-50 border border-slate-300 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    <option value="">-- Select Method --</option>
                                    <option value="online">Online Gateway</option>
                                    <option value="bkash">bKash</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="manual">Manual Settlement</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label for="edit_trx_id" class="block text-[11px] font-semibold text-slate-700">Transaction ID</label>
                                <input id="edit_trx_id" type="text" name="trx_id" x-model="editInvoice.trx_id" placeholder="e.g. TRX99824X"
                                       class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-300 text-slate-800 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            </div>
                        </div>

                        <div x-show="editInvoice.status === 'paid'" class="space-y-1">
                            <label for="edit_paid_at" class="block text-[11px] font-semibold text-slate-700">Paid Date</label>
                            <input id="edit_paid_at" type="date" name="paid_at" x-model="editInvoice.raw_paid_at"
                                   class="w-full h-[34px] px-3 rounded-md bg-slate-50 border border-slate-300 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] px-3.5 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-xs transition cursor-pointer">Cancel</button>
                        <button type="submit" :disabled="submitting" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs shadow-xs transition cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function escapeBillingHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[ch]);
}

function ownerBillingPage() {
    return {
        createModalOpen: false,
        editModalOpen: false,
        submitting: false,
        activeMenuInvoice: null,
        menuPos: { top: '0px', right: '0px' },
        tenantBillingMeta: @js($tenantBillingMeta ?? []),
        planBillingMeta: @js($planBillingMeta ?? []),
        createForm: {
            tenant_id: '{{ $billingModal === "create" ? old("tenant_id", "") : "" }}',
            saas_plan_id: '{{ $billingModal === "create" ? old("saas_plan_id", "") : "" }}',
            billing_cycle: '{{ $billingModal === "create" ? old("billing_cycle", "monthly") : "monthly" }}',
            discount: '{{ $billingModal === "create" ? old("discount", "0") : "0" }}',
            amount: '{{ $billingModal === "create" ? old("amount", "") : "" }}',
            due_date: '{{ $billingModal === "create" ? old("due_date", date("Y-m-d", strtotime("+7 days"))) : date("Y-m-d", strtotime("+7 days")) }}',
        },
        selectedTenantInfo: null,
        editInvoice: null,

        init() {
            this.$nextTick(() => {
                document.querySelectorAll('#create-invoice-form, #edit-invoice-form').forEach((form) => {
                    form.querySelectorAll('input, select').forEach((el) => {
                        ['input', 'change'].forEach((evt) => {
                            el.addEventListener(evt, () => {
                                el.classList.remove('border-rose-500');
                                el.classList.add('border-slate-300');
                                const err = el.closest('div.space-y-1')?.querySelector('p.text-rose-600');
                                if (err) err.remove();
                            });
                        });
                    });
                });
            });

            @if($billingModal === 'create')
                this.createModalOpen = true;
                this.$nextTick(() => document.querySelector('#create-invoice-form .border-rose-500')?.focus());
            @elseif($billingModal === 'edit' && $billingModalId)
                const btn = document.querySelector('button[data-invoice-id="{{ (int) $billingModalId }}"]');
                if (btn?.dataset.invoice) {
                    const parsed = JSON.parse(btn.dataset.invoice);
                    parsed.amount = @json(old('amount')) ?? parsed.amount;
                    parsed.status = @json(old('status')) || parsed.status;
                    parsed.raw_due_date = @json(old('due_date')) || parsed.raw_due_date;
                    parsed.raw_paid_at = @json(old('paid_at')) || parsed.raw_paid_at;
                    parsed.payment_method = @json(old('payment_method')) ?? parsed.payment_method;
                    parsed.trx_id = @json(old('trx_id')) ?? parsed.trx_id;
                    this.editInvoice = parsed;
                    this.editModalOpen = true;
                    this.$nextTick(() => document.querySelector('#edit-invoice-form .border-rose-500')?.focus());
                }
            @endif
        },

        openCreate() {
            this.submitting = false;
            this.createModalOpen = true;
        },

        onCreateTenantChange() {
            const meta = this.tenantBillingMeta[this.createForm.tenant_id] || null;
            this.selectedTenantInfo = meta;
            if (!meta) {
                this.createForm.saas_plan_id = '';
                this.createForm.billing_cycle = 'monthly';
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
            const disc = Math.max(0, Number(this.createForm.discount || 0));
            this.createForm.amount = Math.max(0, base - disc).toFixed(2);
        },

        toggleMenu(invoice, event) {
            if (this.activeMenuInvoice && this.activeMenuInvoice.id === invoice.id) {
                this.activeMenuInvoice = null;
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            this.menuPos = {
                top: (spaceBelow < 220 ? Math.max(10, rect.top - 210) : rect.bottom + 4) + 'px',
                right: Math.max(10, window.innerWidth - rect.right) + 'px',
            };
            this.activeMenuInvoice = invoice;
        },

        openEdit(invoice) {
            this.submitting = false;
            this.editInvoice = { ...invoice };
            this.editModalOpen = true;
        },

        copyText(text) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(() => {
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Copied: ' + text, showConfirmButton: false, timer: 1500 });
                }
            }).catch(() => {});
        }
    };
}

function confirmDeleteInvoice(invoiceId, invoiceNo) {
    const safeNo = escapeBillingHtml(invoiceNo);
    Swal.fire({
        title: 'Delete Invoice?',
        html: `<p class="text-xs text-slate-700">Permanently delete unpaid invoice <strong>"${safeNo}"</strong>?</p>`,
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
            document.getElementById('delete-invoice-form-' + invoiceId)?.submit();
        }
    });
}
</script>
@endpush
