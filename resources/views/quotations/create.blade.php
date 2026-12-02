@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New quotation</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          <form action="{{ route('quotations.store') }}" method="POST" id="quotationForm">
            @csrf

            {{-- Copy from Previous Quotation Panel --}}
            <div class="card mb-4 border border-primary">
                <div class="card-header bg-primary text-white py-2 d-flex align-items-center justify-content-between"
                    style="cursor:pointer;" id="copyPanelToggle">
                    <span><i class="mdi mdi-content-copy me-1"></i> Copy from Previous Quotation</span>
                    <i class="mdi mdi-chevron-down" id="copyPanelChevron"></i>
                </div>
                <div class="card-body" id="copyPanelBody" style="display:none;">
                    <div class="row align-items-end" style="row-gap:12px;">
                        {{-- Step 1: pick customer --}}
                        <div class="col-md-4">
                            <label class="form-label fw-semibold mb-1">
                                <span class="badge bg-secondary me-1">1</span> Select Customer
                            </label>
                            <select id="copyCustomerSelect" class="form-control" style="width:100%;">
                                <option value="">-- Select Customer --</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Step 2: pick Quotation --}}
                        <div class="col-md-5">
                            <label class="form-label fw-semibold mb-1">
                                <span class="badge bg-secondary me-1">2</span> Select Quotation
                            </label>
                            <select id="copyQuotationSelect" class="form-control" style="width:100%;" disabled>
                                <option value="">-- Select customer first --</option>
                            </select>
                            <small id="copyQuotationLoading" class="text-muted" style="display:none;">
                                <i class="mdi mdi-loading mdi-spin"></i> Loading…
                            </small>
                        </div>

                        {{-- Step 3: copy button --}}
                        <div class="col-md-3 d-flex gap-2 align-items-end">
                            <button type="button" id="copyQuotationBtn" class="btn btn-success flex-grow-1" disabled>
                                <i class="mdi mdi-content-copy"></i> Copy
                            </button>
                            <button type="button" id="clearCopyBtn" class="btn btn-outline-secondary" title="Clear copy">
                                <i class="mdi mdi-close"></i>
                            </button>
                        </div>
                    </div>

                    <div id="copyNotice" class="alert alert-info mt-3 mb-0" style="display:none;">
                        <i class="mdi mdi-information-outline"></i>
                        <span id="copyNoticeText"></span>
                    </div>
                </div>
            </div>

            {{-- Customer & Valid Until --}}
            <div class="row mb-3">
              <div class="col-md-4">
                <label>Customer</label>
                <select name="customer_id" class="form-control select2-customer" required>
                  <option value="">Select</option>
                  @foreach($customers as $cust)
                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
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
                <input type="date" name="valid_until" class="form-control" id="valid_until">
              </div>
             <div class="col-md-2">
                <label>Fast Track</label>
                <select name="fast_track" class="form-control">
                    <option value="No" selected>No</option>
                    <option value="Yes">Yes</option>
                </select>
              </div>
              <div class="col-md-12 mt-2">
                Remarks:<br>
                <textarea name="remarks" class="form-control" rows="3" placeholder="Enter remarks..."></textarea>
              </div>
            </div>

            <hr>
            <h5>Quotation Details</h5>

            <div id="job-sections">
              {{-- Job section will be added dynamically --}}
            </div>

            <button type="button" id="addJobBtn" class="btn btn-outline-primary mb-3">+ Add Job</button>

            <div class="mt-4 text-end">
              <button type="submit" class="btn btn-success">Submit Quotation</button>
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
// Store the original product options HTML for copy functionality
let originalProductOptionsHtml = '';

$(document).ready(function () {
    // Initialize select2 for existing elements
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
    
    // Initialize any existing trademark selects on page load
    $('.trademark-select').select2({
        placeholder: 'Select trademark ',
        allowClear: true,
        width: '100%'
    });
    
    // Initialize any existing trademark selects on page load
    $('.currency-select').select2({
        placeholder: 'Select currency ',
        allowClear: true,
        width: '100%'
    });
    
    // Initialize other selects
    $('.job-select, .country-select, .class-select').select2({
        placeholder: 'Select option',
        allowClear: true,
        width: '100%'
    });
    
    // Store original product options HTML for copy functionality
    captureProductOptionsHtml();
    
    // Initialize copy panel
    initCopyPanel();
    
    // Set default valid until date
    const today = new Date();
    today.setDate(today.getDate() + 30);
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    $('#valid_until').val(`${yyyy}-${mm}-${dd}`);
});

// Capture product options HTML from the first row's job select
function captureProductOptionsHtml() {
    // Wait for the first job section to be created or use a default
    // Since jobs are added dynamically, we'll store the options from the first row when it's created
    // or from the server-side data
    originalProductOptionsHtml = `
        <option value="">Select</option>
        @foreach($jobs as $job)
            <option value="{{ $job->id }}">{{ $job->name }}</option>
        @endforeach
    `;
}

