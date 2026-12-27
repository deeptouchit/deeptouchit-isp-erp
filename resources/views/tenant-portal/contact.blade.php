@extends('tenant-portal.layouts.app')

@section('title', __('যোগাযোগ') . ' - ' . $brandName)

@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <div class="rounded-xl bg-white border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ __('যোগাযোগ') }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __('যেকোনো সহায়তা বা তথ্যের জন্য আমাদের সাথে যোগাযোগ করুন।') }}</p>
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('হেল্পলাইন') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $portalPhone ?: ($tenant->phone ?: '-') }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('ইমেইল') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $portalEmail ?: ($tenant->email ?: '-') }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('অফিস ঠিকানা') }}</p>
                <p class="mt-1 font-bold text-slate-900">{{ $portalAddress ?: ($tenant->address ?: '-') }}</p>
            </div>
        </div>
        @if(!empty($portal?->office_hours))
            <p class="mt-4 text-xs text-slate-600"><strong>{{ __('অফিস সময়') }}:</strong> {{ $portal->office_hours }}</p>
        @endif
        @if(!empty($portal?->facebook_url) || !empty($portal?->whatsapp_number) || !empty($portal?->messenger_url))
            <div class="mt-4 flex flex-wrap gap-2">
                @if(!empty($portal?->whatsapp_number))
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $portal->whatsapp_number) }}" target="_blank" rel="noopener noreferrer" style="background: #16a34a; color: #fff; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none;">WhatsApp</a>
                @endif
                @if(!empty($portal?->facebook_url))
                    <a href="{{ $portal->facebook_url }}" target="_blank" rel="noopener noreferrer" style="background: #2563eb; color: #fff; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none;">Facebook</a>
                @endif
                @if(!empty($portal?->messenger_url))
                    <a href="{{ $portal->messenger_url }}" target="_blank" rel="noopener noreferrer" style="background: #0284c7; color: #fff; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none;">Messenger</a>
                @endif
            </div>
        @endif
        @if(!empty($portal?->google_map_embed_url))
            <div class="mt-6 rounded-lg overflow-hidden border border-slate-200">
                <iframe src="{{ $portal->google_map_embed_url }}" style="width: 100%; height: 300px; border: 0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        @endif
    </div>
</section>
@endsection
