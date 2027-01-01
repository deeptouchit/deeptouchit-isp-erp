@extends('tenant.layouts.app')

@section('title', __('System Users & Login Accounts') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="userManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    
    {{-- 1. TOP HEADER BAR (Strict Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-users-gear"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Users') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            @if($canExport)
            <a href="{{ route('tenant.users.print') }}" target="_blank" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Print Directory') }}</span>
            </a>
            <a href="{{ route('tenant.users.export') }}" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-file-csv text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Export CSV') }}</span>
            </a>
            @endif
            @if($canCreate)
            <button type="button" @click="openCreateModal()" class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-user-plus text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Create User') }}</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Users --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('User Accounts') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">
                    {{ __(':count Users', ['count' => $stats['total_users']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        {{-- Card 2: ISP Admins --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('ISP Admins') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">
                    {{ __(':count Admins', ['count' => $stats['admin_users']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

        {{-- Card 3: Staff Operators --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Staff Operators') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">
                    {{ __(':count Operators', ['count' => $stats['staff_users']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>

        {{-- Card 4: Active Logins --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Logins') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">
                    {{ __(':count Active', ['count' => $stats['active_users']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        {{-- Card 5: Suspended Accounts --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Disabled Accounts') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $stats['suspended_users'] > 0 ? 'text-amber-600' : 'text-slate-700' }} leading-tight block">
                    {{ __(':count Inactive', ['count' => $stats['suspended_users']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ $stats['suspended_users'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-600' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-lock"></i>
            </div>
        </div>

        {{-- Card 6: Assigned RBAC Roles --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Assigned Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">
                    {{ __(':count Roles', ['count' => $stats['assigned_roles']]) }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-id-badge"></i>
            </div>
        </div>
    </div>

    {{-- 3. CUSTOMER-STANDARD 2-TIER FILTER SYSTEM (AGENTS.md Rule 2.C) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.users.index')"
        :reset-url="route('tenant.users.index')"
        form-id="users-filter-form"
        :search-value="$search ?? ''"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-xs text-slate-400">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search users') }}" placeholder="{{ __('Search by name, email, phone or staff ID...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-normal" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="{{ __('Clear search') }}">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>

            <select name="role" aria-label="{{ __('Role') }}" class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all">{{ __('All Assigned Roles') }}</option>
                @foreach($availableRoles as $role)
                    <option value="{{ $role->name }}" {{ $roleFilter === $role->name ? 'selected' : '' }}>
                        {{ __($role->display_name) }}
                    </option>
                @endforeach
            </select>

            <select name="status" aria-label="{{ __('Status') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all">{{ __('All Status') }}</option>
                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>{{ __('Active Only') }}</option>
                <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>

            <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full md:w-28 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                @foreach([10, 20, 50, 100] as $opt)
                    <option value="{{ $opt }}" {{ (int) $perPage === $opt ? 'selected' : '' }}>{{ $opt }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <div class="w-full sm:w-56">
                <select name="scope" aria-label="{{ __('Affiliation Scope') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $scopeFilter === 'all' || !$scopeFilter ? 'selected' : '' }}>{{ __('All Affiliations') }}</option>
                    <option value="isp" {{ $scopeFilter === 'isp' ? 'selected' : '' }}>{{ __('ISP Headquarters Core') }}</option>
                    <option value="reseller" {{ $scopeFilter === 'reseller' ? 'selected' : '' }}>{{ __('Partner Sub-ISPs') }}</option>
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
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Photo') }}</th>
                        <th class="text-center font-semibold">{{ __('User Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Email / Login ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Phone') }}</th>
                        <th class="text-center font-semibold">{{ __('Assigned Role') }}</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        @php
                            $roleBadge = $u->role_badge;
                            $statusBadge = $u->status_badge;
                        @endphp
                        <tr>
                            {{-- Index (Center) --}}
                            <td class="text-center font-mono text-slate-400 text-xs whitespace-nowrap">
                                {{ $users->firstItem() + $index }}
                            </td>

                            {{-- Photo (Center) --}}
                            <td class="text-center whitespace-nowrap py-1">
                                @if(!empty($u->avatar_url))
                                    <button type="button"
                                            @click="openPhotoPreview(@js($u->avatar_url), @js($u->name))"
                                            class="inline-block align-middle cursor-zoom-in rounded-md overflow-hidden border border-slate-200 hover:border-cyan-500 transition shadow-2xs focus:outline-hidden focus:ring-2 focus:ring-cyan-500/30"
                                            title="{{ __('Click to zoom') }}">
                                        <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" loading="lazy" class="w-8 h-8 object-cover block">
                                    </button>
                                @else
                                    <span class="w-8 h-8 rounded-md bg-slate-100 border border-slate-200 text-slate-500 text-xs font-bold inline-flex items-center justify-center align-middle">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                @endif
                            </td>

                            {{-- User Name (Left-aligned, Single-line) --}}
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <a href="javascript:void(0)" @click="viewUserDetails({{ $u->id }})" class="hover:text-cyan-700 hover:underline">{{ $u->name }}</a>
                            </td>

                            {{-- Email / Login ID (Left-aligned) --}}
                            <td class="text-left font-mono text-slate-600 text-xs whitespace-nowrap">
                                {{ $u->email }}
                            </td>

                            {{-- Phone (Center) --}}
                            <td class="text-center font-mono text-slate-700 text-xs whitespace-nowrap">
                                {{ $u->phone ?? $u->mobile ?? '—' }}
                            </td>

                            {{-- Assigned Role (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold border inline-flex items-center gap-1 {{ $roleBadge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    <i class="fas {{ $roleBadge['icon'] ?? 'fa-user' }} text-[8.5px]"></i>
                                    <span>{{ __($roleBadge['label'] ?? ucfirst($u->role)) }}</span>
                                </span>
                            </td>

                            {{-- Status (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold border inline-flex items-center gap-1 {{ $statusBadge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    <i class="fas {{ $statusBadge['icon'] ?? 'fa-circle-check' }} text-[8.5px]"></i>
                                    <span>{{ __($statusBadge['label'] ?? ucfirst($u->status)) }}</span>
                                </span>
                            </td>

                            {{-- Action 3-Dot Menu (Center) --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="toggleMenu(@js(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status, 'phone' => $u->phone, 'designation' => $u->designation]), $event)"
                                        class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-sm">
                                        <i class="fas fa-users-slash"></i>
                                    </div>
                                    <span class="text-xs font-medium text-slate-600">{{ __('No user login accounts found matching your criteria.') }}</span>
                                    <a href="{{ route('tenant.users.index') }}" class="mt-1 inline-flex items-center gap-1 text-xs text-cyan-600 font-semibold hover:underline">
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
        @if($users->hasPages())
            <div class="p-2.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span class="text-xs text-slate-500 font-medium">
                    {{ __('Showing :from to :to of :total user accounts', ['from' => $users->firstItem(), 'to' => $users->lastItem(), 'total' => $users->total()]) }}
                </span>
                <div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu !== null" 
         x-cloak 
         @click.away="activeMenu = null"
         class="fixed z-50 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 w-48 text-xs divide-y divide-slate-100 animate-in fade-in zoom-in-95 duration-100"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }">
        
        {{-- Group 1: Details & Edit --}}
        <div class="py-1">
            <button type="button" @click="viewUserDetails(activeMenu.id); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-id-card text-slate-400 w-3.5"></i>
                <span>{{ __('View User Details') }}</span>
            </button>
            @if($canEdit)<button type="button" @click="openEditModal(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-user-pen text-cyan-600 w-3.5"></i>
                <span>{{ __('Edit User Account') }}</span>
            </button>@endif
            @if($canEdit)<button type="button" @click="openPasswordModal(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-key text-amber-500 w-3.5"></i>
                <span>{{ __('Reset Password') }}</span>
            </button>@endif
        </div>

        {{-- Group 2: Status Toggle & Security --}}
        <div class="py-1">
            @if($canEdit)<button type="button" @click="toggleUserStatus(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-power-off text-indigo-500 w-3.5"></i>
                <span x-text="activeMenu && activeMenu.status === 'active' ? @js(__('Suspend Account')) : @js(__('Activate Account'))"></span>
            </button>@endif
        </div>

        {{-- Group 3: Delete Action --}}
        <div class="py-1">
            @if($canDelete)<button type="button" @click="deleteUserAction(activeMenu); activeMenu = null" class="w-full text-left px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-trash-can text-rose-500 w-3.5"></i>
                <span>{{ __('Delete Account') }}</span>
            </button>@endif
        </div>
    </div>

    {{-- 6. PRODUCTION-GRADE NATURAL MODALS (AGENTS.md Rule 3) --}}

    {{-- MODAL 1: CREATE USER ACCOUNT --}}
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showCreateModal = false">
        <div @click.away="showCreateModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6 flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Create New User Account') }}</h3>
                        <span class="text-[10px] text-slate-500 font-normal">{{ __('Add login account and assign RBAC system permissions') }}</span>
                    </div>
                </div>
                <button type="button" @click="showCreateModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Form Body --}}
            <form id="createUserForm" action="{{ route('tenant.users.store') }}" method="POST" class="p-4 space-y-3 flex-1 overflow-y-auto text-xs">
                @csrf

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="{{ __('e.g. Mahfuzur Rahman') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Email / Login ID') }} <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" required placeholder="{{ __('user@domain.com') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Phone Number') }}</label>
                        <input type="text" name="phone" placeholder="{{ __('01819-000000') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Assigned RBAC Role') }} <span class="text-rose-500">*</span></label>
                        <select name="role" required class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('Select a Role...') }}</option>
                            @foreach($availableRoles as $role)
                                @if($role->name !== 'isp_admin' || auth()->user()?->isOwner() || auth()->user()?->isIspAdmin())
                                    <option value="{{ $role->name }}">{{ __($role->display_name) }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Initial Status') }}</label>
                        <select name="status" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="active">{{ __('Active (Permitted)') }}</option>
                            <option value="suspended">{{ __('Suspended') }}</option>
                            <option value="inactive">{{ __('Inactive') }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Account Password') }} <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required minlength="8" placeholder="{{ __('Min 8 characters') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Designation / Note') }}</label>
                        <input type="text" name="designation" placeholder="{{ __('e.g. NOC Engineer') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                </div>
            </form>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <button type="button" @click="showCreateModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-lg transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" form="createUserForm" class="h-[34px] py-0 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check text-xs"></i>
                    <span>{{ __('Create User') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 2: EDIT USER ACCOUNT --}}
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showEditModal = false">
        <div @click.away="showEditModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden my-6 flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-pen"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="@js(__('Edit User: :name')).replace(':name', editUserForm.name || '')"></h3>
                        <span class="text-[10px] text-slate-500 font-normal">{{ __('Update account details, role and credentials') }}</span>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Form Body --}}
            <form id="editUserForm" :action="`/admin/users/${editUserForm.id}`" method="POST" class="p-4 space-y-3 flex-1 overflow-y-auto text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editUserForm.name" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Email / Login ID') }} <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="editUserForm.email" required class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Phone Number') }}</label>
                        <input type="text" name="phone" x-model="editUserForm.phone" placeholder="{{ __('01819-000000') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Assigned RBAC Role') }} <span class="text-rose-500">*</span></label>
                        <select name="role" x-model="editUserForm.role" required class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            @foreach($availableRoles as $role)
                                @if($role->name !== 'isp_admin' || auth()->user()?->isOwner() || auth()->user()?->isIspAdmin())
                                    <option value="{{ $role->name }}">{{ __($role->display_name) }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Status') }}</label>
                        <select name="status" x-model="editUserForm.status" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="active">{{ __('Active (Permitted)') }}</option>
                            <option value="suspended">{{ __('Suspended') }}</option>
                            <option value="inactive">{{ __('Inactive') }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('New Password (Optional)') }}</label>
                        <input type="password" name="password" minlength="8" placeholder="{{ __('Leave blank to keep current') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Designation') }}</label>
                        <input type="text" name="designation" x-model="editUserForm.designation" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                </div>
            </form>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <button type="button" @click="showEditModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-lg transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" form="editUserForm" class="h-[34px] py-0 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check text-xs"></i>
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 3: VIEW USER DETAILS --}}
    <div x-show="showDetailsModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showDetailsModal = false">
        <div @click.away="showDetailsModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col animate-in fade-in zoom-in-95 duration-150">
            
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="selectedUser?.name || @js(__('User Profile'))"></h3>
                        <span class="text-[10px] text-slate-500 font-normal" x-text="selectedUser?.email"></span>
                    </div>
                </div>
                <button type="button" @click="showDetailsModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Staff / User ID:') }}</span>
                        <span class="font-mono font-bold text-slate-800" x-text="selectedUser?.staff_id || ('USR-' + selectedUser?.id)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Assigned Role:') }}</span>
                        <span class="font-semibold text-indigo-700" x-text="selectedUser?.role_badge?.label || selectedUser?.role"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Account Status:') }}</span>
                        <span class="font-semibold text-emerald-700" x-text="selectedUser?.status_badge?.label || selectedUser?.status"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Affiliation:') }}</span>
                        <span class="font-medium text-slate-700" x-text="selectedUser?.scope_badge?.label || @js(__('ISP Headquarters'))"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Phone:') }}</span>
                        <span class="font-mono text-slate-700" x-text="selectedUser?.phone || selectedUser?.mobile || @js(__('Not provided'))"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Designation:') }}</span>
                        <span class="text-slate-700" x-text="selectedUser?.designation || @js(__('Staff Member'))"></span>
                    </div>
                </div>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end flex-shrink-0">
                <button type="button" @click="showDetailsModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 rounded-lg transition cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 4: RESET PASSWORD --}}
    <div x-show="showPasswordModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
         @keydown.escape.window="showPasswordModal = false">
        <div @click.away="showPasswordModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-sm overflow-hidden my-6 flex flex-col animate-in fade-in zoom-in-95 duration-150">
            
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-key"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Reset Account Password') }}</h3>
                        <span class="text-[10px] text-slate-500 font-normal" x-text="passwordUser?.name"></span>
                    </div>
                </div>
                <button type="button" @click="showPasswordModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="resetPasswordForm" :action="`/admin/users/${passwordUser?.id}/reset-password`" method="POST" class="p-4 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('New Password') }} <span class="text-rose-500">*</span></label>
                    <input type="password" name="new_password" required minlength="8" placeholder="{{ __('Min 8 characters') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>
            </form>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <button type="button" @click="showPasswordModal = false" class="h-[34px] py-0 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-lg transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" form="resetPasswordForm" class="h-[34px] py-0 bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-4 rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-key text-xs"></i>
                    <span>{{ __('Set Password') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Photo Zoom Preview Modal --}}
    <div x-show="showPhotoModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4"
         @keydown.escape.window="showPhotoModal = false"
         @click="showPhotoModal = false">
        <div @click.stop
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-2.5 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[11px] flex-shrink-0">
                        <i class="fas fa-image"></i>
                    </div>
                    <h3 class="text-xs font-semibold text-slate-800 truncate" x-text="photoPreviewName"></h3>
                </div>
                <button type="button" @click="showPhotoModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer flex-shrink-0">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-3 bg-slate-100/70 flex items-center justify-center">
                <img :src="photoPreviewUrl" :alt="photoPreviewName" class="max-h-[70vh] w-auto max-w-full rounded-md object-contain border border-slate-200 bg-white shadow-xs">
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function userManager() {
        return {
            activeMenu: null,
            menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },

            showCreateModal: false,
            showEditModal: false,
            showDetailsModal: false,
            showPasswordModal: false,
            showPhotoModal: false,
            photoPreviewUrl: '',
            photoPreviewName: '',

            openPhotoPreview(url, name) {
                if (!url) return;
                this.photoPreviewUrl = url;
                this.photoPreviewName = name || '';
                this.showPhotoModal = true;
            },

            selectedUser: null,
            passwordUser: null,
            editUserForm: { id: null, name: '', email: '', phone: '', role: '', status: 'active', designation: '' },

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

            openCreateModal() {
                this.showCreateModal = true;
            },

            openEditModal(user) {
                this.editUserForm = {
                    id: user.id,
                    name: user.name,
                    email: user.email,
                    phone: user.phone || '',
                    role: user.role,
                    status: user.status || 'active',
                    designation: user.designation || ''
                };
                this.showEditModal = true;
            },

            openPasswordModal(user) {
                this.passwordUser = user;
                this.showPasswordModal = true;
            },

            async viewUserDetails(userId) {
                try {
                    const response = await fetch(`/admin/users/${userId}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await response.json();
                    if (data.success) {
                        this.selectedUser = data.user;
                        this.showDetailsModal = true;
                    }
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: @js(__('Error')),
                        text: @js(__('Failed to fetch user account details.')),
                        confirmButtonColor: '#0891b2'
                    });
                }
            },

            toggleUserStatus(user) {
                const isSuspending = user.status === 'active';
                const modalTitle = isSuspending ? @js(__('Suspend Account?')) : @js(__('Activate Account?'));
                const modalText = (isSuspending
                    ? @js(__("Are you sure you want to suspend login access for ':name'?"))
                    : @js(__("Are you sure you want to activate login access for ':name'?"))
                ).replace(':name', user.name);
                const confirmText = isSuspending ? @js(__('Yes, Suspend')) : @js(__('Yes, Activate'));

                Swal.fire({
                    title: modalTitle,
                    text: modalText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmText,
                    cancelButtonText: @js(__('Cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `/admin/users/${user.id}/toggle-status`;
                        form.innerHTML = `@csrf`;
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            },

            deleteUserAction(user) {
                Swal.fire({
                    title: @js(__('Delete User Account?')),
                    text: @js(__("Are you sure you want to permanently delete ':name' (:email)?"))
                        .replace(':name', user.name)
                        .replace(':email', user.email),
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: @js(__('Yes, Delete Account')),
                    cancelButtonText: @js(__('Cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `/admin/users/${user.id}`;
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

