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

    {{-- Mobile Bottom Quick Navigation Bar --}}
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 h-14 bg-white/95 backdrop-blur-md border-t border-slate-200 grid grid-cols-5 items-center px-1.5 safe-bottom">
        <a href="{{ route('tenant.dashboard') }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 mx-0.5 rounded-lg text-[10px] transition {{ request()->routeIs('tenant.dashboard*') ? 'bg-cyan-50 text-cyan-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
            <i class="fas fa-chart-pie text-sm"></i>
            <span class="truncate">{{ __('Home') }}</span>
        </a>
        <a href="{{ url('/admin/customers') }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 mx-0.5 rounded-lg text-[10px] transition {{ request()->is('admin/customers') ? 'bg-cyan-50 text-cyan-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
            <i class="fas fa-users text-sm"></i>
            <span class="truncate">{{ __('Customers') }}</span>
        </a>
        <a href="{{ url('/admin/customers/expired') }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 mx-0.5 rounded-lg text-[10px] transition {{ request()->is('admin/customers/expired*') ? 'bg-cyan-50 text-cyan-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
            <i class="fas fa-user-clock text-sm"></i>
            <span class="truncate">{{ __('Expired') }}</span>
        </a>
        <a href="{{ url('/admin/finance/invoices?status=paid') }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 mx-0.5 rounded-lg text-[10px] transition {{ request()->is('admin/finance/invoices*') ? 'bg-cyan-50 text-cyan-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
            <i class="fas fa-file-invoice-dollar text-sm"></i>
            <span class="truncate">{{ __('Paid') }}</span>
        </a>
        <a href="{{ url('/admin/settings/profile') }}"
           class="flex flex-col items-center justify-center gap-0.5 py-1.5 mx-0.5 rounded-lg text-[10px] transition {{ request()->is('admin/settings/profile*') || request()->is('reseller/profile*') ? 'bg-cyan-50 text-cyan-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
            <i class="fas fa-gear text-sm"></i>
            <span class="truncate">{{ __('Settings') }}</span>
        </a>
    </nav>

</div>
@endsection
