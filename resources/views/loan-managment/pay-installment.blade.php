@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .payment-card {
        border-left: 4px solid #28a745;
    }
    .emi-details {
        background-color: #f8f9fa;
        border-radius: 5px;
        padding: 15px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pay Installment</h1></div><div class="mz-right"></div></div>
      <div class="mz-card payment-card">
        <div class="skin-body">
                    
                    
                    <div class="col-12 col-md-12 col-sm-12 col-xs-12 heading" style="text-align:end;">
                        <a href="{{ route('loan.installments', $emi->loan_id) }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-backburger"></i> Back to Installments
                        </a>
                    </div>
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
                    <form id="paymentForm" action="{{ route('loan.process-payment', $emi->id) }}" method="POST">
                        @csrf

                        <div class="row">
                            <!-- EMI Details -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>EMI Details</h5>
                                    </div>
                                    <div class="card-body emi-details">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Loan ID:</strong> {{ $emi->loan->invoice_no }}</p>
                                                 <!-- <p><strong>EMI Number:</strong> {{ $emi->emi_no }}</p> -->
                                                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($emi->due_date)->format('d M Y') }}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Principal:</strong> {{ number_format($emi->principal,$currencyDecimals ??2 ) }}</p>
                                                <p><strong>Interest:</strong> {{ number_format($emi->interest,$currencyDecimals ?? 2) }}</p>
                                                <p><strong>Insurance:</strong> {{ number_format($emi->insurance,$currencyDecimals ?? 2) }}</p>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-12">
                                                <h4 class="text-center text-success">
                                                    Total EMI: {{ number_format($emi->total_emi,$currencyDecimals ?? 2) }}
                                                </h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Details -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Payment Details</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label>Payment Amount <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" 
                                                       name="paid_amount" 
                                                       class="form-control" 
                                                       value="{{ $emi->total_emi }}" 
                                                       min="{{ $emi->total_emi }}"
                                                       required>
                                                <small class="form-text text-muted">
                                                    Minimum amount: {{ number_format($emi->total_emi,$currencyDecimals ?? 2) }}
                                                </small>
                                            </div>

                                            <div class="col-md-12 mb-3">
                                                <label>Payment Date <span class="text-danger">*</span></label>
                                                <input type="date" name="paid_date" 
                                                       class="form-control" 
                                                       value="{{ date('Y-m-d') }}" 
                                                       max="{{ date('Y-m-d') }}"
                                                       required>
                                            </div>
<div class="col-md-12 mb-3">
    <label>Payment Mode <span class="text-danger">*</span></label>
    <select name="payment_mode" class="form-control" required>
        <option value="">Select Payment Mode</option>
        @foreach($paymentModes as $mode)
            <option value="{{ $mode->id }}">{{ $mode->name }}</option>
        @endforeach
    </select>
</div>

                                            <!-- <div class="col-md-12 mb-3">
                                                <label>Reference Number</label>
                                                <input type="text" name="reference_no" 
                                                       class="form-control" 
                                                       placeholder="Cheque no, Transaction ID, etc.">
                                            </div> -->

                                            <div class="col-md-12 mb-3">
                                                <label>Remarks</label>
                                                <textarea name="remarks" class="form-control" 
                                                          rows="3" 
                                                          placeholder="Any additional remarks..."></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-check-circle"></i> Process Payment
                                </button>
                                <a href="{{ route('loan.installments', $emi->loan_id) }}" 
                                   class="btn btn-secondary btn-lg">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        const paidAmount = parseFloat(document.querySelector('input[name="paid_amount"]').value);
        const emiTotal = parseFloat({{ $emi->total_emi }});
        
        if (paidAmount < emiTotal) {
            e.preventDefault();
            alert('Payment amount cannot be less than EMI amount: ' + emiTotal.toFixed(2));
            return false;
        }
        
        if (!confirm('Are you sure you want to process this payment?')) {
            e.preventDefault();
            return false;
        }
    });
</script>

@endsection