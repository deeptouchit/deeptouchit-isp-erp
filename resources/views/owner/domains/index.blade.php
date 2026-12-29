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
                <button type="button" onclick="copyServerIp(this, '{{ $serverIp }}')" class="ml-1 text-cyan-600 hover:text-cyan-700 cursor-pointer" title="{{ __('Copy IP') }}">
                    <i class="fas fa-copy text-[11px]"></i>
                </button>
            </span>
        </div>
    </div>

    {{-- BDIX / Live TV Subdomain DNS Guide Strip --}}
    <div class="bg-cyan-50/70 rounded-md border border-cyan-200 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs text-cyan-900">
        <div class="flex flex-wrap items-center gap-2">
            <i class="fas fa-tv text-cyan-600"></i>
            <span class="font-bold">{{ __('BDIX / Live TV Subdomain DNS:') }}</span>
            <span class="font-mono bg-white border border-cyan-200 rounded px-1.5 py-0.5 text-[11px]">Type: <strong>A</strong></span>
            <span class="font-mono bg-white border border-cyan-200 rounded px-1.5 py-0.5 text-[11px]">Name: <strong>tv</strong></span>
            <span class="font-mono bg-white border border-cyan-200 rounded px-1.5 py-0.5 text-[11px]">IP: <strong>{{ $serverIp }}</strong></span>
            <span class="font-mono bg-amber-50 border border-amber-200 text-amber-800 rounded px-1.5 py-0.5 text-[11px]">Proxy: <strong>DNS Only (Grey Cloud)</strong></span>
        </div>
        <span class="text-[11px] text-cyan-800">{{ __('HTTP (Port 80) — 0% Cloudflare bandwidth') }}</span>
    </div>

    {{-- Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('owner.domains.index')"
        :reset-url="route('owner.domains.index')"
        form-id="owner-domains-filter"
        :show-more-button="false"
        :search-placeholder="__('Search tenant, slug or domain...')"
        :search-value="request('search', '')"
        :per-page="$perPage ?? 20"
        :per-page-options="[10, 20, 50, 100]"
    >
        <x-slot:primary>
            <select name="domain_status" aria-label="{{ __('DNS Status') }}" class="w-full md:w-40 h-[34px] rounded-md border border-slate-200 bg-slate-50 px-2.5 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">{{ __('All DNS Status') }}</option>
                <option value="verified" @selected(request('domain_status') === 'verified')>{{ __('Verified') }}</option>
                <option value="pending" @selected(request('domain_status') === 'pending')>{{ __('Pending') }}</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Master Table Card --}}
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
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
                                    @php
                                        $sslExp = $tenant->ssl_expires_at;
                                        $expiringSoon = $sslExp && $sslExp->isFuture() && $sslExp->diffInDays(now()) <= 14;
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full {{ $expiringSoon ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} text-[10px] font-semibold" title="{{ $sslExp ? 'Expires: ' . $sslExp->format('Y-m-d H:i') : 'Active certificate' }}">
                                        {{ $sslExp ? 'Active · ' . $sslExp->format('Y-m-d') : 'Active' }}
                                    </span>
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
                                @if($tenant->live_tv_allowed && $tenant->live_tv_ip_lock_enabled)
                                    <span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-semibold" title="{{ __('IP Lock Active') }}"><i class="fas fa-shield-halved text-[9px]"></i></span>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        data-tenant-id="{{ $tenant->id }}"
                                        onclick="openDomainActionDrawer(event, {{ $tenant->id }}, '{{ route('owner.domains.verify-dns', $tenant) }}', '{{ route('owner.domains.verify-live-tv-dns', $tenant) }}', '{{ route('owner.domains.update-live-tv-subdomain', $tenant) }}', '{{ route('owner.domains.issue-ssl', $tenant) }}', '{{ route('owner.tenants.edit', $tenant) }}', {{ $tenant->live_tv_allowed ? 'true' : 'false' }}, @js($tenant->company_name ?: $tenant->name), @js($tenant->live_tv_portal_url ?: ($tenant->live_tv_host ? 'http://' . $tenant->live_tv_host : '')), @js($tenant->live_tv_open_mode ?: 'portal'), @js($tenant->live_tv_host ?: ''), {{ $tenant->live_tv_ip_lock_enabled ? 'true' : 'false' }}, @js($tenant->live_tv_allowed_ips ?: ''), @js($tenant->live_tv_blocked_message ?: ''))"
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
<div id="domain-action-drawer" class="hidden fixed z-50 w-52 rounded-md bg-white border border-slate-200 shadow-lg py-1 text-xs">
    <form id="drawer-verify-form" method="POST" action="">
        @csrf
        <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-check-circle text-cyan-600 w-3.5"></i>
            <span>{{ __('Verify DNS') }}</span>
        </button>
    </form>
    <button type="button" id="drawer-config-tv-btn" onclick="openTvSubdomainModal()" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
        <i class="fas fa-sliders text-indigo-600 w-3.5"></i>
        <span>{{ __('Configure TV Subdomain') }}</span>
    </button>
    <form id="drawer-verify-tv-form" method="POST" action="">
        @csrf
        <button type="submit" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-tv text-indigo-600 w-3.5"></i>
            <span>{{ __('Verify TV DNS') }}</span>
        </button>
    </form>
    <form id="drawer-ssl-form" method="POST" action="" onsubmit="return confirmIssueSsl(event, this);">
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

{{-- Configure Live TV Subdomain Modal (Light Natural Design) --}}
<div id="tv-subdomain-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fas fa-tv text-cyan-600 text-xs"></i>
                <h3 class="text-xs font-bold text-slate-800 truncate" id="tv-modal-title">{{ __('Configure Live TV Subdomain') }}</h3>
            </div>
            <button type="button" onclick="closeTvSubdomainModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        <form id="tv-subdomain-form" method="POST" action="" novalidate class="p-4 space-y-3 text-xs">
            @csrf
            <div class="p-2.5 rounded-md bg-cyan-50 border border-cyan-200 text-[11px] text-cyan-900 space-y-1">
                <p class="font-bold">{{ __('Point this DNS A record first (DNS Only / Grey Cloud):') }}</p>
                <p class="font-mono">Host: <strong id="tv-modal-host">tv.domain.com</strong> &rarr; IP: <strong>{{ $serverIp }}</strong></p>
            </div>
            <div>
                <label for="tv_modal_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Live TV Subdomain URL') }}</label>
                <input type="url" id="tv_modal_url" name="live_tv_portal_url" value="{{ old('live_tv_portal_url') }}" placeholder="http://tv.example.com" class="h-[34px] w-full rounded-md border {{ $errors->has('live_tv_portal_url') ? 'border-rose-500' : 'border-slate-300' }} bg-slate-50 px-3 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('live_tv_portal_url') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Use http:// (not https://) for direct BDIX playback.') }}</span>
            </div>
            <div>
                <label for="tv_modal_mode" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Opening Mode') }}</label>
                <select id="tv_modal_mode" name="live_tv_open_mode" class="h-[34px] w-full rounded-md border {{ $errors->has('live_tv_open_mode') ? 'border-rose-500' : 'border-slate-300' }} bg-slate-50 px-2.5 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    <option value="portal" @selected(old('live_tv_open_mode') === 'portal')>{{ __('Portal Page (/services/live-tv)') }}</option>
                    <option value="subdomain" @selected(old('live_tv_open_mode') === 'subdomain')>{{ __('Direct HTTP Subdomain (BDIX)') }}</option>
                </select>
                @error('live_tv_open_mode') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="pt-2 border-t border-slate-200 space-y-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-md border border-indigo-200 bg-indigo-50/50 cursor-pointer hover:bg-indigo-50">
                    <input type="checkbox" id="tv_modal_ip_lock" name="live_tv_ip_lock_enabled" value="1" @checked(old('live_tv_ip_lock_enabled')) class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                    <div>
                        <span class="font-bold text-slate-800 block">{{ __('Enable Network IP Access Lock') }}</span>
                        <span class="text-[10px] text-indigo-700">{{ __('Only allow this tenant\'s PPPoE / MikroTik IPs to stream.') }}</span>
                    </div>
                </label>
                <div>
                    <label for="tv_modal_allowed_ips" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Allowed IPs / CIDR Subnets') }}</label>
                    <textarea id="tv_modal_allowed_ips" name="live_tv_allowed_ips" rows="3" placeholder="10.0.0.0/8&#10;172.16.0.0/12&#10;192.168.0.0/16&#10;103.59.177.136" class="w-full rounded-md border {{ $errors->has('live_tv_allowed_ips') ? 'border-rose-500' : 'border-slate-300' }} bg-slate-50 px-3 py-2 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">{{ old('live_tv_allowed_ips') }}</textarea>
                    @error('live_tv_allowed_ips') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('One per line or comma separated. Wildcard 0.0.0.0/0 is blocked.') }}</span>
                </div>
                <div>
                    <label for="tv_modal_blocked_msg" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Blocked User Message (Optional)') }}</label>
                    <input type="text" id="tv_modal_blocked_msg" name="live_tv_blocked_message" value="{{ old('live_tv_blocked_message') }}" placeholder="এই লাইভ টিভি সেবা শুধুমাত্র আমাদের নেটওয়ার্কের গ্রাহকদের জন্য।" class="h-[34px] w-full rounded-md border {{ $errors->has('live_tv_blocked_message') ? 'border-rose-500' : 'border-slate-300' }} bg-slate-50 px-3 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    @error('live_tv_blocked_message') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeTvSubdomainModal()" class="h-[32px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                <button type="submit" class="h-[32px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold cursor-pointer">{{ __('Save Subdomain') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentTvModalData = { actionUrl: '', tenantName: '', tvUrl: '', tvMode: 'portal', tvHost: '', ipLock: false, allowedIps: '', blockedMsg: '' };

function copyServerIp(btn, ip) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(ip).then(() => {
        const icon = btn.querySelector('i');
        if (!icon) return;
        const orig = icon.className;
        icon.className = 'fas fa-check text-emerald-600 text-[11px]';
        setTimeout(() => { icon.className = orig; }, 1500);
    });
}

