@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $issues = $issues ?? [];
    $flagNames = [
        'is_customer_group' => 'Customer group', 'is_supplier_group' => 'Supplier group', 'is_salesman_cash_collection' => 'Salesman cash collection',
        'is_bank' => 'Bank', 'is_customer_advance' => 'Customer advance', 'is_supplier_advance' => 'Supplier advance',
        'is_emp_receivable' => 'Employee receivable', 'is_emp_discount' => 'Employee discount', 'is_emp_sales_deduction' => 'Employee sales deduction',
        'is_salary_advance_clearing' => 'Salary advance clearing', 'is_sales_discount' => 'Sales discount', 'is_purchase_discount' => 'Purchase discount',
        'is_round_off' => 'Round off', 'is_inventory_write_off' => 'Inventory write-off', 'is_pdc_receivable' => 'PDC receivable', 'is_pdc_payable' => 'PDC payable',
        'is_card_clearing' => 'Card clearing', 'is_rebate' => 'Rebate', 'is_bank_charges' => 'Bank charges', 'is_cost_of_goods_purchase' => 'Cost of goods purchase',
        'supplier_cn_allowed' => 'Supplier CN', 'supplier_dn_allowed' => 'Supplier DN', 'customer_cn_allowed' => 'Customer CN', 'customer_dn_allowed' => 'Customer DN',
    ];
    $flagsOf = function ($a) use ($flagNames) { $o = []; foreach ($flagNames as $k => $v) if (!empty($a->{$k})) $o[] = $v; return $o; };
    $types = ['Asset', 'Liability', 'Equity', 'Revenue', 'Expense'];
    $flat = collect();
    foreach ($accountHeads as $h) { $flat->push($h); foreach (($h->children ?? collect()) as $c) $flat->push($c); }
    $typeCount = $flat->where('classification', 'Normal')->groupBy('account_type')->map->count();
    $groupCount = $flat->where('classification', 'Group')->count();
    $issueCount = count($issues);
