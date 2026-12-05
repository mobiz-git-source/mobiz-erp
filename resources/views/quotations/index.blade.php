@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Quotations: status chips, client acceptance, search, 30 a page. Each row: marks, countries, total,
     validity, internal approval, client answer, job; actions by stage (edit, proposal, proforma, client answer, create job). --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $dec);
    $chips = [
        ['', 'All', $counts->sum()],
        ['Draft', 'Draft', $counts['Draft'] ?? 0],
        ['Awaiting Approval - internal', 'Awaiting approval', $counts['Awaiting Approval - internal'] ?? 0],
        ['Revision Required', 'Revision required', $counts['Revision Required'] ?? 0],
        ['Approved - internal', 'Approved', $counts['Approved - internal'] ?? 0],
        ['Rejected', 'Rejected', $counts['Rejected'] ?? 0],
    ];
    $stCls = ['Draft' => 'q-draft', 'Awaiting Approval - internal' => 'q-wait', 'Revision Required' => 'q-rev', 'Approved - internal' => 'q-ok', 'Rejected' => 'q-no'];
    $stTxt = ['Awaiting Approval - internal' => 'Awaiting approval', 'Approved - internal' => 'Approved', 'Revision Required' => 'Revision required'];
    $csTxt = ['Not Sent' => 'Not sent', 'Sent' => 'Sent', 'Approved' => 'Accepted', 'Rejected' => 'Declined'];
    $csCls = ['Not Sent' => 'c-none', 'Sent' => 'c-sent', 'Approved' => 'c-yes', 'Rejected' => 'c-no'];
    $link = fn ($over) => url('quotations') . '?' . http_build_query(array_filter(array_merge(['status' => $st, 'client' => $cs, 'q' => $term], $over), fn ($v) => $v !== '' && $v !== null));
