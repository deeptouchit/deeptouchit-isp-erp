@extends('tenant-portal.layouts.app')

@section('title', __('আমাদের সম্পর্কে') . ' - ' . $brandName)

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="rounded-xl bg-white border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('আমাদের সম্পর্কে') }}</h1>
        <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">
            {{ $brandName }} {{ __('হোম ও কর্পোরেট গ্রাহকদের জন্য দ্রুতগতির, স্থিতিশীল এবং নিরাপদ ফাইবার অপটিক ইন্টারনেট সেবা প্রদান করে। আমাদের লক্ষ্য প্রতিটি গ্রাহককে নিরবচ্ছিন্ন সংযোগ ও ২৪/৭ মানসম্মত সাপোর্ট দেওয়া।') }}
        </p>
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <h3 class="text-sm font-bold text-slate-900">{{ __('ফাইবার নেটওয়ার্ক') }}</h3>
                <p class="mt-1 text-xs text-slate-600">{{ __('আধুনিক অপটিক্যাল ফাইবার অবকাঠামো') }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <h3 class="text-sm font-bold text-slate-900">{{ __('উচ্চ আপটাইম') }}</h3>
                <p class="mt-1 text-xs text-slate-600">{{ __('৯৯.৯% নিরবচ্ছিন্ন সংযোগের নিশ্চয়তা') }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <h3 class="text-sm font-bold text-slate-900">{{ __('ডেডিকেটেড সাপোর্ট') }}</h3>
                <p class="mt-1 text-xs text-slate-600">{{ __('অভিজ্ঞ টেকনিক্যাল টিম সর্বদা প্রস্তুত') }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
