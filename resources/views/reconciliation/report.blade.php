@extends('layouts.layout')

@section('title', 'Bank Reconciliation Report')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bank Reconciliation Report</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    <div class="card">
        <div class="card-header">
            
            <div class="card-tools">
                @if(request()->has('bank_account_id') && request()->has('from_date'))
                    <a href="{{ route('reconciliation.export-report', request()->all()) }}" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Export to CSV
                    </a>
                @endif
                <!-- <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button> -->
            </div>
        </div>
        
        <div class="card-body">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('reconciliation.report') }}" class="mb-4">
                <div class="row mz-filters">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="bank_account_id">Bank Account *</label>
                            <select name="bank_account_id" id="bank_account_id" class="form-control select2" required>
                                <option value="">Select Bank Account</option>
                                @foreach($bankAccounts as $account)
                                    <option value="{{ $account->id }}" {{ $bankAccountId == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }} 
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="from_date">From Date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control" 
                                   value="{{ $fromDate ?? '' }}">
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="to_date">To Date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control" 
                                   value="{{ $toDate ?? '' }}">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="status"> Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All</option>
                                <option value="reconciled" {{ $status == 'reconciled' ? 'selected' : '' }}>Reconciled</option>
                                <option value="unreconciled" {{ $status == 'unreconciled' ? 'selected' : '' }}>Unreconciled</option>
                                <!-- <option value="partial" {{ $status == 'partial' ? 'selected' : '' }}>Partially Reconciled</option> -->
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-search"></i> Generate Report
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Summary Cards -->
            @if(isset($summary) && !empty($summary))
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>{{ $summary['total_count'] ?? 0 }}</h3>
                            <p>Total Transactions</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>{{ $summary['reconciled_count'] ?? 0 }}</h3>
                            <p>Reconciled</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3>{{ $summary['unreconciled_count'] ?? 0 }}</h3>
                            <p>Unreconciled</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
                
               
                </div>
            </div>
            
            <!-- Amount Summary -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">Debit Summary (Deposits)</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-bordered">
                                <tr>
                                    <th>Total Debits:</th>
                                    <td class="text-right">{{ number_format($summary['total_debit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                                <tr class="text-success">
                                    <th>Reconciled Debits:</th>
                                    <td class="text-right">{{ number_format($summary['reconciled_debit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                                <tr class="text-danger">
                                    <th>Unreconciled Debits:</th>
                                    <td class="text-right">{{ number_format($summary['unreconciled_debit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">Credit Summary (Withdrawals)</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-bordered">
                                <tr>
                                    <th>Total Credits:</th>
                                    <td class="text-right">{{ number_format($summary['total_credit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                                <tr class="text-success">
                                    <th>Reconciled Credits:</th>
                                    <td class="text-right">{{ number_format($summary['reconciled_credit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                                <tr class="text-danger">
                                    <th>Unreconciled Credits:</th>
                                    <td class="text-right">{{ number_format($summary['unreconciled_credit'] ?? 0,  $currencyDecimals) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif
            
            <!-- Transactions Table -->
            @if(isset($transactions) && $transactions->count() > 0)
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                             <th>Reference No</th>
                            <th>Description</th>
                            <th>Debit (DR)</th>
                            <th>Credit (CR)</th>
                            <th>Reconciled Amount</th>
                            <th>Status</th>
                           
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $transaction)
                        <tr>
                            <td>{{ Carbon\Carbon::parse($transaction->date)->format('d-m-Y') }}</td>
                           <td>{{ $transaction->reference_no ?? '' }}</td>
                            <td>{{ $transaction->description ?? $transaction->narration ?? '' }}</td>
                            <td class="text-right">
                                @if($transaction->dr > 0)
                                    {{ number_format($transaction->dr,  $currencyDecimals) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right">
                                @if($transaction->cr > 0)
                                    {{ number_format($transaction->cr, $currencyDecimals) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right">
                                {{ number_format($transaction->reconciled_amount ?? 0,  $currencyDecimals) }}
                            </td>
                            <td>
                                @php
                                    $statusClass = [
                                        'reconciled' => 'success',
                                        'unreconciled' => 'danger',
                                        'partial' => 'warning'
                                    ][$transaction->reconcile_status ?? 'unreconciled'] ?? 'secondary';
                                @endphp
                                <span class="badge badge-{{ $statusClass }}">
                                    {{ ucfirst($transaction->reconcile_status ?? 'Unreconciled') }}
                                </span>
                            </td>
                            
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="3" class="text-right">Totals:</td>
                            <td class="text-right">{{ number_format($transactions->sum('dr'),$currencyDecimals) }}</td>
                            <td class="text-right">{{ number_format($transactions->sum('cr'), $currencyDecimals) }}</td>
                            <td class="text-right">{{ number_format($transactions->sum('reconciled_amount'), $currencyDecimals) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
           
            @elseif(request()->has('bank_account_id') && request()->has('from_date'))
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> No transactions found for the selected criteria.
            </div>
            @endif
        </div>
    </div>
    </div>
  </div>
</div>
</div>

<style>
@media print {
    .card-tools, form, .small-box, .btn, .pagination {
        display: none !important;
    }
    .card {
        border: none !important;
    }
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize select2 for better dropdown
    $('.select2').select2({
        theme: 'bootstrap4',
        placeholder: 'Select Bank Account',
        allowClear: true
    });
    
    // Validate form before submit
    $('form').on('submit', function(e) {
        var bankAccount = $('#bank_account_id').val();
        if (!bankAccount) {
            e.preventDefault();
            alert('Please select a bank account');
            return false;
        }
    });
});
</script>
@endpush