// Initialize copy panel
function initCopyPanel() {
    // Initialize Select2 on copy panel dropdowns
    $('#copyCustomerSelect').select2({ 
        placeholder: '-- Select Customer --', 
        allowClear: true, 
        width: '100%' 
    });
    $('#copyQuotationSelect').select2({ 
        placeholder: '-- Select customer first --', 
        allowClear: true, 
        width: '100%' 
    });

    // Toggle panel open/closed
    $('#copyPanelToggle').on('click', function () {
        $('#copyPanelBody').slideToggle(200);
        $('#copyPanelChevron').toggleClass('mdi-chevron-down mdi-chevron-up');
    });

    // Customer chosen → load that customer's quotations
    $('#copyCustomerSelect').on('change', function () {
        const customerId = $(this).val();
        const $quotationSelect = $('#copyQuotationSelect');
        const $btn = $('#copyQuotationBtn');

        $quotationSelect.prop('disabled', true).html('<option value="">-- Loading… --</option>');
        $btn.prop('disabled', true);
        $('#copyQuotationLoading').show();
        hideCopyNotice();

        if (!customerId) {
            $quotationSelect.html('<option value="">-- Select customer first --</option>');
            $('#copyQuotationLoading').hide();
            return;
        }

        $.ajax({
            url: '{{ route("quotations.by-customer") }}',
            type: 'GET',
            data: { customer_id: customerId },
            success: function (res) {
                $('#copyQuotationLoading').hide();
                if (res.quotations && res.quotations.length > 0) {
                    let opts = '<option value="">-- Select Quotation --</option>';
                    res.quotations.forEach(function (q) {
                        opts += `<option value="${q.id}">${q.quotation_no} - ${q.created_at ? new Date(q.created_at).toLocaleDateString() : ''}</option>`;
                    });
                    $quotationSelect.html(opts).prop('disabled', false);
                    $quotationSelect.select2({ 
                        placeholder: '-- Select Quotation --', 
                        allowClear: true, 
                        width: '100%' 
                    });
                } else {
                    $quotationSelect.html('<option value="">No quotations found for this customer</option>');
                }
            },
            error: function () {
                $('#copyQuotationLoading').hide();
                $quotationSelect.html('<option value="">Error loading quotations</option>');
            }
        });
    });

    // Quotation chosen → enable Copy button
    $('#copyQuotationSelect').on('change', function () {
        $('#copyQuotationBtn').prop('disabled', !$(this).val());
        hideCopyNotice();
    });

// Copy button clicked - Fixed version with proper contact loading
$('#copyQuotationBtn').on('click', function () {
    var quotationId = $('#copyQuotationSelect').val();
    if (!quotationId) {
        showCopyNotice('warning', 'Please select a quotation to copy.');
        return;
    }

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Copying...');

    var url = "{{ url('quotations/for-copy') }}/" + quotationId;
    
    $.ajax({
        url: url,
        type: 'GET',
        success: function (res) {
            try {
                if (!res.success) {
                    showCopyNotice('danger', 'Could not load the selected quotation. Please try again.');
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                    return;
                }

                var details = res.details;
                if (!details || details.length === 0) {
                    showCopyNotice('warning', 'The selected quotation has no job details.');
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                    return;
                }

                // Store the contact person ID for later use
                var contactPersonId = res.contact_person_id;
                
                // FIRST: Set customer and load contacts & trademarks
                if (res.customer_id) {
                    // Set customer first
                    $('.select2-customer').val(res.customer_id).trigger('change');
                    
                    // Load contacts for this customer
                    const contactUrl = "{{ url('customers/contacts') }}/" + res.customer_id;
                    
                    // Use a more robust approach for loading contacts
                    $.ajax({
                        url: contactUrl,
                        type: 'GET',
                        success: function(contacts) {
                            const contactSelect = $('.select2-contact');
                            
                            // Clear and populate contact select
                            contactSelect.empty().append('<option value="">Select contact</option>');
                            
                            if (contacts && contacts.length > 0) {
                                contacts.forEach(contact => {
                                    contactSelect.append(`<option value="${contact.id}">${contact.name}</option>`);
                                });
                            } else {
                                contactSelect.append('<option value="">No contacts found</option>');
                            }
                            
                            // IMPORTANT: Re-initialize select2 after populating options
                            contactSelect.select2({
                                placeholder: 'Select contact',
                                allowClear: true,
                                width: '100%'
                            });
                            
                            // Now set the contact person value
                            if (contactPersonId) {
                                // Check if the option exists before setting
                                if (contactSelect.find(`option[value="${contactPersonId}"]`).length > 0) {
                                    contactSelect.val(contactPersonId).trigger('change');
                                    console.log('Contact person set to ID:', contactPersonId);
                                } else {
                                    console.warn('Contact person ID ' + contactPersonId + ' not found in options');
                                }
                            }
                        },
                        error: function() {
                            console.error('Failed to load contacts');
                        }
                    });
                    
                    // Load trademarks for this customer
                    const trademarkUrl = "{{ url('customers/trademarks') }}/" + res.customer_id;
                    $.ajax({
                        url: trademarkUrl,
                        type: 'GET',
                        success: function(trademarks) {
                            // Cache trademarks
                            trademarkCache[res.customer_id] = trademarks;
                            
                            // Update all trademark selects
                            $('.trademark-select').each(function() {
                                updateSelectWithTrademarks($(this), trademarks);
                            });
                            
                            // Now process job details after trademarks are loaded
                            processJobDetailsAfterCopy(res, details, contactPersonId);
                        },
                        error: function() {
                            // Still process details even if trademarks fail
                            processJobDetailsAfterCopy(res, details, contactPersonId);
                        }
                    });
                } else {
                    // No customer, just process details
                    processJobDetailsAfterCopy(res, details, null);
                }

            } catch (e) {
                console.error('[COPY ERROR]', e.message, e.stack);
                showCopyNotice('danger', 'Copy failed: ' + e.message);
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
            }
        },
        error: function (xhr) {
            console.error('AJAX Error:', xhr);
            showCopyNotice('danger', 'Server error while fetching quotation details. Please try again.');
            $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
        }
    });
});

// Separate function to process job details after copy
function processJobDetailsAfterCopy(res, details, contactPersonId) {
    // Clear existing job sections
    $('#job-sections').empty();
    
    // Reset jobCount
    jobCount = 0;

    // Get current trademark options for the first job
    var trademarkOptions = '';
    var firstTrademarkSelect = $('.trademark-select').first();
    if (firstTrademarkSelect.length) {
        trademarkOptions = firstTrademarkSelect.html();
    }

    // Add each job detail as a new section
    details.forEach(function(detail, idx) {
        jobCount++;
        const currentJobCount = jobCount;
        
        // Build the job section HTML
        const html = buildJobSectionFromCopy(currentJobCount, detail, trademarkOptions);
        $('#job-sections').append(html);
        
        // Initialize select2 for the new job section
        initializeSelect2ForJob(currentJobCount);
        
        // Set values
        const $section = $(`#job-section-${currentJobCount}`);
        
        // Set job
        if (detail.job_id) {
            $section.find(`.job-select`).val(detail.job_id).trigger('change');
        }
        
        // Set country
        if (detail.country_id) {
            $section.find(`.country-select`).val(detail.country_id).trigger('change');
        }
        
        // Set class
        if (detail.class_id) {
            $section.find(`.class-select`).val(detail.class_id).trigger('change');
        }
        
        // Set class description
        if (detail.class_description) {
            $section.find(`.class-description`).val(detail.class_description);
        }
        
        // Set currency
        if (detail.currency_id) {
            $section.find(`.job-currency`).val(detail.currency_id).trigger('change');
        }
        
        // Set trademark
        if (detail.trademark_id) {
            const $trademarkSelect = $section.find(`.trademark-select`);
            // Populate with cached trademarks if available
            if (res.customer_id && trademarkCache[res.customer_id]) {
                updateSelectWithTrademarks($trademarkSelect, trademarkCache[res.customer_id]);
            }
            // Set value if option exists
            if ($trademarkSelect.find(`option[value="${detail.trademark_id}"]`).length > 0) {
                $trademarkSelect.val(detail.trademark_id).trigger('change');
            } else {
                console.warn('Trademark ID ' + detail.trademark_id + ' not found in options');
            }
        }
        
        // Load activities for this job with the copied activity data
        loadActivitiesForJob(currentJobCount, detail.job_id, detail.currency_id, detail.activities);
    });

    // Set other fields
    if (res.remarks) {
        $('textarea[name="remarks"]').val(res.remarks);
    }
    if (res.fast_track) {
        $('select[name="fast_track"]').val(res.fast_track);
    }
    if (res.valid_until) {
        $('#valid_until').val(res.valid_until);
    }

    // Try to set contact person one more time after all processing
    if (contactPersonId) {
        setTimeout(function() {
            const contactSelect = $('.select2-contact');
            if (contactSelect.find(`option[value="${contactPersonId}"]`).length > 0) {
                contactSelect.val(contactPersonId).trigger('change');
                console.log('Contact person set (delayed):', contactPersonId);
            }
        }, 500);
    }

    showCopyNotice('success', 'Copied ' + details.length + ' job(s) from quotation.');
    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
}


    // Clear / reset copy panel
    $('#clearCopyBtn').on('click', function () {
        $('#copyCustomerSelect').val('').trigger('change');
        $('#copyQuotationSelect').html('<option value="">-- Select customer first --</option>').prop('disabled', true);
        $('#copyQuotationBtn').prop('disabled', true);
        hideCopyNotice();
    });
}

