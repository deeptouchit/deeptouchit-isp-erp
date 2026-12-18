@extends('layouts.public')

@section('title', 'সাবস্ক্রিপশন প্ল্যান | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">
                <i class="fas fa-layer-group" aria-hidden="true"></i>
                <span>SaaS Subscription Plans</span>
            </span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">সাবস্ক্রিপশন প্ল্যানসমূহ</h1>
            <p class="mt-2 text-sm text-slate-500">আপনার ISP ব্যবসার আকার ও প্রয়োজন অনুযায়ী সঠিক প্ল্যান নির্বাচন করুন এবং ৩ দিনের ফ্রি ট্রায়াল শুরু করুন</p>
        </div>

        @if($plans->isEmpty())
            <div class="max-w-md mx-auto rounded-2xl border border-slate-200 bg-white p-8 text-center">
                <i class="fas fa-box-open text-3xl text-slate-300 mb-3" aria-hidden="true"></i>
                <p class="text-sm font-bold text-slate-700">বর্তমানে কোনো সক্রিয় প্ল্যান পাওয়া যায়নি</p>
                <a href="{{ url('/') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline">হোম পেজে ফিরে যান</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($plans as $idx => $plan)
                    <x-public.plan-card :plan="$plan" :index="$idx" />
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
