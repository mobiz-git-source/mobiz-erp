{{-- (2026-12-01) new / edit primary menu (a section of the ERP sidebar) --}}
@php $new = !$menu; @endphp
<style>
  .pf { --ln:#e6e8f0; --ac:#4f46e5; font-size:14px; max-width:720px; }
  .pf *, .pf *::before, .pf *::after { box-sizing:border-box; }
  .pf-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:16px 22px; margin-bottom:12px; }
  .pf-hero h1 { margin:0; font-size:1.25rem; font-weight:800; color:#fff; }
  .pf-hero a { background:rgba(255,255,255,.16); color:#fff; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; }
  .pf-card { background:#fff; border:1px solid var(--ln); border-radius:14px; }
  .pf-grid { display:grid; grid-template-columns:2fr 1fr 1fr; gap:12px 16px; padding:18px; }
  @media (max-width:640px) { .pf-grid { grid-template-columns:1fr; } }
  .pf label { display:block; font-size:.76rem; font-weight:700; color:#374151; margin-bottom:4px; }
  .pf input, .pf select { width:100%; height:38px; border:1px solid #dfe3ec; border-radius:9px; padding:0 11px; background:#fff; }
  .pf input:focus, .pf select:focus { outline:none; border-color:var(--ac); box-shadow:0 0 0 3px #e0e7ff; }
  .pf .hint { font-size:.74rem; color:#6b7280; margin-top:3px; }
  .pf-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid var(--ln); background:#fafbff; border-radius:0 0 14px 14px; }
  .pf-btn { border:1px solid #dfe3ec; background:#fff; border-radius:10px; height:38px; padding:0 16px; font-weight:700; color:#374151; display:inline-flex; align-items:center; text-decoration:none; cursor:pointer; }
  .pf-btn.pri { background:var(--ac); border-color:var(--ac); color:#fff; }
</style>
<div class="pf">
  <div class="pf-hero"><h1>{{ $new ? 'New primary menu' : 'Edit · ' . $menu->primary }}</h1><a href="{{ route('admin.menu-primary.index') }}"><i class="mdi mdi-arrow-left"></i> Primary menus</a></div>
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
  <form class="pf-card" method="POST" action="{{ $new ? route('admin.menu-primary.store') : route('admin.menu-primary.update', $menu->id) }}">
    @csrf
    @unless($new) @method('PUT') @endunless
    <div class="pf-grid">
      <div><label>Section name *</label><input type="text" name="primary" value="{{ old('primary', $menu->primary ?? '') }}" required maxlength="255" placeholder="e.g. Production"></div>
      <div><label>Display order</label><input type="number" name="display_order" step="1" min="-9999" max="9999" value="{{ old('display_order', $menu->display_order ?? 0) }}"><div class="hint">Lower comes first (-1 = top)</div></div>
      @unless($new)
        <div><label>Status *</label><select name="status" required><option value="1" @selected((string) old('status', $menu->status) === '1')>Active</option><option value="0" @selected((string) old('status', $menu->status) === '0')>Inactive</option></select></div>
      @endunless
    </div>
    <div class="pf-foot"><a href="{{ route('admin.menu-primary.index') }}" class="pf-btn">Cancel</a><button type="submit" class="pf-btn pri">{{ $new ? 'Create' : 'Save changes' }}</button></div>
  </form>
</div>
