@extends('layouts.layout')

@section('content')
@include('quality-control.partials.recall-ui')
@php
    $open    = $recall->isOpen();
    $lots    = $metrics['lots'];
    $multi   = count($lots) > 1;
    $pct     = $metrics['overall_pct'];
    $fq      = fn($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
    $pctTxt  = fn($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 1), '0'), '.') . '%';
    $mins    = $recall->durationMinutes();
    $within  = $recall->withinTwoHours();
    $isMock  = $recall->recall_type === 'Mock';
@endphp
<style>
    .rc .hero { display:grid; grid-template-columns:minmax(260px,1.1fr) minmax(240px,1fr) minmax(240px,1fr); gap:20px; }
    @media (max-width: 1100px) { .rc .hero { grid-template-columns:1fr; } }
    .rc .ring-wrap { display:flex; align-items:center; gap:18px; }
    .rc .ring { width:116px; height:116px; flex:0 0 auto; position:relative; }
    .rc .ring svg { transform:rotate(-90deg); }
    .rc .ring .c { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
    .rc .ring .c b { font-size:24px; line-height:1; }
    .rc .ring .c span { font-size:11px; color:var(--muted); margin-top:3px; }
    .rc .sbox { border-left:1px solid var(--line); padding-left:20px; }
    @media (max-width: 1100px) { .rc .sbox { border-left:0; padding-left:0; border-top:1px solid var(--line); padding-top:16px; } }
    .rc .big-time { font-size:28px; font-weight:700; font-variant-numeric:tabular-nums; line-height:1.1; }
    .rc .kv { display:grid; grid-template-columns:auto 1fr; gap:4px 12px; font-size:13px; }
    .rc .kv dt { color:var(--muted); font-weight:500; } .rc .kv dd { margin:0; font-weight:600; }
    .rc .chips { display:flex; gap:6px; flex-wrap:wrap; }
    .rc .chip { border:1px solid var(--line); background:#fff; border-radius:999px; padding:4px 11px; font-size:12px; color:var(--muted); cursor:pointer; font-weight:600; }
    .rc .chip.on { border-color:var(--acc); color:var(--acc); background:var(--acc-bg); }
    .rc .chip b { color:var(--ink); margin-left:3px; }
    .rc tr.stale td { opacity:.5; }
    .rc tr.dirty td { background:#fffbeb !important; }
    .rc select.in.st { width:auto; min-width:122px; height:32px; padding:0 6px; line-height:30px; font-weight:600; }
    .rc .st.s-Recovered { color:var(--ok); border-color:#86efac; } .rc .st.s-Contacted { color:var(--acc); border-color:#93c5fd; }
    .rc .st.s-Not-reachable { color:var(--bad); border-color:#fca5a5; }
    .rc input.in.qr { width:86px; height:32px; padding:0 8px; text-align:right; }
    .rc input.in.rm { min-width:150px; height:32px; padding:0 9px; }
    .rc .savebar { position:sticky; bottom:12px; z-index:5; display:none; margin-top:14px; background:var(--ink); color:#fff; border-radius:12px; padding:10px 14px; align-items:center; justify-content:space-between; gap:10px; box-shadow:0 10px 30px rgba(15,23,42,.25); }
    .rc .savebar.on { display:flex; }
    .rc .lot-card { border:1px solid var(--line); border-radius:12px; padding:16px; margin-bottom:12px; }
    .rc .lot-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px; margin-top:12px; }
    .rc .lot-grid .stat { background:var(--soft); border-radius:10px; padding:9px 11px; }
    .rc .lot-grid .lbl { font-size:11px; color:var(--muted); font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
    .rc .lot-grid .val { font-size:17px; font-weight:700; margin-top:2px; }
    .rc .toast { position:fixed; right:20px; bottom:20px; z-index:3000; background:var(--ok); color:#fff; padding:10px 16px; border-radius:10px; font-weight:600; box-shadow:0 10px 30px rgba(0,0,0,.2); display:none; }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="rc">
    <div class="wrap">

        <div class="crumb"><a href="{{ route('qc.recall.index') }}">Product Recall</a> › {{ $recall->recall_no }}</div>
        <div class="head">
            <div>
                <h1>{{ $recall->recall_no }}
                    <span class="pill p-{{ $recall->recall_type }}">{{ $recall->recall_type }} recall</span>
                    <span class="pill p-{{ $recall->status }}">{{ $recall->status }}</span></h1>
                <div class="sub">{{ $snap['subject']['product'] ?? optional($recall->product)->name }} <span class="batch">{{ $recall->batch }}</span>
                    · {{ $recall->reason }}</div>
            </div>
            <div class="actions">
                @if (!$open)
                    <a class="btn-q" target="_blank" href="{{ route('qc.recall.print', $recall->id) }}"><i class="mdi mdi-printer"></i> F25 report</a>
                @endif
                <a class="btn-q ghost" href="{{ route('qc.batch-trace', ['batch' => $recall->batch, 'product_id' => $recall->product_id]) }}"><i class="mdi mdi-source-branch"></i> Trace</a>
                @if ($open)
                    <form method="POST" action="{{ route('qc.recall.refresh', $recall->id) }}" onsubmit="return confirm('Re-run the trace now? Anything already recorded on the deliveries is kept.')">
                        @csrf<button class="btn-q ghost" type="submit"><i class="mdi mdi-refresh"></i> Refresh trace</button>
                    </form>
                    <button class="btn-q ok" type="button" id="btnClose"><i class="mdi mdi-send-check-outline"></i> Submit recall</button>
                @else
                    <form method="POST" action="{{ route('qc.recall.reopen', $recall->id) }}" onsubmit="return confirm('Reopen this recall?')">
                        @csrf<button class="btn-q ghost" type="submit"><i class="mdi mdi-lock-open-variant-outline"></i> Reopen</button>
                    </form>
                @endif
            </div>
        </div>

        @include('quality-control.partials.recall-flash')
        @if ($metrics['stale'])
            <div class="alert-q warn"><i class="mdi mdi-information-outline"></i><div>{{ $metrics['stale'] }} deliver{{ $metrics['stale'] == 1 ? 'y is' : 'ies are' }} no longer in the trace (e.g. invoice cancelled). They're kept, greyed out, and not counted.</div></div>
        @endif

        {{-- ── Hero: recovery · time · facts ── --}}
        <div class="card-q">
            <div class="hero">
                <div class="ring-wrap">
                    @php $r = 50; $circ = 2 * M_PI * $r; $val = $pct ?? 0; @endphp
                    <div class="ring">
                        <svg width="116" height="116" viewBox="0 0 116 116">
                            <circle cx="58" cy="58" r="{{ $r }}" fill="none" stroke="#eef2f7" stroke-width="12"/>
                            <circle id="ringArc" cx="58" cy="58" r="{{ $r }}" fill="none" stroke-width="12" stroke-linecap="round"
                                stroke="{{ $val >= 100 ? '#16a34a' : ($val >= 80 ? '#d97706' : '#dc2626') }}"
                                stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $circ * (1 - min(100, $val) / 100) }}"/>
                        </svg>
                        <div class="c"><b id="ringPct">{{ $pctTxt($pct) }}</b><span>recovered</span></div>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:15px">Product accounted for</div>
                        <div class="hint" style="margin-bottom:8px">{{ $isMock ? 'Confirmed with customers' : 'Returned by customers' }} + in store + used in further production, out of produced.</div>
                        <div style="font-size:13px"><b id="doneCount">{{ $metrics['lines_done'] }}</b> of {{ $metrics['lines_total'] }} deliveries followed up</div>
                        <div class="bar" style="margin-top:6px;width:220px;max-width:100%"><span id="doneBar" style="width:{{ $metrics['lines_total'] ? $metrics['lines_done'] / $metrics['lines_total'] * 100 : 100 }}%;background:var(--acc)"></span></div>
                    </div>
                </div>

                <div class="sbox">
                    <div class="muted" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em">{{ $open ? 'Time running' : 'Total time' }}</div>
                    <div class="big-time" id="elapsed" style="color:{{ $mins > 120 ? 'var(--bad)' : 'var(--ink)' }}">{{ $recall->durationLabel() }}</div>
                    <div class="bar lg" style="margin:8px 0 6px"><span id="timeBar" style="width:{{ min(100, ($mins ?? 0) / 120 * 100) }}%;background:{{ $mins > 120 ? 'var(--bad)' : ($mins > 90 ? 'var(--warn)' : 'var(--ok)') }}"></span></div>
                    <div class="hint">Target: within 2 hours ·
                        @if ($open) started {{ $recall->started_at->format('d-M-Y H:i') }}
                        @else {{ $recall->started_at->format('d-M H:i') }} → {{ $recall->ended_at->format('d-M H:i') }}
                            · <span class="pill {{ $within ? 'p-Within' : 'p-Actual' }}">{{ $within ? 'Within 2 hours' : 'Over 2 hours' }}</span>
                        @endif
                    </div>
                </div>

                <div class="sbox">
                    <dl class="kv">
                        <dt>Coordinator</dt><dd>{{ $recall->coordinator }}</dd>
                        <dt>Recall date</dt><dd>{{ $recall->recall_date->format('d-M-Y') }}</dd>
                        <dt>Affected lots</dt><dd>{{ count($lots) }}</dd>
                        <dt>Customers</dt><dd>{{ $metrics['customers'] }}</dd>
                        <dt>Raw materials</dt><dd>{{ count($snap['raw'] ?? []) }}</dd>
                        <dt>Trace taken</dt><dd>{{ !empty($snap['generated_at']) ? \Carbon\Carbon::parse($snap['generated_at'])->format('d-M H:i') : '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- ── Boxes A–E ── --}}
        <div class="card-q">
            <div class="card-h"><div><h3>Recovery by lot</h3><div class="hint">Boxes (A)–(E) of the form. (E) = (recovered + in store + used in further production) ÷ (A).</div></div></div>
            <div class="tbl-wrap">
                <table class="t" id="lotTable">
                    <thead><tr><th>Lot</th><th class="num">(A) Produced</th><th class="num">(B) Distributed</th><th class="num">(C) In store</th>
                        <th class="num">Used in production</th><th class="num">{{ $isMock ? 'Confirmed' : 'Recovered' }}</th><th style="min-width:170px">(E) % recovered</th></tr></thead>
                    <tbody>
                    @foreach ($lots as $l)
                        <tr data-lot="{{ $l['product_id'] }}|{{ mb_strtolower($l['batch']) }}">
                            <td><b>{{ $l['product'] }}</b> <span class="batch">{{ $l['batch'] }}</span>
                                @if (!empty($l['subject']))<span class="tag">selected batch</span>@endif</td>
                            <td class="num nw">{{ $fq($l['produced']) }} {{ $l['unit'] }}</td>
                            <td class="num nw">{{ $fq($l['distributed']) }} {{ $l['unit'] }}</td>
                            <td class="num nw">{{ $fq($l['in_store']) }} {{ $l['unit'] }}</td>
                            <td class="num nw">{{ $fq($l['used_in_production']) }} {{ $l['unit'] }}</td>
                            <td class="num nw"><span class="lot-rec">{{ $fq($l['recovered']) }}</span> {{ $l['unit'] }}</td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <div class="bar" style="flex:1"><span class="lot-bar" style="width:{{ $l['pct'] ?? 0 }}%;background:{{ ($l['pct'] ?? 0) >= 100 ? 'var(--ok)' : 'var(--warn)' }}"></span></div>
                                    <b class="lot-pct" style="width:48px;text-align:right">{{ $pctTxt($l['pct']) }}</b>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px;font-size:13px;display:flex;gap:10px;align-items:flex-start">
                <b style="white-space:nowrap">(D) Raw material disposed / on hold</b>
                <div class="muted" style="white-space:pre-line">{{ $recall->raw_disposed ?: 'not recorded — add it under Recall details' }}</div></div>
        </div>

        {{-- ── Tabs ── --}}
        <div class="card-q">
            <div class="tabs">
                <button type="button" class="tab on" data-pane="pFollow">Customer follow-up <span class="n">{{ $metrics['lines_total'] }}</span></button>
                <button type="button" class="tab" data-pane="pLots">Affected lots <span class="n">{{ count($lots) }}</span></button>
                <button type="button" class="tab" data-pane="pRaw">Raw materials <span class="n">{{ count($snap['raw'] ?? []) }}</span></button>
                <button type="button" class="tab" data-pane="pDetails">Recall details</button>
            </div>

            {{-- Follow-up --}}
            <div class="pane on" id="pFollow">
                @if ($recall->lines->isEmpty())
                    <div class="empty"><i class="mdi mdi-truck-check-outline big"></i>None of the affected lots has left the store — nothing to follow up.</div>
                @else
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:12px">
                        <input class="in" style="flex:1;min-width:220px;height:36px" type="search" id="lnSearch" placeholder="Search customer, invoice, product…">
                        <div class="chips" id="lnChips">
                            <span class="chip on" data-f="">All <b>{{ $metrics['lines_total'] }}</b></span>
                            @foreach ($statuses as $s)
                                <span class="chip" data-f="{{ $s }}">{{ $s }} <b data-count="{{ $s }}">{{ $metrics['by_status'][$s] ?? 0 }}</b></span>
                            @endforeach
                        </div>
                        @if ($open)
                            <button type="button" class="btn-q sm ghost" id="btnAll"
                                title="{{ $isMock ? 'Set every pending delivery to Recovered with its full quantity (customer confirmed it)' : 'Set every pending delivery to Contacted' }}">
                                <i class="mdi mdi-check-all"></i> {{ $isMock ? 'Confirm all pending' : 'Mark pending as contacted' }}</button>
                        @endif
                    </div>
                    <div class="tbl-wrap">
                        <table class="t" id="lnTable">
                            <thead><tr>
                                <th>Customer / movement</th><th>Invoice / ref</th><th>Delivered</th>@if ($multi)<th>Product · lot</th>@endif
                                <th class="num">Qty</th><th>Status</th><th class="num">{{ $isMock ? 'Qty confirmed' : 'Qty recovered' }}</th><th>Remarks</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($recall->lines as $ln)
                                <tr data-id="{{ $ln->id }}" data-max="{{ $ln->qty_distributed }}" data-status="{{ $ln->contact_status }}"
                                    data-lot="{{ $ln->product_id }}|{{ mb_strtolower($ln->batch) }}" class="{{ $ln->stale ? 'stale' : '' }}">
                                    <td style="min-width:180px">
                                        <b>{{ $ln->customer_name }}</b>
                                        @if ($ln->line_type === 'movement')<span class="tag">{{ $ln->movement_type }}</span>@endif
                                        @if ($ln->stale)<span class="tag">no longer in trace</span>@endif
                                        @if ($ln->contacted_at)<div class="hint">updated {{ $ln->contacted_at->format('d-M H:i') }}</div>@endif
                                    </td>
                                    <td class="nw">
                                        @if ($ln->goods_out_id)<a class="lnk" target="_blank" href="{{ route('invoice.view', ['id' => $ln->goods_out_id]) }}">{{ $ln->reference }}</a>
                                        @else {{ $ln->reference }} @endif
                                    </td>
                                    <td class="nw">{{ $ln->delivery_date ? $ln->delivery_date->format('d-M-Y') : '—' }}</td>
                                    @if ($multi)<td style="min-width:160px">{{ $ln->product_name }} <span class="batch">{{ $ln->batch }}</span></td>@endif
                                    <td class="num nw">{{ $fq($ln->qty_distributed) }} {{ $ln->unit }}</td>
                                    <td>
                                        <select class="in st s-{{ str_replace(' ', '-', $ln->contact_status) }}" @disabled(!$open || $ln->stale)>
                                            @foreach ($statuses as $s)<option @selected($ln->contact_status === $s)>{{ $s }}</option>@endforeach
                                        </select>
                                    </td>
                                    <td class="num nw"><input class="in qr" type="number" min="0" step="any" max="{{ $ln->qty_distributed }}" value="{{ $fq($ln->qty_recovered) }}" @disabled(!$open || $ln->stale)> <span class="muted">{{ $ln->unit }}</span></td>
                                    <td><input class="in rm" maxlength="500" value="{{ $ln->remarks }}" placeholder="{{ $isMock ? 'e.g. confirmed by phone' : 'e.g. collected by van' }}" @disabled(!$open || $ln->stale)></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (!$open)<div class="hint" style="margin-top:8px">The recall is submitted — reopen it to change deliveries.</div>@endif
                    <div class="savebar" id="saveBar">
                        <div><i class="mdi mdi-pencil"></i> <span id="dirtyCount">0</span> unsaved change(s)</div>
                        <div style="display:flex;gap:8px">
                            <button type="button" class="btn-q sm ghost" id="btnUndo" style="background:transparent;color:#fff;border-color:#475569">Undo</button>
                            <button type="button" class="btn-q sm" id="btnSave"><i class="mdi mdi-content-save"></i> Save</button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Lots --}}
            <div class="pane" id="pLots">
                @foreach ($lots as $l)
                    <div class="lot-card">
                        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                            <div><b style="font-size:15px">{{ $l['product'] }}</b> <span class="batch">{{ $l['batch'] }}</span>
                                @if ($l['type'])<span class="tag">{{ $l['type'] }}</span>@endif
                                @if ($l['qc_status'])<span class="pill p-{{ $l['qc_status'] }}">QC {{ $l['qc_status'] }}</span>@endif</div>
                            <a class="lnk" href="{{ route('qc.batch-trace', ['batch' => $l['batch'], 'product_id' => $l['product_id']]) }}"><i class="mdi mdi-source-branch"></i> Trace</a>
                        </div>
                        <div class="lot-grid">
                            <div class="stat"><div class="lbl">Produced on</div><div class="val" style="font-size:14px">{{ implode(', ', $l['production_dates']) ?: '—' }}</div></div>
                            <div class="stat"><div class="lbl">Expiry</div><div class="val" style="font-size:14px">{{ $l['expiry'] ?: '—' }}</div></div>
                            <div class="stat"><div class="lbl">Packing</div><div class="val" style="font-size:14px">{{ $l['packing'] ?: '—' }}</div></div>
                            <div class="stat"><div class="lbl">In store</div><div class="val" style="font-size:14px">{{ implode(' · ', $l['in_store_at']) ?: 'None' }}</div></div>
                        </div>
                        @if ($l['ingredients'])<div style="margin-top:10px;font-size:13px"><span class="muted">Ingredients:</span> {{ implode(', ', $l['ingredients']) }}</div>@endif
                        @if ($l['productions'])
                            <div style="margin-top:6px;font-size:13px"><span class="muted">Production:</span>
                                @foreach ($l['productions'] as $p)
                                    <a class="lnk" target="_blank" href="{{ $p['url'] }}">{{ $p['no'] }}</a> <span class="muted">{{ $p['date'] }}</span>
                                    · <a class="lnk" target="_blank" href="{{ $p['cost_url'] }}">cost sheet</a>@if (!$loop->last), @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Raw materials --}}
            <div class="pane" id="pRaw">
                @if (empty($snap['raw']))
                    <div class="empty"><i class="mdi mdi-flask-empty-outline big"></i>No raw materials recorded for these lots.</div>
                @else
                    <div class="tbl-wrap">
                        <table class="t">
                            <thead><tr><th>Raw material</th><th>Batch</th><th>Production</th><th>Expiry</th><th>Country of origin</th><th>Supplier</th>
                                <th>Received</th><th class="num">Qty received</th><th class="num">Remaining in store</th><th>QC</th></tr></thead>
                            <tbody>
                            @foreach ($snap['raw'] as $m)
                                <tr>
                                    <td style="min-width:180px"><b>{{ $m['name'] }}</b> @if ($m['subject'])<span class="tag">selected batch</span>@endif
                                        @if (!empty($m['grn']))<div class="hint">{{ implode(', ', $m['grn']) }}</div>@endif</td>
                                    <td>@if ($m['batch'])<a href="{{ route('qc.batch-trace', ['batch' => $m['batch'], 'product_id' => $m['product_id']]) }}" class="batch" style="text-decoration:none;color:inherit">{{ $m['batch'] }}</a>@else<span class="muted">no batch</span>@endif</td>
                                    <td class="nw">{{ $m['production_date'] ?: '—' }}</td>
                                    <td class="nw">{{ $m['expiry'] ?: '—' }}</td>
                                    <td>{{ $m['country'] ?: '—' }}</td>
                                    <td style="min-width:150px">{{ $m['supplier'] ?: '—' }}</td>
                                    <td class="nw">{{ $m['received_date'] ?: '—' }}</td>
                                    <td class="num nw">{{ $m['received'] > 0 ? $fq($m['received']) . ' ' . $m['unit'] : '—' }}</td>
                                    <td class="num nw">{{ $m['batch'] ? $fq($m['remaining']) . ' ' . $m['unit'] : '—' }}</td>
                                    <td>@if ($m['qc_status'])<span class="pill p-{{ $m['qc_status'] }}">{{ $m['qc_status'] }}</span>@else<span class="muted">—</span>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="hint" style="margin-top:8px">Quantities as at {{ !empty($snap['generated_at']) ? \Carbon\Carbon::parse($snap['generated_at'])->format('d-M-Y H:i') : 'the start' }}. Country and production date come from the QC record of the batch.</div>
                @endif
            </div>

            {{-- Details --}}
            <div class="pane" id="pDetails">
                <form method="POST" action="{{ route('qc.recall.update', $recall->id) }}">
                    @csrf
                    <div style="margin-bottom:16px">
                        <label class="f">Type of recall</label>
                        <div class="seg" id="dType">
                            @foreach (['Mock' => 'mdi-school-outline', 'Actual' => 'mdi-alert'] as $t => $ic)
                                <label class="{{ $recall->recall_type === $t ? 'on' : '' }}"><input type="radio" name="recall_type" value="{{ $t }}" @checked($recall->recall_type === $t)><i class="mdi {{ $ic }}"></i> {{ $t }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid3">
                        <div><label class="f">Recall date <span class="req">*</span></label><input class="in" type="date" name="recall_date" required value="{{ $recall->recall_date->toDateString() }}"></div>
                        <div><label class="f">Start time <span class="req">*</span></label><input class="in" type="datetime-local" name="started_at" required value="{{ $recall->started_at->format('Y-m-d\TH:i') }}"></div>
                        <div><label class="f">End time</label>
                            <input class="in" type="datetime-local" name="ended_at" value="{{ $recall->ended_at ? $recall->ended_at->format('Y-m-d\TH:i') : '' }}" @disabled($open)>
                            @if ($open)<div class="hint">Set when you submit the recall.</div>@endif</div>
                        <div><label class="f">Coordinator <span class="req">*</span></label><input class="in" name="coordinator" required value="{{ $recall->coordinator }}"></div>
                        <div class="span2"><label class="f">Reason <span class="req">*</span></label><input class="in" name="reason" list="dReasons" required value="{{ $recall->reason }}">
                            <datalist id="dReasons">@foreach ($reasons as $r)<option value="{{ $r }}">@endforeach</datalist></div>
                        <div class="span3"><label class="f">Finished product affected</label><textarea class="in" name="finished_product_affected" rows="2">{{ $recall->finished_product_affected }}</textarea></div>
                        <div><label class="f">Number of people affected</label><input class="in" name="people_affected" value="{{ $recall->people_affected }}"></div>
                        <div><label class="f">Common symptoms of victims</label><input class="in" name="symptoms" value="{{ $recall->symptoms }}"></div>
                        <div><label class="f">Government body informed?</label><input class="in" name="govt_informed" value="{{ $recall->govt_informed }}"></div>
                        <div><label class="f">Required to inform media?</label><input class="in" name="media_required" value="{{ $recall->media_required }}"></div>
                        <div class="span2"><label class="f">Potential source of contaminant</label><input class="in" name="contaminant_source" value="{{ $recall->contaminant_source }}"></div>
                    </div>

                    <div class="fs">Product details</div>
                    <div class="grid2">
                        <div><label class="f">Ingredients</label><textarea class="in" name="ingredients" rows="3">{{ $recall->ingredients }}</textarea></div>
                        <div><label class="f">Packing details (weight / size)</label><textarea class="in" name="packing_details" rows="3">{{ $recall->packing_details }}</textarea></div>
                        <div class="span2"><label class="f">(D) Raw material lot disposed or on hold</label><textarea class="in" name="raw_disposed" rows="2">{{ $recall->raw_disposed }}</textarea></div>
                    </div>

                    <div class="fs">Outcome & sign-off</div>
                    <div class="grid2">
                        <div class="span2"><label class="f">Summary of the recall</label>
                            <textarea class="in" name="summary" rows="4" placeholder="Understanding of the team, customer response, areas for improvement…">{{ $recall->summary }}</textarea></div>
                        <div><label class="f">Product 100% traced and recalled?</label>
                            <select class="in" name="fully_traced">
                                <option value="">— not decided —</option>
                                @foreach (['Yes', 'No'] as $o)<option @selected($recall->fully_traced === $o)>{{ $o }}</option>@endforeach
                            </select>
                            <div class="hint">Recovery is currently {{ $pctTxt($pct) }}{{ $pct !== null && $pct >= 100 ? ' — suggests Yes' : '' }}.</div></div>
                        <div><label class="f">Documents of evidence attached</label><input class="in" name="evidence" value="{{ $recall->evidence }}" placeholder="e.g. invoices, call log, stock report"></div>
                        <div><label class="f">Prepared by</label><input class="in" name="prepared_by" value="{{ $recall->prepared_by }}"></div>
                        <div><label class="f">Verified by</label><input class="in" name="verified_by" value="{{ $recall->verified_by }}"></div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;margin-top:20px">
                        <button class="btn-q" type="submit"><i class="mdi mdi-content-save"></i> Save details</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Close modal --}}
        @if ($open)
            <div class="mdl" id="closeModal" role="dialog" aria-modal="true">
                <form class="mdl-box" method="POST" action="{{ route('qc.recall.submit', $recall->id) }}">
                    @csrf
                    <div class="mdl-h"><h3>Submit {{ $recall->recall_no }}</h3><button type="button" class="mdl-x" data-close>&times;</button></div>
                    <div class="mdl-b">
                        <div class="hint" style="margin-bottom:12px">Submitting ends the recall and generates the F25 report. Check the recall details tab (summary, 100% traced, verified by) first — they can still be edited afterwards.</div>
                        <label class="f">End time</label>
                        <input class="in" type="datetime-local" name="ended_at" id="endAt" value="{{ now()->format('Y-m-d\TH:i') }}" min="{{ $recall->started_at->format('Y-m-d\TH:i') }}">
                        <div style="margin-top:12px;font-size:14px">Total time: <b id="endDur"></b> <span id="endBadge" class="pill"></span></div>
                        <div style="margin-top:10px;font-size:13px">Recovered: <b>{{ $pctTxt($pct) }}</b> · deliveries followed up: <b>{{ $metrics['lines_done'] }} of {{ $metrics['lines_total'] }}</b></div>
                        @if (($metrics['by_status']['Pending'] ?? 0) > 0)
                            <div class="alert-q warn" style="margin:12px 0 0"><i class="mdi mdi-alert-outline"></i><div>{{ $metrics['by_status']['Pending'] }} deliveries are still pending.</div></div>
                        @endif
                        <div class="alert-q warn" id="unsavedWarn" style="margin:12px 0 0;display:none"><i class="mdi mdi-alert-outline"></i><div>You have unsaved changes on the deliveries — save them first.</div></div>
                    </div>
                    <div class="mdl-f">
                        <button type="button" class="btn-q ghost" data-close>Cancel</button>
                        <button type="submit" class="btn-q ok" id="closeSubmit"><i class="mdi mdi-send-check-outline"></i> Submit recall</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="toast" id="toast"></div>
    </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
    const OPEN       = @json($open);
    const IS_MOCK    = @json($isMock);
    const LINES_URL  = {!! json_encode(route('qc.recall.lines', $recall->id)) !!};
    const CSRF       = @json(csrf_token());
    const STARTED    = {{ $recall->started_at->timestamp }};
    const SERVER_NOW = {{ now()->timestamp }};
    const STARTED_LOCAL = Date.parse(@json($recall->started_at->format('Y-m-d\TH:i:s')));   // same clock as the end-time box
    const skew       = SERVER_NOW - Math.floor(Date.now() / 1000);
    const $ = id => document.getElementById(id);
    const fmt = n => { const v = Math.round(Number(n || 0) * 1000) / 1000; return String(v); };
    const pctTxt = v => v === null || v === undefined ? '—' : (Math.round(v * 10) / 10) + '%';
    const dur = m => (m >= 60 ? Math.floor(m / 60) + 'h ' : '') + (m % 60) + 'm';

    // ── tabs ──
    document.querySelectorAll('.rc .tab').forEach(t => t.addEventListener('click', () => {
        document.querySelectorAll('.rc .tab').forEach(x => x.classList.toggle('on', x === t));
        document.querySelectorAll('.rc .pane').forEach(p => p.classList.toggle('on', p.id === t.dataset.pane));
    }));
    document.querySelectorAll('.rc .seg').forEach(seg => seg.addEventListener('change', () =>
        seg.querySelectorAll('label').forEach(l => l.classList.toggle('on', l.querySelector('input').checked))));

    // ── live timer (server clock) ──
    if (OPEN) {
        const tick = () => {
            const m = Math.max(0, Math.floor((Date.now() / 1000 + skew - STARTED) / 60));
            $('elapsed').textContent = dur(m);
            $('elapsed').style.color = m > 120 ? 'var(--bad)' : 'var(--ink)';
            const b = $('timeBar'); b.style.width = Math.min(100, m / 120 * 100) + '%';
            b.style.background = m > 120 ? 'var(--bad)' : (m > 90 ? 'var(--warn)' : 'var(--ok)');
        };
        tick(); setInterval(tick, 20000);
    }

    // ── follow-up table ──
    const table = $('lnTable');
    const dirty = new Map();
    function rowState(tr) {
        return { id: +tr.dataset.id, contact_status: tr.querySelector('.st').value, qty_recovered: tr.querySelector('.qr').value || 0, remarks: tr.querySelector('.rm').value };
    }
    const original = new Map();
    if (table) table.querySelectorAll('tbody tr').forEach(tr => original.set(tr.dataset.id, JSON.stringify(rowState(tr))));

    function markDirty(tr) {
        const now = JSON.stringify(rowState(tr));
        if (now === original.get(tr.dataset.id)) { dirty.delete(tr.dataset.id); tr.classList.remove('dirty'); }
        else { dirty.set(tr.dataset.id, tr); tr.classList.add('dirty'); }
        $('dirtyCount').textContent = dirty.size;
        $('saveBar').classList.toggle('on', dirty.size > 0);
    }
    function paintStatus(sel) { sel.className = 'in st s-' + sel.value.replace(' ', '-'); }

    if (table && OPEN) {
        table.addEventListener('change', e => {
            const tr = e.target.closest('tr'); if (!tr) return;
            const qr = tr.querySelector('.qr'), st = tr.querySelector('.st'), max = parseFloat(tr.dataset.max) || 0;
            if (e.target.classList.contains('st')) {
                if (st.value === 'Recovered' && !(parseFloat(qr.value) > 0)) qr.value = fmt(max);
                paintStatus(st);
            }
            if (e.target.classList.contains('qr')) {
                let v = parseFloat(qr.value); if (isNaN(v) || v < 0) v = 0; if (v > max) v = max;
                qr.value = fmt(v);
                if (v > 0 && st.value === 'Pending') { st.value = 'Recovered'; paintStatus(st); }
            }
            markDirty(tr);
        });
        table.addEventListener('input', e => { if (e.target.classList.contains('rm')) markDirty(e.target.closest('tr')); });

        const all = $('btnAll');
        all && all.addEventListener('click', () => {
            table.querySelectorAll('tbody tr:not(.stale)').forEach(tr => {
                const st = tr.querySelector('.st');
                if (st.value !== 'Pending') return;
                if (IS_MOCK) { st.value = 'Recovered'; tr.querySelector('.qr').value = fmt(tr.dataset.max); }
                else st.value = 'Contacted';
                paintStatus(st); markDirty(tr);
            });
        });

        $('btnUndo').addEventListener('click', () => {
            dirty.forEach(tr => {
                const o = JSON.parse(original.get(tr.dataset.id));
                tr.querySelector('.st').value = o.contact_status; paintStatus(tr.querySelector('.st'));
                tr.querySelector('.qr').value = o.qty_recovered; tr.querySelector('.rm').value = o.remarks;
                tr.classList.remove('dirty');
            });
            dirty.clear(); $('saveBar').classList.remove('on');
        });

        $('btnSave').addEventListener('click', () => {
            const btn = $('btnSave'); btn.disabled = true; btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Saving…';
            const lines = [...dirty.values()].map(rowState);
            fetch(LINES_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ lines }) })
                .then(r => r.json().then(j => ({ ok: r.ok, j })))
                .then(({ ok, j }) => {
                    if (!ok || !j.ok) throw new Error(j.message || 'Could not save.');
                    dirty.forEach(tr => {
                        original.set(tr.dataset.id, JSON.stringify(rowState(tr)));
                        tr.dataset.status = tr.querySelector('.st').value;
                        tr.classList.remove('dirty');
                    });
                    dirty.clear(); $('saveBar').classList.remove('on');
                    applyMetrics(j.metrics); toast('Saved');
                })
                .catch(err => alert(err.message))
                .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="mdi mdi-content-save"></i> Save'; });
        });

        window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = ''; } });
    }

    function applyMetrics(m) {
        $('ringPct').textContent = pctTxt(m.overall_pct);
        const arc = $('ringArc'), circ = 2 * Math.PI * 50, v = Math.min(100, m.overall_pct || 0);
        arc.setAttribute('stroke-dashoffset', circ * (1 - v / 100));
        arc.setAttribute('stroke', v >= 100 ? '#16a34a' : (v >= 80 ? '#d97706' : '#dc2626'));
        $('doneCount').textContent = m.lines_done;
        $('doneBar').style.width = (m.lines_total ? m.lines_done / m.lines_total * 100 : 100) + '%';
        Object.entries(m.by_status).forEach(([s, n]) => { const el = document.querySelector(`[data-count="${s}"]`); if (el) el.textContent = n; });
        m.lots.forEach(l => {
            const tr = document.querySelector(`#lotTable tr[data-lot="${l.product_id}|${String(l.batch).toLowerCase()}"]`);
            if (!tr) return;
            tr.querySelector('.lot-rec').textContent = fmt(l.recovered);
            tr.querySelector('.lot-pct').textContent = pctTxt(l.pct);
            const bar = tr.querySelector('.lot-bar'); bar.style.width = (l.pct || 0) + '%'; bar.style.background = (l.pct || 0) >= 100 ? 'var(--ok)' : 'var(--warn)';
        });
    }

    // ── filter rows ──
    let filter = '';
    function applyFilter() {
        if (!table) return;
        const q = ($('lnSearch').value || '').toLowerCase();
        table.querySelectorAll('tbody tr').forEach(tr => {
            const st = tr.querySelector('.st').value;
            tr.style.display = (!filter || st === filter) && tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    }
    if (table) {
        $('lnSearch').addEventListener('input', applyFilter);
        $('lnChips').addEventListener('click', e => {
            const c = e.target.closest('.chip'); if (!c) return;
            filter = c.dataset.f;
            $('lnChips').querySelectorAll('.chip').forEach(x => x.classList.toggle('on', x === c));
            applyFilter();
        });
    }

    // ── close modal ──
    const modal = $('closeModal');
    if (modal) {
        const upd = () => {
            const t = Date.parse($('endAt').value);
            const m = isNaN(t) ? 0 : Math.max(0, Math.floor((t - STARTED_LOCAL) / 60000));
            $('endDur').textContent = dur(m);
            const b = $('endBadge'); b.textContent = m <= 120 ? 'Within 2 hours' : 'Over 2 hours';
            b.className = 'pill ' + (m <= 120 ? 'p-Within' : 'p-Actual');
        };
        $('btnClose').addEventListener('click', () => { modal.classList.add('on'); $('unsavedWarn').style.display = dirty.size ? '' : 'none'; upd(); });
        $('endAt').addEventListener('input', upd);
        modal.addEventListener('click', e => { if (e.target === modal || e.target.closest('[data-close]')) modal.classList.remove('on'); });
        modal.querySelector('form').addEventListener('submit', e => { if (dirty.size && !confirm('Submit without saving the changed deliveries?')) e.preventDefault(); else dirty.clear(); });
    }

    function toast(msg) { const t = $('toast'); t.textContent = msg; t.style.display = 'block'; setTimeout(() => t.style.display = 'none', 1800); }
})();
</script>
@endsection
