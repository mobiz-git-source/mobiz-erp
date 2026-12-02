@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* Remove table gaps and optimize spacing */
#activity-tbody {
    font-size: 14px;
}

#activity-tbody .activity-row td {
    padding: 4px 6px !important;
    vertical-align: middle !important;
    border: 1px solid #dee2e6 !important;
}

/* Reduce input field spacing */
#activity-tbody .form-control {
    min-height: 32px !important;
    padding: 0.25rem 0.5rem !important;
    font-size: 13px !important;
    border-radius: 4px !important;
    border: 1px solid #ced4da !important;
}

/* Make input groups more compact */
#activity-tbody .input-group {
    flex-wrap: nowrap !important;
}

#activity-tbody .input-group .input-group-text {
    padding: 0.25rem 0.5rem !important;
    font-size: 13px !important;
    min-height: 32px !important;
    border-radius: 4px 0 0 4px !important;
}

/* Activity name styling */
#activity-tbody .activity-name {
    font-weight: 500;
    font-size: 13px;
    line-height: 1.3;
    margin: 0;
    word-break: break-word;
}

/* Serial number styling */
#activity-tbody .serial-number {
    display: inline-block;
    font-weight: 600;
    font-size: 13px;
    color: #495057;
}

/* Remove unnecessary white space */
#activity-tbody tr {
    height: 40px !important;
    margin: 0 !important;
    padding: 0 !important;
}

/* Ensure table cells use all available space */
table {
    border-collapse: separate !important;
    border-spacing: 0 !important;
    table-layout: auto !important;
    width: 100% !important;
}

/* Make table responsive */
@media (max-width: 1200px) {
    #activity-tbody .activity-row td {
        padding: 3px 4px !important;
    }
    
    #activity-tbody .form-control {
        font-size: 12px !important;
        padding: 0.2rem 0.4rem !important;
    }
    
    #activity-tbody .activity-name {
        font-size: 12px !important;
    }
}

/* Add hover effect for better UX */
#activity-tbody .activity-row:hover {
    background-color: #f8f9fa !important;
}

/* Description field styling */
#activity-tbody .description {
    min-width: 200px;
    max-width: 300px;
}

/* Remove empty space between cells */
td, th {
    border: 1px solid #dee2e6 !important;
    background-clip: padding-box !important;
}

/* Compact table header if needed */
.table thead th {
    padding: 8px 6px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    background-color: #f1f3f4 !important;
}

.totals-row-grid {
  display: flex;
  flex-wrap: wrap;
  background: #f8f9fa;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  overflow: hidden;
}

.totals-cell {
  flex: 1;
  min-width: 140px;
  padding: 12px 16px;
  border-right: 1px solid #e9ecef;
  background: white;
}

.totals-cell:last-child {
  border-right: none;
}

.totals-label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  margin-bottom: 6px;
  font-weight: 600;
}

.totals-input {
  height: calc(1.5em + 0.5rem + 2px);
  padding: 0.25rem 0.5rem;
  font-size: 0.9rem;
}

.totals-cell-highlight {
  background: #eef0fd;
}

.totals-label-highlight {
  color: #4b3fd1;
}

.totals-input-highlight {
  background: #eef0fd !important;
  border-color: #c8cbf5;
  font-weight: 600;
  color: #2c2a4a;
}

