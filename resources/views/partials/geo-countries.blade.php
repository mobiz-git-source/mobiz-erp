{{-- (2026-12-07) Countries with their emirates / provinces (a province lives under its country: no page of its own).
     Shared by the ERP (the company's own lists) and erpadmin (Mobiz's own list for company addresses).
     Needs: $countries (App\Support\GeoLists::countries), $r = ['add' => fn($countryId), 'rename' => fn($id), 'delete' => fn($id),
     'newCountry' => url|null, 'editCountry' => fn($id)|null, 'deleteCountry' => fn($id)|null], $erp (bool), $open (country id or null) --}}
<style>
  .gx { --line:#e6e8f0; --muted:#6b7280; --ink:#111827; --acc:var(--mz-accent, #4f46e5); font-size:14px; color:var(--ink); }
  .gx-bar { display:flex; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .gx-bar input { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; min-width:260px; }
  .gx-bar .gx-n { margin-left:auto; color:var(--muted); font-size:.8rem; }
  .gx-c { border-bottom:1px solid var(--line); }
  .gx-c:last-child { border-bottom:0; }
  .gx-h { display:grid; grid-template-columns:minmax(160px,1.4fr) 90px 110px 90px minmax(200px,2.4fr) 70px auto; gap:10px; align-items:center; padding:10px 14px; cursor:pointer; }
  .gx-h:hover { background:#fafbff; }
  .gx-c.on .gx-h { background:#f5f6ff; }
  .gx-h .nm { font-weight:700; } .gx-h .nm small { display:block; font-weight:500; color:var(--muted); font-size:.74rem; }
  .gx-h .mu { color:var(--muted); font-size:.8rem; }
  .gx-chip { display:inline-block; font-size:.72rem; font-weight:600; background:#eef2ff; color:#3730a3; border-radius:999px; padding:2px 9px; margin:2px 3px 2px 0; }
  .gx-chip.off { background:#f1f5f9; color:#94a3b8; text-decoration:line-through; }
  .gx-pill { font-size:.68rem; font-weight:700; border-radius:999px; padding:2px 8px; }
  .gx-pill.def { background:#dcfce7; color:#166534; } .gx-pill.off { background:#fee2e2; color:#991b1b; }
  .gx-act { display:flex; gap:6px; justify-content:flex-end; }
  .gx-act a, .gx-act button, .gx-btn { border:1px solid var(--line); background:#fff; border-radius:8px; height:30px; padding:0 10px; font-size:.76rem; font-weight:700; color:#374151; cursor:pointer; display:inline-flex; align-items:center; gap:4px; text-decoration:none; }
  .gx-act a:hover, .gx-btn:hover { border-color:#c7cbf5; color:var(--acc); }
  .gx-btn.pri { background:var(--acc); border-color:var(--acc); color:#fff; }
  .gx-btn.del { color:#b91c1c; } .gx-btn:disabled { opacity:.4; cursor:not-allowed; }
  .gx-body { display:none; padding:4px 14px 14px 30px; background:#fbfbfe; }
  .gx-c.on .gx-body { display:block; }
  .gx-p { display:grid; grid-template-columns:minmax(180px,320px) 90px 130px auto; gap:8px; align-items:center; padding:6px 0; border-bottom:1px dashed #eceef4; }
  .gx-p input[type=text] { height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 10px; width:100%; }
  .gx-p label { margin:0; font-size:.78rem; color:#4b5563; display:inline-flex; gap:5px; align-items:center; }
  .gx-p .mu { color:var(--muted); font-size:.76rem; }
  .gx-add { display:flex; gap:8px; align-items:center; padding-top:10px; }
  .gx-add input { height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 10px; width:280px; }
  .gx-empty { padding:30px; text-align:center; color:var(--muted); }
  .gx-hd { display:grid; grid-template-columns:minmax(160px,1.4fr) 90px 110px 90px minmax(200px,2.4fr) 70px auto; gap:10px; padding:8px 14px; background:#f8fafc; border-bottom:1px solid var(--line);
    font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); }
  @media (max-width: 900px) { .gx-h, .gx-hd { grid-template-columns:1fr auto; } .gx-h > :nth-child(n+2):not(:last-child), .gx-hd > :nth-child(n+2):not(:last-child) { display:none; } .gx-p { grid-template-columns:1fr auto; } }
</style>

<div class="gx">
  <div class="gx-bar">
    <input type="search" id="gxQ" placeholder="Find a country or emirate / province…" autocomplete="off">
    @if(!empty($r['newCountry']))<a class="gx-btn pri" href="{{ $r['newCountry'] }}"><i class="mdi mdi-plus"></i> New country</a>@endif
    <span class="gx-n">{{ $countries->where('id', '>', 0)->count() }} countries · {{ $countries->sum(fn ($c) => $c->provinces->count()) }} emirates / provinces</span>
  </div>
  <div class="gx-hd"><span>Country</span><span>ISO</span><span>{{ $erp ? 'Phone digits' : '' }}</span><span>Status</span><span>Emirates / provinces</span><span>Used</span><span></span></div>
  @forelse($countries as $c)
    <div class="gx-c {{ (string) $open === (string) $c->id ? 'on' : '' }}" data-q="{{ mb_strtolower($c->name . ' ' . $c->provinces->pluck('name')->implode(' ')) }}">
      <div class="gx-h" data-toggle-c>
        <span class="nm">{{ $c->name }}@if(!empty($c->is_default)) <span class="gx-pill def">default</span>@endif</span>
        <span class="mu">{{ $c->iso_code ?? '' }}</span>
        <span class="mu">{{ $erp ? ($c->phone_digits ?? '') : '' }}</span>
        <span>@if((int) ($c->status ?? 1) === 0)<span class="gx-pill off">off</span>@else<span class="mu">active</span>@endif</span>
        <span>@forelse($c->provinces->take(8) as $p)<span class="gx-chip {{ (int) $p->status === 0 ? 'off' : '' }}">{{ $p->name }}</span>@empty<span class="mu">none — click to add</span>@endforelse
          @if($c->provinces->count() > 8)<span class="mu">+{{ $c->provinces->count() - 8 }} more</span>@endif</span>
        <span class="mu" title="{{ $erp ? 'customers / suppliers' : 'companies' }}">{{ $c->used ?: '' }}</span>
        <span class="gx-act" onclick="event.stopPropagation()">
          @if($c->id && !empty($r['editCountry']))<a href="{{ $r['editCountry']($c->id) }}" title="Edit the country"><i class="mdi mdi-pencil-outline"></i></a>@endif
          @if($c->id && !empty($r['deleteCountry']))
            <form method="post" action="{{ $r['deleteCountry']($c->id) }}" onsubmit="return confirm('Delete {{ addslashes($c->name) }}?')" style="margin:0">@csrf @method('DELETE')
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
              <button type="submit" class="gx-btn del" title="{{ $c->used || $c->provinces->count() ? 'In use or has emirates / provinces' : 'Delete' }}" {{ $c->used || $c->provinces->count() ? 'disabled' : '' }}><i class="mdi mdi-delete-outline"></i></button></form>
          @endif
        </span>
      </div>
      <div class="gx-body">
        @foreach($c->provinces as $p)
          <form class="gx-p" method="post" action="{{ $r['rename']($p->id) }}">@csrf
            <input type="text" name="name" value="{{ $p->name }}" maxlength="100" required>
            <label><input type="checkbox" name="status" value="1" {{ (int) $p->status === 1 ? 'checked' : '' }}> active</label>
            <span class="mu" title="{{ $erp ? 'customers / suppliers' : 'companies' }}">{{ $p->used ? 'used by ' . $p->used : 'not used' }}</span>
            <span style="display:flex;gap:6px">
              <button type="submit" class="gx-btn">Save</button>
              <button type="submit" class="gx-btn del" formaction="{{ $r['delete']($p->id) }}" @if($p->used) disabled title="In use: switch it off instead" @endif onclick="return confirm('Delete {{ addslashes($p->name) }}?')"><i class="mdi mdi-delete-outline"></i></button>
            </span>
          </form>
        @endforeach
        @if($c->id)
          <form class="gx-add" method="post" action="{{ $r['add']($c->id) }}">@csrf
            <input type="text" name="name" placeholder="New emirate / province of {{ $c->name }}" maxlength="100" required>
            <button type="submit" class="gx-btn pri"><i class="mdi mdi-plus"></i> Add</button>
          </form>
        @else
          <p class="mu" style="margin:8px 0 0">These have no country (or their country was deleted): edit their country from the customer records, or delete unused ones.</p>
        @endif
      </div>
    </div>
  @empty
    <div class="gx-empty">No countries yet.</div>
  @endforelse
</div>
<script>
(function () {
  document.querySelectorAll('[data-toggle-c]').forEach(function (h) { h.addEventListener('click', function () { h.parentNode.classList.toggle('on'); }); });
  var q = document.getElementById('gxQ');
  if (q) q.addEventListener('input', function () {
    var v = this.value.trim().toLowerCase();
    document.querySelectorAll('.gx-c').forEach(function (c) { c.style.display = !v || c.dataset.q.indexOf(v) >= 0 ? '' : 'none'; if (v && c.dataset.q.indexOf(v) >= 0 && c.dataset.q.split(' ').slice(1).join(' ').indexOf(v) >= 0) c.classList.add('on'); });
  });
  var o = document.querySelector('.gx-c.on'); if (o) o.scrollIntoView({ block: 'center' });
})();
</script>
