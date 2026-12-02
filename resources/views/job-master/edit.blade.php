@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
  .required:after { content:" *"; color: red; }
  .sub-section { margin-top: 30px; border-top: 2px solid #eee; padding-top: 20px; }
  .heading-section {
    background: #f1f5fb;
    padding: 10px 15px;
    border-left: 5px solid #007bff;
    border-radius: 4px;
    margin-bottom: 20px;
  }
  .activity-item {
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
  }
  .remove-btn, .remove-activity, .remove-doc {
    color: #fff;
    background: #dc3545;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
  }
  .add-doc, #add-activity { border-radius: 4px; }
  textarea { resize: vertical; }
  .card-body {
    background: #fff;
    border-radius: 8px;
    padding: 30px;
  }
  .doc-item {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 15px;
    margin-bottom: 10px;
  }
  /* Select2 height fix */
.select2-container .select2-selection--single {
    height: 45px !important;
    display: flex;
    align-items: center;
}

.select2-selection__rendered {
    line-height: 45px !important;
}

.select2-selection__arrow {
    height: 45px !important;
}
 .modal-custom-xl {
        max-width: 80%;
        width: 80%;
    }

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Job Master</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('job-master.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          {{-- HEADER --}}
          <div class="d-flex justify-content-between align-items-center mb-4">
            
            
          </div>

          {{-- ERROR MESSAGES --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          {{-- FORM --}}
          <form id="jobForm" class="form-sample" action="{{ route('job-master.update', $job->id) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- JOB MASTER SECTION --}}
            <div class="heading-section">
              <h5>Job Master Details</h5>
            </div>

            <div class="row">
              <div class="col-md-12 mb-3">
                <label class="required">Job Name</label>
                <input type="text" name="job_name" class="form-control" value="{{ old('job_name', $job->name) }}" required>
              </div>

              <div class="col-md-12 mb-3">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $job->description) }}</textarea>
              </div>
               <div class="col-md-6 mb-3">
                <label class="required">Status</label>
                <select name="status" class="form-control">
                  <option value="1" {{ $job->active ? 'selected' : '' }}>Active</option>
                  <option value="0" {{ !$job->active ? 'selected' : '' }}>Inactive</option>
                </select>
              </div>
            </div>

            {{-- JOB ACTIVITIES SECTION --}}
            <div class="sub-section">
              <div class="heading-section">
                <h5>Job Activities</h5>
              </div>

              <div id="activity-section">
                @foreach($job->activities as $aIndex => $activity)
                    <input type="hidden" name="activities[{{ $aIndex }}][id]" value="{{ $activity->id }}">

                <div class="activity-item" data-activity-index="{{ $aIndex }}">
                  <div class="row">
                    <div class="col-md-6 mb-3">
                      <label class="required">Activity Name</label>
<select name="activities[{{ $aIndex }}][name]"
        class="form-control select2-activity"
        required>
    <option value="">Select Activity</option>
    @foreach($serviceProducts as $product)
        <option value="{{ $product->id }}"
            {{ (int)$activity->name === (int)$product->id ? 'selected' : '' }}>
            {{ $product->name }}
        </option>
    @endforeach
</select>

                    </div>
                  <div class="col-md-6 mb-3">
    <label class="required">Activity Group</label>
    <select name="activities[{{ $aIndex }}][group_id]"
            class="form-control select2-activity"
            required>
        <option value="">Select Activity Group</option>
        @foreach($activityGroups as $group)
            <option value="{{ $group->id }}"
                {{ (int)($activity->group_id ?? 0) === (int)$group->id ? 'selected' : '' }}>
                {{ $group->name }}
            </option>
        @endforeach
    </select>
</div>


                   
                   
                  
                   

                    <div class="col-md-2 mb-3">
                      <label>Status</label>
                      <select name="activities[{{ $aIndex }}][active]" class="form-control">
                        <option value="1" {{ $activity->active ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ !$activity->active ? 'selected' : '' }}>Inactive</option>
                      </select>
                    </div>
                    <div class="col-md-4 mb-3">
                      <label>Invoice Description</label>
                      <textarea name="activities[{{ $aIndex }}][prerequisites]" class="form-control" rows="1">{{ $activity->prerequisites }}</textarea>
                    </div>
                     <div class="col-md-2 mb-3">
                      <label class="required">Is Skippable</label>
                      <select name="activities[{{ $aIndex }}][is_skippable]" class="form-control">
                        <option value="0" {{ !$activity->is_skippable ? 'selected' : '' }}>No</option>
                        <option value="1" {{ $activity->is_skippable ? 'selected' : '' }}>Yes</option>
                      </select>                    </div>
                     <div class="col-md-2 mb-3">
                      <label class="required">Sequence</label>
                     <input type="number" name="activities[{{ $aIndex }}][sequence]" class="form-control" rows="1" placeholder="Enter Sequence" required value="{{ $activity->sequence }}" step="any">
                    </div>
                    <div class="col-md-2 mb-3">
                          <label class="required">Include in Quotation</label>
                          <select name="activities[{{ $aIndex }}][include_in_quotation]" class="form-control include_in_quotation">
                           <option value="1" {{ $activity->include_in_quotation ? 'selected' : '' }}>Yes</option>
                           <option value="0" {{ !$activity->include_in_quotation ? 'selected' : '' }}>No</option>
                        
       
      </select>
                        </div>
                  </div>

                  {{-- DOCUMENT SECTION --}}
                  <div class="col-md-12 mt-3">
                    <div class="heading-section">
                      <h6>Documents for this Activity</h6>
                    </div>

                    <div class="docs-section">
                      @foreach($activity->documents as $dIndex => $doc)
                      <div class="doc-item">
                        <div class="row align-items-center">
                          <div class="col-md-6 mb-2">
                            <label class="">Document Name</label>
                            <input type="text" name="activities[{{ $aIndex }}][documents][{{ $dIndex }}][document_name]" 
                                   class="form-control document-name" 
                                   value="{{ $doc->document_name }}" >
                          </div>
                          <div class="col-md-4 mb-2">
                            <label class="">Mandatory</label>
                            <select name="activities[{{ $aIndex }}][documents][{{ $dIndex }}][mandatory]" 
                                    class="form-control document-mandatory">
                              <option value="Yes" {{ $doc->mandatory ? 'selected' : '' }}>Yes</option>
                              <option value="No" {{ !$doc->mandatory ? 'selected' : '' }}>No</option>
                            </select>
                          </div>
                          <div class="col-md-2 mb-2">
                            <button type="button" class="remove-doc btn btn-danger btn-sm">Remove</button>
                          </div>
                        </div>
                      </div>
                      @endforeach
                      <button type="button" class="btn btn-success btn-sm add-doc">+ Add Document</button>
                    </div>
                  </div>
{{-- TASK SECTION --}}
<!-- TASK SECTION -->
<div class="col-md-12 mt-3">
  <div class="heading-section">
    <h6>Tasks for this Activity</h6>
  </div>

  <div class="tasks-section">
    @php
      // Sort tasks by sequence before displaying
      $sortedTasks = $activity->tasks->sortBy('sequence');
    @endphp

    <!-- Labels (only once) -->
    <div class="row font-weight-bold mb-1">
      <div class="col-md-4">Task Name</div>
      <div class="col-md-2">Department</div>
      <div class="col-md-1">Seq</div>
      <div class="col-md-1">Is Skippable</div>
      <div class="col-md-1">Allow Without Completion</div>
      <div class="col-md-1">Status</div>
      <div class="col-md-2">Actions</div>
    </div>

    <!-- Task Rows -->
    @foreach($sortedTasks as $tIndex => $task)
    <div class="task-item mb-2" data-task-id="{{ $task->id }}">
      <div class="row align-items-center">
        <!-- Task Name -->
        <div class="col-md-4">
          <input type="hidden" 
                 name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][id]" 
                 value="{{ $task->id }}">
          <input type="text"
                 name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][task_name]"
                 class="form-control task-name"
                 value="{{ $task->task_name }}"
                 placeholder="Enter Task Name">
        </div>
        
        <!-- Department Dropdown -->
        <div class="col-md-2">
          <select name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][department_id]" 
                  class="form-control department-select">
            <option value="">Select Department</option>
            @foreach($departments as $department)
              <option value="{{ $department->id }}" 
                {{ (int)($task->department_id ?? 0) === (int)$department->id ? 'selected' : '' }}>
                {{ $department->name }}
              </option>
            @endforeach
          </select>
        </div>
        
        <!-- Sequence -->
        <div class="col-md-1">
          <input type="number"
                 name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][sequence]"
                 class="form-control sequence"
                 value="{{ $task->sequence }}"
                 placeholder="Seq"
                 min="1">
        </div>
        
        <!-- Is Skippable -->
        <div class="col-md-1">
          <select name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][is_skippable]" 
                  class="form-control is-skippable">
            <option value="0" {{ !$task->is_skippable ? 'selected' : '' }}>No</option>
            <option value="1" {{ $task->is_skippable ? 'selected' : '' }}>Yes</option>
          </select>
        </div>
        
        <!-- Allow Without Completion -->
        <div class="col-md-1">
          <select name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][allow_without_complete]" 
                  class="form-control allow-without-complete">
            <option value="0" {{ !$task->allow_without_complete ? 'selected' : '' }}>No</option>
            <option value="1" {{ $task->allow_without_complete ? 'selected' : '' }}>Yes</option>
          </select>
        </div>
        
        <!-- Status -->
        <div class="col-md-1">
          <select name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][active]" 
                  class="form-control task-status">
            <option value="1" {{ $task->active ? 'selected' : '' }}>Active</option>
            <option value="0" {{ !$task->active ? 'selected' : '' }}>Inactive</option>
          </select>
        </div>
        
        <!-- Actions -->
        <div class="col-md-2">
          <div class="row">
            <div class="col-md-6 pr-1">
              <button type="button" class="btn btn-info btn-sm task-detail-btn w-100">Details</button>
            </div>
            <div class="col-md-6 pl-1">
              @if($tIndex === 0)
                <button type="button" class="remove-task btn btn-danger btn-sm w-100" 
                        title="Remove Task" {{ $sortedTasks->count() <= 1 ? 'disabled' : '' }}>
                  X
                </button>
              @else
                <button type="button" class="remove-task btn btn-danger btn-sm w-100" title="Remove Task">
                  X
                </button>
              @endif
            </div>
          </div>
        </div>
      </div>
      
      {{-- STORE EXISTING DATA WITH IDs FOR SUBTASKS AND CHECKLISTS --}}
      @php
        $existingSubtasks = $task->subtasks()->orderBy('sequence')->get();
        $existingChecklists = $task->checklists()->orderBy('sequence')->get();
        $existingTaskForms = $task->taskForms()->orderBy('sequence')->get();
        $existingReports = $task->reports()->orderBy('sequence')->get();
      @endphp

      {{-- Store subtasks with IDs --}}
      @if($existingSubtasks->count() > 0)
        @php
          $subtasksData = $existingSubtasks->map(function($st) {
              return [
                  'id' => $st->id,
                  'name' => $st->name, 
                  'sequence' => $st->sequence
              ];
          });
        @endphp
        <input type="hidden" 
               name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][subtasks]" 
               value='{{ json_encode($subtasksData) }}'>
      @endif

      {{-- Store checklists with IDs --}}
      @if($existingChecklists->count() > 0)
        @php
          $checklistsData = $existingChecklists->map(function($cl) {
              return [
                  'id' => $cl->id,
                  'name' => $cl->name, 
                  'sequence' => $cl->sequence,
                  'validity_required' => $cl->validity_required ? 'Yes' : 'No',
              ];
          });
        @endphp
        <input type="hidden" 
               name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][checklists]" 
               value='{{ json_encode($checklistsData) }}'>
      @endif

      {{-- Store task forms with IDs --}}
      @if($existingTaskForms->count() > 0)
        @php
          $taskFormsData = $existingTaskForms->map(function($tf) {
              // Parse options if stored as JSON
              $optionsValue = '';
              if ($tf->options) {
                  if (is_string($tf->options)) {
                      $decoded = json_decode($tf->options, true);
                      if (is_array($decoded)) {
                          $optionsValue = implode(', ', $decoded);
                      } else {
                          $optionsValue = $tf->options;
                      }
                  } elseif (is_array($tf->options)) {
                      $optionsValue = implode(', ', $tf->options);
                  }
              }
              
              return [
                  'id' => $tf->id,
                  'field_name' => $tf->field_name,
                  'field_type' => $tf->field_type,
                  'options' => $optionsValue,
                  'required' => $tf->required ? 'Yes' : 'No',
                  'sequence' => $tf->sequence,
                   'alert_required' => $tf->alert_required ? 'Yes' : 'No',  // ✅ ADD THIS
            'alert_value' => $tf->alert_value ?? ''  
              ];
          });
        @endphp
        <input type="hidden" 
               name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][task_forms]" 
               value='{{ json_encode($taskFormsData) }}'>
      @endif

      {{-- Store reports with IDs --}}
      @if($existingReports->count() > 0)
        @php
          $reportsData = $existingReports->map(function($rp) {
              return [
                  'id' => $rp->id,
                  'report_id' => $rp->report_id,
                  'sequence' => $rp->sequence
              ];
          });
        @endphp
        <input type="hidden" 
               name="activities[{{ $aIndex }}][tasks][{{ $tIndex }}][reports]" 
               value='{{ json_encode($reportsData) }}'>
      @endif
    </div>
    @endforeach

    <button type="button" class="btn btn-success btn-sm add-task">+ Add Task</button>
  </div>
