@php
  $dec  = $gl['decimals'];
  $half = pow(10, -$dec) / 2;
  $a    = $gl['account'];
  $multi = $a['is_group'];
  $fmt  = fn ($v) => abs((float) $v) < $half ? '' : number_format((float) $v, $dec);
  $bal  = fn ($v) => abs((float) $v) < $half ? '0' : number_format(abs((float) $v), $dec) . ((float) $v > 0 ? ' Dr' : ' Cr');
  $logo = $store['logo_file'] ?: $store['logo_url'];
  $ncol = $multi ? 8 : 7;
  $tot  = $gl['filtered']['active'] ? $gl['filtered'] : $gl['period'];
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: dejavusans, sans-serif; font-size: 7.6pt; color: #1b2430; }
  table.head { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
  table.head td { vertical-align: top; padding: 0; }
  .co-name { font-size: 14pt; font-weight: bold; color: #111; }
  .co-addr { font-size: 7.5pt; color: #666; line-height: 1.45; margin-top: 2pt; }
  td.co { width: 68%; }
  td.logo { width: 32%; text-align: right; }
  table.band { width: 100%; border-collapse: collapse; background: #1f3a5f; color: #fff; margin-bottom: 8pt; }
  table.band td { padding: 6pt 9pt; vertical-align: top; }
  .band-title { font-size: 11pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; }
  .band-acc { font-size: 9.5pt; margin-top: 2pt; }
  .band-path { font-size: 7pt; color: #c9d5e6; }
  .band-ref { text-align: right; font-size: 8pt; }
  table.sum { width: 100%; border-collapse: separate; border-spacing: 5pt 0; margin: 0 -5pt 9pt; }
  table.sum td { border: 0.6pt solid #dfe4ec; border-top: 2pt solid #1f3a5f; padding: 5pt 7pt; width: 25%; background: #fafbfd; }
  .kl { font-size: 6.6pt; color: #6b7686; text-transform: uppercase; letter-spacing: .4pt; }
  .kv { font-size: 11pt; font-weight: bold; margin-top: 2pt; }
  table.gl { width: 100%; border-collapse: collapse; }
  table.gl th { background: #1f3a5f; color: #fff; font-size: 7pt; text-align: left; padding: 4pt; }
  table.gl th.num { text-align: right; }
  table.gl td { padding: 2.4pt 4pt; border-bottom: 0.4pt solid #e9ecf1; vertical-align: top; }
  td.num { text-align: right; white-space: nowrap; }
  td.nw { white-space: nowrap; }
  tr.ob td, tr.cb td { background: #f1f4f9; font-weight: bold; }
  tr.tot td { font-weight: bold; border-top: 0.7pt solid #b9c2d0; }
  .rev { font-size: 6pt; color: #8a5300; border: 0.4pt solid #e2c58f; padding: 0 2pt; }
  .muted { color: #8a94a3; }
  .warn { margin-top: 6pt; color: #b42318; font-weight: bold; }
  .gen { margin-top: 10pt; text-align: center; font-size: 7pt; color: #999; font-style: italic; border-top: 0.5pt solid #ddd; padding-top: 4pt; }
</style>
</head>
<body>
  <table class="head"><tr>
    <td class="co">
      <div class="co-name">{{ $store['name'] ?: $gl['store_name'] }}</div>
      @if($store['address'])<div class="co-addr">{!! nl2br(e($store['address'])) !!}</div>@endif
    </td>
    @if($logo)<td class="logo"><img src="{{ $logo }}" style="height:16mm; width:auto;" alt=""></td>@endif
  </tr></table>

  <table class="band"><tr>
    <td>
      <div class="band-title">General Ledger</div>
      <div class="band-acc">{{ trim($a['code'] . ' ' . $a['name']) }}{{ $multi ? ' (group, ' . $a['accounts'] . ' heads)' : '' }}</div>
      @if($a['path'])<div class="band-path">{{ $a['path'] }}</div>@endif
    </td>
    <td class="band-ref">
      <b>{{ $gl['period_label'] }}</b><br>
      by {{ $gl['basis'] === 'created' ? 'created date' : 'document date' }}
      @if($gl['filtered']['active'])<br>filtered: {{ $gl['filtered']['label'] }}@endif
    </td>
  </tr></table>

  <table class="sum"><tr>
    <td><div class="kl">Opening balance</div><div class="kv">{{ $bal($gl['opening']) }}</div></td>
    <td><div class="kl">Debits</div><div class="kv">{{ number_format($gl['period']['dr'], $dec) }}</div></td>
    <td><div class="kl">Credits</div><div class="kv">{{ number_format($gl['period']['cr'], $dec) }}</div></td>
    <td><div class="kl">Closing balance</div><div class="kv">{{ $bal($gl['closing']) }}</div></td>
  </tr></table>

  <table class="gl">
    <thead><tr>
      <th style="width:7%">Date</th>
      @if($multi)<th style="width:16%">Account</th>@endif
      <th style="width:10%">Reference</th>
      <th style="width:9%">Type</th>
      <th>Description</th>
      <th class="num" style="width:10%">Debit</th>
      <th class="num" style="width:10%">Credit</th>
      <th class="num" style="width:12%">Balance</th>
    </tr></thead>
    <tbody>
      <tr class="ob"><td colspan="{{ $ncol - 1 }}">Opening balance{{ $gl['opening_from'] && $gl['opening_from'] !== $gl['from'] ? ' (income &amp; expense from ' . \Carbon\Carbon::parse($gl['opening_from'])->format('d-m-Y') . ')' : '' }}</td><td class="num">{{ $bal($gl['opening']) }}</td></tr>
      @foreach($gl['rows'] as $r)
        <tr>
          <td class="nw">{{ $r['date'] }}</td>
          @if($multi)<td>{{ $r['account'] }}</td>@endif
          <td class="nw">{{ $r['reference'] }}</td>
          <td>{{ $r['type'] }}</td>
          <td>{{ $r['description'] }} @if($r['reversed'])<span class="rev">reversed</span>@endif @if($r['reversal'])<span class="rev">reversal</span>@endif</td>
          <td class="num">{{ $fmt($r['dr']) }}</td>
          <td class="num">{{ $fmt($r['cr']) }}</td>
          <td class="num">{{ $bal($r['balance']) }}</td>
        </tr>
      @endforeach
      <tr class="tot"><td colspan="{{ $ncol - 3 }}">{{ $gl['filtered']['active'] ? 'Total of the lines shown (' . $tot['count'] . ')' : 'Period total (' . $tot['count'] . ' lines)' }}</td>
        <td class="num">{{ number_format($tot['dr'], $dec) }}</td><td class="num">{{ number_format($tot['cr'], $dec) }}</td><td></td></tr>
      <tr class="cb"><td colspan="{{ $ncol - 1 }}">Closing balance</td><td class="num">{{ $bal($gl['closing']) }}</td></tr>
    </tbody>
  </table>
  @if($gl['truncated'])
    <div class="warn">Only the first {{ count($gl['rows']) }} of {{ $gl['filtered']['count'] }} lines are printed — use Excel or a shorter period for the rest.</div>
  @endif
  <div class="gen">Computer generated report · {{ $gl['generated_at'] }}</div>
</body>
</html>
