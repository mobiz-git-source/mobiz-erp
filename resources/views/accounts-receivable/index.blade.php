@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Accounts receivable</h1></div><div class="mz-right"></div></div>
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
                
                  </div>
                  <!-- <h4>New </a> -->
                  <form class="form-sample" action="{{ url('accounts-receivable-store') }}" method="post">
    {{ csrf_field() }}
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
    <div class="table-responsive">
        <table class="table table-hover" id="value-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Account Name</th>
                    <th>Account Code</th>
                </tr>
            </thead>
            <tbody>
            @if(count($customers))
            @foreach($customers as $key=>$customer)
                        <tr id="{{$customer->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">
                                <input type="hidden" class="form-control" name="customer_id[]" value="{{$customer->id}}" />
                                {{$customer->code}}
                            </td>
                            <td class="name">{{$customer->name}}</td>
                            <td class="name">
                            <select class="form-control account-select" name="account_id[]">
    <option value="">Select Account</option>
    @foreach($accountHead as $account)
        @if(isset($customer->account) && $customer->account->id == $account->id)
            <option selected value="{{ $account->id }}" data-code="{{ $account->Code }}">{{ $account->name }}</option>
        @else
            <option value="{{ $account->id }}" data-code="{{ $account->Code }}">{{ $account->name }}</option>
        @endif
    @endforeach
</select>
                            </td>
                            <td>
                                <input type="text" class="form-control customer_code" name="customer_code[]" readonly />
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr><td colspan="5">Sorry, No Records found!</td></tr>
                @endif
            </tbody>
        </table>
    </div>

    <!-- Submit Button -->
    <div class="text-center mt-3">
        <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>
    </div>
</form>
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
<script>
    $(document).ready(function () {
        // When account_id is changed, update the corresponding customer_code field
        $('.account-select').on('change', function () {
          
            var selectedOption = $(this).find(":selected");
            var accountCode = selectedOption.data('code'); // Get data-code
        
            $(this).closest('tr').find('.customer_code').val(accountCode); // Set customer_code
        });
    });
</script>
@endsection
