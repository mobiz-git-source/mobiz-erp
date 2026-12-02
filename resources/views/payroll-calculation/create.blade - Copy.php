@extends('layouts.layout')

@section('content')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row mb-3">
            <div class="col-md-6">
              <h4 class="card-title">Create Payroll Calculation</h4>
            </div>
            <div class="col-md-6 text-end">
              <a href="{{ url('payroll-calculation-index') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
            </div>
          </div>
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
          

         

        


          <form action="{{ route('payroll-calculation.store') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="table-responsive" id="calculationSection" style="display: none;">
              <table class="table table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>S No</th>
                    <th>Emp Name</th>
                    <th>WPS</th>
                    <th style="text-align: right;">Basic</th>
                    <th style="text-align: right;">Allowances</th>
                    <th style="text-align: right;">Deductions</th>
                    <th style="text-align: right;">Commission</th>
                     <th style="text-align: right;">OT</th>
                    <th style="text-align: right;">Total</th>
                  </tr>
                </thead>
                <tbody> 
                  @foreach($payrolls as $index => $payroll)
                  @php
                    $basic = optional($payroll->salary->first())->basic_amount ?? 0;
                    $allowance = $payroll->allowances->sum('amount') ?? 0;
                    $deduction =$payroll->deduction->sum('amount') ?? 0;
                    $total = $basic + $allowance - $deduction;
                  @endphp
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                      {{ $payroll->name }}
                      <input type="hidden" name="payrolls[{{ $index }}][employee_name]" value="{{ $payroll->name }}">
                      <input type="hidden" name="payrolls[{{ $index }}][employee_id]" value="{{ $payroll->id }}">
                    </td>
                    <td>
                      {{ $payroll->wps }}
                    </td>
                    <td><input type="text" class="form-control basic" style="text-align: right;"  name="payrolls[{{ $index }}][basic]"></td>
                    <td><input type="text" class="form-control allowance" style="text-align: right;"  name="payrolls[{{ $index }}][allowance]" ></td>
                    <td><input type="text" class="form-control deduction" style="text-align: right;" name="payrolls[{{ $index }}][deduction]" ></td>
                    <td><input type="text"  class="form-control commission" style="text-align: right;" name="payrolls[{{ $index }}][commission]" ></td>
                    <td><input type="text" class="form-control ot" style="text-align: right;" name="payrolls[{{ $index }}][ot]"  ></td>
                    <td><input type="text" class="form-control total" style="text-align: right;" value="" name="payrolls[{{ $index }}][total]" ></td>
                  </tr>
                  @endforeach
                  <tfoot class="table-light font-weight-bold">
  <tr>
    <td colspan="3" class="text-right">Grand Total:</td>
    <td><input type="text" style="text-align: right;" class="form-control" id="total_basic" readonly></td>
    <td><input type="text" style="text-align: right;" class="form-control" id="total_allowance" readonly></td>
    <td><input type="text" style="text-align: right;" class="form-control" id="total_deduction" readonly></td>
    <td><input type="text" style="text-align: right;" class="form-control" id="total_commission" readonly></td>
    <td><input type="text" style="text-align: right;" class="form-control" id="total_ot" readonly></td>
    <td><input type="text" style="text-align: right;" class="form-control" id="grand_total" name="net_total" readonly></td>
  </tr>
</tfoot>
                </tbody>
              </table>

              <!-- <div class="row mt-3">
                <div class="col-md-4 offset-md-8 text-end">
                  <label class="form-label">Net Total</label>
                  <input type="text" class="form-control" id="grandTotal"  name="net_total"readonly>
                </div>
              </div> -->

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
function calculateTotals() {
    let basic = 0, allowance = 0, deduction = 0, commission = 0, ot = 0, total = 0;

    $('.basic').each(function() {
        basic += parseFloat($(this).val()) || 0;
    });
    $('.allowance').each(function() {
        allowance += parseFloat($(this).val()) || 0;
    });
    $('.deduction').each(function() {
        deduction += parseFloat($(this).val()) || 0;
    });
    $('.commission').each(function() {
        commission += parseFloat($(this).val()) || 0;
    });
    $('.ot').each(function() {
        ot += parseFloat($(this).val()) || 0;
    });

    // Update individual total per row
    $('tr').each(function() {
        let b = parseFloat($(this).find('.basic').val()) || 0;
        let a = parseFloat($(this).find('.allowance').val()) || 0;
        let d = parseFloat($(this).find('.deduction').val()) || 0;
        let c = parseFloat($(this).find('.commission').val()) || 0;
        let o = parseFloat($(this).find('.ot').val()) || 0;
        let rowTotal = b + a + c + o - d;

        $(this).find('.total').val(rowTotal.toFixed(2));
        total += rowTotal;
    });

    // Update footer totals
    $('#total_basic').val(basic.toFixed(2));
    $('#total_allowance').val(allowance.toFixed(2));
    $('#total_deduction').val(deduction.toFixed(2));
    $('#total_commission').val(commission.toFixed(2));
    $('#total_ot').val(ot.toFixed(2));
    $('#grand_total').val(total.toFixed(2));
}

// Trigger calculation when any input changes
$(document).on('input', '.basic, .allowance, .deduction, .commission, .ot', calculateTotals);

// Optionally run on page load
$(document).ready(calculateTotals);
</script>

<script>
  // function calculateTotals() {
  //   let grandTotal = 0;

  //   $('tbody tr').each(function () {
  //     const basic = parseFloat($(this).find('.basic').val()) || 0;
  //     const allowance = parseFloat($(this).find('.allowance').val()) || 0;
  //     const commission = parseFloat($(this).find('.commission').val()) || 0;
  //     const ot = parseFloat($(this).find('.ot').val()) || 0;
  //     const deductionInput = $(this).find('.deduction').val();
  //     const deduction = deductionInput === '' ? 0 : parseFloat(deductionInput);
  //     const total = basic + allowance  +commission + ot - deduction;

  //     $(this).find('.total').val(total.toFixed(2));
  //     grandTotal += total;
  //   });

  //   $('#grandTotal').val(grandTotal.toFixed(2));
  // }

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

    // Recalculate when deductions are changed
  $(document).on('input', '.deduction, .basic, .allowance, .commission, .ot', function () {
    calculateTotals();
});
  });
</script>
@endsection
