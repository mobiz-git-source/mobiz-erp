<!DOCTYPE html>

<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Employee Expense Print </title>
        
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
</style>
    </head>
    <body>
        <div style="width:21cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
 
<div class="header">
            <div>
                <h2>{{$store->name  ?? ''}}</h2>
               <p><pre style="font-size: 16px; font-family: Arial, sans-serif;">{{$store->address  ?? ''}} </pre></p>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo">
            </div>
        </div>
        <h2 style="text-align:center;">Employee Expense</h2>
            <table border="0" width="100%">
            <tr>
                
                <td>Employee: <strong>{{ $record->customer->name ?? '' }}</strong></td><td align="right">Invoice No : <strong>{{$record->invoice_no  ?? ''}}</strong></td>
            </tr>
            <tr>
                <td></td><td align="right">Date : <strong>{{ date('d-M-Y', strtotime($record->in_date  ?? '')) }}</strong></td>
            </tr>
           
           
         
            </table>
            <table border="0"  width="100%"  cellpadding="1" style="border-collapse: collapse;">
            <tr>
    <th style="border: 1px solid; width: 5%;">Sl No.</th>
    <th style="border: 1px solid; width: 60%; text-align: left;">Description</th>
    <th style="border: 1px solid;  width: 6%;">Amount</th>
    <th style="border: 1px solid;  width: 6%;">VAT<br>Amount</th>
    <th style="border: 1px solid;  width: 6%;">Total Incl.<br>VAT</th>
</tr>
    <?php
        $totamt = 0;
        $rowCount = 10; // Total rows for A4 size
        $dataCount = 1; // Rows with data
    ?>

    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">1</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">{{$record->accountHead->name  ?? ''}}</td>
      

   
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format( $record->amount,$currencyDecimals ?? 2) }}</td>
      
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($record->vat,$currencyDecimals ?? 2)}}</td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($record->total_amount,$currencyDecimals ?? 2)}}</td>
    </tr>

@for($i = $dataCount + 1; $i <= $rowCount; $i++)
    <tr>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="left">&nbsp;</td>
      
      
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
    </tr>
@endfor
<tr>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
       
     
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
        <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
         <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
    </tr>
</table>
<table border="0" width="100%" cellspacing="0" cellpadding="4" style="border-collapse: collapse;">
    <tr>
        <td colspan="3" align="right">Total Before Vat: {{ number_format($record->amount, $currencyDecimals ??2) }} </td>
    </tr>
 
    <tr>
        <td colspan="3" align="right">Vat Amount: {{number_format($record->vat,$currencyDecimals ?? 2)}}</td>
    </tr>
   
    <tr>
        <td colspan="3" align="right">Total After Vat: {{number_format($record->total_amount,$currencyDecimals ?? 2)}}</td>
    </tr>
    <tr>
            <td colspan="3" align="left">
            Amount in Words: AED {{ convertNumberToWords($record->total_amount) }} ONLY
            </td>
             
</tr>
 <tr>
       <td colspan="3" align="left">@if($record->narration != null) Narration:  {{$record->narration  ?? ''}} @endif</td>  
    </tr>

            <tr>
            <td colspan="3" align="left">User:{{ $record->user->name ?? '' }}</td>
            </tr>
            <tr>
            <td colspan="3" align="left"> <pre>{{$store->invoice_footer  ?? ''}}</pre> </td>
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
