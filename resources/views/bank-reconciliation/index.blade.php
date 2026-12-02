@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    th.sortable {
        cursor: pointer;
        text-decoration: underline;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bank reconciliation (PDC)</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    <form method="GET" action="{{ url('pdc-realisation') }}">
                        @php
                        use Carbon\Carbon;
                        $defaultFromDate = Carbon::now()->format('Y-m-d');
                        $defaultToDate = Carbon::now()->endOfMonth()->format('Y-m-d');
                        @endphp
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

                        <div class="row mz-filters">
                            <div class="col-md-2">
                                <label>From Date</label>
                                <input type="date" name="from_date" class="form-control" value="{{ request('from_date', $defaultFromDate) }}">
                            </div>
                            <div class="col-md-2">
                                <label>To Date</label>
                                <input type="date" name="to_date" class="form-control" value="{{ request('to_date', $defaultFromDate) }}">
                            </div>

                            <div class="col-md-2">
                                <label>Date Type</label>
                                <select name="date_type" class="form-control">
                                    <option value="document" {{ request('date_type') == 'document' ? 'selected' : '' }}>Document Date</option>
                                    <option value="cheque" {{ request('date_type') == 'cheque' ? 'selected' : '' }}>Cheque Date</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label>Bank</label>
                                <select name="bank_id" class="form-control">
                                    <option value="">-- All Banks --</option>
                                    @foreach ($bankMaster as $bank)
                                    <option value="{{ $bank->id }}" {{ request('bank_id') == $bank->id ? 'selected' : '' }}>
                                        {{ $bank->bank_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
    <label>Type</label>
    <select name="payment_type" class="form-control">
        <option value="">-- All Types --</option>
        @foreach ($paymentTypes as $type)
            <option value="{{ $type }}" {{ request('payment_type') == $type ? 'selected' : '' }}>
                {{ $type }}
            </option>
        @endforeach
    </select>
</div>
                            <div class="col-md-3 mt-2">
                                <button type="submit" class="btn btn-primary mt-2">Search</button>
                            </div>
                        </div>
                    </form>
                    
                    <!-- @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif -->

                    <div class="table-responsive">
                        <table class="table table-bordered mt-3" id="reconciliation-table">
                            <thead class="">
                                <tr>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Type</th>
                                    <th class="sortable" data-column="3">Date ↑↓</th>
                                    <th>Reference</th>
                                    <th>Amount</th>
                                    <th>Mode</th>
                                    <th>Cheque No</th>
                                    <th class="sortable" data-column="8">Cheque Date ↑↓</th>
                                    <th>Cleared On</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
@foreach ($payments as $payment)
<tr>
    <td>{{ $payment->from_display }}</td>
    <td>{{ $payment->to_display }}</td>
    <td>{{$payment->payment_type }}</td>
    <td>{{ sys_date($payment['in_date']) }}</td>
    <td><a href="javascript:void(0)" onclick="showAllocations({{ $payment->id }}, '{{ $payment->reference_no }}')">{{ $payment->reference_no }}</a></td>
    <td style="text-align: right">{{ number_format($payment->amount,$currencyDecimals?? 2) }}</td>
    <td>{{ $payment->mode_of_payment }}</td>
    <td>{{ $payment->cheque_no }}</td>
    <td>
        <input type="date" 
               name="cheque_date" 
               class="form-control cheque-date"
               value="{{ $payment->cheque_date }}"
               data-payment-id="{{ $payment->id }}">
    </td>
    <td>
        <input type="date"
               name="cleared_on"
               class="form-control cleared-date"
               value="{{ $payment->cleared_on }}"
               data-payment-id="{{ $payment->id }}"
               max="{{ date('Y-m-d') }}">
        <small class="text-danger cleared-error" 
               id="error-{{ $payment->id }}" 
               style="display:none;">
            Cleared date cannot be greater than today
        </small>
    </td>
    <td>
        <form method="POST" action="{{ route('bank-reconciliation.update', $payment->id) }}">
            @csrf
            @method('PUT')
            <!-- MOVE THE CLEARED_ON INPUT INSIDE THE FORM -->
             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="cleared_on" id="cleared_on_hidden_{{ $payment->id }}" value="{{ $payment->cleared_on }}">
            <input type="hidden" name="cheque_date" id="cheque_date_hidden_{{ $payment->id }}" value="{{ $payment->cheque_date }}">
            <button type="submit" class="btn btn-sm btn-primary mt-2 update-btn" 
                    id="update-btn-{{ $payment->id }}" disabled>Update</button>
        </form>
    </td>
</tr>
@endforeach

 
@foreach ($receiptCollection as $payment)
<tr>
    <td>{{ $payment->from->bank_name ?? $payment->from->name ?? 'N/A' }}</td>
    <td>
        @if(($payment->to->bank_name ?? $payment->to->name ?? 'N/A') == 'N/A')
        <select name="selected_bank_id" class="form-control form-control-sm bank-select" data-payment-id="{{ $payment->id }}">
            <option value="">-- Select Bank --</option>
            @foreach ($bankMaster as $bank)
                <option value="{{ $bank->id }}" data-gl="{{ $bank->gl }}">
                    {{ $bank->bank_name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="selected_bank_gl" id="bank_gl_{{ $payment->id }}" value="">
        @else
        {{ $payment->to->bank_name ?? $payment->to->name ?? 'N/A' }}
        @endif
    </td>
    <td>{{ $payment->payment_type }}</td>
       <td>{{ sys_date($payment['in_date']) }}</td>
    <td><a href="javascript:void(0)" onclick="showAllocations({{ $payment->id }}, '{{ $payment->reference_no }}')">{{ $payment->reference_no }}</a></td>
    <td style="text-align: right">{{ number_format($payment->amount,$currencyDecimals?? 2) }}</td>
    <td>{{ $payment->mode_of_payment }}</td>
    <td>{{ $payment->cheque_no }}</td>
    <td>
        <input type="date" 
               name="cheque_date" 
               class="form-control cheque-date"
               value="{{ $payment->cheque_date }}"
               data-payment-id="{{ $payment->id }}">
    </td>
    <td>
        <input type="date"
               name="cleared_on"
               class="form-control cleared-date"
               value="{{ $payment->cleared_on }}"
               data-payment-id="{{ $payment->id }}"
               max="{{ date('Y-m-d') }}">
        <small class="text-danger cleared-error" 
               id="error-{{ $payment->id }}" 
               style="display:none;">
            Cleared date cannot be greater than today
        </small>
    </td>
    <td>
        <form method="POST" action="{{ route('bank-reconciliation.update', $payment->id) }}">
            @csrf
            @method('PUT')
            <!-- MOVE ALL INPUTS INSIDE THE FORM -->
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="selected_bank_gl" value="" id="hidden_bank_gl_{{ $payment->id }}">
            <input type="hidden" name="cleared_on" id="cleared_on_hidden_{{ $payment->id }}" value="{{ $payment->cleared_on }}">
            <input type="hidden" name="cheque_date" id="cheque_date_hidden_{{ $payment->id }}" value="{{ $payment->cheque_date }}">
            <button type="submit" class="btn btn-sm btn-primary mt-2 update-btn" 
                    id="update-btn-{{ $payment->id }}" disabled>Update</button>
        </form>
    </td>
</tr>
@endforeach

@foreach ($receiptCollectionGroup as $payment)
<tr>
    <td>{{ $payment->from->bank_name ?? $payment->from->name ?? 'N/A' }}</td>
    <td>
        @if(($payment->to->bank_name ?? $payment->to->name ?? 'N/A') == 'N/A')
        <select name="selected_bank_id" class="form-control form-control-sm bank-select" data-payment-id="{{ $payment->id }}">
            <option value="">-- Select Bank --</option>
            @foreach ($bankMaster as $bank)
           <option value="{{ $bank->id }}" 
        data-gl="{{ $bank->gl }}">
    {{ $bank->bank_name }}
</option>
            @endforeach
        </select>
        <input type="hidden" name="selected_bank_gl" id="bank_gl_{{ $payment->id }}" value="">
        @else
        {{ $payment->to->bank_name ?? $payment->to->name ?? 'N/A' }}
        @endif
    </td>
    <td>{{ $payment->payment_type }}</td>
       <td>{{ sys_date($payment['in_date']) }}</td>
    <td><a href="javascript:void(0)" onclick="showAllocations({{ $payment->id }}, '{{ $payment->reference_no }}')">{{ $payment->reference_no }}</a></td>
    <td style="text-align: right">{{ number_format($payment->amount,$currencyDecimals?? 2) }}</td>
    <td>{{ $payment->mode_of_payment }}</td>
    <td>{{ $payment->cheque_no }}</td>
     <td>
        <input type="date" 
               name="cheque_date" 
               class="form-control cheque-date"
               value="{{ $payment->cheque_date }}"
               data-payment-id="{{ $payment->id }}">
    </td>
    <form method="POST" action="{{ route('bank-reconciliation.update', $payment->id) }}">
        @csrf
        @method('PUT')
         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
              <td>
    <input type="date"
           name="cleared_on"
           class="form-control cleared-date"
           value="{{ $payment->cleared_on }}"
           data-payment-id="{{ $payment->id }}"
           max="{{ date('Y-m-d') }}">

    <small class="text-danger cleared-error" 
           id="error-{{ $payment->id }}" 
           style="display:none;">
        Cleared date cannot be greater than today
    </small>
</td>
        <td>
            <input type="hidden" name="selected_bank_gl" value="" id="hidden_bank_gl_{{ $payment->id }}">
             <input type="hidden" name="cheque_date" id="cheque_date_hidden_{{ $payment->id }}" value="{{ $payment->cheque_date }}">

            <button type="submit" class="btn btn-sm btn-primary mt-2 update-btn" 
                    id="update-btn-{{ $payment->id }}" disabled>Update</button>
        </td>
    </form>
</tr>
@endforeach

@foreach ($receiptCollectionindividual as $payment)
<tr>
    <td>{{ $payment->from->bank_name ?? $payment->from->name ?? 'N/A' }}</td>
    <td>
        @if(($payment->to->bank_name ?? $payment->to->name ?? 'N/A') == 'N/A')
        <select name="selected_bank_id" class="form-control form-control-sm bank-select" data-payment-id="{{ $payment->id }}">
            <option value="">-- Select Bank --</option>
            @foreach ($bankMaster as $bank)
          <option value="{{ $bank->id }}" 
        data-gl="{{ $bank->gl }}">
    {{ $bank->bank_name }}
</option>
            @endforeach
        </select>
        <input type="hidden" name="selected_bank_gl" id="bank_gl_{{ $payment->id }}" value="">
        @else
        {{ $payment->to->bank_name ?? $payment->to->name ?? 'N/A' }}
        @endif
    </td>
    <td>{{ $payment->payment_type }}</td>
        <td>{{ sys_date($payment['in_date']) }}</td>
    <td><a href="javascript:void(0)" onclick="showAllocations({{ $payment->id }}, '{{ $payment->reference_no }}')">{{ $payment->reference_no }}</a></td>
    <td style="text-align: right">{{ number_format($payment->amount,$currencyDecimals?? 2) }}</td>
    <td>{{ $payment->mode_of_payment }}</td>
    <td>{{ $payment->cheque_no }}</td>
   <td>
        <input type="date" 
               name="cheque_date" 
               class="form-control cheque-date"
               value="{{ $payment->cheque_date }}"
               data-payment-id="{{ $payment->id }}">
    </td>
    <form method="POST" action="{{ route('bank-reconciliation.update', $payment->id) }}">
        @csrf
        @method('PUT')
         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
              <td>
    <input type="date"
           name="cleared_on"
           class="form-control cleared-date"
           value="{{ $payment->cleared_on }}"
           data-payment-id="{{ $payment->id }}"
           max="{{ date('Y-m-d') }}">

    <small class="text-danger cleared-error" 
           id="error-{{ $payment->id }}" 
           style="display:none;">
        Cleared date cannot be greater than today
    </small>
</td>
        <td>
            <input type="hidden" name="selected_bank_gl" value="" id="hidden_bank_gl_{{ $payment->id }}">
                        <input type="hidden" name="cheque_date" id="cheque_date_hidden_{{ $payment->id }}" value="{{ $payment->cheque_date }}">

            <button type="submit" class="btn btn-sm btn-primary mt-2 update-btn" 
                    id="update-btn-{{ $payment->id }}" disabled>Update</button>
        </td>
    </form>
</tr> 
@endforeach
{{-- Supplier Opening PDC --}}
@foreach ($supplierOpeningPdc as $payment)
<tr>
    <td>{{ $payment->from_display ?? 'N/A' }}</td>
    <td>{{ $payment->to_display ?? 'N/A' }}</td>
    <td>{{ $payment->payment_type }}</td>
        <td>{{ sys_date($payment['in_date']) }}</td>
    <td><a href="javascript:void(0)" onclick="showAllocations({{ $payment->id }}, '{{ $payment->reference_no }}')">{{ $payment->reference_no }}</a></td>
    <td style="text-align: right">{{ number_format($payment->amount,$currencyDecimals?? 2) }}</td>
    <td>{{ $payment->mode_of_payment }}</td>
    <td>{{ $payment->cheque_no }}</td>
    <td>
        <input type="date" 
               name="cheque_date" 
               class="form-control cheque-date"
               value="{{ $payment->cheque_date }}"
               data-payment-id="{{ $payment->id }}">
    </td>
    <td>
        <input type="date"
               name="cleared_on"
               class="form-control cleared-date"
               value="{{ $payment->cleared_on }}"
               data-payment-id="{{ $payment->id }}"
               max="{{ date('Y-m-d') }}">
        <small class="text-danger cleared-error" 
               id="error-{{ $payment->id }}" 
               style="display:none;">
            Cleared date cannot be greater than today
        </small>
    </td>
    <td>
        <form method="POST" action="{{ route('bank-reconciliation.update', $payment->id) }}">
            @csrf
            @method('PUT')
             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="selected_bank_gl" value="">
            <input type="hidden" name="cleared_on" id="cleared_on_hidden_{{ $payment->id }}" value="{{ $payment->cleared_on }}">
            <input type="hidden" name="cheque_date" id="cheque_date_hidden_{{ $payment->id }}" value="{{ $payment->cheque_date }}">
            <button type="submit" class="btn btn-sm btn-primary mt-2 update-btn" 
                    id="update-btn-{{ $payment->id }}" disabled>Update</button>
        </form>
    </td>
</tr>
@endforeach
                            </tbody>
                            <tfoot>
    <tr>
        <th colspan="5" style="text-align:right;">Grand Total</th>
        <th style="text-align:right;">
            {{ number_format($totalAmount,$currencyDecimals?? 2) }}
        </th>
        <th colspan="5"></th>
    </tr>
</tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="allocationModal" tabindex="-1" role="dialog" aria-labelledby="allocationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="allocationModalLabel">Allocations for <span id="allocation_modal_doc_no"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Invoice No</th>
                                <th>Invoice Type</th>
                                <th style="text-align: right">Paid Amount</th>
                            </tr>
                        </thead>
                        <tbody id="allocationContent">
                            <tr>
                                <td colspan="4" class="text-center"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Sorting functionality
       const getCellValue = (tr, idx) => {
    const cell = tr.children[idx];
    const input = cell.querySelector('input[type="date"]');
    return input ? input.value : (cell.innerText || cell.textContent);
}; 

        const comparer = (idx, asc) => (a, b) => {
            let v1 = getCellValue(a, idx);
            let v2 = getCellValue(b, idx);

            let d1 = new Date(v1);
            let d2 = new Date(v2);
            if (!isNaN(d1) && !isNaN(d2)) {
                return (d1 - d2) * (asc ? 1 : -1);
            }

            return v1.localeCompare(v2, undefined, { numeric: true }) * (asc ? 1 : -1);
        };

        document.querySelectorAll("th.sortable").forEach(th => {
            let ascending = true;
            th.addEventListener("click", function () {
                const table = th.closest("table");
                Array.from(table.querySelectorAll("tbody > tr"))
                    .sort(comparer(th.dataset.column, ascending = !ascending))
                    .forEach(tr => table.querySelector("tbody").appendChild(tr));
            });
        });

        // Bank selection functionality
        document.querySelectorAll('.bank-select').forEach(select => {
            select.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const bankGl = selectedOption.getAttribute('data-gl');
                const paymentId = this.getAttribute('data-payment-id');
                
                // Store the selected bank GL in a hidden field
                document.getElementById('bank_gl_' + paymentId).value = bankGl;
                document.getElementById('hidden_bank_gl_' + paymentId).value = bankGl;
                
                console.log('Selected Bank GL for payment ' + paymentId + ': ' + bankGl);
            });
            
            // Trigger change event on page load to set initial values
        });
    }); 
</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Enable/disable update buttons based on date input
        function checkDateInputs() {
            document.querySelectorAll('.cleared-date').forEach(function(dateInput) {
                const paymentId = dateInput.getAttribute('data-payment-id');
                const updateBtn = document.getElementById('update-btn-' + paymentId);
                
                // Check if date input has a value
                if (dateInput.value && dateInput.value.trim() !== '') {
                    updateBtn.disabled = false;
                    updateBtn.classList.remove('btn-secondary');
                    updateBtn.classList.add('btn-primary');
                } else {
                    updateBtn.disabled = true;
                    updateBtn.classList.remove('btn-primary');
                    updateBtn.classList.add('btn-secondary');
                }
            });
        }
        
        // Initial check on page load
        checkDateInputs();
        
        // Check when date inputs change
        document.querySelectorAll('.cleared-date').forEach(function(dateInput) {
            dateInput.addEventListener('change', checkDateInputs);
            dateInput.addEventListener('input', checkDateInputs);
            dateInput.addEventListener('blur', checkDateInputs);
        });

        // Also check when bank selects change (for receipt sections)
        document.querySelectorAll('.bank-select').forEach(function(select) {
            select.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const bankGl = selectedOption.getAttribute('data-gl');
                const paymentId = this.getAttribute('data-payment-id');
                
                // Store the selected bank GL in hidden fields
                document.getElementById('bank_gl_' + paymentId).value = bankGl;
                document.getElementById('hidden_bank_gl_' + paymentId).value = bankGl;
                
                console.log('Selected Bank GL for payment ' + paymentId + ': ' + bankGl);
            });
        });

        // Sorting functionality
        const getCellValue = (tr, idx) => tr.children[idx].innerText || tr.children[idx].textContent;

        const comparer = (idx, asc) => (a, b) => {
            let v1 = getCellValue(a, idx);
            let v2 = getCellValue(b, idx);

            let d1 = new Date(v1);
            let d2 = new Date(v2);
            if (!isNaN(d1) && !isNaN(d2)) {
                return (d1 - d2) * (asc ? 1 : -1);
            }

            return v1.localeCompare(v2, undefined, { numeric: true }) * (asc ? 1 : -1);
        };

        document.querySelectorAll("th.sortable").forEach(th => {
            let ascending = true;
            th.addEventListener("click", function () {
                const table = th.closest("table");
                Array.from(table.querySelectorAll("tbody > tr"))
                    .sort(comparer(th.dataset.column, ascending = !ascending))
                    .forEach(tr => table.querySelector("tbody").appendChild(tr));
            });
        });
    }); 
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll('.cleared-date').forEach(function(input) {

        input.addEventListener('change', function() {

            const paymentId = this.dataset.paymentId;
            const errorEl = document.getElementById('error-' + paymentId);
            const updateBtn = document.getElementById('update-btn-' + paymentId);

            const selectedDate = this.value; // YYYY-MM-DD
            const today = new Date().toISOString().split('T')[0]; // YYYY-MM-DD

            if (selectedDate > today) {
                errorEl.style.display = 'block';
                this.value = '';
                updateBtn.disabled = true;
            } else {
                errorEl.style.display = 'none';
                updateBtn.disabled = false;
            }

        });

    });

});
</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
    // Add this validation function
    function validateClearedDate(input) {
        const paymentId = input.dataset.paymentId;
        const errorEl = document.getElementById('error-' + paymentId);
        const updateBtn = document.getElementById('update-btn-' + paymentId);
        
        // Find the cheque date for this row
        const row = input.closest('tr');
        const chequeDateCell = row.cells[8]; // Adjust index if needed
        const chequeDate = chequeDateCell.innerText.trim();
        
        const selectedDate = input.value; // YYYY-MM-DD
        const today = new Date().toISOString().split('T')[0]; // YYYY-MM-DD
        
        let errorMessage = '';
        let isValid = true;
        
        if (selectedDate > today) {
            errorMessage = 'Cleared date cannot be greater than today';
            isValid = false;
        } else if (chequeDate && selectedDate < chequeDate) {
            errorMessage = 'Cleared date cannot be less than cheque date';
            isValid = false;
        }
        
        if (!isValid) {
            errorEl.textContent = errorMessage;
            errorEl.style.display = 'block';
            input.value = '';
            updateBtn.disabled = true;
        } else {
            errorEl.style.display = 'none';
            updateBtn.disabled = false;
        }
    }
    
    // Attach validation to all cleared-date inputs
    document.querySelectorAll('.cleared-date').forEach(function(input) {
        input.addEventListener('change', function() {
            validateClearedDate(this);
        });
        
        // Also validate on input and blur
        input.addEventListener('input', function() {
            validateClearedDate(this);
        });
        
        input.addEventListener('blur', function() {
            validateClearedDate(this);
        });
    });
    
    // Initial check for pre-filled dates
    document.querySelectorAll('.cleared-date').forEach(function(input) {
        if (input.value) {
            validateClearedDate(input);
        }
    });
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Sync cleared_on input with hidden field
    document.querySelectorAll('.cleared-date').forEach(function(input) {
        input.addEventListener('change', function() {
            const paymentId = this.dataset.paymentId;
            const hiddenInput = document.getElementById('cleared_on_hidden_' + paymentId);
            if (hiddenInput) {
                hiddenInput.value = this.value;
            }
            
            // Also update the hidden cheque date if needed
            const chequeDateInput = document.querySelector(`.cheque-date[data-payment-id="${paymentId}"]`);
            const chequeHiddenInput = document.getElementById('cheque_date_hidden_' + paymentId);
            if (chequeHiddenInput && chequeDateInput) {
                chequeHiddenInput.value = chequeDateInput.value;
            }
        });
    });
    
    // Sync cheque_date input with hidden field
    document.querySelectorAll('.cheque-date').forEach(function(input) {
        input.addEventListener('change', function() {
            const paymentId = this.dataset.paymentId;
            const hiddenInput = document.getElementById('cheque_date_hidden_' + paymentId);
            if (hiddenInput) {
                hiddenInput.value = this.value;
            }
        });
    });
    
    // Enable/disable update buttons based on date inputs
    function checkDateInputs() {
        document.querySelectorAll('.cleared-date').forEach(function(dateInput) {
            const paymentId = dateInput.getAttribute('data-payment-id');
            const updateBtn = document.getElementById('update-btn-' + paymentId);
            const chequeDateInput = document.querySelector(`.cheque-date[data-payment-id="${paymentId}"]`);
            
            // Check if either date input has a value
            if ((dateInput.value && dateInput.value.trim() !== '') || 
                (chequeDateInput && chequeDateInput.value && chequeDateInput.value.trim() !== '')) {
                updateBtn.disabled = false;
                updateBtn.classList.remove('btn-secondary');
                updateBtn.classList.add('btn-primary');
            } else {
                updateBtn.disabled = true;
                updateBtn.classList.remove('btn-primary');
                updateBtn.classList.add('btn-secondary');
            }
        });
    }
    
    // Initial check on page load
    checkDateInputs();
    
    // Check when date inputs change
    document.querySelectorAll('.cleared-date').forEach(function(dateInput) {
        dateInput.addEventListener('change', checkDateInputs);
        dateInput.addEventListener('input', checkDateInputs);
    });
    
    document.querySelectorAll('.cheque-date').forEach(function(dateInput) {
        dateInput.addEventListener('change', checkDateInputs);
        dateInput.addEventListener('input', checkDateInputs);
    });
});

