@extends('customer-portal.layouts.app')

@section('title', __('রাউটার লগইন'))

@push('styles')
<style>
    .cpr-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 15px;
    }
    .cpr-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cpr-status-box {
        border-radius: 14px;
        border: 1px solid #bae6fd;
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        padding: 14px;
    }
    .cpr-actions {
        margin-top: 12px;
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 8px;
    }
    .cpr-btn-outline {
        height: 40px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .cpr-btn-primary {
        height: 40px;
        padding: 0 16px;
        border-radius: 10px;
        border: 0;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 13px;
        font-weight: 800;
        font-family: inherit;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        box-shadow: 0 6px 14px -5px rgba(2, 132, 199, 0.5);
    }
    .cpr-btn-primary:active,
    .cpr-btn-outline:active,
    .cpr-gw-tile:active {
        transform: scale(0.97);
    }
    .cpr-manual-form {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 8px;
    }
    .cpr-input {
        height: 42px;
        padding: 0 12px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 14px;
        font-family: 'Inter', monospace;
        outline: none;
        width: 100%;
    }
    .cpr-input:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
    }
    .cpr-gw-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .cpr-gw-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        padding: 10px 8px;
        border-radius: 11px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #0f172a;
        text-decoration: none;
        text-align: center;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .cpr-gw-brand {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .cpr-gw-ip {
        font-size: 12.5px;
        font-weight: 800;
        font-family: 'Inter', monospace;
        color: #0b2c52;
        line-height: 1.2;
    }
    .cpr-gw-tile:hover {
        border-color: #7dd3fc;
        background: #f0f9ff;
        color: #0369a1;
    }
    .cpr-notes-list {
        margin: 0;
        padding-left: 18px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 12px;
        color: #475569;
        line-height: 1.5;
    }
    @media (min-width: 520px) {
        .cpr-gw-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    @media (max-width: 640px) {
        .cpr-input {
            font-size: 16px;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('রাউটার লগইন') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('ঘরের Wi-Fi রাউটারের অ্যাডমিন প্যানেলে সহজে প্রবেশ করুন') }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-wifi" style="font-size: 20px;"></i>
    </div>
</div>
@endsection

@section('content')
<section class="cpr-wrap">
    {{-- 1. Auto-Detected Gateway Card --}}
    <div class="cpr-card">
        <div class="cpr-head">
            <h3 style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 7px;">
                <i class="fas fa-satellite-dish" style="color: #0284c7;"></i>
                <span>{{ __('শনাক্তকৃত রাউটার গেটওয়ে') }}</span>
            </h3>
            <a href="{{ route('customer.portal.dashboard') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">← {{ __('হোম') }}</a>
        </div>

        <div id="gateway-status-box" class="cpr-status-box">
            <p style="margin: 0; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #0369a1;">{{ __('রাউটার অ্যাডমিন ঠিকানা') }}</p>
            <div id="detected-gateway-label" style="margin-top: 3px; font-size: 20px; font-weight: 800; font-family: 'Inter', monospace; color: #0b2c52;">
                {{ __('নেটওয়ার্ক স্ক্যান হচ্ছে...') }}
            </div>
            <p id="detected-gateway-hint" style="margin: 3px 0 0 0; font-size: 11.5px; color: #334155; line-height: 1.4;">
                {{ __('সাধারণ রাউটার গেটওয়ে (192.168.0.1, 192.168.1.1 ইত্যাদি) যাচাই করা হচ্ছে।') }}
            </p>

            <div class="cpr-actions">
                <button type="button" id="rescan-gateway-btn" class="cpr-btn-outline">
                    <i class="fas fa-rotate"></i>
                    <span>{{ __('পুনরায় স্ক্যান') }}</span>
                </button>
                <a id="open-router-btn" href="http://192.168.0.1" target="_blank" rel="noopener noreferrer" class="cpr-btn-primary">
                    <span>{{ __('রাউটার ওপেন করুন') }}</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                </a>
            </div>
        </div>

        {{-- Manual Gateway Input --}}
        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f1f5f9;">
            <label for="manual-gateway-input" style="display: block; font-size: 12px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                {{ __('কাস্টম রাউটার IP লিখুন') }}
            </label>
            <form id="manual-gateway-form" class="cpr-manual-form" novalidate>
                <input type="text" id="manual-gateway-input" placeholder="192.168.0.1" class="cpr-input">
                <button type="submit" class="cpr-btn-primary" style="background: #0b2c52; box-shadow: none; height: 42px;">
                    {{ __('ওপেন') }}
                </button>
            </form>
        </div>
    </div>

    {{-- 2. Quick Gateway Shortcuts --}}
    <div class="cpr-card">
        <div class="cpr-head" style="margin-bottom: 10px;">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 7px;">
                <i class="fas fa-bolt" style="color: #0284c7;"></i>
                <span>{{ __('জনপ্রিয় রাউটার শর্টকাট') }}</span>
            </h3>
        </div>
        <div class="cpr-gw-grid">
            @foreach ([
                ['192.168.0.1', 'TP-Link / Tenda / D-Link'],
                ['192.168.1.1', 'Netis / Linksys / ONU'],
                ['192.168.31.1', 'Xiaomi / Mi Router'],
                ['192.168.10.1', 'TOTOLINK / Cudy'],
                ['192.168.2.1', 'Belkin / Edimax'],
                ['192.168.50.1', 'ASUS Router'],
                ['192.168.100.1', 'Huawei ONU'],
                ['10.0.0.1', __('অন্যান্য রাউটার')],
            ] as [$gw, $gwBrand])
                <a href="http://{{ $gw }}" target="_blank" rel="noopener noreferrer" class="cpr-gw-tile">
                    <span class="cpr-gw-brand">{{ $gwBrand }}</span>
                    <span class="cpr-gw-ip">{{ $gw }}</span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- 3. Important Notes --}}
    <div class="cpr-card" style="background: #f8fafc;">
        <div class="cpr-head" style="margin-bottom: 8px; border-bottom-color: #e2e8f0;">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 7px;">
                <i class="fas fa-circle-info" style="color: #0284c7;"></i>
                <span>{{ __('গুরুত্বপূর্ণ নির্দেশনা') }}</span>
            </h3>
        </div>
        <ul class="cpr-notes-list">
            <li>{{ __('রাউটার অ্যাডমিন পেজে ঢুকতে অবশ্যই আপনার বাসার Wi-Fi নেটওয়ার্কে যুক্ত থাকতে হবে (মোবাইল ডেটায় কাজ করবে না)।') }}</li>
            <li>{{ __('রাউটার পেজটি লোকাল HTTP লিংকে নতুন ট্যাবে ওপেন হবে।') }}</li>
            <li>{{ __('রাউটারের ইউজারনেম বা পাসওয়ার্ড ভুলে গেলে রাউটারের পেছনের স্টিকার দেখুন অথবা সাপোর্টে যোগাযোগ করুন।') }}</li>
        </ul>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const candidates = ['192.168.0.1', '192.168.1.1', '192.168.31.1', '192.168.10.1', '192.168.2.1', '192.168.50.1', '192.168.100.1', '10.0.0.1'];
    const labelEl = document.getElementById('detected-gateway-label');
    const hintEl = document.getElementById('detected-gateway-hint');
    const openBtn = document.getElementById('open-router-btn');
    const rescanBtn = document.getElementById('rescan-gateway-btn');
    const manualForm = document.getElementById('manual-gateway-form');
    const manualInput = document.getElementById('manual-gateway-input');
    const storageKey = 'portal_saved_router_gateway';

    function sanitizeGateway(raw) {
        const cleaned = String(raw || '').trim().replace(/^https?:\/\//i, '').replace(/\/+$/, '');
        if (!/^[a-zA-Z0-9.\-:]+$/.test(cleaned)) {
            return '';
        }
        return cleaned;
    }

    function setGateway(gw, sourceText) {
        const clean = sanitizeGateway(gw) || '192.168.0.1';
        labelEl.textContent = clean;
        hintEl.textContent = sourceText;
        openBtn.href = 'http://' + clean;
        manualInput.value = clean;
    }

    function probeGateway(ip) {
        return new Promise((resolve) => {
            const controller = new AbortController();
            const timer = setTimeout(() => {
                controller.abort();
                resolve(null);
            }, 1200);

            fetch('http://' + ip + '/', { mode: 'no-cors', cache: 'no-store', signal: controller.signal })
                .then(() => {
                    clearTimeout(timer);
                    resolve(ip);
                })
                .catch(() => {
                    clearTimeout(timer);
                    resolve(null);
                });
        });
    }

    async function scanGateways() {
        labelEl.textContent = @json(__('নেটওয়ার্ক স্ক্যান হচ্ছে...'));
        hintEl.textContent = @json(__('সাধারণ রাউটার গেটওয়ে (192.168.0.1, 192.168.1.1 ইত্যাদি) যাচাই করা হচ্ছে।'));

        const results = await Promise.all(candidates.map(probeGateway));
        const found = results.find(Boolean);

        if (found) {
            localStorage.setItem(storageKey, found);
            setGateway(found, @json(__('আপনার বর্তমান Wi-Fi নেটওয়ার্কে এই গেটওয়েটি পাওয়া গেছে।')));
            return;
        }

        const saved = localStorage.getItem(storageKey);
        if (saved && sanitizeGateway(saved)) {
            setGateway(saved, @json(__('সর্বশেষ সংরক্ষিত গেটওয়ে দেখানো হচ্ছে। আপনি বাসার Wi-Fi-তে যুক্ত আছেন কিনা নিশ্চিত করুন।')));
            return;
        }

        setGateway('192.168.0.1', @json(__('অটো-শনাক্ত করা যায়নি। বাসার Wi-Fi-তে যুক্ত হয়ে নিচে থেকে গেটওয়ে IP দিন।')));
    }

    if (rescanBtn) rescanBtn.addEventListener('click', scanGateways);

    if (manualForm) {
        manualForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const clean = sanitizeGateway(manualInput.value);
            if (!clean) {
                manualInput.focus();
                return;
            }
            localStorage.setItem(storageKey, clean);
            setGateway(clean, @json(__('কাস্টম গেটওয়ে সংরক্ষিত হয়েছে।')));
            const targetUrl = 'http://' + clean;
            if (window.AppBridge && typeof window.AppBridge.openExternal === 'function') {
                window.AppBridge.openExternal(targetUrl);
            } else {
                window.open(targetUrl, '_blank', 'noopener,noreferrer');
            }
        });
    }

    document.querySelectorAll('#open-router-btn, .cpr-gw-tile').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (window.AppBridge && window.AppBridge.isNative()) {
                e.preventDefault();
                window.AppBridge.openExternal(link.href);
            }
        });
    });

    scanGateways();
});
</script>
@endpush
