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
      <div class="mz-hero"><div><h1>Confirm Final Settlement</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          <form method="POST" action="{{ route('final-settlement.confirm', $settlement->id) }}">
            @csrf

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Employee</label>
                  <input type="text" class="form-control" value="{{ $settlement->payroll->name ?? '' }}" disabled>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Type</label>
                  <input type="text" class="form-control" value="{{ $settlement->type }}" disabled>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Resign Date</label>
                  <input type="text" class="form-control" value="{{ \Carbon\Carbon::parse($settlement->resign_date)->format('d-m-Y') }}" disabled>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Last Working Date</label>
                  <input type="text" class="form-control" value="{{ \Carbon\Carbon::parse($settlement->last_working_date)->format('d-m-Y') }}" disabled>
                </div>
              </div>
            </div>

            <!-- Salary Details -->
            <div class="mt-4">
          
         <h5>Final Salary Components</h5>
<table class="table table-bordered">
  <thead>
    <tr>
      <th>Component Type</th>
      <th>Component Name</th>
      <th class="text-end">Amount</th>
    </tr>
  </thead>
  <tbody>
    @php $netPay = 0; @endphp
    @foreach($settlement->details as $detail)
      @php
        $type = $detail->allowance->allowance_type ?? 'Unknown';
        $amount = $detail->amount ?? 0;
        $isDeduction = strtolower($type) === 'deduction';
        $netPay += $isDeduction ? -$amount : $amount;
      @endphp
      <tr>
        <td>{{ $type }}</td>
        <td>{{ $detail->allowance->name ?? 'N/A' }}</td>
        <td class="text-end {{ $isDeduction ? 'text-danger' : '' }}">
          {{ $isDeduction ? '-' : '' }}{{ number_format($amount, $currencyDecimals) }}
        </td>
      </tr>
    @endforeach
  </tbody>
 <tfoot>
  <tr style="font-weight: bold; background: #f9f9f9;">
    <td colspan="2" class="text-end">Net Pay</td>
    <td class="text-end">{{ number_format($netPay, $currencyDecimals) }}</td>
  </tr>
</tfoot>
</table>
            </div>

            <div class="mt-4 text-end">
              <button type="submit" class="btn btn-success">Confirm Settlement</button>
              <a href="{{ route('final-settlement.index') }}" class="btn btn-secondary">Cancel</a>
            </div>

          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
