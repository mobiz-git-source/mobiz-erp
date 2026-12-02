
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Supplier opening PDCs</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('opening-pdc-supplier.create') }}"><i class="mdi mdi-plus"></i> New PDC</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                <!-- /.card-header -->
                <div class="card-body">
                    <!-- Filters -->
                    <!-- <div class="row mb-3 mz-filters">
                        <div class="col-md-3">
                            <label>Type</label>
<select class="form-control filter-select" id="filter-type">
                                <option value="">All Types</option>
                                <option value="Receipt">Receipt</option>
                                <option value="Payment">Payment</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Status</label>
<select class="form-control filter-select" id="filter-status">
                                <option value="">All Status</option>
                                <option value="Pending">Pending</option>
                                <option value="Cleared">Cleared</option>
                                <option value="Bounced">Bounced</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control" id="search" placeholder="Search by Cheque No, Reference No...">
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-secondary btn-block" onclick="resetFilters()">
                                <i class="fas fa-redo"></i> Reset Filters
                            </button>
                        </div>
                    </div> -->

                    <div class="table-responsive">
                        <table class="table " id="value-table">
                            <thead>
                                <tr>
                                    <!-- <th>ID</th> -->
                                    <th>S.No</th>
                                    <th>Supplier</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Reference No</th>
                                    <th>Amount</th>
                                    <th>Cheque No</th>
                                    <th>Cheque Date</th>
                                    <th>Bank</th>
                                    <!-- <th>Status</th> -->
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($openingPdcs as $pdc)
                                <tr>
                                    <!-- <td>{{ $pdc->id }}</td> -->
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $pdc->businessPartner->name ?? 'N/A' }}</td>
                                    <td>
                                        @if($pdc->type == 'Receipt')
                                            <span class="badge badge-success">Receipt</span>
                                        @else
                                            <span class="badge badge-warning">Payment</span>
                                        @endif
                                    </td>
                                    <td>{{ date('d-m-Y', strtotime($pdc->date)) }}</td>
                                    <td>{{ $pdc->reference_no }}</td>
                                    <td class="text-right">{{ number_format($pdc->amount, $currencyDecimals ?? 2) }}</td>
                                    <td>{{ $pdc->cheque_no }}</td>
                                    <td>{{ date('d-m-Y', strtotime($pdc->cheque_date)) }}</td>
                                   <td>
    @if(isset($pdc->bank_details))
        {{ $pdc->bank_details->bank_name ?? 'N/A' }}
       
    @else
       
    @endif
</td>
                                    <!-- <td>
                                        @if($pdc->status == 'Pending')
                                            <span class="badge badge-warning">Pending</span>
                                        @elseif($pdc->status == 'Cleared')
                                            <span class="badge badge-success">Cleared</span>
                                        @else
                                            <span class="badge badge-danger">Bounced</span>
                                        @endif
                                    </td> -->
                                   <td>
    @if($pdc->realisation_status == 2)
        <span class="badge badge-success">Cleared</span>
    @else
        <a href="{{ route('opening-pdc-supplier.edit', $pdc->id) }}" 
           class="btn btn-primary btn-sm" title="Edit">
            <i class="fas fa-edit"></i>
        </a>

       <button class="btn btn-danger btn-sm delete-pdc"
        data-id="{{ $pdc->id }}"
        data-reference="{{ $pdc->reference_no }}"
        data-idempotency-token="{{ (string) \Illuminate\Support\Str::uuid() }}"
        title="Delete">
    <i class="fas fa-trash"></i>
</button>
    @endif
</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <!-- <tfoot>
                                <tr>
                                    <th colspan="5" class="text-right">Total:</th>
                                    <th class="text-right" id="total-amount">0.00</th>
                                    <th colspan="5"></th>
                                </tr>
                            </tfoot> -->
                        </table>
                    </div>
                    
                  
                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
    </div>
    <!-- /.row -->
</div>
<!-- /.container-fluid -->

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete Opening PDC <span id="delete-reference"></span>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="delete-form" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                        <input type="hidden" name="idempotency_token" id="delete-idempotency-token" value="">

                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
<style>
.badge {
    padding: 5px 10px;
    font-size: 12px;
}
.table td {
    vertical-align: middle;
}
.btn-sm {
    margin: 2px;
}

.dt-button {
    background-color: #28a745 !important; /* green */
    color: #fff !important;
    border-radius: 25px !important; /* rounded */
    padding: 6px 15px !important;
    border: none !important;
    font-size: 14px;
}

.dt-button:hover {
    background-color: #218838 !important;
    color: #fff !important;
}
</style>
@endsection

@section('script')
<!-- DataTables Buttons CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

<!-- JS -->
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

<!-- Required for Excel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
$(document).ready(function () {
    $('#value-table').DataTable({
        dom: 'Bfrtip',   // Show buttons
        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                title: 'Supplier Opening PDC List',
                exportOptions: {
                    columns: ':not(:last-child)' // exclude Actions column
                }
            }
        ]
    });
});
</script>

<script>
$(document).ready(function() {
    // Calculate total amount
    // calculateTotal();

    // Filter functionality
    $('#filter-type, #filter-status, #search').on('change keyup', function() {
        filterTable();
    });

    // Delete button click
$('.delete-pdc').click(function () {
    var id           = $(this).data('id');
    var reference    = $(this).data('reference');
    var token        = $(this).data('idempotency-token');   // ← per-row token

    $('#delete-reference').text(reference);

    var deleteUrl = '{{ route("opening-pdc-supplier.destroy", ":id") }}';
    deleteUrl = deleteUrl.replace(':id', id);
    $('#delete-form').attr('action', deleteUrl);

    $('#delete-idempotency-token').val(token);

    $('#deleteModal').modal('show');
});
});

// function calculateTotal() {
//     var total = 0;
//     $('#opening-pdc-table tbody tr').each(function() {
//         var amount = $(this).find('td:eq(5)').text().replace(/,/g, '');
//         total += parseFloat(amount) || 0;
//     });
//     $('#total-amount').text(total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','));
// }

function filterTable() {
    var type = $('#filter-type').val().toLowerCase();
    var status = $('#filter-status').val().toLowerCase();
    var search = $('#search').val().toLowerCase();

    $('#opening-pdc-table tbody tr').each(function() {
        var rowType = $(this).find('td:eq(2)').text().toLowerCase();
        var rowStatus = $(this).find('td:eq(9)').text().toLowerCase();
        var rowText = $(this).text().toLowerCase();
        
        var typeMatch = type === '' || rowType.includes(type);
        var statusMatch = status === '' || rowStatus.includes(status);
        var searchMatch = search === '' || rowText.includes(search);
        
        if (typeMatch && statusMatch && searchMatch) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
    
    // calculateTotal();
}

function resetFilters() {
    $('#filter-type').val('');
    $('#filter-status').val('');
    $('#search').val('');
    filterTable();
}
</script>
@endsection

@push('styles')

@endpush