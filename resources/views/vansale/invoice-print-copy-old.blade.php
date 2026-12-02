<!DOCTYPE html>
<!--
To change this license header, choose License Headers in Project Properties.
To change this template file, choose Tools | Templates
and open the template in the editor.
-->
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Invoice Print</title>
        
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <!-- bootstrap & fontawesome -->
<!--        <link rel="stylesheet" href="{{URL::to('/')}}/assets/css/bootstrap.min.css" />
        <link rel="stylesheet" href="{{URL::to('/')}}/assets/font-awesome/4.5.0/css/font-awesome.min.css" />-->
<style type="text/css">
    body{
        font-family:Verdana;
        font-size:12px;
    }
    @media print{
        #buttons{
            display:none;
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
        <div style="width:16cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
        <table border="0" width="100%">
            @if($logo==1)
        <tr>
              
              <td colspan="3" align="center" ><img src="http://68.183.92.8:3697/uploads/store/{{$store->logo}}" width="50px" height="50px"></td>
            </tr>
           
                <tr>
              
                <td colspan="3" align="center" ><h3 style="margin:0" >{{$store->name}}</h3></td>
              </tr>

                   <tr>
                <td colspan="3" align="center" style="line-height: 15px">{{$store->address}}<br>{{$store->country}}<br>{{$store->contact_number}}<br>TRN : {{$store->trn}}</td>
              </tr>
              @else
              <br>
              <br>
              <br>
              <br>
              <br>
              @endif
              <tr>
    <td colspan="3" align="center"><strong>TAX INVOICE</strong></td>
</tr>

<tr>
    <td><hr></td>
</tr>
           
</table>

            <table border="0" width="100%">

                <td colspan="3" align="center"></td>
            </tr>
            <tr>
                <td>Customer: <strong>@foreach($results->customer as $cust) {{$cust->code}}|{{$cust->name}} @endforeach</strong></td><td>&nbsp;</td><td align="right">Invoice No : <strong>{{$results->invoice_no}}</strong></td>
            </tr>
            <tr>
                <td>Email: <strong>@foreach($results->customer as $cust) {{$cust->email}} @endforeach</strong></td><td>&nbsp;</td><td align="right">Date : <strong>{{ date('d/M/Y', strtotime($results->in_date)) }}</strong></td>
            </tr>
            <tr>
                <td colspan="3">Contact No: <strong>@foreach($results->customer as $cust) {{$cust->contact_number}} @endforeach</strong></td>
            </tr>
            <tr>
                <td colspan="3">TRN: <strong>@foreach($results->customer as $cust) {{$cust->trn}} @endforeach</strong></td>
            </tr>
            <tr> 
             <td colspan="3">
             <table border="0"  width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
    <tr>
    <th style="border-left: 1px solid; width: 5%;">Sl No.</th>
    <th style="border-left: 1px solid; width: 40%; text-align: left;">Description</th>
        <!-- <th style="border-left: 1px solid;">Unit</th> -->
        <th style="border-left: 1px solid;">Qty</th>
        <th style="border-left: 1px solid;">Rate</th>
        <th style="border-left: 1px solid;">Rate<br>Incl.Vat</th>
        <th style="border-left: 1px solid;">Amount</th>
        <th style="border-left: 1px solid;">Taxable<br>Value</th>
        <th style="border-left: 1px solid;">Vat<br>Rate</th>
        <th style="border-left: 1px solid;">Vat<br>Amount</th>
        <th style="border-left: 1px solid;">Total Incl<br>Vat</th>
        <!-- <th style="border-left: 1px solid;"></th> -->
    </tr>
    <?php
        $totamt = 0;
        $rowCount = 11; // Total rows for A4 size
        $dataCount = count($results->detail); // Rows with data
    ?>
    @foreach($results->detail as $key=>$detail)
        <tr>
            <td style="border-left: 1px solid;" align="center">{{$key+1}}</td>
            <td style="border-left: 1px solid;" align="left">{{$detail->name}}-{{$detail->unit}}</td>
            <td style="border-left: 1px solid;" align="center">{{$detail->quantity}}</td>
            <td style="border-left: 1px solid;" align="center">{{$detail->mrp}}</td>
            <td style="border-left: 1px solid;" align="center">{{($detail->mrp*0.05+$detail->mrp)}}</td>
            <td style="border-left: 1px solid;" align="center">{{$detail->taxable}}</td>
            <td style="border-left: 1px solid;" align="center">{{$detail->taxable}}</td>
            <td style="border-left: 1px solid;" align="center">5 %</td>
            <td style="border-left: 1px solid;" align="center">{{$detail->tax_amt}}</td>
            <td  style="border-left: 1px solid;" align="center">{{$detail->amount}}</td>
            <td style="border-left: 1px solid;"></td>
        </tr>
    @endforeach
    @for($i = $dataCount + 1; $i <= $rowCount; $i++)
        <tr>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="left">&nbsp;</td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;" align="center"></td>
            <td  style="border-left: 1px solid;" align="center"></td>
            <td style="border-left: 1px solid;"  align="center"></td>
            <td style="border-left: 1px solid;"  align="center"></td>
        </tr>

    @endfor
  
    <tr>
        <td colspan="9" style="border: 1px solid;"></td>
    </tr>

                   
                    </table>
                </td>
            </tr>
            
            <tr>
                <td border="0" colspan="3"  align="right">Total:{{$results->total}}</td>
            </tr>
           
            <tr>
            <td colspan="3" align="right">Vat:{{$results->total_tax}}</td>
            </tr>
            <tr>
            <td colspan="3" align="right">Round Off:{{$results->round_off}}</td>
            </tr>
            <tr>
            <td colspan="3" align="right">Grand Total:{{$results->grand_total}}</td>
            </tr>
            <td colspan="3" align="left">
            Amount in Words: AED {{ convertNumberToWords($results->grand_total) }} ONLY
    </td>
</tr>
            <tr>
            <td colspan="3" align="left">Van:@foreach($results->van as $va) {{$va->name}} @endforeach</td>
            </tr>
            <tr>
            <td colspan="3" align="left">Sales Executive:@foreach($results->user as $use) {{$use->name}} @endforeach</td>
            </tr>
            <tr>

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
