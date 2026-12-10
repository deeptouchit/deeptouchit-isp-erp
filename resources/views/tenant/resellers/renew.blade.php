<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Panel Renewal Required') }} — {{ $reseller->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 text-slate-800 antialiased">
    <div class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-lock text-base"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base font-bold text-slate-900 truncate">{{ $reseller->name }}</h1>
                    <p class="text-xs text-slate-500">{{ __('Reseller Panel Subscription Expired') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                {{ __('Expired') }}
            </span>
        </div>

        <div class="p-6 space-y-5">
            @if(session('error'))
                <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('Total Due') }}</div>
                    <div class="mt-1 text-lg font-bold font-mono text-rose-600">@currency($totalDue)</div>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('Wallet Balance') }}</div>
                    <div class="mt-1 text-lg font-bold font-mono text-emerald-600">@currency((float) $reseller->wallet_balance)</div>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('Expiry Date') }}</div>
                    <div class="mt-1 text-sm font-bold font-mono text-slate-800">
                        {{ $reseller->panel_expiry_date ? $reseller->panel_expiry_date->format('d M Y') : __('Expired') }}
                    </div>
                </div>
            </div>

            {{-- Unpaid Invoices --}}
            @if($unpaidInvoices->isNotEmpty())
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700 uppercase tracking-wide">
                        {{ __('Due Invoices') }}
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($unpaidInvoices as $inv)
                            @php
                                $availableWallet = (float) $reseller->wallet_balance + (float) $reseller->credit_limit;
                                $canPayWallet = $availableWallet >= (float) $inv->due_amount;
                            @endphp
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                                        <span class="text-[11px] px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-semibold">
                                            {{ $inv->billing_month ?: __('Subscription') }}
                                        </span>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ __('Due Amount') }}: <span class="font-mono font-bold text-rose-600">@currency((float) $inv->due_amount)</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    {{-- Option 1: Pay from Wallet --}}
                                    <button type="button"
                                            onclick="payWithWallet({{ $inv->id }}, '{{ $inv->invoice_no }}')"
                                            @if(!$canPayWallet) disabled @endif
                                            class="h-[34px] px-3.5 rounded-md text-xs font-semibold inline-flex items-center gap-1.5 transition
                                                {{ $canPayWallet ? 'bg-cyan-600 hover:bg-cyan-700 text-white cursor-pointer' : 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed' }}">
                                        <i class="fas fa-wallet text-[11px]"></i>
                                        <span>{{ __('Pay from Wallet') }}</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                    {{ __('No pending invoice was found, but your panel is marked as expired. Please contact the ISP administrator.') }}
                </div>
            @endif

            {{-- Option 2: Online Payment Gateway --}}
            <div class="border border-slate-200 rounded-lg p-4 bg-slate-50/60">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700 flex items-center gap-1.5">
                        <i class="fas fa-credit-card text-cyan-600"></i>
                        {{ __('Online Payment Gateway') }}
                    </h2>
                </div>
                @if(count($activeGateways) > 0)
                    <p class="text-xs text-slate-600 mb-3">{{ __('Select an active online payment gateway and click Pay Now:') }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="gateway-grid">
                        @foreach($activeGateways as $idx => $gw)
                            @php
                                $slug = strtolower((string) $gw->slug);
                                $brandMap = [
                                    'bkash'  => ['bg' => 'bg-pink-50 border-pink-200 text-pink-600', 'icon' => 'fas fa-mobile-screen-button'],
                                    'nagad'  => ['bg' => 'bg-orange-50 border-orange-200 text-orange-600', 'icon' => 'fas fa-wallet'],
                                    'rocket' => ['bg' => 'bg-purple-50 border-purple-200 text-purple-600', 'icon' => 'fas fa-rocket'],
                                    'card'   => ['bg' => 'bg-blue-50 border-blue-200 text-blue-600', 'icon' => 'fas fa-credit-card'],
                                    'bank'   => ['bg' => 'bg-emerald-50 border-emerald-200 text-emerald-600', 'icon' => 'fas fa-building-columns'],
                                ];
                                $brand = $brandMap[$slug] ?? ['bg' => 'bg-cyan-50 border-cyan-200 text-cyan-600', 'icon' => 'fas fa-globe'];
                                $logoUrl = $gw->logo_url ?? (!empty($gw->logo_path) ? asset('storage/' . ltrim($gw->logo_path, '/')) : null);
                            @endphp
                            <button type="button"
                                    data-gateway-slug="{{ $gw->slug }}"
                                    data-gateway-name="{{ $gw->name }}"
                                    onclick="selectGateway(this)"
                                    class="gateway-card relative p-4 rounded-xl border text-center flex flex-col items-center justify-center gap-2 transition cursor-pointer {{ $idx === 0 ? 'border-cyan-500 ring-2 ring-cyan-500/20 bg-cyan-50/30' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                                <span class="w-11 h-11 rounded-xl border border-slate-200 bg-white flex items-center justify-center shrink-0 overflow-hidden p-1.5">
                                    @if($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="{{ $gw->name }}" class="w-full h-full object-contain">
                                    @else
                                        <i class="{{ $brand['icon'] }} text-base {{ str_replace(['bg-', 'border-'], '', $brand['bg']) }}"></i>
                                    @endif
                                </span>
                                <span class="block text-xs font-bold text-slate-800">{{ $gw->name }}</span>
                            </button>
                        @endforeach
                    </div>

                    @php $firstGw = $activeGateways->first(); @endphp
                    <div class="mt-4">
                        <button type="button"
                                id="pay-now-btn"
                                onclick="payOnlineNow()"
                                class="w-full h-[40px] px-5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold inline-flex items-center justify-center gap-2 transition cursor-pointer shadow-sm">
                            <i class="fas fa-lock text-[11px]"></i>
                            <span id="pay-now-label">{{ __('Pay Now') }} ({{ $firstGw?->name }})</span>
                        </button>
                    </div>
                @else
                    <p class="text-xs text-slate-500">
                        {{ __('No online payment gateway is currently active. Please recharge your wallet or contact your ISP administrator.') }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
            <span class="text-[11px] text-slate-500">{{ $tenant->company_name ?? $tenant->name }}</span>
            <form action="{{ route('tenant.logout') }}" method="POST">
                @csrf
                <button type="submit" class="h-[32px] px-3 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 transition">
                    <i class="fas fa-sign-out-alt text-[11px]"></i>
                    <span>{{ __('Logout') }}</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        let selectedGateway = @json($activeGateways->first() ? ['slug' => $activeGateways->first()->slug, 'name' => $activeGateways->first()->name] : null);

        function selectGateway(el) {
            document.querySelectorAll('.gateway-card').forEach(card => {
                card.classList.remove('border-cyan-500', 'ring-2', 'ring-cyan-500/20', 'bg-cyan-50/30');
                card.classList.add('border-slate-200', 'bg-white');
            });

            el.classList.remove('border-slate-200', 'bg-white');
            el.classList.add('border-cyan-500', 'ring-2', 'ring-cyan-500/20', 'bg-cyan-50/30');

            selectedGateway = {
                slug: el.dataset.gatewaySlug,
                name: el.dataset.gatewayName
            };

            const lbl = document.getElementById('pay-now-label');
            if (lbl) {
                lbl.textContent = `{{ __('Pay Now') }} (${selectedGateway.name})`;
            }
        }

        async function payOnlineNow() {
            if (!selectedGateway) return;

            Swal.fire({
                title: `{{ __('Connecting to') }} ${selectedGateway.name}...`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            try {
                const res = await fetch("{{ route('tenant.resellers.renew.online.initiate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        gateway: selectedGateway.slug,
                        invoice_id: {{ $unpaidInvoices->first()?->id ?? 'null' }}
                    })
                });
                const data = await res.json();
                if (res.ok && data.success && data.redirect_url) {
                    window.location.href = data.redirect_url;
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: selectedGateway.name,
                        text: data.message || '{{ __('Unable to start online checkout.') }}'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Error') }}',
                    text: '{{ __('Network error occurred. Please try again.') }}'
                });
            }
        }

        async function payWithWallet(invoiceId, invoiceNo) {
            const confirmResult = await Swal.fire({
                title: '{{ __('Pay from Wallet?') }}',
                text: `{{ __('Pay invoice') }} ${invoiceNo} {{ __('using your wallet balance and reactivate your panel?') }}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                cancelButtonColor: '#64748b',
                confirmButtonText: '{{ __('Yes, Pay Now') }}',
                cancelButtonText: '{{ __('Cancel') }}'
            });

            if (!confirmResult.isConfirmed) return;

            Swal.fire({
                title: '{{ __('Processing Payment...') }}',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            try {
                const url = "{{ route('tenant.resellers.invoices.pay-wallet', ':id') }}".replace(':id', invoiceId);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: '{{ __('Payment Successful') }}',
                        text: data.message || '{{ __('Your panel has been reactivated.') }}',
                        timer: 1800,
                        showConfirmButton: false
                    });
                    window.location.href = "{{ route('tenant.dashboard') }}";
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('Payment Failed') }}',
                        text: data.message || '{{ __('Unable to process wallet payment.') }}'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Error') }}',
                    text: '{{ __('Network error occurred. Please try again.') }}'
                });
            }
        }
    </script>
</body>
</html>
