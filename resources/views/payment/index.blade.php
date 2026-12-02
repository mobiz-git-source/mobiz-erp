@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Expense payments</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('payment.create') }}"><i class="mdi mdi-plus"></i> New payment</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
  @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
                          <th>Amount</th>
                          <th>Vat</th>
                          <th>Total Amount</th>
                        
                          <th>Description</th>
                          <th>Bank</th>
                          <th>Type</th>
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
                            <td class="name">{{$pay->amount}}</td>
                            <td class="name">{{$pay->vat_amount}}</td>
                            <td class="name">{{$pay->total_amount}}</td>
                            <td class="name">{{$pay->description}}</td>
                            <td class="name"> @foreach($pay->bank as $ban){{$ban->bank_name}} @endforeach</td>
                            <td class="name"> @foreach($pay->expense as $exp){{$exp->name}} @endforeach</td>
                           
                            <td>
                              @if($pay->paid_amount==0)
                              <form action="{{ route('payment.destroy',$pay->id) }}" method="post">
                           
                            @csrf
                            @method('DELETE')
                                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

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
