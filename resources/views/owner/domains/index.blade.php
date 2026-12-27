@extends('owner.layouts.app')

@section('page-title', __('Domains & SSL'))

@section('content')
<div class="space-y-3">
    {{-- Compact Header Card --}}
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-globe text-sm"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 truncate">{{ __('Domains & SSL') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2">
            <span class="inline-flex items-center justify-center gap-1.5 px-2.5 h-[34px] rounded-md bg-slate-50 border border-slate-200 text-xs font-mono text-slate-700 whitespace-nowrap">
                <i class="fas fa-server text-slate-400"></i>
                <span>A Record IP: <strong>{{ $serverIp }}</strong></span>
            </span>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <form method="GET" action="{{ route('owner.domains.index') }}" class="bg-white rounded-md border border-slate-200 p-2.5 flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search tenant, slug or domain...') }}"
               class="h-[34px] flex-1 min-w-[180px] rounded-md border border-slate-200 bg-slate-50 px-2.5 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
        <select name="domain_status" class="h-[34px] rounded-md border border-slate-200 bg-slate-50 px-2.5 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
            <option value="">{{ __('All DNS Status') }}</option>
            <option value="verified" @selected(request('domain_status') === 'verified')>{{ __('Verified') }}</option>
            <option value="pending" @selected(request('domain_status') === 'pending')>{{ __('Pending') }}</option>
        </select>
        <button type="submit" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold cursor-pointer">{{ __('Filter') }}</button>
        <a href="{{ route('owner.domains.index') }}" class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center">{{ __('Reset') }}</a>
    </form>

    {{-- Master Table Card --}}
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th class="text-center">{{ __('Tenant') }}</th>
                        <th class="text-center">{{ __('Domain') }}</th>
                        <th class="text-center no-sort">{{ __('DNS Status') }}</th>
                        <th class="text-center no-sort">{{ __('SSL Status') }}</th>
                        <th class="text-center no-sort">{{ __('Live TV Subdomain') }}</th>
                        <th class="text-center no-sort">{{ __('TV DNS (BDIX)') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                        @php
                            $displayDomain = $tenant->domain_mode === 'platform'
                                ? ($tenant->slug . '.' . $baseHost)
                                : ($tenant->custom_domain ?: $tenant->domain ?: ($tenant->slug . '.' . $baseHost));
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $tenant->id }}</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">{{ $tenant->company_name ?: $tenant->name }}</td>
                            <td class="text-center font-mono text-slate-800 whitespace-nowrap">{{ $displayDomain ?: '—' }}</td>
                            <td class="text-center whitespace-nowrap">
                                @if($tenant->domain_status === 'verified')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Verified</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-semibold">{{ ucfirst($tenant->domain_status ?: 'pending') }}</span>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                @if($tenant->ssl_active)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Active</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">Not Issued</span>
                                @endif
                            </td>
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">
                                @if($tenant->live_tv_allowed && $tenant->live_tv_host)
                                    {{ $tenant->live_tv_host }}
                                @elseif(!$tenant->live_tv_allowed)
                                    <span class="text-slate-400 text-[10px] font-sans">{{ __('Plan Locked') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                @if(!$tenant->live_tv_allowed)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-semibold">{{ __('Locked') }}</span>
                                @elseif($tenant->live_tv_dns_status === 'verified')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-semibold">{{ __('Verified (Direct)') }}</span>
                                @elseif($tenant->live_tv_dns_status === 'proxied')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-semibold">{{ __('Proxied!') }}</span>
                                @elseif($tenant->live_tv_dns_status === 'mismatch')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-semibold">{{ __('Mismatch') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ __('Pending') }}</span>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        onclick="openDomainActionDrawer(event, {{ $tenant->id }}, '{{ route('owner.domains.verify-dns', $tenant) }}', '{{ route('owner.domains.verify-live-tv-dns', $tenant) }}', '{{ route('owner.domains.issue-ssl', $tenant) }}', '{{ route('owner.tenants.edit', $tenant) }}', {{ $tenant->live_tv_allowed ? 'true' : 'false' }})"
                                        class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-600 inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Actions') }}">
                                    <i class="fas fa-ellipsis-v text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-slate-500">{{ __('No tenant domains found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tenants->hasPages())
            <div class="px-3 py-2 border-t border-slate-100">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Global Floating 3-Dot Action Drawer --}}
<div id="domain-action-drawer" class="hidden fixed z-50 w-44 rounded-md bg-white border border-slate-200 shadow-lg py-1 text-xs">
    <form id="drawer-verify-form" method="POST" action="">
        @csrf
        <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-check-circle text-cyan-600 w-3.5"></i>
            <span>{{ __('Verify DNS') }}</span>
        </button>
    </form>
    <form id="drawer-verify-tv-form" method="POST" action="">
        @csrf
        <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-tv text-indigo-600 w-3.5"></i>
            <span>{{ __('Verify TV DNS') }}</span>
        </button>
    </form>
    <form id="drawer-ssl-form" method="POST" action="">
        @csrf
        <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-lock text-emerald-600 w-3.5"></i>
            <span>{{ __('Issue / Renew SSL') }}</span>
        </button>
    </form>
    <a id="drawer-edit-link" href="#" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
        <i class="fas fa-edit text-slate-500 w-3.5"></i>
        <span>{{ __('Edit Tenant') }}</span>
    </a>
</div>
@endsection

@push('scripts')
<script>
function openDomainActionDrawer(event, tenantId, verifyUrl, verifyTvUrl, sslUrl, editUrl, tvAllowed) {
    event.stopPropagation();
    const drawer = document.getElementById('domain-action-drawer');
    document.getElementById('drawer-verify-form').action = verifyUrl;
    const tvForm = document.getElementById('drawer-verify-tv-form');
    tvForm.action = verifyTvUrl;
    tvForm.classList.toggle('hidden', !tvAllowed);
    document.getElementById('drawer-ssl-form').action = sslUrl;
    document.getElementById('drawer-edit-link').href = editUrl;

    const rect = event.currentTarget.getBoundingClientRect();
    drawer.classList.remove('hidden');
    drawer.style.top = `${rect.bottom + 4}px`;
    drawer.style.left = `${Math.max(8, rect.right - drawer.offsetWidth)}px`;
}

function closeDomainActionDrawer() {
    document.getElementById('domain-action-drawer')?.classList.add('hidden');
}

document.addEventListener('click', closeDomainActionDrawer);
window.addEventListener('scroll', closeDomainActionDrawer, true);
window.addEventListener('resize', closeDomainActionDrawer);
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDomainActionDrawer(); });
</script>
@endpush
