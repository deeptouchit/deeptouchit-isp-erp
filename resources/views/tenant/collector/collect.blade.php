@extends('tenant.layouts.app')

@section('title', (isset($due, $requestKey) ? (__('Customer Details')) : (isset($customer) ? (__('Collect Bill') . ' • ' . ($customer->customer_id ?: $customer->username)) : __('Collect Bill'))))

@push('styles')
@if(!isset($due, $requestKey))
<style>
    @media print {
        .no-print { display: none !important; }
    }
</style>
@endif
@endpush

@if(!isset($due, $requestKey) && isset($customer))
@php
    $currencySymbol = $currencySymbol ?? ($tenant?->currency_symbol ?? '৳');
    $recentPayments = $recentPayments ?? collect();
    $returnInfo = $returnInfo ?? ['key' => 'due-customers', 'url' => route('tenant.collector.due-customers'), 'label' => __('Due List')];
    $targetInvoice = $targetInvoice ?? null;
    $monthlyRate = (float) ($customer->monthly_bill ?? ($customer->package?->price ?? 0));
    $totalDue = (float) ($customer->due_amount ?? 0);
    $defaultAmount = $targetInvoice ? (float) $targetInvoice->due_amount : ($totalDue > 0 ? $totalDue : $monthlyRate);
    $expiryFormatted = $customer->expiry_date ? \Carbon\Carbon::parse($customer->expiry_date)->format('d M Y') : __('Not Set');
    $expiryIso = $customer->expiry_date ? \Carbon\Carbon::parse($customer->expiry_date)->format('Y-m-d') : '';
    $coverageName = (is_object($customer->zone) ? ($customer->zone->name ?? '') : ($customer->getRawOriginal('zone') ?: $customer->zone))
        ?: ($customer->coverageZone?->name ?: '—');
    $statusBadge = match (strtolower((string) ($customer->status ?? 'active'))) {
        'active' => ['label' => __('Active'), 'class' => 'text-emerald-700', 'icon_cls' => 'border-emerald-200 bg-emerald-50 text-emerald-600'],
        'expired' => ['label' => __('Expired'), 'class' => 'text-rose-700', 'icon_cls' => 'border-rose-200 bg-rose-50 text-rose-600'],
        'due', 'suspended' => ['label' => __('Due'), 'class' => 'text-amber-700', 'icon_cls' => 'border-amber-200 bg-amber-50 text-amber-600'],
        default => ['label' => __(ucfirst((string) ($customer->status ?? 'Active'))), 'class' => 'text-slate-700', 'icon_cls' => 'border-slate-200 bg-slate-50 text-slate-600'],
    };
    $hasPhone = !empty($customer->phone);
    if ($hasPhone) {
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $customer->phone);
        $intlPhone = str_starts_with($cleanPhone, '0') ? '88' . $cleanPhone : $cleanPhone;
        $waMsg = rawurlencode("Dear Customer ({$customer->username}), your internet bill due is " . number_format($totalDue, 2) . ". Please pay your bill to keep your internet active. Thank you - " . ($tenant->company_name ?? 'ISP'));
    }
@endphp
@endif

@section('content')
@if(isset($due, $requestKey))
<div class="max-w-4xl mx-auto space-y-4" x-data="collectorCustomerStatus()" x-init="start()">
    <div class="rounded-xl border border-slate-200 bg-white p-3 flex items-center gap-2 shadow-xs">
        <a href="{{ route('tenant.customers.index') }}" aria-label="{{ __('Assigned Customers') }}" class="w-8 h-8 rounded-lg bg-slate-100 inline-flex items-center justify-center text-slate-700"><i class="fas fa-arrow-left" aria-hidden="true"></i></a>
        <h1 class="text-sm font-bold text-slate-800">{{ $customer->name }}</h1>
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-semibold border"
              :class="online ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'">
            <span class="w-1.5 h-1.5 rounded-full" :class="online ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
            <span x-text="online ? @js(__('Online')) : @js(__('Offline'))">{{ ($customer->is_online ?? false) ? __('Online') : __('Offline') }}</span>
        </span>
    </div>
    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs">
        @foreach([['Customer ID', $customer->customer_id], ['Phone', $customer->phone], ['PPPoE', $customer->username], ['Zone / Area', $customer->zone], ['Package Profile', $customer->package_display_name], ['Status', ucfirst($customer->status)], ['Expiry Date', optional($customer->expiry_date)->format('d M Y')]] as [$label, $value])
            <div>
                <dt class="text-xs text-slate-500">{{ __($label) }}</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800 break-words">{{ $value ?: __('N/A') }}</dd>
            </div>
        @endforeach
        <div>
            <dt class="text-xs text-slate-500">{{ __('Due Amount') }}</dt>
            <dd class="mt-1 text-sm font-bold font-mono text-slate-800">@currency($due)</dd>
        </div>
    </dl>
    @if($due > 0)
        <form method="POST" action="{{ route('tenant.customers.pay-bill', $customer->id) }}" x-data="{ sending: false }" @submit="sending = true"
              class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
            @csrf
            <h2 class="text-sm font-bold text-slate-800">{{ __('Collect Cash') }}</h2>
            <input type="hidden" name="request_key" value="{{ old('request_key', $requestKey) }}">
            <input type="hidden" name="payment_method" value="cash">
            <div>
                <label for="collector-amount" class="block text-xs font-medium text-slate-700 mb-1">{{ __('Amount') }}</label>
                <input id="collector-amount" name="amount" type="number" inputmode="decimal" min="0.01" max="{{ $due }}" step="0.01" required value="{{ old('amount', $due) }}"
                       class="w-full sm:max-w-xs rounded-lg border px-3 py-1.5 text-xs focus:bg-white focus:border-cyan-500 @error('amount') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 @else bg-slate-50 border-slate-200 @enderror">
                @error('amount') <p role="alert" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                @error('request_key') <p role="alert" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-center">
                <button type="submit" :disabled="sending" class="rounded-lg bg-cyan-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-cyan-700 disabled:opacity-50">{{ __('Record Cash Payment') }}</button>
            </div>
        </form>
    @else
        <div class="rounded-lg border border-slate-200 bg-white p-4 text-xs text-slate-600">{{ __('No outstanding balance.') }}</div>
    @endif
