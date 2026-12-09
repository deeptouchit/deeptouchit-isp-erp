@php
    $globalSettings = $globalSettings ?? \App\Models\Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();
    $platformBrand = (object) [
        'company_name' => $globalSettings['app_name'] ?? config('app.name', 'SomitySoft SaaS'),
        'phone' => $globalSettings['support_phone'] ?? '+880 1700-000000',
        'email' => $globalSettings['support_email'] ?? 'support@somitysoft.com',
        'address' => $globalSettings['company_address'] ?? 'Dhaka, Bangladesh',
        'logo' => $globalSettings['app_logo'] ?? null,
        'favicon' => $globalSettings['app_favicon'] ?? null,
    ];

    $rawStatus = strtolower((string) ($invoice->status ?? 'unpaid'));
    $isVoid = in_array($rawStatus, ['cancelled', 'canceled', 'void'], true);
    $statusLabel = match ($rawStatus) {
        'paid' => __('PAID'),
        'partially_paid', 'partial' => __('PARTIAL'),
        'overdue' => __('OVERDUE'),
        'cancelled', 'canceled', 'void' => __('CANCELLED'),
        default => __('UNPAID'),
    };
    $statusClass = $isVoid ? 'void' : ($rawStatus === 'paid' ? '' : 'warn');

    $cycleLabel = ucfirst((string) ($invoice->subscription?->billing_cycle ?? 'Monthly'));
    $periodStart = $invoice->period_start ? $invoice->period_start->translatedFormat('d M Y') : now()->translatedFormat('d M Y');
    $periodEnd = $invoice->period_end ? $invoice->period_end->translatedFormat('d M Y') : now()->addMonth()->translatedFormat('d M Y');
    $verifyCode = strtoupper(substr(sha1(($invoice->tenant_id ?? 0) . '|' . $invoice->invoice_no . '|' . number_format((float) $invoice->amount, 2, '.', '')), 0, 10));
@endphp

@extends('layouts.print')

