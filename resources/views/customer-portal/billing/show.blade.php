@extends('customer-portal.layouts.app')

@section('title', __('ইনভয়েস') . ' ' . $invoice->invoice_no)

@push('styles')
<style>
    .invd-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 6px;
    }
    .invd-hero-left {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .invd-back {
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
    .invd-hero-co {
        margin: 0;
        font-size: 11px;
        color: #bae6fd;
        line-height: 1.4;
    }
    .invd-hero-title {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.4;
        padding: 1px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .invd-hero-date {
        margin: 0;
        font-size: 11px;
        color: rgba(255, 255, 255, 0.85);
    }
    .invd-status {
        padding: 4px 11px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 800;
        background: #ffffff;
        flex-shrink: 0;
        white-space: nowrap;
    }
    .invd-status.is-paid { color: #047857; }
    .invd-status.is-due { color: #be123c; }
    .invd-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding-bottom: 16px;
    }
    .invd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 10px 26px -14px rgba(7, 25, 47, 0.15);
        overflow: hidden;
    }
    .invd-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 14px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .invd-meta-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 12px;
    }
    .invd-meta-label {
        margin: 0 0 6px 0;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .invd-meta-name {
        margin: 0;
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.4;
    }
    .invd-meta-line {
        margin: 3px 0 0 0;
        font-size: 12px;
        color: #475569;
        line-height: 1.4;
    }
    .invd-meta-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-weight: 600;
        color: #1e293b;
    }
    .invd-meta-right { text-align: right; }
    .invd-totals {
        padding: 16px;
        background: #ffffff;
    }
    .invd-dl {
        margin: 0 0 0 auto;
        max-width: 320px;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 13px;
    }
    .invd-trow {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }
    .invd-trow dt { color: #64748b; }
    .invd-trow dd {
        margin: 0;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-weight: 700;
        color: #0f172a;
    }
    .invd-trow-paid dd { color: #047857; }
    .invd-trow-due {
        padding-top: 10px;
        margin-top: 2px;
        border-top: 1px dashed #cbd5e1;
        font-size: 15px;
    }
    .invd-trow-due dt { font-weight: 800; color: #0f172a; }
    .invd-trow-due dd { font-weight: 800; color: #be123c; }
    .invd-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .invd-btn {
        height: 44px;
        border-radius: 11px;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none;
        border: 0;
    }
    .invd-btn-ghost {
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .invd-btn-primary {
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        box-shadow: 0 8px 18px -6px rgba(2, 132, 199, 0.45);
    }
    .invd-pos-only { display: none; }
    @media (max-width: 560px) {
        .invd-meta-grid { grid-template-columns: 1fr; }
        .invd-meta-right { text-align: left; }
        .invd-dl { max-width: none; }
    }
    @media print {
        @page { size: 80mm auto; margin: 2mm; }
        body, html {
            background: #ffffff !important;
            color: #000000 !important;
            width: 80mm !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .no-print, nav, aside, footer, header, .cp-topbar, .cp-hero, .cp-bottom-nav, .cp-drawer, .cp-drawer-backdrop {
            display: none !important;
        }
        .invd-wrap, .invd-card {
            display: none !important;
        }
        .invd-pos-only {
            display: block !important;
            width: 76mm;
            margin: 0 auto;
            padding: 4px 2px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            color: #000000;
            line-height: 1.4;
        }
        .pos-center { text-align: center; }
        .pos-title { font-size: 14px; font-weight: 800; margin: 0; }
        .pos-sub { font-size: 10px; margin: 1px 0; }
        .pos-hr { border: 0; border-top: 1px dashed #000000; margin: 6px 0; }
        .pos-row { display: flex; justify-content: space-between; gap: 6px; padding: 1.5px 0; }
        .pos-bold { font-weight: 800; }
    }
</style>
@endpush

@php
    $isPaid = strtolower((string) $invoice->status) === 'paid' || (float) ($invoice->due_amount ?? 0) <= 0;
    $customer = $invoice->customer;
    $billingMonth = $invoice->billing_month;
    $billingPeriod = $billingMonth
        ? ($billingMonth instanceof \DateTimeInterface ? $billingMonth->format('F Y') : \Illuminate\Support\Carbon::parse($billingMonth)->format('F Y'))
        : '—';
    $companyName = $tenant->company_name ?? $tenant->name;
@endphp

@section('hero')
<div class="invd-hero">
    <div class="invd-hero-left">
        <a href="{{ route('customer.portal.invoices') }}"
           aria-label="{{ __('ফিরে যান') }}"
           class="invd-back">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
        </a>
        <div style="min-width: 0;">
            <p class="invd-hero-co">{{ $companyName }}</p>
            <h2 class="invd-hero-title">{{ __('ইনভয়েস') }} #{{ $invoice->invoice_no }}</h2>
            <p class="invd-hero-date">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</p>
        </div>
    </div>
    <span class="invd-status {{ $isPaid ? 'is-paid' : 'is-due' }}">
        {{ __($invoice->status_badge['label']) }}
    </span>
</div>
@endsection

@section('content')
<section class="invd-wrap">
    <article class="invd-card">
        <div class="invd-meta-grid">
            <div class="invd-meta-box">
                <p class="invd-meta-label">{{ __('গ্রাহকের তথ্য') }}</p>
                <p class="invd-meta-name">{{ $customer->name ?? __('গ্রাহক') }}</p>
                <p class="invd-meta-line invd-meta-mono">ID: {{ $customer->customer_id ?? $customer->username ?? '—' }}</p>
                @if(!empty($customer->phone))
                    <p class="invd-meta-line invd-meta-mono">{{ $customer->phone }}</p>
                @endif
            </div>

            <div class="invd-meta-box invd-meta-right">
                <p class="invd-meta-label">{{ __('ইনভয়েসের বিবরণ') }}</p>
                <p class="invd-meta-line">{{ __('বিলিং মাস') }}: <span class="invd-meta-mono">{{ $billingPeriod }}</span></p>
                <p class="invd-meta-line">{{ __('ইস্যু তারিখ') }}: <span class="invd-meta-mono">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</span></p>
                <p class="invd-meta-line">{{ __('শেষ তারিখ') }}: <span class="invd-meta-mono">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</span></p>
            </div>
        </div>

        <div class="invd-totals">
            <dl class="invd-dl">
                <div class="invd-trow">
                    <dt>{{ __('মোট ইনভয়েস') }}</dt>
                    <dd>@currency($invoice->total_payable ?? $invoice->amount ?? 0)</dd>
                </div>
                <div class="invd-trow invd-trow-paid">
                    <dt>{{ __('পরিশোধিত টাকা') }}</dt>
                    <dd>@currency($invoice->paid_amount ?? 0)</dd>
                </div>
                <div class="invd-trow invd-trow-due">
                    <dt>{{ __('বকেয়া টাকা') }}</dt>
                    <dd>@currency($invoice->due_amount ?? 0)</dd>
                </div>
            </dl>
        </div>
    </article>

    <div class="invd-actions no-print">
        <a href="{{ route('customer.portal.invoices') }}" class="invd-btn invd-btn-ghost">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
            <span>{{ __('সব বিল') }}</span>
        </a>
        <button type="button" onclick="window.AppBridge ? window.AppBridge.print() : window.print()" class="invd-btn invd-btn-primary">
            <i class="fas fa-print" style="font-size: 13px;"></i>
            <span>{{ __('প্রিন্ট করুন') }}</span>
        </button>
    </div>
</section>

<div class="invd-pos-only" aria-hidden="true">
    <div class="pos-center">
        <p class="pos-title">{{ $companyName }}</p>
        <p class="pos-sub">{{ __('ইনভয়েস কপি') }}</p>
        <p class="pos-sub">#{{ $invoice->invoice_no }}</p>
    </div>
    <hr class="pos-hr">
    <div class="pos-row"><span>{{ __('গ্রাহক') }}:</span><span>{{ $customer->name ?? '—' }}</span></div>
    <div class="pos-row"><span>{{ __('আইডি') }}:</span><span>{{ $customer->customer_id ?? $customer->username ?? '—' }}</span></div>
    @if(!empty($customer->phone))
        <div class="pos-row"><span>{{ __('মোবাইল') }}:</span><span>{{ $customer->phone }}</span></div>
    @endif
    <div class="pos-row"><span>{{ __('মাস') }}:</span><span>{{ $billingPeriod }}</span></div>
    <div class="pos-row"><span>{{ __('ইস্যু') }}:</span><span>{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</span></div>
    <div class="pos-row"><span>{{ __('স্ট্যাটাস') }}:</span><span class="pos-bold">{{ __($invoice->status_badge['label']) }}</span></div>
    <hr class="pos-hr">
    <div class="pos-row"><span>{{ __('মোট ইনভয়েস') }}</span><span>@currency($invoice->total_payable ?? $invoice->amount ?? 0)</span></div>
    <div class="pos-row"><span>{{ __('পরিশোধিত') }}</span><span>@currency($invoice->paid_amount ?? 0)</span></div>
    <div class="pos-row pos-bold"><span>{{ __('বকেয়া') }}</span><span>@currency($invoice->due_amount ?? 0)</span></div>
    <hr class="pos-hr">
    <p class="pos-center pos-sub">{{ __('আমাদের সাথে থাকার জন্য ধন্যবাদ') }}</p>
</div>
@endsection
