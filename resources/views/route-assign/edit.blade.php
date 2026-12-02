@extends('layouts.layout')
@section('content')
{{-- Route assign edit (modernised 2026-10-31). Field names unchanged: van_id, route_id, user_id, idempotency_token. --}}
@php
    $isEdit   = true;
    $selVan   = old('van_id',   $isEdit ? $routeAssign->van_id   : null);
    $selRoute = old('route_id', $isEdit ? $routeAssign->route_id : null);
    $selUser  = old('user_id',  $isEdit ? $routeAssign->user_id  : null);
    $routeTaken = $routeTaken ?? [];
@endphp
<style>
  .main-panel.ra-page { flex:1 1 auto; width:auto !important; min-width:0; }
  .ra-page > .content-wrapper { padding:10px !important; }
  .ra { --ink:#0f172a; --muted:var(--mz-muted); --line:#e3e7ef; --soft:#f6f7fb; --accent:var(--mz-accent);
        width:100%; margin:0; background:#fff; border-radius:16px; border:1px solid #eceef4;
        box-shadow:0 10px 30px -18px rgba(15,23,42,.25); overflow:hidden; }
  .ra-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:16px 20px;
             background:linear-gradient(135deg, #4f46e5 0%, #6d5dfc 55%, #8b7cff 100%); color:#fff; }
  .ra-head h4 { margin:0 !important; font-size:1.15rem !important; font-weight:700 !important; color:#fff !important; }
  .ra-head p { margin:2px 0 0 !important; font-size:.8rem; opacity:.85; color:#fff !important; }
  .ra-back { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 14px; border-radius:10px; font-size:.82rem; font-weight:600;
             background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.35); color:#fff !important; text-decoration:none !important; }
  .ra-back:hover { background:rgba(255,255,255,.26); }
  .ra-body { padding:20px; }
  .ra-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px 16px; }
  .ra-f > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important;
                  color:var(--muted) !important; margin:0 0 5px !important; }
  .ra-f > label b { color:#e5484d; }
  .ra select.form-control { height:42px !important; border-radius:10px !important; border:1px solid var(--line) !important; font-size:.88rem !important;
                            color:var(--ink) !important; background-color:#fff !important; box-shadow:none !important; padding:0 12px !important; outline:none !important; }
  .ra select.form-control:focus { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring) !important; }
  .ra select option:disabled { color:#a0a7b4; }
  .ra-hint { font-size:.74rem; color:var(--muted); margin-top:5px; line-height:1.35; }
  .ra-alert { border-radius:10px; padding:10px 14px; font-size:.84rem; margin-bottom:14px; border:1px solid; }
  .ra-alert ul { margin:0; padding-left:18px; }
  .ra-alert.danger { background:#fdeeee; border-color:#f6d0d0; color:#a32d2d; }
  .ra-alert.info { background:#eef5ff; border-color:#d6e6fb; color:#1a4a8a; }
  .ra-alert.success { background:#e9f8f1; border-color:#c8ecda; color:#12805c; }
  .ra-foot { display:flex; justify-content:flex-end; gap:8px; padding:14px 20px; border-top:1px solid #eef0f5; background:var(--soft); }
  .ra-btn { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:10px; font-size:.86rem; font-weight:600;
            border:1px solid var(--line); background:#fff; color:#334155 !important; text-decoration:none !important; cursor:pointer; }
  .ra-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .ra-btn.primary { background:linear-gradient(135deg, #4f46e5, #6d5dfc); border-color:transparent; color:#fff !important; box-shadow:0 6px 14px -8px rgba(79,70,229,.8); }
  .ra-btn.primary:hover { filter:brightness(1.06); color:#fff !important; }
  .ra-btn[disabled] { opacity:.65; cursor:wait; }
</style>

<div class="main-panel ra-page">
  <div class="content-wrapper">
    <form class="ra" id="ra-form" action="{{ route('route-assign.update', $routeAssign->id) }}" method="post">
      {{ csrf_field() }}
      @method('PUT')
      <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

      <div class="ra-head">
        <div>
          <h4>Edit route assign</h4>
          <p>Link a van and a sales executive to a route.</p>
        </div>
        <a href="{{ route('route-assign.index') }}" class="ra-back">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
          Back to list
        </a>
      </div>

      <div class="ra-body">
        @if ($errors->any())
          <div class="ra-alert danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @foreach (['error' => 'danger', 'info' => 'info', 'success' => 'success'] as $flashKey => $flashClass)
          @if (session($flashKey))
            <div class="ra-alert {{ $flashClass }}">{{ session($flashKey) }}</div>
          @endif
        @endforeach

        <div class="ra-grid">
          <div class="ra-f">
            <label for="route_id">Route <b>*</b></label>
            <select class="form-control" id="route_id" name="route_id" required>
              <option value="">Select route</option>
              @foreach($route as $r)
                @php $takenBy = $routeTaken[$r->id] ?? null; @endphp
                <option value="{{ $r->id }}" {{ ((string) $selRoute === (string) $r->id) ? 'selected' : '' }} {{ ($takenBy && (string) $selRoute !== (string) $r->id) ? 'disabled' : '' }}>
                  {{ $r->name }}{{ $takenBy ? '  (assigned to ' . $takenBy . ')' : '' }}
                </option>
              @endforeach
            </select>
            <div class="ra-hint">A route can have one sales executive. Routes already assigned are greyed out.</div>
          </div>

          <div class="ra-f">
            <label for="van_id">Van <b>*</b></label>
            <select class="form-control" id="van_id" name="van_id" required>
              <option value="">Select van</option>
              @foreach($van as $v)
                <option value="{{ $v->id }}" {{ ((string) $selVan === (string) $v->id) ? 'selected' : '' }}>{{ $v->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="ra-f">
            <label for="user_id">Sales executive <b>*</b></label>
            <select class="form-control" id="user_id" name="user_id" required>
              <option value="">Select user</option>
              @foreach($user as $u)
                <option value="{{ $u->id }}" {{ ((string) $selUser === (string) $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      <div class="ra-foot">
        <a href="{{ route('route-assign.index') }}" class="ra-btn">Cancel</a>
        <button type="submit" class="ra-btn primary" id="ra-save">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          Update
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
@section('script')
<script>
  // one click only: the button locks while the page saves
  document.getElementById('ra-form').addEventListener('submit', function () {
    var b = document.getElementById('ra-save');
    setTimeout(function () { b.disabled = true; }, 0);
  });
</script>
@endsection
