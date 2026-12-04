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
      <div class="mz-hero"><div><h1>Edit supplier</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('supplier.index')])</div></div>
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
          
          <form class="form-sample" action="{{ route('supplier.update',$customer->id) }}" method="post" enctype="multipart/form-data" id="customerForm">
            {{csrf_field()}}
            @method('PUT')
            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <!-- Row 1: Customer Name, Email, Contact No -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Supplier Name</label>
                  <input type="text" class="form-control" placeholder="Supplier Name" name="name" value="{{$customer->name}}" required="true" />
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label>Email</label>
                  <input type="text" class="form-control" placeholder="E-mail" name="email" value="{{$customer->email}}" />
                </div>
              </div>
              
              <div class="col-md-4">
  <div class="form-group">
    <label class="required">Contact No</label>
    <input type="tel" class="form-control" placeholder="Contact No" name="contact_number" value="{{$customer->contact_number}}" required="true" id="contact_number" />
    <input type="hidden" name="contact_number" id="full_contact_number" value="{{$customer->full_contact_number}}" />
  </div>
</div>
            </div>
            
            <!-- Row 2: Address, Building, Flat No -->
            <div class="row form-row">
              <div class="col-md-8">
                <div class="form-group">
                  <label>Address</label>
                  <textarea class="form-control" name="address" rows="3" placeholder="Address">{{$customer->address}}</textarea>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label>Building</label>
                  <input type="text" class="form-control" placeholder="Building" name="Building" value="{{$customer->Building}}" />
                </div>
              </div>
              
             
            </div>
            
            <!-- Row 3: TRN, Image, Bill Type -->
            <div class="row form-row">
               <div class="col-md-4">
                <div class="form-group">
                  <label>Flat No</label>
                  <input type="text" class="form-control" placeholder="Flat No" name="Flat_no" value="{{$customer->Flat_no}}" />
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  @php
    $store = \App\Models\Store::find(Auth::user()->store_id);
@endphp
<label>{{ $store->vat_label ?? 'TRN' }}</label>
                  <input type="text" class="form-control" placeholder="{{ $store->vat_label ?? 'TRN' }}" name="trn" value="{{$customer->trn}}" />
                </div>
              </div>
              
             
              
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Bill Type</label>
                  <select class="form-control" id="payment_terms" name="payment_terms">
                    <option value="CASH" {{ $customer->payment_terms == 'CASH' ? 'selected' : '' }}>CASH</option>
                    <option value="CREDIT" {{ $customer->payment_terms == 'CREDIT' ? 'selected' : '' }}>CREDIT</option>
                    <option value="BILLTOBILL" {{ $customer->payment_terms == 'BILLTOBILL' ? 'selected' : '' }}>BILL TO BILL</option>
                  </select>
                </div>
              </div>
            </div>
            
            <!-- Credit Fields (Conditional) -->
            <div class="credit" id="credit" style="display: {{ $customer->payment_terms == 'CREDIT' ? 'block' : 'none' }};">
              <div class="row form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Credit Limit</label>
                    <input type="text" class="form-control" placeholder="Credit Limit" name="credit_limit" value="{{$customer->credit_limit}}" />
                  </div>
                </div>
                
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Credit Days</label>
                    <input type="text" class="form-control" placeholder="Credit Days" name="credit_days" value="{{$customer->credit_days}}" />
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Row 4: Country, Province, Is Customer -->
            <div class="row form-row">
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Country</label>
                  <select class="form-control customer-select" id="country_id" name="country_id">
                    <option value="">-- Select Country --</option>
                    @foreach($country as $count)
                    <option value="{{ $count->id }}" {{ $count->id == $customer->country_id ? 'selected' : '' }}>
                      {{ $count->name }}
                    </option>
                    @endforeach
                  </select>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Province</label>
                  <select class="form-control customer-select" id="province_id" name="province_id">
                    <option value="">-- Select Province --</option>
                    @foreach($province as $provinc)
                    <option value="{{ $provinc->id }}" {{ $provinc->id == $customer->province_id ? 'selected' : '' }}>
                      {{ $provinc->name }}
                    </option>
                    @endforeach
                  </select>
                </div>
              </div>
               @if($restrictCreditors != 'yes')
              <!-- <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Is Customer</label>
                  <select class="form-control" id="is_customer" name="is_customer">
                    <option value="Yes" {{ $customer->is_customer == 'Yes' ? 'selected' : '' }}>Yes</option>
                    <option value="No" {{ $customer->is_customer == 'No' ? 'selected' : '' }}>No</option>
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
                    <option value="Yes" {{ $customer->is_supplier == 'Yes' ? 'selected' : '' }}>Yes</option>
                    <option value="No" {{ $customer->is_supplier == 'No' ? 'selected' : '' }}>No</option>
                  </select>
                </div>
              </div> -->
                             @if($restrictCreditors != 'yes')

              <!-- <div class="col-md-4">
                <div class="form-group">
                  <label class="required">Receivable GL</label>
                  <select class="form-control customer-select" id="receivable_gl_id" name="receivable_gl_id">
                    <option value="0" {{ empty($customer->receivable_gl_id) || $customer->receivable_gl_id == 0 ? 'selected' : '' }}>NULL</option>
                    @foreach($accountHeadReceivable as $receivable)
                    <option value="{{ $receivable->id }}" {{ $receivable->id == $customer->receivable_gl_id ? 'selected' : '' }}>
                      {{ $receivable->Code }} - {{ $receivable->name }}
                    </option>
                    @endforeach
                  </select>
                </div>
              </div> -->
               @else
                     <input type="hidden" name="receivable_gl_id" value="0">
       @endif
              
        @php
    $selectedPayableGL = old(
        'payable_gl_id',
        $customer->payable_gl_id ?: $defaultPayableGL
    );
