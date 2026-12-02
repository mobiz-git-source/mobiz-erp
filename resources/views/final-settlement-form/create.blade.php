@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
  .required:after {
    content:" *";
    color: red;
  }

  /* Force select2 box to match Bootstrap form-control sizing & vertical-center its contents.
     We center via flexbox (height:100% of parent) rather than relying on line-height
     exactly matching a pixel height — that was fragile and let the text drift to the
     bottom of the box once the outer height got synced by JS to the theme's real value. */
  .select2-container {
    width: 100% !important;
  }
  .select2-container .select2-selection--single {
    height: 38px !important; /* fallback; overridden precisely by JS to match #type */
    border: 1px solid #ced4da !important;
    border-radius: 0.25rem !important;
    padding: 0 !important;
    display: flex !important;
    align-items: center !important;
    box-sizing: border-box !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__rendered {
    display: flex !important;
    align-items: center !important;
    height: 100% !important;
    line-height: normal !important;
    padding-left: 12px !important;
    padding-right: 40px !important;
    color: #495057 !important;
    box-sizing: border-box !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__arrow {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    height: 100% !important;
    top: 0 !important;
    right: 6px !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__clear {
    position: absolute !important;
    top: 50% !important;
    right: 28px !important;
    transform: translateY(-50%) !important;
    margin-right: 0 !important;
    line-height: normal !important;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Final settlement</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('final-settlement.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
<div class="col-md-12 heading text-right">
                             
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

          <form method="POST" action="{{ route('final-settlement.store') }}">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ old('idempotency_token', $idempotencyToken ?? \Illuminate\Support\Str::uuid()) }}">

            <div class="row">
              <!-- Employee -->
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Employee</label>
                  <select class="form-control select2" id="employee_id" name="employee_id" required>
                    <option value="">Select Employee</option>
                    @foreach($employees as $employee)
                      <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <!-- Type -->
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Type</label>
                  <select class="form-control" name="type" id="type" required>
                    <option value="">Select Type</option>
                    <option value="Resigned">Resigned</option>
                    <option value="Terminated">Terminated</option>
                  </select>
                </div>
              </div>

              <!-- Resign Date -->
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Resign Date</label>
                  <input type="date" class="form-control" name="resign_date" id="resign_date" required>
                </div>
              </div>

              <!-- Last Working Date -->
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Last Working Date</label>
                  <input type="date" class="form-control" name="last_working_date" id="last_working_date" required>
                </div>
              </div>
            </div>

            <!-- Salary Details -->
            <div id="salary-details-section" style="display:none;" class="mt-5">
              <h5>Salary Details</h5>
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>Component Type</th>
                    <th>Component Name</th>
                    <th class="text-end">Amount</th>
                  </tr>
                </thead>
                <tbody id="salary-details-body">
                </tbody>
               
              </table>
              <input type="hidden" id="original-net-pay"  >
              <input type="hidden" id="final-net-pay" name="total_amount">


            </div>

            <!-- Allowance and Deduction Selection -->
            <div class="row mt-4">
              <div class="col-md-12">
                <label><strong>Allowances & Deductions</strong></label>
                <table class="table table-bordered" id="allowance_table">
                  <thead>
                    <tr>
                      <th>Type</th>
                      <th>Name</th>
                      <th>Amount</th>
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
                            <option value="{{ $allowance->id }}" data-type="Allowance">{{ $allowance->name }}</option>
                          @endforeach
                          @foreach ($allowance_deduction as $deduction)
                            <option value="{{ $deduction->id }}" data-type="Deduction">{{ $deduction->name }}</option>
                          @endforeach
                        </select>
                      </td>
                      <td>
                        <input type="number" name="allowances[0][amount]" class="form-control allowance-amount" placeholder="Enter Amount">
                      </td>
                      <td>
                        <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">Add Row</button>
              </div>
            </div>
  <div class="mt-4">
        <label>Total Amount</label>
        <input type="text" id="totalAmount" name="totalAmount" class="form-control" readonly>
    </div>
            <div class="mt-3">
              <button type="submit" class="btn btn-primary">Submit</button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
 $(document).ready(function () {
    $('.select2').select2({
        placeholder: "Select Employee",
        allowClear: true
    });

    // Match the select2 box height exactly to the theme's real form-control height,
    // instead of guessing a fixed px value that may not match this theme.
    // Measuring on document.ready can fire before the theme's stylesheet has
    // fully painted, giving a transitional (smaller) height that "snaps back"
    // a moment later. So we measure on window load, and again shortly after
    // as a safety net for any late-loading CSS/fonts.
    function syncSelect2Height() {
        var refHeight = $('#type').outerHeight(); // a plain .form-control select, same row
        if (!refHeight) return;
        // Set height as an INLINE style with !important. The theme's own select2 CSS
        // appears to use a more specific selector + !important, which beats a plain
        // external stylesheet rule from us regardless of load order. An inline
        // !important always wins over any external stylesheet !important, so this
        // is the reliable way to force the match.
        document.querySelectorAll('.select2-container .select2-selection--single').forEach(function (el) {
            el.style.setProperty('height', refHeight + 'px', 'important');
        });
    }

    $(window).on('load', syncSelect2Height);
    setTimeout(syncSelect2Height, 100);
    setTimeout(syncSelect2Height, 300);
    setTimeout(syncSelect2Height, 1000);
    $(window).on('resize', syncSelect2Height);
    $('.select2').on('select2:open select2:select select2:unselect select2:clear', syncSelect2Height);

    // Store employee ID when selected
    let selectedEmployeeId = null;
    
    $('#employee_id').on('change', function () {
        selectedEmployeeId = $(this).val();
        // Hide salary details until last working date is selected
        $('#salary-details-section').hide();
    });

    // Fetch salary details when last working date is selected
   $('#last_working_date').on('change', function () {
    const lastWorkingDate = $(this).val();

    if (selectedEmployeeId && lastWorkingDate) {
        $.ajax({
            url: "{{ route('final-settlement.salary-details') }}",
            type: 'GET',
            data: {
                employee_id: selectedEmployeeId,
                last_working_date: lastWorkingDate
            },
            success: function (response) {
                if (response.success) {
            
                    $('#salary-details-section').show();
                    $('#salary-details-body').html(response.html);
                    $('#net-pay-cell').text(response.net_pay);
                
                    $('#original-net-pay').val(response.net_pay_raw);
                    calculateNetPay();
                     calculateTotal();
                } else {
                    $('#salary-details-section').hide();
                }
            },
            error: function () {
                alert('Failed to fetch salary details.');
                $('#salary-details-section').hide();
            }
        });
    } else {
        $('#salary-details-section').hide();
    }
});

});

  let allowanceIndex = 1;

  const allOptions = `
    <option value="">Select Name</option>
    @foreach ($allowance_allowance as $allowance)
      <option value="{{ $allowance->id }}" data-type="Allowance">{{ $allowance->name }}</option>
    @endforeach
    @foreach ($allowance_deduction as $deduction)
      <option value="{{ $deduction->id }}" data-type="Deduction">{{ $deduction->name }}</option>
    @endforeach
  `;

  function updateNameOptions(selectElement, type) {
    let options = $(allOptions).filter(function () {
      return !type || $(this).data('type') === type || $(this).val() === "";
    });
    selectElement.html(options);
  }

  $('#add_allowance_row').click(function () {
    let row = `
      <tr>
        <td>
          <select class="form-control type-select" name="allowances[${allowanceIndex}][type]">
            <option value="">Select Type</option>
            <option value="Allowance">Allowance</option>
            <option value="Deduction">Deduction</option>
          </select>
        </td>
        <td>
          <select name="allowances[${allowanceIndex}][name]" class="form-control name-select">
            ${allOptions}
          </select>
        </td>
        <td>
          <input type="number" name="allowances[${allowanceIndex}][amount]" class="form-control allowance-amount" placeholder="Enter Amount">
        </td>
        <td>
          <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
        </td>
      </tr>`;
    $('#allowance_body').append(row);
    allowanceIndex++;
  });

  $(document).on('change', '.type-select', function () {
    let type = $(this).val();
    let nameSelect = $(this).closest('tr').find('.name-select');
    updateNameOptions(nameSelect, type);
    calculateNetPay();
  });

  // $(document).on('input', '.allowance-amount', function () {
  //   calculateNetPay();
  // });

  $(document).on('click', '.remove-row', function () {
    $(this).closest('tr').remove();
    calculateTotal();
    calculateNetPay();
  });

function calculateNetPay() {
  let originalNetPay = parseFloat($('#original-net-pay').val()) || 0;
  let adjustmentTotal = 0;

  $('#allowance_body tr').each(function () {
    const type = $(this).find('.type-select').val();
    const amount = parseFloat($(this).find('.allowance-amount').val()) || 0;

    if (type === 'Allowance') {
      adjustmentTotal += amount;
    } else if (type === 'Deduction') {
      adjustmentTotal -= amount;
    }
  });

  const finalNetPay = originalNetPay + adjustmentTotal;

  $('#net-pay-cell').text(finalNetPay.toFixed(2));
  $('#final-net-pay').val(finalNetPay.toFixed(2));  // <-- Set hidden input
  $("#totalAmount").val(finalNetPay.toFixed(2));
    calculateTotal();
}


// Function to calculate totalAmount
function calculateTotal() {
    let netPay = parseFloat($('#final-net-pay').val()) || 0;
    let extraAllowances = 0;

    $(".allowance-amount").each(function () {
        extraAllowances += parseFloat($(this).val()) || 0;
    });

    $("#totalAmount").val((netPay + extraAllowances).toFixed(2));
}
  // On allowance amount change
$(document).on('input', '.allowance-amount', calculateTotal);
$('#add_allowance_row').click(function () {
    // add row...
    allowanceIndex++;
    calculateTotal();
});
</script>

@endsection