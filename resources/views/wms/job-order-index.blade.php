@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flashErrors' => true])
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h4 class="card-title">Job Orders List</h4>

          <div class="col-md-12 text-right mb-2">
            <a href="{{ route('job-order.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
          </div>

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <div class="table-responsive">
            <table class="table table-hover" id="job-order-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Date</th>
                  <th>Customer</th>
                   <th>Job Number</th>
                  <th>Status</th>
                  <th>Created By</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($jobOrders as $index => $job)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ sys_date($job->date) }}</td>
                    <td>{{ $job->customer->name ?? '' }}</td>
                    <td>{{ $job->job_number }}</td>
                    
                    <td>
                      @if($job->status == 'Active')
                        <label class="btn btn-success btn-sm">Active</label>
                      @else
                        <label class="btn btn-danger btn-sm">Inactive</label>
                      @endif
                    </td>
                    <td>{{ $job->user->name ?? '' }}</td>
                    <td>
                    <a href="{{ route('job-order.view', $job->id) }}" class="btn btn-sm btn-info">View</a>

                      <a href="{{ route('job-order.edit', $job->id) }}" class="btn btn-sm btn-warning">Edit</a>
                       
                      <form action="{{ route('job-order.destroy', $job->id) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                      </form> 
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center">No Job Orders Found</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-3">
            {{ $jobOrders->links() }}
          </div>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function() {
    $('#job-order-table').DataTable({
        "paging": false, // disable DataTables paging if using Laravel pagination
        "ordering": true,
        "info": false
    });
});
</script>
@endsection
