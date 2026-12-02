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
      }
      .remove-btn, .remove-activity, .remove-doc {
        color: #fff;
        background: #dc3545;
        border: none;
        padding: 5px 10px;
        border-radius: 4px;
        cursor: pointer;
      }
      .add-doc, #add-activity {
        border-radius: 4px;
      }
      textarea { resize: vertical; }
      .card-body {
        background: #fff;
        border-radius: 8px;
        padding: 30px;
      }
      /* Increase Select2 height */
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
      <div class="mz-hero"><div><h1>Create Job Master</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('job-master.index')])</div></div>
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
              <form id="jobForm" class="form-sample" action="{{ route('job-master.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- JOB MASTER SECTION --}}
                <div class="heading-section">
                  <h5>Job Master Details</h5>
                </div>

                <div class="row">
                  <div class="col-md-12 mb-3">
                    <label class="required">Job Name</label>
                    <input type="text" name="job_name" class="form-control" placeholder="Enter Job Name" required>
                  </div>

                  <div class="col-md-12 mb-3">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Enter Description"></textarea>
                  </div>
                 <div class="col-md-6 mb-3">
                    <label class="required">Status</label>
                    <select name="status" class="form-control">
                      <option value="1">Active</option>
                      <option value="0">Inactive</option>
                    </select>
                  </div>
                </div>

                {{-- JOB ACTIVITY SECTION --}}
                <div class="sub-section">
                  <div class="heading-section">
                    <h5>Job Activities</h5>
                  </div>

                  <div id="activity-section"> 
                    <div class="activity-item mb-3">
                      <div class="row">
                        <div class="col-md-6 mb-3">
        <label class="required">Activity Name</label>
        <select name="activities[0][name]" class="form-control select2-activity" required>
            <option value="">Select Activity</option>
            @foreach($serviceProducts as $product)
                <option value="{{ $product->id }}">
                    {{ $product->name }} 
                </option>
            @endforeach
        </select>
    </div>
                      <div class="col-md-6 mb-3">
        <label class="required">Activity Group</label>
        <select name="activities[0][group_id]" class="form-control select2-activity" required>
            <option value="">Select Activity Group</option>
            @foreach($activityGroups as $group)
                <option value="{{ $group->id }}">
                    {{ $group->name }}
                </option>
            @endforeach
        </select>
    </div>


                       

                        <div class="col-md-2 mb-3">
                          <label>Status</label>
                          <select name="activities[0][active]" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                          </select>
                        </div>
                        <div class="col-md-4 mb-3">
                          <label>Invoice Description</label>
                          <textarea name="activities[0][prerequisites]" class="form-control" rows="1" placeholder="Enter Description"></textarea>
                        </div>
                        <div class="col-md-2 mb-3">
                          <label class="required">Sequence</label>
                        <input type="number" name="activities[0][sequence]" class="form-control" rows="1" placeholder="Enter Sequence" required step="any">
                        </div>
                        <div class="col-md-2 mb-3">
                          <label class="required">Is Skippable</label>
                          <select name="activities[0][is_skippable]" class="form-control is-skippable">
        <option value="0">No</option>
        <option value="1">Yes</option>
      </select>
                        </div>
                        <div class="col-md-2 mb-3">
                          <label class="required">Include in Quotation</label>
                          <select name="activities[0][include_in_quotation]" class="form-control include_in_quotation">
                             <option value="1">Yes</option>
                           <option value="0">No</option>
       
      </select>
                        </div>
                      </div>

                      {{-- JOB ACTIVITY DOCS --}}
                      <div class="col-md-12 mt-3">
                        <div class="heading-section">
                          <h6>Documents for this Activity</h6>
                        </div>
                        <div class="docs-section">
      <div class="doc-item mb-2">
        <div class="row align-items-center">
          
          <!-- Document Name -->
          <div class="col-md-6 mb-2">
            <label class="">Document Name</label>
            <input type="text" name="activities[0][documents][0][document_name]" class="form-control document-name" placeholder="Document Name" >
          </div>

          <!-- Mandatory -->
          <div class="col-md-4 mb-2">
            <label class="">Mandatory</label>
            <select name="activities[0][documents][0][mandatory]" class="form-control document-mandatory">
              <option value="Yes" selected>Yes</option>
              <option value="No">No</option>
            </select>
          </div>
          <!-- Remove Button -->
          <div class="col-md-2 mb-2 d-flex ">
            <button type="button" class="remove-doc btn btn-danger btn-sm">Remove</button>
          </div>

        </div>
      </div>
      <button type="button" class="btn btn-success btn-sm add-doc">+ Add Document</button>
    </div>

  <!-- ///////////////////// -->
