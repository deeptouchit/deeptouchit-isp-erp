    <!-- MODAL 1: QUICK RENEW / RECHARGE MODAL -->
    <div x-show="renewModal.open" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden"
             @click.away="renewModal.open = false">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Instant Subscription Renewal') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Extend validity & update billing ledger') }}</p>
                    </div>
                </div>
                <button type="button" @click="renewModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <form @submit.prevent="submitRenewal()">
                <div class="p-4 space-y-3.5 text-xs">
                    <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200/80">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-800" x-text="renewModal.name"></span>
                            <span class="font-mono font-bold text-emerald-600">{{ $currencySymbol ?? '৳' }}<span x-text="renewModal.monthly_bill"></span>/{{ __('mo') }}</span>
                        </div>
                        <span class="text-[10.5px] text-slate-500 block mt-0.5">{{ __('Current Expiry:') }} <span class="font-medium text-slate-700" x-text="renewModal.expiry_date"></span></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Billing Duration') }}</label>
                            <select x-model="renewModal.months" 
                                    @change="renewModal.amount_paid = renewModal.monthly_bill * renewModal.months"
                                    class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium focus:bg-white focus:border-emerald-500 focus:outline-hidden transition">
                                <option value="1">{{ __('1 Month (30 Days)') }}</option>
                                <option value="2">{{ __('2 Months (60 Days)') }}</option>
                                <option value="3">{{ __('3 Months (Quarterly)') }}</option>
                                <option value="6">{{ __('6 Months (Half-Yearly)') }}</option>
                                <option value="12">{{ __('12 Months (Yearly)') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Collected Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }}</label>
                            <input type="number" 
                                   step="0.01" 
                                   x-model="renewModal.amount_paid" 
                                   required
                                   class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono font-semibold focus:bg-white focus:border-emerald-500 focus:outline-hidden transition">
                        </div>
                    </div>
                </div>

                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="renewModal.open = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" 
                            :disabled="renewModal.loading"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="renewModal.loading" style="display: none;"></i>
                        <span>{{ __('Confirm & Renew Line') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

