{{-- Body rows for one list of parties (2026-11-11). Params: $rows, $cols (bucket key => label),
     $detail (bool), $dec, $sub (row key shown under the name, or null), $pfx (unique prefix),
     $credit (bool, optional): show credit limit / credit days (summary: two columns; invoices: in the group row).
     $subCol (bool, optional): summary view shows $sub (salesman) as its own column instead of under the name;
     the invoices view puts it in the party heading (also in the PDF / Excel).
     $shareRoute (string, optional, 2026-11-19): route name of a one-party page (e.g. 'aging-report.customer'); a share icon
     beside each name opens it (Print / PDF / Email / WhatsApp). $shareAsOn: the as-on date passed to it.
     $dueCols (bool, optional, 2026-12-09): Due / Overdue columns after the balance (within / past the credit days). --}}
@php
  $nf = fn ($v) => abs((float) $v) < 0.0000001 ? '<td class="n z" data-t="">–</td>'
                 : '<td class="n' . ((float) $v < 0 ? ' neg' : '') . '">' . number_format((float) $v, $dec) . '</td>';
  $agB = $agingBuckets ?? aging_buckets();   // (2026-11-29) day colours follow this company's age buckets
  $dc = fn ($d) => $agB[aging_bucket_key((int) $d, $agB)]['heat'] ?? 'h4';
  $credit = $credit ?? false;
  $subCol = $subCol ?? false;
  $shareRoute = $shareRoute ?? null; $shareAsOn = $shareAsOn ?? null;
  $shareIco = function ($row) use ($shareRoute, $shareAsOn) {
      if (!$shareRoute || empty($row['id'])) return '';
      $u = route($shareRoute, array_filter(['id' => $row['id'], 'as_on_date' => $shareAsOn]));
      return '<a class="ag-share ag-noprint" href="' . e($u) . '" target="_blank" title="Print, PDF, email or WhatsApp this customer\'s ageing"><i class="mdi mdi-share-variant"></i> Share</a>';
  };
  $dueCols = $dueCols ?? false;
  $span = 3 + count($cols) + ($detail ? 1 : 0) + ($dueCols ? 2 : 0);
  $dueTds = fn ($t) => $dueCols ? $nf($t['due'] ?? 0) . str_replace('<td class="n', '<td class="n ag-od', $nf($t['overdue'] ?? 0)) : '';
  $crTxt = function ($row) use ($dec) {
      $l = (float) ($row['credit_limit'] ?? 0); $d = (int) ($row['credit_days'] ?? 0);
      return trim(($l > 0 ? 'Credit limit ' . number_format($l, $dec) : '') . ($l > 0 && $d > 0 ? ' · ' : '') . ($d > 0 ? $d . ' days' : ''));
  };
