{{-- Bottom 4-Column Trust Feature Bar --}}
<footer class="bg-white border-t border-slate-200/80 py-3.5 sm:py-5 px-2 sm:px-6 mt-auto">
    <div class="max-w-6xl mx-auto grid grid-cols-4 divide-x divide-slate-200 lg:divide-x-0 lg:gap-4">
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('নিরাপদ পেমেন্ট') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('এনক্রিপ্টেড ও সুরক্ষিত লেনদেন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('দ্রুত পরিশোধ') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('কয়েক মিনিটেই সম্পন্ন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('বিল রিমাইন্ডার') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('বিলের সময় নোটিফিকেশন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('২৪/৭ সাপোর্ট') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ $tenant->phone ?: __('যেকোনো সময় সহায়তা') }}</p>
            </div>
        </div>
    </div>
</footer>
