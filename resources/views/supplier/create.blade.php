@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
  .form-row {
    margin-bottom: 15px;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Supplier</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('supplier.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
          <div class="row">
            <br>
          </div>
          
          <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div><br />
            @endif
          </div>
          
          <form class="form-sample" action="{{ route('supplier.store') }}" method="post" enctype="multipart/form-data" id="customerForm">
            {{csrf_field()}}
            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <!-- Row 1: Customer Name, Email, Contact No -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Supplier Name</label>
                  <input type="text" class="form-control" placeholder="Supplier Name" name="name" required="true" value="{{old('name')}}" />
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label>Email</label>
                  <input type="email" class="form-control" placeholder="E-mail" name="email" value="{{old('email')}}" />
                </div>
              </div>
              
     <div class="col-md-4">
  <div class="form-group">
    <label class="required">Contact No</label>
    <input type="tel" class="form-control" placeholder="Contact No" name="contact_number" required="true" value="{{old('contact_number')}}" id="contact_number" />
    <input type="hidden" name="contact_number" id="full_contact_number" value="{{old('full_contact_number')}}" />
  </div>
</div>
            </div>
            
            <!-- Row 2: Address, Building, Flat No, Date of Birth -->
            <div class="row form-row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Address</label>
                  <textarea class="form-control" name="address" rows="3" placeholder="Address">{{old('address')}}</textarea>
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>Building</label>
                  <input type="text" class="form-control" placeholder="Building" name="Building" value="{{old('Building')}}" />
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>Flat No</label>
                  <input type="text" class="form-control" placeholder="Flat No" name="Flat_no" value="{{old('Flat_no')}}" />
                </div>
              </div>
              
              <!-- <div class="col-md-3">
                <div class="form-group">
                  <label>Date of Birth</label>
                  <input type="date" class="form-control" name="date_of_birth" value="{{old('date_of_birth')}}" />
                </div>
              </div> -->
            </div>
            
            <!-- Row 3: TRN, Image, Bill Type -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  @php
    $store = \App\Models\Store::find(Auth::user()->store_id);
@endphp
<label>{{ $store->vat_label ?? 'TRN' }}</label>
                  <input type="text" class="form-control" placeholder="{{ $store->vat_label ?? 'TRN' }}" name="trn" value="{{old('trn')}}" />
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label>Image</label>
                  <input type="file" class="form-control" name="image" accept="image/*" />
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Bill Type</label>
                  <select class="form-control" id="payment_terms" name="payment_terms">
                    <option value="CASH">CASH</option>
                    <option value="CREDIT">CREDIT</option>
                    <option value="BILLTOBILL">BILL TO BILL</option>
                  </select>
                </div>
              </div>
            </div>
            
            <!-- Credit Fields (Hidden by Default) -->
            <div class="credit" id="credit" style="display:none;">
              <div class="row form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Credit Limit</label>
                    <input type="number" class="form-control" placeholder="Credit Limit" name="credit_limit" value="0" min="0" step="0.01" />
                  </div>
                </div>
                
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Credit Days</label>
                    <input type="number" class="form-control" placeholder="Credit Days" name="credit_days" value="0" min="0" />
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Row 4: Country, Province, Is Customer -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Country</label>
                  <select class="form-control customer-select" id="country_id" name="country_id" required>
                    <option value="">-- Select Country --</option>
                    @foreach($country as $count)
                    <option value="{{ $count->id }}" {{ old('country_id') == $count->id ? 'selected' : '' }}>{{ $count->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Province</label>
                  <select class="form-control customer-select" id="province_id" name="province_id" required>
                    <option value="">-- Select Province --</option>
                  </select>
                </div>
              </div>
                            @if($restrictCreditors != 'yes')

              <!-- <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Is Customer</label>
                  <select class="form-control" id="is_customer" name="is_customer">
                    <option value="No">No</option>
                    <option value="Yes">Yes</option>
                  </select>
                </div>
              </div> -->
              @else
              <input type="hidden" name="is_customer" value="No">
@endif
            </div>
            
            <!-- Row 5: Is Supplier, Receivable GL, Payable GL -->
            <!-- <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Is Supplier</label>
                  <select class="form-control" id="is_supplier" name="is_supplier">
                    <option value="No">No</option>
                    <option value="Yes">Yes</option>
                  </select>
                </div>
              </div> -->
                 @if($restrictCreditors != 'yes')

              <!-- <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Receivable GL</label>
                  <select class="form-control customer-select" id="receivable_gl_id" name="receivable_gl_id">
    <option value="0">NULL</option>
    @foreach($accountHeadReceivable as $receivable)
    <option value="{{$receivable->id}}"
        {{ old('receivable_gl_id', $defaultReceivableGL) == $receivable->id ? 'selected' : '' }}>
        {{$receivable->Code}}-{{$receivable->name}}
    </option>
    @endforeach
</select>
                </div>
              </div> -->
                @else
                     <input type="hidden" name="receivable_gl_id" value="0">
       @endif
              <div class="col-md-4">
  <div class="form-group">
    <label class="required">Payble GL</label>
    <select class="form-control customer-select" name="payable_gl_id" id="payable_gl_id">
      <option value="">-- Select Payble GL --</option>
      <option value="0">NULL</option>
      @foreach($accountHeadPayble as $Payble)
        <option value="{{ $Payble->id }}"
          {{ old('payable_gl_id') == $Payble->id ? 'selected' : '' }}>
          {{ $Payble->Code }}-{{ $Payble->name }}
        </option>
      @endforeach
    </select>
  </div>
</div>
            
            <!-- Customer Specific Fields (Hidden by Default) -->
            <div class="customer-specific-fields" style="display: none;">
              @php
              $routeApplicable = isset($storeSettings->route_applicable) ? $storeSettings->route_applicable : 'Yes';
              @endphp
              
              @if($routeApplicable == 'Yes')
              <div class="row form-row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label class="{{ $storeSettings && $storeSettings->route_applicable == 'Yes' ? 'required' : '' }}">Route</label>
                    <select class="form-control" id="route_id" name="route_id">
                      <option value="0">NULL</option>
                      @foreach($route as $rout)
                      <option value="{{$rout->id}}" {{ old('route_id') == $rout->id ? 'selected' : '' }}>
                        {{$rout->code}}-{{$rout->name}}
                      </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
              @else
              <div class="row form-row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label class="required">Sales Executive</label>
                    <select class="form-control" id="salesman_id" name="salesman_id">
                      <option value="">Select Sales Executive</option>
                      @foreach($salesmen as $salesman)
                      <option value="{{ $salesman->id }}" {{ old('salesman_id') == $salesman->id ? 'selected' : '' }}>
                        {{ $salesman->name }}
                      </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
              @endif
            </div>
            
            <!-- ✅ Tabs for Contacts and Activities -->
            <ul class="nav nav-tabs mt-4" id="customerTabs" role="tablist">
              <li class="nav-item">
                <a class="nav-link active" id="contacts-tab" data-toggle="tab" href="#contacts" role="tab">
                  Contacts
                </a>
              </li>
              <li class="nav-item">
  <a class="nav-link" id="bank-details-tab" data-toggle="tab" href="#bank-details" role="tab">
    Bank Details
  </a>
</li>
            
            </ul>
            
            <div class="tab-content border p-3" id="customerTabsContent">
              <!-- Contacts Tab -->
              <div class="tab-pane fade show active" id="contacts" role="tabpanel">
                <div class="row mb-3">
                  <div class="col-md-12">
                    <button type="button" class="btn btn-success btn-sm" id="addContactBtn">
                      <i class="fas fa-plus"></i> Add Contact
                    </button>
                  </div>
                </div>
                
                <div class="table-responsive">
                  <table class="table table-bordered" id="contactsTable">
                    <thead class="thead-light">
                      <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                       
                          <th>Date Of Birth</th>
                           <th>Role</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody id="contactsTableBody">
                      <!-- Contacts will be added here dynamically -->
                    </tbody>
                  </table>
                </div>
                
                <!-- Hidden template for contact row -->
                <template id="contactRowTemplate">
                  <tr class="contact-row">
                    <td>
                      <input type="text" class="form-control" name="contacts[][name]" placeholder="Name" required>
                    </td>
                    <td>
                      <input type="email" class="form-control" name="contacts[][email]" placeholder="Email">
                    </td>
                   <td class="contact-phone-cell">
      <input type="tel" class="form-control contact-phone-input" name="contacts[][phone]" placeholder="Phone">
      <input type="hidden" class="contact-full-phone" name="contacts[][full_phone]" value="">
    </td>
                    
                      <td>
                      <input type="date" class="form-control" name="contacts[][date_of_birth]" placeholder="Role">
                       </td>
                     <td>
                      <input type="text" class="form-control" name="contacts[][role]" placeholder="Role">

</td>

                    <td>
                      <button type="button" class="btn btn-danger btn-sm remove-contact">
                        <i class="fas fa-trash"></i>
                      </button>
                    </td>
                  </tr>
                </template>
               </div>  
              
<div class="tab-pane fade" id="bank-details" role="tabpanel">
  
  <div class="row mb-3">
    <div class="col-md-12">
      <button type="button" class="btn btn-success btn-sm" id="addBankBtn">
        <i class="fas fa-plus"></i> Add Bank
      </button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered" id="bankTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Bank Name</th>
          <th>Country</th>
          <th>Branch</th>
          <th>Swift</th>
          <th>Account No</th>
          <th>IBAN</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody id="bankTableBody"></tbody>
    </table>
  </div>

  <!-- Template -->
  <template id="bankRowTemplate">
    <tr class="bank-row">
      <td><input type="text" class="form-control" name="banks[][bank_code]" placeholder="Code"></td>
      <td><input type="text" class="form-control" name="banks[][bank_name]" placeholder="Bank Name"></td>
      <td><input type="text" class="form-control" name="banks[][bank_country]" placeholder="Country" ></td>
      <td><input type="text" class="form-control" name="banks[][branch]"  placeholder="Branch"></td>
      <td><input type="text" class="form-control" name="banks[][swift_code]" placeholder="Swift Code"></td>
      <td><input type="text" class="form-control" name="banks[][account_no]" placeholder="Account No"></td>
      <td><input type="text" class="form-control" name="banks[][iban_no]" placeholder="IBAN No"></td>
      <td>
        <button type="button" class="btn btn-danger btn-sm remove-bank">
          <i class="fas fa-trash"></i>
        </button>
      </td>
    </tr>
  </template>

</div>


          
            <!-- Submit Button -->
            <div class="row mt-4">
              <div class="col-md-12 submitbutton text-lefy">
                <button type="submit" class="btn btn-primary mb-2 submit">
                  Submit <i class="fas fa-save ml-2"></i>
                </button>
                <a href="{{ route('supplier.index') }}" class="btn btn-light mb-2 ml-2">
                  Cancel
                </a>
              </div>
            </div>
            <input type="hidden" name="force_create" id="force_create" value="0">
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
@section('script')
<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<script>
const countryPhoneDigits = @json(
    $countries->mapWithKeys(function ($country) {
        return [strtolower($country->iso_code) => (int) ($country->phone_digits )];
    })
);
</script>
<script>
  // Store phone input instances for contacts
  const defaultCountry = "{{ strtolower($defaultCountry->iso_code ?? 'ae') }}";
    function validatePhoneLength(input, iti) {

    const country = iti.getSelectedCountryData().iso2;

    let digits = input.value.replace(/\D/g, '');

    // Prevent typing more than allowed
    if (digits.length > maxDigits) {
        digits = digits.substring(0, maxDigits);
        input.value = digits;
    }

    if (digits.length !== maxDigits) {
        input.setCustomValidity('Phone number must contain exactly ' + maxDigits + ' digits.');
    } else {
        input.setCustomValidity('');
    }
}
  let contactPhoneInstances = [];
  
  // Flag to prevent double submission
  let isSubmitting = false;
  
  // Initialize main contact number field
  const phoneInputField = document.querySelector("#contact_number");
  let mainPhoneInput = null;
  
  if (phoneInputField) {
    mainPhoneInput = window.intlTelInput(phoneInputField, {
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
        separateDialCode: true,
        preferredCountries: ['ae', 'sa', 'us', 'gb'],
        initialCountry: defaultCountry,
    });

    phoneInputField.addEventListener('input', function () {
        validatePhoneLength(this, mainPhoneInput);
    });

    phoneInputField.addEventListener('countrychange', function () {
        validatePhoneLength(this, mainPhoneInput);
    });
}

  // Function to get full international number for main field
  function getFullContactNumber() {
    if (mainPhoneInput && mainPhoneInput.getNumber) {
      return mainPhoneInput.getNumber();
    }
    return '';
  }

  // Function to initialize intl-tel-input on a contact phone field
   function initContactPhoneInput(element, index) {
    if (element && !element.hasAttribute('data-iti-instance')) {
      const phoneInput = window.intlTelInput(element, {
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
        separateDialCode: true,
        preferredCountries: ['ae', 'sa', 'us', 'gb'],
        initialCountry: defaultCountry,
      });
      element.addEventListener('input', function () {
    validatePhoneLength(this, phoneInput);
});

element.addEventListener('countrychange', function () {
    validatePhoneLength(this, phoneInput);
});
      
      // Store instance for later cleanup
      contactPhoneInstances.push({
        element: element,
        instance: phoneInput,
        index: index
      });
      
      element.setAttribute('data-iti-instance', 'true');
      
      // Update hidden field when phone changes
      $(element).on('blur keyup change', function() {
        const fullNumber = phoneInput.getNumber();
        $(this).closest('td').find('.contact-full-phone').val(fullNumber);
      });
      
      // Update on country change
      element.addEventListener("countrychange", function() {
        const fullNumber = phoneInput.getNumber();
        $(this).closest('td').find('.contact-full-phone').val(fullNumber);
      });
    }
  }

  $(document).ready(function() {
    // CREDIT fields toggle
    $('#payment_terms').change(function() {
      if($(this).val() == 'CREDIT') {
        $('#credit').show();
      } else {
        $('#credit').hide();
      }
    });
    
    // Initialize credit field visibility
    if($('#payment_terms').val() == 'CREDIT') {
      $('#credit').show();
    }
    
    // Customer specific fields toggle - with null check
    function toggleCustomerFields() {
      const isCustomerElement = document.getElementById('is_customer');
      // Check if is_customer is a select element (not hidden input)
      let isCustomer = 'No';
      if (isCustomerElement && isCustomerElement.tagName === 'SELECT') {
        isCustomer = isCustomerElement.value;
      }
      
      const routeApplicable = "{{ $routeApplicable }}";
      
      if (isCustomer === 'Yes') {
        $('.customer-specific-fields').show();
        if (routeApplicable === 'Yes') {
          $('#route_id').prop('required', true);
        } else {
          $('#salesman_id').prop('required', true);
        }
      } else {
        $('.customer-specific-fields').hide();
        $('#route_id, #salesman_id').prop('required', false);
      }
    }
    
    toggleCustomerFields();
    
    // Only attach change event if is_customer is a select element
    const isCustomerElement = document.getElementById('is_customer');
    if (isCustomerElement && isCustomerElement.tagName === 'SELECT') {
      $('#is_customer').change(toggleCustomerFields);
    }
    
    // Get default GL values from PHP
    const defaultReceivableGL = "{{ $defaultReceivableGL ?? 0 }}";
    const defaultPayableGL = "{{ $defaultPayableGL ?? 0 }}";
    
    // Toggle GL fields and auto-fill based on selection - WITH NULL CHECKS
    const isCustomerSelect = document.getElementById('is_customer');
    const isSupplierSelect = document.getElementById('is_supplier');
    const receivableGL = document.getElementById('receivable_gl_id');
    const payableGL = document.getElementById('payable_gl_id');
    
    function handleReceivableGL() {
      // Only proceed if receivableGL exists AND is_customer is a select element
      if (!receivableGL) return;
      
      let isCustomer = false;
      if (isCustomerSelect && isCustomerSelect.tagName === 'SELECT') {
        isCustomer = (isCustomerSelect.value === 'Yes');
      }
      
      if (isCustomer) {
        receivableGL.disabled = false;
        const currentVal = $(receivableGL).val();
        if (defaultReceivableGL != 0 && (currentVal == 0 || currentVal === null)) {
          $(receivableGL).val(defaultReceivableGL).trigger('change.select2');
        }
      } else {
        receivableGL.disabled = true;
        $(receivableGL).val(0).trigger('change.select2');
      }
    }
    
  function handlePayableGL() {
    if (!payableGL) return;

    // Always enable supplier payable GL
    payableGL.disabled = false;

    const currentVal = $(payableGL).val();

    if (defaultPayableGL != 0 && (currentVal == 0 || currentVal === null || currentVal === '')) {
        $(payableGL).val(defaultPayableGL).trigger('change.select2');
    }
}
    
    // Initialize GL fields
    handleReceivableGL();
    handlePayableGL();
    
    // Attach change events only if elements exist as SELECT
    if (isCustomerSelect && isCustomerSelect.tagName === 'SELECT') {
      isCustomerSelect.addEventListener('change', function() {
        handleReceivableGL();
      });
    }
    
    // if (isSupplierSelect && isSupplierSelect.tagName === 'SELECT') {
    //   isSupplierSelect.addEventListener('change', function() {
    //     handlePayableGL();
    //   });
    // }
    
    // Bank management
    let bankCount = 0;
    
    $('#addBankBtn').click(function () {
      const template = $('#bankRowTemplate').html();
      const newRow = $(template);
      
      newRow.find('input').each(function () {
        let name = $(this).attr('name');
        if (name) {
          $(this).attr('name', name.replace('[]', '[' + bankCount + ']'));
        }
      });
      
      $('#bankTableBody').append(newRow);
      bankCount++;
    });
    
    $(document).on('click', '.remove-bank', function () {
      $(this).closest('tr').remove();
    });
    
    // Contact management
    let contactCount = 0;
    
    $('#addContactBtn').click(function() {
      const template = $('#contactRowTemplate').html();
      const newRow = $(template);
      
      // Update names with unique index
      newRow.find('input, select').each(function() {
        const name = $(this).attr('name');
        if (name) {
          $(this).attr('name', name.replace('[]', '[' + contactCount + ']'));
        }
      });
      
      $('#contactsTableBody').append(newRow);
      
      // Initialize phone input for this new contact row
      const phoneInput = newRow.find('.contact-phone-input')[0];
      if (phoneInput) {
        initContactPhoneInput(phoneInput, contactCount);
      }
      
      contactCount++;
    });
    
    // Remove contact row and cleanup phone instance
    $(document).on('click', '.remove-contact', function() {
      const row = $(this).closest('tr');
      const phoneInput = row.find('.contact-phone-input')[0];
      
      // Clean up intl-tel-input instance
      if (phoneInput && phoneInput.itiInstance) {
        phoneInput.itiInstance.destroy();
      }
      
      row.remove();
    });
    
    // Country-Province AJAX
    $('#country_id').on('change', function() {
      var countryId = $(this).val();
      if(countryId) {
        $.ajax({
          url: "{{ url('/get-provinces') }}/" + countryId,
          type: "GET",
          dataType: "json",
          success: function(data) {
            $('#province_id').empty();
            $('#province_id').append('<option value="">-- Select Province --</option>');
            $.each(data, function(key, value) {
              $('#province_id').append('<option value="'+ value.id +'">'+ value.name +'</option>');
            });
          },
          error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
          }
        });
      } else {
        $('#province_id').empty();
        $('#province_id').append('<option value="">-- Select Province --</option>');
      }
    });
    
    // Select2 for dropdowns - only if elements exist
    if ($('.customer-select').length) {
      $('.customer-select').select2({
        placeholder: "Select an option",
        allowClear: true
      });
    }
    
    // Prevent form submission on Enter key
    $('#customerForm').on('keydown', function(event) {
      if (event.key === 'Enter' && !$(event.target).is('textarea')) {
        event.preventDefault();
      }
    });
    
    // Set minimum date for date of birth
    const today = new Date();
    const minDate = new Date(today.getFullYear() - 100, today.getMonth(), today.getDate());
    const maxDate = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
    
    $('input[name="date_of_birth"]').attr('max', maxDate.toISOString().split('T')[0]);
    $('input[name="date_of_birth"]').attr('min', minDate.toISOString().split('T')[0]);
    
    // Update main hidden contact field when main phone changes
    if (mainPhoneInput && phoneInputField) {
      $('#contact_number').on('blur keyup change', function() {
        const fullNumber = getFullContactNumber();
        $('#full_contact_number').val(fullNumber);
      });
      
      phoneInputField.addEventListener("countrychange", function() {
        const fullNumber = getFullContactNumber();
        $('#full_contact_number').val(fullNumber);
      });
    }
    
    // ✅ DOUBLE-CLICK PREVENTION - Before form submission
    $('#customerForm').on('submit', function(e) {
      // If already submitting, prevent the submission
      if (isSubmitting) {
        e.preventDefault();
        console.warn('Form is already being submitted. Please wait...');
        return false;
      }
      
      // Prevent default to handle validation first
      e.preventDefault();
      
      // Final phone number validation
      // if (mainPhoneInput) {
      //   const fullNumber = getFullContactNumber();
      //   $('#full_contact_number').val(fullNumber);
        
      //   if ($('#contact_number').val().trim() !== '' && !mainPhoneInput.isValidNumber()) {
      //     console.warn('Invalid phone number format');
      //     // Optionally show a warning to user
      //     Swal.fire({
      //       title: 'Invalid Phone Number',
      //       text: 'Please enter a valid international phone number.',
      //       icon: 'warning',
      //       confirmButtonText: 'OK'
      //     });
      //     // Re-enable submission flag if validation fails
      //     isSubmitting = false;
      //     return false;
      //   }
      // }
      
      // Update all contact phone hidden fields
      $('.contact-phone-input').each(function() {
        if (this.itiInstance) {
          const fullNumber = this.itiInstance.getNumber();
          $(this).closest('td').find('.contact-full-phone').val(fullNumber);
        }
      });
      
      // Set the submitting flag
      isSubmitting = true;
      
      // Disable the submit button to prevent additional clicks
      const submitBtn = $('button[type="submit"]');
      submitBtn.prop('disabled', true);
      submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Submitting...');
      
      // Add a subtle visual indicator
      $('body').css('cursor', 'wait');
      $('form').css('opacity', '0.7');
      
      // Show loading toast/notification (optional)
      Swal.fire({
        title: 'Submitting...',
        text: 'Please wait while we save your data.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });
      
      // Submit the form
      this.submit();
    });
    
    // ✅ Reset submission flag if form validation fails (browser validation)
    $('input, select, textarea').on('invalid', function() {
      if (isSubmitting) {
        isSubmitting = false;
        $('button[type="submit"]').prop('disabled', false);
        $('button[type="submit"]').html('Submit <i class="fas fa-save ml-2"></i>');
        $('body').css('cursor', 'default');
        $('form').css('opacity', '1');
        Swal.close();
      }
    });
  });

  // Duplicate check function with double-click prevention
  $('input[name="name"]').on('blur', function () {
    let name = $(this).val();
    if (name.trim() === '') return;
    
    $.ajax({
      url: "{{ route('customer.checkDuplicate') }}",
      type: "POST",
      data: {
        _token: "{{ csrf_token() }}",
        name: name
      },
      success: function (response) {
        if (response.exists) {
          Swal.fire({
            title: 'Duplicate Found!',
            text: "Duplicate record exists. Do you want to proceed?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'No',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#dc3545'
          }).then((result) => {
            if (result.isConfirmed) {
              $('#force_create').val(1);
            } else {
              $('input[name="name"]').val('').focus();
              $('#force_create').val(0);
            }
          });
        }
      }
    });
  });
</script>
<style>
  .required:after {
    content:" *";
    color: red;
  }
  .form-row {
    margin-bottom: 15px;
  }
  
  /* Fix for intl-tel-input alignment */
  .iti {
    width: 100%;
    display: block !important;
  }
  
  .iti__flag-container {
    z-index: 1;
  }
  
  .iti__selected-flag {
    background-color: #f8f9fa;
    border-radius: 4px 0 0 4px;
    height: 38px;
  }
  
  .iti--separate-dial-code .iti__selected-dial-code {
    font-size: 14px;
  }
  
  /* Ensure proper input height */
  #contact_number {
    padding-left: 100px !important;
    height: 38px;
  } 
</style>
<script>
$(document).ready(function() {
    // When the hidden input changes, update the display select
    $('#payable_gl_id').on('change', function() {
        const value = $(this).val();
        $('#payable_gl_id_display').val(value);
    });
    
    // When the display select changes (though disabled, it won't trigger)
    // But if you want to sync manually when needed:
    $('#payable_gl_id_display').on('change', function() {
        const value = $(this).val();
        $('#payable_gl_id').val(value);
    });
});
</script>
@endsection