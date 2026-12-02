{{-- Customer ageing strip (same buckets as the Aging Report), with a link to the report.
     Usage: @include('partials.customer-aging', ['aging' => $aging, 'dec' => $currencyDecimals]) --}}
<style>
/* customer ageing */
.aging-box { border:1px solid #ece7d4; border-radius:10px; padding:10px 12px; margin:0 0 12px; background:#fffdf5; }
.aging-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:6px 12px; font-size:0.84rem; margin-bottom:8px; }
.aging-link { font-weight:600; white-space:nowrap; }
.aging-strip { display:grid; grid-template-columns:repeat(auto-fit, minmax(118px, 1fr)); gap:8px; }
.aging-cell { background:#fff; border:1px solid #eceef4; border-radius:8px; padding:6px 10px; }
.aging-cell span { display:block; font-size:0.66rem; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#8a90a2; }
.aging-cell b { font-size:0.98rem; color:#2b2f3a; font-variant-numeric:tabular-nums; }
.aging-cell small { display:block; font-size:0.68rem; color:#8a90a2; }
.aging-cell.zero b { color:#b8bdc8; font-weight:600; }
.aging-cell.late { border-color:#f3c9c9; background:#fdf3f3; }
.aging-cell.late b { color:#c2362f; }
.aging-cell.total { border-color:#d9dcfb; background:#f5f4ff; }
.aging-list { margin-top:8px; font-size:0.82rem; }
.aging-list summary { cursor:pointer; color:#4f46e5; font-weight:600; }
.aging-list table { margin-top:6px; max-width:560px; }
</style>
@if (!empty($aging))
@php $ad = $dec ?? 2; $af = fn ($v) => number_format((float) $v, $ad); @endphp
<div class="aging-box">
    <div class="aging-head">
        <span><strong>Customer ageing</strong> &middot; {{ $aging['customer'] }}
            <span class="text-muted">&middot; credit limit {{ $af($aging['credit_limit']) }} &middot; credit days {{ $aging['credit_days'] }}</span></span>
        @if ($aging['url'])<a href="{{ $aging['url'] }}" target="_blank" class="aging-link">View aging report &rarr;</a>@endif
    </div>
    <div class="aging-strip">
        @php $agLabels = array_keys($aging['buckets']); $agLate = array_slice($agLabels, -2); @endphp
        @foreach ($aging['buckets'] as $label => $amt)
            {{-- (2026-11-29) buckets follow the company's setting: the last two are late, and any bucket starting after the credit days --}}
            @php $late = (count($agLabels) >= 3 && in_array($label, $agLate, true)) || ($aging['credit_days'] && (int) $label > (int) $aging['credit_days']); @endphp
            <div class="aging-cell {{ $amt > 0 && $late ? 'late' : '' }} {{ $amt > 0 ? '' : 'zero' }}">
                <span>{{ $label }} days</span><b>{{ $af($amt) }}</b>
            </div>
        @endforeach
        <div class="aging-cell total"><span>Total</span><b>{{ $af($aging['total']) }}</b>
            @if ($aging['this_invoice'] > 0)<small>incl. this invoice {{ $af($aging['this_invoice']) }}</small>@endif
        </div>
        @if ($aging['overdue'] > 0)
            <div class="aging-cell late"><span>Past {{ $aging['credit_days'] }} days</span><b>{{ $af($aging['overdue']) }}</b></div>
        @endif
    </div>
    @if (!empty($aging['oldest']))
        <details class="aging-list">
            <summary>Oldest open invoices ({{ $aging['open_count'] }} open)</summary>
            <table class="table table-sm mb-0">
                <thead><tr><th>Invoice</th><th>Date</th><th class="text-right">Days</th><th class="text-right">Open</th></tr></thead>
                <tbody>
                    @foreach ($aging['oldest'] as $o)
                        <tr class="{{ $aging['credit_days'] && $o['age'] > $aging['credit_days'] ? 'text-danger' : '' }}">
                            <td>{{ $o['invoice_no'] }}</td><td>{{ $o['date'] ? sys_date($o['date']) : '' }}</td>
                            <td class="text-right">{{ $o['age'] }}</td><td class="text-right">{{ $af($o['open']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @endif
</div>
@endif
