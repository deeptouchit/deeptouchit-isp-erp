@extends('owner.layouts.app')

@section('page-title', 'User Management & Access Control')

@push('styles')
<style>
    .saas-table td.actions-col, .saas-table th.actions-col {
        width: 48px;
        text-align: center;
    }
</style>
@endpush

@section('content')
@php
    $canCreate = auth()->user()?->owner_capabilities === null || in_array('users.create', auth()->user()->owner_capabilities ?? [], true);
    $canUpdate = auth()->user()?->owner_capabilities === null || in_array('users.update', auth()->user()->owner_capabilities ?? [], true);
    $canDelete = auth()->user()?->owner_capabilities === null || in_array('users.delete', auth()->user()->owner_capabilities ?? [], true);
    $canResetPass = auth()->user()?->owner_capabilities === null || in_array('users.reset-password', auth()->user()->owner_capabilities ?? [], true);
    $canImpersonate = auth()->user()?->owner_capabilities === null || in_array('users.impersonate', auth()->user()->owner_capabilities ?? [], true);
    $modalType = session('user_modal');
    $modalUserId = session('user_modal_id');
@endphp

<div class="space-y-3"
     x-data="userManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="closeAllModals()">

    {{-- Compact Header Card --}}
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users-gear text-sm"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 truncate">User Management &amp; Access Control</h1>
        </div>
        @if($canCreate)
            <div class="grid grid-cols-1 sm:flex sm:items-center gap-2">
                <button type="button" @click="openCreate()" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>Add User</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Global KPI Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Users" :value="number_format($totalUsers)" icon="fa-users" theme="blue" />
        <x-owner.kpi-card title="Platform Owners" :value="number_format($superAdmins)" icon="fa-crown" theme="purple" />
        <x-owner.kpi-card title="ISP Admins" :value="number_format($ispAdmins)" icon="fa-shield-halved" theme="cyan" />
        <x-owner.kpi-card title="Staff & Techs" :value="number_format($ispStaff)" icon="fa-user-gear" theme="emerald" />
        <x-owner.kpi-card title="Reseller Users" :value="number_format($resellers)" icon="fa-handshake" theme="amber" />
        <x-owner.kpi-card title="Active Accounts" :value="number_format($activeUsers)" icon="fa-circle-check" theme="cyan" />
    </div>

    {{-- Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.users.index') }}"
        reset-url="{{ route('owner.users.index') }}"
        :search-value="request('search', '')"
        form-id="owner-users-filter"
        :show-more-button="false"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ request('search') }}" x-model="searchQuery" placeholder="Search by name, email, phone..." class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs pl-8 pr-7 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <button type="button" x-show="searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').requestSubmit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times-circle text-[10px]"></i></button>
            </div>
            <select name="tenant_id" aria-label="Organization" class="h-[34px] w-full md:w-44 bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">All Organizations</option>
                <option value="none" @selected(request('tenant_id') === 'none')>Platform Global (No Tenant)</option>
                @foreach($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((string) request('tenant_id') === (string) $tenant->id)>
                        {{ $tenant->company_name ?: $tenant->name }}
                    </option>
                @endforeach
            </select>
            <select name="role" aria-label="Role" class="h-[34px] w-full md:w-40 bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">All Roles</option>
                @foreach($rolesList as $key => $label)
                    <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Status" class="h-[34px] w-full md:w-32 bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
            </select>
            <select name="per_page" aria-label="Users per page" class="h-[34px] w-full md:w-28 bg-slate-50 border border-slate-200 rounded-md text-xs px-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Master Compact Table --}}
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
                <th class="actions-col no-sort text-center">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($users as $index => $u)
                @php
                    $isFullOwner = $u->isOwner() && $u->owner_capabilities === null;
                    $userJson = [
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'phone' => $u->phone ?? '',
                        'tenant_id' => $u->tenant_id !== null ? (string) $u->tenant_id : 'owner',
                        'tenant_name' => $u->tenant ? ($u->tenant->company_name ?: $u->tenant->name) : 'Platform Global',
                        'reseller_id' => $u->reseller_id !== null ? (string) $u->reseller_id : '',
                        'reseller_name' => $u->reseller ? ($u->reseller->name . ($u->reseller->code ? ' (' . $u->reseller->code . ')' : '')) : '',
                        'role' => $u->role,
                        'role_label' => $u->role_badge['label'] ?? ucfirst(str_replace('_', ' ', $u->role)),
                        'role_badge_class' => $u->role_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200',
                        'role_badge_icon' => $u->role_badge['icon'] ?? 'fa-user',
                        'status' => $u->status ?? 'active',
                        'status_label' => $u->status_badge['label'] ?? ucfirst($u->status),
                        'status_class' => $u->status_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200',
                        'owner_capability_mode' => $isFullOwner ? 'full' : 'custom',
                        'owner_capabilities' => is_array($u->owner_capabilities) ? array_values($u->owner_capabilities) : [],
                        'created_at' => $u->created_at ? $u->created_at->format('d M, Y h:i A') : 'N/A',
                        'updated_at' => $u->updated_at ? $u->updated_at->format('d M, Y h:i A') : 'N/A',
                        'is_self' => $u->id === auth()->id(),
                    ];
                @endphp
                <tr>
                    <td class="text-center font-mono text-slate-500 text-[11px] whitespace-nowrap">{{ $users->firstItem() + $index }}</td>
                    <td class="text-left font-semibold text-slate-900 whitespace-nowrap">{{ $u->name }}</td>
                    <td class="text-left whitespace-nowrap">
                        @if($u->tenant)
                            <span class="text-slate-800 font-medium">{{ $u->tenant->company_name ?: $u->tenant->name }}</span>
                        @else
                            <span class="text-slate-400 italic">Platform Global</span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-semibold border {{ $u->role_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                            <i class="fas {{ $u->role_badge['icon'] ?? 'fa-user' }} text-[9.5px]"></i>
                            <span>{{ $u->role_badge['label'] ?? ucfirst(str_replace('_', ' ', $u->role)) }}</span>
                        </span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $u->status_badge['class'] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                            <i class="fas {{ $u->status_badge['icon'] ?? 'fa-circle' }} text-[8px]"></i>
                            <span>{{ $u->status_badge['label'] ?? ucfirst($u->status) }}</span>
                        </span>
                    </td>
                    <td class="text-center font-mono text-slate-500 text-[11px] whitespace-nowrap">{{ $u->created_at ? $u->created_at->format('d M, Y') : '—' }}</td>
                    <td class="actions-col text-center whitespace-nowrap">
                        <button type="button"
                                data-user-id="{{ $u->id }}"
                                data-user='@json($userJson)'
                                @click="toggleMenu({{ \Illuminate\Support\Js::from($userJson) }}, $event)"
                                class="w-7 h-7 rounded-md border border-slate-200 hover:border-slate-300 hover:bg-slate-100 text-slate-600 inline-flex items-center justify-center transition cursor-pointer"
                                aria-label="User Actions">
                            <i class="fas fa-ellipsis-v text-[10px]"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($users->hasPages())
                {{ $users->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Global Floating 3-Dot Action Menu --}}
    <div x-show="activeMenu"
         x-cloak
         @click.away="activeMenu = null"
         class="fixed z-50 w-52 bg-white rounded-md border border-slate-200 shadow-xl py-1 text-xs overflow-hidden"
         :style="menuPos">
        <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-100">
            <span class="font-bold text-slate-800 block truncate" x-text="activeMenu?.name"></span>
            <span class="text-[10px] text-slate-400 font-mono block truncate" x-text="activeMenu?.email"></span>
        </div>

        <div class="py-1 border-b border-slate-100">
            <button type="button" @click="openDetails(activeMenu)" class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-cyan-600 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-id-card w-4 text-slate-400 text-[11px]"></i>
                <span>View Details</span>
            </button>

            @if($canImpersonate)
                <template x-if="activeMenu && !activeMenu.is_self && activeMenu.status === 'active'">
                    <form method="POST" :action="'{{ url('owner/users') }}/' + activeMenu.id + '/impersonate'" @submit="$el.querySelector('button').disabled = true">
                        @csrf
                        <button type="submit" class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-indigo-600 flex items-center gap-2 transition cursor-pointer disabled:opacity-50">
                            <i class="fas fa-right-to-bracket w-4 text-indigo-500 text-[11px]"></i>
                            <span>Login As User</span>
                        </button>
                    </form>
                </template>
            @endif
        </div>

        <div class="py-1">
            @if($canResetPass)
                <button type="button" @click="openResetPassword(activeMenu)" class="w-full px-3 py-1.5 text-left text-amber-700 hover:bg-amber-50 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-key w-4 text-amber-500 text-[11px]"></i>
                    <span>Reset Password</span>
                </button>
            @endif

            @if($canUpdate)
                <button type="button" @click="openEdit(activeMenu)" class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 hover:text-cyan-600 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-user-pen w-4 text-slate-400 text-[11px]"></i>
                    <span>Edit Account</span>
                </button>

                <template x-if="activeMenu && !activeMenu.is_self">
                    <form :action="'{{ url('owner/users') }}/' + activeMenu.id + '/toggle-status'" method="POST" @submit="$el.querySelector('button').disabled = true">
                        @csrf
                        <button type="submit" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 flex items-center gap-2 transition cursor-pointer disabled:opacity-50"
                                :class="activeMenu.status === 'active' ? 'text-amber-600 hover:text-amber-700' : 'text-emerald-600 hover:text-emerald-700'">
                            <i class="fas w-4 text-[11px]" :class="activeMenu.status === 'active' ? 'fa-user-slash text-amber-500' : 'fa-user-check text-emerald-500'"></i>
                            <span x-text="activeMenu.status === 'active' ? 'Disable Account' : 'Activate Account'"></span>
                        </button>
                    </form>
                </template>
            @endif

            @if($canDelete)
                <template x-if="activeMenu && !activeMenu.is_self">
                    <button type="button" @click="confirmDelete(activeMenu)" class="w-full px-3 py-1.5 text-left text-rose-600 hover:bg-rose-50 flex items-center gap-2 transition cursor-pointer">
                        <i class="fas fa-trash-can w-4 text-rose-500 text-[11px]"></i>
                        <span>Delete User</span>
                    </button>
                </template>
            @endif
        </div>
    </div>

    {{-- Modal A: Reset Password Modal --}}
    <div x-show="passwordModalOpen" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="passwordModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center text-xs"><i class="fas fa-key"></i></span>
                    <h3 class="text-xs font-bold text-slate-800">Reset User Password</h3>
                </div>
                <button type="button" @click="passwordModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer"><i class="fas fa-times text-xs"></i></button>
            </div>

            <template x-if="selectedUser">
                <form :action="'{{ url('owner/users') }}/' + selectedUser.id + '/reset-password'" method="POST" novalidate @submit="submitting = true">
                    @csrf
                    <div class="p-4 space-y-3">
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-slate-800 block truncate" x-text="selectedUser.name"></span>
                                <span class="text-[11px] text-slate-500 font-mono block truncate" x-text="selectedUser.email"></span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border whitespace-nowrap" :class="selectedUser.role_badge_class" x-text="selectedUser.role_label"></span>
                        </div>

                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label for="reset_password_input" class="text-[11px] font-semibold text-slate-700">New Password <span class="text-rose-500">*</span></label>
                                <button type="button" @click="newPassword = generateRandomPassword(); showPass = true; copied = false" class="text-[10.5px] text-cyan-600 hover:text-cyan-700 font-semibold flex items-center gap-1 cursor-pointer">
                                    <i class="fas fa-wand-magic-sparkles text-[9px]"></i>
                                    <span>Generate Strong</span>
                                </button>
                            </div>
                            <div class="relative">
                                <input id="reset_password_input" :type="showPass ? 'text' : 'password'" name="password" x-model="newPassword"
                                       placeholder="Min 8 characters"
                                       class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'reset_password' && $errors->has('password')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 pr-16 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                    <button type="button" @click="showPass = !showPass" class="px-1.5 py-0.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="Toggle visibility"><i class="fas" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i></button>
                                    <button type="button" @click="copyText(newPassword, 'reset')" class="px-1.5 py-0.5 text-slate-400 hover:text-cyan-600 cursor-pointer" title="Copy password"><i class="fas fa-copy"></i></button>
                                </div>
                            </div>
                            @if($modalType === 'reset_password')
                                @error('password') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            @endif
                            <span x-show="copiedField === 'reset'" x-cloak class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1"><i class="fas fa-check text-[9px]"></i> Copied to clipboard!</span>
                        </div>
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="passwordModalOpen = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs px-3.5 rounded-md transition cursor-pointer">Cancel</button>
                        <button type="submit" :disabled="submitting" class="h-[34px] bg-amber-600 hover:bg-amber-700 disabled:opacity-60 text-white font-semibold text-xs px-4 rounded-md transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-check text-[10px]"></i>
                            <span>Save New Password</span>
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Modal B: Create User Modal --}}
    <div x-show="createModalOpen" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto">
        <div @click.away="createModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-4">
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs"><i class="fas fa-user-plus"></i></span>
                    <h3 class="text-xs font-bold text-slate-800">Add New System User</h3>
                </div>
                <button type="button" @click="createModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer"><i class="fas fa-times text-xs"></i></button>
            </div>

            <form action="{{ route('owner.users.store') }}" method="POST" novalidate id="create-user-form" @submit="submitting = true">
                @csrf
                <div class="p-4 space-y-3 max-h-[75vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="create_name" class="text-[11px] font-semibold text-slate-700">Full Name <span class="text-rose-500">*</span></label>
                            <input id="create_name" type="text" name="name" value="{{ $modalType === 'create' ? old('name') : '' }}" placeholder="Enter full name"
                                   class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('name')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            @if($modalType === 'create') @error('name') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_email" class="text-[11px] font-semibold text-slate-700">Email Address <span class="text-rose-500">*</span></label>
                            <input id="create_email" type="email" name="email" value="{{ $modalType === 'create' ? old('email') : '' }}" placeholder="name@example.com"
                                   class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('email')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            @if($modalType === 'create') @error('email') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="create_role" class="text-[11px] font-semibold text-slate-700">System Role <span class="text-rose-500">*</span></label>
                            <select id="create_role" name="role" x-model="createForm.role"
                                    class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('role')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="">-- Select Role --</option>
                                @foreach($rolesList as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($modalType === 'create') @error('role') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_status" class="text-[11px] font-semibold text-slate-700">Account Status <span class="text-rose-500">*</span></label>
                            <select id="create_status" name="status" x-model="createForm.status"
                                    class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('status')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="">-- Select Status --</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                            @if($modalType === 'create') @error('status') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="create_phone" class="text-[11px] font-semibold text-slate-700">Phone Number <span class="text-rose-500">*</span></label>
                            <input id="create_phone" type="text" name="phone" value="{{ $modalType === 'create' ? old('phone') : '' }}" placeholder="01XXXXXXXXX"
                                   class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('phone')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            @if($modalType === 'create') @error('phone') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="space-y-1">
                            <label for="create_tenant" class="text-[11px] font-semibold text-slate-700">
                                Organization / Tenant <span class="text-rose-500">*</span>
                            </label>
                            <select id="create_tenant" name="tenant_id" x-model="createForm.tenant_id" @change="createForm.reseller_id = ''"
                                    class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('tenant_id')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="">-- Select Organization --</option>
                                <option value="owner">Owner Panel (Platform)</option>
                                @foreach($tenants as $tenant)
                                    <option value="{{ $tenant->id }}">{{ $tenant->company_name ?: $tenant->name }}</option>
                                @endforeach
                            </select>
                            @if($modalType === 'create') @error('tenant_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>
                    </div>

                    {{-- Conditional Reseller Selector --}}
                    <div x-show="isResellerRole(createForm.role)" x-cloak class="space-y-1">
                        <label for="create_reseller" class="text-[11px] font-semibold text-slate-700">Sub-ISP / Reseller <span class="text-rose-500">*</span></label>
                        <select id="create_reseller" name="reseller_id" x-model="createForm.reseller_id"
                                class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('reseller_id')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">-- Select Reseller --</option>
                            <template x-for="r in filteredResellers(createForm.tenant_id)" :key="r.id">
                                <option :value="String(r.id)" x-text="r.name + (r.code ? ' (' + r.code + ')' : '')"></option>
                            </template>
                        </select>
                        @if($modalType === 'create') @error('reseller_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                    </div>

                    {{-- Conditional Owner Capabilities --}}
                    <div x-show="isOwnerRole(createForm.role)" x-cloak class="space-y-2 pt-2 border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-[11px] font-bold text-slate-700">Owner Capabilities <span class="text-rose-500">*</span></label>
                            <div class="flex items-center gap-3 text-[11px]">
                                @if($actorIsFullOwner)
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="owner_capability_mode" value="full" x-model="createForm.owner_capability_mode" class="text-cyan-600">
                                        <span class="font-semibold text-slate-700">Full Access</span>
                                    </label>
                                @endif
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="radio" name="owner_capability_mode" value="custom" x-model="createForm.owner_capability_mode" class="text-cyan-600">
                                    <span class="font-semibold text-slate-700">Custom</span>
                                </label>
                            </div>
                        </div>
                        <div x-show="createForm.owner_capability_mode === 'custom'" class="space-y-1.5">
                            <div class="flex items-center justify-end gap-2 text-[10.5px]">
                                <button type="button" @click="createForm.owner_capabilities = [...allCapabilities]" class="text-cyan-600 hover:underline font-semibold cursor-pointer">Select All</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" @click="createForm.owner_capabilities = []" class="text-slate-500 hover:underline font-semibold cursor-pointer">Clear All</button>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-2 rounded-md border border-slate-200 bg-slate-50">
                                @foreach($ownerCapabilities as $capability)
                                    <label class="flex items-center gap-1.5 text-[10.5px] text-slate-700 truncate" title="{{ $capability }}">
                                        <input type="checkbox" name="owner_capabilities[]" value="{{ $capability }}" x-model="createForm.owner_capabilities" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 flex-shrink-0">
                                        <span class="truncate">{{ $capability }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @if($modalType === 'create')
                            @error('owner_capability_mode') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            @error('owner_capabilities') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <div class="space-y-1 pt-1">
                        <div class="flex items-center justify-between">
                            <label for="create_password" class="text-[11px] font-semibold text-slate-700">Initial Password <span class="text-rose-500">*</span></label>
                            <button type="button" @click="createPassword = generateRandomPassword(); showCreatePass = true; copiedField = ''" class="text-[10.5px] text-cyan-600 hover:text-cyan-700 font-semibold flex items-center gap-1 cursor-pointer">
                                <i class="fas fa-wand-magic-sparkles text-[9px]"></i>
                                <span>Generate Strong</span>
                            </button>
                        </div>
                        <div class="relative">
                            <input id="create_password" :type="showCreatePass ? 'text' : 'password'" name="password" x-model="createPassword" placeholder="Min 8 characters"
                                   class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'create' && $errors->has('password')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 pr-16 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                <button type="button" @click="showCreatePass = !showCreatePass" class="px-1.5 py-0.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="Toggle visibility"><i class="fas" :class="showCreatePass ? 'fa-eye-slash' : 'fa-eye'"></i></button>
                                <button type="button" @click="copyText(createPassword, 'create')" class="px-1.5 py-0.5 text-slate-400 hover:text-cyan-600 cursor-pointer" title="Copy password"><i class="fas fa-copy"></i></button>
                            </div>
                        </div>
                        @if($modalType === 'create') @error('password') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        <span x-show="copiedField === 'create'" x-cloak class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1"><i class="fas fa-check text-[9px]"></i> Copied to clipboard!</span>
                    </div>
                </div>

                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs px-3.5 rounded-md transition cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="submitting" class="h-[34px] bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs px-4 rounded-md transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-user-plus text-[10px]"></i>
                        <span>Create User</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal C: Edit User Modal --}}
    <div x-show="editModalOpen" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50 overflow-y-auto">
        <div @click.away="editModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-4">
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-user-pen"></i></span>
                    <h3 class="text-xs font-bold text-slate-800 truncate" x-text="'Edit User — ' + (selectedUser?.name ?? '')"></h3>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer"><i class="fas fa-times text-xs"></i></button>
            </div>

            <template x-if="selectedUser">
                <form :action="'{{ url('owner/users') }}/' + selectedUser.id" method="POST" novalidate id="edit-user-form" @submit="submitting = true">
                    @csrf
                    @method('PUT')
                    <div class="p-4 space-y-3 max-h-[75vh] overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="edit_name" class="text-[11px] font-semibold text-slate-700">Full Name <span class="text-rose-500">*</span></label>
                                <input id="edit_name" type="text" name="name" x-model="selectedUser.name"
                                       class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('name')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                @if($modalType === 'edit') @error('name') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_email" class="text-[11px] font-semibold text-slate-700">Email Address <span class="text-rose-500">*</span></label>
                                <input id="edit_email" type="email" name="email" x-model="selectedUser.email"
                                       class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('email')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                @if($modalType === 'edit') @error('email') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="edit_role" class="text-[11px] font-semibold text-slate-700">System Role <span class="text-rose-500">*</span></label>
                                <select id="edit_role" name="role" x-model="selectedUser.role" :disabled="selectedUser.is_self"
                                        class="w-full h-[34px] bg-slate-50 disabled:bg-slate-100 disabled:text-slate-500 border {{ ($modalType === 'edit' && $errors->has('role')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                    <option value="">-- Select Role --</option>
                                    @foreach($rolesList as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span x-show="selectedUser.is_self" class="text-[10px] text-slate-400">Own role cannot be changed here.</span>
                                @if($modalType === 'edit') @error('role') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_status" class="text-[11px] font-semibold text-slate-700">Account Status <span class="text-rose-500">*</span></label>
                                <select id="edit_status" name="status" x-model="selectedUser.status" :disabled="selectedUser.is_self"
                                        class="w-full h-[34px] bg-slate-50 disabled:bg-slate-100 disabled:text-slate-500 border {{ ($modalType === 'edit' && $errors->has('status')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                    <option value="">-- Select Status --</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                                <span x-show="selectedUser.is_self" class="text-[10px] text-slate-400">Own status cannot be disabled.</span>
                                @if($modalType === 'edit') @error('status') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="edit_phone" class="text-[11px] font-semibold text-slate-700">Phone Number <span class="text-rose-500">*</span></label>
                                <input id="edit_phone" type="text" name="phone" x-model="selectedUser.phone" placeholder="01XXXXXXXXX"
                                       class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('phone')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                @if($modalType === 'edit') @error('phone') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>

                            <div class="space-y-1">
                                <label for="edit_tenant" class="text-[11px] font-semibold text-slate-700">
                                    Organization / Tenant <span class="text-rose-500">*</span>
                                </label>
                                <select id="edit_tenant" name="tenant_id" x-model="selectedUser.tenant_id" @change="selectedUser.reseller_id = ''"
                                        class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('tenant_id')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                    <option value="">-- Select Organization --</option>
                                    <option value="owner">Owner Panel (Platform)</option>
                                    @foreach($tenants as $tenant)
                                        <option value="{{ $tenant->id }}">{{ $tenant->company_name ?: $tenant->name }}</option>
                                    @endforeach
                                </select>
                                @if($modalType === 'edit') @error('tenant_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            </div>
                        </div>

                        <div x-show="isResellerRole(selectedUser.role)" x-cloak class="space-y-1">
                            <label for="edit_reseller" class="text-[11px] font-semibold text-slate-700">Sub-ISP / Reseller <span class="text-rose-500">*</span></label>
                            <select id="edit_reseller" name="reseller_id" x-model="selectedUser.reseller_id"
                                    class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('reseller_id')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="">-- Select Reseller --</option>
                                <template x-for="r in filteredResellers(selectedUser.tenant_id)" :key="r.id">
                                    <option :value="String(r.id)" x-text="r.name + (r.code ? ' (' + r.code + ')' : '')"></option>
                                </template>
                            </select>
                            @if($modalType === 'edit') @error('reseller_id') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                        </div>

                        {{-- Owner Capabilities with Full/Custom mode --}}
                        <div x-show="isOwnerRole(selectedUser.role)" x-cloak class="space-y-2 pt-2 border-t border-slate-200">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-[11px] font-bold text-slate-700">Owner Capabilities</label>
                                <div class="flex items-center gap-3 text-[11px]">
                                    @if($actorIsFullOwner)
                                        <label class="inline-flex items-center gap-1 cursor-pointer">
                                            <input type="radio" name="owner_capability_mode" value="full" x-model="selectedUser.owner_capability_mode" class="text-cyan-600">
                                            <span class="font-semibold text-slate-700">Full Access (Unrestricted)</span>
                                        </label>
                                    @endif
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="radio" name="owner_capability_mode" value="custom" x-model="selectedUser.owner_capability_mode" class="text-cyan-600">
                                        <span class="font-semibold text-slate-700">Custom</span>
                                    </label>
                                </div>
                            </div>
                            <div x-show="selectedUser.owner_capability_mode === 'full'" class="p-2 rounded-md bg-purple-50 border border-purple-200 text-[11px] text-purple-800">
                                <i class="fas fa-shield-halved mr-1"></i> Full unrestricted Platform Owner access is enabled.
                            </div>
                            <div x-show="selectedUser.owner_capability_mode === 'custom'" class="space-y-1.5">
                                <div class="flex items-center justify-end gap-2 text-[10.5px]">
                                    <button type="button" @click="selectedUser.owner_capabilities = [...allCapabilities]" class="text-cyan-600 hover:underline font-semibold cursor-pointer">Select All</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" @click="selectedUser.owner_capabilities = []" class="text-slate-500 hover:underline font-semibold cursor-pointer">Clear All</button>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-2 rounded-md border border-slate-200 bg-slate-50">
                                    @foreach($ownerCapabilities as $capability)
                                        <label class="flex items-center gap-1.5 text-[10.5px] text-slate-700 truncate" title="{{ $capability }}">
                                            <input type="checkbox" name="owner_capabilities[]" value="{{ $capability }}" x-model="selectedUser.owner_capabilities" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 flex-shrink-0">
                                            <span class="truncate">{{ $capability }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            @if($modalType === 'edit')
                                @error('owner_capability_mode') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                @error('owner_capabilities') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            @endif
                        </div>

                        <div class="space-y-1 pt-2 border-t border-slate-200">
                            <div class="flex items-center justify-between">
                                <label for="edit_password" class="text-[11px] font-semibold text-slate-700">New Password <span class="text-slate-400 font-normal text-[10px]">(Leave blank to keep unchanged)</span></label>
                                <button type="button" @click="editPassword = generateRandomPassword(); showEditPass = true; copiedField = ''" class="text-[10.5px] text-cyan-600 hover:text-cyan-700 font-semibold flex items-center gap-1 cursor-pointer">
                                    <i class="fas fa-wand-magic-sparkles text-[9px]"></i>
                                    <span>Generate</span>
                                </button>
                            </div>
                            <div class="relative">
                                <input id="edit_password" :type="showEditPass ? 'text' : 'password'" name="password" x-model="editPassword" placeholder="Optional (min 8 chars)"
                                       class="w-full h-[34px] bg-slate-50 border {{ ($modalType === 'edit' && $errors->has('password')) ? 'border-rose-500' : 'border-slate-300' }} rounded-md text-xs px-3 pr-16 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                    <button type="button" @click="showEditPass = !showEditPass" class="px-1.5 py-0.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="Toggle visibility"><i class="fas" :class="showEditPass ? 'fa-eye-slash' : 'fa-eye'"></i></button>
                                    <button type="button" @click="copyText(editPassword, 'edit')" class="px-1.5 py-0.5 text-slate-400 hover:text-cyan-600 cursor-pointer" title="Copy password"><i class="fas fa-copy"></i></button>
                                </div>
                            </div>
                            @if($modalType === 'edit') @error('password') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror @endif
                            <span x-show="copiedField === 'edit'" x-cloak class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1"><i class="fas fa-check text-[9px]"></i> Copied to clipboard!</span>
                        </div>
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs px-3.5 rounded-md transition cursor-pointer">Cancel</button>
                        <button type="submit" :disabled="submitting" class="h-[34px] bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-semibold text-xs px-4 rounded-md transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-check text-[10px]"></i>
                            <span>Save Changes</span>
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Modal D: View User Details Modal --}}
    <div x-show="detailsModalOpen" x-cloak class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div @click.away="detailsModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-xs"><i class="fas fa-id-card"></i></span>
                    <h3 class="text-xs font-bold text-slate-800">User Details</h3>
                </div>
                <button type="button" @click="detailsModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer"><i class="fas fa-times text-xs"></i></button>
            </div>

            <template x-if="selectedUser">
                <div>
                    <div class="p-4 space-y-3">
                        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-md border border-slate-200">
                            <div class="w-10 h-10 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                <span x-text="selectedUser.name ? selectedUser.name.charAt(0).toUpperCase() : 'U'"></span>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 truncate" x-text="selectedUser.name"></h4>
                                <span class="text-[11px] font-mono text-slate-500 block truncate" x-text="selectedUser.email"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Organization</span>
                                <span class="text-xs font-semibold text-slate-800 block truncate" x-text="selectedUser.tenant_name"></span>
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Role</span>
                                <span class="text-xs font-semibold text-slate-800 block truncate" x-text="selectedUser.role_label"></span>
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Phone</span>
                                <span class="text-xs font-mono text-slate-800 block truncate" x-text="selectedUser.phone || 'Not provided'"></span>
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Status</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="selectedUser.status_class" x-text="selectedUser.status_label"></span>
                            </div>
                            <div x-show="selectedUser.reseller_name" class="col-span-2 p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Reseller Partner</span>
                                <span class="text-xs font-semibold text-indigo-700 block truncate" x-text="selectedUser.reseller_name"></span>
                            </div>
                            <div x-show="isOwnerRole(selectedUser.role)" class="col-span-2 p-2.5 bg-purple-50/70 rounded-md border border-purple-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-purple-600 uppercase tracking-wider block">Owner Access Mode</span>
                                <span class="text-xs font-semibold text-purple-900 block" x-text="selectedUser.owner_capability_mode === 'full' ? 'Full Access (Unrestricted)' : (selectedUser.owner_capabilities.length + ' Custom Capabilities')"></span>
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Created At</span>
                                <span class="text-[11px] font-mono text-slate-700 block" x-text="selectedUser.created_at"></span>
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-0.5">
                                <span class="text-[9.5px] font-medium text-slate-400 uppercase tracking-wider block">Last Updated</span>
                                <span class="text-[11px] font-mono text-slate-700 block" x-text="selectedUser.updated_at"></span>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
                        <button type="button" @click="detailsModalOpen = false" class="h-[34px] border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs px-3.5 rounded-md transition cursor-pointer">Close</button>
                        <div class="flex items-center gap-2">
                            @if($canUpdate)
                                <button type="button" @click="detailsModalOpen = false; openEdit(selectedUser);" class="h-[34px] bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs px-3.5 rounded-md transition flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-user-pen text-[10px]"></i>
                                    <span>Edit</span>
                                </button>
                            @endif
                            @if($canResetPass)
                                <button type="button" @click="detailsModalOpen = false; openResetPassword(selectedUser);" class="h-[34px] bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs px-3.5 rounded-md transition flex items-center gap-1.5 cursor-pointer">
                                    <i class="fas fa-key text-[10px]"></i>
                                    <span>Reset Password</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function userManager() {
    const allResellers = @json($resellersList);
    const allCapabilities = @json(array_values($ownerCapabilities));

    return {
        activeMenu: null,
        menuPos: {},
        submitting: false,
        allCapabilities,
        allResellers,

        passwordModalOpen: false,
        newPassword: '',
        showPass: true,

        createModalOpen: false,
        createPassword: '',
        showCreatePass: true,
        createForm: {
            role: '{{ $modalType === "create" ? old("role", "") : "" }}',
            status: '{{ $modalType === "create" ? old("status", "") : "" }}',
            tenant_id: '{{ $modalType === "create" ? old("tenant_id", "") : "" }}',
            reseller_id: '{{ $modalType === "create" ? old("reseller_id", "") : "" }}',
            owner_capability_mode: '{{ $modalType === "create" ? old("owner_capability_mode", $actorIsFullOwner ? "full" : "custom") : ($actorIsFullOwner ? "full" : "custom") }}',
            owner_capabilities: @json($modalType === 'create' ? array_values((array) old('owner_capabilities', [])) : []),
        },

        editModalOpen: false,
        editPassword: '',
        showEditPass: false,
        detailsModalOpen: false,
        selectedUser: null,
        copiedField: '',

        init() {
            // Clear validation errors immediately on input/change (AGENTS.md §7)
            this.$nextTick(() => {
                document.querySelectorAll('#create-user-form, #edit-user-form').forEach((form) => {
                    form.querySelectorAll('input, select').forEach((el) => {
                        ['input', 'change'].forEach((evt) => {
                            el.addEventListener(evt, () => {
                                el.classList.remove('border-rose-500');
                                el.classList.add('border-slate-300');
                                const err = el.parentElement?.querySelector('p.text-rose-600');
                                if (err) err.remove();
                            });
                        });
                    });
                });
            });

            // Auto-reopen modal after Laravel validation error
            @if($modalType === 'create')
                this.createModalOpen = true;
                this.$nextTick(() => document.querySelector('#create-user-form .border-rose-500')?.focus());
            @elseif($modalType === 'edit' && $modalUserId)
                const btn = document.querySelector('button[data-user-id="{{ (int) $modalUserId }}"]');
                if (btn?.dataset.user) {
                    const parsed = JSON.parse(btn.dataset.user);
                    parsed.name = @json(old('name'));
                    parsed.email = @json(old('email'));
                    parsed.phone = @json(old('phone'));
                    parsed.role = @json(old('role')) || parsed.role;
                    parsed.status = @json(old('status')) || parsed.status;
                    parsed.tenant_id = @json(old('tenant_id', '')) ?? '';
                    parsed.reseller_id = @json(old('reseller_id', '')) ?? '';
                    parsed.owner_capability_mode = @json(old('owner_capability_mode')) || parsed.owner_capability_mode;
                    parsed.owner_capabilities = @json(array_values((array) old('owner_capabilities', [])));
                    this.selectedUser = parsed;
                    this.editModalOpen = true;
                    this.$nextTick(() => document.querySelector('#edit-user-form .border-rose-500')?.focus());
                }
            @elseif($modalType === 'reset_password' && $modalUserId)
                const btnR = document.querySelector('button[data-user-id="{{ (int) $modalUserId }}"]');
                if (btnR?.dataset.user) {
                    this.selectedUser = JSON.parse(btnR.dataset.user);
                    this.passwordModalOpen = true;
                }
            @endif
        },

        isOwnerRole(role) {
            return role === 'owner' || role === 'super_admin';
        },

        isResellerRole(role) {
            return typeof role === 'string' && role.startsWith('reseller_');
        },

        filteredResellers(tenantId) {
            if (!tenantId || tenantId === 'owner') return [];
            return this.allResellers.filter((r) => String(r.tenant_id) === String(tenantId));
        },

        closeAllModals() {
            this.activeMenu = null;
            this.passwordModalOpen = false;
            this.createModalOpen = false;
            this.editModalOpen = false;
            this.detailsModalOpen = false;
            this.submitting = false;
        },

        escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        },

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 230;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = { top, bottom, right: `${right}px`, left: 'auto' };
        },

        generateRandomPassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%&*';
            const length = 12;
            const array = new Uint32Array(length);
            if (window.crypto?.getRandomValues) {
                window.crypto.getRandomValues(array);
            } else {
                for (let i = 0; i < length; i++) array[i] = Math.floor(Math.random() * chars.length);
            }
            let pass = '';
            for (let i = 0; i < length; i++) pass += chars.charAt(array[i] % chars.length);
            return pass;
        },

        copyText(text, field) {
            if (!text) return;
            const done = () => {
                this.copiedField = field;
                setTimeout(() => { if (this.copiedField === field) this.copiedField = ''; }, 2500);
            };
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
        },

        openCreate() {
            this.submitting = false;
            this.copiedField = '';
            this.createPassword = '';
            this.showCreatePass = true;
            this.createForm = {
                role: '',
                status: '',
                tenant_id: '',
                reseller_id: '',
                owner_capability_mode: '{{ $actorIsFullOwner ? "full" : "custom" }}',
                owner_capabilities: [],
            };
            this.createModalOpen = true;
        },

        openResetPassword(user) {
            this.activeMenu = null;
            this.submitting = false;
            this.copiedField = '';
            this.selectedUser = user;
            this.newPassword = this.generateRandomPassword();
            this.showPass = true;
            this.passwordModalOpen = true;
        },

        openEdit(user) {
            this.activeMenu = null;
            this.submitting = false;
            this.copiedField = '';
            this.editPassword = '';
            this.showEditPass = false;
            this.selectedUser = JSON.parse(JSON.stringify(user));
            this.editModalOpen = true;
        },

        openDetails(user) {
            this.activeMenu = null;
            this.selectedUser = user;
            this.detailsModalOpen = true;
        },

        confirmDelete(user) {
            this.activeMenu = null;
            if (!user || user.is_self) return;

            const safeName = this.escapeHtml(user.name);
            const safeEmail = this.escapeHtml(user.email);

            Swal.fire({
                title: 'Delete User Account?',
                html: `Are you sure you want to permanently delete <strong>${safeName}</strong> (<span class="font-mono text-slate-500">${safeEmail}</span>)?<br><span class="text-[11px] text-rose-500 mt-1 block">This action is permanent and cannot be undone.</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete User',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `{{ url('owner/users') }}/${user.id}`;
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = '{{ csrf_token() }}';
                    const method = document.createElement('input');
                    method.type = 'hidden'; method.name = '_method'; method.value = 'DELETE';
                    form.appendChild(csrf);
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
