@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .desc-col {
        max-width: 300px;
        white-space: normal !important;
        word-break: break-word;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Job masters</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

          <div class="d-flex justify-content-between mb-4">
            
            <a href="{{ route('job-master.create') }}" class="btn btn-primary btn-sm">
              + New Job
            </a>
          </div>

          @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered table-striped" id="value-table" >
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">#</th>
                  <th style="width: 180px;">Job Name</th>
                  <th>Description</th>
                  <th style="width: 120px;">Status</th>
                  <th style="width: 200px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($jobs as $key => $job)
                  <tr>
                    <td>{{ $key + 1 }}</td>

                    <td>{{ $job->name }}</td>

                    <td class="desc-col" title="{{ $job->description }}">
                      {{ \Illuminate\Support\Str::limit($job->description, 100) }}
                    </td>

                    <td>
                      <span class="badge {{ $job->active ? 'bg-success' : 'bg-danger' }}">
                        {{ $job->active ? 'Active' : 'Inactive' }}
                      </span>
                    </td>

                    <td>
                      <a href="{{ route('job-master.show', $job->id) }}" class="btn btn-info btn-sm">View</a>

                      <a href="{{ route('job-master.edit', $job->id) }}" class="btn btn-warning btn-sm">Edit</a>

                      <form action="{{ route('job-master.destroy', $job->id) }}" method="POST" style="display:inline-block;">
                        @csrf 
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"
                          onclick="return confirm('Are you sure?')">
                          Delete
                        </button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center">No jobs found.</td>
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
  $(document).ready(function () {
    $('#value-table').DataTable({
        paging: false,        // Disable pagination
        info: false,          // Hide "Showing x of y entries"
        lengthChange: false,  // Hide page length dropdown
        ordering: true,       // Keep sorting
        searching: true,      // Show search box
        responsive: true
    });
});
</script>
@endsection