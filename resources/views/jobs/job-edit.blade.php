@extends('layouts.layout') 
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Job (Job #{{ $job->job_number }})</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
        
        
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger">
              <strong>Error:</strong> {{ session('error') }}
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success">
              {{ session('success') }}
            </div>
          @endif

          {{-- Client-side validation alert --}}
          <div id="validation-alert" class="alert alert-danger d-none mb-4">
            <div class="d-flex align-items-center">
              <i class="mdi mdi-alert-circle-outline me-2" style="font-size: 1.5rem;"></i>
              <div>
                <strong>Please fix the following errors before submitting:</strong>
                <ul id="validation-errors" class="mb-0 mt-2"></ul>
              </div>
            </div>
          </div>
 
          <form id="jobForm" action="{{ route('jobs.update', $job->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="job-section mb-5 border rounded p-3 bg-white shadow-sm">
              <h5 class="text-primary mb-3">Job Details</h5>

              {{-- =============== JOB HEADER =============== --}}
              <div class="mb-4 p-3 bg-light rounded">
                <h6 class="text-secondary mb-3">Job Header</h6>
                <div class="row g-3">
                  <input type="hidden" name="quotation_id" value="{{ $job->quotation_id }}">
                  <input type="hidden" name="quotation_detail_id" value="{{ $job->quotation_detail_id }}">
                  <input type="hidden" name="customer_id" value="{{ $job->customer_id }}">
                  <input type="hidden" name="job_master_id" value="{{ $job->job_master_id }}">
                  <input type="hidden" name="country_id" value="{{ $job->country_id }}">
                  <input type="hidden" name="class_id" value="{{ $job->class_id }}">
                  
                  <div class="col-md-3">
                    <label>Job Number</label>
                    <input type="text" class="form-control" value="{{ $job->job_number }}" readonly>
                  </div>

                  <div class="col-md-3">
                    <label>Customer</label>
                    <input type="text" class="form-control" value="{{ $job->quotation->customer->name ?? 'N/A' }}" readonly>
                  </div>

                  <!-- <div class="col-md-4">
                    <label>Job</label>
                    <input type="text" class="form-control" value="{{ $job->jobMaster->name ?? 'N/A' }}" readonly>
                  </div>

                  <div class="col-md-3">
                    <label>Country</label>
                    <input type="text" class="form-control" value="{{ $job->country->name ?? 'N/A' }}" readonly>
                  </div>

                  <div class="col-md-3">
                    <label>Class</label>
                    <input type="text" class="form-control" value="{{ $job->class->name ?? 'N/A' }}" readonly>
                  </div> -->

                  <!-- <div class="col-md-3">
                    <label>Total Cost</label>
                    <input type="text" class="form-control" value="{{ $job->total_cost }}" readonly>
                  </div> -->
                   <!-- <div class="col-md-3">
                        <label>Trademark</label>
                        <input type="text" class="form-control" value="{{ $job->trademark->trademark ?? ''}}" readonly>

                      </div> -->

               
<div class="col-md-3">
    <label>Assigned Type <span class="text-danger">*</span></label>
    <select name="assigned_type" class="form-control" disabled>
        <option value="">-- Select Type --</option>
        <option value="Internal" {{ $job->assigned_type == 'Internal' ? 'selected' : '' }}>Internal</option>
        <option value="Third Party" {{ $job->assigned_type == 'Third Party' ? 'selected' : '' }}>Third Party</option>
    </select>

    <!-- Hidden input to still submit value -->
    <input type="hidden" name="assigned_type" value="{{ $job->assigned_type }}">
</div>

 <div class="col-md-3">
                    <label>Fast Track</label>
                    <input type="text" class="form-control" value="{{ $job->quotation->fast_track ?? 'N/A' }}" readonly>
                  </div>

                  
                    <input type="hidden" name="assigned_to" class="form-control" value="{{ $job->assigned_to}}"> 
                
           @if($job->assigned_type == 'Third Party' && $job->party_id)
<div class="col-md-3">
    <div class="form-group">
        <label>Party Name</label>
        <input type="text" class="form-control" value="{{ $job->party->name }}" readonly>
    </div>
</div>
@endif       

                  


                  <!-- <div class="col-md-3">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $job->end_date }}">
                  </div>

                  <div class="col-md-9">
                    <label>Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ $job->remarks }}</textarea>
                  </div> -->
                </div>
              </div>

              {{-- =============== JOB TABS =============== --}}
              <ul class="nav nav-tabs mt-4" id="jobTabs" role="tablist">
               
                <li class="nav-item">
                  <a class="nav-link active" data-bs-toggle="tab" href="#tasks" role="tab">Tasks</a>
                </li>
                <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#subtasks" role="tab">Sub Tasks</a>
    </li>
                 <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#activities" role="tab">Activities</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#documents" role="tab">Documents</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#logs" role="tab">Logs</a>
                </li>
              </ul>

              <div class="tab-content mt-3">
{{-- ==================== TASKS TAB ==================== --}}
<div class="tab-pane fade show active" id="tasks" role="tabpanel">
    @php $hasTasks = false; $activityCounter = 0; @endphp
    @php
    $activityCompletionStatus = [];
    @endphp
    @if($job->activities && $job->activities->count() > 0)

        @foreach($job->activities->sortBy('sequence') as $activity)
           @php 
        $jobDetail = $activity->jobDetail;
        $jobMasterId = $jobDetail ? $jobDetail->job_master_id : null;
        $jobDetailId = $jobDetail ? $jobDetail->id : null;
        
        // Get the master tasks for THIS SPECIFIC job master
        $masterTasks = collect([]);
        if ($jobMasterId && isset($masterActivitiesMap)) {
            // Find the master activity for this job master
            $masterActivity = $jobDetail->jobMaster->activities
                ->firstWhere('id', $activity->activity_id);
            if ($masterActivity) {
                $masterTasks = $masterActivity->tasks->sortBy('sequence');
            }
        }
    @endphp
            @php 
                $activityCounter++;
                $masterActivity = null;
                $masterTasks = collect([]);
                $isInvoiceCreated = !is_null($activity->invoice_id);
                
          


$jobDetail = $activity->jobDetail;

if ($jobDetail && $jobDetail->jobMaster) {
    // Find the master activity within this specific job master
    foreach ($jobDetail->jobMaster->activities as $jobMasterActivity) {
        if ($jobMasterActivity->id == $activity->activity_id || 
            $jobMasterActivity->name == $activity->name ||
            $jobMasterActivity->id == $activity->job_master_activity_id) {
            $masterActivity = $jobMasterActivity;
           $masterTasks = ($jobMasterActivity->tasks ?? collect([]))->sortBy('sequence')->values();
            break;
        }
    }
}

// Fallback to using the passed maps if available
if (!$masterActivity && isset($masterActivitiesMap[$activity->activity_id])) {
    $masterActivity = $masterActivitiesMap[$activity->activity_id];
    $masterTasks = $masterActivity->tasks ?? collect([]);
}
                
            $existingTasks = $activity->tasks ?? collect([]);
    
    // Track task statuses for sequential logic
    $taskStatuses = [];
    
    // If job_master_activity_task_id is NULL, we need to match tasks by name or position
    foreach($masterTasks as $index => $masterTask) {
        // Try to find by job_master_activity_task_id first
        $existingTask = $existingTasks
            ->where('job_master_activity_task_id', $masterTask->id)
            ->sortByDesc('id')
            ->first();
        
        // If not found by ID, try to match by task name (fallback)
        if (!$existingTask) {
            $existingTask = $existingTasks
                ->where('task_name', $masterTask->task_name)
                ->sortByDesc('id')
                ->first();
        }
        
        // If still not found, try to match by position (another fallback)
        if (!$existingTask && isset($existingTasks[$index])) {
            $existingTask = $existingTasks[$index];
        }
        
        $taskStatuses[$index] = [
            'exists' => !is_null($existingTask),
            'status' => $existingTask->status ?? 'Pending',
            'assigned_to' => $existingTask->assigned_to ?? null,
            'id' => $existingTask->id ?? null,
            'task' => $existingTask // Store the full task object
        ];

                }
            @endphp
            @php
                // Check if all tasks in this activity are completed
                $isActivityCompleted = true;

                foreach ($masterTasks as $index => $masterTask) {
                    $existingTask = $existingTasks
                        ->where('job_master_activity_task_id', $masterTask->id)
                        ->sortByDesc('id')
                        ->first();
                    
                    if (!$existingTask || $existingTask->status != 'Completed') {
                        $isActivityCompleted = false;
                        break;
                    }
                }

                $activityCompletionStatus[$activityCounter - 1] = $isActivityCompleted;

                // Check previous activity
                $previousActivityCompleted = ($activityCounter == 1) 
                    ? true 
                    : ($activityCompletionStatus[$activityCounter - 2] ?? false);
            @endphp




            
            @if($masterTasks->count() > 0)
                @php $hasTasks = true; @endphp
                <div class="mb-4 border p-3 rounded bg-light task-section" 
                     data-activity-id="{{ $activity->id }}"
                      data-job-detail-id="{{ $jobDetailId }}"
         data-job-master-id="{{ $jobMasterId }}">
                   @php
    // Get job detail information for this activity
    $currentJobDetail = $activity->jobDetail;
    $detailJobMaster = $currentJobDetail->jobMaster ?? null;
    $detailCountry = $currentJobDetail->country ?? null;
    $detailClass = $currentJobDetail->class ?? null;
    $detailTrademark = $currentJobDetail->trademark ?? null;
@endphp

@if($currentJobDetail && $detailJobMaster)
    <!-- <div class="job-detail-info mb-3 p-2 bg-light rounded border-start border-primary border-3"> -->
        <div class="row g-2 small">
            <div class="col-md-3">
                <i class="mdi mdi-briefcase-outline text-primary"></i>
                <strong>Job Master:</strong> 
                <span class="text-muted">{{ $detailJobMaster->name ?? 'N/A' }}</span>
            </div>
            <div class="col-md-3">
                <i class="mdi mdi-map-marker-outline text-primary"></i>
                <strong>Country:</strong> 
                <span class="text-muted">{{ $detailCountry->name ?? 'N/A' }}</span>
            </div>
            <div class="col-md-3">
                <i class="mdi mdi-book-open-outline text-primary"></i>
                <strong>Class:</strong> 
                <span class="text-muted">{{ $detailClass->name ?? 'N/A' }}</span>
            </div>
            <div class="col-md-3">
                <i class="mdi mdi-trademark text-primary"></i>
                <strong>Trademark:</strong> 
                <span class="text-muted">{{ $detailTrademark->trademark ?? 'N/A' }}</span>
            </div>
        </div>
    <!-- </div> -->
@endif

<h6 class="text-primary mb-3">
    Activity #{{ $activityCounter }}: {{ $activity->product->name ?? $activity->name ?? 'N/A' }}
    @if($isInvoiceCreated)
        <span class="badge bg-success ms-2">Invoice Created</span>
    @endif
</h6>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">#</th>
                                    <th width="250">Task Name</th>
                                    <th width="200">Assigned User <span class="text-danger">*</span></th>
                                    <th>Expected End Date</th>
                                    <th width="100">Status</th>
                                    <th width="200">Start Date/Time</th>
                                    <th width="200">End Date/Time</th>
                                    
                                    <th width="150">Task Actions</th>
                                    
                                    <th width="120">Sub Tasks</th>
                                    <th width="120">Checklist</th>
                                    <th width="150">Forms</th>
                                     <th width="120">Reports</th>
                                </tr>
                            </thead>
                            <tbody id="tasks-activity-{{ $activity->id }}">
                                @foreach($masterTasks as $taskIndex => $masterTask)
                                    @php 
                                        $taskInfo = $taskStatuses[$taskIndex];
                                        $taskId = $taskInfo['id'];
                                        $taskName = $taskInfo['exists'] ? 
                                            ($existingTasks->where('job_master_activity_task_id', $masterTask->id)->first()->task_name ?? $masterTask->task_name) : 
                                            $masterTask->task_name;
                                        $taskStatus = $taskInfo['status'];
                                        $assignedUserId = $taskInfo['assigned_to'];
                                        
                                        // Get the existing task if it exists
                                        $existingTask = $taskInfo['exists'] ? 
                                            $existingTasks->where('job_master_activity_task_id', $masterTask->id)->first() : 
                                            null;
                                        
                                        $startDate = $existingTask->start_date ?? '';
                                        $endDate = $existingTask->end_date ?? '';
                                        
                                        $previousTask = $masterTasks[$taskIndex - 1] ?? null;

                                        if ($previousTask) {
                                            $previousTaskData = $existingTasks
                                                ->where('job_master_activity_task_id', $previousTask->id)
                                                ->first();

                                            $previousStatus = $previousTaskData->status ?? null;
                                            $isPreviousDone = in_array($previousStatus, ['Completed', 'Skipped']);
                                            $isPreviousSkippable = $previousTask->is_skippable == 1;

                                            if (!$isPreviousDone && !$isPreviousSkippable) {
                                                $canAssignUser = false;
                                            }
                                        }
                                        
                                        if ($previousActivityCompleted) {
                                            // Check previous task status
                                            if ($taskIndex == 0) {
                                                // First task - enable if invoice created and not assigned yet
                                                $canAssignUser = !$assignedUserId;
                                            } else {
                                                // Check if previous task is completed
                                                $prevTaskInfo = $taskStatuses[$taskIndex - 1];
                                                if (in_array($prevTaskInfo['status'], ['Completed', 'Skipped']) && $prevTaskInfo['assigned_to']) {
                                                    // Previous task is completed and had an assignee
                                                    $canAssignUser = !$assignedUserId;
                                                }
                                            }
                                        }
                                        
                                        // Determine button state
                                        $isStarted = in_array($taskStatus, ['In Progress', 'Completed']);
                                        $isCompleted = $taskStatus == 'Completed';
                                        
                           $existingTask = $taskInfo['task'] ?? null;
                           $expectedEndDate = $existingTask->expected_end_date ?? '';
    
    // Use the formatted dates from the controller
    $startDateInput = $existingTask && $existingTask->start_date_formatted 
        ? $existingTask->start_date_formatted 
        : '';
    
    $endDateInput = $existingTask && $existingTask->end_date_formatted 
        ? $existingTask->end_date_formatted 
        : '';

                                        
                                        // Check if task has sub-tasks
// Check if task has sub-tasks with proper null check
$subtaskCount = 0;
if ($existingTask && method_exists($existingTask, 'subTasks')) {
    $subtaskCount = $existingTask->subTasks ? $existingTask->subTasks->count() : 0;
}                                    @endphp
                                    @php
                                      $canAssignUser = false;

// Allow assignment based on activity + task sequence (NO invoice dependency)
if ($previousActivityCompleted) {

    if ($taskIndex == 0) {
        // ✅ Always allow first task assignment (even without invoice)
        $canAssignUser = !$assignedUserId;

    } else {
        // ✅ Allow only if previous task is completed or skipped
        $prevTask = $masterTasks[$taskIndex - 1];
        $prevTaskData = $existingTasks
            ->where('job_master_activity_task_id', $prevTask->id)
            ->first();

        $prevStatus = $prevTaskData->status ?? 'Pending';

        $isPrevDone = in_array($prevStatus, ['Completed', 'Skipped']);

        if ($isPrevDone) {
            $canAssignUser = !$assignedUserId;
        }
    }
}
                                    @endphp
                                    @php
    $isAssignedToMe = auth()->id() == $assignedUserId;
  $isOperationsUser =
    auth()->user()->role->is_operations_manager == 1 ||
    auth()->user()->role->is_operations_executive == 1;
    $isTaskCompleted = strtolower($taskStatus) == 'completed';
@endphp
 @php
    $isAssignedToMe = auth()->id() == $assignedUserId;
@endphp
@php
    $isVisible = $canViewAllTasks || $isAssignedToMe;
@endphp
                                    <tr data-task-id="{{ $taskId }}" 
                                    data-visible="{{ $isVisible ? 1 : 0 }}"
                                    style="{{ !$isVisible ? 'display:none;' : '' }}"
                                        data-master-task-id="{{ $masterTask->id }}" 
                                        data-task-index="{{ $taskIndex }}"
                                        data-task-name="{{ $taskName }}"
                                        data-activity-id="{{ $activity->id }}"
                                         data-job-detail-id="{{ $jobDetailId }}"
         data-job-master-id="{{ $jobMasterId }}"
                                        data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                                        class="task-row {{ !$canAssignUser && $assignedUserId ? 'task-locked' : '' }}"
                                        data-allow-without-complete="{{ $masterTask->allow_without_complete }}"
                                        data-is-skippable="{{ $masterTask->is_skippable }}"
                                        data-skip-used="{{ $existingTask && $existingTask->skip_used ? '1' : '0' }}">
                                        <td>{{ $loop->iteration }}</td>
                                      <td>
 <div class="position-relative d-flex align-items-center" style="min-width:300px;">

    <input type="text"
           name="tasks[{{ $activity->id }}][{{ $taskIndex }}][task_name]"
           class="form-control task-name-input pe-5"
           value="{{ $taskName }}"
           placeholder="Enter task name"
           @if(!$canAssignUser && $assignedUserId) readonly @endif
           readonly
           title="{{ $taskName }}">

    @php
        $hasAlert = false;
        $alertMessage = '';

        if ($taskId && isset($taskAlertData[$taskId]) && count($taskAlertData[$taskId]) > 0) {
            $hasAlert = true;
            $alertMessages = array_column($taskAlertData[$taskId], 'alert_message');
            $alertMessage = implode(' | ', $alertMessages);
        }
    @endphp

   @if($hasAlert)
    <i class="mdi mdi-alert task-alert-icon task-alert-btn" 
       data-task-id="{{ $taskId }}"
       data-alert-message="{{ $alertMessage }}"
       data-task-name="{{ $taskName }}"
       title="View Alert"
       style="
           position: absolute;
           right: 10px;
           top: 50%;
           transform: translateY(-50%);
           color: #dc3545;
           font-size: 20px;
           cursor: pointer;
           z-index: 5;
           background: none !important;
           background-color: transparent !important;
           border: none !important;
           outline: none !important;
           box-shadow: none !important;
           padding: 0 !important;
           margin: 0 !important;
           line-height: 1 !important;
           display: inline-block !important;
           width: auto !important;
           height: auto !important;
       ">
    </i>
@endif

</div>
    
    @if($taskId)
        <input type="hidden" 
               name="tasks[{{ $activity->id }}][{{ $taskIndex }}][id]" 
               value="{{ $taskId }}">
        <input type="hidden" 
               name="tasks[{{ $activity->id }}][{{ $taskIndex }}][job_master_activity_task_id]" 
               value="{{ $masterTask->id }}">
        <input type="hidden" 
               name="tasks[{{ $activity->id }}][{{ $taskIndex }}][job_activity_id]" 
               value="{{ $activity->id }}">
    @else
        <input type="hidden" 
               name="new_tasks[{{ $activity->id }}_{{ $taskIndex }}][job_activity_id]" 
               value="{{ $activity->id }}">
        <input type="hidden" 
               name="new_tasks[{{ $activity->id }}_{{ $taskIndex }}][job_master_activity_task_id]" 
               value="{{ $masterTask->id }}">
    @endif
</td>
     <td>
    @php
        $isOperationsManager = auth()->user()->role->is_operations_manager == 1 ||
                              auth()->user()->role->is_operations_executive == 1;
        $isTaskCompleted = strtolower($taskStatus) == 'completed';
        $canEditAssignment = $isOperationsManager && !$isTaskCompleted;
        
        // Get the department ID for this task
        $taskDepartmentId = $masterTask->department_id ?? null;
        
        // Filter users by department
        $filteredUsers = $users;
        if ($taskDepartmentId && isset($usersByDepartment[$taskDepartmentId])) {
            $filteredUsers = $usersByDepartment[$taskDepartmentId];
        } elseif ($taskDepartmentId) {
            // If no users found for this department, fallback to all users
            $filteredUsers = $users;
        }
    @endphp

    {{-- CASE 1: NEW ASSIGNMENT --}}
    @if($canAssignUser)
        <select name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][assigned_to]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][assigned_to]' }}" 
                class="form-control assigned-user-select" 
                data-task-index="{{ $taskIndex }}"
                data-job-detail-id="{{ $jobDetailId }}"
                data-job-master-id="{{ $jobMasterId }}"
                data-activity-id="{{ $activity->id }}"
                data-task-department="{{ $taskDepartmentId }}"
                data-allow-without-complete="{{ $masterTask->allow_without_complete }}" disabled>
            <option value="">-- Select User --</option>
            @foreach($filteredUsers as $user)
                <option value="{{ $user->id }}" 
                    {{ ($assignedUserId == $user->id) ? 'selected' : '' }}>
                    {{ $user->name }}
                    <!-- @if($user->payroll && $user->payroll->department)
                        ({{ $user->payroll->department->name }})
                    @endif -->
                </option>
            @endforeach
        </select>
        <!-- @if($taskDepartmentId)
            <small class="text-muted d-block mt-1">
                <i class="mdi mdi-account-multiple"></i> 
                Showing users from task department
            </small>
        @endif -->

    {{-- CASE 2: ALREADY ASSIGNED --}}
    @elseif($assignedUserId)
        @if($canEditAssignment)
            <select name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][assigned_to]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][assigned_to]' }}" 
                    class="form-control assigned-user-select" disabled>
                @foreach($filteredUsers as $user)
                    <option value="{{ $user->id }}" 
                        {{ ($assignedUserId == $user->id) ? 'selected' : '' }}>
                        {{ $user->name }}
                        <!-- @if($user->payroll && $user->payroll->department)
                            ({{ $user->payroll->department->name }})
                        @endif -->
                    </option>
                @endforeach
            </select>
        @else
            <input type="text" class="form-control" 
                   value="{{ $users->firstWhere('id', $assignedUserId)->name ?? 'N/A' }}" 
                   readonly>
            <input type="hidden" 
                   name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][assigned_to]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][assigned_to]' }}" 
                   value="{{ $assignedUserId }}">
        @endif

    {{-- CASE 3: PREVIOUS TASK NOT COMPLETED --}}
    @else
        <select class="form-control" disabled>
            <option value="">-- Select User --</option>
        </select>
        <small class="text-muted d-block mt-1">
            <i class="mdi mdi-lock"></i> Complete previous task first
        </small>
    @endif
</td>
<td>
    @if($existingTask && $expectedEndDate)
        {{-- AFTER SAVE --}}
        <span class="badge bg-warning text-dark">
            {{ \Carbon\Carbon::parse($expectedEndDate)->format('d-m-Y H:i') }}
        </span>
        <input type="hidden" 
               name="tasks[{{ $activity->id }}][{{ $taskIndex }}][expected_end_date]" 
               value="{{ $expectedEndDate }}">
    @else
        {{-- ALWAYS SHOW INPUT - FIXED NAME FOR FIRST TASK --}}
        <input type="datetime-local"
               name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][expected_end_date]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][expected_end_date]' }}"
               class="form-control expected-end-date-input"
               style="min-width:180px;"
               {{ !$assignedUserId ? 'disabled' : '' }}
               @if($taskIndex == 0 && $assignedUserId) required @endif>
    @endif
</td>
                                        <td>
                                            <span class="badge status-badge 
                                                {{ 
    $taskStatus == 'Completed' ? 'bg-success' : 
    ($taskStatus == 'In Progress' ? 'bg-warning' : 
    ($taskStatus == 'Skipped' ? 'bg-primary' : 'bg-secondary')) 
}}">
                                                {{ $taskStatus }}
                                            </span>
                                            @if($taskId)
                                                <input type="hidden" 
                                                       name="tasks[{{ $activity->id }}][{{ $taskIndex }}][status]" 
                                                       value="{{ $taskStatus }}"
                                                       class="task-status-input">
                                            @else
                                                <input type="hidden" 
                                                       name="new_tasks[{{ $activity->id }}_{{ $taskIndex }}][status]" 
                                                       value="{{ $taskStatus }}"
                                                       class="task-status-input">
                                            @endif
                                        </td>
                                   <td>
    <input type="datetime-local" 
           name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][start_date]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][start_date]' }}" 
           class="form-control start-date" 
           value="{{ $startDateInput }}"
           style="min-width: 180px;"
           {{ (!$assignedUserId || $taskStatus == 'Completed') ? 'disabled' : '' }} readonly>
</td>
<td>
    <input type="datetime-local" 
           name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][end_date]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][end_date]' }}" 
           class="form-control end-date" 
           value="{{ $endDateInput }}"
           style="min-width: 180px;"
           {{ (!$assignedUserId || $taskStatus == 'Completed') ? 'disabled' : '' }} readonly>
</td>
                                        @if($taskStatus == 'Completed')
                                            <input type="hidden" 
                                                   name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][start_date]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][start_date]' }}" 
                                                   value="{{ $startDateInput }}">
                                            <input type="hidden" 
                                                   name="{{ $taskId ? 'tasks[' . $activity->id . '][' . $taskIndex . '][end_date]' : 'new_tasks[' . $activity->id . '_' . $taskIndex . '][end_date]' }}" 
                                                   value="{{ $endDateInput }}">
                                        @endif
                  <td>
    <div class="d-flex gap-2 align-items-center">
        {{-- START BUTTON --}}
        @if($assignedUserId && $isAssignedToMe && strtolower($taskStatus) == 'pending')
            <button type="button" class="btn btn-sm btn-success start-task-btn">
                <i class="mdi mdi-play"></i> Start
            </button>
            @if($existingTask && $existingTask->skip_used)
                <input type="hidden" 
                       name="tasks[{{ $activity->id }}][{{ $taskIndex }}][skip_used]" 
                       value="1"
                       class="skip-used-input">
            @endif
        
        {{-- END BUTTON --}}
        @elseif($assignedUserId && $isAssignedToMe && strtolower($taskStatus) == 'in progress')
            <button type="button" class="btn btn-sm btn-danger end-task-btn">
                <i class="mdi mdi-stop"></i> End
            </button>

        {{-- COMPLETED --}}
        @elseif(strtolower($taskStatus) == 'completed')
            <button type="button" class="btn btn-sm btn-info" disabled>
                <i class="mdi mdi-check"></i> Completed
            </button>

        {{-- LOCKED --}}
        @else
            <button type="button" class="btn btn-sm btn-secondary" disabled>
                <i class="mdi mdi-lock"></i> Locked
            </button>
        @endif

        {{-- REASSIGN BUTTON (Only for non-completed tasks with assignee) --}}
        @php
            $user = auth()->user();
            $canReassign = false;
            $isTaskCompleted = strtolower($taskStatus) == 'completed';
            $hasAssignee = !empty($assignedUserId);
            
            // Check if user has permission to reassign (admin, operations manager, marketing manager, accounts)
            if ($user && !$isTaskCompleted && $hasAssignee) {
                $canReassign = $user->role->is_admin == 1 || 
                              $user->role->is_operations_manager == 1 || 
                               
                              $user->role->is_marketing_manager == 1 || 
                              $user->role->is_accounts == 1;
            }
        @endphp
        
      @if($canReassign)
    <button type="button" 
            class="btn btn-sm btn-warning reassign-task-btn"
            data-task-id="{{ $taskId }}"
            data-task-name="{{ $taskName }}"
            data-current-user-id="{{ $assignedUserId }}"
            data-current-user-name="{{ $users->firstWhere('id', $assignedUserId)->name ?? 'N/A' }}"
            data-activity-id="{{ $activity->id }}"
            data-job-detail-id="{{ $jobDetailId }}"
            data-job-master-id="{{ $jobMasterId }}"
            data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
            data-task-status="{{ $taskStatus }}"
            data-task-department="{{ $masterTask->department_id ?? '' }}"
            data-task-department-name="{{ $masterTask->department ? $masterTask->department->name : 'Not specified' }}"
            title="Reassign this task to another user">
        <i class="mdi mdi-account-switch"></i> Reassign
    </button>
@endif
    </div>
</td>
  
                                        <td>
                                        @if($taskId)
   @php
    // Check if this master task has any subtasks
    $hasSubtasks = false;
    $subtaskCount = 0;
    $completedSubtaskCount = 0;
    $masterTaskId = $masterTask->id ?? null;
    
    if ($masterTaskId && isset($masterSubtasksMap[$masterTaskId])) {
        $hasSubtasks = $masterSubtasksMap[$masterTaskId]->count() > 0;
        $subtaskCount = $masterSubtasksMap[$masterTaskId]->count();
        
        // Count completed subtasks for this specific task
        if ($taskId && $existingTask && method_exists($existingTask, 'subTasks')) {
            $subtasks = $existingTask->subTasks;
            if ($subtasks && $subtasks->count() > 0) {
                $completedSubtaskCount = $subtasks->where('status', 'Completed')->count();
            }
        }
    }
    
    $remainingSubtasks = $subtaskCount - $completedSubtaskCount;
    $showSubtaskWarning = $hasSubtasks && $remainingSubtasks > 0;
