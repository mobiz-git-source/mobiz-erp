@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Depreciation run</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
        <h4 class="card-title">Payroll Details – {{ $calculation->month }} {{ $calculation->year }}</h4>

        <p><strong>Net Total:</strong> {{ number_format($calculation->net_total, $currencyDecimals) }}</p>

        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Asset</th>
              <th>Net Book Value</th>
              <th>Depreceation</th>
             
            </tr>
          </thead>
          <tbody>
            @foreach ($calculationdetail as $index => $detail)
              <tr>
                <td>{{ $index + 1}}</td>
                <td>   @foreach ($detail->assets as  $asset) {{ $asset->name }} @endforeach</td>
                <td>{{ number_format($detail->net_book_value, $currencyDecimals) }}</td>
                <td>{{ number_format($detail->depreceation_amount, $currencyDecimals) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>

      </div>
    </div>
  </div>
</div>
@endsection
