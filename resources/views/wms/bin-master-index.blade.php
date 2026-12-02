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
              <h4 class="card-title">Bin List</h4>
            </div>
            <div class="col-md-6 text-right">
              <a href="{{ route('binmaster.create') }}"  class="newicon"><i class="mdi mdi-new-box"></i></a>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-hover" id="bin-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Bin Name</th>
                  <th>Warehouse</th>
                  <th>Location</th>
                  <th>Is Default</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($bins as $index => $bin)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $bin->name }}</td>
                    <td>{{ $bin->parent->name ?? '-' }}</td>
                    <td>{{ $bin->location }}</td>
                    <td>{{ $bin->is_default }}</td>
                    <td>
                      @if($bin->status == 1)
                        <span class="badge bg-success">Active</span>
                      @else
                        <span class="badge bg-danger">Deactive</span>
                      @endif
                    </td>
                     <td>
            <form action="{{ route('binmaster.destroy', $bin->id) }}" method="POST" style="display:inline-block;" 
                  onsubmit="return confirm('Are you sure you want to delete this bin?');">
              @csrf
              @method('DELETE')
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
              <button type="submit" class="btn btn-danger btn-sm">
                <i class="fas fa-trash"></i> Delete
              </button>
            </form>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center">No Bins found.</td>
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



@endsection

@section('script')
<script>
$(document).ready( function () {
    $('#bin-table').DataTable();
});
</script>
@endsection
