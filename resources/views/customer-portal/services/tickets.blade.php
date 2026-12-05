@extends('customer-portal.layouts.app')

@section('title', __('Support'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">{{ __('Need Help?') }}</h2>
        <p class="text-[11px] text-pink-100/95">{{ __('We are here to support you 24/7') }}</p>
    </div>
    <button type="button"
            onclick="document.getElementById('ticket-form').classList.toggle('hidden')"
            class="h-9 px-3.5 rounded-full bg-white text-[#d80e6e] text-xs font-bold shadow-sm hover:bg-pink-50 transition flex items-center gap-1.5 flex-shrink-0 cursor-pointer">
        <i class="fas fa-plus text-[10px]"></i>
        <span>{{ __('New ticket') }}</span>
    </button>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    {{-- 1. Report an Issue Categories --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-4 shadow-md space-y-2.5">
        <div>
            <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ __('Report an Issue') }}</h3>
            <p class="text-[11px] text-slate-500">{{ __('Select a category to create a support ticket') }}</p>
        </div>

        <div class="grid grid-cols-3 gap-2">
            @foreach([
                ['Internet Not Working', 'technical', 'fa-wifi', 'bg-pink-50 text-[#d80e6e] border-pink-100'],
                ['Slow Internet', 'technical', 'fa-gauge-high', 'bg-amber-50 text-amber-600 border-amber-100'],
                ['Package & Plan', 'general', 'fa-layer-group', 'bg-purple-50 text-purple-600 border-purple-100'],
                ['Billing & Payment', 'billing', 'fa-credit-card', 'bg-rose-50 text-rose-600 border-rose-100'],
                ['Router & Setup', 'technical', 'fa-router', 'bg-indigo-50 text-indigo-600 border-indigo-100'],
                ['Other Issues', 'general', 'fa-grid-2', 'bg-orange-50 text-orange-600 border-orange-100'],
            ] as [$catLabel, $dept, $icon, $cls])
                <button type="button"
                        onclick="
                            const f = document.getElementById('ticket-form');
                            f.classList.remove('hidden');
                            f.querySelector('[name=department]').value = '{{ $dept }}';
                            f.querySelector('[name=subject]').value = '{{ __($catLabel) }}';
                            f.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        "
                        class="rounded-xl border p-2.5 text-left transition hover:shadow-xs cursor-pointer {{ $cls }}">
                    <i class="fas {{ $icon }} text-sm mb-1 block"></i>
                    <span class="text-[10.5px] font-bold text-slate-800 leading-tight block">{{ __($catLabel) }}</span>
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
