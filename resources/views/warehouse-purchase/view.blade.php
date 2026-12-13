@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $st = (int) $purchase->status;
    $supplierName = $purchase->supplier->first()->name ?? 'N/A';
    $sumQtyLines = $purchaseDetail->count();
    $sumTaxable = $purchaseDetail->sum('taxable');
    $sumVat = $purchaseDetail->sum('tax_amt');
    $sumAmt = $purchaseDetail->sum('amount');
@endphp
<style>
  .pv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px 18px; padding:14px 16px; }
  .pv-f span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-f b { font-size:.9rem; font-weight:600; }
  .pv-nar { padding:0 16px 14px; font-size:.85rem; color:#374151; white-space:pre-line; }
  .pv-nar span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-kpis .mz-kpi.grand { background:#eef0ff; border-color:#d9dcfb; } .pv-kpis .mz-kpi.grand b { color:var(--accent); }
  .pv-kpis .mz-kpi.neg b { color:var(--bad); }
  .pill.act { background:var(--amber-soft); color:var(--amber); } .pill.cx { background:var(--bad-soft); color:var(--bad); }
  .pill.ty { background:#eef0f5; color:#475569; }
  .pv-acc td { background:#fcfcfe; }
  .pv-acc .mz-tbl { margin:4px 0 6px; border:1px solid var(--line); border-radius:10px; overflow:hidden; }
  .pv-acc .mz-tbl th { font-size:.6rem; padding:6px 10px; }
  .pv-acc .mz-tbl td { padding:5px 10px; }
  .mz-hero .pill { font-size:.7rem; vertical-align:3px; margin-left:8px; }
  .pv-btn { display:inline-flex; align-items:center; gap:6px; height:32px; padding:0 13px; border-radius:9px; border:1px solid var(--line); background:#fff; color:#334155; font-size:.78rem; font-weight:600; cursor:pointer; white-space:nowrap; }
  .pv-btn.pri { background:var(--accent, #4f46e5); border-color:var(--accent, #4f46e5); color:#fff; } .pv-btn:disabled { opacity:.6; }
  .pv-files { padding:6px 16px 0; display:flex; flex-direction:column; gap:6px; }
  .pv-file { display:flex; align-items:center; gap:8px; padding:8px 10px; border:1px solid var(--line); border-radius:10px; }
  .pv-file i { font-size:1.25rem; color:var(--accent); } .pv-file a { font-weight:600; word-break:break-all; }
  .pv-file small { color:var(--muted); margin-left:auto; white-space:nowrap; } .pv-file form { margin:0; }
  .pv-file button { border:0; background:none; color:var(--muted); font-size:1.1rem; line-height:1; } .pv-file button:hover { color:var(--bad); }
  .pv-upl { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; padding:12px 16px 14px; }
  .pv-upl input[type=file] { font-size:.82rem; max-width:100%; } .pv-upl small { flex-basis:100%; color:var(--muted); }
  .pv-dlg { border:0; border-radius:14px; padding:0; width:min(640px, 94vw); box-shadow:0 20px 60px rgba(15,23,42,.3); }
  .pv-dlg::backdrop { background:rgba(15,23,42,.45); }
  .pv-dlg-h { display:flex; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
  .pv-dlg-h h3 { margin:0; font-size:1.02rem; } .pv-dlg-h p { margin:2px 0 0; font-size:.78rem; color:var(--muted); }
  .pv-dlg-h button { border:0; background:none; font-size:1.4rem; line-height:1; color:var(--muted); }
  .pv-dlg-b { padding:14px 20px; } .pv-dlg-g { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .pv-dlg label { display:flex; flex-direction:column; gap:4px; font-size:.78rem; font-weight:600; margin:0; }
  .pv-dlg input:not([type=checkbox]), .pv-dlg select { border:1px solid #cbd5e1; border-radius:8px; padding:7px 9px; font-size:.84rem; font-weight:400; width:100%; }
  .pv-dlg label.pv-chk { flex-direction:row; align-items:center; gap:8px; margin-top:10px; font-weight:500; }
  .pv-dlg-note { margin:10px 0 0; font-size:.76rem; color:var(--muted); }
  .pv-dlg-f { display:flex; justify-content:flex-end; gap:8px; padding:12px 20px; border-top:1px solid var(--line); }
  @media (max-width:560px) { .pv-dlg-g { grid-template-columns:1fr; } .pv-file small { display:none; } }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $purchase->invoice_no ?? 'Purchase' }}
            @if($st === 0)<span class="pill cx">Cancelled</span>@elseif($st === 1)<span class="pill act">Active</span>@else<span class="pill ok">Confirmed</span>@endif
          </h1>
          <p>{{ $supplierName }} · {{ $purchase->in_date ? sys_date($purchase->in_date) : '' }}{{ $purchase->ref_no ? ' · Ref ' . $purchase->ref_no : '' }}</p>
        </div>
        <div class="mz-right">
          @if($st === 1)
            <a href="{{ url('warehouse-purchase.view-confirm', $purchase->id) }}" class="mz-hb solid"><i class="mdi mdi-check"></i> Confirm</a>
            <a href="{{ url('warehouse-purchase.edit', $purchase->id) }}" class="mz-hb"><i class="mdi mdi-pencil"></i> Edit</a>
          @endif
          @if($st !== 0)
            <a href="{{ route('warehouse-purchase.print', $purchase->id) }}" class="mz-hb" target="_blank"><i class="mdi mdi-printer"></i> Print</a>
          @endif
          @include('partials.back-link', ['url' => url('warehouse-purchase/list')])
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if($st === 0 && $purchase->reversal_invoice_no)
        <div class="mz-alert err">Cancelled · reversed by {{ $purchase->reversal_invoice_no }}</div>
      @endif

      <div class="mz-kpis pv-kpis">
        <div class="mz-kpi"><span>Taxable</span><b>{{ $m($purchase->total) }}</b><small>{{ $sumQtyLines }} line{{ $sumQtyLines === 1 ? '' : 's' }}</small></div>
        @if((float) $purchase->discounted_amount > 0)
          <div class="mz-kpi neg"><span>Discount</span><b>−{{ $m($purchase->discounted_amount) }}</b>
            <small>{{ $purchase->discount_type == 1 ? rtrim(rtrim(number_format((float) $purchase->discount, 4), '0'), '.') . '% of taxable' : 'fixed amount' }}</small></div>
        @endif
        <div class="mz-kpi"><span>VAT</span><b>{{ $m($purchase->total_tax) }}</b><small>&nbsp;</small></div>
        @if((float) $purchase->round_off != 0)
          <div class="mz-kpi"><span>Round off</span><b>{{ $m($purchase->round_off) }}</b><small>&nbsp;</small></div>
        @endif
        <div class="mz-kpi grand"><span>Grand total</span><b>{{ $m($purchase->grand_total) }}</b><small>{{ $purchase->bill_mode ?: '' }}</small></div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="mz-card-h"><h3>Details</h3></div>
        <div class="pv-grid">
          <div class="pv-f"><span>Supplier</span><b>{{ $supplierName }}</b></div>
          <div class="pv-f"><span>Date</span><b>{{ $purchase->in_date ? sys_date($purchase->in_date) : '—' }}{{ $purchase->in_time ? ' · ' . $purchase->in_time : '' }}</b></div>
          <div class="pv-f"><span>Supplier ref no</span><b>{{ $purchase->ref_no ?: '—' }}</b></div>
          <div class="pv-f"><span>Ref date</span><b>{{ $purchase->ref_date ? sys_date($purchase->ref_date) : '—' }}</b></div>
          <div class="pv-f"><span>Bill mode</span><b>{{ $purchase->bill_mode ?: '—' }}</b></div>
          <div class="pv-f"><span>Created by</span><b>{{ $purchase->user->first()->name ?? '—' }}</b></div>
        </div>
        @if($purchase->narration)
          <div class="pv-nar"><span>Narration</span>{{ $purchase->narration }}</div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
        <div class="mz-card-h"><h3>Items</h3><small>{{ $sumQtyLines }} line{{ $sumQtyLines === 1 ? '' : 's' }}</small></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead>
              <tr><th class="no">#</th><th>Product</th><th>Type</th><th>Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Amount</th><th>GRN</th></tr>
            </thead>
            <tbody>
              @forelse($purchaseDetail as $key => $detail)
                @php
                    $pname = $detail->product->pluck('name')->implode(', ');
                    $ptype = $detail->product->pluck('product_type')->filter()->implode(', ');
                    $uname = $detail->units->pluck('name')->implode(', ');
                @endphp
                <tr>
                  <td class="no">{{ $key + 1 }}</td>
                  <td class="wrap"><b>{{ $pname ?: '—' }}</b>@if($detail->product_description)<span class="mz-note">{{ $detail->product_description }}</span>@endif</td>
                  <td>@if($ptype)<span class="pill ty">{{ $ptype === 'Service' ? 'Expense' : $ptype }}</span>@endif</td>
                  <td>{{ $uname }}</td>
                  <td class="n">{{ rtrim(rtrim(number_format((float) $detail->quantity, 3), '0'), '.') }}</td>
                  <td class="n">{{ $m($detail->rate) }}</td>
                  <td class="n">{{ $m($detail->taxable) }}</td>
                  <td class="n">{{ $m($detail->tax_amt) }}</td>
                  <td class="n"><b>{{ $m($detail->amount) }}</b></td>
                  <td>{{ $detail->grn->invoice_no ?? '' }}</td>
                </tr>
                @if(isset($accrualData[$detail->id]) && count($accrualData[$detail->id]))
                  @php $accrualTotal = collect($accrualData[$detail->id])->sum('amount'); @endphp
                  <tr class="pv-acc">
                    <td></td>
                    <td colspan="9" class="wrap">
                      <table class="mz-tbl">
                        <thead><tr><th>Month</th><th>Accrual date</th><th>Account</th><th class="n">Amount</th></tr></thead>
                        <tbody>
                          @foreach($accrualData[$detail->id] as $accrual)
                            <tr><td>{{ $accrual['month_no'] }}</td><td>{{ sys_date($accrual['accrual_date']) }}</td><td>{{ $accrual['accrual_account_name'] }}</td><td class="n">{{ $m($accrual['amount']) }}</td></tr>
                          @endforeach
                        </tbody>
                        <tfoot><tr><td colspan="3">Total accrual</td><td class="n">{{ $m($accrualTotal) }}</td></tr></tfoot>
                      </table>
                    </td>
                  </tr>
                @endif
              @empty
                <tr><td colspan="10" class="mz-empty">No purchase items found</td></tr>
              @endforelse
            </tbody>
            @if($purchaseDetail->count())
              <tfoot>
                <tr><td colspan="6">Total</td><td class="n">{{ $m($sumTaxable) }}</td><td class="n">{{ $m($sumVat) }}</td><td class="n">{{ $m($sumAmt) }}</td><td></td></tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>

      {{-- (2026-12-13) renewable asset types on this purchase (insurance, rent, licence...): their company document --}}
      @if(isset($renewables) && $renewables->isNotEmpty())
        <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
          <div class="mz-card-h"><h3>Renewal documents</h3><small>expiry alerts follow the document</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th>Item</th><th>Current document</th><th>Expires</th><th></th></tr></thead>
              <tbody>
                @foreach($renewables as $rw)
                  @php
                    $dd = $rw->doc; $ex = $dd && $dd->expired_date ? \Carbon\Carbon::parse($dd->expired_date) : null;
                    $left = $ex ? (int) \Carbon\Carbon::today()->diffInDays($ex, false) : null; $win = (int) (($dd->remind_days ?? null) ?: 30);
                    $pc = $left === null ? 'ty' : ($left < 0 ? 'cx' : ($left <= $win ? 'act' : 'ok'));
                    $pl = $left === null ? 'No expiry' : ($left < 0 ? 'Expired ' . abs($left) . ' d ago' : ($left === 0 ? 'Expires today' : $left . ' d left'));
                    $done = $rw->renewed_here && $dd && (int) $rw->renewed_here === (int) $dd->id;
                  @endphp
                  <tr>
                    <td><b>{{ $rw->name }}</b></td>
                    <td>@if($dd)<a href="{{ route('documents.view', $dd->id) }}" target="_blank">{{ $dd->type->name ?? 'Document' }} {{ $dd->reference_no }}</a>@if($done) <span class="pill ok">renewed with this purchase</span>@endif @if(!$done && $rw->due && $dd) <span class="pill act">ends before the period paid ({{ \Carbon\Carbon::parse($rw->to)->format('M Y') }})</span>@endif @else<span class="mz-note" style="display:inline">No document linked yet</span>@endif</td>
                    <td>@if($dd)<span class="pill {{ $pc }}">{{ $pl }}</span> {{ $ex ? $ex->format('d M Y') : '' }}@else – @endif</td>
                    <td class="n">
                      @if(!$done)
                        <button type="button" class="pv-btn pri pv-renew"
                          data-url="{{ route('warehouse-purchase.renew', [$purchase->id, $rw->detail_id]) }}" data-name="{{ $rw->name }}" data-has="{{ $dd ? 1 : 0 }}"
                          data-from="{{ $rw->from }}" data-to="{{ $rw->to }}" data-owner="{{ $dd->owner_user_id ?? '' }}" data-remind="{{ $dd->remind_days ?? '' }}"
                          data-current="{{ $dd ? ($dd->type->name ?? 'Document') . ' ' . $dd->reference_no : '' }}">
                          <i class="mdi mdi-autorenew"></i> {{ $dd ? 'Renew document' : 'Add document' }}</button>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
        <dialog id="pvRenewDlg" class="pv-dlg">
          <form method="POST" enctype="multipart/form-data" id="pvRenewForm">
            @csrf
            <div class="pv-dlg-h"><div><h3 id="pvRenewT">Renew document</h3><p id="pvRenewS"></p></div><button type="button" onclick="this.closest('dialog').close()">&times;</button></div>
            <div class="pv-dlg-b">
              <div class="pv-dlg-g">
                <label id="pvTypeWrap">Document type<select name="dms_type_id">@foreach($dmsTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                  @if($dmsTypes->isEmpty())<small style="color:#b45309;font-weight:400">No company document types yet: add one under Documents &gt; Types.</small>@endif</label>
                <label>New reference / policy no<input name="reference_no" required maxlength="255"></label>
                <label>Start date<input type="date" name="issue_date" id="pvFrom" required></label>
                <label>Expiry date<input type="date" name="expired_date" id="pvTo" required><small style="font-weight:400;color:var(--muted)">suggested from this purchase's accrual months</small></label>
                <label>Responsible person<select name="owner_user_id" id="pvOwner"><option value="">Admins and operations managers</option>@foreach($docUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
                <label>Remind days before<input type="number" name="remind_days" id="pvRemind" min="1" max="365" placeholder="30"></label>
              </div>
              <label style="margin-top:10px">New document file(s)<input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx"></label>
              @if(isset($purchaseFiles) && $purchaseFiles->isNotEmpty())
                <label class="pv-chk"><input type="checkbox" name="take_purchase_files" value="1" checked> Also copy this purchase's {{ $purchaseFiles->count() }} attached file{{ $purchaseFiles->count() === 1 ? '' : 's' }} to the document</label>
              @endif
              <p class="pv-dlg-note" id="pvRenewNote"></p>
            </div>
            <div class="pv-dlg-f"><button type="button" class="pv-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="pv-btn pri" id="pvRenewBtn">Save document</button></div>
          </form>
        </dialog>
      @endif

      {{-- (2026-12-13) files on this purchase --}}
      @if(!empty($pdReady))
        <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
          <div class="mz-card-h"><h3>Documents</h3><small>{{ $purchaseFiles->count() }} file{{ $purchaseFiles->count() === 1 ? '' : 's' }}</small></div>
          @if($purchaseFiles->isNotEmpty())
            <div class="pv-files">
              @foreach($purchaseFiles as $pf)
                @php $ext = strtolower(pathinfo($pf->original_name, PATHINFO_EXTENSION)); $ic = $ext === 'pdf' ? 'mdi-file-pdf-box' : (in_array($ext, ['jpg','jpeg','png','webp','gif']) ? 'mdi-file-image-outline' : (in_array($ext, ['xls','xlsx','csv']) ? 'mdi-file-excel-outline' : (in_array($ext, ['doc','docx']) ? 'mdi-file-word-outline' : 'mdi-file-outline'))); @endphp
                <div class="pv-file">
                  <i class="mdi {{ $ic }}"></i>
                  <a href="{{ route('warehouse-purchase.file', [$purchase->id, $pf->id]) }}" target="_blank">{{ $pf->original_name }}</a>
                  <small>{{ $pf->size_bytes ? ($pf->size_bytes >= 1048576 ? number_format($pf->size_bytes / 1048576, 1) . ' MB' : max(1, round($pf->size_bytes / 1024)) . ' KB') . ' · ' : '' }}{{ $pf->user_name }} · {{ \Carbon\Carbon::parse($pf->created_at)->format('d M Y') }}</small>
                  <form method="POST" action="{{ route('warehouse-purchase.file.remove', [$purchase->id, $pf->id]) }}" onsubmit="return confirm('Remove this file from the purchase?')">@csrf @method('DELETE')<button type="submit" title="Remove">&times;</button></form>
                </div>
              @endforeach
            </div>
          @endif
          <form method="POST" action="{{ route('warehouse-purchase.files', $purchase->id) }}" enctype="multipart/form-data" class="pv-upl" onsubmit="this.querySelector('button').disabled=true">
            @csrf
            <input type="file" name="files[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.csv,.txt,.eml,.msg">
            <button type="submit" class="pv-btn pri"><i class="mdi mdi-paperclip"></i> Attach</button>
            <small>Supplier invoice, policy, contract, delivery note… PDF, pictures, Word, Excel; up to 10 files, 20 MB each.</small>
          </form>
        </div>
      @endif

      @if(isset($employeeDeductions) && $employeeDeductions->count())
        @php $employeeDeductionTotal = collect($employeeDeductions)->sum('amount'); @endphp
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Employee fines / payroll deductions</h3><small>{{ $m($employeeDeductionTotal) }} allocated</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th class="no">#</th><th>Employee</th><th class="n">Amount</th><th>Reason / narration</th><th>Deduction date</th><th>Payroll status</th></tr></thead>
              <tbody>
                @foreach($employeeDeductions as $i => $ed)
                  @php $pc = ['Posted' => 'ok', 'Confirm' => 'act', 'Not yet linked' => 'cx'][$ed['status']] ?? 'ty'; @endphp
                  <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td><b>{{ $ed['employee_name'] }}</b></td>
                    <td class="n">{{ $m($ed['amount']) }}</td>
                    <td class="wrap">{{ $ed['narration'] }}</td>
                    <td>{{ $ed['date'] ? sys_date($ed['date']) : '—' }}</td>
                    <td><span class="pill {{ $pc }}">{{ $ed['status'] }}</span></td>
                  </tr>
                @endforeach
              </tbody>
              <tfoot><tr><td colspan="2">Total allocated</td><td class="n">{{ $m($employeeDeductionTotal) }}</td><td colspan="3"></td></tr></tfoot>
            </table>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
@if(isset($renewables) && $renewables->isNotEmpty())
<script>
(function () {
  var dlg = document.getElementById('pvRenewDlg'), f = document.getElementById('pvRenewForm'); if (!dlg) return;
  document.querySelectorAll('.pv-renew').forEach(function (b) {
    b.addEventListener('click', function () {
      var has = b.dataset.has === '1';
      f.action = b.dataset.url; f.reset();
      document.getElementById('pvRenewT').textContent = (has ? 'Renew document: ' : 'Add document: ') + b.dataset.name;
      document.getElementById('pvRenewS').textContent = has ? 'Current: ' + b.dataset.current + '. It is kept in the history.' : 'The document is added to Company documents and linked to ' + b.dataset.name + '.';
      document.getElementById('pvTypeWrap').style.display = has ? 'none' : '';
      document.getElementById('pvFrom').value = b.dataset.from; document.getElementById('pvTo').value = b.dataset.to;
      document.getElementById('pvOwner').value = b.dataset.owner || ''; document.getElementById('pvRemind').value = b.dataset.remind || '';
      document.getElementById('pvRenewNote').textContent = 'Alerts go out before the new expiry date (Company documents expiry alerts).';
      document.getElementById('pvRenewBtn').disabled = false;
      dlg.showModal();
    });
  });
  f.addEventListener('submit', function () { document.getElementById('pvRenewBtn').disabled = true; });
})();
</script>
@endif
@endsection
