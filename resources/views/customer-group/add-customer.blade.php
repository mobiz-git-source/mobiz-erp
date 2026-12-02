@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) modern page: members on the left (searchable), add one or many customers on the right --}}
@include('partials.mz-style')
@php
  $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
  $members = $members ?? $customerGroup->customers;
@endphp
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
<style>
  .gm-grid { display:grid; grid-template-columns:minmax(0, 1fr) 360px; gap:16px; align-items:start; }
  @media (max-width: 1000px) { .gm-grid { grid-template-columns:1fr; } }
  .gm-head { display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); }
  .gm-head h3 { margin:0; font-size:.95rem; font-weight:800; }
  .gm-head .cnt { font-size:.74rem; font-weight:800; color:#4338ca; background:#eef2ff; border-radius:999px; padding:2px 9px; }
  .gm-head input { margin-left:auto; height:34px; width:260px; max-width:100%; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.82rem; }
  .gm-head input:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .gm-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
  .gm-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 12px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .gm-tbl td { padding:8px 12px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .gm-tbl tr:hover td { background:#fafbff; }
  .gm-tbl .nm { font-weight:700; color:inherit; text-decoration:none; }
  .gm-tbl .nm:hover { color:var(--accent); }
  .gm-tbl .mu { color:var(--muted); font-size:.78rem; }
  .gm-rm { height:28px; padding:0 10px; border-radius:8px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; font-size:.74rem; font-weight:700; cursor:pointer; }
  .gm-rm:hover { background:#fee2e2; }
  .gm-empty { padding:24px; text-align:center; color:var(--muted); }
  .gm-add { padding:16px; }
  .gm-add label { display:block; font-size:.74rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:6px; }
  .gm-add .hint { font-size:.76rem; color:var(--muted); margin:8px 0 14px; }
  .gm-add .select2-container { width:100% !important; }
  .gm-add .select2-container--default .select2-selection--multiple { min-height:40px; border:1px solid var(--line); border-radius:8px; padding:3px 6px; cursor:text; }
  .gm-add .select2-container--default .select2-selection--multiple .select2-selection__rendered { display:flex; flex-wrap:wrap; align-items:center; gap:4px; padding:0; margin:0; }
  .gm-add .select2-container--default .select2-selection--multiple .select2-selection__choice { margin:0; padding:2px 8px; border:0; border-radius:999px; background:#eef2ff; color:#4338ca; font-size:.76rem; font-weight:700; }
  .gm-add .select2-container--default .select2-selection--multiple .select2-selection__choice__remove { color:#6366f1; margin-right:4px; }
  .gm-add .select2-container .select2-search--inline { float:none; flex:1 1 120px; }
  .gm-add .select2-container .select2-search--inline .select2-search__field { margin:0; padding:0 4px; height:30px; width:100% !important; font-size:.85rem; line-height:30px; border:0; }
  .gm-add .select2-container--default.select2-container--focus .select2-selection--multiple { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .gm-btn { width:100%; height:38px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .gm-btn:disabled { opacity:.6; cursor:default; }
  .mz-hero .mz-hb { white-space:nowrap; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $dn($customerGroup->name) }}</h1><p>Customer group · {{ number_format($members->count()) }} {{ $members->count() === 1 ? 'customer' : 'customers' }}@if($customerGroup->description) · {{ $dn($customerGroup->description) }}@endif</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('customer-group.edit', $customerGroup->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit group</a>
          <a class="mz-hb" href="{{ url('customer-group') }}"><i class="mdi mdi-arrow-left"></i> Back</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('warning'))<div class="mz-alert err">{{ session('warning') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="gm-grid">
        <div class="mz-card" style="overflow:hidden">
          <div class="gm-head">
            <h3>Customers in this group</h3><span class="cnt" id="gmCnt">{{ number_format($members->count()) }}</span>
            <input type="search" id="gmQ" placeholder="Search a customer in this group…" autocomplete="off">
          </div>
          <div class="table-responsive">
            <table class="gm-tbl">
              <thead><tr><th style="width:44px">#</th><th>Customer</th><th>Contact</th><th>Email</th><th></th></tr></thead>
              <tbody id="gmBody">
                @forelse($members as $i => $c)
                  <tr data-s="{{ mb_strtolower($dn($c->name).' '.$c->contact_number.' '.$c->email) }}">
                    <td class="mu">{{ $i + 1 }}</td>
                    <td><a class="nm" href="{{ route('customer.edit', $c->id) }}">{{ $dn($c->name) }}</a></td>
                    <td class="mu">{{ $c->contact_number && $c->contact_number !== 'NA' ? $c->contact_number : '–' }}</td>
                    <td class="mu">{{ $c->email && $c->email !== 'NA' ? $c->email : '–' }}</td>
                    <td style="text-align:right">
                      <form action="{{ route('customer-group.remove-customer', [$customerGroup->id, $c->id]) }}" method="POST" style="display:inline"
                            onsubmit="return confirm('Remove {{ addslashes($dn($c->name)) }} from this group?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="gm-rm">Remove</button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="gm-empty">No customers in this group yet. Add them on the right.</td></tr>
                @endforelse
                <tr id="gmNone" style="display:none"><td colspan="5" class="gm-empty">No customer in this group matches.</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="mz-card">
          <div class="gm-head"><h3>Add customers</h3></div>
          <form class="gm-add" action="{{ route('customer-group.store-customer', $customerGroup->id) }}" method="POST" id="gmForm">
            @csrf
            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <label for="customer_ids">Customers</label>
            <select name="customer_ids[]" id="customer_ids" multiple>
              @foreach ($customers as $c)
                <option value="{{ $c->id }}">{{ $dn($c->name) }}</option>
              @endforeach
            </select>
            <p class="hint">Type to search. You can pick several customers and add them in one go. Customers already in the group are not listed.</p>
            <button type="submit" class="gm-btn" id="gmBtn">Add to group</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(function () {
  $('#customer_ids').select2({ placeholder: 'Search customers…', closeOnSelect: false, width: '100%' });
  $('#gmForm').on('submit', function (e) {
    if (!($('#customer_ids').val() || []).length) { e.preventDefault(); alert('Select at least one customer to add.'); return; }
    $('#gmBtn').prop('disabled', true).text('Adding…');
  });
  var rows = $('#gmBody tr[data-s]'), total = rows.length, t;
  $('#gmQ').on('input', function () {
    var q = this.value.trim().toLowerCase();
    clearTimeout(t); t = setTimeout(function () {
      var n = 0;
      rows.each(function () { var ok = !q || this.getAttribute('data-s').indexOf(q) >= 0; this.style.display = ok ? '' : 'none'; if (ok) n++; });
      $('#gmNone').toggle(total > 0 && n === 0);
      $('#gmCnt').text(q ? n + ' of ' + total : total);
    }, 120);
  });
});
</script>
@endsection