@endphp
    
   @if($hasSubtasks)
    <div class="d-flex flex-column gap-1">
        <button type="button" 
                class="btn btn-sm {{ $remainingSubtasks == 0 ? 'btn-success' : 'btn-warning' }} add-subtask-from-task-btn"
                data-task-id="{{ $taskId }}"
                data-master-task-id="{{ $masterTask->id ?? '' }}"
                data-task-name="{{ $taskName }}"
                data-allow-without-complete="{{ $masterTask->allow_without_complete }}"
                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                title="{{ $remainingSubtasks > 0 ? $remainingSubtasks . ' subtask(s) remaining' : 'All subtasks completed' }}">
            <!-- <i class="mdi mdi-plus-circle"></i> -->
            <span class="badge bg-light text-dark ms-1 subtask-count">
                <!-- {{ $completedSubtaskCount }}/ -->
                {{ $subtaskCount }}</span>
            @if($remainingSubtasks > 0)
                <span class="badge bg-danger ms-1 warning-badge" title="{{ $remainingSubtasks }} subtask(s) pending completion">
                    <i class="mdi mdi-alert"></i> {{ $remainingSubtasks }}
                </span>
            @endif
        </button>
    </div>
@else
        <button type="button" 
            class="btn btn-sm btn-secondary" 
            disabled
            title="No subtasks available for this task">
        <i class="mdi mdi-plus-circle"></i>
        <span class="badge bg-light text-dark ms-1">0</span>
    </button>
@endif

@endif
</td>
<td>
@php
    // Get existing checklists for this specific task with their actual record IDs
    $existingChecklistsData = [];
    $checklistCount = 0;
    $completedChecklistCount = 0;
    $masterTaskId = $masterTask->id ?? null;
    
    if ($taskId && isset($existingChecklistsByTask[$taskId])) {
        $existingChecklistsData = $existingChecklistsByTask[$taskId];
        $completedChecklistCount = count($existingChecklistsData);
    }
    
    if ($masterTaskId && isset($masterChecklistsMap[$masterTaskId])) {
        $checklistCount = $masterChecklistsMap[$masterTaskId]->count();
    }
    
    $remainingChecklists = $checklistCount - $completedChecklistCount;
@endphp

@if($checklistCount > 0)
    <button type="button" 
            class="btn btn-sm {{ $remainingChecklists == 0 ? 'btn-success' : 'btn-warning' }} show-checklist-btn"
            data-task-id="{{ $taskId ?? '' }}"
            data-master-task-id="{{ $masterTask->id ?? '' }}"
            data-task-name="{{ $taskName }}"
            data-existing-checklist-data="{{ json_encode($existingChecklistsData) }}"
            title="{{ $remainingChecklists > 0 ? $remainingChecklists . ' checklist(s) remaining' : 'All checklists completed' }}">
        <i class="mdi mdi-format-list-checkbox"></i>
        <span class="badge bg-light text-dark ms-1 checklist-count">{{ $completedChecklistCount }}/{{ $checklistCount }}</span>
        @if($remainingChecklists > 0)
            <span class="badge bg-danger ms-1 warning-badge" title="{{ $remainingChecklists }} checklist(s) pending completion">
                <i class="mdi mdi-alert"></i> {{ $remainingChecklists }}
            </span>
        @endif
    </button>
@else
    <button type="button" 
            class="btn btn-sm btn-secondary" 
            disabled
            title="No checklists available for this task">
        <i class="mdi mdi-format-list-checkbox"></i>
        <span class="badge bg-light text-dark ms-1">0</span>
    </button>
@endif
                                        </td>
<td class="text-center">
    @php
        $hasForms = false;
        $formsList = [];
        $requiredForms = [];
        $formFieldsWithRequired = [];
        $hasAlert = false;
        $alertMessage = '';
        $alertStyle = '';
        
        if ($taskId && isset($taskFormsMap[$masterTask->id]) && $taskFormsMap[$masterTask->id]->count() > 0) {
            $hasForms = true;
            foreach ($taskFormsMap[$masterTask->id] as $form) {
                $formsList[] = [
                    'name' => $form->field_name,
                    'required' => $form->required == 1,
                    'id' => $form->id,
                    'alert_required' => $form->alert_required == 1,
                    'alert_value' => $form->alert_value ?? ''
                ];
                if ($form->required == 1) {
                    $requiredForms[] = $form->field_name;
                    $formFieldsWithRequired[] = $form;
                }
            }
        }
        
        // Check for alerts in this task
        $alertData = [];
        if ($taskId && isset($taskAlertData[$taskId]) && count($taskAlertData[$taskId]) > 0) {
            $hasAlert = true;
            $alertData = $taskAlertData[$taskId];
            $alertMessages = array_column($alertData, 'alert_message');
            $alertMessage = implode(' | ', $alertMessages);
            $alertStyle = 'btn-danger'; // Red color for alert
        }
        
        // Check if all required forms are filled
        $allRequiredFilled = true;
        $missingForms = [];
        
        if ($taskId && isset($existingTaskFormData[$taskId]) && $hasForms) {
            foreach ($taskFormsMap[$masterTask->id] as $form) {
                if ($form->required == 1) {
                    $hasValue = isset($existingTaskFormData[$taskId][$form->id]) && 
                                !empty($existingTaskFormData[$taskId][$form->id]['response_value']);
                    if (!$hasValue) {
                        $allRequiredFilled = false;
                        $missingForms[] = $form->field_name;
                    }
                }
            }
        } else if ($hasForms && count($requiredForms) > 0) {
            $allRequiredFilled = false;
            $missingForms = $requiredForms;
        }
        
        // Determine button color: red for alerts, orange for missing required, green if all good
        $btnClass = 'btn-secondary';
        if ($hasAlert) {
            $btnClass = 'btn-danger'; // Red for alerts
        } elseif ($allRequiredFilled) {
            $btnClass = 'btn-success'; // Green for completed
        } elseif ($hasForms && !$allRequiredFilled) {
            $btnClass = 'btn-warning'; // Orange for pending
        }
        $isTaskCompleted = strtolower($taskStatus) == 'completed';

         $showFormWarning = $isTaskCompleted && !$allRequiredFilled && $hasForms;
    @endphp
    
    @if($hasForms)
        <div class="d-flex flex-column gap-1">
            <button type="button" 
                    class="btn btn-sm {{ $btnClass }} show-forms-btn position-relative"
                    data-task-id="{{ $taskId }}"
                    data-master-task-id="{{ $masterTask->id }}"
                    data-task-name="{{ $taskName }}"
                    data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                    data-required-forms="{{ json_encode($requiredForms) }}"
                    data-allow-without-complete="{{ $masterTask->allow_without_complete }}"
                    data-missing-forms="{{ json_encode($missingForms) }}"
                    data-has-alert="{{ $hasAlert ? 'true' : 'false' }}"
                    data-alert-message="{{ $alertMessage }}"
                    title="{{ $hasAlert ? $alertMessage : ($allRequiredFilled ? 'All forms completed' : 'Fill required forms') }}">
                <i class="mdi mdi-form-select"></i>
                <span class="badge bg-light text-dark ms-1 forms-count">{{ count($formsList) }}</span>
                
                <!-- @if($hasAlert)
                    <span class="badge bg-danger ms-1 pulse-badge" title="{{ $alertMessage }}">
                        <i class="mdi mdi-alert-circle"></i> Alert
                    </span>
                @elseif(!$allRequiredFilled && count($requiredForms) > 0)
                    <span class="badge bg-danger ms-1" title="Required forms not filled">
                        <i class="mdi mdi-alert"></i> {{ count($missingForms) }}
                    </span>
                @endif -->
            </button>
            
            {{-- Alert Message Display --}}
           {{-- Alert Message Display - Increased Size --}}
@if($hasAlert)
    <!-- <div class="alert alert-danger alert-sm mt-1 mb-0 py-1 px-2" 
         style="font-size: 0.7rem; line-height: 1.4; padding: 2px 6px !important; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; border-radius: 4px;"
         title="{{ $alertMessage }}">
        <i class="mdi mdi-alert-circle me-1" style="font-size: 0.8rem;"></i>
        <strong style="font-size: 0.65rem;">Alert!</strong>
        <span style="font-size: 0.6rem; color: #721c24;">{{ Str::limit($alertMessage, 20) }}</span>
    </div> -->
@endif
        </div>
        
        {{-- Hidden field to track form completion status --}}
        <input type="hidden" 
               name="task_forms_completed[{{ $taskId }}]" 
               value="{{ $allRequiredFilled ? '1' : '0' }}"
               class="task-forms-status">
               
        @if($showFormWarning)
            <div class="text-danger small mt-1" style="font-size: 0.65rem;">
                <i class="mdi mdi-alert-circle"></i> Fill forms to complete
            </div>
        @endif
    @else
        <button type="button" 
                class="btn btn-sm btn-secondary" 
                disabled
                title="No forms available for this task">
            <i class="mdi mdi-form-select"></i>
            <span class="badge bg-light text-dark ms-1">0</span>
        </button>
    @endif
</td>
<td class="text-center">
    @php
        $hasReports = false;
        $reportsList = [];
        
        // Get master task ID
        $currentMasterTaskId = $masterTask->id ?? null;
        
        // Check if there are reports in the master reports map
        if ($currentMasterTaskId && isset($masterReportsMap[$currentMasterTaskId]) && $masterReportsMap[$currentMasterTaskId]->count() > 0) {
            $hasReports = true;
            foreach ($masterReportsMap[$currentMasterTaskId] as $masterReport) {
                $reportsList[] = [
                    'id' => $masterReport->id,
                    'name' => $masterReport->report->name ?? $masterReport->name ?? 'Report',
                    'content' => $masterReport->content ?? $masterReport->template ?? '',
                    'sequence' => $masterReport->sequence ?? 0
                ];
            }
            // Sort by sequence
            usort($reportsList, function($a, $b) {
                return $a['sequence'] <=> $b['sequence'];
            });
        }
    @endphp
    
   @if($hasReports)
    <div class="d-flex flex-column gap-1">
        <button type="button" 
                class="btn btn-sm btn-info show-reports-btn"
                data-task-id="{{ $taskId }}"
                data-master-task-id="{{ $currentMasterTaskId }}"
                data-task-name="{{ $taskName }}"
                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                data-reports="{{ json_encode($reportsList) }}"
                title="View Reports">
            <i class="mdi mdi-file-document"></i>
            <span class="badge bg-light text-dark ms-1">{{ count($reportsList) }}</span>
        </button>
    </div>
@endif
</td>
                            </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    @endif
    
    @if(!$hasTasks)
        <div class="alert alert-warning">
            @if(!$job->activities || $job->activities->count() == 0)
                No activities found for this job.
            @elseif(!$job->jobMaster)
                No Job Master associated with this job.
            @else
                No tasks found .
            @endif
        </div>
    @endif
</div>

