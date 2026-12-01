@if ($paginator->hasPages())
    <div class="flex w-full flex-col items-center gap-2 sm:flex-row sm:items-center sm:justify-between">
        <span class="text-center sm:text-left text-[11px] text-slate-600 whitespace-nowrap">
            Showing <strong class="font-semibold text-slate-800">{{ $paginator->firstItem() ?? 0 }}</strong>
            to <strong class="font-semibold text-slate-800">{{ $paginator->lastItem() ?? 0 }}</strong>
            of <strong class="font-semibold text-slate-800">{{ $paginator->total() }}</strong> results
        </span>

        <nav aria-label="Pagination Navigation" class="flex flex-wrap items-center justify-center sm:justify-end gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-slate-50 px-2 text-[11px] text-slate-300"><i class="fas fa-chevron-left"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700"><i class="fas fa-chevron-left"></i></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex h-8 min-w-8 items-center justify-center px-1 text-[11px] text-slate-400">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-cyan-600 bg-cyan-600 px-2 text-[11px] font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700"><i class="fas fa-chevron-right"></i></a>
            @else
                <span aria-disabled="true" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-slate-50 px-2 text-[11px] text-slate-300"><i class="fas fa-chevron-right"></i></span>
            @endif
        </nav>
    </div>
@endif
