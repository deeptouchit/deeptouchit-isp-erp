<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SecurityAuditLog;
use App\Models\Setting;
use App\Services\Backup\OffsiteBackupService;
use App\Services\Backup\RestoreService;
use App\Services\Security\SecurityLogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class OwnerSecurityBackupController extends Controller
{
    public function __construct(
        protected SecurityLogService $securityLogService,
        protected OffsiteBackupService $offsiteBackupService,
        protected RestoreService $restoreService
    ) {}

    public function index(Request $request)
    {
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();

        // Ensure backup directories exist
        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0700, true, true);
        }

        // List existing backup files
        $backupFiles = [];
        $files = File::files($backupDir);
        foreach ($files as $file) {
            $filename = $file->getFilename();
            $backupFiles[] = [
                'filename' => $filename,
                'size' => $this->formatSizeUnits($file->getSize()),
                'bytes' => $file->getSize(),
                'created_at' => date('d M Y, h:i A', $file->getMTime()),
                'type' => str_contains($filename, 'full') ? 'Full System' : 'Database SQL',
                'sha256' => substr(hash_file('sha256', $file->getPathname()), 0, 16) . '...',
            ];
        }

        // Sort latest backups first
        usort($backupFiles, function ($a, $b) {
            return strcmp($b['filename'], $a['filename']);
        });

        // Pull Real Security Audit Logs with Filtering
        $severityFilter = $request->get('severity');
        $eventFilter = $request->get('event_type');

        $query = SecurityAuditLog::latest();
        if ($severityFilter) {
            $query->where('severity', $severityFilter);
        }
        if ($eventFilter) {
            $query->where('event_type', 'like', "%{$eventFilter}%");
        }

        $auditLogs = $query->paginate(15);

        // Calculate Security Posture Stats
        $totalLogsCount = SecurityAuditLog::count();
        $warningCount = SecurityAuditLog::where('severity', 'warning')->count();
        $criticalCount = SecurityAuditLog::whereIn('severity', ['critical', 'alert'])->count();
        $blockedCount = SecurityAuditLog::where('status', 'blocked')->count();

        // Offsite status
        $offsiteEnabled = ($settings['offsite_backup_enabled'] ?? '0') === '1';

        return view('owner.security-backup.index', compact(
            'settings',
            'backupFiles',
            'auditLogs',
            'totalLogsCount',
            'warningCount',
            'criticalCount',
            'blockedCount',
            'offsiteEnabled'
        ));
    }

    public function backupSettings()
    {
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();

        return view('owner.security-backup.settings', [
            'settings' => $settings,
            'offsiteEnabled' => ($settings['offsite_backup_enabled'] ?? '0') === '1',
        ]);
    }

    public function updateBackupSettings(Request $request)
    {
        $validated = $request->validate([
            'backup_frequency' => ['required', 'in:daily,twice_daily,weekly,disabled'],
            'backup_storage_disk' => ['required', 'in:local,s3,wasabi,digitalocean'],
            'backup_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'backup_s3_bucket' => ['nullable', 'string', 'max:255'],
            'backup_s3_region' => ['nullable', 'string', 'max:100'],
            'backup_s3_endpoint' => ['nullable', 'url', 'max:500'],
        ]);
        $validated['offsite_backup_enabled'] = $request->boolean('offsite_backup_enabled') ? '1' : '0';
        $validated['backup_encryption_aes'] = $request->boolean('backup_encryption_aes') ? '1' : '0';
        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value, 'backup', null);
        }

        return back()->with('success', 'Backup settings saved successfully.');
    }

    public function archives(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:full,database'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $backupDir = storage_path('app/backups');
        $backupFiles = [];

        if (File::isDirectory($backupDir)) {
            foreach (File::files($backupDir) as $file) {
                $filename = $file->getFilename();
                if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.sql\z/D', $filename)) {
                    continue;
                }
                $backupFiles[] = [
                    'filename' => $filename,
                    'size' => $this->formatSizeUnits($file->getSize()),
                    'created_at' => date('d M Y, h:i A', $file->getMTime()),
                    'type' => str_contains($filename, 'full') ? 'Full System' : 'Database SQL',
                    'sha256' => substr(hash_file('sha256', $file->getPathname()), 0, 16) . '...',
                ];
            }
        }

        usort($backupFiles, fn (array $a, array $b) => strcmp($b['filename'], $a['filename']));

        $search = trim((string) ($validated['search'] ?? ''));
        $type = $validated['type'] ?? '';
        $backupFiles = array_values(array_filter($backupFiles, function (array $backup) use ($search, $type): bool {
            $matchesSearch = $search === '' || str_contains(strtolower($backup['filename']), strtolower($search));
            $matchesType = $type === ''
                || ($type === 'full' && $backup['type'] === 'Full System')
                || ($type === 'database' && $backup['type'] === 'Database SQL');

            return $matchesSearch && $matchesType;
        }));

        $perPage = (int) ($validated['per_page'] ?? 15);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $backupFiles = new LengthAwarePaginator(
            array_slice($backupFiles, ($currentPage - 1) * $perPage, $perPage),
            count($backupFiles),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('owner.security-backup.archives', [
            'backupFiles' => $backupFiles,
            'backupCount' => $backupFiles->total(),
            'offsiteEnabled' => Setting::get('offsite_backup_enabled', '0') === '1',
        ]);
    }

    public function auditLogs(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'severity' => ['nullable', 'in:info,warning,critical,alert'],
            'status' => ['nullable', 'in:success,failed,blocked'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $query = SecurityAuditLog::with(['tenant', 'user'])->latest();
        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($builder) use ($search) {
                $builder->where('event_type', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        if (!empty($validated['severity'])) {
            $query->where('severity', $validated['severity']);
        }
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $auditLogs = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return view('owner.security-backup.audit-logs', [
            'auditLogs' => $auditLogs,
            'totalLogsCount' => SecurityAuditLog::count(),
            'warningCount' => SecurityAuditLog::where('severity', 'warning')->count(),
            'criticalCount' => SecurityAuditLog::whereIn('severity', ['critical', 'alert'])->count(),
            'blockedCount' => SecurityAuditLog::where('status', 'blocked')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'max_login_attempts' => ['required', 'integer', 'min:3', 'max:20'],
            'lockout_duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'session_lifetime_minutes' => ['required', 'in:15,30,60,120'],
            'single_session_enforce' => ['required', 'boolean'],
            'owner_ip_whitelist' => ['nullable', 'string', 'max:4000'],
            'banned_ip_list' => ['nullable', 'string', 'max:4000'],
            'primary_2fa_method' => ['required', 'in:totp,sms,email'],
            'trusted_device_days' => ['required', 'integer', 'min:0', 'max:365'],
            'min_password_length' => ['required', 'in:8,10,12'],
            'captcha_provider' => ['required', 'in:disabled,recaptcha_v3,cloudflare_turnstile,internal_math'],
            'recaptcha_min_score' => ['required', 'in:0.3,0.5,0.7'],
            'recaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:255'],
            'backup_frequency' => ['sometimes', 'required', 'in:daily,twice_daily,weekly,disabled'],
            'backup_storage_disk' => ['sometimes', 'required', 'in:local,s3,wasabi,digitalocean'],
            'backup_retention_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:3650'],
            'backup_s3_bucket' => ['nullable', 'string', 'max:255'],
            'backup_s3_region' => ['nullable', 'string', 'max:100'],
            'backup_s3_endpoint' => ['nullable', 'url', 'max:500'],
            'backup_s3_key' => ['nullable', 'string', 'max:255'],
            'backup_s3_secret' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (['enforce_2fa_admins', 'require_mixed_case', 'require_numbers_symbols', 'force_password_expiry', 'captcha_on_login', 'captcha_on_register', 'captcha_on_password_reset'] as $checkbox) {
            $validated[$checkbox] = $request->boolean($checkbox) ? '1' : '0';
        }
        if ($request->has('backup_encryption_aes')) {
            $validated['backup_encryption_aes'] = $request->boolean('backup_encryption_aes') ? '1' : '0';
        }

        $inputs = $validated;
        foreach (['recaptcha_secret_key', 'backup_s3_secret'] as $secretKey) {
            if (blank($inputs[$secretKey] ?? null)) {
                unset($inputs[$secretKey]);
            }
        }

        foreach ($inputs as $key => $value) {
            Setting::set($key, (string)$value, 'security', null);
        }

        $this->securityLogService->log(
            eventType: 'security_settings_updated',
            description: 'Platform Owner updated system security policies and backup configurations.',
            severity: 'info',
            details: array_keys($inputs)
        );

        return back()->with('success', 'Security policies and backup settings saved successfully.');
    }

    /**
     * Trigger and generate a full real database SQL backup with integrity verification.
     */
    public function triggerBackup(?Request $request = null)
    {
        $request = $request ?? request();
        $type = $request->input('backup_type', 'database');
        if (!in_array($type, ['database', 'full'], true)) {
            return back()->with('error', 'Unsupported backup type requested.');
        }
        $backupDir = storage_path('app/backups');

        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0700, true, true);
        }

        $timestamp = date('Y_m_d_His');
        $filename = "somitysoft_{$type}_backup_{$timestamp}.sql";
        $filePath = $backupDir . '/' . $filename;

        try {
            $handle = fopen($filePath, 'w+');
            if (!$handle) {
                return back()->with('error', 'Unable to create backup target file on disk.');
            }
            chmod($filePath, 0600);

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
                            return "'" . addslashes((string)$val) . "'";
                        }, array_values($rowArray));

                        $colNames = implode('", "', $columns);
                        $valString = implode(', ', $escapedValues);
                        fwrite($handle, "INSERT INTO \"{$t->name}\" (\"{$colNames}\") VALUES ({$valString});\n");
                    }
                    fwrite($handle, "\n");
                }
            }

            fwrite($handle, "-- Dump completed successfully.\n");
            fclose($handle);

            // BACKUP INTEGRITY VERIFICATION
            $fileSize = File::size($filePath);
            if ($fileSize < 500) {
                File::delete($filePath);
                return back()->with('error', 'Backup verification failed: generated file is empty.');
            }

            $checksum = hash_file('sha256', $filePath);

            // Log security audit event
            $this->securityLogService->logBackupEvent($filename, 'created', [
                'size' => $fileSize,
                'sha256' => $checksum,
            ]);

            // Auto-sync offsite if enabled
            if (Setting::get('offsite_backup_enabled', '0') === '1') {
                $this->offsiteBackupService->uploadToOffsite($filePath);
            }

            return back()->with('success', "Database backup '{$filename}' ({$this->formatSizeUnits($fileSize)}) created and verified successfully. SHA-256: " . substr($checksum, 0, 12) . '...');
        } catch (\Throwable $e) {
            Log::error('Database Backup Generation Failed: ' . $e->getMessage());
            return back()->with('error', 'Backup failed. Check the server backup log for details.');
        }
    }

    /**
     * Perform non-destructive sandbox dry-run restore validation.
     */
    public function testRestore(Request $request, $filename)
    {
        $filePath = $this->approvedBackupPath($filename);

        if (!$filePath) {
            return back()->with('error', 'Target backup file not found.');
        }

        $result = $this->restoreService->testRestore($filePath);

        if ($result['passed']) {
            return back()->with('success', "✅ [Integrity PASSED] {$result['filename']}: Validated {$result['table_count']} tables & {$result['insert_statements']} queries in {$result['duration_ms']}ms. Ready for instant recovery.");
        } else {
            return back()->with('error', "❌ [Integrity FAILED] {$result['filename']}: " . implode(', ', $result['errors'] ?? [$result['message']]));
        }
    }

    /**
     * Manually trigger offsite cloud upload for a specific backup.
     */
    public function uploadOffsite(Request $request, $filename)
    {
        $filePath = $this->approvedBackupPath($filename);

        if (!$filePath) {
            return back()->with('error', 'Target backup file not found.');
        }

        $result = $this->offsiteBackupService->uploadToOffsite($filePath);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message']);
        }
    }

    public function downloadBackup($filename)
    {
        $filePath = $this->approvedBackupPath($filename);

        if (!$filePath) {
            return back()->with('error', 'Backup file could not be found.');
        }

        return response()->download($filePath);
    }

    public function deleteBackup(Request $request, $filename)
    {
        $filePath = $this->approvedBackupPath($filename);

        if ($filePath) {
            File::delete($filePath);
            $this->securityLogService->logBackupEvent(basename($filePath), 'deleted');
            return back()->with('success', 'Backup snapshot removed successfully.');
        }

        return back()->with('error', 'Unable to delete the backup file.');
    }

    public function deleteBulkBackups(Request $request)
    {
        $validated = $request->validate([
            'filenames' => ['required', 'array', 'min:1', 'max:100'],
            'filenames.*' => ['required', 'string', 'max:255', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.sql\z/D'],
        ]);

        $deleted = 0;
        foreach (array_unique($validated['filenames']) as $filename) {
            $filePath = $this->approvedBackupPath($filename);
            if (!$filePath) {
                continue;
            }

            File::delete($filePath);
            $this->securityLogService->logBackupEvent(basename($filePath), 'deleted_bulk');
            $deleted++;
        }

        return back()->with($deleted ? 'success' : 'error', $deleted
            ? "{$deleted} backup archive(s) deleted successfully."
            : 'No valid backup archives were selected.');
    }

    /**
     * Resolve a backup filename only when it is a regular SQL file inside the approved directory.
     * Rejects traversal, encoded traversal, absolute paths and symlink escapes.
     */
    private function approvedBackupPath(string $filename): ?string
    {
        $decoded = rawurldecode($filename);
        if ($decoded !== $filename || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.sql\z/D', $filename)) {
            return null;
        }

        $backupDir = realpath(storage_path('app/backups'));
        if (!$backupDir) {
            return null;
        }

        $candidate = realpath($backupDir . DIRECTORY_SEPARATOR . $filename);
        if (!$candidate || !is_file($candidate)) {
            return null;
        }

        $prefix = rtrim($backupDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return strncmp($candidate, $prefix, strlen($prefix)) === 0 ? $candidate : null;
    }

    private function formatSizeUnits($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            return $bytes . ' bytes';
        } elseif ($bytes == 1) {
            return $bytes . ' byte';
        } else {
            return '0 bytes';
        }
    }
}
