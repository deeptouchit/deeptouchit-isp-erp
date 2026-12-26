{{-- Dynamic Speed Finder Section (#speed-matcher) --}}
@if(isset($packages) && $packages->isNotEmpty())
@php
    $currencyCode = config('app.currency', 'BDT');
    $sfPackages = $packages->sortBy(fn ($p) => (int) ($p->download_speed ?? 0))->values()->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->package_name ?: $p->name,
            'speed' => (int) ($p->download_speed ?? 0),
            'upload' => (int) ($p->upload_speed ?? 0),
            'facebook' => $p->facebook_speed ? (string) $p->facebook_speed : '',
            'youtube' => $p->youtube_speed ? (string) $p->youtube_speed : '',
            'bdix' => $p->bdix_speed ? (string) $p->bdix_speed : '',
            'price' => (float) $p->price,
            'formattedPrice' => number_format((float) $p->price, 2),
        ];
    });
@endphp
<section id="speed-matcher" class="sf-section">
    <div class="sf-header">
        <span class="sf-badge">{{ __('স্পিড ফাইন্ডার') }}</span>
        <h2 class="sf-title">{{ __('আপনার পারফেক্ট স্পিড খুঁজুন') }}</h2>
        <p class="sf-subtitle">{{ __('আপনার পরিবারের জন্য প্রস্তাবিত ইন্টারনেটের গতি দেখতে নিচে সংযুক্ত ডিভাইসের সংখ্যা এবং ব্যবহারের ধরন নির্বাচন করুন।') }}</p>
    </div>

    <div class="sf-card">
        {{-- Step 1: Devices --}}
        <div>
            <h3 class="sf-step-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('১. সংযুক্ত ডিভাইসসমূহ') }}</span>
            </h3>
            <div class="sf-devices-grid" id="sf-devices">
                <button type="button" class="sf-device-btn active" data-device="low">
                    <span class="sf-device-label">{{ __('১-৩টি ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('হালকা ব্যবহার') }}</span>
                </button>
                <button type="button" class="sf-device-btn" data-device="mid">
                    <span class="sf-device-label">{{ __('৪-৬টি ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('সাধারণ পরিবার') }}</span>
                </button>
                <button type="button" class="sf-device-btn" data-device="high">
                    <span class="sf-device-label">{{ __('৭+ ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('পাওয়ার ইউজার') }}</span>
                </button>
            </div>
        </div>

        {{-- Step 2 + Recommendation Card --}}
        <div class="sf-bottom-grid">
            <div>
                <h3 class="sf-step-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    <span>{{ __('২. মূল কার্যক্রম') }}</span>
                </h3>
                <div class="sf-activities-grid" id="sf-activities">
                    <button type="button" class="sf-activity-btn" data-activity="browsing">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </span>
                        <span>{{ __('ব্রাউজিং ও ইমেইল') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn" data-activity="hd">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
                        </span>
                        <span>{{ __('HD স্ট্রিমিং') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn" data-activity="4k">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                        </span>
                        <span>{{ __('4K স্ট্রিমিং') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn active" data-activity="gaming">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="4"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/></svg>
                        </span>
                        <span>{{ __('অনলাইন গেমিং') }}</span>
                    </button>
                </div>
            </div>

            {{-- Recommendation Card --}}
            <div class="sf-result-card">
                <span class="sf-match-badge">{{ __('পারফেক্ট ম্যাচ') }}</span>
                <div class="sf-result-head">
                    <div class="sf-ring-wrap">
                        <svg viewBox="0 0 48 48">
                            <circle cx="24" cy="24" r="18" fill="none" stroke="#e2e8f0" stroke-width="3.5"></circle>
                            <circle id="sf-ring-progress" class="sf-ring-progress" cx="24" cy="24" r="18" fill="none" stroke="#fdbc1f" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="113" stroke-dashoffset="84"></circle>
                        </svg>
                        <div class="sf-ring-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        </div>
                    </div>
                    <div>
                        <div class="sf-rec-label">{{ __('প্রস্তাবিত প্যাকেজ') }}</div>
                        <h4 id="sf-rec-speed" class="sf-rec-speed">- Mbps</h4>
                    </div>
                </div>

                <p id="sf-rec-desc" class="sf-rec-desc">-</p>

                <div class="sf-price-box">
                    <span class="sf-price-label">{{ __('সাবস্ক্রিপশন:') }}</span>
                    <span id="sf-rec-price" class="sf-price-val">{{ $currencyCode }} 0.00</span>
                    <span class="sf-price-unit">/{{ __('মাস') }}</span>
                </div>

                <ul id="sf-rec-bullets" class="sf-bullets"></ul>

                <a id="sf-rec-cta" href="{{ route('tenant.portal.new-connection') }}" class="sf-cta">
                    <span>{{ __('এই প্ল্যানটি বেছে নিন') }}</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>

    <div class="sf-disclaimer">
        {{ __('প্যাকেজের প্রস্তাবনা আপনার নির্বাচিত ডিভাইস সংখ্যা ও ব্যবহারের ধরনের ওপর ভিত্তি করে আমাদের সক্রিয় প্যাকেজগুলো থেকে স্বয়ংক্রিয়ভাবে দেখানো হচ্ছে।') }}
    </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sfPackages = @json($sfPackages);
    const sfDeviceBtns = document.querySelectorAll('#sf-devices .sf-device-btn');
    const sfActivityBtns = document.querySelectorAll('#sf-activities .sf-activity-btn');
    const sfSpeedEl = document.getElementById('sf-rec-speed');
    const sfDescEl = document.getElementById('sf-rec-desc');
    const sfPriceEl = document.getElementById('sf-rec-price');
    const sfBulletsEl = document.getElementById('sf-rec-bullets');
    const sfRingEl = document.getElementById('sf-ring-progress');
    const sfCtaEl = document.getElementById('sf-rec-cta');
    const sfBaseUrl = @json(route('tenant.portal.new-connection'));
    const sfCurrency = @json($currencyCode);

    if (!sfPackages.length || !sfSpeedEl || !sfPriceEl || !sfBulletsEl) return;

    let selectedDevice = 'low';
    let selectedActivity = 'gaming';

    const deviceScore = { low: 0, mid: 2, high: 4 };
    const activityScore = { browsing: 0, hd: 1, '4k': 2, gaming: 1 };

    function pickPackage() {
        const maxIdx = sfPackages.length - 1;
        const totalScore = (deviceScore[selectedDevice] || 0) + (activityScore[selectedActivity] || 0);
        const ratio = Math.min(1, totalScore / 6);
        const idx = Math.min(maxIdx, Math.round(ratio * maxIdx));
        return { pkg: sfPackages[idx], ratio: Math.max(0.25, (idx + 1) / sfPackages.length) };
    }

    function renderRecommendation() {
        const { pkg, ratio } = pickPackage();
        sfSpeedEl.textContent = (pkg.speed > 0 ? pkg.speed : '-') + ' Mbps';
        sfDescEl.textContent = pkg.name;
        sfPriceEl.textContent = sfCurrency + ' ' + pkg.formattedPrice;

        if (sfRingEl) {
            const offset = Math.round(113 * (1 - ratio) * 100) / 100;
            sfRingEl.setAttribute('stroke-dashoffset', String(offset));
        }

        const items = [];
        if (pkg.upload > 0) items.push('আপলোড স্পিড: ' + pkg.upload + ' Mbps');
        if (pkg.facebook) items.push('ফেসবুক: ' + pkg.facebook);
        if (pkg.youtube) items.push('ইউটিউব: ' + pkg.youtube);
        if (pkg.bdix) items.push('বিডিআইএক্স: ' + pkg.bdix);
        if (items.length === 0) items.push('২৪/৭ কাস্টমার সাপোর্ট');

        sfBulletsEl.innerHTML = items.slice(0, 3).map(function (text) {
            return '<li><span class="sf-bullet-check">✓</span><span>' + text + '</span></li>';
        }).join('');

        if (sfCtaEl) {
            sfCtaEl.href = sfBaseUrl + '?package=' + encodeURIComponent(pkg.name);
        }
    }

    sfDeviceBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            sfDeviceBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            selectedDevice = btn.getAttribute('data-device') || 'low';
            renderRecommendation();
        });
    });

    sfActivityBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            sfActivityBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            selectedActivity = btn.getAttribute('data-activity') || 'gaming';
            renderRecommendation();
        });
    });

    renderRecommendation();
});
</script>
@endpush
@endif
