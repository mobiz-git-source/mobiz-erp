@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>UAE VAT Summary</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> Select Date Range</h5>
                    
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ url('/vat/summary') }}" class="form-inline">
                        <input type="hidden" name="store_id" value="{{ $storeId }}">
                        
                        <div class="form-group mr-3">
                            <label for="from" class="mr-2">From Date:</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="from" 
                                   name="from" 
                                   value="{{ $from }}"
                                   required>
                        </div>
                        
                        <div class="form-group mr-3">
                            <label for="to" class="mr-2">To Date:</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="to" 
                                   name="to" 
                                   value="{{ $to }}"
                                   required>
                        </div>
                        
                  <button type="submit" class="btn btn-success mr-2">
                            <i class="fas fa-filter"></i> Apply Filter
                        </button>
                        
                        <button type="button" class="btn btn-info" id="quickDateRange">
                            <i class="fas fa-bolt"></i> Quick Range
                        </button>
                        
                        <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-m-01').'&to='.date('Y-m-t')) }}" 
                           class="btn btn-outline-primary ml-2">
                            Current Month
                        </a>
                    </form>
                    
                    <!-- Quick Date Range Dropdown -->
                    <div class="mt-2" id="quickRangeOptions" style="display: none;">
                        <div class="btn-group">
                            <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-m-d', strtotime('-7 days')).'&to='.date('Y-m-d')) }}" 
                               class="btn btn-sm btn-outline-secondary">Last 7 Days</a>
                            <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-m-d', strtotime('-30 days')).'&to='.date('Y-m-d')) }}" 
                               class="btn btn-sm btn-outline-secondary">Last 30 Days</a>
                            <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-m-01').'&to='.date('Y-m-t')) }}" 
                               class="btn btn-sm btn-outline-secondary">This Month</a>
                            <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-m-01', strtotime('first day of last month')).'&to='.date('Y-m-t', strtotime('last day of last month')).'&to='.date('Y-m-t')) }}" 
                               class="btn btn-sm btn-outline-secondary">Last Month</a>
                            <a href="{{ url('/vat/summary?store_id='.$storeId.'&from='.date('Y-01-01').'&to='.date('Y-12-31')) }}" 
                               class="btn btn-sm btn-outline-secondary">This Year</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">UAE VAT Summary Report</h4>
                    <small>Period: {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} to {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">VAT Summary - FTA Boxes</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th width="10%">Box #</th>
                                    <th width="50%">Description</th>
                                    <th width="20%">Taxable Amount (AED)</th>
                                    <th width="20%">VAT Amount (AED)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Output VAT Section -->
                                <tr class="table-primary">
                                    <td colspan="4" class="font-weight-bold">Output VAT (Sales)</td>
                                </tr>
                                <tr>
                                    <td>1</td>
                                    <td>Standard Rated Sales & Services</td>
                                    <td class="text-right font-weight-bold">{{ number_format($outputTaxable,$currencyDecimals?? 2) }}</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>
                                        <a href="{{ url('/vat/sales-details?store_id='.$storeId.'&from='.$from.'&to='.$to) }}" 
                                           class="text-primary font-weight-bold">
                                            <i class="fas fa-external-link-alt"></i> Output VAT
                                        </a>
                                    </td>
                                    <td></td>
                                    <td class="text-right font-weight-bold text-primary">{{ number_format($outputVat,$currencyDecimals?? 2) }}</td>
                                </tr>
                                
                                <!-- Input VAT Section -->
                                <tr class="table-success">
                                    <td colspan="4" class="font-weight-bold">Input VAT (Purchases)</td>
                                </tr>
                                <tr>
                                    <td>9</td>
                                    <td>Standard Rated Purchases & Expenses</td>
                                    <td class="text-right font-weight-bold">{{ number_format($inputTaxable,$currencyDecimals?? 2) }}</td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>10</td>
                                    <td>
                                        <a href="{{ url('/vat/purchase-details?store_id='.$storeId.'&from='.$from.'&to='.$to) }}" 
                                           class="text-success font-weight-bold">
                                            <i class="fas fa-external-link-alt"></i> Input VAT
                                        </a>
                                    </td>
                                    <td></td>
                                    <td class="text-right font-weight-bold text-success">{{ number_format($inputVat,$currencyDecimals?? 2) }}</td>
                                </tr>
                                
                                <!-- Net VAT Section -->
                                <tr class="table-warning font-weight-bold">
                                    <td colspan="3" class="text-right">Net VAT Payable / (Refundable)</td>
                                    <td class="text-right {{ $netVat >= 0 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format($netVat,$currencyDecimals?? 2) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Quick Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="info-box bg-light">
                                <span class="info-box-icon bg-primary"><i class="fas fa-chart-line"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Sales (Taxable)</span>
                                    <span class="info-box-number">{{ number_format($sales->taxable ?? 0,$currencyDecimals?? 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="info-box bg-light">
                                <span class="info-box-icon bg-success"><i class="fas fa-shopping-cart"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Purchases (Taxable)</span>
                                    <span class="info-box-number">{{ number_format($purchase->taxable ?? 0,$currencyDecimals?? 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <div class="info-box bg-light">
                                <span class="info-box-icon {{ $netVat >= 0 ? 'bg-danger' : 'bg-success' }}">
                                    <i class="fas fa-balance-scale"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Net VAT {{ $netVat >= 0 ? 'Payable' : 'Refundable' }}</span>
                                    <span class="info-box-number {{ $netVat >= 0 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format(abs($netVat),$currencyDecimals?? 2) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Export Options</h5>
                </div>
                <div class="card-body text-center">
                    <a href="{{ url('/vat/summary/export?store_id='.$storeId.'&from='.$from.'&to='.$to.'&format=excel') }}" 
                       class="btn btn-success btn-lg btn-block mb-2">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                    <a href="{{ url('/vat/summary/export?store_id='.$storeId.'&from='.$from.'&to='.$to.'&format=pdf') }}" 
                       class="btn btn-danger btn-lg btn-block">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </a>
                    <hr>
                    <!-- <a href="{{ url('/vat/debug?store_id='.$storeId.'&from='.$from.'&to='.$to) }}" 
                       class="btn btn-warning btn-sm">
                        <i class="fas fa-bug"></i> Debug Data
                    </a> -->
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Breakdown -->
    <!-- <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Sales Breakdown</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center">
                                <h4 class="mb-1">{{ number_format($sales->taxable ?? 0, 2) }}</h4>
                                <p class="mb-0">Gross Sales</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center">
                                <h4 class="mb-1">{{ number_format($sales->vat ?? 0, 2) }}</h4>
                                <p class="mb-0">Output VAT</p>
                            </div>
                        </div>
                    </div>
                    @if(($salesReturn->taxable ?? 0) > 0)
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center border-left-danger">
                                <h4 class="mb-1 text-danger">({{ number_format($salesReturn->taxable ?? 0, 2) }})</h4>
                                <p class="mb-0">Sales Returns</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center border-left-danger">
                                <h4 class="mb-1 text-danger">({{ number_format($salesReturn->vat ?? 0, 2) }})</h4>
                                <p class="mb-0">VAT on Returns</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Purchase Breakdown</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center">
                                <h4 class="mb-1">{{ number_format($purchase->taxable ?? 0, 2) }}</h4>
                                <p class="mb-0">Gross Purchases</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center">
                                <h4 class="mb-1">{{ number_format($purchase->vat ?? 0, 2) }}</h4>
                                <p class="mb-0">Input VAT</p>
                            </div>
                        </div>
                    </div>
                    @if(($purchaseReturn->taxable ?? 0) > 0)
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center border-left-success">
                                <h4 class="mb-1 text-success">({{ number_format($purchaseReturn->taxable ?? 0, 2) }})</h4>
                                <p class="mb-0">Purchase Returns</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small-box bg-light p-3 text-center border-left-success">
                                <h4 class="mb-1 text-success">({{ number_format($purchaseReturn->vat ?? 0, 2) }})</h4>
                                <p class="mb-0">VAT on Returns</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div> -->
            </div>
        </div>
    </div>
</div>
    </div>
  </div>
</div>

<style>
.info-box {
    box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
    border-radius: .25rem;
    background: #fff;
    display: flex;
    margin-bottom: 1rem;
    min-height: 80px;
    padding: .5rem;
    position: relative;
}
.info-box .info-box-icon {
    border-radius: .25rem;
    align-items: center;
    display: flex;
    font-size: 1.875rem;
    justify-content: center;
    text-align: center;
    width: 70px;
}
.info-box .info-box-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    line-height: 1.8;
    flex: 1;
    padding: 0 10px;
}
.info-box .info-box-text {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    text-transform: uppercase;
    font-weight: bold;
    font-size: 14px;
}
.info-box .info-box-number {
    display: block;
    font-weight: bold;
    font-size: 18px;
}
.small-box {
    border-radius: .25rem;
    box-shadow: 0 0 1px rgba(0,0,0,.125);
    border-left: 4px solid #007bff;
}
.border-left-danger {
    border-left-color: #dc3545 !important;
}
.border-left-success {
    border-left-color: #28a745 !important;
}
.table th {
    border-top: none;
}
</style>
<style>
.date-filter-card {
    background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
    color: white;
}
.date-range-badge {
    background: rgba(255,255,255,0.2);
    border-radius: 20px;
    padding: 5px 15px;
    font-size: 14px;
}
.quick-range-btn {
    position: relative;
    overflow: hidden;
}
.quick-range-btn:hover {
    transform: translateY(-2px);
    transition: all 0.3s ease;
}
.date-input-wrapper {
    position: relative;
}
.date-input-wrapper .form-control {
    padding-left: 40px;
}
.date-input-wrapper:before {
    content: '\f073';
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    z-index: 10;
}
.period-badge {
    font-size: 12px;
    padding: 5px 10px;
    margin-left: 10px;
}
</style>
@endsection
@section('script')
<script>
$(document).ready(function() {
    // Set max date for "to" field to today
    $('#to').attr('max', new Date().toISOString().split('T')[0]);
    
    // Quick date range toggle
    $('#quickDateRange').click(function() {
        $('#quickRangeOptions').toggle();
    });
    
    // Validate date range
    $('form').submit(function(e) {
        const fromDate = new Date($('#from').val());
        const toDate = new Date($('#to').val());
        
        if (fromDate > toDate) {
            alert('From date cannot be later than To date');
            e.preventDefault();
            return false;
        }
        
        // Calculate difference in days
        const diffTime = Math.abs(toDate - fromDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays > 365) {
            if (!confirm('You have selected more than 1 year period. Continue?')) {
                e.preventDefault();
                return false;
            }
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set default date values if not set
    const fromInput = document.getElementById('from');
    const toInput = document.getElementById('to');
    
    if (fromInput && !fromInput.value) {
        fromInput.value = new Date().toISOString().split('T')[0];
    }
    
    if (toInput && !toInput.value) {
        toInput.value = new Date().toISOString().split('T')[0];
    }
    
    // Set max date to today
    if (toInput) {
        toInput.max = new Date().toISOString().split('T')[0];
    }
    
    // Calculate and show selected period
    const calculatePeriod = () => {
        if (fromInput && toInput && fromInput.value && toInput.value) {
            const fromDate = new Date(fromInput.value);
            const toDate = new Date(toInput.value);
            const diffTime = Math.abs(toDate - fromDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            
            // Update period display
            const periodDisplay = document.getElementById('periodDisplay');
            if (periodDisplay) {
                periodDisplay.textContent = `${diffDays} days selected`;
            }
        }
    };
    
    // Recalculate on date change
    if (fromInput && toInput) {
        fromInput.addEventListener('change', calculatePeriod);
        toInput.addEventListener('change', calculatePeriod);
    }
    
    // Initialize calculation
    calculatePeriod();
});
</script>
@endsection