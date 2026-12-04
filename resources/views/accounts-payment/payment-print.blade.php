{{-- (2026-12-04) payment voucher A4 print in the Mobiz print look (same as the sales order / pick list prints):
     company head, paid to, payment details, bills paid (or the expense / advance line), totals, amount in words,
     narration and signatures. Amount rules are unchanged from the old print:
       Expense      → total = amount + VAT + round off
       Bills paid   → total paid = local_amount (the bills can differ from it by the round off)
       Advance/none → total = local_amount + round off
     Query options kept: ?autoPrint=true, ?autoClose=true, ?destination=url --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @php
    $p = $payments;
    $dec = (int) ($currencyDecimals ?? 2);
    $money = fn ($v) => number_format((float) $v, $dec);
    $dt = fn ($v) => $v ? sys_date($v) : '';
    $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
    $na = fn ($v) => ($v && $v !== 'NA') ? $v : null;
    $storeTitle = ($store->invoice_company_name ?? null) ?: (($store->display_store_name ?? null) ?: ($store->name ?? ''));
    $vatLabel = $store->vat_label ?? 'TRN';
    $cancelled = (string) $p->status === '0';
    $code = $p->currency->currency ?? '';
    $minor = strtoupper((string) $code) === 'USD' ? 'CENTS' : 'FILS';
    $mode = (string) $p->payment_type;
    $docTitle = $mode === 'Cash' ? 'CASH PAYMENT' : 'BANK PAYMENT';
    $typeLabel = $p->account_type === 'Customer' ? 'Customer refund' : ($p->account_type ?: 'Payment');
    $payeeName = $payee->name ?? $payee->bank_name ?? null;
    $round = (float) ($p->round_off ?? 0);
    $allocs = collect($accountsPaymentAllocation ?? []);
    $isExpense = $p->account_type === 'Expense';
    $typeNames = ['purchase' => 'Purchase', 'purchase_return' => 'Purchase return', 'sales' => 'Sales invoice', 'Receipt' => 'Receipt',
        'CreditNote' => 'Credit note', 'DebitNote' => 'Debit note', 'PartyOffset' => 'Party offset', 'Employee Payment' => 'Employee'];

    $rows = [];
    if ($isExpense) {
        $mode2 = 'expense';
        $total = (float) $p->local_amount + (float) ($p->vat_amount ?? 0) + $round;
    } elseif ($allocs->count()) {
        $mode2 = 'bills';
        foreach ($allocs as $a) {
            $o = $a->outstanding;
            $rows[] = [
                'date' => $o ? ($o->invoice_date ?? $o->created_at ?? $o->date ?? null) : ($a->invoice_date ?? null),
                'no' => $o ? ($o->invoice_no ?? $o->voucher_no ?? 'REF-' . $o->id) : ($a->invoice_no ?? $a->reference_no ?? 'ALLOC-' . $a->id),
                'type' => $o ? ($typeNames[$o->invoice_type ?? ''] ?? ($o->invoice_type ?? '')) : '',
                'ref' => $a->computed_ref_no ?? null,
                'amt' => -1 * (float) $a->paid_amount,
            ];
        }
        $billsTotal = array_sum(array_column($rows, 'amt'));
        $total = (float) $p->local_amount;
    } else {
        $mode2 = 'single';
        $total = (float) $p->local_amount + $round;
    }

    if (!function_exists('pv_amount_words')) {
      function pv_amount_words($n, $minor = 'FILS') {
        $d = [0=>'ZERO',1=>'ONE',2=>'TWO',3=>'THREE',4=>'FOUR',5=>'FIVE',6=>'SIX',7=>'SEVEN',8=>'EIGHT',9=>'NINE',10=>'TEN',11=>'ELEVEN',12=>'TWELVE',13=>'THIRTEEN',14=>'FOURTEEN',15=>'FIFTEEN',16=>'SIXTEEN',17=>'SEVENTEEN',18=>'EIGHTEEN',19=>'NINETEEN',20=>'TWENTY',30=>'THIRTY',40=>'FORTY',50=>'FIFTY',60=>'SIXTY',70=>'SEVENTY',80=>'EIGHTY',90=>'NINETY'];
        $w = function ($n) use (&$w, $d) {
          $n = (int) $n;
          if ($n < 21) return $d[$n];
          if ($n < 100) return $d[intdiv($n, 10) * 10] . ($n % 10 ? '-' . $d[$n % 10] : '');
          if ($n < 1000) return $d[intdiv($n, 100)] . ' HUNDRED' . ($n % 100 ? ' AND ' . $w($n % 100) : '');
          foreach ([1000000000 => 'BILLION', 1000000 => 'MILLION', 1000 => 'THOUSAND'] as $v => $name)
            if ($n >= $v) return $w(intdiv($n, $v)) . ' ' . $name . ($n % $v ? ($n % $v < 100 ? ' AND ' : ' ') . $w($n % $v) : '');
          return '';
        };
        $n = round(abs((float) $n), 2);
        $int = (int) floor($n); $fr = (int) round(($n - $int) * 100);
        return $w($int) . ($fr ? ' AND ' . $w($fr) . ' ' . $minor : '') . ' ONLY';
      }
    }
    $dest = request('destination');
  @endphp
  <title>{{ $docTitle === 'CASH PAYMENT' ? 'Cash Payment' : 'Bank Payment' }} {{ $p->voucher_no }}</title>
  <style>
    @page { size: A4; margin: 12mm 12mm 14mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef0f5; color: #1f2937; font: 12px/1.45 'Segoe UI', Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sheet { width: 210mm; min-height: 297mm; margin: 18px auto; background: #fff; padding: 14mm 14mm 16mm; box-shadow: 0 10px 30px rgba(17,24,39,.12); display: flex; flex-direction: column; }
    .bar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #1e1b4b; }
    .bar button { border: 0; border-radius: 8px; padding: 8px 18px; font: 700 13px 'Segoe UI', Arial, sans-serif; cursor: pointer; }
    .bar .p { background: #fff; color: #1e1b4b; } .bar .c { background: rgba(255,255,255,.15); color: #fff; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 12px; border-bottom: 3px solid #4f46e5; }
    .co h1 { margin: 0 0 4px; font-size: 19px; font-weight: 800; color: #111827; }
    .co .addr { white-space: pre-line; color: #4b5563; font-size: 11px; }
    .co .trn { margin-top: 3px; font-size: 11px; color: #4b5563; }
    .logo img { max-width: 5.2cm; max-height: 2.2cm; object-fit: contain; display: block; }
    .title { display: flex; justify-content: space-between; align-items: flex-end; margin: 16px 0 12px; }
    .title h2 { margin: 0; font-size: 22px; letter-spacing: .08em; font-weight: 800; color: #4f46e5; }
    .title .sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
    .title .no { text-align: right; font-size: 11px; color: #6b7280; }
    .title .no b { display: block; font-size: 15px; color: #111827; letter-spacing: .02em; }
    .grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 12px; margin-bottom: 14px; }
    .box { border: 1px solid #e3e6ef; border-radius: 10px; padding: 10px 12px; }
    .box .k { font-size: 9.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; margin-bottom: 4px; }
    .box .name { font-size: 14px; font-weight: 800; color: #111827; }
    .box .muted { color: #4b5563; white-space: pre-line; }
    .meta { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; }
    .meta span { color: #6b7280; } .meta b { text-align: right; font-weight: 700; }
    .paid { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; padding: 10px 14px; border-radius: 10px; background: #eef0ff; border: 1px solid #d9dcfb; }
    .paid .k { font-size: 9.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #4338ca; }
    .paid .amt { font-size: 20px; font-weight: 800; color: #1e1b4b; font-variant-numeric: tabular-nums; }
    .paid .w { font-size: 10.5px; color: #4b5563; text-align: right; max-width: 60%; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { background: #f3f4fa; color: #4b5563; font-size: 9.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; padding: 8px 6px; border-bottom: 1px solid #d9dce8; text-align: left; }
    table.items td { padding: 7px 6px; border-bottom: 1px solid #eef0f5; vertical-align: top; }
    table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.items .c { text-align: center; }
    table.items .desc { color: #6b7280; font-size: 10.5px; }
    table.items tbody tr:nth-child(even) td { background: #fbfbfe; }
    .after { display: grid; grid-template-columns: 1fr 78mm; gap: 14px; margin-top: 14px; align-items: start; }
    .totals { border: 1px solid #e3e6ef; border-radius: 10px; overflow: hidden; }
    .totals div { display: flex; justify-content: space-between; padding: 6px 12px; border-bottom: 1px solid #eef0f5; font-variant-numeric: tabular-nums; }
    .totals div span { color: #6b7280; }
    .totals .grand { background: #4f46e5; color: #fff; border-bottom: 0; font-size: 14px; font-weight: 800; padding: 9px 12px; }
    .totals .grand span { color: #e0e7ff; }
    .notes .box { margin-bottom: 10px; }
    .sign { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 30px; margin-top: 46px; }
    .sign div { border-top: 1px solid #9ca3af; padding-top: 5px; text-align: center; font-size: 10.5px; color: #6b7280; }
    .stamp { position: fixed; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-24deg); font-size: 92px; font-weight: 900; letter-spacing: .12em; color: rgba(220, 38, 38, .13); border: 8px solid rgba(220, 38, 38, .13); border-radius: 18px; padding: 4px 26px; pointer-events: none; z-index: 1; }
    .foot { margin-top: auto; padding-top: 24px; text-align: center; font-size: 9.5px; color: #9ca3af; }
    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
      table.items thead { display: table-header-group; }
      table.items tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>
  <div class="bar" id="buttons">
    <button class="p" onclick="window.print(); return false">Print</button>
    <button class="c" id="pvClose">Close</button>
  </div>

  @if($cancelled)<div class="stamp">CANCELLED</div>@endif

  <div class="sheet">
    <div class="head">
      <div class="co">
        <h1>{{ $storeTitle }}</h1>
        @if($store->address ?? null)<div class="addr">{{ trim($store->address) }}</div>@endif
        @if(($store->contact_number ?? null) || ($store->phone ?? null))<div class="trn">Tel: {{ $store->contact_number ?? $store->phone }}@if($store->email ?? null) · {{ $store->email }}@endif</div>@endif
        @if($store->trn ?? null)<div class="trn">{{ $vatLabel }}: {{ $store->trn }}</div>@endif
      </div>
      @if($store->logo ?? null)
        <div class="logo"><img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo" onerror="this.style.display='none'"></div>
      @endif
    </div>

    <div class="title">
      <div>
        <h2>{{ $docTitle }}</h2>
        <div class="sub">{{ $typeLabel }}{{ (int) $p->is_advance === 1 ? ' · advance' : '' }}</div>
      </div>
      <div class="no">Voucher number<b>{{ $p->voucher_no }}</b></div>
    </div>

    <div class="grid">
      <div class="box">
        <div class="k">Paid to</div>
        <div class="name">{{ $payeeName ? $dn($payeeName) : '—' }}</div>
        @if($na($payee->code ?? null))<div class="muted">Code: {{ $payee->code }}</div>@endif
        @if($na($payee->address ?? null))<div class="muted">{{ $dn($payee->address) }}</div>@endif
        @if($na($payee->trn ?? null))<div class="muted">{{ $vatLabel }}: {{ $payee->trn }}</div>@endif
        @if($mode === 'Cheque' && $p->payee_name)<div class="muted" style="margin-top:4px"><b>Cheque payee:</b> {{ $p->payee_name }}</div>@endif
      </div>
      <div class="box">
        <div class="meta">
          <span>Date</span><b>{{ $dt($p->in_date) }}</b>
          <span>Mode</span><b>{{ $mode ?: '—' }}</b>
          @if($p->bank->bank_name ?? null)<span>{{ $mode === 'Cash' ? 'Cash account' : 'Bank' }}</span><b>{{ $p->bank->bank_name }}</b>@endif
          @if($mode === 'Cheque')
            <span>Cheque no</span><b>{{ $p->cheque_no ?: '—' }}</b>
            <span>Cheque date</span><b>{{ $dt($p->cheque_date) ?: '—' }}</b>
          @endif
          @if(!empty($p->transfer_id))<span>Transfer ref</span><b>{{ $p->transfer_id }}</b>@endif
          @if($code)<span>Currency</span><b>{{ $code }}</b>@endif
          @if($cancelled)<span>Status</span><b style="color:#dc2626">Cancelled</b>@endif
        </div>
      </div>
    </div>

    <div class="paid">
      <div><div class="k">Amount paid</div><div class="amt">{{ $code }} {{ $money($total) }}</div></div>
      <div class="w">{{ $code }} {{ pv_amount_words($total, $minor) }}</div>
    </div>

    <table class="items">
      @if($mode2 === 'expense')
        <thead><tr><th class="c" style="width:5%">#</th><th>Description</th><th class="n" style="width:15%">Amount</th><th class="n" style="width:12%">VAT</th><th class="n" style="width:12%">Round off</th><th class="n" style="width:15%">Total</th></tr></thead>
        <tbody>
          <tr>
            <td class="c">1</td>
            <td>{{ $payeeName ? $dn($payeeName) : 'Expense' }}@if($p->narration)<div class="desc">{{ $p->narration }}</div>@endif</td>
            <td class="n">{{ $money($p->local_amount) }}</td>
            <td class="n">{{ $money($p->vat_amount) }}</td>
            <td class="n">{{ $money($round) }}</td>
            <td class="n"><b>{{ $money($total) }}</b></td>
          </tr>
        </tbody>
      @elseif($mode2 === 'bills')
        <thead><tr><th class="c" style="width:5%">#</th><th style="width:13%">Date</th><th>Reference</th><th>Other reference</th><th style="width:16%">Type</th><th class="n" style="width:16%">Amount</th></tr></thead>
        <tbody>
          @foreach($rows as $i => $r)
            <tr>
              <td class="c">{{ $i + 1 }}</td>
              <td style="white-space:nowrap">{{ $dt($r['date']) }}</td>
              <td><b>{{ $r['no'] }}</b></td>
              <td>{{ $r['ref'] ?: '—' }}</td>
              <td class="desc">{{ $r['type'] }}</td>
              <td class="n">{{ $money($r['amt']) }}</td>
            </tr>
          @endforeach
        </tbody>
      @else
        <thead><tr><th class="c" style="width:5%">#</th><th style="width:13%">Date</th><th>Description</th><th class="n" style="width:18%">Amount</th></tr></thead>
        <tbody>
          <tr>
            <td class="c">1</td>
            <td>{{ $dt($p->in_date) }}</td>
            <td>{{ (int) $p->is_advance === 1 ? 'Advance payment' : 'Payment' }}@if($p->narration)<div class="desc">{{ $p->narration }}</div>@endif</td>
            <td class="n">{{ $money($p->local_amount) }}</td>
          </tr>
        </tbody>
      @endif
    </table>

    <div class="after">
      <div class="notes">
        @if($p->narration)
          <div class="box"><div class="k">Narration</div><div class="muted">{{ $p->narration }}</div></div>
        @endif
        @if($mode2 === 'bills')
          <div class="box"><div class="k">Summary</div><div class="muted">{{ count($rows) }} bill{{ count($rows) === 1 ? '' : 's' }} paid</div></div>
        @endif
      </div>
      <div class="totals">
        @if($mode2 === 'expense')
          <div><span>Amount</span><b>{{ $money($p->local_amount) }}</b></div>
          @if((float) $p->vat_amount)<div><span>VAT</span><b>{{ $money($p->vat_amount) }}</b></div>@endif
        @elseif($mode2 === 'bills')
          <div><span>Bills total</span><b>{{ $money($billsTotal) }}</b></div>
        @else
          <div><span>Amount</span><b>{{ $money($p->local_amount) }}</b></div>
        @endif
        @if($round)<div><span>Round off</span><b>{{ $money($round) }}</b></div>@endif
        <div class="grand"><span>Total paid{{ $code ? ' (' . $code . ')' : '' }}</span><b>{{ $money($total) }}</b></div>
      </div>
    </div>

    {{-- signatures only where the payee takes cash or a cheque by hand; a transfer is proved by the bank statement --}}
    @if(in_array($mode, ['Cash', 'Cheque'], true))
      <div class="sign">
        <div>Prepared by{{ $preparedBy ?? null ? ': ' . $preparedBy : '' }}</div>
        <div>Approved by</div>
        <div>Received by</div>
      </div>
    @endif

    <div class="foot">@if(!in_array($mode, ['Cash', 'Cheque'], true) && ($preparedBy ?? null))Entered by {{ $preparedBy }}@if($p->created_at ?? null) on {{ $dt($p->created_at) }}@endif · @endif This is a computer-generated payment voucher · {{ $storeTitle }}</div>
  </div>

  <script>
    (function () {
      var dest = @json($dest ? url($dest) : null);
      function close() { if (dest) window.location = dest; else if (history.length > 1) history.back(); else window.close(); }
      document.getElementById('pvClose').addEventListener('click', function (e) { e.preventDefault(); close(); });
      @if(request('autoPrint') == 'true') window.addEventListener('load', function () { window.print(); }); @endif
      @if(request('autoClose') == 'true') window.onafterprint = function () { setTimeout(close, 500); }; @endif
    })();
  </script>
</body>
</html>
