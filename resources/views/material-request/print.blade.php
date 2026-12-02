<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Material Request</title>
    <style>

    #buttons button {
        background-color: #4CAF50;   /* Green background */
        border: none;                /* Remove default border */
        color: white;                /* White text */
        padding: 8px 16px;           /* Spacing */
        font-size: 13px;
        border-radius: 5px;          /* Rounded corners */
        cursor: pointer;             /* Pointer on hover */
        transition: 0.3s;            /* Smooth hover effect */
    }

    #buttons .print-btn {
        background-color: #2196F3;   /* Blue */
    }

    #buttons .excel-btn {
        background-color: #0e9868ff;   /* Green */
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

    /* Hide buttons only in print */
    @media print {
        #buttons {
            display: none;
        }
    }
    
    .status-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 11px;
        font-weight: bold;
    }
    .status-draft { background-color: #ffc107; color: #000; }
    .status-approved { background-color: #28a745; color: #fff; }
    .status-rejected { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
<div style="width:21cm;height:29.7cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
    <div class="container">

        <div style="padding-left:610px" id="buttons">
            <button onclick="window.print(); return false" class="print-btn">Print</button>
            <button onclick="exportToExcel('transferTable')" class="excel-btn">Export to Excel</button>
        </div>

        <h2 style="text-align:center;">Material Request</h2>
        
        <table>
            <tr>
                <td style="text-align:left; width:50%;">Request No: {{ $request->request_no }}</td>
                <td style="text-align:left; width:50%;">From Warehouse: {{ $request->fromWarehouse->name ?? '-' }}</td>
               
            </tr>
            <tr>
                <td style="text-align:left;">Request Date: {{ \Carbon\Carbon::parse($request->request_date)->format('Y-m-d') }}</td>
                <td style="text-align:left;">To Warehouse: {{ $request->toWarehouse->name ?? '-' }}</td>
            </tr>
            <tr>
                 <td style="text-align:left; width:50%;"> Workcenter: {{  $request->workcenter->name ?? '-'}}</td>
                  <td style="text-align:left;">Shit: {{ $request->shift->name ?? '-' }}</td>

            </tr>
           

            @if($request->productionOrder)
            <tr>
                <td colspan="2" style="text-align:left;">Production Order(s): {{ ($orderNos ?? '') ?: ($request->productionOrder->invoice_no ?? '-') }}</td>
            </tr>
            @endif

            @if($request->narration)
            <tr>
                <td colspan="2" style="text-align:left;">Narration: {{ $request->narration }}</td>
            </tr>
            @endif
        </table>

        <table id="transferTable">
            <tr class="title">
                <th style="text-align:center; width:5%;">S. No</th>
                <th style="text-align:left; width:30%;">Product</th>
                <th style="text-align:left; width:10%;">Unit</th>
              
                <th style="text-align:right; width:15%;">Requested Qty</th>
                @if($request->status == 'Approved')
                    <th style="text-align:right; width:10%;">Approved Qty</th>
                @endif
            </tr>
            @foreach($request->details as $key=>$detail)
            <tr>
                <td>{{ $key+1 }}</td>
                <td style="text-align:left;">{{ $detail->product->name ?? '-' }}</td>
                <td style="text-align:left;">{{ $detail->unit->name ?? '-' }}</td>
               
                <td style="text-align:right;">{{ number_format($detail->requested_quantity, 3) }}</td>
                @if($request->status == 'Approved')
                    <td style="text-align:right;">{{ number_format($detail->approved_quantity ?? $detail->requested_quantity, 3) }}</td>
                @endif
            </tr>
            @endforeach
            <tr class="title">
                <td colspan="3" style="text-align:right;"><strong>Total:</strong></td>
                <td style="text-align:right;"><strong>{{ number_format($request->details->sum('requested_quantity'), 3) }}</strong></td>
                @if($request->status == 'Approved')
                    <td style="text-align:right;"><strong>{{ number_format($request->details->sum('approved_quantity'), 3) }}</strong></td>
                @endif
            </tr>
        </table>

        @if($request->status != 'Draft')
        <table style="margin-top: 1cm;">
            <tr>
                <td style="text-align:left; width:50%;">Requested By: {{ $request->user->name ?? '-' }}</td>
                <td style="text-align:left; width:50%;">Confirmed By: {{ $request->confirmUser->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="text-align:left;">Request Date Time: {{ \Carbon\Carbon::parse($request->created_at)->format('Y-m-d H:i:s') ?? '-' }}</td>
                <td style="text-align:left;">Confirm Date Time: {{ $request->confirm_date ? \Carbon\Carbon::parse($request->confirm_date)->format('Y-m-d') : '-' }} {{ $request->confirm_time ?? '-' }}</td>
            </tr>
        </table>
        @endif
    </div>

    <div style="padding-left:18px" id="buttons">
        @if(Request::get('destination'))
        <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false">Close</button>
        @else
        <button onclick="window.close(); return false" class="close-btn">Close</button>
        @endif
    </div>
</div>

<script>
function exportToExcel(tableID){
    let table = document.getElementById(tableID);
    let html = table.outerHTML.replace(/ /g, '%20');

    let filename = 'ProductTransferRequest.xls';
    let link = document.createElement('a');
    link.href = 'data:application/vnd.ms-excel,' + html;
    link.download = filename;
    link.click();
}
</script>

</body>
</html>