@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Inter-company trade: which customer / supplier stands for each other company, and the trade between them --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; $s = number_format(abs($v), $dec); return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s; };
  $tt = ['sales' => 0, 'purch' => 0, 'recv' => 0, 'pay' => 0];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Inter-company trade</h1><p>{{ $g->name }} · sales and purchases between the group's companies, taken out of the consolidated P&amp;L and balance sheet</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      @if(!$ready)<div class="mz-alert warn">Run <b>group_company_v5.sql</b> first: the table for this page is not there yet.</div>@endif

      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">From</label><input type="date" name="from" class="fc" value="{{ $from }}">
          <label class="wl-sub" style="margin:0">To</label><input type="date" name="to" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grExport('grT', 'Inter-company trade {{ $from }} to {{ $to }}')"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-scroll"><table class="gr-t" id="grT">
          <thead><tr><th>Seller → buyer</th><th>Sold (seller's books)</th><th>Bought (buyer's books)</th><th>Difference</th><th>Owed at {{ sys_date($to) }} (seller's books)</th><th>Owing (buyer's books)</th><th>Difference</th></tr></thead>
          <tbody>
          @forelse($trade as $k => $t)
            @php [$a, $b] = array_map('intval', explode('_', $k)); foreach ($tt as $x => $_) $tt[$x] += $t[$x]; $d1 = $t['sales'] - $t['purch']; $d2 = $t['recv'] - $t['pay']; @endphp
            <tr class="ln"><td><b>{{ $cos[$a]->name ?? $a }}</b> → <b>{{ $cos[$b]->name ?? $b }}</b></td>
              <td>{!! $m($t['sales']) !!}</td><td>{!! $m($t['purch']) !!}</td><td class="{{ abs($d1) >= 0.005 ? 'elim' : '' }}">{!! $m($d1) !!}</td>
              <td>{!! $m($t['recv']) !!}</td><td>{!! $m($t['pay']) !!}</td><td class="{{ abs($d2) >= 0.005 ? 'elim' : '' }}">{!! $m($d2) !!}</td></tr>
          @empty
            <tr><td colspan="7" class="mz-empty">Name the customers and suppliers below to see the trade between the companies.</td></tr>
          @endforelse
          @if($trade)
            <tr class="tot big"><td>Group</td><td>{!! $m($tt['sales']) !!}</td><td>{!! $m($tt['purch']) !!}</td><td>{!! $m($tt['sales'] - $tt['purch']) !!}</td><td>{!! $m($tt['recv']) !!}</td><td>{!! $m($tt['pay']) !!}</td><td>{!! $m($tt['recv'] - $tt['pay']) !!}</td></tr>
          @endif
          </tbody>
        </table></div>
        <div class="gr-note">Amounts before VAT, confirmed documents, less returns. A difference usually means a document is in one company and not yet in the other (or dated differently). The consolidated P&amp;L takes out the seller's sales from revenue and the same amount from cost of sales; the balance sheet takes out both balances, any difference showing in equity as "to check".</div>
      </div>

      <form method="POST" action="{{ route('group.reports.ic-trade.save') }}" class="mz-card" style="overflow:hidden">
        @csrf
        <div class="gr-bar"><b>Who is who</b><span class="wl-sub">In each company's books, the customer and the supplier that are the other company. Suggested by name where not saved yet (<span style="color:#b45309">orange</span>) — check and save.</span>
          <button type="submit" class="mz-btn primary" style="margin-left:auto;height:34px" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> Save</button></div>
        <div class="mz-scroll"><table class="gr-t">
          <thead><tr><th>In the books of</th><th style="text-align:left">the other company</th><th style="text-align:left">is the customer</th><th style="text-align:left">and the supplier</th>@if($hasFrom)<th style="text-align:left" title="From this date, this company's invoices to that customer go to the other company to approve as purchases">Invoices become their purchases from</th>@endif</tr></thead>
          <tbody>
          @foreach($pairs as $p)
            @php
              $cv = old('party.' . $p['a'] . '.' . $p['b'] . '.customer_id', $p['cust'] ?? $p['custGuess']);
              $sv = old('party.' . $p['a'] . '.' . $p['b'] . '.supplier_id', $p['supp'] ?? $p['suppGuess']);
            @endphp
            <tr class="ln">
              <td><b>{{ $cos[$p['a']]->name }}</b></td>
              <td style="text-align:left">{{ $cos[$p['b']]->name }}</td>
              <td style="text-align:left">
                <select name="party[{{ $p['a'] }}][{{ $p['b'] }}][customer_id]" class="fc" style="min-width:240px;{{ !$p['cust'] && $p['custGuess'] ? 'border-color:#f59e0b' : '' }}">
                  <option value="">— none —</option>
                  @foreach($list[$p['a']]['cust'] as $o)<option value="{{ $o->id }}" {{ (int) $cv === (int) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>@endforeach
                </select>
              </td>
              <td style="text-align:left">
                <select name="party[{{ $p['a'] }}][{{ $p['b'] }}][supplier_id]" class="fc" style="min-width:240px;{{ !$p['supp'] && $p['suppGuess'] ? 'border-color:#f59e0b' : '' }}">
                  <option value="">— none —</option>
                  @foreach($list[$p['a']]['supp'] as $o)<option value="{{ $o->id }}" {{ (int) $sv === (int) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>@endforeach
                </select>
              </td>
              @if($hasFrom)
              <td style="text-align:left"><input type="date" class="fc" name="party[{{ $p['a'] }}][{{ $p['b'] }}][invoices_from]" value="{{ old('party.' . $p['a'] . '.' . $p['b'] . '.invoices_from', $p['from']) }}" title="Empty: not sent"></td>
              @endif
            </tr>
          @endforeach
          </tbody>
        </table></div>
        <div class="gr-note">If a company does not have the other company as a customer or supplier yet, create it in that company's login (Customers / Suppliers), then choose it here. Leave "none" where they do not trade.@if($hasFrom) With a date in the last column, every confirmed invoice of that company to that customer, from the date, waits in the other company's <b>Inter-company invoices</b> to be approved; approving creates the purchase there (pending, for the usual confirmation). Leave the date empty to keep entering their purchases by hand.@endif</div>
      </form>
    </div>
  </div>
</div>
@endsection
