@extends('owner.layouts.app')
@section('page-title', 'Terminal & Storage Logs')
@section('content')
<div class="space-y-3">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center gap-2"><span class="w-7 h-7 rounded-md bg-slate-100 text-slate-700 border border-slate-200 inline-flex items-center justify-center"><i class="fas fa-terminal text-[11px]"></i></span><h1 class="text-sm font-semibold text-slate-800">Terminal & Storage Logs</h1></div>
    <div class="owner-kpi-grid"><x-owner.kpi-card title="Command Mode" value="Whitelist Only" icon="fa-shield-halved" theme="blue" /><x-owner.kpi-card title="Log Files" :value="number_format(count($logs))" icon="fa-file-lines" theme="cyan" /><x-owner.kpi-card title="Output Limit" value="250 Lines" icon="fa-list" theme="purple" /><x-owner.kpi-card title="Clear Access" value="Owner Only" icon="fa-trash" theme="rose" /><x-owner.kpi-card title="Audit Trail" value="Enabled" icon="fa-fingerprint" theme="emerald" /><x-owner.kpi-card title="Environment" value="Production" icon="fa-server" theme="slate" /></div>
    <div class="space-y-3">
        <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs p-3">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-3"><div><h2 class="text-xs font-semibold text-slate-800">Approved Diagnostic Commands</h2><span class="text-[10px] text-slate-500">Whitelist-only Laravel production diagnostics</span></div><i class="fas fa-terminal text-slate-500 text-xs"></i></div>
            <div class="bg-slate-950 rounded-lg border border-slate-800 p-3 space-y-2">
                @foreach($diagnosticCommands as $key => $command)
                    <form method="POST" action="{{ route('owner.terminal-logs.command') }}" class="flex items-center justify-between gap-2 bg-slate-900 border border-slate-700 rounded-md px-2.5 py-2">@csrf<input type="hidden" name="command" value="{{ $key }}"><code class="text-[10px] text-cyan-300 font-mono">$ php artisan {{ $command }}</code><button class="h-[30px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[10px] font-semibold">Run</button></form>
                @endforeach
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs p-3"><div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 mb-3"><h2 class="text-xs font-semibold text-slate-800">Storage Logs</h2><form method="POST" action="{{ route('owner.terminal-logs.clear') }}" onsubmit="return confirm('Clear this log file permanently?')">@csrf<input type="hidden" name="log" value="{{ $selectedLog }}"><button class="h-[30px] px-2.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">Clear Log</button></form></div><form method="GET" class="mb-2"><select name="log" onchange="this.form.submit()" class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs">@foreach($logs as $log)<option value="{{ $log }}" @selected($log === $selectedLog)>{{ $log }}</option>@endforeach</select></form><pre class="bg-slate-950 text-cyan-200 rounded-lg p-3 text-[10px] leading-relaxed overflow-auto max-h-[420px] whitespace-pre-wrap">{{ $logContents ?: 'No log entries found.' }}</pre></div>
    </div>
    @if($commandOutput)<div class="bg-slate-950 text-cyan-200 rounded-lg border border-slate-800 p-3"><h2 class="text-xs font-semibold text-white mb-2">Command Output</h2><pre class="text-[10px] leading-relaxed overflow-auto max-h-[360px] whitespace-pre-wrap">{{ $commandOutput }}</pre></div>@endif
</div>
@endsection
