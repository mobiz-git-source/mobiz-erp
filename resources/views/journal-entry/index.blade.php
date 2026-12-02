@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $rows = collect($journals);
    $live = $rows->where('status', '<>', 0);
    $month = $live->filter(fn ($j) => $j->date >= now()->startOfMonth()->toDateString());
    $cxCount = $rows->where('status', 0)->count();
@endphp
<style>
  .jl-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .jl-q { position:relative; flex:1 1 280px; max-width:420px; }
  .jl-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
  .jl-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .jl-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .jl-chip { height:30px; padding:0 12px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569; cursor:pointer; }
  .jl-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .jl-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .jl-tbl tr.cx td { color:#9aa1ad; } .jl-tbl tr.cx td.n { text-decoration:line-through; }
  .jl-tbl .no a { color:var(--ink); font-weight:700; } .jl-tbl .no a:hover { color:var(--accent); }
  .jl-nar { max-width:420px; white-space:normal !important; }
  .jl-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .jl-act .mz-btn { height:26px; } .jl-act .ic { width:26px; padding:0; justify-content:center; font-size:.9rem; }
  .jl-act .del { color:var(--bad) !important; border-color:#f3d3d3; } .jl-act .del:hover { background:var(--bad-soft); }
  .jl-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; }
  .jl-pill.ok { background:var(--good-soft); color:var(--good); } .jl-pill.bad { background:var(--bad-soft); color:var(--bad); }
  .je-md .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .je-md .modal-header { background:linear-gradient(135deg,#3730a3,#4f46e5); color:#fff; border:0; padding:13px 18px; }
  .je-md .modal-title { color:#fff; font-weight:700; font-size:1rem; }
  .je-md .close, .je-md .btn-close { color:#fff; opacity:.85; text-shadow:none; filter:none; background:none; border:0; font-size:1.4rem; }
  .je-md label { font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; }
  .je-md .form-control { border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; }
  .je-md .modal-footer .btn { border-radius:9px; font-weight:600; font-size:.84rem; }
  .je-mt { width:100%; border-collapse:collapse; font-size:.82rem; }
  .je-mt th { background:#f7f8fb; color:#8a93a3; font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:8px 10px; border-bottom:1px solid #eceef3; text-align:left; }
  .je-mt td { padding:8px 10px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Journal entries</h1><p>Manual double-entry postings to the GL</p></div>
        <div class="mz-right">
          <a href="{{ route('journal.operation.report') }}" class="mz-hb"><i class="mdi mdi-file-chart"></i> Journal report</a>
          <a href="{{ route('journal.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New journal</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif

      @if($rows->count())
        <div class="mz-kpis">
          <div class="mz-kpi"><span>This month</span><b>{{ $month->count() }}</b><small>{{ $m($month->sum('local_amount')) }} posted</small></div>
          <div class="mz-kpi"><span>All confirmed</span><b>{{ $live->count() }}</b><small>{{ $m($live->sum('local_amount')) }}</small></div>
          @if($cxCount)<div class="mz-kpi"><span>Cancelled</span><b>{{ $cxCount }}</b><small>reversed</small></div>@endif
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="jl-bar">
          <div class="jl-q"><i class="mdi mdi-magnify"></i><input type="text" id="jlQ" placeholder="Search doc no, narration, date or amount…" autocomplete="off"></div>
          <button type="button" class="jl-chip on" data-st="">All</button>
          <button type="button" class="jl-chip" data-st="2">Confirmed</button>
          @if($cxCount)<button type="button" class="jl-chip" data-st="0">Cancelled</button>@endif
          <span class="jl-cnt"><b id="jlShown">{{ $rows->count() }}</b> of {{ $rows->count() }}</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl jl-tbl" id="journalTable">
            <thead><tr><th>Date</th><th>Doc no</th><th>Narration</th><th class="n">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($rows as $journal)
                @php
                    $amt = $m($journal->local_amount);
                    $text = strtolower($journal->invoice_no . ' ' . $journal->reversal_invoice_no . ' ' . $journal->narration . ' ' . sys_date($journal->date) . ' ' . $journal->date . ' ' . str_replace(',', '', $amt));
                @endphp
                <tr class="{{ $journal->status == 0 ? 'cx' : '' }}" data-text="{{ $text }}" data-st="{{ $journal->status == 0 ? 0 : 2 }}" data-amt="{{ (float) $journal->local_amount }}">
                  <td>{{ sys_date($journal->date) }}</td>
                  <td class="no"><a href="{{ route('journal.view', $journal->id) }}">{{ $journal->invoice_no }}</a>@if($journal->reversal_invoice_no)<span class="mz-note">reversed by {{ $journal->reversal_invoice_no }}</span>@endif</td>
                  <td class="jl-nar">{{ $journal->narration }}</td>
                  <td class="n"><b>{{ $amt }}</b>@if(($journal->currency->currency ?? null) && (float) $journal->ex_rate != 1)<span class="mz-note">{{ $journal->currency->currency }} {{ $m($journal->doc_amount) }} @ {{ $journal->ex_rate }}</span>@endif</td>
                  <td>@if($journal->status == 0)<span class="jl-pill bad">Cancelled</span>@else<span class="jl-pill ok">Confirmed</span>@endif</td>
                  <td><span class="jl-act">
                    <a class="mz-btn" href="{{ route('journal.view', $journal->id) }}">View</a>
                    @if($journal->status == 2)
                      <button type="button" class="mz-btn del" data-cancel="{{ $journal->id }}" data-no="{{ $journal->invoice_no }}" data-date="{{ \Carbon\Carbon::parse($journal->date)->format('Y-m-d') }}">Cancel</button>
                    @elseif($journal->status == 0)
                      <button type="button" class="mz-btn ic" data-log="{{ $journal->id }}" data-no="{{ $journal->invoice_no }}" title="Audit log"><i class="mdi mdi-history"></i></button>
                    @endif
                  </span></td>
                </tr>
              @empty
                <tr><td colspan="6" class="mz-empty">No journal entries yet.</td></tr>
              @endforelse
              <tr id="jlNone" style="display:none"><td colspan="6" class="mz-empty">No journal matches.</td></tr>
            </tbody>
            @if($rows->count())
              <tfoot><tr><td colspan="3" id="jlFootL">Total confirmed</td><td class="n" id="jlFoot">{{ $m($live->sum('local_amount')) }}</td><td colspan="2"></td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade je-md" id="cancelReasonModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form method="POST" id="cancelForm">
      @csrf
      <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">
      <input type="hidden" name="journal_id" id="journal_id">
      <input type="hidden" name="invoice_no" id="cancel_invoice_no">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Cancel journal <span id="cancelNo"></span></h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">&times;</button></div>
        <div class="modal-body">
          <div class="mb-2"><label>Reversal date (the journal's date)</label><input type="date" name="cancel_date" id="cancel_date" class="form-control" required readonly></div>
          <div class="mb-1"><label for="cancel_reason">Reason</label><textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" required></textarea></div>
          <div style="font-size:.78rem;color:#6b7385;margin-top:8px">Every line is reversed in the GL under a new reversal number.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light border" data-dismiss="modal" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-danger">Cancel journal</button></div>
      </div>
    </form>
  </div>
</div>

<div class="modal fade je-md" id="auditLogModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="auditLogLabel">Audit log</h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal">&times;</button></div>
      <div class="modal-body" id="auditLogContent"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var DEC = {{ $dec }};
  var R = { cancel: {!! json_encode(route('journal.cancel', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, log: {!! json_encode(url('journal/audit-log'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!} };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var rows = Array.prototype.slice.call(document.querySelectorAll('#journalTable tbody tr[data-text]')), st = '';
  function apply() {
    var q = document.getElementById('jlQ').value.trim().toLowerCase().replace(/,/g, ''), n = 0, tot = 0;
    rows.forEach(function (r) {
      var ok = (!q || r.dataset.text.indexOf(q) !== -1) && (st === '' || r.dataset.st === st);
      r.style.display = ok ? '' : 'none';
      if (ok) { n++; if (r.dataset.st !== '0') tot += +r.dataset.amt; }
    });
    document.getElementById('jlShown').textContent = n;
    document.getElementById('jlNone').style.display = rows.length && !n ? '' : 'none';
    var f = document.getElementById('jlFoot'); if (f) f.textContent = tot.toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  }
  document.getElementById('jlQ').addEventListener('input', apply);
  document.querySelectorAll('.jl-chip').forEach(function (c) { c.addEventListener('click', function () { st = c.dataset.st; document.querySelectorAll('.jl-chip').forEach(function (x) { x.classList.toggle('on', x === c); }); apply(); }); });

  var uuid = function () { return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16); }); };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cancel]');
    if (b) {
      $('#journal_id').val(b.dataset.cancel); $('#cancel_invoice_no').val(b.dataset.no); $('#cancelNo').text(b.dataset.no);
      $('#cancel_reason').val(''); $('#cancel_date').val(b.dataset.date); $('#cancel_idempotency_token').val(uuid());
      $('#cancelForm').attr('action', R.cancel.replace('__ID__', b.dataset.cancel));
      $('#cancelReasonModal').modal('show'); return;
    }
    b = e.target.closest('[data-log]');
    if (b) {
      $('#auditLogLabel').text('Audit log · ' + b.dataset.no);
      $('#auditLogContent').html('<p style="text-align:center;color:#8a93a3">Loading…</p>');
      $('#auditLogModal').modal('show');
      fetch(R.log + '/' + b.dataset.log, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        $('#auditLogContent').html(d.success && d.logs.length ? '<table class="je-mt"><thead><tr><th>Reference</th><th>Reason</th><th>User</th><th>Date</th><th>Time</th></tr></thead><tbody>' +
          d.logs.map(function (l) { return '<tr><td>' + esc(l.reference_no) + '</td><td>' + esc(l.remarks) + '</td><td>' + esc(l.user) + '</td><td>' + esc(l.date) + '</td><td>' + esc(l.time) + '</td></tr>'; }).join('') + '</tbody></table>'
          : '<p style="text-align:center;color:#8a93a3">No audit logs for this journal.</p>');
      }).catch(function () { $('#auditLogContent').html('<p style="text-align:center;color:#dc2626">Error loading the audit log.</p>'); });
    }
  });
  $('#cancelForm').on('submit', function () { $(this).find('button[type=submit]').prop('disabled', true).text('Cancelling…'); });
})();
</script>
@endsection
