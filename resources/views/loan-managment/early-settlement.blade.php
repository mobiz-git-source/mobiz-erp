@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Early Settlement - {{ $loan->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">

    <div class="d-flex justify-content-between align-items-center mb-3">
        
        <a href="{{ route('loan.installments', $loan->id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="mdi mdi-keyboard-backspace"></i> Back
        </a>
    </div>

    <p class="text-muted mb-3">
        Select one or more open installments to settle now. Selected installments will be
        marked Early Settled, removed from upcoming payroll deductions, and a Receipt voucher
        will be created against the loan's GL account.
    </p>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('loan.early-settlement.store', $loan->id) }}">
        @csrf

        {{-- Installment Selection --}}
        <div class="table-responsive mb-3">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th><input type="checkbox" id="select-all"></th>
                        <th>EMI No</th>
                        <th>Due Date</th>
                        <th>Principal</th>
                        @if($loan->loan_type !== 'Personal')
                        <th>Interest</th>
                        <th>Insurance</th>
                        @endif
                        <th class="text-right">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unpaidEmis as $emi)
                        <tr>
                            <td>
                                <input type="checkbox" class="emi-check" name="emi_ids[]"
                                       value="{{ $emi->id }}" data-amount="{{ $emi->total_emi }}">
                            </td>
                            <td>{{ $emi->emi_no }}</td>
                            <td>{{ \Carbon\Carbon::parse($emi->due_date)->format('d M Y') }}</td>
                            <td>{{ number_format($emi->principal,$currencyDecimals ?? 2) }}</td>
                            @if($loan->loan_type !== 'Personal')
                            <td>{{ number_format($emi->interest, $currencyDecimals ??2) }}</td>
                            <td>{{ number_format($emi->insurance, $currencyDecimals ??2) }}</td>
                            @endif
                            <td class="text-right">{{ number_format($emi->total_emi,$currencyDecimals ?? 2) }}</td>
                            <td>{{ $emi->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mb-3">
            <strong>Settlement Amount: <span id="selected-total">0.00</span></strong>
            <div id="no-selection-alert" class="text-danger mt-1" style="display:none;">
                Please select at least one installment to settle.
            </div>
        </div>

        {{-- Payment Details (matching the Receipt form) --}}
        <div class="row">
            <div class="col-md-3 mb-3">
                <label>Settlement Date</label>
                <input type="date" name="settlement_date" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>

            <div class="col-md-3 mb-3">
                <label>Payment Type</label>
                <select name="payment_type" id="payment_type" class="form-control" required>
                    <option value="Cash">Cash</option>
                    <option value="Cheque">Cheque</option>
                    <option value="Transfer">Transfer</option>
                </select>
            </div>

            <div class="col-md-3 mb-3">
                <label>Bank / Cash Account</label>
                <select name="bank_id" id="bank_id" class="form-control" required>
                    <option value="">Select</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-3">
                <label>Reference No (optional)</label>
                <input type="text" name="reference_no" class="form-control">
            </div>
        </div>

        {{-- Cheque fields — shown only when Cheque is selected --}}
        <div class="row" id="cheque_fields" style="display:none;">
            <div class="col-md-3 mb-3">
                <label>Cheque No</label>
                <input type="text" name="cheque_no" id="cheque_no" class="form-control">
            </div>
            <div class="col-md-3 mb-3">
                <label>Cheque Date</label>
                <input type="date" name="cheque_date" id="cheque_date" class="form-control">
            </div>
        </div>

        <div class="mb-3">
            <label>Remarks</label>
            <textarea name="remarks" class="form-control" rows="2"></textarea>
        </div>

        <button type="submit" id="submit-btn" class="btn btn-danger" disabled
            onclick="return confirm('This will settle the selected installment(s) and create a Receipt voucher. Continue?')">
            Confirm Early Settlement
        </button>
    </form>

</div>
</div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checks = document.querySelectorAll('.emi-check');
    const totalEl = document.getElementById('selected-total');
    const submitBtn = document.getElementById('submit-btn');
    const selectAll = document.getElementById('select-all');
    const paymentType = document.getElementById('payment_type');
    const chequeFields = document.getElementById('cheque_fields');
    const chequeNo = document.getElementById('cheque_no');
    const chequeDate = document.getElementById('cheque_date');

    function recalc() {
        let total = 0, anyChecked = false;
        checks.forEach(c => {
            if (c.checked) { total += parseFloat(c.dataset.amount) || 0; anyChecked = true; }
        });
        totalEl.textContent = total.toFixed(2);
        submitBtn.disabled = !anyChecked;
        document.getElementById('no-selection-alert').style.display = anyChecked ? 'none' : '';
    }

    // Also catch the edge case where someone submits the form directly
    document.querySelector('form').addEventListener('submit', function (e) {
        const anyChecked = Array.from(checks).some(c => c.checked);
        if (!anyChecked) {
            e.preventDefault();
            document.getElementById('no-selection-alert').style.display = '';
            document.getElementById('no-selection-alert').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    function toggleChequeFields() {
        const isCheque = paymentType.value === 'Cheque';
        chequeFields.style.display = isCheque ? '' : 'none';
        chequeNo.required = isCheque;
        chequeDate.required = isCheque;
    }

    checks.forEach(c => c.addEventListener('change', recalc));
    selectAll.addEventListener('change', function () {
        checks.forEach(c => { c.checked = selectAll.checked; });
        recalc();
    });
    paymentType.addEventListener('change', toggleChequeFields);

    recalc();
    toggleChequeFields();
});
</script>
@endsection
