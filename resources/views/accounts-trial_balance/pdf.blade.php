@php
  $dec   = $tb['decimals'];
  $ncols = count($cols);
  $base  = $ncols > 4 ? 7.6 : 8.6;
  $accW  = $ncols > 4 ? 34 : 50;
  $colW  = round((100 - $accW - 7) / max(1, $ncols), 3);
  $half  = pow(10, -$dec) / 2;
  $fmt = fn ($v) => abs((float) $v) < $half ? '<span class="muted">–</span>' : number_format((float) $v, $dec);

  $rowsHtml = '';
  $renderNode = function ($node, $depth) use (&$renderNode, &$rowsHtml, $cols, $fmt, $options, $display) {
      if (!$options['show_zero'] && $node['zero']) return;
      if ($options['depth'] > 0 && $depth > $options['depth']) return;
      $pad = 5 + ($depth - 1) * 9;
      $v = $display($node);
      $cls = $node['kind'] === 'group' ? 'grp' : ($node['kind'] === 'calc' ? 'led calc' : 'led');
      $rowsHtml .= '<tr class="' . $cls . '"><td class="code">' . e($node['code']) . '</td><td class="acc" style="padding-left:' . $pad . 'pt">'
          . e($node['name']) . ($node['partial'] ? ' <span class="part">part</span>' : '') . '</td>';
      foreach ($cols as $c) $rowsHtml .= '<td class="num' . ($c['side'] === 'dr' ? ' dl' : '') . '">' . $fmt($v[$c['key']] ?? 0) . '</td>';
      $rowsHtml .= '</tr>';
      foreach ($node['children'] as $child) $renderNode($child, $depth + 1);
  };
  foreach ($tb['rows'] as $row) {
      if (!$options['show_zero'] && $row['zero']) continue;
      $rowsHtml .= '<tr class="stage"><td colspan="' . ($ncols + 2) . '">' . e(strtoupper($row['label'])) . '</td></tr>';
      foreach ($row['nodes'] as $node) $renderNode($node, 1);
      $rowsHtml .= '<tr class="stotal"><td></td><td class="acc">Total ' . e($row['label']) . '</td>';
      foreach ($cols as $c) $rowsHtml .= '<td class="num' . ($c['side'] === 'dr' ? ' dl' : '') . '">' . $fmt($row['values'][$c['key']] ?? 0) . '</td>';
      $rowsHtml .= '</tr>';
  }
  $logo = $store['logo_file'] ?: $store['logo_url'];
  $groups = [];
  foreach ($cols as $c) if ($c['side'] === 'dr') $groups[] = $c['group'];
  $issues = array_filter($tb['checks'], fn ($c) => $c['level'] !== 'ok');
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: dejavusans, sans-serif; font-size: {{ $base }}pt; color: #1b2430; }
  table.head { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
  table.head td { vertical-align: top; padding: 0; }
  .co-name { font-size: 14pt; font-weight: bold; color: #111; }
  .co-addr { font-size: 7.5pt; color: #666; line-height: 1.45; margin-top: 2pt; }
  td.co { width: 68%; }
  td.logo { width: 32%; text-align: right; }

  table.band { width: 100%; border-collapse: collapse; background: #1f3a5f; color: #fff; margin-bottom: 8pt; }
  table.band td { padding: 6pt 9pt; }
  .band-title { font-size: 11pt; font-weight: bold; letter-spacing: 1pt; text-transform: uppercase; }
  .band-ref { text-align: right; font-size: 8pt; }
  .band-ref b { font-size: 9pt; }
  .ok { color: #9be7c1; } .bad { color: #ffc2b8; }

  table.tb { width: 100%; border-collapse: collapse; }
  table.tb th { background: #1f3a5f; color: #fff; font-size: {{ $base - 0.6 }}pt; text-align: right; padding: 3.5pt 4pt; font-weight: bold; }
  table.tb th.grp { text-align: center; border-bottom: 0.5pt solid #5a7398; }
  table.tb th.first { text-align: left; padding-left: 5pt; }
  table.tb td { padding: 2.4pt 4pt; border-bottom: 0.4pt solid #e9ecf1; }
  td.num { text-align: right; white-space: nowrap; }
  td.dl, th.dl { border-left: 0.5pt solid #dfe4ec; }
  td.code { color: #9aa3b0; font-size: {{ $base - 1 }}pt; white-space: nowrap; }
  td.acc { white-space: normal; }
  tr.stage td { background: #e8eef6; color: #1f4e8c; font-weight: bold; font-size: {{ $base - 0.4 }}pt; padding-top: 4pt; padding-bottom: 4pt; letter-spacing: .4pt; }
  tr.grp td { font-weight: bold; }
  tr.led td { color: #2d3644; }
  tr.calc td.acc { font-style: italic; }
  tr.stotal td { font-weight: bold; border-top: 0.7pt solid #b9c2d0; background: #f7f9fc; }
  tr.grand td { background: #0f5132; color: #fff; font-weight: bold; padding-top: 4.5pt; padding-bottom: 4.5pt; }
  tr.grand.bad td { background: #b42318; }
  tr.diff td { color: #b42318; font-weight: bold; }
  .part { font-size: {{ $base - 2 }}pt; color: #8a94a3; border: 0.4pt solid #ccd3dd; padding: 0 2pt; font-weight: normal; }
  .muted { color: #b3bac5; }
  tr.grand td .muted { color: #a8d5bd; }
  .notes { margin-top: 8pt; font-size: 7pt; color: #6b7686; }
  .warn { color: #8a5300; margin-top: 2pt; }
  .danger { color: #b42318; margin-top: 2pt; }
  .gen { margin-top: 10pt; text-align: center; font-size: 7pt; color: #999; font-style: italic; border-top: 0.5pt solid #ddd; padding-top: 4pt; }
</style>
</head>
<body>
  <table class="head"><tr>
    <td class="co">
      <div class="co-name">{{ $store['name'] ?: $tb['store_name'] }}</div>
      @if($store['address'])<div class="co-addr">{!! nl2br(e($store['address'])) !!}</div>@endif
    </td>
    @if($logo)
      <td class="logo"><img src="{{ $logo }}" style="height:16mm; width:auto;" alt=""></td>
    @endif
  </tr></table>

  <table class="band"><tr>
    <td class="band-title">Trial Balance</td>
    <td class="band-ref">
      <b>{{ $tb['period_label'] }}</b><br>
      @if($tb['balanced'])<span class="ok">&#10003; Debits equal credits</span>@else<span class="bad">&#9888; Out by {{ number_format($tb['difference']['c'], $dec) }}</span>@endif
    </td>
  </tr></table>

  <table class="tb">
    <thead>
      <tr>
        <th class="first" rowspan="2" style="width:7%">Code</th>
        <th class="first" rowspan="2" style="width:{{ $accW }}%">Account</th>
        @foreach($groups as $g)<th class="grp dl" colspan="2">{{ $g }}</th>@endforeach
      </tr>
      <tr>
        @foreach($cols as $c)<th class="{{ $c['side'] === 'dr' ? 'dl' : '' }}" style="width:{{ $colW }}%">{{ $c['label'] }}</th>@endforeach
      </tr>
    </thead>
    <tbody>
      {!! $rowsHtml !!}
      <tr class="grand {{ $tb['balanced'] ? '' : 'bad' }}"><td></td><td class="acc">GRAND TOTAL</td>
        @foreach($cols as $c)<td class="num">{!! $fmt($tb['totals'][$c['key']]) !!}</td>@endforeach
      </tr>
      @unless($tb['balanced'])
        <tr class="diff"><td></td><td class="acc">Difference (debit − credit)</td>
          @foreach($cols as $c)<td class="num">{!! $c['side'] === 'dr' ? $fmt($tb['difference'][$c['pair']]) : '' !!}</td>@endforeach
        </tr>
      @endunless
    </tbody>
  </table>

  <div class="notes">
    From the general ledger by document date.
    @if($tb['pl_reset']) Income and expense accounts start from {{ \Carbon\Carbon::parse($tb['fy_start'])->format('d-m-Y') }}; earlier years are in "Retained earnings". @endif
    @if($options['net_groups']) Group rows show the group's net balance. @endif
    @foreach($issues as $c)
      <div class="{{ $c['level'] === 'danger' ? 'danger' : 'warn' }}">• {{ $c['title'] }}: {{ $c['text'] }}
        @if(!empty($c['vouchers'])) — {{ collect($c['vouchers'])->take(10)->map(fn ($v) => $v['reference_no'] . ' (' . number_format($v['diff'], $dec) . ')')->implode(', ') }}@endif
        @if(!empty($c['items'])) — {{ implode(', ', array_slice($c['items'], 0, 10)) }}@endif
      </div>
    @endforeach
  </div>
  <div class="gen">Computer generated report · {{ $tb['generated_at'] }}</div>
</body>
</html>
