<section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden" x-data="{ cmd: '' }">
    <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
        <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 border border-slate-200 inline-flex items-center justify-center flex-shrink-0">
            <i class="fas fa-terminal text-[10px]"></i>
        </span>
        <h2 class="text-xs font-semibold text-slate-800">Allowlisted Artisan Terminal</h2>
    </div>
    <div class="p-3 space-y-2.5">
        {{-- Clickable Allowed Command Chips --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[10px] font-semibold uppercase text-slate-400 mr-1">Allowed:</span>
            @foreach($diagnosticCommands as $allowedCmd)
                <button
                    type="button"
                    @click="cmd = '{{ $allowedCmd }}'; $nextTick(() => $refs.cmdInput?.focus())"
                    class="px-2 py-0.5 rounded-[4px] border border-slate-200 bg-slate-50 hover:bg-cyan-50 hover:border-cyan-300 hover:text-cyan-700 text-[10px] font-mono text-slate-600 transition-colors"
                >{{ $allowedCmd }}</button>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-md border border-slate-700 bg-slate-950 shadow-inner">
            <div class="flex items-center gap-1.5 border-b border-slate-800 bg-slate-900 px-3 py-1.5">
                <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                <span class="ml-2 text-[10px] text-slate-400">Artisan Runner | Allowlisted commands only</span>
            </div>
            <form method="POST" action="{{ route('owner.terminal-logs.command') }}" novalidate class="p-3">
                @csrf
                <div class="flex items-center gap-2 border-b border-slate-800 bg-slate-900 px-2 h-[36px] rounded-t-sm">
                    <span class="text-cyan-400 font-mono text-xs flex-shrink-0">$ php artisan</span>
                    <input
                        x-ref="cmdInput"
                        x-model="cmd"
                        name="command"
                        type="text"
                        required
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="migrate:status"
                        aria-label="Artisan command name"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[11px] text-emerald-300 font-mono placeholder:text-slate-600 focus:outline-none focus:ring-0"
                    >
                    <button type="submit" class="h-[26px] px-3 rounded-md bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-semibold inline-flex items-center gap-1.5 flex-shrink-0">
                        <i class="fas fa-play text-[9px]"></i><span>Run</span>
                    </button>
                </div>
                <div class="mt-2 text-[10px] text-slate-400">
                    <i class="fas fa-lock text-emerald-400 mr-1"></i>Strict config allowlist enforced · 30s timeout · All executions are logged in Security Audit Logs.
                </div>
                @if(session('terminal_error'))
                    <div class="mt-2 rounded-md border border-rose-900/70 bg-rose-950/60 px-2.5 py-2 text-[10px] text-rose-200">
                        <i class="fas fa-circle-exclamation mr-1"></i>{{ session('terminal_error') }}
                    </div>
                @endif
            </form>
            <div class="border-t border-slate-800 bg-slate-950 px-3 py-2.5 text-[10px] font-mono leading-relaxed text-cyan-200">
                @if($lastCommand)
                    <div class="mb-1 text-blue-300">Last Command: {{ $lastCommand }}</div>
                    <pre class="max-h-[260px] overflow-auto whitespace-pre-wrap">{{ $commandOutput ?: 'Command completed without output.' }}</pre>
                @else
                    <span class="text-slate-500">Last Command: No command has been executed in this session.</span>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
    <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-6 h-6 rounded-md bg-violet-50 text-violet-700 border border-violet-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-file-lines text-[10px]"></i>
            </span>
            <h2 class="text-xs font-semibold text-slate-800">Storage Logs</h2>
            @if($logMeta)
                <span class="text-[10px] font-mono text-slate-500 hidden sm:inline">
                    ({{ $logMeta['size_formatted'] }} · Updated {{ $logMeta['modified_formatted'] }})
                </span>
            @endif
        </div>
        @if($selectedLog)
            <div class="flex items-center gap-1.5">
                <a href="{{ route('owner.cache-management.index', ['log' => $selectedLog]) }}" class="h-[30px] px-2.5 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[10px] font-semibold inline-flex items-center gap-1">
                    <i class="fas fa-rotate text-[9px]"></i><span>Refresh</span>
                </a>
                <a href="{{ route('owner.terminal-logs.download', ['log' => $selectedLog]) }}" class="h-[30px] px-2.5 rounded-md border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10px] font-semibold inline-flex items-center gap-1">
                    <i class="fas fa-download text-[9px]"></i><span>Download</span>
                </a>
                <form method="POST" action="{{ route('owner.terminal-logs.clear') }}" onsubmit="return confirmClearLog(event, this)">
                    @csrf
                    <input type="hidden" name="log" value="{{ $selectedLog }}">
                    <button type="submit" class="h-[30px] px-2.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-semibold inline-flex items-center gap-1">
                        <i class="fas fa-trash-can text-[9px]"></i><span>Clear Log</span>
                    </button>
                </form>
            </div>
        @endif
    </div>
    <div class="p-3">
        @if($logs)
            <form method="GET" action="{{ route('owner.cache-management.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="terminal-log" class="sr-only">Log file</label>
                <select id="terminal-log" name="log" onchange="this.form.submit()" class="flex-1 min-w-[200px] h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-700">
                    @foreach($logs as $log)
                        <option value="{{ $log }}" @selected($log === $selectedLog)>{{ $log }}</option>
                    @endforeach
                </select>
                @if($logMeta)
                    <span class="text-[10px] font-mono text-slate-500 sm:hidden">
                        {{ $logMeta['size_formatted'] }} · {{ $logMeta['modified_formatted'] }}
                    </span>
                @endif
            </form>
            <pre class="mt-2 h-[260px] overflow-auto rounded-md border border-slate-800 bg-slate-950 p-3 text-[10px] font-mono leading-relaxed text-cyan-200 whitespace-pre-wrap">{{ $logContents ?: 'No log entries found.' }}</pre>
        @else
            <div class="py-8 text-center text-xs text-slate-500">No storage log files found.</div>
        @endif
    </div>
</section>

@push('scripts')
<script>
    function confirmClearLog(event, form) {
        event.preventDefault();
        if (typeof Swal === 'undefined') {
            if (window.confirm('Clear the selected log file? This cannot be undone.')) form.submit();
            return false;
        }

        Swal.fire({
            title: 'Clear selected log?',
            text: 'The selected log file will be emptied. This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Clear log',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#e11d48',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });

        return false;
    }
</script>
@endpush