@media (max-width: 1000px) {
  .totals-row-grid {
    flex-direction: column;
  }
  .totals-cell {
    border-right: none;
    border-bottom: 1px solid #e9ecef;
  }
  .totals-cell:last-child {
    border-bottom: none;
  }
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Confirmation - Job #{{ $job->job_number }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    {{-- Error Display Section --}}
                    <div class="error-container">
                        @if($errors->any())
                            <div class="alert alert-danger error-section" id="form-errors">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        
                        @if(session('success'))
                            <div class="alert alert-success" id="success-message">
                                <i class="mdi mdi-check-circle-outline"></i> {{ session('success') }}
                            </div>
                        @endif
                        
                        @if(session('error'))
                            <div class="alert alert-danger" id="error-message">
                                <i class="mdi mdi-alert-circle-outline"></i> {{ session('error') }}
                            </div>
                        @endif
                    </div>
                    
                    <form action="{{ route('jobs.store.invoice') }}" method="POST" id="invoiceConfirmation" 
                          onsubmit="return validateForm()">
                        @csrf
                        <input type="hidden" name="idempotency_token" id="invoiceConfirmationToken" value="">
                        
                        <input type="hidden" name="job_id" value="{{ $job->id }}">
                        <input type="hidden" name="customer_id" value="{{ $job->customer_id }}">
                        <input type="hidden" id="base_currency_id" value="{{ $baseCurrency->id }}">
                        
                        <div class="row mb-3">
                            <div class="col-3 col-md-3 col-sm-6 col-xs-12">
                                <label>Date <span class="text-danger">*</span></label>
                                @if($storeSettings->allow_back_date == 'No')
                                    <input type="date" name="invoice_date" 
                                           class="form-control @error('invoice_date') is-invalid @enderror"
                                           value="{{ old('invoice_date', date('Y-m-d')) }}"
                                           min="{{ date('Y-m-d') }}"
                                           onkeydown="return false;"
                                           required>
                                @else
                                    <input type="date" name="invoice_date" 
                                           class="form-control @error('invoice_date') is-invalid @enderror"
                                           value="{{ old('invoice_date', date('Y-m-d')) }}"
                                           required>
                                @endif
                                @error('invoice_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-3 col-md-3 col-sm-6 col-xs-12">
                                <label>Invoice Type <span class="text-danger">*</span></label>
                                <select class="form-control @error('integration_type') is-invalid @enderror" 
                                        name="integration_type" id="integration_type" required>
                                    <option value="">Select Invoice Type</option>
                                    @foreach($integrationType as $type)
                                        @if($type->is_default=='Yes')
                                            <option value="{{$type->id}}" 
                                                    {{ old('integration_type', $type->id) == $type->id ? 'selected' : '' }}>
                                                {{$type->code}}
                                            </option>
                                        @else
                                            <option value="{{$type->id}}"
                                                    {{ old('integration_type') == $type->id ? 'selected' : '' }}>
                                                {{$type->code}}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('integration_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-2 col-md-2 col-sm-6 col-xs-12">
                                <label>PO Reference</label>
                                <input type="text" name="po_reference" 
                                       class="form-control @error('po_reference') is-invalid @enderror" 
                                       placeholder="Optional"
                                       value="{{ old('po_reference') }}">
                                @error('po_reference')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-1 col-md-2 col-sm-6 col-xs-12">
                                <label>VAT <span class="text-danger">*</span></label>
                                <select class="form-control @error('vat_toggle') is-invalid @enderror" 
                                        name="vat_toggle" id="vat_toggle" required>
                                    <option value="1" {{ old('vat_toggle', '1') == '1' ? 'selected' : '' }}>VAT</option>
                                    <option value="0" {{ old('vat_toggle') == '0' ? 'selected' : '' }}>Non VAT</option>
                                </select>
                                @error('vat_toggle')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                             <div class="col-1 col-md-2 col-sm-6 col-xs-12">
    <label class=""> Bank</label>
    <select name="bank_id" class="form-control select2-activity" >
        <option value="">Select Bank</option>
        @foreach($banks as $bank)
            <option value="{{ $bank->id }}">
                {{ $bank->bank_name }} 
            </option>
        @endforeach
    </select>
</div>
<div class="col-2">
    <label>Currency <span class="text-danger">*</span></label>
    <select name="currency_id" id="currency_id" class="form-control" required>
        @foreach($currencies as $currency)
            <option value="{{ $currency->id }}"
                data-rate="{{ $exchangeRates[$currency->id] ?? 1 }}"
                {{ $currency->is_default == '1' ? 'selected' : '' }}>
                {{ $currency->code }}
            </option>
        @endforeach
    </select>
</div>

<div class="col-2">
    <label>Ex Rate</label>
    <input type="text" name="exchange_rate" id="exchange_rate"
           class="form-control"
           value="{{ old('exchange_rate', 1) }}">
</div>

<div class="col-2">
    <label> Amount</label>
    <input type="text" id="foreign_amount" class="form-control" readonly>
</div>

<div class="col-2">
    <label>Base Amount</label>
    <input type="text" id="local_amount" class="form-control" readonly>
</div>
                        </div>
                        
                        {{-- Customer Information --}}
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Customer Information</h6>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Customer Name</label>
                                                <input type="text" class="form-control"
                                                       value="{{ $job->customer->name ?? 'N/A' }}" readonly>
                                            </div>
                                            <div class="col-md-3">
                                                <label>Job Number</label>
                                                <input type="text" class="form-control"
                                                       value="{{ $job->job_number }}" readonly>
                                            </div>
                                            <!-- <div class="col-md-3">
                                                <label>Job Type</label>
                                                <input type="text" class="form-control"
                                                       value="{{ $job->jobMaster->name ?? 'N/A' }}" readonly>
                                            </div> -->
                                            <div class="col-md-3">
                                                <label>Total Activities</label>
                                                <input type="text" class="form-control"
                                                       value="{{ count($selectedActivities) }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                                   

                        {{-- Invoice Items Table --}}
                        <div class="table-responsive">
                            <table class="table table-bordered" id="value-table1" width="100%">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="25%">Activity</th>
                                        <th width="10%">Quantity</th>
                                        <th width="8%">Currency</th>
                                        <th width="12%">Rate</th>
                                        <th width="10%">Tax</th>
                                        <th width="15%">Amount</th>
                                        <th width="15%">Base Amount</th>
                                         <th width="30%">Description</th>
                                    </tr>
                                </thead>
                     <tbody id="activity-tbody">
@php
    $total = 0;
    $totalTax = 0;
    $oldActivityIds = old('activity_id', []);
    $oldUnitPrices = old('unit_price', []);
    $oldQuantities = old('quantity', []);
    $oldTaxAmts = old('tax_amt', []);
    $oldAmounts = old('amount', []);
@endphp

@foreach($selectedActivities as $index => $activity)
    @php
        $jobActivity = $job->activities->firstWhere('id', $activity['id']);
        $productTypeId = $jobActivity->product->product_type_id ?? 1;
        $productTypeName = '';
        
        foreach($productType as $type) {
            if($type->id == $productTypeId) {
                $productTypeName = $type->name;
                break;
            }
        }
        
        $quantity = isset($oldQuantities[$index]) ? $oldQuantities[$index] : 1;
        // Get unit price from job_activity
            $unitPrice = isset($oldUnitPrices[$index]) ? $oldUnitPrices[$index] : ($activity['invoice_amount'] ?? $activity['cost'] ?? 0);
        $rowAmount = $quantity * $unitPrice;
        
        // FALLBACK LOGIC: Get tax from job_activity first, if null then from quotation_activity
        $taxAmountFromJob = isset($oldTaxAmts[$index]) ? $oldTaxAmts[$index] : (
            !is_null($jobActivity->tax) ? $jobActivity->tax : 
            ($jobActivity->quotationActivity->tax ?? 0)
        );
        
        $totalAmount = isset($oldAmounts[$index]) ? $oldAmounts[$index] : ($rowAmount + $taxAmountFromJob);
        
        $total += $rowAmount;
        $totalTax += $taxAmountFromJob;
    @endphp
    
    <tr class="activity-row">
        <td class="text-center" style="width: 40px; min-width: 40px;">
            <span class="serial-number">{{ $index + 1 }}</span>
        </td>
        <td style="min-width: 250px;">
            <input type="hidden" name="activity_id[]" value="{{ $activity['id'] }}">
            <div class="activity-name">{{ $activity['name'] }}</div>
            <input type="hidden" class="form-control item-select" name="product_id[]" 
                   value="{{ $jobActivity->product->id ?? '' }}">
            <input type="hidden" name="activity_name[]" value="{{ $activity['name'] }}">
            <!-- Store tax source for debugging (optional) -->
            @if(!is_null($jobActivity->tax))
                <input type="hidden" class="tax-source" value="job_activity">
            @elseif($jobActivity->quotationActivity && $jobActivity->quotationActivity->tax)
                <input type="hidden" class="tax-source" value="quotation_activity">
            @else
                <input type="hidden" class="tax-source" value="none">
            @endif
        </td>
        <td style="width: 100px; min-width: 100px;">
            <div class="input-group">
                <input type="text" class="form-control quantity text-center" 
                       name="quantity[]" 
                       value="{{ $quantity }}" 
                       readonly 
                       style="padding: 0.375rem 0.25rem;">
            </div>
        </td>
        <td style="width: 80px;">
            @php
                $currency = $currencies->firstWhere('id', $jobActivity->currency_id);
                $currencyCode = $currency->code ?? '';
                $exchangeRate = $exchangeRates[$jobActivity->currency_id] ?? 1;
            @endphp

            <span class="badge bg-info text-dark">
                {{ $currencyCode }}
            </span>

            <input type="hidden" class="currency-rate" value="{{ $exchangeRate }}">
            <input type="hidden" class="currency-id" value="{{ $jobActivity->currency_id }}">
        </td>
        <td style="width: 120px; min-width: 120px;">
            <div class="input-group">
                <input type="text" class="form-control unit_price text-end" 
                       name="unit_price[]" 
                       value="{{ number_format($unitPrice, $baseCurrency) }}"
                       readonly 
                       style="padding: 0.375rem 0.5rem;">
            </div>
        </td>
        <td style="width: 130px; min-width: 130px;">
            <input type="hidden" class="form-control taxable" 
                   name="taxable[]" 
                   value="{{ number_format($rowAmount, $baseCurrency) }}" 
                   readonly>
            <div class="input-group">
                <input type="text" class="form-control tax_amt text-end" 
                       name="tax_amt[]"
                       value="{{ number_format($taxAmountFromJob, $baseCurrency) }}" 
                       readonly 
                       style="padding: 0.375rem 0.5rem;">
            </div>
        </td>
        <td style="width: 130px; min-width: 140px;">
            <div class="input-group">
                <input type="text" class="form-control amount text-end" 
                       name="amount[]"
                       value="{{ number_format($totalAmount, $baseCurrency) }}" 
                       readonly 
                       style="padding: 0.375rem 0.5rem;">
            </div>
        </td>
        <td style="width: 140px;">
            <input type="text"
                   class="form-control base_amount text-end"
                   name="base_amount[]"
                   value="0.00"
                   readonly>
            <input type="hidden" id="base_currency_rate" value="1">
        </td>
        <td style="min-width: 200px;">
            <input type="text"
                   class="form-control description"
                   name="description[]"
                   value="{{ old(
                        'description.' . $index,
                        optional($jobActivity->master)->prerequisites
                   ) }}">
        </td>
    </tr>
