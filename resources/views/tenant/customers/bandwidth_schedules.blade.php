@extends('tenant.layouts.app')

@section('title', __('Bandwidth Schedules') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
@php
    $authUser = auth()->user();
    $canManage = $authUser && ($authUser->hasPermission('customers.bandwidth_schedules_manage') || $authUser->hasPermission('customers.bandwidth_schedules'));
    $canDelete = $authUser && ($authUser->hasPermission('customers.bandwidth_schedules_delete') || $authUser->hasPermission('customers.bandwidth_schedules_manage'));
    $activeMoreCount = (request()->filled('package_id') ? 1 : 0) + (!$resellerId && request()->filled('reseller_id') ? 1 : 0);
@endphp

<div class="space-y-3"
     x-data="bandwidthScheduleManager()"
     @scroll.window="closeMenu()"
     @resize.window="closeMenu()"
     @keydown.escape.window="closeMenu(); closeModal();">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-2.5 rounded-md border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-clock"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Bandwidth Schedules') }}</h1>
        </div>

        <div class="grid {{ $canManage ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <a href="{{ route('tenant.customers.online') }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-signal text-emerald-600 text-[11px]"></i>
                <span class="truncate">{{ __('Online Sessions') }}</span>
            </a>
            @if($canManage)
                <button type="button"
                        @click="openCreateModal()"
                        class="h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plus text-[11px]"></i>
                    <span class="truncate">{{ __('Add Schedule') }}</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. Standard 6-Card KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">{{ number_format($stats['total']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-600 border border-slate-200 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-list"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">{{ number_format($stats['active']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-circle-check"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Peak Mode') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 leading-tight block">{{ number_format($stats['peak']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-sun"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Off-Peak Mode') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">{{ number_format($stats['off_peak']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-moon"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Paused') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-600 leading-tight block">{{ number_format($stats['inactive']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-500 border border-slate-200 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-pause"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between min-w-0">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Errors') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block">{{ number_format($stats['errors']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-triangle-exclamation"></i></div>
        </div>
    </div>

    {{-- 3. Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('tenant.customers.bandwidth-schedules')"
        :reset-url="route('tenant.customers.bandwidth-schedules')"
        form-id="bandwidth-schedules-filter"
        :show-more-button="true"
        :show-more-open="$activeMoreCount > 0"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-0 md:min-w-[220px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none"
                   :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="text"
                       name="search"
                       x-model="searchQuery"
                       aria-label="{{ __('Search subscriber') }}"
                       placeholder="{{ __('Search name, username, ID or phone...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden focus:ring-2 focus:ring-cyan-500/20 transition"
                       autocomplete="off">
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 p-0.5 text-xs cursor-pointer"
                        aria-label="{{ __('Clear Search') }}">
                    <i class="fas fa-times-circle" aria-hidden="true"></i>
                </button>
            </div>
            <select name="status" aria-label="{{ __('Status') }}" onchange="this.form.submit()" class="w-full md:w-32 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Paused') }}</option>
                <option value="error" @selected(request('status') === 'error')>{{ __('Errors') }}</option>
            </select>
            <select name="mode" aria-label="{{ __('Current Mode') }}" onchange="this.form.submit()" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                <option value="">{{ __('All Modes') }}</option>
                <option value="peak" @selected(request('mode') === 'peak')>{{ __('Peak Mode') }}</option>
                <option value="off_peak" @selected(request('mode') === 'off_peak')>{{ __('Off-Peak Mode') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Per page') }}" onchange="this.form.submit()" class="w-full md:w-24 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                @foreach([15, 20, 30, 50, 100] as $pp)
                    <option value="{{ $pp }}" @selected((int) $perPage === $pp)>{{ __(':count / page', ['count' => $pp]) }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <select name="package_id" aria-label="{{ __('Package') }}" onchange="this.form.submit()" class="w-full sm:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                <option value="">{{ __('All Packages') }}</option>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
                @endforeach
            </select>
            @if(!$resellerId)
                <select name="reseller_id" aria-label="{{ __('Partner') }}" onchange="this.form.submit()" class="w-full sm:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-md text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                    <option value="">{{ __('All Partners') }}</option>
                    <option value="direct" @selected(request('reseller_id') === 'direct')>{{ __('Direct HQ') }}</option>
                    @foreach($resellers as $r)
                        <option value="{{ $r->id }}" @selected((string) request('reseller_id') === (string) $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            @endif
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. Master Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        <th class="text-center">{{ __('Subscriber') }}</th>
                        <th class="text-center">{{ __('Username') }}</th>
                        <th class="text-center">{{ __('Base Package') }}</th>
                        <th class="text-center">{{ __('Peak Window') }}</th>
                        <th class="text-center">{{ __('Peak Pool') }}</th>
                        <th class="text-center">{{ __('Off-Peak Pool') }}</th>
                        <th class="text-center">{{ __('Days') }}</th>
                        <th class="text-center no-sort">{{ __('Current Mode') }}</th>
                        <th class="text-center">{{ __('Applied Pool') }}</th>
                        <th class="text-center">{{ __('Last Applied') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="w-12 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $idx => $sch)
                        @php
                            $rowPayload = [
                                'id' => $sch->id,
                                'customer_name' => $sch->customer?->name ?? '—',
                                'username' => $sch->customer?->username ?? '—',
                                'peak_package_id' => $sch->peak_package_id,
                                'off_peak_package_id' => $sch->off_peak_package_id,
                                'peak_start_time' => substr((string) $sch->peak_start_time, 0, 5),
                                'peak_end_time' => substr((string) $sch->peak_end_time, 0, 5),
                                'days_of_week' => $sch->days_of_week ?: [],
                                'notes' => $sch->notes ?? '',
                                'is_active' => (bool) $sch->is_active,
                            ];
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $schedules->firstItem() + $idx }}</td>
                            <td class="text-left font-medium text-slate-800 whitespace-nowrap">{{ $sch->customer?->name ?? '—' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $sch->customer?->username ?? '—' }}</td>
                            <td class="text-center text-slate-700 whitespace-nowrap">{{ $sch->customer?->package?->name ?? '—' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ substr((string) $sch->peak_start_time, 0, 5) }}–{{ substr((string) $sch->peak_end_time, 0, 5) }}</td>
                            <td class="text-center text-amber-700 font-semibold whitespace-nowrap">{{ $sch->peakPackage?->name ?? '—' }}</td>
                            <td class="text-center text-cyan-700 font-semibold whitespace-nowrap">{{ $sch->offPeakPackage?->name ?? '—' }}</td>
                            <td class="text-center text-slate-600 whitespace-nowrap">{{ $sch->formattedDays() }}</td>
                            <td class="text-center whitespace-nowrap">
                                @if($sch->current_mode === 'peak')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-amber-50 text-amber-700 border-amber-200">{{ __('Peak') }}</span>
                                @elseif($sch->current_mode === 'off_peak')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-cyan-50 text-cyan-700 border-cyan-200">{{ __('Off-Peak') }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $sch->applied_pool ?? '—' }}</td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $sch->last_applied_at ? $sch->last_applied_at->format('d M, h:i A') : '—' }}</td>
                            <td class="text-center whitespace-nowrap">
                                @if(!$sch->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-slate-100 text-slate-600 border-slate-200">{{ __('Paused') }}</span>
                                @elseif(!empty($sch->last_error))
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-rose-50 text-rose-700 border-rose-200" title="{{ $sch->last_error }}">{{ __('Warning') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200">{{ __('Active') }}</span>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu(@js($rowPayload), $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center py-8 text-xs text-slate-400">{{ __('No bandwidth schedules found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schedules->hasPages())
            <div class="px-3 py-2 bg-slate-50/80 border-t border-slate-200">
                {{ $schedules->links() }}
            </div>
        @endif
    </div>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="activeMenu"
         x-cloak
         @click.away="closeMenu()"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         class="fixed z-50 w-48 bg-white rounded-md shadow-xl border border-slate-200 py-1 text-xs">
        <div class="px-2.5 py-1 border-b border-slate-100 bg-slate-50/70">
            <span class="text-[10px] font-bold font-mono text-slate-600 truncate block" x-text="activeMenu?.username || ''"></span>
        </div>
        @if($canManage)
            <div class="p-1 space-y-0.5">
                <button type="button" @click="applyNow(activeMenu.id); closeMenu();" class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-slate-100 text-slate-700 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-bolt text-[10px] text-cyan-600 w-4 text-center"></i>
                    <span>{{ __('Apply Now') }}</span>
                </button>
                <button type="button" @click="openEditModal(activeMenu); closeMenu();" class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-slate-100 text-slate-700 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-pen text-[10px] text-amber-600 w-4 text-center"></i>
                    <span>{{ __('Edit') }}</span>
                </button>
                <button type="button" @click="toggleActive(activeMenu.id); closeMenu();" class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-slate-100 text-slate-700 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas text-[10px] w-4 text-center" :class="activeMenu?.is_active ? 'fa-pause text-slate-500' : 'fa-play text-emerald-600'"></i>
                    <span x-text="activeMenu?.is_active ? '{{ __('Disable') }}' : '{{ __('Enable') }}'"></span>
                </button>
            </div>
        @endif
        @if($canDelete)
            <div class="p-1 border-t border-slate-100">
                <button type="button" @click="confirmDelete(activeMenu); closeMenu();" class="w-full text-left px-2.5 py-1.5 rounded-md hover:bg-rose-50 text-rose-600 font-medium flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-trash-can text-[10px] w-4 text-center"></i>
                    <span>{{ __('Delete') }}</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Create / Edit Modal (Production-Grade Multi-Scope UI) --}}
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-[2px]"
         @click.self="closeModal()">
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[92vh]">
            {{-- Light Header --}}
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/90 flex items-center justify-between gap-3 flex-shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate" x-text="isEdit ? '{{ __('Edit Bandwidth Schedule') }}' : '{{ __('Add Bandwidth Schedule') }}'"></h3>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <template x-if="!isEdit">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border font-mono"
                              :class="matchedCount > 0 ? 'bg-cyan-50 text-cyan-700 border-cyan-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                              x-text="matchedCount + ' {{ __('active') }}'"></span>
                    </template>
                    <button type="button" @click="closeModal()" class="w-7 h-7 rounded-md hover:bg-slate-200/80 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer transition" aria-label="{{ __('Close') }}">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </div>

            <form @submit.prevent="submitForm()" novalidate class="flex flex-col flex-1 min-h-0">
                <div class="p-4 space-y-3.5 overflow-y-auto text-xs flex-1">

                    {{-- Section 1: Target Audience (Only on Create) --}}
                    <template x-if="!isEdit">
                        <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">{{ __('Target Audience') }} <span class="text-rose-600">*</span></span>
                                <div class="flex items-center gap-2 text-[11px]">
                                    <button type="button" @click="selectAllCurrentTarget()" class="text-cyan-700 hover:underline font-semibold cursor-pointer">{{ __('Select All') }}</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" @click="clearCurrentTarget()" class="text-slate-500 hover:text-rose-600 hover:underline font-medium cursor-pointer">{{ __('Clear') }}</button>
                                </div>
                            </div>

                            {{-- Segmented Scope Selector --}}
                            <div class="grid {{ $resellerId ? 'grid-cols-3' : 'grid-cols-2 sm:grid-cols-4' }} gap-1 p-1 rounded-lg bg-slate-200/60">
                                <button type="button"
                                        @click="switchTargetType('customers')"
                                        :class="form.target_type === 'customers' ? 'bg-white text-cyan-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-800 font-medium'"
                                        class="h-[30px] rounded-md text-[11px] transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                    <i class="fas fa-user text-[10px]"></i>
                                    <span>{{ __('Subscribers') }}</span>
                                </button>
                                <button type="button"
                                        @click="switchTargetType('package')"
                                        :class="form.target_type === 'package' ? 'bg-white text-cyan-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-800 font-medium'"
                                        class="h-[30px] rounded-md text-[11px] transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                    <i class="fas fa-box text-[10px]"></i>
                                    <span>{{ __('By Package') }}</span>
                                </button>
                                <button type="button"
                                        @click="switchTargetType('zone')"
                                        :class="form.target_type === 'zone' ? 'bg-white text-cyan-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-800 font-medium'"
                                        class="h-[30px] rounded-md text-[11px] transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                    <i class="fas fa-map-marker-alt text-[10px]"></i>
                                    <span>{{ __('By Area') }}</span>
                                </button>
                                @if(!$resellerId)
                                    <button type="button"
                                            @click="switchTargetType('reseller')"
                                            :class="form.target_type === 'reseller' ? 'bg-white text-cyan-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-800 font-medium'"
                                            class="h-[30px] rounded-md text-[11px] transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                        <i class="fas fa-store text-[10px]"></i>
                                        <span>{{ __('By Reseller') }}</span>
                                    </button>
                                @endif
                            </div>

                            {{-- Mode 1: Specific Subscribers --}}
                            <div x-show="form.target_type === 'customers'" class="space-y-2">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div class="relative sm:col-span-2">
                                        <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400 pointer-events-none"></i>
                                        <input type="text"
                                               x-model="customerSearch"
                                               placeholder="{{ __('Filter subscribers by name or username...') }}"
                                               class="w-full h-[32px] pl-8 pr-2.5 bg-white border border-slate-200 rounded-md text-xs focus:border-cyan-500 focus:outline-hidden">
                                    </div>
                                    <select x-model="customerPkgFilter" class="w-full h-[32px] px-2 bg-white border border-slate-200 rounded-md text-xs focus:border-cyan-500 focus:outline-hidden">
                                        <option value="">{{ __('All Packages') }}</option>
                                        @foreach($packages as $pkg)
                                            <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="max-h-36 overflow-y-auto border rounded-md bg-white divide-y divide-slate-100"
                                     :class="errors.customer_ids ? 'border-rose-500' : 'border-slate-200'">
                                    <template x-for="c in filteredCustomers" :key="c.id">
                                        <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 hover:bg-cyan-50/40 cursor-pointer">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" :value="c.id" x-model="form.customer_ids" @change="clearError('customer_ids')" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                                <span class="font-mono font-semibold text-slate-800 whitespace-nowrap" x-text="c.username"></span>
                                                <span class="text-slate-500 truncate" x-text="c.name"></span>
                                            </span>
                                            <span class="text-[10px] text-slate-400 whitespace-nowrap flex-shrink-0" x-text="packageName(c.package_id)"></span>
                                        </label>
                                    </template>
                                    <div x-show="filteredCustomers.length === 0" class="py-4 text-center text-slate-400 text-[11px]">{{ __('No matching active subscribers.') }}</div>
                                </div>
                                <p x-show="errors.customer_ids" x-text="errors.customer_ids" class="text-[11px] text-rose-600"></p>
                            </div>

                            {{-- Mode 2: By Package --}}
                            <div x-show="form.target_type === 'package'" x-cloak class="space-y-1.5">
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-1 rounded-md bg-white border"
                                     :class="errors.package_ids ? 'border-rose-500' : 'border-slate-200'">
                                    @foreach($packages as $pkg)
                                        <label class="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-md border transition cursor-pointer"
                                               :class="form.package_ids.includes({{ $pkg->id }}) ? 'bg-cyan-50 border-cyan-300 text-cyan-800 font-semibold' : 'bg-slate-50/70 border-slate-200 text-slate-700 hover:bg-slate-100'">
                                            <span class="flex items-center gap-1.5 min-w-0">
                                                <input type="checkbox" :value="{{ $pkg->id }}" x-model="form.package_ids" @change="clearError('package_ids')" class="rounded border-slate-300 text-cyan-600">
                                                <span class="truncate text-[11px]">{{ $pkg->name }}</span>
                                            </span>
                                            <span class="text-[10px] font-mono text-slate-500 flex-shrink-0" x-text="countByPackage({{ $pkg->id }})"></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p x-show="errors.package_ids" x-text="errors.package_ids" class="text-[11px] text-rose-600"></p>
                            </div>

                            {{-- Mode 3: By Area / Zone --}}
                            <div x-show="form.target_type === 'zone'" x-cloak class="space-y-1.5">
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-36 overflow-y-auto p-1 rounded-md bg-white border"
                                     :class="errors.zone_ids ? 'border-rose-500' : 'border-slate-200'">
                                    @foreach($zones as $z)
                                        <label class="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-md border transition cursor-pointer"
                                               :class="form.zone_ids.includes({{ $z->id }}) ? 'bg-cyan-50 border-cyan-300 text-cyan-800 font-semibold' : 'bg-slate-50/70 border-slate-200 text-slate-700 hover:bg-slate-100'">
                                            <span class="flex items-center gap-1.5 min-w-0">
                                                <input type="checkbox" :value="{{ $z->id }}" x-model="form.zone_ids" @change="clearError('zone_ids')" class="rounded border-slate-300 text-cyan-600">
                                                <span class="truncate text-[11px]">{{ $z->name }}</span>
                                            </span>
                                            <span class="text-[10px] font-mono text-slate-500 flex-shrink-0" x-text="countByZone({{ $z->id }})"></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p x-show="errors.zone_ids" x-text="errors.zone_ids" class="text-[11px] text-rose-600"></p>
                            </div>

                            {{-- Mode 4: By Reseller / Partner --}}
                            @if(!$resellerId)
                                <div x-show="form.target_type === 'reseller'" x-cloak class="space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-32 overflow-y-auto p-1 rounded-md bg-white border"
                                         :class="errors.reseller_ids ? 'border-rose-500' : 'border-slate-200'">
                                        <label class="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-md border transition cursor-pointer"
                                               :class="form.reseller_ids.includes('direct') ? 'bg-cyan-50 border-cyan-300 text-cyan-800 font-semibold' : 'bg-slate-50/70 border-slate-200 text-slate-700 hover:bg-slate-100'">
                                            <span class="flex items-center gap-1.5 min-w-0">
                                                <input type="checkbox" value="direct" x-model="form.reseller_ids" @change="clearError('reseller_ids')" class="rounded border-slate-300 text-cyan-600">
                                                <span class="truncate text-[11px]">{{ __('Direct HQ') }}</span>
                                            </span>
                                            <span class="text-[10px] font-mono text-slate-500 flex-shrink-0" x-text="countByReseller('direct')"></span>
                                        </label>
                                        @foreach($resellers as $r)
                                            <label class="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-md border transition cursor-pointer"
                                                   :class="form.reseller_ids.includes('{{ $r->id }}') ? 'bg-cyan-50 border-cyan-300 text-cyan-800 font-semibold' : 'bg-slate-50/70 border-slate-200 text-slate-700 hover:bg-slate-100'">
                                                <span class="flex items-center gap-1.5 min-w-0">
                                                    <input type="checkbox" value="{{ $r->id }}" x-model="form.reseller_ids" @change="clearError('reseller_ids')" class="rounded border-slate-300 text-cyan-600">
                                                    <span class="truncate text-[11px]">{{ $r->name }}</span>
                                                </span>
                                                <span class="text-[10px] font-mono text-slate-500 flex-shrink-0" x-text="countByReseller('{{ $r->id }}')"></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] text-slate-500 whitespace-nowrap">{{ __('Filter by Package') }}:</span>
                                        <select x-model="form.filter_package_id" class="flex-1 h-[30px] px-2 bg-white border border-slate-200 rounded-md text-xs focus:border-cyan-500 focus:outline-hidden">
                                            <option value="">{{ __('All Packages') }}</option>
                                            @foreach($packages as $pkg)
                                                <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <p x-show="errors.reseller_ids" x-text="errors.reseller_ids" class="text-[11px] text-rose-600"></p>
                                </div>
                            @endif
                        </div>
                    </template>

                    {{-- Edit target header --}}
                    <template x-if="isEdit">
                        <div class="px-3 py-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <span class="font-bold text-slate-800" x-text="editCustomerLabel"></span>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600" x-text="editCustomerUsername"></span>
                        </div>
                    </template>

                    {{-- Section 2: Speed & Time Policy --}}
                    <div class="rounded-lg border border-slate-200 p-3 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">{{ __('Speed & Time Policy') }}</span>
                            <span x-show="durationSummary" x-text="durationSummary" class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="p-2.5 rounded-lg bg-amber-50/50 border border-amber-200/80 space-y-1.5">
                                <label class="flex items-center gap-1.5 text-[11px] font-bold text-amber-800">
                                    <i class="fas fa-sun text-[10px]"></i>
                                    <span>{{ __('Peak Package / Pool') }} <span class="text-rose-600">*</span></span>
                                </label>
                                <select x-model="form.peak_package_id"
                                        @change="clearError('peak_package_id')"
                                        :class="errors.peak_package_id ? 'border-rose-500' : 'border-amber-200'"
                                        class="w-full h-[34px] px-2.5 bg-white border rounded-md text-xs focus:border-amber-500 focus:outline-hidden">
                                    <option value="">{{ __('Select package...') }}</option>
                                    @foreach($packages as $pkg)
                                        <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                    @endforeach
                                </select>
                                <p x-show="errors.peak_package_id" x-text="errors.peak_package_id" class="text-[11px] text-rose-600"></p>
                            </div>

                            <div class="p-2.5 rounded-lg bg-cyan-50/50 border border-cyan-200/80 space-y-1.5">
                                <label class="flex items-center gap-1.5 text-[11px] font-bold text-cyan-800">
                                    <i class="fas fa-moon text-[10px]"></i>
                                    <span>{{ __('Off-Peak Package / Pool') }} <span class="text-rose-600">*</span></span>
                                </label>
                                <select x-model="form.off_peak_package_id"
                                        @change="clearError('off_peak_package_id')"
                                        :class="errors.off_peak_package_id ? 'border-rose-500' : 'border-cyan-200'"
                                        class="w-full h-[34px] px-2.5 bg-white border rounded-md text-xs focus:border-cyan-500 focus:outline-hidden">
                                    <option value="">{{ __('Select package...') }}</option>
                                    @foreach($packages as $pkg)
                                        <option value="{{ $pkg->id }}">{{ $pkg->name }}</option>
                                    @endforeach
                                </select>
                                <p x-show="errors.off_peak_package_id" x-text="errors.off_peak_package_id" class="text-[11px] text-rose-600"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Peak Start Time') }} <span class="text-rose-600">*</span></label>
                                <input type="time"
                                       x-model="form.peak_start_time"
                                       @input="clearError('peak_start_time')"
                                       :class="errors.peak_start_time ? 'border-rose-500' : 'border-slate-200'"
                                       class="w-full h-[34px] px-2.5 bg-slate-50 border rounded-md text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <p x-show="errors.peak_start_time" x-text="errors.peak_start_time" class="mt-1 text-[11px] text-rose-600"></p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Peak End Time') }} <span class="text-rose-600">*</span></label>
                                <input type="time"
                                       x-model="form.peak_end_time"
                                       @input="clearError('peak_end_time')"
                                       :class="errors.peak_end_time ? 'border-rose-500' : 'border-slate-200'"
                                       class="w-full h-[34px] px-2.5 bg-slate-50 border rounded-md text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <p x-show="errors.peak_end_time" x-text="errors.peak_end_time" class="mt-1 text-[11px] text-rose-600"></p>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-semibold text-slate-700">{{ __('Active Days') }}</label>
                                <button type="button" @click="form.days_of_week = []" class="text-[10px] font-semibold text-cyan-700 hover:underline cursor-pointer">{{ __('Every Day') }}</button>
                            </div>
                            <div class="grid grid-cols-7 gap-1">
                                @foreach([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $num => $lbl)
                                    <button type="button"
                                            @click="toggleDay({{ $num }})"
                                            :class="form.days_of_week.length === 0 || form.days_of_week.includes({{ $num }}) ? 'bg-cyan-600 text-white border-cyan-600 font-semibold' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                            class="h-[30px] rounded-md border text-[11px] transition cursor-pointer">
                                        {{ __($lbl) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                            <input type="text"
                                   x-model="form.notes"
                                   maxlength="255"
                                   placeholder="{{ __('Optional note for this schedule...') }}"
                                   class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                    </div>
                </div>

                {{-- Light Footer --}}
                <div class="px-4 py-2.5 bg-slate-50/90 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 flex-shrink-0">
                    <label x-show="!isEdit" class="inline-flex items-center gap-2 text-xs text-slate-700 font-medium cursor-pointer">
                        <input type="checkbox" x-model="form.apply_immediately" class="rounded border-slate-300 text-cyan-600">
                        <span>{{ __('Apply immediately (PoD reconnect)') }}</span>
                    </label>
                    <div class="flex items-center justify-end gap-2 sm:ml-auto">
                        <button type="button" @click="closeModal()" class="h-[34px] px-3.5 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium text-xs cursor-pointer">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="saving" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs cursor-pointer disabled:opacity-60">
                            <span x-text="saving ? '{{ __('Saving...') }}' : (isEdit ? '{{ __('Update') }}' : '{{ __('Save Schedule') }}' + (matchedCount > 0 ? ' (' + matchedCount + ')' : ''))"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bandwidthScheduleManager() {
    return {
        allCustomers: @js($customers->values()),
        allPackages: @js($packages->keyBy('id')),
        allZoneIds: @js($zones->pluck('id')->values()),
        allPackageIds: @js($packages->pluck('id')->values()),
        allResellerKeys: @js(collect(['direct'])->merge($resellers->pluck('id')->map(fn($id) => (string)$id))->values()),
        customerSearch: '',
        customerPkgFilter: '',
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
        modalOpen: false,
        isEdit: false,
        editId: null,
        editCustomerLabel: '',
        editCustomerUsername: '',
        saving: false,
        errors: {},
        form: {
            target_type: 'customers',
            customer_ids: [],
            package_ids: [],
            zone_ids: [],
            reseller_ids: [],
            filter_package_id: '',
            peak_package_id: '',
            off_peak_package_id: '',
            peak_start_time: '',
            peak_end_time: '',
            days_of_week: [],
            notes: '',
            apply_immediately: true
        },
        packageName(id) {
            return (this.allPackages && this.allPackages[id]) ? this.allPackages[id].name : '';
        },
        countByPackage(id) {
            return this.allCustomers.filter(c => Number(c.package_id) === Number(id)).length;
        },
        countByZone(id) {
            return this.allCustomers.filter(c => Number(c.zone_id) === Number(id)).length;
        },
        countByReseller(key) {
            if (key === 'direct') return this.allCustomers.filter(c => !c.reseller_id).length;
            return this.allCustomers.filter(c => String(c.reseller_id) === String(key)).length;
        },
        get matchedCount() {
            if (this.form.target_type === 'customers') return this.form.customer_ids.length;
            if (this.form.target_type === 'package') {
                if (!this.form.package_ids.length) return 0;
                const set = new Set(this.form.package_ids.map(Number));
                return this.allCustomers.filter(c => set.has(Number(c.package_id))).length;
            }
            if (this.form.target_type === 'zone') {
                if (!this.form.zone_ids.length) return 0;
                const set = new Set(this.form.zone_ids.map(Number));
                return this.allCustomers.filter(c => set.has(Number(c.zone_id))).length;
            }
            if (this.form.target_type === 'reseller') {
                if (!this.form.reseller_ids.length) return 0;
                const keys = new Set(this.form.reseller_ids.map(String));
                return this.allCustomers.filter(c => {
                    const matchR = !c.reseller_id ? keys.has('direct') : keys.has(String(c.reseller_id));
                    const matchP = !this.form.filter_package_id || Number(c.package_id) === Number(this.form.filter_package_id);
                    return matchR && matchP;
                }).length;
            }
            return 0;
        },
        get durationSummary() {
            if (!this.form.peak_start_time || !this.form.peak_end_time) return '';
            const [sh, sm] = this.form.peak_start_time.split(':').map(Number);
            const [eh, em] = this.form.peak_end_time.split(':').map(Number);
            let peakMins = (eh * 60 + em) - (sh * 60 + sm);
            if (peakMins <= 0) peakMins += 1440;
            const offMins = 1440 - peakMins;
            const fmt = m => `${Math.floor(m / 60)}h${m % 60 ? ' ' + (m % 60) + 'm' : ''}`;
            return `${fmt(peakMins)} Peak · ${fmt(offMins)} Off-Peak`;
        },
        get filteredCustomers() {
            const q = this.customerSearch.trim().toLowerCase();
            return this.allCustomers.filter(c => {
                const matchPkg = !this.customerPkgFilter || Number(c.package_id) === Number(this.customerPkgFilter);
                const matchQ = !q ||
                    (c.username || '').toLowerCase().includes(q) ||
                    (c.name || '').toLowerCase().includes(q) ||
                    (c.customer_id || '').toLowerCase().includes(q);
                return matchPkg && matchQ;
            }).slice(0, 100);
        },
        switchTargetType(type) {
            this.form.target_type = type;
            this.errors = {};
        },
        selectAllCurrentTarget() {
            if (this.form.target_type === 'customers') {
                const ids = new Set(this.form.customer_ids.map(Number));
                this.filteredCustomers.forEach(c => ids.add(Number(c.id)));
                this.form.customer_ids = Array.from(ids);
                this.clearError('customer_ids');
            } else if (this.form.target_type === 'package') {
                this.form.package_ids = [...this.allPackageIds];
                this.clearError('package_ids');
            } else if (this.form.target_type === 'zone') {
                this.form.zone_ids = [...this.allZoneIds];
                this.clearError('zone_ids');
            } else if (this.form.target_type === 'reseller') {
                this.form.reseller_ids = [...this.allResellerKeys];
                this.clearError('reseller_ids');
            }
        },
        clearCurrentTarget() {
            if (this.form.target_type === 'customers') this.form.customer_ids = [];
            else if (this.form.target_type === 'package') this.form.package_ids = [];
            else if (this.form.target_type === 'zone') this.form.zone_ids = [];
            else if (this.form.target_type === 'reseller') this.form.reseller_ids = [];
        },
        toggleDay(day) {
            if (this.form.days_of_week.length === 0) {
                this.form.days_of_week = [1, 2, 3, 4, 5, 6, 7].filter(d => d !== day);
                return;
            }
            const idx = this.form.days_of_week.indexOf(day);
            if (idx >= 0) this.form.days_of_week.splice(idx, 1);
            else this.form.days_of_week.push(day);
            if (this.form.days_of_week.length === 7) this.form.days_of_week = [];
        },
        toggleMenu(item, event) {
            if (this.activeMenu && this.activeMenu.id === item.id) {
                this.closeMenu();
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            this.menuPos = {
                top: spaceBelow < 180 ? 'auto' : `${rect.bottom + 4}px`,
                bottom: spaceBelow < 180 ? `${window.innerHeight - rect.top + 4}px` : 'auto',
                right: `${Math.max(8, window.innerWidth - rect.right)}px`,
                left: 'auto'
            };
            this.activeMenu = item;
        },
        closeMenu() {
            this.activeMenu = null;
        },
        clearError(field) {
            if (this.errors[field]) delete this.errors[field];
        },
        openCreateModal() {
            this.isEdit = false;
            this.editId = null;
            this.customerSearch = '';
            this.customerPkgFilter = '';
            this.errors = {};
            this.form = {
                target_type: 'customers',
                customer_ids: [],
                package_ids: [],
                zone_ids: [],
                reseller_ids: [],
                filter_package_id: '',
                peak_package_id: '',
                off_peak_package_id: '',
                peak_start_time: '',
                peak_end_time: '',
                days_of_week: [],
                notes: '',
                apply_immediately: true
            };
            this.modalOpen = true;
        },
        openEditModal(item) {
            this.isEdit = true;
            this.editId = item.id;
            this.editCustomerLabel = item.customer_name;
            this.editCustomerUsername = item.username;
            this.errors = {};
            this.form = {
                target_type: 'customers',
                customer_ids: [],
                package_ids: [],
                zone_ids: [],
                reseller_ids: [],
                filter_package_id: '',
                peak_package_id: String(item.peak_package_id || ''),
                off_peak_package_id: String(item.off_peak_package_id || ''),
                peak_start_time: item.peak_start_time || '',
                peak_end_time: item.peak_end_time || '',
                days_of_week: (item.days_of_week || []).map(Number),
                notes: item.notes || '',
                apply_immediately: true
            };
            this.modalOpen = true;
        },
        closeModal() {
            this.modalOpen = false;
            this.errors = {};
        },
        async submitForm() {
            if (this.saving) return;
            this.saving = true;
            this.errors = {};
            const url = this.isEdit
                ? `{{ url('/admin/customers/bandwidth-schedules') }}/${this.editId}`
                : `{{ route('tenant.customers.bandwidth-schedules.store') }}`;
            try {
                const response = await fetch(url, {
                    method: this.isEdit ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.form)
                });
                const data = await response.json();
                if (response.status === 422 && data.errors) {
                    Object.keys(data.errors).forEach(k => {
                        this.errors[k] = data.errors[k][0];
                    });
                    return;
                }
                if (!response.ok || !data.success) throw new Error(data.message || '{{ __('Operation failed.') }}');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: data.message, timer: 1300, showConfirmButton: false });
                }
                setTimeout(() => window.location.reload(), 650);
            } catch (e) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', text: e.message });
            } finally {
                this.saving = false;
            }
        },
        async applyNow(id) {
            try {
                const res = await fetch(`{{ url('/admin/customers/bandwidth-schedules') }}/${id}/apply`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (typeof Swal !== 'undefined') Swal.fire({ icon: data.success ? 'success' : 'error', text: data.message });
                if (data.success) setTimeout(() => window.location.reload(), 700);
            } catch (e) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', text: e.message });
            }
        },
        async toggleActive(id) {
            try {
                const res = await fetch(`{{ url('/admin/customers/bandwidth-schedules') }}/${id}/toggle`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.success) setTimeout(() => window.location.reload(), 500);
            } catch (e) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', text: e.message });
            }
        },
        confirmDelete(item) {
            const run = async () => {
                const res = await fetch(`{{ url('/admin/customers/bandwidth-schedules') }}/${item.id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.success) window.location.reload();
                else if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', text: data.message || '{{ __('Delete failed.') }}' });
            };
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '{{ __('Delete Schedule?') }}',
                    text: '{{ __('The subscriber will return to their base package pool.') }}',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '{{ __('Delete') }}',
                    cancelButtonText: '{{ __('Cancel') }}',
                    reverseButtons: true
                }).then(r => { if (r.isConfirmed) run(); });
            } else if (confirm('{{ __('Delete Schedule?') }}')) {
                run();
            }
        }
    };
}
</script>
@endpush
