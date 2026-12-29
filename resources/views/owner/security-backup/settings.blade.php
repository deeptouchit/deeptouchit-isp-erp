@extends('owner.layouts.app')

@section('page-title', 'Backup Settings')

@section('content')
@php
    $diskLabel = match($settings['backup_storage_disk'] ?? 'local') {
        's3' => 'Amazon S3',
        'r2' => 'Cloudflare R2',
        'wasabi' => 'Wasabi',
        'digitalocean' => 'DigitalOcean',
        default => 'Local Only',
    };
    $isEncrypted = ($settings['backup_encryption_aes'] ?? '1') === '1';
    $regionOptions = [
        ['value' => 'auto', 'label' => 'Auto (Cloudflare R2)'],
        ['value' => 'ap-southeast-1', 'label' => 'Singapore (ap-southeast-1)'],
        ['value' => 'ap-south-1', 'label' => 'Mumbai, India (ap-south-1)'],
        ['value' => 'ap-south-2', 'label' => 'Hyderabad, India (ap-south-2)'],
        ['value' => 'ap-southeast-2', 'label' => 'Sydney (ap-southeast-2)'],
        ['value' => 'ap-northeast-1', 'label' => 'Tokyo (ap-northeast-1)'],
        ['value' => 'ap-northeast-2', 'label' => 'Seoul (ap-northeast-2)'],
        ['value' => 'ap-east-1', 'label' => 'Hong Kong (ap-east-1)'],
        ['value' => 'me-south-1', 'label' => 'Bahrain (me-south-1)'],
        ['value' => 'me-central-1', 'label' => 'UAE (me-central-1)'],
        ['value' => 'eu-central-1', 'label' => 'Frankfurt (eu-central-1)'],
        ['value' => 'eu-west-1', 'label' => 'Ireland (eu-west-1)'],
        ['value' => 'eu-west-2', 'label' => 'London (eu-west-2)'],
        ['value' => 'eu-west-3', 'label' => 'Paris (eu-west-3)'],
        ['value' => 'us-east-1', 'label' => 'US East - N. Virginia (us-east-1)'],
        ['value' => 'us-east-2', 'label' => 'US East - Ohio (us-east-2)'],
        ['value' => 'us-west-1', 'label' => 'US West - N. California (us-west-1)'],
        ['value' => 'us-west-2', 'label' => 'US West - Oregon (us-west-2)'],
        ['value' => 'sgp1', 'label' => 'DO Singapore (sgp1)'],
        ['value' => 'blr1', 'label' => 'DO Bangalore (blr1)'],
        ['value' => 'nyc3', 'label' => 'DO New York (nyc3)'],
        ['value' => 'ams3', 'label' => 'DO Amsterdam (ams3)'],
        ['value' => 'fra1', 'label' => 'DO Frankfurt (fra1)'],
        ['value' => 'lon1', 'label' => 'DO London (lon1)'],
        ['value' => 'sfo3', 'label' => 'DO San Francisco (sfo3)'],
    ];
    $savedRegion = old('backup_s3_region', $settings['backup_s3_region'] ?? '');
    if ($savedRegion !== '' && !collect($regionOptions)->contains('value', $savedRegion)) {
        array_unshift($regionOptions, ['value' => $savedRegion, 'label' => $savedRegion]);
    }
