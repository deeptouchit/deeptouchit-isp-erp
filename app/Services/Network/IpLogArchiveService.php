<?php

namespace App\Services\Network;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class IpLogArchiveService
{
    public const HEADER = [
        'logged_at_dhaka',
        'pppoe_username',
        'protocol',
        'private_ip',
        'private_port',
        'public_ip',
        'public_port',
        'dst_ip',
        'dst_port',
    ];

    public function archiveDir(int $tenantId): string
    {
        return storage_path('app/nat-logs/tenant-' . $tenantId);
    }

    /**
     * Return sorted archive dates (YYYY-MM-DD) available for a tenant.
     *
     * @return array<int, string>
     */
    public function availableDates(int $tenantId): array
    {
        $dir = $this->archiveDir($tenantId);
        if (! is_dir($dir)) {
            return [];
        }

        $dates = [];
        foreach (scandir($dir) ?: [] as $file) {
            if (preg_match('/^(\d{4}-\d{2}-\d{2})\.csv\.gz$/', $file, $m)) {
                $dates[] = $m[1];
            }
        }

        sort($dates);

        return $dates;
    }

    /**
     * @return array{files: int, total_bytes: int, total_mb: float, oldest_date: ?string, newest_date: ?string}
     */
    public function summary(int $tenantId): array
    {
        $dates = $this->availableDates($tenantId);
        $dir = $this->archiveDir($tenantId);
        $totalBytes = 0;

        foreach ($dates as $date) {
            $path = $dir . DIRECTORY_SEPARATOR . $date . '.csv.gz';
            if (is_file($path)) {
                $totalBytes += (int) filesize($path);
            }
        }

        return [
            'files' => count($dates),
            'total_bytes' => $totalBytes,
            'total_mb' => round($totalBytes / 1048576, 2),
            'oldest_date' => $dates[0] ?? null,
            'newest_date' => $dates ? $dates[count($dates) - 1] : null,
        ];
    }

