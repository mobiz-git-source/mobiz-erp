@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
  .wa-h { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; padding:12px 14px; border-bottom:1px solid var(--line); }
  .wa-h label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .wa-h .fc { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.86rem; background:#fff; }
  .wa-tbl td { padding:5px 6px; white-space:normal; }
  .wa-tbl .fc { width:100%; height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.82rem; background:#fff; }
  .wa-tbl .fc:focus, .wa-h .fc:focus { border-color:var(--accent); outline:none; box-shadow:var(--mz-focus-ring); }
  .wa-tbl .fc.n { text-align:right; }
  .wa-tbl .fc.bad { border-color:var(--bad); background:var(--bad-soft); }
  .wa-tbl .val { text-align:right; font-weight:600; min-width:90px; }
  /* select2 inside the grid: same height and alignment as the other inputs */
  .wa-tbl .select2-container { width:100% !important; vertical-align:middle; }
  .wa-tbl .select2-container .select2-selection--single { height:32px !important; border:1px solid #e3e7ef !important; border-radius:8px !important; padding:0 !important; display:flex; align-items:center; }
  .wa-tbl .select2-container .select2-selection--single .select2-selection__rendered { line-height:30px !important; padding:0 26px 0 8px !important; margin:0 !important; font-size:.82rem; color:var(--ink); }
  .wa-tbl .select2-container .select2-selection__placeholder { color:#9aa3b2 !important; line-height:30px !important; }
  .wa-tbl .select2-container .select2-selection__arrow { height:30px !important; top:0 !important; }
  .wa-tbl .select2-container .select2-selection__clear { margin-right:4px; }
  .wa-rm { border:0; background:none; color:var(--bad); font-size:1.1rem; cursor:pointer; padding:0 4px; }
  .wa-foot { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:10px 14px; border-top:1px solid var(--line); }
  .wa-sum { display:flex; gap:18px; font-size:.84rem; } .wa-sum span { color:var(--muted); margin-right:4px; }
  .wa-sum .pos { color:var(--good); font-weight:700; } .wa-sum .neg { color:var(--bad); font-weight:700; }
  .wa-btn { height:36px; padding:0 16px; border-radius:9px; font-weight:600; font-size:.84rem; display:inline-flex; align-items:center; gap:5px; cursor:pointer; }
  .wa-btn.pri { border:1px solid var(--accent); background:var(--accent); color:#fff; }
  .wa-btn.sec { border:1px solid #e3e7ef; background:#fff; color:#334155; }
  .wa-btn:disabled { opacity:.6; cursor:wait; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>New warehouse stock adjustment</h1><p>Positive qty adds stock, negative qty removes it. Cost is the latest cost — it is not entered. Stock is checked per batch and expiry before saving.</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('warehouse-stock-adjustment.index')])</div>
      </div>

      @if($msg = Session::get('error'))<div class="mz-alert err" style="white-space:pre-line">{{ $msg }}</div>@endif
      @if($errors->any())<div class="mz-alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <form id="waForm" action="{{ route('warehouse-stock-adjustment.store') }}" method="post" autocomplete="off">
        @csrf
        <div class="mz-card" style="overflow:hidden">
          <div class="wa-h">
            <div><label>Warehouse</label>
              <select name="warehouse_id" class="fc" required style="min-width:240px">
                <option value="">Select warehouse</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach
              </select></div>
            <div><label>Adjustment date</label>
              <input type="date" name="stock_date" class="fc" required value="{{ old('stock_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}"></div>
            <span class="mz-sub" style="align-self:center">Scan a barcode or search the product. Enter on the qty field adds the next row.</span>
          </div>

          <div class="mz-scroll">
            <table class="mz-tbl wa-tbl">
              <thead><tr><th class="no">#</th><th style="width:140px">Barcode</th><th style="min-width:240px">Product</th><th style="width:120px">Unit</th>
                <th style="width:130px">Batch</th><th style="width:140px">Expiry</th><th class="n" style="width:110px">Qty (±)</th><th class="n" style="width:110px">Cost</th><th class="n">Value</th><th></th></tr></thead>
              <tbody id="waRows"></tbody>
            </table>
          </div>

          <div class="wa-foot">
            <button type="button" class="wa-btn sec" id="waAdd"><i class="mdi mdi-plus"></i> Add row</button>
            <div class="wa-sum">
              <div><span>In</span><b class="pos" id="sumIn">0</b></div>
              <div><span>Out</span><b class="neg" id="sumOut">0</b></div>
              <div><span>Net</span><b id="sumNet">0</b></div>
            </div>
            <button type="submit" class="wa-btn pri" id="waSave"><i class="mdi mdi-content-save-outline"></i> Save adjustment</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<template id="waRowTpl">
  <tr>
    <td class="no"></td>
    <td><input type="text" class="fc barcode" placeholder="Scan…"></td>
    <td><select class="fc product" data-f="product_id" required></select></td>
    <td><select class="fc unit" data-f="unit_id" required><option value="">Unit</option></select></td>
    <td><input type="text" class="fc" data-f="batch_code"></td>
    <td><input type="date" class="fc" data-f="expiry"></td>
    <td><input type="number" class="fc n qty" data-f="quantity" step="any" required></td>
    <td class="n cost" data-cost="0">–</td>
    <td class="val">0</td>
    <td><button type="button" class="wa-rm" title="Remove row"><i class="mdi mdi-close"></i></button></td>
  </tr>
</template>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
  const DEC = {{ (int) ($currencyDecimals ?? 2) }};
  const URL_PRODUCTS = @json(route('warehouse-stock-adjustment.products'));
  const URL_UNITS    = @json(url('get-units'));
  const URL_BARCODE  = @json(url('get-product-by-barcode'));
  const URL_COST     = @json(route('warehouse-stock-adjustment.cost'));
  const $rows = $('#waRows');
  let seq = 0;

  const fmt = v => (Number(v) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function addRow(focus) {
    const $tr = $($('#waRowTpl').html());
    const i = seq++;
    $tr.find('[data-f]').each(function () { this.name = 'stocks[' + i + '][' + this.dataset.f + ']'; });
    $rows.append($tr);
    $tr.find('.product').select2({
      placeholder: 'Search product or barcode', allowClear: true, width: '100%', minimumInputLength: 1,
      ajax: { url: URL_PRODUCTS, dataType: 'json', delay: 250,
              data: p => ({ q: p.term, page: p.page || 1 }), processResults: d => d },
    });
    renumber();
    if (focus) $tr.find('.barcode').trigger('focus');
    return $tr;
  }

  function renumber() {
    $rows.children('tr').each(function (k) { $(this).children('td.no').text(k + 1); });
  }

  function recalc() {
    let tin = 0, tout = 0;
    $rows.children('tr').each(function () {
      const q = parseFloat($(this).find('.qty').val()) || 0;
      const r = parseFloat($(this).find('.cost').attr('data-cost')) || 0;
      const v = q * r;
      $(this).find('.val').text(fmt(v)).toggleClass('neg', v < 0);
      if (q > 0) tin += v; else tout += -v;
    });
    $('#sumIn').text(fmt(tin)); $('#sumOut').text(fmt(tout));
    $('#sumNet').text(fmt(tin - tout)).toggleClass('neg', tin - tout < 0);
  }

  // units for a product; select wantUnit when given (barcode scans)
  function loadUnits($tr, productId, wantUnit) {
    const $u = $tr.find('.unit').html('<option value="">Unit</option>');
    if (!productId) return $.Deferred().resolve();
    return $.get(URL_UNITS + '/' + productId).done(function (res) {
      (res.units || []).forEach(u => $u.append(`<option value="${u.id}">${esc(u.name)}</option>`));
      if (wantUnit) $u.val(String(wantUnit));
      else if ((res.units || []).length === 1) $u.val(String(res.units[0].id));
    }).fail(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Could not load the units for this product.' }));
  }

  // latest cost for the row's product + unit (display only; the save costs it again)
  function loadCost($tr) {
    const p = $tr.find('.product').val(), u = $tr.find('.unit').val(), $c = $tr.find('.cost');
    $c.attr('data-cost', 0).removeClass('neg').text('–');
    recalc();
    if (!p || !u) return;
    $c.text('…');
    $.get(URL_COST, { product_id: p, unit_id: u }).done(function (res) {
      if (res.found) $c.attr('data-cost', res.cost).text(fmt(res.cost) + (res.by_product ? ' · by-product' : '')).attr('title', res.by_product ? 'By-product in a BOM - zero cost' : '');
      else $c.addClass('neg').text('No cost').attr('title', 'No production or purchase cost yet — it will be saved at zero cost');
      recalc();
    }).fail(() => $c.text('?'));
  }

  $rows.on('change', '.product', function () {
    const $tr = $(this).closest('tr');
    loadUnits($tr, $(this).val()).always(() => loadCost($tr));
  });
  $rows.on('change', '.unit', function () { loadCost($(this).closest('tr')); });
  $rows.on('input', '.qty', function () { this.classList.remove('bad'); recalc(); });
  $rows.on('click', '.wa-rm', function () {
    $(this).closest('tr').remove();
    if (!$rows.children('tr').length) addRow(true);
    renumber(); recalc();
  });
  $('#waAdd').on('click', () => addRow(true));

  // barcode: Enter (scanner) looks it up, fills product + unit, moves to qty
  $rows.on('keydown', '.barcode', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = this.value.trim(), $tr = $(this).closest('tr');
    if (!code) return;
    $.get(URL_BARCODE + '/' + encodeURIComponent(code)).done(function (res) {
      if (!res.success) {
        Swal.fire({ icon: 'error', title: 'Not found', text: res.message || 'No product with this barcode.' });
        return;
      }
      const $p = $tr.find('.product');
      $p.find('option').remove();
      $p.append(new Option(res.product_name, res.product_id, true, true));
      loadUnits($tr, res.product_id, res.unit_id).always(function () {
        loadCost($tr);
        $tr.find('.qty').trigger('focus');
      });
    }).fail(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Barcode lookup failed.' }));
  });

  // Enter on qty: next row (adds one when on the last row); never submits the form
  $rows.on('keydown', '.qty', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const $next = $(this).closest('tr').next('tr');
    ($next.length ? $next : addRow(false)).find('.barcode').trigger('focus');
  });

  function errorHtml(xhr) {
    const r = xhr.responseJSON || {};
    let lines = [];
    if (r.errors) Object.values(r.errors).forEach(a => lines.push(...a));
    else if (r.message) lines = String(r.message).split('\n');
    else lines = ['Could not save (error ' + xhr.status + '). Please try again.'];
    const head = lines.length > 1 && !r.errors ? lines.shift() : '';
    return (head ? '<p><strong>' + esc(head) + '</strong></p>' : '')
      + '<ul style="text-align:left;max-height:300px;overflow-y:auto;padding-left:1.2em">'
      + lines.filter(l => l.trim() !== '').map(l => '<li>' + esc(l) + '</li>').join('') + '</ul>';
  }

  $('#waForm').on('submit', function (e) {
    e.preventDefault();
    const form = this, $btn = $('#waSave');
    if ($btn.prop('disabled')) return;

    // drop untouched blank rows (scanner leftovers) before validating
    $rows.children('tr').each(function () {
      const $t = $(this);
      if (!$t.find('.product').val() && !$t.find('.qty').val() && !$t.find('.barcode').val().trim() && $rows.children('tr').length > 1) $t.remove();
    });
    renumber(); recalc();

    let bad = [];
    $rows.children('tr').each(function (k) {
      const q = parseFloat($(this).find('.qty').val());
      if (!q) { $(this).find('.qty').addClass('bad'); bad.push('Row ' + (k + 1) + ': qty must be more or less than 0.'); }
    });
    if (bad.length) { Swal.fire({ icon: 'warning', title: 'Check the rows', html: esc(bad.join('\n')).replace(/\n/g, '<br>') }); return; }
    if (!form.checkValidity()) { form.reportValidity(); return; }

    const html = $btn.html();
    $btn.prop('disabled', true).html('Saving…');
    $.ajax({ url: form.action, type: 'POST', data: $(form).serialize(), headers: { Accept: 'application/json' } })
      .done(function (res) {
        if (res && res.success) { window.location.href = res.redirect; return; }
        Swal.fire({ icon: 'error', title: 'Not saved', text: (res && res.message) || 'Unknown error.' });
        $btn.prop('disabled', false).html(html);
      })
      .fail(function (xhr) {
        if (xhr.status === 419) Swal.fire({ icon: 'warning', title: 'Session expired', text: 'Note your rows, then refresh the page.' });
        else Swal.fire({ icon: 'error', title: 'Not saved', html: errorHtml(xhr), width: 650 });
        $btn.prop('disabled', false).html(html);
      });
  });

  addRow(false);
  recalc();
});
</script>
@endsection
