<?php

namespace App\Services\Security;

use App\Models\Setting;
use App\Models\User;
use App\Services\Email\PlatformMailService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie;

class TwoFactorService
{
    public const TRUSTED_COOKIE_NAME = 'trusted_2fa_device';
    public const SESSION_VERIFIED_KEY = 'two_factor_verified_at';
    public const SESSION_VERIFIED_USER_KEY = 'two_factor_verified_user_id';
    public const SESSION_PENDING_SECRET_KEY = 'two_factor_pending_secret';
    public const SESSION_OTP_KEY = 'two_factor_otp_payload';
    public const PASSWORD_EXPIRY_DAYS = 90;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function isEnforcedForAdmins(): bool
    {
        return (string) $this->getSetting('enforce_2fa_admins', '0') === '1';
    }

    public function primaryMethod(): string
    {
        $method = (string) $this->getSetting('primary_2fa_method', 'totp');

        return in_array($method, ['totp', 'sms', 'email'], true) ? $method : 'totp';
    }

    public function trustedDeviceDays(): int
    {
        $days = (int) $this->getSetting('trusted_device_days', 30);

        return max(0, min(365, $days));
    }

    public function isPasswordExpiryEnforced(): bool
    {
        return (string) $this->getSetting('force_password_expiry', '0') === '1';
    }

    public function isRequiredFor(User $user): bool
    {
        if ($user->hasTwoFactorEnabled()) {
            return true;
        }

        if (!$this->isEnforcedForAdmins()) {
            return false;
        }

        return in_array((string) $user->role, [
            'owner',
            'super_admin',
            'admin',
            'tenant_admin',
            'reseller_admin',
        ], true);
    }

    public function methodFor(User $user): string
    {
        if (!$this->isEnforcedForAdmins() && $user->hasTwoFactorEnabled()) {
            return 'totp';
        }

        return $this->primaryMethod();
    }

    public function isPasswordExpired(User $user): bool
    {
        if (!$this->isPasswordExpiryEnforced()) {
            return false;
        }

        $changedAt = $user->password_changed_at ?? $user->created_at;
        if (!$changedAt) {
            return false;
        }

        return $changedAt->copy()->addDays(self::PASSWORD_EXPIRY_DAYS)->isPast();
    }

    public function isSessionVerified(User $user): bool
    {
        return session()->has(self::SESSION_VERIFIED_KEY)
            && (int) session()->get(self::SESSION_VERIFIED_USER_KEY) === (int) $user->id;
    }

    public function markSessionVerified(User $user): void
    {
        session()->put(self::SESSION_VERIFIED_KEY, now()->toIso8601String());
        session()->put(self::SESSION_VERIFIED_USER_KEY, (int) $user->id);
        session()->forget([self::SESSION_OTP_KEY, self::SESSION_PENDING_SECRET_KEY]);
    }

