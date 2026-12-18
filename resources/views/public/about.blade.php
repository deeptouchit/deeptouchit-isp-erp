@extends('layouts.public')

@section('title', 'About Us | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
@endphp

<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">About Us</span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">{{ $brandName }} সম্পর্কে</h1>
            <p class="mt-4 text-sm sm:text-base text-slate-600 leading-relaxed">
                {{ $brandName }} হলো ইন্টারনেট সার্ভিস প্রোভাইডার (ISP) ব্যবসার জন্য নির্মিত একটি ক্লাউড-ভিত্তিক SaaS ম্যানেজমেন্ট ও বিলিং প্ল্যাটফর্ম।
                এটি গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, অনলাইন পেমেন্ট, রিসেলার নেটওয়ার্ক এবং MikroTik/OLT অপারেশনকে একটি একক ড্যাশবোর্ডে নিয়ে আসে।
            </p>
            <div class="mt-8">
                <a href="{{ route('plans.index') }}" class="public-btn-primary px-6 py-3 text-sm">
                    <span>Start Free Trial</span>
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
