    <!-- Production-Grade Alpine Toast Notification -->
    <div x-show="toast.show"
         x-transition:enter="transform ease-out duration-300 transition"
         x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
         x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 sm:translate-x-0"
         x-transition:leave-end="opacity-0 sm:translate-x-4"
         @keydown.escape.window="toast.show = false"
         role="status"
         aria-live="polite"
         class="fixed top-16 inset-x-3 sm:top-16 sm:right-5 sm:left-auto sm:w-[340px] z-[9999] bg-white rounded-lg shadow-xl ring-1 ring-slate-900/10 border-l-4 overflow-hidden pointer-events-auto"
         :class="{
             'border-l-emerald-500': toast.type === 'success',
             'border-l-rose-500': toast.type === 'error',
             'border-l-amber-500': toast.type === 'warning',
             'border-l-cyan-500': toast.type !== 'success' && toast.type !== 'error' && toast.type !== 'warning'
         }"
         style="display: none; z-index: 9999;">
        <div class="p-3 flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                 :class="{
                     'bg-emerald-50 text-emerald-600': toast.type === 'success',
                     'bg-rose-50 text-rose-600': toast.type === 'error',
                     'bg-amber-50 text-amber-600': toast.type === 'warning',
                     'bg-cyan-50 text-cyan-600': toast.type !== 'success' && toast.type !== 'error' && toast.type !== 'warning'
                 }">
                <i class="fas text-sm" :class="{
                    'fa-circle-check': toast.type === 'success',
                    'fa-circle-exclamation': toast.type === 'error',
                    'fa-triangle-exclamation': toast.type === 'warning',
                    'fa-circle-info': toast.type !== 'success' && toast.type !== 'error' && toast.type !== 'warning'
                }"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide"
                   :class="{
                       'text-emerald-700': toast.type === 'success',
                       'text-rose-700': toast.type === 'error',
                       'text-amber-700': toast.type === 'warning',
                       'text-cyan-700': toast.type !== 'success' && toast.type !== 'error' && toast.type !== 'warning'
                   }"
                   x-text="toast.type === 'success' ? '{{ __('Success') }}' : (toast.type === 'error' ? '{{ __('Error') }}' : (toast.type === 'warning' ? '{{ __('Warning') }}' : '{{ __('Notice') }}'))"></p>
                <p class="text-xs font-medium text-slate-700 leading-snug break-words mt-0.5" x-text="toast.message"></p>
            </div>
            <button type="button" @click="toast.show = false" aria-label="{{ __('Close') }}"
                    class="text-slate-400 hover:text-slate-700 transition p-1 rounded-md hover:bg-slate-100 cursor-pointer flex-shrink-0">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    </div>
