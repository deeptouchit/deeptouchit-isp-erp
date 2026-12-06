@extends('customer-portal.layouts.app')

@section('title', __('Bill & Payment'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <div class="flex items-center gap-2">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-white flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/>
                <path d="M14 3v5h5"/>
                <path d="M9 12h6M9 16h4"/>
            </svg>
            <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">{{ __('Billing') }}</h2>
        </div>
        <p class="mt-0.5 text-[11px] text-pink-100/95">{{ __('Your bills, payments and invoices in one place') }}</p>
    </div>

    {{-- Rolled Invoice Scroll + Wi-Fi + Pink Check SVG --}}
    <svg viewBox="0 0 92 68" class="w-22 h-16 flex-shrink-0 drop-shadow-sm" aria-hidden="true">
        {{-- Gold Sparkles --}}
        <line x1="8" y1="18" x2="16" y2="23" stroke="#fbbf24" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="5" y1="30" x2="14" y2="30" stroke="#f59e0b" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="10" y1="41" x2="17" y2="37" stroke="#fbbf24" stroke-width="2.4" stroke-linecap="round"/>
        {{-- Rolled Invoice Paper --}}
        <path d="M28,12 C28,9 30,7 33,7 L68,7 C72,7 74,10 72,14 L63,53 C62,56 59,58 56,58 L22,58 C19,58 18,55 19,52 Z" fill="#ffffff"/>
        <path d="M18,52 L55,52 C57,52 59,54 58,56 C57,58 55,58 53,58 L21,58 C18,58 17,55 18,52 Z" fill="#fce7f3"/>
        {{-- Wi-Fi Arcs on Invoice --}}
        <path d="M40,24a12,12 0 0,1 16,0" fill="none" stroke="#ec0075" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M43.5,28a7,7 0 0,1 9,0" fill="none" stroke="#ec0075" stroke-width="2.2" stroke-linecap="round"/>
        <circle cx="48" cy="32.5" r="1.6" fill="#ec0075"/>
        {{-- Invoice Lines --}}
        <rect x="36" y="38" width="21" height="2.4" rx="1.2" fill="#f9a8d4"/>
        <rect x="34" y="44" width="16" height="2.4" rx="1.2" fill="#f9a8d4"/>
        {{-- Pink Check Badge --}}
        <circle cx="71" cy="48" r="10.5" fill="#ec4899" stroke="#ffffff" stroke-width="2"/>
        <path d="M66.8,48.2 L69.8,51.2 L75.5,45.2" fill="none" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</div>
@endsection

@section('content')
@php
    $outstandingAmount = $currentInvoice ? (float) $currentInvoice->due_amount : (float) ($customer->due_amount ?? 0);
    $dueDateObj = $currentInvoice?->due_date ?? $customer?->expiry_date;
    $daysDiff = $dueDateObj ? (int) \Carbon\Carbon::today()->diffInDays($dueDateObj, false) : null;
    if ($outstandingAmount <= 0 && ($currentInvoice?->status ?? '') === 'paid') {
        $dueBadgeText = __('Paid');
        $dueBadgeClass = 'bg-emerald-100 text-emerald-700';
    } elseif ($daysDiff === null) {
        $dueBadgeText = $currentInvoice ? $currentInvoice->status_badge['label'] : __('Up to date');
        $dueBadgeClass = 'bg-amber-100/90 text-amber-800';
    } elseif ($daysDiff > 0) {
        $dueBadgeText = __('Due in :count days', ['count' => $daysDiff]);
        $dueBadgeClass = 'bg-amber-100/90 text-amber-800';
    } elseif ($daysDiff === 0) {
        $dueBadgeText = __('Due today');
        $dueBadgeClass = 'bg-amber-100 text-amber-800';
    } else {
        $dueBadgeText = __('Overdue by :count days', ['count' => abs($daysDiff)]);
        $dueBadgeClass = 'bg-rose-100 text-rose-700';
    }
@endphp
<section class="space-y-3">
    {{-- 1. Floating Outstanding Bill Card (Exact Mockup Match) --}}
    @if(!($hasFilters ?? false))
    <div class="relative overflow-hidden rounded-2xl bg-white border border-pink-100/80 p-4 shadow-md space-y-3.5">
        {{-- Soft Pink Wave at Bottom --}}
        <svg viewBox="0 0 400 70" preserveAspectRatio="none" aria-hidden="true"
             class="pointer-events-none absolute inset-x-0 bottom-0 w-full h-16 opacity-90">
            <path d="M0,32 C85,5 155,55 245,28 C315,6 365,24 400,14 L400,70 L0,70 Z" fill="#fce7f3"/>
            <path d="M0,48 C95,22 185,62 290,34 C345,20 378,34 400,28 L400,70 L0,70 Z" fill="#f9a8d4" fill-opacity="0.38"/>
        </svg>

        <div class="relative z-10 grid grid-cols-2 gap-3 items-start">
            <div class="pr-2 border-r border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#ec0075] text-white inline-flex items-center justify-center text-xs font-extrabold flex-shrink-0 shadow-2xs">
                        <i class="fas fa-exclamation" aria-hidden="true"></i>
                    </span>
                    <p class="text-xs font-bold text-slate-800 truncate">{{ __('Outstanding Bill') }}</p>
                    <span class="sr-only">Current Bill</span>
                </div>
                <p class="mt-1.5 text-2xl sm:text-[26px] font-extrabold font-mono text-[#c20d65] tracking-tight leading-none">
                    @currency($outstandingAmount)
                </p>
                <p class="mt-1.5 text-[11px] text-slate-500 font-mono truncate">
                    @if($currentInvoice)
                        {{ __('Invoice') }} #{{ $currentInvoice->invoice_no }}
                    @else
                        {{ __('No pending invoice') }}
                    @endif
                </p>
            </div>

            <div class="pl-1 flex flex-col justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg border border-pink-200 bg-pink-50/70 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                        <i class="far fa-calendar text-sm" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[10px] text-slate-500">{{ __('Due Date') }}</p>
                        <p class="text-xs font-extrabold text-slate-900 truncate mt-0.5">{{ $dueDateObj?->format('d M, Y') ?? '—' }}</p>
                    </div>
                </div>
                <div>
                    <span class="inline-block rounded-full px-3 py-1 text-[10.5px] font-bold {{ $dueBadgeClass }}">
                        {{ $dueBadgeText }}
                    </span>
                </div>
            </div>
        </div>

        @if($currentInvoice && (float) $currentInvoice->due_amount > 0 && !in_array($currentInvoice->status, ['paid', 'cancelled'], true))
            <button type="button"
                    data-pay-intent-url="{{ route('customer.portal.payment-intent', ['tenant' => $tenant->slug, 'invoice' => $currentInvoice->id]) }}"
                    class="portal-pay-now-btn relative z-10 w-full h-10 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-xs sm:text-sm font-bold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fas fa-paper-plane text-xs" aria-hidden="true"></i>
                <span>{{ __('Pay Now') }}</span>
                <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
            </button>
        @elseif($outstandingAmount > 0 && $invoices->isNotEmpty())
            <button type="button"
                    data-pay-intent-url="{{ route('customer.portal.payment-intent', ['tenant' => $tenant->slug, 'invoice' => $invoices->first()->id]) }}"
                    class="portal-pay-now-btn relative z-10 w-full h-10 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-xs sm:text-sm font-bold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fas fa-paper-plane text-xs" aria-hidden="true"></i>
                <span>{{ __('Pay Now') }}</span>
                <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
            </button>
        @endif
    </div>
    @endif

    {{-- 2. Four Quick Action Tiles (Exact Mockup Match) --}}
    <div class="grid grid-cols-4 gap-2">
        <a href="#invoice-list"
           class="rounded-2xl bg-gradient-to-b from-white to-[#fff0f7] hover:to-[#ffe3f0] border-2 border-white ring-1 ring-pink-100/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-sm">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#e10b72]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/>
                <path d="M14 3v5h5"/>
                <path d="M9 12h6M9 16h4"/>
            </svg>
            <span class="text-[10px] font-bold text-slate-800 leading-tight">{{ __('All Invoices') }}</span>
        </a>

        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-gradient-to-b from-white to-[#fff5eb] hover:to-[#ffebd6] border-2 border-white ring-1 ring-amber-100/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-sm">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#ea580c]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="2" y="5" width="20" height="14" rx="2"/>
                <line x1="2" y1="10" x2="22" y2="10"/>
                <circle cx="17.5" cy="14.5" r="0.8" fill="currentColor"/>
            </svg>
            <span class="text-[10px] font-bold text-slate-800 leading-tight">{{ __('Payment History') }}</span>
            <span class="sr-only">Payment History</span>
        </a>

        <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-gradient-to-b from-white to-[#fff1f4] hover:to-[#ffe2e8] border-2 border-white ring-1 ring-rose-100/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-sm">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#e11d48]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="17" rx="2.5"/>
                <path d="M8 2v4M16 2v4M3 9h18"/>
                <path d="M12 13v4M10 15h4"/>
            </svg>
            <span class="text-[10px] font-bold text-slate-800 leading-tight">{{ __('Auto Pay') }}</span>
        </a>

        @if(!empty($currentInvoice))
        <a href="{{ route('customer.portal.invoice.receipt', [$tenant, $currentInvoice, 'download' => 1]) }}"
           class="rounded-2xl bg-gradient-to-b from-white to-[#f6f0ff] hover:to-[#ebe0ff] border-2 border-white ring-1 ring-purple-100/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-sm">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#c026d3]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12m0 0-4-4m4 4 4-4"/>
                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
            </svg>
            <span class="text-[10px] font-bold text-slate-800 leading-tight">{{ __('Download Invoice') }}</span>
        </a>
        @else
        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-gradient-to-b from-white to-[#f6f0ff] hover:to-[#ebe0ff] border-2 border-white ring-1 ring-purple-100/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-sm">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#c026d3]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12m0 0-4-4m4 4 4-4"/>
                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
            </svg>
            <span class="text-[10px] font-bold text-slate-800 leading-tight">{{ __('Download Invoice') }}</span>
        </a>
        @endif
    </div>

    {{-- 3. Real Invoice Timeline (Horizontal Connected Nodes) --}}
    @if(!($hasFilters ?? false) && $timelineInvoices->isNotEmpty())
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-chart-simple text-[#ec0075] text-xs"></i>
                <span>{{ __('Invoice Timeline') }}</span>
            </p>
            <a href="#invoice-list" class="text-[11px] font-bold text-[#c20d65] hover:underline">{{ __('View All') }} &rsaquo;</a>
        </div>
        <div class="grid grid-cols-{{ min(4, $timelineInvoices->count()) }} pt-1">
            @foreach($timelineInvoices as $tInv)
                @php
                    $tPaid = $tInv->status === 'paid';
                    $prevInv = !$loop->first ? $timelineInvoices[$loop->index - 1] : null;
                    $nextInv = !$loop->last ? $timelineInvoices[$loop->index + 1] : null;
                    $prevPaid = $prevInv && $prevInv->status === 'paid';
                    $nextPaid = $nextInv && $nextInv->status === 'paid';
                    $tMonth = $tInv->billing_month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $tInv->billing_month)
                        ? \Carbon\Carbon::createFromFormat('!Y-m', $tInv->billing_month)->translatedFormat('M Y')
                        : ($tInv->issue_date?->translatedFormat('M Y') ?? '—');
                @endphp
                <a href="{{ route('customer.portal.invoice', ['tenant' => $tenant->slug, 'invoice' => $tInv->id]) }}"
                   class="text-center space-y-1 group min-w-0">
                    <div class="flex items-center w-full">
                        @if(!$loop->first)
                            <span class="flex-1 h-0.5 {{ $prevPaid && $tPaid ? 'bg-emerald-500' : ($prevPaid ? 'bg-gradient-to-r from-emerald-500 to-[#ec0075]' : 'border-t-2 border-dashed border-slate-300 h-0') }}"></span>
                        @else
                            <span class="flex-1"></span>
                        @endif

                        @if($tPaid)
                            <span class="w-4 h-4 rounded-full bg-emerald-500 text-white inline-flex items-center justify-center text-[8px] flex-shrink-0 shadow-2xs">
                                <i class="fas fa-check"></i>
                            </span>
                        @else
                            <span class="w-4 h-4 rounded-full border-2 border-[#ec0075] bg-white inline-block flex-shrink-0"></span>
                        @endif

                        @if(!$loop->last)
                            <span class="flex-1 h-0.5 {{ $tPaid && $nextPaid ? 'bg-emerald-500' : ($tPaid ? 'bg-gradient-to-r from-emerald-500 to-[#ec0075]' : 'border-t-2 border-dashed border-slate-300 h-0') }}"></span>
                        @else
                            <span class="flex-1"></span>
                        @endif
                    </div>
                    <span class="inline-block rounded-full px-2 py-0.5 text-[9px] font-bold {{ $tPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-pink-50 text-[#c20d65]' }}">
                        {{ $tInv->status_badge['label'] }}
                    </span>
                    <p class="text-[9.5px] text-slate-500 truncate px-0.5">{{ $tMonth }}</p>
                    <p class="text-[10.5px] font-extrabold font-mono text-slate-900 truncate px-0.5">@currency($tInv->total_amount)</p>
                </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 4. Available Payment Gateways (Exact Mockup Match) --}}
    @if(!empty($gateways))
    <div class="space-y-2">
        <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5 px-0.5">
            <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#ec0075]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"/>
                <path d="M17 12h4v4h-4a2 2 0 0 1 0-4z"/>
            </svg>
            <span>{{ __('Pay with') }}</span>
        </p>
        @php
            $gwGridClass = match (min(5, max(2, count($gateways)))) {
                2 => 'grid-cols-2',
                3 => 'grid-cols-3',
                4 => 'grid-cols-4',
                default => 'grid-cols-5',
            };
        @endphp
        <div class="grid {{ $gwGridClass }} gap-1 sm:gap-1.5" id="portal-gateway-picker">
            @foreach($gateways as $gwSlug => $gw)
                @php
                    $gwKey = strtolower((string) $gwSlug);
                    $gwLabel = (string) ($gw['name'] ?? ucfirst($gwKey));
                    $isFirstGw = $loop->first;
                @endphp
                <button type="button"
                        data-gateway-key="{{ $gwKey }}"
                        aria-pressed="{{ $isFirstGw ? 'true' : 'false' }}"
                        class="portal-gw-btn relative rounded-xl px-1 py-1.5 flex items-center justify-center gap-1 text-[10px] sm:text-[11px] font-bold transition shadow-xs cursor-pointer {{ $isFirstGw ? 'bg-[#fff5fa] border-2 border-[#ec0075] text-slate-900' : 'bg-white border border-pink-100 text-slate-700 hover:border-pink-200' }}">
                    <span class="portal-gw-check {{ $isFirstGw ? 'inline-flex' : 'hidden' }} absolute top-0.5 right-0.5 w-3.5 h-3.5 rounded-full bg-[#ec0075] text-white items-center justify-center text-[7px] shadow-2xs">
                        <i class="fas fa-check"></i>
                    </span>
                    @if(!empty($gw['logo_url']))
                        <img src="{{ $gw['logo_url'] }}" alt="{{ $gwLabel }}" class="h-7 sm:h-8 w-auto max-w-[44px] object-contain rounded flex-shrink-0">
                    @elseif(str_contains($gwKey, 'bkash'))
                        <svg viewBox="0 0 24 24" class="w-6 h-6 sm:w-7 sm:h-7 text-[#e2136e] flex-shrink-0" fill="currentColor" aria-hidden="true">
                            <path d="M3 4l9 5-3 7L3 4zm9 5l9-2-6 9-3-7zm-3 7l6 0-4 5-2-5z"/>
                        </svg>
                    @elseif(str_contains($gwKey, 'nagad'))
                        <svg viewBox="0 0 24 24" class="w-6 h-6 sm:w-7 sm:h-7 flex-shrink-0" aria-hidden="true">
                            <circle cx="12" cy="13" r="7.5" fill="none" stroke="#f97316" stroke-width="3"/>
                            <path d="M11 4c2 2 4 4 2 7-1-2-3-2-2-7z" fill="#ef4444"/>
                        </svg>
                    @elseif(str_contains($gwKey, 'rocket'))
                        <svg viewBox="0 0 24 24" class="w-6 h-6 sm:w-7 sm:h-7 text-[#8b21aa] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2L11 13"/>
                            <path d="M22 2L15 22l-4-9-9-4 20-7z"/>
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" class="w-6 h-6 sm:w-7 sm:h-7 text-[#6d1b9c] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                            <line x1="2" y1="10" x2="22" y2="10"/>
                        </svg>
                    @endif
                    <span class="truncate">{{ $gwLabel }}</span>
                </button>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 5. Recent Transactions (Exact Mockup Match) --}}
    @if(!($hasFilters ?? false))
    <div class="rounded-2xl border border-pink-100/80 bg-white p-3.5 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-1.5">
                <i class="fas fa-clock-rotate-left text-[#ec0075] text-xs" aria-hidden="true"></i>
                <span>{{ __('Recent Transactions') }}</span>
            </h3>
            <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}" class="text-[11px] font-bold text-[#c20d65] hover:underline">{{ __('View All') }} &rsaquo;</a>
        </div>
        @forelse($recentPayments as $payment)
            @php
                $pmKey = strtolower((string) ($payment->payment_method ?? 'bkash'));
                $pmLogo = $gateways[$pmKey]['logo_url'] ?? null;
            @endphp
            <a href="{{ route('customer.portal.payment', [$tenant, $payment]) }}" class="flex items-center justify-between gap-2.5 border-t border-slate-100 py-2.5 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-pink-50 flex items-center justify-center flex-shrink-0 overflow-hidden">
                        @if($pmLogo)
                            <img src="{{ $pmLogo }}" alt="{{ $payment->payment_method_name }}" class="w-6 h-6 object-contain">
                        @elseif(str_contains($pmKey, 'nagad'))
                            <svg viewBox="0 0 24 24" class="w-5 h-5" aria-hidden="true"><circle cx="12" cy="13" r="7.5" fill="none" stroke="#f97316" stroke-width="3"/><path d="M11 4c2 2 4 4 2 7-1-2-3-2-2-7z" fill="#ef4444"/></svg>
                        @elseif(str_contains($pmKey, 'rocket'))
                            <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#8b21aa]" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2L15 22l-4-9-9-4 20-7z"/></svg>
                        @else
                            <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#e2136e]" fill="currentColor" aria-hidden="true"><path d="M3 4l9 5-3 7L3 4zm9 5l9-2-6 9-3-7zm-3 7l6 0-4 5-2-5z"/></svg>
                        @endif
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 truncate">{{ __('Bill Payment') }} &ndash; {{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}</p>
                        <p class="text-[10.5px] text-slate-500 truncate">{{ $payment->payment_method_name }} &middot; {{ $payment->paid_at?->format('d M, Y h:i A') ?? __('Pending') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="font-mono font-extrabold text-emerald-700 text-xs">@currency($payment->amount)</span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                        <i class="fas fa-circle-check text-emerald-500 text-[9px]"></i>
                        <span>{{ __('Paid') }}</span>
                    </span>
                </div>
            </a>
        @empty
            <p class="border-t border-slate-100 pt-2.5 text-xs text-slate-500">{{ __('No payment history found.') }}</p>
        @endforelse
    </div>
    @endif

    {{-- 6. Filter Bar & All Invoices Drawer (Hidden by default unless filtered or toggled via All Invoices) --}}
    <div id="all-invoices-drawer" class="{{ ($hasFilters ?? false) ? '' : 'hidden' }} space-y-2.5">
        <form method="GET" class="grid grid-cols-1 gap-2 rounded-2xl border border-pink-100/80 bg-white p-3 shadow-sm sm:grid-cols-[1fr_140px_auto_auto]">
            <label class="sr-only" for="invoice-search">{{ __('Search invoice') }}</label>
            <input id="invoice-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search invoice number') }}"
                   class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
            <label class="sr-only" for="invoice-status">{{ __('Status') }}</label>
            <select id="invoice-status" name="status" class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
                <option value="">{{ __('All statuses') }}</option>
                @foreach(['paid','partially_paid','unpaid','overdue','cancelled'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __($status === 'partially_paid' ? 'Partial' : ucfirst($status)) }}</option>
                @endforeach
            </select>
            <button class="h-9 rounded-lg bg-[#d80e6e] hover:bg-[#b80b5d] px-4 text-xs font-bold text-white transition cursor-pointer">{{ __('Filter') }}</button>
            <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}" class="flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 px-3 text-xs font-semibold text-slate-700">{{ __('Reset') }}</a>
        </form>

        <div id="invoice-list" class="space-y-2.5">
            @forelse($invoices as $invoice)
                <a href="{{ route('customer.portal.invoice', ['tenant' => $tenant->slug, 'invoice' => $invoice->id]) }}"
                   class="block rounded-2xl border border-pink-100/80 bg-white p-3.5 shadow-sm hover:border-[#d80e6e]/50 transition">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-900 font-mono">{{ $invoice->invoice_no }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ __('Due') }}: {{ $invoice->due_date?->format('d M Y') ?? '—' }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $invoice->status_badge['class'] }}">
                            {{ $invoice->status_badge['label'] }}
                        </span>
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-500">{{ __('Amount due') }}</span>
                        <span class="text-base font-extrabold font-mono text-[#c20d65]">@currency($invoice->due_amount)</span>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-pink-200 bg-white p-6 text-center text-sm text-slate-500">
                    <i class="fas fa-receipt text-[#d80e6e] text-lg"></i>
                    <p class="mt-2 font-semibold text-slate-700">{{ __('No bills found') }}</p>
                    <p class="mt-1 text-xs">{{ __('Try changing your filters.') }}</p>
                </div>
            @endforelse
        </div>

        @if($invoices->hasPages())
            <div>{{ $invoices->links() }}</div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('all-invoices-drawer');
    document.querySelectorAll('a[href="#invoice-list"]').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (!drawer) return;
            e.preventDefault();
            drawer.classList.toggle('hidden');
            if (!drawer.classList.contains('hidden')) {
                drawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const picker = document.getElementById('portal-gateway-picker');
    if (!picker) return;
    picker.querySelectorAll('.portal-gw-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            picker.querySelectorAll('.portal-gw-btn').forEach((item) => {
                const active = item === btn;
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
                item.classList.toggle('bg-[#fff5fa]', active);
                item.classList.toggle('border-2', active);
                item.classList.toggle('border-[#ec0075]', active);
                item.classList.toggle('text-slate-900', active);
                item.classList.toggle('bg-white', !active);
                item.classList.toggle('border', !active);
                item.classList.toggle('border-pink-100', !active);
                item.classList.toggle('text-slate-700', !active);
                const checkEl = item.querySelector('.portal-gw-check');
                if (checkEl) {
                    checkEl.classList.toggle('hidden', !active);
                    checkEl.classList.toggle('inline-flex', active);
                }
            });
        });
    });
    document.querySelectorAll('.portal-pay-now-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.getAttribute('data-pay-intent-url');
            if (!url || btn.disabled) return;

            const selectedInput = document.querySelector('input[name="selected_gateway"]:checked')
                || document.querySelector('#portal-gateway-picker [data-gateway].is-selected')
                || document.querySelector('#portal-gateway-picker [data-gateway]');
            const gateway = selectedInput ? (selectedInput.value || selectedInput.getAttribute('data-gateway') || 'bkash') : 'bkash';

            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-wait');

            const idemKey = (window.crypto && crypto.randomUUID)
                ? crypto.randomUUID()
                : ('pay-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10));

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Idempotency-Key': idemKey
                },
                body: JSON.stringify({ gateway: gateway })
            })
            .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }
                alert((data && data.message) ? data.message : @json(__('Unable to start payment. Please try again.')));
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-wait');
            })
            .catch(() => {
                alert(@json(__('Unable to start payment. Please try again.')));
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-wait');
            });
        });
    });
});
</script>
@endpush
