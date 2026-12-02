@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) item descriptions of a direct delivery (MobizErpController@dd_descriptions) --}}
@include('partials.mz-style')
<style>
  .ds-tbl { width:100%; border-collapse:collapse; font-size:.84rem; }
  .ds-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 12px; border-bottom:1px solid var(--line); text-align:left; }
  .ds-tbl td { padding:8px 12px; border-bottom:1px solid #f1f3f8; vertical-align:top; }
  .ds-tbl textarea { width:100%; min-height:44px; border:1px solid var(--line); border-radius:8px; padding:7px 10px; font:inherit; resize:vertical; }
  .ds-foot { display:flex; gap:10px; justify-content:flex-end; padding:12px 16px; border-top:1px solid var(--line); }
  .ds-foot .sv { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .ds-foot .cn { height:38px; padding:0 18px; border:1px solid var(--line); border-radius:9px; background:#fff; color:#374151; font-weight:700; font-size:.85rem; display:inline-flex; align-items:center; text-decoration:none; }
  .ds-note { padding:12px 16px; font-size:.8rem; color:var(--muted); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Item descriptions · {{ $dnNo }}</h1><p>Shown under each item on the delivery note</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('direct-delivery.index') }}"><i class="mdi mdi-arrow-left"></i> Direct deliveries</a></div>
      </div>
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif
      <div class="mz-card">
        <form method="POST" action="{{ route('direct-delivery.descriptions', $x->id) }}">
          @csrf
          <table class="ds-tbl">
            <thead><tr><th style="width:32%">Item</th><th style="width:10%">Qty</th><th>Description</th></tr></thead>
            <tbody>
              @foreach($rows as $r)
                <tr>
                  <td>{{ html_entity_decode((string) $r->name, ENT_QUOTES) }}</td>
                  <td>{{ rtrim(rtrim(number_format((float) $r->quantity, 3), '0'), '.') }}</td>
                  <td><textarea name="description[{{ $r->id }}]" maxlength="500" placeholder="e.g. serial numbers, model, colour…">{{ old('description.' . $r->id, html_entity_decode((string) $r->description, ENT_QUOTES)) }}</textarea></td>
                </tr>
              @endforeach
            </tbody>
          </table>
          <div class="ds-note">The description is kept on the sales order line, so an invoice not made yet shows it too.</div>
          <div class="ds-foot">
            <a class="cn" href="{{ route('direct-delivery.index') }}">Cancel</a>
            <button type="submit" class="sv">Save</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