</div>
@elseif(!isset($customer))
@php
    $returnInfo = $returnInfo ?? ['key' => 'due-customers', 'url' => route('tenant.collector.due-customers'), 'label' => __('Due List')];
    $search = $search ?? '';
    $perPage = $perPage ?? 20;
@endphp
<div class="space-y-3" x-data="collectCustomerPicker(@js($search))">
    {{-- 1. Compact Header Card (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ $returnInfo['url'] }}"
               class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition flex-shrink-0"
               title="{{ $returnInfo['label'] }}">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
            </a>
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-cash-register" aria-hidden="true"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate whitespace-nowrap">
                {{ __('Collect Bill') }}
            </h1>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ $returnInfo['url'] }}"
               class="h-[32px] sm:h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-list text-[11px]" aria-hidden="true"></i>
                <span class="truncate">{{ $returnInfo['label'] }}</span>
            </a>
        </div>
    </div>

    {{-- 2. Compact Filter & Search Toolbar (AGENTS.md Section 5) --}}
    <div class="bg-white p-2.5 rounded-md border border-slate-200 shadow-2xs">
        <form id="collectPickerForm"
              method="GET"
              action="{{ route('tenant.collector.collect-index') }}"
              @submit.prevent="fetchNow()"
              class="flex flex-col md:flex-row md:items-center gap-2">
            <input type="hidden" name="return_to" value="{{ $returnInfo['key'] }}">

            <div class="relative flex-1 min-w-0">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none"
                   :class="search ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <input type="search"
                       id="collectPickerSearch"
                       name="search"
                       value="{{ $search }}"
                       x-model="search"
                       @input.debounce.280ms="fetchNow()"
                       autofocus
                       aria-label="{{ __('Search subscriber') }}"
                       placeholder="{{ __('Search by ID, Name, Mobile, Area or Package...') }}"
                       class="w-full h-[34px] pl-8 pr-8 bg-slate-50 border border-slate-200 rounded-md text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <button type="button"
                        x-show="search"
                        x-cloak
                        @click="clearSearch()"
                        aria-label="{{ __('Clear search') }}"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer">
                    <i class="fas fa-times-circle" aria-hidden="true"></i>
                </button>
            </div>

            <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
                <select name="per_page"
                        aria-label="{{ __('Rows per page') }}"
                        @change="fetchNow()"
                        class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-md text-xs font-medium text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    @foreach([10, 20, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) $perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>

                <button type="submit"
                        class="h-[34px] px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-filter text-[11px]" aria-hidden="true"></i>
                    <span>{{ __('Filter') }}</span>
                </button>

                <a href="{{ route('tenant.collector.collect-index', ['return_to' => $returnInfo['key']]) }}"
                   class="h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-md text-xs font-semibold transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-rotate-left text-[11px]" aria-hidden="true"></i>
                    <span>{{ __('Reset') }}</span>
                </a>
            </div>
        </form>
    </div>

    {{-- 3. Compact Subscriber Table Card (AGENTS.md Section 6) --}}
    <div id="collectPickerTableCard" class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center no-sort">#</th>
                        <th class="text-center">{{ __('ID') }}</th>
                        <th class="text-center">{{ __('Name') }}</th>
                        <th class="text-center">{{ __('Mobile') }}</th>
                        <th class="text-center">{{ __('Area') }}</th>
                        <th class="text-center">{{ __('Package') }}</th>
                        <th class="text-center">{{ __('Amount') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $idx => $c)
                        @php
                            $rowId = $c->customer_id ?: ('CUST-' . $c->id);
                            $rowName = $c->name ?: ($c->username ?: __('Unknown'));
                            $rowArea = $c->display_area ?? '—';
                            $rowPackage = $c->display_package ?? '—';
                            $dueAmt = (float) ($c->due_amount ?? 0);
                            $displayAmount = (float) ($c->display_amount ?? ($dueAmt > 0 ? $dueAmt : ($c->monthly_bill ?? 0)));
                            $collectUrl = route('tenant.collector.collect-page', ['customer' => $c->id, 'return_to' => $returnInfo['key']]);
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">
                                {{ ($customers->firstItem() ?? 1) + $idx }}
                            </td>
                            <td class="text-center font-mono font-semibold text-cyan-800 whitespace-nowrap">
                                {{ $rowId }}
                            </td>
                            <td class="text-left font-semibold text-slate-900 whitespace-nowrap">
                                <a href="{{ $collectUrl }}" class="hover:text-cyan-700 hover:underline">{{ $rowName }}</a>
                            </td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">
                                {{ $c->phone ?: '—' }}
                            </td>
                            <td class="text-left text-slate-700 whitespace-nowrap">
                                {{ $rowArea }}
                            </td>
                            <td class="text-left text-slate-700 whitespace-nowrap">
                                {{ $rowPackage }}
                            </td>
                            <td class="text-right font-mono font-bold whitespace-nowrap {{ $dueAmt > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                @currency($displayAmount)
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <a href="{{ $collectUrl }}"
                                   class="px-2.5 py-1 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center gap-1 whitespace-nowrap transition">
                                    <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                    <span>{{ __('Collect') }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-record-row">
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                <i class="fas fa-user-slash text-slate-300 text-base mb-1 block" aria-hidden="true"></i>
                                <span>{{ __('No matching subscribers found.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/50">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@else
<div class="space-y-3" x-data="billingTerminal()">

    {{-- 1. COMPACT HEADER CARD (AGENTS.md Rule 3 & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ $returnInfo['url'] }}"
               class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition flex-shrink-0"
               title="{{ $returnInfo['label'] }}">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-cash-register"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">
                {{ __('Collect Bill') }} — {{ $customer->customer_id ?: $customer->username }}
            </h1>
        </div>

        <div class="grid {{ $hasPhone ? 'grid-cols-3' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            @if($hasPhone)
                <a href="tel:{{ $customer->phone }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-phone text-emerald-600 text-[11px]"></i>
                    <span class="truncate">{{ __('Call') }}</span>
                </a>
                <a href="https://wa.me/{{ $intlPhone }}?text={{ $waMsg }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-emerald-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fab fa-whatsapp text-emerald-600 text-xs"></i>
                    <span class="truncate">{{ __('WhatsApp') }}</span>
                </a>
            @endif
            <a href="{{ $returnInfo['url'] }}"
               class="h-[32px] sm:h-[34px] px-2 sm:px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-list text-[11px]"></i>
                <span class="truncate">{{ $returnInfo['label'] }}</span>
            </a>
        </div>
    </div>

    {{-- 2. GLOBAL 6-CARD KPI STRIP (AGENTS.md Rule 4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Due') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block truncate">@currency($totalDue)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Monthly Rate') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block truncate">@currency($monthlyRate)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Status') }}</span>
                <span class="text-[12px] font-bold {{ $statusBadge['class'] }} leading-tight block truncate">{{ $statusBadge['label'] }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ $statusBadge['icon_cls'] }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-dot"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Current Expiry') }}</span>
                <span class="text-[12px] font-bold font-mono {{ $customer->status === 'expired' ? 'text-rose-700' : 'text-slate-700' }} leading-tight block truncate">{{ $expiryFormatted }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('New Expiry') }}</span>
                <span class="text-[12px] font-bold font-mono text-emerald-700 leading-tight block truncate" x-text="calcNewExpiry()">{{ $expiryFormatted }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Package') }}</span>
                <span class="text-[12px] font-bold text-indigo-700 leading-tight block truncate">{{ $customer->package_display_name ?: __('Not Set') }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-gauge-high"></i>
            </div>
        </div>
    </div>

    {{-- ALERTS --}}
    @if(session('success'))
        <div class="p-2.5 sm:p-3 bg-emerald-50 border border-emerald-200 rounded-md text-xs text-emerald-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fas fa-circle-check text-emerald-600 text-sm flex-shrink-0"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            @if(session('payment_success_id'))
                <a href="{{ route('tenant.collector.receipt', session('payment_success_id')) }}"
                   target="_blank"
                   class="h-[32px] px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-print text-[11px]"></i>
                    <span>{{ __('Print Thermal Slip') }}</span>
                </a>
            @endif
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="p-2.5 sm:p-3 bg-rose-50 border border-rose-200 rounded-md text-xs text-rose-800 flex items-start gap-2 shadow-2xs">
            <i class="fas fa-circle-exclamation text-rose-600 text-sm mt-0.5 flex-shrink-0"></i>
            <div class="space-y-0.5">
                @if(session('error'))
                    <p class="font-medium">{{ session('error') }}</p>
                @endif
                @foreach($errors->all() as $err)
                    <p class="font-medium">{{ $err }}</p>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 3. MOBILE-FIRST 2-COLUMN WORKSPACE (Payment First on Mobile, Side-by-Side on Desktop) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

        {{-- PAYMENT CHECKOUT FORM (Order 1 on Mobile, Right 7 cols on Desktop) --}}
        <div class="lg:col-span-7 lg:order-2 order-1">
            <form action="{{ route('tenant.collector.collect-bill') }}"
                  method="POST"
                  @submit="submitting = true"
                  class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                <input type="hidden" name="return_to" value="{{ $returnInfo['key'] }}">
                @if($targetInvoice)
                    <input type="hidden" name="invoice_id" value="{{ $targetInvoice->id }}">
                @endif
                <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="extend_validity" :value="extendValidity ? '1' : '0'">
                <input type="hidden" name="months" :value="extendValidity ? months : 1">

                <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-200 flex items-center justify-center text-[11px] flex-shrink-0">
                            <i class="fas fa-money-bill-wave"></i>
                        </span>
                        <h2 class="text-xs font-bold text-slate-800 truncate">{{ __('Payment Entry') }}</h2>
                        @if($targetInvoice)
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-mono text-[10px] font-bold whitespace-nowrap">
                                #{{ $targetInvoice->invoice_no }}
                            </span>
                        @endif
                    </div>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[11px] font-bold whitespace-nowrap"
                          x-text="formatMoney(Number(amount || 0) + Number(discount || 0))"></span>
                </div>

                <div class="p-3 sm:p-4 space-y-3.5">
                    @if(!empty($resellerSummary))
                        <div class="rounded-lg border {{ $resellerSummary['actor_is_reseller'] && $resellerSummary['available_balance'] < $resellerSummary['sample_reseller_cost'] ? 'border-rose-200 bg-rose-50/70' : 'border-violet-200 bg-violet-50/60' }} px-3 py-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-semibold text-slate-800">
                                    {{ __('Reseller') }}: <span class="text-violet-700">{{ $resellerSummary['name'] }}</span>
                                    <span class="text-slate-500 font-normal">({{ number_format($resellerSummary['commission_rate'], 0) }}%)</span>
                                </div>
                                <div class="font-mono font-bold {{ $resellerSummary['actor_is_reseller'] && $resellerSummary['available_balance'] < $resellerSummary['sample_reseller_cost'] ? 'text-rose-700' : 'text-slate-800' }}">
                                    {{ __('Wallet') }}: @currency($resellerSummary['available_balance'])
                                </div>
                            </div>
                            <div class="mt-1 text-[11px] text-slate-600">
                                @if($resellerSummary['actor_is_reseller'])
                                    {{ __('Estimated Wallet Debit') }}: <span class="font-mono font-semibold text-slate-800">@currency($resellerSummary['sample_reseller_cost'])</span>
                                    @if($resellerSummary['available_balance'] < $resellerSummary['sample_reseller_cost'])
                                        <span class="ml-1.5 font-semibold text-rose-700">— {{ __('Insufficient wallet balance. Recharge required.') }}</span>
                                    @endif
                                @else
                                    {{ __('Direct ISP Collection') }}: {{ __('Reseller wallet will be credited') }}
                                    <span class="font-mono font-semibold text-emerald-700">@currency($resellerSummary['sample_commission'])</span>
                                    {{ __('commission') }}.
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Quick Amount Presets --}}
                    <div>
                        <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                            {{ __('Quick Amount Presets') }}
                        </span>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <button type="button"
                                    @click="selectPreset('full_due')"
                                    :class="presetType === 'full_due' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200'"
                                    class="py-1.5 px-2 rounded-lg border text-xs font-semibold transition text-center cursor-pointer flex flex-col items-center">
                                <span class="text-[9.5px] uppercase font-bold opacity-85">{{ __('Full Due') }}</span>
                                <span class="font-mono font-bold text-xs">@currency($totalDue)</span>
                            </button>

                            <button type="button"
                                    @click="selectPreset('1_month')"
                                    :class="presetType === '1_month' ? 'bg-cyan-600 text-white border-cyan-600 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200'"
                                    class="py-1.5 px-2 rounded-lg border text-xs font-semibold transition text-center cursor-pointer flex flex-col items-center">
                                <span class="text-[9.5px] uppercase font-bold opacity-85">{{ __('1 Month') }}</span>
                                <span class="font-mono font-bold text-xs">@currency($monthlyRate)</span>
                            </button>

                            <button type="button"
                                    @click="selectPreset('2_months')"
                                    :class="presetType === '2_months' ? 'bg-cyan-600 text-white border-cyan-600 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200'"
                                    class="py-1.5 px-2 rounded-lg border text-xs font-semibold transition text-center cursor-pointer flex flex-col items-center">
                                <span class="text-[9.5px] uppercase font-bold opacity-85">{{ __('2 Months') }}</span>
                                <span class="font-mono font-bold text-xs">@currency($monthlyRate * 2)</span>
                            </button>

                            <button type="button"
                                    @click="selectPreset('3_months')"
                                    :class="presetType === '3_months' ? 'bg-cyan-600 text-white border-cyan-600 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-200'"
                                    class="py-1.5 px-2 rounded-lg border text-xs font-semibold transition text-center cursor-pointer flex flex-col items-center">
                                <span class="text-[9.5px] uppercase font-bold opacity-85">{{ __('3 Months') }}</span>
                                <span class="font-mono font-bold text-xs">@currency($monthlyRate * 3)</span>
                            </button>
                        </div>
                    </div>

                    {{-- Core Form Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        <div class="sm:col-span-2 md:col-span-1">
                            <label for="collect_amount" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('Collection Amount') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center h-[36px] bg-slate-50 border border-slate-200 rounded-lg overflow-hidden focus-within:bg-white focus-within:border-cyan-500 transition">
                                <span class="px-2.5 h-full flex items-center bg-slate-100 border-r border-slate-200 font-mono font-bold text-[11px] text-slate-600 flex-shrink-0 select-none">{{ $currencySymbol }}</span>
                                <input id="collect_amount"
                                       type="number"
                                       name="amount"
                                       x-model="amount"
                                       @input="presetType = 'custom'"
                                       step="0.01"
                                       min="0.01"
                                       required
                                       class="flex-1 min-w-0 h-full px-2.5 bg-transparent border-0 text-sm font-bold font-mono text-slate-900 focus:outline-hidden">
                            </div>
                        </div>

                        <div>
                            <label for="collect_validity" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('Extend Validity') }}
                            </label>
                            <select id="collect_validity"
                                    x-model="validityChoice"
                                    @change="onValidityChange()"
                                    class="w-full h-[36px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="0">{{ __('Due Only (No Extension)') }}</option>
                                <option value="1">{{ __('1 Month (+30 Days)') }}</option>
                                <option value="2">{{ __('2 Months (+60 Days)') }}</option>
                                <option value="3">{{ __('3 Months (+90 Days)') }}</option>
                                <option value="6">{{ __('6 Months (+180 Days)') }}</option>
                                <option value="12">{{ __('12 Months (1 Year)') }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="collect_method" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('Payment Method') }} <span class="text-rose-500">*</span>
                            </label>
                            <select id="collect_method"
                                    name="payment_method"
                                    x-model="paymentMethod"
                                    required
                                    class="w-full h-[36px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                                <option value="cash">{{ __('Cash in Hand') }}</option>
                                <option value="bkash">{{ __('bKash') }}</option>
                                <option value="nagad">{{ __('Nagad') }}</option>
                                <option value="rocket">{{ __('Rocket') }}</option>
                                <option value="bank">{{ __('Bank Deposit') }}</option>
                                <option value="pos">{{ __('POS Terminal') }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="collect_discount" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('Discount / Waiver') }}
                            </label>
                            <input id="collect_discount"
                                   type="number"
                                   name="discount"
                                   x-model="discount"
                                   step="0.01"
                                   min="0"
                                   placeholder="0.00"
                                   class="w-full h-[36px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        </div>

                        <div>
                            <label for="collect_trx" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('TrxID / Ref No') }}
                            </label>
                            <input id="collect_trx"
                                   type="text"
                                   name="trx_id"
                                   x-model="trxId"
                                   placeholder="e.g. 9J83KL41N"
                                   class="w-full h-[36px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        </div>

                        <div class="sm:col-span-2 md:col-span-1">
                            <label for="collect_notes" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                {{ __('Collection Note') }}
                            </label>
                            <input id="collect_notes"
                                   type="text"
                                   name="notes"
                                   placeholder="{{ __('Optional note...') }}"
                                   class="w-full h-[36px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        </div>
                    </div>

                    {{-- Compact Automation Toggles --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                        <input type="hidden" name="reactivate_line" value="0">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox"
                                   name="reactivate_line"
                                   value="1"
                                   checked
                                   class="w-4 h-4 rounded text-cyan-600 focus:ring-cyan-500 border-slate-300 flex-shrink-0">
                            <span class="font-semibold">{{ __('Auto-Reactivate MikroTik Line') }}</span>
                        </label>

                        <input type="hidden" name="send_sms" value="0">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-700">
                            <input type="checkbox"
                                   name="send_sms"
                                   value="1"
                                   checked
                                   class="w-4 h-4 rounded text-cyan-600 focus:ring-cyan-500 border-slate-300 flex-shrink-0">
                            <span class="font-semibold">{{ __('Send Instant SMS Receipt') }}</span>
                        </label>
                    </div>

                    {{-- Invoice Summary Box --}}
                    <div class="rounded-lg border border-slate-200 bg-slate-50/70 overflow-hidden">
                        <div class="px-3 py-1.5 bg-slate-100/80 border-b border-slate-200 flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600">{{ __('Invoice Summary') }}</span>
                            <span class="text-[10px] font-mono font-semibold text-slate-500"
                                  x-text="extendValidity ? (months + ' ' + @js(__('Month(s)'))) : @js(__('Due Settlement'))"></span>
                        </div>
                        <div class="p-3 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">{{ __('Billable Amount') }}</span>
                                <span class="font-mono font-semibold text-slate-800" x-text="formatMoney(calcTargetBill())"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">{{ __('Collection Amount') }}</span>
                                <span class="font-mono font-semibold text-slate-900" x-text="formatMoney(amount)"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="Number(discount || 0) > 0" x-cloak>
                                <span class="text-slate-600">{{ __('Discount / Waiver') }}</span>
                                <span class="font-mono font-semibold text-amber-600" x-text="'- ' + formatMoney(discount)"></span>
                            </div>
                            <div class="pt-1.5 border-t border-dashed border-slate-300 flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ __('Total Credit') }}</span>
                                <span class="font-mono font-bold text-sm text-slate-900" x-text="formatMoney(Number(amount || 0) + Number(discount || 0))"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="calcAdvanceCredit() > 0" x-cloak>
                                <span class="font-semibold text-cyan-700">{{ __('Advance Wallet Credit') }}</span>
                                <span class="font-mono font-bold text-cyan-700" x-text="formatMoney(calcAdvanceCredit())"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-700">{{ __('Remaining Due') }}</span>
                                <span class="font-mono font-bold text-sm"
                                      :class="calcRemainingDue() > 0 ? 'text-rose-600' : 'text-emerald-600'"
                                      x-text="formatMoney(calcRemainingDue())"></span>
                            </div>
                            @if(!empty($resellerSummary))
                                <div class="pt-1.5 border-t border-dashed border-slate-300 space-y-1">
                                    @if($resellerSummary['actor_is_reseller'])
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-600">{{ __('Reseller Commission') }} ({{ number_format($resellerSummary['commission_rate'], 0) }}%)</span>
                                            <span class="font-mono font-semibold text-violet-700" x-text="formatMoney(calcResellerCommission())"></span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="font-semibold text-slate-700">{{ __('Wallet Debit (Net Cost)') }}</span>
                                            <span class="font-mono font-bold text-sm"
                                                  :class="hasInsufficientResellerWallet() ? 'text-rose-600' : 'text-slate-900'"
                                                  x-text="formatMoney(calcResellerNetCost())"></span>
                                        </div>
                                    @else
                                        <div class="flex items-center justify-between">
                                            <span class="font-semibold text-slate-700">{{ __('Reseller Commission Credit') }} ({{ number_format($resellerSummary['commission_rate'], 0) }}%)</span>
                                            <span class="font-mono font-bold text-sm text-emerald-600" x-text="formatMoney(calcResellerCommission())"></span>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Submit Footer --}}
                    <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2 pt-0.5">
                        <a href="{{ $returnInfo['url'] }}"
                           class="h-[36px] px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs inline-flex items-center justify-center transition whitespace-nowrap">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit"
                                :disabled="submitting"
                                class="h-[36px] px-4 sm:px-5 rounded-lg bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white font-bold text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                            <i class="fas" :class="submitting ? 'fa-circle-notch fa-spin' : 'fa-circle-check'"></i>
                            <span x-text="submitting ? @js(__('Processing...')) : @js(__('Confirm & Collect'))"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- SUBSCRIBER DETAILS & RECENT RECEIPTS (Order 2 on Mobile, Left 5 cols on Desktop) --}}
        <div class="lg:col-span-5 lg:order-1 order-2 space-y-3">

            {{-- Subscriber & Connection Info Card --}}
            <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center text-[11px] flex-shrink-0">
                            <i class="fas fa-user-check"></i>
                        </span>
                        <h2 class="text-xs font-bold text-slate-800 truncate">{{ __('Subscriber & Connection') }}</h2>
                    </div>
                    <span class="font-mono text-[11px] font-semibold text-slate-600 truncate">{{ $customer->username }}</span>
                </div>

                <div class="p-3 space-y-2">
                    <div class="flex flex-col divide-y divide-slate-100 [&>div]:py-1.5 text-[11px]">
                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-user text-indigo-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Name') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->name ?: $customer->username }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-user-shield text-slate-400 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Guardian') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->father_name ?: __('N/A') }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-mobile-alt text-slate-400 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Mobile') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            @if($customer->phone)
                                <a href="tel:{{ $customer->phone }}" class="font-bold text-blue-600 hover:underline font-mono text-right flex-1 truncate text-[11px] pl-1">
                                    {{ $customer->phone }}
                                </a>
                            @else
                                <span class="font-medium text-slate-400 text-right flex-1 truncate text-[11px] pl-1">{{ __('N/A') }}</span>
                            @endif
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-id-badge text-cyan-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Portal Login') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold font-mono text-cyan-700 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->email ?: $customer->customer_id }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-store text-rose-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Reseller') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->reseller?->name ?? __('Direct ISP') }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-map-marked-alt text-blue-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Area / Zone') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $coverageName }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-map-signs text-amber-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Sub Area') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->thana ?: ($customer->sub_zone ?: __('N/A')) }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-server text-indigo-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('MikroTik') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ $customer->router?->name ?? __('Default') }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-network-wired text-slate-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('IP / Type') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-mono font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1">
                                {{ ($customer->ip_address ?: 'Dynamic') }} · {{ strtoupper($customer->connection_type ?: 'PPPoE') }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-tachometer-alt text-cyan-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Bandwidth') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $customer->package ? ($customer->package->download_speed . '/' . $customer->package->upload_speed . ' Mbps') : ($customer->bandwidth ?: __('N/A')) }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-money-bill-wave text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Monthly Fee') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-emerald-700 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                @currency((float)($customer->monthly_bill ?? ($customer->package?->price ?? 0)))
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-credit-card text-blue-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Billing Type') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 capitalize font-mono">
                                {{ __(ucfirst($customer->billing_type ?: 'prepaid')) }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-calendar-times text-rose-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Expire Date') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-bold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ $customer->expiry_date ? \Carbon\Carbon::parse($customer->expiry_date)->format('d M Y') : __('N/A') }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-hourglass-half text-amber-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Grace Period') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <span class="font-semibold text-slate-800 text-right flex-1 truncate text-[11px] pl-1 font-mono">
                                {{ ($customer->grace_period_days ?? 0) == 1 ? __(':count Day', ['count' => 1]) : __(':count Days', ['count' => $customer->grace_period_days ?? 0]) }}
                            </span>
                        </div>

                        <div class="flex items-center leading-tight whitespace-nowrap">
                            <div class="w-[105px] flex items-center gap-1.5 text-slate-500 flex-shrink-0">
                                <i class="fas fa-shield-halved text-emerald-500 w-3.5 text-center text-[10px]"></i>
                                <span class="text-[10px] font-medium text-slate-600">{{ __('Auto-Cut') }}</span>
                            </div>
                            <span class="text-slate-400 font-bold px-1 flex-shrink-0">:</span>
                            <div class="flex-1 text-right pl-1">
                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold font-mono uppercase border inline-block {{ $customer->auto_cut_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    {{ $customer->auto_cut_enabled ? __('ENABLED') : __('DISABLED') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 bg-slate-50/80 px-2 py-1.5 rounded border border-slate-200/70">
                        <span class="text-[10px] font-semibold text-slate-500 whitespace-nowrap flex items-center gap-1">
                            <i class="fas fa-location-dot text-cyan-600 text-[10px]"></i>
                            {{ __('Address:') }}
                        </span>
                        <p class="text-[10.5px] font-normal text-slate-700 truncate flex-1" title="{{ $customer->address ?: __('No address specified.') }}">
                            {{ $customer->address ?: __('No address specified.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Recent Receipts Table Card (AGENTS.md Rule 6) --}}
            <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center text-[11px] flex-shrink-0">
                            <i class="fas fa-receipt"></i>
                        </span>
                        <h2 class="text-xs font-bold text-slate-800 truncate">{{ __('Recent Receipts') }}</h2>
                    </div>
                    <span class="text-[10px] text-slate-500 font-medium whitespace-nowrap">{{ __('Last 5') }}</span>
                </div>

                <div class="m-[3px] overflow-x-auto">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th class="text-center font-semibold">{{ __('Date') }}</th>
                                <th class="text-center font-semibold">{{ __('Method') }}</th>
                                <th class="text-center font-semibold">{{ __('Amount') }}</th>
                                <th class="w-12 text-center font-semibold no-sort">{{ __('Slip') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayments as $p)
                                <tr>
                                    <td class="text-center font-mono text-slate-600 text-xs whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($p->paid_at ?: $p->created_at)->format('d M Y') }}
                                    </td>
                                    <td class="text-center whitespace-nowrap">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-100 text-slate-700 border border-slate-200 uppercase">
                                            {{ $p->payment_method }}
                                        </span>
                                    </td>
                                    <td class="text-right font-mono font-semibold text-emerald-700 whitespace-nowrap">
                                        @currency($p->amount)
                                    </td>
                                    <td class="text-center whitespace-nowrap">
                                        <a href="{{ route('tenant.collector.receipt', $p->id) }}"
                                           target="_blank"
                                           class="w-6 h-6 rounded bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-cyan-600 border border-slate-200 inline-flex items-center justify-center text-[10px] transition"
                                           title="{{ __('Print Thermal Slip') }}">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-slate-400 text-xs">
                                        {{ __('No recent payments on record.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>
</div>
@endif
@endsection

@push('scripts')
@if(isset($due, $requestKey))
<script>
function collectorCustomerStatus() {
    return {
        online: @js((bool) ($customer->is_online ?? false)),
        timer: null,
        async refresh() {
            try {
                const response = await fetch(@js(url('reseller/customers/' . $customer->id . '/traffic')), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (response.ok) this.online = !!(await response.json()).is_online;
            } catch (error) {}
        },
        start() {
            this.refresh();
            this.timer = setInterval(() => this.refresh(), 15000);
        }
    }
}
</script>
@elseif(!isset($customer))
<script>
function collectCustomerPicker(initialSearch) {
    return {
        search: initialSearch || '',
        async fetchNow() {
            const form = document.getElementById('collectPickerForm');
            if (!form) return;
            const params = new URLSearchParams(new FormData(form));
            const url = `${form.action}?${params.toString()}`;
            try {
                const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextCard = doc.querySelector('#collectPickerTableCard');
                const curCard = document.querySelector('#collectPickerTableCard');
                if (nextCard && curCard) {
                    curCard.innerHTML = nextCard.innerHTML;
                    window.history.replaceState({}, '', url);
                }
            } catch (e) {}
        },
        clearSearch() {
            this.search = '';
            this.$nextTick(() => this.fetchNow());
        }
    };
}
</script>
@else
<script>
function billingTerminal() {
    const monthlyRate = {{ $monthlyRate }};
    const totalDue = {{ $totalDue }};
    const defaultMonths = {{ $totalDue > 0 ? max(1, (int) round($totalDue / max(1, $monthlyRate))) : 1 }};

    return {
        amount: {{ $defaultAmount }},
        discount: 0,
        months: defaultMonths,
        validityChoice: String(defaultMonths),
        extendValidity: true,
        paymentMethod: 'cash',
        trxId: '',
        presetType: '{{ $totalDue > 0 ? "full_due" : "1_month" }}',
        monthlyRate: monthlyRate,
        totalDue: totalDue,
        currentExpiryDate: @js($expiryIso),
        currencySymbol: @js($currencySymbol),
        hasReseller: @js(!empty($resellerSummary)),
        resellerCommissionRate: @js((float) ($resellerSummary['commission_rate'] ?? 0)),
        resellerAvailableBalance: @js((float) ($resellerSummary['available_balance'] ?? 0)),
        resellerVatExcluded: @js((bool) ($resellerSummary['vat_excluded'] ?? false)),
        resellerActorIsReseller: @js((bool) ($resellerSummary['actor_is_reseller'] ?? false)),
        submitting: false,

        formatMoney(val) {
            const num = Number(val || 0);
            return `${this.currencySymbol} ${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        },

        onValidityChange() {
            const val = parseInt(this.validityChoice, 10) || 0;
            if (val <= 0) {
                this.extendValidity = false;
                this.months = 1;
            } else {
                this.extendValidity = true;
                this.months = val;
            }
        },

        selectPreset(type) {
            this.presetType = type;
            this.extendValidity = true;
            if (type === 'full_due') {
                this.amount = this.totalDue > 0 ? this.totalDue : this.monthlyRate;
                this.months = Math.max(1, Math.round(this.amount / (this.monthlyRate || 1)));
            } else if (type === '1_month') {
                this.amount = this.monthlyRate;
                this.months = 1;
            } else if (type === '2_months') {
                this.amount = this.monthlyRate * 2;
                this.months = 2;
            } else if (type === '3_months') {
                this.amount = this.monthlyRate * 3;
                this.months = 3;
            }
            this.validityChoice = String(this.months);
        },

        calcTargetBill() {
            return (this.totalDue <= 0 && this.extendValidity && this.monthlyRate > 0)
                ? (this.monthlyRate * (parseInt(this.months, 10) || 1))
                : this.totalDue;
        },

        calcRemainingDue() {
            const relief = Number(this.amount || 0) + Number(this.discount || 0);
            return Math.max(0, this.calcTargetBill() - relief);
        },

        calcAdvanceCredit() {
            if (this.totalDue > 0) {
                return 0;
            }
            const payableAfterDiscount = Math.max(0, this.calcTargetBill() - Number(this.discount || 0));
            return Math.max(0, Number(this.amount || 0) - payableAfterDiscount);
        },

        calcResellerCommission() {
            if (!this.hasReseller) return 0;
            const amt = Math.max(0, Number(this.amount || 0));
            const base = (this.resellerVatExcluded && amt > 0) ? (amt / 1.05) : amt;
            return Math.round(((base * this.resellerCommissionRate) / 100) * 100) / 100;
        },

        calcResellerNetCost() {
            if (!this.hasReseller) return 0;
            const amt = Math.max(0, Number(this.amount || 0));
            return Math.max(0, Math.round((amt - this.calcResellerCommission()) * 100) / 100);
        },

        hasInsufficientResellerWallet() {
            return this.hasReseller && this.resellerActorIsReseller && this.calcResellerNetCost() > this.resellerAvailableBalance;
        },

        calcNewExpiry() {
            if (!this.extendValidity) {
                return this.currentExpiryDate
                    ? new Date(this.currentExpiryDate).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
                    : @js(__('Unchanged'));
            }
            const monthsToAdd = parseInt(this.months, 10) || 0;
            let base = new Date();
            if (this.currentExpiryDate) {
                const cur = new Date(this.currentExpiryDate);
                if (cur > base) {
                    base = cur;
                }
            }
            const newDate = new Date(base.getFullYear(), base.getMonth() + monthsToAdd, base.getDate());
            return newDate.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        }
    };
}
</script>
@endif
@endpush
