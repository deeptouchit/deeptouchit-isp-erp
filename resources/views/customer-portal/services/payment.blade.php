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
    /* Thermal POS Receipt (hidden on screen, active only on print) */
    #pos-print-receipt {
        display: none;
    }
    @media print {
        @page {
            size: 80mm auto;
            margin: 2mm;
        }
        * {
            box-sizing: border-box !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            box-shadow: none !important;
            text-shadow: none !important;
        }
        html, body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 80mm !important;
            max-width: 80mm !important;
        }
        .cp-app-topbar,
        .cp-desktop-nav,
        .cp-bottom-nav,
        .cp-desktop-footer,
        .cp-drawer-backdrop,
        .cp-drawer-panel,
        .portal-magenta-hero,
        .cprcp-screen-only {
            display: none !important;
        }
        .cp-main-container {
            margin: 0 !important;
            padding: 0 !important;
            max-width: 80mm !important;
            width: 80mm !important;
        }
        #pos-print-receipt {
            display: block !important;
            font-family: 'Courier New', Courier, monospace !important;
            color: #000000 !important;
            background: #ffffff !important;
            font-size: 11.5px !important;
            line-height: 1.3 !important;
            width: 100% !important;
            padding: 3mm 2mm !important;
        }
        .pos-center { text-align: center; }
        .pos-bold { font-weight: 700; }
        .pos-company { font-size: 14px; font-weight: 900; margin-bottom: 2px; }
        .pos-sub { font-size: 10px; line-height: 1.3; }
        .pos-divider { border-top: 1px dashed #000000; margin: 6px 0; }
        .pos-double-divider { border-top: 2px double #000000; margin: 6px 0; }
        .pos-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 2px; }
        .pos-row-val { text-align: right; word-break: break-word; }
        .pos-total { font-size: 13px; font-weight: 900; }
        .pos-footer { text-align: center; font-size: 10px; margin-top: 6px; line-height: 1.35; }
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

<section class="cprcp-wrap cprcp-screen-only">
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
        <button type="button" onclick="window.AppBridge ? window.AppBridge.print() : window.print()" class="cprcp-btn cprcp-btn-primary">
            <i class="fas fa-print"></i>
            <span>{{ __('প্রিন্ট রিসিট') }}</span>
        </button>
    </div>
</section>

{{-- Dedicated 80mm Thermal POS Receipt (Matches tenant/collector/thermal_receipt.blade.php) --}}
@php
    $posAddress = trim((string) ($portal?->portal_address ?: ($tenant->address ?? '')));
    $posPhone = trim((string) ($portal?->portal_phone ?: ($tenant->phone ?? '')));
    $posReceiptNo = $payment->invoice_no ?: ($payment->receipt_no ?: ('REC-' . $payment->id));
    $posTrxId = $payment->transaction_id ?: $payment->reference_no;
@endphp
<div id="pos-print-receipt" aria-hidden="true">
    <div class="pos-center">
        <div class="pos-company">{{ $brandName }}</div>
        @if($posAddress !== '')
            <div class="pos-sub">{{ $posAddress }}</div>
        @endif
        @if($posPhone !== '')
            <div class="pos-sub">Hotline: {{ $posPhone }}</div>
        @endif
        <div class="pos-bold" style="font-size: 11px; margin-top: 4px;">MONEY RECEIPT (CUSTOMER COPY)</div>
    </div>

    <div class="pos-divider"></div>

    <div class="pos-row">
        <span>Receipt No:</span>
        <span class="pos-bold pos-row-val">{{ $posReceiptNo }}</span>
    </div>
    <div class="pos-row">
        <span>Date &amp; Time:</span>
        <span class="pos-row-val">{{ ($payment->paid_at ?: $payment->created_at)?->format('d-M-Y h:i A') }}</span>
    </div>
    <div class="pos-row">
        <span>Customer ID:</span>
        <span class="pos-bold pos-row-val">{{ $customer?->customer_id ?: $customer?->username ?: '—' }}</span>
    </div>
    <div class="pos-row">
        <span>Subscriber:</span>
        <span class="pos-bold pos-row-val">{{ $customer?->name ?: $customer?->username ?: '—' }}</span>
    </div>
    @if(!empty($customer?->username))
        <div class="pos-row">
            <span>Username:</span>
            <span class="pos-row-val">{{ $customer->username }}</span>
        </div>
    @endif
    @if(!empty($customer?->phone))
        <div class="pos-row">
            <span>Mobile:</span>
            <span class="pos-row-val">{{ $customer->phone }}</span>
        </div>
    @endif
    @if(!empty($customer?->package_display_name))
        <div class="pos-row">
            <span>Package:</span>
            <span class="pos-row-val">{{ $customer->package_display_name }}</span>
        </div>
    @endif
    @if($invoice)
        <div class="pos-row">
            <span>Billing Month:</span>
            <span class="pos-row-val">{{ $billingPeriod }}</span>
        </div>
    @endif

    <div class="pos-divider"></div>

    <div class="pos-row pos-total">
        <span>Amount Paid:</span>
        <span class="pos-row-val">@currency($payment->amount)</span>
    </div>
    @if((float) ($payment->discount ?? 0) > 0)
        <div class="pos-row">
            <span>Discount:</span>
            <span class="pos-row-val">@currency($payment->discount)</span>
        </div>
    @endif
    <div class="pos-row">
        <span>Method:</span>
        <span class="pos-row-val" style="text-transform: uppercase;">{{ $payment->payment_method_name }}</span>
    </div>
    @if(!empty($posTrxId))
        <div class="pos-row">
            <span>Trx ID:</span>
            <span class="pos-row-val">{{ $posTrxId }}</span>
        </div>
    @endif

    <div class="pos-divider"></div>

    <div class="pos-row">
        <span>Remaining Due:</span>
        <span class="pos-bold pos-row-val">@currency($customer?->due_amount ?? 0)</span>
    </div>
    <div class="pos-row">
        <span>Next Expiry:</span>
        <span class="pos-bold pos-row-val">{{ $customer?->expiry_date?->format('d-M-Y') ?? 'Active' }}</span>
    </div>
    <div class="pos-row">
        <span>Status:</span>
        <span class="pos-bold pos-row-val">{{ $isPending ? 'PENDING' : 'PAID' }}</span>
    </div>

    <div class="pos-double-divider"></div>

    <div class="pos-footer">
        Thank you for choosing our service!<br>
        Keep this slip for future inquiries.
    </div>
</div>
@endsection
