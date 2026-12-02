@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Link Customer Groups to Price Group: {{ $priceGroup->name }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('price-group')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <!-- Add Customer Group Button -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addCustomerGroupModal">
                                <i class="fa fa-plus"></i> Add Customer Groups
                            </button>
                        </div>
                    </div>

                    <hr>

                    <!-- List of linked Customer Groups -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <h5><i class="fa fa-list"></i> Linked Customer Groups</h5>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="linkedGroupsTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <!-- <th>Status</th> -->
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($linkedGroups as $key => $group)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $group->name }}</td>
                                        <!-- <td>
                                            <span class="badge badge-{{ $group->status == 1 ? 'success' : 'danger' }}">
                                                {{ $group->status == 1 ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td> -->
                                        <td>
                                            <button class="btn btn-sm btn-danger delete-group" 
                                                    data-id="{{ $group->id }}"
                                                    data-name="{{ $group->name }}"
                                                    data-toggle="modal" 
                                                    data-target="#deleteGroupModal">
                                                <i class="fa fa-trash"></i> Unlink
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">No customer groups linked to this price group</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Group Modal -->
<div class="modal fade" id="addCustomerGroupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Customer Group to Price Group</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('price_groups.add-customer-group', $priceGroup->id) }}" method="POST">
                @csrf
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="add_group_id">Select Customer Group <span class="text-danger">*</span></label>
                        <select name="customer_group_id" id="add_group_id" class="form-control select2" required>
                            <option value="">Select a customer group...</option>
                            @foreach($availableGroups as $group)
                                <option value="{{ $group->id }}">
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-link"></i> Link Group
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete/Unlink Customer Group Modal -->
<div class="modal fade" id="deleteGroupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unlink Customer Group</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="deleteGroupForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="modal-body">
                    <p>Are you sure you want to unlink <strong id="delete_group_name"></strong> from this price group?</p>
                    <input type="hidden" name="group_id" id="delete_group_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-trash"></i> Unlink Group
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<!-- Include Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
function uuidv4() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

$(document).ready(function () {
    $('#add_group_id').select2({
        placeholder: 'Select a Customer Group...',
        allowClear: true,
        dropdownParent: $('#addCustomerGroupModal'),
        width: '100%'
    });

    // Handle delete button click — regenerate token every time the modal opens
    $(document).on('click', '.delete-group', function () {
        var groupId   = $(this).data('id');
        var groupName = $(this).data('name');

        $('#delete_group_id').val(groupId);
        $('#delete_group_name').text(groupName);

        // ✅ fresh idempotency token for THIS unlink action
        $('#delete_group_token').val(uuidv4());

        // Re-enable the submit button (in case it was disabled by a previous submit)
        $('#delete_group_submit').prop('disabled', false);

        var url = "{{ url('/price-groups/unlink-customer-group') }}/" + groupId;
        $('#deleteGroupForm').attr('action', url);
    });

    // Optional: prevent double-click on submit
    $('#deleteGroupForm').on('submit', function () {
        $('#delete_group_submit').prop('disabled', true);
    });
});
</script>
@endsection