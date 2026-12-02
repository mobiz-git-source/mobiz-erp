@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee opening balances</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('employee-opening-balance.create') }}"><i class="mdi mdi-plus"></i> New opening balance</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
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
                          <th>Employee</th>
                          <th>Invoice Number</th>
                          <th style="text-align:right;">Balance Amount</th>
                           <th>Narration</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($invoice))
                        @foreach($invoice as $key=>$pay)
                        <tr id="">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$pay->invoice_date}}</td>
                            <td class="name"> @foreach($pay->employee as $emp){{$emp->name}} @endforeach</td>
                            <td class="name">{{$pay->invoice_no}}</td>
                            <td class="name" style="text-align:right;">{{ number_format((float) $pay->balance_amount,$currencyDecimals ?? 2) }}</td>
                              <td class="name">{{$pay->narration}}</td>
                           <td>
@if($pay->is_paid == 0)
<form action="{{ url('employee-opening-balance/' . $pay->id . '/delete') }}"
      method="POST"
      style="display: inline-block;"
      onsubmit="return confirm('Are you sure you want to delete this invoice?');">
    @csrf
    @method('DELETE')
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
    <button type="submit" title="Delete"
            style="color:#dc3545; font-size:28px; background:none; border:none; padding:0;">
        <i class="mdi mdi-delete"></i>
    </button>
</form>
@else
<span class="badge badge-secondary">Paid</span>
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
