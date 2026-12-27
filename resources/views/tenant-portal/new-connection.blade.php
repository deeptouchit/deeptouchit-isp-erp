@extends('tenant-portal.layouts.app')

@section('title', __('নতুন সংযোগ') . ' - ' . ($displayBrandBn ?? $brandName))

@push('styles')
<style>
    .nc-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 44px 16px 36px 16px;
        text-align: center;
    }
    .nc-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 15px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        margin-bottom: 12px;
    }
    .nc-title {
        font-size: 28px;
        font-weight: 800;
        line-height: 1.22;
        color: #0f172a;
        margin: 0;
    }
    @media (min-width: 640px) {
        .nc-title { font-size: 38px; }
    }
    .nc-title-accent {
        background: linear-gradient(90deg, #fdbc23, #f97316);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .nc-subtitle {
        max-width: 620px;
        margin: 10px auto 0 auto;
        font-size: 14px;
        line-height: 1.65;
        color: #475569;
        font-weight: 500;
    }
    .nc-wrap {
        width: 100%;
        max-width: 1180px;
        margin: 0 auto;
        padding: 36px 16px 52px 16px;
        box-sizing: border-box;
    }
    .nc-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (min-width: 1024px) {
        .nc-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 4fr);
            gap: 28px;
        }
    }
    .nc-card {
        background: #ffffff;
        border: 1px solid #fde68a;
        border-radius: 16px;
        box-shadow: 0 10px 28px -10px rgba(253, 188, 35, 0.2);
        overflow: hidden;
    }
    .nc-card-head {
        padding: 16px 22px;
        background: #fffdf5;
        border-bottom: 1px solid #fef3c7;
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .nc-card-body {
        padding: 22px;
    }
    .nc-form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 640px) {
        .nc-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .nc-span-2 {
            grid-column: span 2 / span 2;
        }
    }
    .nc-label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .nc-req {
        color: #e11d48;
    }
    .nc-input,
    .nc-select,
    .nc-textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        border-radius: 8px;
        font-size: 14px;
        color: #0f172a;
        padding: 0 12px;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        outline: none;
    }
    .nc-input,
    .nc-select {
        height: 42px;
    }
    .nc-textarea {
        padding: 10px 12px;
        resize: vertical;
        min-height: 78px;
    }
    .nc-input:focus,
    .nc-select:focus,
    .nc-textarea:focus {
        background: #ffffff;
        border-color: #f59e0b;
        box-shadow: 0 0 0 3px rgba(253, 188, 35, 0.2);
    }
    .nc-input.is-invalid,
    .nc-select.is-invalid,
    .nc-textarea.is-invalid {
        border-color: #e11d48;
        background: #fff1f2;
    }
    .nc-err {
        margin-top: 5px;
        font-size: 11.5px;
        font-weight: 600;
        color: #e11d48;
    }
    .nc-submit {
        width: 100%;
        height: 44px;
        border: 0;
        border-radius: 10px;
        background: linear-gradient(90deg, #fdbc23, #f97316);
        color: #ffffff;
        font-size: 15px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 8px 20px -6px rgba(249, 115, 22, 0.45);
        transition: transform 0.15s ease, opacity 0.15s ease;
    }
    .nc-submit:hover {
        transform: translateY(-1px);
        opacity: 0.96;
    }
    .nc-success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 14px;
        padding: 20px 22px;
        margin-bottom: 20px;
        color: #065f46;
        text-align: center;
    }
    .nc-ref {
        display: inline-block;
        margin: 8px 0 6px 0;
        padding: 5px 14px;
        border-radius: 9999px;
        background: #ffffff;
        border: 1px solid #6ee7b7;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 15px;
        font-weight: 800;
        color: #047857;
    }
    .nc-side-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 6px 18px -8px rgba(15, 23, 42, 0.08);
    }
    .nc-side-head {
        padding: 14px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
    }
    .nc-side-body {
        padding: 18px;
    }
    .nc-step {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding-bottom: 14px;
        margin-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
    }
    .nc-step:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: 0;
    }
    .nc-step-num {
        width: 28px;
        height: 28px;
        border-radius: 9999px;
        background: #fef3c7;
        border: 1px solid #fde68a;
        color: #b45309;
        font-size: 13px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .nc-contact-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        margin-bottom: 10px;
        font-size: 13px;
        text-decoration: none;
        color: #0f172a;
    }
    .nc-contact-item:last-child { margin-bottom: 0; }
    .nc-wa-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        height: 40px;
        margin-top: 12px;
        border-radius: 8px;
        background: #16a34a;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
