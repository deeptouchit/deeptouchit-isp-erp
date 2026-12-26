@extends('tenant-portal.layouts.app')

@section('title', __('প্যাকেজ') . ' - ' . $brandName)

@push('styles')
<style>
    .pkg-grid {
        display: grid;
        grid-template-columns: 1fr;
        row-gap: 40px;
        column-gap: 28px;
        width: 100%;
    }
    @media (min-width: 640px) {
        .pkg-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .pkg-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .pkg-card {
        padding: 28px 24px 24px 24px;
        box-sizing: border-box;
        border-radius: 24px;
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
    }
    .pkg-card:hover {
        transform: translateY(-6px) scale(1.01);
        border-color: rgba(251, 191, 36, 0.75) !important;
        box-shadow: 0 20px 44px -8px rgba(254, 199, 65, 0.28) !important;
    }
</style>
@endpush

@section('content')
@php
    $displayBrandBn = str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName;
@endphp

<section class="border-b border-amber-100/80" style="background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%); padding-top: 48px; padding-bottom: 36px;">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold mb-4 shadow-sm" style="background: #fef9c3; border: 1px solid #fde68a; color: #1e293b;">
            {{ __('ইন্টারনেট প্যাকেজসমূহ') }}
        </span>
        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-slate-900 leading-tight">
            {{ __('সহজ এবং স্বচ্ছ') }}
            <span style="background: linear-gradient(90deg, #fdbc23, #f97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ __('প্যাকেজসমূহ') }}</span>
        </h1>
        <p class="mt-3 text-sm sm:text-base text-slate-600 font-medium leading-relaxed">
            {{ $displayBrandBn }} {{ __('হলো দেশব্যাপী ফাইবার হোম ইন্টারনেট প্রদানকারী একটি নির্ভরযোগ্য ইন্টারনেট সেবাদাতা (ISP)। কোনো অতিরিক্ত চার্জ ছাড়া আপনার জন্য উপযুক্ত প্যাকেজটি বেছে নিন।') }}
        </p>
    </div>
</section>

<section style="width: 100%; max-width: 1280px; margin-left: auto; margin-right: auto; padding: 40px 16px 56px 16px;">
    @if($packages->isEmpty())
        <div class="rounded-2xl bg-white border border-slate-200 p-8 text-center text-sm text-slate-500">
            {{ __('বর্তমানে কোনো সক্রিয় প্যাকেজ পাওয়া যায়নি।') }}
        </div>
    @else
        <div class="pkg-grid">
            @foreach($packages as $idx => $pkg)
                @php $isFeatured = $idx === 0 || $idx === 3; @endphp
                <div class="pkg-card relative h-full p-7 flex flex-col justify-between"
                     style="{{ $isFeatured ? 'background: linear-gradient(180deg, rgba(254,199,65,0.08) 0%, #ffffff 50%, #ffffff 100%); border: 2px solid #fdbc1f; box-shadow: 0 0 0 1px rgba(254,199,65,0.4), 0 16px 48px -8px rgba(254,199,65,0.45);' : 'background: #ffffff; border: 1px solid rgba(226,232,240,0.9); box-shadow: 0 4px 20px -4px rgba(0,0,0,0.06), 0 10px 25px -5px rgba(0,0,0,0.04);' }}">
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shadow-sm"
                          style="{{ $isFeatured ? 'background: #fdbc1f; color: #1a1a1a;' : 'background: #ffffff; border: 1px solid #e2e8f0; color: #475569;' }}">
                        {{ $isFeatured ? '🔥 ' . __('সবচেয়ে জনপ্রিয়') : '⚡ ' . __('ফাইবার প্যাকেজ') }}
                    </span>

                    <div>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-extrabold text-slate-900">{{ $pkg->download_speed ?? '-' }}</span>
                            <span class="text-base font-extrabold" style="color: #f59e0b;">Mbps ⚡</span>
                        </div>
                        <div class="mt-2 h-1 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $isFeatured ? '85%' : '55%' }}; background: {{ $isFeatured ? '#f59e0b' : '#cbd5e1' }};"></div>
                        </div>

                        <p class="mt-3 text-xs font-bold text-slate-600 truncate">{{ $pkg->package_name ?: $pkg->name }}</p>

                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-2xl font-extrabold text-slate-900">@currency($pkg->price)</span>
                            <span class="text-xs font-semibold text-slate-500">/{{ __('মাস') }}</span>
                        </div>

                        <ul class="mt-4 space-y-2 text-xs text-slate-600 font-medium">
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ডাউনলোড') }}: {{ $pkg->download_speed ?? '-' }} Mbps</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('আপলোড') }}: {{ $pkg->upload_speed ?? '-' }} Mbps</span>
                            </li>
                            @if(!empty($pkg->facebook_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ফেসবুক') }}: {{ $pkg->facebook_speed }}</span>
                            </li>
                            @endif
                            @if(!empty($pkg->youtube_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ইউটিউব') }}: {{ $pkg->youtube_speed }}</span>
                            </li>
                            @endif
                            @if(!empty($pkg->bdix_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('বিডিআইএক্স') }}: {{ $pkg->bdix_speed }}</span>
                            </li>
                            @endif
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('২৪/৭ কাস্টমার সাপোর্ট') }}</span>
                            </li>
                        </ul>
                    </div>

                    <a href="{{ route('tenant.portal.new-connection') }}"
                       class="w-full text-center text-xs font-bold transition block"
                       style="margin-top: 24px; padding: 11px 16px; border-radius: 12px; {{ $isFeatured ? 'background: linear-gradient(90deg, #fdbc1f, #f97316); color: #0f172a;' : 'background: #0f172a; color: #ffffff;' }}">
                        {{ $isFeatured ? __('বেছে নিন') : __('সংযোগ নিন') }} →
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</section>

@include('tenant-portal.partials.speed-finder')
@endsection
