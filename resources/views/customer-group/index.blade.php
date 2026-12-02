@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) modern list: member count, a peek at the members, and one search box that finds a group
     by its name OR by a customer in it (so you can see which group a customer is in). --}}
@include('partials.mz-style')
@php $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5); @endphp
<style>
  .cg-bar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); }
  .cg-bar input { height:36px; width:340px; max-width:100%; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.84rem; }
  .cg-bar input:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .cg-bar .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); font-weight:700; }
  .cg-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
  .cg-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px 12px; border-bottom:1px solid var(--line); white-space:nowrap; text-align:left; }
  .cg-tbl td { padding:10px 12px; border-bottom:1px solid #f1f3f8; vertical-align:top; }
  .cg-tbl tr:hover td { background:#fafbff; }
  .cg-tbl .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; width:90px; }
  .cg-tbl .nm { font-weight:800; color:inherit; text-decoration:none; }
  .cg-tbl .nm:hover { color:var(--accent); }
  .cg-tbl .desc { display:block; font-size:.74rem; color:var(--muted); }
  .cg-mem { color:#4b5563; font-size:.78rem; line-height:1.5; }
  .cg-mem .more { color:var(--muted); font-weight:700; }
  .cg-mem mark { background:#fef3c7; color:inherit; padding:0 2px; border-radius:3px; }
  .cg-acts { white-space:nowrap; text-align:right; width:150px; }
  .cg-acts a { display:inline-flex; align-items:center; gap:4px; height:28px; padding:0 10px; border-radius:8px; font-size:.74rem; font-weight:700; text-decoration:none; border:1px solid var(--line); color:#374151; background:#fff; }
  .cg-acts a:hover { border-color:#c7cbf5; color:#4338ca; background:#f5f6ff; }
  .cg-acts a.pri { background:#eef2ff; border-color:#e0e7ff; color:#4338ca; }
  .cg-empty { padding:28px; text-align:center; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Customer groups</h1><p>Groups of customers for group statements and price groups</p></div>
        <div class="mz-right"><a class="mz-hb solid" href="{{ route('customer-group.create') }}"><i class="mdi mdi-plus"></i> New group</a></div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="cg-bar">
          <input type="search" id="cgQ" placeholder="Search a group or a customer…" autocomplete="off">
          <span class="cnt" id="cgCnt">{{ count($customerGroup) }} groups</span>
        </div>
        <div class="table-responsive">
          <table class="cg-tbl">
            <thead><tr><th style="width:44px">#</th><th>Group</th><th class="n">Customers</th><th>Members</th><th></th></tr></thead>
            <tbody id="cgBody">
              @forelse($customerGroup as $i => $g)
                @php $names = $g->customers->unique('id')->pluck('name')->map($dn)->values(); @endphp
                <tr data-g="{{ mb_strtolower($dn($g->name)) }}" data-m='@json($names)'>
                  <td>{{ $i + 1 }}</td>
                  <td>
                    <a class="nm" href="{{ url('customer-groups/'.$g->id.'/add-customer') }}">{{ $dn($g->name) }}</a>
                    @if($g->description)<span class="desc">{{ $dn($g->description) }}</span>@endif
                  </td>
                  <td class="n">{{ number_format($names->count()) }}</td>
                  <td class="cg-mem"></td>
                  <td class="cg-acts">
                    <a class="pri" href="{{ url('customer-groups/'.$g->id.'/add-customer') }}"><i class="mdi mdi-account-multiple-outline"></i> Customers</a>
                    <a href="{{ route('customer-group.edit', $g->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="cg-empty">No customer groups yet.</td></tr>
              @endforelse
              <tr id="cgNone" style="display:none"><td colspan="5" class="cg-empty">No group or customer matches.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var rows = [].slice.call(document.querySelectorAll('#cgBody tr[data-g]'));
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  function mark(name, q) {
    var i = name.toLowerCase().indexOf(q);
    return i < 0 ? esc(name) : esc(name.slice(0, i)) + '<mark>' + esc(name.slice(i, i + q.length)) + '</mark>' + esc(name.slice(i + q.length));
  }
  function peek(tr, q) {
    var all = JSON.parse(tr.getAttribute('data-m') || '[]'), cell = tr.querySelector('.cg-mem');
    if (!all.length) { cell.innerHTML = '<span class="more">No customers yet</span>'; return; }
    var hit = q ? all.filter(function (n) { return n.toLowerCase().indexOf(q) >= 0; }) : [];
    var list = hit.length ? hit : all, show = list.slice(0, 4);
    var html = show.map(function (n) { return q ? mark(n, q) : esc(n); }).join(', ');
    var rest = list.length - show.length;
    if (rest > 0) html += ' <span class="more">+' + rest + ' more</span>';
    if (hit.length) html = '<span class="more">' + hit.length + ' match' + (hit.length > 1 ? 'es' : '') + ':</span> ' + html;
    cell.innerHTML = html;
  }
  function run() {
    var q = document.getElementById('cgQ').value.trim().toLowerCase(), shown = 0;
    rows.forEach(function (tr) {
      var ok = !q || tr.getAttribute('data-g').indexOf(q) >= 0
        || JSON.parse(tr.getAttribute('data-m') || '[]').some(function (n) { return n.toLowerCase().indexOf(q) >= 0; });
      tr.style.display = ok ? '' : 'none';
      if (ok) { shown++; peek(tr, q); }
    });
    document.getElementById('cgNone').style.display = rows.length && !shown ? '' : 'none';
    document.getElementById('cgCnt').textContent = q ? shown + ' of ' + rows.length + ' groups' : rows.length + ' groups';
  }
  var t; document.getElementById('cgQ').addEventListener('input', function () { clearTimeout(t); t = setTimeout(run, 150); });
  run();
})();
</script>
@endsection
