<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\OwnerSmsGateway;
use App\Services\Sms\SmsTrackerService;
use App\Services\Sms\TenantSmsQuota;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public static function supportedProviders(): array
    {
        return ['bulksmsbd', 'greenweb', 'mim_sms', 'onnorokom', 'elitbuzz', 'ssl_wireless', 'custom_http'];
    }

    /**
     * Send single or comma-separated SMS.
     *
     * @param string|array $to Single number or array/comma-separated numbers (e.g. 88017xxxxxxxx)
     * @param string $message Text or Unicode message content
     * @param string|null $provider Optional provider override
     * @return array
     */
    public static function send($to, string $message, ?string $provider = null, ?int $tenantId = null, bool $platform = false): array
    {
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();
        $gateway = self::activeGateway();
        $provider = $provider ?: ($gateway?->provider ?? ($settings['sms_provider'] ?? 'bulksmsbd'));
        $startTime = microtime(true);

        // Normalize phone number(s)
        if (is_array($to)) {
            $formattedNumbers = implode(',', array_map([self::class, 'formatNumber'], $to));
        } else {
            $numbers = explode(',', str_replace([' ', "\n", "\r"], '', $to));
            $formattedNumbers = implode(',', array_map([self::class, 'formatNumber'], $numbers));
        }

        $gatewayCredentials = $gateway?->credentials ?? [];
        $apiKey = $gatewayCredentials['api_key'] ?? ($settings['sms_api_key'] ?? '');
        $senderId = $gateway?->sender_id ?: ($settings['sms_sender_id'] ?? 'SomitySoft');
        $apiSecret = $gatewayCredentials['api_secret'] ?? ($settings['sms_api_secret'] ?? '');

        $responseBody = '';
        $status = 'pending';
        $httpStatus = 0;
        $tenantId ??= TenantContext::getTenantId();
        $characterCount = mb_strlen($message, 'UTF-8');
        if ($characterCount > 160) {
            $internalReason = "Oversized SMS rejected by policy: {$characterCount} characters (maximum 160).";
            $userMessage = __('SMS could not be sent because the message exceeds the 160-character limit.');
            try {
                app(SmsTrackerService::class)->recordSms(
                    $tenantId,
                    $formattedNumbers,
                    $message,
                    'system_sms',
                    $gateway?->name ?: strtoupper(str_replace('_', ' ', $provider)),
                    'failed',
                    (float) ($gateway?->rate_per_part ?? ($settings['sms_rate_per_part'] ?? 0)),
                    $internalReason,
                    $internalReason,
                    $senderId,
                    'sms_service',
                    app()->bound('request') ? request()->ip() : null
                );
            } catch (\Throwable $loggingException) {
                Log::warning('Oversized SMS audit logging failed.', ['error' => $loggingException->getMessage()]);
            }

            return [
                'success' => false,
                'status' => 'blocked',
                'response' => $userMessage,
                'latency' => 0,
                'parts' => 0,
                'provider' => $provider,
                'numbers' => $formattedNumbers,
            ];
        }
        $parts = app(SmsTrackerService::class)->calculateParts($message)['parts_count']
            * count(array_filter(explode(',', $formattedNumbers)));
        $quota = app(TenantSmsQuota::class);
        $cycleStart = $tenantId && $parts > 0 ? $quota->reserve($tenantId, $parts) : null;
        if ($parts === 0 || ($cycleStart === null && ($tenantId || !$platform))) {
            try {
                app(SmsTrackerService::class)->recordSms(
                    $tenantId,
                    $formattedNumbers,
                    $message,
                    'system_sms',
                    $gateway?->name ?: strtoupper(str_replace('_', ' ', $provider)),
                    'failed',
                    (float) ($gateway?->rate_per_part ?? ($settings['sms_rate_per_part'] ?? 0)),
                    'SMS blocked before gateway request: no active quota or recipient.',
                    'SMS blocked before gateway request: no active quota or recipient.',
                    $senderId,
                    'sms_service',
                    app()->bound('request') ? request()->ip() : null
                );
            } catch (\Throwable $loggingException) {
                Log::warning('Blocked SMS audit logging failed.', ['error' => $loggingException->getMessage()]);
            }

            return [
                'success' => false,
                'status' => 'blocked',
                'response' => 'SMS is disabled, no active quota is available, or the recipient is missing.',
                'latency' => 0,
                'parts' => $parts,
                'provider' => $provider,
                'numbers' => $formattedNumbers,
            ];
        }

        try {
            switch ($provider) {
                case 'bulksmsbd':
                    // Official BulkSMS BD API Implementation
                    $url = "https://bulksmsbd.net/api/smsapi";
                    $data = [
                        "api_key" => $apiKey,
                        "senderid" => $senderId,
                        "number" => $formattedNumbers,
                        "message" => $message
                    ];

                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                    $responseBody = (string) curl_exec($ch);
                    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curlError = curl_error($ch);
                    curl_close($ch);

                    if ($curlError) {
                        throw new \Exception("cURL Error: " . $curlError);
                    }

                    break;

                case 'greenweb':
                    $url = "https://api.greenweb.com.bd/api.php";
                    $response = Http::timeout(15)->asForm()->post($url, [
                        'token' => $apiKey,
                        'to' => $formattedNumbers,
                        'message' => $message,
                    ]);
                    $responseBody = $response->body();
                    $httpStatus = $response->status();
                    break;

                case 'mim_sms':
                    $url = "https://api.mimsms.com/api/sendsms";
                    $response = Http::timeout(15)->asForm()->post($url, [
                        'api_key' => $apiKey,
                        'type' => 'text',
                        'contacts' => $formattedNumbers,
                        'senderid' => $senderId,
                        'msg' => $message,
                    ]);
                    $responseBody = $response->body();
                    $httpStatus = $response->status();
                    break;

                case 'onnorokom':
                    $url = "https://api2.onnorokomsms.com/sms/v1/send/onetoone";
                    $response = Http::timeout(15)->asJson()->post($url, [
                        'apiKey' => $apiKey,
                        'type' => preg_match('/[^\x00-\x7F]/', $message) ? 'UNICODE' : 'TEXT',
                        'maskingName' => $senderId,
                        'mobileNumber' => $formattedNumbers,
                        'message' => $message,
                    ]);
                    $responseBody = $response->body();
                    $httpStatus = $response->status();
                    break;

                case 'elitbuzz':
                    $url = "https://msg.elitbuzz-bd.com/smsapi";
                    $response = Http::timeout(15)->asForm()->post($url, [
                        'api_key' => $apiKey,
                        'type' => 'text',
                        'contacts' => $formattedNumbers,
                        'senderid' => $senderId,
                        'msg' => $message,
                    ]);
                    $responseBody = $response->body();
                    $httpStatus = $response->status();
                    break;

                case 'custom_http':
                default:
                    $customUrl = $gateway?->sms_api_url ?: ($gateway?->custom_url ?: ($settings['sms_custom_url'] ?? ''));
                    if (!empty($customUrl)) {
                        $parsedUrl = str_replace(
                            ['{number}', '{phone}', '{message}', '{msg}', '{text}', '{api_key}', '{token}', '{sender_id}', '{senderid}'],
                            [$formattedNumbers, $formattedNumbers, urlencode($message), urlencode($message), urlencode($message), $apiKey, $apiKey, $senderId, $senderId],
                            $customUrl
                        );
                        $response = Http::timeout(15)->get($parsedUrl);
                        $responseBody = $response->body();
                        $httpStatus = $response->status();
                    } else {
                        $responseBody = 'Custom SMS provider URL is not configured.';
                        $status = 'failed';
                    }
                    break;
            }
        } catch (\Throwable $e) {
            $responseBody = 'SMS gateway request could not be confirmed.';
        }

        if ($httpStatus >= 400 && $httpStatus < 500 && $httpStatus !== 408) {
            $status = 'failed';
        } elseif ($provider === 'bulksmsbd' && $httpStatus >= 200 && $httpStatus < 300) {
            $payload = json_decode($responseBody, true);
            $code = is_array($payload) ? ($payload['response_code'] ?? null) : null;
            if (in_array($code, [202, '202'], true)) {
                $status = 'sent';
            } elseif ($code !== null && $code !== '') {
                $status = 'failed';
            }
        }
        $isSuccess = $status === 'sent';
        if ($cycleStart !== null && $status === 'failed') {
            $quota->release($tenantId, $cycleStart, $parts);
        }

        $latency = round((microtime(true) - $startTime) * 1000);
        $msgLength = mb_strlen($message);
        $isUnicode = (bool)preg_match('/[^\x00-\x7F]/', $message);
        $smsParts = $isUnicode ? ceil($msgLength / 70) : ceil($msgLength / 160);

        try {
            app(SmsTrackerService::class)->recordSms(
                $tenantId,
                $formattedNumbers,
                $message,
                'system_sms',
                $gateway?->name ?: strtoupper(str_replace('_', ' ', $provider)),
                $status,
                (float) ($gateway?->rate_per_part ?? ($settings['sms_rate_per_part'] ?? 0)),
                $responseBody,
                $isSuccess ? null : $responseBody,
                $senderId,
                'sms_service',
                app()->bound('request') ? request()->ip() : null
            );
        } catch (\Throwable $loggingException) {
            Log::warning('SMS dispatch succeeded/failed but audit logging failed.', [
                'error' => $loggingException->getMessage(),
                'provider' => $provider,
            ]);
        }

        return [
            'success' => $isSuccess,
            'status' => $status,
            'response' => $responseBody,
            'latency' => $latency,
            'parts' => max(1, $smsParts),
            'provider' => $provider,
            'numbers' => $formattedNumbers,
        ];
    }

    /**
     * Send bulk customized SMS to multiple recipients.
     *
     * @param array $messages Array of ['to' => '8801...', 'message' => '...']
     * @param string|null $provider
     * @return array
     */
    public static function sendMany(array $messages, ?string $provider = null): array
    {
        $startTime = microtime(true);
        $count = 0;
        foreach ($messages as $item) {
            $result = self::send($item['to'], $item['message'], $provider);
            $count += (int) $result['success'];
        }

        return [
            'success' => $messages !== [] && $count === count($messages),
            'response' => 'Gateway acceptance confirmed for '.$count.' of '.count($messages).' messages.',
            'latency' => round((microtime(true) - $startTime) * 1000),
            'provider' => $provider ?? ($result['provider'] ?? null),
            'count' => $count,
        ];
    }

    /**
     * Check SMS Account Balance from active provider
     */
    public static function getBalance(?string $provider = null): array
    {
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();
        $gateway = self::activeGateway();
        $provider = $provider ?: ($gateway?->provider ?? ($settings['sms_provider'] ?? 'bulksmsbd'));
        $credentials = $gateway?->credentials ?? [];
        $apiKey = $credentials['api_key'] ?? ($settings['sms_api_key'] ?? '');

        if (empty($apiKey)) {
            return [
                'success' => false,
                'balance' => '0.00',
                'formatted' => 'API Key Required',
                'raw' => 'No API Key configured'
            ];
        }

        try {
            if ($provider === 'bulksmsbd') {
                // The gateway stores only the endpoint; credentials are appended server-side.
                $url = $gateway?->balance_api_url ?: 'https://bulksmsbd.net/api/getBalanceApi';
                $urlParts = parse_url($url);
                $query = [];
                parse_str($urlParts['query'] ?? '', $query);
                if (! array_key_exists('api_key', $query)) {
                    $query['api_key'] = $apiKey;
                }
                $url = ($urlParts['scheme'] ?? 'https') . '://' . ($urlParts['host'] ?? '')
                    . (isset($urlParts['port']) ? ':' . $urlParts['port'] : '')
                    . ($urlParts['path'] ?? '')
                    . ($query ? '?' . http_build_query($query) : '');
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($curlError) {
                    throw new \Exception("cURL Error: " . $curlError);
                }

                $data = json_decode($response, true);
                if (is_array($data) && isset($data['balance'])) {
                    $balanceNum = (float)$data['balance'];
                    return [
                        'success' => true,
                        'balance' => number_format($balanceNum, 2),
                        'formatted' => '৳ ' . number_format($balanceNum, 2),
                        'raw' => $data,
                        'provider' => 'BulkSMS BD',
                    ];
                } elseif (is_numeric(trim($response))) {
                    $balanceNum = (float)trim($response);
                    return [
                        'success' => true,
                        'balance' => number_format($balanceNum, 2),
                        'formatted' => '৳ ' . number_format($balanceNum, 2),
                        'raw' => $response,
                        'provider' => 'BulkSMS BD',
                    ];
                }

                return [
                    'success' => false,
                    'balance' => '0.00',
                    'formatted' => 'Invalid API Response',
                    'raw' => $response,
                    'provider' => 'BulkSMS BD',
                ];
            } elseif ($provider === 'greenweb') {
                $url = ($gateway?->balance_api_url ?: "http://api.greenweb.com.bd/g_api.php") . (str_contains($gateway?->balance_api_url ?? '', '?') ? '&' : '?') . "token=" . urlencode($apiKey) . "&balance";
                $res = Http::timeout(10)->get($url);
                $body = trim($res->body());
                return [
                    'success' => true,
                    'balance' => $body,
                    'formatted' => $body . ' SMS',
                    'raw' => $body,
                    'provider' => 'GreenWeb BD',
                ];
            }
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'balance' => '0.00',
                'formatted' => 'Error checking balance',
                'error' => $e->getMessage()
            ];
        }

        return [
            'success' => false,
            'balance' => '0.00',
            'formatted' => 'Not supported'
        ];
    }

    public static function activeGateway(): ?OwnerSmsGateway
    {
        return OwnerSmsGateway::query()->where('is_active', true)->latest('id')->first();
    }

    /**
     * Helper to format BD numbers into 8801XXXXXXXXX standard
     */
    public static function formatNumber(string $number): string
    {
        $clean = preg_replace('/[^0-9]/', '', $number);
        if (str_starts_with($clean, '880')) {
            return $clean;
        } elseif (str_starts_with($clean, '0')) {
            return '88' . $clean;
        } elseif (strlen($clean) === 10 && str_starts_with($clean, '1')) {
            return '880' . $clean;
        }
        return $clean;
    }
}