{{-- ==================== SUB TASKS TAB ==================== --}}
<div class="tab-pane fade" id="subtasks" role="tabpanel">
    <!-- <div class="mb-3">
        <button type="button" class="btn btn-primary btn-sm" id="add-subtask-btn">
            <i class="mdi mdi-plus"></i> Add New Sub Task
        </button>
    </div> -->
    
    {{-- Hidden fields to store pre-selected task info --}}
    <input type="hidden" id="preselected-task-id" value="">
    <input type="hidden" id="preselected-task-name" value="">
    <input type="hidden" id="preselected-activity-name" value="">
    <input type="hidden" id="preselected-master-task-id" value="">
    
    @php
        // Collect tasks with subtasks for grouping
        $tasksWithSubtasks = [];
        
        if ($job->activities && $job->activities->count() > 0) {
            foreach ($job->activities as $activity) {
                if ($activity->tasks && $activity->tasks->count() > 0) {
                    foreach ($activity->tasks as $task) {
                        if ($task && method_exists($task, 'subTasks') && $task->subTasks && $task->subTasks->count() > 0) {
                            $activityName = $activity->product->name ?? $activity->name ?? 'N/A';
                            
                            $tasksWithSubtasks[] = [
                                'task_id' => $task->id,
                                'job_master_activity_task_id' => $task->job_master_activity_task_id,
                                'task_name' => $task->task_name,
                                'activity_name' => $activityName,
                                'is_editable' => is_null($activity->purchase_id) && is_null($activity->invoice_id),
                                'subtasks' => $task->subTasks
                            ];
                        }
                    }
                }
            }
        }
    @endphp
    
    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
        <table class="table table-bordered align-middle" id="subtasks-table">
            <thead class="table-light">
                 <tr>
                    <th width="50">#</th>
                    <th width="350">Sub Task</th>
                    <th width="150">Assigned To</th>
                    <th width="100">Status</th>
                    <th width="180">Start Date/Time</th>
                    <th width="180">End Date/Time</th>
                    <th width="200">Remarks</th>
                    <th width="180">Actions</th>
                 </tr>
            </thead>
            <tbody id="subtasks-table-body">
                @php $globalSubtaskCounter = 0; @endphp
                
                {{-- Display existing sub-tasks grouped by task --}}
                @if(count($tasksWithSubtasks) > 0)
                    @foreach($tasksWithSubtasks as $taskGroup)
                        @php $taskGroupSubtasks = $taskGroup['subtasks']; @endphp
                        
                        {{-- Task Group Header --}}
                        <tr class="table-secondary task-group-header" data-task-id="{{ $taskGroup['task_id'] }}">
                            <td colspan="8" class="p-2">
                                <strong>
                                    <i class="mdi mdi-folder-outline me-2"></i>
                                    Activity: {{ $taskGroup['activity_name'] }} | 
                                    Task: {{ $taskGroup['task_name'] }}
                                </strong>
                                <span class="badge bg-info ms-2">{{ $taskGroupSubtasks->count() }} subtask(s)</span>
                                <input type="hidden" name="task_group[{{ $taskGroup['task_id'] }}][task_id]" value="{{ $taskGroup['task_id'] }}">
                                <input type="hidden" name="task_group[{{ $taskGroup['task_id'] }}][task_name]" value="{{ $taskGroup['task_name'] }}">
                                <input type="hidden" name="task_group[{{ $taskGroup['task_id'] }}][activity_name]" value="{{ $taskGroup['activity_name'] }}">
                                <input type="hidden" name="task_group[{{ $taskGroup['task_id'] }}][job_master_activity_task_id]" value="{{ $taskGroup['job_master_activity_task_id'] }}">
                            </td>
                        </tr>
                        
                        {{-- Subtask Rows --}}
                        @foreach($taskGroupSubtasks as $subtask)
                            @php 
                                $globalSubtaskCounter++;
                                // Check if the parent activity is editable
                                $parentActivity = $subtask->task->jobActivity ?? null;
                                $isActivityEditable = $parentActivity && is_null($parentActivity->purchase_id) && is_null($parentActivity->invoice_id);
                                
                                // For subtasks, we want them to be editable as long as:
                                // 1. The parent activity is editable (no purchase/invoice)
                                // 2. OR the subtask is not completed (allow status changes until completed)
                                $isSubtaskEditable = $isActivityEditable || $subtask->status != 'Completed';
                                
                                $subtaskStatus = $subtask->status ?? 'Pending';
                                $subtaskStatusLower = strtolower($subtaskStatus);
                                $subtaskAssignedTo = $subtask->assigned_to ?? null;
                                
                                // Format dates for input fields
                                $subtaskStartDate = $subtask->start_date ? \Carbon\Carbon::parse($subtask->start_date)->format('Y-m-d\TH:i') : '';
                                $subtaskEndDate = $subtask->end_date ? \Carbon\Carbon::parse($subtask->end_date)->format('Y-m-d\TH:i') : '';
                                
                                // Get the master subtask name from the relationship
                                $masterSubtaskName = '';
                                if ($subtask->job_master_subtask_id) {
                                    // Try to get the name from the master subtask
                                    $masterSubtask = \App\Models\JobTaskSubtask::find($subtask->job_master_subtask_id);
                                    $masterSubtaskName = $masterSubtask->subtask_name ?? $masterSubtask->name ?? '';
                                }
                                
                                // Build dropdown options for this subtask
                                $subtaskOptions = [];
                                $currentMasterTaskId = $taskGroup['job_master_activity_task_id'] ?? null;
                                
                                if ($currentMasterTaskId && isset($masterSubtasksMap[$currentMasterTaskId])) {
                                    $masterSubtasks = $masterSubtasksMap[$currentMasterTaskId];
                                    foreach ($masterSubtasks as $masterSubtask) {
                                        $subtaskOptions[] = [
                                            'id' => $masterSubtask->id,
                                            'name' => $masterSubtask->subtask_name ?? $masterSubtask->name ?? 'N/A'
                                        ];
                                    }
                                }
                            @endphp
                            
                            <tr data-subtask-id="{{ $subtask->id }}" 
                                data-task-id="{{ $taskGroup['task_id'] }}"
                                data-subtask-status="{{ $subtaskStatus }}"
                                data-subtask-assigned="{{ $subtaskAssignedTo }}"
                                class="{{ $isSubtaskEditable ? '' : 'bg-light readonly-row' }}">
                                 <td>{{ $globalSubtaskCounter }}</td>
                                 <td>
                                    @if($isSubtaskEditable)
                                        <select 
                                            name="existing_subtasks[{{$subtask->id}}][job_master_subtask_id]" 
                                            class="form-control subtask-select"
                                            data-original-value="{{$subtask->job_master_subtask_id ?? '' }}"
                                            >
                                            <option value="">-- Select Sub Task --</option>
                                            @foreach($subtaskOptions as $option)
                                                <option value="{{ $option['id'] }}" 
                                                    {{ ($subtask->job_master_subtask_id ?? '') == $option['id'] ? 'selected' : '' }}>
                                                    {{ $option['name'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" 
                                               name="existing_subtasks[{{ $subtask->id }}][task_id]" 
                                               value="{{ $taskGroup['task_id'] }}">
                                        <input type="hidden" 
                                               name="existing_subtasks[{{ $subtask->id }}][status]" 
                                               class="subtask-status-input" 
                                               value="{{ $subtaskStatus }}">
                                    @else
                                        <input type="text" class="form-control" 
                                               value="{{ $masterSubtaskName }}" 
                                               readonly>
                                        <input type="hidden" 
                                               name="existing_subtasks[{{ $subtask->id }}][job_master_subtask_id ]" 
                                               value="{{ $subtask->job_master_subtask_id }}">
                                    @endif
                                 </td>
                                 <td>
                                    @if($isSubtaskEditable)
                                        <select name="existing_subtasks[{{ $subtask->id }}][assigned_to]" 
                                                class="form-control subtask-assigned-select">
                                            <option value="">-- Select User --</option>
                                            @foreach($users as $user)
                                                <option value="{{ $user->id }}" 
                                                    {{ ($subtask->assigned_to ?? '') == $user->id ? 'selected' : '' }}>
                                                    {{ $user->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" class="form-control" 
                                               value="{{ $subtask->assignedUser->name ?? 'N/A' }}" readonly>
                                    @endif
                                 </td>
                                 <td>
                                    <span class="badge subtask-status-badge 
                                        {{ $subtaskStatusLower == 'completed' ? 'bg-success' : 
                                           ($subtaskStatusLower == 'in progress' ? 'bg-warning' : 'bg-secondary') }}">
                                        {{ $subtaskStatus }}
                                    </span>
                                 </td>
                                 <td>
                                    <input type="datetime-local" 
                                           name="existing_subtasks[{{ $subtask->id }}][start_date]" 
                                           class="form-control subtask-start-date" 
                                           value="{{ $subtaskStartDate }}"
                                           {{ $subtaskStatusLower == 'completed' ? 'disabled' : '' }} readonly>
                                 </td>
                                 <td>
                                    <input type="datetime-local" 
                                           name="existing_subtasks[{{ $subtask->id }}][end_date]" 
                                           class="form-control subtask-end-date" 
                                           value="{{ $subtaskEndDate }}"
                                           {{ $subtaskStatusLower == 'completed' ? 'disabled' : '' }} readonly>
                                    <input type="hidden" 
                                           name="existing_subtasks[{{ $subtask->id }}][end_date]" 
                                           class="hidden-end-date" 
                                           value="{{ $subtaskEndDate }}">
                                 </td>
                                 <td>
                                    @if($isSubtaskEditable)
                                        <textarea name="existing_subtasks[{{ $subtask->id }}][remarks]" 
                                                  class="form-control" 
                                                  rows="1">{{ $subtask->remarks ?? '' }}</textarea>
                                    @else
                                        <textarea class="form-control" rows="1" readonly>{{ $subtask->remarks ?? '' }}</textarea>
                                    @endif
                                 </td>
                                 <td>
                                    <div class="d-flex gap-1">
                                        @if($isSubtaskEditable)
                                            @if(!$subtaskAssignedTo)
                                                <button type="button" 
                                                        class="btn btn-sm btn-warning" 
                                                        disabled
                                                        title="Assign user first">
                                                    <i class="mdi mdi-account-alert"></i> Needs Assignment
                                                </button>
                                            @elseif($subtaskStatusLower == 'pending')
                                                <button type="button" 
                                                        class="btn btn-sm btn-success subtask-start-btn" 
                                                        data-subtask-id="{{ $subtask->id }}"
                                                        title="Start Sub Task">
                                                    <i class="mdi mdi-play"></i> Start
                                                </button>
                                            @elseif($subtaskStatusLower == 'in progress')
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger subtask-end-btn" 
                                                        data-subtask-id="{{ $subtask->id }}"
                                                        title="End Sub Task">
                                                    <i class="mdi mdi-stop"></i> End
                                                </button>
                                            @elseif($subtaskStatusLower == 'completed')
                                                <button type="button" 
                                                        class="btn btn-sm btn-info" 
                                                        disabled
                                                        title="Completed">
                                                    <i class="mdi mdi-check"></i> Completed
                                                </button>
                                            @endif
                                            
                                            <button type="button" class="btn btn-sm btn-danger delete-subtask-btn"
                                                    data-subtask-id="{{ $subtask->id }}"
                                                    title="Delete">
                                                <i class="mdi mdi-delete"></i>
                                            </button>
                                        @else
                                            @if($subtaskStatusLower == 'in progress' && $subtaskAssignedTo)
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger subtask-end-btn" 
                                                        data-subtask-id="{{ $subtask->id }}"
                                                        title="End Sub Task">
                                                    <i class="mdi mdi-stop"></i> End
                                                </button>
                                            @elseif($subtaskStatusLower == 'pending' && $subtaskAssignedTo)
                                                <button type="button" 
                                                        class="btn btn-sm btn-success subtask-start-btn" 
                                                        data-subtask-id="{{ $subtask->id }}"
                                                        title="Start Sub Task">
                                                    <i class="mdi mdi-play"></i> Start
                                                </button>
                                            @else
                                                <span class="badge bg-secondary">Locked</span>
                                            @endif
                                        @endif
                                    </div>
                                 </td>
                            </tr>
                        @endforeach
                        
                        {{-- Add spacer between task groups --}}
                        @if(!$loop->last)
                            <tr class="spacer-row">
                                <td colspan="8" style="height: 10px;"></td>
                            </tr>
                        @endif
                    @endforeach
                @else
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="alert alert-info mb-0">
                                No sub-tasks found. Click "Add New Sub Task" to create one.
                            </div>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

              {{-- ==================== ACTIVITIES TAB ==================== --}}
<div class="tab-pane fade" id="activities" role="tabpanel">
    <div class="mb-3">
        <button type="button" class="btn btn-primary btn-sm" id="add-activity-btn">
            <i class="mdi mdi-plus"></i> Add New Activity
        </button>
    </div>
    
    @if($job->activities && $job->activities->count() > 0)
    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
       <table class="table table-bordered table-striped align-middle text-nowrap">
    <thead class="table-light">
        <tr>
            <th style="width: 50px;">#</th>
            <th style="width: 300px;">Activity</th>
            <th style="width: 120px;">Currency</th>
            <th style="width: 100px;">Cost</th>
            <th style="width: 100px;">Actual Cost</th>
            <th style="width: 120px;">Invoice Amount</th>
            <th style="width: 100px;">VAT Type</th>
            <th style="width: 120px;">Tax</th>
            <th style="width: 120px;">Total Amount</th>
            <th style="width: 120px;">Purchase</th>
            <th style="width: 120px;">Invoice</th>
            <th style="width: 200px;">Remarks</th>
            <th style="width: 80px;">Actions</th>
        </tr>
    </thead>
    <tbody id="activities-table">
        @php $activityCounter = 0; @endphp
        @foreach($job->activities as $activity)
            @php 
                $isEditable = is_null($activity->purchase_id) && is_null($activity->invoice_id);
                $rowClass = $isEditable ? '' : 'bg-light readonly-row';
                $productTaxPercentage = $activity->product && $activity->product->taxx
    ? ($activity->product->taxx->percentage ?? 0)
    : 0;
                $vatType = $activity->vat_type ?? ($productTaxPercentage > 0 ? 'vat' : 'no_vat');
            @endphp
            <tr data-activity-id="{{ $activity->id }}" 
                class="{{ $rowClass }}"  
                data-job-detail-id="{{ $jobDetailId }}"
                data-job-master-id="{{ $jobMasterId }}"
                data-tax-percentage="{{ $productTaxPercentage }}"
                data-activity-counter="{{ $activityCounter }}"
                data-is-editable="{{ $isEditable ? 'true' : 'false' }}">
                
                <td>{{ ++$activityCounter }}</td>
                
                {{-- Activity name --}}
                <td style="min-width: 300px;">
                    <input type="text" class="form-control" 
                           value="{{ $activity->product->name ?? $activity->name }}" 
                           readonly
                           style="width: 100%; min-width: 300px;">
                    <input type="hidden" name="activities[{{ $activityCounter }}][id]" value="{{ $activity->id }}">
                    <input type="hidden" name="activities[{{ $activityCounter }}][activity_id]" value="{{ $activity->activity_id }}">
                    <input type="hidden" name="activities[{{ $activityCounter }}][quotation_activity_id]" value="{{ $activity->quotation_activity_id }}">
                    <input type="hidden" name="activities[{{ $activityCounter }}][product_id]" value="{{ $activity->product_id }}">
                    <input type="hidden" name="activities[{{ $activityCounter }}][tax_percentage]" value="{{ $productTaxPercentage }}" class="tax-percentage-hidden">
                </td>

                {{-- Currency --}}
                <td style="min-width: 120px;">
                    @if($isEditable)
                        <select name="activities[{{ $activityCounter }}][currency_id]" class="form-control currency-select" required>
                            <option value="">-- Select --</option>
                            @foreach($currencies as $currency)
                                <option value="{{ $currency->id }}"
                                    {{ $activity->currency_id == $currency->id ? 'selected' : '' }}>
                                    {{ $currency->code }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" class="form-control"
                               value="{{ $activity->currency->code ?? 'N/A' }}"
                               readonly>
                    @endif
                </td>

                {{-- Cost fields --}}
                <td style="min-width: 100px;">
                    <input type="number" name="activities[{{ $activityCounter }}][cost]" 
                           class="form-control cost-input" 
                           value="{{ $activity->cost }}" 
                           readonly style="min-width: 100px;">
                </td>
                
                <td style="min-width: 100px;">
                    @if($isEditable)
                        <input type="number" name="activities[{{ $activityCounter }}][actual_cost]" 
                               class="form-control actual-cost-input" 
                               value="{{ $activity->actual_cost }}" step="0.01" style="min-width: 100px;">
                    @else
                        <input type="number" class="form-control" 
                               value="{{ $activity->actual_cost }}" 
                               readonly style="min-width: 100px;">
                    @endif
                </td>

                {{-- Invoice amount --}}
                <td style="min-width: 120px;">
                    @if($isEditable)
                        <input type="number" name="activities[{{ $activityCounter }}][invoice_amount]" 
                               class="form-control invoice-amount-input" 
                               value="{{ $activity->invoice_amount }}" 
                               step="0.01" style="min-width: 120px;">
                    @else
                        <input type="number" class="form-control" 
                               value="{{ $activity->invoice_amount }}" 
                               readonly style="min-width: 120px;">
                    @endif
                </td>

                {{-- VAT Type Dropdown for editable rows --}}
               <td style="min-width: 100px;">

    {{-- STORE VALUE --}}
    <input type="hidden" 
           name="activities[{{ $activityCounter }}][vat_type]" 
           value="{{ $vatType }}">

    {{-- DISPLAY (READONLY) --}}
    @if($vatType == 'no_vat')
        <span class="badge bg-secondary">No VAT</span>
    @else
        <span class="badge bg-success">
            VAT 
        </span>
    @endif

</td>

                {{-- Tax Field - Auto-calculated for editable rows --}}
                <td style="min-width: 120px;">
                    @if($isEditable)
                        <input type="number" name="activities[{{ $activityCounter }}][tax]" 
                               class="form-control tax-input tax-display-{{ $activityCounter }}" 
                               value="{{ $activity->final_tax ?? 0 }}"
                               step="0.01" 
                               readonly 
                               style="min-width: 120px; background-color: #e9ecef;">
                    @else
                        <input type="number" name="activities[{{ $activityCounter }}][tax]" 
                               class="form-control" 
                               value="{{ $activity->final_tax ?? 0 }}"
                               step="0.01" 
                               readonly 
                               style="min-width: 120px; background-color: #e9ecef;">
                    @endif
                </td>

                {{-- Total Amount Field - Auto-calculated for editable rows --}}
                <td style="min-width: 120px;">
                    @if($isEditable)
                        <input type="number" name="activities[{{ $activityCounter }}][total_amount]" 
                               class="form-control total-amount-input total-display-{{ $activityCounter }}" 
                               value="{{ $activity->total_amount ?? ($activity->invoice_amount + ($activity->final_tax ?? 0)) }}"
                               step="0.01" 
                               readonly 
                               style="min-width: 120px; background-color: #e9ecef;">
                    @else
                        <input type="number" name="activities[{{ $activityCounter }}][total_amount]" 
                               class="form-control" 
                               value="{{ $activity->total_amount ?? ($activity->invoice_amount + ($activity->final_tax ?? 0)) }}"
                               step="0.01" 
                               readonly 
                               style="min-width: 120px; background-color: #e9ecef;">
                    @endif
                </td>

                {{-- Purchase Information --}}
                <td style="min-width: 120px;">
                    @if($activity->purchase_id)
                        <div class="purchase-info">
                            <b><small class="d-block">{{ $activity->purchase->invoice_no ?? 'N/A' }}</small></b>
                        </div>
                    @else
                        <span class="text-muted">No Purchase</span>
                    @endif
                </td>

                {{-- Invoice Information --}}
                <td style="min-width: 120px;">
                    @if($activity->invoice_id)
                        <div class="invoice-info">
                            @php
                                $invoiceIds = is_array($activity->invoice_id) ? $activity->invoice_id : 
                                              (is_string($activity->invoice_id) ? json_decode($activity->invoice_id, true) : []);
                                $invoiceIds = array_filter($invoiceIds);
                            @endphp
                            
                            @if(count($invoiceIds) > 0)
                                @foreach($invoiceIds as $index => $invId)
                                    @php
                                        $invoice = \App\Models\GoodsOut::find($invId);
                                    @endphp
                                    @if($invoice)
                                        <small class="text-muted d-block">
                                            {{ $invoice->invoice_no }}
                                            @if(!$loop->last), @endif
                                        </small>
                                    @endif
                                @endforeach
                            @else
                                <span class="text-muted">Invalid Invoice Data</span>
                            @endif
                        </div>
                    @else
                        <span class="text-muted">No Invoice</span>
                    @endif
                </td>

                {{-- Remarks --}}
                <td style="min-width: 200px;">
                    @if($isEditable)
                        <input type="text" 
                               name="activities[{{ $activityCounter }}][remarks]" 
                               class="form-control" 
                               value="{{ $activity->remarks }}"
                               placeholder="Enter remarks">
                    @else
                        <input type="text" 
                               class="form-control" 
                               value="{{ $activity->remarks }}" 
                               readonly>
                    @endif
                </td>

                {{-- Actions --}}
                <td style="width: 80px;">
                    @if($isEditable)
                        @if($activity->is_skippable)
                            <button type="button" class="btn btn-sm btn-danger remove-activity-btn" 
                                    title="Delete Activity">
                                <i class="mdi mdi-delete"></i>
                            </button>
                        @else
                            <span class="badge bg-secondary" title="This activity cannot be deleted as it is mandatory">
                                <i class="mdi mdi-lock"></i> Required
                            </span>
                        @endif
                    @else
                        <span class="badge bg-secondary">Locked</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

    </div>
    @else
        <div class="alert alert-warning">
            No activities found for this job.
        </div>
    @endif
</div>

                {{-- ==================== DOCUMENTS TAB ==================== --}}
                <div class="tab-pane fade" id="documents" role="tabpanel">
                  @php $hasDocuments = false; @endphp
                  
                  @if($job->activities && $job->activities->count() > 0)
                    @foreach($job->activities as $activity)
                      @if($activity->documents && $activity->documents->count() > 0)
                        @php $hasDocuments = true; @endphp
                        <div class="mb-4 border p-3 rounded bg-light document-section" 
                             data-activity-id="{{ $activity->id }}"
                              data-job-detail-id="{{ $jobDetailId }}"
         data-job-master-id="{{ $jobMasterId }}">
                          <h6 class="text-primary mb-3">
                            Activity: {{ $activity->activity->product->name ?? $activity->name ?? 'N/A' }}
                            @if($activity->purchase_id || $activity->invoice_id)
                              <span class="badge bg-warning ms-2">Locked</span>
                            @endif
                          </h6>
                          
                          <table class="table table-bordered align-middle">
                            <thead class="table-light">
                              <tr>
                                <th>#</th>
                                <th>Document Type</th>
                                <th>Document Name</th>
                                <th>File</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                              </tr>
                            </thead>
                            <tbody>
                              @foreach($activity->documents as $docIndex => $doc)
                                @php $isDocEditable = is_null($activity->purchase_id) && is_null($activity->invoice_id); @endphp
                                <tr>
                                  <td>{{ $docIndex + 1 }}</td>
                                  <td>
                                    @if($isDocEditable)
                                      <input type="text" 
                                             class="form-control" 
                                             name="documents[{{ $activity->id }}][{{ $docIndex }}][document_type]" 
                                             value="{{ $doc->document_type }}" 
                                             required>
                                    @else
                                      <input type="text" class="form-control" 
                                             value="{{ $doc->document_type }}" 
                                             readonly>
                                    @endif
                                    <input type="hidden" 
                                           name="documents[{{ $activity->id }}][{{ $docIndex }}][id]" 
                                           value="{{ $doc->id }}">
                                  </td>
                                  <td>
                                    <input type="text" class="form-control" 
                                           value="{{ $doc->document_name }}" 
                                           readonly>
                                  </td>
                                  <td>
                                    @if($isDocEditable)
                                      <input type="file" 
                                             name="documents[{{ $activity->id }}][{{ $docIndex }}][file]" 
                                             class="form-control">
                                      <small class="text-muted">Leave empty to keep current file</small>
                                    @else
                                      <span class="text-muted">Cannot edit</span>
                                    @endif
                                  </td>
                                  <td>
                                    @if($isDocEditable)
                                      <input type="text" 
                                             name="documents[{{ $activity->id }}][{{ $docIndex }}][remarks]" 
                                             class="form-control" 
                                             value="{{ $doc->remarks }}">
                                    @else
                                      <input type="text" class="form-control" 
                                             value="{{ $doc->remarks }}" 
                                             readonly>
                                    @endif
                                  </td>
                                  <td>
                                    @if($isDocEditable)
                                      <button type="button" class="btn btn-sm btn-danger delete-document"
                                              data-document-id="{{ $doc->id }}">
                                        <i class="mdi mdi-delete"></i>
                                      </button>
                                    @else
                                      <span class="badge bg-secondary">Locked</span>
                                    @endif
                                  </td>
                                </tr>
                              @endforeach
                            </tbody>
                          </table>
                        </div>
                      @endif
                    @endforeach
                  @endif
                  
                  @if(!$hasDocuments)
                    <div class="alert alert-info">
                      No documents uploaded for this job.
                    </div>
                  @endif
                </div>

                {{-- ==================== LOGS TAB ==================== --}}
                <div class="tab-pane fade" id="logs" role="tabpanel">
                  @php $hasLogs = false; @endphp
                  
                  @if($job->activities && $job->activities->count() > 0)
                    @foreach($job->activities as $activity)
                      @if($activity->logs && $activity->logs->count() > 0)
                        @php $hasLogs = true; @endphp
                        <div class="mb-4 border p-3 rounded bg-light log-section">
                          <h6 class="text-primary mb-3">
                            Activity: {{ $activity->product->name ?? $activity->name ?? 'N/A' }}
                          </h6>
                          
                          <table class="table table-bordered">
                            <thead class="table-light">
                              <tr>
                                <th>#</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Logged By</th>
                                <th>Logged At</th>
                              </tr>
                            </thead>
                            <tbody>
                              @foreach($activity->logs as $logIndex => $log)
                                <tr>
                                  <td>{{ $loop->iteration }}</td>
                                  <td>{{ $log->status }}</td>
                                  <td>{{ $log->remarks }}</td>
                                  <td>{{ $log->user->name ?? 'N/A' }}</td>
                                  <td>{{ \Carbon\Carbon::parse($log->log_date)->format('Y-m-d H:i') }}</td>
                                </tr>
                              @endforeach
                            </tbody>
                          </table>
                        </div>
                      @endif
                    @endforeach
                  @endif
                  
                  @if(!$hasLogs)
                    <div class="alert alert-info">
                      No logs found for this job.
                    </div>
                  @endif
                </div>
              </div>
            </div>

            {{-- Submit --}}
            <div class="mt-4 text-end">
              <a href="{{ route('jobs.index') }}" class="btn btn-secondary me-2">Cancel</a>
              <button type="submit" id="submitBtn" class="btn btn-success">Update Job</button>
            </div>
          </form>
<div class="modal fade" id="checklistModal" tabindex="-1" aria-labelledby="checklistModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="checklistModalLabel">Manage Task Checklists</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="checklistModalBody">
                <div class="mb-3">
                    <strong>Task:</strong> <span id="modal-task-name"></span>
                    <input type="hidden" id="modal-task-id" value="">
                    <input type="hidden" id="modal-master-task-id" value="">
                </div>
                <hr>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="select-all-checklists">
                                </th>
                                <th width="40%">Checklist Item</th>
                                <th width="40%">Remarks</th>
                                <th width="20%">Valid Until</th>
                            </tr>
                        </thead>
                        <tbody id="checklist-items">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveChecklistsBtn">Save Checklists</button>
            </div>
        </div>
    </div>
</div>
<!--  -->

<!-- Replace your existing forms modal with this -->
<div class="modal fade" id="formsModal" tabindex="-1" aria-labelledby="formsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="formsModalLabel">Task Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="formsModalBody">
                <div class="mb-3">
                    <strong>Task:</strong> <span id="modal-task-name-form"></span>
                    <input type="hidden" id="modal-task-id-form" value="">
                    <input type="hidden" id="modal-master-task-id-form" value="">
                </div>
                {{-- Alert Container --}}
                <div id="form-alert-container" class="d-none mb-3"></div>
                <div id="form-validation-message" class="alert alert-warning d-none">
                    <i class="mdi mdi-alert-circle"></i> Please fill all required fields marked with <span class="text-danger">*</span>
                </div>
                <hr>
                <div id="form-fields">
                    {{-- Form fields will be loaded here --}}
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveFormsBtn">Save Form Data</button>
            </div>
        </div>
    </div>
</div>


{{-- Alert Modal --}}
<div class="modal fade" id="taskAlertModal" tabindex="-1" aria-labelledby="taskAlertModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="taskAlertModalLabel">
                    <i class="mdi mdi-alert-circle"></i> Task Alert
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="alertModalBody">
                <div class="mb-3">
                    <strong>Task:</strong> <span id="alertTaskName"></span>
                </div>
                <hr>
                <div class="alert alert-danger" id="alertMessageDisplay">
                    <i class="mdi mdi-alert-circle-outline me-2"></i>
                    <span id="alertMessageText"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="openFormsFromAlertBtn" data-bs-dismiss="modal">
                    <i class="mdi mdi-form-select"></i> Open Forms
                </button>
            </div>
        </div>
    </div>
</div>
<!--  -->
{{-- Task Reports Modal --}}
<div class="modal fade" id="reportsModal" tabindex="-1" aria-labelledby="reportsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reportsModalLabel">Task Reports</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="reportsModalBody">
                <div class="mb-3">
                    <strong>Task:</strong> <span id="modal-task-name-report"></span>
                    <input type="hidden" id="modal-task-id-report" value="">
                     <input type="hidden" id="modal-master-task-id-report" value="">  
                </div>
                <hr>
                
                {{-- Reports List --}}
                <div id="reports-list-container" class="mb-4">
                    <h6 class="mb-3">Available Reports:</h6>
                    <div id="reports-list" class="list-group">
                        {{-- Reports will be loaded here --}}
                    </div>
                </div>
                
                {{-- Report Content Display --}}
                <div id="report-content-container" style="display: none;">
                    <hr>
                    <h6 class="mb-3">Report Preview:</h6>
                    <div id="report-content" class="border rounded p-3 bg-light" style="max-height: 500px; overflow-y: auto;">
                        {{-- Report content will be displayed here --}}
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="generateReportBtn" style="display: none;">
                    <i class="mdi mdi-file-pdf-box"></i> Generate PDF
                </button>
            </div>
        </div>
    </div>
</div>
<!--  -->
<!-- Next Task Assignment Modal -->
<div class="modal fade" id="nextTaskAssignmentModal" tabindex="-1" aria-labelledby="nextTaskAssignmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="nextTaskAssignmentModalLabel">
                    <i class="mdi mdi-arrow-right-bold-circle"></i> Next Task Assignment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="mdi mdi-information"></i>
                    The current task has been completed. Please assign the next task and set expected completion date.
                </div>
                
                <div id="nextTaskInfo" class="mb-3">
                    <label class="form-label fw-bold">Next Task:</label>
                    <!-- <div class="border p-2 rounded bg-light" id="nextTaskName"></div> -->
                     <select id="nextTaskSelect" class="form-control">
</select>
                </div>
                
               <div class="mb-3">
    <label for="nextTaskUser" class="form-label fw-bold">
        Assign User <span class="text-danger">*</span>
    </label>
    <select id="nextTaskUser" class="form-control" required>
        <option value="">-- Select User --</option>
        @foreach($users as $user)
            <option value="{{ $user->id }}" 
                    data-department="{{ $user->payroll->department_id ?? '' }}">
                {{ $user->name }}
                <!-- @if($user->payroll && $user->payroll->department)
                    ({{ $user->payroll->department->name }})
                @endif -->
            </option>
        @endforeach
    </select>
</div>
                
                <div class="mb-3">
                    <label for="expectedEndDate" class="form-label fw-bold">
                        Expected Completion Date & Time <span class="text-danger">*</span>
                    </label>
                    <input type="datetime-local" id="expectedEndDate" class="form-control" required>
                    <small class="text-muted">Expected date and time when this task should be completed</small>
                </div>
            </div>
           <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
        <i class="mdi mdi-close"></i> Skip for Now
    </button>
    <button type="button" class="btn btn-primary" id="confirmNextTaskBtn">
        <i class="mdi mdi-check"></i> <span id="confirmBtnText">End & Assign</span>
    </button>
</div>
        </div>
    </div>
</div>


<!-- Reassign Task Modal -->
<div class="modal fade" id="reassignTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="mdi mdi-account-switch"></i> Reassign Task
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <div><strong>Task:</strong> <span id="reassignTaskName"></span></div>
                    <div><strong>Current Status:</strong> <span id="reassignTaskStatus"></span></div>
                    <div><strong>Current Assignee:</strong> <span id="reassignCurrentUser"></span></div>
                    <div><strong>Current Expected End Date:</strong> <span id="reassignCurrentEndDate"></span></div>
                    <div><strong>Task Department:</strong> <span id="reassignTaskDepartment"></span></div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Select New Assignee <span class="text-danger">*</span></label>
                    <select id="reassignUserSelect" class="form-control" required>
                        <option value="">-- Select User --</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" 
                                    data-department="{{ $user->payroll->department_id ?? '' }}">
                                {{ $user->name }}
                                <!-- @if($user->payroll && $user->payroll->department)
                                    ({{ $user->payroll->department->name }})
                                @endif -->
                            </option>
                        @endforeach
                    </select>
                    <!-- <small class="text-muted" id="reassignDepartmentNote">
                        <i class="mdi mdi-account-multiple"></i> Showing users from the task's department
                    </small> -->
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Update Expected End Date</label>
                    <input type="datetime-local" id="reassignExpectedEndDate" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-warning" id="confirmReassignBtn">
                    <i class="mdi mdi-check"></i> Confirm Reassignment
                </button>
            </div>
        </div>
    </div>
</div>


        </div>
      </div>
    </div>
  </div>
</div>

{{-- Modal for viewing documents --}}
<div class="modal fade" id="documentsModal" tabindex="-1" aria-labelledby="documentsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="documentsModalLabel">Activity Documents</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modalDocumentsContent">
        {{-- Content will be loaded via AJAX --}}
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>


<style>
/* Ensure tabs are visible */
.nav-tabs .nav-link {
    color: #495057;
    border: 1px solid transparent;
    border-top-left-radius: .25rem;
    border-top-right-radius: .25rem;
}

.nav-tabs .nav-link.active {
    color: #495057;
    background-color: #fff;
    border-color: #dee2e6 #dee2e6 #fff;
}

.tab-content {
    border: 1px solid #dee2e6;
    border-top: none;
    padding: 20px;
    background-color: #fff;
}

/* Ensure all content is visible */
.tab-pane {
    display: none;
}

.tab-pane.active {
    display: block;
}
</style>
@endsection
@section('script')
<script>
window.currentUserId = {{ auth()->id() }};
window.isOperationsManager = {{ (auth()->user()->role->is_operations_manager || auth()->user()->role->is_operations_executive) ? 'true' : 'false' }};
window.departmentsData = @json($departments->pluck('name', 'id') ?? []);
window.usersByDepartment = @json($usersByDepartment);
window.masterTasksData = {};

@foreach($jobMasterDataMap as $jobMasterId => $masterData)
    @foreach($masterData['activities'] as $activityData)
        @foreach($activityData['tasks'] as $taskData)
            window.masterTasksData['{{ $taskData['id'] }}'] = {
                department_id: '{{ $taskData['department_id'] ?? '' }}',
                task_name: '{{ $taskData['task_name'] }}'
            };
        @endforeach
    @endforeach
@endforeach

var allUsers = @json($users);
const BASE_URL = '{{ url("") }}';
const API_BASE_URL = '{{ url("/") }}';
const masterChecklistsMap = @json($masterChecklistsMap);
const existingChecklistsByTask = @json($existingChecklistsByTask);
const taskFormsMap = @json($taskFormsMap);
const existingTaskFormData = @json($existingTaskFormData);
const masterSubtasksMap = @json($masterSubtasksMap ?? []);
const availableTasks = @json($availableTasks);

console.log('=== DEPARTMENT DEBUGGING ===');
console.log('Departments Data:', window.departmentsData);
console.log('Users by Department:', window.usersByDepartment);
console.log('Master Tasks Data:', window.masterTasksData);
  let newSubtaskCounter = 0;
    
    // Initialize counter based on existing subtasks
    @php
        $totalSubtasks = 0;
        if (isset($tasksWithSubtasks) && count($tasksWithSubtasks) > 0) {
            foreach ($tasksWithSubtasks as $taskGroup) {
                $totalSubtasks += $taskGroup['subtasks']->count();
            }
        }
    @endphp
    
    newSubtaskCounter = {{ $totalSubtasks ?? 0 }};

// Helper function to get current Dubai time
function getCurrentDubaiTime() {
    const now = new Date();
    const utcTime = now.getTime() + (now.getTimezoneOffset() * 60000);
    const dubaiTime = new Date(utcTime + (4 * 3600000));
    const year = dubaiTime.getFullYear();
    const month = String(dubaiTime.getMonth() + 1).padStart(2, '0');
    const day = String(dubaiTime.getDate()).padStart(2, '0');
    const hours = String(dubaiTime.getHours()).padStart(2, '0');
    const minutes = String(dubaiTime.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Helper function to show notifications
function showNotification(type, message) {
    const existingNotification = document.querySelector('.custom-alert-overlay');
    if (existingNotification) existingNotification.remove();
    
    const overlay = document.createElement('div');
    overlay.className = 'custom-alert-overlay';
    overlay.style.cssText = `
        position: fixed; top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(0,0,0,0.5); display: flex;
        align-items: center; justify-content: center; z-index: 10000;
        animation: fadeIn 0.3s ease-out;
    `;
    
    const alertBox = document.createElement('div');
    alertBox.className = `custom-alert-box custom-alert-${type}`;
    alertBox.style.cssText = `
        background: white; border-radius: 8px; padding: 0;
        min-width: 320px; max-width: 450px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        animation: slideInDown 0.3s ease-out; overflow: hidden;
    `;
    
    let icon = '', headerColor = '';
    switch(type) {
        case 'success': icon = '✓'; headerColor = '#28a745'; break;
        case 'error': icon = '✗'; headerColor = '#dc3545'; break;
        case 'warning': icon = '⚠'; headerColor = '#ffc107'; break;
        case 'info': icon = 'ℹ'; headerColor = '#17a2b8'; break;
        default: icon = 'ℹ'; headerColor = '#007bff';
    }
    
    alertBox.innerHTML = `
        <div style="background: ${headerColor}; padding: 15px 20px; color: white;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 24px; font-weight: bold;">${icon}</span>
                <span style="font-size: 18px; font-weight: 500;">${type.charAt(0).toUpperCase() + type.slice(1)}</span>
            </div>
        </div>
        <div style="padding: 20px;">
            <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5; color: #333;">${message}</p>
            <div style="display: flex; justify-content: flex-end;">
                <button class="custom-alert-ok-btn" style="background: ${headerColor}; color: white; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-size: 14px;">OK</button>
            </div>
        </div>
    `;
    
    overlay.appendChild(alertBox);
    document.body.appendChild(overlay);
    
    const okBtn = alertBox.querySelector('.custom-alert-ok-btn');
    okBtn.addEventListener('click', () => {
        overlay.style.animation = 'fadeOut 0.2s ease-out';
        alertBox.style.animation = 'slideOutUp 0.2s ease-out';
        setTimeout(() => overlay.remove(), 200);
    });
    
    let autoCloseTime = (type === 'error' || type === 'warning') ? 5000 : 3000;
    setTimeout(() => {
        if (document.body.contains(overlay)) {
            overlay.style.animation = 'fadeOut 0.2s ease-out';
            alertBox.style.animation = 'slideOutUp 0.2s ease-out';
            setTimeout(() => { if (document.body.contains(overlay)) overlay.remove(); }, 200);
        }
    }, autoCloseTime);
}

// Helper function to get users by department
function getUsersByDepartment(departmentId) {
    if (!departmentId) return allUsers || [];
    const deptKey = String(departmentId);
    if (window.usersByDepartment) {
        if (window.usersByDepartment[deptKey]) return window.usersByDepartment[deptKey];
        if (window.usersByDepartment[parseInt(deptKey)]) return window.usersByDepartment[parseInt(deptKey)];
    }
    return allUsers || [];
}

// Get available next tasks with department info
function getAvailableNextTasks(currentActivityId, currentTaskIndex) {
    let tasks = [];
    const section = document.querySelector('.task-section[data-activity-id="' + currentActivityId + '"]');
    if (!section) return tasks;
    const rows = Array.from(section.querySelectorAll('.task-row'));

    for (let i = currentTaskIndex + 1; i < rows.length; i++) {
        const row = rows[i];
        const isSkippable = row.dataset.isSkippable == "1";
        const taskName = row.querySelector('.task-name-input')?.value || 'Task';
        const taskId = row.querySelector('input[name*="[id]"]')?.value;
        const masterTaskId = row.dataset.masterTaskId;
        
        let departmentId = null;
        let departmentName = '';
        
        if (row.dataset.taskDepartment) {
            departmentId = row.dataset.taskDepartment;
        }
        if (!departmentId && masterTaskId && window.masterTasksData && window.masterTasksData[masterTaskId]) {
            departmentId = window.masterTasksData[masterTaskId].department_id;
        }
        if (!departmentId) {
            const assignedSelect = row.querySelector('.assigned-user-select');
            if (assignedSelect) {
                const selectedOption = assignedSelect.options[assignedSelect.selectedIndex];
                if (selectedOption && selectedOption.dataset.department) {
                    departmentId = selectedOption.dataset.department;
                }
            }
        }
        if (departmentId) {
            const deptKey = String(departmentId);
            if (window.departmentsData && window.departmentsData[deptKey]) {
                departmentName = window.departmentsData[deptKey];
            } else if (window.departmentsData && window.departmentsData[parseInt(deptKey)]) {
                departmentName = window.departmentsData[parseInt(deptKey)];
            }
        }

        tasks.push({
            name: taskName,
            activityId: row.dataset.activityId,
            taskIndex: i,
            taskId: taskId,
            masterTaskId: masterTaskId,
            isSkippable: isSkippable,
            departmentId: departmentId,
            departmentName: departmentName,
            row: row
        });

        if (!isSkippable) break;
    }
    return tasks;
}

// Filter users when next task is selected
document.addEventListener('change', function(e) {
    const nextTaskSelect = e.target.closest('#nextTaskSelect');
    if (nextTaskSelect) {
        const selectedOption = nextTaskSelect.options[nextTaskSelect.selectedIndex];
        const taskDepartmentId = selectedOption ? selectedOption.dataset.department : null;
        const userSelect = document.getElementById('nextTaskUser');
        const departmentNote = document.querySelector('#nextTaskDepartmentNote');
        
        if (userSelect) {
            const allOptions = userSelect.querySelectorAll('option');
            
            if (taskDepartmentId) {
                const deptKey = String(taskDepartmentId);
                const departmentUsers = getUsersByDepartment(deptKey);
                let hasUsers = false;
                let visibleUsers = [];
                
                if (departmentUsers && departmentUsers.length > 0) {
                    const departmentUserIds = departmentUsers.map(u => String(u.id));
                    allOptions.forEach(option => {
                        if (option.value === '') return;
                        if (departmentUserIds.includes(option.value)) {
                            option.style.display = '';
                            hasUsers = true;
                            visibleUsers.push(option);
                        } else {
                            option.style.display = 'none';
                        }
                    });
                }
                
                if (!hasUsers) {
                    allOptions.forEach(option => {
                        if (option.value !== '') {
                            option.style.display = '';
                            visibleUsers.push(option);
                        }
                    });
                    if (departmentNote) {
                        departmentNote.innerHTML = '<i class="mdi mdi-alert-circle"></i> No users found in this department. Showing all users.';
                        departmentNote.style.color = '#ff9800';
                    }
                } else {
                    let deptName = '';
                    if (window.departmentsData && window.departmentsData[deptKey]) {
                        deptName = window.departmentsData[deptKey];
                    } else if (window.departmentsData && window.departmentsData[parseInt(deptKey)]) {
                        deptName = window.departmentsData[parseInt(deptKey)];
                    }
                    if (departmentNote) {
                        departmentNote.innerHTML = `<i class="mdi mdi-account-multiple"></i> Showing ${visibleUsers.length} user(s) from department: ${deptName || '#' + deptKey}`;
                        departmentNote.style.color = '#6c757d';
                    }
                    if (visibleUsers.length === 1) {
                        userSelect.value = visibleUsers[0].value;
                    }
                }
            } else {
                allOptions.forEach(option => {
                    if (option.value !== '') option.style.display = '';
                });
                if (departmentNote) {
                    departmentNote.innerHTML = '<i class="mdi mdi-account-multiple"></i> Showing all users (no department specified)';
                    departmentNote.style.color = '#6c757d';
                }
            }
            if (!userSelect.value) userSelect.value = '';
        }
    }
});

// Function to open next task modal
function openNextTaskModal(currentRow, nextTaskRow) {
    const currentActivityId = currentRow.dataset.activityId;
    const currentTaskIndex = parseInt(currentRow.dataset.taskIndex);
    const isSkipScenario = currentRow.dataset.allowWithoutComplete == "1";
    
    const confirmBtnSpan = document.getElementById('confirmBtnText');
    if (confirmBtnSpan) {
        confirmBtnSpan.textContent = isSkipScenario ? 'Skip & Assign' : 'End & Assign';
    }

    const availableTasks = getAvailableNextTasks(currentActivityId, currentTaskIndex);
    const select = document.getElementById('nextTaskSelect');
    if (!select) return;

    select.innerHTML = '<option value="">-- Select Next Task --</option>';
    availableTasks.forEach(task => {
        let label = task.name;
        if (task.departmentName) label += ` (${task.departmentName})`;
        if (task.isSkippable) label += ' (Skippable)';
        select.innerHTML += `
            <option value="${task.taskIndex}" data-activity="${task.activityId}" 
                    data-master="${task.masterTaskId}" data-is-skippable="${task.isSkippable}"
                    data-department="${task.departmentId || ''}">${label}</option>
        `;
    });

    if (availableTasks.length === 1) {
        select.value = availableTasks[0].taskIndex;
        setTimeout(() => select.dispatchEvent(new Event('change', { bubbles: true })), 100);
    }

    document.getElementById('expectedEndDate').value = '';
    document.getElementById('nextTaskUser').value = '';

    const currentDubaiTime = getCurrentDubaiTime();
    window.pendingTaskCompletion = {
        taskRow: currentRow,
        taskId: currentRow.querySelector('input[name*="[id]"]')?.value,
        currentDubaiTime: currentDubaiTime,
        isSkipScenario: isSkipScenario
    };

    const modalElement = document.getElementById('nextTaskAssignmentModal');
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

// Function to find next task row
function findNextTaskRow(currentActivityId, currentTaskIndex) {
    const section = document.querySelector('.task-section[data-activity-id="' + currentActivityId + '"]');
    if (!section) return null;
    const rows = Array.from(section.querySelectorAll('.task-row'));
    for (let i = currentTaskIndex + 1; i < rows.length; i++) {
        const row = rows[i];
        if (row.dataset.isSkippable == "1") continue;
        return row;
    }
    return null;
}

// Function to complete current task
function completeCurrentTask(taskRow, taskId) {
    var currentDubaiTime = getCurrentDubaiTime();
    var endDateInput = taskRow.querySelector('.end-date');
    if (endDateInput) endDateInput.value = currentDubaiTime;

    var statusBadge = taskRow.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.textContent = 'Completed';
        statusBadge.className = 'badge bg-success status-badge';
    }

    var statusHidden = taskRow.querySelector('.task-status-input');
    if (statusHidden) statusHidden.value = 'Completed';
    
    var endBtn = taskRow.querySelector('.end-task-btn');
    if (endBtn) {
        endBtn.innerHTML = '<i class="mdi mdi-check"></i> Completed';
        endBtn.className = 'btn btn-sm btn-info';
        endBtn.disabled = true;
    }
    
    var startBtn = taskRow.querySelector('.start-task-btn');
    if (startBtn) {
        startBtn.disabled = true;
        startBtn.classList.remove('btn-success');
        startBtn.classList.add('btn-secondary');
    }
    
    showNotification('success', 'Task completed successfully');
}

// Function to add expected end date to task
function addExpectedEndDateToTask(taskRow, expectedEndDate, nextTaskData) {
    var existingExpectedInput = taskRow.querySelector('.expected-end-date-input');
    if (existingExpectedInput) existingExpectedInput.remove();
    
    var expectedDateInput = document.createElement('input');
    expectedDateInput.type = 'hidden';
    expectedDateInput.className = 'expected-end-date-input';
    
    var activityId = nextTaskData.activityId || taskRow.dataset.activityId;
    var taskIndex = nextTaskData.taskIndex !== undefined ? nextTaskData.taskIndex : taskRow.dataset.taskIndex;
    var existingTaskId = taskRow.querySelector('input[name*="[id]"]')?.value;
    
    if (existingTaskId) {
        var parentSection = taskRow.closest('.task-section');
        if (parentSection) {
            var actId = parentSection.getAttribute('data-activity-id');
            var rows = parentSection.querySelectorAll('.task-row');
            var idx = Array.from(rows).indexOf(taskRow);
            if (actId && idx !== -1) {
                expectedDateInput.name = 'tasks[' + actId + '][' + idx + '][expected_end_date]';
            } else {
                expectedDateInput.name = 'tasks[' + activityId + '][' + taskIndex + '][expected_end_date]';
            }
        } else {
            expectedDateInput.name = 'tasks[' + activityId + '][' + taskIndex + '][expected_end_date]';
        }
    } else {
        expectedDateInput.name = 'new_tasks[' + activityId + '_' + taskIndex + '][expected_end_date]';
    }
    
    expectedDateInput.value = expectedEndDate;
    taskRow.appendChild(expectedDateInput);
    
    var table = taskRow.closest('table');
    if (!table) return;
    
    var headers = table.querySelectorAll('thead th');
    var expectedEndDateColumnIndex = -1;
    headers.forEach(function(header, index) {
        if (header.textContent.trim() === 'Expected End Date' || header.textContent.includes('Expected End')) {
            expectedEndDateColumnIndex = index;
        }
    });
    if (expectedEndDateColumnIndex === -1) expectedEndDateColumnIndex = 3;
    
    var cells = taskRow.querySelectorAll('td');
    var expectedEndDateCell = null;
    if (cells.length > expectedEndDateColumnIndex) {
        expectedEndDateCell = cells[expectedEndDateColumnIndex];
    }
    
    var expectedDateSpan = taskRow.querySelector('.expected-end-date');
    if (expectedEndDateCell) {
        var existingSpan = expectedEndDateCell.querySelector('.expected-end-date');
        if (existingSpan) existingSpan.remove();
        expectedDateSpan = document.createElement('div');
        expectedDateSpan.className = 'expected-end-date';
        expectedDateSpan.style.cssText = 'font-size: 0.7rem; color: #ff9800; background-color: #fff3e0; padding: 2px 6px; border-radius: 4px; margin-top: 4px;';
        expectedEndDateCell.appendChild(expectedDateSpan);
    }
    
    if (expectedDateSpan) {
        var displayDate = '';
        try {
            var dateObj = new Date(expectedEndDate);
            displayDate = dateObj.toLocaleString('en-GB', {
                day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            }).replace(',', '');
        } catch(e) {
            displayDate = expectedEndDate;
        }
        expectedDateSpan.innerHTML = '<i class="mdi mdi-calendar-clock"></i> Expected: ' + displayDate;
        expectedDateSpan.style.display = 'block';
    }
}

// Function to assign next task
function assignNextTask(userId, expectedEndDate, nextTaskData) {
    var nextTaskRow = null;
    if (nextTaskData.activityId && nextTaskData.taskIndex !== undefined) {
        var section = document.querySelector('.task-section[data-activity-id="' + nextTaskData.activityId + '"]');
        if (section) {
            var rows = section.querySelectorAll('.task-row');
            if (rows[nextTaskData.taskIndex]) {
                nextTaskRow = rows[nextTaskData.taskIndex];
            }
        }
    }
    
    if (!nextTaskRow) {
        showNotification('error', 'Could not find the next task row');
        return false;
    }
    
    var userName = '';
    var userSelect = document.getElementById('nextTaskUser');
    if (userSelect) {
        var selectedOption = userSelect.options[userSelect.selectedIndex];
        userName = selectedOption ? selectedOption.text : '';
    }
    
    var assignedCell = nextTaskRow.querySelector('td:nth-child(3)');
    if (assignedCell) {
        var assignedSelect = assignedCell.querySelector('.assigned-user-select');
        var assignedHidden = assignedCell.querySelector('input[type="hidden"][name*="[assigned_to]"]');
        var assignedReadonly = assignedCell.querySelector('input[readonly]');
        
        if (assignedSelect && !assignedSelect.disabled) {
            assignedSelect.value = userId;
            var changeEvent = new Event('change', { bubbles: true });
            assignedSelect.dispatchEvent(changeEvent);
        } else if (assignedReadonly) {
            var parentDiv = assignedReadonly.parentNode;
            var newSelect = document.createElement('select');
            newSelect.className = 'form-control assigned-user-select';
            newSelect.setAttribute('name', assignedSelect ? assignedSelect.getAttribute('name') : '');
            newSelect.innerHTML = '<option value="">-- Select User --</option>';
            if (typeof allUsers !== 'undefined') {
                allUsers.forEach(function(user) {
                    var option = document.createElement('option');
                    option.value = user.id;
                    option.text = user.name;
                    if (user.id == userId) option.selected = true;
                    newSelect.appendChild(option);
                });
            }
            parentDiv.innerHTML = '';
            parentDiv.appendChild(newSelect);
            var hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = assignedSelect ? assignedSelect.getAttribute('name') : 
                'tasks[' + nextTaskData.activityId + '][' + nextTaskData.taskIndex + '][assigned_to]';
            hiddenInput.value = userId;
            parentDiv.appendChild(hiddenInput);
        } else if (assignedHidden) {
            assignedHidden.value = userId;
            var displaySpan = assignedCell.querySelector('.assigned-user-name');
            if (!displaySpan) {
                displaySpan = document.createElement('span');
                displaySpan.className = 'assigned-user-name badge bg-info';
                assignedCell.appendChild(displaySpan);
            }
            displaySpan.textContent = userName;
        } else {
            var activityId = nextTaskData.activityId;
            var taskIndex = nextTaskData.taskIndex;
            var existingTaskId = nextTaskRow.querySelector('input[name*="[id]"]')?.value;
            assignedCell.innerHTML = '';
            var newSelect = document.createElement('select');
            newSelect.className = 'form-control assigned-user-select';
            if (existingTaskId) {
                newSelect.name = 'tasks[' + activityId + '][' + taskIndex + '][assigned_to]';
            } else {
                newSelect.name = 'new_tasks[' + activityId + '_' + taskIndex + '][assigned_to]';
            }
            newSelect.innerHTML = '<option value="">-- Select User --</option>';
            if (typeof allUsers !== 'undefined') {
                allUsers.forEach(function(user) {
                    var option = document.createElement('option');
                    option.value = user.id;
                    option.text = user.name;
                    if (user.id == userId) option.selected = true;
                    newSelect.appendChild(option);
                });
            }
            assignedCell.appendChild(newSelect);
        }
    }
    
    addExpectedEndDateToTask(nextTaskRow, expectedEndDate, nextTaskData);
    
    var startBtn = nextTaskRow.querySelector('.start-task-btn');
    if (startBtn) {
        startBtn.disabled = false;
        startBtn.classList.remove('btn-secondary');
        startBtn.classList.add('btn-success');
        startBtn.title = 'Start Task';
    }
    
    showNotification('success', 'Task assigned to ' + userName);
    return true;
}

// END TASK BUTTON HANDLER
document.addEventListener('click', function(e) {
    const endBtn = e.target.closest('.end-task-btn');
    if (endBtn) {
        e.preventDefault();
        const taskRow = endBtn.closest('.task-row');
        const taskId = taskRow.querySelector('input[name*="[id]"]')?.value;
        const taskName = taskRow.querySelector('.task-name-input')?.value || 'this task';
        
        const currentUserId = window.currentUserId || null;
        const assignedUserSelect = taskRow.querySelector('.assigned-user-select');
        const assignedUserHidden = taskRow.querySelector('input[name*="[assigned_to]"]');
        const currentAssignedUserId = assignedUserSelect ? assignedUserSelect.value : (assignedUserHidden ? assignedUserHidden.value : null);
        
        if (currentUserId && currentAssignedUserId && parseInt(currentUserId) !== parseInt(currentAssignedUserId)) {
            showNotification('error', 'You are not authorized to end this task. Only the assigned user can end it.');
            return;
        }

        const isSkipUsed = taskRow.dataset.skipUsed === "1" || taskRow.querySelector('.skip-used-input')?.value == "1";
        if (isSkipUsed) {
            if (confirm('Are you sure you want to complete "' + taskName + '"?')) {
                completeCurrentTask(taskRow, taskId);
                showNotification('success', 'Task completed successfully');
            }
            return;
        }

        const allowWithoutComplete = taskRow.dataset.allowWithoutComplete == "1";
        const currentActivityId = taskRow.dataset.activityId;
        const currentTaskIndex = parseInt(taskRow.dataset.taskIndex);
        
        const formsBtn = taskRow.querySelector('.show-forms-btn');
        const formsCompleted = formsBtn ? formsBtn.classList.contains('btn-success') : true;
        const hasRequiredForms = formsBtn && formsBtn.dataset.requiredForms && 
                                 JSON.parse(formsBtn.dataset.requiredForms).length > 0;

        if (!allowWithoutComplete && hasRequiredForms && !formsCompleted) {
            showNotification('warning', 'Please complete all required forms before ending this task.');
            return;
        }
        
        const nextTaskRow = findNextTaskRow(currentActivityId, currentTaskIndex);
        
        if (allowWithoutComplete) {
            if (nextTaskRow) {
                const nextAssignedSelect = nextTaskRow.querySelector('.assigned-user-select');
                const nextAssignedHidden = nextTaskRow.querySelector('input[name*="[assigned_to]"]');
                const isNextAlreadyAssigned = nextAssignedSelect ? nextAssignedSelect.value : (nextAssignedHidden ? nextAssignedHidden.value : false);
                
                if (isNextAlreadyAssigned) {
                    if (confirm('Are you sure you want to skip this task?')) {
                        let skipInput = taskRow.querySelector('.skip-used-input');
                        if (!skipInput) {
                            skipInput = document.createElement('input');
                            skipInput.type = 'hidden';
                            skipInput.className = 'skip-used-input';
                            skipInput.name = 'tasks[' + currentActivityId + '][' + currentTaskIndex + '][skip_used]';
                            taskRow.appendChild(skipInput);
                        }
                        skipInput.value = 1;
                        taskRow.dataset.skipUsed = "1";
                        completeCurrentTask(taskRow, taskId);
                    }
                    return;
                }
                
                window.pendingTaskCompletion = {
                    taskRow: taskRow,
                    taskId: taskId,
                    isSkipScenario: true,
                    currentDubaiTime: getCurrentDubaiTime(),
                    currentAssignedUserId: currentAssignedUserId,
                    modalOpen: true
                };
                openNextTaskModal(taskRow, nextTaskRow);
            } else {
                if (confirm('Are you sure you want to skip this task?')) {
                    let skipInput = taskRow.querySelector('.skip-used-input');
                    if (!skipInput) {
                        skipInput = document.createElement('input');
                        skipInput.type = 'hidden';
                        skipInput.className = 'skip-used-input';
                        skipInput.name = 'tasks[' + currentActivityId + '][' + currentTaskIndex + '][skip_used]';
                        taskRow.appendChild(skipInput);
                    }
                    skipInput.value = 1;
                    taskRow.dataset.skipUsed = "1";
                    completeCurrentTask(taskRow, taskId);
                }
            }
            return;
        }
        
        if (nextTaskRow) {
            const nextAssignedSelect = nextTaskRow.querySelector('.assigned-user-select');
            const nextAssignedHidden = nextTaskRow.querySelector('input[name*="[assigned_to]"]');
            const isNextAlreadyAssigned = nextAssignedSelect ? nextAssignedSelect.value : (nextAssignedHidden ? nextAssignedHidden.value : false);
            
            if (isNextAlreadyAssigned) {
                if (confirm('Are you sure you want to end this task? The next task is already assigned.')) {
                    completeCurrentTask(taskRow, taskId);
                }
                return;
            }
            
            window.pendingTaskCompletion = {
                taskRow: taskRow,
                taskId: taskId,
                isSkipScenario: false,
                currentDubaiTime: getCurrentDubaiTime(),
                currentAssignedUserId: currentAssignedUserId,
                modalOpen: true
            };
            openNextTaskModal(taskRow, nextTaskRow);
        } else {
            if (confirm('Are you sure you want to end this task?')) {
                completeCurrentTask(taskRow, taskId);
            }
        }
    }
});

// Confirm Next Task Button Handler
var confirmNextTaskBtn = document.getElementById('confirmNextTaskBtn');
if (confirmNextTaskBtn) {
    var newBtn = confirmNextTaskBtn.cloneNode(true);
    confirmNextTaskBtn.parentNode.replaceChild(newBtn, confirmNextTaskBtn);
    
    newBtn.addEventListener('click', function() {
        var userId = document.getElementById('nextTaskUser')?.value;
        var expectedEndDate = document.getElementById('expectedEndDate')?.value;
        
        if (!userId) {
            showNotification('warning', 'Please select a user for the next task');
            return;
        }
        if (!expectedEndDate) {
            showNotification('warning', 'Please set expected completion date and time');
            return;
        }
        
        const selectedTask = document.getElementById('nextTaskSelect');
        if (!selectedTask.value) {
            showNotification('warning', 'Please select next task');
            return;
        }
        
        const selectedOption = selectedTask.options[selectedTask.selectedIndex];
        var nextTaskData = {
            masterTaskId: selectedOption.dataset.master,
            activityId: selectedOption.dataset.activity,
            taskIndex: selectedTask.value,
            isSkippable: selectedOption.dataset.isSkippable === 'true',
            departmentId: selectedOption.dataset.department || null
        };
        
        var assigned = assignNextTask(userId, expectedEndDate, nextTaskData);
        
        if (assigned && window.pendingTaskCompletion) {
            const taskRow = window.pendingTaskCompletion.taskRow;
            const taskId = window.pendingTaskCompletion.taskId;
            const isSkipScenario = window.pendingTaskCompletion.isSkipScenario;
            const currentDubaiTime = window.pendingTaskCompletion.currentDubaiTime;
            
            if (!isSkipScenario) {
                var endDateInput = taskRow.querySelector('.end-date');
                if (endDateInput) endDateInput.value = currentDubaiTime;
            }
            
            var statusHidden = taskRow.querySelector('.task-status-input');
            var statusBadge = taskRow.querySelector('.status-badge');
            
            if (isSkipScenario) {
                if (statusHidden) statusHidden.value = 'In Progress';
                if (statusBadge) {
                    statusBadge.textContent = 'Skipped';
                    statusBadge.className = 'badge bg-primary status-badge';
                }
                let existingSkipInput = taskRow.querySelector('.skip-used-input');
                if (!existingSkipInput) {
                    let skipInput = document.createElement('input');
                    skipInput.type = 'hidden';
                    skipInput.className = 'skip-used-input';
                    const existingTaskId = taskRow.querySelector('input[name*="[id]"]')?.value;
                    const activityId = taskRow.dataset.activityId;
                    const taskIndex = taskRow.dataset.taskIndex;
                    if (existingTaskId) {
                        skipInput.name = 'tasks[' + activityId + '][' + taskIndex + '][skip_used]';
                    } else {
                        skipInput.name = 'new_tasks[' + activityId + '_' + taskIndex + '][skip_used]';
                    }
                    skipInput.value = '1';
                    taskRow.appendChild(skipInput);
                    taskRow.dataset.skipUsed = "1";
                }
            } else {
                if (statusHidden) statusHidden.value = 'Completed';
                if (statusBadge) {
                    statusBadge.textContent = 'Completed';
                    statusBadge.className = 'badge bg-success status-badge';
                }
            }
            
            var endBtn = taskRow.querySelector('.end-task-btn');
            if (endBtn) {
                if (isSkipScenario) {
                    endBtn.innerHTML = '<i class="mdi mdi-skip-next"></i> Skipped';
                    endBtn.className = 'btn btn-sm btn-primary';
                } else {
                    endBtn.innerHTML = '<i class="mdi mdi-check"></i> Completed';
                    endBtn.className = 'btn btn-sm btn-info';
                }
                endBtn.disabled = true;
            }
            
            var startBtn = taskRow.querySelector('.start-task-btn');
            if (startBtn) {
                startBtn.disabled = true;
                startBtn.classList.remove('btn-success');
                startBtn.classList.add('btn-secondary');
            }
            
            var modalElement = document.getElementById('nextTaskAssignmentModal');
            if (modalElement) {
                var modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) modal.hide();
            }
            
            const actionType = isSkipScenario ? 'skipped' : 'completed';
            showNotification('success', 'Task ' + actionType + ' and next task assigned');
            window.pendingTaskCompletion = null;
        }
    });
}

// Task Start Button
document.addEventListener('click', function(e) {
    const startBtn = e.target.closest('.start-task-btn');
    if (startBtn) {
        e.preventDefault();
        const taskRow = startBtn.closest('.task-row');
        if (confirm('Are you sure you want to start this task?')) {
            const currentDubaiTime = getCurrentDubaiTime();
            const startDateInput = taskRow.querySelector('.start-date');
            if (startDateInput) {
                startDateInput.value = currentDubaiTime;
                startDateInput.disabled = false;
            }
            const endDateInput = taskRow.querySelector('.end-date');
            if (endDateInput) endDateInput.disabled = false;
            const statusBadge = taskRow.querySelector('.status-badge');
            if (statusBadge) {
                statusBadge.textContent = 'In Progress';
                statusBadge.className = 'badge bg-warning status-badge';
            }
            const statusHidden = taskRow.querySelector('.task-status-input');
            if (statusHidden) statusHidden.value = 'In Progress';
            startBtn.innerHTML = '<i class="mdi mdi-stop"></i> End';
            startBtn.className = 'btn btn-sm btn-danger end-task-btn';
            showNotification('success', 'Task started successfully');
        }
    }
});

// Handle modal close without action
function handleModalHidden(event) {
    if (window.pendingTaskCompletion && window.pendingTaskCompletion.modalOpen) {
        window.pendingTaskCompletion = null;
    }
}

document.addEventListener('click', function(e) {
    const cancelBtn = e.target.closest('[data-bs-dismiss="modal"]');
    if (cancelBtn && cancelBtn.closest('#nextTaskAssignmentModal')) {
        if (window.pendingTaskCompletion) window.pendingTaskCompletion = null;
    }
});

// Initialize first task expected end date
function initializeFirstTaskExpectedDate() {
    document.querySelectorAll('.task-row').forEach(function(taskRow, index) {
        const isFirstTask = index === 0;
        const assignedSelect = taskRow.querySelector('.assigned-user-select');
        const expectedInput = taskRow.querySelector('.expected-end-date-input');
        if (assignedSelect && expectedInput && isFirstTask) {
            if (assignedSelect.value) {
                expectedInput.disabled = false;
                expectedInput.required = true;
            } else {
                assignedSelect.addEventListener('change', function() {
                    if (this.value) {
                        expectedInput.disabled = false;
                        expectedInput.required = true;
                    } else {
                        expectedInput.disabled = true;
                        expectedInput.required = false;
                        expectedInput.value = '';
                    }
                });
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    initializeFirstTaskExpectedDate();
    
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const firstTaskRow = document.querySelector('.task-row');
            if (firstTaskRow) {
                const assignedSelect = firstTaskRow.querySelector('.assigned-user-select');
                const expectedInput = firstTaskRow.querySelector('.expected-end-date-input');
                if (assignedSelect && assignedSelect.value && expectedInput && !expectedInput.value) {
                    e.preventDefault();
                    showNotification('warning', 'Please set Expected End Date for the first task before submitting');
                    expectedInput.focus();
                    expectedInput.classList.add('is-invalid');
                    return false;
                }
                if (expectedInput) expectedInput.classList.remove('is-invalid');
            }
        });
    }



// ✅ FIXED: Update this function to properly handle existing inputs
// REPLACE your addExpectedEndDateToTask function with this
function addExpectedEndDateToTask(taskRow, expectedEndDate, nextTaskData) {
    // Remove any existing expected date input first to avoid duplicates
    var existingExpectedInput = taskRow.querySelector('.expected-end-date-input');
    if (existingExpectedInput) {
        existingExpectedInput.remove();
    }
    
    // Create new hidden input for expected end date
    var expectedDateInput = document.createElement('input');
    expectedDateInput.type = 'hidden';
    expectedDateInput.className = 'expected-end-date-input';
    
    // Determine the correct name for the input
    var activityId = nextTaskData.activityId || taskRow.dataset.activityId;
    var taskIndex = nextTaskData.taskIndex !== undefined ? nextTaskData.taskIndex : taskRow.dataset.taskIndex;
    var existingTaskId = taskRow.querySelector('input[name*="[id]"]')?.value;
    
    if (existingTaskId) {
        var parentSection = taskRow.closest('.task-section');
        if (parentSection) {
            var actId = parentSection.getAttribute('data-activity-id');
            var rows = parentSection.querySelectorAll('.task-row');
            var idx = Array.from(rows).indexOf(taskRow);
            if (actId && idx !== -1) {
                expectedDateInput.name = 'tasks[' + actId + '][' + idx + '][expected_end_date]';
            } else {
                expectedDateInput.name = 'tasks[' + activityId + '][' + taskIndex + '][expected_end_date]';
            }
        } else {
            expectedDateInput.name = 'tasks[' + activityId + '][' + taskIndex + '][expected_end_date]';
        }
    } else {
        expectedDateInput.name = 'new_tasks[' + activityId + '_' + taskIndex + '][expected_end_date]';
    }
    
    expectedDateInput.value = expectedEndDate;
    taskRow.appendChild(expectedDateInput);
    
    // ✅ Find the Expected End Date column dynamically by looking for the column header
    // Get the table that contains this row
    var table = taskRow.closest('table');
    if (!table) {
        console.log('Table not found for task row');
        return;
    }
    
    // Get all headers from the thead
    var headers = table.querySelectorAll('thead th');
    var expectedEndDateColumnIndex = -1;
    
    // Find the column index for "Expected End Date"
    headers.forEach(function(header, index) {
        if (header.textContent.trim() === 'Expected End Date') {
            expectedEndDateColumnIndex = index;
        }
    });
    
    // If not found by exact match, try partial match
    if (expectedEndDateColumnIndex === -1) {
        headers.forEach(function(header, index) {
            if (header.textContent.includes('Expected End') || header.textContent.includes('Expected Date')) {
                expectedEndDateColumnIndex = index;
            }
        });
    }
    
    // If still not found, use the 4th column as fallback (index 3)
    if (expectedEndDateColumnIndex === -1) {
        expectedEndDateColumnIndex = 3;
        console.log('Expected End Date column not found by header, using index:', expectedEndDateColumnIndex);
    }
    
    // Get all cells in the row
    var cells = taskRow.querySelectorAll('td');
    
    // Get the target cell at the found column index
    var expectedEndDateCell = null;
    if (cells.length > expectedEndDateColumnIndex) {
        expectedEndDateCell = cells[expectedEndDateColumnIndex];
    } else {
        // Fallback: look for any cell that already contains expected-end-date element
        for (var i = 0; i < cells.length; i++) {
            if (cells[i].querySelector('.expected-end-date') || cells[i].innerHTML.includes('expected-end-date')) {
                expectedEndDateCell = cells[i];
                break;
            }
        }
    }
    
    // Create or update the display span
    var expectedDateSpan = taskRow.querySelector('.expected-end-date');
    
    if (expectedEndDateCell) {
        // Remove existing span if it exists
        var existingSpan = expectedEndDateCell.querySelector('.expected-end-date');
        if (existingSpan) {
            existingSpan.remove();
        }
        
        // Create new span
        expectedDateSpan = document.createElement('div');
        expectedDateSpan.className = 'expected-end-date';
        expectedDateSpan.style.cssText = 'font-size: 0.7rem; color: #ff9800; background-color: #fff3e0; padding: 2px 6px; border-radius: 4px; margin-top: 4px;';
        expectedEndDateCell.appendChild(expectedDateSpan);
    } else if (!expectedDateSpan) {
        // Last resort: find the actions cell and add there
        var actionsCell = null;
        for (var i = 0; i < cells.length; i++) {
            if (cells[i].querySelector('.end-task-btn') || cells[i].querySelector('.start-task-btn')) {
                actionsCell = cells[i];
                break;
            }
        }
        
        if (actionsCell) {
            expectedDateSpan = document.createElement('div');
            expectedDateSpan.className = 'expected-end-date';
            expectedDateSpan.style.cssText = 'font-size: 0.7rem; color: #ff9800; background-color: #fff3e0; padding: 2px 6px; border-radius: 4px; margin-top: 4px;';
            actionsCell.parentNode.insertBefore(expectedDateSpan, actionsCell);
        }
    }
    
    if (expectedDateSpan) {
        // Format the date for display
        var displayDate = '';
        try {
            var dateObj = new Date(expectedEndDate);
            displayDate = dateObj.toLocaleString('en-GB', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }).replace(',', '');
        } catch(e) {
            displayDate = expectedEndDate;
        }
        expectedDateSpan.innerHTML = '<i class="mdi mdi-calendar-clock"></i> Expected: ' + displayDate;
        expectedDateSpan.style.display = 'block';
    }
    
    // ✅ Also update the expected end date input field if it exists in the expected end date column
    var expectedEndDateInput = taskRow.querySelector('td:nth-child(' + (expectedEndDateColumnIndex + 1) + ') input[type="datetime-local"]');
    if (expectedEndDateInput && expectedEndDateInput.classList.contains('expected-end-date-input-field')) {
        // Only update if it's specifically the expected end date input, not the start date
        var formattedDate = expectedEndDate.replace(' ', 'T').substring(0, 16);
        expectedEndDateInput.value = formattedDate;
        expectedEndDateInput.disabled = false;
    }
    
    console.log('Expected end date set for task:', {
        taskIndex: taskIndex,
        expectedEndDate: expectedEndDate,
        fieldName: expectedDateInput.name,
        columnIndex: expectedEndDateColumnIndex
    });
}
// Update the confirm button handler
// Update the confirm button handler - FIXED for skip scenario
var confirmNextTaskBtn = document.getElementById('confirmNextTaskBtn');
if (confirmNextTaskBtn) {
    var newBtn = confirmNextTaskBtn.cloneNode(true);
    confirmNextTaskBtn.parentNode.replaceChild(newBtn, confirmNextTaskBtn);
    
    newBtn.addEventListener('click', function() {
        var userId = document.getElementById('nextTaskUser')?.value;
        var expectedEndDate = document.getElementById('expectedEndDate')?.value;
        
        if (!userId) {
            showNotification('warning', 'Please select a user for the next task');
            return;
        }
        
        if (!expectedEndDate) {
            showNotification('warning', 'Please set expected completion date and time');
            return;
        }
        
        const selectedTask = document.getElementById('nextTaskSelect');
        if (!selectedTask.value) {
            showNotification('warning', 'Please select next task');
            return;
        }
        
        const selectedOption = selectedTask.options[selectedTask.selectedIndex];
        
        var nextTaskData = {
            masterTaskId: selectedOption.dataset.master,
            activityId: selectedOption.dataset.activity,
            taskIndex: selectedTask.value,
            isSkippable: selectedOption.dataset.isSkippable === 'true'
        };
        
        var assigned = assignNextTask(userId, expectedEndDate, nextTaskData);
        
        if (assigned && window.pendingTaskCompletion) {
            const taskRow = window.pendingTaskCompletion.taskRow;
            const taskId = window.pendingTaskCompletion.taskId;
            const isSkipScenario = window.pendingTaskCompletion.isSkipScenario;
            const currentDubaiTime = window.pendingTaskCompletion.currentDubaiTime;
            
            // CRITICAL FIX: For skip scenario, DO NOT update end date
            if (!isSkipScenario) {
                // Only set end date for actual completion (not for skip)
                var endDateInput = taskRow.querySelector('.end-date');
                if (endDateInput) {
                    endDateInput.value = currentDubaiTime;
                }
            }
            
            // Update status based on scenario
            var statusHidden = taskRow.querySelector('.task-status-input');
            var statusBadge = taskRow.querySelector('.status-badge');
            
            if (isSkipScenario) {
                // For skipped task - mark as Skipped or Completed based on your preference
                // Task remains in progress or changes to a "Skipped" state
                if (statusHidden) {
                    // Option 1: Keep as In Progress (since it was skipped)
                    statusHidden.value = 'In Progress';
                }
                if (statusBadge) {
                    // Option 2: Show as Skipped (using primary color)
                    statusBadge.textContent = 'Skipped';
                    statusBadge.className = 'badge bg-primary status-badge';
                }
                
                // Add skip_used flag
                let existingSkipInput = taskRow.querySelector('.skip-used-input');
                if (!existingSkipInput) {
                    let skipInput = document.createElement('input');
                    skipInput.type = 'hidden';
                    skipInput.className = 'skip-used-input';
                    
                    const existingTaskId = taskRow.querySelector('input[name*="[id]"]')?.value;
                    const activityId = taskRow.dataset.activityId;
                    const taskIndex = taskRow.dataset.taskIndex;
                    
                    if (existingTaskId) {
                        skipInput.name = `tasks[${activityId}][${taskIndex}][skip_used]`;
                    } else {
                        skipInput.name = `new_tasks[${activityId}_${taskIndex}][skip_used]`;
                    }
                    
                    skipInput.value = '1';
                    taskRow.appendChild(skipInput);
                    taskRow.dataset.skipUsed = "1";
                }
                
                console.log('Task skipped - end date NOT set');
            } else {
                // Normal completion - update to Completed
                if (statusHidden) {
                    statusHidden.value = 'Completed';
                }
                if (statusBadge) {
                    statusBadge.textContent = 'Completed';
                    statusBadge.className = 'badge bg-success status-badge';
                }
                console.log('Task completed - end date set');
            }
            
            // Update button states
            var endBtn = taskRow.querySelector('.end-task-btn');
            if (endBtn) {
                if (isSkipScenario) {
                    endBtn.innerHTML = '<i class="mdi mdi-skip-next"></i> Skipped';
                    endBtn.className = 'btn btn-sm btn-primary';
                } else {
                    endBtn.innerHTML = '<i class="mdi mdi-check"></i> Completed';
                    endBtn.className = 'btn btn-sm btn-info';
                }
                endBtn.disabled = true;
            }
            
            var startBtn = taskRow.querySelector('.start-task-btn');
            if (startBtn) {
                startBtn.disabled = true;
                startBtn.classList.remove('btn-success');
                startBtn.classList.add('btn-secondary');
            }
            
            // Close modal
            var modalElement = document.getElementById('nextTaskAssignmentModal');
            if (modalElement) {
                var modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) modal.hide();
            }
            
            const actionType = isSkipScenario ? 'skipped' : 'completed';
            showNotification('success', `Task ${actionType} and next task assigned`);
            
            // Clear pending data
            window.pendingTaskCompletion = null;
        }
    });
}
document.addEventListener('change', function(e) {
    const userSelect = e.target.closest('.assigned-user-select');

    if (userSelect) {
        const taskRow = userSelect.closest('.task-row');
        const expectedInput = taskRow.querySelector('.expected-end-date-input');

        if (expectedInput) {
            if (userSelect.value) {
                expectedInput.disabled = false;
                expectedInput.required = true;   // ✅ MAKE REQUIRED
                
                // ✅ ADD THIS: Force the expected end date to be set before allowing other actions
                // Add visual indicator that this field is now required
                expectedInput.style.borderColor = '#ff9800';
                expectedInput.placeholder = 'Required: Set expected completion date';
                
                // ✅ If this is first task, show a tooltip or message
                const isFirstTask = Array.from(document.querySelectorAll('.task-row')).indexOf(taskRow) === 0;
                if (isFirstTask) {
                    const helpText = taskRow.querySelector('.text-muted');
                    if (helpText) {
                        helpText.innerHTML = '<i class="mdi mdi-calendar-clock"></i> Please set expected end date';
                        helpText.style.color = '#ff9800';
                    }
                }
            } else {
                expectedInput.disabled = true;
                expectedInput.required = false; // ❌ REMOVE REQUIRED
                expectedInput.value = '';
                expectedInput.style.borderColor = '';
                expectedInput.placeholder = '';
            }
        }
    }
});
document.querySelector('form').addEventListener('submit', function(e) {
    let isValid = true;

    document.querySelectorAll('.task-row').forEach(function(row) {
        const userSelect = row.querySelector('.assigned-user-select');
        const expectedInput = row.querySelector('.expected-end-date-input');

        if (userSelect && expectedInput) {
            if (userSelect.value && !expectedInput.value) {
                isValid = false;

                expectedInput.classList.add('is-invalid');

                showNotification('warning', 'Expected End Date is required for assigned tasks');
            } else {
                expectedInput.classList.remove('is-invalid');
            }
        }
    });

    if (!isValid) {
        e.preventDefault(); // 🚫 STOP SUBMIT
    }
    // Add this function to refresh task display from database after completion
function refreshTaskDisplay(taskId) {
    // Optional: Make an AJAX call to get the latest task data
    fetch(`/tasks/${taskId}/status`)
        .then(response => response.json())
        .then(data => {
            const taskRow = document.querySelector(`tr[data-task-id="${taskId}"]`);
            if (taskRow && data.status) {
                const statusBadge = taskRow.querySelector('.status-badge');
                if (statusBadge) {
                    statusBadge.textContent = data.status;
                    statusBadge.className = `badge status-badge ${
                        data.status === 'Completed' ? 'bg-success' : 
                        data.status === 'In Progress' ? 'bg-warning' : 'bg-secondary'
                    }`;
                }
            }
        })
        .catch(error => console.error('Error refreshing task:', error));
}
});
// Optional: Add functionality to display expected end date in the task table
// Add this column to your table header if needed:
// <th>Expected End</th>
// ==================== TASK FORMS MANAGEMENT WITH DATA PERSISTENCE ====================

// Store unsaved form data globally
let unsavedFormData = {};

// Handle Forms button click
// Handle Forms button click - Updated with alert support
document.addEventListener('click', function(e) {
    const formsBtn = e.target.closest('.show-forms-btn');
    
    if (formsBtn) {
        e.preventDefault();
        
        const taskId = formsBtn.dataset.taskId;
        const masterTaskId = formsBtn.dataset.masterTaskId;
        const taskName = formsBtn.dataset.taskName;
        const activityName = formsBtn.dataset.activityName;
        const requiredForms = JSON.parse(formsBtn.dataset.requiredForms || '[]');
        const missingForms = JSON.parse(formsBtn.dataset.missingForms || '[]');
        const hasAlert = formsBtn.dataset.hasAlert === 'true';
        const alertMessage = formsBtn.dataset.alertMessage || '';
        
        console.log('Opening forms modal for task:', {taskId, masterTaskId, taskName, requiredForms});
        
        if (!taskId || taskId === '') {
            showNotification('warning', 'Please save the task first before filling forms');
            return;
        }
        
        // Set modal title and task info
        const modalTitle = document.querySelector('#formsModal .modal-title');
        if (modalTitle) {
            modalTitle.textContent = `Task Forms: ${taskName}`;
        }
        
        document.getElementById('modal-task-name-form').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-task-id-form').value = taskId;
        document.getElementById('modal-master-task-id-form').value = masterTaskId;
        
        // Show warning if there are missing required forms
        const validationMessage = document.getElementById('form-validation-message');
        if (missingForms.length > 0 && validationMessage) {
            validationMessage.classList.remove('d-none');
            validationMessage.innerHTML = `<i class="mdi mdi-alert-circle"></i> Please fill required forms: ${missingForms.join(', ')}`;
        } else if (validationMessage) {
            validationMessage.classList.add('d-none');
        }
        
        // Show alert message if exists
        if (hasAlert && alertMessage) {
            const alertContainer = document.getElementById('form-alert-container');
            if (alertContainer) {
                alertContainer.classList.remove('d-none');
                alertContainer.innerHTML = `
                    <div class="alert alert-danger mb-3">
                        <i class="mdi mdi-alert-circle"></i>
                        <strong>Alert:</strong> ${alertMessage}
                    </div>
                `;
            } else {
                // Create alert container if it doesn't exist
                const modalBody = document.getElementById('formsModalBody');
                if (modalBody) {
                    const alertDiv = document.createElement('div');
                    alertDiv.id = 'form-alert-container';
                    alertDiv.className = 'mb-3';
                    alertDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="mdi mdi-alert-circle"></i>
                            <strong>Alert:</strong> ${alertMessage}
                        </div>
                    `;
                    modalBody.prepend(alertDiv);
                }
            }
        } else {
            const alertContainer = document.getElementById('form-alert-container');
            if (alertContainer) {
                alertContainer.classList.add('d-none');
            }
        }
        
        // Load form fields with unsaved data if exists
        loadTaskForms(taskId, masterTaskId);
        
        // Open modal
        const modalElement = document.getElementById('formsModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
});

// Handle Alert Button Click
document.addEventListener('click', function(e) {
    const alertBtn = e.target.closest('.task-alert-btn');
    
    if (alertBtn) {
        e.preventDefault();
        
        const taskId = alertBtn.dataset.taskId;
        const taskName = alertBtn.dataset.taskName;
        const alertMessage = alertBtn.dataset.alertMessage;
        
        // Set modal content
        document.getElementById('alertTaskName').textContent = taskName || 'N/A';
        document.getElementById('alertMessageText').textContent = alertMessage || 'Alert message not available';
        
        // Store task ID for the "Open Forms" button
        document.getElementById('openFormsFromAlertBtn').dataset.taskId = taskId;
        
        // Show modal
        const modalElement = document.getElementById('taskAlertModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
});

// Handle "Open Forms" button from Alert Modal
document.addEventListener('click', function(e) {
    const openFormsBtn = e.target.closest('#openFormsFromAlertBtn');
    
    if (openFormsBtn) {
        e.preventDefault();
        
        const taskId = openFormsBtn.dataset.taskId;
        
        // Find the forms button for this task and click it
        const formsBtn = document.querySelector(`.show-forms-btn[data-task-id="${taskId}"]`);
        if (formsBtn) {
            formsBtn.click();
        } else {
            showNotification('warning', 'Forms not available for this task');
        }
    }
});
// Modified Function to load task forms with unsaved data support
function loadTaskForms(taskId, masterTaskId) {
    const formFieldsContainer = document.getElementById('form-fields');
    
    if (!formFieldsContainer) return;
    
    // Show loading state
    formFieldsContainer.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading forms...</p></div>';
    
    // Get task forms from the data passed from PHP
    if (typeof taskFormsMap !== 'undefined' && masterTaskId && taskFormsMap[masterTaskId]) {
        const forms = taskFormsMap[masterTaskId];
        const existingData = (typeof existingTaskFormData !== 'undefined' && existingTaskFormData[taskId]) ? existingTaskFormData[taskId] : {};
        
        // CRITICAL: Check for unsaved data first
        const unsavedData = unsavedFormData[taskId] || {};
        
        let formsHtml = '<div class="row">';
        
        forms.forEach((form, index) => {
            const formId = form.id;
            const fieldName = form.field_name;
            const fieldType = form.field_type || 'text';
            const required = form.required == 1;
            const alertRequired = form.alert_required == 1;
            const alertValue = form.alert_value || '';
            const options = form.options ? JSON.parse(form.options) : [];
            
            // Priority: 1. Unsaved data, 2. Saved data from DB, 3. Empty
            let existingResponse = '';
            if (unsavedData[formId] !== undefined && unsavedData[formId] !== '') {
                existingResponse = unsavedData[formId];
            } else if (existingData[formId] && existingData[formId].response_value) {
                existingResponse = existingData[formId].response_value;
            }
            
            // Check if this field triggers an alert
            let isAlertTriggered = false;
            if (alertRequired && existingResponse && existingResponse == alertValue) {
                isAlertTriggered = true;
            }
            
            formsHtml += `
                <div class="col-md-12 mb-3" data-form-id="${formId}">
                    <label class="form-label fw-bold">
                        ${escapeHtml(fieldName)}
                        ${required ? '<span class="text-danger">*</span>' : ''}
                        ${alertRequired ? ' <span class="badge bg-danger"><i class="mdi mdi-alert-circle"></i> Alert</span>' : ''}
                    </label>
                    ${alertRequired && isAlertTriggered ? `
                       
                    ` : ''}
            `;
            
            switch(fieldType) {
                case 'textarea':
                    formsHtml += `
                        <textarea class="form-control task-form-field ${isAlertTriggered ? 'alert-triggered' : ''}" 
                                  data-form-id="${formId}"
                                  data-required="${required}"
                                  data-alert-required="${alertRequired}"
                                  data-alert-value="${escapeHtml(alertValue)}"
                                  rows="3"
                                  placeholder="Enter ${escapeHtml(fieldName)}">${escapeHtml(existingResponse)}</textarea>
                    `;
                    break;
                case 'select':
                    formsHtml += `
                        <select class="form-control task-form-field ${isAlertTriggered ? 'alert-triggered' : ''}" 
                                data-form-id="${formId}"
                                data-required="${required}"
                                data-alert-required="${alertRequired}"
                                data-alert-value="${escapeHtml(alertValue)}">
                            <option value="">-- Select --</option>
                    `;
                    options.forEach(option => {
                        const selected = existingResponse == option ? 'selected' : '';
                        formsHtml += `<option value="${escapeHtml(option)}" ${selected}>${escapeHtml(option)}</option>`;
                    });
                    formsHtml += `</select>`;
                    break;
                case 'checkbox':
                    const checkboxOptions = options.length ? options : ['Yes'];
                    checkboxOptions.forEach(option => {
                        const isChecked = existingResponse == option ? 'checked' : '';
                        formsHtml += `
                            <div class="form-check">
                                <input class="form-check-input task-form-field ${isAlertTriggered ? 'alert-triggered' : ''}" 
                                       type="checkbox" 
                                       data-form-id="${formId}"
                                       data-required="${required}"
                                       data-alert-required="${alertRequired}"
                                       data-alert-value="${escapeHtml(alertValue)}"
                                       value="${escapeHtml(option)}"
                                       ${isChecked}>
                                <label class="form-check-label">${escapeHtml(option)}</label>
                            </div>
                        `;
                    });
                    break;
                default: // text, number, email, etc.
                    formsHtml += `
                        <input type="${fieldType}" 
                               class="form-control task-form-field ${isAlertTriggered ? 'alert-triggered' : ''}" 
                               data-form-id="${formId}"
                               data-required="${required}"
                               data-alert-required="${alertRequired}"
                               data-alert-value="${escapeHtml(alertValue)}"
                               value="${escapeHtml(existingResponse)}"
                               placeholder="Enter ${escapeHtml(fieldName)}">
                    `;
            }
            
            formsHtml += `</div>`;
        });
        
        formsHtml += '</div>';
        formFieldsContainer.innerHTML = formsHtml;
        
        // Attach real-time data capture
        attachFormDataCapture(taskId);
        
        // Show notification if unsaved data exists
        if (unsavedData && Object.keys(unsavedData).length > 0) {
            showNotification('info', 'Your previously entered data has been restored.', 3000);
        }
        
    } else {
        formFieldsContainer.innerHTML = '<div class="alert alert-info">No forms available for this task.</div>';
    }
}

// Function to capture form data in real-time
function attachFormDataCapture(taskId) {
    const formFields = document.querySelectorAll('#form-fields .task-form-field');
    
    formFields.forEach(field => {
        // Remove existing listeners to avoid duplicates
        field.removeEventListener('input', createDataCaptureHandler(taskId));
        field.removeEventListener('change', createDataCaptureHandler(taskId));
        
        // Add new listeners
        field.addEventListener('input', createDataCaptureHandler(taskId));
        field.addEventListener('change', createDataCaptureHandler(taskId));
    });
}

function createDataCaptureHandler(taskId) {
    return function(e) {
        const field = e.target;
        const formId = field.dataset.formId;
        
        // Initialize storage for this task if not exists
        if (!unsavedFormData[taskId]) {
            unsavedFormData[taskId] = {};
        }
        
        // Save the value based on field type
        if (field.type === 'checkbox') {
            const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${formId}"]`);
            const checkedValues = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
            unsavedFormData[taskId][formId] = checkedValues.join(', ');
        } else {
            unsavedFormData[taskId][formId] = field.value;
        }
        
        // Visual feedback
        showCaptureFeedback(field);
    };
}

function showCaptureFeedback(field) {
    const parent = field.closest('.col-md-12');
    let indicator = parent.querySelector('.capture-indicator');
    
    if (!indicator) {
        indicator = document.createElement('small');
        indicator.className = 'capture-indicator text-muted ms-2';
        indicator.style.fontSize = '0.7rem';
        indicator.style.transition = 'opacity 0.3s';
        parent.querySelector('label').appendChild(indicator);
    }
    
    indicator.innerHTML = ' ✓ Saved';
    indicator.style.color = '#28a745';
    indicator.style.opacity = '1';
    
    setTimeout(() => {
        indicator.style.opacity = '0';
        setTimeout(() => {
            if (indicator.parentNode && indicator.innerHTML === ' ✓ Saved') {
                indicator.innerHTML = '';
            }
        }, 500);
    }, 1000);
}

// CRITICAL: Save unsaved data when modal is closed (not destroyed)
const formsModalElement = document.getElementById('formsModal');
if (formsModalElement) {
    formsModalElement.addEventListener('hide.bs.modal', function(e) {
        const taskId = document.getElementById('modal-task-id-form').value;
        
        // Capture any remaining data before modal closes
        if (taskId) {
            const formFields = document.querySelectorAll('#form-fields .task-form-field');
            if (!unsavedFormData[taskId]) {
                unsavedFormData[taskId] = {};
            }
            
            formFields.forEach(field => {
                const formId = field.dataset.formId;
                if (field.type === 'checkbox') {
                    const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${formId}"]`);
                    const checkedValues = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
                    unsavedFormData[taskId][formId] = checkedValues.join(', ');
                } else {
                    unsavedFormData[taskId][formId] = field.value;
                }
            });
            
            const hasUnsavedData = Object.keys(unsavedFormData[taskId]).some(key => unsavedFormData[taskId][key] !== '');
            if (hasUnsavedData) {
                console.log(`Form data preserved for task ${taskId}`, unsavedFormData[taskId]);
            }
        }
    });
}

// Modified Handle Save Forms button with data persistence
document.addEventListener('click', function(e) {
    const saveFormsBtn = e.target.closest('#saveFormsBtn');
    
    if (saveFormsBtn) {
        e.preventDefault();
        
        const taskId = document.getElementById('modal-task-id-form').value;
        const masterTaskId = document.getElementById('modal-master-task-id-form').value;
        
        if (!taskId) {
            showNotification('error', 'Task ID not found');
            return;
        }
        
        // Validate required fields
        const formFields = document.querySelectorAll('#form-fields .task-form-field');
        let isValid = true;
        let missingFields = [];
        
        formFields.forEach(field => {
            const isRequired = field.dataset.required === 'true';
            let hasValue = false;
            
            if (field.type === 'checkbox') {
                const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${field.dataset.formId}"]`);
                hasValue = Array.from(checkboxes).some(cb => cb.checked);
            } else {
                hasValue = field.value && field.value.trim() !== '';
            }
            
            if (isRequired && !hasValue) {
                isValid = false;
                field.classList.add('is-invalid');
                const label = field.closest('.col-md-12')?.querySelector('.form-label')?.textContent || 'Field';
                missingFields.push(label.replace('*', '').trim());
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        if (!isValid) {
            showNotification('warning', `Please fill required fields: ${missingFields.join(', ')}`);
            return;
        }
          // ================================================
        // 🔴 ADD THE ALERT CHECK HERE - RIGHT AFTER VALIDATION
        // ================================================
        let alertFields = [];
        formFields.forEach(field => {
            const alertRequired = field.dataset.alertRequired === 'true';
            const alertValue = field.dataset.alertValue || '';
            let fieldValue = '';
            
            if (field.type === 'checkbox') {
                const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${field.dataset.formId}"]`);
                const checkedValues = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
                fieldValue = checkedValues.join(', ');
            } else {
                fieldValue = field.value;
            }
            
            if (alertRequired && fieldValue && fieldValue == alertValue) {
                const label = field.closest('.col-md-12')?.querySelector('.form-label')?.textContent || 'Field';
                alertFields.push({
                    field_name: label.replace('*', '').trim(),
                    alert_value: alertValue,
                    response_value: fieldValue
                });
            }
        });

        if (alertFields.length > 0) {
            const alertMessages = alertFields.map(f => `${f.field_name}: ${f.response_value}`);
            const confirmMessage = `⚠️ Alert: The following fields match alert conditions:\n\n${alertMessages.join('\n')}\n\nDo you want to save anyway?`;
            
            if (!confirm(confirmMessage)) {
                return; // User cancelled
            }
        }
        // ================================================
        // END OF ALERT CHECK
        // ==
        // Collect form data
        const formData = {};
        const processedForms = new Set();
        
        formFields.forEach(field => {
            const formId = field.dataset.formId;
            
            if (field.type === 'checkbox') {
                if (!processedForms.has(formId)) {
                    const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${formId}"]`);
                    const checkedValues = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
                    formData[formId] = checkedValues.join(', ');
                    processedForms.add(formId);
                }
            } else {
                formData[formId] = field.value;
            }
        });
        
        // Create hidden fields for form submission
        createFormHiddenFields(taskId, masterTaskId, formData);
        
        // CRITICAL: Clear unsaved data after successful save
        if (unsavedFormData[taskId]) {
            delete unsavedFormData[taskId];
        }
        
        // Update button appearance
        const formsBtn = document.querySelector(`.show-forms-btn[data-task-id="${taskId}"]`);
        if (formsBtn) {
            const hasRequiredForms = formsBtn.dataset.requiredForms && JSON.parse(formsBtn.dataset.requiredForms).length > 0;
            if (hasRequiredForms) {
                formsBtn.classList.remove('btn-warning');
                formsBtn.classList.add('btn-success');
                const warningBadge = formsBtn.querySelector('.badge.bg-danger');
                if (warningBadge) warningBadge.remove();
            }
            // Remove unsaved badge if exists
            const unsavedBadge = formsBtn.querySelector('.unsaved-badge');
            if (unsavedBadge) unsavedBadge.remove();
        }
        
        // Close modal
        const modalElement = document.getElementById('formsModal');
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) modal.hide();
        
        // Re-initialize end button states
        if (typeof initializeEndButtonStates === 'function') {
            initializeEndButtonStates();
        }
        
        showNotification('success', 'Form data saved successfully');
    }
});

// Function to create hidden fields for form data
function createFormHiddenFields(taskId, masterTaskId, formData) {
    // Find the task row
    let taskRow = null;
    const taskIdInput = document.querySelector(`input[name*="[id]"][value="${taskId}"]`);
    if (taskIdInput) {
        taskRow = taskIdInput.closest('.task-row');
    }
    
    if (!taskRow) {
        taskRow = document.querySelector(`.task-row[data-task-id="${taskId}"]`);
    }
    
    if (!taskRow) {
        console.error('Task row not found for form fields');
        return;
    }
    
    // Find or create hidden fields container
    let hiddenFieldsDiv = taskRow.querySelector('.form-hidden-fields');
    if (!hiddenFieldsDiv) {
        hiddenFieldsDiv = document.createElement('div');
        hiddenFieldsDiv.className = 'form-hidden-fields';
        hiddenFieldsDiv.style.display = 'none';
        
        // Find the last cell to append
        const cells = taskRow.querySelectorAll('td');
        if (cells.length > 0) {
            cells[cells.length - 1].appendChild(hiddenFieldsDiv);
        }
    }
    
    // Clear existing form data inputs
    const existingInputs = hiddenFieldsDiv.querySelectorAll('input[name^="task_form_data"], input[name^="existing_task_form_data"], input[name^="new_task_form_data"]');
    existingInputs.forEach(input => input.remove());
    
    // Add hidden fields for each form response
    let counter = 0;
    for (const [formId, responseValue] of Object.entries(formData)) {
        const existingRecord = findExistingFormRecord(taskId, formId);
        
        if (existingRecord) {
            // Update existing
            const responseInput = document.createElement('input');
            responseInput.type = 'hidden';
            responseInput.name = `existing_task_form_data[${existingRecord}][response_value]`;
            responseInput.value = responseValue;
            hiddenFieldsDiv.appendChild(responseInput);
        } else {
            // Create new
            const taskIdInputField = document.createElement('input');
            taskIdInputField.type = 'hidden';
            taskIdInputField.name = `new_task_form_data[${counter}][job_task_id]`;
            taskIdInputField.value = taskId;
            hiddenFieldsDiv.appendChild(taskIdInputField);
            
            const formIdInput = document.createElement('input');
            formIdInput.type = 'hidden';
            formIdInput.name = `new_task_form_data[${counter}][task_form_master_id]`;
            formIdInput.value = formId;
            hiddenFieldsDiv.appendChild(formIdInput);
            
            const responseInput = document.createElement('input');
            responseInput.type = 'hidden';
            responseInput.name = `new_task_form_data[${counter}][response_value]`;
            responseInput.value = responseValue;
            hiddenFieldsDiv.appendChild(responseInput);
            
            counter++;
        }
    }
}

// Helper function to find existing form record
function findExistingFormRecord(taskId, formId) {
    if (typeof existingTaskFormData !== 'undefined' && existingTaskFormData[taskId] && existingTaskFormData[taskId][formId]) {
        return existingTaskFormData[taskId][formId].id;
    }
    return null;
}

// Optional: Add visual indicator on Forms button when unsaved data exists
function updateFormsButtonIndicator(taskId) {
    const formsBtn = document.querySelector(`.show-forms-btn[data-task-id="${taskId}"]`);
    if (formsBtn) {
        const hasUnsaved = unsavedFormData[taskId] && Object.keys(unsavedFormData[taskId]).some(key => unsavedFormData[taskId][key] !== '');
        
        if (hasUnsaved) {
            let unsavedBadge = formsBtn.querySelector('.unsaved-badge');
            if (!unsavedBadge) {
                unsavedBadge = document.createElement('span');
                unsavedBadge.className = 'badge bg-warning ms-1 unsaved-badge';
                unsavedBadge.innerHTML = '<i class="mdi mdi-content-save"></i> Draft';
                formsBtn.appendChild(unsavedBadge);
            }
        } else {
            const unsavedBadge = formsBtn.querySelector('.unsaved-badge');
            if (unsavedBadge) unsavedBadge.remove();
        }
    }
}

// Call this after any data capture
const originalCaptureHandler = createDataCaptureHandler;
window.createDataCaptureHandler = function(taskId) {
    return function(e) {
        const field = e.target;
        const formId = field.dataset.formId;
        
        if (!unsavedFormData[taskId]) {
            unsavedFormData[taskId] = {};
        }
        
        if (field.type === 'checkbox') {
            const checkboxes = document.querySelectorAll(`.task-form-field[data-form-id="${formId}"]`);
            const checkedValues = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
            unsavedFormData[taskId][formId] = checkedValues.join(', ');
        } else {
            unsavedFormData[taskId][formId] = field.value;
        }
        
        showCaptureFeedback(field);
        updateFormsButtonIndicator(taskId);
    };
};
// ==================== TASK REPORTS MANAGEMENT ====================

// Handle Reports button click
document.addEventListener('click', function(e) {
    const reportsBtn = e.target.closest('.show-reports-btn');
    
    if (reportsBtn) {
        e.preventDefault();
        
        const taskId = reportsBtn.dataset.taskId;
        const masterTaskId = reportsBtn.dataset.masterTaskId;
        const taskName = reportsBtn.dataset.taskName;
        const activityName = reportsBtn.dataset.activityName;
        let reports = [];
        
        try {
            reports = JSON.parse(reportsBtn.dataset.reports || '[]');
        } catch(e) {
            console.error('Error parsing reports data:', e);
            reports = [];
        }
        
        console.log('Opening reports modal for task:', {taskId, masterTaskId, taskName, reports});
        
        if (!taskId || taskId === '') {
            showNotification('warning', 'Please save the task first to view reports');
            return;
        }
        
        // Set modal info
        document.getElementById('modal-task-name-report').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-task-id-report').value = taskId;
        document.getElementById('modal-master-task-id-report').value = masterTaskId;
        
        // Build reports list
        const reportsList = document.getElementById('reports-list');
        const reportsContainer = document.getElementById('reports-list-container');
        const reportContentContainer = document.getElementById('report-content-container');
        const generateReportBtn = document.getElementById('generateReportBtn');
        const reportContentDiv = document.getElementById('report-content');
        
        if (!reports || reports.length === 0) {
            reportsList.innerHTML = '<div class="alert alert-info">No reports available for this task.</div>';
            reportContentContainer.style.display = 'none';
            if (generateReportBtn) generateReportBtn.style.display = 'none';
        } else {
            let reportsHtml = '';
            reports.forEach((report, index) => {
                reportsHtml += `
                    <button type="button" 
                            class="list-group-item list-group-item-action report-item" 
                            data-report-id="${report.id}"
                            data-report-name="${escapeHtml(report.name)}">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">${escapeHtml(report.name)}</h6>
                            <small class="text-muted">Report ${index + 1}</small>
                        </div>
                        <small class="text-muted">Click to generate report</small>
                    </button>
                `;
            });
            reportsList.innerHTML = reportsHtml;
            reportContentContainer.style.display = 'none';
            if (generateReportBtn) generateReportBtn.style.display = 'none';
            
            // Add click handlers for report items
            document.querySelectorAll('.report-item').forEach(item => {
                item.addEventListener('click', function() {
                    const reportId = this.dataset.reportId;
                    const reportName = this.dataset.reportName;
                    const taskId = document.getElementById('modal-task-id-report').value;
                    const jobId = '{{ $job->id }}'; // Make sure job ID is available
                    
                    // Show loading state
                    if (reportContentDiv) {
                        reportContentDiv.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Generating report...</p></div>';
                    }
                    reportContentContainer.style.display = 'block';
                    
                    // Fetch report content from server
                   // Fetch report content from server
fetch(`${BASE_URL}/jobs/${jobId}/tasks/${taskId}/reports/${reportId}/generate`, {
    method: 'GET',
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
    }
})
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && reportContentDiv) {
                            // Display the report content
                            reportContentDiv.innerHTML = `
                                <div class="report-header mb-3">
                                    <h5>${escapeHtml(data.report_name || reportName)}</h5>
                                    <hr>
                                </div>
                                <div class="report-body">
                                    ${data.content}
                                </div>
                            `;
                            
                            // Show generate button
                            if (generateReportBtn) {
                                generateReportBtn.style.display = 'block';
                                generateReportBtn.setAttribute('data-report-name', data.report_name || reportName);
                                generateReportBtn.setAttribute('data-report-content', data.content);
                            }
                        } else {
                            reportContentDiv.innerHTML = '<div class="alert alert-danger">Failed to generate report. Please try again.</div>';
                        }
                    })
                    .catch(error => {
                        console.error('Error generating report:', error);
                        if (reportContentDiv) {
                            reportContentDiv.innerHTML = '<div class="alert alert-danger">Error generating report. Please check console for details.</div>';
                        }
                    });
                    
                    // Highlight active report
                    document.querySelectorAll('.report-item').forEach(r => r.classList.remove('active'));
                    this.classList.add('active');
                });
            });
        }
        
        // Open modal
        const modalElement = document.getElementById('reportsModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
});

// Handle Generate PDF button
document.addEventListener('click', function(e) {
    const generateBtn = e.target.closest('#generateReportBtn');
    
    if (generateBtn && generateBtn.style.display !== 'none') {
        e.preventDefault();
        
        const reportName = generateBtn.getAttribute('data-report-name') || 'Report';
        let reportContent = generateBtn.getAttribute('data-report-content') || '';
        const taskName = document.getElementById('modal-task-name-report')?.textContent || 'Task Report';
        
        // Decode HTML entities if needed
        const textarea = document.createElement('textarea');
        textarea.innerHTML = reportContent;
        reportContent = textarea.value;
        
        // Create a new window for printing
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>${escapeHtml(reportName)}</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        margin: 40px;
                        line-height: 1.6;
                    }
                    .report-header {
                        text-align: center;
                        margin-bottom: 30px;
                        border-bottom: 2px solid #333;
                        padding-bottom: 20px;
                    }
                    .report-title {
                        font-size: 24px;
                        font-weight: bold;
                        margin-bottom: 10px;
                    }
                    .task-info {
                        color: #666;
                        font-size: 14px;
                    }
                    .report-content {
                        margin-top: 30px;
                    }
                    @media print {
                        body {
                            margin: 20px;
                        }
                        .no-print {
                            display: none;
                        }
                    }
                </style>
            </head>
            <body>
                <div class="report-header">
                    <div class="report-title">${escapeHtml(reportName)}</div>
                    <div class="task-info">Task: ${escapeHtml(taskName)}</div>
                    <div class="task-info">Generated: ${new Date().toLocaleString()}</div>
                </div>
                <div class="report-content">
                    ${reportContent}
                </div>
                <div class="no-print" style="text-align: center; margin-top: 30px;">
                    <button onclick="window.print()" style="padding: 10px 20px; font-size: 14px;">Print Report</button>
                </div>
                <script>
                    // Auto print after load
                    window.onload = function() {
                        setTimeout(function() {
                            window.print();
                        }, 500);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
});
    
    // ==================== SUBTASK BUTTONS ====================
    
    // Subtask Start/End Functionality
    document.addEventListener('click', function(e) {
        const subtaskStartBtn = e.target.closest('.subtask-start-btn');
        const subtaskEndBtn = e.target.closest('.subtask-end-btn');

        // START SUBTASK
        if (subtaskStartBtn) {
            e.preventDefault();
            const row = subtaskStartBtn.closest('tr');
            const subtaskId = row.dataset.subtaskId;
            
            if (confirm('Are you sure you want to start this sub-task?')) {
                const currentDubaiTime = getCurrentDubaiTime();
                
                // Update start date
                const startDateInput = row.querySelector('.subtask-start-date');
                if (startDateInput) {
                    startDateInput.value = currentDubaiTime;
                    startDateInput.disabled = false;
                }
                
                // Enable end date
                const endDateInput = row.querySelector('.subtask-end-date');
                if (endDateInput) {
                    endDateInput.disabled = false;
                }
                
                // Update status badge
                const statusBadge = row.querySelector('.subtask-status-badge');
                if (statusBadge) {
                    statusBadge.textContent = 'In Progress';
                    statusBadge.className = 'badge bg-warning subtask-status-badge';
                }
                
                // Update hidden status input
                const statusInput = row.querySelector('.subtask-status-input');
                if (statusInput) {
                    statusInput.value = 'In Progress';
                }
                
                // Change button to End button
                const actionsCell = row.querySelector('td:last-child .d-flex');
                if (actionsCell) {
                    actionsCell.innerHTML = `
                        <button type="button" 
                                class="btn btn-sm btn-danger subtask-end-btn" 
                                data-subtask-id="${subtaskId}"
                                title="End Sub Task">
                            <i class="mdi mdi-stop"></i> End
                        </button>
                        <button type="button" class="btn btn-sm btn-danger delete-subtask-btn"
                                data-subtask-id="${subtaskId}"
                                title="Delete">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    `;
                }
                
                showNotification('success', 'Sub-task started successfully');
            }
            return;
        }

        // END SUBTASK
        if (subtaskEndBtn) {
            e.preventDefault();
            const row = subtaskEndBtn.closest('tr');
            const subtaskId = row.dataset.subtaskId;


             const taskId = row.dataset.taskId;
        
        // Get updated counts
        const taskRows = document.querySelectorAll(`tr[data-task-id="${taskId}"]:not(.task-group-header)`);
        const totalSubtasks = taskRows.length;
        const completedSubtasks = Array.from(taskRows).filter(row => 
            row.querySelector('.subtask-status-badge')?.textContent === 'Completed'
        ).length;
        
        updateSubtaskCountBadge(taskId, completedSubtasks, totalSubtasks);
            
            if (confirm('Are you sure you want to end this sub-task?')) {
                const currentDubaiTime = getCurrentDubaiTime();
                
                // Update end date
                const endDateInput = row.querySelector('.subtask-end-date');
                if (endDateInput) {
                    endDateInput.value = currentDubaiTime;
                }
                
                // Update status badge
                const statusBadge = row.querySelector('.subtask-status-badge');
                if (statusBadge) {
                    statusBadge.textContent = 'Completed';
                    statusBadge.className = 'badge bg-success subtask-status-badge';
                }
                
                // Update hidden status input
                const statusInput = row.querySelector('.subtask-status-input');
                if (statusInput) {
                    statusInput.value = 'Completed';
                }
                
                // Disable date inputs
                const startDateInput = row.querySelector('.subtask-start-date');
                const endDateInputField = row.querySelector('.subtask-end-date');
                if (startDateInput) startDateInput.disabled = true;
                if (endDateInputField) endDateInputField.disabled = true;
                
                // Change button to Completed button
                const actionsCell = row.querySelector('td:last-child .d-flex');
                if (actionsCell) {
                    actionsCell.innerHTML = `
                        <button type="button" 
                                class="btn btn-sm btn-info" 
                                disabled
                                title="Completed">
                            <i class="mdi mdi-check"></i> Completed
                        </button>
                        <button type="button" class="btn btn-sm btn-danger delete-subtask-btn"
                                data-subtask-id="${subtaskId}"
                                title="Delete">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    `;
                }
                
                showNotification('success', 'Sub-task completed successfully');
            }
            return;
        }
    });
    $(document).on('click', '.subtask-end-btn', function () {
    let row = $(this).closest('tr');

    let now = new Date();
    let formatted = now.toISOString().slice(0,16); // YYYY-MM-DDTHH:mm

    // visible field
    row.find('.subtask-end-date').val(formatted);

    // hidden field (IMPORTANT)
    row.find('.hidden-end-date').val(formatted);

    // update status
    row.find('.subtask-status-input').val('Completed');
});


// Remove or comment out the event listener that changes the button on user select
// Instead, we'll just update the hidden status if needed

// For new subtasks (temporary ones), we'll still show Needs Assignment until saved
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('subtask-assigned-select')) {
        const row = e.target.closest('tr');
        const isNewRow = row.classList.contains('new-subtask-row');
        
        if (isNewRow) {
            // For new unsaved subtasks, show Needs Assignment until saved
            const actionsCell = row.querySelector('td:last-child .d-flex');
            if (e.target.value && actionsCell) {
                // Keep it as Needs Assignment until the form is saved
                // The button won't change to Start until after page reload
                actionsCell.innerHTML = `
                    <button type="button" 
                            class="btn btn-sm btn-warning" 
                            disabled
                            title="Save the form first to activate start button">
                        <i class="mdi mdi-account-alert"></i> Needs Assignment
                    </button>
                    <button type="button" class="btn btn-sm btn-danger remove-subtask-btn"
                            title="Remove">
                        <i class="mdi mdi-delete"></i>
                    </button>
                `;
                showNotification('info', 'Sub-task will be activated after saving');
            }
        }
    }
});
    // ==================== SUBTASK MANAGEMENT ====================
    

// Handle Add Sub Task button click from Tasks tab
document.addEventListener('click', function(e) {
    const addSubtaskBtn = e.target.closest('.add-subtask-from-task-btn');
    
    if (addSubtaskBtn) {
        e.preventDefault();
        
        const taskId = addSubtaskBtn.dataset.taskId;
        const taskName = addSubtaskBtn.dataset.taskName;
        const activityName = addSubtaskBtn.dataset.activityName;
        const masterTaskId = addSubtaskBtn.dataset.masterTaskId; // This will now have value
        
        console.log('Add subtask clicked for:', {taskId, taskName, activityName, masterTaskId});
        
        // Store pre-selected task info
        const preselectedTaskId = document.getElementById('preselected-task-id');
        const preselectedTaskName = document.getElementById('preselected-task-name');
        const preselectedActivityName = document.getElementById('preselected-activity-name');
        const preselectedMasterTaskId = document.getElementById('preselected-master-task-id');
        
        if (preselectedTaskId) preselectedTaskId.value = taskId;
        if (preselectedTaskName) preselectedTaskName.value = taskName;
        if (preselectedActivityName) preselectedActivityName.value = activityName;
        if (preselectedMasterTaskId) preselectedMasterTaskId.value = masterTaskId;
        
        // Switch to Sub Tasks tab
        const subtasksTab = document.querySelector('a[href="#subtasks"]');
        if (subtasksTab) {
            const tab = new bootstrap.Tab(subtasksTab);
            tab.show();
            
            setTimeout(() => {
                addSubtaskWithPreselectedTask(taskId, taskName, activityName, masterTaskId);
            }, 300);
        }
    }
});
    
function addSubtaskWithPreselectedTask(taskId, taskName, activityName, masterTaskId = null) {
    console.log('Adding subtask with:', {
        taskId: taskId,  // This should be job_activity_tasks.id
        taskName: taskName, 
        activityName: activityName, 
        masterTaskId: masterTaskId  // This is job_master_activity_task_id
    });
    
    newSubtaskCounter++;
    
    const tbody = document.getElementById('subtasks-table-body');
    if (!tbody) {
        console.error('Subtask table body not found');
        return;
    }
    
    // Check if task group header exists, if not create it
    let taskGroupHeader = findTaskGroupHeader(taskId, taskName, activityName);
    
    if (!taskGroupHeader) {
        // Create new task group
        taskGroupHeader = createTaskGroupHeader(taskId, taskName, activityName);
        tbody.appendChild(taskGroupHeader);
    }
    
    // Get the last row of this task group to insert after
    const taskRows = getTaskGroupRows(taskId);
    const lastRow = taskRows.length > 0 ? taskRows[taskRows.length - 1] : taskGroupHeader;
    
    // Get users for dropdown
    const userOptions = `@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach`;
    
    // Build subtask dropdown options from masterSubtasksMap using masterTaskId
    let subtaskOptions = '<option value="">-- Select Sub Task --</option>';
    let hasSubtasks = false;
    
    if (masterTaskId && masterSubtasksMap && masterSubtasksMap[masterTaskId]) {
        const subtasks = masterSubtasksMap[masterTaskId];
        
        // Check if subtasks is a collection or array
        let subtaskArray = [];
        if (subtasks && typeof subtasks === 'object') {
            if (subtasks.forEach) {
                subtasks.forEach(subtask => {
                    subtaskArray.push(subtask);
                });
            } else if (Array.isArray(subtasks)) {
                subtaskArray = subtasks;
            } else if (typeof subtasks === 'object') {
                subtaskArray = Object.values(subtasks);
            }
        }
        
        if (subtaskArray.length > 0) {
            hasSubtasks = true;
            subtaskArray.forEach(subtask => {
                const subtaskName = subtask.subtask_name || subtask.name || 'N/A';
                subtaskOptions += `<option value="${subtask.id}">${subtaskName}</option>`;
            });
        } else {
            subtaskOptions += '<option value="" disabled>No subtasks available for this task</option>';
        }
    } else {
        subtaskOptions += '<option value="" disabled>No subtasks available</option>';
        console.log('masterTaskId not found or invalid:', masterTaskId);
    }
    
    // If no subtasks, show a message
    if (!hasSubtasks && masterTaskId) {
        subtaskOptions = '<option value="" disabled>No subtasks available for this task</option>';
    }
    
    // Calculate new row number
    const rowNumber = tbody.querySelectorAll('tr:not(.task-group-header):not(.spacer-row)').length + 1;
    
    const newRow = document.createElement('tr');
    newRow.classList.add('new-subtask-row');
    newRow.setAttribute('data-task-id', taskId);
    newRow.setAttribute('data-preselected', 'true');
    
    newRow.innerHTML = `
        <td>${rowNumber}</td>
        <td>
            <select 
                name="new_subtasks[${newSubtaskCounter}][job_master_subtask_id]" 
                class="form-control subtask-select"
                ${!hasSubtasks ? 'disabled' : 'required'}>
                ${subtaskOptions}
            </select>
            ${!hasSubtasks ? '<small class="text-danger d-block mt-1">No subtasks available for this task</small>' : ''}
            <input type="hidden" name="new_subtasks[${newSubtaskCounter}][task_id]" value="${taskId}">
            <input type="hidden" name="new_subtasks[${newSubtaskCounter}][description]" class="subtask-description-hidden">
        </td>
        <td>
            <select name="new_subtasks[${newSubtaskCounter}][assigned_to]" class="form-control subtask-assigned-select">
                <option value="">-- Select User --</option>
                ${userOptions}
            </select>
        </td>
        <td>
            <select name="new_subtasks[${newSubtaskCounter}][status]" class="form-control" readonly>
                <option value="Pending">Pending</option>
            </select>
        </td>
        <td>
            <input type="datetime-local" 
                   name="new_subtasks[${newSubtaskCounter}][start_date]" 
                   class="form-control subtask-start-date" readonly>
        </td>
        <td>
            <input type="datetime-local" 
                   name="new_subtasks[${newSubtaskCounter}][end_date]" 
                   class="form-control subtask-end-date" readonly>
        </td>
        <td>
            <textarea name="new_subtasks[${newSubtaskCounter}][remarks]" 
                      class="form-control" 
                      rows="1"
                      placeholder="Enter remarks"></textarea>
        </td>
        <td>
            <div class="d-flex gap-1">
                <button type="button" 
                        class="btn btn-sm btn-warning" 
                        disabled
                        title="Save the form to activate">
                    <i class="mdi mdi-account-alert"></i> Needs Assignment
                </button>
                <button type="button" class="btn btn-sm btn-danger remove-subtask-btn"
                        title="Remove">
                    <i class="mdi mdi-delete"></i>
                </button>
            </div>
        </td>
    `;
    
    // Add change event to update hidden description field (only if subtasks exist)
    if (hasSubtasks && masterTaskId && masterSubtasksMap[masterTaskId]) {
        const subtaskSelect = newRow.querySelector('.subtask-select');
        const descriptionHidden = newRow.querySelector('.subtask-description-hidden');
        const subtasks = masterSubtasksMap[masterTaskId];
        
        subtaskSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption && selectedOption.value) {
                let selectedSubtask = null;
                
                // Find the selected subtask
                if (subtasks.forEach) {
                    subtasks.forEach(st => {
                        if (st.id == selectedOption.value) {
                            selectedSubtask = st;
                        }
                    });
                } else if (Array.isArray(subtasks)) {
                    selectedSubtask = subtasks.find(st => st.id == selectedOption.value);
                } else if (typeof subtasks === 'object') {
                    selectedSubtask = Object.values(subtasks).find(st => st.id == selectedOption.value);
                }
                
                if (selectedSubtask) {
                    const subtaskName = selectedSubtask.subtask_name || selectedSubtask.name || '';
                    descriptionHidden.value = subtaskName;
                }
            } else {
                descriptionHidden.value = '';
            }
        });
    }
    
    // Insert after the last row of this task group
    if (lastRow.nextSibling) {
        tbody.insertBefore(newRow, lastRow.nextSibling);
    } else {
        tbody.appendChild(newRow);
    }
    
    // Add change event to assigned_to select to update button state
    const assignedSelect = newRow.querySelector('.subtask-assigned-select');
    assignedSelect.addEventListener('change', function() {
        const actionsCell = newRow.querySelector('td:last-child .d-flex');
        if (this.value) {
            actionsCell.innerHTML = `
                <button type="button" 
                        class="btn btn-sm btn-success subtask-start-btn" 
                        title="Start Sub Task">
                    <i class="mdi mdi-play"></i> Start
                </button>
                <button type="button" class="btn btn-sm btn-danger remove-subtask-btn"
                        title="Remove">
                    <i class="mdi mdi-delete"></i>
                </button>
            `;
        }
    });
    
    // Update task group header subtask count
    updateTaskGroupSubtaskCount(taskId);
    
    // Scroll to the new row
    newRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    
    // Renumber all rows
    renumberSubtaskRows();
    
    showNotification('success', `Adding sub-task for: ${taskName}`);
}
    
    // Helper function to create task group header
    function createTaskGroupHeader(taskId, taskName, activityName) {
        const headerRow = document.createElement('tr');
        headerRow.classList.add('task-group-header');
        headerRow.setAttribute('data-task-id', taskId);
        headerRow.innerHTML = `
            <td colspan="8" class="p-2">
                <strong>
                    <i class="mdi mdi-folder-outline me-2"></i>
                    Activity: ${activityName} | 
                    Task: ${taskName}
                </strong>
                <span class="badge bg-info ms-2">0 subtask(s)</span>
                <input type="hidden" name="task_group[${taskId}][task_id]" value="${taskId}">
                <input type="hidden" name="task_group[${taskId}][task_name]" value="${taskName}">
                <input type="hidden" name="task_group[${taskId}][activity_name]" value="${activityName}">
            </td>
        `;
        return headerRow;
    }
    
    // Helper function to find task group header
    function findTaskGroupHeader(taskId, taskName, activityName) {
        const headers = document.querySelectorAll('.task-group-header');
        for (let header of headers) {
            const hiddenInput = header.querySelector('input[type="hidden"][name*="task_id"]');
            if (hiddenInput && hiddenInput.value == taskId) {
                return header;
            }
            if (header.textContent.includes(`Task: ${taskName}`) && 
                header.textContent.includes(`Activity: ${activityName}`)) {
                return header;
            }
        }
        return null;
    }
    
    // Helper function to get all rows for a specific task group
    function getTaskGroupRows(taskId) {
        const rows = [];
        const allRows = document.querySelectorAll('#subtasks-table-body tr');
        let inGroup = false;
        
        for (let row of allRows) {
            if (row.classList.contains('task-group-header')) {
                const hiddenInput = row.querySelector('input[type="hidden"][name*="task_id"]');
                if ((hiddenInput && hiddenInput.value == taskId) || 
                    row.getAttribute('data-task-id') == taskId) {
                    inGroup = true;
                } else {
                    inGroup = false;
                }
                continue;
            }
            
            if (inGroup && !row.classList.contains('spacer-row')) {
                rows.push(row);
            }
        }
        
        return rows;
    }
    
    // Helper function to update task group subtask count
    function updateTaskGroupSubtaskCount(taskId) {
        const header = document.querySelector(`.task-group-header[data-task-id="${taskId}"]`);
        if (header) {
            const countBadge = header.querySelector('.badge');
            const rowCount = getTaskGroupRows(taskId).length;
            if (countBadge) {
                countBadge.textContent = `${rowCount} subtask(s)`;
            }
        }
    }
    
    // Helper function to renumber all subtask rows
    function renumberSubtaskRows() {
        const rows = document.querySelectorAll('#subtasks-table-body tr:not(.task-group-header):not(.spacer-row)');
        rows.forEach((row, index) => {
            const firstCell = row.querySelector('td:first-child');
            if (firstCell) firstCell.textContent = index + 1;
        });
    }
    
// Add New Sub Task Button (generic)
const addSubtaskBtn = document.getElementById('add-subtask-btn');
if (addSubtaskBtn) {
    addSubtaskBtn.addEventListener('click', function() {
        if (!availableTasks || availableTasks.length === 0) {
            alert('No tasks available for adding sub-tasks. Please create a task first.');
            return;
        }
        
        let taskOptions = '';
        availableTasks.forEach((task, index) => {
            taskOptions += `${index + 1}. ${task.activity} - ${task.name} (${task.subtask_count || 0} subtasks)\n`;
        });
        
        const selection = prompt(`Select a task by number:\n${taskOptions}\n\nEnter the number:`);
        if (selection) {
            const index = parseInt(selection) - 1;
            if (index >= 0 && index < availableTasks.length) {
                const selectedTask = availableTasks[index];
                addSubtaskWithPreselectedTask(
                    selectedTask.id,  // job_activity_tasks.id
                    selectedTask.name, 
                    selectedTask.activity,
                    selectedTask.job_master_activity_task_id  // Pass the master task ID
                );
            } else {
                alert('Invalid selection. Please try again.');
            }
        }
    });
}
    
    // Remove Sub Task Button (for new rows)
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-subtask-btn')) {
            const row = e.target.closest('tr');
            const taskId = row.dataset.taskId;
            
            if (confirm('Are you sure you want to remove this sub-task?')) {
                row.remove();
                
                // Update task group count
                if (taskId) {
                    updateTaskGroupSubtaskCount(taskId);
                }
                
                // Renumber remaining rows
                renumberSubtaskRows();
                
                // Remove empty task groups
                removeEmptyTaskGroups();
            }
        }
    });
    
    // Delete Existing Sub Task
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-subtask-btn')) {
            const button = e.target.closest('.delete-subtask-btn');
            const subtaskId = button.dataset.subtaskId;
            const row = button.closest('tr');
            const taskId = row.dataset.taskId;
                if (deleteSubtaskBtn) {
        const row = deleteSubtaskBtn.closest('tr');
        const taskId = row.dataset.taskId;
        
        setTimeout(() => {
            const taskRows = document.querySelectorAll(`tr[data-task-id="${taskId}"]:not(.task-group-header)`);
            const totalSubtasks = taskRows.length;
            const completedSubtasks = Array.from(taskRows).filter(row => 
                row.querySelector('.subtask-status-badge')?.textContent === 'Completed'
            ).length;
            
            updateSubtaskCountBadge(taskId, completedSubtasks, totalSubtasks);
        }, 100);
    }

            if (confirm('Are you sure you want to delete this sub-task? This action cannot be undone.')) {
                // Add to delete list
                const deleteInput = document.createElement('input');
                deleteInput.type = 'hidden';
                deleteInput.name = 'delete_subtasks[]';
                deleteInput.value = subtaskId;
                document.getElementById('jobForm').appendChild(deleteInput);
                
                row.remove();
                
                // Update task group count
                if (taskId) {
                    updateTaskGroupSubtaskCount(taskId);
                }
                
                // Renumber remaining rows
                renumberSubtaskRows();
                
                // Remove empty task groups
                removeEmptyTaskGroups();
            }
        }
    });
    
    // Function to remove empty task groups
    function removeEmptyTaskGroups() {
        const headers = document.querySelectorAll('.task-group-header');
        headers.forEach(header => {
            const taskId = header.getAttribute('data-task-id') || 
                          header.querySelector('input[type="hidden"][name*="task_id"]')?.value;
            if (taskId) {
                const rowCount = getTaskGroupRows(taskId).length;
                if (rowCount === 0) {
                    const nextRow = header.nextElementSibling;
                    header.remove();
                    if (nextRow && nextRow.classList.contains('spacer-row')) {
                        nextRow.remove();
                    }
                }
            }
        });
    }


