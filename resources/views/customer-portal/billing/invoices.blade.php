@extends('customer-portal.layouts.app')

@section('title', __('বিল ও পেমেন্ট'))

@push('styles')
<style>
    .cpb-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpb-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 15px;
    }
    .cpb-pay-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        height: 44px;
        border: 0;
        border-radius: 11px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 14px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        box-shadow: 0 8px 18px -6px rgba(2, 132, 199, 0.5);
        transition: transform 0.1s ease, opacity 0.15s ease;
    }
    .cpb-pay-btn:active,
    .cpb-tile:active,
    .cpb-gw-btn:active,
    .cpb-row:active {
        transform: scale(0.97);
    }
    .cpb-pay-btn:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }
    .cpb-tiles-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }
    .cpb-tile {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 11px 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 4px 10px -6px rgba(15, 23, 42, 0.1);
    }
    .cpb-tile-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }
    .cpb-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 9px;
        margin-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cpb-timeline {
        display: grid;
        gap: 6px;
        padding-top: 4px;
    }
    .cpb-t-node {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        text-decoration: none;
        gap: 4px;
        min-width: 0;
    }
    .cpb-t-track {
        display: flex;
        align-items: center;
        width: 100%;
    }
    .cpb-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 0;
        border-bottom: 1px dashed #e2e8f0;
        text-decoration: none;
        color: inherit;
    }
    .cpb-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .cpb-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
    }
    .cpb-filter-form {
        display: grid;
        grid-template-columns: 1fr 120px;
        gap: 8px;
    }
    .cpb-input {
        height: 38px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        padding: 0 11px;
        font-size: 13px;
        color: #0f172a;
        outline: none;
        width: 100%;
    }
    .cpb-input:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.14);
    }
    .cpb-gw-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cpb-gw-btn {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        font-family: inherit;
        position: relative;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .cpb-gw-btn.is-selected {
        border-color: #0284c7;
        background: #f0f9ff;
        color: #0b2c52;
    }
    .cpb-inv-item {
        display: block;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 13px 14px;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 4px 12px -8px rgba(15, 23, 42, 0.12);
    }
    .cpb-inv-item:hover {
        border-color: #7dd3fc;
    }
    .cpb-adv-box {
        margin-top: 12px;
        padding: 12px;
        border-radius: 12px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .cpb-adv-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .cpb-adv-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cpb-adv-btn {
        height: 38px;
        border-radius: 9px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
    }
    .cpb-adv-btn.is-selected {
        border-color: #059669;
        background: #059669;
        color: #ffffff;
        box-shadow: 0 4px 10px -4px rgba(5, 150, 105, 0.5);
    }
    .cpb-pay-btn-adv {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        box-shadow: 0 8px 18px -6px rgba(5, 150, 105, 0.5);
    }
    .hidden {
        display: none !important;
    }
    @media (min-width: 640px) {
        .cpb-filter-form {
            grid-template-columns: 1fr 140px auto auto;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('বিল ও পেমেন্ট') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('আপনার সব বিল, ইনভয়েস ও পেমেন্ট হিস্ট্রি এক জায়গায়') }}</p>
    </div>
    <svg viewBox="0 0 84 62" style="width: 66px; height: 50px; flex-shrink: 0;" aria-hidden="true">
        <path d="M24,10 C24,7 26,5 29,5 L62,5 C65,5 67,8 65,12 L57,49 C56,52 53,54 50,54 L19,54 C16,54 15,51 16,48 Z" fill="#ffffff"/>
        <path d="M35,21a11,11 0 0,1 15,0" fill="none" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M38.5,25a6,6 0 0,1 8,0" fill="none" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round"/>
        <circle cx="42.5" cy="29" r="1.6" fill="#0b2c52"/>
        <rect x="31" y="35" width="21" height="2.4" rx="1.2" fill="#bae6fd"/>
        <rect x="29" y="41" width="16" height="2.4" rx="1.2" fill="#bae6fd"/>
        <circle cx="64" cy="45" r="10" fill="#16a34a" stroke="#ffffff" stroke-width="2"/>
        <path d="M59.8,45.2 L62.8,48.2 L68.4,42.2" fill="none" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</div>
@endsection

@section('content')
@php
    $outstandingAmount = $currentInvoice ? (float) $currentInvoice->due_amount : (float) ($customer->due_amount ?? 0);
    $isPaidState = $outstandingAmount <= 0;
    $dueDateObj = $isPaidState
        ? ($customer?->expiry_date ?? $currentInvoice?->due_date)
        : ($currentInvoice?->due_date ?? $customer?->expiry_date);
    $daysDiff = $dueDateObj ? (int) \Carbon\Carbon::today()->diffInDays($dueDateObj, false) : null;

    if ($isPaidState) {
        $dueBadgeText = __('পরিশোধিত');
        $dueBadgeBg = '#dcfce7';
        $dueBadgeColor = '#15803d';
    } elseif ($daysDiff === null) {
        $dueBadgeText = $currentInvoice ? $currentInvoice->status_badge['label'] : __('বকেয়া');
        $dueBadgeBg = '#fef3c7';
        $dueBadgeColor = '#b45309';
    } elseif ($daysDiff > 0) {
        $dueBadgeText = $daysDiff . ' ' . __('দিন বাকি');
        $dueBadgeBg = '#fef3c7';
        $dueBadgeColor = '#b45309';
    } elseif ($daysDiff === 0) {
        $dueBadgeText = __('আজ শেষ দিন');
        $dueBadgeBg = '#ffedd5';
        $dueBadgeColor = '#c2410c';
    } else {
        $dueBadgeText = abs($daysDiff) . ' ' . __('দিন মেয়াদোত্তীর্ণ');
        $dueBadgeBg = '#ffe4e6';
        $dueBadgeColor = '#be123c';
    }

    $payTargetInvoice = ($currentInvoice && (float) $currentInvoice->due_amount > 0 && !in_array($currentInvoice->status, ['paid', 'cancelled'], true))
        ? $currentInvoice
        : ($outstandingAmount > 0 && $invoices->isNotEmpty() ? $invoices->first() : null);
@endphp

<section class="cpb-wrap">
    {{-- 1. Floating Outstanding / Paid Status Card --}}
    @if(!($hasFilters ?? false))
    <div class="cpb-card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 10px;">
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 11.5px; font-weight: 700; color: #64748b;">
                    {{ $isPaidState ? __('বিল স্ট্যাটাস') : __('বকেয়া বিল') }}
                </p>
                @if($isPaidState)
                    <p style="margin: 3px 0 0 0; font-size: 21px; font-weight: 800; color: #15803d; line-height: 1.25; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-circle-check" style="font-size: 18px;"></i>
                        <span>{{ __('কোনো বকেয়া নেই') }}</span>
                    </p>
                @else
                    <p style="margin: 2px 0 0 0; font-size: 25px; font-weight: 800; font-family: 'Inter', monospace; color: #be123c; line-height: 1.15;">
                        @currency($outstandingAmount)
                    </p>
                @endif
            </div>
            <span class="cpb-badge" style="background: {{ $dueBadgeBg }}; color: {{ $dueBadgeColor }}; flex-shrink: 0;">
                {{ $dueBadgeText }}
            </span>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 11px; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 11.5px; color: #475569; margin-bottom: {{ $payTargetInvoice ? '12px' : '0' }};">
            <span style="min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                @if($currentInvoice)
                    <i class="fas fa-file-invoice" style="color: #0284c7; margin-right: 4px;"></i>#{{ $currentInvoice->invoice_no }}
                @else
                    {{ __('কোনো বকেয়া ইনভয়েস নেই') }}
                @endif
            </span>
            <span style="white-space: nowrap; flex-shrink: 0;">
                {{ $isPaidState ? __('মেয়াদ:') : __('শেষ তারিখ:') }}
                <strong style="color: #0f172a;">{{ $dueDateObj?->format('d M, Y') ?? '—' }}</strong>
            </span>
        </div>

        @if($payTargetInvoice)
            <button type="button"
                    data-pay-intent-url="{{ route('customer.portal.payment-intent', ['invoice' => $payTargetInvoice->id]) }}"
                    class="portal-pay-now-btn cpb-pay-btn">
                <i class="fas fa-credit-card" aria-hidden="true"></i>
                <span>{{ __('এখনই বিল পরিশোধ করুন') }}</span>
                <span aria-hidden="true">→</span>
            </button>
        @elseif($isPaidState && ($monthlyBillRate = (float) ($customer->monthly_bill ?: ($customer->package?->price ?? 0))) > 0)
            @php
                $currencySymbol = $tenant->currency_symbol ?: '৳';
            @endphp
            <div class="cpb-adv-box" id="portal-advance-box" data-rate="{{ $monthlyBillRate }}" data-currency="{{ $currencySymbol }}">
                <div class="cpb-adv-head">
                    <div style="min-width: 0;">
                        <p style="margin: 0; font-size: 13px; font-weight: 800; color: #065f46; line-height: 1.35;">
                            <i class="fas fa-calendar-plus" style="margin-right: 4px;"></i>{{ __('অ্যাডভান্স বিল পরিশোধ করুন') }}
                        </p>
                        <p style="margin: 1px 0 0 0; font-size: 11px; color: #047857;">
                            {{ $customer->package_display_name ?: __('বর্তমান প্যাকেজ') }} · @currency($monthlyBillRate)/{{ __('মাস') }}
                        </p>
                    </div>
                    <span id="portal-advance-total" style="font-size: 15px; font-weight: 800; font-family: 'Inter', monospace; color: #065f46; white-space: nowrap;">@currency($monthlyBillRate)</span>
                </div>

                <div class="cpb-adv-grid" id="portal-advance-months">
                    <button type="button" data-months="1" class="cpb-adv-btn portal-adv-month-btn is-selected">{{ __('১ মাস') }}</button>
                    <button type="button" data-months="2" class="cpb-adv-btn portal-adv-month-btn">{{ __('২ মাস') }}</button>
                    <button type="button" data-months="3" class="cpb-adv-btn portal-adv-month-btn">{{ __('৩ মাস') }}</button>
                </div>

                <button type="button"
                        id="portal-advance-pay-btn"
                        data-advance-intent-url="{{ route('customer.portal.advance-payment-intent') }}"
                        class="cpb-pay-btn cpb-pay-btn-adv">
                    <i class="fas fa-bolt" aria-hidden="true"></i>
                    <span>{{ __('অ্যাডভান্স পেমেন্ট করুন') }}</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        @endif
    </div>
    @endif

    {{-- 2. Four Quick Action Tiles (2×2 Crisp App Grid) --}}
    <div class="cpb-tiles-grid">
        <a href="{{ route('customer.portal.payments') }}" class="cpb-tile">
            <span class="cpb-tile-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-file-invoice"></i></span>
            <span>{{ __('সব ইনভয়েস') }}</span>
        </a>
        <a href="{{ route('customer.portal.payments') }}" class="cpb-tile">
            <span class="cpb-tile-icon" style="background: #ede9fe; color: #6d28d9;"><i class="fas fa-clock-rotate-left"></i></span>
            <span>{{ __('পেমেন্ট হিস্ট্রি') }}</span>
        </a>
        <a href="{{ route('customer.portal.package') }}" class="cpb-tile">
            <span class="cpb-tile-icon" style="background: #dcfce7; color: #15803d;"><i class="fas fa-gauge-high"></i></span>
            <span>{{ __('আমার প্যাকেজ') }}</span>
        </a>
        @if(!empty($currentInvoice))
            <a href="{{ route('customer.portal.invoice.receipt', ['invoice' => $currentInvoice->id, 'download' => 1]) }}" class="cpb-tile">
                <span class="cpb-tile-icon" style="background: #fef3c7; color: #b45309;"><i class="fas fa-download"></i></span>
                <span>{{ __('রিসিট ডাউনলোড') }}</span>
            </a>
        @else
            <a href="{{ route('customer.portal.tickets') }}" class="cpb-tile">
                <span class="cpb-tile-icon" style="background: #fef3c7; color: #b45309;"><i class="fas fa-headset"></i></span>
                <span>{{ __('সাপোর্ট') }}</span>
            </a>
        @endif
    </div>

    {{-- 3. Available Payment Gateways (Selectable for Pay Now) --}}
    @if(!empty($gateways))
    <div class="cpb-card">
        <div class="cpb-head">
            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-wallet" style="color: #0284c7;"></i>
                <span>{{ __('পেমেন্ট মাধ্যমসমূহ') }}</span>
            </p>
        </div>
        <div class="cpb-gw-grid" id="portal-gateway-picker">
            @foreach($gateways as $gwSlug => $gw)
                @php
                    $gwKey = strtolower((string) $gwSlug);
                    $gwLabel = (string) ($gw['name'] ?? ucfirst($gwKey));
                @endphp
                <button type="button"
                        data-gateway="{{ $gwKey }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="cpb-gw-btn portal-gw-btn {{ $loop->first ? 'is-selected' : '' }}">
                    @if(!empty($gw['logo_url']))
                        <img src="{{ $gw['logo_url'] }}" alt="{{ $gwLabel }}" style="height: 26px; width: auto; max-width: 48px; object-fit: contain;">
                    @else
                        <i class="fas fa-building-columns" style="font-size: 18px; color: #0284c7;"></i>
                    @endif
                    <span style="max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $gwLabel }}</span>
                </button>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 4. Real Invoice Timeline --}}
    @if(!($hasFilters ?? false) && $timelineInvoices->isNotEmpty())
    <div class="cpb-card">
        <div class="cpb-head">
            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-chart-line" style="color: #0284c7;"></i>
                <span>{{ __('ইনভয়েস টাইমলাইন') }}</span>
            </p>
            <a href="{{ route('customer.portal.payments') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">{{ __('সব দেখুন') }} →</a>
        </div>
        <div class="cpb-timeline" style="grid-template-columns: repeat({{ min(4, $timelineInvoices->count()) }}, minmax(0, 1fr));">
            @foreach($timelineInvoices as $tInv)
                @php
                    $tPaid = $tInv->status === 'paid';
                    $prevInv = !$loop->first ? $timelineInvoices[$loop->index - 1] : null;
                    $nextInv = !$loop->last ? $timelineInvoices[$loop->index + 1] : null;
                    $prevPaid = $prevInv && $prevInv->status === 'paid';
                    $nextPaid = $nextInv && $nextInv->status === 'paid';
                    $tMonth = $tInv->billing_month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $tInv->billing_month)
                        ? \Carbon\Carbon::createFromFormat('!Y-m', $tInv->billing_month)->translatedFormat('M Y')
                        : ($tInv->issue_date?->translatedFormat('M Y') ?? '—');
                    $timelinePaidAmount = $tInv->payments->where('status', 'completed')->sum('amount');
                    $timelineDisplayAmount = $timelinePaidAmount > 0 ? $timelinePaidAmount : $tInv->total_payable;
                @endphp
                <a href="{{ route('customer.portal.invoice', ['invoice' => $tInv->id]) }}" class="cpb-t-node">
                    <div class="cpb-t-track">
                        <span style="flex: 1; height: 2px; background: {{ $loop->first ? 'transparent' : ($prevPaid && $tPaid ? '#16a34a' : '#cbd5e1') }};"></span>
                        @if($tPaid)
                            <span style="width: 18px; height: 18px; border-radius: 9999px; background: #16a34a; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-size: 9px; flex-shrink: 0;">
                                <i class="fas fa-check"></i>
                            </span>
                        @else
                            <span style="width: 18px; height: 18px; border-radius: 9999px; border: 2.5px solid #0284c7; background: #ffffff; display: inline-block; flex-shrink: 0;"></span>
                        @endif
                        <span style="flex: 1; height: 2px; background: {{ $loop->last ? 'transparent' : ($tPaid && $nextPaid ? '#16a34a' : '#cbd5e1') }};"></span>
                    </div>
                    <span class="cpb-badge" style="font-size: 9px; padding: 2px 6px; background: {{ $tPaid ? '#dcfce7' : '#e0f2fe' }}; color: {{ $tPaid ? '#15803d' : '#0369a1' }};">
                        {{ $tInv->status_badge['label'] }}
                    </span>
                    <span style="font-size: 10px; color: #64748b; white-space: nowrap;">{{ $tMonth }}</span>
                    <span style="font-size: 10.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a; white-space: nowrap;">@currency($timelineDisplayAmount)</span>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 5. Recent Transactions --}}
    @if(!($hasFilters ?? false))
    <div class="cpb-card">
        <div class="cpb-head">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-clock-rotate-left" style="color: #0284c7;"></i>
                <span>{{ __('সাম্প্রতিক লেনদেন') }}</span>
            </h3>
            <a href="{{ route('customer.portal.payments') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">{{ __('সব দেখুন') }} →</a>
        </div>
        @forelse($recentPayments as $payment)
            <a href="{{ route('customer.portal.payment', ['payment' => $payment->id]) }}" class="cpb-row" style="align-items: center;">
                <div style="flex: 1; min-width: 0; padding-right: 6px;">
                    <p style="margin: 0; font-size: 12.5px; font-weight: 700; color: #0f172a; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ __('বিল পেমেন্ট') }} — {{ $payment->invoice_no ?? ('#' . $payment->id) }}
                    </p>
                    <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $payment->payment_method_name }} · {{ $payment->paid_at?->format('d M, Y h:i A') ?? __('অপেক্ষমাণ') }}
                    </p>
                </div>
                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px; flex-shrink: 0;">
                    <span style="font-family: 'Inter', monospace; font-weight: 800; font-size: 13px; color: #15803d; white-space: nowrap; line-height: 1.2;">@currency($payment->amount)</span>
                    <span class="cpb-badge" style="background: #dcfce7; color: #15803d; font-size: 10px; padding: 2px 8px;">{{ __('পরিশোধিত') }}</span>
                </div>
            </a>
        @empty
            <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b; text-align: center;">{{ __('এখনো কোনো পেমেন্ট পাওয়া যায়নি।') }}</p>
        @endforelse
    </div>
    @endif

    {{-- 6. Filtered Invoices View (Only shown when ?q= or ?status= filter is active) --}}
    @if($hasFilters ?? false)
    <div id="all-invoices-drawer" style="display: flex; flex-direction: column; gap: 10px;">
        <div class="cpb-card" style="padding: 12px;">
            <form method="GET" class="cpb-filter-form">
                <input id="invoice-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ইনভয়েস নম্বর খুঁজুন') }}" class="cpb-input">
                <select id="invoice-status" name="status" class="cpb-input">
                    <option value="">{{ __('সব স্ট্যাটাস') }}</option>
                    @foreach(['paid','partially_paid','unpaid','overdue','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __($status === 'partially_paid' ? 'Partial' : ucfirst($status)) }}</option>
                    @endforeach
                </select>
                <button type="submit" style="height: 38px; border: 0; border-radius: 9px; background: #0284c7; color: #ffffff; padding: 0 16px; font-size: 12.5px; font-weight: 700; cursor: pointer;">{{ __('ফিল্টার') }}</button>
                <a href="{{ route('customer.portal.invoices') }}" style="height: 38px; border: 1px solid #cbd5e1; border-radius: 9px; background: #f1f5f9; color: #334155; padding: 0 12px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">{{ __('রিসেট') }}</a>
            </form>
        </div>

        <div id="invoice-list" class="cpb-card" style="padding: 0; overflow: hidden;">
            @forelse($invoices as $invoice)
                <a href="{{ route('customer.portal.invoice', ['invoice' => $invoice->id]) }}" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 15px; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: inherit;">
                    <div style="flex: 1; min-width: 0;">
                        <p style="margin: 0; font-size: 13px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $invoice->invoice_no }}</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b;">{{ __('শেষ তারিখ') }}: {{ $invoice->due_date?->format('d M, Y') ?? '—' }}</p>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px; flex-shrink: 0;">
                        <span style="font-size: 13.5px; font-weight: 800; font-family: 'Inter', monospace; color: {{ (float) $invoice->due_amount > 0 ? '#be123c' : '#15803d' }};">@currency($invoice->due_amount)</span>
                        <span class="cpb-badge {{ $invoice->status_badge['class'] }}">{{ $invoice->status_badge['label'] }}</span>
                    </div>
                </a>
            @empty
                <div style="text-align: center; padding: 24px 14px; color: #64748b;">
                    <i class="fas fa-receipt" style="font-size: 22px; color: #0284c7;"></i>
                    <p style="margin: 8px 0 2px 0; font-size: 13.5px; font-weight: 700; color: #0f172a;">{{ __('কোনো বিল পাওয়া যায়নি') }}</p>
                    <p style="margin: 0; font-size: 12px;">{{ __('ফিল্টার পরিবর্তন করে আবার চেষ্টা করুন।') }}</p>
                </div>
            @endforelse
        </div>

        @if($invoices->hasPages())
            <div>{{ $invoices->links() }}</div>
        @endif
    </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('all-invoices-drawer');
    document.querySelectorAll('a[href="#invoice-list"]').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (!drawer) return;
            e.preventDefault();
            drawer.classList.toggle('hidden');
            if (!drawer.classList.contains('hidden')) {
                drawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const picker = document.getElementById('portal-gateway-picker');
    if (picker) {
        picker.querySelectorAll('.portal-gw-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                picker.querySelectorAll('.portal-gw-btn').forEach((item) => {
                    const active = item === btn;
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                    item.classList.toggle('is-selected', active);
                });
            });
        });
    }

    document.querySelectorAll('.portal-pay-now-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.getAttribute('data-pay-intent-url');
            if (!url || btn.disabled) return;

            const selectedBtn = document.querySelector('#portal-gateway-picker .portal-gw-btn.is-selected')
                || document.querySelector('#portal-gateway-picker .portal-gw-btn');
            const gateway = selectedBtn ? (selectedBtn.getAttribute('data-gateway') || 'bkash') : 'bkash';

            btn.disabled = true;

            const idemKey = (window.crypto && crypto.randomUUID)
                ? crypto.randomUUID()
                : ('pay-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10));

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Idempotency-Key': idemKey
                },
                body: JSON.stringify({ gateway: gateway })
            })
            .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }
                const errMsg = (data && data.message) ? data.message : @json(__('পেমেন্ট শুরু করা যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।'));
                if (window.AppBridge && typeof window.AppBridge.notify === 'function') {
                    window.AppBridge.notify(errMsg, 'error');
                }
                btn.disabled = false;
            })
            .catch(() => {
                const errMsg = @json(__('পেমেন্ট শুরু করা যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।'));
                if (window.AppBridge && typeof window.AppBridge.notify === 'function') {
                    window.AppBridge.notify(errMsg, 'error');
                }
                btn.disabled = false;
            });
        });
    });

    const advBox = document.getElementById('portal-advance-box');
    const advTotalEl = document.getElementById('portal-advance-total');
    const advPayBtn = document.getElementById('portal-advance-pay-btn');
    if (advBox && advPayBtn) {
        const rate = parseFloat(advBox.getAttribute('data-rate') || '0') || 0;
        const symbol = advBox.getAttribute('data-currency') || '৳';
        let selectedMonths = 1;

        advBox.querySelectorAll('.portal-adv-month-btn').forEach((mBtn) => {
            mBtn.addEventListener('click', () => {
                selectedMonths = parseInt(mBtn.getAttribute('data-months') || '1', 10) || 1;
                advBox.querySelectorAll('.portal-adv-month-btn').forEach((el) => {
                    el.classList.toggle('is-selected', el === mBtn);
                });
                if (advTotalEl) {
                    advTotalEl.textContent = symbol + (rate * selectedMonths).toFixed(2);
                }
            });
        });

        advPayBtn.addEventListener('click', () => {
            const url = advPayBtn.getAttribute('data-advance-intent-url');
            if (!url || advPayBtn.disabled) return;

            const selectedGw = document.querySelector('#portal-gateway-picker .portal-gw-btn.is-selected')
                || document.querySelector('#portal-gateway-picker .portal-gw-btn');
            const gateway = selectedGw ? (selectedGw.getAttribute('data-gateway') || 'bkash') : 'bkash';

            advPayBtn.disabled = true;

            const idemKey = (window.crypto && crypto.randomUUID)
                ? crypto.randomUUID()
                : ('adv-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10));

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Idempotency-Key': idemKey
                },
                body: JSON.stringify({ gateway: gateway, months: selectedMonths })
            })
            .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }
                const errMsg = (data && data.message) ? data.message : @json(__('অ্যাডভান্স পেমেন্ট শুরু করা যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।'));
                if (window.AppBridge && typeof window.AppBridge.notify === 'function') {
                    window.AppBridge.notify(errMsg, 'error');
                }
                advPayBtn.disabled = false;
            })
            .catch(() => {
                const errMsg = @json(__('অ্যাডভান্স পেমেন্ট শুরু করা যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।'));
                if (window.AppBridge && typeof window.AppBridge.notify === 'function') {
                    window.AppBridge.notify(errMsg, 'error');
                }
                advPayBtn.disabled = false;
            });
        });
    }
});
</script>
@endpush
