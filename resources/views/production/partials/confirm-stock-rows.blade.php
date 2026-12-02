{{-- Stock consumption rows (page load and live preview). Vars: $fifoPreview, $productMap --}}
@php $shown = 0; @endphp
@foreach($fifoPreview as $row)
@if($row['available'] > 0 || $row['consume'] > 0)
@php $shown++; $short = !empty($row['short']) || ($row['available'] <= 0 && $row['consume'] > 0); @endphp
<tr @if($short) style="background:#fef2f2;" @endif>
    <td>{{ $row['product_name'] }}</td>
    <td style="white-space:nowrap;"><span class="badge" style="background:#5c6bc0;color:#fff;font-size:10px;">{{ $productMap->get($row['product_id'] ?? 0)->product_type ?? '-' }}</span></td>
    <td><span class="badge" style="background:#4a4a8a;color:#fff;font-size:11px;">{{ $row['unit_name'] ?? '' }}</span></td>
    <td>
        {{ $row['batch'] ?: ($row['available'] > 0 || !empty($row['picked']) ? '(no batch)' : '—') }}
        @if(!empty($row['picked']))<span class="badge" style="background:#e0e7ff;color:#3730a3;font-size:10px;margin-left:4px;">selected</span>@endif
    </td>
    <td>{{ $row['expiry'] ? sys_date($row['expiry']) : '-' }}</td>
    <td class="num-col">{{ number_format($row['available'], 3) }}</td>
    <td class="num-col fw-bold" style="color:{{ $short ? '#be123c' : '#dc2626' }};">
        {{ number_format($row['consume'], 3) }}
        @if($short)<div style="font-size:10.5px;font-weight:500;">{{ $row['available'] <= 0 ? 'not in stock' : 'more than available' }}</div>@endif
    </td>
</tr>
@endif
@endforeach
@if(!$shown)
<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:14px;">No component quantity to consume.</td></tr>
@endif
