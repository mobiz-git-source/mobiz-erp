@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after { content:" *"; color: red; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Monthly Factory Overheads</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('overheads.monthly.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">



<br>

@if ($errors->any())
<div class="alert alert-danger">
    <ul>
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form action="{{ route('overheads.monthly.update', ['year' => $year, 'month' => $month]) }}" method="POST">
        @csrf
    @method('PUT')
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
    <input type="hidden" name="store_id" value="{{ $storeId }}">

    <div class="row">

       <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Year</label>
        <div class="col-sm-9">
            <input type="number" class="form-control" name="year" value="{{ $year }}" required>
        </div>
    </div>
</div>

    <div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">Month</label>
        <div class="col-sm-9">
            <select class="form-control" name="month" required>
                <option value="">Select Month</option>
                @php
                    $months = [
                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                    ];
                    $currentMonth = $month; // Save the current month value
                @endphp
                @foreach($months as $monthNumber => $monthText)
                    <option value="{{ $monthNumber }}" {{ old('month', $currentMonth) == $monthNumber ? 'selected' : '' }}>
                        {{ $monthText }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

        <!-- Overheads Table -->
        <div class="col-md-12">
            <table class="table table-bordered" id="overheads-table">
                <thead>
                    <tr>
                        <th>Overhead Name</th>
                        <th>Amount</th>
                    </tr>
                </thead>
              <tbody>
    @foreach($overheads as $oh)
    <tr>
        <td>{{ $oh->overhead_name }}</td>
        <td>
            @php
                $amount = isset($existingData[$oh->id]) ? $existingData[$oh->id]->amount : 0;
            @endphp
            <input type="number" step="0.01" class="form-control amount-input"
                   name="amount[{{ $oh->id }}]" 
                   value="{{ old('amount.' . $oh->id, $amount) }}" 
                   required>
        </td>
    </tr>
    @endforeach
</tbody>

                <!-- Grand Total Row -->
                <tfoot>
                    <tr>
                        <th style="text-align: right;">Grand Total:</th>
                        <th>
                            <input type="text" id="grand-total" class="form-control" 
                                   value="{{ number_format($existingData->sum('amount'), $currencyDecimals) }}" 
                                   readonly>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

    </div>

    <div class="submitbutton">
        <button type="submit" class="btn btn-primary mb-2 submit">
            Update <i class="fas fa-save"></i>
        </button>
        
        <!-- Delete Button with Confirmation -->
        <button type="button" class="btn btn-danger mb-2" 
                onclick="confirmDelete()">
            Delete <i class="fas fa-trash"></i>
        </button>
    </div>

</form>

<!-- Delete Form (Hidden) -->
<form id="deleteForm" 
      action="{{ route('overheads.monthly.destroy', ['year' => $year, 'month' => $month]) }}" 
      method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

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
    function calculateTotal() {
        let total = 0;

        document.querySelectorAll('.amount-input').forEach(input => {
            let value = parseFloat(input.value) || 0;
            total += value;
        });

        document.getElementById('grand-total').value = total.toFixed(currencyDecimals);
    }

    // Calculate on every input change
    document.querySelectorAll('.amount-input').forEach(input => {
        input.addEventListener('input', calculateTotal);
    });

    // Initialize total calculation on page load
    document.addEventListener('DOMContentLoaded', calculateTotal);

    // Delete Confirmation
    function confirmDelete() {
        if (confirm('Are you sure you want to delete this month\'s data? This action cannot be undone.')) {
            document.getElementById('deleteForm').submit();
        }
    }
</script>
@endsection