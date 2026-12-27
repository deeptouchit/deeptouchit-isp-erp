@extends('tenant-portal.layouts.app')

@section('title', __('এফটিপি সার্ভার') . ' - ' . $brandName)

@push('styles')
<style>
    .ftp-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 36px 16px 28px 16px;
        text-align: center;
    }
    .ftp-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        margin-bottom: 10px;
    }
    .ftp-title {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    @media (min-width: 640px) { .ftp-title { font-size: 36px; } }
    .ftp-sub {
        max-width: 620px;
        margin: 8px auto 0 auto;
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
    }
    .ftp-wrap {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px 16px 52px 16px;
        box-sizing: border-box;
    }
    .ftp-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 22px;
    }
    .ftp-left-tools {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .ftp-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 9999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .ftp-filters {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        padding: 3px;
        gap: 2px;
    }
    .ftp-filter-btn {
        border: 0;
        background: transparent;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 9999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ftp-filter-btn.active {
        background: #fdbc1f;
        color: #0f172a;
        box-shadow: 0 2px 8px rgba(253, 188, 31, 0.35);
    }
    .ftp-search-wrap {
        position: relative;
        width: 100%;
        max-width: 280px;
    }
    .ftp-search {
        width: 100%;
        height: 36px;
        padding: 0 14px 0 36px;
        border-radius: 9999px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        font-size: 13px;
        color: #0f172a;
        outline: none;
        box-sizing: border-box;
    }
    .ftp-search:focus { border-color: #fdbc1f; }
    .ftp-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        pointer-events: none;
    }
    .ftp-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (min-width: 768px) {
        .ftp-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }
    }
    @media (min-width: 1024px) {
        .ftp-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
        }
    }
    .ftp-card {
        display: flex;
        flex-direction: column;
        border-radius: 16px;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        box-shadow: 0 6px 18px -6px rgba(15, 23, 42, 0.08);
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        box-sizing: border-box;
    }
    .ftp-card:hover {
        transform: translateY(-5px);
        border-color: #fdbc1f;
        box-shadow: 0 18px 34px -8px rgba(253, 188, 31, 0.28);
    }
    .ftp-thumb {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 10;
        background: #0f172a;
        overflow: hidden;
    }
    .ftp-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.3s ease;
    }
    .ftp-card:hover .ftp-thumb img { transform: scale(1.05); }
    .ftp-card-badge {
        position: absolute;
        top: 8px;
        left: 8px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: #ffffff;
    }
    .ftp-card-badge.ftp { background: #f59e0b; color: #0f172a; }
    .ftp-card-badge.tv { background: #0284c7; color: #ffffff; }
    .ftp-card-body {
        padding: 12px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: rgba(255, 253, 245, 0.7);
    }
    .ftp-card-name {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.3;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ftp-card-arrow {
        font-size: 13px;
        font-weight: 800;
        color: #d97706;
        flex-shrink: 0;
    }
    .ftp-empty {
        padding: 36px 16px;
        text-align: center;
        border-radius: 16px;
        background: #fffdf5;
        border: 1px solid #fde68a;
        color: #64748b;
        font-size: 14px;
    }
    @media (max-width: 639px) {
        .ftp-toolbar { flex-direction: column; align-items: stretch; }
        .ftp-left-tools { justify-content: space-between; }
        .ftp-search-wrap { max-width: none; }
        .ftp-card-body { padding: 10px 10px; }
        .ftp-card-name { font-size: 13px; }
    }
</style>
@endpush

@section('content')
<section class="ftp-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="ftp-badge">{{ __('ডিজিটাল সেবা') }}</span>
        <h1 class="ftp-title">{{ __('এফটিপি সার্ভার') }}</h1>
        <p class="ftp-sub">{{ __('হাই-স্পিড ডাউনলোড — মুভি, সিরিজ, গেম ও লাইভ টিভির জনপ্রিয় সব সার্ভার এক জায়গায়।') }}</p>
    </div>
</section>

<section class="ftp-wrap">
    <div class="ftp-toolbar">
        <div class="ftp-left-tools">
            <a href="{{ route('tenant.portal.services') }}" class="ftp-back">← {{ __('সব সেবা') }}</a>
            <div class="ftp-filters" id="ftp-filters">
                <button type="button" class="ftp-filter-btn active" data-filter="all">{{ __('সবগুলো') }}</button>
                <button type="button" class="ftp-filter-btn" data-filter="ftp">FTP</button>
                <button type="button" class="ftp-filter-btn" data-filter="tv">LIVE TV</button>
            </div>
        </div>

        <div class="ftp-search-wrap">
            <svg class="ftp-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="ftp-search-input" class="ftp-search" placeholder="{{ __('সার্ভার খুঁজুন...') }}" aria-label="{{ __('সার্ভার খুঁজুন') }}">
        </div>
    </div>

    @if(empty($cards))
        <div class="ftp-empty">
            {{ __('বর্তমানে কোনো এফটিপি সার্ভার লোড করা যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।') }}
        </div>
    @else
        <div class="ftp-grid" id="ftp-grid">
            @foreach($cards as $card)
                <a href="{{ $card['url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="ftp-card"
                   data-category="{{ $card['category'] }}"
                   data-name="{{ strtolower($card['name'] . ' ' . $card['badge']) }}">
                    <div class="ftp-thumb">
                        @if(!empty($card['image']))
                            <img src="{{ $card['image'] }}"
                                 alt="{{ $card['name'] }}"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='{{ $card['fallback'] ?: '' }}'; if(!this.getAttribute('src')) this.style.display='none';">
                        @else
                            <div style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #334155 100%); color: #fdbc1f; padding: 12px; text-align: center; box-sizing: border-box;">
                                @if($card['category'] === 'tv')
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
                                @else
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
                                @endif
                                <span style="font-size: 13px; font-weight: 800; color: #f8fafc; line-height: 1.2;">{{ $card['name'] }}</span>
                            </div>
                        @endif
                        <span class="ftp-card-badge {{ $card['category'] === 'tv' ? 'tv' : 'ftp' }}">
                            {{ $card['badge'] }}
                        </span>
                    </div>
                    <div class="ftp-card-body">
                        <h2 class="ftp-card-name">{{ $card['name'] }}</h2>
                        <span class="ftp-card-arrow">↗</span>
                    </div>
                </a>
            @endforeach
        </div>

        <div id="ftp-no-match" class="ftp-empty" style="display: none; margin-top: 12px;">
            {{ __('আপনার খোঁজা অনুযায়ী কোনো সার্ভার পাওয়া যায়নি।') }}
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterBtns = document.querySelectorAll('#ftp-filters .ftp-filter-btn');
    const searchInput = document.getElementById('ftp-search-input');
    const cards = Array.from(document.querySelectorAll('#ftp-grid .ftp-card'));
    const noMatch = document.getElementById('ftp-no-match');

    let activeFilter = 'all';

    function applyFilters() {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        cards.forEach(function (card) {
            const cat = card.getAttribute('data-category') || 'ftp';
            const name = card.getAttribute('data-name') || '';
            const matchCat = activeFilter === 'all' || cat === activeFilter;
            const matchQuery = !q || name.includes(q);
            const show = matchCat && matchQuery;
            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });

        if (noMatch) {
            noMatch.style.display = visible === 0 ? 'block' : 'none';
        }
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activeFilter = btn.getAttribute('data-filter') || 'all';
            applyFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
});
</script>
@endpush
