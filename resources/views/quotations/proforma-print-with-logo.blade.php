<!DOCTYPE html> 
<html>     
    <head>         
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">         
        <title> Quotation Print </title>         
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
        <td colspan="3" align="center"><h2 style="text-align:center;">Proforma Invoice</h2></td>
    </tr>
                     
    <tr>
        <td colspan="3"><hr></td>
    </tr>
</table>
                <table border="0" width="100%">
                    <tr>
                        <td style="white-space: normal;">Customer: <strong>{{$results->customer->name ?? '-'}}</strong></td>
                        <td>&nbsp;</td>
                        <td align="right" style="white-space: nowrap;">Invoice No: <strong>{{$results->quotation_no ?? '-'}}</strong></td>
                    </tr>
                    
                    <tr>
                        <td colspan="2" style="white-space: normal;">Address: <strong>{{$results->customer->address ?? '-'}}</strong></td>
                        <td align="right" style="white-space: nowrap;">Date: <strong>{{ date('d-M-Y', strtotime($results->date ?? now())) }}</strong></td>
                    </tr>
                    
                    <tr>
                        <td>TRN: <strong>{{$results->customer->trn ?? '-'}}</strong></td>
                        <td>&nbsp;</td>
                        @if($results->reference_no != null)
                            <td align="right">Reference: <strong>{{ $results->reference_no }}</strong></td>
                        @else
                            <td>&nbsp;</td>
                        @endif
                    </tr>
                    
                    @if($results->contactPerson && $results->contactPerson->name)
                    <tr>
                        <!-- <td colspan="2">
                            Contact Person: <strong>{{ $results->contactPerson->name }}</strong>
                            @if($results->contactPerson->phone)
                                ({{ $results->contactPerson->phone }})
                            @endif
                        </td> -->
                        <td align="right">
                            @if($results->po_no != null)
                                PO: <strong>{{ $results->po_no }}</strong>
                            @endif
                        </td>
                    </tr>
                    @endif
                    
                    @if($results->remarks != null)
                    <tr>
                        <td align="left" colspan="3">
                            Remarks: <strong>{{ $results->remarks }}</strong>
                        </td>
                    </tr>
                    @endif
                </table>
                
                <!-- Items Table -->
             <table border="0" width="100%" cellpadding="1" style="border-collapse: collapse;">
    <tr>
        <th style="border: 1px solid; width: 5%; text-align: center;">Sl No.</th>
        <th style="border: 1px solid; width: 30%; text-align: left;">Description</th>
        <th style="border: 1px solid; width: 3%; text-align: right;">Qty</th>
        <th style="border: 1px solid; width: 6%; text-align: right;">Rate</th>
        <th style="border: 1px solid; width: 6%; text-align: right;">Amount</th>
        <th style="border: 1px solid; width: 6%; text-align: center;">VAT<br>Rate</th>
        <th style="border: 1px solid; width: 6%; text-align: right;">VAT<br>Amount</th>
        <th style="border: 1px solid; width: 6%; text-align: right;">Total Incl.<br>VAT</th>
    </tr>
    
    <?php
        $totalAmount = 0;
        $rowCount = 10;
        $dataCount = count($results->quotationDetails ?? []);
        $totalVat = 0;
        $totalTaxable = 0;
        $slNo = 1;
    ?>
    
    @foreach($results->quotationDetails ?? [] as $key=>$detail)
        <?php
            // Get product tax percentage
            $productTaxPercentage = 0;
            if ($detail->product && $detail->product->tax_percentage) {
                $productTaxPercentage = (float)$detail->product->tax_percentage;
            } elseif ($detail->product && $detail->product->tax_id) {
                // If tax_id exists but tax_percentage is not set, get from tax table
                $tax = \App\Models\Tax::find($detail->product->tax_id);
                if ($tax) {
                    $productTaxPercentage = (float)$tax->percentage ?? 0;
                }
            }
            
            // Calculate VAT values for main product
            $vatRate = $productTaxPercentage; // Use product's tax percentage
            $taxableValue = $detail->total ?? 0;
          $vatAmount = $detail->tax ?? 0;
$totalInclVat = $detail->total_amount ?? 0;

$vatRate = 0;
if (($detail->total ?? 0) > 0 && $vatAmount > 0) {
    $vatRate = ($vatAmount / $detail->total) * 100;
}
            
            $totalAmount += $detail->total ?? 0;
            $totalVat += $vatAmount;
            $totalTaxable += $taxableValue;
        ?>
        
        @if($detail->quotationActivities && count($detail->quotationActivities) > 0)
            <!-- Display each activity row -->
            @foreach($detail->quotationActivities as $activity)
             @if(($activity->amount ?? 0) > 0)
                <?php
                    // Get activity product tax percentage
                    $activityProductTaxPercentage = 0;
                    if ($activity->activity && $activity->activity->product && $activity->activity->product->tax_percentage) {
                        $activityProductTaxPercentage = (float)$activity->activity->product->tax_percentage;
                    } elseif ($activity->activity && $activity->activity->product && $activity->activity->product->tax_id) {
                        // If tax_id exists but tax_percentage is not set, get from tax table
                        $tax = \App\Models\Tax::find($activity->activity->product->tax_id);
                        if ($tax) {
                            $activityProductTaxPercentage = (float)$tax->percentage ?? 0;
                        }
                    }
                    
      $activityAmount = $activity->amount ?? 0;
$activityVat = $activity->tax ?? 0;
$activityTotalInclVat = $activity->total_amount ?? 0;

// VAT Rate logic
$activityVatRate = 0;
if ($activityVat > 0 && $activityAmount > 0) {
    $activityVatRate = ($activityVat / $activityAmount) * 100;
}
                    
                  $totalAmount += $activityAmount;
