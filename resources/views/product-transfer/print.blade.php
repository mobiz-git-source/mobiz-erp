<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Stock Transfer</title>
    <style>


#buttons button {
        background-color: #4CAF50;   /* Green background */
        border: none;                /* Remove default border */
        color: white;                /* White text */
        padding: 8px 16px;           /* Spacing */
                        /* Small gap between buttons */
        font-size: 13px;
        border-radius: 5px;          /* Rounded corners */
        cursor: pointer;             /* Pointer on hover */
        transition: 0.3s;            /* Smooth hover effect */
    }

    #buttons .print-btn {
        background-color: #2196F3;   /* Blue */
    }
   

    #buttons .excel-btn {
        background-color: #0e9868ff;   /* Orange */
    }
   

    #buttons .close-btn {
        background-color: #f44336;   /* Red */
    }
   
        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 21cm;
            margin: 0 auto;
            padding: 1cm;
            border: 0px solid #000;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.5cm;
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
            text-align: center;
        }
        .title {
            background-color: #ddd;
            font-weight: bold;
        }
        #buttons {
            margin-top: 10px;
        }

        /* 🔹 Hide buttons only in print */
        @media print {
            #buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
<div style="width:21cm;height:29.7cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
    <div class="container">

        <div style="padding-left:610px" id="buttons">
            <button onclick="window.print(); return false" class="print-btn">Print</button>
            <button onclick="exportToExcel('stockTable')" class="excel-btn">Export to Excel</button>
        </div>

        <h2 style="text-align:center;">Stock Transfer</h2>
        <table>
            <tr>
                <td style="text-align:left;">Reference No: {{ $bom->invoice_no }}</td>
                <td style="text-align:left;">From: {{ $bom->fromLocation->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="text-align:left;">Date: {{ $bom->in_date }}</td>
                <td style="text-align:left;">To: {{ $bom->toLocation->name ?? '-' }}</td>
            </tr>

            @if($bom->narration)
            <tr>
                <td colspan="2" style="text-align:left;">Narration: {{ $bom->narration }}</td>
            </tr>
            @endif
        </table>

        <table id="stockTable">
            <tr class="title">
                <th style="text-align:center;">S. No</th>
                <th style="text-align:left;">Product</th>
                <th style="text-align:left;">Unit</th>
                <th style="text-align:left;">Batch</th>
                <th style="text-align:left;">Expiry</th>
                <th style="text-align:right;">Quantity</th>
            </tr>
            @foreach($bom->detail as $key=>$bm)
            <tr>
                <td>{{ $key+1 }}</td>
                <td style="text-align:left;">{{ $bm->product_name }}</td>
                <td style="text-align:left;">{{ $bm->unit_name }}</td>
                <td style="text-align:left;">{{ $bm->batch_code }}</td>
                <td style="text-align:left;">{{ $bm->expiry }}</td>
                <td style="text-align:right;">{{ number_format($bm->quantity, 3) }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    <div style="padding-left:18px" id="buttons">
        @if(Request::get('destination'))
        <button  onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false" >Close</button>
        @else
        <button onclick="window.close(); return false" class="close-btn">Close</button>
        @endif
    </div>
</div>

<script>
function exportToExcel(tableID){
    let table = document.getElementById(tableID);
    let html = table.outerHTML.replace(/ /g, '%20');

    let filename = 'StockTransfer.xls';
    let link = document.createElement('a');
    link.href = 'data:application/vnd.ms-excel,' + html;
    link.download = filename;
    link.click();
}
</script>

</body>
</html>
