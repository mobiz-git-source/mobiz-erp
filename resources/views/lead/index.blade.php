@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $stages = $leads->map(fn ($l) => optional($l->status)->status_name)->filter()->unique()->sort()->values();
@endphp
<style>
  .ll-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ll-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ll-desc { max-width:320px; white-space:normal !important; font-size:.8rem; color:#475569; }
  .ll-act { display:flex; gap:4px; justify-content:flex-end; }
  .ll-act form { margin:0; }
  .ll-act .mz-btn.d { color:var(--bad); }
  .fu-over { color:var(--bad); font-weight:600; } .fu-today { color:var(--amber); font-weight:600; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Leads list</h1><p>Every lead with its latest activity. The dashboard has the pipeline, board and quick actions.</p></div>
        <div class="mz-right">
          <a href="{{ route('leads.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New lead</a>
          @include('partials.back-link', ['url' => route('leads.index')])
        </div>
      </div>

      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = Session::get('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="ll-f">
          <input type="search" id="llQ" class="fc" placeholder="Search company, contact, source…" style="width:260px">
          <select id="llStage" class="fc"><option value="">All stages</option>@foreach($stages as $s)<option>{{ $s }}</option>@endforeach</select>
          <span class="mz-sub" id="llCount" style="margin-left:auto"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="llTable">
            <thead><tr><th class="no">#</th><th>Created</th><th>Company</th><th>Source</th><th>Stage</th><th>Owner</th><th>Assigned</th><th class="n">Value</th><th>Latest activity</th><th>Follow-up</th><th></th></tr></thead>
            <tbody>
              @forelse($leads as $i => $lead)
                @php
                    $la = $lead->latestActivity;
                    $fu = $la && $la->follow_up_date ? \Carbon\Carbon::parse($la->follow_up_date)->startOfDay() : null;
                    $c  = $lead->contacts->first();
                @endphp
                <tr data-text="{{ strtolower(implode(' ', array_filter([$lead->name, optional($lead->source)->source_name, optional($lead->status)->status_name, optional($c)->contact_name, optional($c)->email, optional($c)->phone]))) }}" data-stage="{{ optional($lead->status)->status_name }}">
                  <td class="no">{{ $i + 1 }}</td>
                  <td>{{ sys_date($lead->created_at) }}</td>
                  <td><a href="{{ route('leads.show', $lead->id) }}"><b>{{ $lead->name }}</b></a>@if($c)<div class="mz-note">{{ $c->contact_name }}{{ $c->phone ? ' · ' . $c->phone : '' }}</div>@endif</td>
                  <td>{{ optional($lead->source)->source_name ?: '—' }}</td>
                  <td>{{ optional($lead->status)->status_name ?: '—' }}</td>
                  <td>{{ optional($lead->leadowner)->name ?: '—' }}</td>
                  <td>{{ optional($lead->assignedUser)->name ?: '—' }}</td>
                  <td class="n">{{ (float) $lead->potential_value > 0 ? number_format((float) $lead->potential_value, 2) : '—' }}</td>
                  <td class="ll-desc">@if($la)<b>{{ $la->activity_type }}</b> {{ \Illuminate\Support\Str::limit((string) $la->description, 120) }}@else — @endif</td>
                  <td class="{{ $fu ? ($fu->isPast() && !$fu->isToday() ? 'fu-over' : ($fu->isToday() ? 'fu-today' : '')) : '' }}">{{ $fu ? sys_date($fu) : '—' }}</td>
                  <td><div class="ll-act">
                    <a class="mz-btn" href="{{ route('leads.show', $lead->id) }}" title="View"><i class="mdi mdi-eye-outline"></i></a>
                    <a class="mz-btn" href="{{ route('leads.edit', $lead->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
                    <form action="{{ route('leads.destroy', $lead->id) }}" method="POST" onsubmit="return confirm('Delete {{ addslashes($lead->name) }} with its contacts and activities?');">
                      @csrf @method('DELETE')
                      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                      <button type="submit" class="mz-btn d" title="Delete"><i class="mdi mdi-delete-outline"></i></button>
                    </form>
                  </div></td>
                </tr>
              @empty
                <tr><td colspan="11" class="mz-empty">No leads yet.</td></tr>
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
(function () {
  const q = document.getElementById('llQ'), st = document.getElementById('llStage'), cnt = document.getElementById('llCount');
  const rows = Array.from(document.querySelectorAll('#llTable tbody tr[data-text]'));
  function apply() {
    const s = q.value.trim().toLowerCase(), g = st.value; let n = 0;
    rows.forEach(tr => { const ok = (!s || tr.dataset.text.includes(s)) && (!g || tr.dataset.stage === g); tr.style.display = ok ? '' : 'none'; if (ok) n++; });
    cnt.textContent = n === rows.length ? rows.length + ' leads' : n + ' of ' + rows.length + ' leads';
  }
  q.addEventListener('input', apply); st.addEventListener('change', apply); apply();
})();
</script>
@endsection
