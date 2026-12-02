@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Link Routes to Price Group: {{ $priceGroup->name }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('price-group')])</div></div>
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

                    <!-- Add Route Button -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addRouteModal">
                                <i class="fa fa-plus"></i> Add Route
                            </button>
                        </div>
                    </div>

                    <hr>

                    <!-- List of linked routes -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <h5><i class="fa fa-list"></i> Linked Routes</h5>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($linkedRoutes as $key => $route)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $route->code }}</td>
                                        <td>{{ $route->name }}</td>
                                        <td>
                                            <span class="badge badge-{{ $route->status == 1 ? 'success' : 'danger' }}">
                                                {{ $route->status == 1 ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-danger delete-route"
                                                    data-id="{{ $route->id }}"
                                                    data-name="{{ $route->name }}"
                                                    data-toggle="modal"
                                                    data-target="#deleteRouteModal">
                                                <i class="fa fa-trash"></i> Unlink
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Route Modal -->
<div class="modal fade" id="addRouteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog  modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Route to Price Group</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('price_groups.add-route', $priceGroup->id) }}"
                  method="POST" id="addRouteForm">
                @csrf
                {{-- ✅ idempotency token, replaced by JS on every modal open --}}
                <input type="hidden" name="idempotency_token" id="add_route_token" value="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="route_id">Select Route</label>
                        <select name="route_id" id="add_route_id" class="form-control select2" required>
                            <option value="">Select a route...</option>
                            @foreach($availableRoutes as $route)
                                <option value="{{ $route->id }}">
                                    {{ $route->code }} - {{ $route->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="add_route_submit">
                        <i class="fa fa-link"></i> Link Route
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Route Modal -->
<div class="modal fade" id="deleteRouteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unlink Route</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="deleteRouteForm" method="POST" action="">
                @csrf
                @method('DELETE')
                {{-- ✅ idempotency token, replaced by JS on every modal open --}}
                <input type="hidden" name="idempotency_token" id="delete_route_token" value="">
                <div class="modal-body">
                    <p>Are you sure you want to unlink <strong id="delete_route_name"></strong> from this price group?</p>
                    <input type="hidden" name="route_id" id="delete_route_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="delete_route_submit">
                        <i class="fa fa-trash"></i> Unlink Route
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
    // Initialize Select2
    $('#add_route_id').select2({
        placeholder: 'Select a route...',
        allowClear: true,
        dropdownParent: $('#addRouteModal'),
        width: '100%'
    });

    // ✅ Fresh token EVERY time the "Add Route" modal opens
    $('#addRouteModal').on('show.bs.modal', function () {
        $('#add_route_token').val(uuidv4());
        $('#add_route_submit').prop('disabled', false);
    });

    // Prevent double-click on Add Route submit
    $('#addRouteForm').on('submit', function () {
        $('#add_route_submit').prop('disabled', true);
    });

    // ✅ Unlink Route — fresh token for each unlink action
    $(document).on('click', '.delete-route', function () {
        var routeId   = $(this).data('id');
        var routeName = $(this).data('name');

        $('#delete_route_id').val(routeId);
        $('#delete_route_name').text(routeName);

        // Fresh idempotency token for THIS unlink action
        $('#delete_route_token').val(uuidv4());
        $('#delete_route_submit').prop('disabled', false);

        // Build the URL for unlink route
        var baseUrl = "{{ url('/') }}";
        var url = baseUrl + '/price-groups/unlink-route/' + routeId;
        $('#deleteRouteForm').attr('action', url);
    });

    // Prevent double-click on Unlink Route submit
    $('#deleteRouteForm').on('submit', function () {
        $('#delete_route_submit').prop('disabled', true);
    });
});
</script>

@endsection