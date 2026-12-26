@extends('tenant-portal.layouts.app')

@section('title', __('সার্ভিস') . ' - ' . $brandName)

@section('content')
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-6">{{ __('আমাদের সার্ভিসসমূহ') }}</h1>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900">{{ __('হোম ব্রডব্যান্ড') }}</h3>
            <p class="mt-2 text-sm text-slate-600">{{ __('বাসা-বাড়ির জন্য দ্রুতগতির ও বাফার-মুক্ত ফাইবার ইন্টারনেট।') }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900">{{ __('কর্পোরেট ইন্টারনেট') }}</h3>
            <p class="mt-2 text-sm text-slate-600">{{ __('অফিস ও ব্যবসার জন্য ডেডিকেটেড ব্যান্ডউইথ ও রিয়েল আইপি সুবিধা।') }}</p>
        </div>
        <div class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900">{{ __('BDIX ও লোকাল কানেক্টিভিটি') }}</h3>
            <p class="mt-2 text-sm text-slate-600">{{ __('লোকাল সার্ভার ও স্ট্রিমিংয়ে সর্বোচ্চ স্পিডের নিশ্চয়তা।') }}</p>
        </div>
    </div>
</section>
@endsection
