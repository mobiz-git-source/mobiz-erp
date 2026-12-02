{{-- (2026-11-16) Shared modern create / edit form for VAS definitions (was two near-identical pages).
     Params: $vd (VasDefinition or null), $code (create), $products, $stores, $activities.
     Field names are the same as before: code, name, location_store_id, vas_activity_id, status,
     consumed_product_id[] / consumed_unit[] / consumed_quantity[] and produced_*. Units load from get-bom-units. --}}
@include('partials.mz-style')
@php
  $edit = !empty($vd);
  $rowsFor = function ($side) use ($vd) {
      $p = old($side . '_product_id');
      if (is_array($p) && count(array_filter($p))) {
          $u = old($side . '_unit', []); $q = old($side . '_quantity', []);
          return collect($p)->map(fn ($pid, $i) => ['p' => $pid, 'u' => $u[$i] ?? null, 'q' => $q[$i] ?? 1])->filter(fn ($r) => $r['p'])->values()->all();
      }
      if ($vd && $vd->{$side}->count()) {
          return $vd->{$side}->map(fn ($r) => ['p' => $r->product_id, 'u' => $r->unit_id, 'q' => rtrim(rtrim(number_format((float) $r->quantity, 4, '.', ''), '0'), '.')])->all();
      }
      return [['p' => null, 'u' => null, 'q' => 1]];
  };
  $status = strtolower((string) old('status', $vd->status ?? 'active'));
@endphp
<style>
  .vdf .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px 16px; padding:16px 18px; }
  .vdf label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .vdf label.fl.req::after { content:' *'; color:#dc2626; }
  .vdf .fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.86rem; background:#fff; }
  .vdf .fc[readonly] { background:#f8f9fc; }
  .vdf .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .vdf input[type=number]::-webkit-outer-spin-button, .vdf input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .vdf input[type=number] { -moz-appearance:textfield; text-align:right; }
  .vdf .two { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:10px; }
  .vdf .mz-tbl td { padding:6px 8px; vertical-align:middle; }
  .vdf .rm { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; background:#fff; color:#64748b; cursor:pointer; }
  .vdf .rm:hover { color:var(--bad); border-color:#f3d3d3; background:var(--bad-soft); }
  .vdf .add { margin:10px 12px; }
  .vdf .select2-container { width:100% !important; }
  .vdf .select2-container .select2-selection--single { height:36px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .vdf .select2-container .select2-selection--single .select2-selection__rendered { line-height:34px !important; font-size:.84rem; }
  .vdf .select2-container .select2-selection--single .select2-selection__arrow { height:34px !important; }
  .vdf .bar { position:sticky; bottom:0; z-index:5; display:flex; justify-content:flex-end; gap:8px; padding:10px 18px; margin-top:10px; background:#fff; border:1px solid var(--line); border-radius:12px; box-shadow:0 -6px 16px rgba(15,23,42,.06); }
  .vdf .bar .btn { border-radius:9px; font-weight:700; padding:8px 18px; }
  @media (max-width: 1100px) { .vdf .grid { grid-template-columns:1fr 1fr; } .vdf .two { grid-template-columns:1fr; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz vdf">
      <div class="mz-hero">
        <div><h1>{{ $edit ? 'Edit VAS definition' : 'New VAS definition' }}</h1>
          <p>{{ $edit ? $vd->code . ' · ' . $vd->name : 'What the service consumes and what it produces' }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('vas-definition.list')])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <form method="post" action="{{ $edit ? route('vas-definition.update', $vd->id) : route('vas-definition.store') }}" id="vdForm" autocomplete="off">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="mz-card grid">
          <div><label class="fl req">Code</label>
            <input type="text" class="fc" name="code" required value="{{ old('code', $edit ? $vd->code : $code) }}" {{ $edit ? '' : 'readonly' }}></div>
          <div><label class="fl req">Name</label><input type="text" class="fc" name="name" required value="{{ old('name', $vd->name ?? '') }}"></div>
          <div><label class="fl">Location</label>
            <select class="fc select2" name="location_store_id"><option value="">Select location</option>
              @foreach($stores as $s)<option value="{{ $s->id }}" {{ (string) old('location_store_id', $vd->location_store_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
            </select></div>
          <div><label class="fl">Activity</label>
            <select class="fc select2" name="vas_activity_id"><option value="">Select activity</option>
              @foreach($activities as $a)<option value="{{ $a->id }}" {{ (string) old('vas_activity_id', $vd->vas_activity_id ?? '') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach
            </select></div>
          <div><label class="fl req">Status</label>
            <select class="fc" name="status" required>
              <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
              <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select></div>
        </div>

        <div class="two">
          @foreach(['consumed' => ['Consumed', 'mdi-arrow-down-circle-outline'], 'produced' => ['Produced', 'mdi-arrow-up-circle-outline']] as $side => [$label, $icon])
            <div class="mz-card" style="overflow:visible">
              <div class="mz-card-h"><h3><i class="mdi {{ $icon }}"></i> {{ $label }}</h3><small>at least one line</small></div>
              <table class="mz-tbl" id="{{ $side }}Table">
                <thead><tr><th style="width:52%">Product</th><th style="width:26%">Unit</th><th style="width:16%;text-align:right">Quantity</th><th></th></tr></thead>
                <tbody>
                  @foreach($rowsFor($side) as $r)
                    <tr>
                      <td><select class="fc select2 {{ $side }}-product" name="{{ $side }}_product_id[]"><option value="">Select product</option>
                        @foreach($products as $p)<option value="{{ $p->id }}" {{ (string) $r['p'] === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach
                      </select></td>
                      <td><select class="fc select2 {{ $side }}-unit" name="{{ $side }}_unit[]" data-selected="{{ $r['u'] }}"><option value="">Select unit</option></select></td>
                      <td><input type="number" step="any" min="0" class="fc" name="{{ $side }}_quantity[]" value="{{ $r['q'] }}"></td>
                      <td><button type="button" class="rm" data-side="{{ $side }}" title="Remove line"><i class="mdi mdi-close"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
              <button type="button" class="mz-btn add" data-side="{{ $side }}"><i class="mdi mdi-plus"></i> Add {{ strtolower($label) }} line</button>
            </div>
          @endforeach
        </div>

        <div class="bar">
          <a href="{{ route('vas-definition.list') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary" style="background:var(--accent);border-color:var(--accent)"><i class="mdi mdi-content-save-outline"></i> {{ $edit ? 'Update' : 'Save' }}</button>
        </div>
      </form>

      <template id="vdProductOptions"><option value="">Select product</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</template>
    </div>
  </div>
</div>
