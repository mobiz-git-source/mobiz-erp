@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Rebate vouchers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('rebet-voucher.create') }}"><i class="mdi mdi-plus"></i> New voucher</a></div></div>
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
                          <th>Reference No</th>
                          <th>Date</th>
                          <th>Customer</th>
                          <th>Amount</th>
                          <th>Vat</th>
                          <th>Total Amount</th>
                          <th>Paid</th>
                          <th>Balance</th>
                          <th>Narration</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($payment))
                        @foreach($payment as $key=>$pay)
                        <tr id="">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$pay->invoice_no}}</td>
                            <td class="name">{{$pay->in_date}}</td>
                            <td class="name"> @foreach($pay->customergroup as $cust){{$cust->name}} @endforeach</td>
                            <td class="name">{{$pay->amount}}</td>
                            <td class="name">{{$pay->vat_amount}}</td>
                            <td class="name">{{$pay->total_amount}}</td>
                            <td class="name">{{$pay->paid_amount}}</td>
                            <td class="name">{{$pay->total_amount-$pay->paid_amount}}</td>
                            <td class="name">{{$pay->description}}</td>
                          
                           
                            <td>
                              @if($pay->paid_amount==0)
                              <form action="{{ route('rebet-voucher.destroy',$pay->id) }}" method="post">
                           
                            @csrf
                            @method('DELETE')
                                      <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                            <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i></button>
                              </form>
                              @endif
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
