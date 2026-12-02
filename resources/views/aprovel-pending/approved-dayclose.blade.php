@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Date</th>
                            <th>Reference No</th>
                           <th>Collection</th>
                           
                            <th>User</th>
                            <th>Expense</th>
                            <th>Cash Handed Over</th>
                            <th>Cash Deposit</th>
                            <th>Balance cash in Hand</th>
                          
                            <th>Status</th>
                            <th>Cheque Deposited</th>
                            <th>Cheque Hand Over</th>
                            <th>Collection Cheque</th>
                            <th>Balance Cheque In Hand</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$data)
                        <tr id="{{$data->id}}">
                            <td>{{1+$key}}</td>
                             <td class="name">{{sys_date($data->in_date)}}</td> 
                             <td class="name">{{$data->invoice_no}}</td> 
                              <td class="name" style="text-align:right;">{{number_format($data->collection_cash_amount ?? 0, $currencyDecimals)}}</td> 
                           
                            <td class="name"> @foreach($data->user as $user) {{$user->name}}@endforeach</td>
                            <td  style="text-align:right;">{{number_format($data->expense ?? 0, $currencyDecimals)}}</td>
                            <td class="name"  style="text-align:right;">{{number_format($data->cash_hand_over ?? 0, $currencyDecimals)}}</td>  
                            <td class="name"  style="text-align:right;">{{number_format($data->cash_deposited ?? 0, $currencyDecimals)}}</td> 
                            <td class="name"  style="text-align:right;">{{number_format($data->balance_cash_in_hand ?? 0, $currencyDecimals)}}</td> 

                           
                            
                            <td class="name"> @if($data->approvel==0)<label class="btn btn-warning">Waiting for Approval </label> @elseif($data->approvel==2) <label class="btn btn-danger">Canceled </label>@else <lable class="btn btn-success"> Approved </label> @endif</td>
                            <td class="name"  style="text-align:right;">{{number_format($data->cheque_deposited_amount ?? 0, $currencyDecimals)}} [{{$data->no_of_cheque_deposited}}]</td> 
                            <td class="name" style="text-align:right;">{{number_format($data->cheque_hand_over_amount ?? 0, $currencyDecimals)}} [{{$data->no_of_cheque_hand_over}}]</td> 
                            <td class="name"  style="text-align:right;">{{number_format($data->collection_cheque_amount  ?? 0, $currencyDecimals)}} [{{$data->collection_no_of_cheque}}]</td> 
                            <td class="name"  style="text-align:right;">{{number_format($data->cheque_amount_in_hand  ?? 0, $currencyDecimals)}} [{{$data->no_of_cheque_in_hand}}]</td> 
                            <td>
                            <a class="btn btn-minier btn-warning btn-info" href="{{ url('day-close-print',$data->id) }}" target="_blank">Print </a>
                            </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
