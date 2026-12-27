@extends('customer-portal.layouts.app')

@section('title', __('পেমেন্ট রিসিট'))

@push('styles')
<style>
    .cprcp-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding-bottom: 12px;
    }
    .cprcp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .cprcp-amount-band {
        background: #f8fafc;
        border-bottom: 1px dashed #cbd5e1;
        padding: 18px 16px;
        text-align: center;
    }
    .cprcp-check {
        width: 48px;
        height: 48px;
        border-radius: 9999px;
        margin: 0 auto 8px auto;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    .cprcp-rows {
        padding: 4px 16px 12px 16px;
        margin: 0;
    }
    .cprcp-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 12.5px;
    }
    .cprcp-row:last-child {
        border-bottom: 0;
    }
    .cprcp-dt {
        color: #64748b;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cprcp-dd {
        margin: 0;
        font-weight: 700;
        color: #0f172a;
        text-align: right;
        word-break: break-word;
    }
    .cprcp-total-box {
        background: #f0f9ff;
        border-top: 1px solid #bae6fd;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cprcp-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }
    .cprcp-btn {
        height: 42px;
        border-radius: 11px;
        font-size: 13px;
        font-weight: 800;
        font-family: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
    }
    .cprcp-btn-outline {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
    }
    .cprcp-btn-primary {
        border: 0;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        box-shadow: 0 6px 14px -5px rgba(2, 132, 199, 0.45);
    }
    @media print {
        body { background: #ffffff !important; }
        .cp-app-topbar, .cp-desktop-nav, .cp-bottom-nav, .cp-desktop-footer, .cprcp-actions, .portal-magenta-hero { display: none !important; }
        .cp-main-container { margin-top: 0 !important; padding: 0 !important; max-width: 100% !important; }
        .cprcp-card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }
    }
</style>
@endpush

@section('hero')
@php
    $portal = $tenant->portalSetting ?? null;
    $brandName = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
    $status = strtolower((string) $payment->status);
    $isPending = in_array($status, ['pending', 'initiated'], true);
    $receiptNo = $payment->invoice_no ?: ($payment->receipt_no ?: ($payment->reference_no ?: 'PAY-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)));
@endphp
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('পেমেন্ট রিসিট') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; font-family: 'Inter', monospace;">{{ $receiptNo }}</p>
    </div>
    <span style="padding: 4px 11px; border-radius: 9999px; font-size: 11px; font-weight: 800; background: {{ $isPending ? '#fef3c7' : '#dcfce7' }}; color: {{ $isPending ? '#b45309' : '#15803d' }}; flex-shrink: 0;">
        {{ $isPending ? __('অপেক্ষমাণ') : __('পরিশোধিত') }}
    </span>
</div>
@endsection

@section('content')
@php
    $portal = $tenant->portalSetting ?? null;
    $brandName = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
    $invoice = $payment->invoice;
    $customer = $payment->customer;
    $status = strtolower((string) $payment->status);
    $isPending = in_array($status, ['pending', 'initiated'], true);
    $invoicePayments = $invoice?->payments?->where('status', 'completed') ?? collect();
    $invoicePaid = $invoicePayments->sum('amount');
    $billingMonth = $invoice?->billing_month;
    $billingPeriod = $billingMonth
        ? ($billingMonth instanceof \DateTimeInterface ? $billingMonth->format('F Y') : \Illuminate\Support\Carbon::parse($billingMonth)->format('F Y'))
        : '—';
@endphp

<section class="cprcp-wrap">
    <article class="cprcp-card">
        {{-- Top Paid Amount Band --}}
        <div class="cprcp-amount-band">
            <div class="cprcp-check" style="background: {{ $isPending ? '#fef3c7' : '#dcfce7' }}; color: {{ $isPending ? '#d97706' : '#16a34a' }};">
                <i class="fas {{ $isPending ? 'fa-clock' : 'fa-check' }}"></i>
            </div>
            <p style="margin: 0; font-size: 12px; font-weight: 700; color: #475569;">
                {{ $isPending ? __('লেনদেন প্রক্রিয়াধীন') : __('পেমেন্ট সফল হয়েছে') }}
            </p>
            <p style="margin: 4px 0 0 0; font-size: 28px; font-weight: 800; font-family: 'Inter', monospace; color: {{ $isPending ? '#b45309' : '#0b2c52' }}; line-height: 1.15;">
                @currency($payment->amount)
            </p>
            <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748b;">{{ $brandName }}</p>
        </div>

        {{-- Receipt Metadata Rows --}}
        <dl class="cprcp-rows">
            <div class="cprcp-row">
                <dt class="cprcp-dt">{{ __('গ্রাহকের নাম') }}</dt>
                <dd class="cprcp-dd">{{ $customer->name ?? __('গ্রাহক') }}</dd>
            </div>
            <div class="cprcp-row">
                <dt class="cprcp-dt">{{ __('কাস্টমার আইডি') }}</dt>
                <dd class="cprcp-dd" style="font-family: 'Inter', monospace;">{{ $customer->customer_id ?? $customer->username ?? '—' }}</dd>
            </div>
            @if(!empty($customer->phone))
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('মোবাইল নম্বর') }}</dt>
                    <dd class="cprcp-dd" style="font-family: 'Inter', monospace;">{{ $customer->phone }}</dd>
                </div>
            @endif
            <div class="cprcp-row">
                <dt class="cprcp-dt">{{ __('পেমেন্ট তারিখ') }}</dt>
                <dd class="cprcp-dd">{{ $payment->paid_at?->format('d M, Y h:i A') ?? __('অপেক্ষমাণ') }}</dd>
            </div>
            <div class="cprcp-row">
                <dt class="cprcp-dt">{{ __('পেমেন্ট মাধ্যম') }}</dt>
                <dd class="cprcp-dd">{{ $payment->payment_method_name }}</dd>
            </div>
            @if($invoice)
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('ইনভয়েস নম্বর') }}</dt>
                    <dd class="cprcp-dd" style="font-family: 'Inter', monospace;">{{ $invoice->invoice_no }}</dd>
                </div>
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('বিলিং মাস') }}</dt>
                    <dd class="cprcp-dd">{{ $billingPeriod }}</dd>
                </div>
            @endif
            @if(!empty($payment->reference_no))
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('রেফারেন্স / TrxID') }}</dt>
                    <dd class="cprcp-dd" style="font-family: 'Inter', monospace; color: #0369a1;">{{ $payment->reference_no }}</dd>
                </div>
            @endif
            @if($invoice)
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('মোট ইনভয়েস') }}</dt>
                    <dd class="cprcp-dd" style="font-family: 'Inter', monospace;">@currency($invoice->total_payable)</dd>
                </div>
                <div class="cprcp-row">
                    <dt class="cprcp-dt">{{ __('এ পর্যন্ত পরিশোধিত') }}</dt>
                    <dd class="cprcp-dd" style="font-family: 'Inter', monospace; color: #15803d;">@currency($invoicePaid ?: $payment->amount)</dd>
                </div>
            @endif
        </dl>

        <div class="cprcp-total-box">
            <span style="font-size: 13px; font-weight: 800; color: #0b2c52;">{{ __('পরিশোধিত টাকা') }}</span>
            <span style="font-size: 18px; font-weight: 800; font-family: 'Inter', monospace; color: #15803d;">@currency($payment->amount)</span>
        </div>

        @if($isPending)
            <div style="padding: 11px 16px; background: #fffbeb; border-top: 1px solid #fde68a; font-size: 12px; color: #92400e; line-height: 1.5;">
                {{ __('এই লেনদেনটি এখনো প্রক্রিয়াধীন। কিছুক্ষণ পর রিফ্রেশ করুন অথবা আপডেট না হলে সাপোর্টে যোগাযোগ করুন।') }}
            </div>
        @else
            <div style="padding: 10px 16px; text-align: center; font-size: 11.5px; color: #64748b; border-top: 1px solid #f1f5f9;">
                {{ __('আপনার পেমেন্টের জন্য আন্তরিক ধন্যবাদ।') }}
            </div>
        @endif
    </article>

    <div class="cprcp-actions">
        <a href="{{ route('customer.portal.payments') }}" class="cprcp-btn cprcp-btn-outline">
            <span>← {{ __('সব পেমেন্ট') }}</span>
        </a>
        <button type="button" onclick="window.print()" class="cprcp-btn cprcp-btn-primary">
            <i class="fas fa-print"></i>
            <span>{{ __('প্রিন্ট রিসিট') }}</span>
        </button>
    </div>
</section>
@endsection
