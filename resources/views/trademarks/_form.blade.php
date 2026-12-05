{{-- (2026-12-05) trademark form (create and edit). $trademark is set when editing. --}}
@php
    $T = \App\Models\Trademark::class;
    $tm = $trademark ?? null;
    $val = fn ($f, $d = '') => old($f, $tm ? ($tm->{$f} instanceof \Carbon\Carbon ? $tm->{$f}->format('Y-m-d') : $tm->{$f}) : $d);
    $curStatus = $val('status', 'New');
    $curCustomer = $val('customer_id', $prefill['customer_id'] ?? '');
    $classDesc = $classes->mapWithKeys(fn ($c) => [$c->id => \Illuminate\Support\Str::limit((string) $c->description, 260)]);
@endphp
<style>
  .tmf { display:grid; grid-template-columns:minmax(0, 1fr) 300px; gap:10px; }
  @media (max-width: 1000px) { .tmf { grid-template-columns:minmax(0, 1fr); } }
  .tmf-sec { padding:16px 18px; border-bottom:1px solid var(--line); }
  .tmf-sec:last-child { border-bottom:0; }
  .tmf-sec h4 { margin:0 0 12px; font-size:.9rem; font-weight:700; display:flex; align-items:center; gap:8px; }
  .tmf-sec h4 i { color:#4f46e5; font-size:18px; }
  .tmf-g { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px 14px; }
  .tmf-g3 { grid-template-columns:repeat(3, minmax(0, 1fr)); }
  @media (max-width: 700px) { .tmf-g, .tmf-g3 { grid-template-columns:minmax(0, 1fr); } }
  .tmf-g .full { grid-column:1 / -1; }
  .tmf label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  .tmf label .req { color:#c2362f; }
  .tmf input[type=text], .tmf input[type=date], .tmf select, .tmf textarea { font-family:inherit; width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 11px; font-size:.86rem; background:#fff; }
  .tmf input:focus, .tmf select:focus, .tmf textarea:focus { outline:none; border-color:var(--mz-focus-border); box-shadow:var(--mz-focus-ring); }
  .tmf .hint { display:block; font-size:.72rem; color:var(--muted); margin-top:4px; }
  .tmf .seg { display:flex; flex-wrap:wrap; gap:6px; }
  .tmf .seg label { margin:0; text-transform:none; letter-spacing:0; font-size:.8rem; font-weight:600; color:#334155; }
  .tmf .seg input { display:none; }
  .tmf .seg span { display:inline-block; padding:7px 12px; border:1px solid #e3e7ef; border-radius:10px; cursor:pointer; background:#fff; }
  .tmf .seg input:checked + span { border-color:#4f46e5; background:#eef0ff; color:#3730a3; }
  .tmf-steps { display:flex; flex-wrap:wrap; gap:6px; }
  .tmf-steps label { margin:0; text-transform:none; letter-spacing:0; }
  .tmf-steps input { display:none; }
  .tmf-steps span { display:inline-flex; align-items:center; gap:6px; padding:8px 12px; border-radius:10px; border:1px solid #e3e7ef; font-size:.8rem; font-weight:600; color:#334155; cursor:pointer; background:#fff; }
  .tmf-steps input:checked + span { border-color:#4f46e5; background:#4f46e5; color:#fff; }
  .tmf .dep { display:none; } .tmf .dep.on { display:block; }
  .tmf-logo { display:flex; flex-direction:column; align-items:center; gap:10px; padding:18px; text-align:center; }
  .tmf-logo .pv { width:150px; height:150px; border-radius:18px; border:2px dashed #d6d9e6; display:grid; place-items:center; background:#fafbff center/contain no-repeat; color:#a3a9bd; font-size:.78rem; cursor:pointer; text-transform:none; letter-spacing:0; font-weight:600; margin:0; }
  .tmf-logo .pv.has { border-style:solid; border-color:var(--line); color:transparent; }
  .tmf-side .mz-card { margin-bottom:10px; }
  .tmf-class { margin-top:6px; padding:9px 11px; border-radius:10px; background:#f8f9fd; font-size:.76rem; color:#475569; display:none; }
  .tmf-actions { display:flex; justify-content:flex-end; gap:8px; padding:14px 18px; border-top:1px solid var(--line); background:#fbfbfe; border-radius:0 0 14px 14px; }
  .tmf-actions .mz-btn { height:38px; padding:0 18px; font-size:.84rem; border-radius:10px; }
  .tmf .select2-container .select2-selection--single { height:38px; border:1px solid #e3e7ef; border-radius:10px; }
  .tmf .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:36px; padding-left:11px; }
  .tmf .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px; }
</style>

@if($errors->any())<div class="mz-alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
@if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

<form action="{{ $tm ? route('trademarks.update', $tm->id) : route('trademarks.store') }}" method="POST" enctype="multipart/form-data" id="trademarkForm">
  @csrf
  @if($tm) @method('PUT') @endif
  <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
  <div class="tmf">
    <div class="mz-card">
      <div class="tmf-sec">
        <h4><i class="mdi mdi-registered-trademark"></i> The mark</h4>
        <div class="tmf-g">
          <div class="full"><label>Trademark <span class="req">*</span></label><input type="text" name="trademark" value="{{ $val('trademark') }}" required maxlength="255" placeholder="e.g. AURORA" autofocus></div>
          <div class="full"><label>Type</label>
            <div class="seg">@foreach($T::MARK_TYPES as $mt)<label><input type="radio" name="mark_type" value="{{ $mt }}" @checked($val('mark_type', 'Word') === $mt)><span>{{ $mt }}</span></label>@endforeach</div></div>
          <div><label>Client <span class="req">*</span></label>
            <select name="customer_id" id="tmfCust" class="select2" required>
              <option value="">Choose the client</option>
              @foreach($customers as $c)<option value="{{ $c->id }}" @selected((string) $curCustomer === (string) $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
          <div><label>Applicant (owner)</label><input type="text" name="applicant_name" id="tmfApp" value="{{ $val('applicant_name') }}" maxlength="255" placeholder="Same as the client"><span class="hint">Leave empty when the client owns the mark</span></div>
        </div>
      </div>

      <div class="tmf-sec">
        <h4><i class="mdi mdi-earth"></i> Where and what it protects</h4>
        <div class="tmf-g">
          <div><label>Class <span class="req">*</span></label>
            <select name="class_id" id="tmfClass" class="select2" required>
              <option value="">Choose the class</option>
              @foreach($classes as $c)<option value="{{ $c->id }}" @selected((string) $val('class_id') === (string) $c->id)>Class {{ $c->name }}</option>@endforeach
            </select>
            <div class="tmf-class" id="tmfClassDesc"></div></div>
          <div><label>Country <span class="req">*</span></label>
            <select name="country_id" class="select2" required>
              <option value="">Choose the country</option>
              @foreach($country as $c)<option value="{{ $c->id }}" @selected((string) $val('country_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
          <div class="full"><label>Goods &amp; services</label><textarea name="goods_services" rows="3" maxlength="5000" placeholder="What the mark is used for, as filed">{{ $val('goods_services') }}</textarea></div>
        </div>
      </div>

      <div class="tmf-sec">
        <h4><i class="mdi mdi-progress-check"></i> Registration</h4>
        <label>Status</label>
        <div class="tmf-steps" id="tmfSt">@foreach($statuses as $s)<label><input type="radio" name="status" value="{{ $s }}" @checked($curStatus === $s)><span>{{ $s }}</span></label>@endforeach</div>
        <div class="tmf-g" style="margin-top:14px">
          <div class="dep" data-from="1"><label>Application no <span class="req">*</span></label><input type="text" name="application_no" value="{{ $val('application_no') }}" maxlength="100"></div>
          <div class="dep" data-from="1"><label>Application date <span class="req">*</span></label><input type="date" name="application_date" id="tmfAppDate" value="{{ $val('application_date') }}"></div>
          <div class="dep" data-from="3"><label>Publication date</label><input type="date" name="publication_date" value="{{ $val('publication_date') }}"></div>
          <div class="dep" data-from="4"><label>Registration no</label><input type="text" name="registration_no" value="{{ $val('registration_no') }}" maxlength="100"></div>
          <div class="dep" data-from="4"><label>Registration date</label><input type="date" name="registration_date" value="{{ $val('registration_date') }}"></div>
          <div><label>Renewal date</label><input type="date" name="renewal_date" id="tmfRen" value="{{ $val('renewal_date') }}">
            <span class="hint">Empty on a registered mark: filled in as {{ $T::TERM_YEARS }} years from the application date. <a href="#" id="tmfRenCalc">Fill it now</a></span></div>
        </div>
      </div>

      <div class="tmf-sec">
        <h4><i class="mdi mdi-note-text-outline"></i> Notes</h4>
        <textarea name="notes" rows="3" maxlength="5000" placeholder="Anything the team should know">{{ $val('notes') }}</textarea>
      </div>

      <div class="tmf-actions">
        <a class="mz-btn" href="{{ $tm ? route('trademarks.show', $tm->id) : route('trademarks.index') }}">Cancel</a>
        <button type="submit" class="mz-btn pri"><i class="mdi mdi-content-save-outline"></i> {{ $tm ? 'Save changes' : 'Add trademark' }}</button>
      </div>
    </div>

    <div class="tmf-side">
      <div class="mz-card">
        <div class="mz-card-h"><h3>Mark image</h3><small>JPG / PNG, up to 5 MB</small></div>
        <div class="tmf-logo">
          <label class="pv {{ $tm && $tm->logo_url ? 'has' : '' }}" id="tmfPv" for="tmfLogo" style="{{ $tm && $tm->logo_url ? "background-image:url('" . $tm->logo_url . "')" : '' }}">Click to add the logo</label>
          <input type="file" name="logo" id="tmfLogo" accept="image/png,image/jpeg,image/webp" style="display:none">
          @if($tm && $tm->logo)<label style="text-transform:none;letter-spacing:0;font-size:.78rem;color:#475569"><input type="checkbox" name="remove_logo" value="1"> Remove the image</label>@endif
          <span class="hint">Shown on the trademark list, the trademark page and the client link.</span>
        </div>
      </div>
      @if($tm)
        <div class="mz-card"><div class="jd-body" style="padding:12px 14px;font-size:.78rem;color:var(--muted)">A status change made here is added to the trademark's timeline. To add a note with it, use <b>Update status</b> on the trademark page.</div></div>
      @endif
    </div>
  </div>
</form>

@section('script')
<script>
(function () {
  var order = @json(array_values($statuses)), desc = @json($classDesc), years = {{ $T::TERM_YEARS }};
  var stWrap = document.getElementById('tmfSt');
  function stIdx() { var c = stWrap.querySelector('input:checked'); var i = c ? order.indexOf(c.value) : 0; return c && c.value === 'Expired' ? 4 : i; }
  function sync() {
    var i = stIdx();
    document.querySelectorAll('.tmf .dep').forEach(function (d) {
      var on = i >= +d.dataset.from; d.classList.toggle('on', on);
      d.querySelectorAll('input').forEach(function (x) { if (+d.dataset.from === 1 && x.closest('[data-from="1"]')) x.required = on && i <= 4; });
    });
  }
  stWrap.addEventListener('change', sync); sync();
  document.getElementById('tmfRenCalc').addEventListener('click', function (e) {
    e.preventDefault(); var a = document.getElementById('tmfAppDate').value;
    if (!a) { alert('Enter the application date first.'); return; }
    var d = new Date(a); d.setFullYear(d.getFullYear() + years); document.getElementById('tmfRen').value = d.toISOString().slice(0, 10);
  });
  var pv = document.getElementById('tmfPv');
  document.getElementById('tmfLogo').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return;
    if (f.size > 5 * 1024 * 1024) { alert('The image is larger than 5 MB.'); this.value = ''; return; }
    var r = new FileReader(); r.onload = function () { pv.style.backgroundImage = 'url(' + r.result + ')'; pv.classList.add('has'); }; r.readAsDataURL(f);
  });
  function showDesc(v) { var b = document.getElementById('tmfClassDesc'); b.textContent = desc[v] || ''; b.style.display = desc[v] ? 'block' : 'none'; }
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('.tmf .select2').select2({ width: '100%' });
    jQuery('#tmfClass').on('change', function () { showDesc(this.value); });
  } else {
    document.getElementById('tmfClass').addEventListener('change', function () { showDesc(this.value); });
  }
  showDesc(document.getElementById('tmfClass').value);
})();
</script>
@endsection
