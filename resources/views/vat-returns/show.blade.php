@extends('layouts.layout')
@section('content')
@include('vat-returns._style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $d = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : '';
    $draft = $r->status === 'Draft';
    $refund = (float) $r->net_vat < 0;
    $open = round(abs((float) $r->net_vat) - (float) $r->settled, $dec);
    $q = 'from=' . $r->period_from . '&to=' . $r->period_to;
    // (2026-11-18) every document line opens its list of documents on this page
    $dl = fn ($box) => '<button type="button" class="vr-dl" data-box="' . $box . '" title="Show the documents">details &rarr;</button>';
    $vrSaved = [
        'sales' => [(float) $r->sales_taxable, (float) $r->sales_vat], 'sales_zero' => [(float) $r->sales_zero, 0],
        'sales_return' => [(float) $r->sales_return_taxable, (float) $r->sales_return_vat],
        'purchase' => [(float) $r->purchase_taxable, (float) $r->purchase_vat], 'purchase_zero' => [(float) $r->purchase_zero, 0],
        'purchase_return' => [(float) $r->purchase_return_taxable, (float) $r->purchase_return_vat],
    ];
    $acc = fn ($id) => $id && isset($accounts[$id]) ? $accounts[$id]->name : '—';
    $labels = ['sales_taxable' => 'Standard-rated sales', 'sales_vat' => 'VAT on sales', 'sales_zero' => 'Sales with no VAT', 'sales_return_taxable' => 'Sales returns', 'sales_return_vat' => 'VAT on sales returns',
               'purchase_taxable' => 'Standard-rated purchases', 'purchase_vat' => 'VAT on purchases', 'purchase_zero' => 'Purchases with no VAT', 'purchase_return_taxable' => 'Purchase returns', 'purchase_return_vat' => 'VAT on purchase returns'];
@endphp
<div class="main-panel vr-panel">
  <div class="content-wrapper">
    <div class="vr">
      <div class="vr-hero">
        <div class="row1">
          <div>
            <h1>VAT return {{ $r->return_no }} <span class="pill p-{{ \Illuminate\Support\Str::before($r->status, ' ') }}" style="vertical-align:middle;margin-left:6px">{{ $r->status }}</span></h1>
            <p>{{ $d($r->period_from) }} – {{ $d($r->period_to) }} &middot; due {{ $d($r->due_date) }}@if($r->fta_reference) &middot; authority ref {{ $r->fta_reference }}@endif</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="vr-hb" href="{{ route('vat-returns.index') }}">&larr; All returns</a>
            <a class="vr-hb" href="{{ url('vat/summary?' . $q) }}" target="_blank">VAT summary for this period</a>
            {{-- (2026-11-25) return figures + every document behind them, to send to the admin before filing --}}
            <a class="vr-hb" href="{{ route('vat-returns.summary', $r->id) }}?format=excel" title="Return figures and all documents of the period, one sheet per line">&#8681; Summary Excel</a>
            <a class="vr-hb" href="{{ route('vat-returns.summary', $r->id) }}?format=pdf" title="Return figures and all documents of the period, with prepared / approved lines">&#8681; Summary PDF</a>
          </div>
        </div>
      </div>

      @if(session('error'))<div class="vr-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="vr-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="vr-alert err">{{ $errors->first() }}</div>@endif
      @if($drift)
        <div class="vr-alert warn">
          <b>Documents of this period changed after the figures were saved.</b>
          @foreach($drift as $k => $x) {{ $labels[$k] ?? $k }}: saved {{ $m($x['saved']) }}, now {{ $m($x['now']) }}@if(!$loop->last);@endif @endforeach
          @if($draft) &mdash; press <b>Recalculate</b> to take the new figures.@else &mdash; the filed return keeps its figures; correct the difference in the next return.@endif
        </div>
      @endif

      <div class="vr-grid">
        <div class="vr-card c7">
          <h3><span>Return figures</span><small>from confirmed documents</small></h3>
          <table class="vr-tbl">
            <thead><tr><th></th><th class="n">Amount</th><th class="n">VAT</th></tr></thead>
            <tbody>
              <tr><td>Standard-rated sales {!! $dl('sales') !!}</td><td class="n">{{ $m($r->sales_taxable) }}</td><td class="n">{{ $m($r->sales_vat) }}</td></tr>
              <tr><td>Sales with no VAT <span class="vr-muted">(zero-rated / exempt)</span> {!! $dl('sales_zero') !!}</td><td class="n">{{ $m($r->sales_zero) }}</td><td class="n">–</td></tr>
              <tr><td>Less sales returns {!! $dl('sales_return') !!}</td><td class="n">{{ $m(-$r->sales_return_taxable) }}</td><td class="n">{{ $m(-$r->sales_return_vat) }}</td></tr>
              <tr><td>Output VAT adjustment @if($r->adjustment_note && (float) $r->output_adjustment != 0)<span class="vr-muted">· {{ $r->adjustment_note }}</span>@endif</td><td class="n"></td><td class="n">{{ $m($r->output_adjustment) }}</td></tr>
              <tr style="background:#f6f6ff"><td><b>Output VAT</b></td><td class="n"></td><td class="n"><b>{{ $m($r->output_vat) }}</b></td></tr>
              <tr><td>Standard-rated purchases {!! $dl('purchase') !!}</td><td class="n">{{ $m($r->purchase_taxable) }}</td><td class="n">{{ $m($r->purchase_vat) }}</td></tr>
              <tr><td>Purchases with no VAT {!! $dl('purchase_zero') !!}</td><td class="n">{{ $m($r->purchase_zero) }}</td><td class="n">–</td></tr>
              <tr><td>Less purchase returns {!! $dl('purchase_return') !!}</td><td class="n">{{ $m(-$r->purchase_return_taxable) }}</td><td class="n">{{ $m(-$r->purchase_return_vat) }}</td></tr>
              <tr><td>Input VAT adjustment @if($r->adjustment_note && (float) $r->input_adjustment != 0)<span class="vr-muted">· {{ $r->adjustment_note }}</span>@endif</td><td class="n"></td><td class="n">{{ $m($r->input_adjustment) }}</td></tr>
              <tr style="background:#f6f6ff"><td><b>Input VAT (recoverable)</b></td><td class="n"></td><td class="n"><b>{{ $m($r->input_vat) }}</b></td></tr>
            </tbody>
            <tfoot><tr><td>{{ $refund ? 'Net VAT refundable' : 'Net VAT payable' }}</td><td></td><td class="n" style="font-size:1rem">{{ $m(abs($r->net_vat)) }}</td></tr></tfoot>
          </table>
        </div>

        <div class="c5" style="display:flex;flex-direction:column;gap:10px">
          <div class="vr-card">
            <h3><span>Status</span><small>{{ $r->filed_at ? 'filed ' . $d($r->filed_at) : 'not filed' }}</small></h3>
            <div class="vr-kv">
              <div><span>{{ $refund ? 'Refund due' : 'VAT due' }}</span><b>{{ $m(abs($r->net_vat)) }}</b></div>
              <div><span>{{ $refund ? 'Received' : 'Paid' }}</span><b>{{ $m($r->settled) }}</b></div>
              <div><span>Open</span><b style="{{ !$draft && $open > 0 ? 'color:var(--bad)' : '' }}">{{ $draft ? '–' : $m($open) }}</b></div>
              @if((float) $r->penalty > 0)<div><span>Penalties paid</span><b>{{ $m($r->penalty) }}</b></div>@endif
              @if((float) ($r->service_charge ?? 0) > 0)<div><span>Service charges paid</span><b>{{ $m($r->service_charge) }}</b></div>@endif
            </div>
          </div>

          @if($draft)
            <div class="vr-card">
              <h3><span>Adjust &amp; recalculate</span><small>draft only</small></h3>
              <form method="POST" action="{{ route('vat-returns.update', $r->id) }}" class="vr-once">
                @csrf
                <div class="vr-fg">
                  <div class="vr-f"><label>Output VAT adjustment</label><input class="fc" type="number" step="any" name="output_adjustment" value="{{ old('output_adjustment', (float) $r->output_adjustment) }}"></div>
                  <div class="vr-f"><label>Input VAT adjustment</label><input class="fc" type="number" step="any" name="input_adjustment" value="{{ old('input_adjustment', (float) $r->input_adjustment) }}"></div>
                </div>
                <div class="vr-f" style="margin-top:8px"><label>Reason for adjustment</label><input class="fc" name="adjustment_note" value="{{ old('adjustment_note', $r->adjustment_note) }}" placeholder="e.g. VAT on expenses booked by JV, bad debt relief"></div>
                <div class="vr-f" style="margin-top:8px"><label>Notes</label><textarea class="fc" name="notes">{{ old('notes', $r->notes) }}</textarea></div>
                <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"><button class="vr-btn" type="submit">Recalculate &amp; save</button></div>
              </form>
            </div>
            <div class="vr-card">
              <h3><span>File the return</span></h3>
              @if(!$settings->id)
                <div class="vr-alert warn" style="margin:0">Save the VAT settings (accounts) first &mdash; <a href="{{ route('vat-returns.index') }}">open settings</a>.</div>
              @else
              <form method="POST" action="{{ route('vat-returns.file', $r->id) }}" class="vr-once" data-confirm="File {{ $r->return_no }}? The VAT accounts will be set off for this period.">
                @csrf
                <div class="vr-fg">
                  <div class="vr-f"><label>Posting date</label><input type="date" class="fc" name="posting_date" value="{{ old('posting_date', $r->posting_date ?: $r->period_to) }}" required></div>
                  <div class="vr-f"><label>Authority reference</label><input class="fc" name="fta_reference" value="{{ old('fta_reference', $r->fta_reference) }}" placeholder="Return / acknowledgement no."></div>
                </div>
                @if($postsGl)
                <p class="vr-muted" style="margin:8px 0">Entry: Dr {{ $acc($settings->output_account_id) }} {{ $m($r->output_vat) }} &middot; Cr {{ $acc($settings->input_account_id) }} {{ $m($r->input_vat) }} &middot;
                  {{ $refund ? 'Dr ' . $acc($settings->refund_account_id) : 'Cr ' . $acc($settings->payable_account_id) }} {{ $m(abs($r->net_vat)) }} (amounts on the same account are netted).</p>
                @endif
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                  <button class="vr-btn pri" type="submit">File return</button>
                </div>
              </form>
              <form method="POST" action="{{ route('vat-returns.destroy', $r->id) }}" class="vr-once" data-confirm="Delete draft {{ $r->return_no }}?" style="margin-top:8px">@csrf<button class="vr-btn danger sm" type="submit">Delete draft</button></form>
              @endif
            </div>
          @else
            @if($open > 0)
            <div class="vr-card">
              <h3><span>{{ $refund ? 'Record refund received' : 'Record payment' }}</span><small>open {{ $m($open) }}</small></h3>
              <form method="POST" action="{{ route('vat-returns.pay', $r->id) }}" class="vr-once" id="payForm">
                @csrf
                <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:8px;font-size:.82rem">
                  <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="radio" name="mode" value="posted" {{ old('mode', 'posted') === 'posted' ? 'checked' : '' }}> {{ $refund ? 'Received in bank (post entry)' : 'Pay from bank (post entry)' }}</label>
                  <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="radio" name="mode" value="linked" {{ old('mode') === 'linked' ? 'checked' : '' }}> Already booked by a JV (link only)</label>
                </div>
                <div class="vr-fg">
                  <div class="vr-f"><label>Date</label><input type="date" class="fc" name="pay_date" value="{{ old('pay_date', date('Y-m-d')) }}" required></div>
                  <div class="vr-f"><label>{{ $refund ? 'Refund amount' : 'VAT amount' }}</label><input type="number" step="any" class="fc" name="amount" value="{{ old('amount', $open) }}" required data-dec="{{ $dec }}"></div>
                  @if(!$refund)<div class="vr-f"><label>Penalty (if any)</label><input type="number" step="any" min="0" class="fc pay-part" name="penalty" value="{{ old('penalty', 0) }}"></div>
                  <div class="vr-f"><label>Service charge (card)</label><input type="number" step="any" min="0" class="fc pay-part" name="service_charge" value="{{ old('service_charge', 0) }}" title="Charged by the authority when paying by card"></div>@endif
                  <div class="vr-f m-posted"><label>Bank</label>
                    <select class="fc" name="bank_id"><option value="">Choose bank</option>@foreach($banks as $b)<option value="{{ $b->id }}" {{ (string) old('bank_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->bank_name }}</option>@endforeach</select></div>
                  <div class="vr-f m-linked"><label>Journal no.</label><input class="fc" name="linked_journal" value="{{ old('linked_journal') }}" placeholder="e.g. JV0234"></div>
                  <div class="vr-f"><label>Reference</label><input class="fc" name="reference" value="{{ old('reference') }}" placeholder="Transfer / cheque no."></div>
                </div>
                @if(!$refund)<div class="vr-paytotal">Payment to the tax authority <b id="payTotal">{{ $m($open) }}</b><small>VAT + penalty + service charge{{ $postsGl && empty($settings->service_charge_account_id) ? ' · choose a service charge account in VAT settings to post a charge' : '' }}</small></div>@endif
                @if(!$postsGl)<p class="vr-muted" style="margin:8px 0 0">Account posting is off for this store: the payment is recorded without a GL entry.</p>@endif
                <div style="margin-top:10px"><button class="vr-btn ok" type="submit">{{ $refund ? 'Save refund' : 'Save payment' }}</button></div>
              </form>
            </div>
            @endif
            @if($payments->isEmpty())
            <div class="vr-card">
              <form method="POST" action="{{ route('vat-returns.unfile', $r->id) }}" class="vr-once" data-confirm="Cancel the filing of {{ $r->return_no }}? The filing entry is reversed and the return becomes a draft.">
                @csrf<button class="vr-btn danger sm" type="submit">Cancel filing</button> <span class="vr-muted">reverses the filing entry; possible while no payment is recorded</span>
              </form>
            </div>
            @endif
          @endif
        </div>

        <div class="vr-card c12">
          <h3><span>{{ $refund ? 'Refunds received' : 'Payments to the tax authority' }}</span><small>{{ $payments->count() }}</small></h3>
          <div style="overflow-x:auto">
          <table class="vr-tbl">
            <thead><tr><th>Voucher</th><th>Date</th><th>How</th><th>Bank / journal</th><th>Reference</th><th class="n">{{ $refund ? 'Amount' : 'VAT' }}</th><th class="n">Penalty</th><th class="n">Service charge</th><th class="n">Total paid</th><th></th></tr></thead>
            <tbody>
              @forelse($payments as $p)
                <tr>
                  <td><b>{{ $p->voucher_no }}</b></td><td>{{ $d($p->pay_date) }}</td>
                  <td>{{ $p->mode === 'linked' ? 'Linked JV' : 'Posted here' }}</td>
                  <td>{{ $p->mode === 'linked' ? $p->linked_journal : $p->bank_name }}</td>
                  <td>{{ $p->reference }}</td>
                  <td class="n">{{ $m($p->amount) }}</td><td class="n">{{ (float) $p->penalty ? $m($p->penalty) : '–' }}</td>
                  <td class="n">{{ (float) ($p->service_charge ?? 0) ? $m($p->service_charge) : '–' }}</td>
                  <td class="n"><b>{{ $m((float) $p->amount + (float) $p->penalty + (float) ($p->service_charge ?? 0)) }}</b></td>
                  <td class="n">
                    <form method="POST" action="{{ route('vat-returns.payment.reverse', [$r->id, $p->id]) }}" class="vr-once" data-confirm="Reverse {{ $p->voucher_no }}?{{ $p->mode === 'posted' ? ' Its entry is reversed.' : '' }}" style="margin:0">@csrf<button class="vr-btn danger sm" type="submit">Reverse</button></form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="10" class="vr-muted" style="text-align:center;padding:18px">Nothing recorded yet.</td></tr>
              @endforelse
            </tbody>
            @if($payments->count() > 1)
            <tfoot><tr><td colspan="5">Total</td><td class="n">{{ $m($payments->sum('amount')) }}</td><td class="n">{{ $m($payments->sum('penalty')) }}</td><td class="n">{{ $m($payments->sum(fn ($p) => (float) ($p->service_charge ?? 0))) }}</td>
              <td class="n">{{ $m($payments->sum(fn ($p) => (float) $p->amount + (float) $p->penalty + (float) ($p->service_charge ?? 0))) }}</td><td></td></tr></tfoot>
            @endif
          </table>
          </div>
        </div>

        @if($glLines->isNotEmpty())
        <div class="vr-card c12">
          <h3><span>Accounting entries</span><small>filing, payments and reversals</small></h3>
          <div style="overflow-x:auto">
          <table class="vr-tbl">
            <thead><tr><th>Date</th><th>Reference</th><th>Type</th><th>Account</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead>
            <tbody>
              @foreach($glLines as $g)
                <tr style="{{ $g->is_reversed ? 'opacity:.55' : '' }}"><td>{{ $d($g->date) }}</td><td>{{ $g->reference_no }}</td><td>{{ $g->transaction_type }}{{ $g->is_reversed ? ' (reversed)' : '' }}</td><td>{{ $g->name }}</td>
                  <td class="n">{{ (float) $g->dr ? $m($g->dr) : '' }}</td><td class="n">{{ (float) $g->cr ? $m($g->cr) : '' }}</td></tr>
              @endforeach
            </tbody>
          </table>
          </div>
        </div>
        @endif
      </div>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('form.vr-once').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var msg = f.getAttribute('data-confirm');
      if (msg && !confirm(msg)) { e.preventDefault(); return; }
      var b = f.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; }, 0);
    });
  });
  (function () {
    var f = document.getElementById('payForm'); if (!f) { return; }
    function sync() {
      var linked = f.querySelector('input[name=mode]:checked').value === 'linked';
      f.querySelectorAll('.m-posted').forEach(function (el) { el.style.display = linked ? 'none' : ''; });
      f.querySelectorAll('.m-linked').forEach(function (el) { el.style.display = linked ? '' : 'none'; });
    }
    f.querySelectorAll('input[name=mode]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
    // (2026-12-13) one payment to the authority: VAT + penalty + service charge
    var tot = document.getElementById('payTotal'), amt = f.querySelector('input[name=amount]');
    function total() { if (!tot) { return; } var t = 0; [amt].concat([].slice.call(f.querySelectorAll('.pay-part'))).forEach(function (i) { t += parseFloat(i.value) || 0; });
      var d = parseInt(amt.dataset.dec, 10) || 2; tot.textContent = t.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }); }
    [amt].concat([].slice.call(f.querySelectorAll('.pay-part'))).forEach(function (i) { i.addEventListener('input', total); });
    total();
  })();
