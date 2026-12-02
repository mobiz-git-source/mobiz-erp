@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New HR notification</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                </div>
                  @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                <form action="{{ route('hr-notifications.store') }}" method="POST" enctype="multipart/form-data" id="notificationForm">
                    @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="card-body">
                        <!-- Title Field -->
                        <div class="form-group">
                            <label for="title">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                   id="title" name="title" value="{{ old('title') }}" 
                                   placeholder="Enter notification title" required>
                            @error('title')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Message Field -->
                        <div class="form-group">
                            <label for="message">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('message') is-invalid @enderror" 
                                      id="message" name="message" rows="5" 
                                      placeholder="Enter notification message" required>{{ old('message') }}</textarea>
                            @error('message')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Type and Priority Row -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="type">Type <span class="text-danger">*</span></label>
                                    <select class="form-control @error('type') is-invalid @enderror" 
                                            id="type" name="type" required>
                                        <option value="">-- Select Type --</option>
                                        <option value="General" {{ old('type') == 'General' ? 'selected' : '' }}>General</option>
                                        <option value="Leave Related" {{ old('type') == 'Leave Related' ? 'selected' : '' }}>Leave Related</option>
                                        <option value="Memo" {{ old('type') == 'Memo' ? 'selected' : '' }}>Memo</option>
                                        <option value="Circular" {{ old('type') == 'Circular' ? 'selected' : '' }}>Circular</option>
                                        <option value="Policy Update" {{ old('type') == 'Policy Update' ? 'selected' : '' }}>Policy Update</option>
                                    </select>
                                    @error('type')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="priority">Priority <span class="text-danger">*</span></label>
                                    <select class="form-control @error('priority') is-invalid @enderror" 
                                            id="priority" name="priority" required>
                                        <option value="Normal" {{ old('priority') == 'Normal' ? 'selected' : '' }}>Normal</option>
                                        <option value="Important" {{ old('priority') == 'Important' ? 'selected' : '' }}>Important</option>
                                        <option value="Urgent" {{ old('priority') == 'Urgent' ? 'selected' : '' }}>Urgent</option>
                                    </select>
                                    @error('priority')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Attachment Field -->
                        <div class="form-group">
                            <label for="attachment">Attachment (Optional)</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input @error('attachment') is-invalid @enderror" 
                                       id="attachment" name="attachment" style="text-align:left">
                                <label class="custom-file-label" for="attachment" style="text-align:left">Choose file</label>
                            </div>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle mr-1"></i>
                                Max size: 10MB. Allowed: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG
                            </small>
                            @error('attachment')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

<!-- Target Type Dropdown -->
<div class="form-group">
    <label for="target_type">Send To <span class="text-danger">*</span></label>
    <select class="form-control @error('target_type') is-invalid @enderror" 
            id="target_type" name="target_type" required>
        <option value="">-- Select Target Type --</option>
        <option value="Department" {{ old('target_type') == 'Department' ? 'selected' : '' }}>📌 Departments</option>
        <option value="Individual" {{ old('target_type') == 'Individual' ? 'selected' : '' }}>👤 Individual Users</option>
    </select>
    @error('target_type')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<!-- Department Selection - Hidden by default -->
