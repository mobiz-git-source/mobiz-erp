@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) New group fund transfer: saved as "waiting for approval"; posts in both companies when approved --}}
@php
  $T = \App\Http\Controllers\GroupController::TYPES;
  $byCo = $banks->groupBy('store_id');
  $bankJs = $banks->map(fn ($b) => ['id' => $b->id, 'co' => (int) $b->store_id, 'cur' => (string) $b->currency, 'bal' => round($b->balance, $dec), 'name' => $b->bank_name])->values();
  $base = $g->currency ?: 'AED';
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>New fund transfer</h1><p>Moves funds between the group bank and the companies' banks. Another group user approves it, then it posts in both companies.</p></div></div>
      @include('group.nav')
      @if($missing)<div class="mz-alert err">Group setup is not complete ({{ implode(', ', array_slice($missing, 0, 3)) }}{{ count($missing) > 3 ? '…' : '' }}). A transfer between those companies cannot be saved until it is. <a href="{{ route('group.setup') }}">Group setup</a></div>@endif
      <div class="mz-card wf" style="padding:16px">
        <form method="POST" action="{{ route('group.transfer.store') }}" id="ftForm">
          @csrf
          <div class="grid">
            <div><label class="req">Date</label><input type="date" name="transfer_date" class="fc" value="{{ old('transfer_date', date('Y-m-d')) }}" required></div>
            <div><label class="req">Type</label>
              <select name="transfer_type" id="ftType" class="fc">
                @foreach($T as $k => $l)<option value="{{ $k }}" @selected(old('transfer_type', $link ? ($link->transfer_type === 'allocation' ? 'return' : 'allocation') : 'allocation') === $k)>{{ $l }}</option>@endforeach
              </select>
              <div class="hint" id="ftTypeHint"></div>
            </div>
            <div><label>Reference</label><input name="reference" class="fc" maxlength="100" value="{{ old('reference') }}" placeholder="bank reference, board note…"></div>
            <div><label>Moves / returns</label>
              <select name="link_transfer_id" class="fc">
                <option value="">—</option>
                @foreach($recentPosted as $r)<option value="{{ $r->id }}" @selected(old('link_transfer_id', $link->id ?? '') == $r->id)>{{ $r->transfer_no }} · {{ $T[$r->transfer_type] ?? '' }} · {{ $cos[$r->to_store_id]->name ?? '' }} · {{ number_format($r->base_amount, $dec) }}</option>@endforeach
              </select>
              <div class="hint">optional: the earlier transfer this one returns or moves on</div>
            </div>

            <div class="span2"><div class="sec" style="margin-top:4px">From</div>
              <label class="req">Bank</label>
              <select name="from_bank_id" id="ftFrom" class="fc" required>
                <option value="">Choose the bank the money leaves…</option>
                @foreach($cos as $cid => $c)<optgroup label="{{ $c->name }}{{ $cid == $g->id ? ' (group)' : '' }}" data-co="{{ $cid }}">@foreach($byCo[$cid] ?? [] as $b)<option value="{{ $b->id }}" @selected(old('from_bank_id') == $b->id)>{{ $b->bank_name }} {{ $b->account_no ? '· ' . $b->account_no : '' }} ({{ $b->currency ?: $base }})</option>@endforeach</optgroup>@endforeach
              </select>
              <div class="hint" id="ftFromBal"></div>
            </div>
            <div class="span2"><div class="sec" style="margin-top:4px">To</div>
              <label class="req">Bank</label>
              <select name="to_bank_id" id="ftTo" class="fc" required>
                <option value="">Choose the bank the money goes to…</option>
                @foreach($cos as $cid => $c)<optgroup label="{{ $c->name }}{{ $cid == $g->id ? ' (group)' : '' }}" data-co="{{ $cid }}">@foreach($byCo[$cid] ?? [] as $b)<option value="{{ $b->id }}" @selected(old('to_bank_id') == $b->id)>{{ $b->bank_name }} {{ $b->account_no ? '· ' . $b->account_no : '' }} ({{ $b->currency ?: $base }})</option>@endforeach</optgroup>@endforeach
              </select>
              <div class="hint" id="ftToBal"></div>
            </div>

            <div><label class="req">Amount sent <span id="ftCurF"></span></label><input type="number" step="0.0001" min="0" name="from_amount" id="ftAmt" class="fc" value="{{ old('from_amount') }}" required></div>
            <div><label class="req">Rate of the sending bank</label><input type="number" step="0.000001" min="0" name="from_rate" id="ftRateF" class="fc" value="{{ old('from_rate', 1) }}" required><div class="hint">1 <span class="curF">…</span> = ? {{ $base }}</div></div>
            <div><label class="req">Rate of the receiving bank</label><input type="number" step="0.000001" min="0" name="to_rate" id="ftRateT" class="fc" value="{{ old('to_rate', 1) }}" required><div class="hint">1 <span class="curT">…</span> = ? {{ $base }}</div></div>
            <div><label>Bank charges <span id="ftCurC"></span></label><input type="number" step="0.0001" min="0" name="charges" class="fc" value="{{ old('charges') }}"><div class="hint">paid by the sender, on top</div></div>

            <div class="span-all" id="ftSum" style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:10px;padding:10px 12px;font-size:.86rem"></div>
            <div class="span-all"><label class="req">Purpose</label><textarea name="purpose" class="fc" maxlength="500" required placeholder="What the funds are for">{{ old('purpose') }}</textarea></div>
          </div>
          <div class="foot"><a href="{{ route('group.transfers') }}" class="mz-btn" style="height:36px">Cancel</a><button type="submit" class="mz-btn primary" style="height:36px;padding:0 18px"><i class="mdi mdi-send"></i> Save for approval</button></div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var BANKS = @json($bankJs), GROUP = {{ (int) $g->id }}, BASE = @json($base), DEC = {{ (int) $dec }};
  var NAMES = @json($cos->map(fn ($c) => $c->name));
  var byId = {}; BANKS.forEach(function (b) { byId[b.id] = b; });
  var nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  var $ = function (id) { return document.getElementById(id); };
  var HINT = { allocation: 'Group bank → a company', 'return': 'A company → group bank', reallocation: 'One company → another company' };
  function allowed(sel, side) {
    var t = $('ftType').value;
    sel.querySelectorAll('optgroup').forEach(function (og) {
      var co = +og.dataset.co, grp = co === GROUP, ok;
      if (t === 'allocation') ok = side === 'from' ? grp : !grp;
      else if (t === 'return') ok = side === 'from' ? !grp : grp;
      else ok = !grp;
      og.disabled = !ok; og.style.display = ok ? '' : 'none';
      if (!ok && sel.selectedOptions[0] && sel.selectedOptions[0].parentNode === og) sel.value = '';
    });
  }
  function cur(b) { return b ? (b.cur || BASE) : '…'; }
  function calc() {
    $('ftTypeHint').textContent = HINT[$('ftType').value] || '';
    allowed($('ftFrom'), 'from'); allowed($('ftTo'), 'to');
    var f = byId[$('ftFrom').value], t = byId[$('ftTo').value];
    $('ftFromBal').textContent = f ? NAMES[f.co] + ' · balance ' + nf.format(f.bal) + ' ' + BASE : '';
    $('ftToBal').textContent = t ? NAMES[t.co] + ' · balance ' + nf.format(t.bal) + ' ' + BASE : '';
    $('ftCurF').textContent = f ? '(' + cur(f) + ')' : ''; $('ftCurC').textContent = f ? '(' + cur(f) + ')' : '';
    document.querySelectorAll('.curF').forEach(function (e) { e.textContent = cur(f); });
    document.querySelectorAll('.curT').forEach(function (e) { e.textContent = cur(t); });
    if (f && cur(f) === BASE) $('ftRateF').value = 1;
    if (t && cur(t) === BASE) $('ftRateT').value = 1;
    var amt = parseFloat($('ftAmt').value) || 0, rf = parseFloat($('ftRateF').value) || 0, rt = parseFloat($('ftRateT').value) || 0;
    var base = Math.round(amt * rf * Math.pow(10, DEC)) / Math.pow(10, DEC), recv = rt ? base / rt : 0;
    var warn = f && base > f.bal + 0.005 ? ' <b style="color:#b45309">· more than the sending bank\'s balance</b>' : '';
    $('ftSum').innerHTML = (f && t && amt)
      ? '<b>' + NAMES[f.co] + '</b> sends ' + nf.format(amt) + ' ' + cur(f) + ' = <b>' + nf.format(base) + ' ' + BASE + '</b>; <b>' + NAMES[t.co] + '</b> receives ' + nf.format(recv) + ' ' + cur(t) + '.' + warn
        + '<div class="hint" style="margin-top:4px">Posts: ' + NAMES[f.co] + ' Dr inter-company ' + NAMES[t.co] + ' / Cr bank · ' + NAMES[t.co] + ' Dr bank / Cr inter-company ' + NAMES[f.co] + '</div>'
      : 'Choose both banks and the amount to see what each company books.';
  }
  ['ftType', 'ftFrom', 'ftTo', 'ftAmt', 'ftRateF', 'ftRateT'].forEach(function (id) { $(id).addEventListener('input', calc); $(id).addEventListener('change', calc); });
  calc();
})();
</script>
@endsection
