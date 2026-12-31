<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Payslip') }} - {{ $payroll->voucher_no }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #0f172a; font-size: 13px; }
        .slip { max-width: 680px; margin: 0 auto; border: 1px solid #cbd5e1; border-radius: 8px; padding: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 1px solid #cbd5e1; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 18px; color: #0e4376; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; }
        th { background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; font-family: monospace; }
        .total td { font-weight: bold; background: #f8fafc; }
        .sign { display: flex; justify-content: space-between; margin-top: 48px; text-align: center; font-size: 12px; color: #475569; }
        .sign div { width: 30%; border-top: 1px solid #94a3b8; padding-top: 6px; }
        .no-print { text-align: center; margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 0; } .slip { border: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#0284c7;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:bold;">{{ __('Print Payslip') }}</button>
    </div>
    <div class="slip">
        <div class="header">
            <div>
                <h1>{{ $tenant->company_name ?? $tenant->name }}</h1>
                <div>{{ $tenant->address ?? '' }}</div>
                <div>{{ $tenant->phone ?? '' }}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;color:#64748b;font-weight:bold;">{{ __('SALARY PAYSLIP') }}</div>
                <div style="font-family:monospace;font-weight:bold;font-size:15px;">{{ $payroll->voucher_no }}</div>
                <div>{{ __('Month:') }} <strong>{{ $payroll->salary_month }}</strong></div>
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <strong>{{ __('Employee:') }}</strong> {{ $payroll->user?->name ?? '-' }}<br>
            <strong>{{ __('Designation:') }}</strong> {{ $payroll->user?->designation ?: $payroll->user?->role }}<br>
            <strong>{{ __('Status:') }}</strong> {{ strtoupper($payroll->status) }}
            @if($payroll->paid_at) | <strong>{{ __('Paid At:') }}</strong> {{ $payroll->paid_at->format('d M Y, h:i A') }} @endif
        </div>
        <table>
            <thead>
                <tr><th>{{ __('Description') }}</th><th class="right">{{ __('Amount') }}</th></tr>
            </thead>
            <tbody>
                <tr><td>{{ __('Basic Salary') }}</td><td class="right">@currency($payroll->basic_salary)</td></tr>
                <tr><td>{{ __('Monthly Allowance') }}</td><td class="right">@currency($payroll->allowance)</td></tr>
                <tr><td>{{ __('Commission / Bonus') }}</td><td class="right">@currency($payroll->commission_bonus)</td></tr>
                <tr><td>{{ __('Less: Advance Deduction') }}</td><td class="right">-@currency($payroll->advance_deduction)</td></tr>
                <tr><td>{{ __('Less: Other Deduction') }}</td><td class="right">-@currency($payroll->other_deduction)</td></tr>
                <tr class="total"><td>{{ __('Net Payable') }}</td><td class="right">@currency($payroll->net_payable)</td></tr>
                <tr><td>{{ __('Paid Amount') }} ({{ $payroll->payment_method }})</td><td class="right">@currency($payroll->paid_amount)</td></tr>
                <tr class="total"><td>{{ __('Due Amount') }}</td><td class="right">@currency($payroll->due_amount)</td></tr>
            </tbody>
        </table>
        @if($payroll->relationLoaded('payments') && $payroll->payments->count() > 0)
            <table style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Voucher') }}</th>
                        <th>{{ __('Method') }}</th>
                        <th>{{ __('Reference') }}</th>
                        <th class="right">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payroll->payments as $pmt)
                        <tr>
                            <td>{{ $pmt->payment_date?->format('d M Y') }}</td>
                            <td style="font-family:monospace;">{{ $pmt->voucher_no }}</td>
                            <td>{{ $pmt->payment_method }}</td>
                            <td>{{ $pmt->reference_no ?: '-' }}</td>
                            <td class="right">@currency($pmt->amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="sign">
            <div>{{ __('Prepared By') }} ({{ $payroll->payer?->name ?? '-' }})</div>
            <div>{{ __('Employee Signature') }}</div>
            <div>{{ __('Authorized Signature') }}</div>
        </div>
    </div>
</body>
</html>
