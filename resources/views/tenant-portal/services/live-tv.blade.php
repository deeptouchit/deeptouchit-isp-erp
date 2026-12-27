@extends('tenant-portal.layouts.app')

@section('title', __('লাইভ টিভি') . ' - ' . $brandName)

@push('styles')
<style>
    .tv-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 36px 16px 28px 16px;
        text-align: center;
    }
    .tv-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        margin-bottom: 10px;
    }
    .tv-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background: #dc2626;
        display: inline-block;
    }
    .tv-title {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    @media (min-width: 640px) { .tv-title { font-size: 36px; } }
    .tv-sub {
        max-width: 640px;
        margin: 8px auto 0 auto;
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
    }
    .tv-wrap {
        width: 100%;
        max-width: 1320px;
        margin: 0 auto;
        padding: 20px 16px 52px 16px;
        box-sizing: border-box;
    }
    .tv-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }
    .tv-back {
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
    .tv-search-wrap {
        position: relative;
        width: 100%;
        max-width: 300px;
    }
    .tv-search {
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
    .tv-search:focus { border-color: #fdbc1f; }
    .tv-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        pointer-events: none;
    }
    .tv-player-card {
        border-radius: 16px;
        overflow: hidden;
        background: #0f172a;
        border: 1px solid #1e293b;
        box-shadow: 0 14px 36px -10px rgba(15, 23, 42, 0.25);
        margin-bottom: 16px;
    }
    .tv-player-box {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        max-height: 520px;
        background: #000000;
    }
    .tv-video {
        width: 100%;
        height: 100%;
        display: block;
        background: #000000;
    }
    .tv-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 20px;
        text-align: center;
        background: rgba(15, 23, 42, 0.88);
        color: #f8fafc;
        gap: 10px;
    }
    .tv-overlay.hidden { display: none; }
    .tv-overlay-title {
        font-size: 16px;
        font-weight: 800;
        color: #fdbc1f;
        margin: 0;
    }
    .tv-overlay-text {
        font-size: 13px;
        color: #cbd5e1;
        max-width: 460px;
        line-height: 1.55;
        margin: 0;
    }
    .tv-overlay-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
        margin-top: 4px;
    }
    .tv-btn-amber {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        border-radius: 8px;
        background: #fdbc1f;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: 0;
        cursor: pointer;
    }
    .tv-btn-ghost {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid rgba(255, 255, 255, 0.25);
        cursor: pointer;
    }
    .tv-now-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        background: #111827;
        color: #f8fafc;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }
    .tv-now-info {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .tv-now-logo {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #ffffff;
        object-fit: contain;
        padding: 3px;
        flex-shrink: 0;
    }
    .tv-now-name {
        font-size: 15px;
        font-weight: 800;
        color: #ffffff;
        margin: 0;
        line-height: 1.25;
    }
    .tv-now-meta {
        font-size: 11px;
        color: #94a3b8;
        margin: 2px 0 0 0;
    }
    .tv-now-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .tv-filter-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 18px;
    }
    .tv-pill {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 13px;
        border-radius: 9999px;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .tv-pill:hover {
        background: #fffbeb;
        border-color: #fde68a;
    }
    .tv-pill.active {
        background: #fdbc1f;
        border-color: #fdbc1f;
        color: #0f172a;
    }
    .tv-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    @media (min-width: 640px) {
        .tv-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    }
    @media (min-width: 768px) {
        .tv-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .tv-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 16px; }
    }
    .tv-ch-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 14px 10px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        box-sizing: border-box;
        position: relative;
    }
    .tv-ch-card:hover {
        transform: translateY(-4px);
        border-color: #fdbc1f;
        box-shadow: 0 12px 26px -8px rgba(253, 188, 31, 0.3);
    }
    .tv-ch-card.active {
        background: #fff8e1;
        border: 2px solid #fdbc1f;
        box-shadow: 0 10px 24px -8px rgba(253, 188, 31, 0.4);
    }
    .tv-ch-srv {
        position: absolute;
        top: 6px;
        right: 6px;
        font-size: 9px;
        font-weight: 800;
        padding: 2px 5px;
        border-radius: 4px;
        background: #f1f5f9;
        color: #475569;
    }
    .tv-ch-card.active .tv-ch-srv {
        background: #fdbc1f;
        color: #0f172a;
    }
    .tv-ch-logo {
        width: 68px;
        height: 48px;
        object-fit: contain;
        margin-bottom: 8px;
        border-radius: 6px;
        background: #f8fafc;
        padding: 4px;
    }
    .tv-ch-name {
        font-size: 12.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 2px 0;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
        width: 100%;
    }
    .tv-ch-cat {
        font-size: 10.5px;
        font-weight: 600;
        color: #64748b;
        margin: 0;
    }
    .tv-bdix-note {
        margin-top: 20px;
        padding: 12px 16px;
        border-radius: 12px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #78350f;
        font-size: 12.5px;
        text-align: center;
        line-height: 1.55;
    }
    .tv-empty {
        padding: 36px 16px;
        text-align: center;
        border-radius: 16px;
        background: #fffdf5;
        border: 1px solid #fde68a;
        color: #64748b;
        font-size: 14px;
    }
    @media (max-width: 639px) {
        .tv-topbar { flex-direction: column; align-items: stretch; }
        .tv-back { align-self: flex-start; }
        .tv-search-wrap { max-width: none; }
        .tv-now-actions { width: 100%; }
        .tv-now-actions a, .tv-now-actions button { flex: 1; justify-content: center; }
    }
