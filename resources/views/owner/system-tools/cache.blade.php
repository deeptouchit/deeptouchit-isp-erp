@extends('owner.layouts.app')
@section('page-title', 'Cache Management')
@section('content')
<div class="space-y-3">
    <div class="owner-global-header bg-white border border-slate-200/90 rounded-lg shadow-2xs px-3 py-2 flex items-center gap-2"><span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center"><i class="fas fa-broom text-[11px]"></i></span><h1 class="text-sm font-semibold text-slate-800">Cache Management</h1></div>
    <div class="owner-kpi-grid"><x-owner.kpi-card title="Config Cache" value="Managed" icon="fa-gear" theme="blue" /><x-owner.kpi-card title="Route Cache" value="Managed" icon="fa-route" theme="cyan" /><x-owner.kpi-card title="View Cache" value="Managed" icon="fa-file-code" theme="purple" /><x-owner.kpi-card title="Event Cache" value="Managed" icon="fa-bolt" theme="amber" /><x-owner.kpi-card title="Application Cache" value="Managed" icon="fa-database" theme="emerald" /><x-owner.kpi-card title="Access" value="Owner Only" icon="fa-user-shield" theme="slate" /></div>
    <div class="bg-white rounded-lg border border-slate-200/90 shadow-2xs p-3"><div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-3"><h2 class="text-xs font-semibold text-slate-800">Clear Application Cache</h2><span class="text-[10px] text-slate-500">Production-safe actions only</span></div><div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
        @foreach(['config' => ['Configuration Cache','fa-gear'], 'route' => ['Route Cache','fa-route'], 'view' => ['Compiled View Cache','fa-file-code'], 'event' => ['Event Cache','fa-bolt'], 'application' => ['Application Cache','fa-database']] as $action => [$label, $icon])
            <form method="POST" action="{{ route('owner.cache-management.clear') }}" class="border border-slate-200 rounded-lg p-3 flex items-center justify-between gap-2">@csrf<input type="hidden" name="action" value="{{ $action }}"><div class="flex items-center gap-2"><i class="fas {{ $icon }} text-cyan-600 text-xs"></i><span class="text-xs font-medium text-slate-700">{{ $label }}</span></div><button class="h-[30px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold">Clear</button></form>
        @endforeach
    </div><form method="POST" action="{{ route('owner.cache-management.clear') }}" class="mt-3 flex justify-end">@csrf<input type="hidden" name="action" value="all"><button class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold"><i class="fas fa-broom mr-1"></i> Clear All Cache</button></form></div>
    @include('owner.system-tools.partials.terminal-console')
</div>
@endsection
