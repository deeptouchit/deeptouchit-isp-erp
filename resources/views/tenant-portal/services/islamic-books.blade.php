@extends('tenant-portal.layouts.app')

@section('title', __('ইসলামী বই') . ' - ' . $brandName)

@push('styles')
<style>
    .svcd-hero { border-bottom: 1px solid #fef3c7; background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%); padding: 48px 16px 40px 16px; text-align: center; }
    .svcd-badge { display: inline-flex; align-items: center; padding: 6px 16px; border-radius: 9999px; font-size: 12px; font-weight: 700; color: #1e293b; background: #fef9c3; border: 1px solid #fde68a; margin-bottom: 14px; }
    .svcd-title { font-size: 30px; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.2; }
    @media (min-width: 640px) { .svcd-title { font-size: 38px; } }
    .svcd-sub { max-width: 600px; margin: 10px auto 0 auto; font-size: 14px; color: #475569; line-height: 1.65; }
    .svcd-wrap { width: 100%; max-width: 1120px; margin: 0 auto; padding: 44px 16px 56px 16px; box-sizing: border-box; }
    .svcd-card { background: rgba(255, 253, 245, 0.94); border: 1px solid #fef3c7; border-radius: 18px; padding: 32px 24px; text-align: center; box-shadow: 0 8px 24px -6px rgba(15, 23, 42, 0.06); }
    .svcd-icon { width: 56px; height: 56px; border-radius: 16px; background: rgba(253, 188, 31, 0.16); color: #d97706; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px auto; }
    .svcd-actions { margin-top: 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 12px; }
    .svcd-btn-primary { background: #fdbc1f; color: #0f172a; border-radius: 8px; padding: 9px 18px; font-size: 13px; font-weight: 700; text-decoration: none; box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35); }
    .svcd-btn-outline { background: #ffffff; color: #1e293b; border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 18px; font-size: 13px; font-weight: 700; text-decoration: none; }
</style>
@endpush

@section('content')
<section class="svcd-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="svcd-badge">{{ __('ডিজিটাল সেবা') }}</span>
        <h1 class="svcd-title">{{ __('ইসলামী বই') }}</h1>
        <p class="svcd-sub">{{ __('পিডিএফ লাইব্রেরি — প্রয়োজনীয় ইসলামী বই, তাফসীর ও হাদীস গ্রন্থের ডিজিটাল সংগ্রহ।') }}</p>
    </div>
</section>

<section class="svcd-wrap">
    <div class="svcd-card">
        <div class="svcd-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        </div>
        <h2 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 8px 0;">{{ __('ইসলামী বই পিডিএফ লাইব্রেরি') }}</h2>
        <p style="font-size: 14px; color: #64748b; max-width: 560px; margin: 0 auto; line-height: 1.65;">
            {{ __('আমাদের সক্রিয় গ্রাহকদের জন্য ইসলামী বইয়ের পিডিএফ লাইব্রেরি শীঘ্রই এখানে যুক্ত করা হবে।') }}
        </p>
        <div class="svcd-actions">
            <a href="{{ route('tenant.portal.services') }}" class="svcd-btn-outline">← {{ __('সব সেবাসমূহ') }}</a>
            <a href="{{ route('tenant.portal.packages') }}" class="svcd-btn-primary">{{ __('প্যাকেজ দেখুন') }} →</a>
        </div>
    </div>
</section>
@endsection