@endforeach
</tbody>
                            </table>
                        </div>
                          
                        {{-- Summary Section --}}
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="totals-row-grid">
                                    {{-- Total --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Total</div>
                                        <input type="text"
                                               class="form-control totals-input @error('total') is-invalid @enderror"
                                               id="total"
                                               name="total"
                                               value="{{ old('total', number_format($total, $baseCurrency)) }}"
                                               readonly>
                                        @error('total')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Discount Type --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Discount Type</div>
                                        <select class="form-control totals-input @error('discount_type') is-invalid @enderror"
                                                name="discount_type" id="discount_type">
                                            <option value="percentage" {{ old('discount_type', 'percentage') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                                            <option value="amount" {{ old('discount_type') == 'amount' ? 'selected' : '' }}>Amount</option>
                                        </select>
                                        @error('discount_type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Discount % (only meaningful when Discount Type = Percentage) --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Discount %</div>
                                        <input type="text"
                                               class="form-control totals-input @error('discount_percentage') is-invalid @enderror"
                                               id="discount_percentage"
                                               name="discount_percentage"
                                               value="{{ old('discount_percentage', '0') }}"
                                               min="0">
                                        @error('discount_percentage')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Discount Value (computed amount) --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Discount Value</div>
                                        <input type="text"
                                               class="form-control totals-input @error('discount') is-invalid @enderror"
                                               id="discount"
                                               name="discount"
                                               value="{{ old('discount', '0.00') }}"
                                               readonly>
                                        @error('discount')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @php
                                        $subTotal = $total;
                                    @endphp

                                    {{-- Sub Total --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Sub Total</div>
                                        <input type="text"
                                               class="form-control totals-input @error('sub_total') is-invalid @enderror"
                                               id="sub_total"
                                               name="sub_total"
                                               value="{{ old('sub_total', number_format($subTotal, $baseCurrency)) }}"
                                               readonly>
                                        @error('sub_total')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Total VAT --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Total VAT</div>
                                        <input type="text"
                                               class="form-control totals-input @error('total_tax') is-invalid @enderror"
                                               id="total_tax"
                                               name="total_tax"
                                               value="{{ old('total_tax', '0.00') }}"
                                               readonly>
                                        @error('total_tax')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Round Off --}}
                                    <div class="totals-cell">
                                        <div class="totals-label">Round Off</div>
                                        <input type="text"
                                               class="form-control totals-input @error('round_off') is-invalid @enderror"
                                               id="round_off"
                                               name="round_off"
                                               value="{{ old('round_off', '0') }}">
                                        @error('round_off')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Grand Total --}}
                                    <div class="totals-cell totals-cell-highlight">
                                        <div class="totals-label totals-label-highlight">Grand Total</div>
                                        <input type="text"
                                               class="form-control totals-input totals-input-highlight @error('grand_total') is-invalid @enderror"
                                               id="grand_total"
                                               name="grand_total"
                                               value="{{ old('grand_total', number_format($subTotal, $baseCurrency)) }}"
                                               readonly>
                                        @error('grand_total')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="form-row mt-3">
                                    {{-- Narration --}}
                                    <div class="form-group col-md-12">
                                        <label for="narration">Narration:</label>
                                        <textarea name="narration"
                                                  id="narration"
                                                  class="form-control @error('narration') is-invalid @enderror"
                                                  rows="3"
                                                  placeholder="Add any notes or special instructions">{{ old('narration') }}</textarea>
                                        @error('narration')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- Submit Buttons --}}
                        <div class="row mt-4">
                            <div class="col-md-12 text-end">
                                <a href="{{ url()->previous() }}" class="btn btn-secondary">
                                    <i class="mdi mdi-arrow-left"></i> Back
                                </a>
                                <button type="submit" class="btn btn-success" id="submitBtn">
                                    <i class="mdi mdi-check"></i> Create Invoice
                                </button>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

  const baseCurrency = {{ $baseCurrency ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(baseCurrency);
    return value.toFixed(baseCurrency);
}
    // Get VAT percentage from PHP variable (already in decimal form)
    let storeVat = {{ $storeVat ?? 0 }}; // Remove division by 100
    
    // Store form data in session storage
    function storeFormData() {
        const form = document.getElementById('invoiceConfirmation');
        const formData = new FormData(form);
        const data = {};
        
        formData.forEach((value, key) => {
            if (key.includes('[]')) {
                if (!data[key]) data[key] = [];
                data[key].push(value);
            } else {
                data[key] = value;
            }
        });
        
        sessionStorage.setItem('invoiceFormData', JSON.stringify(data));
    }
  function calculateCurrencyTotals() {
    let grandTotal = parseFloat(document.getElementById('grand_total').value) || 0;
    let rate = parseFloat(document.getElementById('exchange_rate').value) || 1;

    let baseCurrencyId = document.getElementById('base_currency_id').value;
    let selectedCurrencyId = document.getElementById('currency_id').value;

    // 🔹 Local Amount = Grand Total (FIXED)
    document.getElementById('local_amount').value = grandTotal.toFixed(baseCurrency);

    let foreignAmount = 0;

    // 🔹 If different currency → convert
    if (selectedCurrencyId != baseCurrencyId) {
        foreignAmount = grandTotal / rate;
    } else {
        foreignAmount = grandTotal;
    }

    document.getElementById('foreign_amount').value = foreignAmount.toFixed(baseCurrency);
}
    // Restore form data
    function restoreFormData() {
        const stored = sessionStorage.getItem('invoiceFormData');
        if (stored && {{ $errors->any() ? 'true' : 'false' }}) {
            try {
                const data = JSON.parse(stored);
                Object.keys(data).forEach(key => {
                    const element = document.querySelector(`[name="${key}"]`);
                    if (element) {
                        if (Array.isArray(data[key])) {
                            const elements = document.querySelectorAll(`[name="${key}"]`);
                            elements.forEach((el, index) => {
                                if (data[key][index] !== undefined) el.value = data[key][index];
                            });
                        } else {
                            element.value = data[key];
                        }
                    }
                });
            } catch (e) {
                console.error('Error restoring form data:', e);
            }
        }
    }
    
    // Form validation
    function validateForm() {
        let isValid = true;
        const errorMessages = [];
        
        // Clear previous error highlights
        document.querySelectorAll('.is-invalid').forEach(el => {
            el.classList.remove('is-invalid');
        });
        
        // Check required fields
        const requiredFields = [
            { id: 'invoice_date', name: 'Invoice Date' },
            { id: 'integration_type', name: 'Invoice Type' },
            { id: 'vat_toggle', name: 'VAT Option' }
        ];
        
        requiredFields.forEach(field => {
            const element = document.getElementById(field.id);
            if (element && !element.value.trim()) {
                errorMessages.push(`${field.name} is required`);
                element.classList.add('is-invalid');
                isValid = false;
            }
        });
        
        // Check if there are activities
        const activityRows = document.querySelectorAll('#activity-tbody tr');
        if (activityRows.length === 0) {
            errorMessages.push('At least one activity is required');
            isValid = false;
        }
        
        // Check grand total
        const grandTotal = parseFloat(document.getElementById('grand_total').value.replace(/,/g, '')) || 0;
        if (grandTotal <= 0) {
            errorMessages.push('Grand total must be greater than 0');
            isValid = false;
        }
        
        // Check discount percentage/amount
        const discountValue = parseFloat(document.getElementById('discount_percentage').value) || 0;
        if (discountValue < 0) {
            errorMessages.push('Discount cannot be negative');
            document.getElementById('discount_percentage').classList.add('is-invalid');
            isValid = false;
        }
        
        // If errors found, show them
        if (errorMessages.length > 0) {
            event.preventDefault();
            
            // Show error summary
            let errorHtml = `
                <div class="alert alert-danger error-section" id="form-errors">
                    <h6 class="alert-heading">Please fix the following errors:</h6>
                    <ul class="mb-0">`;
            
            errorMessages.forEach(msg => {
                errorHtml += `<li>${msg}</li>`;
            });
            
            errorHtml += `</ul></div>`;
            
            // Replace or add error container
            const errorContainer = document.querySelector('.error-container');
            const existingErrors = document.getElementById('form-errors');
            if (existingErrors) {
                existingErrors.outerHTML = errorHtml;
            } else {
                errorContainer.innerHTML = errorHtml + errorContainer.innerHTML;
            }
            
            // Scroll to errors
            document.querySelector('.error-container').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
            
            return false;
        }
        
        // Store form data before submission
        storeFormData();

        // Fresh idempotency token for this submission attempt
        document.getElementById('invoiceConfirmationToken').value = generateIdempotencyToken();
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Creating Invoice...';
        
        return true;
    }

    function generateIdempotencyToken() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            let r = Math.random() * 16 | 0;
            let v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
    
    // On page load
    document.addEventListener('DOMContentLoaded', function () {
        console.log('Store VAT rate:', storeVat); // Debug log
        
        // Restore form data if returning with errors
        restoreFormData();
        
        // Calculate initial values
        document.querySelectorAll('#activity-tbody tr').forEach(row => {
            calculateRowAmount(row);
        });
        calculateTotal();
        
        // Clear stored form data on successful page load
        if (!{{ $errors->any() ? 'true' : 'false' }}) {
            sessionStorage.removeItem('invoiceFormData');
        }
        let currencyDropdown = document.getElementById('currency_id');
let selectedOption = currencyDropdown.options[currencyDropdown.selectedIndex];
document.getElementById('exchange_rate').value = selectedOption.getAttribute('data-rate') || 1;

// Initial calculation
calculateCurrencyTotals();

document.getElementById('currency_id').addEventListener('change', function () {
    let selectedOption = this.options[this.selectedIndex];
    let rate = selectedOption.getAttribute('data-rate') || 1;

    document.getElementById('exchange_rate').value = rate;

    calculateCurrencyTotals();
});
        
        // Event listeners for calculations
        document.getElementById('discount_type').addEventListener('change', calculateTotal);
        document.getElementById('discount_percentage').addEventListener('input', calculateTotal);
        document.getElementById('round_off').addEventListener('input', calculateTotal);
        document.getElementById('vat_toggle').addEventListener('change', function () {
            document.querySelectorAll('#activity-tbody tr').forEach(row => {
                calculateRowAmount(row);
            });
            calculateTotal();
        });
        
        // Prevent negative discount
        document.getElementById('discount_percentage').addEventListener('input', function () {
            let value = parseFloat(this.value) || 0;
            if (value < 0) {
                this.value = 0;
                calculateTotal();
            }
        });
        
        // Clear errors on input
        document.querySelectorAll('input, select, textarea').forEach(element => {
            element.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                const errorDiv = this.nextElementSibling;
                if (errorDiv && errorDiv.classList.contains('invalid-feedback')) {
                    errorDiv.remove();
                }
            });
        });
        
        // Show/hide success/error messages
        const successMsg = document.getElementById('success-message');
        const errorMsg = document.getElementById('error-message');
        
        if (successMsg) {
            setTimeout(() => {
                successMsg.style.transition = 'opacity 0.5s';
                successMsg.style.opacity = '0';
                setTimeout(() => successMsg.remove(), 500);
            }, 5000);
        }
        
        if (errorMsg) {
            setTimeout(() => {
                errorMsg.style.transition = 'opacity 0.5s';
                errorMsg.style.opacity = '0';
                setTimeout(() => errorMsg.remove(), 500);
            }, 10000);
        }
    });
    
