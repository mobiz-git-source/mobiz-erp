@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Inter-company balances: each company's account with each other company, both sides compared --}}
@php
  $m = fn ($v) => abs((float) $v) < 0.005 ? '–' : number_format((float) $v, $dec);
  $ids = $cos->keys()->all();
  $pairs = [];
  foreach ($ids as $i => $a) foreach (array_slice($ids, $i + 1) as $b) $pairs[] = [$a, $b];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Inter-company balances</h1><p>Who owes whom from fund transfers, as of {{ sys_date($asOf) }}</p></div>
      </div>
      @include('group.nav')
      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET"><label class="wl-sub" style="margin:0">As of</label><input type="date" name="date" class="fc" value="{{ $asOf }}"><button class="mz-btn primary" style="height:34px">Show</button></form>
        <div class="mz-scroll"><table class="mz-tbl">
          <thead><tr><th>Between</th><th class="n">In the first company's books</th><th class="n">In the second company's books</th><th class="n">Difference</th><th>Meaning</th></tr></thead>
          <tbody>
            @forelse($pairs as [$a, $b])
              @php
                $ab = $bal[$a . '_' . $b] ?? null; $ba = $bal[$b . '_' . $a] ?? null;
                $diff = ($ab ?? 0) + ($ba ?? 0);
                $owes = ($ab ?? -($ba ?? 0));
              @endphp
              <tr>
                <td><b>{{ $cos[$a]->name }}</b> ↔ <b>{{ $cos[$b]->name }}</b></td>
                <td class="n">{{ $ab === null ? 'not set up' : $m($ab) }}</td>
                <td class="n">{{ $ba === null ? 'not set up' : $m($ba) }}</td>
                <td class="n {{ abs($diff) >= 0.005 ? 'neg' : '' }}">{{ $m($diff) }}</td>
                <td>@if(abs($owes) < 0.005) settled @elseif($owes > 0) {{ $cos[$b]->name }} owes {{ $cos[$a]->name }} {{ $m($owes) }} @else {{ $cos[$a]->name }} owes {{ $cos[$b]->name }} {{ $m(-$owes) }} @endif
                  @if(abs($diff) >= 0.005)<div class="wl-sub" style="color:#b91c1c">The two books do not agree: check entries posted to these accounts outside fund transfers.</div>@endif</td>
              </tr>
            @empty
              <tr><td colspan="5" class="mz-empty">No member companies yet.</td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div>
      <div class="mz-sub" style="margin-top:8px">A debit balance in a company's inter-company account means the other company owes it. The two sides of a pair should always add up to zero.</div>
    </div>
  </div>
</div>
@endsection
