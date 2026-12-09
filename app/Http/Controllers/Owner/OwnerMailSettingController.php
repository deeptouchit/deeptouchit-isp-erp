<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Mail\SystemTestMail;
use App\Models\Setting;
use App\Models\OwnerMailTestLog;
use App\Models\OwnerMailConfigAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OwnerMailSettingController extends Controller
{
    /**
     * Display the domain mail server and SMTP configuration interface.
     */
    public function index(Request $request)
    {
        $settings = Setting::getGroup('smtp');

        foreach (config('secure_settings.keys', []) as $secureKey) {
            if (array_key_exists($secureKey, $settings) && $settings[$secureKey] !== '') {
                $settings[$secureKey] = '••••••••••••';
            }
        }

        $allowedPerPage = [15, 20, 30, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $mailTestLogs = OwnerMailTestLog::query()
            ->when($request->filled('test_status'), fn ($q) => $q->where('success', $request->test_status === 'passed'))
            ->latest('tested_at')->paginate($perPage, ['*'], 'mail_tests_page')->withQueryString();
        $mailHealth = [
            'total' => OwnerMailTestLog::count(),
            'passed' => OwnerMailTestLog::where('success', true)->count(),
            'failed' => OwnerMailTestLog::where('success', false)->count(),
            'last' => OwnerMailTestLog::latest('tested_at')->first(),
        ];
        return view('owner.mail-settings.index', compact('settings', 'mailHealth'));
    }

    public function testHistory(Request $request)
    {
        $allowedPerPage = [15, 20, 30, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $search = trim((string) $request->input('search', ''));

        $mailTestLogs = OwnerMailTestLog::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('recipient', 'like', "%{$search}%")->orWhere('host', 'like', "%{$search}%")))
            ->when($request->filled('test_status'), fn ($q) => $q->where('success', $request->test_status === 'passed'))
            ->latest('tested_at')
            ->paginate($perPage, ['*'], 'mail_tests_page')
            ->withQueryString();

        $mailHealth = [
            'total' => OwnerMailTestLog::count(),
            'passed' => OwnerMailTestLog::where('success', true)->count(),
            'failed' => OwnerMailTestLog::where('success', false)->count(),
            'last' => OwnerMailTestLog::latest('tested_at')->first(),
        ];

        return view('owner.mail-settings.test_history', compact('mailTestLogs', 'mailHealth'));
    }

    public function exportTestLogs()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Recipient', 'Host', 'Port', 'Encryption', 'Latency MS', 'Status', 'IP Address', 'Tested At']);
            OwnerMailTestLog::latest('tested_at')->chunk(200, function ($logs) use ($out) {
                foreach ($logs as $log) fputcsv($out, [$log->id, $log->recipient, $log->host, $log->port, $log->encryption, $log->latency_ms, $log->success ? 'Passed' : 'Failed', $log->ip_address, $log->tested_at]);
            });
            fclose($out);
        }, 'smtp-test-history.csv', ['Content-Type' => 'text/csv']);
    }

    public function clearTestLogs()
    {
        $count = OwnerMailTestLog::query()->delete();
        return back()->with('success', "{$count} SMTP test history records cleared.");
    }

    /**
     * Update domain SMTP server credentials and sender parameters.
     */
    public function update(Request $request)
    {
        $inputs = $request->validate([
            'mail_host' => ['required', 'string', 'max:255'],
            'mail_mailer' => ['required', Rule::in(['smtp', 'sendmail'])],
            'mail_port' => ['required', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', Rule::in(['ssl', 'tls', 'none'])],
            'mail_timeout' => ['nullable', 'integer', 'between:1,120'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'billing_email' => ['required', 'email', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:255'],
            'mail_reply_to' => ['nullable', 'email', 'max:255'],
        ]);

        $checkboxKeys = ['mail_verify_peer'];
        foreach ($checkboxKeys as $key) {
            $inputs[$key] = $request->has($key) ? '1' : '0';
        }

        $before = Setting::getGroup('smtp');
        $changedKeys = [];
        foreach ($inputs as $key => $value) {
            if (Setting::isSecureKey($key) && ($value === '' || $value === '••••••••••••')) {
                unset($inputs[$key]);
                continue;
            }
            if ((string) ($before[$key] ?? '') !== (string) $value) {
                $changedKeys[] = Setting::isSecureKey($key) ? $key . ' (credential)' : $key;
            }
            Setting::set($key, (string)$value, 'smtp', null);
        }

        if ($changedKeys !== []) {
            OwnerMailConfigAudit::create([
                'user_id' => optional($request->user())->id,
                'changed_keys' => $changedKeys,
                'ip_address' => $request->ip(),
            ]);
        }

        return back()->with('success', 'Domain mail & SMTP configuration saved successfully.');
    }

    /**
     * Send a real-time diagnostic test email using the configured domain credentials.
     */
    public function test(Request $request)
    {
        $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        $settings = Setting::getGroup('smtp');

        $startTime = microtime(true);
        $mailer = $settings['mail_mailer'] ?? 'smtp';
        $host = $settings['mail_host'] ?? 'mail.somitysoft.com';
        $port = (int)($settings['mail_port'] ?? 465);
        $encryption = $settings['mail_encryption'] ?? 'ssl';
        $username = $settings['mail_username'] ?? 'billing@somitysoft.com';
        $password = $settings['mail_password'] ?? '';
        $fromAddress = $settings['mail_from_address'] ?? $settings['billing_email'] ?? 'billing@somitysoft.com';
        $fromName = $settings['mail_from_name'] ?? 'SomitySoft Billing';

        // When connecting from this same server to somitysoft.com/mail.somitysoft.com,
        // use local loopback 'deeptouchcloud' to bypass router hairpin NAT timeout and match local SSL cert
        $connectHost = in_array(strtolower(trim($host)), ['mail.somitysoft.com', 'somitysoft.com', 'localhost', '127.0.0.1', '103.59.177.138', '103.59.177.139'])
            ? 'deeptouchcloud'
            : $host;

        $details = [
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'from_address' => $fromAddress,
            'recipient' => $request->test_email,
            'latency' => round((microtime(true) - $startTime) * 1000) . ' ms',
        ];

        try {
            $transport = $mailer === 'sendmail'
                ? config('mail.mailers.sendmail')
                : [
                    'transport' => 'smtp',
                    'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                    'host' => $connectHost,
                    'port' => $port,
                    'username' => $username ?: null,
                    'password' => $password ?: null,
                    'timeout' => max(1, min(120, (int) ($settings['mail_timeout'] ?? 15))),
                    'verify_peer' => ($settings['mail_verify_peer'] ?? '1') === '1',
                    'auto_tls' => $encryption !== 'none',
                    'require_tls' => $encryption === 'tls',
                ];
            $testMailer = Mail::build($transport);
            $testMailer->alwaysFrom($fromAddress, $fromName);
            $sent = $testMailer->to($request->test_email)->send(new SystemTestMail($details));
            if ($sent === null) {
                throw new \RuntimeException('Test email was not handed to the mail transport.');
            }
            $latency = round((microtime(true) - $startTime) * 1000);
            OwnerMailTestLog::create(['recipient' => $request->test_email, 'host' => $host, 'port' => $port, 'encryption' => $encryption, 'latency_ms' => $latency, 'success' => true, 'ip_address' => $request->ip(), 'tested_at' => now()]);

            return back()->with('success', "Mail transport accepted the test email for '{$request->test_email}'.")
                ->with('mail_test_result', array_merge($details, ['success' => true, 'latency' => $latency . ' ms']));
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $startTime) * 1000);
            report($e);
            OwnerMailTestLog::create(['recipient' => $request->test_email, 'host' => $host, 'port' => $port, 'encryption' => $encryption, 'latency_ms' => $latency, 'success' => false, 'ip_address' => $request->ip(), 'tested_at' => now()]);
            return back()->with('error', 'SMTP dispatch failed. Check the mail configuration and try again.')
                ->with('mail_test_result', array_merge($details, ['success' => false, 'latency' => $latency . ' ms']));
        }
    }
}
