<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Approval · {{ $project->name }}</title>
<style>
  :root { --ink:#111827; --muted:#6b7280; --line:#e5e7eb; --soft:#f5f6fa; --accent:#4f46e5; --good:#059669; --bad:#dc2626; --amber:#b45309; }
  * { box-sizing:border-box; }
  body { margin:0; background:var(--soft); color:var(--ink); font:15px/1.5 Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
  .wrap { max-width:820px; margin:0 auto; padding:24px 16px 48px; }
  .brand { font-size:13px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--accent); }
  h1 { font-size:24px; margin:4px 0 2px; letter-spacing:-.01em; }
  .sub { color:var(--muted); font-size:14px; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:18px; margin-top:16px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
  .chip { display:inline-block; padding:2px 10px; border-radius:99px; font-size:12px; font-weight:700; background:#eef0ff; color:var(--accent); }
  .brief { white-space:pre-line; background:var(--soft); border-radius:12px; padding:14px; margin-top:10px; }
  .preview { display:inline-flex; align-items:center; gap:6px; margin-top:12px; padding:10px 16px; border-radius:10px; background:var(--ink); color:#fff; text-decoration:none; font-weight:600; }
  table { width:100%; border-collapse:collapse; font-size:14px; }
  th { text-align:left; font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); padding:8px; border-bottom:1px solid var(--line); }
  td { padding:10px 8px; border-bottom:1px solid var(--line); vertical-align:top; }
  td .b { position:static; border-radius:0;  white-space:pre-line; color:#374151; font-size:13px; margin-top:4px; }
  .cmt { border-left:3px solid var(--line); padding:6px 10px; margin-top:8px; font-size:14px; }
  .cmt small { color:var(--muted); display:block; }
  label { display:block; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:12px 0 4px; }
  input, textarea { width:100%; border:1px solid #d1d5db; border-radius:10px; padding:10px 12px; font:inherit; }
  input:focus, textarea:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px #e0e3ff; }
  .btns { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
  button { border:0; border-radius:12px; padding:13px 20px; font:inherit; font-weight:700; cursor:pointer; flex:1; min-width:160px; }
  .ok { background:var(--good); color:#fff; } .ch { background:#fff; color:var(--amber); border:1px solid #f3d9a8; }
  .msg { border-radius:12px; padding:14px 16px; margin-top:16px; font-weight:600; }
  .msg.good { background:#ecfdf5; color:var(--good); } .msg.bad { background:#fef2f2; color:var(--bad); } .msg.info { background:#fff7ed; color:var(--amber); }
  .err { color:var(--bad); font-size:13px; margin-top:4px; }
  .foot { text-align:center; color:var(--muted); font-size:12px; margin-top:26px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">{{ $storeName }}</div>
  <h1>{{ $a->deliverable_id ? ($items->first()->title ?? 'Approval') : 'Content calendar · ' . \Carbon\Carbon::parse($period)->format('F Y') }}</h1>
  <div class="sub">{{ $project->name }} · {{ $stage }}</div>

  @if(session('success'))<div class="msg good">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="msg bad">{{ session('error') }}</div>@endif

  @if($a->status !== 'pending' && !session('success'))
    <div class="msg {{ $a->status === 'approved' ? 'good' : 'info' }}">
      @if($a->status === 'approved') Approved by {{ $a->responded_by }} on {{ \Carbon\Carbon::parse($a->responded_at)->format('d M Y, H:i') }}.
      @elseif($a->status === 'changes') Changes requested by {{ $a->responded_by }} on {{ \Carbon\Carbon::parse($a->responded_at)->format('d M Y, H:i') }}.
      @else This request was replaced by a newer one — please use the latest link you received. @endif
    </div>
  @elseif($expired)
    <div class="msg info">This link has expired — please ask the team for a new one.</div>
  @endif

  @if($a->deliverable_id)
    @php $d = $items->first(); @endphp
    <div class="card">
      <span class="chip">{{ $types[$d->type_id] ?? 'Item' }}</span>
      @if($d->platform)<span class="chip" style="background:#f1f5f9;color:#475569">{{ $d->platform }}</span>@endif
      @if($d->post_date)<span class="sub" style="margin-left:6px">Planned for {{ \Carbon\Carbon::parse($d->post_date)->format('d M Y') }}</span>@endif
      @if($d->brief)<div class="brief">{{ $d->brief }}</div>@endif
      @if($d->preview_url && preg_match('#^https?://#i', $d->preview_url))
        <a class="preview" href="{{ $d->preview_url }}" target="_blank" rel="noopener">▶ Open the file to review</a>
      @elseif(!$d->brief)
        <div class="sub" style="margin-top:8px">The team will share the file with you separately.</div>
      @endif
      @if($comments->count())
        <div style="margin-top:14px"><b style="font-size:14px">Conversation</b>
          @foreach($comments as $c)<div class="cmt"><small>{{ $c->client_name ?: 'Team' }} · {{ \Carbon\Carbon::parse($c->created_at)->format('d M, H:i') }}</small>{{ $c->body }}</div>@endforeach
        </div>
      @endif
    </div>
  @else
    <div class="card" style="overflow-x:auto">
      <table>
        <thead><tr><th>Post date</th><th>Item</th><th>Platform</th></tr></thead>
        <tbody>
          @foreach($items as $d)
            <tr><td style="white-space:nowrap">{{ $d->post_date ? \Carbon\Carbon::parse($d->post_date)->format('d M') : 'TBC' }}</td>
              <td><span class="chip">{{ $types[$d->type_id] ?? '' }}</span> <b>{{ $d->title }}</b>@if($d->brief)<div class="b">{{ \Illuminate\Support\Str::limit($d->brief, 400) }}</div>@endif</td>
              <td>{{ $d->platform ?: '—' }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if($a->status === 'pending' && !$expired)
    <form class="card" method="POST" action="{{ route('pm.approve.respond', $a->token) }}" id="apForm">
      @csrf
      <b>Your decision</b>
      <label for="apName">Your name</label>
      <input id="apName" name="name" required maxlength="120" value="{{ old('name', $project->client_contact) }}">
      @error('name')<div class="err">{{ $message }}</div>@enderror
      <label for="apNote">Comments <span style="text-transform:none;font-weight:500">(required when asking for changes)</span></label>
      <textarea id="apNote" name="note" rows="4" maxlength="5000" placeholder="What should change? Be as specific as you can.">{{ old('note') }}</textarea>
      @error('note')<div class="err">{{ $message }}</div>@enderror
      <div class="btns">
        <button class="ok" type="submit" name="decision" value="approve">✓ Approve</button>
        <button class="ch" type="submit" name="decision" value="changes">Request changes</button>
      </div>
    </form>
  @endif
  <div class="foot">Sent by {{ $storeName }} · secure approval link</div>
</div>
<script>
  (function () { var f = document.getElementById('apForm'); if (!f) return; var sent = false;
    f.addEventListener('submit', function (e) { if (sent) { e.preventDefault(); return; } sent = true; setTimeout(function () { f.querySelectorAll('button').forEach(function (b) { b.disabled = true; }); }, 0); });
  })();
</script>
</body>
</html>
