<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Models\TenantInternetPackage;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PublicPortalPageController extends Controller
{
    public function home(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.home', [
            'packages' => $this->activePackages($this->resolveTenant($request)),
        ]);
    }

    public function about(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.about');
    }

    public function packages(Request $request): View
    {
        $tenant = $this->resolveTenant($request);

        return $this->renderPage($request, 'tenant-portal.packages', [
            'packages' => $this->activePackages($tenant),
        ]);
    }

    public function services(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.services');
    }

    public function serviceFtp(Request $request): View
    {
        $cards = Cache::remember('flixhub_ftp_cards_v1', 3600, function () {
            try {
                $response = Http::timeout(8)->get('https://ftp.flixhub.net/api/cards');
                if ($response->successful()) {
                    $raw = $response->json('cards', []);
                    if (is_array($raw)) {
                        return array_values(array_map(function ($card) {
                            $img = (string) ($card['image'] ?? '');
                            if ($img !== '' && ! preg_match('#^https?://#i', $img)) {
                                $img = 'https://ftp.flixhub.net/'.ltrim($img, '/');
                            }
                            $fallback = (string) ($card['fallback'] ?? '');
                            if ($fallback !== '' && ! preg_match('#^https?://#i', $fallback)) {
                                $fallback = 'https://ftp.flixhub.net/'.ltrim($fallback, '/');
                            }

                            return [
                                'id' => (string) ($card['id'] ?? ''),
                                'name' => (string) ($card['name'] ?? ''),
                                'category' => strtolower((string) ($card['category'] ?? 'ftp')),
                                'badge' => (string) ($card['badge'] ?? 'FTP'),
                                'url' => (string) ($card['url'] ?? '#'),
                                'image' => $img !== '' ? $img : $fallback,
                                'fallback' => $fallback,
                            ];
                        }, array_filter($raw, fn ($c) => is_array($c) && ! empty($c['name']))));
                    }
                }
                Log::warning('FlixHub FTP API returned non-success status: '.$response->status());
            } catch (\Throwable $e) {
                Log::error('FlixHub FTP API exception: '.$e->getMessage());
            }

            return [];
        });

        // Sort FTP servers first, then Live TV
        usort($cards, fn ($a, $b) => ($a['category'] === 'tv') <=> ($b['category'] === 'tv'));

        return $this->renderPage($request, 'tenant-portal.services.ftp', [
            'cards' => $cards,
        ]);
    }

    public function serviceLiveTv(Request $request): View
    {
        $channels = Cache::remember('bdix_live_tv_channels_v2', 300, function () {
            $sources = [
                's1' => ['base' => 'http://10.99.99.99', 'label' => 'Server 1'],
                's2' => ['base' => 'http://172.20.5.50', 'label' => 'Server 2'],
            ];
            $merged = [];
            $seen = [];

            foreach ($sources as $key => $cfg) {
                try {
                    $response = Http::timeout(6)->get($cfg['base'].'/api/channels');
                    if (! $response->successful()) {
                        Log::warning("Live TV API {$key} returned status ".$response->status());
                        continue;
                    }
                    $list = $response->json();
                    if (is_array($list) && isset($list['channels']) && is_array($list['channels'])) {
                        $list = $list['channels'];
                    }
                    if (! is_array($list)) {
                        continue;
                    }

                    foreach ($list as $ch) {
                        if (! is_array($ch) || empty($ch['name']) || empty($ch['url'])) {
                            continue;
                        }
                        $id = (string) ($ch['id'] ?? $ch['name']);
                        $dedupeKey = strtolower(preg_replace('/[^a-z0-9]+/i', '', $id));
                        if ($dedupeKey === '') {
                            $dedupeKey = strtolower(trim((string) $ch['name']));
                        }

                        $logoFile = basename((string) ($ch['logo'] ?? ''));
                        $logoUrl = ($logoFile !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $logoFile))
                            ? route('tenant.portal.services.live-tv.logo', ['server' => $key, 'file' => $logoFile])
                            : '';

                        $category = trim((string) ($ch['category'] ?? 'Others'));
                        if ($category === '') {
                            $category = 'Others';
                        }

                        $streamUrl = (string) $ch['url'];
                        $proxyUrl = route('tenant.portal.services.live-tv.stream', [
                            'u' => rtrim(strtr(base64_encode($streamUrl), '+/', '-_'), '='),
                        ]);

                        // Keep unique entries, preferring first source (Server 1), and attach backup URL if duplicate
                        if (isset($seen[$dedupeKey])) {
                            $idx = $seen[$dedupeKey];
                            if (empty($merged[$idx]['backup_url']) && $merged[$idx]['url'] !== $streamUrl) {
                                $merged[$idx]['backup_url'] = $streamUrl;
                                $merged[$idx]['backup_proxy_url'] = $proxyUrl;
                            }
                            continue;
                        }

                        $seen[$dedupeKey] = count($merged);
                        $merged[] = [
                            'id' => $id,
                            'name' => (string) $ch['name'],
                            'category' => $category,
                            'server' => $key,
                            'server_label' => $cfg['label'],
                            'server_home' => $cfg['base'].'/',
                            'logo' => $logoUrl,
                            'url' => $streamUrl,
                            'proxy_url' => $proxyUrl,
                            'backup_url' => '',
                            'backup_proxy_url' => '',
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::error("Live TV API {$key} exception: ".$e->getMessage());
                }
            }

            return $merged;
        });

        $categories = [];
        foreach ($channels as $ch) {
            $cat = $ch['category'];
            $categories[$cat] = ($categories[$cat] ?? 0) + 1;
        }
        arsort($categories);

        return $this->renderPage($request, 'tenant-portal.services.live-tv', [
            'channels' => $channels,
            'categories' => $categories,
            'totalChannels' => count($channels),
        ]);
    }

    public function serviceLiveTvStream(Request $request)
    {
        $encoded = (string) $request->query('u', '');
        if ($encoded === '') {
            abort(400);
        }

        $b64 = strtr($encoded, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $targetUrl = base64_decode($b64, true);
        if (! is_string($targetUrl) || $targetUrl === '') {
            abort(400);
        }

        // Strict allowlist to prevent SSRF: only permit our two ISP Live TV origins.
        $allowedOrigins = [
            'http://10.99.99.99:8282',
            'http://172.20.5.50:8082',
        ];
        $parts = parse_url($targetUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || empty($parts['port'])) {
            abort(403);
        }
        $origin = strtolower($parts['scheme']).'://'.$parts['host'].':'.$parts['port'];
        if (! in_array($origin, $allowedOrigins, true)) {
            abort(403);
        }

        try {
            $upstream = Http::timeout(10)->withOptions(['allow_redirects' => false])->get($targetUrl);
            if (! $upstream->successful()) {
                return response('Stream unavailable', 502);
            }

            $body = $upstream->body();
            $path = strtolower((string) ($parts['path'] ?? ''));
            $isPlaylist = str_ends_with($path, '.m3u8') || str_starts_with(ltrim($body), '#EXTM3U');

            if ($isPlaylist) {
                $basePath = rtrim(dirname((string) ($parts['path'] ?? '/')), '/');
                if ($basePath === '.' || $basePath === '\\') {
                    $basePath = '';
                }
                $lines = preg_split("/\r\n|\n|\r/", $body) ?: [];
                $rewritten = [];

                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                        $rewritten[] = $line;
                        continue;
                    }
                    if (preg_match('#^https?://#i', $trimmed)) {
                        $abs = $trimmed;
                    } elseif (str_starts_with($trimmed, '/')) {
                        $abs = $origin.$trimmed;
                    } else {
                        $abs = $origin.$basePath.'/'.$trimmed;
                    }
                    $token = rtrim(strtr(base64_encode($abs), '+/', '-_'), '=');
                    $rewritten[] = route('tenant.portal.services.live-tv.stream', ['u' => $token]);
                }

                return response(implode("\n", $rewritten), 200, [
                    'Content-Type' => 'application/vnd.apple.mpegurl',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }

            $contentType = (string) $upstream->header('Content-Type', 'video/mp2t');

            return response($body, 200, [
                'Content-Type' => $contentType !== '' ? $contentType : 'video/mp2t',
                'Cache-Control' => 'no-store',
                'Access-Control-Allow-Origin' => '*',
            ]);
        } catch (\Throwable $e) {
            Log::debug('Live TV stream proxy error: '.$e->getMessage());

            return response('Stream error', 502);
        }
    }

    public function serviceLiveTvLogo(string $server, string $file)
    {
        $bases = [
            's1' => 'http://10.99.99.99/channel_logo/',
            's2' => 'http://172.20.5.50/channel_logo/',
        ];

        $safeFile = basename($file);
        if (! isset($bases[$server]) || ! preg_match('/^[a-zA-Z0-9._-]+$/', $safeFile)) {
            abort(404);
        }

        $cacheKey = 'bdix_tv_logo_'.$server.'_'.md5($safeFile);
        $cached = Cache::remember($cacheKey, 86400, function () use ($bases, $server, $safeFile) {
            try {
                $response = Http::timeout(5)->get($bases[$server].$safeFile);
                if ($response->successful()) {
                    $contentType = $response->header('Content-Type', 'image/png');
                    if (str_starts_with(strtolower((string) $contentType), 'image/')) {
                        return [
                            'body' => base64_encode($response->body()),
                            'type' => (string) $contentType,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                Log::debug('Live TV logo fetch failed: '.$e->getMessage());
            }

            return null;
        });

        if (! $cached || empty($cached['body'])) {
            abort(404);
        }

        return response(base64_decode($cached['body']), 200, [
            'Content-Type' => $cached['type'],
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function serviceMusic(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.services.music');
    }

    public function serviceNewspaper(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.services.newspaper');
    }

    public function serviceIslamicVideo(Request $request): View
    {
        $path = resource_path('views/tenant-portal/services/islamic_videos.json');
        $apiKey = (string) config('services.youtube.api_key', env('YOUTUBE_API_KEY', ''));
        $uploadPlaylistId = (string) config('services.youtube.islamic_playlist_id', 'UUSCJ8zB-CPD0H5P3R67HzCw');

        $videos = [];
        $needsRefresh = ! file_exists($path) || filesize($path) === 0 || (time() - filemtime($path) > 86400);

        if ($needsRefresh && $apiKey !== '') {
            try {
                $response = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/playlistItems', [
                    'key' => $apiKey,
                    'playlistId' => $uploadPlaylistId,
                    'part' => 'snippet,contentDetails',
                    'maxResults' => 50,
                ]);

                if ($response->successful()) {
                    $items = $response->json('items', []);
                    if (is_array($items) && count($items) > 0) {
                        foreach ($items as $item) {
                            $videoId = $item['contentDetails']['videoId'] ?? '';
                            if ($videoId === '') {
                                continue;
                            }
                            $videos[] = [
                                'id' => $videoId,
                                'title' => $item['snippet']['title'] ?? '',
                                'thumbnail' => $item['snippet']['thumbnails']['high']['url']
                                    ?? ($item['snippet']['thumbnails']['medium']['url'] ?? ''),
                                'publishedAt' => $item['snippet']['publishedAt'] ?? '',
                            ];
                        }
                        if (! empty($videos)) {
                            file_put_contents($path, json_encode($videos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        }
                    }
                } else {
                    Log::error('YouTube API Error (islamic-video): '.$response->body());
                }
            } catch (\Throwable $e) {
                Log::error('YouTube API Exception (islamic-video): '.$e->getMessage());
            }
        }

        if (empty($videos) && file_exists($path) && filesize($path) > 0) {
            $videos = json_decode((string) file_get_contents($path), true) ?? [];
        }

        return $this->renderPage($request, 'tenant-portal.services.islamic-video', [
            'videos' => is_array($videos) ? $videos : [],
        ]);
    }

    public function serviceIslamicBooks(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.services.islamic-books');
    }

    public function newConnection(Request $request): View
    {
        $tenant = $this->resolveTenant($request);

        return $this->renderPage($request, 'tenant-portal.new-connection', [
            'packages' => $this->activePackages($tenant),
        ]);
    }

    public function contact(Request $request): View
    {
        return $this->renderPage($request, 'tenant-portal.contact');
    }

    private function renderPage(Request $request, string $view, array $extra = []): View
    {
        $tenant = $this->resolveTenant($request);
        $brandName = $tenant->company_name ?: $tenant->name;
        $logoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));

        return view($view, array_merge([
            'tenant' => $tenant,
            'brandName' => $brandName,
            'logoUrl' => $logoPath !== '' ? asset('storage/' . ltrim($logoPath, '/')) : null,
            'homeUrl' => route('tenant.portal.home'),
            'loginUrl' => route('customer.portal.clean.login', ['tenant' => $tenant->slug]),
            'isSlugRoute' => false,
        ], $extra));
    }

    private function resolveTenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get('tenant');
        if ($tenant instanceof Tenant) {
            return $tenant;
        }

        return Tenant::query()->firstOrFail();
    }

    private function activePackages(Tenant $tenant)
    {
        return TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(COALESCE(package_name, "")) != ?', ['govt'])
                    ->whereRaw('LOWER(COALESCE(name, "")) != ?', ['govt']);
            })
            ->orderBy('price')
            ->get(['id', 'name', 'package_name', 'download_speed', 'upload_speed', 'facebook_speed', 'youtube_speed', 'bdix_speed', 'validity_days', 'validity_unit', 'price', 'description']);
    }
}
