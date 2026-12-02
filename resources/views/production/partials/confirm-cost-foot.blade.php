{{-- Cost tab totals (page load and live preview). Vars: $productionCosts, $decimals, $production, optional $previewQty --}}
@php $grandTotal = round(collect($productionCosts)->sum('total_cost'), (int) ($decimals ?? 2)); @endphp

            <tr class="table-active">
                <th colspan="5" style="text-align:right;">Total Cost</th>
                <th style="text-align:right;">{{ number_format($grandTotal, (int) ($decimals ?? 2)) }}</th>
                <th colspan="2"></th>
            </tr>
            @php
                $dmgQ = (float) ($production->damaged_quantity ?? 0);
                $gQ   = (float) ($previewQty ?? $production->quantity);
                $gCost = ($dmgQ > 0 && ($gQ + $dmgQ) > 0) ? round($grandTotal * $gQ / ($gQ + $dmgQ), (int) ($decimals ?? 2)) : $grandTotal;
            @endphp
            @if($dmgQ > 0)
                <tr>
                    <th colspan="5" style="text-align:right;font-weight:500;">Less: damaged {{ rtrim(rtrim(number_format($dmgQ, 3), '0'), '.') }} (to damage warehouse)</th>
                    <th style="text-align:right;font-weight:500;color:#be123c;">-{{ number_format($grandTotal - $gCost, (int) ($decimals ?? 2)) }}</th>
                    <th colspan="2"></th>
                </tr>
                <tr>
                    <th colspan="5" style="text-align:right;">Production Cost ({{ rtrim(rtrim(number_format($gQ, 3), '0'), '.') }} good)</th>
                    <th style="text-align:right;">{{ number_format($gCost, (int) ($decimals ?? 2)) }}</th>
                    <th colspan="2"></th>
                </tr>
            @endif
        