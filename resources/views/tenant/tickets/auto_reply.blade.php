@extends('tenant.layouts.app')

@section('title', __('Live Chat Auto-Reply'))

@section('content')
@php
    $canManageAutoReply = (bool) ($autoReplyPermissions['canManage'] ?? false);
    $canTestAutoReply = (bool) ($autoReplyPermissions['canTest'] ?? false);
@endphp
<div class="space-y-3" x-data="autoReplyManager()">

    {{-- Compact Page Header Card --}}
    <div class="bg-white border border-slate-200 rounded-md p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-robot text-sm"></i>
            </div>
            <h1 class="text-sm font-bold text-slate-800 truncate whitespace-nowrap">{{ __('Live Chat Auto-Reply') }}</h1>
        </div>
        <div class="grid {{ $canManageAutoReply ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.tickets.index') }}"
               class="h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-md border border-slate-200 flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-headset text-[11px]"></i>
                <span>{{ __('Support Tickets') }}</span>
            </a>
            @if($canManageAutoReply)
                <button type="submit" form="autoReplyForm"
                        class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold rounded-md flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                    <i class="fas fa-floppy-disk text-[11px]"></i>
                    <span>{{ __('Save Settings') }}</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Status Summary KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="bg-white border border-slate-200 rounded-lg px-3 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400 truncate">{{ __('Auto-Reply') }}</p>
                <p class="text-xs font-bold mt-0.5 {{ $setting->is_enabled ? 'text-emerald-600' : 'text-slate-500' }}">
                    {{ $setting->is_enabled ? __('Active') : __('Disabled') }}
                </p>
            </div>
            <div class="w-8 h-8 rounded-md {{ $setting->is_enabled ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-slate-100 text-slate-400 border border-slate-200' }} flex items-center justify-center text-xs shrink-0">
                <i class="fas fa-power-off"></i>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg px-3 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400 truncate">{{ __('Keyword Rules') }}</p>
                <p class="text-xs font-bold font-mono text-slate-800 mt-0.5">{{ count($keywordRules) }}</p>
            </div>
            <div class="w-8 h-8 rounded-md bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs shrink-0">
                <i class="fas fa-key"></i>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg px-3 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400 truncate">{{ __('AI Engine') }}</p>
                <p class="text-xs font-bold mt-0.5 {{ $setting->ai_enabled && $hasApiKey ? 'text-cyan-600' : 'text-slate-500' }}">
                    {{ $setting->ai_enabled && $hasApiKey ? strtoupper($setting->ai_provider ?: 'gemini') : __('Off') }}
                </p>
            </div>
            <div class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs shrink-0">
                <i class="fas fa-wand-magic-sparkles"></i>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg px-3 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400 truncate">{{ __('AI Usage Today') }}</p>
                <p class="text-xs font-bold font-mono text-slate-800 mt-0.5">{{ $todayUsage }} / {{ (int) ($setting->ai_daily_limit ?: 200) }}</p>
            </div>
            <div class="w-8 h-8 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs shrink-0">
                <i class="fas fa-gauge-high"></i>
            </div>
        </div>
    </div>

    <form id="autoReplyForm" action="{{ route('tenant.tickets.auto-reply.update') }}" method="POST" novalidate class="space-y-3">
        @csrf

        {{-- 1. Welcome & Office Hours --}}
        <div class="bg-white border border-slate-200 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-comment-dots text-cyan-600"></i>
                    <span>{{ __('Welcome & Office Hours') }}</span>
                </h2>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="is_enabled" value="1" {{ old('is_enabled', $setting->is_enabled) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span>{{ __('Enable Auto-Reply') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-600">
                        <input type="checkbox" name="stop_after_staff_reply" value="1" {{ old('stop_after_staff_reply', $setting->exists ? $setting->stop_after_staff_reply : true) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Stop after staff replies') }}</span>
                    </label>
                </div>
            </div>

            <div class="p-3.5 space-y-3">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    <div class="flex flex-col">
                        <div class="flex items-center justify-between mb-1">
                            <label for="welcome_message" class="text-[11px] font-semibold text-slate-700">{{ __('Welcome Message (Live Chat Start)') }}</label>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-600 cursor-pointer">
                                <input type="checkbox" name="welcome_enabled" value="1" {{ old('welcome_enabled', $setting->exists ? $setting->welcome_enabled : true) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                <span>{{ __('Active') }}</span>
                            </label>
                        </div>
                        <textarea id="welcome_message" name="welcome_message" rows="3"
                                  placeholder="{{ __('Assalamu Alaikum {customer_name}, welcome to {company_name} support! Helpline: {helpline}') }}"
                                  class="w-full rounded-md border @error('welcome_message') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden resize-y">{{ old('welcome_message', $setting->welcome_message) }}</textarea>
                        @error('welcome_message')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col">
                        <div class="flex items-center justify-between mb-1">
                            <label for="off_hours_message" class="text-[11px] font-semibold text-slate-700">{{ __('Off-Hours Message') }}</label>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-600 cursor-pointer">
                                <input type="checkbox" name="off_hours_enabled" value="1" {{ old('off_hours_enabled', $setting->off_hours_enabled) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                <span>{{ __('Active') }}</span>
                            </label>
                        </div>
                        <textarea id="off_hours_message" name="off_hours_message" rows="3"
                                  placeholder="{{ __('Our support team is currently offline. Please leave your message and we will respond during office hours.') }}"
                                  class="w-full rounded-md border @error('off_hours_message') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden resize-y">{{ old('off_hours_message', $setting->off_hours_message) }}</textarea>
                        @error('off_hours_message')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="pt-2.5 border-t border-slate-100 grid grid-cols-1 lg:grid-cols-2 gap-3 items-end">
                    <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5">
                        <span class="font-semibold text-slate-600">{{ __('Tags:') }}</span>
                        <code class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[10.5px] font-mono text-cyan-700">{company_name}</code>
                        <code class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[10.5px] font-mono text-cyan-700">{customer_name}</code>
                        <code class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[10.5px] font-mono text-cyan-700">{helpline}</code>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="office_start" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Office Start') }} <span class="text-rose-500">*</span></label>
                            <input id="office_start" type="time" name="office_start" value="{{ old('office_start', $setting->office_start ?: '09:00') }}"
                                   class="w-full h-[34px] rounded-md border @error('office_start') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @error('office_start')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="office_end" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Office End') }} <span class="text-rose-500">*</span></label>
                            <input id="office_end" type="time" name="office_end" value="{{ old('office_end', $setting->office_end ?: '21:00') }}"
                                   class="w-full h-[34px] rounded-md border @error('office_end') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            @error('office_end')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Keyword / FAQ Auto-Reply Rules --}}
        <div class="bg-white border border-slate-200 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-bolt text-blue-600"></i>
                    <span>{{ __('Keyword Rules (Instant, Free)') }}</span>
                </h2>
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 cursor-pointer">
                        <input type="checkbox" name="keyword_enabled" value="1" {{ old('keyword_enabled', $setting->exists ? $setting->keyword_enabled : true) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span>{{ __('Active') }}</span>
                    </label>
                    <button type="button" @click="addRule()"
                            class="h-[30px] px-2.5 bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-semibold rounded-md flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fas fa-plus text-[10px]"></i>
                        <span>{{ __('Add Rule') }}</span>
                    </button>
                </div>
            </div>

            <div class="p-3.5 space-y-2">
                <template x-for="(rule, index) in rules" :key="index">
                    <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_34px] gap-2 items-end p-2.5 bg-slate-50/70 border border-slate-200/80 rounded-md">
                        <div>
                            <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Keywords (comma separated)') }}</label>
                            <input type="text" :name="`keyword_rules[${index}][keywords]`" x-model="rule.keywords"
                                   placeholder="bill, বিল, due, payment"
                                   class="w-full h-[34px] rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Auto-Reply Message') }}</label>
                            <input type="text" :name="`keyword_rules[${index}][reply]`" x-model="rule.reply"
                                   placeholder="{{ __('You can pay your bill online from the customer portal billing section.') }}"
                                   class="w-full h-[34px] rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-800 focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <button type="button" @click="removeRule(index)"
                                class="h-[34px] w-full md:w-[34px] rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 flex items-center justify-center cursor-pointer transition"
                                title="{{ __('Remove') }}">
                            <i class="fas fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </template>
                <p x-show="rules.length === 0" class="text-xs text-slate-400 py-3 text-center">{{ __('No keyword rules added yet. Click Add Rule to create one.') }}</p>
            </div>
        </div>

        {{-- 3. AI Auto-Reply (Gemini / Groq Free Tier) & Safe Fallback --}}
        <div class="bg-white border border-slate-200 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-wand-magic-sparkles text-cyan-600"></i>
                    <span>{{ __('AI Auto-Reply (Gemini / Groq Free Tier)') }}</span>
                </h2>
                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="ai_enabled" value="1" {{ old('ai_enabled', $setting->ai_enabled) ? 'checked' : '' }}
                           class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                    <span>{{ __('Enable AI Reply') }}</span>
                </label>
            </div>

            <div class="p-3.5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label for="ai_provider" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Provider') }} <span class="text-rose-500">*</span></label>
                        <select id="ai_provider" name="ai_provider" x-model="provider"
                                class="w-full h-[34px] rounded-md border @error('ai_provider') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <option value="gemini">Google Gemini (Free Tier)</option>
                            <option value="groq">Groq (Free Tier)</option>
                        </select>
                        @error('ai_provider')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="ai_model" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Model') }}</label>
                        <input id="ai_model" type="text" name="ai_model" x-model="model"
                               :placeholder="provider === 'groq' ? 'llama-3.1-8b-instant' : 'gemini-3.5-flash-lite'"
                               class="w-full h-[34px] rounded-md border @error('ai_model') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('ai_model')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="ai_daily_limit" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Daily Limit') }} <span class="text-rose-500">*</span></label>
                        <input id="ai_daily_limit" type="number" name="ai_daily_limit" min="1" max="5000"
                               value="{{ old('ai_daily_limit', $setting->ai_daily_limit ?: 200) }}"
                               class="w-full h-[34px] rounded-md border @error('ai_daily_limit') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('ai_daily_limit')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="ai_api_key" class="text-[11px] font-semibold text-slate-700 truncate">
                                {{ __('API Key') }}
                                @if($hasApiKey)
                                    <span class="text-[10px] text-emerald-600 font-semibold ml-1">({{ __('Saved') }})</span>
                                @endif
                            </label>
                            @if($hasApiKey)
                                <label class="inline-flex items-center gap-1 text-[10.5px] text-rose-600 cursor-pointer whitespace-nowrap">
                                    <input type="checkbox" name="clear_ai_api_key" value="1" class="rounded border-slate-300 text-rose-600">
                                    <span>{{ __('Clear') }}</span>
                                </label>
                            @endif
                        </div>
                        <input id="ai_api_key" type="password" name="ai_api_key" x-model="apiKey" autocomplete="new-password"
                               placeholder="{{ $hasApiKey ? __('Leave blank to keep saved key') : __('Paste API key') }}"
                               class="w-full h-[34px] rounded-md border @error('ai_api_key') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-2.5 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('ai_api_key')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    <div>
                        <label for="ai_system_prompt" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Business Instructions (Optional)') }}</label>
                        <textarea id="ai_system_prompt" name="ai_system_prompt" rows="3" x-model="systemPrompt"
                                  placeholder="{{ __('Example: Office hours 9 AM - 9 PM. Payment via online portal.') }}"
                                  class="w-full rounded-md border @error('ai_system_prompt') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden resize-y">{{ old('ai_system_prompt', $setting->ai_system_prompt) }}</textarea>
                        @error('ai_system_prompt')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="fallback_message" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Safe Fallback Message') }}</label>
                        <textarea id="fallback_message" name="fallback_message" rows="3"
                                  placeholder="{{ __('Thank you for your message! Our support team will get back to you shortly. Helpline: {helpline}') }}"
                                  class="w-full rounded-md border @error('fallback_message') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden resize-y">{{ old('fallback_message', $setting->fallback_message) }}</textarea>
                        @error('fallback_message')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Test AI Bar & Output --}}
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <label class="block text-[11px] font-semibold text-slate-700">{{ __('Test AI Connection') }}</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <input type="text" x-model="sampleQuestion"
                               placeholder="{{ __('Sample question (e.g. নেট স্লো হলে কী করব?)') }}"
                               class="flex-1 h-[34px] rounded-md border border-slate-200 bg-slate-50 px-3 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @if($canTestAutoReply)
                            <button type="button" @click="testAi()" :disabled="testing"
                                    class="h-[34px] px-4 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold rounded-md flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer transition">
                                <i class="fas" :class="testing ? 'fa-spinner fa-spin' : 'fa-flask'"></i>
                                <span x-text="testing ? @js(__('Testing...')) : @js(__('Test AI'))"></span>
                            </button>
                        @endif
                    </div>
                    <div x-show="testResult" x-cloak class="rounded-md border p-2.5 text-xs space-y-1.5"
                         :class="testOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-700'">
                        <p class="font-semibold" x-text="testResult"></p>
                        <p x-show="testReply" x-text="testReply" class="whitespace-pre-wrap text-slate-800 bg-white border border-emerald-100 rounded-md px-3 py-2 leading-relaxed"></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. WhatsApp Forward (New Live Chat & Support Tickets Only) --}}
        <div class="bg-white border border-slate-200 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-2">
                    <i class="fab fa-whatsapp text-emerald-600 text-sm"></i>
                    <span>{{ __('WhatsApp Forward (New Live Chat & Tickets)') }}</span>
                </h2>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="whatsapp_forward_enabled" value="1" {{ old('whatsapp_forward_enabled', $setting->whatsapp_forward_enabled) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Enable WhatsApp Forward') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 cursor-pointer">
                        <input type="checkbox" name="whatsapp_forward_off_hours_only" value="1" {{ old('whatsapp_forward_off_hours_only', $setting->whatsapp_forward_off_hours_only) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                        <span>{{ __('Off-hours only') }}</span>
                    </label>
                </div>
            </div>
            <div class="p-3.5">
                <label for="whatsapp_forward_numbers" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Admin / Staff WhatsApp Numbers (comma separated, max 5)') }}</label>
                <input id="whatsapp_forward_numbers" type="text" name="whatsapp_forward_numbers"
                       value="{{ old('whatsapp_forward_numbers', $setting->whatsapp_forward_numbers) }}"
                       placeholder="01722606245, 018XXXXXXXX"
                       class="w-full h-[34px] rounded-md border @error('whatsapp_forward_numbers') border-rose-500 @else border-slate-200 @enderror bg-slate-50 px-3 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('whatsapp_forward_numbers')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                <p class="text-[10.5px] text-slate-400 mt-1.5">{{ __('Forwards only when a new Live Chat or Support Ticket is created (uses your connected WhatsApp Gateway).') }}</p>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function autoReplyManager() {
        return {
            provider: @js(old('ai_provider', $setting->ai_provider ?: 'gemini')),
            model: @js(old('ai_model', $setting->ai_model ?? '')),
            apiKey: '',
            systemPrompt: @js(old('ai_system_prompt', $setting->ai_system_prompt ?? '')),
            rules: @js(old('keyword_rules', $keywordRules)),
            sampleQuestion: '',
            testing: false,
            testOk: false,
            testResult: '',
            testReply: '',

            addRule() {
                this.rules.push({ keywords: '', reply: '' });
            },

            removeRule(index) {
                this.rules.splice(index, 1);
            },

            async testAi() {
                this.testing = true;
                this.testResult = '';
                this.testReply = '';
                try {
                    const response = await fetch(@js(route('tenant.tickets.auto-reply.test')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                        },
                        body: JSON.stringify({
                            ai_provider: this.provider,
                            ai_model: this.model,
                            ai_api_key: this.apiKey,
                            ai_system_prompt: this.systemPrompt,
                            sample_question: this.sampleQuestion,
                        }),
                    });
                    const data = await response.json();
                    this.testOk = Boolean(response.ok && data.success);
                    this.testResult = data.message || (this.testOk ? @js(__('Success')) : @js(__('Failed')));
                    this.testReply = data.reply || '';
                } catch (error) {
                    this.testOk = false;
                    this.testResult = error.message || @js(__('AI connection test failed.'));
                } finally {
                    this.testing = false;
                }
            }
        };
    }
</script>
@endpush
