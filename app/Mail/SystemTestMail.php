<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SystemTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $appName;

    public function __construct(
        public array $details
    ) {
        $resolved = trim((string) ($this->details['app_name'] ?? ''));
        if ($resolved === '') {
            $resolved = trim((string) Setting::get('app_name', ''));
        }
        $this->appName = $resolved !== '' ? $resolved : (string) config('app.name', 'ISP Management');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->appName} — SMTP Connection Test Verification",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.test-mail',
        );
    }
}
