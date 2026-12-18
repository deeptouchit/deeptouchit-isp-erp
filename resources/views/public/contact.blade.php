@extends('layouts.public')

@section('title', 'Contact | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
@php
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
@endphp

<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="max-w-2xl mb-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">Contact Us</span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">যোগাযোগ করুন</h1>
            <p class="mt-2 text-sm text-slate-600">যেকোনো প্রশ্ন, ডেমো বা সাপোর্টের জন্য নিচের মাধ্যমে আমাদের সাথে যোগাযোগ করতে পারেন।</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                    <i class="fas fa-phone" aria-hidden="true"></i>
                </div>
                <h2 class="text-sm font-extrabold text-slate-900">ফোন</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $supportPhone }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                </div>
                <h2 class="text-sm font-extrabold text-slate-900">ইমেইল</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $supportEmail }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                    <i class="fas fa-location-dot" aria-hidden="true"></i>
                </div>
                <h2 class="text-sm font-extrabold text-slate-900">ঠিকানা</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $companyAddress }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
