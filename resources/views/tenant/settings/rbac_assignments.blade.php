@extends('tenant.layouts.app')

@section('title', __('Role–Permission Assignment') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    .rp-sidebar::-webkit-scrollbar,
    .rp-panel-body::-webkit-scrollbar {
        width: 5px;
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
    $canEdit = !empty($canEditAssignments) && $selectedRole && !$isLockedAdmin;
    $totalCatalogCount = $permLookup->count();

    // Build flat searchable index of permissions per menu item + read-only preset keys
    $readonlyKeys = $permLookup->keys()->filter(function ($key) {
        $parts = explode('.', (string) $key);
        $suffix = strtolower(end($parts));
        return $suffix === 'access'
            || str_ends_with($suffix, '_access')
            || $suffix === 'view'
            || str_ends_with($suffix, '_view');
    })->values()->all();
@endphp

<div class="space-y-3"
     x-data="splitRoleMatrixManager(
         @js($selectedPermissions),
         @js(!$canEdit),
         @js($navSections),
         @js($selectedRole ? __($selectedRole->display_name) : ''),
         @js($rolesPermissionMap ?? []),
         @js($readonlyKeys),
         @js($selectedRole ? (string) $selectedRole->id : '')
     )"
     @beforeunload.window="if (dirtyCount > 0 && !isSubmitting) { $event.preventDefault(); $event.returnValue = ''; }">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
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
            @if($canEdit)
                <button type="button"
                        @click="confirmSave()"
                        :disabled="isSubmitting"
                        :class="isSubmitting ? 'opacity-70 cursor-wait' : ''"
                        class="h-[32px] sm:h-[34px] py-0 px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas text-[11px] sm:text-xs" :class="isSubmitting ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span class="truncate" x-text="isSubmitting ? @js(__('Saving...')) : @js(__('Save Changes'))">{{ __('Save Changes') }}</span>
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

    {{-- 2. KPI SUMMARY STRIP (6 Cards - AGENTS.md Section 4) --}}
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

    {{-- 3. SMART ROLE WORKBENCH TOOLBAR --}}
    <div class="bg-white p-2.5 rounded-md border border-slate-200 shadow-2xs space-y-2">
        {{-- Tier 1: Target Role Picker + Copy From Role + Lock/Mode Banner --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1 min-w-0">
                <form method="GET" action="{{ route('tenant.settings.rbac.assignments') }}" class="flex items-center gap-2 flex-1 sm:flex-initial min-w-0">
                    <label for="role-assignment-select" class="text-[11px] font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap flex items-center gap-1">
                        <i class="fas fa-id-badge text-cyan-600"></i>
                        <span class="hidden sm:inline">{{ __('Role') }}:</span>
                    </label>
                    <select id="role-assignment-select"
                            name="role_id"
                            onchange="this.form.submit()"
                            class="w-full sm:w-64 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ $selectedRole && $selectedRole->id === $r->id ? 'selected' : '' }}>
                                {{ __($r->display_name) }} ({{ $r->name }}) — {{ $r->status === 'active' ? __('Active') : __('Disabled') }}
                            </option>
                        @endforeach
                    </select>
                </form>

                @if($selectedRole)
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $selectedRole->is_system ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                            {{ $selectedRole->is_system ? __('System Role') : __('Custom Role') }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $selectedRole->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                            {{ $selectedRole->status === 'active' ? __('Active') : __('Disabled') }}
                        </span>
                    </div>
                @endif
            </div>

            @if($canEdit)
                <div class="flex flex-wrap items-center gap-1.5">
                    {{-- Copy Permissions From Existing Role --}}
                    <div class="flex items-center gap-1.5 flex-1 sm:flex-initial">
                        <select aria-label="{{ __('Copy permissions from role') }}"
                                @change="if ($event.target.value) { copyFromRole($event.target.value); $event.target.value = ''; }"
                                class="w-full sm:w-44 h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('Copy from Role...') }}</option>
                            @foreach($roles as $r)
                                @if(!$selectedRole || $r->id !== $selectedRole->id)
                                    <option value="{{ $r->id }}">{{ __($r->display_name) }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <button type="button" @click="applyReadOnlyPreset()" title="{{ __('Select only View & Access permissions') }}"
                            class="h-[34px] px-2.5 rounded-lg bg-violet-50 hover:bg-violet-100 text-violet-700 text-xs font-semibold border border-violet-200 transition cursor-pointer whitespace-nowrap flex items-center gap-1">
                        <i class="fas fa-eye text-[10px]"></i>
                        <span>{{ __('View Only') }}</span>
                    </button>

                    <button type="button" @click="bulkAll()"
                            class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap flex items-center gap-1">
                        <i class="fas fa-check-double text-cyan-600 text-[10px]"></i>
                        <span>{{ __('All') }}</span>
                    </button>

                    <button type="button" @click="bulkNone()"
                            class="h-[34px] px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition cursor-pointer whitespace-nowrap flex items-center gap-1">
                        <i class="fas fa-xmark text-rose-500 text-[10px]"></i>
                        <span>{{ __('None') }}</span>
                    </button>

                    <button type="button" x-show="dirtyCount > 0" x-cloak @click="revertChanges()"
                            class="h-[34px] px-2.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-semibold border border-amber-200 transition cursor-pointer whitespace-nowrap flex items-center gap-1">
                        <i class="fas fa-rotate-left text-[10px]"></i>
                        <span>{{ __('Revert') }}</span>
                    </button>
                </div>
            @elseif($isLockedAdmin)
                <div class="px-3 py-1.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 text-xs flex items-center gap-2">
                    <i class="fas fa-lock text-purple-600 flex-shrink-0"></i>
                    <span>{{ __('Primary ISP Super Admin role automatically holds all permissions across the system and cannot be restricted.') }}</span>
                </div>
            @else
                <div class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 text-xs flex items-center gap-2">
                    <i class="fas fa-eye text-slate-500 flex-shrink-0"></i>
                    <span>{{ __('Read-only mode: you do not have permission to modify role assignments.') }}</span>
                </div>
            @endif
        </div>

        {{-- Tier 2: Global Live Search & View Mode Pills --}}
        <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none transition-colors"
                   :class="filterText ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search"
                       x-model="filterText"
                       @input.debounce.120ms="syncActiveMenuOnSearch()"
                       aria-label="{{ __('Search permissions across all modules') }}"
                       placeholder="{{ __('Search any permission key, module, or action (e.g. mikrotik, invoice, export)...') }}"
                       class="w-full h-[34px] pl-8 pr-8 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <button type="button"
                        x-show="filterText && filterText.length > 0"
                        x-cloak
                        @click="filterText = ''"
                        aria-label="{{ __('Clear Search') }}"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>

            <div class="grid grid-cols-3 sm:flex items-center gap-1.5 flex-shrink-0">
                <button type="button"
                        @click="viewFilter = 'all'"
                        :class="viewFilter === 'all' ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                        class="h-[34px] px-2.5 rounded-lg border text-xs font-semibold transition cursor-pointer whitespace-nowrap flex items-center justify-center gap-1">
                    <span>{{ __('All') }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono"
                          :class="viewFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">{{ $totalCatalogCount }}</span>
                </button>

                <button type="button"
                        @click="viewFilter = (viewFilter === 'enabled' ? 'all' : 'enabled'); syncActiveMenuOnSearch()"
                        :class="viewFilter === 'enabled' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                        class="h-[34px] px-2.5 rounded-lg border text-xs font-semibold transition cursor-pointer whitespace-nowrap flex items-center justify-center gap-1">
                    <span>{{ __('Active') }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono"
                          :class="viewFilter === 'enabled' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700'"
                          x-text="selected.length"></span>
                </button>

                <button type="button"
                        @click="viewFilter = (viewFilter === 'modified' ? 'all' : 'modified'); syncActiveMenuOnSearch()"
                        :class="viewFilter === 'modified' ? 'bg-amber-600 text-white border-amber-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                        class="h-[34px] px-2.5 rounded-lg border text-xs font-semibold transition cursor-pointer whitespace-nowrap flex items-center justify-center gap-1">
                    <span>{{ __('Modified') }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono"
                          :class="viewFilter === 'modified' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                          x-text="dirtyCount"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- 4. SPLIT-PANEL SIDEBAR-MAPPED PERMISSION MATRIX --}}
    @if($selectedRole)
        <form id="roleAssignmentForm"
              method="POST"
              action="{{ route('tenant.settings.rbac.assignments.update', $selectedRole->id) }}"
              @submit.prevent="confirmSave()"
              class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="active_menu" :value="activeMenuId">
            <template x-for="perm in Array.from(new Set(selected))" :key="perm">
                <input type="hidden" name="permissions[]" :value="perm">
            </template>

            <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden flex flex-col md:flex-row">

                {{-- MOBILE MODULE SWITCHER (< md) --}}
                <div class="md:hidden p-2 bg-slate-50 border-b border-slate-200 flex items-center gap-1.5">
                    <button type="button"
                            @click="stepModule(-1)"
                            aria-label="{{ __('Previous Module') }}"
                            class="w-9 h-[34px] rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 flex items-center justify-center flex-shrink-0 cursor-pointer">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>

                    <select x-model="activeMenuId"
                            aria-label="{{ __('Select Module') }}"
                            class="flex-1 min-w-0 h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                        @foreach($navSections as $sIdx => $section)
                            <optgroup label="{{ __($section['title']) }}">
                                @foreach($section['items'] as $iIdx => $menuItem)
                                    @php $menuId = $sIdx . '_' . $iIdx; @endphp
                                    <option value="{{ $menuId }}"
                                            x-text="@js(__($menuItem['label'])) + ' (' + countEnabled(@js($menuItem['permissions'])) + '/{{ count($menuItem['permissions']) }})'"></option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>

                    <button type="button"
                            @click="stepModule(1)"
                            aria-label="{{ __('Next Module') }}"
                            class="w-9 h-[34px] rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 flex items-center justify-center flex-shrink-0 cursor-pointer">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                </div>

                {{-- DESKTOP LEFT SIDEBAR: SIDEBAR MENU SECTIONS & ITEMS --}}
                <aside class="rp-sidebar hidden md:block md:w-64 lg:w-72 md:h-[580px] overflow-y-auto bg-slate-50 border-r border-slate-200 flex-shrink-0">
                    <div class="px-3 py-1.5 bg-white border-b border-slate-200 flex items-center justify-between sticky top-0 z-10">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Modules') }}</span>
                        <button type="button"
                                @click="toggleAllSections()"
                                class="text-[10px] font-semibold text-cyan-600 hover:text-cyan-800 cursor-pointer flex items-center gap-1">
                            <i class="fas" :class="allSectionsCollapsed ? 'fa-angles-down' : 'fa-angles-up'"></i>
                            <span x-text="allSectionsCollapsed ? @js(__('Expand All')) : @js(__('Collapse All'))"></span>
                        </button>
                    </div>
                    @foreach($navSections as $sIdx => $section)
                        @php
                            $secKey = 'sec_' . $sIdx;
                            $sectionAllPerms = collect($section['items'])->pluck('permissions')->flatten()->unique()->values()->all();
                        @endphp
                        <div class="border-b border-slate-200/70 last:border-b-0"
                             x-show="sectionHasVisibleItems('{{ $sIdx }}')">
                            <div class="px-3 py-2 flex items-center justify-between bg-slate-100/80 gap-1.5">
                                <button type="button"
                                        @click="toggleSection('{{ $secKey }}')"
                                        class="flex-1 min-w-0 flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-600 hover:text-slate-900 cursor-pointer text-left">
                                    <i class="fas fa-chevron-down text-[9px] text-slate-400 transition-transform flex-shrink-0"
                                       :class="isSectionCollapsed('{{ $secKey }}') ? '-rotate-90' : ''"></i>
                                    <i class="{{ $section['icon'] }} text-cyan-600 text-[10px] flex-shrink-0"></i>
                                    <span class="truncate">{{ __($section['title']) }}</span>
                                </button>

                                @if($canEdit)
                                    <button type="button"
                                            @click="toggleSectionPermissions(@js($sectionAllPerms))"
                                            :title="areAllEnabled(@js($sectionAllPerms)) ? @js(__('Clear section')) : @js(__('Select entire section'))"
                                            class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold border transition cursor-pointer flex-shrink-0"
                                            :class="areAllEnabled(@js($sectionAllPerms))
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200'
                                                : 'bg-white text-slate-600 border-slate-200 hover:bg-cyan-50 hover:text-cyan-700 hover:border-cyan-200'"
                                            x-text="countEnabled(@js($sectionAllPerms)) + '/' + {{ count($sectionAllPerms) }}"></button>
                                @endif
                            </div>

                            <div x-show="!isSectionCollapsed('{{ $secKey }}')" x-cloak class="py-1">
                                @foreach($section['items'] as $iIdx => $menuItem)
                                    @php
                                        $menuId = $sIdx . '_' . $iIdx;
                                        $menuPerms = $menuItem['permissions'];
                                    @endphp
                                    <button type="button"
                                            x-show="menuMatchesFilter('{{ $menuId }}')"
                                            @click="activeMenuId = '{{ $menuId }}'"
                                            class="w-full px-3.5 py-1.5 text-left text-xs flex items-center justify-between gap-2 border-l-3 transition cursor-pointer"
                                            :class="activeMenuId === '{{ $menuId }}'
                                                ? 'bg-cyan-50/90 border-l-cyan-600 text-cyan-800 font-semibold'
                                                : 'border-l-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900'">
                                        <span class="flex items-center gap-1.5 min-w-0">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                  :class="countEnabled(@js($menuPerms)) === {{ count($menuPerms) }}
                                                      ? 'bg-emerald-500'
                                                      : (countEnabled(@js($menuPerms)) > 0 ? 'bg-cyan-500' : 'bg-slate-300')"></span>
                                            <span class="truncate">{{ __($menuItem['label']) }}</span>
                                        </span>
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
                <div class="flex-1 flex flex-col md:h-[580px] min-w-0 bg-slate-50/40">
                    {{-- Panel Header --}}
                    <div class="px-3.5 py-2.5 bg-white border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 flex-shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <h2 class="text-xs sm:text-sm font-bold text-slate-800 truncate" x-text="currentPanelLabel"></h2>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-cyan-50 text-cyan-700 border border-cyan-200 flex-shrink-0">
                                    <span x-text="currentPanelEnabledCount"></span>/<span x-text="currentPanelTotalCount"></span>
                                </span>
                            </div>
                            <div class="mt-1.5 flex items-center gap-2">
                                <div class="flex-1 max-w-xs h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-cyan-600 transition-all duration-200 rounded-full"
                                         :style="'width: ' + (currentPanelTotalCount > 0 ? Math.round((currentPanelEnabledCount / currentPanelTotalCount) * 100) : 0) + '%'"></div>
                                </div>
                                <span class="text-[10.5px] font-mono text-slate-500"
                                      x-text="(currentPanelTotalCount > 0 ? Math.round((currentPanelEnabledCount / currentPanelTotalCount) * 100) : 0) + '%'"></span>
                            </div>
                        </div>

                        @if($canEdit)
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <button type="button"
                                        @click="toggleCurrentPanel()"
                                        class="h-[32px] px-3 rounded-lg border text-xs font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5"
                                        :class="currentPanelTotalCount > 0 && currentPanelEnabledCount === currentPanelTotalCount
                                            ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200'
                                            : 'bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border-cyan-200'">
                                    <i class="fas" :class="currentPanelTotalCount > 0 && currentPanelEnabledCount === currentPanelTotalCount ? 'fa-square-minus' : 'fa-check-square'"></i>
                                    <span x-text="currentPanelTotalCount > 0 && currentPanelEnabledCount === currentPanelTotalCount ? @js(__('Clear Module')) : @js(__('Select All in Module'))"></span>
                                </button>
                            </div>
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
                                <div x-show="activeMenuId === '{{ $menuId }}'" x-cloak class="space-y-2">
                                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/80 mb-2">
                                        <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                                            <i class="fas fa-key text-cyan-600"></i>
                                            <span>{{ __($section['title']) }} / {{ __($menuItem['label']) }}</span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[10px]">
                                            {{ count($menuPerms) }} {{ __('keys') }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-2">
                                        @foreach($menuPerms as $permName)
                                            @php
                                                $perm = $permLookup->get($permName);
                                                if (!$perm) continue;
                                                $parts = explode('.', $permName);
                                                $suffix = strtolower(end($parts));
                                                if ($suffix === 'access' || str_ends_with($suffix, '_access')) {
                                                    $abClass = 'bg-violet-50 text-violet-700 border-violet-200';
                                                } elseif ($suffix === 'view' || str_ends_with($suffix, '_view') || in_array($suffix, ['revenue', 'collection', 'mrtg', 'btrc', 'inventory', 'attendance', 'audit_logs', 'logs', 'commissions', 'online', 'analytics', 'zones', 'routers', 'radius', 'packages', 'olts_onus', 'ip_pools', 'queues', 'vlans', 'map', 'subscriptions', 'capacity', 'ledger', 'invoices', 'payments', 'collector_reports', 'cash_handover', 'wholesale', 'gateways', 'expenses', 'sla', 'profile', 'sms_gateway', 'automation', 'backup', 'bandwidth', 'bandwidth_plans', 'recharge', 'tickets', 'field_jobs', 'installations', 'escalations', 'catchup'], true)) {
                                                    $abClass = 'bg-cyan-50 text-cyan-700 border-cyan-200';
                                                } elseif ($suffix === 'create' || str_ends_with($suffix, '_create') || in_array($suffix, ['add', 'pay', 'import', 'zones_import'], true)) {
                                                    $abClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                                } elseif ($suffix === 'delete' || str_ends_with($suffix, '_delete') || in_array($suffix, ['disconnect_user', 'purge', 'audit_manage'], true)) {
                                                    $abClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                                } elseif (str_ends_with($suffix, '_export') || str_ends_with($suffix, '_download') || in_array($suffix, ['export', 'print', 'radius_diagnose'], true)) {
                                                    $abClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                                } else {
                                                    $abClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                                }
                                                $abLabel = strtoupper(str_replace('_', ' ', $suffix));
                                                $searchable = mb_strtolower($permName . ' ' . ($perm->description ?? '') . ' ' . __($perm->description ?? '') . ' ' . $menuItem['label'] . ' ' . __($menuItem['label']) . ' ' . $section['title'] . ' ' . __($section['title']));
                                            @endphp
                                            <label x-show="permMatchesFilter(@js($permName), @js($searchable))"
                                                   class="group flex items-start justify-between gap-2.5 p-2.5 rounded-lg border transition select-none"
                                                   :class="[
                                                       isLocked ? 'opacity-75 cursor-not-allowed' : 'cursor-pointer',
                                                       isChanged(@js($permName))
                                                           ? 'bg-amber-50/80 border-amber-300 shadow-2xs'
                                                           : (selected.includes(@js($permName))
                                                               ? 'bg-emerald-50/60 border-emerald-200 shadow-2xs'
                                                               : 'bg-white border-slate-200 hover:border-cyan-300 hover:bg-cyan-50/20')
                                                   ]">
                                                <div class="min-w-0 flex-1 space-y-1">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold border uppercase tracking-wide {{ $abClass }}">
                                                            {{ $abLabel }}
                                                        </span>
                                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[11px] font-semibold truncate max-w-full">
                                                            {{ $permName }}
                                                        </span>
                                                        <template x-if="isChanged(@js($permName))">
                                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold"
                                                                  :class="selected.includes(@js($permName)) ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                                                  x-text="selected.includes(@js($permName)) ? '+ ' + @js(__('Added')) : '- ' + @js(__('Removed'))"></span>
                                                        </template>
                                                    </div>
                                                    <p class="text-[11px] text-slate-600 leading-snug">{{ __($perm->description ?? '') }}</p>
                                                </div>

                                                {{-- Modern Toggle Switch --}}
                                                <div class="relative inline-flex items-center flex-shrink-0 pt-0.5">
                                                    <input type="checkbox"
                                                           value="{{ $permName }}"
                                                           x-model="selected"
                                                           @disabled(!$canEdit)
                                                           class="sr-only peer">
                                                    <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-focus:ring-2 peer-focus:ring-cyan-300 peer-checked:bg-cyan-600 after:content-[''] after:absolute after:top-[4px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4 peer-checked:after:border-white"></div>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    {{-- Empty State for Filtered Module --}}
                                    <div x-show="currentPanelVisibleCount('{{ $menuId }}') === 0"
                                         x-cloak
                                         class="p-6 text-center bg-white rounded-lg border border-dashed border-slate-200 space-y-2">
                                        <i class="fas fa-filter-circle-xmark text-slate-300 text-xl"></i>
                                        <p class="text-xs text-slate-500">{{ __('No permissions in this module match the active filter.') }}</p>
                                        <button type="button"
                                                @click="filterText = ''; viewFilter = 'all'"
                                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                            {{ __('Clear Filters') }}
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- BOTTOM SAVE & DIFF SUMMARY BAR --}}
            <div class="bg-white p-2.5 sm:px-4 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2">
                <div class="text-xs text-slate-600 flex items-center gap-2 flex-wrap">
                    <i class="fas fa-circle-info text-cyan-600"></i>
                    <span>{{ __('Changes take effect immediately for active users on next request.') }}</span>
                    <template x-if="dirtyCount > 0">
                        <div class="flex items-center gap-1.5">
                            <span x-show="addedCount > 0" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-bold text-[11px]"
                                  x-text="'+' + addedCount + ' ' + @js(__('added'))"></span>
                            <span x-show="removedCount > 0" class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-mono font-bold text-[11px]"
                                  x-text="'-' + removedCount + ' ' + @js(__('removed'))"></span>
                        </div>
                    </template>
                </div>

                @if($canEdit)
                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 flex-shrink-0">
                        <a href="{{ route('tenant.settings.rbac') }}"
                           class="h-[34px] px-3.5 rounded-lg border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center whitespace-nowrap">
                            {{ __('Back to Roles') }}
                        </a>
                        <button type="button"
                                @click="confirmSave()"
                                :disabled="isSubmitting"
                                :class="isSubmitting ? 'opacity-70 cursor-wait' : ''"
                                class="h-[34px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                            <i class="fas text-xs" :class="isSubmitting ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                            <span class="truncate" x-text="isSubmitting ? @js(__('Saving...')) : @js(__('Save Permissions for :name', ['name' => __($selectedRole->display_name)]))">{{ __('Save Permissions for :name', ['name' => __($selectedRole->display_name)]) }}</span>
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
    function splitRoleMatrixManager(initialSelected, isLocked, navSections, roleLabel, rolesPermissionMap, readonlyKeys, selectedRoleId) {
        const allCatalogKeys = @json($permLookup->keys()->values()->all());
        const validCatalogSet = new Set(allCatalogKeys);
        const permSearchMap = @json($permLookup->map(fn ($p) => mb_strtolower($p->name . ' ' . ($p->description ?? '') . ' ' . __($p->description ?? '')))->all());
        const initialList = Array.isArray(initialSelected)
            ? Array.from(new Set(initialSelected.filter((k) => validCatalogSet.has(k))))
            : [];
        const menuMap = {};
        const menuOrder = [];
        const sectionMenus = {};
        const initialCollapsed = {};
        let firstMenuId = null;

        navSections.forEach((sec, sIdx) => {
            sectionMenus[String(sIdx)] = [];
            initialCollapsed[`sec_${sIdx}`] = true;
            (sec.items || []).forEach((item, iIdx) => {
                const id = `${sIdx}_${iIdx}`;
                if (firstMenuId === null) firstMenuId = id;
                const perms = (item.permissions || []).filter((p) => Object.prototype.hasOwnProperty.call(permSearchMap, p));
                const metaText = ((item.label || '') + ' ' + (sec.title || '')).toLowerCase();
                menuMap[id] = {
                    label: item.label,
                    permissions: perms,
                    metaText: metaText,
                    sectionKey: `sec_${sIdx}`
                };
                menuOrder.push(id);
                sectionMenus[String(sIdx)].push(id);
            });
        });

        const urlMenu = new URLSearchParams(window.location.search).get('menu');
        const initialMenuId = (urlMenu && Object.prototype.hasOwnProperty.call(menuMap, urlMenu))
            ? urlMenu
            : (firstMenuId || '0_0');

        if (urlMenu && menuMap[initialMenuId]?.sectionKey) {
            initialCollapsed[menuMap[initialMenuId].sectionKey] = false;
        }

        return {
            selected: [...initialList],
            original: new Set(initialList),
            isLocked: Boolean(isLocked),
            isSubmitting: false,
            filterText: '',
            viewFilter: 'all',
            activeMenuId: initialMenuId,
            collapsedSections: initialCollapsed,

            init() {
                this.$watch('activeMenuId', (val) => {
                    if (!val) return;
                    const url = new URL(window.location.href);
                    url.searchParams.set('menu', val);
                    window.history.replaceState({}, '', url.toString());
                });
            },

            get addedCount() {
                const selSet = new Set(this.selected);
                let count = 0;
                allCatalogKeys.forEach((k) => {
                    if (selSet.has(k) && !this.original.has(k)) count++;
                });
                return count;
            },

            get removedCount() {
                const selSet = new Set(this.selected);
                let count = 0;
                allCatalogKeys.forEach((k) => {
                    if (!selSet.has(k) && this.original.has(k)) count++;
                });
                return count;
            },

            get dirtyCount() {
                return this.addedCount + this.removedCount;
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

            get allSectionsCollapsed() {
                return Object.values(this.collapsedSections).every((v) => Boolean(v));
            },

            isSectionCollapsed(key) {
                if (this.filterText.trim() !== '' || this.viewFilter !== 'all') {
                    return false;
                }
                return Boolean(this.collapsedSections[key]);
            },

            toggleSection(key) {
                this.collapsedSections[key] = !this.collapsedSections[key];
            },

            toggleAllSections() {
                const nextCollapsed = !this.allSectionsCollapsed;
                Object.keys(this.collapsedSections).forEach((k) => {
                    this.collapsedSections[k] = nextCollapsed;
                });
            },

            countEnabled(perms) {
                if (!Array.isArray(perms)) return 0;
                return perms.filter((p) => this.selected.includes(p)).length;
            },

            areAllEnabled(perms) {
                return Array.isArray(perms) && perms.length > 0 && perms.every((p) => this.selected.includes(p));
            },

            isChanged(perm) {
                if (this.isLocked) return false;
                return this.selected.includes(perm) !== this.original.has(perm);
            },

            permMatchesFilter(permName, searchableText) {
                if (this.viewFilter === 'enabled' && !this.selected.includes(permName)) {
                    return false;
                }
                if (this.viewFilter === 'modified' && !this.isChanged(permName)) {
                    return false;
                }
                const q = this.filterText.trim().toLowerCase();
                if (!q) return true;
                const hay = searchableText || permSearchMap[permName] || permName.toLowerCase();
                return hay.includes(q);
            },

            currentPanelVisibleCount(menuId) {
                const entry = menuMap[menuId];
                if (!entry) return 0;
                const q = this.filterText.trim().toLowerCase();
                return entry.permissions.filter((p) => {
                    const text = (permSearchMap[p] || p.toLowerCase()) + ' ' + entry.metaText;
                    return this.permMatchesFilter(p, text);
                }).length;
            },

            menuMatchesFilter(menuId) {
                if (!this.filterText.trim() && this.viewFilter === 'all') return true;
                return this.currentPanelVisibleCount(menuId) > 0;
            },

            sectionHasVisibleItems(sIdx) {
                const ids = sectionMenus[String(sIdx)] || [];
                return ids.some((id) => this.menuMatchesFilter(id));
            },

            syncActiveMenuOnSearch() {
                if (this.currentPanelVisibleCount(this.activeMenuId) > 0) return;
                const firstMatch = menuOrder.find((id) => this.menuMatchesFilter(id));
                if (firstMatch) {
                    this.activeMenuId = firstMatch;
                }
            },

            stepModule(delta) {
                const idx = menuOrder.indexOf(this.activeMenuId);
                if (idx === -1 || menuOrder.length === 0) return;
                const nextIdx = (idx + delta + menuOrder.length) % menuOrder.length;
                this.activeMenuId = menuOrder[nextIdx];
            },

            toggleSectionPermissions(perms) {
                if (this.isLocked || !Array.isArray(perms)) return;
                if (this.areAllEnabled(perms)) {
                    this.selected = this.selected.filter((k) => !perms.includes(k));
                } else {
                    this.selected = Array.from(new Set([...this.selected, ...perms]));
                }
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

            copyFromRole(roleId) {
                if (this.isLocked) return;
                const source = rolesPermissionMap[String(roleId)];
                if (!Array.isArray(source)) return;
                const validSet = new Set(allCatalogKeys);
                this.selected = Array.from(new Set(source.filter((k) => validSet.has(k))));
            },

            applyReadOnlyPreset() {
                if (this.isLocked) return;
                const validSet = new Set(allCatalogKeys);
                this.selected = Array.from(new Set((readonlyKeys || []).filter((k) => validSet.has(k))));
            },

            revertChanges() {
                if (this.isLocked) return;
                this.selected = Array.from(this.original);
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
                if (this.isLocked || this.isSubmitting) return;
                const form = document.getElementById('roleAssignmentForm');
                if (!form) return;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: @js(__('Save Permissions?')),
                        html: `<div class="text-xs text-slate-600 space-y-1.5">
                            <div>${@js(__('Update permissions for'))} <strong>${roleLabel}</strong>.</div>
                            <div class="flex items-center justify-center gap-2 pt-1">
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-bold">+${this.addedCount} ${@js(__('added'))}</span>
                                <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-mono font-bold">-${this.removedCount} ${@js(__('removed'))}</span>
                                <span class="px-2 py-0.5 rounded bg-cyan-50 text-cyan-700 border border-cyan-200 font-mono font-bold">${this.selected.length} ${@js(__('active'))}</span>
                            </div>
                        </div>`,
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
                            this.submitSave(form);
                        }
                    });
                } else {
                    this.submitSave(form);
                }
            },

            async submitSave(form) {
                if (this.isLocked || this.isSubmitting) return;
                this.isSubmitting = true;

                const uniqueSelected = Array.from(new Set(this.selected.filter((k) => validCatalogSet.has(k))));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || form.querySelector('input[name="_token"]')?.value
                    || '';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-HTTP-Method-Override': 'PUT',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            _method: 'PUT',
                            permissions: uniqueSelected,
                            active_menu: this.activeMenuId
                        })
                    });

                    let data = null;
                    const contentType = response.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        data = await response.json();
                    }

                    if (!response.ok || !data || data.success === false) {
                        const errMsg = data?.message
                            || (data?.errors ? Object.values(data.errors).flat().join(' ') : '')
                            || @js(__('Failed to save permissions. Please try again.'));
                        this.isSubmitting = false;

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: @js(__('Save Failed')),
                                text: errMsg,
                                customClass: {
                                    confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                                },
                                buttonsStyling: false
                            });
                        } else {
                            alert(errMsg);
                        }
                        return;
                    }

                    const savedPerms = Array.isArray(data.permissions)
                        ? Array.from(new Set(data.permissions.filter((k) => validCatalogSet.has(k))))
                        : uniqueSelected;

                    this.selected = [...savedPerms];
                    this.original = new Set(savedPerms);
                    if (selectedRoleId && rolesPermissionMap) {
                        rolesPermissionMap[String(selectedRoleId)] = [...savedPerms];
                    }
                    this.isSubmitting = false;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || @js(__('Permissions updated successfully.')),
                            showConfirmButton: false,
                            timer: 2600,
                            timerProgressBar: true
                        });
                    }
                } catch (err) {
                    this.isSubmitting = false;
                    const errMsg = @js(__('Network or session error while saving. Your selections are preserved — please retry.'));
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: @js(__('Error')),
                            text: errMsg,
                            customClass: {
                                confirmButton: 'bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-lg cursor-pointer'
                            },
                            buttonsStyling: false
                        });
                    } else {
                        alert(errMsg);
                    }
                }
            }
        };
    }
</script>
@endpush
