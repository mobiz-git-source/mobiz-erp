{{-- (2026-12-01) the company form (new + edit) in sections, two to four fields a row, instead of one long column.
     $s = the company (null when new). Field names are the same as before. --}}
@php
  $new = !$s;
  $v = fn ($k, $d = '') => old($k, $new ? $d : ($s->{$k} ?? $d));
  $img = function ($file, $useUrl = false) {
      if (!$file || $file === 'default.jpg') return null;
      return $useUrl ? url('/uploads/store/' . $file) : asset('uploads/store/' . $file);
  };
@endphp
<style>
  .cf { --line:#e6e8f0; --muted:#6b7280; --ink:#111827; --accent:#4f46e5; font-size:14px; }
  .cf *, .cf *::before, .cf *::after { box-sizing:border-box; }
  .cf-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:18px 22px; margin-bottom:14px; }
  .cf-hero h1 { margin:0; font-size:1.35rem; font-weight:800; color:#fff; } .cf-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .cf-hero a { background:rgba(255,255,255,.16); color:#fff; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; }
  .cf-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:14px; }
  .cf-card > h3 { margin:0; padding:13px 18px; border-bottom:1px solid var(--line); font-size:.95rem; font-weight:800; display:flex; align-items:center; gap:8px; }
  .cf-card > h3 i { color:var(--accent); font-size:1.1rem; }
  .cf-card > h3 small { font-weight:500; color:var(--muted); font-size:.78rem; }
  .cf-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px 16px; padding:14px 18px 16px; }
  .cf-grid .w2 { grid-column:span 2; } .cf-grid .w4 { grid-column:1 / -1; }
  @media (max-width:1100px) { .cf-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  @media (max-width:640px) { .cf-grid { grid-template-columns:1fr; } .cf-grid .w2 { grid-column:auto; } }
  .cf label.l { display:block; font-size:.76rem; font-weight:700; color:#374151; margin-bottom:4px; }
  .cf label.l.req:after { content:" *"; color:#dc2626; }
  .cf input[type=text], .cf input[type=email], .cf input[type=password], .cf input[type=date], .cf input[type=number], .cf select, .cf textarea {
      width:100%; height:38px; border:1px solid #dfe3ec; border-radius:9px; padding:0 11px; background:#fff; font-size:.88rem; color:var(--ink); }
  .cf textarea { height:auto; padding:9px 11px; line-height:1.45; font-family:inherit; }
  .cf input[readonly] { background:#f5f6fa; color:#6b7280; }
  .cf input:focus, .cf select:focus, .cf textarea:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  .cf .hint { font-size:.74rem; color:var(--muted); margin-top:3px; }
  .cf-file { border:1px dashed #cfd5e3; border-radius:12px; padding:10px; display:flex; gap:10px; align-items:center; background:#fafbff; min-height:84px; }
  .cf-file img { width:62px; height:62px; object-fit:contain; border-radius:8px; background:#fff; border:1px solid var(--line); flex:none; }
  .cf-file .ph { width:62px; height:62px; border-radius:8px; background:#eef0f6; display:flex; align-items:center; justify-content:center; color:#9ca3af; flex:none; font-size:1.4rem; }
  .cf-file input { font-size:.78rem; max-width:100%; }
  .cf-file b { display:block; font-size:.78rem; margin-bottom:4px; }
  .cf-members { display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:4px 14px; margin-top:8px; font-size:.84rem; }
  .cf-bar { position:sticky; bottom:0; z-index:5; display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; background:rgba(255,255,255,.96); border:1px solid var(--line); border-radius:14px; box-shadow:0 -6px 18px rgba(17,24,39,.06); }
  .cf-btn { border:1px solid #dfe3ec; background:#fff; border-radius:10px; height:40px; padding:0 18px; font-weight:700; color:#374151; display:inline-flex; align-items:center; gap:6px; text-decoration:none; cursor:pointer; }
  .cf-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff; }
</style>

<div class="cf">
  <div class="cf-hero">
    <div><h1>{{ $new ? 'New company' : 'Edit · ' . $s->name }}</h1><p>{{ $new ? 'Create the company and its admin login; then set up its Menu, Setup and app icons' : '#' . $s->id . ' · ' . $s->code }}</p></div>
    <a href="{{ route('admin.store.index') }}"><i class="mdi mdi-arrow-left"></i> Companies</a>
  </div>

  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  <form action="{{ $new ? route('admin.store.store') : route('admin.store.update', $s->id) }}" method="post" enctype="multipart/form-data">
    @csrf
    @unless($new) @method('PUT') @endunless

    <div class="cf-card">
      <h3><i class="mdi mdi-domain"></i> Company</h3>
      <div class="cf-grid">
        <div><label class="l req">Code</label><input type="text" name="code" value="{{ $new ? $code : $s->code }}" readonly></div>
        <div class="w2"><label class="l req">Name</label><input type="text" name="name" value="{{ $v('name') }}" placeholder="Company name" required></div>
        <div><label class="l">Name (Arabic)</label><input type="text" name="name_ar" value="{{ $v('name_ar') }}" dir="rtl" placeholder="الاسم"></div>
        <div class="w2"><label class="l req">Display name</label><input type="text" name="display_store_name" value="{{ $v('display_store_name') }}" required><div class="hint">Shown in the ERP header</div></div>
        <div><label class="l req">Company type</label>
          <select name="comapny_id">@foreach($company as $c)<option value="{{ $c->id }}" @selected((string) $v('comapny_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="l req">Status</label>
          <select name="status"><option value="1" @selected((string) $v('status', '1') === '1')>Active</option><option value="0" @selected((string) $v('status', '1') === '0')>Deactive</option></select></div>
      </div>
    </div>

    <div class="cf-card">
      <h3><i class="mdi mdi-card-account-phone"></i> Contact &amp; address</h3>
      <div class="cf-grid">
        <div class="w2"><label class="l req">Email</label><input type="{{ $new ? 'email' : 'text' }}" name="email" value="{{ $v('email') }}" placeholder="info@company.com" {{ $new ? 'required' : '' }}></div>
        <div><label class="l req">Contact no</label><input type="text" name="contact_number" value="{{ $v('contact_number') }}" {{ $new ? 'required' : '' }}></div>
        <div><label class="l req">Fax</label><input type="text" name="fax" value="{{ $v('fax') }}" {{ $new ? 'required' : '' }}></div>
        <div><label class="l">WhatsApp no</label><input type="text" name="whatsapp_number" value="{{ $v('whatsapp_number') }}"></div>
        <div><label class="l">TRN</label><input type="text" name="trn" value="{{ $v('trn') }}"></div>
        {{-- (2026-12-07) country and emirate from Mobiz's list (erpadmin > Countries & emirates); the emirate list follows the country --}}
        @php
          $countries = $countries ?? collect();
          $curCo = trim((string) $v('country'));
          $norm = fn ($x) => mb_strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $x));
          $curCoRow = $countries->first(fn ($c) => $norm($c->name) === $norm($curCo));
          $curEm = (string) $v('emirate');
          $curEmName = ($curEm !== '' && !$province->contains('id', (int) $curEm)) ? \Illuminate\Support\Facades\DB::table('province')->where('id', (int) $curEm)->value('name') : null;
        @endphp
        <div><label class="l">Country</label>
          <select name="country" id="cfCountry">
            <option value="">—</option>
            @if($curCo !== '' && !$curCoRow)<option value="{{ $curCo }}" selected>{{ $curCo }} (as saved)</option>@endif
            @foreach($countries as $co)<option value="{{ $co->name }}" data-id="{{ $co->id }}" @selected($curCoRow && $curCoRow->id === $co->id)>{{ $co->name }}</option>@endforeach
          </select>
          @if($countries->isEmpty())<div class="hint">Add countries in <a href="{{ route('admin.country.index') }}">Countries &amp; emirates</a></div>@endif
        </div>
        <div><label class="l req">Province</label>
          <select name="emirate" id="cfEmirate">
            @if($curEmName)<option value="{{ $curEm }}" data-c="" selected>{{ $curEmName }} (old list)</option>@endif
            @foreach($province as $p)<option value="{{ $p->id }}" data-c="{{ $p->country_id }}" @selected($curEm === (string) $p->id)>{{ $p->name }}</option>@endforeach
          </select></div>
        <script>
          (function () {
            var co = document.getElementById('cfCountry'), em = document.getElementById('cfEmirate');
            if (!co || !em) return;
            var sync = function () {
              var cid = (co.options[co.selectedIndex] || {}).dataset ? co.options[co.selectedIndex].dataset.id : '';
              var firstOk = null;
              Array.prototype.forEach.call(em.options, function (o) {
                var ok = !cid || !o.dataset.c || o.dataset.c === cid;
                o.hidden = !ok; o.disabled = !ok;
                if (ok && !firstOk) firstOk = o;
              });
              if (em.selectedOptions[0] && em.selectedOptions[0].disabled && firstOk) firstOk.selected = true;
            };
            co.addEventListener('change', sync); sync();
          })();
        </script>
        <div class="w4"><label class="l">Address</label><textarea name="address" rows="3">{{ $v('address') }}</textarea><div class="hint">Printed on invoices and reports, as typed (line breaks kept)</div></div>
      </div>
    </div>

    <div class="cf-card">
      <h3><i class="mdi mdi-account-key"></i> Admin login &amp; subscription</h3>
      <div class="cf-grid">
        <div class="w2"><label class="l req">Admin username</label><input type="{{ $new ? 'email' : 'text' }}" name="username" id="username" value="{{ $v('username') }}" placeholder="admin@company.com" autocomplete="off" {{ $new ? 'required' : '' }}><div class="hint">Used to log in to the ERP</div></div>
        @if($new)
          <div class="w2"><label class="l req">Password</label><input type="password" name="password" id="password" minlength="8" autocomplete="new-password" required placeholder="At least 8 characters"></div>
        @endif
        <div><label class="l req">No of users</label><input type="number" min="1" name="no_of_users" value="{{ $v('no_of_users') }}" {{ $new ? 'required' : '' }}></div>
        <div><label class="l req">Subscription end date</label><input type="date" name="suscription_end_date" value="{{ $v('suscription_end_date') }}" {{ $new ? 'required' : '' }}></div>
        <div><label class="l">Allow access</label>
          <select name="allow_access"><option value="Yes" @selected($v('allow_access', 'Yes') === 'Yes')>Yes</option><option value="No" @selected($v('allow_access', 'Yes') === 'No')>No</option></select></div>
        {{-- (2026-12-09) per-company options --}}
        <div><label class="l">Mobile app</label>
          <select name="app_allowed"><option value="1" @selected((string) $v('app_allowed', '1') !== '0')>Allowed</option><option value="0" @selected((string) $v('app_allowed', '1') === '0')>Not allowed</option></select>
          <div class="hint">Not allowed: users are web users only and nobody of this company can sign in to the app</div></div>
        <div><label class="l">AI assistant</label>
          <select name="ai_assistant"><option value="0" @selected((string) $v('ai_assistant', '0') !== '1')>Off</option><option value="1" @selected((string) $v('ai_assistant', '0') === '1')>On</option></select>
          <div class="hint">The help assistant button for all users of this company</div></div>
        <div class="w4"><label class="l">Alert note (optional)</label><textarea name="description" rows="2" placeholder="Extra line under the subscription alert, e.g. bank details for renewal">{{ $v('description') }}</textarea><div class="hint">The subscription alert itself is automatic: shown at login from 7 days before the subscription end date, with that date. After the end date users get in only when Allow access is Yes.</div></div>
      </div>
    </div>

    <div class="cf-card">
      <h3><i class="mdi mdi-printer"></i> Documents &amp; logos <small>invoice heading, footer and images</small></h3>
      <div class="cf-grid">
        @unless($new)
          <div class="w2"><label class="l">Invoice heading</label><input type="text" name="invoice_heading" value="{{ $v('invoice_heading') }}"></div>
          <div class="w2"><label class="l">Invoice company name</label><input type="text" name="invoice_company_name" value="{{ $v('invoice_company_name') }}"><div class="hint">Name printed on documents (if different from the company name)</div></div>
        @endunless
        <div class="w4"><label class="l">Invoice footer</label><textarea name="invoice_footer" rows="4">{{ $v('invoice_footer') }}</textarea></div>
        @foreach([['image', 'Logo', $new ? null : $img($s->logo, true)], ['watermark_logo', 'Watermark logo', $new ? null : $img($s->watermark_logo)], ['login_page_logo', 'Login page logo', $new ? null : $img($s->login_page_logo)], ['qr', 'QR code', $new ? null : $img($s->qr)]] as [$field, $label, $src])
          <div><div class="cf-file">
            @if($src)<img src="{{ $src }}" alt="{{ $label }}" data-prev="{{ $field }}">@else<span class="ph" data-prev="{{ $field }}"><i class="mdi mdi-image-outline"></i></span>@endif
            <div><b>{{ $label }}</b><input type="file" name="{{ $field }}" accept="image/*" data-file="{{ $field }}"></div>
          </div></div>
        @endforeach
      </div>
    </div>

    @if($new || \Illuminate\Support\Facades\Schema::hasColumn('store', 'is_group'))
    <div class="cf-card">
      <h3><i class="mdi mdi-sitemap"></i> Group company</h3>
      <div class="cf-grid"><div class="w4">
        @if(!$new && ($memberOf ?? null))
          <div class="hint" style="font-size:.86rem">Member of the group <b>{{ $memberOf }}</b> (change it on that group's page).</div>
        @else
          @unless($new)<input type="hidden" name="group_section" value="1">@endunless
          <label style="font-weight:600"><input type="checkbox" name="is_group" id="is_group" value="1" @checked(old('is_group', $new ? 0 : ($s->is_group ?? 0)))> This company is a group (it sees and funds the member companies)</label>
          <div id="groupMembers" style="{{ old('is_group', $new ? 0 : ($s->is_group ?? 0)) ? '' : 'display:none' }}">
            <div class="cf-members">
              @foreach(($groupCandidates ?? collect()) as $gc)
                <label><input type="checkbox" name="members[]" value="{{ $gc->id }}" @checked(in_array($gc->id, (array) old('members', $new ? [] : ($groupMembers ?? []))))> {{ $gc->id }} · {{ $gc->name }}{{ isset($gc->status) && (int) $gc->status !== 1 ? ' (inactive)' : '' }}</label>
              @endforeach
            </div>
            @if(($groupCandidates ?? collect())->isEmpty())<div class="hint">No company is free to join a group (each company can be in one group only).</div>@endif
          </div>
        @endif
      </div></div>
    </div>
    @endif

    <div class="cf-bar">
      <a href="{{ route('admin.store.index') }}" class="cf-btn">Cancel</a>
      <button type="submit" class="cf-btn pri"><i class="mdi mdi-content-save"></i> {{ $new ? 'Create company' : 'Save changes' }}</button>
    </div>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var g = document.getElementById('is_group');
  if (g) g.addEventListener('change', function () { document.getElementById('groupMembers').style.display = g.checked ? '' : 'none'; });
  @if($new)
  // clear what the browser auto-filled, but never what was typed before a failed save
  if (!@json(old('username'))) { var u = document.getElementById('username'); if (u) u.value = ''; }
  var pw = document.getElementById('password'); if (pw) pw.value = '';
  @endif
  // preview a chosen image straight away
  document.querySelectorAll('input[data-file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0], box = document.querySelector('[data-prev="' + inp.dataset.file + '"]');
      if (!f || !box) return;
      var im = document.createElement('img'); im.dataset.prev = inp.dataset.file; im.alt = '';
      im.src = URL.createObjectURL(f); box.replaceWith(im);
    });
  });
});
</script>
