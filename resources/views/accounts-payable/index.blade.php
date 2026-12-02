@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Accounts payable</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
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
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                  
                  </div>
              
                  <form class="form-sample" action="{{ url('accounts-payable-store') }}" method="post">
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
            @if(count($supplier))
            @foreach($supplier as $key=>$supplie)
                        <tr id="{{$supplie->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">
                                <input type="hidden" class="form-control" name="supplier_id[]" value="{{$supplie->id}}" />
                                {{$supplie->code}}
                            </td>
                            <td class="name">{{$supplie->name}}</td>
                            <td class="name">
                            <select class="form-control account-select" name="account_id[]">
    <option value="">Select Account</option>
    @foreach($accountHead as $account)
        @if(isset($supplie->account) && $supplie->account->id == $account->id)
            <option selected value="{{ $account->id }}" data-code="{{ $account->Code }}">{{ $account->name }}</option>
        @else
            <option value="{{ $account->id }}" data-code="{{ $account->Code }}">{{ $account->name }}</option>
        @endif
    @endforeach
</select>
                            </td>
                            <td>
                                <input type="text" class="form-control supplier_code" name="supplier_code[]" readonly />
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
        
            $(this).closest('tr').find('.supplier_code').val(accountCode); // Set customer_code
        });
    });
</script>
@endsection
