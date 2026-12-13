@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) A company document: details, responsible person and reminder, files, renewal (new version) and the
     whole renewal history (DmsCareController@show) --}}
@include('partials.mz-style')
@php
    $p = fn ($v) => $v ? \Carbon\Carbon::parse($v) : null;
    $exp = $p($d->expired_date); $days = $exp ? (int) \Carbon\Carbon::today()->diffInDays($exp, false) : null;
    $win = (int) ($d->remind_days ?: 30);
    $st = $d->status === 'Renewed' ? ['renewed', 'Renewed'] : (!$exp ? ['noexp', 'No expiry'] : ($days < 0 ? ['expired', 'Expired ' . abs($days) . ' d ago'] : ($days <= $win ? ['soon', $days === 0 ? 'Expires today' : $days . ' days left'] : ['valid', 'Valid · ' . $days . ' d'])));
    $fname = fn ($f) => preg_replace('/^\d+-[a-z0-9]{6}-/', '', $f);
    $icon = fn ($f) => match (strtolower(pathinfo($f, PATHINFO_EXTENSION))) { 'pdf' => 'mdi-file-pdf-box', 'jpg', 'jpeg', 'png', 'webp', 'gif' => 'mdi-file-image-outline', 'doc', 'docx' => 'mdi-file-word-outline', 'xls', 'xlsx' => 'mdi-file-excel-outline', default => 'mdi-file-outline' };
    $next = (function () use ($d, $exp, $p) { $is = $p($d->issue_date); $base = $exp && $exp->isFuture() ? $exp->copy() : \Carbon\Carbon::today();
        $m = ($is && $exp && $exp->gt($is)) ? max(1, (int) round($is->diffInDays($exp) / 30.44)) : 12; return $base->addMonths($m)->format('Y-m-d'); })();
    $totalCost = $chain->sum(fn ($x) => (float) $x->renewal_cost);
