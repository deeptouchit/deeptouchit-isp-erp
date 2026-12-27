@extends('customer-portal.layouts.app')

@section('title', __('নোটিফিকেশন'))

@push('styles')
<style>
    .cpn-wrap {
        display: flex;
        flex-direction: column;
        gap: 11px;
        user-select: none;
    }
    .cpn-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 14px;
    }
    .cpn-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cpn-mark-all-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 13px;
        border: 0;
        border-radius: 9999px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        box-shadow: 0 4px 12px -4px rgba(2, 132, 199, 0.45);
    }
    .cpn-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 15px;
        padding: 13px 14px;
        display: flex;
        align-items: flex-start;
        gap: 11px;
        box-shadow: 0 4px 12px -8px rgba(15, 23, 42, 0.12);
    }
    .cpn-item.unread {
        background: #f0f9ff;
        border-color: #bae6fd;
        border-left: 4px solid #0284c7;
    }
    .cpn-icon {
        width: 36px;
        height: 36px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #64748b;
    }
    .cpn-item.unread .cpn-icon {
        background: #e0f2fe;
        color: #0284c7;
    }
    .cpn-read-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 28px;
        padding: 0 10px;
        border-radius: 9999px;
        border: 1px solid #7dd3fc;
        background: #ffffff;
        color: #0369a1;
        font-size: 11px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 id="notifications-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('নোটিফিকেশন') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('বিল, পেমেন্ট ও সার্ভিস সংক্রান্ত সব আপডেট') }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-bell" style="font-size: 20px;"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $unreadCount = $notifications->getCollection()->whereNull('read_at')->count();
@endphp

<section class="cpn-wrap" aria-labelledby="notifications-title">
    <div class="cpn-card">
        <div class="cpn-top-bar">
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('সাম্প্রতিক নোটিফিকেশন') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 11.5px; color: #64748b;">
                    {{ $unreadCount > 0 ? ($unreadCount . ' ' . __('টি অপঠিত নোটিফিকেশন')) : __('সব নোটিফিকেশন পড়া হয়েছে') }}
                </p>
            </div>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('customer.portal.notifications.read-all') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="cpn-mark-all-btn">
                        <i class="fas fa-check-double" style="font-size: 10px;"></i>
                        <span>{{ __('সব পঠিত') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @forelse($notifications as $notification)
        @php $isUnread = is_null($notification->read_at); @endphp
        <article class="cpn-item {{ $isUnread ? 'unread' : '' }}">
            <span class="cpn-icon">
                <i class="fas {{ $isUnread ? 'fa-bell' : 'fa-bell-slash' }}"></i>
            </span>

            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                    <p style="margin: 0; font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.35;">
                        {{ data_get($notification->data, 'title', __('নোটিফিকেশন')) }}
                    </p>
                    @if($isUnread)
                        <span style="width: 8px; height: 8px; border-radius: 9999px; background: #0284c7; margin-top: 5px; flex-shrink: 0;" aria-label="{{ __('অপঠিত') }}"></span>
                    @endif
                </div>

                @if(filled(data_get($notification->data, 'message')))
                    <p style="margin: 4px 0 0 0; font-size: 12.5px; color: #334155; line-height: 1.5;">
                        {{ data_get($notification->data, 'message') }}
                    </p>
                @endif

                <div style="margin-top: 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                    <span style="font-size: 11px; color: #64748b;">
                        <i class="far fa-clock" style="margin-right: 4px;"></i>{{ $notification->created_at?->diffForHumans() }}
                    </span>

                    @if($isUnread)
                        <form method="POST" action="{{ route('customer.portal.notifications.read', ['id' => $notification->id]) }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="cpn-read-btn">
                                <i class="fas fa-check" style="font-size: 9.5px;"></i>
                                <span>{{ __('পঠিত করুন') }}</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="cpn-card" style="text-align: center; padding: 32px 16px;">
            <div style="width: 48px; height: 48px; border-radius: 14px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto;">
                <i class="far fa-bell-slash" style="font-size: 20px;"></i>
            </div>
            <p style="margin: 0; font-size: 14px; font-weight: 800; color: #0f172a;">{{ __('কোনো নোটিফিকেশন নেই') }}</p>
            <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">{{ __('বিল, পেমেন্ট ও সাপোর্টের সব আপডেট এখানে দেখতে পাবেন।') }}</p>
        </div>
    @endforelse

    @if($notifications->hasPages())
        <div style="padding-top: 4px;">
            {{ $notifications->links() }}
        </div>
    @endif
</section>
@endsection
