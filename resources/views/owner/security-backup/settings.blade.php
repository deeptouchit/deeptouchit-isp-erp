@extends('owner.layouts.app')

@section('page-title', 'Backup Settings')

@section('content')
<div class="space-y-3">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0"><span class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-100 inline-flex items-center justify-center"><i class="fas fa-cloud-arrow-up text-[11px]"></i></span><h1 class="owner-global-header-title text-sm font-semibold text-slate-800">Backup Settings</h1></div>
        <a href="{{ route('owner.security.archives') }}" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-folder-open text-[10px]"></i> Archives</a>
    </div>
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Schedule" :value="ucfirst($settings['backup_frequency'] ?? 'Daily')" icon="fa-calendar-check" theme="blue" />
        <x-owner.kpi-card title="Storage" :value="strtoupper($settings['backup_storage_disk'] ?? 'Local')" icon="fa-hard-drive" theme="amber" />
        <x-owner.kpi-card title="Retention" :value="($settings['backup_retention_days'] ?? 30) . ' Days'" icon="fa-clock-rotate-left" theme="cyan" />
        <x-owner.kpi-card title="Offsite" :value="$offsiteEnabled ? 'Enabled' : 'Disabled'" icon="fa-cloud" :theme="$offsiteEnabled ? 'emerald' : 'slate'" />
        <x-owner.kpi-card title="Encryption" value="AES-256" icon="fa-lock" theme="purple" />
        <x-owner.kpi-card title="Access" value="Owner Only" icon="fa-user-shield" theme="rose" />
    </div>

    <form action="{{ route('owner.security-backup.update') }}" method="POST" class="space-y-3">
        @csrf
        <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs p-3 space-y-3">
            <h2 class="text-xs font-semibold text-slate-800 border-b border-slate-100 pb-2">Automated Backup Policy</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <label class="text-[11px] font-semibold text-slate-700">Backup Frequency<select name="backup_frequency" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"><option value="daily" @selected(($settings['backup_frequency'] ?? 'daily') === 'daily')>Daily</option><option value="twice_daily" @selected(($settings['backup_frequency'] ?? '') === 'twice_daily')>Twice Daily</option><option value="weekly" @selected(($settings['backup_frequency'] ?? '') === 'weekly')>Weekly</option><option value="disabled" @selected(($settings['backup_frequency'] ?? '') === 'disabled')>Disabled</option></select></label>
                <label class="text-[11px] font-semibold text-slate-700">Storage Disk<select name="backup_storage_disk" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"><option value="local" @selected(($settings['backup_storage_disk'] ?? 'local') === 'local')>Local Encrypted Disk</option><option value="s3" @selected(($settings['backup_storage_disk'] ?? '') === 's3')>Amazon S3</option><option value="wasabi" @selected(($settings['backup_storage_disk'] ?? '') === 'wasabi')>Wasabi</option><option value="digitalocean" @selected(($settings['backup_storage_disk'] ?? '') === 'digitalocean')>DigitalOcean Spaces</option></select></label>
                <label class="text-[11px] font-semibold text-slate-700">Retention Days<input type="number" name="backup_retention_days" value="{{ $settings['backup_retention_days'] ?? 30 }}" min="1" max="3650" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"></label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="offsite_backup_enabled" value="1" @checked($offsiteEnabled)> Enable offsite backup</label>
                <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="backup_encryption_aes" value="1" @checked(($settings['backup_encryption_aes'] ?? '1') === '1')> Enforce AES-256 encryption</label>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs p-3 space-y-3">
            <h2 class="text-xs font-semibold text-slate-800 border-b border-slate-100 pb-2">Offsite Storage Connection</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3"><label class="text-[11px] font-semibold text-slate-700">Bucket<input name="backup_s3_bucket" value="{{ $settings['backup_s3_bucket'] ?? '' }}" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"></label><label class="text-[11px] font-semibold text-slate-700">Region<input name="backup_s3_region" value="{{ $settings['backup_s3_region'] ?? '' }}" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"></label><label class="text-[11px] font-semibold text-slate-700">Endpoint<input name="backup_s3_endpoint" value="{{ $settings['backup_s3_endpoint'] ?? '' }}" class="mt-1 w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs"></label></div>
            <div class="flex justify-end"><button class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold"><i class="fas fa-save mr-1"></i> Save Backup Settings</button></div>
        </div>
    </form>
</div>
@endsection
