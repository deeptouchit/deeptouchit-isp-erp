@extends('tenant.layouts.app')

@section('title', __('System Permissions') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3"
     x-data="permissionsCatalogManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="activeMenu = null; detailsModal.open = false">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Permissions') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.rbac') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-user-shield text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Roles') }}</span>
            </a>
            <a href="{{ route('tenant.settings.rbac.assignments') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-list-check text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Assign Permissions') }}</span>
            </a>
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
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Modules') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ $stats['total_modules'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-cubes"></i>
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
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">{{ $stats['active_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('System Roles') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block">{{ $stats['system_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-lock"></i>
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

    {{-- 3. FILTER TOOLBAR (4 controls max, no desktop More Filters drawer) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.permissions')"
        :reset-url="route('tenant.settings.permissions')"
        form-id="permissions-filter-form"
        :search-value="$search"
        :show-more-button="false"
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
                       placeholder="{{ __('Search permission key, module or description...') }}"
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

            <div class="w-full md:w-52 flex-shrink-0">
                <select name="module" aria-label="{{ __('Module') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $moduleFilter === 'all' || !$moduleFilter ? 'selected' : '' }}>{{ __('All Modules') }}</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ $moduleFilter === $mod ? 'selected' : '' }}>{{ __($mod) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-36 flex-shrink-0">
                <select name="scope" aria-label="{{ __('Scope') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="all" {{ $scopeFilter === 'all' || !$scopeFilter ? 'selected' : '' }}>{{ __('All Scopes') }}</option>
                    @foreach($scopes as $sc)
                        <option value="{{ $sc }}" {{ $scopeFilter === $sc ? 'selected' : '' }}>{{ strtoupper($sc) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-28 flex-shrink-0">
                <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @foreach([10, 20, 50, 100] as $opt)
                        <option value="{{ $opt }}" {{ (int) $perPage === $opt ? 'selected' : '' }}>{{ $opt }} / {{ __('page') }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Permission Key') }}</th>
                        <th class="text-center font-semibold">{{ __('Module') }}</th>
                        <th class="text-center font-semibold">{{ __('Capability Description') }}</th>
                        <th class="text-center font-semibold">{{ __('Granted Roles') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $index => $perm)
                        <tr>
                            <td class="text-center font-mono text-slate-400 text-xs whitespace-nowrap">
                                {{ $permissions->firstItem() + $index }}
                            </td>
                            <td class="text-left whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-200 font-mono text-[11px] font-semibold">
                                    {{ $perm['key'] }}
                                </span>
                            </td>
                            <td class="text-left text-slate-700 font-medium text-xs whitespace-nowrap">
                                <i class="fas {{ $perm['icon'] }} text-cyan-600 mr-1.5 text-[11px]"></i>
                                <span>{{ __($perm['module']) }}</span>
                            </td>
                            <td class="text-left text-slate-600 text-xs whitespace-nowrap">
                                {{ __($perm['description']) }}
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ __(':count Roles', ['count' => $perm['roles_count']]) }}
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu({{ json_encode([
                                            'key' => $perm['key'],
                                            'module' => __($perm['module']),
                                            'description' => __($perm['description']),
                                            'roles_count' => $perm['roles_count'],
                                            'role_names' => array_map(fn($n) => __($n), $perm['role_names']),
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
                            <td colspan="6" class="text-center py-8 text-slate-400">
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

    {{-- 5. GLOBAL FLOATING 3-DOT ACTION DRAWER (Outside table & overflow wrapper) --}}
    <div x-show="activeMenu !== null"
         x-cloak
         @click.away="activeMenu = null"
         class="fixed z-50 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 w-52 text-xs divide-y divide-slate-100"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }">
        <div class="py-1">
            <button type="button"
                    @click="openDetails(activeMenu); activeMenu = null"
                    class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-circle-info text-cyan-600 w-3.5"></i>
                <span>{{ __('View Details') }}</span>
            </button>
            <button type="button"
                    @click="copyPermissionKey(activeMenu.key); activeMenu = null"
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
    </div>

    {{-- 6. PERMISSION DETAILS MODAL --}}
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
                        <h3 class="text-xs font-semibold text-slate-800 truncate" x-text="detailsModal.item?.key || ''"></h3>
                        <span class="text-[10px] text-slate-500 block truncate" x-text="detailsModal.item?.module || ''"></span>
                    </div>
                </div>
                <button type="button" @click="detailsModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1.5">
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
    function permissionsCatalogManager() {
        return {
            activeMenu: null,
            menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
            detailsModal: { open: false, item: null },

            toggleMenu(item, event) {
                if (this.activeMenu?.key === item.key) {
                    this.activeMenu = null;
                    return;
                }
                this.activeMenu = item;
                const rect = event.currentTarget.getBoundingClientRect();
                const dropdownHeight = 140;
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

            openDetails(item) {
                this.detailsModal = { open: true, item };
            },

            copyPermissionKey(key) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(key);
                }
            }
        };
    }
</script>
@endpush
