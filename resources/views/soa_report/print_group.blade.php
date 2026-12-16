@extends('soa_report.partials.doc')
@section('title', 'Statements of account - group')
@section('excel')
  @if(!empty($soaMeta['routes']['export_group']))<a class="light" href="{{ route($soaMeta['routes']['export_group'], request()->except('_token')) }}">Excel</a>@endif
@endsection
@section('body')
  @php
    $dec = (int) ($currencyDecimals ?? 2);
    $out = $reportType === 'outstanding';
    $summary = [];
  @endphp
  @foreach($groupReportData as $rep)
    @php
      $rows = collect($rep['report_data']);
      $open = (float) $rep['opening'];
      if ($rows->isEmpty() && abs($open) < 0.0000001) continue;   // no activity, no balance
      $close = $open + $rows->sum(fn ($r) => $out ? (float) ($r[4] ?? 0) : (float) ($r[2] ?? 0) + (float) ($r[3] ?? 0));
      $summary[] = ['name' => $rep['customer']->name, 'opening' => $open, 'closing' => $close, 'lines' => $rows->count()];
    @endphp
    @include('soa_report.partials.statement', ['party' => $rep['customer'], 'rows' => $rows, 'opening' => $open,
        'fromDate' => $fromDate, 'toDate' => $toDate, 'reportType' => $reportType, 'extras' => $rep['extras'] ?? null])
  @endforeach

  <div class="paper sum">
    <div class="strip"><h1>Group summary</h1><span class="pill">{{ $out ? 'Outstanding items' : 'All transactions' }} · {{ sys_date($fromDate) }} – {{ sys_date($toDate) }}</span></div>
    <table class="st" style="margin-top:12px">
      <thead><tr><th>{{ $soaMeta['label'] }}</th><th class="n">Lines</th><th class="n">Opening</th><th class="n">Closing</th></tr></thead>
      <tbody>
        @forelse($summary as $s)
          <tr><td>{{ $s['name'] }}</td><td class="n">{{ $s['lines'] }}</td><td class="n">{{ number_format($s['opening'], $dec) }}</td><td class="n">{{ number_format($s['closing'], $dec) }}</td></tr>
        @empty
          <tr><td colspan="4" class="empty">No member of this group has a balance or activity in the period.</td></tr>
        @endforelse
        <tr class="cb"><td>Total ({{ count($summary) }})</td><td></td><td class="n">{{ number_format(array_sum(array_column($summary, 'opening')), $dec) }}</td><td class="n">{{ number_format(array_sum(array_column($summary, 'closing')), $dec) }}</td></tr>
      </tbody>
    </table>
  </div>
@endsection
