@extends('tenant.layouts.app')

@section('title', $nas->shortname . ' - ' . __('NAS Gateway Details'))

@php
    $formatBytes = static function (int $bytes): string {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    };

    $formatDuration = static function (?int $seconds): string {
        $sec = max(0, (int) $seconds);
        $days = intdiv($sec, 86400);
        $hours = intdiv($sec % 86400, 3600);
        $mins = intdiv($sec % 3600, 60);
        $secs = $sec % 60;
        if ($days > 0) {
            return sprintf('%dd %02dh %02dm', $days, $hours, $mins);
        }
        return sprintf('%02d:%02d:%02d', $hours, $mins, $secs);
    };

    $totalActiveTraffic = $activeUploadBytes + $activeDownloadBytes;
    $authPort = $nas->ports;
    $coaPort = $nas->coa_port;
    $accountingPort = config('radius.accounting_port');

    $cliSnippet = ($radiusServerIp && $authPort && $coaPort && $accountingPort)
        ? match ($nas->type) {
            'mikrotik' => "/radius add service=ppp,hotspot address={$radiusServerIp} secret=\"<YOUR_RADIUS_SECRET>\" authentication-port={$authPort} accounting-port={$accountingPort} timeout=3s\n/radius incoming set accept=yes port={$coaPort}\n/ppp aaa set use-radius=yes accounting=yes interim-update=5m",
            'cisco' => "aaa new-model\nradius server SOMITYSOFT\n address ipv4 {$radiusServerIp} auth-port {$authPort} acct-port {$accountingPort}\n key <YOUR_RADIUS_SECRET>\naaa server radius dynamic-author\n client {$radiusServerIp} server-key <YOUR_RADIUS_SECRET>\n port {$coaPort}",
            'huawei' => "radius-server template somitysoft\n radius-server authentication {$radiusServerIp} {$authPort}\n radius-server accounting {$radiusServerIp} {$accountingPort}\n radius-server shared-key cipher <YOUR_RADIUS_SECRET>\nradius-server authorization {$radiusServerIp} shared-key cipher <YOUR_RADIUS_SECRET> server-port {$coaPort}",
            'juniper' => "set access radius-server {$radiusServerIp} port {$authPort} accounting-port {$accountingPort} secret \"<YOUR_RADIUS_SECRET>\"\nset access radius-options dynamic-requests port {$coaPort}",
            'accel-ppp' => "[radius]\nserver={$radiusServerIp},<YOUR_RADIUS_SECRET>,auth-port={$authPort},acct-port={$accountingPort},req-limit=50,fail-timeout=0\ndae-server=0.0.0.0:{$coaPort},<YOUR_RADIUS_SECRET>\nacct-interim-interval=300",
            default => "# FreeRADIUS Server: {$radiusServerIp}\n# Auth Port: {$authPort}/UDP | Acct Port: {$accountingPort}/UDP | CoA/PoD Port: {$coaPort}/UDP\n# Shared Secret: <YOUR_RADIUS_SECRET>",
        }
        : __('Configuration snippet unavailable: required live RADIUS endpoint settings are incomplete.');
@endphp