<div id="department_selection" class="target-section" style="display: none;">
    <div class="card card-outline card-info">
        <div class="card-header">
            <h5 class="card-title">
                <i class="fas fa-building mr-2"></i>Select Departments
            </h5>
        </div>
        <div class="card-body">
            <div class="form-group">
                <select class="form-control @error('departments') is-invalid @enderror" 
                        name="departments[]" multiple size="8" style="width: 100%;">
                    @forelse($departments as $department)
                        <option value="{{ $department->id }}" 
                            {{ is_array(old('departments')) && in_array($department->id, old('departments')) ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @empty
                        <option disabled>No departments available</option>
                    @endforelse
                </select>
                <small class="form-text text-muted">
                    <i class="fas fa-info-circle"></i> Hold Ctrl/Cmd to select multiple departments
                </small>
                @error('departments')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>

<!-- Individual Users Selection - Hidden by default -->
<div id="individual_selection" class="target-section" style="display: none;">
    <div class="card card-outline card-success">
        <div class="card-header">
            <h5 class="card-title">
                <i class="fas fa-users mr-2"></i>Select Individual Users
            </h5>
        </div>
        <div class="card-body">
            <div class="form-group">
                @if(isset($users) && $users->count() > 0)
                    <select class="form-control @error('users') is-invalid @enderror" 
                            name="users[]" multiple size="12" style="width: 100%;">
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" 
                                {{ is_array(old('users')) && in_array($user->id, old('users')) ? 'selected' : '' }}
                                style="padding: 8px 12px;">
                                {{ $user->name }} 
                                <!-- @if(isset($user->email))
                                    <small>({{ $user->email }})</small>
                                @endif -->
                                @if(isset($user->department) && $user->department)
                                    - <small>{{ $user->department->name }}</small>
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">
                        <i class="fas fa-info-circle"></i> Hold Ctrl/Cmd to select multiple users
                    </small>
                    
                    <!-- Quick selection buttons -->
                    <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="selectAllUsers()">
                            <i class="fas fa-check-double"></i> Select All
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllUsers()">
                            <i class="fas fa-times"></i> Clear All
                        </button>
                        <span class="ml-2 text-muted" id="selectedCount">0 users selected</span>
                    </div>
                @else
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        No users found in the system.
                    </div>
                @endif
                
                @error('users')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane mr-1"></i> Send Notification
                        </button>
                        <a href="{{ route('hr-notifications.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times mr-1"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get elements
    const targetSelect = document.getElementById('target_type');
    const deptSection = document.getElementById('department_selection');
    const indivSection = document.getElementById('individual_selection');
    
    console.log('Target Select:', targetSelect); // Debug
    console.log('Initial value:', targetSelect ? targetSelect.value : 'not found');
    
    if (!targetSelect || !deptSection || !indivSection) {
        console.error('Required elements not found!');
        return;
    }
    
    // Function to show/hide sections based on selection
    function toggleSections() {
        const selectedValue = targetSelect.value;
        console.log('Selected value:', selectedValue);
        
        // Hide both sections first
        deptSection.style.display = 'none';
        indivSection.style.display = 'none';
        
        // Show appropriate section based on selection
        if (selectedValue === 'Department') {
            deptSection.style.display = 'block';
            console.log('Showing department section');
        } else if (selectedValue === 'Individual') {
            indivSection.style.display = 'block';
            console.log('Showing individual section');
            updateSelectedCount();
        }
    }
    
    // Check if we need to show a section based on old input (form validation error)
    function initializeFromOldInput() {
        // Get the old target type from a data attribute or directly from the selected option
        const selectedOption = targetSelect.options[targetSelect.selectedIndex];
        const currentValue = targetSelect.value;
        
        console.log('Current selected value:', currentValue);
        
        if (currentValue === 'Department') {
            deptSection.style.display = 'block';
            indivSection.style.display = 'none';
        } else if (currentValue === 'Individual') {
            deptSection.style.display = 'none';
            indivSection.style.display = 'block';
            setTimeout(updateSelectedCount, 100); // Small delay to ensure DOM is ready
        } else {
            // No selection, both sections hidden
            deptSection.style.display = 'none';
            indivSection.style.display = 'none';
        }
    }
    
    // Add event listener to dropdown
    targetSelect.addEventListener('change', toggleSections);
    
    // Initialize based on current selection
    initializeFromOldInput();
    
    // File input handler
    const fileInput = document.querySelector('.custom-file-input');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Choose file';
            const label = e.target.nextElementSibling;
            if (label) {
                label.innerText = fileName;
            }
        });
    }
    
    // Update selected users count
    window.updateSelectedCount = function() {
        const select = document.querySelector('select[name="users[]"]');
        if (!select) {
            console.log('User select not found');
            return;
        }
        
        let count = 0;
        for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].selected) {
                count++;
            }
        }
        
        const countSpan = document.getElementById('selectedCount');
        if (countSpan) {
            countSpan.textContent = count + ' user' + (count !== 1 ? 's' : '') + ' selected';
            
            // Add color based on selection
            if (count > 0) {
                countSpan.style.color = '#28a745';
                countSpan.style.fontWeight = 'bold';
            } else {
                countSpan.style.color = '#6c757d';
                countSpan.style.fontWeight = 'normal';
            }
        }
    };
    
    // Update count when selection changes
    document.addEventListener('change', function(e) {
        if (e.target.matches('select[name="users[]"]')) {
            window.updateSelectedCount();
        }
    });
    
    // Form validation
    const form = document.getElementById('notificationForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const selectedValue = targetSelect.value;
            
            if (!selectedValue) {
                e.preventDefault();
                alert('Please select a target type (Department or Individual).');
                targetSelect.style.borderColor = '#dc3545';
                setTimeout(() => {
                    targetSelect.style.borderColor = '';
                }, 2000);
            } else if (selectedValue === 'Individual') {
                const userSelect = document.querySelector('select[name="users[]"]');
                if (userSelect && userSelect.selectedOptions.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one user.');
                    indivSection.style.backgroundColor = '#fff3cd';
                    setTimeout(() => {
                        indivSection.style.backgroundColor = '';
                    }, 2000);
                }
            } else if (selectedValue === 'Department') {
                const deptSelect = document.querySelector('select[name="departments[]"]');
                if (deptSelect && deptSelect.selectedOptions.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one department.');
                    deptSection.style.backgroundColor = '#fff3cd';
                    setTimeout(() => {
                        deptSection.style.backgroundColor = '';
                    }, 2000);
                }
            }
        });
    }
    
    // Initial update of selected count if individual section is visible
    if (targetSelect.value === 'Individual') {
        setTimeout(updateSelectedCount, 200);
    }
});

// Select all users
function selectAllUsers() {
    const select = document.querySelector('select[name="users[]"]');
    if (!select) {
        console.log('User select not found');
        return;
    }
    
    for (let i = 0; i < select.options.length; i++) {
        select.options[i].selected = true;
    }
    if (window.updateSelectedCount) {
        window.updateSelectedCount();
    }
}

// Deselect all users
function deselectAllUsers() {
    const select = document.querySelector('select[name="users[]"]');
    if (!select) {
        console.log('User select not found');
        return;
    }
    
    for (let i = 0; i < select.options.length; i++) {
        select.options[i].selected = false;
    }
    if (window.updateSelectedCount) {
        window.updateSelectedCount();
    }
}
</script>
<!-- Rest of your styles remain the same -->
<style>
.target-section {
    margin-top: 20px;
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

select[multiple] {
    padding: 0;
}

select[multiple] option {
    padding: 10px 15px;
    border-bottom: 1px solid #e9ecef;
    cursor: pointer;
}

select[multiple] option:last-child {
    border-bottom: none;
}

select[multiple] option:hover {
    background-color: #007bff;
    color: white;
}

select[multiple] option:checked {
    background-color: #007bff;
    color: white;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.card-outline.card-info {
    border-top: 3px solid #17a2b8;
}

.card-outline.card-success {
    border-top: 3px solid #28a745;
}

.btn-outline-success {
    border-color: #28a745;
    color: #28a745;
}

.btn-outline-success:hover {
    background-color: #28a745;
    color: white;
}
</style>
@endsection