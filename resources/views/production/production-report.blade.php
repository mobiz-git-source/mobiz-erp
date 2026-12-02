@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <!-- Filter — 2-row layout -->
          <form class="form-sample" action="{{ url('production-report') }}" method="get" id="reportForm">

            {{-- Row 1: Search filters — widths aligned with row 2 columns --}}
            {{-- Production No = Prod Date(120) + gap(6) + From Date(140) = 266px  --}}
            {{-- Select Product = To Date(140) + gap(6) + Location(130) + gap(6) + Shift(110) + gap(6) + Product Type(120) = 518px --}}
            <div class="d-flex align-items-center mb-1" style="gap:6px;">
              <div style="width:266px;">
                <select name="production_no" id="production_no" style="width:266px; display:block;">
                  <option value="">Search Prod No</option>
                </select>
              </div>
              <div style="width:518px;">
                <select name="product_filter" id="product_filter" style="width:518px; display:block;">
                  <option value="">Select Product</option>
                </select>
              </div>
            </div>

            {{-- Row 2: Date + other filters + buttons --}}
            <div class="d-flex align-items-center mb-1" style="gap:6px; flex-wrap:nowrap;">
              <div style="width:120px;">
                <select class="form-control text-center" name="date_type" id="date_type">
                  <option value="prod_date"    {{ request('date_type', 'prod_date') == 'prod_date'    ? 'selected' : '' }}>Prod Date</option>
                  <option value="created_date" {{ request('date_type') == 'created_date' ? 'selected' : '' }}>Created Date</option>
                </select>
              </div>
              <div style="width:140px;">
                <input type="date" name="from_date" class="form-control text-center"
                       value="{{ request('from_date') }}" id="from_date">
              </div>
              <div style="width:140px;">
                <input type="date" name="to_date" class="form-control text-center"
                       value="{{ request('to_date') }}" id="to_date">
              </div>
              <div style="width:130px;">
                <select class="form-control text-center" name="warehouse_id" id="warehouse_id">
                  <option value="">Location</option>
                  @foreach($warehouse as $w)
                    <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                  @endforeach
                </select>
              </div>
              <div style="width:110px;">
                <select class="form-control text-center" name="shift_id" id="shift_id">
                  <option value="">Shift</option>
                  @foreach($shift as $shif)
                    <option value="{{ $shif->id }}" {{ request('shift_id') == $shif->id ? 'selected' : '' }}>{{ $shif->name }}</option>
                  @endforeach
                </select>
              </div>
              <div style="width:120px;">
                <select class="form-control text-center" name="product_type" id="product_type">
                  <option value="">Product Type</option>
                  <option value="Finished"      {{ request('product_type') == 'Finished'      ? 'selected' : '' }}>Finished</option>
                  <option value="Semi-Finished"  {{ request('product_type') == 'Semi-Finished' ? 'selected' : '' }}>Semi-Finished</option>
                  <option value="Raw-Materials"  {{ request('product_type') == 'Raw-Materials' ? 'selected' : '' }}>Raw Materials</option>
                  <option value="By-Product"     {{ request('product_type') == 'By-Product'    ? 'selected' : '' }}>By-Product</option>
                </select>
              </div>
              <div class="d-flex" style="gap:4px;">
                <button type="submit" class="btn btn-primary">Get</button>
                <a href="{{ route('production.report.print', request()->all()) }}" target="_blank" class="btn btn-success">Print</a>
               <button type="button" onclick="exportToExcel()" class="btn btn-warning">
    <i class="mdi mdi-file-excel"></i> Export
