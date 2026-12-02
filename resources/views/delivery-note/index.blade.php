@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Delivery Note</h1></div><div class="mz-right"><a class="mz-hb" href="{{ route('direct-delivery.index') }}"><i class="mdi mdi-truck-fast-outline"></i> Direct deliveries</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                     
@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>SO No</th>
                          <th>Picklist</th>
                          <th>Date</th>
                 
                          <th> Name </th>
                          <th>User</th>
<!--                          
                           <th>Total</th>
                           <th>Discount</th>
                           <th>Vat </th>
                           <th>Round off</th>
                           <th>Grand Total</th> -->
                           <!-- <th>Status</th> -->
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody></tbody>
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
// ✅ (2026-10-16): server-side pagination - each page, search and sort is
// fetched from GET /delivery-note (GoodsOutController@delivery_note).
$(document).ready(function () {
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        searchDelay: 400,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [],
        ajax: {
            url: "{{ url('delivery-note') }}",
            type: 'GET',
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Could not load delivery notes.';
                alert(msg);
            }
        },
        columns: [
            { orderable: true },
            { orderable: true },
            { orderable: true },
            { orderable: true },
            { orderable: true },
            { orderable: false, searchable: false }
        ],
        language: { emptyTable: 'Sorry, No Records found!' }
    });
});
</script>
@endsection
