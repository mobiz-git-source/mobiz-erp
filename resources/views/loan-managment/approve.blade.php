@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .form-control {
        font-size: 14px;
        background-color: #f8f9fa;
    }
    .tab-content {
        border: 1px solid #dee2e6;
        border-top: none;
        padding: 15px;
    }
    .nav-tabs .nav-link.active {
        background-color: #fff;
        border-bottom-color: #fff;
    }
    .table-total-row {
        font-weight: bold;
        background-color: #f8f9fa;
    }
    .approve-btn {
        background-color: #28a745;
        border-color: #28a745;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Approve Loan</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('loan.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif
                    
                    <div class="col-12 col-md-12 col-sm-12 col-xs-12 heading" style="text-align:end;">
                        
                    </div>

                    <form id="loanApproveForm" action="{{ route('loan.approve-store', $loan->id) }}" method="POST">
                        @csrf
                        @method('PUT')
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label>Loan ID</label>
                                <input type="text" name="invoice_no" class="form-control" value="{{ $loan->invoice_no }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Date</label>
                                <input type="date" name="date" class="form-control" value="{{ $loan->date }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Loan Type</label>
                                <input type="text" class="form-control" value="{{ $loan->loan_type }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Borrower / Lender</label>
                                @if($loan->loan_type === 'Personal' && $loan->employee)
                                    <input type="text" class="form-control" value="{{ $loan->employee->name }}" readonly>
                                @elseif($loan->loan_type === 'Business' && $loan->bank)
                                    <input type="text" class="form-control" value="{{ $loan->bank->bank_name }}" readonly>
                                @else
                                    <input type="text" class="form-control" value="{{ $loan->borrower_lender }}" readonly>
                                @endif
                            </div>
                            
                            @if($loan->loan_type !== 'Personal')
                            <div class="col-md-3 mb-3">
                                <label>Interest Expense GL</label>
                                <input type="text" class="form-control" value="{{ $loan->interestExpenseAccount->Code ?? '' }} - {{ $loan->interestExpenseAccount->name ?? 'N/A' }}" readonly>
                            </div>
                             <div class="col-md-3 mb-3">
                                <label>Insurance Expense GL</label>
                                <input type="text" class="form-control" value="{{ $loan->insurance->Code ?? '' }} - {{ $loan->insurance->name ?? 'N/A' }}" readonly>
                            </div>
                            @endif
                            
                            <div class="col-md-3 mb-3">
                                <label>Loan  GL</label>
                                <input type="text" class="form-control" value="{{ $loan->loanLiabilityAccount->Code ?? '' }} - {{ $loan->loanLiabilityAccount->name ?? 'N/A' }}" readonly>
                            </div>
 
                            <div class="col-md-3 mb-3">
                                <label>Principal</label>
                                <input type="number" class="form-control" value="{{ $loan->principal }}" readonly>
                            </div>

                            @if($loan->loan_type !== 'Personal')
                            <div class="col-md-3 mb-3">
                                <label>Interest</label>
                                <input type="number" class="form-control" value="{{ $loan->interest }}" readonly>
                            </div>
                            @endif
                            
                            <div class="col-md-3 mb-3">
                                <label>Installment Amount</label>
                                <input type="number" class="form-control" value="{{ $loan->principal + $loan->interest }}" readonly>
                            </div>

                            @if($loan->loan_type !== 'Personal')
                            <div class="col-md-3 mb-3">
                                <label>Charges and Fee</label>
                                <input type="number" class="form-control" value="{{ $loan->charges_fee }}" readonly>
                            </div>
                            @endif

                            <div class="col-md-3 mb-3">
                                <label>Total</label>
                                <input type="number" class="form-control" value="{{ $loan->total }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Paid</label>
                                <input type="number" class="form-control" value="{{ $loan->paid }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Outstanding</label>
                                <input type="number" class="form-control" value="{{ $loan->outstanding }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Current Status</label>
                                <input type="text" class="form-control" value="{{ $loan->status }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Loan Nature</label>
                                <input type="text" class="form-control" value="{{ ucfirst($loan->loan_nature) }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Repayment Term</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" value="{{ $loan->repayment_term }}" readonly>
                                    <span class="input-group-text">months</span>
                                </div>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Repayment Method</label>
                                <input type="text" class="form-control" value="{{ $loan->repayment_method }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Start Date</label>
                                <input type="date" class="form-control" value="{{ $loan->start_date }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>End Date</label>
                                <input type="date" class="form-control" value="{{ $loan->end_date }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Next EMI</label>
                                <input type="date" class="form-control" value="{{ $loan->next_emi }}" readonly>
                            </div>
                                <div class="col-md-9 mb-3">
                                <label>Narration</label>
                                <input type="test" name="narration" id="narration" class="form-control" value="{{ $loan->narration }}" readonly >
                            </div>
                        </div>

                        <!-- Tabs -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <ul class="nav nav-tabs" id="loanTab" role="tablist">
                                    @if($loan->loan_type !== 'Personal')
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="charges-fee-tab" data-bs-toggle="tab" data-bs-target="#charges-fee" type="button" role="tab">Charges and Fee</button>
                                    </li>
                                    @endif
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link {{ $loan->loan_type === 'Personal' ? 'active' : '' }}" id="emi-details-tab" data-bs-toggle="tab" data-bs-target="#emi-details" type="button" role="tab">Schedule</button>
                                    </li>
                                </ul>

                                <div class="tab-content" id="loanTabContent">
                                    @if($loan->loan_type !== 'Personal')
                                    <!-- Charges and Fee -->
                                    <div class="tab-pane fade show active p-3" id="charges-fee" role="tabpanel">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Charges and Fee</th>
                                                    <th>Amount</th>
                                                    <th>Payment Mode</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($loan->chargefees ?? [] as $charge)
                                                <tr>
                                                    <td>{{ $charge->charges_name ?? 'N/A' }}</td>
                                                    <td>{{ number_format($charge->amount, $currencyDecimals ??2) }}</td>
                                                    <td>{{ $charge->payment_mode ?? 'N/A' }}</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="3" class="text-center">No charges found</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td><strong>Total</strong></td>
                                                    <td colspan="2"><strong>{{ number_format($loan->charges_fee,$currencyDecimals ?? 2) }}</strong></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                    @endif

                                    <!-- EMI Details -->
                                    <div class="tab-pane fade {{ $loan->loan_type === 'Personal' ? 'show active' : '' }} p-3" id="emi-details" role="tabpanel">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>EMI No</th>
                                                    <th>Date</th>
                                                    <th>Principal</th>
                                                    <th>Interest</th>
                                                    <th>Installment Amount</th>
                                                    <th>Insurance Premium</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($loan->emiDetails ?? [] as $emi)
                                                <tr>
                                                    <td>{{ $emi->emi_no }}</td>
                                                 <td>{{ \Carbon\Carbon::parse($emi->due_date)->format('d-m-Y') }}</td>

                                                    <td>{{ number_format($emi->principal,$currencyDecimals ?? 2) }}</td>
                                                    <td>{{ number_format($emi->interest,$currencyDecimals ?? 2) }}</td>
                                                    <td>{{ number_format($emi->total_emi, $currencyDecimals ??2) }}</td>
                                                    <td>{{ number_format($emi->insurance, $currencyDecimals ??2) }}</td>
                                                    <td>{{ $emi->status }}</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="7" class="text-center">No EMI schedule found</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-total-row">
                                                    <td colspan="2"><strong>Total</strong></td>
                                                    <td><strong>{{ number_format(($loan->emiDetails ?? collect())->sum('principal'),$currencyDecimals ?? 2) }}</strong></td>
                                                    <td><strong>{{ number_format(($loan->emiDetails ?? collect())->sum('interest'),$currencyDecimals ?? 2) }}</strong></td>
                                                    <td><strong>{{ number_format(($loan->emiDetails ?? collect())->sum('total_emi'),$currencyDecimals ?? 2) }}</strong></td>
                                                    <td><strong>{{ number_format(($loan->emiDetails ?? collect())->sum('insurance'), $currencyDecimals ??2) }}</strong></td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <br>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <strong>Note:</strong> 
                                    @if($loan->loan_nature === 'new')
                                        This is a <strong>new loan</strong>. Account posting will be performed upon approval.
                                    @else
                                        This is an <strong>existing loan</strong>. No account posting will be performed.
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 text-end">
                                <a href="{{ route('loan.index') }}" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-success approve-btn">
                                    Approve Loan <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.getElementById('loanApproveForm').addEventListener('submit', function(e) {
        if (!confirm('Are you sure you want to approve this loan? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
</script>

@endsection