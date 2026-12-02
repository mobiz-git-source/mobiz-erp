@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .btn-icon {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase orders</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                            <a href="{{ url('purchase-order/create') }}" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-new-box"></i> New Order
                            </a>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Order No</th>
                                    <th>Ref No</th>
                                    <th>Supplier</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                    <th>Delivery Date</th>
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
$(document).ready(function () {
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("purchase-order.datatable") }}',
            type: 'GET',
        },
        columns: [
            { data: 0, name: 'in_date' },
            { data: 1, name: 'invoice_no' },
            { data: 2, name: 'ref_no' },
            { data: 3, name: 'supplier_id' },
            { data: 4, name: 'grand_total', className: 'text-right' },
            { data: 5, name: 'status', orderable: false, searchable: false },
            { data: 6, name: 'actions', orderable: false, searchable: false },
            { data: 7, name: 'dalivery_date' },
        ],
        order: [[1, 'desc']], // Order by Order No descending
       
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Loading...',
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        },
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
    });
});
</script>
@endsection