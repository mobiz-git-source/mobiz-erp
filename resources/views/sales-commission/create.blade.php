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
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Commission</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('sales-commission')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger">
              {{ session('error') }}
            </div>
          @endif

          <div class="mb-3">
            <div><strong>Sales Commission for {{ $month }} {{ $year }}</strong></div>
            @if (!empty($periodStart) && !empty($periodEnd))
              <div class="text-muted mt-1">
                Calculated for the salary period
                <strong>{{ \Carbon\Carbon::parse($periodStart)->format('d/m/Y') }}</strong>
                to
                <strong>{{ \Carbon\Carbon::parse($periodEnd)->format('d/m/Y') }}</strong>
                (up to salary date)
              </div>
            @endif
          </div>
  <button onclick="exportTableToExcel('commissionTable')" class="btn btn-success mb-2">Export to Excel</button>
          <form action="{{ route('sales-commission-store') }}" method="POST">
            @csrf
                <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="year" value="{{ $year }}">

            <div class="table-responsive" id="calculationSection">
            

              <table class="table table-bordered" id="commissionTable">
                <thead>
                  <tr>
                
                       
                    <th>Sales Executive</th>
                 <th>Commission Type</th>
                    <th style="text-align: right;">Total Sales</th> 
                    <!-- <th style="text-align: right;">Total Sales Return</th>  -->
                    <th  style="text-align: right;">Total Collection</th>
                    <th  style="text-align: right;">Commission</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($commissionData as $index => $row)
                    <tr>
                     
                        <input type="hidden" name="data[{{ $index }}][user_id]" value="{{ $row['user_id'] }}">
                        <input type="hidden" name="data[{{ $index }}][total_amount]" value="{{ $row['total_amount'] }}">
                        <input type="hidden" name="data[{{ $index }}][commission_type]" value="{{ $row['commission_type'] }}">
                        
                      <td>{{ $row['user_name'] }}</td>
                          <td>{{ $row['commission_type'] }}</td>
                      <td  style="text-align: right;">{{ number_format($row['sales_net'], $currencyDecimals) }}</td>
                       <!-- <td  style="text-align: right;">{{ number_format($row['sales_return_total'], 2) }}</td> -->
                      <td  style="text-align: right;">{{ number_format($row['total_amount'], $currencyDecimals) }}</td>
                      <td style="text-align: right; vertical-align: middle;">
                          <input type="text" 
                                class="commission-input commission-display form-control" 
                                name="data[{{ $index }}][commission]" 
                                value="{{ number_format($row['commission'], $currencyDecimals) }}"
                                style="border: 1px solid #dee2e6; text-align: right; background: transparent; box-shadow: none; font-weight: bold; padding: 0; padding-right: 6px; border-radius: 4px;">
                          <div style="font-size: 11px; color: #6c757d; margin-top: 2px;">Rate: {{ number_format(($row['percentage'] ?? 0) * 100, $currencyDecimals) }}%</div>
                      </td>
                     <td>
  <a href="{{ route('sales-commission.detail', ['user_id' => $row['user_id'], 'month' => $month, 'year' => $year,'commission_type' => $row['commission_type']]) }}" target="_blank" class="btn btn-sm btn-info">
    View Detail
  </a>
</td>
                    </tr>
                  @empty
                  
                  @endforelse
                  <tr>
                
                       <td  style="text-align: right;"></td>
                        <td  style="text-align: right;">Total</td>
                      <td style="text-align: right;">
  <!-- <input type="text" class="form-control" id="sales_total_formatted" readonly
     style="border: none; text-align: right; background: transparent; box-shadow: none; font-weight: bold;"> -->
  <input type="hidden" id="sales_total" name="sales_total">
</td>
<td style="text-align: right;">
  <!-- <input type="text" class="form-control" id="collection_total_formatted" readonly
    style="border: none; text-align: right; background: transparent; box-shadow: none; font-weight: bold;"> -->
  <input type="hidden" id="collection_total" name="collection_total">
</td>
<td style="text-align: right;">
  <input type="text" class="form-control" id="commission_total_formatted" readonly
    style="border: none; text-align: right; background: transparent; box-shadow: none; font-weight: bold;">
  <input type="hidden" id="commission_total" name="commission_total">
