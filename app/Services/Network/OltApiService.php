<?php

namespace App\Services\Network;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantCustomer;
use App\Models\TenantOltSyncRun;
use App\Services\Network\Olt\NormalizedOnuRecord;
use App\Services\Network\Olt\HsgqDriver;
use App\Services\Network\Olt\OltDriverManager;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class OltApiService
{
    private const VSOL_PINNED_HOST = '103.59.177.137';
    private const VSOL_PINNED_PORT = 8082;
    private const VSOL_PUBLIC_KEY_PIN = 'sha256//JzvMl+pQa+u5GXq637MZzQ1VnEH9FhkZ7StTN/yes1g=';
    protected int $timeout = 15;

    /**
     * Get or create session token for OLT Web API (supports FastCGI, HSGQ/VSOL-JSON, VSOL-HTTPS, UniMars/CoreLink)
     */
    public function getToken(string $ip, int $port, string $username, string $password, bool $forceRefresh = false): ?string
    {
        $cacheKey = 'olt_token_' . hash('sha256', json_encode([$ip, $port, $username, hash_hmac('sha256', $password, (string) config('app.key'))]));
        $driverKey = "olt_driver_{$ip}_{$port}";

        if (!$forceRefresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $knownDriver = Cache::get($driverKey);

        if ($knownDriver === 'ecom_optic' || ($ip === '103.74.11.64' && $port === 1237)) {
            $token = $this->attemptEcomOpticLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'ecom_optic', now()->addDays(7));
                Cache::put("olt_proto_{$ip}_{$port}", 'https', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        // 0. Legacy lighttpd CGI OLTs (login.php + cookie session, commonly port 8085)
        if ($knownDriver === 'legacy_cgi' || $port === 8085) {
            $token = $this->attemptLegacyCgiLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'legacy_cgi', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        // 1. UniMars / CoreLink (Port 8084 style)
        if ($knownDriver === 'unimars') {
            $token = $this->attemptUniMarsLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'unimars', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        // 2. VSOL HTTPS (Port 8082 style)
        if ($knownDriver === 'vsol_https') {
            $token = $this->attemptVsolHttpsLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'vsol_https', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        // 3. HSGQ / VSOL-JSON (Port 8083 style)
        if ($knownDriver === 'hsgq') {
            $token = $this->attemptHsgqLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'hsgq', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }

            $token = $this->attemptFastCgiLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'fastcgi', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        if ($knownDriver === 'fastcgi') {
            $token = $this->attemptFastCgiLogin($ip, $port, $username, $password);
            if ($token) {
                Cache::put($driverKey, 'fastcgi', now()->addDays(7));
                Cache::put($cacheKey, $token, now()->addMinutes(15));
                return $token;
            }
        }

        // 4. Dynamic Auto-Detection for ANY newly added OLT (non-blocking fallback order)
        $token = $this->attemptFastCgiLogin($ip, $port, $username, $password);
        if ($token) {
            Cache::put($driverKey, 'fastcgi', now()->addDays(7));
            Cache::put($cacheKey, $token, now()->addMinutes(15));
            return $token;
        }

        $token = $this->attemptHsgqLogin($ip, $port, $username, $password);
        if ($token) {
            Cache::put($driverKey, 'hsgq', now()->addDays(7));
            Cache::put($cacheKey, $token, now()->addMinutes(15));
            return $token;
        }

        $token = $this->attemptUniMarsLogin($ip, $port, $username, $password);
        if ($token) {
            Cache::put($driverKey, 'unimars', now()->addDays(7));
            Cache::put($cacheKey, $token, now()->addMinutes(15));
            return $token;
        }

        $token = $this->attemptVsolHttpsLogin($ip, $port, $username, $password);
        if ($token) {
            Cache::put($driverKey, 'vsol_https', now()->addDays(7));
            Cache::put($cacheKey, $token, now()->addMinutes(15));
            return $token;
        }

        return null;
    }

    protected function attemptEcomOpticLogin(string $ip, int $port, string $username, string $password): ?string
    {
        if ($ip !== '103.74.11.64' || $port !== 1237) return null;
        $payload = \App\Services\Network\Olt\EcomOpticAuthenticationAdapter::loginRequest($username, $password);
        $response = Http::withoutVerifying()->withOptions(['allow_redirects' => false])->timeout(12)->withHeaders($payload['headers'])->post("https://{$ip}:{$port}/cgi-bin/h.cgi?module=sys_login", $payload['json']);
        $json = $response->json();
        return $response->successful() && is_array($json) && ($json['code'] ?? null) === 0 && is_string($json['data']['token'] ?? null) ? $json['data']['token'] : null;
    }

    /**
     * Raw HTTP helper for embedded Boa / UniMars OLTs
     */
    public function sendUniMarsRequest(string $ip, int $port, string $body, int $timeout = 4): ?string
    {
        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
        if (!$fp) return null;

        $referer = str_starts_with($body, 'set=login')
            ? "http://{$ip}:{$port}/"
            : (str_starts_with($body, 'get=sysinfo2') ? "http://{$ip}:{$port}/m/system_info.htm" : "http://{$ip}:{$port}/m/onu_all_onu.htm");

        $len = strlen($body);
        $req = "POST /sw.cgi HTTP/1.1\r\n" .
               "Host: {$ip}:{$port}\r\n" .
               "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n" .
               "Accept: text/javascript, text/html, application/xml, text/xml, */*\r\n" .
               "X-Requested-With: XMLHttpRequest\r\n" .
               "Origin: http://{$ip}:{$port}\r\n" .
               "Content-Type: uni_mars_ap\r\n" .
               "Referer: {$referer}\r\n" .
               "Content-Length: {$len}\r\n" .
               "Connection: close\r\n\r\n" .
               $body;

        fwrite($fp, $req);
        $response = '';
        while (!feof($fp)) {
            $response .= fgets($fp, 1024);
        }
        fclose($fp);

        if (str_contains($response, "\r\n\r\n")) {
            $parts = explode("\r\n\r\n", $response, 2);
            return $parts[1] ?? null;
        }

        return $response;
    }

    /**
     * Driver 1: FastCGI Login (/cgi-bin/h.cgi?module=sys_login)
     */
    protected function attemptFastCgiLogin(string $ip, int $port, string $username, string $password): ?string
    {
        $protocols = ['https', 'http'];

        foreach ($protocols as $proto) {
            try {
                $url = "{$proto}://{$ip}:{$port}/cgi-bin/h.cgi?module=sys_login";
                $pwdMd5 = md5($password);

                $response = Http::withoutVerifying()
                    ->timeout(5)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ])
                    ->post($url, [
                        'Usrname' => $username,
                        'Password' => $pwdMd5,
                    ]);

                if ($response->successful()) {
                    $token = $response->header('token') ?: $response->header('Token');
                    if ($token) {
                        Cache::put("olt_proto_{$ip}_{$port}", $proto, now()->addDays(7));
                        return $token;
                    }

                    $data = $response->json();
                    if (isset($data['data']['token']) && !empty($data['data']['token'])) {
                        Cache::put("olt_proto_{$ip}_{$port}", $proto, now()->addDays(7));
                        return $data['data']['token'];
                    }
                    if (isset($data['token']) && !empty($data['token'])) {
                        Cache::put("olt_proto_{$ip}_{$port}", $proto, now()->addDays(7));
                        return $data['token'];
                    }
                }
            } catch (Exception $e) {
                // Continue fallback
            }
        }
        return null;
    }

    /**
     * Legacy EPON/FD1108-style web login: POST /cgi/login.php and retain cookies.
     */
    protected function attemptLegacyCgiLogin(string $ip, int $port, string $username, string $password): ?string
    {
        try {
            $base = "http://{$ip}:{$port}";
            $response = Http::withoutRedirecting()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0',
                    'Expect' => '',
                ])
                ->timeout(8)
                ->asForm()
                ->post("{$base}/cgi/login.php", [
                    'username' => $username,
                    'passwd' => $password,
                    'setLang' => 'en',
                ]);

            if ($response->failed()) {
                return null;
            }

            $cookies = collect($response->cookies()->toArray())
                ->map(fn (array $cookie) => ($cookie['Name'] ?? '') . '=' . ($cookie['Value'] ?? ''))
                ->filter()
                ->implode('; ');

            return $cookies !== '' ? base64_encode($cookies) : null;
        } catch (Exception $e) {
            Log::warning("Legacy CGI OLT login failed for {$ip}:{$port}: " . $e->getMessage());
            return null;
        }
    }

    public function fetchLegacyCgiPage(string $ip, int $port, string $username, string $password, string $path): ?string
    {
        $cookieToken = $this->getToken($ip, $port, $username, $password);
        return $cookieToken ? $this->legacyCgiRequest($ip, $port, $cookieToken, $path) : null;
    }

    protected function legacyCgiRequest(string $ip, int $port, string $cookieToken, string $path): ?string
    {
        try {
            $cookies = base64_decode($cookieToken, true);
            if (!$cookies) return null;

            $response = Http::withoutRedirecting()
                ->withHeaders(['User-Agent' => 'Mozilla/5.0', 'Cookie' => $cookies])
                ->timeout(8)
                ->get("http://{$ip}:{$port}/cgi/{$path}");

            return $response->successful() ? $response->body() : null;
        } catch (Exception $e) {
            Log::warning("Legacy CGI OLT request failed for {$ip}:{$port}: " . $e->getMessage());
            return null;
        }
    }

    protected function legacyCgiField(string $html, string $label): ?string
    {
        $quoted = preg_quote($label, '/');
        if (preg_match("/<li>\\s*<span>{$quoted}<a>.*?<\\/a><\\/span>(.*?)<\\/li>/is", $html, $m)) {
            $value = trim(html_entity_decode(strip_tags($m[1])));
            $value = preg_replace('/[\\x00-\\x1F\\x7F]/', '', $value) ?? $value;
            if (function_exists('mb_check_encoding') && !mb_check_encoding($value, 'UTF-8')) {
                $value = @iconv('ISO-8859-1', 'UTF-8//IGNORE', $value) ?: '';
            } else {
                $value = @iconv('UTF-8', 'UTF-8//IGNORE', $value) ?: '';
            }
            return $value !== '' ? $value : null;
        }
        return null;
    }

    protected function legacyCgiInputValue(string $html, string $field): ?string
    {
        $quoted = preg_quote($field, '/');
        if (preg_match("/<input[^>]+name=[\\\"']{$quoted}[\\\"'][^>]+value=[\\\"']?([^\\\"' >]+)/i", $html, $m)) {
            $value = trim(html_entity_decode($m[1]));
            return $value !== '' ? $value : null;
        }
        return null;
    }

    /**
     * Driver 2: HSGQ / VSOL JSON Login (/userlogin?form=login)
     */
    protected function attemptHsgqLogin(string $ip, int $port, string $username, string $password): ?string
    {
        try {
            $url = "http://{$ip}:{$port}/userlogin?form=login";
            $key = md5("{$username}:{$password}");
            $value = base64_encode($password);

            $response = Http::timeout(4)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($url, [
                    'method' => 'set',
                    'param' => [
                        'name' => $username,
                        'key' => $key,
                        'value' => $value,
                        'captcha_v' => '',
                        'captcha_f' => '',
                    ]
                ]);

            if ($response->successful()) {
                $headers = $response->headers();
                $token = $headers['X-Token'][0] ?? ($headers['x-token'][0] ?? ($response->header('X-Token') ?: $response->header('x-token')));
                if ($token) return $token;

                $data = $response->json();
                if (isset($data['data']['token'])) return $data['data']['token'];
                if (isset($data['token'])) return $data['token'];
            }
        } catch (Exception $e) {
            // Continue fallback
        }
        return null;
    }

    /**
     * Driver 3: VSOL HTTPS Web Login (/action/main.html)
     */
    protected function attemptVsolHttpsLogin(string $ip, int $port, string $username, string $password): ?string
    {
        $cookieKey = hash('sha256', json_encode([$ip, $port, $username, hash_hmac('sha256', $password, (string) config('app.key'))]));
        $cookieFile = storage_path("framework/cache/vsol_cookie_{$cookieKey}.txt");
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://{$ip}:{$port}/action/main.html");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $this->applyVsolPin($ch, $ip, $port);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'user' => $username,
                'pass' => $password,
                'who'  => '100',
            ]));
            $res = curl_exec($ch);

            if ($res && (str_contains($res, 'systeminfo.html') || str_contains($res, 'mainFrame') || str_contains($res, 'Device Status'))) {
                return 'vsol_session_' . md5("{$ip}_{$port}_{$username}");
            }
        } catch (Exception $e) {
            // Continue fallback
        }
        return null;
    }

    /**
     * Driver 4: UniMars / CoreLink Login (/sw.cgi with uni_mars_ap)
     */
    protected function attemptUniMarsLogin(string $ip, int $port, string $username, string $password): ?string
    {
        try {
            $sid = base64_encode("{$username}&{$password}");
            $body = $this->sendUniMarsRequest($ip, $port, "set=login&user={$sid}");

            if ($body && (str_contains($body, '<item name="method" value="0"') || str_contains($body, 'value="0"'))) {
                return 'unimars_session_' . md5("{$ip}_{$port}_{$username}");
            }
        } catch (Exception $e) {
            // Continue fallback
        }
        return null;
    }

    /**
     * Fetch UniMars / CoreLink system info
     */
    public function fetchUniMarsSystemInfo(string $ip, int $port, string $username, string $password): ?array
    {
        try {
            $base = "http://{$ip}:{$port}/sw.cgi";
            $headers = ['Content-Type' => 'uni_mars_ap', 'X-Requested-With' => 'XMLHttpRequest', 'Origin' => "http://{$ip}:{$port}", 'Referer' => "http://{$ip}:{$port}/m/system_info.htm", 'Accept' => '*/*'];
            Http::timeout(10)->withHeaders($headers)->withBody('set=login&user='.base64_encode("{$username}&{$password}"), 'uni_mars_ap')->post($base);
            $browserResponse = Http::timeout(10)->withHeaders($headers)->withBody('get=sysinfo2&sysunit=1', 'uni_mars_ap')->post($base);
            $browserXml = @simplexml_load_string($browserResponse->body());
            if ($browserXml && isset($browserXml->item)) { $info = []; foreach ($browserXml->item as $item) foreach ($item->attributes() as $key => $value) $info[(string) $key] = (string) $value; if ($info) return $info; }
            $sid = base64_encode("{$username}&{$password}");
            $this->sendUniMarsRequest($ip, $port, "set=login&user={$sid}");
            $body = $this->sendUniMarsRequest($ip, $port, "get=sysinfo2&sysunit=1");

            if ($body && str_contains($body, '<xml>')) {
                $xml = @simplexml_load_string($body);
                if ($xml && isset($xml->item)) {
                    $info = [];
                    foreach ($xml->item as $item) {
                        foreach ($item->attributes() as $k => $v) {
                            $info[(string)$k] = (string)$v;
                        }
                    }
                    return $info;
                }
            }
        } catch (Exception $e) {
            Log::warning("UniMars fetch info error: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Fetch VSOL HTML Pages over HTTPS with session persistence & auto re-login
     */
    public function fetchVsolHtmlPage(string $ip, int $port, string $username, string $password, string $page, array $postData = []): ?string
    {
        $cookieKey = hash('sha256', json_encode([$ip, $port, $username, hash_hmac('sha256', $password, (string) config('app.key'))]));
        $cookieFile = storage_path("framework/cache/vsol_cookie_{$cookieKey}.txt");

        $execCurl = function($targetUrl, $data = null) use ($cookieFile, $ip, $port) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $targetUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $this->applyVsolPin($ch, $ip, $port);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            return ['code' => $code, 'body' => $res];
        };

        try {
            $pageUrl = "https://{$ip}:{$port}/action/{$page}";

            // If cookie file doesn't exist or is older than 5 minutes, login first
            if (!file_exists($cookieFile) || (time() - filemtime($cookieFile) > 300)) {
                $execCurl("https://{$ip}:{$port}/action/main.html", [
                    'user' => $username,
                    'pass' => $password,
                    'who'  => '100'
                ]);
            }

            // Fetch target page
            $res = $execCurl($pageUrl, !empty($postData) ? $postData : null);

            // If redirected to login or unauthenticated response received, re-login and retry
            if ($res['code'] === 302 || empty($res['body']) || str_contains($res['body'], 'login_first.html') || str_contains($res['body'], 'login.html')) {
                $loginRes = $execCurl("https://{$ip}:{$port}/action/main.html", [
                    'user' => $username,
                    'pass' => $password,
                    'who'  => '100'
                ]);
                if (!empty($loginRes['body']) && (str_contains($loginRes['body'], 'systeminfo.html') || str_contains($loginRes['body'], 'mainFrame'))) {
                    $res = $execCurl($pageUrl, !empty($postData) ? $postData : null);
                }
            }

            if ($res['code'] === 200 && !empty($res['body']) && !str_contains($res['body'], 'login_first.html')) {
                return $res['body'];
            }
        } catch (Exception $e) {
            Log::warning("VSOL fetch page {$page} error: " . $e->getMessage());
        }

        return null;
    }

    private function applyVsolPin($ch, string $ip, int $port): void
    {
        if ($ip === self::VSOL_PINNED_HOST && $port === self::VSOL_PINNED_PORT) {
            curl_setopt($ch, CURLOPT_PINNEDPUBLICKEY, self::VSOL_PUBLIC_KEY_PIN);
        }
    }

    /**
     * Generic module request for FastCGI OLT
     */
    public function getModule(string $ip, int $port, string $username, string $password, string $module): ?array
    {
        $token = $this->getToken($ip, $port, $username, $password);
        if (!$token) return null;

        $proto = Cache::get("olt_proto_{$ip}_{$port}") ?: 'http';
        $url = "{$proto}://{$ip}:{$port}/cgi-bin/h.cgi?module={$module}";
        try {
            $response = Http::withoutVerifying()
                ->timeout($this->timeout)
                ->withHeaders([
                    'token' => $token,
                    'Accept' => 'application/json',
                ])
                ->get($url);

            $json = $response->json();
            $responseDescription = is_array($json) ? strtolower((string) ($json['description'] ?? '')) : '';
            $tokenInvalid = $responseDescription !== '' && (
                str_contains($responseDescription, 'token is not valid') ||
                str_contains($responseDescription, 'token expired') ||
                str_contains($responseDescription, 'illegal token')
            );
            if ($response->status() === 401 || $response->status() === 403 || $tokenInvalid || (is_array($json) && isset($json['code']) && in_array($json['code'], [1, 2]))) {
                $token = $this->getToken($ip, $port, $username, $password, true);
                if ($token) {
                    $proto = Cache::get("olt_proto_{$ip}_{$port}") ?: 'http';
                    $url = "{$proto}://{$ip}:{$port}/cgi-bin/h.cgi?module={$module}";
                    $response = Http::withoutVerifying()
                        ->timeout($this->timeout)
                        ->withHeaders([
                            'token' => $token,
                            'Accept' => 'application/json',
                        ])
                        ->get($url);
                    $json = $response->json();
                }
            }

            if ($response->successful()) {
                if (isset($json['data'])) return $json['data'];
                return $json;
            }
        } catch (Exception $e) {
            Log::warning("OLT getModule ({$module}) error: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Generic HSGQ API request with fail-fast connect timeout and short
     * circuit-breaker cooldown to avoid hammering stalled embedded OLT servers.
     */
    public function getHsgqEndpoint(string $ip, int $port, string $username, string $password, string $endpoint): ?array
    {
        $cooldownKey = "hsgq_unreachable_{$ip}_{$port}";
        $failCountKey = "hsgq_fail_count_{$ip}_{$port}";
        if (Cache::get($cooldownKey)) {
            return null;
        }

        $token = $this->getToken($ip, $port, $username, $password);
        if (!$token) return null;

        $url = "http://{$ip}:{$port}/{$endpoint}";
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::connectTimeout(8)
                    ->timeout(15)
                    ->withHeaders([
                        'X-Token' => $token,
                        'Accept' => 'application/json',
                    ])
                    ->get($url);

                $json = $response->json();
                if ($response->status() === 401 || $response->status() === 403 || (is_array($json) && isset($json['message']) && str_contains(strtolower($json['message']), 'token'))) {
                    $token = $this->getToken($ip, $port, $username, $password, true);
                    if ($token) {
                        $response = Http::connectTimeout(8)
                            ->timeout(15)
                            ->withHeaders([
                                'X-Token' => $token,
                                'Accept' => 'application/json',
                            ])
                            ->get($url);
                    }
                }

                if ($response->successful()) {
                    Cache::forget($cooldownKey);
                    Cache::forget($failCountKey);
                    return $response->json();
                }
            } catch (Exception $e) {
                $msg = $e->getMessage();
                $isConnectFailure = str_contains($msg, 'cURL error 28')
                    || str_contains($msg, 'cURL error 7')
                    || str_contains($msg, 'Connection timed out')
                    || str_contains($msg, 'Failed to connect');

                if ($isConnectFailure && $attempt === 2) {
                    $fails = (int) Cache::get($failCountKey, 0) + 1;
                    Cache::put($failCountKey, $fails, now()->addMinutes(2));
                    if ($fails >= 2) {
                        Cache::put($cooldownKey, true, now()->addSeconds(30));
                        Log::warning("HSGQ {$ip}:{$port} unreachable on ({$endpoint}) after {$fails} consecutive endpoint failures; pausing calls for 30s: {$msg}");
                    } else {
                        Log::warning("HSGQ {$ip}:{$port} slow/timeout on ({$endpoint}); continuing with remaining endpoints: {$msg}");
                    }
                    return null;
                }

                Log::warning("HSGQ getEndpoint ({$endpoint}) attempt {$attempt} error: {$msg}");
                if ($attempt < 2) {
                    usleep(500000); // 500ms before retry
                }
            }
        }
        return null;
    }

    /**
     * Optical list for FastCGI OLT
     */
    public function getOpticalList(string $ip, int $port, string $username, string $password, string $ponId): ?array
    {
        $token = $this->getToken($ip, $port, $username, $password);
        if (!$token) return null;

        $proto = Cache::get("olt_proto_{$ip}_{$port}") ?: 'http';
        $endpoints = [
            "ont_optical_list_get&PonId={$ponId}",
            "onu_optical_list_get&PonId={$ponId}",
        ];

        $isTokenInvalid = static function ($response, $json): bool {
            $desc = is_array($json) ? strtolower((string) ($json['description'] ?? '')) : '';
            $descInvalid = $desc !== '' && (
                str_contains($desc, 'token is not valid') ||
                str_contains($desc, 'token expired') ||
                str_contains($desc, 'illegal token')
            );
            return $response->status() === 401
                || $response->status() === 403
                || $descInvalid
                || (is_array($json) && isset($json['code']) && in_array($json['code'], [1, 2], true));
        };

        $fetchJson = function (string $module, string &$token, string &$proto) use ($ip, $port, $username, $password, $isTokenInvalid) {
            $url = "{$proto}://{$ip}:{$port}/cgi-bin/h.cgi?module={$module}";
            $response = Http::withoutVerifying()
                ->timeout($this->timeout)
                ->withHeaders(['token' => $token, 'Accept' => 'application/json'])
                ->get($url);

            $json = $response->json();
            if ($isTokenInvalid($response, $json)) {
                $freshToken = $this->getToken($ip, $port, $username, $password, true);
                if ($freshToken) {
                    $token = $freshToken;
                    $proto = Cache::get("olt_proto_{$ip}_{$port}") ?: 'http';
                    $url = "{$proto}://{$ip}:{$port}/cgi-bin/h.cgi?module={$module}";
                    $response = Http::withoutVerifying()
                        ->timeout($this->timeout)
                        ->withHeaders(['token' => $token, 'Accept' => 'application/json'])
                        ->get($url);
                    $json = $response->json();
                }
            }

            return [$response, $json];
        };

        foreach ($endpoints as $ep) {
            try {
                [$response, $data] = $fetchJson($ep, $token, $proto);

                if ($response->successful()) {
                    $payload = is_array($data['data'] ?? null) ? $data['data'] : $data;
                    $firstPage = is_array($payload['list'] ?? null) ? $payload['list'] : [];
                    if ($firstPage !== []) {
                        $allRows = $firstPage;
                        $reportedPageSize = (int) ($payload['PageSize'] ?? 0);
                        $pageTotal = (int) ($payload['PageTotal'] ?? count($firstPage));
                        if ($pageTotal > count($allRows)) {
                            $pageSize = $reportedPageSize > 0 ? $reportedPageSize : max(1, count($firstPage));
                            $pageCount = (int) ceil($pageTotal / $pageSize);
                            for ($page = 2; $page <= $pageCount; $page++) {
                                [$pageResponse, $pageData] = $fetchJson("{$ep}&PageNumber={$page}", $token, $proto);
                                if (!$pageResponse->successful()) break;
                                $pagePayload = is_array($pageData['data'] ?? null) ? $pageData['data'] : $pageData;
                                $pageRows = is_array($pagePayload['list'] ?? null) ? $pagePayload['list'] : [];
                                if ($pageRows === []) break;
                                $allRows = array_merge($allRows, $pageRows);
                                if (count($allRows) >= $pageTotal) break;
                            }
                        }
                        return $allRows;
                    }
                }
            } catch (Exception $e) {
                Log::warning("OLT getOpticalList error: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Live Test Connection
     */
    public function testConnection(string $ip, int $port, string $username, string $password, string $vendor = 'EPON OLT'): array
    {
        $start = microtime(true);
        $inventoryComplete = true;
        $token = $this->getToken($ip, $port, $username, $password, true);

        if (!$token) {
            return [
                'success' => false,
                'message' => 'Connection failed: Unable to authenticate with OLT. Check IP, Port, and Credentials.',
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
            ];
        }

        $driverKey = "olt_driver_{$ip}_{$port}";
        $driver = Cache::get($driverKey);

        if ($driver === 'legacy_cgi') {
            return [
                'success' => true,
                'message' => 'Connected successfully to legacy CGI OLT Web Interface.',
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                'device_info' => [
                    'model' => 'EPON OLT',
                    'pon_ports' => 4,
                ],
            ];
        }

        // 1. UniMars / CoreLink
        if ($driver === 'unimars' || str_contains(strtolower($vendor), 'core') || str_contains(strtolower($vendor), 'mars')) {
            $sysInfo = $this->fetchUniMarsSystemInfo($ip, $port, $username, $password);
            $latency = round((microtime(true) - $start) * 1000, 1);

            $uptimeStr = null;
            if (!empty($sysInfo['uptime'])) {
                $parts = explode('?', $sysInfo['uptime']);
                if (count($parts) >= 4) {
                    $uptimeStr = "{$parts[0]}d {$parts[1]}h {$parts[2]}m {$parts[3]}s";
                }
            }

            $sid = base64_encode("{$username}&{$password}");
            $this->sendUniMarsRequest($ip, $port, "set=login&user={$sid}");
            $onuBody = $this->sendUniMarsRequest($ip, $port, "get=onualllist&sysUnit=1");
            $totalOnus = 0;
            $onlineOnus = 0;
            if ($onuBody) {
                preg_match_all('/<item onu="([^"]+)"/i', $onuBody, $m);
                $totalOnus = count($m[1] ?? []);
                foreach ($m[1] ?? [] as $onuStr) {
                    $cols = explode(',', $onuStr);
                    if (isset($cols[3]) && strtolower($cols[3]) === 'up') {
                        $onlineOnus++;
                    }
                }
            }

            return [
                'success' => $inventoryComplete,
                'message' => 'Connected successfully to CoreLink / UniMars OLT.',
                'latency_ms' => $latency,
                'device_info' => [
                    'model' => $sysInfo['product_name'] ?? 'CW2P1P / HA7302V',
                    'hardware' => $sysInfo['hw_version'] ?? 'V2.0',
                    'firmware' => $sysInfo['sw_version'] ?? 'V1.1.11',
                    'mac' => $sysInfo['mac'] ?? null,
                    'serial' => $sysInfo['sn'] ?? null,
                    'uptime' => $uptimeStr,
                    'total_onus' => $totalOnus,
                    'online_onus' => $onlineOnus,
                    'offline_onus' => max(0, $totalOnus - $onlineOnus),
                    'pon_ports' => 2,
                ],
            ];
        }

        // 2. VSOL HTTPS Web
        if ($driver === 'vsol_https') {
            $sysHtml = $this->fetchVsolHtmlPage($ip, $port, $username, $password, 'systeminfo.html');
            $latency = round((microtime(true) - $start) * 1000, 1);

            if (!$sysHtml) {
                return [
                    'success' => false,
                    'message' => 'Connection failed: Unable to authenticate or fetch system info from VSOL OLT. Verify IP, Port, Username and Password.',
                    'latency_ms' => $latency,
                ];
            }

            $firmware = null;
            $mac = null;
            $uptime = null;
            $serialNumber = null;
            $hardware = null;
            $deviceModel = null;
            if (preg_match('/Serial Number.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $serialNumber = trim($m[1]);
            if (preg_match('/Hardware Version.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $hardware = trim($m[1]);
            if (preg_match('/Firmware Version.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $firmware = trim($m[1]);
            if (preg_match('/MAC Address.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $mac = trim($m[1]);
            if (preg_match('/Device Model.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $deviceModel = trim($m[1]);
            if (preg_match('/Running Time.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $uptime = trim($m[1]);
            if (!$uptime && preg_match('/System Up Time.*?<\/td>\s*<td[^>]*>([^<]+)<\/td>/is', $sysHtml, $m)) $uptime = trim($m[1]);

            $modelName = !empty($deviceModel) ? "VSOL {$deviceModel} (V1600D4)" : 'VSOL V1600D4';

            return [
                'success' => $inventoryComplete,
                'message' => 'Connected successfully to VSOL HTTPS OLT Gateway.',
                'latency_ms' => $latency,
                'device_info' => [
                    'model' => $modelName,
                    'hardware' => $hardware,
                    'serial' => $serialNumber,
                    'firmware' => $firmware,
                    'mac' => $mac,
                    'uptime' => $uptime,
                    'pon_ports' => 4,
                ],
            ];
        }

        // 3. HSGQ JSON-RPC
        if (str_starts_with((string) $driver, 'hsgq')) {
            $boardRes = $this->getHsgqEndpoint($ip, $port, $username, $password, 'board?info=system');
            $latency = round((microtime(true) - $start) * 1000, 1);
            $sys = $boardRes['data'] ?? [];

            return [
                'success' => true,
                'message' => 'Connected successfully to HSGQ Web API.',
                'latency_ms' => $latency,
                'device_info' => [
                    'model' => $sys['board_type'] ?? 'HSGQ EPON/GPON OLT',
                    'firmware' => $sys['firmware_version'] ?? null,
                    'mac' => $sys['system_mac'] ?? null,
                    'uptime' => isset($sys['running_time']) ? gmdate("z\d H\h i\m s\s", (int)$sys['running_time']) : null,
                    'pon_ports' => 4,
                ],
            ];
        }

        // 4. FastCGI
        $sysDevInfo = $this->getModule($ip, $port, $username, $password, 'sys_dev_info');
        $sysInfo = !empty($sysDevInfo) ? $sysDevInfo : $this->getModule($ip, $port, $username, $password, 'sys_info');
        $latency = round((microtime(true) - $start) * 1000, 1);

        $uptimeStr = null;
        if (!empty($sysInfo['Uptime'])) {
            $upSec = floor((int)$sysInfo['Uptime'] / 1000);
            $upDays = floor($upSec / 86400);
            $upHours = floor(($upSec % 86400) / 3600);
            $upMins = floor(($upSec % 3600) / 60);
            $uptimeStr = "{$upDays}d {$upHours}h {$upMins}m";
        }

        return [
            'success' => true,
            'message' => 'Connected successfully to FastCGI OLT Web API.',
            'latency_ms' => $latency,
            'device_info' => [
                'model' => $sysInfo['Model'] ?? ($sysInfo['product_type'] ?? ($sysInfo['board_type'] ?? 'EPON OLT')),
                'hardware' => $sysInfo['Hardware'] ?? ($sysInfo['hard_ver'] ?? null),
                'firmware' => $sysInfo['Firmware'] ?? ($sysInfo['soft_ver'] ?? null),
                'mac' => $sysInfo['DevMacAddr'] ?? ($sysInfo['mac'] ?? null),
                'serial' => $sysInfo['SnNum'] ?? null,
                'uptime' => $uptimeStr ?? ($sysInfo['sys_time'] ?? null),
                'pon_ports' => 8,
            ],
        ];
    }

    /**
     * Sync OLT State & Discover/Update all ONUs (with accurate active pruning)
     */
    public function syncOlt(TenantOlt $olt, string $trigger = 'manual'): array
    {
        $startedAt = now();
        $startMicro = microtime(true);
        $driver = (new OltDriverManager($this))->resolve($olt);

        try {
            $result = $driver->syncOnus($olt);
        } catch (\Throwable $e) {
            $result = [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }

        $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
        $completedAt = now();
        $isSuccess = !empty($result['success']);

        if ($isSuccess) {
            app(OnuLinkService::class)->linkTenant($olt->tenant_id);
        }

        // Record real sync telemetry consistently for ALL drivers (without duplicating rows).
        try {
            $errorSummary = $isSuccess ? null : mb_substr((string) ($result['message'] ?? 'OLT synchronization failed.'), 0, 500);
            $onusSeen = (int) ($result['total_onus'] ?? $result['onus_seen'] ?? TenantOnu::where('olt_id', $olt->id)->count());
            $onusOnline = (int) ($result['online_onus'] ?? $result['onus_online'] ?? TenantOnu::where('olt_id', $olt->id)->whereIn('status', ['online', 'active'])->count());

            $existingRun = TenantOltSyncRun::where('olt_id', $olt->id)
                ->where('created_at', '>=', $startedAt->copy()->subSecond())
                ->orderByDesc('id')
                ->first();

            if ($existingRun) {
                $existingRun->update([
                    'trigger' => $trigger,
                    'duration_ms' => $existingRun->duration_ms ?? $durationMs,
                    'status' => $isSuccess ? 'completed' : 'failed',
                    'error_summary' => $isSuccess ? $existingRun->error_summary : ($existingRun->error_summary ?: $errorSummary),
                    'completed_at' => $existingRun->completed_at ?? $completedAt,
                ]);
            } else {
                TenantOltSyncRun::create([
                    'tenant_id' => $olt->tenant_id,
                    'olt_id' => $olt->id,
                    'operation_uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'trigger' => $trigger,
                    'status' => $isSuccess ? 'completed' : 'failed',
                    'source' => method_exists($driver, 'vendorKey') ? $driver->vendorKey() : $this->syncSource($olt),
                    'inventory_complete' => $isSuccess ? 1 : 0,
                    'onus_seen' => $onusSeen,
                    'onus_online' => $onusOnline,
                    'router_macs_seen' => 0,
                    'duration_ms' => $durationMs,
                    'started_at' => $startedAt,
                    'completed_at' => $completedAt,
                    'error_summary' => $errorSummary,
                ]);
            }

            if ($isSuccess) {
                $olt->forceFill([
                    'last_ping_at' => $completedAt,
                    'last_error' => null,
                ])->saveQuietly();
            } else {
                $olt->forceFill([
                    'last_error' => $errorSummary,
                ])->saveQuietly();
            }
        } catch (\Throwable $telemetryError) {
            \Log::warning("OLT sync telemetry update failed for OLT {$olt->id}: {$telemetryError->getMessage()}");
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $legacySummary Previously captured legacy result.
     * @return array<string, mixed>
     */
    public function shadowHsgqSync(TenantOlt $olt, array $legacySummary): array
    {
        $driver = new HsgqDriver($this);
        $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt));
        $comparison = $driver->compareSyncSummary($legacySummary, $plan);

        return [
            'driver' => $driver->vendorKey(),
            'write_performed' => false,
            'plan' => $plan,
            'comparison' => $comparison,
        ];
    }

    /**
     * Pin a known device to its explicit protocol before any sync request.
     * Unknown devices retain the legacy detection path until they are verified.
     */
    protected function pinVerifiedDriver(TenantOlt $olt): void
    {
        $driver = (new OltDriverManager($this))->driverKey($olt);
        if (!$driver) {
            return;
        }

        $port = (int) ($olt->web_port ?: 80);

        Cache::put(
            "olt_driver_{$olt->ip_address}_{$port}",
            $driver,
            now()->addDays(7)
        );
    }

    /** Prepare the verified protocol for operations outside a full sync. */
    public function prepareDriver(TenantOlt $olt): void
    {
        $this->pinVerifiedDriver($olt);
    }

    protected function syncSource(TenantOlt $olt): string
    {
        return (string) (Cache::get("olt_driver_{$olt->ip_address}_{$olt->web_port}") ?: strtolower((string) ($olt->vendor ?: 'unknown')));
    }

    /** Return equivalent PON representations used by different firmware versions.
     */
    protected function ponPortAliases(?string $port): array
    {
        $normalized = trim((string) $port);
        $normalized = preg_replace('/^epon/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/^pon/i', '', $normalized) ?? $normalized;
        $normalized = trim($normalized, " /:");
        if ($normalized === '') {
            return [];
        }

        $aliases = [$normalized];
        if (!str_starts_with($normalized, '0/')) {
            $aliases[] = '0/' . $normalized;
        }
        if (preg_match('/^0\/(.+)$/', $normalized, $match)) {
            $aliases[] = $match[1];
        }

        return array_values(array_unique($aliases));
    }

    public function autoLinkCustomerToOnu(TenantOnu $onu, TenantOlt $olt, ?string $routerMac = null, ?string $onuMac = null): void
    {
        app(OnuLinkService::class)->link($onu);
    }

    /**
     * Clean and decode hardware EquipId / Model string
     */
    protected function parseOnuModel(?string $equipId, ?string $vendor = null, ?string $hwVer = null, ?string $name = null): string
    {
        $m = trim((string)$equipId);
        if (str_starts_with($m, '0x') || str_starts_with($m, '0X')) {
            $hex = substr($m, 2);
            $bin = @hex2bin($hex);
            if ($bin !== false) {
                $cleaned = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $bin));
                if (!empty($cleaned)) {
                    $m = $cleaned;
                }
            }
        }

        if (empty($m) || in_array(strtoupper($m), ['ONU', 'EPON', 'XPON', 'GPON', 'NA', 'NULL'])) {
            if (!empty($name) && preg_match('/^([A-Za-z0-9\-_]+)_0\//', $name, $matches)) {
                $candidate = trim($matches[1]);
                if (str_starts_with($candidate, '0x')) {
                    $bin = @hex2bin(substr($candidate, 2));
                    if ($bin !== false) $candidate = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $bin));
                }
                if (!empty($candidate) && !in_array(strtoupper($candidate), ['EPON', 'XPON', 'GPON', 'ONU'])) {
                    $m = $candidate;
                }
            }
        }

        if (in_array(strtoupper($m), ['XPON', 'EPON', 'GPON'])) {
            if (!empty($vendor) && !in_array(strtoupper($vendor), ['EPON', 'XPON', 'GPON', 'ONU'])) {
                $m = "{$vendor} {$m}";
            }
        }

        if (empty($m) || in_array(strtoupper($m), ['ONU', 'NA', 'NULL'])) {
            if (!empty($hwVer) && !in_array($hwVer, ['V1.0', 'V2.0'])) {
                $m = $hwVer;
            } elseif (!empty($vendor) && $vendor !== 'EPON') {
                $m = "{$vendor} ONU";
            } else {
                $m = 'Unknown';
            }
        }

        return $m;
    }

    /**
     * Detect ONU Optical Standard Type (EPON / GPON / XPON)
     */
    protected function detectOnuType(?string $name, ?string $equipId = null, ?string $vendor = null, ?string $oltVendor = null): string
    {
        $haystack = strtoupper("{$name} {$equipId} {$vendor} {$oltVendor}");
        if (str_contains($haystack, 'XPON')) {
            return 'XPON';
        }
        if (str_contains($haystack, 'GPON')) {
            return 'GPON';
        }
        if (str_contains($haystack, 'EPON')) {
            return 'EPON';
        }
        return 'EPON';
    }

    /**
     * Remote Reboot an ONU via OLT API
     */
    public function rebootOnu(TenantOlt $olt, string $ponPort, int $onuId): bool
    {
        $this->pinVerifiedDriver($olt);
        return $this->sendOnuCommand($olt, $ponPort, $onuId, 'ont_reboot');
    }

    /**
     * Discover one subscriber ONU from the configured OLT without importing
     * the complete inventory. Each protocol keeps its own endpoint and field
     * matching rules so the customer action remains safe across vendors.
     */
    public function findCustomerOnu(TenantOlt $olt, \App\Models\TenantCustomer $customer): ?array
    {
        $this->pinVerifiedDriver($olt);
        $ip = $olt->ip_address;
        $port = (int) ($olt->web_port ?: 80);
        $username = (string) ($olt->web_username ?? '');
        $password = (string) ($olt->decrypted_web_password ?? '');
        if ($username === '' || $password === '') {
            return null;
        }
        $driver = Cache::get("olt_driver_{$ip}_{$port}") ?: strtolower((string) ($olt->vendor ?: 'unknown'));

        $normalizeMac = static fn ($value): string => strtoupper(preg_replace('/[^a-f0-9]/i', '', (string) $value));
        $customerMacs = array_values(array_filter([
            $normalizeMac($customer->onu_mac_sn ?? null),
            $normalizeMac($customer->mac_address ?? null),
        ]));
        $usernameNeedle = strtolower(trim((string) $customer->username));
        $matches = static function (array $raw) use ($normalizeMac, $customerMacs, $usernameNeedle): bool {
            $macs = [];
            foreach (['mac_address', 'MacAddress', 'Mac', 'MacAddr', 'macaddr', 'onu_mac', 'sn'] as $key) {
                if (!empty($raw[$key])) $macs[] = $normalizeMac($raw[$key]);
            }
            if (array_intersect($customerMacs, array_filter($macs))) return true;
            if ($usernameNeedle !== '') {
                foreach (['name', 'OnuName', 'onu_name', 'username', 'pppoe_username', 'description', 'remark'] as $key) {
                    if (!empty($raw[$key]) && strtolower(trim((string) $raw[$key])) === $usernameNeedle) return true;
                }
            }
            return false;
        };

        if (str_starts_with((string) $driver, 'hsgq')) {
            $response = $this->getHsgqEndpoint($ip, $port, $username, $password, 'onumgmt?form=base-info');
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];
            // HSGQ firmware families expose the learned MAC table under
            // different names. The web UI for HSGQ-E04 uses pon_mac_table;
            // older firmware commonly uses sw_mac_table.
            $learned = $this->getHsgqEndpoint($ip, $port, $username, $password, 'pon_mac_table?t=' . round(microtime(true) * 1000));
            if (!is_array($learned) || !is_array($learned['data'] ?? null)) {
                $learned = $this->getHsgqEndpoint($ip, $port, $username, $password, 'sw_mac_table');
            }
            $learnedByOnu = [];
            foreach (($learned['data'] ?? []) as $macRow) {
                if (!is_array($macRow)) continue;
                $portId = (int) ($macRow['port_id'] ?? $macRow['pon_id'] ?? $macRow['port'] ?? 0);
                $onuId = (int) ($macRow['onu_id'] ?? $macRow['onu'] ?? $macRow['onu_index'] ?? 0);
                $routerMac = $macRow['macaddr'] ?? $macRow['mac_address'] ?? $macRow['mac']
                    ?? $macRow['Mac'] ?? $macRow['MacAddress'] ?? $macRow['learned_mac'] ?? null;
                if ($portId > 0 && $onuId > 0 && $routerMac) {
                    $learnedByOnu["{$portId}:{$onuId}"] = $routerMac;
                    if (in_array($normalizeMac($routerMac), $customerMacs, true)) {
                        return NormalizedOnuRecord::from([
                            'pon_port' => "0/{$portId}",
                            'onu_id' => $onuId,
                            'name' => $macRow['onu_name'] ?? null,
                            'router_mac' => $routerMac,
                            'status' => 'online',
                        ], 'hsgq');
                    }
                }
            }
            foreach ($rows as $raw) {
                if (!is_array($raw)) continue;
                $portId = (int) ($raw['port_id'] ?? $raw['pon_id'] ?? $raw['port'] ?? 1);
                $onuId = (int) ($raw['onu_id'] ?? $raw['onu'] ?? $raw['onu_index'] ?? 0);
                $candidate = $raw;
                if (isset($learnedByOnu["{$portId}:{$onuId}"])) {
                    $candidate['router_mac'] = $learnedByOnu["{$portId}:{$onuId}"];
                }
                if ($matches($candidate)) {
                    return NormalizedOnuRecord::from($candidate, 'hsgq', ['pon_port' => "0/{$portId}"]);
                }
            }
            return null;
        }

        if (in_array($driver, ['fastcgi', 'legacy_cgi'], true)) {
            $portCount = max(1, (int) ($olt->total_pon_ports ?: $olt->pon_ports_count ?: 8));
            for ($pon = 1; $pon <= $portCount; $pon++) {
                $response = $this->getModule($ip, $port, $username, $password, "onu_list_get&PonId={$pon}");
                $rows = $response['list'] ?? $response;
                foreach (is_array($rows) ? $rows : [] as $raw) {
                    if (is_array($raw) && $matches($raw)) {
                        return NormalizedOnuRecord::from($raw, $driver, ['pon_port' => "0/{$pon}"]);
                    }
                }
            }
        }

        return null;
    }

    /** Get live optical telemetry for a specific ONU. */
    public function getOnuOpticalTelemetry(TenantOlt $olt, string $ponPort, int $onuId): ?array
    {
        $this->pinVerifiedDriver($olt);
        $ip = $olt->ip_address;
        $port = (int) ($olt->web_port ?: 80);
        $username = (string) ($olt->web_username ?? '');
        $password = (string) ($olt->decrypted_web_password ?? '');
        if ($username === '' || $password === '') {
            return null;
        }

        $cleanPort = preg_replace('/[^0-9]/', '', substr($ponPort, strrpos($ponPort, '/') ?: 0));
        $ponNumber = is_numeric($cleanPort) && (int)$cleanPort > 0 ? (int)$cleanPort : 1;

        $driverKey = "olt_driver_{$ip}_{$port}";
        $driver = Cache::get($driverKey);

        // A customer-level sync must resolve the OLT driver first. Without
        // this, a newly added OLT could fall through to the wrong endpoint
        // until a full inventory sync had populated the driver cache.
        if (!$driver) {
            $this->getToken($ip, $port, $username, $password);
            $driver = Cache::get($driverKey);
        }

        // Firmware's allow-list endpoint supplies actual per-ONU state and RX.
        if ($driver === 'hsgq') {
            $response = $this->getHsgqEndpoint($ip, $port, $username, $password, 'onu_allow_list?port_id=' . $ponNumber);
            foreach (($response['data'] ?? []) as $row) {
                if ((int) ($row['port_id'] ?? 0) !== $ponNumber || (int) ($row['onu_id'] ?? 0) !== $onuId) continue;
                $rx = trim(str_replace('dBm', '', (string) ($row['receive_power'] ?? '')));
                return [
                    'rx_power_dbm' => is_numeric($rx) ? (float) $rx : null,
                    'tx_power_dbm' => null,
                    'distance_m' => isset($row['distance']) && is_numeric($row['distance']) ? (int) $row['distance'] : null,
                    'temperature' => null, 'voltage' => null,
                    'updated_at' => now()->toIso8601String(), 'source' => 'live',
                ];
            }
            return null;
        }

        // 2. VSOL HTTPS Web Driver (Port 8082)
        if ($driver === 'vsol_https') {
            $opmHtml = $this->fetchVsolHtmlPage($ip, $port, $username, $password, 'onuopmdiag.html', ['select' => (string)$ponNumber]);
            if ($opmHtml && preg_match_all('/<tr>\s*<td[^>]*>EPON0\/(\d+):(\d+)<\/td>\s*<td[^>]*>([0-9a-fA-F:]{17})<\/td>\s*<td[^>]*>([^<]*)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<\/tr>/i', $opmHtml, $opmMatches, PREG_SET_ORDER)) {
                foreach ($opmMatches as $om) {
                    if ((int)$om[1] === $ponNumber && (int)$om[2] === $onuId) {
                        $dist = (int)$om[5];
                        $temp = is_numeric($om[6]) ? (float)$om[6] : null;
                        $volt = is_numeric($om[7]) ? (float)$om[7] : null;
                        $tx = is_numeric($om[9]) ? (float)$om[9] : null;
                        $rx = is_numeric($om[10]) ? (float)$om[10] : null;

                        $telemetry = [
                            'rx_power_dbm' => $rx,
                            'tx_power_dbm' => $tx,
                            'distance_m' => $dist,
                            'temperature' => $temp,
                            'voltage' => $volt,
                            'updated_at' => now()->toIso8601String(),
                    'source' => 'live',
                        ];


                        return $telemetry;
                    }
                }
            }

            // Fallback to previously stored DB telemetry if hardware query timed out
            $onu = TenantOnu::where('olt_id', $olt->id)
                ->where(function($q) use ($ponPort, $ponNumber) {
                    $q->where('pon_port', $ponPort)->orWhere('pon_port', "0/{$ponNumber}");
                })
                ->where('onu_id', $onuId)
                ->first();

            if ($onu) {
                return [
                    'rx_power_dbm' => $onu->rx_power_dbm,
                    'tx_power_dbm' => $onu->tx_power_dbm,
                    'distance_m' => $onu->distance_m,
                    'temperature' => null,
                    'voltage' => null,
                    'updated_at' => $onu->optical_observed_at?->toIso8601String(),
                    'source' => 'cache',
                ];
            }
        }

        // 3. FastCGI / Standard EPON OLT Driver (C-Data DN-10G, etc.)
        $targetPon = str_contains($ponPort, '/') ? $ponPort : (string)$ponNumber;
        $opticalList = $this->getOpticalList($ip, $port, $username, $password, $targetPon);
        if (!empty($opticalList)) {
            foreach ($opticalList as $opt) {
                $curOnuId = (int)($opt['OnuId'] ?? ($opt['OntId'] ?? ($opt['onu_id'] ?? ($opt['id'] ?? 0))));
                if ($curOnuId === $onuId) {
                    $rawRx = $opt['RxPower'] ?? ($opt['rx_power'] ?? null);
                    $rawTx = $opt['TxPower'] ?? ($opt['tx_power'] ?? null);
                    $rawRange = $opt['Range'] ?? ($opt['distance'] ?? null);

                    $rx = null;
                    if ($rawRx !== null && $rawRx !== '' && $rawRx !== '-inf' && $rawRx !== 'inf') {
                        if (is_numeric($rawRx)) {
                            $rx = (float)$rawRx;
                        } elseif (preg_match('/([-\d.]+)/', (string)$rawRx, $m)) {
                            $rx = (float)$m[1];
                        }
                    }

                    $tx = null;
                    if ($rawTx !== null && $rawTx !== '' && $rawTx !== '-inf' && $rawTx !== 'inf') {
                        if (is_numeric($rawTx)) {
                            $tx = (float)$rawTx;
                        } elseif (preg_match('/([-\d.]+)/', (string)$rawTx, $m)) {
                            $tx = (float)$m[1];
                        }
                    }

                    $dist = null;
                    if ($rawRange !== null && $rawRange !== '') {
                        if (is_numeric($rawRange)) {
                            $dist = (int)$rawRange;
                        } elseif (preg_match('/(\d+)/', (string)$rawRange, $m)) {
                            $dist = (int)$m[1];
                        }
                    }

                    $temp = isset($opt['Temperature']) && is_numeric($opt['Temperature']) ? (float)$opt['Temperature'] : (isset($opt['temp']) ? (float)$opt['temp'] : null);
                    $volt = isset($opt['Voltage']) && is_numeric($opt['Voltage']) ? (float)$opt['Voltage'] : (isset($opt['voltage']) ? (float)$opt['voltage'] : null);

                    $telemetry = [
                        'rx_power_dbm' => $rx,
                        'tx_power_dbm' => $tx,
                        'distance_m' => $dist,
                        'temperature' => $temp,
                        'voltage' => $volt,
                        'updated_at' => now()->toIso8601String(),
                    'source' => 'live',
                    ];


                    return $telemetry;
                }
            }
        }

        // 4. UniMars / CoreLink Driver (Port 8084 style)
        if ($driver === 'unimars' || str_contains(strtolower($olt->vendor ?? ''), 'core') || str_contains(strtolower($olt->model ?? ''), 'ha73')) {
            $onuBody = $this->sendUniMarsRequest($ip, $port, "get=onualllist&sysUnit=1");
            if ($onuBody && preg_match_all('/<item onu="([^"]+)"/i', $onuBody, $matches)) {
                foreach ($matches[1] as $onuStr) {
                    $cols = explode(',', $onuStr);
                    $portOnu = $cols[0] ?? '';
                    $pParts = explode(':', $portOnu);
                    $curPon = $pParts[0] ?? '';
                    $curId = isset($pParts[1]) ? (int)$pParts[1] : 0;
                    if ($curId === $onuId && $curPon === $ponPort) {
                        $rawDist = $cols[10] ?? null;
                        $distance = is_numeric($rawDist) && (float) $rawDist > 0
                            ? (((float) $rawDist * 1.6393) > 157 ? (int) round(((float) $rawDist * 1.6393) - 157) : 1)
                            : null;
                        $txPower = isset($cols[14]) && is_numeric($cols[14]) ? (float)$cols[14] : null;
                        $rxPower = isset($cols[15]) && is_numeric($cols[15]) ? (float)$cols[15] : null;


                        return [
                            'rx_power_dbm' => $rxPower,
                            'tx_power_dbm' => $txPower,
                            'distance_m' => $distance,
                            'temperature' => null,
                            'voltage' => null,
                            'updated_at' => now()->toIso8601String(),
                    'source' => 'live',
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Fetch newly discovered unregistered ONUs (Auto-find)
     */
    public function getAutoFindOnus(string $ip, int $port, string $username, string $password): array
    {
        $list = [];
        $driverKey = "olt_driver_{$ip}_{$port}";
        $driver = Cache::get($driverKey);

        if ($driver === 'unimars') {
            $sid = base64_encode("{$username}&{$password}");
            $this->sendUniMarsRequest($ip, $port, "set=login&user={$sid}");
            $body = $this->sendUniMarsRequest($ip, $port, "get=onunotauthlist&sysUnit=1");
            if ($body && preg_match_all('/<item\s+([^>]+)>/i', $body, $matches)) {
                foreach ($matches[1] as $itemStr) {
                    preg_match('/onu="([^"]+)"/i', $itemStr, $mOnu);
                    preg_match('/mac="([^"]+)"/i', $itemStr, $mMac);
                    preg_match('/desc="([^"]*)"/i', $itemStr, $mDesc);
                    if (!empty($mMac[1])) {
                        $list[] = [
                            'pon_port' => $mOnu[1] ?? '1',
                            'mac_address' => $mMac[1],
                            'vendor' => 'EPON',
                            'model' => $mDesc[1] ?? 'ONU',
                        ];
                    }
                }
            }
            return $list;
        }

        $res = $this->getModule($ip, $port, $username, $password, 'autofind_onu_get');
        if (is_array($res) && !empty($res['list'])) {
            return $res['list'];
        }

        return $list;
    }

    /**
     * Push Configuration to ONU via OLT API
     */
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $config): array
    {
        $this->pinVerifiedDriver($olt);
        $hardware = array_diff_key($config, array_flip(['name', 'desc', 'router_mac']));
        if ($hardware === []) {
            return ['success' => true, 'pushed_to_olt' => false];
        }
        $supported = $this->onuCapabilities($olt)['configure'];
        if (array_diff(array_keys($hardware), $supported)) {
            return ['success' => false, 'pushed_to_olt' => false, 'unsupported' => true];
        }
        $commands = [];
        if (array_key_exists('vlan_id', $hardware) || array_key_exists('vlan_mode', $hardware)) {
            $vlanId = $hardware['vlan_id'] ?? $onu->vlan_id;
            if (!$vlanId) {
                return ['success' => false, 'pushed_to_olt' => false];
            }
            $commands[] = ['ont_port_vlan_set', [
                'PortId' => 1, 'Mode' => $hardware['vlan_mode'] ?? $onu->vlan_mode ?? 'tag',
                'VlanId' => $vlanId,
            ]];
        }
        if (array_key_exists('lan1_state', $hardware)) {
            $commands[] = ['ont_port_admin_set', ['PortId' => 1, 'Admin' => $hardware['lan1_state'] === 'enable' ? 1 : 0]];
        }
        foreach ($commands as [$module, $parameters]) {
            if (!$this->sendOnuCommand($olt, $onu->pon_port, (int) $onu->onu_id, $module, $parameters)) {
                return ['success' => false, 'pushed_to_olt' => false];
            }
        }
        return ['success' => true, 'pushed_to_olt' => true];
    }

    /**
     * Restore ONU to Factory Defaults
     */
    public function factoryResetOnu(TenantOlt $olt, string $ponPort, int $onuId): bool
    {
        $this->pinVerifiedDriver($olt);
        return $this->sendOnuCommand($olt, $ponPort, $onuId, 'ont_restore_default');
    }

    /**
     * Only drivers with a machine-readable acknowledgement may perform writes.
     * Unknown firmware responses must never be interpreted as success.
     */
    public function onuCapabilities(TenantOlt $olt): array
    {
        $this->pinVerifiedDriver($olt);
        $port = (int) ($olt->web_port ?: 80);
        $driver = Cache::get("olt_driver_{$olt->ip_address}_{$port}");
        try {
            return (new OltDriverManager($this))->resolveKey($driver)->capabilities();
        } catch (\RuntimeException) {
            return ['configure' => [], 'reboot' => false, 'factory_reset' => false];
        }
    }

    protected function sendOnuCommand(TenantOlt $olt, string $ponPort, int $onuId, string $module, array $parameters = []): bool
    {
        $port = (int) ($olt->web_port ?: 80);
        $ip = $olt->ip_address;
        $token = $this->getToken($ip, $port, (string) $olt->web_username, (string) $olt->decrypted_web_password);
        if (!$token || Cache::get("olt_driver_{$ip}_{$port}") !== 'fastcgi' || $onuId < 1 || $ponPort === '') {
            return false;
        }
        $protocol = Cache::get("olt_proto_{$ip}_{$port}");
        if (!in_array($protocol, ['http', 'https'], true)) {
            return false;
        }
        try {
            $response = Http::withoutVerifying()->timeout(8)->withHeaders(['token' => $token])
                ->get("{$protocol}://{$ip}:{$port}/cgi-bin/h.cgi", array_merge([
                    'module' => $module, 'PonId' => $ponPort, 'OntId' => $onuId,
                ], $parameters));
            $body = $response->json();
            return $response->successful() && is_array($body)
                && array_key_exists('code', $body)
                && in_array($body['code'], [0, 200, '0', '200'], true);
        } catch (\Throwable $e) {
            Log::warning('ONU command could not be confirmed', [
                'olt_id' => $olt->id, 'onu_id' => $onuId, 'module' => $module,
            ]);
            return false;
        }
    }

    /**
     * Fetch Live OLT License Telemetry
     */
    public function getOltLicenseInfo(TenantOlt $olt): array
    {
        $ip = $olt->ip_address;
        $port = (int) ($olt->web_port ?: 80);
        $username = $olt->web_username ?: "root";
        $password = $olt->decrypted_web_password ?: "admin";

        $sysDevInfo = $this->getModule($ip, $port, $username, $password, "sys_dev_info");
        if (!empty($sysDevInfo)) {
            $limit = isset($sysDevInfo["LicenseLimit"]) ? (int)$sysDevInfo["LicenseLimit"] : 0;
            $hours = isset($sysDevInfo["LicenseTime"]) ? (int)$sysDevInfo["LicenseTime"] : 0;
            $days = floor($hours / 24);
            $remHours = $hours % 24;

            $formatted = $limit === 0 ? "Unlimited / Permanent" : sprintf("%02d days %02d hours", $days, $remHours);

            $olt->update([
                "license_limit" => $limit,
                "license_time_hours" => $hours,
            ]);

            return [
                "success" => true,
                "license_limit" => $limit,
                "license_time_hours" => $hours,
                "license_formatted" => $formatted,
                "is_unlimited" => ($limit === 0),
                "is_warning" => ($limit === 1 && $hours <= 168),
                "is_expired" => ($limit === 1 && $hours <= 0),
                "model" => $sysDevInfo["Model"] ?? $olt->model,
                "serial_number" => $sysDevInfo["SnNum"] ?? $olt->serial_number,
                "firmware" => $sysDevInfo["Firmware"] ?? $olt->firmware_version,
            ];
        }

        return [
            "success" => false,
            "license_limit" => $olt->license_limit ?? 0,
            "license_time_hours" => $olt->license_time_hours ?? 0,
            "license_formatted" => $olt->license_formatted,
            "is_unlimited" => ((int)$olt->license_limit === 0),
            "is_warning" => $olt->is_license_warning,
            "is_expired" => ((int)$olt->license_limit === 1 && (int)$olt->license_time_hours <= 0),
        ];
    }

    /**
     * Update OLT License / Lock Duration via API
     */
    public function updateOltLicense(TenantOlt $olt, string $authPassword, int $limitDays = 0): array
    {
        $start = microtime(true);
        $ip = $olt->ip_address;
        $port = (int) ($olt->web_port ?: 80);
        $username = $olt->web_username ?: "root";
        $password = $olt->decrypted_web_password ?: "admin";

        $token = $this->getToken($ip, $port, $username, $password, true);
        if (!$token) {
            return [
                "success" => false,
                "message" => "Unable to authenticate with OLT {$olt->name} ({$ip}:{$port}).",
                "latency_ms" => round((microtime(true) - $start) * 1000, 1),
            ];
        }

        // Step 1: Submit Security Auth Password
        $authUrl = "http://{$ip}:{$port}/cgi-bin/h.cgi?module=license_limit_set";
        try {
            $authRes = \Illuminate\Support\Facades\Http::timeout(6)
                ->withHeaders([
                    "token" => $token,
                    "Content-Type" => "application/json",
                    "Accept" => "application/json",
                ])
                ->post($authUrl, [
                    "AuthPassword" => $authPassword,
                ]);

            $authJson = $authRes->json();
            if ($authRes->status() !== 200 || (isset($authJson["code"]) && $authJson["code"] !== 0)) {
                $err = $authJson["data"]["error"] ?? ($authJson["description"] ?? "Authentication failed. Please verify the authentication password.");
                return [
                    "success" => false,
                    "message" => "OLT Security Authentication Failed: {$err}",
                    "latency_ms" => round((microtime(true) - $start) * 1000, 1),
                ];
            }

            // Step 2: Set License Limit (0 = Unlimited, or 1-3650 days)
            $limitPayload = [
                "LimitDay" => $limitDays,
            ];
            $limitRes = \Illuminate\Support\Facades\Http::timeout(6)
                ->withHeaders([
                    "token" => $token,
                    "Content-Type" => "application/json",
                    "Accept" => "application/json",
                ])
                ->post($authUrl, $limitPayload);

            $limitJson = $limitRes->json();
            if ($limitRes->status() !== 200 || (isset($limitJson["code"]) && $limitJson["code"] !== 0)) {
                $err = $limitJson["data"]["error"] ?? ($limitJson["description"] ?? "Failed to apply license duration limit.");
                return [
                    "success" => false,
                    "message" => "OLT License Configuration Failed: {$err}",
                    "latency_ms" => round((microtime(true) - $start) * 1000, 1),
                ];
            }

            // Step 3: Refresh live sys_dev_info
            $devInfo = $this->getModule($ip, $port, $username, $password, "sys_dev_info");
            $newLimit = isset($devInfo["LicenseLimit"]) ? (int)$devInfo["LicenseLimit"] : ($limitDays > 0 ? 1 : 0);
            $newHours = isset($devInfo["LicenseTime"]) ? (int)$devInfo["LicenseTime"] : ($limitDays * 24);

            $olt->update([
                "license_limit" => $newLimit,
                "license_time_hours" => $newHours,
                "license_auth_password" => \Illuminate\Support\Facades\Crypt::encryptString($authPassword),
            ]);

            $statusText = $limitDays === 0 ? "Unlimited / Permanent" : "{$limitDays} Days";

            return [
                "success" => true,
                "message" => "OLT License successfully updated for {$olt->name}.",
                "license_limit" => $newLimit,
                "license_time_hours" => $newHours,
                "latency_ms" => round((microtime(true) - $start) * 1000, 1),
            ];
        } catch (\Exception $e) {
            return [
                "success" => false,
                "message" => "Error communicating with OLT license API: " . $e->getMessage(),
                "latency_ms" => round((microtime(true) - $start) * 1000, 1),
            ];
        }
    }
}
