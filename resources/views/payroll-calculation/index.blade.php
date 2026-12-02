@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $m = fn ($v) => number_format((float) $v, $dec);
  $years = $calculations->pluck('year')->filter()->unique()->sortDesc()->values();
  $owedTotal = $calculations->where('status', 2)->sum(fn ($c) => max(0, (float) ($c->owed ?? 0)));
  $toRemit = $calculations->filter(fn ($c) => $c->can_remit)->count();
  $drafts = $calculations->where('status', 1)->count();
@endphp
<style>
  .pc-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pc-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .pc-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.68rem; font-weight:700; white-space:nowrap; }
  .pill.ok { background:var(--good-soft); color:var(--good); } .pill.warn { background:var(--amber-soft); color:var(--amber); }
  .pill.bad { background:#fdecec; color:#b42318; } .pill.mute { background:#f1f2f4; color:#6b7280; }
  .pill.pay { background:#eef0ff; color:var(--accent); } .pill.leave { background:#e7f8fb; color:#0a7c93; }
  .pc-act { white-space:nowrap; text-align:right; }
  .pc-act a, .pc-act button { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 9px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink); margin-left:3px; cursor:pointer; text-decoration:none; }
  .pc-act .pri { background:var(--accent); border-color:var(--accent); color:#fff; }
  .pc-act .go { background:#fff6e0; border-color:#f3d48a; color:#a3730a; }
  .pc-act .del { color:#b42318; }
  .pc-act form { display:inline; margin:0; }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Payroll calculation</h1>
          <p>Monthly payroll runs and leave settlements. Confirm, export the WPS file, and remit each one — or settle it by payment voucher.</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('payroll-calculation.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New payroll</a>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok" style="margin-bottom:10px">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err" style="margin-bottom:10px">{{ $message }}</div>@endif
      @if(session('missingEntityEmployees'))
        <div class="mz-alert info" style="margin-bottom:10px"><b>WPS entity missing for:</b> {{ implode(', ', session('missingEntityEmployees')) }}</div>
      @endif
      @if(session('invalidPaymentEmployees'))
        <div class="mz-alert err" style="margin-bottom:10px"><b>Payment source cannot be Cash for these WPS employees:</b> {{ implode(', ', session('invalidPaymentEmployees')) }}</div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Runs</span><b>{{ $calculations->count() }}</b><small>{{ $calculations->where('type', 'Leave Approval')->count() }} leave settlement(s)</small></div>
        <div class="mz-kpi"><span>Draft</span><b>{{ $drafts }}</b><small>saved, not confirmed</small></div>
        <div class="mz-kpi"><span>To remit</span><b>{{ $toRemit }}</b><small>confirmed with WPS not remitted</small></div>
        <div class="mz-kpi"><span>Still owed to staff</span><b>{{ $m($owedTotal) }}</b><small>salary payable not yet paid</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="pc-f">
          <input type="search" class="fc" id="pcSearch" placeholder="Search reference, month…" style="width:220px">
          <select class="fc" id="pcType"><option value="">All types</option><option value="Payroll">Payroll</option><option value="Leave settlement">Leave settlement</option></select>
          <select class="fc" id="pcYear"><option value="">All years</option>@foreach($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach</select>
          <select class="fc" id="pcPay"><option value="">Any payment</option><option value="unpaid">Not paid</option><option value="part">Partly paid</option><option value="paid">Paid</option><option value="draft">Draft</option></select>
          <span class="cnt"><b id="pcShown">{{ $calculations->count() }}</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="pcTable">
            <thead><tr>
              <th>Reference</th><th>Type</th><th>Period</th><th>Date</th>
              <th class="n">WPS</th><th class="n">Non-WPS</th><th class="n">Net total</th>
              <th>Status</th><th>Payment</th><th></th>
            </tr></thead>
            <tbody>
            @forelse($calculations as $calc)
              @php
                $st = (int) $calc->status;
                $payKey = $st === 1 ? 'draft' : ($calc->pay_state ?? '');
              @endphp
              <tr data-type="{{ $calc->kind }}" data-year="{{ $calc->year }}" data-pay="{{ $payKey }}" data-text="{{ strtolower($calc->invoice_no . ' ' . $calc->month . ' ' . $calc->year . ' ' . $calc->narration) }}">
                <td><a href="{{ route('payroll-calculation.view', $calc->id) }}" style="font-weight:700">{{ $calc->invoice_no }}</a></td>
                <td><span class="pill {{ $calc->type === 'Leave Approval' ? 'leave' : 'pay' }}">{{ $calc->kind }}</span>
                  @if($calc->type === 'Leave Approval' && $calc->details_count)<span class="mz-sub2">{{ $calc->details_count > 0 ? \Illuminate\Support\Str::limit($calc->narration, 30) : '' }}</span>@endif</td>
                <td>{{ $calc->month }} {{ $calc->year }}</td>
                <td>{{ $calc->in_date ? sys_date($calc->in_date) : '—' }}</td>
                <td class="n">{{ (float) $calc->wpsTotal ? $m($calc->wpsTotal) : '–' }}</td>
                <td class="n">{{ (float) $calc->nonWpsTotal ? $m($calc->nonWpsTotal) : '–' }}</td>
                <td class="n"><b>{{ $m($calc->net_total) }}</b></td>
                <td>
                  @if($st === 0)<span class="pill bad">Cancelled</span>
                  @elseif($st === 1)<span class="pill warn">Draft</span>
                  @else<span class="pill ok">Posted</span>@endif
                </td>
                <td>
                  @if($st !== 2)
                    <span class="mz-sub2">—</span>
                  @elseif($calc->pay_state === 'paid')
                    <span class="pill ok">Paid</span>
                  @elseif($calc->pay_state === 'part')
                    <span class="pill warn">Partly paid</span><span class="mz-sub2">owed {{ $m($calc->owed) }}</span>
                  @elseif($calc->pay_state === 'unpaid')
                    <span class="pill bad">Not paid</span><span class="mz-sub2">owed {{ $m($calc->owed) }}</span>
                  @else
                    <span class="pill mute">{{ (int) $calc->remit_status === 1 ? 'Not remitted' : 'Remitted' }}</span>
                  @endif
                  @if($st === 2 && (float) $calc->wpsTotal > 0)
                    <span class="mz-sub2">WPS {{ (int) $calc->remit_status === 1 ? 'not remitted' : 'remitted' }}</span>
                  @endif
                </td>
                <td class="pc-act">
                  @if($st === 1)<a href="{{ route('payroll-calculation.confirm', $calc->id) }}" class="pri">Confirm</a>@endif
                  @if($calc->can_remit)<a href="{{ route('payroll-calculation.remit', $calc->id) }}" class="go"><i class="mdi mdi-bank-transfer"></i> Remit</a>@endif
                  <a href="{{ route('payroll-calculation.view', $calc->id) }}">View</a>
                  @if((float) $calc->wpsTotal > 0)<button type="button" onclick="exportWPS({{ $calc->id }}, this)"><i class="mdi mdi-file-excel"></i> WPS</button>@endif
                  @if($st === 1)
                    <form action="{{ route('payroll-calculation.destroy', $calc->id) }}" method="POST" onsubmit="return confirm('Delete payroll {{ $calc->invoice_no }}?');">
                      @csrf @method('DELETE')
                      <button type="submit" class="del">Delete</button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="10" class="mz-empty">No payroll yet.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="alertModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="modalTitle">Alert</h5>
      <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body" id="modalMessage"></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Close</button></div>
  </div></div>
</div>
@endsection

@section('script')
<script>
(function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('#pcTable tbody tr[data-type]'));
  function apply() {
    var q = document.getElementById('pcSearch').value.trim().toLowerCase(),
        t = document.getElementById('pcType').value, y = document.getElementById('pcYear').value, p = document.getElementById('pcPay').value, n = 0;
    rows.forEach(function (r) {
      var ok = (!q || r.dataset.text.indexOf(q) !== -1) && (!t || r.dataset.type === t) && (!y || r.dataset.year === y) && (!p || r.dataset.pay === p);
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('pcShown').textContent = n;
  }
  ['pcSearch', 'pcType', 'pcYear', 'pcPay'].forEach(function (id) { document.getElementById(id).addEventListener('input', apply); document.getElementById(id).addEventListener('change', apply); });
})();

function pcAlert(title, msg) {
  $('#modalTitle').text(title); $('#modalMessage').text(msg); $('#alertModal').modal('show');
}

function exportWPS(calculationId, button) {
  const originalText = button.innerHTML;
  button.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> …';
  button.disabled = true;
  fetch(`{{ str_replace('/__ID__', '', route('payroll-calculation.wps', '__ID__')) }}/${calculationId}`, {
    method: 'GET',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json, text/plain, */*' }
  })
  .then(async (response) => {
    const contentType = response.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Export failed');
      return data;
    }
    if (contentType.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')) {
      const blob = await response.blob();
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      let filename = 'WPS-Payroll.xlsx';
      const cd = response.headers.get('content-disposition');
      if (cd) { const mm = cd.match(/filename="?([^";]+)"?/); if (mm) filename = mm[1]; }
      a.href = url; a.download = filename; a.style.display = 'none';
      document.body.appendChild(a); a.click(); window.URL.revokeObjectURL(url); document.body.removeChild(a);
      return { success: true };
    }
    const text = await response.text();
    if (text.includes('<!DOCTYPE') || text.includes('<html')) throw new Error('Server returned an HTML page. Please check you are logged in.');
    throw new Error('Unexpected response format');
  })
  .then(() => { button.innerHTML = originalText; button.disabled = false; })
  .catch((error) => { button.innerHTML = originalText; button.disabled = false; pcAlert('WPS export', error.message || 'An unexpected error occurred'); });
}
</script>
@endsection
