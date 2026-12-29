<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\IpConnectionLog;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCoverageZone;
use App\Models\TenantInternetPackage;
use App\Models\TenantRouter;
use App\Models\TenantUpstreamLink;
use App\Services\Network\IpLogArchiveService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantBtrcReportController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $tenantId = session('tenant_id');
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session("tenant_id");
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __("Tenant context not found. Please log in."));
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display BTRC Regulatory Compliance & Subscriber Log
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $activeTab = $request->get('tab', 'subscribers'); // subscribers, nat_logs, upstream
        $zoneId = $request->get('zone_id', 'all');
        $kycStatus = $request->get('kyc_status', 'all'); // all, verified, missing, static_ip
        $connType = $request->get('conn_type', 'all'); // all, FTTH, Wireless, Copper
        $statusFilter = $request->get('status', 'all'); // all, active, due, suspended, disconnected
        $search = trim($request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);

        // 1. Load Dropdown Filters
        $allZones = TenantCoverageZone::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();

        // 2. Calculate Regulatory Compliance KPIs
        $totalSubscribersCount = TenantCustomer::where('tenant_id', $tenant->id)->count();
        $activeSubscribersCount = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'online'])
            ->count();

        $nidVerifiedCount = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereNotNull('national_id')
            ->where('national_id', '!=', '')
            ->count();
        $nidVerificationRate = $totalSubscribersCount > 0 ? round(($nidVerifiedCount / $totalSubscribersCount) * 100, 1) : 0;

        $staticIpCount = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereNotNull('ip_address')
            ->where('ip_address', '!=', '')
            ->count();

        $totalBandwidthCapacityMbps = (float) TenantCustomer::where('tenant_customers.tenant_id', $tenant->id)
            ->whereIn('tenant_customers.status', ['active', 'online'])
            ->leftJoin('tenant_internet_packages', 'tenant_customers.package_id', '=', 'tenant_internet_packages.id')
            ->sum('tenant_internet_packages.download_speed');

        // 3. Tab 1: Build Filtered Subscriber Records
        $query = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['coverageZone', 'package']);

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('customer_id', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('mac_address', 'like', "%{$search}%");
            });
        }

        if ($zoneId !== 'all' && !empty($zoneId)) {
            $query->where('zone_id', (int)$zoneId);
        }

        if ($connType !== 'all' && !empty($connType)) {
            $query->where('connection_type', $connType);
        }

        if ($statusFilter !== 'all' && !empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if ($kycStatus === 'verified') {
            $query->whereNotNull('national_id')->where('national_id', '!=', '');
        } elseif ($kycStatus === 'missing') {
            $query->where(function($q) {
                $q->whereNull('national_id')->orWhere('national_id', '');
            });
        } elseif ($kycStatus === 'static_ip') {
            $query->whereNotNull('ip_address')->where('ip_address', '!=', '');
        }

        $subscribers = $query->orderBy('customer_id')->paginate($perPage)->withQueryString();

        $protocolFilter = strtoupper(trim((string) $request->get('protocol', 'all')));
        $dateFrom = trim((string) $request->get('date_from', ''));
        $dateTo = trim((string) $request->get('date_to', ''));
        $natUsername = trim((string) $request->get('username', ''));
        $natPrivateIp = trim((string) $request->get('private_ip', ''));
        $natPublicIp = trim((string) $request->get('public_ip', ''));
        $natDstIp = trim((string) $request->get('dst_ip', ''));
        $natPort = trim((string) $request->get('port', ''));
        $natStats = $tenant->ip_log_enabled
            ? $this->getNatStatsSnapshot($tenant->id, $activeTab === 'nat_logs')
            : ['total' => 0, 'today' => 0, 'latest' => null];
        $natLogsTotalCount = $natStats['total'];
        $natLogSource = 'live';
        $natArchiveTruncated = false;
        $natArchiveSummary = ['files' => 0, 'total_bytes' => 0, 'total_mb' => 0.0, 'oldest_date' => null, 'newest_date' => null];
        $archiveService = null;

        if ($activeTab === 'nat_logs' && $tenant->ip_log_enabled) {
            $archiveService = app(IpLogArchiveService::class);
            $natArchiveSummary = $archiveService->summary($tenant->id);
        }

        if ($activeTab !== 'nat_logs' || ! $tenant->ip_log_enabled) {
            $natLogs = collect();
        } elseif (($tenant->ip_log_mode ?? 'platform') === 'custom_api' && ! empty($tenant->custom_log_api_url)) {
            $natLogs = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $request->integer('page', 1), ['path' => $request->url(), 'query' => $request->query()]);
            try {
                $token = $tenant->custom_log_api_token ? \Illuminate\Support\Facades\Crypt::decryptString($tenant->custom_log_api_token) : null;
                $http = \Illuminate\Support\Facades\Http::timeout(3)->acceptJson();
                if ($token) {
                    $http = $http->withToken($token);
                }
                $resp = $http->get($tenant->custom_log_api_url, [
                    'search' => $search,
                    'protocol' => $protocolFilter,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'page' => $request->integer('page', 1),
                    'per_page' => $perPage,
                ]);
                if ($resp->successful()) {
                    $json = $resp->json();
                    $items = collect($json['data'] ?? []);
                    $total = (int) ($json['total'] ?? $items->count());
                    $natLogsTotalCount = $total;
                    $natLogs = new \Illuminate\Pagination\LengthAwarePaginator($items, $total, $perPage, $request->integer('page', 1), ['path' => $request->url(), 'query' => $request->query()]);
                }
            } catch (\Throwable) {
                // Keep empty paginator on timeout/unreachable custom API
            }
        } elseif ($tenant->ip_log_enabled) {
            $page = max(1, $request->integer('page', 1));
            $natQuery = IpConnectionLog::where('tenant_id', $tenant->id);
            $hasSpecificFilter = false;
            $fromUtcFilter = null;
            $toUtcFilter = null;

            if (! empty($search)) {
                $hasSpecificFilter = true;
                if (preg_match('/^([0-9.]+):(\d+)$/', $search, $ipPort)) {
                    $sIp = $ipPort[1];
                    $sPort = (int) $ipPort[2];
                    $natQuery->where(function ($q) use ($sIp, $sPort) {
                        $q->where(fn ($sub) => $sub->where('private_ip', $sIp)->where('private_port', $sPort))
                            ->orWhere(fn ($sub) => $sub->where('public_ip', $sIp)->where('public_port', $sPort))
                            ->orWhere(fn ($sub) => $sub->where('dst_ip', $sIp)->where('dst_port', $sPort));
                    });
                } else {
                    $natQuery->where(function ($q) use ($search) {
                        $q->where('pppoe_username', 'like', "%{$search}%")
                            ->orWhere('private_ip', 'like', "%{$search}%")
                            ->orWhere('public_ip', 'like', "%{$search}%")
                            ->orWhere('dst_ip', 'like', "%{$search}%")
                            ->orWhere('dst_port', 'like', "%{$search}%")
                            ->orWhere('private_port', 'like', "%{$search}%")
                            ->orWhere('public_port', 'like', "%{$search}%");
                    });
                }
            }
            if ($natUsername !== '') {
                $hasSpecificFilter = true;
                $natQuery->where('pppoe_username', 'like', "%{$natUsername}%");
            }
            if ($natPrivateIp !== '') {
                $hasSpecificFilter = true;
                $natQuery->where('private_ip', 'like', "%{$natPrivateIp}%");
            }
            if ($natPublicIp !== '') {
                $hasSpecificFilter = true;
                $natQuery->where('public_ip', 'like', "%{$natPublicIp}%");
            }
            if ($natDstIp !== '') {
                $hasSpecificFilter = true;
                $natQuery->where('dst_ip', 'like', "%{$natDstIp}%");
            }
            if ($natPort !== '' && ctype_digit($natPort)) {
                $hasSpecificFilter = true;
                $portNum = (int) $natPort;
                $natQuery->where(function ($q) use ($portNum) {
                    $q->where('private_port', $portNum)
                        ->orWhere('public_port', $portNum)
                        ->orWhere('dst_port', $portNum);
                });
            }
            if (in_array($protocolFilter, ['TCP', 'UDP'], true)) {
                $hasSpecificFilter = true;
                $natQuery->where('protocol', $protocolFilter);
            }
            if ($dateFrom !== '') {
                $parsedFrom = Carbon::parse($dateFrom, 'Asia/Dhaka');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                    $parsedFrom->startOfDay();
                }
                $fromUtcFilter = $parsedFrom->utc()->format('Y-m-d H:i:s');
                $natQuery->where('logged_at', '>=', $fromUtcFilter);
            }
            if ($dateTo !== '') {
                $parsedTo = Carbon::parse($dateTo, 'Asia/Dhaka');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                    $parsedTo->endOfDay();
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}$/', $dateTo)) {
                    $parsedTo->endOfMinute();
                }
                $toUtcFilter = $parsedTo->utc()->format('Y-m-d H:i:s');
                $natQuery->where('logged_at', '<=', $toUtcFilter);
            }

            $mapNatLog = fn (IpConnectionLog $log) => [
                'id' => $log->id,
                'timestamp' => ($rawLoggedAt = $log->getRawOriginal('logged_at'))
                    ? Carbon::parse($rawLoggedAt, 'UTC')->timezone('Asia/Dhaka')->format('d-m-Y H:i:s')
                    : '-',
                'username' => $log->pppoe_username,
                'private_source' => $log->private_ip . ':' . $log->private_port,
                'public_source' => $log->public_ip . ':' . $log->public_port,
                'destination' => $log->dst_ip . ':' . $log->dst_port,
                'service' => match ((int) $log->dst_port) {
                    443 => 'HTTPS / QUIC',
                    80 => 'HTTP',
                    53 => 'DNS',
                    default => 'Port ' . $log->dst_port,
                },
                'protocol' => $log->protocol,
                'source' => 'live',
            ];

            if (! $hasSpecificFilter) {
                $totalForPaginator = ($fromUtcFilter !== null || $toUtcFilter !== null)
                    ? $this->fastNatCount($tenant->id, $fromUtcFilter, $toUtcFilter)
                    : $natLogsTotalCount;

                if (DB::getDriverName() === 'mysql') {
                    $natQuery->from(DB::raw('`ip_connection_logs` FORCE INDEX (`idx_iplog_tenant_time`)'));
                }

                $items = $natQuery->orderByDesc('logged_at')
                    ->forPage($page, $perPage)
                    ->get()
                    ->map($mapNatLog);

                $natLogs = new \Illuminate\Pagination\LengthAwarePaginator(
                    $items,
                    $totalForPaginator,
                    $perPage,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            } else {
                $natLogs = $natQuery->orderByDesc('logged_at')
                    ->paginate($perPage)
                    ->withQueryString()
                    ->through($mapNatLog);
            }

            if ($natLogs->isEmpty() && $natArchiveSummary['files'] > 0) {
                $archRes = $archiveService->search($tenant->id, [
                    'search' => $search,
                    'username' => $natUsername,
                    'private_ip' => $natPrivateIp,
                    'public_ip' => $natPublicIp,
                    'dst_ip' => $natDstIp,
                    'port' => $natPort,
                    'protocol' => $protocolFilter,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ], 1000);

                if ($archRes['total'] > 0) {
                    $natLogSource = 'archive';
                    $natArchiveTruncated = $archRes['truncated'];
                    $natLogs = $archiveService->paginateRows(
                        $archRes['rows'],
                        $perPage,
                        max(1, $request->integer('page', 1)),
                        $request->url(),
                        $request->query()
                    );
                }
            }
        } else {
            $natLogs = collect();
        }

        // 5. Tab 3: Upstream IIG & ITC Bandwidth Declarations
        $upstreamDeclarations = TenantUpstreamLink::where('tenant_id', $tenant->id)
            ->with(['provider', 'router'])
            ->orderBy('status')
            ->orderBy('link_name')
            ->get()
            ->map(fn (TenantUpstreamLink $link) => [
                'provider_name' => $link->provider?->name ?: __('Unknown Provider'),
                'license_type' => $link->provider?->carrier_type ?: __('Unclassified Upstream'),
                'allocated_mbps' => (float) $link->total_mbps,
                'circuit_id' => $link->circuit_id ?: $link->link_name,
                'handover_point' => $link->router?->name ?: ($link->interface_port ?: __('Not configured')),
                'status' => strtoupper((string) ($link->status ?: 'unknown')),
                'status_label' => ucfirst(strtolower((string) ($link->status ?: 'unknown'))),
            ])->values()->all();

        // 6. Deep-Dive Compliance Metrics
        $kycAudit = [
            'verified_count' => $nidVerifiedCount,
            'missing_count' => max(0, $totalSubscribersCount - $nidVerifiedCount),
            'verified_pct' => $nidVerificationRate,
            'missing_pct' => round(100 - $nidVerificationRate, 1),
        ];

        $mediumDistribution = TenantCustomer::where('tenant_id', $tenant->id)
            ->select('connection_type', DB::raw('COUNT(*) as count'))
            ->groupBy('connection_type')->get()
            ->map(function ($row) use ($totalSubscribersCount) {
                $count = (int) $row->count;
                return ['label' => $row->connection_type ?: __('Unspecified'), 'count' => $count,
                    'share_pct' => $totalSubscribersCount > 0 ? round($count / $totalSubscribersCount * 100, 1) : 0, 'color' => 'cyan'];
            })->values()->all();

        $latestLogAt = $natStats['latest'];
        $todayLogsCount = $natStats['today'];

        $logServerHealth = [
            'syslog_status' => $tenant->ip_log_enabled ? __('Active') : __('Disabled'),
            'storage_path' => 'ip_connection_logs (DB)',
            'daily_logs_volume' => $tenant->ip_log_enabled
                ? ($todayLogsCount === null ? __('Open NAT tab to load') : number_format($todayLogsCount) . ' ' . __('events today'))
                : __('Disabled'),
            'retention_policy' => __('180 Days'),
            'last_archived_at' => $latestLogAt ? Carbon::parse($latestLogAt)->format('d-m-Y H:i:s') : __('No logs yet'),
        ];

        return view('tenant.reports.btrc', compact(
            'tenant',
            'currencySymbol',
            'activeTab',
            'zoneId',
            'kycStatus',
            'connType',
            'statusFilter',
            'search',
            'perPage',
            'allZones',
            'allPackages',
            'totalSubscribersCount',
            'activeSubscribersCount',
            'nidVerifiedCount',
            'nidVerificationRate',
            'staticIpCount',
            'totalBandwidthCapacityMbps',
            'subscribers',
            'natLogs',
            'natLogsTotalCount',
            'natLogSource',
            'natArchiveSummary',
            'natArchiveTruncated',
            'todayLogsCount',
            'protocolFilter',
            'dateFrom',
            'dateTo',
            'natUsername',
            'natPrivateIp',
            'natPublicIp',
            'natDstIp',
            'natPort',
            'upstreamDeclarations',
            'kycAudit',
            'mediumDistribution',
            'logServerHealth'
        ));
    }

    /**
     * Standalone Full-Page Print Statement View for BTRC Compliance Log
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $totalSubscribersCount = TenantCustomer::where('tenant_id', $tenant->id)->count();
        $activeSubscribersCount = TenantCustomer::where('tenant_id', $tenant->id)->whereIn('status', ['active', 'online'])->count();
        $nidVerifiedCount = TenantCustomer::where('tenant_id', $tenant->id)->whereNotNull('national_id')->where('national_id', '!=', '')->count();
        $nidVerificationRate = $totalSubscribersCount > 0 ? round(($nidVerifiedCount / $totalSubscribersCount) * 100, 1) : 0;

        $subscribers = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['coverageZone', 'package'])
            ->orderBy('customer_id')
            ->get();

        return view('tenant.reports.btrc_print', compact(
            'tenant',
            'currencySymbol',
            'totalSubscribersCount',
            'activeSubscribersCount',
            'nidVerifiedCount',
            'nidVerificationRate',
            'subscribers'
        ));
    }

    /**
     * Streamed CSV / Excel Export conforming to Official BTRC Registry Standard
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        if ($request->get('tab') === 'nat_logs') {
            $filename = 'btrc_nat_logs_' . date('Y_m_d_His') . '.csv';
            $search = trim((string) $request->get('search', ''));
            $protocolFilter = strtoupper(trim((string) $request->get('protocol', 'all')));
            $dateFrom = trim((string) $request->get('date_from', ''));
            $dateTo = trim((string) $request->get('date_to', ''));
            $natUsername = trim((string) $request->get('username', ''));
            $natPrivateIp = trim((string) $request->get('private_ip', ''));
            $natPublicIp = trim((string) $request->get('public_ip', ''));
            $natDstIp = trim((string) $request->get('dst_ip', ''));
            $natPort = trim((string) $request->get('port', ''));

            $natQuery = IpConnectionLog::where('tenant_id', $tenant->id);
            if ($search !== '') {
                if (preg_match('/^([0-9.]+):(\d+)$/', $search, $ipPort)) {
                    $sIp = $ipPort[1];
                    $sPort = (int) $ipPort[2];
                    $natQuery->where(function ($q) use ($sIp, $sPort) {
                        $q->where(fn ($sub) => $sub->where('private_ip', $sIp)->where('private_port', $sPort))
                            ->orWhere(fn ($sub) => $sub->where('public_ip', $sIp)->where('public_port', $sPort))
                            ->orWhere(fn ($sub) => $sub->where('dst_ip', $sIp)->where('dst_port', $sPort));
                    });
                } else {
                    $natQuery->where(function ($q) use ($search) {
                        $q->where('pppoe_username', 'like', "%{$search}%")
                            ->orWhere('private_ip', 'like', "%{$search}%")
                            ->orWhere('public_ip', 'like', "%{$search}%")
                            ->orWhere('dst_ip', 'like', "%{$search}%")
                            ->orWhere('dst_port', 'like', "%{$search}%")
                            ->orWhere('private_port', 'like', "%{$search}%")
                            ->orWhere('public_port', 'like', "%{$search}%");
                    });
                }
            }
            if ($natUsername !== '') {
                $natQuery->where('pppoe_username', 'like', "%{$natUsername}%");
            }
            if ($natPrivateIp !== '') {
                $natQuery->where('private_ip', 'like', "%{$natPrivateIp}%");
            }
            if ($natPublicIp !== '') {
                $natQuery->where('public_ip', 'like', "%{$natPublicIp}%");
            }
            if ($natDstIp !== '') {
                $natQuery->where('dst_ip', 'like', "%{$natDstIp}%");
            }
            if ($natPort !== '' && ctype_digit($natPort)) {
                $portNum = (int) $natPort;
                $natQuery->where(function ($q) use ($portNum) {
                    $q->where('private_port', $portNum)
                        ->orWhere('public_port', $portNum)
                        ->orWhere('dst_port', $portNum);
                });
            }
            if (in_array($protocolFilter, ['TCP', 'UDP'], true)) {
                $natQuery->where('protocol', $protocolFilter);
            }
            if ($dateFrom !== '') {
                $parsedFrom = Carbon::parse($dateFrom, 'Asia/Dhaka');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                    $parsedFrom->startOfDay();
                }
                $natQuery->where('logged_at', '>=', $parsedFrom->utc()->format('Y-m-d H:i:s'));
            }
            if ($dateTo !== '') {
                $parsedTo = Carbon::parse($dateTo, 'Asia/Dhaka');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                    $parsedTo->endOfDay();
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}$/', $dateTo)) {
                    $parsedTo->endOfMinute();
                }
                $natQuery->where('logged_at', '<=', $parsedTo->utc()->format('Y-m-d H:i:s'));
            }

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            return response()->stream(function () use ($natQuery, $tenant) {
                $handle = fopen('php://output', 'w');
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($handle, [__('BANGLADESH TELECOMMUNICATION REGULATORY COMMISSION (BTRC)')]);
                fputcsv($handle, [__('PPPoE CGNAT CONNECTION LOG REPORT')]);
                fputcsv($handle, [__('Operator Name'), $tenant->company_name ?? $tenant->name]);
                fputcsv($handle, [__('Report Generation Date'), Carbon::now('Asia/Dhaka')->format('d-m-Y H:i:s')]);
                fputcsv($handle, []);
                fputcsv($handle, ['Timestamp', 'PPPoE Username', 'Protocol', 'Private IP', 'Private Port', 'Public IP', 'Public Port', 'Destination IP', 'Destination Port']);

                $natQuery->orderByDesc('logged_at')->chunk(1000, function ($rows) use ($handle) {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            ($rawLoggedAt = $row->getRawOriginal('logged_at'))
                                ? Carbon::parse($rawLoggedAt, 'UTC')->timezone('Asia/Dhaka')->format('d-m-Y H:i:s')
                                : '',
                            $row->pppoe_username,
                            $row->protocol,
                            $row->private_ip,
                            $row->private_port,
                            $row->public_ip,
                            $row->public_port,
                            $row->dst_ip,
                            $row->dst_port,
                        ]);
                    }
                });

                fclose($handle);
            }, 200, $headers);
        }

        $filename = 'btrc_subscriber_registry_' . date('Y_m_d_His') . '.csv';

        $subscribers = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['coverageZone', 'package'])
            ->orderBy('customer_id')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($subscribers, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // BTRC Header Block
            fputcsv($handle, [__('BANGLADESH TELECOMMUNICATION REGULATORY COMMISSION (BTRC)')]);
            fputcsv($handle, [__('ISP OPERATOR SUBSCRIBER REGISTRY & REGULATORY COMPLIANCE LOG')]);
            fputcsv($handle, [__('Operator Name'), $tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('ISP License / Workspace ID'), 'ISP-LIC-' . str_pad($tenant->id, 5, '0', STR_PAD_LEFT)]);
            fputcsv($handle, [__('Report Generation Date'), Carbon::now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            // Mandatory BTRC Table Columns
            fputcsv($handle, [
                __('SL'),
                __('Subscriber ID'),
                __('Subscriber Full Name'),
                __('Father / Spouse Name'),
                __('National ID (NID / Smart Card)'),
                __('Mobile Number'),
                __('Installation Address'),
                __('District'),
                __('Thana / Upazila'),
                __('Allocated Bandwidth (Mbps)'),
                __('Assigned IP Address'),
                __('MAC / ONU Serial'),
                __('Connection Type'),
                __('Connection Activation Date'),
                __('Service Status'),
            ]);

            foreach ($subscribers as $idx => $s) {
                $speed = $s->package?->download_speed ? __(':speed Mbps', ['speed' => $s->package->download_speed]) : __('Standard');
                $ip = $s->ip_address ?: __('Not recorded');
                $mac = $s->mac_address ?: ($s->onu_mac_sn ?: __('Not recorded'));
                $district = $s->district ?: __('Not recorded');
                $thana = $s->thana ?: __('Not recorded');
                $connDate = $s->created_at ? $s->created_at->translatedFormat('d-M-Y') : __('Not recorded');
                $statusLabel = match (strtolower((string) $s->status)) {
                    'active', 'online' => __('Active'),
                    'due' => __('Due'),
                    'suspended' => __('Suspended'),
                    'disconnected' => __('Disconnected'),
                    default => ucfirst((string) $s->status),
                };

                fputcsv($handle, [
                    $idx + 1,
                    $s->customer_id ?? ('SO' . str_pad($s->id, 4, '0', STR_PAD_LEFT)),
                    $s->name,
                    $s->father_name ?: __('N/A'),
                    $s->national_id ?: __('Pending Verification'),
                    $s->phone,
                    $s->address ?: __('Not recorded'),
                    $district,
                    $thana,
                    $speed,
                    $ip,
                    $mac,
                    $s->connection_type ?: __('Not recorded'),
                    $connDate,
                    mb_strtoupper($statusLabel, 'UTF-8'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function bulkDeleteNatLogs(Request $request)
    {
        $tenant = $this->getTenant();
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        if ($dateFrom !== '' && $dateTo !== '') {
            try {
                $from = Carbon::parse($dateFrom, 'Asia/Dhaka')->startOfDay()->utc();
                $to = Carbon::parse($dateTo, 'Asia/Dhaka')->endOfDay()->utc();
            } catch (\Throwable) {
                return back()->with('error', __('Invalid date format. Please choose valid From and To dates.'));
            }

            if ($from->gt($to)) {
                return back()->with('error', __('From date cannot be after To date.'));
            }

            $fromStr = $from->format('Y-m-d H:i:s');
            $toStr = $to->format('Y-m-d H:i:s');
            $chunkSize = 2000;
            $deadline = microtime(true) + 25.0; // Stay safely under PHP/Nginx request timeout
            $deletedTotal = 0;
            $hasMore = false;

            try {
                do {
                    $deleted = IpConnectionLog::where('tenant_id', $tenant->id)
                        ->whereBetween('logged_at', [$fromStr, $toStr])
                        ->orderBy('logged_at')
                        ->limit($chunkSize)
                        ->delete();

                    $deletedTotal += $deleted;

                    if ($deleted === $chunkSize) {
                        if (microtime(true) >= $deadline) {
                            $hasMore = true;
                            break;
                        }
                        usleep(15000); // Yield briefly so live syslog inserts do not stall
                    }
                } while ($deleted === $chunkSize);
            } catch (\Illuminate\Database\QueryException $e) {
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                if (in_array($errorCode, [1205, 1213], true)) {
                    $msg = $deletedTotal > 0
                        ? __(':count NAT log entries were deleted, but the database became busy. Please try again to remove the remaining logs.', ['count' => number_format($deletedTotal)])
                        : __('Database is currently busy processing live logs. Please try again in a moment.');

                    return back()->with('warning', $msg);
                }

                throw $e;
            }

            if ($deletedTotal > 0) {
                Cache::forget("btrc_nat_stats_{$tenant->id}");
            }

            if ($hasMore) {
                return back()->with('warning', __(':count NAT log entries deleted for :from to :to. More matching logs remain — click Delete again to continue.', [
                    'count' => number_format($deletedTotal),
                    'from' => $dateFrom,
                    'to' => $dateTo,
                ]));
            }

            return back()->with('success', __(':count NAT log entries deleted for :from to :to.', [
                'count' => number_format($deletedTotal),
                'from' => $dateFrom,
                'to' => $dateTo,
            ]));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if ($ids === []) {
            return back()->with('error', __('Please select logs or choose a date range to delete.'));
        }

        $deletedTotal = 0;
        try {
            foreach (array_chunk($ids, 500) as $idChunk) {
                $deletedTotal += IpConnectionLog::where('tenant_id', $tenant->id)
                    ->whereIn('id', $idChunk)
                    ->delete();
            }
        } catch (\Illuminate\Database\QueryException $e) {
            $errorCode = (int) ($e->errorInfo[1] ?? 0);
            if (in_array($errorCode, [1205, 1213], true)) {
                return back()->with('warning', __('Database is currently busy processing live logs. Please try again in a moment.'));
            }

            throw $e;
        }

        if ($deletedTotal > 0) {
            Cache::forget("btrc_nat_stats_{$tenant->id}");
        }

        return back()->with('success', __(':count NAT log entries deleted.', ['count' => number_format($deletedTotal)]));
    }

    /**
     * Return a single atomic cached snapshot so Total and Today KPI cards never disagree.
     *
     * @return array{total: int, today: ?int, latest: ?string}
     */
    protected function getNatStatsSnapshot(int $tenantId, bool $forceFreshToday = false): array
    {
        $cacheKey = "btrc_nat_stats_{$tenantId}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && (! $forceFreshToday || $cached['today'] !== null)) {
            return $cached;
        }

        $total = $this->fastNatCount($tenantId);
        $todayStartUtc = now('Asia/Dhaka')->startOfDay()->utc()->format('Y-m-d H:i:s');
        $todayEndUtc = now('Asia/Dhaka')->endOfDay()->utc()->format('Y-m-d H:i:s');
        $today = $this->fastNatCount($tenantId, $todayStartUtc, $todayEndUtc);
        $latestQuery = IpConnectionLog::where('tenant_id', $tenantId);
        if (DB::getDriverName() === 'mysql') {
            $latestQuery->from(DB::raw('`ip_connection_logs` FORCE INDEX (`idx_iplog_tenant_time`)'));
        }
        $latest = $latestQuery->max('logged_at');

        $snapshot = [
            'total' => $total,
            'today' => $today,
            'latest' => $latest ? (string) $latest : null,
        ];

        Cache::put($cacheKey, $snapshot, 30);

        return $snapshot;
    }

    /**
     * Execute COUNT(*) forcing idx_iplog_tenant_time so MySQL never picks a wide composite index.
     */
    protected function fastNatCount(int $tenantId, ?string $fromUtc = null, ?string $toUtc = null): int
    {
        $query = IpConnectionLog::where('tenant_id', $tenantId);

        if (DB::getDriverName() === 'mysql') {
            $query->from(DB::raw('`ip_connection_logs` FORCE INDEX (`idx_iplog_tenant_time`)'));
        }

        if ($fromUtc !== null) {
            $query->where('logged_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $query->where('logged_at', '<=', $toUtc);
        }

        return (int) $query->count();
    }
}