</div>
<!-- ///////////////////////////////////// -->

                  <div class="text-end mt-3">
                    <button type="button" class="remove-activity btn btn-danger btn-sm">Remove Activity</button>
                  </div>
                </div>
                @endforeach
              </div>

              <button type="button" class="btn btn-primary btn-sm mt-2" id="add-activity">+ Add Activity</button>
            </div>

            {{-- SUBMIT --}}
            <div class="submitbutton mt-4">
              <button type="submit" class="btn btn-primary">Update <i class="fas fa-save ms-1"></i></button>
            </div>

          </form>
          <!-- Task Detail Modal -->
 <!-- Task Detail Modal -->
<div class="modal fade" id="taskDetailModal" tabindex="-1" role="dialog" aria-labelledby="taskDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-custom-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="taskDetailModalLabel">Task Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="current-activity-idx" value="">
        <input type="hidden" id="current-task-idx" value="">
        
        <!-- Display Task Name -->
        <div class="alert alert-info mb-4">
          <strong>Task Name:</strong> <span id="modal-task-name"></span>
        </div>
        
        <!-- Subtask Section -->
        <div class="mb-4">
          <div class="heading-section d-flex justify-content-between align-items-center">
            <h6>Subtasks</h6>
            <button type="button" class="btn btn-primary btn-sm" id="add-subtask-btn">+ Add Subtask</button>
          </div>
          <div class="row font-weight-bold mb-2 mt-2">
            <div class="col-md-5">Subtask Name</div>
            <div class="col-md-5">Sequence</div>
            <div class="col-md-2">Action</div>
          </div>
          <div id="subtasks-container"></div>
        </div>

        <!-- Checklist Section -->
        <div class="mb-4">
          <div class="heading-section d-flex justify-content-between align-items-center">
            <h6>Checklist</h6>
            <button type="button" class="btn btn-primary btn-sm" id="add-checklist-btn">+ Add Checklist Item</button>
          </div>
          <div class="row font-weight-bold mb-2 mt-2">
  <div class="col-md-4">Checklist Name</div>
  <div class="col-md-3">Sequence</div>
  <div class="col-md-3">Validity Required</div>
  <div class="col-md-2">Action</div>
</div>
          <div id="checklist-container"></div>

        </div>

        <!-- Task Form Section -->
        <div class="mb-4">
          <div class="heading-section d-flex justify-content-between align-items-center">
            <h6>Task Form Fields</h6>
            <button type="button" class="btn btn-primary btn-sm" id="add-task-form-field">+ Add Form Field</button>
          </div>
          <div class="row font-weight-bold mb-2 mt-2">
            <div class="col-md-2">Field Name</div>
            <div class="col-md-2">Field Type</div>
            <div class="col-md-2">Options</div>
            <div class="col-md-1">Required</div>
            <div class="col-md-1">Sequence</div>
            <div class="col-md-1">Is Alert Required</div>
