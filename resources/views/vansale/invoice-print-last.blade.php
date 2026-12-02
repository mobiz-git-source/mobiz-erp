<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Invoice Print</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style type="text/css">
        body {
            font-family: Verdana;
            font-size: 12px;
        }

        @media print {
            #buttons {
                display: none;
            }

            @page {
                margin: 1.5in 0.2in 0.5in 0.1in; /* top right bottom left */
            }

            @page :first {
                margin-bottom: 2in; /* extra bottom margin for the first page */
            }

            @page :nth(2) {
                margin-top: 2in; /* Top margin for the second page */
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

        .full-width-line {
            position: absolute;
            width: 100%;
            height: 1px;
            background-color: #304346;
            margin: 0;
        }

        .page-bottom-line {
            position: absolute;
            bottom: 1in;
            width: 100%;
            height: 1px;
            background-color: #304346;
        }

        .page-top-line {
            position: absolute;
            top: 0.5in;
            width: 100%;
            height: 1px;
            background-color: #304346;
        }

    </style>
</head>
<body>
    <div style="width:21cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
        <table border="0" width="100%">
            <tr>
                <td colspan="3" align="center"><strong>TAX INVOICE</strong></td>
            </tr>

            <tr>
                <td><hr></td>
            </tr>
        </table>

        <table border="0" width="100%">
            <tr>
                <td>Customer: <strong>@foreach($results->customer as $cust) {{$cust->code}}|{{$cust->name}} @endforeach</strong></td><td>&nbsp;</td><td align="right">Invoice No : <strong>{{$results->invoice_no}}</strong></td>
            </tr>
            <tr>
                <td colspan="2">Address: <strong>@foreach($results->customer as $cust) {{$cust->address}} @endforeach</strong></td><td align="right">Date : <strong>{{ date('d/M/Y', strtotime($results->in_date)) }}</strong></td>
            </tr>
            <tr>
                <td>TRN: <strong>@foreach($results->customer as $cust) {{$cust->trn}} @endforeach</strong></td><td>&nbsp;</td>
                @if($results->so_reference != null)
                <td align="right">Reference: <strong>{{$results->so_reference}} </strong></td>
                @else
                <td>&nbsp;</td>
                @endif
            </tr>
        </table>

        <table border="0" width="100%" cellpadding="1" style="border-collapse: collapse;">
            <tr>
                <th style="border: 1px solid; width: 5%;">Sl No.</th>
                <th style="border: 1px solid; width: 60%; text-align: left;">Description</th>
                <th style="border: 1px solid; width: 5%;">Unit</th>
                <th style="border: 1px solid; width: 3%;">Qty</th>
                <th style="border: 1px solid; width: 6%;">Rate</th>
                <th style="border: 1px solid; width: 6%;">Rate Incl.<br>VAT</th>
                <th style="border: 1px solid; width: 6%;">Amount</th>
                <th style="border: 1px solid; width: 6%;">Taxable Value</th>
                <th style="border: 1px solid; width: 6%;">VAT<br>Rate</th>
                <th style="border: 1px solid; width: 6%;">VAT<br>Amount</th>
                <th style="border: 1px solid; width: 6%;">Total Incl.<br>VAT</th>
            </tr>

            <?php
                $totamt = 0;
                $rowCount = 10; // Total rows for A4 size
                $dataCount = count($results->detail); // Rows with data
            ?>

            @foreach($results->detail as $key=>$detail)
            <tr>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$key+1}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="left">{{$detail->name}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$detail->unit}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{$detail->quantity}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($detail->mrp, 2)}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{ number_format(($detail->mrp * 0.05) + $detail->mrp, 2) }}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($detail->taxable, 2)}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($detail->taxable, 2)}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">5 %</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($detail->tax_amt, 2)}}</td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center">{{number_format($detail->amount, 2)}}</td>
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
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
                <td style="border-left: 1px solid; border-right: 1px solid;" align="center"></td>
            </tr>
            @endfor

            <tr>
                <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="center"></td>
                <td style="border-left: 1px solid; border-right: 1px solid; border-bottom: 1px solid;" align="left">&nbsp;</td>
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

        <div class="full-width-line"></div>
        <div class="page-bottom-line"></div>
        <div class="page-top-line"></div>
    </div>
</body>
</html>
