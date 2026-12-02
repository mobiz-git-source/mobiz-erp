@extends('wms.print')
@section('body')
  @php
    $numCols = collect($rows->first() ?? [])->map(fn ($v) => is_float($v) || is_int($v))->all();
    $noSum = ['Days', 'Days left'];
    $sumOf = function ($set) use ($numCols, $cols, $noSum) { $t = []; foreach ($set as $r) foreach ($r as $i => $v) if (($numCols[$i] ?? false) && !in_array($cols[$i], $noSum)) $t[$i] = ($t[$i] ?? 0) + $v; return $t; };
    $tot = $sumOf($rows);
    $fmt = function ($v, $c = '') {
        if (is_int($v)) return number_format($v);
        if (is_float($v)) return in_array($c, ['Value', 'Balance value']) ? number_format($v, 2) : (rtrim(rtrim(number_format($v, str_contains((string) $c, 'CBM') ? 4 : 3), '0'), '.') ?: '0');   // (2026-11-18) CBM to 4 decimals
        return $v;
    };
    $grouped = ($cols[0] ?? '') === 'Customer' && $rows->count() > 1;
    $groups = $grouped ? $rows->groupBy(fn ($r) => $r[0] ?: '—') : collect(['' => $rows]);
    $span = count($cols) - ($grouped ? 1 : 0) + 1;
  @endphp
  <table class="g">
    <thead><tr><th class="c">#</th>@foreach($cols as $i => $c)@if($grouped && $i === 0) @continue @endif<th class="{{ ($numCols[$i] ?? false) ? 'r' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
      @php $n = 0; @endphp
      @forelse($groups as $g => $set)
        @if($grouped)<tr><td colspan="{{ $span }}" style="background:#e8eaf6;font-weight:800;color:#1f2937">{{ $g }}</td></tr>@endif
        @foreach($set as $r)
          <tr><td class="c">{{ ++$n }}</td>@foreach($r as $i => $v)@if($grouped && $i === 0) @continue @endif<td class="{{ ($numCols[$i] ?? false) ? 'r' : '' }}">{{ ($v === '' || $v === null) ? '' : $fmt($v, $cols[$i]) }}</td>@endforeach</tr>
        @endforeach
        @if($grouped && $set->count() > 1)
          @php $st = $sumOf($set); @endphp
          <tr><td></td>@foreach($cols as $i => $c)@if($i === 0) @continue @endif<td class="{{ isset($st[$i]) ? 'r' : '' }}" style="font-weight:800;background:#f3f4f6">{{ $i === 1 ? 'Subtotal' : (isset($st[$i]) ? $fmt($st[$i], $c) : '') }}</td>@endforeach</tr>
        @endif
      @empty
        <tr><td colspan="{{ $span }}" class="c">Nothing to show.</td></tr>
      @endforelse
    </tbody>
    @if($tot && $rows->count() > 1)
      <tfoot><tr><td></td>@foreach($cols as $i => $c)@if($grouped && $i === 0) @continue @endif<td class="{{ isset($tot[$i]) ? 'r' : '' }}">{{ $loop->first ? 'Grand total' : (isset($tot[$i]) ? $fmt($tot[$i], $c) : '') }}</td>@endforeach</tr></tfoot>
    @endif
  </table>
@endsection
