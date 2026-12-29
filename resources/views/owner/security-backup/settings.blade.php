@extends('owner.layouts.app')

@section('page-title', 'Backup Settings')

@section('content')
<div class="space-y-2.5">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                <i class="fas fa-database text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Backup Settings') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.security.archives') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-folder-open text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Archives') }}</span>
            </a>
            <form action="{{ route('owner.security-backup.trigger') }}" method="POST" class="contents sm:block">
                @csrf
                <input type="hidden" name="backup_type" value="database">
                <button type="submit"
                        class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                    <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                    <span>{{ __('Create Snapshot') }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Global KPI Cards (6 Dynamic Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Schedule" :value="ucfirst(str_replace('_', ' ', $settings['backup_frequency'] ?? 'daily'))" icon="fa-calendar-check" theme="blue" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Last Backup" :value="$lastBackupSize ?: 'None'" icon="fa-clock-rotate-left" :theme="$lastBackupAt ? 'emerald' : 'amber'" />
        <x-owner.kpi-card title="Local Archives" :value="$archiveCount . ' (' . $totalArchiveSize . ')'" icon="fa-hard-drive" theme="slate" />
        <x-owner.kpi-card title="Disk Free" :value="$diskFreeLabel . ($diskUsedPct !== null ? ' (' . $diskUsedPct . '%)' : '')" icon="fa-server" :theme="($diskUsedPct ?? 0) >= 85 ? 'rose' : 'cyan'" />
        <x-owner.kpi-card title="Encryption" :value="($settings['backup_encryption_aes'] ?? '1') === '1' ? 'AES-256 + GZ' : 'GZIP Only'" icon="fa-lock" theme="purple" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Offsite" :value="$offsiteEnabled ? strtoupper($settings['backup_storage_disk'] ?? 'local') : 'Disabled'" icon="fa-cloud" :theme="$offsiteEnabled ? 'emerald' : 'amber'" value-class="!font-sans !text-[11px] !font-semibold" />
    </div>

    <form action="{{ route('owner.backup.update') }}" method="POST" novalidate class="space-y-2.5">
        @csrf

        {{-- Primary Server Backup Policy --}}
        <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-server text-cyan-600 text-[11px]" aria-hidden="true"></i>
                    {{ __('Primary Server Backup Policy (mysqldump + gzip)') }}
                </span>
                @if($lastBackupAt)
                    <span class="text-[10px] font-mono text-slate-500">Last: {{ $lastBackupAt }}</span>
                @endif
            </div>
            <div class="p-3.5 space-y-3 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label for="backup_frequency" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Backup Frequency') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="backup_frequency" name="backup_frequency" aria-required="true"
                                class="w-full h-[34px] px-2.5 rounded-md border @error('backup_frequency') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                            <option value="daily" @selected(old('backup_frequency', $settings['backup_frequency'] ?? 'daily') === 'daily')>Daily</option>
                            <option value="twice_daily" @selected(old('backup_frequency', $settings['backup_frequency'] ?? '') === 'twice_daily')>Twice Daily</option>
                            <option value="weekly" @selected(old('backup_frequency', $settings['backup_frequency'] ?? '') === 'weekly')>Weekly</option>
                            <option value="disabled" @selected(old('backup_frequency', $settings['backup_frequency'] ?? '') === 'disabled')>Disabled</option>
                        </select>
                        @error('backup_frequency')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="backup_storage_disk" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Offsite Storage Disk') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="backup_storage_disk" name="backup_storage_disk" aria-required="true"
                                class="w-full h-[34px] px-2.5 rounded-md border @error('backup_storage_disk') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                            <option value="local" @selected(old('backup_storage_disk', $settings['backup_storage_disk'] ?? 'local') === 'local')>Local Server Only</option>
                            <option value="s3" @selected(old('backup_storage_disk', $settings['backup_storage_disk'] ?? '') === 's3')>Amazon S3</option>
                            <option value="r2" @selected(old('backup_storage_disk', $settings['backup_storage_disk'] ?? '') === 'r2')>Cloudflare R2</option>
                            <option value="wasabi" @selected(old('backup_storage_disk', $settings['backup_storage_disk'] ?? '') === 'wasabi')>Wasabi</option>
                            <option value="digitalocean" @selected(old('backup_storage_disk', $settings['backup_storage_disk'] ?? '') === 'digitalocean')>DigitalOcean Spaces</option>
                        </select>
                        @error('backup_storage_disk')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="backup_retention_days" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Retention Days') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="backup_retention_days" type="number" name="backup_retention_days"
                               value="{{ old('backup_retention_days', $settings['backup_retention_days'] ?? 30) }}"
                               min="1" max="3650" aria-required="true"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_retention_days') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_retention_days')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 pt-2 border-t border-slate-100">
                    <label class="flex items-start gap-2 p-2.5 rounded-md border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="checkbox" name="backup_encryption_aes" value="1"
                               @checked(old('backup_encryption_aes', $settings['backup_encryption_aes'] ?? '1') == '1')
                               class="mt-0.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span class="text-[11px] text-slate-700 font-medium">
                            {{ __('Enforce AES-256 Encryption') }}
                            <span class="block text-[10px] text-slate-400 font-normal">Requires APP_KEY to restore</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2 p-2.5 rounded-md border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="checkbox" name="backup_include_heavy_logs" value="1"
                               @checked(old('backup_include_heavy_logs', $includeHeavyLogs ? '1' : '0') == '1')
                               class="mt-0.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span class="text-[11px] text-slate-700 font-medium">
                            {{ __('Include Heavy Log Data') }}
                            <span class="block text-[10px] text-slate-400 font-normal">radpostauth &amp; traffic samples (schema always kept)</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2 p-2.5 rounded-md border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="checkbox" name="offsite_backup_enabled" value="1"
                               @checked(old('offsite_backup_enabled', $offsiteEnabled ? '1' : '0') == '1')
                               class="mt-0.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span class="text-[11px] text-slate-700 font-medium">
                            {{ __('Enable Offsite Sync') }}
                            <span class="block text-[10px] text-slate-400 font-normal">Upload after local snapshot succeeds</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Offsite Storage Connection (Second Server / S3-compatible) --}}
        <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-cloud-arrow-up text-indigo-600 text-[11px]" aria-hidden="true"></i>
                    {{ __('Offsite Storage Connection (S3 / R2 / Wasabi / DO Spaces)') }}
                </span>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-sm border {{ $offsiteEnabled ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-amber-700 bg-amber-50 border-amber-200' }}">
                    {{ $offsiteEnabled ? 'Sync Enabled' : 'Pending 2nd Server' }}
                </span>
            </div>
            <div class="p-3.5 space-y-3 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label for="backup_s3_bucket" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Bucket Name') }}</label>
                        <input id="backup_s3_bucket" name="backup_s3_bucket" value="{{ old('backup_s3_bucket', $settings['backup_s3_bucket'] ?? '') }}"
                               placeholder="isp-backups"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_bucket') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_s3_bucket')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="backup_s3_region" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Region') }}</label>
                        <input id="backup_s3_region" name="backup_s3_region" value="{{ old('backup_s3_region', $settings['backup_s3_region'] ?? '') }}"
                               placeholder="ap-southeast-1"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_region') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_s3_region')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="backup_s3_endpoint" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Custom Endpoint URL') }}</label>
                        <input id="backup_s3_endpoint" type="url" name="backup_s3_endpoint" value="{{ old('backup_s3_endpoint', $settings['backup_s3_endpoint'] ?? '') }}"
                               placeholder="https://s3.wasabisys.com"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_endpoint') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_s3_endpoint')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label for="backup_s3_key" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Access Key ID') }}</label>
                        <input id="backup_s3_key" type="text" name="backup_s3_key" value="{{ old('backup_s3_key', $settings['backup_s3_key'] ?? '') }}"
                               autocomplete="off" placeholder="Access key"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_key') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_s3_key')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="backup_s3_secret" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Secret Access Key') }}
                            @if($hasS3Secret)
                                <span class="text-[10px] text-emerald-600 font-normal ml-1">(saved)</span>
                            @endif
                        </label>
                        <input id="backup_s3_secret" type="password" name="backup_s3_secret" value=""
                               autocomplete="new-password" placeholder="Leave blank to keep saved"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_secret') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs font-mono focus:ring-1 focus:ring-cyan-500">
                        @error('backup_s3_secret')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Unified Save Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white px-3.5 py-2.5 rounded-md border border-slate-200/90 shadow-xs">
            <span class="text-[11px] text-slate-500">
                <i class="fas fa-circle-info text-cyan-600 mr-1" aria-hidden="true"></i>
                {{ __('Keep a copy of your APP_KEY in a separate safe place to decrypt .enc backups.') }}
            </span>
            <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fas fa-save text-[11px]" aria-hidden="true"></i>
                <span>{{ __('Save Backup Settings') }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