</button>
              </div>
            </div>

          </form>
          <br>

          @if(request()->has('date_type') || request()->has('production_no') || request()->has('product_filter'))
          <div class="table-responsive">
            <table class="table table-bordered table-sm" id="productionTable">
              <thead class="thead-dark">
                <tr>
                  <th style="white-space:nowrap">Prod Date</th>
                  <th style="white-space:nowrap">Created Date</th>
                  <th style="white-space:nowrap">Reference</th>
                  <th>Batch</th>
                  <th>Shift</th>
                  <th class="text-right">#Lab</th>
                  <th>Work Center</th>
                  <th>Product</th>
                  <th>Product Type</th>
                  <th class="text-right">Produced</th>
                  <th>Unit</th>
                  <th class="text-right">Qty in KG</th>
                  <th>Location</th>
                  <th class="text-right">Per Unit Cost</th>
                  <th class="text-right">Total Cost</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($productions as $p)
                  @if(!isset($p->is_byproduct) || !$p->is_byproduct)
                    <tr>
                      <td style="white-space:nowrap">{{ $p->in_date }}</td>
                      <td style="white-space:nowrap">{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                      <td style="white-space:nowrap">{{ $p->invoice_no }}</td>
                      <td style="white-space:nowrap">{{ $p->batch_no }}</td>
                      <td>{{ $p->shifts->name ?? '' }}</td>
                      <td class="text-right">{{ $p->no_of_labourse }}</td>
                      <td>{{ $p->workCenters->name ?? '' }}</td>
                      <td title="{{ $p->product->name ?? '' }}">{{ $p->product->name ?? '' }}</td>
                      <td>{{ $p->product->product_type ?? '' }}</td>
                      <td class="text-right">{{ $p->quantity }}</td>
                      <td>{{ optional($p->unitData)->name }}</td>
                      <td class="text-right">{{ number_format($p->quantity_kg, 3) }}</td>
                      <td>{{ $p->warehouses->name ?? '' }}</td>
                       <td class="text-right">{{ number_format($p->per_unit_cost, 2) }}</td>
                      <td class="text-right">{{ number_format($p->total_cost,2) }}</td>
                      <td>
                        @if($p->productionCosts->count() > 0)
                          <a href="#" onclick='showProductionCostDetails(@json($p->productionCosts))'>
                            Detail
                          </a>
                        @endif
                      </td>
                    </tr>
                  @endif

                  @if((!request('product_type') || request('product_type') == 'By-Product') && $p->bydetail->count() > 0)
                    @foreach($p->bydetail as $by)
                      <tr>
                        <td style="white-space:nowrap">{{ $p->in_date }}</td>
                        <td style="white-space:nowrap">{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                        <td style="white-space:nowrap">{{ $p->invoice_no }}</td>
                        <td style="white-space:nowrap">{{ $p->batch_no }}</td>
                        <td>{{ $p->shifts->name ?? '' }}</td>
                        <td class="text-right">{{ $p->no_of_labourse }}</td>
                        <td>{{ $p->workCenters->name ?? '' }}</td>
                        <td title="{{ $by->product->name ?? '' }}">{{ $by->product->name ?? '' }}</td>
                        <td>{{ $by->product->product_type ?? '' }}</td>
                        <td class="text-right">{{ $by->by_actual_quantity }}</td>
                        <td>{{ $by->unitRelation->name ?? '' }}</td>
                        <td class="text-right">{{ number_format($by->quantity_kg ?? 0, 3) }}</td>
                        <td>{{ $p->warehouses->name ?? '' }}</td>
                         <td class="text-right">0.00</td>
                        <td class="text-right">0.00</td>
                        <td></td>
                      </tr>
                    @endforeach
                  @elseif(isset($p->is_byproduct) && $p->is_byproduct)
                    <tr>
                      <td style="white-space:nowrap">{{ $p->in_date }}</td>
                      <td style="white-space:nowrap">{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                      <td style="white-space:nowrap">{{ $p->invoice_no }}</td>
                      <td style="white-space:nowrap">{{ $p->batch_no }}</td>
                      <td>{{ $p->shifts->name ?? '' }}</td>
                      <td class="text-right">{{ $p->no_of_labourse }}</td>
                      <td>{{ $p->workCenters->name ?? '' }}</td>
                      <td title="{{ $p->product->name ?? '' }}">{{ $p->product->name ?? '' }}</td>
                      <td>{{ $p->product->product_type ?? '' }}</td>
                      <td class="text-right">{{ $p->quantity }}</td>
                      <td>{{ $p->unitData->name ?? '' }}</td>
                      <td class="text-right">{{ number_format($p->quantity_kg, 3) }}</td>
                      <td>{{ $p->warehouses->name ?? '' }}</td>
                      <td class="text-right">{{ number_format($p->per_unit_cost, 2) }}</td>
                      <td class="text-right">{{ number_format($p->production_cost ?? 0, 2) }}</td>
                      <td>
                        @if($p->productionCosts->count() > 0)
                          <a href="#" onclick='showProductionCostDetails(@json($p->productionCosts))'>
                            Detail
                          </a>
                        @endif
                      </td>
                    </tr>
                  @endif
                @endforeach
                
                @if($productions->count() == 0)
                  <tr>
                    <td colspan="16" class="text-center">No data found</td>
                  </tr>
                @endif
              </tbody>
            </table>
          </div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="breakdownModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Production Cost</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body"></div>
    </div>
  </div>
</div>
 @endsection

@section('script')
<!-- Add Select2 CSS and JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
$(document).ready(function() {
    // ── Production No — AJAX search ──────────────────────────────────────
    $('#production_no').select2({
        placeholder: 'Search Prod No',
        allowClear: true,
        width: '266px',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route("search.production.numbers") }}',
            dataType: 'json',
            delay: 300,
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data }),
            cache: true
        }
    });
    @if(request('production_no'))
    $('#production_no')
        .append(new Option('{{ request("production_no") }}', '{{ request("production_no") }}', true, true))
        .trigger('change');
    @endif

    // ── Product Filter — AJAX search ─────────────────────────────────────
    $('#product_filter').select2({
        placeholder: 'Select Product',
        allowClear: true,
        width: '518px',
        minimumInputLength: 0,
        ajax: {
            url: '{{ route("search.products") }}',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term ?? '' }),
            processResults: data => ({ results: data }),
            cache: true
        }
    });
    @if(request('product_filter'))
    $('#product_filter')
        .append(new Option(
            '{{ optional(\App\Models\Product::find(request("product_filter")))->name }}',
            '{{ request("product_filter") }}', true, true))
        .trigger('change');
    @endif

    // Handle date field requirements
    function validateDateFields() {
        const productionNo = $('#production_no').val();
        const productFilter = $('#product_filter').val();
        const fromDate = $('#from_date').val();
        const toDate = $('#to_date').val();
        
        // If either production number or product filter is selected, dates are optional
        if (productionNo || productFilter) {
            return true;
        }
        
        // Otherwise dates are required
        if (!fromDate || !toDate) {
            alert('Please select both From Date and To Date when not using Production Number or Product filter.');
            return false;
        }
        return true;
    }

    // Validate before form submission
    $('#reportForm').on('submit', function(e) {
        if (!validateDateFields()) {
            e.preventDefault();
            return false;
        }
        // Do NOT disable/clear date inputs here — let them submit as-is.
        // The PHP production_report() now correctly ignores dates when
        // production_no is given, and treats empty strings as "no date filter".
        return true;
    });

    // Toggle date fields based on filters — visual hint only, not disabling
    function toggleDateFields() {
        const hasFilter = $('#production_no').val() || $('#product_filter').val();
        if (hasFilter) {
            $('#from_date, #to_date').css({ 'opacity': '0.5', 'background-color': '#f5f5f5' });
        } else {
            $('#from_date, #to_date').css({ 'opacity': '1', 'background-color': '' });
        }
    }

    // Apply toggle on change of either filter
    $('#production_no, #product_filter').on('change', function() {
        // Clear the other filter if both are selected (optional - prevents confusion)
        // Uncomment the following lines if you want only one filter at a time
        // if ($(this).attr('id') === 'production_no' && $(this).val()) {
        //     $('#product_filter').val(null).trigger('change');
        // } else if ($(this).attr('id') === 'product_filter' && $(this).val()) {
        //     $('#production_no').val(null).trigger('change');
        // }
        
        toggleDateFields();
    });

    // Set initial state
    toggleDateFields();

    // Show selected filters in URL params
    // This helps maintain state when page reloads
    if ($('#production_no').val() || $('#product_filter').val()) {
        toggleDateFields();
    }
});


