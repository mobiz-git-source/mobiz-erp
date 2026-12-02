@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav')
        <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">

                <div class="wk-head"><h4 class="card-title mb-4">Create Invoice</h4><div class="wk-back">@include('partials.back-link', ['url' => route('invoice-generate.index')])</div></div>
                @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
                @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

                <form id="invoiceForm" method="POST" action="{{ route('invoices.store') }}">
                    @csrf

                    <!-- Customer & Job Number -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="customer_id">Customer</label>
                            <select id="customer_id" name="customer_id" class="form-control select2" required>
                                <option value="">-- Select Customer --</option>
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="job_number">Job Number (optional)</label>
                            <select id="job_number" name="job_number" class="form-control select2">
                                <option value="">-- Select Job Number --</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" id="fetchDetails" class="btn btn-primary">Fetch</button>
                        </div>
                    </div>

                    <!-- Job Details Table -->
                    <div id="job-details" class="mt-4" style="display:none;">
                        <h5>Details</h5>
                        <table class="table table-bordered ">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Select</th>
                                    <th>S No</th>
                                    <th>Date</th>
                                    <th>Job Number</th>
                                    <th>Shipment Ref</th>
                                    <th>Charge Code</th>
                                    <th>Basis</th>
                                    <th>Qty</th>
                                    <th>Rate</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody id="details-body">
                                <!-- Populated by AJAX -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Invoice Summary -->
                    <div id="invoice-summary" class="mt-4" style="display:none;">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Invoice Date</label>
                                <input type="date" class="form-control" name="invoice_date" value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-2">
                                <label>Currency</label>
                                <input type="text" class="form-control" name="currency" value="AED">
                            </div>
                            <div class="col-md-2">
                                <label>Ex Rate</label>
                                <input type="text" class="form-control" name="exchange_rate" value="1" readonly>
                            </div>
                            <div class="col-md-2">
                                <label>Amount</label>
                                <input type="text" class="form-control" id="amount" name="amount" readonly>
                            </div>
                            <div class="col-md-2">
                                <label>VAT ({{ rtrim(rtrim(number_format($vatRate, 2), '0'), '.') }}%)
                                  <input type="hidden" name="apply_vat" value="0">
                                  <input type="checkbox" name="apply_vat" value="1" id="applyVat" {{ $vatRate > 0 ? 'checked' : 'disabled' }} style="margin-left:6px;vertical-align:middle" title="Untick for a zero-rated invoice">
                                </label>
                                <input type="text" class="form-control" id="vat" name="vat" readonly>
                            </div>
                            <div class="col-md-2">
                                <label>Total</label>
                                <input type="text" class="form-control" id="total" name="total" readonly>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-4">
                        <button type="submit" class="btn btn-success" id="generateInvoice" style="display:none;">
                            Generate Invoice
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function(){

    // Initialize Select2 for Customer and Job Number
    $('#customer_id, #job_number').select2({
        placeholder: "Select an option",
        allowClear: true,
        width: '100%'
    });

    // Fetch job numbers when customer changes
    $('#customer_id').change(function(){
        let customer_id = $(this).val();
        $('#job_number').empty().append('<option value="">-- Select Job Number --</option>');
        if(customer_id){
            $.get("{{ url('get-job-numbers') }}/"+customer_id, function(res){
                res.forEach(function(job){
                    $('#job_number').append('<option value="'+job.job_number+'">'+job.job_number+'</option>');
                });
                $('#job_number').trigger('change'); // refresh select2
            });
        }
    });

    // Function to recalc totals
    function recalcTotals() {
        let totalAmount = 0;

        $('.detail-check:checked').each(function(){
            let amount = $(this).closest('tr').find('td').eq(9).text(); // Amount column
            amount = String(amount).replace(/,/g, '');
            amount = parseFloat(amount) || 0;
            totalAmount += amount;
        });

        var DEC = {{ (int) $dec }}, RATE = {{ (float) $vatRate }};
        totalAmount = +totalAmount.toFixed(DEC);
        let vat = $('#applyVat').is(':checked') ? +(totalAmount * RATE / 100).toFixed(DEC) : 0;
        let grandTotal = totalAmount + vat;

        $('#amount').val(totalAmount.toFixed(DEC));
        $('#vat').val(vat.toFixed(DEC));
        $('#total').val(grandTotal.toFixed(DEC));
    }

    // Fetch job details
    $('#fetchDetails').click(function(){
        let customer_id = $('#customer_id').val();
        let job_number  = $('#job_number').val();

        if(!customer_id){
            alert("Please select a customer");
            return;
        }

        $.get("{{ url('get-job-details') }}", { customer_id: customer_id, job_number: job_number }, function(res){
            $('#details-body').empty();
            let sno = 1;
            res.forEach(function(row){
                $('#details-body').append(`
                    <tr>
                        <td><input type="checkbox" name="job_order_ids[]" value="${row.id}" class="detail-check" checked></td>
                        <td>${sno++}</td>
                        <td>${row.date}</td>
                        <td>${row.job_number}</td>
                        <td>${row.asn_number}</td>
                        <td>${row.charge_code}</td>
                        <td>${row.basis}</td>
                        <td>${row.qty}</td>
                        <td>${row.selling_rate}</td>
                        <td>${row.selling_amount}</td>
                    </tr>
                `);
            });

            $('#job-details').show();
            $('#invoice-summary').show();
            $('#generateInvoice').show();

            recalcTotals(); // calculate initially
        });
    });

    // Recalculate when checkbox changes
    $(document).on('change', '.detail-check, #applyVat', function(){
        recalcTotals();
    });

});
</script>
@endsection
