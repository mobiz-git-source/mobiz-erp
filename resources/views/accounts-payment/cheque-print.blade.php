<!DOCTYPE html>
<html>
<head>
    <title>Cheque Print</title>
  <style>
    @page {
        size: letter landscape;
        margin: 0;
    }

    @media print {
        body {
            margin: 0;
            padding: 0;
        }

        .cheque-area {
            position: absolute;
            top: 5.42cm;  /* 205px */
            left: 2.78cm; /* 105px */
            width: 22.86cm; /* 9in */
            height: 10.16cm; /* 4in */
            background: none !important;
            max-height: 19cm; 
        }
    }

    
/* .cheque-area {
    top: 2cm;
    height: auto;
    max-height: 19cm; 
} */


    .cheque-area {
        width: 29.7cm;
        height: 21cm;
        position: absolute;
        top: 5.42cm;  
        left: 2.78cm;  
        background-size: 100% 100%;
        /* font-family: 'Arial', sans-serif; */
         max-height: 19cm; 
    }

    .field {
        position: absolute;
        font-size: 16px;
    }

    .date {
        top: 3.7cm;   /* 84px */
        left: 25.40cm; /* 830px */
    }

    .narration {
        top: 5.66cm;   /* 156px */
        left: 10cm;  /* 175px */
        width: 13.23cm; /* 500px */
    }

    .amount-words {
        top: 6.63cm;   /* 194px */
        left: 9cm;  /* 150px */
        width: 13cm; /* 600px */
        line-height: 1cm; /* 25px */
        word-break: break-word;
        white-space: normal;
    }

    .amount-number {
        top: 7.9cm;   /* 225px */
        left: 25.3cm; /* 830px */
    }
</style>


   
</head>
<body>
    <div class="cheque-area">
        <!-- Date -->
        <div class="field date">{{sys_date($payments->cheque_date) }}</div>

        <!-- Payee / narration -->
        <div class="field narration">@if($payments->payee_name)
    **{{ $payments->payee_name }}**
@else
    **{{ $payee->name ?? null }}**
@endif</div>

        <!-- Amount in words -->
        <div class="field amount-words">
        **{{ convertNumberToWords($payments->doc_amount) }} Only **
        </div>

        <!-- Amount in numbers -->
        <div class="field amount-number">
             **{{ number_format($payments->doc_amount, $currencyDecimals ) }}/-
        </div>
    </div>
  @php
        function convertNumberToWords($number) {
    $hyphen = '';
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
    <script>
      

        window.print();
        
    </script>
</body>
</html>
