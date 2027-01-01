<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Hardware Assets Statement') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 24px; font-size: 12px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 18px; }
        .meta { color: #475569; font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: center; font-size: 11px; }
        .right { text-align: right; font-family: monospace; }
        .center { text-align: center; font-family: monospace; }
        .no-print { margin-bottom: 14px; }
        @media print { .no-print { display: none; } body { margin: 10px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">{{ __('Print') }}</button>
    </div>
    <div class="header">
        <div>
            <h1>{{ $tenant->company_name ?? $tenant->name }}</h1>
            <div class="meta">{{ __('Core Server & POP Hardware Assets Statement') }}</div>
        </div>
        <div class="meta" style="text-align:right">
            <div>{{ __('Generated') }}: {{ now()->format('d M Y, h:i A') }}</div>
            <div>{{ __('Total Assets') }}: {{ $assets->sum('quantity') }}</div>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Category') }}</th>
                <th>{{ __('Brand') }}</th>
                <th>{{ __('Model') }}</th>
                <th>{{ __('Serial / IP') }}</th>
                <th>{{ __('Location') }}</th>
                <th>{{ __('Qty') }}</th>
                <th>{{ __('Valuation') }}</th>
                <th>{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $i => $a)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ $a['code'] }}</td>
                    <td>{{ $a['name'] }}</td>
                    <td class="center">{{ __($a['category_label']) }}</td>
                    <td>{{ $a['brand'] ?: '--' }}</td>
                    <td>{{ $a['model'] ?: '--' }}</td>
                    <td class="center">{{ $a['serial_or_ip'] ?: '--' }}</td>
                    <td>{{ $a['location'] ?: '--' }}</td>
                    <td class="center">{{ $a['quantity'] }}</td>
                    <td class="right">@if($a['valuation'] !== null) @currency($a['valuation']) @else -- @endif</td>
                    <td class="center">{{ strtoupper($a['status']) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="center">{{ __('No hardware assets found.') }}</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="9" class="right">{{ __('Total Valuation') }}</th>
                <th class="right">@currency($totalAssetValuation)</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
