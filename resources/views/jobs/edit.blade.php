@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Job #{{ $job->job_number }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif
                    
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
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
                    
                    <form id="jobEditForm"  method="POST">
                        @csrf
                        @method('PUT')
                        
                        {{-- Job Header Section --}}
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <h5 class="text-primary mb-3">Job Header</h5>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Job Number</label>
                                    <input type="text" class="form-control" value="{{ $job->job_number }}" readonly>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Customer</label>
                                    <input type="text" class="form-control" value="{{ $job->customer->name ?? 'N/A' }}" readonly>
                                </div>
                            </div>
                            
                            <!-- <div class="col-md-3">
                                <div class="form-group">
                                    <label>Job Type</label>
                                    <input type="text" class="form-control" value="{{ $job->jobMaster->name ?? 'N/A' }}" readonly>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Country</label>
                                    <input type="text" class="form-control" value="{{ $job->country->name ?? 'N/A' }}" readonly>
                                </div>
                            </div> -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Assigned Type</label>
                                    <input type="text" class="form-control" value="{{ $job->assigned_type ?? 'N/A' }}" readonly>
                                </div>
                            </div>
                            <!-- <div class="col-md-3">
                                <div class="form-group">
                                    <label>Assigned Type <span class="text-danger">*</span></label>
                                    <select name="assigned_type" class="form-control" required>
                                        <option value="Internal" {{ $job->assigned_type == 'Internal' ? 'selected' : '' }}>Internal</option>
                                        <option value="Third Party" {{ $job->assigned_type == 'Third Party' ? 'selected' : '' }}>Third Party</option>
                                    </select>
                                </div>
                            </div> -->
                            
                            <!-- <div class="col-md-3">
                                <div class="form-group">
                                    <label>Assigned To <span class="text-danger">*</span></label>
                                    <select name="assigned_to" class="form-control" required>
                                        <option value="">-- Select Department --</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" {{ $job->assigned_to == $dept->id ? 'selected' : '' }}>
                                                {{ $dept->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div> -->
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-control" required>
                                        <option value="Not Started" {{ $job->status == 'Not Started' ? 'selected' : '' }}>Not Started</option>
                                        <option value="In Progress" {{ $job->status == 'In Progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="Completed" {{ $job->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="On Hold" {{ $job->status == 'On Hold' ? 'selected' : '' }}>On Hold</option>
                                        <option value="Cancelled" {{ $job->status == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- <div class="col-md-3">
                                <div class="form-group">
                                    <label>Start Date</label>
                                    <input type="date" name="start_date" class="form-control" value="{{ $job->start_date }}">
                                </div>
                            </div> -->
                        </div>
                        
                        {{-- Activities Section with Checkboxes --}}
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <h5 class="text-primary mb-3">Job Activities 
                                    <small class="text-muted">(Select activities to include in invoice)</small>
                                </h5>
                                
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="1%">Select</th>
                                                <th width="1%">#</th>
                                                <th width="25%">Activity</th>
                                                <!-- <th width="15%">Department</th> -->
                                                <!-- <th width="15%">Assigned To</th> -->
                                                <!-- <th width="8%">Expected Time</th>
                                                <th width="8%">Actual Time</th> -->
                                                <th width="15%"> Estimated Cost</th>
                                              <th width="15%">Total Amount</th>
<th width="15%">Invoiced Amount</th>
<th width="15%">Amount</th>
<th width="20%">Invoice Amount</th>

                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($job->activities as $index => $activity)
                                                <tr>
                                                    <td class="text-center">
                                                        <input type="checkbox" 
                                                               class="activity-checkbox" 
                                                               name="selected_activities[]" 
                                                               value="{{ $activity->id }}"
                                                               data-activity-id="{{ $activity->id }}"
                                                               data-activity-name="{{ $activity->product->name }}"
                                                               data-description="{{ $activity->description }}"
                                                               data-invoice-amount="{{ $activity->invoice_amount }}"
                                                               data-cost="{{ $activity->cost }}"
                                                               checked>
                                                    </td>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>
                                                        <input type="text" class="form-control" value="{{ $activity->product->name }}" readonly>
                                                    </td>
                                                   
                                                    <!-- <td>
                                                        <select name="activities[{{ $activity->id }}][department_id]" class="form-control">
                                                            <option value="">-- Select --</option>
                                                            @foreach($departments as $dept)
                                                                <option value="{{ $dept->id }}" 
                                                                        {{ $activity->department_id == $dept->id ? 'selected' : '' }}>
                                                                    {{ $dept->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td> -->
                                                    <!-- <td>
                                                        <select name="activities[{{ $activity->id }}][assigned_to]" class="form-control">
                                                            <option value="">-- Select --</option>
                                                            @foreach($users as $user)
                                                                <option value="{{ $user->id }}" 
                                                                        {{ $activity->assigned_to == $user->id ? 'selected' : '' }}>
                                                                    {{ $user->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td> -->
                                                  
                                                    <!-- <td>
                                                        <input type="number" 
                                                               name="activities[{{ $activity->id }}][expected_time]" 
                                                               class="form-control" 
                                                               value="{{ $activity->expected_time }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" 
                                                               name="activities[{{ $activity->id }}][actual_time]" 
                                                               class="form-control" 
                                                               value="{{ $activity->actual_time }}">
                                                    </td> -->
                                                     
                                                    <td>
                                                        <input type="number" 
                                                               name="activities[{{ $activity->id }}][cost]" 
                                                               class="form-control cost" 
                                                               value="{{ $activity->cost }}"
                                                               data-activity-id="{{ $activity->id }}" readonly>
                                                    </td>
                                                  @php
    $totalAmount = $activity->invoice_amount ?? 0;
    $invoicedAmount = $activity->paid_amount ?? 0;
    $remaining = $totalAmount - $invoicedAmount;
@endphp
             <td>
    <input type="number" 
           class="form-control total-amount" 
           value="{{ $totalAmount }}"
           readonly>
</td>

<td>
    <input type="number" 
           class="form-control invoiced-amount" 
           value="{{ $invoicedAmount }}"
           readonly>
</td>

<td>
    <input type="number" 
           class="form-control amount" 
           value="{{ $remaining > 0 ? $remaining : 0 }}"
           readonly>
</td>

<td>
    <input type="number" 
           class="form-control invoice-amount" 
           value="{{ $remaining > 0 ? $remaining : 0 }}"
           data-activity-id="{{ $activity->id }}">
</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
         <tfoot>
<tr>
    <td colspan="4" class="text-right"><strong>Total:</strong></td>
    <td id="totalOriginalAmount">0.00</td>
    <td id="totalInvoicedAmount">0.00</td>
    <td id="totalAmount">0.00</td>
    <td id="totalInvoiceAmount">0.00</td>
</tr>
</tfoot>

                                    </table>
                                </div>
                                
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" id="selectAllActivities">
                                    <label class="form-check-label" for="selectAllActivities">Select All Activities</label>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Submit Buttons --}}
                        <div class="row mt-4">
                            <div class="col-md-12 text-end">
                                <a href="{{ route('jobs.index') }}" class="btn btn-secondary me-2">Cancel</a>
                                
                                {{-- Create Invoice Button --}}
                                <button type="button" 
                                        id="createInvoiceBtn" 
                                        class="btn btn-success"
                                        data-job-id="{{ $job->id }}"
                                        onclick="prepareInvoiceData()">
                                    Create Invoice
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Hidden form for invoice creation --}}
<form id="invoiceForm" action="{{ route('jobs.create.invoice', $job->id) }}" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="selected_activities_json" id="selectedActivitiesJson">
    <input type="hidden" name="total_invoice_amount" id="totalInvoiceAmountInput">
</form>


<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select All checkbox functionality
    const selectAllCheckbox = document.getElementById('selectAllActivities');
    const activityCheckboxes = document.querySelectorAll('.activity-checkbox');
    
    selectAllCheckbox.addEventListener('change', function() {
        activityCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        calculateTotals();
    });
    
    // Individual checkbox change
    activityCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', calculateTotals);
    });
    
    // Calculate totals when invoice amounts or costs change
    document.querySelectorAll('.invoice-amount, .cost').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });
    
    // Initial calculation
    calculateTotals();
});
document.querySelectorAll('.invoice-amount').forEach(input => {
    input.addEventListener('input', function () {
        const row = this.closest('tr');

        const maxAmount = parseFloat(row.querySelector('.amount').value) || 0;
        let entered = parseFloat(this.value) || 0;

        if (entered > maxAmount) {
            alert('Invoice amount cannot exceed original amount');
            this.value = maxAmount;
        }

        calculateTotals();
    });
});
function calculateTotals() {
    let totalOriginal = 0;
    let totalInvoiced = 0;
    let totalBalance = 0;
    let totalInvoiceAmount = 0;

    document.querySelectorAll('.activity-checkbox:checked').forEach(checkbox => {
        const row = checkbox.closest('tr');

        const original = parseFloat(row.querySelector('.total-amount')?.value) || 0;
        const invoiced = parseFloat(row.querySelector('.invoiced-amount')?.value) || 0;
        const balance = parseFloat(row.querySelector('.amount')?.value) || 0;
        const invoiceAmount = parseFloat(row.querySelector('.invoice-amount')?.value) || 0;

        totalOriginal += original;
        totalInvoiced += invoiced;
        totalBalance += balance;
        totalInvoiceAmount += invoiceAmount;
    });

    document.getElementById('totalOriginalAmount').textContent = totalOriginal.toFixed(2);
    document.getElementById('totalInvoicedAmount').textContent = totalInvoiced.toFixed(2);
    document.getElementById('totalAmount').textContent = totalBalance.toFixed(2);
    document.getElementById('totalInvoiceAmount').textContent = totalInvoiceAmount.toFixed(2);
}

