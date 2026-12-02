<!DOCTYPE html>
<!--
To change this license header, choose License Headers in Project Properties.
To change this template file, choose Tools | Templates
and open the template in the editor.
-->
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Pick List</title>
        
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
        <div style="width:21.0058cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">

            <table border="0" width="100%">

                <td colspan="3" align="center"><strong>Pick List</strong></td>
            </tr>
            <tr>
                <td>No. <strong>{{$picklist->invoice_no}}</strong></td><td>&nbsp;</td><td align="right">Date : <strong>{{date('d/m/Y',strtotime($picklist->in_date))}}</strong></td>
            </tr>
            <tr> 
                <td colspan="3">@foreach($picklist->user as $user)
                    To : {{$user->name}}
                     @endforeach
</td>
<tr>
<td colspan="3">SO:@if($salesOrder) {{$salesOrder->invoice_no}} @endif  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;        Customer:@if($salesOrder){{$customer->name}} @endif 
</td>
</tr>
<tr>
<td colspan="3">Delivery Location:@if($salesOrder) {{$salesOrder->delivery_location}} @endif  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
</td>
</tr>
@php
    $unitQuantities = [];
@endphp
                    <table border="1" width="100%" cellspacing="0" cellpadding="4">
                        <tr>
                            <th>Sl No.</th><th>Description</th><th>Unit</th><th>Quantity</th><th>Actual Quantity</th>
                        </tr>
                         <?php $totamt=0;?>
                         @foreach($picklist->detail as $key=>$detail)
                           @php
            // Grouping quantity by unit
            $unit = $detail->unit;
            $qty = $detail->quantity;
            if(isset($unitQuantities[$unit])) {
                $unitQuantities[$unit] += $qty;
            } else {
                $unitQuantities[$unit] = $qty;
            }
        @endphp
                        <tr>
                            <td align="center">{{$key+1}}</td><td align="left">{{$detail->name}}</td><td align="center">{{$detail->unit}}</td><td align="center">{{$detail->quantity}}</td><td align="center"></td>
                               
                        </tr>
                        @endforeach
                   
                        <td colspan="5" style="text-align: center; padding: 5px;">
                <hr style="border: none; border-top: 1px solid black;">
            </td>
                    </table>
                </td>
            </tr>
            <!-- <tr>
                <td colspan="3">The above mentioned items received in good condition</td>
            </tr> -->
            <tr>
                <td colspan="3">&nbsp;</td>
            </tr>
       
        </table>
        {{-- Show sum by unit like: CTN: 2, PCS: 4 --}}
@php
    $summary = [];
    foreach($unitQuantities as $unit => $totalQty) {
        $summary[] = $unit . ': ' . $totalQty;
    }
@endphp

<p><strong>Quantity Summary:</strong> {{ implode(', ', $summary) }}</p>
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
