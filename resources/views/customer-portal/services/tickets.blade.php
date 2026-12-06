@extends('customer-portal.layouts.app')

@section('title', __('Support'))

@section('hero')
<div class="relative flex items-end justify-between gap-2 pb-1">
    <div class="min-w-0 z-10 pb-5">
        <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-tight">{{ __('Need Help?') }}</h2>
        <p class="text-[11.5px] text-pink-100/95 mt-0.5">{{ __("We're here to support you 24/7") }}</p>
        {{-- Curved Golden-Orange Underline --}}
        <svg viewBox="0 0 110 12" class="w-24 h-2.5 mt-1.5" aria-hidden="true">
            <path d="M2,8 Q50,1 106,6" fill="none" stroke="#f59e0b" stroke-width="3" stroke-linecap="round"/>
        </svg>
    </div>

    {{-- Support Agent Photo flush onto bottom of Hero --}}
    <div class="relative w-36 sm:w-44 h-28 sm:h-32 flex items-end justify-end flex-shrink-0 -mb-2">
        <svg viewBox="0 0 150 104" class="absolute inset-0 w-full h-full pointer-events-none" aria-hidden="true">
            <path d="M18,104 C12,68 44,30 96,24 C124,21 148,40 148,72 L148,104 Z" fill="#f97316"/>
            <path d="M38,104 C42,74 68,50 108,46 C128,44 144,56 148,76 L148,104 Z" fill="#fb923c" fill-opacity="0.65"/>
            <line x1="8" y1="20" x2="18" y2="27" stroke="#fbbf24" stroke-width="2.8" stroke-linecap="round"/>
            <line x1="3" y1="34" x2="15" y2="34" stroke="#fbbf24" stroke-width="2.8" stroke-linecap="round"/>
            <line x1="9" y1="47" x2="19" y2="42" stroke="#fbbf24" stroke-width="2.8" stroke-linecap="round"/>
        </svg>
        <img src="{{ asset('images/portal-support-agent.png') }}"
             alt="{{ __('Customer Support') }}"
             class="relative z-10 h-28 sm:h-32 w-auto object-contain object-bottom drop-shadow-sm">
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    {{-- Floating Search Bar overlapping bottom of Hero --}}
    <div class="relative z-20">
        <i class="fas fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-600 text-sm pointer-events-none" aria-hidden="true"></i>
        <input type="search"
               id="support-live-search"
               aria-label="{{ __('Search for help, issues or topics...') }}"
               placeholder="{{ __('Search for help, issues or topics...') }}"
               class="w-full h-11 pl-10 pr-4 rounded-2xl bg-white text-slate-800 placeholder:text-slate-400 text-xs sm:text-sm font-medium shadow-md border border-pink-100 focus:outline-none focus:ring-2 focus:ring-pink-300">
    </div>

    {{-- 1. Report an Issue Categories (Direct on background, pastel tiles + chevrons) --}}
    <div class="space-y-2.5">
        <div class="px-0.5">
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">{{ __('Report an Issue') }}</h3>
            <p class="text-[11px] text-slate-600 mt-0.5">{{ __('Select a category to create a support ticket') }}</p>
        </div>

        <div class="grid grid-cols-3 gap-2">
            @foreach([
                ['Internet Not Working', 'technical', 'wifi', 'bg-gradient-to-b from-[#fff5fa] to-[#ffe4f2] border-white ring-1 ring-pink-100/80 text-[#e10b72]'],
                ['Slow Internet', 'technical', 'gauge', 'bg-gradient-to-b from-[#fff9f2] to-[#ffeedd] border-white ring-1 ring-amber-100/80 text-[#ea580c]'],
                ['Package & Plan', 'general', 'layers', 'bg-gradient-to-b from-[#f9f5ff] to-[#eee3ff] border-white ring-1 ring-purple-100/80 text-[#7c3aed]'],
                ['Billing & Payment', 'billing', 'card', 'bg-gradient-to-b from-[#fff5fa] to-[#ffe4f2] border-white ring-1 ring-pink-100/80 text-[#e10b72]'],
                ['Router & Setup', 'technical', 'router', 'bg-gradient-to-b from-[#f9f5ff] to-[#eee3ff] border-white ring-1 ring-purple-100/80 text-[#7c3aed]'],
                ['Other Issues', 'general', 'grid', 'bg-gradient-to-b from-[#fff9f2] to-[#ffeedd] border-white ring-1 ring-amber-100/80 text-[#ea580c]'],
            ] as [$catLabel, $dept, $svgKind, $cls])
                <button type="button"
                        onclick="
                            const f = document.getElementById('ticket-form');
                            f.classList.remove('hidden');
                            f.querySelector('[name=department]').value = '{{ $dept }}';
                            f.querySelector('[name=subject]').value = '{{ __($catLabel) }}';
                            f.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        "
                        class="support-searchable rounded-2xl border-2 p-2.5 text-left transition hover:shadow-sm shadow-2xs cursor-pointer flex items-center justify-between gap-1 {{ $cls }}">
                    <div class="min-w-0">
                        @if($svgKind === 'wifi')
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><circle cx="12" cy="20" r="1"/></svg>
                        @elseif($svgKind === 'gauge')
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 14l4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/></svg>
                        @elseif($svgKind === 'layers')
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                        @elseif($svgKind === 'card')
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        @elseif($svgKind === 'router')
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="14" width="20" height="6" rx="2"/><path d="M6 14V7M18 14V7"/><circle cx="7" cy="17" r="0.8" fill="currentColor"/><circle cx="11" cy="17" r="0.8" fill="currentColor"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" class="w-5 h-5 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        @endif
                        <span class="text-[10.5px] font-bold text-slate-900 leading-tight block">{{ __($catLabel) }}</span>
                    </div>
                    <i class="fas fa-chevron-right text-[10px] opacity-80 flex-shrink-0" aria-hidden="true"></i>
                </button>
            @endforeach
        </div>
    </div>

    {{-- 2. Create Support Ticket Form --}}
    @php
        $hasTicketErrors = $errors->hasAny(['subject', 'department', 'priority', 'message', 'attachment']);
    @endphp
    <form id="ticket-form"
          method="POST"
          action="{{ route('customer.portal.ticket.store', ['tenant' => $tenant->slug]) }}"
          enctype="multipart/form-data"
          class="{{ $hasTicketErrors ? '' : 'hidden' }} rounded-2xl bg-white border border-pink-200 p-4 space-y-3 shadow-sm">
        @csrf
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-900">{{ __('Create Support Ticket') }}</h3>
            <button type="button" onclick="document.getElementById('ticket-form').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xs cursor-pointer" aria-label="{{ __('Close') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <input name="subject" value="{{ old('subject') }}" required placeholder="{{ __('Subject') }}" class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
        <div class="grid grid-cols-2 gap-2">
            <select name="department" class="w-full h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
                <option value="general" @selected(old('department') === 'general')>{{ __('General') }}</option>
                <option value="technical" @selected(old('department') === 'technical')>{{ __('Technical') }}</option>
                <option value="billing" @selected(old('department') === 'billing')>{{ __('Billing') }}</option>
                <option value="payment_gateway" @selected(old('department') === 'payment_gateway')>{{ __('Payment Gateway') }}</option>
            </select>
            <select name="priority" class="w-full h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
                <option value="low" @selected(old('priority') === 'low')>{{ __('Low priority') }}</option>
                <option value="medium" @selected(old('priority', 'medium') === 'medium')>{{ __('Medium priority') }}</option>
                <option value="high" @selected(old('priority') === 'high')>{{ __('High priority') }}</option>
            </select>
        </div>
        <textarea name="message" required maxlength="5000" rows="3" placeholder="{{ __('Describe your issue') }}" class="w-full p-3 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">{{ old('message') }}</textarea>
        <div>
            <label for="ticket-attachment" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Attachment (optional)') }}</label>
            <input id="ticket-attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf,.txt" class="w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-pink-50 file:text-[#d80e6e] hover:file:bg-pink-100 cursor-pointer">
        </div>
        <button type="submit" class="w-full h-9 rounded-full bg-gradient-to-r from-[#d80e6e] to-[#a9106b] text-white text-xs font-bold shadow-xs cursor-pointer">{{ __('Create ticket') }}</button>
    </form>

    {{-- 3. My Tickets --}}
    <div class="space-y-2">
        @if($tickets->isNotEmpty())
            @foreach($tickets as $ticket)
            @php
                $tStatus = strtolower((string) $ticket->status);
                $isClosed = in_array($tStatus, ['closed', 'resolved'], true);
                if ($isClosed) {
                    $statusBadgeClass = 'bg-emerald-50 border-emerald-200/70 text-emerald-700';
                } elseif ($tStatus === 'in_progress') {
                    $statusBadgeClass = 'bg-amber-50 border-amber-200/70 text-amber-700';
                } else {
                    $statusBadgeClass = 'bg-pink-50 border-pink-200/70 text-[#d80e6e]';
                }
                if ($tStatus === 'in_progress') {
                    $statusLabel = 'In Progress';
                } elseif ($tStatus === 'open' || $tStatus === '') {
                    $statusLabel = 'Pending';
                } else {
                    $statusLabel = ucfirst($tStatus);
                }
            @endphp
            <a href="{{ route('customer.portal.ticket', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]) }}"
               class="support-searchable block rounded-2xl border border-pink-100/80 border-l-4 {{ $isClosed ? 'border-l-emerald-500' : 'border-l-[#ec0075]' }} bg-white p-3.5 shadow-sm hover:border-[#ec0075]/50 transition">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl {{ $isClosed ? 'bg-emerald-50 text-emerald-600' : 'bg-pink-50 text-[#ec0075]' }} flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-ticket -rotate-45 text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight">{{ $isClosed ? __('Closed Ticket') : __('My Open Ticket') }}</p>
                            <p class="text-[11px] text-slate-600 truncate mt-0.5">#{{ $ticket->ticket_number }} &middot; {{ $ticket->subject }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ __('Opened') }}: {{ $ticket->created_at?->format('d M, h:i A') ?? $ticket->updated_at?->format('d M, h:i A') }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold capitalize {{ $statusBadgeClass }}">
                            <i class="{{ $isClosed ? 'fas fa-circle-check' : 'far fa-clock' }} text-[9px]"></i>
                            <span>{{ __($statusLabel) }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-slate-400 text-xs"></i>
                    </div>
                </div>
            </a>
        @endforeach
        @else
            <button type="button"
                    onclick="const f = document.getElementById('ticket-form'); f.classList.remove('hidden'); f.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                    class="w-full text-left rounded-2xl border border-pink-100/80 border-l-4 border-l-[#ec0075] bg-white p-3.5 shadow-sm hover:border-[#ec0075]/50 transition cursor-pointer">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-pink-50 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-ticket -rotate-45 text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight">{{ __('My Open Ticket') }}</p>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ __('No open tickets — tap to create one') }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200/70 px-2.5 py-1 text-[10px] font-bold text-emerald-700">
                            <i class="fas fa-circle-check text-[9px]"></i>
                            <span>{{ __('All Clear') }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-slate-400 text-xs"></i>
                    </div>
                </div>
            </button>
        @endif
    </div>

    {{-- 4. Two-Column Live Chat & Call Support --}}
    <div class="grid grid-cols-2 gap-2.5">
        <button type="button"
                onclick="const f = document.getElementById('ticket-form'); f.classList.remove('hidden'); f.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                class="rounded-2xl bg-gradient-to-r from-[#ec0075] to-[#b50966] hover:opacity-95 text-white p-3 shadow-sm flex items-center justify-between gap-2 text-left transition cursor-pointer">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full bg-white/20 border border-white/30 flex items-center justify-center flex-shrink-0">
                    <i class="far fa-comment-dots text-sm"></i>
                </span>
                <div class="min-w-0 leading-tight">
                    <p class="text-xs font-extrabold truncate">{{ __('Live Chat') }}</p>
                    <p class="text-[9.5px] text-pink-100 truncate mt-0.5">{{ __('Chat with our support team') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-[11px] text-white/90 flex-shrink-0"></i>
        </button>

        <a href="{{ !empty($supportPhoneDial) ? 'tel:' . $supportPhoneDial : '#ticket-form' }}"
           class="rounded-2xl bg-gradient-to-r from-[#f59e0b] to-[#ea580c] hover:opacity-95 text-white p-3 shadow-sm flex items-center justify-between gap-2 transition">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full bg-white/20 border border-white/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-phone text-sm"></i>
                </span>
                <div class="min-w-0 leading-tight">
                    <p class="text-xs font-extrabold truncate">{{ __('Call Support') }}</p>
                    <p class="text-[10px] font-mono text-amber-50 truncate mt-0.5">{{ !empty($supportPhone) ? $supportPhone : __('24/7 Helpdesk') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-[11px] text-white/90 flex-shrink-0"></i>
        </a>
    </div>

    {{-- 5. Frequently Asked Questions (FAQ) --}}
    <div class="space-y-2">
        <div class="flex items-center justify-between px-0.5">
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">{{ __('Frequently Asked Questions (FAQ)') }}</h3>
            <button type="button" id="faq-toggle-all" class="text-[11px] font-bold text-[#c20d65] hover:underline cursor-pointer">{{ __('View All') }}</button>
        </div>
        <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
            @foreach([
                ['How can I pay my internet bill?', 'Go to the Billing tab, select your preferred payment gateway (bKash, Nagad, Rocket or Card), and tap Pay Now.'],
                ['How can I change my internet package?', 'Open My Internet or tap Upgrade Package to request a new speed plan from our support team.'],
                ['What should I do if my internet is not working?', 'Restart your router and ONU for 30 seconds. If the red LOS light blinks or connection stays offline, open a ticket above.'],
            ] as [$q, $a])
                <details class="support-searchable group">
                    <summary class="list-none px-3.5 py-2.5 flex items-center justify-between gap-2.5 cursor-pointer hover:bg-pink-50/30 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-full border border-pink-300 bg-pink-50/70 text-[#ec0075] inline-flex items-center justify-center text-[11px] font-bold flex-shrink-0">?</span>
                            <span class="text-[11.5px] font-bold text-slate-800 truncate">{{ __($q) }}</span>
                        </div>
                        <i class="fas fa-chevron-right text-[10px] text-slate-400 group-open:rotate-90 transition-transform flex-shrink-0"></i>
                    </summary>
                    <p class="px-12 pb-3 text-[11px] text-slate-600 leading-relaxed">{{ __($a) }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('support-live-search');
    if (input) {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll('.support-searchable').forEach((el) => {
                el.classList.toggle('hidden', q !== '' && !el.textContent.toLowerCase().includes(q));
            });
        });
    }

    const faqToggleAll = document.getElementById('faq-toggle-all');
    if (faqToggleAll) {
        faqToggleAll.addEventListener('click', () => {
            const items = document.querySelectorAll('details.support-searchable');
            const anyClosed = Array.from(items).some((item) => !item.open);
            items.forEach((item) => {
                item.open = anyClosed;
            });
            faqToggleAll.textContent = anyClosed ? @json(__('Collapse All')) : @json(__('View All'));
        });
    }
});
</script>
@endpush
