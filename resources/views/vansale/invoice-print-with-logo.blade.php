<!DOCTYPE html> 
<html>     
    <head>         
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">         
        <title>{{ $results->invoice_no }}</title>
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

            /* On-screen preview: show the invoice as a white A4 "page"
               sitting on a light gray background, matching invoice-print
               (no-logo) - previously missing here entirely, which is why
               this view rendered as flat white instead of page-like. */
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

            /* Print / Close buttons - identical styling to invoice-print
               (no-logo) so both print views look uniform: one primary
               (Print) button, one secondary (Close) button. */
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
            #buttons button:first-child:hover {
                background-color: #1a252f;
            }

            #buttons button:last-child {
                background-color: #ffffff;
                color: #2c3e50;
                border-color: #cbd3da;
            }
            #buttons button:last-child:hover {
                background-color: #f0f2f4;
            }

            #buttons button:focus-visible {
                outline: 2px solid #4a90d9;
                outline-offset: 2px;
            }

            @media print {
                @page {
                    size: A4;
                    margin: 0.3cm;
                }
                #buttons {
                    display: none;
                }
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
                .watermark {
                    display: block !important;
                }

                
                .print-qr {
                    display: block !important;
                }
            }
            
            th {
                border: 1px solid black;
                border-collapse: collapse;
                border-style: dotted;
            }

            /* Item table columns are fixed-width so Chrome can't silently
               expand a column past its % to fit long numbers - that was
               what pushed the whole table (and everything below it) past
               the page edge in print. Anything that doesn't fit now wraps
               inside its own cell instead of stretching the table. */
            td, th {
                word-wrap: break-word;
                overflow-wrap: break-word;
            }
            
            .numeric-cell {
                text-align: right !important;
                padding-right: 5px !important;
                white-space: nowrap !important;
            }
            
            .quantity-cell {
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
            
            .print-qr {
                position: fixed;
                bottom: 20px;
                left: 20px;
                width: 2.5cm;
                height: 2.5cm;
                z-index: 0;
                display: none;
            }
            
            .content-wrapper {
                position: relative;
                z-index: 1;
            }
            
            .qr-display {
                margin-top: 10px;
                text-align: left;
            }
            
            .qr-display img {
                width: 2.5cm;
                height: auto;
                border: 1px solid #ccc;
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
        <!-- Watermark Logo -->
        @if(!empty($store->watermark_logo))
            <div class="watermark">
                @php
                    // Determine the correct image path
                    $watermarkPath = '';
                    
                    // Check if it's a valid filename (not a temporary path)
                    if (is_string($store->watermark_logo) && 
                        !str_contains($store->watermark_logo, 'tmp') &&
                        !str_contains($store->watermark_logo, 'xampp') &&
                        !str_contains($store->watermark_logo, '\\') &&
                        !str_contains($store->watermark_logo, ':')) {
                        
                        // Check if file exists locally first
                        if (file_exists(public_path('uploads/store/' . $store->watermark_logo))) {
                            $watermarkPath = asset('uploads/store/' . $store->watermark_logo);
                        } 
                        // Try with asset_base_url if configured
                        elseif (config('app.asset_base_url')) {
                            $watermarkPath = config('app.asset_base_url') . '/uploads/store/' . $store->watermark_logo;
                        }
                        // Fallback to default
                        else {
                            $watermarkPath = asset('uploads/store/default.jpg');
                        }
                    } else {
                        $watermarkPath = asset('uploads/store/default.jpg');
                    }
                @endphp
                
                <img src="{{ $watermarkPath }}"
                     style="width: 100%; height: auto;"
                     onerror="this.onerror=null; this.src='{{ asset('uploads/store/default.jpg') }}'"
                     alt="Watermark">
            </div>
        @endif
        
 
        
        <!-- Main Content -->
        <div class="content-wrapper">
            <div class="print-wrapper" style="margin: 0 auto; border:solid 0px #304346;">
                <table border="0" width="100%">
                    @if($logo==1)
                        <tr>
                            <td align="left">
                                @if(!empty($x['export']))<div style="font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#555">Supplier (Exporter)</div>@endif<h2>{{$store->name}}</h2>
                                <p><pre style="font-size: 12px; font-family: 'Nunito', Arial, sans-serif;">{{$store->address}}</pre></p>
                            </td>
                            <td align="right">
                                @php
                                    // Determine logo path
                                    $logoPath = '';
                                    if (is_string($store->logo) && 
                                        !str_contains($store->logo, 'tmp') &&
                                        !str_contains($store->logo, 'xampp') &&
                                        !str_contains($store->logo, '\\') &&
                                        !str_contains($store->logo, ':')) {
                                        
                                        if (file_exists(public_path('uploads/store/' . $store->logo))) {
                                            $logoPath = asset('uploads/store/' . $store->logo);
                                        } 
                                        elseif (config('app.asset_base_url')) {
                                            $logoPath = config('app.asset_base_url') . '/uploads/store/' . $store->logo;
                                        }
                                        else {
                                            $logoPath = asset('uploads/store/default.jpg');
                                        }
                                    } else {
                                        $logoPath = asset('uploads/store/default.jpg');
                                    }
                                @endphp
                                
                                <img src="{{ $logoPath }}"
                                     style="width: 5cm; height: 2cm;"
                                     onerror="this.onerror=null; this.src='{{ asset('uploads/store/default.jpg') }}'"
                                    alt="Logo">
                            </td>
                        </tr>
                    @else
                        <br><br><br><br><br>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="center"><h2 style="text-align:center;">{{$store->invoice_heading}}</h2>
                            @if(!empty($x['export']))<div style="text-align:center;font-size:12px;font-weight:700;margin-top:-6px">Zero-rated supply — export of goods outside the UAE (VAT 0%)</div>@endif</td>
                    </tr>
                    
                    <tr>
                        <td colspan="3"><hr></td>
                    </tr>
                </table>
                
  <table border="0" width="100%" style="table-layout: fixed;">
    <colgroup>
        <col style="width: 55%;">
        <col style="width: 10%;">
        <col style="width: 35%;">
    </colgroup>
    @php
        use App\Models\GoodsOutOrder;
        
        // Step 1: Get invoice numbers from so_reference (comma-separated string)
        $invoiceNos = explode(',', $results->so_reference);
        
        // Step 2: Fetch distinct delivery locations from GoodsOutOrder
        $deliveryLocations = GoodsOutOrder::whereIn('invoice_no', $invoiceNos)
                            ->pluck('delivery_location')
                            ->filter()
                            ->unique()
                            ->toArray();
        
        // Step 3: Join as single string
        $deliveryLocationString = implode(', ', array_map('trim', $deliveryLocations));
    @endphp
    
    <!-- Row 1: Customer, Address, TRN (Left) | Invoice No, Date, Reference (Right) -->
    <tr>
        @php
    $isEmployeeSale = ($results->sale_to === 'employee');

    if ($isEmployeeSale) {
        $partyLabel   = 'Employee';
        $partyName    = optional($results->employee)->name;
        $partyAddress = optional($results->employee)->address;
        $partyTrn     = null; // payroll has no TRN
    } else {
        $partyLabel   = !empty($x['export']) ? 'Recipient (Importer)' : 'Customer';   // (2026-11-18) UAE export invoice wording
        $partyName    = optional($results->customer->first())->name;
        $partyAddress = optional($results->customer->first())->address;
        $partyTrn     = optional($results->customer->first())->trn;
    }
@endphp

<td style="white-space: normal; word-break: break-word; overflow-wrap: anywhere; vertical-align: top;">
    {{ $partyLabel }}: <strong>{{ $partyName ?? '' }}</strong><br>
    Address: <strong>{{ $partyAddress ?? '' }}</strong>
    @if(!empty($x['country']))<br>Country: <strong>{{ $x['country'] }}</strong>@endif
    @if(!$isEmployeeSale && !empty($partyTrn))
        <br>TRN: <strong>{{ $partyTrn }}</strong>
    @endif
</td>
        <td>&nbsp;</td>
        <td align="right" style="white-space: nowrap; vertical-align: top;">
            Invoice No: <strong>{{$results->invoice_no}}</strong><br>
            Date: <strong>{{ date('d-M-Y', strtotime($results->in_date)) }}</strong><br>
            @if(!empty($x['supply']))Date of Supply: <strong>{{ date('d-M-Y', strtotime($x['supply'])) }}</strong><br>@endif
            @if(!empty($x['foreign']))Currency: <strong>{{ $x['code'] }}</strong><br>@endif
            @if($results->so_reference != null)
                Reference: <strong>{{ collect(explode(',', trim($results->so_reference, ',')))->filter()->implode(',') }}</strong>
            @endif
        </td>
    </tr>

   
<!-- Row 2: Delivery Location (Left) | PO (Right) -->
<tr>
    <td style="white-space: normal; word-break: break-word; overflow-wrap: anywhere; vertical-align: top;">
        @if($deliveryLocationString != '')
            Delivery Location: <strong>{{ $deliveryLocationString }}</strong>
        @endif
    </td>
    <td>&nbsp;</td>
    <td align="right" style="white-space: nowrap; vertical-align: top;">
        @if($results->po_reference != null)
            PO: <strong>{{ $results->po_reference }}</strong>
        @endif
    </td>
</tr>



<!-- Row 3: Narration -->
<tr>
    <td colspan="3" align="left" style="white-space: normal; word-break: break-word; overflow-wrap: anywhere;">
        @if($results->narration != null)
            Narration: <strong>{{ $results->narration }}</strong>
        @endif
    </td>
</tr>


</table>
                
                <!-- Items Table -->
                <table id="itemsTable" border="0" width="100%" cellpadding="1" style="border-collapse: collapse; table-layout: fixed;">
                    <thead>
                    <tr>
                        <th style="border: 1px solid; width: 3%; text-align: center;">Sl No.</th>
                        <th data-flex-column style="border: 1px solid; width: {{ $storeSettings->barcode_in_invoice=='Yes' ? '32' : '37' }}%; text-align: left;">Description</th>
                        
                        @if($storeSettings->barcode_in_invoice=='Yes')
                            <th style="border: 1px solid; width: 5%; text-align: left;">Barcode</th>
                        @endif 
                        
                        <th style="border: 1px solid; width: 4%; text-align: left;">Unit</th>
                        <th style="border: 1px solid; width: 4%; text-align: left;">Qty</th>
                        <th style="border: 1px solid; width: 7%; text-align: left;">Rate</th>
                        <th style="border: 1px solid; width: 7%; text-align: left;">Rate Incl.<br>VAT</th>
                        <th style="border: 1px solid; width: 8%; text-align: left;">Amount</th>
                        <th style="border: 1px solid; width: 8%; text-align: left;">Taxable Value</th>
                        <th style="border: 1px solid; width: 6%; text-align: left; white-space: nowrap;">VAT<br>Rate</th>
                        <th style="border: 1px solid; width: 8%; text-align: left;">VAT<br>Amount</th>
                        <th style="border: 1px solid; width: 8%; text-align: left;">Total Incl.<br>VAT</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php
                        $totamt = 0;
                        $rowCount = 10;
                        $dataCount = count($results->goodsoutdetail);
                    ?>
                    
                    @foreach($results->goodsoutdetail as $key=>$goodsoutdetail)
                        <tr>
                            <td style="border-left: 1px solid; border-right: 1px solid; vertical-align: top; text-align: center;">{{$key+1}}</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; vertical-align: top; text-align: left;">
                               {{$goodsoutdetail->prodt->name ?? '-'}}
 <br>
                                @if($goodsoutdetail->product_description!=null)
                                    ({{$goodsoutdetail->product_description}})
                                @endif
                            </td>
                            
                            @if($storeSettings->barcode_in_invoice=='Yes')
                                @php
                                    $productDetail = \App\Models\productDetail::where('product_id', $goodsoutdetail->item_id)
                                        ->where('unit', $goodsoutdetail->unit_id)
                                        ->first();
                                @endphp
                                <td style="border-left: 1px solid; border-right: 1px solid; text-align: left;">
                                   {{ $productDetail ? $productDetail->barcode : '' }}
                                </td>
                            @endif
                            
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">{{$goodsoutdetail->unitRel->name ?? '-'}}
</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="quantity-cell">{{$goodsoutdetail->quantity}}</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->mrp,  $currencyDecimals)}}</td>
                            
                         {{-- (2026-11-18) the VAT % actually charged on the line (0% when no VAT was charged, e.g. a zero-rated export) --}}
    <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{ number_format($goodsoutdetail->mrp * (1 + ($x['rateOf'])($goodsoutdetail) / 100), $currencyDecimals) }}</td>
                             
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->taxable,  $currencyDecimals)}}</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->taxable,  $currencyDecimals)}}</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">{{ ($x['rateOf'])($goodsoutdetail) }} %</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->tax_amt,  $currencyDecimals)}}</td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->amount,  $currencyDecimals)}}</td>
                        </tr>
                    @endforeach
                    
                    @for($i = $dataCount + 1; $i <= $rowCount; $i++)
                        <tr>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: left;">&nbsp;</td>
                            @if($storeSettings->barcode_in_invoice=='Yes')
                                <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;"></td>
                            @endif
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;"></td>
                        </tr>
                    @endfor
                    
                    <tr>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: left;">&nbsp;</td>
                        @if($storeSettings->barcode_in_invoice=='Yes')
                            <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;"></td>
                        @endif
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;"></td>
                    </tr>
                    </tbody>
                </table>
                
                <!-- Summary Table -->
                <table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
                    <tr>
                        <td colspan="3" align="right">Total Before Vat{{ !empty($x['foreign']) ? ' (' . $x['code'] . ')' : '' }}: {{ number_format($results->total, $currencyDecimals) }}</td>
                    </tr>
                    
                    @if(!empty($results->discount) && (float)$results->discount > 0)
                        <tr>
                            <td colspan="3" align="right">{{ discount_info($results, $currencyDecimals)['label'] }}: {{ number_format($results->discount, $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" align="right">Taxable Amount: {{ number_format($results->total - $results->discount, $currencyDecimals) }}</td>
                        </tr>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="right">Vat Amount{{ !empty($x['export']) ? ' (0% zero-rated export)' : '' }}{{ !empty($x['foreign']) ? ' (' . $x['code'] . ')' : '' }}: {{number_format($results->total_tax, $currencyDecimals)}}</td>
                    </tr>
                    
                    @if(!empty($results->round_off) && (float)$results->round_off != 0)
                        <tr>
                            <td colspan="3" align="right">Round Off: {{ number_format($results->round_off, $currencyDecimals) }}</td>
                        </tr>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="right">Total {{ !empty($x['export']) ? 'Amount Payable' : 'After Vat' }}{{ !empty($x['foreign']) ? ' (' . $x['code'] . ')' : '' }}: {{number_format($results->grand_total, $currencyDecimals)}}</td>
                    </tr>
                    @if(!empty($x['foreign']))
                    {{-- (2026-11-18) UAE: an invoice in a foreign currency shows the VAT and the total in AED and the rate used --}}
                    <tr><td colspan="3" align="right">Vat Amount ({{ $x['base'] }}): {{ number_format($x['baseTax'], $x['baseDec']) }}</td></tr>
                    <tr><td colspan="3" align="right">Total Amount ({{ $x['base'] }}): {{ number_format($x['baseGrand'], $x['baseDec']) }}
                        <span style="font-size:11px">(1 {{ $x['code'] }} = {{ rtrim(rtrim(number_format($x['rate'], 6, '.', ''), '0'), '.') }} {{ $x['base'] }})</span></td></tr>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="left">
                            Amount in Words: {{ $x['code'] ?? 'AED' }} {{ convertNumberToWords($results->grand_total) }} ONLY
                            @if(!empty($x['ship']))
                            {{-- (2026-11-18) export & shipping details --}}
                            <div style="margin-top:8px"><strong>Export &amp; Shipping Details</strong><br>
                                @foreach($x['ship'] as $sk => $sv){{ $sk }}: <strong>{{ $sv }}</strong>@if(!$loop->last) &nbsp;·&nbsp; @endif @endforeach
                            </div>
                            @endif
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
            // Get bank details - priority: goodsout bank_id > default bank
            $bankDetails = null;
            if (!empty($results->bank_id)) {
                // Get bank from goodsout bank_id
                $bankDetails = \App\Models\BankMaster::find($results->bank_id);
            }
            
            // If no bank from goodsout or not found, use default bank
            if (!$bankDetails && $defaultBank) {
                $bankDetails = $defaultBank;
            }
        @endphp

        @if($bankDetails)
            <div style="margin-top:15px; font-size:12px;">
                Our Bank Details<br><br>
                Account Name: {{$store->name}}<br>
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
                            {{$store->invoice_company_name}}
                            <br><br>
                            
                            <!-- QR Display in content area (visible on screen) -->
                            @if(!empty($store->qr))
                                <div class="qr-display">
                                    @php
                                        // Determine the correct QR image path using same method as others
                                        $qrPath = '';
                                        
                                        if (is_string($store->qr) && 
                                            !str_contains($store->qr, 'tmp') &&
                                            !str_contains($store->qr, 'xampp') &&
                                            !str_contains($store->qr, '\\') &&
                                            !str_contains($store->qr, ':')) {
                                            
                                            if (file_exists(public_path('uploads/store/' . $store->qr))) {
                                                $qrPath = asset('uploads/store/' . $store->qr);
                                            } 
                                            elseif (config('app.asset_base_url')) {
                                                $qrPath = config('app.asset_base_url') . '/uploads/store/' . $store->qr;
                                            }
                                            else {
                                                $qrPath = asset('uploads/store/default.jpg');
                                            }
                                        } else {
                                            $qrPath = asset('uploads/store/default.jpg');
                                        }
                                    @endphp
                                    
                                    <img src="{{ $qrPath }}"
                                         onerror="this.onerror=null; this.src='{{ asset('uploads/store/default.jpg') }}'"
                                         alt="QR Code">
                                </div>
                            @endif
                        </td>
                        
                        <td colspan="2" align="right" valign="top">
                            Goods Received in Good Condition <br>
                            Customers Signature & Stamp
                        </td>
                    </tr>
                   <tr>
    <td colspan="3" style="padding-top:15px; text-align:center; font-size:11px; ">
        This is a computer-generated document and does not require a physical signature.
    </td>
</tr>

                </table>

        <!-- Print/Close Buttons -->
        <div id="buttons">
            <button onclick="window.print(); return false">Print</button>
            @if(Request::get('destination'))
                <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false">Close</button>
            @else
                <button onclick="window.close(); return false">Close</button>
            @endif
        </div>
            </div>
        </div>
        
        @php
            function convertNumberToWords($number) {
                $hyphen = '-';
                $conjunction = ' AND ';
                $separator = ', ';
                $negative = 'NEGATIVE ';
                $decimal = ' FILS ';
                $dictionary = [
                    0 => 'ZERO', 1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR',
                    5 => 'FIVE', 6 => 'SIX', 7 => 'SEVEN', 8 => 'EIGHT', 9 => 'NINE',
                    10 => 'TEN', 11 => 'ELEVEN', 12 => 'TWELVE', 13 => 'THIRTEEN',
                    14 => 'FOURTEEN', 15 => 'FIFTEEN', 16 => 'SIXTEEN', 17 => 'SEVENTEEN',
                    18 => 'EIGHTEEN', 19 => 'NINETEEN', 20 => 'TWENTY', 30 => 'THIRTY',
                    40 => 'FORTY', 50 => 'FIFTY', 60 => 'SIXTY', 70 => 'SEVENTY',
                    80 => 'EIGHTY', 90 => 'NINETY', 100 => 'HUNDRED', 1000 => 'THOUSAND',
                    1000000 => 'MILLION', 1000000000 => 'BILLION',
                ];
                
                if (!is_numeric($number)) {
                    return false;
                }
                
                if ($number < 0) {
                    return $negative . convertNumberToWords(abs($number));
                }
                
                $string = '';
                $integerPart = floor($number);
                $decimalPart = round(($number - $integerPart) * 100);
                
                if ($integerPart < 21) {
                    $string = $dictionary[$integerPart];
                } elseif ($integerPart < 100) {
                    $tens = ((int) ($integerPart / 10)) * 10;
                    $units = $integerPart % 10;
                    $string = $dictionary[$tens];
                    if ($units) {
                        $string .= $hyphen . $dictionary[$units];
                    }
                } elseif ($integerPart < 1000) {
                    $hundreds = (int) ($integerPart / 100);
                    $remainder = $integerPart % 100;
                    $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
                    if ($remainder) {
                        $string .= $conjunction . convertNumberToWords($remainder);
                    }
                } else {
                    foreach ([1000000000 => 'BILLION', 1000000 => 'MILLION', 1000 => 'THOUSAND'] as $value => $word) {
                        if ($integerPart >= $value) {
                            $numValue = (int) ($integerPart / $value);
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
                
                if ($decimalPart > 0) {
                    $string .= $conjunction . convertNumberToWords($decimalPart) . $decimal;
                }
                
                return strtoupper($string);
            }
        @endphp

        <script>
        /*
         * Dynamically size the item table's columns to fit their actual content
         * for THIS invoice, instead of using one fixed set of percentages for
         * every invoice. Numeric columns (Rate, Amount, VAT Amount, etc.) get
         * exactly as much room as their widest value needs - never more, never
         * less - so they never overflow/overlap, and never waste blank space
         * either. Description absorbs whatever width is left over and is the
         * only column allowed to wrap onto multiple lines.
         *
         * Runs once when the page finishes loading (and web fonts are ready,
         * so measurements use the real print font, not a fallback). If it
         * can't run for any reason, the hand-set percentages already on each
         * <th> remain as a safe fallback.
         */
        (function () {
            function resizeItemTableColumns() {
                var table = document.getElementById('itemsTable');
                if (!table) return;

                var headerCells = table.querySelectorAll('thead th');
                if (!headerCells.length) {
                    var firstRow = table.querySelector('tr');
                    if (!firstRow) return;
                    headerCells = firstRow.querySelectorAll('th');
                }
                if (!headerCells.length) return;

                var bodyRows = table.querySelectorAll('tbody tr');
                if (!bodyRows.length) {
                    var allRows = table.querySelectorAll('tr');
                    bodyRows = Array.prototype.slice.call(allRows, 1);
                }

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

                // Header labels may contain an intentional <br> (e.g. "VAT<br>Rate")
                // meant to sit on two lines - measure each line separately so we
                // don't ask for room to fit both words on one line. Beyond that,
                // a header is only forced onto one line if it's explicitly marked
                // white-space:nowrap (e.g. "VAT Rate"); otherwise it can wrap
                // naturally at word boundaries, so the true minimum it needs is
                // just its single widest WORD - not the whole phrase unbroken.
                // Without this, a header like "Taxable Value" or "Rate Incl."
                // would force its column much wider than the actual data ever
                // needs, stealing space Description could have used instead.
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

                var buffer = 14; // px, covers cell padding + border safety margin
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
                    // Numeric content alone needs almost the whole row width.
                    // Guarantee Description still gets a sane minimum by
                    // scaling the other columns down proportionally rather
                    // than letting Description collapse to nothing.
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