@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New P&L layout</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('pl-builder.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          <h4 class="card-title">Create P&L Builder</h4>
          <div class="col-md-12 heading text-right">
            
          </div>
          
          <form action="{{ route('pl-builder.store') }}" method="POST">
            @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row mb-4">

    {{-- HEADER --}}
    <div class="col-md-12">
              <label class="form-label"><strong>Header Title</strong></label>
              <input type="text" name="header" class="form-control" required placeholder="">
            </div>
             {{-- SEQUENCE --}}
    <!-- <div class="col-md-4">
        <label class="form-label"><strong>Sequence</strong></label>
        <input type="text"
               name="sequence"
               class="form-control"
               value="{{ old('sequence', $header->sequence ?? '') }}"
               placeholder="Seq">
    </div> -->

</div>

            <hr>

            {{-- SECTIONS CONTAINER --}}
            <h5>Add Sections (GL Groups & Formulas)</h5>

            <div id="sectionsContainer" class="mb-4">
              <!-- Sections will be added here -->
            </div>

            {{-- BUTTONS TO ADD SECTIONS --}}
            <div class="row mb-4">
              <div class="col-md-6">
                <button type="button" class="btn btn-primary" id="addGlGroup">
                  <i class="mdi mdi-plus"></i> Add GL Group
                </button>
              </div>
              <div class="col-md-6 text-right">
                <button type="button" class="btn btn-success" id="addFormula">
                  <i class="mdi mdi-calculator"></i> Add Formula
                </button>
                <small class="text-muted ms-2">For calculations</small>
              </div>
            </div>

            <hr>

            <div class="row">
              <div class="col-md-12">
                <button type="submit" class="btn btn-success btn-sm">
                  <i class="mdi mdi-content-save"></i> Save P&L Builder
                </button>
                <a href="{{ route('pl-builder.index') }}" class="btn btn-secondary btn-sm">Cancel</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let sectionIndex = 0;
let availableItems = [
@foreach($existingSections as $item)
    {
        id: "db-{{ $item->id }}",
        type: "{{ $item->type }}",
        title: @json($item->title)
    },
@endforeach
];// Store all available items (GL Groups and Formulas)

// Add new GL Group
document.getElementById('addGlGroup').addEventListener('click', function() {
    sectionIndex++;
    
    const html = `
        <div class="section-card card mb-3 border-primary" id="section-${sectionIndex}">
            <div class="card-header bg-light">
                <div class="row">
                    <div class="col-md-10">
                        <h6 class="mb-0">New GL Group</h6>
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="button" class="btn btn-sm btn-danger remove-section" data-index="${sectionIndex}">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>GL Group Title</label>
                            <input type="text" 
                                   name="sections[${sectionIndex}][title]" 
                                   class="form-control section-title gl-group-title" 
                                   required 
                                   placeholder=""
                                   data-index="${sectionIndex}"
                                   data-type="gl_group"
                                   onchange="updateAvailableItems()">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Type</label>
                            <select name="sections[${sectionIndex}][type]" 
                                    class="form-control section-type" 
                                    data-index="${sectionIndex}"
                                    onchange="updateSectionType(this)">
                                <option value="gl_group" selected>GL Group</option>
                                <option value="formula">Formula</option>
                            </select>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="sections[${sectionIndex}][formula]" value="">
                <input type="hidden" name="sections[${sectionIndex}][sequence]" value="${sectionIndex}">
            </div>
        </div>
    `;
    
    document.getElementById('sectionsContainer').insertAdjacentHTML('beforeend', html);
    
    // Add to available items array
    availableItems.push({
        id: `new-${sectionIndex}`,
        type: 'gl_group',
        title: ''
    });
    
    // Update formula dropdowns
    updateFormulaDropdowns();
});

// Add new Formula
document.getElementById('addFormula').addEventListener('click', function() {
    sectionIndex++;
    
    const html = `
        <div class="section-card card mb-3 border-success" id="section-${sectionIndex}">
            <div class="card-header bg-light">
                <div class="row">
                    <div class="col-md-10">
                        <h6 class="mb-0">New Formula</h6>
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="button" class="btn btn-sm btn-danger remove-section" data-index="${sectionIndex}">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Formula Title</label>
                            <input type="text" 
                                   name="sections[${sectionIndex}][title]" 
                                   class="form-control section-title formula-title" 
                                   required 
                                   placeholder=""
                                   data-index="${sectionIndex}"
                                   data-type="formula"
                                   onchange="updateAvailableItems()">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Type</label>
                            <select name="sections[${sectionIndex}][type]" 
                                    class="form-control section-type" 
                                    data-index="${sectionIndex}"
                                    onchange="updateSectionType(this)">
                                <option value="gl_group">GL Group</option>
                                <option value="formula" selected>Formula</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row formula-section">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Formula Calculation</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">=</span>
                                </div>
                                <input type="text" 
                                       name="sections[${sectionIndex}][formula]" 
                                       class="form-control formula-input" 
                                       placeholder="Select items and enter formula"
                                       data-index="${sectionIndex}">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" 
                                            data-toggle="dropdown" 
                                            aria-haspopup="true" 
                                            aria-expanded="false">
                                        Insert Item
                                    </button>
                                    <div class="dropdown-menu available-items-dropdown" id="dropdown-${sectionIndex}">
                                        <!-- Available items will be populated here -->
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">You can insert GL Groups or Formulas into this formula</small>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="sections[${sectionIndex}][sequence]" value="${sectionIndex}">
            </div>
        </div>
    `;
    
    document.getElementById('sectionsContainer').insertAdjacentHTML('beforeend', html);
    
    // Add to available items array
    availableItems.push({
        id: `new-${sectionIndex}`,
        type: 'formula',
        title: ''
    });
    
    // Update formula dropdown
    updateFormulaDropdowns();
});

// Update section type when changed
function updateSectionType(selectElement) {
    const index = selectElement.getAttribute('data-index');
    const section = document.getElementById(`section-${index}`);
    const titleInput = section.querySelector('.section-title');
    const formulaSection = section.querySelector('.formula-section');
    
    if (selectElement.value === 'formula') {
        // Change to formula
        titleInput.classList.remove('gl-group-title');
        titleInput.classList.add('formula-title');
        titleInput.setAttribute('data-type', 'formula');
        
        if (formulaSection) {
            formulaSection.style.display = 'block';
        } else {
            // Create formula section if it doesn't exist
            const html = `
                <div class="row formula-section">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Formula Calculation</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">=</span>
                                </div>
                                <input type="text" 
                                       name="sections[${index}][formula]" 
                                       class="form-control formula-input" 
                                       placeholder="Select items and enter formula"
                                       data-index="${index}">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" 
                                            data-toggle="dropdown" 
                                            aria-haspopup="true" 
                                            aria-expanded="false">
                                        Insert Item
                                    </button>
                                    <div class="dropdown-menu available-items-dropdown" id="dropdown-${index}">
                                        <!-- Available items will be populated here -->
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">You can insert GL Groups or Formulas into this formula</small>
                        </div>
                    </div>
                </div>
            `;
            section.querySelector('.row:first-child').insertAdjacentHTML('afterend', html);
        }
        
        // Update available items
        updateAvailableItemsInArray(`new-${index}`, 'formula', titleInput.value);
    } else {
        // Change to GL Group
        titleInput.classList.remove('formula-title');
        titleInput.classList.add('gl-group-title');
        titleInput.setAttribute('data-type', 'gl_group');
        
        if (formulaSection) {
            formulaSection.style.display = 'none';
        }
        
        // Update available items
        updateAvailableItemsInArray(`new-${index}`, 'gl_group', titleInput.value);
    }
    
    // Update all formula dropdowns
    updateFormulaDropdowns();
}

// Update available items when titles change
function updateAvailableItems() {
    const sectionInputs = document.querySelectorAll('.section-title');
    
    sectionInputs.forEach(input => {
        const id = `new-${input.getAttribute('data-index')}`;
        const type = input.getAttribute('data-type');
        const title = input.value || (type === 'gl_group' ? `GL Group ${id}` : `Formula ${id}`);
        
        updateAvailableItemsInArray(id, type, title);
    });
}

// Update specific item in available items array
function updateAvailableItemsInArray(id, type, title) {
    const index = availableItems.findIndex(item => item.id === id);
    
    if (index !== -1) {
        availableItems[index] = {
            id: id,
            type: type,
            title: title
        };
    } else {
        availableItems.push({
            id: id,
            type: type,
            title: title
        });
    }
    
    updateFormulaDropdowns();
}

// Update all formula dropdowns
function updateFormulaDropdowns() {
    const dropdowns = document.querySelectorAll('.available-items-dropdown');
    
    dropdowns.forEach(dropdown => {
        let html = '';
        
        // Add GL Groups section
        const glGroups = availableItems.filter(item => item.type === 'gl_group');
        if (glGroups.length > 0) {
            html += `<h6 class="dropdown-header">GL Groups</h6>`;
            glGroups.forEach(item => {
                html += `
                    <a class="dropdown-item insert-item" href="#" 
                       data-id="${item.id}" 
                       data-title="${item.title}" 
                       data-type="${item.type}">
                        <i class="mdi mdi-folder-outline text-primary mr-2"></i>${item.title}
                    </a>
                `;
            });
            html += `<div class="dropdown-divider"></div>`;
        }
        
        // Add Formulas section
        const formulas = availableItems.filter(item => item.type === 'formula');
        if (formulas.length > 0) {
            html += `<h6 class="dropdown-header">Formulas</h6>`;
            formulas.forEach(item => {
                html += `
                    <a class="dropdown-item insert-item" href="#" 
                       data-id="${item.id}" 
                       data-title="${item.title}" 
                       data-type="${item.type}">
                        <i class="mdi mdi-calculator text-success mr-2"></i>${item.title}
                    </a>
                `;
            });
        }
        
        if (glGroups.length === 0 && formulas.length === 0) {
            html = '<span class="dropdown-item text-muted">No items available</span>';
        }
        
        dropdown.innerHTML = html;
    });
}

// Event delegation for dynamically created dropdown items
document.addEventListener('click', function(e) {
    // Check if the clicked element is an insert-item
    if (e.target.classList.contains('insert-item') || 
        e.target.closest('.insert-item')) {
        
        e.preventDefault();
        e.stopPropagation();
        
        const insertItem = e.target.classList.contains('insert-item') ? 
                          e.target : e.target.closest('.insert-item');
        
        const id = insertItem.getAttribute('data-id');
        const title = insertItem.getAttribute('data-title');
        const type = insertItem.getAttribute('data-type');
        
        // Find the formula input that's associated with the clicked dropdown
        const dropdown = insertItem.closest('.available-items-dropdown');
        if (!dropdown) return;
        
        const dropdownId = dropdown.id;
        let formulaInput;
        
        const index = dropdownId.replace('dropdown-', '');
        formulaInput = document.querySelector(`.formula-input[data-index="${index}"]`);
        
        if (formulaInput) {
            const currentValue = formulaInput.value;
            const cursorPos = formulaInput.selectionStart;
            
            // Insert the title without brackets
            const newValue = currentValue.substring(0, cursorPos) + 
                            title + 
                            currentValue.substring(cursorPos);
            
            formulaInput.value = newValue;
            
            // Trigger change event
            formulaInput.dispatchEvent(new Event('change'));
            
            // Set focus back to the input
            formulaInput.focus();
            
            // Position cursor after the inserted text
            const newCursorPos = cursorPos + title.length;
            formulaInput.setSelectionRange(newCursorPos, newCursorPos);
        }
        
        // Close the dropdown
        const dropdownToggle = dropdown.previousElementSibling;
        if (dropdownToggle && dropdownToggle.classList.contains('dropdown-toggle')) {
            dropdownToggle.click();
        }
    }
    
    // Remove section
    if (e.target.classList.contains('remove-section') || 
        e.target.closest('.remove-section')) {
        
        const button = e.target.classList.contains('remove-section') ? 
                      e.target : e.target.closest('.remove-section');
        const index = button.getAttribute('data-index');
        
        const section = document.getElementById(`section-${index}`);
        if (section) {
            // Remove from available items array
            availableItems = availableItems.filter(item => item.id !== `new-${index}`);
            updateFormulaDropdowns();
            
            section.remove();
        }
    }
});

// Prevent dropdown from closing when clicking inside
document.addEventListener('click', function(e) {
    if (e.target.closest('.available-items-dropdown')) {
        e.stopPropagation();
    }
});

// Ensure dropdown doesn't close when clicking inside
$(document).ready(function() {
    // Initialize Bootstrap dropdowns
    $('.dropdown-toggle').dropdown();
    
    // Prevent dropdown from closing when clicking inside
    $('.available-items-dropdown').on('click', function(e) {
        e.stopPropagation();
    });
});
 
// Initialize with one GL Group
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addGlGroup').click();
});
</script>

<style>
.section-card {
    transition: all 0.3s ease;
}

.section-card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.remove-section {
    transition: all 0.2s ease;
}

.remove-section:hover {
    transform: scale(1.1);
}

.formula-section {
    background-color: #f8fff8;
    padding: 15px;
    border-radius: 5px;
    margin-top: 10px;
    border: 1px solid #d4edda;
}

.dropdown-header {
    font-size: 0.85rem;
    font-weight: 600;
    color: #6c757d;
    padding: 0.25rem 1.5rem;
}

.dropdown-item i {
    width: 20px;
    text-align: center;
}
</style>
@endsection