<!DOCTYPE html>
<!--
To change this license header, choose License Headers in Project Properties.
To change this template file, choose Tools | Templates
and open the template in the editor.
-->
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Delivery Report</title>
        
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
        <tr>
        <td  align="left" ><h3 style="margin:0" >{{$store->name}}</h3><br>
        {{$store->address}}<br>{{$store->country}}<br>{{$store->contact_number}}<br>TRN : {{$store->trn}}</td>
              <td  align="right" ><img src="http://68.183.92.8:3697/uploads/store/{{$store->logo}}" width="150px" height="150px"></td>
            
            </tr>
                 
</table>

            <table border="0" width="100%">

                <td colspan="3" align="center"><strong>Delivery Note</strong></td>
            </tr>
            <tr>
                <td><strong>Customer:</strong> </td><td>&nbsp;</td><td align="right"><strong>Delivery Note : </strong>{{$results->invoice_no}}</td>
            </tr>
            <tr>
                <td>@foreach($results->customer as $cust) {{$cust->name}} @endforeach </td><td>&nbsp;</td><td align="right"><strong>DN Date : </strong>{{date('d/m/Y',strtotime($results->in_date))}}</td>
            </tr>
            <tr>
                <td>@foreach($results->customer as $cust) {{$cust->address}} @endforeach @foreach($results->customer as $cust) {{$cust->contact_number}} @endforeach</td><td>&nbsp;</td><td align="right"><strong> PO Reference : </strong>{{$results->so_reference}}</td>
            </tr>
            <tr>
                <td></td><td>&nbsp;</td><td align="right"><strong>Sales Order :</strong> {{date('d/m/Y',strtotime($results->in_date))}}</td>
            </tr>
            <tr>
                <td><strong>Delivery Remarks:</strong></td><td>&nbsp;</td><td align="right"><strong>SO Date : </strong>{{date('d/m/Y',strtotime($results->in_date))}}</td>
            </tr>
            <tr> 
             <td colspan="3">
                    <table border="0" width="100%" cellspacing="0" cellpadding="4">
                        <tr>
                            <th>Sl No.</th><th>Description</th><th>Unit</th><th>Quantity</th>
                        </tr>
                         <?php $totamt=0;?>
                         @foreach($results->detail as $key=>$detail)
                   
                        <tr>
                            <td align="center">{{$key+1}}</td><td align="center">{{$detail->name}}</td><td align="center">{{$detail->unit}}</td><td align="center">{{$detail->quantity}}</td>
                               
                        </tr>
                        @endforeach
                       
                        <tr><td colspan="5">----------------------------------------------------------------------------------------------------</td></tr>
                        <!-- <tr>
                            <td colspan="4" align="right"><strong>Grand Total</strong></td><td></td>
                        </tr> -->
                          <!-- <tr><td colspan="5">----------------------------------------------------------------------------------------------------</td></tr> -->
                        <tr>
                    </table>
                </td>
            </tr>
            <tr>
            <td>
             
    @foreach($results->customerDelivery as $delivery)
    <img src="http://68.183.92.8:3699/uploads/delivery/{{$delivery->signature}}" width="150px" height="100px">
       <!-- <img src="{{ asset('uploads/delivery/' . $delivery->signature) }}" alt="Signature" style="width: 150px; height: 100px;"> -->
            <!-- Blank space for manual signature -->
    @endforeach
   
</td>
            </tr>
            <tr>
                <td >Recived By:@foreach($results->customerDelivery as $delivery)
                    {{$delivery->received_by}}
                     @endforeach  <br>Remarks:@foreach($results->customerDelivery as $delivery)
                    {{$delivery->remarks}}
                     @endforeach</td>
            </tr>
           
            <tr>
            <td colspan="3">Driver:@foreach($results->driver as $user)
                    {{$user->name}}
                     @endforeach</td>
            </tr>
            <tr>
            <td colspan="3">Sales Executive:@foreach($results->driver as $user)
                    To : {{$user->name}}
                     @endforeach</td>
            </tr>
            <tr>
            <td colspan="3">Delivered On:@foreach($results->customerDelivery as $delivery)
                    {{$delivery->in_date}} - {{$delivery->in_time}}
                     @endforeach</td>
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
        
    </body>
</html>
