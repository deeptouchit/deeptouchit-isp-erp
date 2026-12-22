@extends('tenant.layouts.app')

@section('title', __('SMS Notification Templates') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="notificationManager()">

    {{-- 1. TOP HEADER BAR --}}
    <div class="flex items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-comment-sms"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('SMS Notification Templates') }}</h1>
        </div>
        <form method="POST" action="{{ route('tenant.settings.sms-gateway.test-character-limit') }}" class="flex items-center gap-1.5">
            @csrf
            <input type="hidden" name="message" value="{{ str_repeat('X', 161) }}">
            <button type="submit" class="h-[30px] px-2.5 text-[10px] sm:text-xs font-semibold text-cyan-700 bg-cyan-50 border border-cyan-200 rounded-md hover:bg-cyan-100 whitespace-nowrap" title="{{ __('Provider is not contacted') }}">
                <i class="fas fa-vial mr-1"></i>{{ __('Test 160-character limit') }}
            </button>
        </form>
    </div>

    {{-- 2. NOTIFICATION TEMPLATES TABLE --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">{{ __('#') }}</th>
                        <th class="text-center font-semibold">{{ __('Event Trigger') }}</th>
                        <th class="text-center font-semibold">{{ __('SMS Channel') }}</th>
                        <th class="text-center font-semibold">{{ __('WhatsApp Channel') }}</th>
                        <th class="text-center font-semibold">{{ __('Message Preview') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="w-20 text-center no-sort font-semibold">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $idx => $t)
                        <tr>
                            <td class="text-center text-slate-400 font-mono whitespace-nowrap">{{ $idx + 1 }}</td>

                            {{-- Trigger Name --}}
                            <td class="text-left font-bold text-slate-800 whitespace-nowrap">
                                {{ $t->title }}
                            </td>

                            {{-- SMS Channel Status --}}
                            <td class="text-center whitespace-nowrap">
                                @if($t->send_sms)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border border-emerald-200 bg-emerald-50 text-emerald-700 whitespace-nowrap">
                                        <i class="fas fa-check text-[9px]"></i> {{ __('SMS') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-100 whitespace-nowrap">
                                        {{ __('OFF') }}
                                    </span>
                                @endif
                            </td>

                            {{-- WhatsApp Channel Status --}}
                            <td class="text-center whitespace-nowrap">
                                @if($t->send_whatsapp)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border border-green-200 bg-green-50 text-green-700 whitespace-nowrap">
                                        <i class="fab fa-whatsapp text-[10px]"></i> {{ __('WA') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-100 whitespace-nowrap">
                                        {{ __('OFF') }}
                                    </span>
                                @endif
                            </td>

                            {{-- Message Body Preview --}}
                            <td class="text-left text-slate-600 text-xs truncate max-w-md font-sans whitespace-nowrap" title="{{ $t->sms_body }}">
                                {{ $t->sms_body }}
                            </td>

                            {{-- Status Badge --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $t->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-500' }} whitespace-nowrap">
                                    <span>{{ $t->is_active ? __('ACTIVE') : __('DISABLED') }}</span>
                                </span>
                            </td>

                            {{-- Action --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="openEditTemplateModal({{ json_encode($t) }})"
                                        class="h-[28px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-md text-xs font-semibold border border-cyan-200 transition inline-flex items-center justify-center gap-1 mx-auto cursor-pointer">
                                    <i class="fas fa-pen-to-square text-[10px]"></i>
                                    <span>{{ __('Edit') }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                        <i class="fas fa-envelope-open-text text-base"></i>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-600">{{ __('No Notification Templates Configured') }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL: EDIT NOTIFICATION TEMPLATE --}}
    <div x-show="editTemplateModalOpen"
         x-cloak
         class="bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 fixed inset-0 z-50">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden" @click.away="editTemplateModalOpen = false">
            <form :action="`/admin/settings/sms-gateway/templates/${activeTemplate?.id}`" method="POST">
                @csrf
                @method('PUT')

                {{-- Modal Header --}}
                <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                            <i class="fas fa-pen-to-square"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800" x-text="activeTemplate?.title || @js(__('Edit Template'))"></h3>
                            <span class="text-[10.5px] text-slate-500 font-normal">{{ __('Custom text & dynamic placeholders for this notification event') }}</span>
                        </div>
                    </div>
                    <button type="button" @click="editTemplateModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                        <i class="fas fa-xmark text-xs"></i>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 space-y-3.5 text-xs">
                    {{-- Dynamic Tags Helper Pills --}}
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 space-y-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">{{ __('Click Tag to Insert in Message:') }}</span>
                        <div class="flex flex-wrap gap-1">
                            <template x-for="tag in ['{customer_name}', '{customer_id}', '{username}', '{password}', '{reseller_name}', '{reseller_code}', '{amount}', '{bonus_amount}', '{total_credited}', '{due_amount}', '{balance}', '{due_date}', '{billing_month}', '{recharge_no}', '{reference}', '{payment_method}', '{receipt_no}', '{company_name}', '{portal_url}', '{helpline}']">
                                <button type="button"
                                        @click="insertTag(tag)"
                                        class="px-2 py-0.5 bg-white border border-slate-200 hover:border-cyan-400 text-cyan-700 font-mono text-[10px] rounded transition cursor-pointer"
                                        x-text="tag">
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- SMS Body --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">{{ __('SMS Message Text (Plain Text)') }}</label>
                            <span class="text-[10.5px] font-mono text-slate-500">
                                <span x-text="charCount">0</span> / 160 {{ __('chars') }}
                            </span>
                        </div>
                        <textarea id="templateSmsBody"
                                  name="sms_body"
                                  rows="3"
                                  maxlength="160"
                                  x-model="activeTemplate.sms_body"
                                  @input="calculateSmsParts()"
                                  required
                                  class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-2 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition leading-relaxed">
                        </textarea>
                    </div>

                    {{-- WhatsApp Body --}}
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('WhatsApp Message Text (Markdown Supported)') }}</label>
                        <textarea name="whatsapp_body"
                                  rows="3"
                                  x-model="activeTemplate.whatsapp_body"
                                  class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-2 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition leading-relaxed">
                        </textarea>
                    </div>

                    {{-- Channel Switches --}}
                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                        <label class="flex items-center gap-2 cursor-pointer p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <input type="checkbox" name="send_sms" value="1" :checked="activeTemplate?.send_sms" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 cursor-pointer">
                            <span class="text-xs font-semibold text-slate-700">{{ __('Send via SMS') }}</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <input type="checkbox" name="send_whatsapp" value="1" :checked="activeTemplate?.send_whatsapp" class="rounded border-slate-300 text-green-600 focus:ring-green-500 cursor-pointer">
                            <span class="text-xs font-semibold text-slate-700">{{ __('Send WhatsApp') }}</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer p-2 bg-slate-50 rounded-lg border border-slate-200/80">
                            <input type="checkbox" name="is_active" value="1" :checked="activeTemplate?.is_active" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                            <span class="text-xs font-semibold text-slate-700">{{ __('Active Trigger') }}</span>
                        </label>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="editTemplateModalOpen = false" class="h-[34px] py-0 px-3.5 border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs rounded-lg transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="h-[34px] py-0 px-4 bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-floppy-disk text-xs"></i>
                        <span>{{ __('Save Template') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function notificationManager() {
        return {
            editTemplateModalOpen: false,
            activeTemplate: { id: null, title: '', sms_body: '', whatsapp_body: '', send_sms: true, send_whatsapp: true, is_active: true },
            charCount: 0,

            openEditTemplateModal(template) {
                this.activeTemplate = JSON.parse(JSON.stringify(template));
                this.calculateSmsParts();
                this.editTemplateModalOpen = true;
            },

            calculateSmsParts() {
                const text = this.activeTemplate?.sms_body || '';
                this.charCount = text.length;
            },

            insertTag(tag) {
                const textarea = document.getElementById('templateSmsBody');
                if (textarea) {
                    const start = textarea.selectionStart;
                    const end = textarea.selectionEnd;
                    const text = this.activeTemplate.sms_body || '';
                    const updated = text.substring(0, start) + tag + text.substring(end);
                    this.activeTemplate.sms_body = updated.slice(0, 160);
                    this.calculateSmsParts();
                }
            }
        };
    }
</script>
@endpush