function buildJobSectionFromCopy(jobCount, detail, trademarkOptions = '') {
    return `
    <div class="job-section border rounded p-3 mb-4" id="job-section-${jobCount}" data-job-index="${jobCount}">
        <div class="d-flex justify-content-between align-items-center">
            <h5>Job #${jobCount}</h5>
            <button type="button" class="btn btn-danger btn-sm remove-job">Remove</button>
        </div>

        <div class="row mt-3">
            <div class="col-md-3">
                <label>Job</label>
                <select name="jobs[${jobCount}][job_id]" class="form-control job-select" required>
                    <option value="">Select</option>
                    @foreach($jobs as $job)
                        <option value="{{ $job->id }}">{{ $job->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>Trademark</label>
                <select name="jobs[${jobCount}][trademark_id]" class="form-control trademark-select" data-job-index="${jobCount}">
                    ${trademarkOptions}
                </select>
            </div>
            <div class="col-md-2">
                <label>Country</label>
                <select name="jobs[${jobCount}][country_id]" class="form-control country-select">
                    <option value="">Select</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Class</label>
                <select name="jobs[${jobCount}][class_id]" class="form-control class-select" data-job-index="${jobCount}">
                    <option value="">Select</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" data-description="{{ $class->description ?? '' }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Currency</label>
                <select name="jobs[${jobCount}][currency_id]" class="form-control job-currency" data-job-index="${jobCount}">
                    <option value="">Select Currency</option>
                    @foreach($currencies as $currency)
                        <option value="{{ $currency->id }}">{{ $currency->code }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-12">
                <label>Class Description</label>
                <textarea id="class-description-${jobCount}" 
                          class="form-control class-description" 
                          rows="2" 
                          placeholder="Select a class to see description" 
                          name="jobs[${jobCount}][class_description]"></textarea>
            </div>
        </div>

        <div class="mt-3" id="activities-container-${jobCount}">
            <p class="text-muted">Select a job to load activities...</p>
        </div>
    </div>`;
}

