@extends('tenant-portal.layouts.app')

@section('title', __('ইসলামী ভিডিও') . ' - ' . $brandName)

@push('styles')
<style>
    .yt-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 36px 16px 28px 16px;
        text-align: center;
    }
    .yt-hero-badge {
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
    .yt-hero-title {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    @media (min-width: 640px) { .yt-hero-title { font-size: 36px; } }
    .yt-hero-sub {
        max-width: 620px;
        margin: 8px auto 0 auto;
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
    }
    .yt-page {
        background: #ffffff;
        min-height: calc(100vh - 140px);
        padding: 18px 16px 48px 16px;
        box-sizing: border-box;
    }
    .yt-container {
        width: 100%;
        max-width: 1320px;
        margin: 0 auto;
    }
    .yt-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .yt-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9999px;
        background: #f2f2f2;
        color: #0f0f0f;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .yt-back:hover { background: #e5e5e5; }
    .yt-search-wrap {
        position: relative;
        width: 100%;
        max-width: 340px;
    }
    .yt-search-input {
        width: 100%;
        height: 36px;
        padding: 0 14px 0 36px;
        border-radius: 9999px;
        border: 1px solid #d4d4d4;
        background: #f8f8f8;
        font-size: 13px;
        color: #0f0f0f;
        outline: none;
        box-sizing: border-box;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .yt-search-input:focus {
        border-color: #fdbc1f;
        background: #ffffff;
    }
    .yt-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #606060;
        pointer-events: none;
    }
    .yt-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (min-width: 1024px) {
        .yt-layout { grid-template-columns: minmax(0, 1fr) 400px; }
    }
    .yt-player-wrap {
        position: relative;
        width: 100%;
        padding-bottom: 56.25%;
        height: 0;
        overflow: hidden;
        border-radius: 12px;
        background: #000000;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    .yt-player-wrap iframe {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }
    .yt-title {
        font-size: 18px;
        font-weight: 700;
        color: #0f0f0f;
        line-height: 1.4;
        margin: 14px 0 0 0;
    }
    @media (min-width: 640px) { .yt-title { font-size: 20px; } }
    .yt-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 12px;
    }
    .yt-channel {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .yt-avatar {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: #0f172a;
        color: #fdbc1f;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-weight: 800;
        font-size: 15px;
    }
    .yt-channel-name {
        font-size: 15px;
        font-weight: 700;
        color: #0f0f0f;
        display: flex;
        align-items: center;
        gap: 5px;
        line-height: 1.2;
    }
    .yt-channel-sub {
        font-size: 12px;
        color: #606060;
        margin-top: 2px;
    }
    .yt-subscribe-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 16px;
        border-radius: 9999px;
        background: #0f0f0f;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        margin-left: 8px;
        transition: background-color 0.15s ease;
    }
    .yt-subscribe-btn:hover { background: #272727; }
    .yt-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .yt-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 9999px;
        border: 0;
        background: #f2f2f2;
        color: #0f0f0f;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .yt-pill-btn:hover { background: #e5e5e5; }
    .yt-desc-box {
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #f2f2f2;
        color: #0f0f0f;
        font-size: 13px;
        line-height: 1.55;
    }
    .yt-desc-meta {
        font-weight: 700;
        margin-bottom: 4px;
        color: #0f0f0f;
    }
    .yt-sidebar-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        padding: 0 4px;
    }
    .yt-sidebar-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f0f0f;
        margin: 0;
    }
    .yt-count-badge {
        font-size: 12px;
        font-weight: 600;
        color: #606060;
    }
    .yt-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .yt-item {
        display: none;
        gap: 10px;
        padding: 6px;
        border-radius: 10px;
        cursor: pointer;
        transition: background-color 0.15s ease;
        align-items: flex-start;
    }
    .yt-item:hover { background: #f2f2f2; }
    .yt-item.active { background: #fff8e1; }
    .yt-thumb {
        position: relative;
        width: 160px;
        flex-shrink: 0;
        aspect-ratio: 16 / 9;
        border-radius: 8px;
        overflow: hidden;
        background: #0f0f0f;
    }
    @media (max-width: 420px) { .yt-thumb { width: 132px; } }
    .yt-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .yt-playing-badge {
        display: none;
        position: absolute;
        bottom: 4px;
        right: 4px;
        padding: 2px 6px;
        border-radius: 4px;
        background: rgba(15, 23, 42, 0.86);
        color: #fdbc1f;
        font-size: 10px;
        font-weight: 700;
    }
    .yt-item.active .yt-playing-badge { display: inline-block; }
    .yt-item-body { min-width: 0; flex: 1; }
    .yt-item-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f0f0f;
        line-height: 1.35;
        margin: 0 0 4px 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .yt-item-ch {
        font-size: 12px;
        color: #606060;
        margin: 0;
        line-height: 1.3;
    }
    .yt-item-date {
        font-size: 11px;
        color: #737373;
        margin: 2px 0 0 0;
    }
    .yt-load-more {
        width: 100%;
        margin-top: 10px;
        height: 38px;
        border-radius: 9999px;
        border: 1px solid #d4d4d4;
        background: #ffffff;
        color: #0f0f0f;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .yt-load-more:hover { background: #f2f2f2; }
    .yt-empty {
        padding: 28px 16px;
        text-align: center;
        color: #606060;
        font-size: 13px;
        background: #f8f8f8;
        border-radius: 12px;
    }
    @media (max-width: 639px) {
        .yt-page {
            padding: 14px 12px 36px 12px;
        }
        .yt-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            margin-bottom: 12px;
        }
        .yt-back {
            align-self: flex-start;
        }
        .yt-search-wrap {
            max-width: none;
            width: 100%;
        }
        .yt-player-wrap {
            border-radius: 10px;
        }
        .yt-meta-row {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        .yt-channel {
            width: 100%;
            gap: 10px;
        }
        .yt-subscribe-btn {
            margin-left: auto;
            height: 34px;
            padding: 0 14px;
            font-size: 12px;
            flex-shrink: 0;
        }
        .yt-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }
        .yt-pill-btn {
            width: 100%;
            justify-content: center;
            height: 36px;
            padding: 0 12px;
            box-sizing: border-box;
        }
        .yt-title {
            font-size: 16px;
            margin-top: 12px;
        }
        .yt-desc-box {
            margin-top: 12px;
            padding: 10px 12px;
            font-size: 12.5px;
        }
    }
</style>
@endpush

@section('content')
<section class="yt-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="yt-hero-badge">{{ __('ডিজিটাল সেবা') }}</span>
        <h1 class="yt-hero-title">{{ __('ইসলামী ভিডিও গ্যালারি') }}</h1>
        <p class="yt-hero-sub">{{ __('দ্বীনি আলোচনা — কোরআন, হাদীস ও সমসাময়িক বিষয়ে নির্বাচিত ইসলামী ভিডিও লেকচার।') }}</p>
    </div>
</section>

<div class="yt-page">
    <div class="yt-container">
        <div class="yt-topbar">
            <a href="{{ route('tenant.portal.services') }}" class="yt-back">
                ← {{ __('সব ডিজিটাল সেবাসমূহ') }}
            </a>
            <div class="yt-search-wrap">
                <svg class="yt-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="yt-search-input" class="yt-search-input" placeholder="{{ __('ভিডিও খুঁজুন...') }}" aria-label="{{ __('ভিডিও খুঁজুন') }}">
            </div>
        </div>

        @php $firstVideo = $videos[0] ?? null; @endphp

        @if(! $firstVideo)
            <div class="yt-empty">
                {{ __('বর্তমানে কোনো ভিডিও পাওয়া যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।') }}
            </div>
        @else
            <div class="yt-layout">
                {{-- Left: Main Player --}}
                <div>
                    <div class="yt-player-wrap">
                        <iframe id="main-player"
                                src="https://www.youtube.com/embed/{{ $firstVideo['id'] }}"
                                title="{{ $firstVideo['title'] }}"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                    </div>

                    <h2 id="main-title" class="yt-title">{{ $firstVideo['title'] }}</h2>

                    <div class="yt-meta-row">
                        <div class="yt-channel">
                            <div class="yt-avatar">HT</div>
                            <div>
                                <div class="yt-channel-name">
                                    <span>Hezbut Tawheed</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#606060"><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm-1.9 14.7L6 12.6l1.5-1.5 2.6 2.6 6.4-6.4 1.5 1.5-7.9 7.9z"/></svg>
                                </div>
                                <div class="yt-channel-sub">{{ __('ইসলামী ভিডিও ও দ্বীনি আলোচনা') }}</div>
                            </div>
                            <a href="https://www.youtube.com/@hezbuttawheed" target="_blank" rel="noopener noreferrer" class="yt-subscribe-btn">
                                Subscribe
                            </a>
                        </div>

                        <div class="yt-actions">
                            <button type="button" id="yt-share-btn" class="yt-pill-btn">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                <span id="yt-share-label">{{ __('শেয়ার') }}</span>
                            </button>
                            <a id="yt-open-link" href="https://www.youtube.com/watch?v={{ $firstVideo['id'] }}" target="_blank" rel="noopener noreferrer" class="yt-pill-btn">
                                YouTube ↗
                            </a>
                        </div>
                    </div>

                    <div class="yt-desc-box">
                        <div class="yt-desc-meta" id="main-date">
                            @if(!empty($firstVideo['publishedAt']))
                                {{ __('প্রকাশিত') }}: {{ \Carbon\Carbon::parse($firstVideo['publishedAt'])->format('d M Y') }}
                            @else
                                {{ __('অফিসিয়াল ভিডিও গ্যালারি') }}
                            @endif
                        </div>
                        <div>{{ __('কোরআন, হাদীস ও সমসাময়িক বিষয়ে নির্বাচিত দ্বীনি আলোচনা। ডানপাশের তালিকা থেকে যেকোনো ভিডিও নির্বাচন করে সরাসরি প্লে করুন।') }}</div>
                    </div>
                </div>

                {{-- Right: Up Next Playlist --}}
                <aside>
                    <div class="yt-sidebar-head">
                        <h2 class="yt-sidebar-title">{{ __('পরবর্তী ভিডিওসমূহ') }}</h2>
                        <span class="yt-count-badge">{{ count($videos) }} {{ __('টি ভিডিও') }}</span>
                    </div>

                    <div class="yt-list" id="video-sidebar">
                        @foreach($videos as $idx => $video)
                            @php
                                $pubDate = !empty($video['publishedAt'])
                                    ? \Carbon\Carbon::parse($video['publishedAt'])->format('d M Y')
                                    : '';
                            @endphp
                            <div class="yt-item {{ $idx === 0 ? 'active' : '' }}"
                                 data-video-id="{{ $video['id'] }}"
                                 data-title="{{ $video['title'] }}"
                                 data-date="{{ $pubDate }}">
                                <div class="yt-thumb">
                                    <img src="{{ $video['thumbnail'] }}" alt="{{ $video['title'] }}" loading="lazy">
                                    <span class="yt-playing-badge">▶ {{ __('চলছে') }}</span>
                                </div>
                                <div class="yt-item-body">
                                    <h3 class="yt-item-title">{{ $video['title'] }}</h3>
                                    <p class="yt-item-ch">Hezbut Tawheed</p>
                                    @if($pubDate)
                                        <p class="yt-item-date">{{ $pubDate }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="yt-no-match" class="yt-empty" style="display: none; margin-top: 8px;">
                        {{ __('কোনো ভিডিও পাওয়া যায়নি।') }}
                    </div>

                    @if(count($videos) > 15)
                        <button type="button" id="load-more-btn" class="yt-load-more">
                            {{ __('আরো ভিডিও দেখুন') }}
                        </button>
                    @endif
                </aside>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const items = Array.from(document.querySelectorAll('.yt-item'));
    const loadMoreBtn = document.getElementById('load-more-btn');
    const searchInput = document.getElementById('yt-search-input');
    const noMatchEl = document.getElementById('yt-no-match');
    const mainPlayer = document.getElementById('main-player');
    const mainTitle = document.getElementById('main-title');
    const mainDate = document.getElementById('main-date');
    const openLink = document.getElementById('yt-open-link');
    const shareBtn = document.getElementById('yt-share-btn');
    const shareLabel = document.getElementById('yt-share-label');

    let currentVideoId = items.length ? items[0].getAttribute('data-video-id') : '';
    let shown = 0;
    const initialCount = 15;
    const step = 10;

    function reveal(count) {
        const end = Math.min(items.length, shown + count);
        for (let i = shown; i < end; i++) {
            items[i].style.display = 'flex';
        }
        shown = end;
        if (loadMoreBtn && shown >= items.length) {
            loadMoreBtn.style.display = 'none';
        }
    }

    reveal(initialCount);

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            reveal(step);
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            if (!q) {
                items.forEach(function (el, idx) {
                    el.style.display = idx < shown ? 'flex' : 'none';
                });
                if (loadMoreBtn) loadMoreBtn.style.display = shown < items.length ? 'block' : 'none';
                if (noMatchEl) noMatchEl.style.display = 'none';
                return;
            }
            let matches = 0;
            items.forEach(function (el) {
                const title = (el.getAttribute('data-title') || '').toLowerCase();
                const hit = title.includes(q);
                el.style.display = hit ? 'flex' : 'none';
                if (hit) matches++;
            });
            if (loadMoreBtn) loadMoreBtn.style.display = 'none';
            if (noMatchEl) noMatchEl.style.display = matches === 0 ? 'block' : 'none';
        });
    }

    items.forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const videoId = trigger.getAttribute('data-video-id');
            const title = trigger.getAttribute('data-title');
            const date = trigger.getAttribute('data-date');
            if (!videoId || !mainPlayer) return;

            currentVideoId = videoId;
            items.forEach(function (el) { el.classList.remove('active'); });
            trigger.classList.add('active');

            mainPlayer.src = 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1';
            if (mainTitle && title) mainTitle.textContent = title;
            if (mainDate) mainDate.textContent = date ? 'প্রকাশিত: ' + date : 'অফিসিয়াল ভিডিও গ্যালারি';
            if (openLink) openLink.href = 'https://www.youtube.com/watch?v=' + encodeURIComponent(videoId);

            if (window.innerWidth < 1024) {
                mainPlayer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    if (shareBtn && shareLabel) {
        shareBtn.addEventListener('click', function () {
            const url = 'https://www.youtube.com/watch?v=' + encodeURIComponent(currentVideoId);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    shareLabel.textContent = 'কপি হয়েছে';
                    setTimeout(function () { shareLabel.textContent = 'শেয়ার'; }, 1800);
                });
            }
        });
    }
});
</script>
@endpush
