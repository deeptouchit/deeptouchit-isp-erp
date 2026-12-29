@extends('owner.layouts.app')

@section('page-title', 'Backup Archives')

@section('content')
<div class="space-y-3" x-data="backupArchivePage()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0"><i class="fas fa-database text-[11px]"></i></span>
            <h1 class="owner-global-header-title text-sm font-semibold text-slate-800">Backup Archives</h1>
        </div>
        <div class="owner-global-header-actions flex items-center gap-1.5">
            <a href="{{ route('owner.security.index') }}" class="h-[34px] px-3 rounded-md border border-slate-200 bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-arrow-left text-[10px]"></i><span>Security</span></a>
            <form action="{{ route('owner.security-backup.trigger') }}" method="POST">@csrf<input type="hidden" name="backup_type" value="database"><button class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-plus text-[10px]"></i><span>Create Snapshot</span></button></form>
        </div>
    </div>

    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Backup Archives" :value="number_format($backupFiles->total())" icon="fa-database" theme="blue" />
        <x-owner.kpi-card title="Storage Mode" :value="$offsiteEnabled ? 'Offsite Ready' : 'Local Only'" icon="fa-cloud-arrow-up" :theme="$offsiteEnabled ? 'emerald' : 'amber'" />
        <x-owner.kpi-card title="Integrity" value="SHA-256" icon="fa-fingerprint" theme="cyan" />
        <x-owner.kpi-card title="Restore Mode" value="Sandbox Test" icon="fa-vial-circle-check" theme="purple" />
        <x-owner.kpi-card title="Archive Type" value="SQL" icon="fa-file-code" theme="slate" />
        <x-owner.kpi-card title="Access" value="Owner Only" icon="fa-user-shield" theme="rose" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.security.archives') }}" reset-url="{{ route('owner.security.archives') }}" form-id="owner-backup-archives-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i><input type="search" name="search" value="{{ request('search') }}" placeholder="Search filename..." class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-sm text-xs"></div>
            <select name="per_page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="15" @selected(request('per_page', 15) == 15)>15 / page</option><option value="20" @selected(request('per_page') == 20)>20 / page</option><option value="30" @selected(request('per_page') == 30)>30 / page</option><option value="50" @selected(request('per_page') == 50)>50 / page</option><option value="100" @selected(request('per_page') == 100)>100 / page</option></select>
            <select name="type" class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Types</option><option value="database" @selected(request('type') === 'database')>Database</option><option value="storage" @selected(request('type') === 'storage')>Storage Files</option><option value="env" @selected(request('type') === 'env')>Config (.env)</option><option value="full" @selected(request('type') === 'full')>Full System</option></select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-3 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center"><i class="fas fa-database text-[11px]"></i></span>
            <h2 class="text-xs font-semibold text-slate-800 truncate">Backup Archive Registry</h2>
            <button type="button" @click="bulkDelete()" :disabled="selectedArchives.length === 0" class="ml-auto h-[30px] px-2.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold disabled:opacity-50 disabled:cursor-not-allowed"><i class="fas fa-trash text-[9px]"></i> Delete Selected</button>
        </div>
        <x-owner.table-shell :has-rows="$backupFiles->isNotEmpty()" empty-title="No backup archives found" empty-message="No archive matches the current filters." empty-icon="fa-folder-open">
        <x-slot:head><tr><th class="text-center no-sort"><input type="checkbox" @change="toggleAll($event)" :checked="pageArchiveIds.length > 0 && pageArchiveIds.every(id => selectedArchives.includes(id))" aria-label="Select all visible archives"></th><th class="text-center no-sort">#</th><th class="text-center">Filename</th><th class="text-center">Type</th><th class="text-center">Size</th><th class="text-center">Checksum</th><th class="text-center">Created</th><th class="text-center no-sort">Action</th></tr></x-slot:head>
        <x-slot:body>
            @foreach($backupFiles as $backup)
                @php($archiveId = md5($backup['filename']))
                <tr>
                    <td class="text-center no-sort"><input type="checkbox" value="{{ $backup['filename'] }}" x-model="selectedArchives" aria-label="Select {{ $backup['filename'] }}"></td>
                    <td class="text-center font-mono">{{ $backupFiles->firstItem() + $loop->index }}</td>
                    <td class="text-left font-mono font-semibold">{{ $backup['filename'] }}</td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">{{ $backup['type'] }}</span></td>
                    <td class="text-right font-mono">{{ $backup['size'] }}</td>
                    <td class="text-center font-mono text-[10px]" title="{{ $backup['sha256'] }}">{{ $backup['sha256'] }}</td>
                    <td class="text-center">{{ $backup['created_at'] }}</td>
                    <td class="text-center"><button type="button" @click="toggleMenu('{{ $archiveId }}', $event, '{{ route('owner.security-backup.test-restore', $backup['filename']) }}', '{{ route('owner.security-backup.download', $backup['filename']) }}', '{{ route('owner.security-backup.delete', $backup['filename']) }}')" :aria-expanded="activeMenu === '{{ $archiveId }}'" class="inline-flex w-7 h-7 items-center justify-center rounded-md text-slate-500 hover:bg-slate-100" aria-label="Archive actions"><i class="fas fa-ellipsis-v text-[10px]"></i></button></td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>@if($backupFiles->hasPages()){{ $backupFiles->links() }}@endif</x-slot:pagination>
        </x-owner.table-shell>
    </div>
    <div x-show="activeMenu" x-cloak :style="menuPos" @click.outside="activeMenu = null" class="fixed z-50 w-44 rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-xl">
        <form :action="menuData.test" method="POST">@csrf<button class="w-full px-2 py-1.5 text-left text-emerald-700 hover:bg-emerald-50"><i class="fas fa-vial-circle-check w-4"></i> Test Restore</button></form>
        <a :href="menuData.download" class="block px-2 py-1.5 text-blue-700 hover:bg-blue-50"><i class="fas fa-download w-4"></i> Download</a>
        <form :action="menuData.delete" method="POST" @submit.prevent="confirmDelete($event)">@csrf<button class="w-full px-2 py-1.5 text-left text-rose-700 hover:bg-rose-50"><i class="fas fa-trash w-4"></i> Delete</button></form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function backupArchivePage() {
    return {
        activeMenu: null, menuPos: {}, menuData: {}, selectedArchives: [],
        pageArchiveIds: @js($backupFiles->getCollection()->pluck('filename')->values()),
        toggleAll(event) {
            this.selectedArchives = event.target.checked
                ? [...new Set([...this.selectedArchives, ...this.pageArchiveIds])]
                : this.selectedArchives.filter(id => !this.pageArchiveIds.includes(id));
        },
        async bulkDelete() {
            if (!this.selectedArchives.length || typeof Swal === 'undefined') return;
            const result = await Swal.fire({
                icon: 'warning', title: 'Delete selected archives?',
                text: `${this.selectedArchives.length} archive(s) will be permanently deleted.`,
                showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Cancel',
                confirmButtonColor: '#e11d48', reverseButtons: true
            });
            if (!result.isConfirmed) return;
            const form = document.createElement('form');
            form.method = 'POST'; form.action = @js(route('owner.security-backup.delete-bulk'));
            form.innerHTML = `<input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]')?.content || ''}">`;
            this.selectedArchives.forEach(filename => {
                const input = document.createElement('input'); input.type = 'hidden'; input.name = 'filenames[]'; input.value = filename; form.appendChild(input);
            });
            document.body.appendChild(form); form.submit();
        },
        async confirmDelete(event) {
            if (typeof Swal === 'undefined') { event.target.submit(); return; }
            const result = await Swal.fire({ icon: 'warning', title: 'Delete this archive?', text: 'This backup file will be permanently removed.', showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Cancel', confirmButtonColor: '#e11d48', reverseButtons: true });
            if (result.isConfirmed) event.target.submit();
        },
        toggleMenu(id, event, test, download, remove) {
            if (this.activeMenu === id) { this.activeMenu = null; return; }
            const rect = event.currentTarget.getBoundingClientRect();
            const height = 130;
            const top = rect.bottom + height > window.innerHeight ? 'auto' : `${Math.round(rect.bottom) + 2}px`;
            this.activeMenu = id; this.menuData = { test, download, delete: remove };
            this.menuPos = { top, bottom: top === 'auto' ? `${Math.max(10, window.innerHeight - rect.top + 2)}px` : 'auto', right: `${Math.max(10, window.innerWidth - rect.right)}px`, left: 'auto' };
        }
    };
}
</script>
@endpush
