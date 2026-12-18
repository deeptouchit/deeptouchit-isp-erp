@props(['eyebrow' => null, 'title', 'description' => null])

<div class="border-b border-slate-200/80 bg-slate-50/50">
    <div class="public-container py-8 sm:py-10">
        @if($eyebrow)
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 mb-1.5">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 leading-snug">{{ $title }}</h1>
        @if($description)
            <p class="mt-2 text-sm text-slate-600 max-w-2xl leading-relaxed">{{ $description }}</p>
        @endif
    </div>
</div>
