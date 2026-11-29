@extends('owner.layouts.app')

@section('page-title', 'User Management & Access Control')

@push('styles')
<style>
    /* Table column alignment */
    .saas-table td.actions-col, .saas-table th.actions-col {
        width: 48px;
        text-align: center;
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="userManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- Page-specific user action; page title is provided by the global Owner header. -->
    <div class="flex justify-end items-center gap-2 flex-wrap">
        @if (auth()->user()?->owner_capabilities === null || in_array('users.create', auth()->user()->owner_capabilities ?? [], true))
            <button type="button" @click="openCreate()" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-xs transition flex items-center gap-1.5">
                <i class="fas fa-plus text-[10px]"></i>
                <span>Add User</span>
            </button>
        @endif
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Users" :value="number_format($totalUsers)" icon="fa-users" theme="blue" />
        <x-owner.kpi-card title="Platform Owners" :value="number_format($superAdmins)" icon="fa-crown" theme="purple" />
        <x-owner.kpi-card title="ISP Admins" :value="number_format($ispAdmins)" icon="fa-shield-halved" theme="cyan" />
        <x-owner.kpi-card title="Staff & Techs" :value="number_format($ispStaff)" icon="fa-user-gear" theme="emerald" />
        <x-owner.kpi-card title="Reseller Users" :value="number_format($resellers)" icon="fa-handshake" theme="amber" />
        <x-owner.kpi-card title="Active Accounts" :value="number_format($activeUsers)" icon="fa-circle-check" theme="cyan" />
    </div>

    <!-- Shared customer-style two-tier filter toolbar -->
    <x-owner.filter-toolbar action="{{ route('owner.users.index') }}" reset-url="{{ route('owner.users.index') }}" :search-value="request('search', '')" form-id="owner-users-filter" :show-more-button="false">
        <x-slot:primary>
            
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ request('search') }}" x-model="searchQuery" placeholder="Search by name, email, phone..." class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-sm text-xs pl-8 pr-7 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <button type="button" x-show="searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').requestSubmit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500"><i class="fas fa-times-circle text-[10px]"></i></button>
            </div>

            <select name="tenant_id" aria-label="Organization" class="h-[34px] w-full md:w-40 bg-slate-50 border border-slate-200 rounded-sm text-xs px-2.5 py-0 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">All Organizations</option>
                    <option value="none" {{ request('tenant_id') === 'none' ? 'selected' : '' }}>Platform Global (No Tenant)</option>
                    @foreach($tenants as $tenant)
                        <option value="{{ $tenant->id }}" {{ request('tenant_id') == $tenant->id ? 'selected' : '' }}>
                            {{ $tenant->company_name ?: $tenant->name }}
                        </option>
                    @endforeach
            </select>
            <select name="role" aria-label="Role" class="h-[34px] w-full md:w-32 bg-slate-50 border border-slate-200 rounded-sm text-xs px-2.5 py-0 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">All Roles</option>
                    @foreach($rolesList as $key => $label)
                        <option value="{{ $key }}" {{ request('role') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
            </select>
            <select name="status" aria-label="Status" class="h-[34px] w-full md:w-32 bg-slate-50 border border-slate-200 rounded-sm text-xs px-2.5 py-0 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
            <select name="per_page" aria-label="Users per page" class="h-[34px] w-full md:w-28 bg-slate-50 border border-slate-200 rounded-sm text-xs px-2 py-0 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15 / page</option>
                    <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                    <option value="30" {{ request('per_page') == 30 ? 'selected' : '' }}>30 / page</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                    <option value="250" {{ request('per_page') == 250 ? 'selected' : '' }}>250 / page</option>
                    <option value="500" {{ request('per_page') == 500 ? 'selected' : '' }}>500 / page</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Compact Table (<table class="saas-table">) -->
    <x-owner.table-shell
        :has-rows="$users->isNotEmpty()"
        empty-title="No users found"
        empty-message="No users match the current filters."
        empty-icon="fa-users"
    >
        <x-slot:head>
                    <tr>
                        <th class="w-10 text-center">#</th>
                        <th class="text-center">Name</th>
                        <th class="text-center">Organization / Tenant</th>
                        <th class="text-center">Role</th>
                        <th class="text-center no-sort">Status</th>
                        <th class="text-center">Created Date</th>
                        <th class="actions-col no-sort text-center">Actions</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach($users as $index => $u)
                        @php
                            $userJson = [
                                'id' => $u->id,
                                'name' => $u->name,
                                'email' => $u->email,
                                'phone' => $u->phone ?? '',
                                'tenant_id' => $u->tenant_id,
                                'tenant_name' => $u->tenant ? ($u->tenant->company_name ?: $u->tenant->name) : 'Platform Global',
                                'role' => $u->role,
                                'role_label' => $u->role_badge['label'] ?? ucfirst(str_replace('_', ' ', $u->role)),
                                'status' => $u->status ?? 'active',
                                'status_label' => $u->status_badge['label'] ?? ucfirst($u->status),
                                'status_class' => $u->status_badge['class'] ?? 'bg-slate-100 text-slate-700',
                                'owner_capabilities' => $u->owner_capabilities ?? [],
                                'created_at' => $u->created_at ? $u->created_at->format('d M, Y h:i A') : 'N/A',
                                'updated_at' => $u->updated_at ? $u->updated_at->format('d M, Y h:i A') : 'N/A',
                                'is_self' => $u->id === auth()->id(),
                            ];
                        @endphp
                        <tr>
                            <!-- 1. Serial -->
                            <td class="text-center font-mono text-slate-500 text-[11px]">
                                {{ $users->firstItem() + $index }}
                            </td>

                            <!-- 2. Name (Strictly single data, no concat per AGENTS.md rule) -->
                            <td class="text-left font-semibold text-slate-900">
                                {{ $u->name }}
                            </td>

                            <!-- 3. Organization / Tenant -->
                            <td class="text-left">
                                @if($u->tenant)
                                    <span class="text-slate-800 font-medium">{{ $u->tenant->company_name ?: $u->tenant->name }}</span>
                                @else
                                    <span class="text-slate-400 italic">Platform Global</span>
                                @endif
                            </td>

                            <!-- 4. Role -->
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-semibold border {{ $u->role_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    <i class="fas {{ $u->role_badge['icon'] ?? 'fa-user' }} text-[9.5px]"></i>
                                    <span>{{ $u->role_badge['label'] ?? ucfirst(str_replace('_', ' ', $u->role)) }}</span>
                                </span>
                            </td>

                            <!-- 5. Status -->
                            <td class="text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $u->status_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    <i class="fas {{ $u->status_badge['icon'] ?? 'fa-circle' }} text-[8px]"></i>
                                    <span>{{ $u->status_badge['label'] ?? ucfirst($u->status) }}</span>
                                </span>
                            </td>

                            <!-- 6. Created Date -->
                            <td class="text-center font-mono text-slate-500 text-[11px]">
                                {{ $u->created_at ? $u->created_at->format('d M, Y') : '—' }}
                            </td>

                            <!-- 7. Actions (Global 3-Dot Floating Action Menu ONLY) -->
                            <td class="actions-col text-center">
                                <button type="button" 
                                        @click="toggleMenu({{ json_encode($userJson) }}, $event)" 
                                        class="w-7 h-7 rounded-sm border border-slate-200 hover:border-slate-300 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition"
                                        title="User Actions">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
        </x-slot:body>

        <!-- Compact Pagination Footer -->
        <x-slot:pagination>
            @if($users->hasPages())
                <span class="text-[11px] text-slate-500 font-mono">
                    Showing {{ $users->firstItem() }} - {{ $users->lastItem() }} of {{ $users->total() }} users
                </span>
                <div>
                    {{ $users->links() }}
                </div>
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    <!-- 5. Floating Action Dropdown Menu (Fixed z-50 with Positioning Algorithm) -->
    <div x-show="activeMenu" 
         x-cloak
         @click.away="activeMenu = null"
         class="fixed z-50 w-52 bg-white rounded-xl border border-slate-200/90 shadow-2xl py-1 text-xs overflow-hidden animate-in fade-in zoom-in-95 duration-100"
         :style="menuPos">

        <!-- Header: User Context -->
        <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-100">
            <span class="font-bold text-slate-800 block truncate" x-text="activeMenu?.name"></span>
            <span class="text-[10px] text-slate-400 font-mono block truncate" x-text="activeMenu?.email"></span>
        </div>

        <!-- Group 1: Profile & Access -->
        <div class="py-1 border-b border-slate-100">
            <button type="button" 
                    @click="openDetails(activeMenu)" 
                    class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-blue-600 flex items-center gap-2 transition">
                <i class="fas fa-id-card w-4 text-slate-400 text-[11px]"></i>
                <span>View User Details</span>
            </button>

            @if (auth()->user()?->owner_capabilities === null || in_array('users.impersonate', auth()->user()->owner_capabilities ?? [], true))
            <template x-if="!activeMenu?.is_self">
                <form method="POST" :action="'{{ url('owner/users') }}/' + activeMenu?.id + '/impersonate'"
                   class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-indigo-600 flex items-center gap-2 transition">
                    @csrf
                    <button type="submit" class="flex items-center gap-2 w-full text-left">
                    <i class="fas fa-right-to-bracket w-4 text-indigo-500 text-[11px]"></i>
                    <span>Login As User</span>
                    </button>
                </form>
            </template>
            @endif
        </div>

        <!-- Group 2: Security & Configuration -->
        <div class="py-1">
            <!-- Reset Password Modal Trigger -->
            @if (auth()->user()?->owner_capabilities === null || in_array('users.reset-password', auth()->user()->owner_capabilities ?? [], true))
            <button type="button" 
                    @click="openResetPassword(activeMenu)" 
                    class="w-full px-3 py-1.5 text-left text-amber-700 hover:bg-amber-50 flex items-center gap-2 transition">
                <i class="fas fa-key w-4 text-amber-500 text-[11px]"></i>
                <span>Reset Password</span>
            </button>
            @endif

            <!-- Edit User Trigger -->
            @if (auth()->user()?->owner_capabilities === null || in_array('users.update', auth()->user()->owner_capabilities ?? [], true))
            <button type="button" 
                    @click="openEdit(activeMenu)" 
                    class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-blue-600 flex items-center gap-2 transition">
                <i class="fas fa-user-pen w-4 text-slate-400 text-[11px]"></i>
                <span>Edit Account</span>
            </button>
            @endif

            <!-- Toggle Active/Inactive Status -->
            @if (auth()->user()?->owner_capabilities === null || in_array('users.update', auth()->user()->owner_capabilities ?? [], true))
            <template x-if="!activeMenu?.is_self">
                <form :action="'{{ url('owner/users') }}/' + activeMenu?.id + '/toggle-status'" method="POST">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 flex items-center gap-2 transition"
                            :class="activeMenu?.status === 'active' ? 'text-amber-600 hover:text-amber-700' : 'text-emerald-600 hover:text-emerald-700'">
                        <i class="fas w-4 text-[11px]" :class="activeMenu?.status === 'active' ? 'fa-user-slash text-amber-500' : 'fa-user-check text-emerald-500'"></i>
                        <span x-text="activeMenu?.status === 'active' ? 'Disable Account' : 'Activate Account'"></span>
                    </button>
                </form>
            </template>
            @endif

            <!-- Delete User -->
            @if (auth()->user()?->owner_capabilities === null || in_array('users.delete', auth()->user()->owner_capabilities ?? [], true))
            <template x-if="!activeMenu?.is_self">
                <button type="button" 
                        @click="confirmDelete(activeMenu)" 
                        class="w-full px-3 py-1.5 text-left text-rose-600 hover:bg-rose-50 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-trash-can w-4 text-rose-500 text-[11px]"></i>
                    <span>Delete User</span>
                </button>
            </template>
            @endif
        </div>

    </div>

    <!-- 6. Production-Grade Natural Modals -->

    <!-- Modal A: Password Reset Modal -->
    <div x-show="passwordModalOpen" 
         x-cloak 
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="passwordModalOpen = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-key"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">Reset User Password</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">Directly update user credential</p>
                    </div>
                </div>
                <button type="button" @click="passwordModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form :action="'{{ url('owner/users') }}/' + selectedUser?.id + '/reset-password'" method="POST">
                @csrf
                <div class="p-4 space-y-3">
                    
                    <!-- Selected User Info Card -->
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-slate-800 block" x-text="selectedUser?.name"></span>
                            <span class="text-[10.5px] text-slate-500 font-mono block" x-text="selectedUser?.email"></span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold border" :class="selectedUser?.role_badge?.class ?? 'bg-slate-100 text-slate-700'" x-text="selectedUser?.role_label"></span>
                    </div>

                    <!-- Password Field -->
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-semibold text-slate-700">New Password</label>
                            <button type="button" @click="generatePassword()" class="text-[10.5px] text-blue-600 hover:text-blue-700 font-medium transition flex items-center gap-1">
                                <i class="fas fa-wand-magic-sparkles text-[9px]"></i>
                                <span>Generate Strong</span>
                            </button>
                        </div>
                        <div class="relative">
                            <input :type="showPass ? 'text' : 'password'" 
                                   name="password" 
                                   x-model="newPassword" 
                                   required 
                                   placeholder="Enter new password (min 6 characters)" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 pr-16 font-mono focus:bg-white focus:border-blue-500 focus:outline-none transition">
                            <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                <button type="button" @click="showPass = !showPass" class="px-1.5 py-0.5 text-slate-400 hover:text-slate-600 transition" title="Toggle visibility">
                                    <i class="fas" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                                <button type="button" @click="copyPassword()" class="px-1.5 py-0.5 text-slate-400 hover:text-blue-600 transition" title="Copy to clipboard">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <span x-show="copied" x-cloak class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1">
                            <i class="fas fa-check text-[9px]"></i> Copied password to clipboard!
                        </span>
                    </div>

                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="passwordModalOpen = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-check text-[10px]"></i>
                        <span>Save New Password</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- Modal B: Create User Modal -->
    <div x-show="createModalOpen" 
         x-cloak 
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="createModalOpen = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            <!-- Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">Add New System User</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">Provision account for ISP Admin, Staff, or Super Admin</p>
                    </div>
                </div>
                <button type="button" @click="createModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body -->
            <form action="{{ route('owner.users.store') }}" method="POST">
                @csrf
                <div class="p-4 space-y-3">
                    
                    <!-- 2 Column: Name & Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Full Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" required placeholder="e.g. SpeedNet Admin" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Email Address <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" required placeholder="e.g. admin@isp.com" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>
                    </div>

                    <!-- 2 Column: Phone & Organization -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Phone Number</label>
                            <input type="text" name="phone" placeholder="e.g. 01800000000" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Assigned Organization / Tenant</label>
                            <select name="tenant_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                <option value="">Platform Global (No Specific Tenant)</option>
                                @foreach($tenants as $tenant)
                                    <option value="{{ $tenant->id }}">{{ $tenant->company_name ?: $tenant->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 2 Column: Role & Status -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">System Role <span class="text-rose-500">*</span></label>
                            <select name="role" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                @foreach($rolesList as $key => $label)
                                    <option value="{{ $key }}" {{ $key === 'isp_admin' ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Account Status <span class="text-rose-500">*</span></label>
                            <select name="status" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-semibold text-slate-700">Initial Password <span class="text-rose-500">*</span></label>
                            <button type="button" @click="generateCreatePassword()" class="text-[10.5px] text-blue-600 hover:text-blue-700 font-medium transition flex items-center gap-1">
                                <i class="fas fa-wand-magic-sparkles text-[9px]"></i>
                                <span>Generate Password</span>
                            </button>
                        </div>
                        <div class="relative">
                            <input :type="showCreatePass ? 'text' : 'password'" 
                                   name="password" 
                                   x-model="createPassword" 
                                   required 
                                   placeholder="Set login password (min 6 chars)" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 pr-10 font-mono focus:bg-white focus:border-blue-500 focus:outline-none transition">
                            <button type="button" @click="showCreatePass = !showCreatePass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                                <i class="fas" :class="showCreatePass ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-user-plus text-[10px]"></i>
                        <span>Create User Account</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- Modal C: Edit User Modal -->
    <div x-show="editModalOpen" 
         x-cloak 
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="editModalOpen = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            <!-- Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user-pen"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">Edit User Account</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="'Updating ' + (selectedUser?.name ?? 'User')"></p>
                    </div>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body -->
            <form :action="'{{ url('owner/users') }}/' + selectedUser?.id" method="POST">
                @csrf
                @method('PUT')
                <div class="p-4 space-y-3">
                    
                    <!-- 2 Column: Name & Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Full Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" x-model="selectedUser.name" required 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Email Address <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" x-model="selectedUser.email" required 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>
                    </div>

                    <!-- 2 Column: Phone & Organization -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Phone Number</label>
                            <input type="text" name="phone" x-model="selectedUser.phone" placeholder="Optional" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Organization / Tenant</label>
                            <select name="tenant_id" x-model="selectedUser.tenant_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                <option :value="null">Platform Global (No Specific Tenant)</option>
                                @foreach($tenants as $tenant)
                                    <option value="{{ $tenant->id }}">{{ $tenant->company_name ?: $tenant->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 2 Column: Role & Status -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">System Role <span class="text-rose-500">*</span></label>
                            <select name="role" x-model="selectedUser.role" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                @foreach($rolesList as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-slate-700">Account Status <span class="text-rose-500">*</span></label>
                            <select name="status" x-model="selectedUser.status" required class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>

                    <!-- Optional Password Change -->
                    <div x-show="selectedUser?.role === 'owner' || selectedUser?.role === 'super_admin'" class="space-y-1 pt-1 border-t border-slate-100">
                        <label class="text-[11px] font-semibold text-slate-700">Owner Capabilities</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-32 overflow-y-auto p-2 rounded-lg border border-slate-200 bg-slate-50">
                            @foreach($ownerCapabilities as $capability)
                                <label class="flex items-center gap-1.5 text-[10px] text-slate-700 whitespace-nowrap">
                                    <input type="checkbox" name="owner_capabilities[]" value="{{ $capability }}" x-model="selectedUser.owner_capabilities" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <span>{{ $capability }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Optional Password Change -->
                    <div class="space-y-1 pt-1 border-t border-slate-100">
                        <label class="text-[11px] font-semibold text-slate-700">New Password <span class="text-slate-400 font-normal text-[10px]">(Leave blank to keep unchanged)</span></label>
                        <input type="password" name="password" placeholder="Enter new password to override" 
                               class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                    </div>

                </div>

                <!-- Footer -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="editModalOpen = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-check text-[10px]"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- Modal D: View User Details Modal -->
    <div x-show="detailsModalOpen" 
         x-cloak 
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="detailsModalOpen = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            <!-- Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">User Profile Telemetry</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">Full identity and affiliation breakdown</p>
                    </div>
                </div>
                <button type="button" @click="detailsModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Body Details Grid -->
            <div class="p-4 space-y-3">
                
                <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                        <span x-text="selectedUser?.name ? selectedUser.name.charAt(0).toUpperCase() : 'U'"></span>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="text-xs font-bold text-slate-900 truncate" x-text="selectedUser?.name"></h4>
                        <span class="text-[11px] font-mono text-slate-500 block truncate" x-text="selectedUser?.email"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Organization</span>
                        <span class="text-xs font-semibold text-slate-800 block truncate" x-text="selectedUser?.tenant_name"></span>
                    </div>

                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Role</span>
                        <span class="text-xs font-semibold text-slate-800 block truncate" x-text="selectedUser?.role_label"></span>
                    </div>

                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Phone</span>
                        <span class="text-xs font-mono text-slate-800 block truncate" x-text="selectedUser?.phone || 'Not provided'"></span>
                    </div>

                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Account Status</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="selectedUser?.status_class">
                            <span x-text="selectedUser?.status_label"></span>
                        </span>
                    </div>

                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Created At</span>
                        <span class="text-[11px] font-mono text-slate-700 block" x-text="selectedUser?.created_at"></span>
                    </div>

                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-0.5">
                        <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Last Updated</span>
                        <span class="text-[11px] font-mono text-slate-700 block" x-text="selectedUser?.updated_at"></span>
                    </div>
                </div>

            </div>

            <!-- Footer Quick Actions -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="detailsModalOpen = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition">
                    Close
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="detailsModalOpen = false; openResetPassword(selectedUser);" class="bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-3.5 py-1.5 rounded-lg shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-key text-[10px]"></i>
                        <span>Reset Password</span>
                    </button>
                </div>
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
            menuPos: {},
            
            // Password Reset Modal State
            passwordModalOpen: false,
            newPassword: '',
            showPass: true,
            copied: false,

            // Create Modal State
            createModalOpen: false,
            createPassword: '',
            showCreatePass: false,

            // Edit Modal State
            editModalOpen: false,

            // Details Modal State
            detailsModalOpen: false,

            // Currently Selected User
            selectedUser: null,

            // 3-Dot Floating Action Menu Positioning Algorithm (Strictly per AGENTS.md rule 2.E)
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

            // Open Password Reset Modal
            openResetPassword(user) {
                this.activeMenu = null;
                this.selectedUser = user;
                this.newPassword = this.generateRandomPassword();
                this.showPass = true;
                this.copied = false;
                this.passwordModalOpen = true;
            },

            generatePassword() {
                this.newPassword = this.generateRandomPassword();
                this.copied = false;
            },

            generateRandomPassword() {
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
                let pass = '';
                for (let i = 0; i < 10; i++) {
                    pass += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                return pass;
            },

            copyPassword() {
                if (navigator.clipboard && this.newPassword) {
                    navigator.clipboard.writeText(this.newPassword);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 3000);
                }
            },

            // Open Create User Modal
            openCreate() {
                this.createPassword = this.generateRandomPassword();
                this.showCreatePass = false;
                this.createModalOpen = true;
            },

            generateCreatePassword() {
                this.createPassword = this.generateRandomPassword();
                this.showCreatePass = true;
            },

            // Open Edit User Modal
            openEdit(user) {
                this.activeMenu = null;
                this.selectedUser = JSON.parse(JSON.stringify(user));
                this.editModalOpen = true;
            },

            // Open Details Modal
            openDetails(user) {
                this.activeMenu = null;
                this.selectedUser = user;
                this.detailsModalOpen = true;
            },

            // SweetAlert2 Delete Confirmation
            confirmDelete(user) {
                this.activeMenu = null;
                if (!user || user.is_self) return;

                Swal.fire({
                    title: 'Delete User Account?',
                    html: `Are you sure you want to permanently delete <strong>${user.name}</strong> (<span class="font-mono text-slate-500">${user.email}</span>)?<br><span class="text-[11px] text-rose-500 mt-1 block">This action is permanent and cannot be undone.</span>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-trash-can mr-1"></i> Yes, Delete User',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    focusCancel: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `{{ url('owner/users') }}/${user.id}`;
                        
                        const csrf = document.createElement('input');
                        csrf.type = 'hidden';
                        csrf.name = '_token';
                        csrf.value = '{{ csrf_token() }}';
                        form.appendChild(csrf);

                        const method = document.createElement('input');
                        method.type = 'hidden';
                        method.name = '_method';
                        method.value = 'DELETE';
                        form.appendChild(method);

                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            }
        };
    }
</script>
@endpush