@endphp

<div class="col-md-4">
    <div class="form-group">
        <label class="required">Payable GL</label>

      <select class="form-control customer-select" id="payable_gl_id_display">
    <option value="0">NULL</option>
    @foreach($accountHeadPayble as $payble)
        <option value="{{ $payble->id }}"
            {{ $selectedPayableGL == $payble->id ? 'selected' : '' }}>
            {{ $payble->Code }} - {{ $payble->name }}
        </option>
    @endforeach
</select>

        <input type="hidden"
               name="payable_gl_id"
               id="payable_gl_id"
               value="{{ $selectedPayableGL }}">
    </div>
</div>
            
            <!-- Customer Specific Fields (Conditional) -->
            <div class="customer-specific-fields" style="display: {{ $customer->is_customer == 'Yes' ? 'block' : 'none' }};">
              @php
              $routeApplicable = isset($storeSettings->route_applicable) ? $storeSettings->route_applicable : 'Yes';
              @endphp
              
              <div class="row form-row">
                <div class="col-md-4">
                  @if($routeApplicable == 'Yes')
                  <div class="form-group">
                    <label class="{{ $storeSettings && $storeSettings->route_applicable == 'Yes' ? 'required' : '' }}">Route</label>
                    <select class="form-control" id="route_id" name="route_id">
                      <option value="0">NULL</option>
                      @foreach($route as $rout)
                      <option value="{{$rout->id}}" {{ $rout->id == $customer->route_id ? 'selected' : '' }}>
                        {{$rout->code}}-{{$rout->name}}
                      </option>
                      @endforeach
                    </select>
                  </div>
                  @else
                  <div class="form-group">
                    <label class="required">Sales Executive</label>
                    <select class="form-control" id="salesman_id" name="salesman_id">
                      <option value="">Select Sales Executive</option>
                      @foreach($salesmen as $salesman)
                      <option value="{{ $salesman->id }}" {{ $salesman->id == $customer->salesman_id ? 'selected' : '' }}>
                        {{ $salesman->name }}
                      </option>
                      @endforeach
                    </select>
                  </div>
                  @endif
                </div>

                 <div class="col-md-4">
                <div class="form-group">
                  <label>Image</label>
                  <input type="file" class="form-control" name="image" />
                  @if($customer->cust_image)
                  <div class="mt-2">
                    <img src="{{url('/uploads/customer/'.$customer->cust_image) }}" alt="" width="100px" height="100px" class="img-thumbnail">
                  </div>
                  @endif
                </div>
              </div>

              </div>
            </div>
            
            <!-- ✅ Tabs for Contacts -->
            <ul class="nav nav-tabs mt-4" id="customerTabs" role="tablist">
              <li class="nav-item">
                <a class="nav-link active" id="contacts-tab" data-toggle="tab" href="#contacts" role="tab">
                  Contacts
                </a>
              </li>
              <!-- Add this new tab link after the Contacts tab -->
