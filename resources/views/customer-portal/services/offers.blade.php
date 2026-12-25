@extends('customer-portal.layouts.app')

@section('title', __('Special Offers'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center text-lg shadow-sm flex-shrink-0">
        <i class="fas fa-gift"></i>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('Promotions & Deals') }}</p>
        <h2 id="offers-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ __('Special Offers') }}</h2>
        <p class="text-[11px] text-pink-100/90">{{ __('Exclusive packages and renewal discounts for you') }}</p>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3" aria-labelledby="offers-title">
    <div class="rounded-2xl bg-white p-3.5 shadow-md border border-pink-100/80 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800">{{ __('Available Offers') }}</p>
            <p class="text-[11px] text-slate-500">{{ __(':count active offers', ['count' => $offers->total()]) }}</p>
        </div>

        <a href="{{ route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]) }}"
           class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-2 shadow-sm transition whitespace-nowrap">
            <i class="fas fa-home text-[10px]"></i>
            <span>{{ __('Home') }}</span>
        </a>
    </div>

    @forelse($offers as $offer)
        <article class="overflow-hidden rounded-2xl border border-pink-200/80 bg-white shadow-sm">
            @if($offer->thumbnail_url)
                <div class="relative h-40 w-full bg-pink-50">
                    <img src="{{ $offer->thumbnail_url }}"
                         alt="{{ $offer->title }}"
                         class="h-full w-full object-cover">
                    @if($offer->badge_text || $offer->discount_text)
                        <span class="absolute top-3 right-3 inline-flex items-center rounded-full bg-[#e10b72] text-white text-[10px] font-bold px-2.5 py-0.5 shadow-sm whitespace-nowrap">
                            {{ $offer->discount_text ?: $offer->badge_text }}
                        </span>
                    @endif
                </div>
            @endif

            <div class="p-4 space-y-2.5 bg-gradient-to-br from-white to-pink-50/30">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-pink-100 text-[#c20d65] flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-tags text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-800 leading-snug">{{ $offer->title }}</h3>
                            @if($offer->ends_at)
                                <p class="text-[11px] text-slate-500">{{ __('Valid until :date', ['date' => $offer->ends_at->format('d M Y')]) }}</p>
                            @endif
                        </div>
                    </div>

                    @if(! $offer->thumbnail_url && ($offer->badge_text || $offer->discount_text))
                        <span class="inline-flex items-center rounded-full bg-[#e10b72] text-white text-[10px] font-bold px-2.5 py-0.5 whitespace-nowrap">
                            {{ $offer->discount_text ?: $offer->badge_text }}
                        </span>
                    @endif
                </div>

                @if($offer->description)
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $offer->description }}</p>
                @endif

                @if($offer->cta_url)
                    <div class="pt-1">
                        <a href="{{ $offer->cta_url }}"
                           class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white px-4 py-1.5 text-[11px] font-bold shadow-sm transition">
                            <span>{{ $offer->cta_label ?: __('Claim Offer') }}</span>
                            <i class="fas fa-arrow-right text-[9.5px]"></i>
                        </a>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-2xl bg-white border border-dashed border-pink-200 p-8 text-center shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-pink-50 text-[#c20d65] flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-gift text-lg"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">{{ __('No active offers right now.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Check back later for special discounts and promotions.') }}</p>
        </div>
    @endforelse

    @if($offers->hasPages())
        <div class="pt-1">
            {{ $offers->links() }}
        </div>
    @endif
</section>
@endsection