function calculateRowAmount(row) {
    const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
    
    const unitPriceRaw = parseFloat(
        row.querySelector('.unit_price').value.replace(/,/g, '')
    ) || 0;
    
    const lineRate = parseFloat(
        row.querySelector('.currency-rate')?.value || 1
    );
    
    const vatToggle = document.getElementById('vat_toggle').value;
    
    // 🔹 Line Amount (in line currency)
    const lineAmount = quantity * unitPriceRaw;
    
    // 🔹 Get tax from the tax_amt input (which came from job_activity)
    let tax = 0;
    const taxInput = row.querySelector('.tax_amt');
    
    if (taxInput && taxInput.value) {
        tax = parseFloat(taxInput.value) || 0;
    }
    
    // 🔹 Only recalculate tax if VAT is disabled and tax exists
    if (vatToggle === '0') {
        tax = 0;
        taxInput.value = 0;
    }
    
    const totalLineAmount = lineAmount + tax;
    
    // 🔹 BASE AMOUNT LOGIC
    const baseCurrencyId = document.getElementById('base_currency_id').value;
    const lineCurrencyId = row.querySelector('.currency-id')?.value;
    
    let baseAmount = 0;
    
    if (lineCurrencyId == baseCurrencyId) {
        baseAmount = totalLineAmount;
    } else {
        baseAmount = totalLineAmount * lineRate;
    }
    
    // Set values
    row.querySelector('.taxable').value = lineAmount.toFixed(baseCurrency);
    row.querySelector('.tax_amt').value = tax.toFixed(baseCurrency);
    row.querySelector('.amount').value = totalLineAmount.toFixed(baseCurrency);
    row.querySelector('.base_amount').value = baseAmount.toFixed(baseCurrency);
}


    
    // Calculate totals - FIXED
 function calculateTotal() {
    let total = 0;
    let totalTax = 0;
    let totalBase = 0;

    document.querySelectorAll('#activity-tbody .taxable').forEach(el => {
        total += parseFloat(el.value) || 0;
    });

    document.querySelectorAll('#activity-tbody .tax_amt').forEach(el => {
        totalTax += parseFloat(el.value) || 0;
    });

    document.querySelectorAll('#activity-tbody .base_amount').forEach(el => {
        totalBase += parseFloat(el.value) || 0;
    });

    const discountType = document.getElementById('discount_type').value;
    const discountValue = parseFloat(document.getElementById('discount_percentage').value) || 0;

    let discountAmount = 0;

   // 🔹 Apply discount on BASE TOTAL
if (discountType === 'percentage') {
    discountAmount = (totalBase * discountValue) / 100;
} else {
    discountAmount = discountValue;
}

if (discountAmount > totalBase) {
    discountAmount = totalBase;
}

const subTotal = totalBase - discountAmount;
    const roundOff = parseFloat(document.getElementById('round_off').value) || 0;

   const grandTotal = subTotal  + roundOff;

    // 🔹 DOCUMENT CURRENCY LOGIC
    const documentRate = parseFloat(document.getElementById('exchange_rate').value) || 1;

    let documentTotal = 0;

    if (documentRate == 1) {
        documentTotal = totalBase;
    } else {
        documentTotal = totalBase * documentRate;
    }

    // Update UI
   document.getElementById('total').value = totalBase.toFixed(baseCurrency);
    document.getElementById('discount').value = discountAmount.toFixed(baseCurrency);
    document.getElementById('sub_total').value = subTotal.toFixed(baseCurrency);
    document.getElementById('total_tax').value = totalTax.toFixed(baseCurrency);
    document.getElementById('grand_total').value = grandTotal.toFixed(baseCurrency);

    console.log("Total Base:", totalBase);
    console.log("Document Total:", documentTotal);

    calculateCurrencyTotals();
}
</script>
@endsection 