<li class="nav-item">
  <a class="nav-link" id="bank-details-tab" data-toggle="tab" href="#bank-details" role="tab">
    Bank Details
  </a>
</li>

<li class="nav-item">
        <a class="nav-link" id="customer-list-tab" data-toggle="tab" href="#customer-list" role="tab">
           Link To Customer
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
                      <!-- Existing contacts will be loaded here -->
                      @foreach($customer->contacts as $index => $contact)
                      <tr class="contact-row">
                        <td>
                          <input type="text" class="form-control" name="contacts[{{$index}}][name]" placeholder="Name" value="{{ $contact->name }}" required>
                          <input type="hidden" name="contacts[{{$index}}][id]" value="{{ $contact->id }}">
                        </td>
                        <td>
                          <input type="email" class="form-control" name="contacts[{{$index}}][email]" placeholder="Email" value="{{ $contact->email }}">
                        </td>
                      <td class="contact-phone-cell">
      <input type="tel" class="form-control contact-phone-input" name="contacts[{{$index}}][phone]" placeholder="Phone" value="{{ $contact->phone }}" data-full-phone="{{ $contact->full_phone }}">
      <input type="hidden" class="contact-full-phone" name="contacts[{{$index}}][full_phone]" value="{{ $contact->full_phone }}">
    </td>
                        <td>
                          <input type="date" class="form-control" name="contacts[{{$index}}][birth_date]" value="{{ $contact->date_of_birth ? \Carbon\Carbon::parse($contact->date_of_birth)->format('Y-m-d') : '' }}">
                        </td>
                        <td>
                          <input type="text" class="form-control" name="contacts[{{$index}}][role]" placeholder="Role" value="{{ $contact->role }}">
                        </td>
                        <td>
                          <button type="button" class="btn btn-danger btn-sm remove-contact">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                      @endforeach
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
                      <input type="date" class="form-control" name="contacts[][date_of_birth]">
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

      <tbody id="bankTableBody">
        @foreach($customer->bankDetails as $index => $bank)
        <tr class="bank-row">
          <td>
            <input type="text" class="form-control" name="banks[{{$index}}][bank_code]" value="{{ $bank->bank_code }}">
            <input type="hidden" name="banks[{{$index}}][id]" value="{{ $bank->id }}">
          </td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][bank_name]" value="{{ $bank->bank_name }}"></td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][bank_country]" value="{{ $bank->bank_country }}"></td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][branch]" value="{{ $bank->branch }}"></td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][swift_code]" value="{{ $bank->swift_code }}"></td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][account_no]" value="{{ $bank->account_no }}"></td>
          <td><input type="text" class="form-control" name="banks[{{$index}}][iban_no]" value="{{ $bank->iban_no }}"></td>
          <td>
            <button type="button" class="btn btn-danger btn-sm remove-bank">
              <i class="fas fa-trash"></i>
            </button>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <!-- Template -->
  <template id="bankRowTemplate">
    <tr class="bank-row">
      <td><input type="text" class="form-control" name="banks[][bank_code]"></td>
      <td><input type="text" class="form-control" name="banks[][bank_name]"></td>
      <td><input type="text" class="form-control" name="banks[][bank_country]"></td>
      <td><input type="text" class="form-control" name="banks[][branch]"></td>
      <td><input type="text" class="form-control" name="banks[][swift_code]"></td>
      <td><input type="text" class="form-control" name="banks[][account_no]"></td>
      <td><input type="text" class="form-control" name="banks[][iban_no]"></td>
      <td>
        <button type="button" class="btn btn-danger btn-sm remove-bank">
          <i class="fas fa-trash"></i>
        </button>
      </td>
    </tr>
  </template>

