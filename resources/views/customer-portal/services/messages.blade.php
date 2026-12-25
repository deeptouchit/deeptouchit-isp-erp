@extends('customer-portal.layouts.app')

@section('title', __('Messages'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center text-lg shadow-sm flex-shrink-0">
        <i class="fas fa-comment-dots"></i>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('SMS & Account Messages') }}</p>
        <h2 id="messages-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ __('Messages') }}</h2>
        <p class="text-[11px] text-pink-100/90">{{ __('All SMS and alerts sent to your account') }}</p>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3" aria-labelledby="messages-title">
    <div class="rounded-2xl bg-white p-3.5 shadow-md border border-pink-100/80 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800">{{ __('Sent Messages') }}</p>
            <p class="text-[11px] text-slate-500">{{ __(':count messages found', ['count' => $messages->total()]) }}</p>
        </div>

        <a href="{{ route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]) }}"
           class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-2 shadow-sm transition whitespace-nowrap">
            <i class="fas fa-home text-[10px]"></i>
            <span>{{ __('Home') }}</span>
        </a>
    </div>

    @forelse($messages as $sms)
        @php
            $status = strtolower((string) ($sms->status ?? 'pending'));
            $statusClass = match ($status) {
                'sent', 'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                default => 'bg-amber-50 text-amber-700 border-amber-200',
            };
        @endphp
        <article class="rounded-2xl border border-pink-100/80 bg-white p-3.5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-pink-50 text-[#c20d65] flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-sms text-sm"></i>
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-xs font-bold text-slate-800">
                            {{ $sms->sms_type ? ucfirst(str_replace('_', ' ', $sms->sms_type)) : __('SMS Message') }}
                        </span>
                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $statusClass }}">
                            {{ ucfirst($status) }}
                        </span>
                    </div>

                    <p class="mt-1.5 text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $sms->message }}</p>

                    <div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                        <span><i class="far fa-clock mr-1"></i>{{ $sms->created_at?->format('d M Y, h:i A') }}</span>
                        @if($sms->recipient)
                            <span class="font-mono">{{ $sms->recipient }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="rounded-2xl bg-white border border-dashed border-pink-200 p-8 text-center shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-pink-50 text-[#c20d65] flex items-center justify-center mx-auto mb-3">
                <i class="far fa-comment-dots text-lg"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">{{ __('No messages found.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Messages sent to your mobile number will appear here.') }}</p>
        </div>
    @endforelse

    @if($messages->hasPages())
        <div class="pt-1">
            {{ $messages->links() }}
        </div>
    @endif
</section>
@endsection
