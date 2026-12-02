@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style> .ic-tbl .fc { height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.8rem; width:100%; outline:none; }
  .ic-tbl .fc:focus { border-color:var(--accent); } .ic-tbl .fc.dirty { background:#fffbea; }
  .ic-tbl input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; } .ic-tbl input[type=number] { -moz-appearance:textfield; } </style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Item customs data</h1><p>HS code, default origin and weights used on declarations. Origin on the ASN line wins over the default here.</p></div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @unless($ready)<div class="mz-alert err">Run <b>wms_customs_setup.sql</b> first.</div>@endunless

      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET">
          <input type="text" name="q" value="{{ $q }}" class="fc grow" placeholder="Item name…">
          <label style="display:flex;gap:6px;align-items:center;font-size:.8rem"><input type="checkbox" name="missing" value="1" {{ request('missing') ? 'checked' : '' }} onchange="this.form.submit()"> Only items without HS code</label>
          <button class="mz-btn" type="submit"><i class="mdi mdi-magnify"></i></button>
        </form>
        <form method="POST" action="{{ route('wms.item-customs.save') }}" id="icForm">
          @csrf
          <div class="mz-scroll">
            <table class="mz-tbl ic-tbl">
              <thead><tr><th>Item</th><th style="width:130px">HS code</th><th style="width:110px">Origin</th><th style="width:110px" class="n">Kg / unit</th><th style="width:110px" class="n">CBM / unit</th><th>Customs description</th></tr></thead>
              <tbody>
                @forelse($items as $it)
                  <tr>
                    <td><b>{{ $it->name }}</b></td>
                    <td><input class="fc" name="items[{{ $it->id }}][hs_code]" value="{{ $it->hs_code ?? '' }}" maxlength="20"></td>
                    <td><input class="fc" name="items[{{ $it->id }}][coo]" value="{{ $it->coo ?? '' }}" maxlength="60" placeholder="e.g. CN"></td>
                    <td><input class="fc" type="number" step="any" min="0" name="items[{{ $it->id }}][unit_weight]" value="{{ isset($it->unit_weight) ? (float) $it->unit_weight : '' }}"></td>
                    <td><input class="fc" type="number" step="any" min="0" name="items[{{ $it->id }}][unit_volume]" value="{{ isset($it->unit_volume) ? (float) $it->unit_volume : '' }}"></td>
                    <td><input class="fc" name="items[{{ $it->id }}][customs_desc]" value="{{ $it->customs_desc ?? '' }}" maxlength="255"></td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="mz-empty">No items.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 14px;border-top:1px solid var(--line);flex-wrap:wrap">
            <div>{{ $items->links() }}</div>
            <button class="mz-btn primary" type="submit" id="icSave" disabled {{ $ready ? '' : 'data-off=1' }}><i class="mdi mdi-content-save"></i> Save changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  // only edited rows are posted (unchanged rows are disabled on submit)
  var f = document.getElementById('icForm'), btn = document.getElementById('icSave');
  f.querySelectorAll('tbody tr').forEach(function (tr) {
    tr.addEventListener('input', function (e) { e.target.classList.add('dirty'); tr.dataset.dirty = 1; if (!btn.dataset.off) btn.disabled = false; });
  });
  f.addEventListener('submit', function () {
    f.querySelectorAll('tbody tr').forEach(function (tr) { if (!tr.dataset.dirty) tr.querySelectorAll('.fc').forEach(function (i) { i.disabled = true; }); });
  });
})();
</script>
@endsection
