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
      <div class="mz-hero"><div><h1>Edit Payroll Calculation</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('payroll-calculation.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <form action="{{ route('payroll-calculation.update', $calculation->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row mb-4">
            <div class="col-md-3">
    <label class="form-label required">Month</label>
    <input type="text" name="month" class="form-control" value="{{ $calculation->month }}" readonly>
</div>

<div class="col-md-3">
    <label class="form-label required">Year</label>
    <input type="number" name="year" class="form-control" value="{{ $calculation->year }}" readonly>
</div>

            </div>

            <div class="table-responsive">
              <table class="table table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>S No</th>
                    <th>Emp Name</th>
                    <th>Basic</th>
                    <th>Allowances</th>
                    <th>Deductions</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($calculation->details as $index => $detail)
                    @php
                      $basic = $detail->basic ?? 0;
                      $allowance = $detail->allowance ?? 0;
                      $deduction = $detail->deduction ?? 0;
                      $total = $basic + $allowance - $deduction;
                    @endphp
                    <tr>
                      <td>{{ $index + 1 }}</td>
                      <td>
                        {{ $detail->employee_name }}
                        <input type="hidden" name="payrolls[{{ $index }}][employee_name]" value="{{ $detail->employee_name }}">
                           <input type="hidden" name="payrolls[{{ $index }}][employee_id]" value="{{ $detail->employee_id }}" >
                      </td>
                      <td><input type="text" class="form-control basic" name="payrolls[{{ $index }}][basic]" value="{{ $basic }}" readonly></td>
                      <td><input type="text" class="form-control allowance" name="payrolls[{{ $index }}][allowance]" value="{{ $allowance }}" readonly></td>
                      <td><input type="number" step="0.01" min="0" class="form-control deduction" name="payrolls[{{ $index }}][deduction]" value="{{ $deduction }}" readonly></td>
                      <td><input type="text" class="form-control total" value="{{ $total }}"   name="payrolls[{{ $index }}][total]"readonly></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>

              <div class="row mt-3">
                <div class="col-md-4 offset-md-8 text-end">
                  <label class="form-label">Net Total</label>
                  <input type="text" class="form-control" id="grandTotal" name="net_total" value="{{ $calculation->net_total }}" readonly>
                </div>
              </div>

              <button type="submit" class="btn btn-primary mt-3">Update Payroll</button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  function calculateTotals() {
    let grandTotal = 0;
    $('tbody tr').each(function () {
      const basic = parseFloat($(this).find('.basic').val()) || 0;
      const allowance = parseFloat($(this).find('.allowance').val()) || 0;
      const deductionInput = $(this).find('.deduction').val();
      const deduction = deductionInput === '' ? 0 : parseFloat(deductionInput);
      const total = basic + allowance - deduction;

      $(this).find('.total').val(total.toFixed(2));
      grandTotal += total;
    });

    $('#grandTotal').val(grandTotal.toFixed(2));
  }

  $(document).ready(function () {
    calculateTotals();
    $(document).on('input', '.deduction', function () {
      calculateTotals();
    });
  });
</script>
@endsection