// ==================== REASSIGN TASK FUNCTIONALITY WITH DEPARTMENT FILTERING ====================

// Variable to store current reassignment data
window.currentReassignData = null;

// Helper function to get users by department
function getUsersByDepartment(departmentId) {
    if (!departmentId) return allUsers || [];
    
    // Check if we have users for this department
    if (window.usersByDepartment && window.usersByDepartment[departmentId]) {
        return window.usersByDepartment[departmentId];
    }
    
    // If no users found for this department, return all users
    return allUsers || [];
}

// Handle Reassign button click
document.addEventListener('click', function(e) {
    const reassignBtn = e.target.closest('.reassign-task-btn');
    
    if (reassignBtn) {
        e.preventDefault();
        
        const taskId = reassignBtn.dataset.taskId;
        const taskName = reassignBtn.dataset.taskName;
        const currentUserName = reassignBtn.dataset.currentUserName;
        const currentUserId = reassignBtn.dataset.currentUserId;
        const activityName = reassignBtn.dataset.activityName;
        const taskStatus = reassignBtn.dataset.taskStatus;
        
        // Get the task department ID from the task row
        const taskRow = reassignBtn.closest('.task-row');
        let taskDepartmentId = null;
        let taskDepartmentName = 'Not specified';
        
        if (taskRow) {
            // Try to get department from the assigned user select
            const assignedSelect = taskRow.querySelector('.assigned-user-select');
            if (assignedSelect) {
                taskDepartmentId = assignedSelect.dataset.taskDepartment || null;
            }
            
            // If not found, try to get from the master task data
            if (!taskDepartmentId) {
                const masterTaskId = taskRow.dataset.masterTaskId;
                // Check if we have department info in the master tasks map
                if (window.masterTasksData && window.masterTasksData[masterTaskId]) {
                    taskDepartmentId = window.masterTasksData[masterTaskId].department_id;
                }
            }
        }
        
        // Get current expected end date from the task row
        let currentExpectedEndDate = '';
        
        if (taskRow) {
            // Try multiple ways to get the expected end date
            const expectedDateInput = taskRow.querySelector('.expected-end-date-input');
            if (expectedDateInput && expectedDateInput.value) {
                currentExpectedEndDate = expectedDateInput.value;
            }
            
            if (!currentExpectedEndDate) {
                const expectedDateField = taskRow.querySelector('td:nth-child(4) input[type="datetime-local"]');
                if (expectedDateField && expectedDateField.value) {
                    currentExpectedEndDate = expectedDateField.value;
                }
            }
            
            if (!currentExpectedEndDate) {
                const expectedDateSpan = taskRow.querySelector('.expected-end-date');
                if (expectedDateSpan) {
                    const spanText = expectedDateSpan.textContent;
                    const dateMatch = spanText.match(/\d{2}-\d{2}-\d{4} \d{2}:\d{2}/);
                    if (dateMatch) {
                        const parts = dateMatch[0].match(/(\d{2})-(\d{2})-(\d{4}) (\d{2}):(\d{2})/);
                        if (parts) {
                            currentExpectedEndDate = `${parts[3]}-${parts[2]}-${parts[1]}T${parts[4]}:${parts[5]}`;
                        }
                    }
                }
            }
            
            if (!currentExpectedEndDate) {
                const expectedBadge = taskRow.querySelector('td:nth-child(4) .badge');
                if (expectedBadge && expectedBadge.textContent) {
                    const badgeText = expectedBadge.textContent;
                    const dateMatch = badgeText.match(/(\d{2})-(\d{2})-(\d{4}) (\d{2}):(\d{2})/);
                    if (dateMatch) {
                        currentExpectedEndDate = `${dateMatch[3]}-${dateMatch[2]}-${dateMatch[1]}T${dateMatch[4]}:${dateMatch[5]}`;
                    }
                }
            }
            
            if (!currentExpectedEndDate) {
                const anyExpectedInput = taskRow.querySelector('input[name*="expected_end_date"]');
                if (anyExpectedInput && anyExpectedInput.value) {
                    currentExpectedEndDate = anyExpectedInput.value;
                }
            }
        }
        
        // Check if task is completed
        if (taskStatus && taskStatus.toLowerCase() === 'completed') {
            showNotification('warning', 'Cannot reassign completed tasks');
            return;
        }
        
        // Get the department name for display
        if (taskDepartmentId) {
            // Try to find department name from departments list
            if (window.departmentsData && window.departmentsData[taskDepartmentId]) {
                taskDepartmentName = window.departmentsData[taskDepartmentId];
            }
        }
        
        // Store data for confirmation
        window.currentReassignData = {
            taskId: taskId,
            taskName: taskName,
            currentUserId: currentUserId,
            currentUserName: currentUserName,
            activityName: activityName,
            button: reassignBtn,
            taskStatus: taskStatus,
            currentExpectedEndDate: currentExpectedEndDate,
            taskDepartmentId: taskDepartmentId,
            taskDepartmentName: taskDepartmentName
        };
        
        // Populate modal
        document.getElementById('reassignTaskName').textContent = taskName;
        document.getElementById('reassignCurrentUser').textContent = currentUserName;
        document.getElementById('reassignTaskStatus').textContent = taskStatus || 'Pending';
        document.getElementById('reassignTaskDepartment').textContent = taskDepartmentName;
        
        // Display current expected end date
        const currentEndDateSpan = document.getElementById('reassignCurrentEndDate');
        if (currentEndDateSpan) {
            if (currentExpectedEndDate) {
                const formattedDate = formatDateTimeForDisplay(currentExpectedEndDate);
                currentEndDateSpan.textContent = formattedDate;
            } else {
                currentEndDateSpan.textContent = 'Not set';
            }
        }
        
        // Set expected end date field value in the modal input
        const expectedEndDateInput = document.getElementById('reassignExpectedEndDate');
        if (expectedEndDateInput && currentExpectedEndDate) {
            let formattedValue = currentExpectedEndDate;
            if (formattedValue && !formattedValue.includes('T')) {
                formattedValue = formattedValue.replace(' ', 'T');
            }
            expectedEndDateInput.value = formattedValue.substring(0, 16);
        } else if (expectedEndDateInput) {
            expectedEndDateInput.value = '';
        }
        
        // Filter users by department in the reassign modal
        const userSelect = document.getElementById('reassignUserSelect');
        const departmentNote = document.getElementById('reassignDepartmentNote');
        
        if (userSelect) {
            // Get users for this department (or all users if no department)
            let filteredUsers = allUsers;
            let hasUsersInDepartment = false;
            
            if (taskDepartmentId && window.usersByDepartment && window.usersByDepartment[taskDepartmentId]) {
                filteredUsers = window.usersByDepartment[taskDepartmentId];
                hasUsersInDepartment = filteredUsers.length > 0;
            } else if (taskDepartmentId) {
                // No users found for this department
                hasUsersInDepartment = false;
                filteredUsers = allUsers;
            }
            
            // Build the select options
            let optionsHtml = '<option value="">-- Select User --</option>';
            
            if (filteredUsers && filteredUsers.length > 0) {
                filteredUsers.forEach(user => {
                    const selected = (user.id == currentUserId) ? 'selected' : '';
                    const disabled = (user.id == currentUserId) ? 'disabled' : '';
                    const departmentName = (user.payroll && user.payroll.department) ? 
                        `(${user.payroll.department.name})` : '';
                    optionsHtml += `<option value="${user.id}" ${selected} ${disabled} data-department="${user.payroll?.department_id || ''}">
                        ${user.name} 
                    </option>`;
                });
            }
            
            userSelect.innerHTML = optionsHtml;
            
            // Update the department note
            if (departmentNote) {
                if (taskDepartmentId && !hasUsersInDepartment) {
                    departmentNote.innerHTML = `<i class="mdi mdi-alert-circle"></i> No users found in "${taskDepartmentName}". Showing all users.`;
                    departmentNote.style.color = '#ff9800';
                }
                //  else if (taskDepartmentId && hasUsersInDepartment) {
                //     departmentNote.innerHTML = `<i class="mdi mdi-account-multiple"></i> Showing ${filteredUsers.length} user(s) from department: ${taskDepartmentName}`;
                //     departmentNote.style.color = '#6c757d';
                // }
                 else {
                    departmentNote.innerHTML = '<i class="mdi mdi-account-multiple"></i> Showing all users (no department specified for this task)';
                    departmentNote.style.color = '#6c757d';
                }
            }
            
            // If current user is in the filtered list, select them
            if (currentUserId) {
                const currentUserOption = userSelect.querySelector(`option[value="${currentUserId}"]`);
                if (currentUserOption && !currentUserOption.disabled) {
                    userSelect.value = currentUserId;
                }
            }
        }
        
        // Show modal
        const modalElement = document.getElementById('reassignTaskModal');
        if (modalElement) {
            const modal = new bootstrap.Modal(modalElement);
            modal.show();
        }
    }
});

