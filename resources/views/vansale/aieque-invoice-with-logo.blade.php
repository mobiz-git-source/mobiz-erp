<!DOCTYPE html> 
<html>     
    <head>         
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">         
        <title> Invoice Print </title>         
        <meta name="viewport" content="width=device-width, initial-scale=1.0">         
        
        <style type="text/css">
            body {
                font-family: Verdana;
                font-size: 12px;
                position: relative;
                margin: 0; 
                padding: 0;
                background: transparent;
            }
.uae-symbol {
    position: relative;
    display: inline-block;
    font-size: 16px;
    line-height: 1.5;
    height: 22px; /* Fixed height instead of relative */
    width: 15px;
    text-align: center;
}

.uae-symbol::before,
.uae-symbol::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    height: 1px;
    background: currentColor;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
    color-adjust: exact;
}

.uae-symbol::before {
    top: 10px; /* Fixed pixel position */
}

.uae-symbol::after {
    top: 12px; /* Fixed pixel position */
}

@media print {
    .uae-symbol {
        height: 23px !important;
        line-height: 23px !important;
    }
    
    .uae-symbol::before {
        top: 9px !important;
    }
    
    .uae-symbol::after {
        top: 13px !important;
    }
}
            
            @media print {
                #buttons {
                    display: none;
                }
                body {
                    font-size: 10pt;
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
            
            .numeric-cell {
                text-align: right !important;
                padding-right: 5px !important;
            }
            
            .quantity-cell {
                text-align: right !important;
                padding-right: 5px !important;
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
            .store-name {
    font-size: 18px;
    font-weight: bold;
    margin: 0 0 5px 0;
}
 .store-name_ar {
    font-size: 22px;
    font-weight: bold;
    margin: 0 0 5px 0;
}
            @page {
    size: A4;
    margin: 10mm;
}
.draft-watermark {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    font-size: 120px;
    color: rgba(200, 0, 0, 0.15);
    font-weight: bold;
    z-index: 0;
    pointer-events: none;
    white-space: nowrap;
}

@media print {
    .draft-watermark {
        color: rgba(200, 0, 0, 0.2) !important;
    }
}
        </style>
    </head>
    <body>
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
        
 @if($results->status == 1)
    <div class="draft-watermark">
        DRAFT
    </div>
@endif
        
        <!-- Main Content -->
        <div class="content-wrapper">
            <div style="width:21cm; padding:0.5cm; margin: 0 auto; border:solid 0px #304346">
<!-- Header Section with Logo Left and Address Right -->
<table border="0" width="100%">
    @if($logo==1)
        <tr>
            <td align="left" width="30%">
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
                     style="width: 5cm; height: 2cm; object-fit: contain;"
                     onerror="this.onerror=null; this.src='{{ asset('uploads/store/default.jpg') }}'"
                     alt="Logo">
            </td>
          <td style="vertical-align:top; text-align:right;">
<div style="
    margin-left:auto;
    text-align:left;
    display:inline-block;
    max-width:10cm;
    line-height:1.4;
    word-break:break-word;
">
        <h2 style="margin:0 0 5px 0; text-align: right;" class="store-name_ar">{{$store->name_ar}}</h2>
        <h2 style="margin:0 0 5px 0;" class="store-name">{{$store->name}}</h2>

        <div style="font-size:12px; font-family:Arial; text-align:left;">
            {!! nl2br(e($store->address)) !!}
        </div>
        @if(!empty($store->trn))
            <div style="margin-top:4px; font-size:12px;text-align:left;" >
                Email : {{$store->email}}
            </div>
        @endif
        @if(!empty($store->trn))
            <div style="margin-top:4px; font-size:12px; text-align:left;" >
                TRN : {{$store->trn}}
            </div>
        @endif
    </div>
</td>
        </tr>
    @else
        <br><br><br><br><br>
    @endif
                     
    <tr>
        <td colspan="3" align="center"><h2 style="text-align:center;">{{$store->invoice_heading}}</h2></td>
    </tr>
                     
    <tr>
        <td colspan="3"><hr></td>
    </tr>
</table>
                
                <table border="0" width="100%">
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
                    
                    <tr>
                        <td style="white-space: normal;">Customer: <strong>@foreach($results->customer as $cust) {{$cust->name}} @endforeach</strong></td>
                        <td>&nbsp;</td>
                        <td align="right" style="white-space: nowrap;">Invoice No: <strong>{{$results->invoice_no}}</strong></td>
                    </tr>
                    
                    <tr>
                        <td colspan="2" style="white-space: normal;">Address: <strong>@foreach($results->customer as $cust) {{$cust->address}} @endforeach</strong></td>
                        <td align="right" style="white-space: nowrap;">Date: <strong>{{ date('d-M-Y', strtotime($results->in_date)) }}</strong></td>
                    </tr>
                    
                    <tr>
                        <td>TRN: <strong>@foreach($results->customer as $cust) {{$cust->trn}} @endforeach</strong></td>
                        <td>&nbsp;</td>
                        @if($results->so_reference != null)
                            <td align="right">Reference: <strong>
                                {{
                                    collect(explode(',', trim($results->so_reference, ',')))
                                        ->filter()
                                        ->implode(',')
                                }}
                            </strong></td>
                        @else
                            <td>&nbsp;</td>
                        @endif
                    </tr>
                    
                    <tr>
                        <td colspan="2">
                            @if($deliveryLocationString != '')
                                Delivery Location: <strong>{{ $deliveryLocationString }}</strong>
                            @endif
                        </td>
                        <td align="right">
                            @if($results->po_reference != null)
                                PO: <strong>{{ $results->po_reference }}</strong>
                            @endif
                        </td>
                    </tr>
                    

                </table>
                
             <table border="0" width="100%" cellpadding="1" style="border-collapse: collapse;">
    <thead>
        <tr>
            <th style="border: 1px solid; width: 5%; text-align: center;">Sl No.</th>
            <th style="border: 1px solid; width: 60%; text-align: left;">Description</th>
            
            @if($storeSettings->barcode_in_invoice=='Yes')
                <th style="border: 1px solid; width: 6%; text-align: left;">Barcode</th>
            @endif 
            
            <th style="border: 1px solid; width: 3%; text-align: left;">Qty</th>
            <th style="border: 1px solid; width: 6%; text-align: left;">Rate</th>
            <th style="border: 1px solid; width: 6%; text-align: left;">Amount</th>
            <th style="border: 1px solid; width: 6%; text-align: left;">VAT<br>Rate</th>
            <th style="border: 1px solid; width: 6%; text-align: left;">VAT<br>Amount</th>
            <th style="border: 1px solid; width: 6%; text-align: left;">Total Incl.<br>VAT</th>
        </tr>
    </thead>
    
    <tbody>
    <?php
        $totalAmount = 0;
        $totalVat = 0;
        $totalTaxable = 0;
        $rowCount = 10;
        $dataCount = count($results->goodsoutdetail);
    ?>
    
    @foreach($results->goodsoutdetail as $key=>$goodsoutdetail)
        <?php
            // Get product tax percentage (same method as proforma)
            $productTaxPercentage = 0;
            
            // Check if product exists and has tax_percentage
            if ($goodsoutdetail->prodt && $goodsoutdetail->prodt->tax_percentage) {
                $productTaxPercentage = (float)$goodsoutdetail->prodt->tax_percentage;
            } 
            // If tax_percentage is not set but tax_id exists, get from tax table
            elseif ($goodsoutdetail->prodt && $goodsoutdetail->prodt->tax_id) {
                $tax = \App\Models\Tax::find($goodsoutdetail->prodt->tax_id);
                if ($tax) {
                    $productTaxPercentage = (float)$tax->percentage ?? 0;
                }
            }
            
            // Calculate VAT based on product's tax percentage
            $taxableValue = $goodsoutdetail->taxable ?? 0;
            $vatAmount = ($taxableValue * $productTaxPercentage) / 100;
            $totalInclVat = $taxableValue + $vatAmount;
            
            $totalAmount += $taxableValue;
            $totalVat += $vatAmount;
            $totalTaxable += $taxableValue;
        ?>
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
            
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="quantity-cell">{{$goodsoutdetail->quantity}}</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->mrp, $currencyDecimals)}}</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">{{number_format($goodsoutdetail->taxable, $currencyDecimals)}}</td>
            
            <!-- VAT Rate based on product -->
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">
                {{ number_format($productTaxPercentage, 0) }}%
            </td>
            
            <!-- VAT Amount based on product -->
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">
                {{ number_format($vatAmount, $currencyDecimals) }}
            </td>
            
            <!-- Total Incl VAT -->
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;" class="numeric-cell">
                {{ number_format($totalInclVat, $currencyDecimals) }}
            </td>
        </tr>
    @endforeach
    
    <!-- Fill remaining rows -->
    @for($i = $dataCount + 1; $i <= $rowCount; $i++)
        <tr>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: left;">&nbsp;</td>
            @if($storeSettings->barcode_in_invoice=='Yes')
                <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            @endif
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
        </tr>
    @endfor
    
    <!-- Bottom border row -->
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: left;">&nbsp;</td>
        @if($storeSettings->barcode_in_invoice=='Yes')
            <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        @endif
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
    </tr>
    </tbody>
