@extends('customer-portal.layouts.app')

@section('title', __('লাইভ সাপোর্ট চ্যাট'))

@push('styles')
<style>
    .tktc-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 4px;
    }
    .tktc-hero-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .tktc-back {
        width: 34px; height: 34px; border-radius: 9999px;
        background: rgba(255, 255, 255, 0.16); border: 1px solid rgba(255, 255, 255, 0.28);
        color: #ffffff; display: flex; align-items: center; justify-content: center;
        text-decoration: none; flex-shrink: 0;
    }
    .tktc-hero-title {
        margin: 0; font-size: 16.5px; font-weight: 800; color: #ffffff;
        line-height: 1.4; padding: 1px 0;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .tktc-hero-sub {
        margin: 0; font-size: 11px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        color: #bae6fd; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .tktc-badge {
        display: inline-flex; align-items: center; gap: 5px;
        border-radius: 9999px; background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.28);
        padding: 4px 10px; font-size: 10.5px; font-weight: 700;
        color: #ffffff; flex-shrink: 0; white-space: nowrap;
    }
    .tktc-dot { width: 6px; height: 6px; border-radius: 9999px; background: #34d399; display: inline-block; }
    .tktc-shell {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;
        box-shadow: 0 10px 26px -14px rgba(7, 25, 47, 0.16);
        overflow: hidden; display: flex; flex-direction: column;
        min-height: 430px; max-height: 70vh;
    }
    .tktc-messages {
        flex: 1; overflow-y: auto; padding: 14px;
        display: flex; flex-direction: column; gap: 10px;
        background: #f8fafc;
    }
    .tktc-row { display: flex; }
    .tktc-row-me { justify-content: flex-end; }
    .tktc-row-them { justify-content: flex-start; }
    .tktc-bubble {
        max-width: 82%; border-radius: 15px; padding: 9px 13px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }
    .tktc-bubble-me {
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff; border-bottom-right-radius: 4px;
    }
    .tktc-bubble-them {
        background: #ffffff; border: 1px solid #e2e8f0;
        color: #1e293b; border-bottom-left-radius: 4px;
    }
    .tktc-msg-text {
        margin: 0; font-size: 13px; line-height: 1.5; white-space: pre-line; word-break: break-word;
    }
    .tktc-msg-meta { margin: 4px 0 0 0; font-size: 10px; line-height: 1.3; }
    .tktc-bubble-me .tktc-msg-meta { color: #e0f2fe; text-align: right; }
    .tktc-bubble-them .tktc-msg-meta { color: #64748b; }
    .tktc-empty { text-align: center; font-size: 12.5px; color: #64748b; padding: 28px 10px; margin: 0; }
    .tktc-composer {
        padding: 10px 12px; background: #ffffff; border-top: 1px solid #e2e8f0;
        display: flex; align-items: center; gap: 8px;
    }
    .tktc-input {
        flex: 1; height: 42px; padding: 0 15px; border-radius: 9999px;
        border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a;
        font-size: 14px; outline: none;
    }
    .tktc-input:focus {
        background: #ffffff; border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
    }
    .tktc-send {
        width: 42px; height: 42px; border-radius: 9999px; border: 0;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff; display: flex; align-items: center; justify-content: center;
        cursor: pointer; flex-shrink: 0;
        box-shadow: 0 6px 14px -4px rgba(2, 132, 199, 0.5);
    }
    @media (max-width: 480px) {
        .tktc-input { font-size: 16px; }
    }
</style>
@endpush

@section('hero')
@php
    $statusLabel = match ((string) $ticket->status) {
        'open' => __('অপেক্ষমাণ'),
        'in_progress' => __('চলমান'),
        'resolved' => __('সমাধানকৃত'),
        'closed' => __('বন্ধ'),
        default => ucfirst((string) $ticket->status),
    };
@endphp
<div class="tktc-hero">
    <div class="tktc-hero-left">
        <a href="{{ route('customer.portal.tickets') }}"
           aria-label="{{ __('ফিরে যান') }}"
           class="tktc-back">
            <i class="fas fa-arrow-left" style="font-size: 12px;"></i>
        </a>
        <div style="min-width: 0;">
            <h2 class="tktc-hero-title">{{ $ticket->subject }}</h2>
            <p class="tktc-hero-sub">#{{ $ticket->ticket_number }}</p>
        </div>
    </div>
    <span id="chat-status-badge" class="tktc-badge">
        <span class="tktc-dot"></span>
        <span>{{ $statusLabel }}</span>
    </span>
</div>
@endsection

@section('content')
<section class="tktc-shell">
    <div id="chat-messages" class="tktc-messages">
        @forelse($ticket->publicMessages as $message)
            @php($isCustomer = $message->sender_type === 'customer')
            <div data-msg-id="{{ $message->id }}" class="tktc-row {{ $isCustomer ? 'tktc-row-me' : 'tktc-row-them' }}">
                <div class="tktc-bubble {{ $isCustomer ? 'tktc-bubble-me' : 'tktc-bubble-them' }}">
                    <p class="tktc-msg-text">{{ $message->message }}</p>
                    <p class="tktc-msg-meta">
                        {{ $isCustomer ? __('আপনি') : __('সাপোর্ট টিম') }} &middot; {{ $message->created_at?->format('d M, h:i A') }}
                    </p>
                </div>
            </div>
        @empty
            <p id="chat-empty-state" class="tktc-empty">{{ __('এখনও কোনো বার্তা নেই। নিচে লিখে শুরু করুন।') }}</p>
        @endforelse
    </div>

    <form id="chat-reply-form"
          data-no-global-loading="true"
          method="POST"
          action="{{ route('customer.portal.ticket.reply', ['ticket' => $ticket->id]) }}"
          class="tktc-composer"
          novalidate>
        @csrf
        <input id="chat-reply-input"
               name="message"
               type="text"
               maxlength="5000"
               autocomplete="off"
               placeholder="{{ __('আপনার বার্তা লিখুন...') }}"
               class="tktc-input" />
        <button type="submit"
                id="chat-send-btn"
                aria-label="{{ __('পাঠান') }}"
                class="tktc-send">
            <i class="fas fa-paper-plane" style="font-size: 13px;"></i>
        </button>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('chat-messages');
    var form = document.getElementById('chat-reply-form');
    var input = document.getElementById('chat-reply-input');
    var messagesUrl = @json(route('customer.portal.ticket.messages', ['ticket' => $ticket->id]));

    if (!box || !form || !input) return;

    function scrollToBottom() { box.scrollTop = box.scrollHeight; }
    scrollToBottom();

    function getLastMessageId() {
        var items = box.querySelectorAll('[data-msg-id]');
        if (!items.length) return 0;
        return parseInt(items[items.length - 1].getAttribute('data-msg-id') || '0', 10) || 0;
    }

    function appendMessage(msg) {
        if (box.querySelector('[data-msg-id="' + msg.id + '"]')) return;
        var empty = document.getElementById('chat-empty-state');
        if (empty) empty.remove();

        var wrapper = document.createElement('div');
        wrapper.setAttribute('data-msg-id', msg.id);
        wrapper.className = 'tktc-row ' + (msg.is_customer ? 'tktc-row-me' : 'tktc-row-them');

        var bubble = document.createElement('div');
        bubble.className = 'tktc-bubble ' + (msg.is_customer ? 'tktc-bubble-me' : 'tktc-bubble-them');

        var text = document.createElement('p');
        text.className = 'tktc-msg-text';
        text.textContent = msg.message;

        var meta = document.createElement('p');
        meta.className = 'tktc-msg-meta';
        meta.textContent = (msg.is_customer ? @json(__('আপনি')) : @json(__('সাপোর্ট টিম'))) + ' · ' + msg.time;

        bubble.appendChild(text);
        bubble.appendChild(meta);
        wrapper.appendChild(bubble);
        box.appendChild(wrapper);
        scrollToBottom();
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var text = input.value.trim();
        if (!text) return;

        input.disabled = true;
        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
            },
            body: JSON.stringify({ message: text })
        })
        .then(function (res) { return res.ok ? res.json() : Promise.reject(res); })
        .then(function (data) {
            if (data && data.message) appendMessage(data.message);
            input.value = '';
        })
        .catch(function () {
            form.submit();
        })
        .finally(function () {
            input.disabled = false;
            input.focus();
        });
    });

    setInterval(function () {
        fetch(messagesUrl + '?after_id=' + getLastMessageId(), {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (res) { return res.ok ? res.json() : null; })
        .then(function (data) {
            if (!data || !Array.isArray(data.messages)) return;
            data.messages.forEach(appendMessage);
        })
        .catch(function () {});
    }, 4000);
});
</script>
@endpush