<div class="col-md-2">Alert Value</div>
            <div class="col-md-1">Action</div>
          </div>
          <div id="task-form-container"></div>
        </div>

        <!-- NEW: Reports Section -->
        <div>
          <div class="heading-section d-flex justify-content-between align-items-center">
            <h6>Reports</h6>
            <button type="button" class="btn btn-primary btn-sm" id="add-report-btn">+ Add Report</button>
          </div>
          <div class="row font-weight-bold mb-2 mt-2">
            <div class="col-md-8">Report Name</div>
            <div class="col-md-3">Sequence</div>
            <div class="col-md-1">Action</div>
          </div>
          <div id="reports-container">
            <!-- Report items will be added here -->
          </div>
        </div>
      </div>
      <div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>       
 <button type="button" class="btn btn-primary" id="save-task-details">Save Details</button>
      </div>
    </div>
  </div>
</div>
    <!--  -->
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')

<script>
$(document).ready(function() {
  // Initialize Select2 for existing activity dropdowns
  $('.select2-activity').select2({
    placeholder: "Search ",
    allowClear: true,
    width: '100%',
    theme: 'bootstrap'
  });
  
  // Initialize activity counter
  let activityCounter = {{ count($job->activities) }};

  // Add new activity
  document.getElementById('add-activity').addEventListener('click', function () {
    const activitySection = document.getElementById('activity-section');
    const firstActivity = activitySection.querySelector('.activity-item');
    if (!firstActivity) return;

    const newActivity = firstActivity.cloneNode(true);
    const newIndex = activityCounter++;

    // Remove old select2 containers
    newActivity.querySelectorAll('.select2-container').forEach(el => el.remove());

    // Update name attributes
    newActivity.querySelectorAll('input, textarea, select').forEach(el => {
      const name = el.getAttribute('name');
      if (name) {
        el.setAttribute(
          'name',
          name.replace(/activities\[\d+\]/, `activities[${newIndex}]`)
        );
      }
    });

    // Clear values
    newActivity.querySelectorAll('input[type="text"]:not(.document-name):not(.task-name)').forEach(el => el.value = '');
    newActivity.querySelectorAll('input[type="number"]').forEach(el => {
      if (el.classList.contains('sequence') && el.name.includes('[sequence]')) {
        // Set default sequence to 1 for new activities
        el.value = 1;
      } else {
        el.value = '';
      }
    });
    newActivity.querySelectorAll('textarea').forEach(el => el.value = '');
    
    // Reset selects
    newActivity.querySelectorAll('select').forEach(el => {
      if (el.name.includes('[name]') || el.name.includes('[group_id]')) {
        el.selectedIndex = 0;
      } else if (el.name.includes('[requires_approval]') || 
                el.name.includes('[payment_required]') || 
                el.name.includes('[active]')) {
        el.value = '1';
      } else if (el.name.includes('[mandatory]')) {
        el.value = 'Yes';
      } else {
        el.selectedIndex = 0;
      }
    });

    // Documents reset - keep only one empty document
    const docs = newActivity.querySelectorAll('.doc-item');
    docs.forEach((doc, i) => i > 0 && doc.remove());
    if (docs.length > 0) {
      docs[0].querySelector('input').value = '';
      docs[0].querySelector('select').value = 'Yes';
    }

    // Tasks reset - remove all task rows for new activity (tasks are optional)
    const tasks = newActivity.querySelectorAll('.task-item');
    tasks.forEach(task => task.remove());
    
    // Add one empty task row (optional)
  const tasksSection = newActivity.querySelector('.tasks-section');
if (tasksSection) {
  const addTaskBtn = tasksSection.querySelector('.add-task');
  if (addTaskBtn) {
    // Generate department options for dropdown
    let departmentOptions = '<option value="">Select Department</option>';
    
    // Get departments from PHP variable (passed to view)
    @php
      $deptOptions = '';
      foreach($departments as $dept) {
          $deptOptions .= '<option value="'.$dept->id.'">'.$dept->name.'</option>';
      }
    @endphp
    
    // If departments are available in JavaScript, use them
    if (typeof window.departments !== 'undefined' && window.departments.length > 0) {
      window.departments.forEach(function(dept) {
        departmentOptions += `<option value="${dept.id}">${dept.name}</option>`;
      });
    } else {
      // Fallback to PHP generated options
      departmentOptions = '<?php echo $deptOptions; ?>';
      // Add the default "Select Department" option if not already included
      if (!departmentOptions.includes('Select Department')) {
        departmentOptions = '<option value="">Select Department</option>' + departmentOptions;
      }
    }
    
    const emptyTaskHtml = `
      <div class="task-item mb-2">
        <div class="row align-items-center">
          <!-- Task Name - col-md-4 -->
          <div class="col-md-4">
            <input type="hidden"
              name="activities[${newIndex}][tasks][0][id]"
              value="">
            <input type="text"
              name="activities[${newIndex}][tasks][0][task_name]"
              class="form-control task-name"
              placeholder="Enter Task Name">
          </div>
          
          <!-- Department - col-md-2 -->
          <div class="col-md-2">
            <select name="activities[${newIndex}][tasks][0][department_id]" 
                    class="form-control department-select">
              ${departmentOptions}
            </select>
          </div>
          
          <!-- Sequence - col-md-1 -->
          <div class="col-md-1">
            <input type="number"
              name="activities[${newIndex}][tasks][0][sequence]"
              class="form-control sequence"
              value="1"
              placeholder="Seq"
              min="1">
          </div>
          
          <!-- Is Skippable - col-md-1 -->
          <div class="col-md-1">
            <select name="activities[${newIndex}][tasks][0][is_skippable]" 
                    class="form-control is-skippable">
              <option value="0" selected>No</option>
              <option value="1">Yes</option>
            </select>
          </div>
          
          <!-- Allow Without Completion - col-md-1 -->
          <div class="col-md-1">
            <select name="activities[${newIndex}][tasks][0][allow_without_complete]" 
                    class="form-control allow-without-complete">
              <option value="0" selected>No</option>
              <option value="1">Yes</option>
            </select>
          </div>
          
          <!-- Status - col-md-1 -->
          <div class="col-md-1">
            <select name="activities[${newIndex}][tasks][0][active]" 
                    class="form-control task-status">
              <option value="1" selected>Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
          
          <!-- Actions - col-md-2 -->
          <div class="col-md-2">
            <div class="row">
              <div class="col-md-6 pr-1">
                <button type="button" class="btn btn-info btn-sm task-detail-btn w-100">Details</button>
              </div>
              <div class="col-md-6 pl-1">
                <button type="button" class="remove-task btn btn-danger btn-sm w-100" disabled>X</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;
    addTaskBtn.insertAdjacentHTML('beforebegin', emptyTaskHtml);
  }
}

    newActivity.setAttribute('data-activity-index', newIndex);
    activitySection.appendChild(newActivity);

    // Re-init Select2
    $(newActivity).find('.select2-activity').select2({
      placeholder: "Search ",
      allowClear: true,
      width: '100%',
      theme: 'bootstrap'
    });
  });

  // Remove activity - UPDATED FIX
  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-activity')) {
      const activityItem = e.target.closest('.activity-item');
      const allActivities = document.querySelectorAll('.activity-item');
      
      if (allActivities.length > 1) {
        // Before removing, clear all form fields to prevent validation errors
        activityItem.querySelectorAll('input, select, textarea').forEach(el => {
          if (el.name) {
            // Remove the element from DOM but keep it as hidden input with empty value
            // This is better than removing completely because it maintains array structure
            if (el.type !== 'hidden') {
              el.value = '';
              el.removeAttribute('required');
            }
          }
        });
        
        // Now remove the activity item from DOM
        activityItem.remove();
        
        // Reindex all remaining activities to maintain sequential array indices
        reindexActivities();
      } else {
        alert('At least one activity is required.');
      }
    }
  });

  // Function to reindex activities after removal
  function reindexActivities() {
    const activities = document.querySelectorAll('.activity-item');
    activities.forEach((activity, newIndex) => {
      // Update data-activity-index
      activity.setAttribute('data-activity-index', newIndex);
      
      // Update all form field names
      activity.querySelectorAll('input, select, textarea').forEach(el => {
        const name = el.getAttribute('name');
        if (name) {
          // Match activities[oldIndex] and replace with activities[newIndex]
          const newName = name.replace(/activities\[\d+\]/, `activities[${newIndex}]`);
          el.setAttribute('name', newName);
        }
      });
      
      // Also update document and task indices
      const docs = activity.querySelectorAll('.doc-item');
      docs.forEach((doc, docIndex) => {
        doc.querySelectorAll('input, select').forEach(el => {
          const name = el.getAttribute('name');
          if (name && name.includes('documents')) {
            const newName = name.replace(/documents\]\[\d+\]/, `documents][${docIndex}]`);
            el.setAttribute('name', newName);
          }
        });
      });
      
      const tasks = activity.querySelectorAll('.task-item');
      tasks.forEach((task, taskIndex) => {
        task.querySelectorAll('input, select').forEach(el => {
          const name = el.getAttribute('name');
          if (name && name.includes('tasks')) {
            const newName = name.replace(/tasks\]\[\d+\]/, `tasks][${taskIndex}]`);
            el.setAttribute('name', newName);
          }
        });
      });
    });
    
    // Update activity counter to match new count
    activityCounter = activities.length;
  }

  // Add document to activity
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('add-doc')) {
    const docsSection = e.target.closest('.docs-section');
    const activityItem = e.target.closest('.activity-item');
    const activityIndex = activityItem.getAttribute('data-activity-index');
    const existingDocs = docsSection.querySelectorAll('.doc-item');
    const docIndex = existingDocs.length;

    let newDoc;

    // ✅ If document exists → clone
    if (existingDocs.length > 0) {
      newDoc = existingDocs[0].cloneNode(true);

      newDoc.querySelector('input').value = '';
      newDoc.querySelector('select').value = 'Yes';
    } 
    // ✅ If NO document exists → create fresh
    else {
      newDoc = document.createElement('div');
      newDoc.className = 'doc-item mb-2';

      newDoc.innerHTML = `
        <div class="row">
          <div class="col-md-6">
            <input type="text" 
              name="activities[${activityIndex}][documents][${docIndex}][name]" 
              class="form-control document-name"
              placeholder="Enter Document Name">
          </div>
          <div class="col-md-4">
            <select name="activities[${activityIndex}][documents][${docIndex}][mandatory]" 
              class="form-control document-mandatory">
              <option value="Yes">Yes</option>
              <option value="No" selected>No</option>
            </select>
          </div>
          <div class="col-md-2">
            <button type="button" class="remove-doc btn btn-danger btn-sm">X</button>
          </div>
        </div>
      `;
    }

    // ✅ Update names
    newDoc.querySelectorAll('input, select').forEach(element => {
      const name = element.getAttribute('name');
      if (name) {
        const newName = name.replace(/documents\]\[\d+\]/, `documents][${docIndex}]`);
        element.setAttribute('name', newName);
      }
    });

    docsSection.insertBefore(newDoc, e.target);
  }
});

  // Remove document
  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-doc')) {
      const docItem = e.target.closest('.doc-item');
      const docsSection = docItem.closest('.docs-section');
      const allDocs = docsSection.querySelectorAll('.doc-item');
      
      if (allDocs.length > 1) {
        docItem.remove();
        // Reindex remaining documents
        reindexDocuments(docsSection);
      } 
    }
  });

  // Reindex documents after removal
  function reindexDocuments(docsSection) {
    const activityItem = docsSection.closest('.activity-item');
    const activityIndex = activityItem.getAttribute('data-activity-index');
    const docs = docsSection.querySelectorAll('.doc-item');
    
    docs.forEach((doc, index) => {
      doc.querySelectorAll('input, select').forEach(element => {
        const name = element.getAttribute('name');
        if (name) {
          const newName = name.replace(/documents\]\[\d+\]/, `documents][${index}]`);
          element.setAttribute('name', newName);
        }
      });
    });
  }

  // Mandatory field validation
  document.addEventListener('change', function(e) {
    if (e.target.classList.contains('document-mandatory')) {
      const docItem = e.target.closest('.doc-item');
      const docNameInput = docItem.querySelector('.document-name');
      
      if (e.target.value === 'Yes') {
        docNameInput.setAttribute('required', 'required');
      } else {
        docNameInput.removeAttribute('required');
      }
    }
  });

  // Add Task
// Add Task - FIXED VERSION
// Add Task - UPDATED WITH DEPARTMENT
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('add-task')) {
        const section = e.target.closest('.tasks-section');
        const activity = e.target.closest('.activity-item');
        const aIndex = activity.getAttribute('data-activity-index');
        const count = section.querySelectorAll('.task-item').length;

        // Calculate next sequence
        let maxSequence = 0;
        section.querySelectorAll('.sequence').forEach(input => {
            const seq = parseInt(input.value) || 0;
            if (seq > maxSequence) maxSequence = seq;
        });
        const nextSequence = maxSequence + 1 || 1;

        // Generate department options
        let departmentOptions = '<option value="">Select Department</option>';
        if (window.departments) {
            window.departments.forEach(function(dept) {
                departmentOptions += `<option value="${dept.id}">${escapeHtml(dept.name)}</option>`;
            });
        } else {
            // Fallback - use PHP data
            @php
                $deptOptions = '<option value="">Select Department</option>';
                foreach($departments as $dept) {
                    $deptOptions .= '<option value="'.$dept->id.'">'.$dept->name.'</option>';
                }
            @endphp
            departmentOptions = '<?php echo $deptOptions; ?>';
        }

        // Create new task element
        const newTask = document.createElement('div');
        newTask.className = 'task-item mb-2';
        newTask.setAttribute('data-task-id', '');
        
        newTask.innerHTML = `
            <div class="row align-items-center">
                <div class="col-md-4">
                    <input type="hidden" 
                           name="activities[${aIndex}][tasks][${count}][id]" 
                           value="">
                    <input type="text"
                           name="activities[${aIndex}][tasks][${count}][task_name]"
                           class="form-control task-name"
                           placeholder="Enter Task Name">
                </div>
                <div class="col-md-2">
                    <select name="activities[${aIndex}][tasks][${count}][department_id]" 
                            class="form-control department-select">
                        ${departmentOptions}
                    </select>
                </div>
                <div class="col-md-1">
                    <input type="number"
                           name="activities[${aIndex}][tasks][${count}][sequence]"
                           class="form-control sequence"
                           value="${nextSequence}"
                           placeholder="Seq"
                           min="1">
                </div>
                <div class="col-md-1">
                    <select name="activities[${aIndex}][tasks][${count}][is_skippable]" 
                            class="form-control is-skippable">
                        <option value="0" selected>No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="activities[${aIndex}][tasks][${count}][allow_without_complete]" 
                            class="form-control allow-without-complete">
                        <option value="0" selected>No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="activities[${aIndex}][tasks][${count}][active]" 
                            class="form-control task-status">
                        <option value="1" selected>Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="row">
                        <div class="col-md-6 pr-1">
                            <button type="button" class="btn btn-info btn-sm task-detail-btn w-100">Details</button>
                        </div>
                        <div class="col-md-6 pl-1">
                            <button type="button" class="remove-task btn btn-danger btn-sm w-100" title="Remove Task">X</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Insert before the add button
        section.insertBefore(newTask, e.target);
        
        // Sort tasks by sequence
        sortTasksBySequence(section);
        
        // Initialize any necessary data for the new task
        $(newTask).data('subtasks', []);
        $(newTask).data('checklists', []);
        $(newTask).data('taskForms', []);
        $(newTask).data('reports', []);
    }
});
   

  // Remove Task
 // Remove Task - FIXED VERSION
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-task')) {
        const taskItem = e.target.closest('.task-item');
        const section = taskItem.closest('.tasks-section');
        const taskItems = section.querySelectorAll('.task-item');
        
        // Allow removal only if there's more than one task
        if (taskItems.length > 1) {
            // Check if this is the only task with a name (optional validation)
            const namedTasks = Array.from(taskItems).filter(task => {
                const taskName = task.querySelector('.task-name').value.trim();
                return taskName !== '';
            });
            
            // If removing a task that has a name and it's the only named task, warn but allow
            const currentTaskName = taskItem.querySelector('.task-name').value.trim();
            if (currentTaskName !== '' && namedTasks.length === 1) {
                if (confirm('This is the only task with content. Are you sure you want to remove it?')) {
                    taskItem.remove();
                    reorderSequences(section);
                    sortTasksBySequence(section);
                    // Reindex all tasks to ensure proper array indices
                    reindexTasksInActivity(section);
                }
            } else {
                taskItem.remove();
                reorderSequences(section);
                sortTasksBySequence(section);
                // Reindex all tasks to ensure proper array indices
                reindexTasksInActivity(section);
            }
        } else {
            alert('Cannot remove the last task. Add another task first if you want to remove this one.');
        }
    }
});

