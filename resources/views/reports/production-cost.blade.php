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
  .batch-header {
    background: #f8f9fa;
    border-left: 4px solid #007bff;
  }
  .employee-table th {
    background: #e9ecef;
  }
  .cost-highlight {
    font-weight: bold;
    color: #28a745;
  }
  .indirect-cost {
    font-weight: bold;
    color: #ff6b6b;
  }
  .table-header-bg {
    background-color: #f1f8ff;
  }
  .breakdown-table th {
    background-color: #f8f9fa;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Cost Report</h1></div><div class="mz-right">@include('partials.back-link', ['url' => URL::previous()])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <!-- Filter Form -->
          <form method="GET" action="{{ route('reports.production-cost') }}">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group row">
                  <label class="col-sm-3 col-form-label required">Date</label>
                  <div class="col-sm-9">
                    <input type="date" class="form-control" name="date" value="{{ $date }}" required>
                  </div>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group row">
                  <label class="col-sm-3 col-form-label">Batch No</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="batch_no" value="{{ $batch_no }}" placeholder="Enter batch number (optional)">
                  </div>
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-12">
                <div class="form-group row">
                  <div class="col-sm-12 text-right">
                    <button type="submit" class="btn btn-primary mb-2 submit">
                      <i class="fas fa-chart-line"></i> Generate Report
                    </button>
                    
                    {{-- (2026-11-16) Export to Excel removed: its route pointed at a method that never existed. Comes back with the production batch. --}}
                  </div>
                </div>
              </div>
            </div>
          </form>

          <!-- Summary Card -->
          @if(isset($report) && count($report) > 0)
          <div class="row">
            <div class="col-md-12">
              <div class="alert alert-info">
                <div class="row">
                  <div class="col-md-2">
                    <strong>Report Date:</strong> {{ \Carbon\Carbon::parse($date)->format('M d, Y') }}
                  </div>
                  <div class="col-md-2">
                    <strong>Total Batches:</strong> {{ count($report) }}
                  </div>
                  <div class="col-md-2">
                    <strong>Total Quantity:</strong> {{ number_format($total_qty, 3) }} Kg
                  </div>
                  <div class="col-md-2">
                    <strong>Direct Labor Cost:</strong> <span class="cost-highlight">{{ number_format($total_labor_cost, 3) }}</span>
                  </div>
                  <div class="col-md-2">
                    <strong>Indirect Labor Cost:</strong> <span class="indirect-cost">{{ number_format($grand_total_indirect_labour_cost, 3) }}</span>
                  </div>
                                    <div class="col-md-2">

                      <strong>Factory Overhead:</strong> <span>{{ number_format($factory_overhead, 3) }}</span>
 </div>
                 
                </div>
              </div>
            </div>
          </div>
          @endif

        </div>
      </div>
    </div>

    <!-- Report Results -->
    @if(isset($report) && count($report) > 0)
      <div class="col-12 grid-margin">
        <div class="card">
          <div class="card-body">
            <div class="row">
              <div class="col-md-12">
                <h5 class="card-title">Production Cost Details</h5>
              </div>
            </div>

            <!-- Batch Table -->
            <div class="table-responsive">
             <!-- In your table header, add these new columns -->
<table class="table table-bordered">
    <thead class="table-header-bg">
        <tr>
            <th>Product Name</th>
            <th class="text-right">Produced Unit Qty in Kg / Batch</th>
            <th class="text-right">DL Cost/ Batch</th>
            <th class="text-right">Direct LH Rate/Kg</th>
            <th class="text-right">Indirect Labour Cost/ Batch</th>
            <!-- NEW COLUMNS -->
            <th class="text-right">Batch Indirect LH rate/Kg</th>
            <th class="text-right">Batch FOH Cost/Batch</th>
            <th class="text-right">FOH rate /Kg</th>
        </tr>
    </thead>
    <tbody>
        @foreach($report as $row)
        <tr>
            <td>{{ $row['product_name'] }}</td>
            <td class="text-right">{{ number_format($row['batch_qty'], 3) }}</td>
            <td class="text-right cost-highlight">{{ number_format($row['dl_cost'], 3) }}</td>
            <td class="text-right cost-highlight">{{ number_format($row['direct_lh_rate_per_kg'], 3) }}</td>
            <td class="text-right indirect-cost">{{ number_format($row['indirect_labour_cost_per_batch'], 3) }}</td>
            <!-- NEW COLUMNS DATA -->
            <td class="text-right">{{ number_format($row['batch_indirect_lh_rate_per_kg'], 3) }}</td>
            <td class="text-right">{{ number_format($row['batch_foh_cost_per_batch'], 3) }}</td>
            <td class="text-right">{{ number_format($row['foh_rate_per_kg'], 3) }}</td>
        </tr>
        @endforeach
        
        <!-- Summary Row - add totals for new columns -->
        <tr class="bg-light">
            <td class="text-right"><strong>TOTAL</strong></td>
            <td class="text-right"><strong>{{ number_format($total_qty, 3) }}</strong></td>
            <td class="text-right"><strong>{{ number_format($grand_total_dl_cost, 3) }}</strong></td>
            <td class="text-right"><strong>{{ number_format($total_direct_lh_rate_per_kg, 3) }}</strong></td>
            <td class="text-right"><strong>{{ number_format($grand_total_indirect_labour_cost, 3) }}</strong></td>
            <!-- NEW COLUMNS TOTALS -->
            <td class="text-right"><strong>{{ number_format(collect($report)->sum('batch_indirect_lh_rate_per_kg'), 3) }}</strong></td>
            <td class="text-right"><strong>{{ number_format(collect($report)->sum('batch_foh_cost_per_batch'), 3) }}</strong></td>
            <td class="text-right"><strong>{{ number_format(collect($report)->sum('foh_rate_per_kg'), 3) }}</strong></td>
        </tr>
    </tbody>
</table>

            </div>

            <!-- @if(!empty($indirect_labor_breakdown))
            <div class="row mt-4">
              <div class="col-md-12">
                <h5 class="card-title">Indirect Labour Cost Breakdown</h5>
                <div class="table-responsive">
                  <table class="table table-bordered breakdown-table">
                    <thead>
                      <tr>
                        <th>Employee Name</th>
                        <th>Designation</th>
                        <th>Production Unit</th>
                        <th class="text-right">Basic Amount</th>
                        <th class="text-right">Indirect Labour Hour rate</th>
                        <th class="text-right">No. of Batches</th>
                        <th class="text-right">Indirect Labour Cost/ batch</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($indirect_labor_breakdown as $employee)
                      <tr>
                        <td>{{ $employee['employee_name'] }}</td>
                        <td>{{ $employee['designation_id'] }}</td>
                        <td>{{ $employee['production_units'] }}</td>
                        <td class="text-right">{{ number_format($employee['basic_amount'], 2) }}</td>
                        <td class="text-right">{{ number_format($employee['indirect_labour_hour_rate'], 2) }}</td>
                        <td class="text-right">{{ $employee['no_of_batches'] }}</td>
                        <td class="text-right">{{ number_format($employee['indirect_labour_cost_per_batch'], 2) }}</td>
                      </tr>
                      @endforeach
                      
                      <tr class="bg-light">
                        <td colspan="5" class="text-right"><strong>Total Indirect Labour Cost</strong></td>
                        <td class="text-right"></td>
                         <td class="text-right"><strong>{{ number_format($sum_indirect_labour_cost_per_batch, 2)  }}</strong></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            @endif -->

          </div>
        </div>
      </div>
    @elseif(request()->has('date'))
      <div class="col-12 grid-margin">
        <div class="card">
          <div class="card-body">
            <div class="text-center py-5">
              <i class="mdi mdi-text-box-search-outline" style="font-size: 72px; color: #6c757d;"></i>
              <h4 class="mt-3 text-muted">No batches found</h4>
              <p class="text-muted">Try adjusting your filter criteria</p>
            </div>
          </div> 
        </div>
      </div>
    @endif

  </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function() {
  // Add hover effect to rows
  $('tbody tr').hover(
    function() {
      $(this).addClass('table-hover');
    },
    function() {
      $(this).removeClass('table-hover');
    }
  );
});
</script>
@endsection