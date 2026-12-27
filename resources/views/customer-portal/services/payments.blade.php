@extends('customer-portal.layouts.app')

@section('title', __('পেমেন্ট হিস্ট্রি'))

@push('styles')
<style>
    .cppay-wrap {
        display: flex;
        flex-direction: column;
        gap: 11px;
        user-select: none;
    }
    .cppay-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 14px;
    }
    .cppay-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cppay-pay-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 12px;
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        box-shadow: 0 4px 12px -4px rgba(2, 132, 199, 0.45);
    }
    .cppay-list-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .cppay-list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 13px 15px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .cppay-item {
        padding: 11px 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-decoration: none;
        color: inherit;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.12s ease;
    }
    .cppay-item:last-child {
        border-bottom: 0;
    }
    .cppay-item:hover {
        background: #f0f9ff;
    }
    .cppay-item:active {
        background: #e0f2fe;
    }
    .cppay-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: #e0f2fe;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .cppay-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 id="payments-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('পেমেন্ট হিস্ট্রি') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('আপনার সব সম্পন্ন ও প্রক্রিয়াধীন পেমেন্টের তালিকা') }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-receipt" style="font-size: 20px;"></i>
    </div>
</div>
@endsection

@section('content')
<section class="cppay-wrap" aria-labelledby="payments-title">
    <div class="cppay-list-card">
        <div class="cppay-list-head">
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('সব পেমেন্ট') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 11.5px; color: #64748b;">
                    {{ $payments->total() }} {{ __('টি পেমেন্ট রেকর্ড পাওয়া গেছে') }}
                </p>
            </div>

            <a href="{{ route('customer.portal.invoices') }}" class="cppay-pay-btn">
                <i class="fas fa-file-invoice" style="font-size: 10.5px;"></i>
                <span>{{ __('বিল পরিশোধ') }}</span>
            </a>
        </div>

        @forelse($payments as $payment)
            @php
                $pStatus = strtolower((string) ($payment->status ?? 'completed'));
                $isPending = in_array($pStatus, ['pending', 'initiated'], true);
                $isFailed = in_array($pStatus, ['failed', 'cancelled'], true);
                [$bBg, $bColor, $bText] = $isPending
                    ? ['#fef3c7', '#b45309', 'অপেক্ষমাণ']
                    : ($isFailed ? ['#ffe4e6', '#be123c', 'ব্যর্থ'] : ['#dcfce7', '#15803d', 'পরিশোধিত']);
            @endphp
            <a href="{{ route('customer.portal.payment', ['payment' => $payment->id]) }}" class="cppay-item">
                <div style="display: flex; align-items: center; gap: 11px; flex: 1; min-width: 0;">
                    <span class="cppay-icon">
                        <i class="fas fa-wallet"></i>
                    </span>
                    <div style="min-width: 0; flex: 1;">
                        <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $payment->invoice_no ?? ('PAY-' . $payment->id) }}
                        </p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $payment->payment_method_name }} · {{ $payment->paid_at?->format('d M, Y h:i A') ?? __('অপেক্ষমাণ') }}
                        </p>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px; flex-shrink: 0;">
                    <span style="font-size: 13.5px; font-weight: 800; font-family: 'Inter', monospace; color: {{ $isPending ? '#b45309' : ($isFailed ? '#be123c' : '#15803d') }}; white-space: nowrap;">
                        @currency($payment->amount)
                    </span>
                    <span class="cppay-badge" style="background: {{ $bBg }}; color: {{ $bColor }};">{{ $bText }}</span>
                </div>
            </a>
        @empty
            <div style="text-align: center; padding: 32px 16px;">
                <div style="width: 48px; height: 48px; border-radius: 14px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto;">
                    <i class="fas fa-receipt" style="font-size: 20px;"></i>
                </div>
                <p style="margin: 0; font-size: 14px; font-weight: 800; color: #0f172a;">{{ __('কোনো পেমেন্ট রেকর্ড নেই') }}</p>
                <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">{{ __('আপনার সম্পন্ন বিল পেমেন্টগুলো এখানে দেখা যাবে।') }}</p>
            </div>
        @endforelse
    </div>

    @if($payments->hasPages())
        <div style="padding-top: 4px;">
            {{ $payments->links() }}
        </div>
    @endif
</section>
@endsection
