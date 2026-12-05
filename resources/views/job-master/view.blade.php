@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job type workflow: stages in order with their tasks, documents, approvals and fees, and the fee summary.
     JobSetupController@show --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $dec);
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $yes = fn ($v) => $v === 1 || $v === '1' || $v === true || $v === 'Yes' || $v === 'yes';
    $a0 = $st['acts'][$job->id] ?? null; $jb = $st['jobs'][$job->id] ?? null; $qn = (int) ($st['quotes'][$job->id] ?? 0);
    $rows = $acts->map(function ($a) use ($yes) {
        $pct = (float) ($a->product->taxx->percentage ?? 0);
        return ['name' => $a->product->name ?? $a->name, 'fee' => (float) $a->cost, 'vat' => round((float) $a->cost * $pct / 100, 2), 'pct' => $pct];
    });
    $fee = $rows->sum('fee'); $vat = $rows->sum('vat');
    $days = (int) $acts->sum('expected_days');
@endphp
<style>
  .wf-grid { display:grid; grid-template-columns:minmax(0, 1fr) 340px; gap:12px; align-items:start; }
  @media (max-width: 1000px) { .wf-grid { grid-template-columns:minmax(0, 1fr); } }
  .wf-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width: 760px) { .wf-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .wf { position:relative; padding:6px 16px 10px 16px; }
  .wf-st { position:relative; display:grid; grid-template-columns:40px minmax(0, 1fr); gap:12px; padding-bottom:16px; }
  .wf-st:before { content:""; position:absolute; left:19px; top:40px; bottom:0; width:2px; background:linear-gradient(#c7cbf5, #e6e8f0); }
  .wf-st:last-child:before { display:none; }
  .wf-no { width:40px; height:40px; border-radius:12px; display:grid; place-items:center; font-weight:800; color:#fff; background:linear-gradient(135deg, #4f46e5, #7c3aed); box-shadow:0 8px 18px -10px rgba(79,70,229,.8); }
  .wf-st.pay .wf-no { background:linear-gradient(135deg, #f59e0b, #ea580c); }
  .wf-b { border:1px solid var(--line); border-radius:14px; padding:12px 14px; background:#fff; }
  .wf-t { display:flex; gap:10px; align-items:flex-start; flex-wrap:wrap; }
  .wf-t h3 { margin:0; font-size:.95rem; flex:1; min-width:180px; }
  .wf-t h3 small { display:block; font-size:.72rem; font-weight:500; color:var(--muted); margin-top:2px; }
  .wf-fee { text-align:right; font-weight:800; font-size:.92rem; white-space:nowrap; } .wf-fee small { display:block; font-weight:500; font-size:.68rem; color:var(--muted); }
  .wf-chips { display:flex; flex-wrap:wrap; gap:5px; margin-top:8px; }
  .wf-c { display:inline-flex; align-items:center; gap:4px; font-size:.66rem; font-weight:700; padding:2px 8px; border-radius:6px; background:#f4f5fa; color:#475569; }
  .wf-c.ap { background:#eef0ff; color:#4338ca; } .wf-c.py { background:#fff4dd; color:#a86b0f; } .wf-c.sk { background:#eef0f5; color:#64748b; } .wf-c.gr { background:#e8f6fb; color:#0e7490; }
  .wf-sec { margin-top:10px; padding-top:9px; border-top:1px dashed #eceef4; }
  .wf-sec h4 { margin:0 0 6px; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
  .wf-task { display:flex; align-items:center; gap:8px; padding:4px 0; font-size:.8rem; }
  .wf-task .n { flex:none; width:20px; height:20px; border-radius:6px; background:#f4f5fa; display:grid; place-items:center; font-size:.62rem; font-weight:800; color:#64748b; }
  .wf-task .x { flex:1; min-width:0; } .wf-task .x small { color:var(--muted); font-size:.7rem; }
  .wf-task .m { display:flex; gap:4px; flex-wrap:wrap; justify-content:flex-end; }
  .wf-doc { display:inline-flex; align-items:center; gap:4px; font-size:.74rem; padding:3px 8px; border-radius:8px; border:1px solid var(--line); margin:0 4px 4px 0; }
  .wf-doc.req { border-color:#f3c9c9; background:#fff7f7; }
  .wf-sum table { width:100%; border-collapse:collapse; font-size:.8rem; }
  .wf-sum td { padding:7px 14px; border-bottom:1px solid #f0f1f6; } .wf-sum td.n { text-align:right; white-space:nowrap; }
  .wf-sum tr.t td { font-weight:800; border-bottom:0; background:#fafbff; font-size:.88rem; }
  .wf-note { font-size:.74rem; color:var(--muted); padding:10px 14px; }
  .wf-hb form { margin:0; display:inline; }
  dialog.jt-dlg { border:0; border-radius:16px; padding:0; width:min(420px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.jt-dlg * { box-sizing:border-box; } dialog.jt-dlg::backdrop { background:rgba(17,24,39,.45); }
  .jt-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .jt-dlg .b { position:static; border-radius:0;  padding:16px 18px; font-size:.84rem; color:#334155; }
  .jt-dlg input { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; margin-top:6px; }
  .jt-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .jt-dlg .mz-btn { height:34px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $nice($job->name) }}</h1><p>{{ $job->description ?: 'Job type: the stages, tasks and fees used for its quotations and jobs' }}</p></div>
        <div class="mz-right wf-hb">
          <a class="mz-hb" href="{{ route('job-master.index') }}"><i class="mdi mdi-arrow-left"></i> Job types</a>
          <form method="POST" action="{{ route('job-master.toggle', $job->id) }}">@csrf<button type="submit" class="mz-hb"><i class="mdi {{ $job->active ? 'mdi-toggle-switch' : 'mdi-toggle-switch-off-outline' }}"></i> {{ $job->active ? 'On' : 'Off' }}</button></form>
          <button type="button" class="mz-hb" id="wfDup"><i class="mdi mdi-content-copy"></i> Duplicate</button>
          <a class="mz-hb solid" href="{{ route('job-master.edit', $job->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif
      @if(!$job->active)<div class="mz-alert info">This job type is <b>off</b>: it is not offered on new quotations. Existing jobs are not affected.</div>@endif

      <div class="wf-kpis">
        <div class="mz-kpi"><span>Stages</span><b>{{ $acts->count() }}</b><small>{{ (int) ($a0->appr ?? 0) }} with client approval</small></div>
        <div class="mz-kpi"><span>Tasks</span><b>{{ $acts->sum(fn ($a) => $a->tasks->count()) }}</b><small>{{ $acts->sum(fn ($a) => $a->documents->count()) }} documents</small></div>
        <div class="mz-kpi"><span>Expected time</span><b>{{ $days ?: '–' }}{{ $days ? ' days' : '' }}</b><small>sum of the stages</small></div>
        <div class="mz-kpi"><span>Fee</span><b>{{ $m($fee) }}</b><small>+ {{ $m($vat) }} VAT</small></div>
        <div class="mz-kpi"><span>Used</span><b>{{ (int) ($jb->n ?? 0) }}</b><small>jobs · {{ $qn }} quotations</small></div>
      </div>

      <div class="wf-grid">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Workflow</h3><span style="font-size:.74rem;color:var(--muted)">in the order the job runs</span></div>
          <div class="wf">
            @forelse($acts as $i => $a)
              @php $r = $rows[$i]; @endphp
              <div class="wf-st {{ $yes($a->payment_required) ? 'pay' : '' }}">
                <div class="wf-no">{{ $i + 1 }}</div>
                <div class="wf-b">
                  <div class="wf-t">
                    <h3>{{ $nice($r['name']) }}<small>{{ $a->expected_days ? (int) $a->expected_days . ' day' . ((int) $a->expected_days === 1 ? '' : 's') : 'No time set' }}@if($a->prerequisites) · after: {{ $a->prerequisites }}@endif</small></h3>
                    <div class="wf-fee">{{ $r['fee'] ? $m($r['fee']) : '–' }}@if($r['pct'])<small>+ {{ rtrim(rtrim(number_format($r['pct'], 2), '0'), '.') }}% VAT</small>@endif</div>
                  </div>
                  <div class="wf-chips">
                    @if($a->group)<span class="wf-c gr"><i class="mdi mdi-folder-outline"></i> {{ $a->group->name }}</span>@endif
                    @if($yes($a->requires_approval))<span class="wf-c ap"><i class="mdi mdi-account-check-outline"></i> Client approves before it starts</span>@endif
                    @if($yes($a->payment_required))<span class="wf-c py"><i class="mdi mdi-cash"></i> Payment required</span>@endif
                    @if($yes($a->is_skippable))<span class="wf-c sk"><i class="mdi mdi-debug-step-over"></i> Can be skipped</span>@endif
                    @if($a->active !== null && !$yes($a->active))<span class="wf-c sk">Inactive</span>@endif
                  </div>
                  @if($a->tasks->count())
                    <div class="wf-sec"><h4>Tasks</h4>
                      @foreach($a->tasks as $k => $t)
                        @php $ns = count($sub[$t->id] ?? []); $nc = count($chk[$t->id] ?? []); $nf = count($forms[$t->id] ?? []); @endphp
                        <div class="wf-task"><span class="n">{{ $k + 1 }}</span>
                          <div class="x">{{ $t->task_name }}@if($t->department_id && isset($depts[$t->department_id]))<small> · {{ $depts[$t->department_id] }}</small>@endif</div>
                          <div class="m">
                            @if($ns)<span class="wf-c" title="Sub-tasks"><i class="mdi mdi-file-tree-outline"></i> {{ $ns }}</span>@endif
                            @if($nc)<span class="wf-c" title="Checklist items"><i class="mdi mdi-checkbox-marked-outline"></i> {{ $nc }}</span>@endif
                            @if($nf)<span class="wf-c" title="Form fields"><i class="mdi mdi-form-textbox"></i> {{ $nf }}</span>@endif
                            @if($yes($t->is_skippable))<span class="wf-c sk" title="Can be skipped">optional</span>@endif
                          </div>
                        </div>
                      @endforeach
                    </div>
                  @endif
                  @if($a->documents->count())
                    <div class="wf-sec"><h4>Documents</h4>
                      @foreach($a->documents as $d)<span class="wf-doc {{ $yes($d->mandatory) ? 'req' : '' }}"><i class="mdi mdi-file-document-outline"></i> {{ $d->document_name }}@if($yes($d->mandatory))<b style="color:#c2362f">*</b>@endif</span>@endforeach
                    </div>
                  @endif
                </div>
              </div>
            @empty
              <div class="mz-empty">No stages yet. <a href="{{ route('job-master.edit', $job->id) }}">Add the stages</a>.</div>
            @endforelse
          </div>
          @if($acts->flatMap->documents->contains(fn ($d) => $yes($d->mandatory)))<div class="wf-note"><b style="color:#c2362f">*</b> required document</div>@endif
        </div>

        <div class="mz-card wf-sum">
          <div class="mz-card-h"><h3>Fees</h3><span style="font-size:.74rem;color:var(--muted)">defaults on a quotation</span></div>
          <table>
            @foreach($rows as $r)
              <tr><td>{{ $nice($r['name']) }}</td><td class="n">{{ $m($r['fee']) }}</td></tr>
            @endforeach
            <tr><td>VAT</td><td class="n">{{ $m($vat) }}</td></tr>
            <tr class="t"><td>Total</td><td class="n">{{ $m($fee + $vat) }}</td></tr>
          </table>
          <div class="wf-note">The fees are the defaults on a new quotation; they can be changed on each quotation.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<dialog class="jt-dlg" id="jtDlg">
  <form method="POST" action="{{ route('job-master.duplicate', $job->id) }}">@csrf
    <div class="h">Duplicate job type</div>
    <div class="b">Copies every stage, task, checklist, form and document. The copy starts switched off.<br><br>
      <label style="font-weight:600">Name of the copy<input type="text" name="name" value="{{ $job->name }} (copy)" required maxlength="255"></label></div>
    <div class="f"><button type="button" class="mz-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-content-copy"></i> Duplicate</button></div>
  </form>
</dialog>
@endsection

@section('script')
<script>
document.getElementById('wfDup').addEventListener('click', function () { document.getElementById('jtDlg').showModal(); });
</script>
@endsection
