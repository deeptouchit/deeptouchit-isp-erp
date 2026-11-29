<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Services\Audit\TenantAuditService;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

class OwnerSystemToolsController extends Controller
{
    private const OUTPUT_BYTES = 65536;

    public function cacheIndex(Request $request)
    {
        return view('owner.system-tools.cache', $this->terminalViewData($request));
    }

    public function clearCache(Request $request)
    {
        $maintenance = config('system_tools.maintenance_commands', []);
        $validated = $request->validate(['action' => ['required', 'string', 'max:80']]);
        abort_unless($validated['action'] === 'all' || array_key_exists($validated['action'], $maintenance), 404);
        return $this->execute($validated['action'] === 'all' ? 'optimize:clear' : $validated['action']);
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
                ->with('terminal_error', "Command '{$commandName}' is not available or approved.");
        }
        return $this->execute($commandName);
    }

    private function execute(string $command): \Illuminate\Http\RedirectResponse
    {
        $process = new Process([config('system_tools.php_cli_binary'), base_path('artisan'), $command, '--no-interaction', '--no-ansi'], base_path(), timeout: 20);
        $output = '';
        $error = null;
        try {
            $process->run(function (string $type, string $chunk) use ($process, &$output): void {
                $output = substr($output.$chunk, -self::OUTPUT_BYTES);
                $process->clearOutput();
                $process->clearErrorOutput();
            });
            if (!$process->isSuccessful()) {
                $error = __('Command failed (exit code :code).', ['code' => $process->getExitCode()]);
            }
        } catch (ProcessTimedOutException) {
            $error = __('Command exceeded the 20-second limit.');
        } catch (\RuntimeException $exception) {
            report($exception);
            $error = __('The PHP CLI command could not be started.');
        }

        return redirect()->route('owner.cache-management.index')
            ->with('command_output', mb_scrub($output, 'UTF-8'))
            ->with('last_command', 'php artisan '.$command)
            ->with($error ? 'terminal_error' : 'success', $error ?: __('Command completed.'));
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
            ->with('success', __('Selected storage log cleared.'));
    }

    private function availableLogs(): array
    {
        $directory = storage_path('logs');
        if (!File::isDirectory($directory)) return [];
        return collect(File::files($directory))->map(fn ($file) => $file->getFilename())
            ->filter(fn (string $name) => $this->approvedLogPath($name) !== null)->sort()->values()->all();
    }

    private function approvedLogPath(string $name): ?string
    {
        if (!preg_match('/\A[a-zA-Z0-9._-]+\.log\z/', $name)) {
            return null;
        }
        $directory = realpath(storage_path('logs'));
        if ($directory === false) {
            return null;
        }
        $path = $directory.DIRECTORY_SEPARATOR.$name;

        return !is_link($path) && is_file($path) && realpath($path) === $path ? $path : null;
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
        if (! in_array($selectedLog, $logs, true)) $selectedLog = $logs[0] ?? null;
        $path = $selectedLog ? $this->approvedLogPath($selectedLog) : null;

        return [
            'logs' => $logs,
            'selectedLog' => $selectedLog,
            'logContents' => $path ? $this->readTail($path) : '',
            'logMeta' => $path && File::exists($path) ? ['size' => File::size($path), 'modified_at' => File::lastModified($path)] : null,
            'diagnosticCommands' => $this->diagnosticCommands(),
            'commandOutput' => session('command_output'),
            'lastCommand' => session('last_command'),
        ];
    }

    private function diagnosticCommands(): array
    {
        return [...config('system_tools.diagnostic_commands', []), ...array_keys(config('system_tools.maintenance_commands', []))];
    }
}
