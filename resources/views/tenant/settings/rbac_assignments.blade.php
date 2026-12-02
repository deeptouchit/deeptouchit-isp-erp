@extends('tenant.layouts.app')

@section('title', __('Role–Permission Assignment') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    .rp-sidebar::-webkit-scrollbar,
    .rp-panel-body::-webkit-scrollbar {
        width: 4px;
    }
    .rp-sidebar::-webkit-scrollbar-thumb,
    .rp-panel-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
</style>
@endpush

@section('content')
@php
    $isLockedAdmin = $selectedRole && $selectedRole->name === 'isp_admin';
    $totalCatalogCount = $permLookup->count();
@endphp

<div class="space-y-3"
     x-data="splitRoleMatrixManager(@js($selectedPermissions), @js($isLockedAdmin), @js($navSections), @js($selectedRole ? __($selectedRole->display_name) : ''))"
     @beforeunload.window="if (dirtyCount > 0 && !isSubmitting) { $event.preventDefault(); $event.returnValue = ''; }">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-list-check"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Role–Permission Assignment') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.settings.permissions') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-key text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Permissions') }}</span>
            </a>
            <a href="{{ route('tenant.settings.rbac') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-user-shield text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Roles') }}</span>
            </a>
            @if($selectedRole && !$isLockedAdmin)
                <button type="button"
                        @click="confirmSave()"
                        class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-check text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Save Changes') }}</span>
                </button>
            @else
                <a href="{{ route('tenant.users.index') }}"
                   class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-users text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Users') }}</span>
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
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">
                    <span x-text="selected.length"></span> / {{ $totalCatalogCount }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Unsaved Changes') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block"
                      :class="dirtyCount > 0 ? 'text-amber-600' : 'text-slate-600'"
                      x-text="dirtyCount"></span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex items-center justify-center flex-shrink-0"
                 :class="dirtyCount > 0 ? 'border-amber-200 bg-amber-50 text-amber-600' : 'border-slate-200 bg-slate-50 text-slate-500'">
                <i class="fas fa-pen-to-square"></i>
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
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ $stats['active_roles'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    {{-- 3. CONTROL TOOLBAR CARD (Role Picker + Live Filter + Bulk Actions) --}}
    <div class="bg-white p-2.5 rounded-md border border-slate-200 shadow-2xs space-y-2">
        <div class="flex flex-col md:flex-row md:items-center gap-2 justify-between">
            <form method="GET" action="{{ route('tenant.settings.rbac.assignments') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
                <label for="role-assignment-select" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                    <i class="fas fa-id-badge text-cyan-600 mr-1"></i> {{ __('Target Role:') }}
                </label>
                <select id="role-assignment-select"
                        name="role_id"
                        onchange="this.form.submit()"
                        class="w-full sm:w-72 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ $selectedRole && $selectedRole->id === $r->id ? 'selected' : '' }}>
                            {{ __($r->display_name) }} ({{ $r->name }}) — {{ $r->status === 'active' ? __('Active') : __('Disabled') }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($selectedRole && !$isLockedAdmin)
                <div class="flex flex-wrap items-center gap-1.5">
                    <div class="relative flex-1 sm:w-56">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-xs text-slate-400">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text"
                               x-model="filterText"
                               aria-label="{{ __('Filter permissions') }}"
                               placeholder="{{ __('Filter permissions...') }}"
                               class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>

                    <button type="button" @click="bulkAll()" class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap">
                        <i class="fas fa-check-double text-cyan-600 mr-1 text-[10px]"></i>{{ __('All') }}
                    </button>
                    <button type="button" @click="bulkNone()" class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap">
                        <i class="fas fa-xmark text-rose-500 mr-1 text-[10px]"></i>{{ __('None') }}
                    </button>
                    <button type="button" @click="confirmSave()" class="h-[34px] px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                        <i class="fas fa-floppy-disk mr-1 text-[11px]"></i>{{ __('Save Changes') }}
                    </button>
                </div>
            @elseif($isLockedAdmin)
                <div class="px-3 py-1.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 text-xs flex items-center gap-2">
                    <i class="fas fa-lock text-purple-600"></i>
                    <span>{{ __('Primary ISP Super Admin role automatically holds all permissions across the system and cannot be restricted.') }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- 4. SPLIT-PANEL SIDEBAR-MAPPED PERMISSION MATRIX (singel-school-erp Style) --}}
    @if($selectedRole)
        <form id="roleAssignmentForm"
              method="POST"
              action="{{ route('tenant.settings.rbac.assignments.update', $selectedRole->id) }}"
              @submit="isSubmitting = true"
              class="space-y-3">
            @csrf
            @method('PUT')
            <template x-for="perm in Array.from(new Set(selected))" :key="perm">
                <input type="hidden" name="permissions[]" :value="perm">
            </template>

            <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden flex flex-col md:flex-row">

                {{-- LEFT SIDEBAR: SIDEBAR MENU SECTIONS & ITEMS --}}
                <aside class="rp-sidebar w-full md:w-64 md:h-[560px] max-h-60 md:max-h-[560px] overflow-y-auto bg-slate-50 border-b md:border-b-0 md:border-r border-slate-200 flex-shrink-0">
                    @foreach($navSections as $sIdx => $section)
                        @php $secKey = 'sec_' . $sIdx; @endphp
                        <div class="border-b border-slate-200/70 last:border-b-0">
                            <button type="button"
                                    @click="toggleSection('{{ $secKey }}')"
                                    class="w-full px-3 py-2 flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500 hover:text-slate-700 bg-slate-100/70 cursor-pointer">
                                <span class="flex items-center gap-1.5 truncate">
                                    <i class="{{ $section['icon'] }} text-cyan-600 text-[10px]"></i>
                                    <span class="truncate">{{ __($section['title']) }}</span>
                                </span>
                                <i class="fas fa-chevron-down text-[9px] text-slate-400 transition-transform"
                                   :class="collapsedSections['{{ $secKey }}'] ? '-rotate-90' : ''"></i>
                            </button>

                            <div x-show="!collapsedSections['{{ $secKey }}']" class="py-1">
                                @foreach($section['items'] as $iIdx => $menuItem)
                                    @php
                                        $menuId = $sIdx . '_' . $iIdx;
                                        $menuPerms = $menuItem['permissions'];
                                    @endphp
                                    <button type="button"
                                            @click="activeMenuId = '{{ $menuId }}'"
                                            class="w-full px-3.5 py-1.5 text-left text-xs flex items-center justify-between gap-2 border-l-3 transition cursor-pointer"
                                            :class="activeMenuId === '{{ $menuId }}'
                                                ? 'bg-cyan-50/90 border-l-cyan-600 text-cyan-800 font-semibold'
                                                : 'border-l-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900'">
                                        <span class="truncate">{{ __($menuItem['label']) }}</span>
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-mono font-bold flex-shrink-0"
                                              :class="activeMenuId === '{{ $menuId }}'
                                                  ? 'bg-cyan-100 text-cyan-800'
                                                  : 'bg-slate-200/80 text-slate-600'"
                                              x-text="countEnabled(@js($menuPerms)) + '/' + {{ count($menuPerms) }}"></span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </aside>

                {{-- RIGHT PANEL: ACTIVE MENU PERMISSIONS --}}
                <div class="flex-1 flex flex-col md:h-[560px] min-w-0 bg-slate-50/40">
                    {{-- Panel Header --}}
                    <div class="px-4 py-2.5 bg-white border-b border-slate-200 flex items-center justify-between gap-2 flex-shrink-0">
                        <div class="min-w-0">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800 truncate" x-text="currentPanelLabel"></h2>
                            <p class="text-[11px] text-slate-500">
                                <span class="font-mono font-semibold text-cyan-700" x-text="currentPanelEnabledCount"></span>
                                /
                                <span class="font-mono" x-text="currentPanelTotalCount"></span>
                                {{ __('permissions enabled in this module') }}
                            </p>
                        </div>
                        @if(!$isLockedAdmin)
                            <button type="button"
                                    @click="toggleCurrentPanel()"
                                    class="h-[30px] px-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold whitespace-nowrap transition cursor-pointer">
                                <i class="fas fa-check-square text-cyan-600 mr-1"></i>{{ __('Toggle All') }}
                            </button>
                        @endif
                    </div>

                    {{-- Panel Body --}}
                    <div class="rp-panel-body flex-1 overflow-y-auto p-3 sm:p-4 space-y-2">
                        @foreach($navSections as $sIdx => $section)
                            @foreach($section['items'] as $iIdx => $menuItem)
                                @php
                                    $menuId = $sIdx . '_' . $iIdx;
                                    $menuPerms = $menuItem['permissions'];
                                @endphp
                                <div x-show="activeMenuId === '{{ $menuId }}'" x-cloak class="space-y-1.5">
                                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/80 mb-2">
                                        <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                                            <i class="fas fa-key text-cyan-600"></i>
                                            <span>{{ __($menuItem['label']) }}</span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[10px]">
                                            {{ count($menuPerms) }} {{ __('keys') }}
                                        </span>
                                    </div>

                                    @foreach($menuPerms as $permName)
                                        @php
                                            $perm = $permLookup->get($permName);
                                            if (!$perm) continue;
                                            $parts = explode('.', $permName);
                                            $suffix = strtolower(end($parts));
                                            if (in_array($suffix, ['view', 'revenue', 'collection', 'mrtg', 'btrc', 'inventory', 'attendance', 'audit_logs', 'logs', 'commissions', 'online', 'analytics', 'zones', 'routers', 'radius', 'packages', 'olts_onus', 'ip_pools', 'queues', 'vlans', 'map', 'subscriptions', 'capacity', 'ledger', 'invoices', 'payments', 'collector_reports', 'cash_handover', 'wholesale', 'gateways', 'expenses', 'sla', 'profile', 'sms_gateway', 'automation', 'backup', 'permissions_view', 'roles_view'], true)) {
                                                $abClass = 'bg-cyan-50 text-cyan-700 border-cyan-200';
                                            } elseif (in_array($suffix, ['create', 'add', 'pay', 'import', 'invoices_create', 'tickets_create'], true)) {
                                                $abClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                            } elseif (in_array($suffix, ['delete', 'disconnect_user', 'purge', 'invoices_delete', 'audit_manage'], true)) {
                                                $abClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                            } elseif (in_array($suffix, ['edit', 'update', 'manage', 'configure', 'status_toggle', 'collect', 'wallet', 'recharge', 'portal', 'billing', 'bandwidth', 'reboot', 'rbac', 'catchup', 'payments_approve', 'handover_approve', 'gateways_manage', 'expenses_manage', 'tickets_manage', 'profile_edit', 'sms_manage', 'automation_manage', 'backup_manage', 'permissions_manage', 'roles_manage', 'assignments_manage', 'field_jobs', 'installations', 'escalations'], true)) {
                                                $abClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                            } elseif (in_array($suffix, ['export', 'print', 'radius_export', 'radius_diagnose'], true)) {
                                                $abClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                            } else {
                                                $abClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                            }
                                            $abLabel = strtoupper(str_replace('_', ' ', $suffix));
                                            $searchable = mb_strtolower($permName . ' ' . ($perm->description ?? '') . ' ' . __($perm->description ?? '') . ' ' . $menuItem['label'] . ' ' . __($menuItem['label']));
                                        @endphp
                                        <label x-show="!filterText || @js($searchable).includes(filterText.toLowerCase())"
                                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg border transition select-none"
                                               :class="[
                                                   isLocked ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer',
                                                   isChanged(@js($permName))
                                                       ? 'bg-amber-50/80 border-amber-300'
                                                       : (selected.includes(@js($permName))
                                                           ? 'bg-emerald-50/70 border-emerald-200'
                                                           : 'bg-white border-slate-200 hover:border-cyan-300 hover:bg-cyan-50/20')
                                               ]">
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold border uppercase tracking-wide min-w-[68px] text-center flex-shrink-0 {{ $abClass }}">
                                                {{ $abLabel }}
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 font-mono text-[11px] font-semibold">
                                                        {{ $permName }}
                                                    </span>
                                                    <span x-show="isChanged(@js($permName))" x-cloak class="text-[10px] font-bold text-amber-600">● {{ __('Modified') }}</span>
                                                </div>
                                                <div class="text-[11px] text-slate-600 mt-0.5">{{ __($perm->description ?? '') }}</div>
                                            </div>
                                            <input type="checkbox"
                                                   value="{{ $permName }}"
                                                   x-model="selected"
                                                   @disabled($isLockedAdmin)
                                                   class="w-4 h-4 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 flex-shrink-0">
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- BOTTOM SAVE BAR --}}
            <div class="bg-white p-2.5 sm:px-4 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-2">
                <div class="text-xs text-slate-600 flex items-center gap-2 flex-wrap">
                    <i class="fas fa-circle-info text-slate-400"></i>
                    <span>{{ __('Changes take effect immediately for active users on next request.') }}</span>
                    <span x-show="dirtyCount > 0" x-cloak class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-semibold text-[11px]">
                        <span x-text="dirtyCount"></span> {{ __('unsaved changes') }}
                    </span>
                </div>
                @if(!$isLockedAdmin)
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                        <a href="{{ route('tenant.settings.rbac') }}"
                           class="h-[34px] px-3.5 rounded-lg border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center">
                            {{ __('Back to Roles') }}
                        </a>
                        <button type="button"
                                @click="confirmSave()"
                                class="h-[34px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fas fa-floppy-disk text-xs"></i>
                            <span>{{ __('Save Permissions for :name', ['name' => __($selectedRole->display_name)]) }}</span>
                        </button>
                    </div>
                @endif
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function splitRoleMatrixManager(initialSelected, isLocked, navSections, roleLabel) {
        const allCatalogKeys = @json($permLookup->keys()->values()->all());
        const initialList = Array.isArray(initialSelected) ? [...initialSelected] : [];
        const menuMap = {};
        let firstMenuId = null;

        navSections.forEach((sec, sIdx) => {
            (sec.items || []).forEach((item, iIdx) => {
                const id = `${sIdx}_${iIdx}`;
                if (firstMenuId === null) firstMenuId = id;
                menuMap[id] = {
                    label: item.label,
                    permissions: item.permissions || []
                };
            });
        });

        return {
            selected: [...initialList],
            original: new Set(initialList),
            isLocked: Boolean(isLocked),
            isSubmitting: false,
            filterText: '',
            activeMenuId: firstMenuId || '0_0',
            collapsedSections: {},

            get dirtyCount() {
                const selSet = new Set(this.selected);
                let diff = 0;
                allCatalogKeys.forEach((k) => {
                    if (selSet.has(k) !== this.original.has(k)) {
                        diff++;
                    }
                });
                return diff;
            },

            get currentPanelLabel() {
                return menuMap[this.activeMenuId]?.label || '';
            },

            get currentPanelPerms() {
                return menuMap[this.activeMenuId]?.permissions || [];
            },

            get currentPanelTotalCount() {
                return this.currentPanelPerms.length;
            },

            get currentPanelEnabledCount() {
                return this.countEnabled(this.currentPanelPerms);
            },

            toggleSection(key) {
                this.collapsedSections[key] = !this.collapsedSections[key];
            },

            countEnabled(perms) {
                if (!Array.isArray(perms)) return 0;
                return perms.filter((p) => this.selected.includes(p)).length;
            },

            isChanged(perm) {
                if (this.isLocked) return false;
                return this.selected.includes(perm) !== this.original.has(perm);
            },

            toggleCurrentPanel() {
                if (this.isLocked) return;
                const keys = this.currentPanelPerms;
                const allChecked = keys.length > 0 && keys.every((k) => this.selected.includes(k));
                if (allChecked) {
                    this.selected = this.selected.filter((k) => !keys.includes(k));
                } else {
                    this.selected = Array.from(new Set([...this.selected, ...keys]));
                }
            },

            bulkAll() {
                if (this.isLocked) return;
                this.selected = [...allCatalogKeys];
            },

            bulkNone() {
                if (this.isLocked) return;
                this.selected = [];
            },

            confirmSave() {
                if (this.isLocked) return;
                const form = document.getElementById('roleAssignmentForm');
                if (!form) return;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: @js(__('Save Permissions?')),
                        html: `<div class="text-xs text-slate-600">${@js(__('Update permissions for'))} <strong>${roleLabel}</strong>.<br><strong>${this.selected.length}</strong> ${@js(__('permissions will be active. Changes take effect immediately.'))}</div>`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: @js(__('Yes, Save')),
                        cancelButtonText: @js(__('Cancel')),
                        customClass: {
                            confirmButton: 'bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer',
                            cancelButton: 'bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs px-4 py-2 rounded-lg ml-2 cursor-pointer'
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.isSubmitting = true;
                            form.submit();
                        }
                    });
                } else {
                    this.isSubmitting = true;
                    form.submit();
                }
            }
        };
    }
</script>
@endpush
