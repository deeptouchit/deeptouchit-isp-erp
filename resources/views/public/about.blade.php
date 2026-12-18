@extends('layouts.public')

@section('title', 'About Us | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
@endphp

<x-public.page-header
    eyebrow="About Us"
    :title="$brandName . ' সম্পর্কে'"
    description="ইন্টারনেট সার্ভিস প্রোভাইডার (ISP) ব্যবসার জন্য নির্মিত একটি ক্লাউড-ভিত্তিক SaaS ম্যানেজমেন্ট ও বিলিং প্ল্যাটফর্ম।"
/>

<section class="py-10 sm:py-12">
    <div class="public-container">
        <div class="max-w-2xl space-y-4">
            <p class="text-sm text-slate-600 leading-relaxed">
                {{ $brandName }} গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, অনলাইন পেমেন্ট, রিসেলার নেটওয়ার্ক এবং MikroTik/OLT অপারেশনকে একটি একক ড্যাশবোর্ডে নিয়ে আসে।
            </p>
            <div class="pt-2">
                <a href="{{ route('plans.index') }}" class="public-btn-primary h-10 px-5 text-sm">
                    <span>Start Free Trial</span>
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
