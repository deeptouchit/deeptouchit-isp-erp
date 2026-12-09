@extends('owner.layouts.app')

@section('page-title', 'Domain Mail & SMTP Settings')

@section('content')
<div class="space-y-3" x-data="{
    showAddModal: false,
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
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.mail-test-logs.index') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-clock-rotate-left text-[11px]"></i>
                <span>{{ __('Test Logs') }}</span>
            </a>
            <button type="button" @click="showTestModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-paper-plane text-[11px]"></i>
                <span>{{ __('Test Email') }}</span>
            </button>
            <button type="button" @click="showAddModal = true" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Add Mail Config') }}</span>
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
        <x-owner.kpi-card title="Total Configs" :value="$mailConfigs->count()" icon="fa-server" theme="blue" />
        <x-owner.kpi-card title="Active Host" :value="optional($mailConfigs->firstWhere('is_active', true))->mail_host ?? ($settings['mail_host'] ?? 'Not set')" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Encryption" :value="strtoupper(optional($mailConfigs->firstWhere('is_active', true))->mail_encryption ?? ($settings['mail_encryption'] ?? '—'))" icon="fa-lock" theme="cyan" />
        <x-owner.kpi-card title="From Address" :value="optional($mailConfigs->firstWhere('is_active', true))->mail_from_address ?? ($settings['mail_from_address'] ?? 'Not set')" icon="fa-inbox" theme="purple" />
        <x-owner.kpi-card title="Health Checks" :value="$mailHealth['total']" icon="fa-heart-pulse" theme="slate" />
        <x-owner.kpi-card title="Passed / Failed" :value="$mailHealth['passed'] . ' / ' . $mailHealth['failed']" icon="fa-chart-simple" theme="amber" />
    </div>

    <!-- Hidden Action Forms -->
    <form id="mailGlobalActivateForm" method="POST" class="hidden">@csrf</form>
    <form id="mailGlobalDeleteForm" method="POST" class="hidden">@csrf @method('DELETE')</form>

    <!-- Single Master Form Wrapping the Entire Table -->
    <section class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
        <form id="masterMailConfigForm" method="POST" action="{{ route('owner.mail-settings.configs.bulk-update') }}" @submit="saving = true">
            @csrf
            @method('PUT')
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800">{{ __('Mail Server Configurations') }}</h2>
                @if($mailConfigs->isNotEmpty())
                    <button type="submit" :disabled="saving" class="h-[32px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-save text-[11px]"></i>
                        <span x-show="!saving">{{ __('Save All') }}</span>
                        <span x-show="saving" x-cloak>{{ __('Saving...') }}</span>
                    </button>
                @endif
            </div>
            <x-owner.table-shell :has-rows="$mailConfigs->isNotEmpty()" empty-title="No mail configurations found" empty-message="Click Add Mail Config to add your first SMTP server." empty-icon="fa-envelope">
                <x-slot:head>
                    <tr>
                        <th class="text-center w-10 no-sort">#</th>
                        <th class="text-center">MAIL_MAILER</th>
                        <th class="text-center">MAIL_HOST</th>
                        <th class="text-center">MAIL_PORT</th>
                        <th class="text-center">MAIL_USERNAME</th>
                        <th class="text-center">MAIL_PASSWORD</th>
                        <th class="text-center">MAIL_ENCRYPTION</th>
                        <th class="text-center">MAIL_FROM_ADDRESS</th>
                        <th class="text-center no-sort">Action</th>
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @foreach($mailConfigs as $config)
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono text-xs text-slate-400">{{ $loop->iteration }}</td>
                            <td class="text-center">
                                <input type="text" name="configs[{{ $config->id }}][mail_mailer]" value="{{ $config->mail_mailer }}" required class="w-20 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono text-center uppercase">
                            </td>
                            <td class="text-left">
                                <input type="text" name="configs[{{ $config->id }}][mail_host]" value="{{ $config->mail_host }}" required class="w-44 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                            </td>
                            <td class="text-center">
                                <input type="number" name="configs[{{ $config->id }}][mail_port]" value="{{ $config->mail_port }}" required class="w-20 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono text-center">
                            </td>
                            <td class="text-left">
                                <input type="text" name="configs[{{ $config->id }}][mail_username]" value="{{ $config->mail_username }}" required class="w-44 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                            </td>
                        <td class="text-center">
                            <div class="relative w-36 mx-auto" x-data="{ showPwd: false }">
                                <input :type="showPwd ? 'text' : 'password'" name="configs[{{ $config->id }}][mail_password]" value="{{ $config->mail_password ? '••••••••••••' : '' }}" placeholder="••••••••" class="w-full h-[30px] pl-2 pr-7 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                                <button type="button" @click="showPwd = !showPwd" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-[11px]" aria-label="Toggle password visibility">
                                    <i class="fas" :class="showPwd ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                        </td>
                            <td class="text-center">
                                <select name="configs[{{ $config->id }}][mail_encryption]" class="w-24 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs uppercase">
                                    <option value="ssl" {{ $config->mail_encryption === 'ssl' ? 'selected' : '' }}>SSL</option>
                                    <option value="tls" {{ $config->mail_encryption === 'tls' ? 'selected' : '' }}>TLS</option>
                                    <option value="none" {{ $config->mail_encryption === 'none' ? 'selected' : '' }}>NONE</option>
                                </select>
                            </td>
                            <td class="text-left">
                                <input type="email" name="configs[{{ $config->id }}][mail_from_address]" value="{{ $config->mail_from_address }}" required class="w-44 h-[30px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                            </td>
                            <td class="text-center">
                                <button type="button"
                                    onclick="openMailActionDrawer(this, {{ $config->id }}, @js($config->mail_host), {{ $config->is_active ? 'true' : 'false' }}, '{{ route('owner.mail-settings.configs.activate', $config) }}', '{{ route('owner.mail-settings.configs.delete', $config) }}')"
                                    class="inline-flex items-center justify-center w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition"
                                    aria-label="Actions">
                                    <i class="fas fa-ellipsis-v text-[11px]"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-owner.table-shell>
        </form>
    </section>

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
            <form action="{{ route('owner.mail-settings.configs.store') }}" method="POST" class="p-4 space-y-3 overflow-y-auto" @submit="saving = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_MAILER <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_mailer" value="smtp" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_HOST <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_host" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="mail.somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_PORT <span class="text-rose-500">*</span></label>
                        <input type="number" name="mail_port" value="465" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_ENCRYPTION <span class="text-rose-500">*</span></label>
                        <select name="mail_encryption" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
                            <option value="ssl">SSL</option>
                            <option value="tls">TLS</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_USERNAME <span class="text-rose-500">*</span></label>
                        <input type="text" name="mail_username" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="billing@somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_PASSWORD</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" name="mail_password" class="w-full h-[34px] pl-2.5 pr-8 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="••••••••">
                            <button type="button" @click="showPassword = !showPassword" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">
                                <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_FROM_ADDRESS <span class="text-rose-500">*</span></label>
                        <input type="email" name="mail_from_address" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs font-mono" placeholder="noreply@somitysoft.com">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">MAIL_FROM_NAME</label>
                        <input type="text" name="mail_from_name" value="SomitySoft Billing" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:ring-1 focus:ring-cyan-500 text-xs">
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
        if (event.key === 'Escape') window.closeMailActionDrawer();
    });
})();
</script>
@endpush
