@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Quotations waiting for my approval: each with its lines and fees; approve, send back or reject in place
     (quotations.decide). Data: MobizErpController@quotation_Awaiting_Approval_index. --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $currencyDecimals);
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
@endphp
<style>
  .qa-card { margin-bottom:12px; overflow:hidden; }
  .qa-h { display:grid; grid-template-columns:minmax(0, 1fr) auto; gap:12px; align-items:center; padding:14px 16px; border-bottom:1px solid var(--line); }
  .qa-h h3 { margin:0; font-size:1rem; font-weight:800; } .qa-h h3 a { color:#3730a3 !important; }
  .qa-h .ft { font-size:.62rem; font-weight:800; padding:2px 7px; border-radius:5px; background:#fff1e6; color:#c2410c; margin-left:6px; vertical-align:middle; }
  .qa-h small { display:block; color:var(--muted); font-size:.76rem; margin-top:2px; }
  .qa-tot { text-align:right; } .qa-tot span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); } .qa-tot b { font-size:1.2rem; }
  .qa-lines { padding:4px 16px 8px; }
  .qa-line { border:1px solid var(--line); border-radius:12px; margin:10px 0; overflow:hidden; }
  .qa-lh { display:flex; justify-content:space-between; gap:10px; align-items:center; padding:9px 12px; background:#f8f9fd; font-size:.82rem; }
  .qa-lh b { font-size:.86rem; } .qa-lh .mk { display:inline-block; padding:2px 8px; border-radius:6px; background:#eef0ff; color:#3730a3; font-weight:800; margin-right:6px; }
  .qa-lh small { color:var(--muted); }
  .qa-acts { width:100%; border-collapse:collapse; font-size:.8rem; }
  .qa-acts td { padding:6px 12px; border-top:1px solid #f1f2f6; }
  .qa-acts td.g { color:#4338ca; font-weight:700; font-size:.68rem; letter-spacing:.05em; text-transform:uppercase; background:#fcfcff; }
  .qa-acts td.n { text-align:right; white-space:nowrap; width:1%; }
  .qa-acts td.n small { color:var(--muted); }
  .qa-note { margin:4px 16px 0; padding:9px 12px; border-radius:10px; background:#fffbeb; color:#92400e; font-size:.8rem; }
  .qa-dec { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-start; padding:12px 16px; border-top:1px solid var(--line); background:#fbfbfe; }
  .qa-dec form { margin:0; }
  .qa-dec .b { position:static; border-radius:0;  height:36px; padding:0 16px; border-radius:10px; font-weight:700; font-size:.82rem; border:1px solid #e3e7ef; background:#fff; cursor:pointer; display:inline-flex; align-items:center; gap:6px; color:#334155; }
  .qa-dec .b.ok { background:#12805c; border-color:#12805c; color:#fff; }
  .qa-dec .b.rev { color:#c2410c; border-color:#fed7aa; } .qa-dec .b.no { color:#c2362f; border-color:#f3d3d3; }
  .qa-dec .sp { flex:1; }
  .qa-why { display:none; width:100%; gap:8px; align-items:flex-start; }
  .qa-why.on { display:flex; }
  .qa-why textarea { flex:1; min-height:42px; border:1px solid #e3e7ef; border-radius:10px; padding:8px 11px; font:inherit; font-size:.84rem; }
  .qa-empty { padding:50px 14px; text-align:center; color:var(--muted); }
  .qa-empty i { font-size:44px; color:#c7e9d8; display:block; margin-bottom:6px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Quotations to approve</h1><p>{{ $quotations->count() }} waiting · check the lines and fees, then approve, send back or reject</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('quotations.index') }}"><i class="mdi mdi-file-document-outline"></i> All quotations</a></div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif
      @if ($msg = session('info'))<div class="mz-alert info">{{ $msg }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      @forelse($quotations as $q)
        @php $total = $q->details->sum(fn ($d) => $d->activities->sum('total_amount')); @endphp
        <div class="mz-card qa-card">
          <div class="qa-h">
            <div>
              <h3><a href="{{ route('quotations.edit', $q->id) }}">{{ $q->quotation_no }}</a> · {{ $q->customer->name ?? '–' }}@if($q->fast_track === 'Yes')<span class="ft">FAST TRACK</span>@endif</h3>
              <small>{{ $q->details->count() }} line{{ $q->details->count() === 1 ? '' : 's' }} · by {{ $q->user->name ?? '–' }} · sent {{ $q->updated_at ? $q->updated_at->diffForHumans() : '' }}@if($q->contactPerson) · attention {{ $q->contactPerson->name }}@endif @if($q->valid_until) · valid until {{ sys_date($q->valid_until) }}@endif @if(!$canDecide || ($q->approver && (int) $q->approver_id !== (int) auth()->id())) · approver {{ $q->approver->name ?? '–' }}@endif</small>
            </div>
            <div class="qa-tot"><span>Total</span><b>{{ $m($total) }}</b></div>
          </div>
          @if($q->remarks)<div class="qa-note"><b>Note:</b> {{ $q->remarks }}</div>@endif
          <div class="qa-lines">
            @foreach($q->details as $d)
              <div class="qa-line">
                <div class="qa-lh"><div>@if($d->trademark)<span class="mk">{{ $d->trademark->trademark }}</span>@endif<b>{{ $nice($d->job->name ?? 'Service') }}</b> <small>· {{ collect([$d->class ? 'Class ' . $d->class->name : null, $d->country->name ?? null])->filter()->implode(' · ') }}</small></div><b>{{ $m($d->activities->sum('total_amount')) }}</b></div>
                <table class="qa-acts">
                  @foreach($d->activities->groupBy(fn ($a) => $a->activity->group->name ?? 'Services') as $g => $acts)
                    <tr><td class="g" colspan="2">{{ $g }}</td></tr>
                    @foreach($acts as $a)
                      <tr><td>{{ $a->activity->product->name ?? $a->activity->name ?? 'Activity' }}</td><td class="n">{{ $m($a->amount) }}@if((float) $a->tax > 0) <small>+ VAT {{ $m($a->tax) }}</small>@endif</td></tr>
                    @endforeach
                  @endforeach
                </table>
              </div>
            @endforeach
          </div>
          @if($canDecide)
            <div class="qa-dec">
              <form method="POST" action="{{ route('quotations.decide', $q->id) }}" onsubmit="return confirm('Approve {{ $q->quotation_no }}?')">@csrf<input type="hidden" name="decision" value="approve"><button class="b ok" type="submit"><i class="mdi mdi-check"></i> Approve</button></form>
              <button type="button" class="b rev qa-open" data-k="revision"><i class="mdi mdi-undo-variant"></i> Send back</button>
              <button type="button" class="b no qa-open" data-k="reject"><i class="mdi mdi-close"></i> Reject</button>
              <span class="sp"></span>
              <a class="b" href="{{ route('quotations.edit', $q->id) }}"><i class="mdi mdi-open-in-new"></i> Open quotation</a>
              <form method="POST" action="{{ route('quotations.decide', $q->id) }}" class="qa-why" data-k="revision">@csrf<input type="hidden" name="decision" value="revision"><textarea name="remarks" required minlength="3" placeholder="What needs to change before you approve?"></textarea><button class="b rev" type="submit">Send back</button></form>
              <form method="POST" action="{{ route('quotations.decide', $q->id) }}" class="qa-why" data-k="reject">@csrf<input type="hidden" name="decision" value="reject"><textarea name="remarks" required minlength="3" placeholder="Why is it rejected?"></textarea><button class="b no" type="submit">Reject</button></form>
            </div>
          @endif
        </div>
      @empty
        <div class="mz-card qa-empty"><i class="mdi mdi-check-circle-outline"></i>@if($canDecide)Nothing to approve. All caught up.@else Only approvers (operations or marketing managers) see quotations here.@endif</div>
      @endforelse
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('.qa-open'); if (!b) return;
  var box = b.closest('.qa-dec');
  box.querySelectorAll('.qa-why').forEach(function (f) { var on = f.dataset.k === b.dataset.k && !f.classList.contains('on'); f.classList.toggle('on', on); if (on) f.querySelector('textarea').focus(); });
});
</script>
@endsection
