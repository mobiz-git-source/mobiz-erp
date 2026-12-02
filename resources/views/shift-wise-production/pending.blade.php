@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Shift-wise Pending Productions</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    <!-- Date Range Filter -->
                  <form method="GET" href="{{ url('pending-shift-wise-production') }}">
    <div class="row mt-3 mb-3 mz-filters">

        <div class="col-md-3">
            <div class="form-group">
                <label><strong>From Date:</strong></label>
                <input type="date"
                       name="from_date"
                       class="form-control"
                       value="{{ $from_date }}">
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-group">
                <label><strong>To Date:</strong></label>
                <input type="date"
                       name="to_date"
                       class="form-control"
                       value="{{ $to_date }}">
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-group">
                <label><strong>Shift:</strong></label>

                <select name="shift_id" class="form-control">
                    <option value="">All Shifts</option>

                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}"
                            {{ $shift_id == $shift->id ? 'selected' : '' }}>
                            {{ $shift->name }}
                        </option>
                    @endforeach

                </select>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-group">
                <label>&nbsp;</label>

                <div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="mdi mdi-magnify"></i> Filter
                    </button>

                    <a href="{{ url('pending-shift-wise-production') }}"
                       class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-refresh"></i> Reset
                    </a>
                </div>
            </div>
        </div>

    </div>