@endphp
<style>
  .ah-tiles { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:10px; }
  .ah-tile { text-align:left; background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 13px; cursor:pointer; font:inherit; color:inherit; display:flex; flex-direction:column; gap:2px; transition:border-color .15s, box-shadow .15s; }
  .ah-tile:hover, .ah-tile.on { border-color:#c9cdf8; box-shadow:0 6px 18px -10px rgba(79,70,229,.45); }
  .ah-tile.on { background:#f6f6ff; }
  .ah-tile span { font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); display:flex; align-items:center; gap:6px; }
  .ah-tile span i { width:8px; height:8px; border-radius:50%; display:inline-block; }
  .ah-tile b { font-size:1.1rem; } .ah-tile small { color:var(--muted); font-size:.72rem; }

  .ah-warn { display:flex; gap:10px; align-items:center; background:#fff4f4; border:1px solid #f6d0d0; color:#b42318; border-radius:12px; padding:10px 14px; margin-bottom:10px; font-size:.84rem; }
  .ah-warn i { font-size:1.3rem; } .ah-warn b { font-weight:700; }
  .ah-warn button { margin-left:auto; border:1px solid #f3c2c2; background:#fff; color:#b42318; border-radius:8px; height:30px; padding:0 12px; font-weight:600; font-size:.76rem; cursor:pointer; white-space:nowrap; }
  .ah-warn button.on { background:#b42318; color:#fff; }

  .ah-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ah-q { position:relative; flex:1 1 260px; max-width:380px; }
  .ah-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
  .ah-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .ah-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ah-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }

  .ah-tbl td { vertical-align:middle; }
  .ah-tbl tr.grp td { background:#fafbff; font-weight:700; }
  .ah-tbl tr.grp:hover td { background:#f3f4ff; }
  .ah-tbl tr.kid td.ah-name { padding-left:38px; }
  .ah-tog { border:0; background:none; width:20px; height:20px; padding:0; margin-right:4px; color:var(--muted); cursor:pointer; vertical-align:-2px; transition:transform .15s; font-size:1rem; line-height:1; }
  .ah-tog.shut { transform:rotate(-90deg); }
  .ah-code { font-variant-numeric:tabular-nums; color:#4b5563; }
  .ah-kids { font-weight:500; color:var(--muted); font-size:.72rem; margin-left:6px; }
  .ah-tbl tr.bad td { background:#fff6f6 !important; }
  .ah-tbl tr.bad td:first-child { box-shadow:inset 3px 0 0 #dc2626; }
  .ah-issue { display:block; font-weight:500; font-size:.72rem; color:#b42318; white-space:normal; margin-top:2px; }
  .ah-issue i { margin-right:3px; }
  .ah-name { min-width:240px; white-space:normal !important; }

  .ty { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; }
  .ty.Asset { background:#e7f1ff; color:#1d4ed8; } .ty.Liability { background:#fdf0e3; color:#b45309; }
  .ty.Equity { background:#f1e9fc; color:#6b21a8; } .ty.Revenue { background:#e6f6ef; color:#047857; } .ty.Expense { background:#fde8ef; color:#be185d; }
  .dot.Asset { background:#1d4ed8; } .dot.Liability { background:#b45309; } .dot.Equity { background:#6b21a8; } .dot.Revenue { background:#047857; } .dot.Expense { background:#be185d; }
  .ah-flags { display:flex; flex-wrap:wrap; gap:3px; white-space:normal; max-width:260px; }
  .ah-flags span { font-size:.66rem; font-weight:600; background:#eef0f5; color:#475569; border-radius:6px; padding:1px 6px; }
  .ah-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .ah-act form { margin:0; display:inline; }
  .ah-act .mz-btn { height:26px; }
  .ah-act .del { color:var(--bad) !important; border-color:#f3d3d3; } .ah-act .del:hover { background:var(--bad-soft); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Chart of accounts</h1>
          <p>{{ $groupCount }} groups · {{ $flat->where('classification', 'Normal')->count() }} posting accounts · each account takes its group's type</p>
        </div>
        <div class="mz-right">
          <a href="{{ url('account-heads/new') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New account</a>
        </div>
      </div>

      @if ($errors->any())<div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
      @if (session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if (session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if (session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif

      @if($issueCount)
        <div class="ah-warn">
          <i class="mdi mdi-alert-octagon-outline"></i>
          <div><b>{{ $issueCount }} {{ $issueCount === 1 ? 'account needs' : 'accounts need' }} attention</b> · an account whose type differs from its group's goes to the wrong section of the balance sheet and P&amp;L. Fix the group type or move the account.</div>
          <button type="button" id="ahOnlyBad">Show only these</button>
        </div>
      @endif

      <div class="ah-tiles">
        @foreach($types as $t)
          <button type="button" class="ah-tile" data-type="{{ $t }}">
            <span><i class="dot {{ $t }}"></i>{{ $t }}</span>
            <b>{{ $typeCount[$t] ?? 0 }}</b>
            <small>{{ $flat->where('classification', 'Group')->where('account_type', $t)->count() }} group(s)</small>
          </button>
        @endforeach
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ah-bar">
          <div class="ah-q"><i class="mdi mdi-magnify"></i><input type="text" id="ahQ" placeholder="Search code, name or flag…" autocomplete="off"></div>
          <button type="button" class="mz-btn" id="ahOpen">Expand all</button>
          <button type="button" class="mz-btn" id="ahShut">Collapse all</button>
          <span class="ah-cnt" id="ahCnt"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl ah-tbl" id="ahTable">
            <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Flags</th><th></th></tr></thead>
            <tbody>
              @forelse($accountHeads as $h)
                @php $isGroup = $h->classification === 'Group'; $kids = $h->children ?? collect(); @endphp
                @foreach(collect([$h])->merge($kids) as $a)
                  @php
                      $isKid = $a->id !== $h->id;
                      $flags = $flagsOf($a);
                      $issue = $issues[$a->id] ?? null;
                      $text = strtolower($a->Code . ' ' . $a->name . ' ' . $a->account_type . ' ' . implode(' ', $flags));
                  @endphp
                  <tr class="{{ $isKid ? 'kid' : ($a->classification === 'Group' ? 'grp' : '') }} {{ $issue ? 'bad' : '' }}"
                      data-id="{{ $a->id }}" data-parent="{{ $isKid ? $h->id : '' }}" data-type="{{ $a->account_type }}" data-text="{{ $text }}" data-bad="{{ $issue ? 1 : 0 }}">
                    <td class="ah-code">{{ $a->Code }}</td>
                    <td class="ah-name">
                      @if(!$isKid && $a->classification === 'Group' && $kids->count())<button type="button" class="ah-tog" data-tog="{{ $a->id }}" aria-label="Show or hide accounts"><i class="mdi mdi-chevron-down"></i></button>@endif
                      {{ $a->name }}
                      @if(!$isKid && $a->classification === 'Group')<span class="ah-kids">{{ $kids->count() }} account{{ $kids->count() === 1 ? '' : 's' }}</span>@endif
                      @if($issue)<span class="ah-issue"><i class="mdi mdi-alert-circle-outline"></i>{{ $issue }}</span>@endif
                    </td>
                    <td><span class="ty {{ $a->account_type }}">{{ $a->account_type }}</span></td>
                    <td>@if($flags)<span class="ah-flags">@foreach($flags as $f)<span>{{ $f }}</span>@endforeach</span>@endif</td>
                    <td>
                      <span class="ah-act">
                        <a class="mz-btn" href="{{ url('account-heads.edit', $a->id) }}">Edit</a>
                        <form action="{{ route('account-heads.destroy', $a->id) }}" method="POST" onsubmit="return confirm('Delete {{ addslashes($a->Code . ' ' . $a->name) }}?');">
                          @csrf
                          @method('DELETE')
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                          <button class="mz-btn del" title="Delete"><i class="mdi mdi-delete"></i></button>
                        </form>
                      </span>
                    </td>
                  </tr>
                @endforeach
              @empty
                <tr><td colspan="7" class="mz-empty">No accounts yet.</td></tr>
              @endforelse
              <tr id="ahNone" style="display:none"><td colspan="7" class="mz-empty">No account matches.</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#ahTable tbody tr[data-id]'));
  var shut = {}, type = '', onlyBad = false;
  var $ = function (id) { return document.getElementById(id); };
  function apply() {
    var q = $('ahQ').value.trim().toLowerCase(), filtering = !!(q || type || onlyBad);
    var hit = {};   // ids that match on their own
    rows.forEach(function (r) {
      hit[r.dataset.id] = (!q || r.dataset.text.indexOf(q) !== -1) && (!type || r.dataset.type === type) && (!onlyBad || r.dataset.bad === '1');
    });
    var shown = 0;
    rows.forEach(function (r) {
      var id = r.dataset.id, pid = r.dataset.parent, vis;
      if (!filtering) vis = !pid || !shut[pid];
      else if (pid) vis = hit[id];
      else vis = hit[id] || rows.some(function (k) { return k.dataset.parent === id && hit[k.dataset.id]; });
      r.style.display = vis ? '' : 'none';
      if (vis) shown++;
    });
    $('ahNone').style.display = shown ? 'none' : '';
    $('ahCnt').textContent = filtering ? shown + ' shown' : '';
    document.querySelectorAll('.ah-tog').forEach(function (b) { b.classList.toggle('shut', !filtering && !!shut[b.dataset.tog]); });
    document.querySelectorAll('.ah-tile').forEach(function (t) { t.classList.toggle('on', t.dataset.type === type); });
    var ob = $('ahOnlyBad'); if (ob) { ob.classList.toggle('on', onlyBad); ob.textContent = onlyBad ? 'Show all' : 'Show only these'; }
  }
  $('ahQ').addEventListener('input', apply);
  document.querySelectorAll('.ah-tile').forEach(function (t) { t.addEventListener('click', function () { type = type === t.dataset.type ? '' : t.dataset.type; apply(); }); });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-tog]'); if (b) { shut[b.dataset.tog] = !shut[b.dataset.tog]; apply(); } });
  $('ahOpen').addEventListener('click', function () { shut = {}; apply(); });
  $('ahShut').addEventListener('click', function () { document.querySelectorAll('[data-tog]').forEach(function (b) { shut[b.dataset.tog] = true; }); apply(); });
  if ($('ahOnlyBad')) $('ahOnlyBad').addEventListener('click', function () { onlyBad = !onlyBad; apply(); });
  apply();
})();
</script>
@endsection
