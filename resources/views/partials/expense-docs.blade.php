{{-- (2026-11-22) Documents of one expense, with "Add documents": pictures / files can be attached at any time, also
     after approval (e.g. when the app upload failed). Attaching does not change the amounts or the accounts.
     Needs: $results (ExpenseDetail with documents). Styles .ev-docs / .ev-doc come from the page. --}}
@php
  $imgExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
  $docCount = $results->documents->count();
@endphp
<style>
  .xd-add { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
  .xd-add input[type=file] { font-size:.76rem; max-width:260px; }
  .xd-add button { height:30px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-weight:700; font-size:.76rem; padding:0 12px; }
  .xd-add button:disabled { opacity:.6; }
  .xd-file { height:220px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; background:#fff; color:var(--muted); font-size:.8rem; }
  .xd-file i { font-size:3rem; color:#b4b9c6; }
  .xd-msg { margin:10px 14px 0; }
</style>
<div class="mz-card" style="overflow:hidden;margin-top:10px" id="documents">
  <div class="mz-card-h">
    <h3>Documents{{ $docCount ? ' (' . $docCount . ')' : '' }}</h3>
    <form method="POST" action="{{ route('expense.documents.add', $results->id) }}" enctype="multipart/form-data" class="xd-add" id="xdForm">
      @csrf
      <input type="file" name="documents[]" id="xdFiles" multiple required
             accept="image/*,.heic,.heif,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt">
      <button type="submit" id="xdBtn"><i class="mdi mdi-paperclip"></i> Add documents</button>
    </form>
  </div>
  @if(session('docs_ok'))<div class="mz-alert ok xd-msg">{{ session('docs_ok') }}</div>@endif
  @if(session('docs_error'))<div class="mz-alert err xd-msg">{{ session('docs_error') }}</div>@endif
  @if($docCount)
    <div class="ev-docs">
      @foreach($results->documents as $doc)
        @php
          $exists = file_exists(public_path('uploads/expense/' . $doc->document_name));
          $src = $exists ? asset('uploads/expense/' . $doc->document_name) : asset('images/missing-file.png');
          $isImg = in_array(strtolower(pathinfo($doc->document_name, PATHINFO_EXTENSION)), $imgExt, true);
        @endphp
        <a class="ev-doc" href="{{ $src }}" target="_blank" rel="noopener">
          @if(!$exists || $isImg)
            <img src="{{ $src }}" alt="Expense document" loading="lazy">
          @else
            <div class="xd-file"><i class="mdi mdi-file-document-outline"></i>{{ strtoupper(pathinfo($doc->document_name, PATHINFO_EXTENSION)) }} file – click to open</div>
          @endif
          <span>{{ $exists ? $doc->document_name : 'File missing: ' . $doc->document_name }}</span>
        </a>
      @endforeach
    </div>
  @else
    <div class="mz-empty" style="padding:22px">No documents attached yet. Use <b>Add documents</b> to attach the receipt.</div>
  @endif
</div>
<script>
  (function () {
    var f = document.getElementById('xdForm');
    if (!f) return;
    f.addEventListener('submit', function () {
      var b = document.getElementById('xdBtn');
      b.disabled = true; b.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Uploading…';
    });
  })();
</script>
