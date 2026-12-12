@extends('tenant.layouts.app')

@section('title', __('System Permissions') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3"
     x-data="permissionsDirectoryManager(@js($moduleGroupMap))"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="activeMenu = null; closeAllModals()">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Permissions') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.rbac') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-user-shield text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Roles') }}</span>
            </a>
            <a href="{{ route('tenant.settings.rbac.assignments') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-list-check text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Assign Permissions') }}</span>
            </a>
            @if($canManage)
                <button type="button"
                        @click="openCreateModal()"
                        class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plus text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Add Permission') }}</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Keys') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">{{ $stats['total_permissions'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Permission Groups') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ $stats['total_modules'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-folder-tree"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Assigned Keys') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">{{ $stats['assigned_permissions'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check-double"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Custom Keys') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">{{ $stats['custom_permissions'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-puzzle-piece"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">{{ $stats['active_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Custom Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 leading-tight block">{{ $stats['custom_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sliders"></i>
            </div>
        </div>
    </div>

    {{-- 3. FILTER TOOLBAR (AGENTS.md Rule 5: Mobile More Filters + Filter + Reset) --}}
    @php
        $permMoreActiveCount = ($groupFilter !== 'all' && $groupFilter !== '' ? 1 : 0)
            + ($moduleFilter !== 'all' && $moduleFilter !== '' ? 1 : 0)
            + ((int) $perPage !== 15 ? 1 : 0);
        $permMoreOpen = $permMoreActiveCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.settings.permissions')"
        :reset-url="route('tenant.settings.permissions')"
        form-id="permissions-filter-form"
        :search-value="$search"
        :show-more-button="true"
        :is-more-open="$permMoreOpen"
        :active-more-count="$permMoreActiveCount"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-xs text-slate-400">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text"
                       name="search"
                       x-model="searchQuery"
                       aria-label="{{ __('Search permissions') }}"
                       placeholder="{{ __('Search permission key, group or description...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-normal" />
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())"
                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                        title="{{ __('Clear search') }}">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>
        </x-slot:primary>

        <x-slot:secondary>
            <div class="w-full md:w-52 flex-shrink-0">
                <select name="group_name" aria-label="{{ __('Permission Group') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $groupFilter === 'all' || !$groupFilter ? 'selected' : '' }}>{{ __('All Permission Groups') }}</option>
                    @foreach($groupOptions as $gKey => $gLabel)
                        <option value="{{ $gKey }}" {{ $groupFilter === $gKey ? 'selected' : '' }}>{{ __($gLabel) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-40 flex-shrink-0">
                <select name="module" aria-label="{{ __('Module Prefix') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $moduleFilter === 'all' || !$moduleFilter ? 'selected' : '' }}>{{ __('All Modules') }}</option>
                    @foreach($moduleOptions as $modKey => $modLabel)
                        <option value="{{ $modKey }}" {{ $moduleFilter === $modKey ? 'selected' : '' }}>{{ strtoupper($modKey) }} — {{ __($modLabel) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-28 flex-shrink-0">
                <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @foreach([15, 20, 50, 100, 200] as $opt)
                        <option value="{{ $opt }}" {{ (int) $perPage === $opt ? 'selected' : '' }}>{{ $opt }} / {{ __('page') }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Permission Key Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Permission Group') }}</th>
                        <th class="text-center font-semibold">{{ __('Guard') }}</th>
                        <th class="text-center font-semibold">{{ __('Granted Roles') }}</th>
                        <th class="text-center font-semibold">{{ __('Created Date') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $index => $permission)
                        @php
                            $createdText = $permission->created_at ? $permission->created_at->format('d M, Y') : __('N/A');
                            $rolesNames = array_map(fn($n) => __($n), $permission->role_names ?? []);
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-400 text-xs whitespace-nowrap">
                                {{ $permissions->firstItem() + $index }}
                            </td>
                            <td class="text-left whitespace-nowrap">
                                <button type="button"
                                        @click="openDetails({{ json_encode([
                                            'id' => $permission->id,
                                            'name' => $permission->name,
                                            'module' => $permission->module,
                                            'group_name' => $permission->group_name,
                                            'group_label' => __($permission->group_name),
                                            'description' => __($permission->description ?? ''),
                                            'guard_name' => $permission->guard_name,
                                            'is_system' => (bool) $permission->is_system,
                                            'created_at' => $createdText,
                                            'role_names' => $rolesNames,
                                        ]) }})"
                                        class="inline-flex items-center gap-1.5 hover:underline cursor-pointer">
                                    <span class="w-5 h-5 rounded bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[10px] flex-shrink-0">
                                        <i class="fas fa-key"></i>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-200 font-mono text-[11px] font-semibold">
                                        {{ $permission->name }}
                                    </span>
                                    @if(!$permission->is_system)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">{{ __('Custom') }}</span>
                                    @endif
                                </button>
                            </td>
                            <td class="text-left text-slate-700 font-medium text-xs whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10.5px] bg-slate-50 text-slate-700 border border-slate-200 inline-flex items-center gap-1">
                                    <i class="fas fa-folder text-cyan-600 text-[10px]"></i>
                                    <span>{{ __($permission->group_name) }}</span>
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-100 text-slate-600 border border-slate-200">
                                    {{ $permission->guard_name ?: 'web' }}
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ __(':count Roles', ['count' => $permission->roles_count ?? 0]) }}
                                </span>
                            </td>
                            <td class="text-center font-mono text-slate-500 text-xs whitespace-nowrap">
                                {{ $createdText }}
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu({{ json_encode([
                                            'id' => $permission->id,
                                            'name' => $permission->name,
                                            'module' => $permission->module,
                                            'group_name' => $permission->group_name,
                                            'group_label' => __($permission->group_name),
                                            'description' => __($permission->description ?? ''),
                                            'raw_description' => $permission->description ?? '',
                                            'guard_name' => $permission->guard_name,
                                            'is_system' => (bool) $permission->is_system,
                                            'created_at' => $createdText,
                                            'role_names' => $rolesNames,
                                        ]) }}, $event)"
                                        class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                        aria-label="{{ __('Actions') }}"
                                        title="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-sm">
                                        <i class="fas fa-key"></i>
                                    </div>
                                    <span class="text-xs font-medium text-slate-600">{{ __('No permissions found matching your filter.') }}</span>
                                    <a href="{{ route('tenant.settings.permissions') }}" class="text-xs text-cyan-600 font-semibold hover:underline">
                                        {{ __('Reset All Filters') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($permissions->hasPages())
            <div class="p-2.5 border-t border-slate-200 bg-slate-50/50">
                {{ $permissions->links() }}
            </div>
        @endif
    </div>

    {{-- 5. GLOBAL FLOATING 3-DOT ACTION DRAWER --}}
    <div x-show="activeMenu !== null"
         x-cloak
         @click.away="activeMenu = null"
         class="fixed z-50 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 w-52 text-xs divide-y divide-slate-100"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }">
        <div class="py-1">
            <button type="button"
                    @click="openDetails(activeMenu); activeMenu = null"
                    class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-eye text-cyan-600 w-3.5"></i>
                <span>{{ __('View Details') }}</span>
            </button>
            @if($canManage)
                <button type="button"
                        @click="openEditModal(activeMenu); activeMenu = null"
                        class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-pen-to-square text-amber-600 w-3.5"></i>
                    <span>{{ __('Edit Key') }}</span>
                </button>
            @endif
            <button type="button"
                    @click="copyPermissionKey(activeMenu.name); activeMenu = null"
                    class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-copy text-slate-400 w-3.5"></i>
                <span>{{ __('Copy Permission Key') }}</span>
            </button>
            <a href="{{ route('tenant.settings.rbac.assignments') }}"
               class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-list-check text-indigo-600 w-3.5"></i>
                <span>{{ __('Assign to Role') }}</span>
            </a>
        </div>
        @if($canManage)
        <template x-if="activeMenu && !activeMenu.is_system">
            <div class="py-1">
                <button type="button"
                        @click="confirmDeletePermission(activeMenu); activeMenu = null"
                        class="w-full text-left px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-trash-can text-rose-600 w-3.5"></i>
                    <span>{{ __('Delete Key') }}</span>
                </button>
            </div>
        </template>
        @endif
    </div>

    <form id="deletePermissionForm" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    {{-- MODAL 1: CREATE PERMISSION KEY --}}
    <div x-show="createModal.open"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="createModal.open = false"
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Add New Permission Key') }}</h3>
                        <span class="text-[10px] text-slate-500">{{ __('Define granular module action key for RBAC roles') }}</span>
                    </div>
                </div>
                <button type="button" @click="createModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="createPermissionForm" method="POST" action="{{ route('tenant.settings.permissions.store') }}" class="p-4 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        {{ __('Module Prefix') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="module"
                            x-model="createModal.module"
                            @change="syncCreateGroup()"
                            required
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        <option value="">{{ __('-- Select Module --') }}</option>
                        @foreach($moduleOptions as $prefix => $label)
                            <option value="{{ $prefix }}">{{ strtoupper($prefix) }} — {{ __($label) }}</option>
                        @endforeach
                        <option value="custom">{{ __('Custom Module (Specify Below)') }}</option>
                    </select>
                </div>

                <div x-show="createModal.module === 'custom'" x-cloak class="p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-cyan-700 mb-1">
                        {{ __('Custom Module Prefix') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="custom_module"
                           x-model="createModal.customModule"
                           placeholder="{{ __('e.g. inventory, radius_audit') }}"
                           class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono focus:border-cyan-500 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Permission Group') }}</label>
                    <select name="group_name"
                            x-model="createModal.groupName"
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        <option value="">{{ __('Auto-detect from Module Prefix') }}</option>
                        @foreach($groupOptions as $gVal => $gText)
                            <option value="{{ $gVal }}">{{ __($gText) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        {{ __('Permission Action Key') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="name"
                           x-model="createModal.name"
                           required
                           placeholder="{{ __('e.g. approve, export_pdf or billing.refund') }}"
                           class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <span class="text-[10px] text-slate-400 mt-1 block">
                        {{ __('Keys without dots automatically prepend the selected module prefix.') }}
                    </span>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Description') }}</label>
                    <input type="text"
                           name="description"
                           x-model="createModal.description"
                           placeholder="{{ __('Short capability description...') }}"
                           class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
            </form>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="createModal.open = false" class="h-[34px] px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" form="createPermissionForm" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-medium flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check text-xs"></i>
                    <span>{{ __('Save Permission') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 2: EDIT PERMISSION KEY --}}
    <div x-show="editModal.open"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="editModal.open = false"
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Edit Permission Key') }}</h3>
                        <span class="text-[10px] text-slate-500 font-mono" x-text="editModal.name"></span>
                    </div>
                </div>
                <button type="button" @click="editModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form id="editPermissionForm" method="POST" :action="editActionTemplate.replace('__ID__', editModal.id)" class="p-4 space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Permission Key Name') }}</label>
                    <input type="text"
                           name="name"
                           x-model="editModal.name"
                           :readonly="editModal.isSystem"
                           required
                           class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs font-mono focus:outline-hidden"
                           :class="editModal.isSystem ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-cyan-500'">
                    <span x-show="editModal.isSystem" class="text-[10px] text-amber-600 mt-1 block">
                        {{ __('Built-in system key names are locked to preserve route protection; group and description can be customized.') }}
                    </span>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Permission Group') }}</label>
                    <select name="group_name"
                            x-model="editModal.groupName"
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @foreach($groupOptions as $gVal => $gText)
                            <option value="{{ $gVal }}">{{ __($gText) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Description') }}</label>
                    <input type="text"
                           name="description"
                           x-model="editModal.description"
                           class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>
            </form>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="editModal.open = false" class="h-[34px] px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" form="editPermissionForm" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-medium flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check text-xs"></i>
                    <span>{{ __('Update Permission') }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 3: VIEW PERMISSION DETAILS --}}
    <div x-show="detailsModal.open"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="detailsModal.open = false"
             class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col">
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-key"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs font-semibold text-slate-800 font-mono truncate" x-text="detailsModal.item?.name || ''"></h3>
                        <span class="text-[10px] text-slate-500 block truncate" x-text="detailsModal.item?.group_label || ''"></span>
                    </div>
                </div>
                <button type="button" @click="detailsModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] uppercase tracking-wider text-slate-500 block">{{ __('Guard') }}</span>
                        <span class="font-mono font-bold text-slate-800" x-text="detailsModal.item?.guard_name || 'web'"></span>
                    </div>
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <span class="text-[10px] uppercase tracking-wider text-slate-500 block">{{ __('Classification') }}</span>
                        <span class="font-semibold text-slate-800" x-text="detailsModal.item?.is_system ? @js(__('System Core')) : @js(__('Custom Key'))"></span>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Capability Description') }}</div>
                    <p class="text-slate-800 font-medium" x-text="detailsModal.item?.description || ''"></p>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        {{ __('Roles Currently Granting This Permission') }}
                    </div>
                    <div class="flex flex-wrap gap-1.5" x-show="detailsModal.item?.role_names?.length > 0">
                        <template x-for="rName in (detailsModal.item?.role_names || [])" :key="rName">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-semibold" x-text="rName"></span>
                        </template>
                    </div>
                    <p class="text-slate-400 italic" x-show="!detailsModal.item?.role_names?.length">{{ __('No roles currently hold this permission.') }}</p>
                </div>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" @click="detailsModal.open = false" class="h-[34px] px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-medium cursor-pointer">
                    {{ __('Close') }}
                </button>
                <a href="{{ route('tenant.settings.rbac.assignments') }}" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-medium flex items-center gap-1.5">
                    <i class="fas fa-list-check text-xs"></i>
                    <span>{{ __('Manage Assignments') }}</span>
                </a>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function permissionsDirectoryManager(moduleGroupMap) {
        return {
            activeMenu: null,
            menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
            editActionTemplate: @js(route('tenant.settings.permissions.update', ['id' => '__ID__'])),
            deleteActionTemplate: @js(route('tenant.settings.permissions.destroy', ['id' => '__ID__'])),
            createModal: { open: false, module: '', customModule: '', groupName: '', name: '', description: '' },
            editModal: { open: false, id: null, name: '', module: '', groupName: '', description: '', isSystem: true },
            detailsModal: { open: false, item: null },

            closeAllModals() {
                this.createModal.open = false;
                this.editModal.open = false;
                this.detailsModal.open = false;
            },

            toggleMenu(item, event) {
                if (this.activeMenu?.id === item.id) {
                    this.activeMenu = null;
                    return;
                }
                this.activeMenu = item;
                const rect = event.currentTarget.getBoundingClientRect();
                const dropdownHeight = item.is_system ? 160 : 200;
                const right = Math.max(10, window.innerWidth - rect.right);
                let top = Math.round(rect.bottom) + 4;
                let bottom = 'auto';

                if (top + dropdownHeight > window.innerHeight) {
                    top = 'auto';
                    bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 4) + 'px';
                } else {
                    top = top + 'px';
                }

                this.menuPos = { top, bottom, right: right + 'px', left: 'auto' };
            },

            openCreateModal() {
                this.createModal = { open: true, module: '', customModule: '', groupName: '', name: '', description: '' };
            },

            syncCreateGroup() {
                if (this.createModal.module && moduleGroupMap[this.createModal.module]) {
                    this.createModal.groupName = moduleGroupMap[this.createModal.module];
                } else if (this.createModal.module === 'custom') {
                    this.createModal.groupName = '';
                }
            },

            openEditModal(item) {
                this.editModal = {
                    open: true,
                    id: item.id,
                    name: item.name,
                    module: item.module,
                    groupName: item.group_name,
                    description: item.raw_description || item.description || '',
                    isSystem: Boolean(item.is_system),
                };
            },

            openDetails(item) {
                this.detailsModal = { open: true, item };
            },

            copyPermissionKey(key) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(key);
                }
            },

            confirmDeletePermission(item) {
                const form = document.getElementById('deletePermissionForm');
                if (!form) return;
                form.action = this.deleteActionTemplate.replace('__ID__', item.id);

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: @js(__('Delete Permission Key?')),
                        text: @js(__('This will remove ":key" and revoke it from all roles.', ['key' => ''])).replace(':key', item.name),
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: @js(__('Yes, Delete')),
                        cancelButtonText: @js(__('Cancel')),
                        customClass: {
                            confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer',
                            cancelButton: 'bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg ml-2 cursor-pointer'
                        },
                        buttonsStyling: false
                    }).then((res) => {
                        if (res.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (confirm(@js(__('Delete this custom permission key?')))) {
                    form.submit();
                }
            }
        };
    }
</script>
@endpush
