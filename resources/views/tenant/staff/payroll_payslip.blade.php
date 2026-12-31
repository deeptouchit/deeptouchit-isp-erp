<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Payslip') }} - {{ $payroll->voucher_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 24px; background: #f8fafc; color: #0f172a; font-size: 13px; }
        .no-print { max-width: 740px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #334155; cursor: pointer; font-weight: 600; font-size: 12px; text-decoration: none; }
        .btn-primary { background: #0284c7; border-color: #0284c7; color: #fff; }
        .slip { max-width: 740px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #0e4376; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { display: flex; gap: 12px; align-items: center; }
        .brand img { max-height: 48px; max-width: 120px; object-fit: contain; }
        h1 { margin: 0 0 2px; font-size: 18px; color: #0e4376; }
        .muted { color: #64748b; font-size: 11.5px; line-height: 1.4; }
        .meta-box { text-align: right; }
        .doc-title { font-size: 11px; letter-spacing: 0.08em; color: #64748b; font-weight: 700; text-transform: uppercase; }
        .voucher { font-family: monospace; font-weight: 700; font-size: 15px; color: #0f172a; margin: 2px 0; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 700; letter-spacing: 0.05em; border: 1px solid; margin-top: 4px; }
        .badge-paid { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .badge-partial { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .badge-unpaid { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
        .emp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px; margin-bottom: 16px; font-size: 12px; }
        .emp-grid div span { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 12.5px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; }
        th { background: #f1f5f9; text-align: left; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.04em; color: #334155; }
        .right { text-align: right; font-family: monospace; }
        .center { text-align: center; }
        .total td { font-weight: 700; background: #f8fafc; }
        .net td { font-weight: 700; background: #eff6ff; color: #0e4376; font-size: 13.5px; }
        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #334155; letter-spacing: 0.05em; margin: 18px 0 6px; }
        .sign { display: flex; justify-content: space-between; margin-top: 52px; text-align: center; font-size: 11.5px; color: #475569; }
        .sign div { width: 29%; border-top: 1px solid #94a3b8; padding-top: 6px; }
        .footer-note { margin-top: 18px; padding-top: 10px; border-top: 1px dashed #cbd5e1; font-size: 10.5px; color: #64748b; text-align: center; }
        @media print {
            body { padding: 0; background: #fff; }
            .no-print { display: none; }
            .slip { border: none; border-radius: 0; padding: 14px; max-width: none; }
        }
    </style>
</head>
<body>
    @php
        $monthLabel = $payroll->salary_month;
        try {
            $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $payroll->salary_month)->format('F Y');
        } catch (\Throwable) {}
        $badgeClass = $payroll->status === 'paid' ? 'badge-paid' : ($payroll->status === 'partial' ? 'badge-partial' : 'badge-unpaid');
    @endphp

    <div class="no-print">
        <a href="{{ route('tenant.staff.payroll.index', ['month' => $payroll->salary_month]) }}" class="btn">{{ __('Back') }}</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">{{ __('Print Payslip') }}</button>
    </div>

    <div class="slip">
        <div class="header">
            <div class="brand">
                @if(!empty($tenant->logo_url))
                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->company_name ?? $tenant->name }}">
                @endif
                <div>
                    <h1>{{ $tenant->company_name ?? $tenant->name }}</h1>
                    @if(!empty($tenant->address))
                        <div class="muted">{{ $tenant->address }}</div>
                    @endif
                    <div class="muted">
                        {{ $tenant->phone ?? '' }}
                        @if(!empty($tenant->email)) • {{ $tenant->email }} @endif
                    </div>
                </div>
            </div>
            <div class="meta-box">
                <div class="doc-title">{{ __('SALARY PAYSLIP') }}</div>
                <div class="voucher">{{ $payroll->voucher_no }}</div>
                <div class="muted">{{ __('Month:') }} <strong>{{ $monthLabel }}</strong></div>
                <span class="badge {{ $badgeClass }}">{{ strtoupper($payroll->status) }}</span>
            </div>
        </div>

        <div class="emp-grid">
            <div><span>{{ __('Employee:') }}</span> <strong>{{ $payroll->user?->name ?? '-' }}</strong></div>
            <div><span>{{ __('Staff ID:') }}</span> <strong style="font-family:monospace;">{{ $payroll->user?->staff_id ?: ('STF-' . str_pad((string) $payroll->user_id, 4, '0', STR_PAD_LEFT)) }}</strong></div>
            <div><span>{{ __('Designation:') }}</span> <strong>{{ $payroll->user?->designation ?: $payroll->user?->role }}</strong></div>
            <div><span>{{ __('Phone:') }}</span> <strong style="font-family:monospace;">{{ $payroll->user?->phone ?: '-' }}</strong></div>
            <div><span>{{ __('Email:') }}</span> <strong>{{ $payroll->user?->email ?: '-' }}</strong></div>
            <div><span>{{ __('Paid At:') }}</span> <strong>{{ $payroll->paid_at ? $payroll->paid_at->format('d M Y') : '-' }}</strong></div>
        </div>

        <div class="section-title">{{ __('Salary Breakdown') }}</div>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Description') }}</th>
                    <th class="right" style="width:160px;">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>{{ __('Basic Salary') }}</td><td class="right">@currency($payroll->basic_salary)</td></tr>
                <tr><td>{{ __('Monthly Allowance') }}</td><td class="right">@currency($payroll->allowance)</td></tr>
                <tr><td>{{ __('Commission / Bonus') }}</td><td class="right">@currency($payroll->commission_bonus)</td></tr>
                <tr><td>{{ __('Less: Advance Deduction') }}</td><td class="right">-@currency($payroll->advance_deduction)</td></tr>
                <tr><td>{{ __('Less: Other Deduction') }}</td><td class="right">-@currency($payroll->other_deduction)</td></tr>
                <tr class="net"><td>{{ __('Net Payable') }}</td><td class="right">@currency($payroll->net_payable)</td></tr>
                <tr><td>{{ __('Total Paid') }}</td><td class="right">@currency($payroll->paid_amount)</td></tr>
                <tr class="total"><td>{{ __('Due Amount') }}</td><td class="right">@currency($payroll->due_amount)</td></tr>
            </tbody>
        </table>

        @if($payroll->relationLoaded('payments') && $payroll->payments->count() > 0)
            <div class="section-title">{{ __('Payment History') }}</div>
            <table>
                <thead>
                    <tr>
                        <th class="center">{{ __('Date') }}</th>
                        <th class="center">{{ __('Voucher') }}</th>
                        <th class="center">{{ __('Method') }}</th>
                        <th class="center">{{ __('Reference') }}</th>
                        <th>{{ __('Paid By') }}</th>
                        <th class="right">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payroll->payments as $pmt)
                        <tr>
                            <td class="center" style="font-family:monospace;">{{ $pmt->payment_date?->format('d M Y') }}</td>
                            <td class="center" style="font-family:monospace;">{{ $pmt->voucher_no }}</td>
                            <td class="center">{{ $pmt->payment_method }}</td>
                            <td class="center">{{ $pmt->reference_no ?: '-' }}</td>
                            <td>{{ $pmt->payer?->name ?? '-' }}</td>
                            <td class="right">@currency($pmt->amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if(!empty($payroll->notes))
            <div style="margin-top:12px;font-size:12px;color:#334155;">
                <strong>{{ __('Notes') }}:</strong> {{ $payroll->notes }}
            </div>
        @endif

        <div class="sign">
            <div>{{ __('Prepared By') }}<br><span class="muted">{{ $payroll->payer?->name ?? auth()->user()?->name ?? '-' }}</span></div>
            <div>{{ __('Employee Signature') }}</div>
            <div>{{ __('Authorized Signature') }}</div>
        </div>

        <div class="footer-note">
            {{ __('Generated on :date', ['date' => now()->format('d M Y, h:i A')]) }} • {{ $tenant->company_name ?? $tenant->name }}
        </div>
    </div>
</body>
</html>
