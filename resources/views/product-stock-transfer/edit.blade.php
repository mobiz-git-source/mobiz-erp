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
      <div class="mz-hero"><div><h1>Edit Transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('stock-transfer/list')])</div></div>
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
                    
                    <form class="form-sample" action="{{ route('product-stock-transfer.update', $bom->id) }}" method="post">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <!-- From Location -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="col-form-label required">Select From Location</label>
                                    <select class="form-control" name="select_from_location" id="select_from_location">
                                        <option value="">Select Location</option>
                                        @foreach($fromLocations as $from)
                                            <option value="{{ $from->id }}" {{ $bom->select_from_location == $from->id ? 'selected' : '' }}>{{ $from->name }}</option>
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
                                            <option value="{{ $to->id }}" data-location="{{ $to->location }}" {{ $bom->select_to_location == $to->id ? 'selected' : '' }}>{{ $to->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Date -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="col-form-label required">Date</label>
                                    <input type="date" class="form-control in_date" name="in_date" value="{{ $bom->in_date }}">
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="col-form-label required">Narration</label>
                                    <input type="text" class="form-control" name="narration" value="{{ $bom->narration }}">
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
                                    @foreach($bom->detail as $key => $detail)
                                   <tr data-unit="{{ $detail->unit_id }}">
                                        <td>
                                            <select class="form-control select2" name="product_id[]">
                                                <option value="">Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" data-type="{{ $product->product_type }}" {{ $detail->product_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                      <td>
                                        <select class="form-control" name="unit[]">
    <option value="">Select Unit</option>
</select>
                                      </td>
                                       
                                        <td width="15%">
                                            <input type="text" class="form-control quantity" name="quantity[]" value="{{ $detail->quantity }}">
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group mt-3">
                                        <button type="button" class="btn btn-primary" id="addComponentRowBtn">
                                            <i class="mdi mdi-plus"></i> Add New Row
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 text-end">
                                <button type="submit" class="btn btn-success mt-3">
                                    <i class="fas fa-save"></i> Update
                                </button>
                            </div>
                        </div>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize Select2
    function initializeSelect2() {
        $('.select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%' 
        });
    }
    initializeSelect2();
    
    // Load units for existing rows
    function loadUnitsForExistingRows() {
        $('#componentTable tbody tr').each(function() {
            let row = $(this);
            let productId = row.find('select[name="product_id[]"]').val();
            let selectedUnit = row.data('unit');

            if (productId) {
                $.ajax({
                    url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                    type: 'GET',
                    async: false, // Make synchronous to ensure units load before filtering
                    success: function(response) {
                        let unitDropdown = row.find('select[name="unit[]"]');
                        unitDropdown.html('<option value="">Select Unit</option>');
                        
                        if (response.units.length > 0) {
                            response.units.forEach(function(unit) {
                                let selected = unit.id == selectedUnit ? 'selected' : '';
                                unitDropdown.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                            });
                        }
                    },
                    error: function() {
                        // Silent fail
                    }
                });
            }
        });
    }
    
    // Function to filter products for a specific row
    function filterProductsForRow(row) {
        let selectedLocation = $('#select_to_location option:selected').data('location');
        let productDropdown = row.find('select[name="product_id[]"]');
        
        // Store current selected value
        let currentValue = productDropdown.val();
        
        // Get all product options from the dropdown
        let allOptions = productDropdown.find('option');
        let optionsToShow = [];
        
        // Filter options based on location
        if (selectedLocation === 'Production') {
            // When location is Production, hide Raw-Materials
            allOptions.each(function() {
                let productType = $(this).data('type');
                if (productType !== 'Raw-Materials') {
                    optionsToShow.push($(this).clone());
                }
            });
        } else {
            // Show all options
            allOptions.each(function() {
                optionsToShow.push($(this).clone());
            });
        }
        
        // Clear dropdown and add filtered options
        productDropdown.empty();
        optionsToShow.forEach(function(option) {
            productDropdown.append(option);
        });
        
        // Restore selected value if it exists in filtered options
        if (currentValue) {
            let exists = optionsToShow.some(function(option) {
                return option.val() == currentValue;
            });
            if (exists) {
                productDropdown.val(currentValue);
            } else {
                // If selected value was removed, reset the dropdown
                productDropdown.val('');
                // Clear unit dropdown
                row.find('select[name="unit[]"]').html('<option value="">Select Unit</option>');
            }
        }
        
        // Refresh select2
        productDropdown.trigger('change.select2');
    }
    
    // Function to apply filtering to all rows
    function applyFilteringToAllRows() {
        $('#componentTable tbody tr').each(function() {
            filterProductsForRow($(this));
        });
    }
    
    // Load units for existing rows and then apply filtering
    function initializeExistingRows() {
        // First load units for all existing rows
        let deferreds = [];
        $('#componentTable tbody tr').each(function() {
            let row = $(this);
            let productId = row.find('select[name="product_id[]"]').val();
            let selectedUnit = row.data('unit');

            if (productId) {
                let deferred = $.ajax({
                    url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                    type: 'GET',
                    success: function(response) {
                        let unitDropdown = row.find('select[name="unit[]"]');
                        unitDropdown.html('<option value="">Select Unit</option>');
                        
                        if (response.units.length > 0) {
                            response.units.forEach(function(unit) {
                                let selected = unit.id == selectedUnit ? 'selected' : '';
                                unitDropdown.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                            });
                        }
                    }
                });
                deferreds.push(deferred);
            }
        });
        
        // After all units are loaded, apply filtering
        $.when.apply($, deferreds).done(function() {
            applyFilteringToAllRows();
        });
    }
    
    // Handle product change
    $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        
        // Clear the Unit dropdown
        row.find('select[name="unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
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

    // Add keypress validation for quantity
    $('#componentTable').on('keypress', 'input.quantity', function(e) {
        if (e.which !== 46 && e.which !== 8 && e.which !== 0 && (e.which < 48 || e.which > 57)) {
            e.preventDefault();
        }
    });

    // Add new row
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
                    <select class="form-control" name="unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td width="15%">
                    <input type="text" name="quantity[]" class="form-control quantity">
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        
        // Initialize select2 for new row
        let newRowElement = $('#componentTable tbody tr:last-child');
        newRowElement.find('.select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
        
        // Apply filtering to the new row
        filterProductsForRow(newRowElement);
    });

    // Remove row
    $('#componentTable').on('click', '.removeRowBtn', function() {
        if ($('#componentTable tbody tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            alert('You must have at least one row.');
        }
    });

    // Validate different locations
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

    if (fromSelect) {
        fromSelect.addEventListener('change', function() {
            validateDifferentLocations();
        });
    }
    
    if (toSelect) {
        toSelect.addEventListener('change', function() {
            validateDifferentLocations();
            // Apply filtering when location changes
            applyFilteringToAllRows();
        });
    }

    // Form submission validation
    $('form').on('submit', function(e) {
        if (!validateDifferentLocations()) {
            e.preventDefault();
            return false;
        }
        
        // Check if at least one row has product selected
        let hasProduct = false;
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

    // Initialize page with existing data
    initializeExistingRows();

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