function exportToExcel() {
    const table = document.getElementById('productionTable');
    if (!table) {
        alert('No data to export');
        return;
    }
    
    const rows = table.querySelectorAll('tr');
    if (rows.length <= 1) {
        alert('No data to export');
        return;
    }
    
    // Get filter values for context
    const productionNo = document.getElementById('production_no')?.value || '';
    const productFilter = document.getElementById('product_filter')?.value || '';
    const productFilterText = document.getElementById('product_filter')?.selectedOptions?.[0]?.text || '';
    const fromDate = document.getElementById('from_date')?.value || '';
    const toDate = document.getElementById('to_date')?.value || '';
    const warehouse = document.getElementById('warehouse_id')?.selectedOptions?.[0]?.text || '';
    const shift = document.getElementById('shift_id')?.selectedOptions?.[0]?.text || '';
    const productType = document.getElementById('product_type')?.selectedOptions?.[0]?.text || '';
    
    // Prepare data array
    const data = [];
    
    // Add filter information as header rows
    let filterInfo = [];
    if (productionNo) filterInfo.push('Production No: ' + productionNo);
    if (productFilter) filterInfo.push('Product: ' + productFilterText);
    if (fromDate && toDate) filterInfo.push('Date Range: ' + fromDate + ' to ' + toDate);
    if (warehouse) filterInfo.push('Location: ' + warehouse);
    if (shift) filterInfo.push('Shift: ' + shift);
    if (productType) filterInfo.push('Product Type: ' + productType);
    
    if (filterInfo.length > 0) {
        data.push(['Report Filters:', '']);
        filterInfo.forEach(info => {
            data.push(['', info]);
        });
        data.push([]); // Empty row for spacing
    }
    
    // Add generated date
    const now = new Date();
    const dateStr = now.toLocaleString();
    data.push(['Generated:', dateStr]);
    data.push([]);
    
    // Process header row
    const headerRow = rows[0];
    const headers = [];
    const headerCells = headerRow.querySelectorAll('th');
    headerCells.forEach(cell => {
        let text = cell.textContent.trim();
        text = text.replace(/\s+/g, ' ').trim();
        if (text !== 'Actions') {
            headers.push(text);
        }
    });
    data.push(headers);
    
    // Process data rows
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.querySelectorAll('td');
        
        if (cells.length === 1 && cells[0].textContent.trim() === 'No data found') {
            continue;
        }
        
        const rowData = [];
        cells.forEach((cell, index) => {
            if (index === cells.length - 1) {
                return;
            }
            let text = cell.textContent.trim();
            text = text.replace(/\s+/g, ' ').trim();
            
            // Handle numeric values - remove commas
            if (text && !isNaN(text.replace(/,/g, ''))) {
                text = text.replace(/,/g, '');
            }
            
            rowData.push(text);
        });
        
        if (rowData.length > 0) {
            data.push(rowData);
        }
    }
    
    // Create workbook
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.aoa_to_sheet(data);
    
    // Auto-size columns
    const colWidths = [];
    data.forEach(row => {
        row.forEach((cell, index) => {
            if (!colWidths[index]) colWidths[index] = 10;
            const cellLength = String(cell).length;
            colWidths[index] = Math.max(colWidths[index], Math.min(cellLength + 2, 30));
        });
    });
    ws['!cols'] = colWidths.map(w => ({ wch: w }));
    
    XLSX.utils.book_append_sheet(wb, ws, 'Production Report');
    
    // Generate filename
    const date = new Date();
    const d = date.getFullYear() + '-' + 
              String(date.getMonth() + 1).padStart(2, '0') + '-' + 
              String(date.getDate()).padStart(2, '0');
    const fileName = 'production-report-' + d + '.xlsx';
    
    XLSX.writeFile(wb, fileName);
}
function showProductionCostDetails(rows) {
    _drilldownStack = [];
    _renderCostPopup(rows, null);
}

