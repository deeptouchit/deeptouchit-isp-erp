@extends('tenant.layouts.app')

@section('title', __('Area Assignments') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
@php
    $staffPayload = $staffMembers->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'role' => $s->role,
        'reseller_id' => $s->reseller_id,
    ])->values();
@endphp

<div class="space-y-3" x-data="areaAssignmentManager()">
    {{-- Header Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-user-tag"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate whitespace-nowrap">{{ __('Area Assignments') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.customers.zones') }}"
               class="h-[32px] sm:h-[34px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-map-location-dot text-cyan-600 text-xs"></i>
                <span>{{ __('Coverage Zones') }}</span>
            </a>
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-3 gap-2">
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Total Areas') }}</div>
                <div class="text-sm sm:text-base font-extrabold font-mono text-slate-900">{{ $totalZones }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-map text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Assigned') }}</div>
                <div class="text-sm sm:text-base font-extrabold font-mono text-emerald-700">{{ $assignedZones }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-check text-xs"></i>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Unassigned') }}</div>
                <div class="text-sm sm:text-base font-extrabold font-mono text-amber-700">{{ $unassignedZones }}</div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-slash text-xs"></i>
            </div>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <x-owner.filter-toolbar :action="route('tenant.customers.area-assignments')" :search-value="request('search')" :search-placeholder="__('Search area, code or staff...')">
        <x-slot:primary>
            @if(!$isResellerUser)
                <select name="reseller_id" class="h-[34px] rounded-md border border-slate-200 text-xs px-2.5 bg-white text-slate-700">
                    <option value="all">{{ __('All Scopes') }}</option>
                    <option value="direct" @selected(request('reseller_id') === 'direct')>{{ __('ISP Direct') }}</option>
                    @foreach($allResellers as $reseller)
                        <option value="{{ $reseller->id }}" @selected((string) request('reseller_id') === (string) $reseller->id)>{{ $reseller->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="staff_id" class="h-[34px] rounded-md border border-slate-200 text-xs px-2.5 bg-white text-slate-700">
                <option value="all">{{ __('All Staff') }}</option>
                <option value="unassigned" @selected(request('staff_id') === 'unassigned')>{{ __('Unassigned') }}</option>
                @foreach($staffMembers as $staff)
                    <option value="{{ $staff->id }}" @selected((string) request('staff_id') === (string) $staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select>
            <select name="per_page" class="h-[34px] rounded-md border border-slate-200 text-xs px-2.5 bg-white text-slate-700">
                @foreach([15, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 25) === $size)>{{ $size }} / {{ __('page') }}</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Table Card --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th class="text-left">{{ __('Area Name') }}</th>
                        <th class="text-center">{{ __('Code') }}</th>
                        <th class="text-left">{{ __('Scope') }}</th>
                        <th class="text-center">{{ __('Customers') }}</th>
                        <th class="text-left">{{ __('Assigned Staff') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($zones as $index => $zone)
                        @php
                            $assignedIds = $zone->assignedStaffMembers->pluck('id')->all();
                            if (empty($assignedIds) && $zone->staff_id) {
                                $assignedIds = [(int) $zone->staff_id];
                            }
                            $assignedNames = $zone->assignedStaffMembers->pluck('name')->all();
                            if (empty($assignedNames) && $zone->assignedStaff) {
                                $assignedNames = [$zone->assignedStaff->name];
                            }
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap text-center font-mono text-slate-500">{{ $zones->firstItem() + $index }}</td>
                            <td class="whitespace-nowrap font-bold text-slate-900">{{ $zone->name }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-600">{{ $zone->code ?: '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if($zone->reseller)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">{{ $zone->reseller->name }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-cyan-50 text-cyan-700 border border-cyan-200">{{ __('ISP Direct') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-center font-mono font-semibold text-slate-700">{{ $zone->customers_count ?? 0 }}</td>
                            <td class="whitespace-nowrap text-slate-700">
                                @if(!empty($assignedNames))
                                    {{ implode(', ', $assignedNames) }}
                                @else
                                    <span class="text-slate-400">{{ __('Unassigned') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-center">
                                <button type="button"
                                        @click="openAssignModal({
                                            id: {{ $zone->id }},
                                            name: @js($zone->name),
                                            reseller_id: @js($zone->reseller_id),
                                            reseller_name: @js($zone->reseller?->name ?? __('ISP Direct')),
                                            staff_ids: @js($assignedIds)
                                        })"
                                        class="h-[28px] px-2.5 rounded-md border border-cyan-200 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer transition">
                                    <i class="fas fa-user-pen text-[10px]"></i>
                                    <span>{{ __('Assign') }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500">{{ __('No coverage zones found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($zones->hasPages())
            <div class="px-3.5 py-2.5 border-t border-slate-100">
                {{ $zones->links() }}
            </div>
        @endif
    </div>

    {{-- Assign Staff Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden" @click.away="modalOpen = false">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900" x-text="activeZone.name"></h3>
                    <p class="text-[11px] text-slate-500" x-text="activeZone.reseller_name"></p>
                </div>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-4 space-y-2 max-h-80 overflow-y-auto">
                <template x-for="staff in eligibleStaff()" :key="staff.id">
                    <label class="flex items-center justify-between gap-2 p-2 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <div class="flex items-center gap-2 min-w-0">
                            <input type="checkbox" :value="staff.id" x-model.number="selectedStaffIds" class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-xs font-semibold text-slate-800 truncate" x-text="staff.name"></span>
                        </div>
                        <span class="text-[10px] font-mono text-slate-500" x-text="staff.role"></span>
                    </label>
                </template>
                <div x-show="eligibleStaff().length === 0" class="py-4 text-center text-xs text-slate-500">
                    {{ __('No eligible staff found for this scope.') }}
                </div>
            </div>
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
                <button type="button" @click="modalOpen = false" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white text-xs font-semibold text-slate-700 cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="button" @click="saveAssignment()" :disabled="saving" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold cursor-pointer disabled:opacity-60">
                    <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save Assignment') }}'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function areaAssignmentManager() {
    const allStaff = @js($staffPayload);
    return {
        allStaff,
        modalOpen: false,
        saving: false,
        activeZone: { id: null, name: '', reseller_id: null, reseller_name: '' },
        selectedStaffIds: [],
        openAssignModal(zone) {
            this.activeZone = zone;
            this.selectedStaffIds = [...(zone.staff_ids || [])];
            this.modalOpen = true;
        },
        eligibleStaff() {
            const zReseller = this.activeZone.reseller_id ? Number(this.activeZone.reseller_id) : null;
            return this.allStaff.filter(s => {
                const sReseller = s.reseller_id ? Number(s.reseller_id) : null;
                return zReseller === sReseller;
            });
        },
        async saveAssignment() {
            if (this.saving || !this.activeZone.id) return;
            this.saving = true;
            try {
                const res = await fetch(`{{ url('/admin/customers/area-assignments') }}/${this.activeZone.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ staff_ids: this.selectedStaffIds })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.message || '{{ __('Failed to update assignment.') }}');
                    return;
                }
                window.location.reload();
            } catch (e) {
                alert('{{ __('Network error.') }}');
            } finally {
                this.saving = false;
            }
        }
    };
}
</script>
@endpush
