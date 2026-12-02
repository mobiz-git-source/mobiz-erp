@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
  .form-group {
    margin-bottom: 1rem;
  }
  .table-responsive {
    margin-top: 20px;
  }
  .export-btn {
    margin-left: 10px;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock Movement Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <div class="row">
            <div class="col-md-6">
              
            </div>
            <div class="col-md-6 text-right">
              <a href="javascript:void(0)" onclick="window.print()" class="btn btn-secondary">
                <i class="mdi mdi-printer"></i> Print
              </a>
              <a href="{{ route('stock-movement-report.export') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" 
                 class="btn btn-success export-btn">
                <i class="mdi mdi-file-excel"></i> Export to Excel
              </a>
            </div>
          </div>
          
          <div class="row">
            <br>
          </div>
          
          <!-- Filter Form -->
          <form method="GET" action="{{ route('stock-movement-report') }}" class="form-sample">
            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label>Warehouse</label>
                  <select class="form-control form-control-lg" name="warehouse_id">
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $warehouse)
                      <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                        {{ $warehouse->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>Product</label>
                  <select class="form-control form-control-lg" name="product_id">
                    <option value="">All Products</option>
                    @foreach($products as $product)
                      <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                        {{ $product->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>Category</label>
                  <select class="form-control form-control-lg" name="category_id">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                      <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>Unit</label>
                  <select class="form-control form-control-lg" name="unit_id">
                    <option value="">All Units</option>
                    @foreach($units as $unit)
                      <option value="{{ $unit->id }}" {{ request('unit_id') == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>
            
            <div class="row mz-filters">
              <div class="col-md-3">
                <div class="form-group">
                  <label>From Date</label>
                  <input type="date" class="form-control" name="from_date" 
                         value="{{ request('from_date') ?? now()->startOfMonth()->toDateString() }}">
                </div>
              </div>
              
              <div class="col-md-3">
                <div class="form-group">
                  <label>To Date</label>
                  <input type="date" class="form-control" name="to_date" 
                         value="{{ request('to_date') ?? now()->endOfMonth()->toDateString() }}">
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="form-group" style="padding-top: 28px;">
                  <button type="submit" class="btn btn-primary mr-2">
                    <i class="mdi mdi-magnify"></i> Filter
                  </button>
                  <a href="{{ route('stock-movement-report') }}" class="btn btn-light">
                    <i class="mdi mdi-refresh"></i> Reset
                  </a>
                </div>
              </div>
            </div>
          </form>
          
          <!-- Report Table -->
          <div class="table-responsive">
            <table class="table table-striped table-bordered">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Warehouse</th>
                  <th>Product</th>
                  <th>Category</th>
                  <th>Unit</th>
                  <th class="text-right">Opening Stock</th>
                  <th class="text-right">Stock In</th>
                  <th class="text-right">Stock Out</th>
                  <th class="text-right">Closing Stock</th>
                </tr>
              </thead>
              <tbody>
                @if(count($stockReport) > 0)
                  @php $sl = 1; @endphp
                  @foreach($stockReport as $row)
                    <tr>
                      <td>{{ $sl++ }}</td>
                      <td>{{ $row->warehouse }}</td>
                      <td>{{ $row->product }}</td>
                      <td>{{ $row->category }}</td>
                      <td>{{ $row->unit }}</td>
                      <td class="text-right">{{ number_format($row->opening_stock, 2) }}</td>
                      <td class="text-right">{{ number_format($row->stock_in, 2) }}</td>
                      <td class="text-right">{{ number_format($row->stock_out, 2) }}</td>
                      <td class="text-right">{{ number_format($row->closing_stock, 2) }}</td>
                    </tr>
                  @endforeach
                  <!-- Summary Row -->
                  <tr style="font-weight: bold; background-color: #f8f9fa;">
                    <td colspan="5" class="text-center">TOTAL</td>
                    <td class="text-right">{{ number_format($stockReport->sum('opening_stock'), 2) }}</td>
                    <td class="text-right">{{ number_format($stockReport->sum('stock_in'), 2) }}</td>
                    <td class="text-right">{{ number_format($stockReport->sum('stock_out'), 2) }}</td>
                    <td class="text-right">{{ number_format($stockReport->sum('closing_stock'), 2) }}</td>
                  </tr>
                @else
                  <tr>
                    <td colspan="9" class="text-center">No data found for the selected criteria</td>
                  </tr>
                @endif
              </tbody>
            </table>
          </div>
          
          <!-- Pagination (if needed - add pagination in controller) -->
          @if($stockReport instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="mt-3">
              {{ $stockReport->appends(request()->query())->links() }}
            </div>
          @endif
          
          <!-- Date Range Display -->
          <div class="row mt-3">
            <div class="col-md-12">
              <div class="alert alert-info">
                <i class="mdi mdi-information-outline"></i>
                Showing report from <strong>{{ request('from_date') ?? now()->startOfMonth()->toDateString() }}</strong> 
                to <strong>{{ request('to_date') ?? now()->endOfMonth()->toDateString() }}</strong>
              </div>
            </div>
          </div>
          
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  $(document).ready(function() {
    // Auto-submit form on filter change (optional)
    $('select[name="warehouse_id"], select[name="product_id"], select[name="category_id"], select[name="unit_id"]').on('change', function() {
      $(this).closest('form').submit();
    });
    
    // Initialize select2 if needed
    $('select').select2();
    
    // Validate date range
    $('form').on('submit', function(e) {
      const fromDate = $('input[name="from_date"]').val();
      const toDate = $('input[name="to_date"]').val();
      
      if (fromDate && toDate && new Date(fromDate) > new Date(toDate)) {
        alert('From date cannot be greater than To date');
        e.preventDefault();
      }
    });
  });
</script>
@endsection