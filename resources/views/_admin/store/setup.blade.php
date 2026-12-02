@extends('admin::layouts.layout')
@section('content')
{{-- (2026-12-01) One Setup page per company: 1. Company settings (was the separate Settings page), 2. System setup keys -
     a key is picked from the list (keys the ERP reads, and keys already set for any company), so no mistyped keys --}}
@php
  $set = $settings;
  $accName = $accounts->mapWithKeys(fn ($a) => [$a->id => trim(($a->Code ?? '') . ' - ' . $a->name, ' -')]);
  $have = $systemSetups->keyBy('key');
  $showVal = function ($s) use ($accName) {
      return match ($s->value_type) {
          'account' => $accName[$s->account_id] ?? ($s->account_id ? '#' . $s->account_id : '—'),
          'flag' => strtoupper((string) $s->flag_value),
          'number' => $s->number_value,
          default => (string) $s->string_value,
      };
  };
  $haveJs = $systemSetups->keyBy('key')->map(fn ($s) => ['type' => $s->value_type, 'acc' => $s->account_id, 'flag' => $s->flag_value, 'num' => $s->number_value, 'str' => $s->string_value, 'desc' => $s->description]);
  $erpMissing = collect($catalog)->filter(fn ($c, $k) => $c['source'] === 'ERP' && !isset($have[$k]));
