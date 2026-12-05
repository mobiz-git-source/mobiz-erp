@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Renewals: marks due in the next 12 months (and late ones), last reminder, renewal quotation in one click,
     email / WhatsApp reminder, renewed; marks with no renewal date filled in bulk. TrademarkCareController@renewals. --}}
@include('partials.mz-style')
@include('trademarks._style')
@php
    $bk = function ($t) { $d = $t->renewal_days; return $d < 0 ? 'late' : ($d <= 30 ? 'd30' : ($d <= 90 ? 'd90' : 'd365')); };
    $by = $marks->groupBy($bk);
    $titles = ['late' => ['Overdue', '#ef4444'], 'd30' => ['Next 30 days', '#f59e0b'], 'd90' => ['31 – 90 days', '#6366f1'], 'd365' => ['3 – 12 months', '#94a3b8']];
    $chan = ['email' => 'Email', 'whatsapp' => 'WhatsApp', 'auto-email' => 'Automatic email'];
    $term = \App\Models\Trademark::TERM_YEARS;
@endphp
<style>
  .rn-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 900px) { .rn-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .rn-kpis .mz-kpi b { font-size:1.4rem; }
  .rn-note { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
  .rn-sec { margin-bottom:10px; overflow:hidden; }
  .rn-sec .mz-card-h h3 { display:flex; align-items:center; gap:8px; }
  .rn-sec .mz-card-h h3 i { width:10px; height:10px; border-radius:50%; display:inline-block; }
  .rn-tbl .mk { display:flex; align-items:center; gap:10px; }
  .rn-tbl .mk a { font-weight:700; color:var(--ink) !important; }
  .rn-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .rn-tbl td.dt { white-space:nowrap; }
  .rn-acts { display:flex; gap:5px; justify-content:flex-end; flex-wrap:nowrap; }
  .rn-acts form { margin:0; }
  .rn-wa { background:#25d366 !important; border-color:#25d366 !important; color:#fff !important; }
  .rn-q a { font-weight:700; color:#3730a3 !important; font-size:.78rem; }
  .rn-auto { display:inline-flex; align-items:center; gap:6px; font-size:.76rem; font-weight:700; padding:4px 10px; border-radius:999px; }
  .rn-auto.on { background:#e6f6ef; color:#12805c; } .rn-auto.off { background:#eef0f5; color:#64748b; }
  .rn-fill { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; border-top:1px solid var(--line); background:#fbfbfe; }
  dialog.rn-dlg { border:0; border-radius:16px; padding:0; width:min(420px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; }
  dialog.rn-dlg * { box-sizing:border-box; } dialog.rn-dlg::backdrop { background:rgba(17,24,39,.45); }
  dialog.rn-dlg { --accent:var(--mz-accent, #4f46e5); --muted:#64748b; } .rn-dlg a.mz-btn { text-decoration:none; }
  .rn-dlg .h { background:linear-gradient(135deg, #059669, #10b981); color:#fff; padding:14px 18px; font-weight:700; }
  .rn-dlg form { padding:14px 18px 18px; }
  .rn-dlg label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:10px 0 4px; }
  .rn-dlg input { width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 10px; font:inherit; font-size:.86rem; }
  .rn-dlg .act { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
  .rn-dlg .act button { height:36px; padding:0 16px; border-radius:10px; font-weight:600; border:1px solid #e3e7ef; background:#fff; cursor:pointer; }
  .rn-dlg .act .pri { background:#059669; border-color:#059669; color:#fff; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Renewals</h1><p>Every mark due for renewal in the next 12 months: remind the client, quote the renewal, mark it renewed</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('trademarks.index') }}"><i class="mdi mdi-registered-trademark"></i> Trademarks</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif
      @if(!$jobType)<div class="mz-alert info">To create renewal quotations in one click, add a job type with <b>Renewal</b> in its name (Job master) with its activities and prices.</div>@endif
      @if(!$mailReady)<div class="mz-alert info">Email reminders need the company's email account: user menu › <b>Store email settings</b>. WhatsApp reminders work without it.</div>@endif

      <div class="rn-kpis">
        <div class="mz-kpi" style="border-color:#f6d0d0"><span>Overdue</span><b style="color:#c2362f">{{ ($by['late'] ?? collect())->count() }}</b><small>renewal date passed</small></div>
        <div class="mz-kpi amber"><span>Next 30 days</span><b>{{ ($by['d30'] ?? collect())->count() }}</b><small>act now</small></div>
        <div class="mz-kpi"><span>31 – 90 days</span><b>{{ ($by['d90'] ?? collect())->count() }}</b><small>remind and quote</small></div>
        <div class="mz-kpi"><span>3 – 12 months</span><b>{{ ($by['d365'] ?? collect())->count() }}</b><small>coming up</small></div>
        <div class="mz-kpi"><span>No renewal date</span><b>{{ $missing->count() }}</b><small>filed or registered</small></div>
      </div>

      <div class="mz-card" style="margin-bottom:10px"><div class="mz-card-h rn-note">
        <span class="rn-auto {{ $auto ? 'on' : 'off' }}"><i class="mdi {{ $auto ? 'mdi-email-fast-outline' : 'mdi-email-off-outline' }}"></i> Automatic reminders {{ $auto ? 'on' : 'off' }}</span>
        <small>{{ $auto ? 'Clients are emailed 90, 60, 30 and 7 days before each renewal.' : 'Switch on under System setup › trademark_renewal_reminders to email clients 90, 60, 30 and 7 days before.' }}</small>
      </div></div>

      @foreach($titles as $k => [$label, $color])
        @php $list = $by[$k] ?? collect(); @endphp
        @if($list->count())
          <div class="mz-card rn-sec">
            <div class="mz-card-h"><h3><i style="background:{{ $color }}"></i>{{ $label }}</h3><small>{{ $list->count() }}</small></div>
            <div class="mz-scroll">
              <table class="mz-tbl rn-tbl">
                <thead><tr><th>Mark</th><th>Client</th><th>Renewal</th><th>Last reminder</th><th>Renewal quote</th><th></th></tr></thead>
                <tbody>
                  @foreach($list as $t)
                    @php
                        [$rTxt, $rCls] = $t->renewal_badge;
                        $lr = $last[$t->id] ?? null; $rq = $quotes[$t->id] ?? null;
                        $phone = preg_replace('/[^0-9]/', '', (string) (($t->customer->whatsapp_number ?? null) ?: ($t->customer->contact_number ?? '')));
                        $wa = 'Dear ' . ($t->customer->name ?? '') . ', your trademark ' . $t->trademark . ($t->classMaster ? ' (Class ' . $t->classMaster->name . ($t->country ? ', ' . $t->country->name : '') . ')' : '') . ' is due for renewal on ' . $t->renewal_date->format('d M Y') . '. Shall we go ahead with the renewal?';
                    @endphp
                    <tr>
                      <td><div class="mk">@if($t->logo_url)<span class="tmthumb" style="width:34px;height:34px;background-image:url('{{ $t->logo_url }}')"></span>@else<span class="tmthumb" style="width:34px;height:34px">{{ $t->initials }}</span>@endif
                        <div><a href="{{ route('trademarks.show', $t->id) }}">{{ $t->trademark }}</a><span class="sub">{{ collect([$t->classMaster ? 'Class ' . $t->classMaster->name : null, $t->country->name ?? null, $t->registration_no])->filter()->implode(' · ') }}</span></div></div></td>
                      <td>{{ $t->customer->name ?? '–' }}<span class="sub">{{ $t->customer->email ?? '' }}</span></td>
                      <td class="dt">{{ sys_date($t->renewal_date) }}<br><span class="tmren {{ $rCls }}">{{ $rTxt }}</span></td>
                      <td>@if($lr){{ $chan[$lr->channel] ?? $lr->channel }}<span class="sub">{{ $lr->created_at ? $lr->created_at->diffForHumans() : '' }}</span>@else<span class="sub">Not reminded yet</span>@endif</td>
                      <td class="rn-q">@if($rq)<a href="{{ route('quotations.edit', $rq->id) }}">{{ $rq->quotation_no }}</a><span class="sub">{{ str_replace(' - internal', '', $rq->status) }}</span>@elseif($jobType)
                        <form method="POST" action="{{ route('trademarks.renewal.quote', $t->id) }}" onsubmit="return confirm('Create a renewal quotation for {{ addslashes($t->trademark) }}?')">@csrf<button class="mz-btn" type="submit"><i class="mdi mdi-file-plus-outline"></i> Create quote</button></form>@else<span class="sub">–</span>@endif</td>
                      <td><div class="rn-acts">
                        @if($mailReady && ($t->customer->email ?? null))<form method="POST" action="{{ route('trademarks.renewal.remind', $t->id) }}" onsubmit="return confirm('Email a renewal reminder to {{ addslashes($t->customer->email) }}?')">@csrf<input type="hidden" name="channel" value="email"><button class="mz-btn" type="submit" title="Email reminder"><i class="mdi mdi-email-outline"></i></button></form>@endif
                        @if($phone)<a class="mz-btn rn-wa rn-wa-go" href="https://wa.me/{{ $phone }}?text={{ rawurlencode($wa) }}" target="_blank" rel="noopener" data-url="{{ route('trademarks.renewal.remind', $t->id) }}" data-to="{{ $phone }}" title="WhatsApp reminder"><i class="mdi mdi-whatsapp"></i></a>@endif
                        <button type="button" class="mz-btn pri rn-done" data-url="{{ route('trademarks.renewal.done', $t->id) }}" data-name="{{ $t->trademark }}" data-next="{{ $t->renewal_date->copy()->addYears($term)->format('Y-m-d') }}" title="The renewal is done"><i class="mdi mdi-check-decagram-outline"></i> Renewed</button>
                      </div></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endif
      @endforeach
      @if(!$marks->count())<div class="mz-card"><div class="mz-empty">No renewals in the next 12 months.</div></div>@endif

      @if($missing->count())
        <form method="POST" action="{{ route('trademarks.renewal.fill') }}" class="mz-card rn-sec">
          @csrf
          <div class="mz-card-h"><h3><i style="background:#cbd5e1"></i>No renewal date</h3><small>{{ $missing->count() }} filed or registered marks: renewal reminders need the date</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl rn-tbl">
              <thead><tr><th style="width:30px"><input type="checkbox" id="rnAll"></th><th>Mark</th><th>Client</th><th>Status</th><th>Application date</th><th>Renewal would be</th></tr></thead>
              <tbody>
                @foreach($missing as $t)
                  <tr>
                    <td>@if($t->application_date)<input type="checkbox" name="ids[]" value="{{ $t->id }}" class="rnCk">@endif</td>
                    <td><a href="{{ route('trademarks.show', $t->id) }}" style="font-weight:700;color:var(--ink)">{{ $t->trademark }}</a><span class="sub">{{ collect([$t->classMaster ? 'Class ' . $t->classMaster->name : null, $t->country->name ?? null])->filter()->implode(' · ') }}</span></td>
                    <td>{{ $t->customer->name ?? '–' }}</td>
                    <td><span class="tms {{ \App\Models\Trademark::statusClass($t->status) }}">{{ $t->status }}</span></td>
                    <td class="dt">{{ $t->application_date ? sys_date($t->application_date) : '–' }}</td>
                    <td class="dt">@if($t->application_date){{ sys_date($t->application_date->copy()->addYears($term)) }}@else<a href="{{ route('trademarks.edit', $t->id) }}">Enter the application date</a>@endif</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="rn-fill"><small style="color:var(--muted)">The renewal date is set to the application date + {{ $term }} years (UAE and GCC). You can change any of them on the trademark.</small>
            <button type="submit" class="mz-btn pri" style="height:34px"><i class="mdi mdi-calendar-check"></i> Fill the selected</button></div>
        </form>
      @endif
    </div>
  </div>
</div>

<dialog class="rn-dlg" id="rnDlg">
  <div class="h" id="rnDlgH">Renewed</div>
  <form method="POST" id="rnForm">
    @csrf
    <label>Next renewal date</label>
    <input type="date" name="next_date" id="rnNext">
    <label>Note</label>
    <input type="text" name="note" maxlength="300" placeholder="e.g. Renewal certificate received">
    <div class="act"><button type="button" id="rnCancel">Cancel</button><button type="submit" class="pri">Save</button></div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var all = document.getElementById('rnAll');
  if (all) all.addEventListener('change', function () { document.querySelectorAll('.rnCk').forEach(function (c) { c.checked = all.checked; }); });
  var dlg = document.getElementById('rnDlg'), form = document.getElementById('rnForm');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.rn-done');
    if (b) { form.action = b.dataset.url; document.getElementById('rnNext').value = b.dataset.next; document.getElementById('rnDlgH').textContent = 'Renewed · ' + b.dataset.name; dlg.showModal(); return; }
    var w = e.target.closest('.rn-wa-go');
    if (w) {   // log the WhatsApp reminder, then WhatsApp opens (the link itself)
      var fd = new FormData(); fd.append('channel', 'whatsapp'); fd.append('to', w.dataset.to); fd.append('_token', @json(csrf_token()));
      try { navigator.sendBeacon ? navigator.sendBeacon(w.dataset.url, fd) : fetch(w.dataset.url, { method: 'POST', body: fd }); } catch (x) {}
    }
  });
  document.getElementById('rnCancel').addEventListener('click', function () { dlg.close(); });
})();
</script>
@endsection
