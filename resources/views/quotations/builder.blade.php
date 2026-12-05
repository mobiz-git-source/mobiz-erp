@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Quotation builder (QuotationBuilderController): one page for a new quotation and for editing one.
     Posts the same fields as before to quotations.store / quotations.update; the approver decides through quotations.decide. --}}
@include('partials.mz-style')
@php
    $q = $quotation;
    $isNew = !$q;
    $status = $q->status ?? 'Draft';
    $readOnly = !$isNew && $status === 'Rejected';
    $cur0 = $currencies->firstWhere('is_default', 1) ?? $currencies->first();
    $dec = (int) ($cur0->no_of_decimals ?? 2);
    $stCls = ['Draft' => 'wait', 'Awaiting Approval - internal' => 'run', 'Revision Required' => 'warn', 'Approved - internal' => 'ok', 'Rejected' => 'bad'];
    $boot = [
        'isNew' => $isNew, 'status' => $status, 'readOnly' => $readOnly, 'dec' => $dec,
        'catalog' => $catalog, 'classes' => $classes->values(), 'countries' => $countries->values(), 'currencies' => $currencies->values(),
        'defaultCurrency' => $cur0->id ?? null, 'lines' => $lines,
        'customer' => $q->customer_id ?? $prefillCustomer, 'contact' => $q->contact_person_id ?? null,
        'customerUrl' => route('quotations.builder.customer', ['id' => '__ID__']), 'copyUrl' => route('quotations.for-copy', ['id' => '__ID__']),
        'newTmUrl' => route('trademarks.create'),
    ];
