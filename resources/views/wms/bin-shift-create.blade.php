@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
    #componentTable th,
    #componentTable td {
        vertical-align: middle;
        padding: 6px 8px;
    }
    .remove-btn {
        width: 100%; 
        padding: 5px 10px;
        font-size: 14px;
    }
</style>
<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav')
        <div class="col-12 grid-margin createtable">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="wk-head"><h4 class="card-title">BinShift</h4><div class="wk-back">@include('partials.back-link', ['url' => url('bin-shift/list')])</div></div>
                        </div>
                        <div class="col-6 heading" style="text-align:end;">
                            <!-- Empty div, you can add content here if needed -->
                            
                        </div>
                    </div>
                    
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
           @if ($errors->any())
           <div class="alert alert-danger">
             <ul>
               @foreach ($errors->all() as $error)
               <li>{{ $error }}</li>
               @endforeach
             </ul>
           </div><br />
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
         </div>
                    <form class="form-sample" action="{{url('bin-shift-store')}}" method="post">
                        {{csrf_field()}}
                         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">                  
                          <div class="row">
    <!-- Date -->
    <div class="col-md-4">
        <div class="form-group">
            <label class="col-form-label required">Date</label>
           <input type="date" class="form-control in_date" name="in_date" value="{{ now()->toDateString() }}">

        </div>
    </div>

    <!-- From Location -->
    <div class="col-md-4">
        <div class="form-group">
            <label class="col-form-label required">Customer (stock owner)</label>
            <select class="form-control" name="customer_id" id="bs_customer" required>
                <option value="">Select customer</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label class="col-form-label required">Select From Bin</label>
            <select class="form-control" name="select_from_bin" id="select_from_bin">
                <option value="">Select Bin</option>
                @foreach($fromLocations as $from)
                    <option value="{{ $from->id }}">{{ $from->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- To Location -->
    <div class="col-md-4">
        <div class="form-group">
            <label class="col-form-label required">Select To Bin</label>
            <select class="form-control" name="select_to_bin" id="select_to_bin">
                <option value="">Select Bin</option>
                @foreach($toLocations as $to)
                    <option value="{{ $to->id }}">{{ $to->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
        <div class="col-md-12">
        <div class="form-group">
            <label class="col-form-label required">Narration</label>
            <input type="text" class="form-control " name="narration" >
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 text-right">
        <button type="submit" class="btn btn-primary mb-2 submit">
            Submit <i class="fas fa-save"></i>
        </button>
    </div>
</div>
                        <div  id="components" >
                                        <table class="table table-striped mt-3" id="componentTable" width="100%">
    <thead>
        <tr>
            <th style="width: 35%;">Product</th>
            <th style="width: 12%;">Unit</th>
            <th style="width: 15%;">Batch</th>
            <th style="width: 15%;">Expiry</th>
            <th style="width: 5%;">Stock</th>
            <th style="width: 13%;">Qty</th>
            <th style="width: 5%;">Action</th>
        </tr>
    </thead>
                                            <tbody>
                                                <tr>
                                                    <td >
                                                        <select class="form-control select2" name="product_id[]" >
                                                            <option value="0">Select Product</option>
                                                            @foreach($products as $product)
                                                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td >
                                                        <select class="form-control" name="unit[]" >
                                                            <option value="">Select Unit</option>
                                                        </select>
                                                    </td>
                                                    
                                                    <td >
                                                        <input type="text" class="form-control batch_code" name="batch_code[]" readonly>
                                                    </td>
                                                     <td >
                                                        <input type="text" class="form-control expiry" name="expiry[]" readonly >
                                                    </td>
                                                    
                                                   <td  class="stock-cell">0</td>
                                                    <td width="15%">
                                                        <input type="text" class="form-control quantity" name="quantity[]"  style="border:none;">
                                                    </td>
                                                    <td >
                                                        <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button>
                                    </div>
                     

            

                        <!-- Submit Button -->
                   
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Batch-wise Stock Modal -->
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog" aria-labelledby="stockModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Batch-wise Stock</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="stockModalBody">
        <!-- Stock table will be loaded here -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@endsection
@section('script')

<script>
    $(document).ready(function() {
        function initializeSelect2() {
            $('.select2').select2({
                placeholder: 'Select a product',
                allowClear: true,
                width: '100%' 
            });
        }
        initializeSelect2();
});

$(document).ready(function() {
    $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
const batchInput = row.find('.batch_code');
        // Clear the Unit dropdown
        row.find('select[name="unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                       if (response.batch_code_required === 'YES') {
             
                    batchInput.prop('required', true);
                    batchInput.attr('placeholder', 'Required');
                } else {
                
                    batchInput.prop('required', false);
                    batchInput.attr('placeholder', 'Optional');
                }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Add new row functionality
    $('#addComponentRowBtn').on('click', function() {
    let newRow = `
        <tr>
            <td >
                <select class="form-control select2" name="product_id[]">
                    <option value="0">Select Product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </td>
            <td >
                <select class="form-control" name="unit[]">
                    <option value="">Select Unit</option>
                </select>
            </td>
              <td>
              <input type="text" class="form-control batch_code" name="batch_code[]" readonly>
               </td>
                <td >
              <input type="text" class="form-control expiry" name="expiry[]" readonly >
               </td>
               
                <td " class="stock-cell">0</td>
            <td width="15%">
                <input type="text" name="quantity[]" class="form-control quantity" >
            </td>
            <td >
                <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
            </td>
        </tr>
    `;
    $('#componentTable tbody').append(newRow);

    // Reinitialize Select2 for dynamically added dropdown
    $('#componentTable tbody tr:last-child .select2').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });
});
$('#componentTable').on('click', '.removeRowBtn', function() {
    $(this).closest('tr').remove();
});
});

</script>
<script>
$(document).ready(function() {
  



});

</script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('select[name="product_id[]"]').select2({
            placeholder: 'Select a product',
            allowClear: true
        });

        
    });
    $(document).ready(function () {
    $('#transfer_type').change(function () {
        let type = $(this).val(); // Get the selected type

        // AJAX Request
        $.ajax({
            url: '{{ route("get-units-type") }}', // Use route directly
            method: 'GET',                  // HTTP method
            data: { type: type },           // Send type as a query parameter
            success: function (response) {
                // Populate From Location
                let fromOptions = '<option value="">Select Location</option>';
                response.from.forEach(function (location) {
                    fromOptions += `<option value="${location.id}">${location.name}</option>`;
                });
                $('#select_from_bin').html(fromOptions);

                // Populate To Location
                let toOptions = '<option value="">Select Location</option>';
                response.to.forEach(function (location) {
                    toOptions += `<option value="${location.id}">${location.name}</option>`;
                });
                $('#select_to_bin').html(toOptions);
            },
            error: function (xhr, status, error) {
                console.error('Error:', error); // Log error in console
                alert('Failed to load locations. Please try again.'); // User-friendly error message
            }
        });
    });

    // Trigger change event on page load to load initial options
    // $('#transfer_type').trigger('change');
});