@endphp
@foreach($rows as $i => $row)
  @php
    $tot = $row['total'] ?? null;
    if ($tot === null) {   // employee rows carry only invoices
      $tot = ['balance' => 0] + array_fill_keys(array_keys($cols), 0);
      foreach ($row['invoices'] ?? [] as $inv) { $tot['balance'] += $inv['unpaid']; if (isset($tot[$inv['bucket']])) $tot[$inv['bucket']] += $inv['unpaid']; }
    }
    $key = $pfx . '-' . $i; $name = $row['name'] ?? ''; $subTxt = $sub ? ($row[$sub] ?? '') : '';
  @endphp
  @if($detail)
    @if(!empty($row['invoices']))
      @php $cr = $credit ? $crTxt($row) : ''; $over = $credit && (float) ($row['credit_limit'] ?? 0) > 0 && (float) ($tot['balance'] ?? 0) > (float) $row['credit_limit']; @endphp
      <tr data-kind="group" data-cust="{{ $key }}" data-name="{{ $name }}" data-pname="{{ $name }}" data-sm="{{ $subTxt }}" data-cl="{{ (float) ($row['credit_limit'] ?? 0) }}" data-cd="{{ (int) ($row['credit_days'] ?? 0) }}"><td colspan="{{ $span }}" data-t="{{ $name }}{{ $subCol && $subTxt ? '  -  Salesman: ' . $subTxt : '' }}{{ $cr ? '  (' . $cr . ($over ? ' · OVER LIMIT' : '') . ')' : '' }}">{{ $name }}{!! $shareIco($row) !!}@if($subTxt)<small>{{ $subCol ? 'Salesman: ' : '' }}{{ $subTxt }}</small>@endif @if($cr)<small class="ag-cr{{ $over ? ' over' : '' }}">{{ $cr }}{{ $over ? ' · over limit' : '' }}</small>@endif</td></tr>
      @foreach($row['invoices'] as $inv)
        <tr data-kind="inv" data-cust="{{ $key }}" data-name="{{ $name }}">
          <td>{{ $inv['invoice_no'] }}</td>
          <td>{{ $inv['invoice_date'] }}</td>
          <td class="n" data-t="{{ $inv['days'] }}"@if($dueCols && !empty($inv['due_date'])) title="Due {{ $inv['due_date'] }}"@endif><span class="dd {{ $dc((int) $inv['days']) }}">{{ $inv['days'] }}</span></td>
          {!! $nf($inv['unpaid']) !!}
          @if($dueCols){!! $dueTds(!empty($inv['overdue']) ? ['overdue' => $inv['unpaid']] : ['due' => $inv['unpaid']]) !!}@endif
          @foreach($cols as $k => $label){!! $nf(($inv['bucket'] ?? null) === $k ? $inv['unpaid'] : 0) !!}@endforeach
        </tr>
      @endforeach
      <tr data-kind="total" data-cust="{{ $key }}" data-name="{{ $name }}">
        <td colspan="3" data-t="Total {{ $name }}">Total</td>
        {!! $nf($tot['balance'] ?? 0) !!}
        {!! $dueTds($tot) !!}
        @foreach($cols as $k => $label){!! $nf($tot[$k] ?? 0) !!}@endforeach
      </tr>
    @endif
  @elseif(abs((float) ($tot['balance'] ?? 0)) > 0.0000001)
    <tr data-kind="row" data-cust="{{ $key }}" data-name="{{ $name }} {{ $subTxt }}" data-pname="{{ $name }}" data-sm="{{ $subTxt }}" data-cl="{{ (float) ($row['credit_limit'] ?? 0) }}" data-cd="{{ (int) ($row['credit_days'] ?? 0) }}">
      @if($subCol)
        <td class="nm" data-t="{{ $name }}"><b>{{ $name }}</b>{!! $shareIco($row) !!}</td>
        <td data-t="{{ $subTxt }}">{{ $subTxt ?: '—' }}</td>
      @else
        <td class="nm" data-t="{{ $name }}"><b>{{ $name }}</b>{!! $shareIco($row) !!}@if($subTxt)<small>{{ $subTxt }}</small>@endif</td>
      @endif
      @if($credit)
        @php $cl = (float) ($row['credit_limit'] ?? 0); $cd = (int) ($row['credit_days'] ?? 0); $over = $cl > 0 && (float) ($tot['balance'] ?? 0) > $cl; @endphp
        @if($cl > 0)<td class="n{{ $over ? ' ag-over' : '' }}" title="{{ $over ? 'Balance is over the credit limit' : '' }}">{{ number_format($cl, $dec) }}</td>@else<td class="n z" data-t="">–</td>@endif
        @if($cd > 0)<td class="n">{{ $cd }}</td>@else<td class="n z" data-t="">–</td>@endif
      @endif
      {!! $nf($tot['balance'] ?? 0) !!}
      {!! $dueTds($tot) !!}
      @foreach($cols as $k => $label){!! $nf($tot[$k] ?? 0) !!}@endforeach
    </tr>
  @endif
@endforeach
