<?php

namespace App\Services\Notifications;

use App\Models\DeviceToken;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    public function isConfigured(): bool
    {
        if (! config('services.fcm.enabled', false)) {
            return false;
        }

        $projectId = trim((string) config('services.fcm.project_id', ''));
        $credentialsPath = trim((string) config('services.fcm.credentials_path', ''));

        return $projectId !== '' && $credentialsPath !== '' && is_file($credentialsPath) && is_readable($credentialsPath);
    }

    /**
     * Send push notification to all active devices of a User or TenantCustomerAccount.
     * Always fails silently so billing/ticket/payment flows are never interrupted.
     *
     * @param  array<string, scalar|null>  $data
     * @return array{sent:int, failed:int, skipped:bool}
     */
    public function sendToRecipient(Model $recipient, string $title, string $body, array $data = []): array
    {
        if (! $this->isConfigured()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true];
        }

        $tokens = DeviceToken::query()
            ->active()
            ->where('authenticatable_type', $recipient->getMorphClass())
            ->where('authenticatable_id', $recipient->getKey())
            ->get(['id', 'fcm_token', 'token_hash']);

        if ($tokens->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true];
        }

        $accessToken = $this->getAccessToken();
        if (! $accessToken) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true];
        }

        $projectId = trim((string) config('services.fcm.project_id'));
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $stringData = [];
        foreach ($data as $key => $val) {
            $stringData[(string) $key] = $val === null ? '' : (string) $val;
        }

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $device) {
            try {
                $response = Http::withToken($accessToken)
                    ->timeout(8)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $device->fcm_token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $stringData,
                            'android' => [
                                'priority' => 'high',
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;
                    continue;
                }

                $failed++;
                $errorCode = (string) ($response->json('error.details.0.errorCode') ?? $response->json('error.status') ?? '');
                if (in_array($errorCode, ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'], true)) {
                    DeviceToken::where('id', $device->id)->update(['revoked_at' => now()]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('FCM push send failed', ['device_id' => $device->id, 'error' => $e->getMessage()]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'skipped' => false];
    }

    private function getAccessToken(): ?string
    {
        return Cache::remember('fcm_oauth_access_token', now()->addMinutes(50), function (): ?string {
            $credentialsPath = trim((string) config('services.fcm.credentials_path', ''));
            if ($credentialsPath === '' || ! is_file($credentialsPath) || ! is_readable($credentialsPath)) {
                return null;
            }

            $raw = @file_get_contents($credentialsPath);
            $creds = $raw ? json_decode($raw, true) : null;
            if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
                return null;
            }

            $now = time();
            $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode((string) json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signature = '';
            $signed = @openssl_sign("{$header}.{$claim}", $signature, (string) $creds['private_key'], OPENSSL_ALGO_SHA256);
            if (! $signed) {
                Log::warning('FCM OAuth JWT signing failed');
                return null;
            }

            $jwt = "{$header}.{$claim}." . $this->base64UrlEncode($signature);

            try {
                $response = Http::asForm()
                    ->timeout(8)
                    ->post($creds['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                        'assertion' => $jwt,
                    ]);

                return $response->successful() ? (string) $response->json('access_token') : null;
            } catch (\Throwable $e) {
                Log::warning('FCM OAuth token fetch failed', ['error' => $e->getMessage()]);
                return null;
            }
        });
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
