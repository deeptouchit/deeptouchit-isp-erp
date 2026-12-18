@extends('layouts.public')

@section('title', 'সাবস্ক্রিপশন প্ল্যান | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<x-public.page-header
    eyebrow="Pricing"
    title="সাবস্ক্রিপশন প্ল্যানসমূহ"
    description="আপনার ISP ব্যবসার আকার ও প্রয়োজন অনুযায়ী সঠিক প্ল্যান নির্বাচন করুন এবং ৩ দিনের ফ্রি ট্রায়াল শুরু করুন।"
/>

<section class="py-10 sm:py-12">
    <div class="public-container">
        @if($plans->isEmpty())
            <div class="max-w-md mx-auto rounded-xl border border-slate-200 bg-white p-8 text-center">
                <p class="text-sm font-semibold text-slate-700">বর্তমানে কোনো সক্রিয় প্ল্যান পাওয়া যায়নি</p>
                <a href="{{ url('/') }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:underline">হোম পেজে ফিরে যান</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($plans as $idx => $plan)
                    <x-public.plan-card :plan="$plan" :index="$idx" />
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