</div>
<!-- Customer List Tab -->
<div class="tab-pane fade" id="customer-list" role="tabpanel">
    <div class="row mb-3">
        <div class="col-md-12">
           
        </div>
    </div>
    
    <!-- Current Linked Customer (Display Only) -->
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-light">
                    <strong>Currently Linked Customer</strong>
                </div>
                <div class="card-body" id="linkedCustomerDisplay">
                    @if($currentLinkedCustomerId)
                        @php
                            $linkedCustomer = $customer->linkedCustomers->first();
                        @endphp
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 mb-0">
                                <i class="fas fa-user-check text-success"></i>
                                <span class="linked-customer-name">{{ $linkedCustomer->name }}</span>
                            </span>
                            <button type="button" class="btn btn-danger btn-sm unlink-customer" data-customer-id="{{ $linkedCustomer->id }}">
                                <i class="fas fa-unlink"></i> Unlink
                            </button>
                        </div>
                    @else
                        <span class="text-muted" id="noCustomerMessage">No customer linked to this supplier.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
    <!-- Link New Customer Section -->
    <div class="row mb-3">
    <div class="col-md-8">
        <div class="d-flex align-items-end">
            <div class="flex-grow-1 mr-3">
                <div class="form-group mb-0">
                    <label>Link New Customer</label>
                    <select class="form-control" id="customerSearch" style="width: 100%;">
                        <option value="">Search and select a customer...</option>
                        @foreach($availableCustomers as $availableCustomer)
                            <option value="{{ $availableCustomer->id }}">
                                {{ $availableCustomer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <button type="button" class="btn btn-primary" id="linkCustomerBtn">
                    <i class="fas fa-link"></i> Link Customer
                </button>
            </div>
        </div>
    </div>
</div>
    <p class="text-muted small mb-2">After linking, press <b>Update</b> to save the supplier: the link is kept only when the supplier is saved. A linked supplier and customer can then be offset in <a href="{{ route('party-offset.create') }}">Party Offset</a>.</p>
    
    <!-- Hidden input for linked customer ID -->
    <div id="linkedCustomerIds">
        @if($currentLinkedCustomerId)
        <input type="hidden" name="linked_customer_id" value="{{ $currentLinkedCustomerId }}" id="linkedCustomerIdInput">
        @else
        <input type="hidden" name="linked_customer_id" value="" id="linkedCustomerIdInput">
        @endif
    </div>
</div>
            </div>
            
            <!-- Submit Button -->
            <div class="row mt-4">
              <div class="col-md-12 submitbutton text-lefy">
                <button type="submit" class="btn btn-primary mb-2 submit">
                  Update <i class="fas fa-save ml-2"></i>
                </button>
                <a href="{{ route('supplier.index') }}" class="btn btn-light mb-2 ml-2">
                  Cancel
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
  // (2026-12-04) supplier/{id}/edit#customer-list (from Party Offset or the supplier list): open the Link To Customer tab
  document.addEventListener('DOMContentLoaded', function () {
    if (location.hash === '#customer-list' && window.jQuery) { jQuery('#customer-list-tab').tab('show'); var t = document.getElementById('customer-list-tab'); if (t) t.scrollIntoView({ block: 'center' }); }
  });
</script>
<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<!-- <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> -->

<script>
 // Link Customer functionality
$(document).ready(function() {
    // Initialize Select2 for customer search
    $('#customerSearch').select2({
        placeholder: "Search for customers...",
        allowClear: true,
        minimumInputLength: 1,
        ajax: {
            url: "{{ route('supplier.available-customers') }}",
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term,
                    supplier_id: {{ $customer->id }},
                    _token: '{{ csrf_token() }}'
                };
            },
            processResults: function(data) {
                return {
                    results: data.map(function(customer) {
                        return {
                            id: customer.id,
                            text: customer.name 
                        };
                    })
                };
            },
            cache: true
        }
    });
    
    // Link customer - replaces any existing link
    $('#linkCustomerBtn').click(function() {
        var customerId = $('#customerSearch').val();
        
        if (!customerId) {
            alert('Please select a customer to link.');
            return;
        }
        
        // Get customer name from selected option
        var customerName = $('#customerSearch option:selected').text();
        customerName = customerName.split('(')[0].trim();
        
        // Check if there's already a linked customer display
        var existingLinkedCustomer = $('.linked-customer-name');
        
        if (existingLinkedCustomer.length > 0) {
            // Update existing customer name only
            existingLinkedCustomer.text(customerName);
            
            // Update the unlink button data attribute
            $('.unlink-customer').data('customer-id', customerId);
        } else {
            // If no linked customer exists, create the full display
            var currentLinkedHtml = `
                <div class="d-flex justify-content-between align-items-center" id="linkedCustomerContainer">
                    <span class="h5 mb-0">
                        <i class="fas fa-user-check text-success"></i>
                        <span class="linked-customer-name">${customerName}</span>
                    </span>
                    <button type="button" class="btn btn-danger btn-sm unlink-customer" data-customer-id="${customerId}">
                        <i class="fas fa-unlink"></i> Unlink
                    </button>
                </div>
            `;
            $('#linkedCustomerDisplay').html(currentLinkedHtml);
        }
        
        // Update hidden input with the new customer ID
        $('#linkedCustomerIdInput').val(customerId);
        
        // Clear search
        $('#customerSearch').val('').trigger('change');
        
        alert('Customer linked successfully!');
    });
    
    // Unlink customer with native confirm
    $(document).on('click', '.unlink-customer', function() {
        var customerId = $(this).data('customer-id');
        var $this = $(this);
        
        if (confirm('Are you sure you want to unlink this customer?')) {
            // Remove the entire container div
            $('#linkedCustomerContainer').remove();
            
            // Show "No customer linked" message
            var noCustomerHtml = `<span class="text-muted" id="noCustomerMessage">No customer linked to this supplier.</span>`;
            $('#linkedCustomerDisplay').html(noCustomerHtml);
            
            // Clear hidden input
            $('#linkedCustomerIdInput').val('');
            
            // Add a hidden field to indicate unlink action
            // This ensures the backend knows to unlink even if form is submitted
            if ($('input[name="unlink_customer"]').length === 0) {
                $('#customerForm').append('<input type="hidden" name="unlink_customer" value="1">');
            }
            
            alert('Customer has been unlinked.');
        }
    });
    
    // On form submit, ensure the customer ID is set
    $('#customerForm').on('submit', function(e) {
        // If there's no customer ID, add unlink flag
        if (!$('#linkedCustomerIdInput').val() || $('#linkedCustomerIdInput').val() === '') {
            if ($('input[name="unlink_customer"]').length === 0) {
                $(this).append('<input type="hidden" name="unlink_customer" value="1">');
            }
        }
    });
});
</script>
<script>
const countryPhoneDigits = @json(
    $countries->mapWithKeys(function ($country) {
        return [strtolower($country->iso_code) => (int) ($country->phone_digits )];
    })
);