<div class="col-md-12 mt-3">
    <div class="heading-section">
        <h6>Tasks for this Activity</h6>
    </div>

    <div class="tasks-section">
        <!-- Labels (only once) -->
        <div class="row font-weight-bold mb-2">
            <div class="col-md-4">Task Name</div>
            <div class="col-md-2">Department</div>
            <div class="col-md-1">Seq</div>
            <div class="col-md-1">Is Skippable</div>
            <div class="col-md-1">Allow Without Completion</div>
            <div class="col-md-1">Status</div>
            <div class="col-md-1">Action</div>
        </div>

        <!-- Task Rows Container -->
        <div id="task-rows-container">
            <!-- Task Row -->
           <div class="task-item mb-2">
    <div class="row align-items-center">
        <div class="col-md-4">
            <input type="text" name="activities[0][tasks][0][task_name]" class="form-control task-name" placeholder="Enter Task Name">
        </div>
       <div class="col-md-2">
    <select name="activities[0][tasks][0][department_id]" class="form-control department-select">
        <option value="">Select Department</option>
        @foreach($departments as $department)
            <option value="{{ $department->id }}">{{ $department->name }}</option>
        @endforeach
    </select>
</div>
        <div class="col-md-1">
            <input type="number" step="0.01" name="activities[0][tasks][0][sequence]" class="form-control sequence" placeholder="Seq" value="1" min="0.01">
        </div>
        <div class="col-md-1">
            <select name="activities[0][tasks][0][is_skippable]" class="form-control is-skippable">
                <option value="0">No</option>
                <option value="1">Yes</option>
            </select>
        </div>
        <div class="col-md-1">
            <select name="activities[0][tasks][0][allow_without_complete]" class="form-control allow-without-complete">
                <option value="0">No</option>
                <option value="1">Yes</option>
            </select>
        </div>
        <div class="col-md-1">
            <select name="activities[0][tasks][0][active]" class="form-control task-status">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-info btn-sm task-detail-btn" style="width: 100%;">Details</button>
        </div>
        <div class="col-md-1">
            <button type="button" class="remove-task btn btn-danger btn-sm" style="width: 100%;">✕</button>
        </div>
    </div>
</div>
        </div>

        <button type="button" class="btn btn-success btn-sm add-task">+ Add Task</button>
    </div>
</div>
    <!-- ///////////////////// -->

                      <div class="text-end mt-3">
                        <button type="button" class="remove-activity btn btn-danger btn-sm">Remove Activity</button>
                      </div>
                    </div>
                  </div>
                
                  <button type="button" class="btn btn-primary btn-sm mt-2" id="add-activity">+ Add Activity</button>
                </div>

                {{-- SUBMIT --}}
                <div class="submitbutton mt-4">
                  <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save ms-1"></i></button>
                </div>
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
              <!-- Labels for subtask - displayed only once -->
              <div class="row font-weight-bold mb-2 mt-2">
                <div class="col-md-5">Subtask Name</div>
                <div class="col-md-5">Sequence</div>
                <div class="col-md-2">Action</div>
              </div>
              <div id="subtasks-container">
                <!-- Subtask items will be added here -->
              </div>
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
              <div id="checklist-container">
                <!-- Checklist items will be added here -->
              </div>
            </div>

            <!-- NEW: Task Form Section -->
            <div>
              <div class="heading-section d-flex justify-content-between align-items-center">
                <h6>Task Form Fields</h6>
                <button type="button" class="btn btn-primary btn-sm" id="add-task-form-field">+ Add Form Field</button>
              </div>
              <!-- Labels for task form -->
              <div class="row font-weight-bold mb-2 mt-2">
                <div class="col-md-2">Field Name</div>
                <div class="col-md-2">Field Type</div>
                <div class="col-md-2 ">Options</div>
                <div class="col-md-1">Required</div>
                <div class="col-md-1">Sequence</div>
              <div class="col-md-1">Is Alert Required</div>