// Helper function to reindex all tasks in an activity
function reindexTasksInActivity(tasksSection) {
    const activity = tasksSection.closest('.activity-item');
    const aIndex = activity.getAttribute('data-activity-index');
    const tasks = tasksSection.querySelectorAll('.task-item');
    
    tasks.forEach((task, newIndex) => {
        // Update all name attributes with new index
        task.querySelectorAll('input, select, button').forEach(el => {
            const name = el.getAttribute('name');
            if (name && name.includes('activities[')) {
                const newName = name.replace(/tasks\]\[\d+\]/, `tasks][${newIndex}]`);
                el.setAttribute('name', newName);
            }
        });
        
        // Update data attributes
        task.setAttribute('data-task-index', newIndex);
    });
}

// At the end of your $(document).ready function, add this to initialize existing tasks
function initializeExistingTasks() {
    $('.task-item').each(function() {
        const taskElement = $(this);
        
        // Initialize data storage if not exists
        if (!taskElement.data('subtasks')) taskElement.data('subtasks', []);
        if (!taskElement.data('checklists')) taskElement.data('checklists', []);
        if (!taskElement.data('taskForms')) taskElement.data('taskForms', []);
        if (!taskElement.data('reports')) taskElement.data('reports', []);
        
        // Check if this task already has stored data from hidden inputs
        const taskIdInput = taskElement.find('input[name*="[id]"]');
        if (taskIdInput.length > 0) {
            const name = taskIdInput.attr('name');
            const matches = name.match(/activities\[(\d+)\]\[tasks\]\[(\d+)\]\[id\]/);
            if (matches) {
                const activityIdx = matches[1];
                const taskIdx = matches[2];
                
                // Check for existing data
                const subtasksInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`);
                const checklistsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`);
                const taskFormsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`);
                const reportsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`);
                
                if (subtasksInput.val()) {
                    try {
                        taskElement.data('subtasks', JSON.parse(subtasksInput.val()));
                    } catch(e) {}
                }
                if (checklistsInput.val()) {
                    try {
                        taskElement.data('checklists', JSON.parse(checklistsInput.val()));
                    } catch(e) {}
                }
                if (taskFormsInput.val()) {
                    try {
                        taskElement.data('taskForms', JSON.parse(taskFormsInput.val()));
                    } catch(e) {}
                }
                if (reportsInput.val()) {
                    try {
                        taskElement.data('reports', JSON.parse(reportsInput.val()));
                    } catch(e) {}
                }
            }
        }
    });
}

