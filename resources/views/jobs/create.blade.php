@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Create the job(s) from an approved quotation, redesigned; same fields to jobs.store.from.quotation
     (job_storeFromQuotation): one job per trademark, its stages from the approved quotation lines. --}}
@include('partials.mz-style')
@php
    $n = count($jobsByTrademark);
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA', 'MOE'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $grand = 0;
    foreach ($jobsByTrademark as $tdata) foreach ($tdata['details'] as $d) $grand += (float) $d->activities->sum('total_amount');
@endphp
<style>
  .jc-grid { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:12px; align-items:start; }
  @media (max-width: 1100px) { .jc-grid { grid-template-columns:minmax(0, 1fr); } .jc-side { position:static !important; } }
  .jc-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; overflow:hidden; }
  .jc-card > h3 { margin:0; padding:13px 16px; font-size:.9rem; border-bottom:1px solid #f0f1f6; display:flex; gap:8px; align-items:center; }
  .jc-f { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; padding:14px 16px; }
  @media (max-width: 760px) { .jc-f { grid-template-columns:minmax(0, 1fr); } }
  .jc-l { display:block; font-size:.66rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
  .jc input:not([type=hidden]), .jc select, .jc textarea { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; font-size:.84rem; background:#fff; }
  .jc textarea { height:auto; padding:8px 10px; }
  .jc-tm { display:flex; align-items:center; gap:10px; padding:12px 16px; background:linear-gradient(90deg, #f7f7ff, #fff); border-bottom:1px solid #f0f1f6; }
  .jc-tm .ic { width:36px; height:36px; border-radius:10px; display:grid; place-items:center; font-weight:800; color:#4f46e5; background:#eef0ff; }
  .jc-tm b { font-size:.95rem; } .jc-tm small { display:block; color:var(--muted); font-size:.72rem; }
  .jc-pill { margin-left:auto; font-size:.68rem; font-weight:800; padding:3px 10px; border-radius:999px; background:#e6f6ef; color:#12805c; } .jc-pill.ex { background:#e8f6fb; color:#0e7490; }
  .jc-det { padding:10px 16px 14px; border-bottom:1px dashed #eceef4; } .jc-det:last-child { border-bottom:0; }
  .jc-det h4 { margin:0 0 6px; font-size:.84rem; } .jc-det h4 small { font-weight:500; color:var(--muted); }
  .jc-tbl { width:100%; border-collapse:collapse; font-size:.8rem; }
  .jc-tbl th { text-align:left; font-size:.6rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; padding:6px 8px; border-bottom:1px solid #f0f1f6; }
  .jc-tbl td { padding:6px 8px; border-bottom:1px solid #f6f7fa; } .jc-tbl .r { text-align:right; white-space:nowrap; }
  .jc-side { position:sticky; top:80px; }
  .jc-sum { padding:10px 16px; font-size:.84rem; } .jc-sum div { display:flex; justify-content:space-between; padding:5px 0; } .jc-sum .t { border-top:2px solid #312e81; margin-top:6px; padding-top:9px; font-weight:800; font-size:1rem; }
  .jc-go { padding:6px 16px 16px; } .jc-go .mz-btn { width:100%; height:42px; justify-content:center; font-size:.86rem; background:#10b981; border-color:#10b981; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz jc">
      <div class="mz-hero">
        <div><h1>Create {{ $n === 1 ? 'the job' : $n . ' jobs' }}</h1><p>From quotation {{ $quotation->quotation_no }} · {{ $quotation->customer->name ?? '' }} · one job per trademark</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('quotations.edit', $quotation->id) }}"><i class="mdi mdi-arrow-left"></i> Quotation</a></div>
      </div>
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form id="jobForm" action="{{ route('jobs.store.from.quotation') }}" method="POST" enctype="multipart/form-data">@csrf
        @foreach((array) session('selected_activity_ids', []) as $activityId)<input type="hidden" name="selected_activity_ids[]" value="{{ $activityId }}">@endforeach
        <input type="hidden" name="quotation_id_main" value="{{ $quotation->id }}">
        <input type="hidden" name="quotation_id[]" value="{{ $quotation->id }}"><input type="hidden" name="customer_id[]" value="{{ $quotation->customer->id }}">
        <div class="jc-grid">
          <div>
            <div class="jc-card"><h3><i class="mdi mdi-account-hard-hat-outline"></i> Who starts it</h3>
              <div class="jc-f">
                <div><span class="jc-l">Done by *</span><select name="assigned_type[]" id="jcType" required><option value="Internal" selected>Our team</option><option value="Third Party">A third party (agent)</option></select></div>
                <div><span class="jc-l">First task to *</span>
                  <select name="assigned_to_main" required><option value="">Choose a person</option>
                    @foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }}@if($user->payroll && $user->payroll->department) · {{ $user->payroll->department->name }}@endif</option>@endforeach
                  </select></div>
                <div><span class="jc-l">First task due *</span><input type="datetime-local" name="expected_date_main" value="{{ now()->addDays(2)->format('Y-m-d\TH:i') }}" required></div>
                <div id="jcParty" style="display:none"><span class="jc-l">Third party *</span><select name="party_id" id="party_id"><option value="">Choose the party</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div>
                <div style="grid-column:1 / -1"><span class="jc-l">Remarks</span><textarea name="remarks_main" rows="2" placeholder="Notes for the team (optional)"></textarea></div>
              </div>
            </div>

            @foreach($jobsByTrademark as $trademarkId => $trademarkData)
              @php $existingJob = $trademarkData['existing_job']; @endphp
              <div class="jc-card" data-trademark-id="{{ $trademarkId }}">
                <div class="jc-tm"><span class="ic">{{ mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}]/u', '', (string) $trademarkData['trademark_name']), 0, 2)) ?: 'TM' }}</span>
                  <div><b>{{ $trademarkData['trademark_name'] }}</b><small>{{ count($trademarkData['details']) }} service{{ count($trademarkData['details']) === 1 ? '' : 's' }}</small></div>
                  @if($existingJob)<span class="jc-pill ex">Adds to job {{ $existingJob->job_number }}</span>@else<span class="jc-pill">New job</span>@endif
                </div>
                <input type="hidden" name="trademark_id_group[]" value="{{ $trademarkId }}">
                @if($existingJob)<input type="hidden" name="existing_job_ids[]" value="{{ $existingJob->id }}">@endif
                @foreach($trademarkData['details'] as $detail)
                  <div class="jc-det">
                    <h4>{{ $nice($detail->job->name ?? 'Service') }} <small>· {{ collect([$detail->class ? 'Class ' . $detail->class->name : null, $detail->country->name ?? null])->filter()->implode(' · ') }}</small></h4>
                    <input type="hidden" name="quotation_detail_id[]" value="{{ $detail->id }}"><input type="hidden" name="job_master_id[]" value="{{ $detail->job->id }}">
                    <input type="hidden" name="country_id[]" value="{{ $detail->country->id ?? '' }}"><input type="hidden" name="trademark_id[]" value="{{ $detail->trademark_id }}">
                    <input type="hidden" name="class_id[]" value="{{ $detail->class->id ?? '' }}"><input type="hidden" name="total_time[]" value="{{ $detail->activities->sum('expected_time') }}">
                    <table class="jc-tbl"><thead><tr><th>Stage</th><th class="r">Amount</th><th class="r">VAT</th><th class="r">Total</th></tr></thead><tbody>
                      @foreach($detail->activities as $activity)
                        <tr><td>{{ $nice($activity->activity->product->name ?? ($activity->activity->name ?? 'Stage')) }}
                            <input type="hidden" name="quotation_activity_id[{{ $detail->id }}][]" value="{{ $activity->id }}"><input type="hidden" name="activity_id[{{ $detail->id }}][]" value="{{ $activity->activity_id }}">
                            <input type="hidden" name="approved_by_act[{{ $detail->id }}][]" value="{{ Auth::id() }}"><input type="hidden" name="approved_at_act[{{ $detail->id }}][]" value="{{ date('Y-m-d H:i:s') }}">
                            <input type="hidden" name="currency_id[{{ $detail->id }}][]" value="{{ $activity->currency_id }}"><input type="hidden" name="cost[{{ $detail->id }}][]" value="{{ $activity->cost }}">
                            <input type="hidden" name="invoice_amount[{{ $detail->id }}][]" value="{{ $activity->amount }}"><input type="hidden" name="vat_type[{{ $detail->id }}][]" value="{{ $activity->vat_type ?? 'vat' }}">
                            <input type="hidden" name="tax[{{ $detail->id }}][]" value="{{ $activity->tax }}"><input type="hidden" name="total_amount[{{ $detail->id }}][]" value="{{ $activity->total_amount }}"></td>
                          <td class="r">{{ number_format((float) $activity->amount, 2) }}</td><td class="r">{{ ($activity->vat_type ?? 'vat') === 'no_vat' ? '–' : number_format((float) $activity->tax, 2) }}</td><td class="r"><b>{{ number_format((float) $activity->total_amount, 2) }}</b></td></tr>
                      @endforeach
                    </tbody></table>
                  </div>
                @endforeach
              </div>
            @endforeach
          </div>
          <div class="jc-side">
            <div class="jc-card"><h3><i class="mdi mdi-briefcase-check-outline"></i> Summary</h3>
              <div class="jc-sum">
                <div><span>Client</span><b>{{ $quotation->customer->name ?? '' }}</b></div>
                <div><span>Jobs</span><b>{{ $n }}</b></div>
                <div class="t"><span>Value</span><span>{{ number_format($grand, 2) }}</span></div>
              </div>
              <div class="jc-go"><button type="submit" id="submitBtn" class="mz-btn pri"><i class="mdi mdi-check-circle-outline"></i> Create {{ $n === 1 ? 'job' : $n . ' jobs' }}</button></div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var t = document.getElementById('jcType'), p = document.getElementById('jcParty'), ps = document.getElementById('party_id');
  function sync() { var on = t.value === 'Third Party'; p.style.display = on ? '' : 'none'; ps.required = on; if (!on) ps.value = ''; }
  t.addEventListener('change', sync); sync();
  document.getElementById('jobForm').addEventListener('submit', function () { var b = document.getElementById('submitBtn'); setTimeout(function () { b.disabled = true; b.textContent = 'Creating…'; }, 0); });
})();
</script>
@endsection