</script>
<div class="vr-mdl" id="vrDocs" aria-hidden="true">
  <div class="vr-mdl-box" role="dialog" aria-modal="true" aria-labelledby="vrDocsT">
    <div class="vr-mdl-h">
      <div><b id="vrDocsT">Documents</b><small id="vrDocsS"></small></div>
      <div style="display:flex;gap:8px;align-items:center">
        <input type="search" id="vrDocsQ" placeholder="Search document, party, TRN, narration..." autocomplete="off">
        <a class="vr-btn sm" id="vrDocsCsv" href="#">Excel (CSV)</a>
        <button type="button" class="vr-x" data-close aria-label="Close">&times;</button>
      </div>
    </div>
    <div class="vr-mdl-b" id="vrDocsB"></div>
  </div>
</div>
<div class="vr-mdl" id="vrDoc" aria-hidden="true" style="z-index:1062">
  <div class="vr-mdl-box" style="max-width:860px" role="dialog" aria-modal="true">
    <div class="vr-mdl-h">
      <div><b id="vrDocT">Document</b><small id="vrDocS"></small></div>
      <div style="display:flex;gap:8px;align-items:center"><a class="vr-btn sm" id="vrDocP" href="#" target="_blank" style="display:none">Print</a><button type="button" class="vr-x" data-close aria-label="Close">&times;</button></div>
    </div>
    <div class="vr-mdl-b" id="vrDocB"></div>
  </div>