@section('content')
<div class="space-y-3" x-data="nasShowManager()">

    <!-- Toast Notification -->
    <div x-show="toast.show"
         x-cloak
         x-transition:enter="transition ease-out duration-200 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-lg shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200': toast.type === 'info'
         }">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-blue-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Compact Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-2.5 min-w-0">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('tenant.network.nas') }}"
                   class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition flex-shrink-0"
                   title="{{ __('Back to NAS Clients') }}">
                    <i class="fas fa-arrow-left text-xs"></i>
                </a>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate flex-1">
                    #{{ $nas->id }} – {{ $nas->shortname }}
                </h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border flex-shrink-0"
                      :class="isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isActive ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                    <span x-text="isActive ? i18n.active : i18n.disabled"></span>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 min-w-0">
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-100 text-slate-700 border border-slate-200 text-center sm:text-left truncate">
                    {{ $nas->nasname }}
                </span>
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-cyan-50 text-cyan-700 border border-cyan-200 text-center sm:text-left truncate">
                    {{ $nas->type }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            @if(auth()->user()->hasPermission('network.radius_diagnose'))
                <button type="button"
                        @click="triggerCoaTest()"
                        :disabled="isTestingCoa"
                        class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                    <i class="fas text-[11px]" :class="isTestingCoa ? 'fa-spinner fa-spin' : 'fa-bolt'"></i>
                    <span class="truncate">{{ __('Test CoA Socket') }}</span>
                </button>
            @endif

            @if($radiusAllowed && auth()->user()->hasPermission('network.configure'))
                <button type="button"
                        @click="toggleStatus()"
                        :disabled="isTogglingStatus"
                        class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] sm:text-xs font-semibold transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                    <i class="fas text-[11px]" :class="isActive ? 'fa-toggle-on text-emerald-600' : 'fa-toggle-off text-slate-400'"></i>
                    <span class="truncate" x-text="isActive ? i18n.disableNasClient : i18n.enableNasClient"></span>
                </button>

                <a href="{{ route('tenant.network.nas.edit', $nas->id) }}"
                   class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-pen-to-square text-[11px]"></i>
                    <span class="truncate">{{ __('Edit NAS Client') }}</span>
                </a>
            @endif

            @if(auth()->user()->hasPermission('network.delete'))
                <button type="button"
                        @click="confirmDelete()"
                        :disabled="isDeleting"
                        class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] sm:text-xs font-semibold transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer disabled:opacity-50">
                    <i class="fas fa-trash-can text-[11px]"></i>
                    <span class="truncate">{{ __('Delete NAS Client') }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. 6-Card Operational KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Active Sessions') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-emerald-600">{{ number_format($activeSessionsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Session Traffic') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-cyan-700">{{ $formatBytes($totalActiveTraffic) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-arrow-right-arrow-left"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Auth 24h (OK/Rej)') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate text-slate-800">
                    <span class="text-emerald-600">{{ $auth24hAccept }}</span> / <span class="text-rose-600">{{ $auth24hReject }}</span>
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Auth / CoA Port') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-purple-700 truncate">{{ $authPort ?: '—' }} / {{ $coaPort ?: '—' }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-purple-50 text-purple-600 border-purple-100 flex items-center justify-center">
                <i class="fas fa-bolt"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('RADIUS SQL Sync') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block truncate"
                      :class="isSynced ? 'text-emerald-600' : 'text-slate-500'"
                      x-text="isSynced ? i18n.synced : i18n.inactive"></span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-violet-50 text-violet-600 border-violet-100 flex items-center justify-center">
                <i class="fas fa-database"></i>
            </div>
        </div>

        <div class="px-2.5 py-2 rounded-lg bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Last Accounting') }}</span>
                <span class="text-[12px] font-bold font-mono leading-tight block text-slate-700 truncate">
                    {{ $lastAccountingAt ? $lastAccountingAt->diffForHumans() : '--' }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-100 text-slate-600 border-slate-200 flex items-center justify-center">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>

    <!-- Live Inline CoA Socket Diagnostic Result -->
    <div x-show="coaResult.checked"
         x-cloak
         class="rounded-lg border px-3.5 py-2.5 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2"
         :class="coaResult.success ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900' : 'bg-amber-50/80 border-amber-200 text-amber-900'">
        <div class="flex items-center gap-2 min-w-0">
            <i class="fas" :class="coaResult.success ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'"></i>
            <div class="min-w-0">
                <span class="font-bold">{{ __('CoA Socket Diagnostic') }} ({{ $nas->nasname }}:{{ $coaPort }}/UDP):</span>
                <span class="ml-1" x-text="coaResult.message"></span>
            </div>
        </div>
        <span class="text-[11px] font-mono text-slate-500 flex-shrink-0" x-text="coaResult.checkedAt"></span>
    </div>

    <!-- 3. Client Technical Details & Router Provisioning Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <!-- Left: FreeRADIUS Client & Tenant Policy Context -->
        <section class="lg:col-span-7 bg-white rounded-lg border border-slate-200/90 shadow-2xs p-4 space-y-3">
            <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-circle-info text-cyan-600"></i>
                    <span>{{ __('FreeRADIUS Client & Policy Overview') }}</span>
                </h2>
                <button type="button"
                        @click="copyText(@js($nas->nasname), i18n.nasIpAddress)"
                        class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-copy text-[10px] text-slate-500"></i>
                    <span>{{ __('Copy Host IP') }}</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 divide-y sm:divide-y-0 text-xs">
                <dl class="divide-y divide-slate-100">
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Shortname') }}</dt>
                        <dd class="font-bold text-slate-900">{{ $nas->shortname }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('NAS IP Address') }}</dt>
                        <dd class="font-mono font-bold text-slate-900">{{ $nas->nasname }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Platform Type') }}</dt>
                        <dd class="font-semibold text-slate-900 uppercase">{{ $nas->type }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Virtual Server') }}</dt>
                        <dd class="font-mono text-slate-800">{{ $nas->server ?: 'default' }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Shared Secret') }}</dt>
                        <dd class="font-mono text-slate-600">{{ !empty($nas->secret) ? __('Encrypted in Vault') : '--' }}</dd>
                    </div>
                </dl>

                <dl class="divide-y divide-slate-100">
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Dynamic Client Cache') }}</dt>
                        <dd class="font-mono font-semibold text-emerald-700">10s TTL (SQL)</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('RADIUS Subscribers') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900">
                            <span class="text-emerald-600">{{ number_format($radiusSubscribersActive) }} {{ __('Active') }}</span>
                            <span class="text-slate-400">/</span>
                            <span class="text-rose-600">{{ number_format($radiusSubscribersRejected) }} {{ __('Reject') }}</span>
                        </dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Package Groups') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ number_format($radiusPackageGroups) }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Linked Fleet Router') }}</dt>
                        <dd class="text-right">
                            @if($nas->router)
                                <a href="{{ route('tenant.network.mikrotik.show', $nas->router_id) }}"
                                   class="font-semibold text-indigo-600 hover:underline inline-flex items-center gap-1">
                                    <span>{{ $nas->router->name }}</span>
                                    <i class="fas fa-arrow-up-right-from-square text-[9px]"></i>
                                </a>
                            @else
                                <span class="text-slate-400">--</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Updated') }}</dt>
                        <dd class="font-mono text-slate-700">{{ $nas->updated_at ? $nas->updated_at->format('Y-m-d H:i') : '--' }}</dd>
                    </div>
                </dl>
            </div>

            @if($nas->router && $linkedRouterStats)
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-2 text-slate-600">
                        <i class="fas fa-router text-indigo-500"></i>
                        <span class="font-semibold text-slate-800">{{ $nas->router->name }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono uppercase text-[10px]">
                            {{ $nas->router->connection_type }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3 font-mono">
                        <span>{{ __('Customers') }}: <strong>{{ number_format($linkedRouterStats['total']) }}</strong></span>
                        <span class="text-emerald-700">{{ __('Active') }}: <strong>{{ number_format($linkedRouterStats['active']) }}</strong></span>
                        <span class="text-amber-700">{{ __('Expired') }}: <strong>{{ number_format($linkedRouterStats['expired']) }}</strong></span>
                        <span class="text-rose-700">{{ __('Suspended') }}: <strong>{{ number_format($linkedRouterStats['suspended']) }}</strong></span>
                    </div>
                </div>
            @endif

            @if($nas->description)
                <div class="p-2.5 rounded-lg bg-amber-50/60 border border-amber-200 text-xs text-amber-900">
                    <span class="font-bold">{{ __('Notes') }}:</span> {{ $nas->description }}
                </div>
            @endif
        </section>

        <!-- Right: Router Provisioning CLI & Export -->
        <section class="lg:col-span-5 bg-white rounded-lg border border-slate-200/90 shadow-2xs p-4 flex flex-col justify-between space-y-3">
            <div class="space-y-2.5">
                <div class="pb-2.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-terminal text-violet-600"></i>
                        <span>{{ __('Router Provisioning Config') }} ({{ strtoupper($nas->type) }})</span>
                    </h2>
                    <button type="button"
                            @click="copyText(@js($cliSnippet), i18n.cliSnippet)"
                            class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-copy text-[10px] text-slate-500"></i>
                        <span>{{ __('Copy CLI') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2 text-[11px]">
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 block">{{ __('RADIUS Server') }}</span>
                        <span class="font-mono font-bold text-slate-800 truncate block">{{ $radiusServerIp }}</span>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 block">{{ __('Auth / Acct') }}</span>
                        <span class="font-mono font-bold text-slate-800">{{ $authPort }} / 1813</span>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] text-slate-500 block">{{ __('CoA Incoming') }}</span>
                        <span class="font-mono font-bold text-purple-700">{{ $coaPort }}/UDP</span>
                    </div>
                </div>

                <pre class="p-3 rounded-lg bg-slate-900 text-slate-100 text-[11px] font-mono overflow-x-auto leading-relaxed whitespace-pre">{{ $cliSnippet }}</pre>
            </div>

            @if(auth()->user()->hasPermission('network.radius_export'))
                <a href="{{ route('tenant.network.nas.config') }}"
                   class="w-full h-[34px] px-3 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 transition">
                    <i class="fas fa-file-arrow-down text-violet-600 text-[11px]"></i>
                    <span>{{ __('Download FreeRADIUS clients.conf') }}</span>
                </a>
            @endif
        </section>
    </div>

    <!-- 4. Live Active RADIUS Sessions Table -->
    <section class="bg-white rounded-lg border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
            <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-satellite-dish text-emerald-600"></i>
                <span>{{ __('Active RADIUS Sessions') }}</span>
                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10px]">
                    {{ number_format($activeSessionsCount) }}
                </span>
            </h2>
            <span class="text-[11px] font-mono text-slate-500">
                ↑ {{ $formatBytes($activeUploadBytes) }} &nbsp;|&nbsp; ↓ {{ $formatBytes($activeDownloadBytes) }}
            </span>
        </div>

        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full">
                <thead>
                    <tr>
                        <th class="no-sort text-center w-12">#</th>
                        <th class="text-center">{{ __('Username') }}</th>
                        <th class="text-center">{{ __('Framed IP') }}</th>
                        <th class="text-center">{{ __('Caller MAC') }}</th>
                        <th class="text-center">{{ __('Session Uptime') }}</th>
                        <th class="text-center">{{ __('Traffic (Up / Down)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeSessions as $idx => $session)
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $idx + 1 }}</td>
                            <td class="text-left font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $session->username }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $session->framedipaddress ?: '--' }}</td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">{{ $session->callingstationid ?: '--' }}</td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $formatDuration($session->acctsessiontime) }}</td>
                            <td class="text-right font-mono text-slate-800 whitespace-nowrap">
                                {{ $formatBytes((int) $session->acctinputoctets) }} / {{ $formatBytes((int) $session->acctoutputoctets) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6 text-xs text-slate-500">
                                {{ __('No active RADIUS accounting sessions recorded on this NAS right now.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- 5. Recent Auth Logs & NAS Audit Trail -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <!-- Recent Authentication Logs -->
        <section class="lg:col-span-6 bg-white rounded-lg border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-user-check text-blue-600"></i>
                    <span>{{ __('Recent RADIUS Auth Logs') }}</span>
                </h2>
                <span class="text-[10.5px] font-mono text-slate-400">radpostauth</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table w-full">
                    <thead>
                        <tr>
                            <th class="text-center">{{ __('Username') }}</th>
                            <th class="no-sort text-center">{{ __('Reply') }}</th>
                            <th class="text-center">{{ __('Time') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAuthLogs as $authLog)
                            @php
                                $accepted = $authLog->reply === 'Access-Accept';
                            @endphp
                            <tr>
                                <td class="text-left font-mono font-semibold text-slate-800 whitespace-nowrap">{{ $authLog->username }}</td>
                                <td class="text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $accepted ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                        {{ $authLog->reply }}
                                    </span>
                                </td>
                                <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                    {{ \Illuminate\Support\Carbon::parse($authLog->authdate)->format('Y-m-d H:i:s') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-6 text-xs text-slate-500">
                                    {{ __('No recent RADIUS authentication logs recorded.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Recent NAS & CoA Audit Trail -->
        <section class="lg:col-span-6 bg-white rounded-lg border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-clock-rotate-left text-amber-600"></i>
                    <span>{{ __('NAS & CoA Audit Trail') }}</span>
                </h2>
                <span class="text-[10.5px] font-mono text-slate-400">network_audit_logs</span>
            </div>
            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table w-full">
                    <thead>
                        <tr>
                            <th class="text-center">{{ __('Action') }}</th>
                            <th class="no-sort text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Summary') }}</th>
                            <th class="text-center">{{ __('Time') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentNasAudits as $audit)
                            @php
                                $ok = in_array($audit->status, ['success', 'ok'], true);
                            @endphp
                            <tr>
                                <td class="text-left font-mono text-slate-800 whitespace-nowrap">{{ $audit->action }}</td>
                                <td class="text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $ok ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                        {{ $audit->status }}
                                    </span>
                                </td>
                                <td class="text-left text-slate-600 whitespace-nowrap max-w-[220px] truncate" title="{{ $audit->summary }}">{{ $audit->summary ?: '--' }}</td>
                                <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                    {{ $audit->created_at ? $audit->created_at->format('Y-m-d H:i') : '--' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-6 text-xs text-slate-500">
                                    {{ __('No audit events recorded for this NAS yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

</div>
@endsection

@push('scripts')
<script>
function nasShowManager() {
    return {
        isActive: {{ $nas->is_active ? 'true' : 'false' }},
        isSynced: {{ $isSyncedInRadiusSql ? 'true' : 'false' }},
        isTestingCoa: false,
        isTogglingStatus: false,
        isDeleting: false,
        toast: { show: false, message: '', type: 'success' },
        coaResult: { checked: false, success: false, message: '', checkedAt: '' },

        i18n: {
            active: @js(__('Active')),
            disabled: @js(__('Disabled')),
            synced: @js(__('Synced')),
            inactive: @js(__('Inactive')),
            nasIpAddress: @js(__('NAS IP Address')),
            cliSnippet: @js(__('CLI configuration')),
            disableNasClient: @js(__('Disable NAS Client')),
            enableNasClient: @js(__('Enable NAS Client')),
            sendingCoaToast: @js(__('Sending CoA / PoD packet test...')),
            coaCompletedTitle: @js(__('CoA Test Completed')),
            coaResponseTitle: @js(__('CoA Socket Response')),
            coaNoAckFallback: @js(__('No ACK received from NAS on port 3799')),
            coaNetworkError: @js(__('Network error testing CoA socket.')),
            disableConfirmTitle: @js(__('Disable NAS Client?')),
            disableConfirmText: @js(__('Disabling this NAS client removes it from the active FreeRADIUS clients list.')),
            disableConfirmBtn: @js(__('Yes, Disable')),
            statusUpdateFailed: @js(__('Failed to update NAS status.')),
            statusUpdateNetworkError: @js(__('Network error while updating NAS status.')),
            deleteTitle: @js(__('Delete NAS Gateway?')),
            deleteConfirmText: @js(__('Are you sure you want to delete NAS client') . ' ' . $nas->shortname . '?'),
            deleteConfirmBtn: @js(__('Yes, Delete Gateway')),
            deletingNas: @js(__('Deleting NAS Client...')),
            deleteFailed: @js(__('Failed to delete NAS client.')),
            rateLimitExceeded: @js(__('Rate limit exceeded. Please wait a moment before retrying.')),
            cancelBtn: @js(__('Cancel')),
            copiedSuffix: @js(__('copied to clipboard!')),
            copyFailed: @js(__('Failed to copy to clipboard.')),
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            setTimeout(() => { this.toast.show = false; }, 3500);
        },

        copyText(text, label) {
            if (!text) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast(`${label} ${this.i18n.copiedSuffix}`, 'success');
                }).catch(() => {
                    this.showToast(this.i18n.copyFailed, 'error');
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy')
                        ? this.showToast(`${label} ${this.i18n.copiedSuffix}`, 'success')
                        : this.showToast(this.i18n.copyFailed, 'error');
                } catch (e) {
                    this.showToast(this.i18n.copyFailed, 'error');
                } finally {
                    document.body.removeChild(ta);
                }
            }
        },

        async triggerCoaTest() {
            if (this.isTestingCoa) return;
            this.isTestingCoa = true;
            try {
                this.showToast(this.i18n.sendingCoaToast, 'info');
                const res = await fetch(@js(route('tenant.network.nas.test-coa', $nas->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    }
                });
                if (res.status === 429) {
                    this.showToast(this.i18n.rateLimitExceeded, 'error');
                    return;
                }
                const data = await res.json().catch(() => ({}));
                this.coaResult = {
                    checked: true,
                    success: !!(res.ok && data.success),
                    message: data.message || this.i18n.coaNoAckFallback,
                    checkedAt: new Date().toLocaleTimeString(),
                };
                if (res.ok && data.success) {
                    Swal.fire({ icon: 'success', title: this.i18n.coaCompletedTitle, text: data.message, timer: 2500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'warning', title: this.i18n.coaResponseTitle, text: data.message || this.i18n.coaNoAckFallback });
                }
            } catch (e) {
                this.showToast(this.i18n.coaNetworkError, 'error');
            } finally {
                this.isTestingCoa = false;
            }
        },

        toggleStatus() {
            if (this.isTogglingStatus) return;
            const desiredState = !this.isActive;
            if (!desiredState && typeof Swal !== 'undefined') {
                Swal.fire({
                    title: this.i18n.disableConfirmTitle,
                    text: this.i18n.disableConfirmText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d97706',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: this.i18n.disableConfirmBtn,
                    cancelButtonText: this.i18n.cancelBtn,
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) this.executeToggleStatus(desiredState);
                });
                return;
            }
            this.executeToggleStatus(desiredState);
        },

        async executeToggleStatus(desiredState) {
            this.isTogglingStatus = true;
            try {
                const res = await fetch(@js(route('tenant.network.nas.toggle-status', $nas->id)), {
                    method: 'PATCH',
                    body: JSON.stringify({ is_active: desiredState }),
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.isActive = !!data.is_active;
                    this.isSynced = this.isActive;
                    this.showToast(data.message, this.isActive ? 'success' : 'info');
                } else {
                    this.showToast(data.errors?.nas?.[0] || data.message || this.i18n.statusUpdateFailed, 'error');
                }
            } catch (e) {
                this.showToast(this.i18n.statusUpdateNetworkError, 'error');
            } finally {
                this.isTogglingStatus = false;
            }
        },

        confirmDelete() {
            if (this.isDeleting) return;
            Swal.fire({
                title: this.i18n.deleteTitle,
                text: this.i18n.deleteConfirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.deleteConfirmBtn,
                cancelButtonText: this.i18n.cancelBtn,
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) this.executeDelete();
            });
        },

        async executeDelete() {
            this.isDeleting = true;
            Swal.fire({ title: this.i18n.deletingNas, allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const res = await fetch(@js(route('tenant.network.nas.destroy', $nas->id)), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    Swal.fire({ icon: 'success', title: data.message, timer: 1400, showConfirmButton: false });
                    setTimeout(() => { window.location.href = @js(route('tenant.network.nas')); }, 600);
                } else {
                    const errMsg = data.errors?.nas?.[0] || data.message || this.i18n.deleteFailed;
                    Swal.fire({ icon: 'error', title: this.i18n.deleteFailed, text: errMsg, confirmButtonColor: '#e11d48' });
                }
            } catch (e) {
                this.showToast(this.i18n.deleteFailed, 'error');
            } finally {
                this.isDeleting = false;
            }
        }
    };
}
</script>
@endpush