// ── Drill-down stack ─────────────────────────────────────────────────────────
let _drilldownStack = [];

function _renderCostPopup(rows, backRows) {
    let totalCost = 0, totalQty = 0;
    let html = `
    <table class="table table-bordered table-sm" style="font-size:12px">
        <thead class="thead-dark">
            <tr>
                <th>Component</th>
                <th>Unit</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Cost</th>
                <th>Source</th>
                <th>Source Reference</th>
            </tr>
        </thead>
        <tbody>
    `;

    rows.forEach(r => {
        let unitCost = Number(r.unit_cost  ?? r.source_unit_cost ?? 0);
        let qty      = Number(r.quantity   ?? 0);
        let cost     = Number(r.cost       ?? (unitCost * qty));
        totalCost += cost;
        totalQty  += qty;

        let unitName  = r.unit?.name ?? r.source_unit_name ?? '';
        let sourceRef = r.source_reference ?? '';

        // Parse production reference from source_reference (e.g. "PD23435 | Unit Cost...")
        // or from cost_source. Make it a drill-down link if it's a PD number.
        let refDisplay = sourceRef;
        let pdMatch    = sourceRef.match(/^(PD\d+)/);
        if (pdMatch) {
            let pdNo = pdMatch[1];
            refDisplay = `<a href="#" class="drill-link text-primary" data-ref="${pdNo}" title="Drill into ${pdNo}">${sourceRef}</a>`;
        }

        html += `
        <tr>
            <td>${r.item?.name ?? ''}</td>
            <td>${unitName}</td>
            <td class="text-right">${qty.toFixed(3)}</td>
            <td class="text-right">${unitCost.toFixed(4)}</td>
            <td class="text-right">${cost.toFixed(2)}</td>
            <td>${r.source ?? ''}</td>
            <td>${refDisplay}</td>
        </tr>`;
    });

    // Total row — shows combined quantity, calculated unit cost (total/qty), total cost
    let allSameUnit = rows.length > 0 && rows.every(r => (r.unit?.name ?? '') === (rows[0].unit?.name ?? ''));
    let firstUnit   = allSameUnit ? (rows[0].unit?.name ?? '') : '—';
    let avgUnitCost = totalQty > 0 ? (totalCost / totalQty).toFixed(4) : '—';

    html += `
        <tr class="table-active font-weight-bold">
            <td><strong>Total Cost</strong></td>
            <td>${firstUnit}</td>
            <td class="text-right">${totalQty.toFixed(3)}</td>
            <td class="text-right">${avgUnitCost}</td>
            <td class="text-right"><strong>${totalCost.toFixed(2)}</strong></td>
            <td colspan="2"></td>
        </tr>
    `;
    html += `</tbody></table>`;

    if (backRows) {
        html = `<button class="btn btn-sm btn-outline-secondary mb-2" id="drillBackBtn">← Back</button>` + html;
    }

    document.querySelector('#breakdownModal .modal-body').innerHTML = html;

    // Wire drill-down links
    document.querySelectorAll('.drill-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            let pdNo = this.dataset.ref;
            // Fetch component breakdown for this source production via AJAX
            fetch(`/production-cost-detail?invoice_no=${encodeURIComponent(pdNo)}`)
                .then(r => r.json())
                .then(data => {
                    if (data && data.length > 0) {
                        _drilldownStack.push(rows);
                        _renderCostPopup(data, rows);
                    } else {
                        alert('No cost breakdown found for ' + pdNo);
                    }
                })
                .catch(() => alert('Could not load detail for ' + pdNo));
        });
    });

    // Wire back button
    let backBtn = document.getElementById('drillBackBtn');
    if (backBtn) {
        backBtn.addEventListener('click', function() {
            if (_drilldownStack.length > 0) {
                let prev = _drilldownStack.pop();
                _renderCostPopup(prev, _drilldownStack.length > 0 ? _drilldownStack[_drilldownStack.length-1] : null);
            }
        });
    }

    // Show modal if not already visible
    let modalEl = document.getElementById('breakdownModal');
    let existing = bootstrap.Modal.getInstance(modalEl);
    if (!existing) {
        new bootstrap.Modal(modalEl).show();
    }
}
</script>

