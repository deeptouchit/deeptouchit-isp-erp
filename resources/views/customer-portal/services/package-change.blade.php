@extends('customer-portal.layouts.app')

@section('title', __('Upgrade or Change Package'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0 flex items-center gap-2.5">
        <a href="{{ route('customer.portal.clean.package', ['tenant' => $tenant->slug]) }}"
           aria-label="{{ __('Back') }}"
           class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight truncate">{{ __('Change Package') }}</h2>
            <p class="text-[11px] text-pink-100/95 truncate">{{ __('Upgrade or downgrade your internet plan') }}</p>
        </div>
    </div>
    <div class="text-right flex-shrink-0">
        <span class="block text-[10px] text-pink-100/90 uppercase font-bold">{{ __('Current Plan') }}</span>
        <span class="text-xs sm:text-sm font-extrabold text-white">{{ $customer->package_display_name ?: '—' }}</span>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    {{-- Current Validity Banner --}}
    <div class="rounded-2xl bg-white border border-pink-100/90 p-3.5 shadow-sm flex items-center justify-between gap-3 text-xs">
        <div>
            <span class="text-[10.5px] text-slate-400 block">{{ __('Current Monthly Fee') }}</span>
            <strong class="text-sm font-extrabold font-mono text-slate-900">@currency($customer->monthly_bill ?? ($customer->package?->price ?? 0))</strong>
        </div>
        <div class="text-right">
            <span class="text-[10.5px] text-slate-400 block">{{ __('Current Expiry') }}</span>
            <strong class="text-xs font-extrabold text-[#d80e6e]">{{ $customer->expiry_date?->format('d M Y') ?? __('Expired') }}</strong>
        </div>
    </div>

    @if($packages->isEmpty())
        <div class="rounded-2xl bg-white border border-pink-100/80 p-6 text-center text-xs text-slate-500 shadow-sm">
            {{ __('No other active packages are available right now.') }}
        </div>
    @else
        <form method="POST" action="{{ route('customer.portal.clean.package.change.submit', ['tenant' => $tenant->slug]) }}" class="space-y-3.5">
            @csrf

            <div class="space-y-2">
                <p class="text-xs font-extrabold text-slate-800 px-0.5">{{ __('Select Target Package') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" id="pkg-list">
                    @foreach($packages as $pkg)
                        @php($q = $quotes[$pkg->id])
                        <label class="pkg-option block rounded-2xl bg-white border-2 {{ $loop->first ? 'border-[#d80e6e] bg-[#fff5fa]' : 'border-pink-100 hover:border-pink-200' }} p-3.5 shadow-sm cursor-pointer transition">
                            <input type="radio"
                                   name="package_id"
                                   value="{{ $pkg->id }}"
                                   data-direction="{{ $q['direction'] }}"
                                   data-diff="{{ $q['upgrade_difference'] }}"
                                   data-remaining-days="{{ $q['remaining_days'] }}"
                                   data-adjusted-days="{{ $q['adjusted_days'] }}"
                                   data-adjusted-date="{{ $q['adjusted_expiry_formatted'] }}"
                                   data-keep-date="{{ $q['keep_expiry_formatted'] }}"
                                   @checked($loop->first)
                                   class="sr-only pkg-radio" />
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-slate-900 truncate">{{ $pkg->name }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $pkg->download_speed }}/{{ $pkg->upload_speed }} Mbps</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $q['direction'] === 'upgrade' ? 'bg-pink-100 text-[#d80e6e]' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $q['direction'] === 'upgrade' ? __('Upgrade') : __('Downgrade') }}
                                </span>
                            </div>
                            <div class="mt-2.5 pt-2 border-t border-pink-100/70 flex items-center justify-between text-xs">
                                <span class="text-slate-500">{{ __('Monthly Fee') }}</span>
                                <span class="font-extrabold font-mono text-[#c20d65]">@currency($pkg->price)</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Dynamic Pro-Rata Rule Card --}}
            <div id="pkg-downgrade-box" class="hidden rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-900 space-y-1.5">
                <p class="font-extrabold flex items-center gap-1.5">
                    <i class="fas fa-calendar-plus text-emerald-600"></i>
                    <span>{{ __('Downgrade Validity Extension') }}</span>
                </p>
                <p id="pkg-downgrade-summary" class="text-[11.5px] leading-relaxed"></p>
            </div>

            <div id="pkg-upgrade-box" class="hidden rounded-2xl bg-white border border-pink-100/90 p-4 shadow-sm space-y-2.5">
                <p class="text-xs font-extrabold text-slate-900">{{ __('Choose Upgrade Option') }}</p>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-pink-200 bg-[#fff5fa] cursor-pointer">
                    <input type="radio" name="upgrade_mode" value="keep_expiry_pay" checked class="mt-0.5 accent-[#d80e6e]">
                    <div class="min-w-0 text-xs">
                        <p class="font-extrabold text-slate-900">{{ __('Keep Validity & Pay Difference via bKash') }}</p>
                        <p id="pkg-upgrade-pay-summary" class="text-[11px] text-slate-600 mt-0.5"></p>
                    </div>
                </label>

                <label id="pkg-adjust-option-label" class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <input type="radio" name="upgrade_mode" value="adjust_expiry" class="mt-0.5 accent-[#d80e6e]">
                    <div class="min-w-0 text-xs">
                        <p class="font-extrabold text-slate-900">{{ __('Adjust Validity Without Extra Payment') }}</p>
                        <p id="pkg-upgrade-adjust-summary" class="text-[11px] text-slate-600 mt-0.5"></p>
                    </div>
                </label>
            </div>

            <button type="submit"
                    id="pkg-submit-btn"
                    class="w-full h-11 rounded-xl bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                {{ __('Confirm Package Change') }}
            </button>
        </form>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var radios = document.querySelectorAll('.pkg-radio');
    var downgradeBox = document.getElementById('pkg-downgrade-box');
    var downgradeSummary = document.getElementById('pkg-downgrade-summary');
    var upgradeBox = document.getElementById('pkg-upgrade-box');
    var upgradePaySummary = document.getElementById('pkg-upgrade-pay-summary');
    var upgradeAdjustSummary = document.getElementById('pkg-upgrade-adjust-summary');
    var adjustLabel = document.getElementById('pkg-adjust-option-label');
    var currency = @json($tenant->currency_symbol ?: 'BDT');

    function updateSummary() {
        var checked = document.querySelector('.pkg-radio:checked');
        if (!checked) return;

        document.querySelectorAll('.pkg-option').forEach(function (card) {
            var isSelected = card.contains(checked);
            card.classList.toggle('border-[#d80e6e]', isSelected);
            card.classList.toggle('bg-[#fff5fa]', isSelected);
            card.classList.toggle('border-pink-100', !isSelected);
        });

        var dir = checked.getAttribute('data-direction');
        var diff = parseFloat(checked.getAttribute('data-diff') || '0').toFixed(2);
        var remDays = parseInt(checked.getAttribute('data-remaining-days') || '0', 10);
        var adjDays = parseInt(checked.getAttribute('data-adjusted-days') || '0', 10);
        var adjDate = checked.getAttribute('data-adjusted-date') || '';
        var keepDate = checked.getAttribute('data-keep-date') || '';

        if (dir === 'downgrade') {
            downgradeBox.classList.remove('hidden');
            upgradeBox.classList.add('hidden');
            downgradeSummary.textContent = @json(__('Your validity will increase from')) + ' ' + remDays + ' ' + @json(__('days to')) + ' ' + adjDays + ' ' + @json(__('days')) + ' (' + adjDate + '). ' + @json(__('No extra payment required.'));
        } else {
            downgradeBox.classList.add('hidden');
            upgradeBox.classList.remove('hidden');
            upgradePaySummary.textContent = @json(__('Pay')) + ' ' + currency + ' ' + diff + ' ' + @json(__('via bKash to keep validity until')) + ' ' + keepDate + '.';
            if (remDays > 0) {
                adjustLabel.classList.remove('hidden');
                upgradeAdjustSummary.textContent = @json(__('Validity will adjust from')) + ' ' + remDays + ' ' + @json(__('days to')) + ' ' + adjDays + ' ' + @json(__('days')) + ' (' + adjDate + ').';
            } else {
                adjustLabel.classList.add('hidden');
            }
        }
    }

    radios.forEach(function (r) {
        r.addEventListener('change', updateSummary);
    });
    updateSummary();
});
</script>
@endpush
