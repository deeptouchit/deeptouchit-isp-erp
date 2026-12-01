<!-- Modal 12: Note for Customer Modal -->
<div x-show="noteModal" 
     x-transition:enter="transition ease-out duration-150"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-100"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4" 
     style="display: none;">
    
    <div @click.away="noteModal = false" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[92vh] sm:max-h-none">
        
        <!-- Modal Header -->
        <div class="px-2.5 py-2 sm:px-4 sm:py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
                <div class="w-7 h-7 rounded-md bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-clipboard"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-semibold text-slate-800 truncate">{{ __('Customer Note & Remarks') }}</h3>
                    <p class="text-[10px] sm:text-[10.5px] text-slate-500 font-normal truncate">{{ __('Internal operational logs and special instructions') }}</p>
                </div>
            </div>
            <button type="button" @click="noteModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center text-xs cursor-pointer shrink-0">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <!-- Modal Form -->
        <form @submit.prevent="submitCustomerNote()" class="p-2.5 sm:p-4 space-y-3 text-xs overflow-y-auto">
            
            <!-- Quick Info Header Badge -->
            <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-md bg-indigo-100 text-indigo-700 flex items-center justify-center text-[11px] font-bold font-mono flex-shrink-0">
                        {{ substr($customer->username ?? 'CU', 0, 2) }}
                    </div>
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-800 block text-xs truncate">{{ $customer->name }}</span>
                        <span class="text-[10px] text-slate-500 font-mono block truncate">{{ $customer->username }} &bull; {{ $customer->phone ?? __('N/A') }}</span>
                    </div>
                </div>
                <div class="text-right flex-shrink-0">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium {{ $customer->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        {{ match($customer->status) {
                            'active' => __('Active'),
                            'suspended' => __('Suspended'),
                            'expired' => __('Expired'),
                            'due' => __('Due'),
                            'disconnected' => __('Disconnected'),
                            default => __(ucfirst($customer->status ?? 'Unknown')),
                        } }}
                    </span>
                </div>
            </div>

            <!-- Quick Preset Chips -->
            <div>
                <label class="block text-[10.5px] font-semibold text-slate-600 mb-1.5 uppercase tracking-wider">
                    {{ __('Quick Preset Tags:') }}
                </label>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" 
                            @click="appendPresetNote({{ json_encode('[' . __('VIP Client') . '] ', JSON_UNESCAPED_UNICODE) }})" 
                            class="px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 border border-slate-200 text-[10.5px] font-medium text-slate-600 transition cursor-pointer">
                        + {{ __('VIP Client') }}
                    </button>
                    <button type="button" 
                            @click="appendPresetNote({{ json_encode('[' . __('Special Discount') . '] ', JSON_UNESCAPED_UNICODE) }})" 
                            class="px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 border border-slate-200 text-[10.5px] font-medium text-slate-600 transition cursor-pointer">
                        + {{ __('Special Discount') }}
                    </button>
                    <button type="button" 
                            @click="appendPresetNote({{ json_encode('[' . __('Call Before Cut-off') . '] ', JSON_UNESCAPED_UNICODE) }})" 
                            class="px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 border border-slate-200 text-[10.5px] font-medium text-slate-600 transition cursor-pointer">
                        + {{ __('Call Before Cut-off') }}
                    </button>
                    <button type="button" 
                            @click="appendPresetNote({{ json_encode('[' . __('ONU/Router') . ': ] ', JSON_UNESCAPED_UNICODE) }})" 
                            class="px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 border border-slate-200 text-[10.5px] font-medium text-slate-600 transition cursor-pointer">
                        + {{ __('Router Info') }}
                    </button>
                    <button type="button" 
                            @click="appendPresetNote({{ json_encode('[' . __('Promise Date') . ': ] ', JSON_UNESCAPED_UNICODE) }})" 
                            class="px-2 py-1 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 border border-slate-200 text-[10.5px] font-medium text-slate-600 transition cursor-pointer">
                        + {{ __('Payment Promise') }}
                    </button>
                </div>
            </div>

            <!-- Note Textarea -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-[11px] font-medium text-slate-700">
                        {{ __('Internal Note / Remarks') }}
                    </label>
                    <span class="text-[10px] text-slate-400 font-mono" x-text="`${(noteForm.remarks || '').length}/2000`"></span>
                </div>
                <textarea x-model="noteForm.remarks" 
                          rows="5" 
                          maxlength="2000"
                          placeholder="{{ __('Type customer-specific operational notes, equipment details, or billing instructions...') }}"
                          class="w-full p-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-200 focus:outline-hidden transition leading-relaxed"></textarea>
                <span class="text-[10.5px] text-slate-400 mt-1 block">
                    <i class="fas fa-lock text-[9px] mr-1"></i> {{ __('Private internal note (not visible to customer).') }}
                </span>
            </div>

            <!-- Footer Buttons -->
            <div class="px-2.5 py-2 sm:px-4 sm:py-2.5 bg-slate-50/80 border-t border-slate-200 -mx-2.5 sm:-mx-4 -mb-2.5 sm:-mb-4 flex flex-wrap items-center justify-between gap-2">
                <button type="button" 
                        @click="noteForm.remarks = ''" 
                        class="text-[11px] text-rose-500 hover:text-rose-700 hover:underline cursor-pointer">
                    {{ __('Clear Text') }}
                </button>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" 
                            @click="noteModal = false" 
                            class="h-[34px] px-3.5 rounded-md border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="isNoteLoading" 
                            class="h-[34px] px-4 rounded-md bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-medium text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas" :class="isNoteLoading ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                        <span x-text="isNoteLoading ? {{ json_encode(__('Saving...'), JSON_UNESCAPED_UNICODE) }} : {{ json_encode(__('Save Note'), JSON_UNESCAPED_UNICODE) }}"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