@section('title', __('SaaS Subscription Invoice') . ' #' . $invoice->invoice_no)
@section('print_button_label', __('Print Invoice'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $platformBrand,
        'isVoid' => $isVoid,
        'subtitle' => $globalSettings['app_tagline'] ?? __('Multi-Tenant ISP Cloud Platform'),
        'docTitle' => __('Subscription Invoice'),
        'docNo' => $invoice->invoice_no,
        'docSub' => __('Cycle:') . ' ' . $cycleLabel,
        'docDate' => $invoice->created_at ?? now(),
        'statusLabel' => $statusLabel,
        'statusClass' => $statusClass,
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Billed To / Subscriber ISP') }}</div>
            <div class="info-row"><span>{{ __('Organization') }}</span><strong>{{ $invoice->tenant?->company_name ?? $invoice->tenant?->name ?? __('ISP Client') }}</strong></div>
            <div class="info-row"><span>{{ __('Tenant ID') }}</span><strong class="mono">#TEN-{{ str_pad((string) $invoice->tenant_id, 4, '0', STR_PAD_LEFT) }}</strong></div>
            @if($invoice->tenant?->phone)
                <div class="info-row"><span>{{ __('Phone') }}</span><strong class="mono">{{ $invoice->tenant->phone }}</strong></div>
            @endif
            @if($invoice->tenant?->email)
                <div class="info-row"><span>{{ __('Email') }}</span><strong>{{ $invoice->tenant->email }}</strong></div>
            @endif
            @if($invoice->tenant?->address)
                <div class="info-row"><span>{{ __('Address') }}</span><strong>{{ $invoice->tenant->address }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Plan & Settlement') }}</div>
            <div class="info-row"><span>{{ __('SaaS Plan') }}</span><strong>{{ $invoice->plan?->name ?? __('SaaS Standard') }}</strong></div>
            <div class="info-row"><span>{{ __('Validity') }}</span><strong class="mono">{{ $periodStart }} — {{ $periodEnd }}</strong></div>
            <div class="info-row"><span>{{ __('Due Date') }}</span><strong class="mono">{{ $invoice->due_date ? $invoice->due_date->translatedFormat('d M Y') : '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Method') }}</span><strong>{{ $invoice->payment_method ? strtoupper($invoice->payment_method) : ($rawStatus === 'paid' ? __('GATEWAY / MANUAL') : __('UNSETTLED')) }}</strong></div>
            @if($invoice->trx_id)
                <div class="info-row"><span>{{ __('TrxID') }}</span><strong class="mono">{{ $invoice->trx_id }}</strong></div>
            @endif
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th class="ctr" style="width: 44px;">#</th>
                <th>{{ __('Service & Package Details') }}</th>
                <th class="ctr">{{ __('Validity Period') }}</th>
                <th class="num">{{ __('Rate') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @if($invoice->items->isNotEmpty())
                @foreach($invoice->items as $idx => $item)
                    <tr>
                        <td class="ctr mono">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item->description }}</strong>
                            <div style="color: var(--muted); font-size: 11px;">
                                {{ __('Tier:') }} {{ $invoice->plan?->name ?? __('SaaS Standard') }} &bull; {{ __('Limit:') }} {{ number_format((int) ($invoice->plan?->customer_limit ?? 0)) }} {{ __('Subscribers') }}
                            </div>
                        </td>
                        <td class="ctr mono">{{ $periodStart }} – {{ $periodEnd }}</td>
                        <td class="num">@currency($item->unit_price)</td>
                        <td class="num">@currency($item->total_price)</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="ctr mono">1</td>
                    <td>
                        <strong>{{ __('SaaS Platform License') }} — {{ $invoice->plan?->name ?? __('Standard Tier') }}</strong>
                        <div style="color: var(--muted); font-size: 11px;">
                            {{ __('Multi-tenant ISP automation, billing & network sync') }} ({{ number_format((int) ($invoice->plan?->customer_limit ?? 0)) }} {{ __('Subscribers') }})
                        </div>
                    </td>
                    <td class="ctr mono">{{ $periodStart }} – {{ $periodEnd }}</td>
                    <td class="num">@currency($invoice->amount)</td>
                    <td class="num">@currency($invoice->amount)</td>
                </tr>
            @endif
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            <div><strong>{{ __('In Words:') }}</strong> {{ $amountInWords }}</div>
            @if($invoice->notes)
                <div style="margin-top: 3px;"><strong>{{ __('Note:') }}</strong> {{ $invoice->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Verify Code:') }} {{ $verifyCode }}</div>
            <div class="mono" style="margin-top: 2px;">{{ __('Generated at') }}: {{ now()->format('d M Y, h:i A') }}</div>
        </div>

        <div class="summary-box">
            <div class="summary-line">
                <span>{{ __('Subtotal') }}</span>
                <span class="mono">@currency($invoice->subtotal ?? $invoice->amount)</span>
            </div>
            @if(($invoice->discount ?? 0) > 0)
                <div class="summary-line">
                    <span>{{ __('Discount') }}</span>
                    <span class="mono">-@currency($invoice->discount)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Total Payable') }}</span>
                <span class="mono">@currency($invoice->amount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Paid Amount') }}</span>
                <span class="mono" style="font-weight: 700; color: #047857;">@currency($invoice->paid_amount ?? ($rawStatus === 'paid' ? $invoice->amount : 0))</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Due Amount') }}</span>
                <span class="mono" style="font-weight: 700; color: {{ ($invoice->due_amount ?? 0) > 0 ? '#b91c1c' : '#047857' }};">@currency($invoice->due_amount ?? ($rawStatus === 'paid' ? 0 : $invoice->amount))</span>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ __('Thank you for partnering with us!') }}</strong></div>
            <div>{{ __('This is a computer-generated SaaS subscription invoice.') }}</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">{{ __('Authorized Signature') }}</div>
        </div>
    </footer>
@endsection
