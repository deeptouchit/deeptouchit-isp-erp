@extends('tenant.layouts.app')

@section('title', __('Online Wallet Recharge') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3" x-data="onlineWalletRechargeManager()">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-bolt"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Online Wallet Recharge') }}</h1>
        </div>
        <div class="flex items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.resellers.recharge') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3.5 border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>{{ __('Back to Recharge History') }}</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Left: Amount & Gateway Selection --}}
        <div class="lg:col-span-2 bg-white rounded-md border border-slate-200 shadow-xs p-4 space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">{{ __('Wallet Recharge Amount') }} <span class="text-rose-500">*</span></label>
                    <span class="text-[11px] text-slate-600 font-mono bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                        {{ __('Current Wallet') }}: <strong class="text-slate-900">@currency($reseller->wallet_balance ?? 0)</strong>
                    </span>
                </div>
                <div class="flex rounded-lg border border-slate-200 overflow-hidden focus-within:border-cyan-500 focus-within:ring-1 focus-within:ring-cyan-500 bg-white">
                    <span class="inline-flex items-center px-3.5 bg-slate-100 text-slate-700 font-bold text-sm border-r border-slate-200 font-mono">
                        {{ trim($currencySymbol ?? '৳') }}
                    </span>
                    <input type="number" step="1" min="10" x-model="amount" placeholder="1000"
                           class="w-full h-[40px] px-3 text-base font-mono font-bold text-slate-900 bg-white focus:outline-none">
                </div>
                <div class="grid grid-cols-5 gap-1.5">
                    @foreach([500, 1000, 2000, 5000, 10000] as $preset)
                        <button type="button" @click="amount = {{ $preset }}"
                                class="h-[30px] rounded-md text-[11px] font-mono font-semibold transition cursor-pointer border text-center"
                                :class="Number(amount) === {{ $preset }} ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                            {{ number_format($preset) }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-700">{{ __('Select Active Payment Gateway') }} <span class="text-rose-500">*</span></label>
                @if(count($activeGateways) > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($activeGateways as $gw)
                            <button type="button" @click="selectedGateway = '{{ $gw['key'] }}'"
                                    class="p-3 rounded-lg border text-left transition cursor-pointer flex items-center justify-between gap-3"
                                    :class="selectedGateway === '{{ $gw['key'] }}' ? 'border-cyan-600 bg-cyan-50/60 ring-1 ring-cyan-500' : 'border-slate-200 bg-white hover:bg-slate-50'">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-sm flex-shrink-0 overflow-hidden border border-slate-200/70">
                                        @if(!empty($gw['logo_url']))
                                            <img src="{{ $gw['logo_url'] }}" alt="{{ $gw['name'] }}" class="w-full h-full object-contain p-1">
                                        @else
                                            <i class="{{ $gw['icon'] }}"></i>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $gw['name'] }}</div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $gw['subtitle'] }}</div>
                                    </div>
                                </div>
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">{{ $gw['badge'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                        {{ __('No online payment gateway is currently active in Settings → Payment Gateways.') }}
                    </div>
                @endif
            </div>

            <div x-show="errorMsg" x-cloak class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
                <i class="fas fa-circle-exclamation text-rose-600"></i>
                <span x-text="errorMsg"></span>
            </div>
        </div>

        {{-- Right: Summary & Pay Now --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-4 flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Payment Summary') }}</h2>
                <div class="space-y-2 text-xs border-t border-b border-slate-200 py-3">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>{{ __('Wallet Credit') }}</span>
                        <span class="font-mono font-semibold text-slate-900" x-text="formatMoney(amount)"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>{{ __('Gateway Charge') }}</span>
                        <span class="font-mono font-semibold text-amber-700">+ @currency(\App\Http\Controllers\Tenant\Reseller\ResellerRechargeController::ONLINE_RECHARGE_FEE)</span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-dashed border-slate-300">
                        <span class="font-bold text-slate-900">{{ __('Total Payable') }}</span>
                        <span class="font-mono font-bold text-base text-cyan-700" x-text="formatMoney(totalPayable())"></span>
                    </div>
                </div>
            </div>

            <button type="button" @click="payNow()"
                    :disabled="isProcessing || !selectedGateway || !amount || Number(amount) < 10"
                    class="w-full h-[40px] px-4 rounded-lg bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fas text-xs" :class="isProcessing ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                <span x-text="isProcessing ? @js(__('Connecting Gateway...')) : (@js(__('Pay Now')) + ' (' + formatMoney(totalPayable()) + ')')"></span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function onlineWalletRechargeManager() {
    return {
        amount: 1000,
        selectedGateway: @js($activeGateways[0]['key'] ?? ''),
        fee: {{ \App\Http\Controllers\Tenant\Reseller\ResellerRechargeController::ONLINE_RECHARGE_FEE }},
        currency: @js(trim($currencySymbol ?? '৳')),
        isProcessing: false,
        errorMsg: null,

        totalPayable() {
            const amt = Number(this.amount) || 0;
            return amt > 0 ? amt + this.fee : 0;
        },

        formatMoney(val) {
            const num = Number(val) || 0;
            return `${this.currency} ${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        },

        async payNow() {
            if (!this.amount || Number(this.amount) < 10) {
                this.errorMsg = @js(__('Please enter a valid recharge amount (minimum ৳10).'));
                return;
            }
            if (this.selectedGateway !== 'bkash') {
                this.errorMsg = @js(__('Direct checkout is currently active for bKash. Please select bKash.'));
                return;
            }
            this.isProcessing = true;
            this.errorMsg = null;
            try {
                const response = await fetch("{{ route('tenant.resellers.recharge.bkash.initiate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ amount: this.amount })
                });
                const data = await response.json();
                const checkoutUrl = data.redirect_url || data.bkash_url;
                if (response.ok && data.success && checkoutUrl) {
                    window.location.href = checkoutUrl;
                } else {
                    this.errorMsg = data.message || @js(__('Failed to initiate payment gateway session.'));
                }
            } catch (e) {
                this.errorMsg = @js(__('Network error connecting to payment gateway.'));
            } finally {
                this.isProcessing = false;
            }
        }
    };
}
</script>
@endpush
