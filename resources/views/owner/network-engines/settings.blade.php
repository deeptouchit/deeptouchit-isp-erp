@extends('owner.layouts.app')

@section('page-title', 'Network Engine Settings')

@section('content')
<div class="space-y-3" x-data="networkSettingsPage()">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sliders text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Network Engine Settings</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.network-engines.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Overview</span>
            </a>
            <a href="{{ route('owner.network-engines.audit-logs') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-list-check text-[10px]"></i>
                <span>Audit Logs</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-md text-emerald-800 text-xs flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form id="networkSettingsForm" action="{{ route('owner.network-engines.settings.update') }}" method="POST" novalidate class="space-y-3">
        @csrf

        {{-- 1. FreeRADIUS AAA Core --}}
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-key text-emerald-600 text-xs"></i>
                    <h2 class="text-xs font-semibold text-slate-800">FreeRADIUS AAA Core</h2>
                </div>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded-full {{ $hasRadiusSecret ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    Secret: {{ $hasRadiusSecret ? 'Configured' : 'Not set' }}
                </span>
            </div>

            <div class="p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="sm:col-span-2 lg:col-span-2 space-y-1">
                    <label for="network_radius_master_host" class="block font-semibold text-slate-700">Master RADIUS Host / IP <span class="text-rose-500">*</span></label>
                    <input id="network_radius_master_host" type="text" name="network_radius_master_host"
                           value="{{ old('network_radius_master_host', $settings['network_radius_master_host'] ?? '') }}"
                           placeholder="e.g. 10.70.0.2"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_radius_master_host') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_radius_master_host') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_radius_master_auth_port" class="block font-semibold text-slate-700">Auth Port <span class="text-rose-500">*</span></label>
                    <input id="network_radius_master_auth_port" type="number" name="network_radius_master_auth_port"
                           value="{{ old('network_radius_master_auth_port', $settings['network_radius_master_auth_port'] ?? '') }}"
                           placeholder="1812"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_radius_master_auth_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_radius_master_auth_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_radius_master_acct_port" class="block font-semibold text-slate-700">Acct Port <span class="text-rose-500">*</span></label>
                    <input id="network_radius_master_acct_port" type="number" name="network_radius_master_acct_port"
                           value="{{ old('network_radius_master_acct_port', $settings['network_radius_master_acct_port'] ?? '') }}"
                           placeholder="1813"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_radius_master_acct_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_radius_master_acct_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_radius_coa_port" class="block font-semibold text-slate-700">CoA / Disconnect Port <span class="text-rose-500">*</span></label>
                    <input id="network_radius_coa_port" type="number" name="network_radius_coa_port"
                           value="{{ old('network_radius_coa_port', $settings['network_radius_coa_port'] ?? '') }}"
                           placeholder="3799"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_radius_coa_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_radius_coa_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_radius_interim_interval" class="block font-semibold text-slate-700">Interim Interval (min) <span class="text-rose-500">*</span></label>
                    <input id="network_radius_interim_interval" type="number" name="network_radius_interim_interval"
                           value="{{ old('network_radius_interim_interval', $settings['network_radius_interim_interval'] ?? '') }}"
                           placeholder="5"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_radius_interim_interval') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_radius_interim_interval') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-2 space-y-1">
                    <div class="flex items-center justify-between">
                        <label for="network_radius_default_secret" class="block font-semibold text-slate-700">Default Shared Secret (Encrypted)</label>
                        <button type="button" @click="generateRadiusSecret()" class="text-[10.5px] font-semibold text-cyan-600 hover:text-cyan-700 cursor-pointer">
                            <i class="fas fa-wand-magic-sparkles mr-0.5"></i>Generate Safe Secret
                        </button>
                    </div>
                    <div class="relative">
                        <input id="network_radius_default_secret" :type="showRadiusSecret ? 'text' : 'password'" name="network_radius_default_secret" autocomplete="new-password"
                               placeholder="{{ $hasRadiusSecret ? 'Leave blank to keep saved secret' : 'Enter shared secret (min 8 chars)' }}"
                               class="w-full h-[34px] pl-2.5 pr-8 bg-slate-50 border {{ $errors->has('network_radius_default_secret') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <button type="button" @click="showRadiusSecret = !showRadiusSecret" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Toggle RADIUS secret visibility">
                            <i :class="showRadiusSecret ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-[11px]"></i>
                        </button>
                    </div>
                    @error('network_radius_default_secret') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- 2. RouterOS API Defaults --}}
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-server text-blue-600 text-xs"></i>
                <h2 class="text-xs font-semibold text-slate-800">RouterOS API Defaults</h2>
            </div>

            <div class="p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="space-y-1">
                    <label for="network_default_api_port" class="block font-semibold text-slate-700">API Port (TCP) <span class="text-rose-500">*</span></label>
                    <input id="network_default_api_port" type="number" name="network_default_api_port"
                           value="{{ old('network_default_api_port', $settings['network_default_api_port'] ?? '') }}"
                           placeholder="8728"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_default_api_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_default_api_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_default_ssl_api_port" class="block font-semibold text-slate-700">API-SSL Port <span class="text-rose-500">*</span></label>
                    <input id="network_default_ssl_api_port" type="number" name="network_default_ssl_api_port"
                           value="{{ old('network_default_ssl_api_port', $settings['network_default_ssl_api_port'] ?? '') }}"
                           placeholder="8729"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_default_ssl_api_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_default_ssl_api_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_api_timeout_seconds" class="block font-semibold text-slate-700">Socket Timeout (sec) <span class="text-rose-500">*</span></label>
                    <input id="network_api_timeout_seconds" type="number" name="network_api_timeout_seconds"
                           value="{{ old('network_api_timeout_seconds', $settings['network_api_timeout_seconds'] ?? '') }}"
                           placeholder="5"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_api_timeout_seconds') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_api_timeout_seconds') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_api_least_privilege_group" class="block font-semibold text-slate-700">Least-Privilege Group</label>
                    <input id="network_api_least_privilege_group" type="text" name="network_api_least_privilege_group"
                           value="{{ old('network_api_least_privilege_group', $settings['network_api_least_privilege_group'] ?? '') }}"
                           placeholder="e.g. isp_api"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_api_least_privilege_group') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_api_least_privilege_group') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- 3. OLT Optical Monitoring Thresholds --}}
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-microchip text-purple-600 text-xs"></i>
                    <h2 class="text-xs font-semibold text-slate-800">OLT Optical Monitoring Thresholds</h2>
                </div>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded-full {{ $hasSnmpCommunity ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                    SNMP Community: {{ $hasSnmpCommunity ? 'Configured' : 'Not set' }}
                </span>
            </div>

            <div class="p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                <div class="space-y-1">
                    <label for="network_olt_default_snmp_port" class="block font-semibold text-slate-700">SNMP Port <span class="text-rose-500">*</span></label>
                    <input id="network_olt_default_snmp_port" type="number" name="network_olt_default_snmp_port"
                           value="{{ old('network_olt_default_snmp_port', $settings['network_olt_default_snmp_port'] ?? '') }}"
                           placeholder="161"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_olt_default_snmp_port') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_olt_default_snmp_port') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_olt_polling_interval_minutes" class="block font-semibold text-slate-700">Poll Interval (min) <span class="text-rose-500">*</span></label>
                    <input id="network_olt_polling_interval_minutes" type="number" name="network_olt_polling_interval_minutes"
                           value="{{ old('network_olt_polling_interval_minutes', $settings['network_olt_polling_interval_minutes'] ?? '') }}"
                           placeholder="15"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_olt_polling_interval_minutes') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @error('network_olt_polling_interval_minutes') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_olt_optical_rx_warning_dbm" class="block font-semibold text-amber-700">RX Warning (dBm) <span class="text-rose-500">*</span></label>
                    <input id="network_olt_optical_rx_warning_dbm" type="number" step="0.1" name="network_olt_optical_rx_warning_dbm"
                           value="{{ old('network_olt_optical_rx_warning_dbm', $settings['network_olt_optical_rx_warning_dbm'] ?? '') }}"
                           placeholder="-25.0"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_olt_optical_rx_warning_dbm') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-amber-500 focus:outline-hidden transition">
                    @error('network_olt_optical_rx_warning_dbm') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_olt_optical_rx_critical_dbm" class="block font-semibold text-rose-700">RX Critical (dBm) <span class="text-rose-500">*</span></label>
                    <input id="network_olt_optical_rx_critical_dbm" type="number" step="0.1" name="network_olt_optical_rx_critical_dbm"
                           value="{{ old('network_olt_optical_rx_critical_dbm', $settings['network_olt_optical_rx_critical_dbm'] ?? '') }}"
                           placeholder="-28.0"
                           class="w-full h-[34px] px-2.5 bg-slate-50 border {{ $errors->has('network_olt_optical_rx_critical_dbm') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-rose-500 focus:outline-hidden transition">
                    @error('network_olt_optical_rx_critical_dbm') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="network_olt_default_snmp_community" class="block font-semibold text-slate-700">SNMP Community (Encrypted)</label>
                    <div class="relative">
                        <input id="network_olt_default_snmp_community" :type="showSnmpCommunity ? 'text' : 'password'" name="network_olt_default_snmp_community" autocomplete="new-password"
                               placeholder="{{ $hasSnmpCommunity ? 'Leave blank to keep' : 'Optional read community' }}"
                               class="w-full h-[34px] pl-2.5 pr-8 bg-slate-50 border {{ $errors->has('network_olt_default_snmp_community') ? 'border-rose-500' : 'border-slate-300' }} rounded-md font-mono text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <button type="button" @click="showSnmpCommunity = !showSnmpCommunity" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Toggle SNMP community visibility">
                            <i :class="showSnmpCommunity ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-[11px]"></i>
                        </button>
                    </div>
                    @error('network_olt_default_snmp_community') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Single Save Action Bar --}}
        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('owner.network-engines.index') }}" class="h-[34px] px-3.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center transition">Cancel</a>
            <button type="submit" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer">
                <i class="fas fa-floppy-disk text-[10px]"></i>
                <span>Save Settings</span>
            </button>
        </div>
    </form>

    {{-- Live System Readiness Probe (Outside Form) --}}
    <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
        <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fas fa-stethoscope text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-semibold text-slate-800">Infrastructure Readiness Probe</h2>
            </div>
            <div class="flex items-center gap-2">
                <span x-show="readinessTimestamp" x-cloak class="text-[10px] font-mono text-slate-500" x-text="'Checked: ' + readinessTimestamp"></span>
                <button type="button" @click="runReadinessCheck()" :disabled="readinessLoading"
                        class="h-[34px] px-3 rounded-md bg-slate-800 hover:bg-slate-900 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                    <i :class="readinessLoading ? 'fas fa-spinner fa-spin' : 'fas fa-rotate'" class="text-[10px]"></i>
                    <span x-text="readinessLoading ? 'Checking...' : 'Run Self-Check'"></span>
                </button>
            </div>
        </div>

        <div class="p-3.5 space-y-2">
            <div x-show="readinessError" x-cloak class="p-2.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
                <i class="fas fa-circle-exclamation"></i>
                <span x-text="readinessError"></span>
            </div>

            <div x-show="!readinessLoading && !readinessError && readinessChecks.length === 0" class="py-4 text-center text-xs text-slate-400">
                Click "Run Self-Check" to verify live networking extensions, vault encryption, and FreeRADIUS reachability.
            </div>

            <div x-show="!readinessLoading && readinessChecks.length > 0" x-cloak class="space-y-2">
                <template x-for="(check, idx) in readinessChecks" :key="idx">
                    <div class="p-2.5 rounded-md border flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                         :class="{
                             'bg-emerald-50/60 border-emerald-200': check.status === 'PASS',
                             'bg-amber-50/60 border-amber-200': check.status === 'WARN' || check.status === 'INFO',
                             'bg-rose-50/60 border-rose-200': check.status === 'FAIL'
                         }">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[9.5px] font-bold uppercase font-mono px-1.5 py-0.5 rounded-full"
                                      :class="{
                                          'bg-emerald-100 text-emerald-800': check.status === 'PASS',
                                          'bg-amber-100 text-amber-800': check.status === 'WARN' || check.status === 'INFO',
                                          'bg-rose-100 text-rose-800': check.status === 'FAIL'
                                      }" x-text="check.status"></span>
                                <span class="text-xs font-semibold text-slate-800" x-text="check.name"></span>
                                <span class="text-[10px] font-mono text-slate-400" x-text="'(' + check.engine + ')'"></span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5" x-text="check.details"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function networkSettingsPage() {
    return {
        showRadiusSecret: false,
        showSnmpCommunity: false,
        readinessLoading: false,
        readinessError: '',
        readinessChecks: [],
        readinessTimestamp: '',

        init() {
            this.$nextTick(() => {
                const form = document.getElementById('networkSettingsForm');
                if (!form) return;

                form.querySelectorAll('input, select').forEach((el) => {
                    ['input', 'change'].forEach((evt) => {
                        el.addEventListener(evt, () => {
                            el.classList.remove('border-rose-500');
                            el.classList.add('border-slate-300');
                            const err = el.closest('div.space-y-1')?.querySelector('p.text-rose-600');
                            if (err) err.remove();
                        });
                    });
                });

                form.querySelector('.border-rose-500')?.focus();
            });
        },

        generateRadiusSecret() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_-';
            const values = new Uint32Array(32);
            crypto.getRandomValues(values);
            let secret = '';
            for (let i = 0; i < values.length; i++) {
                secret += chars.charAt(values[i] % chars.length);
            }
            const input = document.getElementById('network_radius_default_secret');
            if (input) {
                input.value = secret;
                input.dispatchEvent(new Event('input'));
                this.showRadiusSecret = true;
            }
        },

        runReadinessCheck() {
            this.readinessLoading = true;
            this.readinessError = '';
            fetch('{{ route('owner.network-engines.test-readiness') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(async (r) => {
                const data = await r.json();
                if (!r.ok || !data.success) {
                    throw new Error(data.message || 'Readiness check failed.');
                }
                this.readinessChecks = data.checks || [];
                this.readinessTimestamp = data.timestamp || '';
            })
            .catch((err) => {
                this.readinessError = err.message || 'Readiness check failed.';
            })
            .finally(() => {
                this.readinessLoading = false;
            });
        }
    };
}
</script>
@endpush
