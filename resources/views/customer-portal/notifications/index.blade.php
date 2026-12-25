@extends('customer-portal.layouts.app')

@section('title', __('Notifications'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center text-lg shadow-sm flex-shrink-0">
        <i class="fas fa-bell"></i>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('Account Alerts & Updates') }}</p>
        <h2 id="notifications-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ __('Notifications') }}</h2>
        <p class="text-[11px] text-pink-100/90">{{ __('Stay updated with billing and service notices') }}</p>
    </div>
</div>
@endsection

@section('content')
@php
    $unreadCount = $notifications->getCollection()->whereNull('read_at')->count();
@endphp

<section class="space-y-3" aria-labelledby="notifications-title">
    <div class="rounded-2xl bg-white p-3.5 shadow-md border border-pink-100/80 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800">{{ __('Recent Notifications') }}</p>
            <p class="text-[11px] text-slate-500">
                {{ $unreadCount > 0 ? __(':count unread on this page', ['count' => $unreadCount]) : __('All caught up') }}
            </p>
        </div>

        <form method="POST" action="{{ route('customer.portal.clean.notifications.read-all', $tenant) }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-2 shadow-sm transition whitespace-nowrap">
                <i class="fas fa-check-double text-[10px]"></i>
                <span>{{ __('Mark all read') }}</span>
            </button>
        </form>
    </div>

    @forelse($notifications as $notification)
        @php
            $isUnread = is_null($notification->read_at);
        @endphp
        <article class="rounded-2xl p-3.5 shadow-sm border transition {{ $isUnread ? 'border-pink-200 bg-pink-50/40' : 'border-slate-200/80 bg-white' }}">
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 {{ $isUnread ? 'bg-pink-100 text-[#c20d65]' : 'bg-slate-100 text-slate-500' }}">
                    <i class="fas {{ $isUnread ? 'fa-bell' : 'fa-bell-slash' }} text-sm"></i>
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-bold text-slate-800 leading-snug">
                            {{ data_get($notification->data, 'title', __('Notification')) }}
                        </p>
                        @if($isUnread)
                            <span class="inline-block w-2 h-2 rounded-full bg-[#e10b72] mt-1.5 flex-shrink-0" aria-label="{{ __('Unread') }}"></span>
                        @endif
                    </div>

                    @if(filled(data_get($notification->data, 'message')))
                        <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                            {{ data_get($notification->data, 'message') }}
                        </p>
                    @endif

                    <div class="mt-2.5 flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-[11px] text-slate-400">
                            <i class="far fa-clock mr-1"></i>{{ $notification->created_at?->diffForHumans() }}
                        </span>

                        @if($isUnread)
                            <form method="POST" action="{{ route('customer.portal.clean.notifications.read', [$tenant, $notification->id]) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1 rounded-full border border-pink-200 bg-white hover:bg-pink-50 text-[#c20d65] text-[11px] font-bold px-3 py-1 transition whitespace-nowrap">
                                    <i class="fas fa-check text-[9.5px]"></i>
                                    <span>{{ __('Mark as read') }}</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="rounded-2xl bg-white border border-dashed border-pink-200 p-8 text-center shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-pink-50 text-[#c20d65] flex items-center justify-center mx-auto mb-3">
                <i class="far fa-bell-slash text-lg"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">{{ __('No notifications found.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('You will see billing, payment, and support updates here.') }}</p>
        </div>
    @endforelse

    @if($notifications->hasPages())
        <div class="pt-1">
            {{ $notifications->links() }}
        </div>
    @endif
</section>
@endsection
