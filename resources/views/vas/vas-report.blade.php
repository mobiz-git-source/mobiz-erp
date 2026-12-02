@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>VAS Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <!-- Filter Form -->
          <form class="form-sample" action="{{ url('vas-report') }}" method="get" id="reportForm">
            <div class="form-row">
              <div class="col-auto">
                <select class="form-control" name="date_type" id="date_type">
                  <option value="vas_date" {{ request('date_type', 'vas_date') == 'vas_date' ? 'selected' : '' }}>VAS Date</option>
                  <option value="created_date" {{ request('date_type') == 'created_date' ? 'selected' : '' }}>Created Date</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="date" name="from_date" class="form-control" 
                       value="{{ request('from_date', date('Y-m-d')) }}">
              </div>
              <div class="col-auto">
                <input type="date" name="to_date" class="form-control" 
                       value="{{ request('to_date', date('Y-m-d')) }}">
              </div>
              <div class="col-auto">
                <select class="form-control" name="warehouse_id" id="warehouse_id">
                  <option value="">Select Location</option>
                  @foreach($warehouse as $w)
                    <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>
                      {{ $w->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-auto">
                <select class="form-control" name="vas_definition_id" id="vas_definition_id">
                  <option value="">Select VAS Definition</option>
                  @foreach($vasDefinitions as $vd)
                    <option value="{{ $vd->id }}" {{ request('vas_definition_id') == $vd->id ? 'selected' : '' }}>
                      {{ $vd->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-auto">
                <select class="form-control" name="vas_activity_id" id="vas_activity_id">
                  <option value="">Select Activity</option>
                  @foreach($activities as $act)
                    <option value="{{ $act->id }}" {{ request('vas_activity_id') == $act->id ? 'selected' : '' }}>
                      {{ $act->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <!-- <div class="col-auto">
                <select class="form-control" name="product_type" id="product_type">
                  <option value="">All Product Types</option>
                  <option value="Finished" {{ request('product_type') == 'Finished' ? 'selected' : '' }}>Finished</option>
                  <option value="Semi-Finished" {{ request('product_type') == 'Semi-Finished' ? 'selected' : '' }}>Semi-Finished</option>
                  <option value="Raw-Materials" {{ request('product_type') == 'Raw-Materials' ? 'selected' : '' }}>Raw Materials</option>
                  <option value="By-Product" {{ request('product_type') == 'By-Product' ? 'selected' : '' }}>By-Product</option>
                </select>
              </div> -->
              <div class="col-auto">
                <button type="submit" class="btn btn-primary mb-2">Get</button>
              </div>
              <div class="col-auto">
                <button type="submit" name="export" value="1" class="btn btn-warning mb-2">
                  <i class="mdi mdi-file-excel"></i> Export to Excel
                </button>
              </div>
            </div>
          </form>
          <br>

          <div class="table-responsive">
            <table class="table table-bordered table-sm" id="vasTable">
              <thead class="table-light">
                <tr>
                  <th>VAS Date</th>
                  <th>Created Date</th>
                  <th>Invoice No</th>
                  <th>VAS Definition</th>
                  <th>Activity</th>
                  <th>Location</th>
                  <th>Status</th>
                  <th>Product Type</th>
                  <th>Product Name</th>
                  <th>Quantity</th>
                  <th>Unit</th>
                  <th>Qty in KG</th>
                  <th>Unit Cost</th>
                  <th>Total Cost</th>
                  <th>Cost Source</th>
                </tr>
              </thead>
              <tbody>
                @php
                  $totalProducedKg = 0;
                  $totalProducedCost = 0;
                @endphp
                
                @foreach($vasList as $vas)
                  {{-- Display Only Produced Products --}}
                  @foreach($vas->producedProducts as $pp)
                    @if($pp->actual_quantity > 0)
                      @php
                        $totalProducedKg += $pp->quantity_kg;
                        $totalProducedCost += $pp->total_cost;
                      @endphp
                      <tr>
                        <td>{{ $vas->vas_date ? date('Y-m-d', strtotime($vas->vas_date)) : '' }}</td>
                        <td>{{ $vas->created_at ? $vas->created_at->format('Y-m-d') : '' }}</td>
                        <td>{{ $vas->invoice_no }}</td>
                        <td>{{ $vas->vasDefinition->name ?? '' }}</td>
                        <td>{{ $vas->vasActivity->name ?? '' }}</td>
                        <td>{{ $vas->locationStore->name ?? '' }}</td>
                        <td>
                          @if($vas->status == 2)
                            <span class="badge badge-success">Confirmed</span>
                          @elseif($vas->status == 1)
                            <span class="badge badge-warning">Pending</span>
                          @else
                            <span class="badge badge-danger">Cancelled</span>
                          @endif
                        </td>
                        <td>{{ $pp->product->product_type ?? '' }}</td>
                        <td>{{ $pp->product->name ?? '' }}</td>
                        <td style="text-align: right">{{ number_format($pp->actual_quantity, 3) }}</td>
                        <td>{{ $pp->unit->name ?? '' }}</td>
                        <td style="text-align: right">{{ number_format($pp->quantity_kg, 3) }}</td>
                        <td style="text-align: right">{{ number_format($pp->unit_cost, 3) }}</td>
                        <td style="text-align: right">{{ number_format($pp->total_cost, 3) }}</td>
                        <td>
                          @if($pp->source)
                            <small>{{ $pp->source }} @if($pp->source_invoice) ({{ $pp->source_invoice }}) @endif</small>
                          @else
                            -
                          @endif
                        </td>
                      </tr>
                    @endif
                  @endforeach
                @endforeach
                
                @if(count($vasList) == 0)
                  <tr>
                    <td colspan="15" class="text-center">No data found</td>
                  </tr>
                @endif
              </tbody>
              <tfoot>
                <tr class="table-info">
                  <td colspan="11" class="text-end"><strong>Total :</strong></td>
                  <td style="text-align: right">
                    <strong>{{ number_format($totalProducedKg, 2) }} KG</strong>
                  </td>
                  <td></td>
                  <td style="text-align: right">
                    <strong>{{ number_format($totalProducedCost, 2) }}</strong>
                  </td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
.badge {
    font-size: 0.75em;
    padding: 0.25em 0.5em;
}
.table-info {
    background-color: #d1ecf1;
    font-weight: bold;
}
.table-sm td {
    padding: 0.3rem;
}
.text-danger {
    color: #dc3545 !important;
    font-weight: bold;
}
.text-success {
    color: #28a745 !important;
    font-weight: bold;
}
.badge-success {
    background-color: #28a745;
}
.badge-warning {
    background-color: #ffc107;
}
.badge-danger {
    background-color: #dc3545;
}
</style>

@endsection