<div class="col-md-2">Alert Value</div>
<div class="col-md-1">Action</div>
              </div>
              <div id="task-form-container">
                <!-- Task form fields will be added here -->
              </div>
               <div>
          <div class="heading-section d-flex justify-content-between align-items-center">
            <h6>Reports</h6>
            <button type="button" class="btn btn-primary btn-sm" id="add-report-btn">+ Add Report</button>
          </div>
          <!-- Labels for reports -->
          <div class="row font-weight-bold mb-2 mt-2">
            <div class="col-md-5">Report Name</div>
            <div class="col-md-3">Sequence</div>
            <div class="col-md-1">Action</div>
          </div>
          <div id="reports-container">
            <!-- Report items will be added here -->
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
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    @endsection

    @section('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
      $(document).ready(function() {
      // Initialize Select2 for existing activity dropdowns
      $('.select2-activity').select2({
        placeholder: "Search ",
        allowClear: true,
        width: '100%',
        theme: 'bootstrap'
      });
      let activityIndex = 1;

      // Add Activity
      $('#add-activity').click(function () {
        let html = $('.activity-item:first').clone();

        // Remove existing select2 container
        html.find('.select2-container').remove();

        // Reset values
        html.find('input, textarea').val('');
        html.find('select').val('');
        html.find('.is-skippable').val('0');
        html.find('.allow-without-complete').val('0');
        html.find('.document-mandatory').val('Yes');
        
        // Reset documents
        html.find('.docs-section .doc-item:not(:first)').remove();
        html.find('.docs-section input').val('');
        
        // Reset tasks - keep only first task and clear its values
        html.find('.task-item:not(:first)').remove();
        html.find('.task-item').each(function() {
          $(this).find('input, select').val('');
          $(this).find('.sequence').val('1');
          $(this).find('.task-name').val('');
          $(this).find('.task-status').val('1');
          $(this).find('.is-skippable').val('0');
          $(this).data('subtasks', []);
          $(this).data('checklists', []);
          $(this).find('.task-detail-btn').removeClass('btn-success').addClass('btn-info').html('Details');
        });

        // Update name attributes
        html.find('input, textarea, select').each(function () {
          let name = $(this).attr('name');
          if (name) {
            name = name.replace(/\d+/, activityIndex);
            $(this).attr('name', name);
          }
        });

        $('#activity-section').append(html);

        // Re-initialize Select2 for new activity dropdown
        html.find('.select2-activity').select2({
          placeholder: "Search ",
          allowClear: true,
          width: '100%',
          theme: 'bootstrap'
        });

        activityIndex++;
      });

      // Remove Activity
      $(document).on('click', '.remove-activity', function() {
        if ($('.activity-item').length > 1)
          $(this).closest('.activity-item').remove();
      });

      // Add Document
      $(document).on('click', '.add-doc', function() {
        let docsSection = $(this).closest('.docs-section');
        let docItem = docsSection.find('.doc-item:first').clone();
        let activityIdx = $(this).closest('.activity-item').index();
        let docCount = docsSection.find('.doc-item').length;

        docItem.find('input, select').each(function() {
          let name = $(this).attr('name');
          name = name.replace(/\d+\]\[documents\]\[\d+\]/, `${activityIdx}][documents][${docCount}]`);
          $(this).attr('name', name).val('');
        });

        docItem.find('.document-mandatory').val('Yes');
        docItem.find('.document-name').attr('required', true);

        docsSection.find('.add-doc').before(docItem);
      });

      // Remove Document
      $(document).on('click', '.remove-doc', function() {
        let docsSection = $(this).closest('.docs-section');
        if (docsSection.find('.doc-item').length > 1)
          $(this).closest('.doc-item').remove();
      });

      // Mandatory Document Validation
      $(document).on('change', '.document-mandatory', function() {
        let docNameInput = $(this).closest('.doc-item').find('.document-name');
        if ($(this).val() === "Yes") {
          docNameInput.attr('required', true);
        } else {
          docNameInput.removeAttr('required');
        }
      });

      // Add Task - SINGLE EVENT HANDLER
      $(document).on('click', '.add-task', function () {
        let tasksSection = $(this).closest('.tasks-section');
        let taskItem = tasksSection.find('.task-item:first').clone();
        let activityIdx = $(this).closest('.activity-item').index();
        let taskCount = tasksSection.find('.task-item').length;
        
        // Calculate next sequence
        let maxSequence = 0;
        tasksSection.find('.sequence').each(function() {
          let seq = parseFloat($(this).val()) || 0;
          if (seq > maxSequence) maxSequence = seq;
        });
        let nextSequence = maxSequence + 1;

        // Clear all input values in the cloned task
        taskItem.find('input').val('');
        taskItem.find('select').val('0');
        
        // Set specific values
        taskItem.find('.sequence').val(nextSequence);
        taskItem.find('.task-status').val('1');
        taskItem.find('.is-skippable').val('0');
        taskItem.find('.allow-without-complete').val('0');
        
        // Clear data storage for new task
        taskItem.data('subtasks', []);
        taskItem.data('checklists', []);
        
        // Reset details button
        taskItem.find('.task-detail-btn').removeClass('btn-success').addClass('btn-info').html('Details');
        
        // Update name attributes
        taskItem.find('input, select').each(function() {
          let name = $(this).attr('name');
          if (name) {
            name = name.replace(/\d+\]\[tasks\]\[\d+\]/, `${activityIdx}][tasks][${taskCount}]`);
            $(this).attr('name', name);
          }
        });
        
        tasksSection.find('.add-task').before(taskItem);
        
        // Sort tasks by sequence
        sortTasksBySequence(tasksSection);
      });

      // Sort tasks by sequence
      function sortTasksBySequence(tasksSection) {
        let taskItems = tasksSection.find('.task-item').toArray();
        
        taskItems.sort(function(a, b) {
          let seqA = parseFloat($(a).find('.sequence').val()) || 0;
          let seqB = parseFloat($(b).find('.sequence').val()) || 0;
          return seqA - seqB;
        });
        
        let addButton = tasksSection.find('.add-task');
        tasksSection.find('.task-item').remove();
        
        $(taskItems).each(function() {
          addButton.before(this);
        });
        
        updateTaskIndices(tasksSection);
      }

      // Update task indices after sorting
      function updateTaskIndices(tasksSection) {
        let activityIdx = tasksSection.closest('.activity-item').index();
        let taskItems = tasksSection.find('.task-item');
        
        taskItems.each(function(index) {
          $(this).find('input, select').each(function() {
            let name = $(this).attr('name');
            if (name) {
              name = name.replace(/tasks\]\[\d+\]/, `tasks][${index}]`);
              $(this).attr('name', name);
            }
          });
        });
      } 
    
      // Reorder sequences
      function reorderSequences(tasksSection) {
        // tasksSection.find('.task-item').each(function(index) {
        //   $(this).find('.sequence').val(index + 1);
        // });
        sortTasksBySequence(tasksSection);
      }

      // Sort tasks when sequence changes
      $(document).on('change', '.sequence', function() {
        let tasksSection = $(this).closest('.tasks-section');
        sortTasksBySequence(tasksSection);
      });

      // Ensure sequence is never empty
      $(document).on('blur', '.sequence', function() {
        if (!$(this).val() || $(this).val() < 1) {
          $(this).val(1);
          let tasksSection = $(this).closest('.tasks-section');
          sortTasksBySequence(tasksSection);
        }
      });

      // Remove Task
      $(document).on('click', '.remove-task', function () {
        let section = $(this).closest('.tasks-section');
        if (section.find('.task-item').length > 1) {
          $(this).closest('.task-item').remove();
          updateTaskIndices(section);
          reorderSequences(section);
        }
      });

      // Task Detail Modal Functionality
      let currentTaskElement = null;

      // Open modal when details button clicked


      // Load subtasks
      function loadSubtasksFromTask(activityIdx, taskIdx) {
        $('#subtasks-container').empty();
        let taskItem = $(`.activity-item:eq(${activityIdx}) .task-item:eq(${taskIdx})`);
        let storedSubtasks = taskItem.data('subtasks');
        
        if (storedSubtasks && storedSubtasks.length > 0) {
          storedSubtasks.forEach((subtask) => {
            addSubtaskRow(subtask.name, subtask.sequence);
          });
        }
      }

      // Load checklists
      function loadChecklistsFromTask(activityIdx, taskIdx) {
        $('#checklist-container').empty();
        let taskItem = $(`.activity-item:eq(${activityIdx}) .task-item:eq(${taskIdx})`);
        let storedChecklists = taskItem.data('checklists');
        
        if (storedChecklists && storedChecklists.length > 0) {
         storedChecklists.forEach((checklist) => {
  addChecklistRow(
    checklist.name,
    checklist.sequence,
    checklist.validity_required || 'No'
  );
});
        }
      }

      // Add subtask row
      function addSubtaskRow(name = '', sequence = '') {
        let subtaskHtml = `
          <div class="subtask-item mb-2">
            <div class="row">
              <div class="col-md-5">
                <input type="text" class="form-control subtask-name" value="${escapeHtml(name)}" placeholder="Enter subtask name">
              </div>
              <div class="col-md-5">
                <input type="number" class="form-control subtask-sequence" value="${sequence}" placeholder="Enter sequence" step="any">
              </div>
              <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm remove-subtask">Remove</button>
              </div>
            </div>
          </div>
        `;
        $('#subtasks-container').append(subtaskHtml);
      }

      // Add checklist row - only name and sequence
   function addChecklistRow(name = '', sequence = '', validity = 'No') {
  let checklistHtml = `
    <div class="checklist-item mb-2">
      <div class="row">
        <div class="col-md-4">
          <input type="text" class="form-control checklist-name" value="${escapeHtml(name)}" placeholder="Enter checklist name">
        </div>
        <div class="col-md-3">
          <input type="number" class="form-control checklist-sequence" value="${sequence}" placeholder="Enter sequence" step="any">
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

      // Add subtask button click
      $('#add-subtask-btn').click(function() {
        addSubtaskRow();
      });

      // Add checklist button click
      $('#add-checklist-btn').click(function() {
        addChecklistRow();
      });

      // Remove subtask
      $(document).on('click', '.remove-subtask', function() {
        $(this).closest('.subtask-item').remove();
      });

      // Remove checklist
      $(document).on('click', '.remove-checklist', function() {
        $(this).closest('.checklist-item').remove();
      });

      // Save task details
 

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


$('#jobForm').on('submit', function(e) {
  // Loop through all activities and tasks
  $('.activity-item').each(function(activityIdx) {
    $(this).find('.task-item').each(function(taskIdx) {
      let taskElement = $(this);
      let subtasks = taskElement.data('subtasks');
      let checklists = taskElement.data('checklists');
      let taskForms = taskElement.data('taskForms');
      let reports = taskElement.data('reports'); // Add this line
      
      $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`).remove();
      $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`).remove();
      $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`).remove();
      $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`).remove(); // Add this line
      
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
    });
  });

        
        // Validate mandatory documents
        let valid = true;
        $('.document-mandatory').each(function() {
          if ($(this).val() === "Yes") {
            let docName = $(this).closest('.doc-item').find('.document-name').val().trim();
            if (docName === "") {
              alert("Document Name is required when 'Mandatory' is set to Yes.");
              $(this).closest('.doc-item').find('.document-name').focus();
              valid = false;
              return false;
            }
          }
        });
        
              // Check for duplicate sequences
        $('.tasks-section').each(function() {
          let sequences = [];
          let hasDuplicate = false;
          
          $(this).find('.sequence').each(function() {
            let seq = $(this).val();
            if (seq && seq !== "") {
              if (sequences.includes(seq)) {
                hasDuplicate = true;
                alert("Duplicate sequence numbers found. Please ensure each task has a unique sequence.");
                $(this).focus();
                return false;
              }
              sequences.push(seq);
            }
          });
          
          if (hasDuplicate) {
            valid = false;
            return false;
          }
        });
        
        if (!valid) e.preventDefault();
      }); // Close submit handler
      
    }); // Close document ready

      
  

    </script>
    <script>
$(document).ready(function() {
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

  // Generate report options
  function generateReportOptions(selectedReport = '') {
    let options = '<option value="">Select Report</option>';
    if (window.taskReports && window.taskReports.length > 0) {
      window.taskReports.forEach(function(report) {
        options += `<option value="${report.id}" ${selectedReport == report.id ? 'selected' : ''}>${escapeHtml(report.name)}</option>`;
      });
    }
    return options;
  }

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

  // Add Task Form Field - SINGLE FUNCTION
function addTaskFormField(
    fieldName = '',
    fieldType = 'text',
    options = '',
    required = 'No',
    sequence = '',
    alertRequired = 'No',
    alertValue = ''
) {
    let formFieldHtml = `
      <div class="task-form-item mb-3">
        <div class="row">
          <div class="col-md-2">
            <input type="text" class="form-control form-field-name"
                   value="${escapeHtml(fieldName)}"
                   placeholder="Field Name">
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
                   ${fieldType !== 'select' ? 'disabled' : ''}>
          </div>

          <div class="col-md-1">
            <select class="form-control form-field-required">
              <option value="Yes" ${required === 'Yes' ? 'selected' : ''}>Yes</option>
              <option value="No" ${required === 'No' ? 'selected' : ''}>No</option>
            </select>
          </div>

          <div class="col-md-1">
            <input type="number"
                   step="0.01"
                   class="form-control form-field-sequence"
                   value="${sequence}"
                   placeholder="Seq">
          </div>

          <div class="col-md-1">
            <select class="form-control form-field-alert-required">
              <option value="No" ${alertRequired === 'No' ? 'selected' : ''}>No</option>
              <option value="Yes" ${alertRequired === 'Yes' ? 'selected' : ''}>Yes</option>
            </select>
          </div>

          <div class="col-md-2 alert-value-column"
               style="${alertRequired === 'Yes' ? '' : 'display:none;'}">
            <input type="text"
                   class="form-control form-field-alert-value"
                   value="${escapeHtml(alertValue)}"
                   placeholder="Alert">
          </div>

          <div class="col-md-1">
            <button type="button"
                    class="btn btn-danger btn-sm remove-task-form-field">
            <i class="fas fa-times"></i>
            </button>
          </div>
        </div>
      </div>
    `;

    return formFieldHtml;
}

$(document).on('change', '.form-field-alert-required', function () {

    let row = $(this).closest('.task-form-item');
    let alertColumn = row.find('.alert-value-column');

    if ($(this).val() === 'Yes') {
        alertColumn.show();
    } else {
        alertColumn.hide();
        alertColumn.find('.form-field-alert-value').val('');
    }

});
  // Load task forms from task
  function loadTaskFormsFromTask(activityIdx, taskIdx) {
    $('#task-form-container').empty();
    let taskItem = $(`.activity-item:eq(${activityIdx}) .task-item:eq(${taskIdx})`);
    let storedTaskForms = taskItem.data('taskForms');
    
    if (storedTaskForms && storedTaskForms.length > 0) {
      storedTaskForms.forEach((formField) => {
       let formFieldHtml = addTaskFormField(
    formField.field_name,
    formField.field_type,
    formField.options,
    formField.required,
    formField.sequence,
    formField.alert_required || 'No',
    formField.alert_value || ''
);
        $('#task-form-container').append(formFieldHtml);
        
        // Set the disabled state based on field type
        let lastItem = $('#task-form-container .task-form-item:last');
        let input = lastItem.find('.form-field-options');
        
        if (formField.field_type !== 'select') {
          input.prop('disabled', true);
        } else {
          input.prop('disabled', false);
        }
        
        // Set the report selection
        if (formField.report_name) {
          lastItem.find('.form-field-report').val(formField.report_name);
        }
      });
    }
    toggleOptionsLabel();
  }

  // Toggle options label - always show but handle visibility
  function toggleOptionsLabel() {
    $('.options-label').show(); // Always show the label
  }

  // Load task reports on page load
  loadTaskReports();

  // Add Task Form Field button click - SINGLE EVENT HANDLER
  $('#add-task-form-field').click(function() {
    let formFieldHtml = addTaskFormField();
    $('#task-form-container').append(formFieldHtml);
    
    // Ensure the options field is disabled for text type
    let lastItem = $('#task-form-container .task-form-item:last');
    let type = lastItem.find('.form-field-type').val();
    let input = lastItem.find('.form-field-options');
    
    if (type !== 'select') {
      input.prop('disabled', true);
    }
    
    toggleOptionsLabel();
  });

  // Handle field type change
  $(document).on('change', '.form-field-type', function() {
    let optionsField = $(this).closest('.task-form-item').find('.options-field');
    let input = optionsField.find('input');
    
    if ($(this).val() === 'select') {
      input.prop('disabled', false);
      input.prop('required', true);
    } else {
      input.prop('disabled', true);
      input.prop('required', false);
      input.val(''); // clear the value when switching to text
    }
    
    toggleOptionsLabel();
  });

  // Remove task form field
  $(document).on('click', '.remove-task-form-field', function() {
    $(this).closest('.task-form-item').remove();
    toggleOptionsLabel();
  });

  // Update the modal open event to load task forms
 // Update the modal open event to load reports as well
$(document).on('click', '.task-detail-btn', function() {
  let currentTaskElement = $(this).closest('.task-item');
  let activityIdx = currentTaskElement.closest('.activity-item').index();
  let taskIdx = currentTaskElement.index();
  
  $('#current-activity-idx').val(activityIdx);
  $('#current-task-idx').val(taskIdx);
  
  // Get and display task name
  let taskName = currentTaskElement.find('.task-name').val();
  if (!taskName || taskName.trim() === '') {
    taskName = 'Unnamed Task';
  }
  $('#modal-task-name').text(taskName);
  
  // Load existing subtasks, checklists, task forms, and reports
  if (typeof loadSubtasksFromTask === 'function') {
    loadSubtasksFromTask(activityIdx, taskIdx);
  }
  if (typeof loadChecklistsFromTask === 'function') {
    loadChecklistsFromTask(activityIdx, taskIdx);
  }
  loadTaskFormsFromTask(activityIdx, taskIdx);
  loadReportsFromTask(currentTaskElement); // Add this line
  
  $('#taskDetailModal').modal('show');
});

  // Update save-task-details event handler to include task forms
// Update save-task-details to include reports
$('#save-task-details').click(function() {
  let activityIdx = $('#current-activity-idx').val();
  let taskIdx = $('#current-task-idx').val();
  
  // Collect subtasks
  let subtasks = [];
  $('.subtask-item').each(function() {
    let name = $(this).find('.subtask-name').val();
    let sequence = $(this).find('.subtask-sequence').val();
    if (name && name.trim() !== '') {
      subtasks.push({
        name: name,
        sequence: parseFloat(sequence) || 0
      });
    }
  });
  
  // Collect checklists
let checklists = [];
$('.checklist-item').each(function() {
  let name = $(this).find('.checklist-name').val();
  let sequence = $(this).find('.checklist-sequence').val();
  let validity = $(this).find('.checklist-validity').val();

  if (name && name.trim() !== '') {
    checklists.push({
      name: name,
      sequence: parseFloat(sequence) || 0,
      validity_required: validity
    });
  }
});
  
  // Collect task form fields
  let taskForms = [];
  $('.task-form-item').each(function() {
    let fieldName = $(this).find('.form-field-name').val();
    let fieldType = $(this).find('.form-field-type').val();
    let required = $(this).find('.form-field-required').val();
    let sequence = $(this).find('.form-field-sequence').val();
    
    if (fieldName && fieldName.trim() !== '') {
    let alertRequired = $(this).find('.form-field-alert-required').val();
let alertValue = $(this).find('.form-field-alert-value').val();

let formField = {
    field_name: fieldName,
    field_type: fieldType,
    required: required,
    sequence: parseFloat(sequence) || 0,
    alert_required: alertRequired,
    alert_value: alertValue
};

if (fieldType === 'select') {
    let options = $(this).find('.form-field-options').val();
    if (options) {
        formField.options = options;
    }
}
    }
  });
  
  // NEW: Collect reports
  let reports = [];
  $('.report-item').each(function() {
    let id = $(this).data('report-id') || $(this).find('.report-id').val();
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
  let taskItem = $(`.activity-item:eq(${activityIdx}) .task-item:eq(${taskIdx})`);
  taskItem.data('subtasks', subtasks);
  taskItem.data('checklists', checklists);
  taskItem.data('taskForms', taskForms);
  taskItem.data('reports', reports); // Add this line
  
  // Remove existing hidden inputs
  $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][subtasks]"]`).remove();
  $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][checklists]"]`).remove();
  $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][task_forms]"]`).remove();
  $(`input[name="activities[${activityIdx}][tasks][${taskIdx}][reports]"]`).remove(); // Add this line
  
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
  
  // Add reports hidden input
  if (reports.length > 0) {
    let reportsInput = $(`<input type="hidden" name="activities[${activityIdx}][tasks][${taskIdx}][reports]" value='${JSON.stringify(reports)}'>`);
    $('#jobForm').append(reportsInput);
  }
  
  // Update visual indicator
  let detailsBtn = taskItem.find('.task-detail-btn');
  if (subtasks.length > 0 || checklists.length > 0 || taskForms.length > 0 || reports.length > 0) {
    detailsBtn.removeClass('btn-info').addClass('btn-success');
    detailsBtn.html('<i class="mdi mdi-check"></i> Details');
  } else {
    detailsBtn.removeClass('btn-success').addClass('btn-info');
    detailsBtn.html('Details');
  }
  
  alert('Task details saved successfully!');
  $('#taskDetailModal').modal('hide');
});


  // ============================================
// REPORTS FUNCTIONS
// ============================================

// Add report row
function addReportRow(id = '', reportId = '', sequence = '') {
  let reportOptions = generateReportOptions(reportId);
  
  let reportHtml = `
    <div class="report-item mb-2" data-report-id="${escapeHtml(id)}">
      <div class="row">
        <div class="col-md-5">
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    @endsection