@endphp
<style>
  .dv-grid { display:grid; grid-template-columns:minmax(0, 1fr) 360px; gap:12px; align-items:start; }
  @media (max-width: 1000px) { .dv-grid { grid-template-columns:minmax(0, 1fr); } }
  .dv-pill { font-size:.72rem; font-weight:800; padding:4px 11px; border-radius:999px; vertical-align:middle; margin-left:6px; }
  .dv-pill.expired { background:#fdecec; color:#b91c1c; } .dv-pill.soon { background:#fff4e0; color:#b45309; } .dv-pill.valid { background:#e7f8ef; color:#047857; } .dv-pill.noexp, .dv-pill.renewed { background:#eef0f6; color:#475569; }
  .dv-facts { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); } .dv-facts div { padding:12px 16px; border-right:1px solid #f0f1f6; border-bottom:1px solid #f0f1f6; }
  @media (max-width: 640px) { .dv-facts { grid-template-columns:1fr 1fr; } }
  .dv-facts span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; } .dv-facts b { font-size:.9rem; }
  .dv-file { display:flex; align-items:center; gap:10px; padding:9px 16px; border-bottom:1px solid #f4f5f9; font-size:.84rem; } .dv-file a { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .dv-file i.mdi { font-size:20px; color:#6366f1; } .dv-file form { margin:0; } .dv-file button { border:1px solid #f1d4d4; background:#fff; color:#c2362f; border-radius:8px; height:28px; width:30px; cursor:pointer; }
  .dv-up { display:flex; gap:8px; align-items:center; padding:10px 16px; } .dv-up input[type=file] { flex:1; font-size:.78rem; }
  .dv-tl { padding:6px 16px 14px; position:relative; }
  .dv-v { position:relative; padding:0 0 14px 26px; } .dv-v:before { content:""; position:absolute; left:7px; top:6px; bottom:-2px; width:2px; background:#e6e8f0; } .dv-v:last-child:before { display:none; }
  .dv-v i.dot { position:absolute; left:0; top:4px; width:16px; height:16px; border-radius:50%; background:#cbd5e1; border:3px solid #fff; box-shadow:0 0 0 1px #e6e8f0; }
  .dv-v.cur i.dot { background:#4f46e5; } .dv-v.me { background:#f7f7ff; border-radius:10px; margin-left:-8px; padding-left:34px; } .dv-v.me i.dot { left:8px; }
  .dv-v b { font-size:.86rem; } .dv-v small { display:block; color:var(--muted); font-size:.74rem; } .dv-v a.f { font-size:.74rem; margin-right:8px; }
  .dv-care { display:grid; grid-template-columns:1fr 1fr; gap:10px; padding:12px 16px; } .dv-care label { display:flex; flex-direction:column; gap:4px; font-size:.66rem; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:.04em; }
  .dv-care input, .dv-care select, .dv-care textarea, .dv-dlg input, .dv-dlg select, .dv-dlg textarea { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font:inherit; font-size:.84rem; text-transform:none; letter-spacing:0; color:#1f2937; }
  .dv-care textarea, .dv-dlg textarea { height:auto; padding:7px 9px; } .dv-care .w, .dv-dlg .w { grid-column:1 / -1; }
  dialog.dv-dlg { border:0; border-radius:16px; padding:0; width:min(520px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.dv-dlg * { box-sizing:border-box; } dialog.dv-dlg::backdrop { background:rgba(17,24,39,.45); }
  .dv-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .dv-dlg .b { position:static; border-radius:0;  padding:14px 18px; display:grid; grid-template-columns:1fr 1fr; gap:10px; } .dv-dlg label { display:flex; flex-direction:column; gap:4px; font-size:.66rem; font-weight:700; text-transform:uppercase; color:#64748b; }
  .dv-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .dv-dlg .mz-btn { height:34px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $d->type->name ?? 'Document' }}<span class="dv-pill {{ $st[0] }}">{{ $st[1] }}</span></h1><p>{{ $d->reference_no }}{{ $chain->count() > 1 ? ' · version ' . ($chain->count() - $chain->search(fn ($x) => $x->id === $d->id)) . ' of ' . $chain->count() : '' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('documents.index') }}"><i class="mdi mdi-arrow-left"></i> Documents</a>
          @if($d->status !== 'Renewed')
            <a class="mz-hb" href="{{ route('documents.edit', $d->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
            <button type="button" class="mz-hb solid" onclick="document.getElementById('dvRenew').showModal()"><i class="mdi mdi-autorenew"></i> Renew</button>
          @else
            @php $curV = $chain->first(); @endphp
            @if($curV && $curV->id !== $d->id)<a class="mz-hb solid" href="{{ route('documents.view', $curV->id) }}"><i class="mdi mdi-arrow-right"></i> Current version</a>@endif
          @endif
        </div>
      </div>
      @foreach(['success' => 'ok', 'info' => 'info', 'error' => 'err'] as $k => $c)@if(session($k))<div class="mz-alert {{ $c }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="dv-grid">
        <div>
          <div class="mz-card"><div class="dv-facts">
            <div><span>Reference no</span><b>{{ $d->reference_no }}</b></div>
            <div><span>Issued</span><b>{{ $p($d->issue_date) ? $p($d->issue_date)->format('d M Y') : '–' }}</b></div>
            <div><span>Expires</span><b>{{ $exp ? $exp->format('d M Y') : 'No expiry' }}</b></div>
            <div><span>Responsible</span><b>{{ $d->owner->name ?? '–' }}</b></div>
            <div><span>Reminder</span><b>{{ $d->remind_days ? $d->remind_days . ' days before' : 'Company default' }}</b></div>
            <div><span>Renewal cost</span><b>{{ $d->renewal_cost !== null ? number_format((float) $d->renewal_cost, $dec) : '–' }}</b></div>
            @if($d->asset_type_id && $d->assetType)<div><span>Asset type</span><b><a href="{{ route('asset-type.index') }}">{{ $d->assetType->name }}</a></b></div>@endif
            @if(!empty($d->purchase_id))<div><span>Purchase</span><b><a href="{{ route('warehouse-purchase.view', $d->purchase_id) }}">{{ \Illuminate\Support\Facades\DB::table('purchase')->where('id', $d->purchase_id)->value('invoice_no') ?? 'Open' }}</a></b></div>@endif
          </div>@if($d->notes)<div style="padding:12px 16px;font-size:.86rem">{{ $d->notes }}</div>@endif</div>

          <div class="mz-card"><div class="mz-card-h"><h3>Files</h3><span style="font-size:.74rem;color:var(--muted)">{{ $d->details->count() }}</span></div>
            @forelse($d->details as $f)
              <div class="dv-file"><i class="mdi {{ $icon($f->file_path) }}"></i><a href="{{ asset('storage/documents/' . $f->file_path) }}" target="_blank" rel="noopener">{{ $fname($f->file_path) }}</a>
                @if($d->status !== 'Renewed')<form method="POST" action="{{ route('documents.file.remove', $f->id) }}" onsubmit="return confirm('Remove this file?')">@csrf @method('DELETE')<button type="submit" title="Remove"><i class="mdi mdi-trash-can-outline"></i></button></form>@endif</div>
            @empty<div class="mz-empty">No files yet.</div>@endforelse
            @if($d->status !== 'Renewed')
              <form class="dv-up" method="POST" action="{{ route('documents.files.add', $d->id) }}" enctype="multipart/form-data">@csrf<input type="file" name="files[]" multiple required><button class="mz-btn" type="submit"><i class="mdi mdi-upload"></i> Add</button></form>
            @endif
          </div>
        </div>
        <div>
          @if($d->status !== 'Renewed')
            <div class="mz-card"><div class="mz-card-h"><h3>Responsible &amp; reminder</h3></div>
              <form class="dv-care" method="POST" action="{{ route('documents.care', $d->id) }}">@csrf
                <label>Responsible<select name="owner_user_id"><option value="">–</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected($d->owner_user_id == $u->id)>{{ $u->name }}</option>@endforeach</select></label>
                <label>Remind days before<input type="number" name="remind_days" min="1" max="365" value="{{ $d->remind_days }}" placeholder="30"></label>
                <label class="w">Notes<textarea name="notes" rows="2">{{ $d->notes }}</textarea></label>
                <div class="w"><button class="mz-btn pri" type="submit" style="height:34px"><i class="mdi mdi-content-save-outline"></i> Save</button></div>
              </form>
            </div>
          @endif
          <div class="mz-card"><div class="mz-card-h"><h3>Renewal history</h3>@if($totalCost > 0)<span style="font-size:.74rem;color:var(--muted)">renewals {{ number_format($totalCost, $dec) }}</span>@endif</div>
            <div class="dv-tl">
              @foreach($chain as $i => $v)
                <div class="dv-v {{ $i === 0 ? 'cur' : '' }} {{ $v->id === $d->id ? 'me' : '' }}"><i class="dot"></i>
                  @if($v->id === $d->id)<b>{{ $v->reference_no }}</b>@else<a href="{{ route('documents.view', $v->id) }}"><b>{{ $v->reference_no }}</b></a>@endif
                  <small>{{ $p($v->issue_date) ? $p($v->issue_date)->format('d M Y') : '?' }} → {{ $p($v->expired_date) ? $p($v->expired_date)->format('d M Y') : 'no expiry' }}{{ $v->renewal_cost !== null ? ' · cost ' . number_format((float) $v->renewal_cost, $dec) : '' }}</small>
                  @if($v->status === 'Renewed')<small>Renewed {{ $v->renewed_at ? \Carbon\Carbon::parse($v->renewed_at)->format('d M Y') : '' }}{{ $v->renewedBy ? ' by ' . $v->renewedBy->name : '' }}</small>@else<small style="color:#047857;font-weight:700">Current</small>@endif
                  @foreach($v->details->take(3) as $f)<a class="f" href="{{ asset('storage/documents/' . $f->file_path) }}" target="_blank" rel="noopener"><i class="mdi mdi-paperclip"></i>{{ \Illuminate\Support\Str::limit($fname($f->file_path), 22) }}</a>@endforeach
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@if($d->status !== 'Renewed')
<dialog class="dv-dlg" id="dvRenew">
  <form method="POST" action="{{ route('documents.renew', $d->id) }}" enctype="multipart/form-data">@csrf
    <div class="h">Renew {{ $d->type->name ?? 'document' }}</div>
    <div class="b">
      <div class="w" style="background:#f6f7fb;border-radius:10px;padding:8px 10px;font-size:.8rem;color:#475569">Now: {{ $d->reference_no }}{{ $exp ? ' · expires ' . $exp->format('d M Y') : '' }}. It stays in the history.</div>
      <label>New reference no *<input type="text" name="reference_no" required maxlength="255" value="{{ $d->reference_no }}"></label>
      <label>Renewal cost<input type="number" step="0.001" min="0" name="renewal_cost" placeholder="Optional"></label>
      <label>Issue date *<input type="date" name="issue_date" required value="{{ date('Y-m-d') }}"></label>
      <label>New expiry date<input type="date" name="expired_date" value="{{ $next }}"></label>
      <label>Responsible<select name="owner_user_id"><option value="">–</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected($d->owner_user_id == $u->id)>{{ $u->name }}</option>@endforeach</select></label>
      <label>Remind days before<input type="number" name="remind_days" min="1" max="365" value="{{ $d->remind_days }}" placeholder="30"></label>
      <label class="w">New document (scan / PDF)<input type="file" name="files[]" multiple style="height:auto;padding:6px"></label>
      <label class="w">Notes<textarea name="notes" rows="2"></textarea></label>
    </div>
    <div class="f"><button type="button" class="mz-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-autorenew"></i> Renew</button></div>
  </form>
</dialog>
@endif
@endsection
