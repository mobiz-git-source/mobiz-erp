@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Currency</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('currency.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
        

        <div class="mt-4">
          <p><strong>Code:</strong> {{ $currency->code }}</p>
          <p><strong>Country Name:</strong> {{ $currency->country_name }}</p>
          <p><strong>Currency Name:</strong> {{ $currency->currency }}</p>
          <p><strong>Is Default:</strong> {{ $currency->is_default }}</p>
        </div>

        <hr>

        <h5>Denominations</h5>
        <ul>
          @foreach($currency->denominations as $denom)
            <li>{{ $denom->denomination }}</li>
          @endforeach
        </ul>

        <hr>

        <h5>Exchange Rates</h5>
        <div class="table-responsive">
          <table class="table table-bordered mt-3">
            <thead>
              <tr>
                <th>S.No</th>
                <th>Buying Rate</th>
                <th>Selling Rate</th>
                <th>Effective Date</th>
              </tr>
            </thead>
            <tbody>
              @foreach($currency->exchangeRates as $index => $rate)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ number_format($rate->buying_rate, 4) }}</td>
                  <td>{{ number_format($rate->selling_rate, 4) }}</td>
                  <td>{{ $rate->effective_date }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>
</div>

@endsection
