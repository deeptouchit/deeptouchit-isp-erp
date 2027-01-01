@extends('tenant.layouts.app')

@section('title', __('Salary & Payroll') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
@php
    $canManagePayroll = (bool) ($payrollPermissions['canManage'] ?? false);
    $canPayPayroll = (bool) ($payrollPermissions['canPay'] ?? false);
    $canDeletePayroll = (bool) ($payrollPermissions['canDelete'] ?? false);
    $canExportPayroll = (bool) ($payrollPermissions['canExport'] ?? false);
    $headerActionCount = ($canExportPayroll ? 1 : 0) + ($canManagePayroll ? 3 : 0);
    $headerGridCols = match ($headerActionCount) {
        1 => 'grid-cols-1',
        3 => 'grid-cols-3',
        default => 'grid-cols-2',
    };
@endphp
<div class="space-y-3" x-data="staffPayrollManager()" @scroll.window="closeActionMenu()" @resize.window="closeActionMenu()" @keydown.escape.window="closeActionMenu()">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-money-check-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Salary & Payroll') }}</h1>
        </div>
        @if($headerActionCount > 0)
            <div class="grid {{ $headerGridCols }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($canExportPayroll)
                    <a href="{{ route('tenant.staff.payroll.export', ['month' => $selectedMonth, 'status' => $statusFilter, 'search' => $search]) }}" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-md text-[11px] sm:text-xs font-semibold transition whitespace-nowrap">
                        <i class="fas fa-file-excel text-emerald-600 text-[11px]"></i>
                        <span>{{ __('Export CSV') }}</span>
                    </a>
                @endif
                @if($canManagePayroll)
                    <button type="button" @click="openAdvanceModal()" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-md text-[11px] sm:text-xs font-semibold transition whitespace-nowrap cursor-pointer">
                        <i class="fas fa-hand-holding-dollar text-[11px]"></i>
                        <span>{{ __('Give Advance') }}</span>
                    </button>
                    <button type="button" @click="openAddPayrollModal()" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-md text-[11px] sm:text-xs font-semibold transition whitespace-nowrap cursor-pointer">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>{{ __('Add Payroll') }}</span>
                    </button>
                    <form x-ref="generateForm" method="POST" action="{{ route('tenant.staff.payroll.generate') }}" @submit.prevent="confirmGenerate()" class="m-0">
                        @csrf
                        <input type="hidden" name="salary_month" value="{{ $selectedMonth }}">
                        <button type="submit" class="w-full h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-[11px] sm:text-xs font-semibold shadow-xs transition whitespace-nowrap cursor-pointer">
                            <i class="fas fa-wand-magic-sparkles text-[11px]"></i>
                            <span>{{ __('Generate Payroll') }}</span>
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-md px-3 py-2 text-xs space-y-0.5">
            @foreach($errors->all() as $err)
                <div><i class="fas fa-circle-exclamation mr-1"></i> {{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- 2. KPI Strip (6 Compact Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Staff') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 block truncate">{{ $stats['staff_count'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-users"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Net Payable') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 block truncate">@currency($stats['total_net'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Paid Salary') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 block truncate">@currency($stats['total_paid'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-circle-check"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Due Salary') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 block truncate">@currency($stats['total_due'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-clock"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Advance Deducted') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 block truncate">@currency($stats['total_advance_deducted'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-minus-circle"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Pending Advances') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-800 block truncate">@currency($stats['pending_advances'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-700 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-hand-holding-dollar"></i></div>
        </div>
    </div>

    {{-- 3. Segmented Tab Bar --}}
    <div class="bg-white p-1 rounded-md border border-slate-200 shadow-xs inline-flex flex-wrap gap-1 w-full sm:w-auto">
        <button type="button"
                @click="switchTab('payroll')"
                :class="activeTab === 'payroll' ? 'bg-cyan-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100'"
                class="flex-1 sm:flex-initial h-[32px] px-3 rounded-md text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition whitespace-nowrap cursor-pointer">
            <i class="fas fa-file-invoice-dollar text-[11px]"></i>
            <span>{{ __('Monthly Payroll Sheet') }}</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'payroll' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-600'">{{ $payrolls->total() }}</span>
        </button>
        @if($canManagePayroll)
            <button type="button"
                    @click="switchTab('setup')"
                    :class="activeTab === 'setup' ? 'bg-cyan-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100'"
                    class="flex-1 sm:flex-initial h-[32px] px-3 rounded-md text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition whitespace-nowrap cursor-pointer">
                <i class="fas fa-sliders text-[11px]"></i>
                <span>{{ __('Staff Salary Setup') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'setup' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-600'">{{ $staffList->count() }}</span>
            </button>
        @endif
        <button type="button"
                @click="switchTab('advances')"
                :class="activeTab === 'advances' ? 'bg-cyan-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100'"
                class="flex-1 sm:flex-initial h-[32px] px-3 rounded-md text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition whitespace-nowrap cursor-pointer">
            <i class="fas fa-hand-holding-dollar text-[11px]"></i>
            <span>{{ __('Recent Staff Advances') }}</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono" :class="activeTab === 'advances' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-600'">{{ $recentAdvances->total() }}</span>
        </button>
    </div>

    {{-- TAB 1: Monthly Payroll Sheet --}}
    <div x-show="activeTab === 'payroll'" class="space-y-3">
        <form method="GET" action="{{ route('tenant.staff.payroll.index') }}" class="bg-white p-2.5 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center gap-2">
            <input type="hidden" name="tab" value="payroll">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Search staff or voucher...') }}" class="h-[34px] flex-1 bg-slate-50 border border-slate-200 rounded-md px-3 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
            <input type="month" name="month" value="{{ $selectedMonth }}" class="h-[34px] sm:w-40 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-none">
            <select name="status" class="h-[34px] sm:w-36 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>{{ __('All Status') }}</option>
                <option value="unpaid" {{ $statusFilter === 'unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                <option value="partial" {{ $statusFilter === 'partial' ? 'selected' : '' }}>{{ __('Partial') }}</option>
                <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
            </select>
            <select name="per_page" onchange="this.form.submit()" class="h-[34px] sm:w-28 bg-slate-50 border border-slate-200 rounded-md px-2 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
                @foreach([15, 20, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ ($perPage ?? 20) == $pp ? 'selected' : '' }}>{{ $pp }} / {{ __('page') }}</option>
                @endforeach
            </select>
            <div class="flex items-center gap-1.5">
                <button type="submit" class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold transition whitespace-nowrap cursor-pointer">{{ __('Filter') }}</button>
                <a href="{{ route('tenant.staff.payroll.index', ['tab' => 'payroll']) }}" class="h-[34px] px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-md text-xs font-semibold inline-flex items-center transition whitespace-nowrap">{{ __('Reset') }}</a>
            </div>
        </form>

        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center">{{ __('Voucher') }}</th>
                            <th class="text-center">{{ __('Staff Name') }}</th>
                            <th class="text-center">{{ __('Basic') }}</th>
                            <th class="text-center">{{ __('Allowance') }}</th>
                            <th class="text-center">{{ __('Bonus') }}</th>
                            <th class="text-center">{{ __('Advance') }}</th>
                            <th class="text-center">{{ __('Net Payable') }}</th>
                            <th class="text-center">{{ __('Paid') }}</th>
                            <th class="text-center">{{ __('Due') }}</th>
                            <th class="text-center no-sort">{{ __('Status') }}</th>
                            <th class="text-center no-sort w-14">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payrolls as $p)
                            @php
                                $pPayload = [
                                    'kind' => 'payroll',
                                    'id' => $p->id,
                                    'user_id' => $p->user_id,
                                    'name' => $p->user?->name ?? '-',
                                    'salary_month' => $p->salary_month,
                                    'basic_salary' => (float) $p->basic_salary,
                                    'allowance' => (float) $p->allowance,
                                    'commission_bonus' => (float) $p->commission_bonus,
                                    'advance_deduction' => (float) $p->advance_deduction,
                                    'other_deduction' => (float) $p->other_deduction,
                                    'paid_amount' => (float) $p->paid_amount,
                                    'due_amount' => (float) $p->due_amount,
                                    'payment_method' => $p->payment_method,
                                    'notes' => $p->notes ?? '',
                                    'payslip_url' => route('tenant.staff.payroll.payslip', $p->id),
                                    'delete_url' => route('tenant.staff.payroll.destroy', $p->id),
                                ];
                            @endphp
                            <tr>
                                <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $p->voucher_no }}</td>
                                <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $p->user?->name ?? '-' }}</td>
                                <td class="text-right font-mono whitespace-nowrap">@currency($p->basic_salary)</td>
                                <td class="text-right font-mono whitespace-nowrap">@currency($p->allowance)</td>
                                <td class="text-right font-mono whitespace-nowrap">@currency($p->commission_bonus)</td>
                                <td class="text-right font-mono text-amber-700 whitespace-nowrap">@currency($p->advance_deduction)</td>
                                <td class="text-right font-mono font-bold text-slate-900 whitespace-nowrap">@currency($p->net_payable)</td>
                                <td class="text-right font-mono text-emerald-700 whitespace-nowrap">@currency($p->paid_amount)</td>
                                <td class="text-right font-mono text-rose-700 whitespace-nowrap">@currency($p->due_amount)</td>
                                <td class="text-center whitespace-nowrap">
                                    @if($p->status === 'paid')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ __('PAID') }}</span>
                                    @elseif($p->status === 'partial')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">{{ __('PARTIAL') }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">{{ __('UNPAID') }}</span>
                                    @endif
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <button type="button" @click.stop="openActionMenu($event, {{ json_encode($pPayload) }})" class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center transition cursor-pointer" aria-label="{{ __('Action') }}">
                                        <i class="fas fa-ellipsis-vertical text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-8 text-slate-400 text-xs">{{ __('No payroll sheets generated for this month. Set salary profiles below, then click Generate Payroll.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($payrolls->hasPages())
                <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/60">
                    {{ $payrolls->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- TAB 2: Staff Salary Setup --}}
    @if($canManagePayroll)
    <div x-show="activeTab === 'setup'" x-cloak class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">{{ __('Staff Name') }}</th>
                        <th class="text-center">{{ __('Role') }}</th>
                        <th class="text-center">{{ __('Basic Salary') }}</th>
                        <th class="text-center">{{ __('Allowance') }}</th>
                        <th class="text-center">{{ __('Pending Advance') }}</th>
                        <th class="text-center">{{ __('Method') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center no-sort w-14">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffList as $staff)
                        @php
                            $prof = $profiles->get($staff->id);
                            $pendingAdv = (float) ($pendingAdvancesByUser->get($staff->id) ?? 0);
                            $sPayload = [
                                'kind' => 'setup',
                                'user_id' => $staff->id,
                                'name' => $staff->name,
                                'basic_salary' => $prof?->basic_salary ?? '',
                                'monthly_allowance' => $prof?->monthly_allowance ?? 0,
                                'joining_date' => $prof?->joining_date?->format('Y-m-d') ?? '',
                                'payment_method' => $prof?->payment_method ?? 'CASH',
                                'payment_account' => $prof?->payment_account ?? '',
                            ];
                        @endphp
                        <tr>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $staff->name }}</td>
                            <td class="text-center text-slate-600 whitespace-nowrap">{{ $staff->designation ?: $staff->role }}</td>
                            <td class="text-right font-mono whitespace-nowrap">@currency($prof?->basic_salary ?? 0)</td>
                            <td class="text-right font-mono whitespace-nowrap">@currency($prof?->monthly_allowance ?? 0)</td>
                            <td class="text-right font-mono text-amber-700 whitespace-nowrap">@currency($pendingAdv)</td>
                            <td class="text-center font-mono whitespace-nowrap">{{ $prof?->payment_method ?? 'CASH' }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $staff->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ strtoupper($staff->status ?? 'active') }}</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click.stop="openActionMenu($event, {{ json_encode($sPayload) }})" class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center transition cursor-pointer" aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-vertical text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- TAB 3: Recent Staff Advances --}}
    <div x-show="activeTab === 'advances'" x-cloak class="space-y-3">
        <form method="GET" action="{{ route('tenant.staff.payroll.index') }}" class="bg-white p-2.5 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center gap-2">
            <input type="hidden" name="tab" value="advances">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="text" name="adv_search" value="{{ $advanceSearch ?? '' }}" placeholder="{{ __('Search staff, voucher or reason...') }}" class="h-[34px] flex-1 bg-slate-50 border border-slate-200 rounded-md px-3 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
            <select name="adv_status" class="h-[34px] sm:w-36 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
                <option value="all" {{ ($advanceStatus ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('All Status') }}</option>
                <option value="pending" {{ ($advanceStatus ?? 'all') === 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                <option value="deducted" {{ ($advanceStatus ?? 'all') === 'deducted' ? 'selected' : '' }}>{{ __('Deducted') }}</option>
            </select>
            <div class="flex items-center gap-1.5">
                <button type="submit" class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold transition whitespace-nowrap cursor-pointer">{{ __('Filter') }}</button>
                <a href="{{ route('tenant.staff.payroll.index', ['tab' => 'advances', 'month' => $selectedMonth]) }}" class="h-[34px] px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-md text-xs font-semibold inline-flex items-center transition whitespace-nowrap">{{ __('Reset') }}</a>
            </div>
        </form>

        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center">{{ __('Date') }}</th>
                            <th class="text-center">{{ __('Voucher') }}</th>
                            <th class="text-center">{{ __('Staff Name') }}</th>
                            <th class="text-center">{{ __('Reason') }}</th>
                            <th class="text-center">{{ __('Method') }}</th>
                            <th class="text-center">{{ __('Amount') }}</th>
                            <th class="text-center">{{ __('Remaining') }}</th>
                            <th class="text-center no-sort">{{ __('Status') }}</th>
                            <th class="text-center no-sort w-14">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAdvances as $adv)
                            @php
                                $remainingAdv = max(0, (float) $adv->amount - (float) ($adv->deducted_amount ?? 0));
                                $aPayload = [
                                    'kind' => 'advance',
                                    'id' => $adv->id,
                                    'user_id' => $adv->user_id,
                                    'amount' => (float) $adv->amount,
                                    'deducted_amount' => (float) ($adv->deducted_amount ?? 0),
                                    'advance_date' => $adv->advance_date?->format('Y-m-d') ?? date('Y-m-d'),
                                    'payment_method' => $adv->payment_method,
                                    'reason' => $adv->reason ?? '',
                                    'status' => $adv->status,
                                    'delete_url' => route('tenant.staff.payroll.advance.destroy', $adv->id),
                                ];
                            @endphp
                            <tr>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->advance_date?->format('d M Y') }}</td>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->voucher_no }}</td>
                                <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $adv->user?->name ?? '-' }}</td>
                                <td class="text-left text-slate-600 whitespace-nowrap">{{ $adv->reason ?: '-' }}</td>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->payment_method }}</td>
                                <td class="text-right font-mono font-semibold text-slate-800 whitespace-nowrap">@currency($adv->amount)</td>
                                <td class="text-right font-mono font-semibold {{ $remainingAdv > 0 ? 'text-amber-700' : 'text-emerald-700' }} whitespace-nowrap">@currency($remainingAdv)</td>
                                <td class="text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $adv->status === 'deducted' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">{{ strtoupper($adv->status) }}</span>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    <button type="button" @click.stop="openActionMenu($event, {{ json_encode($aPayload) }})" class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center transition cursor-pointer" aria-label="{{ __('Action') }}">
                                        <i class="fas fa-ellipsis-vertical text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-8 text-slate-400 text-xs">{{ __('No advance records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($recentAdvances->hasPages())
                <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/60">
                    {{ $recentAdvances->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- SINGLE GLOBAL FLOATING 3-DOT ACTION DRAWER (Outside Tables & Overflow Wrappers) --}}
    <div x-show="actionMenu.open"
         x-cloak
         @click.outside="closeActionMenu()"
         :style="`top:${actionMenu.top};bottom:${actionMenu.bottom};right:${actionMenu.right};left:${actionMenu.left};`"
         class="fixed z-50 w-44 bg-white rounded-lg border border-slate-200 shadow-xl py-1 text-xs divide-y divide-slate-100">
        {{-- Payroll Actions --}}
        <template x-if="actionMenu.item && actionMenu.item.kind === 'payroll'">
            <div class="py-0.5">
                @if($canPayPayroll)
                    <template x-if="actionMenu.item.due_amount > 0">
                        <button type="button" @click="openPayModal({ id: actionMenu.item.id, name: actionMenu.item.name, basic: actionMenu.item.basic_salary, allowance: actionMenu.item.allowance, advance: actionMenu.item.advance_deduction, already_paid: actionMenu.item.paid_amount, due: actionMenu.item.due_amount, bonus: actionMenu.item.commission_bonus, deduction: actionMenu.item.other_deduction, method: actionMenu.item.payment_method }); closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-emerald-50 text-emerald-700 font-medium flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-money-bill-wave w-3.5 text-center"></i>
                            <span>{{ __('Pay Salary') }}</span>
                        </button>
                    </template>
                @endif
                <a :href="actionMenu.item.payslip_url" target="_blank" @click="closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                    <i class="fas fa-print w-3.5 text-center text-slate-400"></i>
                    <span>{{ __('Print Payslip') }}</span>
                </a>
                @if($canManagePayroll)
                    <button type="button" @click="openEditPayrollModal(actionMenu.item); closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-cyan-50 text-cyan-700 flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-pen-to-square w-3.5 text-center"></i>
                        <span>{{ __('Edit') }}</span>
                    </button>
                @endif
                @if($canDeletePayroll)
                    <template x-if="actionMenu.item.paid_amount <= 0">
                        <form :ref="'delPay' + actionMenu.item.id" method="POST" :action="actionMenu.item.delete_url" @submit.prevent="confirmDelete($event.target, @js(__('Delete this payroll sheet? Any linked advances will be restored to pending.')))" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full px-3 py-2 text-left hover:bg-rose-50 text-rose-600 flex items-center gap-2 cursor-pointer">
                                <i class="fas fa-trash-alt w-3.5 text-center"></i>
                                <span>{{ __('Delete') }}</span>
                            </button>
                        </form>
                    </template>
                @endif
            </div>
        </template>

        @if($canManagePayroll)
        {{-- Salary Setup Actions --}}
        <template x-if="actionMenu.item && actionMenu.item.kind === 'setup'">
            <div class="py-0.5">
                <button type="button" @click="openProfileModal(actionMenu.item); closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-cyan-50 text-cyan-700 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-sliders w-3.5 text-center"></i>
                    <span>{{ __('Set Salary') }}</span>
                </button>
                <button type="button" @click="openAdvanceModal(actionMenu.item.user_id); closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-amber-50 text-amber-700 flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-hand-holding-dollar w-3.5 text-center"></i>
                    <span>{{ __('Give Advance') }}</span>
                </button>
            </div>
        </template>
        @endif

        {{-- Advance Actions --}}
        <template x-if="actionMenu.item && actionMenu.item.kind === 'advance'">
            <div class="py-0.5">
                @if($canManagePayroll || $canDeletePayroll)
                    <template x-if="actionMenu.item.status === 'pending'">
                        <div>
                            @if($canManagePayroll)
                                <button type="button" @click="openEditAdvanceModal(actionMenu.item); closeActionMenu()" class="w-full px-3 py-2 text-left hover:bg-cyan-50 text-cyan-700 flex items-center gap-2 cursor-pointer">
                                    <i class="fas fa-pen-to-square w-3.5 text-center"></i>
                                    <span>{{ __('Edit') }}</span>
                                </button>
                            @endif
                            @if($canDeletePayroll)
                                <template x-if="!actionMenu.item.deducted_amount || actionMenu.item.deducted_amount <= 0">
                                    <form method="POST" :action="actionMenu.item.delete_url" @submit.prevent="confirmDelete($event.target, @js(__('Delete this advance record?')))" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full px-3 py-2 text-left hover:bg-rose-50 text-rose-600 flex items-center gap-2 cursor-pointer">
                                            <i class="fas fa-trash-alt w-3.5 text-center"></i>
                                            <span>{{ __('Delete') }}</span>
                                        </button>
                                    </form>
                                </template>
                            @endif
                        </div>
                    </template>
                @else
                    <div class="px-3 py-2 text-slate-400 text-[11px]">{{ __('View Only') }}</div>
                @endif
                <template x-if="actionMenu.item.status !== 'pending'">
                    <div class="px-3 py-2 text-slate-400 text-[11px]">{{ __('Deducted') }}</div>
                </template>
            </div>
        </template>
    </div>

    @if($canManagePayroll)
    {{-- Modal: Salary Profile --}}
    <div x-show="profileModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="profileModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800">{{ __('Set Salary Profile') }} — <span x-text="profileForm.name"></span></h3>
                <button type="button" @click="profileModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="{{ route('tenant.staff.payroll.profile') }}" novalidate class="p-4 space-y-3 text-xs">
                @csrf
                <input type="hidden" name="user_id" :value="profileForm.user_id">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Basic Salary') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="basic_salary" x-model="profileForm.basic_salary" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Monthly Allowance') }}</label>
                        <input type="number" step="0.01" min="0" name="monthly_allowance" x-model="profileForm.monthly_allowance" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                        <select name="payment_method" x-model="profileForm.payment_method" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                            <option value="CASH">Cash</option>
                            <option value="BKASH">bKash</option>
                            <option value="NAGAD">Nagad</option>
                            <option value="BANK">Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Account / Mobile #') }}</label>
                        <input type="text" name="payment_account" x-model="profileForm.payment_account" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Joining Date') }}</label>
                    <input type="date" name="joining_date" x-model="profileForm.joining_date" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="profileModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md font-semibold cursor-pointer">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Give / Edit Advance --}}
    <div x-show="advanceModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="advanceModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800" x-text="advanceForm.id ? @js(__('Edit Staff Advance')) : @js(__('Give Staff Advance'))"></h3>
                <button type="button" @click="advanceModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" :action="advanceForm.id ? '{{ url('/admin/staff/payroll/advance') }}/' + advanceForm.id : '{{ route('tenant.staff.payroll.advance') }}'" novalidate class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="advanceForm.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Staff') }} <span class="text-rose-500">*</span></label>
                    <select name="user_id" x-model="advanceForm.user_id" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                        <option value="">{{ __('Select Staff') }}</option>
                        @foreach($staffList as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Amount') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="advanceForm.amount" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="advance_date" x-model="advanceForm.advance_date" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                    <select name="payment_method" x-model="advanceForm.payment_method" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                        <option value="CASH">Cash</option>
                        <option value="BKASH">bKash</option>
                        <option value="NAGAD">Nagad</option>
                        <option value="BANK">Bank</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Reason / Note') }}</label>
                    <input type="text" name="reason" x-model="advanceForm.reason" placeholder="{{ __('e.g. Emergency advance') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="advanceModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-amber-600 hover:bg-amber-700 text-white rounded-md font-semibold cursor-pointer" x-text="advanceForm.id ? @js(__('Update')) : @js(__('Record Advance'))"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Add / Edit Payroll Sheet --}}
    <div x-show="payrollModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="payrollModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800" x-text="payrollForm.id ? @js(__('Edit Payroll Sheet')) + ' — ' + payrollForm.name : @js(__('Add Payroll Sheet'))"></h3>
                <button type="button" @click="payrollModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" :action="payrollForm.id ? '{{ url('/admin/staff/payroll') }}/' + payrollForm.id : '{{ route('tenant.staff.payroll.store') }}'" novalidate class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="payrollForm.id"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-2 gap-3" x-show="!payrollForm.id">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Staff') }} <span class="text-rose-500">*</span></label>
                        <select name="user_id" x-model="payrollForm.user_id" @change="onPayrollStaffChange()" :required="!payrollForm.id" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                            <option value="">{{ __('Select Staff') }}</option>
                            @foreach($staffList as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Salary Month') }} <span class="text-rose-500">*</span></label>
                        <input type="month" name="salary_month" x-model="payrollForm.salary_month" :required="!payrollForm.id" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Basic Salary') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="basic_salary" x-model="payrollForm.basic_salary" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Allowance') }}</label>
                        <input type="number" step="0.01" min="0" name="allowance" x-model="payrollForm.allowance" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Bonus') }}</label>
                        <input type="number" step="0.01" min="0" name="commission_bonus" x-model="payrollForm.commission_bonus" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Advance Deducted') }}</label>
                        <input type="number" step="0.01" min="0" name="advance_deduction" x-model="payrollForm.advance_deduction" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Other Deduction') }}</label>
                        <input type="number" step="0.01" min="0" name="other_deduction" x-model="payrollForm.other_deduction" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Paid Amount') }}</label>
                        <input type="number" step="0.01" min="0" name="paid_amount" x-model="payrollForm.paid_amount" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                        <select name="payment_method" x-model="payrollForm.payment_method" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                            <option value="CASH">Cash</option>
                            <option value="BKASH">bKash</option>
                            <option value="NAGAD">Nagad</option>
                            <option value="BANK">Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                        <input type="text" name="notes" x-model="payrollForm.notes" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                    </div>
                </div>
                <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-md flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-600 font-sans">{{ __('Net Payable') }}: <strong class="font-mono text-slate-900" x-text="payrollNetPreview.toFixed(2)"></strong></span>
                    <span class="text-slate-600 font-sans">{{ __('Due') }}: <strong class="font-mono text-rose-700" x-text="payrollDuePreview.toFixed(2)"></strong></span>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="payrollModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" :disabled="submitting" class="h-[34px] px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-semibold cursor-pointer disabled:opacity-50" x-text="payrollForm.id ? @js(__('Update')) : @js(__('Save'))"></button>
                </div>
            </form>
        </div>
    </div>

    @endif

    @if($canPayPayroll)
    {{-- Modal: Pay Salary --}}
    <div x-show="payModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="payModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800">{{ __('Pay Salary') }} — <span x-text="payForm.name"></span></h3>
                <button type="button" @click="payModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/admin/staff/payroll') }}/' + payForm.id + '/pay'" novalidate class="p-4 space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Commission / Bonus') }}</label>
                        <input type="number" step="0.01" min="0" name="commission_bonus" x-model="payForm.bonus" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Other Deduction') }}</label>
                        <input type="number" step="0.01" min="0" name="other_deduction" x-model="payForm.deduction" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Pay Amount') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="payForm.amount" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Method') }} <span class="text-rose-500">*</span></label>
                        <select name="payment_method" x-model="payForm.method" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                            <option value="CASH">Cash</option>
                            <option value="BKASH">bKash</option>
                            <option value="NAGAD">Nagad</option>
                            <option value="BANK">Bank</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Payment Date') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" x-model="payForm.payment_date" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Reference No') }}</label>
                        <input type="text" name="reference_no" x-model="payForm.reference_no" placeholder="{{ __('Optional') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                </div>
                <div class="px-3 py-2 bg-emerald-50/70 border border-emerald-200 rounded-md flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-700 font-sans">{{ __('Due') }}: <strong class="font-mono text-slate-900" x-text="payCurrentDue.toFixed(2)"></strong></span>
                    <span class="text-slate-700 font-sans">{{ __('Remaining') }}: <strong class="font-mono" :class="payRemainingDue > 0 ? 'text-rose-700' : 'text-emerald-700'" x-text="payRemainingDue.toFixed(2)"></strong></span>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="payModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" :disabled="submitting" class="h-[34px] px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md font-semibold cursor-pointer disabled:opacity-50">{{ __('Confirm Payment') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function staffPayrollManager() {
    const initialTab = new URLSearchParams(window.location.search).get('tab');
    const allowedTabs = @js($canManagePayroll ? ['payroll', 'setup', 'advances'] : ['payroll', 'advances']);
    return {
        activeTab: allowedTabs.includes(initialTab) ? initialTab : 'payroll',
        staffPresets: @js($staffPresetMap ?? []),
        submitting: false,
        actionMenu: { open: false, item: null, top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        profileModal: false,
        advanceModal: false,
        payrollModal: false,
        payModal: false,
        profileForm: { user_id: '', name: '', basic_salary: '', monthly_allowance: 0, joining_date: '', payment_method: 'CASH', payment_account: '' },
        advanceForm: { id: '', user_id: '', amount: '', advance_date: '{{ date('Y-m-d') }}', payment_method: 'CASH', reason: '' },
        payrollForm: { id: '', user_id: '', name: '', salary_month: '{{ $selectedMonth }}', basic_salary: 0, allowance: 0, commission_bonus: 0, advance_deduction: 0, other_deduction: 0, paid_amount: 0, payment_method: 'CASH', notes: '' },
        payForm: { id: '', name: '', basic: 0, allowance: 0, advance: 0, already_paid: 0, amount: '', payment_date: '{{ date('Y-m-d') }}', reference_no: '', bonus: 0, deduction: 0, method: 'CASH' },
        get payrollNetPreview() {
            const g = (parseFloat(this.payrollForm.basic_salary) || 0) + (parseFloat(this.payrollForm.allowance) || 0) + (parseFloat(this.payrollForm.commission_bonus) || 0);
            const d = (parseFloat(this.payrollForm.advance_deduction) || 0) + (parseFloat(this.payrollForm.other_deduction) || 0);
            return Math.max(0, g - d);
        },
        get payrollDuePreview() {
            return Math.max(0, this.payrollNetPreview - (parseFloat(this.payrollForm.paid_amount) || 0));
        },
        get payCurrentDue() {
            const net = Math.max(0, (parseFloat(this.payForm.basic) || 0) + (parseFloat(this.payForm.allowance) || 0) + (parseFloat(this.payForm.bonus) || 0) - (parseFloat(this.payForm.advance) || 0) - (parseFloat(this.payForm.deduction) || 0));
            return Math.max(0, net - (parseFloat(this.payForm.already_paid) || 0));
        },
        get payRemainingDue() {
            return Math.max(0, this.payCurrentDue - (parseFloat(this.payForm.amount) || 0));
        },
        onPayrollStaffChange() {
            const preset = this.staffPresets[this.payrollForm.user_id];
            if (!preset) return;
            this.payrollForm.basic_salary = preset.basic_salary ?? 0;
            this.payrollForm.allowance = preset.monthly_allowance ?? 0;
            this.payrollForm.advance_deduction = Math.min(
                (parseFloat(preset.basic_salary) || 0) + (parseFloat(preset.monthly_allowance) || 0),
                parseFloat(preset.pending_advance) || 0
            );
            this.payrollForm.payment_method = preset.payment_method || 'CASH';
        },
        confirmGenerate() {
            const form = this.$refs.generateForm;
            if (typeof Swal === 'undefined') {
                form.submit();
                return;
            }
            Swal.fire({
                title: @js(__('Generate Payroll?')),
                text: @js(__('Generate payroll sheets for active staff with salary profiles for :month?', ['month' => $selectedMonth])),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                confirmButtonText: @js(__('Generate')),
                cancelButtonText: @js(__('Cancel')),
            }).then((res) => {
                if (res.isConfirmed) {
                    this.submitting = true;
                    form.submit();
                }
            });
        },
        confirmDelete(form, message) {
            if (typeof Swal === 'undefined') {
                form.submit();
                return;
            }
            Swal.fire({
                title: @js(__('Are you sure?')),
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: @js(__('Yes, Delete')),
                cancelButtonText: @js(__('Cancel')),
            }).then((res) => {
                if (res.isConfirmed) {
                    form.submit();
                }
            });
        },
        switchTab(tab) {
            this.closeActionMenu();
            this.activeTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        },
        openActionMenu(event, item) {
            if (this.actionMenu.open && this.actionMenu.item && this.actionMenu.item.kind === item.kind && this.actionMenu.item.id === item.id && this.actionMenu.item.user_id === item.user_id) {
                this.closeActionMenu();
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const menuHeight = 160;
            const right = Math.max(10, window.innerWidth - rect.right);
            const openUp = (rect.bottom + menuHeight) > window.innerHeight;
            this.actionMenu = {
                open: true,
                item: item,
                top: openUp ? 'auto' : Math.round(rect.bottom + 4) + 'px',
                bottom: openUp ? Math.max(10, window.innerHeight - Math.round(rect.top) + 4) + 'px' : 'auto',
                right: right + 'px',
                left: 'auto',
            };
        },
        closeActionMenu() {
            this.actionMenu.open = false;
            this.actionMenu.item = null;
        },
        openProfileModal(data) {
            this.profileForm = Object.assign({ user_id: '', name: '', basic_salary: '', monthly_allowance: 0, joining_date: '', payment_method: 'CASH', payment_account: '' }, data);
            this.profileModal = true;
        },
        openAdvanceModal(presetUserId = '') {
            this.advanceForm = { id: '', user_id: presetUserId ? String(presetUserId) : '', amount: '', advance_date: '{{ date('Y-m-d') }}', payment_method: 'CASH', reason: '' };
            this.advanceModal = true;
        },
        openEditAdvanceModal(data) {
            this.advanceForm = Object.assign({ id: '', user_id: '', amount: '', advance_date: '{{ date('Y-m-d') }}', payment_method: 'CASH', reason: '' }, data);
            this.advanceModal = true;
        },
        openAddPayrollModal() {
            this.payrollForm = { id: '', user_id: '', name: '', salary_month: '{{ $selectedMonth }}', basic_salary: 0, allowance: 0, commission_bonus: 0, advance_deduction: 0, other_deduction: 0, paid_amount: 0, payment_method: 'CASH', notes: '' };
            this.payrollModal = true;
        },
        openEditPayrollModal(data) {
            this.payrollForm = Object.assign({ id: '', user_id: '', name: '', salary_month: '{{ $selectedMonth }}', basic_salary: 0, allowance: 0, commission_bonus: 0, advance_deduction: 0, other_deduction: 0, paid_amount: 0, payment_method: 'CASH', notes: '' }, data);
            this.payrollModal = true;
        },
        openPayModal(data) {
            this.payForm = {
                id: data.id,
                name: data.name,
                basic: data.basic || 0,
                allowance: data.allowance || 0,
                advance: data.advance || 0,
                already_paid: data.already_paid || 0,
                amount: data.due,
                payment_date: '{{ date('Y-m-d') }}',
                reference_no: '',
                bonus: data.bonus || 0,
                deduction: data.deduction || 0,
                method: data.method || 'CASH'
            };
            this.payModal = true;
        }
    };
}
</script>
@endpush