@endphp
<style>
  .su *, .su *::before, .su *::after { box-sizing:border-box; }
  .su { --line:#e6e8f0; --muted:#6b7280; --ink:#111827; --accent:#4f46e5; font-size:14px; }
  .su-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:18px 22px; margin-bottom:14px; }
  .su-hero h1 { margin:0; font-size:1.35rem; font-weight:800; color:#fff; } .su-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .su-hero a { background:rgba(255,255,255,.16); color:#fff; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; }
  .su-tabs { display:flex; gap:6px; margin-bottom:12px; }
  .su-tabs a { border:1px solid var(--line); background:#fff; border-radius:999px; padding:7px 16px; font-weight:700; color:#374151; text-decoration:none; }
  .su-tabs a.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .su-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:14px; overflow:hidden; }
  .su-card-h { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:14px 18px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .su-card-h h3 { margin:0; font-size:1rem; font-weight:800; } .su-card-h small { color:var(--muted); }
  .su-grp { padding:12px 18px 4px; }
  .su-grp h4 { margin:0 0 10px; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
  .su-fields { display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:10px 14px; margin-bottom:10px; }
  .su-fields label { display:block; font-size:.76rem; font-weight:600; color:#374151; margin-bottom:3px; }
  .su select, .su input[type=text], .su input[type=number], .su textarea { width:100%; height:36px; border:1px solid #dfe3ec; border-radius:9px; padding:0 10px; background:#fff; font-size:.86rem; color:var(--ink); }
  .su textarea { height:auto; padding:8px 10px; }
  .su select:focus, .su input:focus, .su textarea:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  .su-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid var(--line); background:#fafbff; }
  .su-btn { border:1px solid #dfe3ec; background:#fff; border-radius:9px; height:36px; padding:0 16px; font-weight:700; color:#374151; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
  .su-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff; }
  .su-btn.sm { height:28px; padding:0 10px; font-size:.75rem; font-weight:600; }
  .su-btn.del { color:#b91c1c; }
  .su-t { width:100%; border-collapse:collapse; }
  .su-t th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); padding:9px 12px; border-bottom:1px solid var(--line); text-align:left; }
  .su-t td { padding:9px 12px; border-bottom:1px solid #f2f3f7; vertical-align:middle; }
  .su-t tr:hover td { background:#fafbff; }
  .su-pill { display:inline-block; border-radius:20px; padding:1px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; background:#eef0f6; color:#475569; }
  .su-pill.yes { background:#e7f8ef; color:#047857; } .su-pill.no { background:#fdecec; color:#b91c1c; }
  .su-sub { font-size:.76rem; color:var(--muted); }
  .su-form { display:grid; grid-template-columns:2fr 1.4fr 3fr; gap:12px; padding:14px 18px; align-items:end; background:#fafbff; border-bottom:1px solid var(--line); }
  .su-form .full { grid-column:1 / -1; }
  .su-form label { display:block; font-size:.76rem; font-weight:600; color:#374151; margin-bottom:3px; }
  .su-hint { font-size:.76rem; color:var(--muted); margin-top:4px; min-height:1em; }
  .su-missing { padding:10px 18px; font-size:.8rem; color:#92400e; background:#fffbeb; border-bottom:1px solid #fde68a; }
  .su-missing a { color:#92400e; font-weight:700; }
  @media (max-width:900px) { .su-form { grid-template-columns:1fr; } }
</style>
<div class="main-panel">
  <div class="content-wrapper su">
    <div class="su-hero">
      <div><h1>Setup · {{ $store->name }}</h1><p>#{{ $store->id }} · {{ $store->code }} · company settings and system setup keys</p></div>
      <a href="{{ route('admin.store.index') }}"><i class="mdi mdi-arrow-left"></i> Companies</a>
    </div>
    @if($m = Session::get('success'))<div class="alert alert-success">{{ $m }}</div>@endif
    @if($m = Session::get('error'))<div class="alert alert-danger">{{ $m }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="su-tabs"><a href="#settings" data-tab="settings" class="on">1 · Company settings</a><a href="#keys" data-tab="keys">2 · System setup keys ({{ $systemSetups->count() }})</a></div>

    {{-- 1. company settings (store_settings) --}}
    <form class="su-card" id="settings" action="{{ route('admin.store.settings') }}" method="post">
      @csrf
      <input type="hidden" name="store_id" value="{{ $store->id }}">
      <div class="su-card-h"><h3>Company settings</h3><small>{{ $set ? 'Last saved ' . optional($set->updated_at)->format('d-M-Y H:i') : 'Not saved yet: the first choice of each is used' }}</small></div>
      @foreach($settingFields as $group => $fields)
        <div class="su-grp">
          <h4>{{ $group }}</h4>
          <div class="su-fields">
            @foreach($fields as $name => [$label, $opts])
              @php $cur = $set->{$name} ?? null; if ($name === 'inventory_required') $cur = ($cur ?? 'No') === 'Yes' ? 'Yes' : 'No'; @endphp
              <div><label>{{ $label }}</label>
                <select name="{{ $name }}">
                  @foreach($opts as $v => $t)<option value="{{ $v }}" {{ (string) $cur === (string) $v ? 'selected' : '' }}>{{ $t }}</option>@endforeach
                </select></div>
            @endforeach
          </div>
        </div>
      @endforeach
      <div class="su-foot"><button class="su-btn pri" type="submit"><i class="mdi mdi-content-save"></i> Save company settings</button></div>
    </form>

    {{-- 2. system setup keys --}}
    <div class="su-card" id="keys" style="display:none">
      <div class="su-card-h"><h3>System setup keys</h3><small>pick a key from the list · its type and description are filled in</small></div>
      @if($erpMissing->count())
        <div class="su-missing"><b>Not set for this company</b> (the ERP uses its default):
          @foreach($erpMissing as $k => $c)<a href="#" class="su-pick" data-key="{{ $k }}">{{ $k }}</a>{{ !$loop->last ? ', ' : '' }}@endforeach
        </div>
      @endif
      <form action="{{ route('admin.store.setup.update') }}" method="POST" class="su-form" id="suForm">
        @csrf
        <input type="hidden" name="store_id" value="{{ $store->id }}">
        <input type="hidden" name="value_type" id="suType">
        <div>
          <label>Key <span class="text-danger">*</span></label>
          <select id="suKey" name="key" required>
            <option value="">Choose a key…</option>
            <optgroup label="Used by the ERP">
              @foreach($catalog as $k => $c)@if($c['source'] === 'ERP')<option value="{{ $k }}">{{ $k }}{{ isset($have[$k]) ? '  ✓' : '' }}</option>@endif @endforeach
            </optgroup>
            <optgroup label="Set for other companies (app / older features)">
              @foreach($catalog as $k => $c)@if($c['source'] !== 'ERP')<option value="{{ $k }}">{{ $k }}{{ isset($have[$k]) ? '  ✓' : '' }}</option>@endif @endforeach
            </optgroup>
          </select>
          <input type="text" id="suNewKey" placeholder="new_key_name" style="display:none;margin-top:6px" pattern="[A-Za-z][A-Za-z0-9_]*">
          <label style="margin-top:6px;font-weight:500;color:var(--muted)"><input type="checkbox" name="new_key" value="1" id="suNew"> New key (only when the app needs one not in the list)</label>
        </div>
        <div>
          <label>Value</label>
          <div id="suV_account" class="suV" style="display:none"><select name="account_id" id="suAcc"><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $accName[$a->id] }}</option>@endforeach</select></div>
          <div id="suV_flag" class="suV" style="display:none"><select name="flag_value" id="suFlag"><option value="yes">Yes</option><option value="no">No</option></select></div>
          <div id="suV_number" class="suV" style="display:none"><input type="number" step="any" name="number_value" id="suNum"></div>
          <div id="suV_string" class="suV" style="display:none"><input type="text" name="string_value" id="suStr"><select id="suStrOpt" style="display:none"></select></div>
          <div id="suV_type" style="display:none;margin-top:6px"><select id="suTypePick"><option value="flag">Flag (yes / no)</option><option value="account">Account</option><option value="number">Number</option><option value="string">Text</option></select></div>
          <div class="su-hint" id="suTypeHint"></div>
        </div>
        <div>
          <label>Description</label>
          <input type="text" name="description" id="suDesc" placeholder="What this setting does">
        </div>
        <div class="full" style="display:flex;justify-content:space-between;align-items:center;gap:8px">
          <span class="su-hint" id="suNow"></span>
          <span><button type="button" class="su-btn" id="suClear">Clear</button> <button class="su-btn pri" type="submit"><i class="mdi mdi-content-save"></i> Save key</button></span>
        </div>
      </form>
      <div class="table-responsive">
        <table class="su-t">
          <thead><tr><th>Key</th><th>Type</th><th>Value</th><th>Description</th><th>Updated</th><th></th></tr></thead>
          <tbody>
          @forelse($systemSetups as $s)
            <tr>
              <td><b>{{ $s->key }}</b>@if(!isset($catalog[$s->key]) || $catalog[$s->key]['source'] !== 'ERP')<div class="su-sub">app / older feature</div>@endif</td>
              <td><span class="su-pill">{{ $s->value_type }}</span></td>
              <td>@if($s->value_type === 'flag')<span class="su-pill {{ $s->flag_value === 'yes' ? 'yes' : 'no' }}">{{ strtoupper((string) $s->flag_value) }}</span>@else{{ $showVal($s) }}@endif</td>
              <td class="su-sub">{{ $s->description }}</td>
              <td class="su-sub">{{ optional($s->updated_at ?? $s->created_at)->format('d-M-Y') }}</td>
              <td style="white-space:nowrap">
                <button type="button" class="su-btn sm su-edit" data-key="{{ $s->key }}" data-type="{{ $s->value_type }}" data-acc="{{ $s->account_id }}" data-flag="{{ $s->flag_value }}" data-num="{{ $s->number_value }}" data-str="{{ $s->string_value }}" data-desc="{{ $s->description }}"><i class="mdi mdi-pencil"></i> Edit</button>
                <form action="{{ route('admin.store.setup.delete', $s->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete {{ $s->key }} for this company? The ERP then uses its default.')">
                  @csrf @method('DELETE')
                  <button type="submit" class="su-btn sm del"><i class="mdi mdi-delete"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted p-4">No keys set for this company: the ERP uses its defaults.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var CAT = @json($catalog), HAVE = @json($haveJs);
  var $ = window.jQuery;
  // tabs (also from the address: #settings / #keys)
  function tab(t) {
    document.getElementById('settings').style.display = t === 'settings' ? '' : 'none';
    document.getElementById('keys').style.display = t === 'keys' ? '' : 'none';
    document.querySelectorAll('.su-tabs a').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === t); });
  }
  document.querySelectorAll('.su-tabs a').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); history.replaceState(null, '', '#' + a.dataset.tab); tab(a.dataset.tab); }); });
  tab(location.hash === '#keys' ? 'keys' : 'settings');

  var key = document.getElementById('suKey'), type = document.getElementById('suType'), desc = document.getElementById('suDesc'),
      hint = document.getElementById('suTypeHint'), now = document.getElementById('suNow'), isNew = document.getElementById('suNew'),
      newKey = document.getElementById('suNewKey'), typePick = document.getElementById('suTypePick'),
      str = document.getElementById('suStr'), strOpt = document.getElementById('suStrOpt');
  if ($ && $.fn.select2) { $('#suKey').select2({ width: '100%', placeholder: 'Choose a key…' }); $('#suAcc').select2({ width: '100%' }); }

  function showType(t, opts) {
    type.value = t || '';
    document.querySelectorAll('.suV').forEach(function (d) { d.style.display = 'none'; });
    if (t) document.getElementById('suV_' + t).style.display = '';
    // fixed choices for a text key (e.g. classic / modern)
    if (t === 'string' && opts) {
      strOpt.innerHTML = Object.keys(opts).map(function (v) { return '<option value="' + v + '">' + opts[v] + '</option>'; }).join('');
      strOpt.style.display = ''; str.style.display = 'none';
      strOpt.onchange = function () { str.value = strOpt.value; };
    } else { strOpt.style.display = 'none'; str.style.display = ''; strOpt.onchange = null; }
  }
  function fill(k) {
    var c = CAT[k], h = HAVE[k];
    if (!c) { showType('', null); hint.textContent = ''; now.textContent = ''; return; }
    showType(c.type, c.options);
    hint.textContent = (c.type ? c.type.charAt(0).toUpperCase() + c.type.slice(1) : '') + (c['default'] !== null && c['default'] !== undefined ? ' · default when not set: ' + c['default'] : '');
    desc.value = (h && h.desc) || c.description || '';
    var v = h || {};
    if (c.type === 'account') { if ($ && $.fn.select2) $('#suAcc').val(v.acc || '').trigger('change'); else document.getElementById('suAcc').value = v.acc || ''; }
    if (c.type === 'flag') document.getElementById('suFlag').value = v.flag || c['default'] || 'yes';
    if (c.type === 'number') document.getElementById('suNum').value = v.num || '';
    if (c.type === 'string') { str.value = v.str || c['default'] || ''; if (c.options) { strOpt.value = str.value; str.value = strOpt.value; } }
    now.textContent = h ? 'This company has ' + k + ' set: saving changes it.' : 'Not set for this company yet: saving adds it.';
  }
  if ($ && $.fn.select2) $('#suKey').on('change', function () { fill(this.value); }); else key.addEventListener('change', function () { fill(key.value); });

  // a new key: typed name and chosen type (only when ticked)
  isNew.addEventListener('change', function () {
    var on = isNew.checked;
    newKey.style.display = on ? '' : 'none'; document.getElementById('suV_type').style.display = on ? '' : 'none';
    if ($ && $.fn.select2) $('#suKey').next('.select2').toggle(!on); else key.style.display = on ? 'none' : '';
    key.required = !on; newKey.required = on;
    if (on) { showType(typePick.value, null); hint.textContent = 'New key: check the name with the app developer.'; desc.value = ''; now.textContent = ''; }
    else fill(key.value);
  });
  typePick.addEventListener('change', function () { showType(typePick.value, null); });
  document.getElementById('suForm').addEventListener('submit', function (e) {
    if (isNew.checked) {
      if (!/^[A-Za-z][A-Za-z0-9_]*$/.test(newKey.value)) { e.preventDefault(); alert('A key is letters, digits and _ only.'); return; }
      if (CAT[newKey.value]) { isNew.checked = false; }
      var o = document.createElement('option'); o.value = newKey.value; o.selected = true; key.appendChild(o); key.value = newKey.value;
      type.value = typePick.value;
    }
    if (!type.value) { e.preventDefault(); alert('Choose a key first.'); }
  });
  function pick(k) {
    if (isNew.checked) { isNew.checked = false; isNew.dispatchEvent(new Event('change')); }
    if ($ && $.fn.select2) $('#suKey').val(k).trigger('change'); else { key.value = k; fill(k); }
    document.getElementById('suForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  document.querySelectorAll('.su-edit').forEach(function (b) { b.addEventListener('click', function () { pick(b.dataset.key); }); });
  document.querySelectorAll('.su-pick').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); pick(a.dataset.key); }); });
  document.getElementById('suClear').addEventListener('click', function () { pick(''); desc.value = ''; });
})();
</script>
@endsection
