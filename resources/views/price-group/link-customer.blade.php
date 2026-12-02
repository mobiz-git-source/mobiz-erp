@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Link Customers to Price Group: {{ $priceGroup->name }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('price-group')])</div></div>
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

                    <!-- Add Customer Button -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addCustomerModal">
                                <i class="fa fa-plus"></i> Add Customers
                            </button>
                        </div>
                    </div>

                    <hr>

                    <!-- List of linked Customer -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <h5><i class="fa fa-list"></i> Linked Customers</h5>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="linkedCustomersTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <!-- <th>Status</th> -->
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($linkedCustomers as $key => $customer)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $customer->name }}</td>
                                        <!-- <td>
                                            <span class="badge badge-{{ $customer->status == 1 ? 'success' : 'danger' }}">
                                                {{ $customer->status == 1 ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td> -->
                                        <td>
                                            <button class="btn btn-sm btn-danger delete-customer"
                                                    data-id="{{ $customer->id }}"
                                                    data-name="{{ $customer->name }}"
                                                    data-toggle="modal"
                                                    data-target="#deleteCustomerModal">
                                                <i class="fa fa-trash"></i> Unlink
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">No customers linked to this price group</td>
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

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Customer to Price Group</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('price_groups.add-customer', $priceGroup->id) }}"
                  method="POST" id="addCustomerForm">
                @csrf
                {{-- ✅ idempotency token, replaced by JS on every modal open --}}
                <input type="hidden" name="idempotency_token" id="add_customer_token" value="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="add_customer_id">Select Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="add_customer_id" class="form-control select2" required>
                            <option value="">Select a customer...</option>
                            @foreach($availableCustomers as $customer)
                                <option value="{{ $customer->id }}">
                                   {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="add_customer_submit">
                        <i class="fa fa-link"></i> Link Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete/Unlink Customer Modal -->
<div class="modal fade" id="deleteCustomerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unlink Customer</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="deleteCustomerForm" method="POST" action="">
                @csrf
                @method('DELETE')
                {{-- ✅ idempotency token, replaced by JS on every modal open --}}
                <input type="hidden" name="idempotency_token" id="delete_customer_token" value="">
                <div class="modal-body">
                    <p>Are you sure you want to unlink <strong id="delete_customer_name"></strong> from this price group?</p>
                    <input type="hidden" name="customer_id" id="delete_customer_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="delete_customer_submit">
                        <i class="fa fa-trash"></i> Unlink Customer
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
// Simple UUID v4 generator (no external dependency)
function uuidv4() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

$(document).ready(function () {
    // Initialize Select2 for Add Customer Modal
    $('#add_customer_id').select2({
        placeholder: 'Select a Customer...',
        allowClear: true,
        dropdownParent: $('#addCustomerModal'),
        width: '100%'
    });

    // ✅ Fresh token EVERY time the "Add Customer" modal opens
    $('#addCustomerModal').on('show.bs.modal', function () {
        $('#add_customer_token').val(uuidv4());
        $('#add_customer_submit').prop('disabled', false);
    });

    // Prevent double-click on Add Customer submit
    $('#addCustomerForm').on('submit', function () {
        $('#add_customer_submit').prop('disabled', true);
    });

    // ✅ Unlink Customer — fresh token for each unlink action
    $(document).on('click', '.delete-customer', function () {
        var customerId   = $(this).data('id');
        var customerName = $(this).data('name');

        $('#delete_customer_id').val(customerId);
        $('#delete_customer_name').text(customerName);

        // Fresh idempotency token for THIS unlink action
        $('#delete_customer_token').val(uuidv4());
        $('#delete_customer_submit').prop('disabled', false);

        // Build the URL for unlink route
        var url = "{{ url('/price-groups/unlink-customer') }}/" + customerId;
        $('#deleteCustomerForm').attr('action', url);
    });

    // Prevent double-click on Unlink Customer submit
    $('#deleteCustomerForm').on('submit', function () {
        $('#delete_customer_submit').prop('disabled', true);
    });
});
</script>
@endsection