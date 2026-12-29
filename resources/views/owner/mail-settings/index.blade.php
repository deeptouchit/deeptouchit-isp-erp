@extends('owner.layouts.app')

@section('page-title', 'Mail & SMTP Settings')

@push('styles')
<style>
    #masterMailConfigForm .saas-table th {
        padding: 6px 5px !important;
        font-size: 10px !important;
        white-space: nowrap;
        text-align: center;
    }
    #masterMailConfigForm .saas-table td {
        padding: 5px 5px !important;
        white-space: nowrap;
        vertical-align: middle;
    }
    #masterMailConfigForm .saas-table input,
    #masterMailConfigForm .saas-table select {
        font-family: inherit;
    }
</style>
@endpush

@section('content')
@php
    $activeMailConfig = $mailConfigs->firstWhere('is_active', true);
    $kpiActiveHost = $activeMailConfig?->mail_host ?? ($settings['mail_host'] ?? 'Not set');
    $kpiEncryption = strtoupper($activeMailConfig?->mail_encryption ?? ($settings['mail_encryption'] ?? '—'));
    $kpiFromAddress = $activeMailConfig?->mail_from_address ?? ($settings['mail_from_address'] ?? 'Not set');
@endphp
<div class="space-y-2.5" x-data="{
    showAddModal: {{ ($errors->any() && !$errors->has('test_email') && !$errors->has('configs.*')) ? 'true' : 'false' }},
    showTestModal: {{ $errors->has('test_email') ? 'true' : 'false' }},
    showPassword: false,
    saving: false,
    testing: false
}">
    <!-- Compact Page Header Card -->
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-envelope-open-text text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Mail & SMTP Settings') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.mail-test-logs.index') }}" class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-clock-rotate-left text-[10px]"></i>
                <span>{{ __('Test Logs') }}</span>
            </a>
            <button type="button" @click="showTestModal = true" class="h-[32px] px-2.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-paper-plane text-[10px]"></i>
                <span>{{ __('Test Email') }}</span>
            </button>
            <button type="button" @click="showAddModal = true" class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-plus text-[10px]"></i>
                <span>{{ __('Add Config') }}</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-800 flex items-center gap-2">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Global KPI Cards (AGENTS.md §4) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Configs" :value="$mailConfigs->count()" icon="fa-server" theme="blue" />
        <x-owner.kpi-card title="Active Host" :value="$kpiActiveHost" icon="fa-circle-check" theme="emerald" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Encryption" :value="$kpiEncryption" icon="fa-lock" theme="cyan" />
        <x-owner.kpi-card title="From Address" :value="$kpiFromAddress" icon="fa-inbox" theme="purple" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Health Checks" :value="$mailHealth['total']" icon="fa-heart-pulse" theme="slate" />
        <x-owner.kpi-card title="Passed / Failed" :value="$mailHealth['passed'] . ' / ' . $mailHealth['failed']" icon="fa-chart-simple" theme="amber" />
    </div>

    <!-- Hidden Action Forms -->
    <form id="mailGlobalActivateForm" method="POST" class="hidden">@csrf</form>
    <form id="mailGlobalDeleteForm" method="POST" class="hidden">@csrf @method('DELETE')</form>

    <!-- Single Master Form Wrapping the Compact Table (AGENTS.md §6) -->
    <form id="masterMailConfigForm" method="POST" action="{{ route('owner.mail-settings.configs.bulk-update') }}" novalidate @submit="saving = true">
        @csrf
        @method('PUT')
        <x-owner.table-shell :has-rows="$mailConfigs->isNotEmpty()" empty-title="No mail configurations found" empty-message="Click Add Config to add your first SMTP server." empty-icon="fa-envelope">
            <x-slot:head>
                <tr>
                    <th class="text-center w-8 no-sort">#</th>
                    <th class="text-center w-[76px]">Mailer</th>
                    <th class="text-center">Host</th>
                    <th class="text-center w-[58px]">Port</th>
                    <th class="text-center">Username</th>
                    <th class="text-center w-[114px]">Password</th>
                    <th class="text-center w-[64px]">Enc.</th>
                    <th class="text-center">From</th>
                    <th class="text-center w-11 no-sort">Action</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                @foreach($mailConfigs as $config)
                    <tr class="whitespace-nowrap">
                        <td class="text-center font-mono text-[11px] text-slate-400">
                            <span class="inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full {{ $config->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}" title="{{ $config->is_active ? 'Active' : 'Inactive' }}"></span>
                                {{ $loop->iteration }}
                            </span>
                        </td>
                        <td class="text-center">
                            <select name="configs[{{ $config->id }}][mail_mailer]" aria-label="Mailer" class="w-[74px] h-[28px] px-1.5 rounded-md border @error("configs.{$config->id}.mail_mailer") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px] uppercase">
                                <option value="smtp" @selected(old("configs.{$config->id}.mail_mailer", $config->mail_mailer) === 'smtp')>SMTP</option>
                                <option value="sendmail" @selected(old("configs.{$config->id}.mail_mailer", $config->mail_mailer) === 'sendmail')>MAIL</option>
                            </select>
                            @error("configs.{$config->id}.mail_mailer")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-left">
                            <input type="text" name="configs[{{ $config->id }}][mail_host]" value="{{ old("configs.{$config->id}.mail_host", $config->mail_host) }}" aria-label="Host" class="w-full min-w-[120px] max-w-[180px] h-[28px] px-2 rounded-md border @error("configs.{$config->id}.mail_host") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px]">
                            @error("configs.{$config->id}.mail_host")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-center">
                            <input type="number" name="configs[{{ $config->id }}][mail_port]" value="{{ old("configs.{$config->id}.mail_port", $config->mail_port) }}" aria-label="Port" class="w-[54px] h-[28px] px-1 rounded-md border @error("configs.{$config->id}.mail_port") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px] font-mono text-center">
                            @error("configs.{$config->id}.mail_port")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-left">
                            <input type="text" name="configs[{{ $config->id }}][mail_username]" value="{{ old("configs.{$config->id}.mail_username", $config->mail_username) }}" aria-label="Username" class="w-full min-w-[90px] max-w-[140px] h-[28px] px-2 rounded-md border @error("configs.{$config->id}.mail_username") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px]">
                            @error("configs.{$config->id}.mail_username")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-center">
                            <div class="relative w-[108px] mx-auto" x-data="{ showPwd: false }">
                                <input :type="showPwd ? 'text' : 'password'" name="configs[{{ $config->id }}][mail_password]" value="" autocomplete="new-password" placeholder="Keep saved" aria-label="Password" class="w-full h-[28px] pl-2 pr-6 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px]">
                                <button type="button" @click="showPwd = !showPwd" class="absolute right-1.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-[10px]" aria-label="Toggle password visibility">
                                    <i class="fas" :class="showPwd ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                        </td>
                        <td class="text-center">
                            <select name="configs[{{ $config->id }}][mail_encryption]" aria-label="Encryption" class="w-[62px] h-[28px] px-1 rounded-md border @error("configs.{$config->id}.mail_encryption") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px] uppercase">
                                <option value="ssl" @selected(old("configs.{$config->id}.mail_encryption", $config->mail_encryption) === 'ssl')>SSL</option>
                                <option value="tls" @selected(old("configs.{$config->id}.mail_encryption", $config->mail_encryption) === 'tls')>TLS</option>
                                <option value="none" @selected(old("configs.{$config->id}.mail_encryption", $config->mail_encryption) === 'none')>NONE</option>
                            </select>
                            @error("configs.{$config->id}.mail_encryption")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-left">
                            <input type="email" name="configs[{{ $config->id }}][mail_from_address]" value="{{ old("configs.{$config->id}.mail_from_address", $config->mail_from_address) }}" aria-label="From Address" class="w-full min-w-[140px] max-w-[200px] h-[28px] px-2 rounded-md border @error("configs.{$config->id}.mail_from_address") border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-[11px]">
                            @error("configs.{$config->id}.mail_from_address")<p class="mt-0.5 text-[10px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                        </td>
                        <td class="text-center">
                            <button type="button"
                                onclick="openMailActionDrawer(this, {{ $config->id }}, @js($config->mail_host), {{ $config->is_active ? 'true' : 'false' }}, '{{ route('owner.mail-settings.configs.activate', $config) }}', '{{ route('owner.mail-settings.configs.delete', $config) }}')"
                                class="inline-flex items-center justify-center w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition cursor-pointer"
                                aria-label="Actions">
                                <i class="fas fa-ellipsis-v text-[10px]"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
            @if($mailConfigs->isNotEmpty())
                <x-slot:pagination>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <span class="text-[11px] text-slate-500">
                            <i class="fas fa-circle-info text-cyan-600 mr-1" aria-hidden="true"></i>
                            {{ __('Leave password blank to keep the saved credential.') }}
                        </span>
                        <button type="submit" :disabled="saving" class="h-[32px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer shadow-xs">
                            <i class="fas fa-save text-[10px]" aria-hidden="true"></i>
                            <span x-show="!saving">{{ __('Save All Changes') }}</span>
                            <span x-show="saving" x-cloak>{{ __('Saving...') }}</span>
                        </button>
                    </div>
                </x-slot:pagination>
            @endif
        </x-owner.table-shell>
    </form>

    <!-- Add Mail Config Modal -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
        <div @click.outside="showAddModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center">
                        <i class="fas fa-plus text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">{{ __('Add Mail Configuration') }}</h2>
                </div>
                <button @click="showAddModal = false" type="button" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="addMailConfigForm" action="{{ route('owner.mail-settings.configs.store') }}" method="POST" novalidate class="p-4 space-y-3 overflow-y-auto" @submit="saving = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Mailer <span class="text-rose-500">*</span></label>
                        <select name="mail_mailer" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_mailer') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                            <option value="">-- Select --</option>
                            <option value="smtp" @selected(old('mail_mailer') === 'smtp')>SMTP</option>
                            <option value="sendmail" @selected(old('mail_mailer') === 'sendmail')>Sendmail</option>
                        </select>
                        @error('mail_mailer')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Host <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_host" value="{{ old('mail_host') }}" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_host') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs" placeholder="smtp.example.com">
                        @error('mail_host')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Port <span class="text-rose-500">*</span></label>
                        <input type="number" name="mail_port" value="{{ old('mail_port') }}" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_port') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="587">
                        @error('mail_port')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Encryption <span class="text-rose-500">*</span></label>
                        <select name="mail_encryption" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_encryption') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                            <option value="">-- Select --</option>
                            <option value="ssl" @selected(old('mail_encryption') === 'ssl')>SSL</option>
                            <option value="tls" @selected(old('mail_encryption') === 'tls')>TLS</option>
                            <option value="none" @selected(old('mail_encryption') === 'none')>None</option>
                        </select>
                        @error('mail_encryption')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Username <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_username" value="{{ old('mail_username') }}" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_username') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs" placeholder="billing@yourdomain.com">
                        @error('mail_username')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Password</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" name="mail_password" autocomplete="new-password" class="w-full h-[32px] pl-2 pr-7 rounded-md border @error('mail_password') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs" placeholder="••••••••">
                            <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-[11px]">
                                <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('mail_password')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Address <span class="text-rose-500">*</span></label>
                        <input type="email" name="mail_from_address" value="{{ old('mail_from_address') }}" aria-required="true" class="w-full h-[32px] px-2 rounded-md border @error('mail_from_address') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs" placeholder="noreply@yourdomain.com">
                        @error('mail_from_address')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Name</label>
                        <input type="text" name="mail_from_name" value="{{ old('mail_from_name') }}" class="w-full h-[32px] px-2 rounded-md border @error('mail_from_name') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs" placeholder="Billing">
                        @error('mail_from_name')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700 pt-1 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="rounded text-cyan-600 focus:ring-cyan-500">
                    <span class="font-medium">Set as active mail configuration</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showAddModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" :disabled="saving" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold">
                        <span x-show="!saving">Add Mail Config</span>
                        <span x-show="saving" x-cloak>Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Test Email Modal -->
    <div x-show="showTestModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
        <div @click.outside="showTestModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                        <i class="fas fa-paper-plane text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">{{ __('Test Email Dispatch') }}</h2>
                </div>
                <button @click="showTestModal = false" type="button" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="testMailForm" action="{{ route('owner.mail-settings.test') }}" method="POST" novalidate class="p-4 space-y-3" @submit="testing = true">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Recipient Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="test_email" value="{{ old('test_email') }}" aria-required="true" class="w-full h-[34px] px-3 rounded-md border @error('test_email') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-500 text-xs font-mono" placeholder="admin@example.com">
                    @error('test_email')<p class="mt-1 text-[11px] text-rose-600" data-field-error>{{ $message }}</p>@enderror
                </div>
                <div class="pt-2 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showTestModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" :disabled="testing" class="h-[34px] px-4 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        <span x-show="!testing">Send Test Email</span>
                        <span x-show="testing" x-cloak>Sending...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Floating 3-Dot Action Drawer -->
    <div id="mailActionDrawer" class="hidden fixed z-50 w-44 p-1.5 bg-white border border-slate-200 rounded-lg shadow-xl text-left">
        <button type="button" id="mailDrawerActivateBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-emerald-700 hover:bg-emerald-50">
            <i class="fas fa-circle-check w-3.5 text-center"></i>
            <span>Set as Active</span>
        </button>
        <button type="button" id="mailDrawerTestBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-slate-700 hover:bg-slate-50">
            <i class="fas fa-paper-plane w-3.5 text-center text-emerald-600"></i>
            <span>Send Test Email</span>
        </button>
        <div class="my-1 border-t border-slate-100"></div>
        <button type="button" id="mailDrawerDeleteBtn" class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md text-left text-[11px] font-medium text-rose-600 hover:bg-rose-50">
            <i class="fas fa-trash w-3.5 text-center"></i>
            <span>Delete Config</span>
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const drawer = document.getElementById('mailActionDrawer');
    const activateBtn = document.getElementById('mailDrawerActivateBtn');
    const testBtn = document.getElementById('mailDrawerTestBtn');
    const deleteBtn = document.getElementById('mailDrawerDeleteBtn');
    const activateForm = document.getElementById('mailGlobalActivateForm');
    const deleteForm = document.getElementById('mailGlobalDeleteForm');
    let activeHost = '';
    let activeIsActive = false;
    let activeActivateUrl = '';
    let activeDeleteUrl = '';

    window.closeMailActionDrawer = function () {
        if (drawer) drawer.classList.add('hidden');
        activeHost = '';
        activeIsActive = false;
        activeActivateUrl = '';
        activeDeleteUrl = '';
    };

    window.openMailActionDrawer = function (trigger, id, host, isActive, activateUrl, deleteUrl) {
        if (!drawer) return;
        activeHost = host;
        activeIsActive = isActive;
        activeActivateUrl = activateUrl;
        activeDeleteUrl = deleteUrl;
        if (activateBtn) {
            activateBtn.classList.toggle('hidden', Boolean(isActive));
        }
        drawer.classList.remove('hidden');

        const rect = trigger.getBoundingClientRect();
        const drawerHeight = drawer.offsetHeight || 110;
        const drawerWidth = drawer.offsetWidth || 176;
        const spaceBelow = window.innerHeight - rect.bottom;

        drawer.style.top = spaceBelow >= drawerHeight + 8
            ? (rect.bottom + 4) + 'px'
            : Math.max(8, rect.top - drawerHeight - 4) + 'px';
        drawer.style.left = Math.max(8, Math.min(rect.right - drawerWidth, window.innerWidth - drawerWidth - 8)) + 'px';
    };

    if (activateBtn) {
        activateBtn.addEventListener('click', function () {
            if (activeIsActive || !activeActivateUrl) return;
            const host = activeHost;
            const url = activeActivateUrl;
            window.closeMailActionDrawer();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `Activate ${host}?`,
                    text: 'This mail configuration will become the active SMTP server.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#059669',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Activate',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed && activateForm) {
                        activateForm.action = url;
                        activateForm.submit();
                    }
                });
            } else if (activateForm) {
                activateForm.action = url;
                activateForm.submit();
            }
        });
    }

    if (testBtn) {
        testBtn.addEventListener('click', function () {
            const root = document.querySelector('[x-data]');
            if (root && window.Alpine) Alpine.$data(root).showTestModal = true;
            window.closeMailActionDrawer();
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            if (!activeDeleteUrl) return;
            const host = activeHost || 'this mail config';
            const url = activeDeleteUrl;
            window.closeMailActionDrawer();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Delete Mail Config?',
                    text: `Are you sure you want to delete "${host}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Delete',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed && deleteForm) {
                        deleteForm.action = url;
                        deleteForm.submit();
                    }
                });
            } else if (confirm(`Delete "${host}"?`)) {
                deleteForm.action = url;
                deleteForm.submit();
            }
        });
    }

    window.confirmMailActivate = function (id, host, isActive) {
        if (isActive) return;
        const form = document.getElementById('mail-activate-form-' + id);
        if (!form) return;
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: `Activate ${host}?`,
                text: 'This mail configuration will become the active SMTP server.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Activate',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        } else {
            form.submit();
        }
    };

    document.addEventListener('click', function (event) {
        if (!drawer || drawer.classList.contains('hidden')) return;
        if (!event.target.closest('#mailActionDrawer') && !event.target.closest('[onclick*="openMailActionDrawer"]')) {
            window.closeMailActionDrawer();
        }
    });
    window.addEventListener('scroll', window.closeMailActionDrawer, { passive: true });
    window.addEventListener('resize', window.closeMailActionDrawer);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            window.closeMailActionDrawer();
            const root = document.querySelector('[x-data]');
            if (window.Alpine && root) {
                const data = Alpine.$data(root);
                data.showAddModal = false;
                data.showTestModal = false;
            }
        }
    });

    ['masterMailConfigForm', 'addMailConfigForm', 'testMailForm'].forEach((formId) => {
        const formEl = document.getElementById(formId);
        if (!formEl) return;
        const firstErr = formEl.querySelector('[data-field-error]');
        if (firstErr) {
            const invalidField = firstErr.parentElement.querySelector('input, select, textarea');
            if (invalidField && typeof invalidField.focus === 'function') {
                setTimeout(() => invalidField.focus(), 50);
            }
        }
        formEl.querySelectorAll('input, select, textarea').forEach((field) => {
            const clearErr = () => {
                field.classList.remove('border-rose-500');
                field.classList.add('border-slate-200');
                const err = field.parentElement.querySelector('[data-field-error]');
                if (err) err.remove();
            };
            field.addEventListener('input', clearErr);
            field.addEventListener('change', clearErr);
        });
    });
})();
</script>
@endpush
