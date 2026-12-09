@extends('layouts.print')

@section('title', $doc['title'] ?? __('Official Document'))
@section('print_button_label', $doc['print_label'] ?? __('Print Document'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $doc['is_void'] ?? false,
        'subtitle' => $doc['subtitle'] ?? null,
        'docTitle' => $doc['doc_title'] ?? __('Official Document'),
        'docNo' => $doc['doc_no'] ?? null,
        'docSub' => $doc['doc_sub'] ?? null,
        'docDate' => $doc['doc_date'] ?? null,
        'statusLabel' => $doc['status_label'] ?? null,
        'statusClass' => $doc['status_class'] ?? '',
    ])

    @if(!empty($doc['left_rows']) || !empty($doc['right_rows']))
    <section class="info-grid">
        @if(!empty($doc['left_rows']))
        <div class="info-box">
            <div class="info-label">{{ $doc['left_title'] ?? __('Details') }}</div>
            @foreach($doc['left_rows'] as $r)
                <div class="info-row">
                    <span>{{ $r['label'] }}</span>
                    <strong class="{{ !empty($r['mono']) ? 'mono' : '' }}">{{ $r['value'] }}</strong>
                </div>
            @endforeach
        </div>
        @endif

        @if(!empty($doc['right_rows']))
        <div class="info-box">
            <div class="info-label">{{ $doc['right_title'] ?? __('Reference') }}</div>
            @foreach($doc['right_rows'] as $r)
                <div class="info-row">
                    <span>{{ $r['label'] }}</span>
                    <strong class="{{ !empty($r['mono']) ? 'mono' : '' }}">{{ $r['value'] }}</strong>
                </div>
            @endforeach
        </div>
        @endif
    </section>
    @endif

    @if(!empty($doc['items']))
    <table class="amount-table">
        <thead>
            <tr>
                @foreach($doc['columns'] as $col)
                    <th class="{{ $col['align'] ?? '' }}">{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($doc['items'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td class="{{ $cell['align'] ?? '' }}" style="{{ $cell['style'] ?? '' }}">
                            @if(!empty($cell['currency']))
                                @currency($cell['value'])
                            @else
                                {{ $cell['value'] }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <section class="summary-wrap">
        <div class="payment-meta">
            @if(!empty($doc['notes']))
                <div><strong>{{ __('Remarks / Notes:') }}</strong> {{ $doc['notes'] }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Generated at') }}: {{ now()->format('d M Y, h:i A') }}</div>
        </div>

        @if(!empty($doc['summary_rows']))
        <div class="summary-box">
            @foreach($doc['summary_rows'] as $s)
                <div class="summary-line {{ !empty($s['total']) ? 'total' : '' }}">
                    <span>{{ $s['label'] }}</span>
                    <span class="mono" style="{{ $s['style'] ?? '' }}">
                        @if(!empty($s['prefix'])){{ $s['prefix'] }}@endif
                        @if(!empty($s['currency']))
                            @currency($s['value'])
                        @else
                            {{ $s['value'] }}
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
        @endif
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ $doc['footer_title'] ?? __('Official System Generated Document') }}</strong></div>
            <div>{{ $tenant->company_name ?? $tenant->name }}</div>
        </div>
        @if(!empty($doc['signatures']))
        <div class="sig-row">
            @foreach($doc['signatures'] as $sig)
                <div class="sig-box"><div class="sig-line">{{ $sig }}</div></div>
            @endforeach
        </div>
        @endif
    </footer>
@endsection
