<?php

namespace App\Services\Backup;

use App\Models\Setting;
use App\Services\Security\SecurityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class OwnerBackupService
{
    public function __construct(
        private SecurityLogService $securityLogService,
        private OffsiteBackupService $offsiteBackupService,
        private BackupArchiveCipher $cipher,
    ) {}

    public function create(string $type = 'database'): array
    {
        if (! in_array($type, ['database', 'full'], true)) {
            throw new RuntimeException('Unsupported backup type.');
        }

        $backupDir = storage_path('app/backups');

        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0700, true, true);
        }

        $timestamp = date('Y_m_d_His');
        $encrypt = Setting::get('backup_encryption_aes', '1') === '1';
        $suffix = bin2hex(random_bytes(4));
        $filename = "somitysoft_{$type}_backup_{$timestamp}_{$suffix}.sql".($encrypt ? '.enc' : '');
        $filePath = $backupDir . '/' . $filename;
        $handle = null;
        $staged = null;

        try {
            $handle = tmpfile();
            if (!$handle) {
                throw new RuntimeException('Unable to create backup target file on disk.');
            }

            $driver = DB::getDriverName();
            $dbName = config('database.connections.' . config('database.default') . '.database', 'somitysoft_db');

            // Write Standard Backup Header
            fwrite($handle, "-- ========================================================\n");
            fwrite($handle, "-- SomitySoft SaaS Enterprise Automated Database Dump\n");
            fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "-- Database: {$dbName} (Driver: {$driver})\n");
            fwrite($handle, "-- ========================================================\n\n");

            if ($driver === 'mysql') {
                fwrite($handle, "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n");
                fwrite($handle, "/*!40101 SET NAMES utf8mb4 */;\n");
                fwrite($handle, "/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;\n");
                fwrite($handle, "/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;\n\n");

                $tables = DB::select('SHOW TABLES');
                $dbProp = 'Tables_in_' . $dbName;

                foreach ($tables as $tableRow) {
                    $tableName = $tableRow->$dbProp ?? array_values((array)$tableRow)[0];

                    fwrite($handle, "-- --------------------------------------------------------\n");
                    fwrite($handle, "-- Table structure for table `{$tableName}`\n");
                    fwrite($handle, "-- --------------------------------------------------------\n");
                    fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");

                    $createTableRes = DB::select("SHOW CREATE TABLE `{$tableName}`");
                    $createSql = $createTableRes[0]->{'Create Table'} ?? null;
                    if ($createSql) {
                        fwrite($handle, $createSql . ";\n\n");
                    }

                    // Table Data
                    $rows = DB::table($tableName)->get();
                    if ($rows->count() > 0) {
                        fwrite($handle, "-- Dumping data for table `{$tableName}`\n");
                        foreach ($rows->chunk(100) as $chunk) {
                            foreach ($chunk as $row) {
                                $rowArray = (array)$row;
                                $columns = array_keys($rowArray);
                                $escapedValues = array_map(function ($val) {
                                    if (is_null($val)) return "NULL";
                                    return "'" . addslashes((string)$val) . "'";
                                }, array_values($rowArray));

                                $colNames = implode('`, `', $columns);
                                $valString = implode(', ', $escapedValues);
                                fwrite($handle, "INSERT INTO `{$tableName}` (`{$colNames}`) VALUES ({$valString});\n");
                            }
                        }
                        fwrite($handle, "\n");
                    }
                }

                fwrite($handle, "/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;\n");
                fwrite($handle, "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n");
            } else {
                // SQLite Driver fallback for testing
                $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                foreach ($tables as $t) {
                    fwrite($handle, "DROP TABLE IF EXISTS \"{$t->name}\";\n");
                    fwrite($handle, "{$t->sql};\n\n");

                    $rows = DB::table($t->name)->get();
                    foreach ($rows as $row) {
                        $rowArray = (array)$row;
                        $columns = array_keys($rowArray);
                        $escapedValues = array_map(function ($val) {
                            if (is_null($val)) return "NULL";
                            return "'" . str_replace("'", "''", (string) $val) . "'";
                        }, array_values($rowArray));

                        $colNames = implode('", "', $columns);
                        $valString = implode(', ', $escapedValues);
                        fwrite($handle, "INSERT INTO \"{$t->name}\" (\"{$colNames}\") VALUES ({$valString});\n");
                    }
                    fwrite($handle, "\n");
                }
            }

            fwrite($handle, "-- Dump completed successfully.\n");
            $plainSize = ftell($handle);
            if ($plainSize < 500) {
                throw new RuntimeException('Backup verification failed: generated file is empty.');
            }

            rewind($handle);
            $staged = tempnam($backupDir, '.owner-snapshot-');
            if ($staged === false || dirname($staged) !== realpath($backupDir)) {
                throw new \RuntimeException('Could not stage backup in the archive directory.');
            }
            if ($encrypt) {
                $target = fopen($staged, 'wb');
                if ($target === false) {
                    throw new \RuntimeException('Could not open staged archive.');
                }
                try {
                    $this->cipher->encrypt($handle, $target);
                    $complete = fflush($target);
                } finally {
                    fclose($target);
                }
            } else {
                $complete = file_put_contents($staged, $handle) === $plainSize;
            }
            if (!$complete || !rename($staged, $filePath)) {
                throw new \RuntimeException('Could not publish the complete backup archive.');
            }
            $staged = null;
            $fileSize = File::size($filePath);
            $checksum = hash_file('sha256', $filePath);

            // Log security audit event
            $this->securityLogService->logBackupEvent($filename, 'created', [
                'size' => $fileSize,
                'sha256' => $checksum,
            ]);

            // Auto-sync offsite if enabled
            $offsiteSucceeded = Setting::get('offsite_backup_enabled', '0') !== '1'
                || $this->offsiteBackupService->uploadToOffsite($filePath)['success'];

            return ['filename' => $filename, 'bytes' => $fileSize, 'checksum' => $checksum, 'offsite_succeeded' => $offsiteSucceeded];
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_string($staged)) {
                File::delete($staged);
            }
        }
    }

    public function pruneExpired(string $keepFilename, int $retentionDays): int
    {
        $directory = storage_path('app/backups');
        $cutoff = now()->subDays(max(1, $retentionDays))->getTimestamp();
        $deleted = 0;

        foreach (File::files($directory) as $file) {
            $name = $file->getFilename();
            if ($name === $keepFilename || $file->isLink() || $file->getMTime() >= $cutoff
                || ! preg_match('/\Asomitysoft_(?:database|full)_backup_\d{4}_\d{2}_\d{2}_\d{6}_[a-f0-9]{8}\.sql(?:\.enc)?\z/', $name)) {
                continue;
            }

            if (File::delete($file->getPathname())) {
                $deleted++;
                $this->securityLogService->logBackupEvent($name, 'retention_pruned', ['retention_days' => $retentionDays]);
            }
        }

        return $deleted;
    }
}
