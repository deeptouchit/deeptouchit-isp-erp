@extends('tenant.layouts.app')

@section('title', __('Special Offers'))

@section('content')
<div class="space-y-3" x-data="tenantOffersPage()" @scroll.window="menuOpen = false" @resize.window="menuOpen = false">
    {{-- Header Card --}}
    <div class="rounded-lg bg-white border border-slate-200 p-[5px] sm:p-3 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-700 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-gift text-sm"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 truncate">{{ __('Special Offers') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2">
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold px-3 h-[34px] whitespace-nowrap transition">
                <i class="fas fa-plus text-[11px]"></i>
                <span>{{ __('Add Offer') }}</span>
            </button>
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
        <div class="rounded-lg bg-white border border-slate-200 p-2.5 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Total Offers') }}</p>
                <p class="text-base font-bold font-mono text-slate-800">{{ $stats['total'] ?? 0 }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-gift text-xs"></i>
            </span>
        </div>
        <div class="rounded-lg bg-white border border-slate-200 p-2.5 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Active') }}</p>
                <p class="text-base font-bold font-mono text-emerald-600">{{ $stats['active'] ?? 0 }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check-circle text-xs"></i>
            </span>
        </div>
        <div class="col-span-2 sm:col-span-1 rounded-lg bg-white border border-slate-200 p-2.5 shadow-sm flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ __('Inactive') }}</p>
                <p class="text-base font-bold font-mono text-slate-500">{{ $stats['inactive'] ?? 0 }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-pause-circle text-xs"></i>
            </span>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <form method="GET" action="{{ route('tenant.settings.offers.index') }}" class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
            <div class="md:col-span-5">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="{{ __('Search offers...') }}"
                       aria-label="{{ __('Search offers') }}"
                       class="w-full h-[34px] rounded-md border border-slate-300 px-3 text-xs focus:border-cyan-500 focus:ring-cyan-500">
            </div>
            <div class="md:col-span-3">
                <select name="status" aria-label="{{ __('Status') }}"
                        class="w-full h-[34px] rounded-md border border-slate-300 px-2.5 text-xs focus:border-cyan-500 focus:ring-cyan-500">
                    <option value="">{{ __('All Status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="per_page" aria-label="{{ __('Per Page') }}"
                        class="w-full h-[34px] rounded-md border border-slate-300 px-2.5 text-xs focus:border-cyan-500 focus:ring-cyan-500">
                    @foreach([15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 h-[34px] rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold px-3 whitespace-nowrap">
                    {{ __('Filter') }}
                </button>
                <a href="{{ route('tenant.settings.offers.index') }}" class="flex-1 h-[34px] inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 whitespace-nowrap">
                    {{ __('Reset') }}
                </a>
            </div>
        </div>
    </form>

    {{-- Table Card --}}
    <div class="rounded-md bg-white border border-slate-200 shadow-sm">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center">{{ __('Title') }}</th>
                        <th class="text-center">{{ __('Badge / Discount') }}</th>
                        <th class="text-center">{{ __('Validity') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($offers as $offer)
                        <tr class="whitespace-nowrap">
                            <td class="text-left font-semibold text-slate-800">{{ $offer->title }}</td>
                            <td class="text-center">{{ $offer->badge_text ?: ($offer->discount_text ?: '—') }}</td>
                            <td class="text-center font-mono text-[11px] text-slate-600">
                                {{ $offer->starts_at?->format('d M Y') ?? __('Anytime') }} - {{ $offer->ends_at?->format('d M Y') ?? __('No expiry') }}
                            </td>
                            <td class="text-center">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $offer->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $offer->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        @click="openMenu($event, {{ Js::from($offer) }})"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-md hover:bg-slate-100 text-slate-600"
                                        aria-label="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-6 text-slate-500">
                                {{ __('No offers found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($offers->hasPages())
            <div class="px-3 py-2 border-t border-slate-100">
                {{ $offers->links() }}
            </div>
        @endif
    </div>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div x-show="menuOpen" x-cloak @click.outside="menuOpen = false" @keydown.escape.window="menuOpen = false"
         :style="`top: ${menuTop}px; left: ${menuLeft}px;`"
         class="fixed z-50 w-40 rounded-lg bg-white border border-slate-200 shadow-lg py-1 text-xs">
        <button type="button" @click="openEdit(activeOffer); menuOpen = false"
                class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
            <i class="fas fa-edit text-[11px] text-cyan-600"></i>
            <span>{{ __('Edit') }}</span>
        </button>
        <form :action="`/admin/settings/offers/${activeOffer?.id}/toggle`" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                <i class="fas fa-power-off text-[11px] text-amber-600"></i>
                <span x-text="activeOffer?.is_active ? '{{ __('Disable') }}' : '{{ __('Enable') }}'"></span>
            </button>
        </form>
        <form :action="`/admin/settings/offers/${activeOffer?.id}`" method="POST" onsubmit="return confirm('{{ __('Delete this offer?') }}')">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2">
                <i class="fas fa-trash text-[11px]"></i>
                <span>{{ __('Delete') }}</span>
            </button>
        </form>
    </div>

    {{-- Create / Edit Modal --}}
    <div x-show="modalOpen" x-cloak @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl border border-slate-200 overflow-hidden" @click.outside="modalOpen = false">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800" x-text="form.id ? '{{ __('Edit Offer') }}' : '{{ __('Add Offer') }}'"></h2>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form :action="form.id ? `/admin/settings/offers/${form.id}` : '{{ route('tenant.settings.offers.store') }}'" method="POST" class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Title') }} *</label>
                    <input type="text" name="title" x-model="form.title" required class="w-full rounded-md border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Description') }}</label>
                    <textarea name="description" x-model="form.description" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Badge Text') }}</label>
                        <input type="text" name="badge_text" x-model="form.badge_text" placeholder="HOT / NEW" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Discount Text') }}</label>
                        <input type="text" name="discount_text" x-model="form.discount_text" placeholder="20% OFF" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Button Label') }}</label>
                        <input type="text" name="cta_label" x-model="form.cta_label" placeholder="{{ __('View Offers') }}" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Button URL') }}</label>
                        <input type="text" name="cta_url" x-model="form.cta_url" placeholder="/package" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Starts At') }}</label>
                        <input type="date" name="starts_at" x-model="form.starts_at" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Ends At') }}</label>
                        <input type="date" name="ends_at" x-model="form.ends_at" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-cyan-600">
                        <span>{{ __('Active') }}</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalOpen = false" class="rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-1.5">{{ __('Cancel') }}</button>
                        <button type="submit" class="rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold px-4 py-1.5">{{ __('Save') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tenantOffersPage() {
    return {
        menuOpen: false,
        menuTop: 0,
        menuLeft: 0,
        activeOffer: null,
        modalOpen: false,
        form: { id: null, title: '', description: '', badge_text: '', discount_text: '', cta_label: '', cta_url: '', starts_at: '', ends_at: '', is_active: true },
        openMenu(event, offer) {
            const rect = event.currentTarget.getBoundingClientRect();
            this.activeOffer = offer;
            this.menuTop = Math.min(window.innerHeight - 120, rect.bottom + 4);
            this.menuLeft = Math.max(8, rect.right - 160);
            this.menuOpen = true;
        },
        openCreate() {
            this.form = { id: null, title: '', description: '', badge_text: '', discount_text: '', cta_label: '', cta_url: '', starts_at: '', ends_at: '', is_active: true };
            this.modalOpen = true;
        },
        openEdit(offer) {
            this.form = {
                id: offer.id,
                title: offer.title || '',
                description: offer.description || '',
                badge_text: offer.badge_text || '',
                discount_text: offer.discount_text || '',
                cta_label: offer.cta_label || '',
                cta_url: offer.cta_url || '',
                starts_at: offer.starts_at ? offer.starts_at.slice(0, 10) : '',
                ends_at: offer.ends_at ? offer.ends_at.slice(0, 10) : '',
                is_active: Boolean(offer.is_active),
            };
            this.modalOpen = true;
        },
    };
}
</script>
@endpush