// Call this after loading existing task details
initializeExistingTasks();
  // Sort tasks by sequence
  function sortTasksBySequence(tasksSection) {
    const taskItems = Array.from(tasksSection.querySelectorAll('.task-item'));
    
    taskItems.sort((a, b) => {
      const seqA = parseInt(a.querySelector('.sequence').value) || 0;
      const seqB = parseInt(b.querySelector('.sequence').value) || 0;
      return seqA - seqB;
    });
    
    // Re-append in sorted order
    const addButton = tasksSection.querySelector('.add-task');
    taskItems.forEach(item => {
      tasksSection.insertBefore(item, addButton);
    });
  }

// Reorder sequences after removal - FIXED VERSION
function reorderSequences(tasksSection) {
    const tasks = tasksSection.querySelectorAll('.task-item');
    let sequence = 1;
    tasks.forEach((task, index) => {
        const sequenceInput = task.querySelector('.sequence');
        const taskName = task.querySelector('.task-name').value.trim();
        const activity = task.closest('.activity-item');
        const aIndex = activity.getAttribute('data-activity-index');
        
        // Update the name attribute with new index
        const nameAttributes = task.querySelectorAll('input[name*="[task_name]"], select[name*="[is_skippable]"],select[name*="[allow_without_complete]"], select[name*="[active]"], input[name*="[sequence]"], input[name*="[id]"]');
        nameAttributes.forEach(el => {
            const name = el.getAttribute('name');
            if (name) {
                const newName = name.replace(/tasks\]\[\d+\]/, `tasks][${index}]`);
                el.setAttribute('name', newName);
            }
        });
        
        // Only update sequence if task has a name or we're renumbering
        if (taskName) {
            sequenceInput.value = sequence++;
        } else {
            // For empty tasks, still assign sequence but don't increment main counter
            sequenceInput.value = sequence;
            sequence++;
        }
    });
}

  // Sort tasks when sequence changes
  document.addEventListener('change', function(e) {
    if (e.target.classList.contains('sequence')) {
      const section = e.target.closest('.tasks-section');
      sortTasksBySequence(section);
    }
  });

  // Ensure sequence is never empty
  document.addEventListener('blur', function(e) {
    if (e.target.classList.contains('sequence')) {
      if (!e.target.value || e.target.value < 1) {
        e.target.value = 1;
        const section = e.target.closest('.tasks-section');
        sortTasksBySequence(section);
      }
    }
  });

  // Clean up form data before submission to remove empty activity arrays
  document.addEventListener('submit', function(e) {
    if (e.target.id === 'jobForm') {
      // First, remove any hidden activity ID inputs that belong to removed activities
      const allActivityItems = document.querySelectorAll('.activity-item');
      const existingIndices = Array.from(allActivityItems).map(item => 
        item.getAttribute('data-activity-index')
      );
      
      // Find and remove any hidden inputs that reference non-existent activities
      document.querySelectorAll('input[type="hidden"][name^="activities["]').forEach(input => {
        const match = input.name.match(/activities\[(\d+)\]/);
        if (match) {
          const index = match[1];
          if (!existingIndices.includes(index)) {
            input.remove();
          }
        }
      });
      
      // Now validate the remaining activities
      let isValid = true;
      const errorMessages = [];
      
      // Validate activity names and sequences (required)
      document.querySelectorAll('.activity-item').forEach((activity, index) => {
        const activityName = activity.querySelector('select[name$="[name]"]');
        const activitySequence = activity.querySelector('input[name$="[sequence]"]');
        
        if (!activityName || !activityName.value) {
          errorMessages.push(`Activity #${index + 1}: Activity Name is required`);
          isValid = false;
        }
        
        if (!activitySequence || !activitySequence.value.trim() || activitySequence.value < 1) {
          errorMessages.push(`Activity #${index + 1}: Sequence is required and must be at least 1`);
          isValid = false;
        }
        
        // Tasks are optional, but if they exist, validate sequences
        const tasks = activity.querySelectorAll('.task-item');
        const taskSequences = new Set();
        
        tasks.forEach((task, taskIndex) => {
          const taskSequence = task.querySelector('.sequence');
          const taskName = task.querySelector('.task-name');
          
          // Only validate sequence if task name is provided
          if (taskName && taskName.value.trim()) {
            if (!taskSequence || !taskSequence.value.trim() || taskSequence.value < 1) {
              errorMessages.push(`Activity #${index + 1}, Task #${taskIndex + 1}: Sequence is required when Task Name is provided`);
              isValid = false;
            }
            
            // Check for duplicate sequences
            if (taskSequence && taskSequence.value.trim()) {
              if (taskSequences.has(taskSequence.value)) {
                errorMessages.push(`Activity #${index + 1}: Duplicate sequence numbers found in tasks`);
                isValid = false;
              }
              taskSequences.add(taskSequence.value);
            }
          }
          // If task name is empty, don't validate anything (task will be ignored)
        });
      });
      
      // Check document names for mandatory documents
      document.querySelectorAll('.document-mandatory').forEach(select => {
        if (select.value === 'Yes') {
          const docName = select.closest('.doc-item').querySelector('.document-name');
          if (!docName || !docName.value.trim()) {
            errorMessages.push('Document Name is required when Mandatory is set to Yes.');
            isValid = false;
          }
        }
      });
      
      if (!isValid) {
        e.preventDefault();
        alert('Please fix the following errors:\n\n' + errorMessages.join('\n'));
      }
    }
  });
});