$totalVat += $activityVat;
$totalTaxable += $activityAmount;
                ?>
                <tr>
                    <td style="border-left:1px solid;border-right:1px solid;text-align:center">
                        {{$slNo++}}
                    </td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:left">
                        {{ $activity->activity->product->name ?? '' }}
                        
                        @php
                            $trademark = $detail->trademark->trademark ?? '';
                            $class = $detail->class->name ?? '';
                            $country = $detail->country->name ?? '';
                            $description = optional($activity->activity)->prerequisites ?? '';
                            
                            $extraDetails = collect([$trademark, $class, $country])
                                            ->filter()
                                            ->implode(', ');
                        @endphp
                        
                        @if($description || $extraDetails)
                            <br> 
                            (
                            {{ $description }}
                            @if($extraDetails)
                                - {{ $extraDetails }}
                            @endif
                            )
                        @endif
                    </td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                        1
                    </td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                        {{ number_format($activityAmount,$currencyDecimals ??2) }}
                    </td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                        {{ number_format($activityAmount,$currencyDecimals ??2) }}
                    </td>
                    
                  <td style="text-align:center">
    @if($activityVat > 0)
        {{ number_format($activityVatRate, 0) }}%
    @else
        0%
    @endif
</td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                           {{ number_format($activityVat,$currencyDecimals ?? 2) }}

                    </td>
                    
                    <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
    {{ number_format($activityTotalInclVat,$currencyDecimals ?? 2) }}
                    </td>
                </tr>
                 @endif
            @endforeach
        @else
            <!-- If no activities, show main product -->
            <tr>
                <td style="border-left:1px solid;border-right:1px solid;text-align:center">
                    {{$slNo++}}
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:left">
                    {{ $detail->product->name ?? '' }}
                    
                    @php
                        $trademark = $detail->trademark->trademark ?? '';
                        $class = $detail->class->name ?? '';
                        $country = $detail->country->name ?? '';
                        $description = $detail->description ?? '';
                        
                        $extraDetails = collect([$trademark, $class, $country])
                                        ->filter()
                                        ->implode(', ');
                    @endphp
                    
                    @if($description || $extraDetails)
                        <br> 
                        (
                        {{ $description }}
                        @if($extraDetails)
                            - {{ $extraDetails }}
                        @endif
                        )
                    @endif
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                    {{ $detail->qty ?? 1 }}
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                    {{ number_format($detail->price ?? 0,$currencyDecimals ??2) }}
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                    {{ number_format($detail->total ?? 0,$currencyDecimals ??2) }}
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:center">
                    @if($vatRate > 0)
                        {{ number_format($vatRate, 0) }}%
                    @else
                        0%
                    @endif
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                    @if($vatRate > 0)
                        {{ number_format($vatAmount,$currencyDecimals ??2) }}
                    @else
                        0.00
                    @endif
                </td>
                
                <td style="border-left:1px solid;border-right:1px solid;text-align:right" class="numeric-cell">
                    {{ number_format($totalInclVat,$currencyDecimals ??2) }}
                </td>
            </tr>
        @endif
    @endforeach
    
    <!-- Fill remaining rows -->
    @for($i = $slNo; $i <= $rowCount; $i++)
        <tr>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: left;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: center;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
            <td style="border-left: 1px solid; border-right: 1px solid; text-align: right;">&nbsp;</td>
        </tr>
    @endfor
    
    <!-- Bottom border row -->
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: left;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: center;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid; text-align: right;">&nbsp;</td>
    </tr>
</table>

<!-- Summary Table -->
<table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
    @if(!empty($results->discount) && (float)$results->discount > 0)
        <tr>
            <td colspan="3" align="right">Subtotal:<span class="uae-symbol">D</span> {{ number_format($totalAmount,$currencyDecimals ?? 2) }}</td>
        </tr>
        <tr>
            <td colspan="3" align="right">Discount:<span class="uae-symbol">D</span> {{ number_format($results->discount,$currencyDecimals ?? 2) }}</td>
        </tr>
    @endif
    
    <tr>
        <td colspan="3" align="right">
            Taxable Amount:<span class="uae-symbol">D</span> {{ number_format($totalTaxable, $currencyDecimals ??2) }}
        </td>
    </tr>
    
    <tr>
        <td colspan="3" align="right">
            VAT Amount:<span class="uae-symbol">D</span> {{ number_format($totalVat, $currencyDecimals ??2) }}
        </td>
    </tr>
    
    <tr>
        <td colspan="3" align="right">
            Total Amount:<span class="uae-symbol">D</span> {{ number_format($totalTaxable + $totalVat, $currencyDecimals ??2) }}
        </td>
    </tr>
    
    @if($results->valid_till != null)
        <tr>
            <td colspan="3" align="left">
                Valid Till: <strong>{{ date('d-M-Y', strtotime($results->valid_till)) }}</strong>
            </td>
        </tr>
    @endif
    
    <tr>
        <td colspan="3" align="left">
            Amount in Words: AED {{ convertNumberToWords($totalTaxable + $totalVat) }} ONLY
        </td>
    </tr>
    
    <tr>
        <td align="left" colspan="3">
            @if(!empty($results->narration))
                Narration: <strong>{{ $results->narration }}</strong>
            @endif
        </td>
    </tr>
    
    <tr>
        <td colspan="3" align="left">
            @php
                // Get bank details - priority: quotation bank_id > default bank
                $bankDetails = null;
                if (!empty($results->bank_id)) {
                    // Get bank from quotation bank_id
                    $bankDetails = \App\Models\BankMaster::find($results->bank_id);
                }
                
                // If no bank from quotation or not found, use default bank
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
                    <td width="33%">&nbsp;</td>
                </tr>
                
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
            </table>
        </td>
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
    </body>
</html>