function confirmIssueSsl(event, form) {
    if (form.dataset.confirmed === '1') {
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        return true;
    }
    event.preventDefault();
    closeDomainActionDrawer();
    const msg = @js(__('This will provision or renew the SSL certificate via Certbot and reload Nginx. Continue?'));
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: @js(__('Issue / Renew SSL?')),
            text: msg,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: @js(__('Yes, Proceed')),
            cancelButtonText: @js(__('Cancel')),
            confirmButtonColor: '#059669'
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    } else if (window.confirm(msg)) {
        form.dataset.confirmed = '1';
        form.submit();
    }
    return false;
}

function openDomainActionDrawer(event, tenantId, verifyUrl, verifyTvUrl, updateTvUrl, sslUrl, editUrl, tvAllowed, tenantName, tvUrl, tvMode, tvHost, ipLock, allowedIps, blockedMsg) {
    event.stopPropagation();
    const drawer = document.getElementById('domain-action-drawer');
    document.getElementById('drawer-verify-form').action = verifyUrl;
    const tvForm = document.getElementById('drawer-verify-tv-form');
    tvForm.action = verifyTvUrl;
    tvForm.classList.toggle('hidden', !tvAllowed);
    document.getElementById('drawer-config-tv-btn').classList.toggle('hidden', !tvAllowed);
    const sslForm = document.getElementById('drawer-ssl-form');
    sslForm.action = sslUrl;
    sslForm.dataset.confirmed = '0';
    document.getElementById('drawer-edit-link').href = editUrl;

    currentTvModalData = {
        actionUrl: updateTvUrl,
        tenantName: tenantName || '',
        tvUrl: tvUrl || '',
        tvMode: tvMode || 'portal',
        tvHost: tvHost || 'tv.domain.com',
        ipLock: !!ipLock,
        allowedIps: allowedIps || '',
        blockedMsg: blockedMsg || ''
    };

    const rect = event.currentTarget.getBoundingClientRect();
    drawer.classList.remove('hidden');
    const drawerHeight = drawer.offsetHeight || 180;
    const spaceBelow = window.innerHeight - rect.bottom;
    if (spaceBelow < drawerHeight + 12) {
        drawer.style.top = 'auto';
        drawer.style.bottom = `${Math.max(8, window.innerHeight - rect.top + 4)}px`;
    } else {
        drawer.style.bottom = 'auto';
        drawer.style.top = `${rect.bottom + 4}px`;
    }
    drawer.style.left = `${Math.max(8, rect.right - drawer.offsetWidth)}px`;
}

