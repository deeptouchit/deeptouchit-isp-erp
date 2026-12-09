@php
    $companyName = $tenant->company_name ?? $tenant->name ?? __('ISP Network');
    $companyPhone = $tenant->billing_phone ?? $tenant->phone ?? null;
    $companyEmail = $tenant->email ?? null;
    $companyAddress = $tenant->address ?? null;
    $logoUrl = $tenant->logo_url ?? null;
@endphp

@if(!empty($isVoid))
    <div class="void-stamp">{{ __('VOID') }}</div>
@endif

<header class="header">
    <div>
        <div class="brand-row">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="brand-logo">
            @else
                <div class="brand-monogram">{{ strtoupper(substr($companyName, 0, 2)) }}</div>
            @endif
            <div>
                <h1 class="company-name">{{ $companyName }}</h1>
                <div class="company-meta">
                    {{ $subtitle ?? __('Broadband Internet & Network Services') }}
                </div>
            </div>
        </div>
        <div class="company-meta">
            @if($companyAddress)<span>{{ $companyAddress }}</span><br>@endif
            @if($companyPhone)<span>{{ __('Phone:') }} {{ $companyPhone }}</span>@endif
            @if($companyPhone && $companyEmail) &bull; @endif
            @if($companyEmail)<span>{{ $companyEmail }}</span>@endif
        </div>
    </div>

    <div class="doc-meta">
        <span class="doc-title">{{ $docTitle ?? __('Official Document') }}</span>
        @if(!empty($docNo))
            <p class="doc-no">#{{ $docNo }}</p>
        @endif
        @if(!empty($docSub))
            <div class="doc-sub">{{ $docSub }}</div>
        @endif
        @if(!empty($docDate))
            <div class="doc-sub">{{ $docDate instanceof \Carbon\CarbonInterface ? $docDate->translatedFormat('d M Y, h:i A') : $docDate }}</div>
        @endif
        @if(!empty($statusLabel))
            <span class="status-pill {{ $statusClass ?? '' }}">{{ $statusLabel }}</span>
        @endif
    </div>
</header>
