@extends('customer-portal.layouts.app')

@section('title', __('সাধারণ প্রশ্নোত্তর (FAQ)'))

@push('styles')
<style>
    .faqp-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 4px;
    }
    .faqp-hero-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .faqp-back {
        width: 34px; height: 34px; border-radius: 9999px;
        background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.28);
        color: #ffffff; display: flex; align-items: center; justify-content: center;
        text-decoration: none; flex-shrink: 0;
    }
    .faqp-hero-title {
        margin: 0; font-size: 18px; font-weight: 800; color: #ffffff;
        line-height: 1.4; padding: 1px 0;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .faqp-hero-sub { margin: 0; font-size: 11.5px; color: #bae6fd; line-height: 1.4; }
    .faqp-hero-icon {
        width: 40px; height: 40px; border-radius: 12px;
        background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.24);
        display: flex; align-items: center; justify-content: center;
        color: #bae6fd; flex-shrink: 0;
    }
    .faqp-wrap { display: flex; flex-direction: column; gap: 14px; }
    .faqp-search-wrap { position: relative; }
    .faqp-search-icon {
        position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
        color: #64748b; font-size: 14px; pointer-events: none;
    }
    .faqp-search {
        width: 100%; height: 44px; padding: 0 14px 0 40px;
        border-radius: 12px; border: 1px solid #cbd5e1;
        background: #ffffff; color: #0f172a; font-size: 14px;
        box-shadow: 0 6px 18px -12px rgba(7, 25, 47, 0.16); outline: none;
    }
    .faqp-search:focus { border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14); }
    .faqp-cat-title { margin: 0 0 7px 2px; font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.4; }
    .faqp-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 13px;
        box-shadow: 0 6px 18px -14px rgba(7, 25, 47, 0.15); overflow: hidden;
    }
    .faq-searchable + .faq-searchable { border-top: 1px solid #f1f5f9; }
    .faqp-summary {
        list-style: none; padding: 12px 14px;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        cursor: pointer; transition: background-color 0.15s ease;
    }
    .faqp-summary::-webkit-details-marker { display: none; }
    .faqp-summary:hover { background: #f8fafc; }
    .faqp-q-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .faqp-q-badge {
        width: 26px; height: 26px; border-radius: 9999px;
        border: 1px solid #bae6fd; background: #f0f9ff; color: #0284c7;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 12px; font-weight: 800; flex-shrink: 0;
    }
    .faqp-q-text { font-size: 13px; font-weight: 700; color: #1e293b; line-height: 1.4; }
    .faqp-chev { font-size: 11px; color: #64748b; flex-shrink: 0; transition: transform 0.18s ease; }
    .faq-searchable[open] .faqp-chev { transform: rotate(90deg); color: #0284c7; }
    .faqp-ans { margin: 0; padding: 0 14px 13px 50px; font-size: 12.5px; color: #475569; line-height: 1.55; }
    .faqp-hidden { display: none !important; }
    @media (max-width: 480px) {
        .faqp-search { font-size: 16px; }
    }
</style>
@endpush

@section('hero')
<div class="faqp-hero">
    <div class="faqp-hero-left">
        <a href="{{ route('customer.portal.tickets') }}"
           aria-label="{{ __('ফিরে যান') }}"
           class="faqp-back">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
        </a>
        <div style="min-width: 0;">
            <h2 class="faqp-hero-title">{{ __('সাধারণ প্রশ্নোত্তর (FAQ)') }}</h2>
            <p class="faqp-hero-sub">{{ __('সাধারণ প্রশ্নগুলোর দ্রুত সমাধান খুঁজুন') }}</p>
        </div>
    </div>
    <div class="faqp-hero-icon" aria-hidden="true">
        <i class="fas fa-circle-question" style="font-size: 18px;"></i>
    </div>
</div>
@endsection

@section('content')
<section class="faqp-wrap">
    <div class="faqp-search-wrap">
        <i class="fas fa-magnifying-glass faqp-search-icon" aria-hidden="true"></i>
        <input type="search"
               id="faq-live-search"
               aria-label="{{ __('প্রশ্ন বা বিষয় লিখুন...') }}"
               placeholder="{{ __('প্রশ্ন বা বিষয় লিখুন...') }}"
               class="faqp-search">
    </div>

    @foreach($groupedFaqs as $category => $items)
        <div class="faq-category-block">
            <h3 class="faqp-cat-title">{{ __($category) }}</h3>
            <div class="faqp-card">
                @foreach($items as $faq)
                    <details class="faq-searchable">
                        <summary class="faqp-summary">
                            <div class="faqp-q-left">
                                <span class="faqp-q-badge">?</span>
                                <span class="faqp-q-text">{{ $faq->localizedQuestion() }}</span>
                            </div>
                            <i class="fas fa-chevron-right faqp-chev"></i>
                        </summary>
                        <p class="faqp-ans">{{ $faq->localizedAnswer() }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    @endforeach
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('faq-live-search');
    if (!input) return;

    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        document.querySelectorAll('.faq-category-block').forEach(function (block) {
            var visibleCount = 0;
            block.querySelectorAll('.faq-searchable').forEach(function (item) {
                var match = q === '' || item.textContent.toLowerCase().includes(q);
                item.classList.toggle('faqp-hidden', !match);
                if (match) visibleCount++;
            });
            block.classList.toggle('faqp-hidden', visibleCount === 0);
        });
    });
});
</script>
@endpush
