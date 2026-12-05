@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) A job invoice (draft or decided), redesigned (jobInv_viewInvoice). Draft: approve (posts the accounts
     entries) or reject with a reason; same forms to invoices.approve / invoices.reject with an idempotency token. --}}
@include('partials.mz-style')
@php
    $d = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $d);
    $st = $invoice->approval_status ?: 'draft';
    $cls = ['draft' => 'wait', 'approved' => 'ok', 'rejected' => 'bad', 'cancelled' => 'bad'][$st] ?? 'wait';
    $rate = (float) ($invoice->exchange_rate ?: 1);
@endphp
<style>
  .vi-pill { font-size:.72rem; font-weight:800; padding:4px 11px; border-radius:999px; vertical-align:middle; margin-left:6px; }
  .vi-pill.wait { background:#fff4dd; color:#a86b0f; } .vi-pill.ok { background:#e6f6ef; color:#12805c; } .vi-pill.bad { background:#fdecec; color:#c2362f; }
  .vi-grid { display:grid; grid-template-columns:minmax(0, 1fr) 320px; gap:12px; align-items:start; }
  @media (max-width: 1000px) { .vi-grid { grid-template-columns:minmax(0, 1fr); } }
  .vi-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; overflow:hidden; }
  .vi-card > h3 { margin:0; padding:13px 16px; font-size:.9rem; border-bottom:1px solid #f0f1f6; }
  .vi-facts { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); }
  @media (max-width: 760px) { .vi-facts { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .vi-facts div { padding:11px 16px; border-right:1px solid #f0f1f6; border-bottom:1px solid #f0f1f6; }
  .vi-facts span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; } .vi-facts b { font-size:.88rem; }
  .vi-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .vi-tbl th { text-align:left; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; padding:8px 12px; background:#fbfbfe; border-bottom:1px solid #f0f1f6; }
  .vi-tbl td { padding:9px 12px; border-bottom:1px solid #f4f5f9; vertical-align:top; } .vi-tbl .r { text-align:right; white-space:nowrap; }
  .vi-tbl small { display:block; color:var(--muted); font-size:.72rem; }
  .vi-sum { padding:8px 16px 12px; font-size:.84rem; } .vi-sum div { display:flex; justify-content:space-between; padding:5px 0; }
  .vi-sum .t { border-top:2px solid #312e81; margin-top:6px; padding-top:9px; font-size:1.05rem; font-weight:800; }
  .vi-acts { padding:0 16px 16px; display:flex; flex-direction:column; gap:8px; } .vi-acts .mz-btn { height:40px; justify-content:center; }
  dialog.vi-dlg { border:0; border-radius:16px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.vi-dlg * { box-sizing:border-box; } dialog.vi-dlg::backdrop { background:rgba(17,24,39,.45); }
  .vi-dlg .h { padding:14px 18px; font-weight:700; color:#fff; background:linear-gradient(135deg, #3730a3, #4f46e5); } .vi-dlg .h.red { background:linear-gradient(135deg, #b42318, #ef4444); }
  .vi-dlg .b { position:static; border-radius:0;  padding:14px 18px; font-size:.84rem; } .vi-dlg .b ul { margin:8px 0; padding-left:18px; color:#475569; }
  .vi-dlg input, .vi-dlg textarea { width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 10px; font:inherit; }
  .vi-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .vi-dlg .mz-btn { height:34px; }
  @media print { .mz-hero .mz-right, .vi-acts, .mz-alert { display:none !important; } }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $invoice->invoice_no }}<span class="vi-pill {{ $cls }}">{{ ucfirst($st) }}</span></h1><p>{{ $invoice->cust->name ?? '' }} · {{ sys_date($invoice->in_date) }} · by {{ $invoice->userdata->name ?? '–' }}</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('invoices.draft.index') }}"><i class="mdi mdi-arrow-left"></i> Invoices to approve</a><button type="button" class="mz-hb" onclick="window.print()"><i class="mdi mdi-printer-outline"></i> Print</button></div>
      </div>
      @foreach(['success' => 'ok', 'error' => 'err'] as $k => $c)@if(session($k))<div class="mz-alert {{ $c }}">{{ session($k) }}</div>@endif @endforeach

      <div class="vi-grid">
        <div>
          <div class="vi-card"><div class="vi-facts">
            <div><span>Invoice type</span><b>{{ $invoice->integration_type_name ?? 'Local' }}</b></div>
            <div><span>VAT</span><b>{{ $invoice->if_vat == 1 ? 'With VAT' : 'No VAT' }}</b></div>
            <div><span>PO reference</span><b>{{ $invoice->po_reference ?: '–' }}</b></div>
            <div><span>Bank</span><b>{{ $invoice->bank->bank_name ?? '–' }}</b></div>
            <div><span>Currency</span><b>{{ $invoice->currency_code ?: '–' }}</b></div>
            <div><span>Exchange rate</span><b>{{ rtrim(rtrim(number_format($rate, 6), '0'), '.') }}</b></div>
            <div><span>Amount</span><b>{{ $m($invoice->grand_total) }}</b></div>
            <div><span>In base currency</span><b>{{ $m($invoice->grand_total * $rate) }}</b></div>
          </div></div>
          <div class="vi-card"><h3>Lines</h3>
            <div style="overflow-x:auto"><table class="vi-tbl"><thead><tr><th>#</th><th>Service</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">VAT</th><th class="r">Amount</th></tr></thead><tbody>
              @foreach($invoice->goodsoutdetail as $i => $detail)
                <tr><td>{{ $i + 1 }}</td><td><b>{{ $detail->prodt->name ?? 'Service' }}</b>@if($detail->product_description)<small>{{ $detail->product_description }}</small>@endif</td>
                  <td class="r">{{ rtrim(rtrim(number_format((float) $detail->quantity, 2), '0'), '.') }}</td><td class="r">{{ $m($detail->mrp) }}</td><td class="r">{{ $m($detail->tax_amt) }}</td><td class="r"><b>{{ $m($detail->amount) }}</b></td></tr>
              @endforeach
            </tbody></table></div>
          </div>
          @if($invoice->narration)<div class="vi-card"><h3>Narration</h3><div style="padding:12px 16px;font-size:.86rem">{{ $invoice->narration }}</div></div>@endif
        </div>
        <div>
          <div class="vi-card"><h3>Totals</h3>
            <div class="vi-sum">
              <div><span>Total</span><span>{{ $m($invoice->total) }}</span></div>
              @if((float) $invoice->discount > 0)<div><span>Discount{{ $invoice->discount_type === 'percentage' ? ' (' . (float) $invoice->discount_percentage . '%)' : '' }}</span><span>− {{ $m($invoice->discount) }}</span></div><div><span>After discount</span><span>{{ $m($invoice->discounted_amount) }}</span></div>@endif
              <div><span>VAT included</span><span>{{ $m($invoice->total_tax) }}</span></div>
              @if((float) $invoice->round_off != 0)<div><span>Round off</span><span>{{ $m($invoice->round_off) }}</span></div>@endif
              <div class="t"><span>Grand total {{ $invoice->currency_code }}</span><span>{{ $m($invoice->grand_total) }}</span></div>
            </div>
            @if($st === 'draft')
              <div class="vi-acts">
                <button type="button" class="mz-btn pri" style="background:#10b981;border-color:#10b981" onclick="document.getElementById('viApprove').showModal()"><i class="mdi mdi-check-decagram-outline"></i> Approve invoice</button>
                <button type="button" class="mz-btn del" onclick="document.getElementById('viReject').showModal()"><i class="mdi mdi-close"></i> Reject</button>
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@if($st === 'draft')
<dialog class="vi-dlg" id="viApprove">
  <form method="POST" action="{{ route('invoices.approve', $invoice->id) }}" class="vi-tok">@csrf<input type="hidden" name="idempotency_token">
    <div class="h">Approve {{ $invoice->invoice_no }}</div>
    <div class="b">Approving will:<ul><li>post the accounts entries (revenue, VAT, receivable)</li><li>add it to the client's outstanding</li><li>finalise the invoice: it cannot be changed after</li></ul></div>
    <div class="f"><button type="button" class="mz-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="mz-btn pri" style="background:#10b981;border-color:#10b981">Approve</button></div>
  </form>
</dialog>
<dialog class="vi-dlg" id="viReject">
  <form method="POST" action="{{ route('invoices.reject', $invoice->id) }}" class="vi-tok">@csrf<input type="hidden" name="idempotency_token">
    <div class="h red">Reject {{ $invoice->invoice_no }}</div>
    <div class="b">No accounts entries are made and the job's stages can be invoiced again.<br><br><b style="font-size:.76rem">Reason *</b><textarea name="rejection_reason" rows="3" maxlength="500" required placeholder="Why is it rejected?"></textarea></div>
    <div class="f"><button type="button" class="mz-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="mz-btn del">Reject</button></div>
  </form>
</dialog>
@endif
@endsection

@section('script')
<script>
document.querySelectorAll('form.vi-tok').forEach(function (f) {
  f.addEventListener('submit', function (e) {
    var r = f.querySelector('[name=rejection_reason]'); if (r && !r.value.trim()) { e.preventDefault(); r.focus(); return; }
    f.querySelector('[name=idempotency_token]').value = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random();
    var b = f.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; b.textContent = 'Working…'; }, 0);
  });
});
</script>
@endsection
