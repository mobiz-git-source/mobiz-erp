@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Material Expense</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
      <div>
        <div class="skin-body">
                        <div class="row">
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                                
                            </div>
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                                <a href="{{ route('material-expenses.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="mdi mdi-arrow-left"></i> Back to List
                                </a>
                            </div>
                        </div>
                        
                        <form action="{{ route('material-expenses.store') }}" method="POST" id="materialExpenseForm">
                            @csrf
                             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <!-- Header Section -->
                            <div class="card mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="date">Date *</label>
                                                <input type="date" class="form-control form-control-sm" id="date" name="date"
                                                        value="{{ old('date', date('Y-m-d')) }}" required>
                                                @error('date')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Total Amount</label>
                                                <div class="form-control form-control-sm bg-light font-weight-bold" id="totalAmountDisplay">0.00</div>
                                                <input type="hidden" id="total_amount" name="total_amount" value="0">
                                            </div>
                                        </div>
                                         <div class="col-md-4">
                                            <div class="form-group">
                                                <label>warehouse</label>
                                                 <select class="form-control " name="warehouse_id" required>
                <option value="">Select Warehouse</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                        {{ $warehouse->name ?? 'Warehouse ' . $warehouse->id }}
                    </option>
                @endforeach
            </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="narration">Narration</label>
                                                <textarea class="form-control form-control-sm" id="narration" name="narration" rows="2">{{ old('narration') }}</textarea>
                                                @error('narration')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Details Section -->
                            <div class="card">
                                <h5 class="mb-0">Expense Details</h5>
                                
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered" id="productsTable">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th width="5%">#</th>
                                                    <th width="20%">Product *</th>
                                                    <th width="10%">Unit *</th>
                                                    <th width="12%">Quantity *</th>
                                                    <th width="12%">Rate *</th>
                                                    <th width="12%">Amount</th>
                                                    <th width="15%">Expense GL *</th>
                                                    <th width="5%">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="productRows">
                                                <!-- Initial row -->
                                                <tr id="row-0">
                                                    <td class="text-center">1</td>
                                                    <td>
                                                        <select class="form-control form-control-sm product-select select-2" 
                                                                name="products[0][product_id]" 
                                                                required>
                                                            <option value="">Select Product</option>
                                                            @foreach($consumableProducts as $product)
                                                                <option value="{{ $product->id }}">
                                                                    {{ $product->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select class="form-control form-control-sm unit-select select-2" 
                                                                name="products[0][unit_id]" 
                                                                required>
                                                            <option value="">Select Unit </option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" class="form-control form-control-sm quantity"
                                                                name="products[0][quantity]" step="0.01" min="0.01"
                                                                value="1" required
                                                                oninput="calculateAmount(0)">
                                                    </td>
                                                    <td>
                                                        <input type="number" class="form-control form-control-sm rate"
                                                                name="products[0][rate]" step="0.01" min="0"
                                                                value="0" required
                                                                oninput="calculateAmount(0)">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control form-control-sm amount" value="0.00" readonly>
                                                        <input type="hidden" class="amount-input" name="products[0][amount]" value="0">
                                                    </td>
                                                    <td>
                                                        <select class="form-control form-control-sm select-2" name="products[0][expense_gl_id]" required>
                                                            <option value="">Select GL</option>
                                                            @foreach($expenseGLs as $gl)
                                                                <option value="{{ $gl->id }}">
                                                                    {{ $gl->name }} ({{ $gl->Code }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeRow(0)" disabled>
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <button type="button" class="btn btn-sm btn-primary" onclick="addProductRow()">
                                        <i class="mdi mdi-plus"></i> Add Product
                                    </button>
                                    
                                    <div class="row mt-4">
                                        <div class="col-md-12">
                                            <button type="submit" class="btn btn-primary mr-2">
                                                <i class="mdi mdi-content-save"></i> Save Material Expense
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
     const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    let rowCount = 1;
    const expenseGLs = @json($expenseGLs);
    
    function addProductRow() {
        const newRow = `
            <tr id="row-${rowCount}">
                <td class="text-center">${rowCount + 1}</td>
                <td>
                    <select class="form-control form-control-sm product-select select-2" 
                            name="products[${rowCount}][product_id]" 
                            required>
                        <option value="">Select Product</option>
                        @foreach($consumableProducts as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control select-2 form-control-sm unit-select " 
                            name="products[${rowCount}][unit_id]" 
                            required>
                        <option value="">Select Unit </option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm quantity"
                            name="products[${rowCount}][quantity]" step="0.01" min="0.01"
                            value="1" required oninput="calculateAmount(${rowCount})">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm rate"
                            name="products[${rowCount}][rate]" step="0.01" min="0"
                            value="0" required oninput="calculateAmount(${rowCount})">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm amount" value="0.00" readonly>
                    <input type="hidden" class="amount-input" name="products[${rowCount}][amount]" value="0">
                </td>
                <td>
                    <select class="form-control form-control-sm select-2" name="products[${rowCount}][expense_gl_id]" required>
                        <option value="">Select GL</option>
                        ${expenseGLs.map(gl => `
                            <option value="${gl.id}">${gl.name} (${gl.Code})</option>
                        `).join('')}
                    </select>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeRow(${rowCount})">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </td>
            </tr>
        `;
        
       $('#productRows').append(newRow);

    // 🔥 Reinitialize select2 for new row
    $('#row-' + rowCount + ' .select-2').select2({
        placeholder: "Select",
        width: '100%'
    });

    rowCount++;

    if (rowCount > 1) {
        $('#row-0 .btn-danger').prop('disabled', false);
    }
    }
    
    // Load units when product is selected
    $(document).on('change', '.product-select', function() {
        const productId = $(this).val();
        const row = $(this).closest('tr');
        const unitSelect = row.find('.unit-select');
        
        // Clear and disable unit select
        unitSelect.html('<option value="">Loading units...</option>').prop('disabled', true);
        
        if (!productId) {
            unitSelect.html('<option value="">Select Unit First</option>');
            return;
        }
        
        // Make AJAX call to get units
        $.ajax({
            url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
            type: 'GET',
            success: function(response) {
                unitSelect.html('<option value="">Select Unit</option>');
                
                if (response.units && response.units.length > 0) {
                    response.units.forEach(function(unit) {
                        unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
                    });
                    unitSelect.prop('disabled', false);
                } else {
                    unitSelect.html('<option value="">No units available</option>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading units:', error);
                unitSelect.html('<option value="">Error loading units</option>');
            }
        });
    });
    
    // Optional: You can still set a default rate when unit is selected, but keep it editable
    $(document).on('change', '.unit-select', function() {
        // This is optional - you can remove this if you don't want to set any default rate
        // const row = $(this).closest('tr');
        // You could set a default rate here if needed
    });
    
    function calculateAmount(rowIndex) {
        const quantity = parseFloat($(`#row-${rowIndex} .quantity`).val()) || 0;
        const rate = parseFloat($(`#row-${rowIndex} .rate`).val()) || 0;
        const amount = quantity * rate;
        
        $(`#row-${rowIndex} .amount`).val(amount.toFixed(currencyDecimals));
        $(`#row-${rowIndex} .amount-input`).val(amount.toFixed(currencyDecimals));
        
        updateTotalAmount();
    }
    
    function updateTotalAmount() {
        let total = 0;
        $('.amount-input').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        
        $('#totalAmountDisplay').text(total.toFixed(currencyDecimals));
        $('#total_amount').val(total.toFixed(currencyDecimals));
    }
    
    function removeRow(rowIndex) {
        if (rowCount <= 1) {
            alert('At least one product is required');
            return;
        }
        
        $(`#row-${rowIndex}`).remove();
        rowCount--;
        
        // Reindex rows and update serial numbers
        $('#productRows tr').each(function(index) {
            $(this).attr('id', 'row-' + index);
            $(this).find('td:first').text(index + 1);
            
            $(this).find('select, input').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
                }
            });
            
            $(this).find('button').attr('onclick', 'removeRow(' + index + ')');
        });
        
        // Disable delete button for first row if only one row remains
        if (rowCount === 1) {
            $('#row-0 .btn-danger').prop('disabled', true);
        }
        
        updateTotalAmount();
    }
    
    // Initialize on document ready
    $(document).ready(function() {
        // (2026-12-16) no own date picker here: the layout's date box (partials.mz-dates) already handles #date, and a
        // second flatpickr on it removed the visible box, so no date could be picked. The value defaults to today.
        
        // Calculate amount for first row
        calculateAmount(0);
        
        // Auto-focus on first product select
        $('#row-0 .product-select').focus();
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    $('.select-2').select2({
        placeholder: "Select ",
        width: '100%'
    });
});
</script>
@endsection