function initializeSelect2ForJob(jobCount) {
    $(`[name="jobs[${jobCount}][job_id]"]`).select2({
        placeholder: 'Select job',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${jobCount}][trademark_id]"]`).select2({
        placeholder: 'Select trademark',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${jobCount}][country_id]"]`).select2({
        placeholder: 'Select country',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${jobCount}][class_id]"]`).select2({
        placeholder: 'Select class',
        allowClear: true,
        width: '100%'
    });
    
    $(`[name="jobs[${jobCount}][currency_id]"]`).select2({
        placeholder: 'Select currency',
        allowClear: true,
        width: '100%'
    });
}

// Updated loadActivitiesForJob function
function loadActivitiesForJob(jobIndex, jobId, currencyId, copiedActivities = null) {
    const container = $(`#activities-container-${jobIndex}`);
    container.html('<p>Loading activities...</p>');

    const url = "{{ url('get-job-activities') }}/" + jobId;
    
    $.get(url, function(data) {
        container.empty();

        if (data.length === 0) {
            container.append('<p>No activities found.</p>');
            return;
        }

        data.forEach((act, idx) => {
            const vatPercentage = act.product && act.product.taxx && act.product.taxx.percentage
                ? act.product.taxx.percentage
                : 0;

            const productName = act.product ? act.product.name : act.name;

            // Check if we have copied data for this activity
            let copiedActivity = null;
            if (copiedActivities && copiedActivities[idx]) {
                copiedActivity = copiedActivities[idx];
            }

            // Build currency options HTML
            let currencyOptionsHtml = '';
            @foreach($currencies as $currency)
                currencyOptionsHtml += `<option value="{{ $currency->id }}">{{ $currency->code }}</option>`;
            @endforeach

            // Get values from copied data or use defaults
            const amountValue = copiedActivity ? copiedActivity.amount : 0;
            const taxValue = copiedActivity ? copiedActivity.tax : 0;
            const totalValue = copiedActivity ? copiedActivity.total_amount : 0;
            const vatTypeValue = copiedActivity ? copiedActivity.vat_type : (vatPercentage > 0 ? 'vat' : 'no_vat');
            const costValue = act.cost;

            // Hidden inputs
            let hiddenInputs = `
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][activity_id]"
                    value="${act.id}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][group_id]"
                    value="${act.group_id}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][vat_percentage]"
                    value="${vatPercentage}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][cost]"
                    value="${costValue}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][amount]"
                    value="${amountValue}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][tax]"
                    value="${taxValue}">
                <input type="hidden"
                    name="jobs[${jobIndex}][activities][${idx}][total_amount]"
                    value="${totalValue}">
            `;

            // If not included in quotation - only hidden inputs
            if (parseInt(act.include_in_quotation) === 0) {
                const jobCurrency = currencyId || 1;
                hiddenInputs += `
                    <input type="hidden"
                        name="jobs[${jobIndex}][activities][${idx}][currency_id]"
                        value="${jobCurrency}">
                    <input type="hidden"
                        name="jobs[${jobIndex}][activities][${idx}][vat_type]"
                        value="no_vat">
                `;
                container.append(hiddenInputs);
                return;
            }

            // Visible activities
            const html = `
            <div class="border rounded p-3 mb-3" id="activity-${jobIndex}-${idx}">
                ${hiddenInputs}
                <h4 class="mb-1">${productName}</h4>
                <strong style="color:#000;">Group:</strong>
                <strong style="color:#dc3545;">
                    ${act.group ? act.group.name : 'N/A'}
                </strong>
                <div class="row mt-2">
                    <div class="col-md-2">
                        <label>Cost</label>
                        <input type="number" step="0.01"
                            class="form-control"
                            name="jobs[${jobIndex}][activities][${idx}][cost]"
                            value="${costValue}">
                    </div>
                    <div class="col-md-2">
                        <label>Currency</label>
                        <select class="form-control currency-select"
                            name="jobs[${jobIndex}][activities][${idx}][currency_id]">
                            <option value="">Select Currency</option>
                            ${currencyOptionsHtml}
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Amount</label>
                        <input type="number" step="0.01"
                            class="form-control amount-input"
                            data-job-index="${jobIndex}"
                            data-activity-index="${idx}"
                            data-vat-percentage="${vatPercentage}"
                            name="jobs[${jobIndex}][activities][${idx}][amount]"
                            value="${amountValue}">
                    </div>
                    <div class="col-md-2">
                        <label>VAT Type</label>
                        <select class="form-control vat-type"
                            name="jobs[${jobIndex}][activities][${idx}][vat_type]"
                            data-job-index="${jobIndex}"
                            data-activity-index="${idx}">
                            <option value="vat" ${vatTypeValue === 'vat' ? 'selected' : ''}>VAT</option>
                            <option value="no_vat" ${vatTypeValue === 'no_vat' ? 'selected' : ''}>No VAT</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>VAT (${vatPercentage}%)</label>
                        <input type="number" step="0.01"
                            class="form-control vat-amount"
                            id="vat-${jobIndex}-${idx}"
                            value="${taxValue}"
                            name="jobs[${jobIndex}][activities][${idx}][tax]">
                    </div>
                    <div class="col-md-2">
                        <label>Total</label>
                        <input type="number" step="0.01"
                            class="form-control total-amount"
                            readonly
                            id="total-${jobIndex}-${idx}"
                            value="${totalValue}"
                            name="jobs[${jobIndex}][activities][${idx}][total_amount]">
                    </div>
                </div>
            </div>`;

            container.append(html);
        });

        // Initialize currency selects for the new activities
        $('.currency-select').select2({
            placeholder: 'Select currency',
            allowClear: true,
            width: '100%'
        });

        // Set currency for all activities in this job
        if (currencyId) {
            $(`#job-section-${jobIndex} .currency-select`).each(function() {
                $(this).val(currencyId).trigger('change');
            });
        }
    }).fail(function() {
        container.html('<p class="text-danger">Error loading activities</p>');
    });
}

