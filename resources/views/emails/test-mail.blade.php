@php
    $brandName = trim((string) ($appName ?? ($details['app_name'] ?? config('app.name', 'ISP Management'))));
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $brandName }} — SMTP Test Email</title>
    <style>
        body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .container { max-width: 580px; margin: 30px auto; background: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0; }
        .header { background: #1e40af; padding: 24px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.3px; }
        .header p { margin: 6px 0 0 0; font-size: 12px; color: #dbeafe; }
        .content { padding: 28px; }
        .badge { display: inline-block; background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 4px 12px; border-radius: 9999px; font-size: 11px; font-weight: 600; margin-bottom: 16px; }
        .info-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 16px; margin: 20px 0; font-size: 12px; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 8px 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .info-table tr:last-child td { border-bottom: none; }
        .info-label { color: #64748b; font-weight: 500; padding-right: 12px; white-space: nowrap; }
        .info-value { font-weight: 600; color: #0f172a; font-family: monospace; text-align: right; word-break: break-all; }
        .footer { background-color: #f8fafc; padding: 18px; text-align: center; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $brandName }}</h1>
            <p>SMTP Mail Server Diagnostic</p>
        </div>
        <div class="content">
            <span class="badge">✓ SMTP Dispatch Verified</span>
            <h2 style="font-size: 16px; margin-top: 0; color: #0f172a;">SMTP Connection Test Succeeded</h2>
            <p style="font-size: 13px; line-height: 1.6; color: #475569;">
                This email confirms that your outgoing SMTP mail server configuration is operational and ready to deliver invoices, notifications, and password reset emails.
            </p>

            <div class="info-box">
                <table class="info-table">
                    <tr>
                        <td class="info-label">SMTP Host</td>
                        <td class="info-value">{{ $details['host'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Port &amp; Encryption</td>
                        <td class="info-value">{{ $details['port'] ?? '-' }} ({{ strtoupper((string) ($details['encryption'] ?? 'none')) }})</td>
                    </tr>
                    <tr>
                        <td class="info-label">Sender Address</td>
                        <td class="info-value">{{ $details['from_address'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Recipient</td>
                        <td class="info-value">{{ $details['recipient'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Timestamp</td>
                        <td class="info-value">{{ now()->format('d M Y, h:i:s A') }}</td>
                    </tr>
                </table>
            </div>

            <p style="font-size: 12px; color: #64748b; line-height: 1.5; margin-bottom: 0;">
                If you did not initiate this test, please review your platform mail security settings immediately.
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.
        </div>
    </div>
</body>
</html>
