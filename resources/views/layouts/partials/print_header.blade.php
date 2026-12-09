@php
    $companyName = $tenant->company_name ?? $tenant->name ?? __('ISP Network');
    $companyPhone = $tenant->billing_phone ?? $tenant->phone ?? null;
    $companyEmail = $tenant->email ?? null;
    $companyAddress = $tenant->address ?? null;

    $tplShowLogo = $tplTheme['show_logo'] ?? true;
    $tplShowAddress = $tplTheme['show_address'] ?? true;
    $tplShowWatermark = $tplTheme['show_watermark'] ?? true;

    $rawLogo = $tenant->logo ?? $tenant->logo_url ?? $tenant->favicon ?? null;
    $logoUrl = null;
    if ($tplShowLogo && !empty($rawLogo)) {
        $logoUrl = (str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://') || str_starts_with($rawLogo, '/'))
            ? $rawLogo
            : asset('storage/' . ltrim($rawLogo, '/'));
    }

    $contactLine = collect([
        $companyPhone ? (__('Phone:') . ' ' . $companyPhone) : null,
        $tplShowAddress ? $companyEmail : null,
    ])->filter()->implode(' • ');

    $formattedDocDate = !empty($docDate)
        ? ($docDate instanceof \Carbon\CarbonInterface ? $docDate->translatedFormat('d M Y, h:i A') : $docDate)
        : null;
@endphp

@if(!empty($isVoid) && $tplShowWatermark)
    <div class="void-stamp">{{ __('VOID') }}</div>
@endif

<header class="header">
    <div class="brand-block">
        <div class="brand-row">
            @if($tplShowLogo)
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="brand-logo">
                @else
                    <div class="brand-monogram">{{ mb_strtoupper(mb_substr(trim($companyName), 0, 2, 'UTF-8'), 'UTF-8') }}</div>
                @endif
            @endif
            <div class="brand-text">
                <h1 class="company-name">{{ $companyName }}</h1>
                @if(!empty($subtitle))
                    <div class="company-sub">{{ $subtitle }}</div>
                @endif
                @if($tplShowAddress && $companyAddress)
                    <div class="company-meta">{{ $companyAddress }}</div>
                @endif
                @if($contactLine !== '')
                    <div class="company-meta">{{ $contactLine }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="doc-meta">
        <div class="doc-badges">
            <span class="doc-title">{{ $docTitle ?? __('Official Document') }}</span>
            @if(!empty($statusLabel))
                <span class="status-pill {{ $statusClass ?? '' }}">{{ $statusLabel }}</span>
            @endif
        </div>
        @if(!empty($docNo))
            <p class="doc-no">#{{ $docNo }}</p>
        @endif
        @if(!empty($docSub))
            <div class="doc-sub">{{ $docSub }}</div>
        @endif
        @if($formattedDocDate)
            <div class="doc-sub">{{ $formattedDocDate }}</div>
        @endif
    </div>
</header>
