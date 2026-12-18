@extends('layouts.base')

@push('styles')
<style>
    .public-container {
        width: 100%;
        max-width: 1280px;
        margin-left: auto;
        margin-right: auto;
        padding-left: 1rem;
        padding-right: 1rem;
    }

    @media (min-width: 640px) {
        .public-container {
            padding-left: 1.5rem;
            padding-right: 1.5rem;
        }
    }

    @media (min-width: 1024px) {
        .public-container {
            padding-left: 2rem;
            padding-right: 2rem;
        }
    }

    .public-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        font-weight: 700;
        border-radius: 0.625rem;
        transition: all 150ms ease;
    }

    .public-btn-primary:hover:not(:disabled) {
        background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
    }

    .public-btn-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background-color: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        font-weight: 700;
        border-radius: 0.625rem;
        transition: all 150ms ease;
    }

    .public-btn-outline:hover {
        border-color: #2563eb;
        color: #2563eb;
    }

    .public-input {
        width: 100%;
        height: 2.625rem;
        padding-left: 0.875rem;
        padding-right: 0.875rem;
        border-radius: 0.625rem;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        font-size: 0.875rem;
        color: #0f172a;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .public-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .public-footer-bg {
        background: linear-gradient(135deg, #0b3366 0%, #07244a 100%);
    }
</style>
@stack('public_styles')
@endpush

@section('body')
<div class="min-h-screen flex flex-col bg-[#f8fafc] text-slate-800 antialiased overflow-x-hidden">
    <x-public.navbar />

    <main class="flex-1">
        @yield('content')
    </main>

    <x-public.footer />
</div>
@endsection
