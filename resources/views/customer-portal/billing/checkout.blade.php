@extends('customer-portal.layouts.app')

@section('title', __('পেমেন্ট চেকআউট'))

@push('styles')
<style>
    .cko-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 4px;
    }
    .cko-hero-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .cko-back {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.28);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        flex-shrink: 0;
    }
    .cko-hero-title {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.4;
        padding: 1px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cko-hero-sub {
        margin: 0;
        font-size: 11.5px;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        color: #bae6fd;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cko-hero-right {
        text-align: right;
        flex-shrink: 0;
    }
    .cko-hero-lbl {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: #bae6fd;
        letter-spacing: 0.04em;
    }
    .cko-hero-amt {
        font-size: 17px;
        font-weight: 800;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        color: #ffffff;
    }
    .cko-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 10px 26px -14px rgba(7, 25, 47, 0.16);
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .cko-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e2e8f0;
    }
    .cko-section-title {
        margin: 0;
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 7px;
        line-height: 1.4;
    }
    .cko-section-title i { color: #0284c7; }
    .cko-badge {
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 700;
        background: #f0f9ff;
        color: #0369a1;
        border: 1px solid #bae6fd;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .cko-dl {
        margin: 0;
        padding: 0;
    }
    .cko-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12.5px;
    }
    .cko-row:last-child { border-bottom: 0; }
    .cko-row dt { color: #64748b; flex-shrink: 0; }
    .cko-row dd {
        margin: 0;
        font-weight: 700;
        color: #0f172a;
        text-align: right;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cko-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    .cko-due { color: #be123c !important; }
    .cko-total {
        padding-top: 11px;
        margin-top: 4px;
        border-top: 1px dashed #cbd5e1;
    }
    .cko-total dt { font-weight: 800; color: #0f172a; font-size: 13.5px; }
    .cko-total dd { font-weight: 800; color: #0369a1; font-size: 15px; }
    .cko-gw-wrap {
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .cko-gw-title {
        margin: 0;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }
    .cko-gw-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .checkout-gw-btn {
        border-radius: 11px;
        padding: 10px 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        color: #334155;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .checkout-gw-btn:hover { border-color: #7dd3fc; }
    .checkout-gw-btn.is-selected {
        background: #f0f9ff;
        border-color: #0284c7;
        color: #0c4a6e;
        box-shadow: 0 4px 12px -4px rgba(2, 132, 199, 0.35);
    }
    .checkout-gw-btn img {
        height: 24px;
        width: auto;
        object-fit: contain;
    }
    .checkout-gw-btn span {
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cko-submit {
        width: 100%;
        height: 46px;
        border: 0;
        border-radius: 11px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 14.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 10px 20px -8px rgba(2, 132, 199, 0.55);
        transition: opacity 0.15s ease;
    }
    .cko-submit:hover { opacity: 0.96; }
    @media (max-width: 420px) {
        .cko-gw-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('hero')
@php
    $isAdvCheckout = !empty($isAdvance) || $invoice === null;
    $advMonthsCount = max(1, (int) ($advanceMonths ?? ($intent->months ?? 1)));
@endphp
<div class="cko-hero">
    <div class="cko-hero-left">
        <a href="{{ route('customer.portal.invoices') }}"
           aria-label="{{ __('ফিরে যান') }}"
           class="cko-back">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
        </a>
        <div style="min-width: 0;">
            <h2 class="cko-hero-title">{{ $isAdvCheckout ? __('অ্যাডভান্স পেমেন্ট চেকআউট') : __('পেমেন্ট চেকআউট') }}</h2>
            <p class="cko-hero-sub">{{ $isAdvCheckout ? ($advMonthsCount . ' ' . __('মাসের অ্যাডভান্স রিচার্জ')) : ('#' . $invoice->invoice_no) }}</p>
        </div>
    </div>
    <div class="cko-hero-right">
        <span class="cko-hero-lbl">{{ __('প্রদেয়') }}</span>
        <span class="cko-hero-amt">@currency($intent->amount)</span>
    </div>
</div>
@endsection

@section('content')
@php
    $isAdvCheckout = !empty($isAdvance) || $invoice === null;
    $advMonthsCount = max(1, (int) ($advanceMonths ?? ($intent->months ?? 1)));
    $zoneName = $customer?->zone?->name
        ?? (is_string($customer?->getRawOriginal('zone')) && $customer?->getRawOriginal('zone') !== '' ? $customer->getRawOriginal('zone') : '—');
    $packagePrice = $customer?->monthly_bill ?? ($customer?->package?->price ?? $invoice?->total_payable ?? $invoice?->amount ?? $intent->amount);
@endphp

<section>
    <form method="POST"
          action="{{ route('customer.portal.payment.confirm', ['intent' => $intent->id]) }}"
          class="cko-card"
          novalidate>
        @csrf
        <input type="hidden" id="checkout-selected-gateway" name="gateway" value="{{ $intent->gateway }}">

        <div>
            <div class="cko-section-head">
                <p class="cko-section-title">
                    <i class="fas {{ $isAdvCheckout ? 'fa-calendar-plus' : 'fa-file-invoice' }}"></i>
                    <span>{{ $isAdvCheckout ? __('অ্যাডভান্স রিচার্জের বিবরণ') : __('ইনভয়েসের বিবরণ') }}</span>
                </p>
                <span class="cko-badge">
                    {{ $isAdvCheckout ? __('অ্যাডভান্স') : __($invoice->status_badge['label'] ?? ucfirst((string) $invoice->status)) }}
                </span>
            </div>

            <dl class="cko-dl">
                <div class="cko-row">
                    <dt>{{ __('গ্রাহক আইডি') }}</dt>
                    <dd class="cko-mono">{{ $customer?->customer_id ?? '—' }}</dd>
                </div>
                <div class="cko-row">
                    <dt>{{ __('গ্রাহকের নাম') }}</dt>
                    <dd>{{ $customer?->name ?? '—' }}</dd>
                </div>
                <div class="cko-row">
                    <dt>{{ __('মোবাইল নম্বর') }}</dt>
                    <dd class="cko-mono">{{ $customer?->phone ?: '—' }}</dd>
                </div>
                <div class="cko-row">
                    <dt>{{ __('রিসেলার') }}</dt>
                    <dd>{{ $customer?->reseller?->name ?? __('ডাইরেক্ট ISP') }}</dd>
                </div>
                <div class="cko-row">
                    <dt>{{ __('এলাকা / জোন') }}</dt>
                    <dd>{{ $zoneName }}</dd>
                </div>
                @if($isAdvCheckout)
                    <div class="cko-row">
                        <dt>{{ __('রিচার্জ মেয়াদ') }}</dt>
                        <dd>{{ $advMonthsCount }} {{ __('মাস') }}</dd>
                    </div>
                @else
                    <div class="cko-row">
                        <dt>{{ __('তারিখ') }}</dt>
                        <dd>{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="cko-row">
                        <dt>{{ __('ইনভয়েস নম্বর') }}</dt>
                        <dd class="cko-mono">#{{ $invoice->invoice_no }}</dd>
                    </div>
                    <div class="cko-row">
                        <dt>{{ __('বিলিং মাস') }}</dt>
                        <dd class="cko-mono">{{ $invoice->billing_month ?: ($invoice->issue_date?->format('M Y') ?? '—') }}</dd>
                    </div>
                @endif
                <div class="cko-row">
                    <dt>{{ __('প্যাকেজ') }}</dt>
                    <dd>{{ $customer?->package_display_name ?: '—' }}</dd>
                </div>
                <div class="cko-row">
                    <dt>{{ __('মাসিক মূল্য') }}</dt>
                    <dd class="cko-mono">@currency($packagePrice)</dd>
                </div>
                @if(!$isAdvCheckout)
                    <div class="cko-row">
                        <dt>{{ __('বকেয়া') }}</dt>
                        <dd class="cko-mono cko-due">@currency($invoice->due_amount ?? $intent->amount)</dd>
                    </div>
                    <div class="cko-row">
                        <dt>{{ __('সাবটোটাল') }}</dt>
                        <dd class="cko-mono">@currency($invoice->amount ?? $invoice->total_payable ?? $intent->amount)</dd>
                    </div>
                @endif
                <div class="cko-row cko-total">
                    <dt>{{ __('মোট প্রদেয় টাকা') }}</dt>
                    <dd class="cko-mono">@currency($isAdvCheckout ? $intent->amount : ($invoice->total_payable ?? $intent->amount))</dd>
                </div>
            </dl>
        </div>

        @if(!empty($gateways))
            <div class="cko-gw-wrap">
                <p class="cko-gw-title">{{ __('পেমেন্ট মাধ্যম নির্বাচন করুন') }}</p>
                <div class="cko-gw-grid" id="checkout-gateway-grid">
                    @foreach($gateways as $gwSlug => $gw)
                        @php($isSelected = strtolower((string) $gwSlug) === strtolower((string) $intent->gateway))
                        <button type="button"
                                data-checkout-gw="{{ $gwSlug }}"
                                class="checkout-gw-btn {{ $isSelected ? 'is-selected' : '' }}">
                            @if(!empty($gw['logo_url']))
                                <img src="{{ $gw['logo_url'] }}" alt="{{ $gw['name'] }}">
                            @endif
                            <span>{{ $gw['name'] ?? strtoupper($gwSlug) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <button type="submit" class="cko-submit">
            <i class="fas fa-lock" style="font-size: 12px;"></i>
            <span>{{ __('এখনই পরিশোধ করুন') }} (@currency($intent->amount))</span>
        </button>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var hiddenInput = document.getElementById('checkout-selected-gateway');
    var buttons = document.querySelectorAll('.checkout-gw-btn');
    if (!hiddenInput || !buttons.length) return;

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var gw = btn.getAttribute('data-checkout-gw');
            if (!gw) return;
            hiddenInput.value = gw;
            buttons.forEach(function (other) {
                other.classList.toggle('is-selected', other === btn);
            });
        });
    });
});
</script>
@endpush