function showAllocations(id, docNo) {
    if (!id) {
        alert('Invalid transaction ID');
        return;
    }

    let baseUrl = "{{ url('/') }}";
    let url = `${baseUrl}/bank-reconciliation/${id}/allocations`;

    $('#allocation_modal_doc_no').text(docNo);
    $('#allocationModal').modal('show');
    $('#allocationContent').html(`
        <tr>
            <td colspan="4" class="text-center">
                <i class="fa fa-spinner fa-spin"></i> Loading...
            </td>
        </tr>
    `);

    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success: function (response) {
            if (response.success && response.data.length > 0) {
                let rows = '';
                response.data.forEach(function (alloc) {
                    rows += `
                        <tr>
                            <td>${alloc.invoice_date ?? ''}</td>
                            <td>${alloc.invoice_no ?? ''}</td>
                            <td>${alloc.invoice_type ?? ''}</td>
                            <td style="text-align: right">${alloc.paid_amount !== undefined && alloc.paid_amount !== null ? Number(alloc.paid_amount).toFixed(2) : ''}</td>
                        </tr>
                    `;
                });
                $('#allocationContent').html(rows);
            } else {
                $('#allocationContent').html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            ${response.message ?? 'No allocations found'}
                        </td>
                    </tr>
                `);
            }
        },
        error: function (xhr, status, error) {
            console.log('Error:', xhr.responseText);
            $('#allocationContent').html(`
                <tr>
                    <td colspan="4" class="text-center text-danger">
                        Error loading allocations: ${error}
                    </td>
                </tr>
            `);
        }
    });
}
</script>
@endsection