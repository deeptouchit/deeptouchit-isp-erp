@extends('tenant-portal.layouts.app')

@section('title', __('নতুন সংযোগ') . ' - ' . $brandName)

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <div class="rounded-xl bg-white border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold text-slate-900">{{ __('নতুন সংযোগের জন্য যোগাযোগ করুন') }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __('নতুন ইন্টারনেট সংযোগ নিতে নিচের তথ্য ব্যবহার করে আমাদের সাথে যোগাযোগ করুন।') }}</p>
        <div class="mt-6 space-y-3 text-sm text-slate-700">
            @if(!empty($portalPhone ?: $tenant->phone))
                <p><strong>{{ __('ফোন') }}:</strong> {{ $portalPhone ?: $tenant->phone }}</p>
            @endif
            @if(!empty($portalEmail ?: $tenant->email))
                <p><strong>{{ __('ইমেইল') }}:</strong> {{ $portalEmail ?: $tenant->email }}</p>
            @endif
            @if(!empty($portalAddress ?: $tenant->address))
                <p><strong>{{ __('ঠিকানা') }}:</strong> {{ $portalAddress ?: $tenant->address }}</p>
            @endif
        </div>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('tenant.portal.packages') }}" class="px-4 py-2 rounded-xl bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-sm font-bold">{{ __('প্যাকেজ দেখুন') }}</a>
            <a href="{{ route('tenant.portal.contact') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-bold">{{ __('যোগাযোগ পেজ') }}</a>
        </div>
    </div>
</section>
@endsection