@php
    $phoneVal = $portalPhone ?: ($tenant->phone ?? '');
    $emailVal = $portalEmail ?: ($tenant->email ?? '');
    $addrVal = $portalAddress ?: ($tenant->address ?? '');
@endphp

<section class="nc-hero">
    <div style="max-width: 780px; margin: 0 auto;">
        <span class="nc-badge">{{ __('নতুন ফাইবার ইন্টারনেট সংযোগ') }}</span>
        <h1 class="nc-title">
            {{ __('নতুন সংযোগের জন্য') }}
            <span class="nc-title-accent">{{ __('আবেদন করুন') }}</span>
        </h1>
        <p class="nc-subtitle">
            {{ __('নিচের ফর্মটি পূরণ করুন — আমাদের টেকনিক্যাল টিম দ্রুত আপনার সাথে যোগাযোগ করে ফাইবার সংযোগ চালু করে দেবে।') }}
        </p>
    </div>
</section>

<section class="nc-wrap">
    @if(session('connection_success'))
        <div class="nc-success">
            <h2 style="margin: 0; font-size: 18px; font-weight: 800;">{{ __('আপনার আবেদনটি সফলভাবে জমা হয়েছে!') }}</h2>
            <div class="nc-ref">{{ session('connection_success') }}</div>
            <p style="margin: 4px 0 0 0; font-size: 13.5px;">
                {{ __('আবেদন নম্বরটি সংরক্ষণ করুন। আমাদের প্রতিনিধি খুব শীঘ্রই আপনার মোবাইলে যোগাযোগ করবেন।') }}
            </p>
        </div>
    @endif

    <div class="nc-grid">
        {{-- Left: Connection Request Form --}}
        <div class="nc-card">
            <div class="nc-card-head">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                <span>{{ __('সংযোগ আবেদনের ফর্ম') }}</span>
            </div>
            <div class="nc-card-body">
                <form id="newConnectionForm" action="{{ route('tenant.portal.new-connection.store') }}" method="POST" novalidate>
                    @csrf
                    <div class="nc-form-grid">
                        <div>
                            <label for="nc_name" class="nc-label">{{ __('পূর্ণ নাম') }} <span class="nc-req">*</span></label>
                            <input type="text" id="nc_name" name="name" value="{{ old('name') }}" placeholder="{{ __('আপনার নাম লিখুন') }}" class="nc-input @error('name') is-invalid @enderror">
                            @error('name') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="nc_phone" class="nc-label">{{ __('মোবাইল নম্বর') }} <span class="nc-req">*</span></label>
                            <input type="tel" id="nc_phone" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" class="nc-input @error('phone') is-invalid @enderror">
                            @error('phone') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="nc_package" class="nc-label">{{ __('পছন্দের প্যাকেজ') }}</label>
                            <select id="nc_package" name="package_id" class="nc-select @error('package_id') is-invalid @enderror">
                                <option value="">{{ __('প্যাকেজ নির্বাচন করুন (ঐচ্ছিক)') }}</option>
                                @foreach($packages as $pkg)
                                    @php
                                        $pkgLabel = trim(($pkg->package_name ?: $pkg->name) . ' — ' . ($pkg->download_speed ? $pkg->download_speed . ' Mbps — ' : '') . '৳' . number_format((float) $pkg->price));
                                        $isSelected = (string) old('package_id', $selectedPackageId ?? '') === (string) $pkg->id;
                                    @endphp
                                    <option value="{{ $pkg->id }}" {{ $isSelected ? 'selected' : '' }}>{{ $pkgLabel }}/{{ __('মাস') }}</option>
                                @endforeach
                            </select>
                            @error('package_id') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="nc_area" class="nc-label">{{ __('এলাকা / গ্রাম / রোড') }}</label>
                            <input type="text" id="nc_area" name="area" value="{{ old('area', request('area')) }}" placeholder="{{ __('যেমন: দুর্গাহাটা বাজার') }}" class="nc-input @error('area') is-invalid @enderror">
                            @error('area') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div class="nc-span-2">
                            <label for="nc_address" class="nc-label">{{ __('পূর্ণ ঠিকানা') }} <span class="nc-req">*</span></label>
                            <input type="text" id="nc_address" name="address" value="{{ old('address') }}" placeholder="{{ __('বাড়ি/দোকানের নাম, ওয়ার্ড/রোড নম্বর লিখুন') }}" class="nc-input @error('address') is-invalid @enderror">
                            @error('address') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div class="nc-span-2">
                            <label for="nc_email" class="nc-label">{{ __('ইমেইল (ঐচ্ছিক)') }}</label>
                            <input type="email" id="nc_email" name="email" value="{{ old('email') }}" placeholder="you@example.com" class="nc-input @error('email') is-invalid @enderror">
                            @error('email') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div class="nc-span-2">
                            <label for="nc_notes" class="nc-label">{{ __('অতিরিক্ত তথ্য / মন্তব্য (ঐচ্ছিক)') }}</label>
                            <textarea id="nc_notes" name="notes" placeholder="{{ __('কখন সংযোগ নিলে সুবিধা হবে বা অন্য কোনো তথ্য লিখুন...') }}" class="nc-textarea @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                            @error('notes') <p class="nc-err">{{ $message }}</p> @enderror
                        </div>

                        <div class="nc-span-2" style="padding-top: 4px;">
                            <button type="submit" class="nc-submit">{{ __('আবেদন জমা দিন') }} →</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right: Process + Quick Contact Sidebar --}}
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="nc-side-card">
                <div class="nc-side-head">{{ __('সংযোগ প্রক্রিয়া (৩টি সহজ ধাপ)') }}</div>
                <div class="nc-side-body">
                    <div class="nc-step">
                        <span class="nc-step-num">১</span>
                        <div>
                            <p style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a;">{{ __('আবেদন জমা দিন') }}</p>
                            <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #64748b; line-height: 1.5;">{{ __('পছন্দের প্যাকেজ ও ঠিকানা দিয়ে ফর্মটি পূরণ করুন।') }}</p>
                        </div>
                    </div>
                    <div class="nc-step">
                        <span class="nc-step-num">২</span>
                        <div>
                            <p style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a;">{{ __('যাচাই ও ফোনালাপ') }}</p>
                            <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #64748b; line-height: 1.5;">{{ __('আমাদের প্রতিনিধি কল করে আপনার এলাকার কাভারেজ নিশ্চিত করবেন।') }}</p>
                        </div>
                    </div>
                    <div class="nc-step">
                        <span class="nc-step-num">৩</span>
                        <div>
                            <p style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a;">{{ __('দ্রুত সংযোগ চালু') }}</p>
                            <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #64748b; line-height: 1.5;">{{ __('অল্প সময়ের মধ্যেই আমাদের টিম ফাইবার লাইন ও রাউটার সেটআপ করে দেবে।') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nc-side-card">
                <div class="nc-side-head">{{ __('সরাসরি যোগাযোগ') }}</div>
                <div class="nc-side-body">
                    @if($phoneVal !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneVal) }}" class="nc-contact-item">
                            <span style="color: #64748b; font-weight: 700;">{{ __('হেল্পলাইন') }}</span>
                            <strong style="font-family: ui-monospace, monospace;">{{ $phoneVal }}</strong>
                        </a>
                    @endif
                    @foreach(collect($portal?->support_numbers ?? [])->filter(fn ($n) => is_array($n) && !empty($n['phone'])) as $supItem)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supItem['phone']) }}" class="nc-contact-item">
                            <span style="color: #64748b; font-weight: 700;">{{ $supItem['label'] ?: __('সাপোর্ট') }}</span>
                            <strong style="font-family: ui-monospace, monospace;">{{ $supItem['phone'] }}</strong>
                        </a>
                    @endforeach
                    @if($emailVal !== '')
                        <a href="mailto:{{ $emailVal }}" class="nc-contact-item">
                            <span style="color: #64748b; font-weight: 700;">{{ __('ইমেইল') }}</span>
                            <strong style="font-size: 12px;">{{ $emailVal }}</strong>
                        </a>
                    @endif
                    @if($addrVal !== '')
                        <div class="nc-contact-item" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                            <span style="color: #64748b; font-weight: 700;">{{ __('অফিস ঠিকানা') }}</span>
                            <span style="font-weight: 600; color: #1e293b; line-height: 1.5;">{{ $addrVal }}</span>
                        </div>
                    @endif
                    @if(!empty($portal?->office_hours))
                        <div class="nc-contact-item" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                            <span style="color: #64748b; font-weight: 700;">{{ __('অফিস সময়') }}</span>
                            <span style="font-weight: 600; color: #1e293b;">{{ $portal->office_hours }}</span>
                        </div>
                    @endif
                    @if(!empty($portal?->whatsapp_number))
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $portal->whatsapp_number) }}" target="_blank" rel="noopener noreferrer" class="nc-wa-btn">
                            <span>WhatsApp-এ মেসেজ করুন</span> ↗
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('newConnectionForm');
    if (!form) return;
    const firstInvalid = form.querySelector('.is-invalid');
    if (firstInvalid) firstInvalid.focus();
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.addEventListener('input', function () {
            el.classList.remove('is-invalid');
        });
    });
});
</script>
@endpush
