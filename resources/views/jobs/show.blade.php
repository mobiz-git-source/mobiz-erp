@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
    use Illuminate\Support\Facades\Storage;
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Job Details - {{ $job->job_number }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
          <div class="col-md-12 text-right mb-3">
            <a href="{{ route('jobs.index') }}" class="btn btn-secondary">
              <i class="mdi mdi-arrow-left"></i> Back
            </a>
          </div>

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          {{-- Job Information Card --}}
          <div class="card mb-4 shadow-sm">
            <div class="card-body">
              <h5 class="fw-bold mb-3 text-primary">
                <i class="mdi mdi-information-outline"></i> Job Information
              </h5>
              <div class="row">
                <div class="col-md-6">
                  <table class="table table-borderless">
                    <tr>
                      <th width="150">Job Number:</th>
                      <td><strong>{{ $job->job_number }}</strong></td>
                    </tr>
                    <tr>
                      <th>Customer:</th>
                      <td>{{ $job->customer->name ?? '-' }}</td>
                    </tr>
                   
                  </table>
                </div>
                <div class="col-md-6">
                  <table class="table table-borderless">
                    <tr>
                      <th>Assigned Type:</th>
                      <td>
                        <span >
                          {{ $job->assigned_type ?? '-' }}
                        </span>
                      </td>
                    </tr>
                   
                    <tr>
                      <th>Fast Track:</th>
                      <td>{{ $job->fast_track ? 'Yes' : 'No' }}</td>
                    </tr>
                  </table>
                </div>
              </div>
              
              @if($job->remarks)
                <div class="mt-2 p-2 bg-light rounded">
                  <strong>Remarks:</strong> {{ $job->remarks }}
                </div>
              @endif
            </div>
          </div>

          {{-- Job Details - Tabs --}}
          <div class="card shadow-sm">
            <div class="card-body">
              <h5 class="fw-bold mb-3 text-primary">
                <i class="mdi mdi-view-list"></i> Job Activities & Tasks
              </h5>
              
              <ul class="nav nav-tabs" id="jobTabs" role="tablist">
                <li class="nav-item">
                  <a class="nav-link active" data-bs-toggle="tab" href="#tasks" role="tab">
                    <i class="mdi mdi-checkbox-marked-circle-outline"></i> Tasks
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#subtasks" role="tab">
                    <i class="mdi mdi-format-list-bulleted"></i> Sub Tasks
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#activities" role="tab">
                    <i class="mdi mdi-playlist-play"></i> Activities
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#documents" role="tab">
                    <i class="mdi mdi-file-document"></i> Documents
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" data-bs-toggle="tab" href="#logs" role="tab">
                    <i class="mdi mdi-history"></i> Logs
                  </a>
                </li>
              </ul>

              <div class="tab-content mt-3">
                {{-- ==================== TASKS TAB ==================== --}}
                <div class="tab-pane fade show active" id="tasks" role="tabpanel">
                  @php $hasTasks = false; $activityCounter = 0; @endphp
                  
                  @if($job->activities && $job->activities->count() > 0)
                    @foreach($job->activities as $activity)
                      @php 
                        $activityCounter++;
                        $masterTasks = $activity->tasks ?? collect([]);
                        $hasActivityTasks = $masterTasks->count() > 0;
                        
                        $jobDetail = $activity->jobDetail;
                        $jobMasterName = $jobDetail && $jobDetail->jobMaster ? $jobDetail->jobMaster->name : 'N/A';
                        $trademarkName = $jobDetail && $jobDetail->trademark ? $jobDetail->trademark->trademark : 'N/A';
                        $className = $jobDetail && $jobDetail->class ? $jobDetail->class->name : 'N/A';
                        $countryName = $jobDetail && $jobDetail->country ? $jobDetail->country->name : 'N/A';
                        
                        // Build task data for modals
                        $taskDataForModal = [];
                        foreach($masterTasks as $task) {
                            $taskDataForModal[] = [
                                'id' => $task->id,
                                'name' => $task->task_name,
                                'status' => $task->status,
                                'assigned_to' => $task->assigned_to,
                                'assigned_user' => $task->assignedUser ? $task->assignedUser->name : 'Not Assigned',
                                'start_date' => $task->start_date ? \Carbon\Carbon::parse($task->start_date)->format('d-m-Y H:i') : '-',
                                'end_date' => $task->end_date ? \Carbon\Carbon::parse($task->end_date)->format('d-m-Y H:i') : '-',
                                'expected_end_date' => $task->expected_end_date ? \Carbon\Carbon::parse($task->expected_end_date)->format('d-m-Y H:i') : 'Not set',
                                'subtask_count' => $task->subTasks ? $task->subTasks->count() : 0,
                                'subtask_completed' => $task->subTasks ? $task->subTasks->where('status', 'Completed')->count() : 0,
                                'checklist_count' => $task->checklists ? $task->checklists->count() : 0,
                                'checklist_completed' => $task->checklists ? $task->checklists->where('status', 'Completed')->count() : 0,
                                'form_count' => \App\Models\JobTaskFormResponse::where('job_task_id', $task->id)->count(),
                                'report_count' => \App\Models\JobTaskReport::where('task_id', $task->id)->where('job_id', $job->id)->count()
                            ];
                        }
                      @endphp
                      
                      @if($hasActivityTasks)
                        @php $hasTasks = true; @endphp
                        <div class="mb-4 border p-3 rounded bg-light">
                          <div class="row mb-3">
                            <div class="col-md-12">
                              <div class="d-flex flex-wrap gap-3 align-items-center">
                                <h6 class="text-primary mb-0">
                                  Activity #{{ $activityCounter }}: {{ $activity->product->name ?? $activity->name ?? 'N/A' }}
                                </h6>
                                <span class="badge bg-secondary text-white">
                                  <i class="mdi mdi-briefcase-outline"></i>
                                  <strong>Job Master:</strong> {{ $jobMasterName }}
                                </span>
                                <span class="badge bg-secondary text-white">
                                  <i class="mdi mdi-trademark"></i>
                                  <strong>Trademark:</strong> {{ $trademarkName }}
                                </span>
                                <span class="badge bg-secondary text-white">
                                  <i class="mdi mdi-book-open-outline"></i>
                                  <strong>Class:</strong> {{ $className }}
                                </span>
                                <span class="badge bg-secondary text-white">
                                  <i class="mdi mdi-map-marker-outline"></i>
                                  <strong>Country:</strong> {{ $countryName }}
                                </span>
                              </div>
                            </div>
                          </div>
                          
                          <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                              <thead class="table-light">
                                <tr>
                                  <th width="50">#</th>
                                  <th width="250">Task Name</th>
                                  <th width="200">Assigned User</th>
                                  <th width="180">Expected End Date</th>
                                  <th width="100">Status</th>
                                  <th width="180">Start Date/Time</th>
                                  <th width="180">End Date/Time</th>
                                  <th width="120">Sub Tasks</th>
                                  <th width="120">Checklist</th>
                                  <th width="150">Forms</th>
                                  <th width="120">Reports</th>
                                </tr>
                              </thead>
                              <tbody>
                                @foreach($masterTasks->sortBy('sequence') as $taskIndex => $task)
                                  @php
                                    $subtaskCount = $task->subTasks ? $task->subTasks->count() : 0;
                                    $completedSubtasks = $task->subTasks ? $task->subTasks->where('status', 'Completed')->count() : 0;
                                    $checklistCount = $task->checklists ? $task->checklists->count() : 0;
                                    $completedChecklists = $task->checklists ? $task->checklists->where('status', 'Completed')->count() : 0;
                                    $formCount = \App\Models\JobTaskFormResponse::where('job_task_id', $task->id)->count();
                                    $requiredForms = \App\Models\JobMasterTaskForm::where('task_id', $task->job_master_activity_task_id)
                                      ->where('active', 1)
                                      ->where('required', 1)
                                      ->get();
                                    $requiredCount = $requiredForms->count();
                                    $allFilled = $requiredCount > 0 && $formCount >= $requiredCount;
                                    $reportCount = \App\Models\JobTaskReport::where('task_id', $task->job_master_activity_task_id)
        ->where('job_id', $job->id)
        ->count();
                                  @endphp
                                  <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                      <strong>{{ $task->task_name ?? 'N/A' }}</strong>
                                      @if($task->allow_without_complete)
                                        <span class="badge bg-info ms-1">Skippable</span>
                                      @endif
                                    </td>
                                    <td>
                                      @if($task->assignedUser)
                                        <span class="badge bg-info">{{ $task->assignedUser->name }}</span>
                                      @else
                                        <span class="text-muted">Not Assigned</span>
                                      @endif
                                    </td>
                                    <td>
                                      @if($task->expected_end_date)
                                        <span class="badge bg-warning text-dark">
                                          {{ \Carbon\Carbon::parse($task->expected_end_date)->format('d-m-Y H:i') }}
                                        </span>
                                      @else
                                        <span class="text-muted">Not set</span>
                                      @endif
                                    </td>
                                    <td>
                                      <span class="badge 
                                        {{ $task->status == 'Completed' ? 'bg-success' : 
                                           ($task->status == 'In Progress' ? 'bg-warning' : 
                                           ($task->status == 'Skipped' ? 'bg-primary' : 'bg-secondary')) }}">
                                        {{ $task->status ?? 'Pending' }}
                                      </span>
                                    </td>
                                    <td>
                                      {{ $task->start_date ? \Carbon\Carbon::parse($task->start_date)->format('d-m-Y H:i') : '-' }}
                                    </td>
                                    <td>
                                      {{ $task->end_date ? \Carbon\Carbon::parse($task->end_date)->format('d-m-Y H:i') : '-' }}
                                    </td>
                                    <td class="text-center">
                                      @if($subtaskCount > 0)
                                        <button type="button" 
                                                class="btn btn-sm {{ $completedSubtasks == $subtaskCount ? 'btn-success' : 'btn-warning' }} view-subtasks-btn"
                                                data-task-id="{{ $task->id }}"
                                                data-task-name="{{ $task->task_name }}"
                                                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                                                title="View Sub Tasks">
                                          <i class="mdi mdi-format-list-bulleted"></i>
                                          <span class="badge bg-light text-dark ms-1">{{ $completedSubtasks }}/{{ $subtaskCount }}</span>
                                        </button>
                                      @else
                                        <span class="text-muted">-</span>
                                      @endif
                                    </td>
                                    <td class="text-center">
                                      @if($checklistCount > 0)
                                        <button type="button" 
                                                class="btn btn-sm {{ $completedChecklists == $checklistCount ? 'btn-success' : 'btn-warning' }} view-checklist-btn"
                                                data-task-id="{{ $task->id }}"
                                                data-task-name="{{ $task->task_name }}"
                                                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                                                title="View Checklists">
                                          <i class="mdi mdi-format-list-checkbox"></i>
                                          <span class="badge bg-light text-dark ms-1">{{ $completedChecklists }}/{{ $checklistCount }}</span>
                                        </button>
                                      @else
                                        <span class="text-muted">-</span>
                                      @endif
                                    </td>
                                    <td class="text-center">
                                      @if($requiredCount > 0)
                                        <button type="button" 
                                                class="btn btn-sm {{ $allFilled ? 'btn-success' : 'btn-warning' }} view-forms-btn"
                                                data-task-id="{{ $task->id }}"
                                                data-task-name="{{ $task->task_name }}"
                                                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                                                title="View Forms">
                                          <i class="mdi mdi-form-select"></i>
                                          <span class="badge bg-light text-dark ms-1">{{ $formCount }}/{{ $requiredCount }}</span>
                                        </button>
                                      @else
                                        <span class="text-muted">-</span>
                                      @endif
                                    </td>
                                    <td class="text-center">
                                      @if($reportCount > 0)
                                        <button type="button" 
                                                class="btn btn-sm btn-info view-reports-btn"
                                                data-task-id="{{ $task->id }}"
                                                data-task-name="{{ $task->task_name }}"
                                                data-activity-name="{{ $activity->product->name ?? $activity->name ?? 'N/A' }}"
                                                title="View Reports">
                                          <i class="mdi mdi-file-document"></i>
                                          <span class="badge bg-light text-dark ms-1">{{ $reportCount }}</span>
                                        </button>
                                      @else
                                        <span class="text-muted">-</span>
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
                      <i class="mdi mdi-alert-circle"></i> No tasks found for this job.
                    </div>
                  @endif
                </div>

             {{-- ==================== SUB TASKS TAB ==================== --}}
<div class="tab-pane fade" id="subtasks" role="tabpanel">
  @php $hasSubtasks = false; @endphp
  
  @if($job->activities && $job->activities->count() > 0)
    @foreach($job->activities as $activity)
      @php
        $jobDetail = $activity->jobDetail;
        $jobMasterName = $jobDetail && $jobDetail->jobMaster ? $jobDetail->jobMaster->name : 'N/A';
        $trademarkName = $jobDetail && $jobDetail->trademark ? $jobDetail->trademark->trademark : 'N/A';
      @endphp
      
      @foreach($activity->tasks as $task)
        @php
          // Eager load master subtasks for this task
          $subtasks = $task->subTasks()->with('masterSubtask')->get();
          $hasSubtasksForTask = $subtasks->count() > 0;
        @endphp
        
        @if($hasSubtasksForTask)
          @php $hasSubtasks = true; @endphp
          <div class="mb-4 border p-3 rounded bg-light">
            <div class="row mb-3">
              <div class="col-md-12">
                <div class="d-flex flex-wrap gap-3 align-items-center">
                  <h6 class="text-primary mb-0">
                    Activity: {{ $activity->product->name ?? $activity->name ?? 'N/A' }} | 
                    Task: {{ $task->task_name }}
                  </h6>
                  <span class="badge bg-secondary text-white">
                    <i class="mdi mdi-briefcase-outline"></i>
                    <strong>Job Master:</strong> {{ $jobMasterName }}
                  </span>
                  <span class="badge bg-secondary text-white">
                    <i class="mdi mdi-trademark"></i>
                    <strong>Trademark:</strong> {{ $trademarkName }}
                  </span>
                </div>
              </div>
            </div>
            
            <div class="table-responsive">
              <table class="table table-bordered align-middle">
                <thead class="table-light">
                  <tr>
                    <th width="50">#</th>
                    <th width="300">Sub Task</th>
                    <th width="150">Assigned To</th>
                    <th width="100">Status</th>
                    <th width="180">Start Date/Time</th>
                    <th width="180">End Date/Time</th>
                    <th width="200">Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($subtasks as $subtaskIndex => $subtask)
                    @php
                      // ✅ FIX: Get name from master subtask
                      $subtaskDisplayName = 'N/A';
                      if ($subtask->masterSubtask) {
                          $subtaskDisplayName = $subtask->masterSubtask->name ?? 'N/A';
                      } elseif (!empty($subtask->name) && $subtask->name != 'Untitled Subtask') {
                          $subtaskDisplayName = $subtask->name;
                      } elseif (!empty($subtask->subtask_name)) {
                          $subtaskDisplayName = $subtask->subtask_name;
                      }
                    @endphp
                    <tr>
                      <td>{{ $loop->iteration }}</td>
                      <td>
                        <strong>{{ $subtaskDisplayName }}</strong>
                        @if(!$subtask->masterSubtask)
                          <span class="badge bg-warning ms-1" title="Not linked to master subtask">⚠️</span>
                        @endif
                      </td>
                      <td>
                        @if($subtask->assignedUser)
                          <span class="badge bg-info">{{ $subtask->assignedUser->name }}</span>
                        @else
                          <span class="text-muted">Not Assigned</span>
                        @endif
                      </td>
                      <td>
                        <span class="badge 
                          {{ $subtask->status == 'Completed' ? 'bg-success' : 
                             ($subtask->status == 'In Progress' ? 'bg-warning' : 'bg-secondary') }}">
                          {{ $subtask->status ?? 'Pending' }}
                        </span>
                      </td>
                      <td>{{ $subtask->start_date ? \Carbon\Carbon::parse($subtask->start_date)->format('d-m-Y H:i') : '-' }}</td>
                      <td>{{ $subtask->end_date ? \Carbon\Carbon::parse($subtask->end_date)->format('d-m-Y H:i') : '-' }}</td>
                      <td>{{ $subtask->remarks ?? '-' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endif
      @endforeach
    @endforeach
  @endif
  
  @if(!$hasSubtasks)
    <div class="alert alert-info">
      <i class="mdi mdi-information"></i> No sub-tasks found for this job.
    </div>
  @endif
</div>

                {{-- ==================== ACTIVITIES TAB ==================== --}}
                <div class="tab-pane fade" id="activities" role="tabpanel">
                  @if($job->activities && $job->activities->count() > 0)
                    <div class="table-responsive">
                      <table class="table table-bordered align-middle">
                        <thead class="table-light">
                          <tr>
                            <th width="50">#</th>
                            <th>Activity</th>
                            <th>Currency</th>
                            <th>Cost</th>
                            <th>Invoice Amount</th>
                            <th>Tax Type</th>
                            <th>Tax Amount</th>
                            <th>Total Amount</th>
                            <th>Purchase</th>
                            <th>Invoice</th>
                            <th>Remarks</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach($job->activities as $activityIndex => $activity)
                            @php
                              $productTaxPercentage = $activity->product && $activity->product->taxx
                                ? ($activity->product->taxx->percentage ?? 0)
                                : 0;
                              $vatType = $activity->vat_type ?? ($productTaxPercentage > 0 ? 'vat' : 'no_vat');
                            @endphp
                            <tr>
                              <td>{{ $loop->iteration }}</td>
                              <td>
                                <strong>{{ $activity->product->name ?? $activity->name ?? 'N/A' }}</strong>
                              </td>
                              <td>{{ $activity->currency->code ?? 'N/A' }}</td>
                              <td>{{ $activity->cost ?? '0.00' }}</td>
                              <td>{{ $activity->invoice_amount ?? '0.00' }}</td>
                              <td>
                                @if($vatType == 'no_vat')
                                  <span class="badge bg-secondary">No VAT</span>
                                @else
                                  <span class="badge bg-success">VAT</span>
                                @endif
                              </td>
                              <td>{{ $activity->final_tax ?? 0 }}</td>
                              <td>{{ $activity->total_amount ?? ($activity->invoice_amount + ($activity->final_tax ?? 0)) }}</td>
                              <td>
                                @if($activity->purchase_id)
                                  <span class="badge bg-success">Yes</span>
                                @else
                                  <span class="text-muted">No</span>
                                @endif
                              </td>
                              <td>
                                @if($activity->invoice_id)
                                  <span class="badge bg-success">Yes</span>
                                @else
                                  <span class="text-muted">No</span>
                                @endif
                              </td>
                              <td>{{ $activity->remarks }}</td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  @else
                    <div class="alert alert-warning">
                      <i class="mdi mdi-alert-circle"></i> No activities found for this job.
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
                        <div class="mb-4 border p-3 rounded bg-light">
                          <h6 class="text-primary mb-3">
                            Activity: {{ $activity->product->name ?? $activity->name ?? 'N/A' }}
                          </h6>
                          
                          <table class="table table-bordered">
                            <thead class="table-light">
                              <tr>
                                <th>#</th>
                                <th>Document Type</th>
                                <th>Document Name</th>
                                <th>File</th>
                                <th>Remarks</th>
                              </tr>
                            </thead>
                            <tbody>
                              @foreach($activity->documents as $docIndex => $doc)
                                <tr>
                                  <td>{{ $loop->iteration }}</td>
                                  <td>{{ $doc->document_type ?? '-' }}</td>
                                  <td>{{ $doc->document_name ?? '-' }}</td>
                                  <td>
                                    @if($doc->file_path)
                                      <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="btn btn-sm btn-primary">
                                        <i class="mdi mdi-file-pdf-box"></i> View
                                      </a>
                                    @else
                                      <span class="text-muted">No file</span>
                                    @endif
                                  </td>
                                  <td>{{ $doc->remarks ?? '-' }}</td>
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
                      <i class="mdi mdi-information"></i> No documents uploaded for this job.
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
                        <div class="mb-4 border p-3 rounded bg-light">
                          <h6 class="text-primary mb-3">
                            Activity: {{ $activity->product->name ?? $activity->name ?? 'N/A' }}
                          </h6>
                          
                          <div class="table-responsive">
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
                                @foreach($activity->logs as $log)
                                  <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                      <span class="badge 
                                        {{ $log->status == 'Completed' ? 'bg-success' : 
                                           ($log->status == 'In Progress' ? 'bg-warning' : 'bg-secondary') }}">
                                        {{ $log->status }}
                                      </span>
                                    </td>
                                    <td>{{ $log->remarks ?? '-' }}</td>
                                    <td>{{ $log->user->name ?? 'N/A' }}</td>
                                    <td>{{ $log->log_date ? \Carbon\Carbon::parse($log->log_date)->format('d-m-Y H:i') : '-' }}</td>
                                  </tr>
                                @endforeach
                              </tbody>
                            </table>
                          </div>
                        </div>
                      @endif
                    @endforeach
                  @endif
                  
                  @if(!$hasLogs)
                    <div class="alert alert-info">
                      <i class="mdi mdi-information"></i> No logs found for this job.
                    </div>
                  @endif
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

{{-- ==================== MODALS ==================== --}}

{{-- Sub Tasks Modal --}}
<div class="modal fade" id="subtasksModal" tabindex="-1" aria-labelledby="subtasksModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="subtasksModalLabel">Sub Tasks</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="subtasksModalBody">
        <div class="mb-3">
          <strong>Task:</strong> <span id="modal-subtask-task-name"></span>
          <input type="hidden" id="modal-subtask-task-id" value="">
        </div>
        <hr>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th>Sub Task Name</th>
                <th>Assigned To</th>
                <th>Status</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Remarks</th>
              </tr>
            </thead>
            <tbody id="subtasks-modal-items">
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

{{-- Checklists Modal --}}
<div class="modal fade" id="checklistModal" tabindex="-1" aria-labelledby="checklistModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="checklistModalLabel">Checklists</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="checklistModalBody">
        <div class="mb-3">
          <strong>Task:</strong> <span id="modal-checklist-task-name"></span>
          <input type="hidden" id="modal-checklist-task-id" value="">
        </div>
        <hr>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th>Checklist Name</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Valid Until</th>
              </tr>
            </thead>
            <tbody id="checklist-modal-items">
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

{{-- Forms Modal --}}
<div class="modal fade" id="formsModal" tabindex="-1" aria-labelledby="formsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formsModalLabel">Task Forms</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="formsModalBody">
        <div class="mb-3">
          <strong>Task:</strong> <span id="modal-forms-task-name"></span>
          <input type="hidden" id="modal-forms-task-id" value="">
        </div>
        <hr>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th>Form Name</th>
                <th>Required</th>
                <th>Response</th>
                <th>Alert</th>
              </tr>
            </thead>
            <tbody id="forms-modal-items">
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

{{-- Reports Modal --}}
<div class="modal fade" id="reportsModal" tabindex="-1" aria-labelledby="reportsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="reportsModalLabel">Task Reports</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="reportsModalBody">
        <div class="mb-3">
          <strong>Task:</strong> <span id="modal-reports-task-name"></span>
          <input type="hidden" id="modal-reports-task-id" value="">
        </div>
        <hr>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead class="table-light">
              <tr>
                <th width="50">#</th>
                <th>Report Name</th>
                <th width="120">Status</th>
              </tr>
            </thead>
            <tbody id="reports-modal-items">
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<style>
/* Tab styles */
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

.nav-tabs .nav-link:hover {
  border-color: #e9ecef #e9ecef #dee2e6;
}

.tab-content {
  border: 1px solid #dee2e6;
  border-top: none;
  padding: 20px;
  background-color: #fff;
  border-radius: 0 0 .25rem .25rem;
}

.tab-pane {
  display: none;
}

.tab-pane.active {
  display: block;
}

.card {
  border-radius: 8px;
  overflow: hidden;
}

.card-body {
  padding: 1.5rem;
}

.table th {
  font-weight: 600;
  color: #495057;
}

.table-borderless th {
  width: 150px;
}

.badge {
  font-weight: 500;
  padding: 4px 10px;
}

.d-flex.flex-wrap {
  gap: 0.5rem;
}

/* Modal styles */
.modal-dialog {
  max-width: 90%;
}

.modal-content {
  border-radius: 8px;
}

.list-group-item {
  cursor: pointer;
  transition: all 0.2s ease;
}

.list-group-item:hover {
  background-color: #e9ecef;
  transform: translateX(5px);
}

.list-group-item.active {
  background-color: #007bff;
  border-color: #007bff;
  color: white;
}

#report-content {
  font-size: 14px;
  line-height: 1.6;
}

#report-content .report-header {
  border-bottom: 2px solid #dee2e6;
}

@media (max-width: 768px) {
  .table-responsive {
    overflow-x: auto;
  }
}
</style>

@section('script')
<script>
const BASE_URL = '{{ url("") }}';
const JOB_ID = {{ $job->id }};

// ==================== VIEW SUBTASKS ====================
document.addEventListener('click', function(e) {
    const subtaskBtn = e.target.closest('.view-subtasks-btn');
    
    if (subtaskBtn) {
        e.preventDefault();
        
        const taskId = subtaskBtn.dataset.taskId;
        const taskName = subtaskBtn.dataset.taskName;
        const activityName = subtaskBtn.dataset.activityName;
        
        document.getElementById('modal-subtask-task-name').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-subtask-task-id').value = taskId;
        
        // Fetch subtasks via AJAX
        fetch(`${BASE_URL}/jobs/${JOB_ID}/tasks/${taskId}/subtasks`)
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('subtasks-modal-items');
                if (data.success && data.subtasks && data.subtasks.length > 0) {
                    let html = '';
                    data.subtasks.forEach((subtask, index) => {
                        const statusClass = subtask.status === 'Completed' ? 'bg-success' :
                                          (subtask.status === 'In Progress' ? 'bg-warning' : 'bg-secondary');
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${subtask.subtask_name || subtask.name || 'N/A'}</td>
                                <td>${subtask.assigned_user || 'Not Assigned'}</td>
                                <td><span class="badge ${statusClass}">${subtask.status || 'Pending'}</span></td>
                                <td>${subtask.start_date || '-'}</td>
                                <td>${subtask.end_date || '-'}</td>
                                <td>${subtask.remarks || '-'}</td>
                            </tr>
                        `;
                    });
                    tbody.innerHTML = html;
                } else {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center">No subtasks found for this task.</td></tr>`;
                }
                
                const modal = new bootstrap.Modal(document.getElementById('subtasksModal'));
                modal.show();
            })
            .catch(error => {
                console.error('Error fetching subtasks:', error);
                showNotification('error', 'Failed to load subtasks');
            });
    }
});

// ==================== VIEW CHECKLISTS ====================
document.addEventListener('click', function(e) {
    const checklistBtn = e.target.closest('.view-checklist-btn');
    
    if (checklistBtn) {
        e.preventDefault();
        
        const taskId = checklistBtn.dataset.taskId;
        const taskName = checklistBtn.dataset.taskName;
        const activityName = checklistBtn.dataset.activityName;
        
        document.getElementById('modal-checklist-task-name').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-checklist-task-id').value = taskId;
        
        // Fetch checklists via AJAX
        fetch(`${BASE_URL}/jobs/${JOB_ID}/tasks/${taskId}/checklists`)
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('checklist-modal-items');
                if (data.success && data.checklists && data.checklists.length > 0) {
                    let html = '';
                    data.checklists.forEach((checklist, index) => {
                        const statusClass = checklist.status === 'Completed' ? 'bg-success' :
                                          (checklist.status === 'In Progress' ? 'bg-warning' : 'bg-secondary');
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${checklist.checklist_name || checklist.name || 'N/A'}</td>
                                <td><span class="badge ${statusClass}">${checklist.status || 'Pending'}</span></td>
                                <td>${checklist.remarks || '-'}</td>
                                <td>${checklist.valid_until || '-'}</td>
                            </tr>
                        `;
                    });
                    tbody.innerHTML = html;
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center">No checklists found for this task.</td></tr>`;
                }
                
                const modal = new bootstrap.Modal(document.getElementById('checklistModal'));
                modal.show();
            })
            .catch(error => {
                console.error('Error fetching checklists:', error);
                showNotification('error', 'Failed to load checklists');
            });
    }
});

// ==================== VIEW FORMS ====================
document.addEventListener('click', function(e) {
    const formsBtn = e.target.closest('.view-forms-btn');
    
    if (formsBtn) {
        e.preventDefault();
        
        const taskId = formsBtn.dataset.taskId;
        const taskName = formsBtn.dataset.taskName;
        const activityName = formsBtn.dataset.activityName;
        
        document.getElementById('modal-forms-task-name').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-forms-task-id').value = taskId;
        
        // Fetch forms via AJAX
        fetch(`${BASE_URL}/jobs/${JOB_ID}/tasks/${taskId}/forms`)
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('forms-modal-items');
                if (data.success && data.forms && data.forms.length > 0) {
                    let html = '';
                    data.forms.forEach((form, index) => {
                        const requiredBadge = form.required ? '<span class="badge bg-danger">Required</span>' : '<span class="badge bg-secondary">Optional</span>';
                        const alertBadge = form.alert_triggered ? '<span class="badge bg-warning"><i class="mdi mdi-alert"></i> Alert</span>' : '';
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${form.field_name || 'N/A'}</td>
                                <td>${requiredBadge}</td>
                                <td>${form.response_value || 'Not filled'}</td>
                                <td>${alertBadge}</td>
                            </tr>
                        `;
                    });
                    tbody.innerHTML = html;
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center">No forms found for this task.</td></tr>`;
                }
                
                const modal = new bootstrap.Modal(document.getElementById('formsModal'));
                modal.show();
            })
            .catch(error => {
                console.error('Error fetching forms:', error);
                showNotification('error', 'Failed to load forms');
            });
    }
});

// ==================== VIEW REPORTS ====================
document.addEventListener('click', function(e) {
    const reportsBtn = e.target.closest('.view-reports-btn');
    
    if (reportsBtn) {
        e.preventDefault();
        
        const taskId = reportsBtn.dataset.taskId;
        const taskName = reportsBtn.dataset.taskName;
        const activityName = reportsBtn.dataset.activityName;
        
        document.getElementById('modal-reports-task-name').textContent = `${activityName} - ${taskName}`;
        document.getElementById('modal-reports-task-id').value = taskId;
        
        // Show loading state
        const tbody = document.getElementById('reports-modal-items');
        tbody.innerHTML = '<tr><td colspan="3" class="text-center"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading reports...</td></tr>';
        
        // Fetch reports via AJAX
        fetch(`${BASE_URL}/jobs/${JOB_ID}/tasks/${taskId}/reports`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.reports && data.reports.length > 0) {
                    let html = '';
                    data.reports.forEach((report, index) => {
                        const statusBadge = report.status === 'Completed' ? 'bg-success' : 
                                           (report.status === 'In Progress' ? 'bg-warning' : 'bg-secondary');
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>
                                    <i class="mdi mdi-file-document-outline me-2 text-primary"></i>
                                    <strong>${report.report_name || report.name || 'Report'}</strong>
                                    ${report.required ? '<span class="badge bg-danger ms-2">Required</span>' : ''}
                                </td>
                                <td>
                                    <span class="badge ${statusBadge}">
                                        ${report.status || 'Pending'}
                                    </span>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.innerHTML = html;
                } else {
                    tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No reports available for this task.</td></tr>`;
                }
            })
            .catch(error => {
                console.error('Error fetching reports:', error);
                tbody.innerHTML = `<tr><td colspan="3" class="text-center text-danger">Failed to load reports.</td></tr>`;
            });
        
        const modal = new bootstrap.Modal(document.getElementById('reportsModal'));
        modal.show();
    }
});

// ==================== GENERATE PDF ====================
document.addEventListener('click', function(e) {
    const generateBtn = e.target.closest('#generateReportBtn');
    
    if (generateBtn && generateBtn.style.display !== 'none') {
        e.preventDefault();
        
        const reportName = generateBtn.getAttribute('data-report-name') || 'Report';
        let reportContent = generateBtn.getAttribute('data-report-content') || '';
        const taskName = document.getElementById('modal-reports-task-name')?.textContent || 'Task Report';
        
        // Decode HTML entities
        const textarea = document.createElement('textarea');
        textarea.innerHTML = reportContent;
        reportContent = textarea.value;
        
        // Create print window
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>${reportName}</title>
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
                        body { margin: 20px; }
                        .no-print { display: none; }
                    }
                </style>
            </head>
            <body>
                <div class="report-header">
                    <div class="report-title">${reportName}</div>
                    <div class="task-info">Task: ${taskName}</div>
                    <div class="task-info">Generated: ${new Date().toLocaleString()}</div>
                </div>
                <div class="report-content">${reportContent}</div>
                <div class="no-print" style="text-align:center;margin-top:30px;">
                    <button onclick="window.print()" style="padding:10px 20px;font-size:14px;">Print Report</button>
                </div>
                <script>
                    window.onload = function() {
                        setTimeout(function() { window.print(); }, 500);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
});

// ==================== HELPER FUNCTIONS ====================
function showNotification(type, message) {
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
    
    let headerColor = type === 'success' ? '#28a745' : '#dc3545';
    alertBox.innerHTML = `
        <div style="background: ${headerColor}; padding: 15px 20px; color: white;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">${type === 'success' ? '✓' : '✗'}</span>
                <span style="font-size: 16px; font-weight: 500;">${type.charAt(0).toUpperCase() + type.slice(1)}</span>
            </div>
        </div>
        <div style="padding: 20px;">
            <p style="margin: 0 0 20px 0; font-size: 14px;">${message}</p>
            <button class="custom-alert-ok-btn" style="background: ${headerColor}; color: white; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer;">OK</button>
        </div>
    `;
    
    overlay.appendChild(alertBox);
    document.body.appendChild(overlay);
    
    alertBox.querySelector('.custom-alert-ok-btn').addEventListener('click', () => {
        overlay.remove();
    });
    
    setTimeout(() => {
        if (document.body.contains(overlay)) overlay.remove();
    }, 5000);
}
</script>
@endsection
@endsection