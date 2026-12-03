@extends('tenant.layouts.app')

@section('title', (auth()->user()?->reseller_id !== null ? (__('Staff Directory') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('Reseller Portal'))) : (__('All Employees Directory') . ' - ' . ($tenant->company_name ?? $tenant->name))))

@push('styles')
@if(auth()->user()?->reseller_id !== null)
{{-- Page-specific CSS --}}
@endif
@if(auth()->user()?->reseller_id === null)
{{-- Page specific CSS --}}
@endif
@endpush

@section('content')
@if(auth()->user()?->reseller_id !== null)
<div class="space-y-3" x-data="staffManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A: Icon + Title + Action buttons ONLY - Strictly No Subtitles) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-users-gear"></i>
            </div>
            <h1 class="text-sm font-bold text-slate-800 tracking-tight">{{ __('Staff Directory') }}</h1>
        </div>
        @php
            $resellerHeaderBtnCount = (($canPrintStaff ?? false) ? 1 : 0) + (($canExportStaff ?? false) ? 1 : 0) + (($canCreateStaff ?? false) ? 1 : 0);
            $resellerHeaderGridClass = $resellerHeaderBtnCount === 3 ? 'grid-cols-3' : ($resellerHeaderBtnCount === 2 ? 'grid-cols-2' : 'grid-cols-1');
        @endphp
        @if($resellerHeaderBtnCount > 0)
            <div class="grid {{ $resellerHeaderGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($canPrintStaff ?? false)
                    <a href="{{ route('tenant.staff.print', request()->query()) }}" target="_blank" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-print text-slate-500 text-xs"></i>
                        <span class="truncate">{{ __('Print Statement') }}</span>
                    </a>
                @endif
                @if($canExportStaff ?? false)
                    <a href="{{ route('tenant.staff.export', request()->query()) }}" class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-file-csv text-slate-500 text-xs"></i>
                        <span class="truncate">{{ __('Export CSV') }}</span>
                    </a>
                @endif
                @if($canCreateStaff ?? false)
                    <button type="button" @click="openCreateModal = true" class="h-[32px] sm:h-[34px] px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-user-plus text-xs"></i>
                        <span class="truncate">{{ __('Add Staff') }}</span>
                    </button>
                @endif
            </div>
        @endif
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        
        {{-- Card 1: Total Staff --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Staff Directory') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-800 leading-tight block truncate">
                    {{ number_format($stats['total_staff']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        {{-- Card 2: Active Staff --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    {{ number_format($stats['active_staff']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
        </div>

        {{-- Card 3: Bill Collectors --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Collected By') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">
                    {{ number_format($stats['collectors_count']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
        </div>

        {{-- Card 4: Field Technicians --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Support Center') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-600 leading-tight block truncate">
                    {{ number_format($stats['technicians_count']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-screwdriver-wrench"></i>
            </div>
        </div>

        {{-- Card 5: Managed Clients --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Customers') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 leading-tight block truncate">
                    {{ number_format($stats['total_customers']) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-address-book"></i>
            </div>
        </div>

        {{-- Card 6: Total Collections Handled --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Received') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block truncate">
                    @currency($stats['total_collected_amount'] ?? ($stats['monthly_collections'] ?? 0))
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (AGENTS.md Rule 2.C) --}}
    <div class="bg-white p-2.5 rounded-lg border border-slate-200/90 shadow-2xs space-y-2.5"
         x-data="{ showMoreFilters: @js($roleFilter !== 'all'), searchQuery: @js($search) }">
        <form method="GET" action="{{ route('tenant.staff.index') }}" class="space-y-2.5">
            <div class="flex flex-col md:flex-row items-stretch md:items-center gap-2 flex-wrap">
                <div class="relative flex-1 min-w-[200px]">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                    <input type="search" name="search" value="{{ $search }}" x-model="searchQuery" aria-label="{{ __('Search') }}"
                           placeholder="{{ __('Search staff name, ID, phone...') }}"
                           class="h-[34px] w-full pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <button type="button" x-show="searchQuery" x-cloak aria-label="{{ __('Clear Search') }}"
                            @click="searchQuery = ''; $nextTick(() => $el.closest('form').requestSubmit())"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
                <select name="status" aria-label="{{ __('Account Status') }}" onchange="this.form.requestSubmit()"
                        class="h-[34px] w-full md:w-32 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                    @foreach(['all' => 'All Status', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <select name="per_page" aria-label="{{ __('Rows per page') }}" onchange="this.form.requestSubmit()"
                        class="h-[34px] w-full md:w-28 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                    @foreach($pageSizes as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ __(':count / page', ['count' => $size]) }}</option>
                    @endforeach
                </select>
                <button type="button" @click="showMoreFilters = !showMoreFilters" :aria-expanded="showMoreFilters"
                        class="h-[34px] py-0 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold flex items-center justify-center gap-1.5">
                    <i class="fas fa-sliders-h text-[10px]"></i><span>{{ __('More Filters') }}</span>
                    @if($roleFilter !== 'all')
                        <span class="px-1.5 rounded-full bg-cyan-600 text-white text-[9px]">1</span>
                    @endif
                    <i class="fas text-[9px]" :class="showMoreFilters ? 'fa-chevron-up text-cyan-600' : 'fa-chevron-down text-slate-400'"></i>
                </button>
                <div class="flex items-center gap-1.5 md:ml-auto">
                    <button type="submit" class="h-[34px] py-0 px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold flex items-center gap-1.5">
                        <i class="fas fa-filter text-[10px]"></i><span>{{ __('Filter') }}</span>
                    </button>
                    <a href="{{ route('tenant.staff.index') }}" class="h-[34px] py-0 px-2.5 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-xs font-semibold flex items-center gap-1">
                        <i class="fas fa-rotate-left text-[10px]"></i><span>{{ __('Reset') }}</span>
                    </a>
                </div>
            </div>
            <div x-show="showMoreFilters" x-cloak x-transition class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
                <select name="role" aria-label="{{ __('Staff Role') }}" onchange="this.form.requestSubmit()"
                        class="h-[34px] w-full sm:w-44 px-2 rounded-lg border border-slate-200 bg-slate-50 text-xs">
                    <option value="all">{{ __('All Roles') }}</option>
                    @foreach($roleLabels as $value => $label)
                        <option value="{{ $value }}" @selected($roleFilter === $value)>{{ __($label) }}{{ str_starts_with($value, 'reseller_') ? '' : ' (' . __('Legacy') . ')' }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <p x-show="resetMessage" x-text="resetMessage" x-cloak role="status"
       class="rounded-lg border border-emerald-200 bg-emerald-50 p-2.5 text-xs text-emerald-800"></p>

    {{-- 4. MASTER COMPACT TABLE (AGENTS.md Rule 2.D: Max 5-7 Minimal Columns) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th scope="col" class="text-center font-semibold w-10 no-sort">#</th>
                        <th scope="col" class="text-center font-semibold">{{ __('Staff Member') }}</th>
                        <th scope="col" class="text-center font-semibold w-28 font-mono">{{ __('Staff ID') }}</th>
                        <th scope="col" class="text-center font-semibold w-40">{{ __('Role') }}</th>
                        <th scope="col" class="text-center font-semibold w-24">{{ __('Email') }}</th>
                        <th scope="col" class="text-center font-semibold w-32">{{ __('Mobile') }}</th>
                        <th scope="col" class="text-center font-semibold w-20">{{ __('Status') }}</th>
                        <th scope="col" class="text-center font-semibold w-10  no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $index => $staff)
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-500">
                                {{ ($staffMembers->currentPage() - 1) * $staffMembers->perPage() + $index + 1 }}
                            </td>

                            <!-- 2. Staff Member (Single Clean Field) -->
                            <td class="text-left font-semibold text-cyan-800">
                                {{ $staff->name }}
                            </td>

                            <!-- 3. Staff ID -->
                            <td class="text-center font-mono text-slate-700">
                                {{ $staff->staff_id ?: ('STF-' . $staff->id) }}
                            </td>

                            <!-- 4. Role & Designation -->
                            <td class="text-left text-slate-700">
                                {{ __($roleLabels[$staff->role] ?? $staff->role) }}
                            </td>

                            <td class="text-left text-slate-700">
                                <span class="inline-block max-w-[16rem] truncate align-middle" title="{{ $staff->email }}">{{ $staff->email ?: __('N/A') }}</span>
                            </td>

                            <td class="text-center text-slate-700">{{ $staff->phone ?: ($staff->mobile ?: __('N/A')) }}</td>

                            <!-- 7. Status -->
                            <td class="text-center">
                                @if($staff->status === 'active')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-circle text-[6px]"></i>
                                        <span>{{ __('Active') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <i class="fas fa-pause text-[6px]"></i>
                                        <span>{{ __('Inactive') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 8. Action: Floating 3-Dot Button (AGENTS.md Rule 2.E) -->
                            <td class="text-center">
                                <button type="button" 
                                        @click.stop="toggleMenu({{ Js::from($staff->only([
                                            'id', 'name', 'staff_id', 'designation', 'role', 'phone', 'mobile', 'email',
                                            'assigned_customers_count', 'salary_amount', 'status', 'address', 'collection_commission_rate',
                                        ]) + [
                                            'canManage' => in_array($staff->id, $manageableIds, true),
                                            'roleLabel' => __($roleLabels[$staff->role] ?? $staff->role),
                                            'resetUrl' => in_array($staff->id, $manageableIds, true) ? route('tenant.staff.reset-password', $staff->id) : null,
                                        ]) }}, $event)"
                                        class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition flex items-center justify-center mx-auto cursor-pointer">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                <i class="fas fa-users-gear text-3xl mb-2 block text-slate-300"></i>
                                <span>{{ __('No staff members found matching your search.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($staffMembers->hasPages())
            <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between text-xs">
                <div>
                    {{ __('Showing :first to :last of :total staff', ['first' => $staffMembers->firstItem(), 'last' => $staffMembers->lastItem(), 'total' => $staffMembers->total()]) }}
                </div>
                <div>
                    {{ $staffMembers->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu !== null" 
         x-cloak 
         @click.outside="activeMenu = null"
         :style="menuPos"
         class="fixed z-50 w-48 bg-white rounded-lg border border-slate-200 shadow-xl py-1 text-xs text-slate-700 font-medium space-y-0.5"
         style="display: none;">
        
        <button type="button" 
                @click="viewDetails(activeMenu); activeMenu = null" 
                class="w-full px-3 py-1.5 text-left hover:bg-slate-50 hover:text-cyan-700 flex items-center gap-2 cursor-pointer transition">
            <i class="fas fa-id-card text-cyan-600 w-4"></i>
            <span>{{ __('View Profile') }}</span>
        </button>
        <button type="button" 
                x-show="activeMenu?.canManage"
                @click="openEdit(activeMenu); activeMenu = null" 
                class="w-full px-3 py-1.5 text-left hover:bg-slate-50 hover:text-blue-600 flex items-center gap-2 cursor-pointer transition">
            <i class="fas fa-user-pen text-blue-600 w-4"></i>
            <span>{{ __('Edit Details') }}</span>
        </button>
        <button type="button" x-show="activeMenu?.resetUrl" @click="openPasswordReset(activeMenu)"
                class="w-full px-3 py-1.5 text-left hover:bg-slate-50 hover:text-cyan-700 flex items-center gap-2">
            <i class="fas fa-key text-cyan-600 w-4" aria-hidden="true"></i>
            <span>{{ __('Reset Password') }}</span>
        </button>
        <button type="button" 
                x-show="activeMenu?.canManage"
                @click="toggleStatusAction(activeMenu?.id); activeMenu = null" 
                class="w-full px-3 py-1.5 text-left hover:bg-slate-50 hover:text-amber-600 flex items-center gap-2 cursor-pointer transition">
            <i class="fas fa-power-off text-amber-600 w-4"></i>
            <span x-text="activeMenu?.status === 'active' ? @js(__('Disable Account')) : @js(__('Enable Account'))">{{ __('Toggle Status') }}</span>
        </button>
        <button type="button" 
                x-show="activeMenu?.canManage"
                @click="deleteStaffAction(activeMenu?.id, activeMenu?.name); activeMenu = null" 
                class="w-full px-3 py-1.5 text-left text-rose-600 hover:bg-rose-50 flex items-center gap-2 cursor-pointer transition border-t border-slate-100">
            <i class="fas fa-trash-alt text-rose-600 w-4"></i>
            <span>{{ __('Delete Staff') }}</span>
        </button>
    </div>

    <div x-show="resetStaff" x-cloak @keydown.escape.window="if (!resetBusy) resetStaff = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="staff-reset-title" @click.outside="if (!resetBusy) resetStaff = null"
             class="w-full max-w-xl overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xl">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center"><i class="fas fa-key" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="staff-reset-title" class="text-xs font-semibold text-slate-800">{{ __('Reset Password') }}</h3>
                        <p class="text-[10.5px] text-slate-500" x-text="resetStaff?.name"></p>
                    </div>
                </div>
                <button type="button" @click="resetStaff = null" :disabled="resetBusy" aria-label="{{ __('Close') }}" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-500">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <form x-ref="resetForm" @submit.prevent="submitPasswordReset($event.currentTarget)">
                @csrf
                <div class="p-4 space-y-3">
                    <p x-show="resetError" x-text="resetError" role="alert" class="text-xs text-rose-700 break-words"></p>
                    <label class="block text-xs font-medium text-slate-700">
                        {{ __('Your Current Password') }}
                        <input type="password" name="current_password" autocomplete="current-password" required
                               class="mt-1 block w-full rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5 text-xs focus:bg-white focus:border-cyan-500">
                    </label>
                    <label class="block text-xs font-medium text-slate-700">
                        {{ __('New Password') }}
                        <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required
                               class="mt-1 block w-full rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5 text-xs focus:bg-white focus:border-cyan-500">
                    </label>
                    <label class="block text-xs font-medium text-slate-700">
                        {{ __('Confirm New Password') }}
                        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required
                               class="mt-1 block w-full rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5 text-xs focus:bg-white focus:border-cyan-500">
                    </label>
                </div>
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="resetStaff = null" :disabled="resetBusy" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg">{{ __('Cancel') }}</button>
                    <button type="submit" :disabled="resetBusy" class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs disabled:opacity-50">{{ __('Reset Password') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 6. ADD STAFF MEMBER MODAL (AGENTS.md Rule 3: Natural Soft Modal) --}}
    <div x-show="openCreateModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         x-cloak>
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6" 
             @click.outside="openCreateModal = false">
            
            <!-- Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Add Staff Member') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Create staff, field technician or collector login account') }}</p>
                    </div>
                </div>
                <button type="button" @click="openCreateModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body Form -->
            <form action="{{ route('tenant.staff.store') }}" method="POST">
                @csrf
                <div class="p-4 space-y-3">
                    <!-- Full Name & Phone -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create_name" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Full Name') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   id="create_name" 
                                   name="name" 
                                   required 
                                   placeholder="{{ __('e.g. Md. Shakil Ahmed') }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label for="create_phone" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Mobile / Phone') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   id="create_phone" 
                                   name="phone" 
                                   required 
                                   placeholder="01819-XXXXXX" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Email & Password -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create_email" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Email Address') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="email" 
                                   id="create_email" 
                                   name="email" 
                                   required 
                                   placeholder="staff@partner.com" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label for="create_password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Account Password') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="password" 
                                   id="create_password" 
                                   name="password" 
                                   required 
                                   minlength="6" 
                                   placeholder="{{ __('Min 6 characters') }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Role & Designation -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create_role" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Staff Role') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="create_role" name="role" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                                @foreach($assignableRoles as $value => $label)
                                    <option value="{{ $value }}">{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="create_designation" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Designation Title') }}
                            </label>
                            <input type="text" 
                                   id="create_designation" 
                                   name="designation" 
                                   placeholder="{{ __('e.g. Senior Area Collector') }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Salary & Commission Rate -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create_salary" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Monthly Salary') }} ({{ $currencySymbol ?? '' }})
                            </label>
                            <input type="number" 
                                   id="create_salary" 
                                   name="salary_amount" 
                                   step="100" 
                                   min="0" 
                                   value="0" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label for="create_comm" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Collection Commission (%)') }}
                            </label>
                            <input type="number" 
                                   id="create_comm" 
                                   name="collection_commission_rate" 
                                   step="0.5" 
                                   min="0" 
                                   max="100" 
                                   value="0" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <label for="create_address" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Address & Territory Assignment') }}
                        </label>
                        <input type="text" 
                               id="create_address" 
                               name="address" 
                               placeholder="{{ __('e.g. Halishahar Area, Block B') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="openCreateModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                        {{ __('Save Staff Member') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 7. EDIT STAFF MEMBER MODAL --}}
    <div x-show="editStaffData" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         x-cloak>
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6" 
             @click.outside="editStaffData = null">
            
            <!-- Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-pen"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Edit Staff Member') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="editStaffData?.name || 'Update details'"></p>
                    </div>
                </div>
                <button type="button" @click="editStaffData = null" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body Form -->
            <form :action="`/reseller/staff/${editStaffData?.id}`" method="POST">
                @csrf
                @method('PUT')
                <div class="p-4 space-y-3">
                    <!-- Full Name & Phone -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" :value="editStaffData?.name" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Mobile / Phone') }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="phone" :value="editStaffData?.phone || editStaffData?.mobile" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Email Address') }} <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" :value="editStaffData?.email" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Role & Designation -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Staff Role') }} <span class="text-rose-500">*</span></label>
                            <select name="role" x-ref="editRole" :value="editStaffData?.role" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                                <template x-for="role in editStaffData?.legacyRoles ?? []" :key="role.value">
                                    <option :value="role.value" x-text="role.label"></option>
                                </template>
                                @foreach($assignableRoles as $value => $label)
                                    <option value="{{ $value }}">{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Designation Title') }}</label>
                            <input type="text" name="designation" :value="editStaffData?.designation" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Salary & Commission -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Monthly Salary') }} ({{ $currencySymbol ?? '' }})</label>
                            <input type="number" name="salary_amount" :value="editStaffData?.salary_amount || 0" step="100" min="0" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Collection Commission (%)') }}</label>
                            <input type="number" name="collection_commission_rate" :value="editStaffData?.collection_commission_rate || 0" step="0.5" min="0" max="100" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                    </div>

                    <!-- Address & Status -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Address & Territory Assignment') }}</label>
                            <input type="text" name="address" :value="editStaffData?.address" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Account Status') }}</label>
                            <select name="status" :value="editStaffData?.status" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                                <option value="active">{{ __('Active') }}</option>
                                <option value="inactive">{{ __('Inactive') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="editStaffData = null" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 8. STAFF PROFILE DETAILS MODAL --}}
    <div x-show="selectedStaff" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         x-cloak>
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6" 
             @click.outside="selectedStaff = null">
            
            <!-- Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="selectedStaff?.name || @js(__('Staff Profile'))"></h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="'ID: ' + (selectedStaff?.staff_id || ('STF-' + selectedStaff?.id))"></p>
                    </div>
                </div>
                <button type="button" @click="selectedStaff = null" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body Details Grid -->
            <div class="p-4 space-y-3">
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Role / Position') }}</span>
                        <span class="font-bold text-slate-800 block" x-text="selectedStaff?.designation || selectedStaff?.roleLabel"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Phone Contact') }}</span>
                        <span class="font-mono font-bold text-slate-800 block" x-text="selectedStaff?.phone || selectedStaff?.mobile || 'â€”'"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Email Address') }}</span>
                        <span class="font-mono font-bold text-slate-800 block truncate" x-text="selectedStaff?.email || 'â€”'"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Assigned Clients') }}</span>
                        <span class="font-mono font-bold text-cyan-800 block" x-text="selectedStaff?.assigned_customers_count || 0"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Monthly Salary') }}</span>
                        <span class="font-mono font-bold text-emerald-700 block" x-text="formatSalary(selectedStaff?.salary_amount)"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Account Status') }}</span>
                        <span class="font-mono font-bold block" :class="selectedStaff?.status === 'active' ? 'text-emerald-600' : 'text-slate-600'" x-text="selectedStaff?.status === 'active' ? @js(__('Active')) : @js(__('Inactive'))"></span>
                    </div>
                </div>

                <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 text-xs">
                    <span class="text-[9.5px] font-medium text-slate-500 block uppercase">{{ __('Address & Territory') }}</span>
                    <span class="font-semibold text-slate-700 block mt-0.5" x-text="selectedStaff?.address || @js(__('Standard Partner Territory'))"></span>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end">
                <button type="button" @click="selectedStaff = null" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

</div>
@else
<div class="space-y-3" x-data="employeeManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- Toast Notification Banner -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200': toast.type === 'info'
         }"
         style="display: none;">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-blue-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-user-tie"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('All Employees') }}</h1>
        </div>

        @php
            $ispHeaderBtnCount = (($canPrintStaff ?? false) ? 1 : 0) + (($canExportStaff ?? false) ? 1 : 0) + (($canCreateStaff ?? false) ? 1 : 0);
            $ispHeaderGridClass = $ispHeaderBtnCount === 3 ? 'grid-cols-3' : ($ispHeaderBtnCount === 2 ? 'grid-cols-2' : 'grid-cols-1');
        @endphp
        @if($ispHeaderBtnCount > 0)
            <div class="grid {{ $ispHeaderGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($canPrintStaff ?? false)
                    <a href="{{ route('tenant.staff.print', request()->query()) }}" target="_blank"
                       class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-print text-slate-500 text-[11px]"></i>
                        <span class="truncate">{{ __('Print Statement') }}</span>
                    </a>
                @endif
                @if($canExportStaff ?? false)
                    <a href="{{ route('tenant.staff.export', request()->query()) }}"
                       class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-file-csv text-emerald-600 text-[11px]"></i>
                        <span class="truncate">{{ __('Export CSV') }}</span>
                    </a>
                @endif
                @if($canCreateStaff ?? false)
                    <!-- Onboard New Employee Button -->
                    <button type="button"
                            @click="openAddModal()"
                            class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-user-plus text-[11px]"></i>
                        <span class="truncate">{{ __('Add Staff') }}</span>
                    </button>
                @endif
            </div>
        @endif
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Total Workforce -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Workforce') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block">{{ number_format($totalEmployees) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] border border-indigo-100 flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <!-- Metric 2: Operations Managers -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-blue-700 uppercase tracking-wider block truncate">{{ __('Managers') }}</span>
                <span class="text-[13px] font-bold text-blue-600 font-mono leading-tight block">{{ number_format($managersCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] border border-blue-100 flex-shrink-0">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>

        <!-- Metric 3: Field Techs & NOC -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Technicians') }}</span>
                <span class="text-[13px] font-bold text-emerald-600 font-mono leading-tight block">{{ number_format($techniciansCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-screwdriver-wrench"></i>
            </div>
        </div>

        <!-- Metric 4: Bill Collectors -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ __('Bill Collectors') }}</span>
                <span class="text-[13px] font-bold text-amber-600 font-mono leading-tight block">{{ number_format($collectorsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>

        <!-- Metric 5: ISP Core HQ Staff -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('ISP Core HQ') }}</span>
                <span class="text-[13px] font-bold text-purple-600 font-mono leading-tight block">{{ number_format($ispStaffCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-building"></i>
            </div>
        </div>

        <!-- Metric 6: Active Staff Status -->
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-teal-700 uppercase tracking-wider block truncate">{{ __('Active on Duty') }}</span>
                <span class="text-[13px] font-bold text-teal-600 font-mono leading-tight block">{{ number_format($activeStaffCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-teal-50 text-teal-600 flex items-center justify-center text-[10px] border border-teal-100 flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier Filter System - AGENTS.md Rule 2.C) -->
    <x-owner.filter-toolbar
        :action="route('tenant.staff.index')"
        :reset-url="route('tenant.staff.index')"
        form-id="staff-index-filter-form"
        :show-more-open="$isMoreOpen ?? false"
        :active-more-count="$activeMoreCount ?? 0"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search staff') }}" placeholder="{{ __('Search name, staff ID, mobile, email...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="status" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="shift" aria-label="{{ __('Filter by Shift') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-44">
                <option value="">{{ __('All Shifts') }}</option>
                <option value="Morning (08:00 - 16:00)" {{ request('shift') === 'Morning (08:00 - 16:00)' ? 'selected' : '' }}>{{ __('Morning') }}</option>
                <option value="Evening (16:00 - 00:00)" {{ request('shift') === 'Evening (16:00 - 00:00)' ? 'selected' : '' }}>{{ __('Evening') }}</option>
                <option value="Night (00:00 - 08:00)" {{ request('shift') === 'Night (00:00 - 08:00)' ? 'selected' : '' }}>{{ __('Night') }}</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Table (<table class="saas-table">) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-12 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Staff ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Role') }}</th>
                        <th class="text-center font-semibold">{{ __('Scope / Partner') }}</th>
                        <th class="text-center font-semibold">{{ __('Mobile') }}</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $index => $emp)
                        @php
                            $roleBadge = $emp->role_badge;
                            $scopeBadge = $emp->scope_badge;
                            $statusBadge = $emp->status_badge;
                            $staffCode = $emp->staff_id ?: ('STF-' . str_pad($emp->id, 4, '0', STR_PAD_LEFT));
                        @endphp
                        <tr>
                            <!-- Row Index -->
                            <td class="text-center font-mono text-slate-400 whitespace-nowrap">
                                {{ $employees->firstItem() + $index }}
                            </td>

                            <!-- Staff ID (Single-data) -->
                            <td class="text-center font-mono text-slate-600 font-medium whitespace-nowrap">
                                {{ $staffCode }}
                            </td>

                            <!-- Name (Single-data) -->
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                {{ $emp->name }}
                            </td>

                            <!-- Role (Single-data) -->
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] border {{ $roleBadge['class'] }}">
                                    <i class="fas {{ $roleBadge['icon'] }} text-[9px]"></i>
                                    <span>{{ __($roleBadge['label']) }}</span>
                                </span>
                            </td>

                            <!-- Scope / Partner (Single-data) -->
                            <td class="text-left whitespace-nowrap">
                                @if($emp->reseller)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i class="fas fa-handshake text-[8px]"></i>
                                        <span>{{ $emp->reseller->name }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] bg-purple-50 text-purple-700 border border-purple-200">
                                        <i class="fas fa-building text-[8px]"></i>
                                        <span>{{ __('ISP Headquarters') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Mobile (Single-data) -->
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">
                                {{ $emp->mobile ?: ($emp->phone ?: '--') }}
                            </td>

                            <!-- Status (Single-data) -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="toggleStatus({{ $emp->id }})"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] border transition cursor-pointer {{ $statusBadge['class'] }} hover:opacity-80"
                                        title="{{ __('Click to toggle status') }}">
                                    <i class="fas {{ $statusBadge['icon'] }} text-[9px]"></i>
                                    <span>{{ __($statusBadge['label']) }}</span>
                                </button>
                            </td>

                            <!-- Floating Action Menu Button -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="toggleMenu({{ Js::from($emp) }}, $event)" 
                                        class="w-7 h-7 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition cursor-pointer mx-auto">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 mx-auto flex items-center justify-center text-base border border-indigo-100 shadow-2xs">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-800">{{ __('No Employees Found') }}</h3>
                                    <p class="text-[11px] text-slate-500">{{ __('No staff profiles matched your search or filter selection.') }}</p>
                                    <div class="pt-1">
                                        <button type="button" @click="openAddModal()" class="h-[34px] py-0 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-user-plus text-[10px]"></i>
                                            <span>{{ __('+ Onboard New Employee') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Native Laravel Pagination -->
        @if($employees->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- 5. Global Floating 3-Dot Action Dropdown Menu -->
    <div x-show="activeMenu !== null" 
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed z-50 w-52 bg-white rounded-xl shadow-xl border border-slate-200/90 py-1 text-xs text-slate-700 divide-y divide-slate-100"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         @click.outside="activeMenu = null"
         style="display: none;">
        
        <!-- Group 1: Diagnostics -->
        <div class="py-1">
            <button type="button" 
                    @click="const emp = activeMenu; activeMenu = null; viewEmployee(emp.id)" 
                    class="w-full px-3 py-1.5 hover:bg-indigo-50 hover:text-indigo-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-id-card text-indigo-500 w-4 text-center text-[11px]"></i>
                <span>{{ __('View Full Profile') }}</span>
            </button>
        </div>

        @if($canEditStaff ?? false)
            <!-- Group 2: Edit & Security -->
            <div class="py-1">
                <button type="button"
                        @click="const emp = activeMenu; activeMenu = null; openEditModal(emp)"
                        class="w-full px-3 py-1.5 hover:bg-purple-50 hover:text-purple-700 flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas fa-edit text-purple-500 w-4 text-center text-[11px]"></i>
                    <span>{{ __('Edit Employee Details') }}</span>
                </button>

                <button type="button"
                        @click="const emp = activeMenu; activeMenu = null; openPasswordModal(emp.id, emp.name)"
                        class="w-full px-3 py-1.5 hover:bg-amber-50 hover:text-amber-700 flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas fa-key text-amber-500 w-4 text-center text-[11px]"></i>
                    <span>{{ __('Reset Login Password') }}</span>
                </button>
            </div>

            <!-- Group 3: Status Toggle -->
            <div class="py-1">
                <button type="button"
                        @click="const emp = activeMenu; activeMenu = null; toggleStatus(emp.id)"
                        class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas w-4 text-center text-[11px]" :class="activeMenu?.status === 'active' ? 'fa-user-lock text-rose-500' : 'fa-user-check text-emerald-500'"></i>
                    <span x-text="activeMenu?.status === 'active' ? i18n.suspendEmployee : i18n.activateEmployee"></span>
                </button>
            </div>
        @endif
    </div>

    <!-- 6. Production-Grade Natural Modal: Add New Employee (Onboard Modal) -->
    <div x-show="showAddModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.outside="showAddModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden flex flex-col max-h-[92vh] sm:max-h-none">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-2.5 py-2 sm:px-4 sm:py-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-semibold text-slate-800 truncate">{{ __('Onboard New Employee') }}</h3>
                        <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Configure role permissions, scope binding & credentials') }}</p>
                    </div>
                </div>
                <button type="button" @click="showAddModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form @submit.prevent="submitAddEmployee()" class="flex flex-col min-h-0">
                <div class="p-2.5 sm:p-4 space-y-3 text-xs max-h-[75vh] overflow-y-auto">
                    
                    <!-- Scope Binding Selector -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('Affiliation Scope') }} <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" 
                                    @click="addForm.scope = 'ISP_CORE'; addForm.reseller_id = ''; onScopeChange()"
                                    class="py-2 px-2 sm:px-3 rounded-md border text-[11px] sm:text-xs font-semibold transition flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap cursor-pointer"
                                    :class="addForm.scope === 'ISP_CORE' ? 'bg-purple-50 border-purple-300 text-purple-800 ring-1 ring-purple-400 shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'">
                                <i class="fas fa-building text-purple-600 text-xs"></i>
                                <span>{{ __('ISP Headquarters') }}</span>
                            </button>

                            <button type="button" 
                                    @click="addForm.scope = 'RESELLER'; onScopeChange()"
                                    class="py-2 px-2 sm:px-3 rounded-md border text-[11px] sm:text-xs font-semibold transition flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap cursor-pointer"
                                    :class="addForm.scope === 'RESELLER' ? 'bg-indigo-50 border-indigo-300 text-indigo-800 ring-1 ring-indigo-400 shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'">
                                <i class="fas fa-handshake text-indigo-600 text-xs"></i>
                                <span>{{ __('Sub-ISP Franchise') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Reseller Picker (if Sub-ISP) -->
                    <div x-show="addForm.scope === 'RESELLER'" class="p-2.5 bg-indigo-50/50 rounded-lg border border-indigo-100 space-y-1">
                        <label class="block text-[10.5px] font-bold text-indigo-900 uppercase tracking-wider">{{ __('Select Sub-ISP Partner') }} <span class="text-rose-500">*</span></label>
                        <select x-model="addForm.reseller_id" 
                                :required="addForm.scope === 'RESELLER'"
                                class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:border-indigo-500 focus:outline-hidden transition">
                            <option value="">{{ __('-- Choose Sub-ISP Partner --') }}</option>
                            @foreach($allResellers as $res)
                                <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- System Role -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('System Role & Access Scope') }} <span class="text-rose-500">*</span></label>
                        <select x-model="addForm.role" 
                                required
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition">
                            @if(isset($availableRoles) && $availableRoles->count() > 0)
                                @foreach($availableRoles as $r)
                                    <option value="{{ $r->name }}">{{ __($r->display_name) }} ({{ $r->is_system ? __('System') : __('Custom') }})</option>
                                @endforeach
                            @else
                                <option value="isp_manager">{{ __('ISP Manager (Operations & Team Lead)') }}</option>
                                <option value="isp_noc">{{ __('NOC Engineer') }}</option>
                                <option value="isp_technician">{{ __('ISP Technician / NOC Field Engineer') }}</option>
                                <option value="isp_collector">{{ __('ISP Bill Collector (Retail Billing)') }}</option>
                                <option value="isp_admin">{{ __('ISP Administrator') }}</option>
                            @endif
                        </select>
                    </div>

                    <!-- Name & Email Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                            <input type="text" 
                                   x-model="addForm.name" 
                                   required 
                                   placeholder="{{ __('e.g. Md. Hasan Ali') }}" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Email Address') }} <span class="text-rose-500">*</span></label>
                            <input type="email" 
                                   x-model="addForm.email" 
                                   required 
                                   placeholder="hasan@somitysoft.com" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Mobile & Designation Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Mobile Number') }}</label>
                            <input type="text" 
                                   x-model="addForm.mobile" 
                                   placeholder="{{ __('017XX-XXXXXX') }}" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Designation') }}</label>
                            <input type="text" 
                                   x-model="addForm.designation" 
                                   placeholder="{{ __('e.g. Senior NOC Engineer') }}" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Shift & Password Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Duty Shift') }}</label>
                            <select x-model="addForm.shift" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition">
                                <option value="Morning Shift (09:00 - 18:00)">{{ __('Morning Shift (09:00 - 18:00)') }}</option>
                                <option value="Evening Shift (14:00 - 22:00)">{{ __('Evening Shift (14:00 - 22:00)') }}</option>
                                <option value="Night NOC Shift (22:00 - 08:00)">{{ __('Night NOC Shift (22:00 - 08:00)') }}</option>
                                <option value="Full Day Field Duty">{{ __('Full Day Field Duty') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Login Password') }} <span class="text-rose-500">*</span></label>
                            <input type="password" 
                                   x-model="addForm.password" 
                                   required 
                                   minlength="8"
                                   placeholder="{{ __('Min 8 characters') }}"
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Permanent / Present Address') }}</label>
                        <input type="text" 
                               x-model="addForm.address" 
                               placeholder="{{ __('e.g. Sector 7, Uttara, Dhaka') }}" 
                               class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-hidden transition" />
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2">
                    <button type="button" 
                            @click="showAddModal = false" 
                            class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="isSubmitting"
                            class="h-[34px] bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin" x-show="isSubmitting" style="display: none;"></i>
                        <span>{{ __('Onboard Employee') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 7. Production-Grade Natural Modal: Edit Employee Profile -->
    <div x-show="showEditModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.outside="showEditModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden flex flex-col max-h-[92vh] sm:max-h-none">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-2.5 py-2 sm:px-4 sm:py-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-pen"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-semibold text-slate-800 truncate">{{ __('Edit Employee Profile') }}</h3>
                        <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Update contact details, role permissions & affiliation') }}</p>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form @submit.prevent="submitEditEmployee()" class="flex flex-col min-h-0">
                <div class="p-2.5 sm:p-4 space-y-3 text-xs max-h-[75vh] overflow-y-auto">
                    
                    <!-- Role Selector -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('System Role') }} <span class="text-rose-500">*</span></label>
                        <select x-model="editForm.role" 
                                required
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-purple-500 focus:outline-hidden transition">
                            @if(isset($availableRoles) && $availableRoles->count() > 0)
                                @foreach($availableRoles as $r)
                                    <option value="{{ $r->name }}">{{ __($r->display_name) }} ({{ $r->is_system ? __('System') : __('Custom') }})</option>
                                @endforeach
                            @else
                                <option value="isp_manager">{{ __('ISP Manager (Operations & Team Lead)') }}</option>
                                <option value="isp_noc">{{ __('NOC Engineer') }}</option>
                                <option value="isp_technician">{{ __('ISP NOC / Field Tech') }}</option>
                                <option value="isp_collector">{{ __('ISP Bill Collector') }}</option>
                                <option value="isp_admin">{{ __('ISP Administrator') }}</option>
                            @endif
                        </select>
                    </div>

                    <!-- Reseller Picker (if applicable) -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Sub-ISP Partner Binding') }}</label>
                        <select x-model="editForm.reseller_id" 
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-purple-500 focus:outline-hidden transition">
                            <option value="">{{ __('-- No Sub-ISP (Direct ISP HQ) --') }}</option>
                            @foreach($allResellers as $res)
                                <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Name & Email Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                            <input type="text" 
                                   x-model="editForm.name" 
                                   required 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Email Address') }} <span class="text-rose-500">*</span></label>
                            <input type="email" 
                                   x-model="editForm.email" 
                                   required 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Mobile & Designation Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Mobile Number') }}</label>
                            <input type="text" 
                                   x-model="editForm.mobile" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Designation') }}</label>
                            <input type="text" 
                                   x-model="editForm.designation" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-900 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Shift & Password Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Duty Shift') }}</label>
                            <select x-model="editForm.shift" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-purple-500 focus:outline-hidden transition">
                                <option value="Morning Shift (09:00 - 18:00)">{{ __('Morning Shift (09:00 - 18:00)') }}</option>
                                <option value="Evening Shift (14:00 - 22:00)">{{ __('Evening Shift (14:00 - 22:00)') }}</option>
                                <option value="Night NOC Shift (22:00 - 08:00)">{{ __('Night NOC Shift (22:00 - 08:00)') }}</option>
                                <option value="Full Day Field Duty">{{ __('Full Day Field Duty') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('New Password (Optional)') }}</label>
                            <input type="password" 
                                   x-model="editForm.password" 
                                   placeholder="{{ __('Leave blank to keep current') }}" 
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Address') }}</label>
                        <input type="text" 
                               x-model="editForm.address" 
                               class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-purple-500 focus:outline-hidden transition" />
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2">
                    <button type="button" 
                            @click="showEditModal = false" 
                            class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="isSubmitting"
                            class="h-[34px] bg-purple-600 hover:bg-purple-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin" x-show="isSubmitting" style="display: none;"></i>
                        <span>{{ __('Update Employee') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 8. Production-Grade Natural Modal: View Employee Profile (Details Modal) -->
    <div x-show="showViewModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.outside="showViewModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[92vh] sm:max-h-none">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-2.5 py-2 sm:px-4 sm:py-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-semibold text-slate-800 truncate">{{ __('Employee Full Profile') }}</h3>
                        <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Detailed operational info, role assignment & contact details') }}</p>
                    </div>
                </div>
                <button type="button" @click="showViewModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-2.5 sm:p-4 space-y-3 text-xs text-slate-800 max-h-[75vh] overflow-y-auto">
                
                <!-- Avatar & Status Profile Strip -->
                <div class="flex items-center justify-between gap-2 p-2.5 sm:p-3 bg-slate-50 rounded-md border border-slate-200">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm font-bold border border-indigo-200 shadow-2xs shrink-0">
                            <span x-text="viewData?.name ? viewData.name.substr(0,1).toUpperCase() : 'E'"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="font-bold text-slate-900 text-xs truncate" x-text="viewData?.name"></h4>
                            <div class="text-[10.5px] text-indigo-700 font-medium truncate" x-text="viewData?.designation || i18n.staffMember"></div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border"
                              :class="viewData?.status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                              x-text="viewData?.status === 'active' ? i18n.active : i18n.suspended">
                        </span>
                        <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="viewData?.staff_id"></div>
                    </div>
                </div>

                <!-- 3-Column Mini Metrics Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div class="p-2 bg-slate-50 rounded-md border border-slate-200/80">
                        <span class="text-[9.5px] text-slate-500 uppercase block font-medium">{{ __('Affiliation') }}</span>
                        <span class="font-bold text-slate-800 text-[11px] mt-0.5 block truncate" x-text="viewData?.reseller_name || i18n.ispHeadquarters"></span>
                    </div>
                    <div class="p-2 bg-slate-50 rounded-md border border-slate-200/80">
                        <span class="text-[9.5px] text-slate-500 uppercase block font-medium">{{ __('Role Badge') }}</span>
                        <span class="font-bold text-indigo-700 text-[11px] mt-0.5 block truncate" x-text="translateLabel(viewData?.role_badge?.label || viewData?.role)"></span>
                    </div>
                    <div class="col-span-2 sm:col-span-1 p-2 bg-slate-50 rounded-md border border-slate-200/80">
                        <span class="text-[9.5px] text-slate-500 uppercase block font-medium">{{ __('Duty Shift') }}</span>
                        <span class="font-bold text-slate-800 text-[11px] mt-0.5 block truncate" x-text="translateLabel(viewData?.shift || i18n.morningShift)"></span>
                    </div>
                </div>

                <!-- Complete Details Table -->
                <div class="border border-slate-200 rounded-md overflow-x-auto">
                    <table class="saas-table">
                        <tbody>
                            <tr>
                                <td class="text-slate-500 w-28 sm:w-32 whitespace-nowrap">{{ __('Staff ID') }}</td>
                                <td class="font-mono font-bold text-purple-700" x-text="viewData?.staff_id"></td>
                            </tr>
                            <tr>
                                <td class="text-slate-500 whitespace-nowrap">{{ __('Email Address') }}</td>
                                <td class="font-medium text-slate-900 break-all" x-text="viewData?.email"></td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('Mobile Phone') }}</td>
                                <td class="font-mono font-medium text-slate-900" x-text="viewData?.mobile || viewData?.phone || i18n.na"></td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('Organization Scope') }}</td>
                                <td>
                                    <span class="font-semibold text-slate-800" x-text="viewData?.reseller_name ? (viewData.reseller_name + ' (' + (viewData.reseller_code || '') + ')') : i18n.ispHeadquartersCore"></span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('System Role') }}</td>
                                <td>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] border font-medium" 
                                          :class="viewData?.role_badge?.class" 
                                          x-text="translateLabel(viewData?.role_badge?.label || viewData?.role)"></span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('Work Shift') }}</td>
                                <td class="text-slate-700" x-text="translateLabel(viewData?.shift || i18n.morningShiftHours)"></td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('Address') }}</td>
                                <td class="text-slate-700" x-text="viewData?.address || i18n.na"></td>
                            </tr>
                            <tr>
                                <td class="text-slate-500">{{ __('Onboarded At') }}</td>
                                <td class="font-mono text-slate-600" x-text="viewData?.created_at"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-2">
                <button type="button" 
                        @click="showViewModal = false; openEditModal(viewData)" 
                        class="h-[34px] px-3 rounded-md bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold text-xs border border-purple-200 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-user-pen text-[10px]"></i>
                    <span>{{ __('Edit Profile') }}</span>
                </button>
                <button type="button" @click="showViewModal = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    <!-- 9. Production-Grade Natural Modal: Reset Password -->
    <div x-show="showPasswordModal" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4"
         style="display: none;">
        
        <div @click.outside="showPasswordModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-sm overflow-hidden">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-2.5 py-2 sm:px-4 sm:py-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                    <div class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-key"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs font-semibold text-slate-800 truncate">{{ __('Reset Password') }}</h3>
                        <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Set a new login password for employee') }}</p>
                    </div>
                </div>
                <button type="button" @click="showPasswordModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form @submit.prevent="submitResetPassword()">
                <div class="p-2.5 sm:p-4 space-y-3 text-xs">
                    <div>
                        <span class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('Target Account') }}</span>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200 font-bold text-slate-900 truncate" x-text="passwordTargetName"></div>
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('New Password') }} <span class="text-rose-500">*</span></label>
                        <input type="password" 
                               x-model="newPassword" 
                               required 
                               minlength="8"
                               placeholder="{{ __('Minimum 8 characters') }}"
                               class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:border-amber-500 focus:outline-hidden transition" />
                    </div>
                </div>

                <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2">
                    <button type="button" @click="showPasswordModal = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-md inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="isSubmitting || newPassword.length < 6"
                            class="h-[34px] bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-4 rounded-md shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin" x-show="isSubmitting" style="display: none;"></i>
                        <span>{{ __('Save New Password') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endif
@endsection

@push('scripts')
@if(auth()->user()?->reseller_id !== null)
<script>
function staffManager() {
    return {
        openCreateModal: false,
        editStaffData: null,
        selectedStaff: null,
        activeMenu: null,
        resetStaff: null,
        resetBusy: false,
        resetError: '',
        resetMessage: '',
        menuPos: {},

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 200;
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

        formatSalary(value) {
            const [integer, decimal] = Number(value ?? 0).toFixed(@js($currencyDecimals ?? 2)).split('.');
            const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, () => @js($thousandSeparator ?? ','));
            const amount = decimal === undefined ? grouped : grouped + @js($decimalSeparator ?? '.') + decimal;
            const symbol = @js($currencySymbol ?? '');
            return @js($currencyPosition ?? 'left') === 'right' ? amount + ' ' + symbol : symbol + ' ' + amount;
        },

        viewDetails(staff) {
            this.selectedStaff = staff;
        },

        openEdit(staff) {
            const legacyRoles = @js(array_keys($assignableRoles)).includes(staff.role) ? [] : [{ value: staff.role, label: staff.roleLabel }];
            this.editStaffData = { ...staff, legacyRoles, phone: staff.phone || staff.mobile };
            this.$nextTick(() => { this.$refs.editRole.value = staff.role; });
        },

        openPasswordReset(staff) {
            this.activeMenu = null;
            this.resetStaff = staff;
            this.resetError = '';
            this.resetMessage = '';
            this.$refs.resetForm.reset();
            this.$nextTick(() => this.$refs.resetForm.elements.current_password.focus());
        },

        async submitPasswordReset(form) {
            if (this.resetBusy || !this.resetStaff?.resetUrl) return;
            this.resetBusy = true;
            this.resetError = '';
            try {
                const response = await fetch(this.resetStaff.resetUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok) {
                    this.resetError = response.status === 422
                        ? Object.values(data.errors ?? {}).flat().join(' ') || @js(__('Unable to reset the staff password.'))
                        : @js(__('Unable to reset the staff password.'));
                    return;
                }

                form.reset();
                this.resetStaff = null;
                this.resetMessage = data.message;
            } catch {
                this.resetError = @js(__('Unable to reset the staff password.'));
            } finally {
                this.resetBusy = false;
            }
        },

        async toggleStatusAction(id) {
            if (!id) return;
            try {
                const response = await fetch(`/reseller/staff/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: @js(__('Status Updated')),
                            text: data.message,
                            timer: 1200,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end'
                        });
                    }
                    setTimeout(() => location.reload(), 600);
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: @js(__('Error')), text: data.message });
                    }
                }
            } catch (e) {
                console.error('Failed to toggle status:', e);
                location.reload();
            }
        },

        async deleteStaffAction(id, name) {
            if (!id) return;

            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    title: @js(__('Delete Staff Member?')),
                    text: @js(__('Remove :name from the staff directory?')).replace(':name', () => name),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: @js(__('Yes, Delete Staff')),
                    cancelButtonText: @js(__('Cancel')),
                    customClass: {
                        confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg mr-2 cursor-pointer',
                        cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg border cursor-pointer'
                    },
                    buttonsStyling: false
                });
                if (!result.isConfirmed) return;
            } else {
                if (!confirm(@js(__('Remove :name from the staff directory?')).replace(':name', () => name))) return;
            }

            try {
                const response = await fetch(`/reseller/staff/${id}`, {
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
                            title: @js(__('Deleted')),
                            text: data.message,
                            timer: 1200,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end'
                        });
                    }
                    location.reload();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: @js(__('Error')), text: data.message });
                    }
                }
            } catch (e) {
                console.error('Delete failed:', e);
                location.reload();
            }
        }
    };
}
</script>
@else
<script>
function employeeManager() {
    return {
        i18n: {
            suspendEmployee: @json(__('Suspend Employee')),
            activateEmployee: @json(__('Activate Employee')),
            staffMember: @json(__('Staff Member')),
            active: @json(__('Active')),
            suspended: @json(__('Suspended')),
            ispHeadquarters: @json(__('ISP Headquarters')),
            ispHeadquartersCore: @json(__('ISP Headquarters (Core)')),
            morningShift: @json(__('Morning Shift')),
            morningShiftHours: @json(__('Morning Shift (09:00 - 18:00)')),
            na: @json(__('N/A')),
            validationError: @json(__('Validation error occurred.')),
            networkCreateError: @json(__('Network error while creating employee.')),
            updateFailed: @json(__('Update failed.')),
            networkUpdateError: @json(__('Network error while updating employee.')),
            loadDetailsError: @json(__('Failed to load employee details.')),
            toggleStatusFailed: @json(__('Toggle status failed.')),
            networkToggleError: @json(__('Network error toggling status.')),
            passwordResetFailed: @json(__('Password reset failed.')),
            networkPasswordError: @json(__('Network error resetting password.')),
            labels: {
                'ISP Super Admin': @json(__('ISP Super Admin')),
                'ISP Manager': @json(__('ISP Manager')),
                'NOC / Field Tech': @json(__('NOC / Field Tech')),
                'Bill Collector': @json(__('Bill Collector')),
                'Sub-ISP Admin': @json(__('Sub-ISP Admin')),
                'Sub-ISP Manager': @json(__('Sub-ISP Manager')),
                'Sub-ISP Tech': @json(__('Sub-ISP Tech')),
                'Sub-ISP Collector': @json(__('Sub-ISP Collector')),
                'Staff Member': @json(__('Staff Member')),
                'Morning Shift (09:00 - 18:00)': @json(__('Morning Shift (09:00 - 18:00)')),
                'Evening Shift (14:00 - 22:00)': @json(__('Evening Shift (14:00 - 22:00)')),
                'Night NOC Shift (22:00 - 08:00)': @json(__('Night NOC Shift (22:00 - 08:00)')),
                'Full Day Field Duty': @json(__('Full Day Field Duty')),
                'Morning Shift': @json(__('Morning Shift')),
            }
        },
        translateLabel(val) {
            if (!val) return '';
            return this.i18n.labels[val] || val;
        },

        activeMenu: null,
        menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },

        toast: { show: false, message: '', type: 'success' },
        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 4000);
        },

        showAddModal: false,
        showEditModal: false,
        showViewModal: false,
        showPasswordModal: false,
        isSubmitting: false,

        addForm: {
            scope: 'ISP_CORE',
            reseller_id: '',
            role: 'isp_manager',
            name: '',
            email: '',
            mobile: '',
            designation: '',
            shift: 'Morning Shift (09:00 - 18:00)',
            password: '',
            address: ''
        },

        editForm: {
            id: null,
            role: 'isp_manager',
            reseller_id: '',
            name: '',
            email: '',
            mobile: '',
            designation: '',
            shift: 'Morning Shift (09:00 - 18:00)',
            password: '',
            address: ''
        },

        viewData: null,
        passwordTargetId: null,
        passwordTargetName: '',
        newPassword: '',

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 180;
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

        onScopeChange() {
            if (this.addForm.scope === 'ISP_CORE') {
                this.addForm.role = 'isp_manager';
                this.addForm.reseller_id = '';
            } else {
                this.addForm.role = 'reseller_manager';
            }
        },

        openAddModal() {
            this.addForm = {
                scope: 'ISP_CORE',
                reseller_id: '',
                role: 'isp_manager',
                name: '',
                email: '',
                mobile: '',
                designation: '',
                shift: 'Morning Shift (09:00 - 18:00)',
                password: '',
                address: ''
            };
            this.showAddModal = true;
        },

        async submitAddEmployee() {
            this.isSubmitting = true;
            try {
                const response = await fetch("{{ route('tenant.staff.store') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify(this.addForm)
                });

                const data = await response.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.showAddModal = false;
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.validationError, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkCreateError, 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        openEditModal(emp) {
            this.editForm = {
                id: emp.id,
                role: emp.role,
                reseller_id: emp.reseller_id || '',
                name: emp.name,
                email: emp.email,
                mobile: emp.mobile || emp.phone || '',
                designation: emp.designation || '',
                shift: emp.shift || 'Morning Shift (09:00 - 18:00)',
                password: '',
                address: emp.address || ''
            };
            this.showEditModal = true;
        },

        async submitEditEmployee() {
            this.isSubmitting = true;
            try {
                const response = await fetch(`/admin/staff/${this.editForm.id}`, {
                    method: "PUT",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify(this.editForm)
                });

                const data = await response.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.showEditModal = false;
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.updateFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkUpdateError, 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        async viewEmployee(id) {
            try {
                const response = await fetch(`/admin/staff/${id}`, {
                    headers: { "Accept": "application/json" }
                });
                const data = await response.json();
                if (data.success) {
                    this.viewData = data.employee || data.staff;
                    this.showViewModal = true;
                }
            } catch (err) {
                this.showToast(this.i18n.loadDetailsError, 'error');
            }
        },

        async toggleStatus(id) {
            try {
                const response = await fetch(`/admin/staff/${id}/toggle-status`, {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    }
                });
                const data = await response.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.toggleStatusFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkToggleError, 'error');
            }
        },

        openPasswordModal(id, name) {
            this.passwordTargetId = id;
            this.passwordTargetName = name;
            this.newPassword = '';
            this.showPasswordModal = true;
        },

        async submitResetPassword() {
            this.isSubmitting = true;
            try {
                const response = await fetch(`/admin/staff/${this.passwordTargetId}/reset-password`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({ password: this.newPassword })
                });

                const data = await response.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.showPasswordModal = false;
                } else {
                    this.showToast(data.message || this.i18n.passwordResetFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkPasswordError, 'error');
            } finally {
                this.isSubmitting = false;
            }
        }
    };
}
</script>
@endif
@endpush
