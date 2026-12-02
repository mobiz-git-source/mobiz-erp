@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Group setup: the inter-company account each company uses with each other company, and its bank charges account --}}
<style>
  .gs-co { border:1px solid var(--line); border-radius:14px; background:#fff; margin-bottom:14px; overflow:hidden; }
  .gs-co h3 { margin:0; padding:12px 14px; font-size:.95rem; font-weight:800; border-bottom:1px solid var(--line); }
  .gs-row { display:grid; grid-template-columns:220px minmax(0,1fr); gap:12px; padding:10px 14px; border-bottom:1px solid #f2f3f7; align-items:start; }
  .gs-row:last-child { border-bottom:0; }
  .gs-row .lbl { font-size:.84rem; font-weight:700; padding-top:8px; }
  .gs-row .lbl small { display:block; font-weight:400; color:var(--muted); font-size:.72rem; }
  .gs-new { display:none; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:10px; margin-top:8px; }
  .gs-new.on { display:grid; }
  .gs-co .fc { width:100%; height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; }
  @media (max-width:700px) { .gs-row { grid-template-columns:1fr; } .gs-new.on { grid-template-columns:1fr; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Group setup</h1><p>The account each company books its fund transfers in, for every other company of the group</p></div>
      </div>
      @include('group.nav')
      <div class="mz-alert info">
        Each company needs one <b>inter-company account</b> for each other company: a debit balance means the other company owes it, a credit balance that it owes the other company.
        Choose an existing account, or <b>Create new account</b> and the group it goes under (usually current assets or current liabilities). The bank charges account is used only when a transfer has bank charges.
      </div>
      <form method="POST" action="{{ route('group.setup.save') }}">
        @csrf
        @foreach($cos as $sid => $c)
          @php
            $hs = $heads[$sid] ?? collect();
            $posting = $hs->where('classification', '!=', 'Group');
            $groups = $hs->where('classification', 'Group');
            $rowsFor = $cos->except($sid)->map(fn ($o) => [$o->id, 'With ' . $o->name, 'Inter-company - ' . $o->name])->values()->push([0, 'Bank charges', 'Bank charges']);
          @endphp
          <div class="gs-co">
            <h3>{{ $c->name }} {{ $sid == $g->id ? '(group)' : '' }}</h3>
            @foreach($rowsFor as [$cp, $label, $defName])
              @php
                $cur = $acc->get($sid . '_' . $cp);
                $sel = old("acc.$sid.$cp.account_id", $cur->account_id ?? 0);
              @endphp
              <div class="gs-row">
                <div class="lbl">{{ $label }}<small>{{ $cp ? 'transfers between ' . $c->name . ' and ' . $cos[$cp]->name : 'charges ' . $c->name . ' pays on a transfer' }}</small></div>
                <div>
                  <select class="fc gs-acc" name="acc[{{ $sid }}][{{ $cp }}][account_id]">
                    <option value="0">— not set —</option>
                    <option value="-1" @selected($sel == -1)>+ Create new account…</option>
                    @foreach($posting as $h)<option value="{{ $h->id }}" @selected($sel == $h->id)>{{ $h->Code }} · {{ $h->name }} ({{ $h->account_type }})</option>@endforeach
                  </select>
                  <div class="gs-new {{ $sel == -1 ? 'on' : '' }}">
                    <select class="fc" name="acc[{{ $sid }}][{{ $cp }}][parent_id]">
                      <option value="">Under group…</option>
                      @foreach($groups as $h)<option value="{{ $h->id }}" @selected(old("acc.$sid.$cp.parent_id") == $h->id)>{{ $h->Code }} · {{ $h->name }} ({{ $h->account_type }})</option>@endforeach
                    </select>
                    <input class="fc" name="acc[{{ $sid }}][{{ $cp }}][name]" value="{{ old("acc.$sid.$cp.name", $defName) }}" maxlength="150" placeholder="Account name">
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endforeach
        <div style="display:flex;justify-content:flex-end;margin-bottom:20px"><button type="submit" class="mz-btn pri" style="height:36px;padding:0 18px"><i class="mdi mdi-content-save"></i> Save</button></div>
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
document.querySelectorAll('.gs-acc').forEach(function (s) {
  s.addEventListener('change', function () { s.parentNode.querySelector('.gs-new').classList.toggle('on', s.value === '-1'); });
});
if (window.jQuery && jQuery.fn.select2) jQuery('.gs-acc').select2({ width: '100%' }).on('select2:select', function () { this.dispatchEvent(new Event('change')); });
</script>
@endsection
