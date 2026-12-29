<?php

namespace App\Services\Backup;

use App\Models\Setting;
use App\Services\Security\SecurityLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class OwnerBackupService
{
    /**
     * High-volume log/telemetry tables whose data can be excluded from routine
     * database backups to prevent disk exhaustion and OOM kills. Their table
     * schema (CREATE TABLE) is ALWAYS preserved.
     */
    public const HEAVY_LOG_TABLES = [
        'radpostauth',
        'tenant_customer_traffic_samples',
    ];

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
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0700, true, true);
        }

        $timestamp = date('Y_m_d_His');
        $encrypt = Setting::get('backup_encryption_aes', '1') === '1';
        $includeHeavyLogs = Setting::get('backup_include_heavy_logs', '0') === '1';
        $driver = DB::getDriverName();
        $useGzip = $driver === 'mysql' && $this->binaryExists('gzip') && $this->binaryExists('mysqldump');
        $suffix = bin2hex(random_bytes(4));

        $ext = $useGzip ? '.sql.gz' : '.sql';
        if ($encrypt) {
            $ext .= '.enc';
        }

        $filename = "isp_{$type}_backup_{$timestamp}_{$suffix}{$ext}";
        $filePath = $backupDir . '/' . $filename;

        $tempPlainPath = null;
        $staged = null;

        try {
            $tempPlainPath = tempnam($backupDir, '.isp-dump-');
            if ($tempPlainPath === false) {
                throw new RuntimeException('Unable to create temporary dump file.');
            }

            if ($useGzip) {
                $this->dumpMysqlStreaming($tempPlainPath, $includeHeavyLogs);
            } elseif ($driver === 'mysql') {
                $this->dumpMysqlPhpFallback($tempPlainPath, $includeHeavyLogs);
            } else {
                $this->dumpSqlite($tempPlainPath);
            }

            $plainSize = filesize($tempPlainPath);
            if ($plainSize === false || $plainSize < 100) {
                throw new RuntimeException('Backup verification failed: generated dump file is empty.');
            }

            $staged = tempnam($backupDir, '.owner-snapshot-');
            if ($staged === false || dirname($staged) !== realpath($backupDir)) {
                throw new RuntimeException('Could not stage backup in the archive directory.');
            }

            if ($encrypt) {
                $source = fopen($tempPlainPath, 'rb');
                $target = fopen($staged, 'wb');
                if ($source === false || $target === false) {
                    if (is_resource($source)) {
                        fclose($source);
                    }
                    if (is_resource($target)) {
                        fclose($target);
                    }
                    throw new RuntimeException('Could not open backup encryption streams.');
                }
                try {
                    $this->cipher->encrypt($source, $target);
                    $complete = fflush($target);
                } finally {
                    fclose($source);
                    fclose($target);
                }
            } else {
                $complete = File::copy($tempPlainPath, $staged);
            }

            if (! $complete || ! rename($staged, $filePath)) {
                throw new RuntimeException('Could not publish the complete backup archive.');
            }
            @chmod($filePath, 0640);
            $staged = null;

            $fileSize = File::size($filePath);
            $checksum = hash_file('sha256', $filePath);

            $this->securityLogService->logBackupEvent($filename, 'created', [
                'size' => $fileSize,
                'plain_size' => $plainSize,
                'compressed' => $useGzip,
                'encrypted' => $encrypt,
                'include_heavy_logs' => $includeHeavyLogs,
                'engine' => $useGzip ? 'mysqldump+gzip' : $driver,
                'sha256' => $checksum,
            ]);

            // Auto-sync offsite if enabled
            $offsiteSucceeded = Setting::get('offsite_backup_enabled', '0') !== '1'
                || $this->offsiteBackupService->uploadToOffsite($filePath)['success'];

            // Companion data backups (Storage files & encrypted .env)
            $extraArchives = [];
            if ($type === 'database' && Setting::get('backup_include_storage', '1') === '1') {
                $storageArchive = $this->createStorageArchive($backupDir, $timestamp, $suffix, $encrypt);
                if ($storageArchive !== null) {
                    $extraArchives[] = $storageArchive;
                    if (! $storageArchive['offsite_succeeded']) {
                        $offsiteSucceeded = false;
                    }
                }
            }

            if ($type === 'database' && $encrypt && Setting::get('backup_include_env', '1') === '1') {
                $envArchive = $this->createEnvArchive($backupDir, $timestamp, $suffix);
                if ($envArchive !== null) {
                    $extraArchives[] = $envArchive;
                    if (! $envArchive['offsite_succeeded']) {
                        $offsiteSucceeded = false;
                    }
                }
            }

            return [
                'filename' => $filename,
                'bytes' => $fileSize,
                'checksum' => $checksum,
                'compressed' => $useGzip,
                'encrypted' => $encrypt,
                'include_heavy_logs' => $includeHeavyLogs,
                'extra_archives' => $extraArchives,
                'offsite_succeeded' => $offsiteSucceeded,
            ];
        } finally {
            if (is_string($tempPlainPath) && File::exists($tempPlainPath)) {
                File::delete($tempPlainPath);
            }
            if (is_string($staged) && File::exists($staged)) {
                File::delete($staged);
            }
        }
    }

    public function pruneExpired(string $keepFilename, int $retentionDays): int
    {
        $directory = storage_path('app/backups');
        if (! File::isDirectory($directory)) {
            return 0;
        }

        $cutoff = now()->subDays(max(1, $retentionDays))->getTimestamp();
        $deleted = 0;

        foreach (File::files($directory) as $file) {
            $name = $file->getFilename();
            if (
                $name === $keepFilename
                || $file->isLink()
                || $file->getMTime() >= $cutoff
                || ! preg_match('/\A(?:isp|somitysoft)_(?:database|full|storage|env)_backup_\d{4}_\d{2}_\d{2}_\d{6}_[a-f0-9]{8}\.(?:sql(?:\.gz)?|tar\.gz|env)(?:\.enc)?\z/', $name)
            ) {
                continue;
            }

            if (File::delete($file->getPathname())) {
                $deleted++;
                $this->securityLogService->logBackupEvent($name, 'retention_pruned', ['retention_days' => $retentionDays]);
            }
        }

        return $deleted;
    }

    /**
     * Archive storage/app/public and storage/app/private (logos, avatars, documents)
     * as a compressed (and optionally AES-256 encrypted) tar.gz archive.
     */
    private function createStorageArchive(string $backupDir, string $timestamp, string $suffix, bool $encrypt): ?array
    {
        if (! $this->binaryExists('tar')) {
            return null;
        }

        $targets = [];
        foreach (['public', 'private'] as $subdir) {
            if (File::isDirectory(storage_path("app/{$subdir}"))) {
                $targets[] = "app/{$subdir}";
            }
        }

        if ($targets === []) {
            return null;
        }

        $ext = '.tar.gz' . ($encrypt ? '.enc' : '');
        $filename = "isp_storage_backup_{$timestamp}_{$suffix}{$ext}";
        $filePath = $backupDir . '/' . $filename;
        $tempTar = tempnam($backupDir, '.isp-tar-');
        $staged = null;

        if ($tempTar === false) {
            return null;
        }

        try {
            $command = array_merge(['tar', '-czf', $tempTar, '-C', storage_path()], $targets);
            $process = new Process($command);
            $process->setTimeout(600);
            $process->run();

            if (! $process->isSuccessful() || ! File::exists($tempTar) || File::size($tempTar) < 20) {
                throw new RuntimeException('Storage archive tar failed: ' . trim(substr($process->getErrorOutput(), 0, 300)));
            }

            $plainSize = File::size($tempTar);
            $staged = tempnam($backupDir, '.owner-storage-');
            if ($staged === false) {
                throw new RuntimeException('Could not stage storage archive.');
            }

            if ($encrypt) {
                $source = fopen($tempTar, 'rb');
                $target = fopen($staged, 'wb');
                if ($source === false || $target === false) {
                    if (is_resource($source)) {
                        fclose($source);
                    }
                    if (is_resource($target)) {
                        fclose($target);
                    }
                    throw new RuntimeException('Could not open storage encryption streams.');
                }
                try {
                    $this->cipher->encrypt($source, $target);
                    $complete = fflush($target);
                } finally {
                    fclose($source);
                    fclose($target);
                }
            } else {
                $complete = File::copy($tempTar, $staged);
            }

            if (! $complete || ! rename($staged, $filePath)) {
                throw new RuntimeException('Could not publish storage backup archive.');
            }
            @chmod($filePath, 0640);
            $staged = null;

            $fileSize = File::size($filePath);
            $checksum = hash_file('sha256', $filePath);

            $this->securityLogService->logBackupEvent($filename, 'created', [
                'size' => $fileSize,
                'plain_size' => $plainSize,
                'type' => 'storage',
                'encrypted' => $encrypt,
                'targets' => $targets,
                'sha256' => $checksum,
            ]);

            $offsiteSucceeded = Setting::get('offsite_backup_enabled', '0') !== '1'
                || $this->offsiteBackupService->uploadToOffsite($filePath)['success'];

            return [
                'filename' => $filename,
                'bytes' => $fileSize,
                'checksum' => $checksum,
                'type' => 'storage',
                'offsite_succeeded' => $offsiteSucceeded,
            ];
        } finally {
            if (File::exists($tempTar)) {
                File::delete($tempTar);
            }
            if (is_string($staged) && File::exists($staged)) {
                File::delete($staged);
            }
        }
    }

    /**
     * Save an encrypted snapshot of .env (ONLY when encryption is active).
     */
    private function createEnvArchive(string $backupDir, string $timestamp, string $suffix): ?array
    {
        $envPath = base_path('.env');
        if (! File::exists($envPath) || ! is_readable($envPath)) {
            return null;
        }

        $filename = "isp_env_backup_{$timestamp}_{$suffix}.env.enc";
        $filePath = $backupDir . '/' . $filename;
        $staged = tempnam($backupDir, '.owner-env-');

        if ($staged === false) {
            return null;
        }

        try {
            $source = fopen($envPath, 'rb');
            $target = fopen($staged, 'wb');
            if ($source === false || $target === false) {
                if (is_resource($source)) {
                    fclose($source);
                }
                if (is_resource($target)) {
                    fclose($target);
                }
                throw new RuntimeException('Could not open .env encryption streams.');
            }
            try {
                $this->cipher->encrypt($source, $target);
                $complete = fflush($target);
            } finally {
                fclose($source);
                fclose($target);
            }

            if (! $complete || ! rename($staged, $filePath)) {
                throw new RuntimeException('Could not publish encrypted .env backup.');
            }
            @chmod($filePath, 0600);
            $staged = null;

            $fileSize = File::size($filePath);
            $checksum = hash_file('sha256', $filePath);

            $this->securityLogService->logBackupEvent($filename, 'created', [
                'size' => $fileSize,
                'type' => 'env',
                'encrypted' => true,
                'sha256' => $checksum,
            ]);

            $offsiteSucceeded = Setting::get('offsite_backup_enabled', '0') !== '1'
                || $this->offsiteBackupService->uploadToOffsite($filePath)['success'];

            return [
                'filename' => $filename,
                'bytes' => $fileSize,
                'checksum' => $checksum,
                'type' => 'env',
                'offsite_succeeded' => $offsiteSucceeded,
            ];
        } finally {
            if (is_string($staged) && File::exists($staged)) {
                File::delete($staged);
            }
        }
    }

    private function dumpMysqlStreaming(string $outputGzPath, bool $includeHeavyLogs): void
    {
        $connName = config('database.default');
        $dbConfig = config("database.connections.{$connName}", []);
        $dbName = (string) ($dbConfig['database'] ?? '');
        $host = (string) ($dbConfig['host'] ?? '127.0.0.1');
        $port = (string) ($dbConfig['port'] ?? '3306');
        $username = (string) ($dbConfig['username'] ?? '');
        $password = (string) ($dbConfig['password'] ?? '');
        $socket = (string) ($dbConfig['unix_socket'] ?? '');

        if ($dbName === '' || $username === '') {
            throw new RuntimeException('Database configuration is incomplete for mysqldump.');
        }

        $cnfFile = tempnam(sys_get_temp_dir(), 'mycnf-');
        if ($cnfFile === false) {
            throw new RuntimeException('Could not create temporary MySQL defaults file.');
        }

        try {
            $lines = ['[client]', 'user=' . $this->escapeMysqlOption($username)];
            if ($password !== '') {
                $lines[] = 'password=' . $this->escapeMysqlOption($password);
            }
            if ($socket !== '') {
                $lines[] = 'socket=' . $this->escapeMysqlOption($socket);
            } else {
                $lines[] = 'host=' . $this->escapeMysqlOption($host);
                $lines[] = 'port=' . $this->escapeMysqlOption($port);
            }
            file_put_contents($cnfFile, implode("\n", $lines) . "\n");
            @chmod($cnfFile, 0600);

            $baseFlags = [
                'mysqldump',
                "--defaults-extra-file={$cnfFile}",
                '--single-transaction',
                '--quick',
                '--skip-lock-tables',
                '--routines',
                '--triggers',
                '--default-character-set=utf8mb4',
            ];

            $outHandle = gzopen($outputGzPath, 'wb6');
            if ($outHandle === false) {
                throw new RuntimeException('Could not open gzip output stream.');
            }

            try {
                if (! $includeHeavyLogs) {
                    // 1. Dump schema ONLY for heavy log tables (keeps DB structure 100% intact)
                    $existingHeavy = $this->existingHeavyTables();
                    if ($existingHeavy !== []) {
                        $schemaCmd = array_merge($baseFlags, ['--no-data', $dbName], $existingHeavy);
                        $this->streamProcessToGzip($schemaCmd, $outHandle);
                    }

                    // 2. Dump full schema + data for all other tables
                    $dataCmd = $baseFlags;
                    foreach ($existingHeavy as $table) {
                        $dataCmd[] = "--ignore-table={$dbName}.{$table}";
                    }
                    $dataCmd[] = $dbName;
                    $this->streamProcessToGzip($dataCmd, $outHandle);
                } else {
                    $fullCmd = array_merge($baseFlags, [$dbName]);
                    $this->streamProcessToGzip($fullCmd, $outHandle);
                }
            } finally {
                gzclose($outHandle);
            }
        } finally {
            if (File::exists($cnfFile)) {
                File::delete($cnfFile);
            }
        }
    }

    /**
     * Stream a command's stdout directly into a gzip handle with zero
     * intermediate temp-file buffering (avoids Symfony Process stdout buffer
     * hitting /tmp quotas or RAM limits).
     *
     * @param  array<int, string>  $command
     * @param  resource  $gzHandle
     */
    private function streamProcessToGzip(array $command, $gzHandle): void
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('Failed to launch mysqldump process.');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stderr = '';
        $stdoutOpen = true;
        $stderrOpen = true;

        try {
            while ($stdoutOpen || $stderrOpen) {
                $read = [];
                if ($stdoutOpen) {
                    $read[] = $pipes[1];
                }
                if ($stderrOpen) {
                    $read[] = $pipes[2];
                }

                $write = null;
                $except = null;
                $changed = @stream_select($read, $write, $except, 1, 0);
                if ($changed === false) {
                    break;
                }

                if ($stdoutOpen && in_array($pipes[1], $read, true)) {
                    $chunk = fread($pipes[1], 65536);
                    if ($chunk === '' || $chunk === false) {
                        if (feof($pipes[1])) {
                            $stdoutOpen = false;
                        }
                    } else {
                        if (gzwrite($gzHandle, $chunk) === false) {
                            throw new RuntimeException('Failed writing compressed backup stream.');
                        }
                    }
                }

                if ($stderrOpen && in_array($pipes[2], $read, true)) {
                    $errChunk = fread($pipes[2], 8192);
                    if ($errChunk === '' || $errChunk === false) {
                        if (feof($pipes[2])) {
                            $stderrOpen = false;
                        }
                    } elseif (strlen($stderr) < 2048) {
                        $stderr .= $errChunk;
                    }
                }
            }
        } finally {
            if (is_resource($pipes[1])) {
                fclose($pipes[1]);
            }
            if (is_resource($pipes[2])) {
                fclose($pipes[2]);
            }
            $exitCode = proc_close($process);
        }

        if ($exitCode !== 0) {
            throw new RuntimeException('mysqldump failed (exit ' . $exitCode . '): ' . trim(substr($stderr, 0, 500)));
        }
    }

    /**
     * @return array<int, string>
     */
    private function existingHeavyTables(): array
    {
        $existing = [];
        foreach (self::HEAVY_LOG_TABLES as $table) {
            try {
                if (DB::getSchemaBuilder()->hasTable($table)) {
                    $existing[] = $table;
                }
            } catch (\Throwable) {
                // Ignore probe failure.
            }
        }

        return $existing;
    }

    private function escapeMysqlOption(string $value): string
    {
        return '"' . addcslashes($value, "\\\"\n\r") . '"';
    }

    private function binaryExists(string $binary): bool
    {
        $process = new Process(['which', $binary]);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    private function dumpMysqlPhpFallback(string $outputPath, bool $includeHeavyLogs): void
    {
        $handle = fopen($outputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open fallback dump file.');
        }

        try {
            $dbName = (string) config('database.connections.' . config('database.default') . '.database', 'isp_db');
            fwrite($handle, "-- ISP Database Backup (PHP Fallback)\n-- Generated: " . date('Y-m-d H:i:s') . "\n-- Database: {$dbName}\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = DB::select('SHOW TABLES');
            foreach ($tables as $tableRow) {
                $tableName = array_values((array) $tableRow)[0];
                fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                $createTableRes = DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createSql = $createTableRes[0]->{'Create Table'} ?? null;
                if ($createSql) {
                    fwrite($handle, $createSql . ";\n\n");
                }

                if (! $includeHeavyLogs && in_array($tableName, self::HEAVY_LOG_TABLES, true)) {
                    continue;
                }

                foreach (DB::table($tableName)->cursor() as $row) {
                    $rowArray = (array) $row;
                    $columns = implode('`, `', array_keys($rowArray));
                    $values = implode(', ', array_map(
                        static fn ($v) => $v === null ? 'NULL' : "'" . addslashes((string) $v) . "'",
                        array_values($rowArray)
                    ));
                    fwrite($handle, "INSERT INTO `{$tableName}` (`{$columns}`) VALUES ({$values});\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n-- Dump completed successfully.\n");
        } finally {
            fclose($handle);
        }
    }

    private function dumpSqlite(string $outputPath): void
    {
        $handle = fopen($outputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open SQLite dump file.');
        }

        try {
            fwrite($handle, "-- ISP SQLite Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n");
            $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            foreach ($tables as $t) {
                fwrite($handle, "DROP TABLE IF EXISTS \"{$t->name}\";\n{$t->sql};\n\n");
                foreach (DB::table($t->name)->cursor() as $row) {
                    $rowArray = (array) $row;
                    $columns = implode('", "', array_keys($rowArray));
                    $values = implode(', ', array_map(
                        static fn ($v) => $v === null ? 'NULL' : "'" . str_replace("'", "''", (string) $v) . "'",
                        array_values($rowArray)
                    ));
                    fwrite($handle, "INSERT INTO \"{$t->name}\" (\"{$columns}\") VALUES ({$values});\n");
                }
                fwrite($handle, "\n");
            }
            fwrite($handle, "-- Dump completed successfully.\n");
        } finally {
            fclose($handle);
        }
    }
}
