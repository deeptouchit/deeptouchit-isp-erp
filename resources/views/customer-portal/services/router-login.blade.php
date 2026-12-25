@extends('customer-portal.layouts.app')

@section('title', __('Router Login'))
@section('page_title', __('Router Login'))

@section('content')
<div class="space-y-4">
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ __('Home Wi-Fi Router Admin') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Connect to your home Wi-Fi to open your router gateway automatically.') }}</p>
            </div>
            <a href="{{ route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition">
                {{ __('Back') }}
            </a>
        </div>

        <div id="gateway-status-box" class="mt-4 rounded-xl border border-indigo-200/80 bg-indigo-50/70 p-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-indigo-700">{{ __('Detected Router Gateway') }}</div>
                    <div id="detected-gateway-label" class="text-base font-bold font-mono text-slate-900 mt-0.5">{{ __('Scanning local network...') }}</div>
                    <p id="detected-gateway-hint" class="text-xs text-slate-600 mt-0.5">{{ __('Checking common router gateways (192.168.0.1, 192.168.1.1, etc.)') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="rescan-gateway-btn"
                            class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition">
                        {{ __('Rescan') }}
                    </button>
                    <a id="open-router-btn" href="http://192.168.0.1" target="_blank" rel="noopener noreferrer"
                       class="rounded-lg bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition shadow-2xs">
                        {{ __('Open Router Admin') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100">
            <label for="manual-gateway-input" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Custom Router Gateway IP / URL') }}</label>
            <form id="manual-gateway-form" class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="manual-gateway-input" placeholder="192.168.0.1"
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:border-indigo-500 focus:ring-indigo-500">
                <button type="submit"
                        class="rounded-lg bg-slate-800 hover:bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition">
                    {{ __('Open Gateway') }}
                </button>
            </form>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 mb-2.5">{{ __('Quick Gateway Shortcuts') }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach (['192.168.0.1', '192.168.1.1', '192.168.31.1', '192.168.10.1', '192.168.2.1', '192.168.50.1', '192.168.100.1', '10.0.0.1'] as $gw)
                <a href="http://{{ $gw }}" target="_blank" rel="noopener noreferrer"
                   class="rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-200 px-3 py-2 text-center text-xs font-mono font-semibold text-slate-800 transition">
                    {{ $gw }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 mb-2">{{ __('Important Notes') }}</h3>
        <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4">
            <li>{{ __('You must be connected to your home Wi-Fi network (not mobile data) to open your router admin page.') }}</li>
            <li>{{ __('The router admin page opens in a new browser tab over local HTTP.') }}</li>
            <li>{{ __('If you forgot your router admin password, check the sticker on the back of your router or contact support.') }}</li>
        </ul>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const candidates = ['192.168.0.1', '192.168.1.1', '192.168.31.1', '192.168.10.1', '192.168.2.1', '192.168.50.1', '192.168.100.1', '10.0.0.1'];
    const labelEl = document.getElementById('detected-gateway-label');
    const hintEl = document.getElementById('detected-gateway-hint');
    const openBtn = document.getElementById('open-router-btn');
    const rescanBtn = document.getElementById('rescan-gateway-btn');
    const manualForm = document.getElementById('manual-gateway-form');
    const manualInput = document.getElementById('manual-gateway-input');
    const storageKey = 'portal_saved_router_gateway';

    function setGateway(gw, sourceText) {
        const clean = gw.replace(/^https?:\/\//i, '').replace(/\/+$/, '');
        labelEl.textContent = clean;
        hintEl.textContent = sourceText;
        openBtn.href = 'http://' + clean;
        manualInput.value = clean;
    }

    function probeGateway(ip) {
        return new Promise((resolve) => {
            const controller = new AbortController();
            const timer = setTimeout(() => {
                controller.abort();
                resolve(null);
            }, 1200);

            fetch('http://' + ip + '/', { mode: 'no-cors', cache: 'no-store', signal: controller.signal })
                .then(() => {
                    clearTimeout(timer);
                    resolve(ip);
                })
                .catch(() => {
                    clearTimeout(timer);
                    resolve(null);
                });
        });
    }

    async function scanGateways() {
        labelEl.textContent = @json(__('Scanning local network...'));
        hintEl.textContent = @json(__('Checking common router gateways (192.168.0.1, 192.168.1.1, etc.)'));

        const results = await Promise.all(candidates.map(probeGateway));
        const found = results.find(Boolean);

        if (found) {
            localStorage.setItem(storageKey, found);
            setGateway(found, @json(__('Gateway responded on your current Wi-Fi network.')));
            return;
        }

        const saved = localStorage.getItem(storageKey);
        if (saved) {
            setGateway(saved, @json(__('Using your last saved router gateway. Make sure you are on home Wi-Fi.')));
            return;
        }

        setGateway('192.168.0.1', @json(__('Could not auto-detect. Connect to home Wi-Fi or enter your gateway IP below.')));
    }

    rescanBtn.addEventListener('click', scanGateways);

    manualForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const raw = manualInput.value.trim();
        if (!raw) return;
        const clean = raw.replace(/^https?:\/\//i, '').replace(/\/+$/, '');
        localStorage.setItem(storageKey, clean);
        setGateway(clean, @json(__('Custom gateway saved.')));
        window.open('http://' + clean, '_blank', 'noopener,noreferrer');
    });

    scanGateways();
});
</script>
@endpush
