@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.totals-row-grid {
  display: flex;
  flex-wrap: wrap;
  background: #f8f9fa;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  overflow: hidden;
}

.totals-cell {
  flex: 1;
  min-width: 140px;
  padding: 12px 16px;
  border-right: 1px solid #e9ecef;
  background: white;
}

.totals-cell:last-child {
  border-right: none;
}

.totals-label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  margin-bottom: 6px;
  font-weight: 600;
}

.totals-input {
  height: calc(1.5em + 0.5rem + 2px);
  padding: 0.25rem 0.5rem;
  font-size: 0.9rem;
}

.totals-cell-highlight {
  background: #eef0fd;
}

.totals-label-highlight {
  color: #4b3fd1;
}

.totals-input-highlight {
  background: #eef0fd !important;
  border-color: #c8cbf5;
  font-weight: 600;
  color: #2c2a4a;
}

@media (max-width: 900px) {
  .totals-row-grid {
    flex-direction: column;
  }
  .totals-cell {
    border-right: none;
    border-bottom: 1px solid #e9ecef;
  }
  .totals-cell:last-child {
    border-bottom: none;
  }
}
</style>

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
    // VAT % per product (products.tax_id -> taxes.percentage), same rate the server uses
    $soRetTaxRates = \App\Models\Tax::pluck('percentage', 'id');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>SO Return</h1></div><div class="mz-right"></div></div>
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
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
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

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    <form class="form-sample"  action="{{ url('so-return/store') }}" method="post" enctype="multipart/form-data" id="salesReturnForm" >
                    {{csrf_field()}}
                    <input type="hidden" name="idempotency_token" id="salesReturnFormToken" value="">
                    <div class="row">
                        <div class="col-md-4 mb-3">
        <label for="in_date"> Date</label>
        <input type="date" class="form-control" name="in_date" id="in_date" value="{{ $currentDate ?? date('Y-m-d') }}" required>
    </div>
                    <div class="col-md-4 mb-3">
                    <label for="vat_toggle">Customer</label>
                    <select class="form-control customer-select" name="customer_id">
             <option value="">Select Customer</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                @endforeach
            </select>
                    </div>

                    <div class="col-md-4 mb-3" >
    <label for="vat_toggle">Store Location</label>
    <select class="form-control " name="warehouse_id" id="warehouse_id" >
        @foreach($warehouse as $warehous)
        @if($warehous->is_default=='Yes')
        <option selected value="{{$warehous->id}}">{{$warehous->name}} </option>
        @else
        <option  value="{{$warehous->id}}">{{$warehous->name}} </option>
        @endif
        @endforeach
    </select>
</div>
                    </div>
                  
          

                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-center" style="width: 25%;">Product</th>
                <th class="text-center" style="width: 10%;">Unit</th>
                <th class="text-center" style="width: 10%;">Qty</th>
                <th class="text-center" style="width: 15%;">Type</th>

                <th class="text-center" style="width: 15%;">Rate</th>
                <th class="text-center" style="width: 15%;">Amount</th>
                <th class="text-center" style="width: 5%;"></th>
            </tr>
                            </thead>
                            <tbody>
         
                                    <tr id="">
                                        <td class="text-center"></td>
                                        <td>
                                  
                                        <select class="form-control item-select" name="item_id[]">
             <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" data-tax="{{ $soRetTaxRates[$product->tax_id] ?? 0 }}">{{ $product->name }}</option>
                @endforeach
            </select>
                                        </td>
                                        <td>
                                 
                                        <select class="form-control unit-select" name="unit_id[]">
                <!-- This will be dynamically populated -->
            </select>
                                        </td>
                                      
                                        <td>
                                       
                                            <input type="text" class="form-control quantity" name="quantity[]"  />
                                          
                                        </td>
                                   
                                            <td>  <select class="form-control new_type" name="new_type[]" >
    @foreach($returnType as $type)
        <option value="{{ $type->id }}">
            {{ $type->name }}
        </option>
    @endforeach