</style>
@endpush

@section('content')
<section class="tv-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="tv-badge"><span class="tv-dot"></span> {{ __('BDIX লাইভ টিভি') }} • {{ $totalChannels }} {{ __('টি চ্যানেল') }}</span>
        <h1 class="tv-title">{{ __('লাইভ টিভি') }}</h1>
        <p class="tv-sub">{{ __('জনপ্রিয় সব চ্যানেল — আমাদের নিজস্ব BDIX নেটওয়ার্ক থেকে সরাসরি বাফার-মুক্ত লাইভ টিভি উপভোগ করুন।') }}</p>
    </div>
</section>

<section class="tv-wrap">
    <div class="tv-topbar">
        <a href="{{ route('tenant.portal.services') }}" class="tv-back">← {{ __('সব ডিজিটাল সেবাসমূহ') }}</a>
        <div class="tv-search-wrap">
            <svg class="tv-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="tv-search-input" class="tv-search" placeholder="{{ __('চ্যানেল খুঁজুন...') }}" aria-label="{{ __('চ্যানেল খুঁজুন') }}">
        </div>
    </div>

    @php $firstChannel = $channels[0] ?? null; @endphp

    @if(! $firstChannel)
        <div class="tv-empty">
            {{ __('বর্তমানে কোনো লাইভ টিভি চ্যানেল পাওয়া যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।') }}
        </div>
    @else
        {{-- Player Card --}}
        <div class="tv-player-card">
            <div class="tv-player-box">
                <video id="tv-video" class="tv-video" controls playsinline autoplay></video>
                <div id="tv-overlay" class="tv-overlay hidden">
                    <h2 id="tv-overlay-title" class="tv-overlay-title">{{ __('সরাসরি BDIX স্ট্রিম') }}</h2>
                    <p id="tv-overlay-text" class="tv-overlay-text">
                        {{ __('নিরাপত্তার কারণে HTTPS পেজে সরাসরি HTTP স্ট্রিম ব্রাউজার ব্লক করতে পারে। নিচের বাটনে ক্লিক করে সরাসরি BDIX সার্ভারে চ্যানেলটি চালু করুন।') }}
                    </p>
                    <div class="tv-overlay-actions">
                        <a id="tv-overlay-open" href="{{ $firstChannel['server_home'] }}" target="_blank" rel="noopener noreferrer" class="tv-btn-amber">
                            ▶ {{ __('BDIX-এ সরাসরি দেখুন') }} ↗
                        </a>
                        <a id="tv-overlay-m3u" href="{{ $firstChannel['url'] }}" target="_blank" rel="noopener noreferrer" class="tv-btn-ghost">
                            M3U8 {{ __('লিংক') }} ↗
                        </a>
                    </div>
                </div>
            </div>

            <div class="tv-now-bar">
                <div class="tv-now-info">
                    @if(!empty($firstChannel['logo']))
                        <img id="tv-now-logo" src="{{ $firstChannel['logo'] }}" alt="{{ $firstChannel['name'] }}" class="tv-now-logo">
                    @else
                        <img id="tv-now-logo" src="" alt="" class="tv-now-logo" style="display: none;">
                    @endif
                    <div>
                        <p id="tv-now-name" class="tv-now-name">{{ $firstChannel['name'] }}</p>
                        <p id="tv-now-meta" class="tv-now-meta">{{ $firstChannel['category'] }} • {{ $firstChannel['server_label'] }} (BDIX)</p>
                    </div>
                </div>
                <div class="tv-now-actions">
                    <button type="button" id="tv-backup-btn" class="tv-btn-ghost" style="display: none;">
                        ⇄ {{ __('ব্যাকআপ সার্ভার') }}
                    </button>
                    <a id="tv-direct-btn" href="{{ $firstChannel['server_home'] }}" target="_blank" rel="noopener noreferrer" class="tv-btn-amber">
                        {{ __('BDIX-এ খুলুন') }} ↗
                    </a>
                </div>
            </div>
        </div>

        {{-- Category Filter Pills --}}
        <div class="tv-filter-row" id="tv-filters">
            <button type="button" class="tv-pill active" data-cat="all">{{ __('সবগুলো') }} ({{ $totalChannels }})</button>
            @foreach($categories as $cat => $count)
                <button type="button" class="tv-pill" data-cat="{{ strtolower($cat) }}">{{ $cat }} ({{ $count }})</button>
            @endforeach
        </div>

        {{-- Channel Grid --}}
        <div class="tv-grid" id="tv-grid">
            @foreach($channels as $idx => $ch)
                <div class="tv-ch-card {{ $idx === 0 ? 'active' : '' }}"
                     data-name="{{ strtolower($ch['name'] . ' ' . $ch['category']) }}"
                     data-title="{{ $ch['name'] }}"
                     data-cat="{{ strtolower($ch['category']) }}"
                     data-cat-label="{{ $ch['category'] }}"
                     data-server-label="{{ $ch['server_label'] }}"
                     data-server-home="{{ $ch['server_home'] }}"
                     data-logo="{{ $ch['logo'] }}"
                     data-url="{{ $ch['url'] }}"
                     data-backup="{{ $ch['backup_url'] }}">
                    <span class="tv-ch-srv">{{ $ch['server_label'] === 'Server 1' ? 'S1' : 'S2' }}</span>
                    @if(!empty($ch['logo']))
                        <img src="{{ $ch['logo'] }}" alt="{{ $ch['name'] }}" class="tv-ch-logo" loading="lazy" onerror="this.style.visibility='hidden'">
                    @else
                        <div class="tv-ch-logo" style="display:flex;align-items:center;justify-content:center;font-weight:800;color:#d97706;">TV</div>
                    @endif
                    <h3 class="tv-ch-name">{{ $ch['name'] }}</h3>
                    <p class="tv-ch-cat">{{ $ch['category'] }}</p>
                </div>
            @endforeach
        </div>

        <div id="tv-no-match" class="tv-empty" style="display: none; margin-top: 12px;">
            {{ __('আপনার খোঁজা অনুযায়ী কোনো চ্যানেল পাওয়া যায়নি।') }}
        </div>

        <div class="tv-bdix-note">
            {{ __('সব লাইভ টিভি স্ট্রিম সরাসরি আমাদের BDIX সার্ভার (Server 1 ও Server 2) থেকে চালানো হয় — Cloudflare বা আন্তর্জাতিক ব্যান্ডউইথ খরচ হয় না।') }}
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const video = document.getElementById('tv-video');
    const overlay = document.getElementById('tv-overlay');
    const overlayOpen = document.getElementById('tv-overlay-open');
    const overlayM3u = document.getElementById('tv-overlay-m3u');
    const nowLogo = document.getElementById('tv-now-logo');
    const nowName = document.getElementById('tv-now-name');
    const nowMeta = document.getElementById('tv-now-meta');
    const directBtn = document.getElementById('tv-direct-btn');
    const backupBtn = document.getElementById('tv-backup-btn');
    const searchInput = document.getElementById('tv-search-input');
    const filterBtns = document.querySelectorAll('#tv-filters .tv-pill');
    const cards = Array.from(document.querySelectorAll('#tv-grid .tv-ch-card'));
    const noMatch = document.getElementById('tv-no-match');

    if (!video || !cards.length) return;

    let hls = null;
    let activeCat = 'all';
    let currentCard = cards[0];
    let usingBackup = false;

    function destroyHls() {
        if (hls) {
            hls.destroy();
            hls = null;
        }
    }

    const overlayTitle = document.getElementById('tv-overlay-title');
    const overlayText = document.getElementById('tv-overlay-text');

    function showMixedContentFallback(url, serverHome, reasonText) {
        if (overlay) overlay.classList.remove('hidden');
        if (overlayTitle) {
            overlayTitle.textContent = reasonText
                ? 'স্ট্রিমে সংযোগ হয়নি'
                : 'সরাসরি BDIX স্ট্রিম';
        }
        if (overlayText) {
            overlayText.textContent = reasonText
                || 'নিরাপত্তার কারণে HTTPS পেজে সরাসরি HTTP স্ট্রিম ব্রাউজার ব্লক করতে পারে। নিচের বাটনে ক্লিক করে সরাসরি BDIX সার্ভারে চ্যানেলটি চালু করুন।';
        }
        if (overlayOpen) overlayOpen.href = serverHome || url;
        if (overlayM3u) overlayM3u.href = url;
    }

    function playStream(url, serverHome) {
        destroyHls();
        if (!url) return;

        const isHttpsPage = window.location.protocol === 'https:';
        const isHttpStream = url.toLowerCase().startsWith('http://');
        if (isHttpsPage && isHttpStream) {
            showMixedContentFallback(url, serverHome, '');
            return;
        }

        if (overlay) overlay.classList.add('hidden');

        if (window.Hls && window.Hls.isSupported()) {
            hls = new window.Hls({ lowLatencyMode: true });
            hls.loadSource(url);
            hls.attachMedia(video);
            hls.on(window.Hls.Events.MANIFEST_PARSED, function () {
                video.play().catch(function () {});
            });
            hls.on(window.Hls.Events.ERROR, function (_, data) {
                if (data && data.fatal) {
                    const detail = data.details ? ' (' + data.details + ')' : '';
                    showMixedContentFallback(
                        url,
                        serverHome,
                        'ব্রাউজার থেকে BDIX স্ট্রিমটি লোড করা যায়নি' + detail + '। নিচের বাটনে ক্লিক করে সরাসরি সার্ভারে দেখুন।'
                    );
                }
            });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = url;
            video.play().catch(function () {});
        } else {
            showMixedContentFallback(url, serverHome, 'এই ব্রাউজারে HLS প্লেব্যাক সমর্থিত নয়। নিচের বাটনে ক্লিক করে সরাসরি সার্ভারে দেখুন।');
        }
    }

    function selectChannel(card, useBackup) {
        currentCard = card;
        usingBackup = Boolean(useBackup);

        cards.forEach(function (c) { c.classList.remove('active'); });
        card.classList.add('active');

        const title = card.getAttribute('data-title') || '';
        const catLabel = card.getAttribute('data-cat-label') || '';
        const srvLabel = card.getAttribute('data-server-label') || '';
        const serverHome = card.getAttribute('data-server-home') || '#';
        const logo = card.getAttribute('data-logo') || '';
        const primaryUrl = card.getAttribute('data-url') || '';
        const backupUrl = card.getAttribute('data-backup') || '';
        const targetUrl = (usingBackup && backupUrl) ? backupUrl : primaryUrl;

        if (nowName) nowName.textContent = title;
        if (nowMeta) nowMeta.textContent = catLabel + ' • ' + (usingBackup ? 'Backup' : srvLabel) + ' (BDIX)';
        if (nowLogo) {
            if (logo) {
                nowLogo.src = logo;
                nowLogo.style.display = 'block';
            } else {
                nowLogo.style.display = 'none';
            }
        }
        if (directBtn) directBtn.href = serverHome;
        if (backupBtn) backupBtn.style.display = backupUrl ? 'inline-flex' : 'none';

        playStream(targetUrl, serverHome);
    }

    function applyFilters() {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;
        cards.forEach(function (card) {
            const cat = card.getAttribute('data-cat') || '';
            const name = card.getAttribute('data-name') || '';
            const show = (activeCat === 'all' || cat === activeCat) && (!q || name.includes(q));
            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });
        if (noMatch) noMatch.style.display = visible === 0 ? 'block' : 'none';
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function () {
            selectChannel(card, false);
            if (window.innerWidth < 1024) {
                video.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    if (backupBtn) {
        backupBtn.addEventListener('click', function () {
            if (currentCard) selectChannel(currentCard, !usingBackup);
        });
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activeCat = btn.getAttribute('data-cat') || 'all';
            applyFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    selectChannel(cards[0], false);
});
</script>
@endpush
