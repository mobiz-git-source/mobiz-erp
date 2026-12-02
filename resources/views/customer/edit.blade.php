@extends('layouts.layout')
@section('content')
@php
    $store = \App\Models\Store::find(Auth::user()->store_id);
    $routeApplicable = isset($storeSettings->route_applicable) ? $storeSettings->route_applicable : 'Yes';
    $receivableValue = old('receivable_gl_id', $customer->receivable_gl_id);
    if ($receivableValue === null || $receivableValue === '') {
        $receivableValue = $defaultReceivableGL;
    }
    $termsLabel = ['CASH' => 'Cash', 'CREDIT' => 'Credit', 'BILLTOBILL' => 'Bill to bill'][$customer->payment_terms] ?? ($customer->payment_terms ?: '-');
    $pending = $pendingCreditChange ?? null;
    $pendingBy = $pending && $pending->requested_by ? optional(\App\Models\User::find($pending->requested_by))->name : null;
    $num = fn ($v) => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
@endphp
@include('partials.mz-style')
@include('customer.partials.ce-style')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ce">

      <div class="mz-hero">
        <div>
          <h1>{{ $customer->name }} <span class="ce-chip">{{ $termsLabel }}</span></h1>
          <p>Edit customer{{ $customer->code ? ' · ' . $customer->code : '' }}
            @if ($customer->payment_terms === 'CREDIT') · credit limit {{ $num($customer->credit_limit) }} · {{ $customer->credit_days ? $customer->credit_days . ' days' : 'no credit days' }}@endif</p>
        </div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('customer.index')])</div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if ($errors->any())
        <div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
      @endif

      <form class="form-sample" action="{{ route('customer.update',$customer->id) }}" method="post" enctype="multipart/form-data" id="customerForm">
        {{csrf_field()}}
        @method('PUT')
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

        {{-- 1. Customer details --}}
        <div class="ce-card">
          <div class="ce-card-head"><span class="ce-num">1</span><h5>Customer details</h5></div>
          <div class="ce-card-body">
            <div class="ce-grid four">
              <div class="form-group">
                <label class="required" for="ce_name">Customer Name</label>
                <input type="text" class="form-control" id="ce_name" placeholder="Customer Name" name="name" value="{{$customer->name}}" required="true" />
              </div>
              <div class="form-group">
                <label for="ce_email">Email</label>
                <input type="text" class="form-control" id="ce_email" placeholder="E-mail" name="email" value="{{$customer->email}}" />
              </div>
              <div class="form-group">
                <label class="required" for="contact_number">Contact No</label>
                <input type="tel" class="form-control" placeholder="Contact No" name="contact_number" value="{{$customer->contact_number}}" required="true" id="contact_number" />
                <input type="hidden" name="contact_number" id="full_contact_number" value="{{$customer->full_contact_number}}" />
              </div>
              <div class="form-group">
                <label for="ce_trn">{{ $store->vat_label ?? 'TRN' }}</label>
                <input type="text" class="form-control" id="ce_trn" placeholder="{{ $store->vat_label ?? 'TRN' }}" name="trn" value="{{$customer->trn}}" />
              </div>

              <div class="form-group ce-span-2">
                <label for="ce_address">Address</label>
                <textarea class="form-control" id="ce_address" name="address" rows="1" placeholder="Address">{{$customer->address}}</textarea>
              </div>
              <div class="form-group">
                <label for="ce_building">Building</label>
                <input type="text" class="form-control" id="ce_building" placeholder="Building" name="Building" value="{{$customer->Building}}" />
              </div>
              <div class="form-group">
                <label for="ce_flat">Flat No</label>
                <input type="text" class="form-control" id="ce_flat" placeholder="Flat No" name="Flat_no" value="{{$customer->Flat_no}}" />
              </div>
            </div>
          </div>
        </div>

        {{-- 2. Billing & credit --}}
        <div class="ce-card">
          <div class="ce-card-head"><span class="ce-num">2</span><h5>Billing &amp; credit</h5>
            <span class="ce-sub">Bill type, credit limit and credit days changes need management approval · credit days count in whole months after the invoice month, due on the 1st of the next month (90 days on 16-Nov: Dec, Jan, Feb → due 01-Mar)</span>
          </div>
          <div class="ce-card-body">
            @if ($pending)
                <div class="ce-pending" role="status">
                  <i class="mdi mdi-timer-sand" aria-hidden="true" style="font-size:18px;line-height:1;"></i>
                  <div>
                    <strong>Change awaiting management approval</strong><br>
                    @php $tl = fn ($v) => ['CASH' => 'Cash', 'CREDIT' => 'Credit', 'BILLTOBILL' => 'Bill to bill'][strtoupper((string) $v)] ?? ($v ?: '-'); @endphp
                    @if (($pending->new_payment_terms ?? null) !== null && strtoupper((string) $pending->old_payment_terms) !== strtoupper((string) $pending->new_payment_terms))
                      Bill type <span class="ce-old">{{ $pending->old_payment_terms ? $tl($pending->old_payment_terms) : 'not set' }}</span> &rarr; <strong>{{ $tl($pending->new_payment_terms) }}</strong>,
                    @endif
                    Credit limit <span class="ce-old">{{ $num($pending->old_credit_limit) }}</span> &rarr; <strong>{{ $num($pending->new_credit_limit) }}</strong>,
                    credit days <span class="ce-old">{{ $pending->old_credit_days ?? '-' }}</span> &rarr; <strong>{{ $pending->new_credit_days ?? '-' }}</strong>
                    @if ($pendingBy) · requested by {{ $pendingBy }} @endif
                    @if ($pending->requested_at) on {{ sys_date($pending->requested_at) }} @endif.
                    The values below stay in force until it is approved; a new change replaces this request.
                  </div>
                </div>
              @endif
            <div class="ce-grid four">
              <div class="form-group">
                <label class="required" for="payment_terms">Bill Type</label>
                <select class="form-control" id="payment_terms" name="payment_terms">
                  <option value="CASH" {{ $customer->payment_terms == 'CASH' ? 'selected' : '' }}>CASH</option>
                  <option value="CREDIT" {{ $customer->payment_terms == 'CREDIT' ? 'selected' : '' }}>CREDIT</option>
                  <option value="BILLTOBILL" {{ $customer->payment_terms == 'BILLTOBILL' ? 'selected' : '' }}>BILL TO BILL</option>
                </select>
                <span class="ce-hint">Cash and bill-to-bill customers can't be invoiced while an outstanding is open.</span>
              </div>
            </div>

            <div class="credit ce-credit" id="credit" style="display: {{ $customer->payment_terms == 'CREDIT' ? 'block' : 'none' }};">


              <div class="ce-credit-title">Credit terms</div>
              <div class="ce-grid three">
                <div class="form-group">
                  <label class="credit-required" for="ce_credit_limit">Credit Limit</label>
                  <input type="number" class="form-control credit-field" id="ce_credit_limit" placeholder="Credit Limit"
                         name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit) }}" min="0.01" step="0.01" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_credit_days">Credit Days</label>
                  <input type="number" class="form-control credit-field" id="ce_credit_days" placeholder="Credit Days"
                         name="credit_days" value="{{ old('credit_days', $customer->credit_days) }}" min="1" step="1" />
                  <span class="ce-due" id="ceDue"></span>
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_cheque_amt">Security Cheque Amount</label>
                  <input type="number" class="form-control credit-field" id="ce_cheque_amt" placeholder="Security Cheque Amount"
                         name="security_cheque_amount" value="{{ old('security_cheque_amount', $customer->security_cheque_amount) }}" min="0" step="0.01" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_tl_expiry">Trade License Expiry Date</label>
                  <input type="date" class="form-control credit-field" id="ce_tl_expiry" name="trade_license_expiry_date"
                         value="{{ old('trade_license_expiry_date', $customer->trade_license_expiry_date ? \Carbon\Carbon::parse($customer->trade_license_expiry_date)->format('Y-m-d') : '') }}" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="ce_mgr_name">Manager Name</label>
                  <input type="text" class="form-control credit-field" id="ce_mgr_name" placeholder="Manager Name"
                         name="manager_name" value="{{ old('manager_name', $customer->manager_name) }}" />
                </div>
                <div class="form-group">
                  <label class="credit-required" for="manager_contact_number">Manager Contact No.</label>
                  <input type="tel" class="form-control credit-field" placeholder="Manager Contact No"
                         name="manager_contact_number" id="manager_contact_number"
                         value="{{ old('manager_contact_number', $customer->manager_contact_number) }}" />
                  <input type="hidden" name="manager_full_contact_number" id="manager_full_contact_number"
                         value="{{ old('manager_full_contact_number', $customer->manager_full_contact_number) }}" />
                </div>
              </div>

              <div class="ce-credit-title">Documents</div>
              <div class="ce-files">
                <div class="ce-file">
                  <label class="{{ empty($customer->trade_license_copy) && $creditDocsRequired ? 'credit-required' : '' }}" for="ce_tl_copy">Trade License Copy @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_tl_copy" name="trade_license_copy" accept="image/*,.pdf"
                         data-has-existing="{{ $customer->trade_license_copy ? 'true' : 'false' }}" />
                  @if($customer->trade_license_copy)
                    <a class="d-inline-block mt-2" href="{{ url('uploads/customer/credit/'.$customer->trade_license_copy) }}" target="_blank" rel="noopener"><i class="mdi mdi-file-document-outline"></i> View current file</a>
                  @endif
                </div>
                <div class="ce-file">
                  <label class="{{ empty($customer->vat_certificate) && $creditDocsRequired ? 'credit-required' : '' }}" for="ce_vat_cert">VAT Certificate @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_vat_cert" name="vat_certificate" accept="image/*,.pdf"
                         data-has-existing="{{ $customer->vat_certificate ? 'true' : 'false' }}" />
                  @if($customer->vat_certificate)
                    <a class="d-inline-block mt-2" href="{{ url('uploads/customer/credit/'.$customer->vat_certificate) }}" target="_blank" rel="noopener"><i class="mdi mdi-file-document-outline"></i> View current file</a>
                  @endif
                </div>
                <div class="ce-file">
                  <label class="{{ empty($customer->security_cheque_form) && $creditDocsRequired ? 'credit-required' : '' }}" for="ce_cheque_form">Security Cheque / Credit Application Form @unless($creditDocsRequired) <small class="text-muted">(optional)</small>@endunless</label>
                  <input type="file" class="form-control credit-field" id="ce_cheque_form" name="security_cheque_form" accept="image/*,.pdf"
                         data-has-existing="{{ $customer->security_cheque_form ? 'true' : 'false' }}" />
                  @if($customer->security_cheque_form)
                    <a class="d-inline-block mt-2" href="{{ url('uploads/customer/credit/'.$customer->security_cheque_form) }}" target="_blank" rel="noopener"><i class="mdi mdi-file-document-outline"></i> View current file</a>
                  @endif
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
                <select class="form-control customer-select" id="country_id" name="country_id">
                  <option value="">-- Select Country --</option>
                  @foreach($country as $count)
                    <option value="{{ $count->id }}" {{ $count->id == $customer->country_id ? 'selected' : '' }}>{{ $count->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label class="required" for="province_id">Province</label>
                <select class="form-control customer-select" id="province_id" name="province_id">
                  <option value="">-- Select Province --</option>
                  @foreach($province as $provinc)
                    <option value="{{ $provinc->id }}" {{ $provinc->id == $customer->province_id ? 'selected' : '' }}>{{ $provinc->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label class="required" for="receivable_gl_id_display">Receivable GL</label>
                <select class="form-control customer-select" id="receivable_gl_id_display">
                  <option value="0">NULL</option>
                  @foreach($accountHeadReceivable as $receivable)
                    <option value="{{ $receivable->id }}" {{ $receivableValue == $receivable->id ? 'selected' : '' }}>{{ $receivable->Code }} - {{ $receivable->name }}</option>
                  @endforeach
                </select>
                <input type="hidden" name="receivable_gl_id" id="receivable_gl_id" value="{{ $receivableValue }}">
              </div>
            </div>

            <div class="customer-specific-fields" style="display: {{ $customer->is_customer == 'Yes' ? 'block' : 'none' }};">
              <div class="ce-grid">
                <div>
                  @if($routeApplicable == 'Yes')
                    <div class="form-group">
                      <label class="{{ $storeSettings && $storeSettings->route_applicable == 'Yes' ? 'required' : '' }}" for="route_id">Route</label>
                      <select class="form-control" id="route_id" name="route_id">
                        <option value="0">NULL</option>
                        @foreach($route as $rout)
                          <option value="{{$rout->id}}" {{ $rout->id == $customer->route_id ? 'selected' : '' }}>{{$rout->code}}-{{$rout->name}}</option>
                        @endforeach
                      </select>
                    </div>
                  @else
                    <div class="form-group">
                      <label class="required" for="salesman_id">Sales Executive</label>
                      <select class="form-control" id="salesman_id" name="salesman_id">
                        <option value="">Select Sales Executive</option>
                        @foreach($salesmen as $salesman)
                          <option value="{{ $salesman->id }}" {{ $salesman->id == $customer->salesman_id ? 'selected' : '' }}>{{ $salesman->name }}</option>
                        @endforeach
                      </select>
                    </div>
                  @endif
                </div>
                <div class="form-group ce-span-2">
                  <label for="ce_image">Image</label>
                  <div class="ce-img">
                    {{-- (2026-11-22) only a picture that really exists (a missing file showed a broken image) --}}
                    @if($customer->cust_image && !in_array($customer->cust_image, ['default.jpg', 'defalut.jpg'], true) && file_exists(public_path('uploads/customer/' . $customer->cust_image)))
                      <img src="{{url('/uploads/customer/'.$customer->cust_image) }}" alt="Customer image">
                    @endif
                    <input type="file" class="form-control" id="ce_image" name="image" accept="image/*" />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        {{-- 4. Contacts & bank details --}}
        <div class="ce-card">
          <ul class="nav ce-tabs" id="customerTabs" role="tablist">
            <li class="nav-item">
              <a class="nav-link active" id="contacts-tab" data-toggle="tab" href="#contacts" role="tab" aria-controls="contacts" aria-selected="true">
                Contacts <span class="ce-chip" style="margin-left:4px;">{{ count($customer->contacts) }}</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" id="bank-details-tab" data-toggle="tab" href="#bank-details" role="tab" aria-controls="bank-details" aria-selected="false">
                Bank Details <span class="ce-chip" style="margin-left:4px;">{{ count($customer->bankDetails) }}</span>
              </a>
            </li>
          </ul>

          <div class="tab-content" id="customerTabsContent">
            {{-- Contacts --}}
            <div class="tab-pane fade show active ce-tabpane" id="contacts" role="tabpanel" aria-labelledby="contacts-tab">
              <div class="table-responsive">
                <table class="table table-bordered ce-table" id="contactsTable">
                  <thead>
                    <tr><th>Name</th><th>Email</th><th>Phone</th><th>Date Of Birth</th><th>Role</th><th style="width:48px;"></th></tr>
                  </thead>
                  <tbody id="contactsTableBody">
                    @foreach($customer->contacts as $index => $contact)
                    <tr class="contact-row">
                      <td>
                        <input type="text" class="form-control" name="contacts[{{$index}}][name]" placeholder="Name" value="{{ $contact->name }}" required>
                        <input type="hidden" name="contacts[{{$index}}][id]" value="{{ $contact->id }}">
                      </td>
                      <td><input type="email" class="form-control" name="contacts[{{$index}}][email]" placeholder="Email" value="{{ $contact->email }}"></td>
                      <td class="contact-phone-cell">
                        <input type="tel" class="form-control contact-phone-input" name="contacts[{{$index}}][phone]" placeholder="Phone" value="{{ $contact->phone }}" data-full-phone="{{ $contact->full_phone }}">
                        <input type="hidden" class="contact-full-phone" name="contacts[{{$index}}][full_phone]" value="{{ $contact->full_phone }}">
                      </td>
                      <td><input type="date" class="form-control" name="contacts[{{$index}}][birth_date]" value="{{ $contact->date_of_birth ? \Carbon\Carbon::parse($contact->date_of_birth)->format('Y-m-d') : '' }}"></td>
                      <td><input type="text" class="form-control" name="contacts[{{$index}}][role]" placeholder="Role" value="{{ $contact->role }}"></td>
                      <td class="text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-contact" aria-label="Remove contact"><i class="fas fa-trash"></i></button>
                      </td>
                    </tr>
                    @endforeach
                  </tbody>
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
                  <td><input type="date" class="form-control" name="contacts[][birth_date]"></td>
                  <td><input type="text" class="form-control" name="contacts[][role]" placeholder="Role"></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-contact" aria-label="Remove contact"><i class="fas fa-trash"></i></button>
                  </td>
                </tr>
              </template>
            </div>

            {{-- Bank details --}}
            <div class="tab-pane fade ce-tabpane" id="bank-details" role="tabpanel" aria-labelledby="bank-details-tab">
              <div class="table-responsive">
                <table class="table table-bordered ce-table" id="bankTable">
                  <thead>
                    <tr><th>Code</th><th>Bank Name</th><th>Country</th><th>Branch</th><th>Swift</th><th>Account No</th><th>IBAN</th><th style="width:48px;"></th></tr>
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
                      <td class="text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-bank" aria-label="Remove bank"><i class="fas fa-trash"></i></button>
                      </td>
                    </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <button type="button" class="btn btn-outline-primary btn-sm ce-add mb-3" id="addBankBtn"><i class="fas fa-plus"></i> Add bank</button>

              <template id="bankRowTemplate">
                <tr class="bank-row">
                  <td><input type="text" class="form-control" name="banks[][bank_code]"></td>
                  <td><input type="text" class="form-control" name="banks[][bank_name]"></td>
                  <td><input type="text" class="form-control" name="banks[][bank_country]"></td>
                  <td><input type="text" class="form-control" name="banks[][branch]"></td>
                  <td><input type="text" class="form-control" name="banks[][swift_code]"></td>
                  <td><input type="text" class="form-control" name="banks[][account_no]"></td>
                  <td><input type="text" class="form-control" name="banks[][iban_no]"></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm ce-icon-btn remove-bank" aria-label="Remove bank"><i class="fas fa-trash"></i></button>
                  </td>
                </tr>
              </template>
            </div>
          </div>
        </div>

        <div class="ce-foot">
          <a href="{{ route('customer.index') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary submit">Update <i class="fas fa-save ml-1"></i></button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
@include('customer.partials.credit-due')
<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<script>
const countryPhoneDigits = @json(
    $countries->mapWithKeys(function ($country) {
        return [strtolower($country->iso_code) => (int) ($country->phone_digits )];
    })
);
</script>
<script type="text/javascript">
      const defaultCountry = "{{ strtolower($defaultCountry->iso_code ?? 'ae') }}";

  // digits of a phone input without a leading 0 (national trunk prefix)
  function phoneDigits(input) {
    return input.value.replace(/\D/g, '').replace(/^0+/, '');
  }

  // phone length check per country (Country master phone_digits; 0 = no check)
  function phoneLengthOk(input, iti) {
    const maxDigits = countryPhoneDigits[iti.getSelectedCountryData().iso2] || 0;
    if (!maxDigits) {
      return iti.isValidNumber() !== false;   // fall back to the library's check
    }
    return phoneDigits(input).length === maxDigits;
  }

  function validatePhoneLength(input, iti) {
    const maxDigits = countryPhoneDigits[iti.getSelectedCountryData().iso2] || 0;
    if (!maxDigits) {
        input.setCustomValidity('');
        return;
    }
    // trim extra digits (a leading 0 is kept and not counted)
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
  // Store phone input instances for contacts
  let contactPhoneInstances = [];
  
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

  // Prefill existing full number
  const existingManagerFull = $('#manager_full_contact_number').val();
  if (existingManagerFull) {
    managerPhoneInput.setNumber(existingManagerFull);
  }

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
      element.addEventListener('input', function () {
    validatePhoneLength(this, phoneInput);
});

element.addEventListener('countrychange', function () {
    validatePhoneLength(this, phoneInput);
});
      // Set existing number if available
      if (existingFullNumber) {
        phoneInput.setNumber(existingFullNumber);
        $(element).closest('td').find('.contact-full-phone').val(existingFullNumber);
      }
      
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
  function toggleCreditFields() {
  const isCredit = $('#payment_terms').val() === 'CREDIT';

  if (isCredit) {
    $('#credit').show();
    $('#credit .credit-field[data-min]').each(function () { $(this).attr('min', $(this).attr('data-min')); });

    // Non-file fields → always required
    $('#credit .credit-field').not('input[type="file"]').prop('required', true);

    // Add asterisk only to labels without an existing file
    $('#credit label.credit-required').addClass('required');

    // File fields → required only if no existing file
    $('#credit input[type="file"].credit-field').each(function () {
      const hasExisting = $(this).data('has-existing') === true || $(this).data('has-existing') === 'true';
      // (2026-11-22) and only when the company requires the documents (credit_documents_required)
      $(this).prop('required', !hasExisting && @json($creditDocsRequired ?? true));
    });
  } else {
    $('#credit').hide();
    $('#credit .credit-field').prop('required', false);
    // (2026-11-18) a hidden field is still checked against min: an old credit days of 0 on a cash customer
    // blocked the save with "An invalid form control with name='credit_days' is not focusable". Off while hidden.
    $('#credit .credit-field[min]').each(function () { $(this).attr('data-min', $(this).attr('min')).removeAttr('min'); });
    $('#credit label.credit-required').removeClass('required');
  }
}

$('#payment_terms').on('change', toggleCreditFields);

    // (2026-11-16) credit days hint: customer/partials/credit-due
toggleCreditFields(); // run on page load
    
    const defaultReceivableGL = "{{ $defaultReceivableGL ?? 0 }}";
    const defaultPayableGL = "{{ $defaultPayableGL ?? 0 }}";
    
    function applySystemSetupGL() {
      const isCustomer = $('#is_customer').val();
      
      // CHECK IF is_supplier EXISTS AS A SELECT ELEMENT
      let isSupplier = 'No';
      const isSupplierElement = document.getElementById('is_supplier');
      if (isSupplierElement && isSupplierElement.tagName === 'SELECT') {
        isSupplier = isSupplierElement.value;
      }
      
      const receivableVal = $('#receivable_gl_id').val();
      const payableVal = $('#payable_gl_id').val();
      
      if (isCustomer === 'Yes' && (receivableVal == 0 || receivableVal === null)) {
        if (defaultReceivableGL != 0) {
          $('#receivable_gl_id').val(defaultReceivableGL).trigger('change.select2');
        }
      }
      
      if (isSupplier === 'Yes' && (payableVal == 0 || payableVal === null)) {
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
    const routeApplicable = "{{ $routeApplicable }}";

    $('.customer-specific-fields').show();

    if (routeApplicable === 'Yes') {
        $('#route_id').prop('required', true);
    } else {
        $('#salesman_id').prop('required', true);
    }
}

toggleCustomerFields();
    
    // Toggle GL fields - WITH NULL CHECKS
    const isCustomerElement = document.getElementById('is_customer');
    const isSupplierElement = document.getElementById('is_supplier');
    const receivableGL = document.getElementById('receivable_gl_id');
    const payableGL = document.getElementById('payable_gl_id');
    
    // Only proceed if elements exist
    if (isCustomerElement && receivableGL) {
      receivableGL.disabled = (isCustomerElement.value !== 'Yes');
      
      isCustomerElement.addEventListener('change', function() {
        receivableGL.disabled = (this.value !== 'Yes');
      });
    }
    
    // Check if is_supplier exists as a SELECT element (not hidden input)
    if (isSupplierElement && isSupplierElement.tagName === 'SELECT' && payableGL) {
      payableGL.disabled = (isSupplierElement.value !== 'Yes');
      
      isSupplierElement.addEventListener('change', function() {
        payableGL.disabled = (this.value !== 'Yes');
      });
    } else if (payableGL) {
      // If is_supplier is hidden (restrict_creditors = yes), disable payable GL
      payableGL.disabled = true;
      $(payableGL).val(0).trigger('change.select2');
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
          }
        });
      } else {
        $('#province_id').empty();
        $('#province_id').append('<option value="">-- Select Province --</option>');
      }
    });
    
    // Select2 for dropdowns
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
    
    // On page load
    applySystemSetupGL();
    
    // On change - with null checks
    $('#is_customer').change(function () {
      applySystemSetupGL();
    });
    
    // Only attach change event if is_supplier is a select element
    if ($('#is_supplier').is('select')) {
      $('#is_supplier').change(function () {
        applySystemSetupGL();
      });
    }
    
    // Update main hidden contact field when main phone changes
    if (mainPhoneInput) {
      $('#contact_number').on('blur keyup change', function() {
        const fullNumber = getFullContactNumber();
        $('#full_contact_number').val(fullNumber);
      });
      
      if (phoneInputField) {
        phoneInputField.addEventListener("countrychange", function() {
          const fullNumber = getFullContactNumber();
          $('#full_contact_number').val(fullNumber);
        });
      }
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
      // Sync manager phone hidden field
// (only checked for CREDIT customers - the manager fields are hidden otherwise)
if (managerPhoneInput && $('#payment_terms').val() === 'CREDIT' && $('#manager_contact_number').val().trim() !== '') {
  $('#manager_full_contact_number').val(managerPhoneInput.getNumber());
  // same rule as the other phone fields: the country's digit count
  if (!phoneLengthOk(document.querySelector('#manager_contact_number'), managerPhoneInput)) {
    e.preventDefault();
    const need = countryPhoneDigits[managerPhoneInput.getSelectedCountryData().iso2] || 0;
    const msg = 'Please enter a valid manager contact number' + (need ? ' (' + need + ' digits after the country code).' : '.');
    if (window.Swal) {
      Swal.fire({ icon: 'error', title: 'Invalid Manager Contact', text: msg });
    } else {
      alert(msg);
    }
    $('#manager_contact_number').trigger('focus');
    return false;
  }
}

// Safety: if CREDIT is not selected, clear required flags
if ($('#payment_terms').val() !== 'CREDIT') {
  $('#credit .credit-field').prop('required', false);
}
    });
  });
</script>



<script>
$(document).ready(function() {
    // When the hidden input changes, update the display select
    $('#receivable_gl_id').on('change', function() {
        const value = $(this).val();
        $('#receivable_gl_id_display').val(value);
    });
    
    // When the display select changes (though disabled, it won't trigger)
    // But if you want to sync manually when needed:
    $('#receivable_gl_id_display').on('change', function() {
        const value = $(this).val();
        $('#receivable_gl_id').val(value);
    });
});
</script>
@endsection