<style>
/* ── Table: fixed layout, full width ───────────────────────────────── */
#productionTable {
    width: 100%;
    table-layout: fixed;
    font-size: 11px;
}
/* Data cells: truncate with ellipsis */
#productionTable td {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    padding: 3px 4px !important;
    vertical-align: middle;
}
/* Header cells: allow wrapping so text is readable without overlap */
#productionTable th {
    overflow: hidden;
    white-space: nowrap;
    padding: 4px 4px !important;
    vertical-align: middle;
    font-size: 10px;
}
/* Column widths */
/* Column widths - updated with Per Unit Cost column */
#productionTable th:nth-child(1),  #productionTable td:nth-child(1)  { width: 72px; }   /* Prod Date     */
#productionTable th:nth-child(2),  #productionTable td:nth-child(2)  { width: 72px; }   /* Created Date  */
#productionTable th:nth-child(3),  #productionTable td:nth-child(3)  { width: 65px; }   /* Reference     */
#productionTable th:nth-child(4),  #productionTable td:nth-child(4)  { width: 78px; }   /* Batch         */
#productionTable th:nth-child(5),  #productionTable td:nth-child(5)  { width: 48px; }   /* Shift         */
#productionTable th:nth-child(6),  #productionTable td:nth-child(6)  { width: 32px; text-align:right; }  /* # Lab */
#productionTable th:nth-child(7),  #productionTable td:nth-child(7)  { width: 62px; }   /* Work Center   */
#productionTable th:nth-child(8),  #productionTable td:nth-child(8)  { width: 155px; }  /* Product       */
#productionTable th:nth-child(9),  #productionTable td:nth-child(9)  { width: 72px; }   /* Product Type  */
#productionTable th:nth-child(10), #productionTable td:nth-child(10) { width: 56px; text-align:right; }  /* Produced */
#productionTable th:nth-child(11), #productionTable td:nth-child(11) { width: 34px; }   /* Unit          */
#productionTable th:nth-child(12), #productionTable td:nth-child(12) { width: 56px; text-align:right; }  /* Qty KG */
#productionTable th:nth-child(13), #productionTable td:nth-child(13) { width: 70px; }   /* Location      */
#productionTable th:nth-child(14), #productionTable td:nth-child(14) { width: 65px; text-align:right; }  /* Per Unit Cost */
#productionTable th:nth-child(15), #productionTable td:nth-child(15) { width: 65px; text-align:right; }  /* Total Cost */
#productionTable th:nth-child(16), #productionTable td:nth-child(16) { width: 36px; }   /* Actions       */

/* ── Select2: match Bootstrap form-control ──────────────────────────── */
.select2-container--default .select2-selection--single {
    height: 38px !important;
    border: 1px solid #ced4da !important;
    border-radius: 4px !important;
    background-color: #fff;
    position: relative !important;
    box-sizing: border-box !important;
    /* Use padding to vertically center — same as Bootstrap form-control */
    padding: 0.375rem 0.75rem !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 0 22px 0 0 !important;
    line-height: 1.5 !important;
    display: block !important;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    color: #495057;
    text-align: left;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #999;
    line-height: 1.5 !important;
}
.select2-container--default .select2-selection--single .select2-selection__clear {
    position: absolute !important;
    right: 22px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    float: none !important;
    margin: 0 !important;
    font-size: 14px;
    color: #999;
    line-height: 1;
    z-index: 1;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    position: absolute !important;
    top: 50% !important;
    right: 4px !important;
    transform: translateY(-50%) !important;
    height: auto !important;
    width: 20px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow b {
    margin-top: 0 !important;
    top: 0 !important;
    position: relative !important;
}
.select2-container { min-width: 0 !important; }
.form-group { margin-bottom: 0; }
.drill-link  { font-size: 11px; }
</style>

@endsection