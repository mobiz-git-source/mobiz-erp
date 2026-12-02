@extends('layouts.layout')
@section('content')

<div class="main-panel">
  <div class="content-wrapper">
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h4 class="card-title ">Production Report</h4>

          <!-- Filter -->
          <form class="form-sample" action="{{ url('production-report') }}" method="get">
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
                <a href="{{ route('production.report.print', request()->all()) }}" 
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
                  <th>Produced</th>
                  <th>Unit</th>
                  <th>Qty in KG</th>
                  <th>Location</th>
                  <th>Cost</th>
                </tr>
              </thead>

              <tbody>
                <!-- Semi-Finished -->
                <tr><td colspan="12"><b>Semi-Finished</b></td></tr>
             @php $semiTotal = 0; $semiCostTotal = 0; @endphp
@foreach($productions as $bm)
  @foreach($bm->detail as $d)
    @if($d->product && $d->product->product_type == 'Semi-Finished'&& $d->bom_actual_quantity > 0)
      <tr>
        <td>{{ $bm->in_date }}</td>
        <td>{{ $bm->invoice_no }}</td>
        <td>{{ $bm->batch_no }}</td> 
        <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
        <td>{{ $bm->no_of_labourse }}</td>
        <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
        <td>{{ $d->product->name }}</td>
        <td>{{ $d->product->product_type }}</td>
        <td>{{ $d->bom_actual_quantity  }}</td>
        <td>{{ $d->unitRelation->name ?? '' }}</td>
<td>
  @php
    $convertedQty = $d->unitRelation
        ? ($d->unitRelation->kg_unit == 1
            ? $d->bom_actual_quantity
            : $d->bom_actual_quantity * ($d->unitRelation->conversion_to_kg ?? 0))
        : 0;
    $semiTotal += $convertedQty;
    $semiCostTotal += $d->calculated_cost ?? 0;
  @endphp
  {{ number_format($convertedQty, 2) }}
</td>

        <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
        
<td>{{ number_format($d->calculated_cost ?? 0, 2) }}</td>



      </tr>
    @endif
  @endforeach
@endforeach
<tr>
  <td colspan="10" class="text-right"><b>Total</b></td>
  <td><b>{{ number_format($semiTotal,2) }}</b></td>
  <td></td>
  <td><b>{{ number_format($semiCostTotal,2) }}</b></td>
</tr>


                <!-- By-Product -->
                <tr><td colspan="12"><b>By-Product</b></td></tr>
                @php $byTotal = 0; $byCostTotal = 0; @endphp

                @foreach($productions as $bm)
                  @foreach($bm->bydetail as $by)
                   @if($by->by_actual_quantity > 0)
                    <tr>
                      <td>{{ $bm->in_date }}</td>
                      <td>{{ $bm->invoice_no }}</td>
                      <td>{{ $bm->batch_no }}</td>
                      <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
                      <td>{{ $bm->no_of_labourse }}</td>
                      <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
                      <td>{{ $by->producName }}</td>
                      <td>{{ $by->product_type }}</td>
                      <td>{{ $by->by_actual_quantity }}</td>


<td>{{ $by->unitRelation->name ?? '' }}</td>
<td>
  @php
    $convertedQty = $by->unitRelation
        ? ($by->unitRelation->kg_unit == 1
            ? $by->by_actual_quantity
            : $by->by_actual_quantity * ($by->unitRelation->conversion_to_kg ?? 0))
        : 0;
 $byTotal += $convertedQty;
   $byCostTotal += $by->calculated_cost ?? 0;
  @endphp
  {{ number_format($convertedQty, 2) }}
</td>



                      <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
                    <td>{{ number_format($by->calculated_cost ?? 0, 2) }}</td>

                    </tr>
                    @endif
                  @endforeach
                @endforeach
                <tr>
                  <td colspan="10" class="text-right"><b>Total</b></td>
                  <td><b>{{ number_format($byTotal,2) }}</b></td>
                  <td></td>
                   <td><b>{{ number_format($byCostTotal,2) }}</b></td>
                </tr>

                <!-- Finished -->
            <!-- Finished -->
<tr><td colspan="12"><b>Finished</b></td></tr>
@php 
    $finishTotal = 0; 
    $finishCostTotal = 0; 
@endphp

@foreach($productions as $bm)
    @foreach($bm->products as $product)
        @if($product->product_type == 'Finished' && $bm->quantity > 0)
            <tr>
                <td>{{ $bm->in_date }}</td>
                <td>{{ $bm->invoice_no }}</td>
                <td>{{ $bm->batch_no }}</td>
                <td>
                    @foreach($bm->shift as $s) 
                        {{ $s->name }}{{ !$loop->last ? ', ' : '' }}
                    @endforeach
                </td>
                <td>{{ $bm->no_of_labourse }}</td>
                <td>
                    @foreach($bm->workCenter as $c) 
                        {{ $c->name }}{{ !$loop->last ? ', ' : '' }}
                    @endforeach
                </td>
                <td>{{ $product->name }}</td>
                <td>{{ $product->product_type }}</td>
                <td>{{ $bm->quantity }}</td>
                <td>{{ $bm->unitData->name ?? '' }}</td>
                <td>
                    @php
                        $convertedQty = $bm->unitData
                            ? ($bm->unitData->kg_unit == 1
                                ? $bm->quantity
                                : $bm->quantity * ($bm->unitData->conversion_to_kg ?? 0))
                            : 0;
                        $finishTotal += $convertedQty;
                        $finishCostTotal += $bm->cost ?? 0;
                    @endphp
                    {{ number_format($convertedQty, 2) }}
                </td>
                <td>
                    @foreach($bm->warehouse as $w) 
                        {{ $w->name }}{{ !$loop->last ? ', ' : '' }}
                    @endforeach
                </td>
                <td>{{ number_format($bm->cost ?? 0, 2) }}</td>
            </tr>
        @endif
    @endforeach
@endforeach




<tr>
  <td colspan="10" class="text-right"><b>Total</b></td>
  <td><b>{{ number_format($finishTotal,2) }}</b></td>
  <td></td>
  <td><b>{{ number_format($finishCostTotal,2) }}</b></td>
</tr>

                <!-- Grand Total -->
                <tr>
                  <td colspan="10" class="text-right"><b>Grand Total (KG)</b></td>
                  <td><b>{{ number_format($semiTotal + $byTotal + $finishTotal,2) }}</b></td>
                  <td></td>
                  <td><b>{{ number_format($semiCostTotal + $byCostTotal + $finishCostTotal,2) }}</b></td>

                  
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



