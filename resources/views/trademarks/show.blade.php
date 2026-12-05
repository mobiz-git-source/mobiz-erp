@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Trademark page: the mark, its lifecycle (New → Registered), renewal countdown, details, status timeline,
     jobs and quotations for it, the client's other marks; status changes with dates and a note (trademarks.status). --}}
@include('partials.mz-style')
@include('trademarks._style')
@php
    $T = \App\Models\Trademark::class;
    $t = $trademark;
    $st = $t->status ?: 'New';
    $life = $T::LIFECYCLE;
    $pos = array_search($st, $life, true);
    $stepDate = ['New' => $t->created_at, 'Filed' => $t->application_date, 'Under Examination' => null, 'Published' => $t->publication_date, 'Registered' => $t->registration_date];
    [$rTxt, $rCls] = $t->renewal_badge;
    $next = $pos !== false && $pos < count($life) - 1 ? $life[$pos + 1] : $st;
    $fmt = fn ($d) => $d ? sys_date($d) : '–';
@endphp
<style>
  .tmv-head { display:grid; grid-template-columns:auto 1fr auto; gap:18px; align-items:center; padding:18px; }
  @media (max-width: 800px) { .tmv-head { grid-template-columns:auto 1fr; } .tmv-ren { grid-column:1 / -1; } }
  .tmv-head h2 { margin:0; font-size:1.5rem; font-weight:800; letter-spacing:-.02em; }
  .tmv-head .who { color:var(--muted); font-size:.84rem; margin-top:4px; }
  .tmv-head .who b { color:var(--ink); font-weight:600; }
  .tmv-ren { text-align:center; border-radius:14px; padding:12px 18px; background:#f8f9fd; border:1px solid var(--line); min-width:170px; }
  .tmv-ren span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
  .tmv-ren b { display:block; font-size:1.05rem; margin:3px 0 5px; }
  .tmv-steps { display:flex; padding:4px 18px 20px; gap:0; overflow-x:auto; }
  .tmv-step { flex:1; min-width:110px; position:relative; text-align:center; }
  .tmv-step:before { content:""; position:absolute; top:15px; left:-50%; width:100%; height:3px; background:#e6e8f0; z-index:0; }
  .tmv-step:first-child:before { display:none; }
  .tmv-step.done:before, .tmv-step.cur:before { background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .tmv-step .c { position:relative; z-index:1; width:32px; height:32px; margin:0 auto 7px; border-radius:50%; display:grid; place-items:center; background:#fff; border:2px solid #e0e3ee; color:#94a3b8; font-size:16px; }
  .tmv-step.done .c { background:#6366f1; border-color:#6366f1; color:#fff; }
  .tmv-step.cur .c { background:#fff; border-color:#6366f1; color:#4f46e5; box-shadow:0 0 0 5px rgba(99,102,241,.15); }
  .tmv-step b { display:block; font-size:.76rem; } .tmv-step small { color:var(--muted); font-size:.7rem; }
  .tmv-step.cur b { color:#4338ca; }
  .tmv-exp { margin:0 18px 16px; }
  .tmv-grid { display:grid; grid-template-columns:minmax(0, 1.25fr) minmax(0, 1fr); gap:10px; margin-bottom:10px; }
  @media (max-width: 1000px) { .tmv-grid { grid-template-columns:minmax(0, 1fr); } }
  .tmv-dl { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px 18px; padding:14px; }
  .tmv-dl div span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:2px; }
  .tmv-dl div b { font-weight:600; font-size:.86rem; }
  .tmv-dl .full { grid-column:1 / -1; }
  .tmv-dl .txt { font-weight:400 !important; white-space:pre-line; color:#334155; font-size:.82rem !important; }
  .tmv-tl { list-style:none; margin:0; padding:14px 14px 6px 34px; position:relative; }
  .tmv-tl:before { content:""; position:absolute; left:20px; top:20px; bottom:20px; width:2px; background:#eceef5; }
  .tmv-tl li { position:relative; padding-bottom:14px; }
  .tmv-tl li:before { content:""; position:absolute; left:-19px; top:4px; width:12px; height:12px; border-radius:50%; background:#fff; border:3px solid #8b5cf6; }
  .tmv-tl li b { font-size:.82rem; } .tmv-tl li small { display:block; color:var(--muted); font-size:.72rem; }
  .tmv-tl li .nt { display:block; font-size:.78rem; color:#334155; margin-top:2px; }
  .tmv-list { list-style:none; margin:0; padding:4px 14px; }
  .tmv-list li { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 0; border-bottom:1px solid #f1f2f6; }
  .tmv-list li:last-child { border-bottom:0; }
  .tmv-list a { font-weight:700; color:#3730a3 !important; }
  .tmv-list small { display:block; color:var(--muted); font-size:.72rem; }
  .tmv-prog { width:120px; height:7px; border-radius:6px; background:#eef0f6; overflow:hidden; }
  .tmv-prog i { display:block; height:100%; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .tmv-sib { display:flex; flex-wrap:wrap; gap:8px; padding:12px 14px; }
  .tmv-sib a { display:flex; align-items:center; gap:9px; padding:7px 11px 7px 7px; border:1px solid var(--line); border-radius:12px; color:var(--ink) !important; font-size:.8rem; }
  .tmv-sib a:hover { border-color:#c9cdf8; background:#fafaff; }
  .tmv-sib small { display:block; color:var(--muted); font-size:.68rem; }
  dialog.tmv-dlg { border:0; border-radius:16px; padding:0; width:min(520px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); }
  dialog.tmv-dlg *, dialog.tmv-dlg *::before, dialog.tmv-dlg *::after { box-sizing:border-box; }
  dialog.tmv-dlg { font-family:inherit; }
  dialog.tmv-dlg::backdrop { background:rgba(17,24,39,.45); }
  .tmv-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; display:flex; justify-content:space-between; }
  .tmv-dlg .h button { background:none; border:0; color:#fff; font-size:20px; line-height:1; cursor:pointer; }
  .tmv-dlg form { padding:16px 18px 18px; }
  .tmv-dlg label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:10px 0 4px; }
  .tmv-dlg input, .tmv-dlg select, .tmv-dlg textarea { font:inherit; width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 10px; font-size:.86rem; }
  .tmv-dlg .row2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  .tmv-dlg .f { display:none; } .tmv-dlg .f.on { display:block; }
  .tmv-dlg .act { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
  .tmv-dlg .act button { height:36px; padding:0 16px; border-radius:10px; font-weight:600; border:1px solid #e3e7ef; background:#fff; cursor:pointer; }
  .tmv-dlg .act .pri { background:#4f46e5; border-color:#4f46e5; color:#fff; }
  .tmv-dz { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; font-size:.8rem; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $t->trademark }}</h1>
          <p>{{ $t->customer->name ?? 'No client' }} · {{ $t->classMaster ? 'Class ' . $t->classMaster->name : '' }}{{ $t->country ? ' · ' . $t->country->name : '' }}</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('trademarks.index') }}"><i class="mdi mdi-arrow-left"></i> Trademarks</a>
          <a class="mz-hb" href="{{ route('trademarks.edit', $t->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
          <button type="button" class="mz-hb solid" id="tmvOpen"><i class="mdi mdi-progress-check"></i> Update status</button>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert info">{{ $m }}</div>@endif
      @if ($errors->any())<div class="mz-alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <div class="mz-card" style="margin-bottom:10px">
        <div class="tmv-head">
          @if($t->logo_url)<span class="tmthumb lg" style="background-image:url('{{ $t->logo_url }}')"></span>@else<span class="tmthumb lg">{{ $t->initials }}</span>@endif
          <div>
            <h2>{{ $t->trademark }}</h2>
            <div class="who"><span class="tms {{ $T::statusClass($st) }}">{{ $st }}</span> &nbsp;{{ $t->mark_type ?: 'Trademark' }} · client <b>{{ $t->customer->name ?? '–' }}</b>@if($t->applicant_name && $t->applicant_name !== ($t->customer->name ?? null)) · applicant <b>{{ $t->applicant_name }}</b>@endif</div>
          </div>
          <div class="tmv-ren">
            <span>Renewal</span>
            <b>{{ $t->renewal_date ? sys_date($t->renewal_date) : 'Not set' }}</b>
            <span class="tmren {{ $rCls }}">{{ $rTxt }}</span>
          </div>
        </div>
        @if($st === 'Expired')
          <div class="mz-alert err tmv-exp">This registration has expired. Start a renewal to keep the mark protected.</div>
        @else
          <div class="tmv-steps">
            @foreach($life as $i => $step)
              @php $cls = $pos === false ? '' : ($i < $pos ? 'done' : ($i === $pos ? 'cur' : '')); @endphp
              <div class="tmv-step {{ $cls }}">
                <div class="c">@if($cls === 'done')<i class="mdi mdi-check"></i>@elseif($cls === 'cur')<i class="mdi mdi-circle-medium"></i>@else{{ $i + 1 }}@endif</div>
                <b>{{ $step }}</b><small>{{ $i <= ($pos === false ? -1 : $pos) && !empty($stepDate[$step]) ? sys_date($stepDate[$step]) : '' }}</small>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <div class="tmv-grid">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Details</h3><small>added {{ $t->created_at ? sys_date($t->created_at) : '' }}{{ $t->user ? ' by ' . $t->user->name : '' }}</small></div>
          <div class="tmv-dl">
            <div><span>Class</span><b>{{ $t->classMaster ? 'Class ' . $t->classMaster->name : '–' }}</b></div>
            <div><span>Country</span><b>{{ $t->country->name ?? '–' }}</b></div>
            <div><span>Application no</span><b>{{ $t->application_no ?: '–' }}</b></div>
            <div><span>Application date</span><b>{{ $fmt($t->application_date) }}</b></div>
            <div><span>Publication date</span><b>{{ $fmt($t->publication_date) }}</b></div>
            <div><span>Registration no</span><b>{{ $t->registration_no ?: '–' }}</b></div>
            <div><span>Registration date</span><b>{{ $fmt($t->registration_date) }}</b></div>
            <div><span>Renewal date</span><b>{{ $fmt($t->renewal_date) }}</b></div>
            @if($t->classMaster && $t->classMaster->description)<div class="full"><span>Class covers</span><b class="txt">{{ \Illuminate\Support\Str::limit($t->classMaster->description, 400) }}</b></div>@endif
            @if($t->goods_services)<div class="full"><span>Goods &amp; services</span><b class="txt">{{ $t->goods_services }}</b></div>@endif
            @if($t->notes)<div class="full"><span>Notes</span><b class="txt">{{ $t->notes }}</b></div>@endif
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Timeline</h3><small>{{ $t->statusLog->count() }} change{{ $t->statusLog->count() === 1 ? '' : 's' }}</small></div>
          @if($t->statusLog->count())
            <ul class="tmv-tl">
              @foreach($t->statusLog as $l)
                <li><b>{{ $l->from_status && $l->from_status !== $l->to_status ? $l->from_status . ' → ' . $l->to_status : $l->to_status }}</b>
                  <small>{{ $l->created_at ? $l->created_at->format('d M Y, H:i') : '' }}{{ $l->user ? ' · ' . $l->user->name : '' }}</small>
                  @if($l->note)<span class="nt">{{ $l->note }}</span>@endif</li>
              @endforeach
            </ul>
          @else
            <div class="mz-empty">No changes recorded yet.</div>
          @endif
        </div>
      </div>

      <div class="tmv-grid">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Jobs</h3><small>{{ $jobs->count() }}</small></div>
          @if($jobs->count())
            <ul class="tmv-list">
              @foreach($jobs as $j)
                @php $p = (int) $j->tasks ? round((int) $j->done / (int) $j->tasks * 100) : 0; @endphp
                <li><div><a href="{{ route('jobs.show', $j->id) }}">{{ $j->job_number ?: 'Job #' . $j->id }}</a><small>{{ \Illuminate\Support\Str::limit(ucwords(strtolower((string) $j->job_type)), 44) }} · {{ sys_date($j->created_at) }}</small></div>
                  <div style="text-align:right"><div class="tmv-prog"><i style="width: {{ $p }}%"></i></div><small>{{ (int) $j->done }} / {{ (int) $j->tasks }} tasks</small></div></li>
              @endforeach
            </ul>
          @else
            <div class="mz-empty">No job for this mark yet.</div>
          @endif
        </div>
        <div class="mz-card">
          <div class="mz-card-h"><h3>Quotations</h3><small>{{ $quotes->count() }}</small></div>
          @if($quotes->count())
            <ul class="tmv-list">
              @foreach($quotes as $q)
                <li><div><a href="{{ route('quotations.edit', $q->id) }}">{{ $q->quotation_no ?: 'Quotation #' . $q->id }}</a><small>{{ sys_date($q->created_at) }}</small></div><span class="pill" style="background:#eef0f5;color:#475569">{{ $q->status }}</span></li>
              @endforeach
            </ul>
          @else
            <div class="mz-empty">No quotation mentions this mark.</div>
          @endif
        </div>
      </div>

      @if($siblings->count())
        <div class="mz-card" style="margin-bottom:10px">
          <div class="mz-card-h"><h3>Other marks of {{ $t->customer->name ?? 'this client' }}</h3><a href="{{ route('trademarks.create', ['customer_id' => $t->customer_id]) }}" style="font-size:.76rem;font-weight:600">+ Add a mark for this client</a></div>
          <div class="tmv-sib">
            @foreach($siblings as $s)
              <a href="{{ route('trademarks.show', $s->id) }}">@if($s->logo_url)<span class="tmthumb" style="width:30px;height:30px;background-image:url('{{ $s->logo_url }}')"></span>@else<span class="tmthumb" style="width:30px;height:30px;font-size:.68rem">{{ $s->initials }}</span>@endif
                <span>{{ $s->trademark }}<small>{{ $s->classMaster ? 'Class ' . $s->classMaster->name : '' }} · {{ $s->status ?: 'New' }}</small></span></a>
            @endforeach
          </div>
        </div>
      @endif

      <div class="mz-card">
        <div class="tmv-dz">
          <span>Delete this trademark. Not possible while a job or quotation uses it.</span>
          <form action="{{ route('trademarks.destroy', $t) }}" method="POST" onsubmit="return confirm('Delete the trademark {{ addslashes($t->trademark) }}?')">
            @csrf @method('DELETE')
            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <button type="submit" class="mz-btn del"><i class="mdi mdi-trash-can-outline"></i> Delete</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<dialog class="tmv-dlg" id="tmvDlg">
  <div class="h">Update status · {{ $t->trademark }} <button type="button" id="tmvClose" aria-label="Close">×</button></div>
  <form method="POST" action="{{ route('trademarks.status', $t->id) }}">
    @csrf
    <label>New status</label>
    <select name="status" id="tmvSt">@foreach($statuses as $s)<option value="{{ $s }}" @selected($s === $next)>{{ $s }}{{ $s === $st ? ' (current)' : '' }}</option>@endforeach</select>
    <div class="f" data-for="Filed|Under Examination|Published|Registered">
      <div class="row2"><div><label>Application no</label><input name="application_no" value="{{ $t->application_no }}"></div>
      <div><label>Application date</label><input type="date" name="application_date" value="{{ optional($t->application_date)->format('Y-m-d') }}"></div></div>
    </div>
    <div class="f" data-for="Published|Registered"><label>Publication date</label><input type="date" name="publication_date" value="{{ optional($t->publication_date)->format('Y-m-d') }}"></div>
    <div class="f" data-for="Registered">
      <div class="row2"><div><label>Registration no</label><input name="registration_no" value="{{ $t->registration_no }}"></div>
      <div><label>Registration date</label><input type="date" name="registration_date" value="{{ optional($t->registration_date)->format('Y-m-d') }}"></div></div>
      <label>Renewal date</label><input type="date" name="renewal_date" value="{{ optional($t->renewal_date)->format('Y-m-d') }}">
      <small style="color:#64748b;font-size:.72rem">Left empty: {{ \App\Models\Trademark::TERM_YEARS }} years from the application date.</small>
    </div>
    <label>Note</label><textarea name="note" rows="2" placeholder="e.g. Filing receipt received from the Ministry"></textarea>
    <div class="act"><button type="button" id="tmvCancel">Cancel</button><button type="submit" class="pri">Save</button></div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var dlg = document.getElementById('tmvDlg'), st = document.getElementById('tmvSt');
  function sync() { dlg.querySelectorAll('.f').forEach(function (f) { f.classList.toggle('on', f.dataset.for.split('|').indexOf(st.value) >= 0); }); }
  document.getElementById('tmvOpen').addEventListener('click', function () { sync(); dlg.showModal(); });
  ['tmvClose', 'tmvCancel'].forEach(function (id) { document.getElementById(id).addEventListener('click', function () { dlg.close(); }); });
  st.addEventListener('change', sync);
})();
</script>
@endsection
