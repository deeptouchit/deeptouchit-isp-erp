@extends('owner.layouts.app')

@section('page-title', 'Terminal Logs')

@section('content')
<div class="space-y-3">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="w-7 h-7 rounded-md bg-slate-100 text-slate-700 border border-slate-200 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-terminal text-[11px]"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 truncate">Terminal Logs</h1>
        </div>
        <a href="{{ route('owner.terminal-logs.index', ['log' => $selectedLog]) }}" class="h-[32px] px-2.5 inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-[10px] font-semibold flex-shrink-0">
            <i class="fas fa-rotate-right text-[10px]"></i><span>Refresh</span>
        </a>
    </div>

    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Command Access" value="Whitelist" icon="fa-shield-halved" theme="blue" />
        <x-owner.kpi-card title="Approved Commands" :value="number_format(count($diagnosticCommands))" icon="fa-terminal" theme="cyan" />
        <x-owner.kpi-card title="Storage Logs" :value="number_format(count($logs))" icon="fa-file-lines" theme="purple" />
        <x-owner.kpi-card title="Output Limit" value="250 Lines" icon="fa-list" theme="slate" />
        <x-owner.kpi-card title="Audit Access" value="Owner Only" icon="fa-fingerprint" theme="emerald" />
        <x-owner.kpi-card title="Environment" value="Production" icon="fa-server" theme="rose" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-3 items-start">
        <section class="xl:col-span-3 bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-100 inline-flex items-center justify-center flex-shrink-0"><i class="fas fa-terminal text-[11px]"></i></span>
                    <h2 class="text-xs font-semibold text-slate-800 truncate">Approved Diagnostic Commands</h2>
                </div>
                <span class="text-[10px] text-slate-500 whitespace-nowrap">Laravel Artisan</span>
            </div>
            <div class="p-3">
                <div class="overflow-hidden rounded-md border border-slate-700 bg-slate-950 shadow-inner">
                    <div class="flex items-center gap-1.5 border-b border-slate-800 bg-slate-900 px-3 py-2">
                        <span class="h-2 w-2 rounded-full bg-rose-400"></span><span class="h-2 w-2 rounded-full bg-amber-400"></span><span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span class="ml-2 text-[10px] text-slate-400">owner@{{ app()->environment() }} · allowlisted shell</span>
                    </div>
                    @if($diagnosticCommands)
                        <form method="POST" action="{{ route('owner.terminal-logs.command') }}" class="p-3" x-data="{ command: @js(array_key_first($diagnosticCommands)), commands: @js($diagnosticCommands) }">
                            @csrf
                            <label for="diagnostic-command" class="mb-1.5 block text-[10px] font-medium text-slate-400">Approved command</label>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <div class="flex min-w-0 flex-1 items-center gap-2 rounded-md border border-slate-700 bg-slate-900 px-2.5 h-[36px]">
                                    <span class="text-cyan-400 font-mono text-xs">$</span>
                                    <select id="diagnostic-command" name="command" x-model="command" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[11px] text-cyan-300 font-mono focus:outline-none focus:ring-0">
                                        @foreach($diagnosticCommands as $key => $command)
                                            <option value="{{ $key }}">php artisan {{ $command }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="h-[36px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-500 text-white text-[10px] font-semibold inline-flex items-center justify-center gap-1.5 sm:w-auto">
                                    <i class="fas fa-play text-[9px]"></i><span>Run command</span>
                                </button>
                            </div>
                            <div class="mt-2 flex items-center gap-1.5 text-[10px] text-slate-500"><i class="fas fa-lock text-emerald-400"></i><span>Commands are selected from the server-side allowlist.</span></div>
                        </form>
                    @else
                        <div class="p-8 text-center text-xs text-slate-500">No approved diagnostic commands are configured.</div>
                    @endif
                </div>
            </div>
        </section>

        <section class="xl:col-span-2 bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-violet-50 text-violet-700 border border-violet-100 inline-flex items-center justify-center flex-shrink-0"><i class="fas fa-file-lines text-[11px]"></i></span>
                    <h2 class="text-xs font-semibold text-slate-800 truncate">Storage Log Inspector</h2>
                </div>
                @if($selectedLog)
                    <form method="POST" action="{{ route('owner.terminal-logs.clear') }}" onsubmit="return confirm('Clear the selected log file? This cannot be undone.')">
                        @csrf
                        <input type="hidden" name="log" value="{{ $selectedLog }}">
                        <button type="submit" class="h-[30px] px-2.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-[10px] font-semibold inline-flex items-center gap-1">
                            <i class="fas fa-trash-can text-[9px]"></i><span>Clear</span>
                        </button>
                    </form>
                @endif
            </div>
            <div class="p-3 space-y-2">
                @if($logs)
                    <form method="GET" action="{{ route('owner.terminal-logs.index') }}">
                        <label for="terminal-log" class="sr-only">Select storage log</label>
                        <select id="terminal-log" name="log" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-none">
                            @foreach($logs as $log)
                                <option value="{{ $log }}" @selected($log === $selectedLog)>{{ $log }}</option>
                            @endforeach
                        </select>
                    </form>
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2"><span class="block text-slate-500">Selected file</span><strong class="block mt-0.5 truncate text-slate-800" title="{{ $selectedLog }}">{{ $selectedLog }}</strong></div>
                        <div class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2"><span class="block text-slate-500">File size</span><strong class="block mt-0.5 text-slate-800">{{ $logMeta ? number_format($logMeta['size'] / 1024, 1).' KB' : '—' }}</strong></div>
                    </div>
                    <pre class="h-[300px] overflow-auto rounded-md border border-slate-800 bg-slate-950 p-3 text-[10px] leading-relaxed text-cyan-200 whitespace-pre-wrap">{{ $logContents ?: 'No log entries found.' }}</pre>
                @else
                    <div class="py-10 text-center rounded-md border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-500"><i class="fas fa-file-circle-xmark mb-2 block text-lg text-slate-400"></i>No storage log files found.</div>
                @endif
            </div>
        </section>
    </div>

    @if($commandOutput !== null)
        <section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-3 py-2.5 border-b border-slate-100 flex items-center gap-2"><span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-100 inline-flex items-center justify-center"><i class="fas fa-square-terminal text-[11px]"></i></span><h2 class="text-xs font-semibold text-slate-800">Latest Command Output</h2></div>
            <pre class="m-3 max-h-[360px] overflow-auto rounded-md border border-slate-800 bg-slate-950 p-3 text-[10px] leading-relaxed text-cyan-200 whitespace-pre-wrap">{{ $commandOutput ?: 'Command completed without output.' }}</pre>
        </section>
    @endif
</div>
@endsection
