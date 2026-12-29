@extends('tenant.layouts.app')

@section('title', __('WhatsApp Gateway') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    <style>
        [x-cloak] { display: none !important; }
    </style>
@endpush

@section('content')
<div class="space-y-3" x-data="whatsappGatewayPanel({
    initialStatus: @js($liveStatus['status'] ?? $setting->status),
    initialPhone: @js($liveStatus['connectedPhone'] ?? $setting->connected_phone),
    initialError: @js($liveStatus['error'] ?? $setting->last_error),
    planAllowed: @js($planAllowed),
    configured: @js($gatewayConfigured),
    connectUrl: @js(route('tenant.settings.whatsapp.connect')),
    qrUrl: @js(route('tenant.settings.whatsapp.qr')),
    statusUrl: @js(route('tenant.settings.whatsapp.status')),
    disconnectUrl: @js(route('tenant.settings.whatsapp.disconnect')),
    csrf: @js(csrf_token()),
})">

    {{-- 1. Compact Header Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fab fa-whatsapp"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('WhatsApp Gateway') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.settings.sms-gateway') }}" class="h-[34px] px-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-comment-sms text-[11px]"></i>
                <span>{{ __('SMS Templates') }}</span>
            </a>
            <button type="button"
                    @click="connect()"
                    :disabled="!planAllowed || !configured || loading || status === 'connected'"
                    class="h-[34px] px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas" :class="loading ? 'fa-spinner fa-spin' : 'fa-qrcode'"></i>
                <span x-text="status === 'connected' ? @js(__('Connected')) : @js(__('Connect QR'))"></span>
            </button>
        </div>
    </div>

    {{-- Plan Disabled Notice --}}
    @if(!$planAllowed)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-md px-3 py-2 text-xs flex items-center gap-2">
            <i class="fas fa-lock text-amber-600"></i>
            <span>{{ __('WhatsApp Gateway is not enabled on your current plan. Please contact the platform owner to activate it.') }}</span>
        </div>
    @elseif(!$gatewayConfigured)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-md px-3 py-2 text-xs flex items-center gap-2">
            <i class="fas fa-triangle-exclamation text-amber-600"></i>
            <span>{{ __('WhatsApp gateway service is not configured yet on this server.') }}</span>
        </div>
    @endif

    {{-- 2. KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Status') }}</div>
                <div class="text-sm font-bold text-slate-800 truncate capitalize" x-text="statusLabel()">{{ $liveStatus['status'] ?? $setting->status }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                 :class="status === 'connected' ? 'bg-emerald-50 text-emerald-600' : (status === 'qr_ready' ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500')">
                <i class="fas fa-signal text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Connected Phone') }}</div>
                <div class="text-sm font-bold font-mono text-slate-800 truncate" x-text="phone || '—'">{{ $liveStatus['connectedPhone'] ?? $setting->connected_phone ?? '—' }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-phone text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Sent Today') }}</div>
                <div class="text-sm font-bold font-mono text-slate-800 truncate">{{ $sentToday }} / {{ $effectiveLimit }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-paper-plane text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ __('Auto Send') }}</div>
                <div class="text-sm font-bold {{ $setting->is_enabled ? 'text-emerald-600' : 'text-slate-500' }} truncate">{{ $setting->is_enabled ? __('Enabled') : __('Disabled') }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bolt text-xs"></i>
            </div>
        </div>
    </div>

    {{-- 3. QR + Settings + Test Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- QR Connection Card --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-3 space-y-2.5">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Device Connection') }}</h2>
                <button type="button" @click="refreshStatus()" class="text-[11px] font-semibold text-cyan-600 hover:underline">{{ __('Refresh') }}</button>
            </div>

            <div class="flex flex-col items-center justify-center text-center py-2">
                <template x-if="qrDataUrl && status !== 'connected'">
                    <div class="space-y-2">
                        <img :src="qrDataUrl" alt="WhatsApp QR" class="w-52 h-52 mx-auto rounded-md border border-slate-200 p-1 bg-white">
                        <p class="text-[11px] text-slate-600">{{ __('Open WhatsApp on your phone → Linked Devices → Link a Device → Scan this QR code.') }}</p>
                    </div>
                </template>
                <template x-if="status === 'connected'">
                    <div class="space-y-2 py-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto text-xl border border-emerald-200">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="text-xs font-bold text-emerald-700">{{ __('WhatsApp is connected') }}</div>
                        <div class="text-xs font-mono text-slate-600" x-text="phone || '—'"></div>
                        <button type="button" @click="disconnect()" :disabled="loading" class="h-[34px] px-3 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold">
                            <i class="fas fa-unlink mr-1"></i>{{ __('Disconnect') }}
                        </button>
                    </div>
                </template>
                <template x-if="!qrDataUrl && status !== 'connected'">
                    <div class="py-5 space-y-2">
                        <i class="fab fa-whatsapp text-4xl text-slate-300"></i>
                        <p class="text-xs text-slate-500">{{ __('Click Connect QR to link your WhatsApp number.') }}</p>
                    </div>
                </template>
                <div x-cloak x-show="errorMsg" class="mt-2 text-[11px] text-rose-600 bg-rose-50 border border-rose-200 rounded-md px-2.5 py-1.5 w-full text-left" x-text="errorMsg"></div>
            </div>
        </div>

        {{-- Gateway Settings Form --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-3">
            <h2 class="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2 mb-3">{{ __('Anti-Ban & Auto-Send Settings') }}</h2>
            <form method="POST" action="{{ route('tenant.settings.whatsapp.settings.update') }}" novalidate class="space-y-2.5">
                @csrf
                <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_enabled" value="1" {{ old('is_enabled', $setting->is_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>{{ __('Enable Auto WhatsApp') }}</span>
                </label>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Daily Limit') }} <span class="text-rose-500">*</span></label>
                    <input type="number" name="daily_limit" value="{{ old('daily_limit', $setting->daily_limit) }}" class="w-full h-[34px] px-2.5 text-xs rounded-md border {{ $errors->has('daily_limit') ? 'border-rose-500' : 'border-slate-300' }} focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
                    @error('daily_limit') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Min Delay (sec)') }} <span class="text-rose-500">*</span></label>
                        <input type="number" name="delay_min_sec" value="{{ old('delay_min_sec', $setting->delay_min_sec) }}" class="w-full h-[34px] px-2.5 text-xs rounded-md border {{ $errors->has('delay_min_sec') ? 'border-rose-500' : 'border-slate-300' }} focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
                        @error('delay_min_sec') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Max Delay (sec)') }} <span class="text-rose-500">*</span></label>
                        <input type="number" name="delay_max_sec" value="{{ old('delay_max_sec', $setting->delay_max_sec) }}" class="w-full h-[34px] px-2.5 text-xs rounded-md border {{ $errors->has('delay_max_sec') ? 'border-rose-500' : 'border-slate-300' }} focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
                        @error('delay_max_sec') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" {{ !$planAllowed ? 'disabled' : '' }} class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:bg-slate-300 text-white text-xs font-semibold">
                    {{ __('Save Settings') }}
                </button>
            </form>
        </div>

        {{-- Test WhatsApp Form --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-3">
            <h2 class="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2 mb-3">{{ __('Test WhatsApp') }}</h2>
            <form method="POST" action="{{ route('tenant.settings.whatsapp.test') }}" novalidate class="space-y-2.5">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Phone Number') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="test_phone" value="{{ old('test_phone') }}" placeholder="01XXXXXXXXX" class="w-full h-[34px] px-2.5 text-xs rounded-md border {{ $errors->has('test_phone') ? 'border-rose-500' : 'border-slate-300' }} focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
                    @error('test_phone') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Message') }} <span class="text-rose-500">*</span></label>
                    <textarea name="test_message" rows="3" placeholder="{{ __('Hello from ISP WhatsApp Gateway!') }}" class="w-full px-2.5 py-2 text-xs rounded-md border {{ $errors->has('test_message') ? 'border-rose-500' : 'border-slate-300' }} focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">{{ old('test_message') }}</textarea>
                    @error('test_message') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" {{ !$planAllowed ? 'disabled' : '' }} class="h-[34px] px-4 rounded-md bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white text-xs font-semibold">
                    <i class="fab fa-whatsapp mr-1"></i>{{ __('Send Test') }}
                </button>
            </form>
        </div>
    </div>

    {{-- 4. Filter Toolbar --}}
    <form method="GET" action="{{ route('tenant.settings.whatsapp.index') }}" class="bg-white rounded-md border border-slate-200 shadow-xs p-2.5 flex flex-col sm:flex-row sm:items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search phone, event or message...') }}" class="flex-1 h-[34px] px-2.5 text-xs rounded-md border border-slate-300 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500">
        <div class="grid grid-cols-2 sm:flex items-center gap-2">
            <select name="status" class="h-[34px] px-2.5 text-xs rounded-md border border-slate-300 bg-white">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach(['sent', 'failed', 'skipped', 'queued'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="per_page" class="h-[34px] px-2.5 text-xs rounded-md border border-slate-300 bg-white">
                @foreach([10, 20, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ (int)$perPage === $pp ? 'selected' : '' }}>{{ $pp }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap">{{ __('Filter') }}</button>
            <a href="{{ route('tenant.settings.whatsapp.index') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center whitespace-nowrap">{{ __('Reset') }}</a>
        </div>
    </form>

    {{-- 5. WhatsApp Logs Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center font-semibold">{{ __('Time') }}</th>
                        <th class="text-center font-semibold">{{ __('Phone') }}</th>
                        <th class="text-center font-semibold">{{ __('Event') }}</th>
                        <th class="text-center font-semibold">{{ __('Message') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="text-center font-semibold">{{ __('Error') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-center font-mono whitespace-nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('d M Y, h:i A') }}</td>
                            <td class="text-center font-mono whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="text-center whitespace-nowrap">{{ $log->event_type }}</td>
                            <td class="text-left whitespace-nowrap max-w-[300px] truncate" title="{{ $log->message }}">{{ \Illuminate\Support\Str::limit($log->message, 60) }}</td>
                            <td class="text-center whitespace-nowrap">
                                @php
                                    $badge = match($log->status) {
                                        'sent' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'skipped' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badge }}">{{ ucfirst($log->status) }}</span>
                            </td>
                            <td class="text-left whitespace-nowrap max-w-[220px] truncate text-rose-600" title="{{ $log->error_message }}">{{ $log->error_message ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6 text-xs text-slate-400">{{ __('No WhatsApp logs found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-3 py-2 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function whatsappGatewayPanel(cfg) {
    return {
        status: cfg.initialStatus || 'disconnected',
        phone: cfg.initialPhone || null,
        errorMsg: cfg.initialError || null,
        qrDataUrl: null,
        loading: false,
        pollTimer: null,
        planAllowed: cfg.planAllowed,
        configured: cfg.configured,

        init() {
            if (this.status === 'qr_ready' || this.status === 'connecting') {
                this.startPolling();
            }
        },
        statusLabel() {
            const labels = {
                connected: @js(__('Connected')),
                qr_ready: @js(__('QR Ready')),
                connecting: @js(__('Connecting')),
                disconnected: @js(__('Disconnected')),
            };
            return labels[this.status] || this.status;
        },
        async connect() {
            this.loading = true;
            this.errorMsg = null;
            try {
                const res = await fetch(cfg.connectUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' },
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    this.errorMsg = json.error || @js(__('Unable to start connection.'));
                } else {
                    this.status = json.data?.status || 'connecting';
                    this.startPolling();
                    await this.fetchQr();
                }
            } catch (e) {
                this.errorMsg = @js(__('Network error while connecting.'));
            } finally {
                this.loading = false;
            }
        },
        async fetchQr() {
            try {
                const res = await fetch(cfg.qrUrl, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json.ok && json.data) {
                    this.status = json.data.status || this.status;
                    this.qrDataUrl = json.data.qrDataUrl || null;
                    this.phone = json.data.connectedPhone || this.phone;
                    if (this.status === 'connected') {
                        this.stopPolling();
                        this.qrDataUrl = null;
                    }
                }
            } catch (e) {
                // silent poll retry
            }
        },
        async refreshStatus() {
            try {
                const res = await fetch(cfg.statusUrl, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                this.status = json.status || 'disconnected';
                this.phone = json.connectedPhone || null;
                this.errorMsg = json.error || null;
                if (this.status === 'qr_ready') {
                    await this.fetchQr();
                }
            } catch (e) {
                this.errorMsg = @js(__('Unable to refresh status.'));
            }
        },
        async disconnect() {
            this.loading = true;
            this.errorMsg = null;
            try {
                const res = await fetch(cfg.disconnectUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' },
                });
                const json = await res.json();
                this.status = 'disconnected';
                this.phone = null;
                this.qrDataUrl = null;
                this.stopPolling();
                if (!json.ok && json.error) {
                    this.errorMsg = json.error;
                }
            } catch (e) {
                this.errorMsg = @js(__('Network error while disconnecting.'));
            } finally {
                this.loading = false;
            }
        },
        startPolling() {
            this.stopPolling();
            this.pollTimer = setInterval(() => this.fetchQr(), 3000);
        },
        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        }
    };
}
</script>
@endpush
