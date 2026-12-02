@extends('layouts.layout')
@section('content')
@include('vat-returns._style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $d = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : '';
    $draft = $r->status === 'Draft';
    $open = round((float) $r->tax_due - (float) $r->settled, $dec);
    $acc = fn ($id) => $id && isset($accounts[$id]) ? $accounts[$id]->name : '—';
    $sbr = (int) $r->sbr_elected === 1;
@endphp
<div class="main-panel vr-panel">
  <div class="content-wrapper">
    <div class="vr">
      <div class="vr-hero">
        <div class="row1">
          <div>
            <h1>Corporate tax {{ $r->return_no }} <span class="pill p-{{ \Illuminate\Support\Str::before($r->status, ' ') }}" style="vertical-align:middle;margin-left:6px">{{ $r->status }}</span></h1>
            <p>Tax period {{ $d($r->period_from) }} – {{ $d($r->period_to) }} &middot; return and payment due {{ $d($r->due_date) }}@if($r->fta_reference) &middot; ref {{ $r->fta_reference }}@endif</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="vr-hb" href="{{ route('ct-returns.index') }}">&larr; All returns</a></div>
        </div>
        <div class="chips">
          @if($sbr)<span class="chip">Small Business Relief applied</span>@elseif($r->sbr_eligible)<span class="chip">Eligible for Small Business Relief (not chosen)</span>@else<span class="chip">Small Business Relief not available</span>@endif
          <span class="chip">Rate {{ rtrim(rtrim(number_format((float) $r->tax_rate, 3), '0'), '.') }}% above {{ $m($r->threshold) }}</span>
        </div>
      </div>

      @if(session('error'))<div class="vr-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="vr-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="vr-alert err">{{ $errors->first() }}</div>@endif
      @if($drift)
        <div class="vr-alert warn"><b>The books for this period changed after the figures were saved.</b>
          @foreach($drift as $k => $x) {{ str_replace('_', ' ', $k) }}: saved {{ $m($x['saved']) }}, now {{ $m($x['now']) }}@if(!$loop->last);@endif @endforeach
          @if($draft) &mdash; press <b>Recalculate</b>.@endif</div>
      @endif

      <div class="vr-grid">
        <div class="vr-card c7">
          <h3><span>Tax computation</span><small>from the books + UAE rules</small></h3>
          <table class="vr-tbl">
            <tbody>
              <tr><td>Revenue</td><td class="n">{{ $m($r->revenue) }}</td></tr>
              <tr><td>Less expenses <span class="vr-muted">(corporate tax expense left out)</span></td><td class="n">{{ $m(-$r->expenses) }}</td></tr>
              <tr style="background:#f6f6ff"><td><b>Accounting profit</b></td><td class="n"><b>{{ $m($r->accounting_profit) }}</b></td></tr>
              <tr><td>Add 50% of client entertainment <span class="vr-muted">({{ $m($r->entertainment) }})</span></td><td class="n">{{ $m($r->entertainment / 2) }}</td></tr>
              <tr><td>Add fines &amp; penalties</td><td class="n">{{ $m($r->fines) }}</td></tr>
              <tr><td>Add donations to non-qualifying bodies</td><td class="n">{{ $m($r->donations) }}</td></tr>
              <tr><td>Add other non-deductible expenses</td><td class="n">{{ $m($r->other_nondeductible) }}</td></tr>
              <tr><td>Less exempt income</td><td class="n">{{ $m(-$r->exempt_income) }}</td></tr>
              <tr><td>Manual add-back / deduction @if($r->adjustment_note)<span class="vr-muted">· {{ $r->adjustment_note }}</span>@endif</td><td class="n">{{ $m($r->manual_addback - $r->manual_deduction) }}</td></tr>
              <tr style="background:#f6f6ff"><td><b>Adjusted income</b></td><td class="n"><b>{{ $m($r->adjusted_income) }}</b></td></tr>
              @if($sbr)
                <tr><td>Small Business Relief: revenue {{ $m($r->revenue) }} is within AED 3,000,000 &mdash; treated as no taxable income; no loss is used or carried forward</td><td class="n">{{ $m(-$r->adjusted_income) }}</td></tr>
              @else
                <tr><td>Less tax losses brought forward <span class="vr-muted">(available {{ $m($r->loss_available) }}; at most 75% of income)</span></td><td class="n">{{ $m(-$r->loss_used) }}</td></tr>
                @if((float) $r->loss_created > 0)<tr><td>Tax loss of this period, carried forward</td><td class="n">{{ $m($r->loss_created) }}</td></tr>@endif
              @endif
              <tr style="background:#f6f6ff"><td><b>Taxable income</b></td><td class="n"><b>{{ $m($r->taxable_income) }}</b></td></tr>
              <tr><td>0% on the first {{ $m($r->threshold) }}; {{ rtrim(rtrim(number_format((float) $r->tax_rate, 3), '0'), '.') }}% on {{ $m(max(0, $r->taxable_income - $r->threshold)) }}</td><td class="n">{{ $m($r->corporate_tax) }}</td></tr>
              <tr><td>Less tax credits <span class="vr-muted">(withholding / foreign tax)</span></td><td class="n">{{ $m(-$r->tax_credits) }}</td></tr>
            </tbody>
            <tfoot><tr><td>Corporate tax due</td><td class="n" style="font-size:1rem">{{ $m($r->tax_due) }}</td></tr></tfoot>
          </table>
          <p class="vr-muted" style="margin:10px 0 0">Not covered automatically: Qualifying Free Zone income, tax groups, transfer pricing, interest limitation (only above AED 12M net interest), participation exemption details. Enter those as manual adjustments with a reason, and have the return reviewed by your tax adviser before filing.</p>
        </div>

        <div class="c5" style="display:flex;flex-direction:column;gap:10px">
          <div class="vr-card">
            <h3><span>Status</span><small>{{ $r->filed_at ? 'filed ' . $d($r->filed_at) : 'not filed' }}</small></h3>
            <div class="vr-kv">
              <div><span>Tax due</span><b>{{ $m($r->tax_due) }}</b></div>
              <div><span>Paid</span><b>{{ $m($r->settled) }}</b></div>
              <div><span>Open</span><b style="{{ !$draft && $open > 0 ? 'color:var(--bad)' : '' }}">{{ $draft ? '–' : $m($open) }}</b></div>
              @if((float) $r->penalty > 0)<div><span>Penalties paid</span><b>{{ $m($r->penalty) }}</b></div>@endif
            </div>
          </div>

          @if($draft)
            <div class="vr-card">
              <h3><span>Adjust &amp; recalculate</span><small>draft only</small></h3>
              <form method="POST" action="{{ route('ct-returns.update', $r->id) }}" class="vr-once">
                @csrf
                @if($r->sbr_eligible)
                  <label style="display:flex;gap:8px;align-items:flex-start;font-size:.82rem;margin:0 0 10px"><input type="checkbox" name="sbr_elected" value="1" {{ $sbr ? 'checked' : '' }} style="margin-top:3px">
                    <span><b>Elect Small Business Relief</b><br><span class="vr-muted">Revenue is within AED 3,000,000. With relief there is no tax, but this period's loss cannot be carried forward and earlier losses are not used.</span></span></label>
                @endif
                <div class="vr-fg">
                  <div class="vr-f"><label>Manual add-back</label><input class="fc" type="number" step="any" min="0" name="manual_addback" value="{{ (float) $r->manual_addback }}"></div>
                  <div class="vr-f"><label>Manual deduction</label><input class="fc" type="number" step="any" min="0" name="manual_deduction" value="{{ (float) $r->manual_deduction }}"></div>
                  <div class="vr-f"><label>Tax credits</label><input class="fc" type="number" step="any" min="0" name="tax_credits" value="{{ (float) $r->tax_credits }}"></div>
                  <div class="vr-f"><label>0% band (AED)</label><input class="fc" type="number" step="any" min="0" name="threshold" value="{{ (float) $r->threshold }}"></div>
                </div>
                <div class="vr-f" style="margin-top:8px"><label>Reason for manual adjustment</label><input class="fc" name="adjustment_note" value="{{ $r->adjustment_note }}" placeholder="e.g. unrealised gain not taxable, related-party adjustment"></div>
                <div class="vr-f" style="margin-top:8px"><label>Notes</label><textarea class="fc" name="notes">{{ $r->notes }}</textarea></div>
                <div style="margin-top:10px"><button class="vr-btn" type="submit">Recalculate &amp; save</button></div>
              </form>
            </div>
            <div class="vr-card">
              <h3><span>File the return</span></h3>
              @if(!$settings->id)
                <div class="vr-alert warn" style="margin:0">Save the corporate tax settings first &mdash; <a href="{{ route('ct-returns.index') }}">open settings</a>.</div>
              @else
              <form method="POST" action="{{ route('ct-returns.file', $r->id) }}" class="vr-once" data-confirm="File {{ $r->return_no }}?">
                @csrf
                <div class="vr-fg">
                  <div class="vr-f"><label>Posting date</label><input type="date" class="fc" name="posting_date" value="{{ $r->posting_date ?: $r->period_to }}" required></div>
                  <div class="vr-f"><label>Return reference</label><input class="fc" name="fta_reference" value="{{ $r->fta_reference }}" placeholder="Acknowledgement no."></div>
                </div>
                @if($postsGl && (float) $r->tax_due > 0)
                  <p class="vr-muted" style="margin:8px 0">Entry: Dr {{ $acc($settings->expense_account_id) }} &middot; Cr {{ $acc($settings->payable_account_id) }} &middot; {{ $m($r->tax_due) }}</p>
                @elseif((float) $r->tax_due <= 0)
                  <p class="vr-muted" style="margin:8px 0">Nothing is due: filing records the return (and any loss carried forward) without an entry.</p>
                @endif
                <button class="vr-btn pri" type="submit">File return</button>
              </form>
              <form method="POST" action="{{ route('ct-returns.destroy', $r->id) }}" class="vr-once" data-confirm="Delete draft {{ $r->return_no }}?" style="margin-top:8px">@csrf<button class="vr-btn danger sm" type="submit">Delete draft</button></form>
              @endif
            </div>
          @else
            @if($open > 0)
            <div class="vr-card">
              <h3><span>Record payment</span><small>open {{ $m($open) }}</small></h3>
              <form method="POST" action="{{ route('ct-returns.pay', $r->id) }}" class="vr-once" id="payForm">
                @csrf
                <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:8px;font-size:.82rem">
                  <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="radio" name="mode" value="posted" checked> Pay from bank (post entry)</label>
                  <label style="display:flex;gap:6px;align-items:center;margin:0"><input type="radio" name="mode" value="linked"> Already booked by a JV (link only)</label>
                </div>
                <div class="vr-fg">
                  <div class="vr-f"><label>Date</label><input type="date" class="fc" name="pay_date" value="{{ date('Y-m-d') }}" required></div>
                  <div class="vr-f"><label>Tax amount</label><input type="number" step="any" class="fc" name="amount" value="{{ $open }}" required></div>
                  <div class="vr-f"><label>Penalty (if any)</label><input type="number" step="any" class="fc" name="penalty" value="0"></div>
                  <div class="vr-f m-posted"><label>Bank</label><select class="fc" name="bank_id"><option value="">Choose bank</option>@foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->bank_name }}</option>@endforeach</select></div>
                  <div class="vr-f m-linked"><label>Journal no.</label><input class="fc" name="linked_journal" placeholder="e.g. JV0300"></div>
                  <div class="vr-f"><label>Reference</label><input class="fc" name="reference" placeholder="Transfer no."></div>
                </div>
                <div style="margin-top:10px"><button class="vr-btn ok" type="submit">Save payment</button></div>
              </form>
            </div>
            @endif
            @if($payments->isEmpty())
            <div class="vr-card">
              <form method="POST" action="{{ route('ct-returns.unfile', $r->id) }}" class="vr-once" data-confirm="Cancel the filing of {{ $r->return_no }}?">
                @csrf<button class="vr-btn danger sm" type="submit">Cancel filing</button> <span class="vr-muted">reverses the entry; possible while no payment is recorded and no later return is filed</span>
              </form>
            </div>
            @endif
          @endif
        </div>

        <div class="vr-card c7">
          <h3><span>Profit &amp; loss accounts in this period</span><small>tagged accounts are adjusted</small></h3>
          <div style="overflow-x:auto;max-height:420px;overflow-y:auto">
          <table class="vr-tbl">
            <thead><tr><th>Account</th><th>Type</th><th>Treatment</th><th class="n">Amount</th></tr></thead>
            <tbody>
              @foreach($pl as $a)
                <tr><td>{{ $a->name }}</td><td class="vr-muted">{{ $a->type }}</td><td>@if(isset($tags[$a->id]))<span class="pill p-Part">{{ $tags[$a->id] }}</span>@endif</td><td class="n">{{ $m($a->v) }}</td></tr>
              @endforeach
            </tbody>
          </table>
          </div>
        </div>

        <div class="vr-card c5">
          <h3><span>Payments</span><small>{{ $payments->count() }}</small></h3>
          <table class="vr-tbl">
            <thead><tr><th>Voucher</th><th>Date</th><th>Bank / JV</th><th class="n">Amount</th><th></th></tr></thead>
            <tbody>
              @forelse($payments as $p)
                <tr><td><b>{{ $p->voucher_no }}</b>@if((float) $p->penalty)<div class="vr-muted">penalty {{ $m($p->penalty) }}</div>@endif</td><td>{{ $d($p->pay_date) }}</td><td>{{ $p->mode === 'linked' ? $p->linked_journal : $p->bank_name }}</td><td class="n">{{ $m($p->amount) }}</td>
                  <td class="n"><form method="POST" action="{{ route('ct-returns.payment.reverse', [$r->id, $p->id]) }}" class="vr-once" data-confirm="Reverse {{ $p->voucher_no }}?" style="margin:0">@csrf<button class="vr-btn danger sm" type="submit">Reverse</button></form></td></tr>
              @empty
                <tr><td colspan="5" class="vr-muted" style="text-align:center;padding:16px">Nothing recorded yet.</td></tr>
              @endforelse
            </tbody>
          </table>
          @if($glLines->isNotEmpty())
            <h3 style="margin-top:14px"><span>Accounting entries</span></h3>
            <table class="vr-tbl">
              <thead><tr><th>Date</th><th>Ref</th><th>Account</th><th class="n">Dr</th><th class="n">Cr</th></tr></thead>
              <tbody>@foreach($glLines as $g)<tr style="{{ $g->is_reversed ? 'opacity:.55' : '' }}"><td>{{ $d($g->date) }}</td><td>{{ $g->reference_no }}</td><td>{{ $g->name }}</td><td class="n">{{ (float) $g->dr ? $m($g->dr) : '' }}</td><td class="n">{{ (float) $g->cr ? $m($g->cr) : '' }}</td></tr>@endforeach</tbody>
            </table>
          @endif
        </div>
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
  })();
</script>
@endsection
