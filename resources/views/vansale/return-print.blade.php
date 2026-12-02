<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>{{ $results->invoice_no ?? 'Return' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <style type="text/css">
        body {
            font-family: 'Nunito', Verdana, Arial, sans-serif;
            font-size: 12px;
            position: relative;
            margin: 0;
            padding: 0;
            background: transparent;
        }

        @media screen {
            body {
                background-color: #f0f0f0;
                padding: 20px;
                display: flex;
                justify-content: center;
                align-items: flex-start;
                min-height: 100vh;
            }
            .print-wrapper {
                width: 21cm;
                min-height: 29.7cm;
                background: white;
                box-shadow: 0 0 10px rgba(0,0,0,0.3);
                box-sizing: border-box;
                padding: 0.5cm;
                margin: 0 auto;
            }
        }

        #buttons {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 20px;
            padding: 10px;
        }
        #buttons button {
            min-width: 110px;
            padding: 10px 24px;
            font-family: 'Nunito', Verdana, Arial, sans-serif;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.3px;
            cursor: pointer;
            border-radius: 6px;
            border: 1px solid transparent;
            transition: background-color 0.15s ease;
        }
        #buttons button:first-child {
            background-color: #2c3e50;
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        #buttons button:first-child:hover { background-color: #1a252f; }
        #buttons button:last-child {
            background-color: #ffffff;
            color: #2c3e50;
            border-color: #cbd3da;
        }
        #buttons button:last-child:hover { background-color: #f0f2f4; }
        #buttons button:focus-visible { outline: 2px solid #4a90d9; outline-offset: 2px; }

        @media print {
            @page { size: A4; margin: 0.3cm; }
            #buttons { display: none; }
            body {
                font-size: 10pt;
                margin: 0 !important;
                padding: 0 !important;
                background: white;
            }
            .print-wrapper {
                width: 100%;
                padding: 0.5cm;
                box-sizing: border-box;
                box-shadow: none;
                background: white;
            }
            .watermark { display: block !important; }
        }

        th {
            border: 1px solid black;
            border-collapse: collapse;
            border-style: dotted;
        }
        td, th {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .numeric-cell, .quantity-cell {
            text-align: right !important;
            padding-right: 5px !important;
            white-space: nowrap !important;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 12cm;
            opacity: 0.08;
            z-index: 0;
            pointer-events: none;
        }
        .content-wrapper { position: relative; z-index: 1; }
        .qr-display { margin-top: 10px; text-align: left; }
        .qr-display img {
            width: 2.5cm;
            height: auto;
            border: 1px solid #ccc;
        }

        .return-badge {
            display: inline-block;
            background: #f39c12;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 6px;
            vertical-align: middle;
        }

   .cancelled-watermark {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-25deg);
    z-index: 9999;
    pointer-events: none;
    user-select: none;
    white-space: nowrap;

    font-family: 'Nunito', Verdana, Arial, sans-serif;
    font-size: 55px;               /* ← smaller (was 90px) */
    font-weight: 700;
    letter-spacing: 6px;
    color: rgba(200, 0, 20, 0.55);  /* ← stronger red (was 0.22) */

    padding: 12px 32px;             /* ← tighter padding */
    border: 5px solid rgba(200, 0, 20, 0.55);
    border-radius: 8px;

    /* Double-border effect like a real rubber stamp */
    box-shadow:
        inset 0 0 0 2px rgba(200, 0, 20, 0.55),
        0 0 0 2px rgba(200, 0, 20, 0.55);

    text-transform: uppercase;
    text-align: center;
    line-height: 1;
}

