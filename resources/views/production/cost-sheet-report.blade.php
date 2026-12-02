@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Cost Sheet Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <!-- Filter — Same as production report -->
          <form class="form-sample" action="{{ url('cost-sheet-report') }}" method="get" id="reportForm">

            {{-- Row 1: Search filters --}}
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
                <button type="button" class="btn btn-success" onclick="window.print()">Print</button>
              </div>
            </div>

          </form>
          <br>

          @if(request()->has('date_type') || request()->has('production_no') || request()->has('product_filter'))
          <div class="table-responsive">
            <table class="table table-bordered table-sm" id="costSheetTable">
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
                  <th>Cost Sheet</th>
                </tr>
              </thead>
              <tbody>
                @foreach($productions as $p)
                  @if(!isset($p->is_byproduct) || !$p->is_byproduct)
                    <tr>
                      <td style="white-space:nowrap">{{sys_date( $p->in_date )}}</td>
                      <td style="white-space:nowrap">{{ sys_date($p->created_at ? $p->created_at->format('Y-m-d') : '') }}</td>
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
                      <td class="text-right">{{ number_format($p->total_cost, 2) }}</td>
                      <!-- <td>
                        @if($p->productionCosts->count() > 0)
                          <a href="{{ route('cost.sheet.detail', $p->invoice_no) }}" class="btn btn-sm btn-info">
                            <i class="fa fa-file-text"></i> Cost Sheet
                          </a>
                          
                        @endif
                      </td> -->
                                    <td>
  @if($p->productionCosts->count() > 0)
    <a href="{{ route('cost.sheet.print', $p->invoice_no) }}" 
       class="btn btn-sm btn-info" 
       target="_blank">
      <i class="fa fa-file-text"></i> Cost Sheet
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

@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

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
        
        if (productionNo || productFilter) {
            return true;
        }
        
        if (!fromDate || !toDate) {
            alert('Please select both From Date and To Date when not using Production Number or Product filter.');
            return false;
        }
        return true;
    }

    $('#reportForm').on('submit', function(e) {
        if (!validateDateFields()) {
            e.preventDefault();
            return false;
        }
        return true;
    });

    function toggleDateFields() {
        const hasFilter = $('#production_no').val() || $('#product_filter').val();
        if (hasFilter) {
            $('#from_date, #to_date').css({ 'opacity': '0.5', 'background-color': '#f5f5f5' });
        } else {
            $('#from_date, #to_date').css({ 'opacity': '1', 'background-color': '' });
        }
    }

    $('#production_no, #product_filter').on('change', function() {
        toggleDateFields();
    });

    toggleDateFields();
});
</script>

<style>
#costSheetTable {
    width: 100%;
    table-layout: fixed;
    font-size: 11px;
}
#costSheetTable td {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    padding: 3px 4px !important;
    vertical-align: middle;
}
#costSheetTable th {
    overflow: hidden;
    white-space: nowrap;
    padding: 4px 4px !important;
    vertical-align: middle;
    font-size: 10px;
}
/* Column widths */
#costSheetTable th:nth-child(1),  #costSheetTable td:nth-child(1)  { width: 72px; }
#costSheetTable th:nth-child(2),  #costSheetTable td:nth-child(2)  { width: 72px; }
#costSheetTable th:nth-child(3),  #costSheetTable td:nth-child(3)  { width: 65px; }
#costSheetTable th:nth-child(4),  #costSheetTable td:nth-child(4)  { width: 78px; }
#costSheetTable th:nth-child(5),  #costSheetTable td:nth-child(5)  { width: 48px; }
#costSheetTable th:nth-child(6),  #costSheetTable td:nth-child(6)  { width: 32px; text-align:right; }
#costSheetTable th:nth-child(7),  #costSheetTable td:nth-child(7)  { width: 62px; }
#costSheetTable th:nth-child(8),  #costSheetTable td:nth-child(8)  { width: 155px; }
#costSheetTable th:nth-child(9),  #costSheetTable td:nth-child(9)  { width: 72px; }
#costSheetTable th:nth-child(10), #costSheetTable td:nth-child(10) { width: 56px; text-align:right; }
#costSheetTable th:nth-child(11), #costSheetTable td:nth-child(11) { width: 34px; }
#costSheetTable th:nth-child(12), #costSheetTable td:nth-child(12) { width: 56px; text-align:right; }
#costSheetTable th:nth-child(13), #costSheetTable td:nth-child(13) { width: 70px; }
#costSheetTable th:nth-child(14), #costSheetTable td:nth-child(14) { width: 65px; text-align:right; }
#costSheetTable th:nth-child(15), #costSheetTable td:nth-child(15) { width: 65px; text-align:right; }
#costSheetTable th:nth-child(16), #costSheetTable td:nth-child(16) { width: 80px; }

.select2-container--default .select2-selection--single {
    height: 38px !important;
    border: 1px solid #ced4da !important;
    border-radius: 4px !important;
    background-color: #fff;
    position: relative !important;
    box-sizing: border-box !important;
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
.select2-container--default .select2-selection--single .select2-selection__arrow {
    position: absolute !important;
    top: 50% !important;
    right: 4px !important;
    transform: translateY(-50%) !important;
    height: auto !important;
    width: 20px !important;
}
.select2-container { min-width: 0 !important; }
</style>
@endsection