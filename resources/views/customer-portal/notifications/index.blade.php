@extends('customer-portal.layouts.app')

@section('title', __('Notifications'))

@section('content')
<section class="space-y-3">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold">{{ __('Notifications') }}</h2>
        <form method="POST" action="{{ route('customer.portal.notifications.read-all', $tenant) }}">
            @csrf
            <button class="text-xs font-semibold text-cyan-700">{{ __('Mark all read') }}</button>
        </form>
    </div>

    @forelse($notifications as $notification)
        <div class="rounded-lg border {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-cyan-200 bg-cyan-50' }} p-3">
            <p class="text-sm font-semibold">{{ data_get($notification->data, 'title', __('Notification')) }}</p>
            <p class="mt-1 text-xs text-slate-600">{{ data_get($notification->data, 'message', '') }}</p>
            <p class="mt-2 text-[10px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
            @if(!$notification->read_at)
                <form method="POST" action="{{ route('customer.portal.notifications.read', [$tenant, $notification->id]) }}" class="mt-2">
                    @csrf
                    <button class="text-[11px] font-semibold text-cyan-700">{{ __('Mark as read') }}</button>
                </form>
            @endif
        </div>
    @empty
        <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
            {{ __('No notifications found.') }}
        </div>
    @endforelse

    @if($notifications->hasPages())
        <div>{{ $notifications->links() }}</div>
    @endif
</section>
@endsection