// Handle Confirm Reassignment - Allows changing assignee, date, or both
const confirmReassignBtn = document.getElementById('confirmReassignBtn');
if (confirmReassignBtn) {
    // Remove any existing listeners to avoid duplicates
    const newConfirmBtn = confirmReassignBtn.cloneNode(true);
    confirmReassignBtn.parentNode.replaceChild(newConfirmBtn, confirmReassignBtn);
    
    newConfirmBtn.addEventListener('click', function() {
        const userSelect = document.getElementById('reassignUserSelect');
        const newUserId = userSelect?.value;
        const newExpectedEndDate = document.getElementById('reassignExpectedEndDate')?.value;
        const reason = document.getElementById('reassignReason')?.value || '';
        
        if (!window.currentReassignData) {
            showNotification('error', 'No task selected for reassignment');
            return;
        }
        
        const taskId = window.currentReassignData.taskId;
        const taskName = window.currentReassignData.taskName;
        const currentUserName = window.currentReassignData.currentUserName;
        const currentUserId = window.currentReassignData.currentUserId;
        const currentExpectedEndDate = window.currentReassignData.currentExpectedEndDate;
        
        // Check if any changes were made
        const isUserChanged = newUserId && newUserId != currentUserId;
        const isDateChanged = newExpectedEndDate && newExpectedEndDate !== currentExpectedEndDate;
        
        // Allow either assignee change, date change, or both
        if (!isUserChanged && !isDateChanged) {
            showNotification('info', 'No changes were made. Please modify at least one field.');
            return;
        }
        
        // Prepare data for AJAX request
        const requestData = {
            task_id: taskId,
            reason: reason,
            store_id: window.storeId || null
        };
        
        // Add user_id ONLY if changed
        if (isUserChanged) {
            requestData.user_id = newUserId;
        }
        
        // Add expected_end_date ONLY if changed
        if (isDateChanged) {
            requestData.expected_end_date = newExpectedEndDate;
        }
        
        // Show loading state
        const confirmBtn = document.getElementById('confirmReassignBtn');
        const originalHtml = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Processing...';
        confirmBtn.disabled = true;
        
        // Get selected user name if changed
        let newUserName = '';
        if (isUserChanged) {
            const selectedOption = userSelect.options[userSelect.selectedIndex];
            newUserName = selectedOption ? selectedOption.text.replace(' (Current)', '') : '';
        }
        
        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        // Make AJAX request to reassign task
        fetch("{{ url('/tasks/reassign') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(requestData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the UI
                const taskRow = window.currentReassignData.button.closest('.task-row');
                
                if (taskRow) {
                    // Update assigned user display if changed
                    if (isUserChanged && data.new_user_name) {
                        updateAssignedUserDisplay(taskRow, newUserId, newUserName);
                        
                        // Update the reassign button data attributes
                        const reassignButton = taskRow.querySelector('.reassign-task-btn');
                        if (reassignButton) {
                            reassignButton.dataset.currentUserId = newUserId;
                            reassignButton.dataset.currentUserName = newUserName;
                            reassignButton.title = `Reassign task (currently assigned to ${newUserName})`;
                        }
                        
                        // If task was pending, enable start button
                        const startBtn = taskRow.querySelector('.start-task-btn');
                        if (startBtn && startBtn.classList.contains('start-task-btn') && startBtn.disabled) {
                            startBtn.disabled = false;
                            startBtn.classList.remove('btn-secondary');
                            startBtn.classList.add('btn-success');
                        }
                    }
                    
                    // Update expected end date if changed
                    if (isDateChanged && data.expected_end_date) {
                        // Get activity ID and task index from the row
                        const activityId = taskRow.dataset.activityId;
                        const taskIndex = taskRow.dataset.taskIndex;
                        updateExpectedEndDateDisplay(taskRow, data.expected_end_date, activityId, taskIndex);
                    }
                    
                    // Build change message
                    const changesList = [];
                    if (isUserChanged) changesList.push(`assignee from "${currentUserName}" to "${newUserName}"`);
                    if (isDateChanged) changesList.push(`expected end date from "${currentExpectedEndDate || 'not set'}" to "${newExpectedEndDate}"`);
                    
                    console.log('Task updated:', {
                        task_id: taskId,
                        task_name: taskName,
                        changes: changesList.join(', '),
                        reason: reason,
                        timestamp: new Date().toISOString()
                    });
                    
                    showNotification('success', `Task "${taskName}" updated: ${changesList.join(', ')}`);
                } else {
                    showNotification('success', data.message || 'Task updated successfully');
                }
                
                // Close modal
                const modalElement = document.getElementById('reassignTaskModal');
                if (modalElement) {
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) modal.hide();
                }
                
                // Clear stored data
                window.currentReassignData = null;
            } else {
                showNotification('error', data.message || 'Failed to update task');
            }
        })
        .catch(error => {
            console.error('Error updating task:', error);
            showNotification('error', 'An error occurred while updating the task: ' + error.message);
        })
        .finally(() => {
            // Reset button
            if (confirmBtn) {
                confirmBtn.innerHTML = originalHtml;
                confirmBtn.disabled = false;
            }
        });
    });
}
// Helper function to update assigned user display
function updateAssignedUserDisplay(taskRow, newUserId, newUserName) {
    const assignedUserCell = taskRow.querySelector('td:nth-child(3)');
    
    if (assignedUserCell) {
        // Find the select or input element
        const userSelectElement = assignedUserCell.querySelector('.assigned-user-select');
        const userInputElement = assignedUserCell.querySelector('input[type="text"]');
        const userHiddenElement = assignedUserCell.querySelector('input[type="hidden"][name*="[assigned_to]"]');
        
        if (userSelectElement && !userSelectElement.disabled) {
            // Update select element
            userSelectElement.value = newUserId;
            
            // Trigger change event
            const changeEvent = new Event('change', { bubbles: true });
            userSelectElement.dispatchEvent(changeEvent);
        } 
        else if (userInputElement && userInputElement.readOnly) {
            // Replace readonly input with select for future reassignments
            const name = userHiddenElement ? userHiddenElement.name : '';
            
            // Create new select element
            const newSelect = document.createElement('select');
            newSelect.className = 'form-control assigned-user-select';
            newSelect.name = name;
            newSelect.innerHTML = '<option value="">-- Select User --</option>';
            
            // Get all users from the page context
            if (typeof allUsers !== 'undefined') {
                allUsers.forEach(user => {
                    const selected = user.id == newUserId ? 'selected' : '';
                    newSelect.innerHTML += `<option value="${user.id}" ${selected}>${user.name}</option>`;
                });
            }
            
            assignedUserCell.innerHTML = '';
            assignedUserCell.appendChild(newSelect);
            
            // Keep hidden input for form submission
            const newHidden = document.createElement('input');
            newHidden.type = 'hidden';
            newHidden.name = name;
            newHidden.value = newUserId;
            assignedUserCell.appendChild(newHidden);
        }
        else if (userHiddenElement) {
            // Update hidden input
            userHiddenElement.value = newUserId;
            
            // Update or create display span
            let displaySpan = assignedUserCell.querySelector('.assigned-user-name');
            if (!displaySpan) {
                displaySpan = document.createElement('span');
                displaySpan.className = 'assigned-user-name badge bg-info';
                assignedUserCell.appendChild(displaySpan);
            }
            displaySpan.textContent = newUserName;
        }
    }
}

