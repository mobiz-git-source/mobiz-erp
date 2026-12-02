@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Summary Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
            
        </div>
        
        <div class="card-body">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('production.summary') }}" class="mb-4">
                <div class="row mz-filters">
                  
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Production Status</label>
                            <select name="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" name="from_date" class="form-control" 
                                   value="{{ request('from_date') }}" max="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>To Date</label>
                            <input type="date" name="to_date" class="form-control" 
                                   value="{{ request('to_date') }}" max="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Search</label>
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search by invoice or product..." 
                                       value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
               
                
               
                    <div class="col-md-2 mt-4">
                        <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="{{ route('production.summary') }}" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>


                 </div>
            </form>
            
        
            
     
            
            <!-- Production Table (with status columns like the view) -->
            <div class="table-responsive">
                <table class="table">
                    <thead class="">
                        <tr>
                            <th>Date</th>
                            <th>Invoice No</th>
                            <th>Product</th>
                            <th>Unit</th>
                            <th class="text-right">Pending Qty</th>
                            <th class="text-right">Confirmed Qty</th>
                            <th class="text-right">Total Qty</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productions as $production)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($production->created_at)->format('d-m-Y') }}</td>
                            <td>
                                {{ $production->invoice_no }}
                            </td>
                            <td>{{ $production->product->name ?? 'N/A' }}</td>
                            <td>{{ optional($production->unitData)->name ?? 'N/A' }}</td>
                            <td class="text-right">
                                @if($production->status == 1)
                                    {{ number_format($production->quantity, 3) }}
                                @else
                                    0.00
                                @endif
                            </td>
                            <td class="text-right">
                                @if($production->status == 2)
                                    {{ number_format($production->quantity, 3) }}
                                @else
                                    0.00
                                @endif
                            </td>
                            <td class="text-right">{{ number_format($production->quantity, 3) }}</td>
                            <td>
                                @if($production->status == 2)
                                    <span class="badge badge-success">Confirmed</span>
                                @else
                                    <span class="badge badge-warning">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center">No production records found</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light font-weight-bold">
                        <tr>
                            <th colspan="4" class="text-right">Totals:</th>
                            <th class="text-right">
                                {{ number_format($productions->where('status', 1)->sum('quantity'), 3) }}
                            </th>
                            <th class="text-right">
                                {{ number_format($productions->where('status', 2)->sum('quantity'), 3) }}
                            </th>
                            <th class="text-right">{{ number_format($productions->sum('quantity'), 3) }}</th>
                            <th></th>
                            
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            Showing {{ $productions->firstItem() }} to {{ $productions->lastItem() }} 
                            of {{ $productions->total() }} results
                        </div>
                        
                        <div class="pagination-wrapper">
                            {{ $productions->appends(request()->query())->links('pagination::bootstrap-4') }}
                        </div>
                        
                        <div class="text-muted">
                            Page {{ $productions->currentPage() }} of {{ $productions->lastPage() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<style>
    .small-box {
        border-radius: 0.25rem;
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
        margin-bottom: 20px;
        position: relative;
        display: block;
        min-height: 140px;
        background: #fff;
    }
    .small-box .inner {
        padding: 10px;
    }
    .small-box .inner h3 {
        font-size: 2rem;
        font-weight: 700;
        margin: 0 0 5px 0;
        white-space: nowrap;
        padding: 0;
    }
    .small-box .inner p {
        font-size: 1rem;
        margin-bottom: 5px;
    }
    .small-box .inner small {
        font-size: 0.8rem;
        opacity: 0.8;
    }
    .small-box .icon {
        position: absolute;
        top: 10px;
        right: 10px;
        opacity: 0.3;
        font-size: 70px;
    }
    .info-box {
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
        border-radius: 0.25rem;
        background: #fff;
        display: flex;
        min-height: 80px;
    }
    .info-box .info-box-icon {
        border-radius: 0.25rem 0 0 0.25rem;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        font-size: 1.8rem;
    }
    .info-box .info-box-content {
        padding: 10px;
        flex: 1;
    }
    .badge {
        font-size: 85%;
        padding: 0.4em 0.6em;
    }
    .bg-dark {
        background-color: #343a40 !important;
        color: #fff;
    }
    .table thead th {
        vertical-align: bottom;
        border-bottom: 2px solid #dee2e6;
    }
    .pagination {
        margin-bottom: 0;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        placeholder: 'Select a store',
        allowClear: true,
        width: '100%'
    });
    
    // Auto-submit on store or status change
    $('select[name="store_id"], select[name="status"]').change(function() {
        $(this).closest('form').submit();
    });
    
    // Date validation
    $('input[name="from_date"], input[name="to_date"]').change(function() {
        var fromDate = $('input[name="from_date"]').val();
        var toDate = $('input[name="to_date"]').val();
        
        if (fromDate && toDate && fromDate > toDate) {
            alert('From date cannot be greater than to date');
            $(this).val('');
        }
    });
});
</script>
@endpush