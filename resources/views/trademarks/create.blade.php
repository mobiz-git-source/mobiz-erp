@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>{{ isset($trademark) ? 'Edit trademark' : 'New trademark' }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('trademarks.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        
                        
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ isset($trademark) ? route('trademarks.update', $trademark) : route('trademarks.store') }}" method="POST" id="trademarkForm">
                        @csrf
                        @if(isset($trademark))
                            @method('PUT')
                        @endif
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="required">Customer</label>
                                <select name="customer_id" class="form-control select2" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}"
                                            {{ (isset($trademark) && $trademark->customer_id == $customer->id) || old('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }} 
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="required">Applicant Name</label>
                                <input type="text" name="applicant_name" class="form-control" 
                                       value="{{ old('applicant_name', $trademark->applicant_name ?? '') }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Trademark Name</label>
                                <input type="text" name="trademark" class="form-control" 
                                       value="{{ old('trademark', $trademark->trademark ?? '') }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Class</label>
                                <select name="class_id" class="form-control select2" required>
                                    <option value="">Select Class</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}"
                                            {{ (isset($trademark) && $trademark->class_id == $class->id) || old('class_id') == $class->id ? 'selected' : '' }}>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Country</label>
                                <select class="form-control select2" id="country_id" name="country_id" required>
                                    <option value="">-- Select Country --</option>
                                    @foreach($country as $count)
                                    <option value="{{ $count->id }}" 
                                        {{ (isset($trademark) && $trademark->country_id == $count->id) || old('country_id') == $count->id ? 'selected' : '' }}>
                                        {{ $count->name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Status</label>
                                <select name="status" class="form-control" id="statusSelect" required>
                                    <option value="">Select Status</option>
                                    @foreach($statuses as $status)
                                        <option value="{{ $status }}"
                                            {{ (isset($trademark) && $trademark->status == $status) || (old('status') == $status) || (!isset($trademark) && !old('status') && $status == 'New' ? 'selected' : '') }}>
                                            {{ $status }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Application Number</label>
                                <input type="text" name="application_no" class="form-control" id="application_no"
                                       value="{{ old('application_no', $trademark->application_no ?? '') }}">
                                <!-- <small class="text-muted">Required when status is not "New"</small> -->
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="required">Application Date</label>
                                <input type="date" name="application_date" class="form-control" id="application_date"
                                       value="{{ old('application_date', isset($trademark) ? $trademark->application_date->format('Y-m-d') : '') }}">
                                <!-- <small class="text-muted">Required when status is not "New"</small> -->
                            </div>

                            <div class="col-md-6 mb-3">
                                <label>Renewal Date</label>
                                <input type="date" name="renewal_date" class="form-control" id="renewal_date"
                                       value="{{ old('renewal_date', isset($trademark) && $trademark->renewal_date ? $trademark->renewal_date->format('Y-m-d') : '') }}">
                                <!-- <small class="text-muted">Optional, typically for registered trademarks</small> -->
                            </div>
                        </div>

                        <div class="submitbutton mt-4">
                            <button type="submit" class="btn btn-primary">
                                {{ isset($trademark) ? 'Update' : 'Create' }} 
                                <i class="fas fa-save ms-1"></i>
                            </button>
                        </div>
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
$(document).ready(function () {
    $('.select2').select2({
        width: '100%',
        placeholder: 'Select',
        allowClear: true
    });

    // Function to toggle required fields based on status
    function toggleApplicationFields() {
        const status = $('#statusSelect').val();
        const isNew = status === 'New';
        
        // Toggle required attribute and disable/enable fields
        $('#application_no').prop('disabled', isNew);
        $('#application_date').prop('disabled', isNew);
        $('#renewal_date').prop('disabled', isNew);
        
        // Clear fields if status is New
        if (isNew) {
            $('#application_no').val('');
            $('#application_date').val('');
             $('#renewal_date').val('');
            // Don't clear renewal date as it might be useful later
        }
        
        // Update label text
        $('label[for="application_no"], label[for="application_date"],label[for="renewal_date"]').toggleClass('required', !isNew);
    }

    // Initial toggle on page load
    toggleApplicationFields();

    // Toggle on status change
    $('#statusSelect').change(function() {
        toggleApplicationFields();
    });

    // Form validation
    $('#trademarkForm').submit(function(e) {
        const status = $('#statusSelect').val();
        const isNew = status === 'New';
        
        if (!isNew) {
            // Validate application number and date for non-New statuses
            const appNo = $('#application_no').val().trim();
            const appDate = $('#application_date').val();
            
            if (!appNo) {
                alert('Application Number is required when status is not "New"');
                $('#application_no').focus();
                e.preventDefault();
                return false;
            }
            
            if (!appDate) {
                alert('Application Date is required when status is not "New"');
                $('#application_date').focus();
                e.preventDefault();
                return false;
            }
        }
        
        return true;
    });
});
</script>
@endsection