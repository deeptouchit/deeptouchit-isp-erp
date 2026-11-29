@extends('owner.layouts.app')

@section('page-title', 'Cache Management')

@section('content')
<div class="space-y-3">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center flex-shrink-0"><i class="fas fa-broom text-[11px]"></i></span>
            <h1 class="text-sm font-semibold text-slate-800 truncate">Cache Management</h1>
        </div>
        <span class="text-[10px] text-slate-500 whitespace-nowrap">Owner-only system tools</span>
    </div>

    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Config Cache" value="Managed" icon="fa-gear" theme="blue" />
        <x-owner.kpi-card title="Route Cache" value="Managed" icon="fa-route" theme="cyan" />
        <x-owner.kpi-card title="View Cache" value="Managed" icon="fa-file-code" theme="purple" />
        <x-owner.kpi-card title="Event Cache" value="Managed" icon="fa-bolt" theme="amber" />
        <x-owner.kpi-card title="Application Cache" value="Managed" icon="fa-database" theme="emerald" />
        <x-owner.kpi-card title="Access" value="Owner Only" icon="fa-user-shield" theme="slate" />
    </div>

    <section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
        <div class="px-3 py-2.5 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0"><span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-100 inline-flex items-center justify-center"><i class="fas fa-layer-group text-[11px]"></i></span><h2 class="text-xs font-semibold text-slate-800 truncate">Application Cache</h2></div>
            <form method="POST" action="{{ route('owner.cache-management.clear') }}">@csrf<input type="hidden" name="action" value="all"><button type="submit" class="h-[32px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[10px] font-semibold inline-flex items-center gap-1.5"><i class="fas fa-broom text-[9px]"></i>Clear all</button></form>
        </div>
        <div class="overflow-x-auto">
            <table class="saas-table">
                <thead><tr><th class="text-left">Command</th><th class="text-left">Description</th><th class="no-sort text-center">Action</th></tr></thead>
                <tbody>
                    @foreach(config('system_tools.maintenance_commands', []) as $command => $description)
                        <tr><td class="font-mono text-rose-500">{{ $command }}</td><td class="text-left">{{ $description }}</td><td class="text-center"><form method="POST" action="{{ route('owner.cache-management.clear') }}">@csrf<input type="hidden" name="action" value="{{ $command }}"><button type="submit" class="h-[30px] min-w-[110px] px-3 rounded-md bg-amber-400 hover:bg-amber-500 text-slate-900 text-[10px] font-semibold inline-flex items-center justify-center gap-1.5"><i class="fas fa-play text-[9px]"></i>Run</button></form></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @include('owner.system-tools.partials.terminal-console')
</div>
@endsection
