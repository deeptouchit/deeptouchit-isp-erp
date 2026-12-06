@extends('customer-portal.layouts.app')

@section('title', __('Support'))

@section('hero')
<div class="pb-1">
    <div class="relative flex items-end justify-between gap-2">
        <div class="min-w-0 z-10 pb-4">
            <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-tight">{{ __('Need Help?') }}</h2>
            <p class="text-[11.5px] text-pink-100/95 mt-0.5">{{ __("We're here to support you 24/7") }}</p>
            {{-- Curved Golden-Orange Underline --}}
            <svg viewBox="0 0 110 12" class="w-24 h-2.5 mt-1.5" aria-hidden="true">
                <path d="M2,8 Q50,1 106,6" fill="none" stroke="#f59e0b" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>

        {{-- Support Agent Photo flush onto top of Search Bar --}}
        <div class="relative w-36 sm:w-44 h-28 sm:h-32 flex items-end justify-end flex-shrink-0">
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

    {{-- Floating Search Bar flush beneath Agent --}}
    <div class="relative z-20">
        <i class="fas fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-600 text-sm pointer-events-none" aria-hidden="true"></i>
        <input type="search"
               id="support-live-search"
               aria-label="{{ __('Search for help, issues or topics...') }}"
               placeholder="{{ __('Search for help, issues or topics...') }}"
               class="w-full h-11 pl-10 pr-4 rounded-2xl bg-white text-slate-800 placeholder:text-slate-400 text-xs sm:text-sm font-medium shadow-md border border-pink-100 focus:outline-none focus:ring-2 focus:ring-white/80">
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5 pt-7">
    {{-- 1. Report an Issue Categories (Direct on background, pastel tiles + chevrons) --}}
    <div class="space-y-2.5">
        <div class="flex items-center justify-between gap-2 px-0.5">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">{{ __('Report an Issue') }}</h3>
                <p class="text-[11px] text-slate-600 mt-0.5">{{ __('Select a category to create a support ticket') }}</p>
            </div>
            <button type="button"
                    onclick="document.getElementById('ticket-form').classList.toggle('hidden')"
                    class="h-8 px-3 rounded-full bg-white hover:bg-pink-50 text-[#d80e6e] text-[11px] font-bold border border-pink-200/80 shadow-2xs transition flex items-center gap-1 flex-shrink-0 cursor-pointer">
                <i class="fas fa-plus text-[9px]"></i>
                <span>{{ __('New ticket') }}</span>
            </button>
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
    <form id="ticket-form" method="POST" action="{{ route('customer.portal.ticket.store', ['tenant' => $tenant->slug]) }}"
          class="hidden rounded-2xl bg-white border border-pink-200 p-4 space-y-3 shadow-sm">
        @csrf
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-900">{{ __('Create Support Ticket') }}</h3>
            <button type="button" onclick="document.getElementById('ticket-form').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xs cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <input name="subject" required placeholder="{{ __('Subject') }}" class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
        <div class="grid grid-cols-2 gap-2">
            <select name="department" class="w-full h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
                <option value="general">{{ __('General') }}</option>
                <option value="technical">{{ __('Technical') }}</option>
                <option value="billing">{{ __('Billing') }}</option>
                <option value="payment_gateway">{{ __('Payment Gateway') }}</option>
            </select>
            <select name="priority" class="w-full h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
                <option value="low">{{ __('Low priority') }}</option>
                <option value="medium" selected>{{ __('Medium priority') }}</option>
                <option value="high">{{ __('High priority') }}</option>
            </select>
        </div>
        <textarea name="message" required maxlength="5000" rows="3" placeholder="{{ __('Describe your issue') }}" class="w-full p-3 rounded-lg border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none"></textarea>
        <button class="w-full h-9 rounded-full bg-gradient-to-r from-[#d80e6e] to-[#a9106b] text-white text-xs font-bold shadow-xs cursor-pointer">{{ __('Create ticket') }}</button>
    </form>

    {{-- 3. My Tickets List --}}
    <div class="space-y-2.5">
        @forelse($tickets as $ticket)
            <a href="{{ route('customer.portal.ticket', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]) }}"
               class="block rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm hover:border-[#d80e6e]/50 transition">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-pink-50 text-[#d80e6e] flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-ticket text-xs"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $ticket->subject }}</p>
                            <p class="text-[10.5px] text-slate-500 font-mono">#{{ $ticket->ticket_number }} · {{ $ticket->updated_at?->format('d M Y, h:i A') }}</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-bold capitalize flex-shrink-0">
                        {{ $ticket->status }}
                    </span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-pink-200 bg-white p-6 text-center text-xs text-slate-500">
                <i class="fas fa-headset text-[#d80e6e] text-lg mb-2 block"></i>
                {{ __('No support tickets found.') }}
            </div>
        @endforelse
    </div>

    @if($tickets->hasPages())
        <div>{{ $tickets->links() }}</div>
    @endif

    {{-- 4. Direct Call / Help Strip --}}
    @if(!empty($tenant->phone))
    <a href="tel:{{ $tenant->phone }}"
       class="rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 text-white p-3.5 shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center">
                <i class="fas fa-phone text-sm"></i>
            </span>
            <div>
                <p class="text-xs font-bold">{{ __('Call Support') }}</p>
                <p class="text-[11px] font-mono text-amber-50">{{ $tenant->phone }}</p>
            </div>
        </div>
        <i class="fas fa-chevron-right text-xs"></i>
    </a>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('support-live-search');
    if (!input) return;
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        document.querySelectorAll('.support-searchable').forEach((el) => {
            el.classList.toggle('hidden', q !== '' && !el.textContent.toLowerCase().includes(q));
        });
    });
});
</script>
@endpush
