@extends('tenant.layouts.app')

@section('title', (auth()->user()?->reseller_id !== null ? (__('Ticket') . ' #' . $ticket->ticket_number . ' - ' . ($reseller->name ?? 'Reseller Portal')) : (__('Ticket #:number', ['number' => $ticket->ticket_number]) . ' - ' . ($tenant->company_name ?? $tenant->name))))

@push('styles')
@if(auth()->user()?->reseller_id !== null)
{{-- Page-specific CSS --}}
@endif
@endpush

@section('content')
@if(auth()->user()?->reseller_id !== null)
<div class="max-w-4xl mx-auto space-y-3">

    {{-- Top Header Bar (AGENTS.md Rule 4: Back Arrow + Clear Title ONLY) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('tenant.tickets.index') }}" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-xs transition cursor-pointer" title="{{ __('Back to Tickets') }}">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-sm font-bold text-slate-800 tracking-tight font-mono">
                        {{ $ticket->ticket_number }}
                    </h1>
                    @if($ticket->status === 'open')
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200">{{ __('OPEN') }}</span>
                    @elseif($ticket->status === 'in_progress')
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-indigo-50 text-indigo-700 border border-indigo-200">{{ __('IN PROGRESS') }}</span>
                    @elseif($ticket->status === 'answered')
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-purple-50 text-purple-700 border border-purple-200">{{ __('ANSWERED') }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-slate-50 text-slate-600 border border-slate-200">{{ __(ucwords(str_replace('_', ' ', $ticket->status))) }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($ticket->isOpen())
                <form action="{{ route('tenant.tickets.close', $ticket->id) }}" method="POST">
                    @csrf
                    <button type="submit" onclick="return confirm(@js(__('Mark this support ticket as closed?')))" class="px-3 py-1.5 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check-circle text-xs"></i>
                        <span>{{ __('Close Ticket') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Ticket Overview & Source Card --}}
    <div class="bg-white p-3.5 sm:p-4 rounded-lg border border-slate-200 shadow-xs space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 leading-snug">
                {{ $ticket->subject }}
            </h2>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ticket->customer_id ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-cyan-50 text-cyan-700 border border-cyan-200' }}">
                <i class="fas {{ $ticket->customer_id ? 'fa-user-check' : 'fa-store' }} mr-1 text-[9px]"></i>
                {{ $ticket->customer_id ? __('Customer Portal') : __('Reseller Portal') }}
            </span>
        </div>

        @if($ticket->customer)
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 text-xs">
                <div class="min-w-0">
                    <span class="block text-[10px] text-slate-400 uppercase font-semibold">{{ __('Customer') }}</span>
                    <strong class="text-slate-800 truncate block">{{ $ticket->customer->name }}</strong>
                </div>
                <div class="min-w-0">
                    <span class="block text-[10px] text-slate-400 uppercase font-semibold">{{ __('Customer ID') }}</span>
                    <strong class="font-mono text-slate-800 truncate block">{{ $ticket->customer->customer_id }}</strong>
                </div>
                <div class="min-w-0">
                    <span class="block text-[10px] text-slate-400 uppercase font-semibold">{{ __('Mobile') }}</span>
                    @if($ticket->customer->phone)
                        <a href="tel:{{ $ticket->customer->phone }}" class="font-mono font-bold text-cyan-700 hover:underline truncate block">{{ $ticket->customer->phone }}</a>
                    @else
                        <span class="text-slate-400">—</span>
                    @endif
                </div>
                <div class="min-w-0">
                    <span class="block text-[10px] text-slate-400 uppercase font-semibold">{{ __('Package') }}</span>
                    <strong class="text-slate-800 truncate block">{{ $ticket->customer->package_display_name ?: '—' }}</strong>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500 pt-2 border-t border-slate-100 font-mono">
            <div>
                <span class="text-slate-400">{{ __('Department') }}:</span>
                <strong class="text-slate-700 capitalize font-sans">{{ __($departments[$ticket->department] ?? ucfirst($ticket->department ?? 'general')) }}</strong>
            </div>
            <div>
                <span class="text-slate-400">{{ __('Priority') }}:</span>
                <strong class="text-slate-700 capitalize font-sans">{{ __(ucfirst($ticket->priority)) }}</strong>
            </div>
            <div>
                <span class="block sm:inline text-slate-400">{{ __('Created') }}:</span>
                <strong class="text-slate-700">{{ $ticket->created_at->format('d M Y, h:i A') }}</strong>
            </div>
            @if($ticket->last_reply_at)
                <div>
                    <span class="block sm:inline text-slate-400">{{ __('Last Reply') }}:</span>
                    <strong class="text-purple-700">{{ $ticket->last_reply_at->diffForHumans() }}</strong>
                </div>
            @endif
        </div>
    </div>

    {{-- Conversation Thread --}}
    <div class="space-y-3">
        @foreach($ticket->publicMessages as $msg)
            @php
                $isReseller = $msg->sender_type === 'reseller' || (int) $msg->user?->reseller_id === (int) $reseller->id;
            @endphp
            <div class="bg-white rounded-lg border {{ $isReseller ? 'border-purple-200 bg-purple-50/20' : 'border-slate-200' }} shadow-xs p-4 space-y-2.5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-md {{ $isReseller ? 'bg-purple-600' : 'bg-slate-700' }} text-white flex items-center justify-center text-[10px] font-bold">
                            {{ strtoupper(substr($msg->user->name ?? ($isReseller ? 'R' : 'ISP'), 0, 1)) }}
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-800">
                                {{ $msg->user->name ?? ($isReseller ? __('Reseller') : __('ISP Support')) }}
                            </span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded font-mono font-semibold {{ $isReseller ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-700' }} ml-1">
                                {{ $isReseller ? __('Reseller') : __('ISP Support') }}
                            </span>
                        </div>
                    </div>
                    <span class="text-[10px] text-slate-400 font-mono">
                        {{ $msg->created_at->format('d M, Y h:i A') }}
                    </span>
                </div>

                <!-- Message Body -->
                <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $msg->message }}
                </div>

                <!-- Attachments if any -->
                @if($msg->attachments && $msg->attachments->count() > 0)
                    <div class="pt-2 border-t border-slate-100 flex flex-wrap gap-2">
                        @foreach($msg->attachments as $att)
                            <a href="{{ route('tenant.tickets.attachments.download', [$ticket->id, $att->id]) }}" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-purple-50 hover:text-purple-700 text-slate-600 text-[11px] font-medium border border-slate-200 transition flex items-center gap-1.5">
                                <i class="fas fa-paperclip text-[10px]"></i>
                                <span class="truncate max-w-xs">{{ $att->file_name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Reply Box --}}
    @if($ticket->isOpen())
        <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-3">
            <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-reply text-purple-600"></i>
                <span>{{ __('Send Reply') }}</span>
            </h3>

            <form action="{{ route('tenant.tickets.reply', $ticket->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <textarea name="message"
                              rows="3" maxlength="5000" aria-label="{{ __('Message') }}"
                              required
                              placeholder="{{ __('Write your response to the ISP technical team...') }}"
                              class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 shadow-2xs">{{ old('message') }}</textarea>
                    @error('message') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                    <div>
                        <input type="file"
                               name="attachment" accept=".jpg,.jpeg,.png,.pdf,.txt,.log,.zip" aria-label="{{ __('Attachment') }}"
                               class="text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 cursor-pointer">
                        @error('attachment') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="px-5 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-paper-plane text-xs"></i>
                        <span>{{ __('Send Reply') }}</span>
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="p-4 rounded-xl bg-slate-100 text-center text-xs text-slate-500 border border-slate-200">
            <i class="fas fa-lock text-slate-400 mr-1"></i>
            {{ __('This support ticket is marked as closed. Open a new ticket if you have another issue.') }}
        </div>
    @endif

</div>
@else
@php
    $departmentLabels = [
        'technical' => __('Technical & Server'),
        'billing' => __('Billing & Accounts'),
        'sms_gateway' => __('SMS Gateway / API'),
        'payment_gateway' => __('Payment Gateway (PGW)'),
        'general' => __('General Support'),
    ];
    $priorityLabels = [
        'low' => __('Low'),
        'medium' => __('Medium'),
        'high' => __('High'),
        'urgent' => __('Urgent'),
    ];
    $statusLabels = [
        'open' => __('Open'),
        'in_progress' => __('In Progress'),
        'answered' => __('Answered'),
        'resolved' => __('Resolved'),
        'closed' => __('Closed'),
    ];
@endphp
<div class="space-y-3">
    
    {{-- 1. TOP HEADER BAR (Strictly Title + Icon + Action Buttons ONLY, No subtitle) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('tenant.tickets.index') }}" 
               class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 flex items-center justify-center text-xs flex-shrink-0 transition"
               title="{{ __('Back to Tickets') }}">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="flex items-center gap-2 min-w-0 flex-wrap">
                <span class="font-mono font-bold text-sm text-blue-700">{{ $ticket->ticket_number }}</span>
                <span class="text-slate-300">|</span>
                <h1 class="text-sm font-bold text-slate-800 tracking-tight truncate max-w-md">{{ $ticket->subject }}</h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $ticket->priority_badge_color }}">
                    @if($ticket->priority === 'urgent')
                        <i class="fas fa-fire text-rose-600 text-[9px]"></i>
                    @endif
                    <span>{{ $priorityLabels[$ticket->priority] ?? ucfirst($ticket->priority) }}</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $ticket->status_badge_color }}">
                    <span>{{ $statusLabels[$ticket->status] ?? ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ticket->customer_id ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-cyan-50 text-cyan-700 border border-cyan-200' }}">
                    <i class="fas {{ $ticket->customer_id ? 'fa-user-check' : 'fa-store' }} text-[9px]"></i>
                    <span>{{ $ticket->customer_id ? __('Customer Portal') : __('Reseller Portal') }}</span>
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap flex-shrink-0">
            @if($ticket->status !== 'closed' && $ticket->status !== 'resolved')
                <form action="{{ route('tenant.tickets.close', $ticket->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            onclick="return confirm(@js(__('Are you sure you want to mark this ticket as closed?')))"
                            class="h-[34px] bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3 py-0 rounded-lg shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check-double text-emerald-600 text-[11px]"></i>
                        <span>{{ __('Close Ticket') }}</span>
                    </button>
                </form>
            @else
                <form action="{{ route('tenant.tickets.reopen', $ticket->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="h-[34px] bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3 py-0 rounded-lg shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-rotate-left text-blue-600 text-[11px]"></i>
                        <span>{{ __('Reopen Ticket') }}</span>
                    </button>
                </form>
            @endif

            @if(auth()->user() && auth()->user()->canDeleteTickets())
                <form action="{{ route('tenant.tickets.destroy', $ticket->id) }}" method="POST" class="inline" onsubmit="return confirm(@js(__('Are you sure you want to permanently delete ticket #:number? All messages and attachments will be deleted permanently.', ['number' => $ticket->ticket_number])))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" 
                            class="h-[34px] bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-semibold text-xs px-3 py-0 rounded-lg shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer"
                            title="{{ __('Delete Ticket (Admin Only)') }}">
                        <i class="fas fa-trash-alt text-rose-600 text-[11px]"></i>
                        <span>{{ __('Delete Ticket') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- 2 Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            
            <!-- Left 2 Cols: Thread and Reply -->
            <div class="lg:col-span-2 space-y-4">
                
                <!-- Conversation Thread -->
                <div class="space-y-3">
                    @foreach($ticket->publicMessages as $msg)
                        <div class="bg-white border {{ $msg->sender_type === 'owner' ? 'border-blue-200 bg-blue-50/10' : 'border-slate-200' }} rounded-xl p-3.5 shadow-xs">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-2.5">
                                <div class="flex items-center gap-2">
                                    @if($msg->sender_type === 'owner')
                                        <div class="w-6 h-6 rounded-md bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center">
                                            <i class="fas fa-headset text-[9px]"></i>
                                        </div>
                                        <div>
                                            <span class="font-bold text-xs text-blue-900">{{ __('Platform Support Staff') }}</span>
                                            <span class="px-1.5 py-0.2 rounded bg-blue-100 text-blue-800 text-[9px] font-bold ml-1">{{ __('Official Response') }}</span>
                                        </div>
                                    @else
                                        <div class="w-6 h-6 rounded-md bg-slate-200 text-slate-700 font-bold text-[10px] flex items-center justify-center">
                                            {{ strtoupper(mb_substr($msg->user?->name ?? __('You'), 0, 1)) }}
                                        </div>
                                        <div>
                                            <span class="font-bold text-xs text-slate-800">{{ $msg->user?->name ?? __('You') }}</span>
                                            <span class="text-[10px] text-slate-400 ml-1">{{ __('(Your Team)') }}</span>
                                        </div>
                                    @endif
                                </div>
                                <span class="text-[10px] text-slate-400">{{ $msg->created_at->translatedFormat('d M Y, h:i A') }} ({{ $msg->created_at->locale(app()->getLocale())->diffForHumans() }})</span>
                            </div>

                            <div class="text-xs text-slate-800 whitespace-pre-wrap leading-relaxed">
                                {!! nl2br(e($msg->message)) !!}
                            </div>

                            @if($msg->attachments->isNotEmpty())
                                <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-2">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('Attached Files:') }}</span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($msg->attachments as $att)
                                            <a href="{{ route('tenant.tickets.attachments.download', [$ticket->id, $att->id]) }}" target="_blank" class="flex items-center gap-2 p-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-white hover:border-blue-400 transition text-[11px] text-slate-700 max-w-xs">
                                                @if($att->isImage())
                                                    <i class="fas fa-file-image text-blue-500"></i>
                                                @else
                                                    <i class="fas fa-file text-slate-500"></i>
                                                @endif
                                                <span class="truncate font-medium">{{ $att->file_name }}</span>
                                                <span class="text-[9.5px] text-slate-400 font-mono">({{ $att->formatted_size }})</span>
                                                <i class="fas fa-download text-[9px] text-slate-400"></i>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Tenant Reply Form -->
                @if($ticket->status === 'closed')
                    <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-center text-slate-500 text-xs">
                        <i class="fas fa-lock mr-1 text-slate-400"></i> {{ __('This ticket has been closed. To continue discussing this issue, you can reply below to reopen it.') }}
                    </div>
                @endif

                <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 space-y-3">
                    <h3 class="text-xs font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2">
                        <i class="fas fa-reply text-blue-600"></i>
                        <span>{{ __('Submit a Reply') }}</span>
                    </h3>

                    <form action="{{ route('tenant.tickets.reply', $ticket->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <textarea name="message" 
                                      rows="4" 
                                      required 
                                      placeholder="{{ __('Type your message, questions or follow-up details...') }}" 
                                      class="w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-500 bg-slate-50 focus:bg-white transition leading-relaxed"></textarea>
                        </div>

                        <div>
                            <label class="block text-[10.5px] font-bold text-slate-500 mb-1">{{ __('Attach Files (Screenshots, Logs - Max 10MB)') }}</label>
                            <input type="file" 
                                   name="attachments[]" 
                                   multiple
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                        </div>

                        <div class="flex justify-end pt-2 border-t border-slate-100">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition shadow-xs flex items-center gap-2">
                                <i class="fas fa-paper-plane text-xs"></i>
                                <span>{{ __('Send Reply') }}</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

            <!-- Right 1 Col: Meta & Helpdesk Info -->
            <div class="space-y-4">
                
                <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 space-y-3">
                    <h3 class="text-xs font-bold text-slate-800 border-b border-slate-100 pb-2 flex items-center gap-2">
                        <i class="fas fa-circle-info text-blue-600"></i>
                        <span>{{ __('Ticket Information') }}</span>
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-400 text-[10.5px] block">{{ __('Department') }}</span>
                            <span class="font-bold text-slate-800">{{ $departmentLabels[$ticket->department] ?? __($ticket->department_name) }}</span>
                        </div>

                        <div>
                            <span class="text-slate-400 text-[10.5px] block">{{ __('Opened By') }}</span>
                            <span class="font-bold text-slate-800">{{ $ticket->user?->name ?? __('Admin') }}</span>
                        </div>

                        <div>
                            <span class="text-slate-400 text-[10.5px] block">{{ __('Created Date') }}</span>
                            <span class="text-slate-700 font-mono">{{ $ticket->created_at->translatedFormat('d M Y, h:i A') }}</span>
                        </div>

                        @if($ticket->resolved_at)
                            <div>
                                <span class="text-slate-400 text-[10.5px] block">{{ __('Resolved Date') }}</span>
                                <span class="text-emerald-700 font-semibold">{{ $ticket->resolved_at->translatedFormat('d M Y, h:i A') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Support SLA Advice Box -->
                <div class="bg-blue-50/70 rounded-xl border border-blue-200 p-4 text-blue-950 space-y-2">
                    <div class="flex items-center gap-2 font-bold text-xs text-blue-900">
                        <i class="fas fa-headset text-blue-600"></i>
                        <span>{{ __('SomitySoft Support SLA') }}</span>
                    </div>
                    <p class="text-[11px] leading-relaxed text-blue-800">
                        {{ __('Our technical and billing operations team monitors incoming support tickets 24/7. Urgent issues receive prioritized responses within 15–30 minutes.') }}
                    </p>
                </div>

            </div>

        </div>
</div>
@endif
@endsection
