@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after { content:" *"; color: red; }

  /* ---- compact rate table ---- */
  #value-table {
    border-collapse: separate !important;
    border-spacing: 0 4px;          /* gap between records */
  }
  #value-table th,
  #value-table td {
    padding: 4px 8px !important;
    vertical-align: middle;
    line-height: 1.2;
    white-space: nowrap;
    border-top: 0 !important;
  }
  #value-table tbody td {
    background: #fff;
    border-top: 1px solid #e9ecef !important;
    border-bottom: 1px solid #e9ecef !important;
  }
  #value-table tbody td:first-child { border-left: 1px solid #e9ecef; border-radius: 4px 0 0 4px; }
  #value-table tbody td:last-child  { border-right: 1px solid #e9ecef; border-radius: 0 4px 4px 0; }
  #value-table tbody tr:hover td { background: #f5f6ff; }

  /* narrow numeric columns, amounts right-aligned */
  #value-table th.num,
  #value-table td.num { width: 120px; text-align: right; }
  #value-table th.col-no   { width: 50px; }
  #value-table th.col-unit { width: 70px; }
  #value-table .form-control {
    width: 110px;
    height: 28px;
    padding: 2px 6px;
    font-size: 13px;
    text-align: right;
    margin-left: auto;
  }
  #value-table input.is-dirty { background: #fff8e1; }
  #value-table input.is-invalid { border-color: #dc3545; background: #fdecea; }

  input[type=number]::-webkit-inner-spin-button,
  input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
  input[type=number] { -moz-appearance: textfield; }
</style>

@php
    // Restore user's edits if the save failed and we came back withInput()
    // Amount precision from the store's default currency (2 for AED, 3 for KWD/BHD/OMR…)
    $dec     = (int) ($currencyDecimals ?? 2);
    $step    = $dec > 0 ? '0.' . str_repeat('0', $dec - 1) . '1' : '1';
    $fmt     = fn ($v) => ($v === null || $v === '' || !is_numeric($v)) ? ($v ?? '') : number_format((float) $v, $dec, '.', '');

    $oldRows = collect(json_decode(old('rows_json', '[]'), true) ?: [])
        ->keyBy(fn ($r) => ($r['p'] ?? '') . '_' . ($r['u'] ?? ''));
