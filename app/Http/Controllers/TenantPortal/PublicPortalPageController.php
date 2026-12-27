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
        return $this->renderPage($request, 'tenant-portal.services.live-tv');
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
