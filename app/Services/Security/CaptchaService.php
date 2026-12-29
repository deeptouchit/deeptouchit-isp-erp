<?php

namespace App\Services\Security;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CaptchaService
{
    public function __construct(
        protected SecurityLogService $securityLogService
    ) {}

    public function provider(): string
    {
        $provider = (string) $this->getSetting('captcha_provider', 'disabled');

        return in_array($provider, ['disabled', 'internal_math', 'cloudflare_turnstile', 'recaptcha_v3'], true)
            ? $provider
            : 'disabled';
    }

    public function siteKey(): string
    {
        return trim((string) $this->getSetting('recaptcha_site_key', ''));
    }

    public function secretKey(): string
    {
        return trim((string) $this->getSetting('recaptcha_secret_key', ''));
    }

    public function minScore(): float
    {
        $score = (float) $this->getSetting('recaptcha_min_score', 0.5);

        return in_array($score, [0.3, 0.5, 0.7], true) ? $score : 0.5;
    }

    public function isConfigured(): bool
    {
        $provider = $this->provider();
        if ($provider === 'disabled') {
            return false;
        }

        if ($provider === 'internal_math') {
            return true;
        }

        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    public function isEnabledFor(string $context): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $key = match ($context) {
            'login' => 'captcha_on_login',
            'register' => 'captcha_on_register',
            'password_reset' => 'captcha_on_password_reset',
            default => null,
        };

        if ($key === null) {
            return false;
        }

        return (string) $this->getSetting($key, '1') === '1';
    }

    public function errorField(): string
    {
        return $this->provider() === 'internal_math' ? 'captcha_answer' : 'captcha_token';
    }

    /**
     * Generate and store a one-time math challenge in the session.
     *
     * @return array{a: int, b: int, question: string}
     */
    public function mathChallenge(string $context): array
    {
        $a = random_int(1, 12);
        $b = random_int(1, 12);

        if (session()->isStarted() || app()->bound('session.store')) {
            session()->put($this->mathSessionKey($context), $a + $b);
        }

        return [
            'a' => $a,
            'b' => $b,
            'question' => "{$a} + {$b} = ?",
        ];
    }

    /**
     * Verify submitted captcha response for the given context.
     *
     * @return array{ok: bool, message: string, field: string}
     */
    public function verify(Request $request, string $context): array
    {
        $field = $this->errorField();

        if (!$this->isEnabledFor($context)) {
            return ['ok' => true, 'message' => '', 'field' => $field];
        }

        $provider = $this->provider();

        if ($provider === 'internal_math') {
            $sessionKey = $this->mathSessionKey($context);
            $expected = session()->pull($sessionKey);
            $submitted = trim((string) $request->input('captcha_answer', ''));

            if ($expected === null || $submitted === '' || !ctype_digit($submitted) || (int) $submitted !== (int) $expected) {
                $this->logFailure($request, "Internal math captcha failed ({$context}).");

                return [
                    'ok' => false,
                    'message' => __('Security check answer is incorrect. Please try again.'),
                    'field' => 'captcha_answer',
                ];
            }

            return ['ok' => true, 'message' => '', 'field' => 'captcha_answer'];
        }

        if ($provider === 'cloudflare_turnstile') {
            $token = trim((string) $request->input('cf-turnstile-response', ''));
            if ($token === '') {
                $this->logFailure($request, "Turnstile token missing ({$context}).");

                return [
                    'ok' => false,
                    'message' => __('Please complete the security verification challenge.'),
                    'field' => 'captcha_token',
                ];
            }

            try {
                $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $this->secretKey(),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

                $passed = $response->successful() && (bool) $response->json('success', false);
            } catch (\Throwable) {
                $passed = false;
            }

            if (!$passed) {
                $this->logFailure($request, "Turnstile verification failed ({$context}).");

                return [
                    'ok' => false,
                    'message' => __('Security verification failed. Please try again.'),
                    'field' => 'captcha_token',
                ];
            }

            return ['ok' => true, 'message' => '', 'field' => 'captcha_token'];
        }

        if ($provider === 'recaptcha_v3') {
            $token = trim((string) $request->input('g-recaptcha-response', ''));
            if ($token === '') {
                $this->logFailure($request, "reCAPTCHA token missing ({$context}).");

                return [
                    'ok' => false,
                    'message' => __('Security verification token missing. Please reload and try again.'),
                    'field' => 'captcha_token',
                ];
            }

            try {
                $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $this->secretKey(),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

                $success = $response->successful() && (bool) $response->json('success', false);
                $score = (float) $response->json('score', 0.0);
                $passed = $success && $score >= $this->minScore();
            } catch (\Throwable) {
                $passed = false;
            }

            if (!$passed) {
                $this->logFailure($request, "reCAPTCHA v3 verification failed ({$context}).");

                return [
                    'ok' => false,
                    'message' => __('Automated traffic detected or verification failed. Please try again.'),
                    'field' => 'captcha_token',
                ];
            }

            return ['ok' => true, 'message' => '', 'field' => 'captcha_token'];
        }

        return ['ok' => true, 'message' => '', 'field' => $field];
    }

    private function mathSessionKey(string $context): string
    {
        return "captcha_math_{$context}";
    }

    private function logFailure(Request $request, string $reason): void
    {
        try {
            $this->securityLogService->logSuspiciousAccess($request->path(), $reason);
        } catch (\Throwable) {
            // Non-blocking audit log.
        }
    }

    private function getSetting(string $key, mixed $default = null): mixed
    {
        try {
            return Setting::get($key, $default, null);
        } catch (\Throwable) {
            return $default;
        }
    }
}