// Initialize Select2 for new elements
$(document).on('select2:open', () => {
  document.querySelector('.select2-container--open .select2-search__field').focus();
});
</script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
  $('.select2-activity').select2({
    placeholder: "Search ",
    allowClear: true,
    width: '100%',
    theme: 'bootstrap'
  });
  
  // Task Detail Modal Functionality
  let currentTaskElement = null;

  // Helper function to escape HTML
  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Generate report options for dropdown
  function generateReportOptions(selectedReport = '') {
    let options = '<option value="">Select Report</option>';
    if (window.taskReports && window.taskReports.length > 0) {
      window.taskReports.forEach(function(report) {
        options += `<option value="${report.id}" ${selectedReport == report.id ? 'selected' : ''}>${escapeHtml(report.name)}</option>`;
      });
    }
    return options;
  }

  // Toggle options field state (always visible, but disabled for text)
  function updateOptionsFieldState(selectElement) {
    let taskFormItem = selectElement.closest('.task-form-item');
    let optionsField = taskFormItem.querySelector('.options-field');
    let optionsInput = optionsField.querySelector('input');
    
    if (selectElement.value === 'select') {
      optionsInput.disabled = false;
      optionsInput.required = true;
    } else {
      optionsInput.disabled = true;
      optionsInput.required = false;
      optionsInput.value = ''; // Clear options when switching to text
    }
  }

  // ============================================
  // SUBTASK FUNCTIONS
  // ============================================
  
  // Add subtask row with ID support
  function addSubtaskRow(id = '', name = '', sequence = '') {
    let subtaskHtml = `
      <div class="subtask-item mb-2" data-subtask-id="${escapeHtml(id)}">
        <div class="row">
          <div class="col-md-5">
            ${id ? `<input type="hidden" class="subtask-id" value="${escapeHtml(id)}">` : ''}
            <input type="text" class="form-control subtask-name" value="${escapeHtml(name)}" placeholder="Enter subtask name">
          </div>
          <div class="col-md-5">
            <input type="number" step="0.01" class="form-control subtask-sequence" value="${sequence}" placeholder="Enter sequence">
          </div>
          <div class="col-md-2">
            <button type="button" class="btn btn-danger btn-sm remove-subtask">Remove</button>
          </div>
        </div>
      </div>
    `;
    $('#subtasks-container').append(subtaskHtml);
  }

  // Load subtasks from stored data with IDs
  function loadSubtasksFromTask(taskElement) {
    $('#subtasks-container').empty();
    let storedSubtasks = taskElement.data('subtasks');
    
    if (storedSubtasks && storedSubtasks.length > 0) {
      storedSubtasks.forEach((subtask) => {
        addSubtaskRow(subtask.id || '', subtask.name, subtask.sequence);
      });
    }
  }

  // ============================================
  // CHECKLIST FUNCTIONS
  // ============================================
  
function addChecklistRow(id = '', name = '', sequence = '', validity = 'No') {
  let checklistHtml = `
    <div class="checklist-item mb-2" data-checklist-id="${escapeHtml(id)}">
      <div class="row">
        <div class="col-md-4">
          ${id ? `<input type="hidden" class="checklist-id" value="${escapeHtml(id)}">` : ''}
          <input type="text" class="form-control checklist-name" value="${escapeHtml(name)}" placeholder="Enter checklist name">
        </div>
        <div class="col-md-3">
          <input type="number" step="0.01" class="form-control checklist-sequence" value="${sequence}" placeholder="Enter sequence">
        </div>
        <div class="col-md-3">
          <select class="form-control checklist-validity">
            <option value="No" ${validity === 'No' ? 'selected' : ''}>No</option>
            <option value="Yes" ${validity === 'Yes' ? 'selected' : ''}>Yes</option>
          </select>
        </div>
        <div class="col-md-2">
          <button type="button" class="btn btn-danger btn-sm remove-checklist">Remove</button>
        </div>
      </div>
    </div>
  `;
  $('#checklist-container').append(checklistHtml);
}

  // Load checklists from stored data with IDs
  function loadChecklistsFromTask(taskElement) {
    $('#checklist-container').empty();
    let storedChecklists = taskElement.data('checklists');
    
    if (storedChecklists && storedChecklists.length > 0) {
      storedChecklists.forEach((checklist) => {
addChecklistRow(
  checklist.id || '',
  checklist.name,
  checklist.sequence,
  checklist.validity_required || 'No'
);      });
    }
  }

 // ============================================
// TASK FORM FUNCTIONS - FIXED FOR ALERT FIELDS
// ============================================

// Add task form field with ID support - Includes alert fields
function addTaskFormField(
    id = '',
    fieldName = '',
    fieldType = 'text',
    options = '',
    required = 'No',
    sequence = '',
    alertRequired = 'No',
    alertValue = ''
) {
    let isSelect = (fieldType === 'select');
    let optionsDisabled = !isSelect;
    
    // Show alert value column if alert is required
    let showAlertValue = (alertRequired === 'Yes');
    
    let formFieldHtml = `
      <div class="task-form-item mb-3" data-task-form-id="${escapeHtml(id)}">
        <div class="row align-items-center">
          <div class="col-md-2">
            ${id ? `<input type="hidden" class="task-form-id" value="${escapeHtml(id)}">` : ''}
            <input type="text" class="form-control form-field-name" value="${escapeHtml(fieldName)}" placeholder="Field Name">
          </div>
          <div class="col-md-2">
            <select class="form-control form-field-type">
              <option value="text" ${fieldType === 'text' ? 'selected' : ''}>Text</option>
              <option value="select" ${fieldType === 'select' ? 'selected' : ''}>Select</option>
            </select>
          </div>
          <div class="col-md-2 options-field">
            <input type="text" 
                   class="form-control form-field-options" 
                   value="${escapeHtml(options)}" 
                   placeholder="Options (comma separated)"
                   ${optionsDisabled ? 'disabled' : ''}>
          </div>
          <div class="col-md-1">
            <select class="form-control form-field-required">
              <option value="Yes" ${required === 'Yes' ? 'selected' : ''}>Yes</option>
              <option value="No" ${required === 'No' ? 'selected' : ''}>No</option>
            </select>
          </div>
          <div class="col-md-1">
            <input type="number" step="0.01" class="form-control form-field-sequence" value="${sequence}" placeholder="Seq">
          </div>
          <div class="col-md-1">
            <select class="form-control form-field-alert-required">
              <option value="No" ${alertRequired === 'No' ? 'selected' : ''}>No</option>
              <option value="Yes" ${alertRequired === 'Yes' ? 'selected' : ''}>Yes</option>
            </select>
          </div>
          <div class="col-md-2 alert-value-column" style="${showAlertValue ? '' : 'display:none;'}">
            <input type="text"
                   class="form-control form-field-alert-value"
                   value="${escapeHtml(alertValue)}"
                   placeholder="Alert Value">
          </div>
          <div class="col-md-1">
            <button type="button" class="btn btn-danger btn-sm remove-task-form-field"><i class="fas fa-times"></i></button>
          </div>
        </div>
      </div>
    `;
    return formFieldHtml;
}

