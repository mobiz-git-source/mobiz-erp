@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $dec = (int) ($currencyDecimals ?? 2); @endphp
<style>
  .sa .fc { width:100%; height:40px; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.86rem; background:#fff; }
  .sa label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:5px; }
  .sa .top { display:grid; grid-template-columns:2fr 1fr 2fr; gap:14px; padding:16px 18px; }
  .sa .select2-container { width:100% !important; }
  .sa .select2-container .select2-selection--single { height:40px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .sa .select2-container .select2-selection--single .select2-selection__rendered { line-height:38px !important; padding-left:12px !important; }
  .sa .select2-container .select2-selection--single .select2-selection__arrow { height:38px !important; }
  .sa .cols { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  .sa .sec-h { display:flex; align-items:center; gap:10px; padding:12px 16px; border-bottom:1px solid var(--line); font-weight:800; font-size:.9rem; }
  .sa .sec-h b.tot { margin-left:auto; font-variant-numeric:tabular-nums; color:var(--accent); }
  .sa .at { width:100%; border-collapse:separate; border-spacing:0; font-size:.8rem; }
  .sa .at th { position:sticky; top:0; background:#f8f9fc; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:8px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .sa .at td { padding:6px 8px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .sa .at .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .sa .at tr.on td { background:#f5f7ff; }
  .sa .at input.amt { width:110px; height:32px; border:1px solid var(--line); border-radius:7px; padding:0 8px; text-align:right; }
  .sa .at input.amt.bad { border-color:#dc2626; background:#fef2f2; }
  .sa .tp { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.66rem; font-weight:800; background:#eef2ff; color:#4338ca; }
  .sa .savebar { display:flex; align-items:center; gap:12px; padding:12px 18px; border-top:1px solid var(--line); background:#fff; position:sticky; bottom:0; }
  .sa .vch td { vertical-align:top; }
  .sa .pill { display:inline-block; padding:1px 9px; border-radius:999px; font-size:.68rem; font-weight:800; }
  .sa .pill.ok { background:#ecfdf5; color:#047857; } .sa .pill.cx { background:#f3f4f6; color:#6b7280; }
  .sa input[type=number]::-webkit-inner-spin-button, .sa input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
  .sa input[type=number] { -moz-appearance:textfield; }
  @media (max-width: 1100px) { .sa .cols, .sa .top { grid-template-columns:1fr; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz sa">
      <div class="mz-hero">
        <div><h1>Supplier credit allocation</h1><p>Set a supplier's credit notes / purchase returns against their purchases and debit notes — no payment needed</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('credit-note-supplier.index')])</div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if(!$ready)<div class="mz-alert err">Supplier credit allocation is not set up yet — run supplier_credit_allocation.sql.</div>@endif

      <form method="POST" action="{{ route('supplier-allocation.store') }}" id="saForm" autocomplete="off">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="mz-card" style="margin-bottom:14px">
          <div class="top">
            <div><label class="fl">Supplier</label>
              <select name="supplier_id" id="saSupplier" class="fc" required>
                <option value="">Select supplier</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" {{ (int) $supplierId === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
              </select></div>
            <div><label class="fl">Date</label><input type="date" name="alloc_date" class="fc" value="{{ old('alloc_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required></div>
            <div><label class="fl">Narration</label><input type="text" name="narration" class="fc" maxlength="255" value="{{ old('narration') }}"></div>
          </div>
        </div>

        <div class="cols">
          <div class="mz-card" style="overflow:hidden">
            <div class="sec-h"><i class="mdi mdi-cash-plus"></i> Credits to use <b class="tot" id="tCred">0</b></div>
            <div class="mz-scroll" style="max-height:48vh;overflow:auto"><table class="at"><thead><tr><th></th><th>Credit</th><th>Type</th><th>Date</th><th class="n">Available</th><th class="n">Use</th></tr></thead>
              <tbody id="saCred"><tr><td colspan="6" class="mz-empty">Select a supplier.</td></tr></tbody></table></div>
          </div>
          <div class="mz-card" style="overflow:hidden">
            <div class="sec-h"><i class="mdi mdi-file-document-outline"></i> Bills to settle <b class="tot" id="tBill">0</b></div>
            <div class="mz-scroll" style="max-height:48vh;overflow:auto"><table class="at"><thead><tr><th></th><th>Bill</th><th>Type</th><th>Date</th><th class="n">Balance</th><th class="n">Settle</th></tr></thead>
              <tbody id="saBill"><tr><td colspan="6" class="mz-empty">Select a supplier.</td></tr></tbody></table></div>
          </div>
        </div>
        <div class="mz-card savebar" style="margin-top:14px">
          <span id="saHint" style="font-size:.82rem;color:var(--muted)">Tick credits and bills; both sides must add up to the same amount. Credits are used in the order listed.</span>
          <button type="submit" class="mz-btn primary" id="saSave" style="margin-left:auto" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-link-variant"></i> Save allocation</button>
        </div>
      </form>

      @if($supplierId)
      <div class="mz-card" style="overflow:hidden;margin-top:14px">
        <div class="sec-h"><i class="mdi mdi-history"></i> Recent allocations of this supplier</div>
        <div class="mz-scroll"><table class="mz-tbl vch">
          <thead><tr><th>Voucher</th><th>Date</th><th>Lines</th><th class="n">Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          @forelse($recent as $v => $lines)
            @php $f = $lines->first(); $live = (int) $f->status === 1; @endphp
            <tr>
              <td><b>{{ $v }}</b>@if($f->narration)<div style="font-size:.74rem;color:var(--muted)">{{ $f->narration }}</div>@endif</td>
              <td>{{ sys_date($f->alloc_date) }}</td>
              <td style="font-size:.78rem">@foreach($lines as $l)<div>{{ $l->source_no }} → {{ $l->target_no }} <span style="color:var(--muted)">{{ number_format($l->amount, $dec) }}</span></div>@endforeach</td>
              <td class="n"><b>{{ number_format($lines->sum('amount'), $dec) }}</b></td>
              <td>@if($live)<span class="pill ok">Active</span>@else<span class="pill cx" title="{{ $f->cancel_reason }}">Undone</span>@endif</td>
              <td>@if($live)<button type="button" class="mz-btn" style="color:#dc2626" onclick="saUndo('{{ $v }}')">Undo</button>@endif</td>
            </tr>
          @empty
            <tr><td colspan="6" class="mz-empty">No allocations for this supplier yet.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </div>
      @endif

      <form method="POST" id="saUndoForm" style="display:none">@csrf<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="cancel_reason" id="saUndoReason"></form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
function saUndo(v) {
  var r = prompt('Undo ' + v + '? The credits and bills become open again.\n\nReason:');
  if (!r || !r.trim()) return;
  var f = document.getElementById('saUndoForm');
  f.action = @json(url('supplier-allocation')) + '/' + encodeURIComponent(v) + '/undo';
  document.getElementById('saUndoReason').value = r.trim();
  f.submit();
}
(function () {
  var DEC = {{ $dec }}, URL = @json(url('supplier-allocation/open'));
  var $ = function (i) { return document.getElementById(i); };
  var r = function (x) { var f = Math.pow(10, DEC); return Math.round((x + Number.EPSILON) * f) / f; };
  var fmt = function (x) { return r(x).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var num = function (el) { return parseFloat(String(el.value || '').replace(/,/g, '')) || 0; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  function rows(list, name) {
    if (!list.length) return '<tr><td colspan="6" class="mz-empty">Nothing open.</td></tr>';
    return list.map(function (x) {
      return '<tr><td><input type="checkbox" class="pick"></td><td><b>' + esc(x.invoice_no) + '</b></td><td><span class="tp">' + esc(x.type) + '</span></td><td style="white-space:nowrap">' + esc(x.date) + '</td>'
        + '<td class="n">' + fmt(x.balance) + '</td><td class="n"><input type="number" step="any" min="0" class="amt" name="' + name + '[' + x.id + ']" data-bal="' + x.balance + '"></td></tr>';
    }).join('');
  }
  function sum(id) { var t = 0, bad = false; $(id).querySelectorAll('input.amt').forEach(function (i) { var v = num(i); t += v; var b = v > parseFloat(i.dataset.bal) + 1e-7; i.classList.toggle('bad', b); bad = bad || b; i.closest('tr').classList.toggle('on', v > 0); i.closest('tr').querySelector('.pick').checked = v > 0; }); return { t: r(t), bad: bad }; }
  function totals() {
    var c = sum('saCred'), b = sum('saBill');
    $('tCred').textContent = fmt(c.t); $('tBill').textContent = fmt(b.t);
    var ok = c.t > 0 && c.t === b.t && !c.bad && !b.bad;
    $('saHint').textContent = c.bad || b.bad ? 'An amount is more than what is open on that line.' : (c.t !== b.t ? 'Credits ' + fmt(c.t) + ' and bills ' + fmt(b.t) + ' must be equal.' : (c.t ? 'Ready: ' + fmt(c.t) + ' will be allocated.' : 'Tick credits and bills; both sides must add up to the same amount.'));
    $('saHint').style.color = (c.bad || b.bad || c.t !== b.t) ? '#b91c1c' : '';
    return ok;
  }
  function load() {
    var id = $('saSupplier').value;
    if (!id) return;
    ['saCred', 'saBill'].forEach(function (t) { $(t).innerHTML = '<tr><td colspan="6" class="mz-empty">Loading…</td></tr>'; });
    Promise.all(['credits', 'bills'].map(function (side) {
      return fetch(URL + '/' + encodeURIComponent(id) + '?side=' + side, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); });
    })).then(function (d) { $('saCred').innerHTML = rows(d[0].invoices || [], 'credits'); $('saBill').innerHTML = rows(d[1].invoices || [], 'bills'); totals(); })
      .catch(function (e) { console.error(e); ['saCred', 'saBill'].forEach(function (t) { $(t).innerHTML = '<tr><td colspan="6" class="mz-empty" style="color:#b91c1c">Could not load. Reload the page.</td></tr>'; }); });
  }
  document.addEventListener('input', function (e) { if (e.target.classList && e.target.classList.contains('amt')) totals(); });
  document.addEventListener('change', function (e) {
    if (!e.target.classList || !e.target.classList.contains('pick')) return;
    var tr = e.target.closest('tr'), i = tr.querySelector('input.amt'), side = tr.closest('tbody').id, other = side === 'saCred' ? 'saBill' : 'saCred';
    if (!e.target.checked) { i.value = ''; totals(); return; }
    var mine = sum(side).t - num(i), theirs = sum(other).t, need = theirs > mine ? r(theirs - mine) : parseFloat(i.dataset.bal);
    i.value = r(Math.min(parseFloat(i.dataset.bal), need > 0 ? need : parseFloat(i.dataset.bal))).toFixed(DEC);
    totals();
  });
  var go = function () { var id = $('saSupplier').value; window.location = @json(route('supplier-allocation.index')) + (id ? '?supplier_id=' + encodeURIComponent(id) : ''); };
  if (window.jQuery && jQuery.fn.select2) jQuery('#saSupplier').select2({ width: '100%' }).on('select2:select', go);
  else $('saSupplier').addEventListener('change', go);
  $('saForm').addEventListener('submit', function (e) { if (!totals()) { e.preventDefault(); alert($('saHint').textContent); return; } $('saSave').disabled = true; });
  load();
})();
</script>
@endsection
