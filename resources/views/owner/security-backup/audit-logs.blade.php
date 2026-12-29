@extends('owner.layouts.app')

@section('page-title', 'Security Audit Logs')

@section('content')
<div class="space-y-3">
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Audit Events" :value="number_format($totalLogsCount)" icon="fa-list-check" theme="blue" />
        <x-owner.kpi-card title="Warnings" :value="number_format($warningCount)" icon="fa-triangle-exclamation" theme="amber" />
        <x-owner.kpi-card title="Critical Threats" :value="number_format($criticalCount)" icon="fa-radiation" theme="rose" />
        <x-owner.kpi-card title="Blocked Requests" :value="number_format($blockedCount)" icon="fa-ban" theme="purple" />
        <x-owner.kpi-card title="Log Integrity" value="Tracked" icon="fa-fingerprint" theme="cyan" />
        <x-owner.kpi-card title="Access Scope" value="Owner Only" icon="fa-user-shield" theme="slate" />
    </div>
    <x-owner.filter-toolbar action="{{ route('owner.security.audit-logs') }}" reset-url="{{ route('owner.security.audit-logs') }}" form-id="owner-security-audit-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i><input type="search" name="search" value="{{ request('search') }}" placeholder="Search event, description or IP..." class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-sm text-xs"></div>
            <select name="per_page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">@foreach([15,20,30,50,100,250,500] as $size)<option value="{{ $size }}" @selected(request('per_page', 15) == $size)>{{ $size }} / page</option>@endforeach</select>
            <select name="severity" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Severity</option>@foreach(['info','warning','critical','alert'] as $level)<option value="{{ $level }}" @selected(request('severity') === $level)>{{ ucfirst($level) }}</option>@endforeach</select>
            <select name="status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Status</option>@foreach(['logged','resolved','alerted','blocked'] as $state)<option value="{{ $state }}" @selected(request('status') === $state)>{{ ucfirst($state) }}</option>@endforeach</select>
        </x-slot:primary>
    </x-owner.filter-toolbar>
    <x-owner.table-shell :has-rows="$auditLogs->isNotEmpty()" empty-title="No security audit logs found" empty-message="No security events match the current filters." empty-icon="fa-shield-halved">
        <x-slot:head><tr><th class="text-center">Severity</th><th class="text-center">Event</th><th class="text-center">Actor</th><th class="text-center">IP Address</th><th class="text-center no-sort">Status</th><th class="text-center">Timestamp</th></tr></x-slot:head>
        <x-slot:body>
            @foreach($auditLogs as $log)
                <tr>
                    <td class="text-center">{{ strtoupper($log->severity ?: 'info') }}</td>
                    <td class="text-left font-semibold" title="{{ $log->description }}">{{ $log->event_type }}</td>
                    <td class="text-left">{{ $log->tenant?->name ?: ($log->user?->name ?: 'System') }}</td>
                    <td class="text-center font-mono">{{ $log->ip_address ?: '—' }}</td>
                    <td class="text-center"><span class="px-2 py-0.5 rounded-md text-[10px] border {{ in_array($log->status, ['blocked', 'alerted', 'failed'], true) ? 'bg-rose-50 text-rose-700 border-rose-200' : ($log->status === 'resolved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-50 text-slate-700 border-slate-200') }}">{{ ucfirst($log->status ?: 'logged') }}</span></td>
                    <td class="text-center">{{ $log->created_at?->format('d M, Y h:i A') ?: '—' }}</td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>@if($auditLogs->hasPages()){{ $auditLogs->links() }}@endif</x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection
