@extends('layouts.layout')
@section('content')
<div class="main-panel">
    <div class="content-wrapper">

        <div class="qr-container">
            <h4>QR Codes for {{ $production->invoice_no }}</h4>
            
            
            <button class="print-btn btn btn-primary mb-3" onclick="window.print()">Print</button>
<br><br>
            {{-- Generate pages with fixed qr_per_page --}}
            @foreach($qrCodes as $index => $qr)
                {{-- Open new page grid --}}
                @if($index % $settings->qr_per_page == 0)
                    @if($index > 0)
                        <div class="page-break"></div>
                    @endif
                    <div class="qr-grid">
                @endif

                <div class="qr-box">{!! $qr !!}</div>

                {{-- Close grid when page is full or last QR --}}
                @if(($index + 1) % $settings->qr_per_page == 0 || $loop->last)
                    </div>
                @endif
            @endforeach
        </div>

    </div>
</div>
@endsection

<style>
/* Container margins from DB */
.qr-container {
    margin: {{ $settings->margin_top.$settings->unit }} {{ $settings->margin_right.$settings->unit }} {{ $settings->margin_bottom.$settings->unit }} {{ $settings->margin_left.$settings->unit }};
}

/* Grid layout */
.qr-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax({{ $settings->qr_width.$settings->unit }}, 1fr));
    grid-gap: {{ $settings->gap_row.$settings->unit }} {{ $settings->gap_col.$settings->unit }};
}

/* Fixed square QR box */
.qr-box {
    width: {{ $settings->qr_width.$settings->unit }};
    height: {{ $settings->qr_height.$settings->unit }};
    display: flex;
    align-items: center;
    justify-content: center;
}

.qr-box svg {
    width: 100%;
    height: 100%;
}

.page-break { display: none; }

@media print {
    /* Hide UI elements */
    .print-btn,
    .navbar,
    .sidebar,
    header,
    footer {
        display: none !important;
    }

    /* Adjust QR position so first row is not cut */
    .qr-container {
        margin-top: {{ $settings->margin_top.$settings->unit }};
        padding-top: 10mm; /* safe space for printers */
    }

    body {
        -webkit-print-color-adjust: exact;
    }

    @page {
        size: A4 portrait;
        margin-top: {{ $settings->margin_top.$settings->unit }};
        margin-bottom: {{ $settings->margin_bottom.$settings->unit }};
        margin-left: {{ $settings->margin_left.$settings->unit }};
        margin-right: {{ $settings->margin_right.$settings->unit }};
    }

    /* Force page break between grids */
    .page-break {
        display: block;
        page-break-before: always;
    }
}
</style>
