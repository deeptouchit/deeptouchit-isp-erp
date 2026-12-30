<?php

namespace App\Services\Email;

use App\Models\OwnerMailConfig;
use App\Models\Setting;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

class PlatformMailService
{
    public function mailer(): Mailer
    {
        $settings = $this->safeSmtpSettings();
        $activeConfig = $this->safeActiveConfig();

        $mailer = (string) ($activeConfig?->mail_mailer ?: ($settings['mail_mailer'] ?? 'smtp'));
        $host = trim((string) ($activeConfig?->mail_host ?: ($settings['mail_host'] ?? '')));
        $port = (int) ($activeConfig?->mail_port ?: ($settings['mail_port'] ?? 465));
        $encryption = strtolower(trim((string) ($activeConfig?->mail_encryption ?: ($settings['mail_encryption'] ?? 'ssl'))));
        $username = (string) ($activeConfig?->mail_username ?: ($settings['mail_username'] ?? ''));
        $password = (string) ($activeConfig?->mail_password ?: ($settings['mail_password'] ?? ''));
        $fromAddress = trim((string) ($activeConfig?->mail_from_address ?: ($settings['mail_from_address'] ?? $settings['billing_email'] ?? config('mail.from.address'))));
        $fromName = trim((string) ($activeConfig?->mail_from_name ?: ($settings['mail_from_name'] ?? config('mail.from.name', config('app.name', 'ISP Management')))));

        if ($mailer === 'sendmail') {
            $instance = Mail::build(config('mail.mailers.sendmail'));
        } elseif ($host !== '' && filter_var($host, FILTER_VALIDATE_EMAIL) === false) {
            $localHosts = array_filter([
                'localhost',
                '127.0.0.1',
                strtolower((string) gethostname()),
            ]);
            $connectHost = in_array(strtolower($host), $localHosts, true) ? '127.0.0.1' : $host;

            $transport = [
                'transport' => 'smtp',
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'host' => $connectHost,
                'port' => $port > 0 ? $port : 587,
                'username' => $username !== '' ? $username : null,
                'password' => $password !== '' ? $password : null,
                'timeout' => max(1, min(120, (int) ($settings['mail_timeout'] ?? 15))),
                'verify_peer' => ($settings['mail_verify_peer'] ?? '1') === '1',
                'auto_tls' => $encryption !== 'none',
                'require_tls' => $encryption === 'tls',
            ];

            $instance = Mail::build($transport);
        } else {
            $instance = Mail::mailer();
        }

        if ($fromAddress !== '' && filter_var($fromAddress, FILTER_VALIDATE_EMAIL) !== false) {
            $instance->alwaysFrom($fromAddress, $fromName ?: 'ISP Management');
        }

        return $instance;
    }

    public function sendRaw(string $to, string $subject, string $body): void
    {
        $this->mailer()->raw($body, function ($mail) use ($to, $subject): void {
            $mail->to($to)->subject($subject);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function safeSmtpSettings(): array
    {
        try {
            return Setting::getGroup('smtp');
        } catch (\Throwable) {
            return [];
        }
    }

    private function safeActiveConfig(): ?OwnerMailConfig
    {
        try {
            return OwnerMailConfig::where('is_active', true)->first();
        } catch (\Throwable) {
            return null;
        }
    }
}
