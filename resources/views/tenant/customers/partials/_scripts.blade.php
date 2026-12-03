@push('scripts')
<script>
function customerMasterManager() {
    return {
        i18n: {
            checking: @json(__('Checking...')),
            refreshSessions: @json(__('Refresh Sessions')),
            liveRealtimeOn: @json(__('Live Real-time: ON')),
            checkSpeedsRxTx: @json(__('Check Speeds (RX/TX)')),
            syncing: @json(__('Syncing...')),
            twoWaySmartSync: @json(__('2-Way Smart Sync')),
            enabled: @json(__('Enabled')),
            disabled: @json(__('Disabled')),
            mikrotikSecretEnabledTooltip: @json(__('MikroTik Secret: ENABLED (Click to Disable)')),
            mikrotikSecretDisabledTooltip: @json(__('MikroTik Secret: DISABLED (Click to Enable)')),
            enableSubscriber: @json(__('Enable Subscriber')),
            disableSubscriber: @json(__('Disable Subscriber')),
            client: @json(__('Client')),
            totalRxTooltip: @json(__('Total Rx: :value')),
            totalTxTooltip: @json(__('Total Tx: :value')),
            oneYear12m: @json(__('1 Year (12m)')),
            oneMonth: @json(__(':count Month', ['count' => 1])),
            nMonths: @json(__(':count Months')),
            processing: @json(__('Processing...')),
            confirmCollectPayment: @json(__('Confirm & Collect Payment')),
            detecting: @json(__('Detecting...')),
            detectingIp: @json(__('Detecting IP...')),
            pktsCount: @json(__(':count pkts')),
            hostReachable: @json(__('Host Reachable')),
            hostUnreachable: @json(__('Host Unreachable')),
            pingingHost: @json(__('Pinging Host...')),
            rePingTarget: @json(__('Re-Ping Target')),
            sendPing: @json(__('Send Ping')),
            closeWindow: @json(__('Close Window')),
            cancel: @json(__('Cancel')),
            importingSubscribers: @json(__('Importing Subscribers...')),
            executeBulkImport: @json(__('Execute Bulk Import')),
            showingCount: @json(__('Showing :count')),
            importingRecords: @json(__('Importing Records...')),
            startImportToDatabase: @json(__('Start Import to Database')),
            liveStatusSynced: @json(__('Live status synced: :count active sessions online.')),
            paymentFailed: @json(__('Payment collection failed.')),
            paymentNetworkError: @json(__('Network error while processing payment.')),
            renewalFailed: @json(__('Renewal failed.')),
            renewalNetworkError: @json(__('Network error during renewal.')),
            mikrotikToggleFailed: @json(__('Failed to toggle MikroTik state.')),
            mikrotikToggleNetworkError: @json(__('Network error toggling MikroTik status.')),
            statusToggleFailed: @json(__('Failed to toggle status.')),
            statusToggleNetworkError: @json(__('Network error while updating status.')),
            syncingCustomer: @json(__('Syncing :name to MikroTik Router...')),
            customerFallback: @json(__('customer')),
            syncMikrotikFailed: @json(__('Failed to sync to MikroTik.')),
            syncMikrotikNetworkError: @json(__('Network error syncing to MikroTik.')),
            initiatingTwoWaySync: @json(__('Initiating 2-Way Smart Sync (MikroTik <-> Software <-> FreeRADIUS)...')),
            twoWaySyncFailed: @json(__('Two-way smart sync failed.')),
            twoWaySyncNetworkError: @json(__('Network error during two-way smart sync.')),
            routerConnectFailed: @json(__('Failed to connect to router.')),
            routerPreviewNetworkError: @json(__('Network error fetching router preview.')),
            selectMikrotikRouter: @json(__('Please select a MikroTik router.')),
            importFailed: @json(__('Import failed.')),
            mikrotikImportNetworkError: @json(__('Network error during MikroTik import.')),
            confirmDeleteCustomer: @json(__("Are you sure you want to delete customer ':name'? This action cannot be undone.")),
            deleteCustomerFailed: @json(__('Failed to delete customer.')),
            deleteCustomerNetworkError: @json(__('Network error while deleting customer.')),
            confirmKickSession: @json(__("Disconnect live PPPoE session for ':name'? This will terminate active session on MikroTik.")),
            terminatingSession: @json(__('Terminating active session for :name...')),
            kickSessionFailed: @json(__('Failed to disconnect session.')),
            kickSessionNetworkError: @json(__('Network error during session disconnect.')),
            hostUnreachableMsg: @json(__('Host unreachable.')),
            pingGatewayError: @json(__('Error: Failed to communicate with router gateway.')),
            pingNetworkError: @json(__('Network error during ping test.')),
            noTerminalOutputToCopy: @json(__('No terminal output to copy.')),
            pingOutputCopied: @json(__('Ping diagnostics output copied to clipboard!')),
            copyOutputFailed: @json(__('Failed to copy output.')),
            selectValidCsv: @json(__('Please select a valid CSV file to import.')),
            startingCsvImport: @json(__('Starting CSV import & parsing...')),
            csvImportFailedCheckLog: @json(__('CSV Import failed. Please check log for errors.')),
            csvImportNetworkError: @json(__('Network or server error occurred during CSV import.')),
            bulkImportNetworkError: @json(__('Network error during bulk import.')),
            noLogsToCopy: @json(__('No logs to copy.')),
            importLogsCopied: @json(__('Import logs copied to clipboard!')),
            startingCsvExport: @json(__('Starting CSV export download...')),
            queryingActiveSessions: @json(__('Querying active PPPoE sessions from MikroTik & FreeRADIUS...')),
            liveSpeedPaused: @json(__('Live real-time speed monitoring paused.')),
            liveSpeedActive: @json(__('Real-time RX/TX monitoring active! Updating live from MikroTik...'))
        },
        currencySymbol: @json($currencySymbol ?? '৳'),
        isSyncing: false,
        activeMenu: null,
        mikrotikImportModal: {
            open: false,
            loading: false,
            previewing: false,
            router_id: '',
            default_package_id: '',
            zone_id: '',
            update_existing: false,
            preview_data: null,
            error_message: ''
        },
        menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        onlineMap: {},
        mikrotikMap: {},
        pollInterval: null,
        liveTrafficMap: {},
        loadingTrafficMap: {},
        isTrafficBatchLoading: false,
        isTableLiveStreaming: false,
        tableLiveStreamTimer: null,
        visibleCustomerIds: @json($customers->pluck('id')),
        searchQuery: @json($search ?? ''),
        searchDebounceTimer: null,
        totalMatchingRows: null,

        handleLiveSearch(val) {
            this.filterRowsOnly(val);
        },

        filterRowsOnly(val) {
            const term = (val || '').trim().toLowerCase();
            const rows = document.querySelectorAll('.saas-table tbody tr:not(.no-record-row)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = !term || text.includes(term);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            this.totalMatchingRows = term ? matchCount : null;
        },

        clearLiveSearch() {
            this.searchQuery = '';
            clearTimeout(this.searchDebounceTimer);
            const rows = document.querySelectorAll('.saas-table tbody tr:not(.no-record-row)');
            rows.forEach(row => {
                row.style.display = '';
            });
            this.totalMatchingRows = null;
            const form = document.getElementById('customerFilterForm');
            if (form) {
                const input = form.querySelector('input[name="search"]');
                if (input) input.value = '';
                form.submit();
            }
        },

        submitSearchNow() {
            clearTimeout(this.searchDebounceTimer);
            const form = document.getElementById('customerFilterForm');
            if (form) {
                form.submit();
            }
        },

        init() {
            if (this.searchQuery) {
                this.$nextTick(() => {
                    this.filterRowsOnly(this.searchQuery);
                });
            }
            // Real-time automatic session polling from MikroTik/FreeRADIUS in background
            this.pollLiveSessions(false);
            this.pollInterval = setInterval(() => {
                this.pollLiveSessions(false);
            }, 15000);

            // Auto-fetch live traffic on Online Sessions page
            if (@json($isOnlineRoute ?? false)) {
                this.$nextTick(() => {
                    this.fetchAllVisibleTraffic();
                });
            }
        },

        getOnlineStatus(username, fallback) {
            if (this.onlineMap[username] !== undefined) {
                return this.onlineMap[username];
            }
            return fallback || 'offline';
        },

        getMikrotikState(username, fallback) {
            if (this.mikrotikMap[username] !== undefined) {
                return this.mikrotikMap[username];
            }
            return fallback || 'enabled';
        },

        async pollLiveSessions(showNotification = false) {
            try {
                const res = await fetch(`{{ route('tenant.customers.sync-online') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    if (Array.isArray(data.online_usernames)) {
                        const newMap = {};
                        data.online_usernames.forEach(u => {
                            newMap[u] = 'online';
                        });
                        this.onlineMap = newMap;
                    }
                    if (data.mikrotik_status_map && typeof data.mikrotik_status_map === 'object') {
                        this.mikrotikMap = Object.assign({}, this.mikrotikMap, data.mikrotik_status_map);
                    }
                    if (showNotification) {
                        this.showToast(
                            data.degraded ? data.message : this.i18n.liveStatusSynced.replace(':count', data.active_count || 0),
                            data.degraded ? 'warning' : 'success'
                        );
                    }
                    return true;
                }
                if (showNotification) {
                    this.showToast(data.message || 'Live session sync failed. Existing status was preserved.', 'error');
                }
                return false;
            } catch (err) {
                if (showNotification) {
                    this.showToast('Live session sources could not be reached. Existing status was preserved.', 'error');
                }
                return false;
            }
        },

        toast: {
            show: false,
            message: '',
            type: 'success',
            timeout: null
        },



        payModal: {
            open: false,
            loading: false,
            customer_id: null,
            customer_code: '',
            customer_name: '',
            username: '',
            monthly_bill: 0,
            due_amount: 0,
            expiry_date: '--',
            payment_mode: 'due',
            amount: 0,
            discount: 0,
            months: 1,
            payment_method: 'cash',
            transaction_id: '',
            request_key: '',
            billing_month: @json(date("F Y")),
            notes: '',
            extend_validity: true,
            reactivate_line: true
        },

        openSinglePayModal(cust) {
            this.activeMenu = null;
            this.payModal.customer_id = cust.id;
            this.payModal.customer_code = cust.customer_id || ('CUST-' + cust.id);
            this.payModal.customer_name = cust.name;
            this.payModal.username = cust.username;
            this.payModal.monthly_bill = parseFloat(cust.monthly_bill || 0);
            this.payModal.due_amount = parseFloat(cust.due_amount || 0);
            this.payModal.expiry_date = cust.expiry_date || '--';
            this.payModal.payment_mode = (this.payModal.due_amount > 0) ? 'due' : 'advance';
            this.payModal.discount = 0;
            this.payModal.months = 1;
            this.payModal.payment_method = 'cash';
            this.payModal.transaction_id = '';
            this.payModal.request_key = (window.crypto && typeof window.crypto.randomUUID === 'function')
                ? window.crypto.randomUUID()
                : `pay-${Date.now()}-${Math.random().toString(36).slice(2)}`;
            this.payModal.billing_month = @json(date("F Y"));
            this.payModal.notes = '';
            this.payModal.extend_validity = true;
            this.payModal.reactivate_line = true;
            this.onPaymentModeChange();
            this.payModal.open = true;
        },

        onPaymentModeChange() {
            if (this.payModal.payment_mode === 'due') {
                this.payModal.amount = (this.payModal.due_amount > 0) ? this.payModal.due_amount : (this.payModal.monthly_bill > 0 ? this.payModal.monthly_bill : 0);
                this.payModal.discount = 0;
                this.payModal.months = 1;
            } else if (this.payModal.payment_mode === 'advance') {
                this.payModal.months = 1;
                this.payModal.amount = this.payModal.monthly_bill > 0 ? this.payModal.monthly_bill : 0;
                this.payModal.discount = 0;
            } else if (this.payModal.payment_mode === 'custom') {
                this.payModal.amount = (this.payModal.due_amount > 0) ? this.payModal.due_amount : (this.payModal.monthly_bill > 0 ? this.payModal.monthly_bill : 0);
            }
        },

        setAdvanceMonths(m) {
            this.payModal.months = m;
            this.payModal.amount = (this.payModal.monthly_bill * parseInt(m || 1)).toFixed(2);
        },

        async submitSinglePayment() {
            this.payModal.loading = true;
            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${this.payModal.customer_id}/pay-bill`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        payment_mode: this.payModal.payment_mode,
                        amount: this.payModal.amount,
                        discount: this.payModal.discount || 0,
                        months: this.payModal.months || 1,
                        payment_method: this.payModal.payment_method,
                        transaction_id: this.payModal.transaction_id,
                        request_key: this.payModal.request_key,
                        billing_month: this.payModal.billing_month,
                        notes: this.payModal.notes,
                        extend_validity: this.payModal.extend_validity,
                        reactivate_line: this.payModal.reactivate_line
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    this.payModal.open = false;
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    this.showToast(data.message || this.i18n.paymentFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.paymentNetworkError, 'error');
            } finally {
                this.payModal.loading = false;
            }
        },



        renewModal: {
            open: false,
            loading: false,
            id: null,
            name: '',
            monthly_bill: 0,
            expiry_date: '',
            months: 1,
            amount_paid: 0
        },

        pingModal: {
            open: false,
            loading: false,
            customerId: null,
            name: '',
            username: '',
            ip: '',
            gateway: '',
            count: 4,
            sent: 0,
            received: 0,
            loss_percent: 0,
            rtt_min: '--',
            rtt_avg: '--',
            rtt_max: '--',
            lines: [],
            success: false,
            message: ''
        },

        importModal: {
            open: false,
            loading: false,
            file: null,
            fileName: '',
            fileSize: '',
            default_router_id: '',
            default_reseller_id: '',
            duplicate_action: 'skip',
            sync_mikrotik: true,
            total_rows: 0,
            imported_count: 0,
            updated_count: 0,
            skipped_count: 0,
            errors_count: 0,
            logs: [],
            completed: false
        },

        exportModal: {
            open: false,
            preset: 'master',
            scope: @json(request('scope', '')),
            status: @json(request('status', 'all')),
            online_status: @json(request('online_status', 'all')),
            search: @json(request('search', '')),
            reseller_id: @json(request('reseller_id', '')),
            package_id: @json(request('package_id', '')),
            zone: @json(request('zone', ''))
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            if (this.toast.timeout) clearTimeout(this.toast.timeout);
            this.toast.timeout = setTimeout(() => {
                this.toast.show = false;
            }, 4000);
        },

        toggleMenu(item, event) {
            if (event && event.stopPropagation) {
                event.stopPropagation();
            }
            if (this.activeMenu && this.activeMenu.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const btn = event ? (event.currentTarget || (event.target ? event.target.closest('button') : null)) : null;
            if (!btn) return;
            const rect = btn.getBoundingClientRect();
            const dropdownHeight = 340;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        },

        openRenewModal(cust) {
            this.renewModal.id = cust.id;
            this.renewModal.name = cust.name;
            this.renewModal.monthly_bill = parseFloat(cust.monthly_bill);
            this.renewModal.expiry_date = cust.expiry_date || '--';
            this.renewModal.months = 1;
            this.renewModal.amount_paid = parseFloat(cust.monthly_bill);
            this.renewModal.open = true;
        },

        async submitRenewal() {
            this.renewModal.loading = true;
            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${this.renewModal.id}/renew`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        months: this.renewModal.months,
                        amount_paid: this.renewModal.amount_paid
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    this.renewModal.open = false;
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    this.showToast(data.message || this.i18n.renewalFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.renewalNetworkError, 'error');
            } finally {
                this.renewModal.loading = false;
            }
        },

        async toggleMikrotikState(id, username, fallback, event) {
            const btn = event ? event.currentTarget : null;
            const isCurrentlyEnabled = btn && btn.dataset.mikrotikState ? (btn.dataset.mikrotikState === 'enabled') : (fallback === 'enabled');
            const nextState = isCurrentlyEnabled ? 'disabled' : 'enabled';
            
            // Immediate In-Place Optimistic UI Update on button
            if (btn) {
                btn.dataset.mikrotikState = nextState;
                btn.title = nextState === 'enabled' ? this.i18n.mikrotikSecretEnabledTooltip : this.i18n.mikrotikSecretDisabledTooltip;
                btn.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border transition cursor-pointer shadow-2xs whitespace-nowrap ${nextState === 'enabled' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'}`;
                const dot = btn.querySelector('span:first-child');
                if (dot) dot.className = `w-1.5 h-1.5 rounded-full ${nextState === 'enabled' ? 'bg-emerald-500 ring-2 ring-emerald-300' : 'bg-rose-500'}`;
                const txt = btn.querySelector('span:last-child');
                if (txt) txt.textContent = nextState === 'enabled' ? this.i18n.enabled : this.i18n.disabled;
            }

            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${id}/toggle-mikrotik`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                } else {
                    if (btn) {
                        const prev = isCurrentlyEnabled ? 'enabled' : 'disabled';
                        btn.dataset.mikrotikState = prev;
                        btn.title = prev === 'enabled' ? this.i18n.mikrotikSecretEnabledTooltip : this.i18n.mikrotikSecretDisabledTooltip;
                        btn.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border transition cursor-pointer shadow-2xs whitespace-nowrap ${prev === 'enabled' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'}`;
                        const dot = btn.querySelector('span:first-child');
                        if (dot) dot.className = `w-1.5 h-1.5 rounded-full ${prev === 'enabled' ? 'bg-emerald-500 ring-2 ring-emerald-300' : 'bg-rose-500'}`;
                        const txt = btn.querySelector('span:last-child');
                        if (txt) txt.textContent = prev === 'enabled' ? this.i18n.enabled : this.i18n.disabled;
                    }
                    this.showToast(data.message || this.i18n.mikrotikToggleFailed, 'error');
                }
            } catch (err) {
                if (btn) {
                    const prev = isCurrentlyEnabled ? 'enabled' : 'disabled';
                    btn.dataset.mikrotikState = prev;
                    btn.title = prev === 'enabled' ? this.i18n.mikrotikSecretEnabledTooltip : this.i18n.mikrotikSecretDisabledTooltip;
                    btn.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-semibold border transition cursor-pointer shadow-2xs whitespace-nowrap ${prev === 'enabled' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'}`;
                    const dot = btn.querySelector('span:first-child');
                    if (dot) dot.className = `w-1.5 h-1.5 rounded-full ${prev === 'enabled' ? 'bg-emerald-500 ring-2 ring-emerald-300' : 'bg-rose-500'}`;
                    const txt = btn.querySelector('span:last-child');
                    if (txt) txt.textContent = prev === 'enabled' ? this.i18n.enabled : this.i18n.disabled;
                }
                this.showToast(this.i18n.mikrotikToggleNetworkError, 'error');
            }
        },

        async toggleStatus(id) {
            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    this.showToast(data.message || this.i18n.statusToggleFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.statusToggleNetworkError, 'error');
            }
        },

        async syncSingleMikrotik(id, name = '') {
            try {
                this.showToast(this.i18n.syncingCustomer.replace(':name', name || this.i18n.customerFallback), 'info');
                const res = await fetch(`{{ url('/admin/customers') }}/${id}/sync-mikrotik`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                } else {
                    this.showToast(data.message || this.i18n.syncMikrotikFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.syncMikrotikNetworkError, 'error');
            }
        },

        async syncAllMikrotik() {
            this.isSyncing = true;
            try {
                this.showToast(this.i18n.initiatingTwoWaySync, 'info');
                const res = await fetch(`{{ route('tenant.customers.two-way-sync') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 1400);
                } else {
                    this.showToast(data.message || this.i18n.twoWaySyncFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.twoWaySyncNetworkError, 'error');
            } finally {
                this.isSyncing = false;
            }
        },

        openMikrotikImportModal() {
            this.activeMenu = null;
            this.mikrotikImportModal.open = true;
            this.mikrotikImportModal.router_id = @json($allRouters->first()?->id ?? '');
            this.mikrotikImportModal.preview_data = null;
            this.mikrotikImportModal.error_message = '';
            if (this.mikrotikImportModal.router_id) {
                this.fetchRouterPreview();
            }
        },

        async fetchRouterPreview() {
            if (!this.mikrotikImportModal.router_id) return;
            this.mikrotikImportModal.previewing = true;
            this.mikrotikImportModal.error_message = '';
            this.mikrotikImportModal.preview_data = null;
            try {
                const res = await fetch(`{{ route('tenant.customers.mikrotik-import-preview') }}?router_id=${this.mikrotikImportModal.router_id}`);
                const data = await res.json();
                if (data.success) {
                    this.mikrotikImportModal.preview_data = data;
                } else {
                    this.mikrotikImportModal.error_message = data.message || this.i18n.routerConnectFailed;
                }
            } catch (err) {
                this.mikrotikImportModal.error_message = this.i18n.routerPreviewNetworkError;
            } finally {
                this.mikrotikImportModal.previewing = false;
            }
        },

        async submitMikrotikImport() {
            if (!this.mikrotikImportModal.router_id) {
                this.showToast(this.i18n.selectMikrotikRouter, 'error');
                return;
            }
            this.mikrotikImportModal.loading = true;
            try {
                const res = await fetch(`{{ route('tenant.customers.import-from-mikrotik') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        router_id: this.mikrotikImportModal.router_id,
                        default_package_id: this.mikrotikImportModal.default_package_id || null,
                        zone_id: this.mikrotikImportModal.zone_id || null,
                        update_existing: this.mikrotikImportModal.update_existing
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.mikrotikImportModal.open = false;
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    this.showToast(data.message || this.i18n.importFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.mikrotikImportNetworkError, 'error');
            } finally {
                this.mikrotikImportModal.loading = false;
            }
        },

        async confirmDelete(id, name) {
            const confirmationMessage = this.i18n.confirmDeleteCustomer.replace(':name', name);
            const confirmation = typeof window.Swal !== 'undefined'
                ? await window.Swal.fire({
                    icon: 'warning',
                    title: @json(__('Delete Subscriber')),
                    text: confirmationMessage,
                    showCancelButton: true,
                    confirmButtonText: @json(__('Delete')),
                    cancelButtonText: this.i18n.cancel,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                    focusCancel: true,
                    allowOutsideClick: false
                })
                : { isConfirmed: window.confirm(confirmationMessage) };

            if (!confirmation.isConfirmed) {
                return;
            }
            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    this.showToast(data.message || this.i18n.deleteCustomerFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.deleteCustomerNetworkError, 'error');
            }
        },

        async confirmKickSession(id, name) {
            if (!confirm(this.i18n.confirmKickSession.replace(':name', name))) {
                return;
            }
            const currentItem = this.activeMenu;
            if (currentItem && currentItem.username) {
                this.onlineMap[currentItem.username] = 'offline';
            }
            try {
                this.showToast(this.i18n.terminatingSession.replace(':name', name), 'info');
                const res = await fetch(`{{ url('/admin/customers') }}/${id}/kick-session`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message, 'success');
                    if (currentItem && currentItem.username) {
                        this.onlineMap[currentItem.username] = 'offline';
                    }
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    this.showToast(data.message || this.i18n.kickSessionFailed, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.kickSessionNetworkError, 'error');
            }
        },

        runPingTest(id, name, username) {
            this.pingModal.customerId = id;
            this.pingModal.name = name;
            this.pingModal.username = username;
            this.pingModal.ip = '';
            this.pingModal.gateway = '';
            this.pingModal.count = 4;
            this.pingModal.sent = 0;
            this.pingModal.received = 0;
            this.pingModal.loss_percent = 0;
            this.pingModal.rtt_min = '--';
            this.pingModal.rtt_avg = '--';
            this.pingModal.rtt_max = '--';
            this.pingModal.lines = [];
            this.pingModal.success = false;
            this.pingModal.message = '';
            this.pingModal.open = true;

            // Trigger real-time ping diagnostic run
            this.executePing();
        },

        async executePing() {
            if (!this.pingModal.customerId) return;
            this.pingModal.loading = true;
            this.pingModal.lines = [];
            try {
                const res = await fetch(`{{ url('/admin/customers') }}/${this.pingModal.customerId}/ping`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        count: this.pingModal.count || 4
                    })
                });
                const data = await res.json();
                if (data) {
                    this.pingModal.ip = data.ip || this.pingModal.ip;
                    this.pingModal.gateway = data.gateway || this.pingModal.gateway;
                    this.pingModal.sent = data.sent || 0;
                    this.pingModal.received = data.received || 0;
                    this.pingModal.loss_percent = data.loss_percent ?? 0;
                    this.pingModal.rtt_min = data.rtt_min || '--';
                    this.pingModal.rtt_avg = data.rtt_avg || '--';
                    this.pingModal.rtt_max = data.rtt_max || '--';
                    this.pingModal.lines = Array.isArray(data.lines) ? data.lines : [];
                    this.pingModal.success = !!data.success;
                    this.pingModal.message = data.message || '';

                    if (data.success) {
                        this.showToast(data.message, 'success');
                    } else {
                        this.showToast(data.message || this.i18n.hostUnreachableMsg, 'error');
                    }
                }
            } catch (err) {
                this.pingModal.lines = [this.i18n.pingGatewayError];
                this.showToast(this.i18n.pingNetworkError, 'error');
            } finally {
                this.pingModal.loading = false;
            }
        },

        copyPingOutput() {
            if (!this.pingModal.lines || this.pingModal.lines.length === 0) {
                this.showToast(this.i18n.noTerminalOutputToCopy, 'info');
                return;
            }
            const text = this.pingModal.lines.join('\n');
            navigator.clipboard.writeText(text).then(() => {
                this.showToast(this.i18n.pingOutputCopied, 'success');
            }).catch(() => {
                this.showToast(this.i18n.copyOutputFailed, 'error');
            });
        },

        openImportModal() {
            this.activeMenu = null;
            this.importModal.open = true;
            this.importModal.loading = false;
            this.importModal.file = null;
            this.importModal.fileName = '';
            this.importModal.fileSize = '';
            this.importModal.total_rows = 0;
            this.importModal.imported_count = 0;
            this.importModal.updated_count = 0;
            this.importModal.skipped_count = 0;
            this.importModal.errors_count = 0;
            this.importModal.logs = [];
            this.importModal.completed = false;
        },

        onImportFileSelected(event) {
            const file = event.target.files[0];
            if (file) {
                this.importModal.file = file;
                this.importModal.fileName = file.name;
                this.importModal.fileSize = (file.size / 1024).toFixed(1) + ' KB';
            }
        },

        async submitBulkImport() {
            if (!this.importModal.file) {
                this.showToast(this.i18n.selectValidCsv, 'error');
                return;
            }

            this.importModal.loading = true;
            this.importModal.logs = [this.i18n.startingCsvImport];
            this.importModal.completed = false;

            const formData = new FormData();
            formData.append('file', this.importModal.file);
            if (this.importModal.default_router_id) {
                formData.append('default_router_id', this.importModal.default_router_id);
            }
            if (this.importModal.default_reseller_id) {
                formData.append('default_reseller_id', this.importModal.default_reseller_id);
            }
            formData.append('duplicate_action', this.importModal.duplicate_action);
            formData.append('sync_mikrotik', this.importModal.sync_mikrotik ? '1' : '0');

            try {
                const res = await fetch(`{{ route('tenant.customers.import') }}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    this.importModal.total_rows = data.total_rows;
                    this.importModal.imported_count = data.imported_count;
                    this.importModal.updated_count = data.updated_count;
                    this.importModal.skipped_count = data.skipped_count;
                    this.importModal.errors_count = data.errors_count || 0;
                    this.importModal.logs = data.logs || [];
                    this.importModal.completed = true;
                    this.showToast(data.message, 'success');
                } else {
                    this.importModal.logs = data.logs || [data.message || this.i18n.importFailed];
                    this.showToast(data.message || this.i18n.csvImportFailedCheckLog, 'error');
                }
            } catch (err) {
                this.importModal.logs = [this.i18n.csvImportNetworkError];
                this.showToast(this.i18n.bulkImportNetworkError, 'error');
            } finally {
                this.importModal.loading = false;
            }
        },

        copyImportLogs() {
            if (!this.importModal.logs || this.importModal.logs.length === 0) {
                this.showToast(this.i18n.noLogsToCopy, 'info');
                return;
            }
            const text = this.importModal.logs.join('\n');
            navigator.clipboard.writeText(text).then(() => {
                this.showToast(this.i18n.importLogsCopied, 'success');
            });
        },

        openExportModal() {
            this.activeMenu = null;
            this.exportModal.open = true;
        },

        triggerExport() {
            const params = new URLSearchParams();
            params.set('preset', this.exportModal.preset);
            if (this.exportModal.scope) params.set('scope', this.exportModal.scope);
            if (this.exportModal.status && this.exportModal.status !== 'all') params.set('status', this.exportModal.status);
            if (this.exportModal.online_status && this.exportModal.online_status !== 'all') params.set('online_status', this.exportModal.online_status);
            if (this.exportModal.reseller_id) params.set('reseller_id', this.exportModal.reseller_id);
            if (this.exportModal.package_id) params.set('package_id', this.exportModal.package_id);
            if (this.exportModal.zone) params.set('zone', this.exportModal.zone);
            if (this.exportModal.search) params.set('search', this.exportModal.search);

            const url = `{{ route('tenant.customers.export') }}?` + params.toString();
            window.location.href = url;
            this.exportModal.open = false;
            this.showToast(this.i18n.startingCsvExport, 'success');
        },

        async syncOnlineSessions() {
            this.isSyncing = true;
            this.showToast(this.i18n.queryingActiveSessions, 'info');
            const synced = await this.pollLiveSessions(true);
            if (synced && @json($isOnlineRoute ?? false)) {
                await this.fetchAllVisibleTraffic();
            }
            this.isSyncing = false;
        },

        /* -------------------------------------------------------------
         * Batch & Row Real-time Traffic Query Methods
         * ----------------------------------------------------------- */
        toggleTableLiveStream() {
            if (this.isTableLiveStreaming) {
                this.stopTableLiveStream();
                this.showToast(this.i18n.liveSpeedPaused, 'info');
            } else {
                this.startTableLiveStream();
                this.showToast(this.i18n.liveSpeedActive, 'success');
            }
        },

        startTableLiveStream() {
            this.stopTableLiveStream();
            this.isTableLiveStreaming = true;
            this.fetchAllVisibleTraffic(true);
            this.tableLiveStreamTimer = setInterval(() => {
                this.fetchAllVisibleTraffic(true);
            }, 1000);
        },

        stopTableLiveStream() {
            this.isTableLiveStreaming = false;
            if (this.tableLiveStreamTimer) {
                clearInterval(this.tableLiveStreamTimer);
                this.tableLiveStreamTimer = null;
            }
        },

        async fetchAllVisibleTraffic(isSilent = false) {
            if (!this.visibleCustomerIds || this.visibleCustomerIds.length === 0) return;
            if (!isSilent) {
                this.isTrafficBatchLoading = true;
            }
            try {
                const res = await fetch(`{{ route('tenant.customers.batch-traffic') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids: this.visibleCustomerIds })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.liveTrafficMap = Object.assign({}, this.liveTrafficMap, data.data);
                }
            } catch (err) {
                // Silent catch
            } finally {
                if (!isSilent) {
                    this.isTrafficBatchLoading = false;
                }
            }
        },

        async fetchSingleRowTraffic(customerId, username) {
            this.loadingTrafficMap[customerId] = true;
            try {
                const res = await fetch(`{{ url('admin/customers') }}/${customerId}/traffic`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(r => r.json());

                if (res && res.success) {
                    this.liveTrafficMap[customerId] = res;
                }
            } catch (err) {
            } finally {
                this.loadingTrafficMap[customerId] = false;
            }
        }
    };
}
</script>
@endpush