</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const fromSelect = document.getElementById('select_from_bin');
        const toSelect = document.getElementById('select_to_bin');

        function validateDifferentLocations() {
            if (fromSelect.value === toSelect.value) {
                alert('From Location and To Location cannot be the same.');
                toSelect.value = ''; // or reset to default option if you have one
                return false;
            }
            return true;
        }

        // Validate on change
        fromSelect.addEventListener('change', validateDifferentLocations);
        toSelect.addEventListener('change', validateDifferentLocations);

        // If using form submission, add validation there too
        document.querySelector('form').addEventListener('submit', function (e) {
            if (!validateDifferentLocations()) {
                e.preventDefault(); // prevent form submission
            }
        });
    });
</script>

<script>
$(document).ready(function () {
    $('.select2').select2();

$('#componentTable').on('change', 'select[name="product_id[]"], select[name="unit[]"]', function () {
    let row = $(this).closest('tr');
    fetchStock(row);
});

$('#componentTable').on('input', '.batch_code', function () {
    let row = $(this).closest('tr');
    fetchStock(row);
});

function fetchStock(row) {
    let productId = row.find('select[name="product_id[]"]').val();
    let unit = row.find('select[name="unit[]"]').val();
    let batchCode = row.find('.batch_code').val();
   const fromSelect = $('#select_from_bin').val(); 

    if (productId && unit) {
        $.ajax({
            url: '{{ url("bin-shift/get-stock") }}',
            method: 'POST',
            data: {
                product_id: productId,
                unit: unit,
                batch_code: batchCode,
                fromSelect: fromSelect,
                _token: '{{ csrf_token() }}'
            },
            success: function (response) {
                row.find('.stock-cell').text(response.stock);
                row.find('input[name="quantity[]"]').attr('max', response.stock);
            }
        });
    }
}


    // Validate on quantity input
$('#componentTable').on('input', 'input[name="quantity[]"]', function () {
    let row = $(this).closest('tr');

    // Get and clean stock value
    let stockText = row.find('.stock-cell').text().trim();
    let maxStock = parseFloat(stockText.replace(/[^0-9.]/g, '')) || 0;

    // Get entered quantity
    let qty = parseFloat($(this).val()) || 0;

    // Debug (optional)
    // console.log('Stock:', maxStock, 'Qty:', qty);

    // Compare
    if (qty > maxStock) {
        alert('Entered quantity exceeds available stock!');
        $(this).val(maxStock);
    }
});

});
</script>
<script>
$(document).on('change', 'select[name="unit[]"]', function () {
    const row = $(this).closest('tr');
    const productId = row.find('select[name="product_id[]"]').val();
    const unit = $(this).val();
    const fromSelect = $('#select_from_bin').val();

    if (!productId || !unit) return;

    $.ajax({
        url: "{{ url('bin-shift/get-stock-batchwise') }}",
        method: 'POST',
        data: {
            product_id: productId,
            unit: unit,
            fromSelect: fromSelect,
            _token: '{{ csrf_token() }}'
        },
        success: function (response) {
            let html = `<table class="table table-bordered table-hover">
                          <thead>
                            <tr><th>Batch Code</th><th>Expiry</th><th>Available Qty</th></tr>
                          </thead><tbody>`;

            if (response.stock && response.stock.length) {
                response.stock.forEach(row => {
                    html += `<tr class="select-stock-row" 
                                 data-batch="${row.batch_code}" 
                                 data-expiry="${row.expiry}" 
                                 data-qty="${row.qty}">
                                <td>${row.batch_code}</td>
                                <td>${row.expiry}</td>
                                <td>${row.qty}</td>
                            </tr>`;
                });
            } else {
                html += `<tr><td colspan="3">No stock found</td></tr>`;
            }

            html += `</tbody></table>`;
            $('#stockModalBody').html(html);

            // Store the current row globally to use later
            window.currentStockRow = row;

            $('#stockModal').modal('show');
        },
        error: function () {
            alert("Failed to load stock data.");
        }
    });
});