// Helper functions
function showCopyNotice(type, msg) {
    const colours = { success:'alert-success', info:'alert-info', warning:'alert-warning', danger:'alert-danger' };
    $('#copyNotice').removeClass('alert-success alert-info alert-warning alert-danger')
                   .addClass(colours[type] || 'alert-info')
                   .show();
    $('#copyNoticeText').text(msg);
}

function hideCopyNotice() {
    $('#copyNotice').hide();
    $('#copyNoticeText').text('');
}

// ... (rest of your existing JavaScript remains the same)
</script>

<!-- Add the rest of your existing scripts here -->
<script>
// ... (your existing JavaScript code from the original file)
let jobCount = 0;
let trademarkCache = {};

// Add Job Section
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
        <select name="jobs[${currentJobCount}][trademark_id]" class="form-control trademark-select" data-job-index="${currentJobCount}" >
          <option value="">Select Trademark </option>
        </select>
      </div>
      <div class="col-md-2">
        <label>Country</label>
        <select name="jobs[${currentJobCount}][country_id]" class="form-control country-select" >
          <option value="">Select</option>
          @foreach($countries as $country)
            <option value="{{ $country->id }}">{{ $country->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label>Class</label>
        <select name="jobs[${currentJobCount}][class_id]" class="form-control class-select"  data-job-index="${currentJobCount}">
          <option value="">Select</option>
          @foreach($classes as $class)
            <option value="{{ $class->id }}" data-description="{{ $class->description ?? '' }}">{{ $class->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
    <label>Currency</label>
    <select name="jobs[${currentJobCount}][currency_id]" class="form-control job-currency" data-job-index="${currentJobCount}">
      <option value="">Select Currency</option>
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
                  name="jobs[${currentJobCount}][class_description]"
                  ></textarea>
      </div>
    </div>

    <div class="mt-3" id="activities-container-${currentJobCount}">
      <p class="text-muted">Select a job to load activities...</p>
    </div>
  </div>`;
  
  $('#job-sections').append(html);
  
  // Initialize select2 for new fields
  $(`[name="jobs[${currentJobCount}][job_id]"]`).select2({
    placeholder: 'Select job',
    allowClear: true,
    width: '100%'
  });
  
  $(`[name="jobs[${currentJobCount}][trademark_id]"]`).select2({
    placeholder: 'Select trademark ',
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
  
  // If a customer is already selected, load trademarks for the new section
  const selectedCustomerId = $('.select2-customer').val();
  if (selectedCustomerId && trademarkCache[selectedCustomerId]) {
    updateSingleTrademarkSelect(currentJobCount, trademarkCache[selectedCustomerId]);
  } else if (selectedCustomerId) {
    // Customer is selected but no cache yet, fetch trademarks
    $(`[name="jobs[${currentJobCount}][trademark_id]"]`).html('<option value="">Loading trademarks...</option>');
    fetchTrademarksForCustomer(selectedCustomerId, currentJobCount);
  }
});

// Remove job section
$(document).on('click', '.remove-job', function() {
  $(this).closest('.job-section').remove();
});

// Customer Change Handler
// Customer Change Handler - Updated
$(document).on('change', '.select2-customer', function() {
  const customerId = $(this).val();
  
  // Clear contact person field
  const contactSelect = $('.select2-contact');
  contactSelect.empty().append('<option value="">Select contact</option>').trigger('change');
  
  if (!customerId) {
    // Clear all trademark selects
    $('.trademark-select').each(function() {
      $(this).empty().append('<option value="">Select Trademark </option>').trigger('change');
    });
    return;
  }
  
  // Update contacts
  const contactUrlTemplate = "{{ route('customers.contacts', ['customer' => ':id']) }}";
  $.get(contactUrlTemplate.replace(':id', customerId), function(data) {
    const contactSelect = $('.select2-contact');
    contactSelect.empty().append('<option value="">Select contact</option>');
    
    if (data.length === 0) {
      contactSelect.append('<option value="">No contacts found</option>');
    } else {
      data.forEach(contact => {
        contactSelect.append(`<option value="${contact.id}">${contact.name}</option>`);
      });
    }
    
    // Re-initialize select2 after populating
    contactSelect.select2({
      placeholder: 'Select contact',
      allowClear: true,
      width: '100%'
    });
    
    contactSelect.trigger('change');
  });
  
  // Update trademarks for all job sections
  updateAllTrademarkSelects(customerId);
});

// Helper function to fetch trademarks for a customer
function fetchTrademarksForCustomer(customerId, specificJobIndex = null) {
  const trademarkUrl = "{{ route('customers.trademarks', ['customer' => ':id']) }}";
  
  $.ajax({
    url: trademarkUrl.replace(':id', customerId),
    method: 'GET',
    dataType: 'json',
    success: function(data) {
      // Cache the results
      trademarkCache[customerId] = data;
      
      if (specificJobIndex !== null) {
        // Update specific trademark select
        updateSingleTrademarkSelect(specificJobIndex, data);
      } else {
        // Update all trademark selects
        $('.trademark-select').each(function() {
          updateSelectWithTrademarks($(this), data);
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

// Helper function to update all trademark selects
function updateAllTrademarkSelects(customerId) {
  // Show loading for all trademark selects
  $('.trademark-select').each(function() {
    $(this).html('<option value="">Loading trademarks...</option>').trigger('change');
  });
  
  // Check cache first
  if (trademarkCache[customerId]) {
    $('.trademark-select').each(function() {
      updateSelectWithTrademarks($(this), trademarkCache[customerId]);
    });
  } else {
    // Fetch from server
    fetchTrademarksForCustomer(customerId);
  }
}

// Helper function to update a single trademark select
function updateSingleTrademarkSelect(jobIndex, trademarks) {
  const $select = $(`[name="jobs[${jobIndex}][trademark_id]"]`);
  updateSelectWithTrademarks($select, trademarks);
}

// Helper function to update a select element with trademarks
function updateSelectWithTrademarks($select, trademarks) {
    $select.empty().append('<option value="">Select Trademark</option>');
    
    if (trademarks && trademarks.length > 0) {
        trademarks.forEach(trademark => {
            // Use trademark.trademark (or trademark.name if that's the field name)
            const displayName = trademark.trademark || trademark.name || 'Unknown';
            $select.append(`<option value="${trademark.id}">${displayName}</option>`);
        });
    } else {
        $select.append('<option value="">No trademarks found</option>');
    }
    
    $select.trigger('change');
}

// Fetch job activities
$(document).on('change', '.job-select', function() {
  const jobId = $(this).val();
  const container = $(this).closest('.job-section').find('[id^="activities-container"]');
  const jobSection = $(this).closest('.job-section');
  const jobIndex = jobSection.data('job-index');
  
  if (!jobId) {
    container.html('<p class="text-muted">Select a job to load activities...</p>');
    return;
  }
  
  container.html('<p>Loading activities...</p>');

  // Get the current currency for this job
  const currencyId = $(`select[name="jobs[${jobIndex}][currency_id]"]`).val();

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

      // Build currency options HTML
      let currencyOptionsHtml = '';
      @foreach($currencies as $currency)
          currencyOptionsHtml += `<option value="{{ $currency->id }}">{{ $currency->code }}</option>`;
      @endforeach

      // ALWAYS add hidden inputs
      let hiddenInputs = `
        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][activity_id]"
          value="${act.id}">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][group_id]"
          value="${act.group_id}">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][vat_percentage]"
          value="${vatPercentage}">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][cost]"
          value="${act.cost}">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][amount]"
          value="0">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][tax]"
          value="0">

        <input type="hidden"
          name="jobs[${jobIndex}][activities][${idx}][total_amount]"
          value="0">
      `;

      // IF NOT INCLUDED IN QUOTATION
      if (parseInt(act.include_in_quotation) === 0) {
        const jobCurrency = currencyId || 1;
        hiddenInputs += `
            <input type="hidden"
            name="jobs[${jobIndex}][activities][${idx}][currency_id]"
            value="${jobCurrency}">
             <input type="hidden"
                name="jobs[${jobIndex}][activities][${idx}][vat_type]"
                value="no_vat">
        `;
        container.append(hiddenInputs);
        return;
      }

      // VISIBLE ACTIVITIES
      const html = `
      <div class="border rounded p-3 mb-3" id="activity-${jobIndex}-${idx}">

        ${hiddenInputs}

        <h4 class="mb-1">${productName}</h4>

        <strong style="color:#000;">Group:</strong>
        <strong style="color:#dc3545;">
          ${act.group ? act.group.name : 'N/A'}
        </strong>

        <div class="row mt-2">

          <div class="col-md-2">
            <label>Cost</label>
            <input type="number" step="0.01"
              class="form-control"
              name="jobs[${jobIndex}][activities][${idx}][cost]"
              value="${act.cost}">
          </div>

          <div class="col-md-2">
            <label>Currency</label>
            <select class="form-control currency-select"
              name="jobs[${jobIndex}][activities][${idx}][currency_id]">
              <option value="">Select Currency</option>
              ${currencyOptionsHtml}
            </select>
          </div>

          <div class="col-md-2">
            <label>Amount</label>
            <input type="number" step="0.01"
              class="form-control amount-input"
              data-job-index="${jobIndex}"
              data-activity-index="${idx}"
              data-vat-percentage="${vatPercentage}"
              name="jobs[${jobIndex}][activities][${idx}][amount]"
              value="0">
          </div>

          <div class="col-md-2">
            <label>VAT Type</label>
            <select class="form-control vat-type"
              name="jobs[${jobIndex}][activities][${idx}][vat_type]"
              data-job-index="${jobIndex}"
              data-activity-index="${idx}">

              <option value="vat" ${vatPercentage > 0 ? 'selected' : ''}>VAT</option>
              <option value="no_vat" ${vatPercentage == 0 ? 'selected' : ''}>No VAT</option>
            </select>
          </div>

          <div class="col-md-2">
            <label>VAT (${vatPercentage}%)</label>
            <input type="number" step="0.01"
              class="form-control vat-amount"
              id="vat-${jobIndex}-${idx}"
              value="0"
              name="jobs[${jobIndex}][activities][${idx}][tax]">
          </div>

          <div class="col-md-2">
            <label>Total</label>
            <input type="number" step="0.01"
              class="form-control total-amount"
              readonly
              id="total-${jobIndex}-${idx}"
              value="0"
              name="jobs[${jobIndex}][activities][${idx}][total_amount]">
          </div>

        </div>
      </div>`;

      container.append(html);
    });

    // Initialize currency selects for the new activities
    $('.currency-select').select2({
      placeholder: 'Select currency',
      allowClear: true,
      width: '100%'
    });

    // If currency ID is set, apply it to all activities
    if (currencyId) {
      $(`#job-section-${jobIndex} .currency-select`).each(function() {
        $(this).val(currencyId).trigger('change');
      });
    }

  }).fail(function() {
    container.html('<p class="text-danger">Error loading activities</p>');
  });
});

