<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>{{ __('লাইভ টিভি') }} - {{ $displayBrandBn ?? $brandName }}</title>
    @if(!empty($faviconUrl))
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --tv-bg: #070b14;
            --tv-panel: #0f172a;
            --tv-panel-2: #162033;
            --tv-border: #243249;
            --tv-text: #f8fafc;
            --tv-muted: #94a3b8;
            --tv-accent: #fdbc1f;
            --tv-accent-dark: #d97706;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: var(--tv-bg);
            color: var(--tv-text);
            font-family: 'Baloo Da 2', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }
        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        .tv-ch-card:focus-visible {
            outline: 3px solid var(--tv-accent) !important;
            outline-offset: 2px;
            box-shadow: 0 0 0 5px rgba(253, 188, 31, 0.25);
        }

        /* Top Bar */
        .tv-topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(15, 23, 42, 0.96);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--tv-border);
            padding: 8px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .tv-brand-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            text-decoration: none;
            color: var(--tv-text);
        }
        .tv-brand-logo {
            height: 30px;
            width: auto;
            max-width: 150px;
            object-fit: contain;
        }
        .tv-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 9999px;
            background: rgba(239, 68, 68, 0.16);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #fca5a5;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }
        .tv-live-dot {
            width: 7px;
            height: 7px;
            border-radius: 9999px;
            background: #ef4444;
            animation: tvPulse 1.4s infinite;
        }
        @keyframes tvPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.85); }
        }
        .tv-server-tabs {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #070b14;
            border: 1px solid var(--tv-border);
            border-radius: 10px;
            padding: 3px;
        }
        .tv-srv-btn {
            border: 0;
            background: transparent;
            color: var(--tv-muted);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .tv-srv-btn:hover { color: #fff; background: rgba(255,255,255,0.06); }
        .tv-srv-btn.active {
            background: var(--tv-accent);
            color: #0f172a;
        }
        .tv-top-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            justify-content: flex-end;
            min-width: 180px;
        }
        .tv-search {
            width: 100%;
            max-width: 240px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid var(--tv-border);
            background: #070b14;
            color: #f8fafc;
            font-family: inherit;
            font-size: 13px;
            padding: 0 12px;
            outline: none;
        }
        .tv-search::placeholder { color: #64748b; }
        .tv-top-btn {
            height: 34px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid var(--tv-border);
            background: var(--tv-panel-2);
            color: #e2e8f0;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        .tv-top-btn:hover { border-color: var(--tv-accent); color: #fff; }

        /* Top News/Notice Ticker */
        .tv-ticker {
            display: flex;
            align-items: center;
            height: 30px;
            background: #0b1220;
            border-bottom: 1px solid var(--tv-border);
            overflow: hidden;
            position: relative;
        }
        .tv-ticker-badge {
            flex-shrink: 0;
            height: 100%;
            padding: 0 12px;
            background: #dc2626;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.3px;
            z-index: 2;
        }
        .tv-ticker-track-wrap {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            position: relative;
        }
        .tv-ticker-track {
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
            will-change: transform;
            animation: tvTickerScroll 55s linear infinite;
            font-size: 12.5px;
            font-weight: 600;
            color: #ffffff;
            padding-left: 100%;
        }
        .tv-ticker:hover .tv-ticker-track {
            animation-play-state: paused;
        }
        @keyframes tvTickerScroll {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }

        /* Main Cinema Layout */
        .tv-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0;
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            min-height: calc(100vh - 54px);
        }
        .tv-layout > * {
            min-width: 0;
            max-width: 100%;
        }
        @media (min-width: 1024px) {
            .tv-layout {
                grid-template-columns: minmax(0, 1fr) 360px;
                height: calc(100vh - 54px);
                overflow: hidden;
            }
            .tv-has-ticker .tv-layout {
                height: calc(100vh - 84px);
            }
        }
        @media (min-width: 1400px) {
            .tv-layout {
                grid-template-columns: minmax(0, 1fr) 410px;
            }
        }

        /* Player Stage */
        .tv-stage {
            display: flex;
            flex-direction: column;
            background: #05080f;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }
        @media (max-width: 1023px) {
            .tv-topbar {
                position: relative;
                padding: 10px 10px 8px 10px;
                gap: 8px;
            }
            .tv-brand-wrap {
                width: 100%;
                justify-content: space-between;
                align-items: center;
                padding-bottom: 2px;
            }
            .tv-brand-logo {
                height: 28px;
                max-width: 195px;
            }
            .tv-live-pill {
                padding: 3px 10px;
                font-size: 11px;
                flex-shrink: 0;
            }
            .tv-server-tabs {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .tv-srv-btn {
                text-align: center;
                padding: 6px 8px;
                font-size: 12px;
            }
            .tv-stage {
                position: sticky;
                top: 0;
                z-index: 30;
                border-bottom: 1px solid var(--tv-border);
            }
            .tv-now-bar {
                padding: 10px 10px;
                gap: 8px;
                flex-direction: column;
                align-items: stretch;
            }
            .tv-now-left {
                width: 100%;
                min-width: 0;
            }
            .tv-now-name {
                font-size: 14px;
                max-width: 100%;
            }
            .tv-ctrl-row {
                width: 100% !important;
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
            .tv-ctrl-btn {
                width: 100%;
                height: 36px;
                justify-content: center;
                padding: 0 8px;
                font-size: 12px;
                border-radius: 8px;
            }
            .tv-cats-wrap {
                padding: 7px 10px;
                gap: 6px;
            }
            .tv-cats-nav {
                width: 24px;
                height: 24px;
                font-size: 14px;
            }
            .tv-pill {
                padding: 5px 11px;
                font-size: 11.5px;
            }
        }
        .tv-player-box {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #000000;
            overflow: hidden;
        }
        @media (min-width: 1024px) {
            .tv-player-box {
                flex: 1;
                aspect-ratio: auto;
                min-height: 0;
            }
        }
        .tv-video {
            width: 100%;
            height: 100%;
            background: #000000;
            object-fit: contain;
            display: block;
        }
        /* Fullscreen Overlay Notice Ticker & Exit Button */
        .tv-fs-ticker {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 20;
            height: 32px;
            background: rgba(11, 18, 32, 0.88);
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
            align-items: center;
            overflow: hidden;
            pointer-events: auto;
        }
        .tv-fs-exit {
            display: none;
            position: absolute;
            top: 40px;
            right: 12px;
            z-index: 22;
            height: 32px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(15, 23, 42, 0.82);
            color: #ffffff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            align-items: center;
            gap: 5px;
        }
        .tv-fs-exit:hover {
            background: var(--tv-accent);
            border-color: var(--tv-accent);
            color: #0f172a;
        }
        #tv-player-box:fullscreen .tv-fs-ticker,
        #tv-player-box:-webkit-full-screen .tv-fs-ticker {
            display: flex;
        }
        #tv-player-box:fullscreen .tv-fs-exit,
        #tv-player-box:-webkit-full-screen .tv-fs-exit {
            display: inline-flex;
        }
        #tv-player-box:fullscreen .tv-osd,
        #tv-player-box:-webkit-full-screen .tv-osd {
            top: 44px;
        }

        .tv-osd {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 15;
            padding: 6px 14px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid var(--tv-accent);
            color: var(--tv-accent);
            font-family: ui-monospace, SFMono-Regular, monospace;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 2px;
            pointer-events: none;
        }
        .tv-osd.hidden { display: none; }
        .tv-overlay {
            position: absolute;
            inset: 0;
            z-index: 10;
            background: rgba(7, 11, 20, 0.92);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 20px;
            gap: 10px;
        }
        .tv-overlay.hidden { display: none; }
        .tv-overlay-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--tv-accent);
            margin: 0;
        }
        .tv-overlay-text {
            font-size: 13px;
            color: #cbd5e1;
            max-width: 460px;
            margin: 0;
            line-height: 1.55;
        }
        .tv-overlay-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 6px;
            justify-content: center;
        }
        .tv-btn-amber {
            background: var(--tv-accent);
            color: #0f172a;
            border: 0;
            border-radius: 8px;
            padding: 8px 15px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }
        .tv-btn-ghost {
            background: #1e293b;
            color: #e2e8f0;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 8px 14px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        /* Now Playing Bar */
        .tv-now-bar {
            background: var(--tv-panel);
            border-top: 1px solid var(--tv-border);
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .tv-now-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .tv-now-num {
            min-width: 34px;
            height: 30px;
            padding: 0 7px;
            border-radius: 7px;
            background: var(--tv-accent);
            color: #0f172a;
            font-family: ui-monospace, monospace;
            font-size: 13px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .tv-now-logo {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            background: #ffffff;
            object-fit: contain;
            padding: 2px;
            flex-shrink: 0;
        }
        .tv-now-name {
            font-size: 15px;
            font-weight: 800;
            margin: 0;
            line-height: 1.2;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 240px;
        }
        @media (min-width: 640px) {
            .tv-now-name { max-width: 420px; }
        }
        .tv-now-meta {
            font-size: 11.5px;
            color: var(--tv-muted);
            margin: 1px 0 0 0;
        }
        .tv-ctrl-row {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .tv-ctrl-btn {
            height: 32px;
            padding: 0 11px;
            border-radius: 7px;
            border: 1px solid var(--tv-border);
            background: var(--tv-panel-2);
            color: #f8fafc;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        .tv-ctrl-btn:hover { border-color: var(--tv-accent); }
        .tv-remote-hint {
            display: none;
            font-size: 11px;
            color: #64748b;
            padding: 0 14px 8px 14px;
            background: var(--tv-panel);
        }
        @media (min-width: 1024px) {
            .tv-remote-hint { display: block; }
        }

        /* Sidebar / Channel Drawer */
        .tv-sidebar {
            background: var(--tv-panel);
            border-left: 1px solid var(--tv-border);
            display: flex;
            flex-direction: column;
            min-height: 0;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }
        .tv-cats-wrap {
            position: relative;
            display: flex;
            align-items: center;
            border-bottom: 1px solid var(--tv-border);
            background: var(--tv-panel);
            padding: 6px 6px;
            gap: 4px;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }
        .tv-cats-nav {
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            border: 1px solid var(--tv-border);
            background: var(--tv-panel-2);
            color: #e2e8f0;
            font-size: 15px;
            font-weight: 800;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }
        .tv-cats-nav:hover {
            background: var(--tv-accent);
            border-color: var(--tv-accent);
            color: #0f172a;
        }
        .tv-cats-nav.is-hidden {
            opacity: 0.25;
            pointer-events: none;
        }
        .tv-cats {
            flex: 1;
            min-width: 0;
            padding: 2px 4px;
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            gap: 6px;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
            cursor: grab;
        }
        .tv-cats:active { cursor: grabbing; }
        .tv-cats::-webkit-scrollbar { height: 4px; }
        .tv-cats::-webkit-scrollbar-track { background: transparent; }
        .tv-cats::-webkit-scrollbar-thumb { background: #334155; border-radius: 9999px; }
        .tv-cats::-webkit-scrollbar-thumb:hover { background: var(--tv-accent); }
        .tv-pill {
            border: 1px solid var(--tv-border);
            background: var(--tv-bg);
            color: #cbd5e1;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 9999px;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }
        .tv-pill:hover {
            border-color: rgba(253, 188, 31, 0.7);
            color: #ffffff;
        }
        .tv-pill.active {
            background: var(--tv-accent);
            border-color: var(--tv-accent);
            color: #0f172a;
        }
        .tv-list-wrap {
            flex: 1;
            min-width: 0;
            width: 100%;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 10px;
        }
        .tv-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
        }
        .tv-grid > * {
            min-width: 0;
        }
        @media (min-width: 640px) and (max-width: 1023px) {
            .tv-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .tv-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .tv-ch-card {
            position: relative;
            background: var(--tv-panel-2);
            border: 1px solid var(--tv-border);
            border-radius: 10px;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            cursor: pointer;
            transition: transform 0.14s ease, border-color 0.14s ease, background-color 0.14s ease;
        }
        .tv-ch-card:hover {
            border-color: rgba(253, 188, 31, 0.7);
            transform: translateY(-2px);
        }
        .tv-ch-card.active {
            background: rgba(253, 188, 31, 0.14);
            border: 2px solid var(--tv-accent);
        }
        .tv-ch-num {
            position: absolute;
            top: 5px;
            left: 6px;
            font-family: ui-monospace, monospace;
            font-size: 10px;
            font-weight: 800;
            color: var(--tv-muted);
        }
        .tv-ch-card.active .tv-ch-num { color: var(--tv-accent); }
        .tv-ch-logo {
            width: 56px;
            height: 40px;
            object-fit: contain;
            background: #ffffff;
            border-radius: 6px;
            padding: 3px;
            margin: 6px 0 6px 0;
        }
        .tv-ch-name {
            font-size: 12px;
            font-weight: 700;
            color: #f1f5f9;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }
        .tv-empty {
            text-align: center;
            padding: 36px 16px;
            color: var(--tv-muted);
            font-size: 14px;
        }
        @media (max-width: 639px) {
            .tv-top-right { width: 100%; justify-content: space-between; }
            .tv-search { max-width: none; flex: 1; }
        }
    </style>
</head>
@php
    $hasTvNotice = !empty($portal?->notice_enabled) && trim((string) ($portal?->notice_text ?? '')) !== '';
@endphp
<body class="{{ $hasTvNotice ? 'tv-has-ticker' : '' }}">
    {{-- Top Control Bar --}}
    <header class="tv-topbar">
        <a href="{{ $homeUrl ?? url('/') }}" class="tv-brand-wrap" tabindex="0">
            <img src="{{ $logoUrl ?? asset('images/tenant-portal/bnlogo.png') }}" alt="{{ $displayBrandBn ?? $brandName }}" class="tv-brand-logo">
            <span class="tv-live-pill"><span class="tv-live-dot"></span> LIVE TV</span>
        </a>

        {{-- Separate Server Switcher --}}
        <div class="tv-server-tabs" id="tv-server-tabs" role="tablist" aria-label="TV Servers">
            @foreach($servers as $idx => $srv)
                <button type="button"
                        class="tv-srv-btn {{ $idx === 0 ? 'active' : '' }}"
                        data-server-idx="{{ $idx }}"
                        tabindex="0">
                    {{ $srv['label'] }} ({{ $srv['total'] }})
                </button>
            @endforeach
        </div>

        <div class="tv-top-right">
            <input type="text" id="tv-search-input" class="tv-search" placeholder="{{ __('চ্যানেল খুঁজুন...') }}" aria-label="{{ __('চ্যানেল খুঁজুন') }}" tabindex="0">
            <button type="button" id="tv-fs-btn" class="tv-top-btn" tabindex="0" title="Fullscreen (F)">⛶ {{ __('ফুলস্ক্রিন') }}</button>
            <a href="{{ route('tenant.portal.services') }}" class="tv-top-btn" tabindex="0">← {{ __('পোর্টাল') }}</a>
        </div>
    </header>

    @if($hasTvNotice)
        <div class="tv-ticker" role="status" aria-live="polite">
            <span class="tv-ticker-badge">
                <span class="tv-live-dot" style="background: #ffffff;"></span>
                {{ __('নোটিশ') }}
            </span>
            <div class="tv-ticker-track-wrap">
                <div class="tv-ticker-track">
                    <span>{{ $portal->notice_text }}</span>
                </div>
            </div>
        </div>
    @endif

    <main class="tv-layout">
        {{-- Left: Player Stage --}}
        <section class="tv-stage">
            <div class="tv-player-box" id="tv-player-box">
                @if($hasTvNotice)
                    <div class="tv-fs-ticker" role="status" aria-live="polite">
                        <span class="tv-ticker-badge">
                            <span class="tv-live-dot" style="background: #ffffff;"></span>
                            {{ __('নোটিশ') }}
                        </span>
                        <div class="tv-ticker-track-wrap">
                            <div class="tv-ticker-track">
                                <span>{{ $portal->notice_text }}</span>
                            </div>
                        </div>
                    </div>
                @endif
                <button type="button" id="tv-fs-exit-btn" class="tv-fs-exit" tabindex="0">✕ {{ __('হাফ স্ক্রিন') }}</button>
                <video id="tv-video" class="tv-video" controls controlsList="nofullscreen" playsinline autoplay></video>
                <div id="tv-osd" class="tv-osd hidden"></div>
                <div id="tv-overlay" class="tv-overlay hidden">
                    <h2 id="tv-overlay-title" class="tv-overlay-title">{{ __('সরাসরি BDIX স্ট্রিম') }}</h2>
                    <p id="tv-overlay-text" class="tv-overlay-text"></p>
                    <div class="tv-overlay-actions">
                        <a id="tv-overlay-open" href="#" target="_blank" rel="noopener noreferrer" class="tv-btn-amber" tabindex="0">▶ {{ __('সরাসরি সার্ভারে দেখুন') }} ↗</a>
                        <a id="tv-overlay-m3u" href="#" target="_blank" rel="noopener noreferrer" class="tv-btn-ghost" tabindex="0">M3U8 {{ __('লিংক') }} ↗</a>
                    </div>
                </div>
            </div>

            <div class="tv-now-bar">
                <div class="tv-now-left">
                    <span id="tv-now-num" class="tv-now-num">01</span>
                    <img id="tv-now-logo" src="" alt="" class="tv-now-logo" style="display: none;">
                    <div style="min-width: 0;">
                        <p id="tv-now-name" class="tv-now-name">—</p>
                        <p id="tv-now-meta" class="tv-now-meta">BDIX Direct</p>
                    </div>
                </div>
                <div class="tv-ctrl-row">
                    <button type="button" id="tv-prev-btn" class="tv-ctrl-btn" tabindex="0">⏮ {{ __('আগের') }}</button>
                    <button type="button" id="tv-next-btn" class="tv-ctrl-btn" tabindex="0">{{ __('পরের') }} ⏭</button>
                    <a id="tv-direct-btn" href="#" target="_blank" rel="noopener noreferrer" class="tv-ctrl-btn" tabindex="0">BDIX ↗</a>
                </div>
            </div>
            <div class="tv-remote-hint">
                {{ __('টিভি রিমোট / কীবোর্ড শর্টকাট: ↑↓←→ চ্যানেল বাছাই • Enter প্লে • PageUp/Down আগের/পরের চ্যানেল • 0-9 নম্বর দিয়ে সরাসরি চ্যানেল • F ফুলস্ক্রিন') }}
            </div>
        </section>

        {{-- Right: Independent Server Channel Sidebar --}}
        <aside class="tv-sidebar">
            <div class="tv-cats-wrap">
                <button type="button" id="tv-cats-prev" class="tv-cats-nav" aria-label="Scroll categories left">‹</button>
                <div class="tv-cats" id="tv-cats"></div>
                <button type="button" id="tv-cats-next" class="tv-cats-nav" aria-label="Scroll categories right">›</button>
            </div>
            <div class="tv-list-wrap" id="tv-list-wrap">
                <div class="tv-grid" id="tv-grid"></div>
                <div id="tv-empty" class="tv-empty" style="display: none;">{{ __('কোনো চ্যানেল পাওয়া যায়নি।') }}</div>
            </div>
        </aside>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
    <script>
    (function () {
        const SERVERS = @json($servers);
        const TV_BLOCKED_MESSAGE = @json($tvBlockedMessage ?? 'এই লাইভ টিভি সেবা শুধুমাত্র আমাদের নেটওয়ার্কের গ্রাহকদের জন্য।');
        if (!Array.isArray(SERVERS) || !SERVERS.length) return;

        const video = document.getElementById('tv-video');
        const playerBox = document.getElementById('tv-player-box');
        const overlay = document.getElementById('tv-overlay');
        const overlayTitle = document.getElementById('tv-overlay-title');
        const overlayText = document.getElementById('tv-overlay-text');
        const overlayOpen = document.getElementById('tv-overlay-open');
        const overlayM3u = document.getElementById('tv-overlay-m3u');
        const osd = document.getElementById('tv-osd');

        const nowNum = document.getElementById('tv-now-num');
        const nowLogo = document.getElementById('tv-now-logo');
        const nowName = document.getElementById('tv-now-name');
        const nowMeta = document.getElementById('tv-now-meta');
        const directBtn = document.getElementById('tv-direct-btn');

        const catsWrap = document.getElementById('tv-cats');
        const catsPrev = document.getElementById('tv-cats-prev');
        const catsNext = document.getElementById('tv-cats-next');
        const grid = document.getElementById('tv-grid');

        function updateCatArrows() {
            if (!catsWrap || !catsPrev || !catsNext) return;
            const maxScroll = Math.max(0, catsWrap.scrollWidth - catsWrap.clientWidth);
            catsPrev.classList.toggle('is-hidden', catsWrap.scrollLeft <= 2);
            catsNext.classList.toggle('is-hidden', catsWrap.scrollLeft >= maxScroll - 2);
        }

        if (catsPrev && catsNext && catsWrap) {
            catsPrev.addEventListener('click', function () {
                catsWrap.scrollBy({ left: -160, behavior: 'smooth' });
            });
            catsNext.addEventListener('click', function () {
                catsWrap.scrollBy({ left: 160, behavior: 'smooth' });
            });
            catsWrap.addEventListener('scroll', updateCatArrows);
            catsWrap.addEventListener('wheel', function (e) {
                if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    e.preventDefault();
                    catsWrap.scrollLeft += e.deltaY;
                }
            }, { passive: false });
            let isDown = false, startX = 0, scrollStart = 0;
            catsWrap.addEventListener('mousedown', function (e) {
                isDown = true;
                startX = e.pageX - catsWrap.offsetLeft;
                scrollStart = catsWrap.scrollLeft;
            });
            window.addEventListener('mouseup', function () { isDown = false; });
            catsWrap.addEventListener('mousemove', function (e) {
                if (!isDown) return;
                e.preventDefault();
                catsWrap.scrollLeft = scrollStart - ((e.pageX - catsWrap.offsetLeft) - startX);
            });
            window.addEventListener('resize', updateCatArrows);
        }
        const emptyEl = document.getElementById('tv-empty');
        const searchInput = document.getElementById('tv-search-input');
        const srvButtons = Array.from(document.querySelectorAll('#tv-server-tabs .tv-srv-btn'));
        const prevBtn = document.getElementById('tv-prev-btn');
        const nextBtn = document.getElementById('tv-next-btn');
        const fsBtn = document.getElementById('tv-fs-btn');
        const fsExitBtn = document.getElementById('tv-fs-exit-btn');

        let hls = null;
        let activeServerIdx = 0;
        let activeCat = 'all';
        let activeChannelIndex = 0;
        let visibleChannels = [];
        let numBuffer = '';
        let numTimer = null;

        const LS_KEY = 'tithi_bdix_tv_last_v2';

        function pad(n) { return String(n).padStart(2, '0'); }

        function destroyHls() {
            if (hls) { hls.destroy(); hls = null; }
        }

        function showOverlay(title, text, url, serverHome) {
            overlay.classList.remove('hidden');
            overlayTitle.textContent = title;
            overlayText.textContent = text;
            overlayOpen.href = serverHome || url || '#';
            overlayM3u.href = url || '#';
        }

        function playStream(url, serverHome) {
            destroyHls();
            if (!url) return;

            if (window.location.protocol === 'https:' && url.toLowerCase().startsWith('http://')) {
                showOverlay(
                    'সরাসরি BDIX স্ট্রিম',
                    'HTTPS পেজে সরাসরি HTTP স্ট্রিম ব্রাউজার ব্লক করতে পারে। সরাসরি HTTP সাবডোমেইনে বা BDIX সার্ভারে ওপেন করুন।',
                    url,
                    serverHome
                );
                return;
            }

            overlay.classList.add('hidden');

            if (window.Hls && window.Hls.isSupported()) {
                hls = new window.Hls({ lowLatencyMode: true });
                hls.loadSource(url);
                hls.attachMedia(video);
                hls.on(window.Hls.Events.MANIFEST_PARSED, function () {
                    video.play().catch(function () {});
                });
                hls.on(window.Hls.Events.ERROR, function (_, data) {
                    if (data && data.fatal) {
                        const statusCode = data.response && data.response.code ? Number(data.response.code) : 0;
                        if (statusCode === 403) {
                            overlay.classList.remove('hidden');
                            overlayTitle.textContent = 'নেটওয়ার্ক সীমাবদ্ধ';
                            overlayText.textContent = TV_BLOCKED_MESSAGE;
                            overlayOpen.style.display = 'none';
                            overlayM3u.style.display = 'none';
                            return;
                        }
                        overlayOpen.style.display = '';
                        overlayM3u.style.display = '';
                        const detail = data.details ? ' (' + data.details + ')' : '';
                        showOverlay(
                            'স্ট্রিমে সংযোগ হয়নি',
                            'BDIX স্ট্রিমটি লোড করা যায়নি' + detail + '। নিচের বাটনে ক্লিক করে সরাসরি সার্ভারে দেখুন।',
                            url,
                            serverHome
                        );
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = url;
                video.play().catch(function () {});
            } else {
                showOverlay(
                    'HLS সমর্থিত নয়',
                    'এই ব্রাউজারে HLS প্লেব্যাক সমর্থিত নয়। সরাসরি সার্ভারে দেখুন।',
                    url,
                    serverHome
                );
            }
        }

        function saveState(serverKey, channelId) {
            try { localStorage.setItem(LS_KEY, JSON.stringify({ s: serverKey, c: channelId })); } catch (e) {}
        }

        function selectChannel(ch, skipScroll) {
            if (!ch) return;
            const srv = SERVERS[activeServerIdx];
            activeChannelIndex = srv.channels.findIndex(function (item) { return item.id === ch.id && item.num === ch.num; });

            nowNum.textContent = pad(ch.num);
            nowName.textContent = ch.name;
            nowMeta.textContent = ch.category + ' • ' + ch.server_label + ' (BDIX)';
            directBtn.href = ch.server_home || '#';
            if (ch.logo) {
                nowLogo.src = ch.logo;
                nowLogo.style.display = 'block';
            } else {
                nowLogo.style.display = 'none';
            }

            grid.querySelectorAll('.tv-ch-card').forEach(function (card) {
                const isActive = Number(card.dataset.num) === ch.num;
                card.classList.toggle('active', isActive);
                if (isActive && !skipScroll) {
                    card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            });

            saveState(srv.key, ch.id);
            playStream(ch.url, ch.server_home);
        }

        function renderCategories() {
            const srv = SERVERS[activeServerIdx];
            catsWrap.innerHTML = '';

            const allBtn = document.createElement('button');
            allBtn.type = 'button';
            allBtn.className = 'tv-pill' + (activeCat === 'all' ? ' active' : '');
            allBtn.tabIndex = 0;
            allBtn.textContent = 'সবগুলো (' + srv.total + ')';
            allBtn.addEventListener('click', function () {
                activeCat = 'all';
                renderCategories();
                renderChannels();
            });
            catsWrap.appendChild(allBtn);

            Object.entries(srv.categories || {}).forEach(function (entry) {
                const cat = entry[0];
                const cnt = entry[1];
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tv-pill' + (activeCat === cat ? ' active' : '');
                btn.tabIndex = 0;
                btn.textContent = cat + ' (' + cnt + ')';
                btn.addEventListener('click', function () {
                    activeCat = cat;
                    renderCategories();
                    renderChannels();
                });
                catsWrap.appendChild(btn);
            });
            setTimeout(updateCatArrows, 40);
        }

        function renderChannels() {
            const srv = SERVERS[activeServerIdx];
            const q = (searchInput.value || '').trim().toLowerCase();
            visibleChannels = (srv.channels || []).filter(function (ch) {
                const matchCat = activeCat === 'all' || ch.category === activeCat;
                const matchQ = !q || ch.name.toLowerCase().includes(q) || String(ch.num).includes(q);
                return matchCat && matchQ;
            });

            grid.innerHTML = '';
            if (!visibleChannels.length) {
                emptyEl.style.display = 'block';
                return;
            }
            emptyEl.style.display = 'none';

            visibleChannels.forEach(function (ch) {
                const card = document.createElement('div');
                card.className = 'tv-ch-card';
                card.tabIndex = 0;
                card.dataset.num = String(ch.num);
                card.setAttribute('role', 'button');
                card.setAttribute('aria-label', ch.num + ' ' + ch.name);

                const cur = srv.channels[activeChannelIndex];
                if (cur && cur.num === ch.num) card.classList.add('active');

                const numSpan = document.createElement('span');
                numSpan.className = 'tv-ch-num';
                numSpan.textContent = pad(ch.num);
                card.appendChild(numSpan);

                if (ch.logo) {
                    const img = document.createElement('img');
                    img.className = 'tv-ch-logo';
                    img.src = ch.logo;
                    img.alt = ch.name;
                    img.loading = 'lazy';
                    img.onerror = function () { img.style.display = 'none'; };
                    card.appendChild(img);
                }

                const nameDiv = document.createElement('div');
                nameDiv.className = 'tv-ch-name';
                nameDiv.textContent = ch.name;
                card.appendChild(nameDiv);

                card.addEventListener('click', function () {
                    selectChannel(ch, false);
                });
                card.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        selectChannel(ch, false);
                    }
                });

                grid.appendChild(card);
            });
        }

        function switchServer(idx, preferredChannelId) {
            if (!SERVERS[idx]) return;
            activeServerIdx = idx;
            activeCat = 'all';
            searchInput.value = '';
            srvButtons.forEach(function (b, i) { b.classList.toggle('active', i === idx); });

            renderCategories();
            renderChannels();

            const list = SERVERS[idx].channels || [];
            if (!list.length) {
                nowNum.textContent = '--';
                nowName.textContent = SERVERS[idx].label + ' (খালি)';
                nowMeta.textContent = 'কোনো চ্যানেল পাওয়া যায়নি';
                destroyHls();
                showOverlay('চ্যানেল পাওয়া যায়নি', SERVERS[idx].label + '-এ এই মুহূর্তে কোনো চ্যানেল পাওয়া যায়নি।', '', SERVERS[idx].base);
                return;
            }

            let target = list[0];
            if (preferredChannelId) {
                const found = list.find(function (c) { return c.id === preferredChannelId; });
                if (found) target = found;
            }
            selectChannel(target, true);
        }

        function stepChannel(delta) {
            const list = SERVERS[activeServerIdx].channels || [];
            if (!list.length) return;
            const nextIdx = (activeChannelIndex + delta + list.length) % list.length;
            selectChannel(list[nextIdx], false);
        }

        function toggleFullscreen() {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            if (!fsEl) {
                const req = playerBox.requestFullscreen || playerBox.webkitRequestFullscreen;
                if (req) {
                    req.call(playerBox);
                } else if (video.webkitEnterFullscreen) {
                    video.webkitEnterFullscreen();
                }
            } else {
                const exit = document.exitFullscreen || document.webkitExitFullscreen;
                if (exit) exit.call(document);
            }
        }

        function syncFsLabel() {
            const isFs = !!(document.fullscreenElement || document.webkitFullscreenElement);
            if (fsBtn) fsBtn.textContent = isFs ? '✕ হাফ স্ক্রিন' : '⛶ ফুলস্ক্রিন';
        }
        document.addEventListener('fullscreenchange', syncFsLabel);
        document.addEventListener('webkitfullscreenchange', syncFsLabel);
        if (fsExitBtn) fsExitBtn.addEventListener('click', toggleFullscreen);

        srvButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchServer(Number(btn.dataset.serverIdx), null);
            });
        });

        searchInput.addEventListener('input', renderChannels);
        prevBtn.addEventListener('click', function () { stepChannel(-1); });
        nextBtn.addEventListener('click', function () { stepChannel(1); });
        fsBtn.addEventListener('click', toggleFullscreen);
        video.addEventListener('dblclick', toggleFullscreen);

        // Android TV / Smart TV Remote (D-Pad + Channel + Number Keys)
        document.addEventListener('keydown', function (e) {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea') return;

            if (e.key === 'PageUp' || e.key === 'ChannelUp') {
                e.preventDefault();
                stepChannel(1);
                return;
            }
            if (e.key === 'PageDown' || e.key === 'ChannelDown') {
                e.preventDefault();
                stepChannel(-1);
                return;
            }
            if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                toggleFullscreen();
                return;
            }
            if (/^[0-9]$/.test(e.key)) {
                numBuffer += e.key;
                if (numBuffer.length > 3) numBuffer = numBuffer.slice(-3);
                osd.textContent = numBuffer;
                osd.classList.remove('hidden');
                clearTimeout(numTimer);
                numTimer = setTimeout(function () {
                    const targetNum = parseInt(numBuffer, 10);
                    numBuffer = '';
                    osd.classList.add('hidden');
                    const found = (SERVERS[activeServerIdx].channels || []).find(function (c) { return c.num === targetNum; });
                    if (found) selectChannel(found, false);
                }, 900);
                return;
            }

            // D-Pad Arrow navigation across channel cards
            if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(e.key)) {
                const cards = Array.from(grid.querySelectorAll('.tv-ch-card'));
                if (!cards.length) return;
                const focusedIdx = cards.indexOf(document.activeElement);
                if (focusedIdx === -1) return;

                e.preventDefault();
                const cols = window.innerWidth >= 640 && window.innerWidth < 1024 ? 4 : 2;
                let next = focusedIdx;
                if (e.key === 'ArrowRight') next = Math.min(cards.length - 1, focusedIdx + 1);
                if (e.key === 'ArrowLeft') next = Math.max(0, focusedIdx - 1);
                if (e.key === 'ArrowDown') next = Math.min(cards.length - 1, focusedIdx + cols);
                if (e.key === 'ArrowUp') next = Math.max(0, focusedIdx - cols);
                cards[next].focus();
            }
        });

        // Restore last watched server & channel from localStorage
        let initServer = 0;
        let initChannelId = null;
        try {
            const saved = JSON.parse(localStorage.getItem(LS_KEY) || 'null');
            if (saved && saved.s) {
                const sIdx = SERVERS.findIndex(function (s) { return s.key === saved.s; });
                if (sIdx !== -1) {
                    initServer = sIdx;
                    initChannelId = saved.c || null;
                }
            }
        } catch (e) {}

        switchServer(initServer, initChannelId);
    })();
    </script>
</body>
</html>
