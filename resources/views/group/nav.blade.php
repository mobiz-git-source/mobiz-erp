{{-- (2026-11-25) Group company tabs; styles and list kit from wms.partials-nav. Report pages add a second row. --}}
@include('wms.partials-nav', [
  'tabs' => [
    ['Dashboard', 'group.dashboard', 'mdi-view-dashboard', 'group'],
    ['Fund transfers', 'group.transfers', 'mdi-bank-transfer', 'group/transfers'],
    ['New transfer', 'group.transfer.create', 'mdi-plus', 'group/transfers/new'],
    ['Inter-company balances', 'group.balances', 'mdi-scale-balance', 'group/balances'],
    ['Consolidated reports', 'group.reports.pl', 'mdi-chart-box', 'group/reports*'],
    ['Group setup', 'group.setup', 'mdi-cog', 'group/setup'],
  ],
  'flash' => ['success', 'info', 'error'], 'flashErrors' => true,
])
@if(request()->is('group/reports*'))
<nav class="wms-nav" style="margin-top:-8px">
  @foreach([['Profit & loss', 'group.reports.pl', 'group/reports/pl'], ['Balance sheet', 'group.reports.bs', 'group/reports/bs'], ['Trial balance', 'group.reports.tb', 'group/reports/tb'],
            ['Cash flow', 'group.reports.cf', 'group/reports/cf'], ['Fund flow', 'group.reports.ff', 'group/reports/fund-flow'], ['Inter-company trade', 'group.reports.ic-trade', 'group/reports/ic-trade'], ['Chart mapping', 'group.reports.mapping', 'group/reports/mapping']] as [$l, $r, $p])
    <a href="{{ route($r, request()->only('from', 'to', 'date')) }}" class="{{ request()->is($p) ? 'on' : '' }}">{{ $l }}</a>
  @endforeach
</nav>
@endif