// Helper function to update expected end date display
function updateExpectedEndDateDisplay(taskRow, newExpectedEndDate, activityId, taskIndex) {
    // Update the hidden input
    let expectedInput = taskRow.querySelector('.expected-end-date-input');
    
    if (!expectedInput) {
        // Create hidden input if it doesn't exist
        expectedInput = document.createElement('input');
        expectedInput.type = 'hidden';
        expectedInput.className = 'expected-end-date-input';
        
        // Determine the correct name
        const existingTaskId = taskRow.querySelector('input[name*="[id]"]')?.value;
        
        if (existingTaskId) {
            if (activityId && taskIndex !== undefined) {
                expectedInput.name = `tasks[${activityId}][${taskIndex}][expected_end_date]`;
            }
        } else if (activityId && taskIndex !== undefined) {
            expectedInput.name = `new_tasks[${activityId}_${taskIndex}][expected_end_date]`;
        }
        
        taskRow.appendChild(expectedInput);
    }
    
    expectedInput.value = newExpectedEndDate;
    
    // Update display in the expected end date column
    const expectedDateCell = taskRow.querySelector('td:nth-child(4)'); // Assuming 4th column is Expected End Date
    
    if (expectedDateCell) {
        // Remove existing display span
        const existingSpan = expectedDateCell.querySelector('.expected-end-date');
        if (existingSpan) {
            existingSpan.remove();
        }
        
        // Create new display span
        const displaySpan = document.createElement('div');
        displaySpan.className = 'expected-end-date';
        displaySpan.style.cssText = 'font-size: 0.7rem; color: #ff9800; background-color: #fff3e0; padding: 2px 6px; border-radius: 4px; margin-top: 4px;';
        
        // Format date for display
        const formattedDate = formatDateTimeForDisplay(newExpectedEndDate);
        displaySpan.innerHTML = `<i class="mdi mdi-calendar-clock"></i> Expected: ${formattedDate}`;
        
        expectedDateCell.appendChild(displaySpan);
    }
}

