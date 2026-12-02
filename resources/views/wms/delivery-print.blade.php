<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Gate Pass / Delivery Note</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        body {
            font-family: Verdana, Arial, sans-serif;
            font-size: 12px;
        }

        @media print {
            #buttons { display: none; }
            body { font-size: 10pt; }
        }

        .container {
            width: 21cm;
            margin: 0 auto;
            padding: 1cm;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th, td {
            border: 1px solid black;
            padding: 4px;
            text-align: left;
        }

        .header h2 { margin: 0; }
        .no-border td { border: none !important; }

         .info-section {
        display: grid;
        grid-template-columns: 150px 1fr 150px 1fr 150px 1fr;
        border: 1px solid black;
        margin-top: 15px;
    }

    .info-section div {
        border: 1px solid black;
        padding: 6px;
    }

    .info-heading {
        grid-column: span 6;
        font-weight: bold;
        background: #f2f2f2;
        text-align: left;
        padding: 6px;
    }

     .office-heading {
        font-weight: bold;
        text-align: left;
        margin-top: 10px;
        margin-bottom: 5px;
    }

    .office-line {
       
        justify-content: space-between;
        gap: 20px; /* spacing between fields */
    }

    .office-line div {
        flex: 1;
        padding: 6px;
        border: 0px solid black;
    }
    </style>
</head>
<body>
<div class="container">

    {{-- HEADER --}}
    <div class="header">
        <div>
            <h2>{{ $store->name }}</h2>
            <p style="font-size: 14px; font-family: Arial, sans-serif; white-space: pre-line;">
                {{ $store->address }}
            </p>
        </div>
        <div class="logo">
            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" 
                 style="width: 5cm; height: 2cm;" alt="Logo">
        </div>
    </div>

    <h2 style="text-align:center;">Gate Pass / Delivery Note</h2>

    {{-- META INFO --}}
    <!-- <table border="0" width="100%" class="no-border">
        <tr>
            <td>Date: <strong>{{ now()->format('d M Y') }}</strong></td>
          
        </tr>
        <tr>
            <td>User: <strong>{{ $delivery->user->name ?? '-' }}</strong></td>
            <td align="right"></td>
        </tr>
    </table> -->

    {{-- SUBHEADER --}}
    <table style="margin-top:10px;">
        <tr>
            <th>Gatepass Date</th>
            <td>{{ $delivery->created_at }}</td>
            <th>Customer Name</th>
            <td>{{ $delivery->customer->name ?? '-' }}</td>
            <th>Gatepass Number</th>
            <td>{{ $delivery->delivery_reference }}</td>
        </tr>
        <tr>
            <th>Prepared By</th>
            <td>{{ $delivery->user->name ?? '-' }}</td>
            <th>Client Name</th>
            <td>{{ $delivery->client_name ?? '-' }}</td>
            <th>Order Date</th>
            <td>{{ $delivery->created_at->format('d-m-Y') }}</td>
        </tr>
    </table>

<br>
    <table>
        <thead>
        <tr>
            <th>Order Number</th>
            <th>Barcode</th>
            <th>Description</th>
            <th>Order Qty</th>
            <th>Del. Qty</th>
            <th>CBM</th>
            <th>Weight</th>
        </tr>
        </thead>
        <tbody>
        @php
            $totalOrder = $totalDel = $totalCbm = $totalWeight = 0;
        @endphp
        @foreach($delivery->details as $d)
            @php
                $totalOrder += $d->order_qty;
                $totalDel += $d->qty;
                $totalCbm += $d->volume;
                $totalWeight += $d->weight;
            @endphp
            <tr>
                <td>{{ $d->doc_number }}</td>
                <td>{{ $d->carton_barcode }}</td>
                <td style="text-align:left;">{{ $d->description }}</td>
                <td>10</td>
                <td>{{ $d->qty }}</td>
                <td>{{ $d->volume }}</td>
                <td>{{ $d->weight}}</td>
            </tr>
        @endforeach
        <tr>
            <th colspan="3" style="text-align:right;">TOTAL</th>
            <th>10</th>
            <th>{{ $totalDel }}</th>
            <th>{{ $totalCbm }}</th>
            <th>{{ $totalWeight }}</th>
        </tr>
        </tbody>
    </table>

<div class="info-section">
    <div class="info-heading">Remarks</div>
    <div style="grid-column: span 6;"></div>
</br>
    <div class="info-heading">Cargo Received in Good Condition</div>
   
    <div>Transporter</div>
    <div></div>
    <div>Driver Name</div>
    <div>{{ $delivery->driver ?? '-' }}</div>
    <div>Driver Mobile</div>
    <div>{{ $delivery->mobile_no ?? '-' }}</div>

    <div>Vehicle No</div>
    <div>{{ $delivery->vehicle_no ?? '-' }}</div>
    <div>Container No</div>
    <div>{{ $delivery->container_number ?? '-' }}</div>
    <div>Seal No</div>
       <div></div>
   
</div>

<div class="office-heading">
    For Office Use — 
</div>

<div class="office-line">
    <div>Supervisor</div>
    <div></div>
 
    <div>Date</div>
    <div></div>
       <div>Signature</div>
    <div></div>
</div>

</div>

<div style="padding-left:18px" id="buttons">
    <button onclick="window.print(); return false">Print</button>
    @if(Request::get('destination'))
        <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
    @else
        <button onclick="window.close(); return false">Close</button>
    @endif
</div>
</body>
</html>
