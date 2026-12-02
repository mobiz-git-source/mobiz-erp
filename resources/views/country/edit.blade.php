@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content: " *";
    color: red;
  }
  
  /* Make textareas resizable vertically and horizontally */
  textarea {
    resize: both;
    min-height: 80px;
  }
  
  /* Optional: Add a resize handle indicator */
  textarea:focus {
    resize: both;
  }
  
  /* Better spacing for form rows */
  .form-group {
    margin-bottom: 1.5rem;
  }
  
  /* Ensure proper alignment on all screen sizes */
  @media (max-width: 768px) {
    .col-form-label {
      margin-bottom: 0.5rem;
    }
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit country</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('country.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
          <div class="row">
            <div class="col-12">
              <hr>
            </div>
          </div>
          
          <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
              <div class="alert alert-danger">
                <ul class="mb-0">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>
          
          <form class="form-sample" action="{{ route('country.update', $country->id) }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('PUT')
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row">
              <!-- Country Name Field -->
              <div class="col-md-12">
                <div class="form-group row align-items-center">
                  <label class="col-sm-2 col-form-label required">Country Name</label>
                  <div class="col-sm-10">
                    <input type="text" 
                           class="form-control" 
                           placeholder="Enter country name" 
                           name="name" 
                           value="{{ old('name', $country->name) }}" 
                           required />
                  </div>
                </div>
              </div>
              <div class="col-md-12">
    <div class="form-group row align-items-center">
        <label class="col-sm-2 col-form-label ">ISO Code</label>
        <div class="col-sm-10">
            <input type="text"
                   class="form-control"
                   id="iso_code"
                   placeholder="Enter ISO Code"
                   name="iso_code"
                   value="{{ old('iso_code', $country->iso_code) }}"
                   maxlength="2"
                   minlength="2"
                   pattern="[A-Za-z]{2}"
                   style="text-transform: uppercase;"
                    />
        </div>
    </div>
</div>
              
              <!-- Description Field with Drag Resize -->
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Description</label>
                  <div class="col-sm-10">
                    <textarea class="form-control" 
                              placeholder="Enter description" 
                              name="description" 
                              rows="3"
                              style="resize: both; overflow: auto;">{{ old('description', $country->description) }}</textarea>
                  </div>
                </div>
              </div>
              
              <!-- Time Frame Field -->
              <!-- <div class="col-md-12">
                <div class="form-group row align-items-center">
                  <label class="col-sm-2 col-form-label">Time Frame</label>
                  <div class="col-sm-10">
                    <input type="text" 
                           class="form-control" 
                           placeholder="Enter time frame (e.g., 5-7 business days)" 
                           name="time_frame" 
                           value="{{ old('time_frame', $country->time_frame) }}" />
                  </div>
                </div>
              </div> -->
              
              <!-- Status Field -->
              <div class="col-md-12">
                <div class="form-group row align-items-center">
                  <label class="col-sm-2 col-form-label required">Status</label>
                  <div class="col-sm-10">
                    <select class="form-control" id="status" name="status">
                      <option value="1" {{ old('status', $country->status) == '1' ? 'selected' : '' }}>Active</option>
                      <option value="0" {{ old('status', $country->status) == '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                  </div>
                </div>
              </div>
              
              <!-- Payment Terms Field with Drag Resize -->
              <!-- <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Payment Terms</label>
                  <div class="col-sm-10">
                    <textarea name="payment_terms" 
                              class="form-control" 
                              rows="3" 
                              placeholder="Enter payment terms"
                              style="resize: both; overflow: auto;">{{ old('payment_terms', $country->payment_terms) }}</textarea>
                  </div>
                </div>
              </div>
              
              <!
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Required Documents</label>
                  <div class="col-sm-10">
                    <textarea name="required_documents" 
                              class="form-control" 
                              rows="3" 
                              placeholder="Enter required documents (one per line)"
                              style="resize: both; overflow: auto;">{{ old('required_documents', $country->required_documents) }}</textarea>
                  </div>
                </div>
              </div> -->
            </div>
            <div class="col-md-12">
    <div class="form-group row align-items-center">
        <label class="col-sm-2 col-form-label">Default</label>

        <div class="col-sm-10">
            <select class="form-control" name="is_default">
                <option value="0" {{ old('is_default', $country->is_default) == 0 ? 'selected' : '' }}>
                    No
                </option>

                <option value="1" {{ old('is_default', $country->is_default) == 1 ? 'selected' : '' }}>
                    Yes
                </option>
            </select>
        </div>
    </div>
</div>
 <div class="col-md-12">
                <div class="form-group row align-items-center">
                  <label class="col-sm-2 col-form-label">No Of Digits in Phone No</label>
                  <div class="col-sm-10">
<input type="number"
       class="form-control"
       name="phone_digits"
        value="{{ old('phone_digits', $country->phone_digits) }}"
       min="1"
       max="20"
       required>                  </div>
                </div>
              </div>
            
            <div class="row">
              <div class="col-12 text-end">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Update
                </button>
                <a href="{{ route('country.index') }}" class="btn btn-secondary">
                  <i class="fas fa-times"></i> Cancel
                </a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Optional: Auto-resize textareas based on content
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
      // Set initial height based on content
      textarea.style.height = 'auto';
      textarea.style.height = textarea.scrollHeight + 'px';
      
      // Add input event listener for auto-resize
      textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
      });
    });
  });
  // ISO Code validation
const iso = document.getElementById('iso_code');

if (iso) {
    iso.addEventListener('input', function () {
        // Allow only letters
        this.value = this.value.replace(/[^a-zA-Z]/g, '');

        // Maximum 2 characters
        if (this.value.length > 2) {
            this.value = this.value.substring(0, 2);
        }

        // Convert to uppercase
        this.value = this.value.toUpperCase();
    });
}
</script>
@endsection