$(document).on('click', '.select-stock-row', function () {
    const batch = $(this).data('batch');
    const expiry = $(this).data('expiry');
    const qty = $(this).data('qty');

    if (window.currentStockRow) {
        window.currentStockRow.find('input.batch_code').val(batch);
        window.currentStockRow.find('input.expiry').val(expiry);
        window.currentStockRow.find('.stock-cell').text(qty);
    }
window.currentStockRow.find('input.quantity').focus();
    $('#stockModal').modal('hide');
});
</script>

<script>
$(document).on('change', '.batch_code, .expiry', function () {
    const row = $(this).closest('tr');

    const productId = row.find('select[name="product_id[]"]').val();
    const unit = row.find('select[name="unit[]"]').val();
    const batchCode = row.find('input[name="batch_code[]"]').val();
    const expiry = row.find('input[name="expiry[]"]').val();
    const fromLocation = $('#select_from_bin').val();

    if (!productId || !unit || !batchCode || !expiry || !fromLocation) {
        return;
    }

    $.ajax({
        url: '{{ route("bin-shift.check.stock") }}',
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            product_id: productId,
            unit: unit,
            batch_code: batchCode,
            expiry: expiry,
            fromSelect: fromLocation
        },
        success: function (response) {
            if (!response.valid) {
                alert('Stock not available for this batch and expiry!');
                row.find('.batch_code').val('');
                row.find('.expiry').val('');
                row.find('.stock-cell').text('0');
            } else {
                row.find('.stock-cell').text(response.available_qty);
            }
        }
    });
});
</script>


<script>
// (2026-11-12) bin-shift stock lookups are per customer
(function waitJq() {
  if (!window.jQuery) return setTimeout(waitJq, 50);
  jQuery.ajaxPrefilter(function (o) {
    if (o.url && o.url.indexOf('bin-shift') > -1 && typeof o.data === 'string') {
      o.data += (o.data ? '&' : '') + 'customer_id=' + encodeURIComponent(jQuery('#bs_customer').val() || '');
    }
  });
})();
</script>
@endsection