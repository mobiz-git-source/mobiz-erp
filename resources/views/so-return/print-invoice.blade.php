<!DOCTYPE html>

<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Invoice Print </title>
        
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
.container {
            width: 21cm;
            margin: 0 auto;
            padding: 1cm;
            border: 0px solid #000;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h3 {
            margin: 0;
        }
        .logo {
            text-align: right;
        }
        td.num { text-align: right; padding-right: 4px; white-space: nowrap; }
</style>
    </head>
    <body>
        {{-- Defined first: wrapped in function_exists() (prevents a fatal
             'cannot redeclare' if two prints render in one request), and
             conditional functions are not hoisted, so it must come before use. --}}
        @php
        if (!function_exists('convertNumberToWords')) {
        function convertNumberToWords($number, $decimals = 2) {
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
        return $negative . convertNumberToWords(abs($number), $decimals);
    }

    $string = '';

    // Split integer and decimal parts
    $integerPart = floor($number);
    // Sub-unit (fils) scale follows the currency's decimals: x100 for 2,
    // x1000 for 3. Previously always x100, so a 3-decimal currency printed
    // the wrong fils.
    $scale = pow(10, max(0, (int) $decimals));
    $decimalPart = (int) round(($number - $integerPart) * $scale);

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
}

@endphp
        <div style="width:21cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
        <!-- <table border="0" width="100%">
            @if($logo==1)
        <tr>
              
              <td colspan="3" align="center" >    <img src="http://68.183.92.8:3697/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;"></td>
            </tr>
           
                <tr>
              
                <td colspan="3" align="center" ><h3 style="margin:0" >{{$store->invoice_company_name}}</h3></td>
              </tr>

                   <tr>
                <td colspan="3" align="center" style="line-height: 15px">{{$store->address}}<br>{{$store->contact_number}}<br>TRN : {{$store->trn}}</td>
              </tr>
              @else
              <br>
              <br>
              <br>
              <br>
              <br>
              @endif
              <tr>
                <td colspan="3" align="center"><strong>Tax Credit Note</strong></td>
</tr>

<tr>
    <td><hr></td>
</tr>
           
</table> -->
<div class="header">
            <div>
                <h2>{{$store->name}}</h2>
               <p><pre style="font-size: 16px; font-family: Arial, sans-serif;">{{$store->address}} </pre></p>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo">
            </div>
        </div>
        <h2 style="text-align:center;">Tax Credit Note</h2>
            <table border="0" width="100%">
            <tr>
                
                <td>Customer: <strong>@foreach($results->customer as $cust) {{$cust->code}}|{{$cust->name}} @endforeach</strong></td><td>&nbsp;</td><td align="right">Invoice No : <strong>{{$results->invoice_no}}</strong></td>
            </tr>
            <tr>
                <td colspan="2">Address: <strong>@foreach($results->customer as $cust) {{$cust->address	}} @endforeach</strong></td><td align="right">Date : <strong>{{ sys_date($results->in_date) }}</strong></td>
            </tr>
            <tr>
                <td>TRN: <strong>@foreach($results->customer as $cust) {{$cust->trn}} @endforeach</strong></td><td>&nbsp;</td> @if($results->so_reference != null)<td align="right">Reference: <strong>{{$results->so_reference}} </strong></td> @else <td>&nbsp; @endif</td>
            </tr>
           
            <tr>
                <td colspan="2">@if($results->narration != null) Narration:  {{$results->narration}} @endif</td>  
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
    <th style="text-align: right; border: 1px solid;  width: 3%;" >Qty</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">Rate</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">Rate Incl.<br>VAT</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">Amount</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">Taxable Value</th>
    <th style="border: 1px solid;  width: 6%;">VAT<br>Rate</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">VAT<br>Amount</th>
    <th style="text-align: right; border: 1px solid;  width: 6%;">Total Incl.<br>VAT</th>
