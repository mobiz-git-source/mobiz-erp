@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Customer Ledger Report</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    

    <div class="card shadow-lg p-4 mt-3">
        @if(session('message'))
            <div class="alert alert-info">{{ session('message') }}</div>
        @endif

        <form action="{{ route('customer-ledger.show') }}" method="POST" target="_blank">
            @csrf

          <div class="row g-3 align-items-end">

    <div class="col-md-2">
        <label class="form-label">From Date</label>
        <input type="date" name="from_date" class="form-control"
            value="{{ old('from_date', date('Y-m-01')) }}" required>
    </div>

    <div class="col-md-2">
        <label class="form-label">To Date</label>
        <input type="date" name="to_date" class="form-control"
            value="{{ old('to_date', date('Y-m-d')) }}" required>
    </div>

    <div class="col-md-3">
        <label class="form-label">Customer</label>
        <select id="customer_id" name="customer_id" class="form-control customer-select">
            <option value="">All Customers</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
            @endforeach
        </select>
    </div>

    <!-- ✅ REPORT TYPE AS NORMAL SELECT -->
    <div class="col-md-3">
        <label class="form-label">Report Type</label>
        <select name="report_type" class="form-control">
            <option value="detailed">Detailed Report</option>
            <option value="summary">Summary Report</option>
        </select>
    </div>

    <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">
            Generate
        </button>
    </div>

</div>
                    </div>
                </div>
    </div>
  </div>
</div>
            </div>
        </form>
    </div>
</div>
{{-- (2026-11-25) weekly / monthly / ... comparison for the dates and customer chosen above --}}
<div class="main-panel mz-panel" style="padding-top:0"><div class="content-wrapper" style="padding-top:0"><div class="mz">
@include('partials.period-split')
<div id="plgSplit"></div>
</div></div></div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        $('.customer-select').select2({
            placeholder: 'Select Customer (Optional)',
            allowClear: true,
            width: '100%'
        });
    });
</script>

<style>
    .form-label {
        margin-bottom: 0.25rem !important;
    }
    
    .select2-container--default .select2-selection--single {
        height: 46px !important;
        padding: 0.375rem 0.75rem !important;
        line-height: 1.5 !important;
        border-radius: 0.25rem;
        border: 1px solid #ced4da;
        display: flex !important;
        align-items: center !important;
    }
    
    .select2-container--default .select2-selection__rendered {
        line-height: 1.5 !important;
        padding-left: 0 !important;
    }
    
    .select2-container--default .select2-selection__arrow {
        height: 100% !important;
        top: 0 !important;
        right: 0.75rem !important;
    }
</style>

<script>
(function () {
  var form = document.querySelector('form[action="{{ route('customer-ledger.show') }}"]');
  if (!form || !window.MzSplit) return;
  var val = function (n) { var e = form.querySelector('[name="' + n + '"]'); return e ? e.value : ''; };
  var sp = MzSplit.create({
    el: document.getElementById('plgSplit'), key: 'customer_ledger', file: 'Customer_ledger_comparison', dec: {{ (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2) }},
    title: 'Period comparison',
    sub: 'Invoiced, received and the receivable per period, for the dates and customer above (all customers when none is chosen).',
    url: function (split) { return @json(route('customer-ledger.split')) + '?' + new URLSearchParams({ from_date: val('from_date'), to_date: val('to_date'), customer_id: val('customer_id'), split: split }); },
    cols: [
      { k: 'open', label: 'Receivable at start', total: 'first' },
      { k: 'count', label: 'Entries', total: 'sum', fmt: function (v) { return Number(v || 0).toLocaleString(); }, csv: function (v) { return v; } },
      { k: 'dr', label: 'Invoiced (debit)', chart: 'bar', color: '#8fb3e3', total: 'sum' },
      { k: 'cr', label: 'Received (credit)', chart: 'bar', color: '#86c9a5', total: 'sum' },
      { k: 'net', label: 'Net change', total: 'sum' },
      { k: 'close', label: 'Receivable at end', chart: 'line', color: '#0f2a4d', total: 'last', axis: 'right' },
    ],
    change: 'net',
  });
  sp.load();
  var t; var again = function () { clearTimeout(t); t = setTimeout(function () { sp.load(); }, 250); };
  form.addEventListener('change', again);
  if (window.jQuery) jQuery(form).find('select').on('change', again);
})();
</script>
@endsection