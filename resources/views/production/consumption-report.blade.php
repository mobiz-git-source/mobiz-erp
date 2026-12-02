@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Consumption Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <!-- Filter -->
          <form class="form-sample" action="{{ url('consumption-report') }}" method="get">
            <div class="form-row">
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
                <select class="form-control" name="shift_id" id="shift_id">
                  <option value="">Select Shift</option>
                  @foreach($shift as $shif)
                    <option value="{{ $shif->id }}" {{ request('shift_id') == $shif->id ? 'selected' : '' }}>
                      {{ $shif->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-auto">
                <button type="submit" class="btn btn-primary mb-2">Get</button>
              </div>
              <div class="col-auto">
                <a href="{{ route('consumption.report.print', request()->all()) }}" 
                   target="_blank" 
                   class="btn btn-success mb-2">
                   Print
                </a>
              </div>
            </div>
          </form>
          <br>

          <div class="table-responsive">
            <table class="table table-bordered" id="value-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Reference</th>
                  <th>Batch</th>
                  <th>Shift</th>
                  <th>No of Labors</th>
                  <th>Work Center</th>
                  <th>Product</th>
                  <th>Product Type</th>
                  <th>Consumed</th>
                  <th>Unit</th>
                  <th>Qty in Pcs</th>
                  <th>Qty in Kg</th>
                  <th>Location</th>
                  <th>Cost</th>
                </tr>
              </thead>
              <tbody>
                <!-- Raw Materials -->
                <tr><td colspan="13"><b>Raw-Materials</b></td></tr>
                @php $rawPcsTotal = 0; $rawKgTotal = 0; $rawCostTotal = 0; @endphp

              @foreach($consumptions as $bm)
  @foreach($bm->detail as $detail)
    @if($detail->product_type == 'Raw-Materials')
      @php 
        $pcsQty = (strtoupper($detail->unit) == 'PCS') ? $detail->bom_actual_quantity : 0;
        $kgQty = (strtoupper($detail->unit) == 'KG') 
                  ? $detail->bom_actual_quantity 
                  : (($detail->kg_unit ?? 1) * $pcsQty);
      @endphp

      @if($pcsQty > 0 || $kgQty > 0)  
        @php
          $rawPcsTotal += $pcsQty;
          $rawKgTotal  += $kgQty;
          $rawCostTotal += $detail->calculated_cost ?? 0;
        @endphp
        <tr>
          <td>{{ $bm->in_date }}</td>
          <td>{{ $bm->invoice_no }}</td>
          <td>{{ $bm->batch_no }}</td>
          <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
          <td>{{ $bm->no_of_labourse }}</td>
          <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
          <td>{{ $detail->producName }}</td>
          <td>{{ $detail->product_type }}</td>
          <td>{{ $detail->bom_actual_quantity }}</td>
          <td>{{ $detail->unit }}</td>
          <td>{{ $pcsQty }}</td>
          <td>{{ $kgQty }}</td>
          <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
          <td>{{ number_format($detail->calculated_cost ?? 0, 2) }}</td>
        </tr>
      @endif
    @endif
  @endforeach
@endforeach

                <tr>
                  <td colspan="10" class="text-right"><b>Total</b></td>
                  <td><b>{{ number_format($rawPcsTotal,2) }}</b></td>
                  <td><b>{{ number_format($rawKgTotal,2) }}</b></td>
                  <td></td>
                  <td><b>{{ number_format($rawCostTotal,2) }}</b></td>
                </tr>

                <!-- Semi-Finished -->
                <tr><td colspan="13"><b>Semi-Finished</b></td></tr>
               @php $semiPcsTotal = 0; $semiKgTotal = 0; $semiCostTotal = 0; @endphp
               @foreach($consumptions as $bm)
  @foreach($bm->detail as $detail)
    @if($detail->product_type == 'Semi-Finished')
      @php 
        $pcsQty = (strtoupper($detail->unit) == 'PCS') ? $detail->bom_actual_quantity : 0;
        $kgQty = (strtoupper($detail->unit) == 'KG') 
                  ? $detail->bom_actual_quantity 
                  : (($detail->kg_unit ?? 1) * $pcsQty);
      @endphp

      @if($pcsQty > 0 || $kgQty > 0)  
        @php
          $semiPcsTotal += $pcsQty;
          $semiKgTotal  += $kgQty;
          $semiCostTotal += $detail->calculated_cost ?? 0;
        @endphp
        <tr>
          <td>{{ $bm->in_date }}</td>
          <td>{{ $bm->invoice_no }}</td>
          <td>{{ $bm->batch_no }}</td>
          <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
          <td>{{ $bm->no_of_labourse }}</td>
          <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
          <td>{{ $detail->producName }}</td>
          <td>{{ $detail->product_type }}</td>
          <td>{{ $detail->bom_actual_quantity }}</td>
          <td>{{ $detail->unit }}</td>
          <td>{{ $pcsQty }}</td>
          <td>{{ $kgQty }}</td>
          <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
          <td>{{ number_format($detail->calculated_cost ?? 0, 2) }}</td>
        </tr>
      @endif
    @endif
  @endforeach
@endforeach

                <tr>
                  <td colspan="10" class="text-right"><b>Total</b></td>
                  <td><b>{{ number_format($semiPcsTotal,2) }}</b></td>
                  <td><b>{{ number_format($semiKgTotal,2) }}</b></td>
                  <td></td>
                  <td><b>{{ number_format($semiCostTotal,2) }}</b></td>
                </tr>

                <!-- Grand Total -->
                <tr>
                  <td colspan="10" class="text-right"><b>Grand Total</b></td>
                  <td><b>{{ number_format($rawPcsTotal + $semiPcsTotal,2) }}</b></td>
                  <td><b>{{ number_format($rawKgTotal + $semiKgTotal,2) }}</b></td>
                  <td></td>
                  <td><b>{{ number_format($rawCostTotal + $semiCostTotal,2) }}</b></td>
                </tr>

              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