// Load task forms from stored data with IDs - FIXED
function loadTaskFormsFromTask(taskElement) {
    $('#task-form-container').empty();
    let storedTaskForms = taskElement.data('taskForms');
    
    if (storedTaskForms && storedTaskForms.length > 0) {
        storedTaskForms.forEach((formField) => {
            // Make sure all fields are passed in the correct order
            let formFieldHtml = addTaskFormField(
                formField.id || '',                    // 1: id
                formField.field_name || '',            // 2: fieldName
                formField.field_type || 'text',        // 3: fieldType
                formField.options || '',               // 4: options
                formField.required || 'No',            // 5: required
                formField.sequence || '',              // 6: sequence
                formField.alert_required || 'No',      // 7: alertRequired ✅
                formField.alert_value || ''            // 8: alertValue ✅
            );
            $('#task-form-container').append(formFieldHtml);
        });
    }
}

 $(document).on('change', '.form-field-alert-required', function () {
    let row = $(this).closest('.task-form-item');
    let alertValueCol = row.find('.alert-value-column');
    let alertValueInput = row.find('.form-field-alert-value');

    if ($(this).val() === 'Yes') {
        alertValueCol.show();
    } else {
        alertValueCol.hide();
        alertValueInput.val('');
    }
});

// Load task forms from stored data with IDs - FIXED


  // ============================================
  // MODAL EVENT HANDLERS
  // ============================================

  // Open modal when details button clicked
  $(document).on('click', '.task-detail-btn', function() {
    currentTaskElement = $(this).closest('.task-item');
    
    // Get and display task name
    let taskName = currentTaskElement.find('.task-name').val();
    if (!taskName || taskName.trim() === '') {
      taskName = 'Unnamed Task';
    }
    $('#modal-task-name').text(taskName);
    
    // Load existing subtasks, checklists, and task forms
    loadSubtasksFromTask(currentTaskElement);
    loadChecklistsFromTask(currentTaskElement);
    loadTaskFormsFromTask(currentTaskElement);
     loadReportsFromTask(currentTaskElement);
    
    $('#taskDetailModal').modal('show');
  });

  // Add subtask button click
  $('#add-subtask-btn').click(function() {
    addSubtaskRow();
  });

  // Add checklist button click
  $('#add-checklist-btn').click(function() {
    addChecklistRow();
  });

  // Add Task Form Field button click - UPDATED
  $('#add-task-form-field').click(function() {
    let formFieldHtml = addTaskFormField();
    $('#task-form-container').append(formFieldHtml);
  });

  // ============================================
  // DYNAMIC EVENT HANDLERS
  // ============================================
  
  // Handle field type change - Options always visible, just disabled for text
  $(document).on('change', '.form-field-type', function() {
    let taskFormItem = $(this).closest('.task-form-item');
    let optionsInput = taskFormItem.find('.form-field-options');
    
    if ($(this).val() === 'select') {
      optionsInput.prop('disabled', false);
      optionsInput.prop('required', true);
    } else {
      optionsInput.prop('disabled', true);
      optionsInput.prop('required', false);
      optionsInput.val(''); // Clear options when switching to text
    }
  });

  // Remove subtask
  $(document).on('click', '.remove-subtask', function() {
    $(this).closest('.subtask-item').remove();
  });

  // Remove checklist
  $(document).on('click', '.remove-checklist', function() {
    $(this).closest('.checklist-item').remove();
  });

  // Remove task form field
  $(document).on('click', '.remove-task-form-field', function() {
    $(this).closest('.task-form-item').remove();
  });

  // ============================================
  // SAVE TASK DETAILS
  // ============================================
  
 $('#save-task-details').click(function() {
    if (!currentTaskElement) {
        alert('No task selected!');
        return;
    }

    // Collect subtasks with IDs
    let subtasks = [];
    $('.subtask-item').each(function() {
        let id = $(this).data('subtask-id') || $(this).find('.subtask-id').val() || '';
        let name = $(this).find('.subtask-name').val();
        let sequence = $(this).find('.subtask-sequence').val();

        if (name && name.trim() !== '') {
            let subtaskData = {
                name: name.trim(),
                sequence: parseFloat(sequence) || 0
            };
            if (id && id !== '') {
                subtaskData.id = id;
            }
            subtasks.push(subtaskData);
        }
    });

    // Collect checklists with IDs
    let checklists = [];
    $('.checklist-item').each(function() {
        let id = $(this).data('checklist-id') || $(this).find('.checklist-id').val() || '';
        let name = $(this).find('.checklist-name').val();
        let sequence = $(this).find('.checklist-sequence').val();
        let validity = $(this).find('.checklist-validity').val();

        if (name && name.trim() !== '') {
            let checklistData = {
                name: name.trim(),
                sequence: parseFloat(sequence) || 0,
                validity_required: validity || 'No'
            };

            if (id && id !== '') {
                checklistData.id = id;
            }

            checklists.push(checklistData);
        }
    });

    // Collect task form fields with IDs and alert fields
    let taskForms = [];
    $('.task-form-item').each(function() {
        let id = $(this).data('task-form-id') || $(this).find('.task-form-id').val() || '';
        let fieldName = $(this).find('.form-field-name').val();
        let fieldType = $(this).find('.form-field-type').val();
        let required = $(this).find('.form-field-required').val();
        let sequence = $(this).find('.form-field-sequence').val();
        let alertRequired = $(this).find('.form-field-alert-required').val();
        let alertValue = $(this).find('.form-field-alert-value').val();
        let options = $(this).find('.form-field-options').val();

        if (fieldName && fieldName.trim() !== '') {
            let formField = {
                field_name: fieldName.trim(),
                field_type: fieldType || 'text',
                required: required || 'No',
                sequence: parseFloat(sequence) || 0,
                alert_required: alertRequired || 'No',
                alert_value: alertValue || ''
            };

            if (id && id !== '') {
                formField.id = id;
            }

            // Add options only if field type is select
            if (fieldType === 'select' && options && options.trim() !== '') {
                formField.options = options.trim();
            }

            taskForms.push(formField);
        }
    });

    // Collect reports
    let reports = [];
    $('.report-item').each(function() {
        let id = $(this).data('report-id') || $(this).find('.report-id').val() || '';
        let reportId = $(this).find('.report-select').val();
        let sequence = $(this).find('.report-sequence').val();

        if (reportId && reportId !== '') {
            let reportData = {
                report_id: reportId,
                sequence: parseFloat(sequence) || 0
            };
            if (id && id !== '') {
                reportData.id = id;
            }
            reports.push(reportData);
        }
    });

    // Store data in the task item
    currentTaskElement.data('subtasks', subtasks);
    currentTaskElement.data('checklists', checklists);
    currentTaskElement.data('taskForms', taskForms);
    currentTaskElement.data('reports', reports);

    // Get the correct indices from the input names
    let taskIdInput = currentTaskElement.find('input[name*="[id]"]');
    let activityIdx = null;
    let taskIdx = null;

    if (taskIdInput.length > 0) {
        let name = taskIdInput.attr('name');
        let matches = name.match(/activities\[(\d+)\]\[tasks\]\[(\d+)\]\[id\]/);
        if (matches) {
            activityIdx = matches[1];
            taskIdx = matches[2];
        }
    }

    // Fallback to index-based if pattern not found
    if (activityIdx === null) {
        let activityItem = currentTaskElement.closest('.activity-item');
        if (activityItem.length) {
            activityIdx = activityItem.data('activity-index') || activityItem.index();
            taskIdx = currentTaskElement.index();
        } else {
            alert('Could not determine activity index!');
            return;
        }
    }

    // Remove existing hidden inputs for this task
    $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`).remove();
    $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`).remove();
    $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`).remove();
    $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`).remove();

    // Create hidden inputs if there is data
    if (subtasks.length > 0) {
        let subtasksInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]" value='${JSON.stringify(subtasks)}'>`);
        $('#jobForm').append(subtasksInput);
    }

    if (checklists.length > 0) {
        let checklistsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][checklists]" value='${JSON.stringify(checklists)}'>`);
        $('#jobForm').append(checklistsInput);
    }

    if (taskForms.length > 0) {
        let taskFormsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]" value='${JSON.stringify(taskForms)}'>`);
        $('#jobForm').append(taskFormsInput);
    }

    if (reports.length > 0) {
        let reportsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][reports]" value='${JSON.stringify(reports)}'>`);
        $('#jobForm').append(reportsInput);
    }

    // Update visual indicator
    let detailsBtn = currentTaskElement.find('.task-detail-btn');
    if (subtasks.length > 0 || checklists.length > 0 || taskForms.length > 0 || reports.length > 0) {
        detailsBtn.removeClass('btn-info').addClass('btn-success');
        detailsBtn.html('<i class="mdi mdi-check"></i> Details');
    } else {
        detailsBtn.removeClass('btn-success').addClass('btn-info');
        detailsBtn.html('Details');
    }

    // Show success message
   alert('Task details saved successfully!');

    $('#taskDetailModal').modal('hide');
});

  // ============================================
  // LOAD EXISTING DATA FROM SERVER
  // ============================================
  
