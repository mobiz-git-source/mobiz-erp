@php
  // ---- layout: font and column widths scale with the number of columns ----
  $dec   = $bs['decimals'];
  $ncols = count($cols);
  // % columns take about half the width of an amount column
  $weights = array_map(fn ($c) => !empty($c['pct']) ? 0.55 : 1.0, $cols);
  $units = array_sum($weights);                                        // "amount-column equivalents"
  $base  = $units > 16 ? 6.4 : ($units > 12 ? 6.8 : ($units > 8 ? 7.3 : 8.4));   // pt (A3 is used above 16 columns)
  $accW  = $units > 16 ? 13 : ($units > 12 ? 17 : ($units > 8 ? 22 : ($units > 5 ? 30 : 40))); // % for the account column
  $colW  = array_map(fn ($w) => $units ? round((100 - $accW) * $w / $units, 3) : 0, $weights);

  $fmt = function ($v, $c) use ($dec) {
      if ($v === null) return '<span class="muted">—</span>';
      if (!empty($c['pct'])) {
          $s = number_format(abs($v) * 100, 1) . '%';
          return ($v < 0 && $s !== '0.0%') ? '<span class="neg">-' . $s . '</span>' : $s;
      }
      if (abs($v) < pow(10, -$dec) / 2) return '<span class="muted">–</span>';
      $s = number_format(abs($v), $dec);
      return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s;
  };

  $rowsHtml = '';
  $renderNode = function ($node, $depth) use (&$renderNode, &$rowsHtml, $cols, $cell, $fmt, $options) {
      if (!$options['show_zero'] && $node['zero']) return;
      // "groups only": hide individual accounts, except an account that is
      // itself a top line of its section (an account with no group)
      if (!$options['ledgers'] && $node['kind'] === 'ledger' && $depth > 1) return;   // calc lines (retained earnings, current year profit) always show
      if ($options['depth'] > 0 && $depth > $options['depth']) return;
      $pad = 5 + ($depth - 1) * 9;
      $rowsHtml .= '<tr class="' . ($node['kind'] === 'group' ? 'grp' : ($node['kind'] === 'calc' ? 'led calc' : 'led')) . '"><td class="acc" style="padding-left:' . $pad . 'pt">'
          . e($node['name']) . ($node['code'] ? ' <span class="code">' . e($node['code']) . '</span>' : '') . '</td>';
      foreach ($cols as $c) {
          $rowsHtml .= '<td class="num' . (!empty($c['pct']) ? ' pc' : '') . '">' . $fmt($cell($c, $node['values']), $c) . '</td>';
      }
      $rowsHtml .= '</tr>';
      foreach ($node['children'] as $child) {
          $renderNode($child, $depth + 1);
      }
  };
  foreach ($bs['rows'] as $row) {
      if ($row['type'] === 'heading') {
          $rowsHtml .= '<tr class="heading"><td colspan="' . ($ncols + 1) . '">' . e(strtoupper($row['label'])) . '</td></tr>';
          continue;
      }
      if ($row['type'] === 'stage') {
          if (!$options['show_zero'] && $row['zero']) continue;
          $rowsHtml .= '<tr class="stage"><td colspan="' . ($ncols + 1) . '">' . e(strtoupper($row['label'])) . '</td></tr>';
          foreach ($row['nodes'] as $node) $renderNode($node, 1);
          $rowsHtml .= '<tr class="stotal"><td class="acc">Total ' . e($row['label']) . '</td>';
          foreach ($cols as $c) $rowsHtml .= '<td class="num' . (!empty($c['pct']) ? ' pc' : '') . '">' . $fmt($cell($c, $row['values']), $c) . '</td>';
          $rowsHtml .= '</tr>';
      } else {
          $rowsHtml .= '<tr class="' . ($row['type'] === 'check' ? 'check' : 'total' . (in_array($row['key'], ['total_assets', 'total_liabilities_equity']) ? ' net' : '')) . '"><td class="acc">' . e(strtoupper($row['label'])) . '</td>';
          foreach ($cols as $c) $rowsHtml .= '<td class="num' . (!empty($c['pct']) ? ' pc' : '') . '">' . $fmt($cell($c, $row['values']), $c) . '</td>';
          $rowsHtml .= '</tr><tr class="gap"><td colspan="' . ($ncols + 1) . '"></td></tr>';
      }
  }

  $k = $bs['kpis'];
  $kpiCell = function ($label, $item) use ($dec) {
      $parts = [];
      if (!empty($item['note'])) $parts[] = e($item['note']);
      if ($item['change_pct'] !== null) $parts[] = ($item['change_pct'] >= 0 ? '+' : '') . number_format($item['change_pct'] * 100, 1) . '% vs comparison';
      return '<td class="kpi"><div class="kl">' . $label . '</div><div class="kv' . ($item['value'] < 0 ? ' neg' : '') . '">' . number_format($item['value'], $dec) . '</div><div class="km">' . ($parts ? implode(' · ', $parts) : '&nbsp;') . '</div></td>';
  };
  $logo = $store['logo_file'] ?: $store['logo_url'];
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: dejavusans, sans-serif; font-size: {{ $base }}pt; color: #1b2430; }

  /* header: company left, logo right (same layout as the receipt prints) */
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

  table.kpis { width: 100%; border-collapse: separate; border-spacing: 5pt 0; margin: 0 -5pt 9pt; }
  td.kpi { border: 0.6pt solid #dfe4ec; border-top: 2pt solid #1f3a5f; padding: 5pt 7pt; width: 25%; vertical-align: top; background: #fafbfd; }
  .kl { font-size: 6.6pt; color: #6b7686; text-transform: uppercase; letter-spacing: .4pt; }
  .kv { font-size: 11.5pt; font-weight: bold; margin: 2pt 0 1pt; }
  .km { font-size: 6.6pt; color: #6b7686; }

  table.pl { width: 100%; border-collapse: collapse; }
  table.pl th { background: #1f3a5f; color: #fff; font-size: {{ $base - 0.6 }}pt; text-align: right; padding: 4pt 4pt; font-weight: bold; }
  table.pl th.first { text-align: left; padding-left: 5pt; }
  table.pl td { padding: 2.6pt 4pt; border-bottom: 0.4pt solid #e9ecf1; }
  td.num { text-align: right; white-space: nowrap; }
  td.pc { color: #7a8595; font-size: {{ $base - 1 }}pt; }
  tr.total td.pc { color: #c9d5e6; }
  td.acc { white-space: normal; }
  tr.stage td { background: #e8eef6; color: #1f4e8c; font-weight: bold; font-size: {{ $base - 0.4 }}pt; padding-top: 4pt; padding-bottom: 4pt; letter-spacing: .4pt; }
  tr.grp td { font-weight: bold; }
  tr.led td { color: #2d3644; }
  tr.stotal td { font-weight: bold; border-top: 0.7pt solid #b9c2d0; background: #f7f9fc; }
  tr.total td { background: #0f2a4d; color: #fff; font-weight: bold; padding-top: 4pt; padding-bottom: 4pt; }
  tr.total.net td { background: #0f2a4d; }
  tr.heading td { color: #0f2a4d; font-weight: bold; font-size: {{ $base + 0.6 }}pt; letter-spacing: .8pt; border-bottom: 1.2pt solid #0f2a4d; padding-top: 7pt; }
  tr.check td { background: #b42318; color: #fff; font-weight: bold; }
  tr.calc td.acc { font-style: italic; }
  tr.total td .neg { color: #ffc2b8; }
  tr.total td .muted { color: #9fb0c8; }
  tr.gap td { border: 0; height: 4pt; padding: 0; }
  .code { color: #9aa3b0; font-size: {{ $base - 1.4 }}pt; font-weight: normal; }
  .neg { color: #c0392b; }
  .muted { color: #b3bac5; }
  .notes { margin-top: 8pt; font-size: 7pt; color: #6b7686; }
  .warn { color: #8a5300; margin-top: 2pt; }
  .gen { margin-top: 10pt; text-align: center; font-size: 7pt; color: #999; font-style: italic; border-top: 0.5pt solid #ddd; padding-top: 4pt; }
</style>
</head>
<body>
  <table class="head"><tr>
    <td class="co">
      <div class="co-name">{{ $store['name'] ?: $bs['store_name'] }}</div>
      @if($store['address'])<div class="co-addr">{!! nl2br(e($store['address'])) !!}</div>@endif
    </td>
    @if($logo)
      {{-- mPDF ignores max-width/max-height: fix the height, width follows the image ratio --}}
      <td class="logo"><img src="{{ $logo }}" style="height:16mm; width:auto;" alt=""></td>
    @endif
  </tr></table>

  <table class="band"><tr>
    <td class="band-title">Balance Sheet</td>
    <td class="band-ref">
      <b>{{ $bs['as_at_label'] }}</b><br>
      {{ $bs['balanced'] ? 'Balanced' : 'Out of balance by ' . number_format($bs['difference'], $dec) }}
      @if($bs['compare']) · vs {{ $bs['compare']['label'] }} @endif
    </td>
  </tr></table>

  <table class="kpis"><tr>
    {!! $kpiCell('Total assets', $k['total_assets']) !!}
    {!! $kpiCell('Total liabilities', $k['total_liabilities']) !!}
    {!! $kpiCell('Equity', $k['total_equity']) !!}
    {!! $kpiCell('Working capital', $k['working_capital']) !!}
  </tr></table>

  <table class="pl">
    <thead>
      <tr>
        <th class="first" style="width:{{ $accW }}%">Account</th>
        @foreach($cols as $i => $c)<th style="width:{{ $colW[$i] }}%">{{ $c['label'] }}</th>@endforeach
      </tr>
    </thead>
    <tbody>{!! $rowsHtml !!}</tbody>
  </table>

  <div class="notes">
    Every Asset, Liability and Equity account in the chart of accounts is included through its group; retained earnings and current year profit come from the Revenue and Expense accounts. Figures in brackets are negative.
    @if(!$options['ledgers']) Shown at group level; export with “All accounts” for account-level detail. @endif
    @foreach($bs['warnings'] as $w)
      <div class="warn">• {{ $w['text'] }}</div>
    @endforeach
  </div>
  <div class="gen">Computer generated report · {{ $bs['generated_at'] }}</div>
</body>
</html>
