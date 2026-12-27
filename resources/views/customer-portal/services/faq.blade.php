@extends('customer-portal.layouts.app')

@section('title', __('সাধারণ প্রশ্নোত্তর (FAQ)'))

@push('styles')
<style>
    .faqp-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 6px;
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
        width: 42px; height: 42px; border-radius: 13px;
        background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.24);
        display: flex; align-items: center; justify-content: center;
        color: #bae6fd; flex-shrink: 0;
    }
    .faqp-wrap { display: flex; flex-direction: column; gap: 12px; }
    .faqp-search-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px;
        box-shadow: 0 10px 24px -14px rgba(7, 25, 47, 0.16);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .faqp-search-wrap { position: relative; }
    .faqp-search-icon {
        position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
        color: #0284c7; font-size: 14px; pointer-events: none;
    }
    .faqp-search {
        width: 100%; height: 44px; padding: 0 38px 0 38px;
        border-radius: 10px; border: 1px solid #cbd5e1;
        background: #f8fafc; color: #0f172a; font-size: 13.5px;
        line-height: 1.4;
        outline: none; transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .faqp-search:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
    }
    .faqp-clear-btn {
        position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
        width: 26px; height: 26px; border-radius: 9999px; border: 0;
        background: #e2e8f0; color: #475569; font-size: 12px;
        display: none; align-items: center; justify-content: center; cursor: pointer;
    }
    .faqp-clear-btn.is-visible { display: inline-flex; }
    .faqp-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 7px;
    }
    .faqp-chip {
        height: 31px;
        padding: 0 12px;
        border-radius: 9999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.4;
        white-space: nowrap;
        cursor: pointer;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }
    .faqp-chip.is-active {
        background: #0284c7;
        border-color: #0284c7;
        color: #ffffff;
        box-shadow: 0 4px 10px -4px rgba(2, 132, 199, 0.5);
    }
    .faqp-list-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 15px;
        box-shadow: 0 10px 26px -14px rgba(7, 25, 47, 0.15);
        overflow: hidden;
    }
    .faqp-list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 11px 14px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .faqp-list-title {
        margin: 0;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .faqp-count-pill {
        padding: 2px 9px;
        border-radius: 9999px;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .faq-item {
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .faq-item:last-of-type { border-bottom: 0; }
    .faq-item[open] { background: #fbfdff; }
    .faqp-summary {
        list-style: none;
        padding: 13px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
    }
    .faqp-summary::-webkit-details-marker { display: none; }
    .faqp-summary:hover { background: #f8fafc; }
    .faq-item[open] .faqp-summary { background: #f0f9ff; }
    .faqp-q-left {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
        flex: 1;
    }
    .faqp-q-num {
        width: 24px; height: 24px; border-radius: 8px;
        background: #e0f2fe; color: #0284c7;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 11px; font-weight: 800; flex-shrink: 0; margin-top: 1px;
    }
    .faq-item[open] .faqp-q-num {
        background: #0284c7; color: #ffffff;
    }
    .faqp-q-body { min-width: 0; flex: 1; }
    .faqp-q-text {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.45;
    }
    .faqp-cat-tag {
        display: inline-block;
        margin-top: 4px;
        padding: 1px 7px;
        border-radius: 9999px;
        background: #f1f5f9;
        color: #475569;
        font-size: 10px;
        font-weight: 700;
    }
    .faqp-chev {
        width: 26px; height: 26px; border-radius: 9999px;
        background: #f1f5f9; color: #475569;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 10.5px; flex-shrink: 0;
        transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease;
    }
    .faq-item[open] .faqp-chev {
        transform: rotate(180deg);
        background: #0284c7;
        color: #ffffff;
    }
    .faqp-ans-wrap {
        padding: 0 14px 14px 48px;
    }
    .faqp-ans {
        margin: 0;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border-left: 3px solid #0284c7;
        font-size: 13px;
        color: #334155;
        line-height: 1.6;
    }
    .faqp-empty {
        padding: 32px 16px;
        text-align: center;
        color: #64748b;
    }
    .faqp-empty i { font-size: 26px; color: #7dd3fc; margin-bottom: 8px; }
    .faqp-empty-title { margin: 0; font-size: 14px; font-weight: 800; color: #1e293b; }
    .faqp-empty-sub { margin: 4px 0 12px 0; font-size: 12px; color: #64748b; }
    .faqp-help-card {
        background: linear-gradient(135deg, #07192f 0%, #0b2c52 60%, #0e4376 100%);
        border-radius: 15px;
        padding: 16px;
        color: #ffffff;
        box-shadow: 0 10px 24px -14px rgba(7, 25, 47, 0.45);
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .faqp-help-title { margin: 0; font-size: 14.5px; font-weight: 800; color: #ffffff; line-height: 1.35; }
    .faqp-help-sub { margin: 2px 0 0 0; font-size: 12px; color: #bae6fd; line-height: 1.4; }
    .faqp-help-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }
    .faqp-help-btn {
        height: 40px;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
        white-space: nowrap;
    }
    .faqp-help-btn-primary { background: #0284c7; color: #ffffff; }
    .faqp-help-btn-ghost {
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: #ffffff;
    }
    .faqp-hidden { display: none !important; }
    @media (max-width: 480px) {
        .faqp-search { font-size: 16px; }
        .faqp-ans-wrap { padding-left: 14px; }
    }
</style>
@endpush

@php
    $categoryList = array_keys($groupedFaqs->all());
    $totalFaqs = $groupedFaqs->flatten(1)->count();
    $counter = 0;
    $catBnMap = [
        'Account & Security' => 'অ্যাকাউন্ট ও নিরাপত্তা',
        'Billing & Payments' => 'বিল ও পেমেন্ট',
        'Connection & Other Services' => 'সংযোগ ও অন্যান্য সেবা',
        'Internet & Packages' => 'ইন্টারনেট ও প্যাকেজ',
        'Support & Complaints' => 'সাপোর্ট ও অভিযোগ',
        'Technical Support' => 'টেকনিক্যাল সাপোর্ট',
    ];
    $catLabel = static function (string $cat) use ($catBnMap): string {
        if (app()->getLocale() === 'bn' && isset($catBnMap[$cat])) {
            return $catBnMap[$cat];
        }
        return __($cat);
    };
@endphp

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
            <p class="faqp-hero-sub">{{ __('সাধারণ সমস্যার দ্রুত ও সহজ সমাধান খুঁজুন') }}</p>
        </div>
    </div>
    <div class="faqp-hero-icon" aria-hidden="true">
        <i class="fas fa-circle-question" style="font-size: 19px;"></i>
    </div>
</div>
@endsection

@section('content')
<section class="faqp-wrap">
    {{-- Search + Scrollable Category Filter Chips --}}
    <div class="faqp-search-card">
        <div class="faqp-search-wrap">
            <i class="fas fa-magnifying-glass faqp-search-icon" aria-hidden="true"></i>
            <input type="search"
                   id="faq-live-search"
                   aria-label="{{ __('প্রশ্ন বা বিষয় লিখুন...') }}"
                   placeholder="{{ __('প্রশ্ন বা বিষয় লিখে খুঁজুন...') }}"
                   class="faqp-search">
            <button type="button" id="faq-search-clear" class="faqp-clear-btn" aria-label="{{ __('মুছে ফেলুন') }}">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        @if(count($categoryList) > 1)
            <div class="faqp-chips" id="faq-category-chips" role="tablist" aria-label="{{ __('ক্যাটাগরি ফিল্টার') }}">
                <button type="button" class="faqp-chip is-active" data-cat="all" role="tab" aria-selected="true">
                    {{ __('সব') }} ({{ $totalFaqs }})
                </button>
                @foreach($categoryList as $cat)
                    <button type="button" class="faqp-chip" data-cat="{{ \Illuminate\Support\Str::slug($cat) ?: $loop->index }}" role="tab" aria-selected="false">
                        {{ $catLabel($cat) }} ({{ $groupedFaqs[$cat]->count() }})
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Single Unified FAQ List Card --}}
    <div class="faqp-list-card">
        <div class="faqp-list-head">
            <h3 class="faqp-list-title">
                <i class="fas fa-list-check" style="color: #0284c7;"></i>
                <span id="faq-active-heading">{{ __('সকল প্রশ্নোত্তর') }}</span>
            </h3>
            <span class="faqp-count-pill" id="faq-visible-count">{{ $totalFaqs }} {{ __('টি') }}</span>
        </div>

        <div id="faq-items-container">
            @foreach($groupedFaqs as $category => $items)
                @php($catKey = \Illuminate\Support\Str::slug($category) ?: $loop->index)
                @foreach($items as $faq)
                    @php($counter++)
                    <details class="faq-item" data-cat="{{ $catKey }}" @if($counter === 1) open @endif>
                        <summary class="faqp-summary">
                            <div class="faqp-q-left">
                                <span class="faqp-q-num">{{ $counter }}</span>
                                <div class="faqp-q-body">
                                    <span class="faqp-q-text">{{ $faq->localizedQuestion() }}</span>
                                    @if(count($categoryList) > 1)
                                        <span class="faqp-cat-tag">{{ $catLabel($category) }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="faqp-chev" aria-hidden="true">
                                <i class="fas fa-chevron-down"></i>
                            </span>
                        </summary>
                        <div class="faqp-ans-wrap">
                            <p class="faqp-ans">{{ $faq->localizedAnswer() }}</p>
                        </div>
                    </details>
                @endforeach
            @endforeach
        </div>

        <div id="faq-empty-state" class="faqp-empty faqp-hidden">
            <i class="fas fa-magnifying-glass"></i>
            <p class="faqp-empty-title">{{ __('কোনো মিল পাওয়া যায়নি') }}</p>
            <p class="faqp-empty-sub">{{ __('অন্য কোনো শব্দ দিয়ে খুঁজুন অথবা সরাসরি আমাদের সাপোর্টে যোগাযোগ করুন।') }}</p>
            <button type="button" id="faq-reset-btn" class="faqp-chip is-active" style="border: 0;">
                {{ __('সব প্রশ্ন দেখুন') }}
            </button>
        </div>
    </div>

    {{-- Bottom Help CTA --}}
    <div class="faqp-help-card">
        <div>
            <h3 class="faqp-help-title">{{ __('আপনার প্রশ্নের উত্তর পাননি?') }}</h3>
            <p class="faqp-help-sub">{{ __('আমাদের সাপোর্ট টিম আপনার সাহায্যের জন্য সর্বদা প্রস্তুত।') }}</p>
        </div>
        <div class="faqp-help-actions">
            <a href="{{ route('customer.portal.live-chat') }}" class="faqp-help-btn faqp-help-btn-primary">
                <i class="fas fa-comments"></i>
                <span>{{ __('লাইভ চ্যাট') }}</span>
            </a>
            <a href="{{ route('customer.portal.tickets') }}" class="faqp-help-btn faqp-help-btn-ghost">
                <i class="fas fa-headset"></i>
                <span>{{ __('সাপোর্ট টিকিট') }}</span>
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('faq-live-search');
    var clearBtn = document.getElementById('faq-search-clear');
    var resetBtn = document.getElementById('faq-reset-btn');
    var chips = document.querySelectorAll('#faq-category-chips .faqp-chip');
    var items = document.querySelectorAll('#faq-items-container .faq-item');
    var emptyState = document.getElementById('faq-empty-state');
    var countEl = document.getElementById('faq-visible-count');
    var headingEl = document.getElementById('faq-active-heading');
    var activeCat = 'all';

    function applyFilter() {
        var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        if (clearBtn) clearBtn.classList.toggle('is-visible', q.length > 0);

        var visible = 0;
        items.forEach(function (item) {
            var itemCat = item.getAttribute('data-cat');
            var catMatch = activeCat === 'all' || itemCat === activeCat;
            var textMatch = q === '' || item.textContent.toLowerCase().includes(q);
            var show = catMatch && textMatch;
            item.classList.toggle('faqp-hidden', !show);
            if (show) visible++;
        });

        if (countEl) countEl.textContent = visible + ' ' + @json(__('টি'));
        if (emptyState) emptyState.classList.toggle('faqp-hidden', visible > 0);
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            activeCat = chip.getAttribute('data-cat') || 'all';
            chips.forEach(function (c) {
                var active = c === chip;
                c.classList.toggle('is-active', active);
                c.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (headingEl) {
                var label = chip.textContent.replace(/\s*\(\d+\)\s*$/, '').trim();
                headingEl.textContent = activeCat === 'all' ? @json(__('সকল প্রশ্নোত্তর')) : label;
            }
            applyFilter();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilter();
        });
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            activeCat = 'all';
            chips.forEach(function (c) {
                var isAll = c.getAttribute('data-cat') === 'all';
                c.classList.toggle('is-active', isAll);
                c.setAttribute('aria-selected', isAll ? 'true' : 'false');
            });
            if (headingEl) headingEl.textContent = @json(__('সকল প্রশ্নোত্তর'));
            applyFilter();
        });
    }
});
</script>
@endpush
