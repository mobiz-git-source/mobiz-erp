@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">

                    <div class="wk-head"><h4 class="card-title mb-4">Job Order</h4><div class="wk-back">@include('partials.back-link', ['url' => route('job-order.index')])</div></div>

                    <!-- Form Start -->
                    <form action="{{ route('job-order.store') }}" method="POST">
                        @csrf

                        <!-- Filters -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Customer</label>
                                <select id="customer" name="customer_id" class="form-control select2" required>
                                    <option value="">-- Select Customer --</option>
                                    @foreach($customers as $cust)
                                        <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Job Number</label>
                                <select id="job_number" name="job_number" class="form-control select2" required>
                                    <option value="">-- Select Job Number --</option>
                                </select>
                            </div>
                        </div>

                        <!-- Charges Table -->
                        <div id="asn-docs">
                            <table class="table table-bordered table-responsive" id="charges-table">
                                <thead>
                                    <tr>
                                        <th style="width:5%">S No</th>
                                        <th style="width:15%">Shipment Reference</th>
                                        <th style="width:20%">Charge Code</th>
                                        <th style="width:10%">Basis</th>
                                        <th style="width:10%">Qty</th>
                                        <th style="width:10%">Selling Rate</th>
                                        <th style="width:10%">Selling Amount</th>
                                        <th style="width:10%">Cost Rate</th>
                                        <th style="width:10%">Cost Amount</th>
                                        <th style="width:15%">PO Number</th>
                                        <th style="width:5%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- One row will be generated dynamically -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Add Row Button -->
                        <div class="mt-3 d-none" id="add-row-container">
                            <button type="button" class="btn btn-success" id="add-row">
                                <i class="mdi mdi-plus"></i> Add Row
                            </button>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-content-save"></i> Save Job Order
                            </button>
                        </div>
                    </form>
                    <!-- Form End -->

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Custom Styles -->
<style>
    #asn-docs table td input,
    #asn-docs table td select {
        width: 100% !important;
        min-width: 150px;
    }
    #asn-docs input[name="po_number[]"] { min-width: 200px; }
    #asn-docs select[name="charge_code[]"] { min-width: 200px; }
    #asn-docs select[name="basis[]"] { min-width: 120px; }
    #asn-docs input[name="qty[]"] { max-width: 120px; }
    #asn-docs table { table-layout: auto; width: 100%; }
    #asn-docs th, #asn-docs td {
        white-space: nowrap;
        padding: 6px;
        vertical-align: middle;
    }
</style>

<!-- jQuery + Select2 -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('.select2').select2();

    // Customer -> Job Numbers
    $('#customer').change(function() {
        let customerId = $(this).val();
        $('#job_number').html('<option value="">-- Select Job Number --</option>');
        $('#charges-table tbody').html('');
        $('#add-row-container').addClass('d-none');

        if(customerId) {
            $.get("{{ url('/job-order/job-numbers') }}/" + customerId, function(data) {
                if(data.length > 0){
                    $.each(data, function(index, job) {
                        $('#job_number').append('<option value="'+job.job_number+'">'+job.job_number+'</option>');
                    });
                } else {
                    $('#job_number').append('<option value="">No Job Numbers Found</option>');
                }
            });
        }
    });

    // Job Number -> ASN Docs with Charges
    $('#job_number').change(function() {
        let customerId = $('#customer').val();
        let jobNumber = $(this).val();

        if(customerId && jobNumber) {
            $.post("{{ url('/job-order/asn-docs') }}", {
                customer_id: customerId,
                job_number: jobNumber,
                _token: '{{ csrf_token() }}'
            }, function(data) {
                if(data.length > 0){
                    // Generate only ONE row initially
                    $('#charges-table tbody').html(generateRow(1, data));
                    $('#add-row-container').removeClass('d-none');
                } else {
                    $('#charges-table tbody').html('');
                    $('#add-row-container').addClass('d-none');
                }
            });
        }
    });

    // Add Row Button
    $(document).on('click', '#add-row', function() {
        let rowCount = $('#charges-table tbody tr').length + 1;
        let docOptions = $('#charges-table tbody tr:first').find('select[name="asn_number[]"]').html();
        $('#charges-table tbody').append(generateRow(rowCount, null, docOptions));
    });

    // Remove Row
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        resetRowNumbers();
    });

    // Auto calculate Selling & Cost Amounts
    $(document).on('input', '.qty, .selling-rate, .cost-rate', function() {
        let row = $(this).closest('tr');
        let qty = parseFloat(row.find('.qty').val()) || 0;
        let sRate = parseFloat(row.find('.selling-rate').val()) || 0;
        let cRate = parseFloat(row.find('.cost-rate').val()) || 0;

        row.find('.selling-amount').val((qty * sRate).toFixed(2));
        row.find('.cost-amount').val((qty * cRate).toFixed(2));
    });

    // Generate Row Function
    function generateRow(index, docs, docOptionsHtml = null) {
        let docOptions = "";
        if(docs){
            $.each(docs, function(i, doc) {
                docOptions += `<option value="${doc.doc_number}">${doc.doc_number}</option>`;
            });
        } else if(docOptionsHtml){
            // Remove placeholder from cloned options
            docOptions = docOptionsHtml.replace(/<option value="">.*<\/option>/, "");
        }

        return `
            <tr>
                <td class="row-index">${index}</td>
                <td>
                    <select name="asn_number[]" class="form-control">
                        <option value="">-- Select ASN --</option>
                        ${docOptions}
                    </select>
                </td>
                <td>
                    <select name="charge_code[]" class="form-control">
                        <option value="">-- Select Charge --</option>
                        @foreach($chargeMasters as $charge)
                            <option value="{{ $charge->id }}">{{ $charge->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="basis[]" class="form-control">
                        <option value="CBM">CBM</option>
                        <option value="KG">KG</option>
                        <option value="MT">MT</option>
                        <option value="SQM">SQM</option>
                        <option value="Each">Each</option>
                    </select>
                </td>
                <td><input type="number" name="qty[]" class="form-control qty" value="0" min="0"></td>
                <td><input type="number" name="selling_rate[]" class="form-control selling-rate" value="0" min="0"></td>
                <td><input type="number" name="selling_amount[]" class="form-control selling-amount" value="0" readonly></td>
                <td><input type="number" name="cost_rate[]" class="form-control cost-rate" value="0" min="0"></td>
                <td><input type="number" name="cost_amount[]" class="form-control cost-amount" value="0" readonly></td>
                <td><input type="text" name="po_number[]" class="form-control"></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="mdi mdi-delete"></i></button></td>
            </tr>
        `;
    }

    // Reset Row Numbers
    function resetRowNumbers() {
        $('#charges-table tbody tr').each(function(index, row) {
            $(row).find('.row-index').text(index + 1);
        });
    }
});
</script>
@endsection