</table>
                
                <!-- Summary Table -->
                <table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
                    <tr>
                        <td colspan="3" align="right">Taxable Amount: <span class="uae-symbol">D</span>{{ number_format($results->total, $currencyDecimals) }}</td>
                    </tr>
                    
                    @if(!empty($results->discount) && (float)$results->discount > 0)
                        <tr>
                            <td colspan="3" align="right">{{ discount_info($results, $currencyDecimals)['label'] }}:<span class="uae-symbol">D</span> {{ number_format($results->discount, $currencyDecimals) }}</td>
                        </tr>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="right">Vat Amount:<span class="uae-symbol">D</span> {{number_format($results->total_tax, $currencyDecimals)}}</td>
                    </tr>
                    
                    @if(!empty($results->round_off) && (float)$results->round_off > 0)
                        <tr>
                            <td colspan="3" align="right">Round Off:<span class="uae-symbol">D</span> {{$results->round_off}}</td>
                        </tr>
                    @endif
                    
                    <tr>
                        <td colspan="3" align="right">Total Amount:<span class="uae-symbol">D</span> {{number_format($results->grand_total, $currencyDecimals)}}</td>
                    </tr>
                    
                    <tr>
                        <td colspan="3" align="left">
                            Amount in Words: AED {{ convertNumberToWords($results->grand_total) }} ONLY
                        </td>
                    </tr>
                                        <tr>
                        <td align="left" colspan="3">
    @if(!empty($results->narration))
        Narration: <strong>{{ $results->narration }}</strong>
    
    @endif
