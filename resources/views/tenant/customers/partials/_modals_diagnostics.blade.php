    <!-- MODAL 3: PRODUCTION-GRADE REAL-TIME ICMP PING DIAGNOSTICS -->
    <div x-show="pingModal.open" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="if (!pingModal.loading) pingModal.open = false">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-terminal"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('ICMP Ping Diagnostics') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Real-time gateway packet telemetry & latency test') }}</p>
                    </div>
                </div>
                <button type="button" @click="pingModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs text-slate-800">
                <!-- Subscriber & Gateway Info Banner -->
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-bold text-slate-900 truncate" x-text="pingModal.name"></span>
                            <span class="text-[10.5px] font-mono text-cyan-700 font-semibold" x-text="'(' + pingModal.username + ')'"></span>
                        </div>
                        <div class="text-[10.5px] text-slate-500 mt-0.5 flex items-center gap-2">
                            <span>{{ __('Gateway:') }} <span class="font-medium text-slate-700 font-mono" x-text="pingModal.gateway || i18n.detecting"></span></span>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <span class="text-[9px] uppercase font-semibold text-slate-400 block">{{ __('Target IP') }}</span>
                        <span class="font-mono font-bold text-cyan-700 text-xs" x-text="pingModal.ip || i18n.detectingIp"></span>
                    </div>
                </div>

                <!-- KPI Latency & Packet Loss Strip (4 Cards) -->
                <div class="grid grid-cols-4 gap-2">
                    <!-- Sent -->
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-center">
                        <span class="text-[9px] font-semibold text-slate-400 uppercase block">{{ __('Transmitted') }}</span>
                        <span class="text-xs font-mono font-bold text-slate-800" x-text="i18n.pktsCount.replace(':count', pingModal.sent)"></span>
                    </div>
                    <!-- Received -->
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-center">
                        <span class="text-[9px] font-semibold text-slate-400 uppercase block">{{ __('Received') }}</span>
                        <span class="text-xs font-mono font-bold" :class="pingModal.received > 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="i18n.pktsCount.replace(':count', pingModal.received)"></span>
                    </div>
                    <!-- Packet Loss -->
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-center">
                        <span class="text-[9px] font-semibold text-slate-400 uppercase block">{{ __('Packet Loss') }}</span>
                        <span class="text-xs font-mono font-bold" :class="pingModal.loss_percent === 0 ? 'text-emerald-600' : (pingModal.loss_percent < 50 ? 'text-amber-600' : 'text-rose-600')" x-text="pingModal.loss_percent + '%'"></span>
                    </div>
                    <!-- Avg Latency -->
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 text-center">
                        <span class="text-[9px] font-semibold text-slate-400 uppercase block">{{ __('Avg Latency') }}</span>
                        <span class="text-xs font-mono font-bold text-cyan-700" x-text="pingModal.rtt_avg"></span>
                    </div>
                </div>

                <!-- Live Interactive Terminal Output Console -->
                <div class="rounded-lg overflow-hidden border border-slate-800 shadow-inner">
                    <div class="bg-slate-900 px-3 py-1.5 flex items-center justify-between border-b border-slate-800/80 text-[10.5px]">
                        <div class="flex items-center gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            </div>
                            <span class="font-mono text-slate-400">console &gt; ping -c <span x-text="pingModal.count"></span> <span x-text="pingModal.ip || 'target'"></span></span>
                        </div>
                        <button type="button" 
                                @click="copyPingOutput()" 
                                title="{{ __('Copy ping console output') }}"
                                class="text-slate-400 hover:text-cyan-300 font-mono text-[10px] transition cursor-pointer inline-flex items-center gap-1">
                            <i class="fas fa-copy text-[9px]"></i>
                            <span>{{ __('Copy') }}</span>
                        </button>
                    </div>
                    <div class="bg-slate-950 p-3 font-mono text-[11px] leading-relaxed max-h-[160px] overflow-y-auto space-y-1 select-text">
                        <template x-if="pingModal.loading">
                            <div class="flex items-center gap-2 text-cyan-400 py-4 justify-center">
                                <i class="fas fa-circle-notch fa-spin text-sm"></i>
                                <span class="animate-pulse">{{ __('Transmitting ICMP echo requests through MikroTik gateway...') }}</span>
                            </div>
                        </template>
                        <template x-if="!pingModal.loading && pingModal.lines.length === 0">
                            <div class="text-slate-500 italic py-3 text-center">
                                {{ __("Ready to ping target host. Click 'Send Ping' below.") }}
                            </div>
                        </template>
                        <template x-if="!pingModal.loading && pingModal.lines.length > 0">
                            <div>
                                <template x-for="(line, idx) in pingModal.lines" :key="idx">
                                    <div :class="line.includes('Destination Host Unreachable') || line.includes('timeout') || line.includes('loss') ? 'text-rose-400' : 'text-emerald-400'" x-text="line"></div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Ping Execution Options -->
                <div class="flex items-center justify-between gap-2 pt-0.5">
                    <div class="flex items-center gap-2">
                        <label class="text-[11px] font-medium text-slate-600">{{ __('Packet Count:') }}</label>
                        <select x-model.number="pingModal.count" 
                                :disabled="pingModal.loading"
                                class="px-2 py-1 bg-slate-50 border border-slate-200 rounded text-xs font-mono font-medium focus:bg-white focus:border-cyan-500">
                            <option value="3">{{ __(':count Packets', ['count' => 3]) }}</option>
                            <option value="4">{{ __(':count Packets', ['count' => 4]) }}</option>
                            <option value="5">{{ __(':count Packets', ['count' => 5]) }}</option>
                            <option value="10">{{ __(':count Packets', ['count' => 10]) }}</option>
                        </select>
                    </div>

                    <div class="text-right">
                        <template x-if="!pingModal.loading && pingModal.sent > 0">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold" :class="pingModal.success ? 'text-emerald-700' : 'text-rose-700'">
                                <i class="fas" :class="pingModal.success ? 'fa-circle-check text-emerald-500' : 'fa-circle-xmark text-rose-500'"></i>
                                <span x-text="pingModal.success ? i18n.hostReachable : i18n.hostUnreachable"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="pingModal.open = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition">
                    {{ __('Close') }}
                </button>
                <button type="button" 
                        @click="executePing()" 
                        :disabled="pingModal.loading"
                        class="bg-cyan-600 hover:bg-cyan-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-spinner fa-spin text-xs" x-show="pingModal.loading" style="display: none;"></i>
                    <i class="fas fa-play text-xs" x-show="!pingModal.loading"></i>
                    <span x-text="pingModal.loading ? i18n.pingingHost : (pingModal.sent > 0 ? i18n.rePingTarget : i18n.sendPing)"></span>
                </button>
            </div>
        </div>
    </div>

