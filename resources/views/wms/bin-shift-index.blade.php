@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Bin shifts</h1><p>Stock moved between bins — each move keeps the goods' owner, batch, Bill of Entry and receipt date</p></div>
        <div class="mz-right"><a href="{{ url('bin-shift/create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New bin shift</a></div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])

      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET" action="{{ url('bin-shift/list') }}">
          <input type="date" name="from_date" value="{{ $from_date }}" class="fc"><input type="date" name="to_date" value="{{ $to_date }}" class="fc">
          <select name="from_location" class="fc" style="max-width:200px"><option value="">All from-bins</option>
            @foreach($bins->groupBy(fn ($b) => optional($b->parent)->name ?: 'Bins') as $wh => $list)<optgroup label="{{ $wh }}">@foreach($list as $b)<option value="{{ $b->name }}" {{ $from_location === $b->name ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</optgroup>@endforeach
          </select>
          <select name="to_location" class="fc" style="max-width:200px"><option value="">All to-bins</option>
            @foreach($bins->groupBy(fn ($b) => optional($b->parent)->name ?: 'Bins') as $wh => $list)<optgroup label="{{ $wh }}">@foreach($list as $b)<option value="{{ $b->name }}" {{ $to_location === $b->name ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</optgroup>@endforeach
          </select>
          <button class="mz-btn primary" type="submit"><i class="mdi mdi-filter-variant"></i> Apply</button>
          @if($from_date || $to_date || $from_location || $to_location)<a class="mz-btn" href="{{ url('bin-shift/list') }}">Clear</a>@endif
          <input type="text" class="fc grow" data-wl-q="bsTbl" placeholder="Search…" style="margin-left:auto">
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl" id="bsTbl" data-wl>
            <thead><tr><th>Transfer</th><th>Date</th><th>Customer</th><th>From bin</th><th>To bin</th><th>Items</th><th class="n">Qty</th><th>Narration</th><th></th></tr></thead>
            <tbody>
              @foreach($production as $bm)
                @php $items = $bm->detail->map(fn ($d) => ($prodNames[$d->product_id] ?? '#' . $d->product_id) . ' × ' . $fq($d->quantity)); @endphp
                <tr>
                  <td><a class="lnk" href="{{ route('bin-shift.view', $bm->id) }}">{{ $bm->invoice_no }}</a></td>
                  <td>{{ $bm->in_date ? sys_date($bm->in_date) : '' }}</td>
                  <td>{{ $custNames[$bm->customer_id] ?? '—' }}</td>
                  <td><b>{{ optional($bm->fromBin)->name ?? '—' }}</b></td>
                  <td><b>{{ optional($bm->toBin)->name ?? '—' }}</b></td>
                  <td>{{ $items->take(3)->implode(', ') }}{{ $items->count() > 3 ? ' +' . ($items->count() - 3) . ' more' : '' }}</td>
                  <td class="n">{{ $fq($bm->detail->sum('quantity')) }}</td>
                  <td class="wl-sub">{{ $bm->narration }}</td>
                  <td><span class="wl-act">
                    <a href="{{ route('bin-shift.print', $bm->id) }}" target="_blank" class="mz-btn" title="Print"><i class="mdi mdi-printer"></i></a>
                    @if($bm->status === 'Draft')<a href="{{ route('bin-shift.edit-stock', $bm->id) }}" class="mz-btn"><i class="mdi mdi-pencil"></i></a>@endif
                    <a href="{{ route('bin-shift.view', $bm->id) }}" class="mz-btn">View</a>
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="9" class="mz-empty">{{ $production->isEmpty() ? 'No bin shifts yet.' : 'No bin shift matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
