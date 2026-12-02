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
      <div class="mz-hero"><div><h1>Edit Increment</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('increment.index')])</div></div>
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

                    <form action="{{ route('payroll.increment.update', $increment->id) }}" method="POST">
                        @csrf
                        {{-- @method('PUT') if you prefer REST --}}
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="col-md-4">
                                <label><strong>Employee</strong></label>
                                <select name="employee_id" class="form-control" id="employee_select" disabled>
                                    @foreach ($employees as $emp)
                                        <option value="{{ $emp->id }}" 
                                            {{ $increment->payroll_id == $emp->id ? 'selected' : '' }}>
                                            {{ $emp->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="employee_id" value="{{ $increment->payroll_id }}">
                            </div>

                            <div class="col-md-4">
                                <label><strong>Joining Date</strong></label>
                                <input type="text" class="form-control" 
                                    name="joining_date" id="joining_date" 
                                    value="{{ $increment->joining_date }}" readonly>
                            </div>

                            <div class="col-md-4">
                                <label><strong>Effective From Date</strong></label>
                                <input type="date" class="form-control" 
                                    name="effective_from_date" 
                                    value="{{ $increment->effective_from_date }}" required>
                            </div>
                        </div>
                        <br>

                        <div id="salary-section" class="table-responsive">
                            <!-- Current Salary -->
                            <h4>Old Salary</h4>
                            <table class="table table-bordered ">
                                <thead>
                                    <tr><th>Component Type</th><th>Component Name</th><th>Old Amount</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($increment->details as $detail)
                                        <tr>
                                            <td>{{ $detail->type }}</td>
                                           <td>{{ $detail->allowance->name ?? 'N/A' }}</td>

                                            <td>{{ number_format($detail->old_amount, $currencyDecimals) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <!-- New Salary -->
                            <h4>New Salary</h4>
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr><th>Component Type</th><th>Component Name</th><th>New Amount</th></tr>
                                </thead>
                                <tbody>
                                    {{-- Basic --}}
                                  @php
    $basic = $increment->details->where('type', 'Basic')->first();
@endphp

<tr>
    <td>Basic</td>
    <td>{{ $basic->allowance->name ?? 'Basic' }}</td>
    <td>
        <input type="number"
               name="basic_amount"
               class="form-control"
               value="{{ $basic->new_amount ?? 0 }}"
               step="any">

        {{-- CRITICAL --}}
        <input type="hidden"
               name="basic_component_id"
               value="{{ $basic->component_id }}">

        <input type="hidden"
               name="old_basic"
               value="{{ $basic->old_amount ?? 0 }}">
    </td>
</tr>


                                    {{-- Existing Allowances --}}
                                    @foreach ($increment->details->where('type','Allowance') as $i => $al)
                                        <tr>
                                            <td>Allowance</td>
                                           <td>{{ $al->allowance->name ?? '-' }}</td>
                                            <td>
                                                <input type="number" 
                                                    name="existing_allowances[{{ $i }}][amount]" 
                                                    class="form-control"
                                                    value="{{ $al->new_amount ?? 0 }}" step="any" />
                                                <input type="hidden" 
                                                    name="existing_allowances[{{ $i }}][id]" 
                                                    value="{{ $al->component_id }}">
                                                <input type="hidden" 
                                                    name="existing_allowances[{{ $i }}][old_amount]" 
                                                    value="{{ $al->old_amount }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot id="new_salary_footer">
                                    <tr>
                                        <td colspan="2"><strong>Net Pay</strong></td>
                                        <td><strong>{{ number_format($increment->total, $currencyDecimals) }}</strong></td>
                                    </tr>
                                </tfoot>
                            </table>

                            <!-- Add New Allowance Row -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <label><strong>New Allowances</strong></label>
                                    <table class="table table-bordered" id="allowance_table">
                                        <thead>
                                            <tr>
                                                <th>Allowance</th>
                                                <th>Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="allowance_body">
                                            <!-- New rows will be appended via JS -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">Add Row</button>
                                </div>
                            </div>
                            <br>
                            <button type="submit" class="btn btn-success">Update Increment</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    let rowIndex = 0;

    // Add new allowance row dynamically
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
    });

    // Remove row
    $(document).on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
    });
</script>
<script>
function recalcNetPay() {
    let total = 0;

    // Basic
    total += parseFloat($("input[name='basic_amount']").val()) || 0;

    // Existing allowances
    $("input[name^='existing_allowances'][name$='[amount]']").each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    // New allowances
    $("input[name^='new_allowances'][name$='[amount]']").each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    $("#new_salary_footer").html(`
        <tr>
            <td colspan="2"><strong>Net Pay</strong></td>
            <td><strong>${total.toFixed(2)}</strong></td>
        </tr>
    `);
}

// Recalculate on change
$(document).on('input', 
    "input[name='basic_amount'], input[name^='existing_allowances'], input[name^='new_allowances']",
    recalcNetPay
);

// After adding / removing rows
$('#add_allowance_row').click(() => setTimeout(recalcNetPay, 100));
$(document).on('click', '.remove-row', recalcNetPay);
</script>

@endsection
