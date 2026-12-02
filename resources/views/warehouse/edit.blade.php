@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Update Warehouse</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
            <div class="row">
                <div class="col-md-6">
                    
                </div>
                <div class="col-md-6 heading">
                    @include('partials.back-link', ['url' => route('warehouse.index')])
                </div>
            </div>

            <div class="row"><br></div>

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

            <form class="form-sample" action="{{ route('warehouse.update',$warehouse->id) }}" method="post" enctype="multipart/form-data">
                {{csrf_field()}}
                @method('PUT')
                 <input type="hidden" name="branch_id" id="branch_id">
                <div class="row">

                    <!-- Warehouse Name -->
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Warehouse Name</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" placeholder="Warehouse Name" name="name" value="{{ $warehouse->name }}" required />
                            </div>
                        </div>
                    </div>

                    <!-- Type -->
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Type </label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="type" name="type" required>
                                    <option value="Normal" {{ $warehouse->type == 'Normal' ? 'selected' : '' }}>Normal</option>
                                    <option value="Damage" {{ $warehouse->type == 'Damage' ? 'selected' : '' }}>Damage</option>
                                    <option value="Expiry" {{ $warehouse->type == 'Expiry' ? 'selected' : '' }}>Expiry</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Location </label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="location" name="location">
                                    <option value="Store" {{ $warehouse->location == 'Store' ? 'selected' : '' }}>Store</option>
                                    <option value="Production" {{ $warehouse->location == 'Production' ? 'selected' : '' }}>Production</option>
                                </select>
                            </div>
                        </div>
                    </div>


                    <!-- Linked production warehouse (Damage type only) -->
                    <div class="col-md-12 link-damage" style="display:none;">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Production Warehouse</label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="production_warehouse_id" name="production_warehouse_id">
                                    <option value="">--select--</option>
                                    @foreach($productionWarehouses as $pw)
                                        <option value="{{ $pw->id }}" {{ (string) old('production_warehouse_id', $warehouse->production_warehouse_id) === (string) $pw->id ? 'selected' : '' }}
                                            @if(isset($takenProductionIds[$pw->id])) disabled @endif>
                                            {{ $pw->name }}@if(isset($takenProductionIds[$pw->id])) — already has {{ $takenProductionIds[$pw->id] }}@endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Damaged items from productions at this location are stocked in this warehouse.</small>
                            </div>
                        </div>
                    </div>

                    <!-- Linked store warehouse (Production location only) -->
                    <div class="col-md-12 link-production" style="display:none;">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label">Store Warehouse</label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="store_warehouse_id" name="store_warehouse_id">
                                    <option value="">--select--</option>
                                    @foreach($storeWarehouses as $sw)
                                        <option value="{{ $sw->id }}" {{ (string) old('store_warehouse_id', $warehouse->store_warehouse_id) === (string) $sw->id ? 'selected' : '' }}>{{ $sw->name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">The store warehouse this production location is linked to.</small>
                            </div>
                        </div>
                    </div>

                    <!-- Storage Type -->
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Storage Type</label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="storage_type" name="storage_type" required>
                                    <option value="">--select--</option>
                                    <option value="Open Yard" {{ $warehouse->storage_type == 'Open Yard' ? 'selected' : '' }}>Open Yard</option>
                                    <option value="Covered" {{ $warehouse->storage_type == 'Covered' ? 'selected' : '' }}>Covered</option>
                                    <option value="Cold Store" {{ $warehouse->storage_type == 'Cold Store' ? 'selected' : '' }}>Cold Store</option>
                                    <option value="Hazardous" {{ $warehouse->storage_type == 'Hazardous' ? 'selected' : '' }}>Hazardous</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <!-- Location Code -->
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label">Location Code</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" placeholder="Location Code" name="location_code" value="{{ old('location_code', $warehouse->location_code) }}" />
        </div>
    </div>
</div>

<!-- Printer IP -->
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label">Printer IP</label>
        <div class="col-sm-9">
            <input type="text" class="form-control"  name="printer_ip" value="{{ old('printer_ip', $warehouse->printer_ip) }}" />
        </div>
    </div>
</div>

                    <!-- Status -->
                    <div class="col-md-12">
                        <div class="form-group row">
                            <label class="col-sm-2 col-form-label required">Status </label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-lg" id="status" name="status">
                                    <option value="1" {{ $warehouse->status == 1 ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ $warehouse->status == 0 ? 'selected' : '' }}>Deactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">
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
$(document).ready(function () {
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
        
        // Final fallback
        return null;
    }
    
    // Set branch ID value
    function setBranchId() {
        var branchId = getSelectedBranch();
        if (branchId) {
            $('#branch_id').val(branchId);
            console.log('Branch ID set to:', branchId);
        } else {
            console.warn('No branch selected');
        }
    }
    

    // Warehouse links: Damage type → production warehouse; Production location → store warehouse
    function toggleLinks() {
        var isDamage = $('#type').val() === 'Damage';
        var isProduction = $('#location').val() === 'Production' && !isDamage;
        $('.link-damage').toggle(isDamage);
        $('#production_warehouse_id').prop('required', isDamage);
        $('.link-production').toggle(isProduction);
    }
    $('#type, #location').on('change', toggleLinks);
    toggleLinks();

    // Set initial branch ID (with slight delay to ensure layout loads)
    setTimeout(function() {
        setBranchId();
    }, 100);
    
    // Update branch ID when branch selector changes in layout
    $(document).on('change', '#branchSelector', function() {
        setBranchId();
        // Optional: Show a subtle notification
        console.log('Branch changed to:', $(this).val());
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        var branchId = $('#branch_id').val();
        var multiBranch = {{ !empty($multiBranch) ? 'true' : 'false' }};
        if (multiBranch && !branchId) {
            alert('Please select a branch before creating warehouse.');
            e.preventDefault();
            return false;
        }
        return true;
    });
});
</script>
@endsection
