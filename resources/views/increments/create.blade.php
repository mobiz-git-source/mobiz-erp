@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    #componentTable td {
        padding: 0;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 5px;
    }
</style>


<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Add Increments</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('payroll-increment-index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div><br />
                    @endif

                    <form action="{{ route('payroll.increment.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">


    <div class="row">
    <div class="col-md-4">
        <label><strong>Employee</strong></label>
        <select name="employee_id" class="form-control" id="employee_select">
            <option value="">Select Employee</option>
            @foreach ($employees as $emp)
                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4">
        <label><strong>Joining Date</strong></label>
        <input type="text" class="form-control" name="joining_date" id="joining_date" readonly>
    </div>

    <div class="col-md-4">
        <label><strong>Effective From Date</strong></label>
        <input type="date" class="form-control" name="effective_from_date" required>
    </div>
</div>
<br>

                        <div id="salary-section" style="display:none;" class="table-responsive">
                            <!-- Current Salary -->
                            <h4>Current Salary</h4>
                            <table class="table table-bordered ">
                                <thead>
                                    <tr><th>Component Type</th><th>Component Name</th><th>Amount</th></tr>
                                </thead>
                                <tbody id="current_salary"></tbody>
                            </table>
<br>
                            <!-- New Salary -->
                            <h4>New Salary</h4>
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr><th>Component Type</th><th>Component Name</th><th>Amount</th></tr>
                                </thead>
                                <tbody id="new_salary"></tbody>
                                <tfoot id="new_salary_footer"></tfoot>
                            </table>

                            <!-- Add Allowance Row -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <label><strong>Allowances</strong></label>
                                    <table class="table table-bordered" id="allowance_table">
                                        <thead>
                                            <tr>
                                                <th>Allowance</th>
                                                <th>Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="allowance_body">
                                            <!-- JS Generated Rows -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">Add Row</button>
                                </div>
                            </div>
                            <br>
                            <button type="submit" class="btn btn-success">Submit Increment</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function () {
        $('#employee_select').select2({
            placeholder: "Select an employee",
            allowClear: true
        });
    });

    let rowIndex = 0;
    let baseUrl = "{{ url('/') }}";

    function calculateNetPay() {
        let total = 0;

        // Basic Amount
        const basic = parseFloat($("input[name='basic_amount']").val()) || 0;
        total += basic;

        // Existing Allowances
        $("input[name^='existing_allowances'][name$='[amount]']").each(function () {
            const val = parseFloat($(this).val()) || 0;
            total += val;
        });

        // New Allowances
        $("input[name^='new_allowances'][name$='[amount]']").each(function () {
            const val = parseFloat($(this).val()) || 0;
            total += val;
        });

        // Update Net Pay
        $("#new_salary_footer").html(`
            <tr>
                <td colspan="2"><strong>Net Pay</strong></td>
                <td><strong>${total.toFixed(2)}</strong></td>
            </tr>
        `);
    }

    $('#employee_select').change(function () {
        let employeeId = $(this).val();
        if (employeeId) {
            $.ajax({
                url: `${baseUrl}/payroll-fetch-salary/${employeeId}`,
                method: 'GET',
             success: function (res) {
    $('#salary-section').show();

    // Set Joining Date
    $('#joining_date').val(res.contract_start_date ?? '');

    let current = '', updated = '';
    let totalCurrent = 0;
//  let basicName = res.basic_component_name ?? 'N/A';
    // Basic
current += `
<tr>
    <td>Basic</td>
    <td>${res.basic_component}</td>
    <td>${res.basic_amount}</td>
</tr>`;

updated += `
<tr>
    <td>Basic</td>
    <td>${res.basic_component}</td>
    <td>
        <input type="number"
               name="basic_amount"
               class="form-control"
               step="any" />

        <input type="hidden"
               name="basic_component_id"
               value="${res.basic_component_id}">
    </td>
</tr>`;


    totalCurrent += parseFloat(res.basic_amount);

    res.allowances.forEach((al, i) => {
        current += `<tr><td>Allowance</td><td>${al.name}</td><td>${al.amount}</td></tr>`;
        updated += `<tr><td>Allowance</td><td>${al.name}</td>
            <td>
                <input type="number" name="existing_allowances[${i}][amount]" class="form-control" placeholder="Enter new amount" step="any" />
                <input type="hidden" name="existing_allowances[${i}][id]" value="${al.id}" />
            </td></tr>`;
        totalCurrent += parseFloat(al.amount);
    });

    current += `<tr><td colspan="2"><strong>Net Pay</strong></td><td><strong>${totalCurrent.toFixed(2)}</strong></td></tr>`;

    $('#current_salary').html(current);
    $('#new_salary').html(updated);
    $('#new_salary_footer').html('');
    setTimeout(calculateNetPay, 100); // calculate new total after DOM loads
}
            });
        }
    });

    // Add new allowance row
    $('#add_allowance_row').click(function () {
        let html = `
        <tr>
            <td>
                <select name="new_allowances[${rowIndex}][name]" class="form-control">
                    <option value="">Select Allowance</option>
                    @foreach ($allowance_masters as $allowance)
                        <option value="{{ $allowance->id }}">{{ $allowance->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" name="new_allowances[${rowIndex}][amount]" class="form-control" step="any" /></td>
            <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
        </tr>`;
        $('#allowance_body').append(html);
        rowIndex++;
        setTimeout(calculateNetPay, 100);
    });

    // Remove row event
    $(document).on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateNetPay();
    });

    // Recalculate on input
    $(document).on('input', "input[name='basic_amount'], input[name^='existing_allowances'][name$='[amount]'], input[name^='new_allowances'][name$='[amount]']", calculateNetPay);
</script>
@endsection
