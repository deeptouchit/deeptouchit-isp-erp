@extends('tenant-portal.layouts.app')

@section('title', __('ইসলামী ভিডিও') . ' - ' . $brandName)

@push('styles')
<style>
    .iv-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 36px 16px 28px 16px;
        text-align: center;
    }
    .iv-badge {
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
    .iv-title {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    @media (min-width: 640px) { .iv-title { font-size: 36px; } }
    .iv-sub {
        max-width: 620px;
        margin: 8px auto 0 auto;
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
    }
    .iv-wrap {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 28px 16px 48px 16px;
        box-sizing: border-box;
    }
    .iv-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (min-width: 1024px) {
        .iv-grid { grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr); }
    }
    .iv-player-box {
        position: relative;
        width: 100%;
        padding-bottom: 56.25%;
        height: 0;
        overflow: hidden;
        border-radius: 16px;
        background: #000000;
        box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.2);
    }
    .iv-player-box iframe {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
    }
    .iv-main-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 14px 0 0 0;
        line-height: 1.4;
    }
    @media (min-width: 640px) { .iv-main-title { font-size: 20px; } }
    .iv-channel-bar {
        margin-top: 14px;
        padding: 12px 16px;
        border-radius: 14px;
        background: rgba(255, 253, 245, 0.94);
        border: 1px solid #fef3c7;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }
    .iv-channel-avatar {
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: #15803d;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .iv-subscribe-btn {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 9999px;
        background: #dc2626;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }
    .iv-sidebar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 12px;
        box-shadow: 0 6px 20px -6px rgba(15, 23, 42, 0.06);
        max-height: 75vh;
        overflow-y: auto;
    }
    @media (max-width: 1023px) { .iv-sidebar { max-height: none; } }
    .iv-item {
        display: none;
        gap: 10px;
        padding: 8px;
        border-radius: 10px;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        margin-bottom: 6px;
    }
    .iv-item:hover {
        background: #fffbeb;
        border-color: #fde68a;
    }
    .iv-item.active {
        background: #fff8e1;
        border-color: #fdbc1f;
    }
    .iv-thumb-wrap {
        width: 132px;
        flex-shrink: 0;
        border-radius: 8px;
        overflow: hidden;
        background: #0f172a;
        aspect-ratio: 16 / 9;
    }
    .iv-thumb-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .iv-item-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
        margin: 0 0 4px 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .iv-item-meta {
        font-size: 11px;
        color: #64748b;
        margin: 0;
        font-weight: 600;
    }
    .iv-load-more {
        width: 100%;
        margin-top: 8px;
        padding: 9px 14px;
        border-radius: 10px;
        border: 1px solid #fdbc1f;
        background: #fffbeb;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }
    .iv-load-more:hover { background: #fef3c7; }
    .iv-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 16px;
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<section class="iv-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="iv-badge">{{ __('ডিজিটাল সেবা') }}</span>
        <h1 class="iv-title">{{ __('ইসলামী ভিডিও গ্যালারি') }}</h1>
        <p class="iv-sub">{{ __('দ্বীনি আলোচনা — কোরআন, হাদীস ও সমসাময়িক বিষয়ে নির্বাচিত ইসলামী ভিডিও লেকচার।') }}</p>
    </div>
</section>

<section class="iv-wrap">
    <a href="{{ route('tenant.portal.services') }}" class="iv-back">← {{ __('সব ডিজিটাল সেবাসমূহ') }}</a>

    @php $firstVideo = $videos[0] ?? null; @endphp

    @if(! $firstVideo)
        <div style="background: rgba(255,253,245,0.94); border: 1px solid #fef3c7; border-radius: 16px; padding: 36px 20px; text-align: center; color: #64748b; font-size: 14px;">
            {{ __('বর্তমানে কোনো ভিডিও পাওয়া যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।') }}
        </div>
    @else
        <div class="iv-grid">
            {{-- Main Player Column --}}
            <div>
                <div class="iv-player-box">
                    <iframe id="main-player"
                            src="https://www.youtube.com/embed/{{ $firstVideo['id'] }}"
                            title="{{ $firstVideo['title'] }}"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
                <h2 id="main-title" class="iv-main-title">{{ $firstVideo['title'] }}</h2>
                <div class="iv-channel-bar">
                    <div class="iv-channel-avatar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                    </div>
                    <div>
                        <div style="font-size: 14px; font-weight: 800; color: #0f172a;">Hezbut Tawheed ✓</div>
                        <div style="font-size: 12px; color: #64748b;">{{ __('অফিসিয়াল ভিডিও গ্যালারি') }}</div>
                    </div>
                    <a href="https://www.youtube.com/@hezbuttawheed" target="_blank" rel="noopener noreferrer" class="iv-subscribe-btn">
                        ▶ Subscribe
                    </a>
                </div>
            </div>

            {{-- Sidebar Playlist --}}
            <div class="iv-sidebar" id="video-sidebar">
                @foreach($videos as $idx => $video)
                    <div class="iv-item sidebar-trigger {{ $idx === 0 ? 'active' : '' }}"
                         data-video-id="{{ $video['id'] }}"
                         data-title="{{ $video['title'] }}">
                        <div class="iv-thumb-wrap">
                            <img src="{{ $video['thumbnail'] }}" alt="{{ $video['title'] }}" loading="lazy">
                        </div>
                        <div style="min-width: 0; flex: 1;">
                            <h3 class="iv-item-title">{{ $video['title'] }}</h3>
                            <p class="iv-item-meta">Hezbut Tawheed</p>
                        </div>
                    </div>
                @endforeach

                @if(count($videos) > 15)
                    <button type="button" id="load-more-btn" class="iv-load-more">
                        {{ __('আরো ভিডিও দেখুন') }} ↓
                    </button>
                @endif
            </div>
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const items = Array.from(document.querySelectorAll('.iv-item'));
    const loadMoreBtn = document.getElementById('load-more-btn');
    const mainPlayer = document.getElementById('main-player');
    const mainTitle = document.getElementById('main-title');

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

    items.forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const videoId = trigger.getAttribute('data-video-id');
            const title = trigger.getAttribute('data-title');
            if (!videoId || !mainPlayer) return;

            items.forEach(function (el) { el.classList.remove('active'); });
            trigger.classList.add('active');

            mainPlayer.src = 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1';
            if (mainTitle && title) mainTitle.textContent = title;

            if (window.innerWidth < 1024) {
                mainPlayer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });
});
</script>
@endpush
