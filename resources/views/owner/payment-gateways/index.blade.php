@extends('owner.layouts.app')

@section('page-title', 'Payment Gateways')

@section('content')
<div class="space-y-3" x-data="{
    showGatewayCreate: {{ $errors->any() ? 'true' : 'false' }},
    editGateway: null,
    showGatewayDetails: null,
    gatewayForm: {
        gateway: @js(old('gateway', '')),
        key: @js(old('slug', '')),
        name: @js(old('name', '')),
        category: @js(old('category', '')),
        mode: @js(old('mode', '')),
        merchant_no: @js(old('merchant_no', '')),
        fee: @js(old('fee', '')),
        instructions: @js(old('instructions', '')),
        is_active: {{ old('is_active', false) ? 'true' : 'false' }}
    },
    syncGatewayForm(value) {
        this.gatewayForm = value ? {
            gateway: value.key || '',
            key: value.key || '',
            name: value.name || '',
            category: value.category || '',
            mode: value.mode || '',
            merchant_no: value.merchant_no || '',
            fee: value.fee ?? '',
            instructions: value.instructions || '',
            is_active: Boolean(value.is_active)
        } : {
            gateway: '',
            key: '',
            name: '',
            category: '',
            mode: '',
            merchant_no: '',
            fee: '',
            instructions: '',
            is_active: false
        };
    }
}" x-init="$watch('editGateway', value => syncGatewayForm(value))">

    {{-- Compact Header Card (AGENTS.md §3 + Mobile Header Card Rule) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-credit-card text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Payment Gateways</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
            <button type="button"
                @click="editGateway = null; syncGatewayForm(null); showGatewayCreate = true"
                class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition shadow-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus text-[10px]"></i>
                <span>Add Gateway</span>
            </button>
        </div>
    </div>

    {{-- Global KPI Cards (AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Active Gateways" :value="$activeGatewaysCount" icon="fa-toggle-on" theme="blue" meta="Active channels" />
        <x-owner.kpi-card title="Currency" :value="filled($settings['currency_code'] ?? null) ? ($settings['currency_code'] . (filled($settings['currency_symbol'] ?? null) ? ' (' . $settings['currency_symbol'] . ')' : '')) : '—'" icon="fa-coins" theme="cyan" meta="Settlement" />
        <x-owner.kpi-card title="Paid Online" :value="currency($paidInvoicesTotal)" icon="fa-receipt" theme="emerald" meta="Online invoices" />
        <x-owner.kpi-card title="Environment" :value="$liveCount . 'L · ' . $sandboxCount . 'S'" icon="fa-shield-halved" theme="amber" meta="Live / Sandbox" />
        <x-owner.kpi-card title="Registry" :value="$gatewayCount" icon="fa-table-list" theme="slate" meta="Total providers" />
        <x-owner.kpi-card title="Configured" :value="$configuredCount" icon="fa-circle-check" theme="purple" meta="API or webhook" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.payment-gateways.index') }}"
        reset-url="{{ route('owner.payment-gateways.index') }}"
        form-id="owner-payment-gateways-filter"
        :show-more-button="false"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <label for="payment-gateways-search" class="sr-only">Search payment gateways</label>
                <input id="payment-gateways-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                    placeholder="Search gateway or provider..."
                    class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="mode" aria-label="Gateway environment" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Environments</option>
                <option value="live" @selected(request('mode') === 'live')>Live</option>
                <option value="sandbox" @selected(request('mode') === 'sandbox')>Sandbox</option>
                <option value="test" @selected(request('mode') === 'test')>Test</option>
                <option value="manual" @selected(request('mode') === 'manual')>Manual</option>
            </select>
            <select name="status" aria-label="Gateway status" class="h-[34px] w-full md:w-32 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Standard Table Shell (AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$gatewayRegistry->isNotEmpty()"
        empty-title="No payment gateways found"
        empty-message="Add a payment gateway to configure merchant settlement."
        empty-icon="fa-credit-card"
    >
        <x-slot:head>
            <tr>
                <th class="text-center w-10 no-sort">#</th>
                <th class="text-center no-sort">Logo</th>
                <th class="text-center">Gateway</th>
                <th class="text-center">Category</th>
                <th class="text-center">Environment</th>
                <th class="text-center">Fee</th>
                <th class="text-center">Credentials</th>
                <th class="text-center">Last Test</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center no-sort">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($gatewayRegistry as $gateway)
                <tr class="whitespace-nowrap">
                    <td class="text-center font-mono text-xs text-slate-500">{{ $loop->iteration }}</td>
                    <td class="text-center">
                        <span class="w-7 h-7 rounded-md bg-slate-50 border border-slate-200 inline-flex items-center justify-center overflow-hidden">
                            @if(!empty($gateway['logo_url']))
                                <img src="{{ $gateway['logo_url'] }}" alt="{{ $gateway['name'] }}" class="w-5 h-5 object-contain">
                            @elseif($gateway['key'] === 'bkash')
                                <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#e2136e]" fill="currentColor" aria-hidden="true"><path d="M3 4l9 5-3 7L3 4zm9 5l9-2-6 9-3-7zm-3 7l6 0-4 5-2-5z"/></svg>
                            @elseif($gateway['key'] === 'nagad')
                                <svg viewBox="0 0 24 24" class="w-4 h-4" aria-hidden="true"><circle cx="12" cy="13" r="7.5" fill="none" stroke="#f97316" stroke-width="3"/><path d="M11 4c2 2 4 4 2 7-1-2-3-2-2-7z" fill="#ef4444"/></svg>
                            @elseif($gateway['key'] === 'rocket')
                                <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#8b21aa]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2L15 22l-4-9-9-4 20-7z"/></svg>
                            @elseif($gateway['key'] === 'card')
                                <svg viewBox="0 0 24 24" class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            @else
                                <i class="fas fa-credit-card text-slate-500 text-xs"></i>
                            @endif
                        </span>
                    </td>
                    <td class="text-left font-semibold text-slate-800">{{ $gateway['name'] }}</td>
                    <td class="text-center text-xs text-slate-600">{{ $gateway['category'] ?? '—' }}</td>
                    <td class="text-center uppercase text-[11px] font-mono">{{ $gateway['mode'] }}</td>
                    <td class="text-right font-mono text-xs">{{ number_format((float) $gateway['fee'], 2) }}%</td>
                    <td class="text-center">
                        <span class="px-2 py-0.5 rounded-full bg-slate-50 text-slate-600 border border-slate-200 text-[10px]">
                            {{ !empty($gateway['api_url'] ?? null) || !empty($gateway['webhook_url'] ?? null) ? 'Configured' : 'Setup needed' }}
                        </span>
                    </td>
                    <td class="text-center text-[11px] text-slate-600">{{ ($gateway['last_test_status'] ?? null) ?: 'Not tested' }}</td>
                    <td class="text-center">
                        <form id="gateway-toggle-form-{{ $gateway['key'] }}" method="POST" action="{{ route('owner.payment-gateways.registry.toggle', $gateway['key']) }}" class="inline-flex items-center justify-center">
                            @csrf
                            <button type="button"
                                onclick="confirmGatewayToggle('{{ $gateway['key'] }}', @js($gateway['name']), {{ $gateway['is_active'] ? 'true' : 'false' }})"
                                title="{{ $gateway['is_active'] ? 'Click to Deactivate' : 'Click to Activate' }}"
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border transition cursor-pointer {{ $gateway['is_active'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $gateway['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span>{{ $gateway['is_active'] ? 'Active' : 'Inactive' }}</span>
                            </button>
                        </form>
                    </td>
                    <td class="text-center">
                        <button type="button"
                            onclick="openGatewayActionDrawer(this, {{ Js::from($gateway) }}, '{{ route('owner.payment-gateways.registry.delete', $gateway['key']) }}')"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer"
                            aria-label="Actions for {{ $gateway['name'] }}">
                            <i class="fas fa-ellipsis-v text-[11px]"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>

    {{-- Optional Handshake Test Result --}}
    @if(session('test_result'))
        @php $tr = session('test_result'); @endphp
        <div class="p-3.5 bg-white border border-slate-200 text-slate-800 rounded-lg text-xs space-y-2 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full {{ $tr['success'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    <span class="font-semibold text-slate-800">Test Result: {{ strtoupper($tr['gateway']) }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono {{ $tr['success'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        HTTP {{ $tr['status_code'] }} · {{ $tr['latency_ms'] }} ms
                    </span>
                </div>
                <span class="text-[10px] text-slate-500 font-mono uppercase">{{ $tr['mode'] }}</span>
            </div>
            <div class="text-[11px] text-slate-600 font-mono truncate">{{ $tr['endpoint'] ?: 'N/A' }}</div>
            <div class="text-[11px] text-slate-700">{{ $tr['message'] }}</div>
        </div>
    @endif

    {{-- Create / Edit Gateway Modal (AGENTS.md §7) --}}
    <div x-show="showGatewayCreate" x-cloak class="fixed inset-0 z-50 bg-slate-900/45 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" @click.self="showGatewayCreate = false; editGateway = null">
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-6">
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs">
                        <i class="fas" :class="editGateway ? 'fa-sliders' : 'fa-plus'"></i>
                    </span>
                    <h3 class="text-xs sm:text-sm font-semibold text-slate-900" x-text="editGateway ? ('Edit: ' + (editGateway.name || 'Gateway')) : 'Add Payment Gateway'"></h3>
                </div>
                <button type="button" @click="showGatewayCreate = false; editGateway = null" aria-label="Close modal" class="w-7 h-7 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer transition">&times;</button>
            </div>

            <form id="gatewayRegistryForm" method="POST" action="{{ route('owner.payment-gateways.registry.store') }}" enctype="multipart/form-data" novalidate class="p-4 space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="gateway" :value="editGateway ? editGateway.key : gatewayForm.gateway">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="gw-name" class="block text-[11px] font-semibold text-slate-700 mb-1">Gateway Name <span class="text-rose-500">*</span></label>
                        <input id="gw-name" name="name" x-model="gatewayForm.name" aria-required="true" placeholder="e.g. Rocket, Upay, Card" class="w-full h-[34px] px-3 rounded-md border @error('name') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('name')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gw-slug" class="block text-[11px] font-semibold text-slate-700 mb-1">Gateway Slug <span class="text-rose-500">*</span></label>
                        <input id="gw-slug" name="slug" x-model="gatewayForm.key" :readonly="!!editGateway" aria-required="true" placeholder="e.g. rocket, upay, card" class="w-full h-[34px] px-3 rounded-md border @error('slug') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('slug')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gw-category" class="block text-[11px] font-semibold text-slate-700 mb-1">Category <span class="text-rose-500">*</span></label>
                        <select id="gw-category" name="category" x-model="gatewayForm.category" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('category') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="">-- Select Category --</option>
                            <option value="MFS (Mobile Banking)">MFS (Mobile Banking)</option>
                            <option value="Online Gateway">Online Gateway</option>
                            <option value="Card / Bank">Card / Bank</option>
                            <option value="Manual / Cash">Manual / Cash</option>
                        </select>
                        @error('category')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gw-mode" class="block text-[11px] font-semibold text-slate-700 mb-1">Environment Mode <span class="text-rose-500">*</span></label>
                        <select id="gw-mode" name="mode" x-model="gatewayForm.mode" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('mode') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="">-- Select Mode --</option>
                            <option value="sandbox">Sandbox</option>
                            <option value="live">Live (Production)</option>
                            <option value="test">Test</option>
                            <option value="manual">Manual</option>
                        </select>
                        @error('mode')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gw-merchant" class="block text-[11px] font-semibold text-slate-700 mb-1">Merchant / Account No</label>
                        <input id="gw-merchant" name="merchant_no" x-model="gatewayForm.merchant_no" placeholder="01XXXXXXXXX" class="w-full h-[34px] px-3 rounded-md border @error('merchant_no') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('merchant_no')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gw-fee" class="block text-[11px] font-semibold text-slate-700 mb-1">Gateway Fee (%)</label>
                        <input id="gw-fee" type="number" name="fee" x-model="gatewayForm.fee" step="0.01" min="0" max="100" placeholder="1.50" class="w-full h-[34px] px-3 rounded-md border @error('fee') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('fee')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="gw-logo" class="block text-[11px] font-semibold text-slate-700 mb-1">Gateway Logo (PNG / JPG / WEBP)</label>
                    <input id="gw-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="w-full p-1.5 rounded-md border @error('logo') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs file:mr-3 file:py-1 file:px-2.5 file:rounded file:border-0 file:bg-cyan-50 file:text-cyan-700 file:font-semibold file:text-xs">
                    @error('logo')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="gw-instructions" class="block text-[11px] font-semibold text-slate-700 mb-1">Instructions</label>
                    <input id="gw-instructions" name="instructions" x-model="gatewayForm.instructions" placeholder="Optional checkout instructions" class="w-full h-[34px] px-3 rounded-md border @error('instructions') border-rose-500 @else border-slate-200 @enderror bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    @error('instructions')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" x-model="gatewayForm.is_active" class="rounded border-slate-300 text-cyan-600">
                    <span>Enable immediately</span>
                </label>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="showGatewayCreate = false; editGateway = null" class="h-[34px] px-3.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition">Cancel</button>
                    <button type="submit" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs cursor-pointer transition inline-flex items-center gap-1.5">
                        <i class="fas fa-check text-[11px]"></i>
                        <span>Save Gateway</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Gateway Details Modal (AGENTS.md §7) --}}
    <div x-show="showGatewayDetails" x-cloak class="fixed inset-0 z-50 bg-slate-900/45 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showGatewayDetails = null">
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Gateway Details</h3>
                <button type="button" @click="showGatewayDetails = null" aria-label="Close details" class="w-7 h-7 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer transition">&times;</button>
            </div>
            <div class="p-4 grid grid-cols-2 gap-2 text-xs">
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Gateway</div>
                    <div class="font-semibold text-slate-800 truncate" x-text="showGatewayDetails?.name"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Category</div>
                    <div class="font-semibold text-slate-800 truncate" x-text="showGatewayDetails?.category || '—'"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Mode</div>
                    <div class="font-semibold font-mono uppercase text-slate-800" x-text="showGatewayDetails?.mode"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Fee</div>
                    <div class="font-semibold font-mono text-slate-800" x-text="Number(showGatewayDetails?.fee || 0).toFixed(2) + '%'"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Credentials</div>
                    <div class="font-semibold text-slate-800" x-text="showGatewayDetails?.api_url || showGatewayDetails?.webhook_url ? 'Configured' : 'Setup needed'"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md">
                    <div class="text-[10px] uppercase text-slate-400">Status</div>
                    <div class="font-semibold" :class="showGatewayDetails?.is_active ? 'text-emerald-700' : 'text-slate-600'" x-text="showGatewayDetails?.is_active ? 'Active' : 'Inactive'"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md col-span-2">
                    <div class="text-[10px] uppercase text-slate-400">Webhook URL</div>
                    <div class="font-mono text-[11px] text-slate-700 break-all" x-text="showGatewayDetails?.webhook_url || 'Not configured'"></div>
                </div>
                <div class="p-2.5 bg-slate-50 border border-slate-100 rounded-md col-span-2">
                    <div class="text-[10px] uppercase text-slate-400">Last Test</div>
                    <div class="font-semibold text-slate-800" x-text="showGatewayDetails?.last_test_status || 'Not tested'"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Global Floating Action Drawer (AGENTS.md §6) --}}
    <div id="gatewayActionDrawer" class="hidden fixed z-50 w-44 p-1.5 bg-white border border-slate-200 rounded-md shadow-xl text-left">
        <button type="button" id="gatewayDrawerViewBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
            <i class="fas fa-circle-info w-3.5 text-center text-blue-600"></i>
            <span>View Details</span>
        </button>
        <button type="button" id="gatewayDrawerEditBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
            <i class="fas fa-pen w-3.5 text-center text-cyan-600"></i>
            <span>Edit Gateway</span>
        </button>
        <div class="my-1 border-t border-slate-100"></div>
        <button type="button" id="gatewayDrawerDeleteBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
            <i class="fas fa-trash w-3.5 text-center"></i>
            <span>Delete</span>
        </button>
    </div>

    <form id="gatewayGlobalDeleteForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const drawer = document.getElementById('gatewayActionDrawer');
    const viewBtn = document.getElementById('gatewayDrawerViewBtn');
    const editBtn = document.getElementById('gatewayDrawerEditBtn');
    const deleteBtn = document.getElementById('gatewayDrawerDeleteBtn');
    const deleteForm = document.getElementById('gatewayGlobalDeleteForm');
    let activeGateway = null;
    let activeDeleteUrl = '';

    window.closeGatewayActionDrawer = function () {
        if (drawer) drawer.classList.add('hidden');
        activeGateway = null;
        activeDeleteUrl = '';
    };

    window.openGatewayActionDrawer = function (trigger, gateway, deleteUrl) {
        if (!drawer) return;
        activeGateway = gateway;
        activeDeleteUrl = deleteUrl;
        drawer.classList.remove('hidden');

        const rect = trigger.getBoundingClientRect();
        const drawerHeight = drawer.offsetHeight || 120;
        const drawerWidth = drawer.offsetWidth || 176;
        const spaceBelow = window.innerHeight - rect.bottom;

        drawer.style.top = spaceBelow >= drawerHeight + 8
            ? (rect.bottom + 4) + 'px'
            : Math.max(8, rect.top - drawerHeight - 4) + 'px';
        drawer.style.left = Math.max(8, Math.min(rect.right - drawerWidth, window.innerWidth - drawerWidth - 8)) + 'px';
    };

    if (viewBtn) {
        viewBtn.addEventListener('click', function () {
            if (!activeGateway) return;
            const root = document.querySelector('[x-data]');
            if (root && root.__x) {
                root.__x.$data.showGatewayDetails = activeGateway;
            } else if (window.Alpine) {
                Alpine.$data(root).showGatewayDetails = activeGateway;
            }
            window.closeGatewayActionDrawer();
        });
    }

    if (editBtn) {
        editBtn.addEventListener('click', function () {
            if (!activeGateway) return;
            const root = document.querySelector('[x-data]');
            if (root && root.__x) {
                root.__x.$data.editGateway = activeGateway;
                root.__x.$data.showGatewayCreate = true;
            } else if (window.Alpine) {
                const data = Alpine.$data(root);
                data.editGateway = activeGateway;
                data.showGatewayCreate = true;
            }
            window.closeGatewayActionDrawer();
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            if (!activeGateway || !activeDeleteUrl) return;
            const gwName = activeGateway.name || 'this gateway';
            const targetUrl = activeDeleteUrl;
            window.closeGatewayActionDrawer();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Delete Gateway?',
                    text: `Are you sure you want to remove "${gwName}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Delete',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed && deleteForm) {
                        deleteForm.action = targetUrl;
                        deleteForm.submit();
                    }
                });
            } else if (confirm(`Are you sure you want to remove "${gwName}"?`)) {
                deleteForm.action = targetUrl;
                deleteForm.submit();
            }
        });
    }

    window.confirmGatewayToggle = function (key, name, isActive) {
        const form = document.getElementById('gateway-toggle-form-' + key);
        if (!form) return;
        const actionLabel = isActive ? 'Deactivate' : 'Activate';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: `${actionLabel} ${name}?`,
                text: isActive
                    ? 'This payment gateway will be hidden from checkout.'
                    : 'This payment gateway will become active for checkout.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: isActive ? '#d97706' : '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: `Yes, ${actionLabel}`,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        } else {
            form.submit();
        }
    };

    document.addEventListener('click', function (event) {
        if (!drawer || drawer.classList.contains('hidden')) return;
        if (!event.target.closest('#gatewayActionDrawer') && !event.target.closest('[onclick*="openGatewayActionDrawer"]')) {
            window.closeGatewayActionDrawer();
        }
    });
    window.addEventListener('scroll', window.closeGatewayActionDrawer, { passive: true });
    window.addEventListener('resize', window.closeGatewayActionDrawer);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            window.closeGatewayActionDrawer();
            const root = document.querySelector('[x-data]');
            if (window.Alpine && root) {
                const data = Alpine.$data(root);
                data.showGatewayCreate = false;
                data.showGatewayDetails = null;
                data.editGateway = null;
            }
        }
    });

    const registryForm = document.getElementById('gatewayRegistryForm');
    if (registryForm) {
        const firstErrorEl = registryForm.querySelector('[data-field-error]');
        if (firstErrorEl) {
            const invalidField = firstErrorEl.parentElement.querySelector('input, select, textarea');
            if (invalidField && typeof invalidField.focus === 'function') {
                setTimeout(() => invalidField.focus(), 50);
            }
        }
        registryForm.querySelectorAll('input, select, textarea').forEach((field) => {
            const clearErr = () => {
                field.classList.remove('border-rose-500');
                field.classList.add('border-slate-200');
                const err = field.parentElement.querySelector('[data-field-error]');
                if (err) err.remove();
            };
            field.addEventListener('input', clearErr);
            field.addEventListener('change', clearErr);
        });
    }
})();
</script>
@endpush
