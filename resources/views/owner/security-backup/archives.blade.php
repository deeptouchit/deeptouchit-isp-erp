@extends('owner.layouts.app')

@section('page-title', 'Backup Archives')

@section('content')
<div class="space-y-3">
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Backup Archives" :value="number_format($backupCount)" icon="fa-database" theme="blue" />
        <x-owner.kpi-card title="Storage Mode" :value="$offsiteEnabled ? 'Offsite Ready' : 'Local Only'" icon="fa-cloud-arrow-up" :theme="$offsiteEnabled ? 'emerald' : 'amber'" />
        <x-owner.kpi-card title="Integrity" value="SHA-256" icon="fa-fingerprint" theme="cyan" />
        <x-owner.kpi-card title="Restore Mode" value="Sandbox Test" icon="fa-vial-circle-check" theme="purple" />
        <x-owner.kpi-card title="Archive Type" value="SQL" icon="fa-file-code" theme="slate" />
        <x-owner.kpi-card title="Access" value="Owner Only" icon="fa-user-shield" theme="rose" />
    </div>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ route('owner.security-backup.index') }}" class="h-[34px] px-3 rounded-sm border border-slate-200 bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-arrow-left text-[10px]"></i> Security Settings</a>
        <form action="{{ route('owner.security-backup.trigger') }}" method="POST">@csrf<input type="hidden" name="backup_type" value="database"><button class="h-[34px] px-3 rounded-sm bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-plus text-[10px]"></i> Create Snapshot</button></form>
    </div>

    <x-owner.table-shell :has-rows="!empty($backupFiles)" empty-title="No backup archives found" empty-message="Create a snapshot to generate the first backup." empty-icon="fa-folder-open">
        <x-slot:head><tr><th class="text-center">Filename</th><th class="text-center">Type</th><th class="text-center">Size</th><th class="text-center">Checksum</th><th class="text-center">Created</th><th class="text-center no-sort">Action</th></tr></x-slot:head>
        <x-slot:body>
            @foreach($backupFiles as $backup)
                <tr>
                    <td class="text-left font-mono font-semibold">{{ $backup['filename'] }}</td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">{{ $backup['type'] }}</span></td>
                    <td class="text-right font-mono">{{ $backup['size'] }}</td>
                    <td class="text-center font-mono text-[10px]" title="{{ $backup['sha256'] }}">{{ $backup['sha256'] }}</td>
                    <td class="text-center">{{ $backup['created_at'] }}</td>
                    <td class="text-center"><div class="inline-flex items-center gap-1">
                        <form action="{{ route('owner.security-backup.test-restore', $backup['filename']) }}" method="POST">@csrf<button class="px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px]">Test</button></form>
                        <a href="{{ route('owner.security-backup.download', $backup['filename']) }}" class="px-2 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">Download</a>
                        <form action="{{ route('owner.security-backup.delete', $backup['filename']) }}" method="POST" onsubmit="return confirm('Delete this backup permanently?')">@csrf<button class="px-2 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[10px]">Delete</button></form>
                    </div></td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>
</div>
@endsection
