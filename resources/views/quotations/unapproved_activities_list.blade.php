@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Next stage to follow up: the previous stage of the quotation is done (all its tasks completed) and the
     next one is still waiting for the client's go-ahead. Longest waiting first; WhatsApp reminder.
     Data: MobizErpController@quotation_unapprovedActivitiesList. --}}
@include('partials.mz-style')
@php
    $items = collect($unapprovedActivities)->sortByDesc(fn ($i) => $i['days_since_last_task'] ?? -1)->values();
    $over14 = $items->filter(fn ($i) => ($i['days_since_last_task'] ?? 0) > 14)->count();
@endphp
<style>
  .fu-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .fu-tbl a.l { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .fu-st { display:inline-block; padding:3px 9px; border-radius:8px; background:#eef0ff; color:#3730a3; font-weight:700; font-size:.78rem; }
  .fu-age { display:inline-block; font-size:.7rem; font-weight:800; padding:3px 9px; border-radius:7px; white-space:nowrap; background:#e6f6ef; color:#12805c; }
  .fu-age.a { background:#fff4dd; color:#a86b0f; } .fu-age.r { background:#fdecec; color:#c2362f; }
  .fu-wa { background:#25d366 !important; border-color:#25d366 !important; color:#fff !important; }
  .fu-bar { display:flex; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Next stage to follow up</h1><p>The previous stage is done; the next one waits for the client's go-ahead. Longest waiting first.</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('quotations.index') }}"><i class="mdi mdi-file-document-outline"></i> Quotations</a></div>
      </div>
      <div class="mz-kpis">
        <div class="mz-kpi"><span>Waiting for the client</span><b>{{ $items->count() }}</b><small>next stages not approved</small></div>
        <div class="mz-kpi amber"><span>Over two weeks</span><b>{{ $over14 }}</b><small>since the last task was done</small></div>
      </div>
      <div class="mz-card">
        <div class="fu-bar"><input type="search" class="mz-search" id="fuQ" placeholder="Search client, mark, quotation, job…" autocomplete="off"></div>
        <div class="mz-scroll">
          <table class="mz-tbl fu-tbl">
            <thead><tr><th>Client</th><th>Mark</th><th>Next stage</th><th>Last done</th><th>Waiting</th><th>Quotation · job</th><th></th></tr></thead>
            <tbody id="fuBody">
              @forelse($items as $i)
                @php
                    $d = $i['days_since_last_task'];
                    $msg = 'Dear ' . $i['customer_name'] . ', the ' . $i['last_task_name'] . ' for your trademark ' . $i['trademark_name'] . ' is complete. Shall we go ahead with the next stage: ' . $i['activity_name'] . '?';
                @endphp
                <tr data-q="{{ mb_strtolower(implode(' ', [$i['customer_name'], $i['trademark_name'], $i['quotation_no'], $i['job_no'], $i['activity_name']])) }}">
                  <td><b>{{ $i['customer_name'] }}</b></td>
                  <td>{{ $i['trademark_name'] }}</td>
                  <td><span class="fu-st">{{ $i['activity_name'] }}</span></td>
                  <td>{{ $i['last_task_name'] }}<span class="sub">{{ $i['last_task_end_date'] ? sys_date($i['last_task_end_date']) : '' }}</span></td>
                  <td>@if($d !== null)<span class="fu-age {{ $d > 14 ? 'r' : ($d > 7 ? 'a' : '') }}">{{ $d }} day{{ $d === 1 ? '' : 's' }}</span>@else – @endif</td>
                  <td>@if(!empty($i['quotation_id']))<a class="l" href="{{ route('quotations.edit', $i['quotation_id']) }}">{{ $i['quotation_no'] }}</a>@else{{ $i['quotation_no'] }}@endif
                    <span class="sub">@if(!empty($i['job_id']))<a href="{{ route('jobs.show', $i['job_id']) }}">{{ $i['job_no'] }}</a>@else{{ $i['job_no'] }}@endif</span></td>
                  <td class="n"><span class="mz-act">
                    @if(!empty($i['phone']))<a class="mz-btn fu-wa" href="https://wa.me/{{ $i['phone'] }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" title="Remind the client on WhatsApp"><i class="mdi mdi-whatsapp"></i></a>@endif
                    @if(!empty($i['quotation_id']))<a class="mz-btn pri" href="{{ route('quotations.edit', $i['quotation_id']) }}">Approve stage</a>@endif
                  </span></td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">Nothing waiting: every finished stage already has its next one approved.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
document.getElementById('fuQ').addEventListener('input', function () {
  var v = this.value.trim().toLowerCase();
  document.querySelectorAll('#fuBody tr[data-q]').forEach(function (r) { r.style.display = !v || r.dataset.q.indexOf(v) >= 0 ? '' : 'none'; });
});
</script>
@endsection
