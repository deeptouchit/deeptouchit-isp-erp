<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', __('অনলাইন বিল পরিশোধ') . ' - ' . ($tenant->company_name ?? $tenant->name))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <style>
        .mob-nav-drawer {
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.12);
            padding: 12px;
        }
        .mob-nav-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .mob-nav-link {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 9px 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .mob-nav-link:hover {
            background: #fffbeb;
            border-color: #fde68a;
            color: #0f172a;
        }
        .mob-nav-link.active {
            background: #fff8e1;
            border-color: #fdbc1f;
            color: #0f172a;
        }
        .mob-nav-link.span-2 {
            grid-column: span 2 / span 2;
        }
        .mob-nav-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }
        .mob-btn-outline,
        .mob-btn-solid {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .mob-btn-outline {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #fdbc1f;
        }
        .mob-btn-solid {
            background: #fdbc1f;
            color: #1a1a1a;
            border: 1px solid #fdbc1f;
            box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
        }
    </style>
</head>
<body class="public-payment-page min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col font-sans">
    @include('tenant-portal.partials.header')

    @yield('content')

    @include('tenant-portal.partials.footer')

    @stack('scripts')
</body>
</html>