const defaultCountry = "{{ strtolower($defaultCountry->iso_code ?? 'ae') }}";

function validatePhoneLength(input, iti) {
    const country = iti.getSelectedCountryData().iso2;

    let digits = input.value.replace(/\D/g, '');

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
</script>

<script type="text/javascript">
  // Store phone input instances for contacts
  let contactPhoneInstances = [];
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
    
    // Set initial number if full_contact_number exists
    const fullContactNumber = $('#full_contact_number').val();
    if (fullContactNumber) {
      mainPhoneInput.setNumber(fullContactNumber);
    }
    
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
  function initContactPhoneInput(element, index, existingFullNumber = null) {
    if (element && !element.hasAttribute('data-iti-instance')) {
      const phoneInput = window.intlTelInput(element, {
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
        separateDialCode: true,
        preferredCountries: ['ae', 'sa', 'us', 'gb'],
        initialCountry: defaultCountry,
      });
      
      // Set existing number if available
      if (existingFullNumber) {
        phoneInput.setNumber(existingFullNumber);
        $(element).closest('td').find('.contact-full-phone').val(existingFullNumber);
      }
      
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
    // Initialize variables
    let contactCount = {{ count($customer->contacts) }};
    
    // Initialize existing contact phone inputs
    $('.contact-phone-input').each(function(index) {
      const existingFullPhone = $(this).data('full-phone') || $(this).closest('td').find('.contact-full-phone').val();
      initContactPhoneInput(this, index, existingFullPhone);
    });
    
    // CREDIT fields toggle
    $('#payment_terms').change(function() {
      if($(this).val() == 'CREDIT') {
        $('#credit').show();
      } else {
        $('#credit').hide();
      }
    });
    
    const defaultReceivableGL = "{{ $defaultReceivableGL ?? 0 }}";
    const defaultPayableGL = "{{ $defaultPayableGL ?? 0 }}";
    
    function applySystemSetupGL() {
      // Safely get values with null checks
      let isCustomer = 'No';
      let isSupplier = 'No';
      
      const isCustomerElement = document.getElementById('is_customer');
      const isSupplierElement = document.getElementById('is_supplier');
      
      if (isCustomerElement && isCustomerElement.tagName === 'SELECT') {
        isCustomer = isCustomerElement.value;
      }
      
      if (isSupplierElement && isSupplierElement.tagName === 'SELECT') {
        isSupplier = isSupplierElement.value;
      }
      
      const receivableVal = $('#receivable_gl_id').val();
      const payableVal = $('#payable_gl_id').val();
      
      if (isCustomer === 'Yes' && (receivableVal == 0 || receivableVal === null || receivableVal === '')) {
        if (defaultReceivableGL != 0) {
          $('#receivable_gl_id').val(defaultReceivableGL).trigger('change.select2');
        }
      }
      
      if (isSupplier === 'Yes' && (payableVal == 0 || payableVal === null || payableVal === '')) {
        if (defaultPayableGL != 0) {
          $('#payable_gl_id').val(defaultPayableGL).trigger('change.select2');
        }
      }
    }
    
    let bankCount = {{ count($customer->bankDetails) }};
    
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
    
    // Remove bank row
    $(document).on('click', '.remove-bank', function () {
      const row = $(this).closest('tr');
      const bankId = row.find('input[name*="[id]"]').val();
      
      if (bankId) {
        $('<input>').attr({
          type: 'hidden',
          name: 'delete_bank_ids[]',
          value: bankId
        }).appendTo('#customerForm');
        row.remove();
      } else {
        row.remove();
      }
    });
    
    // Customer specific fields toggle
    function toggleCustomerFields() {
      // Safely get is_customer value
      let isCustomer = 'No';
      const isCustomerElement = document.getElementById('is_customer');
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
    
    // Toggle GL fields - WITH NULL CHECKS
    const isCustomerSelect = document.getElementById('is_customer');
    const isSupplierSelect = document.getElementById('is_supplier');
    const receivableGL = document.getElementById('receivable_gl_id');
    const payableGL = document.getElementById('payable_gl_id');
    
    // Only proceed if elements exist
    if (isCustomerSelect && receivableGL && isCustomerSelect.tagName === 'SELECT') {
      receivableGL.disabled = (isCustomerSelect.value !== 'Yes');
      
      isCustomerSelect.addEventListener('change', function() {
        receivableGL.disabled = (this.value !== 'Yes');
      });
    } else if (receivableGL) {
      // If is_customer is not a select element, enable receivable GL (for supplier, it might be needed)
      receivableGL.disabled = false;
    }
    
    if (isSupplierSelect && payableGL && isSupplierSelect.tagName === 'SELECT') {
      payableGL.disabled = (isSupplierSelect.value !== 'Yes');
      
      isSupplierSelect.addEventListener('change', function() {
        payableGL.disabled = (this.value !== 'Yes');
      });
    } else if (payableGL) {
      payableGL.disabled = false;
    }
    
    // Contact management
    $('#addContactBtn').click(function() {
      const template = $('#contactRowTemplate').html();
      const newRow = $(template);
      
      // Update array index for new row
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
    
    // Remove contact row
    $(document).on('click', '.remove-contact', function() {
      const row = $(this).closest('tr');
      const contactId = row.find('input[name*="[id]"]').val();
      
      // Clean up intl-tel-input instance
      const phoneInput = row.find('.contact-phone-input')[0];
      if (phoneInput && phoneInput.itiInstance) {
        phoneInput.itiInstance.destroy();
      }
      
      if (contactId) {
        // Mark for deletion
        $('<input>').attr({
          type: 'hidden',
          name: 'delete_contact_ids[]',
          value: contactId
        }).appendTo('#customerForm');
        row.remove();
      } else {
        row.remove();
      }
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
    
    // Update existing contact date inputs
    $('input[name*="[birth_date]"], input[name*="[date_of_birth]"]').each(function() {
      $(this).attr('max', maxDate.toISOString().split('T')[0]);
      $(this).attr('min', minDate.toISOString().split('T')[0]);
    });
    
    // On page load - safely apply GL auto-fetch
    applySystemSetupGL();
    
    // On change - only attach if elements exist as SELECT
    const isCustomerForGL = document.getElementById('is_customer');
    const isSupplierForGL = document.getElementById('is_supplier');
    
    if (isCustomerForGL && isCustomerForGL.tagName === 'SELECT') {
      $('#is_customer').change(function () {
        applySystemSetupGL();
      });
    }
    
    if (isSupplierForGL && isSupplierForGL.tagName === 'SELECT') {
      $('#is_supplier').change(function () {
        applySystemSetupGL();
      });
    }
    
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
    
    // Before form submission
    $('#customerForm').on('submit', function(e) {
      if (mainPhoneInput) {
        const fullNumber = getFullContactNumber();
        $('#full_contact_number').val(fullNumber);
        
        if ($('#contact_number').val().trim() !== '' && !mainPhoneInput.isValidNumber()) {
          console.warn('Invalid phone number format');
        }
      }
      
      // Update all contact phone hidden fields
      $('.contact-phone-input').each(function() {
        if (this.itiInstance) {
          const fullNumber = this.itiInstance.getNumber();
          $(this).closest('td').find('.contact-full-phone').val(fullNumber);
        }
      });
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
  
  .contact-phone-input {
    padding-left: 100px !important;
  }
</style>
<script>
$(document).ready(function() {
    // When the display select changes, sync the hidden input
    $('#payable_gl_id_display').on('change', function() {
        $('#payable_gl_id').val($(this).val());
    });

    // When the hidden input changes programmatically (e.g. applySystemSetupGL),
    // sync the display select
    $('#payable_gl_id').on('change', function() {
        $('#payable_gl_id_display')
            .val($(this).val())
            .trigger('change.select2');
    });
});
</script>
@endsection