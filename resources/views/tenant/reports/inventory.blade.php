@extends('tenant.layouts.app')

@section('title', __('Hardware Assets') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3" x-data="hardwareAssetsPage()" @scroll.window="closeMenu()" @resize.window="closeMenu()" @keydown.escape.window="closeMenu(); modalOpen = false">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-server"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Hardware Assets') }}</h1>
        </div>

        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.reports.inventory.print', request()->query()) }}"
               target="_blank" rel="noopener"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-[11px] sm:text-xs rounded-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-print text-cyan-600 text-[11px]"></i>
                <span>{{ __('Print') }}</span>
            </a>
            <a href="{{ route('tenant.reports.inventory.export', request()->query()) }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] sm:text-xs rounded-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[11px]"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            <button type="button" @click="openCreate()"
                    class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs rounded-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Add Asset') }}</span>
            </button>
        </div>
    </div>

    {{-- 2. KPI Summary Strip (6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Assets') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 block truncate">{{ number_format($stats['total_assets']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-boxes-stacked"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Routers') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 block truncate">{{ number_format($stats['routers_count']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-route"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('OLTs') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 block truncate">{{ number_format($stats['olts_count']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-network-wired"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('POP Hardware') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 block truncate">{{ number_format($stats['pop_hardware_count']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-server"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 block truncate">{{ number_format($stats['active_count']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-circle-check"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Asset Valuation') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-800 block truncate">@currency($stats['total_valuation'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-coins"></i></div>
        </div>
    </div>

    {{-- 3. Compact Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('tenant.reports.inventory')"
        :reset-url="route('tenant.reports.inventory')"
        form-id="hardware-assets-filter-form"
        :show-more-button="false"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 pointer-events-none"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search name, code, model, serial, IP...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-none">
            </div>
            <select name="category" onchange="this.form.submit()" aria-label="{{ __('Category') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-none w-full md:w-40 flex-shrink-0">
                <option value="all" @selected($category === 'all')>{{ __('All Categories') }}</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected($category === $key)>{{ __($label) }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" aria-label="{{ __('Status') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-none w-full md:w-32 flex-shrink-0">
                <option value="all" @selected($statusFilter === 'all')>{{ __('All Status') }}</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($statusFilter === $key)>{{ __($label) }}</option>
                @endforeach
            </select>
            <select name="per_page" onchange="this.form.submit()" aria-label="{{ __('Per page') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-md text-xs focus:bg-white focus:border-cyan-500 focus:outline-none w-full md:w-28 flex-shrink-0">
                @foreach([15, 20, 50, 100] as $pp)
                    <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- 4. Master Assets Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-9 text-center no-sort">#</th>
                        <th class="text-center">{{ __('Code') }}</th>
                        <th class="text-center">{{ __('Name') }}</th>
                        <th class="text-center">{{ __('Category') }}</th>
                        <th class="text-center">{{ __('Brand') }}</th>
                        <th class="text-center">{{ __('Model') }}</th>
                        <th class="text-center">{{ __('Serial / IP') }}</th>
                        <th class="text-center">{{ __('Location') }}</th>
                        <th class="text-center">{{ __('Qty') }}</th>
                        <th class="text-center">{{ __('Valuation') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="w-12 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $idx => $a)
                        @php
                            $statusCls = match($a['status']) {
                                'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'spare' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'faulty' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $assets->firstItem() + $idx }}</td>
                            <td class="text-center font-mono font-semibold text-cyan-800 whitespace-nowrap">{{ $a['code'] }}</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $a['name'] }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">{{ __($a['category_label']) }}</span>
                            </td>
                            <td class="text-left text-slate-700 whitespace-nowrap">{{ $a['brand'] ?: '--' }}</td>
                            <td class="text-left text-slate-700 whitespace-nowrap">{{ $a['model'] ?: '--' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $a['serial_or_ip'] ?: '--' }}</td>
                            <td class="text-left text-slate-600 whitespace-nowrap">{{ $a['location'] ?: '--' }}</td>
                            <td class="text-center font-mono font-semibold text-slate-800 whitespace-nowrap">{{ $a['quantity'] }}</td>
                            <td class="text-right font-mono font-semibold text-emerald-700 whitespace-nowrap">
                                @if($a['valuation'] !== null) @currency($a['valuation']) @else <span class="text-slate-400">--</span> @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $statusCls }}">{{ strtoupper($a['status']) }}</span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" @click.stop="openMenu($event, {{ Js::from($a) }})"
                                        class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-vertical text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-8 text-slate-400 text-xs">{{ __('No hardware assets found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assets->hasPages())
            <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-600">
                <div class="text-center sm:text-left">
                    {{ __('Showing :from to :to of :total', ['from' => $assets->firstItem() ?? 0, 'to' => $assets->lastItem() ?? 0, 'total' => $assets->total()]) }}
                </div>
                <div class="flex justify-center sm:justify-end flex-wrap">{{ $assets->links() }}</div>
            </div>
        @endif
    </div>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="menu.open" x-cloak @click.outside="closeMenu()"
         :style="`top:${menu.top};bottom:${menu.bottom};right:${menu.right};left:auto;`"
         class="fixed z-50 w-44 bg-white rounded-lg border border-slate-200 shadow-xl py-1 text-xs">
        <template x-if="menu.item && menu.item.source === 'manual'">
            <div>
                <button type="button" @click="openEdit(menu.item); closeMenu()" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 text-cyan-700 flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-pen-to-square w-3.5"></i><span>{{ __('Edit') }}</span>
                </button>
                <form method="POST" :action="`{{ url('/admin/reports/inventory/assets') }}/${menu.item.id}`" onsubmit="return confirm('{{ __('Delete this hardware asset?') }}')" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-3 py-1.5 text-left hover:bg-rose-50 text-rose-600 flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-trash-alt w-3.5"></i><span>{{ __('Delete') }}</span>
                    </button>
                </form>
            </div>
        </template>
        <template x-if="menu.item && menu.item.source !== 'manual'">
            <a :href="menu.item.edit_url" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                <i class="fas fa-up-right-from-square w-3.5 text-cyan-600"></i>
                <span x-text="menu.item.source === 'router' ? '{{ __('Manage Routers') }}' : '{{ __('Manage OLTs') }}'"></span>
            </a>
        </template>
    </div>

    {{-- Add / Edit Asset Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="modalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800" x-text="form.id ? '{{ __('Edit Hardware Asset') }}' : '{{ __('Add Hardware Asset') }}'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" :action="form.id ? `{{ url('/admin/reports/inventory/assets') }}/${form.id}` : '{{ route('tenant.reports.inventory.assets.store') }}'" novalidate class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Asset Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="form.name" required placeholder="e.g. Core Managed Switch" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Category') }} <span class="text-rose-500">*</span></label>
                        <select name="category" x-model="form.category" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-none">
                            <option value="">{{ __('Select category') }}</option>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Brand') }}</label>
                        <input type="text" name="brand" x-model="form.brand" placeholder="e.g. MikroTik / Cisco / BDCOM" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Model') }}</label>
                        <input type="text" name="model" x-model="form.model" placeholder="e.g. CRS326-24G-2S+" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Serial / MAC') }}</label>
                        <input type="text" name="serial_or_mac" x-model="form.serial_or_mac" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Location') }}</label>
                        <input type="text" name="location" x-model="form.location" placeholder="e.g. Main Server Room" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Quantity') }} <span class="text-rose-500">*</span></label>
                        <input type="number" min="1" name="quantity" x-model="form.quantity" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Unit Price') }}</label>
                        <input type="number" step="0.01" min="0" name="unit_price" x-model="form.unit_price" placeholder="0.00" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Purchase Date') }}</label>
                        <input type="date" name="purchase_date" x-model="form.purchase_date" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Warranty Expiry') }}</label>
                        <input type="date" name="warranty_expiry" x-model="form.warranty_expiry" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Status') }} <span class="text-rose-500">*</span></label>
                        <select name="status" x-model="form.status" required class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Asset Code') }}</label>
                        <input type="text" name="asset_code" x-model="form.asset_code" placeholder="{{ __('Auto-generated if empty') }}" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="notes" x-model="form.notes" class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-md px-2.5">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="modalOpen = false" class="h-[34px] px-3 border border-slate-300 rounded-md text-slate-700 cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md font-semibold cursor-pointer">{{ __('Save Asset') }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function hardwareAssetsPage() {
    return {
        searchQuery: @js($search),
        modalOpen: false,
        menu: { open: false, item: null, top: '0px', bottom: 'auto', right: '0px' },
        form: { id: null, asset_code: '', name: '', category: '', brand: '', model: '', serial_or_mac: '', location: '', quantity: 1, unit_price: '', purchase_date: '', warranty_expiry: '', status: 'active', notes: '' },
        openCreate() {
            this.form = { id: null, asset_code: '', name: '', category: '', brand: '', model: '', serial_or_mac: '', location: '', quantity: 1, unit_price: '', purchase_date: '', warranty_expiry: '', status: 'active', notes: '' };
            this.modalOpen = true;
        },
        openEdit(item) {
            this.form = {
                id: item.id,
                asset_code: item.code || '',
                name: item.name || '',
                category: item.category || '',
                brand: item.brand || '',
                model: item.model || '',
                serial_or_mac: item.serial_or_ip || '',
                location: item.location || '',
                quantity: item.quantity || 1,
                unit_price: item.unit_price ?? '',
                purchase_date: item.purchase_date || '',
                warranty_expiry: item.warranty_expiry || '',
                status: item.status || 'active',
                notes: item.notes || '',
            };
            this.modalOpen = true;
        },
        openMenu(event, item) {
            const rect = event.currentTarget.getBoundingClientRect();
            const right = Math.max(10, window.innerWidth - rect.right);
            const openUp = (rect.bottom + 120) > window.innerHeight;
            this.menu = {
                open: true,
                item,
                top: openUp ? 'auto' : Math.round(rect.bottom + 4) + 'px',
                bottom: openUp ? Math.max(10, window.innerHeight - Math.round(rect.top) + 4) + 'px' : 'auto',
                right: right + 'px',
            };
        },
        closeMenu() {
            this.menu.open = false;
            this.menu.item = null;
        }
    };
}
</script>
@endpush
