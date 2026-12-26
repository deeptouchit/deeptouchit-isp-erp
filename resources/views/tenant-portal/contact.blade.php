@extends('tenant-portal.layouts.app')

@section('title', __('যোগাযোগ') . ' - ' . $brandName)

@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <div class="rounded-xl bg-white border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('যোগাযোগ') }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __('যেকোনো সহায়তা বা তথ্যের জন্য আমাদের সাথে যোগাযোগ করুন।') }}</p>
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('হেল্পলাইন') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $tenant->phone ?: '-' }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('ইমেইল') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $tenant->email ?: '-' }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('অফিস ঠিকানা') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $tenant->address ?: '-' }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