// Helper function to format datetime for display
function formatDateTimeForDisplay(dateTimeStr) {
    if (!dateTimeStr) return 'Not set';
    
    try {
        const date = new Date(dateTimeStr);
        return date.toLocaleString('en-GB', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }).replace(',', '');
    } catch(e) {
        return dateTimeStr;
    }
}
// Clear modal data when closed
const reassignModal = document.getElementById('reassignTaskModal');
if (reassignModal) {
    reassignModal.addEventListener('hidden.bs.modal', function() {
        window.currentReassignData = null;
        const userSelect = document.getElementById('reassignUserSelect');
        if (userSelect) {
            // Reset disabled options
            Array.from(userSelect.options).forEach(option => {
                option.disabled = false;
                option.text = option.text.replace(' (Current)', '');
            });
        }
    });
}
    
  // ==================== ACTIVITY MANAGEMENT ====================
    
// Add New Activity Row - FIXED with VAT Type and Tax calculation
document.addEventListener('click', function(e) {
    const addActivityBtn = e.target.closest('#add-activity-btn');
    
    if (addActivityBtn) {
        e.preventDefault();
        
        const newRow = document.createElement('tr');
        newActivityCounter++;
        
        let activityOptions = '';
        @foreach($availableActivities as $product)
            activityOptions += `<option value="{{ $product->id }}" 
                data-product-id="{{ $product->id }}" 
                data-tax-percentage="{{ $product->taxx->percentage ?? 0 }}"
                data-has-vat="{{ ($product->taxx->percentage ?? 0) > 0 ? 'true' : 'false' }}">
                {{ $product->name }}
            </option>`;
        @endforeach
        
        let currencyOptions = '';
        @foreach($currencies as $currency)
            currencyOptions += `<option value="{{ $currency->id }}">{{ $currency->code }}</option>`;
        @endforeach
        
        newRow.innerHTML = `
            <td style="width: 50px;">${activityCounter + newActivityCounter}</td>
            <td style="min-width: 300px;">
                <select name="new_activities[${newActivityCounter}][activity_id]" class="form-control activity-select" required>
                    <option value="">-- Select Activity --</option>
                    ${activityOptions}
                </select>
                <input type="hidden" name="new_activities[${newActivityCounter}][quotation_activity_id]" value="0">
             </td>
            <td style="min-width: 120px;">
                <select name="new_activities[${newActivityCounter}][currency_id]" class="form-control required" required>
                    <option value="">-- Select --</option>
                    ${currencyOptions}
                </select>
             </td>
            <td style="min-width: 100px;">
                <input type="number" name="new_activities[${newActivityCounter}][cost]" 
                       class="form-control cost-input" value="0" step="0.01" style="min-width: 100px;">
             </td>
            <td style="min-width: 100px;">
                <input type="number" name="new_activities[${newActivityCounter}][actual_cost]" 
                       class="form-control actual-cost-input" value="0" step="0.01" style="min-width: 100px;">
             </td>
            <td style="min-width: 120px;">
                <input type="number" name="new_activities[${newActivityCounter}][invoice_amount]" 
                       class="form-control invoice-amount-input" value="0" step="0.01" style="min-width: 120px;">
             </td>
            <td style="min-width: 100px;">
                <select name="new_activities[${newActivityCounter}][vat_type]" 
                        class="form-control vat-type-select" style="min-width: 100px;">
                    <option value="vat">VAT</option>
                    <option value="no_vat">No VAT</option>
                </select>
             </td>
            <td style="min-width: 120px;">
                <input type="number" name="new_activities[${newActivityCounter}][tax]" 
                       class="form-control tax-input" value="0" step="0.01" placeholder="Tax Amount" style="min-width: 120px;" readonly>
             </td>
            <td style="min-width: 120px;">
                <input type="number" name="new_activities[${newActivityCounter}][total_amount]" 
                       class="form-control total-amount-input" value="0" step="0.01" placeholder="Total Amount" readonly style="min-width: 120px; background-color: #f8f9fa;">
             </td>
            <td style="min-width: 120px;">
                <span class="text-muted">No Purchase</span>
             </td>
            <td style="min-width: 120px;">
                <span class="text-muted">No Invoice</span>
             </td>
            <td style="min-width: 200px;">
                <input type="text" 
                       name="new_activities[${newActivityCounter}][remarks]" 
                       class="form-control" 
                       placeholder="Enter remarks">
             </td>
            <td style="width: 80px;">
                <button type="button" class="btn btn-sm btn-danger remove-activity-btn">
                    <i class="mdi mdi-delete"></i> Delete
                </button>
             </td>
        `;
        
        document.getElementById('activities-table').appendChild(newRow);
        
        // Add event listeners for calculations
        const costInput = newRow.querySelector('.cost-input');
        const actualCostInput = newRow.querySelector('.actual-cost-input');
        const invoiceAmountInput = newRow.querySelector('.invoice-amount-input');
        const vatTypeSelect = newRow.querySelector('.vat-type-select');
        const taxInput = newRow.querySelector('.tax-input');
        const totalAmountInput = newRow.querySelector('.total-amount-input');
        
        // Store tax percentage for this activity
        let currentTaxPercentage = 0;
        
        // Function to calculate tax and total amount based on VAT type
        function calculateTaxAndTotal() {
            const invoiceAmount = parseFloat(invoiceAmountInput.value) || 0;
            const vatType = vatTypeSelect.value;
            
            let tax = 0;
            
            // Calculate tax only if VAT is selected
            if (vatType === 'vat') {
                tax = (invoiceAmount * currentTaxPercentage) / 100;
            } else {
                tax = 0; // No VAT = 0 tax
            }
            
            const total = invoiceAmount + tax;
            
            taxInput.value = tax.toFixed(2);
            totalAmountInput.value = total.toFixed(2);
        }
        
        // Activity selection change handler
        const activitySelect = newRow.querySelector('.activity-select');
        activitySelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const productId = selectedOption.getAttribute('data-product-id');
            const taxPercentage = parseFloat(selectedOption.getAttribute('data-tax-percentage')) || 0;
            const hasVat = selectedOption.getAttribute('data-has-vat') === 'true';
            
            // Store current tax percentage
            currentTaxPercentage = taxPercentage;
            
            // Set default VAT type based on activity
            // Default: If VAT linked to activity then VAT, else No VAT
            if (hasVat) {
                vatTypeSelect.value = 'vat';
            } else {
                vatTypeSelect.value = 'no_vat';
            }
            
            // Update product ID hidden input
            const existingInput = newRow.querySelector('input[name*="[product_id]"]');
            if (existingInput) {
                existingInput.remove();
            }
            
            if (productId) {
                const productIdInput = document.createElement('input');
                productIdInput.type = 'hidden';
                productIdInput.name = `new_activities[${newActivityCounter}][product_id]`;
                productIdInput.value = productId;
                newRow.appendChild(productIdInput);
            }
            
            // Recalculate tax and total
            calculateTaxAndTotal();
        });
        
        // Invoice amount change handler
        invoiceAmountInput.addEventListener('input', function() {
            calculateTaxAndTotal();
        });
        
        // VAT type change handler
        vatTypeSelect.addEventListener('change', function() {
            calculateTaxAndTotal();
        });
        
        // Initial calculation
        calculateTaxAndTotal();
        
        // Scroll to the new row
        newRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});

// Remove activity handler
document.addEventListener('click', function(e) {
    const removeBtn = e.target.closest('.remove-activity-btn');
    
    if (removeBtn) {
        e.preventDefault();
        
        if (confirm('Are you sure you want to remove this activity?')) {
            const row = removeBtn.closest('tr');
            
            // If it's a new row → just remove from UI
            if (!row.dataset.activityId) {
                row.remove();
            } else {
                // Existing row → mark for delete (optional logic)
                row.remove();
            }
        }
    }
});

// Function to initialize existing activities with VAT type handling
function initializeExistingActivities() {
    document.querySelectorAll('#activities-table tbody tr').forEach((row, index) => {
        // Skip if already initialized
        if (row.dataset.vatInitialized === 'true') return;
        
        const activitySelect = row.querySelector('.activity-select');
        const vatTypeSelect = row.querySelector('.vat-type-select');
        const invoiceAmountInput = row.querySelector('.invoice-amount-input');
        const taxInput = row.querySelector('.tax-input');
        const totalAmountInput = row.querySelector('.total-amount-input');
        
        if (activitySelect && vatTypeSelect) {
            // Get the selected option and its tax percentage
            const selectedOption = activitySelect.options[activitySelect.selectedIndex];
            const taxPercentage = parseFloat(selectedOption?.getAttribute('data-tax-percentage')) || 0;
            const hasVat = selectedOption?.getAttribute('data-has-vat') === 'true';
            
            // Store current tax percentage as data attribute
            row.dataset.taxPercentage = taxPercentage;
            
            // Ensure VAT type is set correctly based on activity
            if (hasVat && !row.querySelector('[name*="[vat_type]"]')?.value) {
                vatTypeSelect.value = 'vat';
            } else if (!hasVat && !row.querySelector('[name*="[vat_type]"]')?.value) {
                vatTypeSelect.value = 'no_vat';
            }
            
            // Function to calculate for existing row
            function calculateExistingTaxAndTotal() {
                const invoiceAmount = parseFloat(invoiceAmountInput?.value) || 0;
                const vatType = vatTypeSelect?.value || 'vat';
                const taxPercentage = parseFloat(row.dataset.taxPercentage) || 0;
                
                let tax = 0;
                if (vatType === 'vat') {
                    tax = (invoiceAmount * taxPercentage) / 100;
                }
                
                const total = invoiceAmount + tax;
                
                if (taxInput) taxInput.value = tax.toFixed(2);
                if (totalAmountInput) totalAmountInput.value = total.toFixed(2);
            }
            
            // Add listeners if they exist and not already added
            if (invoiceAmountInput && !row.dataset.listenersAdded) {
                invoiceAmountInput.addEventListener('input', calculateExistingTaxAndTotal);
                vatTypeSelect?.addEventListener('change', calculateExistingTaxAndTotal);
                activitySelect?.addEventListener('change', function() {
                    const newSelectedOption = this.options[this.selectedIndex];
                    const newTaxPercentage = parseFloat(newSelectedOption?.getAttribute('data-tax-percentage')) || 0;
                    const newHasVat = newSelectedOption?.getAttribute('data-has-vat') === 'true';
                    
                    row.dataset.taxPercentage = newTaxPercentage;
                    
                    // Update VAT type based on activity's VAT status
                    if (vatTypeSelect) {
                        if (newHasVat) {
                            vatTypeSelect.value = 'vat';
                        } else {
                            vatTypeSelect.value = 'no_vat';
                        }
                    }
                    
                    calculateExistingTaxAndTotal();
                });
                row.dataset.listenersAdded = 'true';
            }
            
            // Initial calculation
            calculateExistingTaxAndTotal();
            row.dataset.vatInitialized = 'true';
        }
    });
}

// Call initialize function when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeExistingActivities();
    
    // If you have dynamic content loading via AJAX, call initialize again
    if (typeof Livewire !== 'undefined') {
        Livewire.hook('message.processed', () => {
            initializeExistingActivities();
        });
    }
});

