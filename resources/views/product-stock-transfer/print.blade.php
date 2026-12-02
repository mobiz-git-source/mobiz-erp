
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Stock Transfer</title>
    <style>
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
       
    </style>
</head>
<body>
<div style="width:21cm;height:29.7cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">
    <div class="container">

        <h2 style="text-align:center;">Stock Transfer</h2>
        <table>
            <tr>
       
                <td style="text-align:left;">Reference No:{{ $bom->invoice_no }}</td>
                <td style="text-align:left;">From:{{ $bom->fromLocation->name ?? '-' }}</td>

            </tr>
            <tr>
                <td style="text-align:left;">Date:{{ $bom->in_date}}</td>
 
                <td style="text-align:left;">To:{{ $bom->toLocation->name ?? '-' }}</td>
  
            </tr>

      @if($bom->narration)
<tr>
    <td colspan="2" style="text-align:left;">Narration: {{ $bom->narration }}</td>
</tr>
@endif
           
        </table>
        <table>
            <tr class="title">
                <th style="text-align:left;">Product</th>
                          <th style="text-align:left;">Unit</th>
                           <th style="text-align:left;"> Batch</th>
                            <th style="text-align:left;"> Expiry</th>
                          <th style="text-align:right;"> Quantity</th>
            </tr>
          
            <tr>
                 @foreach($bom->detail as $key=>$bm)
                        <tr>
                         
                            <td class="name" style="text-align:left;">{{$bm->producName}}</td>
                            <td class="name" style="text-align:left;">{{$bm->unit}}</td>
                             <td style="text-align:left;">{{$bm->batch_code}}</td>
                              <td style="text-align:left;">{{$bm->expiry}}</td>
                          <td style="text-align:right;">{{ number_format($bm->quantity, 3) }}</td>
                           
                      </tr>
                        @endforeach
            </tr>

           
         
        </table>
        <div >

        </div>
                   @if($bom->status == 'Approved' || $bom->status == 'Rejected')
<div class="col-md-12">
   <div class="col-md-6">
        <strong>Transferred By:</strong> {{ $bom->user->name ?? '-' }}<br>
        <strong>DateTime:</strong> {{ \Carbon\Carbon::parse($bom->in_date)->format('d-m-Y') ?? '-' }} {{ $bom->in_time ?? '-' }}
    </div>
    <div class="col-md-6">
       <strong>Received By:</strong> {{ $bom->confirmuser->name ?? '-' }}<br>
        <strong>DateTime:</strong> 
        {{ \Carbon\Carbon::parse($bom->confirm_date)->format('d-m-Y') ?? '-' }} 
        {{ $bom->confirm_time ?? '-' }}
    </div>
</div>
@endif
    </div>
            <div style="padding-left:18px" id="buttons">
            <button onclick="window.print(); return false">Print</button>
            @if(Request::get('destination'))
            <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false">Close</button>
            @else
            <button onclick="window.close(); return false">Close</button>
            @endif
        </div>
    </div>
    
</body>
</html>