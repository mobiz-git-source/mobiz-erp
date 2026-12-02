@extends('layouts.layout')
@section('content')
{{-- Route assign list (modernised 2026-10-31). Same routes and DataTable as before. --}}
<style>
  .main-panel.ra-page { flex:1 1 auto; width:auto !important; min-width:0; }
  .ra-page > .content-wrapper { padding:10px !important; }
  .ra { --ink:#0f172a; --muted:var(--mz-muted); --line:#e3e7ef; --soft:#f6f7fb; --accent:var(--mz-accent);
        width:100%; background:#fff; border-radius:16px; border:1px solid #eceef4;
        box-shadow:0 10px 30px -18px rgba(15,23,42,.25); overflow:hidden; }
  .ra-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:16px 20px;
             background:linear-gradient(135deg, #4f46e5 0%, #6d5dfc 55%, #8b7cff 100%); color:#fff; }
  .ra-head h4 { margin:0 !important; font-size:1.15rem !important; font-weight:700 !important; color:#fff !important; }
  .ra-head p { margin:2px 0 0 !important; font-size:.8rem; opacity:.85; color:#fff !important; }
  .ra-new { display:inline-flex; align-items:center; gap:6px; height:36px; padding:0 16px; border-radius:10px; font-size:.84rem; font-weight:600;
            background:#fff; color:var(--accent) !important; text-decoration:none !important; box-shadow:0 6px 14px -8px rgba(15,23,42,.5); }
  .ra-new:hover { filter:brightness(.97); }
  .ra-body { padding:16px 20px 20px; }
  .ra-alert { border-radius:10px; padding:10px 14px; font-size:.84rem; margin-bottom:14px; border:1px solid; }
  .ra-alert.danger { background:#fdeeee; border-color:#f6d0d0; color:#a32d2d; }
  .ra-alert.info { background:#eef5ff; border-color:#d6e6fb; color:#1a4a8a; }
  .ra-alert.success { background:#e9f8f1; border-color:#c8ecda; color:#12805c; }
  .ra #value-table { width:100% !important; }
  .ra #value-table thead th { background:var(--soft) !important; color:#64748b !important; font-size:var(--mz-th-size) !important; font-weight:700 !important;
                              letter-spacing:.05em; text-transform:uppercase; border-bottom:1px solid var(--line) !important; padding:11px 12px !important; }
  .ra #value-table td { padding:10px 12px !important; font-size:.86rem; color:var(--ink); vertical-align:middle; border-top:1px solid #f0f2f6 !important; }
  .ra-muted { color:var(--muted); }
  .ra-actions { display:flex; gap:6px; justify-content:flex-end; margin:0; }
  .ra-ic { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:9px; border:1px solid var(--line);
           background:#fff; color:#475569 !important; cursor:pointer; padding:0; text-decoration:none !important; }
  .ra-ic:hover { border-color:#c9cdf8; color:var(--accent) !important; background:#f7f7ff; }
  .ra-ic.del:hover { border-color:#f3c6c6; color:#c2362f !important; background:#fff5f5; }
  .ra .dataTables_wrapper .dataTables_filter input, .ra .dataTables_wrapper .dataTables_length select {
      border:1px solid var(--line) !important; border-radius:9px !important; height:34px; padding:0 10px !important; outline:none; }
  .ra-empty { text-align:center; color:var(--muted); padding:26px 10px !important; }
</style>

<div class="main-panel ra-page">
  <div class="content-wrapper">
    <div class="ra">
      <div class="ra-head">
        <div>
          <h4>Assigned routes</h4>
          <p>Which van and sales executive covers each route.</p>
        </div>
        <a href="{{ route('route-assign.create') }}" class="ra-new">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
          New route assign
        </a>
      </div>

      <div class="ra-body">
        @foreach (['error' => 'danger', 'info' => 'info', 'success' => 'success'] as $flashKey => $flashClass)
          @if (session($flashKey))
            <div class="ra-alert {{ $flashClass }}">{{ session($flashKey) }}</div>
          @endif
        @endforeach

        <div class="table-responsive">
          <table class="table" id="value-table">
            <thead>
              <tr>
                <th style="width:60px">No</th>
                <th>Route</th>
                <th>Van</th>
                <th>Sales executive</th>
                <th style="width:100px; text-align:right">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach($routeAssign as $key => $ra)
                <tr id="{{ $ra->id }}">
                  <td class="ra-muted">{{ 1 + $key }}</td>
                  <td>
                    {{ optional($ra->route)->name }}
                  </td>
                  <td>{{ optional($ra->van)->name ?? '—' }}</td>
                  <td>{{ optional($ra->user)->name ?? '—' }}</td>
                  <td>
                    <form class="ra-actions" action="{{ route('route-assign.destroy', $ra->id) }}" method="post"
                          onsubmit="return confirm('Delete this route assign?');">
                      @csrf
                      @method('DELETE')
                      <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                      <a class="ra-ic" href="{{ route('route-assign.edit', $ra->id) }}" title="Edit">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                      </a>
                      <button type="submit" class="ra-ic del" title="Delete">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                      </button>
                    </form>
                  </td>
                </tr>
              @endforeach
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
  $(document).ready(function () {
    $('#value-table').DataTable({
      language: { emptyTable: 'No routes assigned yet.' },
      columnDefs: [{ orderable: false, targets: -1 }]
    });
  });
</script>
@endsection
