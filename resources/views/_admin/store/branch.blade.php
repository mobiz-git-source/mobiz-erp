@extends('admin::layouts.layout')

@section('content')

<div class="main-panel">
<div class="content-wrapper">

<div class="card">
<div class="card-body">

<h4 class="card-title">
    Branch Management - {{ $store->name }}
    <a href="{{ route('admin.store.index') }}" class="btn btn-secondary btn-sm float-right">
        Back to Stores
    </a>
</h4>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="close" data-dismiss="alert">&times;</button>
</div>
@endif

<!-- Add Multiple Branches Form -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Add New Branches</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.store.branch.store') }}" id="addBranchesForm">
            @csrf
            <input type="hidden" name="store_id" value="{{ $store->id }}">
            
            <div id="branches-container">
                <div class="branch-row mb-3">
                    <div class="row">
                        <div class="col-md-3">
                            <label>Branch Name <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="branch_name[]" 
                                   class="form-control" 
                                   placeholder="Enter branch name"
                                   required>
                        </div>
                        <div class="col-md-2">
                            <label>Phone</label>
                            <input type="text" 
                                   name="phone[]" 
                                   class="form-control" 
                                   placeholder="Phone number">
                        </div>
                        <div class="col-md-2">
                            <label>Email</label>
                            <input type="email" 
                                   name="email[]" 
                                   class="form-control" 
                                   placeholder="Email address">
                        </div>
                        <div class="col-md-2">
                            <label>Address</label>
                            <input type="text" 
                                   name="address[]" 
                                   class="form-control" 
                                   placeholder="Branch address">
                        </div>
                         <div class="col-md-2">
                            <label>Prefix</label>
                            <input type="text" 
                                   name="prefix[]" 
                                   class="form-control" 
                                   placeholder="prefix">
                        </div>
                        <div class="col-md-1">
                            <label>Default</label>
                            <input type="checkbox" 
                                   name="is_default[]" 
                                   value="1" 
                                   class="form-control default-checkbox"
                                   style="width: 20px; height: 20px; margin-top: 5px;">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-2">
                <div class="col-md-12">
                    <button type="button" class="btn btn-info" onclick="addBranchRow()">
                        <i class="mdi mdi-plus"></i> Add Row
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save"></i> Save All Branches
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Existing Branches List with Inline Editing -->
<div class="card">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0">Existing Branches ({{ $branches->count() }})</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="branches-table">
                <thead class="thead-light">
                    <tr>
                        <th width="5%">ID</th>
                        <th width="20%">Branch Name</th>
                        <th width="15%">Phone</th>
                        <th width="20%">Email</th>
                        <th width="25%">Address</th>
                        <th width="25%">Prefix</th>
                        <th width="10%">Default</th>
                        <th width="5%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($branches as $branch)
                    <tr id="branch-row-{{ $branch->id }}">
                        <form method="POST" action="{{ route('admin.store.branch.update', $branch->id) }}" class="branch-form" onsubmit="return confirm('Update this branch?')">
                            @csrf
                            <td>{{ $branch->branch_id }}
                                <input type="hidden" name="branch_id" value="{{ $branch->branch_id }}">
                            </td>
                            <td>
                                <input type="text" 
                                       name="branch_name" 
                                       value="{{ $branch->branch_name }}" 
                                       class="form-control form-control-sm"
                                       required>
                            </td>
                            <td>
                                <input type="text" 
                                       name="phone" 
                                       value="{{ $branch->phone }}" 
                                       class="form-control form-control-sm">
                            </td>
                            <td>
                                <input type="email" 
                                       name="email" 
                                       value="{{ $branch->email }}" 
                                       class="form-control form-control-sm">
                            </td>
                            <td>
                                <input type="text" 
                                       name="address" 
                                       value="{{ $branch->address }}" 
                                       class="form-control form-control-sm">
                            </td>
                             <td>
                                <input type="text" 
                                       name="prefix" 
                                       value="{{ $branch->prefix }}" 
                                       class="form-control form-control-sm">
                            </td>
                            <td class="text-center">
                                <input type="checkbox" 
                                       name="is_default" 
                                       value="1" 
                                       class="branch-default-checkbox"
                                       {{ $branch->is_default ? 'checked' : '' }}
                                       style="width: 20px; height: 20px;">
                            </td>
                            <td style="display: flex; gap: 5px;">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="mdi mdi-content-save"></i> Update
                                </button>
                        </form>
                        
                        <form method="POST" 
                              action="{{ route('admin.store.branch.delete', $branch->id) }}" 
                              class="d-inline"
                              onsubmit="return confirm('Are you sure you want to delete this branch?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="mdi mdi-delete"></i> Delete
                            </button>
                        </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        @if($branches->count() == 0)
            <div class="alert alert-info text-center">
                No branches found. Add your first branch using the form above.
            </div>
        @endif
    </div>
