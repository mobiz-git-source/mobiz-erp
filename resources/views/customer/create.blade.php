@extends('layouts.layout')
@section('content')
@php
    $store = \App\Models\Store::find(Auth::user()->store_id);
    $routeApplicable = isset($storeSettings->route_applicable) ? $storeSettings->route_applicable : 'Yes';
    $terms = old('payment_terms', 'CASH');
@endphp
@include('partials.mz-style')
@include('customer.partials.ce-style')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ce">

      <div class="mz-hero">
        <div>
          <h1>New customer</h1>
          <p>Details, billing terms, location, contacts and bank accounts · credit customers need the credit documents</p>
        </div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="openUploadModalBtn" data-toggle="modal" data-target="#uploadCustomerModal"><i class="mdi mdi-file-upload-outline"></i> Upload</button>
          @include('partials.back-link', ['url' => route('customer.index')])
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if ($errors->any())
        <div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
      @endif

      <form class="form-sample" action="{{ route('customer.store') }}" method="post" enctype="multipart/form-data" id="customerForm">
        {{csrf_field()}}

        {{-- 1. Customer details --}}
        <div class="ce-card">
          <div class="ce-card-head"><span class="ce-num">1</span><h5>Customer details</h5></div>
          <div class="ce-card-body">
            <div class="ce-grid four">
              <div class="form-group">
                <label class="required" for="ce_name">Customer Name</label>
                <input type="text" class="form-control" id="ce_name" placeholder="Customer Name" name="name" required="true" value="{{ old('name') }}" />
              </div>
              <div class="form-group">
                <label for="ce_email">Email</label>
                <input type="email" class="form-control" id="ce_email" placeholder="E-mail" name="email" value="{{ old('email') }}" />
              </div>
              <div class="form-group">
                <label class="required" for="contact_number">Contact No</label>
                <input type="tel" class="form-control" placeholder="Contact No" name="contact_number" required="true" value="{{ old('contact_number') }}" id="contact_number" />
                <input type="hidden" name="contact_number" id="full_contact_number" value="{{ old('full_contact_number') }}" />
              </div>
              <div class="form-group">
                <label for="ce_trn">{{ $store->vat_label ?? 'TRN' }}</label>
                <input type="text" class="form-control" id="ce_trn" placeholder="{{ $store->vat_label ?? 'TRN' }}" name="trn" value="{{ old('trn') }}" />
              </div>

              <div class="form-group ce-span-2">
                <label for="ce_address">Address</label>
                <textarea class="form-control" id="ce_address" name="address" rows="1" placeholder="Address">{{ old('address') }}</textarea>
              </div>
              <div class="form-group">
                <label for="ce_building">Building</label>
                <input type="text" class="form-control" id="ce_building" placeholder="Building" name="Building" value="{{ old('Building') }}" />
              </div>
              <div class="form-group">
                <label for="ce_flat">Flat No</label>
                <input type="text" class="form-control" id="ce_flat" placeholder="Flat No" name="Flat_no" value="{{ old('Flat_no') }}" />
              </div>
            </div>
          </div>
        </div>

        {{-- 2. Billing & credit --}}
        <div class="ce-card">
          <div class="ce-card-head"><span class="ce-num">2</span><h5>Billing &amp; credit</h5>
            <span class="ce-sub">Credit days count in whole months after the invoice month, due on the 1st of the next month (90 days on 16-Nov: Dec, Jan, Feb → due 01-Mar)</span>
          </div>
          <div class="ce-card-body">
            <div class="ce-grid four">
              <div class="form-group">
                <label class="required" for="payment_terms">Bill Type</label>
                <select class="form-control" id="payment_terms" name="payment_terms">
                  <option value="CASH" {{ $terms == 'CASH' ? 'selected' : '' }}>CASH</option>
                  <option value="CREDIT" {{ $terms == 'CREDIT' ? 'selected' : '' }}>CREDIT</option>
                  <option value="BILLTOBILL" {{ $terms == 'BILLTOBILL' ? 'selected' : '' }}>BILL TO BILL</option>
                </select>
                <span class="ce-hint">Cash and bill-to-bill customers can't be invoiced while an outstanding is open.</span>
              </div>
              <div class="form-group">
                <label for="ce_image">Image</label>
                <input type="file" class="form-control" id="ce_image" name="image" accept="image/*" />
              </div>
            </div>

            <div class="credit ce-credit" id="credit" style="display: {{ $terms == 'CREDIT' ? 'block' : 'none' }};">
              <div class="ce-credit-title">Credit terms</div>
              <div class="ce-grid three">
                <div class="form-group">
                  <label class="credit-required" for="ce_credit_limit">Credit Limit</label>
                  <input type="number" class="form-control credit-field" id="ce_credit_limit" placeholder="Credit Limit"
                         name="credit_limit" value="{{ old('credit_limit', 0) }}" min="0" step="0.01" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_credit_days">Credit Days</label>
                  <input type="number" class="form-control credit-field" id="ce_credit_days" placeholder="Credit Days"
                         name="credit_days" value="{{ old('credit_days', 0) }}" min="0" />
                  <span class="ce-due" id="ceDue"></span>
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_cheque_amt">Security Cheque Amount</label>
                  <input type="number" class="form-control credit-field" id="ce_cheque_amt" placeholder="Security Cheque Amount"
                         name="security_cheque_amount" value="{{ old('security_cheque_amount') }}" min="0" step="0.01" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_tl_expiry">Trade License Expiry Date</label>
                  <input type="date" class="form-control credit-field" id="ce_tl_expiry" name="trade_license_expiry_date" value="{{ old('trade_license_expiry_date') }}" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_mgr_name">Manager Name</label>
                  <input type="text" class="form-control credit-field" id="ce_mgr_name" placeholder="Manager Name" name="manager_name" value="{{ old('manager_name') }}" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="manager_contact_number">Manager Contact No.</label>
                  <input type="tel" class="form-control credit-field" placeholder="Manager Contact No"
                         name="manager_contact_number" id="manager_contact_number" value="{{ old('manager_contact_number') }}" />
                  <input type="hidden" name="manager_full_contact_number" id="manager_full_contact_number" value="{{ old('manager_full_contact_number') }}" />
                </div>
              </div>

              <div class="ce-credit-title">Documents</div>
              <div class="ce-files">
                <div class="ce-file">
                  <label class="{{ $creditDocsRequired ? 'credit-required' : '' }}" for="ce_tl_copy">Trade License Copy @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_tl_copy" name="trade_license_copy" accept="image/*,.pdf" />
                </div>
                <div class="ce-file">
                  <label class="{{ $creditDocsRequired ? 'credit-required' : '' }}" for="ce_vat_cert">VAT Certificate @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_vat_cert" name="vat_certificate" accept="image/*,.pdf" />
                </div>
                <div class="ce-file">
                  <label class="{{ $creditDocsRequired ? 'credit-required' : '' }}" for="ce_cheque_form">Security Cheque / Credit Application Form @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_cheque_form" name="security_cheque_form" accept="image/*,.pdf" />
                </div>
              </div>
            </div>
          </div>
        </div>

        {{-- 3. Location & accounts --}}
        <div class="ce-card">
          <div class="ce-card-head"><span class="ce-num">3</span><h5>Location &amp; accounts</h5></div>
          <div class="ce-card-body">
            <div class="ce-grid">
              <div class="form-group">
                <label class="required" for="country_id">Country</label>
                <select class="form-control select2" id="country_id" name="country_id" required>
                  <option value="">-- Select Country --</option>
                  @foreach($country as $count)
                    <option value="{{ $count->id }}" {{ old('country_id') == $count->id ? 'selected' : '' }}>{{ $count->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label class="required" for="province_id">Province</label>
                <select class="form-control select2" id="province_id" name="province_id" required>
                  <option value="">-- Select Province --</option>
                </select>
              </div>
              <div class="form-group">
                <label class="required" for="receivable_gl_id">Receivable GL</label>
                <select class="form-control select2" name="receivable_gl_id" id="receivable_gl_id">
                  <option value="">-- Select Receivable GL --</option>
                  <option value="0">NULL</option>
                  @foreach($accountHeadReceivable as $receivable)
                    <option value="{{ $receivable->id }}" {{ old('receivable_gl_id') == $receivable->id ? 'selected' : '' }}>{{ $receivable->Code }}-{{ $receivable->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            @if($restrictCreditors == 'yes')
              <input type="hidden" name="is_supplier" value="No">
              <input type="hidden" name="payable_gl_id" value="0">
            @endif

            <div class="customer-specific-fields" style="display: none;">
              <div class="ce-grid">
                @if($routeApplicable == 'Yes')
                  <div class="form-group">
                    <label class="{{ $storeSettings && $storeSettings->route_applicable == 'Yes' ? 'required' : '' }}" for="route_id">Route</label>
                    <select class="form-control" id="route_id" name="route_id">
                      <option value="0">NULL</option>
                      @foreach($route as $rout)
                        <option value="{{ $rout->id }}" {{ old('route_id') == $rout->id ? 'selected' : '' }}>{{ $rout->code }}-{{ $rout->name }}</option>
                      @endforeach
                    </select>
                  </div>
                @else
                  <div class="form-group">
                    <label class="required" for="salesman_id">Sales Executive</label>
                    <select class="form-control" id="salesman_id" name="salesman_id">
                      <option value="">Select Sales Executive</option>
                      @foreach($salesmen as $salesman)
                        <option value="{{ $salesman->id }}" {{ old('salesman_id') == $salesman->id ? 'selected' : '' }}>{{ $salesman->name }}</option>
                      @endforeach
                    </select>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>

        {{-- 4. Contacts & bank details --}}
        <div class="ce-card">
          <ul class="nav ce-tabs" id="customerTabs" role="tablist">
            <li class="nav-item"><a class="nav-link active" id="contacts-tab" data-toggle="tab" href="#contacts" role="tab">Contacts</a></li>
            <li class="nav-item"><a class="nav-link" id="bank-details-tab" data-toggle="tab" href="#bank-details" role="tab">Bank Details</a></li>
          </ul>
          <div class="tab-content" id="customerTabsContent">
            <div class="tab-pane fade show active ce-tabpane" id="contacts" role="tabpanel">
              <div class="table-responsive">
                <table class="table table-bordered ce-table" id="contactsTable">
                  <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Date Of Birth</th><th>Role</th><th style="width:48px;"></th></tr></thead>
                  <tbody id="contactsTableBody"></tbody>
                </table>
              </div>
              <button type="button" class="btn btn-outline-primary btn-sm ce-add mb-3" id="addContactBtn"><i class="fas fa-plus"></i> Add contact</button>
              <template id="contactRowTemplate">
                <tr class="contact-row">
                  <td><input type="text" class="form-control" name="contacts[][name]" placeholder="Name" required></td>
                  <td><input type="email" class="form-control" name="contacts[][email]" placeholder="Email"></td>
                  <td class="contact-phone-cell">
                    <input type="tel" class="form-control contact-phone-input" name="contacts[][phone]" placeholder="Phone">
                    <input type="hidden" class="contact-full-phone" name="contacts[][full_phone]" value="">
                  </td>
                  <td><input type="date" class="form-control" name="contacts[][date_of_birth]"></td>
                  <td><input type="text" class="form-control" name="contacts[][role]" placeholder="Role"></td>
                  <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-contact" aria-label="Remove contact"><i class="fas fa-trash"></i></button></td>
                </tr>
              </template>
            </div>

            <div class="tab-pane fade ce-tabpane" id="bank-details" role="tabpanel">
              <div class="table-responsive">
                <table class="table table-bordered ce-table" id="bankTable">
                  <thead><tr><th>Code</th><th>Bank Name</th><th>Country</th><th>Branch</th><th>Swift</th><th>Account No</th><th>IBAN</th><th style="width:48px;"></th></tr></thead>
                  <tbody id="bankTableBody"></tbody>
                </table>
              </div>
              <button type="button" class="btn btn-outline-primary btn-sm ce-add mb-3" id="addBankBtn"><i class="fas fa-plus"></i> Add bank</button>
              <template id="bankRowTemplate">
                <tr class="bank-row">
                  <td><input type="text" class="form-control" name="banks[][bank_code]" placeholder="Code"></td>
                  <td><input type="text" class="form-control" name="banks[][bank_name]" placeholder="Bank Name"></td>
                  <td><input type="text" class="form-control" name="banks[][bank_country]" placeholder="Country"></td>
                  <td><input type="text" class="form-control" name="banks[][branch]" placeholder="Branch"></td>
                  <td><input type="text" class="form-control" name="banks[][swift_code]" placeholder="Swift Code"></td>
                  <td><input type="text" class="form-control" name="banks[][account_no]" placeholder="Account No"></td>
                  <td><input type="text" class="form-control" name="banks[][iban_no]" placeholder="IBAN No"></td>
                  <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-bank" aria-label="Remove bank"><i class="fas fa-trash"></i></button></td>
                </tr>
              </template>
            </div>
          </div>
        </div>

        <div class="ce-foot">
          <a href="{{ route('customer.index') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary submit">Save <i class="fas fa-save ml-1"></i></button>
        </div>
        <input type="hidden" name="force_create" id="force_create" value="0">
        <input type="hidden" name="idempotency_token" id="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      </form>
    </div>
  </div>
</div>

<!-- Upload Customers Modal (2026-11-22: modern layout; same ids for the script below) -->
<style>
  #uploadCustomerModal .modal-content { border:0; border-radius:16px; overflow:hidden; }
  #uploadCustomerModal .modal-header { background:linear-gradient(135deg,#4f46e5,#6d5ce7); color:#fff; border:0; padding:16px 20px; }
  #uploadCustomerModal .modal-header .modal-title { color:#fff; font-weight:800; font-size:1.05rem; }
  #uploadCustomerModal .modal-header .close { color:#fff; opacity:.85; text-shadow:none; }
  #uploadCustomerModal .modal-body { padding:18px 20px 8px; }
  .uc-steps { list-style:none; padding:0; margin:0 0 14px; display:grid; gap:10px; }
  .uc-steps li { display:flex; gap:12px; align-items:flex-start; }
  .uc-steps .no { flex:none; width:26px; height:26px; border-radius:50%; background:#eef0ff; color:#4f46e5; font-weight:800; font-size:.8rem; display:flex; align-items:center; justify-content:center; }
  .uc-steps b { display:block; font-size:.9rem; }
  .uc-steps span { font-size:.8rem; color:#6b7280; }
  .uc-tpl { display:inline-flex; align-items:center; gap:6px; margin-top:6px; padding:6px 12px; border-radius:9px; background:#eef0ff; color:#4f46e5 !important; font-weight:700; font-size:.8rem; text-decoration:none !important; }
  .uc-drop { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:4px; border:1.5px dashed #c7cbe0; border-radius:14px; background:#f8f9fc;
    padding:22px 14px; text-align:center; cursor:pointer; margin:0; text-transform:none !important; letter-spacing:0 !important; font-weight:500 !important; }
  .uc-drop:hover, .uc-drop.drag { border-color:#4f46e5; background:#f3f4ff; }
  .uc-drop i { font-size:2rem; color:#9aa1c4; }
  .uc-drop b { font-size:.92rem; color:#1f2937; }
  .uc-drop small { color:#6b7280; font-size:.76rem; }
  .uc-drop.has i { color:#16a34a; }
  #uploadErrorsBox { border-radius:12px; font-size:.84rem; margin-top:12px; }
  #uploadCustomerModal .modal-footer { border:0; padding:10px 20px 18px; }
</style>
<div class="modal fade" id="uploadCustomerModal" tabindex="-1" role="dialog" aria-labelledby="uploadCustomerModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="uploadCustomerModalLabel"><i class="mdi mdi-file-upload-outline"></i> Upload customers from Excel</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <ol class="uc-steps">
          <li><span class="no">1</span><div><b>Download the template</b><span>Columns: Name, Address, Contact, Country.</span><br>
            <a href="{{ route('customer.import.template') }}" class="uc-tpl" id="downloadTemplateBtn"><i class="mdi mdi-download"></i> Download template</a></div></li>
          <li><span class="no">2</span><div><b>Fill one customer per row</b><span>Keep the column headings as they are.</span></div></li>
          <li><span class="no">3</span><div><b>Choose the file and upload</b><span>.xlsx, .xls or .csv, up to 5 MB. Nothing is saved if any row has an error.</span></div></li>
        </ol>
        <label class="uc-drop" id="ucDrop" for="customerImportFile">
          <i class="mdi mdi-microsoft-excel"></i>
          <b id="ucDropText">Click to choose a file, or drop it here</b>
          <small id="ucDropSub">.xlsx, .xls or .csv</small>
        </label>
        <input type="file" id="customerImportFile" accept=".xlsx,.xls,.csv" style="display:none" />

        <div id="uploadErrorsBox" class="alert alert-danger" style="display:none; max-height: 220px; overflow-y:auto;">
          <strong>Please fix these rows, then upload again:</strong>
          <ul id="uploadErrorsList" class="mb-0 pl-3"></ul>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="submitUploadBtn">
          <i class="fas fa-upload"></i> Upload
        </button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
@include('customer.partials.credit-due')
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

// (2026-10-29) Rules on the credit fields apply only to CREDIT customers.
// The section is hidden for CASH / BILL TO BILL, and a hidden field the
// browser considers invalid (e.g. Credit Days 0 against min 1, or a manager
// phone of the wrong length) silently blocked Update with "An invalid form
// control with name='credit_days' is not focusable".
function setCreditFieldRules(isCredit) {
  $('#credit .credit-field').each(function () {
    const $f = $(this);
    if ($f.attr('data-min') === undefined && $f.attr('min') !== undefined) {
      $f.attr('data-min', $f.attr('min'));
    }
    if (isCredit) {
      if ($f.attr('data-min') !== undefined) $f.attr('min', $f.attr('data-min'));
    } else {
      $f.removeAttr('min');
      this.setCustomValidity('');
    }
  });
}
// a phone inside the hidden credit section is not checked
function inHiddenCredit(input) {
  return $(input).closest('#credit').length > 0 && $('#payment_terms').val() !== 'CREDIT';
}

  function phoneDigits(input) {
    return input.value.replace(/\D/g, '').replace(/^0+/, '');
  }
  // (2026-11-22) same rule as Edit customer: the country's digit count (Country master phone_digits); only when the
  // country has none, the phone library's own check
  function phoneLengthOk(input, iti) {
    const maxDigits = countryPhoneDigits[iti.getSelectedCountryData().iso2] || 0;
    if (!maxDigits) {
      return iti.isValidNumber() !== false;
    }
    return phoneDigits(input).length === maxDigits;
  }
  // phone length check per country (Country master phone_digits; 0 = no check)
  function validatePhoneLength(input, iti) {
    if (inHiddenCredit(input)) {
        input.setCustomValidity('');
        return;
    }
    const maxDigits = countryPhoneDigits[iti.getSelectedCountryData().iso2] || 0;
    if (!maxDigits) {
        input.setCustomValidity('');
        return;
    }
    const lead = (input.value.replace(/\D/g, '').match(/^0+/) || [''])[0];
    const digits = phoneDigits(input);
    if (digits.length > maxDigits) {
        input.value = lead + digits.substring(0, maxDigits);
    }
    if (phoneDigits(input).length !== maxDigits) {
        input.setCustomValidity('Phone number must contain exactly ' + maxDigits + ' digits.');
    } else {
        input.setCustomValidity('');
    }
  }

  let contactPhoneInstances = [];
  
  // Initialize main contact number field - CHECK IF ELEMENT EXISTS FIRST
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
 // ▼▼▼ ADD THE MANAGER PHONE BLOCK HERE ▼▼▼
  // Manager phone input (credit section)
  const managerPhoneField = document.querySelector("#manager_contact_number");
  let managerPhoneInput = null;

  if (managerPhoneField) {
    managerPhoneInput = window.intlTelInput(managerPhoneField, {
      utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
      separateDialCode: true,
      preferredCountries: ['ae', 'sa', 'us', 'gb'],
      initialCountry: defaultCountry,
    });

    managerPhoneField.addEventListener('input', function () {
      validatePhoneLength(this, managerPhoneInput);
    });

    managerPhoneField.addEventListener('countrychange', function () {
      validatePhoneLength(this, managerPhoneInput);
    });

    managerPhoneField.addEventListener('countrychange', function () {
      $('#manager_full_contact_number').val(managerPhoneInput.getNumber());
    });

    $(managerPhoneField).on('blur keyup change', function () {
      $('#manager_full_contact_number').val(managerPhoneInput.getNumber());
    });
  }
  // ▲▲▲ END OF MANAGER PHONE BLOCK ▲▲▲
  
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
function toggleCreditFields() {
  const isCredit = $('#payment_terms').val() === 'CREDIT';

  setCreditFieldRules(isCredit);
  if (isCredit) {
    $('#credit').show();
    if (managerPhoneInput) validatePhoneLength(managerPhoneField, managerPhoneInput);
    // Mark fields as required and add asterisk
    $('#credit .credit-field').prop('required', true);
    $('#credit .credit-required').addClass('required');
    // (2026-11-22) documents optional when the company setting says so (credit_documents_required = no)
    if (!@json($creditDocsRequired ?? true)) $('#credit input[type="file"].credit-field').prop('required', false);
  } else {
    $('#credit').hide();
    // Remove required so hidden fields don't block submission
    $('#credit .credit-field').prop('required', false);
    $('#credit .credit-required').removeClass('required');
  }
}

$('#payment_terms').on('change', toggleCreditFields);
toggleCreditFields(); // run on load (handles old('payment_terms'))
    // Customer specific fields toggle
   function toggleCustomerFields() {
    const routeApplicable = "{{ $routeApplicable }}";

    $('.customer-specific-fields').show();

    if (routeApplicable === 'Yes') {
        $('#route_id').prop('required', true);
    } else {
        $('#salesman_id').prop('required', true);
    }
}

toggleCustomerFields();
    
    // Get default GL values from PHP
    // const defaultReceivableGL = "{{ $defaultReceivableGL ?? 0 }}";
    const defaultPayableGL = "{{ $defaultPayableGL ?? 0 }}";
    
    // Toggle GL fields and auto-fill based on selection
    const isCustomerSelect = document.getElementById('is_customer');
    const isSupplierSelect = document.getElementById('is_supplier');

    if (isSupplierSelect) {
        isSupplierSelect.addEventListener('change', function() {
            handlePayableGL();
        });
    }
    
    const receivableGL = document.getElementById('receivable_gl_id');
    const payableGL = document.getElementById('payable_gl_id');
    
    // function handleReceivableGL() {
    //   if (isCustomerSelect && isCustomerSelect.value === 'Yes') {
    //     if (receivableGL) {
    //       receivableGL.disabled = false;
    //       if (defaultReceivableGL != 0) {
    //         $(receivableGL).val(defaultReceivableGL).trigger('change.select2');
    //       } else {
    //         $(receivableGL).val(0).trigger('change.select2');
    //       }
    //     }
    //   } else {
    //     if (receivableGL) {
    //       receivableGL.disabled = true;
    //       $(receivableGL).val(0).trigger('change.select2');
    //     }
    //   }
    // }
    
    function handlePayableGL() {
      if (isSupplierSelect && isSupplierSelect.value === 'Yes') {
        if (payableGL) {
          payableGL.disabled = false;
          if (defaultPayableGL != 0) {
            $(payableGL).val(defaultPayableGL).trigger('change.select2');
          } else {
            $(payableGL).val(0).trigger('change.select2');
          }
        }
      } else {
        if (payableGL) {
          payableGL.disabled = true;
          $(payableGL).val(0).trigger('change.select2');
        }
      }
    }
    
    if (isCustomerSelect) {
      handleReceivableGL();
      isCustomerSelect.addEventListener('change', function() {
        handleReceivableGL();
      });
    }
    
    if (isSupplierSelect) {
      handlePayableGL();
      isSupplierSelect.addEventListener('change', function() {
        handlePayableGL();
      });
    }
    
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
    
    // Country-Province AJAX - THIS IS THE CRITICAL PART FOR YOUR ISSUE
    // Make sure the country_id element exists before attaching event
    const countrySelect = document.getElementById('country_id');
    if (countrySelect) {
      $('#country_id').on('change', function() {
        var countryId = $(this).val();
        console.log('Country changed to:', countryId); // Debug log
        
        if(countryId) {
          $.ajax({
            url: "{{ url('/get-provinces') }}/" + countryId,
            type: "GET",
            dataType: "json",
            success: function(data) {
              console.log('Provinces received:', data); // Debug log
              $('#province_id').empty();
              $('#province_id').append('<option value="">-- Select Province --</option>');
              $.each(data, function(key, value) {
                $('#province_id').append('<option value="'+ value.id +'">'+ value.name +'</option>');
              });
            },
            error: function(xhr, status, error) {
              console.error('AJAX Error:', error);
              console.log('Status:', status);
              console.log('Response:', xhr.responseText);
            }
          });
        } else {
          $('#province_id').empty();
          $('#province_id').append('<option value="">-- Select Province --</option>');
        }
      });
    } else {
      console.warn('Country select element not found');
    }
    
    // Select2 for dropdowns
   $('.customer-select').not(':disabled').each(function () {
  if (!$(this).data('select2')) {
    $(this).select2({
      placeholder: "Select an option",
      allowClear: true,
      width: '100%'
    });
  }
});
    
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
    
    // Before form submission
    $('#customerForm').on('submit', function(e) {
      // Validate: must be Customer or Supplier (context-aware message)
      // const isCustomerVal = $('#is_customer').val();
      // const restrictCreditors = "{{ $restrictCreditors }}";

      // if (restrictCreditors === 'yes') {
      //   // Supplier field is hidden; only customer matters
      //   if (isCustomerVal === 'No') {
      //     e.preventDefault();
      //     Swal.fire({
      //       icon: 'error',
      //       title: 'Validation Error',
      //       text: '"Is Customer" must be set to Yes.',
      //     });
      //     return false;
      //   }
      // } else {
      //   const isSupplierVal = $('#is_supplier').length ? $('#is_supplier').val() : 'No';
      //   if (isCustomerVal === 'No' && isSupplierVal === 'No') {
      //     e.preventDefault();
      //     Swal.fire({
      //       icon: 'error',
      //       title: 'Validation Error',
      //       text: 'At least one of "Is Customer" or "Is Supplier" must be set to Yes.',
      //     });
      //     return false;
      //   }
      // }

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
      // ▼▼▼ ADD THE MANAGER SYNC + SAFETY BLOCK HERE ▼▼▼
  // Sync manager phone hidden field
  // (2026-11-22) as on Edit customer: only for CREDIT customers (the manager fields are hidden otherwise), and by the
  // country's digit count - the library's strict check refused valid UAE numbers
  if (managerPhoneInput && $('#manager_contact_number').val().trim() !== '') {
    $('#manager_full_contact_number').val(managerPhoneInput.getNumber());
    if ($('#payment_terms').val() === 'CREDIT' && !phoneLengthOk(document.querySelector('#manager_contact_number'), managerPhoneInput)) {
      e.preventDefault();
      const need = countryPhoneDigits[managerPhoneInput.getSelectedCountryData().iso2] || 0;
      const msg = 'Please enter a valid manager contact number' + (need ? ' (' + need + ' digits after the country code).' : '.');
      if (window.Swal) { Swal.fire({ icon: 'error', title: 'Invalid Manager Contact', text: msg }); } else { alert(msg); }
      $('#manager_contact_number').trigger('focus');
      return false;
    }
  }

  // Safety: if CREDIT is not selected, ensure required is removed
  if ($('#payment_terms').val() !== 'CREDIT') {
    $('#credit .credit-field').prop('required', false);
  }
  // ▲▲▲ END OF ADDED BLOCK ▲▲▲

      // Idempotency: disable submit button to prevent double submission
      const $submitBtn = $(this).find('button[type="submit"]');
      $submitBtn.prop('disabled', true).html('Submitting... <i class="fas fa-spinner fa-spin ml-2"></i>');
    });
  });
  
  // Duplicate check function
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

<script>
$(document).ready(function() {
    // When the hidden input changes, update the display select
    // $('#receivable_gl_id').on('change', function() {
    //     const value = $(this).val();
    //     $('#receivable_gl_id_display').val(value);
    // });
    
    // // When the display select changes (though disabled, it won't trigger)
    // // But if you want to sync manually when needed:
    // $('#receivable_gl_id_display').on('change', function() {
    //     const value = $(this).val();
    //     $('#receivable_gl_id').val(value);
    // });

     $('.select2').select2({
        placeholder: "Select",
        allowClear: true
    });
});
</script>

<script>
$(document).ready(function () {
  // (2026-11-22) chosen file shown in the drop box; a file can also be dropped on it
  function ucShowFile() {
    const f = document.getElementById('customerImportFile').files[0];
    $('#ucDrop').toggleClass('has', !!f);
    $('#ucDropText').text(f ? f.name : 'Click to choose a file, or drop it here');
    $('#ucDropSub').text(f ? (Math.round(f.size / 1024) + ' KB · click to choose another') : '.xlsx, .xls or .csv');
  }
  $('#customerImportFile').on('change', ucShowFile);
  $('#ucDrop').on('dragenter dragover', function (e) { e.preventDefault(); $(this).addClass('drag'); })
    .on('dragleave drop', function (e) { e.preventDefault(); $(this).removeClass('drag'); })
    .on('drop', function (e) {
      const f = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files[0];
      if (!f) return;
      try { const dt = new DataTransfer(); dt.items.add(f); document.getElementById('customerImportFile').files = dt.files; } catch (err) {}
      ucShowFile();
    });

  // Reset the modal each time it's opened
  $('#uploadCustomerModal').on('show.bs.modal', function () {
    $('#customerImportFile').val(''); ucShowFile();
    $('#uploadErrorsBox').hide();
    $('#uploadErrorsList').empty();
    $('#submitUploadBtn').prop('disabled', false).html('<i class="fas fa-upload"></i> Upload');
  });

  $('#submitUploadBtn').on('click', function () {
    const fileInput = document.getElementById('customerImportFile');
    const file = fileInput.files[0];

    $('#uploadErrorsBox').hide();
    $('#uploadErrorsList').empty();

    if (!file) {
      Swal.fire({
        icon: 'warning',
        title: 'No file selected',
        text: 'Please choose an Excel file to upload.'
      });
      return;
    }

    const allowedExt = ['xlsx', 'xls', 'csv'];
    const ext = file.name.split('.').pop().toLowerCase();
    if (!allowedExt.includes(ext)) {
      Swal.fire({
        icon: 'error',
        title: 'Invalid file type',
        text: 'Please upload a .xlsx, .xls, or .csv file.'
      });
      return;
    }

    const formData = new FormData();
    formData.append('file', file);
    formData.append('_token', "{{ csrf_token() }}");

    const $btn = $(this);
    $btn.prop('disabled', true).html('Uploading... <i class="fas fa-spinner fa-spin ml-2"></i>');

    $.ajax({
      url: "{{ route('customer.import') }}",
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        $btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Upload');

        if (response.success) {
          $('#uploadCustomerModal').modal('hide');
          Swal.fire({
            icon: 'success',
            title: 'Upload Successful',
            text: response.message
          }).then(function () {
            window.location.href = "{{ route('customer.index') }}";
          });
        } else {
          showUploadErrors(response.errors);
        }
      },
      error: function (xhr) {
        $btn.prop('disabled', false).html('<i class="fas fa-upload"></i> Upload');

        // (2026-11-22) the server's own message when it gives one (was always a generic text)
        let errors = [(xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message
          : 'The upload failed (' + (xhr.status || 'no connection') + '). Please try again.'];

        if (xhr.status === 422 && xhr.responseJSON) {
          if (xhr.responseJSON.errors) {
            // Could be our custom {errors:[...]} shape or Laravel's validation error bag
            errors = Array.isArray(xhr.responseJSON.errors)
              ? xhr.responseJSON.errors
              : Object.values(xhr.responseJSON.errors).flat();
          } else if (xhr.responseJSON.message) {
            errors = [xhr.responseJSON.message];
          }
        }

        showUploadErrors(errors);
      }
    });
  });

  function showUploadErrors(errors) {
    const $list = $('#uploadErrorsList');
    $list.empty();
    errors.forEach(function (err) {
      $list.append('<li>' + err + '</li>');
    });
    $('#uploadErrorsBox').show();

    Swal.fire({
      icon: 'error',
      title: 'Upload Failed',
      html: 'Please review the issues listed in the popup below the file field.'
    });
  }

});
</script>
@endsection