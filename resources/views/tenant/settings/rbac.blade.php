@extends('tenant.layouts.app')

@section('title', __('Role & Permissions (RBAC)') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="rbacManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (Strict AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Roles') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.permissions') }}" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-key text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Permissions') }}</span>
            </a>
            <a href="{{ route('tenant.settings.rbac.assignments') }}" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-list-check text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Assign Permissions') }}</span>
            </a>
            <a href="{{ route('tenant.settings.rbac.export') }}" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-file-csv text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Export CSV') }}</span>
            </a>
            <button type="button" @click="openQuickCreateModal()" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Create Role') }}</span>
            </button>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Defined Roles --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Defined Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">
                    {{ __(':count Roles', ['count' => $stats['total_roles']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>

        {{-- Card 2: System Presets --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('System Presets') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">
                    {{ __(':count Built-in', ['count' => $stats['system_roles']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-lock"></i>
            </div>
        </div>

        {{-- Card 3: Custom Roles --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Custom Defined') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">
                    {{ __(':count Roles', ['count' => $stats['custom_roles']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sliders"></i>
            </div>
        </div>

        {{-- Card 4: Assigned Staff --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Assigned Staff') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">
                    {{ __(':count Employees', ['count' => $stats['assigned_staff']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users-gear"></i>
            </div>
        </div>

        {{-- Card 5: Total Permissions --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Permission Matrix') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">
                    {{ __(':count Capabilities', ['count' => $stats['total_permissions']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
        </div>

        {{-- Card 6: Active Profiles --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Profiles') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block">
                    {{ __(':count Active', ['count' => $stats['active_roles']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    {{-- 3. CUSTOMER-STANDARD 2-TIER FILTER SYSTEM (AGENTS.md Rule 2.C) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.rbac')"
        :reset-url="route('tenant.settings.rbac')"
        form-id="rbac-filter-form"
        :search-value="$search ?? ''"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-xs text-slate-400">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search roles') }}" placeholder="{{ __('Search role title, key or description...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-normal" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="{{ __('Clear search') }}">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <select name="type" aria-label="{{ __('Classification') }}" class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all" {{ $typeFilter === 'all' || !$typeFilter ? 'selected' : '' }}>{{ __('All Classifications') }}</option>
                <option value="system" {{ $typeFilter === 'system' ? 'selected' : '' }}>{{ __('System Presets (Built-in)') }}</option>
                <option value="custom" {{ $typeFilter === 'custom' ? 'selected' : '' }}>{{ __('Custom Defined Roles') }}</option>
            </select>

            <select name="status" aria-label="{{ __('Status') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all" {{ $statusFilter === 'all' || !$statusFilter ? 'selected' : '' }}>{{ __('All Status') }}</option>
                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>{{ __('Active Only') }}</option>
                <option value="disabled" {{ $statusFilter === 'disabled' ? 'selected' : '' }}>{{ __('Disabled Only') }}</option>
            </select>

            <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full md:w-28 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                @foreach([10, 20, 50, 100] as $opt)
                    <option value="{{ $opt }}" {{ (int) $perPage === $opt ? 'selected' : '' }}>{{ $opt }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <div class="w-full sm:w-64">
                <select name="scope" aria-label="{{ __('Capability Scope') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $scopeFilter === 'all' || !$scopeFilter ? 'selected' : '' }}>{{ __('All Capability Scopes') }}</option>
                    <option value="customers" {{ $scopeFilter === 'customers' ? 'selected' : '' }}>{{ __('Subscriber & CRM Modules') }}</option>
                    <option value="network" {{ $scopeFilter === 'network' ? 'selected' : '' }}>{{ __('Network & MikroTik Modules') }}</option>
                    <option value="billing" {{ $scopeFilter === 'billing' ? 'selected' : '' }}>{{ __('Billing & Finance Modules') }}</option>
                    <option value="support" {{ $scopeFilter === 'support' ? 'selected' : '' }}>{{ __('Helpdesk & Support Modules') }}</option>
                    <option value="settings" {{ $scopeFilter === 'settings' ? 'selected' : '' }}>{{ __('System Administration Modules') }}</option>
                </select>
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE (<table class="saas-table"> Pure CSS System) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        {{-- Anti-min-h void rule: Natural container height without forced min-h --}}
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Role Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Role Key') }}</th>
                        <th class="text-center font-semibold">{{ __('Assigned Staff') }}</th>
                        <th class="text-center font-semibold">{{ __('Capabilities') }}</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $index => $role)
                        @php
                            $badge = $role->badge;
                            $permCount = $role->name === 'isp_admin' ? $stats['total_permissions'] : count($role->permissions ?? []);
                            $staffCount = $role->staff_count;
                        @endphp
                        <tr>
                            {{-- Index (Center) --}}
                            <td class="text-center font-mono text-slate-400 text-xs whitespace-nowrap">
                                {{ $roles->firstItem() + $index }}
                            </td>

                            {{-- Role Name (Left-aligned, Single-line) --}}
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <a href="javascript:void(0)" @click="viewRoleMatrix({{ $role->id }})" class="hover:text-cyan-700 hover:underline inline-flex items-center gap-1.5">
                                    <span class="w-5 h-5 rounded-md flex items-center justify-center text-[10px] border {{ $badge['class'] }} flex-shrink-0">
                                        <i class="fas {{ $badge['icon'] }}"></i>
                                    </span>
                                    <span>{{ __($badge['label']) }}</span>
                                    @if($role->is_system)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">{{ __('System') }}</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-cyan-50 text-cyan-700 border border-cyan-200">{{ __('Custom') }}</span>
                                    @endif
                                </a>
                            </td>

                            {{-- Role Key (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-mono text-[10.5px]">
                                    {{ $role->name }}
                                </span>
                            </td>

                            {{-- Assigned Staff (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click="viewAssignedStaff({{ $role->id }})" class="inline-flex items-center gap-1 font-mono font-bold text-xs {{ $staffCount > 0 ? 'text-blue-700 hover:underline' : 'text-slate-400' }} cursor-pointer">
                                    <i class="fas fa-users text-[10px]"></i>
                                    <span>{{ __(':count Staff', ['count' => $staffCount]) }}</span>
                                </button>
                            </td>

                            {{-- Capabilities (Center - links directly to Split Matrix) --}}
                            <td class="text-center whitespace-nowrap">
                                <a href="{{ route('tenant.settings.rbac.assignments', ['role_id' => $role->id]) }}"
                                   class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-mono transition {{ $permCount > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                   title="{{ __('Assign Permissions') }}">
                                    <i class="fas fa-key text-[9px]"></i>
                                    <span>{{ __(':count Keys', ['count' => $permCount]) }}</span>
                                </a>
                            </td>

                            {{-- Status (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                @if($role->status === 'active')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center gap-1">
                                        <i class="fas fa-circle-check text-[8.5px]"></i>
                                        <span>{{ __('Active') }}</span>
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1">
                                        <i class="fas fa-circle-xmark text-[8.5px]"></i>
                                        <span>{{ __('Disabled') }}</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Action 3-Dot Menu (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="toggleMenu({{ json_encode(['id' => $role->id, 'name' => $role->name, 'display_name' => $role->display_name, 'display_label' => __($badge['label']), 'description' => $role->description ?? '', 'color' => $role->color ?? 'cyan', 'is_system' => $role->is_system, 'status' => $role->status, 'staff_count' => $staffCount]) }}, $event)"
                                        class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-sm">
                                        <i class="fas fa-shield-halved"></i>
                                    </div>
                                    <span class="text-xs font-medium text-slate-600">{{ __('No roles found matching your criteria.') }}</span>
                                    <a href="{{ route('tenant.settings.rbac') }}" class="mt-1 inline-flex items-center gap-1 text-xs text-cyan-600 font-semibold hover:underline">
                                        <i class="fas fa-rotate-left text-[10px]"></i>
                                        <span>{{ __('Reset All Filters') }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Laravel Native Compact Pagination --}}
        @if($roles->hasPages())
            <div class="p-2.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span class="text-xs text-slate-500 font-medium">
                    {{ __('Showing :from to :to of :total roles', ['from' => $roles->firstItem(), 'to' => $roles->lastItem(), 'total' => $roles->total()]) }}
                </span>
                <div>
                    {{ $roles->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu !== null" 
         x-cloak 
         @click.away="activeMenu = null"
         class="fixed z-50 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 w-52 text-xs divide-y divide-slate-100 animate-in fade-in zoom-in-95 duration-100"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }">
        
        {{-- Group 1: Edit & Matrix --}}
        <div class="py-1">
            <a :href="activeMenu ? (`{{ route('tenant.settings.rbac.assignments') }}?role_id=${activeMenu.id}`) : '#'" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-list-check text-indigo-600 w-3.5"></i>
                <span>{{ __('Assign Permissions') }}</span>
            </a>
            <template x-if="activeMenu && activeMenu.name !== 'isp_admin'">
                <button type="button" @click="openQuickEditModal(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-pen text-amber-600 w-3.5"></i>
                    <span>{{ __('Quick Edit Name') }}</span>
                </button>
            </template>
            <a :href="activeMenu ? `/admin/settings/rbac/${activeMenu.id}/edit` : '#'" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-pen-to-square text-cyan-600 w-3.5"></i>
                <span>{{ __('Edit Role & Permissions') }}</span>
            </a>
            <button type="button" @click="viewRoleMatrix(activeMenu.id); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-key text-slate-400 w-3.5"></i>
                <span>{{ __('View Permission Matrix') }}</span>
            </button>
            <button type="button" @click="viewAssignedStaff(activeMenu.id); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-users text-slate-400 w-3.5"></i>
                <span>{{ __('View Assigned Staff') }}</span>
            </button>
        </div>

        {{-- Group 2: Profile Actions --}}
        <div class="py-1">
            <button type="button" @click="copyRoleKey(activeMenu.name); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-copy text-slate-400 w-3.5"></i>
                <span>{{ __('Copy Role Key') }}</span>
            </button>
            <button type="button" @click="cloneRoleAction(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-clone text-blue-600 w-3.5"></i>
                <span>{{ __('Clone Role Profile') }}</span>
            </button>
            <template x-if="activeMenu && activeMenu.name !== 'isp_admin'">
                <button type="button" @click="toggleStatusAction(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-power-off text-amber-500 w-3.5"></i>
                    <span x-text="activeMenu.status === 'active' ? @js(__('Disable Role')) : @js(__('Enable Role'))"></span>
                </button>
            </template>
        </div>

        {{-- Group 3: Destructive Actions --}}
        <template x-if="activeMenu && activeMenu.name !== 'isp_admin'">
            <div class="py-1">
                <button type="button" @click="deleteRoleAction(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-trash-can text-rose-500 w-3.5"></i>
                    <span>{{ __('Delete Role') }}</span>
                </button>
            </div>
        </template>
    </div>

    {{-- 6. PRODUCTION-GRADE NATURAL MODALS (AGENTS.md Rule 3) --}}

    {{-- MODAL 1: VIEW PERMISSION MATRIX DETAILS (Natural Modal) --}}
    <div x-show="showMatrixModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showMatrixModal = false">
        <div @click.away="showMatrixModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-2xl overflow-hidden my-6 flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-key"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="selectedRole ? @js(__('Capabilities: :name', ['name' => '__NAME__'])).replace('__NAME__', selectedRoleBadge?.label || selectedRole.display_name) : @js(__('Role Matrix'))"></h3>
                        <span class="text-[10px] text-slate-500 font-normal">{{ __('Active access permissions granted to this role') }}</span>
                    </div>
                </div>
                <button type="button" @click="showMatrixModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Matrix Content (Scrollable) --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-3">
                <template x-if="selectedRole">
                    <div class="space-y-3">
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-between">
                            <div>
                                <span class="text-[9px] uppercase font-bold text-slate-500 block">{{ __('System Key') }}</span>
                                <span class="font-mono text-xs text-slate-800 font-semibold" x-text="selectedRole.name"></span>
                            </div>
                            <div>
                                <span class="text-[9px] uppercase font-bold text-slate-500 block">{{ __('Capabilities Granted') }}</span>
                                <span class="font-mono text-xs text-emerald-700 font-bold" x-text="`${(selectedRole.permissions || []).length} / {{ $stats['total_permissions'] }}`"></span>
                            </div>
                            <div>
                                <span class="text-[9px] uppercase font-bold text-slate-500 block">{{ __('Classification') }}</span>
                                <span class="text-xs font-semibold" :class="selectedRole.is_system ? 'text-purple-700' : 'text-cyan-700'" x-text="selectedRole.is_system ? @js(__('System Core Preset')) : @js(__('Custom Defined'))"></span>
                            </div>
                        </div>

                        {{-- Permissions List grouped --}}
                        <div class="space-y-2">
                            @foreach($permissionCatalog as $groupTitle => $group)
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <div class="bg-slate-100/80 px-3 py-1.5 flex items-center gap-2 border-b border-slate-200">
                                        <i class="fas {{ $group['icon'] }} text-slate-500 text-xs"></i>
                                        <span class="text-xs font-bold text-slate-800">{{ __($groupTitle) }}</span>
                                    </div>
                                    <div class="p-2.5 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                        @foreach($group['permissions'] as $permKey => $permLabel)
                                            <div class="flex items-center gap-2 text-xs p-1 rounded" :class="(selectedRole.permissions || []).includes('{{ $permKey }}') || selectedRole.name === 'isp_admin' ? 'bg-emerald-50/60 text-emerald-900 font-medium' : 'text-slate-400 opacity-50'">
                                                <i class="fas text-[11px]" :class="(selectedRole.permissions || []).includes('{{ $permKey }}') || selectedRole.name === 'isp_admin' ? 'fa-check text-emerald-600' : 'fa-xmark text-slate-300'"></i>
                                                <span class="text-[11px] truncate">{{ __($permLabel) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </template>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <template x-if="selectedRole">
                    <a :href="`/admin/settings/rbac/${selectedRole.id}/edit`" class="h-[34px] py-0 px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-pen-to-square text-xs"></i>
                        <span>{{ __('Edit This Role') }}</span>
                    </a>
                </template>
                <button type="button" @click="showMatrixModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 2: VIEW ASSIGNED STAFF (Natural Modal) --}}
    <div x-show="showStaffModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showStaffModal = false">
        <div @click.away="showStaffModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden my-6 flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="selectedRole ? @js(__('Assigned Staff: :name', ['name' => '__NAME__'])).replace('__NAME__', selectedRoleBadge?.label || selectedRole.display_name) : @js(__('Assigned Employees'))"></h3>
                        <span class="text-[10px] text-slate-500 font-normal">{{ __('Active employees mapped to this access role') }}</span>
                    </div>
                </div>
                <button type="button" @click="showStaffModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Staff List Body --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-2">
                <template x-if="assignedStaffList.length === 0">
                    <div class="text-center py-8 text-slate-400 text-xs">
                        {{ __('No employees currently assigned to this role.') }}
                    </div>
                </template>

                <template x-for="(staff, idx) in assignedStaffList" :key="staff.id">
                    <div class="p-2.5 bg-slate-50 hover:bg-white rounded-lg border border-slate-200/80 transition flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs" x-text="staff.name.charAt(0)"></div>
                            <div>
                                <h5 class="text-xs font-bold text-slate-800" x-text="staff.name"></h5>
                                <span class="text-[10.5px] text-slate-500 font-mono" x-text="staff.email || staff.phone || (@js(__('ID:')) + ' ' + staff.id)"></span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[10.5px] font-semibold text-slate-700 block" x-text="staff.designation || @js(__('Staff Member'))"></span>
                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase" :class="staff.status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'" x-text="staff.status === 'active' ? @js(__('Active')) : (staff.status === 'disabled' ? @js(__('Disabled')) : staff.status)"></span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <a href="{{ route('tenant.staff.index') }}" class="text-cyan-700 hover:underline text-xs font-semibold flex items-center gap-1">
                    <span>{{ __('Manage All Staff') }}</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
                <button type="button" @click="showStaffModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 3: QUICK CREATE ROLE MODAL --}}
    <div x-show="showCreateModal"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showCreateModal = false">
        <div @click.away="showCreateModal = false"
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Add New Role') }}</h3>
                        <span class="text-[10px] text-slate-500">{{ __('Create role profile and assign permissions afterwards') }}</span>
                    </div>
                </div>
                <button type="button" @click="showCreateModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="quickCreateRoleForm" method="POST" action="{{ route('tenant.settings.rbac.store') }}" class="p-4 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Role Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="display_name" required placeholder="{{ __('e.g. Senior NOC, Billing Officer') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Badge Color') }}</label>
                        <select name="color" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="cyan">{{ __('Cyan') }}</option>
                            <option value="blue">{{ __('Blue') }}</option>
                            <option value="indigo">{{ __('Indigo') }}</option>
                            <option value="emerald">{{ __('Emerald') }}</option>
                            <option value="amber">{{ __('Amber') }}</option>
                            <option value="rose">{{ __('Rose') }}</option>
                            <option value="purple">{{ __('Purple') }}</option>
                            <option value="slate">{{ __('Slate') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Status') }}</label>
                        <select name="status" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="disabled">{{ __('Disabled') }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Role Description') }}</label>
                    <input type="text" name="description" placeholder="{{ __('Short summary of responsibilities...') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
            </form>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between gap-2">
                <a href="{{ route('tenant.settings.rbac.create') }}" class="text-cyan-700 hover:underline text-[11px] font-semibold">{{ __('Full Builder') }} →</a>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showCreateModal = false" class="h-[34px] px-3 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" form="quickCreateRoleForm" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-medium cursor-pointer">{{ __('Save Role') }}</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL 4: QUICK EDIT ROLE MODAL --}}
    <div x-show="showEditModal"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showEditModal = false">
        <div @click.away="showEditModal = false"
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-pen"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Edit Role Details') }}</h3>
                        <span class="text-[10px] text-slate-500 font-mono" x-text="editForm.name"></span>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="quickEditRoleForm" method="POST" :action="`/admin/settings/rbac/${editForm.id}`" class="p-4 space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Role Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="display_name" x-model="editForm.display_name" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Badge Color') }}</label>
                        <select name="color" x-model="editForm.color" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="cyan">{{ __('Cyan') }}</option>
                            <option value="blue">{{ __('Blue') }}</option>
                            <option value="indigo">{{ __('Indigo') }}</option>
                            <option value="emerald">{{ __('Emerald') }}</option>
                            <option value="amber">{{ __('Amber') }}</option>
                            <option value="rose">{{ __('Rose') }}</option>
                            <option value="purple">{{ __('Purple') }}</option>
                            <option value="sky">{{ __('Sky') }}</option>
                            <option value="slate">{{ __('Slate') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Status') }}</label>
                        <select name="status" x-model="editForm.status" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="disabled">{{ __('Disabled') }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Role Description') }}</label>
                    <input type="text" name="description" x-model="editForm.description" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
            </form>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="showEditModal = false" class="h-[34px] px-3 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium cursor-pointer">{{ __('Cancel') }}</button>
                <button type="submit" form="quickEditRoleForm" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-medium cursor-pointer">{{ __('Update Role') }}</button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function rbacManager() {
    return {
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },

        // Modals state
        showMatrixModal: false,
        showStaffModal: false,
        showCreateModal: false,
        showEditModal: false,
        editForm: { id: null, name: '', display_name: '', description: '', color: 'cyan', status: 'active' },

        // Data containers
        selectedRole: null,
        selectedRoleBadge: null,
        assignedStaffList: [],

        openQuickCreateModal() {
            this.showCreateModal = true;
        },

        openQuickEditModal(role) {
            this.editForm = {
                id: role.id,
                name: role.name,
                display_name: role.display_name,
                description: role.description || '',
                color: role.color || 'cyan',
                status: role.status || 'active',
            };
            this.showEditModal = true;
        },

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 220;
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

        async viewRoleMatrix(roleId) {
            try {
                const response = await fetch(`/admin/settings/rbac/${roleId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) {
                    this.selectedRole = data.role;
                    this.selectedRoleBadge = data.badge || null;
                    this.showMatrixModal = true;
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: @json(__('Error')),
                    text: @json(__('Failed to fetch capability matrix.')),
                    confirmButtonColor: '#0891b2'
                });
            }
        },

        async viewAssignedStaff(roleId) {
            try {
                const response = await fetch(`/admin/settings/rbac/${roleId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) {
                    this.selectedRole = data.role;
                    this.selectedRoleBadge = data.badge || null;
                    this.assignedStaffList = data.assigned_staff || [];
                    this.showStaffModal = true;
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: @json(__('Error')),
                    text: @json(__('Failed to fetch assigned staff roster.')),
                    confirmButtonColor: '#0891b2'
                });
            }
        },

        copyRoleKey(key) {
            navigator.clipboard.writeText(key).then(() => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: @json(__("Role key ':key' copied to clipboard!", ['key' => '__KEY__'])).replace('__KEY__', key),
                    showConfirmButton: false,
                    timer: 2000
                });
            });
        },

        cloneRoleAction(role) {
            const roleLabel = role.display_label || role.display_name;
            Swal.fire({
                title: @json(__('Clone Role Profile?')),
                text: @json(__("Create a new customizable copy of ':name' with all its permissions?", ['name' => '__NAME__'])).replace('__NAME__', roleLabel),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                cancelButtonColor: '#64748b',
                confirmButtonText: @json(__('Yes, Clone Role')),
                cancelButtonText: @json(__('Cancel'))
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `/admin/settings/rbac/${role.id}/clone`;
                    form.innerHTML = `@csrf`;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        },

        toggleStatusAction(role) {
            const roleLabel = role.display_label || role.display_name;
            const isDisabling = role.status === 'active';
            Swal.fire({
                title: isDisabling ? @json(__('Disable Role?')) : @json(__('Enable Role?')),
                text: (isDisabling
                    ? @json(__("Are you sure you want to disable access for role ':name'?", ['name' => '__NAME__']))
                    : @json(__("Are you sure you want to enable access for role ':name'?", ['name' => '__NAME__']))
                ).replace('__NAME__', roleLabel),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                cancelButtonColor: '#64748b',
                confirmButtonText: isDisabling ? @json(__('Yes, Disable')) : @json(__('Yes, Enable')),
                cancelButtonText: @json(__('Cancel'))
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `/admin/settings/rbac/${role.id}/toggle-status`;
                    form.innerHTML = `@csrf`;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        },

        deleteRoleAction(role) {
            const roleLabel = role.display_label || role.display_name;
            if (role.staff_count > 0) {
                Swal.fire({
                    icon: 'error',
                    title: @json(__('Cannot Delete')),
                    text: @json(__('This role has :count active employees assigned. Please reassign them before deletion.', ['count' => '__COUNT__'])).replace('__COUNT__', role.staff_count),
                    confirmButtonColor: '#0891b2',
                    confirmButtonText: @json(__('OK'))
                });
                return;
            }

            Swal.fire({
                title: @json(__('Delete Custom Role?')),
                text: @json(__("Are you sure you want to permanently delete ':name'? This action cannot be undone.", ['name' => '__NAME__'])).replace('__NAME__', roleLabel),
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: @json(__('Yes, Delete Role')),
                cancelButtonText: @json(__('Cancel'))
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `/admin/settings/rbac/${role.id}`;
                    form.innerHTML = `@csrf <input type="hidden" name="_method" value="DELETE">`;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    };
}
</script>
@endpush
