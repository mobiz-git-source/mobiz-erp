@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable td {
        padding: 0;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 5px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New purchase order</h1></div><div class="mz-right mz-hero-acts"><button type="button" id="openCopyPanelBtn"
                                class="btn btn-sm"
                                title="Copy from Previous Purchase Order"
                                data-bs-toggle="tooltip" data-bs-placement="left">
                                <i class="mdi mdi-content-copy"></i> Copy from previous PO
                            </button>@include('partials.back-link', ['url' => url('purchase-order/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('purchase-order/store') }}" method="post">
                        {{ csrf_field() }}
    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                        <!-- ── Copy from Previous PO Modal ──────────────────────── -->
                        <div class="modal fade" id="copyPanelModal" tabindex="-1" aria-labelledby="copyPanelModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title" id="copyPanelModalLabel">
                                            <i class="mdi mdi-content-copy me-1"></i> Copy from Previous Purchase Order
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row align-items-end" style="row-gap:12px;">

                                            {{-- Step 1: pick supplier --}}
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold mb-1">
                                                    <span class="badge bg-secondary me-1">1</span> Select Supplier
                                                </label>
                                                <select id="copySupplierSelect" class="form-control" style="width:100%;">
                                                    <option value="">-- Select Supplier --</option>
                                                    @foreach($supplier as $s)
                                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            {{-- Step 2: pick PO --}}
                                            <div class="col-md-5">
                                                <label class="form-label fw-semibold mb-1">
                                                    <span class="badge bg-secondary me-1">2</span> Select Purchase Order
                                                </label>
                                                <select id="copyPOSelect" class="form-control" style="width:100%;" disabled>
                                                    <option value="">-- Select supplier first --</option>
                                                </select>
                                                <small id="copyPOLoading" class="text-muted" style="display:none;">
                                                    <i class="mdi mdi-loading mdi-spin"></i> Loading…
                                                </small>
                                            </div>

                                            {{-- Step 3: copy button --}}
                                            <div class="col-md-3 d-flex gap-2 align-items-end">
                                                <button type="button" id="copyPOBtn" class="btn btn-success flex-grow-1" disabled>
                                                    <i class="mdi mdi-content-copy"></i> Copy
                                                </button>
                                                <button type="button" id="clearCopyBtn" class="btn btn-outline-secondary" title="Clear copy">
                                                    <i class="mdi mdi-close"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div id="copyNotice" class="alert alert-info mt-3 mb-0" style="display:none;">
                                            <i class="mdi mdi-information-outline"></i>
                                            <span id="copyNoticeText"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ── End Copy Panel Modal ────────────────────────────────── -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control select2" required>
                                        <option value="">-- Select Supplier --</option>
                                        @foreach($supplier as $supplier)
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                  <input type="date" class="form-control" name="in_date" id="in_date" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no">
                                    <span id="ref_no_error" class="text-danger"></span>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date">
                                </div>
                            </div>
                                    <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Delivery Date:</label>
                                    <input type="date" class="form-control" name="dalivery_date" id="dalivery_date">
                                
                                </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="delivery_terms" class="required">Delivery Terms:</label>
                                <textarea class="form-control" name="delivery_terms" id="delivery_terms" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="peyment_terms" class="required">Payment Terms:</label>
                                <textarea class="form-control" name="peyment_terms" id="peyment_terms" rows="2"></textarea>
                            </div>
                        </div>
                         
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th>Quantity</th>
                                            <th>Rate</th>
                                            <th>Vat</th>
                                            <th>Total</th>
                                            <th>Description</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                        <tr>
                                            <td width="40%">
                                                <select name="stocks[0][product_id]" class="form-control product-select" required>
                                                    <option value="">-- Select Product --</option>
                                                    @foreach($products as $product)
                                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td width="15%">
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                    <option value=""> Unit</option>
                                                </select>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control quantity" name="stocks[0][quantity]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate" name="stocks[0][rate]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control tax_amt" name="stocks[0][tax]" value="0" required>
                                            </td>
                                            <td width="10%">
                                            <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0" >
                                                <input type="text" class="form-control amount" name="stocks[0][total]" value="0" required readonly>
                                            </td>
                                              <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[0][description]" >
                                            </td>
                                            <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button>
                            </div>
                        </div>

                        <!-- Summary Section (one row, as on purchase invoice) -->
                        <div class="summary-strip mt-4">
                            <div class="summary-field">
                                <label for="total">Total</label>
                                <input type="text" class="form-control text-end" id="total" name="total" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" name="discount_type" id="discount_type">
                                    <option value="1" selected>Percentage</option>
                                    <option value="0" >Amount</option>
                                </select>
                            </div>
                            <div class="summary-field">
                                <label for="discount">Discount Value</label>
                                <input type="text" class="form-control text-end" id="discount" name="discount">
                            </div>
                            <div class="summary-field">
                                <label for="sub_total">Sub Total</label>
                                <input type="text" class="form-control text-end" id="sub_total" name="sub_total" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="total_tax">Total VAT</label>
                                <input type="text" class="form-control text-end" id="total_tax" name="total_tax" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="round_off">Round Off</label>
                                <input type="text" class="form-control text-end" id="round_off" name="round_off">
                            </div>
                            <div class="summary-field summary-field-highlight">
                                <label for="grand_total">Grand Total</label>
                                <input type="text" class="form-control text-end" id="grand_total" name="grand_total" readonly>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label for="narration">Narration</label>
                            <input type="text" class="form-control" id="narration" name="narration">
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                Submit <i class="fas fa-save"></i>
                            </button>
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
    $(document).ready(function() {
        $('#supplier_id').select2({
            placeholder: "-- Select Supplier --",
            allowClear: true
        });
    });
</script>
<script>
   $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
                <td width="40%">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="10%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
              
                    <td width="10%">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="10%">
                <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                
                    <td width="10%">
                     <input type="text" class="form-control description" name="stocks[${rowIdx}][description]" >
                     </td>
                <td width="4%">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);

        // Reinitialize Select2 for the new dropdown
        $(`#stocks-container tr:last-child .product-select`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });

        rowIdx++;
    }

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

    // Load units based on selected product
    $('#stocks-container').on('change', '.product-select', function () {
        const productId = $(this).val();
        const row = $(this).closest('tr');

        row.find('.unit-select').html('<option value="">Unit</option>');

        if (productId) {
            $.ajax({
                url: `{{ route('get-units', ':productId') }}`.replace(':productId', productId),
                type: 'GET',
                success: function (response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function (unit) {
                            row.find('.unit-select').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function () {
                    alert('Failed to load units.');
                }
            });
        }
    });
// check ref no exist
$('#ref_no').on('input', function () {
            let refNo = $(this).val();

            if (refNo.length > 0) {
                $.ajax({
                    url: "{{ route('check.refno') }}",
                    type: "GET",
                    data: { ref_no: refNo },
                    success: function (response) {
                        if (response.exists) {
                
                            $('#ref_no_error').text("This reference number is already added.");
                        } else {
                            $('#ref_no_error').text("");
                        }
                    }
                });
            } else {
                $('#ref_no_error').text("");
            }
        });
    // Event for recalculating total amounts and tax
    $(document).on('keyup change', '.rate, .quantity', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxRate = 0.05; // Example tax rate (5%)

        const rowAmount = quantity * rate;
        const taxable = quantity * rate;
        const taxAmount = rowAmount * taxRate;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.taxable').val(taxable.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

        calculateTotal();
    });
    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxAmt =  parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        const taxable = quantity * rate;
        const taxAmount =  taxAmt;

        $row.find('.taxable').val(taxable.toFixed(2));
        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

        calculateTotal();
    });
    // Calculate overall totals
      function calculateTotal() {
    let total = 0.00;
    let taxAmount = 0.00;

    $('.taxable').each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    $('#total').val(total.toFixed(2));

    const discountType = parseInt($('[name="discount_type"]').val()) || 0;
    const discount = parseFloat($('#discount').val()) || 0;
    let discountAmt = 0;

    if (discountType === 1) {
        discountAmt = (total * discount) / 100;
    } else {
        discountAmt = discount;
    }

    let subTotal = total - discountAmt;
    subTotal = Number(subTotal.toFixed(2));
    $('#sub_total').val(subTotal.toFixed(2));

    $('.tax_amt').each(function () {
        taxAmount += parseFloat($(this).val()) || 0;
    });

    const taxRate = 0.05;
    let totalTax = 0.00;
    let grandTotal = 0.00;

    if (discountAmt > 0) {
        totalTax = subTotal * taxRate;
        taxAmount = totalTax;
        grandTotal = subTotal + totalTax;
    } else {
        grandTotal = subTotal + taxAmount;
    }

    totalTax = Number(totalTax.toFixed(2));
    $('#total_tax').val(taxAmount.toFixed(2));
    $('#grand_total').val(grandTotal.toFixed(2));

    applyRoundOff();
}

    // $('#round_off').on('keyup', function () {
    //     applyRoundOff();
    // });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
    $('#discount').on('keyup change', function() {
    calculateTotal();
});
$('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    });
    function applyRoundOff() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    }

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // ── Copy from Previous PO ─────────────────────────────────────────────────

    // Open copy modal
    $('#openCopyPanelBtn').on('click', function () {
        var modal = new bootstrap.Modal(document.getElementById('copyPanelModal'));
        modal.show();
    });

    // Init Select2 inside modal after shown (required for correct width)
    document.getElementById('copyPanelModal').addEventListener('shown.bs.modal', function () {
        $('#copySupplierSelect').select2({ placeholder: '-- Select Supplier --', allowClear: true, width: '100%', dropdownParent: $('#copyPanelModal') });
        $('#copyPOSelect').select2({ placeholder: '-- Select supplier first --', allowClear: true, width: '100%', dropdownParent: $('#copyPanelModal') });
    });

    // Step 1 – supplier chosen → load that supplier's PO list
    $('#copySupplierSelect').on('change', function () {
        const supplierId = $(this).val();
        const $poSelect  = $('#copyPOSelect');
        const $btn       = $('#copyPOBtn');

        $poSelect.prop('disabled', true).html('<option value="">-- Loading… --</option>');
        $btn.prop('disabled', true);
        $('#copyPOLoading').show();
        hideCopyNotice();

        if (!supplierId) {
            $poSelect.html('<option value="">-- Select supplier first --</option>');
            $('#copyPOLoading').hide();
            return;
        }

        $.ajax({
            url  : '{{ url("purchase-order/by-supplier") }}',
            type : 'GET',
            data : { supplier_id: supplierId },
            success: function (res) {
                $('#copyPOLoading').hide();
                if (res.orders && res.orders.length > 0) {
                    let opts = '<option value="">-- Select PO --</option>';
                    res.orders.forEach(function (o) {
                        opts += `<option value="${o.id}">${o.label}</option>`;
                    });
                    $poSelect.html(opts).prop('disabled', false);
                    $poSelect.select2({ placeholder: '-- Select PO --', allowClear: true, width: '100%', dropdownParent: $('#copyPanelModal') });
                } else {
                    $poSelect.html('<option value="">No POs found for this supplier</option>');
                }
            },
            error: function () {
                $('#copyPOLoading').hide();
                $poSelect.html('<option value="">Error loading POs</option>');
            }
        });
    });

    // Step 2 – PO chosen → enable Copy button
    $('#copyPOSelect').on('change', function () {
        $('#copyPOBtn').prop('disabled', !$(this).val());
        hideCopyNotice();
    });

    // Step 3 – Copy button clicked
    $('#copyPOBtn').on('click', function () {
        const poId = $('#copyPOSelect').val();
        if (!poId) return;

        const $btn = $(this);
        $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Copying…');
        hideCopyNotice();

        $.ajax({
            url  : '{{ url("purchase-order/for-copy") }}/' + poId,
            type : 'GET',
            success: function (res) {
                try {
                    if (!res.success) {
                        showCopyNotice('danger', 'Could not load PO details.');
                        $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                        return;
                    }

                    // Fill header fields
                    if (res.supplier_id) {
                        $('#supplier_id').val(res.supplier_id).trigger('change');
                    }
                    if (res.ref_date)  { $('#ref_date').val(res.ref_date); }
                    if (res.narration) { $('#narration').val(res.narration); }
                    if (res.discount)  {
                        $('#discount').val(res.discount);
                        if (res.discount_type !== undefined) {
                            $('#discount_type').val(res.discount_type);
                        }
                    }

                    const lines = res.lines;
                    if (!lines || lines.length === 0) {
                        showCopyNotice('warning', 'This PO has no line items to copy.');
                        $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                        return;
                    }

                    // Snapshot product options before clearing
                    const productOptionsHtml = $('#stocks-container .product-select').first().find('option')
                        .map(function () { return this.outerHTML; }).get().join('');

                    // Clear existing rows
                    $('#stocks-container').empty();

                    // Build and fill rows
                    $.each(lines, function (idx, line) {
                        const rowHtml = buildCopyRow(idx, line, productOptionsHtml);
                        $('#stocks-container').append(rowHtml);

                        const $row = $('#stocks-container tr').eq(idx);

                        // Init Select2 and set product value
                        const $sel = $row.find('.product-select');
                        $sel.select2({ placeholder: '-- Select Product --', allowClear: true });
                        $sel.val(line.product_id);
                        $sel.trigger('change.select2');

                        // Fill unit dropdown
                        const $unitSel = $row.find('.unit-select');
                        $unitSel.empty().append('<option value="">Unit</option>');
                        if (line.unit_id) {
                            $unitSel.append('<option value="' + line.unit_id + '" selected>' + (line.unit_name || '') + '</option>');
                        }

                        // Fill numeric fields
                        $row.find('.quantity').val(line.quantity);
                        $row.find('.rate').val(parseFloat(line.rate || 0).toFixed(2));
                        $row.find('.tax_amt').val(parseFloat(line.tax_amt || 0).toFixed(2));
                        $row.find('.taxable').val(parseFloat(line.taxable || 0).toFixed(2));
                        $row.find('.amount').val(parseFloat(line.amount || 0).toFixed(2));
                        $row.find('.description').val(line.description || '');
                    });

                    calculateTotal();
                    rowIdx = lines.length;
                    showCopyNotice('success', 'Copied ' + lines.length + ' line(s) from PO. Please enter a new Ref No before saving.');
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');

                    // Close modal after brief delay so user sees success notice
                    setTimeout(function () {
                        const modalEl = document.getElementById('copyPanelModal');
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) { modalInstance.hide(); }
                    }, 1200);

                    // Background: reload full unit lists
                    $.each(lines, function (idx, line) {
                        if (!line.product_id) return;
                        const $row = $('#stocks-container tr').eq(idx);
                        $.ajax({
                            url: '{{ url("get-units") }}/' + line.product_id,
                            type: 'GET',
                            success: function (unitRes) {
                                if (unitRes.units && unitRes.units.length > 0) {
                                    const $u = $row.find('.unit-select');
                                    let matched = false;
                                    let optionsHtml = '<option value="">Unit</option>';
                                    $.each(unitRes.units, function (i, u) {
                                        const isSelected = (line.unit_id != null && u.id == line.unit_id);
                                        if (isSelected) matched = true;
                                        const sel = isSelected ? ' selected' : '';
                                        optionsHtml += '<option value="' + u.id + '"' + sel + '>' + u.name + '</option>';
                                    });

                                    // If the originally copied unit isn't in the fetched list,
                                    // keep it as an extra option so the selection isn't lost.
                                    if (!matched && line.unit_id) {
                                        optionsHtml += '<option value="' + line.unit_id + '" selected>' + (line.unit_name || '') + '</option>';
                                    }

                                    $u.html(optionsHtml);
                                }
                            }
                        });
                    });

                } catch (e) {
                    console.error('[COPY ERROR]', e);
                    showCopyNotice('danger', 'Copy failed: ' + e.message);
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                }
            },
            error: function () {
                showCopyNotice('danger', 'Server error while fetching PO details. Please try again.');
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
            }
        });
    });

    // Clear copy panel
    $('#clearCopyBtn').on('click', function () {
        $('#copySupplierSelect').val('').trigger('change');
        $('#copyPOSelect').html('<option value="">-- Select supplier first --</option>').prop('disabled', true);
        $('#copyPOBtn').prop('disabled', true);
        hideCopyNotice();
    });

    // ── Helpers ───────────────────────────────────────────────────────────────

    function showCopyNotice(type, msg) {
        const colours = { success: 'alert-success', info: 'alert-info', warning: 'alert-warning', danger: 'alert-danger' };
        $('#copyNotice').removeClass('alert-success alert-info alert-warning alert-danger')
                       .addClass(colours[type] || 'alert-info').show();
        $('#copyNoticeText').text(msg);
    }
    function hideCopyNotice() {
        $('#copyNotice').hide();
        $('#copyNoticeText').text('');
    }

    function buildCopyRow(idx, line, optionsHtml) {
        return `
        <tr>
            <td width="40%">
                <select name="stocks[${idx}][product_id]" class="form-control product-select" required
                        style="width:100%;max-width:100%;box-sizing:border-box;">
                    ${optionsHtml}
                </select>
            </td>
            <td width="15%">
                <select name="stocks[${idx}][unit_id]" class="form-control unit-select" required>
                    <option value="">Unit</option>
                </select>
            </td>
            <td width="10%">
                <input type="text" class="form-control quantity" name="stocks[${idx}][quantity]" value="0" required>
            </td>
            <td width="10%">
                <input type="text" class="form-control rate" name="stocks[${idx}][rate]" value="0" required>
            </td>
            <td width="10%">
                <input type="text" class="form-control tax_amt" name="stocks[${idx}][tax]" value="0" required>
            </td>
            <td width="10%">
                <input type="hidden" class="form-control taxable" name="stocks[${idx}][taxable]" value="0">
                <input type="text" class="form-control amount" name="stocks[${idx}][total]" value="0" required readonly>
            </td>
            <td width="10%">
                <input type="text" class="form-control description" name="stocks[${idx}][description]">
            </td>
            <td width="4%">
                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
            </td>
        </tr>`;
    }
    // ── End Copy from Previous PO ─────────────────────────────────────────────

});

</script>
@endsection