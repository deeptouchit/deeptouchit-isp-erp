@extends('tenant.layouts.app')

@section('title', __('Simple Queues'))

@push('styles')
<style>
.saas-table th, .saas-table td { white-space: nowrap; }
.badge-green  { @apply inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800; }
.badge-red    { @apply inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100   text-red-800;   }
.badge-yellow { @apply inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800; }
.badge-gray   { @apply inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100  text-gray-700;  }
</style>
@endpush

@section('content')
<div class="space-y-4" x-data="queuePage()">

    {{-- ── Page Header ────────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-cyan-100 text-cyan-700 text-sm">
                <i class="fas fa-sliders-h"></i>
            </span>
            <div>
                <h1 class="text-base font-semibold text-gray-800">{{ __('Simple Queues') }}</h1>
                <p class="text-xs text-gray-500">{{ __('MikroTik bandwidth queue management') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button @click="openImportModal()" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-cloud-download-alt"></i> {{ __('Import from MikroTik') }}
            </button>
            <button @click="openCreateModal()" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-cyan-600 text-white text-xs font-medium hover:bg-cyan-700">
                <i class="fas fa-plus"></i> {{ __('Add Queue') }}
            </button>
        </div>
    </div>

    {{-- ── KPI Strip ───────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        @foreach([
            ['label'=>'Total Queues',     'value'=>$totalCount,  'icon'=>'fas fa-list',           'color'=>'blue'],
            ['label'=>'Active',           'value'=>$activeCount, 'icon'=>'fas fa-check-circle',   'color'=>'green'],
            ['label'=>'Synced to MT',     'value'=>$syncCount,   'icon'=>'fas fa-sync',           'color'=>'cyan'],
            ['label'=>'MT Disabled',      'value'=>$disabledMt,  'icon'=>'fas fa-ban',            'color'=>'red'],
        ] as $kpi)
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-{{ $kpi['color'] }}-100 flex items-center justify-center flex-shrink-0">
                <i class="{{ $kpi['icon'] }} text-{{ $kpi['color'] }}-600 text-sm"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 uppercase tracking-wide truncate">{{ __($kpi['label']) }}</p>
                <p class="text-lg font-bold text-gray-800 leading-none">{{ number_format($kpi['value']) }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Filter Toolbar ───────────────────────────────────────────────────── --}}
    <form method="GET" action="{{ route('tenant.network.queues') }}" class="bg-white rounded-lg border border-gray-200 shadow-sm p-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="{{ __('Search name, target, comment…') }}"
                   class="h-[34px] px-3 rounded-lg border border-gray-300 text-xs flex-1 min-w-[180px] focus:ring-cyan-500 focus:border-cyan-500">

            <select name="router_id" class="h-[34px] px-2 rounded-lg border border-gray-300 text-xs focus:ring-cyan-500 focus:border-cyan-500">
                <option value="">{{ __('All Routers') }}</option>
                @foreach($routers as $r)
                    <option value="{{ $r->id }}" @selected(request('router_id') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>

            {{-- More Filters --}}
            @php $activeMoreCount = ($activeMoreCount ?? 0); $isMoreOpen = ($isMoreOpen ?? false); @endphp
            @if($activeMoreCount > 0 || true)
            <div x-data="{ open: {{ $isMoreOpen ? 'true' : 'false' }} }" class="flex items-center gap-1">
                <button type="button" @click="open=!open" aria-expanded="open" aria-controls="more-filters"
                        class="h-[34px] px-2 rounded-lg border border-gray-300 text-xs text-gray-600 hover:bg-gray-50 flex items-center gap-1">
                    {{ __('More') }}
                    @if($activeMoreCount > 0)
                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-cyan-600 text-white text-[10px]">{{ $activeMoreCount }}</span>
                    @endif
                    <i class="fas fa-chevron-down text-[10px]" :class="open && 'rotate-180'" style="transition:.15s"></i>
                </button>
                <div id="more-filters" x-show="open" x-collapse x-cloak class="flex flex-wrap items-center gap-2">
                    <select name="is_active" class="h-[34px] px-2 rounded-lg border border-gray-300 text-xs focus:ring-cyan-500 focus:border-cyan-500">
                        <option value="">{{ __('Any Status') }}</option>
                        <option value="1" @selected(request('is_active')==='1')>{{ __('Active') }}</option>
                        <option value="0" @selected(request('is_active')==='0')>{{ __('Disabled') }}</option>
                    </select>
                    <select name="is_sync" class="h-[34px] px-2 rounded-lg border border-gray-300 text-xs focus:ring-cyan-500 focus:border-cyan-500">
                        <option value="">{{ __('Sync: All') }}</option>
                        <option value="1" @selected(request('is_sync')==='1')>{{ __('Synced') }}</option>
                        <option value="0" @selected(request('is_sync')==='0')>{{ __('Not Synced') }}</option>
                    </select>
                </div>
            </div>
            @endif

            <select name="per_page" class="h-[34px] px-2 rounded-lg border border-gray-300 text-xs focus:ring-cyan-500 focus:border-cyan-500">
                @foreach([10,25,50,100] as $pp)
                    <option value="{{ $pp }}" @selected(request('per_page', 25)==$pp)>{{ $pp }}</option>
                @endforeach
            </select>

            <button type="submit" class="h-[34px] px-4 rounded-lg bg-cyan-600 text-white text-xs font-medium hover:bg-cyan-700">{{ __('Filter') }}</button>
            <a href="{{ route('tenant.network.queues') }}" class="h-[34px] px-4 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-600 hover:bg-gray-50 inline-flex items-center">{{ __('Reset') }}</a>
        </div>
    </form>

    {{-- ── Table ────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="saas-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-center w-10">#</th>
                        <th class="text-left" data-sort="name">{{ __('Queue Name') }}</th>
                        <th class="text-left">{{ __('Target') }}</th>
                        <th class="text-center">{{ __('Router') }}</th>
                        <th class="text-center">{{ __('Upload Limit') }}</th>
                        <th class="text-center">{{ __('Download Limit') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($queues as $i => $queue)
                    <tr x-data="queueRow({{ $queue->id }})" :class="deleted && 'hidden'">
                        <td class="text-center text-gray-400 text-xs">{{ $queues->firstItem() + $i }}</td>
                        <td>
                            <div class="font-medium text-gray-800">{{ $queue->name }}</div>
                            @if($queue->comment)
                                <div class="text-xs text-gray-400">{{ Str::limit($queue->comment, 40) }}</div>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-gray-700">{{ $queue->target ?: '—' }}</td>
                        <td class="text-center text-xs text-gray-600">{{ $queue->router?->name ?? '—' }}</td>
                        <td class="text-center font-mono text-xs text-blue-700">{{ $queue->upload_limit_human }}</td>
                        <td class="text-center font-mono text-xs text-green-700">{{ $queue->download_limit_human }}</td>
                        <td class="text-center">
                            @if(!$queue->is_active)
                                <span class="badge-red">{{ __('Disabled') }}</span>
                            @elseif($queue->is_disabled_on_mikrotik)
                                <span class="badge-yellow">{{ __('MT Disabled') }}</span>
                            @elseif($queue->is_sync_mikrotik)
                                <span class="badge-green">{{ __('Active') }}</span>
                            @else
                                <span class="badge-gray">{{ __('Not Synced') }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="relative inline-block" x-data="{ open: false }">
                                <button @click.stop="open=!open" @keydown.escape.window="open=false"
                                        class="w-7 h-7 rounded flex items-center justify-center hover:bg-gray-100 text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-ellipsis-v text-xs"></i>
                                </button>
                                <div x-show="open" @click.outside="open=false" x-cloak
                                     class="absolute right-0 z-50 mt-1 w-44 bg-white rounded-lg border border-gray-200 shadow-lg py-1 text-xs">
                                    <button @click="open=false; $dispatch('edit-queue', {{ $queue->toJson() }})"
                                            class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-gray-50 text-gray-700">
                                        <i class="fas fa-edit w-4"></i> {{ __('Edit') }}
                                    </button>
                                    <button @click="open=false; syncQueue({{ $queue->id }})"
                                            class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-gray-50 text-cyan-700">
                                        <i class="fas fa-sync w-4"></i> {{ __('Sync to MikroTik') }}
                                    </button>
                                    <button @click="open=false; toggleQueue({{ $queue->id }}, {{ $queue->is_active ? 'true' : 'false' }})"
                                            class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-gray-50 {{ $queue->is_active ? 'text-orange-700' : 'text-green-700' }}">
                                        <i class="fas fa-{{ $queue->is_active ? 'ban' : 'check' }} w-4"></i>
                                        {{ $queue->is_active ? __('Disable') : __('Enable') }}
                                    </button>
                                    <div class="border-t border-gray-100 my-1"></div>
                                    <button @click="open=false; deleteQueue({{ $queue->id }}, '{{ addslashes($queue->name) }}')"
                                            class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-red-50 text-red-600">
                                        <i class="fas fa-trash w-4"></i> {{ __('Delete') }}
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-gray-400">
                            <i class="fas fa-sliders-h text-2xl mb-2 block"></i>
                            {{ __('No queues found. Add or import from MikroTik.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($queues->hasPages())
        <div class="px-4 py-3 border-t border-gray-100">{{ $queues->links() }}</div>
        @endif
    </div>

    {{-- ── Create / Edit Modal ──────────────────────────────────────────────── --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="showModal=false">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showModal=false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800 text-sm" x-text="editingId ? '{{ __('Edit Queue') }}' : '{{ __('Add Simple Queue') }}'"></h3>
                <button @click="showModal=false" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
            </div>
            <form @submit.prevent="saveQueue" class="p-5 space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Queue Name') }} *</label>
                        <input type="text" x-model="form.name" required maxlength="100" placeholder="IIG_10M"
                               class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Router') }} *</label>
                        <select x-model="form.router_id" required
                                class="w-full h-9 px-2 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                            <option value="">{{ __('Select Router') }}</option>
                            @foreach($routers as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Target (IP/Subnet)') }} *</label>
                    <input type="text" x-model="form.target" required maxlength="200" placeholder="10.10.0.0/16"
                           class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm font-mono focus:ring-cyan-500 focus:border-cyan-500">
                    <p class="text-xs text-gray-400 mt-0.5">{{ __('e.g. 10.10.0.0/16 for IP pool, or 192.168.1.5/32 for single customer') }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Upload Limit (Kbps)') }} *</label>
                        <input type="number" x-model="form.upload_limit_kbps" min="0" required
                               class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                        <p class="text-xs text-gray-400 mt-0.5">{{ __('10M = 10240, 512k = 512') }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Download Limit (Kbps)') }} *</label>
                        <input type="number" x-model="form.download_limit_kbps" min="0" required
                               class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                    </div>
                </div>

                <details class="border border-gray-200 rounded-lg p-3">
                    <summary class="text-xs font-medium text-gray-600 cursor-pointer">{{ __('Burst Settings (optional)') }}</summary>
                    <div class="grid grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Burst Limit Up (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_limit_up_kbps" min="0"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Burst Limit Down (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_limit_down_kbps" min="0"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Threshold Up (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_threshold_up_kbps" min="0"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Threshold Down (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_threshold_down_kbps" min="0"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Burst Time (sec)') }}</label>
                            <input type="number" x-model="form.burst_time_seconds" min="0"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Priority (1=high, 8=low)') }}</label>
                            <input type="number" x-model="form.priority" min="1" max="8"
                                   class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm">
                        </div>
                    </div>
                </details>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('IP Pool (optional)') }}</label>
                    <select x-model="form.ip_pool_id"
                            class="w-full h-9 px-2 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                        <option value="">{{ __('None') }}</option>
                        @foreach($ipPools as $pool)
                        <option value="{{ $pool->id }}">{{ $pool->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Comment') }}</label>
                    <input type="text" x-model="form.comment" maxlength="255"
                           class="w-full h-9 px-3 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                </div>

                <div x-show="formError" class="text-xs text-red-600 bg-red-50 rounded-lg px-3 py-2" x-text="formError"></div>
                <div x-show="formSuccess" class="text-xs text-green-700 bg-green-50 rounded-lg px-3 py-2" x-text="formSuccess"></div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="showModal=false"
                            class="h-9 px-4 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50">{{ __('Cancel') }}</button>
                    <button type="submit" :disabled="saving"
                            class="h-9 px-5 rounded-lg bg-cyan-600 text-white text-sm font-medium hover:bg-cyan-700 disabled:opacity-60">
                        <span x-show="!saving">{{ __('Save') }}</span>
                        <span x-show="saving"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Import Modal ──────────────────────────────────────────────────────── --}}
    <div x-show="showImport" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="showImport=false">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showImport=false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm" @click.stop>
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800 text-sm">{{ __('Import Queues from MikroTik') }}</h3>
                <button @click="showImport=false" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
            </div>
            <div class="p-5 space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Select Router') }}</label>
                    <select x-model="importRouterId"
                            class="w-full h-9 px-2 border border-gray-300 rounded-lg text-sm focus:ring-cyan-500 focus:border-cyan-500">
                        <option value="">{{ __('Choose router…') }}</option>
                        @foreach($routers as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="importError" class="text-xs text-red-600 bg-red-50 rounded-lg px-3 py-2" x-text="importError"></div>
                <div x-show="importSuccess" class="text-xs text-green-700 bg-green-50 rounded-lg px-3 py-2" x-text="importSuccess"></div>
                <div class="flex justify-end gap-2 pt-1">
                    <button @click="showImport=false"
                            class="h-9 px-4 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50">{{ __('Cancel') }}</button>
                    <button @click="runImport()" :disabled="importing || !importRouterId"
                            class="h-9 px-5 rounded-lg bg-cyan-600 text-white text-sm font-medium hover:bg-cyan-700 disabled:opacity-60">
                        <span x-show="!importing"><i class="fas fa-cloud-download-alt mr-1"></i>{{ __('Import') }}</span>
                        <span x-show="importing"><i class="fas fa-spinner fa-spin"></i></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function queuePage() {
    return {
        showModal:    false,
        showImport:   false,
        editingId:    null,
        saving:       false,
        importing:    false,
        importRouterId: '',
        formError:    '',
        formSuccess:  '',
        importError:  '',
        importSuccess:'',
        form: {
            name: '', router_id: '', ip_pool_id: '', target: '',
            upload_limit_kbps: 0, download_limit_kbps: 0,
            burst_limit_up_kbps: 0, burst_limit_down_kbps: 0,
            burst_threshold_up_kbps: 0, burst_threshold_down_kbps: 0,
            burst_time_seconds: 0, priority: 8, comment: '',
        },

        init() {
            window.addEventListener('edit-queue', e => this.openEditModal(e.detail));
        },

        openCreateModal() {
            this.editingId = null;
            this.formError = this.formSuccess = '';
            this.form = { name:'', router_id:'', ip_pool_id:'', target:'',
                upload_limit_kbps:0, download_limit_kbps:0,
                burst_limit_up_kbps:0, burst_limit_down_kbps:0,
                burst_threshold_up_kbps:0, burst_threshold_down_kbps:0,
                burst_time_seconds:0, priority:8, comment:'' };
            this.showModal = true;
        },

        openEditModal(queue) {
            this.editingId = queue.id;
            this.formError = this.formSuccess = '';
            this.form = {
                name: queue.name, router_id: queue.router_id, ip_pool_id: queue.ip_pool_id ?? '',
                target: queue.target ?? '',
                upload_limit_kbps:   queue.upload_limit_kbps   ?? 0,
                download_limit_kbps: queue.download_limit_kbps ?? 0,
                burst_limit_up_kbps:    queue.burst_limit_up_kbps    ?? 0,
                burst_limit_down_kbps:  queue.burst_limit_down_kbps  ?? 0,
                burst_threshold_up_kbps:  queue.burst_threshold_up_kbps   ?? 0,
                burst_threshold_down_kbps:queue.burst_threshold_down_kbps ?? 0,
                burst_time_seconds: queue.burst_time_seconds ?? 0,
                priority: queue.priority ?? 8,
                comment: queue.comment ?? '',
            };
            this.showModal = true;
        },

        openImportModal() {
            this.importRouterId = '';
            this.importError = this.importSuccess = '';
            this.showImport = true;
        },

        async saveQueue() {
            this.saving = true; this.formError = ''; this.formSuccess = '';
            const url = this.editingId
                ? `/admin/network/queues/${this.editingId}`
                : `/admin/network/queues`;
            const method = this.editingId ? 'PUT' : 'POST';
            try {
                const r = await fetch(url, {
                    method, headers: {'Content-Type':'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'},
                    body: JSON.stringify(this.form)
                });
                const data = await r.json();
                if (data.success) {
                    this.formSuccess = data.message;
                    setTimeout(() => { this.showModal = false; location.reload(); }, 1200);
                } else {
                    this.formError = data.message || Object.values(data.errors ?? {}).flat().join(' ');
                }
            } catch(e) { this.formError = 'Request failed.'; }
            this.saving = false;
        },

        async syncQueue(id) {
            if (!confirm('{{ __('Sync this queue to MikroTik?') }}')) return;
            const r = await fetch(`/admin/network/queues/${id}/sync`, {
                method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'}
            });
            const data = await r.json();
            Swal.fire({ icon: data.success ? 'success' : 'error', title: data.message, timer: 2500, showConfirmButton: false });
            if (data.success) setTimeout(() => location.reload(), 2600);
        },

        async toggleQueue(id, isActive) {
            const label = isActive ? '{{ __('Disable') }}' : '{{ __('Enable') }}';
            if (!confirm(`${label} this queue?`)) return;
            const r = await fetch(`/admin/network/queues/${id}/toggle`, {
                method: 'PATCH', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'}
            });
            const data = await r.json();
            if (data.success) location.reload();
            else alert(data.message);
        },

        async deleteQueue(id, name) {
            const confirmed = await Swal.fire({
                icon:'warning', title:`{{ __('Delete') }} "${name}"?`,
                text:'{{ __('This will also remove it from MikroTik if synced.') }}',
                showCancelButton:true, confirmButtonColor:'#dc2626',
                confirmButtonText:'{{ __('Delete') }}', cancelButtonText:'{{ __('Cancel') }}'
            });
            if (!confirmed.isConfirmed) return;
            const r = await fetch(`/admin/network/queues/${id}`, {
                method:'DELETE', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'}
            });
            const data = await r.json();
            if (data.success) location.reload();
            else Swal.fire({ icon:'error', title: data.message });
        },

        async runImport() {
            this.importing = true; this.importError = ''; this.importSuccess = '';
            const r = await fetch('/admin/network/queues/import-mikrotik', {
                method:'POST', headers:{'Content-Type':'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'},
                body: JSON.stringify({ router_id: this.importRouterId })
            });
            const data = await r.json();
            if (data.success) { this.importSuccess = data.message; setTimeout(() => { this.showImport = false; location.reload(); }, 1500); }
            else this.importError = data.message || 'Import failed.';
            this.importing = false;
        },
    }
}

function queueRow(id) {
    return { id, deleted: false }
}

// In-memory table sorting
document.addEventListener('DOMContentLoaded', () => {
    const table = document.querySelector('.saas-table');
    if (!table) return;
    table.querySelectorAll('th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
            const col = [...th.parentNode.children].indexOf(th);
            const tbody = table.querySelector('tbody');
            const rows  = [...tbody.querySelectorAll('tr')].filter(r => r.cells.length > 1);
            const asc   = th.dataset.dir !== 'asc';
            th.dataset.dir = asc ? 'asc' : 'desc';
            rows.sort((a, b) => {
                const av = a.cells[col]?.innerText.trim() ?? '';
                const bv = b.cells[col]?.innerText.trim() ?? '';
                return asc ? av.localeCompare(bv, undefined, {numeric:true}) : bv.localeCompare(av, undefined, {numeric:true});
            });
            rows.forEach(r => tbody.appendChild(r));
        });
    });
});
</script>
@endpush
