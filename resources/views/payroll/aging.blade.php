@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('partials.aging-kit')
@php
  $dec = $currencyDecimals ?? 2;
  $detail = true;
  $agB = $agingBuckets ?? aging_buckets();   // (2026-11-29) this company's age buckets (System setup aging_buckets)
  $cols = collect($agB)->map(fn ($b) => $b['label'])->all();
  $heat = collect($agB)->map(fn ($b) => $b['heat'])->all();
  // Balance = what is still open (sum of the buckets), same as each employee's total row.
  $totals = ['balance' => array_sum(array_map(fn ($k) => (float) ($total[$k] ?? 0), array_keys($cols)))] + $total;
  $count = collect($data ?? [])->filter(fn ($r) => !empty($r['invoices']))->count();
  $asOnRaw = $as_on_date ?? request('as_on_date') ?: now()->toDateString();
  $asOn = sys_date($asOnRaw);
  $span = 4 + count($cols);
  $nf = fn ($v) => abs((float) $v) < 0.0000001 ? '<td class="n z" data-t="">–</td>' : '<td class="n' . ((float) $v < 0 ? ' neg' : '') . '">' . number_format((float) $v, $dec) . '</td>';
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ag">
      <div class="mz-hero">
        <div><h1>Employee ageing</h1><p>Open employee balances (loans, advances, POS sales) by age · as on {{ $asOn }}</p></div>
        <div class="mz-right ag-noprint">
          <button type="button" class="mz-hb" onclick="agExcel()"><i class="mdi mdi-file-excel"></i> Excel</button>
          <button type="button" class="mz-hb" onclick="agPdf()"><i class="mdi mdi-file-pdf-box"></i> PDF</button>
        </div>
      </div>
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif

      <form method="GET" action="{{ url('aging-report-employee') }}" id="agingFilterForm" class="mz-card ag-filters ag-noprint">
        <div class="ag-f wide"><label for="search">Employee name or code</label><input type="text" name="search" id="search" class="ag-in" value="{{ $searchQuery }}" placeholder="Search…"></div>
        <div class="ag-f"><label for="as_on_date">As on date</label><input type="date" name="as_on_date" id="as_on_date" class="ag-in ag-auto" value="{{ \Carbon\Carbon::parse($asOnRaw)->toDateString() }}"></div>
        <div class="ag-actions"><button type="submit" class="mz-btn go"><i class="mdi mdi-magnify"></i> Show</button></div>
      </form>

      @include('partials.aging-kpis', ['totals' => $totals, 'noun' => $count === 1 ? 'employee' : 'employees'])

      <div class="mz-card" style="overflow:hidden">
        <div class="ag-bar ag-noprint"><input type="text" id="agQ" placeholder="Filter employees on this page…" autocomplete="off"><span class="cnt" id="agCnt"></span></div>
        <div class="mz-scroll" style="max-height:70vh">
          <table class="mz-tbl ag-tbl" id="value-table">
            <thead><tr>
              <th>Document</th><th>Date</th><th class="n">Days</th><th class="n" data-b="balance">Balance</th>
              @foreach($cols as $k => $label)<th class="n {{ $heat[$k] }}" data-b="{{ $k }}">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody>
              @include('partials.aging-rows', ['rows' => $data, 'sub' => null, 'pfx' => 'e'])
              @if(!$count)<tr data-kind="empty"><td colspan="{{ $span }}" class="mz-empty">No open employee balances.</td></tr>@endif
            </tbody>
            @if($count)
              <tfoot><tr data-kind="grand">
                <td colspan="3">Grand total</td>
                {!! $nf($totals['balance']) !!}
                @foreach($cols as $k => $label){!! $nf($totals[$k] ?? 0) !!}@endforeach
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
var AG_CO = {!! json_encode(optional(\App\Models\Store::find(auth()->user()->store_id))->name ?? 'Company') !!}, AG_ASON = {!! json_encode($asOn) !!};
function agPdf() { agingKit.pdf('value-table', 'Employee Ageing Report', AG_CO, AG_ASON); }
function agExcel() { agingKit.xlsx('value-table', 'Employee Ageing Report', AG_CO, AG_ASON); }
$(function () {
  var form = document.getElementById('agingFilterForm');
  $(form).find('.ag-auto').on('change', function () { form.submit(); });
  agingKit.filter('agQ', 'value-table', 'agCnt', 'employees');
});
</script>
@endsection
