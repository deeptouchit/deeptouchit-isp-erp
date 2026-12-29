<?php

namespace App\Services\WhatsApp;

use App\Models\Tenant;
use App\Models\TenantWhatsAppSetting;
use App\Models\WhatsAppLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGatewayService
{
    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '' && $this->apiKey() !== '';
    }

    public function isPlanAllowed(Tenant $tenant): bool
    {
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;

        if (! $plan) {
            return false;
        }

        return (bool) ($plan->allow_whatsapp_gateway ?? false);
    }

    public function effectiveDailyLimit(Tenant $tenant, ?TenantWhatsAppSetting $setting = null): int
    {
        $tenant->loadMissing('plan');
        $setting ??= $this->settingFor($tenant);

        $planLimit = (int) ($tenant->plan?->whatsapp_daily_limit ?? 0);
        $tenantLimit = max(0, (int) $setting->daily_limit);

        if ($planLimit <= 0) {
            return $tenantLimit;
        }

        return $tenantLimit > 0 ? min($tenantLimit, $planLimit) : $planLimit;
    }

    public function settingFor(Tenant $tenant): TenantWhatsAppSetting
    {
        return TenantWhatsAppSetting::firstOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'is_enabled' => false,
                'status' => 'disconnected',
                'daily_limit' => 60,
                'delay_min_sec' => 4,
                'delay_max_sec' => 10,
            ]
        );
    }

    public function sentTodayCount(int $tenantId): int
    {
        return WhatsAppLog::where('tenant_id', $tenantId)
            ->where('status', 'sent')
            ->whereDate('sent_at', now()->toDateString())
            ->count();
    }

    public static function normalizePhone(?string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $rawPhone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '880' . substr($digits, 1);
        }

        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            return '880' . $digits;
        }

        return $digits;
    }

    public function status(Tenant $tenant): array
    {
        $setting = $this->settingFor($tenant);

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => $setting->status,
                'connectedPhone' => $setting->connected_phone,
                'qrAvailable' => false,
                'error' => __('WhatsApp gateway service is not configured yet.'),
            ];
        }

        try {
            $response = $this->client()->get("/status/{$tenant->id}");
            $json = $response->json();

            if (! $response->successful() || empty($json['ok'])) {
                return [
                    'ok' => false,
                    'status' => $setting->status,
                    'connectedPhone' => $setting->connected_phone,
                    'qrAvailable' => false,
                    'error' => $json['error'] ?? __('Unable to reach WhatsApp gateway service.'),
                ];
            }

            $data = $json['data'] ?? [];
            $newStatus = (string) ($data['status'] ?? 'disconnected');
            $connectedPhone = $data['connectedPhone'] ?? null;

            $setting->forceFill([
                'status' => $newStatus,
                'connected_phone' => $connectedPhone ?: ($newStatus === 'disconnected' ? null : $setting->connected_phone),
                'last_connected_at' => $newStatus === 'connected' ? ($setting->last_connected_at ?? now()) : $setting->last_connected_at,
                'last_error' => $data['lastError'] ?? null,
            ])->save();

            return [
                'ok' => true,
                'status' => $newStatus,
                'connectedPhone' => $setting->connected_phone,
                'qrAvailable' => (bool) ($data['qrAvailable'] ?? false),
                'error' => $data['lastError'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::warning('WhatsApp gateway status check failed.', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'status' => $setting->status,
                'connectedPhone' => $setting->connected_phone,
                'qrAvailable' => false,
                'error' => __('WhatsApp gateway service is currently unreachable.'),
            ];
        }
    }

    public function connect(Tenant $tenant): array
    {
        if (! $this->isPlanAllowed($tenant)) {
            return ['ok' => false, 'error' => __('WhatsApp Gateway is not enabled on your current plan.')];
        }

        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => __('WhatsApp gateway service is not configured yet.')];
        }

        $setting = $this->settingFor($tenant);

        try {
            $response = $this->client()->post("/connect/{$tenant->id}");
            $json = $response->json();

            if (! $response->successful() || empty($json['ok'])) {
                $error = (string) ($json['error'] ?? __('Failed to initialize WhatsApp session.'));
                $setting->forceFill(['last_error' => $error])->save();
                return ['ok' => false, 'error' => $error];
            }

            $data = $json['data'] ?? [];
            $setting->forceFill([
                'status' => (string) ($data['status'] ?? 'connecting'),
                'last_error' => null,
            ])->save();

            return ['ok' => true, 'data' => $data];
        } catch (\Throwable $e) {
            $setting->forceFill(['last_error' => $e->getMessage()])->save();
            return ['ok' => false, 'error' => __('WhatsApp gateway service is currently unreachable.')];
        }
    }

    public function qr(Tenant $tenant): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => __('WhatsApp gateway service is not configured yet.')];
        }

        try {
            $response = $this->client()->get("/qr/{$tenant->id}");
            $json = $response->json();
            if (! $response->successful() || empty($json['ok'])) {
                return ['ok' => false, 'error' => $json['error'] ?? __('Unable to load QR code.')];
            }

            $data = $json['data'] ?? [];
            $setting = $this->settingFor($tenant);
            if (! empty($data['status'])) {
                $setting->forceFill([
                    'status' => (string) $data['status'],
                    'connected_phone' => $data['connectedPhone'] ?? $setting->connected_phone,
                    'last_connected_at' => ($data['status'] === 'connected') ? ($setting->last_connected_at ?? now()) : $setting->last_connected_at,
                    'last_error' => $data['lastError'] ?? null,
                ])->save();
            }

            return ['ok' => true, 'data' => $data];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => __('WhatsApp gateway service is currently unreachable.')];
        }
    }

    public function disconnect(Tenant $tenant): array
    {
        $setting = $this->settingFor($tenant);

        if (! $this->isConfigured()) {
            $setting->forceFill([
                'status' => 'disconnected',
                'connected_phone' => null,
                'last_error' => null,
            ])->save();

            return ['ok' => true];
        }

        try {
            $response = $this->client()->post("/logout/{$tenant->id}");
            $json = $response->json();

            $setting->forceFill([
                'status' => 'disconnected',
                'connected_phone' => null,
                'last_error' => null,
            ])->save();

            if (! $response->successful() || empty($json['ok'])) {
                return ['ok' => false, 'error' => $json['error'] ?? __('Session cleared locally, but gateway returned an error.')];
            }

            return ['ok' => true];
        } catch (\Throwable $e) {
            $setting->forceFill([
                'status' => 'disconnected',
                'connected_phone' => null,
            ])->save();

            return ['ok' => false, 'error' => __('WhatsApp gateway service is currently unreachable.')];
        }
    }

    public function sendNow(
        Tenant $tenant,
        string $rawPhone,
        string $message,
        string $eventType = 'general',
        ?int $customerId = null,
        bool $bypassEnabledCheck = false
    ): array {
        $phone = self::normalizePhone($rawPhone);
        $message = trim($message);

        if ($phone === '' || strlen($phone) < 10 || $message === '') {
            return ['ok' => false, 'status' => 'skipped', 'error' => __('Invalid phone number or empty message.')];
        }

        $setting = $this->settingFor($tenant);

        if (! $this->isPlanAllowed($tenant)) {
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'skipped', null, 'Plan does not allow WhatsApp Gateway.');
            return ['ok' => false, 'status' => 'skipped', 'error' => __('WhatsApp Gateway is not enabled on your current plan.')];
        }

        if (! $bypassEnabledCheck && ! $setting->is_enabled) {
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'skipped', null, 'Tenant WhatsApp auto-send is disabled.');
            return ['ok' => false, 'status' => 'skipped', 'error' => __('WhatsApp auto-send is disabled.')];
        }

        $limit = $this->effectiveDailyLimit($tenant, $setting);
        if ($limit > 0 && $this->sentTodayCount($tenant->id) >= $limit) {
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'skipped', null, "Daily limit ({$limit}) reached.");
            return ['ok' => false, 'status' => 'skipped', 'error' => __('Daily WhatsApp message limit reached.')];
        }

        if (! $this->isConfigured()) {
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'failed', null, 'WhatsApp gateway is not configured.');
            return ['ok' => false, 'status' => 'failed', 'error' => __('WhatsApp gateway service is not configured yet.')];
        }

        try {
            $response = $this->client()->post('/send', [
                'tenantId' => (string) $tenant->id,
                'phone' => $phone,
                'message' => $message,
            ]);

            $json = $response->json();
            if (! $response->successful() || empty($json['ok'])) {
                $error = (string) ($json['error'] ?? 'Gateway send failed.');
                $setting->forceFill(['last_error' => $error])->save();
                $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'failed', null, $error);

                return ['ok' => false, 'status' => 'failed', 'error' => $error];
            }

            $messageId = $json['data']['messageId'] ?? null;
            $setting->forceFill(['status' => 'connected', 'last_error' => null])->save();
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'sent', $messageId, null);

            return ['ok' => true, 'status' => 'sent', 'messageId' => $messageId];
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            $setting->forceFill(['last_error' => $error])->save();
            $this->log($tenant->id, $customerId, $phone, $eventType, $message, 'failed', null, $error);

            return ['ok' => false, 'status' => 'failed', 'error' => $error];
        }
    }

    private function log(
        int $tenantId,
        ?int $customerId,
        string $phone,
        string $eventType,
        string $message,
        string $status,
        ?string $providerMessageId,
        ?string $errorMessage
    ): WhatsAppLog {
        return WhatsAppLog::create([
            'tenant_id' => $tenantId,
            'customer_id' => $customerId,
            'phone' => $phone,
            'event_type' => $eventType,
            'message' => $message,
            'status' => $status,
            'provider_message_id' => $providerMessageId,
            'error_message' => $errorMessage,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.whatsapp_gateway.url', ''), '/');
    }

    private function apiKey(): string
    {
        return trim((string) config('services.whatsapp_gateway.api_key', ''));
    }

    private function client(): PendingRequest
    {
        $timeout = max(3, (int) config('services.whatsapp_gateway.timeout', 12));

        return Http::baseUrl($this->baseUrl())
            ->timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'X-WA-API-KEY' => $this->apiKey(),
            ]);
    }
}
