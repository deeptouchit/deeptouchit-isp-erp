@extends('owner.layouts.app')

@section('page-title', 'Domain Mail & SMTP Settings')

@section('content')
<div class="space-y-3" x-data="{
    showTestModal: false,
    showPassword: false,
    saving: false,
    testing: false
}">
    <!-- Compact Page Header Card -->
    <div class="bg-white rounded-lg border border-slate-200/90 shadow-xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-envelope-open-text text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Mail & SMTP Settings') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.mail-test-logs.index') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-clock-rotate-left text-[11px]"></i>
                <span>{{ __('Test Logs') }}</span>
            </a>
            <button type="button" @click="showTestModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-paper-plane text-[11px]"></i>
                <span>{{ __('Test Email') }}</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800 flex items-center gap-2">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <div class="font-semibold mb-1">Please correct the following:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="SMTP Server" :value="($settings['mail_host'] ?? 'Not set') . ':' . ($settings['mail_port'] ?? '465')" icon="fa-server" theme="blue" />
        <x-owner.kpi-card title="Encryption" :value="strtoupper($settings['mail_encryption'] ?? 'SSL')" icon="fa-lock" theme="cyan" />
        <x-owner.kpi-card title="Billing Mailbox" :value="$settings['billing_email'] ?? $settings['mail_username'] ?? 'Not set'" icon="fa-inbox" theme="purple" />
        <x-owner.kpi-card title="Sender Display" :value="$settings['mail_from_name'] ?? 'SomitySoft Billing'" icon="fa-signature" theme="slate" />
        <x-owner.kpi-card title="Health Checks" :value="$mailHealth['total']" icon="fa-heart-pulse" theme="emerald" />
        <x-owner.kpi-card title="Passed / Failed" :value="$mailHealth['passed'] . ' / ' . $mailHealth['failed']" icon="fa-chart-simple" theme="amber" />
    </div>

    <!-- Inline Table Form (like /owner/automation) -->
    <section class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
        <form action="{{ route('owner.mail-settings.update') }}" method="POST" @submit="saving = true">
            @csrf
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Domain SMTP Server Configuration') }}</h2>
                <button type="submit" :disabled="saving" class="h-[32px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
                    <i class="fas fa-save text-[11px]"></i>
                    <span x-show="!saving">{{ __('Save SMTP Settings') }}</span>
                    <span x-show="saving" x-cloak>{{ __('Saving...') }}</span>
                </button>
            </div>
            <div class="overflow-x-auto m-[3px]">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center w-10 no-sort">#</th>
                            <th class="text-left w-56">Parameter</th>
                            <th class="text-left">Configuration Value</th>
                            <th class="text-left">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">1</td>
                            <td class="text-left font-semibold text-xs text-slate-800">SMTP Host <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <input type="text" name="mail_host" value="{{ $settings['mail_host'] ?? '' }}" required class="w-full max-w-md h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="mail.somitysoft.com">
                            </td>
                            <td class="text-left text-xs text-slate-500">Outgoing SMTP mail server hostname</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">2</td>
                            <td class="text-left font-semibold text-xs text-slate-800">SMTP Port <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <input type="number" name="mail_port" value="{{ $settings['mail_port'] ?? '465' }}" required class="w-36 h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="465">
                            </td>
                            <td class="text-left text-xs text-slate-500">465 (SSL), 587 (TLS), or 25</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">3</td>
                            <td class="text-left font-semibold text-xs text-slate-800">Encryption <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <select name="mail_encryption" class="w-36 h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                                    <option value="ssl" {{ ($settings['mail_encryption'] ?? 'ssl') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                    <option value="tls" {{ ($settings['mail_encryption'] ?? '') === 'tls' ? 'selected' : '' }}>TLS</option>
                                    <option value="none" {{ ($settings['mail_encryption'] ?? '') === 'none' ? 'selected' : '' }}>None</option>
                                </select>
                            </td>
                            <td class="text-left text-xs text-slate-500">Transport security protocol</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">4</td>
                            <td class="text-left font-semibold text-xs text-slate-800">SMTP Username <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <input type="text" name="mail_username" value="{{ $settings['mail_username'] ?? '' }}" required class="w-full max-w-md h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="billing@somitysoft.com">
                            </td>
                            <td class="text-left text-xs text-slate-500">SMTP authentication username</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">5</td>
                            <td class="text-left font-semibold text-xs text-slate-800">SMTP Password</td>
                            <td class="text-left">
                                <div class="relative max-w-md">
                                    <input :type="showPassword ? 'text' : 'password'" name="mail_password" value="{{ $settings['mail_password'] ?? '' }}" class="w-full h-[32px] pl-2.5 pr-8 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="••••••••••••">
                                    <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">
                                        <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-left text-xs text-slate-500">Leave masked to keep existing password</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">6</td>
                            <td class="text-left font-semibold text-xs text-slate-800">From Email Address <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <input type="email" name="mail_from_address" value="{{ $settings['mail_from_address'] ?? '' }}" required class="w-full max-w-md h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="noreply@somitysoft.com">
                            </td>
                            <td class="text-left text-xs text-slate-500">Sender email shown to recipients</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">7</td>
                            <td class="text-left font-semibold text-xs text-slate-800">From Display Name <span class="text-rose-500">*</span></td>
                            <td class="text-left">
                                <input type="text" name="mail_from_name" value="{{ $settings['mail_from_name'] ?? 'SomitySoft Billing' }}" required class="w-full max-w-md h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                            </td>
                            <td class="text-left text-xs text-slate-500">Display name in email headers</td>
                        </tr>
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">8</td>
                            <td class="text-left font-semibold text-xs text-slate-800">Billing Mailbox</td>
                            <td class="text-left">
                                <input type="email" name="billing_email" value="{{ $settings['billing_email'] ?? '' }}" class="w-full max-w-md h-[32px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="billing@somitysoft.com">
                            </td>
                            <td class="text-left text-xs text-slate-500">Reply-to / billing notification mailbox</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </form>
    </section>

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
            <form action="{{ route('owner.mail-settings.test') }}" method="POST" class="p-4 space-y-3" @submit="testing = true">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Recipient Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="test_email" required class="w-full h-[34px] px-3 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-emerald-500 text-xs font-mono" placeholder="admin@example.com">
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
</div>
@endsection