function loadExistingTaskDetails() {
  $('.activity-item').each(function() {
    $(this).find('.task-item').each(function() {
      let taskElement = $(this);
      
      // Find the correct indices from the input names
      let taskIdInput = taskElement.find('input[name*="[id]"]');
      let activityIdx = null;
      let taskIdx = null;
      
      if (taskIdInput.length > 0) {
        let name = taskIdInput.attr('name');
        let matches = name.match(/activities\[(\d+)\]\[tasks\]\[(\d+)\]\[id\]/);
        if (matches) {
          activityIdx = matches[1];
          taskIdx = matches[2];
        }
      }
      
      if (activityIdx !== null && taskIdx !== null) {
        // Check if there are hidden inputs with subtasks/checklists/task_forms/reports
        let subtasksInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`);
        let checklistsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`);
        let taskFormsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`);
        let reportsInput = $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`); // Add this line
        
        let hasSubtasks = subtasksInput.length > 0 && subtasksInput.val();
        let hasChecklists = checklistsInput.length > 0 && checklistsInput.val();
        let hasTaskForms = taskFormsInput.length > 0 && taskFormsInput.val();
        let hasReports = reportsInput.length > 0 && reportsInput.val(); // Add this line
        
        if (hasSubtasks) {
          try {
            let subtasks = JSON.parse(subtasksInput.val());
            taskElement.data('subtasks', subtasks);
          } catch(e) {
            console.error('Error parsing subtasks:', e);
          }
        }
        
        if (hasChecklists) {
          try {
            let checklists = JSON.parse(checklistsInput.val());
            taskElement.data('checklists', checklists);
          } catch(e) {
            console.error('Error parsing checklists:', e);
          }
        }
        
        if (hasTaskForms) {
          try {
            let taskForms = JSON.parse(taskFormsInput.val());
            taskElement.data('taskForms', taskForms);
          } catch(e) {
            console.error('Error parsing task forms:', e);
          }
        }
        
        // Add reports loading
        if (hasReports) {
          try {
            let reports = JSON.parse(reportsInput.val());
            taskElement.data('reports', reports);
          } catch(e) {
            console.error('Error parsing reports:', e);
          }
        }
        
        // Update visual indicator
        let detailsBtn = taskElement.find('.task-detail-btn');
        let hasData = false;
        
        if (hasSubtasks) {
          let subtasks = JSON.parse(subtasksInput.val() || '[]');
          if (subtasks.length > 0) hasData = true;
        }
        if (hasChecklists) {
          let checklists = JSON.parse(checklistsInput.val() || '[]');
          if (checklists.length > 0) hasData = true;
        }
        if (hasTaskForms) {
          let taskForms = JSON.parse(taskFormsInput.val() || '[]');
          if (taskForms.length > 0) hasData = true;
        }
        if (hasReports) {
          let reports = JSON.parse(reportsInput.val() || '[]');
          if (reports.length > 0) hasData = true;
        }
        
        if (hasData) {
          detailsBtn.removeClass('btn-info').addClass('btn-success');
          detailsBtn.html('<i class="mdi mdi-check"></i> Details');
        }
      }
    });
  });
}

  // ============================================
  // TASK REPORT LOADING
  // ============================================
  
  // Load task reports from server
  function loadTaskReports() {
    $.ajax({
      url: '{{ route("get-task-reports") }}',
      type: 'GET',
      dataType: 'json',
      success: function(reports) {
        window.taskReports = reports;
        console.log('Task reports loaded:', reports);
      },
      error: function(xhr) {
        console.error('Error loading task reports:', xhr);
      }
    });
  }

  // ============================================
  // FORM SUBMISSION HANDLER
  // ============================================
  
  // Update form submission to include all data
 $('#jobForm').on('submit', function(e) {
  // Loop through all activities and tasks
  $('.activity-item').each(function() {
    $(this).find('.task-item').each(function() {
      let taskElement = $(this);
      
      // Find the correct indices
      let taskIdInput = taskElement.find('input[name*="[id]"]');
      let activityIdx = null;
      let taskIdx = null;
      
      if (taskIdInput.length > 0) {
        let name = taskIdInput.attr('name');
        let matches = name.match(/activities\[(\d+)\]\[tasks\]\[(\d+)\]\[id\]/);
        if (matches) {
          activityIdx = matches[1];
          taskIdx = matches[2];
        }
      }
      
      if (activityIdx !== null && taskIdx !== null) {
        let subtasks = taskElement.data('subtasks');
        let checklists = taskElement.data('checklists');
        let taskForms = taskElement.data('taskForms');
        let reports = taskElement.data('reports'); // Add this line
        
        // Remove existing hidden inputs
        $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`).remove();
        $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`).remove();
        $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`).remove();
        $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`).remove(); // Add this line
        
        // Add new hidden inputs if data exists
        if (subtasks && subtasks.length > 0) {
          let subtasksInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]" value='${JSON.stringify(subtasks)}'>`);
          $('#jobForm').append(subtasksInput);
        }
        
        if (checklists && checklists.length > 0) {
          let checklistsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][checklists]" value='${JSON.stringify(checklists)}'>`);
          $('#jobForm').append(checklistsInput);
        }
        
        if (taskForms && taskForms.length > 0) {
          let taskFormsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]" value='${JSON.stringify(taskForms)}'>`);
          $('#jobForm').append(taskFormsInput);
        }
        
        // Add reports hidden input
        if (reports && reports.length > 0) {
          let reportsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][reports]" value='${JSON.stringify(reports)}'>`);
          $('#jobForm').append(reportsInput);
        }
      }
    });
  });
});

  // ============================================
  // INITIALIZATION
  // ============================================
  
  // Load task reports on page load
  loadTaskReports();
  
  // Load existing task details from server
  loadExistingTaskDetails();





  // ============================================
// REPORTS FUNCTIONS
// ============================================

// Add report row
function addReportRow(id = '', reportId = '', sequence = '') {
  let reportOptions = generateReportOptions(reportId);
  
  let reportHtml = `
    <div class="report-item mb-2" data-report-id="${escapeHtml(id)}">
      <div class="row">
        <div class="col-md-8">
          ${id ? `<input type="hidden" class="report-id" value="${escapeHtml(id)}">` : ''}
          <select class="form-control report-select">
            ${reportOptions}
          </select>
        </div>
        <div class="col-md-3">
          <input type="number" step="0.01" class="form-control report-sequence" value="${sequence}" placeholder="Enter sequence">
        </div>
        <div class="col-md-1">
          <button type="button" class="btn btn-danger btn-sm remove-report">Remove</button>
        </div>
      </div>
    </div>
  `;
  $('#reports-container').append(reportHtml);
}

// Load reports from stored data with IDs
// Load reports from stored data with IDs
function loadReportsFromTask(taskElement) {
  $('#reports-container').empty();
  let storedReports = taskElement.data('reports');
  
  if (storedReports && storedReports.length > 0) {
    storedReports.forEach((report) => {
      addReportRow(report.id || '', report.report_id, report.sequence);
    });
  }
}

// Add Report button click
$('#add-report-btn').click(function() {
  addReportRow();
});

// Remove report
$(document).on('click', '.remove-report', function() {
  $(this).closest('.report-item').remove();
});
});
</script>
@endsection