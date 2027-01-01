@extends('tenant.layouts.app')

@section('title', __('Special Offers'))

@section('content')
<div class="space-y-3" x-data="tenantOffersPage()" @scroll.window="menuOpen = false" @resize.window="menuOpen = false">
    {{-- 1. Top Header Bar (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs shadow-2xs flex-shrink-0">
                <i class="fas fa-gift"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Special Offers') }}</h1>
        </div>
        @if($canManageOffers ?? false)
            <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
                <button type="button" @click="openCreate()"
                        class="h-[32px] sm:h-[34px] px-2 sm:px-3.5 py-0 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span class="truncate">{{ __('Add Offer') }}</span>
                </button>
            </div>
        @endif
    </div>

    {{-- 2. KPI Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Total Offers') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-900">{{ number_format($stats['total'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-cyan-50 text-cyan-600 border-cyan-100 flex items-center justify-center">
                <i class="fas fa-gift"></i>
            </div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Active') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-emerald-600">{{ number_format($stats['active'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="col-span-2 sm:col-span-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider block truncate text-slate-500">{{ __('Inactive') }}</span>
                <span class="text-[13px] font-bold font-mono leading-tight block text-slate-500">{{ number_format($stats['inactive'] ?? 0) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border flex-shrink-0 bg-slate-50 text-slate-500 border-slate-200 flex items-center justify-center">
                <i class="fas fa-pause-circle"></i>
            </div>
        </div>
    </div>

    {{-- 3. Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.offers.index')"
        :reset-url="route('tenant.settings.offers.index')"
        :search-value="request('search', '')"
        :show-more-button="false"
        form-id="tenant-offers-filter-form"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text"
                       name="search"
                       x-model="searchQuery"
                       value="{{ request('search') }}"
                       placeholder="{{ __('Search offers...') }}"
                       aria-label="{{ __('Search offers') }}"
                       class="w-full h-[34px] pl-8 pr-3 rounded-sm border border-slate-200 text-xs focus:border-cyan-500 focus:ring-cyan-500">
            </div>

            <select name="status"
                    aria-label="{{ __('Status') }}"
                    class="h-[34px] rounded-sm border border-slate-200 px-2.5 text-xs focus:border-cyan-500 focus:ring-cyan-500">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
            </select>

            <select name="per_page"
                    aria-label="{{ __('Per Page') }}"
                    class="h-[34px] rounded-sm border border-slate-200 px-2.5 text-xs focus:border-cyan-500 focus:ring-cyan-500">
                @foreach([15, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Table Card --}}
    <div class="rounded-md bg-white border border-slate-200 shadow-sm">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center no-sort">#</th>
                        <th class="text-center no-sort">{{ __('Thumbnail') }}</th>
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
                            <td class="text-center font-mono text-slate-500">{{ ($offers->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="text-center">
                                @if($offer->thumbnail_url)
                                    <img src="{{ $offer->thumbnail_url }}" alt="{{ $offer->title }}" class="w-9 h-9 rounded-md object-cover border border-slate-200 mx-auto">
                                @else
                                    <span class="w-9 h-9 rounded-md bg-slate-100 text-slate-400 inline-flex items-center justify-center mx-auto">
                                        <i class="far fa-image text-xs"></i>
                                    </span>
                                @endif
                            </td>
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
                            <td colspan="7" class="text-center py-6 text-slate-500">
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
        @if($canManageOffers ?? false)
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
        @else
            <div class="px-3 py-1.5 text-slate-400 text-[11px]">{{ __('View Only') }}</div>
        @endif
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
            <form :action="form.id ? `/admin/settings/offers/${form.id}` : '{{ route('tenant.settings.offers.store') }}'" method="POST" enctype="multipart/form-data" class="p-4 space-y-3 text-xs">
                @csrf
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Title') }} *</label>
                    <input type="text" name="title" x-model="form.title" required class="w-full rounded-md border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Thumbnail Image') }}</label>
                    <div class="flex items-center gap-3">
                        <template x-if="form.thumbnail_url">
                            <img :src="form.thumbnail_url" alt="" class="w-12 h-12 rounded-md object-cover border border-slate-200 flex-shrink-0">
                        </template>
                        <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs">
                    </div>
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
        form: { id: null, title: '', description: '', badge_text: '', discount_text: '', cta_label: '', cta_url: '', starts_at: '', ends_at: '', is_active: true, thumbnail_url: null },
        openMenu(event, offer) {
            const rect = event.currentTarget.getBoundingClientRect();
            this.activeOffer = offer;
            this.menuTop = Math.min(window.innerHeight - 120, rect.bottom + 4);
            this.menuLeft = Math.max(8, rect.right - 160);
            this.menuOpen = true;
        },
        openCreate() {
            this.form = { id: null, title: '', description: '', badge_text: '', discount_text: '', cta_label: '', cta_url: '', starts_at: '', ends_at: '', is_active: true, thumbnail_url: null };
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
                thumbnail_url: offer.thumbnail_url || null,
            };
            this.modalOpen = true;
        },
    };
}
</script>
@endpush