@media print {
    .cancelled-watermark {
        color: rgba(200, 0, 20, 0.60);
        border: 5px solid rgba(200, 0, 20, 0.60);
        box-shadow: none;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
    
    </style>
</head>
<body>
       @if((int) $results->status === 0)
    <div class="cancelled-watermark">CANCELLED</div>
@endif
@php
    if (!function_exists('convertNumberToWords')) {
        function convertNumberToWords($number) {
            $hyphen = '-';
            $conjunction = ' AND ';
            $separator = ', ';
            $negative = 'NEGATIVE ';
            $decimal = ' FILS ';
            $dictionary = [
                0=>'ZERO',1=>'ONE',2=>'TWO',3=>'THREE',4=>'FOUR',5=>'FIVE',6=>'SIX',
                7=>'SEVEN',8=>'EIGHT',9=>'NINE',10=>'TEN',11=>'ELEVEN',12=>'TWELVE',
                13=>'THIRTEEN',14=>'FOURTEEN',15=>'FIFTEEN',16=>'SIXTEEN',17=>'SEVENTEEN',
                18=>'EIGHTEEN',19=>'NINETEEN',20=>'TWENTY',30=>'THIRTY',40=>'FORTY',
                50=>'FIFTY',60=>'SIXTY',70=>'SEVENTY',80=>'EIGHTY',90=>'NINETY',
                100=>'HUNDRED',1000=>'THOUSAND',1000000=>'MILLION',1000000000=>'BILLION',
            ];
            if (!is_numeric($number)) return false;
            if ($number < 0) return $negative . convertNumberToWords(abs($number));
            $string = '';
            $integerPart = floor($number);
            $decimalPart = round(($number - $integerPart) * 100);
            if ($integerPart < 21) {
                $string = $dictionary[$integerPart];
            } elseif ($integerPart < 100) {
                $tens = ((int)($integerPart / 10)) * 10;
                $units = $integerPart % 10;
                $string = $dictionary[$tens];
                if ($units) $string .= $hyphen . $dictionary[$units];
            } elseif ($integerPart < 1000) {
                $hundreds = (int)($integerPart / 100);
                $remainder = $integerPart % 100;
                $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
                if ($remainder) $string .= $conjunction . convertNumberToWords($remainder);
            } else {
                foreach ([1000000000=>'BILLION',1000000=>'MILLION',1000=>'THOUSAND'] as $value => $word) {
                    if ($integerPart >= $value) {
                        $numValue = (int)($integerPart / $value);
                        $remainder = $integerPart % $value;
                        $string .= convertNumberToWords($numValue) . ' ' . $word;
                        if ($remainder) {
                            $string .= $remainder < 100 ? $conjunction : $separator;
                            $string .= convertNumberToWords($remainder);
                        }
                        break;
                    }
                }
            }
            if ($decimalPart > 0) $string .= $conjunction . convertNumberToWords($decimalPart) . $decimal;
            return strtoupper($string);
        }
    }
@endphp

{{-- Watermark Logo --}}
@if(!empty($store->watermark_logo))
    <div class="watermark">
        <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->watermark_logo }}"
             style="width: 100%; height: auto;"
             alt="Watermark">
    </div>
@endif

