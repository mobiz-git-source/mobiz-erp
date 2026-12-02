@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => collect()])
<style>
  .pp-f { display:flex; flex-wrap:wrap; gap:6px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pp-f a { padding:6px 12px; border-radius:99px; font-size:.78rem; font-weight:600; color:#475569; text-decoration:none; background:var(--soft); }
  .pp-f a.on { background:var(--accent); color:#fff; }
  .pp-pkg { display:flex; flex-wrap:wrap; gap:4px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Client projects</h1><p>Each project holds a client's monthly package or a one-off job</p></div>
        <div class="mz-right">
          <a href="{{ route('pm.projects.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New project</a>
          @include('partials.back-link', ['url' => route('pm.dashboard')])
        </div>
      </div>
      @include('pm._nav')
      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="pp-f">
          @foreach(['active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $l)
            @if($k === 'all' || ($counts[$k] ?? 0) || $k === 'active')
              <a href="{{ route('pm.projects', ['status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $l }}{{ $k !== 'all' ? ' · ' . ($counts[$k] ?? 0) : '' }}</a>
            @endif
          @endforeach
          <input type="search" id="ppQ" class="fc" placeholder="Search…" style="width:220px;margin-left:auto;height:32px">
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="ppT">
            <thead><tr><th>Project</th><th>Client</th><th>Type</th><th>Monthly package</th><th>Account manager</th><th class="n">Open items</th><th class="n">Monthly fee</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($projects as $p)
                <tr data-text="{{ strtolower($p->name . ' ' . $p->code . ' ' . ($customers[$p->customer_id] ?? '')) }}">
                  <td><a href="{{ route('pm.projects.show', $p->id) }}"><b>{{ $p->name }}</b></a><div class="mz-note">{{ $p->code }}</div></td>
                  <td>{{ $customers[$p->customer_id] ?? ($p->client_contact ?: '—') }}</td>
                  <td>{{ $p->kind === 'retainer' ? 'Monthly' : 'One-off' }}</td>
                  <td><div class="pp-pkg">
                    @forelse(($items[$p->id] ?? collect())->where('qty', '>', 0) as $it)
                      <span class="pm-chip" style="--c:{{ optional($types->get($it->type_id))->color ?? '#64748b' }}">{{ $it->qty }} × {{ optional($types->get($it->type_id))->name ?? 'type' }}</span>
                    @empty <span class="mz-note">—</span> @endforelse
                  </div></td>
                  <td>{{ $users[$p->account_manager_id] ?? '—' }}</td>
                  <td class="n">{{ $open[$p->id] ?? 0 }}</td>
                  <td class="n">{{ $p->monthly_fee !== null ? number_format((float) $p->monthly_fee, $currency) : '—' }}</td>
                  <td><span class="pm-tag {{ ['active' => 'ok', 'paused' => 'warn', 'cancelled' => 'bad'][$p->status] ?? '' }}">{{ ucfirst($p->status) }}</span></td>
                  <td style="white-space:nowrap"><a class="mz-btn" href="{{ route('pm.projects.show', $p->id) }}"><i class="mdi mdi-view-column-outline"></i> Open</a>
                    <a class="mz-btn" href="{{ route('pm.projects.edit', $p->id) }}"><i class="mdi mdi-pencil-outline"></i></a></td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">No projects here. <a href="{{ route('pm.projects.create') }}">Create a project</a>.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  document.getElementById('ppQ').addEventListener('input', function () {
    const s = this.value.trim().toLowerCase();
    document.querySelectorAll('#ppT tbody tr[data-text]').forEach(tr => tr.style.display = !s || tr.dataset.text.includes(s) ? '' : 'none');
  });
</script>
@endsection
