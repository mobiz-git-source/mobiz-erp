{{-- Cost tab rows (page load and live preview). Vars: $productionCosts, $productMap, $decimals, $production --}}


        @php
            $grandTotal = 0;
        @endphp

        @foreach($productionCosts as $row)
            @php $grandTotal += $row['total_cost']; @endphp

<input type="hidden" name="cost_product_id[]" value="{{ $row['product_id'] }}">
<input type="hidden" name="cost_unit_id[{{ $row['product_id'] }}]" value="{{ $row['unit_id'] }}">
<input type="hidden" name="cost_qty[{{ $row['product_id'] }}]" value="{{ $row['qty'] }}">
<input type="hidden" name="cost_unit_cost[{{ $row['product_id'] }}]" value="{{ $row['unit_cost'] }}">
<input type="hidden" name="cost_total_cost[{{ $row['product_id'] }}]" value="{{ $row['total_cost'] }}">
<input type="hidden" name="cost_source[{{ $row['product_id'] }}]" value="{{ $row['source'] }}">
<input type="hidden" name="cost_source_ref[{{ $row['product_id'] }}]" value="{{ $row['source_ref'] }}">
<!--
    IMPORTANT: cost_unit_cost / cost_total_cost / cost_source / cost_source_ref are now
    keyed by product_id (e.g. cost_unit_cost[7751]) instead of plain [] arrays keyed by
    position. This is deliberate — the Components tab above lets rows be removed,
    reordered, or entirely rebuilt via AJAX (product change / add row), which used to
    silently desync these values from bom_product_id[] since both were matched by
    array index alone. Keying by product_id means a value always stays attached to the
    correct item regardless of what happens to row order/count elsewhere in the form.
    The controller (MobizErpController::production_update) must read these as
    $request->cost_unit_cost[$productId] rather than $request->cost_unit_cost[$key].
-->


            <tr>
                <td>{{ $row['product_name'] }}</td>
                <td style="white-space:nowrap;"><span class="badge" style="background:#5c6bc0;color:#fff;font-size:10px;">{{ $productMap->get($row['product_id'])->product_type ?? '-' }}</span></td>
                <td>{{ $row['unit_name'] }}</td>
                <td class="num-col">{{ number_format($row['qty'], 3) }}</td>
                <td class="num-col">{{ $row['unit_cost'] > 0 ? number_format($row['unit_cost'], abs(round(round((float) $row['unit_cost'], (int) ($decimals ?? 2)) * (float) $row['qty'], (int) ($decimals ?? 2)) - (float) $row['total_cost']) >= 0.005 ? 4 : (int) ($decimals ?? 2)) : 'N/A' }}</td>
                <td class="num-col">{{ $row['total_cost'] > 0 ? number_format($row['total_cost'], 2) : 'N/A' }}</td>
                <td><span class="badge bg-info">{{ $row['source'] }}</span></td>
                <td>{{ $row['source_ref'] }}</td>
            </tr>
        @endforeach

        