</select>
</td>
<!-- Hidden input to send the selected value -->

                                        <td><input type="number" class="form-control mrp" name="mrp[]"  step="any"/>
                                        
                                        <input type="hidden" class="form-control tax_amt" name="tax_amt[]"  step="any"/>
                                      
                                    </td>
                                    <td>
                                       
                                   
                <input type="hidden" class="form-control taxable" name="taxable[]" step="any" />
                <input type="text" class="form-control amount" name="amount[]" step="any" readonly />
            </td>
            <td></td>
                                    </tr>
                                 
                            </tbody>
                        </table>
                     </div>
                     <button class="btn btn-primary mt-3" id="add-row">Add Row</button>

                     <div class="totals-row-grid mt-4">
                        <div class="totals-cell">
                            <div class="totals-label">Total</div>
                            <input type="text" class="form-control totals-input" id="total" name="total" step="any" readonly>
                        </div>

                        <div class="totals-cell">
                            <div class="totals-label">Discount Type</div>
                            <select class="form-control totals-input" name="discount_type" id="discount_type">
                                <option selected value="1">Percentage</option>
                                <option value="0">Amount</option>
                            </select>
                        </div>

                        <div class="totals-cell">
                            <div class="totals-label">Discount Value</div>
                            <input type="text" class="form-control totals-input" id="discount" name="discount" step="any">
                        </div>

                        <div class="totals-cell">
                            <div class="totals-label">Sub Total</div>
                            <input type="text" class="form-control totals-input" id="sub_total" name="sub_total" step="any" readonly>
                        </div>

                        <div class="totals-cell">
                            <div class="totals-label">Total VAT</div>
                            <input type="text" class="form-control totals-input" id="total_tax" name="total_tax" step="any" readonly>
                        </div>

                        <div class="totals-cell">
                            <div class="totals-label">Round Off</div>
                            <input type="text" class="form-control totals-input" id="round_off" name="round_off">
                        </div>

                        <div class="totals-cell totals-cell-highlight">
                            <div class="totals-label totals-label-highlight">Grand Total</div>
                            <input type="text" class="form-control totals-input totals-input-highlight" id="grand_total" name="grand_total" readonly>
                        </div>
                     </div>

                     <div class="card mt-3">
                     <div class="card-body">
                     <div class="form-row">
                        <div class="form-group col-md-12">
                            <label for="narration">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration" >
                        </div>
                     </div>
                      </div>
                     </div>
                      </div>
                      <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Submit<i class="fas fa-save"></i>


</button>




                      </form>
            </div>
      
        </div>
    </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    const taxRate = 0.05;

    // Generate a fresh idempotency token for this page load. Unlike the
    // cancel/reversal modals (reused for many rows without a page reload),
    // this is a single full-page create form - a page reload happens after
    // every submit (success redirect or validation error redirect), so a
    // token generated once here is safe and doesn't need per-click renewal.
    function generateIdempotencyToken() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            let r = Math.random() * 16 | 0;
            let v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
    $('#salesReturnFormToken').val(generateIdempotencyToken());

    // Initialize select2 for item selection
    $('.item-select').select2({
        placeholder: "Select a product",
        allowClear: true
    });
    $('.customer-select').select2({
        placeholder: "Select a Customer",
        allowClear: true
    });

    // Prevent form submission on Enter key press
    $(document).on('keydown', '.form-sample', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // Disable submit button on form submission
    $('#salesReturnForm, #salesorderConfirmation').on('submit', function () {
        const submitButton = $('#submitBtn');
        submitButton.prop('disabled', true).text('Submitting...');
    });

    // Add a new row
    $('#add-row').on('click', function (event) {
        event.preventDefault();
        const newRow = `
        <tr>
            <td>#</td>
            <td>
                <select class="form-control item-select" name="item_id[]">
                    <option value="">Select Product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-tax="{{ $soRetTaxRates[$product->tax_id] ?? 0 }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <select class="form-control unit-select" name="unit_id[]"></select>
            </td>
            <td><input type="text" class="form-control quantity" name="quantity[]" step="any" /></td>
            <td>
                <select class="form-control new_type" name="new_type[]">
                    @foreach($returnType as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" class="form-control mrp" name="mrp[]" step="any" />
               <input type="hidden" class="form-control tax_amt" name="tax_amt[]"  step="any"/></td>
            <td>
                <input type="hidden" class="form-control taxable" name="taxable[]" step="any" />
                <input type="text" class="form-control amount" name="amount[]" step="any" readonly />
            </td>
            <td><button class="btn btn-danger btn-sm delete-row">    <i class="fas fa-trash"></i></button></td>
        </tr>`;
        
        $('#editable-table tbody').append(newRow);
        updateRowNumbers();
        $('.item-select').select2();
    });

    // Delete a row
    $(document).on('click', '.delete-row', function () {
        $(this).closest('tr').remove();
        updateRowNumbers();
        calculateTotal();
    });

    // Update row numbers
    function updateRowNumbers() {
        $('#editable-table tbody tr').each(function (index) {
            $(this).find('td:first').text(index + 1);
        });
    }
    // Totals: see soRetCalcTotals() below (server-matching calculation)
    function calculateTotal() { soRetCalcTotals(); }

    // Validate quantity against available stock
    $(document).on('keyup', '.quantity', function () {
        const qty = parseFloat($(this).val()) || 0;
        const stock = parseFloat($(this).closest('tr').find('.stock').text().trim()) || 0;
        const validateQtyInSo = $('#validate_qty_in_so').val();
        
        if (validateQtyInSo === 'validate_qty_in_so' && qty > stock) {
            alert('Error: Quantity exceeds available stock.');
            $(this).val(stock);
        }
    });

function checkCost($row) {
    const productId = $row.find('.item-select').val();
    const unitId = $row.find('.unit-select').val();

    if (!productId || !unitId) return;

    $.ajax({
        url: '{{ route("check-product-cost") }}',
        method: 'GET',
        data: {
            product_id: productId,
            unit_id: unitId
        },
        success: function (response) {
            if (!response.success) {
                alert(response.message);

                // Reset row values
                $row.find('.unit-select').val('').trigger('change');
                $row.find('.quantity').val('');
                $row.find('.mrp').val('');
                $row.find('.amount').val('');
            }
        }
    });
}

    // Handle product change to fetch units
    $(document).on('change', '.item-select', function () {
        const selectedProductId = $(this).val();
        const $unitSelect = $(this).closest('tr').find('.unit-select');
        $unitSelect.empty();

        if (selectedProductId) {
            $.ajax({
                url: '{{ route("get-product-units") }}',
                method: 'GET',
                data: { product_id: selectedProductId },
              success: function (response) {
    $unitSelect.empty();

    // ✅ Add default option
    $unitSelect.append(`<option value="">Select Unit</option>`);

    if (response.units && response.units.length > 0) {
        response.units.forEach(unit => {
            $unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
        });

        // Auto-select if only one unit
        if (response.units.length === 1) {
            $unitSelect.val(response.units[0].id).trigger('change');
        }
    }
}
            });
        }
    });
$(document).on('change', '.unit-select', function () {
    const $row = $(this).closest('tr');
    checkCost($row);
})
});

