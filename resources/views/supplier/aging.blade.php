@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('partials.aging-kit')
@php
  $dec = $currencyDecimals ?? 2;
  $agingType = $agingType ?? 'agewise'; $viewType = $viewType ?? 'summary';
  $detail = $viewType !== 'summary';
  $agB = $agingBuckets ?? aging_buckets();   // (2026-11-29) this company's age buckets (System setup aging_buckets)
  $cols = $agingType === 'monthwise' && !empty($monthBuckets)
      ? collect($monthBuckets)->mapWithKeys(fn ($b, $k) => [$k => $b['display']])->all() + ['older' => 'Older']
      : collect($agB)->map(fn ($b) => $b['label'])->all();
  $heat = $agingType === 'monthwise' ? [] : collect($agB)->map(fn ($b) => $b['heat'])->all();
  $count = collect($data ?? [])->filter(fn ($r) => abs((float) ($r['total']['balance'] ?? 0)) > 0.0000001)->count();
  $asOn = sys_date($as_on_date ?? request('as_on_date') ?: now()->toDateString());
  $span = ($detail ? 4 : 2) + count($cols);
  $byProvince = false;
  $nf = fn ($v) => abs((float) $v) < 0.0000001 ? '<td class="n z" data-t="">–</td>' : '<td class="n' . ((float) $v < 0 ? ' neg' : '') . '">' . number_format((float) $v, $dec) . '</td>';
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ag">
      <div class="mz-hero">
        <div><h1>Supplier ageing</h1><p>Open payables by {{ $agingType === 'monthwise' ? 'invoice month' : 'age in days' }} · as on {{ $asOn }}</p></div>
        <div class="mz-right ag-noprint">
          <button type="button" class="mz-hb" onclick="agExcel()"><i class="mdi mdi-file-excel"></i> Excel</button>
          <button type="button" class="mz-hb" onclick="agPdf()"><i class="mdi mdi-file-pdf-box"></i> PDF</button>
        </div>
      </div>
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif

      <form method="GET" action="{{ url('aging-report-supplier') }}" id="agingFilterForm" class="mz-card ag-filters ag-noprint">
        <div class="ag-f"><label>Ageing</label>
          <div class="ag-seg">
            <label><input type="radio" name="agingType" value="agewise" {{ $agingType !== 'monthwise' ? 'checked' : '' }}><span>By age</span></label>
            <label><input type="radio" name="agingType" value="monthwise" {{ $agingType === 'monthwise' ? 'checked' : '' }}><span>By month</span></label>
          </div>
        </div>
        <div class="ag-f"><label>View</label>
          <div class="ag-seg">
            <label><input type="radio" name="viewType" value="summary" {{ !$detail ? 'checked' : '' }}><span>Summary</span></label>
            <label><input type="radio" name="viewType" value="detail" {{ $detail ? 'checked' : '' }}><span>Invoices</span></label>
          </div>
        </div>
        <div class="ag-f wide"><label for="search">Supplier name or code</label><input type="text" name="search" id="search" class="ag-in" value="{{ $searchQuery }}" placeholder="Search…"></div>
        @if(!$detail)
          <div class="ag-f"><label for="as_on_date">As on date</label><input type="date" name="as_on_date" id="as_on_date" class="ag-in ag-auto" value="{{ request('as_on_date') }}"></div>
        @else
          <div class="ag-f" style="min-width:110px"><label for="days_filter">Older than (days)</label><input type="number" name="days_filter" id="days_filter" class="ag-in" min="0" value="{{ request('days_filter') }}" placeholder="0"></div>
        @endif
        <div class="ag-actions"><button type="submit" class="mz-btn go"><i class="mdi mdi-magnify"></i> Show</button></div>
      </form>

      @include('partials.aging-kpis', ['totals' => $grandTotals, 'noun' => $count === 1 ? 'supplier' : 'suppliers'])

      <div class="mz-card" style="overflow:hidden">
        <div class="ag-bar ag-noprint"><input type="text" id="agQ" placeholder="Filter suppliers on this page…" autocomplete="off"><span class="cnt" id="agCnt"></span></div>
        <div class="mz-scroll" style="max-height:70vh">
          <table class="mz-tbl ag-tbl" id="value-table">
            <thead><tr>
              @if($detail)<th>Invoice</th><th>Date</th><th class="n">Days</th>@else<th>Supplier</th>@endif
              <th class="n" data-b="balance">Balance</th>
              @foreach($cols as $k => $label)<th class="n {{ $heat[$k] ?? '' }}" data-b="{{ $k }}">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody>
              @include('partials.aging-rows', ['rows' => $data, 'sub' => null, 'pfx' => 's'])
              @if(!$count && !$byProvince)<tr data-kind="empty"><td colspan="{{ $span }}" class="mz-empty">No open balances for these filters.</td></tr>@endif
            </tbody>
            @if(abs((float) ($grandTotals['balance'] ?? 0)) > 0.0000001)
              <tfoot><tr data-kind="grand">
                <td @if($detail) colspan="3" @endif>Grand total</td>
                {!! $nf($grandTotals['balance'] ?? 0) !!}
                @foreach($cols as $k => $label){!! $nf($grandTotals[$k] ?? 0) !!}@endforeach
              </tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script>
var AG_CO = {!! json_encode($store->invoice_company_name ?? $store->name ?? 'Company') !!}, AG_ASON = {!! json_encode($asOn) !!};
function agPdf() { agingKit.pdf('value-table', 'Supplier Ageing Report', AG_CO, AG_ASON); }
function agExcel() { agingKit.xlsx('value-table', 'Supplier Ageing Report', AG_CO, AG_ASON); }
$(function () {
  var form = document.getElementById('agingFilterForm');
  $(form).find('.ag-seg input, .ag-auto').on('change', function () { form.submit(); });
  agingKit.filter('agQ', 'value-table', 'agCnt', 'suppliers');
});
</script>
@endsection