// If using jQuery AJAX, you can also listen for ajaxComplete
if (typeof $ !== 'undefined') {
    $(document).ajaxComplete(function() {
        initializeExistingActivities();
    });
}
    // ==================== FORM VALIDATION ====================
    
    function validateForm() {
        const errors = [];
        
        // Validate header fields
        const headerFields = form.querySelectorAll('select[required], input[required]');
        headerFields.forEach(field => {
            if (!field.value.trim()) {
                const label = field.previousElementSibling ? 
                    field.previousElementSibling.textContent.replace('*', '').trim() : 'Field';
                errors.push(`Job Header: "${label}" is required`);
            }
        });
        
        // Validate editable activities only
        const activityRows = document.querySelectorAll('#activities-table tr:not(.readonly-row)');
        activityRows.forEach((row, index) => {
            const assignedSelect = row.querySelector('select[name$="[assigned_to]"]');
            const activitySelect = row.querySelector('select[name$="[activity_id]"]');
            
            if (activitySelect && !activitySelect.value) {
                errors.push(`Activity row ${index + 1}: Activity is required`);
            }
            
            if (assignedSelect && !assignedSelect.value) {
                errors.push(`Activity row ${index + 1}: Assigned To is required`);
            }
        });
        
        return errors;
    }
    
    // Form submission
    form.addEventListener('submit', function(e) {
        const errors = validateForm();
        
        if (errors.length > 0) {
            e.preventDefault();
            
            validationErrors.innerHTML = '';
            errors.forEach(error => {
                const li = document.createElement('li');
                li.textContent = error;
                validationErrors.appendChild(li);
            });
            
            validationAlert.classList.remove('d-none');
            validationAlert.style.display = 'block';
            
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    });

// ==================== CHECKLIST MANAGEMENT WITH PROPER DELETION ====================

// Store current checklist state for each task
let taskChecklistState = {};

// Function to update checklist count badge
function updateChecklistCountBadge(taskId, completedCount, totalCount) {
    const checklistBtn = document.querySelector(`.show-checklist-btn[data-task-id="${taskId}"]`);
    if (checklistBtn) {
        const countBadge = checklistBtn.querySelector('.badge:not(.bg-danger)');
        if (countBadge) {
            countBadge.textContent = `${completedCount}/${totalCount}`;
        }
        
        const remaining = totalCount - completedCount;
        const warningBadge = checklistBtn.querySelector('.badge.bg-danger');
        
        if (remaining > 0) {
            if (warningBadge) {
                warningBadge.innerHTML = `<i class="mdi mdi-alert"></i> ${remaining}`;
                warningBadge.title = `${remaining} checklist(s) pending completion`;
            } else {
                const newWarningBadge = document.createElement('span');
                newWarningBadge.className = 'badge bg-danger ms-1 warning-badge';
                newWarningBadge.title = `${remaining} checklist(s) pending completion`;
                newWarningBadge.innerHTML = `<i class="mdi mdi-alert"></i> ${remaining}`;
                checklistBtn.appendChild(newWarningBadge);
            }
            checklistBtn.classList.remove('btn-success');
            checklistBtn.classList.add('btn-warning');
        } else {
            if (warningBadge) warningBadge.remove();
            checklistBtn.classList.remove('btn-warning');
            checklistBtn.classList.add('btn-success');
        }
    }
}

// Handle checklist button click to open modal
document.addEventListener('click', function(e) {
    const checklistBtn = e.target.closest('.show-checklist-btn');
    
    if (checklistBtn) {
        e.preventDefault();
        
        const taskId = checklistBtn.dataset.taskId;
        const masterTaskId = checklistBtn.dataset.masterTaskId;
        const taskName = checklistBtn.dataset.taskName;
        let existingChecklistData = {};
        
        try {
            existingChecklistData = JSON.parse(checklistBtn.dataset.existingChecklistData || '{}');
        } catch(e) {
            existingChecklistData = {};
        }
        
        if (!taskId || taskId === '') {
            showNotification('warning', 'Please save the task first');
            return;
        }
        
        // Initialize state for this task
        if (!taskChecklistState[taskId]) {
            taskChecklistState[taskId] = {};
        }
        
        // Load existing checklists into state with their actual record IDs
        for (const [masterId, checklistRecord] of Object.entries(existingChecklistData)) {
            taskChecklistState[taskId][masterId] = {
                master_checklist_id: masterId,
                checklist_record_id: checklistRecord.id,
                remarks: checklistRecord.remarks || '',
                valid_until: checklistRecord.valid_until || '',
                is_saved: true,
                marked_for_delete: false
            };
        }
        
        // Get available checklists from masterChecklistsMap
        let availableChecklists = [];
        if (masterTaskId && typeof masterChecklistsMap !== 'undefined' && masterChecklistsMap[masterTaskId]) {
            availableChecklists = masterChecklistsMap[masterTaskId];
        }
        
        // Build modal content
        buildChecklistModalContent(taskId, taskName, availableChecklists, taskChecklistState[taskId] || {});
        
        // Open modal
        const modalElement = document.getElementById('checklistModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
        
        modalElement.addEventListener('shown.bs.modal', function() {
            modalElement.removeAttribute('aria-hidden');
        });
    }
});

function buildChecklistModalContent(taskId, taskName, availableChecklists, existingState) {
    const modalTaskName = document.getElementById('modal-task-name');
    const modalTaskIdInput = document.getElementById('modal-task-id');
    const modalMasterTaskIdInput = document.getElementById('modal-master-task-id');
    const checklistItems = document.getElementById('checklist-items');
    
    if (!modalTaskName || !checklistItems) return;
    
    modalTaskName.textContent = taskName;
    modalTaskIdInput.value = taskId;
    
    const checklistBtn = document.querySelector(`.show-checklist-btn[data-task-id="${taskId}"]`);
    const masterTaskId = checklistBtn ? checklistBtn.dataset.masterTaskId : '';
    modalMasterTaskIdInput.value = masterTaskId;
    
    let modalContent = '';
    
    if (availableChecklists && availableChecklists.length > 0) {
        availableChecklists.forEach((checklist) => {
            const checklistName = checklist.name || checklist.checklist_name || 'N/A';
            const masterChecklistId = checklist.id.toString();
            const validityRequired = checklist.validity_required == 1;
            
            let isChecked = false;
            let remarks = '';
            let validUntil = '';
            let recordId = null;
            
            if (existingState && existingState[masterChecklistId]) {
                if (!existingState[masterChecklistId].marked_for_delete) {
                    isChecked = true;
                    remarks = existingState[masterChecklistId].remarks || '';
                    validUntil = existingState[masterChecklistId].valid_until || ''; 
                    recordId = existingState[masterChecklistId].checklist_record_id;
                }
            }
            
            // Determine if valid until field should be disabled
            // Disable if: not checked OR validity_required = 0
            const validUntilDisabled = !isChecked || !validityRequired;
            const requiredAttr = validityRequired ? 'required' : '';
            const requiredIndicator = validityRequired ? '<span class="text-danger ms-1" title="Validity required">*</span>' : '<span class="text-muted ms-1" title="Validity not required"></span>';
            
            modalContent += `
                <tr data-master-checklist-id="${masterChecklistId}" 
                    data-checklist-record-id="${recordId || ''}"
                    data-checklist-name="${escapeHtml(checklistName)}"
                    data-validity-required="${validityRequired}">
                    <td class="text-center" style="width: 50px;">
                        <input type="checkbox" 
                               class="form-check-input checklist-checkbox" 
                               value="${masterChecklistId}"
                               id="checklist_${masterChecklistId}"
                               ${isChecked ? 'checked' : ''}>
                      </td>
                    <td style="width: 30%;">
                        <label class="form-check-label" for="checklist_${masterChecklistId}">
                            ${escapeHtml(checklistName)}
                            ${requiredIndicator}
                        </label>
                      </td>
                    <td style="width: 30%;">
                        <input type="text" 
                               class="form-control checklist-remarks" 
                               data-master-checklist-id="${masterChecklistId}"
                               value="${escapeHtml(remarks)}"
                               placeholder="Enter remarks"
                               ${isChecked ? '' : 'disabled'}>
                      </td>
                    <td style="width: 30%;">
                        <input type="date" 
                               class="form-control checklist-valid-until" 
                               data-master-checklist-id="${masterChecklistId}"
                               value="${validUntil}"
                               placeholder="Select valid until date"
                               ${validUntilDisabled ? 'disabled' : ''}
                               ${requiredAttr}>
                        ${validityRequired ? '<small class="text-muted validity-hint">Required when checked</small>' : '<small class="text-muted validity-hint"></small>'}
                      </td>
                  </tr>
            `;
        });
    } else {
        modalContent = `
              <tr>
                <td colspan="4" class="text-center">
                    <div class="alert alert-info mb-0">
                        No checklists available for this task.
                    </div>
                  </td>
              </tr>
        `;
    }
    
    checklistItems.innerHTML = modalContent;
    
    // Add event listeners for checkboxes
    const checkboxes = document.querySelectorAll('#checklist-items .checklist-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const row = this.closest('tr');
            const remarksInput = row.querySelector('.checklist-remarks');
            const validUntilInput = row.querySelector('.checklist-valid-until');
            const validityRequired = row.dataset.validityRequired === 'true';
            
            if (remarksInput) {
                remarksInput.disabled = !this.checked;
                if (!this.checked) {
                    remarksInput.value = '';
                    if (validUntilInput) {
                        validUntilInput.disabled = true;
                        validUntilInput.value = '';
                    }
                } else {
                    remarksInput.disabled = false;
                    if (validUntilInput) {
                        // Enable valid until ONLY if validity_required = true
                        validUntilInput.disabled = !validityRequired;
                        if (!validityRequired) {
                            validUntilInput.value = ''; // Clear value if not required
                        }
                    }
                }
            }
        });
    });
    
    // Select all functionality
    const selectAllCheckbox = document.getElementById('select-all-checklists');
    if (selectAllCheckbox) {
        selectAllCheckbox.onchange = function() {
            const allCheckboxes = document.querySelectorAll('#checklist-items .checklist-checkbox');
            allCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
                const row = checkbox.closest('tr');
                const remarksInput = row.querySelector('.checklist-remarks');
                const validUntilInput = row.querySelector('.checklist-valid-until');
                const validityRequired = row.dataset.validityRequired === 'true';
                
                if (remarksInput) {
                    remarksInput.disabled = !this.checked;
                    if (!this.checked) {
                        remarksInput.value = '';
                        if (validUntilInput) {
                            validUntilInput.disabled = true;
                            validUntilInput.value = '';
                        }
                    } else {
                        remarksInput.disabled = false;
                        if (validUntilInput) {
                            // Enable valid until ONLY if validity_required = true
                            validUntilInput.disabled = !validityRequired;
                            if (!validityRequired) {
                                validUntilInput.value = '';
                            }
                        }
                    }
                }
            });
        };
    }
}

// Handle save checklists button
document.addEventListener('click', function(e) {
    const saveBtn = e.target.closest('#saveChecklistsBtn');
    
    if (saveBtn) {
        e.preventDefault();
        
        const taskId = document.getElementById('modal-task-id').value;
        const masterTaskId = document.getElementById('modal-master-task-id').value;
        
        if (!taskId) {
            showNotification('error', 'Task ID not found');
            return;
        }
        
// Validate all required valid until dates
let validationErrors = [];
const rows = document.querySelectorAll('#checklist-items tr');

rows.forEach(row => {
    const checkbox = row.querySelector('.checklist-checkbox');
    const validityRequired = row.dataset.validityRequired === 'true';
    const remarksInput = row.querySelector('.checklist-remarks');
    const validUntilInput = row.querySelector('.checklist-valid-until');
    
    if (checkbox && checkbox.checked) {
        // Remarks are always required when checkbox is checked
        if (!remarksInput.value || remarksInput.value.trim() === '') {
            validationErrors.push('Remarks are required for all checklist items');
            remarksInput.classList.add('is-invalid');
        } else {
            remarksInput.classList.remove('is-invalid');
        }
        
        // Valid until date is ONLY validated when validity_required = true
        if (validityRequired) {
            if (!validUntilInput.value) {
                validationErrors.push('Valid Until date is required for checklist items marked with *');
                validUntilInput.classList.add('is-invalid');
            } else {
                validUntilInput.classList.remove('is-invalid');
            }
        }
        // If validity_required = false, valid until date is disabled - no validation needed
    }
});

if (validationErrors.length > 0) {
    showNotification('warning', validationErrors.join(', '));
    return;
}
        
        // Get current state from modal
        const checkboxes = document.querySelectorAll('#checklist-items .checklist-checkbox');
        const currentlyCheckedMasterIds = [];
        const checklistData = {};
        
        checkboxes.forEach(checkbox => {
            const masterChecklistId = checkbox.value;
            const row = checkbox.closest('tr');
            const remarksInput = row.querySelector('.checklist-remarks');
            const validUntilInput = row.querySelector('.checklist-valid-until');
            const recordId = row.dataset.checklistRecordId;
            
            if (checkbox.checked) {
                currentlyCheckedMasterIds.push(masterChecklistId);
                checklistData[masterChecklistId] = {
                    master_id: masterChecklistId,
                    record_id: recordId || null,
                    remarks: remarksInput ? remarksInput.value : '',
                    valid_until: validUntilInput ? validUntilInput.value : null
                };
            }
        });
        
        // Get previous state
        const previousState = taskChecklistState[taskId] || {};
        const previouslySavedMasterIds = Object.keys(previousState).filter(id => !previousState[id].marked_for_delete);
        
        // Determine what to delete
        const masterIdsToDelete = previouslySavedMasterIds.filter(id => !currentlyCheckedMasterIds.includes(id));
        
        // Get the actual record IDs to delete
        const recordIdsToDelete = [];
        masterIdsToDelete.forEach(masterId => {
            if (previousState[masterId] && previousState[masterId].checklist_record_id) {
                recordIdsToDelete.push(previousState[masterId].checklist_record_id);
            }
        });
        
        // Determine what to save
        const masterIdsToSave = currentlyCheckedMasterIds;
        
        // Update state
        taskChecklistState[taskId] = {};
        
        masterIdsToSave.forEach(masterId => {
            taskChecklistState[taskId][masterId] = {
                master_checklist_id: masterId,
                checklist_record_id: checklistData[masterId]?.record_id || null,
                remarks: checklistData[masterId]?.remarks || '',
                valid_until: checklistData[masterId]?.valid_until || null,
                is_saved: true,
                marked_for_delete: false
            };
        });
        
        masterIdsToDelete.forEach(masterId => {
            taskChecklistState[taskId][masterId] = {
                master_checklist_id: masterId,
                checklist_record_id: previousState[masterId]?.checklist_record_id,
                marked_for_delete: true,
                is_saved: false
            };
        });
        
        // Create hidden fields for form submission
        createChecklistHiddenFields(taskId, masterTaskId, masterIdsToSave, recordIdsToDelete, checklistData);
        
        // Update the badge
        const totalChecklists = checkboxes.length;
        updateChecklistCountBadge(taskId, masterIdsToSave.length, totalChecklists);
        
        // Update the button's data attribute
        const checklistBtn = document.querySelector(`.show-checklist-btn[data-task-id="${taskId}"]`);
        if (checklistBtn) {
            const newExistingData = {};
            masterIdsToSave.forEach(masterId => {
                newExistingData[masterId] = {
                    id: checklistData[masterId]?.record_id || null,
                    remarks: checklistData[masterId]?.remarks || '',
                    valid_until: checklistData[masterId]?.valid_until || null
                };
            });
            checklistBtn.dataset.existingChecklistData = JSON.stringify(newExistingData);
        }
        
        // Close modal
        const modalElement = document.getElementById('checklistModal');
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) modal.hide();
        
        if (recordIdsToDelete.length > 0) {
            showNotification('success', `Saved ${masterIdsToSave.length} checklist(s) and will remove ${recordIdsToDelete.length} checklist(s) on save`);
        } else {
            showNotification('success', `Saved ${masterIdsToSave.length} checklist(s)`);
        }
    }
});

// Function to create hidden fields for form submission
function createChecklistHiddenFields(taskId, masterTaskId, masterIdsToSave, recordIdsToDelete, checklistData) {
    // Find the task row
    let taskRow = null;
    const taskIdInput = document.querySelector(`input[name*="[id]"][value="${taskId}"]`);
    if (taskIdInput) {
        taskRow = taskIdInput.closest('.task-row');
    }
    
    if (!taskRow) {
        taskRow = document.querySelector(`.task-row[data-task-id="${taskId}"]`);
    }
    
    if (!taskRow) {
        console.error('Task row not found');
        return;
    }
    
    // Find or create hidden fields container
    let hiddenFieldsDiv = taskRow.querySelector('.checklist-hidden-fields');
    if (!hiddenFieldsDiv) {
        const cells = taskRow.querySelectorAll('td');
        const lastCell = cells[cells.length - 1];
        if (lastCell) {
            hiddenFieldsDiv = document.createElement('div');
            hiddenFieldsDiv.className = 'checklist-hidden-fields';
            hiddenFieldsDiv.style.display = 'none';
            lastCell.appendChild(hiddenFieldsDiv);
        }
    }
    
    if (!hiddenFieldsDiv) return;
    
    // Clear existing
    const existingInputs = hiddenFieldsDiv.querySelectorAll('input');
    existingInputs.forEach(input => input.remove());
    
    // Add hidden fields for checklists to SAVE
    masterIdsToSave.forEach((masterId, index) => {
        const existingRecordId = checklistData[masterId]?.record_id;
        const remarks = checklistData[masterId]?.remarks || '';
        const validUntil = checklistData[masterId]?.valid_until || '';
        
        if (existingRecordId) {
            // Existing checklist - update it
            const remarksInput = document.createElement('input');
            remarksInput.type = 'hidden';
            remarksInput.name = `existing_checklists[${existingRecordId}][remarks]`;
            remarksInput.value = remarks;
            hiddenFieldsDiv.appendChild(remarksInput);
            
            const validUntilInput = document.createElement('input');
            validUntilInput.type = 'hidden';
            validUntilInput.name = `existing_checklists[${existingRecordId}][valid_until]`;
            validUntilInput.value = validUntil;
            hiddenFieldsDiv.appendChild(validUntilInput);
        } else {
            // New checklist
            const masterIdInput = document.createElement('input');
            masterIdInput.type = 'hidden';
            masterIdInput.name = `new_checklists[${index}][job_master_checklist_id]`;
            masterIdInput.value = masterId;
            hiddenFieldsDiv.appendChild(masterIdInput);
            
            const taskIdInputField = document.createElement('input');
            taskIdInputField.type = 'hidden';
            taskIdInputField.name = `new_checklists[${index}][job_task_id]`;
            taskIdInputField.value = taskId;
            hiddenFieldsDiv.appendChild(taskIdInputField);
            
            const remarksInput = document.createElement('input');
            remarksInput.type = 'hidden';
            remarksInput.name = `new_checklists[${index}][remarks]`;
            remarksInput.value = remarks;
            hiddenFieldsDiv.appendChild(remarksInput);
            
            const validUntilInput = document.createElement('input');
            validUntilInput.type = 'hidden';
            validUntilInput.name = `new_checklists[${index}][valid_until]`;
            validUntilInput.value = validUntil;
            hiddenFieldsDiv.appendChild(validUntilInput);
        }
    });
    
    // Add hidden fields for checklists to DELETE
    recordIdsToDelete.forEach(recordId => {
        const deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete_checklists[]';
        deleteInput.value = recordId;
        hiddenFieldsDiv.appendChild(deleteInput);
    });
    
    console.log('Created hidden fields:', {
        toSave: masterIdsToSave.length,
        toDelete: recordIdsToDelete.length,
        deleteIds: recordIdsToDelete
    });
}

// Form submission handler
const jobForm = document.getElementById('jobForm');
if (jobForm) {
    const newForm = jobForm.cloneNode(true);
    jobForm.parentNode.replaceChild(newForm, jobForm);
    
    newForm.addEventListener('submit', function(e) {
        for (const taskId in taskChecklistState) {
            const taskState = taskChecklistState[taskId];
            const masterIdsToSave = [];
            const recordIdsToDelete = [];
            const checklistData = {};
            
            for (const masterId in taskState) {
                const checklist = taskState[masterId];
                if (checklist.marked_for_delete && checklist.checklist_record_id) {
                    recordIdsToDelete.push(checklist.checklist_record_id);
                } else if (checklist.is_saved) {
                    masterIdsToSave.push(masterId);
                    checklistData[masterId] = {
                        record_id: checklist.checklist_record_id,
                        remarks: checklist.remarks || '',
                        valid_until: checklist.valid_until || null
                    };
                }
            }
            
            if (masterIdsToSave.length > 0 || recordIdsToDelete.length > 0) {
                const checklistBtn = document.querySelector(`.show-checklist-btn[data-task-id="${taskId}"]`);
                const masterTaskId = checklistBtn ? checklistBtn.dataset.masterTaskId : '';
                createChecklistHiddenFields(taskId, masterTaskId, masterIdsToSave, recordIdsToDelete, checklistData);
            }
        }
        return true;
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

// Function to update subtask count badge
function updateSubtaskCountBadge(taskId, completedCount, totalCount) {
    const subtaskBtn = document.querySelector(`.add-subtask-from-task-btn[data-task-id="${taskId}"]`);
    if (subtaskBtn) {
        const countBadge = subtaskBtn.querySelector('.badge:not(.bg-danger)');
        if (countBadge) {
            countBadge.textContent = `${completedCount}/${totalCount}`;
        }
        
        const remaining = totalCount - completedCount;
        const warningBadge = subtaskBtn.querySelector('.badge.bg-danger');
        
        if (remaining > 0) {
            if (warningBadge) {
                warningBadge.innerHTML = `<i class="mdi mdi-alert"></i> ${remaining}`;
                warningBadge.title = `${remaining} subtask(s) pending completion`;
            } else {
                const newWarningBadge = document.createElement('span');
                newWarningBadge.className = 'badge bg-danger ms-1 warning-badge';
                newWarningBadge.title = `${remaining} subtask(s) pending completion`;
                newWarningBadge.innerHTML = `<i class="mdi mdi-alert"></i> ${remaining}`;
                subtaskBtn.appendChild(newWarningBadge);
            }
            subtaskBtn.classList.remove('btn-success');
            subtaskBtn.classList.add('btn-warning');
        } else {
            if (warningBadge) warningBadge.remove();
            subtaskBtn.classList.remove('btn-warning');
            subtaskBtn.classList.add('btn-success');
        }
    }
}

// Close any unclosed functions at the end
});
</script>
@endsection

{{-- Add CSS for highlighting --}}
<style>
    /* Form validation styles */
.task-form-field.is-invalid {
    border-color: #dc3545;
    background-color: #fff8f8;
}

.task-form-field.is-invalid:focus {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

.form-names {
    line-height: 1.3;
}

.form-names .text-danger {
    font-size: 1.2em;
    vertical-align: middle;
}

/* Warning badge animation */
.badge.bg-danger {
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
    100% {
        opacity: 1;
    }
}
    /* Checklist Button Styles */
.show-checklist-btn {
    position: relative;
    transition: all 0.2s ease;
}

.show-checklist-btn:hover {
    transform: scale(1.05);
    background-color: #0b5ed7 !important;
}

.checklist-count {
    font-size: 0.7rem;
    padding: 2px 5px;
    background-color: #f8f9fa;
    color: #212529;
}

/* Checklist Modal Styles */
#checklistModal .list-group-item {
    border-left: 3px solid #17a2b8;
    margin-bottom: 5px;
    transition: all 0.2s ease;
}

#checklistModal .list-group-item:hover {
    background-color: #f8f9fa;
    transform: translateX(5px);
}

#checklistModal .badge.bg-secondary {
    font-size: 0.75rem;
    padding: 4px 8px;
}

#checklistModal .mdi-checkbox-blank-circle-outline {
    color: #17a2b8;
    font-size: 1.1rem;
}
.new-subtask-row {
    animation: highlightRow 2s ease-in-out;
}

@keyframes highlightRow {
    0% { background-color: #fff3cd; }
    50% { background-color: #fff3cd; }
    100% { background-color: transparent; }
}

.add-subtask-from-task-btn {
    position: relative;
}

.subtask-count {
    font-size: 0.7rem;
    padding: 2px 5px;
}

.readonly-row {
    background-color: #f8f9fa;
    opacity: 0.8;
}

.readonly-row input,
.readonly-row select,
.readonly-row textarea {
    background-color: #f8f9fa !important;
    cursor: not-allowed;
}
</style>
<style>
/* Existing styles */
#validation-alert {
    border-left: 4px solid #dc3545;
    background-color: #f8d7da;
    animation: slideDown 0.3s ease-out;
}

#validation-alert .mdi {
    color: #dc3545;
}

#validation-errors {
    list-style-type: none;
    padding-left: 0;
}

#validation-errors li {
    padding: 8px 12px;
    margin-bottom: 5px;
    background-color: white;
    border-radius: 4px;
    border-left: 3px solid #dc3545;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* New styles for activity management */
#activities-table tr.readonly-row {
    background-color: #f8f9fa;
}

#activities-table tr.readonly-row td {
    background-color: #f8f9fa;
}

#activities-table tr.readonly-row input,
#activities-table tr.readonly-row select,
#activities-table tr.readonly-row textarea {
    background-color: #f8f9fa;
    cursor: not-allowed;
}

#activities-table tr td {
    vertical-align: middle;
}

#activities-table .form-control {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
}

.remove-activity-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Purchase and Invoice info styling */
.purchase-info,
.invoice-info {
    font-size: 0.8rem;
    line-height: 1.2;
}

.purchase-info small,
.invoice-info small {
    display: block;
    margin-bottom: 2px;
}

/* Scrollbar styling for activities table */
.table-responsive::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Badge styling */
.badge.bg-secondary {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}
.table td,
.table th {
    padding: 2px !important;
}
/* Custom tooltip styling */
.task-name-input {
    position: relative;
    cursor: help;
}

.task-name-input:hover::after {
    content: attr(data-fulltext);
    position: absolute;
    left: 0;
    top: 100%;
    background: #333;
    color: #fff;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 13px;
    white-space: normal;
    word-wrap: break-word;
    max-width: 400px;
    min-width: 200px;
    z-index: 10000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    margin-top: 5px;
    line-height: 1.4;
    pointer-events: none;
    animation: fadeIn 0.2s ease;
}

/* Add arrow */
.task-name-input:hover::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 100%;
    margin-top: -5px;
    border-width: 5px;
    border-style: solid;
    border-color: transparent transparent #333 transparent;
    transform: rotate(180deg);
    z-index: 10001;
    pointer-events: none;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
<style>
.new-subtask-row {
    animation: highlightRow 2s ease-in-out;
}

@keyframes highlightRow {
    0% { background-color: #fff3cd; }
    50% { background-color: #fff3cd; }
    100% { background-color: transparent; }
}

.add-subtask-from-task-btn {
    position: relative;
}

.subtask-count {
    font-size: 0.7rem;
    padding: 2px 5px;
}

.readonly-row {
    background-color: #f8f9fa;
    opacity: 0.8;
}

.readonly-row input,
.readonly-row select,
.readonly-row textarea {
    background-color: #f8f9fa !important;
    cursor: not-allowed;
}

.task-group-header {
    background-color: #e9ecef !important;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

.d-flex.gap-1 {
    gap: 0.25rem !important;
}

/* Status badge styles */
.badge.bg-success {
    background-color: #28a745 !important;
}

.badge.bg-warning {
    background-color: #ffc107 !important;
    color: #212529 !important;
}

.badge.bg-secondary {
    background-color: #6c757d !important;
}

/* Button states */
.btn-success {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-danger {
    background-color: #dc3545;
    border-color: #dc3545;
}

.btn-info {
    background-color: #17a2b8;
    border-color: #17a2b8;
    color: white;
}

.btn-warning {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #212529;
}

.btn-warning:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

/* Checklist state indicator */
.checklist-hidden-fields {
    display: none;
}

.task-row {
    position: relative;
}

.task-row.has-checklists::after {
    content: "✓";
    position: absolute;
    top: 5px;
    right: 5px;
    color: green;
    font-size: 12px;
    background: white;
    border-radius: 50%;
    width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid green;
}
/* Required field styles */
.form-label .text-danger {
    font-size: 1.2em;
    font-weight: bold;
    animation: pulse-required 1s ease-in-out 3;
}

@keyframes pulse-required {
    0% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.7;
        transform: scale(1.2);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}

/* Form names container */
.form-names {
    background-color: #f8f9fa;
    padding: 4px 6px;
    border-radius: 4px;
    margin-top: 4px;
    border-left: 3px solid #17a2b8;
}

.form-names div {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Required badge in forms button */
.badge.bg-danger {
    animation: pulse-warning 1s infinite;
}

@keyframes pulse-warning {
    0% {
        opacity: 0.8;
        transform: scale(1);
    }
    50% {
        opacity: 1;
        transform: scale(1.05);
    }
    100% {
        opacity: 0.8;
        transform: scale(1);
    }
}

/* Required field indicator in modal */
.text-danger.ms-1 {
    font-size: 1.1rem;
    font-weight: bold;
    vertical-align: middle;
}
/* Reports Modal Styles */
#reports-list .list-group-item {
    cursor: pointer;
    transition: all 0.2s ease;
}

#reports-list .list-group-item:hover {
    background-color: #e9ecef;
    transform: translateX(5px);
}

#reports-list .list-group-item.active {
    background-color: #007bff;
    border-color: #007bff;
}

#report-content {
    font-size: 14px;
    line-height: 1.6;
}

#report-content .report-header {
    border-bottom: 2px solid #dee2e6;
}

#report-content .report-body {
    white-space: pre-wrap;
}

/* Print styles */
@media print {
    .modal {
        position: absolute;
        left: 0;
        top: 0;
        margin: 0;
        padding: 0;
        width: 100%;
    }
    
    .modal-dialog {
        max-width: 100%;
        margin: 0;
    }
    
    .modal-content {
        border: none;
        box-shadow: none;
    }
    
    .modal-header,
    .modal-footer {
        display: none;
    }

    
}
/* Balance count display with exclamation warning */
.badge.bg-danger {
    animation: pulse-warning 1s infinite;
}

.badge.bg-warning-text {
    background-color: #ffc107;
    color: #212529;
}

.warning-badge {
    animation: pulse-warning 1s infinite;
    cursor: help;
}

@keyframes pulse-warning {
    0% {
        opacity: 0.8;
        transform: scale(1);
    }
    50% {
        opacity: 1;
        transform: scale(1.1);
    }
    100% {
        opacity: 0.8;
        transform: scale(1);
    }
}

/* Tooltip for warning */
.warning-badge[title] {
    border-bottom: 1px dotted #ffc107;
}
/* Add to your style section */
#activities-table textarea {
    resize: vertical;
    min-height: 38px;
    max-height: 38px;
}
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.pulse-badge {
    animation: pulse 1s ease-in-out infinite;
}

.alert-sm {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}
/* Alert Button Styles */
.task-alert-btn {
    flex-shrink: 0;
    padding: 0.25rem 0.5rem;
    animation: pulse-alert 1.5s infinite;
}

.task-alert-btn .badge {
    font-size: 0.6rem;
    padding: 2px 6px;
}

@keyframes pulse-alert {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4);
    }
    70% {
        box-shadow: 0 0 0 8px rgba(220, 53, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

/* Make alert button visible and prominent */
.task-alert-btn:hover {
    transform: scale(1.05);
    background-color: #c82333 !important;
}
</style>