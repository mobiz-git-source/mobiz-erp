<!DOCTYPE html>

<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Invoice Print  </title>
        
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
           
        <tr>
              
            
              <td  align="left" > <h2>{{$store->name}}</h2>
              <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{$store->address}} </pre></p></td>
              <td  align="right" >      <img src="{{ config('app.asset_base_url') }}/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo"></td>
            </tr>
           
            
              <tr>
                <td colspan="3" align="center"> <h2 style="text-align:center;">Purchase Return</h2></td>
</tr>

<tr>
    <td colspan="3"><hr></td>
</tr>
           
</table>

            <table border="0" width="100%">

            <tr>
                <td style="vertical-align:top;">Customer: <strong>@foreach($purchase->supplier as $cust) {{$cust->name}} @endforeach</strong></td><td style="vertical-align:top;">&nbsp;</td><td align="right" style="vertical-align:top; white-space:nowrap;">Invoice No : <strong>{{$purchase->invoice_no}}</strong></td>
            </tr>
            <tr>
                <td colspan="2" style="vertical-align:top;">Address: <strong>@foreach($purchase->supplier as $cust) {{$cust->address	}} @endforeach</strong></td><td align="right" style="vertical-align:top; white-space:nowrap;">Date : <strong>{{ sys_date($purchase->in_date) }}</strong></td>
            </tr>
            <tr>
                <td style="vertical-align:top;">TRN: <strong>@foreach($purchase->supplier as $cust) {{$cust->trn}} @endforeach</strong></td><td style="vertical-align:top;">&nbsp;</td><td align="right" style="vertical-align:top; white-space:nowrap;">Reference No : <strong>{{$purchase->ref_no}}</strong></td>
            </tr>

   

         
            </table>
            <table border="0"  width="100%"  cellpadding="1" style="border-collapse: collapse;">
            <tr>
    <th style="border: 1px solid; width: 5%;">Sl No.</th>
    <th style="border: 1px solid; width: 60%; text-align: left;">Description</th>
   
 
    <th style="border: 1px solid;  width: 5%;">Unit</th>
    <th style="border: 1px solid;  width: 3%; text-align: right;">Qty</th>
    <th style="border: 1px solid;  width: 6%; text-align: right;">Rate</th>
    <th style="border: 1px solid;  width: 6%; text-align: right;">Amount</th>

</tr>
    <?php
        $totamt = 0;
        $rowCount = 10; // Total rows for A4 size
        $dataCount = count($purchase->detail); // Rows with data
    ?>
  @foreach($purchase->detail as $key=>$detail)
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$key+1}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">
            {{$detail->name}}
            @if($detail->batch_code || $detail->expiry)
                <br><small>({{ trim(($detail->batch_code ?: '') . (($detail->batch_code && $detail->expiry) ? ', ' : '') . ($detail->expiry ? 'Exp: ' . sys_date($detail->expiry) : ''), ', ') }})</small>
            @endif
        </td>
        
  
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$detail->unit}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right">{{$detail->quantity}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="right">{{number_format($detail->rate,$currencyDecimals ?? 2)}}</td>

        <td style="border-left: 1px solid; border-right: 1px solid;" align="right">{{number_format($detail->amount,$currencyDecimals ??  2)}}</td>
    </tr>
@endforeach

@for($i = $dataCount + 1; $i <= $rowCount; $i++)
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">&nbsp;</td>
      
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>

    </tr>
@endfor
<tr>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;"  align="left">&nbsp;</td>
      
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>

    </tr>
</table>
<table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
<tr>
        <td colspan="3" align="right">Total: {{number_format($purchase->grand_total-$purchase->total_tax,$currencyDecimals ??  2)}}</td>
    </tr>
    <tr>
        <td colspan="3" align="right">Total  Vat: {{number_format($purchase->total_tax,$currencyDecimals ?? 22)}}</td>
    </tr>
    <tr>
        <td colspan="3" align="right">Total After Vat: {{number_format($purchase->grand_total,$currencyDecimals ??  2)}}</td>
    </tr>
   

            <tr>
            <td colspan="3" align="left">User:@foreach($purchase->user as $use) {{$use->name}} @endforeach</td>
            </tr>
              <tr>
            <td colspan="3" align="left">Narration:{{$purchase->narration}} </td>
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