</td>
                    </tr>
                    
                    <!-- <tr>
                        <td colspan="3" align="left">
                            Salesman:
                            @if(optional($results->cust?->routeassign?->user)->name)
                                {{ $results->cust->routeassign->user->name }}
                            @else
                                N/A
                            @endif
                        </td>
                    </tr>  -->
                    
          <!-- Bank Details Section -->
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
                <strong>Our Bank Details</strong><br><br>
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

<!-- Footer Section with 3 Columns -->
<tr>
    <td colspan="3">
        <table width="100%" style="margin-top: 20px; border-collapse: collapse;">
            
            <!-- Row 1 : QR Only -->
            <tr>
                <td width="33%" valign="top">
                    @if(!empty($store->qr))
                        <div style="margin-top: 10px;">
                            @php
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
                                 style="width: 2.5cm; height: auto;"
                                 onerror="this.onerror=null; this.src='{{ asset('uploads/store/default.jpg') }}'"
                                 alt="QR Code">
                        </div>
                    @endif
                </td>
                <td width="68%" valign="top" align="right">
        <div style="margin-top: 15px; font-size: 11px;">
            <strong>FOR AIEQUE TRADEMARK SERVICES L.L.C</strong>
        </div>
    </td>
                <td width="33%"></td>
            </tr>

            <!-- Row 2 : Payment Terms Full Width -->
          <!-- Payment Terms Section with Bold Formatting for *Text* -->
<!-- Payment Terms Section with Custom Bold Styling -->
<tr>
    <td colspan="3" style="padding-top: 10px; font-size: 11px; text-align: justify;">
        @php
            function formatPaymentTermsWithStyle($text) {
                if (empty($text)) {
                    return "We would appreciate it if the payment could be processed before the due date of 14 days from the date of this invoice.";
                }
                
                // Pattern to find text between *asterisks*
                $pattern = '/\*(.*?)\*/';
                
                // Replace with styled span
                $formattedText = preg_replace_callback($pattern, function($matches) {
                    return '<span style="font-weight: 2000; color: #000000;">' . $matches[1] . '</span>';
                }, $text);
                
                return $formattedText;
            }
            
            $paymentTerms = $store->invoice_footer ?? $results->narration ?? '';
            $formattedPaymentTerms = formatPaymentTermsWithStyle($paymentTerms);
        @endphp
        
       
        <span><b>{!! nl2br($formattedPaymentTerms) !!}</b></span>
    </td>
</tr>    
                <!-- Right Footer Column - Company Signature -->
               
            </tr>
        </table>
    </td>
</tr>

<!-- Computer Generated Note -->
<tr>
    <td colspan="3" style="padding-top: 20px; text-align: center; font-size: 10px; color: #666; border-top: 1px dotted #999;">
        This is a computer-generated document and does not require a physical signature.
    </td>
</tr>


                </table>
            </div>
        </div>
        
        <!-- Print/Close Buttons -->
        <div style="padding-left:18px" id="buttons">
            <button onclick="window.print(); return false">Print</button>
            @if(Request::get('destination'))
                <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false">Close</button>
            @else
                <button onclick="window.close(); return false">Close</button>
            @endif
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
document.title = "Invoice {{$results->invoice_no}}";
</script>
    </body>
</html>