@extends('customer-portal.layouts.app')

@section('title', __('মেসেজ'))

@push('styles')
<style>
    .cpm-wrap {
        display: flex;
        flex-direction: column;
        gap: 11px;
        user-select: none;
    }
    .cpm-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 14px;
    }
    .cpm-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cpm-home-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 13px;
        border-radius: 9999px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0369a1;
        font-size: 11.5px;
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cpm-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 15px;
        padding: 13px 14px;
        display: flex;
        align-items: flex-start;
        gap: 11px;
        box-shadow: 0 4px 12px -8px rgba(15, 23, 42, 0.12);
    }
    .cpm-icon {
        width: 36px;
        height: 36px;
        border-radius: 11px;
        background: #e0f2fe;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }
    .cpm-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 id="messages-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('মেসেজ') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('আপনার অ্যাকাউন্টে পাঠানো সব SMS ও বার্তা') }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-comment-dots" style="font-size: 20px;"></i>
    </div>
</div>
@endsection

@section('content')
<section class="cpm-wrap" aria-labelledby="messages-title">
    <div class="cpm-card">
        <div class="cpm-top-bar">
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('প্রেরিত মেসেজসমূহ') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 11.5px; color: #64748b;">
                    {{ $messages->total() }} {{ __('টি মেসেজ পাওয়া গেছে') }}
                </p>
            </div>
            <a href="{{ route('customer.portal.dashboard') }}" class="cpm-home-btn">
                <i class="fas fa-house" style="font-size: 10.5px;"></i>
                <span>{{ __('হোম') }}</span>
            </a>
        </div>
    </div>

    @forelse($messages as $sms)
        @php
            $status = strtolower((string) ($sms->status ?? 'pending'));
            [$badgeBg, $badgeColor, $badgeLabel] = match ($status) {
                'sent', 'delivered' => ['#dcfce7', '#15803d', 'পাঠানো হয়েছে'],
                'failed' => ['#ffe4e6', '#be123c', 'ব্যর্থ'],
                default => ['#fef3c7', '#b45309', 'অপেক্ষমাণ'],
            };
        @endphp
        <article class="cpm-item">
            <span class="cpm-icon">
                <i class="fas fa-comment-sms"></i>
            </span>

            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                    <span style="font-size: 12.5px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $sms->sms_type ? ucfirst(str_replace('_', ' ', $sms->sms_type)) : __('SMS বার্তা') }}
                    </span>
                    <span class="cpm-badge" style="background: {{ $badgeBg }}; color: {{ $badgeColor }};">{{ $badgeLabel }}</span>
                </div>

                <p style="margin: 5px 0 0 0; font-size: 12.5px; color: #334155; line-height: 1.55; white-space: pre-line; user-select: text;">{{ $sms->message }}</p>

                <div style="margin-top: 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 11px; color: #64748b;">
                    <span><i class="far fa-clock" style="margin-right: 4px;"></i>{{ $sms->created_at?->format('d M, Y h:i A') }}</span>
                    @if($sms->recipient)
                        <span style="font-family: 'Inter', monospace; font-weight: 600; color: #475569;">{{ $sms->recipient }}</span>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="cpm-card" style="text-align: center; padding: 32px 16px;">
            <div style="width: 48px; height: 48px; border-radius: 14px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto;">
                <i class="far fa-comment-dots" style="font-size: 20px;"></i>
            </div>
            <p style="margin: 0; font-size: 14px; font-weight: 800; color: #0f172a;">{{ __('কোনো মেসেজ নেই') }}</p>
            <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">{{ __('আপনার মোবাইল নম্বরে পাঠানো SMS বার্তাগুলো এখানে দেখা যাবে।') }}</p>
        </div>
    @endforelse

    @if($messages->hasPages())
        <div style="padding-top: 4px;">
            {{ $messages->links() }}
        </div>
    @endif
</section>
@endsection
