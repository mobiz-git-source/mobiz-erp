@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Material Expense</h1></div><div class="mz-right"></div></div>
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
                        
                        <!-- Error Messages -->
                        @if ($errors->any())
                        <div class="alert alert-danger py-2 mb-2">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        
                        @if(session('error'))
                        <div class="alert alert-danger py-2 mb-2">
                            {{ session('error') }}
                        </div>
                        @endif
                        
                        @if($materialExpense->status == '2')
                            <div class="alert alert-warning">
                                <i class="mdi mdi-alert-circle"></i> This expense is confirmed and cannot be edited.
                            </div>
                        @else
                        
                        <form action="{{ route('material-expenses.update', $materialExpense->id) }}" method="POST" id="materialExpenseForm">
                            @csrf
                            @method('PUT')
                             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <!-- Header Section -->
                            <div class="card mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="date">Date *</label>
                                                <input type="date" class="form-control form-control-sm" id="date" name="date" 
                                                       value="{{ old('date', $materialExpense->date->format('Y-m-d')) }}" required>
                                                @error('date')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Total Amount</label>
                                                <div class="form-control form-control-sm bg-light font-weight-bold" id="totalAmountDisplay">{{ number_format($materialExpense->total_amount, $currencyDecimals) }}</div>
                                                <input type="hidden" id="total_amount" name="total_amount" value="{{ $materialExpense->total_amount }}">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Warehouse</label>
                                                <select class="form-control select-2" name="warehouse_id" required>
                                                    <option value="">Select Warehouse</option>
                                                    @foreach($warehouses as $warehouse)
                                                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $materialExpense->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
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
                                                <textarea class="form-control form-control-sm" id="narration" name="narration" rows="2">{{ old('narration', $materialExpense->narration) }}</textarea>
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
                                <h5 class="card-header">Expense Details</h5>
                                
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
                                                @foreach($materialExpense->details as $index => $detail)
                                                <tr id="row-{{ $index }}">
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>
                                                        <select class="form-control form-control-sm product-select select-2" 
                                                                name="products[{{ $index }}][product_id]" 
                                                                data-row="{{ $index }}"
                                                                required>
                                                            <option value="">Select Product</option>
                                                            @foreach($consumableProducts as $product)
                                                                <option value="{{ $product->id }}" 
                                                                        {{ old('products.' . $index . '.product_id', $detail->product_id) == $product->id ? 'selected' : '' }}>
                                                                    {{ $product->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select class="form-control form-control-sm unit-select select-2" 
                                                                name="products[{{ $index }}][unit_id]" 
                                                                data-row="{{ $index }}"
                                                                required>
                                                            <option value="">Select Unit</option>
                                                            @if($detail->unit)
                                                                <option value="{{ $detail->unit_id }}" selected>{{ $detail->unit->name ?? 'Unit' }}</option>
                                                            @endif
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" class="form-control form-control-sm quantity"
                                                                name="products[{{ $index }}][quantity]" 
                                                                step="0.01" min="0.01"
                                                                value="{{ old('products.' . $index . '.quantity', $detail->quantity) }}" 
                                                                required
                                                                oninput="calculateAmount({{ $index }})">
                                                    </td>
                                                    <td>
                                                        <input type="number" class="form-control form-control-sm rate"
                                                                name="products[{{ $index }}][rate]" 
                                                                step="0.01" min="0"
                                                                value="{{ old('products.' . $index . '.rate', $detail->rate) }}" 
                                                                required
                                                                oninput="calculateAmount({{ $index }})">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control form-control-sm amount" 
                                                               value="{{ number_format($detail->amount, $currencyDecimals) }}" readonly>
                                                        <input type="hidden" class="amount-input" 
                                                               name="products[{{ $index }}][amount]" 
                                                               value="{{ $detail->amount }}">
                                                    </td>
                                                    <td>
                                                        <select class="form-control form-control-sm select-2" 
                                                                name="products[{{ $index }}][expense_gl_id]" 
                                                                required>
                                                            <option value="">Select GL</option>
                                                            @foreach($expenseGLs as $gl)
                                                                <option value="{{ $gl->id }}" 
                                                                        {{ old('products.' . $index . '.expense_gl_id', $detail->expense_gl_id) == $gl->id ? 'selected' : '' }}>
                                                                    {{ $gl->name }} ({{ $gl->Code }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td class="text-center">
                                                        @if($loop->first && $materialExpense->details->count() === 1)
                                                            <button type="button" class="btn btn-sm btn-danger" onclick="removeRow({{ $index }})" disabled>
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        @else
                                                            <button type="button" class="btn btn-sm btn-danger" onclick="removeRow({{ $index }})">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <button type="button" class="btn btn-sm btn-primary" onclick="addProductRow()">
                                        <i class="mdi mdi-plus"></i> Add Product
                                    </button>
                                    
                                    <div class="row mt-4">
                                        <div class="col-md-12">
                                            <button type="submit" class="btn btn-primary mr-2">
                                                <i class="mdi mdi-content-save"></i> Update Material Expense
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
     const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    let rowCount = {{ $materialExpense->details->count() }};
    const expenseGLs = @json($expenseGLs);
    const consumableProducts = @json($consumableProducts);
    
    // Initialize Select2
    function initSelect2() {
        $('.select-2').select2({
            placeholder: "Select",
            width: '100%'
        });
    }
    
    // Load units for existing rows
    function loadUnitsForExistingRows() {
        $('.product-select').each(function() {
            const row = $(this).closest('tr');
            const productId = $(this).val();
            const unitSelect = row.find('.unit-select');
            const selectedUnitId = unitSelect.val();
            
            if (productId) {
                loadUnits(productId, unitSelect, selectedUnitId);
            }
        });
    }
    
    // Load units function
    function loadUnits(productId, unitSelect, selectedUnitId = null) {
        unitSelect.html('<option value="">Loading units...</option>').prop('disabled', true);
        
        $.ajax({
            url: '{{ str_replace("/__ID__", "", route("get-units", "__ID__")) }}/' + productId,
            type: 'GET',
            success: function(response) {
                unitSelect.html('<option value="">Select Unit</option>');
                
                if (response.units && response.units.length > 0) {
                    response.units.forEach(function(unit) {
                        const selected = (selectedUnitId && unit.id == selectedUnitId) ? 'selected' : '';
                        unitSelect.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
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
    }
    
    // Add new row
    function addProductRow() {
        const newRow = `
            <tr id="row-${rowCount}">
                <td class="text-center">${rowCount + 1}</td>
                <td>
                    <select class="form-control form-control-sm product-select select-2" 
                            name="products[${rowCount}][product_id]" 
                            data-row="${rowCount}"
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
                            name="products[${rowCount}][unit_id]" 
                            data-row="${rowCount}"
                            required>
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm quantity"
                            name="products[${rowCount}][quantity]" 
                            step="0.01" min="0.01"
                            value="1" required
                            oninput="calculateAmount(${rowCount})">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm rate"
                            name="products[${rowCount}][rate]" 
                            step="0.01" min="0"
                            value="0" required
                            oninput="calculateAmount(${rowCount})">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm amount" value="0.00" readonly>
                    <input type="hidden" class="amount-input" name="products[${rowCount}][amount]" value="0">
                </td>
                <td>
                    <select class="form-control form-control-sm select-2" 
                            name="products[${rowCount}][expense_gl_id]" 
                            required>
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
        
        // Reinitialize Select2 for new row
        $('#row-' + rowCount).find('.select-2').select2({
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
        const rowIndex = row.attr('id').split('-')[1];
        
        if (productId) {
            loadUnits(productId, unitSelect);
        } else {
            unitSelect.html('<option value="">Select Unit</option>').prop('disabled', true);
        }
    });
    
    // Calculate amount
    function calculateAmount(rowIndex) {
        const quantity = parseFloat($(`#row-${rowIndex} .quantity`).val()) || 0;
        const rate = parseFloat($(`#row-${rowIndex} .rate`).val()) || 0;
        const amount = quantity * rate;
        
        $(`#row-${rowIndex} .amount`).val(amount.toFixed(currencyDecimals));
        $(`#row-${rowIndex} .amount-input`).val(amount.toFixed(currencyDecimals));
        
        updateTotalAmount();
    }
    
    // Update total amount
    function updateTotalAmount() {
        let total = 0;
        $('.amount-input').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        
        $('#totalAmountDisplay').text(total.toFixed(currencyDecimals));
        $('#total_amount').val(total.toFixed(currencyDecimals));
    }
    
    // Remove row
    function removeRow(rowIndex) {
        if (rowCount <= 1) {
            alert('At least one product is required');
            return;
        }
        
        $(`#row-${rowIndex}`).remove();
        rowCount--;
        
        // Reindex rows
        $('#productRows tr').each(function(index) {
            $(this).attr('id', 'row-' + index);
            $(this).find('td:first').text(index + 1);
            
            // Update name attributes
            $(this).find('select, input').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
                }
            });
            
            // Update data-row attributes
            $(this).find('.product-select, .unit-select').attr('data-row', index);
            
            // Update onclick for remove button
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
        // Initialize Select2
        initSelect2();
        
        // Load units for existing rows
        loadUnitsForExistingRows();
        
        // Calculate amounts for existing rows
        for(let i = 0; i < rowCount; i++) {
            calculateAmount(i);
        }
        
        // Date picker initialization (if using flatpickr)
        if (typeof flatpickr !== 'undefined') {
            flatpickr("#date", {
                dateFormat: "Y-m-d",
                defaultDate: "today"
            });
        }
    });
</script>
@endsection