    /**
     * Generate a random Base32 TOTP secret (RFC 6238).
     */
    public function generateSecret(int $length = 16): string
    {
        $alphabet = self::BASE32_ALPHABET;
        $max = strlen($alphabet) - 1;
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, $max)];
        }

        return $secret;
    }

    public function getDecryptedSecret(User $user): ?string
    {
        if (empty($user->two_factor_secret)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $user->two_factor_secret);
        } catch (\Throwable) {
            return null;
        }
    }

    public function storeConfirmedSecret(User $user, string $plainSecret): void
    {
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($plainSecret),
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    public function disableFor(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        session()->forget([
            self::SESSION_VERIFIED_KEY,
            self::SESSION_VERIFIED_USER_KEY,
            self::SESSION_PENDING_SECRET_KEY,
            self::SESSION_OTP_KEY,
        ]);
    }

    public function getOtpAuthUri(User $user, string $secret): string
    {
        $issuer = trim((string) Setting::get('app_name', config('app.name', 'ISP Management'), null)) ?: 'ISP Management';
        $label = rawurlencode($issuer . ':' . $user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer=" . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
    }

    /**
     * Generate a 6-digit TOTP code for a given timestamp slice.
     */
    public function generateTotpCode(string $base32Secret, ?int $timestamp = null): string
    {
        $secret = $this->base32Decode($base32Secret);
        if ($secret === '') {
            return '';
        }

        $timeSlice = intdiv($timestamp ?? time(), 30);
        $packedTime = pack('N*', 0) . pack('N*', $timeSlice);
        $hmac = hash_hmac('sha1', $packedTime, $secret, true);
        $offset = ord($hmac[strlen($hmac) - 1]) & 0x0F;
        $value = (
            ((ord($hmac[$offset]) & 0x7F) << 24) |
            ((ord($hmac[$offset + 1]) & 0xFF) << 16) |
            ((ord($hmac[$offset + 2]) & 0xFF) << 8) |
            (ord($hmac[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function verifyTotp(string $base32Secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $now = $timestamp ?? time();
        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->generateTotpCode($base32Secret, $now + ($i * 30));
            if ($expected !== '' && hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Issue and dispatch a 6-digit OTP via email or SMS.
     *
     * @return array{sent: bool, channel: string, message: string}
     */
    public function sendOtpChallenge(User $user, string $method): array
    {
        $code = (string) random_int(100000, 999999);
        session()->put(self::SESSION_OTP_KEY, [
            'user_id' => (int) $user->id,
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);

        $brand = trim((string) Setting::get('app_name', config('app.name', 'ISP Management'), null)) ?: 'ISP Management';
        $messageText = "Your {$brand} login verification code is: {$code}. It expires in 10 minutes.";

        if ($method === 'sms' && !empty($user->phone)) {
            try {
                $smsSent = app(SmsService::class)->send((string) $user->phone, $messageText, $user->tenant_id);
                if ($smsSent) {
                    return ['sent' => true, 'channel' => 'sms', 'message' => __('Verification code sent to your mobile number.')];
                }
            } catch (\Throwable) {
                // Fall back to email below.
            }
        }

        if (!empty($user->email)) {
            try {
                app(PlatformMailService::class)->sendRaw(
                    (string) $user->email,
                    "{$brand} — Two-Factor Verification Code",
                    $messageText
                );

                return ['sent' => true, 'channel' => 'email', 'message' => __('Verification code sent to your email address.')];
            } catch (\Throwable $e) {
                report($e);

                return ['sent' => false, 'channel' => 'email', 'message' => __('Unable to send verification code. Please check mail settings.')];
            }
        }

        return ['sent' => false, 'channel' => $method, 'message' => __('No email or phone number configured for verification.')];
    }

    public function verifyOtpChallenge(User $user, string $submittedCode): bool
    {
        $submittedCode = preg_replace('/\s+/', '', $submittedCode) ?? '';
        $payload = session()->get(self::SESSION_OTP_KEY);

        if (!is_array($payload) || (int) ($payload['user_id'] ?? 0) !== (int) $user->id) {
            return false;
        }

        if ((int) ($payload['expires_at'] ?? 0) < time()) {
            session()->forget(self::SESSION_OTP_KEY);

            return false;
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= 5) {
            session()->forget(self::SESSION_OTP_KEY);

            return false;
        }

        if (!Hash::check($submittedCode, (string) ($payload['hash'] ?? ''))) {
            $payload['attempts'] = $attempts + 1;
            session()->put(self::SESSION_OTP_KEY, $payload);

            return false;
        }

        session()->forget(self::SESSION_OTP_KEY);

        return true;
    }

    public function hasValidTrustedDevice(Request $request, User $user): bool
    {
        if ($this->trustedDeviceDays() <= 0) {
            return false;
        }

        $cookie = (string) $request->cookie(self::TRUSTED_COOKIE_NAME, '');
        if ($cookie === '' || !str_contains($cookie, '.')) {
            return false;
        }

        [$encodedPayload, $signature] = explode('.', $cookie, 2);
        $expectedSig = hash_hmac('sha256', $encodedPayload, (string) config('app.key'));
        if (!hash_equals($expectedSig, $signature)) {
            return false;
        }

        $decoded = json_decode((string) base64_decode($encodedPayload, true), true);
        if (!is_array($decoded)) {
            return false;
        }

        $pwPrefix = substr((string) $user->password, 0, 12);

        return (int) ($decoded['uid'] ?? 0) === (int) $user->id
            && (int) ($decoded['exp'] ?? 0) > time()
            && hash_equals($pwPrefix, (string) ($decoded['pwp'] ?? ''));
    }

    public function makeTrustedDeviceCookie(Request $request, User $user): ?Cookie
    {
        $days = $this->trustedDeviceDays();
        if ($days <= 0) {
            return null;
        }

        $expires = now()->addDays($days)->timestamp;
        $payload = base64_encode((string) json_encode([
            'uid' => (int) $user->id,
            'exp' => $expires,
            'pwp' => substr((string) $user->password, 0, 12),
        ]));
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));

        return cookie(
            name: self::TRUSTED_COOKIE_NAME,
            value: "{$payload}.{$sig}",
            minutes: $days * 1440,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );
    }

    private function base32Decode(string $input): string
    {
        $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
        if ($input === '') {
            return '';
        }

        $alphabet = self::BASE32_ALPHABET;
        $binary = '';
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $pos = strpos($alphabet, $input[$i]);
            if ($pos === false) {
                return '';
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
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
