<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Mail\SystemTestMail;
use App\Models\Setting;
use App\Models\OwnerMailConfig;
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
        $mailConfigs = OwnerMailConfig::query()->orderByDesc('is_active')->orderBy('id')->get();
        if ($mailConfigs->isEmpty() && ! empty($settings['mail_host'])) {
            $rawSmtp = Setting::getGroup('smtp');
            OwnerMailConfig::create([
                'mail_mailer' => $rawSmtp['mail_mailer'] ?? 'smtp',
                'mail_host' => $rawSmtp['mail_host'] ?? '',
                'mail_port' => (int) ($rawSmtp['mail_port'] ?? 465),
                'mail_username' => $rawSmtp['mail_username'] ?? '',
                'mail_password' => $rawSmtp['mail_password'] ?? null,
                'mail_encryption' => $rawSmtp['mail_encryption'] ?? 'ssl',
                'mail_from_address' => $rawSmtp['mail_from_address'] ?? '',
                'mail_from_name' => $rawSmtp['mail_from_name'] ?? 'SomitySoft Billing',
                'is_active' => true,
            ]);
            $mailConfigs = OwnerMailConfig::query()->orderByDesc('is_active')->orderBy('id')->get();
        }

        return view('owner.mail-settings.index', compact('settings', 'mailHealth', 'mailConfigs'));
    }

    public function storeConfig(Request $request)
    {
        $data = $request->validate([
            'mail_mailer' => ['required', 'string', 'max:32'],
            'mail_host' => ['required', 'string', 'max:191'],
            'mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['required', 'string', 'max:191'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_encryption' => ['required', 'string', 'max:16'],
            'mail_from_address' => ['required', 'email', 'max:191'],
            'mail_from_name' => ['nullable', 'string', 'max:191'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active') || OwnerMailConfig::count() === 0;
        if ($isActive) {
            OwnerMailConfig::query()->update(['is_active' => false]);
        }

        $config = OwnerMailConfig::create([
            'mail_mailer' => strtolower(trim($data['mail_mailer'])),
            'mail_host' => trim($data['mail_host']),
            'mail_port' => (int) $data['mail_port'],
            'mail_username' => trim($data['mail_username']),
            'mail_password' => $data['mail_password'] ?: null,
            'mail_encryption' => strtolower(trim($data['mail_encryption'])),
            'mail_from_address' => trim($data['mail_from_address']),
            'mail_from_name' => $data['mail_from_name'] ?: 'SomitySoft Billing',
            'is_active' => $isActive,
        ]);

        if ($config->is_active) {
            $this->syncActiveConfigToSettings($config);
        }

        return back()->with('success', 'Mail configuration added successfully.');
    }

    public function bulkUpdateConfigs(Request $request)
    {
        $data = $request->validate([
            'configs' => ['required', 'array'],
            'configs.*.mail_mailer' => ['required', 'string', 'max:32'],
            'configs.*.mail_host' => ['required', 'string', 'max:191'],
            'configs.*.mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'configs.*.mail_username' => ['required', 'string', 'max:191'],
            'configs.*.mail_password' => ['nullable', 'string', 'max:500'],
            'configs.*.mail_encryption' => ['required', 'string', 'max:16'],
            'configs.*.mail_from_address' => ['required', 'email', 'max:191'],
        ]);

        foreach ($data['configs'] as $id => $row) {
            $mailConfig = OwnerMailConfig::find($id);
            if (! $mailConfig) {
                continue;
            }
            $payload = [
                'mail_mailer' => strtolower(trim($row['mail_mailer'])),
                'mail_host' => trim($row['mail_host']),
                'mail_port' => (int) $row['mail_port'],
                'mail_username' => trim($row['mail_username']),
                'mail_encryption' => strtolower(trim($row['mail_encryption'])),
                'mail_from_address' => trim($row['mail_from_address']),
            ];
            $pwd = (string) ($row['mail_password'] ?? '');
            if ($pwd !== '' && $pwd !== '••••••••••••') {
                $payload['mail_password'] = $pwd;
            }
            $mailConfig->update($payload);
            if ($mailConfig->is_active) {
                $this->syncActiveConfigToSettings($mailConfig->fresh());
            }
        }

        return back()->with('success', 'All mail configurations saved successfully.');
    }

    public function updateConfig(Request $request, OwnerMailConfig $mailConfig)
    {
        $data = $request->validate([
            'mail_mailer' => ['required', 'string', 'max:32'],
            'mail_host' => ['required', 'string', 'max:191'],
            'mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['required', 'string', 'max:191'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_encryption' => ['required', 'string', 'max:16'],
            'mail_from_address' => ['required', 'email', 'max:191'],
        ]);

        $payload = [
            'mail_mailer' => strtolower(trim($data['mail_mailer'])),
            'mail_host' => trim($data['mail_host']),
            'mail_port' => (int) $data['mail_port'],
            'mail_username' => trim($data['mail_username']),
            'mail_encryption' => strtolower(trim($data['mail_encryption'])),
            'mail_from_address' => trim($data['mail_from_address']),
        ];

        $pwd = (string) ($data['mail_password'] ?? '');
        if ($pwd !== '' && $pwd !== '••••••••••••') {
            $payload['mail_password'] = $pwd;
        }

        $mailConfig->update($payload);

        if ($mailConfig->is_active) {
            $this->syncActiveConfigToSettings($mailConfig->fresh());
        }

        return back()->with('success', 'Mail configuration updated successfully.');
    }

    public function activateConfig(OwnerMailConfig $mailConfig)
    {
        OwnerMailConfig::query()->update(['is_active' => false]);
        $mailConfig->update(['is_active' => true]);
        $this->syncActiveConfigToSettings($mailConfig->fresh());

        return back()->with('success', "Mail configuration ({$mailConfig->mail_host}) activated.");
    }

    public function destroyConfig(OwnerMailConfig $mailConfig)
    {
        $mailConfig->delete();
        return back()->with('success', 'Mail configuration deleted.');
    }

    private function syncActiveConfigToSettings(OwnerMailConfig $config): void
    {
        Setting::set('mail_mailer', $config->mail_mailer, 'smtp', null);
        Setting::set('mail_host', $config->mail_host, 'smtp', null);
        Setting::set('mail_port', (string) $config->mail_port, 'smtp', null);
        Setting::set('mail_username', $config->mail_username, 'smtp', null);
        if ($config->mail_password) {
            Setting::set('mail_password', $config->mail_password, 'smtp', null);
        }
        Setting::set('mail_encryption', $config->mail_encryption, 'smtp', null);
        Setting::set('mail_from_address', $config->mail_from_address, 'smtp', null);
        if ($config->mail_from_name) {
            Setting::set('mail_from_name', $config->mail_from_name, 'smtp', null);
        }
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
