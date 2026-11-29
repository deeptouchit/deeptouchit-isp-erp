<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class OwnerSystemToolsController extends Controller
{
    private const CACHE_ACTIONS = [
        'config' => 'config:clear',
        'route' => 'route:clear',
        'view' => 'view:clear',
        'event' => 'event:clear',
        'application' => 'cache:clear',
    ];

    public function cacheIndex()
    {
        return view('owner.system-tools.cache');
    }

    public function clearCache(Request $request)
    {
        $validated = $request->validate(['action' => ['required', 'in:config,route,view,event,application,all']]);
        $actions = $validated['action'] === 'all' ? self::CACHE_ACTIONS : [$validated['action'] => self::CACHE_ACTIONS[$validated['action']]];
        $output = [];
        foreach ($actions as $label => $command) {
            Artisan::call($command);
            $output[] = $label;
        }

        return back()->with('success', 'Cache cleared: '.implode(', ', $output).'.');
    }

    public function terminalIndex(Request $request)
    {
        $logs = $this->availableLogs();
        $selectedLog = $request->query('log', $logs[0] ?? null);
        if ($selectedLog && ! in_array($selectedLog, $logs, true)) {
            $selectedLog = $logs[0] ?? null;
        }

        $path = $selectedLog ? storage_path('logs/'.$selectedLog) : null;
        $contents = $path && File::exists($path)
            ? implode("\n", array_slice(file($path, FILE_IGNORE_NEW_LINES), -250))
            : '';
        $logMeta = $path && File::exists($path) ? [
            'size' => File::size($path),
            'modified_at' => File::lastModified($path),
        ] : null;

        return view('owner.system-tools.terminal', [
            'logs' => $logs,
            'selectedLog' => $selectedLog,
            'logContents' => $contents,
            'logMeta' => $logMeta,
            'diagnosticCommands' => $this->diagnosticCommands(),
            'commandOutput' => session('command_output'),
            'lastCommand' => session('last_command'),
        ]);
    }

    public function runDiagnostic(Request $request)
    {
        $validated = $request->validate(['command' => ['required', 'string', 'max:120', 'regex:/\Aphp artisan\s+[a-z0-9:_-]+\z/i']]);
        $command = preg_replace('/\s+/', ' ', trim($validated['command']));
        preg_match('/\Aphp artisan\s+([a-z0-9:_-]+)\z/i', $command, $matches);
        $commandName = strtolower($matches[1] ?? '');
        $commands = $this->diagnosticCommands();
        abort_unless(array_key_exists($commandName, $commands), 422, 'This Artisan command is not approved for the owner terminal.');
        Artisan::call($commandName);
        return back()
            ->with('command_output', Artisan::output())
            ->with('last_command', $command)
            ->with('success', 'Diagnostic command completed.');
    }

    public function clearLog(Request $request)
    {
        $validated = $request->validate(['log' => ['required', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9._-]+\.log\z/']]);
        $path = storage_path('logs/'.$validated['log']);
        abort_unless(File::exists($path) && File::isFile($path), 404);
        File::put($path, '');
        return back()->with('success', 'Selected storage log cleared successfully.');
    }

    private function availableLogs(): array
    {
        $directory = storage_path('logs');
        if (!File::isDirectory($directory)) return [];
        return collect(File::files($directory))->filter(fn ($file) => str_ends_with($file->getFilename(), '.log'))->map(fn ($file) => $file->getFilename())->sort()->values()->all();
    }

    private function diagnosticCommands(): array
    {
        $blocked = config('system_tools.blocked_commands', []);

        return collect(Artisan::all())
            ->keys()
            ->filter(fn (string $command) => ! in_array($command, $blocked, true))
            ->filter(fn (string $command) => ! str_contains($command, ':') || ! in_array(strtok($command, ':'), ['migrate', 'db', 'queue', 'schedule'], true))
            ->sort()
            ->mapWithKeys(fn (string $command) => [$command => $command])
            ->all();
    }
}
