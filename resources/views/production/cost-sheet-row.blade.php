@foreach($items as $item)
  @php
    $hasChildren = !empty($item['children']) && count($item['children']) > 0;
    $rowClass = 'level-' . $level;
    $paddingLeft = 10 + ($level * 20);
  @endphp
  
  <tr class="{{ $rowClass }}">
    <td style="padding-left: {{ $paddingLeft }}px !important;">
      {{ $item['product_name'] ?? 'N/A' }}
      @if(isset($item['drill_invoice']))
        <small class="text-muted">({{ $item['drill_invoice'] }})</small>
      @endif
    </td>
    <td>{{ $item['unit'] ?? 'N/A' }}</td>
    <td class="text-right">{{ number_format($item['quantity'] ?? 0, 3) }}</td>
    <td class="text-right">{{ number_format($item['unit_cost'] ?? 0, 4) }}</td>
    <td class="text-right">{{ number_format($item['total_cost'] ?? 0, 2) }}</td>
    <td>
      @if(isset($item['source']) && $item['source'])
        <span style="font-size:10px;">
          {{ $item['source'] }}
          @if(isset($item['drill_invoice']))
            <span class="text-primary">[{{ $item['drill_invoice'] }}]</span>
          @endif
        </span>
      @else
        N/A
      @endif
    </td>
  </tr>
  
  {{-- Render children with increased indentation --}}
  @if($hasChildren)
    @include('production.cost-sheet-row', [
        'items' => $item['children'], 
        'level' => $level + 1
    ])
  @endif
@endforeach