</tr>
    <?php
        $totamt = 0;
        $rowCount = 10; // Total rows for A4 size
        $dataCount = count($results->detail); // Rows with data
    ?>
  @foreach($results->detail as $key=>$detail)
    @php
        // VAT rate from the saved line itself (tax_amt / taxable) instead of
        // a hardcoded 5% - correct for 0%-rated items and No-VAT returns.
        $lineVatRate = ($results->if_vat == 0 || (float) $detail->taxable == 0)
            ? 0
            : round(((float) $detail->tax_amt / (float) $detail->taxable) * 100);
    @endphp
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$key+1}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">{{$detail->name}}</td>
        
        @if($storeSettings->barcode_in_invoice=='Yes')
        @php
        $productDetail = \App\Models\ProductDetail::where('product_id', $detail->item_id)
            ->where('unit', $detail->unit_id)
            ->where('store_id', $results->store_id)
            ->first();
    @endphp
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left"> {{ $productDetail ? $productDetail->barcode : '' }}</td>
        @endif
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$detail->unit}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{$detail->quantity}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{number_format($detail->mrp,  $currencyDecimals)}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{ number_format($detail->mrp * (1 + $lineVatRate / 100), $currencyDecimals) }}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{number_format($detail->taxable, $currencyDecimals)}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{number_format($detail->taxable, $currencyDecimals)}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ $lineVatRate }} %</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{number_format($detail->tax_amt, $currencyDecimals)}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right" class="num">{{number_format($detail->amount, $currencyDecimals)}}</td>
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
        <td colspan="2" align="right" style="width:85%;">Total Before Vat:</td>
        <td align="right" class="num" style="width:15%; min-width:2.5cm;">{{ number_format($results->total, $currencyDecimals) }}</td>
    </tr>
    @if(round((float) $results->discount, $currencyDecimals) != 0)
    <tr>
        @php $discInfo = discount_info($results, $currencyDecimals); @endphp
        <td colspan="2" align="right" style="width:85%;">{{ $discInfo['label'] }}:</td>
        <td align="right" class="num" style="width:15%; min-width:2.5cm;">{{ number_format($discInfo['amount'], $currencyDecimals) }}</td>
    </tr>
    @endif
    <tr>
        <td colspan="2" align="right" style="width:85%;">Vat Amount:</td>
        <td align="right" class="num" style="width:15%; min-width:2.5cm;">{{ number_format($results->total_tax, $currencyDecimals) }}</td>
    </tr>
    {{-- Was only shown when round_off > 0, so a NEGATIVE round-off (e.g.
         DR0174: -4.200) was silently hidden and the printed totals did not
         add up. Now shown whenever it is non-zero, with its sign. --}}
    @if(round((float) $results->round_off, $currencyDecimals) != 0)
    <tr>
        <td colspan="2" align="right" style="width:85%;">Round Off:</td>
        <td align="right" class="num" style="width:15%; min-width:2.5cm;">{{ number_format($results->round_off, $currencyDecimals) }}</td>
    </tr>
    @endif
    <tr>
        <td colspan="2" align="right" style="width:85%;"><strong>Total After Vat</strong>:</td>
        <td align="right" class="num" style="width:15%; min-width:2.5cm;"><strong>{{ number_format($results->grand_total, $currencyDecimals) }}</strong></td>
    </tr>
    <tr>
            <td colspan="3" align="left">
            Amount in Words: AED {{ convertNumberToWords(round((float) $results->grand_total, $currencyDecimals), $currencyDecimals) }} ONLY
            </td>
</tr>
@if($results->so_reference == null)

            @endif
            <tr>
            <td colspan="3" align="left">User:@foreach($results->user as $use) {{$use->name}} @endforeach</td>
            </tr>
            <tr>
            <td colspan="3" align="left"> <pre>{{$store->invoice_footer}}</pre> </td>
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


    </body>
 

</html>