<div class="content-wrapper">
    <div class="print-wrapper" style="margin: 0 auto; border: solid 0px #304346;">

        {{-- Header --}}
        <table border="0" width="100%">
            <br><br><br><br><br>
            <tr>
                <td colspan="3" align="center">
                    <h2 style="text-align: center;">
                        {{ $store->invoice_heading ?? 'SALES RETURN' }}
                    </h2>
                </td>
            </tr>
            <tr><td colspan="3"><hr></td></tr>
        </table>

        {{-- Customer / Invoice info --}}
        <table border="0" width="100%">
            <tr>
                <td style="white-space: normal;">Customer: <strong>{{ optional($results->cust)->name ?? 'N/A' }}</strong></td>
                <td>&nbsp;</td>
                <td align="right" style="white-space: normal;">Invoice No: <strong>{{ $results->invoice_no }}</strong></td>
            </tr>
            <tr>
                <td colspan="2" style="white-space: normal;">Address: <strong>{{ optional($results->cust)->address ?? '' }}</strong></td>
                <td align="right" style="white-space: normal;">Date: <strong>{{ $results->in_date ? date('d-M-Y', strtotime($results->in_date)) : '' }}</strong></td>
            </tr>
            <tr>
                <td>TRN: <strong>{{ optional($results->cust)->trn ?? '' }}</strong></td>
                <td>&nbsp;</td>
                @if(!empty($results->reversal_invoice_no))
                    <td align="right">Against Invoice: <strong>{{ $results->reversal_invoice_no }}</strong></td>
                @else
                    <td>&nbsp;</td>
                @endif
            </tr>
            @if(!empty($results->in_date))
                <tr>
                    <td colspan="2">Return Date: <strong>{{ date('d-M-Y', strtotime($results->in_date)) }}</strong></td>
                    <td>&nbsp;</td>
                </tr>
            @endif
            @if(!empty($results->cancel_reason))
                <tr><td align="left" colspan="3">Reason: <strong>{{ $results->cancel_reason }}</strong></td></tr>
            @endif
            <tr><td colspan="3" style="height: 10px; line-height: 10px;">&nbsp;</td></tr>
        </table>

        {{-- Item table --}}
        <table id="itemsTable" border="0" width="100%" cellpadding="1" style="border-collapse: collapse; table-layout: fixed;">
            <thead>
                <tr>
                    <th style="border: 1px solid; width: 4%; text-align: center;">Sl No.</th>
                    <th data-flex-column style="border: 1px solid; width: 33%; text-align: left;">Description</th>
                    <th style="border: 1px solid; width: 6%; text-align: left;">Unit</th>
                    <th style="border: 1px solid; width: 6%; text-align: left;">Qty</th>
                    <th style="border: 1px solid; width: 8%; text-align: left;">Rate</th>
                    <th style="border: 1px solid; width: 9%; text-align: left;">Discount</th>
                    <th style="border: 1px solid; width: 10%; text-align: left;">Taxable<br>Value</th>
                    <th style="border: 1px solid; width: 6%; text-align: left; white-space: nowrap;">VAT<br>Rate</th>
                    <th style="border: 1px solid; width: 9%; text-align: left;">VAT<br>Amount</th>
                    <th style="border: 1px solid; width: 9%; text-align: left;">Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $rowCount  = 10;
                    $details   = $results->soreturndetail ?? collect();
                    $dataCount = $details->count();
                @endphp

                @forelse($details as $key => $d)
                    @php
                        $productName = optional($d->product->first())->name ?? '-';
                        $unitName    = optional($d->unitData)->name ?? '-';
                        $typeName    = optional($d->returntype->first())->name ?? '-';
                        $vatRate     = (float) ($d->tax_amt ?? 0) > 0 ? '5 %' : '0 %';
                    @endphp
                    <tr>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: center; vertical-align: top;">{{ $key + 1 }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: left; vertical-align: top;">
                            {{ $productName }}
                        </td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">{{ $unitName }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="quantity-cell">{{ $d->quantity }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format((float) $d->rate, $currencyDecimals) }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format((float) $d->prodiscount, $currencyDecimals) }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format((float) $d->taxable, $currencyDecimals) }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">{{ $vatRate }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format((float) $d->tax_amt, $currencyDecimals) }}</td>
                        <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format((float) $d->amount, $currencyDecimals) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="border: 1px solid; text-align: center;">Sorry, No Records found!</td></tr>
                @endforelse

                @for($i = $dataCount + 1; $i <= $rowCount; $i++)
                    <tr>
                        @for($c = 0; $c < 10; $c++)
                            <td style="border-left: 1px solid; border-right: 1px solid;">&nbsp;</td>
                        @endfor
                    </tr>
                @endfor

                <tr>
                    @for($c = 0; $c < 10; $c++)
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;">&nbsp;</td>
                    @endfor
                </tr>
            </tbody>
        </table>

        @php
            $total    = (float) $results->total;
            $vat      = (float) $results->total_tax;
            $roundOff = (float) $results->round_off;
            $grand    = (float) $results->grand_total;
            $derivedDiscount = $total + $vat + $roundOff - $grand;
            $subTotal = $grand - $vat - $roundOff;
            $discInfo = discount_info(['total' => $total, 'discount' => $derivedDiscount, 'discount_type' => $results->discount_type, 'discount_percentage' => $results->discount_percentage], $currencyDecimals);
        @endphp

        {{-- Summary --}}
        <table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
            <tr><td colspan="3" align="right">Total Before Vat: {{ number_format($total, $currencyDecimals) }}</td></tr>
            @if($derivedDiscount > 0)
                <tr><td colspan="3" align="right">{{ $discInfo['label'] }}: {{ number_format($derivedDiscount, $currencyDecimals) }}</td></tr>
                <tr><td colspan="3" align="right">Taxable Amount: {{ number_format($subTotal, $currencyDecimals) }}</td></tr>
            @endif
            <tr><td colspan="3" align="right">Vat Amount: {{ number_format($vat, $currencyDecimals) }}</td></tr>
            @if($roundOff != 0)
                <tr><td colspan="3" align="right">Round Off: {{ number_format($roundOff, $currencyDecimals) }}</td></tr>
            @endif
            <tr><td colspan="3" align="right">Total After Vat: {{ number_format($grand, $currencyDecimals) }}</td></tr>

            <tr>
                <td colspan="3" align="left">
                    Amount in Words: AED {{ convertNumberToWords($grand) }} ONLY
                </td>
            </tr>

            <tr>
                <td colspan="3" align="left">
                    Sales Executive:
                    @if(optional($results->cust?->routeassign?->user)->name)
                        {{ $results->cust->routeassign->user->name }}
                    @else
                        N/A
                    @endif
                </td>
            </tr>

            <tr>
                <td colspan="3" align="left">
                    @php
                        $bankDetails = null;
                        if (!empty($results->bank_id)) {
                            $bankDetails = \App\Models\BankMaster::find($results->bank_id);
                        }
                        if (!$bankDetails && $defaultBank) {
                            $bankDetails = $defaultBank;
                        }
                    @endphp
                    @if($bankDetails)
                        <div style="margin-top: 15px; font-size: 12px;">
                            Our Bank Details<br><br>
                            Account Name: {{ $store->name }}<br>
                            Bank Name: {{ $bankDetails->bank_name ?? '' }}<br>
                            Branch Name: {{ $bankDetails->branch ?? '' }}<br>
                            Bank Account Number: {{ $bankDetails->account_no ?? '' }}<br>
                            IBAN: {{ $bankDetails->account_name ?? '' }}<br>
                            Bank Swift Code: {{ $bankDetails->swift_code ?? '' }}<br>
                        </div>
                    @endif
                </td>
            </tr>

            <tr>
                <td width="50%" valign="top">
                    {{ $store->invoice_company_name }}
                    <br><br>
                    @if(!empty($store->qr))
                        <div class="qr-display">
                            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->qr }}"
                                 alt="QR Code">
                        </div>
                    @endif
                </td>
                <td colspan="2" align="right" valign="top">
                    Goods Returned in Good Condition <br>
                    Customers Signature &amp; Stamp
                </td>
            </tr>
            <tr>
                <td colspan="3" style="padding-top: 15px; text-align: center; font-size: 11px;">
                    This is a computer-generated document and does not require a physical signature.
                </td>
            </tr>
        </table>

        {{-- Print / Close buttons --}}
        <div id="buttons">
            <button onclick="window.print(); return false">Print</button>
            @if(Request::get('destination'))
                <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
            @else
                <button onclick="window.close(); return false">Close</button>
            @endif
        </div>
    </div>
