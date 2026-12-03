    <!-- MODAL 4: PRODUCTION-GRADE BULK CSV IMPORT & MIKROTIK PROVISIONING -->
    <div x-show="importModal.open" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-2xl overflow-hidden"
             @click.away="if (!importModal.loading) importModal.open = false">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-file-arrow-up"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Bulk Customer Import (CSV / Excel)') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Batch onboarding with automatic PPPoE provisioning & ledger binding') }}</p>
                    </div>
                </div>
                <button type="button" @click="if (!importModal.loading) importModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-4 space-y-3.5 text-xs text-slate-800 max-h-[75vh] overflow-y-auto">
                
                <!-- Step 1: Download Standard Template Banner -->
                <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-200/70 flex items-center justify-between gap-3">
                    <div class="space-y-0.5 min-w-0">
                        <span class="font-semibold text-amber-900 block">{{ __('Download Standard CSV Template') }}</span>
                        <p class="text-[10.5px] text-amber-800/80">{{ __('Pre-formatted header columns for PPPoE credentials, billing rate, IP, ONU MAC & router assignment.') }}</p>
                    </div>
                    <a href="{{ route('tenant.customers.import-template') }}" 
                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 text-amber-800 font-semibold text-xs border border-amber-300 shadow-2xs transition inline-flex items-center gap-1.5 flex-shrink-0">
                        <i class="fas fa-download text-[11px] text-amber-600"></i>
                        <span>{{ __('Download Sample') }}</span>
                    </a>
                </div>

                <!-- Step 2: Drag & Drop File Upload Dropzone -->
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-medium text-slate-700">{{ __('Upload CSV File') }} <span class="text-rose-500">*</span></label>
                    <div class="border-2 border-dashed rounded-xl p-4 text-center transition cursor-pointer"
                         :class="importModal.file ? 'border-amber-400 bg-amber-50/30' : 'border-slate-300 hover:border-amber-400 bg-slate-50/50 hover:bg-amber-50/20'"
                         @click="$refs.csvFileInput.click()">
                        <input type="file" 
                               x-ref="csvFileInput" 
                               @change="onImportFileSelected($event)" 
                               accept=".csv,.txt" 
                               class="hidden">
                        
                        <template x-if="!importModal.file">
                            <div class="space-y-1">
                                <i class="fas fa-cloud-arrow-up text-2xl text-slate-400 mb-1"></i>
                                <div class="font-semibold text-slate-700">{{ __('Click to browse or drag & drop CSV file here') }}</div>
                                <div class="text-[10px] text-slate-400">{{ __('Supported format: CSV (UTF-8) up to 10MB') }}</div>
                            </div>
                        </template>

                        <template x-if="importModal.file">
                            <div class="flex items-center justify-between bg-white p-2 rounded-lg border border-amber-200">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="fas fa-file-csv text-xl text-emerald-600 flex-shrink-0"></i>
                                    <div class="text-left min-w-0">
                                        <span class="font-semibold text-slate-800 block truncate" x-text="importModal.fileName"></span>
                                        <span class="text-[10px] text-slate-400" x-text="importModal.fileSize"></span>
                                    </div>
                                </div>
                                <button type="button" 
                                        @click.stop="importModal.file = null; importModal.fileName = ''; importModal.fileSize = '';" 
                                        class="p-1 rounded text-rose-500 hover:bg-rose-50 transition cursor-pointer">
                                    <i class="fas fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Step 3: Batch Configuration Parameters -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-slate-100">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Default Gateway Router') }}</label>
                        <select x-model="importModal.default_router_id" 
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-amber-500 focus:outline-hidden transition">
                            <option value="">-- {{ __('Auto-detect / Core Router') }} --</option>
                            @foreach($allRouters as $rtr)
                                <option value="{{ $rtr->id }}">{{ $rtr->name }} ({{ $rtr->ip_address }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Default Scope / Reseller') }}</label>
                        <select x-model="importModal.default_reseller_id" 
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-amber-500 focus:outline-hidden transition">
                            <option value="">{{ __(':company Direct Retail (:code)', ['company' => $tenant->company_name ?? __('ISP'), 'code' => $tenant->company_code ?? 'TDC']) }}</option>
                            @foreach($allResellers as $r)
                                <option value="{{ $r->id }}">{{ __('Sub-ISP: :name (:code)', ['name' => $r->name, 'code' => $r->code]) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Duplicate Username Policy') }}</label>
                        <select x-model="importModal.duplicate_action" 
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-amber-500 focus:outline-hidden transition">
                            <option value="skip">{{ __('Skip Duplicate PPPoE Usernames') }}</option>
                            <option value="update">{{ __('Overwrite & Update Existing Records') }}</option>
                        </select>
                    </div>

                    <div class="flex items-center pt-5">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="importModal.sync_mikrotik" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 w-4 h-4">
                            <span class="text-xs font-semibold text-slate-700">{{ __('Auto-Provision to MikroTik (/ppp/secret)') }}</span>
                        </label>
                    </div>
                </div>

                <!-- Step 4: Live Execution Telemetry & Terminal Console -->
                <template x-if="importModal.loading || importModal.logs.length > 0">
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <!-- KPI Strip -->
                        <div class="grid grid-cols-4 gap-2">
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-center">
                                <span class="text-[9px] font-semibold text-slate-400 uppercase block">{{ __('Total Rows') }}</span>
                                <span class="text-xs font-mono font-bold text-slate-800" x-text="importModal.total_rows"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-center">
                                <span class="text-[9px] font-semibold text-emerald-700 uppercase block">{{ __('Created') }}</span>
                                <span class="text-xs font-mono font-bold text-emerald-700" x-text="importModal.imported_count"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-center">
                                <span class="text-[9px] font-semibold text-amber-700 uppercase block">{{ __('Updated / Skipped') }}</span>
                                <span class="text-xs font-mono font-bold text-amber-700" x-text="(importModal.updated_count + importModal.skipped_count)"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-center">
                                <span class="text-[9px] font-semibold text-rose-700 uppercase block">{{ __('Errors') }}</span>
                                <span class="text-xs font-mono font-bold text-rose-700" x-text="importModal.errors_count"></span>
                            </div>
                        </div>

                        <!-- Terminal Output Screen -->
                        <div class="rounded-lg overflow-hidden border border-slate-800 shadow-inner">
                            <div class="bg-slate-900 px-3 py-1.5 flex items-center justify-between border-b border-slate-800/80 text-[10.5px]">
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    </div>
                                    <span class="font-mono text-slate-400">import_engine &gt; execution_log</span>
                                </div>
                                <button type="button" 
                                        @click="copyImportLogs()" 
                                        class="text-slate-400 hover:text-amber-300 font-mono text-[10px] transition cursor-pointer inline-flex items-center gap-1">
                                    <i class="fas fa-copy text-[9px]"></i>
                                    <span>{{ __('Copy Log') }}</span>
                                </button>
                            </div>
                            <div class="bg-slate-950 p-3 font-mono text-[11px] leading-relaxed max-h-[140px] overflow-y-auto space-y-1 select-text">
                                <template x-if="importModal.loading">
                                    <div class="flex items-center gap-2 text-amber-400 py-2 justify-center">
                                        <i class="fas fa-circle-notch fa-spin text-sm"></i>
                                        <span class="animate-pulse">{{ __('Parsing CSV records, validating profiles & provisioning MikroTik...') }}</span>
                                    </div>
                                </template>
                                <template x-for="(log, idx) in importModal.logs" :key="idx">
                                    <div :class="log.includes('Skipped') ? 'text-amber-400' : (log.includes('Error') || log.includes('error') ? 'text-rose-400' : 'text-emerald-400')" x-text="log"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <template x-if="importModal.completed">
                    <button type="button" 
                            @click="window.location.reload()" 
                            class="text-cyan-700 hover:text-cyan-800 font-semibold text-xs inline-flex items-center gap-1 cursor-pointer">
                        <i class="fas fa-arrows-rotate text-[10px]"></i>
                        <span>{{ __('Reload Customer Table') }}</span>
                    </button>
                </template>
                <template x-if="!importModal.completed">
                    <div></div>
                </template>

                <div class="flex items-center gap-2">
                    <button type="button" 
                            @click="importModal.open = false" 
                            :disabled="importModal.loading"
                            class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition disabled:opacity-50">
                        <span x-text="importModal.completed ? i18n.closeWindow : i18n.cancel"></span>
                    </button>
                    <button type="button" 
                            @click="submitBulkImport()" 
                            :disabled="importModal.loading || !importModal.file"
                            class="bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="importModal.loading" style="display: none;"></i>
                        <i class="fas fa-file-arrow-up text-xs" x-show="!importModal.loading"></i>
                        <span x-text="importModal.loading ? i18n.importingSubscribers : i18n.executeBulkImport"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 5: PRODUCTION-GRADE SUBSCRIBER EXPORT MODAL -->
    <div x-show="exportModal.open" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-lg overflow-hidden"
             @click.away="exportModal.open = false">
            
            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-file-arrow-down"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Export Customer Master Database') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Download structured records formatted for Excel & Google Sheets') }}</p>
                    </div>
                </div>
                <button type="button" @click="exportModal.open = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Export Body -->
            <div class="p-4 space-y-3.5 text-xs text-slate-800">
                
                <!-- Preset Selection -->
                <div class="space-y-2">
                    <label class="block text-[11px] font-semibold text-slate-700 uppercase tracking-wider">{{ __('Select Export Preset') }}</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        
                        <!-- Preset 1: Full Master Dump -->
                        <div class="p-2.5 rounded-lg border cursor-pointer transition flex items-start gap-2.5"
                             :class="exportModal.preset === 'master' ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200 hover:border-slate-300 bg-white'"
                             @click="exportModal.preset = 'master'">
                            <i class="fas fa-database text-emerald-600 mt-0.5"></i>
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-900 block">{{ __('Master Dump') }}</span>
                                <span class="text-[10px] text-slate-500 block leading-tight">{{ __('All 22+ columns (Profiles, Billing, IP, MikroTik & ONU)') }}</span>
                            </div>
                        </div>

                        <!-- Preset 2: Billing & Ledger -->
                        <div class="p-2.5 rounded-lg border cursor-pointer transition flex items-start gap-2.5"
                             :class="exportModal.preset === 'billing' ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200 hover:border-slate-300 bg-white'"
                             @click="exportModal.preset = 'billing'">
                            <i class="fas fa-file-invoice-dollar text-indigo-600 mt-0.5"></i>
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-900 block">{{ __('Billing & Ledger') }}</span>
                                <span class="text-[10px] text-slate-500 block leading-tight">{{ __('Monthly bills, due amounts, wallet balance & expiry') }}</span>
                            </div>
                        </div>

                        <!-- Preset 3: Technical & MikroTik -->
                        <div class="p-2.5 rounded-lg border cursor-pointer transition flex items-start gap-2.5"
                             :class="exportModal.preset === 'technical' ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200 hover:border-slate-300 bg-white'"
                             @click="exportModal.preset = 'technical'">
                            <i class="fas fa-network-wired text-cyan-600 mt-0.5"></i>
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-900 block">{{ __('Technical & Router') }}</span>
                                <span class="text-[10px] text-slate-500 block leading-tight">{{ __('PPPoE passwords, Framed IP, ONU MAC, Router & OLT') }}</span>
                            </div>
                        </div>

                        <!-- Preset 4: Contact Directory -->
                        <div class="p-2.5 rounded-lg border cursor-pointer transition flex items-start gap-2.5"
                             :class="exportModal.preset === 'contacts' ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200 hover:border-slate-300 bg-white'"
                             @click="exportModal.preset = 'contacts'">
                            <i class="fas fa-address-book text-amber-600 mt-0.5"></i>
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-900 block">{{ __('Contacts Directory') }}</span>
                                <span class="text-[10px] text-slate-500 block leading-tight">{{ __('Names, mobile phones, email, NID & address') }}</span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Scope & Filter Adjustments -->
                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Subscriber Scope') }}</label>
                        <select x-model="exportModal.scope" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium focus:bg-white focus:border-emerald-500">
                            <option value="">{{ __('All Subscribers (:code + Resellers)', ['code' => $tenant->company_code ?? 'TDC']) }}</option>
                            <option value="isp">{{ __('ISP Direct Retail Only') }}</option>
                            <option value="all_resellers">{{ __('Sub-ISP Franchise Only') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-700 mb-1">{{ __('Account Status') }}</label>
                        <select x-model="exportModal.status" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium focus:bg-white focus:border-emerald-500">
                            <option value="all">{{ __('All Statuses') }}</option>
                            <option value="active">{{ __('Active Only') }}</option>
                            <option value="due">{{ __('Due Only') }}</option>
                            <option value="expired">{{ __('Expired Only') }}</option>
                            <option value="suspended">{{ __('Suspended Only') }}</option>
                        </select>
                    </div>
                </div>

                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 text-[10.5px] text-slate-600 flex items-center gap-2">
                    <i class="fas fa-circle-info text-cyan-600 text-xs flex-shrink-0"></i>
                    <span>{{ __('Exported files automatically include UTF-8 BOM encoding for seamless display in Microsoft Excel and Google Sheets without font distortion.') }}</span>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" @click="exportModal.open = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="triggerExport()" 
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-file-arrow-down text-xs"></i>
                    <span>{{ __('Download CSV') }}</span>
                </button>
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- MODAL 6: MIKROTIK ROUTER SUBSCRIBER IMPORT MODAL (Natural White Production Grade) -->
    <!-- ========================================================================= -->
    <div x-show="mikrotikImportModal.open" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         style="display: none;">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden"
             @click.away="if (!mikrotikImportModal.loading) mikrotikImportModal.open = false"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">

            <!-- Soft Natural Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Import Customers from MikroTik') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">
                            {{ __('Pull /ppp/secret records and sync them into ISP ERP & FreeRADIUS') }}
                        </p>
                    </div>
                </div>
                <button type="button" 
                        @click="mikrotikImportModal.open = false" 
                        :disabled="mikrotikImportModal.loading"
                        class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-4 space-y-3.5 text-xs">
                <!-- Select Router -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Select MikroTik Router') }} <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="mikrotikImportModal.router_id" 
                            @change="fetchRouterPreview()"
                            class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 transition">
                        <option value="">-- {{ __('Choose Router') }} --</option>
                        @foreach($allRouters as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Live Preview State -->
                <div x-show="mikrotikImportModal.previewing" class="py-3 text-center text-slate-500 text-xs">
                    <i class="fas fa-spinner fa-spin mr-1.5 text-indigo-600"></i> {{ __('Querying /ppp/secret from RouterOS API...') }}
                </div>

                <div x-show="mikrotikImportModal.error_message" class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-rose-700 text-xs flex items-center gap-2">
                    <i class="fas fa-triangle-exclamation text-rose-500"></i>
                    <span x-text="mikrotikImportModal.error_message"></span>
                </div>

                <!-- Preview Metric Cards Strip (If data loaded) -->
                <div x-show="mikrotikImportModal.preview_data && !mikrotikImportModal.previewing" class="space-y-2.5">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/80 text-center">
                            <span class="text-[9px] uppercase tracking-wider text-slate-500 font-medium block">{{ __('On Router') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-800" x-text="mikrotikImportModal.preview_data?.total_secrets || 0"></span>
                        </div>
                        <div class="p-2 bg-emerald-50/70 rounded-lg border border-emerald-200/80 text-center">
                            <span class="text-[9px] uppercase tracking-wider text-emerald-600 font-semibold block">{{ __('New To Import') }}</span>
                            <span class="text-sm font-bold font-mono text-emerald-700" x-text="mikrotikImportModal.preview_data?.new_count || 0"></span>
                        </div>
                        <div class="p-2 bg-slate-100 rounded-lg border border-slate-200 text-center">
                            <span class="text-[9px] uppercase tracking-wider text-slate-600 font-medium block">{{ __('Already in DB') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-700" x-text="mikrotikImportModal.preview_data?.existing_count || 0"></span>
                        </div>
                    </div>

                    <!-- Compact Preview List -->
                    <template x-if="mikrotikImportModal.preview_data?.preview_items?.length > 0">
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-200/80 space-y-1.5">
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 flex items-center justify-between">
                                <span>{{ __('Sample New Users Detected') }}</span>
                                <span class="font-mono text-slate-500" x-text="i18n.showingCount.replace(':count', mikrotikImportModal.preview_data.preview_items.length)"></span>
                            </div>
                            <div class="max-h-28 overflow-y-auto space-y-1 pr-1">
                                <template x-for="item in mikrotikImportModal.preview_data.preview_items" :key="item.username">
                                    <div class="flex items-center justify-between bg-white px-2 py-1 rounded border border-slate-200/60 text-[11px]">
                                        <div class="flex items-center gap-1.5 font-mono font-medium text-slate-800">
                                            <i class="fas fa-user text-[9px] text-slate-400"></i>
                                            <span x-text="item.username"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[10px]">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600" x-text="item.profile"></span>
                                            <span class="text-slate-400 truncate max-w-[120px]" x-text="item.comment || ''"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Configuration Options -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Fallback Package (If profile unmatched)') }}
                        </label>
                        <select x-model="mikrotikImportModal.default_package_id" 
                                class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-cyan-500">
                            <option value="">-- {{ __('Auto Match Profile') }} --</option>
                            @foreach($allPackages as $pkg)
                                <option value="{{ $pkg->id }}">{{ $pkg->name }} (@currency($pkg->price))</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            {{ __('Default Coverage Zone') }}
                        </label>
                        <select x-model="mikrotikImportModal.zone_id" 
                                class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 py-1.5 focus:bg-white focus:border-cyan-500">
                            <option value="">-- {{ __('Unassigned') }} --</option>
                            @foreach($distinctZones as $z)
                                <option value="{{ is_object($z) ? $z->id : $z }}">{{ is_object($z) ? $z->name : $z }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Update Existing Checkbox -->
                <label class="flex items-center gap-2 p-2 bg-slate-50 rounded-lg border border-slate-200/80 cursor-pointer select-none">
                    <input type="checkbox" x-model="mikrotikImportModal.update_existing" class="rounded text-cyan-600 focus:ring-cyan-500 w-3.5 h-3.5">
                    <span class="text-[11px] text-slate-700">{{ __('Update password, profile & router for existing customers') }}</span>
                </label>
            </div>

            <!-- Modal Footer -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-between">
                <button type="button" 
                        @click="mikrotikImportModal.open = false" 
                        :disabled="mikrotikImportModal.loading"
                        class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition">
                    {{ __('Cancel') }}
                </button>
                <button type="button" 
                        @click="submitMikrotikImport()" 
                        :disabled="mikrotikImportModal.loading || !mikrotikImportModal.router_id || mikrotikImportModal.previewing"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-file-import text-xs" :class="{'fa-spin': mikrotikImportModal.loading}"></i>
                    <span x-text="mikrotikImportModal.loading ? i18n.importingRecords : i18n.startImportToDatabase"></span>
                </button>
            </div>
        </div>
    </div>


