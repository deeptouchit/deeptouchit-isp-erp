<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Online Bill Payment') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased flex flex-col items-center justify-center p-3 sm:p-6">
@php
    $lookupUrl = $isSlugRoute
        ? route('public.payment.slug.lookup', ['tenant' => $tenant->slug])
        : route('public.payment.lookup');
    $checkoutUrl = $isSlugRoute
        ? route('public.payment.slug.checkout', ['tenant' => $tenant->slug])
        : route('public.payment.checkout');
    $loginUrl = route('customer.portal.clean.login', ['tenant' => $tenant->slug]);
    $logoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? ''));
    $logoUrl = $logoPath !== '' ? asset('storage/' . ltrim($logoPath, '/')) : null;
@endphp

<main class="w-full max-w-md space-y-3">
    {{-- Brand Header Card --}}
    <header class="bg-white rounded-lg border border-slate-200 shadow-sm p-4 flex items-center gap-3">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $tenant->company_name ?? $tenant->name }}" class="w-10 h-10 rounded-md object-contain border border-slate-100 bg-white flex-shrink-0">
        @else
            <div class="w-10 h-10 rounded-md bg-cyan-600 text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                {{ mb_strtoupper(mb_substr($tenant->company_name ?? $tenant->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0 flex-1">
            <h1 class="text-base font-bold text-slate-900 truncate">{{ $tenant->company_name ?? $tenant->name }}</h1>
            <p class="text-xs text-slate-500 truncate">{{ __('Quick Online Bill Payment') }}</p>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div role="status" class="rounded-md bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="rounded-md bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-md bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Customer Lookup Card --}}
    <section class="bg-white rounded-lg border border-slate-200 shadow-sm p-4 space-y-3">
        <form id="public-lookup-form" class="space-y-2.5">
            <div>
                <label for="lookup-identifier" class="block text-xs font-semibold text-slate-700 mb-1">
                    {{ __('Customer ID, Username, Mobile, or Invoice No') }}
                </label>
                <div class="flex gap-2">
                    <input
                        id="lookup-identifier"
                        type="text"
                        name="identifier"
                        required
                        autocomplete="off"
                        placeholder="{{ __('e.g. CUS-1001 or 017XXXXXXXX') }}"
                        class="flex-1 min-w-0 h-[38px] px-3 rounded-md border border-slate-300 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500/20"
                    >
                    <button
                        id="lookup-submit-btn"
                        type="submit"
                        class="h-[38px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap transition focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-1 disabled:opacity-60"
                    >
                        {{ __('Check Bill') }}
                    </button>
                </div>
            </div>
            <p id="lookup-error" role="alert" class="hidden text-xs text-rose-700 font-medium"></p>
        </form>
    </section>

    {{-- Bill Summary & Checkout Card (Revealed after lookup) --}}
    <section id="bill-result-card" class="hidden bg-white rounded-lg border border-slate-200 shadow-sm p-4 space-y-4">
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="min-w-0">
                <p id="res-customer-name" class="text-sm font-bold text-slate-900 truncate"></p>
                <p class="text-xs text-slate-500 font-mono truncate">
                    <span id="res-customer-id"></span> &middot; <span id="res-customer-phone"></span>
                </p>
            </div>
            <span id="res-customer-status" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 flex-shrink-0"></span>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-600">
            <span>{{ __('Package') }}</span>
            <span id="res-package-name" class="font-semibold text-slate-800"></span>
        </div>

        <div id="no-due-box" class="hidden rounded-md bg-emerald-50 border border-emerald-200 p-3 text-center text-xs font-medium text-emerald-800">
            {{ __('No unpaid or due invoice found for this account.') }}
        </div>

        <form id="public-checkout-form" method="POST" action="{{ $checkoutUrl }}" class="hidden space-y-3.5">
            @csrf
            <input type="hidden" name="customer_id" id="checkout-customer-id" value="">
            <input type="hidden" name="invoice_id" id="checkout-invoice-id" value="">
            <input type="hidden" name="gateway" id="checkout-gateway" value="">
            <input type="hidden" name="idempotency_key" id="checkout-idempotency-key" value="">

            <div class="space-y-1.5">
                <p class="text-xs font-semibold text-slate-700">{{ __('Select Due Invoice') }}</p>
                <div id="invoice-list" class="space-y-2"></div>
            </div>

            <div class="space-y-1.5">
                <p class="text-xs font-semibold text-slate-700">{{ __('Payment Method') }}</p>
                <div id="gateway-list" class="grid grid-cols-2 gap-2"></div>
                <p id="no-gateway-msg" class="hidden text-xs text-rose-700">{{ __('No online payment gateway is currently active.') }}</p>
            </div>

            <button
                id="pay-now-btn"
                type="submit"
                class="w-full h-10 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-1 disabled:opacity-60"
            >
                {{ __('Pay Now') }}
            </button>
        </form>
    </section>

    <footer class="text-center text-xs text-slate-500 pt-1">
        <a href="{{ $loginUrl }}" class="text-cyan-700 hover:underline font-medium">
            {{ __('Sign in to Customer Portal') }}
        </a>
    </footer>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const lookupForm = document.getElementById('public-lookup-form');
    const identifierInput = document.getElementById('lookup-identifier');
    const lookupBtn = document.getElementById('lookup-submit-btn');
    const lookupError = document.getElementById('lookup-error');
    const resultCard = document.getElementById('bill-result-card');
    const noDueBox = document.getElementById('no-due-box');
    const checkoutForm = document.getElementById('public-checkout-form');
    const invoiceList = document.getElementById('invoice-list');
    const gatewayList = document.getElementById('gateway-list');
    const noGatewayMsg = document.getElementById('no-gateway-msg');
    const payNowBtn = document.getElementById('pay-now-btn');

    const checkoutCustomerId = document.getElementById('checkout-customer-id');
    const checkoutInvoiceId = document.getElementById('checkout-invoice-id');
    const checkoutGateway = document.getElementById('checkout-gateway');
    const checkoutIdemKey = document.getElementById('checkout-idempotency-key');

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function generateKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'pub-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    lookupForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const identifier = identifierInput.value.trim();
        if (!identifier) return;

        lookupError.classList.add('hidden');
        lookupError.textContent = '';
        lookupBtn.disabled = true;
        lookupBtn.textContent = @json(__('Checking...'));

        try {
            const response = await fetch(@json($lookupUrl), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ identifier }),
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                resultCard.classList.add('hidden');
                lookupError.textContent = data.message || @json(__('Unable to find customer details.'));
                lookupError.classList.remove('hidden');
                return;
            }

            document.getElementById('res-customer-name').textContent = data.customer.masked_name;
            document.getElementById('res-customer-id').textContent = data.customer.customer_id;
            document.getElementById('res-customer-phone').textContent = data.customer.masked_phone;
            document.getElementById('res-customer-status').textContent = data.customer.status;
            document.getElementById('res-package-name').textContent = data.customer.package_name;

            checkoutCustomerId.value = data.customer.id;
            resultCard.classList.remove('hidden');

            if (!data.invoices || data.invoices.length === 0) {
                noDueBox.classList.remove('hidden');
                checkoutForm.classList.add('hidden');
                return;
            }

            noDueBox.classList.add('hidden');
            checkoutForm.classList.remove('hidden');

            invoiceList.innerHTML = '';
            data.invoices.forEach(function (inv, idx) {
                const label = document.createElement('label');
                label.className = 'flex items-center justify-between gap-2 p-2.5 rounded-md border border-slate-200 cursor-pointer hover:border-cyan-500 transition';
                label.innerHTML = `
                    <div class="flex items-center gap-2 min-w-0">
                        <input type="radio" name="invoice_radio" value="${escapeHtml(inv.id)}" ${idx === 0 ? 'checked' : ''} class="text-cyan-600 focus:ring-cyan-500">
                        <div class="min-w-0">
                            <p class="text-xs font-bold font-mono text-slate-800 truncate">#${escapeHtml(inv.invoice_no)}</p>
                            <p class="text-[11px] text-slate-500 truncate">${escapeHtml(inv.billing_month)} &middot; ${escapeHtml(inv.due_date)}</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold font-mono text-slate-900 whitespace-nowrap">${escapeHtml(inv.formatted_due)}</span>
                `;
                label.querySelector('input').addEventListener('change', function () {
                    checkoutInvoiceId.value = inv.id;
                    checkoutIdemKey.value = generateKey();
                });
                invoiceList.appendChild(label);
            });
            checkoutInvoiceId.value = data.invoices[0].id;

            gatewayList.innerHTML = '';
            const gateways = data.gateways || [];
            if (gateways.length === 0) {
                noGatewayMsg.classList.remove('hidden');
                payNowBtn.disabled = true;
            } else {
                noGatewayMsg.classList.add('hidden');
                payNowBtn.disabled = false;
                const defaultGw = gateways.find((g) => g.adapter) || gateways[0];
                checkoutGateway.value = defaultGw.slug;

                gateways.forEach(function (gw) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const isSelected = gw.slug === checkoutGateway.value;
                    btn.className = 'gw-btn h-10 px-3 rounded-md border text-xs font-semibold flex items-center justify-center gap-2 transition '
                        + (isSelected ? 'border-cyan-600 bg-cyan-50 text-cyan-800' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300');
                    btn.innerHTML = gw.logo_url
                        ? `<img src="${escapeHtml(gw.logo_url)}" alt="${escapeHtml(gw.name)}" class="h-5 w-auto object-contain"><span>${escapeHtml(gw.name)}</span>`
                        : `<span>${escapeHtml(gw.name)}</span>`;
                    btn.addEventListener('click', function () {
                        checkoutGateway.value = gw.slug;
                        gatewayList.querySelectorAll('.gw-btn').forEach(function (el) {
                            el.className = 'gw-btn h-10 px-3 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-semibold flex items-center justify-center gap-2 transition';
                        });
                        btn.className = 'gw-btn h-10 px-3 rounded-md border border-cyan-600 bg-cyan-50 text-cyan-800 text-xs font-semibold flex items-center justify-center gap-2 transition';
                    });
                    gatewayList.appendChild(btn);
                });
            }

            checkoutIdemKey.value = generateKey();
        } catch (err) {
            lookupError.textContent = @json(__('Network error. Please try again.'));
            lookupError.classList.remove('hidden');
        } finally {
            lookupBtn.disabled = false;
            lookupBtn.textContent = @json(__('Check Bill'));
        }
    });

    checkoutForm.addEventListener('submit', function () {
        if (!checkoutIdemKey.value) {
            checkoutIdemKey.value = generateKey();
        }
        payNowBtn.disabled = true;
        payNowBtn.textContent = @json(__('Redirecting...'));
    });
});
</script>
</body>
</html>
