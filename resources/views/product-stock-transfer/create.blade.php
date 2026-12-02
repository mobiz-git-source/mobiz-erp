@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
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
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Stock Transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('stock-transfer/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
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
                    </div>
                    
                    <form class="form-sample" action="{{url('product-stock-transfer-store')}}" method="post">
                        {{csrf_field()}}
                        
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
                                    <label class="col-form-label required">Select From Location</label>
                                    <select class="form-control" name="select_from_location" id="select_from_location">
                                        <option value="">Select Location</option>
                                        @foreach($fromLocations as $from)
                                            <option value="{{ $from->id }}">{{ $from->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- To Location -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="col-form-label required">Select To Location</label>
                                    <select class="form-control" name="select_to_location" id="select_to_location">
                                        <option value="">Select Location</option>
                                        @foreach($toLocations as $to)
                                            <option value="{{ $to->id }}"  data-location="{{ $to->location }}">{{ $to->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="col-form-label required">Narration</label>
                                    <input type="text" class="form-control" name="narration">
                                </div>
                            </div>
                        </div>

                        <div id="components">
                            <table class="table table-striped mt-3" id="componentTable" width="100%">
                                <thead>
                                    <tr>
                                        <th style="width: 45%;">Product</th>
                                        <th style="width: 25%;">Unit</th>
                                        <th style="width: 20%;">Quantity</th>
                                        <th style="width: 10%;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select class="form-control select2" name="product_id[]">
                                                <option value="">Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" data-type="{{ $product->product_type }}">{{ $product->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-control unit-select" name="unit[]">
                                                <option value="">Select Unit</option>
                                            </select>
                                        </td>
                                        <td width="20%">
                                            <input type="number" class="form-control quantity" name="quantity[]" step="any">
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12 text-right">
                                <button type="submit" class="btn btn-primary mb-2 submit">
                                    Submit <i class="fas fa-save"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 for existing rows
    $('.select2').select2({
        placeholder: 'Select a product',
        allowClear: true,
        width: '100%'
    });
    
    // Load units when product is selected
    $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        
        // Clear the Unit dropdown
        row.find('select[name="unit[]"]').html('<option value="">Select Unit</option>');
        
        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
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
                <td>
                    <select class="form-control select2" name="product_id[]">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-type="{{ $product->product_type }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control unit-select" name="unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td width="20%">
                    <input type="number" class="form-control quantity" name="quantity[]" step="any">
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        
        // Reinitialize Select2 for dynamically added dropdown
        let newRowElement = $('#componentTable tbody tr:last-child');
        newRowElement.find('.select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
        
        // Apply filtering to the new row only
        filterProductsForRow(newRowElement);
    });
    
    // Remove row functionality
    $('#componentTable').on('click', '.removeRowBtn', function() {
        if ($('#componentTable tbody tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            alert('You must have at least one row.');
        }
    });
    
    // Validate that From and To locations are different
    const fromSelect = document.getElementById('select_from_location');
    const toSelect = document.getElementById('select_to_location');
    
    function validateDifferentLocations() {
        if (fromSelect.value && toSelect.value && fromSelect.value === toSelect.value) {
            alert('From Location and To Location cannot be the same.');
            toSelect.value = '';
            return false;
        }
        return true;
    }
    
    fromSelect.addEventListener('change', function() {
        validateDifferentLocations();
        // Reapply filtering when from location changes
        applyFilteringToAllRows();
    });
    
    toSelect.addEventListener('change', function() {
        validateDifferentLocations();
        // Apply filtering when to location changes
        applyFilteringToAllRows();
    });
    
    // Function to filter products for a specific row
    function filterProductsForRow(row) {
        let selectedLocation = $('#select_to_location option:selected').data('location');
        let productDropdown = row.find('select[name="product_id[]"]');
        
        // Store the current selected value
        let currentValue = productDropdown.val();
        
        // First, clear the select2 dropdown to remove all options
        productDropdown.empty();
        
        // Add the default option
        productDropdown.append('<option value="">Select Product</option>');
        
        // Get all product options from the original data
        let allProducts = [];
        @foreach($products as $product)
            allProducts.push({
                id: '{{ $product->id }}',
                name: '{{ $product->name }}',
                type: '{{ $product->product_type }}'
            });
        @endforeach
        
        // Filter products based on location
        let filteredProducts = allProducts;
        if (selectedLocation === 'Production') {
            // Exclude Raw-Materials when location is Production
            filteredProducts = allProducts.filter(function(product) {
                return product.type !== 'Raw-Materials';
            });
        }
        
        // Add filtered products to dropdown
        filteredProducts.forEach(function(product) {
            productDropdown.append(`<option value="${product.id}" data-type="${product.type}">${product.name}</option>`);
        });
        
        // If the current value is still valid, set it
        if (currentValue) {
            let exists = filteredProducts.some(function(product) {
                return product.id == currentValue;
            });
            if (exists) {
                productDropdown.val(currentValue).trigger('change');
            } else {
                // Clear unit dropdown if product was removed
                row.find('select[name="unit[]"]').html('<option value="">Select Unit</option>');
            }
        }
        
        // Refresh select2 to show updated options
        productDropdown.trigger('change.select2');
    }
    
    // Function to apply filtering to all rows
    function applyFilteringToAllRows() {
        $('#componentTable tbody tr').each(function() {
            filterProductsForRow($(this));
        });
    }
    
    // Form submission validation
    $('form').on('submit', function(e) {
        // Validate locations
        if (!validateDifferentLocations()) {
            e.preventDefault();
            return false;
        }
        
        // Check if at least one row has product selected
        let hasProduct = false;
        let hasQuantity = false;
        let allValid = true;
        
        $('#componentTable tbody tr').each(function() {
            let product = $(this).find('select[name="product_id[]"]').val();
            let quantity = $(this).find('input[name="quantity[]"]').val();
            let unit = $(this).find('select[name="unit[]"]').val();
            
            if (product) {
                hasProduct = true;
                if (!quantity || parseFloat(quantity) <= 0) {
                    allValid = false;
                    $(this).find('input[name="quantity[]"]').css('border-color', 'red');
                } else {
                    $(this).find('input[name="quantity[]"]').css('border-color', '');
                }
                
                if (!unit) {
                    allValid = false;
                    $(this).find('select[name="unit[]"]').css('border-color', 'red');
                } else {
                    $(this).find('select[name="unit[]"]').css('border-color', '');
                }
            }
        });
        
        if (!hasProduct) {
            alert('Please add at least one product to transfer.');
            e.preventDefault();
            return false;
        }
        
        if (!allValid) {
            alert('Please ensure all products have valid quantities and units selected.');
            e.preventDefault();
            return false;
        }
    });
    
    // Initial filtering when page loads
    setTimeout(function() {
        applyFilteringToAllRows();
    }, 100);
    
    // Quantity validation on input
    $('#componentTable').on('input', 'input[name="quantity[]"]', function() {
        let val = $(this).val();
        if (val && parseFloat(val) <= 0) {
            $(this).css('border-color', 'red');
        } else {
            $(this).css('border-color', '');
        }
    });
});
</script>
@endsection