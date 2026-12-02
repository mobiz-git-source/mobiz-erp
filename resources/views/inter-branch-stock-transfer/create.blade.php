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
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New inter-branch stock transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('inter-branch-stock-transfer.index')])</div></div>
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

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    <form class="form-sample" action="{{ route('inter-branch-stock-transfer.store') }}" method="post">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                       <input type="hidden" name="from_branch_id" id="from_branch_id">
                       <input type="hidden" name="user_branch_id" id="user_branch_id">
                        <div class="row">
                            <!-- From Branch (Read-only) -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">From Branch</label>
<input type="text" class="form-control"
       id="from_branch_name"
       readonly>                                    <!-- <small class="text-muted">Auto-filled from logged-in branch</small> -->
                                </div>
                            </div>
                            
                            <!-- To Branch -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">Select To Branch</label>
                                    <select class="form-control" name="to_branch_id" id="to_branch_id" required>
                                        <option value="">Select Branch</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" {{ old('to_branch_id') == $branch->id ? 'selected' : '' }}>
                                                {{ $branch->branch_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <!-- From Location -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">Select From Location</label>
                                    <select class="form-control" name="from_location_id" id="from_location_id" required>
                                        <option value="">Select Location</option>
                                        @foreach($fromLocations as $location)
                                            <option value="{{ $location->id }}" {{ old('from_location_id') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <!-- To Location -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">Select To Location</label>
                                    <select class="form-control" name="to_location_id" id="to_location_id" required disabled>
                                        <option value="">First select To Branch</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Date -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="col-form-label required">Transfer Date</label>
                                    <input type="date" class="form-control" name="transfer_date" value="{{ old('transfer_date', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            
                            <!-- Narration -->
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="col-form-label">Narration</label>
                                    <textarea class="form-control" name="narration" rows="3">{{ old('narration') }}</textarea>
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
                                            <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-primary" id="addComponentRowBtn">
                                <i class="mdi mdi-plus"></i> Add New Row
                            </button>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-12 text-right">
                                <button type="submit" class="btn btn-primary mb-2">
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
    // Initialize Select2
    $('.select2').select2({
        placeholder: 'Select a product',
        allowClear: true,
        width: '100%'
    });
    
    // Function to get selected branch from layout
    function getSelectedBranch() {
        // Try to get from localStorage first (since layout saves it)
        var savedBranch = localStorage.getItem('selectedBranch');
        if (savedBranch && savedBranch !== '') {
            return savedBranch;
        }
        
        // Fallback to dropdown value
        var branchSelect = $('#branchSelector');
        if (branchSelect.length && branchSelect.val()) {
            return branchSelect.val();
        }
        
        // Final fallback to PHP value
        return '{{ $userBranchId }}';
    }
    
    // Function to get selected branch name
    function getSelectedBranchName() {
        var branchSelect = $('#branchSelector');
        if (branchSelect.length && branchSelect.val()) {
            return branchSelect.find('option:selected').text();
        }
        return '{{ $userBranchName ?? "" }}';
    }
    
    // Set branch values function
    function setBranchValues() {
        var branchId = getSelectedBranch();
        var branchName = getSelectedBranchName();
        
        console.log('Setting branch values - ID:', branchId, 'Name:', branchName);
        
        $('#from_branch_id').val(branchId);
        $('#user_branch_id').val(branchId);
        $('#from_branch_name').val(branchName);
        
        // Remove current branch from To Branch dropdown
        $('#to_branch_id option').show();
        $('#to_branch_id option[value="' + branchId + '"]').hide();
        
        // Clear selection if same branch selected
        if ($('#to_branch_id').val() == branchId) {
            $('#to_branch_id').val('');
        }
    }
    
    // Small delay to ensure layout scripts have run
    setTimeout(function() {
        setBranchValues();
    }, 100);
    
    // Also set when branch selector changes in layout
    $(document).on('change', '#branchSelector', function() {
        setBranchValues();
    });
    
    // Load To Locations when To Branch is selected
    $('#to_branch_id').on('change', function() {
        var branchId = $(this).val();
        var toLocationSelect = $('#to_location_id');
        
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
                        toLocationSelect.append('<option value="' + location.id + '">' + location.name + '</option>');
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
        
        row.find('select[name="unit_id[]"]').html('<option value="">Select Unit</option>');
        
        if (productId) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="unit_id[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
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
        let newRow = `
            <tr>
                <td>
                    <select class="form-control select2" name="product_id[]">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control unit-select" name="unit_id[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control quantity" name="quantity[]" step="any">
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn">Remove</button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        $('#componentTable tbody tr:last-child .select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
    });
    
    // Remove row
    $('#componentTable').on('click', '.removeRowBtn', function() {
        $(this).closest('tr').remove();
    });
    
    // Validate different branches
    function validateDifferentBranches() {
        let fromBranchId = $('#from_branch_id').val();
        let toBranchId = $('#to_branch_id').val();
        let fromLocationId = $('#from_location_id').val();
        let toLocationId = $('#to_location_id').val();
        
        // Branch validation
        if (fromBranchId && toBranchId && fromBranchId == toBranchId) {
            alert('From Branch and To Branch cannot be same');
            $('#to_branch_id').val('');
            $('#to_location_id').empty();
            $('#to_location_id').append('<option value="">First select To Branch</option>');
            $('#to_location_id').prop('disabled', true);
            return false;
        }
        
        // Location validation
        if (fromLocationId && toLocationId && fromLocationId == toLocationId) {
            alert('From Location and To Location cannot be same');
            $('#to_location_id').val('');
            return false;
        }
        
        return true;
    }
    
    $('#to_branch_id').on('change', validateDifferentBranches);
    $('#to_location_id').on('change', validateDifferentBranches);
    $('#from_location_id').on('change', validateDifferentBranches);
    
    // Form submission validation
    $('form').on('submit', function(e) {
        if (!validateDifferentBranches()) {
            e.preventDefault();
        }
        
        let hasProduct = false;
        $('#componentTable tbody tr').each(function() {
            if ($(this).find('select[name="product_id[]"]').val()) {
                hasProduct = true;
            }
        });
        
        if (!hasProduct) {
            alert('Please add at least one product to transfer.');
            e.preventDefault();
        }
    });
});
</script>
@endsection