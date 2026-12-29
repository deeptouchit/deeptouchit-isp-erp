@extends('owner.layouts.app')

@section('page-title', 'SMS Gateway Registry')

@section('content')
<div id="smsGatewayPage" class="space-y-3" x-data="smsGatewayPage()" @sms-gateway-edit="openEdit($event.detail)">
    <!-- Compact Page Header Card -->
    <div class="bg-white rounded-lg border border-slate-200/90 shadow-xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-comment-sms text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('SMS Gateways') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" @click="showTestModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-paper-plane text-[11px]"></i>
                <span>{{ __('Live Test') }}</span>
            </button>
            <a href="{{ route('owner.sms-gateways.balance') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-wallet text-[11px]"></i>
                <span>{{ __('Balance') }}</span>
            </a>
            <button type="button" @click="openCreate()" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Add Gateway') }}</span>
            </button>
        </div>
    </div>

    <!-- KPI Strip (AGENTS.md §4) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Gateways" :value="$gateways->count()" icon="fa-tower-broadcast" theme="slate" />
        <x-owner.kpi-card title="Active Gateway" :value="$activeGateway?->name ?? 'Not set'" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Providers" :value="$allGateways->pluck('provider')->unique()->count()" icon="fa-layer-group" theme="slate" />
        <x-owner.kpi-card title="Configured Keys" :value="$allGateways->filter(fn($g) => !empty($g->credentials['api_key'] ?? null))->count()" icon="fa-key" theme="slate" />
        <x-owner.kpi-card title="Sent SMS" :value="number_format($deliveredSmsCount)" icon="fa-comment-dots" theme="cyan" meta="{{ number_format($failedSmsCount) }} failed" />
        <x-owner.kpi-card title="Total Balance" :value="currency($totalGatewayBalance)" icon="fa-wallet" theme="amber" />
    </div>

    <!-- Filter Toolbar -->
    <x-owner.filter-toolbar action="{{ route('owner.sms-gateways.index') }}" reset-url="{{ route('owner.sms-gateways.index') }}" form-id="owner-sms-gateways-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Search gateway, provider or sender..." class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="provider" aria-label="SMS provider" class="h-[34px] w-full md:w-36 px-2.5 py-0 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Providers</option>
                @foreach($allGateways->pluck('provider')->merge(\App\Services\SmsService::supportedProviders())->filter()->unique() as $provider)
                    <option value="{{ $provider }}" {{ request('provider') === $provider ? 'selected' : '' }}>{{ strtoupper($provider) }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="SMS gateway status" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- Gateways Table (AGENTS.md §6) -->
    <x-owner.table-shell
        :has-rows="$gateways->isNotEmpty()"
        empty-title="No SMS gateways found"
        empty-message="Add an SMS gateway to start sending messages."
        empty-icon="fa-comment-sms"
    >
        <x-slot:head>
            <tr>
                <th class="text-center w-10 no-sort">#</th>
                <th class="text-center">Gateway</th>
                <th class="text-center">Provider</th>
                <th class="text-center">Sender ID</th>
                <th class="text-center">Balance</th>
                <th class="text-center">{{ __('Purchase Price') }}</th>
                <th class="text-center">{{ __('Selling Price') }}</th>
                <th class="text-center">Total SMS</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center no-sort">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($gateways as $gateway)
                @php
                    $gwPayload = [
                        'id' => $gateway->id,
                        'name' => $gateway->name,
                        'provider' => $gateway->provider,
                        'sender_id' => $gateway->sender_id,
                        'custom_url' => $gateway->custom_url,
                        'sms_api_url' => $gateway->sms_api_url,
                        'balance_api_url' => $gateway->balance_api_url,
                        'rate_per_part' => $gateway->rate_per_part,
                        'selling_rate_per_part' => $gateway->selling_rate_per_part,
                        'last_balance' => $gateway->last_balance,
                        'sms_count' => $gateway->sms_count,
                        'is_active' => (bool) $gateway->is_active,
                        'action' => route('owner.sms-gateways.gateway.update', $gateway),
                        'delete_url' => route('owner.sms-gateways.gateway.delete', $gateway),
                    ];
                @endphp
                <tr class="whitespace-nowrap">
                    <td class="text-center font-mono text-xs text-slate-400">{{ $loop->iteration }}</td>
                    <td class="text-left font-semibold text-slate-800">{{ $gateway->name }}</td>
                    <td class="text-center font-mono uppercase text-xs">{{ $gateway->provider }}</td>
                    <td class="text-center font-mono text-xs">{{ $gateway->sender_id ?: '—' }}</td>
                    <td class="text-right font-mono text-xs">@if($gateway->last_balance !== null)@currency($gateway->last_balance)@else—@endif</td>
                    <td class="text-right font-mono text-xs">{{ number_format((float) $gateway->rate_per_part, 4) }}</td>
                    <td class="text-right font-mono text-xs">{{ $gateway->selling_rate_per_part !== null ? number_format((float) $gateway->selling_rate_per_part, 4) : '—' }}</td>
                    <td class="text-right font-mono text-xs">{{ number_format($gateway->sms_count) }}</td>
                    <td class="text-center">
                        <form id="sms-toggle-form-{{ $gateway->id }}" method="POST" action="{{ $gateway->is_active ? route('owner.sms-gateways.gateway.deactivate', $gateway) : route('owner.sms-gateways.gateway.activate', $gateway) }}" class="inline-flex items-center justify-center">
                            @csrf
                            <button type="button"
                                onclick="confirmSmsGatewayToggle({{ $gateway->id }}, @js($gateway->name), {{ $gateway->is_active ? 'true' : 'false' }})"
                                title="{{ $gateway->is_active ? 'Click to Deactivate' : 'Click to Activate' }}"
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border transition cursor-pointer {{ $gateway->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $gateway->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span>{{ $gateway->is_active ? 'Active' : 'Inactive' }}</span>
                            </button>
                        </form>
                    </td>
                    <td class="text-center">
                        <button type="button"
                            onclick="openSmsActionDrawer(this, {{ Js::from($gwPayload) }})"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer"
                            aria-label="Actions for {{ $gateway->name }}">
                            <i class="fas fa-ellipsis-v text-[11px]"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>

    <!-- Add / Edit SMS Gateway Modal -->
    <div x-show="showGatewayModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
        <div @click.outside="showGatewayModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center">
                        <i class="fas fa-comment-sms text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800" x-text="editingGateway ? 'Edit SMS Gateway' : 'Add SMS Gateway'"></h2>
                </div>
                <button @click="showGatewayModal = false" type="button" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="smsGatewayForm" method="POST" :action="gatewayAction" novalidate class="p-4 space-y-3">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="!editingGateway">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Gateway Name <span class="text-rose-500">*</span></label>
                        <input name="name" x-model="form.name" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('name') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs" placeholder="e.g. BulkSMSBD Primary">
                        @error('name')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Provider <span class="text-rose-500">*</span></label>
                        <select name="provider" x-model="form.provider" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('provider') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs">
                            <option value="">-- Select Provider --</option>
                            @foreach(\App\Services\SmsService::supportedProviders() as $provider)
                                <option value="{{ $provider }}">{{ strtoupper($provider) }}</option>
                            @endforeach
                        </select>
                        @error('provider')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Sender ID / Masking</label>
                        <input name="sender_id" x-model="form.sender_id" class="w-full h-[34px] px-2.5 rounded-md border @error('sender_id') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs" placeholder="e.g. 8809617612345">
                        @error('sender_id')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">API Key / Token</label>
                        <input name="api_key" type="password" autocomplete="new-password" x-model="form.api_key" class="w-full h-[34px] px-2.5 rounded-md border @error('api_key') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs font-mono" :placeholder="editingGateway ? 'Leave blank to keep existing key' : 'Enter provider API key'">
                        @error('api_key')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Per SMS Purchase Price') }}</label>
                        <input name="rate_per_part" x-model="form.rate_per_part" type="number" step="0.0001" min="0" class="w-full h-[34px] px-2.5 rounded-md border @error('rate_per_part') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs font-mono" placeholder="0.2500">
                        @error('rate_per_part')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Per SMS Selling Price') }} <span class="text-rose-500">*</span></label>
                        <input name="selling_rate_per_part" x-model="form.selling_rate_per_part" type="number" step="0.0001" min="0" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('selling_rate_per_part') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs font-mono" placeholder="0.5000">
                        @error('selling_rate_per_part')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Custom URL</label>
                        <input name="custom_url" x-model="form.custom_url" class="w-full h-[34px] px-2.5 rounded-md border @error('custom_url') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs" placeholder="Optional custom endpoint">
                        @error('custom_url')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">SMS Send API URL</label>
                        <input name="sms_api_url" x-model="form.sms_api_url" class="w-full h-[34px] px-2.5 rounded-md border @error('sms_api_url') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs" placeholder="https://...">
                        @error('sms_api_url')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Balance Check API URL</label>
                        <input name="balance_api_url" x-model="form.balance_api_url" class="w-full h-[34px] px-2.5 rounded-md border @error('balance_api_url') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 text-xs" placeholder="https://...">
                        @error('balance_api_url')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700 pt-1 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded text-cyan-600 focus:ring-cyan-500">
                    <span class="font-medium">Set as active gateway</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showGatewayModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold" x-text="editingGateway ? 'Save Changes' : 'Add Gateway'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Test SMS Modal -->
    <div x-show="showTestModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
        <div @click.outside="showTestModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                        <i class="fas fa-paper-plane text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">Live Test SMS</h2>
                </div>
                <button @click="showTestModal = false" type="button" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="smsTestForm" method="POST" action="{{ route('owner.sms-gateways.test') }}" novalidate class="p-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Recipient Phone <span class="text-rose-500">*</span></label>
                    <input name="test_phone" value="{{ old('test_phone') }}" aria-required="true" class="w-full h-[34px] px-3 rounded-md border @error('test_phone') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 text-xs font-mono" placeholder="017XXXXXXXX">
                    @error('test_phone')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Test Message <span class="text-rose-500">*</span></label>
                    <textarea name="test_message" aria-required="true" maxlength="500" rows="4" class="w-full px-3 py-2 rounded-md border @error('test_message') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 text-xs" placeholder="Enter test SMS message...">{{ old('test_message') }}</textarea>
                    @error('test_message')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showTestModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="h-[34px] px-4 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Send Test SMS</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Floating 3-Dot Action Drawer -->
    <div id="smsActionDrawer" class="hidden fixed z-50 w-44 p-1.5 bg-white border border-slate-200 rounded-lg shadow-xl text-left">
        <button type="button" id="smsDrawerDetailsBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-slate-700 hover:bg-slate-50">
            <i class="fas fa-circle-info w-3.5 text-center text-blue-600"></i>
            <span>View Details</span>
        </button>
        <button type="button" id="smsDrawerEditBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-slate-700 hover:bg-slate-50">
            <i class="fas fa-pen w-3.5 text-center text-cyan-600"></i>
            <span>Edit Gateway</span>
        </button>
        <div class="my-1 border-t border-slate-100"></div>
        <button type="button" id="smsDrawerDeleteBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-rose-600 hover:bg-rose-50">
            <i class="fas fa-trash w-3.5 text-center"></i>
            <span>Delete</span>
        </button>
    </div>
    <form id="smsGlobalDeleteForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>
@endsection

@push('scripts')
<script>
function smsGatewayPage() {
    const hasTestErrors = {{ ($errors->has('test_phone') || $errors->has('test_message') || $errors->has('test_provider')) ? 'true' : 'false' }};
    const hasGatewayErrors = {{ ($errors->any() && !($errors->has('test_phone') || $errors->has('test_message') || $errors->has('test_provider'))) ? 'true' : 'false' }};
    return {
        searchQuery: @js(request('search', '')),
        showTestModal: hasTestErrors,
        showGatewayModal: hasGatewayErrors,
        editingGateway: false,
        gatewayAction: '{{ route('owner.sms-gateways.store') }}',
        form: {
            name: @js(old('name', '')),
            provider: @js(old('provider', '')),
            sender_id: @js(old('sender_id', '')),
            api_key: '',
            custom_url: @js(old('custom_url', '')),
            sms_api_url: @js(old('sms_api_url', '')),
            balance_api_url: @js(old('balance_api_url', '')),
            rate_per_part: @js(old('rate_per_part', '')),
            selling_rate_per_part: @js(old('selling_rate_per_part', '')),
            is_active: {{ old('is_active', false) ? 'true' : 'false' }},
        },
        openCreate() {
            this.editingGateway = false;
            this.gatewayAction = '{{ route('owner.sms-gateways.store') }}';
            this.form = {
                name: '',
                provider: '',
                sender_id: '',
                api_key: '',
                custom_url: '',
                sms_api_url: '',
                balance_api_url: '',
                rate_per_part: '',
                selling_rate_per_part: '',
                is_active: false,
            };
            this.showGatewayModal = true;
        },
        openEdit(g) {
            this.editingGateway = true;
            this.gatewayAction = g.action;
            this.form = {
                name: g.name || '',
                provider: g.provider || '',
                sender_id: g.sender_id || '',
                api_key: '',
                custom_url: g.custom_url || '',
                sms_api_url: g.sms_api_url || '',
                balance_api_url: g.balance_api_url || '',
                rate_per_part: g.rate_per_part ?? '',
                selling_rate_per_part: g.selling_rate_per_part ?? '',
                is_active: Boolean(g.is_active),
            };
            this.showGatewayModal = true;
        },
    };
}

function escapeSmsHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[ch]));
}

