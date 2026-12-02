@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Jobs</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('quotations.index') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <h4 class="card-title">Job  List</h4>

          <div class="col-md-12 text-right">
            
          </div>

          {{-- Flash Messages --}}
          @if(session('success'))
            <div class="alert alert-success mt-2">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger mt-2">{{ session('error') }}</div>
          @endif

          <div class="table-responsive mt-3">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Job No</th>
                  <th>Quotation No</th>
                  <th>Customer</th>
                  <th>Trademark</th>
                  <th>Status</th>
                  <th>Start Date</th>
                  <th>End Date</th>
                  <th>Total Time (hrs)</th>
                  <th>Last Task</th>
                  <th>Action</th> 
                </tr> 
              </thead> 
              <tbody>
                @forelse($jobs as $index => $job)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $job->job_number }}</td>
                    <td>{{ $job->quotation->quotation_no ?? '-' }}</td>
                   
                    <td>{{ $job->customer->name ?? '-' }}</td>
                    <td>
    @php
        $firstJobDetail = $job->jobDetails->first();
        $trademarkName = $firstJobDetail && $firstJobDetail->trademark ? $firstJobDetail->trademark->trademark : '-';
    @endphp
    {{ $trademarkName }}
</td>

                    <td>
                      @if($job->status == 'Completed')
                        <label class="btn btn-success btn-sm">Completed</label>
                      @elseif($job->status == 'In Progress')
                        <label class="btn btn-warning btn-sm">In Progress</label>
                      @else
                        <label class="btn btn-secondary btn-sm">Pending</label>
                      @endif
                    </td>

                    <td>{{ $job->first_task_start_date ?? '-' }}</td>
                    <td>{{ $job->last_task_end_date ?? '-' }}</td>
                    <td>{{ $job->calculated_time }}</td>
                 <td class="task-name" title="{{ $job->last_task_name }}">
    {{ \Illuminate\Support\Str::limit($job->last_task_name, 30) }}
</td>
                    

                <td>
    <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-sm btn-success">
        <i class="mdi mdi-eye"></i> 
    </a>
    
    {{-- EDIT JOB DETAILS --}}
    <a href="{{ route('jobs.edit-details', $job->id) }}"
       class="btn btn-primary btn-sm me-2"
       title="Edit Job Details">
        <i class="mdi mdi-pencil"></i> 
    </a>
    
    {{-- CREATE INVOICE --}}
   @php
    $isAccounts = auth()->user()->role && auth()->user()->role->is_accounts == 1;
@endphp

@if($isAccounts)
    {{-- CREATE INVOICE --}}
    <a href="{{ route('jobs.edit', $job->id) }}"
       class="btn btn-info btn-sm me-2"
       title="Create Invoice">
        <i class="mdi mdi-file-document"></i> Invoice
    </a>

    {{-- CREATE PURCHASE --}}
    <a href="{{ route('jobs.create-purchase', $job->id) }}" 
       class="btn btn-sm btn-warning">
       <i class="fas fa-shopping-cart"></i> Purchase
    </a>
@endif
</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="10" class="text-center">No Jobs Found</td>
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
  $(document).ready(function() { 
      $('#value-table').DataTable({
        
          "ordering": true,
          "language": {
              "search": "Search Jobs:",
              "lengthMenu": "Show _MENU_ entries",
              "info": "Showing _START_ to _END_ of _TOTAL_ jobs"
          }
      });
  });
</script>
<style>
.task-name {
    max-width: 150px;   /* 🔥 Fixed width */
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
}
</style>
@endsection
