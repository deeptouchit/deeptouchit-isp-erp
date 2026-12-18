@extends('layouts.public')

@section('title', 'Contact | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
@php
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
@endphp

<x-public.page-header
    eyebrow="Contact"
    title="যোগাযোগ করুন"
    description="যেকোনো প্রশ্ন, ডেমো বা সাপোর্টের জন্য নিচের মাধ্যমে আমাদের সাথে যোগাযোগ করতে পারেন।"
/>

<section class="py-10 sm:py-12">
    <div class="public-container">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ফোন</p>
                <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ $supportPhone }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ইমেইল</p>
                <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ $supportEmail }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ঠিকানা</p>
                <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ $companyAddress }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
