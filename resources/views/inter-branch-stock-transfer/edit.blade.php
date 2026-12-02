@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable th, #componentTable td {
        vertical-align: middle;
        padding: 6px 8px;
    }
    .disabled-field {
        background-color: #e9ecef;
        opacity: 0.8;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit inter-branch stock transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('inter-branch-stock-transfer.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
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

                    <form class="form-sample" action="{{ route('inter-branch-stock-transfer.update', $transfer->id) }}" method="post">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <input type="hidden" name="from_branch_id" id="from_branch_id" value="{{ $transfer->from_branch_id }}">
                         <input type="hidden" name="user_branch_id" id="user_branch_id">

                        
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Transfer No</label>
                                    <input type="text" class="form-control" name="invoice_no" 
                                           value="{{ $transfer->invoice_no}}" required readonly>
                                </div>
                            </div>
                          <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Transfer Date</label>
                                    <input type="date" class="form-control" name="transfer_date" 
                                           value="{{ old('transfer_date', $transfer->transfer_date) }}" required>
                                </div>
                            </div>
                            <!-- From Branch (Read-only) -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">From Branch</label>
                                    <input type="text" class="form-control disabled-field" 
                                           value="{{ $transfer->fromBranch->branch_name ?? 'N/A' }}" readonly disabled>
                                </div>
                            </div>
                            
                            <!-- To Branch -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Select To Branch</label>
                                    <select class="form-control" name="to_branch_id" id="to_branch_id" required>
                                        <option value="">Select Branch</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" 
                                                {{ old('to_branch_id', $transfer->to_branch_id) == $branch->id ? 'selected' : '' }}>
                                                {{ $branch->branch_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <!-- From Location -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Select From Location</label>
                                    <select class="form-control" name="from_location_id" id="from_location_id" required>
                                        <option value="">Select Location</option>
                                        @foreach($fromLocations as $location)
                                            <option value="{{ $location->id }}" 
                                                {{ old('from_location_id', $transfer->from_location_id) == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <!-- To Location -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Select To Location</label>
                                    <select class="form-control" name="to_location_id" id="to_location_id" required>
                                        <option value="">Select Location</option>
                                        @foreach($toLocations as $location)
                                            <option value="{{ $location->id }}" 
                                                {{ old('to_location_id', $transfer->to_location_id) == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Date -->
                            
                            
                            <!-- Narration -->
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="col-form-label">Narration</label>
                                    <textarea class="form-control" name="narration" rows="3">{{ old('narration', $transfer->narration) }}</textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div id="components">
                            <table class="table table-striped mt-3" id="componentTable" width="100%">
                                <thead>
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 40%;">Product</th>
                                        <th style="width: 20%;">Unit</th>
                                        <th style="width: 20%;">Quantity</th>
                                        <th style="width: 15%;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transfer->detail as $key => $detail)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>
                                            <select class="form-control select2" name="product_id[]" required>
                                                <option value="">Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" 
                                                        data-unit-url="{{ route('get-units', $product->id) }}"
                                                        {{ $detail->product_id == $product->id ? 'selected' : '' }}>
                                                        {{ $product->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-control unit-select" name="unit_id[]" required>
                                                <option value="">Select Unit</option>
                                                @if($detail->unit_id)
                                                    @php
                                                        $units = App\Models\Unit::where('id', $detail->unit_id)->get();
                                                    @endphp
                                                    @foreach($units as $unit)
                                                        <option value="{{ $unit->id }}" selected>{{ $unit->name }}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control quantity" 
                                                   name="quantity[]" step="any" 
                                                   value="{{ old("quantity.$key", $detail->quantity) }}" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger removeRowBtn">
                                                <i class="mdi mdi-delete"></i> Remove
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-primary" id="addComponentRowBtn">
                                <i class="mdi mdi-plus"></i> Add New Row
                            </button>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-md-12 text-right">
                                <a href="{{ route('inter-branch-stock-transfer.show', $transfer->id) }}" class="btn btn-secondary">
                                    <i class="mdi mdi-cancel"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-content-save"></i> Update Transfer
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
    // Initialize Select2 for existing selects
    $('.select2').select2({
        placeholder: 'Select a product',
        allowClear: true,
        width: '100%'
    });
    
    // Function to get selected branch from layout
    function getSelectedBranch() {
        // Try to get from localStorage first (since layout saves it)
        var savedBranch = localStorage.getItem('selectedBranch');
        if (savedBranch && savedBranch !== '' && savedBranch !== 'null') {
            return savedBranch;
        }
        
        // Fallback to dropdown value
        var branchSelect = $('#branchSelector');
        if (branchSelect.length && branchSelect.val()) {
            return branchSelect.val();
        }
        
        // Final fallback to PHP value from the transfer
        return '{{ $transfer->from_branch_id }}';
    }
    
    // Function to get selected branch name
    function getSelectedBranchName() {
        var branchSelect = $('#branchSelector');
        if (branchSelect.length && branchSelect.val()) {
            return branchSelect.find('option:selected').text();
        }
        return '{{ $transfer->fromBranch->branch_name ?? "" }}';
    }
    
    // Set branch values function
    function setBranchValues() {
        var branchId = getSelectedBranch();
        var branchName = getSelectedBranchName();
        
        console.log('Setting branch values - ID:', branchId, 'Name:', branchName);
        
        $('#from_branch_id').val(branchId);
        $('#user_branch_id').val(branchId);
        
        // Update the disabled from branch display
        $('.disabled-field').each(function() {
            if ($(this).closest('.form-group').find('label').text().trim() === 'From Branch') {
                $(this).val(branchName);
            }
        });
        
        // Remove current branch from To Branch dropdown
        $('#to_branch_id option').show();
        $('#to_branch_id option[value="' + branchId + '"]').hide();
        
        // Clear selection if same branch selected
        if ($('#to_branch_id').val() == branchId) {
            $('#to_branch_id').val('');
            $('#to_location_id').empty();
            $('#to_location_id').append('<option value="">First select To Branch</option>');
            $('#to_location_id').prop('disabled', true);
        }
    }
    
    // Small delay to ensure layout scripts have run
    setTimeout(function() {
        setBranchValues();
    }, 100);
    
    // Also set when branch selector changes in layout
    $(document).on('change', '#branchSelector', function() {
        if (confirm('Changing branch will reset the To Branch and To Location selections. Continue?')) {
            setBranchValues();
            // Reset to location
            $('#to_location_id').empty();
            $('#to_location_id').append('<option value="">First select To Branch</option>');
            $('#to_location_id').prop('disabled', true);
        } else {
            // Revert the branch selector to previous value
            var previousValue = $('#from_branch_id').val();
            $('#branchSelector').val(previousValue);
        }
    });
    
    // Load initial units for existing rows
    function loadExistingUnits() {
        $('#componentTable tbody tr').each(function() {
            let row = $(this);
            let productSelect = row.find('select[name="product_id[]"]');
            let productId = productSelect.val();
            let unitSelect = row.find('select[name="unit_id[]"]');
            let selectedUnit = unitSelect.val();
            
            if (productId) {
                $.ajax({
                    url: '{{ str_replace("/__ID__", "", route("get-units", "__ID__")) }}/' + productId,
                    type: 'GET',
                    success: function(response) {
                        unitSelect.html('<option value="">Select Unit</option>');
                        if (response.units && response.units.length > 0) {
                            response.units.forEach(function(unit) {
                                let selected = (unit.id == selectedUnit) ? 'selected' : '';
                                unitSelect.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                            });
                        }
                    },
                    error: function() {
                        console.error('Failed to load units for product: ' + productId);
                    }
                });
            }
        });
    }
    
    // Load To Locations when To Branch is changed
    $('#to_branch_id').on('change', function() {
        var branchId = $(this).val();
        var toLocationSelect = $('#to_location_id');
        var currentToLocation = '{{ $transfer->to_location_id }}';
        
        if (branchId) {
            $.ajax({
                url: '{{ route("inter-branch-stock-transfer.get-locations-by-branch") }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    branch_id: branchId
                },
                success: function(response) {
                    toLocationSelect.empty();
                    toLocationSelect.append('<option value="">Select Location</option>');
                    toLocationSelect.prop('disabled', false);
                    
                    $.each(response, function(key, location) {
                        let selected = (location.id == currentToLocation) ? 'selected' : '';
                        toLocationSelect.append(`<option value="${location.id}" ${selected}>${location.name}</option>`);
                    });
                },
                error: function() {
                    alert('Failed to load locations');
                }
            });
        } else {
            toLocationSelect.empty();
            toLocationSelect.append('<option value="">First select To Branch</option>');
            toLocationSelect.prop('disabled', true);
        }
    });
    
    // Load units when product is selected
    $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        let unitSelect = row.find('select[name="unit_id[]"]');
        
        unitSelect.html('<option value="">Select Unit</option>');
        
        if (productId) {
            $.ajax({
                url: '{{ str_replace("/__ID__", "", route("get-units", "__ID__")) }}/' + productId,
                type: 'GET',
                success: function(response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    } else {
                        unitSelect.append('<option value="">No units available</option>');
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });
    
    // Add new row
    $('#addComponentRowBtn').on('click', function() {
        let rowCount = $('#componentTable tbody tr').length;
        let newRow = `
            <tr>
                <td>${rowCount + 1}</td>
                <td>
                    <select class="form-control select2" name="product_id[]" required>
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control unit-select" name="unit_id[]" required>
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control quantity" name="quantity[]" step="any" required>
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn">
                        <i class="mdi mdi-delete"></i> Remove
                    </button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        
        // Initialize Select2 for new row
        $('#componentTable tbody tr:last-child .select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
    });
    
    // Remove row
    $('#componentTable').on('click', '.removeRowBtn', function() {
        if ($('#componentTable tbody tr').length > 1) {
            $(this).closest('tr').remove();
            // Re-index rows
            $('#componentTable tbody tr').each(function(index) {
                $(this).find('td:first').text(index + 1);
            });
        } else {
            alert('You cannot remove the last row. At least one product is required.');
        }
    });
    
    // Validate different branches and locations
    function validateBranchesAndLocations() {
        let fromBranchId = $('#from_branch_id').val();
        let toBranchId = $('#to_branch_id').val();
        let fromLocationId = $('#from_location_id').val();
        let toLocationId = $('#to_location_id').val();
        let isValid = true;
        
        // Branch validation - Cannot be same
        if (fromBranchId && toBranchId && fromBranchId == toBranchId) {
            alert('❌ From Branch and To Branch cannot be the same!');
            $('#to_branch_id').val('');
            $('#to_location_id').empty();
            $('#to_location_id').append('<option value="">First select To Branch</option>');
            $('#to_location_id').prop('disabled', true);
            isValid = false;
        }
        
        // Location validation - Cannot be same
        if (fromLocationId && toLocationId && fromLocationId == toLocationId) {
            alert('❌ From Location and To Location cannot be the same!');
            $('#to_location_id').val('');
            isValid = false;
        }
        
        return isValid;
    }
    
    // Attach validation events
    $('#to_branch_id').on('change', validateBranchesAndLocations);
    $('#from_location_id').on('change', function() {
        if ($('#to_location_id').val()) {
            validateBranchesAndLocations();
        }
    });
    $('#to_location_id').on('change', validateBranchesAndLocations);
    
    // Form submission validation
    $('form').on('submit', function(e) {
        // Validate branches and locations
        if (!validateBranchesAndLocations()) {
            e.preventDefault();
            return false;
        }
        
        // Validate at least one product
        let hasProduct = false;
        $('#componentTable tbody tr').each(function() {
            if ($(this).find('select[name="product_id[]"]').val()) {
                hasProduct = true;
            }
        });
        
        if (!hasProduct) {
            alert('❌ Please add at least one product to transfer.');
            e.preventDefault();
            return false;
        }
        
        // Validate all quantities are positive
        let isValid = true;
        $('#componentTable tbody tr').each(function() {
            let quantity = $(this).find('input[name="quantity[]"]').val();
            if (quantity && parseFloat(quantity) <= 0) {
                alert('❌ Quantity must be greater than 0');
                isValid = false;
                return false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            return false;
        }
        
        return confirm('✅ Are you sure you want to update this transfer?');
    });
    
    // Prevent negative quantities
    $(document).on('input', 'input[name="quantity[]"]', function() {
        if (this.value < 0) {
            this.value = 0;
        }
    });
    
    // Load existing units after a short delay
    setTimeout(function() {
        loadExistingUnits();
    }, 200);
});
</script>
@endsection