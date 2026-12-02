@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) the store's own outgoing email account (SMTP), used by the Email button on document prints --}}
@include('partials.mz-style')
<style>
  .se-grid { display:grid; grid-template-columns:minmax(0, 1fr) 340px; gap:16px; align-items:start; }
  @media (max-width: 1000px) { .se-grid { grid-template-columns:1fr; } }
  .se-form { padding:20px; }
  .se-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  .se-row.three { grid-template-columns:2fr 1fr 1fr; }
  @media (max-width: 700px) { .se-row, .se-row.three { grid-template-columns:1fr; } }
  .se-f { margin-bottom:14px; }
  .se-f label { display:block; font-size:.72rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:6px; }
  .se-f label.req:after { content:" *"; color:#dc2626; }
  .se-f input, .se-f select { width:100%; height:40px; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.88rem; background:#fff; }
  .se-f input:focus, .se-f select:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .se-f .hint { font-size:.74rem; color:var(--muted); margin-top:4px; }
  .se-sec { font-size:.8rem; font-weight:800; color:var(--accent); margin:6px 0 12px; padding-bottom:6px; border-bottom:1px solid var(--line); }
  .se-btn { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .se-btn.ghost { background:#fff; color:#374151; border:1px solid var(--line); }
  .se-side { padding:18px; font-size:.82rem; line-height:1.55; color:#374151; }
  .se-side h3 { font-size:.9rem; font-weight:800; margin:0 0 8px; }
  .se-side table { width:100%; font-size:.78rem; border-collapse:collapse; margin-top:6px; }
  .se-side td { padding:4px 0; border-bottom:1px solid #f1f3f8; }
  .se-side td:last-child { text-align:right; color:#6b7280; white-space:nowrap; }
  .se-state { display:inline-flex; align-items:center; gap:6px; font-size:.74rem; font-weight:800; padding:3px 10px; border-radius:999px; }
  .se-state.on { background:#ecfdf5; color:#047857; } .se-state.off { background:#fef3c7; color:#92400e; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Store email settings</h1><p>{{ $store->invoice_company_name ?: $store->name }} · the account documents are emailed from</p></div>
        <div class="mz-right">
          @if($ms)<span class="se-state on">● Set up · {{ $ms->from_address }}</span>@else<span class="se-state off">● Not set up yet</span>@endif
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="se-grid">
        <div>
          <div class="mz-card">
            <form class="se-form" method="POST" action="{{ route('store-email.update') }}" autocomplete="off">
              @csrf
              <div class="se-sec">Sender</div>
              <div class="se-row">
                <div class="se-f">
                  <label class="req" for="from_address">From address</label>
                  <input type="email" id="from_address" name="from_address" required value="{{ old('from_address', $ms->from_address ?? $store->email) }}" placeholder="accounts@yourcompany.com">
                </div>
                <div class="se-f">
                  <label for="from_name">From name</label>
                  <input type="text" id="from_name" name="from_name" value="{{ old('from_name', $ms->from_name ?? ($store->invoice_company_name ?: $store->name)) }}">
                </div>
              </div>
              <div class="se-f">
                <label for="reply_to">Replies go to</label>
                <input type="email" id="reply_to" name="reply_to" value="{{ old('reply_to', $ms->reply_to ?? '') }}" placeholder="leave blank to use the store email{{ $store->email ? ' (' . $store->email . ')' : '' }}">
              </div>

              <div class="se-sec" style="margin-top:8px">Mail server (SMTP)</div>
              <div class="se-row three">
                <div class="se-f">
                  <label class="req" for="host">Server</label>
                  <input type="text" id="host" name="host" required value="{{ old('host', $ms->host ?? '') }}" placeholder="smtp.office365.com">
                </div>
                <div class="se-f">
                  <label class="req" for="port">Port</label>
                  <input type="number" id="port" name="port" required value="{{ old('port', $ms->port ?? 587) }}">
                </div>
                <div class="se-f">
                  <label for="encryption">Security</label>
                  @php $enc = old('encryption', $ms->encryption ?? 'tls'); @endphp
                  <select id="encryption" name="encryption">
                    <option value="tls" {{ $enc === 'tls' ? 'selected' : '' }}>TLS (port 587)</option>
                    <option value="ssl" {{ $enc === 'ssl' ? 'selected' : '' }}>SSL (port 465)</option>
                    <option value="" {{ ($enc === '' || $enc === null) ? 'selected' : '' }}>None</option>
                  </select>
                </div>
              </div>
              <div class="se-row">
                <div class="se-f">
                  <label for="username">Username</label>
                  <input type="text" id="username" name="username" value="{{ old('username', $ms->username ?? '') }}" placeholder="usually the full email address" autocomplete="off">
                </div>
                <div class="se-f">
                  <label for="password">Password</label>
                  <input type="password" id="password" name="password" value="" autocomplete="new-password" placeholder="{{ $ms ? 'saved · leave blank to keep it' : 'mail account or app password' }}">
                  <div class="hint">Stored encrypted. For Gmail / Microsoft 365 with two-step sign-in, use an app password.</div>
                </div>
              </div>
              <button type="submit" class="se-btn">Save settings</button>
            </form>
          </div>

          @if($ms)
          <div class="mz-card" style="margin-top:16px">
            <form class="se-form" method="POST" action="{{ route('store-email.test') }}" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
              @csrf
              <div class="se-f" style="flex:1 1 260px;margin:0">
                <label for="test_to">Send a test email to</label>
                <input type="email" id="test_to" name="test_to" required value="{{ old('test_to', Auth::user()->email && filter_var(Auth::user()->email, FILTER_VALIDATE_EMAIL) ? Auth::user()->email : '') }}" placeholder="you@yourcompany.com">
              </div>
              <button type="submit" class="se-btn ghost">Send test</button>
            </form>
          </div>
          @endif
        </div>

        <div class="mz-card se-side">
          <h3>Common settings</h3>
          Use the details of the mailbox the store sends from. Your email provider or IT can confirm them.
          <table>
            <tr><td>Microsoft 365 / Outlook</td><td>smtp.office365.com · 587 · TLS</td></tr>
            <tr><td>Google Workspace / Gmail</td><td>smtp.gmail.com · 587 · TLS</td></tr>
            <tr><td>Zoho Mail</td><td>smtp.zoho.com · 465 · SSL</td></tr>
            <tr><td>GoDaddy (Titan)</td><td>smtp.titan.email · 465 · SSL</td></tr>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