@endphp
<style>
  .ql-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
  .ql-chip { display:inline-flex; align-items:center; gap:8px; height:36px; padding:0 14px; border-radius:11px; border:1px solid var(--line); background:#fff; font-size:.8rem; font-weight:600; color:#334155 !important; }
  .ql-chip b { color:var(--ink); }
  .ql-chip:hover { border-color:#c9cdf8; }
  .ql-chip.on { border-color:#4f46e5; background:#eef0ff; color:#3730a3 !important; box-shadow:0 0 0 3px rgba(79,70,229,.1); }
  .ql-chip.alt b { color:#0369a1; } .ql-chip.win b { color:#12805c; }
  .ql-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
  .ql-bar form { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin:0; }
  .ql-bar .mz-search { width:300px; }
  .ql-bar select { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; }
  .ql-bar .sp { flex:1; }
  .ql-tbl .no a { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .ql-tbl td.no { white-space:nowrap; width:1%; }
  .ql-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .ql-tbl .ft { display:inline-block; margin-left:5px; font-size:.6rem; font-weight:800; letter-spacing:.04em; padding:1px 6px; border-radius:5px; background:#fff1e6; color:#c2410c; vertical-align:middle; }
  .ql-marks { display:flex; flex-wrap:wrap; gap:4px; max-width:260px; }
  .ql-marks a, .ql-marks span { font-size:.7rem; font-weight:700; padding:2px 8px; border-radius:6px; background:#f4f3ff; color:#4338ca !important; white-space:nowrap; }
  .qst { display:inline-block; font-size:.68rem; font-weight:700; padding:3px 9px; border-radius:999px; white-space:nowrap; }
  .qst.q-draft { background:#eef0f5; color:#475569; } .qst.q-wait { background:#fff4dd; color:#a86b0f; } .qst.q-rev { background:#ffedd5; color:#c2410c; }
  .qst.q-ok { background:#e6f6ef; color:#12805c; } .qst.q-no { background:#fdecec; color:#c2362f; }
  .qst.c-none { background:transparent; color:#94a3b8; padding-left:0; } .qst.c-sent { background:#e0f2fe; color:#0369a1; } .qst.c-yes { background:#12805c; color:#fff; } .qst.c-no { background:#fdecec; color:#c2362f; }
  .ql-valid.late { color:#c2362f; font-weight:600; } .ql-valid.soon { color:#a86b0f; font-weight:600; }
  .ql-job { font-size:.72rem; font-weight:700; color:#12805c !important; white-space:nowrap; }
  .ql-acts { display:flex; gap:5px; justify-content:flex-end; align-items:center; flex-wrap:nowrap; }
  .ql-more { position:relative; }
  .ql-more > button { height:26px; width:28px; border-radius:7px; border:1px solid #e3e7ef; background:#fff; cursor:pointer; color:#334155; }
  .ql-menu { display:none; position:absolute; right:0; top:30px; z-index:20; min-width:210px; background:#fff; border:1px solid var(--line); border-radius:12px; box-shadow:0 18px 40px -14px rgba(30,27,58,.35); padding:6px; text-align:left; }
  .ql-more.open .ql-menu { display:block; }
  .ql-menu a, .ql-menu button { display:flex; align-items:center; gap:8px; width:100%; padding:7px 10px; border-radius:8px; border:0; background:none; font-size:.8rem; color:#334155 !important; cursor:pointer; text-align:left; }
  .ql-menu a:hover, .ql-menu button:hover { background:#f4f5ff; }
  .ql-menu hr { margin:5px 4px; border:0; border-top:1px solid var(--line); }
  .ql-menu small { display:block; padding:4px 10px 2px; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; }
  .ql-menu form { margin:0; }
  .ql-foot { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); flex-wrap:wrap; }
  .ql-pg { display:flex; gap:4px; }
  .ql-pg a, .ql-pg span { min-width:30px; height:30px; padding:0 8px; border-radius:8px; border:1px solid var(--line); display:inline-flex; align-items:center; justify-content:center; font-size:.78rem; color:#334155 !important; background:#fff; }
  .ql-pg span.cur { background:#4f46e5; border-color:#4f46e5; color:#fff !important; font-weight:700; }
  .ql-pg span.off { color:#cbd5e1 !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Quotations</h1>
          <p>From draft to internal approval, to the client's answer and the job</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('awaiting-approval-internal-index') }}"><i class="mdi mdi-file-check-outline"></i> To approve</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
          <a class="mz-hb solid" href="{{ route('quotations.create') }}"><i class="mdi mdi-plus"></i> New quotation</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif
      @if ($msg = session('info'))<div class="mz-alert info">{{ $msg }}</div>@endif

      <div class="ql-chips">
        @foreach($chips as [$val, $label, $n])
          <a class="ql-chip {{ $st === $val && $cs === '' ? 'on' : '' }}" href="{{ $link(['status' => $val, 'client' => '', 'page' => null]) }}">{{ $label }} <b>{{ $n }}</b></a>
        @endforeach
        <a class="ql-chip alt {{ $cs === 'Sent' ? 'on' : '' }}" href="{{ $link(['status' => 'Approved - internal', 'client' => 'Sent']) }}">Waiting for the client <b>{{ $sentCount }}</b></a>
        <a class="ql-chip win {{ $cs === 'Approved' ? 'on' : '' }}" href="{{ $link(['status' => '', 'client' => 'Approved']) }}">Accepted <b>{{ $acceptedCount }}</b></a>
      </div>

      <div class="mz-card">
        <div class="ql-bar">
          <form method="get" action="{{ url('quotations') }}">
            <input type="search" class="mz-search" name="q" value="{{ $term }}" placeholder="Search quotation no, client or mark…">
            @if($st !== '')<input type="hidden" name="status" value="{{ $st }}">@endif
            <select name="client" onchange="this.form.submit()">
              <option value="">Any client answer</option>
              @foreach($csTxt as $k => $v)<option value="{{ $k }}" @selected($cs === $k)>{{ $v }}</option>@endforeach
            </select>
            <button type="submit" class="mz-btn pri" style="height:32px"><i class="mdi mdi-magnify"></i> Search</button>
            @if($term !== '' || $cs !== '' || $st !== '')<a class="mz-btn" style="height:32px" href="{{ url('quotations') }}">Clear</a>@endif
          </form>
        </div>

        <div class="mz-scroll">
          <table class="mz-tbl ql-tbl">
            <thead><tr><th>Quotation</th><th>Client</th><th>Marks</th><th>Countries</th><th class="n">Total</th><th>Valid until</th><th>Approval</th><th>Client</th><th></th></tr></thead>
            <tbody>
              @forelse($list as $q)
                @php
                    $ls = $lines[$q->id] ?? collect();
                    $marks = $ls->filter(fn ($l) => $l->trademark)->unique('tm_id');
                    $ctry = $ls->pluck('country')->filter()->unique();
                    $job = $jobs[$q->id] ?? null;
                    $vd = $q->valid_until ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($q->valid_until), false) : null;
                    $open = $q->status !== 'Rejected' && !in_array($q->customer_status, ['Approved', 'Rejected'], true) && !$job;
                    $editable = $q->status !== 'Awaiting Approval - internal' && !in_array($q->customer_status, ['Approved', 'Rejected'], true);
                    $approved = $q->status === 'Approved - internal';
                @endphp
                <tr>
                  <td class="no"><a href="{{ $editable ? route('quotations.edit', $q->id) : ($approved ? route('quotations.proposal.pdf', $q->id) : route('quotations.edit', $q->id)) }}" @if(!$editable && $approved) target="_blank" @endif>{{ $q->quotation_no ?: '#' . $q->id }}</a>@if($q->fast_track === 'Yes')<span class="ft">FAST</span>@endif
                    <span class="sub" style="white-space:nowrap">{{ sys_date($q->created_at) }}</span></td>
                  <td>{{ $q->customer ?: '–' }}<span class="sub">{{ collect([($q->contact_person_id ? ($contacts[$q->contact_person_id] ?? null) : null), $q->prepared_by ? 'by ' . $q->prepared_by : null])->filter()->implode(' · ') }}</span></td>
                  <td><div class="ql-marks">@forelse($marks->take(4) as $mk)<a href="{{ route('trademarks.show', $mk->tm_id) }}">{{ $mk->trademark }}</a>@empty<span class="sub" style="background:none;padding:0">–</span>@endforelse @if($marks->count() > 4)<span>+{{ $marks->count() - 4 }}</span>@endif</div>
                    <span class="sub">{{ $ls->count() }} line{{ $ls->count() === 1 ? '' : 's' }}</span></td>
                  <td>{{ $ctry->take(2)->implode(', ') ?: '–' }}@if($ctry->count() > 2)<span class="sub">+{{ $ctry->count() - 2 }} more</span>@endif</td>
                  <td class="n"><b>{{ $m($totals[$q->id] ?? 0) }}</b></td>
                  <td class="dt" style="white-space:nowrap">@if($q->valid_until)<span class="ql-valid {{ $open && $vd !== null ? ($vd < 0 ? 'late' : ($vd <= 7 ? 'soon' : '')) : '' }}">{{ sys_date($q->valid_until) }}</span>@if($open && $vd !== null && $vd < 0)<span class="sub">expired</span>@elseif($open && $vd !== null && $vd <= 7)<span class="sub">{{ $vd === 0 ? 'today' : 'in ' . $vd . ' days' }}</span>@endif @else – @endif</td>
                  <td><span class="qst {{ $stCls[$q->status] ?? 'q-draft' }}">{{ $stTxt[$q->status] ?? $q->status }}</span></td>
                  <td>@if($approved)<span class="qst {{ $csCls[$q->customer_status] ?? 'c-none' }}">{{ $csTxt[$q->customer_status] ?? ($q->customer_status ?: 'Not sent') }}</span>@else<span class="sub">–</span>@endif
                    @if($job)<a class="ql-job sub" href="{{ route('jobs.show', $job->first_id) }}"><i class="mdi mdi-briefcase-check-outline"></i> {{ $job->n > 1 ? $job->n . ' jobs' : 'Job created' }}</a>@endif</td>
                  <td>
                    <div class="ql-acts">
                      @if($editable)<a class="mz-btn" href="{{ route('quotations.edit', $q->id) }}">Edit</a>@endif
                      @if($approved)<a class="mz-btn" href="{{ route('quotations.proposal.pdf', $q->id) }}" target="_blank" title="Proposal PDF"><i class="mdi mdi-file-pdf-box"></i> Proposal</a>@endif
                      <div class="ql-more">
                        <button type="button" aria-label="More actions"><i class="mdi mdi-dots-horizontal"></i></button>
                        <div class="ql-menu">
                          @if($approved)
                            <a href="{{ route('quotations.print', $q->id) }}" target="_blank"><i class="mdi mdi-file-document-outline"></i> Proforma invoice</a>
                            @if(!$job && $q->customer_status !== 'Rejected')<a href="{{ route('jobs.create.from.quotation', $q->id) }}"><i class="mdi mdi-briefcase-plus-outline"></i> Create job</a>@endif
                            <hr><small>Client's answer</small>
                            @foreach(['Sent' => ['mdi-send-outline', 'Sent to the client'], 'Approved' => ['mdi-check-decagram-outline', 'Accepted by the client'], 'Rejected' => ['mdi-close-circle-outline', 'Declined by the client']] as $val => [$ic, $txt])
                              @if($q->customer_status !== $val)
                                <form method="POST" action="{{ route('quotations.customer-status', $q->id) }}">@csrf<input type="hidden" name="customer_status" value="{{ $val }}"><button type="submit"><i class="mdi {{ $ic }}"></i> {{ $txt }}</button></form>
                              @endif
                            @endforeach
                          @endif
                          @if(($audits[$q->id] ?? 0) > 0)@if($approved)<hr>@endif<a href="{{ route('quotations.audit.logs', $q->id) }}"><i class="mdi mdi-history"></i> Change history ({{ $audits[$q->id] }})</a>@endif
                          @if(!$editable && !$approved)<a href="{{ route('quotations.edit', $q->id) }}"><i class="mdi mdi-eye-outline"></i> Open</a>@endif
                          @if($q->status === 'Awaiting Approval - internal')<a href="{{ url('awaiting-approval-internal-index') }}"><i class="mdi mdi-file-check-outline"></i> Approve / reject</a>@endif
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">@if($term !== '' || $st !== '' || $cs !== '')No quotation matches. <a href="{{ url('quotations') }}">Show all</a>@else No quotations yet. <a href="{{ route('quotations.create') }}">Make the first one</a>@endif</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="ql-foot">
          <span>{{ $list->total() ? ($list->firstItem() . '–' . $list->lastItem() . ' of ' . $list->total()) : '0' }} quotations</span>
          @if($list->lastPage() > 1)
            <div class="ql-pg">
              @if($list->onFirstPage())<span class="off">‹</span>@else<a href="{{ $list->previousPageUrl() }}">‹</a>@endif
              @foreach(range(max(1, $list->currentPage() - 2), min($list->lastPage(), $list->currentPage() + 2)) as $pg)
                @if($pg === $list->currentPage())<span class="cur">{{ $pg }}</span>@else<a href="{{ $list->url($pg) }}">{{ $pg }}</a>@endif
              @endforeach
              @if($list->hasMorePages())<a href="{{ $list->nextPageUrl() }}">›</a>@else<span class="off">›</span>@endif
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  window.addEventListener('scroll', function () { document.querySelectorAll('.ql-more.open').forEach(function (m) { m.classList.remove('open'); }); }, true);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.ql-more > button'), open = document.querySelectorAll('.ql-more.open');
    open.forEach(function (m) { if (!b || m !== b.parentNode) m.classList.remove('open'); });
    if (b) {
      var wrap = b.parentNode, menu = wrap.querySelector('.ql-menu');
      wrap.classList.toggle('open');
      if (wrap.classList.contains('open')) {   // fixed, so the table's scroll box does not cut it off
        var r = b.getBoundingClientRect(), h = menu.offsetHeight, w = menu.offsetWidth;
        menu.style.position = 'fixed';
        menu.style.left = Math.max(8, r.right - w) + 'px';
        menu.style.top = (r.bottom + 4 + h > window.innerHeight ? Math.max(8, r.top - h - 4) : r.bottom + 4) + 'px';
      }
    }
  });
  document.querySelectorAll('.ql-menu form').forEach(function (f) {
    f.addEventListener('submit', function (e) { var t = f.querySelector('button').innerText.trim(); if (!confirm(t + '?')) e.preventDefault(); });
  });
})();
</script>
@endsection
