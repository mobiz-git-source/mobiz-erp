<!DOCTYPE html>
<html>
<head>
    <title>Received Goods Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .report-header { width: 100%; border-bottom: 2px solid #000; margin-bottom: 5px; }
        .report-header td { border: none; }
        h2 { text-align: center; margin: 5px 0; }
        table { border-collapse: collapse; width: 100%; font-size: 11px; }
        th, td { border: 1px solid #333; padding: 4px; text-align: center; }
        th { background: #f0f0f0; }
        .no-border td { border: none !important; }
        .section-title { background: #ddd; font-weight: bold; padding: 4px; margin-top: 10px; }
        .subheader-table td, .subheader-table th { border: none; text-align: left; padding: 3px 6px; }
        .subheader-block { border: 1px solid #333; margin-bottom: 8px; padding: 4px; }
    </style>
</head>
<body onload="window.print()">

    {{-- LOGO & REPORT TITLE --}}
    <table class="report-header no-border">
        <tr>
            <td width="30%">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{$store->logo}}" style="width: 5cm; height: 2cm;" alt="Logo">
            </td>
            <td width="40%" style="text-align:center;">
                <h2>Received Goods Report</h2>
            </td>
            <td width="30%" style="text-align:right;">
                <strong>Page No :</strong> 1 of 1 <br>
                <strong>Run Date :</strong> {{ now()->format('d M Y') }} <br>
                <strong>Ref No :</strong> {{ $header->doc_number }} <br>
                <strong>User :</strong> {{ $header->user->name ?? '-' }}
            </td>
        </tr>
    </table>

    @foreach($header->receiveSubheaders as $sIndex => $subheader)
        {{-- SUBHEADER INFO --}}
        <div class="subheader-block">
            <table class="subheader-table">
                <tr>
                    <th>Customer:</th>
                    <td>{{ $header->customer->name ?? '-' }}</td>
                    <th>Vessel:</th>
                    <td>{{ $subheader->vessel_name ?? '-' }}</td>
                    <th>Voyage:</th>
                    <td>{{ $subheader->voyage ?? '-' }}</td>
                    <th>HBL No:</th>
                    <td>{{ $subheader->hbl_no ?? '-' }}</td>
                    <th>MBL No:</th>
                    <td>{{ $subheader->mbl_no ?? '-' }}</td>
                </tr>
                <tr>
                    <th>BE No:</th>
                    <td>{{ $subheader->be_no ?? '-' }}</td>
                    <th>BE Date:</th>
                    <td>{{ $subheader->be_date ?? '-' }}</td>
                    <th>Container Type:</th>
                    <td>{{ $subheader->containerType->name ?? '-' }}</td>
                    <th>Container:</th>
                    <td>{{ $subheader->container_no ?? '-' }}</td>
                    <th>Seal:</th>
                    <td>{{ $subheader->seal ?? '-' }}</td>
                </tr>
            </table>
        </div>

        {{-- DETAILS TABLE --}}
        <h6 class="mt-2">Details</h6>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Description</th>
                    <th>ASN Qty</th>
                    <th>Received Qty</th>
                    <th>Damaged Qty</th>
                    <th>Package Type</th>
                    <th>Volume</th>
                    <th>Net Weight</th>
                    <th>Gross Weight</th>
                    <th>Price</th>
                    <th>Serial</th>
                    <th>Exp Date</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalAsnQty = 0;
                    $totalReceiveQty = 0;
                    $totalDamaged = 0;
                    $totalVolume = 0;
                    $totalNetWeight = 0;
                    $totalGrossWeight = 0;
                     $totalPrice = 0; 
                @endphp

                @foreach($subheader->receiveDetails as $i => $d)
                    @php
                        $exptQty    = $d->asnSubheaderDetail->qty ?? 0;
                        $netWeight  = ($d->unit_weight ?? 0) * ($d->qty ?? 0);
                        $grossWeight = ($d->unit_weight ?? 0) * ($d->qty ?? 0); // adjust if different
                    @endphp
                    <tr>
                        <td>{{ $i+1 }}</td>
                        <td>{{ $d->product->name ?? '-' }}</td>
                        <td>{{ $d->description }}</td>
                        <td>{{ $exptQty }}</td>
                        <td>{{ $d->receive_qty }}</td>
                        <td>{{ $d->qty_damaged ?? 0 }}</td>
                        <td>{{ $d->package_type ?? '-' }}</td>
                        <td>{{ $d->unit_volume ?? 0 }}</td>
                        <td>{{ $netWeight }}</td>
                        <td>{{ $grossWeight }}</td>
                        <td>{{ $d->price }}</td>
                        <td>{{ $d->serial_no }}</td>
                        <td>{{ $d->expiry }}</td>
                    </tr>

                    @php
                        $totalAsnQty += $exptQty;
                        $totalReceiveQty += $d->receive_qty ?? 0;
                        $totalDamaged += $d->qty_damaged ?? 0;
                        $totalVolume += $d->unit_volume ?? 0;
                        $totalNetWeight += $netWeight;
                        $totalGrossWeight += $grossWeight;
                        $totalPrice += $d->price ?? 0;
                    @endphp
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" style="text-align:right;">Total</th>
                    <th>{{ $totalAsnQty }}</th>
                    <th>{{ $totalReceiveQty }}</th>
                    <th>{{ $totalDamaged }}</th>
                    <th>-</th>
                    <th>{{ $totalVolume }}</th>
                    <th>{{ $totalNetWeight }}</th>
                    <th>{{ $totalGrossWeight }}</th>
                    <th>{{ $totalPrice }}</th>
                     <th colspan="4"></th>
                </tr>
            </tfoot>
        </table>
    @endforeach

</body>
</html>
