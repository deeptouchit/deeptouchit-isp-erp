@extends('owner.layouts.app')

@section('page-title', 'Tenant Prepaid Wallets & Advance Ledger')

@section('content')
<div class="space-y-3" x-data="{
    walletModalOpen: false,
    selectedTenantId: '',
    selectedTenantName: '',
    selectedBalance: '',
    activeMenu: null,
    menuPos: {},

    openWalletAdjust(tenantId, tenantName, balance) {
        this.selectedTenantId = tenantId;
        this.selectedTenantName = tenantName;
        this.selectedBalance = balance;
        this.walletModalOpen = true;
    },

    toggleMenu(id, event) {
        if (this.activeMenu === id) { this.activeMenu = null; return; }
        const rect = event.currentTarget.getBoundingClientRect();
        const top = Math.round(rect.bottom) + 2;
        const above = top + 150 > window.innerHeight;
        this.menuPos = {
            top: above ? 'auto' : `${top}px`,
            bottom: above ? `${Math.max(10, window.innerHeight - Math.round(rect.top) + 2)}px` : 'auto',
            right: `${Math.max(10, window.innerWidth - rect.right)}px`,
            left: 'auto'
        };
        this.activeMenu = id;
    }
}">

    <!-- Compact Page Header Card (Mobile Header Card Rule) -->
    <div class="bg-white rounded-md border border-slate-200/90 shadow-2xs p-[5px] sm:p-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 inline-flex items-center justify-center flex-shrink-0 text-xs">
                <i class="fas fa-wallet"></i>
            </span>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 truncate whitespace-nowrap">{{ __('Tenant Wallets') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5 flex-shrink-0">
            <a href="{{ route('owner.tenants.index') }}" class="w-full sm:w-auto h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition border border-slate-200 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-building text-[10px] text-slate-500"></i>
                <span>{{ __('ISP Tenants') }}</span>
            </a>
        </div>
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Held Credits" :value="currency($totalBalance)" icon="fa-wallet" theme="emerald" meta="All-time Advance Balances" />
        <x-owner.kpi-card title="Funded Wallets" :value="$walletsWithBalanceCount" icon="fa-coins" theme="purple" meta="Tenants with Active Balance" />
        <x-owner.kpi-card title="Total Tenant Wallets" :value="$totalWalletsCount" icon="fa-building-columns" theme="blue" meta="Provisioned Accounts" />
        <x-owner.kpi-card title="Average Balance" :value="currency($totalWalletsCount ? $totalBalance / $totalWalletsCount : 0)" icon="fa-scale-balanced" theme="cyan" />
        <x-owner.kpi-card title="Zero Balance" :value="$totalWalletsCount - $walletsWithBalanceCount" icon="fa-circle-minus" theme="amber" />
        <x-owner.kpi-card title="Ledger Entries" :value="$ledgerEntriesCount" icon="fa-list-ol" theme="slate" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.wallets.index') }}" reset-url="{{ route('owner.wallets.index') }}" form-id="owner-wallets-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i><input name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Search tenant, email or phone..." class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"></div>
            <select name="status" aria-label="Wallet tenant status" class="h-[34px] md:w-36 px-2.5 py-0 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="suspended" @selected(request('status') === 'suspended')>Suspended</option><option value="expired" @selected(request('status') === 'expired')>Expired</option></select>
            <select name="per_page" aria-label="Wallets per page" class="h-[34px] md:w-28 px-2.5 py-0 rounded-sm border border-slate-200 bg-slate-50 text-xs">@foreach([15, 20, 30, 50, 100, 250, 500] as $size)<option value="{{ $size }}" @selected(request('per_page', 15) == $size)>{{ $size }} / page</option>@endforeach</select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- Wallets Table -->
    <x-owner.table-shell
        :has-rows="$wallets->isNotEmpty()"
        empty-title="No tenant wallets found"
        empty-message="No tenant wallets match the current filters."
        empty-icon="fa-wallet"
    >
        <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-xs">ISP Tenant Wallets Ledger</h3>
            <span class="text-[11px] text-slate-500 font-mono">{{ $wallets->total() }} Records</span>
        </div>

        <x-slot:head>
                    <tr>
                        <th class="text-center">ISP Organization</th>
                        <th class="text-center">Current Balance</th>
                        <th class="text-center">Currency</th>
                        <th class="text-center">Recent Transactions</th>
                        <th class="no-sort text-center">Actions</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach($wallets as $w)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="text-left font-bold text-slate-900">
                                @if($w->tenant)
                                    <a href="{{ route('owner.tenants.show', $w->tenant) }}" class="text-blue-700 hover:underline block">
                                        {{ $w->tenant->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400 italic">Deleted Tenant</span>
                                @endif
                            </td>
                            <td class="text-right font-mono font-extrabold text-emerald-700">
                                @currency($w->balance)
                            </td>
                            <td class="text-center font-mono uppercase font-bold text-slate-500">
                                {{ $w->currency ?? $currencyCode }}
                            </td>
                            <td class="text-center text-xs">
                                <span class="text-[11px] text-slate-500 font-mono">{{ $w->transactions_count }} adjustments</span>
                            </td>
                            <td class="text-center">
                                <button type="button" @click="toggleMenu({{ $w->tenant_id }}, $event)" :aria-expanded="activeMenu === {{ $w->tenant_id }}" aria-label="Wallet actions for {{ $w->tenant->name ?? 'Tenant' }}" class="inline-flex w-7 h-7 items-center justify-center rounded-md border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                                <template x-teleport="body">
                                    <div x-show="activeMenu === {{ $w->tenant_id }}" x-cloak :style="menuPos" @click.outside="activeMenu = null" class="fixed z-50 w-40 rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-lg">
                                        <button type="button" @click="activeMenu = null; openWalletAdjust({{ $w->tenant_id }}, @js($w->tenant->name ?? 'Tenant'), '{{ $w->balance }}')" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"><i class="fas fa-plus-minus fa-fw"></i> Adjust Balance</button>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @endforeach
        </x-slot:body>

        <x-slot:pagination>
            <div>Showing {{ $wallets->firstItem() ?? 0 }} to {{ $wallets->lastItem() ?? 0 }} of {{ $wallets->total() }} Records</div>
            <div>{{ $wallets->links() }}</div>
        </x-slot:pagination>
    </x-owner.table-shell>

    <!-- Recent Adjustments Ledger -->
    <x-owner.table-shell
        :has-rows="$recentTransactions->isNotEmpty()"
        empty-title="No wallet transactions found"
        empty-message="Recent wallet transaction records will appear here."
        empty-icon="fa-list"
    >
        <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                <i class="fas fa-list text-slate-600"></i>
                <span>Recent Wallet Transactions Audit Trail</span>
            </h3>
        </div>

        <x-slot:head>
                    <tr>
                        <th class="text-center">Date</th>
                        <th class="text-center">ISP Tenant</th>
                        <th class="text-center">Type</th>
                        <th class="text-center">Amount</th>
                        <th class="text-center">Balance After</th>
                        <th class="text-center">Reason / Reference</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach($recentTransactions as $tx)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-3.5 py-2.5 border-r border-slate-200 font-mono text-[10.5px] text-slate-500 text-center">
                                {{ $tx->created_at ? $tx->created_at->format('d M, Y (h:i A)') : '—' }}
                            </td>
                            <td class="px-3.5 py-2.5 border-r border-slate-200 font-bold text-slate-900">
                                {{ $tx->tenant->name ?? 'N/A' }}
                            </td>
                            <td class="px-3.5 py-2.5 border-r border-slate-200 text-center">
                                @if($tx->type === 'credit')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[9.5px] border border-emerald-200">+ CREDIT</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold text-[9.5px] border border-rose-200">- DEBIT</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-2.5 border-r border-slate-200 font-mono font-bold text-right {{ $tx->type === 'credit' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $tx->type === 'credit' ? '+' : '-' }}@currency($tx->amount)
                            </td>
                            <td class="px-3.5 py-2.5 border-r border-slate-200 font-mono font-bold text-right text-slate-800">
                                @currency($tx->balance_after)
                            </td>
                            <td class="px-3.5 py-2.5 border-r border-slate-200 text-slate-600">
                                {{ $tx->description }} <span class="text-slate-400 font-mono text-[10px]">({{ $tx->reference }})</span>
                            </td>
                        </tr>
                    @endforeach
        </x-slot:body>
    </x-owner.table-shell>

    <!-- Modal for Wallet Adjustment -->
    <div x-show="walletModalOpen" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
         x-cloak>
        
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden text-xs"
             @click.outside="walletModalOpen = false">
            
            <form :action="'{{ url('owner/wallets') }}/' + selectedTenantId + '/adjust'" method="POST">
                @csrf

                <div class="p-4 bg-purple-50/70 border-b border-purple-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-purple-600 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-xs">Adjust Prepaid Wallet Balance</h3>
                            <p class="text-[11px] text-purple-700 font-semibold" x-text="selectedTenantName"></p>
                        </div>
                    </div>
                    <button type="button" @click="walletModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-3.5">
                    <div>
                        <span class="text-[10.5px] font-semibold text-slate-600 block mb-1">Current Balance:</span>
                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-emerald-700 font-mono font-extrabold text-sm" x-text="'{{ $currencySymbol }} ' + Number(selectedBalance || 0).toLocaleString()">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Adjustment Type *</label>
                        <select name="type" required class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold focus:ring-1 focus:ring-purple-500">
                            <option value="credit">Credit (+) Deposit into Wallet</option>
                            <option value="debit">Debit (-) Withdraw / Charge from Wallet</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Amount ({{ $currencySymbol ?? '৳' }}) *</label>
                        <input type="number" step="0.01" name="amount" required placeholder="e.g. 1000" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs font-mono font-bold focus:ring-1 focus:ring-purple-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Reason / Reference Note *</label>
                        <input type="text" name="description" required placeholder="e.g. Advance cash deposit / OTC waiver" class="w-full px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-purple-500">
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="walletModalOpen = false" class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fas fa-check"></i>
                        <span>Apply Adjustment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