</script>
<script>
// ============================================================
// ✅ FIX (2026-10-15): totals calculated EXACTLY like the server
// (GoodsOutController::soReturnApplyHeaderFromLines), zero tolerance:
//   line taxable = round(qty x rate)        (currency decimals)
//   line VAT     = round(taxable x product VAT %)
//   total        = sum of the rounded line taxables
//   discount     = % of total (rounded) or the amount entered
//   discount spread line by line, leftover on the largest line
//   VAT          = discounted lines x each product's VAT %, rounded ONCE
//   grand total  = sub total + VAT + round off
// The old code used a flat 5% and added unrounded lines, so the screen
// could be 0.01 off the server (e.g. 422.89 vs 422.90) and was rejected.
// ============================================================
var soRetDec = {{ (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2) }};

function soRetRound(v, d) {
    var n = Number(v);
    if (!isFinite(n)) return 0;
    var f = Math.pow(10, d);
    var x = Number((Math.abs(n) * f).toPrecision(15));
    return (n < 0 ? -1 : 1) * Math.round(x) / f;
}
function soRetNum(v) {
    var n = parseFloat(String(v === undefined || v === null ? '' : v).replace(/,/g, ''));
    return isNaN(n) ? 0 : n;
}
function soRetRate($row) {
    return soRetNum($row.find('.item-select option:selected').data('tax'));
}
function soRetCalcRow($row) {
    var d = soRetDec;
    var taxable = soRetRound(soRetNum($row.find('.quantity').val()) * soRetNum($row.find('.mrp').val()), d);
    var tax = soRetRound(taxable * soRetRate($row) / 100, d);
    $row.find('.taxable').val(taxable.toFixed(d));
    $row.find('.tax_amt').val(tax.toFixed(d));
    $row.find('.amount').val(soRetRound(taxable + tax, d).toFixed(d));
}
function soRetCalcTotals() {
    var d = soRetDec, lines = [];
    $('#editable-table tbody tr').each(function () {
        var $row = $(this);
        if (!$row.find('.taxable').length) return;
        lines.push({ t: soRetRound(soRetNum($row.find('.taxable').val()), d), rate: soRetRate($row) });
    });
    var total = soRetRound(lines.reduce(function (a, l) { return a + l.t; }, 0), d);
    var disc = soRetNum($('#discount').val());
    var discount = (parseInt($('#discount_type').val(), 10) === 1)
        ? soRetRound(total * disc / 100, d)
        : soRetRound(disc, d);
    var sub = soRetRound(total - discount, d);

    var allocSum = 0, largest = -1;
    lines.forEach(function (l, i) {
        var share = total > 0 ? soRetRound(discount * l.t / total, d) : 0;
        l.alloc = soRetRound(l.t - share, d);
        allocSum += l.alloc;
        if (largest < 0 || l.t > lines[largest].t) largest = i;
    });
    var residual = soRetRound(sub - allocSum, d);
    if (largest >= 0 && residual !== 0) lines[largest].alloc = soRetRound(lines[largest].alloc + residual, d);

    var vat = soRetRound(lines.reduce(function (a, l) { return a + l.alloc * l.rate / 100; }, 0), d);
    var grand = soRetRound(sub + vat + soRetNum($('#round_off').val()), d);

    $('#total').val(total.toFixed(d));
    $('#sub_total').val(sub.toFixed(d));
    $('#total_tax').val(vat.toFixed(d));
    $('#grand_total').val(grand.toFixed(d));
}
// Event wiring - replaces the old per-row / total / round-off handlers
$(document).on('keyup change', '#editable-table .quantity, #editable-table .mrp', function () {
    soRetCalcRow($(this).closest('tr'));
    soRetCalcTotals();
});
$(document).on('change', '#editable-table .item-select', function () {
    soRetCalcRow($(this).closest('tr'));
    soRetCalcTotals();
});
$(document).on('keyup change', '#discount, #discount_type, #round_off', soRetCalcTotals);
$(document).on('click', '.delete-row', function () { setTimeout(soRetCalcTotals, 0); });
</script>

@endsection
