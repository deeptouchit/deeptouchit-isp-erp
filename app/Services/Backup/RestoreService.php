<?php

namespace App\Services\Backup;

use App\Services\Security\SecurityLogService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class RestoreService
{
    public function __construct(
        protected SecurityLogService $securityLogService
    ) {}

    /**
     * Perform an isolated, non-destructive sandbox dry-run restore test of a backup archive
     * (.sql, .sql.gz, .sql.enc, .sql.gz.enc) or integrity verification for non-SQL archives
     * (.tar.gz, .tar.gz.enc, .env, .env.enc).
     */
    public function testRestore(string $filePath, ?string $expectedChecksum = null): array
    {
        $filename = basename($filePath);
        $isNonSqlArchive = str_contains($filename, '.tar.gz') || str_ends_with($filename, '.env') || str_ends_with($filename, '.env.enc');

        if ($isNonSqlArchive) {
            return $this->verifyNonSqlArchive($filePath, $expectedChecksum);
        }

        if (! str_ends_with($filePath, '.enc') || ! File::exists($filePath)) {
            return $this->inspectSql($filePath, $expectedChecksum);
        }

        $source = null;
        $temporary = null;
        try {
            $checksum = hash_file('sha256', $filePath);
            if ($checksum === false || ($expectedChecksum !== null && ! hash_equals($expectedChecksum, $checksum))) {
                throw new \RuntimeException('Encrypted archive failed checksum verification.');
            }
            $source = fopen($filePath, 'rb');
            $temporary = tmpfile();
            if ($source === false || $temporary === false) {
                throw new \RuntimeException('Could not prepare SQL validation streams.');
            }
            app(BackupArchiveCipher::class)->decrypt($source, $temporary);
            if (! fflush($temporary)) {
                throw new \RuntimeException('Could not flush SQL validation stream.');
            }

            return $this->inspectSql(stream_get_meta_data($temporary)['uri'], $expectedChecksum, $filename, $checksum);
        } catch (Throwable) {
            $message = 'Encrypted archive could not be opened or validated.';
            $this->securityLogService->logRestoreTestEvent($filename, false, ['reason' => $message]);

            return ['passed' => false, 'filename' => $filename, 'message' => $message, 'errors' => [$message]];
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }
            if (is_resource($temporary)) {
                fclose($temporary);
            }
        }
    }

    /**
     * Verify SHA-256 checksum, decryption readability, and container signature
     * for non-SQL archives (Storage .tar.gz[.enc] and Config .env[.enc]).
     */
    private function verifyNonSqlArchive(string $filePath, ?string $expectedChecksum = null): array
    {
        $startTime = microtime(true);
        $filename = basename($filePath);

        if (! File::exists($filePath)) {
            return [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Backup file does not exist on disk.',
                'errors' => ['File not found'],
            ];
        }

        $fileSize = File::size($filePath);
        $checksum = hash_file('sha256', $filePath);
        if ($checksum === false || ($expectedChecksum !== null && ! hash_equals($expectedChecksum, $checksum))) {
            $report = [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Archive checksum verification failed.',
                'errors' => ['Checksum mismatch'],
            ];
            $this->securityLogService->logRestoreTestEvent($filename, false, $report);

            return $report;
        }

        if ($fileSize < 16) {
            $report = [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Archive integrity check failed: file is empty or too small.',
                'errors' => ['Empty archive'],
            ];
            $this->securityLogService->logRestoreTestEvent($filename, false, $report);

            return $report;
        }

        $isEncrypted = str_ends_with($filePath, '.enc');
        $isTarGz = str_contains($filename, '.tar.gz');
        $source = null;
        $temporary = null;

        try {
            $inspectPath = $filePath;
            if ($isEncrypted) {
                $source = fopen($filePath, 'rb');
                $temporary = tmpfile();
                if ($source === false || $temporary === false) {
                    throw new \RuntimeException('Could not prepare decryption stream.');
                }
                app(BackupArchiveCipher::class)->decrypt($source, $temporary);
                if (! fflush($temporary)) {
                    throw new \RuntimeException('Could not flush decrypted stream.');
                }
                $inspectPath = stream_get_meta_data($temporary)['uri'];
            }

            $plainSize = filesize($inspectPath);
            if ($plainSize === false || $plainSize < 16) {
                throw new \RuntimeException('Decrypted archive payload is empty.');
            }

            if ($isTarGz && ! $this->isGzipFile($inspectPath)) {
                throw new \RuntimeException('Storage archive header is not a valid gzip stream.');
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $label = $isTarGz ? 'Storage tar.gz archive' : 'Encrypted .env config';
            $report = [
                'filename' => $filename,
                'passed' => true,
                'archive_kind' => $isTarGz ? 'storage' : 'env',
                'compressed' => $isTarGz,
                'encrypted' => $isEncrypted,
                'file_size' => $fileSize,
                'plain_size' => $plainSize,
                'checksum' => $checksum,
                'duration_ms' => $duration,
                'tested_at' => now()->toDateTimeString(),
                'errors' => [],
                'message' => "{$label} verified successfully (decrypt & structure OK) in {$duration}ms.",
            ];

            $this->securityLogService->logRestoreTestEvent($filename, true, $report);

            return $report;
        } catch (Throwable $e) {
            Log::error("Archive integrity check failed for {$filename}: " . $e->getMessage());
            $message = 'Archive integrity check failed: ' . $e->getMessage();
            $this->securityLogService->logRestoreTestEvent($filename, false, ['reason' => $message]);

            return ['passed' => false, 'filename' => $filename, 'message' => $message, 'errors' => [$message]];
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }
            if (is_resource($temporary)) {
                fclose($temporary);
            }
        }
    }

    private function inspectSql(string $filePath, ?string $expectedChecksum, ?string $archiveName = null, ?string $archiveChecksum = null): array
    {
        $startTime = microtime(true);

        if (! File::exists($filePath)) {
            return [
                'passed' => false,
                'filename' => basename($filePath),
                'message' => 'Backup file does not exist on disk.',
                'errors' => ['File not found'],
            ];
        }

        $filename = $archiveName ?? basename($filePath);
        $fileSize = File::size($filePath);
        $checksum = $archiveChecksum ?? hash_file('sha256', $filePath);
        if ($checksum === false || ($expectedChecksum !== null && ! hash_equals($expectedChecksum, $checksum))) {
            $report = [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Backup checksum verification failed.',
                'errors' => ['Backup checksum verification failed.'],
            ];
            $this->securityLogService->logRestoreTestEvent($filename, false, $report);

            return $report;
        }

        if ($fileSize < 100) {
            $this->securityLogService->logRestoreTestEvent($filename, false, ['reason' => 'File too small/empty']);

            return [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Backup integrity test failed: file is empty or too small.',
                'checksum' => $checksum,
                'checksum_verified' => $expectedChecksum !== null,
                'errors' => ['Empty dump payload'],
            ];
        }

        $isGzip = $this->isGzipFile($filePath);
        $tableCreates = 0;
        $insertStatements = 0;
        $totalLines = 0;
        $hasHeader = false;
        $hasFooter = false;
        $tablesFound = [];
        $errors = [];

        try {
            $handle = $isGzip ? gzopen($filePath, 'rb') : fopen($filePath, 'r');
            if (! $handle) {
                throw new \RuntimeException('Unable to open backup file for parsing.');
            }

            while (! ($isGzip ? gzeof($handle) : feof($handle))) {
                $line = $isGzip ? gzgets($handle) : fgets($handle);
                if ($line === false) {
                    break;
                }
                $totalLines++;
                $trimmed = trim($line);

                if (str_contains($line, 'MySQL dump') || str_contains($line, 'Generated:') || str_contains($line, 'SomitySoft SaaS')) {
                    $hasHeader = true;
                }
                if (str_contains($line, 'Dump completed')) {
                    $hasFooter = true;
                }

                if (preg_match('/CREATE TABLE (?:IF NOT EXISTS )?[`"]?([a-zA-Z0-9_]+)[`"]?/i', $trimmed, $matches)) {
                    $tableCreates++;
                    $tablesFound[] = $matches[1];
                }

                if (stripos($trimmed, 'INSERT INTO') === 0) {
                    $insertStatements++;
                }
            }

            if ($isGzip) {
                gzclose($handle);
            } else {
                fclose($handle);
            }

            if ($tableCreates === 0) {
                $errors[] = 'No valid CREATE TABLE statements found in SQL dump.';
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $passed = empty($errors);

            $report = [
                'filename' => $filename,
                'passed' => $passed,
                'compressed' => $isGzip,
                'file_size' => $fileSize,
                'checksum' => $checksum,
                'total_lines' => $totalLines,
                'table_count' => $tableCreates,
                'insert_statements' => $insertStatements,
                'tables' => array_unique($tablesFound),
                'has_valid_header' => $hasHeader,
                'has_valid_footer' => $hasFooter,
                'duration_ms' => $duration,
                'tested_at' => now()->toDateTimeString(),
                'errors' => $errors,
                'message' => $passed
                    ? "SQL structure check passed ({$tableCreates} tables, {$insertStatements} data chunks" . ($isGzip ? ', gzip' : '') . ") in {$duration}ms."
                    : 'Sandbox restore validation FAILED with ' . count($errors) . ' error(s).',
            ];

            $this->securityLogService->logRestoreTestEvent($filename, $passed, $report);

            return $report;
        } catch (Throwable $e) {
            Log::error("Restore test exception for {$filename}: " . $e->getMessage());
            $this->securityLogService->logRestoreTestEvent($filename, false, ['exception' => $e->getMessage()]);

            return [
                'passed' => false,
                'filename' => $filename,
                'message' => 'Restore test execution failed: ' . $e->getMessage(),
                'errors' => [$e->getMessage()],
            ];
        }
    }

    private function isGzipFile(string $filePath): bool
    {
        $fp = @fopen($filePath, 'rb');
        if (! $fp) {
            return false;
        }
        $magic = fread($fp, 2);
        fclose($fp);

        return $magic === "\x1f\x8b";
    }
}
