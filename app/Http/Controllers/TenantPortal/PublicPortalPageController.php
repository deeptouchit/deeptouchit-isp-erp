<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantConnectionRequest;
use App\Models\TenantCoverageZone;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use App\Services\Billing\PlanQuotaService;
use Symfony\Component\HttpFoundation\IpUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PublicPortalPageController extends Controller
{
    public function home(Request $request): View
    {
        if ($request->attributes->get('is_live_tv_subdomain')) {
            return $this->serviceLiveTv($request);
        }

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
        $tenant = $this->resolveTenant($request);
        $portal = $tenant->portalSetting;
        $apiUrl = trim((string) ($portal?->ftp_api_url ?? ''));

        $cards = Cache::remember('tenant_ftp_cards_' . $tenant->id, 3600, function () use ($apiUrl, $portal) {
            $result = [];

            if ($apiUrl !== '') {
                try {
                    $response = Http::timeout(8)->get($apiUrl);
                    if ($response->successful()) {
                        $raw = $response->json('cards', []);
                        $apiOrigin = '';
                        $parts = parse_url($apiUrl);
                        if (! empty($parts['scheme']) && ! empty($parts['host'])) {
                            $apiOrigin = $parts['scheme'] . '://' . $parts['host'] . '/';
                        }
                        if (is_array($raw)) {
                            foreach ($raw as $card) {
                                if (! is_array($card) || empty($card['name'])) {
                                    continue;
                                }
                                $img = (string) ($card['image'] ?? '');
                                if ($img !== '' && ! preg_match('#^https?://#i', $img) && $apiOrigin !== '') {
                                    $img = $apiOrigin . ltrim($img, '/');
                                }
                                $fallback = (string) ($card['fallback'] ?? '');
                                if ($fallback !== '' && ! preg_match('#^https?://#i', $fallback) && $apiOrigin !== '') {
                                    $fallback = $apiOrigin . ltrim($fallback, '/');
                                }
                                $result[] = [
                                    'id' => (string) ($card['id'] ?? ''),
                                    'name' => (string) ($card['name'] ?? ''),
                                    'category' => strtolower((string) ($card['category'] ?? 'ftp')),
                                    'badge' => (string) ($card['badge'] ?? 'FTP'),
                                    'url' => (string) ($card['url'] ?? '#'),
                                    'image' => $img !== '' ? $img : $fallback,
                                    'fallback' => $fallback,
                                ];
                            }
                        }
                    } else {
                        Log::warning('FTP API returned non-success status: ' . $response->status());
                    }
                } catch (\Throwable $e) {
                    Log::error('FTP API exception: ' . $e->getMessage());
                }
            }

            // Build an auto-thumbnail lookup map (matched only against tenant's own custom servers; adds NO extra cards)
            $thumbCatalog = [];
            $customList = is_array($portal?->ftp_custom_servers) ? $portal->ftp_custom_servers : [];
            if (! empty($customList)) {
                $thumbCatalog = Cache::remember('ftp_auto_thumb_catalog_v1', 21600, function () {
                    $map = [];
                    try {
                        $resp = Http::timeout(6)->get('https://ftp.flixhub.net/api/cards');
                        if ($resp->successful()) {
                            $raw = $resp->json('cards', []);
                            if (is_array($raw)) {
                                foreach ($raw as $c) {
                                    if (! is_array($c) || empty($c['name'])) {
                                        continue;
                                    }
                                    $img = (string) ($c['image'] ?? '');
                                    if ($img !== '' && ! preg_match('#^https?://#i', $img)) {
                                        $img = 'https://ftp.flixhub.net/' . ltrim($img, '/');
                                    }
                                    $fb = (string) ($c['fallback'] ?? '');
                                    if ($fb !== '' && ! preg_match('#^https?://#i', $fb)) {
                                        $fb = 'https://ftp.flixhub.net/' . ltrim($fb, '/');
                                    }
                                    $normName = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $c['name']));
                                    $host = strtolower((string) (parse_url((string) ($c['url'] ?? ''), PHP_URL_HOST) ?: ''));
                                    $entry = ['image' => $img !== '' ? $img : $fb, 'fallback' => $fb];
                                    if ($normName !== '') {
                                        $map['n:' . $normName] = $entry;
                                    }
                                    if ($host !== '') {
                                        $map['h:' . $host] = $entry;
                                    }
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::debug('FTP auto thumbnail catalog fetch skipped: ' . $e->getMessage());
                    }

                    return $map;
                });
            }

            // Append custom tenant FTP/TV servers configured in Admin Portal Settings
            foreach ($customList as $idx => $custom) {
                $name = trim((string) ($custom['name'] ?? ''));
                $url = trim((string) ($custom['url'] ?? ''));
                if ($name === '' || $url === '') {
                    continue;
                }
                $cat = strtolower((string) ($custom['category'] ?? 'ftp')) === 'tv' ? 'tv' : 'ftp';
                $normName = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
                $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?: ''));
                $thumb = $thumbCatalog['n:' . $normName] ?? ($thumbCatalog['h:' . $host] ?? null);

                // Partial match fallback for names like "BAS PLAY" vs "BASPLAY" or "Discovery FTP"
                if (! $thumb && $normName !== '') {
                    foreach ($thumbCatalog as $k => $v) {
                        if (str_starts_with($k, 'n:')) {
                            $ck = substr($k, 2);
                            if ($ck !== '' && (str_contains($normName, $ck) || str_contains($ck, $normName))) {
                                $thumb = $v;
                                break;
                            }
                        }
                    }
                }

                $result[] = [
                    'id' => 'custom-' . $idx,
                    'name' => $name,
                    'category' => $cat,
                    'badge' => trim((string) ($custom['badge'] ?? '')) ?: ($cat === 'tv' ? 'LIVE TV' : 'FTP'),
                    'url' => $url,
                    'image' => $thumb['image'] ?? '',
                    'fallback' => $thumb['fallback'] ?? '',
                ];
            }

            return $result;
        });

        // Sort FTP servers first, then Live TV
        usort($cards, fn ($a, $b) => ($a['category'] === 'tv') <=> ($b['category'] === 'tv'));

        return $this->renderPage($request, 'tenant-portal.services.ftp', [
            'cards' => $cards,
        ]);
    }

    public function serviceLiveTv(Request $request): View
    {
        $tenant = $this->resolveTenant($request);
        $portal = $tenant->portalSetting;

        $servers = Cache::remember('tenant_live_tv_servers_v2_' . $tenant->id, 300, function () use ($portal) {
            $sources = [];
            foreach (($portal?->live_tv_servers ?? []) as $idx => $srv) {
                $base = rtrim(trim((string) ($srv['base_url'] ?? '')), '/');
                if ($base === '') {
                    continue;
                }
                $sources['s' . ($idx + 1)] = [
                    'base' => $base,
                    'label' => trim((string) ($srv['label'] ?? '')) ?: ('Server ' . ($idx + 1)),
                ];
            }
            if (empty($sources)) {
                $sources = [
                    's1' => ['base' => 'http://10.99.99.99', 'label' => 'Server 1'],
                    's2' => ['base' => 'http://172.20.5.50', 'label' => 'Server 2'],
                ];
            }

            $grouped = [];
            foreach ($sources as $key => $cfg) {
                $serverChannels = [];
                $serverCategories = [];

                try {
                    $response = Http::timeout(6)->get($cfg['base'] . '/api/channels');
                    if (! $response->successful()) {
                        Log::warning("Live TV API {$key} returned status " . $response->status());
                    } else {
                        $list = $response->json();
                        if (is_array($list) && isset($list['channels']) && is_array($list['channels'])) {
                            $list = $list['channels'];
                        }
                        if (is_array($list)) {
                            $num = 1;
                            foreach ($list as $ch) {
                                if (! is_array($ch) || empty($ch['name']) || empty($ch['url'])) {
                                    continue;
                                }
                                $id = (string) ($ch['id'] ?? $ch['name']);
                                $logoFile = basename((string) ($ch['logo'] ?? ''));
                                $logoUrl = ($logoFile !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $logoFile))
                                    ? route('tenant.portal.services.live-tv.logo', ['server' => $key, 'file' => $logoFile])
                                    : '';

                                $category = trim((string) ($ch['category'] ?? 'Others'));
                                if ($category === '') {
                                    $category = 'Others';
                                }

                                $streamUrl = str_replace(
                                    ['http://10.99.99.99:8282/', 'http://172.20.5.50:8082/'],
                                    ['/s1/', '/s2/'],
                                    (string) $ch['url']
                                );

                                $serverCategories[$category] = ($serverCategories[$category] ?? 0) + 1;
                                $serverChannels[] = [
                                    'num' => $num++,
                                    'id' => $id,
                                    'name' => (string) $ch['name'],
                                    'category' => $category,
                                    'server' => $key,
                                    'server_label' => $cfg['label'],
                                    'server_home' => $cfg['base'] . '/',
                                    'logo' => $logoUrl,
                                    'url' => $streamUrl,
                                ];
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error("Live TV API {$key} exception: " . $e->getMessage());
                }

                arsort($serverCategories);
                $grouped[] = [
                    'key' => $key,
                    'label' => $cfg['label'],
                    'base' => $cfg['base'] . '/',
                    'channels' => $serverChannels,
                    'categories' => $serverCategories,
                    'total' => count($serverChannels),
                ];
            }

            return $grouped;
        });

        $totalChannels = array_sum(array_column($servers, 'total'));
        $brandBn = trim((string) ($portal?->brand_name_bn ?: ($tenant->company_name ?: $tenant->name)));
        $defaultBlockedMsg = "এই লাইভ টিভি সেবা শুধুমাত্র {$brandBn} নেটওয়ার্কের গ্রাহকদের জন্য।";

        return $this->renderPage($request, 'tenant-portal.services.live-tv', [
            'servers' => $servers,
            'channels' => $servers[0]['channels'] ?? [],
            'categories' => $servers[0]['categories'] ?? [],
            'totalChannels' => $totalChannels,
            'tvIpLockEnabled' => (bool) ($portal?->live_tv_ip_lock_enabled),
            'tvBlockedMessage' => trim((string) ($portal?->live_tv_blocked_message ?: $defaultBlockedMsg)),
        ]);
    }

    public function tvAuth(Request $request): Response
    {
        $tenant = $this->resolveTenant($request);
        $config = Cache::remember('tenant_live_tv_ip_lock_' . $tenant->id, 60, function () use ($tenant) {
            $portal = $tenant->portalSetting;
            $raw = (string) ($portal?->live_tv_allowed_ips ?? '');
            $ips = preg_split('/[\s,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            return [
                'enabled' => (bool) ($portal?->live_tv_ip_lock_enabled),
                'ips' => array_values(array_filter($ips, fn ($ip) => $ip !== '0.0.0.0/0' && $ip !== '::/0')),
            ];
        });

        if (! $config['enabled']) {
            return response('OK', 200)->header('Cache-Control', 'no-store');
        }

        $clientIp = trim((string) ($request->header('X-Real-IP') ?: $request->ip()));
        if ($clientIp !== '' && ! empty($config['ips']) && IpUtils::checkIp($clientIp, $config['ips'])) {
            return response('OK', 200)->header('Cache-Control', 'no-store');
        }

        return response('Forbidden', 403)->header('Cache-Control', 'no-store');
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
        $tenant = $this->resolveTenant($request);
        $portal = $tenant->portalSetting;
        $path = resource_path('views/tenant-portal/services/islamic_videos.json');
        $apiKey = (string) config('services.youtube.api_key', env('YOUTUBE_API_KEY', ''));
        $uploadPlaylistId = trim((string) ($portal?->youtube_playlist_id ?: config('services.youtube.islamic_playlist_id', 'UUSCJ8zB-CPD0H5P3R67HzCw')));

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
        $packages = $this->activePackages($tenant);
        $selectedPackageId = (int) $request->query('package', 0);

        return $this->renderPage($request, 'tenant-portal.new-connection', [
            'packages' => $packages,
            'selectedPackageId' => $selectedPackageId > 0 ? $selectedPackageId : null,
        ]);
    }

    public function storeNewConnection(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'package_id' => ['nullable', 'integer', 'exists:tenant_internet_packages,id'],
            'area' => ['nullable', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'আপনার পূর্ণ নাম লিখুন।',
            'phone.required' => 'মোবাইল নম্বর লিখুন।',
            'phone.min' => 'সঠিক মোবাইল নম্বর লিখুন।',
            'email.email' => 'সঠিক ইমেইল ঠিকানা লিখুন।',
            'address.required' => 'সংযোগের পূর্ণ ঠিকানা লিখুন।',
        ]);

        // Ensure package belongs to this tenant if selected
        $packageId = null;
        if (! empty($validated['package_id'])) {
            $pkg = TenantInternetPackage::where('tenant_id', $tenant->id)
                ->where('id', $validated['package_id'])
                ->where('is_active', true)
                ->first();
            $packageId = $pkg?->id;
        }

        $record = TenantConnectionRequest::create([
            'tenant_id' => $tenant->id,
            'package_id' => $packageId,
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => ! empty($validated['email']) ? trim($validated['email']) : null,
            'area' => ! empty($validated['area']) ? trim($validated['area']) : null,
            'address' => trim($validated['address']),
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'status' => 'pending',
            'source' => 'portal',
            'ip_address' => $request->ip(),
        ]);

        $refCode = 'NC-' . str_pad((string) $record->id, 4, '0', STR_PAD_LEFT);

        return redirect()
            ->route('tenant.portal.new-connection')
            ->with('connection_success', $refCode);
    }

    public function contact(Request $request): View
    {
        $tenant = $this->resolveTenant($request);
        $zones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('name', '!=', 'সরকারি প্রতিষ্ঠান')
            ->where('name', 'not like', '%সরকারি প্রতিষ্ঠান%')
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        $resellers = TenantReseller::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'contact_person', 'mobile', 'support_hotline', 'address', 'logo_path']);

        return $this->renderPage($request, 'tenant-portal.contact', [
            'zones' => $zones,
            'resellers' => $resellers,
        ]);
    }

    private function renderPage(Request $request, string $view, array $extra = []): View
    {
        $tenant = $this->resolveTenant($request);
        $tenant->loadMissing(['plan', 'portalSetting']);
        $portal = $tenant->portalSetting;

        $brandName = $tenant->company_name ?: $tenant->name;
        $displayBrandBn = trim((string) ($portal?->brand_name_bn ?: ''))
            ?: (str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName);

        $fallbackLogo = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));
        $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
        $footerLogoPath = trim((string) ($portal?->footer_logo ?? ''));
        $faviconPath = trim((string) ($portal?->favicon ?? ''));

        $logoUrl = $portalLogoPath !== ''
            ? asset('storage/' . ltrim($portalLogoPath, '/'))
            : ($fallbackLogo !== '' ? asset('storage/' . ltrim($fallbackLogo, '/')) : asset('images/tenant-portal/bnlogo.png'));

        $footerLogoUrl = $footerLogoPath !== ''
            ? asset('storage/' . ltrim($footerLogoPath, '/'))
            : $logoUrl;

        $faviconUrl = $faviconPath !== '' ? asset('storage/' . ltrim($faviconPath, '/')) : null;

        $useTvSubdomain = PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain')
            && ($portal?->live_tv_open_mode === 'subdomain')
            && ($portal?->live_tv_dns_status === 'verified')
            && ! empty($portal?->live_tv_portal_url);

        $liveTvLink = $useTvSubdomain
            ? (string) $portal->live_tv_portal_url
            : route('tenant.portal.services.live-tv');

        return view($view, array_merge([
            'tenant' => $tenant,
            'portal' => $portal,
            'brandName' => $brandName,
            'displayBrandBn' => $displayBrandBn,
            'logoUrl' => $logoUrl,
            'footerLogoUrl' => $footerLogoUrl,
            'faviconUrl' => $faviconUrl,
            'portalPhone' => trim((string) ($portal?->portal_phone ?: $tenant->phone ?: '')),
            'portalEmail' => trim((string) ($portal?->portal_email ?: $tenant->email ?: '')),
            'portalAddress' => trim((string) ($portal?->portal_address ?: $tenant->address ?: '')),
            'liveTvLink' => $liveTvLink,
            'liveTvExternal' => $useTvSubdomain,
            'isTvSubdomain' => (bool) $request->attributes->get('is_live_tv_subdomain', false),
            'homeUrl' => route('tenant.portal.home'),
            'loginUrl' => route('customer.portal.clean.login', ['tenant' => $tenant->slug]),
            'isSlugRoute' => false,
        ], $extra));
    }

    private function resolveTenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get('resolved_tenant') ?: $request->attributes->get('tenant');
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