</form>

                    @if(session('failed_productions'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Failed Productions!</strong>
                            <div class="mt-2">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Production No</th>
                                            <th>Product Name</th>
                                            <th>Error Message</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach(session('failed_productions') as $failed)
                                        <tr>
                                            <td>{{ $failed['production_no'] }}</td>
                                            <td>{{ $failed['product_name'] }}</td>
                                            <td class="text-danger">{{ $failed['error'] }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <strong>Warning!</strong> {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    <br>
                    
                    <!-- Main Table -->
                    <div class="table-responsive">
                        <table class="table " id="pendingProductionsTable">
                            <thead style="background-color: #f8f9fa;">
                                <tr>
                                    <th>Date</th>
                                    <th>Shift</th>
                                    <th>Pending Count</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="productionsTableBody">
                                @if(isset($shiftsWithPending) && count($shiftsWithPending))
                                    @php
                                        // Group productions by date and shift
                                        $groupedData = [];
                                        foreach($shiftsWithPending as $shift) {
                                            foreach($shift->productions as $production) {
                                                $date = $production->in_date ? date('Y-m-d', strtotime($production->in_date)) : 'No Date';
                                                $shiftId = $shift->shift_id;
                                                $shiftName = $shift->shift_name;
                                                
                                                if (!isset($groupedData[$date])) {
                                                    $groupedData[$date] = [];
                                                }
                                                
                                                if (!isset($groupedData[$date][$shiftId])) {
                                                    $groupedData[$date][$shiftId] = [
                                                        'shift_name' => $shiftName,
                                                        'shift_id' => $shiftId,
                                                        'productions' => [],
                                                        'count' => 0
                                                    ];
                                                }
                                                
                                                $groupedData[$date][$shiftId]['productions'][] = $production;
                                                $groupedData[$date][$shiftId]['count']++;
                                            }
                                        }
                                        
                                        // Sort dates in descending order (newest first)
                                        ksort($groupedData);
                                        $groupedData = array_reverse($groupedData);
                                    @endphp
                                    
                                    @foreach($groupedData as $date => $shifts)
                                        @foreach($shifts as $shiftId => $shiftData)
                                            <tr class="main-row" data-date="{{ $date }}" data-shift-id="{{ $shiftId }}">
                                                <td style="vertical-align: middle;">
                                                    {{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}
                                                </td>
                                                <td style="vertical-align: middle;">
                                                    <span class="badge" style="background-color: #667eea; color: white; padding: 5px 10px;">
                                                        {{ $shiftData['shift_name'] }}
                                                    </span>
                                                </td>
                                                <td style="vertical-align: middle;">
                                                    <span class="badge" style="background-color: #ffc107; color: #212529; padding: 8px 12px; font-size: 14px;">
                                                        <i class="mdi mdi-alert-circle"></i> {{ $shiftData['count'] }} Pending
                                                    </span>
                                                </td>
                                                <td style="vertical-align: middle;">
                                                    <button class="btn btn-sm btn-info toggle-details" data-date="{{ $date }}" data-shift-id="{{ $shiftId }}" style="margin-right: 5px;">
                                                        <i class="mdi mdi-chevron-down"></i> Expand
                                                    </button>
                                                    <!-- <form action="{{ route('production.shift.confirm', ['shiftId' => $shiftId, 'date' => $date]) }}" 
                                                          method="POST" 
                                                          class="confirm-date-form d-inline"
                                                          onsubmit="return confirmDateShift('{{ $shiftData['shift_name'] }}', '{{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}', {{ $shiftData['count'] }});">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="mdi mdi-check-circle"></i> Confirm
                                                        </button>
                                                    </form> -->
                                                </td>
                                            </tr>
                                            <tr class="details-row" id="details-{{ $shiftId }}-{{ str_replace('-', '', $date) }}" style="display: none;">
                                                <td colspan="4" style="padding: 0;">
                                                    <div class="details-container" style="padding: 20px; background-color: #f8f9fa;">
                                                       <div class="d-flex justify-content-between align-items-center mb-3">

    <h6 class="mb-0">
        <i class="mdi mdi-calendar"></i>
        Production Details for
        {{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}
        - {{ $shiftData['shift_name'] }} Shift
    </h6>

    <form action="{{ route('production.shift.confirm', ['shiftId' => $shiftId, 'date' => $date]) }}" 
          method="POST" 
          class="confirm-date-form"
          onsubmit="return confirmDateShift('{{ $shiftData['shift_name'] }}', '{{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}', {{ $shiftData['count'] }});">

        @csrf

        <button type="submit" class="btn btn-sm btn-success">
            <i class="mdi mdi-check-circle"></i> Confirm
        </button>

    </form>

</div>
                                                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                                            <table class="table table-sm table-bordered" style="background-color: white;">
                                                                <thead style="background-color: #e9ecef; position: sticky; top: 0;">
                                                                    <tr>
                                                                        <th>Production No</th>
                                                                        <th>Product Name</th>
                                                                        <th>Unit</th>
                                                                        <th style="text-align: right">Quantity</th>
                                                                        <th>Work Center</th>
                                                                        <th>Location</th>
                                                                        <th>Created Date</th>
                                                                        <th>Action</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($shiftData['productions'] as $production)
                                                                    <tr>
                                                                        <td>{{ $production->invoice_no }}</td>
                                                                        <td>
                                                                            @foreach($production->products as $product)
                                                                                {{ $product->name }}
                                                                            @endforeach
                                                                        </td>
                                                                        <td>{{ $production->unitData->name ?? 'N/A' }}</td>
                                                                        <td style="text-align: right">{{ number_format($production->quantity, 3) }}</td>
                                                                        <td>{{ $production->workCenters->name ?? 'N/A' }}</td>
                                                                        <td>
                                                                            @foreach($production->warehouse as $warehouse)
                                                                                {{ $warehouse->name }}
                                                                            @endforeach
                                                                        </td>
                                                                        <td>{{ $production->created_at->format('Y-m-d') }}</td>
                                                                        <td>
                                                                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('production.edit', $production->id) }}">
                                                                                <i class="fa fa-edit"></i> Edit
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center">
                                            <div class="alert alert-info text-center mb-0">
                                                <i class="mdi mdi-information"></i> No pending productions found.
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.table th {
    font-weight: 600;
    font-size: 14px;
}

.table td {
    vertical-align: middle;
    font-size: 13px;
}

.main-row {
    transition: all 0.2s ease;
}

.main-row:hover {
    background-color: #f5f5f5;
    cursor: pointer;
}

.details-container {
    border-top: 2px solid #667eea;
    border-bottom: 1px solid #dee2e6;
}

.btn-minier {
    padding: 4px 8px;
    font-size: 12px;
    line-height: 1.5;
    border-radius: 3px;
}

.btn-edit {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #212529;
}

.btn-edit:hover {
    background-color: #e0a800;
    border-color: #d39e00;
    color: #212529;
}

.btn-info {
    background-color: #17a2b8;
    border-color: #17a2b8;
    color: white;
}

.btn-info:hover {
    background-color: #138496;
    border-color: #117a8b;
}

.btn-success {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-success:hover {
    background-color: #218838;
    border-color: #1e7e34;
}

/* Animation for details row */
.details-row {
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

/* Custom scrollbar */
.table-responsive::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #555;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

#fromDateFilter, #toDateFilter {
    border-radius: 5px;
    border: 1px solid #ced4da;
}

#resetFilters {
    margin-top: 8px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Toggle details functionality
    const toggleButtons = document.querySelectorAll('.toggle-details');
    
    function toggleDetails(date, shiftId, button) {
        const detailsRowId = `details-${shiftId}-${date.replace(/-/g, '')}`;
        const detailsRow = document.getElementById(detailsRowId);
        
        if (!detailsRow) return;
        
        if (detailsRow.style.display === 'none') {
            detailsRow.style.display = 'table-row';
            if (button) {
                button.innerHTML = '<i class="mdi mdi-chevron-up"></i> Collapse';
                button.classList.remove('btn-info');
                button.classList.add('btn-secondary');
            }
            // Scroll to details smoothly
            setTimeout(() => {
                detailsRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        } else {
            detailsRow.style.display = 'none';
            if (button) {
                button.innerHTML = '<i class="mdi mdi-chevron-down"></i> Expand';
                button.classList.remove('btn-secondary');
                button.classList.add('btn-info');
            }
        }
    }
    
    // Add click event to toggle buttons
    toggleButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            const date = this.getAttribute('data-date');
            const shiftId = this.getAttribute('data-shift-id');
            toggleDetails(date, shiftId, this);
        });
    });
    
    // Make main row clickable to toggle details
    const mainRows = document.querySelectorAll('.main-row');
    mainRows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't toggle if clicking on button or form
            if (e.target.closest('.toggle-details') || e.target.closest('.confirm-date-form') || e.target.closest('form')) {
                return;
            }
            const date = this.getAttribute('data-date');
            const shiftId = this.getAttribute('data-shift-id');
            const button = this.querySelector('.toggle-details');
            if (button) {
                toggleDetails(date, shiftId, button);
            }
        });
    });
    
    // Date filter functionality
    const fromDateInput = document.getElementById('fromDateFilter');
    const toDateInput = document.getElementById('toDateFilter');
    const resetBtn = document.getElementById('resetFilters');
    
    function filterByDateRange() {
        const fromDate = fromDateInput.value;
        const toDate = toDateInput.value;
        const allRows = document.querySelectorAll('.main-row');
        
        allRows.forEach(row => {
            const rowDate = row.getAttribute('data-date');
            let showRow = true;
            
            if (fromDate && rowDate < fromDate) {
                showRow = false;
            }
            
            if (toDate && rowDate > toDate) {
                showRow = false;
            }
            
            if (showRow) {
                row.style.display = '';
                // Also hide the corresponding details row when filtering
                const shiftId = row.getAttribute('data-shift-id');
                const date = row.getAttribute('data-date');
                const detailsRowId = `details-${shiftId}-${date.replace(/-/g, '')}`;
                const detailsRow = document.getElementById(detailsRowId);
                if (detailsRow && detailsRow.style.display === 'table-row') {
                    detailsRow.style.display = 'none';
                    const button = row.querySelector('.toggle-details');
                    if (button) {
                        button.innerHTML = '<i class="mdi mdi-chevron-down"></i> Expand';
                        button.classList.remove('btn-secondary');
                        button.classList.add('btn-info');
                    }
                }
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    if (fromDateInput && toDateInput) {
        fromDateInput.addEventListener('change', filterByDateRange);
        toDateInput.addEventListener('change', filterByDateRange);
    }
    
    // Reset filters
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (fromDateInput) fromDateInput.value = '';
            if (toDateInput) toDateInput.value = '';
            filterByDateRange();
        });
    }
    
    // Add loading state to confirm buttons
    const confirmForms = document.querySelectorAll('.confirm-date-form');
    confirmForms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Confirming...';
                submitBtn.disabled = true;
                submitBtn.setAttribute('data-original-text', originalText);
            }
        });
    });
});

// Confirmation dialog function
function confirmDateShift(shiftName, date, productionCount) {
    return confirm(`Are you sure you want to confirm ALL ${productionCount} pending production(s) for ${shiftName} shift on ${date}? This action cannot be undone.`);
}
</script>
@endsection