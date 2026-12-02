{{--
    Books vs commission (2026-10-29): trial balance revenue for the commission
    period, line by line, down to the net sales the commission is worked on.
    Collapsed by default ("Compare with trial balance"). Data: MobizErpController::salesCommission_tbReconciliation().
    Used on sales-commission/detail for Sales / Total Net Sales types.
--}}
@if(!empty($tbReconciliation))
@php
    $r   = $tbReconciliation;
    $dec = $currencyDecimals ?? 2;
    $fmt = fn ($v) => number_format((float) $v, $dec);
    $neg = fn ($v) => (float) $v < 0 ? '(' . number_format(abs((float) $v), $dec) . ')' : number_format((float) $v, $dec);
    $tbUrl = \Illuminate\Support\Facades\Route::has('trial_balance.index')
        ? route('trial_balance.index') . '?from=' . ($r['from'] ?? '') . '&to=' . ($r['to'] ?? '')
        : null;
@endphp
<style>
  .tbr { border: 1px solid #e6e8f0; border-radius: 10px; background: #fff; margin: 12px 0; overflow: hidden; }
  .tbr > summary.tbr-toggle { list-style: none; cursor: pointer; padding: 8px 14px; font-size: .8rem; font-weight: 600; color: #4B49AC; background: #fafbff; outline: none; user-select: none; }
  .tbr > summary.tbr-toggle::-webkit-details-marker { display: none; }
  .tbr > summary.tbr-toggle::before { content: "\25B8"; display: inline-block; margin-right: 6px; transition: transform .15s; }
  .tbr[open] > summary.tbr-toggle::before { transform: rotate(90deg); }
  .tbr[open] > summary.tbr-toggle { border-bottom: 1px solid #eef0f5; }
  .tbr-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; padding: 14px 18px; border-bottom: 1px solid #eef0f5; background: #fafbff; }
  .tbr-head h5 { margin: 0; font-size: 1rem; font-weight: 700; color: #1f2937 !important; }
  .tbr-head .tbr-sub { font-size: .78rem; color: #6b7280; margin-top: 2px; }
  .tbr-head a { font-size: .78rem; font-weight: 600; color: #4B49AC; }
  .tbr-body { padding: 6px 18px 14px; }
  .tbr-line { display: grid; grid-template-columns: 26px minmax(0, 1fr) auto; gap: 10px; align-items: baseline; padding: 9px 0; border-bottom: 1px dashed #edf0f5; }
  .tbr-line:last-child { border-bottom: 0; }
  .tbr-op { font-weight: 700; color: #6b7280; text-align: center; }
  .tbr-label { font-size: .86rem; color: #1f2937; }
  .tbr-label small { display: block; color: #6b7280; font-size: .74rem; margin-top: 2px; line-height: 1.35; }
  .tbr-amt { font-variant-numeric: tabular-nums; font-size: .9rem; text-align: right; white-space: nowrap; }
  .tbr-total .tbr-label, .tbr-total .tbr-amt { font-weight: 700; }
  .tbr-total { border-bottom: 1px solid #dfe3ec; background: #fcfcfe; }
  .tbr-final { background: #f1f0ff; border-radius: 8px; padding: 11px 8px; margin-top: 6px; border: 0; }
  .tbr-final .tbr-label, .tbr-final .tbr-amt { font-weight: 800; color: #3c3489; }
  .tbr details { margin-top: 5px; }
  .tbr summary { cursor: pointer; color: #4B49AC; font-size: .74rem; font-weight: 600; outline: none; }
  .tbr table { width: 100%; margin-top: 6px; font-size: .78rem; border-collapse: collapse; }
  .tbr table td, .tbr table th { padding: 4px 6px; border-bottom: 1px solid #f1f2f6; }
  .tbr table th { color: #6b7280; font-weight: 600; text-align: left; font-size:var(--mz-th-size); text-transform: uppercase; letter-spacing: .03em; }
  .tbr .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .tbr-ok { display: inline-block; font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 99px; background: #e6f6ef; color: #12805c; margin-left: 6px; vertical-align: middle; }
  .tbr-err { padding: 14px 18px; color: #a32d2d; font-size: .85rem; }
</style>

<details class="tbr">
  <summary class="tbr-toggle">Compare with trial balance</summary>
  <div class="tbr-head">
    <div>
      <h5>Trial balance to commission net sales</h5>
      <div class="tbr-sub">
        @if(!empty($r['from']))
          {{ sys_date($r['from']) }} to {{ sys_date($r['to']) }} &middot; trial balance revenue down to the net sales this commission is worked on
        @endif
      </div>
    </div>
    @if($tbUrl && empty($r['error']))
      <a href="{{ $tbUrl }}" target="_blank">Open the trial balance for this period &rarr;</a>
    @endif
  </div>

  @if(!empty($r['error']))
    <div class="tbr-err">{{ $r['error'] }}</div>
  @else
  <div class="tbr-body">

    {{-- TB revenue --}}
    <div class="tbr-line">
      <span class="tbr-op"></span>
      <div class="tbr-label">Revenue in the trial balance
        <small>Every revenue account, by document date — the "Total Revenue" of the trial balance.</small>
        @if(count($r['revenue_accounts']))
        <details><summary>{{ count($r['revenue_accounts']) }} {{ count($r['revenue_accounts']) === 1 ? 'account' : 'accounts' }}</summary>
          <table>@foreach($r['revenue_accounts'] as $a)<tr><td>{{ $a['account'] }}</td><td class="num">{{ $neg($a['amount']) }}</td></tr>@endforeach</table>
        </details>
        @endif
      </div>
      <span class="tbr-amt">{{ $neg($r['tb_revenue']) }}</span>
    </div>

    {{-- discounts --}}
    <div class="tbr-line">
      <span class="tbr-op">&minus;</span>
      <div class="tbr-label">Discounts given on sales
        <small>Invoice discounts are booked to separate discount accounts, so the trial balance keeps revenue before discount. Commission is worked on sales after discount.</small>
        @if(count($r['discount_accounts']))
        <details><summary>{{ count($r['discount_accounts']) }} {{ count($r['discount_accounts']) === 1 ? 'account' : 'accounts' }}</summary>
          <table>@foreach($r['discount_accounts'] as $a)<tr><td>{{ $a['account'] }}</td><td class="num">{{ $neg($a['amount']) }}</td></tr>@endforeach</table>
        </details>
        @endif
      </div>
      <span class="tbr-amt">{{ $neg($r['discounts']) }}</span>
    </div>

    {{-- other income --}}
    <div class="tbr-line">
      <span class="tbr-op">&minus;</span>
      <div class="tbr-label">Income that is not from sales
        <small>Postings to revenue accounts that do not come from an invoice or a return — journals, purchase discount, interest, revenue recognition and similar.</small>
        @if(count($r['other_income_rows']))
        <details><summary>{{ count($r['other_income_rows']) }} {{ count($r['other_income_rows']) === 1 ? 'posting' : 'postings' }}</summary>
          <table>
            <tr><th>Reference</th><th>Type</th><th>Account</th><th class="num">Amount</th></tr>
            @foreach(array_slice($r['other_income_rows'], 0, 200) as $o)
              <tr><td>{{ $o['reference'] }}</td><td>{{ $o['type'] }}</td><td>{{ $o['account'] }}</td><td class="num">{{ $neg($o['amount']) }}</td></tr>
            @endforeach
          </table>
        </details>
        @endif
      </div>
      <span class="tbr-amt">{{ $neg($r['other_income']) }}</span>
    </div>

    <div class="tbr-line tbr-total">
      <span class="tbr-op">=</span>
      <div class="tbr-label">Net sales in the books</div>
      <span class="tbr-amt">{{ $neg($r['books_net']) }}</span>
    </div>

    {{-- document differences --}}
    <div class="tbr-line">
      <span class="tbr-op">&plusmn;</span>
      <div class="tbr-label">Documents the books and the commission place differently
        @if(abs($r['difference_total']) < 0.005 && !count($r['differences']))
          <small>None — every invoice and return is in the same period at the same amount in both.</small>
        @else
          <small>Same documents, counted in a different period or at a different amount:</small>
          <table>
            @foreach($r['differences'] as $g)
              <tr><td>{{ $g['label'] }} <span style="color:#6b7280">({{ $g['count'] }})</span></td><td class="num">{{ $neg($g['amount']) }}</td></tr>
            @endforeach
          </table>
          @if($r['difference_doc_count'])
          <details><summary>{{ $r['difference_doc_count'] }} documents{{ $r['difference_doc_count'] > 200 ? ' (largest 200 shown)' : '' }}</summary>
            <table>
              <tr><th>Document</th><th class="num">Books</th><th class="num">Commission</th><th class="num">Difference</th><th>Why</th></tr>
              @foreach($r['difference_docs'] as $d)
                <tr><td>{{ $d['document'] }}</td><td class="num">{{ $neg($d['books']) }}</td><td class="num">{{ $neg($d['commission']) }}</td><td class="num">{{ $neg($d['difference']) }}</td><td>{{ $d['why'] }}</td></tr>
              @endforeach
            </table>
          </details>
          @endif
        @endif
      </div>
      <span class="tbr-amt">{{ $neg($r['difference_total']) }}</span>
    </div>

    <div class="tbr-line tbr-total">
      <span class="tbr-op">=</span>
      <div class="tbr-label">Net sales counted by the commission, all customers</div>
      <span class="tbr-amt">{{ $neg($r['commission_all']) }}</span>
    </div>

    @if(!empty($r['scope_line']))
    <div class="tbr-line">
      <span class="tbr-op">&minus;</span>
      <div class="tbr-label">{{ $r['scope_line']['label'] }}
        <small>{{ $r['commission_type'] === 'Sales'
            ? 'This salesman is paid on his route customers only.'
            : 'Total Net Sales leaves out customers marked as group customers.' }}</small>
      </div>
      <span class="tbr-amt">{{ $neg(-$r['scope_line']['amount']) }}</span>
    </div>
    @endif

    <div class="tbr-line tbr-final">
      <span class="tbr-op">=</span>
      <div class="tbr-label">Net sales for this commission <span class="tbr-ok">matches the calculation</span></div>
      <span class="tbr-amt">{{ $neg($r['net_sales']) }}</span>
    </div>
  </div>
  @endif
</details>
@endif
