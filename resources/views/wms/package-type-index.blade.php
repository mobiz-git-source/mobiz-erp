@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
          <div class="row mb-3">
            <div class="col-md-6">
              <h4 class="card-title">Package Type List</h4>
            </div>
            <div class="col-md-6 text-right">
              <a href="{{ route('package-type.create') }}" class="newicon"><i class="mdi mdi-new-box"></i> </a>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-hover" id="package-type-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($packageTypes as $index => $type)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $type->name }}</td>
                    <td>
                      @if($type->status == 'Active')
                        <span class="badge bg-success">Active</span>
                      @else
                        <span class="badge bg-danger">Inactive</span>
                      @endif
                    </td>
                    <td>
                      <a href="{{ route('package-type.edit', $type->id) }}" class="btn btn-sm btn-warning">
                        <i class="mdi mdi-pencil"></i> Edit
                      </a>
                      <form action="{{ route('package-type.destroy', $type->id) }}" method="POST" style="display:inline-block;">
                        @csrf
                        @method('DELETE')
                         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')">
                          <i class="mdi mdi-delete"></i> Delete
                        </button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center">No Package Types found.</td>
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

<script>
$(document).ready( function () {
    $('#package-type-table').DataTable();
});
</script>

@endsection
