@extends('tenant.layouts.app')

@section('title', $nas->shortname . ' - ' . __('NAS Gateway Details'))

@section('content')
<div class="space-y-3" x-data="nasShowManager()">

    <!-- Toast Notification -->
    <div x-show="toast.show"
         x-cloak
         x-transition:enter="transition ease-out duration-200 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200': toast.type === 'info'
         }">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-blue-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Compact Header Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('tenant.network.nas') }}"
               class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition flex-shrink-0"
               title="{{ __('Back to NAS Clients') }}">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <div class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                <h1 class="text-sm font-bold text-slate-900 tracking-tight truncate">{{ $nas->shortname }}</h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                      :class="isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isActive ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                    <span x-text="isActive ? i18n.active : i18n.disabled"></span>
                </span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $nas->nasname }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap">
            @if(auth()->user()->hasPermission('network.radius_diagnose'))
                <button type="button"
                        @click="triggerCoaTest()"
                        :disabled="isTestingCoa"
                        class="h-[34px] px-3 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas text-[11px]" :class="isTestingCoa ? 'fa-spinner fa-spin' : 'fa-bolt'"></i>
                    <span>{{ __('Test CoA Socket') }}</span>
                </button>
            @endif

            @if($radiusAllowed && auth()->user()->hasPermission('network.configure'))
                <button type="button"
                        @click="toggleStatus()"
                        :disabled="isTogglingStatus"
                        class="h-[34px] px-3 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas text-[11px]" :class="isActive ? 'fa-toggle-on text-emerald-600' : 'fa-toggle-off text-slate-400'"></i>
                    <span x-text="isActive ? i18n.disableNasClient : i18n.enableNasClient"></span>
                </button>

                <a href="{{ route('tenant.network.nas.edit', $nas->id) }}"
                   class="h-[34px] px-3 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center gap-1.5">
                    <i class="fas fa-pen-to-square text-[11px]"></i>
                    <span>{{ __('Edit NAS Client') }}</span>
                </a>
            @endif

            @if(auth()->user()->hasPermission('network.delete'))
                <button type="button"
                        @click="confirmDelete()"
                        :disabled="isDeleting"
                        class="h-[34px] px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-trash-can text-[11px]"></i>
                    <span>{{ __('Delete NAS Client') }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. 6-Card KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Gateway State') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate"
                      :class="isActive ? 'text-emerald-600' : 'text-slate-500'"
                      x-text="isActive ? i18n.active : i18n.disabled"></span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-signal"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Auth Port') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-blue-700 truncate">{{ $nas->ports ?: 1812 }}/UDP</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center">
                <i class="fas fa-key"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('CoA Port') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-purple-700 truncate">{{ $nas->coa_port ?: 3799 }}/UDP</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-purple-50 text-purple-600 border-purple-100 flex items-center justify-center">
                <i class="fas fa-bolt"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Platform') }}</span>
                <span class="text-[13px] font-bold leading-tight block text-slate-800 uppercase truncate">{{ $nas->type }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-server"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('RADIUS Sync') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate {{ $isSyncedInRadiusSql ? 'text-emerald-600' : 'text-slate-500' }}">
                    {{ $isSyncedInRadiusSql ? __('Synced') : __('Inactive') }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-violet-50 text-violet-600 border-violet-100 flex items-center justify-center">
                <i class="fas fa-database"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Last Auth') }}</span>
                <span class="text-[12px] font-bold font-mono leading-tight block text-slate-700 truncate">
                    {{ $nas->last_auth_at ? $nas->last_auth_at->diffForHumans() : '--' }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-100 text-slate-600 border-slate-200 flex items-center justify-center">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>

    <!-- 3. Details & Linked Fleet Router Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <!-- Client Properties -->
        <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 space-y-3">
            <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-circle-info text-cyan-600"></i>
                    <span>{{ __('FreeRADIUS Client Properties') }}</span>
                </h2>
                <button type="button"
                        @click="copyIp(@js($nas->nasname))"
                        class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-copy text-[10px] text-slate-500"></i>
                    <span>{{ __('Copy Host IP') }}</span>
                </button>
            </div>

            <dl class="divide-y divide-slate-100 text-xs">
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Shortname / Identifier') }}</dt>
                    <dd class="font-bold text-slate-900">{{ $nas->shortname }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('NAS IP Address') }}</dt>
                    <dd class="font-mono font-bold text-slate-900">{{ $nas->nasname }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Platform Type') }}</dt>
                    <dd class="font-semibold text-slate-900 uppercase">{{ $nas->type }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Auth / CoA Ports') }}</dt>
                    <dd class="font-mono font-semibold text-slate-900">{{ $nas->ports ?: 1812 }} / {{ $nas->coa_port ?: 3799 }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Virtual Server') }}</dt>
                    <dd class="font-mono text-slate-800">{{ $nas->server ?: 'default' }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Shared Secret') }}</dt>
                    <dd class="font-mono text-slate-600">{{ !empty($nas->secret) ? __('Encrypted in Vault') : '--' }}</dd>
                </div>
                <div class="py-2 flex items-center justify-between gap-2">
                    <dt class="text-slate-500">{{ __('Linked Fleet Router') }}</dt>
                    <dd>
                        @if($nas->router)
                            <a href="{{ route('tenant.network.mikrotik.show', $nas->router_id) }}"
                               class="font-semibold text-indigo-600 hover:underline inline-flex items-center gap-1">
                                <span>{{ $nas->router->name }} ({{ $nas->router->ip_address }})</span>
                                <i class="fas fa-arrow-up-right-from-square text-[9px]"></i>
                            </a>
                        @else
                            <span class="text-slate-400">--</span>
                        @endif
                    </dd>
                </div>
            </dl>

            @if($nas->description)
                <div class="p-3 rounded-lg bg-amber-50/60 border border-amber-200 text-xs text-amber-900">
                    <span class="font-bold block mb-0.5">{{ __('Notes / Description:') }}</span>
                    <span>{{ $nas->description }}</span>
                </div>
            @endif
        </section>

        <!-- Linked Router & RADIUS Status -->
        <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 space-y-3">
            <div class="pb-2.5 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-network-wired text-indigo-600"></i>
                    <span>{{ __('FreeRADIUS Integration Summary') }}</span>
                </h2>
                <span class="text-[10.5px] text-slate-400 font-mono">ID #{{ $nas->id }}</span>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">{{ __('SQL Client Table (nas)') }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isSyncedInRadiusSql ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                            {{ $isSyncedInRadiusSql ? __('Synced') : __('Inactive') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">{{ __('Last Accounting Packet') }}</span>
                        <span class="font-mono text-slate-700">{{ $nas->last_accounting_at ? $nas->last_accounting_at->diffForHumans() : '--' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">{{ __('Created') }}</span>
                        <span class="font-mono text-slate-700">{{ $nas->created_at ? $nas->created_at->format('Y-m-d H:i') : '--' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">{{ __('Updated') }}</span>
                        <span class="font-mono text-slate-700">{{ $nas->updated_at ? $nas->updated_at->format('Y-m-d H:i') : '--' }}</span>
                    </div>
                </div>

                @if(auth()->user()->hasPermission('network.radius_export'))
                    <a href="{{ route('tenant.network.nas.config') }}"
                       class="w-full h-[34px] px-3 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 transition">
                        <i class="fas fa-file-arrow-down text-violet-600 text-[11px]"></i>
                        <span>{{ __('Download FreeRADIUS clients.conf') }}</span>
                    </a>
                @endif
            </div>
        </section>
    </div>

</div>
@endsection

@push('scripts')
<script>
function nasShowManager() {
    return {
        isActive: {{ $nas->is_active ? 'true' : 'false' }},
        isTestingCoa: false,
        isTogglingStatus: false,
        isDeleting: false,
        toast: { show: false, message: '', type: 'success' },

        i18n: {
            active: @js(__('Active')),
            disabled: @js(__('Disabled')),
            nasIpAddress: @js(__('NAS IP Address')),
            disableNasClient: @js(__('Disable NAS Client')),
            enableNasClient: @js(__('Enable NAS Client')),
            sendingCoaToast: @js(__('Sending CoA / PoD packet test...')),
            coaCompletedTitle: @js(__('CoA Test Completed')),
            coaResponseTitle: @js(__('CoA Socket Response')),
            coaNoAckFallback: @js(__('No ACK received from NAS on port 3799')),
            coaNetworkError: @js(__('Network error testing CoA socket.')),
            disableConfirmTitle: @js(__('Disable NAS Client?')),
            disableConfirmText: @js(__('Disabling this NAS client removes it from the active FreeRADIUS clients list.')),
            disableConfirmBtn: @js(__('Yes, Disable')),
            statusUpdateFailed: @js(__('Failed to update NAS status.')),
            statusUpdateNetworkError: @js(__('Network error while updating NAS status.')),
            deleteTitle: @js(__('Delete NAS Gateway?')),
            deleteConfirmText: @js(__('Are you sure you want to delete NAS client') . ' ' . $nas->shortname . '?'),
            deleteConfirmBtn: @js(__('Yes, Delete Gateway')),
            deletingNas: @js(__('Deleting NAS Client...')),
            deleteFailed: @js(__('Failed to delete NAS client.')),
            rateLimitExceeded: @js(__('Rate limit exceeded. Please wait a moment before retrying.')),
            cancelBtn: @js(__('Cancel')),
            copiedSuffix: @js(__('copied to clipboard!')),
            copyFailed: @js(__('Failed to copy to clipboard.')),
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => { this.toast.show = false; }, 3500);
        },

        copyIp(ip) {
            if (!ip) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(ip).then(() => {
                    this.showToast(`${this.i18n.nasIpAddress} ${this.i18n.copiedSuffix}`, 'success');
                }).catch(() => {
                    this.showToast(this.i18n.copyFailed, 'error');
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = ip;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy')
                        ? this.showToast(`${this.i18n.nasIpAddress} ${this.i18n.copiedSuffix}`, 'success')
                        : this.showToast(this.i18n.copyFailed, 'error');
                } catch (e) {
                    this.showToast(this.i18n.copyFailed, 'error');
                } finally {
                    document.body.removeChild(ta);
                }
            }
        },

        async triggerCoaTest() {
            if (this.isTestingCoa) return;
            this.isTestingCoa = true;
            try {
                this.showToast(this.i18n.sendingCoaToast, 'info');
                const res = await fetch(@js(route('tenant.network.nas.test-coa', $nas->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    }
                });
                if (res.status === 429) {
                    this.showToast(this.i18n.rateLimitExceeded, 'error');
                    return;
                }
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    Swal.fire({ icon: 'success', title: this.i18n.coaCompletedTitle, text: data.message, timer: 2500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'warning', title: this.i18n.coaResponseTitle, text: data.message || this.i18n.coaNoAckFallback });
                }
            } catch (e) {
                this.showToast(this.i18n.coaNetworkError, 'error');
            } finally {
                this.isTestingCoa = false;
            }
        },

        toggleStatus() {
            if (this.isTogglingStatus) return;
            const desiredState = !this.isActive;
            if (!desiredState && typeof Swal !== 'undefined') {
                Swal.fire({
                    title: this.i18n.disableConfirmTitle,
                    text: this.i18n.disableConfirmText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d97706',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.disableConfirmBtn,
                    cancelButtonText: this.i18n.cancelBtn,
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) this.executeToggleStatus(desiredState);
                });
                return;
            }
            this.executeToggleStatus(desiredState);
        },

        async executeToggleStatus(desiredState) {
            this.isTogglingStatus = true;
            try {
                const res = await fetch(@js(route('tenant.network.nas.toggle-status', $nas->id)), {
                    method: 'PATCH',
                    body: JSON.stringify({ is_active: desiredState }),
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.isActive = !!data.is_active;
                    this.showToast(data.message, this.isActive ? 'success' : 'info');
                } else {
                    this.showToast(data.errors?.nas?.[0] || data.message || this.i18n.statusUpdateFailed, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.statusUpdateNetworkError, 'error');
            } finally {
                this.isTogglingStatus = false;
            }
        },

        confirmDelete() {
            if (this.isDeleting) return;
            Swal.fire({
                title: this.i18n.deleteTitle,
                text: this.i18n.deleteConfirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.deleteConfirmBtn,
                cancelButtonText: this.i18n.cancelBtn,
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) this.executeDelete();
            });
        },

        async executeDelete() {
            this.isDeleting = true;
            Swal.fire({ title: this.i18n.deletingNas, allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const res = await fetch(@js(route('tenant.network.nas.destroy', $nas->id)), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    Swal.fire({ icon: 'success', title: data.message, timer: 1400, showConfirmButton: false });
                    setTimeout(() => { window.location.href = @js(route('tenant.network.nas')); }, 600);
                } else {
                    const errMsg = data.errors?.nas?.[0] || data.message || this.i18n.deleteFailed;
                    Swal.fire({ icon: 'error', title: this.i18n.deleteFailed, text: errMsg, confirmButtonColor: '#e11d48' });
                }
            } catch (e) {
                this.showToast(this.i18n.deleteFailed, 'error');
            } finally {
                this.isDeleting = false;
            }
        }
    };
}
</script>
@endpush
