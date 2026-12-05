<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#2563EB">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="mobile-web-app-capable" content="yes"><link rel="manifest" href="{{ route('customer.portal.manifest', ['tenant' => $tenant->slug]) }}"><title>@yield('title', 'Customer Portal') · {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root{--portal-primary:#2563EB;--portal-navy:#0F172A;--portal-teal:#0D9488;--portal-background:#F8FAFC;--portal-card:#FFFFFF;--portal-muted:#64748B;--portal-border:#E2E8F0;--portal-success:#16A34A;--portal-warning:#D97706;--portal-danger:#DC2626}
        body{background:var(--portal-background);color:var(--portal-navy);padding-bottom:env(safe-area-inset-bottom);font-size:14px;line-height:1.5}
        .safe-bottom{padding-bottom:max(.75rem,env(safe-area-inset-bottom))}
        .portal-focus:focus-visible,a:focus-visible,button:focus-visible{outline:2px solid var(--portal-primary);outline-offset:3px}
        #portal-content{width:100%;min-width:0;padding-bottom:100px;overflow-wrap:anywhere}
        body>div{min-width:0;width:100%}
        header>div>div:first-child{flex:1;min-width:0}
        header>div>div:last-child{flex-shrink:0}
        #portal-content section{min-width:0}
        header a,header button{min-width:44px;min-height:44px}
        body:has(.portal-dashboard-hero)>div>header,body:has(.portal-dashboard-hero)>div>nav{display:none}
        body:has(.portal-dashboard-hero) #portal-content{padding-top:0}
        nav a{min-height:44px}
        nav a[aria-current=page]{color:var(--portal-primary);background:#EFF6FF}
        @media(prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <a href="#portal-content" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-xs">{{ __('Skip to content') }}</a>
    @php
        $unreadCustomerNotifications = 0;
        try {
            $unreadCustomerNotifications = auth('customer')->user()?->unreadNotifications()->count() ?? 0;
        } catch (\Throwable) {
            $unreadCustomerNotifications = 0;
        }
    @endphp
    <div class="min-h-screen pb-20 sm:pb-6">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur"><div class="max-w-2xl mx-auto px-3 py-2.5 sm:px-4 sm:py-3 flex items-center justify-between gap-3">
            <div class="min-w-0 flex items-center gap-2.5"><div class="w-9 h-9 rounded-lg bg-cyan-600 text-white flex items-center justify-center font-bold flex-shrink-0">{{ strtoupper(substr($tenant->company_name ?? $tenant->name, 0, 1)) }}</div><div class="min-w-0"><p class="text-[10px] text-cyan-600 font-semibold uppercase tracking-wide">Customer Portal</p><h1 class="text-sm font-bold truncate">{{ $tenant->company_name ?? $tenant->name }}</h1></div></div>
            <div class="flex items-center gap-1.5"><button type="button" aria-label="{{ __('Notifications') }}" class="portal-focus relative w-9 h-9 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center" title="{{ __('Notifications') }}"><i class="fas fa-bell text-xs" aria-hidden="true"></i>@if($unreadCustomerNotifications > 0)<span aria-label="{{ trans_choice(':count unread notifications|:count unread notifications', $unreadCustomerNotifications, ['count' => $unreadCustomerNotifications]) }}" class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] flex items-center justify-center">{{ min($unreadCustomerNotifications, 99) }}</span>@endif</button><form method="POST" action="{{ route('customer.portal.logout', ['tenant' => $tenant->slug]) }}">@csrf<button aria-label="{{ __('Sign out') }}" class="portal-focus w-9 h-9 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center"><i class="fas fa-arrow-right-from-bracket text-xs" aria-hidden="true"></i></button></form></div>
        </div></header>
        <nav aria-label="{{ __('Customer portal navigation') }}" class="hidden border-b border-slate-200 bg-white sm:block"><div class="mx-auto flex max-w-2xl items-center gap-1 overflow-x-auto px-3 py-1.5 sm:px-4">
            @foreach([['Home','fa-house','customer.portal.dashboard'],['Bills','fa-file-invoice-dollar','customer.portal.invoices'],['Payments','fa-credit-card','customer.portal.payments'],['Support','fa-headset','customer.portal.tickets'],['Profile','fa-user','customer.portal.profile']] as [$label, $icon, $route])
                <a href="{{ route($route, ['tenant' => $tenant->slug]) }}" class="flex min-h-8 items-center gap-1.5 whitespace-nowrap rounded-md px-2.5 text-xs font-semibold {{ request()->routeIs($route) ? 'bg-cyan-50 text-cyan-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700' }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="fas {{ $icon }} text-[11px]"></i><span>{{ __($label) }}</span></a>
            @endforeach
        </div></nav>
        <main id="portal-content" tabindex="-1" class="max-w-2xl mx-auto px-3 py-4 sm:px-4">
            @if(session('success'))<div role="status" class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">{{ session('success') }}</div>@endif
            @if(session('error'))<div role="alert" class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800">{{ session('error') }} <button type="button" onclick="window.location.reload()" class="ml-2 font-semibold underline">{{ __('Retry') }}</button></div>@endif
            @if($errors->any())<div role="alert" tabindex="-1" class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800"><p class="font-semibold">{{ __('Please check the highlighted fields.') }}</p><ul class="mt-1 list-disc pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
    <x-customer-portal.bottom-navigation :tenant="$tenant"/>
    @stack('scripts')
    <script>
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.dataset.loading === 'true') return;
            form.dataset.loading = 'true';
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
                button.disabled = true;
                button.classList.add('opacity-70', 'cursor-wait');
                button.dataset.originalLabel = button.textContent;
                button.textContent = '{{ __('Processing...') }}';
            });
        });
    </script>
    <script>if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register('/customer-portal-sw.js', { scope: '/portal/' }).catch(() => {})); }</script>
</body>
</html>
