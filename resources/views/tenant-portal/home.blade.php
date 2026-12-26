@extends('tenant-portal.layouts.app')

@section('title', __('হোম') . ' - ' . $brandName)

@section('content')
<section id="hero-slider" class="relative overflow-hidden border-b border-amber-100/80 py-10 sm:py-14 lg:py-16" style="background: linear-gradient(135deg, #fffdf8 0%, #fff8e7 50%, #ffffff 100%);">
    <canvas id="hero-network-canvas" class="absolute inset-0 z-0 pointer-events-none w-full h-full"></canvas>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="relative overflow-hidden">
            <div id="hero-slides-track" class="flex transition-transform duration-500 ease-out">
                {{-- Slide 1: Refer & Earn --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-amber-100/80 border border-amber-200 text-amber-800 text-xs font-bold mb-4">
                            {{ __('রেফারেল অফার') }}
                        </span>
                        <h1 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('বন্ধুদের রেফার করুন') }}<br>
                            <span style="color:#f59e0b;">{{ __('২০০ টাকা ক্যাশ পান') }}</span>
                        </h1>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('আপনার বন্ধুদের') }} {{ $brandName }}-{{ __('এ আমন্ত্রণ জানান। আপনার রেফার করা বন্ধু যুক্ত হলে আপনি পাবেন ২০০ টাকা ক্যাশ রিওয়ার্ড!') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.new-connection') }}" class="px-5 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #fdbc23, #f97316);">
                                {{ __('বন্ধুকে রেফার করুন') }} →
                            </a>
                            <a href="{{ route('tenant.portal.about') }}" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                                {{ __('কীভাবে কাজ করে') }}
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/01.png') }}" alt="{{ __('বন্ধুদের রেফার করুন') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 2: Home Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold mb-4">
                            {{ __('হোম ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('অত্যন্ত দ্রুত এবং নির্ভরযোগ্য') }}<br>
                            <span style="color:#f59e0b;">{{ __('হোম ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('আপনার বাড়ির জন্য উচ্চ-গতির ফাইবার ইন্টারনেট উপভোগ করুন। ঝামেলাহীন ব্রাউজিং, বাফারলেস ভিডিও স্ট্রিমিং এবং অনলাইন ক্লাসের জন্য উপযুক্ত।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.packages') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #9333ea, #ec4899);">
                                {{ __('প্যাকেজসমূহ দেখুন') }} →
                            </a>
                        </div>
                        <div class="mt-7 grid grid-cols-3 gap-4 max-w-md mx-auto lg:mx-0">
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">&lt; ১০ms</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('গেমিং পিং') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('অপ্টিমাইজড রাউটিং') }}</div>
                            </div>
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">{{ __('কম') }}</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('প্যাকেট লস') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('SLA গ্যারান্টিড') }}</div>
                            </div>
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">BDIX</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('ডাইরেক্ট পিয়ারিং') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('সুপার ফাস্ট BDIX') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/02.png') }}" alt="{{ __('হোম ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 3: Gaming Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold mb-4">
                            {{ __('গেমিং ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('ল্যাগ ছাড়াই গেম খেলুন') }}<br>
                            <span style="color:#f59e0b;">{{ __('গেমিং ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('গেম সার্ভারগুলোতে আল্ট্রা-লো পিং, জিরো প্যাকেট লস এবং অত্যন্ত দ্রুত কানেকশন পান। কোনো ল্যাগ বা বিঘ্ন ছাড়াই গেমিং উপভোগ করুন।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.packages') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #9333ea, #ec4899);">
                                {{ __('প্যাকেজসমূহ দেখুন') }} →
                            </a>
                        </div>
                        <div class="mt-7 grid grid-cols-3 gap-4 max-w-md mx-auto lg:mx-0">
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">&lt; ১০ms</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('গেমিং পিং') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('অপ্টিমাইজড রাউটিং') }}</div>
                            </div>
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">{{ __('কম') }}</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('প্যাকেট লস') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('SLA গ্যারান্টিড') }}</div>
                            </div>
                            <div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-900">BDIX</div>
                                <div class="text-xs font-bold text-slate-700">{{ __('ডাইরেক্ট পিয়ারিং') }}</div>
                                <div class="text-[11px] font-bold text-purple-600">{{ __('সুপার ফাস্ট BDIX') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/03.webp') }}" alt="{{ __('গেমিং ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 4: Corporate Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold mb-4">
                            {{ __('কর্পোরেট ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('ব্যবসার জন্য নির্ভরযোগ্য') }}<br>
                            <span style="color:#0284c7;">{{ __('কর্পোরেট ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('অফিস ও কর্পোরেট প্রতিষ্ঠানের জন্য ডেডিকেটেড ব্যান্ডউইথ, রিয়েল আইপি এবং ৯৯.৯% আপটাইম গ্যারান্টি।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.services') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #0284c7, #2563eb);">
                                {{ __('সার্ভিসসমূহ দেখুন') }} →
                            </a>
                            <a href="{{ route('tenant.portal.contact') }}" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                                {{ __('যোগাযোগ করুন') }}
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/04.png') }}" alt="{{ __('কর্পোরেট ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 5: Online Bill Payment --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold mb-4">
                            {{ __('সেলফ কেয়ার ও বিল পেমেন্ট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('দ্রুত ও সহজ') }}<br>
                            <span style="color:#f59e0b;">{{ __('অনলাইন বিল পেমেন্ট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('ঘরে বসেই নিরাপদ পেমেন্ট গেটওয়ের মাধ্যমে আপনার ইন্টারনেট বিল পরিশোধ করুন এবং তাৎক্ষণিক অটো-রিনিউয়াল সুবিধা নিন।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ url('/payment/online') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #fdbc23, #f97316);">
                                {{ __('বিল পেমেন্ট করুন') }} →
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/05.png') }}" alt="{{ __('অনলাইন বিল পেমেন্ট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>
            </div>
        </div>

        {{-- Slider Controls --}}
        <div class="mt-8 flex items-center justify-between">
            <div class="flex items-center gap-2" id="hero-slider-dots">
                <button type="button" data-slide="0" aria-label="Slide 1" class="w-7 h-2.5 rounded-full bg-[#f59e0b] transition-all cursor-pointer"></button>
                <button type="button" data-slide="1" aria-label="Slide 2" class="w-2.5 h-2.5 rounded-full bg-slate-300 transition-all cursor-pointer"></button>
                <button type="button" data-slide="2" aria-label="Slide 3" class="w-2.5 h-2.5 rounded-full bg-slate-300 transition-all cursor-pointer"></button>
                <button type="button" data-slide="3" aria-label="Slide 4" class="w-2.5 h-2.5 rounded-full bg-slate-300 transition-all cursor-pointer"></button>
                <button type="button" data-slide="4" aria-label="Slide 5" class="w-2.5 h-2.5 rounded-full bg-slate-300 transition-all cursor-pointer"></button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="hero-prev" aria-label="Previous slide" class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-amber-50 text-slate-700 flex items-center justify-center shadow-sm cursor-pointer">‹</button>
                <button type="button" id="hero-next" aria-label="Next slide" class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-amber-50 text-slate-700 flex items-center justify-center shadow-sm cursor-pointer">›</button>
            </div>
        </div>
    </div>
</section>

@if($packages->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 pt-16 pb-12">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ __('সহজ এবং স্বচ্ছ প্যাকেজসমূহ') }}</h2>
        <a href="{{ route('tenant.portal.packages') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700">{{ __('সব প্যাকেজ দেখুন') }} →</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($packages->take(4) as $pkg)
            <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">{{ $pkg->package_name ?: $pkg->name }}</h3>
                    <p class="mt-1 text-xs font-semibold text-slate-500">{{ $pkg->download_speed ?? '-' }} Mbps</p>
                </div>
                <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-lg font-extrabold text-slate-900">@currency($pkg->price)</span>
                    <a href="{{ route('tenant.portal.new-connection') }}" class="px-3 py-1.5 rounded-lg bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-xs font-bold">{{ __('সংযোগ নিন') }}</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const track = document.getElementById('hero-slides-track');
    const dots = Array.from(document.querySelectorAll('#hero-slider-dots button'));
    const prevBtn = document.getElementById('hero-prev');
    const nextBtn = document.getElementById('hero-next');
    const slider = document.getElementById('hero-slider');
    if (!track || dots.length === 0) return;

    let current = 0;
    const total = dots.length;

    function goTo(index) {
        current = (index + total) % total;
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((dot, i) => {
            dot.classList.toggle('w-7', i === current);
            dot.classList.toggle('bg-[#f59e0b]', i === current);
            dot.classList.toggle('w-2.5', i !== current);
            dot.classList.toggle('bg-slate-300', i !== current);
        });
    }

    let timer = setInterval(() => goTo(current + 1), 5000);
    function resetTimer() {
        clearInterval(timer);
        timer = setInterval(() => goTo(current + 1), 5000);
    }

    dots.forEach((dot, i) => dot.addEventListener('click', () => { goTo(i); resetTimer(); }));
    if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); resetTimer(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); resetTimer(); });
    if (slider) {
        slider.addEventListener('mouseenter', () => clearInterval(timer));
        slider.addEventListener('mouseleave', resetTimer);
    }

    const canvas = document.getElementById('hero-network-canvas');
    if (canvas && canvas.getContext) {
        const ctx = canvas.getContext('2d');
        let particles = [];
        const count = 42;

        function resizeCanvas() {
            canvas.width = canvas.offsetWidth || window.innerWidth;
            canvas.height = canvas.offsetHeight || 520;
        }
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        for (let i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                vx: (Math.random() - 0.5) * 0.45,
                vy: (Math.random() - 0.5) * 0.45,
                r: Math.random() * 2 + 1.2,
                amber: i % 3 === 0
            });
        }

        function drawNetwork() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > canvas.width) p.vx *= -1;
                if (p.y < 0 || p.y > canvas.height) p.vy *= -1;

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = p.amber ? 'rgba(245, 158, 11, 0.35)' : 'rgba(148, 163, 184, 0.3)';
                ctx.fill();

                for (let j = i + 1; j < particles.length; j++) {
                    const q = particles[j];
                    const dx = p.x - q.x;
                    const dy = p.y - q.y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < 140) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = p.amber
                            ? `rgba(245, 158, 11, ${0.18 * (1 - dist / 140)})`
                            : `rgba(148, 163, 184, ${0.16 * (1 - dist / 140)})`;
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(drawNetwork);
        }
        drawNetwork();
    }
});
</script>
@endpush
