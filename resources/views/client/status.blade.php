<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
{{-- (2026-12-05) the client's status page (no login): their marks, where each stands, renewals, job progress and the
     documents shared with them. TrademarkCareController@clientPage. --}}
@php
    $co = $store->invoice_company_name ?: ($store->name ?? '');
    $logo = $store && $store->logo ? rtrim((string) config('app.asset_base_url', url('/')), '/') . '/uploads/store/' . $store->logo : null;
    $life = \App\Models\Trademark::LIFECYCLE;
    $reg = $marks->where('status', 'Registered')->count();
    $prog = $marks->filter(fn ($m) => in_array($m->status, ['Filed', 'Under Examination', 'Published'], true))->count();
    $ren = $marks->filter(fn ($m) => $m->renewal_days !== null && $m->renewal_days <= 365)->count();
    $jobsBy = $jobs->groupBy('trademark_id');
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $wa = preg_replace('/[^0-9]/', '', (string) ($store->whatsapp_number ?: $store->contact_number));
@endphp
<title>{{ $customer->name ?? 'Your trademarks' }} · {{ $co }}</title>
<style>
  * { box-sizing:border-box; }
  body { margin:0; font-family:-apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background:#f4f5fa; color:#1f2937; }
  .top { background:linear-gradient(135deg, #312e81, #4f46e5); color:#fff; padding:22px 18px 70px; }
  .wrap { max-width:920px; margin:0 auto; }
  .brand { display:flex; align-items:center; gap:12px; }
  .brand .lg { width:54px; height:54px; border-radius:14px; background:#fff center/contain no-repeat; flex:none; }
  .brand b { font-size:1.05rem; } .brand small { display:block; color:#c7d2fe; font-size:.78rem; }
  .hello { margin-top:26px; font-size:1.6rem; font-weight:800; letter-spacing:-.02em; }
  .hello small { display:block; font-size:.9rem; font-weight:500; color:#c7d2fe; margin-top:4px; }
  .kpis { display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin-top:-48px; }
  @media (max-width: 640px) { .kpis { grid-template-columns:repeat(2, 1fr); } }
  .kpi { background:#fff; border-radius:14px; padding:14px; box-shadow:0 10px 30px -18px rgba(49,46,129,.5); }
  .kpi span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
  .kpi b { font-size:1.5rem; }
  .mark { background:#fff; border-radius:16px; margin-top:14px; overflow:hidden; border:1px solid #e8eaf0; }
  .mh { display:flex; gap:14px; align-items:center; padding:16px; }
  .th { width:58px; height:58px; border-radius:14px; border:1px solid #e8eaf0; background:#f4f3ff center/contain no-repeat; display:grid; place-items:center; font-weight:800; color:#4f46e5; flex:none; }
  .mh h2 { margin:0; font-size:1.15rem; } .mh small { color:#64748b; font-size:.8rem; }
  .st { margin-left:auto; font-size:.72rem; font-weight:700; padding:4px 10px; border-radius:999px; background:#eef0ff; color:#4338ca; white-space:nowrap; }
  .st.Registered { background:#e6f6ef; color:#12805c; } .st.New { background:#eef0f5; color:#475569; } .st.Expired { background:#fdecec; color:#c2362f; }
  .steps { display:flex; padding:0 16px 16px; }
  .sp { flex:1; text-align:center; position:relative; font-size:.66rem; color:#94a3b8; }
  .sp:before { content:""; position:absolute; top:7px; left:-50%; width:100%; height:3px; background:#e6e8f0; }
  .sp:first-child:before { display:none; }
  .sp i { position:relative; z-index:1; display:block; width:16px; height:16px; margin:0 auto 5px; border-radius:50%; background:#fff; border:3px solid #e0e3ee; }
  .sp.d { color:#4338ca; } .sp.d:before { background:#6366f1; } .sp.d i { background:#6366f1; border-color:#6366f1; }
  .sp.c { color:#312e81; font-weight:700; } .sp.c i { border-color:#6366f1; box-shadow:0 0 0 4px rgba(99,102,241,.18); }
  .facts { display:grid; grid-template-columns:repeat(3, 1fr); border-top:1px solid #f0f1f6; }
  @media (max-width: 640px) { .facts { grid-template-columns:1fr 1fr; } }
  .facts div { padding:10px 16px; border-right:1px solid #f0f1f6; } .facts div:last-child { border-right:0; }
  .facts span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; }
  .facts b { font-size:.86rem; }
  .facts span.ren { display:inline-block; margin-top:4px; letter-spacing:0; text-transform:none; }
  .ren { font-size:.7rem; font-weight:800; padding:2px 7px; border-radius:6px; margin-left:4px; }
  .ren.r { background:#fdecec; color:#c2362f; } .ren.a { background:#fff4dd; color:#a86b0f; } .ren.g { background:#e6f6ef; color:#12805c; }
  .jobs, .docs { border-top:1px solid #f0f1f6; padding:10px 16px; }
  .jobs h4, .docs h4 { margin:2px 0 8px; font-size:.68rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
  .job { display:flex; align-items:center; gap:12px; padding:6px 0; font-size:.84rem; }
  .job .nm { flex:1; min-width:0; } .job .nm small { display:block; color:#64748b; font-size:.74rem; }
  .bar { width:110px; height:7px; border-radius:6px; background:#eef0f6; overflow:hidden; } .bar i { display:block; height:100%; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .doc { display:inline-flex; align-items:center; gap:6px; margin:0 6px 6px 0; padding:6px 10px; border-radius:9px; background:#f6f7fb; border:1px solid #e8eaf0; color:#334155; text-decoration:none; font-size:.8rem; }
  .foot { text-align:center; padding:26px 16px 36px; font-size:.8rem; color:#64748b; }
  .foot a { color:#4338ca; font-weight:600; text-decoration:none; margin:0 6px; }
  .sect { margin:22px 0 4px; font-size:.78rem; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
  .pmsg { margin-top:14px; background:#e6f6ef; color:#12805c; border-radius:12px; padding:12px 16px; font-weight:600; font-size:.9rem; } .pmsg.err { background:#fdecec; color:#c2362f; }
  .prop { background:#fff; border:1px solid #e8eaf0; border-left:4px solid #6366f1; border-radius:16px; padding:16px; margin-top:12px; }
  .prop.done { border-left-color:#cbd5e1; padding:12px 16px; }
  .prop .ph { display:flex; gap:12px; align-items:flex-start; justify-content:space-between; } .prop .ph small { display:block; color:#64748b; font-size:.8rem; margin-top:2px; }
  .prop .amt { font-size:1.2rem; font-weight:800; color:#312e81; white-space:nowrap; }
  .pdfb { display:inline-block; margin:12px 0; padding:9px 14px; border-radius:10px; background:#eef0ff; color:#3730a3; font-weight:700; text-decoration:none; font-size:.86rem; }
  .pans form { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .pans input[type=text], .pans textarea { flex:1; min-width:200px; border:1px solid #dfe3ec; border-radius:10px; padding:10px 12px; font:inherit; font-size:.9rem; }
  .pans .agree { display:flex; gap:6px; align-items:center; font-size:.84rem; color:#334155; width:100%; } .pans .agree input { width:18px; height:18px; accent-color:#10b981; }
  .pans .go { background:#10b981; color:#fff; border:0; border-radius:10px; padding:11px 18px; font-weight:800; font-size:.9rem; cursor:pointer; }
  .pans .no { background:#fff; color:#c2362f; border:1px solid #f3c9c9; border-radius:10px; padding:10px 16px; font-weight:700; cursor:pointer; }
  .pans .dec { margin-top:10px; } .pans .dec summary { cursor:pointer; font-size:.82rem; color:#64748b; margin-bottom:8px; }
  .empty { background:#fff; border-radius:16px; padding:40px 16px; text-align:center; color:#64748b; margin-top:14px; }
</style>
</head>
<body>
  <div class="top"><div class="wrap">
    <div class="brand">@if($logo)<span class="lg" style="background-image:url('{{ $logo }}')"></span>@endif<div><b>{{ $co }}</b><small>Trademark status</small></div></div>
    <div class="hello">{{ $customer->name ?? '' }}<small>Your trademarks and where each application stands · updated {{ now()->format('d M Y') }}</small></div>
  </div></div>
  <div class="wrap" style="padding:0 14px">
    <div class="kpis">
      <div class="kpi"><span>Marks</span><b>{{ $marks->count() }}</b></div>
      <div class="kpi"><span>Registered</span><b style="color:#12805c">{{ $reg }}</b></div>
      <div class="kpi"><span>In progress</span><b style="color:#4338ca">{{ $prog }}</b></div>
      <div class="kpi"><span>Renewals in 12 months</span><b style="color:#a86b0f">{{ $ren }}</b></div>
    </div>

    @if(session('client_msg'))<div class="pmsg">{{ session('client_msg') }}</div>@endif
    @if($errors->any())<div class="pmsg err">{{ $errors->first() }}</div>@endif
    @php $open = ($proposals ?? collect())->filter(fn ($p) => !in_array($p->customer_status, ['Approved', 'Rejected'], true)); $done = ($proposals ?? collect())->filter(fn ($p) => in_array($p->customer_status, ['Approved', 'Rejected'], true))->take(4); @endphp
    @if($open->count() || $done->count())
      <h3 class="sect">Proposals</h3>
      @foreach($open as $p)
        <div class="prop" id="q{{ $p->id }}">
          <div class="ph"><div><b>Proposal {{ $p->quotation_no }}</b><small>{{ $p->details->map(fn ($d) => trim(($d->trademark->trademark ?? '') . ' ' . ($d->job ? '· ' . $nice($d->job->name) : '')))->filter()->unique()->implode(', ') }}@if($p->valid_until) · valid until {{ \Carbon\Carbon::parse($p->valid_until)->format('d M Y') }}@endif</small></div>
            <div class="amt">{{ $currency }} {{ number_format($p->grand, 2) }}</div></div>
          <a class="pdfb" href="{{ route('client.proposal', [$token, $p->id]) }}" target="_blank" rel="noopener">📄 Read the proposal (PDF)</a>
          <div class="pans">
            <form method="POST" action="{{ route('client.proposal.answer', [$token, $p->id]) }}" class="acc">@csrf<input type="hidden" name="decision" value="accept">
              <input type="text" name="name" placeholder="Your full name" required maxlength="150">
              <label class="agree"><input type="checkbox" name="agree" value="1" required> I accept this proposal and its terms</label>
              <button type="submit" class="go">Accept the proposal</button>
            </form>
            <details class="dec"><summary>Decline or ask for changes</summary>
              <form method="POST" action="{{ route('client.proposal.answer', [$token, $p->id]) }}">@csrf<input type="hidden" name="decision" value="decline">
                <input type="text" name="name" placeholder="Your full name" required maxlength="150">
                <textarea name="note" rows="2" placeholder="What would you like to change? (optional)" maxlength="2000"></textarea>
                <button type="submit" class="no">Decline</button>
              </form>
            </details>
          </div>
        </div>
      @endforeach
      @foreach($done as $p)
        <div class="prop done" id="q{{ $p->id }}"><div class="ph"><div><b>Proposal {{ $p->quotation_no }}</b><small>{{ $p->customer_status === 'Approved' ? 'Accepted' : 'Declined' }}@if($p->answer) by {{ $p->answer->name }} on {{ $p->answer->created_at->format('d M Y') }}@endif</small></div><span class="st {{ $p->customer_status === 'Approved' ? 'Registered' : 'Expired' }}">{{ $p->customer_status === 'Approved' ? 'Accepted' : 'Declined' }}</span></div></div>
      @endforeach
      @if($marks->count())<h3 class="sect">Your trademarks</h3>@endif
    @endif

    @forelse($marks as $m)
      @php
          $st = $m->status ?: 'New'; $pos = array_search($st, $life, true);
          [$rTxt, $rCls] = $m->renewal_badge;
      @endphp
      <div class="mark">
        <div class="mh">
          <span class="th" @if($m->logo) style="background-image:url('{{ rtrim((string) config('app.asset_base_url', url('/')), '/') }}/uploads/trademarks/{{ $m->logo }}');color:transparent" @endif>{{ $m->initials }}</span>
          <div><h2>{{ $m->trademark }}</h2><small>{{ collect([$m->classMaster ? 'Class ' . $m->classMaster->name : null, $m->country_name])->filter()->implode(' · ') }}</small></div>
          <span class="st {{ str_replace(' ', '', $st) }}">{{ $st }}</span>
        </div>
        @if($st !== 'Expired')
          <div class="steps">@foreach($life as $i => $s)<div class="sp {{ $pos !== false && $i < $pos ? 'd' : ($i === $pos ? 'c' : '') }}"><i></i>{{ $s }}</div>@endforeach</div>
        @endif
        <div class="facts">
          <div><span>Application</span><b>{{ $m->application_no ?: '–' }}</b>@if($m->application_date)<br><small style="color:#64748b">{{ $m->application_date->format('d M Y') }}</small>@endif</div>
          <div><span>Registration</span><b>{{ $m->registration_no ?: '–' }}</b>@if($m->registration_date)<br><small style="color:#64748b">{{ $m->registration_date->format('d M Y') }}</small>@endif</div>
          <div><span>Renewal</span><b>{{ $m->renewal_date ? $m->renewal_date->format('d M Y') : '–' }}</b>@if($m->renewal_date)<span class="ren {{ $rCls }}">{{ $rTxt }}</span>@endif</div>
        </div>
        @if(($jobsBy[$m->id] ?? collect())->count())
          <div class="jobs"><h4>Work in progress</h4>
            @foreach($jobsBy[$m->id] as $j)
              @php $p = (int) $j->tasks ? round((int) $j->done / (int) $j->tasks * 100) : 0; @endphp
              <div class="job"><div class="nm">{{ $nice($j->job_type) ?: 'Job' }}<small>{{ $p >= 100 ? 'Completed' : 'Now: ' . ($stage[$j->id] ?? 'getting started') }}</small></div><div class="bar"><i style="width: {{ $p }}%"></i></div><b style="font-size:.78rem;min-width:36px;text-align:right">{{ $p }}%</b></div>
            @endforeach
          </div>
        @endif
        @if($m->documents->count())
          <div class="docs"><h4>Documents</h4>
            @foreach($m->documents as $d)<a class="doc" href="{{ route('client.doc', [$token, $d->id]) }}" target="_blank" rel="noopener">📄 {{ $d->title ?: $d->doc_type }}</a>@endforeach
          </div>
        @endif
      </div>
    @empty
      <div class="empty">No trademarks on file yet.</div>
    @endforelse

    <div class="foot">Questions? Contact {{ $co }}<br>
      @if($store->contact_number)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $store->contact_number) }}">{{ $store->contact_number }}</a>@endif
      @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>@endif
      @if($store->email)<a href="mailto:{{ $store->email }}">{{ $store->email }}</a>@endif
    </div>
  </div>
</body>
</html>