</div>
<style>
  #vrDocsB td.vr-narr { white-space:normal; min-width:160px; max-width:280px; color:#4b5563; font-size:.76rem; }
  .vr-dl { border:0; background:none; padding:0 0 0 4px; color:var(--accent, #4f46e5); font-size:.74rem; font-weight:600; cursor:pointer; }
  .vr-dl:hover { text-decoration:underline; }
  .vr-mdl { position:fixed; inset:0; background:rgba(17,24,39,.45); display:none; align-items:flex-start; justify-content:center; padding:5vh 16px; z-index:1060; }
  .vr-mdl.on { display:flex; }
  .vr-mdl-box { background:#fff; border-radius:14px; width:100%; max-width:1100px; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
  .vr-mdl-h { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 18px; border-bottom:1px solid var(--line, #e5e7eb); flex-wrap:wrap; }
  .vr-mdl-h b { font-size:.98rem; display:block; }
  .vr-mdl-h small { color:var(--muted, #6b7280); font-size:.76rem; }
  .vr-mdl-h input[type=search] { height:30px; width:240px; max-width:100%; border:1px solid var(--line, #e5e7eb); border-radius:8px; padding:0 10px; font-size:.8rem; }
  .vr-mdl-b { overflow:auto; padding:0 18px 14px; }
  .vr-mdl-b table { width:100%; border-collapse:collapse; font-size:.8rem; }
  .vr-mdl-b th { position:sticky; top:0; background:#f8f9fc; text-align:left; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.03em; color:#6b7280; padding:9px 8px; border-bottom:1px solid var(--line, #e5e7eb); z-index:1; }
  .vr-mdl-b td { padding:7px 8px; border-bottom:1px solid #f1f2f6; }
  .vr-mdl-b .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .vr-mdl-b tfoot td { font-weight:800; background:#f6f6ff; position:sticky; bottom:0; }
  .vr-mdl-b tr.go { cursor:pointer; }
  .vr-mdl-b tr.go:hover td { background:#fafbff; }
  .vr-mdl-b tr.go td:nth-child(2) { color:var(--accent, #4f46e5); font-weight:600; }
  .vr-mdl-note { margin:12px 0 0; padding:9px 12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:.78rem; }
  .vr-mdl-empty { padding:30px; text-align:center; color:#6b7280; }
  .vr-x { border:0; background:#f3f4f6; width:30px; height:30px; border-radius:8px; font-size:1.2rem; line-height:1; cursor:pointer; }
</style>
<script>
(function () {
  var DEC = {{ $dec }}, linesUrl = @json(route('vat-returns.lines', $r->id)), docUrl = @json(route('vat.doc-lines'));
  var saved = {!! json_encode($vrSaved) !!};
  var M = document.getElementById('vrDocs'), B = document.getElementById('vrDocsB'), Q = document.getElementById('vrDocsQ');
  var D = document.getElementById('vrDoc'), DB_ = document.getElementById('vrDocB');
  var rows = [], data = null;
  function f(v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function open(m) { m.classList.add('on'); m.setAttribute('aria-hidden', 'false'); }
  function close(m) { m.classList.remove('on'); m.setAttribute('aria-hidden', 'true'); }
  [M, D].forEach(function (m) {
    m.addEventListener('click', function (ev) { if (ev.target === m || ev.target.closest('[data-close]')) close(m); });
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { if (D.classList.contains('on')) close(D); else close(M); } });

  function render() {
    var q = (Q.value || '').trim().toLowerCase();
    var list = !q ? rows : rows.filter(function (r) { return (r.no + ' ' + r.ref + ' ' + r.party + ' ' + r.trn + ' ' + r.date + ' ' + (r.narration || '')).toLowerCase().indexOf(q) >= 0; });
    if (!rows.length) { B.innerHTML = '<div class="vr-mdl-empty">No confirmed documents in this period for this line.</div>'; return; }
    var t = 0, v = 0, g = 0, h = '<table><thead><tr><th>Date</th><th>Document</th><th>Reference</th><th>' + e(data.party) + '</th><th>TRN</th><th>Narration</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Total</th></tr></thead><tbody>';
    list.forEach(function (r) {
      t += r.taxable; v += r.vat; g += r.total;
      var go = r.kind !== 'wms';
      h += '<tr' + (go ? ' class="go" data-kind="' + r.kind + '" data-id="' + r.id + '" title="Show the items"' : '') + '><td>' + e(r.date) + '</td><td>' + e(r.no) + (r.kind === 'wms' ? ' <span style="color:#6b7280;font-size:.7rem">(warehouse service)</span>' : '') + '</td><td>' + e(r.ref) + '</td><td>' + e(r.party) + '</td><td>' + e(r.trn) + '</td><td class="vr-narr">' + e(r.narration) + '</td><td class="n">' + f(r.taxable) + '</td><td class="n">' + f(r.vat) + '</td><td class="n">' + f(r.total) + '</td></tr>';
    });
    h += '</tbody><tfoot><tr><td colspan="6">' + list.length + (q ? ' of ' + rows.length : '') + ' document' + (list.length === 1 ? '' : 's') + '</td><td class="n">' + f(t) + '</td><td class="n">' + f(v) + '</td><td class="n">' + f(g) + '</td></tr></tfoot></table>';
    var s = saved[data.box];
    if (!q && s && (Math.abs(s[0] - data.taxable) >= 0.0005 || Math.abs(s[1] - data.vat) >= 0.0005)) {
      h += '<div class="vr-mdl-note">The return holds ' + f(s[0]) + ' / VAT ' + f(s[1]) + ' for this line. The documents now add up to ' + f(data.taxable) + ' / VAT ' + f(data.vat) + ' &mdash; a document was changed after the figures were saved.</div>';
    }
    B.innerHTML = h;
  }
  var tq; Q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(render, 120); });

  document.querySelectorAll('.vr-dl').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = b.getAttribute('data-box');
      document.getElementById('vrDocsT').textContent = 'Loading…';
      document.getElementById('vrDocsS').textContent = '';
      document.getElementById('vrDocsCsv').href = linesUrl + '?box=' + box + '&export=csv';
      Q.value = ''; rows = []; B.innerHTML = '<div class="vr-mdl-empty">Loading…</div>'; open(M);
      fetch(linesUrl + '?box=' + box, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json().catch(function () { throw new Error('The server returned an error (' + r.status + ').'); }); })
        .then(function (j) {
          if (!j.success) throw new Error(j.error || 'Could not load the documents.');
          data = j; data.box = box; rows = j.rows;
          document.getElementById('vrDocsT').textContent = j.title;
          document.getElementById('vrDocsS').textContent = {!! json_encode($r->return_no . ' · ' . $d($r->period_from) . ' – ' . $d($r->period_to), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!} + ' · ' + j.count + ' document' + (j.count === 1 ? '' : 's');
          render(); Q.focus();
        })
        .catch(function (err) { document.getElementById('vrDocsT').textContent = 'Documents'; B.innerHTML = '<div class="vr-mdl-empty" style="color:#b91c1c">' + e(err.message) + '</div>'; });
    });
  });

  B.addEventListener('click', function (ev) {
    var tr = ev.target.closest('tr.go'); if (!tr) return;
    var P = document.getElementById('vrDocP');
    document.getElementById('vrDocT').textContent = 'Loading…'; document.getElementById('vrDocS').textContent = '';
    P.style.display = 'none'; DB_.innerHTML = '<div class="vr-mdl-empty">Loading…</div>'; open(D);
    fetch(docUrl + '?kind=' + tr.getAttribute('data-kind') + '&id=' + tr.getAttribute('data-id'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { throw new Error('The server returned an error (' + r.status + ').'); }); })
      .then(function (j) {
        if (!j.success) throw new Error(j.error || 'Could not load the document.');
        document.getElementById('vrDocT').textContent = j.invoice_no || 'Document';
        document.getElementById('vrDocS').textContent = (j.date || '') + (j.narration ? ' · ' + j.narration : '');
        if (j.print_url) { P.href = j.print_url; P.style.display = ''; }
        var h = '<table><thead><tr><th>Item</th><th>Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Total</th></tr></thead><tbody>';
        (j.lines || []).forEach(function (l) {
          h += '<tr><td>' + e(l.item) + (l.note ? '<div style="color:#6b7280;font-size:.72rem">' + e(l.note) + '</div>' : '') + '</td><td>' + e(l.unit) + '</td><td class="n">' + Number(l.qty) + '</td><td class="n">' + f(l.rate) + '</td><td class="n">' + f(l.taxable) + '</td><td class="n">' + f(l.vat) + '</td><td class="n">' + f(l.total) + '</td></tr>';
        });
        if (!(j.lines || []).length) h += '<tr><td colspan="7" class="vr-mdl-empty">No item lines.</td></tr>';
        h += '</tbody><tfoot><tr><td colspan="4">Document total (after discount and round off)</td><td class="n">' + f(j.taxable) + '</td><td class="n">' + f(j.vat) + '</td><td class="n">' + f(j.total) + '</td></tr></tfoot></table>';
        DB_.innerHTML = h;
      })
      .catch(function (err) { document.getElementById('vrDocT').textContent = 'Document'; DB_.innerHTML = '<div class="vr-mdl-empty" style="color:#b91c1c">' + e(err.message) + '</div>'; });
  });
})();
</script>
@endsection
