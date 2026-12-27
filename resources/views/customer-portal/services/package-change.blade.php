@extends('customer-portal.layouts.app')

@section('title', __('প্যাকেজ পরিবর্তন'))

@push('styles')
<style>
    .pkgc-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 4px;
    }
    .pkgc-hero-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .pkgc-back {
        width: 34px; height: 34px; border-radius: 9999px;
        background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.28);
        color: #ffffff; display: flex; align-items: center; justify-content: center;
        text-decoration: none; flex-shrink: 0;
    }
    .pkgc-hero-title {
        margin: 0; font-size: 18px; font-weight: 800; color: #ffffff;
        line-height: 1.4; padding: 1px 0;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .pkgc-hero-sub {
        margin: 0; font-size: 11.5px; color: #bae6fd; line-height: 1.4;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .pkgc-hero-right { text-align: right; flex-shrink: 0; }
    .pkgc-hero-lbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #bae6fd; }
    .pkgc-hero-plan { font-size: 13px; font-weight: 800; color: #ffffff; }
    .pkgc-wrap { display: flex; flex-direction: column; gap: 14px; }
    .pkgc-banner {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        padding: 14px 16px; box-shadow: 0 8px 20px -14px rgba(7, 25, 47, 0.15);
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    .pkgc-banner-lbl { display: block; font-size: 11px; color: #64748b; }
    .pkgc-banner-val { font-size: 15px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #0f172a; }
    .pkgc-banner-exp { font-size: 13px; font-weight: 800; color: #0369a1; }
    .pkgc-empty {
        background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 14px;
        padding: 28px 16px; text-align: center; font-size: 13px; color: #64748b;
    }
    .pkgc-sec-title { margin: 0 0 8px 2px; font-size: 13px; font-weight: 800; color: #0f172a; }
    .pkgc-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .pkg-option {
        display: block; background: #ffffff; border: 2px solid #e2e8f0;
        border-radius: 13px; padding: 14px; cursor: pointer;
        box-shadow: 0 6px 16px -12px rgba(7, 25, 47, 0.15);
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .pkg-option:hover { border-color: #7dd3fc; }
    .pkg-option.is-selected { border-color: #0284c7; background: #f0f9ff; }
    .pkgc-opt-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .pkgc-opt-name { margin: 0; font-size: 14px; font-weight: 800; color: #0f172a; line-height: 1.4; }
    .pkgc-opt-speed { margin: 2px 0 0 0; font-size: 11.5px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #64748b; }
    .pkgc-pill {
        padding: 3px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; white-space: nowrap;
    }
    .pkgc-pill-up { background: #e0f2fe; color: #0369a1; }
    .pkgc-pill-down { background: #ecfdf5; color: #047857; }
    .pkgc-opt-foot {
        margin-top: 10px; padding-top: 9px; border-top: 1px solid #e2e8f0;
        display: flex; align-items: center; justify-content: space-between; font-size: 12px;
    }
    .pkgc-opt-price { font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #0369a1; font-size: 13.5px; }
    .pkgc-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0; }
    .pkgc-hidden { display: none !important; }
    .pkgc-info-down {
        background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 13px;
        padding: 14px; color: #065f46; font-size: 12.5px; line-height: 1.5;
    }
    .pkgc-info-down-title { margin: 0 0 4px 0; font-weight: 800; display: flex; align-items: center; gap: 6px; }
    .pkgc-info-up {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 13px;
        padding: 15px; display: flex; flex-direction: column; gap: 10px;
    }
    .pkgc-up-title { margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; }
    .pkgc-up-opt {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 12px; border-radius: 11px; border: 1.5px solid #cbd5e1;
        background: #f8fafc; cursor: pointer;
    }
    .pkgc-up-opt.is-primary { border-color: #7dd3fc; background: #f0f9ff; }
    .pkgc-up-opt input { margin-top: 3px; accent-color: #0284c7; }
    .pkgc-up-opt-title { margin: 0; font-size: 12.5px; font-weight: 800; color: #0f172a; }
    .pkgc-up-opt-sub { margin: 2px 0 0 0; font-size: 11.5px; color: #475569; line-height: 1.45; }
    .pkgc-submit {
        width: 100%; height: 46px; border: 0; border-radius: 11px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff; font-size: 14.5px; font-weight: 800;
        cursor: pointer; box-shadow: 0 10px 20px -8px rgba(2, 132, 199, 0.55);
    }
    @media (max-width: 560px) {
        .pkgc-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('hero')
<div class="pkgc-hero">
    <div class="pkgc-hero-left">
        <a href="{{ route('customer.portal.package') }}"
           aria-label="{{ __('ফিরে যান') }}"
           class="pkgc-back">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
        </a>
        <div style="min-width: 0;">
            <h2 class="pkgc-hero-title">{{ __('প্যাকেজ পরিবর্তন') }}</h2>
            <p class="pkgc-hero-sub">{{ __('আপনার ইন্টারনেট প্যাকেজ আপগ্রেড বা ডাউনগ্রেড করুন') }}</p>
        </div>
    </div>
    <div class="pkgc-hero-right">
        <span class="pkgc-hero-lbl">{{ __('বর্তমান প্যাকেজ') }}</span>
        <span class="pkgc-hero-plan">{{ $customer->package_display_name ?: '—' }}</span>
    </div>
</div>
@endsection

@section('content')
<section class="pkgc-wrap">
    <div class="pkgc-banner">
        <div>
            <span class="pkgc-banner-lbl">{{ __('বর্তমান মাসিক বিল') }}</span>
            <strong class="pkgc-banner-val">@currency($customer->monthly_bill ?? ($customer->package?->price ?? 0))</strong>
        </div>
        <div style="text-align: right;">
            <span class="pkgc-banner-lbl">{{ __('বর্তমান মেয়াদ') }}</span>
            <strong class="pkgc-banner-exp">{{ $customer->expiry_date?->format('d M Y') ?? __('মেয়াদোত্তীর্ণ') }}</strong>
        </div>
    </div>

    @if($packages->isEmpty())
        <div class="pkgc-empty">
            {{ __('এই মুহূর্তে পরিবর্তনের জন্য অন্য কোনো সক্রিয় প্যাকেজ নেই।') }}
        </div>
    @else
        <form method="POST" action="{{ route('customer.portal.package.change.submit') }}" class="pkgc-wrap" novalidate>
            @csrf

            <div>
                <p class="pkgc-sec-title">{{ __('নতুন প্যাকেজ নির্বাচন করুন') }}</p>
                <div class="pkgc-grid" id="pkg-list">
                    @foreach($packages as $pkg)
                        @php($q = $quotes[$pkg->id])
                        <label class="pkg-option {{ $loop->first ? 'is-selected' : '' }}">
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
                                   class="pkgc-sr pkg-radio" />
                            <div class="pkgc-opt-top">
                                <div style="min-width: 0;">
                                    <p class="pkgc-opt-name">{{ $pkg->name }}</p>
                                    <p class="pkgc-opt-speed">{{ $pkg->download_speed }}/{{ $pkg->upload_speed }} Mbps</p>
                                </div>
                                <span class="pkgc-pill {{ $q['direction'] === 'upgrade' ? 'pkgc-pill-up' : 'pkgc-pill-down' }}">
                                    {{ $q['direction'] === 'upgrade' ? __('আপগ্রেড') : __('ডাউনগ্রেড') }}
                                </span>
                            </div>
                            <div class="pkgc-opt-foot">
                                <span style="color: #64748b;">{{ __('মাসিক ফি') }}</span>
                                <span class="pkgc-opt-price">@currency($pkg->price)</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div id="pkg-downgrade-box" class="pkgc-info-down pkgc-hidden">
                <p class="pkgc-info-down-title">
                    <i class="fas fa-calendar-plus"></i>
                    <span>{{ __('ডাউনগ্রেড মেয়াদ সমন্বয়') }}</span>
                </p>
                <p id="pkg-downgrade-summary" style="margin: 0;"></p>
            </div>

            <div id="pkg-upgrade-box" class="pkgc-info-up pkgc-hidden">
                <p class="pkgc-up-title">{{ __('আপগ্রেড পদ্ধতি নির্বাচন করুন') }}</p>

                <label class="pkgc-up-opt is-primary">
                    <input type="radio" name="upgrade_mode" value="keep_expiry_pay" checked>
                    <div style="min-width: 0;">
                        <p class="pkgc-up-opt-title">{{ __('মেয়াদ অপরিবর্তিত রেখে অতিরিক্ত টাকা পরিশোধ করুন') }}</p>
                        <p id="pkg-upgrade-pay-summary" class="pkgc-up-opt-sub"></p>
                    </div>
                </label>

                <label id="pkg-adjust-option-label" class="pkgc-up-opt">
                    <input type="radio" name="upgrade_mode" value="adjust_expiry">
                    <div style="min-width: 0;">
                        <p class="pkgc-up-opt-title">{{ __('অতিরিক্ত টাকা ছাড়া মেয়াদ সমন্বয় করুন') }}</p>
                        <p id="pkg-upgrade-adjust-summary" class="pkgc-up-opt-sub"></p>
                    </div>
                </label>
            </div>

            <button type="submit" id="pkg-submit-btn" class="pkgc-submit">
                {{ __('প্যাকেজ পরিবর্তন নিশ্চিত করুন') }}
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
            card.classList.toggle('is-selected', card.contains(checked));
        });

        var dir = checked.getAttribute('data-direction');
        var diff = parseFloat(checked.getAttribute('data-diff') || '0').toFixed(2);
        var remDays = parseInt(checked.getAttribute('data-remaining-days') || '0', 10);
        var adjDays = parseInt(checked.getAttribute('data-adjusted-days') || '0', 10);
        var adjDate = checked.getAttribute('data-adjusted-date') || '';
        var keepDate = checked.getAttribute('data-keep-date') || '';

        if (dir === 'downgrade') {
            downgradeBox.classList.remove('pkgc-hidden');
            upgradeBox.classList.add('pkgc-hidden');
            downgradeSummary.textContent = @json(__('আপনার মেয়াদ')) + ' ' + remDays + ' ' + @json(__('দিন থেকে বেড়ে')) + ' ' + adjDays + ' ' + @json(__('দিন হবে')) + ' (' + adjDate + '). ' + @json(__('অতিরিক্ত কোনো পেমেন্ট লাগবে না।'));
        } else {
            downgradeBox.classList.add('pkgc-hidden');
            upgradeBox.classList.remove('pkgc-hidden');
            upgradePaySummary.textContent = @json(__('পরিশোধ')) + ' ' + currency + ' ' + diff + ' — ' + @json(__('মেয়াদ থাকবে')) + ' ' + keepDate + ' ' + @json(__('পর্যন্ত।'));
            if (remDays > 0) {
                adjustLabel.classList.remove('pkgc-hidden');
                upgradeAdjustSummary.textContent = @json(__('মেয়াদ')) + ' ' + remDays + ' ' + @json(__('দিন থেকে সমন্বয় হয়ে')) + ' ' + adjDays + ' ' + @json(__('দিন হবে')) + ' (' + adjDate + ').';
            } else {
                adjustLabel.classList.add('pkgc-hidden');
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
