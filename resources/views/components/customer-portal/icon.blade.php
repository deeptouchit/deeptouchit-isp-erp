@props(['name' => 'home'])
@php
    $paths = [
        'home' => 'm3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z',
        'wifi' => 'M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8 16a6 6 0 0 1 8 0M12 20h.01',
        'bill' => 'M6 3h8l4 4v14H6ZM14 3v5h4M9 12h6M9 16h6',
        'support' => 'M4 14v-3a8 8 0 0 1 16 0v3M4 12H2v7h4v-7ZM20 12h2v7h-4v-7ZM20 19c0 2-3 3-8 3',
        'more' => 'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
        'user' => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-2a8 8 0 0 1 16 0v2Z',
        'wallet' => 'M3 7h17a1 1 0 0 1 1 1v12H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1ZM4 7l13-4 2 4M21 11h-6a3 3 0 0 0 0 6h6M15 14h.01',
        'layers' => 'm12 3 10 5-10 5L2 8ZM2 12l10 5 10-5M2 16l10 5 10-5',
        'usage' => 'M4 21V14h3v7ZM10 21V9h3v12ZM16 21V3h3v18Z',
        'ticket' => 'M3 8h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4ZM13 8v2M13 12v2M13 16v2',
        'history' => 'M3 12a9 9 0 1 1 3 7M3 5v7h7M12 7v6l4 2',
        'calendar' => 'M4 5h16v16H4ZM4 10h16M8 2v6M16 2v6M8 14h1M15 14h1M8 17h1M15 17h1',
        'check' => 'm5 12 4 4L19 6',
        'card' => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1ZM2 9h20M6 15h5',
        'download' => 'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
        'chevron' => 'm9 5 7 7-7 7',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'h-6 w-6']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['more'] }}"/></svg>