</div>

<script>
/*
 * Same dynamic column sizing as the invoice print views: numeric
 * columns get exactly the width their widest value needs, Description
 * absorbs the remainder.
 */
(function () {
    function resizeItemTableColumns() {
        var table = document.getElementById('itemsTable');
        if (!table) return;

        var headerCells = table.querySelectorAll('thead th');
        if (!headerCells.length) return;

        var bodyRows = table.querySelectorAll('tbody tr');
        if (!bodyRows.length) return;

        var measurer = document.createElement('span');
        measurer.style.position = 'absolute';
        measurer.style.visibility = 'hidden';
        measurer.style.whiteSpace = 'nowrap';
        measurer.style.left = '-9999px';
        measurer.style.top = '0';
        document.body.appendChild(measurer);

        function measure(text, refEl) {
            if (!text) return 0;
            var cs = window.getComputedStyle(refEl);
            measurer.style.fontFamily = cs.fontFamily;
            measurer.style.fontSize = cs.fontSize;
            measurer.style.fontWeight = cs.fontWeight;
            measurer.style.letterSpacing = cs.letterSpacing;
            measurer.textContent = text;
            return measurer.getBoundingClientRect().width;
        }

        var columns = [];
        headerCells.forEach(function (th) {
            columns.push({
                th: th,
                isFlex: th.hasAttribute('data-flex-column'),
                maxWidth: 0
            });
        });

        columns.forEach(function (col) {
            if (col.isFlex) return;
            var forceNowrap = window.getComputedStyle(col.th).whiteSpace === 'nowrap';
            var lines = col.th.innerHTML.split(/<br\s*\/?>/i).map(function (s) {
                var tmp = document.createElement('div');
                tmp.innerHTML = s;
                return (tmp.textContent || '').trim();
            });
            var headerMax = 0;
            lines.forEach(function (line) {
                var chunks = forceNowrap ? [line] : line.split(/\s+/).filter(Boolean);
                chunks.forEach(function (chunk) {
                    var w = measure(chunk, col.th);
                    if (w > headerMax) headerMax = w;
                });
            });
            col.maxWidth = headerMax;
        });

        bodyRows.forEach(function (row) {
            var cells = row.children;
            for (var i = 0; i < cells.length && i < columns.length; i++) {
                if (columns[i].isFlex) continue;
                var text = (cells[i].textContent || '').trim();
                var w = measure(text, cells[i]);
                if (w > columns[i].maxWidth) columns[i].maxWidth = w;
            }
        });

        document.body.removeChild(measurer);

        var buffer = 14;
        var totalAuto = 0;
        columns.forEach(function (col) {
            if (!col.isFlex) {
                col.maxWidth += buffer;
                totalAuto += col.maxWidth;
            }
        });

        var availableWidth = table.parentElement.clientWidth || table.clientWidth;
        var flexCols = columns.filter(function (c) { return c.isFlex; });
        var minFlexWidth = availableWidth * 0.15;

        var remaining = availableWidth - totalAuto;
        if (flexCols.length && remaining < minFlexWidth) {
            var scale = (availableWidth - minFlexWidth) / totalAuto;
            if (scale > 0 && scale < 1) {
                columns.forEach(function (col) {
                    if (!col.isFlex) col.maxWidth *= scale;
                });
            }
            remaining = minFlexWidth;
        }

        columns.forEach(function (col) {
            var widthPx = col.isFlex
                ? remaining / (flexCols.length || 1)
                : col.maxWidth;
            var pct = (widthPx / availableWidth) * 100;
            col.th.style.width = pct + '%';
        });
    }

    function run() {
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(resizeItemTableColumns).catch(resizeItemTableColumns);
        } else {
            resizeItemTableColumns();
        }
    }

    if (document.readyState === 'complete') {
        run();
    } else {
        window.addEventListener('load', run);
    }
})();
</script>
</body>
</html>