</div>

</div>
</div>

</div>
</div>

@endsection

@section('script')
<script>
let rowCount = 1;

function addBranchRow() {
    rowCount++;
    
    const newRow = `
        <div class="branch-row mb-3" id="row-${rowCount}">
            <div class="row">
                <div class="col-md-3">
                    <input type="text" 
                           name="branch_name[]" 
                           class="form-control" 
                           placeholder="Enter branch name"
                           required>
                </div>
                <div class="col-md-2">
                    <input type="text" 
                           name="phone[]" 
                           class="form-control" 
                           placeholder="Phone number">
                </div>
                <div class="col-md-2">
                    <input type="email" 
                           name="email[]" 
                           class="form-control" 
                           placeholder="Email address">
                </div>
                <div class="col-md-2">
                    <input type="text" 
                           name="address[]" 
                           class="form-control" 
                           placeholder="Branch address">
                </div>
                 <div class="col-md-1">
                    <input type="text" 
                           name="prefix[]" 
                           class="form-control" 
                           placeholder="prefix">
                </div>
                <div class="col-md-1">
                    <input type="checkbox" 
                           name="is_default[]" 
                           value="1" 
                           class="default-checkbox"
                           style="width: 20px; height: 20px; margin-top: 5px;">
                    
                </div>
                <div class="col-md-1">
                   <button type="button" 
                            class="btn btn-danger btn-sm mt-2" 
                            onclick="removeBranchRow(${rowCount})">
                        <i class="mdi mdi-close"></i> Remove
                    </button>
                    
                </div>
                
            </div>
        </div>
    `;
    
    $('#branches-container').append(newRow);
    updateDefaultCheckboxBehavior();
}

function removeBranchRow(rowId) {
    if ($('.branch-row').length > 1) {
        $(`#row-${rowId}`).remove();
    } else {
        alert('At least one branch row is required');
    }
}

function updateDefaultCheckboxBehavior() {
    $('.default-checkbox').off('change').on('change', function() {
        if ($(this).is(':checked')) {
            $('.default-checkbox').not(this).prop('checked', false);
        }
    });
    
    // Also handle the existing branch checkboxes (prevents multiple defaults on form submit)
    $('.branch-default-checkbox').off('change').on('change', function() {
        if ($(this).is(':checked')) {
            $('.branch-default-checkbox').not(this).prop('checked', false);
        }
    });
}

$(document).ready(function() {
    // Initialize default checkbox behavior for new rows
    updateDefaultCheckboxBehavior();
});
</script>

<style>
.branch-row {
    padding: 10px;
    background-color: #f8f9fa;
    border-radius: 5px;
    margin-bottom: 10px;
}

.branch-row:hover {
    background-color: #e9ecef;
}

.table td {
    vertical-align: middle;
}

.form-control-sm {
    font-size: 0.875rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

.card-header {
    font-weight: bold;
}
</style>
@endsection