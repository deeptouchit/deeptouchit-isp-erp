@extends('customer-portal.layouts.app')

@section('title', __('সাপোর্ট ও সহায়তা'))

@push('styles')
<style>
    .cps-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cps-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 14px;
    }
    .cps-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .cps-search-icon {
        position: absolute;
        left: 14px;
        color: #64748b;
        font-size: 14px;
        pointer-events: none;
    }
    .cps-search {
        width: 100%;
        height: 44px;
        padding: 0 14px 0 40px;
        border-radius: 13px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 13.5px;
        font-family: inherit;
        outline: none;
        box-shadow: 0 6px 16px -8px rgba(15, 23, 42, 0.16);
    }
    .cps-search:focus {
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
    }
    .cps-quick-contact {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }
    .cps-contact-btn {
        border-radius: 14px;
        padding: 12px 11px;
        display: flex;
        align-items: center;
        gap: 9px;
        text-decoration: none;
        color: #ffffff;
        box-shadow: 0 8px 18px -8px rgba(15, 23, 42, 0.35);
        transition: transform 0.1s ease, opacity 0.15s ease;
        min-width: 0;
    }
    .cps-contact-btn:active,
    .cps-cat-btn:active,
    .cps-ticket-row:active {
        transform: scale(0.97);
    }
    .cps-contact-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.28);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .cps-cat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cps-cat-btn {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 12px 6px 10px 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-align: center;
        cursor: pointer;
        font-family: inherit;
        color: #0f172a;
        box-shadow: 0 4px 10px -6px rgba(15, 23, 42, 0.1);
        transition: border-color 0.15s ease, transform 0.1s ease;
    }
    .cps-cat-btn:hover {
        border-color: #7dd3fc;
    }
    .cps-cat-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .cps-cat-label {
        font-size: 11px;
        font-weight: 700;
        line-height: 1.25;
        color: #0f172a;
    }
    .cps-field {
        margin-bottom: 11px;
    }
    .cps-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 4px;
    }
    .cps-input,
    .cps-select,
    .cps-textarea {
        width: 100%;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 13.5px;
        font-family: inherit;
        outline: none;
        padding: 0 12px;
    }
    .cps-input,
    .cps-select {
        height: 42px;
    }
    .cps-textarea {
        padding: 10px 12px;
        resize: vertical;
    }
    .cps-input:focus,
    .cps-select:focus,
    .cps-textarea:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
    }
    .cps-submit-btn {
        width: 100%;
        height: 42px;
        border: 0;
        border-radius: 10px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        box-shadow: 0 6px 14px -5px rgba(2, 132, 199, 0.5);
    }
    .cps-error {
        margin: 4px 0 0 0;
        font-size: 11.5px;
        font-weight: 600;
        color: #e11d48;
    }
    .cps-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 9px;
        margin-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cps-ticket-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 12px;
        border-radius: 13px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #0284c7;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 4px 10px -6px rgba(15, 23, 42, 0.1);
    }
    .cps-ticket-row.closed {
        border-left-color: #16a34a;
    }
    .cps-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cps-faq-item {
        border-bottom: 1px solid #f1f5f9;
    }
    .cps-faq-item:last-child {
        border-bottom: 0;
    }
    .cps-faq-summary {
        list-style: none;
        padding: 11px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .cps-faq-summary::-webkit-details-marker {
        display: none;
    }
    .hidden {
        display: none !important;
    }
    @media (max-width: 640px) {
        .cps-input,
        .cps-select,
        .cps-textarea {
            font-size: 16px;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('সাহায্য ও সাপোর্ট') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('আমরা ২৪/৭ আপনার সহায়তায় আছি') }}</p>
    </div>
    <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-headset" style="font-size: 22px;"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $hasTicketErrors = $errors->hasAny(['subject', 'department', 'priority', 'message', 'attachment']);
@endphp
<section class="cps-wrap">
    {{-- 1. Floating Search Bar --}}
    <div class="cps-search-wrap">
        <i class="fas fa-magnifying-glass cps-search-icon" aria-hidden="true"></i>
        <input type="search"
               id="support-live-search"
               aria-label="{{ __('সাহায্য বা সমস্যা খুঁজুন...') }}"
               placeholder="{{ __('সাহায্য বা সমস্যা খুঁজুন...') }}"
               class="cps-search">
    </div>

    {{-- 2. Live Chat & Call Support (Always 2-col crisp row) --}}
    <div class="cps-quick-contact">
        <a href="{{ route('customer.portal.live-chat') }}"
           class="cps-contact-btn"
           style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
            <span class="cps-contact-icon"><i class="fas fa-comment-dots"></i></span>
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 13px; font-weight: 800; line-height: 1.2;">{{ __('লাইভ চ্যাট') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 10px; color: #e0f2fe; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ __('সরাসরি কথা বলুন') }}</p>
            </div>
        </a>

        <a href="{{ !empty($supportPhoneDial) ? 'tel:' . $supportPhoneDial : '#ticket-form' }}"
           class="cps-contact-btn"
           style="background: linear-gradient(135deg, #059669 0%, #047857 100%);">
            <span class="cps-contact-icon"><i class="fas fa-phone"></i></span>
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 13px; font-weight: 800; line-height: 1.2;">{{ __('কল সাপোর্ট') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 10.5px; font-family: 'Inter', monospace; color: #d1fae5; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ !empty($supportPhone) ? $supportPhone : __('২৪/৭ হেল্পডেস্ক') }}</p>
            </div>
        </a>
    </div>

    {{-- 3. Report an Issue Categories (3+3 grid) --}}
    <div class="cps-card">
        <div class="cps-head">
            <div>
                <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('সমস্যা রিপোর্ট করুন') }}</h3>
                <p style="margin: 1px 0 0 0; font-size: 11px; color: #64748b;">{{ __('ক্যাটাগরি বেছে নিয়ে দ্রুত টিকিট করুন') }}</p>
            </div>
        </div>

        <div class="cps-cat-grid">
            @foreach([
                ['ইন্টারনেট নেই', 'technical', 'fa-wifi', '#ffe4e6', '#be123c'],
                ['স্লো ইন্টারনেট', 'technical', 'fa-gauge-high', '#fef3c7', '#b45309'],
                ['প্যাকেজ পরিবর্তন', 'general', 'fa-layer-group', '#ede9fe', '#6d28d9'],
                ['বিল ও পেমেন্ট', 'billing', 'fa-credit-card', '#e0f2fe', '#0284c7'],
                ['রাউটার সেটআপ', 'technical', 'fa-sliders', '#dcfce7', '#15803d'],
                ['অন্যান্য সমস্যা', 'general', 'fa-circle-question', '#f1f5f9', '#334155'],
            ] as [$catLabel, $dept, $iconCls, $bg, $fg])
                <button type="button"
                        data-cat-dept="{{ $dept }}"
                        data-cat-subject="{{ $catLabel }}"
                        class="cps-cat-btn support-searchable">
                    <span class="cps-cat-icon" style="background: {{ $bg }}; color: {{ $fg }};">
                        <i class="fas {{ $iconCls }}"></i>
                    </span>
                    <span class="cps-cat-label">{{ $catLabel }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- 4. Create Support Ticket Form --}}
    <form id="ticket-form"
          method="POST"
          action="{{ route('customer.portal.ticket.store') }}"
          enctype="multipart/form-data"
          novalidate
          class="cps-card {{ $hasTicketErrors ? '' : 'hidden' }}">
        @csrf
        <div class="cps-head">
            <h3 style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a;">{{ __('নতুন সাপোর্ট টিকিট') }}</h3>
            <button type="button" id="closeTicketFormBtn" style="border: 0; background: #f1f5f9; color: #475569; width: 28px; height: 28px; border-radius: 8px; cursor: pointer;" aria-label="{{ __('বন্ধ করুন') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="cps-field">
            <label for="ticket-subject" class="cps-label">{{ __('বিষয় (Subject)') }}<span style="color: #e11d48; margin-left: 2px;">*</span></label>
            <input id="ticket-subject" name="subject" value="{{ old('subject') }}" placeholder="{{ __('সমস্যার সংক্ষিপ্ত শিরোনাম লিখুন') }}" class="cps-input" @error('subject') style="border-color: #e11d48; background: #fff1f2;" @enderror>
            @error('subject')<p class="cps-error">{{ $message }}</p>@enderror
        </div>

        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px;" class="cps-field">
            <div>
                <label for="ticket-department" class="cps-label">{{ __('বিভাগ') }}</label>
                <select id="ticket-department" name="department" class="cps-select">
                    <option value="general" @selected(old('department') === 'general')>{{ __('সাধারণ') }}</option>
                    <option value="technical" @selected(old('department') === 'technical')>{{ __('টেকনিক্যাল') }}</option>
                    <option value="billing" @selected(old('department') === 'billing')>{{ __('বিলিং') }}</option>
                    <option value="payment_gateway" @selected(old('department') === 'payment_gateway')>{{ __('পেমেন্ট গেটওয়ে') }}</option>
                </select>
            </div>
            <div>
                <label for="ticket-priority" class="cps-label">{{ __('অগ্রাধিকার') }}</label>
                <select id="ticket-priority" name="priority" class="cps-select">
                    <option value="low" @selected(old('priority') === 'low')>{{ __('কম') }}</option>
                    <option value="medium" @selected(old('priority', 'medium') === 'medium')>{{ __('মাঝারি') }}</option>
                    <option value="high" @selected(old('priority') === 'high')>{{ __('জরুরি') }}</option>
                </select>
            </div>
        </div>

        <div class="cps-field">
            <label for="ticket-message" class="cps-label">{{ __('বিস্তারিত বিবরণ') }}<span style="color: #e11d48; margin-left: 2px;">*</span></label>
            <textarea id="ticket-message" name="message" maxlength="5000" rows="3" placeholder="{{ __('আপনার সমস্যাটি বিস্তারিত লিখুন...') }}" class="cps-textarea" @error('message') style="border-color: #e11d48; background: #fff1f2;" @enderror>{{ old('message') }}</textarea>
            @error('message')<p class="cps-error">{{ $message }}</p>@enderror
        </div>

        <div class="cps-field">
            <label for="ticket-attachment" class="cps-label">{{ __('ছবি বা ফাইল সংযুক্ত করুন (ঐচ্ছিক)') }}</label>
            <input id="ticket-attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf,.txt" style="width: 100%; font-size: 12px; color: #475569;">
            @error('attachment')<p class="cps-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="cps-submit-btn">{{ __('টিকিট জমা দিন') }}</button>
    </form>

    {{-- 5. My Support Tickets --}}
    <div style="display: flex; flex-direction: column; gap: 8px;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0 2px;">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('আমার টিকিটসমূহ') }}</h3>
            <button type="button" id="openTicketFormBtn" style="border: 0; background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 9999px; cursor: pointer;">+ {{ __('নতুন টিকিট') }}</button>
        </div>

        @forelse($tickets as $ticket)
            @php
                $tStatus = strtolower((string) $ticket->status);
                $isClosed = in_array($tStatus, ['closed', 'resolved'], true);
                if ($isClosed) {
                    $badgeBg = '#dcfce7'; $badgeColor = '#15803d'; $statusLabel = $tStatus === 'resolved' ? 'সমাধান হয়েছে' : 'বন্ধ';
                } elseif ($tStatus === 'in_progress') {
                    $badgeBg = '#fef3c7'; $badgeColor = '#b45309'; $statusLabel = 'চলমান';
                } else {
                    $badgeBg = '#e0f2fe'; $badgeColor = '#0369a1'; $statusLabel = 'অপেক্ষমাণ';
                }
            @endphp
            <a href="{{ route('customer.portal.ticket', ['ticket' => $ticket->id]) }}"
               class="cps-ticket-row support-searchable {{ $isClosed ? 'closed' : '' }}">
                <div style="flex: 1; min-width: 0; padding-right: 4px;">
                    <p style="margin: 0; font-size: 12.5px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $ticket->subject }}
                    </p>
                    <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        #{{ $ticket->ticket_number }} · {{ $ticket->created_at?->format('d M, h:i A') ?? $ticket->updated_at?->format('d M, h:i A') }}
                    </p>
                </div>
                <span class="cps-badge" style="background: {{ $badgeBg }}; color: {{ $badgeColor }};">{{ $statusLabel }}</span>
            </a>
        @empty
            <div class="cps-card" style="text-align: center; padding: 18px 14px; color: #64748b;">
                <p style="margin: 0; font-size: 12.5px; font-weight: 600;">{{ __('কোনো সাপোর্ট টিকিট নেই।') }}</p>
            </div>
        @endforelse
    </div>

    {{-- 6. Frequently Asked Questions (FAQ) --}}
    @if($dashboardFaqs->isNotEmpty())
    <div style="display: flex; flex-direction: column; gap: 8px;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0 2px;">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('সাধারণ প্রশ্নোত্তর (FAQ)') }}</h3>
            <a href="{{ route('customer.portal.faq') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">{{ __('সব দেখুন') }} →</a>
        </div>
        <div class="cps-card" style="padding: 0; overflow: hidden;">
            @foreach($dashboardFaqs as $faq)
                <details class="cps-faq-item support-searchable">
                    <summary class="cps-faq-summary">
                        <span style="display: flex; align-items: center; gap: 9px; min-width: 0;">
                            <span style="width: 24px; height: 24px; border-radius: 9999px; background: #e0f2fe; color: #0284c7; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; flex-shrink: 0;">?</span>
                            <span style="min-width: 0;">{{ $faq->localizedQuestion() }}</span>
                        </span>
                        <i class="fas fa-chevron-right" style="font-size: 10px; color: #94a3b8; flex-shrink: 0;"></i>
                    </summary>
                    <p style="margin: 0; padding: 0 14px 12px 47px; font-size: 12px; color: #475569; line-height: 1.5;">
                        {{ $faq->localizedAnswer() }}
                    </p>
                </details>
            @endforeach
        </div>
    </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('ticket-form');
    const openBtn = document.getElementById('openTicketFormBtn');
    const closeBtn = document.getElementById('closeTicketFormBtn');

    const showForm = (dept, subject) => {
        if (!form) return;
        form.classList.remove('hidden');
        if (dept) {
            const deptEl = form.querySelector('[name="department"]');
            if (deptEl) deptEl.value = dept;
        }
        if (subject) {
            const subjEl = form.querySelector('[name="subject"]');
            if (subjEl) subjEl.value = subject;
        }
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    if (openBtn) openBtn.addEventListener('click', () => showForm());
    if (closeBtn && form) closeBtn.addEventListener('click', () => form.classList.add('hidden'));

    document.querySelectorAll('[data-cat-subject]').forEach((btn) => {
        btn.addEventListener('click', () => {
            showForm(btn.getAttribute('data-cat-dept'), btn.getAttribute('data-cat-subject'));
        });
    });

    const searchInput = document.getElementById('support-live-search');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.support-searchable').forEach((el) => {
                el.classList.toggle('hidden', q !== '' && !el.textContent.toLowerCase().includes(q));
            });
        });
    }
});
</script>
@endpush
