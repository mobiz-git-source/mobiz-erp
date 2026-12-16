@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $acts      = $lead->activities->sortByDesc(fn ($a) => (string) $a->activity_date)->values();
    $last      = $acts->first();
    $followUp  = $last && $last->follow_up_date ? \Carbon\Carbon::parse($last->follow_up_date)->startOfDay() : null;
    $fuDays    = $followUp ? (int) round(now()->startOfDay()->c2DiffInDays($followUp, false)) : null;
    $kind      = optional(\Illuminate\Support\Facades\DB::table('lead_status')->where('id', $lead->status_id)->first())->kind ?? 'open';
    $owner     = $lead->lead_owner ? \App\Models\User::where('id', $lead->lead_owner)->value('name') : null;
    $phoneDigits = fn ($p) => preg_replace('/\D/', '', (string) $p);
    $igUrl = ($hasProfile ?? false) && $lead->instagram ? \App\Services\LeadExcel::instagramUrl($lead->instagram) : null;
    $needTone = ['YES' => 'won', 'NOW' => 'won', 'NO' => 'lost', 'MAYBE' => 'maybe', 'LATER' => 'maybe'][strtoupper(trim((string) ($lead->need ?? '')))] ?? 'open';
@endphp
<style>
  .lv-grid { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:16px; }
  @media (max-width: 980px) { .lv-grid { grid-template-columns:1fr; } }
  .lv-kv { display:grid; grid-template-columns:1fr 1fr; gap:10px; padding:14px 16px; }
  @media (max-width: 560px) { .lv-kv { grid-template-columns:1fr; } }
  .lv-kv div { background:var(--soft); border-radius:10px; padding:9px 12px; }
  .lv-kv small { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .lv-kv b { font-weight:600; font-size:.88rem; word-break:break-word; }
  .lvc-tbl td { vertical-align:middle; }
  .lvc-tbl a { color:var(--accent); text-decoration:none; } .lvc-tbl a:hover { text-decoration:underline; }
  .lvc-role { font-size:.74rem; color:var(--muted); }
  .lvc-nowrap { white-space:nowrap; } .lvc-mail { overflow-wrap:anywhere; }
  .lvc-btns { white-space:nowrap; text-align:right; }
  .lvc-btns a { display:inline-grid; place-items:center; width:32px; height:32px; border-radius:9px; background:var(--soft); color:var(--accent); margin-left:4px; text-decoration:none !important; }
  .lv-tl { padding:6px 16px 14px 30px; position:relative; }
  .lv-tl::before { content:""; position:absolute; left:20px; top:12px; bottom:14px; width:2px; background:var(--line); }
  .lv-ti { position:relative; padding:8px 0 10px; }
  .lv-ti::before { content:""; position:absolute; left:-15px; top:13px; width:10px; height:10px; border-radius:50%; background:var(--accent); box-shadow:0 0 0 3px #fff; }
  .lv-ti .h { display:flex; justify-content:space-between; gap:8px; font-weight:600; font-size:.86rem; }
  .lv-ti .h span { font-weight:500; color:var(--muted); font-size:.76rem; white-space:nowrap; }
  .lv-ti .d { color:#334155; font-size:.84rem; margin-top:2px; white-space:pre-line; }
  .lv-ti .m { color:var(--muted); font-size:.74rem; margin-top:2px; }
  .pill.won { background:var(--good-soft); color:var(--good); } .pill.lost { background:var(--bad-soft); color:var(--bad); }
  .pill.open { background:#eef0ff; color:var(--accent); }
  .mz-kpi.bad b, .mz-kpi.bad small { color:var(--bad); }
  .lv-del { border:1px solid #f1c9c6; background:#fff; color:var(--bad); }
  .pill.maybe { background:var(--amber-soft); color:#92400e; }
  .lv-kv .full { grid-column:1 / -1; }
  .lv-kv .full b { white-space:pre-line; font-weight:500; }
  .lv-kv a { color:var(--accent); text-decoration:none; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          @php $firstContact = optional($lead->contacts->first()); @endphp
          <h1>@if(strtoupper(trim((string) $lead->name)) === 'TBC'){{ $firstContact->contact_name ?: ($firstContact->phone ?: 'Lead #' . $lead->id) }} <small style="font-size:.6em;opacity:.8">· company TBC</small>@else{{ $lead->name }}@endif</h1>
          {{-- (2026-11-22) the internal lead number is not shown --}}
          <p>Created {{ sys_date($lead->created_at) }}@if($lead->source) · from {{ $lead->source->source_name }}@endif</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('leads.edit', $lead->id) }}" class="mz-hb solid"><i class="mdi mdi-pencil-outline"></i> Edit</a>
          @include('partials.back-link', ['url' => route('leads.index')])
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Stage</span><b style="font-size:1.05rem"><span class="pill {{ $kind }}">{{ optional($lead->status)->status_name ?? 'No stage' }}</span></b><small>{{ $kind === 'won' ? 'converted' : ($kind === 'lost' ? 'closed' : 'in pipeline') }}</small></div>
        @if((float) $lead->potential_value > 0)
          <div class="mz-kpi"><span>Potential value</span><b>{{ number_format((float) $lead->potential_value, 2) }}</b><small>expected deal size</small></div>
        @endif
        <div class="mz-kpi {{ $fuDays !== null && $fuDays < 0 && $kind === 'open' ? 'bad' : '' }}"><span>Next follow-up</span>
          <b style="font-size:1.05rem">{{ $followUp ? sys_date($followUp) : '—' }}</b>
          <small>@if($fuDays === null) none set @elseif($fuDays === 0) today @elseif($fuDays < 0) {{ abs($fuDays) }} day(s) overdue @else in {{ $fuDays }} day(s) @endif</small></div>
        <div class="mz-kpi"><span>Activities</span><b>{{ $acts->count() }}</b><small>{{ $last ? 'last ' . sys_date($last->activity_date) : 'none yet' }}</small></div>
      </div>

      <div class="lv-grid">
        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
            <div class="mz-card-h"><h3>Details</h3></div>
            <div class="lv-kv">
              <div><small>Type of service</small><b>{{ $lead->type_of_service ?: '—' }}</b></div>
              <div><small>Lead type</small><b>{{ $lead->lead_type ?: '—' }}</b></div>
              <div><small>Source</small><b>{{ optional($lead->source)->source_name ?: '—' }}</b></div>
              <div><small>Customer</small><b>{{ $customerName ?: 'Not converted yet' }}</b></div>
              <div><small>Assigned to</small><b>{{ optional($lead->assignedUser)->name ?: 'Unassigned' }}</b></div>
              <div><small>Lead owner</small><b>{{ $owner ?: '—' }}</b></div>
              @if($ipFields)
                <div><small>Brands</small><b>{{ $lead->brands ?: '—' }}</b></div>
                <div><small>Class</small><b>{{ $lead->class ?: '—' }}</b></div>
                <div><small>Country / jurisdiction</small><b>{{ $lead->country_jurisdiction ?: '—' }}</b></div>
              @endif
            </div>
          </div>

          @if(($hasWebsite ?? false) && $lead->website)
            {{-- (2026-12-16) --}}
            @php $webUrl = \App\Http\Controllers\MobizErpController::lead_websiteUrl($lead->website); @endphp
            <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
              <div class="lv-kv"><div class="full"><small>Company website</small><b>@if($webUrl)<a href="{{ $webUrl }}" target="_blank" rel="noopener"><i class="mdi mdi-web"></i> {{ $lead->website }}</a>@else{{ $lead->website }}@endif</b></div></div>
            </div>
          @endif
          @if($hasProfile ?? false)
            <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
              <div class="mz-card-h"><h3>Prospect profile</h3></div>
              <div class="lv-kv">
                <div><small>Category</small><b>{{ $lead->category ?: '—' }}</b></div>
                <div><small>Size</small><b>{{ $lead->company_size ?: '—' }}</b></div>
                <div><small>Emirate / presence</small><b>{{ $lead->presence ?: '—' }}</b></div>
                <div><small>{{ $needLabel }}</small><b>@if($lead->need)<span class="pill {{ $needTone }}">{{ $lead->need }}</span>@else — @endif</b></div>
                <div><small>Budget signal</small><b>{{ $lead->budget_signal ?: '—' }}</b></div>
                <div><small>Who to ask for</small><b>{{ $lead->ask_for ?: '—' }}</b></div>
                <div class="full"><small>Instagram</small><b>@if($igUrl)<a href="{{ $igUrl }}" target="_blank" rel="noopener"><i class="mdi mdi-instagram"></i> {{ $lead->instagram }}</a>@else{{ $lead->instagram ?: '—' }}@endif</b></div>
                <div class="full"><small>Why it qualifies</small><b>{{ $lead->qualify_reason ?: '—' }}</b></div>
              </div>
            </div>
          @endif

          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>Contacts ({{ $lead->contacts->count() }})</h3></div>
            {{-- (2026-11-22) contacts as a plain table: name, mobile, email, quick buttons (the flex row was squeezed) --}}
            @if($lead->contacts->count())
              <div class="mz-scroll">
                <table class="mz-tbl lvc-tbl">
                  <thead><tr><th>Name</th><th>Mobile</th><th>Email</th><th></th></tr></thead>
                  <tbody>
                  @foreach($lead->contacts as $c)
                    <tr>
                      <td><b>{{ $c->contact_name ?: '—' }}</b>@if($c->role)<div class="lvc-role">{{ $c->role }}</div>@endif</td>
                      <td class="lvc-nowrap">@if($c->phone)<a href="tel:{{ $c->phone }}">{{ $c->phone }}</a>@else — @endif</td>
                      <td class="lvc-mail">@if($c->email)<a href="mailto:{{ $c->email }}">{{ $c->email }}</a>@else — @endif</td>
                      <td class="lvc-btns">
                        @if($c->phone)<a href="tel:{{ $c->phone }}" title="Call" aria-label="Call"><i class="mdi mdi-phone"></i></a>@endif
                        @if(strlen($phoneDigits($c->phone)) >= 7)<a href="https://wa.me/{{ $phoneDigits($c->phone) }}" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp"><i class="mdi mdi-whatsapp"></i></a>@endif
                        @if($c->email)<a href="mailto:{{ $c->email }}" title="Email" aria-label="Email"><i class="mdi mdi-email-outline"></i></a>@endif
                        @if(!empty($c->linkedin))<a href="{{ preg_match('~^https?://~i', $c->linkedin) ? $c->linkedin : 'https://' . ltrim($c->linkedin, '/') }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn"><i class="mdi mdi-linkedin"></i></a>@endif
                      </td>
                    </tr>
                  @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="mz-empty">No contacts — add them from Edit.</div>
            @endif
          </div>
        </div>

        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Activity timeline</h3><a class="mz-btn" href="{{ route('leads.index', ['lead' => $lead->id]) }}"><i class="mdi mdi-plus"></i> Log activity</a></div>
          @if($acts->count())
            <div class="lv-tl">
              @foreach($acts as $a)
                <div class="lv-ti">
                  <div class="h">{{ $a->activity_type ?: 'Activity' }}<span>{{ $a->activity_date ? sys_date($a->activity_date) . ' ' . \Carbon\Carbon::parse($a->activity_date)->format('H:i') : '' }}</span></div>
                  @if($a->description)<div class="d">{{ $a->description }}</div>@endif
                  @if($a->follow_up_date)<div class="m">Follow-up {{ sys_date($a->follow_up_date) }}</div>@endif
                </div>
              @endforeach
            </div>
          @else
            <div class="mz-empty">No activity yet.</div>
          @endif
        </div>
      </div>

      <form method="POST" action="{{ route('leads.destroy', $lead->id) }}" style="margin-top:16px;text-align:right"
            onsubmit="return confirm('Delete this lead with its contacts and activities? This cannot be undone.');">
        @csrf @method('DELETE')
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <button type="submit" class="mz-btn lv-del"><i class="mdi mdi-delete-outline"></i> Delete lead</button>
      </form>
    </div>
  </div>
</div>
@endsection