// ... (rest of your existing event handlers)
$(document).on('input', '.vat-amount', function() {
  $(this).data('manual', true);
});

// Calculate VAT and Total when Amount changes
$(document).on('input', '.amount-input', function() {
  const $amountInput = $(this);

  const amount = parseFloat($amountInput.val()) || 0;
  const vatPercentage = parseFloat($amountInput.data('vat-percentage')) || 0;

  const jobIndex = $amountInput.data('job-index');
  const activityIndex = $amountInput.data('activity-index');

  const $vatField = $(`#vat-${jobIndex}-${activityIndex}`);
  const vatType = $(`.vat-type[data-job-index="${jobIndex}"][data-activity-index="${activityIndex}"]`).val();

  let vatAmount = 0;

  if (vatType === 'vat') {
    const isManual = $vatField.data('manual') === true;

    if (!isManual) {
      vatAmount = (amount * vatPercentage) / 100;
      $vatField.val(vatAmount.toFixed(2));
    } else {
      vatAmount = parseFloat($vatField.val()) || 0;
    }
  } else {
    // No VAT selected
    vatAmount = 0;
    $vatField.val(0);
    $vatField.data('manual', false);
  }

  const totalAmount = amount + vatAmount;

  $(`#total-${jobIndex}-${activityIndex}`).val(totalAmount.toFixed(2));

  $(`input[name="jobs[${jobIndex}][activities][${activityIndex}][tax]"]`).val(vatAmount.toFixed(2));
  $(`input[name="jobs[${jobIndex}][activities][${activityIndex}][total_amount]"]`).val(totalAmount.toFixed(2));
});

