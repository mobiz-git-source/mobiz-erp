@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
@php
  $dec = $currencyDecimals ?? 2;
  $outstanding = $outstanding ?? collect();
  $rows = $discounts->map(function ($r) use ($outstanding, $dec) {
      $o = $outstanding->get($r->id);
      $open = ($o && (int) $o->status === 1) ? round((float) $o->amount - (float) $o->paid, $dec) : 0;
      $r->open_amount = max($open, 0);
      $r->io_id = $o->id ?? null;
      $r->state = (string) $r->status === '1' ? 'draft' : ((string) $r->status === '0' ? 'cancelled' : ($open > 0 ? 'open' : 'settled'));
      return $r;
  });
  $cnt = $rows->countBy('state');
  $openTotal = $rows->where('state', 'open')->sum('open_amount');
@endphp
<style>
  .cn-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .cn-bar input { height:34px; flex:1 1 260px; max-width:380px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.82rem; outline:none; }
  .cn-bar input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .cn-chip { height:30px; padding:0 12px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569; cursor:pointer; }
  .cn-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .cn-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .cn-tbl td { vertical-align:middle; }
  .cn-tbl tr.cx td { color:#9aa1ad; }
  .cn-ref { color:var(--accent); font-weight:700; cursor:pointer; }
  .cn-ref:hover { text-decoration:underline; }
  .cn-nar { width:230px; max-width:230px; min-width:160px; white-space:normal !important; overflow-wrap:anywhere; word-break:break-word; font-size:.76rem; color:#64748b; }
  .cn-tbl td.n { white-space:nowrap; }
  .cn-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .cn-act .mz-btn { height:26px; }
  .cn-act .go { background:var(--amber-soft); border-color:#f3dfb5; color:var(--amber) !important; }
  .cn-act .dz { color:#dc2626 !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>Customer debit notes</h1><p>An open debit note is collected like an invoice — or settled with the customer's credit notes / sales returns with <b>Allocate</b></p></div>
        <div class="mz-right">
          <a href="{{ route('customer-debit-note.drafts') }}" class="mz-hb"><i class="mdi mdi-file-document-edit"></i> Drafts</a>
          <a href="{{ route('customer-debit-note.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New debit note</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Debit notes</span><b>{{ $rows->count() }}</b></div>
        @if($cnt->get('open'))<div class="mz-kpi amber"><span>Open, still to collect ({{ $cnt->get('open') }})</span><b>{{ number_format($openTotal, $dec) }}</b></div>@endif
        @if($cnt->get('draft'))<div class="mz-kpi"><span>Drafts</span><b>{{ $cnt->get('draft') }}</b></div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="cn-bar">
          <input type="text" id="cnQ" placeholder="Search reference, customer, narration or amount…" autocomplete="off">
          <button type="button" class="cn-chip on" data-st="">All</button>
          @if($cnt->get('open'))<button type="button" class="cn-chip" data-st="open">Open</button>@endif
          @if($cnt->get('settled'))<button type="button" class="cn-chip" data-st="settled">Settled</button>@endif
          @if($cnt->get('draft'))<button type="button" class="cn-chip" data-st="draft">Draft</button>@endif
          @if($cnt->get('cancelled'))<button type="button" class="cn-chip" data-st="cancelled">Cancelled</button>@endif
          <span class="cn-cnt" id="cnCnt">{{ $rows->count() }} notes</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl cn-tbl" id="value-table">
            <thead><tr><th>Date</th><th>Reference</th><th>Customer</th><th>Type</th><th>Narration</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Total</th><th class="n">Open</th><th>Status</th><th></th></tr></thead>
            <tbody id="cnBody">
            @forelse($rows as $row)
              <tr data-st="{{ $row->state }}" class="{{ $row->state === 'cancelled' ? 'cx' : '' }}">
                <td>{{ sys_date($row->in_date) }}</td>
                <td>
                  @if($row->state === 'draft')<b>{{ $row->invoice_no }}</b>
                  @else<span class="cn-ref" data-reference="{{ $row->invoice_no }}" title="View journal">{{ $row->invoice_no }}</span>@endif
                </td>
                <td style="white-space:normal"><b>{{ $row->customer->name ?? '' }}</b></td>
                <td>{{ $row->accountHead->name ?? '' }}</td>
                <td class="cn-nar" title="{{ $row->narration }}">{{ \Illuminate\Support\Str::limit($row->narration, 60) }}</td>
                <td class="n">{{ number_format($row->amount, $dec) }}</td>
                <td class="n">{{ number_format($row->vat, $dec) }}</td>
                <td class="n"><b>{{ number_format($row->amount + $row->vat, $dec) }}</b></td>
                <td class="n">{{ $row->state === 'open' ? number_format($row->open_amount, $dec) : '' }}</td>
                <td>
                  @switch($row->state)
                    @case('open')<span class="ap-pill warn">Open</span>@break
                    @case('settled')<span class="ap-pill ok">Settled</span>@break
                    @case('draft')<span class="ap-pill mute">Draft</span>@break
                    @default<span class="ap-pill bad">Cancelled</span>
                  @endswitch
                </td>
                <td><span class="cn-act">
                  @if($row->state === 'open' && $row->io_id)
                    <a class="mz-btn go" title="Settle with this customer's credit notes / sales returns"
                       href="{{ url('advance-receipt-allocation') . '?' . http_build_query(['back' => request()->getRequestUri(), 'customer_type' => 'Individual', 'customer_id' => $row->customer_id]) }}"><i class="mdi mdi-link-variant"></i> Allocate</a>
                  @endif
                  @if($row->state === 'draft')
                    <a class="mz-btn" href="{{ route('customer-debit-note.edit', $row->id) }}">Confirm</a>
                  @endif
                  <button type="button" class="mz-btn" onclick="noteAllocations('customer-debit', {{ $row->id }})" title="How this debit note was settled"><i class="mdi mdi-format-list-checks"></i></button>
                  <a class="mz-btn" href="{{ route('customer-debit-note.print', $row->id) }}" target="_blank" title="Print"><i class="mdi mdi-printer"></i></a>
                  @if($row->state === 'cancelled')
                    <button type="button" class="mz-btn" onclick="fetchAuditLogs({{ $row->id }}, '{{ $row->invoice_no }}')" title="Audit log"><i class="mdi mdi-history"></i></button>
                  @endif
                  @if(in_array($row->state, ['open', 'settled']))
                    <button type="button" class="mz-btn dz" onclick="showCancelPopup({{ $row->id }}, 'DebitNote', '{{ \Carbon\Carbon::parse($row->in_date)->format('Y-m-d') }}', this)">Cancel</button>
                  @endif
                </span></td>
              </tr>
            @empty
              <tr><td colspan="11" class="mz-empty">No debit notes yet.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Audit log --}}
      <div class="modal fade ap-md" id="auditLogModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document"><div class="modal-content">
          <div class="modal-header"><h5 class="modal-title">Audit trail — <span id="auditLogRef"></span></h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body"><div id="auditLogContent">Loading…</div></div>
        </div></div>
      </div>

      @include('partials.note-allocations')   {{-- (2026-11-18) how the note was used --}}

      {{-- Cancel --}}
      <div class="modal fade ap-md" id="cancelModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
          <form id="cancelForm" method="POST" action="">
            @csrf
            <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">
            <div class="modal-content">
              <div class="modal-header"><h5 class="modal-title">Cancel debit note</h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button></div>
              <div class="modal-body">
                <div class="form-group mb-2"><label>Cancel date</label><input type="date" name="in_date" id="cancel_in_date" class="form-control" required readonly></div>
                <input type="hidden" name="invoice_id" id="invoice_id">
                <input type="hidden" name="action_type" id="action_type">
                <label>Reason</label>
                <textarea name="cancel_reason" class="form-control" placeholder="Why is this note being cancelled?" required></textarea>
              </div>
              <div class="modal-footer"><button type="submit" class="btn btn-danger">Confirm cancel</button></div>
            </div>
          </form>
        </div>
      </div>

      {{-- Journal --}}
      <div class="modal fade ap-md" id="journalModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
          <div class="modal-header"><h5 class="modal-title">Journal voucher</h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body"><div id="journalContent">Loading…</div></div>
        </div></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
var CN_BASE = {!! json_encode(url('/')) !!};
var CN_DEC = {{ (int) ($currencyDecimals ?? 2) }};
function cnEsc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

// Cancel: ask the server first, so a note that is allocated says why before the reason form opens.
function showCancelPopup(id, actionType, inDate, btn) {
    if (btn) { btn.disabled = true; }
    fetch(CN_BASE + '/debit-note-customer/' + id + '/check-cancellable', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .catch(function () { return { cancellable: true }; })
        .then(function (d) {
            if (btn) { btn.disabled = false; }
            if (d && d.cancellable === false) {
                var box = document.createElement('div');
                box.className = 'mz-alert err'; box.textContent = d.message || 'This debit note cannot be cancelled.';
                var card = document.querySelector('.mz-card'); card.parentNode.insertBefore(box, card);
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () { box.remove(); }, 9000);
                return;
            }
            var uuid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
            document.getElementById('cancelForm').action = CN_BASE + '/debit-note-customer/' + id + '/destroy-with-reason';
            document.getElementById('invoice_id').value = id;
            document.getElementById('action_type').value = actionType;
            document.getElementById('cancel_in_date').value = inDate;
            document.getElementById('cancel_idempotency_token').value = uuid;
            $('#cancelModal').modal('show');
        });
}

function fetchAuditLogs(id, referenceNo) {
    document.getElementById('auditLogRef').textContent = referenceNo || ('#' + id);
    var content = document.getElementById('auditLogContent');
    content.innerHTML = 'Loading…';
    $('#auditLogModal').modal('show');
    fetch(CN_BASE + '/debit-note-customer/' + id + '/audit-logs', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (data) {
            if (!data.success) { content.innerHTML = '<p style="color:#dc2626">' + cnEsc(data.message || 'Failed to load audit logs.') + '</p>'; return; }
            var rows = (data.logs || []).map(function (l) {
                return '<tr><td>' + cnEsc(l.date) + '</td><td>' + cnEsc(l.time) + '</td><td>' + cnEsc(l.user) + '</td><td>' + cnEsc(l.program) + '</td><td>' + cnEsc(l.reference_no) + '</td><td>' + cnEsc(l.remarks) + '</td><td>' + cnEsc(l.internal_remarks) + '</td></tr>';
            }).join('');
            content.innerHTML = '<table class="ap-mt" style="width:100%"><thead><tr><th>Date</th><th>Time</th><th>User</th><th>Program</th><th>Reference</th><th>Remarks</th><th>Internal remarks</th></tr></thead><tbody>'
                + (rows || '<tr><td colspan="7" class="ap-empty">No audit entries for this debit note.</td></tr>') + '</tbody></table>';
        })
        .catch(function (err) { content.innerHTML = '<p style="color:#dc2626">Error fetching audit logs: ' + cnEsc(err.message) + '</p>'; });
}

function fetchJournalDetails(referenceNo) {
    var content = document.getElementById('journalContent');
    content.innerHTML = 'Loading…';
    $('#journalModal').modal('show');
    fetch(CN_BASE + '/soa-report/journal-reference?reference_no=' + encodeURIComponent(referenceNo), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (data) {
            if (!data.success) { content.innerHTML = '<p style="color:#dc2626">' + cnEsc(data.error || 'Unknown error') + '</p>'; return; }
            var rows = data.transactions.map(function (t) {
                return '<tr><td>' + cnEsc(t.date) + '</td><td>' + cnEsc(t.account_head_name) + '</td><td>' + cnEsc(t.account_head_code) + '</td><td title="' + cnEsc(t.narration || t.description) + '" style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + cnEsc(t.narration || t.description) + '</td><td class="text-right">' + parseFloat(t.dr).toFixed(CN_DEC) + '</td><td class="text-right">' + parseFloat(t.cr).toFixed(CN_DEC) + '</td></tr>';
            }).join('');
            content.innerHTML = '<p><b>' + cnEsc(referenceNo) + '</b> · ' + data.count + ' lines</p><table class="ap-mt" style="width:100%"><thead><tr><th>Date</th><th>Account</th><th>Code</th><th>Narration</th><th class="text-right">Debit</th><th class="text-right">Credit</th></tr></thead><tbody>'
                + (rows || '<tr><td colspan="6" class="ap-empty">No transactions for this reference.</td></tr>')
                + '</tbody><tfoot><tr><th colspan="4" class="text-right">Total</th><th class="text-right">' + parseFloat(data.total_dr).toFixed(CN_DEC) + '</th><th class="text-right">' + parseFloat(data.total_cr).toFixed(CN_DEC) + '</th></tr></tfoot></table>';
        })
        .catch(function (err) { content.innerHTML = '<p style="color:#dc2626">Error fetching journal: ' + cnEsc(err.message) + '</p>'; });
}

(function () {
    var q = document.getElementById('cnQ'), cnt = document.getElementById('cnCnt'), st = '';
    var rows = Array.prototype.slice.call(document.querySelectorAll('#cnBody tr[data-st]'));
    function apply() {
        var v = q.value.trim().toLowerCase(), n = v.replace(/,/g, ''), shown = 0;
        rows.forEach(function (tr) {
            var t = tr.textContent.toLowerCase();
            var ok = (!st || tr.dataset.st === st) && (!v || t.indexOf(v) !== -1 || t.replace(/,/g, '').indexOf(n) !== -1);
            tr.style.display = ok ? '' : 'none'; if (ok) shown++;
        });
        cnt.textContent = shown + ' notes';
    }
    q.addEventListener('input', apply);
    document.querySelectorAll('.cn-chip').forEach(function (c) {
        c.addEventListener('click', function () {
            st = c.dataset.st;
            document.querySelectorAll('.cn-chip').forEach(function (x) { x.classList.toggle('on', x === c); });
            apply();
        });
    });
    document.getElementById('cnBody').addEventListener('click', function (e) {
        var r = e.target.closest('.cn-ref'); if (r) fetchJournalDetails(r.dataset.reference);
    });
})();
</script>

<script>
  // (2026-11-20) coming back to this list with the browser's Back button showed it as it was before (e.g. a credit
  // still open after it was allocated): reload it when the browser restores it from memory
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
</script>
@endsection
