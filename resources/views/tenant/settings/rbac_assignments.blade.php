@extends('tenant.layouts.app')

@section('title', __('Role–Permission Assignment') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
@php
    $isLockedAdmin = $selectedRole && $selectedRole->name === 'isp_admin';
@endphp
<div class="space-y-3" x-data="assignmentMatrixManager(@js($selectedPermissions), @js($isLockedAdmin))">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-list-check"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Role–Permission Assignment') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.rbac') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-arrow-left text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Roles') }}</span>
            </a>
            @if($selectedRole && !$isLockedAdmin)
                <button type="submit" form="roleAssignmentForm"
                        class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-check text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Save Assignments') }}</span>
                </button>
            @else
                <a href="{{ route('tenant.settings.permissions') }}"
                   class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-key text-slate-500 text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Permissions') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Selected Role') }}</span>
                <span class="text-[12px] font-bold text-slate-800 leading-tight block truncate">{{ $selectedRole ? __($selectedRole->display_name) : __('N/A') }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Enabled') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block" x-text="selected.length"></span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Catalog Total') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ $stats['total_catalog_permissions'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Assigned Users') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">{{ $stats['selected_staff'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">{{ $stats['total_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-layer-group"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 leading-tight block">{{ $stats['active_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    {{-- 3. ROLE PICKER & SEARCH TOOLBAR --}}
    <div class="bg-white p-2.5 rounded-md border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center gap-2 justify-between">
        <form method="GET" action="{{ route('tenant.settings.rbac.assignments') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
            <label for="role-assignment-select" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                {{ __('Target Role:') }}
            </label>
            <select id="role-assignment-select"
                    name="role_id"
                    onchange="this.form.submit()"
                    class="w-full sm:w-72 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                @foreach($roles as $r)
                    <option value="{{ $r->id }}" {{ $selectedRole && $selectedRole->id === $r->id ? 'selected' : '' }}>
                        {{ __($r->display_name) }} ({{ $r->name }}) — {{ $r->status === 'active' ? __('Active') : __('Disabled') }}
                    </option>
                @endforeach
            </select>
        </form>

        <div class="flex flex-wrap items-center gap-1.5">
            <div class="relative flex-1 sm:w-56">
                <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-xs text-slate-400">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text"
                       x-model="filterText"
                       aria-label="{{ __('Filter capabilities') }}"
                       placeholder="{{ __('Filter permissions...') }}"
                       class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </div>

            @if($selectedRole && !$isLockedAdmin)
                <button type="button" @click="selectAll()" class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap">
                    {{ __('Select All') }}
                </button>
                <button type="button" @click="clearAll()" class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap">
                    {{ __('Clear All') }}
                </button>
            @endif
        </div>
    </div>

    @if($isLockedAdmin)
        <div class="bg-purple-50 border border-purple-200 text-purple-800 rounded-md p-3 text-xs flex items-center gap-2">
            <i class="fas fa-lock text-purple-600"></i>
            <span>{{ __('Primary ISP Super Admin role automatically holds all permissions across the system and cannot be restricted.') }}</span>
        </div>
    @endif

    {{-- 4. PERMISSION MODULE GRID FORM --}}
    @if($selectedRole)
        <form id="roleAssignmentForm"
              method="POST"
              action="{{ route('tenant.settings.rbac.assignments.update', $selectedRole->id) }}"
              class="space-y-3">
            @csrf
            @method('PUT')

            <div class="space-y-2.5">
                @foreach($permissionCatalog as $moduleName => $group)
                    @php
                        $moduleKeys = array_keys($group['permissions']);
                    @endphp
                    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[11px] flex-shrink-0">
                                    <i class="fas {{ $group['icon'] ?? 'fa-key' }}"></i>
                                </span>
                                <h2 class="text-xs font-bold text-slate-800 truncate">{{ __($moduleName) }}</h2>
                            </div>
                            @if(!$isLockedAdmin)
                                <button type="button"
                                        @click="toggleModule(@js($moduleKeys))"
                                        class="text-[11px] font-semibold text-cyan-700 hover:text-cyan-800 whitespace-nowrap cursor-pointer">
                                    <span x-text="isModuleAllSelected(@js($moduleKeys)) ? @js(__('Uncheck Module')) : @js(__('Check Module'))"></span>
                                </button>
                            @endif
                        </div>

                        <div class="p-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                            @foreach($group['permissions'] as $permKey => $permDesc)
                                @php
                                    $searchable = mb_strtolower($permKey . ' ' . $permDesc . ' ' . __($permDesc) . ' ' . $moduleName . ' ' . __($moduleName));
                                @endphp
                                <label x-show="!filterText || @js($searchable).includes(filterText.toLowerCase())"
                                       class="flex items-start gap-2.5 p-2 rounded-lg border border-slate-200/80 hover:border-cyan-300 bg-slate-50/40 hover:bg-cyan-50/30 transition cursor-pointer">
                                    <input type="checkbox"
                                           name="permissions[]"
                                           value="{{ $permKey }}"
                                           x-model="selected"
                                           @disabled($isLockedAdmin)
                                           class="mt-0.5 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-mono font-bold text-slate-800 truncate">{{ $permKey }}</div>
                                        <div class="text-[11px] text-slate-600 leading-snug">{{ __($permDesc) }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if(!$isLockedAdmin)
                <div class="bg-white p-3 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span class="text-xs text-slate-600">
                        {{ __('Enabled capabilities for') }}
                        <strong class="text-slate-800">{{ __($selectedRole->display_name) }}</strong>:
                        <span class="font-mono font-bold text-cyan-700" x-text="selected.length"></span>
                    </span>
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                        <a href="{{ route('tenant.settings.rbac') }}"
                           class="h-[34px] px-3.5 rounded-lg border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit"
                                class="h-[34px] px-4 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fas fa-check text-xs"></i>
                            <span>{{ __('Save Assignments') }}</span>
                        </button>
                    </div>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function assignmentMatrixManager(initialSelected, isLocked) {
        const allCatalogKeys = @json(\App\Models\TenantRole::allPermissionKeys());
        return {
            selected: Array.isArray(initialSelected) ? initialSelected : [],
            isLocked: Boolean(isLocked),
            filterText: '',

            selectAll() {
                if (this.isLocked) return;
                this.selected = [...allCatalogKeys];
            },

            clearAll() {
                if (this.isLocked) return;
                this.selected = [];
            },

            isModuleAllSelected(keys) {
                return keys.every((k) => this.selected.includes(k));
            },

            toggleModule(keys) {
                if (this.isLocked) return;
                if (this.isModuleAllSelected(keys)) {
                    this.selected = this.selected.filter((k) => !keys.includes(k));
                } else {
                    const set = new Set([...this.selected, ...keys]);
                    this.selected = Array.from(set);
                }
            }
        };
    }
</script>
@endpush