@endphp
<div x-data="backupSettingsPage()" class="space-y-2.5">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-database text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Backup Settings') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.security.archives') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-folder-open text-[10px]" aria-hidden="true"></i>
                <span>{{ __('View Backups') }}</span>
            </a>
            <form action="{{ route('owner.security-backup.trigger') }}" method="POST" class="contents sm:block">
                @csrf
                <input type="hidden" name="backup_type" value="database">
                <button type="submit"
                        class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                    <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                    <span>{{ __('Backup Now') }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Uniform Global KPI Cards (same font, size, alignment — AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Schedule" :value="ucfirst(str_replace('_', ' ', $settings['backup_frequency'] ?? 'daily'))" icon="fa-calendar-check" theme="blue" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Last Backup" :value="$lastBackupSize ?: 'None'" icon="fa-clock-rotate-left" :theme="$lastBackupAt ? 'emerald' : 'amber'" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Saved Files" :value="$archiveCount . ' (' . $totalArchiveSize . ')'" icon="fa-hard-drive" theme="slate" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Free Space" :value="$diskFreeLabel" icon="fa-server" :theme="($diskUsedPct ?? 0) >= 85 ? 'rose' : 'cyan'" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Protection" :value="$isEncrypted ? 'Locked' : 'Normal'" icon="fa-lock" theme="purple" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Extra Copy" :value="$offsiteEnabled ? $diskLabel : 'Off'" icon="fa-cloud" :theme="$offsiteEnabled ? 'emerald' : 'amber'" value-class="!font-sans !text-xs !font-bold" />
    </div>

    <form action="{{ route('owner.backup.update') }}" method="POST" novalidate class="space-y-2.5">
        @csrf

        {{-- Card 1: Basic Backup Options --}}
        <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 flex items-center justify-between gap-2 bg-slate-50/70 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-sliders text-cyan-600 text-[11px]" aria-hidden="true"></i>
                    {{ __('Backup Options') }}
                </span>
                @if($lastBackupAt)
                    <span class="text-[11px] text-slate-500 whitespace-nowrap">{{ __('Last backup:') }} {{ $lastBackupAt }}</span>
                @endif
            </div>
            <div class="p-3.5 space-y-3">
                {{-- Current Schedule Info (from Automation) --}}
                <div class="p-3 rounded-md border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-slate-500">{{ __('Auto Backup Time') }}</p>
                        <p class="text-xs font-bold text-slate-800 mt-0.5">
                            {{ ucfirst(str_replace('_', ' ', $settings['backup_frequency'] ?? 'daily')) }}
                            {{ __('at') }} {{ $settings['automation_backup_time'] ?? '03:00' }}
                            &bull; {{ __('Keep for') }} {{ $settings['backup_retention_days'] ?? 30 }} {{ __('days') }}
                        </p>
                    </div>
                    <a href="{{ route('owner.automation.index') }}"
                       class="h-[32px] px-3 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                        <i class="fas fa-clock text-[10px] text-cyan-600" aria-hidden="true"></i>
                        <span>{{ __('Change Time') }}</span>
                    </a>
                </div>

                {{-- What to Back Up --}}
                <div class="space-y-1.5">
                    <p class="text-[11px] font-semibold text-slate-700">{{ __('What to Back Up') }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <label class="flex items-start gap-2.5 p-3 rounded-md border border-emerald-200 bg-emerald-50/50">
                            <input type="checkbox" checked disabled class="mt-0.5 h-3.5 w-3.5 rounded-sm border-emerald-300 text-emerald-600">
                            <span>
                                <span class="block text-xs font-semibold text-slate-800">{{ __('Database') }}</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Always included') }}</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-md border border-slate-200 hover:border-cyan-300 bg-white transition cursor-pointer">
                            <input type="checkbox" name="backup_include_storage" value="1"
                                   @checked(old('backup_include_storage', $includeStorage ? '1' : '0') == '1')
                                   class="mt-0.5 h-3.5 w-3.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span>
                                <span class="block text-xs font-semibold text-slate-800">{{ __('Uploaded Files') }}</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Logos, photos & documents') }}</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-md border border-slate-200 hover:border-cyan-300 bg-white transition cursor-pointer">
                            <input type="checkbox" name="backup_include_env" value="1"
                                   @checked(old('backup_include_env', $includeEnv ? '1' : '0') == '1')
                                   class="mt-0.5 h-3.5 w-3.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span>
                                <span class="block text-xs font-semibold text-slate-800">{{ __('Server Config (.env)') }}</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Saved locked only') }}</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-md border border-slate-200 hover:border-cyan-300 bg-white transition cursor-pointer">
                            <input type="checkbox" name="backup_include_heavy_logs" value="1"
                                   @checked(old('backup_include_heavy_logs', $includeHeavyLogs ? '1' : '0') == '1')
                                   class="mt-0.5 h-3.5 w-3.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span>
                                <span class="block text-xs font-semibold text-slate-800">{{ __('Big History Logs') }}</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Makes file much larger') }}</span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Safety & Copy Options --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                    <label class="flex items-start gap-2.5 p-3 rounded-md border border-slate-200 hover:border-cyan-300 bg-white transition cursor-pointer">
                        <input type="checkbox" name="backup_encryption_aes" value="1"
                               @checked(old('backup_encryption_aes', $isEncrypted ? '1' : '0') == '1')
                               class="mt-0.5 h-3.5 w-3.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span>
                            <span class="block text-xs font-semibold text-slate-800">{{ __('Lock backup files') }}</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Keeps data encrypted and safe') }}</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-md border border-slate-200 hover:border-cyan-300 bg-white transition cursor-pointer">
                        <input type="checkbox" name="offsite_backup_enabled" value="1"
                               @checked(old('offsite_backup_enabled', $offsiteEnabled ? '1' : '0') == '1')
                               class="mt-0.5 h-3.5 w-3.5 rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span>
                            <span class="block text-xs font-semibold text-slate-800">{{ __('Save copy on 2nd server') }}</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">{{ __('Auto-upload after each backup') }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Card 2: Second Server / Cloud Storage --}}
        <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-visible">
            <div class="px-3.5 py-2 flex items-center justify-between gap-2 bg-slate-50/70 border-b border-slate-200 rounded-t-md">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-cloud-arrow-up text-cyan-600 text-[11px]" aria-hidden="true"></i>
                    {{ __('Second Server / Cloud Storage') }}
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm border text-[10px] font-semibold {{ $offsiteEnabled ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-amber-700 bg-amber-50 border-amber-200' }}">
                    {{ $offsiteEnabled ? __('Active') : __('Not turned on') }}
                </span>
            </div>
            <div class="p-3.5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label for="backup_storage_disk" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Storage Service') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="backup_storage_disk" name="backup_storage_disk" x-model="storageDisk" aria-required="true"
                                class="w-full h-[34px] px-2.5 rounded-md border @error('backup_storage_disk') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                            <option value="local">{{ __('This Server Only') }}</option>
                            <option value="s3">Amazon S3</option>
                            <option value="r2">Cloudflare R2</option>
                            <option value="wasabi">Wasabi</option>
                            <option value="digitalocean">DigitalOcean Spaces</option>
                        </select>
                        @error('backup_storage_disk')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="storageDisk !== 'local'" x-cloak>
                        <label for="backup_s3_bucket" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Bucket / Folder Name') }}</label>
                        <input id="backup_s3_bucket" name="backup_s3_bucket" value="{{ old('backup_s3_bucket', $settings['backup_s3_bucket'] ?? '') }}"
                               placeholder="isp-backups"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_bucket') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                        @error('backup_s3_bucket')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Searchable Select2-style Region Dropdown --}}
                    <div x-show="storageDisk !== 'local'" x-cloak class="relative" @click.outside="regionOpen = false" @keydown.escape.window="regionOpen = false">
                        <label for="backup_s3_region_btn" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Region') }}</label>
                        <input type="hidden" name="backup_s3_region" :value="regionValue">
                        <button type="button"
                                id="backup_s3_region_btn"
                                @click="toggleRegion()"
                                :aria-expanded="regionOpen.toString()"
                                class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_region') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 flex items-center justify-between gap-2 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 cursor-pointer">
                            <span class="truncate" :class="regionValue ? 'text-slate-800' : 'text-slate-400'" x-text="regionLabel()"></span>
                            <i class="fas fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform" :class="regionOpen ? 'rotate-180' : ''" aria-hidden="true"></i>
                        </button>
                        <div x-show="regionOpen"
                             x-cloak
                             class="absolute left-0 right-0 mt-1 z-50 bg-white rounded-md border border-slate-300 shadow-lg overflow-hidden">
                            <div class="p-1.5 border-b border-slate-100 bg-slate-50">
                                <input type="search"
                                       x-ref="regionSearch"
                                       x-model="regionQuery"
                                       placeholder="{{ __('Search region...') }}"
                                       class="w-full h-[30px] px-2 rounded-sm border border-slate-300 bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                            </div>
                            <ul class="max-h-52 overflow-y-auto py-1 text-xs">
                                <template x-for="opt in filteredRegions()" :key="opt.value">
                                    <li>
                                        <button type="button"
                                                @click="selectRegion(opt.value)"
                                                class="w-full px-2.5 py-1.5 text-left flex items-center justify-between gap-2 hover:bg-cyan-50 hover:text-cyan-700 cursor-pointer"
                                                :class="regionValue === opt.value ? 'bg-cyan-50/70 text-cyan-700 font-semibold' : 'text-slate-700'">
                                            <span class="truncate" x-text="opt.label"></span>
                                            <i x-show="regionValue === opt.value" class="fas fa-check text-[10px] text-cyan-600 shrink-0" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                </template>
                                <li x-show="filteredRegions().length === 0" class="px-2.5 py-2 text-[11px] text-slate-400 text-center">
                                    {{ __('No matching region found') }}
                                </li>
                            </ul>
                        </div>
                        @error('backup_s3_region')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="storageDisk !== 'local'" x-cloak>
                        <label for="backup_s3_endpoint" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Server URL (Optional)') }}</label>
                        <input id="backup_s3_endpoint" type="url" name="backup_s3_endpoint" value="{{ old('backup_s3_endpoint', $settings['backup_s3_endpoint'] ?? '') }}"
                               placeholder="https://..."
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_endpoint') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                        @error('backup_s3_endpoint')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="storageDisk !== 'local'" x-cloak>
                        <label for="backup_s3_key" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Access Key') }}</label>
                        <input id="backup_s3_key" type="text" name="backup_s3_key" value="{{ old('backup_s3_key', $settings['backup_s3_key'] ?? '') }}"
                               autocomplete="off" placeholder="Enter access key"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_key') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                        @error('backup_s3_key')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="storageDisk !== 'local'" x-cloak>
                        <label for="backup_s3_secret" class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Secret Key') }}
                            @if($hasS3Secret)
                                <span class="text-[10px] text-emerald-600 font-semibold ml-1">({{ __('Saved') }})</span>
                            @endif
                        </label>
                        <input id="backup_s3_secret" type="password" name="backup_s3_secret" value=""
                               autocomplete="new-password" placeholder="Leave blank to keep saved"
                               class="w-full h-[34px] px-2.5 rounded-md border @error('backup_s3_secret') border-rose-500 @else border-slate-300 @enderror bg-white text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                        @error('backup_s3_secret')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="storageDisk === 'local'" x-cloak class="sm:col-span-1 lg:col-span-2 flex items-center px-3 py-2 rounded-md border border-slate-200 bg-slate-50 text-[11px] text-slate-600">
                        <i class="fas fa-circle-info text-cyan-600 mr-2 shrink-0" aria-hidden="true"></i>
                        <span>{{ __('Backups are saved on this server only. Select a cloud service to configure a second copy.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Save Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white px-3.5 py-2.5 rounded-md border border-slate-200/90 shadow-xs">
            <span class="text-[11px] text-slate-500">
                <i class="fas fa-circle-info text-cyan-600 mr-1" aria-hidden="true"></i>
                {{ __('Keep a safe copy of your server APP_KEY to unlock backup files later.') }}
            </span>
            <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fas fa-save text-[11px]" aria-hidden="true"></i>
                <span>{{ __('Save Settings') }}</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function backupSettingsPage() {
    return {
        storageDisk: @js(old('backup_storage_disk', $settings['backup_storage_disk'] ?? 'local')),
        regionValue: @js($savedRegion),
        regionOpen: false,
        regionQuery: '',
        regions: @js($regionOptions),
        toggleRegion() {
            this.regionOpen = !this.regionOpen;
            if (this.regionOpen) {
                this.regionQuery = '';
                this.$nextTick(() => this.$refs.regionSearch?.focus());
            }
        },
        selectRegion(val) {
            this.regionValue = val;
            this.regionOpen = false;
            this.regionQuery = '';
        },
        filteredRegions() {
            const q = this.regionQuery.trim().toLowerCase();
            if (!q) return this.regions;
            return this.regions.filter(r =>
                r.label.toLowerCase().includes(q) || r.value.toLowerCase().includes(q)
            );
        },
        regionLabel() {
            if (!this.regionValue) return @js(__('Select region...'));
            const match = this.regions.find(r => r.value === this.regionValue);
            return match ? match.label : this.regionValue;
        },
    };
}
</script>
@endpush
