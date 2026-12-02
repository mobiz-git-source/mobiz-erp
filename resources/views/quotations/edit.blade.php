@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit quotation {{ $quotation->quotation_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          {{-- Validation Errors --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success">
              {{ session('success') }}
            </div>
          @endif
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

          <form action="{{ route('quotations.update', $quotation->id) }}" method="POST" id="quotationForm">
            @csrf
            @method('PUT')

            <div class="row mb-3">
              <div class="col-md-4">
                <label>Customer</label>
                <select name="customer_id" class="form-control select2-customer" required>
                  <option value="">Select</option>
                  @foreach($customers as $cust)
                    <option value="{{ $cust->id }}" {{ $quotation->customer_id == $cust->id ? 'selected' : '' }}>
                      {{ $cust->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-3">
                <label>Contact Person</label>
                <select name="contact_person_id" class="form-control select2-contact" required>
                  <option value="">Select contact</option>
                </select>
              </div>

              <div class="col-md-3">
                <label>Valid Until</label>
                <input type="date" name="valid_until" class="form-control" value="{{ $quotation->valid_until }}">
              </div>
              <div class="col-md-2">
    <label>Fast Track</label>
    <select name="fast_track" class="form-control">
        <option value="No" {{ old('fast_track', $quotation->fast_track ?? 'No') == 'No' ? 'selected' : '' }}>No</option>
        <option value="Yes" {{ old('fast_track', $quotation->fast_track ?? 'No') == 'Yes' ? 'selected' : '' }}>Yes</option>
    </select>
</div>

               
              <div class="col-md-3">
                <label>Customer Status</label>
                <select name="customer_status" class="form-control">
                  <option value="Not Sent" {{ $quotation->customer_status == 'Not Sent' ? 'selected' : '' }}>Not Sent</option>
                  <option value="Sent" {{ $quotation->customer_status == 'Sent' ? 'selected' : '' }}>Sent</option>
                  <option value="Revision Requested" {{ $quotation->customer_status == 'Revision Requested' ? 'selected' : '' }}>Revision Requested</option>
                  <option value="Approved" {{ $quotation->customer_status == 'Approved' ? 'selected' : '' }}>Approved</option>
                  <option value="Rejected" {{ $quotation->customer_status == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
              </div>
              <div class="col-md-3">
                <label>Internal Status</label>
                <select name="status" class="form-control" 
                    {{ in_array($quotation->status, ['Draft', 'Awaiting Approval - internal', 'Approved - internal', 'Approved', 'Revision Required','Rejected']) ? 'disabled' : '' }}
                    required>
                  <option value="Draft" {{ $quotation->status == 'Draft' ? 'selected' : '' }}>Draft</option>
                  <option value="Awaiting Approval - internal" {{ $quotation->status == 'Awaiting Approval - internal' ? 'selected' : '' }}>Awaiting Approval</option>
                  <option value="Approved - internal" {{ $quotation->status == 'Approved - internal' ? 'selected' : '' }}>Approved</option>
                  <option value="Revision Required" {{ $quotation->status == 'Revision Required' ? 'selected' : '' }}>Revision Required</option>
                  <option value="Rejected" {{ $quotation->status == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                
                @if(in_array($quotation->status, ['Draft', 'Awaiting Approval - internal', 'Approved - internal', 'Approved', 'Revision Required','Rejected']))
                  <input type="hidden" name="status" value="{{ $quotation->status }}">
                @endif
              </div>
              <div class="col-md-12">
                <label>Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" placeholder="Enter remarks...">
                  {{ old('remarks', $quotation->remarks ?? '') }}
                </textarea>
              </div>
            </div>
            @if($quotation->status == 'Revision Required' && $quotation->revision_remarks)
              <div class="col-md-12 mt-2">
                <div class="alert alert-warning">
                  <strong>Revision Remarks:</strong><br>
                  {{ $quotation->revision_remarks }}
                </div>
              </div>
            @endif
            @if($quotation->status == 'Rejected' && $quotation->rejection_remarks)
              <div class="col-md-12 mt-2">
                <div class="alert alert-danger">
                  <strong>Rejection Reason:</strong><br>
                  {{ $quotation->rejection_remarks }}
                </div>
              </div>
            @endif

            <hr>
            <h5>Quotation Details</h5>

            <div id="job-sections">
              @foreach($quotation->details as $dIdx => $detail)
                <div class="job-section border rounded p-3 mb-4" id="job-section-{{ $dIdx }}" data-job-index="{{ $dIdx }}">
                  <div class="d-flex justify-content-between align-items-center">
                    <h5>Job #{{ $loop->iteration }}</h5>
                    @if($quotation->status != 'Approved - internal')
                      @if(count($quotation->details) > 1)
                        <button type="button" class="btn btn-danger btn-sm remove-job">Remove</button>
                      @endif
                    @endif
                  </div>

                  <div class="row mt-3">
                    <div class="col-md-3">
                      <input type="hidden" name="jobs[{{ $dIdx }}][detail_id]" value="{{ $detail->id }}">
                      <label>Job</label>
                      <select name="jobs[{{ $dIdx }}][job_id]" class="form-control job-select" required>
                        <option value="">Select</option>
                        @foreach($jobs as $job)
                          <option value="{{ $job->id }}" {{ $detail->job_id == $job->id ? 'selected' : '' }}>
                            {{ $job->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3">
                      <label>Trademark</label>
                      <select name="jobs[{{ $dIdx }}][trademark_id]" class="form-control trademark-select" data-job-index="{{ $dIdx }}" required>
                        <option value="">Select Trademark </option>
                        @if($detail->trademark_id)
                          <option value="{{ $detail->trademark_id }}" selected>
                            {{ $detail->trademark ? $detail->trademark->trademark : 'Loading...' }}
                          </option>
                        @endif
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label>Country</label>
                      <select name="jobs[{{ $dIdx }}][country_id]" class="form-control" required>
                        <option value="">Select</option>
                        @foreach($countries as $country)
                          <option value="{{ $country->id }}" {{ $detail->country_id == $country->id ? 'selected' : '' }}>
                            {{ $country->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-2"> 
                      <label>Class</label>
                      <select name="jobs[{{ $dIdx }}][class_id]" class="form-control class-select" required>
                        <option value="">Select</option>
                        @foreach($classes as $class)
                          <option value="{{ $class->id }}"
                            data-description="{{ $class->description ?? '' }}"
                            {{ $detail->class_id == $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-2">
                      <label>Currency</label>
                      <select name="jobs[{{ $dIdx }}][currency_id]" class="form-control job-currency" data-job-index="{{ $dIdx }}">
                        <option value="">Select</option>
                        @foreach($currencies as $currency)
                          <option value="{{ $currency->id }}" {{ $detail->currency_id == $currency->id ? 'selected' : '' }}>
                            {{ $currency->code }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                 <div class="row mt-3">
    <div class="col-md-12">
        <label>Class Description</label>
        <textarea id="class-description-{{ $dIdx }}"
            class="form-control class-description"
            name="jobs[{{ $dIdx }}][class_description]">{{ trim(old('jobs.' . $dIdx . '.class_description', $detail->class_description)) }}</textarea>
    </div>
</div>

                  {{-- Activities --}}
                  <div class="mt-3" id="activities-container-{{ $dIdx }}">
{{-- Activities --}}
<div class="mt-3" id="activities-container-{{ $dIdx }}">
    @foreach($detail->activities as $aIdx => $act)
        @php
            $includeInQuotation = $act->activity && $act->activity->include_in_quotation == 1;
            $isApproved = $act->status === 'Approved';
            $isPending = $act->status === 'Pending';
            $vatPercentage = $act->activity && $act->activity->product 
                ? ($act->activity->product->taxx->percentage ?? 0) 
                : 0;
            $vatType = $act->vat_type ?? 'vat';
            
            // Calculate display tax based on VAT type
            $amount = $act->amount ?? 0;
            if ($vatType === 'no_vat') {
                $displayTax = 0;
            } else {
                $displayTax = ($act->tax !== null && $act->tax !== '') 
                    ? $act->tax 
                    : ($amount * $vatPercentage) / 100;
            }
            $currencyDecimals = $act->currency->no_of_decimals 
                ?? \App\Models\Currancy::where('is_default', 1)
                   ->where('store_id', auth()->user()->store_id)
                   ->whereNull('deleted_at')
                   ->value('no_of_decimals') 
                ?? 2;
        @endphp

        @if($includeInQuotation)
            {{-- VISIBLE ACTIVITY --}}
            <div class="border rounded p-3 mb-3 {{ $isApproved ? 'bg-light' : '' }}">
                <div class="d-flex justify-content-between align-items-center">
                    <h6>
                        {{ $act->activity && $act->activity->product 
                            ? $act->activity->product->name 
                            : 'No Product' }}
                    </h6>  
                    <div>
                        @if($quotation->status === 'Approved - internal' && $isPending)
                            <label class="approve-label">
                                <input type="checkbox"
                                    class="approve-checkbox"
                                    data-group-id="{{ $act->group_id }}"
                                    name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][approved]"
                                    value="1"
                                    {{ $act->approved ? 'checked' : '' }}>
                                <span class="text-success fw-bold">Approve</span>
                            </label>
                        @elseif($isApproved)
                            <span class="badge bg-success">✓ Already Approved</span>
                        @else
                            <span class="badge bg-secondary">{{ $act->status }}</span>
                        @endif
                    </div>
                </div>
                
                <h6>
                    <span style="color:#000;">Group:</span>
                    <span style="color:#dc3545;">
                        {{ $act->activity && $act->activity->group
                            ? $act->activity->group->name
                            : 'No Group' }}
                    </span>
                </h6>

                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][id]" value="{{ $act->id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][activity_id]" value="{{ $act->activity_id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][group_id]" value="{{ $act->group_id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][vat_percentage]" value="{{ $vatPercentage }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][group_id]" value="{{ $act->activity->group->id }}">
                
                <div class="row mt-2">
                    <div class="col-md-2">
                        <label>Cost</label>
                        <input type="number" step="0.01" class="form-control"
                               name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][cost]"
                               value="{{ $act->cost }}" {{ $isApproved ? 'readonly' : '' }}>
                    </div>
                    
                    <div class="col-md-2">
                        <label>Currency</label>
                        <select name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][currency_id]"
                                class="form-control currency-select"
                                {{ $isApproved ? 'disabled' : '' }}>
                            <option value="">Select Currency</option>
                            @foreach($currencies as $currency)
                                <option value="{{ $currency->id }}"
                                    {{ $act->currency_id == $currency->id ? 'selected' : '' }}>
                                    {{ $currency->code }}
                                </option>
                            @endforeach
                        </select>
                        
                        @if($isApproved)
                            <input type="hidden" 
                                   name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][currency_id]"
                                   value="{{ $act->currency_id }}"
                                   class="currency-hidden">
                        @endif
                    </div>
                    <div class="col-md-2">
                        <label>Amount</label>
                        <input type="number" step="0.01" 
                               class="form-control amount-input"
                               data-job-index="{{ $dIdx }}"
                               data-activity-index="{{ $aIdx }}"
                               data-vat-percentage="{{ $vatPercentage }}"
                               name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][amount]"
                               value="{{ number_format($act->amount ?? 0, $currencyDecimals, '.', '') }}" 
                               {{ $isApproved ? 'readonly' : '' }}>
                    </div>
                    <div class="col-md-1">
                        <label>VAT Type</label>
                        <select class="form-control vat-type"
                            name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][vat_type]"
                            data-job-index="{{ $dIdx }}"
                            data-activity-index="{{ $aIdx }}"
                            {{ $isApproved ? 'disabled' : '' }}>
                            <option value="vat" {{ ($act->vat_type ?? 'vat') == 'vat' ? 'selected' : '' }}>
                                VAT
                            </option>
                            <option value="no_vat" {{ ($act->vat_type ?? 'vat') == 'no_vat' ? 'selected' : '' }}>
                                No VAT
                            </option>
                        </select>

                        @if($isApproved)
                            <input type="hidden"
                                name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][vat_type]"
                                value="{{ $act->vat_type ?? 'vat' }}">
                        @endif
                    </div>
                    <div class="col-md-1">
                        <label>VAT ({{ $vatPercentage }}%)</label>
                        <input type="number" step="0.01" 
                               class="form-control vat-amount"
                               id="vat-{{ $dIdx }}-{{ $aIdx }}"
                               name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][tax]"
                               value="{{ number_format($displayTax, 2, '.', '') }}">
                    </div>
                    <div class="col-md-2">
                        <label>Total</label>
                        <input type="number" step="0.01" 
                               class="form-control total-amount"
                               readonly
                               id="total-{{ $dIdx }}-{{ $aIdx }}"
                               name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][total_amount]"
                               value="{{ $act->total_amount ?? 0 }}">
                    </div>
              
                    <div class="col-md-2">
                        <label>Status</label>
                        <select name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][status]"
                                class="form-control status-select" 
                                readonly
                                disabled>
                            <option value="Pending" {{ $act->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                            <option value="Approved" {{ $act->status == 'Approved' ? 'selected' : '' }}>Approved</option>
                            <option value="Rejected" {{ $act->status == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                        @if($isApproved)
                            <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][status]" value="Approved">
                            <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][cost]" value="{{ $act->cost }}">
                        @endif
                    </div>
                </div>
            </div>
        @else
            {{-- ❌ NOT INCLUDED IN QUOTATION - Add hidden inputs for all data --}}
            <div class="hidden-activity-wrapper">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][id]" value="{{ $act->id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][activity_id]" value="{{ $act->activity_id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][group_id]" value="{{ $act->group_id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][vat_percentage]" value="{{ $vatPercentage }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][cost]" value="{{ $act->cost }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][currency_id]" value="{{ $act->currency_id }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][amount]" value="{{ $act->amount ?? 0 }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][vat_type]" value="{{ $act->vat_type ?? 'vat' }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][tax]" value="{{ $displayTax }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][total_amount]" value="{{ $act->total_amount ?? 0 }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][status]" value="{{ $act->status }}">
                <input type="hidden" name="jobs[{{ $dIdx }}][activities][{{ $aIdx }}][approved]" value="{{ $act->approved ?? 0 }}">
            </div>
        @endif
    @endforeach
</div>
                  </div>
                </div>
              @endforeach
            </div>

            @if($quotation->status !== 'Rejected')
              <button type="button" id="addJobBtn" class="btn btn-outline-primary mb-3">+ Add Job</button>
            @endif

            <div class="mt-4 text-end">
              {{-- DRAFT --}}
              @if(in_array($quotation->status, ['Draft', 'Revision Required']))
                <button type="submit" name="action" value="update" class="btn btn-primary">
                  Update Quotation
                </button>
                <button type="button" id="sendForApprovalBtn" class="btn btn-warning">
                  Send for Approval
                </button>
              @endif
            
              {{-- AWAITING APPROVAL --}}
              @if(in_array($quotation->status, ['Awaiting Approval - internal']))
                <div class="row mb-3">
                  <div class="col-md-12">
                    <button type="submit" name="action" value="update" class="btn btn-primary">
                      Update Quotation
                    </button>
                    <button type="button" id="revisionBtn" class="btn btn-warning">
                      Revision
                    </button>
                    <button type="button" id="rejectBtn" class="btn btn-danger">
                      Reject
                    </button>
                    <button type="submit" name="action" value="approve_internal" class="btn btn-success">
                      Approve
                    </button>
                  </div>
                </div>
              @endif

              @if($quotation->status == 'Approved - internal')
                <div class="d-flex justify-content-left gap-2">
                  <button type="submit" name="action" value="update" class="btn btn-primary">
                    Update Quotation
                  </button>
                  <button type="submit" name="action" value="approve_and_create" class="btn btn-success">
                    Approve and Create Job
                  </button>
                </div>
              @endif
            </div>
          </form>

          {{-- Approver Selection Modal --}}
          <div class="modal fade" id="approverModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Select Approver</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <div class="form-group">
                    <label for="approver_id">Please select an approver:</label>
                    <select id="approver_id" class="form-control select2-approver" style="width: 100%;">
                      <option value="">Select Approver</option>
                      @foreach($approvers as $approver)
                        <option value="{{ $approver->id }}">{{ $approver->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                  <button type="button" id="submitApproverBtn" class="btn btn-warning">Send for Approval</button>
                </div>
              </div>
            </div>
          </div>

          {{-- Revision Remarks Modal --}}
          <div class="modal fade" id="revisionModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Revision Remarks</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <div class="form-group">
                    <label for="revision_remarks">Please provide revision remarks:</label>
                    <textarea id="revision_remarks" class="form-control" rows="4" 
                              placeholder="Describe what changes are needed..."></textarea>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="button" id="submitRevisionBtn" class="btn btn-warning">Submit Revision</button>
                </div>
              </div>
            </div>
          </div>

          {{-- Rejection Remarks Modal --}}
          <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Rejection Remarks</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                  <div class="form-group">
                    <label for="reject_remarks">Please provide rejection reason:</label>
                    <textarea id="reject_remarks" class="form-control" rows="4" 
                              placeholder="Describe why this quotation is being rejected..."></textarea>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="button" id="submitRejectBtn" class="btn btn-danger">Submit Rejection</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .approve-label {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .approve-label input[type="checkbox"] {
    accent-color: green;
    transform: scale(1.2);
  }
  .approve-label .text-success {
    color: #28a745 !important;
    font-weight: 600;
  }
  .bg-light {
    background-color: #f8f9fa !important;
  }
  .job-section.has-approvals {
    border-left: 4px solid #28a745 !important;
  }
  input[type=number]::-webkit-inner-spin-button,
  input[type=number]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number] {
    -moz-appearance: textfield;
  }
</style>
@endsection

@section('script')
<script>
$(document).ready(function () {
    $('.select2-customer').select2({
        placeholder: 'Select customer',
        allowClear: true,
        width: '100%'
    });
    
    $('.select2-contact').select2({
        placeholder: 'Select contact',
        allowClear: true,
        width: '100%'
    });
    
    $('.trademark-select').select2({
        placeholder: 'Select trademark ',
        allowClear: true,
        width: '100%'
    });

    const contactUrlTemplate = "{{ route('customers.contacts', ['customer' => ':id']) }}";
    const selectedContactId = "{{ $selectedContactId ?? '' }}";

    function loadContacts(customerId, selectedId = null) {
        const contactSelect = $('.select2-contact');
        contactSelect.empty().append('<option value="">Select contact</option>');

        if (!customerId) return;

        $.get(contactUrlTemplate.replace(':id', customerId), function (data) {
            data.forEach(contact => {
                const selected = selectedId == contact.id ? 'selected' : '';
                contactSelect.append(`<option value="${contact.id}" ${selected}>${contact.name}</option>`);
            });
            contactSelect.trigger('change');
        });
    }

    const initialCustomerId = $('.select2-customer').val();
    if (initialCustomerId) {
        loadContacts(initialCustomerId, selectedContactId);
    }

    $('.select2-customer').on('change', function () {
        loadContacts($(this).val(), null);
    });
});

let jobCount = {{ count($quotation->details) }};
let trademarkCache = {};
let initialTrademarks = {};

$(document).ready(function () {
    $('.trademark-select').each(function () {
        const name = $(this).attr('name');
        const match = name.match(/jobs\[(\d+)\]/);
        if (!match) return;
        const jobIndex = match[1];
        const selectedOption = $(this).find('option:selected');
        if (selectedOption.val()) {
            initialTrademarks[jobIndex] = {
                id: selectedOption.val(),
                name: selectedOption.text()
            };
        }
    });
    
    $('.job-section').each(function() {
        const $section = $(this);
        const jobIndex = $section.data('job-index');
        if (jobIndex != 0) {
            const $trademarkSelect = $(`select[name="jobs[${jobIndex}][trademark_id]"]`);
            const $hiddenInput = $(`.trademark-hidden-${jobIndex}`);
            if ($hiddenInput.length === 0 && $trademarkSelect.length) {
                $trademarkSelect.after(`<input type="hidden" name="jobs[${jobIndex}][trademark_id]" class="trademark-hidden-${jobIndex}" value="${$trademarkSelect.val() || ''}">`);
            }
        }
    });
    
    // Force recalculate all existing activities on page load
    setTimeout(function() {
        forceRecalculateAllActivities();
    }, 100);
});

function forceRecalculateAllActivities() {
    console.log('Force recalculating all existing activities...');
    
    $('.border').each(function() {
        const $activity = $(this);
        const $vatType = $activity.find('.vat-type');
        if (!$vatType.length) return;
        
        const jobIndex = $vatType.data('job-index');
        const activityIndex = $vatType.data('activity-index');
        const $amountInput = $activity.find('.amount-input');
        if (!$amountInput.length) return;
        
        const amount = parseFloat($amountInput.val()) || 0;
        const vatPercentage = parseFloat($amountInput.data('vat-percentage')) || 0;
        const vatTypeValue = $vatType.val();
        
        let vatAmount = 0;
        if (vatTypeValue === 'vat') {
            vatAmount = (amount * vatPercentage) / 100;
        }
        
        const totalAmount = amount + vatAmount;
        
        const $vatField = $activity.find('.vat-amount');
        if ($vatField.length) {
            $vatField.val(vatAmount.toFixed(2));
        }
        
        const $totalField = $activity.find('.total-amount');
        if ($totalField.length) {
            $totalField.val(totalAmount.toFixed(2));
        }
        
        let $taxHidden = $activity.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][tax]"]`);
        if ($taxHidden.length) {
            $taxHidden.val(vatAmount.toFixed(2));
        }
        
        let $totalHidden = $activity.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]"]`);
        if ($totalHidden.length) {
            $totalHidden.val(totalAmount.toFixed(2));
        }
    });
}

$('#addJobBtn').click(function() {
    jobCount++;
    const currentJobCount = jobCount;
    
    const html = `
    <div class="job-section border rounded p-3 mb-4" id="job-section-${currentJobCount}" data-job-index="${currentJobCount}">
        <div class="d-flex justify-content-between align-items-center">
            <h5>Job #${currentJobCount}</h5>
            <button type="button" class="btn btn-danger btn-sm remove-job">Remove</button>
        </div>

        <div class="row mt-3">
            <div class="col-md-3">
                <label>Job</label>
                <select name="jobs[${currentJobCount}][job_id]" class="form-control job-select" required>
                    <option value="">Select</option>
                    @foreach($jobs as $job)
                        <option value="{{ $job->id }}">{{ $job->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>Trademark</label>
                <select name="jobs[${currentJobCount}][trademark_id]" class="form-control trademark-select" data-job-index="${currentJobCount}" required>
                    <option value="">Select Trademark</option>
                </select>
            </div>
            <div class="col-md-2">
                <label>Country</label>
                <select name="jobs[${currentJobCount}][country_id]" class="form-control country-select" required>
                    <option value="">Select</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Class</label>
                <select name="jobs[${currentJobCount}][class_id]" class="form-control class-select" required data-job-index="${currentJobCount}">
                    <option value="">Select</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" data-description="{{ $class->description ?? '' }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Currency</label>
                <select name="jobs[${currentJobCount}][currency_id]" class="form-control job-currency" data-job-index="${currentJobCount}">
                    <option value="">Select</option>
                    @foreach($currencies as $currency)
                        <option value="{{ $currency->id }}">{{ $currency->code }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-12">
                <label>Class Description</label>
                <textarea id="class-description-${currentJobCount}" 
                          class="form-control class-description" 
                          rows="2" 
                          placeholder="Select a class to see description" 
                          name="jobs[${currentJobCount}][class_description]"></textarea>
            </div>
        </div>

        <div class="mt-3" id="activities-container-${currentJobCount}">
            <p class="text-muted">Select a job to load activities...</p>
        </div>
    </div>`;
    
    $('#job-sections').append(html);
    
    $(`[name="jobs[${currentJobCount}][job_id]"]`).select2({
        placeholder: 'Select job',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${currentJobCount}][country_id]"]`).select2({
        placeholder: 'Select country',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${currentJobCount}][class_id]"]`).select2({
        placeholder: 'Select class',
        allowClear: true,
        width: '100%'
    });
    
    const $trademarkSelect = $(`[name="jobs[${currentJobCount}][trademark_id]"]`);
    $trademarkSelect.select2({
        placeholder: 'Select trademark',
        allowClear: true,
        width: '100%'
    });
    
    const selectedCustomerId = $('.select2-customer').val();
    if (selectedCustomerId) {
        if (trademarkCache[selectedCustomerId]) {
            $trademarkSelect.empty().append('<option value="">Select Trademark</option>');
            trademarkCache[selectedCustomerId].forEach(trademark => {
                $trademarkSelect.append(`<option value="${trademark.id}">${trademark.trademark}</option>`);
            });
            $trademarkSelect.trigger('change');
        } else {
            $trademarkSelect.html('<option value="">Loading trademarks...</option>');
            fetchTrademarksForCustomer(selectedCustomerId, currentJobCount);
        }
    }
});

$(document).on('click', '.remove-job', function() {
    if ($('.job-section').length > 1) {
        $(this).closest('.job-section').remove();
    } else {
        alert('At least one job section is required.');
    }
});

$(document).on('change', '.select2-customer', function() {
    const customerId = $(this).val();
    updateAllTrademarkSelects(customerId);
});

function fetchTrademarksForCustomer(customerId, specificJobIndex = null) {
    const trademarkUrl = "{{ route('customers.trademarks', ['customer' => ':id']) }}";
    
    $.ajax({
        url: trademarkUrl.replace(':id', customerId),
        method: 'GET',
        dataType: 'json',
        success: function(data) {
            trademarkCache[customerId] = data;
            if (specificJobIndex !== null) {
                updateSingleTrademarkSelect(specificJobIndex, data);
            } else {
                $('.trademark-select').each(function(index) {
                    updateSelectWithTrademarks($(this), data, index);
                });
            }
        },
        error: function() {
            const errorHtml = '<option value="">Error loading trademarks</option>';
            if (specificJobIndex !== null) {
                $(`[name="jobs[${specificJobIndex}][trademark_id]"]`).html(errorHtml).trigger('change');
            } else {
                $('.trademark-select').each(function() {
                    $(this).html(errorHtml).trigger('change');
                });
            }
        }
    });
}

function updateAllTrademarkSelects(customerId) {
    if (!customerId) {
        $('.trademark-select').each(function(index) {
            $(this).empty().append('<option value="">Select Trademark </option>').trigger('change');
        });
        return;
    }
    
    $('.trademark-select').each(function() {
        $(this).html('<option value="">Loading trademarks...</option>').trigger('change');
    });
    
    if (trademarkCache[customerId]) {
        $('.trademark-select').each(function(index) {
            updateSelectWithTrademarks($(this), trademarkCache[customerId], index);
        });
    } else {
        fetchTrademarksForCustomer(customerId);
    }
}

function updateSingleTrademarkSelect(jobIndex, trademarks) {
    const $select = $(`[name="jobs[${jobIndex}][trademark_id]"]`);
    updateSelectWithTrademarks($select, trademarks, jobIndex);
}

function updateSelectWithTrademarks($select, trademarks, jobIndex) {
    const initial = initialTrademarks[jobIndex];
    let $hidden = $(`.trademark-hidden-${jobIndex}`);
    
    if ($hidden.length === 0 && jobIndex != 0) {
        $hidden = $(`.trademark-hidden-${jobIndex}`);
    }
    
    $select.empty().append('<option value="">Select Trademark</option>');
    
    trademarks.forEach(trademark => {
        const selected = initial && trademark.id == initial.id ? 'selected' : '';
        $select.append(`<option value="${trademark.id}" ${selected}>${trademark.trademark}</option>`);
    });
    
    if (initial && !trademarks.some(t => t.id == initial.id)) {
        $select.append(`<option value="${initial.id}" selected>${initial.name} (Old)</option>`);
    }
    
    $select.trigger('change');
    
    $select.off('change.hiddenSync').on('change.hiddenSync', function() {
        if ($hidden.length) {
            $hidden.val($(this).val());
        } else if (jobIndex == 0) {
            $('.trademark-select').each(function() {
                const idx = $(this).data('job-index');
                if (idx != 0) {
                    const $otherHidden = $(`.trademark-hidden-${idx}`);
                    if ($otherHidden.length) {
                        $otherHidden.val($(this).val());
                    }
                }
            });
        }
    });
}

$(document).on('change', '.job-select', function() {
    const jobId = $(this).val();
    const container = $(this).closest('.job-section').find('[id^="activities-container"]');
    const sectionIndex = $(this).attr('name').match(/\d+/)[0];
    if (!jobId) {
        container.html('<p class="text-muted">Select a job to load activities...</p>');
        return;
    }
    container.html('<p>Loading...</p>');

    $.get("{{ url('get-job-activities') }}/" + jobId, function(data) {
        container.empty();
        if (data.length === 0) {
            container.append('<p>No activities found.</p>');
            return;
        }
      data.forEach((act, idx) => {

 const vatPercentage = act.product &&
                      act.product.taxx &&
                      act.product.taxx.percentage
    ? act.product.taxx.percentage
    : 0;

    const productName = act.product ? act.product.name : act.name;

    const defaultVatType = vatPercentage > 0 ? 'vat' : 'no_vat';

    const jobCurrency =
        $(`select[name="jobs[${sectionIndex}][currency_id]"]`).val() || '';

    // HIDDEN ACTIVITIES
    if (act.include_in_quotation == 0) {

        container.append(`
            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][activity_id]"
                   value="${act.id}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][group_id]"
                   value="${act.group_id}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][currency_id]"
                   value="${jobCurrency}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][cost]"
                   value="${act.cost || 0}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][amount]"
                   value="0">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][tax]"
                   value="0">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][total_amount]"
                   value="0">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][status]"
                   value="Pending"
                   class="hidden-status-input"
                   data-group-id="${act.group_id}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][approved]"
                   value="0"
                   class="hidden-approved-input"
                   data-group-id="${act.group_id}">

            <input type="hidden"
                   name="jobs[${sectionIndex}][activities][${idx}][vat_type]"
                   value="no_vat">
        `);

        return;
    }

    // VISIBLE ACTIVITIES
    const html = `
    <div class="border rounded p-3 mb-3"
         id="activity-${sectionIndex}-${idx}"
         data-group-id="${act.group_id}">

        <div class="d-flex justify-content-between align-items-center">
            <h6>${productName}</h6>

            <div>
                <label class="approve-label">
                    <input type="checkbox"
                           class="approve-checkbox"
                           data-group-id="${act.group_id}"
                           name="jobs[${sectionIndex}][activities][${idx}][approved]"
                           value="1">

                    <span class="text-success fw-bold">Approve</span>
                </label>
            </div>
        </div>

        <h6>
            <span style="color:#000;">Group:</span>
            <span style="color:#dc3545;">
                ${act.group ? act.group.name : 'N/A'}
            </span>
        </h6>

        <input type="hidden"
               name="jobs[${sectionIndex}][activities][${idx}][activity_id]"
               value="${act.id}">

        <input type="hidden"
               name="jobs[${sectionIndex}][activities][${idx}][group_id]"
               value="${act.group_id}">

        <input type="hidden"
               name="jobs[${sectionIndex}][activities][${idx}][vat_percentage]"
               value="${vatPercentage}">

        <div class="row mt-2">

            <div class="col-md-2">
                <label>Cost</label>

                <input type="number"
                       step="0.01"
                       class="form-control"
                       name="jobs[${sectionIndex}][activities][${idx}][cost]"
                       value="${act.cost}">
            </div>

            <div class="col-md-2">
                <label>Currency</label>

                <select name="jobs[${sectionIndex}][activities][${idx}][currency_id]"
                        class="form-control currency-select">

                    <option value="">Select Currency</option>

                    @foreach($currencies as $currency)
                        <option value="{{ $currency->id }}"
                            ${jobCurrency == "{{ $currency->id }}" ? 'selected' : ''}>
                            {{ $currency->code }}
                        </option>
                    @endforeach

                </select>
            </div>

            <div class="col-md-2">
                <label>Amount</label>

                <input type="number"
                       step="0.01"
                       class="form-control amount-input"
                       data-job-index="${sectionIndex}"
                       data-activity-index="${idx}"
                       data-vat-percentage="${vatPercentage}"
                       name="jobs[${sectionIndex}][activities][${idx}][amount]"
                       value="0">
            </div>

            <div class="col-md-1">
                <label>VAT Type</label>

                <select class="form-control vat-type"
                        name="jobs[${sectionIndex}][activities][${idx}][vat_type]"
                        data-job-index="${sectionIndex}"
                        data-activity-index="${idx}">

                    <option value="vat"
                        ${defaultVatType === 'vat' ? 'selected' : ''}>
                        VAT
                    </option>

                    <option value="no_vat"
                        ${defaultVatType === 'no_vat' ? 'selected' : ''}>
                        No VAT
                    </option>
                </select>
            </div>

            <div class="col-md-1">
                <label>VAT (${vatPercentage}%)</label>

                <input type="number"
                       step="0.01"
                       class="form-control vat-amount"
                       id="vat-${sectionIndex}-${idx}"
                       name="jobs[${sectionIndex}][activities][${idx}][tax]"
                       value="0">
            </div>

            <div class="col-md-2">
                <label>Total</label>

                <input type="number"
                       step="0.01"
                       class="form-control total-amount"
                       readonly
                       id="total-${sectionIndex}-${idx}"
                       name="jobs[${sectionIndex}][activities][${idx}][total_amount]"
                       value="0">
            </div>

            <div class="col-md-2">
                <label>Status</label>

                <select name="jobs[${sectionIndex}][activities][${idx}][status]"
                        class="form-control"
                        readonly
                        disabled>

                    <option value="Pending" selected>Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
        </div>
    </div>`;

    container.append(html);
});
        
        $('.currency-select').select2({
            placeholder: 'Select currency',
            allowClear: true,
            width: '100%'
        });
    });
});

$(document).on('input', '.amount-input', function () {
    const $amountInput = $(this);
    const amount = parseFloat($amountInput.val()) || 0;
    const vatPercentage = parseFloat($amountInput.data('vat-percentage')) || 0;
    const jobIndex = $amountInput.data('job-index');
    const activityIndex = $amountInput.data('activity-index');
    
    const $vatType = $(`.vat-type[data-job-index="${jobIndex}"][data-activity-index="${activityIndex}"]`);
    const vatType = $vatType.val();
    
    let vatAmount = 0;
    if (vatType === 'vat') {
        vatAmount = (amount * vatPercentage) / 100;
    }
    
    const totalAmount = amount + vatAmount;
    
    $(`#vat-${jobIndex}-${activityIndex}`).val(vatAmount.toFixed(2));
    $(`#total-${jobIndex}-${activityIndex}`).val(totalAmount.toFixed(2));
    
    const $activityDiv = $amountInput.closest('.border');
    
    let $taxHidden = $activityDiv.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][tax]"]`);
    if ($taxHidden.length === 0) {
        $activityDiv.append(`<input type="hidden" name="jobs[${jobIndex}][activities][${activityIndex}][tax]" value="${vatAmount.toFixed(2)}">`);
    } else {
        $taxHidden.val(vatAmount.toFixed(2));
    }
    
    let $totalHidden = $activityDiv.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]"]`);
    if ($totalHidden.length === 0) {
        $activityDiv.append(`<input type="hidden" name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]" value="${totalAmount.toFixed(2)}">`);
    } else {
        $totalHidden.val(totalAmount.toFixed(2));
    }
});

$(document).on('change', '.vat-type', function() {
    const jobIndex = $(this).data('job-index');
    const activityIndex = $(this).data('activity-index');
    
    const $amountInput = $(`.amount-input[data-job-index="${jobIndex}"][data-activity-index="${activityIndex}"]`);
    const amount = parseFloat($amountInput.val()) || 0;
    const vatPercentage = parseFloat($amountInput.data('vat-percentage')) || 0;
    const vatType = $(this).val();
    
    let vatAmount = 0;
    if (vatType === 'vat') {
        vatAmount = (amount * vatPercentage) / 100;
    }
    
    const totalAmount = amount + vatAmount;
    
    $(`#vat-${jobIndex}-${activityIndex}`).val(vatAmount.toFixed(2));
    $(`#total-${jobIndex}-${activityIndex}`).val(totalAmount.toFixed(2));
    
    const $activityDiv = $(this).closest('.border');
    
    let $taxHidden = $activityDiv.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][tax]"]`);
    if ($taxHidden.length === 0) {
        $activityDiv.append(`<input type="hidden" name="jobs[${jobIndex}][activities][${activityIndex}][tax]" value="${vatAmount.toFixed(2)}">`);
    } else {
        $taxHidden.val(vatAmount.toFixed(2));
    }
    
    let $totalHidden = $activityDiv.find(`input[name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]"]`);
    if ($totalHidden.length === 0) {
        $activityDiv.append(`<input type="hidden" name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]" value="${totalAmount.toFixed(2)}">`);
    } else {
        $totalHidden.val(totalAmount.toFixed(2));
    }
});
$(document).on('wheel', 'input[type=number]', function (e) {
    $(this).blur();
});
$(document).on('change', '.job-currency', function() {

    const $jobCurrencySelect = $(this);
    let jobIndex = $jobCurrencySelect.data('job-index');

    if (!jobIndex) {
        const nameMatch = $jobCurrencySelect.attr('name').match(/jobs\[(\d+)\]/);

        if (nameMatch) {
            jobIndex = nameMatch[1];
            $jobCurrencySelect.data('job-index', jobIndex);
        }
    }

    if (!jobIndex) return;

    const selectedCurrency = $jobCurrencySelect.val();
    const $jobSection = $jobCurrencySelect.closest('.job-section');

    // Update visible activity currency selects
    $jobSection.find('.currency-select').each(function() {

        const $currencySelect = $(this);

        $currencySelect.val(selectedCurrency).trigger('change');

        if ($currencySelect.is(':disabled')) {

            const $hiddenInput = $currencySelect.next('.currency-hidden');

            if ($hiddenInput.length) {

                $hiddenInput.val(selectedCurrency);

            } else {

                const hiddenName = $currencySelect.attr('name');

                $currencySelect.after(`
                    <input type="hidden"
                           name="${hiddenName}"
                           value="${selectedCurrency}"
                           class="currency-hidden">
                `);
            }
        }
    });

    // Update hidden activity currency inputs
    $jobSection.find('input[type="hidden"]').each(function () {

        const name = $(this).attr('name');

        if (
            name &&
            name.includes('[activities]') &&
            name.includes('[currency_id]')
        ) {
            $(this).val(selectedCurrency);
        }
    });

});

$(document).on('change', '.class-select', function () {
    const $select = $(this);
    const jobIndex = $select.attr('name').match(/\d+/)[0];
    const $textarea = $('#class-description-' + jobIndex);
    
    if ($textarea.val().trim() !== '') {
        return;
    }
    
    const description = $select.find('option:selected').attr('data-description') || '';
    $textarea.val(description);
});

$('#sendForApprovalBtn').click(function() {
    $('#approverModal').modal('show');
});

$('#submitApproverBtn').click(function() {
    const approverId = $('#approver_id').val();
    
    if (!approverId) {
        alert('Please select an approver before sending for approval.');
        return;
    }
    
    const $form = $('#quotationForm');
    $form.find('input[name="approver_id"]').remove();
    $form.find('input[name="action"]').remove();
    
    $form.append(`<input type="hidden" name="approver_id" value="${approverId}">`);
    $form.append('<input type="hidden" name="action" value="send_for_approval">');
    
    $('#approverModal').modal('hide');
    $form.submit();
});

$('#revisionBtn').click(function() {
    $('#revisionModal').modal('show');
});

$('#submitRevisionBtn').click(function() {
    const remarks = $('#revision_remarks').val().trim();
    
    if (!remarks) {
        alert('Please enter revision remarks before submitting.');
        return;
    }
    
    const $form = $('#quotationForm');
    $form.find('input[name="revision_remarks"]').remove();
    $form.find('input[name="action"]').remove();
    
    $form.append(`<input type="hidden" name="revision_remarks" value="${remarks}">`);
    $form.append('<input type="hidden" name="action" value="revision">');
    
    $('#revisionModal').modal('hide');
    $form.submit();
});

$('#rejectBtn').click(function() {
    $('#rejectModal').modal('show');
});

$('#submitRejectBtn').click(function() {
    const remarks = $('#reject_remarks').val().trim();
    
    if (!remarks) {
        alert('Please enter a rejection reason before submitting.');
        return;
    }
    
    const $form = $('#quotationForm');
    $form.find('input[name="rejection_remarks"]').remove();
    $form.find('input[name="action"]').remove();
    
    $form.append(`<input type="hidden" name="rejection_remarks" value="${remarks}">`);
    $form.append('<input type="hidden" name="action" value="reject">');
    
    $('#rejectModal').modal('hide');
    $form.submit();
});

// Add this function to your quotation edit page script
function collectAllActivities() {
    const allActivities = [];
    
    // Collect visible activities (from checkboxes)
    $('.approve-checkbox').each(function() {
        const match = $(this).attr('name').match(/jobs\[(\d+)\]\[activities\]\[(\d+)\]\[approved\]/);
        if (match) {
            const jobIndex = match[1];
            const actIndex = match[2];
            const $activityBox = $(this).closest('.border');
            const activityId = $activityBox.find('input[name*="[activity_id]"]').val();
            
            allActivities.push({
                jobIndex: jobIndex,
                actIndex: actIndex,
                activityId: activityId,
                isApproved: $(this).prop('checked')
            });
        }
    });
    
    // Collect hidden activities
    $('input[type="hidden"]').each(function() {
        const name = $(this).attr('name');
        if (name && name.includes('[activities]') && name.includes('[activity_id]')) {
            const match = name.match(/jobs\[(\d+)\]\[activities\]\[(\d+)\]\[activity_id\]/);
            if (match) {
                const jobIndex = match[1];
                const actIndex = match[2];
                const activityId = $(this).val();
                
                // Check if this hidden activity has an associated approved checkbox
                const $approvedInput = $(`input[name="jobs[${jobIndex}][activities][${actIndex}][approved]"]`);
                const isApproved = $approvedInput.length ? $approvedInput.val() == '1' : false;
                
                allActivities.push({
                    jobIndex: jobIndex,
                    actIndex: actIndex,
                    activityId: activityId,
                    isApproved: isApproved,
                    isHidden: true
                });
            }
        }
    });
    
    return allActivities;
}

// Modify the form submission for 'approve_and_create' action
$('#quotationForm').on('submit', function(e) {
    const action = $('button[type="submit"]:focus').val() || 
                   $('button[type="submit"][name="action"]').first().val();

    if (action === 'approve_and_create') {
        // Check both visible and hidden approved activities
        const allActivities = collectAllActivities();
        const approvedActivities = allActivities.filter(act => act.isApproved === true);
        
        if (approvedActivities.length === 0) {
            alert('❌ Please check at least one "Approve" checkbox to create a job.');
            e.preventDefault();
            return false;
        }
        
        // Create hidden inputs for all approved activities (including hidden ones)
        approvedActivities.forEach(act => {
            $(this).append(`<input type="hidden" name="selected_activity_ids[]" value="${act.activityId}">`);
        });
    }
});

$(document).ready(function() {
    $('.class-select').each(function () {
        const $select = $(this);
        const jobIndex = $select.attr('name').match(/\d+/)[0];
        const $textarea = $('#class-description-' + jobIndex);
        if ($textarea.val().trim() !== '') {
            return;
        }
        const description = $select.find('option:selected').attr('data-description') || '';
        $textarea.val(description);
    });
    updateApprovalStatus();
});


function updateApprovalStatus() {
    const checkedBoxes = $('input[type="checkbox"][name*="approved"]:checked');
    const jobApprovals = {};
    
    checkedBoxes.each(function() {
        const match = $(this).attr('name').match(/jobs\[(\d+)\]/);
        if (match) {
            const jobIndex = match[1];
            jobApprovals[jobIndex] = (jobApprovals[jobIndex] || 0) + 1;
        }
    });
    
    const jobIndexes = Object.keys(jobApprovals);
    
    $('.multiple-jobs-warning').remove();
    $('.ready-to-create-info').remove();
    
    // Remove existing job-specific approval info
    $('.job-approval-info').remove();
    
    $('.job-section').removeClass('has-approvals');
    
    // Mark sections that have approvals
    jobIndexes.forEach(index => {
        const $jobSection = $(`select[name="jobs[${index}][job_id]"]`).closest('.job-section');
        $jobSection.addClass('has-approvals');
        
        // Add approval count indicator for each job section
        const approvalCount = jobApprovals[index];
        const $existingInfo = $jobSection.find('.job-approval-info');
        
        if ($existingInfo.length) {
            $existingInfo.text(`✅ ${approvalCount} activity(s) approved in this job`);
        } else {
            $jobSection.append(`<div class="job-approval-info small text-success mt-2">✅ ${approvalCount} activity(s) approved in this job</div>`);
        }
    });
    
    // Show overall info if there are approvals
    if (checkedBoxes.length > 0) {
        const infoHtml = `
            <div class="alert alert-info ready-to-create-info mt-3">
                ✅ You have selected ${checkedBoxes.length} activity(s) across ${jobIndexes.length} job(s). 
                All will be processed together.
            </div>
        `;
        $('#job-sections').after(infoHtml);
    }
}

function validateApprovalScope() {
    $('.approve-checkbox').off('change.scopeCheck').on('change.scopeCheck', function() {
        const currentCheckbox = $(this);
        const currentJobSection = currentCheckbox.closest('.job-section');
        const currentJobIndex = currentJobSection.data('job-index');
        const groupId = currentCheckbox.data('group-id');
        
        // Check if there are other jobs with the same group_id
        let hasConflicts = false;
        $('.job-section').each(function() {
            const $section = $(this);
            const jobIndex = $section.data('job-index');
            
            if (String(jobIndex) !== String(currentJobIndex)) {
                // Check if this other job section has the same group_id
                if ($section.find(`.approve-checkbox[data-group-id="${groupId}"]`).length > 0) {
                    console.warn(`Group ${groupId} exists in multiple jobs (${currentJobIndex} and ${jobIndex})`);
                    hasConflicts = true;
                }
            }
        });
        
        if (hasConflicts) {
            console.log('Note: Same group ID exists across multiple jobs. Auto-check is restricted to current job only.');
        }
    });
}

// Initialize scope validation
validateApprovalScope();
$(document).on('change', 'input[type="checkbox"][name*="approved"]', function() {
    updateApprovalStatus();
});
$(document).on('change', '.approve-checkbox', function () {
    const isChecked = $(this).prop('checked');
    const groupId = $(this).data('group-id');
    const currentJobSection = $(this).closest('.job-section');
    
    console.log('GROUP:', groupId);
    console.log('JOB SECTION:', currentJobSection.data('job-index'));

    // ==========================
    // CHECK SAME GROUP CHECKBOXES WITHIN THE SAME JOB ONLY
    // ==========================
    // Find all approve checkboxes within the same job section
    currentJobSection.find('.approve-checkbox').each(function () {
        const currentGroupId = $(this).data('group-id');
        
        // Only auto-check if the group_id matches AND it's in the same job section
        if (String(currentGroupId) === String(groupId)) {
            $(this).prop('checked', isChecked);
            
            // Update status for visible activity
            const $activityBox = $(this).closest('.border');
            const $statusSelect = $activityBox.find('select[name*="[status]"]');
            
            if ($statusSelect.length) {
                $statusSelect.val(isChecked ? 'Approved' : 'Pending');
            }
        }
    });

    // ==========================
    // HIDDEN ACTIVITIES WITHIN THE SAME JOB ONLY
    // ==========================
    // Update hidden approved inputs within the same job section
    currentJobSection.find('.hidden-approved-input').each(function () {
        if (String($(this).data('group-id')) === String(groupId)) {
            $(this).val(isChecked ? 1 : 0);
        }
    });

    // Update hidden status inputs within the same job section
    currentJobSection.find('.hidden-status-input').each(function () {
        if (String($(this).data('group-id')) === String(groupId)) {
            $(this).val(isChecked ? 'Approved' : 'Pending');
        }
    });

    // ==========================
    // UPDATE VISUAL FEEDBACK
    // ==========================
    updateApprovalStatus();
});
</script>
@endsection