@extends('customer-portal.layouts.app')

@section('title', __('Live Support Chat'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0 flex items-center gap-2.5">
        <a href="{{ route('customer.portal.clean.tickets', ['tenant' => $tenant->slug]) }}"
           aria-label="{{ __('Back') }}"
           class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-base sm:text-lg font-extrabold text-white tracking-tight truncate">{{ $ticket->subject }}</h2>
            <p class="text-[11px] text-pink-100/95 font-mono truncate">#{{ $ticket->ticket_number }}</p>
        </div>
    </div>
    <span id="chat-status-badge" class="inline-flex items-center gap-1 rounded-full bg-white/20 border border-white/30 px-2.5 py-1 text-[10px] font-bold text-white capitalize flex-shrink-0">
        <i class="fas fa-circle text-[6px] text-emerald-300"></i>
        <span>{{ $ticket->status === 'open' ? __('Pending') : __($ticket->status === 'in_progress' ? 'In Progress' : ucfirst((string) $ticket->status)) }}</span>
    </span>
</div>
@endsection

@section('content')
<section class="rounded-2xl bg-white border border-pink-100/90 shadow-md overflow-hidden flex flex-col" style="min-height: 420px; max-height: 72vh;">
    {{-- Chat Messages --}}
    <div id="chat-messages" class="flex-1 overflow-y-auto p-3.5 sm:p-4 space-y-3 bg-[#fdf7fb]/60">
        @forelse($ticket->publicMessages as $message)
            @php($isCustomer = $message->sender_type === 'customer')
            <div data-msg-id="{{ $message->id }}" class="flex {{ $isCustomer ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[82%] rounded-2xl px-3.5 py-2.5 shadow-2xs {{ $isCustomer ? 'bg-[#d80e6e] text-white rounded-br-sm' : 'bg-white border border-pink-100 text-slate-800 rounded-bl-sm' }}">
                    <p class="text-xs sm:text-[13px] whitespace-pre-line leading-relaxed">{{ $message->message }}</p>
                    <p class="mt-1 text-[9.5px] {{ $isCustomer ? 'text-pink-100 text-right' : 'text-slate-400' }}">
                        {{ $isCustomer ? __('You') : __('Support Team') }} &middot; {{ $message->created_at?->format('d M, h:i A') }}
                    </p>
                </div>
            </div>
        @empty
            <p id="chat-empty-state" class="text-center text-xs text-slate-500 py-8">{{ __('No messages yet. Start typing below.') }}</p>
        @endforelse
    </div>

    {{-- Message Composer --}}
    <form id="chat-reply-form"
          data-no-global-loading="true"
          method="POST"
          action="{{ route('customer.portal.clean.ticket.reply', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]) }}"
          class="p-2.5 sm:p-3 bg-white border-t border-pink-100 flex items-center gap-2">
        @csrf
        <input id="chat-reply-input"
               name="message"
               type="text"
               required
               maxlength="5000"
               autocomplete="off"
               placeholder="{{ __('Type your message...') }}"
               class="flex-1 h-10 px-3.5 rounded-full border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-xs sm:text-sm text-slate-800 outline-none" />
        <button type="submit"
                id="chat-send-btn"
                aria-label="{{ __('Send') }}"
                class="w-10 h-10 rounded-full bg-[#d80e6e] hover:bg-[#b90b5d] text-white flex items-center justify-center shadow-xs transition flex-shrink-0 cursor-pointer">
            <i class="fas fa-paper-plane text-xs"></i>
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
    var messagesUrl = @json(route('customer.portal.clean.ticket.messages', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]));

    if (!box || !form || !input) return;

    function scrollToBottom() {
        box.scrollTop = box.scrollHeight;
    }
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
        wrapper.className = 'flex ' + (msg.is_customer ? 'justify-end' : 'justify-start');

        var bubble = document.createElement('div');
        bubble.className = 'max-w-[82%] rounded-2xl px-3.5 py-2.5 shadow-2xs ' + (msg.is_customer ? 'bg-[#d80e6e] text-white rounded-br-sm' : 'bg-white border border-pink-100 text-slate-800 rounded-bl-sm');

        var text = document.createElement('p');
        text.className = 'text-xs sm:text-[13px] whitespace-pre-line leading-relaxed';
        text.textContent = msg.message;

        var meta = document.createElement('p');
        meta.className = 'mt-1 text-[9.5px] ' + (msg.is_customer ? 'text-pink-100 text-right' : 'text-slate-400');
        meta.textContent = (msg.is_customer ? @json(__('You')) : @json(__('Support Team'))) + ' · ' + msg.time;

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
            if (data && data.message) {
                appendMessage(data.message);
            }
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
