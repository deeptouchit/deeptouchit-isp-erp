@extends('tenant.layouts.app')

@section('title', __('Add OLT Device') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="oltCreateForm()">

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center font-bold text-xs sm:text-sm shadow-xs flex-shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
            <h2 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Add OLT Device') }}</h2>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <!-- Test Connection Button -->
            <button type="button" 
                    @click="testConnection()" 
                    :disabled="testing"
                    class="h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                <i class="fas fa-bolt text-amber-400 text-xs" :class="{ 'fa-spin': testing }"></i>
                <span class="truncate" x-text="testing ? i18n.testing : i18n.testConnection"></span>
            </button>

            <!-- Back to Fleet Button -->
            <a href="{{ route('tenant.network.olt') }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span class="truncate">{{ __('Back to Fleet') }}</span>
            </a>
        </div>
    </div>

    <!-- Plan Quota Limit Warning (If Reached) -->
    @if($isQuotaReached)
    <div class="p-2.5 sm:p-3 rounded-md border border-rose-200 bg-rose-50 text-rose-900 text-xs flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 shadow-xs">
        <div class="flex items-center gap-2.5">
            <i class="fas fa-exclamation-triangle text-rose-600 text-sm"></i>
            <div>
                <span class="font-bold">{{ __('OLT Device Quota Limit Reached:') }}</span>
                <span>{!! __('Your active subscription plan (:plan) allows maximum :limit OLT devices (currently using :used). Please upgrade your subscription plan to connect more OLTs.', ['plan' => '<strong>' . e($plan->name ?? __('Standard')) . '</strong>', 'limit' => '<strong>' . (int)$oltQuota . '</strong>', 'used' => (int)$totalOlts]) !!}</span>
            </div>
        </div>
        <a href="{{ route('tenant.resellers.subscriptions') }}" class="h-[28px] px-3 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] rounded-md shadow-xs flex-shrink-0 transition inline-flex items-center">
            {{ __('Upgrade Plan') }}
        </a>
    </div>
    @endif

    <!-- Live Connection Test Alert -->
    <div x-show="testResult" 
         x-cloak
         x-transition
         class="p-2.5 sm:p-3 rounded-md border text-xs flex items-center justify-between gap-3 shadow-xs"
         :class="testResult?.success ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'"
         style="display: none;">
        <div class="flex items-center gap-2.5">
            <i :class="testResult?.success ? 'fas fa-check-circle text-emerald-600 text-sm' : 'fas fa-exclamation-circle text-rose-600 text-sm'"></i>
            <span class="font-medium" x-text="testResult?.message"></span>
            <span x-show="testResult?.latency_ms" class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-white/70 font-bold" x-text="testResult?.latency_ms + ' ' + i18n.ms"></span>
        </div>
        <button type="button" @click="testResult = null" class="text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- 2. Main Full-Width Form Card -->
    <div class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <form action="{{ route('tenant.network.olt.store') }}" method="POST" novalidate @input="clearFieldError($event)" @change="clearFieldError($event)" class="p-2.5 sm:p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            @csrf

            <!-- Section 3: Hardware Specifications & PON Capacity -->
            <div data-olt-section="hardware" class="contents">

                <div class="contents">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('OLT Driver Profile') }} <span class="text-rose-500">*</span></label>
                        <select name="olt_driver_id" x-model="form.olt_driver_id" @change="syncDriverMetadata()" required class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden focus:border-cyan-500">
                            <option value="">{{ __('-- Select registered OLT driver --') }}</option>
                            @foreach($drivers as $driver)
                                <option value="{{ $driver->id }}" data-vendor="{{ $driver->vendor?->name ?? '' }}">{{ $driver->vendor?->name ?? $driver->name }} — {{ $driver->name }}</option>
                            @endforeach
                        </select>
                        @error('olt_driver_id')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Model Identifier') }} <span class="text-rose-500">*</span></label>
                        <select name="model" x-model="form.model" @change="selectModelMetadata()" required class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs font-mono font-medium text-slate-800 focus:outline-hidden focus:border-cyan-500">
                            <option value="">{{ __('-- Select registered model --') }}</option>
                            @foreach($drivers as $driver)
                                @foreach($driver->models as $driverModel)
                                    <option value="{{ $driverModel->model_name }}" data-driver-id="{{ $driver->id }}" data-vendor="{{ $driver->vendor?->name ?? '' }}" data-pon-ports="{{ $driverModel->pon_port_count ?? '' }}">{{ $driverModel->model_name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('model')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Hardware Vendor') }}</label>
                        <input type="text" name="vendor" x-model="form.vendor" readonly placeholder="{{ __('Select a model first') }}" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden font-semibold" />
                        @error('vendor')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Total PON Ports') }} <span class="text-rose-500">*</span></label>
                        <input type="number" name="total_pon_ports" x-model="form.total_pon_ports" readonly min="1" max="64" required placeholder="{{ __('Select a model first') }}" class="w-full h-[34px] px-3 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-bold text-purple-700 focus:outline-hidden focus:border-cyan-500" />
                        @error('total_pon_ports')<p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <!-- Section 1: Device Identification & Fleet Routing -->
            <div data-olt-section="device" class="contents">

                <div class="contents">
                    <!-- Device Name -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Device Name / Identifier') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               x-model="form.name"
                               required
                               placeholder="{{ __('e.g. Core POP - VSOL OLT') }}" 
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:outline-hidden focus:border-cyan-500 font-medium" />
                        @error('name')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Parent MikroTik Router -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Parent MikroTik Router') }}
                        </label>
                        <select name="router_id" 
                                class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden focus:border-cyan-500">
                            <option value="">{{ __('None (Standalone OLT)') }}</option>
                            @if(isset($routers))
                                @foreach($routers as $router)
                                    <option value="{{ $router->id }}" {{ (string)old('router_id') === (string)$router->id ? 'selected' : '' }}>
                                        {{ $router->name }} ({{ $router->ip_address }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('router_id')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 2: Network Connectivity & Management API -->
            <div data-olt-section="network" class="contents">

                <div class="contents">
                    <!-- Host IP Address -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Host IP Address') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="ip_address" 
                               x-model="form.ip_address"
                               required
                               placeholder="{{ __('e.g. 192.168.8.100') }}" 
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono font-semibold text-slate-800 focus:outline-hidden focus:border-cyan-500" />
                        @error('ip_address')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Web Management Port -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Web API Port') }} <span x-show="['web_api', 'hybrid'].includes(form.connection_type)" class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               name="web_port" 
                               x-model="form.web_port"
                               :required="['web_api', 'hybrid'].includes(form.connection_type)"
                               :aria-required="['web_api', 'hybrid'].includes(form.connection_type)"
                               aria-invalid="{{ $errors->has('web_port') ? 'true' : 'false' }}"
                               placeholder="{{ __('Enter web API port') }}"
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono font-semibold text-slate-800 focus:outline-hidden focus:border-cyan-500" />
                        @error('web_port')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Connection Type -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Connection Protocol') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="connection_type" 
                                x-model="form.connection_type"
                                required aria-required="true"
                                aria-invalid="{{ $errors->has('connection_type') ? 'true' : 'false' }}"
                                class="w-full h-[34px] px-2.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden focus:border-cyan-500 font-semibold">
                            <option value="">{{ __('Select connection protocol') }}</option>
                            <option value="web_api">{{ __('Web Management API (HTTP REST/JSON)') }}</option>
                            <option value="snmp">{{ __('SNMP (Simple Network Mgmt Protocol)') }}</option>
                            <option value="telnet">{{ __('Telnet / CLI Terminal') }}</option>
                            <option value="hybrid">{{ __('Hybrid (Web API + SNMP Polling)') }}</option>
                        </select>
                        @error('connection_type')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="contents">
                    <!-- Web Username -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Management Username') }} <span x-show="['web_api', 'hybrid'].includes(form.connection_type)" class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="web_username" 
                               x-model="form.web_username"
                               :required="['web_api', 'hybrid'].includes(form.connection_type)"
                               :aria-required="['web_api', 'hybrid'].includes(form.connection_type)"
                               aria-invalid="{{ $errors->has('web_username') ? 'true' : 'false' }}"
                               placeholder="{{ __('e.g. admin') }}" 
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:outline-hidden focus:border-cyan-500" />
                        @error('web_username')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Web Password -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Management Password') }} <span x-show="['web_api', 'hybrid'].includes(form.connection_type)" class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" 
                                   name="web_password" 
                                   x-model="form.web_password"
                                   :required="['web_api', 'hybrid'].includes(form.connection_type)"
                                   :aria-required="['web_api', 'hybrid'].includes(form.connection_type)"
                                   aria-invalid="{{ $errors->has('web_password') ? 'true' : 'false' }}"
                                   placeholder="{{ __('Enter device web password') }}" 
                                   class="w-full h-[34px] pl-3 pr-8 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:outline-hidden focus:border-cyan-500" />
                            <button type="button" 
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 transition cursor-pointer">
                                <i class="fas text-xs" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('web_password')
                            <p class="text-[10px] text-rose-500 mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 4: SNMP Telemetry & Operational Notes -->
            <div data-olt-section="snmp" class="contents">

                <div class="contents">
                    <!-- SNMP Port -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('SNMP UDP Port') }} <span x-show="form.connection_type === 'snmp'" class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               name="snmp_port" 
                               value="{{ old('snmp_port') }}"
                               :required="form.connection_type === 'snmp'"
                               :aria-required="form.connection_type === 'snmp'"
                               aria-invalid="{{ $errors->has('snmp_port') ? 'true' : 'false' }}"
                               placeholder="{{ __('Enter SNMP UDP port') }}"
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-700 focus:outline-hidden focus:border-cyan-500" />
                    </div>

                    <!-- SNMP Read Community -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('SNMP Read Community') }} <span x-show="form.connection_type === 'snmp'" class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="snmp_community" 
                               value="{{ old('snmp_community') }}"
                               :required="form.connection_type === 'snmp'"
                               :aria-required="form.connection_type === 'snmp'"
                               aria-invalid="{{ $errors->has('snmp_community') ? 'true' : 'false' }}"
                               placeholder="{{ __('Enter SNMP read community') }}"
                               class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs font-mono text-slate-700 focus:outline-hidden focus:border-cyan-500" />
                    </div>
                </div>

                <!-- Operational Notes -->
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Operational Notes & Physical Location') }} <span class="text-slate-400 font-normal">({{ __('Optional') }})</span>
                    </label>
                    <input type="text" 
                           name="notes" 
                           value="{{ old('notes') }}"
                           placeholder="{{ __('e.g. Core POP Rack #2, Unit 4U, Primary fiber trunk to East Hub') }}" 
                           class="w-full h-[34px] px-3 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-hidden focus:border-cyan-500" />
                </div>
            </div>

            <!-- Form Actions Footer -->
            <div class="md:col-span-4 pt-2 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2 border-t border-slate-100">
                <a href="{{ route('tenant.network.olt') }}"
                   class="h-[34px] px-4 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    {{ __('Cancel') }}
                </a>

                @if($isQuotaReached)
                    <button type="button" 
                            disabled 
                            class="h-[34px] px-4 sm:px-5 rounded-lg bg-slate-300 text-slate-500 font-semibold text-xs shadow-none cursor-not-allowed flex sm:inline-flex items-center justify-center gap-2 whitespace-nowrap">
                        <i class="fas fa-ban text-xs"></i>
                        <span class="truncate">{{ __('Quota Reached') }}</span>
                    </button>
                @else
                    <button type="submit" 
                            class="h-[34px] px-4 sm:px-5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-check text-[10px]"></i>
                        <span class="truncate">{{ __('Save Device') }}</span>
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function oltCreateForm() {
    return {
        showPassword: false,
        testing: false,
        testResult: null,
        i18n: {
            testing: @js(__('Testing...')),
            testConnection: @js(__('Test Connection')),
            ms: @js(__('ms')),
            enterHostIp: @js(__('Please enter Host IP Address to test connection.')),
            probeNetworkError: @js(__('Network error or probe failed to reach the device.')),
        },
        form: {
            olt_driver_id: @js(old('olt_driver_id', '')),
            name: @js(old('name', '')),
            vendor: @js(old('vendor', '')),
            model: @js(old('model', '')),
            driver_key: @js(old('driver_key', '')),
            total_pon_ports: @js(old('total_pon_ports', '')),
            connection_type: @js(old('connection_type', '')),
            ip_address: @js(old('ip_address', '')),
            web_port: @js(old('web_port', '')),
            web_username: @js(old('web_username', '')),
            web_password: @js(old('web_password', '')),
        },
        init() {
            this.syncDriverMetadata();
            this.$nextTick(() => document.querySelector('form [aria-invalid="true"]')?.focus());
        },
        clearFieldError(event) {
            const field = event.target;
            if (!field?.name) return;
            field.classList.remove('border-rose-500');
            field.classList.add('border-slate-200');
            field.closest('div')?.querySelectorAll('p.text-rose-500').forEach((message) => message.remove());
        },
        syncDriverMetadata() {
            const driverSelect = document.querySelector('select[name="olt_driver_id"]');
            const selectedDriver = driverSelect?.options[driverSelect.selectedIndex];
            this.form.vendor = '';
            this.form.model = '';
            this.form.total_pon_ports = '';
            this.filterDriverModels();
        },
        filterDriverModels() {
            const driverId = String(this.form.olt_driver_id || '');
            const modelSelect = document.querySelector('select[name="model"]');
            if (!modelSelect) return;
            Array.from(modelSelect.options).forEach((option, index) => {
                if (index === 0 || !option.dataset.driverId) { option.hidden = false; return; }
                option.hidden = driverId === '' || option.dataset.driverId !== driverId;
            });
            const selected = modelSelect.options[modelSelect.selectedIndex];
            if (driverId && selected?.dataset.driverId !== driverId) { this.form.model = ''; modelSelect.value = ''; }
            this.form.total_pon_ports = '';
        },
        selectModelMetadata() {
            const modelSelect = document.querySelector('select[name="model"]');
            const selected = modelSelect?.options[modelSelect.selectedIndex];
            this.form.vendor = selected?.dataset.vendor || '';
            this.form.total_pon_ports = selected?.dataset.ponPorts || '';
        },
        async testConnection() {
            if (!this.form.ip_address) {
                alert(this.i18n.enterHostIp);
                return;
            }
            this.testing = true;
            this.testResult = null;
            try {
                const res = await fetch('{{ route('tenant.network.olt.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        ip_address: this.form.ip_address,
                        web_port: parseInt(this.form.web_port) || 80,
                        web_username: this.form.web_username,
                        web_password: this.form.web_password,
                        olt_driver_id: this.form.olt_driver_id,
                        model: this.form.model,
                    })
                });
                this.testResult = await res.json();
            } catch (e) {
                this.testResult = {
                    success: false,
                    message: this.i18n.probeNetworkError
                };
            } finally {
                this.testing = false;
            }
        }
    };
}
</script>
@endpush
