<!DOCTYPE html>

<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Proforma Invoice Print  </title>
        
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <!-- bootstrap & fontawesome -->
<!--        <link rel="stylesheet" href="{{URL::to('/')}}/assets/css/bootstrap.min.css" />
        <link rel="stylesheet" href="{{URL::to('/')}}/assets/font-awesome/4.5.0/css/font-awesome.min.css" />-->
<style type="text/css">
    body{
        font-family:Verdana;
        font-size:12px;
    }
@media print {
    #buttons {
        display: none;
    }

    body {
        font-size: 10pt; /* Optimize font size for printing */
    }
}

 
    th {
    border: 1px solid black;
    border-collapse: collapse;
    border-style: dotted;
}
</style>
    </head>
    <body>
        <div style="width:21cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
        <table border="0" width="100%">
            @if($logo==1)
        <tr>
              
            
              <td  align="left" > <h2>{{$store->name}}</h2>
              <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{$store->address}} </pre></p></td>
              <!-- <td  align="right" >      <img src="http://68.183.92.8:3697/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo"></td> -->
                 <td  align="right" >  <img src="{{ config('app.asset_base_url') }}/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo"></td>
        
            </tr>
           
              @else
              <br>
              <br>
              <br>
              <br> 
              <br>
              @endif
              <tr>
                <td colspan="3" align="center"> <h2 style="text-align:center;">Sales Quotation</h2></td>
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
                        ->filter() // removes null/empty
                        ->unique()
                        ->toArray();

    // Step 3: Join as single string
    $deliveryLocationString = implode(', ', array_map('trim', $deliveryLocations));
@endphp
            <tr>
                <td>Customer: <strong>@foreach($results->customer as $cust) {{$cust->name}} @endforeach</strong></td><td>&nbsp;</td><td align="right">Invoice No : <strong>{{$results->invoice_no}}</strong></td>
            </tr>
            <tr>
                <td colspan="2">Address: <strong>@foreach($results->customer as $cust) {{$cust->address	}} @endforeach</strong></td><td align="right">Date : <strong>{{ date('d-M-Y', strtotime($results->in_date)) }}</strong></td>
            </tr>
            <tr>
                <td>TRN: <strong>@foreach($results->customer as $cust) {{$cust->trn}} @endforeach</strong></td><td>&nbsp;</td> @if($results->so_reference != null)<td align="right">Reference: <strong>
                    <!-- {{$results->so_reference}}  -->
                     {{
        collect(explode(',', trim($results->so_reference, ',')))
            ->filter()
            ->implode(',')
    }} 
                </strong></td> @else <td>&nbsp;</td>
            </tr>
           
           
            @endif
            <!-- <tr>
                <td colspan="3">Contact No: <strong>@foreach($results->customer as $cust) {{$cust->contact_number}} @endforeach</strong></td>
            </tr> -->
            
          
    <tr>
        <td colspan="2">  @if($deliveryLocationString != '') Delivery Location: <strong>{{ $deliveryLocationString }}</strong> @endif</td>
        <td align="right">@if($results->po_reference != null) PO: <strong>{{ $results->po_reference }}</strong>  @endif</td>
    </tr>
 <tr>
        <td align="left">@if($results->narration != null) Narration: <strong>{{ $results->narration }}</strong>  @endif</td>
    </tr>
         
            </table>
            <table border="0"  width="100%"  cellpadding="1" style="border-collapse: collapse;">
            <tr>
    <th style="border: 1px solid; width: 5%;">Sl No.</th>
    <th style="border: 1px solid; width: 60%; text-align: left;">Description</th>
   
    @if($storeSettings->barcode_in_invoice=='Yes')
    <th style="border: 1px solid; width: 6%; text-align: left;">Barcode</th>
    @endif
    <th style="border: 1px solid;  width: 5%;">Unit</th>
    <th style="border: 1px solid;  width: 3%;" >Qty</th>
    <th style="border: 1px solid;  width: 6%;">Rate</th>
    <th style="border: 1px solid;  width: 6%;">Rate Incl.<br>VAT</th>
    <th style="border: 1px solid;  width: 6%;">Amount</th>
    <th style="border: 1px solid;  width: 6%;">Taxable Value</th>
    <th style="border: 1px solid;  width: 6%;">VAT<br>Rate</th>
    <th style="border: 1px solid;  width: 6%;">VAT<br>Amount</th>
    <th style="border: 1px solid;  width: 6%;">Total Incl.<br>VAT</th>
</tr>
    <?php
        $totamt = 0;
        $rowCount = 10; // Total rows for A4 size
        $dataCount = count($results->detail); // Rows with data
    ?>
