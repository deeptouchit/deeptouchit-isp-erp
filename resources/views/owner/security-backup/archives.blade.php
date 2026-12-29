@extends('owner.layouts.app')

@section('page-title', 'Backup Archives')

@push('styles')
<style>
    .backup-archives-table .saas-table thead th {
        padding: 6px 8px;
        font-size: 10px;
        white-space: nowrap;
    }
    .backup-archives-table .saas-table tbody td {
        padding: 3px 8px;
        font-size: 11px;
        line-height: 1.35;
        white-space: nowrap;
        vertical-align: middle;
    }
    @media (max-width: 639.98px) {
        .backup-archives-header {
            padding: 5px;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="backupArchivePage()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null" @keydown.escape.window="activeMenu = null; infoModal = false">
    {{-- Compact Header Card (Mobile Header Card Rule) --}}
    <div class="backup-archives-header bg-white border border-slate-200/90 rounded-lg shadow-2xs sm:px-3 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-box-archive text-[11px]"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 truncate whitespace-nowrap">Backup Archives</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.security.index') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md border border-slate-200 bg-slate-100 hover:bg-slate-200/70 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-shield-halved text-[10px]"></i><span>Security</span>
            </a>
            <a href="{{ route('owner.backup.index') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-sliders text-[10px]"></i><span>Settings</span>
            </a>
            <form action="{{ route('owner.security-backup.trigger') }}" method="POST" class="contents sm:block">
                @csrf
                <input type="hidden" name="backup_type" value="database">
                <button type="submit" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap w-full sm:w-auto">
                    <i class="fas fa-plus text-[10px]"></i><span>Backup Now</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Dynamic Uniform KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Archives" :value="number_format($backupCount)" icon="fa-box-archive" theme="blue" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Disk Used" :value="$totalSizeFormatted" icon="fa-hard-drive" theme="cyan" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="DB Snapshots" :value="number_format($dbBackupCount)" icon="fa-database" theme="purple" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Files & Config" :value="number_format($fileConfigCount)" icon="fa-folder-closed" theme="emerald" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Latest Backup" :value="$latestBackupAt" icon="fa-clock" theme="slate" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Offsite Sync" :value="$offsiteEnabled ? ($offsiteSyncedCount . ' Synced') : 'Local Only'" icon="fa-cloud-arrow-up" :theme="$offsiteFailedCount > 0 ? 'rose' : ($offsiteEnabled ? 'emerald' : 'amber')" value-class="!font-sans !text-xs !font-bold" />
    </div>

    {{-- Compact Filter Toolbar --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.security.archives') }}"
        reset-url="{{ route('owner.security.archives') }}"
        form-id="owner-backup-archives-filter"
        :show-more-button="false"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search backup name or filename..."
                    aria-label="Search backup name or filename"
                    class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-md text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500"
                >
            </div>
            <select
                name="type"
                aria-label="Filter by backup type"
                class="w-full md:w-40 h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500"
            >
                <option value="">All Types</option>
                <option value="database" @selected(request('type') === 'database')>Database (SQL)</option>
                <option value="storage" @selected(request('type') === 'storage')>Storage Files</option>
                <option value="env" @selected(request('type') === 'env')>Config (.env)</option>
                <option value="full" @selected(request('type') === 'full')>Full System</option>
                <option value="legacy" @selected(request('type') === 'legacy')>Legacy DB</option>
            </select>
            <select
                name="location"
                aria-label="Filter by storage location"
                class="w-full md:w-36 h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500"
            >
                <option value="">All Locations</option>
                <option value="local_only" @selected(request('location') === 'local_only')>Local Only</option>
                <option value="offsite_synced" @selected(request('location') === 'offsite_synced')>Local + Offsite</option>
                <option value="offsite_failed" @selected(request('location') === 'offsite_failed')>Offsite Failed</option>
            </select>
            <select
                name="per_page"
                aria-label="Records per page"
                class="w-full md:w-28 h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500"
            >
                @foreach([15, 20, 30, 50, 100] as $limit)
                    <option value="{{ $limit }}" @selected((int) request('per_page', 15) === $limit)>{{ $limit }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Standard Compact Table Card --}}
    <div class="backup-archives-table bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-database text-[10px]"></i>
            </span>
            <h2 class="text-xs font-semibold text-slate-800 truncate">Backup Archive Registry</h2>
            <span class="text-[10px] font-medium text-slate-500 hidden sm:inline">({{ $backupFiles->total() }} shown)</span>
            <button
                type="button"
                @click="bulkDelete()"
                :disabled="selectedArchives.length === 0"
                class="ml-auto h-[30px] px-2.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-semibold inline-flex items-center gap-1 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap"
            >
                <i class="fas fa-trash text-[9px]"></i>
                <span>Delete Selected</span>
                <span x-show="selectedArchives.length > 0" x-text="`(${selectedArchives.length})`" x-cloak></span>
            </button>
        </div>

        <x-owner.table-shell
            :has-rows="$backupFiles->isNotEmpty()"
            empty-title="No backup archives found"
            empty-message="No backup archive matches the current search or filter."
            empty-icon="fa-folder-open"
        >
            <x-slot:head>
                <tr>
                    <th class="text-center no-sort w-8">
                        <input
                            type="checkbox"
                            @change="toggleAll($event)"
                            :checked="pageArchiveIds.length > 0 && pageArchiveIds.every(id => selectedArchives.includes(id))"
                            aria-label="Select all visible archives"
                        >
                    </th>
                    <th class="text-center no-sort w-10">#</th>
                    <th class="text-center">Timestamp</th>
                    <th class="text-center">File Name</th>
                    <th class="text-center">Type</th>
                    <th class="text-center">Size</th>
                    <th class="text-center">Checksum</th>
                    <th class="text-center">Location</th>
                    <th class="text-center no-sort w-14">Action</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                @foreach($backupFiles as $backup)
                    @php
                        $archiveId = md5($backup['filename']);
                        $typeIcon = match($backup['type_key']) {
                            'storage' => 'fa-folder-open text-emerald-600',
                            'env' => 'fa-key text-amber-600',
                            'full' => 'fa-layer-group text-purple-600',
                            'legacy' => 'fa-clock-rotate-left text-slate-500',
                            default => 'fa-database text-blue-600',
                        };
                        $rowMeta = [
                            'filename' => $backup['filename'],
                            'display_name' => $backup['display_name'],
                            'type' => $backup['type'],
                            'format' => $backup['format_label'],
                            'size' => $backup['size'],
                            'created_at' => $backup['created_at'],
                            'sha256_full' => $backup['sha256_full'] ?: 'Not recorded in audit log',
                            'encrypted' => $backup['encrypted'] ? 'Yes (AES-256)' : 'No',
                            'is_sql' => $backup['is_sql'],
                            'location_key' => $backup['location_key'],
                            'location_label' => $backup['location_label'],
                            'offsite_disk' => $backup['offsite_disk'] !== '' ? strtoupper($backup['offsite_disk']) : 'Not configured',
                            'offsite_synced_at' => $backup['offsite_synced_at'],
                            'offsite_error' => $backup['offsite_error'],
                            'test_url' => route('owner.security-backup.test-restore', $backup['filename']),
                            'offsite_url' => route('owner.security-backup.upload-offsite', $backup['filename']),
                            'download_url' => route('owner.security-backup.download', $backup['filename']),
                            'delete_url' => route('owner.security-backup.delete', $backup['filename']),
                        ];
                        $locationTitle = match($backup['location_key']) {
                            'offsite_synced' => 'Synced to ' . strtoupper($backup['offsite_disk']) . ' at ' . $backup['offsite_synced_at'],
                            'offsite_failed' => 'Failed at ' . $backup['offsite_synced_at'] . ($backup['offsite_error'] ? ': ' . $backup['offsite_error'] : ''),
                            default => 'Stored on local server only',
                        };
                    @endphp
                    <tr>
                        <td class="text-center no-sort">
                            <input
                                type="checkbox"
                                value="{{ $backup['filename'] }}"
                                x-model="selectedArchives"
                                aria-label="Select {{ $backup['display_name'] }}"
                            >
                        </td>
                        <td class="text-center font-mono text-slate-500">{{ $backupFiles->firstItem() + $loop->index }}</td>
                        <td class="text-center font-mono text-slate-600">{{ $backup['created_at'] }}</td>
                        <td class="text-left" title="{{ $backup['filename'] }}">
                            <i class="fas {{ $typeIcon }} text-[10px] mr-1.5" aria-hidden="true"></i>
                            <span class="font-semibold text-slate-800">{{ $backup['display_name'] }}</span>
                            @if($backup['encrypted'])
                                <i class="fas fa-lock text-[9px] text-emerald-600 ml-1" title="AES-256 Encrypted" aria-hidden="true"></i>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] border text-[10px] font-semibold {{ $backup['badge_class'] }}">
                                {{ $backup['type'] }}
                            </span>
                        </td>
                        <td class="text-right font-mono font-semibold text-slate-700">{{ $backup['size'] }}</td>
                        <td class="text-center font-mono text-[10px] text-slate-500" title="{{ $backup['sha256_full'] ?: 'No checksum recorded' }}">{{ $backup['sha256'] }}</td>
                        <td class="text-center" title="{{ $locationTitle }}">
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-[4px] border text-[10px] font-semibold {{ $backup['location_badge'] }}">
                                <i class="fas {{ $backup['location_icon'] }} text-[9px]" aria-hidden="true"></i>
                                <span>{{ $backup['location_label'] }}</span>
                            </span>
                        </td>
                        <td class="text-center">
                            <button
                                type="button"
                                @click="toggleMenu('{{ $archiveId }}', $event, {{ \Illuminate\Support\Js::from($rowMeta) }})"
                                :aria-expanded="activeMenu === '{{ $archiveId }}'"
                                class="inline-flex w-7 h-7 items-center justify-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Archive actions"
                            >
                                <i class="fas fa-ellipsis-v text-[10px]"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
            <x-slot:pagination>
                @if($backupFiles->hasPages())
                    {{ $backupFiles->links() }}
                @endif
            </x-slot:pagination>
        </x-owner.table-shell>
    </div>

    {{-- Single Global Floating 3-Dot Action Drawer --}}
    <div
        x-show="activeMenu"
        x-cloak
        :style="menuPos"
        @click.outside="activeMenu = null"
        class="fixed z-50 w-44 rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-xl"
    >
        <button
            type="button"
            @click="openInfo()"
            class="w-full px-2.5 py-1.5 text-left rounded-md text-slate-700 hover:bg-slate-50 flex items-center gap-2"
        >
            <i class="fas fa-circle-info w-3.5 text-center text-slate-500"></i>
            <span>File Info</span>
        </button>
        <form :action="menuData.test_url" method="POST">
            @csrf
            <button type="submit" class="w-full px-2.5 py-1.5 text-left rounded-md text-emerald-700 hover:bg-emerald-50 flex items-center gap-2">
                <i class="fas w-3.5 text-center" :class="menuData.is_sql ? 'fa-vial-circle-check' : 'fa-fingerprint'"></i>
                <span x-text="menuData.is_sql ? 'Test Restore' : 'Verify Integrity'"></span>
            </button>
        </form>
        @if($offsiteEnabled)
        <form :action="menuData.offsite_url" method="POST">
            @csrf
            <button type="submit" class="w-full px-2.5 py-1.5 text-left rounded-md text-cyan-700 hover:bg-cyan-50 flex items-center gap-2">
                <i class="fas fa-cloud-arrow-up w-3.5 text-center"></i>
                <span x-text="menuData.location_key === 'offsite_synced' ? 'Re-sync Offsite' : 'Sync to Offsite'"></span>
            </button>
        </form>
        @endif
        <a
            :href="menuData.download_url"
            class="w-full px-2.5 py-1.5 text-left rounded-md text-blue-700 hover:bg-blue-50 flex items-center gap-2"
        >
            <i class="fas fa-download w-3.5 text-center"></i>
            <span>Download</span>
        </a>
        <div class="my-1 border-t border-slate-100"></div>
        <form :action="menuData.delete_url" method="POST" @submit.prevent="confirmDelete($event)">
            @csrf
            <button type="submit" class="w-full px-2.5 py-1.5 text-left rounded-md text-rose-700 hover:bg-rose-50 flex items-center gap-2">
                <i class="fas fa-trash w-3.5 text-center"></i>
                <span>Delete</span>
            </button>
        </form>
    </div>

    {{-- Light Clean File Info Modal --}}
    <div
        x-show="infoModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[1px]"
        @click.self="infoModal = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="archive-info-title"
    >
        <div class="w-full max-w-lg rounded-xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-circle-info text-xs"></i>
                    </span>
                    <h3 id="archive-info-title" class="text-sm font-semibold text-slate-800 truncate" x-text="infoData.display_name || 'Archive Details'"></h3>
                </div>
                <button type="button" @click="infoModal = false" class="w-7 h-7 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 inline-flex items-center justify-center" aria-label="Close">
                    <i class="fas fa-xmark text-sm"></i>
                </button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <div class="text-[10px] uppercase font-semibold text-slate-400">Type</div>
                        <div class="mt-0.5 font-semibold text-slate-800" x-text="infoData.type"></div>
                    </div>
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <div class="text-[10px] uppercase font-semibold text-slate-400">Format</div>
                        <div class="mt-0.5 font-semibold text-slate-800" x-text="infoData.format"></div>
                    </div>
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <div class="text-[10px] uppercase font-semibold text-slate-400">Size</div>
                        <div class="mt-0.5 font-mono font-semibold text-slate-800" x-text="infoData.size"></div>
                    </div>
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <div class="text-[10px] uppercase font-semibold text-slate-400">Encryption</div>
                        <div class="mt-0.5 font-semibold text-slate-800" x-text="infoData.encrypted"></div>
                    </div>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] uppercase font-semibold text-slate-400">Disk Filename</span>
                        <button type="button" @click="copyText(infoData.filename, 'filename')" class="text-[10px] font-semibold text-cyan-700 hover:underline">
                            <span x-text="copiedKey === 'filename' ? 'Copied!' : 'Copy'"></span>
                        </button>
                    </div>
                    <div class="mt-1 font-mono text-[11px] text-slate-700 break-all" x-text="infoData.filename"></div>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] uppercase font-semibold text-slate-400">SHA-256 Checksum</span>
                        <button type="button" x-show="infoData.sha256_full && infoData.sha256_full.length === 64" @click="copyText(infoData.sha256_full, 'sha')" class="text-[10px] font-semibold text-cyan-700 hover:underline">
                            <span x-text="copiedKey === 'sha' ? 'Copied!' : 'Copy'"></span>
                        </button>
                    </div>
                    <div class="mt-1 font-mono text-[11px] text-slate-700 break-all" x-text="infoData.sha256_full"></div>
                </div>
                <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80 space-y-1.5">
                    <div class="text-[10px] uppercase font-semibold text-slate-400">Storage Locations</div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-600"><i class="fas fa-server w-4 text-slate-400"></i>Local Server</span>
                        <span class="font-semibold text-emerald-700">Saved (<span class="font-mono font-normal text-slate-600" x-text="infoData.created_at"></span>)</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-600"><i class="fas fa-cloud-arrow-up w-4 text-slate-400"></i>Offsite Server</span>
                        <span class="font-semibold"
                              :class="infoData.location_key === 'offsite_synced' ? 'text-emerald-700' : (infoData.location_key === 'offsite_failed' ? 'text-rose-600' : 'text-slate-500')"
                              x-text="infoData.location_key === 'offsite_synced' ? ('Synced · ' + infoData.offsite_disk + ' (' + infoData.offsite_synced_at + ')') : (infoData.location_key === 'offsite_failed' ? ('Failed · ' + infoData.offsite_synced_at) : 'Not synced yet')"></span>
                    </div>
                    <div x-show="infoData.offsite_error" class="text-[11px] text-rose-600 bg-rose-50 border border-rose-200 rounded px-2 py-1 break-words" x-text="infoData.offsite_error"></div>
                </div>
                <div class="text-[11px] text-slate-500">
                    Created: <span class="font-mono text-slate-700" x-text="infoData.created_at"></span>
                </div>
            </div>
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/70 flex items-center justify-end gap-2">
                <a :href="infoData.download_url" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                    <i class="fas fa-download text-[10px]"></i><span>Download</span>
                </a>
                <button type="button" @click="infoModal = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function backupArchivePage() {
    return {
        activeMenu: null,
        menuPos: {},
        menuData: {},
        infoModal: false,
        infoData: {},
        copiedKey: null,
        selectedArchives: [],
        pageArchiveIds: @js($backupFiles->getCollection()->pluck('filename')->values()),
        toggleAll(event) {
            this.selectedArchives = event.target.checked
                ? [...new Set([...this.selectedArchives, ...this.pageArchiveIds])]
                : this.selectedArchives.filter(id => !this.pageArchiveIds.includes(id));
        },
        openInfo() {
            this.infoData = { ...this.menuData };
            this.copiedKey = null;
            this.activeMenu = null;
            this.infoModal = true;
        },
        async copyText(value, key) {
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
                this.copiedKey = key;
                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1800);
            } catch (_) {}
        },
        async bulkDelete() {
            if (!this.selectedArchives.length || typeof Swal === 'undefined') return;
            const result = await Swal.fire({
                icon: 'warning',
                title: 'Delete selected archives?',
                text: `${this.selectedArchives.length} archive(s) will be permanently deleted.`,
                showCancelButton: true,
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#e11d48',
                reverseButtons: true
            });
            if (!result.isConfirmed) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @js(route('owner.security-backup.delete-bulk'));
            form.innerHTML = `<input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]')?.content || ''}">`;
            this.selectedArchives.forEach(filename => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'filenames[]';
                input.value = filename;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
        },
        async confirmDelete(event) {
            if (typeof Swal === 'undefined') { event.target.submit(); return; }
            const result = await Swal.fire({
                icon: 'warning',
                title: 'Delete this archive?',
                text: 'This backup file will be permanently removed from disk.',
                showCancelButton: true,
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#e11d48',
                reverseButtons: true
            });
            if (result.isConfirmed) event.target.submit();
        },
        toggleMenu(id, event, data) {
            if (this.activeMenu === id) { this.activeMenu = null; return; }
            const rect = event.currentTarget.getBoundingClientRect();
            const height = 165;
            const top = rect.bottom + height > window.innerHeight ? 'auto' : `${Math.round(rect.bottom) + 2}px`;
            this.activeMenu = id;
            this.menuData = data;
            this.menuPos = {
                top,
                bottom: top === 'auto' ? `${Math.max(10, window.innerHeight - rect.top + 2)}px` : 'auto',
                right: `${Math.max(10, window.innerWidth - rect.right)}px`,
                left: 'auto'
            };
        }
    };
}
</script>
@endpush
