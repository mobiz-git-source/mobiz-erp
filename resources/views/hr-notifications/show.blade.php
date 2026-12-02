@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) HR notification detail - the list linked here but the page did not exist. HRNotificationController@show --}}
@include('partials.mz-style')
@php
  $n = $hrNotification;
  $pr = ['Urgent' => 'cancel', 'Important' => 'warn'][$n->priority] ?? 'info';
@endphp
<style>
  .hn-pill { display:inline-block; font-size:.68rem; font-weight:800; padding:2px 10px; border-radius:999px; }
  .hn-pill.cancel { background:var(--bad-soft); color:var(--bad); } .hn-pill.warn { background:var(--amber-soft); color:var(--amber); } .hn-pill.info { background:#eef0ff; color:#3730a3; }
  .hn-msg { padding:16px 18px; font-size:.9rem; line-height:1.6; white-space:pre-wrap; word-break:break-word; }
  .hn-att { display:flex; align-items:center; gap:10px; padding:12px 18px; border-top:1px solid var(--line); font-size:.84rem; }
  .hn-att i { font-size:1.3rem; color:var(--accent); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $n->title }}</h1>
          <p>{{ $n->type }} · sent {{ $n->created_at ? sys_date($n->created_at) . ' ' . $n->created_at->format('H:i') : '' }}{{ $n->creator ? ' by ' . $n->creator->name : '' }} · to {{ $n->target_type }}</p>
        </div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('hr-notifications.index')])</div>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Priority</span><b><span class="hn-pill {{ $pr }}">{{ $n->priority ?: 'Normal' }}</span></b></div>
        <div class="mz-kpi"><span>Recipients</span><b>{{ $stats['total'] }}</b></div>
        <div class="mz-kpi good"><span>Read</span><b>{{ $stats['read'] }}</b><small>{{ $stats['total'] ? round($stats['read'] / $stats['total'] * 100) : 0 }}%</small></div>
        <div class="mz-kpi amber"><span>Unread</span><b>{{ $stats['unread'] }}</b></div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="mz-card-h"><h3>Message</h3></div>
        <div class="hn-msg">{{ $n->message }}</div>
        @if($n->attachment_path)
          <div class="hn-att"><i class="mdi mdi-paperclip"></i>
            <a href="{{ route('hr-notifications.attachment', $n->id) }}">{{ $n->attachment_name ?: 'Attachment' }}</a>
            @if($n->attachment_size)<span class="mz-sub">{{ number_format($n->attachment_size / 1024, 0) }} KB</span>@endif
          </div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Recipients</h3><input class="mz-search" id="hnQ" placeholder="Filter recipients…"></div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="hnTbl">
            <thead><tr><th>#</th><th>User</th><th>Department</th><th>Delivered</th><th>Status</th><th>Read at</th></tr></thead>
            <tbody>
              @forelse($n->recipients as $i => $r)
                <tr>
                  <td style="color:var(--muted)">{{ $i + 1 }}</td>
                  <td>{{ optional($r->user)->name ?? '–' }}</td>
                  <td>{{ optional($r->department)->name ?? '–' }}</td>
                  <td>{{ $r->delivered_at ? sys_date($r->delivered_at) : '–' }}</td>
                  <td>@if($r->is_read)<span class="pill ok">Read</span>@else<span class="hn-pill warn">Unread</span>@endif</td>
                  <td>{{ $r->read_at ? sys_date($r->read_at) . ' ' . $r->read_at->format('H:i') : '–' }}</td>
                </tr>
              @empty
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:18px">No recipients.</td></tr>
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
document.getElementById('hnQ').addEventListener('input', function () {
  var v = this.value.toLowerCase();
  document.querySelectorAll('#hnTbl tbody tr').forEach(function (tr) { tr.style.display = tr.textContent.toLowerCase().indexOf(v) >= 0 ? '' : 'none'; });
});
</script>
@endsection