@endphp
<style>
  .qb-grid { display:grid; grid-template-columns:minmax(0, 1fr) 330px; gap:12px; align-items:start; }
  @media (max-width: 1100px) { .qb-grid { grid-template-columns:minmax(0, 1fr); } .qb-side { position:static !important; } }
  .qb-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; }
  .qb-card > h3 { margin:0; padding:13px 16px; font-size:.9rem; border-bottom:1px solid #f0f1f6; display:flex; align-items:center; gap:8px; }
  .qb-body { padding:14px 16px; }
  .qb-f { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; }
  @media (max-width: 760px) { .qb-f { grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); } }
  .qb-f .w2 { grid-column:span 2; } .qb-f .w4 { grid-column:1 / -1; }
  .qb-l { display:block; font-size:.68rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
  .qb-in, .qb select, .qb textarea { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; font-size:.84rem; background:#fff; color:var(--ink); }
  .qb textarea { height:auto; padding:8px 10px; resize:vertical; }
  .qb-in:focus, .qb select:focus, .qb textarea:focus { outline:0; border-color:#a5a8f5; box-shadow:0 0 0 3px rgba(99,102,241,.14); }
  .qb [disabled], .qb [readonly] { background:#f8f9fc; color:#64748b; }
  .qb-cb { position:relative; } .qb-cb ul { position:absolute; z-index:30; left:0; right:0; top:100%; margin:4px 0 0; padding:4px; list-style:none; background:#fff; border:1px solid #e3e7ef; border-radius:10px; box-shadow:0 16px 30px -16px rgba(30,27,58,.35); max-height:260px; overflow:auto; display:none; }
  .qb-cb li { padding:7px 10px; border-radius:8px; cursor:pointer; font-size:.84rem; } .qb-cb li:hover, .qb-cb li.on { background:#eef0ff; }
  .qb-seg { display:inline-flex; border:1px solid #e3e7ef; border-radius:10px; overflow:hidden; height:38px; }
  .qb-seg label { display:flex; align-items:center; padding:0 14px; font-size:.8rem; font-weight:600; color:#475569; cursor:pointer; margin:0; }
  .qb-seg input { display:none; } .qb-seg input:checked + span { color:#fff; } .qb-seg label:has(input:checked) { background:#4f46e5; color:#fff; }
  .qb-line { border:1px solid var(--line); border-radius:16px; background:#fff; margin-bottom:12px; overflow:hidden; }
  .qb-lh { display:flex; align-items:center; gap:10px; padding:12px 16px; background:linear-gradient(90deg, #f7f7ff, #fff); border-bottom:1px solid #f0f1f6; }
  .qb-lh .n { flex:none; width:30px; height:30px; border-radius:9px; display:grid; place-items:center; font-weight:800; color:#fff; background:linear-gradient(135deg, #4f46e5, #7c3aed); }
  .qb-lh select { max-width:340px; font-weight:700; }
  .qb-lh .sp { flex:1; } .qb-lh .tot { font-weight:800; font-size:.95rem; white-space:nowrap; }
  .qb-x { width:32px; height:32px; border-radius:9px; border:1px solid #f1d4d4; background:#fff; color:#c2362f; cursor:pointer; }
  .qb-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .qb-tbl th { text-align:left; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; padding:8px 10px; border-bottom:1px solid #f0f1f6; background:#fbfbfe; }
  .qb-tbl td { padding:8px 10px; border-bottom:1px solid #f4f5f9; vertical-align:middle; }
  .qb-tbl .r { text-align:right; white-space:nowrap; }
  .qb-tbl input.amt { width:120px; height:34px; text-align:right; }
  .qb-tbl .nm b { font-weight:600; } .qb-tbl .nm small { display:block; color:var(--muted); font-size:.7rem; }
  .qb-g { display:inline-block; font-size:.62rem; font-weight:800; padding:2px 7px; border-radius:6px; background:#eef0ff; color:#4338ca; margin-left:4px; }
  .qb-g.gov { background:#fff4dd; color:#a86b0f; }
  .qb-vat { display:inline-flex; align-items:center; gap:5px; font-size:.74rem; color:#475569; cursor:pointer; } .qb-vat input { width:16px; height:16px; accent-color:#4f46e5; }
  .qb-ok { font-size:.64rem; font-weight:800; padding:2px 7px; border-radius:6px; background:#e6f6ef; color:#12805c; }
  .qb-hid { padding:8px 16px; font-size:.74rem; color:var(--muted); background:#fbfbfe; }
  .qb-add { width:100%; border:1.5px dashed #c9cdf8; background:#fafaff; color:#4338ca; border-radius:14px; padding:14px; font-weight:700; cursor:pointer; font-size:.86rem; }
  .qb-side { position:sticky; top:80px; }
  .qb-sum { padding:6px 16px 12px; } .qb-sum div { display:flex; justify-content:space-between; padding:6px 0; font-size:.84rem; }
  .qb-sum div span:first-child { color:#475569; } .qb-sum .t { border-top:2px solid #312e81; margin-top:6px; padding-top:10px; font-size:1.05rem; font-weight:800; }
  .qb-sum .t span:first-child { color:var(--ink); }
  .qb-acts { display:flex; flex-direction:column; gap:8px; padding:0 16px 16px; } .qb-acts .mz-btn { height:40px; justify-content:center; font-size:.84rem; }
  .qb-pill { font-size:.7rem; font-weight:800; padding:4px 10px; border-radius:999px; background:#eef0f5; color:#475569; }
  .qb-pill.ok { background:#e6f6ef; color:#12805c; } .qb-pill.run { background:#eef0ff; color:#4338ca; } .qb-pill.warn { background:#fff4dd; color:#a86b0f; } .qb-pill.bad { background:#fdecec; color:#c2362f; }
  .qb-hint { font-size:.72rem; color:var(--muted); margin-top:4px; } .qb-hint a { font-weight:600; }
  dialog.qb-dlg { border:0; border-radius:16px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.qb-dlg * { box-sizing:border-box; } dialog.qb-dlg::backdrop { background:rgba(17,24,39,.45); }
  .qb-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .qb-dlg .b { position:static; border-radius:0;  padding:14px 18px; font-size:.84rem; } .qb-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .qb-dlg .mz-btn { height:34px; }
  .qb-dlg select, .qb-dlg textarea { width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 10px; font:inherit; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz qb">
      <div class="mz-hero">
        <div><h1>{{ $isNew ? 'New quotation' : $q->quotation_no }} @if(!$isNew)<span class="qb-pill {{ $stCls[$status] ?? '' }}" style="vertical-align:middle;margin-left:6px">{{ str_replace(' - internal', '', $status) }}</span>@endif</h1>
          <p>{{ $isNew ? 'Choose the client, add a line for each mark and service; fees and VAT fill in from the job type' : collect([$q->customer->name ?? null, 'by ' . ($q->user->name ?? '–'), $q->approver ? 'approver ' . $q->approver->name : null, 'client: ' . ($q->customer_status ?: 'Not Sent')])->filter()->implode(' · ') }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('quotations.index') }}"><i class="mdi mdi-arrow-left"></i> Quotations</a>
          @if(!$isNew)
            <a class="mz-hb" href="{{ route('quotations.audit.logs', $q->id) }}"><i class="mdi mdi-history"></i> History</a>
            @if($status === 'Approved - internal')<a class="mz-hb" href="{{ route('quotations.proposal.pdf', $q->id) }}" target="_blank"><i class="mdi mdi-file-pdf-box"></i> Proposal</a>@endif
          @endif
        </div>
      </div>

      @foreach(['success' => 'ok', 'info' => 'info', 'error' => 'err'] as $k => $cls)@if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if(!$isNew && $status === 'Revision Required' && $q->revision_remarks)<div class="mz-alert info"><b>Sent back for changes:</b> {{ $q->revision_remarks }}</div>@endif
      @if(!$isNew && $status === 'Rejected' && $q->rejection_remarks)<div class="mz-alert err"><b>Rejected:</b> {{ $q->rejection_remarks }}</div>@endif
      @if(!$isNew && $status === 'Approved - internal')<div class="mz-alert info">Approved. When the client accepts, tick the stages they approved and click <b>Approve stages &amp; create job</b>.</div>@endif

      <form method="POST" id="qbForm" action="{{ $isNew ? route('quotations.store') : route('quotations.update', $q->id) }}">
        @csrf @if(!$isNew) @method('PUT') <input type="hidden" name="status" value="{{ $q->status }}"><input type="hidden" name="customer_status" value="{{ $q->customer_status }}"> @endif
        <input type="hidden" name="action" id="qbAction" value="update">
        <div id="qbHidden"></div>
        <div class="qb-grid">
          <div>
            <div class="qb-card"><h3><i class="mdi mdi-account-tie-outline"></i> Client</h3>
              <div class="qb-body qb-f">
                <div class="w2"><span class="qb-l">Client *</span>
                  <div class="qb-cb" id="qbCust"><input class="qb-in" type="text" placeholder="Search clients…" autocomplete="off" @disabled($readOnly)><ul></ul></div>
                  <input type="hidden" name="customer_id" id="qbCustId" required>
                </div>
                <div><span class="qb-l">Contact person</span><select name="contact_person_id" id="qbContact" @disabled($readOnly)><option value="">–</option></select></div>
                <div><span class="qb-l">Valid until</span><input class="qb-in" type="date" name="valid_until" value="{{ $q && $q->valid_until ? \Carbon\Carbon::parse($q->valid_until)->format('Y-m-d') : now()->addDays(30)->format('Y-m-d') }}" @readonly($readOnly)></div>
                <div><span class="qb-l">Fast track</span>
                  <div class="qb-seg"><label><input type="radio" name="fast_track" value="No" @checked(($q->fast_track ?? 'No') !== 'Yes') @disabled($readOnly)><span>No</span></label><label><input type="radio" name="fast_track" value="Yes" @checked(($q->fast_track ?? '') === 'Yes') @disabled($readOnly)><span>Yes</span></label></div>
                </div>
                <div class="w4" style="grid-column:2 / -1"><span class="qb-l">Remarks</span><textarea name="remarks" rows="1" placeholder="Shown on the quotation" @readonly($readOnly)>{{ trim((string) ($q->remarks ?? '')) }}</textarea></div>
                @if($isNew)
                  <div class="w4" id="qbCopyRow" style="display:none"><span class="qb-l">Start from an earlier quotation of this client</span>
                    <div style="display:flex;gap:8px"><select id="qbCopySel"></select><button type="button" class="mz-btn" id="qbCopyBtn" style="height:38px;white-space:nowrap"><i class="mdi mdi-content-copy"></i> Copy its lines</button></div>
                  </div>
                @endif
              </div>
            </div>

            <div id="qbLines"></div>
            @if(!$readOnly)<button type="button" class="qb-add" id="qbAddLine"><i class="mdi mdi-plus"></i> Add a line (a mark and a service)</button>@endif
          </div>

          <div class="qb-side">
            <div class="qb-card"><h3><i class="mdi mdi-calculator-variant-outline"></i> Summary</h3>
              <div class="qb-sum" id="qbSum"></div>
              <div class="qb-acts">
                @if($isNew)
                  <button type="submit" class="mz-btn pri" data-act="update"><i class="mdi mdi-content-save-outline"></i> Save quotation</button>
                  <div class="qb-hint" style="text-align:center">It is saved as a draft; send it for approval from the quotation.</div>
                @elseif(!$readOnly)
                  @if(in_array($status, ['Draft', 'Revision Required', 'Awaiting Approval - internal', 'Approved - internal'], true))
                    <button type="submit" class="mz-btn" data-act="update"><i class="mdi mdi-content-save-outline"></i> Save changes</button>
                  @endif
                  @if(in_array($status, ['Draft', 'Revision Required'], true))
                    <button type="button" class="mz-btn pri" id="qbSend"><i class="mdi mdi-send-outline"></i> Save &amp; send for approval</button>
                  @endif
                  @if($canDecide)
                    <button type="button" class="mz-btn pri qb-dec" data-d="approve" style="background:#10b981;border-color:#10b981"><i class="mdi mdi-check"></i> Approve</button>
                    <button type="button" class="mz-btn qb-dec" data-d="revision"><i class="mdi mdi-undo-variant"></i> Send back</button>
                    <button type="button" class="mz-btn del qb-dec" data-d="reject"><i class="mdi mdi-close"></i> Reject</button>
                  @endif
                  @if($status === 'Approved - internal')
                    <button type="submit" class="mz-btn pri" data-act="approve_and_create" style="background:#10b981;border-color:#10b981"><i class="mdi mdi-briefcase-plus-outline"></i> Approve stages &amp; create job</button>
                  @endif
                @endif
              </div>
            </div>
            @if(!$isNew && $status === 'Approved - internal')
              @php $cs = $q->customer_status ?: 'Not Sent'; $csCls = ['Approved' => 'ok', 'Rejected' => 'bad', 'Sent' => 'run'][$cs] ?? ''; @endphp
              <div class="qb-card"><h3><i class="mdi mdi-account-check-outline"></i> Client <span class="qb-pill {{ $csCls }}" style="margin-left:auto">{{ $cs === 'Approved' ? 'Accepted' : ($cs === 'Rejected' ? 'Declined' : $cs) }}</span></h3>
                <div class="qb-sum" style="font-size:.8rem">
                  @foreach($answers as $an)
                    <div style="display:block"><b style="color:{{ $an->decision === 'accepted' ? '#12805c' : '#c2362f' }}">{{ ucfirst($an->decision) }} online</b> by {{ $an->name }} · {{ $an->created_at->format('d M, H:i') }}@if($an->note)<br><span style="color:#64748b">“{{ $an->note }}”</span>@endif</div>
                  @endforeach
                  @forelse($sends as $sd)
                    <div style="display:block;border-top:1px dashed #eceef4"><i class="mdi mdi-email-outline"></i> {{ $sd->created_at->format('d M, H:i') }} to {{ \Illuminate\Support\Str::limit($sd->sent_to, 40) }}<br>
                      <span style="color:{{ $sd->open_count ? '#12805c' : '#94a3b8' }}">{{ $sd->open_count ? 'Opened ' . $sd->open_count . '× · last ' . $sd->last_opened_at->diffForHumans() : 'Not opened yet' }}</span></div>
                  @empty
                    <div style="display:block;color:#64748b">Not emailed from here yet.</div>
                  @endforelse
                </div>
                <div class="qb-acts">
                  @if(!in_array($cs, ['Approved', 'Rejected'], true))<button type="button" class="mz-btn pri" id="qbMail" @disabled(!$mailReady) title="{{ $mailReady ? '' : 'Set up Store email settings first' }}"><i class="mdi mdi-email-fast-outline"></i> Email the proposal</button>@endif
                  <a class="mz-btn" href="{{ route('quotations.print', $q->id) }}" target="_blank"><i class="mdi mdi-file-document-outline"></i> Proforma invoice</a>
                  @if(!$mailReady)<div class="qb-hint" style="text-align:center">Emailing needs the company's email account: user menu › Store email settings.</div>@endif
                </div>
              </div>
            @endif
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

@if(!$isNew && $status === 'Approved - internal')
<dialog class="qb-dlg" id="qbMailDlg" style="width:min(560px, 94vw)">
  <form method="POST" action="{{ route('quotations.email-proposal', $q->id) }}">@csrf
    <div class="h">Email proposal {{ $q->quotation_no }}</div>
    <div class="b">
      <b style="font-size:.76rem">To</b><input class="qb-in" type="text" name="to" value="{{ $mailTo }}" required placeholder="client@example.com, another@example.com">
      <b style="font-size:.76rem;display:block;margin-top:8px">Cc</b><input class="qb-in" type="text" name="cc" placeholder="Optional">
      <b style="font-size:.76rem;display:block;margin-top:8px">Subject</b><input class="qb-in" type="text" name="subject" required value="Proposal {{ $q->quotation_no }} from {{ $company ?? '' }}">
      <b style="font-size:.76rem;display:block;margin-top:8px">Message</b><textarea name="message" rows="5" style="height:auto">Please find attached our proposal {{ $q->quotation_no }}@if($q->valid_until), valid until {{ \Carbon\Carbon::parse($q->valid_until)->format('d F Y') }}@endif. You can read it and accept it online with the button in this email.</textarea>
      <div class="qb-hint">The proposal PDF is attached. The email has a button to the client's page where they accept or decline; you see here when it is opened and answered.</div>
    </div>
    <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-send-outline"></i> Send</button></div>
  </form>
</dialog>
@endif
@if(!$isNew)
<dialog class="qb-dlg" id="qbSendDlg"><div class="h">Send for approval</div>
  <div class="b">The changes are saved first.<br><br><b style="font-size:.76rem">Approver</b>
    <select id="qbApprover"><option value="">Choose the approver</option>@foreach($approvers as $u)<option value="{{ $u->id }}" @selected($q->approver_id == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
  <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="button" class="mz-btn pri" id="qbSendGo"><i class="mdi mdi-send-outline"></i> Send</button></div>
</dialog>
<dialog class="qb-dlg" id="qbDecDlg">
  <form method="POST" action="{{ route('quotations.decide', $q->id) }}">@csrf<input type="hidden" name="decision">
    <div class="h" data-t></div>
    <div class="b"><div data-m></div><textarea name="remarks" rows="3" style="margin-top:8px"></textarea></div>
    <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="submit" class="mz-btn pri" data-go></button></div>
  </form>
</dialog>
@endif
@endsection

@section('script')
<script>
(function () {
  var B = @json($boot), dec = B.dec;
  var cat = {}; B.catalog.forEach(function (t) { cat[t.id] = t; });
  var classes = {}; B.classes.forEach(function (c) { classes[c.id] = c; });
  var customers = @json($customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());
  var cust = { id: B.customer, trademarks: [], contacts: [] };
  var lines = (B.lines || []).map(function (l) { l.key = Math.random().toString(36).slice(2); return l; });
  var removed = [];
  var fmt = function (v) { return (+v || 0).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var gov = function (g) { return /gov|official|ministry|moe|registry|authority/i.test(g || ''); };
  var ro = B.readOnly;

  // ---------------- client
  var cb = document.getElementById('qbCust'), ci = cb.querySelector('input'), cl = cb.querySelector('ul'), cid = document.getElementById('qbCustId');
  function listCust() {
    var v = ci.value.trim().toLowerCase(), hit = customers.filter(function (c) { return !v || c.name.toLowerCase().indexOf(v) >= 0; }).slice(0, 60);
    cl.innerHTML = hit.map(function (c, i) { return '<li data-id="' + c.id + '"' + (i ? '' : ' class="on"') + '>' + esc(c.name) + '</li>'; }).join('') || '<li style="color:#94a3b8">No client found</li>';
    cl.style.display = 'block';
  }
  ci.addEventListener('focus', listCust); ci.addEventListener('input', function () { cid.value = ''; listCust(); });
  ci.addEventListener('keydown', function (e) {
    var on = cl.querySelector('li.on'); if (!on) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var n = e.key === 'ArrowDown' ? on.nextElementSibling : on.previousElementSibling; if (n) { on.classList.remove('on'); n.classList.add('on'); n.scrollIntoView({ block: 'nearest' }); } }
    if (e.key === 'Enter') { e.preventDefault(); if (on.dataset.id) pickCust(+on.dataset.id); }
  });
  cl.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-id]'); if (li) pickCust(+li.dataset.id); });
  ci.addEventListener('blur', function () { setTimeout(function () { cl.style.display = 'none'; var c = customers.find(function (x) { return x.id === +cid.value; }); ci.value = c ? c.name : ''; }, 150); });
  function pickCust(id, keepContact) {
    var c = customers.find(function (x) { return x.id === id; }); if (!c) return;
    var changed = cust.id && cust.id !== id;
    cust.id = id; cid.value = id; ci.value = c.name; cl.style.display = 'none';
    fetch(B.customerUrl.replace('__ID__', id), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      cust.trademarks = d.trademarks || []; cust.contacts = d.contacts || [];
      var cs = document.getElementById('qbContact');
      cs.innerHTML = '<option value="">–</option>' + cust.contacts.map(function (x) { return '<option value="' + x.id + '">' + esc(x.name) + '</option>'; }).join('');
      if (keepContact && B.contact) cs.value = B.contact; else if (cust.contacts.length === 1) cs.value = cust.contacts[0].id;
      var cr = document.getElementById('qbCopyRow');
      if (cr) { cr.style.display = (d.quotations || []).length ? '' : 'none'; document.getElementById('qbCopySel').innerHTML = (d.quotations || []).map(function (x) { return '<option value="' + x.id + '">' + esc(x.quotation_no) + ' · ' + String(x.created_at).slice(0, 10) + '</option>'; }).join(''); }
      if (changed) lines.forEach(function (l) { if (!l.detail_id) l.trademark_id = null; });
      if (!lines.length && !ro) addLine();
      render();
    });
  }

  // ---------------- lines
  function blankActs(jobId, currency) {
    var t = cat[jobId]; if (!t) return [];
    return t.acts.map(function (a) { return { id: null, activity_id: a.activity_id, group_id: a.group_id, name: a.name, group: a.group, vat: a.vat, cost: a.cost,
      amount: a.include ? a.cost : 0, vat_type: a.vat > 0 ? 'vat' : 'no_vat', currency_id: currency, status: 'Pending', include: a.include, approved: false }; });
  }
  function addLine(copy) {
    var l = { key: Math.random().toString(36).slice(2), detail_id: null, job_id: copy ? copy.job_id : '', trademark_id: copy ? copy.trademark_id : null, country_id: copy ? copy.country_id : null,
              class_id: copy ? copy.class_id : null, class_description: copy ? copy.class_description : '', currency_id: (copy && copy.currency_id) || B.defaultCurrency, acts: [] };
    if (l.job_id) { l.acts = blankActs(l.job_id, l.currency_id); if (copy && copy.activities) l.acts.forEach(function (a) { var c = copy.activities.find(function (x) { return +x.activity_id === +a.activity_id; }); if (c) { a.amount = +c.amount || 0; a.vat_type = c.vat_type || a.vat_type; } }); }
    lines.push(l); render();
  }
  function opt(list, val, label, empty) {
    return (empty !== false ? '<option value="">' + (empty || '–') + '</option>' : '') + list.map(function (x) { return '<option value="' + x.id + '"' + (+val === +x.id ? ' selected' : '') + '>' + esc(label(x)) + '</option>'; }).join('');
  }
  function lineTotals(l) {
    var s = { sub: 0, vat: 0, prof: 0, gov: 0 };
    l.acts.forEach(function (a) { if (!a.include) return; var amt = +a.amount || 0, tax = a.vat_type === 'vat' ? amt * a.vat / 100 : 0; s.sub += amt; s.vat += tax; if (gov(a.group)) s.gov += amt; else s.prof += amt; });
    return s;
  }
  function render() {
    var box = document.getElementById('qbLines'), types = B.catalog.filter(function (t) { return t.active || lines.some(function (l) { return +l.job_id === +t.id; }); });
    box.innerHTML = lines.map(function (l, i) {
      var s = lineTotals(l), locked = ro || !!l.has_job, hidden = l.acts.filter(function (a) { return !a.include; }).length;
      var cls = classes[l.class_id];
      return '<div class="qb-line" data-k="' + l.key + '">' +
        '<div class="qb-lh"><span class="n">' + (i + 1) + '</span>' +
          '<select data-f="job_id" ' + (l.detail_id || ro ? 'disabled' : '') + ' required>' + opt(types, l.job_id, function (t) { return t.name; }, 'Choose the service (job type)') + '</select>' +
          '<span class="sp"></span><span class="tot">' + fmt(s.sub + s.vat) + '</span>' +
          (locked ? '' : '<button type="button" class="qb-x" data-rm title="Remove this line"><i class="mdi mdi-trash-can-outline"></i></button>') + '</div>' +
        '<div class="qb-body qb-f">' +
          '<div><span class="qb-l">Trademark</span><select data-f="trademark_id" ' + (ro ? 'disabled' : '') + '>' + opt(cust.trademarks, l.trademark_id, function (t) { return t.trademark; }, cust.id ? 'Choose the mark' : 'Choose the client first') + '</select>' +
            (cust.id && !ro ? '<div class="qb-hint"><a href="' + B.newTmUrl + '?customer_id=' + cust.id + '" target="_blank">+ New trademark</a> · <a href="#" data-reload>reload</a></div>' : '') + '</div>' +
          '<div><span class="qb-l">Country</span><select data-f="country_id" ' + (ro ? 'disabled' : '') + '>' + opt(B.countries, l.country_id, function (c) { return c.name; }) + '</select></div>' +
          '<div><span class="qb-l">Class</span><select data-f="class_id" ' + (ro ? 'disabled' : '') + '>' + opt(B.classes, l.class_id, function (c) { return 'Class ' + c.name; }) + '</select></div>' +
          '<div><span class="qb-l">Currency</span><select data-f="currency_id" ' + (ro ? 'disabled' : '') + '>' + opt(B.currencies, l.currency_id, function (c) { return c.code; }, false) + '</select></div>' +
          (l.class_id ? '<div class="w4"><span class="qb-l">Goods / services covered</span><textarea data-f="class_description" rows="2" ' + (ro ? 'readonly' : '') + ' placeholder="' + esc(cls ? cls.description || '' : '') + '">' + esc(l.class_description || '') + '</textarea></div>' : '') +
        '</div>' +
        (l.acts.length ? '<div style="overflow-x:auto"><table class="qb-tbl"><thead><tr><th>Stage</th>' + (B.status === 'Approved - internal' ? '<th>Client approved</th>' : '') + '<th class="r">Amount</th><th>VAT</th><th class="r">VAT amt</th><th class="r">Total</th></tr></thead><tbody>' +
          l.acts.map(function (a, j) {
            if (!a.include) return '';
            var amt = +a.amount || 0, tax = a.vat_type === 'vat' ? amt * a.vat / 100 : 0, ok = /^approved$/i.test(a.status), lk = ro || ok;
            return '<tr data-j="' + j + '"><td class="nm"><b>' + esc(a.name) + '</b>' + (a.group ? '<span class="qb-g ' + (gov(a.group) ? 'gov' : '') + '">' + esc(a.group) + '</span>' : '') + (a.cost && Math.abs(a.cost - amt) > 0.004 ? '<small>standard fee ' + fmt(a.cost) + '</small>' : '') + '</td>' +
              (B.status === 'Approved - internal' ? '<td>' + (ok ? '<span class="qb-ok">✓ approved</span>' : (a.id ? '<label class="qb-vat"><input type="checkbox" data-ap ' + (a.approved ? 'checked' : '') + '> Approve</label>' : '')) + '</td>' : '') +
              '<td class="r"><input class="qb-in amt" type="number" step="0.01" min="0" data-amt value="' + amt + '" ' + (lk ? 'readonly' : '') + '></td>' +
              '<td>' + (a.vat > 0 ? '<label class="qb-vat"><input type="checkbox" data-vat ' + (a.vat_type === 'vat' ? 'checked' : '') + (lk ? ' disabled' : '') + '> ' + a.vat + '%</label>' : '<small style="color:#94a3b8">none</small>') + '</td>' +
              '<td class="r">' + fmt(tax) + '</td><td class="r"><b>' + fmt(amt + tax) + '</b></td></tr>';
          }).join('') + '</tbody></table></div>' + (hidden ? '<div class="qb-hid"><i class="mdi mdi-eye-off-outline"></i> ' + hidden + ' internal stage' + (hidden === 1 ? ' is' : 's are') + ' not shown on the quotation.</div>' : '')
        : (l.job_id ? '<div class="qb-hid">This service has no stages. Set them up under Job types.</div>' : '')) +
      '</div>';
    }).join('');
    summary();
  }
  function summary() {
    var t = { sub: 0, vat: 0, prof: 0, gov: 0 }, n = 0;
    lines.forEach(function (l) { var s = lineTotals(l); t.sub += s.sub; t.vat += s.vat; t.prof += s.prof; t.gov += s.gov; if (l.job_id) n++; });
    var c = B.currencies.find(function (x) { return lines[0] && +x.id === +lines[0].currency_id; }) || B.currencies.find(function (x) { return +x.id === +B.defaultCurrency; });
    document.getElementById('qbSum').innerHTML =
      '<div><span>Lines</span><span>' + n + '</span></div>' +
      (t.gov ? '<div><span>Professional fees</span><span>' + fmt(t.prof) + '</span></div><div><span>Government / official fees</span><span>' + fmt(t.gov) + '</span></div>' : '') +
      '<div><span>Subtotal</span><span>' + fmt(t.sub) + '</span></div><div><span>VAT</span><span>' + fmt(t.vat) + '</span></div>' +
      '<div class="t"><span>Total' + (c ? ' (' + esc(c.code) + ')' : '') + '</span><span>' + fmt(t.sub + t.vat) + '</span></div>';
  }
  function lineOf(el) { var k = el.closest('[data-k]').dataset.k; return lines.find(function (l) { return l.key === k; }); }
  var lb = document.getElementById('qbLines');
  lb.addEventListener('change', function (e) {
    var el = e.target, l = lineOf(el); if (!l) return;
    if (el.dataset.f) {
      var v = el.value === '' ? null : el.value; l[el.dataset.f] = v;
      if (el.dataset.f === 'job_id') l.acts = blankActs(v, l.currency_id);
      if (el.dataset.f === 'currency_id') l.acts.forEach(function (a) { a.currency_id = v; });
      if (el.dataset.f === 'trademark_id' && v) { var tm = cust.trademarks.find(function (t) { return +t.id === +v; }); if (tm) { if (tm.class_id && !l.class_id) { l.class_id = tm.class_id; if (!l.class_description) l.class_description = (classes[tm.class_id] || {}).description || ''; } if (tm.country_id && !l.country_id) l.country_id = tm.country_id; } }
      if (el.dataset.f === 'class_id' && v && !l.class_description) { l.class_description = (classes[v] || {}).description || ''; }
      if (el.dataset.f !== 'class_description') render(); else summary();
      return;
    }
    var tr = el.closest('tr[data-j]'); if (!tr) return; var a = l.acts[+tr.dataset.j];
    if (el.matches('[data-vat]')) { a.vat_type = el.checked ? 'vat' : 'no_vat'; render(); }
    if (el.matches('[data-ap]')) { a.approved = el.checked; }
  });
  lb.addEventListener('input', function (e) {
    var el = e.target; if (el.dataset.f === 'class_description') { lineOf(el).class_description = el.value; return; }
    if (!el.matches('[data-amt]')) return; var l = lineOf(el), tr = el.closest('tr'), a = l.acts[+tr.dataset.j]; a.amount = el.value;
    var amt = +el.value || 0, tax = a.vat_type === 'vat' ? amt * a.vat / 100 : 0; tr.children[tr.children.length - 2].textContent = fmt(tax); tr.lastChild.innerHTML = '<b>' + fmt(amt + tax) + '</b>';
    var s = lineTotals(l); el.closest('.qb-line').querySelector('.tot').textContent = fmt(s.sub + s.vat); summary();
  });
  lb.addEventListener('click', function (e) {
    if (e.target.closest('[data-rm]')) { var l = lineOf(e.target); if (!confirm('Remove line ' + (lines.indexOf(l) + 1) + '?')) return; if (l.detail_id) removed.push(l.detail_id); lines.splice(lines.indexOf(l), 1); render(); }
    if (e.target.closest('[data-reload]')) { e.preventDefault(); pickCust(cust.id, true); }
  });
  var al = document.getElementById('qbAddLine'); if (al) al.addEventListener('click', function () { addLine(); });
  var cpb = document.getElementById('qbCopyBtn');
  if (cpb) cpb.addEventListener('click', function () {
    fetch(B.copyUrl.replace('__ID__', document.getElementById('qbCopySel').value), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.success) return alert('That quotation could not be copied.');
      lines = lines.filter(function (l) { return l.job_id; });
      (d.details || []).forEach(function (x) { addLine(x); });
      if (d.remarks && !document.querySelector('[name=remarks]').value) document.querySelector('[name=remarks]').value = d.remarks;
    });
  });

  // ---------------- submit
  var form = document.getElementById('qbForm');
  function fields() {
    var h = [], add = function (n, v) { h.push('<input type="hidden" name="' + n + '" value="' + esc(v == null ? '' : v) + '">'); };
    removed.forEach(function (id) { add('removed_details[]', id); });
    lines.filter(function (l) { return l.job_id; }).forEach(function (l, i) {
      var p = 'jobs[' + i + ']';
      if (l.detail_id) add(p + '[detail_id]', l.detail_id);
      ['job_id', 'trademark_id', 'country_id', 'class_id', 'class_description', 'currency_id'].forEach(function (f) { add(p + '[' + f + ']', l[f]); });
      l.acts.forEach(function (a, j) {
        var q = p + '[activities][' + j + ']', amt = a.include ? (+a.amount || 0) : 0, tax = a.include && a.vat_type === 'vat' ? Math.round(amt * a.vat) / 100 : 0;
        if (a.id) add(q + '[id]', a.id);
        add(q + '[activity_id]', a.activity_id); add(q + '[group_id]', a.group_id); add(q + '[vat_percentage]', a.vat); add(q + '[cost]', a.cost);
        add(q + '[amount]', amt.toFixed(2)); add(q + '[tax]', tax.toFixed(2)); add(q + '[total_amount]', (amt + tax).toFixed(2));
        add(q + '[currency_id]', a.currency_id || l.currency_id); add(q + '[vat_type]', a.include ? a.vat_type : 'no_vat'); add(q + '[status]', a.status || 'Pending');
        if (a.approved) add(q + '[approved]', 1);
      });
    });
    document.getElementById('qbHidden').innerHTML = h.join('');
  }
  function check() {
    if (!cid.value) { alert('Choose the client.'); ci.focus(); return false; }
    if (!lines.some(function (l) { return l.job_id; })) { alert('Add at least one line with a service.'); return false; }
    return true;
  }
  var clicked = 'update';
  form.querySelectorAll('button[type=submit][data-act]').forEach(function (b) { b.addEventListener('click', function () { clicked = b.dataset.act; }); });
  form.addEventListener('submit', function (e) {
    if (!check()) { e.preventDefault(); return; }
    if (clicked === 'approve_and_create' && !lines.some(function (l) { return l.acts.some(function (a) { return a.approved; }); })) { e.preventDefault(); alert('Tick the stages the client approved.'); return; }
    document.getElementById('qbAction').value = clicked; fields();
  });

  // send for approval: save, then send
  var sd = document.getElementById('qbSendDlg');
  document.querySelectorAll('dialog [data-x]').forEach(function (x) { x.addEventListener('click', function () { x.closest('dialog').close(); }); });
  var sb = document.getElementById('qbSend'); if (sb) sb.addEventListener('click', function () { if (check()) sd.showModal(); });
  var sg = document.getElementById('qbSendGo');
  if (sg) sg.addEventListener('click', function () {
    var ap = document.getElementById('qbApprover').value; if (!ap) return alert('Choose the approver.');
    sg.disabled = true; document.getElementById('qbAction').value = 'update'; fields();
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'text/html' } }).then(function (r) {
      if (!r.ok) throw new Error('save');
      document.getElementById('qbAction').value = 'send_for_approval';
      var x = document.createElement('input'); x.type = 'hidden'; x.name = 'approver_id'; x.value = ap; form.appendChild(x);
      document.getElementById('qbHidden').innerHTML = ''; HTMLFormElement.prototype.submit.call(form);
    }).catch(function () { sg.disabled = false; alert('The changes could not be saved. Save them first, then send.'); });
  });
  var md = document.getElementById('qbMailDlg'), mb = document.getElementById('qbMail');
  if (md && mb) mb.addEventListener('click', function () { md.showModal(); });
  // approver decision
  var dd = document.getElementById('qbDecDlg');
  document.querySelectorAll('.qb-dec').forEach(function (b) { b.addEventListener('click', function () {
    var d = b.dataset.d, f = dd.querySelector('form'); f.decision.value = d;
    dd.querySelector('[data-t]').textContent = { approve: 'Approve the quotation', revision: 'Send back for changes', reject: 'Reject the quotation' }[d];
    dd.querySelector('[data-m]').textContent = d === 'approve' ? 'Optional note:' : (d === 'revision' ? 'What needs to change?' : 'Why is it rejected?');
    f.remarks.required = d !== 'approve'; dd.querySelector('[data-go]').textContent = { approve: 'Approve', revision: 'Send back', reject: 'Reject' }[d];
    dd.showModal();
  }); });

  if (B.customer) pickCust(+B.customer, true); else render();
})();
</script>
@endsection
