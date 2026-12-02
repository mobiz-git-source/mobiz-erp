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
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Run depreciation</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('depreciation-index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
          @endif
          @if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif
          <div class="row mb-3">
          <div class="col-md-3">
    <label class="form-label required">Month</label>
    <input type="text" name="month" value="{{ $month }}" class="form-control" readonly>
</div>

<div class="col-md-3">
    <label class="form-label required">Year</label>
    <input type="number" name="year" value="{{ $year }}" class="form-control" readonly>
</div>

            <div class="col-md-3 align-self-end">
              <button type="button" class="btn btn-success" id="showCalculation">Calculate</button>
            </div>
          </div>
          

         

        


          <form action="{{ route('depreciation-calculation.store') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="table-responsive" id="calculationSection" style="display: none;">
              <table class="table table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>S No</th>
                    <th>Asset</th>
                    <th>Method</th>
                    <th>Original value</th>
                    <th>Life Cycle</th>
                    <th>Net Book Value</th>
                    <th>Remaining Life</th>
                     <th>Depreciation Amount</th>
                  </tr>
                </thead>
                <tbody> 
                  
@foreach($assets as $index => $asset)
    @php
        $depreciationAmount = 0;
         $depreciationAmountTotal = 0;
        if (
            is_numeric($asset->net_book_value) &&
            is_numeric($asset->remaining_life_cycle) &&
            $asset->remaining_life_cycle != 0
        ) {
            $depreciationAmount = $asset->net_book_value / $asset->remaining_life_cycle;
            if(($asset->net_book_value - $depreciationAmount) < $asset->residual_value)
            {
        $depreciationAmount = ($asset->net_book_value ?? 0) - ($asset->residual_value ?? 0);
            }
           
        }
        $depreciationAmountTotal+=$depreciationAmount;
    @endphp

    <tr>
      {{$asset->net_book_value}} / {{$asset->remaining_life_cycle}}
        <td>{{ $index + 1 }}</td>
        <td>
            {{ $asset->name }}
            <input type="hidden" name="assets[{{ $index }}][asset_id]" value="{{ $asset->id }}">
        </td>
        <td>{{ $asset->depreciation_method }}</td>
        <td>{{ $asset->original_value }}</td>
        <td>{{ $asset->life_cycle_value }} - {{ $asset->life_cycle_type }}</td>
        <td>{{ $asset->net_book_value }}
           <input 
                type="hidden" 
                class="form-control" 
                name="assets[{{ $index }}][net_book_value]" 
                value="{{$asset->net_book_value}}" 
                readonly
            >

        </td>
        <td>{{ $asset->remaining_life_cycle }} Month</td>
        <td>
            <input 
                type="number" 
                class="form-control" 
                name="assets[{{ $index }}][depreceation_amount]" 
                value="{{$depreciationAmount}}" 
                readonly
            >
        </td>
    </tr>
@endforeach

                </tbody>
              </table>

              <div class="row mt-3">
                <div class="col-md-4 offset-md-8 text-end">
                  <label class="form-label">Net Total</label>
                  <input type="text" class="form-control"   name="net_total" value="{{$depreciationAmountTotal ?? 0}}" readonly>
                </div>
              </div>

              <button type="submit" class="btn btn-primary mt-3">Approve</button>
            </div>

          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<!-- JS Section -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>


  $(document).ready(function () {
    // Set current month and year in separate fields
    const now = new Date();
    const month = now.toLocaleString('default', { month: 'long' });
    const year = now.getFullYear();

    $('#currentMonth').val(month);
    $('#currentYear').val(year);

    // Show table and calculate totals
    $('#showCalculation').click(function () {
      $('#calculationSection').show();
      calculateTotals();
    });

  
  });
</script>
@endsection
