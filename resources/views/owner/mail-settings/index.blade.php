@extends('owner.layouts.app')

@section('page-title', 'Domain Mail & SMTP Settings')

@section('content')
<div class="space-y-3" x-data="{
    showSmtpModal: false,
    showTestModal: false,
    showPassword: false,
    saving: false,
    testing: false,
    applyDomainPreset(host, port, enc, user) {
        if (this.$refs.mailHost) this.$refs.mailHost.value = host;
        if (this.$refs.mailPort) this.$refs.mailPort.value = port;
        if (this.$refs.mailEnc) this.$refs.mailEnc.value = enc;
        if (user && this.$refs.mailUser) this.$refs.mailUser.value = user;
    }
}">
    <!-- Compact Page Header Card -->
    <div class="bg-white rounded-lg border border-slate-200/90 shadow-xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-envelope-open-text text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Mail & SMTP Settings') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button type="button" @click="showTestModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-paper-plane text-[11px]"></i>
                <span>{{ __('Test Email') }}</span>
            </button>
            <a href="{{ route('owner.mail-settings.test-history.export') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[11px]"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            <button type="button" @click="showSmtpModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-sliders text-[11px]"></i>
                <span>{{ __('Configure SMTP') }}</span>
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

    <!-- Active SMTP Configuration Table -->
    <section class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">{{ __('Active SMTP Server Configuration') }}</h2>
            <button type="button" @click="showSmtpModal = true" class="text-[11px] font-semibold text-cyan-600 hover:underline">
                <i class="fas fa-pen mr-1"></i>{{ __('Edit Settings') }}
            </button>
        </div>
        <x-owner.table-shell :has-rows="true">
            <x-slot:head>
                <tr>
                    <th class="text-center">SMTP Host</th>
                    <th class="text-center">Port</th>
                    <th class="text-center">Encryption</th>
                    <th class="text-center">Username</th>
                    <th class="text-center">From Address</th>
                    <th class="text-center">From Name</th>
                    <th class="text-center no-sort">Status</th>
                    <th class="text-center no-sort">Action</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                <tr class="whitespace-nowrap">
                    <td class="text-left font-mono text-xs font-semibold text-slate-800">{{ $settings['mail_host'] ?? '—' }}</td>
                    <td class="text-center font-mono text-xs">{{ $settings['mail_port'] ?? '465' }}</td>
                    <td class="text-center uppercase text-xs font-semibold">{{ $settings['mail_encryption'] ?? 'ssl' }}</td>
                    <td class="text-left font-mono text-xs">{{ $settings['mail_username'] ?? '—' }}</td>
                    <td class="text-left font-mono text-xs">{{ $settings['mail_from_address'] ?? '—' }}</td>
                    <td class="text-left text-xs">{{ $settings['mail_from_name'] ?? '—' }}</td>
                    <td class="text-center">
                        @if(!empty($settings['mail_host']) && !empty($settings['mail_username']))
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Configured</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">Setup Needed</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <button type="button" @click="showSmtpModal = true" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold transition">
                            <i class="fas fa-sliders"></i>
                            <span>Configure</span>
                        </button>
                    </td>
                </tr>
            </x-slot:body>
        </x-owner.table-shell>
    </section>

    <!-- Filter Toolbar for Test History -->
    <x-owner.filter-toolbar action="{{ route('owner.mail-settings.index') }}" reset-url="{{ route('owner.mail-settings.index') }}" form-id="owner-mail-test-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <select name="test_status" aria-label="Test status" class="h-[34px] w-full md:w-40 px-2.5 py-0 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Test Results</option>
                <option value="passed" {{ request('test_status') === 'passed' ? 'selected' : '' }}>Passed</option>
                <option value="failed" {{ request('test_status') === 'failed' ? 'selected' : '' }}>Failed</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- SMTP Test History Table -->
    <section class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-800">{{ __('SMTP Diagnostic & Test History') }}</h2>
            @if($mailHealth['total'] > 0)
                <form id="clear-mail-logs-form" method="POST" action="{{ route('owner.mail-settings.test-history.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="confirmClearMailLogs()" class="text-[11px] font-semibold text-rose-600 hover:underline">
                        <i class="fas fa-trash-can mr-1"></i>{{ __('Clear History') }}
                    </button>
                </form>
            @endif
        </div>
        <x-owner.table-shell
            :has-rows="$mailTestLogs->isNotEmpty()"
            empty-title="No SMTP test logs found"
            empty-message="Run a live test email to verify SMTP delivery and latency."
            empty-icon="fa-envelope-circle-check"
        >
            <x-slot:head>
                <tr>
                    <th class="text-center w-10 no-sort">#</th>
                    <th class="text-center">Recipient</th>
                    <th class="text-center">Host</th>
                    <th class="text-center">Port</th>
                    <th class="text-center">Encryption</th>
                    <th class="text-center">Latency</th>
                    <th class="text-center no-sort">Status</th>
                    <th class="text-center">Tested At</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                @foreach($mailTestLogs as $log)
                    <tr class="whitespace-nowrap">
                        <td class="text-center font-mono text-xs text-slate-400">{{ ($mailTestLogs->currentPage() - 1) * $mailTestLogs->perPage() + $loop->iteration }}</td>
                        <td class="text-left font-mono text-xs font-semibold text-slate-800">{{ $log->recipient }}</td>
                        <td class="text-left font-mono text-xs">{{ $log->host }}</td>
                        <td class="text-center font-mono text-xs">{{ $log->port }}</td>
                        <td class="text-center uppercase text-xs">{{ $log->encryption }}</td>
                        <td class="text-right font-mono text-xs">{{ $log->latency_ms ? $log->latency_ms . ' ms' : '—' }}</td>
                        <td class="text-center">
                            @if($log->success)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Passed</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">Failed</span>
                            @endif
                        </td>
                        <td class="text-center font-mono text-xs text-slate-500">{{ $log->tested_at ? \Carbon\Carbon::parse($log->tested_at)->format('d M Y, h:i A') : '—' }}</td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-owner.table-shell>
        @if($mailTestLogs->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-100">
                {{ $mailTestLogs->links() }}
            </div>
        @endif
    </section>

    <!-- Configure SMTP Modal -->
    <div x-show="showSmtpModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
        <div @click.outside="showSmtpModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center">
                        <i class="fas fa-sliders text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">{{ __('Configure Domain SMTP') }}</h2>
                </div>
                <button @click="showSmtpModal = false" type="button" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form action="{{ route('owner.mail-settings.update') }}" method="POST" class="p-4 space-y-3 overflow-y-auto" @submit="saving = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">SMTP Host <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_host" x-ref="mailHost" value="{{ $settings['mail_host'] ?? '' }}" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="mail.somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">SMTP Port <span class="text-rose-500">*</span></label>
                        <input type="number" name="mail_port" x-ref="mailPort" value="{{ $settings['mail_port'] ?? '465' }}" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="465">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Encryption <span class="text-rose-500">*</span></label>
                        <select name="mail_encryption" x-ref="mailEnc" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                            <option value="ssl" {{ ($settings['mail_encryption'] ?? 'ssl') === 'ssl' ? 'selected' : '' }}>SSL</option>
                            <option value="tls" {{ ($settings['mail_encryption'] ?? '') === 'tls' ? 'selected' : '' }}>TLS</option>
                            <option value="none" {{ ($settings['mail_encryption'] ?? '') === 'none' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">SMTP Username <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_username" x-ref="mailUser" value="{{ $settings['mail_username'] ?? '' }}" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="billing@somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">SMTP Password</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" name="mail_password" value="{{ $settings['mail_password'] ?? '' }}" class="w-full h-[34px] pl-2.5 pr-8 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="••••••••••••">
                            <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">
                                <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Email Address <span class="text-rose-500">*</span></label>
                        <input type="email" name="mail_from_address" value="{{ $settings['mail_from_address'] ?? '' }}" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="noreply@somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Display Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_from_name" value="{{ $settings['mail_from_name'] ?? 'SomitySoft Billing' }}" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Billing Mailbox</label>
                        <input type="email" name="billing_email" value="{{ $settings['billing_email'] ?? '' }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="billing@somitysoft.com">
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showSmtpModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" :disabled="saving" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold">
                        <span x-show="!saving">Save SMTP Settings</span>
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

@push('scripts')
<script>
function confirmClearMailLogs() {
    const form = document.getElementById('clear-mail-logs-form');
    if (!form) return;
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Clear SMTP Test History?',
            text: 'All SMTP diagnostic test logs will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Clear All',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    } else if (confirm('Clear all SMTP test history?')) {
        form.submit();
    }
}
</script>
@endpush
