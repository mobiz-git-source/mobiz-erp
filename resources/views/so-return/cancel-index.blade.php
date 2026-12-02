@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  a[disabled], a[disabled]:hover {
    pointer-events: none;
    opacity: 0.6;
    cursor: not-allowed;
  }
  
  .badge-confirmed {
    background-color: #28a745;
    color: white;
    padding: 5px 10px;
    border-radius: 3px;
    font-size: 12px;
  }
  
  .badge-cancelled {
    background-color: #dc3545;
    color: white;
    padding: 5px 10px;
    border-radius: 3px;
    font-size: 12px;
  }
  
  .custom-modal-width {
    max-width: 500px;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Return Cancellation</h1></div><div class="mz-right"></div></div>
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

                    <!-- Filter Form -->
                    <!-- <form class="form-sample" action="{{ url('so-return/cancel-index') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row mz-filters">
                          
                            
                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <label>From Date</label>
<input type="date" name="from_date" class="form-control" 
                                       value="{{ old('from_date', request('from_date', date('Y-m-d'))) }}">
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <label>To Date</label>
<input type="date" name="to_date" class="form-control" 
                                       value="{{ old('to_date', request('to_date', date('Y-m-d'))) }}">
                            </div>

                                <div class="submitbutton col-md-3 col-sm-6 col-xs-12 mt-2">
                                    <button type="submit" class="btn btn-primary">Get Report</button>
                                    <button type="button" class="btn btn-secondary" onclick="window.location.href='{{ url('so-return/cancel-index') }}'">Reset</button>
                               
                            </div>
                        </div>
                    </form> -->

                    <!-- Table -->
                    <div class="table-responsive mt-4">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Invoice No</th>
                                    <th>Customer</th>
                                    <th>User</th>
                                    <th style="text-align: right;">Grand Total</th>
                                    <th style="text-align: right;">Total Tax</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($salesReturns as $return)
                                <tr>
                                    <td class="name">{{ $return->in_date ?? $return->in_date }}</td>
                                    <td class="name">{{ $return->invoice_no }}</td>
                                    <td class="name">
                                        {{-- Fix: customer() returns collection, get first item --}}
                                        @if($return->customer && $return->customer->first())
                                            {{ $return->customer->first()->name }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td class="name">
                                        {{-- Fix: user() returns collection, get first item --}}
                                        @if($return->user && $return->user->first())
                                            {{ $return->user->first()->name }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td class="name" style="text-align: right;">{{ number_format($return->grand_total,$currencyDecimals ?? 2) }}</td>
                                    <td class="name" style="text-align: right;">{{ number_format($return->total_tax,$currencyDecimals ?? 2) }}</td>
                                    <td class="name">
                                        @if($return->status == 2)
                                            <span class="badge-confirmed">Confirmed</span>
                                        @elseif($return->status == 0)
                                            <span class="badge-cancelled">Cancelled</span>
                                        @else
                                            <span class="badge badge-warning">Draft</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($return->status == 2)
                                            <a class="btn btn-danger btn-sm" 
                                               href="javascript:void(0)"
                                               onclick="showCancelPopup(this, '{{ $return->id }}', '{{ $return->invoice_no }}', '{{ $return->customer && $return->customer->first() ? $return->customer->first()->name : 'N/A' }}', '{{ number_format($return->grand_total,$currencyDecimals ?? 2) }}', '{{ \Carbon\Carbon::parse($return->in_date ?? $return->in_date)->format('Y-m-d') }}')">
                                                Cancel
                                            </a>
                                        @elseif($return->status == 0)
                                            <span class="text-muted">Already Cancelled</span>
                                        @else
                                            <span class="text-muted">Not Confirmed</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center">No confirmed sales returns found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    @if(isset($salesReturns) && method_exists($salesReturns, 'links'))
                        <div class="row mt-4">
                            <div class="col-12">
                                {{ $salesReturns->appends(request()->query())->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Confirmation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog custom-modal-width" role="document">
        <form id="cancelForm" method="POST" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Cancel Sales Return</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="cancel_id" id="cancel_id">
                    <input type="hidden" name="invoice_no" id="invoice_no">
                    
                    
                    
                    <div class="form-group">
                        <label>Sales Return Invoice No:</label>
                        <p><strong id="display_invoice_no"></strong></p>
                    </div>
                    
                  
                    
                    <div class="form-group">
                        <label>Cancellation Date <span class="text-danger">*</span></label>
                        <input type="date" name="in_date" id="cancel_in_date" class="form-control" required Readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" class="form-control" rows="3" required placeholder="Please enter the reason for cancellation"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancel</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<script>
function showCancelPopup(button, id, invoiceNo, customerName, amount, inDate) {
    console.log("Cancelling Sales Return:", id, invoiceNo, customerName, amount, inDate);

    if (button.dataset.clicked === "true") return;

    button.dataset.clicked = "true";
    button.disabled = true;

    var originalText = button.innerText;
    button.innerText = "Checking...";

    var checkUrl = "{{ url('/') }}/check-sales-return-cancellable/" + id;

    fetch(checkUrl)
        .then(response => response.json())
        .then(data => {
            if (data.cancellable) {
                let formAction = "{{ url('/') }}/so-return/reversal/" + id;
                document.getElementById('cancelForm').action = formAction;
                
                document.getElementById('cancel_id').value = id;
                document.getElementById('invoice_no').value = invoiceNo;
                document.getElementById('display_invoice_no').innerText = invoiceNo;
                document.getElementById('cancel_in_date').value = inDate;
                
                $('#cancelModal').modal('show');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Cannot Cancel Sales Return',
                    text: data.message || 'This sales return cannot be cancelled',
                    confirmButtonColor: '#d33',
                });
            }
            
            button.disabled = false;
            button.innerText = originalText;
            button.dataset.clicked = "false";
        })
        .catch(error => {
            console.error('Error:', error);
            
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while checking cancellation eligibility',
                confirmButtonColor: '#d33',
            });
            
            button.disabled = false;
            button.innerText = originalText;
            button.dataset.clicked = "false";
        });
}

$('#cancelModal').on('hidden.bs.modal', function () {
    document.getElementById('cancelForm').reset();
    
    $('.btn-danger').each(function() {
        if ($(this).data('clicked') === "true") {
            $(this).data('clicked', "false");
            $(this).prop('disabled', false);
            $(this).text('Cancel');
        }
    });
});

document.getElementById('cancelForm').addEventListener('submit', function(e) {
    const submitBtn = document.querySelector('#cancelForm button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerText = 'Processing...';
        
        Swal.fire({
            title: 'Processing...',
            text: 'Please wait while we cancel the sales return',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }
});

function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    let clonedTable = table.cloneNode(true);
    
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;
    
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }
    
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    }
    
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold';
        header.style.backgroundColor = '#f8f9fc';
    }
    
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sales Return Cancellation" });
    XLSX.writeFile(workbook, `${reportName}_${new Date().toISOString().slice(0,19)}.xlsx`);
}

$(document).ready(function() {
    $('#user_id').change(function() {
        var userId = $(this).val();
        if (userId != 0) {
            $.ajax({
                url: "{{ url('/') }}/get-customers-by-user/" + userId,
                type: 'GET',
                success: function(data) {
                    $('#customer_id').empty();
                    $('#customer_id').append('<option value="0">Select Customer</option>');
                    $.each(data, function(key, value) {
                        $('#customer_id').append('<option value="' + value.id + '">' + value.name + '</option>');
                    });
                }
            });
        }
    });
});
</script>
@endsection