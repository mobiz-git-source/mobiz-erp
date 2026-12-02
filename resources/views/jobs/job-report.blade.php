@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Job report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
    <h3>Task List</h3>
<style>
.task-hover {
    cursor: pointer;
    transition: all 0.3s ease;
}

.task-hover:hover {
    color: #0d6efd;
    text-decoration: underline;
}
</style>
    <button onclick="exportTableToExcel('reportTable')" class="btn btn-success mb-3">
        Export to Excel
    </button>
<form method="GET" action="{{ route('job.report') }}" class="mb-3">
    <div class="row mz-filters">

        <!-- Status Filter -->
        <div class="col-md-3">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="">All</option>
                <option value="Pending" {{ request('status')=='Pending'?'selected':'' }}>Pending</option>
                <option value="In Progress" {{ request('status')=='In Progress'?'selected':'' }}>In Progress</option>
                <option value="Completed" {{ request('status')=='Completed'?'selected':'' }}>Completed</option>
            </select>
        </div>

        <!-- User Filter -->
        <div class="col-md-3"> 
            <label>Assigned User</label>
            <select name="user_id" class="form-control select2">
                <option value="">All</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id')==$user->id?'selected':'' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Trademark Filter -->
        <div class="col-md-3">
            <label>Trademark</label>
            <select name="trademark_id" class="form-control select2">
                <option value="">All</option>
                @foreach($trademarks as $trademark)
                    <option value="{{ $trademark->id }}" {{ request('trademark_id')==$trademark->id?'selected':'' }}>
                        {{ $trademark->trademark }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Submit -->
        <div class="col-md-3 mt-4">
            <button class="btn btn-primary">Filter</button>
            <a href="{{ route('job.report') }}" class="btn btn-secondary">Reset</a>
        </div>

    </div>
</form>
    <div class="table-responsive">
        <table id="reportTable" class="table table-bordered">
            <thead>
                <tr>
                    <th>Job No</th>
                     <th>Quotation No</th>
                    <th>Customer</th>
                    <th>Trademark</th>
                    <th>Country</th>
                    <th>Class</th>
                    <th>Task Name</th>
                    <th>Assigned To</th>
                    <th>Expected Date</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Total Hours</th>
                </tr>
            </thead>
            <tbody>
                @foreach($jobs as $job)
                    @foreach($job->activities as $activity)
                        @foreach($activity->tasks as $task)
                            @php
                                // Calculate total hours if needed (you may need to adjust this logic)
                                $totalHours = $task->total_hours ?? '';
                            @endphp
                            <tr>
                                <td>{{ $job->job_number }}</td>
                                <td>{{ $job->quotation->quotation_no ?? '-' }}</td>
                                <td>{{ $job->customer->name ?? '' }}</td>
 <td>
   {{ optional(optional(optional($task->activity)->jobDetail)->trademark)->trademark ?? '' }}
</td>

<td>
    {{ optional($task->activity->jobDetail->country)->name ?? ' ' }}
</td>

<td>
    {{ optional($task->activity->jobDetail->class)->name ?? '' }}
</td>
    <td>
    <span class="d-none full-task">
        {{ $task->task_name }}
    </span>

    <span class="task-hover short-task" title="{{ $task->task_name }}">
        {{ \Illuminate\Support\Str::limit($task->task_name, 30) }}
    </span>
</td>                         
                                <td>{{ $task->assignedUser->name??'' }}</td>
                                <td>{{ isset($task->expected_end_date) ? \Carbon\Carbon::parse($task->expected_end_date)->format('d-m-y H:i') : '' }}</td>
                                <td>{{ isset($task->start_date) ? \Carbon\Carbon::parse($task->start_date)->format('d-m-y H:i') : '' }}</td>
                                <td>{{ isset($task->end_date) ? \Carbon\Carbon::parse($task->end_date)->format('d-m-y H:i') : '' }}</td>
                                <td>
                                    @if($task->status == 'Completed')
                                        <label class="btn btn-success btn-sm">Completed</label>
                                    @elseif($task->status == 'In Progress')
                                        <label class="btn btn-warning btn-sm">In Progress</label>
                                    @else
                                        <label class="btn btn-secondary btn-sm">Pending</label>
                                    @endif
                                </td>
                             @php
    $start = $task->start_date ? \Carbon\Carbon::parse($task->start_date) : null;
    $end = $task->end_date ? \Carbon\Carbon::parse($task->end_date) : now();

    $totalTime = '';

    if ($start) {
        $diff = $start->diff($end);

        $totalTime = $diff->d . ' D ' . 
                     $diff->h . ' H ' . 
                     $diff->i . ' M';
    }
@endphp

<td>{{ $totalTime }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
  </div>
</div>
  </div>
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
function exportTableToExcel(tableID, filename = 'Task_Report.xls') {
    let table = document.getElementById(tableID).cloneNode(true);

    // Replace short task with full task name
    let rows = table.querySelectorAll("tbody tr");
    rows.forEach(row => {
        let full = row.querySelector(".full-task");
        let short = row.querySelector(".short-task");

        if (full && short) {
            short.innerText = full.innerText;
        }
    });

    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);

    let downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);

    downloadLink.href = url;
    downloadLink.download = filename;
    downloadLink.click();

    document.body.removeChild(downloadLink);
}
</script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Select ",
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection