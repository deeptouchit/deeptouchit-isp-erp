<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SecurityAuditLog;
use App\Models\Setting;
use App\Services\Backup\OffsiteBackupService;
use App\Services\Backup\OwnerBackupService;
use App\Services\Backup\RestoreService;
use App\Services\Security\SecurityLogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

class OwnerSecurityBackupController extends Controller
{
    private const ARCHIVE_PATTERN = '/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:sql(?:\.gz)?|tar\.gz|env)(?:\.enc)?\z/D';

    public function __construct(
        protected SecurityLogService $securityLogService,
        protected OffsiteBackupService $offsiteBackupService,
        protected RestoreService $restoreService
    ) {}

    public function index(Request $request)
    {
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();

        // Lightweight KPI counts only (backup archives & audit stream live on their dedicated pages)
        $totalLogsCount = SecurityAuditLog::count();
        $warningCount = SecurityAuditLog::where('severity', 'warning')->count();
        $criticalCount = SecurityAuditLog::whereIn('severity', ['critical', 'alert'])->count();
        $blockedCount = SecurityAuditLog::where('status', 'blocked')->count();
        $offsiteEnabled = ($settings['offsite_backup_enabled'] ?? '0') === '1';

        return view('owner.security-backup.index', compact(
            'settings',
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
        $backupDir = storage_path('app/backups');

        $archiveCount = 0;
        $totalArchiveBytes = 0;
        $lastBackupAt = null;
        $lastBackupSize = null;
        $lastBackupName = null;

        if (File::isDirectory($backupDir)) {
            $files = [];
            foreach (File::files($backupDir) as $file) {
                $name = $file->getFilename();
                if (! preg_match(self::ARCHIVE_PATTERN, $name)) {
                    continue;
                }
                $archiveCount++;
                $totalArchiveBytes += $file->getSize();
                $files[] = [
                    'name' => $name,
                    'size' => $file->getSize(),
                    'mtime' => $file->getMTime(),
                ];
            }
            if ($files !== []) {
                usort($files, fn (array $a, array $b) => $b['mtime'] <=> $a['mtime']);
                $lastBackupName = $files[0]['name'];
                $lastBackupSize = $this->formatSizeUnits($files[0]['size']);
                $lastBackupAt = date('d M, h:i A', $files[0]['mtime']);
            }
        }

        $diskPath = File::isDirectory($backupDir) ? $backupDir : storage_path('app');
        $diskFree = @disk_free_space($diskPath);
        $diskTotal = @disk_total_space($diskPath);
        $diskFreeLabel = $diskFree !== false ? $this->formatSizeUnits((int) $diskFree) : '—';
        $diskUsedPct = ($diskFree !== false && $diskTotal !== false && $diskTotal > 0)
            ? round((($diskTotal - $diskFree) / $diskTotal) * 100)
            : null;

        $hasS3Secret = ! empty($settings['backup_s3_secret']);
        unset($settings['backup_s3_secret']);

        return view('owner.security-backup.settings', [
            'settings' => $settings,
            'offsiteEnabled' => ($settings['offsite_backup_enabled'] ?? '0') === '1',
            'includeHeavyLogs' => ($settings['backup_include_heavy_logs'] ?? '0') === '1',
            'includeStorage' => ($settings['backup_include_storage'] ?? '1') === '1',
            'includeEnv' => ($settings['backup_include_env'] ?? '1') === '1',
            'hasS3Secret' => $hasS3Secret,
            'archiveCount' => $archiveCount,
            'totalArchiveSize' => $this->formatSizeUnits($totalArchiveBytes),
            'lastBackupAt' => $lastBackupAt,
            'lastBackupSize' => $lastBackupSize,
            'lastBackupName' => $lastBackupName,
            'diskFreeLabel' => $diskFreeLabel,
            'diskUsedPct' => $diskUsedPct,
        ]);
    }

    public function updateBackupSettings(Request $request)
    {
        $validated = $request->validate([
            'backup_storage_disk' => ['required', 'in:local,s3,wasabi,digitalocean,r2'],
            'backup_s3_bucket' => ['nullable', 'string', 'max:255'],
            'backup_s3_region' => ['nullable', 'string', 'max:100'],
            'backup_s3_endpoint' => ['nullable', 'url', 'max:500'],
            'backup_s3_key' => ['nullable', 'string', 'max:255'],
            'backup_s3_secret' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['offsite_backup_enabled'] = $request->boolean('offsite_backup_enabled') ? '1' : '0';
        $validated['backup_encryption_aes'] = $request->boolean('backup_encryption_aes') ? '1' : '0';
        $validated['backup_include_heavy_logs'] = $request->boolean('backup_include_heavy_logs') ? '1' : '0';
        $validated['backup_include_storage'] = $request->boolean('backup_include_storage') ? '1' : '0';
        $validated['backup_include_env'] = $request->boolean('backup_include_env') ? '1' : '0';

        // Keep saved encrypted secret when left blank
        if (blank($validated['backup_s3_secret'] ?? null)) {
            unset($validated['backup_s3_secret']);
        }

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value, 'backup', null);
        }

        $this->securityLogService->log(
            eventType: 'backup_settings_updated',
            description: 'Platform Owner updated backup storage, compression, and offsite settings.',
            severity: 'info',
            details: array_keys($validated),
            status: 'resolved'
        );

        return back()->with('success', 'Backup storage settings saved successfully.');
    }

    public function archives(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:full,database,storage,env,legacy'],
            'location' => ['nullable', 'in:local_only,offsite_synced,offsite_failed'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $backupDir = storage_path('app/backups');
        $allArchives = [];
        $totalBytes = 0;
        $dbBackupCount = 0;
        $fileConfigCount = 0;
        $offsiteSyncedCount = 0;
        $offsiteFailedCount = 0;

        if (File::isDirectory($backupDir)) {
            $checksums = SecurityAuditLog::query()
                ->where('event_type', 'backup_created')
                ->latest('id')
                ->limit(300)
                ->get(['details'])
                ->mapWithKeys(function (SecurityAuditLog $log): array {
                    $file = data_get($log->details, 'filename');
                    $hash = data_get($log->details, 'checksum') ?: data_get($log->details, 'sha256');
                    return ($file && $hash) ? [(string) $file => (string) $hash] : [];
                });

            // Latest offsite sync outcome per filename (newest audit log wins)
            $offsiteLogs = SecurityAuditLog::query()
                ->whereIn('event_type', ['backup_offsite_uploaded', 'backup_offsite_failed'])
                ->latest('id')
                ->limit(500)
                ->get(['event_type', 'details', 'created_at']);

            $offsiteByFile = [];
            foreach ($offsiteLogs as $log) {
                $file = (string) data_get($log->details, 'filename', '');
                if ($file === '' || isset($offsiteByFile[$file])) {
                    continue;
                }
                $offsiteByFile[$file] = [
                    'uploaded' => $log->event_type === 'backup_offsite_uploaded',
                    'disk' => (string) data_get($log->details, 'disk', ''),
                    'error' => (string) data_get($log->details, 'error', ''),
                    'at' => $log->created_at?->format('d M Y, h:i A') ?? '—',
                ];
            }

            foreach (File::files($backupDir) as $file) {
                $filename = $file->getFilename();
                if (! preg_match(self::ARCHIVE_PATTERN, $filename)) {
                    continue;
                }

                $bytes = $file->getSize();
                $mtime = $file->getMTime();
                $totalBytes += $bytes;

                $isLegacy = str_starts_with($filename, 'somitysoft_');
                $isCompressed = str_contains($filename, '.gz');
                $isEncrypted = str_ends_with($filename, '.enc');

                if (str_contains($filename, '_storage_')) {
                    $typeKey = 'storage';
                    $typeLabel = 'Storage';
                    $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $displayName = 'Storage Files Backup (Public & Private)';
                    $isSql = false;
                    $fileConfigCount++;
                } elseif (str_contains($filename, '_env_')) {
                    $typeKey = 'env';
                    $typeLabel = 'Config';
                    $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    $displayName = 'Environment Config (.env)';
                    $isSql = false;
                    $fileConfigCount++;
                } elseif (str_contains($filename, '_full_')) {
                    $typeKey = 'full';
                    $typeLabel = 'Full';
                    $badgeClass = 'bg-purple-50 text-purple-700 border-purple-200';
                    $displayName = $isCompressed ? 'Full System Backup (GZIP)' : 'Full System Backup';
                    $isSql = true;
                    $dbBackupCount++;
                } elseif ($isLegacy) {
                    $typeKey = 'legacy';
                    $typeLabel = 'Legacy DB';
                    $badgeClass = 'bg-slate-100 text-slate-600 border-slate-300';
                    $displayName = $isCompressed ? 'Legacy Database Backup (GZIP)' : 'Legacy Database Backup (Uncompressed)';
                    $isSql = true;
                    $dbBackupCount++;
                } else {
                    $typeKey = 'database';
                    $typeLabel = 'Database';
                    $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
                    $displayName = $isCompressed ? 'Database Backup (SQL · GZIP)' : 'Database Backup (SQL)';
                    $isSql = true;
                    $dbBackupCount++;
                }

                $formatParts = [];
                if ($isCompressed) {
                    $formatParts[] = str_contains($filename, '.tar.gz') ? 'TAR.GZ' : 'GZIP';
                } elseif ($isSql) {
                    $formatParts[] = 'SQL';
                } else {
                    $formatParts[] = 'ENV';
                }
                if ($isEncrypted) {
                    $formatParts[] = 'AES-256';
                }

                $fullHash = $checksums[$filename] ?? '';
                $offsiteState = $offsiteByFile[$filename] ?? null;

                if ($offsiteState !== null && $offsiteState['uploaded']) {
                    $locationKey = 'offsite_synced';
                    $locationLabel = 'Local + Offsite';
                    $locationBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $locationIcon = 'fa-cloud-arrow-up';
                    $offsiteSyncedCount++;
                } elseif ($offsiteState !== null && ! $offsiteState['uploaded']) {
                    $locationKey = 'offsite_failed';
                    $locationLabel = 'Offsite Failed';
                    $locationBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                    $locationIcon = 'fa-triangle-exclamation';
                    $offsiteFailedCount++;
                } else {
                    $locationKey = 'local_only';
                    $locationLabel = 'Local Only';
                    $locationBadge = 'bg-slate-100 text-slate-600 border-slate-200';
                    $locationIcon = 'fa-server';
                }

                $allArchives[] = [
                    'filename' => $filename,
                    'display_name' => $displayName,
                    'type_key' => $typeKey,
                    'type' => $typeLabel,
                    'badge_class' => $badgeClass,
                    'format_label' => implode(' + ', $formatParts),
                    'is_sql' => $isSql,
                    'is_legacy' => $isLegacy,
                    'compressed' => $isCompressed,
                    'encrypted' => $isEncrypted,
                    'bytes' => $bytes,
                    'size' => $this->formatSizeUnits($bytes),
                    'mtime' => $mtime,
                    'created_at' => date('d M Y, h:i A', $mtime),
                    'created_short' => date('d M, h:i A', $mtime),
                    'sha256' => $fullHash !== '' ? substr($fullHash, 0, 14) . '...' : '—',
                    'sha256_full' => $fullHash,
                    'location_key' => $locationKey,
                    'location_label' => $locationLabel,
                    'location_badge' => $locationBadge,
                    'location_icon' => $locationIcon,
                    'offsite_disk' => $offsiteState['disk'] ?? '',
                    'offsite_synced_at' => $offsiteState['at'] ?? '—',
                    'offsite_error' => $offsiteState['error'] ?? '',
                ];
            }
        }

        // Sort newest first by modification timestamp (never alphabetical by filename)
        usort($allArchives, fn (array $a, array $b) => ($b['mtime'] <=> $a['mtime']) ?: strcmp($b['filename'], $a['filename']));

        $totalArchiveCount = count($allArchives);
        $latestBackupAt = $allArchives[0]['created_short'] ?? 'None';

        $search = trim((string) ($validated['search'] ?? ''));
        $type = $validated['type'] ?? '';
        $location = $validated['location'] ?? '';
        $filteredArchives = array_values(array_filter($allArchives, function (array $backup) use ($search, $type, $location): bool {
            $needle = strtolower($search);
            $matchesSearch = $search === ''
                || str_contains(strtolower($backup['filename']), $needle)
                || str_contains(strtolower($backup['display_name']), $needle)
                || str_contains(strtolower($backup['type']), $needle)
                || str_contains(strtolower($backup['location_label']), $needle);

            $matchesType = $type === '' || $backup['type_key'] === $type;
            $matchesLocation = $location === '' || $backup['location_key'] === $location;

            return $matchesSearch && $matchesType && $matchesLocation;
        }));

        $perPage = (int) ($validated['per_page'] ?? 15);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $backupFiles = new LengthAwarePaginator(
            array_slice($filteredArchives, ($currentPage - 1) * $perPage, $perPage),
            count($filteredArchives),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('owner.security-backup.archives', [
            'backupFiles' => $backupFiles,
            'backupCount' => $totalArchiveCount,
            'totalSizeFormatted' => $this->formatSizeUnits($totalBytes),
            'dbBackupCount' => $dbBackupCount,
            'fileConfigCount' => $fileConfigCount,
            'latestBackupAt' => $latestBackupAt,
            'offsiteSyncedCount' => $offsiteSyncedCount,
            'offsiteFailedCount' => $offsiteFailedCount,
            'offsiteEnabled' => Setting::get('offsite_backup_enabled', '0') === '1',
        ]);
    }

    public function auditLogs(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'severity' => ['nullable', 'in:info,warning,critical,alert'],
            'status' => ['nullable', 'in:logged,resolved,alerted,blocked'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'actor_type' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $query = SecurityAuditLog::query()->latest('id');
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('event_type', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('request_url', 'like', "%{$search}%");
            });
        }
        if (!empty($validated['severity'])) {
            $query->where('severity', $validated['severity']);
        }
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (!empty($validated['event_type'])) {
            $query->where('event_type', $validated['event_type']);
        }
        if (!empty($validated['actor_type'])) {
            $query->where('actor_type', $validated['actor_type']);
        }
        if (!empty($validated['start_date'])) {
            $query->whereDate('created_at', '>=', $validated['start_date']);
        }
        if (!empty($validated['end_date'])) {
            $query->whereDate('created_at', '<=', $validated['end_date']);
        }

        $perPage = (int) ($validated['per_page'] ?? 15);
        $auditLogs = $query->paginate($perPage)->withQueryString();

        $eventTypes = SecurityAuditLog::query()
            ->whereNotNull('event_type')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        $actorTypes = SecurityAuditLog::query()
            ->whereNotNull('actor_type')
            ->distinct()
            ->orderBy('actor_type')
            ->pluck('actor_type');

        return view('owner.security-backup.audit-logs', [
            'auditLogs' => $auditLogs,
            'eventTypes' => $eventTypes,
            'actorTypes' => $actorTypes,
            'totalLogsCount' => SecurityAuditLog::count(),
            'warningCount' => SecurityAuditLog::where('severity', 'warning')->count(),
            'criticalCount' => SecurityAuditLog::whereIn('severity', ['critical', 'alert'])->count(),
            'blockedCount' => SecurityAuditLog::where('status', 'blocked')->count(),
        ]);
    }

    public function clearAuditLogs(Request $request)
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:date_range,monthly,yearly,older_30_days,older_365_days,all'],
            'start_date' => ['required_if:scope,date_range', 'nullable', 'date'],
            'end_date' => ['required_if:scope,date_range', 'nullable', 'date', 'after_or_equal:start_date'],
            'month' => ['required_if:scope,monthly', 'nullable', 'regex:/^\d{4}-\d{2}$/'],
            'year' => ['required_if:scope,yearly', 'nullable', 'integer', 'min:2020', 'max:2100'],
        ]);

        $scope = $validated['scope'];
        $query = SecurityAuditLog::query();
        $rangeLabel = '';

        if ($scope === 'date_range') {
            $query->whereDate('created_at', '>=', $validated['start_date'])
                ->whereDate('created_at', '<=', $validated['end_date']);
            $rangeLabel = "{$validated['start_date']} to {$validated['end_date']}";
        } elseif ($scope === 'monthly') {
            [$year, $month] = explode('-', $validated['month']);
            $query->whereYear('created_at', (int) $year)
                ->whereMonth('created_at', (int) $month);
            $rangeLabel = "Month {$validated['month']}";
        } elseif ($scope === 'yearly') {
            $query->whereYear('created_at', (int) $validated['year']);
            $rangeLabel = "Year {$validated['year']}";
        } elseif ($scope === 'older_30_days') {
            $cutoff = now()->subDays(30)->startOfDay();
            $query->where('created_at', '<', $cutoff);
            $rangeLabel = 'Older than 30 days (before ' . $cutoff->format('Y-m-d') . ')';
        } elseif ($scope === 'older_365_days') {
            $cutoff = now()->subDays(365)->startOfDay();
            $query->where('created_at', '<', $cutoff);
            $rangeLabel = 'Older than 365 days (before ' . $cutoff->format('Y-m-d') . ')';
        } else {
            $rangeLabel = 'All logs';
        }

        $deleted = $query->delete();

        $this->securityLogService->log(
            eventType: 'security_audit_logs_cleared',
            description: "Cleared {$deleted} security audit log record(s) ({$rangeLabel}).",
            severity: 'warning',
            details: [
                'scope' => $scope,
                'range' => $rangeLabel,
                'deleted_count' => $deleted,
            ],
            status: 'resolved'
        );

        return redirect()->route('owner.security.audit-logs')
            ->with('success', "Cleared {$deleted} security audit log(s) ({$rangeLabel}).");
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

        // Validate IP/CIDR entries and protect against accidental Owner self-lockout
        $policy = app(\App\Services\Security\SecurityPolicyService::class);
        $currentIp = (string) $request->ip();
        $ipErrors = [];

        $whitelist = $policy->parseIpList($validated['owner_ip_whitelist'] ?? '');
        foreach ($whitelist as $entry) {
            if (!$policy->isValidIpOrCidr($entry)) {
                $ipErrors['owner_ip_whitelist'] = "Invalid IP or CIDR entry: {$entry}";
                break;
            }
        }
        if (!isset($ipErrors['owner_ip_whitelist']) && $whitelist !== [] && !$policy->ipMatches($currentIp, $whitelist)) {
            $ipErrors['owner_ip_whitelist'] = "Your current IP ({$currentIp}) must be included in the whitelist to prevent locking yourself out.";
        }

        $banned = $policy->parseIpList($validated['banned_ip_list'] ?? '');
        foreach ($banned as $entry) {
            if (!$policy->isValidIpOrCidr($entry)) {
                $ipErrors['banned_ip_list'] = "Invalid IP or CIDR entry: {$entry}";
                break;
            }
        }
        if (!isset($ipErrors['banned_ip_list']) && $banned !== [] && $policy->ipMatches($currentIp, $banned)) {
            $ipErrors['banned_ip_list'] = "You cannot ban your own current IP address ({$currentIp}).";
        }

        if ($ipErrors !== []) {
            return back()->withErrors($ipErrors)->withInput($request->except(['recaptcha_secret_key', 'backup_s3_secret']));
        }

        // Require site/secret keys when enabling external captcha providers
        if (in_array($validated['captcha_provider'], ['cloudflare_turnstile', 'recaptcha_v3'], true)) {
            $captchaErrors = [];
            if (blank($validated['recaptcha_site_key'] ?? null)) {
                $captchaErrors['recaptcha_site_key'] = 'Site key is required for the selected captcha provider.';
            }
            $existingSecret = (string) Setting::get('recaptcha_secret_key', '', null);
            if (blank($validated['recaptcha_secret_key'] ?? null) && blank($existingSecret)) {
                $captchaErrors['recaptcha_secret_key'] = 'Secret key is required for the selected captcha provider.';
            }
            if ($captchaErrors !== []) {
                return back()->withErrors($captchaErrors)->withInput($request->except(['recaptcha_secret_key', 'backup_s3_secret']));
            }
        }

        $validated['owner_ip_whitelist'] = implode("\n", $whitelist);
        $validated['banned_ip_list'] = implode("\n", $banned);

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
        $type = ($request ?? request())->input('backup_type', 'database');
        if (! in_array($type, ['database', 'full'], true)) {
            return back()->with('error', 'Unsupported backup type requested.');
        }

        try {
            $archive = app(OwnerBackupService::class)->create($type);
            $extras = $archive['extra_archives'] ?? [];
            $extraNote = $extras !== []
                ? ' (+' . count($extras) . ' companion archive(s): ' . implode(', ', array_map(fn ($x) => strtoupper((string) ($x['type'] ?? 'file')) . ' ' . $this->formatSizeUnits((int) ($x['bytes'] ?? 0)), $extras)) . ')'
                : '';

            return back()->with('success', "Backup '{$archive['filename']}' ({$this->formatSizeUnits($archive['bytes'])}) created{$extraNote}. SHA-256: " . substr($archive['checksum'], 0, 12) . '...');
        } catch (\Throwable $exception) {
            report($exception);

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

        $basename = basename($filePath);
        $creation = SecurityAuditLog::query()
            ->where('event_type', 'backup_created')
            ->where('details->filename', $basename)
            ->latest('id')
            ->first(['details']);
        $expectedChecksum = $creation?->details['sha256'] ?? $creation?->details['checksum'] ?? null;
        $result = $this->restoreService->testRestore($filePath, $expectedChecksum);

        if ($result['passed']) {
            $checksumStatus = $expectedChecksum !== null ? 'Stored SHA-256 matched.' : 'No stored checksum available.';

            return back()->with('success', "{$result['message']} {$checksumStatus}");
        } else {
            return back()->with('error', "Integrity check failed for {$result['filename']}: " . implode(', ', $result['errors'] ?? [$result['message']]));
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
            'filenames.*' => ['required', 'string', 'max:255', 'regex:'.self::ARCHIVE_PATTERN],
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
        if ($decoded !== $filename || !preg_match(self::ARCHIVE_PATTERN, $filename)) {
            return null;
        }

        $backupDir = realpath(storage_path('app/backups'));
        if (!$backupDir) {
            return null;
        }

        $path = $backupDir . DIRECTORY_SEPARATOR . $filename;
        if (is_link($path)) {
            return null;
        }
        $candidate = realpath($path);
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
