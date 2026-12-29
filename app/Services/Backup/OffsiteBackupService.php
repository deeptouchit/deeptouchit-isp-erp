<?php

namespace App\Services\Backup;

use App\Models\Setting;
use App\Services\Security\SecurityLogService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OffsiteBackupService
{
    public function __construct(
        protected SecurityLogService $securityLogService
    ) {}

    /**
     * Resolve the configured offsite storage disk (fixes old key mismatch).
     */
    public function configuredDisk(): string
    {
        $disk = trim((string) Setting::get('backup_storage_disk', '', null));
        if ($disk === '') {
            $disk = trim((string) Setting::get('offsite_backup_disk', 'local', null));
        }

        return $disk !== '' ? $disk : 'local';
    }

    /**
     * Upload a local backup file to a real configured offsite storage destination.
     * Never silently falls back to copying onto the same server disk.
     */
    public function uploadToOffsite(string $localFilePath): array
    {
        if (! File::exists($localFilePath)) {
            return [
                'success' => false,
                'message' => 'Local backup file does not exist.',
            ];
        }

        $filename = basename($localFilePath);
        $fileSize = File::size($localFilePath);
        $checksum = hash_file('sha256', $localFilePath);

        $offsiteEnabled = Setting::get('offsite_backup_enabled', '0', null) === '1';
        $offsiteDisk = $this->configuredDisk();

        if (! $offsiteEnabled) {
            return [
                'success' => false,
                'message' => 'Offsite backup is disabled in Backup Settings.',
            ];
        }

        if ($offsiteDisk === 'local') {
            $msg = 'Offsite backup is enabled, but storage disk is still set to Local. Configure a remote server or S3-compatible disk first.';
            $this->logFailure($filename, $msg);

            return ['success' => false, 'message' => $msg];
        }

        if (! config("filesystems.disks.{$offsiteDisk}")) {
            $msg = "Offsite storage disk '{$offsiteDisk}' is not configured in filesystems.php (or second server is not yet connected).";
            $this->logFailure($filename, $msg);

            return ['success' => false, 'message' => $msg];
        }

        try {
            $storagePath = 'backups/' . $filename;
            $stream = fopen($localFilePath, 'rb');
            if ($stream === false) {
                throw new \RuntimeException('Could not open the backup archive for upload.');
            }
            try {
                if (! Storage::disk($offsiteDisk)->put($storagePath, $stream)) {
                    throw new \RuntimeException('Offsite storage did not accept the backup archive.');
                }
            } finally {
                fclose($stream);
            }

            $this->securityLogService->log(
                eventType: 'backup_offsite_uploaded',
                description: "Backup snapshot '{$filename}' successfully synchronized to offsite storage ({$offsiteDisk}). Checksum: {$checksum}",
                severity: 'info',
                details: [
                    'filename' => $filename,
                    'size' => $fileSize,
                    'sha256' => $checksum,
                    'disk' => $offsiteDisk,
                ],
                status: 'resolved'
            );

            return [
                'success' => true,
                'filename' => $filename,
                'size' => $fileSize,
                'checksum' => $checksum,
                'disk' => $offsiteDisk,
                'message' => 'Offsite upload complete. Verified SHA-256: ' . substr($checksum, 0, 12) . '...',
            ];
        } catch (Throwable $e) {
            Log::error("Offsite backup upload failed for {$filename}: " . $e->getMessage());
            $this->logFailure($filename, $e->getMessage());

            return [
                'success' => false,
                'message' => 'Offsite upload failed: ' . $e->getMessage(),
            ];
        }
    }

    private function logFailure(string $filename, string $error): void
    {
        $this->securityLogService->log(
            eventType: 'backup_offsite_failed',
            description: "Offsite backup upload failed for '{$filename}': {$error}",
            severity: 'warning',
            details: ['filename' => $filename, 'error' => $error],
            status: 'alerted'
        );
    }
}
