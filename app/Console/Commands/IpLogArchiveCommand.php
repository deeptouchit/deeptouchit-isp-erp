<?php

namespace App\Console\Commands;

use App\Services\Network\IpLogArchiveService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class IpLogArchiveCommand extends Command
{
    protected $signature = 'ip-log:archive {--keep-days=2 : Keep this many recent Asia/Dhaka days in MySQL} {--tenant= : Archive only a specific tenant ID} {--dry-run : Show what would be archived without modifying data}';

    protected $description = 'Compress old ip_connection_logs into daily .csv.gz archive files and prune archived rows from MySQL.';

    public function handle(IpLogArchiveService $archiveService): int
    {
        $keepDays = max(1, (int) $this->option('keep-days'));
        $tenantOption = $this->option('tenant');
        $dryRun = (bool) $this->option('dry-run');

        $cutoffDhaka = now('Asia/Dhaka')->subDays($keepDays)->startOfDay();
        $cutoffUtcStr = $cutoffDhaka->copy()->utc()->format('Y-m-d H:i:s');

        $tenantIds = $tenantOption !== null && $tenantOption !== ''
            ? [(int) $tenantOption]
            : DB::table('ip_connection_logs')
                ->where('logged_at', '<', $cutoffUtcStr)
                ->distinct()
                ->pluck('tenant_id')
                ->map(fn ($id) => (int) $id)
                ->all();

        if (empty($tenantIds)) {
            $this->info("No ip_connection_logs older than {$cutoffDhaka->toDateString()} (Asia/Dhaka) to archive.");

            return self::SUCCESS;
        }

        foreach ($tenantIds as $tenantId) {
            $dir = $archiveService->archiveDir($tenantId);
            if (! $dryRun && ! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }

            $oldestRaw = DB::table('ip_connection_logs')
                ->where('tenant_id', $tenantId)
                ->where('logged_at', '<', $cutoffUtcStr)
                ->min('logged_at');

            if (! $oldestRaw) {
                continue;
            }

            $dayCursor = Carbon::parse($oldestRaw, 'UTC')->timezone('Asia/Dhaka')->startOfDay();

            while ($dayCursor->lt($cutoffDhaka)) {
                $dateStr = $dayCursor->toDateString();
                $dayStartUtc = $dayCursor->copy()->startOfDay()->utc()->format('Y-m-d H:i:s');
                $dayEndUtc = $dayCursor->copy()->endOfDay()->utc()->format('Y-m-d H:i:s');

                $count = DB::table('ip_connection_logs')
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('logged_at', [$dayStartUtc, $dayEndUtc])
                    ->count();

                if ($count === 0) {
                    $dayCursor->addDay();
                    continue;
                }

                if ($dryRun) {
                    $this->line("[DRY-RUN] tenant={$tenantId} date={$dateStr} rows={$count}");
                    $dayCursor->addDay();
                    continue;
                }

                $targetFile = $dir . DIRECTORY_SEPARATOR . $dateStr . '.csv.gz';
                $isNewFile = ! is_file($targetFile) || filesize($targetFile) === 0;
                $gz = gzopen($targetFile, 'ab6');

                if (! $gz) {
                    $this->error("Failed to open archive file: {$targetFile}");

                    return self::FAILURE;
                }

                if ($isNewFile) {
                    gzwrite($gz, implode(',', IpLogArchiveService::HEADER) . "\n");
                }

                $archived = 0;
                DB::table('ip_connection_logs')
                    ->select(['id', 'logged_at', 'pppoe_username', 'protocol', 'private_ip', 'private_port', 'public_ip', 'public_port', 'dst_ip', 'dst_port'])
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('logged_at', [$dayStartUtc, $dayEndUtc])
                    ->orderBy('id')
                    ->chunkById(5000, function ($rows) use ($gz, &$archived) {
                        $buffer = '';
                        foreach ($rows as $r) {
                            $dhakaTs = Carbon::parse($r->logged_at, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d H:i:s');
                            $line = [
                                $dhakaTs,
                                str_replace([',', "\n", "\r"], '', (string) $r->pppoe_username),
                                (string) $r->protocol,
                                (string) $r->private_ip,
                                (string) $r->private_port,
                                (string) $r->public_ip,
                                (string) $r->public_port,
                                (string) $r->dst_ip,
                                (string) $r->dst_port,
                            ];
                            $buffer .= implode(',', $line) . "\n";
                            $archived++;
                        }
                        gzwrite($gz, $buffer);
                    }, 'id');

                gzclose($gz);

                if ($archived > 0 && is_file($targetFile) && filesize($targetFile) > 0) {
                    $deleted = 0;
                    do {
                        $batchDeleted = DB::table('ip_connection_logs')
                            ->where('tenant_id', $tenantId)
                            ->whereBetween('logged_at', [$dayStartUtc, $dayEndUtc])
                            ->limit(10000)
                            ->delete();
                        $deleted += $batchDeleted;
                    } while ($batchDeleted > 0);

                    $sizeMb = round(filesize($targetFile) / 1048576, 2);
                    $this->info("Archived tenant={$tenantId} date={$dateStr} rows={$archived} deleted={$deleted} file={$sizeMb}MB");
                }

                $dayCursor->addDay();
            }
        }

        return self::SUCCESS;
    }
}
