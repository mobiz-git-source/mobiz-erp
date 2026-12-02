@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Jobs from Approved Quotation</h1></div><div class="mz-right"></div></div>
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

          <div class="alert alert-info mb-4">
            <i class="mdi mdi-information-outline"></i>
            <strong>Note:</strong> Jobs will be created separately for each unique trademark.
            @if(count($jobsByTrademark) > 1)
              <span class="badge bg-warning text-dark ms-2">
                {{ count($jobsByTrademark) }} jobs will be created
              </span>
            @endif
          </div>

          <form id="jobForm" action="{{ route('jobs.store.from.quotation') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            @if(session('selected_activity_ids'))
              @foreach(session('selected_activity_ids') as $activityId)
                <input type="hidden" name="selected_activity_ids[]" value="{{ $activityId }}">
              @endforeach
            @endif
            
            <input type="hidden" name="quotation_id_main" value="{{ $quotation->id }}">

            {{-- COMMON HEADER --}}
            <div class="mb-4 p-3 bg-light rounded">
              <div class="row g-3">
                <input type="hidden" name="quotation_id[]" value="{{ $quotation->id }}">
                <input type="hidden" name="customer_id[]" value="{{ $quotation->customer->id }}">

                <div class="col-md-3">
                  <label>Customer</label>
                  <input type="text" class="form-control" value="{{ $quotation->customer->name }}" readonly>
                </div>

                <div class="col-md-3">
                  <label>Quotation #</label>
                  <input type="text" class="form-control" value="{{ $quotation->quotation_no }}" readonly>
                </div>

                <div class="col-md-3">
                  <label>Assigned Type <span class="text-danger">*</span></label>
                  <select name="assigned_type[]" class="form-control" required>
                    <option value="">-- Select Type --</option>
                    <option value="Internal" selected>Internal</option>
                    <option value="Third Party">Third Party</option>
                  </select>
                </div>

                <div class="col-md-3">
                  <label>Assigned To <span class="text-danger">*</span></label>
                  <select name="assigned_to_main" id="assigned_to_main" class="form-control select2" required>
                    <option value="">-- Select --</option>
                    @if(!empty($taskDepartments) && count($taskDepartments) > 0)
                      @foreach($users as $user)
                        <option value="{{ $user->id }}" data-department="{{ $user->payroll->department_id ?? '' }}">
                          {{ $user->name }} 
                          @if($user->payroll && $user->payroll->department)
                            ({{ $user->payroll->department->name }})
                          @endif
                        </option>
                      @endforeach
                    @else
                      @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                      @endforeach
                    @endif
                  </select>
                  @if(!empty($taskDepartments) && count($taskDepartments) > 0)
                    <!-- <small class="text-muted">
                      Showing users from relevant departments ({{ count($taskDepartments) }} department(s))
                    </small> -->
                  @endif
                </div>

                <div class="col-md-4">
                  <label>Expected Date & Time <span class="text-danger">*</span></label>
                  <input type="datetime-local" name="expected_date_main" class="form-control" required>
                </div>

                <div class="col-md-4 d-none" id="partyDiv">
                  <label>Select Party <span class="text-danger">*</span></label>
                  <select name="party_id" id="party_id" class="form-control select2">
                    <option value="">-- Select Party --</option>
                    @foreach($suppliers as $supplier)
                      <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-4">
                  <label>Remarks</label>
                  <textarea name="remarks_main" class="form-control" rows="2" placeholder="Enter job remarks..."></textarea>
                </div>
              </div>
            </div>

            {{-- JOBS PER TRADEMARK --}}
            @foreach($jobsByTrademark as $trademarkId => $trademarkData)
              @php
                $jobsCount = count($trademarkData['details']);
                $existingJob = $trademarkData['existing_job'];
              @endphp

              <div class="job-trademark-section mb-5 border rounded p-3 bg-white shadow-sm" 
                   data-trademark-id="{{ $trademarkId }}">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h5 class="text-primary">
                    <i class="mdi mdi-trademark"></i>
                    Trademark: {{ $trademarkData['trademark_name'] }}
                    @if($existingJob)
                      <span class="badge bg-info ms-2">
                        <i class="mdi mdi-check-circle"></i> Existing Job #{{ $existingJob->job_number }}
                      </span>
                    @else
                      <span class="badge bg-success ms-2">
                        <i class="mdi mdi-plus-circle"></i> New Job
                      </span>
                    @endif
                  </h5>
                  <span class="badge bg-secondary">{{ count($trademarkData['details']) }} detail(s)</span>
                </div>

                <input type="hidden" name="trademark_id_group[]" value="{{ $trademarkId }}">

                @if($existingJob)
                  <input type="hidden" name="existing_job_ids[]" value="{{ $existingJob->id }}">
                @endif

                @foreach($trademarkData['details'] as $dIndex => $detail)
                  <div class="detail-section mb-4 p-3 border rounded bg-light">
                    <h6>Job Master: {{ $detail->job->name ?? 'N/A' }}</h6>
                    
                    <input type="hidden" name="quotation_detail_id[]" value="{{ $detail->id }}">
                    <input type="hidden" name="job_master_id[]" value="{{ $detail->job->id }}">
                    <input type="hidden" name="country_id[]" value="{{ $detail->country->id ?? '' }}">
                    <input type="hidden" name="trademark_id[]" value="{{ $detail->trademark_id }}">
                    <input type="hidden" name="class_id[]" value="{{ $detail->class->id ?? '' }}">
                    <input type="hidden" name="total_time[]" value="{{ $detail->activities->sum('expected_time') }}">

                    <div class="row mb-2">
                      <div class="col-md-4">
                        <label>Country</label>
                        <input type="text" class="form-control" value="{{ $detail->country->name ?? 'N/A' }}" readonly>
                      </div>
                      <div class="col-md-4">
                        <label>Class</label>
                        <input type="text" class="form-control" value="{{ $detail->class->name ?? 'N/A' }}" readonly>
                      </div>
                    </div>

                    {{-- ACTIVITIES TABLE --}}
                    <div class="table-responsive">
                      <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                          <tr>
                            <th>#</th>
                            <th>Activity</th>
                            <th>Cost</th>
                            <th>Invoice Amount</th>
                            <th>VAT Type</th>
                            <th>VAT</th>
                            <th>Total</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach($detail->activities as $aIndex => $activity)
                          <tr>
                            <td>{{ $aIndex + 1 }}</td>
                            <td>
                              <input type="text" class="form-control" 
                                     value="{{ $activity->activity->product->name ?? $activity->activity->name }}" readonly>
                              <input type="hidden" name="quotation_activity_id[{{ $detail->id }}][]" value="{{ $activity->id }}">
                              <input type="hidden" name="activity_id[{{ $detail->id }}][]" value="{{ $activity->activity_id }}">
                              <input type="hidden" name="approved_by_act[{{ $detail->id }}][]" value="{{ Auth::id() }}">
                              <input type="hidden" name="approved_at_act[{{ $detail->id }}][]" value="{{ date('Y-m-d H:i:s') }}">
                              <input type="hidden" name="currency_id[{{ $detail->id }}][]" value="{{ $activity->currency_id }}">
                            </td>
                            <td>
                              <input type="number" name="cost[{{ $detail->id }}][]" 
                                     class="form-control text-end" value="{{ $activity->cost }}" readonly>
                            </td>
                            <td>
                              <input type="number" name="invoice_amount[{{ $detail->id }}][]" 
                                     class="form-control text-end" value="{{ $activity->amount }}" readonly>
                            </td>
                            <td>
                              <input type="hidden" name="vat_type[{{ $detail->id }}][]" value="{{ $activity->vat_type ?? 'vat' }}">
                              @if(($activity->vat_type ?? 'vat') == 'no_vat')
                                <span class="badge bg-secondary">No VAT</span>
                              @else
                                <span class="badge bg-success">VAT</span>
                              @endif
                            </td>
                            <td>
                              <input type="number" name="tax[{{ $detail->id }}][]" 
                                     class="form-control text-end" value="{{ $activity->tax }}" readonly>
                            </td>
                            <td>
                              <input type="number" name="total_amount[{{ $detail->id }}][]" 
                                     class="form-control text-end" value="{{ $activity->total_amount }}" readonly>
                            </td>
                          </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  </div>
                @endforeach
              </div>
            @endforeach

            <div class="mt-4 text-end">
              <button type="submit" id="submitBtn" class="btn btn-success">
                <i class="mdi mdi-check-circle"></i> Create Jobs
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Party field toggle
    const assignedType = document.querySelector('select[name="assigned_type[]"]');
    const partyDiv = document.getElementById('partyDiv');
    const partySelect = document.getElementById('party_id');

    function togglePartyField() {
        if (assignedType && assignedType.value === 'Third Party') {
            partyDiv.classList.remove('d-none');
            partySelect.setAttribute('required', 'required');
        } else {
            partyDiv.classList.add('d-none');
            partySelect.removeAttribute('required');
            partySelect.value = '';
        }
    }

    if (assignedType) {
        assignedType.addEventListener('change', togglePartyField);
        togglePartyField();
    }

    // Initialize select2
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('.select2').select2({
            placeholder: "-- Select --",
            allowClear: true,
            width: '100%'
        });
    }
});
</script>

<style>
.job-trademark-section {
  border-left: 4px solid #4a90e2 !important;
}
.detail-section {
  border-left: 4px solid #e2e8f0 !important;
}
</style>
@endsection