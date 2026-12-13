@extends('layouts.base')

{{-- 1. Forward Title to Base Layout --}}
@section('title')
@hasSection('title')
@yield('title') - {{ $tenant->company_name ?? ($tenant->name ?? 'ISP Portal') }}
@else
{{ $tenant->company_name ?? ($tenant->name ?? config('app.name', 'SomitySoft SaaS Platform')) }}
@endif
@endsection

{{-- 2. Page Specific Style Hooks Passthrough --}}
@section('page_style')
    @yield('tenant_style')
@endsection

{{-- 3. Main Body Structure --}}
@section('body')
@php
    $authUser = auth()->user();
    if (!isset($tenant) || !$tenant) {
        $tenant = $authUser ? ($authUser->tenant ?: \App\Models\Tenant::find($authUser->tenant_id)) : null;
    }
    if (!$tenant) {
        $tenant = \App\Models\Tenant::first();
    }
    $daysRemaining = null;
    if ($tenant && $tenant->subscription_expires_at) {
        $daysRemaining = (int) now()->diffInDays($tenant->subscription_expires_at, false);
    }
@endphp

{{-- Application Container with Alpine.js Reactive State --}}
<div class="min-h-screen flex flex-col bg-slate-100/70 text-slate-800 text-xs antialiased selection:bg-blue-600 selection:text-white" 
     x-data="{ 
        mobileSidebar: false, 
        sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        filterQuery: '',
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
            try {
                localStorage.setItem('isp_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
            } catch(e) {}
        }
     }"
     @keydown.window.ctrl.b.prevent="toggleSidebar()">

    {{-- Left Navigation Sidebar Partial --}}
    @include('tenant.layouts.partials.sidebar')

    {{-- Main Workspace Viewport (Offset on Desktop for Fixed Sidebar) --}}
    <div class="main-viewport flex flex-col flex-1 min-h-screen">
        
        {{-- Professional Sticky Topbar --}}
        @include('tenant.layouts.partials.topbar')

        {{-- Main Body Canvas --}}
        <main class="flex-1 p-3 sm:p-5 bg-slate-100/70 pb-16 lg:pb-6">
            <div class="w-full space-y-3 sm:space-y-4">
                @yield('content')
            </div>
        </main>

        {{-- Dynamic SaaS Compact Footer --}}
        <footer class="bg-white border-t border-slate-200 px-4 sm:px-6 py-2.5 flex flex-col sm:flex-row items-center justify-between gap-1.5 text-[11px] text-slate-500">
            <div>
                {{ $globalSettings['footer_copyright_text'] ?? ('© ' . date('Y') . ' ' . ($tenant?->company_name ?: ($tenant?->name ?? 'ISP Portal')) . '. All rights reserved.') }}
            </div>
            @if(($globalSettings['show_developer_credit'] ?? '1') === '1')
                <a href="{{ $globalSettings['footer_developer_url'] ?? 'https://somitysoft.com' }}" target="_blank" rel="noopener noreferrer" class="text-[10.5px] text-slate-400 hover:text-blue-600 transition">
                    {{ $globalSettings['footer_developed_by'] ?? 'Developed with care by SomitySoft Technologies' }}
                </a>
            @endif
        </footer>

    </div>

    {{-- Mobile 5-Tab Bottom App Navigation --}}
    @php
        $adminMobileTabs = [
            ['Home', 'fa-chart-pie', request()->routeIs('tenant.dashboard*'), route('tenant.dashboard')],
            ['Customers', 'fa-users', request()->is('admin/customers'), url('/admin/customers')],
            ['Expired', 'fa-user-clock', request()->is('admin/customers/expired*'), url('/admin/customers/expired')],
            ['Paid', 'fa-file-invoice-dollar', request()->is('admin/finance/invoices*'), url('/admin/finance/invoices?status=paid')],
            ['Profile', 'fa-user', request()->is('admin/settings/profile*') || request()->is('reseller/profile*'), url('/admin/settings/profile')],
        ];
    @endphp
    <nav aria-label="{{ __('Mobile navigation') }}" class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200/80 safe-bottom shadow-[0_-4px_16px_rgba(15,23,42,0.05)]">
        <div class="grid grid-cols-5">
            @foreach($adminMobileTabs as [$label, $icon, $isActive, $href])
                <a href="{{ $href }}"
                   class="relative flex flex-col items-center justify-end gap-1 h-14 pb-1.5 text-[11px] leading-none transition active:scale-95 {{ $isActive ? 'text-[#e10b72] font-semibold' : 'text-slate-500 font-medium hover:text-slate-800' }}"
                   @if($isActive) aria-current="page" @endif>
                    <span class="flex items-center justify-center transition {{ $isActive ? 'w-10 h-10 -mt-5 rounded-full bg-white shadow-md ring-4 ring-pink-50/90 text-[#e10b72]' : 'w-6 h-6' }}">
                        <i class="fas {{ $icon }} {{ $isActive ? 'text-base' : 'text-sm' }}"></i>
                    </span>
                    <span class="truncate max-w-full px-0.5">{{ __($label) }}</span>
                </a>
            @endforeach
        </div>
    </nav>

</div>
@endsection