@endphp

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Price Group: {{ $priceGroup->name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        
                        <div class="ml-auto ms-auto text-right text-end">
                            @include('partials.back-link', ['url' => route('price-group')])
                        </div>
                    </div>

                    @if (session('error'))
                        <div class="alert alert-danger py-2">{{ session('error') }}</div>
                    @endif
                    @if (session('success'))
                        <div class="alert alert-success py-2">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="rates-form" novalidate action="{{ route('price_groups.updateRates', $priceGroup->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        {{-- Every row is packed into this single field on submit (avoids max_input_vars) --}}
                        <input type="hidden" name="rows_json" id="rows_json">
                        <input type="hidden" name="row_count" id="row_count">

                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0" id="value-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">No</th>
                                        <th>Product Name</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num">Minimum Qty</th>
                                        <th class="num">Price</th>
                                        <th class="num">Minimum Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($products as $key => $product)
                                    @foreach($product->productDetails->unique('unit')->values() as $unitIndex => $productDetail)
                                        @php
                                            $k     = $product->id . '_' . $productDetail->unit;
                                            $pivot = $pivotMap[$k] ?? null;
                                            $old   = $oldRows[$k] ?? null;
                                            $minQty  = $old['q'] ?? ($pivot->min_qty  ?? '');
                                            $rate    = $old['r'] ?? ($pivot->rate     ?? '');
                                            $minRate = $old['m'] ?? ($pivot->min_rate ?? '');
                                        @endphp
                                        <tr data-p="{{ $product->id }}" data-u="{{ $productDetail->unit }}">
                                            <td>{{ $key + 1 }}.{{ $unitIndex + 1 }}</td>
                                            <td>{{ $product->name }}</td>
                                            <td>{{ $productDetail->unitDetail->name ?? 'N/A' }}</td>
                                            {{-- No name attributes: values are collected by JS --}}
                                            <td class="num"><input type="number" class="form-control" data-f="q" value="{{ $minQty }}" min="0" step="any" placeholder="Min Qty"></td>
                                            <td class="num"><input type="number" class="form-control" data-f="r" value="{{ $fmt($rate) }}" min="0" step="{{ $step }}" placeholder="Rate"></td>
                                            <td class="num"><input type="number" class="form-control" data-f="m" value="{{ $fmt($minRate) }}" min="0" step="{{ $step }}" placeholder="Min Rate"></td>
                                        </tr>
                                    @endforeach
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="submitbutton mt-3">
                            <button type="submit" class="btn btn-primary mb-2 submit">
                                Update Rates <i class="fas fa-save"></i>
                            </button>
                            <a href="{{ route('price-group') }}" class="btn btn-secondary mb-2">Cancel</a>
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
$(document).ready(function () {
    var table = $('#value-table').DataTable({
        paging: false,
        info: false,
        lengthChange: false,
        ordering: true,
        searching: true,
        autoWidth: false,   // respect CSS column widths
        responsive: false   // responsive mode moves inputs into child rows; keep them in the table
    });

    $('#value-table').on('input', 'input', function () {
        $(this).addClass('is-dirty');
        checkMinRate($(this).closest('tr'));
    });

    var DEC = {{ $dec }};

    // Highlight any existing rows that already break the rule
    table.rows().nodes().each(function (tr) { checkMinRate($(tr)); });

    // Show amounts at the currency's decimals when the user leaves the field
    $('#value-table').on('blur', '[data-f=r], [data-f=m]', function () {
        var v = $(this).val();
        if (v !== '' && !isNaN(v)) {
            $(this).val(parseFloat(v).toFixed(DEC));
        }
    });

    // Minimum Rate must not be above Price
    function checkMinRate($tr) {
        var $r = $tr.find('[data-f=r]'), $m = $tr.find('[data-f=m]');
        var r = $r.val(), m = $m.val();
        var bad = r !== '' && m !== '' &&
                  parseFloat(parseFloat(m).toFixed(DEC)) > parseFloat(parseFloat(r).toFixed(DEC));
        $m.toggleClass('is-invalid', bad)
          .attr('title', bad ? 'Minimum Rate cannot be higher than Price' : '');
        return !bad;
    }

    $('#rates-form').on('submit', function (e) {
        var $btn = $(this).find('button[type=submit]');
        if ($btn.prop('disabled')) { e.preventDefault(); return; }

        // rows().nodes() returns ALL rows, including ones hidden by the search box
        // Block the save if any Minimum Rate is above its Price (including rows hidden by search)
        var firstBad = null;
        table.rows().nodes().each(function (tr) {
            if (!checkMinRate($(tr)) && !firstBad) { firstBad = tr; }
        });
        if (firstBad) {
            e.preventDefault();
            table.search('').draw();     // un-hide rows so the problem is visible
            $(firstBad).find('[data-f=m]').trigger('focus')[0].scrollIntoView({ block: 'center' });
            alert('Minimum Rate cannot be higher than Price. Please fix the highlighted rows.');
            return;
        }

        var rows = [];
        table.rows().nodes().each(function (tr) {
            var $tr = $(tr);
            rows.push({
                p: $tr.data('p'),
                u: $tr.data('u'),
                q: $tr.find('[data-f=q]').val(),
                r: $tr.find('[data-f=r]').val(),
                m: $tr.find('[data-f=m]').val()
            });
        });

        $('#rows_json').val(JSON.stringify(rows));
        $('#row_count').val(rows.length);
        $btn.prop('disabled', true).html('Saving… <i class="fas fa-spinner fa-spin"></i>');
    });
});

$(document).on('wheel', 'input[type=number]', function () {
    $(this).blur();
});
</script>
@endsection