function prepareInvoiceData() {
    const selectedActivities = [];
    let totalInvoiceAmount = 0;

    document.querySelectorAll('.activity-checkbox:checked').forEach(checkbox => {
        const activityId = checkbox.dataset.activityId;
        const activityName = checkbox.dataset.activityName;
        const description = checkbox.dataset.description;

        const invoiceAmountInput = document.querySelector(
            `.invoice-amount[data-activity-id="${activityId}"]`
        );

        const invoiceAmount = parseFloat(invoiceAmountInput?.value) || 0;

        selectedActivities.push({
            id: activityId,
            name: activityName,
            description: description,
            invoice_amount: invoiceAmount
        });

        totalInvoiceAmount += invoiceAmount;
    });

    if (selectedActivities.length === 0) {
        alert('Please select at least one activity to create an invoice.');
        return;
    }

    document.getElementById('selectedActivitiesJson').value =
        JSON.stringify(selectedActivities);

    document.getElementById('totalInvoiceAmountInput').value =
        totalInvoiceAmount;

    document.getElementById('invoiceForm').submit();
}

</script>

<style>
.activity-checkbox {
    transform: scale(1.2);
    cursor: pointer;
}

#totalCost, #totalInvoiceAmount {
    font-weight: bold;
    color: #198754;
    font-size: 1.1em;
}

table tfoot tr td {
    background-color: #f8f9fa;
    font-weight: bold;
}
/* Remove arrows in Chrome, Safari, Edge */
input[type=number]::-webkit-outer-spin-button,
input[type=number]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* Remove arrows in Firefox */
input[type=number] {
    -moz-appearance: textfield;
}
</style>

@endsection