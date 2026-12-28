@extends('tenant.layouts.app')

@section('title', __('Salary & Payroll') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3" x-data="staffPayrollManager()">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-money-check-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Salary & Payroll') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" @click="openAdvanceModal()" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-md text-[11px] sm:text-xs font-semibold transition whitespace-nowrap cursor-pointer">
                <i class="fas fa-hand-holding-dollar text-[11px]"></i>
                <span>{{ __('Give Advance') }}</span>
            </button>
            <button type="button" @click="openAddPayrollModal()" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-md text-[11px] sm:text-xs font-semibold transition whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Add Payroll') }}</span>
            </button>
            <form method="POST" action="{{ route('tenant.staff.payroll.generate') }}" class="m-0">
                @csrf
                <input type="hidden" name="salary_month" value="{{ $selectedMonth }}">
                <button type="submit" class="w-full h-[32px] sm:h-[34px] px-2.5 sm:px-3 inline-flex items-center justify-center gap-1.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-[11px] sm:text-xs font-semibold shadow-xs transition whitespace-nowrap cursor-pointer">
                    <i class="fas fa-wand-magic-sparkles text-[11px]"></i>
                    <span>{{ __('Generate Payroll') }}</span>
                </button>
            </form>
        </div>
    </div>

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

    {{-- 3. Filter Toolbar --}}
    <form method="GET" action="{{ route('tenant.staff.payroll.index') }}" class="bg-white p-2.5 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center gap-2">
        <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Search staff or voucher...') }}" class="h-[34px] flex-1 bg-slate-50 border border-slate-200 rounded-md px-3 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
        <input type="month" name="month" value="{{ $selectedMonth }}" class="h-[34px] sm:w-40 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-none">
        <select name="status" class="h-[34px] sm:w-36 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>{{ __('All Status') }}</option>
            <option value="unpaid" {{ $statusFilter === 'unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
            <option value="partial" {{ $statusFilter === 'partial' ? 'selected' : '' }}>{{ __('Partial') }}</option>
            <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
        </select>
        <div class="flex items-center gap-1.5">
            <button type="submit" class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold transition whitespace-nowrap cursor-pointer">{{ __('Filter') }}</button>
            <a href="{{ route('tenant.staff.payroll.index') }}" class="h-[34px] px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-md text-xs font-semibold inline-flex items-center transition whitespace-nowrap">{{ __('Reset') }}</a>
        </div>
    </form>

    {{-- 4. Monthly Payroll Sheet --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">{{ __('Monthly Payroll Sheet') }} — <span class="font-mono text-cyan-700">{{ $selectedMonth }}</span></h2>
            <span class="text-[11px] font-mono text-slate-500">{{ $payrolls->count() }} {{ __('records') }}</span>
        </div>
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
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payrolls as $p)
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
                                <div class="inline-flex items-center gap-1">
                                    @if($p->due_amount > 0)
                                        <button type="button" @click="openPayModal({{ json_encode(['id' => $p->id, 'name' => $p->user?->name, 'due' => (float) $p->due_amount, 'bonus' => (float) $p->commission_bonus, 'deduction' => (float) $p->other_deduction, 'method' => $p->payment_method]) }})" class="h-[26px] px-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[10.5px] font-semibold cursor-pointer">{{ __('Pay') }}</button>
                                    @endif
                                    <button type="button" @click="openEditPayrollModal({{ json_encode(['id' => $p->id, 'user_id' => $p->user_id, 'name' => $p->user?->name, 'salary_month' => $p->salary_month, 'basic_salary' => (float) $p->basic_salary, 'allowance' => (float) $p->allowance, 'commission_bonus' => (float) $p->commission_bonus, 'advance_deduction' => (float) $p->advance_deduction, 'other_deduction' => (float) $p->other_deduction, 'paid_amount' => (float) $p->paid_amount, 'payment_method' => $p->payment_method, 'notes' => $p->notes ?? '']) }})" title="{{ __('Edit') }}" class="h-[26px] w-[26px] bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded inline-flex items-center justify-center cursor-pointer">
                                        <i class="fas fa-pen-to-square text-[10px]"></i>
                                    </button>
                                    <form method="POST" action="{{ route('tenant.staff.payroll.destroy', $p->id) }}" onsubmit="return confirm(@js(__('Delete this payroll sheet? Any linked advances will be restored to pending.')))" class="inline m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="{{ __('Delete') }}" class="h-[26px] w-[26px] bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded inline-flex items-center justify-center cursor-pointer">
                                            <i class="fas fa-trash-alt text-[10px]"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('tenant.staff.payroll.payslip', $p->id) }}" target="_blank" class="h-[26px] px-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded text-[10.5px] font-semibold inline-flex items-center gap-1">
                                        <i class="fas fa-print text-[9px]"></i> {{ __('Slip') }}
                                    </a>
                                </div>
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
    </div>

    {{-- 5. Staff Salary Profiles --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">{{ __('Staff Salary Setup') }}</h2>
            <span class="text-[11px] text-slate-500">{{ __('Configure monthly basic salary & allowance per staff') }}</span>
        </div>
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
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffList as $staff)
                        @php
                            $prof = $profiles->get($staff->id);
                            $pendingAdv = (float) ($pendingAdvancesByUser->get($staff->id) ?? 0);
                        @endphp
                        <tr>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $staff->name }}</td>
                            <td class="text-center text-slate-600 whitespace-nowrap">{{ $staff->designation ?: $staff->role }}</td>
                            <td class="text-right font-mono whitespace-nowrap">@currency($prof?->basic_salary ?? 0)</td>
                            <td class="text-right font-mono whitespace-nowrap">@currency($prof?->monthly_allowance ?? 0)</td>
                            <td class="text-right font-mono text-amber-700 whitespace-nowrap">@currency($pendingAdv)</td>
                            <td class="text-center font-mono whitespace-nowrap">{{ $prof?->payment_method ?? 'CASH' }}</td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="openProfileModal({{ json_encode(['user_id' => $staff->id, 'name' => $staff->name, 'basic_salary' => $prof?->basic_salary ?? '', 'monthly_allowance' => $prof?->monthly_allowance ?? 0, 'joining_date' => $prof?->joining_date?->format('Y-m-d') ?? '', 'payment_method' => $prof?->payment_method ?? 'CASH', 'payment_account' => $prof?->payment_account ?? '']) }})" class="h-[26px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded text-[10.5px] font-semibold cursor-pointer">{{ __('Set Salary') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 6. Recent Advances --}}
    @if($recentAdvances->isNotEmpty())
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-100">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Recent Staff Advances') }}</h2>
            </div>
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
                            <th class="text-center no-sort">{{ __('Status') }}</th>
                            <th class="text-center no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentAdvances as $adv)
                            <tr>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->advance_date?->format('d M Y') }}</td>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->voucher_no }}</td>
                                <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $adv->user?->name ?? '-' }}</td>
                                <td class="text-left text-slate-600 whitespace-nowrap">{{ $adv->reason ?: '-' }}</td>
                                <td class="text-center font-mono whitespace-nowrap">{{ $adv->payment_method }}</td>
                                <td class="text-right font-mono font-semibold text-amber-700 whitespace-nowrap">@currency($adv->amount)</td>
                                <td class="text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $adv->status === 'deducted' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">{{ strtoupper($adv->status) }}</span>
                                </td>
                                <td class="text-center whitespace-nowrap">
                                    @if($adv->status === 'pending')
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" @click="openEditAdvanceModal({{ json_encode(['id' => $adv->id, 'user_id' => $adv->user_id, 'amount' => (float) $adv->amount, 'advance_date' => $adv->advance_date?->format('Y-m-d') ?? date('Y-m-d'), 'payment_method' => $adv->payment_method, 'reason' => $adv->reason ?? '']) }})" title="{{ __('Edit') }}" class="h-[26px] w-[26px] bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded inline-flex items-center justify-center cursor-pointer">
                                                <i class="fas fa-pen-to-square text-[10px]"></i>
                                            </button>
                                            <form method="POST" action="{{ route('tenant.staff.payroll.advance.destroy', $adv->id) }}" onsubmit="return confirm(@js(__('Delete this advance record?')))" class="inline m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="{{ __('Delete') }}" class="h-[26px] w-[26px] bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded inline-flex items-center justify-center cursor-pointer">
                                                    <i class="fas fa-trash-alt text-[10px]"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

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
                        <select name="user_id" x-model="payrollForm.user_id" :required="!payrollForm.id" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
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
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="payrollModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-semibold cursor-pointer" x-text="payrollForm.id ? @js(__('Update')) : @js(__('Save'))"></button>
                </div>
            </form>
        </div>
    </div>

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
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="payModal = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md font-semibold cursor-pointer">{{ __('Confirm Payment') }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function staffPayrollManager() {
    return {
        profileModal: false,
        advanceModal: false,
        payrollModal: false,
        payModal: false,
        profileForm: { user_id: '', name: '', basic_salary: '', monthly_allowance: 0, joining_date: '', payment_method: 'CASH', payment_account: '' },
        advanceForm: { id: '', user_id: '', amount: '', advance_date: '{{ date('Y-m-d') }}', payment_method: 'CASH', reason: '' },
        payrollForm: { id: '', user_id: '', name: '', salary_month: '{{ $selectedMonth }}', basic_salary: 0, allowance: 0, commission_bonus: 0, advance_deduction: 0, other_deduction: 0, paid_amount: 0, payment_method: 'CASH', notes: '' },
        payForm: { id: '', name: '', amount: '', bonus: 0, deduction: 0, method: 'CASH' },
        openProfileModal(data) {
            this.profileForm = Object.assign({ user_id: '', name: '', basic_salary: '', monthly_allowance: 0, joining_date: '', payment_method: 'CASH', payment_account: '' }, data);
            this.profileModal = true;
        },
        openAdvanceModal() {
            this.advanceForm = { id: '', user_id: '', amount: '', advance_date: '{{ date('Y-m-d') }}', payment_method: 'CASH', reason: '' };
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
            this.payForm = { id: data.id, name: data.name, amount: data.due, bonus: data.bonus || 0, deduction: data.deduction || 0, method: data.method || 'CASH' };
            this.payModal = true;
        }
    };
}
</script>
@endpush