(function () {
    const drawer = document.getElementById('smsActionDrawer');
    const detailsBtn = document.getElementById('smsDrawerDetailsBtn');
    const editBtn = document.getElementById('smsDrawerEditBtn');
    const deleteBtn = document.getElementById('smsDrawerDeleteBtn');
    const deleteForm = document.getElementById('smsGlobalDeleteForm');
    let activeGateway = null;

    window.closeSmsActionDrawer = function () {
        if (drawer) drawer.classList.add('hidden');
        activeGateway = null;
    };

    window.openSmsActionDrawer = function (trigger, gateway) {
        if (!drawer) return;
        activeGateway = gateway;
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

    if (detailsBtn) {
        detailsBtn.addEventListener('click', function () {
            if (!activeGateway) return;
            const g = activeGateway;
            window.closeSmsActionDrawer();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: escapeSmsHtml(g.name || 'Gateway Details'),
                    html: `<div style="text-align:left;font-size:12px;line-height:1.9">
                        <b>Provider:</b> ${escapeSmsHtml((g.provider || '—').toUpperCase())}<br>
                        <b>Sender ID:</b> ${escapeSmsHtml(g.sender_id || '—')}<br>
                        <b>Balance:</b> ${escapeSmsHtml(g.last_balance !== null && g.last_balance !== undefined ? Number(g.last_balance).toFixed(2) : '—')}<br>
                        <b>Purchase Price:</b> ${escapeSmsHtml(g.rate_per_part ?? '0.0000')}<br>
                        <b>Selling Price:</b> ${escapeSmsHtml(g.selling_rate_per_part ?? '—')}<br>
                        <b>Total SMS:</b> ${escapeSmsHtml(g.sms_count ?? 0)}<br>
                        <b>Status:</b> ${g.is_active ? 'Active' : 'Inactive'}
                    </div>`,
                    confirmButtonText: 'Close',
                    confirmButtonColor: '#0891b2'
                });
            }
        });
    }

    if (editBtn) {
        editBtn.addEventListener('click', function () {
            if (!activeGateway) return;
            const g = activeGateway;
            const root = document.getElementById('smsGatewayPage');
            if (root) root.dispatchEvent(new CustomEvent('sms-gateway-edit', { detail: g }));
            window.closeSmsActionDrawer();
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            if (!activeGateway || !activeGateway.delete_url) return;
            const g = activeGateway;
            window.closeSmsActionDrawer();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Delete SMS Gateway?',
                    text: `Are you sure you want to delete "${g.name}"? This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Delete',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed && deleteForm) {
                        deleteForm.action = g.delete_url;
                        deleteForm.submit();
                    }
                });
            } else if (confirm(`Delete "${g.name}"?`)) {
                deleteForm.action = g.delete_url;
                deleteForm.submit();
            }
        });
    }

    window.confirmSmsGatewayToggle = function (id, name, isActive) {
        const form = document.getElementById('sms-toggle-form-' + id);
        if (!form) return;
        const actionLabel = isActive ? 'Deactivate' : 'Activate';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: `${actionLabel} ${name}?`,
                text: isActive
                    ? 'This SMS gateway will be deactivated.'
                    : 'This SMS gateway will be set as active.',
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
        if (!event.target.closest('#smsActionDrawer') && !event.target.closest('[onclick*="openSmsActionDrawer"]')) {
            window.closeSmsActionDrawer();
        }
    });
    window.addEventListener('scroll', window.closeSmsActionDrawer, { passive: true });
    window.addEventListener('resize', window.closeSmsActionDrawer);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            window.closeSmsActionDrawer();
            const root = document.getElementById('smsGatewayPage');
            if (window.Alpine && root) {
                const data = Alpine.$data(root);
                data.showGatewayModal = false;
                data.showTestModal = false;
            }
        }
    });

    ['smsGatewayForm', 'smsTestForm'].forEach((formId) => {
        const formEl = document.getElementById(formId);
        if (!formEl) return;
        const firstErr = formEl.querySelector('[data-field-error]');
        if (firstErr) {
            const invalidField = firstErr.parentElement.querySelector('input, select, textarea');
            if (invalidField && typeof invalidField.focus === 'function') {
                setTimeout(() => invalidField.focus(), 50);
            }
        }
        formEl.querySelectorAll('input, select, textarea').forEach((field) => {
            const clearErr = () => {
                field.classList.remove('border-rose-500');
                field.classList.add('border-slate-200');
                const err = field.parentElement.querySelector('[data-field-error]');
                if (err) err.remove();
            };
            field.addEventListener('input', clearErr);
            field.addEventListener('change', clearErr);
        });
    });
})();
</script>
@endpush
