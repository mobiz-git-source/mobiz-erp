@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pending Process</h1></div><div class="mz-right"></div></div>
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
                         
                          <th>Customer</th>
                            <th>Product</th>
                            
                        </tr>
                      </thead>
                      <tbody>
                 
                        <tr id="">
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('customer-process') }}" onclick="disableButton(this)">{{$customer_count}}</a></td>
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('product-process') }}" onclick="disableButton(this)">{{$product_count}}</a></td>
                              
                      </tr>
                     
                      @if($store_id==17)
                      <tr id="">
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('customer-process-xact') }}">Customer</a></td>
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('product-process-xact') }}">Product</a></td>
                              
                      </tr>
                    
                      <tr id="">
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('sales-order-xact') }}">Sales Order</a></td>
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('sales-xact') }}">Sales </a></td>
                              
                      </tr>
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

<script>
     function disableButton(button) {
    button.disabled = true;  // Disable button
    button.style.pointerEvents = 'none'; // Prevent further clicks
    button.style.opacity = '0.6'; // Reduce opacity to show it's disabled
}
  </script>
@endsection
