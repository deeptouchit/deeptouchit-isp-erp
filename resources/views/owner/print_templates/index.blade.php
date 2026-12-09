@extends('owner.layouts.app')

@section('page-title', 'Invoice and Print Templates')

@section('content')
@php
    $menuItems = $templates->mapWithKeys(function ($tpl) {
        return [
            $tpl->id => [
                'id' => $tpl->id,
                'name' => $tpl->name,
                'is_default' => (bool) $tpl->is_default,
                'edit_url' => route('owner.settings.print-templates.edit', $tpl),
                'preview_url' => route('owner.settings.print-templates.preview-saved', $tpl),
                'default_url' => route('owner.settings.print-templates.set-default', $tpl),
                'duplicate_url' => route('owner.settings.print-templates.duplicate', $tpl),
                'delete_url' => route('owner.settings.print-templates.destroy', $tpl),
            ],
        ];
    });
@endphp

<div class="space-y-3"
     x-data="{
        menuItems: @js($menuItems),
        activeMenu: null,
        menuPos: { top: '0px', left: '0px' },
        toggleMenu(id, event) {
            if (this.activeMenu && this.activeMenu.id === id) {
                this.activeMenu = null;
                return;
            }
            const item = this.menuItems[id] || null;
            if (!item) return;
            const rect = event.currentTarget.getBoundingClientRect();
            const menuWidth = 192;
            const menuHeight = 205;
            const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
            const openUp = (rect.bottom + menuHeight + 8) > window.innerHeight;
            const top = openUp ? Math.max(8, rect.top - menuHeight - 4) : (rect.bottom + 4);
            this.menuPos = {
                top: Math.round(top) + 'px',
                left: Math.round(left) + 'px'
            };
            this.activeMenu = item;
        },
        async toggleTemplateStatus(id) {
            try {
                const res = await fetch(`{{ url('/owner/settings/print-templates') }}/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    window.location.reload();
                }
            } catch (e) {
                console.error(e);
            }
        }
     }"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="activeMenu = null">

    <!-- Compact Page Header Card (Mobile Header Card Rule) -->
    <div class="bg-white rounded-md border border-slate-200/90 shadow-2xs p-[5px] sm:p-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-200 flex items-center justify-center flex-shrink-0 text-xs">
                <i class="fas fa-file-invoice"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 truncate whitespace-nowrap">{{ __('Print Templates') }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <form action="{{ route('owner.settings.print-templates.seed-defaults') }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="w-full sm:w-auto h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition border border-slate-200 inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-wand-magic-sparkles text-slate-500 text-[11px]"></i>
                    <span>{{ __('Seed Starters') }}</span>
                </button>
            </form>

            <a href="{{ route('owner.settings.print-templates.create') }}" class="w-full sm:w-auto h-[34px] px-2.5 sm:px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition shadow-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Create Template') }}</span>
            </a>
        </div>
    </div>

    <!-- Global KPI Cards (6-column responsive strip) -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card :title="__('Total Templates')" :value="$totalCount" icon="fa-file-invoice" theme="blue" />
        <x-owner.kpi-card :title="__('Active Templates')" :value="$activeCount" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card :title="__('Default Assigned')" :value="$defaultCount" icon="fa-star" theme="amber" />
        <x-owner.kpi-card :title="__('Visual Mode')" :value="$visualCount" icon="fa-palette" theme="cyan" />
        <x-owner.kpi-card :title="__('Custom HTML')" :value="$customCount" icon="fa-code" theme="purple" />
        <x-owner.kpi-card :title="__('Document Types')" :value="count($documentTypes)" icon="fa-layer-group" theme="slate" />
    </div>

    <!-- Shared Filter Toolbar (Mobile Filter Toolbar Rule: Search + [More Filters] [Filter] [Reset]) -->
    <x-owner.filter-toolbar
        action="{{ route('owner.settings.print-templates') }}"
        reset-url="{{ route('owner.settings.print-templates') }}"
        form-id="owner-print-templates-filter"
        :show-more-button="true"
        :show-more-open="!empty($designMode)"
        :active-more-count="(!empty($designMode) ? 1 : 0) + (!empty($documentType) ? 1 : 0) + (!empty($status) ? 1 : 0)"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <div class="relative">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                    <input type="text"
                           name="search"
                           x-model="searchQuery"
                           value="{{ request('search', '') }}"
                           aria-label="{{ __('Search templates') }}"
                           placeholder="{{ __('Search template name or slug...') }}"
                           class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="{{ __('Clear search') }}" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
                </div>
            </div>

            <select name="document_type"
                    aria-label="{{ __('Document type') }}"
                    :class="showMoreFilters ? 'block' : 'hidden md:block'"
                    class="w-full md:w-48 flex-shrink-0 h-[34px] px-2.5 py-0 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                <option value="">{{ __('All Document Types') }}</option>
                @foreach($documentTypes as $key => $label)
                    <option value="{{ $key }}" {{ $documentType === $key ? 'selected' : '' }}>{{ __($label) }}</option>
                @endforeach
            </select>

            <select name="status"
                    aria-label="{{ __('Template status') }}"
                    :class="showMoreFilters ? 'block' : 'hidden md:block'"
                    class="w-full md:w-32 flex-shrink-0 h-[34px] px-2.5 py-0 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>

            <select name="per_page"
                    aria-label="{{ __('Items per page') }}"
                    :class="showMoreFilters ? 'block' : 'hidden md:block'"
                    class="w-full md:w-28 flex-shrink-0 h-[34px] px-2.5 py-0 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                @foreach([15, 20, 30, 50, 100] as $size)
                    <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <select name="design_mode" aria-label="{{ __('Design mode') }}" class="w-full md:w-44 h-[34px] px-2.5 py-0 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                <option value="">{{ __('All Design Modes') }}</option>
                @foreach($designModes as $key => $label)
                    <option value="{{ $key }}" {{ $designMode === $key ? 'selected' : '' }}>{{ __($label) }}</option>
                @endforeach
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- Standard Master Table Shell -->
    <x-owner.table-shell
        :has-rows="$templates->isNotEmpty()"
        :empty-title="__('No print templates found')"
        :empty-message="__('Create a custom template or seed starter templates to customize invoices and receipts.')"
        empty-icon="fa-file-invoice"
    >
        <x-slot:head>
            <tr class="bg-slate-100/90 text-slate-700 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200 select-none">
                <th class="text-center w-12 whitespace-nowrap">#</th>
                <th class="text-center whitespace-nowrap">{{ __('Template Name') }}</th>
                <th class="text-center whitespace-nowrap">{{ __('Document Type') }}</th>
                <th class="text-center whitespace-nowrap">{{ __('Design Mode') }}</th>
                <th class="text-center whitespace-nowrap">{{ __('Paper Size') }}</th>
                <th class="text-center whitespace-nowrap">{{ __('Default') }}</th>
                <th class="text-center no-sort whitespace-nowrap">{{ __('Status') }}</th>
                <th class="text-center no-sort w-16 whitespace-nowrap">{{ __('Action') }}</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @foreach($templates as $index => $tpl)
                @php
                    $theme = $tpl->resolvedThemeConfig();
                    $paperLabel = match ($theme['paper_size'] ?? 'a4') {
                        'thermal_58' => __('58mm Thermal'),
                        'thermal_80' => __('80mm Thermal'),
                        'letter' => __('Letter'),
                        default => __('A4 Standard'),
                    };
                @endphp
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $templates->firstItem() + $index }}</td>
                    <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                        <a href="{{ route('owner.settings.print-templates.edit', $tpl) }}" class="hover:text-cyan-700 hover:underline">
                            {{ $tpl->name }}
                        </a>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-semibold">
                            {{ __($tpl->document_type_label) }}
                        </span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold {{ $tpl->design_mode === 'custom_html' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-cyan-50 text-cyan-700 border border-cyan-200' }}">
                            {{ __($tpl->design_mode_label) }}
                        </span>
                    </td>
                    <td class="text-center font-mono text-xs text-slate-600 whitespace-nowrap">{{ $paperLabel }}</td>
                    <td class="text-center whitespace-nowrap">
                        @if($tpl->is_default)
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">{{ __('DEFAULT') }}</span>
                        @else
                            <span class="text-slate-400 text-xs">—</span>
                        @endif
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                @click="toggleTemplateStatus({{ $tpl->id }})"
                                class="w-20 h-[26px] rounded-md text-[10.5px] font-bold uppercase border transition cursor-pointer inline-flex items-center justify-center {{ $tpl->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                            {{ $tpl->is_active ? __('Active') : __('Inactive') }}
                        </button>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                @click.stop="toggleMenu({{ $tpl->id }}, $event)"
                                class="w-7 h-7 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-slate-900 inline-flex items-center justify-center transition cursor-pointer"
                                aria-label="{{ __('Template actions') }}">
                            <i class="fas fa-ellipsis-v text-[10px]"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>

        @if($templates->hasPages())
            <x-slot:pagination>
                {{ $templates->links() }}
            </x-slot:pagination>
        @endif
    </x-owner.table-shell>

    <!-- Global Floating 3-Dot Action Menu (Teleported to body, outside table/overflow) -->
    <template x-teleport="body">
        <div x-show="activeMenu !== null"
             x-cloak
             @click.outside="activeMenu = null"
             :style="`top: ${menuPos.top}; left: ${menuPos.left};`"
             class="fixed z-50 w-48 bg-white rounded-lg shadow-xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100"
             style="display: none;">
            <div class="py-1">
                <a :href="activeMenu?.preview_url" target="_blank" rel="noopener"
                   @click="setTimeout(() => activeMenu = null, 150)"
                   class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition">
                    <i class="fas fa-eye text-cyan-600 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Live Preview') }}</span>
                </a>
                <a :href="activeMenu?.edit_url"
                   class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition">
                    <i class="fas fa-pen-to-square text-blue-600 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Edit in Studio') }}</span>
                </a>
            </div>
            <div class="py-1">
                <form :action="activeMenu?.default_url" method="POST" x-show="activeMenu && !activeMenu.is_default">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 hover:bg-amber-50 text-amber-700 flex items-center gap-2 transition text-left cursor-pointer">
                        <i class="fas fa-star text-amber-500 w-3.5 text-center text-[11px]"></i>
                        <span>{{ __('Set as Default') }}</span>
                    </button>
                </form>
                <form :action="activeMenu?.duplicate_url" method="POST">
                    @csrf
                    <button type="submit" class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                        <i class="fas fa-copy text-slate-500 w-3.5 text-center text-[11px]"></i>
                        <span>{{ __('Duplicate') }}</span>
                    </button>
                </form>
            </div>
            <div class="py-1">
                <form :action="activeMenu?.delete_url" method="POST"
                      @submit.prevent="if (typeof Swal !== 'undefined') { Swal.fire({ title: '{{ __('Delete Template?') }}', text: activeMenu?.name || '', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: '{{ __('Delete') }}' }).then(r => { if (r.isConfirmed) $el.submit(); }); } else if (confirm('{{ __('Delete this print template?') }}')) { $el.submit(); }">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition text-left cursor-pointer">
                        <i class="fas fa-trash-can text-rose-500 w-3.5 text-center text-[11px]"></i>
                        <span>{{ __('Delete') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
