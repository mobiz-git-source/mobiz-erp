@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payment vouchers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('payment-voucher.create') }}"><i class="mdi mdi-plus"></i> New voucher</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> {{ $message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Reference No</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Vat</th>
                                    <th class="text-right">Total Amount</th>
                                    <th class="text-right">Paid</th>
                                    <th class="text-right">Balance</th>
                                    <th>Description</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data will be populated by DataTables -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .text-right {
        text-align: right !important;
    }
    /* Keep the list inside the page width */
    #value-table {
        width: 100% !important;
    }
    #value-table th,
    #value-table td {
        white-space: nowrap;
        vertical-align: middle;
    }
    /* Fixed-width text columns: long values are cut with "..." and the
       full text shows on hover */
    #value-table .pv-fixed {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #value-table .col-fixed-customer .pv-fixed {
        width: 180px;
    }
    #value-table .col-fixed-desc .pv-fixed {
        width: 220px;
    }
</style>
@endsection

@section('script')
<script>
// Escapes text for safe use inside a title="" attribute and cell HTML
function pvEscape(value) {
    return $('<div>').text(value == null ? '' : value).html().replace(/"/g, '&quot;');
}

// Renders a fixed-width text cell: shortened with "..." by CSS,
// full value in the hover tooltip
function pvFixedText(data, type) {
    if (type !== 'display') return data;
    var safe = pvEscape(data);
    return '<span class="pv-fixed" title="' + safe + '">' + safe + '</span>';
}

$(document).ready(function () {
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: '{{ route("payment-voucher.datatable") }}',
            type: 'GET',
        },
        columns: [
            { 
                data: 0, 
                name: 'id',
                render: function(data, type, row, meta) {
                    return meta.settings._iDisplayStart + meta.row + 1;
                }
            },
            { data: 1, name: 'invoice_no' },
            { data: 2, name: 'in_date' },
            { data: 3, name: 'customer_id', className: 'col-fixed-customer', render: pvFixedText },
            { data: 4, name: 'amount', className: 'text-right' },
            { data: 5, name: 'vat_amount', className: 'text-right' },
            { data: 6, name: 'total_amount', className: 'text-right' },
            { data: 7, name: 'paid_amount', className: 'text-right' },
            { data: 8, name: 'balance', className: 'text-right' },
            { data: 9, name: 'description', className: 'col-fixed-desc', render: pvFixedText },
            { data: 10, name: 'expense_id' },
            { data: 11, name: 'status', searchable: false, className: 'text-center' },
            { data: 12, name: 'actions', orderable: false, searchable: false, className: 'text-center' }
        ],
        order: [[1, 'desc']], // Order by invoice_no descending
       
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Loading...',
            emptyTable: 'Sorry, No Records found!',
            zeroRecords: 'No matching records found'
        },
        drawCallback: function() {
            // Re-initialize any tooltips or custom elements here if needed
        }
    });
});
</script>
@endsection