    /**
     * Return archive file paths matching the given Asia/Dhaka date range.
     *
     * @return array<int, array{date: string, path: string}>
     */
    public function filesForRange(int $tenantId, string $dateFrom = '', string $dateTo = ''): array
    {
        $dates = $this->availableDates($tenantId);
        if (empty($dates)) {
            return [];
        }

        $fromDate = $dateFrom !== '' ? Carbon::parse($dateFrom, 'Asia/Dhaka')->toDateString() : null;
        $toDate = $dateTo !== '' ? Carbon::parse($dateTo, 'Asia/Dhaka')->toDateString() : null;
        $dir = $this->archiveDir($tenantId);

        $selected = [];
        foreach ($dates as $date) {
            if ($fromDate !== null && $date < $fromDate) {
                continue;
            }
            if ($toDate !== null && $date > $toDate) {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $date . '.csv.gz';
            if (is_file($path)) {
                $selected[] = ['date' => $date, 'path' => $path];
            }
        }

        return array_reverse($selected); // newest first
    }

    /**
     * Search compressed .csv.gz archive files safely using PHP gzopen (no shell exec).
     *
     * @param  array<string, string>  $filters
     * @return array{rows: Collection, total: int, truncated: bool}
     */
    public function search(int $tenantId, array $filters, int $maxRows = 1000): array
    {
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        $files = $this->filesForRange($tenantId, $dateFrom, $dateTo);

        if (empty($files)) {
            return ['rows' => collect(), 'total' => 0, 'truncated' => false];
        }

        $fromDt = null;
        if ($dateFrom !== '') {
            $fromDt = Carbon::parse($dateFrom, 'Asia/Dhaka');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $fromDt->startOfDay();
            }
        }

        $toDt = null;
        if ($dateTo !== '') {
            $toDt = Carbon::parse($dateTo, 'Asia/Dhaka');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $toDt->endOfDay();
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}$/', $dateTo)) {
                $toDt->endOfMinute();
            }
        }

        $fromStr = $fromDt?->format('Y-m-d H:i:s');
        $toStr = $toDt?->format('Y-m-d H:i:s');

        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $ipPortIp = null;
        $ipPortPort = null;
        if ($search !== '' && preg_match('/^([0-9.]+):(\d+)$/', $search, $m)) {
            $ipPortIp = $m[1];
            $ipPortPort = (int) $m[2];
        }

        $username = strtolower(trim((string) ($filters['username'] ?? '')));
        $privateIp = trim((string) ($filters['private_ip'] ?? ''));
        $publicIp = trim((string) ($filters['public_ip'] ?? ''));
        $dstIp = trim((string) ($filters['dst_ip'] ?? ''));
        $port = trim((string) ($filters['port'] ?? ''));
        $portNum = ($port !== '' && ctype_digit($port)) ? (int) $port : null;
        $protocol = strtoupper(trim((string) ($filters['protocol'] ?? 'all')));

        $rows = [];
        $truncated = false;
        $idx = 0;

        foreach ($files as $file) {
            $handle = @gzopen($file['path'], 'rb');
            if (! $handle) {
                continue;
            }

            $isFirst = true;
            while (! gzeof($handle)) {
                $line = gzgets($handle, 4096);
                if ($line === false || trim($line) === '') {
                    continue;
                }
                if ($isFirst) {
                    $isFirst = false;
                    if (str_starts_with($line, 'logged_at_dhaka,')) {
                        continue;
                    }
                }

                $cols = str_getcsv($line);
                if (count($cols) < 9) {
                    continue;
                }

                [$ts, $user, $proto, $privIp, $privPort, $pubIp, $pubPort, $dIp, $dPort] = $cols;

                if ($fromStr !== null && $ts < $fromStr) {
                    continue;
                }
                if ($toStr !== null && $ts > $toStr) {
                    continue;
                }
                if (in_array($protocol, ['TCP', 'UDP'], true) && strtoupper($proto) !== $protocol) {
                    continue;
                }
                if ($username !== '' && ! str_contains(strtolower($user), $username)) {
                    continue;
                }
                if ($privateIp !== '' && ! str_contains($privIp, $privateIp)) {
                    continue;
                }
                if ($publicIp !== '' && ! str_contains($pubIp, $publicIp)) {
                    continue;
                }
                if ($dstIp !== '' && ! str_contains($dIp, $dstIp)) {
                    continue;
                }
                if ($portNum !== null && (int) $privPort !== $portNum && (int) $pubPort !== $portNum && (int) $dPort !== $portNum) {
                    continue;
                }

                if ($search !== '') {
                    if ($ipPortIp !== null) {
                        $matchedIpPort = ($privIp === $ipPortIp && (int) $privPort === $ipPortPort)
                            || ($pubIp === $ipPortIp && (int) $pubPort === $ipPortPort)
                            || ($dIp === $ipPortIp && (int) $dPort === $ipPortPort);
                        if (! $matchedIpPort) {
                            continue;
                        }
                    } else {
                        $haystack = strtolower("{$user} {$privIp} {$privPort} {$pubIp} {$pubPort} {$dIp} {$dPort}");
                        if (! str_contains($haystack, $search)) {
                            continue;
                        }
                    }
                }

                $idx++;
                $formattedTs = $ts;
                try {
                    $formattedTs = Carbon::createFromFormat('Y-m-d H:i:s', $ts, 'Asia/Dhaka')->format('d-m-Y H:i:s');
                } catch (\Throwable) {
                    // keep raw
                }

                $rows[] = [
                    'id' => 'arch-' . $file['date'] . '-' . $idx,
                    'timestamp' => $formattedTs,
                    'username' => $user,
                    'private_source' => $privIp . ':' . $privPort,
                    'public_source' => $pubIp . ':' . $pubPort,
                    'destination' => $dIp . ':' . $dPort,
                    'service' => match ((int) $dPort) {
                        443 => 'HTTPS / QUIC',
                        80 => 'HTTP',
                        53 => 'DNS',
                        default => 'Port ' . $dPort,
                    },
                    'protocol' => strtoupper($proto),
                    'source' => 'archive',
                ];

                if (count($rows) >= $maxRows) {
                    $truncated = true;
                    break;
                }
            }

            gzclose($handle);

            if ($truncated) {
                break;
            }
        }

        return [
            'rows' => collect($rows),
            'total' => count($rows),
            'truncated' => $truncated,
        ];
    }

    public function paginateRows(Collection $rows, int $perPage, int $page, string $path, array $query): LengthAwarePaginator
    {
        $slice = $rows->forPage($page, $perPage)->values();

        return new LengthAwarePaginator($slice, $rows->count(), $perPage, $page, [
            'path' => $path,
            'query' => $query,
        ]);
    }
}