</td>
                    <td></td>
                </tr>
                </tbody>
              </table>


              <button type="submit" class="btn btn-primary mt-3">Send for Approval</button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<!-- JavaScript Section -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
$(document).ready(function () {
    let totalCommission = 0;
    let totalCollection = 0;
    let totalSales = 0;
    const formatter = new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    @foreach ($commissionData as $row)
        totalCommission += parseFloat({{ $row['commission'] }});
        totalCollection += parseFloat({{ $row['total_amount'] }});
        totalSales += parseFloat({{ $row['sales_total'] }});
    @endforeach

    $('#commission_total_formatted').val(formatter.format(totalCommission));
    $('#commission_total').val(totalCommission.toFixed(currencyDecimals));

    // Format commission inputs with commas on page load
    $('.commission-display').each(function () {
        let rawValue = $(this).val();
        // Remove any existing commas and convert to number
        let cleanValue = rawValue.replace(/,/g, '');
        let numValue = parseFloat(cleanValue);
        if (!isNaN(numValue)) {
            $(this).val(formatter.format(numValue));
        }
    });

    // Handle input focus - remove commas for editing
    $(document).on('focus', '.commission-display', function () {
        let currentValue = $(this).val();
        // Remove commas
        let cleanValue = currentValue.replace(/,/g, '');
        let numValue = parseFloat(cleanValue);
        if (!isNaN(numValue)) {
            $(this).val(numValue.toFixed(currencyDecimals));
        } else {
            $(this).val('');
        }
    });

    // Handle input blur - add commas back
    $(document).on('blur', '.commission-display', function () {
        let currentValue = $(this).val();
        // Remove any non-numeric characters except decimal point and minus sign
        let cleanValue = currentValue.replace(/[^0-9.-]/g, '');
        let numValue = parseFloat(cleanValue);
        if (!isNaN(numValue) && numValue !== 0) {
            $(this).val(formatter.format(numValue));
            
            // Update totals when commission value changes
            updateTotals();
        } else {
            $(this).val(formatter.format(0));
            updateTotals();
        }
    });
    
    // Function to update totals when commissions are edited
    function updateTotals() {
        let newTotalCommission = 0;
        $('.commission-display').each(function() {
            let value = $(this).val();
            let cleanValue = value.replace(/,/g, '');
            let numValue = parseFloat(cleanValue);
            if (!isNaN(numValue)) {
                newTotalCommission += numValue;
            }
        });
        
        $('#commission_total_formatted').val(formatter.format(newTotalCommission));
        $('#commission_total').val(newTotalCommission.toFixed(currencyDecimals));
    }
});
</script>

<script>
function exportTableToExcel(tableID, filename = 'Sales_Commission.xlsx') {
    // Get and clone the original table
    const table = document.getElementById(tableID);
    const clonedTable = table.cloneNode(true);
    
    // Process all input fields in the cloned table
    const inputs = clonedTable.querySelectorAll('input');
    inputs.forEach(input => {
        if (input.type === 'text' || input.type === 'hidden') {
            // For commission inputs, get the raw numeric value without commas
            if (input.classList && input.classList.contains('commission-display')) {
                let rawValue = input.value.replace(/,/g, '');
                let numValue = parseFloat(rawValue);
                if (!isNaN(numValue)) {
                    const span = document.createElement('span');
                    span.textContent = numValue.toFixed(2);
                    input.parentNode.replaceChild(span, input);
                } else {
                    const span = document.createElement('span');
                    span.textContent = '0.00';
                    input.parentNode.replaceChild(span, input);
                }
            } else {
                // For other text inputs (like totals)
                let value = input.value;
                // Remove commas for numeric values
                if (value && value.includes(',')) {
                    value = value.replace(/,/g, '');
                }
                const span = document.createElement('span');
                span.textContent = value;
                input.parentNode.replaceChild(span, input);
            }
        } else {
            // Remove other input types (checkbox, radio, etc.)
            input.remove();
        }
    });
    
    // Remove the last column (Action) from each row
    for (let i = 0; i < clonedTable.rows.length; i++) {
        const row = clonedTable.rows[i];
        if (row.cells.length > 0) {
            // Remove the Action column (last column)
            row.deleteCell(row.cells.length - 1);
        }
    }
    
    // Export to Excel
    const wb = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet1" });
    XLSX.writeFile(wb, filename);
}
</script>




@endsection