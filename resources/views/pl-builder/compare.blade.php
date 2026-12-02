@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Profit & Loss - Multi Month Comparison</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        <div class="card-header bg-primary text-white">
            <h3 class="mb-0">Profit & Loss - Multi Month Comparison</h3>
        </div>
        
        <div class="card-body">
            <form id="compareForm" action="{{ route('pl.report.compare') }}" method="POST">
                @csrf
                
                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Select Months to Compare</label>
                        <p class="text-muted">Select at least 2 months for comparison</p>
                    </div>
                    
                    <div class="col-md-12">
                        <div id="monthsContainer">
                            <!-- Dynamic month inputs will be added here -->
                        </div>
                        
                        <div class="mt-3">
                            <button type="button" id="addMonth" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-plus"></i> Add Another Month
                            </button>
                            <button type="button" id="removeMonth" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-minus"></i> Remove Last Month
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-chart-bar"></i> Generate Comparison Report
                        </button>
                        <a href="{{ route('pl.report.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Single Report
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- Recent Comparisons -->
            @if(isset($recentComparisons) && $recentComparisons->count() > 0)
            <div class="mt-5">
                <h5 class="mb-3">Recent Comparisons</h5>
                <div class="list-group">
                    @foreach($recentComparisons as $comparison)
                    <a href="{{ route('pl.report.compare.view', ['months' => json_decode($comparison->months, true)]) }}" 
                       class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1">Comparison {{ $loop->iteration }}</h6>
                            <small>{{ $comparison->created_at->diffForHumans() }}</small>
                        </div>
                        <p class="mb-1">
                            @foreach(json_decode($comparison->months, true) as $month)
                                <span class="badge bg-info">{{ \Carbon\Carbon::parse($month)->format('M Y') }}</span>
                            @endforeach
                        </p>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
     </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const monthsContainer = document.getElementById('monthsContainer');
    let monthCount = 0;
    
    // Default: Start with 3 months (current month and 2 previous)
    const defaultMonths = 3;
    
    // Function to create month input
    function createMonthInput(index) {
        const today = new Date();
        const month = new Date(today.getFullYear(), today.getMonth() - index, 1);
        const yearMonth = month.toISOString().slice(0, 7);
        
        const inputId = `month_${index}`;
        
        const html = `
            <div class="row mb-2 month-input" id="month_input_${index}">
                <div class="col-md-8">
                    <label for="${inputId}" class="form-label">Month ${index + 1}</label>
                    <input type="month" 
                           id="${inputId}"
                           name="months[]" 
                           class="form-control" 
                           value="${yearMonth}"
                           required
                           max="${new Date().toISOString().slice(0, 7)}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-text">
                        ${new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(month)}
                    </div>
                </div>
            </div>
        `;
        
        return html;
    }
    
    // Initialize with default months
    function initializeMonths() {
        monthsContainer.innerHTML = '';
        for (let i = 0; i < defaultMonths; i++) {
            monthsContainer.innerHTML += createMonthInput(i);
            monthCount++;
        }
    }
    
    // Add month button
    document.getElementById('addMonth').addEventListener('click', function() {
        if (monthCount >= 12) {
            alert('Maximum 12 months allowed');
            return;
        }
        
        monthsContainer.innerHTML += createMonthInput(monthCount);
        monthCount++;
    });
    
    // Remove month button
    document.getElementById('removeMonth').addEventListener('click', function() {
        if (monthCount <= 2) {
            alert('At least 2 months are required');
            return;
        }
        
        const lastInput = document.getElementById(`month_input_${monthCount - 1}`);
        if (lastInput) {
            lastInput.remove();
            monthCount--;
        }
    });
    
    // Form validation
    document.getElementById('compareForm').addEventListener('submit', function(e) {
        const monthInputs = document.querySelectorAll('input[name="months[]"]');
        const values = Array.from(monthInputs).map(input => input.value);
        
        // Check for duplicates
        const uniqueValues = [...new Set(values)];
        if (uniqueValues.length !== values.length) {
            e.preventDefault();
            alert('Duplicate months detected. Please select unique months.');
            return;
        }
        
        // Check for chronological order (optional)
        const sortedValues = [...values].sort();
        if (JSON.stringify(values) !== JSON.stringify(sortedValues)) {
            if (!confirm('Months are not in chronological order. Continue anyway?')) {
                e.preventDefault();
            }
        }
    });
    
    // Initialize
    initializeMonths();
});
</script>

<style>
.month-input {
    padding: 10px;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    background-color: #f8f9fa;
}

.month-input:hover {
    background-color: #e9ecef;
}
</style>
@endsection