$(document).on('change', '.vat-type', function() {
  const jobIndex = $(this).data('job-index');
  const activityIndex = $(this).data('activity-index');

  const $amountInput = $(`.amount-input[data-job-index="${jobIndex}"][data-activity-index="${activityIndex}"]`);

  // Trigger recalculation
  $amountInput.trigger('input');
});

$(document).on('input', '.vat-amount', function() {
  const $vatField = $(this);

  const vatAmount = parseFloat($vatField.val()) || 0;

  const idParts = $vatField.attr('id').split('-');
  const jobIndex = idParts[1];
  const activityIndex = idParts[2];

  const amount = parseFloat(
    $(`input[name="jobs[${jobIndex}][activities][${activityIndex}][amount]"]`).val()
  ) || 0;

  const totalAmount = amount + vatAmount;

  // mark manual
  $vatField.data('manual', true);

  // update total
  $(`#total-${jobIndex}-${activityIndex}`).val(totalAmount.toFixed(2));
});

// When job currency changes, update activity currencies
$(document).on('change', '.job-currency', function() {
    const jobIndex = $(this).data('job-index');
    const selectedCurrency = $(this).val();

    // visible activity currencies
    $(`#job-section-${jobIndex} .currency-select`).each(function() {
        $(this).val(selectedCurrency).trigger('change');
    });

    // hidden activity currencies
    $(`#job-section-${jobIndex} input[type="hidden"][name*="[currency_id]"]`)
        .val(selectedCurrency);
}); 

// Fetch class description when class is selected
$(document).on('change', '.class-select', function() {
  const selectedOption = $(this).find('option:selected');
  const jobIndex = $(this).data('job-index');
  const descriptionField = $(`#class-description-${jobIndex}`);
  
  const description = selectedOption.data('description') || '';
  descriptionField.val(description);
});

// Initialize trademarks on page load if customer is already selected
$(document).ready(function() {
  const selectedCustomerId = $('.select2-customer').val();
  if (selectedCustomerId) {
    updateAllTrademarkSelects(selectedCustomerId);
  }
});

// Disable number scroll
$(document).on('wheel', 'input[type=number]', function (e) {
    $(this).blur();
});

// Form submission protection
$(document).ready(function() {
    let isSubmitting = false;
    
    $('form').on('submit', function(e) {
        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        
        if (isSubmitting) {
            e.preventDefault();
            return false;
        }
        
        isSubmitting = true;
        $submitBtn.prop('disabled', true)
                 .html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting...');
        
        return true;
    });
});
</script>

<style>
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