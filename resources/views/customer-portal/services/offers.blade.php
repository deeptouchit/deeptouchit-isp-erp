@extends('customer-portal.layouts.app')

@section('title', __('বিশেষ অফারসমূহ'))

@push('styles')
<style>
    .offp-hero {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 6px;
    }
    .offp-hero-icon {
        width: 46px; height: 46px; border-radius: 14px;
        background: rgba(255, 255, 255, 0.16); border: 1.5px solid rgba(255, 255, 255, 0.35);
        color: #bae6fd; display: flex; align-items: center; justify-content: center;
        font-size: 19px; flex-shrink: 0;
    }
    .offp-hero-kicker { margin: 0; font-size: 11px; color: #bae6fd; line-height: 1.4; }
    .offp-hero-title { margin: 0; font-size: 18px; font-weight: 800; color: #ffffff; line-height: 1.4; padding: 1px 0; }
    .offp-hero-sub { margin: 0; font-size: 11.5px; color: rgba(255, 255, 255, 0.86); line-height: 1.4; }
    .offp-wrap { display: flex; flex-direction: column; gap: 12px; }
    .offp-bar {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        padding: 13px 15px; box-shadow: 0 8px 20px -14px rgba(7, 25, 47, 0.15);
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
    }
    .offp-bar-title { margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a; }
    .offp-bar-sub { margin: 2px 0 0 0; font-size: 11.5px; color: #64748b; }
    .offp-home-btn {
        display: inline-flex; align-items: center; gap: 6px;
        border-radius: 9999px; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff; font-size: 12px; font-weight: 700;
        padding: 8px 14px; text-decoration: none; white-space: nowrap;
        box-shadow: 0 6px 14px -6px rgba(2, 132, 199, 0.5);
    }
    .offp-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        overflow: hidden; box-shadow: 0 8px 20px -14px rgba(7, 25, 47, 0.15);
    }
    .offp-thumb-wrap { position: relative; height: 165px; width: 100%; background: #f0f9ff; }
    .offp-thumb-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .offp-badge {
        display: inline-flex; align-items: center; border-radius: 9999px;
        background: #0284c7; color: #ffffff; font-size: 10.5px; font-weight: 700;
        padding: 4px 10px; white-space: nowrap;
    }
    .offp-badge-float { position: absolute; top: 10px; right: 10px; box-shadow: 0 4px 10px rgba(2, 132, 199, 0.35); }
    .offp-body { padding: 15px; display: flex; flex-direction: column; gap: 10px; }
    .offp-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .offp-head-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .offp-tag-icon {
        width: 38px; height: 38px; border-radius: 11px;
        background: #f0f9ff; border: 1px solid #bae6fd; color: #0284c7;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .offp-title { margin: 0; font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.4; }
    .offp-date { margin: 2px 0 0 0; font-size: 11.5px; color: #64748b; }
    .offp-desc { margin: 0; font-size: 13px; color: #475569; line-height: 1.55; }
    .offp-cta {
        display: inline-flex; align-items: center; gap: 7px;
        border-radius: 9999px; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff; font-size: 12px; font-weight: 700;
        padding: 8px 16px; text-decoration: none;
        box-shadow: 0 6px 14px -6px rgba(2, 132, 199, 0.45);
    }
    .offp-empty {
        background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 14px;
        padding: 32px 18px; text-align: center;
    }
    .offp-empty-icon {
        width: 48px; height: 48px; border-radius: 14px;
        background: #f0f9ff; color: #0284c7;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 12px auto; font-size: 19px;
    }
    .offp-empty-title { margin: 0; font-size: 14.5px; font-weight: 800; color: #1e293b; }
    .offp-empty-sub { margin: 4px 0 0 0; font-size: 12.5px; color: #64748b; }
</style>
@endpush

@section('hero')
<div class="offp-hero">
    <div class="offp-hero-icon" aria-hidden="true">
        <i class="fas fa-gift"></i>
    </div>
    <div style="min-width: 0;">
        <p class="offp-hero-kicker">{{ __('প্রোমোশন ও ডিসকাউন্ট') }}</p>
        <h2 id="offers-title" class="offp-hero-title">{{ __('বিশেষ অফারসমূহ') }}</h2>
        <p class="offp-hero-sub">{{ __('আপনার জন্য এক্সক্লুসিভ প্যাকেজ ও রিনিউয়াল ছাড়') }}</p>
    </div>
</div>
@endsection

@section('content')
<section class="offp-wrap" aria-labelledby="offers-title">
    <div class="offp-bar">
        <div style="min-width: 0;">
            <p class="offp-bar-title">{{ __('সক্রিয় অফারসমূহ') }}</p>
            <p class="offp-bar-sub">{{ __(':count টি অফার চালু আছে', ['count' => $offers->total()]) }}</p>
        </div>

        <a href="{{ route('customer.portal.dashboard') }}" class="offp-home-btn">
            <i class="fas fa-home" style="font-size: 11px;"></i>
            <span>{{ __('হোম') }}</span>
        </a>
    </div>

    @forelse($offers as $offer)
        <article class="offp-card">
            @if($offer->thumbnail_url)
                <div class="offp-thumb-wrap">
                    <img src="{{ $offer->thumbnail_url }}" alt="{{ $offer->title }}">
                    @if($offer->badge_text || $offer->discount_text)
                        <span class="offp-badge offp-badge-float">
                            {{ $offer->discount_text ?: $offer->badge_text }}
                        </span>
                    @endif
                </div>
            @endif

            <div class="offp-body">
                <div class="offp-top">
                    <div class="offp-head-left">
                        <span class="offp-tag-icon" aria-hidden="true">
                            <i class="fas fa-tags" style="font-size: 14px;"></i>
                        </span>
                        <div style="min-width: 0;">
                            <h3 class="offp-title">{{ $offer->title }}</h3>
                            @if($offer->ends_at)
                                <p class="offp-date">{{ __('মেয়াদ: :date পর্যন্ত', ['date' => $offer->ends_at->format('d M Y')]) }}</p>
                            @endif
                        </div>
                    </div>

                    @if(! $offer->thumbnail_url && ($offer->badge_text || $offer->discount_text))
                        <span class="offp-badge">
                            {{ $offer->discount_text ?: $offer->badge_text }}
                        </span>
                    @endif
                </div>

                @if($offer->description)
                    <p class="offp-desc">{{ $offer->description }}</p>
                @endif

                @if($offer->cta_url)
                    <div>
                        <a href="{{ $offer->cta_url }}" class="offp-cta">
                            <span>{{ $offer->cta_label ?: __('অফারটি নিন') }}</span>
                            <i class="fas fa-arrow-right" style="font-size: 10px;"></i>
                        </a>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="offp-empty">
            <div class="offp-empty-icon" aria-hidden="true">
                <i class="fas fa-gift"></i>
            </div>
            <p class="offp-empty-title">{{ __('এই মুহূর্তে কোনো সক্রিয় অফার নেই।') }}</p>
            <p class="offp-empty-sub">{{ __('বিশেষ ডিসকাউন্ট ও প্রোমোশনের জন্য পরে আবার চেক করুন।') }}</p>
        </div>
    @endforelse

    @if($offers->hasPages())
        <div style="padding-top: 4px;">
            {{ $offers->links() }}
        </div>
    @endif
</section>
@endsection
