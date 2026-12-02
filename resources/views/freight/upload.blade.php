@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .ff-drop { border:2px dashed #c7cbe8; border-radius:14px; padding:34px 20px; text-align:center; background:#fafaff; cursor:pointer; transition:border-color .15s, background .15s; }
  .ff-drop.on { border-color:var(--accent); background:#eef0ff; }
  .ff-drop i { font-size:2.4rem; color:var(--accent); }
  .ff-drop b { display:block; font-size:1rem; margin:6px 0 2px; }
  .ff-steps { display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin-top:16px; }
  @media (max-width:800px) { .ff-steps { grid-template-columns:1fr; } }
  .ff-steps div { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px; font-size:.82rem; }
  .ff-steps b { display:block; color:var(--accent); font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Create shipment from a document</h1><p>Upload a bill of lading, air waybill or CMR — the shipment form is filled in for you to check</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('ff.index')])</div>
      </div>
      @include('freight.nav')
      @unless($hasPdf)<div class="mz-alert err">PDF reading is not set up on the server yet — run <code>apt install -y poppler-utils</code> once. Text files still work, and any file can be attached to a manual shipment.</div>@endunless
      @unless($ready)<div class="mz-alert err">Run <b>freight_setup.sql</b> first.</div>@endunless

      <form method="POST" action="{{ route('ff.parse') }}" enctype="multipart/form-data" class="mz-card wf" style="padding:18px" id="upForm">
        @csrf
        {{-- (2026-12-01) choose the direction first: the document is read as soon as it is chosen or dropped --}}
        <div class="grid" style="margin-bottom:14px">
          <div><label>This shipment is an</label><select class="fc" name="direction">@foreach(\App\Http\Controllers\FreightForwardingController::DIRECTIONS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        </div>
        <label class="ff-drop" id="drop" for="upFile">
          <i class="mdi mdi-file-upload"></i>
          <b id="upName">Drop the BL / AWB / CMR here, or click to choose</b>
          <span class="wl-sub">It is read straight away · PDF from the carrier works best · also .txt, or a scan / photo (attached, filled in by hand) · max 15 MB</span>
          <input type="file" name="file" id="upFile" accept=".pdf,.txt,.jpg,.jpeg,.png" required style="display:none">
        </label>
        <div class="foot"><a href="{{ route('ff.create') }}" class="mz-btn">Enter by hand instead</a><button class="mz-btn primary" type="submit" id="upBtn" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-auto-fix"></i> Read document</button></div>
      </form>

      <div class="ff-steps">
        <div><b>1 · Read</b>Shipper, consignee, notify, vessel / voyage or flight, ports, MBL / HBL or MAWB / HAWB, containers with size and seal, packages, weight, volume, incoterm and freight terms.</div>
        <div><b>2 · Check</b>Values taken from the document are highlighted in yellow on the form — correct anything before saving. Nothing is saved until you do.</div>
        <div><b>3 · Save</b>The shipment gets its job number and the uploaded document is attached to it.</div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var d = document.getElementById('drop'), f = document.getElementById('upFile'), n = document.getElementById('upName');
  var form = document.getElementById('upForm'), ready = {{ $ready ? 'true' : 'false' }}, busy = false;
  // (2026-12-01) read as soon as a file is chosen or dropped - no extra click on "Read document"
  function go() {
    if (!f.files[0]) return;
    n.textContent = f.files[0].name;
    if (!ready || busy) return;
    busy = true;
    n.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Reading ' + f.files[0].name.replace(/[<>&]/g, '') + '…';
    if (form.requestSubmit) form.requestSubmit(); else { form.dispatchEvent(new Event('submit')); form.submit(); }
  }
  f.addEventListener('change', go);
  window.addEventListener('pageshow', function () { busy = false; var b = document.getElementById('upBtn'); b.disabled = !ready; b.innerHTML = '<i class="mdi mdi-auto-fix"></i> Read document'; });
  ['dragenter', 'dragover'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.add('on'); }); });
  ['dragleave', 'drop'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.remove('on'); }); });
  d.addEventListener('drop', function (ev) { if (ev.dataTransfer.files.length) { f.files = ev.dataTransfer.files; go(); } });
  form.addEventListener('submit', function () { busy = true; var b = document.getElementById('upBtn'); b.disabled = true; b.textContent = 'Reading…'; });
})();
</script>
@endsection
