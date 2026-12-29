<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Audit\TenantAuditService;
use App\Services\Security\SecurityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class OwnerSystemToolsController extends Controller
{
    private const OUTPUT_BYTES = 65536;

    public function __construct(
        protected SecurityLogService $securityLogService
    ) {}

    public function cacheIndex(Request $request)
    {
        return view('owner.system-tools.cache', $this->terminalViewData($request));
    }

    public function clearCache(Request $request)
    {
        $maintenance = config('system_tools.maintenance_commands', []);
        $optimize = config('system_tools.optimize_commands', []);
        $validated = $request->validate(['action' => ['required', 'string', 'max:80']]);
        $action = $validated['action'];

        if ($action === 'all') {
            return $this->execute('optimize:clear');
        }
        if ($action === 'optimize_all') {
            return $this->execute('optimize');
        }

        abort_unless(array_key_exists($action, $maintenance) || array_key_exists($action, $optimize), 404);

        return $this->execute($action);
    }

    public function terminalIndex(Request $request)
    {
        return redirect()->route('owner.cache-management.index', $request->query());
    }

    public function runDiagnostic(Request $request)
    {
        $validated = $request->validate(['command' => ['required', 'string', 'max:80', 'regex:/\A[a-z0-9:_-]+\z/i']]);
        $commandName = strtolower(trim($validated['command']));
        $commands = $this->diagnosticCommands();
        if (! in_array($commandName, $commands, true)) {
            return back()
                ->withInput()
                ->with('terminal_error', "Command '{$commandName}' is not in the approved allowlist.");
        }

        return $this->execute($commandName);
    }

    private function execute(string $command): \Illuminate\Http\RedirectResponse
    {
        $startedAt = microtime(true);
        $process = new Process([config('system_tools.php_cli_binary'), base_path('artisan'), $command, '--no-interaction', '--no-ansi'], base_path(), timeout: 30);
        $output = '';
        $error = null;
        $exitCode = null;

        try {
            $process->run(function (string $type, string $chunk) use ($process, &$output): void {
                $output = substr($output . $chunk, -self::OUTPUT_BYTES);
                $process->clearOutput();
                $process->clearErrorOutput();
            });
            $exitCode = $process->getExitCode();
            if (! $process->isSuccessful()) {
                $error = __('Command failed (exit code :code).', ['code' => $exitCode]);
            }
        } catch (ProcessTimedOutException) {
            $error = __('Command exceeded the 30-second limit.');
        } catch (\RuntimeException $exception) {
            report($exception);
            $error = __('The PHP CLI command could not be started.');
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        $this->securityLogService->log(
            eventType: 'system_command_executed',
            description: "Executed allowlisted Artisan command: php artisan {$command} (" . ($error ? 'failed' : 'success') . ").",
            severity: $error ? 'warning' : 'info',
            details: [
                'command' => $command,
                'exit_code' => $exitCode,
                'duration_ms' => $durationMs,
                'error' => $error,
            ],
            status: $error ? 'alerted' : 'resolved'
        );

        return redirect()->route('owner.cache-management.index')
            ->with('command_output', mb_scrub($output, 'UTF-8'))
            ->with('last_command', 'php artisan ' . $command)
            ->with($error ? 'terminal_error' : 'success', $error ?: "Command 'php artisan {$command}' completed in {$durationMs}ms.");
    }

    public function clearLog(Request $request)
    {
        $validated = $request->validate(['log' => ['required', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9._-]+\.log\z/']]);
        $path = $this->approvedLogPath($validated['log']);
        abort_unless($path !== null, 404);
        app(TenantAuditService::class)->log(null, 'storage_log_clear_requested', 'Requested storage log clear.', ['file' => $validated['log']]);
        if (File::put($path, '', true) === false) {
            return back()->with('error', __('The selected log could not be cleared.'));
        }
        app(TenantAuditService::class)->log(null, 'storage_log_cleared', 'Cleared storage log.', ['file' => $validated['log']]);

        return redirect()->route('owner.cache-management.index', ['log' => $validated['log']])
            ->with('success', "Log file '{$validated['log']}' cleared successfully.");
    }

    public function downloadLog(Request $request)
    {
        $validated = $request->validate(['log' => ['required', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9._-]+\.log\z/']]);
        $path = $this->approvedLogPath($validated['log']);
        abort_unless($path !== null, 404);

        return response()->download($path, basename($path), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function availableLogs(): array
    {
        $directory = storage_path('logs');
        if (! File::isDirectory($directory)) {
            return [];
        }

        return collect(File::files($directory))->map(fn ($file) => $file->getFilename())
            ->filter(fn (string $name) => $this->approvedLogPath($name) !== null)->sort()->values()->all();
    }

    private function approvedLogPath(string $name): ?string
    {
        if (! preg_match('/\A[a-zA-Z0-9._-]+\.log\z/', $name)) {
            return null;
        }
        $directory = realpath(storage_path('logs'));
        if ($directory === false) {
            return null;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $name;

        return ! is_link($path) && is_file($path) && realpath($path) === $path ? $path : null;
    }

    private function readTail(string $path): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }
        try {
            $size = fstat($handle)['size'] ?? 0;
            fseek($handle, max(0, $size - self::OUTPUT_BYTES));
            $chunk = stream_get_contents($handle, self::OUTPUT_BYTES) ?: '';

            return mb_scrub(implode("\n", array_slice(explode("\n", rtrim($chunk, "\r\n")), -250)), 'UTF-8');
        } finally {
            fclose($handle);
        }
    }

    private function terminalViewData(Request $request): array
    {
        $logs = $this->availableLogs();
        $selectedLog = $request->query('log', $logs[0] ?? null);
        if (! in_array($selectedLog, $logs, true)) {
            $selectedLog = $logs[0] ?? null;
        }
        $path = $selectedLog ? $this->approvedLogPath($selectedLog) : null;

        // Live cache & storage KPI metrics
        $viewsDir = storage_path('framework/views');
        $viewsCount = 0;
        $viewsBytes = 0;
        if (File::isDirectory($viewsDir)) {
            foreach (File::files($viewsDir) as $file) {
                if (str_ends_with($file->getFilename(), '.php')) {
                    $viewsCount++;
                    $viewsBytes += $file->getSize();
                }
            }
        }

        $logsTotalBytes = 0;
        foreach ($logs as $logName) {
            $lp = $this->approvedLogPath($logName);
            if ($lp !== null) {
                $logsTotalBytes += File::size($lp);
            }
        }

        $cacheDriver = (string) config('cache.default', 'file');
        $cacheKeysCount = null;
        if ($cacheDriver === 'database') {
            try {
                $cacheKeysCount = DB::table((string) config('cache.stores.database.table', 'cache'))->count();
            } catch (\Throwable) {
                $cacheKeysCount = null;
            }
        }

        return [
            'logs' => $logs,
            'selectedLog' => $selectedLog,
            'logContents' => $path ? $this->readTail($path) : '',
            'logMeta' => $path && File::exists($path) ? [
                'size' => File::size($path),
                'size_formatted' => $this->formatBytes(File::size($path)),
                'modified_at' => File::lastModified($path),
                'modified_formatted' => date('d M Y, h:i A', File::lastModified($path)),
            ] : null,
            'diagnosticCommands' => $this->diagnosticCommands(),
            'optimizeCommands' => config('system_tools.optimize_commands', []),
            'maintenanceCommands' => config('system_tools.maintenance_commands', []),
            'commandOutput' => session('command_output'),
            'lastCommand' => session('last_command'),
            'configCached' => app()->configurationIsCached(),
            'routesCached' => app()->routesAreCached(),
            'eventsCached' => app()->eventsAreCached(),
            'viewsSummary' => "{$viewsCount} files · " . $this->formatBytes($viewsBytes),
            'appCacheSummary' => strtoupper($cacheDriver === 'database' ? 'DB' : $cacheDriver) . ($cacheKeysCount !== null ? " · {$cacheKeysCount} keys" : ''),
            'logsSummary' => $this->formatBytes($logsTotalBytes) . ' · ' . count($logs) . ' files',
        ];
    }

    private function diagnosticCommands(): array
    {
        return [
            ...config('system_tools.diagnostic_commands', []),
            ...array_keys(config('system_tools.optimize_commands', [])),
            ...array_keys(config('system_tools.maintenance_commands', [])),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
