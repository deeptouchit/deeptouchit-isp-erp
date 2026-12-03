    <!-- MODAL 0A: DIRECT SINGLE BILL PAYMENT MODAL (Natural White Production Grade) -->
    <div x-show="payModal.open" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white text-slate-800 rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="if (!payModal.loading) payModal.open = false"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <!-- Natural Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 border border-teal-100 flex items-center justify-center text-xs flex-shrink-0 shadow-2xs">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold text-slate-800">{{ __('Receive Customer Bill Payment') }}</h4>
                        <p class="text-[10.5px] text-slate-500 font-normal">
                            {{ __('Subscriber:') }} <span class="font-mono font-bold text-slate-700" x-text="payModal.username || i18n.client"></span> &bull; 
                            {{ __('ID:') }} <span class="font-mono text-slate-600" x-text="payModal.customer_code || ('CUST-' + payModal.customer_id)"></span>
                        </p>
                    </div>
                </div>
                <button type="button" 
                        @click="payModal.open = false" 
                        :disabled="payModal.loading"
                        class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form @submit.prevent="submitSinglePayment()">
                <div class="p-4 space-y-3.5 text-xs max-h-[75vh] overflow-y-auto">

                    <!-- 1. Customer Financial Snapshot Card -->
                    <div class="p-3 rounded-xl bg-slate-50/90 border border-slate-200/90 flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-[10px] uppercase font-semibold text-slate-400 tracking-wider">{{ __('Current Due Amount') }}</span>
                            <div class="text-base font-bold font-mono flex items-baseline gap-1" :class="Number(payModal.due_amount) > 0 ? 'text-rose-600' : 'text-emerald-600'">
                                <span class="text-xs font-sans opacity-70">{{ $currencySymbol ?? '৳' }}</span>
                                <span x-text="Number(payModal.due_amount || 0).toFixed(2)"></span>
                            </div>
                            <div class="text-[10px] text-slate-500">
                                {{ __('Monthly Plan:') }} <strong class="text-slate-700 font-mono inline-flex items-baseline gap-0.5"><span class="text-[10px] opacity-70">{{ $currencySymbol ?? '৳' }}</span><span x-text="Number(payModal.monthly_bill || 0).toFixed(2)"></span></strong>
                            </div>
                        </div>

                        <div class="text-right space-y-0.5 font-mono flex-shrink-0">
                            <span class="text-[10px] uppercase font-sans font-semibold text-slate-400 tracking-wider">{{ __('Expiry Status') }}</span>
                            <div class="text-xs font-bold text-slate-800">
                                <span x-text="payModal.expiry_date || '--'"></span>
                            </div>
                            <div class="text-[10px]">
                                <span class="text-slate-500 font-sans" x-text="payModal.customer_name"></span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Payment Type / Mode Selector -->
                    <div class="space-y-1.5">
                        <label class="block text-slate-700 font-semibold text-[11px]">
                            {{ __('Payment Mode') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <!-- Mode 1: Due / Regular Bill -->
                            <label class="relative flex flex-col p-2 rounded-lg border cursor-pointer transition select-none text-center"
                                   :class="payModal.payment_mode === 'due' ? 'bg-teal-50/70 border-teal-500 ring-1 ring-teal-400 text-teal-900' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/70 text-slate-700'">
                                <input type="radio" 
                                       name="index_pay_mode" 
                                       value="due" 
                                       x-model="payModal.payment_mode" 
                                       @change="onPaymentModeChange()"
                                       class="sr-only">
                                <i class="fas fa-file-invoice text-teal-600 text-xs mb-1"></i>
                                <span class="font-bold text-[11px]">{{ __('Due / Regular') }}</span>
                                <span class="text-[9.5px] text-slate-500">{{ __('Due / Monthly Bill') }}</span>
                            </label>

                            <!-- Mode 2: Advance Multi-Month Recharge -->
                            <label class="relative flex flex-col p-2 rounded-lg border cursor-pointer transition select-none text-center"
                                   :class="payModal.payment_mode === 'advance' ? 'bg-teal-50/70 border-teal-500 ring-1 ring-teal-400 text-teal-900' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/70 text-slate-700'">
                                <input type="radio" 
                                       name="index_pay_mode" 
                                       value="advance" 
                                       x-model="payModal.payment_mode" 
                                       @change="onPaymentModeChange()"
                                       class="sr-only">
                                <i class="fas fa-calendar-plus text-teal-600 text-xs mb-1"></i>
                                <span class="font-bold text-[11px]">{{ __('Advance Pay') }}</span>
                                <span class="text-[9.5px] text-slate-500">{{ __('Advance Recharge') }}</span>
                            </label>

                            <!-- Mode 3: Custom Amount -->
                            <label class="relative flex flex-col p-2 rounded-lg border cursor-pointer transition select-none text-center"
                                   :class="payModal.payment_mode === 'custom' ? 'bg-teal-50/70 border-teal-500 ring-1 ring-teal-400 text-teal-900' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/70 text-slate-700'">
                                <input type="radio" 
                                       name="index_pay_mode" 
                                       value="custom" 
                                       x-model="payModal.payment_mode" 
                                       @change="onPaymentModeChange()"
                                       class="sr-only">
                                <i class="fas fa-coins text-teal-600 text-xs mb-1"></i>
                                <span class="font-bold text-[11px]">{{ __('Custom Amount') }}</span>
                                <span class="text-[9.5px] text-slate-500">{{ __('Partial / Custom') }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- 3. Advance Multi-Month Selector (When mode == advance) -->
                    <template x-if="payModal.payment_mode === 'advance'">
                        <div class="space-y-1.5 p-2.5 rounded-lg bg-teal-50/40 border border-teal-100">
                            <label class="block text-teal-900 font-semibold text-[11px]">
                                {{ __('Select Advance Duration') }}
                            </label>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <template x-for="m in [1, 2, 3, 6, 12]" :key="m">
                                    <button type="button" 
                                            @click="setAdvanceMonths(m)"
                                            class="px-2.5 py-1 rounded-md text-xs font-semibold font-mono transition border cursor-pointer"
                                            :class="payModal.months === m ? 'bg-teal-600 text-white border-teal-700 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'">
                                        <span x-text="m === 12 ? i18n.oneYear12m : (m === 1 ? i18n.oneMonth : i18n.nMonths.replace(':count', m))"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- 4. Amount & Discount Grid -->
                    <div class="grid grid-cols-2 gap-3">
                        <!-- Received Amount -->
                        <div class="space-y-1.5">
                            <label class="block text-slate-700 font-semibold text-[11px]">
                                {{ __('Collected Amount') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative rounded-lg shadow-2xs">
                                <div class="pointer-events-none absolute inset-y-0 left-0 w-8 flex items-center justify-center text-slate-400 font-mono font-bold text-xs select-none">
                                    {{ $currencySymbol ?? '৳' }}
                                </div>
                                <input type="number" 
                                       step="0.01" 
                                       min="0.01" 
                                       required
                                       x-model="payModal.amount" 
                                       placeholder="0.00"
                                       class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs pl-8 pr-3 py-2 text-slate-900 font-mono font-bold focus:bg-white focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition">
                            </div>
                        </div>

                        <!-- Discount / Waiver -->
                        <div class="space-y-1.5">
                            <label class="block text-slate-700 font-semibold text-[11px]">
                                {{ __('Special Discount') }}
                            </label>
                            <div class="relative rounded-lg shadow-2xs">
                                <div class="pointer-events-none absolute inset-y-0 left-0 w-8 flex items-center justify-center text-slate-400 font-mono font-bold text-xs select-none">
                                    {{ $currencySymbol ?? '৳' }}
                                </div>
                                <input type="number" 
                                       step="0.01" 
                                       min="0" 
                                       x-model="payModal.discount" 
                                       placeholder="0.00"
                                       class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs pl-8 pr-3 py-2 text-slate-900 font-mono focus:bg-white focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition">
                            </div>
                        </div>
                    </div>

                    <!-- 5. Payment Channel Selection -->
                    <div class="space-y-1.5">
                        <label class="block text-slate-700 font-semibold text-[11px]">
                            {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
                            <!-- Cash -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'cash'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'cash' ? 'bg-teal-50 border-teal-500 ring-1 ring-teal-400 text-teal-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-money-bill text-emerald-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('Cash') }}</span>
                            </button>

                            <!-- bKash -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'bkash'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'bkash' ? 'bg-pink-50 border-pink-500 ring-1 ring-pink-400 text-pink-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-mobile-alt text-pink-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('bKash') }}</span>
                            </button>

                            <!-- Nagad -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'nagad'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'nagad' ? 'bg-orange-50 border-orange-500 ring-1 ring-orange-400 text-orange-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-wallet text-orange-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('Nagad') }}</span>
                            </button>

                            <!-- Rocket -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'rocket'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'rocket' ? 'bg-purple-50 border-purple-500 ring-1 ring-purple-400 text-purple-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-rocket text-purple-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('Rocket') }}</span>
                            </button>

                            <!-- Bank -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'bank_transfer'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'bank_transfer' ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-400 text-blue-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-university text-blue-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('Bank') }}</span>
                            </button>

                            <!-- Card / POS -->
                            <button type="button" 
                                    @click="payModal.payment_method = 'pos'"
                                    class="p-2 rounded-lg border text-center transition flex flex-col items-center gap-0.5 cursor-pointer"
                                    :class="payModal.payment_method === 'pos' ? 'bg-indigo-50 border-indigo-500 ring-1 ring-indigo-400 text-indigo-800' : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'">
                                <i class="fas fa-credit-card text-indigo-600 text-xs"></i>
                                <span class="text-[10px] font-semibold">{{ __('POS / Card') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- 6. Billing Month & Trx ID Grid -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-slate-700 font-semibold text-[11px]">
                                {{ __('Billing Month') }}
                            </label>
                            <input type="text" 
                                   x-model="payModal.billing_month" 
                                   placeholder="{{ __('e.g. :month', ['month' => date('F Y')]) }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 text-slate-800 focus:bg-white focus:border-teal-500 transition">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-slate-700 font-semibold text-[11px]">
                                {{ __('Trx ID / Bank Ref') }} <span class="text-slate-400 font-normal">({{ __('Optional') }})</span>
                            </label>
                            <input type="text" 
                                   x-model="payModal.transaction_id" 
                                   placeholder="{{ __('e.g. 9J28KLM...') }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 text-slate-800 font-mono focus:bg-white focus:border-teal-500 transition">
                        </div>
                    </div>

                    <!-- 7. Remarks / Note -->
                    <div class="space-y-1.5">
                        <label class="block text-slate-700 font-semibold text-[11px]">
                            {{ __('Payment Note / Remarks') }} <span class="text-slate-400 font-normal">({{ __('Optional') }})</span>
                        </label>
                        <input type="text" 
                               x-model="payModal.notes" 
                               placeholder="{{ __('e.g. Collected by Area Agent / Counter...') }}"
                               class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 text-slate-800 focus:bg-white focus:border-teal-500 transition">
                    </div>

                    <!-- 8. Options & Switches -->
                    <div class="space-y-2 pt-1 border-t border-slate-100">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" 
                                   x-model="payModal.extend_validity" 
                                   class="rounded border-slate-300 text-teal-600 focus:ring-teal-500 cursor-pointer">
                            <span class="text-slate-700 text-[11px] font-medium">
                                {{ __('Extend package validity / expiry date automatically') }}
                            </span>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" 
                                   x-model="payModal.reactivate_line" 
                                   class="rounded border-slate-300 text-teal-600 focus:ring-teal-500 cursor-pointer">
                            <span class="text-slate-700 text-[11px] font-medium">
                                {{ __('Auto-reactivate line in MikroTik & FreeRADIUS if currently expired/suspended') }}
                            </span>
                        </label>
                    </div>

                </div>

                <!-- Footer Buttons -->
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                    <button type="button" 
                            @click="payModal.open = false" 
                            :disabled="payModal.loading"
                            class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg transition shadow-2xs cursor-pointer">
                        {{ __('Cancel') }}
                    </button>

                    <button type="submit" 
                            :disabled="payModal.loading || !payModal.amount || Number(payModal.amount) <= 0"
                            class="bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white font-medium text-xs px-4 py-1.5 rounded-lg transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <i class="fas" :class="payModal.loading ? 'fa-spinner fa-spin' : 'fa-receipt'"></i>
                        <span x-text="payModal.loading ? i18n.processing : i18n.confirmCollectPayment"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>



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

