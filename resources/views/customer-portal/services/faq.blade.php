@extends('customer-portal.layouts.app')

@section('title', __('Frequently Asked Questions (FAQ)'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0 flex items-center gap-2.5">
        <a href="{{ route('customer.portal.clean.tickets', ['tenant' => $tenant->slug]) }}"
           aria-label="{{ __('Back') }}"
           class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight truncate">{{ __('Frequently Asked Questions (FAQ)') }}</h2>
            <p class="text-[11px] text-pink-100/95 truncate">{{ __('Find quick answers to common questions') }}</p>
        </div>
    </div>
    <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white flex-shrink-0">
        <i class="fas fa-circle-question text-base"></i>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    <div class="relative z-20">
        <i class="fas fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm pointer-events-none" aria-hidden="true"></i>
        <input type="search"
               id="faq-live-search"
               aria-label="{{ __('Search for help, issues or topics...') }}"
               placeholder="{{ __('Search for help, issues or topics...') }}"
               class="w-full h-11 pl-10 pr-4 rounded-2xl bg-white text-slate-800 placeholder:text-slate-400 text-xs sm:text-sm font-medium shadow-md border border-pink-100 focus:outline-none focus:ring-2 focus:ring-pink-300">
    </div>

    @foreach($groupedFaqs as $category => $items)
        <div class="faq-category-block space-y-2">
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 px-0.5">{{ __($category) }}</h3>
            <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
                @foreach($items as $faq)
                    <details class="faq-searchable group">
                        <summary class="list-none px-3.5 py-2.5 flex items-center justify-between gap-2.5 cursor-pointer hover:bg-pink-50/30 transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-full border border-pink-300 bg-pink-50/70 text-[#ec0075] inline-flex items-center justify-center text-[11px] font-bold flex-shrink-0">?</span>
                                <span class="text-[11.5px] font-bold text-slate-800 leading-snug">{{ $faq->localizedQuestion() }}</span>
                            </div>
                            <i class="fas fa-chevron-right text-[10px] text-slate-400 group-open:rotate-90 transition-transform flex-shrink-0"></i>
                        </summary>
                        <p class="px-12 pb-3 text-[11px] text-slate-600 leading-relaxed">{{ $faq->localizedAnswer() }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    @endforeach
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('faq-live-search');
    if (!input) return;

    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        document.querySelectorAll('.faq-category-block').forEach(function (block) {
            var visibleCount = 0;
            block.querySelectorAll('.faq-searchable').forEach(function (item) {
                var match = q === '' || item.textContent.toLowerCase().includes(q);
                item.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });
            block.classList.toggle('hidden', visibleCount === 0);
        });
    });
});
</script>
@endpush
