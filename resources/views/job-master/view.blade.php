@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
  .section { margin-top: 20px; }
  .heading { font-weight: bold; font-size: 18px; margin-bottom: 10px; color: #007bff; }
  .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 15px; background: #f9f9f9; }
  .sub-card { border: 1px solid #ccc; border-radius: 6px; padding: 15px; margin-bottom: 10px; background: #fff; }
  table { width: 100%; }
  th, td { padding: 8px; text-align: left; border-bottom: 1px solid #eee; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Job master</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('job-master.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

     <div class="d-flex justify-content-between align-items-center mb-4">
            
            
          </div>

      <div class="card">
        <p><strong>Job Name:</strong> {{ $job->name }}</p>
        <p><strong>Description:</strong> {{ $job->description ?? '-' }}</p>
        <p><strong>Status:</strong> {{ $job->active ? 'Active' : 'Inactive' }}</p>
      </div>

      <div class="section">
        <h5 class="heading">Job Activities</h5>

        @forelse($job->activities as $activity)
          <div class="sub-card">
            <p><strong>Group: {{ $activity->group->name ?? '-' }}</strong></p>
            <p><strong>Activity Name:</strong> {{ $activity->product->name }}</p>
            <p><strong>Cost:</strong> {{ $activity->cost ?? 0 }}</p>
            <p><strong>Expected Days:</strong> {{ $activity->expected_days ?? 0 }}</p>
            <p><strong>Requires Approval:</strong> {{ $activity->requires_approval ? 'Yes' : 'No' }}</p>
            <p><strong>Payment Required:</strong> {{ $activity->payment_required ? 'Yes' : 'No' }}</p>
            <p><strong>Status:</strong> {{ $activity->active ? 'Active' : 'Inactive' }}</p>
            <p><strong>Prerequisites:</strong> {{ $activity->prerequisites ?? '-' }}</p>

            <h6>Documents</h6>
            @if($activity->documents->count())
              <table>
                <thead>
                  <tr>
                    <th>Document Name</th>
                    <th>Mandatory</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($activity->documents as $doc)
                  <tr>
                    <td>{{ $doc->document_name }}</td>
                    <td>{{ $doc->mandatory ? 'Yes' : 'No' }}</td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            @else
              <p>No documents found.</p>
            @endif
            <h6 class="mt-3">Tasks</h6>

@if($activity->tasks->count())
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Task Name</th>
        <th>Sequence</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach($activity->tasks->sortBy('sequence') as $i => $task)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $task->task_name }}</td>
        <td>{{ $task->sequence }}</td>
        <td>{{ $task->active ? 'Active' : 'Inactive' }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
@else
  <p>No tasks found.</p>
@endif

          </div>
        @empty
          <p>No activities found for this job.</p>
        @endforelse
      </div>

    </div>
  </div>
</div>
 </div>
  </div>
</div>

@endsection
