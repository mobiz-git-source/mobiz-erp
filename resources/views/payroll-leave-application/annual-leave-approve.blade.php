@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content: " *";
    color: red;
  }

  .text-right {
    text-align: right;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Approve Annual Leave: {{ $leave->payroll->name ?? '' }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

          <!-- Messages -->

            @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Validation Error!</strong>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <strong>Success!</strong> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          

          <h5>
            From Date: {{ sys_date($leave->from_date) }}
            To Date: {{ sys_date($leave->to_date) }}
          </h5>
          @if (!isset($salaryError))
        <form method="POST" action="{{ route('payroll.leave.annual.approve.final', $leave->id) }}">
          @csrf

            <!-- Salary Details -->
            <div id="salary-details-section" class="mt-4">
              <h5>Salary Details</h5>

              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>Type</th>
                    <th>Name</th>
                    <th class="text-right">Amount</th>
                    <th>Employee</th>
                    <th>Calculation</th>
                  </tr>
                </thead>

                <tbody>
                  @forelse ($salaryRows as $index => $row)
                    <tr @if(($row['amount'] ?? 0) == 0) style="display:none;" @endif>
                      <td>
                        {{ $row['type'] }}
                        <input type="hidden" name="salaryRows[{{ $index }}][type]" value="{{ $row['type'] }}">
                        <input type="hidden" name="salaryRows[{{ $index }}][row_type]" value="{{ $row['type'] }}">
                      </td>

                      <td>
                        {{ $row['name'] }}
                        <input type="hidden" name="salaryRows[{{ $index }}][name]" value="{{ $row['name'] }}">
                        <input type="hidden" name="salaryRows[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
                      </td>

                      <td class="text-right">
                        {{ number_format($row['amount'],  $currencyDecimals) }}
                        <input type="hidden" name="salaryRows[{{ $index }}][amount]" value="{{ $row['amount'] }}">
                      </td>

                      <td>
                        {{ $row['employeeName'] }}
                        <input type="hidden" name="salaryRows[{{ $index }}][employeeName]" value="{{ $row['employeeName'] }}">
                      </td>

                      <td style="font-size: 12px; color: #6c757d;">
                        {{ $row['calculation'] ?? '-' }}                  
                      <input type="hidden"
                            name="salaryRows[{{ $index }}][calculation]"
                            value="{{ $row['calculation'] ?? '' }}">
                      <input type="hidden" name="salaryRows[{{ $index }}][source_type]" value="{{ $row['source_type'] ?? '' }}">
                      <input type="hidden" name="salaryRows[{{ $index }}][source_id]" value="{{ $row['source_id'] ?? '' }}">
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="text-center">No data found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <!-- Allowance & Deduction -->
            <div class="mt-4">
              <h5>Allowances & Deductions</h5>

              <table class="table table-bordered" id="allowance_table">
                <thead>
                  <tr>
                    <th>Type</th>
                    <th>Name</th>
                    <th class="text-right">Amount</th>
                    <th>Remarks</th>
                    <th>Action</th>
                  </tr>
                </thead>

                <tbody id="allowance_body">
                  <tr>
                    <td>
                      <select class="form-control type-select" name="allowances[0][type]">
                        <option value="">Select Type</option>
                        <option value="Allowance">Allowance</option>
                        <option value="Deduction">Deduction</option>
                      </select>
                    </td>

                    <td>
                      <select name="allowances[0][name]" class="form-control name-select">
                        <option value="">Select Name</option>
                        @foreach ($allowance_allowance as $allowance)
                          <option value="{{ $allowance->id }}">{{ $allowance->name }}</option>
                        @endforeach

                        @foreach ($allowance_deduction as $deduction)
                          <option value="{{ $deduction->id }}">{{ $deduction->name }}</option>
                        @endforeach
                      </select>
                    </td>

                    <td class="text-right">
                      <input type="number"
                                  name="allowances[0][amount]"
                                  class="form-control allowance-amount"
                                  placeholder="Enter Amount"
                                  min="0"
                                  step="0.01">                    
                    </td>
                    <td>
                    <input type="text"
                          name="allowances[0][calculation]"
                          class="form-control"
                          placeholder="Remarks">
                  </td>

                    <td>
                      <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                    </td>
                  </tr>
                </tbody>
              </table>

              <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">
                Add Row
              </button>
            </div>

            <!-- Total -->
            <div class="mt-4">
              <label>Total Amount</label>
              <input type="text" id="totalAmount" name="totalAmount" class="form-control" readonly>
            </div>

            <!-- Submit -->
            <div class="mt-4">
              <button type="submit" class="btn btn-success">Confirm & Approve</button>
              <a href="{{ route('payroll.leave.application') }}" class="btn btn-secondary">Cancel</a>
            </div>

          </form>
          @else
            {{-- (2026-11-28) the reason was set but never shown: the page looked empty --}}
            <div class="alert alert-warning mt-3">
              <b>This leave cannot be approved yet.</b><br>{{ $salaryError }}<br>
              <small>Salary for this employee is already calculated past the leave start date. Delete or recalculate that payroll for the employee first, then open this approval again.</small>
            </div>
            <a href="{{ route('payroll.leave.application') }}" class="btn btn-secondary mt-3">
              Back to Leave List
            </a>
          @endif

        </div>
      </div>
    </div>
  </div>
</div>
@endsection


@section('script')
<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
  let rowIndex = 1;

  $('#add_allowance_row').click(function () {
    let newRow = `
      <tr>
        <td>
          <select class="form-control type-select" name="allowances[${rowIndex}][type]">
            <option value="">Select Type</option>
            <option value="Allowance">Allowance</option>
            <option value="Deduction">Deduction</option>
          </select>
        </td>

        <td>
          <select name="allowances[${rowIndex}][name]" class="form-control name-select">
            <option value="">Select Name</option>
            @foreach ($allowance_allowance as $allowance)
              <option value="{{ $allowance->id }}">{{ $allowance->name }}</option>
            @endforeach

            @foreach ($allowance_deduction as $deduction)
              <option value="{{ $deduction->id }}">{{ $deduction->name }}</option>
            @endforeach
          </select>
        </td>

        <td class="text-right">
        <input type="number"
                    name="allowances[${rowIndex}][amount]"
                    class="form-control allowance-amount"
                    placeholder="Enter Amount"
                    min="0"
                    step="0.01">  
        </td>
        <td>
          <input type="text"
                name="allowances[${rowIndex}][calculation]"
                class="form-control"
                placeholder="Remarks">
        </td>

        <td>
          <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
        </td>
      </tr>
    `;

    $('#allowance_body').append(newRow);
    rowIndex++;
  });

  $(document).on('click', '.remove-row', function () {
    $(this).closest('tr').remove();
    calculateTotal();
  });

  function calculateTotal() {
    let salaryTotal = 0;
    let allowanceTotal = 0;

    // -----------------------------
    // 1. Salary rows (with deduction support)
    // -----------------------------
    $("input[name^='salaryRows'][name$='[amount]']").each(function () {
      let $row = $(this).closest("tr");
      let type = $row.find("input[name$='[row_type]']").val();
      let amount = parseFloat($(this).val()) || 0;

      if (type === "Deduction") {
        salaryTotal -= amount;
      } else {
        salaryTotal += amount;
      }
    });

    // -----------------------------
    // 2. Allowances / Deductions (NEW rows)
    // -----------------------------
    $("#allowance_body tr").each(function () {
      let amount = parseFloat($(this).find(".allowance-amount").val()) || 0;
      let type = ($(this).find(".type-select").val() || "").trim();

      if (!amount) return;

      if (type === "Deduction") {
        allowanceTotal -= amount;
      } else if (type === "Allowance") {
        allowanceTotal += amount;
      }
    });

    // -----------------------------
    // 3. Final total
    // -----------------------------
    $("#totalAmount").val((salaryTotal + allowanceTotal).toFixed(currencyDecimals));
  }
  

  $(document).ready(function () {
    calculateTotal();
  });

  $(document).on("input", ".allowance-amount", function () {
      let val = parseFloat($(this).val());

      if (val < 0) {
        $(this).val(0);
      }

      calculateTotal();
    });

  $(document).on("change", ".type-select", function () {
  calculateTotal();
});
</script>
@endsection