function openTvSubdomainModal(preserveOld = false) {
    closeDomainActionDrawer();
    document.getElementById('tv-subdomain-form').action = currentTvModalData.actionUrl;
    document.getElementById('tv-modal-title').textContent = 'Live TV Subdomain — ' + currentTvModalData.tenantName;
    document.getElementById('tv-modal-host').textContent = currentTvModalData.tvHost;
    if (!preserveOld) {
        document.getElementById('tv_modal_url').value = currentTvModalData.tvUrl;
        document.getElementById('tv_modal_mode').value = currentTvModalData.tvMode;
        document.getElementById('tv_modal_ip_lock').checked = !!currentTvModalData.ipLock;
        document.getElementById('tv_modal_allowed_ips').value = currentTvModalData.allowedIps;
        document.getElementById('tv_modal_blocked_msg').value = currentTvModalData.blockedMsg;
    }
    document.getElementById('tv-subdomain-modal').classList.remove('hidden');
}

function closeTvSubdomainModal() {
    document.getElementById('tv-subdomain-modal')?.classList.add('hidden');
}

function closeDomainActionDrawer() {
    document.getElementById('domain-action-drawer')?.classList.add('hidden');
}

// Clear field validation errors on input/change (AGENTS.md §7)
document.querySelectorAll('#tv-subdomain-form input, #tv-subdomain-form select, #tv-subdomain-form textarea').forEach((el) => {
    ['input', 'change'].forEach((evt) => {
        el.addEventListener(evt, () => {
            el.classList.remove('border-rose-500');
            el.classList.add('border-slate-300');
            const err = el.parentElement?.querySelector('p.text-rose-600');
            if (err) err.remove();
        });
    });
});

// Prevent double-submit on TV Subdomain form
document.getElementById('tv-subdomain-form')?.addEventListener('submit', function () {
    const btn = this.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
});

document.addEventListener('click', closeDomainActionDrawer);
window.addEventListener('scroll', closeDomainActionDrawer, true);
window.addEventListener('resize', closeDomainActionDrawer);
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeDomainActionDrawer();
        closeTvSubdomainModal();
    }
});

@if(session('tv_modal_tenant_id'))
document.addEventListener('DOMContentLoaded', () => {
    const trigger = document.querySelector('button[data-tenant-id="{{ (int) session('tv_modal_tenant_id') }}"]');
    if (trigger) {
        trigger.click();
        openTvSubdomainModal(true);
        const firstInvalid = document.querySelector('#tv-subdomain-form .border-rose-500');
        if (firstInvalid) firstInvalid.focus();
    }
});
@endif
</script>
@endpush
