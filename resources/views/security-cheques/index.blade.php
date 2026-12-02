@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .required:after {
        content: " *";
        color: red;
    }

    .filter-label {
        font-weight: 600;
        font-size: 13px;
        margin-bottom: 5px;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-held {
        background: #fff3cd;
        color: #856404;
    }

    .status-deposited,
    .status-presented {
        background: #cfe2ff;
        color: #084298;
    }

    .status-cleared {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-returned,
    .status-bounced,
    .status-cancelled {
        background: #f8d7da;
        color: #842029;
    }

    .direction-received {
        color: #198754;
        font-weight: 600;
    }

    .direction-issued {
        color: #dc3545;
        font-weight: 600;
    }

    .party-badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 12px;
        font-weight: 600;
    }

    .party-customer {
        background: #d1e7dd;
        color: #0f5132;
    }

    .party-supplier {
        background: #f8d7da;
        color: #842029;
    }

    .action-btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 3px;
    }

    .amount-column {
        text-align: right;
        font-weight: 600;
    }

  
    .attachment-icon {
        font-size: 16px;
    }

    .replacement-row {
        background: #f8f9fa !important;
    }

    .original-badge {
        font-size: 10px;
        background: #e2e3e5;
        color: #41464b;
        padding: 3px 7px;
        border-radius: 10px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Security cheques</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('security-cheques.create') }}"><i class="mdi mdi-plus"></i> New security cheque</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    {{-- ==========================================================
                         HEADER
                    =========================================================== --}}

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>
                            

                          
                        </div>

                        

                    </div>


                    {{-- ==========================================================
                         ALERTS
                    =========================================================== --}}

                    @if(session('success'))

                        <div class="alert alert-success alert-dismissible fade show">

                            <i class="fas fa-check-circle me-2"></i>

                            {{ session('success') }}

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert">
                            </button>

                        </div>

                    @endif


                    @if(session('error'))

                        <div class="alert alert-danger alert-dismissible fade show">

                            <i class="fas fa-exclamation-circle me-2"></i>

                            {{ session('error') }}

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert">
                            </button>

                        </div>

                    @endif


                    @if(session('info'))

                        <div class="alert alert-info alert-dismissible fade show">

                            <i class="fas fa-info-circle me-2"></i>

                            {{ session('info') }}

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert">
                            </button>

                        </div>

                    @endif


                    {{-- ==========================================================
                         FILTERS
                    =========================================================== --}}

                    <div class="card border mb-4">

                        <div class="card-body">

                            <div class="row mz-filters">

                                {{-- Party Type --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        Party Type
                                    </label>

                                    <select id="filter_party_type"
                                            class="form-control">

                                        <option value="">
                                            All
                                        </option>

                                        <option value="Customer">
                                            Customer
                                        </option>

                                        <option value="Supplier">
                                            Supplier
                                        </option>

                                    </select>

                                </div>


                                {{-- Direction --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        Direction
                                    </label>

                                    <select id="filter_direction"
                                            class="form-control">

                                        <option value="">
                                            All
                                        </option>

                                        <option value="Received">
                                            Received
                                        </option>

                                        <option value="Issued">
                                            Issued
                                        </option>

                                    </select>

                                </div>


                                {{-- Status --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        Status
                                    </label>

                                    <select id="filter_status"
                                            class="form-control">

                                        <option value="">
                                            All Status
                                        </option>

                                        <option value="Received / Held">
                                            Received / Held
                                        </option>

                                        <option value="Deposited">
                                            Deposited
                                        </option>

                                        <option value="Cleared">
                                            Cleared
                                        </option>

                                        <option value="Returned">
                                            Returned
                                        </option>

                                        <option value="Bounced">
                                            Bounced
                                        </option>

                                        <option value="Issued / Held">
                                            Issued / Held
                                        </option>

                                        <option value="Presented">
                                            Presented
                                        </option>

                                        <option value="Cancelled">
                                            Cancelled
                                        </option>

                                    </select>

                                </div>


                                {{-- From Date --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        From Date
                                    </label>

                                    <input type="date"
                                           id="filter_from_date"
                                           class="form-control">

                                </div>


                                {{-- To Date --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        To Date
                                    </label>

                                    <input type="date"
                                           id="filter_to_date"
                                           class="form-control">

                                </div>


                                {{-- Search --}}
                                <div class="col-md-2 mb-3">

                                    <label class="filter-label">
                                        Search
                                    </label>

                                    <input type="text"
                                           id="filter_search"
                                           class="form-control"
                                           placeholder="Cheque / Party / Bank">

                                </div>

                            </div>


                            <div class="row">

                                <div class="col-md-12 text-end">

                                    <button type="button"
                                            id="filterButton"
                                            class="btn btn-primary">

                                        <i class="fas fa-search me-1"></i>
                                        Search

                                    </button>

                                    <button type="button"
                                            id="resetButton"
                                            class="btn btn-secondary">

                                        <i class="fas fa-sync-alt me-1"></i>
                                        Reset

                                    </button>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- ==========================================================
                         TABLE
                    =========================================================== --}}

                    <div class="table-responsive">

                        <table class="table "
                               id="securityChequeTable"
                               width="100%">

                            <thead>

                                <tr>

                                    <th width="50">
                                        #
                                    </th>

                                  <th>
                                    Party Type
                                 </th>

                                 <th>
                                  Party Name
                                 </th>

                                    <!-- <th>
                                        Cheque No.
                                    </th>

                                    <th>
                                        Bank
                                    </th>

                                    <th>
                                        Cheque Date
                                    </th> -->

                                    <th class="text-right">
                                        Amount
                                    </th>

                                    <th>
                                        Direction
                                    </th>


                                    <th>
                                        Received / Issued
                                    </th>


                                    <th>
                                        Status
                                    </th>

                                    <th width="150">
                                        Action
                                    </th>

                                </tr>

                            </thead>

                            <tbody>
                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- ============================================================
     STATUS MODAL
============================================================= --}}

<div class="modal fade"
     id="statusModal"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    <i class="fas fa-exchange-alt me-2"></i>
                    Change Security Cheque Status
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                </button>

            </div>

            <form id="statusForm">

                @csrf
    <input type="hidden" name="idempotency_token" id="status_idempotency_token" value="">

                <div class="modal-body">

                    <input type="hidden"
                           id="status_cheque_id"
                           name="id">

                    <div class="mb-3">

                        <label class="form-label">
                            Status
                        </label>

                        <select id="modal_status"
                                name="status"
                                class="form-control"
                                required>

                            <option value="">
                                Select Status
                            </option>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Remarks
                        </label>

                        <textarea id="status_remarks"
                                  name="remarks"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Enter remarks"></textarea>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        Cancel

                    </button>

                    <button type="submit"
                            class="btn btn-primary"
                            id="updateStatusButton">

                        <i class="fas fa-save me-1"></i>
                        Update Status

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


@endsection
@section('script')
{{-- DataTables CSS --}}
<link rel="stylesheet"
      href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

{{-- jQuery (already loaded above) --}}

{{-- DataTables JS --}}
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>

$(document).ready(function () {

    /*
    |--------------------------------------------------------------------------
    | Select2
    |--------------------------------------------------------------------------
    */

    $('#filter_party_type').select2({
        width: '100%',
        placeholder: 'All Party Types',
        allowClear: true
    });

    $('#filter_direction').select2({
        width: '100%',
        placeholder: 'All Directions',
        allowClear: true
    });

    $('#filter_status').select2({
        width: '100%',
        placeholder: 'All Status',
        allowClear: true
    });

    $('#modal_status').select2({
        width: '100%',
        dropdownParent: $('#statusModal')
    });


    /*
    |--------------------------------------------------------------------------
    | DataTable
    |--------------------------------------------------------------------------
    */

    let table = $('#securityChequeTable').DataTable({

        processing: true,

        serverSide: true,

        searching: false,

        ordering: true,


       
        ajax: {

            url: "{{ route('security-cheques.index') }}",

            type: "GET",

            data: function (d) {

                d.party_type =
                    $('#filter_party_type').val();

                d.direction =
                    $('#filter_direction').val();

                d.status =
                    $('#filter_status').val();

                d.from_date =
                    $('#filter_from_date').val();

                d.to_date =
                    $('#filter_to_date').val();

                d.search_text =
                    $('#filter_search').val();

            }

        },

       columns: [

    {
        data: 'DT_RowIndex',
        name: 'DT_RowIndex',
        orderable: false,
        searchable: false
    },

    {
        data: 'party_type',
        name: 'party_type',
        orderable: false
    },

    {
        data: 'party_name',
        name: 'party_name',
        orderable: false
    },

    // {
    //     data: 'cheque_number',
    //     name: 'cheque_number'
    // },

    // {
    //     data: 'bank',
    //     name: 'bank',
    //     orderable: false
    // },

    // {
    //     data: 'cheque_date',
    //     name: 'cheque_date'
    // },

    {
        data: 'amount',
        name: 'amount',
        className: 'amount-column'
    },

    {
        data: 'direction',
        name: 'direction'
    },

    {
        data: 'received_issued_date',
        name: 'received_issued_date'
    },

    {
        data: 'status',
        name: 'status',
        orderable: false
    },

    {
        data: 'action',
        name: 'action',
        orderable: false,
        searchable: false
    }

],

        order: [
            [4, 'desc']
        ],

        language: {

            processing:
                '<i class="fas fa-spinner fa-spin me-2"></i> Loading...',

            emptyTable:
                'No security cheques found',

            zeroRecords:
                'No matching security cheques found'

        }

    });


    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    $('#filterButton').on('click', function () {

        table.ajax.reload();

    });


    /*
    |--------------------------------------------------------------------------
    | Enter Key Search
    |--------------------------------------------------------------------------
    */

    $('#filter_search').on('keypress', function (e) {

        if (e.which === 13) {

            table.ajax.reload();

        }

    });


    /*
    |--------------------------------------------------------------------------
    | Reset
    |--------------------------------------------------------------------------
    */

    $('#resetButton').on('click', function () {

        $('#filter_party_type')
            .val('')
            .trigger('change');

        $('#filter_direction')
            .val('')
            .trigger('change');

        $('#filter_status')
            .val('')
            .trigger('change');

        $('#filter_from_date').val('');

        $('#filter_to_date').val('');

        $('#filter_search').val('');

        table.ajax.reload();

    });


    /*
    |--------------------------------------------------------------------------
    | Status Button
    |--------------------------------------------------------------------------
    */

    $(document).on('click', '.change-status-btn', function () {

        let id = $(this).data('id');

        let partyType = $(this).data('party-type');

        $('#status_cheque_id').val(id);
         const uuid = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
        $('#status_idempotency_token').val(uuid);

        $('#modal_status')
            .empty()
            .append(
                '<option value="">Select Status</option>'
            );


        if (partyType === 'Customer') {

            $('#modal_status').append(
                '<option value="Received / Held">Received / Held</option>'
            );

            $('#modal_status').append(
                '<option value="Deposited">Deposited</option>'
            );

            $('#modal_status').append(
                '<option value="Cleared">Cleared</option>'
            );

            $('#modal_status').append(
                '<option value="Returned">Returned</option>'
            );

            $('#modal_status').append(
                '<option value="Bounced">Bounced</option>'
            );

        }
        else {

            $('#modal_status').append(
                '<option value="Issued / Held">Issued / Held</option>'
            );

            $('#modal_status').append(
                '<option value="Presented">Presented</option>'
            );

            $('#modal_status').append(
                '<option value="Cleared">Cleared</option>'
            );

            $('#modal_status').append(
                '<option value="Returned">Returned</option>'
            );

            $('#modal_status').append(
                '<option value="Cancelled">Cancelled</option>'
            );

        }


        $('#modal_status').val('').trigger('change');

        $('#status_remarks').val('');

        $('#statusModal').modal('show');

    });


    /*
    |--------------------------------------------------------------------------
    | Update Status
    |--------------------------------------------------------------------------
    */

    $('#statusForm').on('submit', function (e) {

        e.preventDefault();

        let id =
            $('#status_cheque_id').val();

        let status =
            $('#modal_status').val();

        let remarks =
            $('#status_remarks').val();


        if (!status) {

            Swal.fire({
                icon: 'warning',
                title: 'Status Required',
                text: 'Please select a status.'
            });

            return;
        }


        $('#updateStatusButton')
            .prop('disabled', true)
            .html(
                '<i class="fas fa-spinner fa-spin me-1"></i> Updating...'
            );


        $.ajax({

            url:
                "{{ url('security-cheques') }}/" +
                id +
                "/status",

            type: 'POST',

            data: {

                _token:
                    "{{ csrf_token() }}",

                status: status,

                remarks: remarks

            },

            success: function (response) {

                $('#statusModal').modal('hide');

                table.ajax.reload(null, false);

                Swal.fire({
                    icon: 'success',
                    title: 'Updated',
                    text:
                        response.message ??
                        'Security cheque status updated successfully.',
                    timer: 2000,
                    showConfirmButton: false
                });

            },

            error: function (xhr) {

                let message =
                    'Unable to update security cheque status.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.message
                ) {
                    message =
                        xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });

            },

            complete: function () {

                $('#updateStatusButton')
                    .prop('disabled', false)
                    .html(
                        '<i class="fas fa-save me-1"></i> Update Status'
                    );

            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | Delete / Cancel Confirmation
    |--------------------------------------------------------------------------
    */

    $(document).on('click', '.delete-cheque-btn', function (e) {

        e.preventDefault();

        let url = $(this).attr('href');

        Swal.fire({

            title: 'Are you sure?',

            text:
                'This action cannot be undone.',

            icon: 'warning',

            showCancelButton: true,

            confirmButtonText:
                'Yes, continue',

            cancelButtonText:
                'Cancel'

        }).then(function (result) {

            if (result.isConfirmed) {

                window.location.href = url;

            }

        });

    });

});

</script>

@endsection