@foreach($results->detail as $key=>$detail)
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid; vertical-align: top;" align="center">{{$key+1}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid; vertical-align: top;" align="left">
            {{ $detail->product->name ?? 'N/A' }} <br>
            @if($detail->product_description != null) 
                ({{ $detail->product_description }}) 
            @endif
        </td>
        
        @if($storeSettings->barcode_in_invoice == 'Yes')
            @php
                $productDetail = \App\Models\ProductDetail::where('product_id', $detail->item_id)
                    ->where('unit', $detail->unit)
                    ->first();
            @endphp
            <td style="border-left: 1px solid; border-right: 1px solid;" align="left">
                {{ $productDetail ? $productDetail->barcode : '' }}
            </td>
        @endif
        
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">
            {{ $detail->unitData->name ?? 'N/A' }}
        </td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ $detail->quantity }}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->mrp, $currencyDecimals) }}</td>
        
        @if($results->if_vat == 0)
            <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->mrp, $currencyDecimals) }}</td>
        @else
            <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format(($detail->mrp * 0.05) + $detail->mrp, $currencyDecimals) }}</td>
        @endif
        
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->taxable, $currencyDecimals) }}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->taxable, $currencyDecimals) }}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">5 %</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->tax_amt, $currencyDecimals) }}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format($detail->amount, $currencyDecimals) }}</td>
    </tr>
@endforeach

@for($i = $dataCount + 1; $i <= $rowCount; $i++)
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">&nbsp;</td>
        @if($storeSettings->barcode_in_invoice=='Yes')
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        @endif
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
    </tr>
@endfor
<tr>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;"  align="left">&nbsp;</td>
        @if($storeSettings->barcode_in_invoice=='Yes')
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        @endif
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
    </tr>
</table>
<table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
    <tr>
        <td colspan="3" align="right">Total Before Vat: {{ number_format($results->total, $currencyDecimals) }} </td>
    </tr>
    @if(!empty($results->discount) && (float)$results->discount > 0)
    <tr>
        <td colspan="3" align="right">Discount: {{ number_format($results->discount, $currencyDecimals) }} </td>
    </tr>
    @endif
    <tr>
        <td colspan="3" align="right">Vat Amount: {{number_format($results->total_tax, $currencyDecimals)}}</td>
    </tr>
    @if(!empty($results->round_off) && (float)$results->round_off > 0)
    <tr>
        <td colspan="3" align="right">Round Off: {{$results->round_off}}</td>
    </tr>
    @endif
    <tr>
        <td colspan="3" align="right">Total After Vat: {{number_format($results->grand_total, $currencyDecimals)}}</td>
    </tr>
    <tr>
            <td colspan="3" align="left">
          Amount in Words: {{ $results->currency->currency ?? 'AED' }} {{ convertNumberToWords($results->grand_total) }} ONLY


            </td>
</tr>
@if($results->so_reference == null)
<tr>
            <td colspan="3" align="left">Van:@foreach($results->van as $va) {{$va->name}} @endforeach</td>
            </tr>
            @endif
            <tr>
            <td colspan="3" align="left">User:@foreach($results->user as $use) {{$use->name}} @endforeach</td>
            </tr>
            <tr>
            <td colspan="3" align="left"> <pre>{{$store->invoice_footer}}</pre> </td>
            </tr>
            <tr>
                <td>For {{ $store->invoice_company_name ?? $store->name }}</td>

                 <td colspan="2" align="right"> Goods Received in Good Condition <br> Customers Signature & Stamp</td>
            </tr>
</table>

        </div>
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
        0 => 'ZERO',
        1 => 'ONE',
        2 => 'TWO',
        3 => 'THREE',
        4 => 'FOUR',
        5 => 'FIVE',
        6 => 'SIX',
        7 => 'SEVEN',
        8 => 'EIGHT',
        9 => 'NINE',
        10 => 'TEN',
        11 => 'ELEVEN',
        12 => 'TWELVE',
        13 => 'THIRTEEN',
        14 => 'FOURTEEN',
        15 => 'FIFTEEN',
        16 => 'SIXTEEN',
        17 => 'SEVENTEEN',
        18 => 'EIGHTEEN',
        19 => 'NINETEEN',
        20 => 'TWENTY',
        30 => 'THIRTY',
        40 => 'FORTY',
        50 => 'FIFTY',
        60 => 'SIXTY',
        70 => 'SEVENTY',
        80 => 'EIGHTY',
        90 => 'NINETY',
        100 => 'HUNDRED',
        1000 => 'THOUSAND',
        1000000 => 'MILLION',
        1000000000 => 'BILLION',
    ];

    if (!is_numeric($number)) {
        return false;
    }

    // Handle negative numbers
    if ($number < 0) {
        return $negative . convertNumberToWords(abs($number));
    }

    $string = '';

    // Split integer and decimal parts
    $integerPart = floor($number);
    $decimalPart = round(($number - $integerPart) * 100);

    // Convert integer part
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

    // Add decimal part (fils)
    if ($decimalPart > 0) {
        $string .= $conjunction . convertNumberToWords($decimalPart) . $decimal;
    }

    return strtoupper($string);
}

@endphp

    </body>
 

</html>
